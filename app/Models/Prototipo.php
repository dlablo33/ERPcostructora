<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Modelo de vivienda de un desarrollo: superficie, distribución, costo paramétrico y precio base. */
class Prototipo extends Model
{
    use SoftDeletes;

    protected $table = 'inm_prototipos';
    protected $fillable = ['proyecto_id', 'nombre', 'm2_construccion', 'm2_terreno_min', 'recamaras', 'banos', 'niveles', 'estacionamientos',
        'costo_m2', 'dias_obra', 'precio_base', 'color', 'descripcion'];
    protected $casts = ['m2_construccion' => 'float', 'm2_terreno_min' => 'float', 'banos' => 'float', 'costo_m2' => 'float', 'precio_base' => 'float'];

    public function inmuebles() { return $this->hasMany(Inmueble::class, 'prototipo_id'); }

    /** Presupuesto de construcción de una vivienda (paramétrico). */
    public function presupuesto(): float
    {
        return round((float) $this->costo_m2 * (float) $this->m2_construccion, 2);
    }
}
