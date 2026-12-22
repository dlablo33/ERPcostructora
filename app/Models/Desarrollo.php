<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Datos del terreno y due diligence de un desarrollo (proyecto madre en modalidad desarrollo_propio). */
class Desarrollo extends Model
{
    use SoftDeletes;

    protected $table = 'desarrollos';

    protected $fillable = ['proyecto_id', 'nombre_comercial', 'superficie_total', 'superficie_vendible', 'area_vialidades', 'area_donacion', 'area_verde',
        'precio_terreno', 'fecha_compra_terreno', 'uso_suelo', 'densidad', 'viviendas_autorizadas', 'clave_catastral', 'ubicacion', 'inicio_ventas',
        'notas', 'created_by', 'updated_by'];

    protected $casts = ['fecha_compra_terreno' => 'date', 'inicio_ventas' => 'date',
        'superficie_total' => 'float', 'superficie_vendible' => 'float', 'area_vialidades' => 'float', 'area_donacion' => 'float', 'area_verde' => 'float',
        'precio_terreno' => 'float', 'densidad' => 'float', 'acomodo_3d' => 'array'];

    public const GRUPOS_TRAMITE = [
        'terreno' => 'Terreno y due diligence', 'factibilidades' => 'Factibilidades y estudios', 'licencias' => 'Licencias y autorizaciones',
        'entrega' => 'Entrega y municipalización',
    ];

    public const ESTATUS_TRAMITE = [
        'pendiente' => ['nombre' => 'Pendiente', 'color' => '#6b7280'],
        'en_tramite' => ['nombre' => 'En trámite', 'color' => '#ca8a04'],
        'aprobado' => ['nombre' => 'Aprobado', 'color' => '#16a34a'],
        'rechazado' => ['nombre' => 'Rechazado / observado', 'color' => '#dc2626'],
        'no_aplica' => ['nombre' => 'No aplica', 'color' => '#9ca3af'],
    ];

    /** Trámites típicos de un fraccionamiento en México (se pueden agregar más o marcar "no aplica"). */
    public const TRAMITES = [
        ['titulo', 'Título de propiedad y certificado de libertad de gravámenes', 'terreno', 'Registro Público de la Propiedad'],
        ['predial', 'Predial al corriente y valor catastral', 'terreno', 'Catastro municipal'],
        ['topografia', 'Levantamiento topográfico y deslinde', 'terreno', null],
        ['uso_suelo', 'Constancia de uso de suelo / factibilidad de fraccionar', 'factibilidades', 'Desarrollo Urbano municipal'],
        ['mecanica_suelos', 'Estudio de mecánica de suelos', 'factibilidades', null],
        ['agua', 'Factibilidad de agua potable y drenaje', 'factibilidades', 'Organismo operador de agua'],
        ['electrica', 'Factibilidad de energía eléctrica', 'factibilidades', 'CFE'],
        ['impacto_ambiental', 'Manifestación de impacto ambiental', 'factibilidades', 'Secretaría de Medio Ambiente'],
        ['impacto_vial', 'Estudio de impacto vial', 'factibilidades', 'Movilidad municipal'],
        ['proyecto_urbano', 'Proyecto urbanístico y lotificación autorizada', 'licencias', 'Desarrollo Urbano municipal'],
        ['lic_urbanizacion', 'Licencia de urbanización', 'licencias', 'Desarrollo Urbano municipal'],
        ['lic_construccion', 'Licencia de construcción de vivienda', 'licencias', 'Desarrollo Urbano municipal'],
        ['ventas', 'Autorización de ventas / régimen de propiedad', 'licencias', 'Desarrollo Urbano municipal'],
        ['donacion', 'Escrituración del área de donación al municipio', 'entrega', 'Municipio'],
        ['municipalizacion', 'Municipalización (entrega de calles y servicios)', 'entrega', 'Municipio'],
    ];

    public function proyecto() { return $this->belongsTo(Proyecto::class, 'proyecto_id'); }
    public function tramites() { return $this->hasMany(DesarrolloTramite::class, 'desarrollo_id')->orderBy('orden')->orderBy('id'); }

    public function crearTramites(): void
    {
        foreach (self::TRAMITES as $i => [$clave, $nombre, $grupo, $dependencia]) {
            DesarrolloTramite::create(['desarrollo_id' => $this->id, 'clave' => $clave, 'nombre' => $nombre, 'grupo' => $grupo,
                'dependencia' => $dependencia, 'orden' => ($i + 1) * 10]);
        }
    }
}
