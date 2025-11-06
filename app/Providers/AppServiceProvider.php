<?php

namespace App\Providers;

use App\Services\ErpNext\ErpNextSettings;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(ErpNextSettings::class, static fn () => ErpNextSettings::fromStore());
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
