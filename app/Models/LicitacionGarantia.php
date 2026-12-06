<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Garantía de la licitación o del contrato: seriedad, anticipo, cumplimiento, vicios ocultos. */
class LicitacionGarantia extends Model
{
    protected $table = 'licitacion_garantias';

    protected $guarded = ['id', 'licitacion_id', 'created_at', 'updated_at'];

    protected $casts = ['monto' => 'decimal:2', 'porcentaje' => 'decimal:2', 'fecha_emision' => 'date', 'vigencia_hasta' => 'date'];

    public function licitacion()
    {
        return $this->belongsTo(Licitacion::class);
    }
}
