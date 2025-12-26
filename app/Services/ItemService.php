<?php

namespace App\Services;

use App\Repositories\ItemRepository;

class ItemService extends BaseService
{
    protected ItemRepository $repository;

    public function __construct(ItemRepository $repository)
    {
        $this->repository = $repository;
    }

    public function getOrderedItems(): array
    {
        return $this->repository->getOrderedByName()->toArray();
    }

    public function searchItems(string $search): array
    {
        return $this->repository->searchByName($search)->toArray();
    }

    public function getItemsForForm(): array
    {
        return $this->repository->getForForm()->toArray();
    }
}