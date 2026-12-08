<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Dinero recibido del inquilino; se aplica a los cargos (del más antiguo al más nuevo). */
class ArrendamientoCobro extends Model
{
    protected $table = 'arrendamiento_cobros';
    protected $fillable = ['arrendamiento_id', 'folio', 'fecha', 'monto', 'forma', 'referencia', 'cuenta_bancaria_id', 'deposito_id',
        'complemento_pago_id', 'notas', 'anulado_at', 'anulado_por', 'motivo_anulacion', 'created_by'];
    protected $casts = ['fecha' => 'date', 'anulado_at' => 'datetime', 'monto' => 'float'];

    public function arrendamiento() { return $this->belongsTo(Arrendamiento::class, 'arrendamiento_id'); }
    public function aplicaciones() { return $this->hasMany(ArrendamientoAplicacion::class, 'cobro_id'); }
}
