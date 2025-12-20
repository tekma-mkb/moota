<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDeliveryNoteRequest;
use App\Http\Requests\UpdateDeliveryNoteRequest;
use App\Models\Customer;
use App\Models\Address;
use App\Models\DeliveryNote;
use App\Models\Item;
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
    public function index(Request $request): Response
    {
        $search = trim((string) $request->input('search', '')) ?: null;
        $status = $request->input('status');

        $deliveryNotes = DeliveryNote::query()
            ->with(['customer', 'shippingAddress', 'deliveryNoteItems'])
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('erpnext_docname', 'like', "%{$search}%")
                      ->orWhere('notes', 'like', "%{$search}%");
                });
            })
            ->when($status, function ($query, $status) {
                $query->where('status', $status);
            })
            ->orderBy('delivery_date', 'desc')
            ->orderBy('created_at', 'desc')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('delivery-notes/Index', [
            'deliveryNotes' => $deliveryNotes,
            'filters' => [
                'search' => $search,
                'status' => $status,
            ],
            'statuses' => ['Draft', 'To Bill', 'Completed', 'Return Issued', 'Cancelled', 'Closed'],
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
            'deliveryNote' => $deliveryNote,
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(DeliveryNote $deliveryNote): Response
    {
        $deliveryNote->load('deliveryNoteItems');

        return Inertia::render('delivery-notes/Edit', [
            'deliveryNote' => $deliveryNote,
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
}