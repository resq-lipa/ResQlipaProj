<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Models\IncidentReport;
use App\Observers\IncidentReportObserver;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // One lookup of the logged-in user per request.
        $this->app->scoped(\App\Services\ReportScope::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        IncidentReport::observe(IncidentReportObserver::class);
        \App\Models\User::observe(\App\Observers\UserObserver::class);
    }
}
