<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreShipmentRequest;
use App\Http\Requests\UpdateShipmentRequest;
use App\Models\Shipment;
use App\Services\ShipmentService;
use App\Tables\ShipmentTable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class ShipmentController extends Controller
{
    private ShipmentService $service;

    public function __construct(ShipmentService $service)
    {
        $this->service = $service;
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
        return Inertia::render('shipments/Create', array_merge(
            $this->lazyLoad(fn () => $this->service->getFormData(), 'formData'),
            [
                'defaultAWB' => Shipment::generateUniqueAWB(),
                'defaultShippingDate' => now()->format('Y-m-d'),
            ]
        ));
    }

    public function store(StoreShipmentRequest $request): RedirectResponse
    {
        DB::beginTransaction();

        try {
            $preparedData = $this->service->prepareShipmentData($request->validated(), auth()->id());
            $this->service->createShipmentWithStops($preparedData['shipment_data'], $preparedData['stops_data']);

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
        $shipmentData = $this->service->getShipmentWithRelations($shipment->id);

        return Inertia::render('shipments/Show', [
            'shipment' => $shipmentData,
        ]);
    }

    public function edit(Shipment $shipment): Response
    {
        $shipmentData = $this->service->findById($shipment->id);

        return Inertia::render('shipments/Edit', array_merge(
            $this->lazyLoad(fn () => $this->service->getFormData(), 'formData'),
            ['shipment' => $shipmentData]
        ));
    }

    public function update(UpdateShipmentRequest $request, Shipment $shipment): RedirectResponse
    {
        DB::beginTransaction();

        try {
            $preparedData = $this->service->prepareUpdateData($request->validated(), auth()->id());
            $this->service->updateShipmentWithStops($shipment->id, $preparedData['shipment_data'], $preparedData['stops_data']);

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
            $this->service->delete($shipment->id);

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