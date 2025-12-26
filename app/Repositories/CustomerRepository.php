<?php

namespace App\Repositories;

use App\Models\Customer;
use Illuminate\Database\Eloquent\Collection;

class CustomerRepository extends BaseRepository
{
    public function __construct(Customer $model)
    {
        parent::__construct($model);
    }

    public function withAddresses(): self
    {
        return $this->with('addresses');
    }

    public function searchByName(string $search): Collection
    {
        return $this->model->where('name', 'like', "%{$search}%")
            ->orderBy('name')
            ->get();
    }

    public function getForAutocomplete(string $search = '', int $limit = 20): Collection
    {
        return $this->model->when($search, function ($query) use ($search) {
                return $query->where('name', 'like', "%{$search}%");
            })
            ->orderBy('name')
            ->limit($limit)
            ->get(['id', 'name', 'erpnext_docname']);
    }
}