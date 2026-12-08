<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Reporte de mantenimiento del inmueble rentado: quién paga, seguimiento, costo y su gasto o cargo al inquilino. */
class ArrendamientoIncidencia extends Model
{
    protected $table = 'arrendamiento_incidencias';
    protected $fillable = ['arrendamiento_id', 'fecha_reporte', 'categoria', 'descripcion', 'prioridad', 'paga', 'estatus', 'fecha_cierre', 'solucion',
        'costo', 'proveedor_id', 'gasto_id', 'cargo_id', 'responsable_id', 'created_by'];
    protected $casts = ['fecha_reporte' => 'date', 'fecha_cierre' => 'date', 'costo' => 'float'];

    public const CATEGORIAS = ['plomeria' => 'Plomería', 'electricidad' => 'Electricidad', 'gas' => 'Gas', 'impermeabilizacion' => 'Impermeabilización / humedad',
        'aire' => 'Aire acondicionado / calentador', 'cerrajeria' => 'Cerrajería', 'electrodomestico' => 'Muebles y electrodomésticos', 'estructura' => 'Muros, pisos y estructura',
        'jardin' => 'Jardín y exteriores', 'plagas' => 'Plagas', 'otro' => 'Otro'];
    public const PRIORIDADES = ['baja' => ['nombre' => 'Baja', 'color' => '#64748b', 'dias' => 15], 'media' => ['nombre' => 'Media', 'color' => '#ca8a04', 'dias' => 7],
        'alta' => ['nombre' => 'Alta', 'color' => '#ea580c', 'dias' => 3], 'urgente' => ['nombre' => 'Urgente', 'color' => '#dc2626', 'dias' => 1]];
    public const ESTATUS = ['abierta' => ['nombre' => 'Abierta', 'color' => '#dc2626', 'abierta' => true], 'en_proceso' => ['nombre' => 'En proceso', 'color' => '#2563eb', 'abierta' => true],
        'resuelta' => ['nombre' => 'Resuelta', 'color' => '#16a34a', 'abierta' => false], 'cancelada' => ['nombre' => 'Cancelada', 'color' => '#9ca3af', 'abierta' => false]];
    public const PAGA = ['arrendador' => 'Arrendador (gasto del inmueble)', 'inquilino' => 'Inquilino (se le carga)'];

    public function arrendamiento() { return $this->belongsTo(Arrendamiento::class, 'arrendamiento_id'); }
    public function responsable() { return $this->belongsTo(User::class, 'responsable_id'); }
}
