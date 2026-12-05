<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * The Artisan commands provided by your application.
     *
     * @var array
     */
    protected $commands = [
        \App\Console\Commands\GenerarListaAsistenciaDiaria::class,
    ];

    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void
    {
        // Programar la generación automática de lista de asistencia diaria a las 6:00 AM
        $schedule->command('asistencia:generar-lista')->dailyAt('06:00');
        $schedule->command('facturas:sincronizar-estatus --dias=30')->dailyAt('02:00');

        // Notificaciones: revisión diaria, resumen por correo y limpieza semanal
        $schedule->command('notificaciones:diarias')->dailyAt('08:00')->timezone('America/Mexico_City')->withoutOverlapping();
        $schedule->command('notificaciones:resumen')->dailyAt('07:30')->timezone('America/Mexico_City')->withoutOverlapping();
        $schedule->command('tareas:sincronizar')->hourly()->withoutOverlapping();
        $schedule->command('inmuebles:apartados')->dailyAt('00:15')->timezone('America/Mexico_City')->withoutOverlapping();
        $schedule->command('notificaciones:limpiar')->weeklyOn(0, '03:00')->timezone('America/Mexico_City');
    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}