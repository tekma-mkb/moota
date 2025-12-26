<?php

namespace App\Providers;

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
        $this->app->bind(AddressRepository::class);
        $this->app->bind(CustomerRepository::class);
        $this->app->bind(DeliveryNoteRepository::class);
        $this->app->bind(ItemRepository::class);
        $this->app->bind(ShipmentRepository::class);
        $this->app->bind(UserRepository::class);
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