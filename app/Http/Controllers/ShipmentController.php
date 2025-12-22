<?php

namespace App\Http\Controllers;

use App\Models\Shipment;
use App\Models\ShipmentStop;
use App\Services\ShipmentService;
use App\Http\Requests\StoreShipmentRequest;
use App\Http\Requests\UpdateShipmentRequest;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ShipmentController extends Controller
{
    public function __construct(
        private ShipmentService $shipmentService
    ) {}

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): Response
    {
        $filters = [
            'search' => $request->get('search'),
            'status' => $request->get('status'),
            'shipping_date' => $request->get('shipping_date'),
        ];

        $shipments = $this->shipmentService->getShipmentsWithFilters($filters, 10);

        return Inertia::render('shipments/Index', [
            'shipments' => $shipments,
            'filters' => $filters,
            'statusOptions' => ShipmentService::getStatusOptions(),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): Response
    {
        return Inertia::render('shipments/Create', [
            'statusOptions' => ShipmentService::getStatusOptions(),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreShipmentRequest $request): RedirectResponse
    {
        $shipment = $this->shipmentService->createShipmentWithStops($request->validated());

        return redirect()->route('shipments.show', $shipment)
            ->with('success', 'Shipment created successfully.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Shipment $shipment): Response
    {
        $shipment = $this->shipmentService->getShipmentWithDetails($shipment->id);

        return Inertia::render('shipments/Show', [
            'shipment' => $shipment,
            'statusOptions' => ShipmentService::getStatusOptions(),
            'stopStatusOptions' => ShipmentService::getStopStatusOptions(),
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Shipment $shipment): Response
    {
        $shipment = $this->shipmentService->getShipmentWithDetails($shipment->id);

        return Inertia::render('shipments/Edit', [
            'shipment' => $shipment,
            'statusOptions' => ShipmentService::getStatusOptions(),
            'stopStatusOptions' => ShipmentService::getStopStatusOptions(),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateShipmentRequest $request, Shipment $shipment): RedirectResponse
    {
        $shipment = $this->shipmentService->updateShipmentWithStops($shipment, $request->validated());

        return redirect()->route('shipments.show', $shipment)
            ->with('success', 'Shipment updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Shipment $shipment): RedirectResponse
    {
        $shipment->delete();

        // Clear caches
        $this->shipmentService->clearShipmentCache();

        return redirect()->route('shipments.index')
            ->with('success', 'Shipment deleted successfully.');
    }

    /**
     * Update shipment status.
     */
    public function updateStatus(Request $request, Shipment $shipment): RedirectResponse
    {
        $validated = $request->validate([
            'status' => 'required|in:Draft,In Progress,Completed,Cancelled',
        ]);

        $shipment->update([
            'status' => $validated['status'],
            'updated_by' => auth()->id(),
        ]);

        // Clear caches
        $this->shipmentService->clearShipmentCache();

        return redirect()->route('shipments.show', $shipment)
            ->with('success', 'Shipment status updated successfully.');
    }

    /**
     * Update stop status.
     */
    public function updateStopStatus(Request $request, Shipment $shipment, ShipmentStop $stop): RedirectResponse
    {
        $validated = $request->validate([
            'status' => 'required|in:pending,picked up,delivered,canceled',
            'actual_arrival_time' => 'nullable|date',
        ]);

        $stop->update([
            'status' => $validated['status'],
            'actual_arrival_time' => $validated['actual_arrival_time'] ?? now(),
        ]);

        // Update item statuses based on stop status
        if ($validated['status'] === 'picked up') {
            $stop->items()->where('action', 'pickup')->update(['status' => 'completed']);
        } elseif ($validated['status'] === 'delivered') {
            $stop->items()->where('action', 'dropoff')->update(['status' => 'completed']);
        } elseif ($validated['status'] === 'canceled') {
            $stop->items()->update(['status' => 'canceled']);
        }

        // Clear caches
        $this->shipmentService->clearShipmentCache();

        return redirect()->route('shipments.show', $shipment)
            ->with('success', 'Stop status updated successfully.');
    }

    /**
     * Get addresses for a customer (API endpoint for autocomplete).
     */
    public function getCustomerAddresses(Request $request)
    {
        $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'search' => 'nullable|string|max:255',
        ]);

        $addresses = \App\Models\Address::where('customer_id', $request->customer_id)
            ->when($request->search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('title', 'like', "%{$search}%")
                      ->orWhere('type', 'like', "%{$search}%")
                      ->orWhere('address', 'like', "%{$search}%")
                      ->orWhere('contact_name', 'like', "%{$search}%");
                });
            })
            ->orderBy('title')
            ->limit(50)
            ->get(['id', 'customer_id', 'title', 'type', 'address', 'contact_name', 'contact_phone']);

        return response()->json($addresses);
    }

    /**
     * Get shipment statistics for dashboard.
     */
    public function statistics(): Response
    {
        return Inertia::render('Dashboard', [
            'statistics' => $this->shipmentService->getShipmentStatistics(),
        ]);
    }

    /**
     * Bulk update shipment statuses.
     */
    public function bulkUpdateStatus(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'shipment_ids' => 'required|array',
            'shipment_ids.*' => 'exists:shipments,id',
            'status' => 'required|in:Draft,In Progress,Completed,Cancelled',
        ]);

        Shipment::whereIn('id', $validated['shipment_ids'])
            ->update([
                'status' => $validated['status'],
                'updated_by' => auth()->id(),
            ]);

        // Clear caches
        $this->shipmentService->clearShipmentCache();

        return redirect()->route('shipments.index')
            ->with('success', count($validated['shipment_ids']) . ' shipments updated successfully.');
    }

    /**
     * Bulk delete shipments.
     */
    public function bulkDestroy(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'shipment_ids' => 'required|array',
            'shipment_ids.*' => 'exists:shipments,id',
        ]);

        $count = Shipment::whereIn('id', $validated['shipment_ids'])->delete();

        // Clear caches
        $this->shipmentService->clearShipmentCache();

        return redirect()->route('shipments.index')
            ->with('success', $count . ' shipments deleted successfully.');
    }

    /**
     * Duplicate shipment.
     */
    public function duplicate(Shipment $shipment): RedirectResponse
    {
        $newShipment = $this->shipmentService->createShipmentWithStops([
            'shipping_date' => $shipment->shipping_date,
            'notes' => 'Duplicate of ' . $shipment->awb,
            'stops' => $shipment->stops->map(function ($stop) {
                return [
                    'customer_id' => $stop->customer_id,
                    'address_id' => $stop->address_id,
                    'delivery_note_id' => $stop->delivery_note_id,
                    'responsible_name' => $stop->responsible_name,
                    'responsible_phone' => $stop->responsible_phone,
                    'type' => $stop->type,
                    'stop_notes' => $stop->notes,
                    'items' => $stop->items->map(function ($item) {
                        return [
                            'item_id' => $item->item_id,
                            'qty' => $item->qty,
                            'action' => $item->action,
                            'item_notes' => $item->item_notes,
                        ];
                    })->toArray(),
                ];
            })->toArray(),
        ]);

        return redirect()->route('shipments.edit', $newShipment)
            ->with('success', 'Shipment duplicated successfully.');
    }
}
