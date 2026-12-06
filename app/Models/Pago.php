<?php
// app/Models/Pago.php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class Pago extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'pagos';

    protected $fillable = [
        'folio',
        'fecha_pago',
        'monto',
        'concepto',
        'cuenta_bancaria_id',
        'proveedor_id',
        'proyecto_id',
        'tipo_egreso_id',
        'categoria_gasto_id',
        'metodo_pago_id',
        'moneda_id',
        'proveedor_nombre',
        'proveedor_rfc',
        'referencia',
        'referencia_bancaria',
        'factura',
        'factura_proveedor_id',
        'factura_uuid',        // ← NUEVO (Ticket #5)
        'factura_monto',       // ← NUEVO (Ticket #5)
        'factura_fecha',       // ← NUEVO (Ticket #5)
        'estatus',
        'comprobante',
        'observaciones',
        'created_by',
        'codigo_sat_id',
        'cuenta_contable_id',
    ];

    protected $casts = [
        'fecha_pago'    => 'date',
        'factura_fecha' => 'date',   // ← NUEVO (Ticket #5)
        'monto'         => 'decimal:2',
        'factura_monto' => 'decimal:2', // ← NUEVO (Ticket #5)
    ];

    // =============================
    // Relaciones existentes
    // =============================
    public function cuentaBancaria()
    {
        return $this->belongsTo(CuentaBancaria::class);
    }

    public function proveedor()
    {
        return $this->belongsTo(Proveedor::class);
    }

    public function proyecto()
    {
        return $this->belongsTo(Proyecto::class);
    }

    public function tipoEgreso()
    {
        return $this->belongsTo(TipoEgreso::class);
    }

    public function categoriaGasto()
    {
        return $this->belongsTo(CategoriaGasto::class);
    }

    public function metodoPago()
    {
        return $this->belongsTo(MetodoPago::class);
    }

    public function moneda()
    {
        return $this->belongsTo(Moneda::class);
    }

    public function creador()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // NUEVAS RELACIONES SAT
    public function codigoSat()
    {
        return $this->belongsTo(CodigoSat::class, 'codigo_sat_id');
    }

    public function cuentaContable()
    {
        return $this->belongsTo(CuentaContable::class, 'cuenta_contable_id');
    }

    // =============================
    // Scopes existentes
    // =============================
    public function scopePendientes($query)
    {
        return $query->where('estatus', 'pendiente');
    }

    public function scopeCompletados($query)
    {
        return $query->where('estatus', 'completado');
    }

    public function scopePorFecha($query, $fechaInicio, $fechaFin)
    {
        return $query->whereBetween('fecha_pago', [$fechaInicio, $fechaFin]);
    }

    // NUEVOS SCOPES
    public function scopeConCodigoSat($query)
    {
        return $query->whereNotNull('codigo_sat_id');
    }

    public function scopeSinCodigoSat($query)
    {
        return $query->whereNull('codigo_sat_id');
    }

    public function scopePorCodigoSat($query, $codigoSatId)
    {
        return $query->where('codigo_sat_id', $codigoSatId);
    }

    // =============================
    // Generar folio automático
    // =============================
    public static function generarFolio()
    {
        $year  = date('Y');
        $month = date('m');
        $last  = self::whereYear('created_at', $year)
            ->whereMonth('created_at', $month)
            ->orderBy('id', 'desc')
            ->first();

        if ($last && $last->folio) {
            $num = intval(substr($last->folio, -4)) + 1;
        } else {
            $num = 1;
        }

        return 'PAG-' . $year . $month . '-' . str_pad($num, 4, '0', STR_PAD_LEFT);
    }

    // =============================
    // Métodos SAT
    // =============================
    public function getCodigoSatSugeridoAttribute()
    {
        if ($this->proveedor && $this->proveedor->codigoSatDefault) {
            return $this->proveedor->codigoSatDefault;
        }

        return CodigoSat::where('codigo_agrupador', '515')->first();
    }

    public function asignarCodigoSatDesdeProveedor()
    {
        if ($this->proveedor && $this->proveedor->codigo_sat_default_id) {
            $this->codigo_sat_id = $this->proveedor->codigo_sat_default_id;
            return true;
        }
        return false;
    }

    public function tieneCodigoSatValido()
    {
        return $this->codigo_sat_id && $this->codigoSat && in_array($this->codigoSat->tipo, ['G', 'A']);
    }

    public function getCodigoSatNombreAttribute()
    {
        return $this->codigoSat ? $this->codigoSat->nombre_cuenta : 'Sin asignar';
    }

    public function getCodigoSatCodigoAttribute()
    {
        return $this->codigoSat ? $this->codigoSat->codigo_agrupador : 'N/A';
    }

    // =============================
    // Aplicar pago
    // =============================
    public function aplicar()
    {
        if ($this->estatus !== 'pendiente') {
            return false;
        }

        if (!$this->codigo_sat_id) {
            throw new \Exception('El pago no tiene un código SAT asignado.');
        }

        return DB::transaction(function () {
            $pago = self::lockForUpdate()->findOrFail($this->id);
            if ($pago->estatus !== 'pendiente') {
                return false;
            }

            $movimiento = $pago->registrarAplicacion();
            $this->refresh();

            return $movimiento;
        });
    }

    public function registrarAplicacion()
    {
        $cuenta = CuentaBancaria::lockForUpdate()->findOrFail($this->cuenta_bancaria_id);
        \App\Services\FacturasPorPagar::validar($this, $cuenta, true);
        $cuenta->decrement('saldo_actual', $this->monto);

        $movimiento = MovimientoBancario::create([
            'cuenta_bancaria_id' => $this->cuenta_bancaria_id,
            'proyecto_id'        => $this->proyecto_id,
            'tipo'               => 'egreso',
            'tipo_egreso_id'     => $this->tipo_egreso_id,
            'categoria_gasto_id' => $this->categoria_gasto_id,
            'metodo_pago_id'     => $this->metodo_pago_id,
            'monto'              => $this->monto,
            'fecha'              => $this->fecha_pago,
            'concepto'           => $this->concepto,
            'referencia'         => $this->referencia,
            'comprobante'        => $this->comprobante,
            'status'             => 'aplicado',
            'observaciones'      => 'Pago: ' . ($this->observaciones ?? ''),
            'created_by'         => $this->created_by,
            'codigo_sat_id'      => $this->codigo_sat_id,
        ]);

        if ($this->factura_proveedor_id) {
            $this->movimiento_cxp_id = $movimiento->id;
        }
        $this->estatus = 'completado';
        $this->save();

        return $movimiento;
    }
}
