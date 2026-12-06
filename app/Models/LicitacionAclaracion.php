<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Pregunta y respuesta de la junta de aclaraciones; las respuestas forman parte de las bases. */
class LicitacionAclaracion extends Model
{
    protected $table = 'licitacion_aclaraciones';

    protected $guarded = ['id', 'licitacion_id', 'created_at', 'updated_at'];

    protected $casts = ['afecta_propuesta' => 'boolean', 'numero' => 'integer'];

    public function licitacion()
    {
        return $this->belongsTo(Licitacion::class);
    }
}
