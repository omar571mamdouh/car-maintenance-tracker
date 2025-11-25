<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Models\MaintenanceRecord;
use App\Observers\MaintenanceRecordObserver;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
            MaintenanceRecord::observe(MaintenanceRecordObserver::class);

    }
}
