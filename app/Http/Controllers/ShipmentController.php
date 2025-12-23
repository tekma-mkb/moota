<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreShipmentRequest;
use App\Http\Requests\UpdateShipmentRequest;
use App\Models\Customer;
use App\Models\Address;
use App\Models\Item;
use App\Models\Shipment;
use App\Models\DeliveryNote;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class ShipmentController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->input('search', '')) ?: null;
        $status = $request->input('status');
        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');

        $shipments = Shipment::query()
            ->with(['createdBy', 'updatedBy', 'shipmentStops'])
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('awb', 'like', "%{$search}%")
                      ->orWhere('notes', 'like', "%{$search}%");
                });
            })
            ->when($status, function ($query, $status) {
                $query->where('status', $status);
            })
            ->when($dateFrom, function ($query, $dateFrom) {
                $query->whereDate('shipping_date', '>=', $dateFrom);
            })
            ->when($dateTo, function ($query, $dateTo) {
                $query->whereDate('shipping_date', '<=', $dateTo);
            })
            ->orderBy('shipping_date', 'desc')
            ->orderBy('created_at', 'desc')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('shipments/Index', [
            'shipments' => $shipments,
            'filters' => [
                'search' => $search,
                'status' => $status,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
            ],
            'statuses' => ['Draft', 'In Progress', 'Completed', 'Cancelled'],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('shipments/Create', [
            'customers' => Customer::orderBy('name')->get(),
            'addresses' => Address::with('customer')->get(),
            'items' => Item::orderBy('name')->get(),
            'deliveryNotes' => DeliveryNote::with(['customer', 'shippingAddress'])->get(),
            'statuses' => ['Draft', 'In Progress', 'Completed', 'Cancelled'],
            'defaultAWB' => Shipment::generateUniqueAWB(),
            'defaultShippingDate' => now()->format('Y-m-d'),
        ]);
    }

    public function store(StoreShipmentRequest $request): RedirectResponse
    {
        DB::beginTransaction();

        try {
            $shipmentData = $request->validated();
            $stopsData = $shipmentData['stops'];
            unset($shipmentData['stops']);

            $shipmentData['created_by'] = auth()->id();
            $shipmentData['updated_by'] = auth()->id();

            $shipment = Shipment::create($shipmentData);

            foreach ($stopsData as $stopData) {
                $itemsData = $stopData['items'];
                unset($stopData['items']);

                $stopData['shipment_id'] = $shipment->id;
                $stopData['status'] = $stopData['status'] ?? 'pending';

                $stop = $shipment->shipmentStops()->create($stopData);

                foreach ($itemsData as $itemData) {
                    $itemData['shipment_stop_id'] = $stop->id;
                    $itemData['status'] = $itemData['status'] ?? 'pending';
                    $stop->shipmentStopItems()->create($itemData);
                }
            }

            $shipment->calculateTotals();

            DB::commit();

            return to_route('shipments.index')
                ->with('success', 'Shipment created successfully.');
        } catch (\Exception $e) {
            DB::rollBack();

            return back()
                ->withInput()
                ->withErrors(['error' => 'Failed to create shipment. Please try again.']);
        }
    }

    public function show(Shipment $shipment): Response
    {
        $shipment->load([
            'createdBy',
            'updatedBy',
            'shipmentStops.customer',
            'shipmentStops.address',
            'shipmentStops.deliveryNote',
            'shipmentStops.shipmentStopItems.item'
        ]);

        return Inertia::render('shipments/Show', [
            'shipment' => $shipment,
        ]);
    }

    public function edit(Shipment $shipment): Response
    {
        $shipment->load('shipmentStops.shipmentStopItems');

        return Inertia::render('shipments/Edit', [
            'shipment' => $shipment,
            'customers' => Customer::orderBy('name')->get(),
            'addresses' => Address::with('customer')->get(),
            'items' => Item::orderBy('name')->get(),
            'deliveryNotes' => DeliveryNote::with(['customer', 'shippingAddress'])->get(),
            'statuses' => ['Draft', 'In Progress', 'Completed', 'Cancelled'],
        ]);
    }

    public function update(UpdateShipmentRequest $request, Shipment $shipment): RedirectResponse
    {
        DB::beginTransaction();

        try {
            $shipmentData = $request->validated();
            $stopsData = $shipmentData['stops'];
            unset($shipmentData['stops']);

            $shipmentData['updated_by'] = auth()->id();

            $shipment->update($shipmentData);

            $existingStopIds = [];
            foreach ($stopsData as $stopData) {
                $itemsData = $stopData['items'];
                unset($stopData['items']);

                if (isset($stopData['id'])) {
                    $stop = $shipment->shipmentStops()->find($stopData['id']);
                    $stop->update($stopData);
                    $existingStopIds[] = $stop->id;
                } else {
                    $stopData['shipment_id'] = $shipment->id;
                    $stopData['status'] = $stopData['status'] ?? 'pending';
                    $stop = $shipment->shipmentStops()->create($stopData);
                    $existingStopIds[] = $stop->id;
                }

                $existingItemIds = [];
                foreach ($itemsData as $itemData) {
                    if (isset($itemData['id'])) {
                        $item = $stop->shipmentStopItems()->find($itemData['id']);
                        $item->update($itemData);
                        $existingItemIds[] = $item->id;
                    } else {
                        $itemData['shipment_stop_id'] = $stop->id;
                        $itemData['status'] = $itemData['status'] ?? 'pending';
                        $item = $stop->shipmentStopItems()->create($itemData);
                        $existingItemIds[] = $item->id;
                    }
                }

                $stop->shipmentStopItems()
                    ->whereNotIn('id', $existingItemIds)
                    ->delete();
            }

            $shipment->shipmentStops()
                ->whereNotIn('id', $existingStopIds)
                ->delete();

            $shipment->calculateTotals();

            DB::commit();

            return to_route('shipments.index')
                ->with('success', 'Shipment updated successfully.');
        } catch (\Exception $e) {
            DB::rollBack();

            return back()
                ->withInput()
                ->withErrors(['error' => 'Failed to update shipment. Please try again.']);
        }
    }

    public function destroy(Shipment $shipment): RedirectResponse
    {
        try {
            $shipment->delete();

            return to_route('shipments.index')
                ->with('success', 'Shipment deleted successfully.');
        } catch (\Exception $e) {
            return back()
                ->withErrors(['error' => 'Failed to delete shipment. Please try again.']);
        }
    }

    public function getDeliveryNoteData(DeliveryNote $deliveryNote)
    {
        $deliveryNote->load(['customer', 'shippingAddress', 'deliveryNoteItems.item']);

        return response()->json([
            'customer' => $deliveryNote->customer,
            'shipping_address' => $deliveryNote->shippingAddress,
            'items' => $deliveryNote->deliveryNoteItems->map(function ($item) {
                return [
                    'item_id' => $item->item_id,
                    'item' => $item->item,
                    'qty' => $item->qty,
                    'action' => 'pickup',
                    'status' => 'pending',
                    'item_notes' => null,
                ];
            }),
        ]);
    }
}