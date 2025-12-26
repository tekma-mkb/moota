<?php

namespace App\Services;

use App\Interfaces\RepositoryInterface;
use App\Interfaces\ServiceInterface;
use Illuminate\Support\Collection;

abstract class BaseService implements ServiceInterface
{
    protected RepositoryInterface $repository;

    public function __construct(RepositoryInterface $repository)
    {
        $this->repository = $repository;
    }

    public function getAll(array $filters = []): array
    {
        if (empty($filters)) {
            return $this->repository->all()->toArray();
        }

        $query = $this->repository;

        foreach ($filters as $key => $value) {
            if ($value !== null) {
                $query = $query->where($key, $value);
            }
        }

        return $query->get()->toArray();
    }

    public function findById(int $id): ?array
    {
        $model = $this->repository->find($id);
        return $model ? $model->toArray() : null;
    }

    public function create(array $data): array
    {
        $model = $this->repository->create($data);
        return $model->toArray();
    }

    public function update(int $id, array $data): array
    {
        $model = $this->repository->update($id, $data);
        return $model->toArray();
    }

    public function delete(int $id): bool
    {
        return $this->repository->delete($id);
    }

    public function paginate(int $page = 1, int $perPage = 15): array
    {
        $paginator = $this->repository
            ->limit($perPage)
            ->offset(($page - 1) * $perPage)
            ->get();

        return [
            'data' => $paginator->toArray(),
            'current_page' => $page,
            'per_page' => $perPage,
            'total' => $paginator->count(),
        ];
    }
}