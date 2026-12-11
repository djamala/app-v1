<?php

namespace App\Providers;

use App\Services\CreditService;
use App\Services\RecuService;
use App\Services\StockService;
use App\Services\SyncService;
use App\Services\VenteService;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(StockService::class);
        $this->app->singleton(CreditService::class);
        $this->app->singleton(VenteService::class);
        $this->app->singleton(RecuService::class);
        $this->app->singleton(SyncService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Vite::prefetch(concurrency: 3);
    }
}
