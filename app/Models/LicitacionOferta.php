<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LicitacionOferta extends Model
{
    protected $table = 'licitacion_ofertas';

    protected $fillable = [
        'licitacion_id', 'version', 'moneda', 'conceptos', 'costo', 'importe', 'created_by',
        'presentada_at', 'presentada_por', 'acuse',
        'adjudicada_at', 'adjudicada_por', 'referencia_fallo', 'proyecto_id',
    ];

    protected $casts = [
        'conceptos' => 'array',
        'costo' => 'decimal:2',
        'importe' => 'decimal:2',
        'presentada_at' => 'datetime',
        'adjudicada_at' => 'datetime',
    ];
}
