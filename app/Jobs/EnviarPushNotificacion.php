<?php

namespace App\Jobs;

use App\Models\Notification;
use App\Services\Notificaciones\WebPushService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;

class EnviarPushNotificacion implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 2;

    public function __construct(public int $notificationId) {}

    public function handle(WebPushService $push): void
    {
        $n = Notification::find($this->notificationId);
        if (!$n || $n->push_enviado_at) return;

        $r = $push->enviarAUsuario($n->user_id, [
            'id' => $n->id,
            'type' => $n->type,
            'title' => $n->title,
            'body' => $n->body,
            'url' => $n->url ? url($n->url) : url('/notificaciones'),
            'tag' => 'notif-' . $n->id,
        ]);
        if ($r['enviados'] > 0) $n->update(['push_enviado_at' => now()]);
    }
}
