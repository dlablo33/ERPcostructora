<?php

namespace App\Jobs;

use App\Mail\NotificacionMail;
use App\Models\Notification;
use App\Services\Notificaciones\Notificador;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;

class EnviarCorreoNotificacion implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 3;
    public array $backoff = [60, 300];

    public function __construct(public int $notificationId) {}

    public function handle(): void
    {
        $n = Notification::with('user')->find($this->notificationId);
        if (!$n || $n->email_enviado_at || !$n->user || !$n->user->email) return;

        [$mailer, $from, $nombre] = Notificador::mailer();
        $mailer->to($n->user->email)->send(new NotificacionMail([$n], $n->title, $from, $nombre));
        $n->update(['email_enviado_at' => now()]);
    }
}
