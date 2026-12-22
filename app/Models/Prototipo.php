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
        'costo_m2', 'dias_obra', 'precio_base', 'color', 'descripcion', 'modelo_ruta', 'modelo_nombre', 'modelo_giro'];
    protected $casts = ['m2_construccion' => 'float', 'm2_terreno_min' => 'float', 'banos' => 'float', 'costo_m2' => 'float', 'precio_base' => 'float', 'modelo_giro' => 'integer', 'plano_3d' => 'array'];

    public function inmuebles() { return $this->hasMany(Inmueble::class, 'prototipo_id'); }

    /** Modelo 3D (GLB) para las vistas 3D: url, nombre y giro en grados; null si no tiene. */
    public function modelo3d(): ?array
    {
        return $this->modelo_ruta ? ['url' => route('desarrollos.prototipos.modelo', $this->id) . '?v=' . substr(md5($this->modelo_ruta), 0, 8),
            'nombre' => $this->modelo_nombre, 'giro' => (int) $this->modelo_giro] : null;
    }

    /** Presupuesto de construcción de una vivienda (paramétrico). */
    public function presupuesto(): float
    {
        return round((float) $this->costo_m2 * (float) $this->m2_construccion, 2);
    }
}
