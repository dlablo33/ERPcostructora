<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Requisito de las bases por sobre (legal / técnico / económico) con responsable y estatus. */
class LicitacionRequisito extends Model
{
    protected $table = 'licitacion_requisitos';

    protected $guarded = ['id', 'licitacion_id', 'created_at', 'updated_at'];

    protected $casts = ['obligatorio' => 'boolean', 'fecha_compromiso' => 'date', 'orden' => 'integer'];

    public function licitacion()
    {
        return $this->belongsTo(Licitacion::class);
    }
}
