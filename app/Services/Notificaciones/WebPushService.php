<?php

namespace App\Services\Notificaciones;

use App\Models\PushSubscription;
use Illuminate\Support\Facades\Log;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;

/** Envía notificaciones push del navegador a todas las suscripciones de un usuario. */
class WebPushService
{
    public function configurado(): bool
    {
        return (bool) (config('services.webpush.public_key') && config('services.webpush.private_key'));
    }

    /** @return array{enviados:int, fallidos:int, eliminados:int} */
    public function enviarAUsuario(int $userId, array $payload): array
    {
        $r = ['enviados' => 0, 'fallidos' => 0, 'eliminados' => 0];
        if (!$this->configurado()) return $r;

        $subs = PushSubscription::where('user_id', $userId)->get();
        if ($subs->isEmpty()) return $r;

        $webPush = new WebPush(['VAPID' => [
            'subject' => config('services.webpush.subject'),
            'publicKey' => config('services.webpush.public_key'),
            'privateKey' => config('services.webpush.private_key'),
        ]], ['TTL' => 86400, 'urgency' => 'normal'], 15);
        $webPush->setReuseVAPIDHeaders(true);

        $json = json_encode($payload, JSON_UNESCAPED_UNICODE);
        foreach ($subs as $s) {
            $keys = is_array($s->keys) ? $s->keys : (json_decode((string) $s->keys, true) ?: []);
            if (empty($keys['p256dh']) || empty($keys['auth'])) { $s->delete(); $r['eliminados']++; continue; }
            $webPush->queueNotification(Subscription::create([
                'endpoint' => $s->endpoint,
                'keys' => ['p256dh' => $keys['p256dh'], 'auth' => $keys['auth']],
            ]), $json);
        }

        foreach ($webPush->flush() as $report) {
            if ($report->isSuccess()) { $r['enviados']++; continue; }
            $r['fallidos']++;
            // 404/410: el navegador ya no existe o revocó el permiso → se borra la suscripción
            if ($report->isSubscriptionExpired()) {
                PushSubscription::where('endpoint', $report->getEndpoint())->delete();
                $r['eliminados']++;
            } else {
                Log::warning('WebPush: ' . $report->getReason());
            }
        }

        return $r;
    }
}
