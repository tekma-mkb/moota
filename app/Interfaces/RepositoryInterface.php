<?php

namespace App\Interfaces;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

interface RepositoryInterface
{
    public function all(): Collection;

    public function find(int $id): ?Model;

    public function findOrFail(int $id): Model;

    public function create(array $data): Model;

    public function update(int $id, array $data): Model;

    public function delete(int $id): bool;

    public function with(array $relations): self;

    public function where(string $column, mixed $value): self;

    public function whereIn(string $column, array $values): self;

    public function orderBy(string $column, string $direction = 'asc'): self;

    public function get(): Collection;

    public function first(): ?Model;
}