<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAddressRequest;
use App\Http\Requests\UpdateAddressRequest;
use App\Http\Resources\AddressResource;
use App\Models\Address;
use App\Models\Customer;
use App\Services\AddressService;
use App\Tables\AddressTable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AddressController extends Controller
{
    private AddressService $service;

    public function __construct(AddressService $service)
    {
        $this->service = $service;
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
        return Inertia::render('addresses/Create', $this->lazyLoad(
            fn () => ['customers' => $this->service->getCustomerOptions()]
        ));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreAddressRequest $request): RedirectResponse
    {
        $this->service->create($request->validated());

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
        $addressData = $this->service->getAddressWithCustomer($address->id);

        return Inertia::render('addresses/Edit', array_merge(
            ['address' => $addressData],
            $this->lazyLoad(fn () => ['customers' => $this->service->getCustomerOptions()])
        ));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateAddressRequest $request, Address $address): RedirectResponse
    {
        $this->service->update($address->id, $request->validated());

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
        $this->service->delete($address->id);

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

        $addresses = $this->service->searchForAutocomplete($search, $customerId);

        return response()->json(['data' => $addresses]);
    }
}
