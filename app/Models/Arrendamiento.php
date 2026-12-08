<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Contrato de arrendamiento: borrador → vigente → terminado, o cancelado (solo en borrador).
 * Mientras está vigente, el estatus del inmueble ("rentado") lo lleva el contrato.
 */
class Arrendamiento extends Model
{
    use SoftDeletes;

    protected $table = 'arrendamientos';
    protected $fillable = ['folio', 'inmueble_id', 'inquilino_id', 'estatus', 'responsable_id', 'fecha_firma', 'fecha_inicio', 'fecha_fin',
        'plazo_meses', 'renovacion_automatica', 'uso', 'renta_mensual', 'amueblado', 'renta_muebles', 'cuota_mantenimiento', 'iva_tasa',
        'dia_pago', 'dias_gracia', 'moratorio_pct', 'incremento_tipo', 'incremento_pct', 'deposito_meses', 'deposito_monto', 'garantia_tipo',
        'fiador', 'poliza', 'penalizacion_meses', 'uso_permitido', 'servicios', 'ocupantes', 'mascotas', 'fecha_entrega', 'fecha_terminacion',
        'motivo_terminacion', 'comentario_terminacion', 'fecha_aviso_pld', 'notas', 'cat_serie_id', 'fecha_desocupacion', 'deposito_aplicado',
        'deposito_devuelto', 'fecha_devolucion_deposito', 'devolucion_programacion_id', 'desocupacion_notas', 'created_by', 'updated_by'];
    protected $casts = [
        'fecha_firma' => 'date', 'fecha_inicio' => 'date', 'fecha_fin' => 'date', 'fecha_entrega' => 'date', 'fecha_terminacion' => 'date',
        'fecha_aviso_pld' => 'date', 'fecha_desocupacion' => 'date', 'fecha_devolucion_deposito' => 'date',
        'deposito_aplicado' => 'float', 'deposito_devuelto' => 'float', 'renovacion_automatica' => 'boolean', 'amueblado' => 'boolean', 'mascotas' => 'boolean',
        'renta_mensual' => 'float', 'renta_muebles' => 'float', 'cuota_mantenimiento' => 'float', 'iva_tasa' => 'float', 'moratorio_pct' => 'float',
        'incremento_pct' => 'float', 'deposito_meses' => 'float', 'deposito_monto' => 'float', 'penalizacion_meses' => 'float',
        'fiador' => 'array', 'poliza' => 'array', 'servicios' => 'array',
    ];

    /** 'activo' = ocupa el inmueble (solo uno por inmueble); 'editable' = se pueden cambiar las condiciones. */
    public const ESTATUS = [
        'borrador' => ['nombre' => 'Borrador', 'color' => '#6b7280', 'activo' => true, 'editable' => true],
        'vigente' => ['nombre' => 'Vigente', 'color' => '#0f766e', 'activo' => true, 'editable' => false],
        'terminado' => ['nombre' => 'Terminado', 'color' => '#334155', 'activo' => false, 'editable' => false],
        'cancelado' => ['nombre' => 'Cancelado', 'color' => '#dc2626', 'activo' => false, 'editable' => false],
    ];

    public const GARANTIAS = [
        'deposito' => 'Solo depósito', 'fiador' => 'Fiador con inmueble en garantía', 'poliza' => 'Póliza jurídica', 'fiador_poliza' => 'Fiador y póliza jurídica',
    ];

    public const INCREMENTOS = [
        'inpc' => 'Según la inflación (INPC) del año anterior', 'fijo' => 'Porcentaje fijo', 'ninguno' => 'Sin incremento',
    ];

    public const MOTIVOS_TERMINACION = [
        'vencimiento' => 'Vencimiento del plazo', 'anticipada_inquilino' => 'Terminación anticipada del inquilino',
        'mutuo_acuerdo' => 'Mutuo acuerdo', 'rescision' => 'Rescisión por incumplimiento', 'otro' => 'Otro',
    ];

    public const SERVICIOS = [
        'agua' => 'Agua', 'luz' => 'Luz', 'gas' => 'Gas', 'internet' => 'Internet / TV', 'predial' => 'Predial', 'mantenimiento' => 'Cuota de condominio',
    ];

    public const ESTADOS_INVENTARIO = ['nuevo' => 'Nuevo', 'bueno' => 'Bueno', 'regular' => 'Regular', 'malo' => 'Malo', 'falta' => 'Falta'];

    /** Expediente. 'obligatorio' = antes de firmar; 'moral' = solo si el inquilino es persona moral; 'garantia' = según la garantía. */
    public const DOCUMENTOS = [
        'identificacion' => ['nombre' => 'Identificación oficial del inquilino', 'obligatorio' => true],
        'comprobante_domicilio' => ['nombre' => 'Comprobante de domicilio', 'obligatorio' => true],
        'csf' => ['nombre' => 'Constancia de situación fiscal (RFC)', 'obligatorio' => true],
        'comprobante_ingresos' => ['nombre' => 'Comprobante de ingresos', 'obligatorio' => false],
        'acta_constitutiva' => ['nombre' => 'Acta constitutiva', 'obligatorio' => false, 'moral' => true],
        'poder' => ['nombre' => 'Poder del representante legal', 'obligatorio' => false, 'moral' => true],
        'fiador_identificacion' => ['nombre' => 'Identificación del fiador', 'obligatorio' => false, 'garantia' => ['fiador', 'fiador_poliza']],
        'fiador_escritura' => ['nombre' => 'Escritura del inmueble en garantía', 'obligatorio' => false, 'garantia' => ['fiador', 'fiador_poliza']],
        'poliza' => ['nombre' => 'Póliza jurídica', 'obligatorio' => false, 'garantia' => ['poliza', 'fiador_poliza']],
        'contrato_firmado' => ['nombre' => 'Contrato firmado', 'obligatorio' => false],
        'acta_entrega' => ['nombre' => 'Acta de entrega con inventario firmada', 'obligatorio' => false],
        'foto_entrega' => ['nombre' => 'Fotos de la entrega', 'obligatorio' => false],
        'aviso_pld' => ['nombre' => 'Acuse de aviso antilavado (SAT)', 'obligatorio' => false],
        'otro' => ['nombre' => 'Otro', 'obligatorio' => false],
    ];

    /**
     * Ley Antilavado (LFPIORPI) art. 17 fr. XV: el arrendamiento es actividad vulnerable. Se identifica al inquilino
     * desde 1,605 UMA de renta mensual y se da aviso al SAT desde 3,210 UMA. Límite de efectivo (art. 32): 3,210 UMA al mes.
     */
    public const UMA_IDENTIFICACION = 1605;
    public const UMA_AVISO = 3210;
    public const UMA_EFECTIVO = 3210;

    /** Formas de cobro con su clave del SAT (c_FormaPago) para la factura PUE y el complemento de pago. */
    public const FORMAS_COBRO = [
        'transferencia' => ['nombre' => 'Transferencia', 'sat' => '03'], 'cheque' => ['nombre' => 'Cheque', 'sat' => '02'],
        'efectivo' => ['nombre' => 'Efectivo', 'sat' => '01'], 'tarjeta_debito' => ['nombre' => 'Tarjeta de débito', 'sat' => '28'],
        'tarjeta_credito' => ['nombre' => 'Tarjeta de crédito', 'sat' => '04'],
        // Interna: al desocupar, el depósito en garantía se aplica a lo que se debe (compensación). No genera depósito en Tesorería.
        'aplicacion_deposito' => ['nombre' => 'Aplicación del depósito', 'sat' => '17', 'interna' => true],
    ];

    public function inmueble() { return $this->belongsTo(Inmueble::class, 'inmueble_id'); }
    public function inquilino() { return $this->belongsTo(Inquilino::class, 'inquilino_id'); }
    public function responsable() { return $this->belongsTo(User::class, 'responsable_id'); }
    public function documentos() { return $this->hasMany(ArrendamientoDocumento::class, 'arrendamiento_id')->orderBy('id'); }
    public function inventario() { return $this->hasMany(ArrendamientoInventario::class, 'arrendamiento_id')->orderBy('orden')->orderBy('id'); }
    public function cargos() { return $this->hasMany(ArrendamientoCargo::class, 'arrendamiento_id')->orderBy('fecha_vencimiento')->orderBy('id'); }
    public function cobros() { return $this->hasMany(ArrendamientoCobro::class, 'arrendamiento_id')->orderByDesc('fecha')->orderByDesc('id'); }
    public function ajustes() { return $this->hasMany(ArrendamientoAjuste::class, 'arrendamiento_id')->orderBy('fecha_aplica')->orderBy('id'); }
    public function incidencias() { return $this->hasMany(ArrendamientoIncidencia::class, 'arrendamiento_id')->orderByDesc('fecha_reporte')->orderByDesc('id'); }
    public function historial() { return $this->hasMany(ArrendamientoHistorial::class, 'arrendamiento_id')->orderByDesc('id'); }

    public static function activos(): array
    {
        return array_keys(array_filter(self::ESTATUS, fn ($e) => $e['activo']));
    }

    public function registrar(string $accion, ?string $comentario = null, ?string $de = null, ?string $a = null): void
    {
        ArrendamientoHistorial::create(['arrendamiento_id' => $this->id, 'accion' => $accion, 'estatus_anterior' => $de, 'estatus_nuevo' => $a,
            'comentario' => $comentario, 'user_id' => auth()->id(), 'created_at' => now()]);
    }
}
