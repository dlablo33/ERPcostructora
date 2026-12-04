<?php

namespace App\Console\Commands;

use App\Mail\NotificacionMail;
use App\Models\NotificacionPreferencia;
use App\Models\Notification;
use App\Models\User;
use App\Services\Notificaciones\Notificador;
use Illuminate\Console\Command;

/** Correo diario (7:30) con los avisos que cada usuario pidió recibir juntos en lugar de uno por uno. */
class NotificacionesResumen extends Command
{
    protected $signature = 'notificaciones:resumen';
    protected $description = 'Envía el correo de resumen diario a quien lo tiene activado';

    public function handle(): int
    {
        $ids = NotificacionPreferencia::where('evento', '*')->where('resumen_diario', true)->pluck('user_id');
        $usuarios = User::whereIn('id', $ids)->whereNull('deleted_at')->where('estatus', 'Activo')->whereNotNull('email')->get();
        [$mailer, $from, $nombre] = Notificador::mailer();

        $enviados = 0;
        foreach ($usuarios as $u) {
            $avisos = Notification::where('user_id', $u->id)->where('para_resumen', true)->whereNull('email_enviado_at')
                ->where('created_at', '>=', now()->subDays(3))->orderByDesc('created_at')->limit(100)->get();
            if ($avisos->isEmpty()) continue;
            try {
                $mailer->to($u->email)->send(new NotificacionMail($avisos, 'Resumen: ' . $avisos->count() . ' aviso(s) del ' . now()->format('d/m/Y'), $from, $nombre));
                Notification::whereIn('id', $avisos->pluck('id'))->update(['email_enviado_at' => now()]);
                $enviados++;
            } catch (\Throwable $e) {
                $this->error("{$u->email}: " . $e->getMessage());
                \Log::error("notificaciones:resumen {$u->id}: " . $e->getMessage());
            }
        }
        $this->info("Resúmenes enviados: $enviados");
        return self::SUCCESS;
    }
}
