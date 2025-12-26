<?php

namespace App\Repositories;

use App\Models\Item;
use Illuminate\Database\Eloquent\Collection;

class ItemRepository extends BaseRepository
{
    public function __construct(Item $model)
    {
        parent::__construct($model);
    }

    public function getForForm(): Collection
    {
        return $this->model->select(['id', 'name', 'uom', 'weight', 'dimension'])
            ->orderBy('name')
            ->get();
    }

    public function getOrderedByName(): Collection
    {
        return $this->model->orderBy('name')->get(['id', 'name', 'uom', 'weight', 'dimension']);
    }

    public function searchByName(string $search): Collection
    {
        return $this->model->where('name', 'like', "%{$search}%")
            ->orderBy('name')
            ->get();
    }
}