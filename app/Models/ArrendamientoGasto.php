<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Gasto del arrendador sobre el inmueble (predial, reparaciones, seguro, administración…): resta a la rentabilidad. */
class ArrendamientoGasto extends Model
{
    use SoftDeletes;

    protected $table = 'arrendamiento_gastos';
    protected $fillable = ['inmueble_id', 'arrendamiento_id', 'fecha', 'categoria', 'concepto', 'monto', 'proveedor_id', 'programacion_pago_id', 'incidencia_id', 'created_by'];
    protected $casts = ['fecha' => 'date', 'monto' => 'float'];

    public const CATEGORIAS = ['predial' => 'Predial', 'mantenimiento' => 'Mantenimiento', 'reparacion' => 'Reparación', 'condominio' => 'Cuota de condominio',
        'seguro' => 'Seguro', 'servicios' => 'Servicios (agua, luz, gas)', 'administracion' => 'Administración', 'comision' => 'Comisión de renta',
        'legal' => 'Legal / póliza', 'otro' => 'Otro'];
}
