<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ObraAvance extends Model
{
    protected $table = 'inm_obra_avance';
    protected $fillable = ['inmueble_id', 'etapa', 'porcentaje', 'fecha_inicio', 'fecha_fin', 'updated_by'];
    protected $casts = ['porcentaje' => 'float', 'fecha_inicio' => 'date', 'fecha_fin' => 'date'];

    public function inmueble() { return $this->belongsTo(Inmueble::class, 'inmueble_id'); }
}
