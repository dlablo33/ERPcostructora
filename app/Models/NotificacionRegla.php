<?php

namespace App\Models;

use App\Notificaciones\Catalogo;
use Illuminate\Database\Eloquent\Model;

class NotificacionRegla extends Model
{
    protected $table = 'notificacion_reglas';

    protected $fillable = ['evento', 'roles', 'usuarios', 'incluir_involucrados', 'canal_sistema', 'canal_push',
        'canal_email', 'prioridad', 'activo', 'updated_by'];

    protected $casts = [
        'roles' => 'array', 'usuarios' => 'array', 'incluir_involucrados' => 'boolean', 'canal_sistema' => 'boolean',
        'canal_push' => 'boolean', 'canal_email' => 'boolean', 'activo' => 'boolean',
    ];

    /** Regla del evento; si no existe se crea con los valores por defecto del catálogo. */
    public static function paraEvento(string $evento): ?self
    {
        $def = Catalogo::evento($evento);
        if (!$def) return null;

        return static::firstOrCreate(['evento' => $evento], [
            'roles' => $def['regla']['roles'] ?? ['Administrador'],
            'usuarios' => [],
            'incluir_involucrados' => true,
            'canal_sistema' => true,
            'canal_push' => $def['regla']['push'] ?? false,
            'canal_email' => $def['regla']['email'] ?? false,
            'prioridad' => $def['regla']['prioridad'] ?? 'normal',
            'activo' => true,
        ]);
    }
}
