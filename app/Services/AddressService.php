<?php

namespace App\Services;

use App\Repositories\AddressRepository;

class AddressService extends BaseService
{
    protected AddressRepository $repository;

    public function __construct(AddressRepository $repository)
    {
        $this->repository = $repository;
    }

    public function searchForAutocomplete(string $search = '', ?int $customerId = null): array
    {
        return $this->repository->searchByTitle($search, $customerId)->toArray();
    }

    public function getAddressWithCustomer(int $id): array
    {
        $address = $this->repository->withCustomer()->findOrFail($id);
        return $address->toArray();
    }

    public function getCustomerOptions(): array
    {
        return $this->repository->getCustomerOptions();
    }
}