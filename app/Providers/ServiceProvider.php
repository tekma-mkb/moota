<?php

namespace App\Providers;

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
        $this->app->bind(CustomerService::class);
        $this->app->bind(ItemService::class);
        $this->app->bind(AddressService::class);
        $this->app->bind(ShipmentService::class);
        $this->app->bind(DeliveryNoteService::class);
    }

    public function boot(): void
    {
        //
    }
}