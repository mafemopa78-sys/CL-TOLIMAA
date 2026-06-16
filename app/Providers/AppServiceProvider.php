<?php

namespace App\Providers;

use App\Models\Guia;
use App\Observers\GuiaObserver;

use Illuminate\Support\Facades\URL;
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
        Guia::observe(GuiaObserver::class);

        // En producción (Railway sirve por HTTPS detrás de un proxy) forzamos el
        // esquema https en todas las URLs generadas (asset(), route(), url())
        // para evitar bloqueos de "mixed content" que rompen el CSS/JS del panel.
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }
    }
}
