<?php

namespace App\Console\Commands;

use App\Models\Config\NotificationTemplate;
use App\Models\NotificacionRegla;
use App\Notificaciones\Catalogo;
use Illuminate\Console\Command;

/**
 * Crea la regla y la plantilla editable (código notif.<evento>) de cada evento del catálogo que
 * aún no las tenga. Nunca sobrescribe lo que el administrador ya cambió.
 */
class NotificacionesSincronizarCatalogo extends Command
{
    protected $signature = 'notificaciones:sincronizar-catalogo';
    protected $description = 'Crea reglas y plantillas faltantes para los eventos de notificación';

    public function handle(): int
    {
        $reglas = $plantillas = 0;
        foreach (Catalogo::eventos() as $clave => $def) {
            if (!NotificacionRegla::where('evento', $clave)->exists()) {
                NotificacionRegla::paraEvento($clave);
                $reglas++;
            }
            $tpl = NotificationTemplate::firstOrCreate(['code' => 'notif.' . $clave], [
                'name' => 'Aviso: ' . $def['nombre'],
                'type' => 'notification',
                'category' => Catalogo::MODULOS[$def['modulo']] ?? 'Sistema',
                'subject' => $def['titulo'],
                'body' => $def['cuerpo'],
                'available_variables' => collect($def['variables'])->map(fn ($v) => '{' . $v . '}')->all(),
                'is_active' => true,
                'is_default' => true,
            ]);
            if ($tpl->wasRecentlyCreated) $plantillas++;
        }
        $this->info("Reglas nuevas: $reglas · plantillas nuevas: $plantillas");
        return self::SUCCESS;
    }
}
