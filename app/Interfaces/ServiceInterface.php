<?php

namespace App\Interfaces;

interface ServiceInterface
{
    public function getAll(array $filters = []): array;

    public function findById(int $id): ?array;

    public function create(array $data): array;

    public function update(int $id, array $data): array;

    public function delete(int $id): bool;

    public function paginate(int $page = 1, int $perPage = 15): array;
}