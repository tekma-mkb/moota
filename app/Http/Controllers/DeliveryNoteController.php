<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDeliveryNoteRequest;
use App\Http\Requests\UpdateDeliveryNoteRequest;
use App\Http\Resources\DeliveryNoteResource;
use App\Models\Customer;
use App\Models\Address;
use App\Models\DeliveryNote;
use App\Models\Item;
use App\Tables\DeliveryNoteTable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
class DeliveryNoteController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $datatable = new DeliveryNoteTable();
        return Inertia::render('delivery-notes/Index', [
            'datatable' => $datatable->make()
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): Response
    {
        return Inertia::render('delivery-notes/Create', [
            'customers' => Customer::orderBy('name')->get(),
            'addresses' => Address::with('customer')->get(),
            'items' => Item::orderBy('name')->get(),
            'statuses' => ['Draft', 'To Bill', 'Completed', 'Return Issued', 'Cancelled', 'Closed'],
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreDeliveryNoteRequest $request): RedirectResponse
    {
        DB::beginTransaction();

        try {
            $deliveryNote = DeliveryNote::create($request->validated());

            // Create delivery note items
            foreach ($request->validated()['items'] as $item) {
                $deliveryNote->deliveryNoteItems()->create($item);
            }

            DB::commit();

            return to_route('delivery-notes.index')
                ->with('success', 'Delivery note created successfully.');
        } catch (\Exception $e) {
            DB::rollBack();

            return back()
                ->withInput()
                ->withErrors(['error' => 'Failed to create delivery note. Please try again.']);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(DeliveryNote $deliveryNote): Response
    {
        $deliveryNote->load([
            'customer',
            'shippingAddress',
            'deliveryNoteItems.item'
        ]);

        return Inertia::render('delivery-notes/Show', [
            'deliveryNote' => new DeliveryNoteResource($deliveryNote),
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(DeliveryNote $deliveryNote): Response
    {
        $deliveryNote->load('deliveryNoteItems');

        return Inertia::render('delivery-notes/Edit', [
            'deliveryNote' => new DeliveryNoteResource($deliveryNote),
            'customers' => Customer::orderBy('name')->get(),
            'addresses' => Address::with('customer')->get(),
            'items' => Item::orderBy('name')->get(),
            'statuses' => ['Draft', 'To Bill', 'Completed', 'Return Issued', 'Cancelled', 'Closed'],
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateDeliveryNoteRequest $request, DeliveryNote $deliveryNote): RedirectResponse
    {
        DB::beginTransaction();

        try {
            $deliveryNote->update($request->validated());

            // Update delivery note items
            $deliveryNote->deliveryNoteItems()->delete();
            foreach ($request->validated()['items'] as $item) {
                $deliveryNote->deliveryNoteItems()->create($item);
            }

            DB::commit();

            return to_route('delivery-notes.index')
                ->with('success', 'Delivery note updated successfully.');
        } catch (\Exception $e) {
            DB::rollBack();

            return back()
                ->withInput()
                ->withErrors(['error' => 'Failed to update delivery note. Please try again.']);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(DeliveryNote $deliveryNote): RedirectResponse
    {
        try {
            $deliveryNote->delete();

            return to_route('delivery-notes.index')
                ->with('success', 'Delivery note deleted successfully.');
        } catch (\Exception $e) {
            return back()
                ->withErrors(['error' => 'Failed to delete delivery note. Please try again.']);
        }
    }

    /**
     * Search for delivery notes (for autocomplete).
     */
    public function search(Request $request): JsonResponse
    {
        $search = trim((string) $request->input('search', ''));
        $customerId = $request->input('customer_id');

        $query = DeliveryNote::query()
            ->with(['customer:id,name', 'shippingAddress:id,title,customer_id'])
            ->where('status', '!=', 'Cancelled')
            ->when($search, function ($q) use ($search) {
                $q->where(function ($query) use ($search) {
                    $query->where('id', 'like', "%{$search}%")
                        ->orWhereHas('customer', function ($customerQuery) use ($search) {
                            $customerQuery->where('name', 'like', "%{$search}%");
                        });
                });
            })
            ->when($customerId, function ($q) use ($customerId) {
                return $q->where('customer_id', $customerId);
            })
            ->orderBy('created_at', 'desc')
            ->limit(20);

        $deliveryNotes = $query
            ->get(['id', 'customer_id', 'shipping_address_id', 'posting_date', 'status'])
            ->map(fn ($dn) => [
                'id' => $dn->id,
                'name' => "DN-{$dn->id} - {$dn->customer->name}",
                'customer' => $dn->customer,
                'shipping_address' => $dn->shippingAddress,
                'posting_date' => $dn->posting_date,
                'status' => $dn->status,
            ]);

        return response()->json(['data' => $deliveryNotes]);
    }
}