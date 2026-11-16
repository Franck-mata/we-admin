<?php

namespace App\Providers;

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
        // Générer des URLs en HTTPS en production. La détection du HTTPS entrant
        // repose sur les proxies de confiance configurés dans bootstrap/app.php.
        if ($this->app->isProduction()) {
            URL::forceScheme('https');
        }
    }
}
