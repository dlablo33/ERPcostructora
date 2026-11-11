<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Expediente extends Model
{
    use HasFactory;

    protected $table = 'expedientes';
    protected $primaryKey = 'expediente_id';

    protected $fillable = [
        'plantilla_id',
        'cat_tipo_expediente_id',
        'fecha_expediente',
        'descripcion',
        'estatus',
        'autorizador_id',
        'fecha_autorizacion',
        'comentarios_resolucion',
        'fecha_resolucion',
    ];

    protected $casts = [
        'fecha_expediente'    => 'date',
        'fecha_autorizacion'  => 'date',
        'fecha_resolucion'    => 'date',
    ];

    /**
     * Relación con el tipo de expediente
     */
    public function tipoExpediente()
    {
        return $this->belongsTo(
            CatTipoExpediente::class,
            'cat_tipo_expediente_id',
            'cat_tipo_expediente_id'
        );
    }

    public function empleado()
    {
        return $this->belongsTo(Plantilla::class, 'plantilla_id', 'plantilla_id');
    }
}