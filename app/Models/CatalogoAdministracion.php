<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class CatalogoAdministracion extends Model
{
    public const GRUPOS = [
        'periodicidad' => 'Periodicidades de gastos fijos',
        'flujo' => 'Clasificación de flujo de efectivo',
        'incidencia' => 'Tipos de incidencia',
    ];

    protected $table = 'catalogos_administracion';

    protected $fillable = ['grupo', 'clave', 'nombre', 'intervalo', 'unidad', 'activo'];

    protected $casts = ['activo' => 'boolean', 'intervalo' => 'integer'];

    public static function opciones(string $grupo, bool $incluirInactivos = false)
    {
        return static::where('grupo', $grupo)
            ->when(!$incluirInactivos, fn ($query) => $query->where('activo', true))
            ->orderBy('nombre')->get();
    }

    public static function claveActiva(string $grupo, ?string $actual = null)
    {
        return Rule::exists(self::class, 'clave')->where(fn ($query) => $query
            ->where('grupo', $grupo)
            ->where(fn ($estado) => $estado->where('activo', true)
                ->when($actual !== null, fn ($opciones) => $opciones->orWhere('clave', $actual))));
    }
}
