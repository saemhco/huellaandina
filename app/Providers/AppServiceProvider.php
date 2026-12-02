<?php

namespace App\Providers;

use Illuminate\Http\Resources\Json\JsonResource;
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
        // El envelope {success, message, data} ya envuelve la respuesta.
        // Sin esto, cada Resource agregaría otra clave "data".
        JsonResource::withoutWrapping();
    }
}
