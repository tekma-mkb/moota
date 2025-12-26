<?php

namespace App\Services;

use App\Repositories\CustomerRepository;

class CustomerService extends BaseService
{
    protected CustomerRepository $repository;

    public function __construct(CustomerRepository $repository)
    {
        $this->repository = $repository;
    }

    public function searchForAutocomplete(string $search = '', int $limit = 20): array
    {
        return $this->repository->getForAutocomplete($search, $limit)->toArray();
    }

    public function getCustomerWithAddresses(int $id): ?array
    {
        $customer = $this->repository->withAddresses()->findOrFail($id);
        return $customer->toArray();
    }
}