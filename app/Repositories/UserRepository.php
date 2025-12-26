<?php

namespace App\Repositories;

use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class UserRepository extends BaseRepository
{
    public function __construct(User $model)
    {
        parent::__construct($model);
    }

    public function findByEmail(string $email): ?User
    {
        return $this->model->where('email', $email)->first();
    }

    public function withCreatedShipments(): self
    {
        return $this->with('createdShipments');
    }

    public function withUpdatedShipments(): self
    {
        return $this->with('updatedShipments');
    }
}