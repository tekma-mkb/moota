<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAddressRequest;
use App\Http\Requests\UpdateAddressRequest;
use App\Http\Resources\AddressResource;
use App\Models\Address;
use App\Models\Customer;
use App\Tables\AddressTable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AddressController extends Controller
{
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
            'address' => new AddressResource($address->load('customer:id,name')),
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

    /**
     * Search for addresses (for autocomplete).
     */
    public function search(Request $request): JsonResponse
    {
        $search = trim((string) $request->input('search', ''));
        $customerId = $request->input('customer_id');

        $query = Address::query()
            ->with('customer:id,name')
            ->when($search, function ($q) use ($search) {
                return $q->where('title', 'like', "%{$search}%");
            })
            ->when($customerId, function ($q) use ($customerId) {
                return $q->where('customer_id', $customerId);
            })
            ->orderBy('title')
            ->limit(20);

        $addresses = $query->get(['id', 'title', 'customer_id']);

        return response()->json(['data' => $addresses]);
    }
}
