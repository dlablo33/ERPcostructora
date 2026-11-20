<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GastoReasignacion extends Model
{
    protected $table = 'gasto_reasignaciones';

    protected $fillable = [
        'gasto_proyecto_id',
        'proyecto_origen_id',
        'proyecto_destino_id',
        'proveedor_origen_id',
        'proveedor_destino_id',
        'monto',
        'motivo',
        'reasignado_por',
    ];

    public function gasto(): BelongsTo
    {
        return $this->belongsTo(GastoProyecto::class, 'gasto_proyecto_id');
    }

    public function proyectoOrigen(): BelongsTo
    {
        return $this->belongsTo(Proyecto::class, 'proyecto_origen_id');
    }

    public function proyectoDestino(): BelongsTo
    {
        return $this->belongsTo(Proyecto::class, 'proyecto_destino_id');
    }

    public function reasignadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reasignado_por');
    }
}