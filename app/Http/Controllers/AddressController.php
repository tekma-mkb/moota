<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAddressRequest;
use App\Http\Requests\UpdateAddressRequest;
use App\Models\Address;
use App\Models\Customer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AddressController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): Response
    {
        $search = trim((string) $request->input('search', '')) ?: null;

        $addresses = Address::query()
            ->with('customer:id,name')
            ->search($search)
            ->orderByDesc('is_primary')
            ->orderBy('title')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('addresses/Index', [
            'addresses' => $addresses,
            'filters' => [
                'search' => $search,
            ],
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): Response
    {
        return Inertia::render('addresses/Create', [
            'customers' => $this->customerOptions(),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreAddressRequest $request): RedirectResponse
    {
        Address::create($request->validated());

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
        return Inertia::render('addresses/Edit', [
            'address' => $address->load('customer:id,name'),
            'customers' => $this->customerOptions(),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateAddressRequest $request, Address $address): RedirectResponse
    {
        $address->update($request->validated());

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
        $address->delete();

        return to_route('addresses.index')->with('flash', [
            'type' => 'success',
            'message' => 'Address deleted.',
        ]);
    }

    /**
     * @return array<int, array{id: int, name: string}>
     */
    private function customerOptions(): array
    {
        return Customer::query()
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (Customer $customer) => [
                'id' => $customer->id,
                'name' => $customer->name,
            ])
            ->all();
    }
}
