<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Licitante en el acta de apertura (incluida nuestra empresa) con su monto y solvencia. */
class LicitacionParticipante extends Model
{
    protected $table = 'licitacion_participantes';

    protected $guarded = ['id', 'licitacion_id', 'created_at', 'updated_at'];

    protected $casts = ['es_nuestra' => 'boolean', 'monto_propuesta' => 'decimal:2', 'solvente_tecnica' => 'boolean', 'solvente_economica' => 'boolean', 'ganador' => 'boolean'];

    public function licitacion()
    {
        return $this->belongsTo(Licitacion::class);
    }
}
