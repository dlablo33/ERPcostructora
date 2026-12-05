<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

/**
 * Venta de un inmueble: apartado → contrato (con plan de pagos) → escriturada → entregada, o cancelada.
 * Mientras está activa, el estatus del inmueble lo lleva la venta.
 */
class VentaInmueble extends Model
{
    use SoftDeletes;

    protected $table = 'inm_ventas';
    protected $fillable = ['folio', 'inmueble_id', 'comprador_id', 'asesor_id', 'estatus', 'precio_lista', 'descuento', 'precio_venta',
        'monto_apartado', 'fecha_apartado', 'vence_apartado', 'forma_pago', 'institucion_credito', 'monto_credito', 'estatus_credito',
        'fecha_contrato', 'fecha_escritura', 'notaria', 'numero_escritura', 'fecha_entrega', 'comision_pct', 'comision_monto', 'comisionista',
        'comision_proveedor_id', 'comision_programacion_id', 'motivo_cancelacion', 'penalizacion', 'fecha_aviso_pld', 'notas', 'created_by', 'updated_by'];
    protected $casts = [
        'fecha_apartado' => 'date', 'vence_apartado' => 'date', 'fecha_contrato' => 'date', 'fecha_escritura' => 'date', 'fecha_entrega' => 'date',
        'fecha_aviso_pld' => 'date',
        'precio_lista' => 'float', 'descuento' => 'float', 'precio_venta' => 'float', 'monto_apartado' => 'float', 'monto_credito' => 'float',
        'comision_pct' => 'float', 'comision_monto' => 'float', 'penalizacion' => 'float',
    ];

    /** 'inmueble' = estatus que toma el inmueble; 'activa' = ocupa el inmueble. */
    public const ESTATUS = [
        'apartado' => ['nombre' => 'Apartado', 'color' => '#ca8a04', 'inmueble' => 'apartado', 'activa' => true],
        'contrato' => ['nombre' => 'Contrato firmado', 'color' => '#2563eb', 'inmueble' => 'vendido', 'activa' => true],
        'escriturada' => ['nombre' => 'Escriturada', 'color' => '#7c3aed', 'inmueble' => 'escriturado', 'activa' => true],
        'entregada' => ['nombre' => 'Entregada', 'color' => '#0f172a', 'inmueble' => 'entregado', 'activa' => true],
        'cancelada' => ['nombre' => 'Cancelada', 'color' => '#dc2626', 'inmueble' => null, 'activa' => false],
    ];

    public const FORMAS_PAGO = [
        'contado' => 'Contado', 'directo' => 'Financiamiento directo (mensualidades)', 'credito_bancario' => 'Crédito bancario',
        'infonavit' => 'Infonavit', 'fovissste' => 'Fovissste', 'cofinavit' => 'Cofinavit (Infonavit + banco)',
    ];
    public const ESTATUS_CREDITO = ['en_tramite' => 'En trámite', 'aprobado' => 'Aprobado', 'rechazado' => 'Rechazado', 'depositado' => 'Depositado'];
    public const TIPOS_PLAN = ['apartado' => 'Apartado', 'enganche' => 'Enganche', 'mensualidad' => 'Mensualidad', 'credito' => 'Crédito',
        'contra_escritura' => 'Saldo contra escritura', 'otro' => 'Otro'];
    public const FORMAS_COBRO = ['transferencia' => 'Transferencia', 'deposito' => 'Depósito', 'cheque' => 'Cheque', 'efectivo' => 'Efectivo',
        'tarjeta' => 'Tarjeta', 'credito_hipotecario' => 'Crédito hipotecario (institución)'];

    /** Expediente del comprador; 'obligatorio' antes de firmar contrato (identificación de la Ley Antilavado). */
    public const DOCUMENTOS = [
        'identificacion' => ['nombre' => 'Identificación oficial', 'obligatorio' => true],
        'comprobante_domicilio' => ['nombre' => 'Comprobante de domicilio', 'obligatorio' => true],
        'csf' => ['nombre' => 'Constancia de situación fiscal (RFC)', 'obligatorio' => true],
        'curp' => ['nombre' => 'CURP', 'obligatorio' => false],
        'acta_matrimonio' => ['nombre' => 'Acta de matrimonio', 'obligatorio' => false],
        'recibo_apartado' => ['nombre' => 'Recibo de apartado firmado', 'obligatorio' => false],
        'contrato' => ['nombre' => 'Contrato de compraventa / promesa', 'obligatorio' => false],
        'credito' => ['nombre' => 'Aprobación o carta de crédito', 'obligatorio' => false],
        'escritura' => ['nombre' => 'Escritura', 'obligatorio' => false],
        'acta_entrega' => ['nombre' => 'Acta de entrega-recepción', 'obligatorio' => false],
        'aviso_pld' => ['nombre' => 'Acuse de aviso antilavado (SAT)', 'obligatorio' => false],
        'otro' => ['nombre' => 'Otro', 'obligatorio' => false],
    ];

    public const CATEGORIAS_POSTVENTA = ['garantia' => 'Garantía general', 'acabados' => 'Acabados', 'instalaciones' => 'Instalaciones (agua, luz, gas)',
        'humedad' => 'Humedad / impermeabilización', 'estructura' => 'Estructura', 'otro' => 'Otro'];
    public const ESTATUS_POSTVENTA = ['abierto' => 'Abierto', 'en_proceso' => 'En proceso', 'cerrado' => 'Cerrado'];

    /** Ley Federal para la Prevención e Identificación de Operaciones con Recursos de Procedencia Ilícita, art. 17 fr. V (aviso) y art. 32 fr. I (efectivo). */
    public const UMA_AVISO = 8025;
    public const UMA_EFECTIVO = 8025;

    public function inmueble() { return $this->belongsTo(Inmueble::class, 'inmueble_id'); }
    public function comprador() { return $this->belongsTo(Comprador::class, 'comprador_id'); }
    public function asesor() { return $this->belongsTo(User::class, 'asesor_id'); }
    public function plan() { return $this->hasMany(VentaPlanPago::class, 'venta_id')->orderBy('fecha_vencimiento')->orderBy('numero'); }
    public function cobros() { return $this->hasMany(VentaCobro::class, 'venta_id')->orderBy('fecha')->orderBy('id'); }
    public function documentos() { return $this->hasMany(VentaDocumento::class, 'venta_id')->orderBy('id'); }
    public function historial() { return $this->hasMany(VentaHistorial::class, 'venta_id')->orderByDesc('id'); }
    public function postventa() { return $this->hasMany(VentaPostventa::class, 'venta_id')->orderByDesc('id'); }

    public function activa(): bool
    {
        return self::ESTATUS[$this->estatus]['activa'] ?? false;
    }

    /** UMA diaria vigente (Configuración: system_config 'uma_diaria'); 113.14 es la de 2025. */
    public static function uma(): float
    {
        $v = DB::table('system_config')->where('key', 'uma_diaria')->whereNull('deleted_at')->value('value');
        return (float) ($v ?: 113.14);
    }

    public function registrar(string $accion, ?string $comentario = null, ?string $de = null, ?string $a = null): void
    {
        VentaHistorial::create(['venta_id' => $this->id, 'accion' => $accion, 'estatus_anterior' => $de, 'estatus_nuevo' => $a,
            'comentario' => $comentario, 'user_id' => auth()->id(), 'created_at' => now()]);
    }
}
