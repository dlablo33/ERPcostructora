<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VentaCobro extends Model
{
    protected $table = 'inm_venta_cobros';
    protected $fillable = ['venta_id', 'fecha', 'monto', 'forma', 'referencia', 'cuenta_bancaria_id', 'deposito_id', 'notas',
        'anulado_at', 'anulado_por', 'motivo_anulacion', 'created_by'];
    protected $casts = ['fecha' => 'date', 'monto' => 'float', 'anulado_at' => 'datetime'];

    public function venta() { return $this->belongsTo(VentaInmueble::class, 'venta_id'); }
    public function creador() { return $this->belongsTo(User::class, 'created_by'); }
}
