<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Evento del calendario de la licitación (publicación, visita, junta, apertura, fallo, firma…). */
class LicitacionEvento extends Model
{
    protected $table = 'licitacion_eventos';

    protected $guarded = ['id', 'licitacion_id', 'created_at', 'updated_at'];

    protected $casts = ['fecha_hora' => 'datetime', 'asistio' => 'boolean'];

    public function licitacion()
    {
        return $this->belongsTo(Licitacion::class);
    }
}
