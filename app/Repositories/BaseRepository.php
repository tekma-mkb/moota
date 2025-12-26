<?php

namespace App\Repositories;

use App\Interfaces\RepositoryInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

abstract class BaseRepository implements RepositoryInterface
{
    protected Model $model;
    protected Builder $query;
    protected int $cacheTtl = 3600;

    public function __construct(Model $model)
    {
        $this->model = $model;
        $this->query = $model->newQuery();
    }

    public function all(): Collection
    {
        return $this->model->all();
    }

    public function find(int $id): ?Model
    {
        return $this->model->find($id);
    }

    public function findOrFail(int $id): Model
    {
        return $this->model->findOrFail($id);
    }

    public function findCached(int $id): ?Model
    {
        return Cache::remember(
            "{$this->getModel()->getTable()}:{$id}",
            $this->cacheTtl,
            fn() => $this->find($id)
        );
    }

    public function findOrFailCached(int $id): Model
    {
        return Cache::remember(
            "{$this->getModel()->getTable()}:{$id}",
            $this->cacheTtl,
            fn() => $this->findOrFail($id)
        );
    }

    public function create(array $data): Model
    {
        return $this->model->create($data);
    }

    public function update(int $id, array $data): Model
    {
        $model = $this->findOrFail($id);
        $model->update($data);
        $this->clearCache($id);
        return $model;
    }

    public function delete(int $id): bool
    {
        $model = $this->findOrFail($id);
        $result = $model->delete();
        $this->clearCache($id);
        return $result;
    }

    protected function clearCache(int $id): void
    {
        Cache::forget("{$this->getModel()->getTable()}:{$id}");
    }

    public function with(array $relations): self
    {
        $this->query->with($relations);
        return $this;
    }

    public function withCount(array $relations): self
    {
        $this->query->withCount($relations);
        return $this;
    }

    public function limit(int $limit): self
    {
        $this->query->limit($limit);
        return $this;
    }

    public function offset(int $offset): self
    {
        $this->query->offset($offset);
        return $this;
    }

    public function where(string $column, mixed $value): self
    {
        $this->query->where($column, $value);
        return $this;
    }

    public function whereIn(string $column, array $values): self
    {
        $this->query->whereIn($column, $values);
        return $this;
    }

    public function orderBy(string $column, string $direction = 'asc'): self
    {
        $this->query->orderBy($column, $direction);
        return $this;
    }

    public function get(): Collection
    {
        $result = $this->query->get();
        $this->resetQuery();
        return $result;
    }

    public function first(): ?Model
    {
        $result = $this->query->first();
        $this->resetQuery();
        return $result;
    }

    protected function resetQuery(): void
    {
        $this->query = $this->model->newQuery();
    }

    public function getModel(): Model
    {
        return $this->model;
    }

    public function getQuery(): Builder
    {
        return $this->query;
    }
}