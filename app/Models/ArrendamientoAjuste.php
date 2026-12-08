<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Cambio de la renta desde una fecha: ajuste por INPC, convenio entre las partes o renovación (que además mueve el fin). */
class ArrendamientoAjuste extends Model
{
    protected $table = 'arrendamiento_ajustes';
    protected $fillable = ['arrendamiento_id', 'tipo', 'fecha_aplica', 'renta_anterior', 'renta_nueva', 'muebles_anterior', 'muebles_nueva',
        'mantenimiento_anterior', 'mantenimiento_nuevo', 'porcentaje', 'inpc_inicial_periodo', 'inpc_inicial', 'inpc_final_periodo', 'inpc_final',
        'fecha_fin_anterior', 'fecha_fin_nueva', 'cargos_actualizados', 'motivo', 'created_by'];
    protected $casts = [
        'fecha_aplica' => 'date', 'fecha_fin_anterior' => 'date', 'fecha_fin_nueva' => 'date',
        'renta_anterior' => 'float', 'renta_nueva' => 'float', 'muebles_anterior' => 'float', 'muebles_nueva' => 'float',
        'mantenimiento_anterior' => 'float', 'mantenimiento_nuevo' => 'float', 'porcentaje' => 'float', 'inpc_inicial' => 'float', 'inpc_final' => 'float',
    ];

    public const TIPOS = ['inpc' => 'Ajuste por INPC', 'convenio' => 'Convenio de renta', 'renovacion' => 'Renovación'];
}
