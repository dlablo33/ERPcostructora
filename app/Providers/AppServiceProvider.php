<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Carbon\Carbon;
use App\Models\Asistencia;
use App\Observers\AsistenciaObserver;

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
        // Observer de Asistencia
        Asistencia::observe(AsistenciaObserver::class);

        // Avisos automáticos (campana / push / correo) al crear o cambiar registros clave
        \App\Notificaciones\Disparadores::registrar();

        // Tareas automáticas: se abren y cierran solas según el estado de los registros
        \App\Tareas\Enganches::registrar();

        // Forzar Carbon en español para todo el proyecto
        Carbon::setLocale(config('app.locale', 'es'));

        // (Opcional) Locale del sistema para strftime() y PhpSpreadsheet
        setlocale(LC_TIME, 'es_MX.UTF-8', 'es_MX', 'es_ES.UTF-8', 'es_ES', 'Spanish');
    }
}