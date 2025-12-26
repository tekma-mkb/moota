<?php

namespace App\Repositories;

use App\Models\Address;
use Illuminate\Database\Eloquent\Collection;

class AddressRepository extends BaseRepository
{
    public function __construct(Address $model)
    {
        parent::__construct($model);
    }

    public function withCustomer(): self
    {
        return $this->with('customer');
    }

    public function searchByTitle(string $search, ?int $customerId = null): Collection
    {
        return $this->model->with('customer:id,name')
            ->select(['id', 'title', 'customer_id'])
            ->when($search, function ($query) use ($search) {
                return $query->where('title', 'like', "%{$search}%");
            })
            ->when($customerId, function ($query) use ($customerId) {
                return $query->where('customer_id', $customerId);
            })
            ->orderBy('title')
            ->limit(20)
            ->get();
    }

    public function getCustomerOptions(): array
    {
        return \App\Models\Customer::orderBy('name')
            ->get(['id', 'name'])
            ->map(fn ($customer) => [
                'id' => $customer->id,
                'name' => $customer->name,
            ])
            ->all();
    }
}