<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CatTipoExpediente extends Model
{
    use HasFactory;

    protected $table = 'cat_tipos_expedientes';
    protected $primaryKey = 'cat_tipo_expediente_id';

    protected $fillable = [
        'nombre',
        'descripcion',
        'requiere_comprobante',
        'dias_maximos',
        'activo',
    ];

    protected $casts = [
        'requiere_comprobante' => 'boolean',
        'activo'               => 'boolean',
        'dias_maximos'         => 'integer',
    ];

    /**
     * Solo tipos activos (para selectores)
     */
    public function scopeActivos($query)
    {
        return $query->where('activo', true);
    }

    /**
     * Relación con expedientes
     */
    public function expedientes()
    {
        return $this->hasMany(Expediente::class, 'cat_tipo_expediente_id', 'cat_tipo_expediente_id');
    }
}