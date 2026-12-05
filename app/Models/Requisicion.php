<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Facades\Log;

class Requisicion extends Model
{
    use SoftDeletes, HasFactory;
    
    protected $table = 'requisiciones';
    
    protected $fillable = [
        'folio',
        'fecha_requerimiento',
        'estatus',
        'solicitante',
        'area',
        'area_id',
        'proyecto_id',
        'partida_id',
        'cotizadas',
        'observaciones',
        'creado_por',
        'aprobado_por',
        'fecha_aprobacion',
        'motivo_rechazo',
        'estatus_cotizacion',
        'prioridad' // Asegúrate de tener este campo
    ];
    
    protected $casts = [
        'fecha_requerimiento' => 'date',
        'importe_comprometido' => 'decimal:2',
        'fecha_aprobacion' => 'datetime',
    ];
    
    /**
     * Boot del modelo - Eventos automáticos
     */
    protected static function booted()
    {
        // Las tareas de compras (autorizar, cotizar, autorizar cotizaciones, surtir) se abren y
        // cierran solas según el estatus; ver App\Tareas\TiposTarea.
        static::saved(fn () => \App\Services\Tareas\Tareas::sincronizarLuego('compras.*'));
        static::deleted(fn () => \App\Services\Tareas\Tareas::sincronizarLuego('compras.*'));
    }

    // ========== RELACIONES ==========
    
    public function area()
    {
        return $this->belongsTo(Area::class, 'area_id');
    }
    
    public function proyecto()
    {
        return $this->belongsTo(Proyecto::class);
    }
    
    public function articulos()
    {
        return $this->hasMany(RequisicionArticulo::class);
    }
    
    public function creador()
    {
        return $this->belongsTo(User::class, 'creado_por');
    }
    
    public function aprobador()
    {
        return $this->belongsTo(User::class, 'aprobado_por');
    }
    
    public function cotizacionesArticulos()
    {
        return $this->hasManyThrough(
            CotizacionArticulo::class,
            RequisicionArticulo::class,
            'requisicion_id',
            'requisicion_articulo_id'
        );
    }

    // ========== MÉTODOS DE GENERACIÓN DE TAREAS ==========
    // Se conservan por compatibilidad: ahora delegan en el motor de tareas automáticas.

    /** Sincroniza las tareas de compras y devuelve la tarea abierta de esta requisición, si hay. */
    public function generarTareaDesdeRequisicion()
    {
        \App\Services\Tareas\Tareas::sincronizar(array_keys(array_filter(
            \App\Tareas\TiposTarea::todos(), fn ($d, $k) => str_starts_with($k, 'compras.'), ARRAY_FILTER_USE_BOTH)));

        return WorkflowTask::where('module', 'compras')->where('record_id', $this->id)
            ->whereIn('status', \App\Services\Tareas\Tareas::ABIERTAS)->latest('id')->first();
    }

    public function generarTareaOrdenCompra()
    {
        return $this->generarTareaDesdeRequisicion();
    }

    public function actualizarTareaPorAprobacion()
    {
        $this->generarTareaDesdeRequisicion();
    }

    // ========== MÉTODOS DE DESCRIPCIÓN ==========
    
    protected function generarDescripcionRequisicion()
    {
        $proyecto = $this->proyecto;
        $area = $this->area;
        
        $descripcion = "📋 NUEVA REQUISICIÓN REGISTRADA\n\n";
        $descripcion .= "========================================\n";
        $descripcion .= "📌 Folio: " . ($this->folio ?? 'N/A') . "\n";
        $descripcion .= "🏗️ Proyecto: " . ($proyecto->nombre ?? 'N/A') . "\n";
        $descripcion .= "📅 Fecha requerimiento: " . ($this->fecha_requerimiento ?? 'N/A') . "\n";
        $descripcion .= "👤 Solicitante: " . ($this->solicitante ?? 'N/A') . "\n";
        $descripcion .= "📍 Área: " . ($area->nombre ?? $this->area ?? 'N/A') . "\n";
        $descripcion .= "📊 Estatus: " . ($this->estatus ?? 'Pendiente') . "\n";
        $descripcion .= "========================================\n\n";
        
        // Agregar artículos
        $articulos = $this->articulos;
        if ($articulos->count() > 0) {
            $descripcion .= "📦 ARTÍCULOS SOLICITADOS:\n";
            foreach ($articulos as $index => $articulo) {
                $descripcion .= ($index + 1) . ". " . ($articulo->descripcion ?? 'Sin descripción');
                if ($articulo->cantidad) {
                    $descripcion .= " - Cantidad: " . $articulo->cantidad;
                }
                if ($articulo->unidad_medida) {
                    $descripcion .= " " . $articulo->unidad_medida;
                }
                $descripcion .= "\n";
            }
            $descripcion .= "\n";
        }
        
        $descripcion .= "⚡ ACCIÓN REQUERIDA:\n";
        $descripcion .= "1. Revisar la requisición y los artículos solicitados\n";
        $descripcion .= "2. Verificar disponibilidad de presupuesto\n";
        $descripcion .= "3. Aprobar o rechazar la requisición";
        
        return $descripcion;
    }

    protected function generarDescripcionOrdenCompra()
    {
        $proyecto = $this->proyecto;
        
        $descripcion = "📋 REQUISICIÓN COTIZADA - PROCEDER CON ORDEN DE COMPRA\n\n";
        $descripcion .= "========================================\n";
        $descripcion .= "📌 Folio Requisición: " . ($this->folio ?? 'N/A') . "\n";
        $descripcion .= "🏗️ Proyecto: " . ($proyecto->nombre ?? 'N/A') . "\n";
        $descripcion .= "📅 Fecha: " . ($this->fecha_requerimiento ?? date('Y-m-d')) . "\n";
        $descripcion .= "👤 Solicitante: " . ($this->solicitante ?? 'N/A') . "\n";
        $descripcion .= "📍 Área: " . ($this->area ?? 'N/A') . "\n";
        $descripcion .= "========================================\n\n";
        
        $articulos = $this->articulos;
        if ($articulos->count() > 0) {
            $descripcion .= "📦 ARTÍCULOS COTIZADOS:\n\n";
            foreach ($articulos as $articulo) {
                $cotizacion = $articulo->cotizacionSeleccionada();
                $descripcion .= "• " . ($articulo->descripcion ?? 'Sin descripción');
                if ($articulo->cantidad) {
                    $descripcion .= " - Cantidad: " . $articulo->cantidad;
                }
                if ($cotizacion) {
                    $descripcion .= " - Precio: $" . number_format($cotizacion->precio_unitario ?? 0, 2);
                    $descripcion .= " - Proveedor: " . ($cotizacion->proveedor->nombre ?? 'N/A');
                }
                $descripcion .= "\n";
            }
            $descripcion .= "\n";
        }
        
        $descripcion .= "⚡ ACCIÓN REQUERIDA:\n";
        $descripcion .= "1. Revisar las cotizaciones seleccionadas para cada artículo\n";
        $descripcion .= "2. Generar la Orden de Compra con los proveedores seleccionados\n";
        $descripcion .= "3. Enviar la Orden de Compra para aprobación\n";
        $descripcion .= "4. Dar seguimiento a la entrega de materiales";
        
        return $descripcion;
    }

    // ========== MÉTODOS DE BITÁCORA ==========
    
    /**
     * Registra una entrada en la bitácora
     */
    protected function registrarEnBitacora($titulo, $descripcion)
    {
        if (!$this->proyecto_id) {
            return;
        }

        try {
            // Verificar si existe el modelo BitacoraEntry
            if (class_exists(\App\Models\BitacoraEntry::class)) {
                \App\Models\BitacoraEntry::create([
                    'proyecto_id' => $this->proyecto_id,
                    'tipo' => 'tarea_automatica',
                    'titulo' => $titulo,
                    'descripcion' => $descripcion,
                    'fecha' => now()->toDateString(),
                    'hora' => now()->toTimeString(),
                    'responsable' => auth()->user()->name ?? 'Sistema',
                    'estado' => 'pendiente',
                    'created_by' => auth()->id() ?? 1,
                ]);
            }
        } catch (\Exception $e) {
            Log::warning("No se pudo registrar en bitácora: " . $e->getMessage());
        }
    }

    // ========== MÉTODOS DE ACTUALIZACIÓN DE ESTATUS ==========
    
    public function actualizarEstatusCotizacion()
    {
        $totalArticulos = $this->articulos->count();
        $cotizados = $this->articulos->where('cotizada', true)->count();
        
        if ($totalArticulos == 0) {
            $this->estatus_cotizacion = 'Pendiente';
        } elseif ($cotizados == 0) {
            $this->estatus_cotizacion = 'Pendiente';
        } elseif ($cotizados < $totalArticulos) {
            $this->estatus_cotizacion = 'En_Cotizacion';
        } elseif ($cotizados == $totalArticulos) {
            $this->estatus_cotizacion = 'En_Cotizacion';
        }
        
        $this->save();
        
        // Si todos los artículos están cotizados, generar tarea de OC
        if ($this->estatus_cotizacion === 'En_Cotizacion' && $cotizados == $totalArticulos) {
            $this->generarTareaOrdenCompra();
        }
        
        return $this->estatus_cotizacion;
    }
    
    public function autorizarCotizaciones()
    {
        $todosSeleccionados = $this->articulos->every(function($articulo) {
            return $articulo->tieneCotizacionSeleccionada();
        });
        
        if ($todosSeleccionados) {
            $this->estatus_cotizacion = 'Cotizada';
            $this->save();
            
            $this->generarTareaOrdenCompra();
            
            return true;
        }
        
        return false;
    }

    // ========== MÉTODOS DE VERIFICACIÓN ==========
    
    public function todosArticulosCotizados()
    {
        return $this->articulos->where('cotizada', false)->count() == 0;
    }
    
    public function tieneCotizaciones()
    {
        return $this->articulos->contains(function($articulo) {
            return $articulo->tieneCotizacion();
        });
    }
    
    public function tieneTodasCotizacionesSeleccionadas()
    {
        return $this->articulos->every(function($articulo) {
            return $articulo->tieneCotizacionSeleccionada();
        });
    }
    
    public function getResumenCotizacionesAttribute()
    {
        $total = $this->articulos->count();
        $cotizadas = $this->articulos->where('cotizada', true)->count();
        
        return [
            'total_articulos' => $total,
            'cotizados' => $cotizadas,
            'pendientes' => $total - $cotizadas,
            'porcentaje' => $total > 0 ? round(($cotizadas / $total) * 100, 2) : 0
        ];
    }

    public function tareaAsociada()
{
    return $this->morphOne(WorkflowTask::class, 'taskable')
        ->where('module', 'requisiciones');
}
}