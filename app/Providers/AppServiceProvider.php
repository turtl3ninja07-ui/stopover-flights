<?php

namespace App\Providers;

use App\Flights\DemoFareProvider;
use App\Flights\FareProvider;
use App\Flights\TravelpayoutsProvider;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(FareProvider::class, fn () => config('flights.demo')
            ? new DemoFareProvider
            : TravelpayoutsProvider::fromConfig());
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
