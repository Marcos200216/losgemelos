<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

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
                foreach ([
            \App\Models\Sale::class,
            \App\Models\Expense::class,
            \App\Models\Purchase::class,
            \App\Models\PurchasePayment::class,
            \App\Models\CashMovement::class,
        ] as $modelo) {
            $modelo::creating(function () {
                app(\App\Services\CashService::class)->ensureUpToDate();
            });
        }
    }
}
