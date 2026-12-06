<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Renglón de la matriz de un concepto: un insumo o un básico, con su cantidad por unidad. */
class PuMatriz extends Model
{
    protected $table = 'pu_matriz';

    protected $guarded = ['id', 'created_at', 'updated_at'];

    protected $casts = ['cantidad' => 'float', 'desperdicio' => 'float', 'orden' => 'integer'];
}
