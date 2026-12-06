<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Presupuesto de obra con precios unitarios (propuesta económica). */
class PuPresupuesto extends Model
{
    use SoftDeletes;

    protected $table = 'pu_presupuestos';

    protected $guarded = ['id', 'created_at', 'updated_at', 'deleted_at'];

    protected $casts = [
        'fecha_base' => 'date', 'fecha_inicio' => 'date', 'plazo_dias' => 'integer',
        'pct_indirectos_oficina' => 'float', 'pct_indirectos_campo' => 'float', 'pct_financiamiento' => 'float',
        'pct_utilidad' => 'float', 'pct_cargos_adicionales' => 'float', 'pct_herramienta' => 'float',
        'fsr' => 'array', 'indirectos' => 'array',
    ];

    public function licitacion()
    {
        return $this->belongsTo(Licitacion::class);
    }

    public function insumos()
    {
        return $this->hasMany(PuInsumo::class, 'presupuesto_id')->orderBy('tipo')->orderBy('clave');
    }

    public function conceptos()
    {
        return $this->hasMany(PuConcepto::class, 'presupuesto_id')->orderBy('orden')->orderBy('id');
    }
}
