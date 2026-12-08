<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Oportunidad de remate: casa o departamento que se detecta en una subasta, remate bancario, judicial o
 * cesión de derechos, se analiza, se oferta y, si se gana, se adquiere, remodela y vende. Al adquirirse
 * se liga a un proyecto de remodelación y a un inmueble (que lleva el costo real).
 */
class Remate extends Model
{
    use SoftDeletes;

    protected $table = 'remates';

    protected $fillable = [
        'folio', 'etapa', 'etapa_desde', 'titulo', 'tipo_inmueble', 'origen_remate', 'fuente', 'expediente', 'juzgado',
        'calle', 'num_exterior', 'num_interior', 'colonia', 'municipio', 'estado', 'codigo_postal',
        'm2_terreno', 'm2_construccion', 'recamaras', 'banos',
        'ocupacion', 'estado_legal', 'riesgo_legal', 'notas_legales',
        'precio_base', 'valor_avaluo', 'valor_mercado', 'adeudos_estimados', 'costo_legal_estimado', 'costo_remodelacion_estimado',
        'costo_desalojo_estimado', 'costo_mensual_estimado', 'meses_estimados', 'impuestos_pct', 'comision_pct', 'roi_objetivo_pct',
        'oferta_maxima', 'oferta_presentada', 'monto_adjudicacion',
        'fecha_deteccion', 'fecha_subasta', 'fecha_adjudicacion', 'fecha_posesion', 'motivo_descarte', 'notas',
        'inmueble_id', 'proyecto_id', 'responsable_id', 'created_by', 'updated_by',
    ];

    protected $casts = [
        'etapa_desde' => 'datetime', 'fecha_subasta' => 'datetime',
        'fecha_deteccion' => 'date', 'fecha_adjudicacion' => 'date', 'fecha_posesion' => 'date',
        'm2_terreno' => 'float', 'm2_construccion' => 'float', 'banos' => 'float',
        'precio_base' => 'float', 'valor_avaluo' => 'float', 'valor_mercado' => 'float', 'adeudos_estimados' => 'float',
        'costo_legal_estimado' => 'float', 'costo_remodelacion_estimado' => 'float', 'costo_desalojo_estimado' => 'float',
        'costo_mensual_estimado' => 'float', 'impuestos_pct' => 'float', 'comision_pct' => 'float', 'roi_objetivo_pct' => 'float',
        'oferta_maxima' => 'float', 'oferta_presentada' => 'float', 'monto_adjudicacion' => 'float',
    ];

    /**
     * Embudo. 'adquirida' = ya es de la empresa (tiene inmueble); 'cerrada' = fuera del embudo activo.
     * 'inmueble' = estatus que toma el inmueble al entrar a la etapa.
     */
    public const ETAPAS = [
        'detectada' => ['nombre' => 'Detectada', 'color' => '#6b7280', 'adquirida' => false, 'cerrada' => false, 'inmueble' => null,
            'ayuda' => 'Se encontró la oportunidad; falta revisarla.'],
        'analisis' => ['nombre' => 'En análisis', 'color' => '#0891b2', 'adquirida' => false, 'cerrada' => false, 'inmueble' => null,
            'ayuda' => 'Revisión legal, visita, adeudos, avalúo y comparables.'],
        'oferta' => ['nombre' => 'Oferta / puja', 'color' => '#4f46e5', 'adquirida' => false, 'cerrada' => false, 'inmueble' => null,
            'ayuda' => 'Se presentó (o se va a presentar) la postura en la subasta o la oferta al banco.'],
        'adquirida' => ['nombre' => 'Adquirida', 'color' => '#0d9488', 'adquirida' => true, 'cerrada' => false, 'inmueble' => 'adquisicion',
            'ayuda' => 'Se ganó: se crea el proyecto de remodelación y el inmueble.'],
        'posesion' => ['nombre' => 'Trámite legal y posesión', 'color' => '#ca8a04', 'adquirida' => true, 'cerrada' => false, 'inmueble' => 'adquisicion',
            'ayuda' => 'Escrituración, registro y toma de posesión.'],
        'remodelacion' => ['nombre' => 'Remodelación', 'color' => '#c2410c', 'adquirida' => true, 'cerrada' => false, 'inmueble' => 'en_obra',
            'ayuda' => 'La obra se lleva en el proyecto: compras, contratistas y costos.'],
        'en_venta' => ['nombre' => 'En venta', 'color' => '#16a34a', 'adquirida' => true, 'cerrada' => false, 'inmueble' => 'disponible',
            'ayuda' => 'Lista para vender o apartada.'],
        'en_renta' => ['nombre' => 'En renta', 'color' => '#0f766e', 'adquirida' => true, 'cerrada' => false, 'inmueble' => 'en_renta',
            'ayuda' => 'Se conserva para rentarla: el inmueble pasa a destino renta y su contrato y cobranza se llevan en Rentas.'],
        'vendida' => ['nombre' => 'Vendida', 'color' => '#2563eb', 'adquirida' => true, 'cerrada' => true, 'inmueble' => 'vendido',
            'ayuda' => 'Venta cerrada: utilidad real y reparto a inversionistas.'],
        'descartada' => ['nombre' => 'Descartada', 'color' => '#dc2626', 'adquirida' => false, 'cerrada' => true, 'inmueble' => null,
            'ayuda' => 'No se compró: se perdió la subasta, riesgo alto o no da el rendimiento.'],
    ];

    public const ORIGENES = [
        'bancario' => 'Remate bancario (cartera vencida)',
        'judicial' => 'Remate judicial (subasta del juzgado)',
        'cesion_derechos' => 'Cesión de derechos litigiosos',
        'institucional' => 'Infonavit / Fovissste / institucional',
        'particular' => 'Venta urgente de particular',
    ];

    public const OCUPACION = [
        'desconocido' => 'Sin verificar', 'desocupada' => 'Desocupada', 'ocupada_deudor' => 'Ocupada por el deudor',
        'ocupada_terceros' => 'Ocupada por terceros / invadida',
    ];

    public const ESTADOS_LEGALES = [
        'en_juicio' => 'En juicio', 'sentencia' => 'Con sentencia firme', 'adjudicada_banco' => 'Adjudicada al banco',
        'escriturada' => 'Escriturada a nombre del vendedor', 'en_cesion' => 'Cesión de derechos en trámite', 'otro' => 'Otro',
    ];

    public const RIESGOS = ['bajo' => ['nombre' => 'Bajo', 'color' => '#16a34a'], 'medio' => ['nombre' => 'Medio', 'color' => '#ca8a04'],
        'alto' => ['nombre' => 'Alto', 'color' => '#dc2626']];

    public const GRUPOS_CHECKLIST = [
        'analisis' => 'Análisis', 'oferta' => 'Oferta y subasta', 'legal' => 'Adjudicación y escrituración', 'posesion' => 'Posesión',
    ];

    /** Lista legal que se crea con cada oportunidad (se puede agregar más). */
    public const CHECKLIST = [
        ['cert_gravamen', 'Certificado de libertad de gravámenes', 'analisis'],
        ['expediente', 'Revisar el expediente o el estado del juicio', 'analisis'],
        ['visita', 'Visita al inmueble: fachada, zona y ocupación', 'analisis'],
        ['adeudos', 'Consultar adeudos de predial, agua y cuotas', 'analisis'],
        ['avaluo', 'Avalúo o estimación de valor', 'analisis'],
        ['comparables', 'Al menos 3 comparables de venta en la zona', 'analisis'],
        ['garantia', 'Depósito de garantía / billete de depósito', 'oferta'],
        ['postura', 'Presentar la postura u oferta', 'oferta'],
        ['audiencia', 'Asistir a la audiencia de remate', 'oferta'],
        ['adjudicacion', 'Auto de adjudicación o aprobación del remate', 'legal'],
        ['escritura', 'Escritura de adjudicación ante notario', 'legal'],
        ['registro', 'Inscripción en el Registro Público', 'legal'],
        ['posesion', 'Toma de posesión (diligencia o entrega)', 'posesion'],
        ['cerraduras', 'Cambio de cerraduras y aseguramiento', 'posesion'],
        ['servicios', 'Servicios (agua, luz) a nombre de la empresa', 'posesion'],
    ];

    public const TIPOS_ARCHIVO = [
        'foto' => 'Foto', 'expediente' => 'Expediente / edicto', 'avaluo' => 'Avalúo', 'gravamen' => 'Certificado de gravamen',
        'legal' => 'Documento legal', 'otro' => 'Otro',
    ];

    public function inmueble() { return $this->belongsTo(Inmueble::class, 'inmueble_id'); }
    public function proyecto() { return $this->belongsTo(Proyecto::class, 'proyecto_id'); }
    public function responsable() { return $this->belongsTo(User::class, 'responsable_id'); }
    public function comparables() { return $this->hasMany(RemateComparable::class, 'remate_id')->orderBy('id'); }
    public function checklist() { return $this->hasMany(RemateChecklist::class, 'remate_id')->orderBy('orden')->orderBy('id'); }
    public function historial() { return $this->hasMany(RemateHistorial::class, 'remate_id')->orderByDesc('id'); }
    public function archivos() { return $this->hasMany(RemateArchivo::class, 'remate_id')->orderBy('id'); }
    public function inversiones() { return $this->hasMany(RemateInversion::class, 'remate_id')->orderBy('id'); }

    public function adquirida(): bool
    {
        return self::ETAPAS[$this->etapa]['adquirida'] ?? false;
    }

    public function direccion(): string
    {
        return trim(implode(', ', array_filter([
            trim(($this->calle ?? '') . ' ' . ($this->num_exterior ?? '') . ($this->num_interior ? ' int. ' . $this->num_interior : '')),
            $this->colonia, $this->codigo_postal ? 'CP ' . $this->codigo_postal : null, $this->municipio, $this->estado,
        ])));
    }

    public function crearChecklist(): void
    {
        foreach (self::CHECKLIST as $i => [$clave, $nombre, $grupo]) {
            RemateChecklist::create([
                'remate_id' => $this->id, 'clave' => $clave, 'nombre' => $nombre, 'grupo' => $grupo, 'orden' => ($i + 1) * 10,
                'fecha_limite' => $clave === 'audiencia' && $this->fecha_subasta ? $this->fecha_subasta->toDateString() : null,
            ]);
        }
    }

    public function registrar(string $accion, ?string $comentario = null, ?string $de = null, ?string $a = null): void
    {
        RemateHistorial::create([
            'remate_id' => $this->id, 'accion' => $accion, 'etapa_anterior' => $de, 'etapa_nueva' => $a,
            'comentario' => $comentario, 'user_id' => auth()->id(), 'created_at' => now(),
        ]);
    }
}
