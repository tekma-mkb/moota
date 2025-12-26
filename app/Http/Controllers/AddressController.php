<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAddressRequest;
use App\Http\Requests\UpdateAddressRequest;
use App\Http\Resources\AddressResource;
use App\Models\Address;
use App\Models\Customer;
use App\Repositories\AddressRepository;
use App\Tables\AddressTable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AddressController extends Controller
{
    private AddressRepository $repository;

    public function __construct(AddressRepository $repository)
    {
        $this->repository = $repository;
    }
    /**
     * Display a listing of the resource.
     */
    public function index(): Response
    {
        $datatable = new AddressTable();
        return Inertia::render('addresses/Index', [
            'datatable' => $datatable->make()
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): Response
    {
        return Inertia::render('addresses/Create', [
            'customers' => $this->repository->getCustomerOptions(),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreAddressRequest $request): RedirectResponse
    {
        $this->repository->create($request->validated());

        return to_route('addresses.index')->with('flash', [
            'type' => 'success',
            'message' => 'Address created.',
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Address $address): Response
    {
        $address = $this->repository->withCustomer()->findOrFail($address->id);

        return Inertia::render('addresses/Edit', [
            'address' => new AddressResource($address),
            'customers' => $this->repository->getCustomerOptions(),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateAddressRequest $request, Address $address): RedirectResponse
    {
        $this->repository->update($address->id, $request->validated());

        return back()->with('flash', [
            'type' => 'success',
            'message' => 'Address updated.',
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Address $address): RedirectResponse
    {
        $this->repository->delete($address->id);

        return to_route('addresses.index')->with('flash', [
            'type' => 'success',
            'message' => 'Address deleted.',
        ]);
    }


    /**
     * Search for addresses (for autocomplete).
     */
    public function search(Request $request): JsonResponse
    {
        $search = trim((string) $request->input('search', ''));
        $customerId = $request->input('customer_id');

        $addresses = $this->repository->searchByTitle($search, $customerId);

        return response()->json(['data' => $addresses]);
    }
}
