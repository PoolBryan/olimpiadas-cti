<?php

namespace App\Providers;

use App\Routing\ApiControllerDispatcher;
use Illuminate\Routing\Contracts\ControllerDispatcher as ControllerDispatcherContract;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // La tabla personal_access_tokens se crea en database/migrations (framework_tables)
        \Laravel\Sanctum\Sanctum::ignoreMigrations();

        // Las vistas devueltas en /api/* se responden como JSON (ver ApiControllerDispatcher)
        $this->app->singleton(ControllerDispatcherContract::class, fn ($app) => new ApiControllerDispatcher($app));
    }

    public function boot(): void
    {
        // En Windows, PHP suele venir sin certificados raíz (curl.cainfo vacío) y toda
        // llamada HTTPS falla con "cURL error 60". En ese caso se usa el paquete de
        // Mozilla incluido en storage/certs/cacert.pem (https://curl.se/ca/cacert.pem).
        $bundle = env('HTTP_CA_BUNDLE', storage_path('certs/cacert.pem'));
        if (!ini_get('curl.cainfo') && $bundle && is_file($bundle)) {
            \Illuminate\Support\Facades\Http::globalOptions(['verify' => $bundle]);
        }
    }
}
