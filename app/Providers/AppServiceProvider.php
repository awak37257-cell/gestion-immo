<?php

namespace App\Providers;

use App\Models\AccountRequest;
use App\Models\Agence;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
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
        Schema::defaultStringLength(191);

        // Compteurs de la barre latérale du super-admin.
        View::composer('layouts.admin', function ($view) {
            $view->with([
                'pendingRequests' => AccountRequest::where('status', 'pending')->count(),
                'lateNav' => Agence::where('statut', '!=', 'suspendu')
                    ->where(fn ($q) => $q->whereNull('abonne_jusqu_au')->orWhereDate('abonne_jusqu_au', '<', today()))
                    ->count(),
            ]);
        });
    }
}
