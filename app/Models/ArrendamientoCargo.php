<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Lo que el inquilino debe: una renta del calendario, el depósito, un moratorio o un cargo extra. */
class ArrendamientoCargo extends Model
{
    protected $table = 'arrendamiento_cargos';
    protected $fillable = ['arrendamiento_id', 'numero', 'tipo', 'concepto', 'periodo_desde', 'periodo_hasta', 'fecha_vencimiento', 'lineas',
        'exento', 'gravado', 'iva', 'total', 'factura_id', 'origen_cargo_id', 'cancelado_at', 'motivo_cancelacion', 'created_by'];
    protected $casts = [
        'periodo_desde' => 'date', 'periodo_hasta' => 'date', 'fecha_vencimiento' => 'date', 'cancelado_at' => 'datetime', 'lineas' => 'array',
        'exento' => 'float', 'gravado' => 'float', 'iva' => 'float', 'total' => 'float',
    ];

    /** 'factura' = se factura (el depósito en garantía no es ingreso: no lleva CFDI). */
    public const TIPOS = [
        'renta' => ['nombre' => 'Renta', 'factura' => true],
        'deposito' => ['nombre' => 'Depósito en garantía', 'factura' => false],
        'moratorio' => ['nombre' => 'Intereses moratorios', 'factura' => true],
        'servicio' => ['nombre' => 'Servicio', 'factura' => true],
        'penalizacion' => ['nombre' => 'Penalización', 'factura' => true],
        'danos' => ['nombre' => 'Daños y faltantes', 'factura' => true],
        'diferencia' => ['nombre' => 'Diferencia por ajuste de renta', 'factura' => true],
        'otro' => ['nombre' => 'Otro cargo', 'factura' => true],
    ];

    public function arrendamiento() { return $this->belongsTo(Arrendamiento::class, 'arrendamiento_id'); }
    public function aplicaciones() { return $this->hasMany(ArrendamientoAplicacion::class, 'cargo_id'); }
}
