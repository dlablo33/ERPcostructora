<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RemateComparable extends Model
{
    protected $table = 'remate_comparables';
    protected $fillable = ['remate_id', 'descripcion', 'm2_construccion', 'precio', 'fuente', 'url', 'fecha'];
    protected $casts = ['fecha' => 'date', 'precio' => 'float', 'm2_construccion' => 'float'];
}
