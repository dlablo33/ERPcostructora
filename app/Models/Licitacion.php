<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Carbon\Carbon;
use App\Models\Facturacion\Contacto;
use App\Models\Plantilla;
use App\Models\User;
use App\Models\Proyecto;
use Illuminate\Support\Facades\DB;

class Licitacion extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'licitaciones';

    /** Estados válidos (iguales al CHECK de la tabla). */
    public const ESTADOS = ['En Proceso', 'Por Vencer', 'Vencida', 'Adjudicada', 'No Adjudicada', 'Desierta', 'Cancelada'];
    /** Estados que se recalculan solos con la fecha de cierre. */
    public const ESTADOS_ABIERTOS = ['En Proceso', 'Por Vencer', 'Vencida'];
    /** Estados que sólo se alcanzan con el fallo (o la cancelación) y ya no cambian solos. */
    public const ESTADOS_FINALES = ['Adjudicada', 'No Adjudicada', 'Desierta', 'Cancelada'];
    /** Días naturales antes del cierre en que se considera "Por Vencer" (un solo umbral en todo el módulo). */
    public const DIAS_POR_VENCER = 7;

    protected $fillable = [
        'no_licitacion',
        'nombre',
        'descripcion',
        'cliente_id',
        'responsable_id',
        'created_by',
        'fecha_publicacion',
        'fecha_cierre',
        'monto_estimado',
        'moneda',
        'estado',
        'participa',
        'fecha_participacion',
        'fecha_adjudicacion',
        'proyecto_id',
        'documentos',
        'historial_movimientos',
        'observaciones',
        // Procedimiento conforme a la ley (NL por omisión)
        'tipo_procedimiento', 'ley_aplicable', 'ambito', 'municipio', 'area_convocante', 'modalidad_contrato',
        'criterio_evaluacion', 'medio', 'numero_plataforma', 'url_convocatoria', 'origen_recursos',
        'capital_contable_minimo', 'costo_bases', 'plazo_ejecucion_dias',
        'pct_seriedad', 'pct_anticipo_inicio', 'pct_anticipo_materiales', 'pct_cumplimiento', 'pct_vicios_ocultos',
        // Fallo
        'fallo_fecha', 'fallo_resultado', 'fallo_referencia', 'fallo_monto', 'fallo_ganador', 'fallo_observaciones', 'fallo_por',
    ];

    protected $casts = [
        'fecha_publicacion' => 'date',
        'fecha_cierre' => 'date',
        'fecha_participacion' => 'date',
        'fecha_adjudicacion' => 'date',
        'monto_estimado' => 'decimal:2',
        'participa' => 'boolean',
        'documentos' => 'array',
        'historial_movimientos' => 'array',
        'capital_contable_minimo' => 'decimal:2',
        'costo_bases' => 'decimal:2',
        'pct_seriedad' => 'decimal:2',
        'pct_anticipo_inicio' => 'decimal:2',
        'pct_anticipo_materiales' => 'decimal:2',
        'pct_cumplimiento' => 'decimal:2',
        'pct_vicios_ocultos' => 'decimal:2',
        'fallo_fecha' => 'date',
        'fallo_monto' => 'decimal:2',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime'
    ];

    protected $appends = [
        'dias_restantes',
        'monto_formateado',
        'nombre_responsable',
        'nombre_cliente'
    ];

    // ==================== RELACIONES ====================

    /**
     * Relación con el cliente/dependencia
     */
    public function cliente()
    {
        return $this->belongsTo(Contacto::class, 'cliente_id', 'contacto_id');
    }

    /**
     * Relación con el responsable (empleado)
     */
    public function responsable()
    {
        return $this->belongsTo(Plantilla::class, 'responsable_id', 'plantilla_id');
    }

    /**
     * Relación con el usuario que creó el registro
     */
    public function creador()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Relación con el proyecto (cuando se adjudica y convierte)
     */
    public function proyecto()
    {
        return $this->belongsTo(Proyecto::class, 'proyecto_id');
    }

    public function eventos()
    {
        return $this->hasMany(LicitacionEvento::class)->orderBy('fecha_hora');
    }

    public function aclaraciones()
    {
        return $this->hasMany(LicitacionAclaracion::class)->orderBy('numero');
    }

    public function requisitos()
    {
        return $this->hasMany(LicitacionRequisito::class)->orderBy('sobre')->orderBy('orden');
    }

    public function garantias()
    {
        return $this->hasMany(LicitacionGarantia::class)->orderBy('id');
    }

    public function participantes()
    {
        return $this->hasMany(LicitacionParticipante::class)->orderBy('id');
    }

    // ==================== ACCESSORS ====================

    /**
     * Calcula los días restantes hasta el cierre
     */
    public function getDiasRestantesAttribute(): int
    {
        if (!$this->fecha_cierre) {
            return 0;
        }

        $hoy = Carbon::now()->startOfDay();
        $cierre = Carbon::parse($this->fecha_cierre)->startOfDay();
        
        return $hoy->diffInDays($cierre, false);
    }

    /**
     * Formatea el monto con símbolo de moneda
     */
    public function getMontoFormateadoAttribute(): string
    {
        $simbolos = [
            'MXN' => '$',
            'USD' => 'US$',
            'EUR' => '€'
        ];
        
        $simbolo = $simbolos[$this->moneda] ?? '$';
        
        return $simbolo . number_format($this->monto_estimado, 2);
    }

    /**
     * Obtiene el nombre completo del responsable
     */
    public function getNombreResponsableAttribute(): string
    {
        if (!$this->responsable) {
            return 'No asignado';
        }
        
        return trim($this->responsable->nombre . ' ' . 
                   $this->responsable->apellido_paterno . ' ' . 
                   $this->responsable->apellido_materno);
    }

    /**
     * Obtiene el nombre del cliente/dependencia
     */
    public function getNombreClienteAttribute(): string
    {
        if (!$this->cliente) {
            return 'No especificado';
        }
        
        return $this->cliente->razon_social;
    }

    /**
     * Retorna la clase CSS para el badge del estado
     */
    public function getEstadoBadgeAttribute(): string
    {
        $badges = [
            'En Proceso' => 'badge-proceso',
            'Por Vencer' => 'badge-por-vencer',
            'Vencida' => 'badge-vencida',
            'Adjudicada' => 'badge-adjudicada',
            'No Adjudicada' => 'badge-no-adjudicada',
            'Desierta' => 'badge-no-adjudicada',
            'Cancelada' => 'badge-vencida',
        ];
        
        return $badges[$this->estado] ?? 'badge-default';
    }

    // ==================== MUTATORS ====================

    /**
     * Asigna automáticamente el estado basado en fecha_cierre
     */
    public function setFechaCierreAttribute($value)
    {
        $this->attributes['fecha_cierre'] = $value;
        $this->actualizarEstadoAutomaticamente();
    }

    // ==================== SCOPES ====================

    /**
     * Scope para licitaciones activas (no vencidas ni adjudicadas)
     */
    public function scopeActivas($query)
    {
        return $query->whereIn('estado', ['En Proceso', 'Por Vencer']);
    }

    /**
     * Scope para licitaciones donde participamos
     */
    public function scopeParticipamos($query)
    {
        return $query->where('participa', true);
    }

    /**
     * Scope para filtrar por estado
     */
    public function scopeByEstado($query, $estado)
    {
        if ($estado) {
            return $query->where('estado', $estado);
        }
        return $query;
    }

    /**
     * Scope para filtrar por rango de fechas de publicación
     */
    public function scopeByRangoFechas($query, $fechaInicio, $fechaFin)
    {
        if ($fechaInicio && $fechaFin) {
            return $query->whereBetween('fecha_publicacion', [$fechaInicio, $fechaFin]);
        }
        return $query;
    }

    /**
     * Scope para búsqueda general
     */
    public function scopeBuscar($query, $termino)
    {
        if ($termino) {
            return $query->where(function($q) use ($termino) {
                $q->where('no_licitacion', 'LIKE', "%{$termino}%")
                  ->orWhere('nombre', 'LIKE', "%{$termino}%")
                  ->orWhereHas('cliente', function($subq) use ($termino) {
                      $subq->where('razon_social', 'LIKE', "%{$termino}%");
                  });
            });
        }
        return $query;
    }

    // ==================== MÉTODOS DE NEGOCIO ====================

    /**
     * Actualiza el estado automáticamente basado en fecha_cierre
     */
    public function actualizarEstadoAutomaticamente(): void
    {
        if (!$this->fecha_cierre) {
            return;
        }

        $hoy = Carbon::now()->startOfDay();
        $cierre = Carbon::parse($this->fecha_cierre)->startOfDay();
        $dias = $hoy->diffInDays($cierre, false);

        // Sólo los estados abiertos se recalculan; los finales vienen del fallo. Una vencida vuelve a abrirse si se amplía el cierre.
        if (!$this->estado || in_array($this->estado, self::ESTADOS_ABIERTOS, true)) {
            if ($dias < 0) {
                $this->attributes['estado'] = 'Vencida';
            } elseif ($dias <= self::DIAS_POR_VENCER) {
                $this->attributes['estado'] = 'Por Vencer';
            } else {
                $this->attributes['estado'] = 'En Proceso';
            }
        }
    }

    /**
     * Confirma participación en la licitación
     */
    public function confirmarParticipacion(): bool
    {
        if ($this->participa) {
            return false;
        }

        $this->participa = true;
        $this->fecha_participacion = Carbon::now();
        
        // Registrar en historial
        $this->agregarEventoHistorial(
            'Participación confirmada',
            'Se confirmó la participación en esta licitación'
        );
        
        return $this->save();
    }

    /**
     * Marca la licitación como adjudicada y la vincula a un proyecto
     */
    public function adjudicar($proyectoId): bool
    {
        if ($this->estado === 'Adjudicada') {
            return false;
        }

        $this->estado = 'Adjudicada';
        $this->fecha_adjudicacion = Carbon::now();
        $this->proyecto_id = $proyectoId;
        
        // Registrar en historial
        $this->agregarEventoHistorial(
            'Licitación adjudicada',
            "Se adjudicó la licitación y se vinculó al proyecto ID: {$proyectoId}"
        );
        
        return $this->save();
    }

    /**
     * Agrega un evento al historial de movimientos
     */
    public function agregarEventoHistorial(string $evento, ?string $detalles = null): void
    {
        $historial = $this->historial_movimientos ?? [];
        
        $historial[] = [
            'fecha' => Carbon::now()->toISOString(),
            'evento' => $evento,
            'usuario' => auth()->id() ?? 1,
            'nombre_usuario' => auth()->user()->name ?? 'Sistema',
            'detalles' => $detalles,
            'estado_anterior' => $this->getOriginal('estado'),
            'estado_nuevo' => $this->estado
        ];
        
        $this->historial_movimientos = $historial;
    }

    /**
     * Verifica si la licitación está próxima a vencer (DIAS_POR_VENCER días o menos)
     */
    public function estaPorVencer(): bool
    {
        $dias = $this->dias_restantes;
        return $dias >= 0 && $dias <= self::DIAS_POR_VENCER;
    }

    public function esFinal(): bool
    {
        return in_array($this->estado, self::ESTADOS_FINALES, true);
    }

    /**
     * Pone al día el estado de las licitaciones abiertas según su fecha de cierre (antes se quedaban "En Proceso"
     * para siempre porque el cálculo sólo corría al guardar). Una sola consulta por estado, sin tocar las finales.
     * Devuelve cuántas cambiaron.
     */
    public static function refrescarEstados(): int
    {
        $hoy = Carbon::today()->toDateString();
        $limite = Carbon::today()->addDays(self::DIAS_POR_VENCER)->toDateString();
        $base = fn () => DB::table('licitaciones')->whereNull('deleted_at')->whereNotNull('fecha_cierre')->whereIn('estado', self::ESTADOS_ABIERTOS);

        return $base()->where('fecha_cierre', '<', $hoy)->where('estado', '<>', 'Vencida')->update(['estado' => 'Vencida'])
            + $base()->whereBetween('fecha_cierre', [$hoy, $limite])->where('estado', '<>', 'Por Vencer')->update(['estado' => 'Por Vencer'])
            + $base()->where('fecha_cierre', '>', $limite)->where('estado', '<>', 'En Proceso')->update(['estado' => 'En Proceso']);
    }

    /**
     * Verifica si la licitación ya venció
     */
    public function estaVencida(): bool
    {
        return $this->dias_restantes < 0;
    }

    // ==================== EVENTOS ====================

    protected static function booted()
    {
        static::creating(function ($licitacion) {
            // Asignar estado inicial basado en fecha_cierre
            $licitacion->actualizarEstadoAutomaticamente();
        });

        static::updating(function ($licitacion) {
            // Verificar si cambió la fecha_cierre para actualizar estado
            if ($licitacion->isDirty('fecha_cierre')) {
                $licitacion->actualizarEstadoAutomaticamente();
            }
        });
    }
}