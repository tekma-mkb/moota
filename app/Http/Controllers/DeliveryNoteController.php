<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDeliveryNoteRequest;
use App\Http\Requests\UpdateDeliveryNoteRequest;
use App\Http\Resources\DeliveryNoteResource;
use App\Models\Customer;
use App\Models\Address;
use App\Models\DeliveryNote;
use App\Models\Item;
use App\Services\DeliveryNoteService;
use App\Tables\DeliveryNoteTable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
class DeliveryNoteController extends Controller
{
    private DeliveryNoteService $service;

    public function __construct(DeliveryNoteService $service)
    {
        $this->service = $service;
    }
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
        $formData = $this->service->getFormData();

        return Inertia::render('delivery-notes/Create', $formData);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreDeliveryNoteRequest $request): RedirectResponse
    {
        DB::beginTransaction();

        try {
            $deliveryNoteData = $request->validated();
            $itemsData = $deliveryNoteData['items'];
            unset($deliveryNoteData['items']);

            $this->service->createWithItems($deliveryNoteData, $itemsData);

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
        $deliveryNoteData = $this->service->getDeliveryNoteWithRelations($deliveryNote->id);

        return Inertia::render('delivery-notes/Show', [
            'deliveryNote' => $deliveryNoteData,
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(DeliveryNote $deliveryNote): Response
    {
        $deliveryNoteData = $this->service->findById($deliveryNote->id);
        $formData = $this->service->getFormData();

        return Inertia::render('delivery-notes/Edit', array_merge($formData, [
            'deliveryNote' => $deliveryNoteData,
        ]));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateDeliveryNoteRequest $request, DeliveryNote $deliveryNote): RedirectResponse
    {
        DB::beginTransaction();

        try {
            $deliveryNoteData = $request->validated();
            $itemsData = $deliveryNoteData['items'];
            unset($deliveryNoteData['items']);

            $this->service->updateWithItems($deliveryNote->id, $deliveryNoteData, $itemsData);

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
            $this->service->delete($deliveryNote->id);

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

        $deliveryNotes = $this->service->searchForAutocomplete($search, $customerId);

        return response()->json(['data' => $deliveryNotes]);
    }
}