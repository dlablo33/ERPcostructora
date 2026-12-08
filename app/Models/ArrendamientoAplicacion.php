<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ArrendamientoAplicacion extends Model
{
    protected $table = 'arrendamiento_aplicaciones';
    protected $fillable = ['cobro_id', 'cargo_id', 'monto'];
    protected $casts = ['monto' => 'float'];

    public function cobro() { return $this->belongsTo(ArrendamientoCobro::class, 'cobro_id'); }
    public function cargo() { return $this->belongsTo(ArrendamientoCargo::class, 'cargo_id'); }
}
