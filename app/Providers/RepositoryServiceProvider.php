<?php

namespace App\Providers;

use App\Interfaces\RepositoryInterface;
use App\Repositories\AddressRepository;
use App\Repositories\CustomerRepository;
use App\Repositories\DeliveryNoteRepository;
use App\Repositories\ItemRepository;
use App\Repositories\ShipmentRepository;
use App\Repositories\UserRepository;
use Illuminate\Support\ServiceProvider;

class RepositoryServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(RepositoryInterface::class, function ($app) {
            return new AddressRepository($app->make(\App\Models\Address::class));
        });
    }

    public function provides(): array
    {
        return [
            AddressRepository::class,
            CustomerRepository::class,
            DeliveryNoteRepository::class,
            ItemRepository::class,
            ShipmentRepository::class,
            UserRepository::class,
        ];
    }
}