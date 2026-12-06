<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Concepto del catálogo (o básico / auxiliar) con su análisis de precio unitario. */
class PuConcepto extends Model
{
    protected $table = 'pu_conceptos';

    protected $guarded = ['id', 'presupuesto_id', 'created_at', 'updated_at', 'costo_directo', 'precio_unitario', 'desglose'];

    protected $casts = [
        'es_basico' => 'boolean', 'cantidad' => 'float', 'pct_herramienta' => 'float', 'costo_directo' => 'float',
        'precio_unitario' => 'float', 'desglose' => 'array', 'programa' => 'array', 'orden' => 'integer',
    ];

    public function presupuesto()
    {
        return $this->belongsTo(PuPresupuesto::class, 'presupuesto_id');
    }

    public function matriz()
    {
        return $this->hasMany(PuMatriz::class, 'concepto_id')->orderBy('orden')->orderBy('id');
    }
}
