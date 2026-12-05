<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class InmuebleCosto extends Model
{
    use SoftDeletes;

    protected $table = 'inmueble_costos';
    protected $fillable = ['inmueble_id', 'categoria', 'concepto', 'monto', 'fecha', 'referencia', 'created_by'];
    protected $casts = ['monto' => 'float', 'fecha' => 'date'];
}
