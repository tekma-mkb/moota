<?php

namespace App\Providers;

use App\Interfaces\ServiceInterface;
use App\Services\AddressService;
use App\Services\CustomerService;
use App\Services\DeliveryNoteService;
use App\Services\ItemService;
use App\Services\ShipmentService;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(CustomerService::class, function ($app) {
            return new CustomerService($app->make(CustomerRepository::class));
        });

        $this->app->bind(ItemService::class, function ($app) {
            return new ItemService($app->make(ItemRepository::class));
        });

        $this->app->bind(AddressService::class, function ($app) {
            return new AddressService($app->make(AddressRepository::class));
        });

        $this->app->bind(ShipmentService::class, function ($app) {
            return new ShipmentService($app->make(ShipmentRepository::class));
        });

        $this->app->bind(DeliveryNoteService::class, function ($app) {
            return new DeliveryNoteService($app->make(DeliveryNoteRepository::class));
        });
    }

    public function boot(): void
    {
        //
    }
}