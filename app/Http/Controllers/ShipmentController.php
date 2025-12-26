<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreShipmentRequest;
use App\Http\Requests\UpdateShipmentRequest;
use App\Http\Resources\ShipmentResource;
use App\Http\Resources\ShipmentStopResource;
use App\Models\Customer;
use App\Models\Address;
use App\Models\Item;
use App\Models\Shipment;
use App\Models\DeliveryNote;
use App\Repositories\ShipmentRepository;
use App\Tables\ShipmentTable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class ShipmentController extends Controller
{
    private ShipmentRepository $repository;

    public function __construct(ShipmentRepository $repository)
    {
        $this->repository = $repository;
    }
    public function index(): Response
    {
        $datatable = new ShipmentTable();
        return Inertia::render('shipments/Index', [
            'datatable' => $datatable->make()
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('shipments/Create', [
            'items' => Item::select(['id', 'name', 'uom', 'weight', 'dimension'])->orderBy('name')->get(),
            'deliveryNotes' => DeliveryNote::with(['customer:id,name', 'shippingAddress:id,title,customer_id'])
                ->select(['id', 'customer_id', 'shipping_address_id', 'posting_date', 'status'])
                ->where('status', '!=', 'Cancelled')
                ->get(),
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
                unset($stopData['items'], $stopData['use_delivery_note_items']);

                $stopData['shipment_id'] = $shipment->id;
                $stopData['status'] = $stopData['status'] ?? 'pending';

                $stop = $shipment->shipmentStops()->create($stopData);

                $stopItems = [];
                foreach ($itemsData as $itemData) {
                    $itemData['shipment_stop_id'] = $stop->id;
                    $itemData['status'] = $itemData['status'] ?? 'pending';
                    $stopItems[] = $itemData;
                }
                $stop->shipmentStopItems()->createMany($stopItems);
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
        $shipment = $this->repository->withRelations()->findOrFail($shipment->id);

        return Inertia::render('shipments/Show', [
            'shipment' => new ShipmentResource($shipment),
        ]);
    }

    public function edit(Shipment $shipment): Response
    {
        $shipment = $this->repository->with('shipmentStops.shipmentStopItems')->findOrFail($shipment->id);

        return Inertia::render('shipments/Edit', [
            'shipment' => new ShipmentResource($shipment),
            'items' => Item::select(['id', 'name', 'uom', 'weight', 'dimension'])->orderBy('name')->get(),
            'deliveryNotes' => DeliveryNote::with(['customer:id,name', 'shippingAddress:id,title,customer_id'])
                ->select(['id', 'customer_id', 'shipping_address_id', 'posting_date', 'status'])
                ->where('status', '!=', 'Cancelled')
                ->get(),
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
                unset($stopData['items'], $stopData['use_delivery_note_items']);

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
                $itemsToCreate = [];
                foreach ($itemsData as $itemData) {
                    if (isset($itemData['id'])) {
                        $item = $stop->shipmentStopItems()->find($itemData['id']);
                        $item->update($itemData);
                        $existingItemIds[] = $item->id;
                    } else {
                        $itemData['shipment_stop_id'] = $stop->id;
                        $itemData['status'] = $itemData['status'] ?? 'pending';
                        $itemsToCreate[] = $itemData;
                    }
                }

                if (!empty($itemsToCreate)) {
                    $stop->shipmentStopItems()->createMany($itemsToCreate);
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
            $this->repository->delete($shipment->id);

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
            'contact_person' => $deliveryNote->shippingAddress->contact_name ?? $deliveryNote->customer->name ?? null,
            'contact_phone' => $deliveryNote->shippingAddress->contact_phone ?? $deliveryNote->customer->phone ?? null,
            'items' => $deliveryNote->deliveryNoteItems->map(function ($item) {
                return [
                    'item_id' => $item->item_id,
                    'item' => $item->item,
                    'qty' => $item->qty,
                    'status' => 'pending',
                    'item_notes' => null,
                ];
            }),
        ]);
    }
}