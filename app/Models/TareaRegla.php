<?php

namespace App\Models;

use App\Tareas\TiposTarea;
use Illuminate\Database\Eloquent\Model;

class TareaRegla extends Model
{
    protected $table = 'tarea_reglas';

    protected $fillable = ['tipo', 'rol', 'usuario_id', 'dias', 'prioridad', 'activo', 'updated_by'];

    protected $casts = ['activo' => 'boolean', 'dias' => 'integer', 'usuario_id' => 'integer'];

    /** Regla del tipo; si no existe se crea con los valores por defecto del catálogo. */
    public static function paraTipo(string $tipo): ?self
    {
        $def = TiposTarea::tipo($tipo);
        if (!$def) return null;

        return static::firstOrCreate(['tipo' => $tipo], [
            'rol' => $def['rol'] ?? 'Administrador',
            'dias' => $def['dias'] ?? 2,
            'prioridad' => $def['prioridad'] ?? 'medium',
            'activo' => true,
        ]);
    }
}
