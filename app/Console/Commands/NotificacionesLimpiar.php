<?php

namespace App\Console\Commands;

use App\Models\Notification;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/** Mantenimiento semanal: borra avisos leídos viejos y trabajos fallidos antiguos de la cola. */
class NotificacionesLimpiar extends Command
{
    protected $signature = 'notificaciones:limpiar {--dias=90 : Antigüedad mínima de los avisos leídos a borrar}';
    protected $description = 'Borra notificaciones leídas antiguas y trabajos fallidos viejos';

    public function handle(): int
    {
        $dias = max(7, (int) $this->option('dias'));
        $leidas = Notification::whereNotNull('read_at')->where('created_at', '<', now()->subDays($dias))->delete();
        // Las no leídas se conservan el doble de tiempo
        $viejas = Notification::whereNull('read_at')->where('created_at', '<', now()->subDays($dias * 2))->delete();
        $fallidos = DB::table('failed_jobs')->where('failed_at', '<', now()->subDays(30))->delete();

        $this->info("Leídas borradas: $leidas · no leídas muy antiguas: $viejas · trabajos fallidos: $fallidos");
        return self::SUCCESS;
    }
}
