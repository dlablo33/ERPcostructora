<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Insumo del presupuesto: material, mano de obra (salario base × FSR), equipo (costo horario) o subcontrato. */
class PuInsumo extends Model
{
    protected $table = 'pu_insumos';

    protected $guarded = ['id', 'presupuesto_id', 'created_at', 'updated_at'];

    protected $casts = ['costo' => 'float', 'costo_real' => 'float', 'fsr' => 'float', 'datos' => 'array'];

    public function presupuesto()
    {
        return $this->belongsTo(PuPresupuesto::class, 'presupuesto_id');
    }
}
