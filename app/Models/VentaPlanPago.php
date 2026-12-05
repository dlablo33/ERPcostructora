<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VentaPlanPago extends Model
{
    protected $table = 'inm_venta_plan';
    protected $fillable = ['venta_id', 'numero', 'tipo', 'concepto', 'fecha_vencimiento', 'monto'];
    protected $casts = ['fecha_vencimiento' => 'date', 'monto' => 'float'];
}
