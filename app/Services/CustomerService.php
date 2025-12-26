<?php

namespace App\Services;

use App\Repositories\CustomerRepository;

class CustomerService extends BaseService
{
    public function __construct(CustomerRepository $repository)
    {
        parent::__construct($repository);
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