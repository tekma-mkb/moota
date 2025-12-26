<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCustomerRequest;
use App\Http\Requests\UpdateCustomerRequest;
use App\Http\Resources\CustomerResource;
use App\Models\Customer;
use App\Repositories\CustomerRepository;
use App\Tables\CustomerTable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CustomerController extends Controller
{
    private CustomerRepository $repository;

    public function __construct(CustomerRepository $repository)
    {
        $this->repository = $repository;
    }
    /**
     * Display a listing of the resource.
     */
    public function index(): Response
    {
        $datatable = new CustomerTable();
        return Inertia::render('customers/Index', [
            'datatable' => $datatable->make()
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): Response
    {
        return Inertia::render('customers/Create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreCustomerRequest $request): RedirectResponse
    {
        $this->repository->create($request->validated());

        return to_route('customers.index');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Customer $customer): Response
    {
        $customer = $this->repository->findOrFail($customer->id);

        return Inertia::render('customers/Edit', [
            'customer' => new CustomerResource($customer),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateCustomerRequest $request, Customer $customer): RedirectResponse
    {
        $this->repository->update($customer->id, $request->validated());

        return to_route('customers.index');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Customer $customer): RedirectResponse
    {
        $this->repository->delete($customer->id);

        return to_route('customers.index');
    }

    public function show(Customer $customer) : JsonResponse {
        $customer = $this->repository->withAddresses()->findOrFail($customer->id);
        return response()->json(['data' => new CustomerResource($customer)]);
    }

    public function search(Request $request): JsonResponse
    {
        $search = trim((string) $request->input('search', ''));

        $customers = $this->repository->getForAutocomplete($search);

        return response()->json(['data' => $customers]);
    }
}
