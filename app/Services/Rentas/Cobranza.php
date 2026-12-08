<?php

namespace App\Services\Rentas;

use App\Models\Arrendamiento;
use App\Models\ArrendamientoCargo;
use App\Models\ArrendamientoCobro;
use App\Models\ComplementoPago;
use App\Models\Facturacion\Factura;
use App\Models\VentaInmueble;
use App\Services\Cfdi\Motor;
use App\Services\Cfdi\Pagos;
use App\Services\Notificaciones\Notificador;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Cobranza del arrendamiento: el calendario se vuelve cargos (rentas + depósito), se agregan moratorios y cargos extra,
 * los cobros se aplican del cargo más antiguo al más nuevo y generan un depósito pendiente en Tesorería.
 *
 * CFDI: cada cargo facturable (no el depósito en garantía, que no es ingreso) se factura por separado. La renta de casa
 * habitación va exenta (TipoFactor Exento) y los muebles y lo comercial al 16 %; la renta lleva la cuenta predial.
 * Si el cargo ya está pagado al facturar va PUE con la forma del cobro; si no, PPD y cada cobro emite su complemento.
 */
class Cobranza
{
    private const LOCK = 740012;

    /** c_ClaveProdServ: alquiler de vivienda / de locales e instalaciones comerciales. Verificar con el contador. */
    public const CLAVES = ['habitacional' => '80131501', 'comercial' => '80131502'];
    public const UNIDAD = 'E48';

    // ------------------------------------------------------------------ cargos

    /**
     * Convierte el calendario en cargos y agrega el depósito. Idempotente: solo crea las rentas que no existen
     * (aunque se hayan cancelado). En un contrato terminado no crea rentas posteriores a la terminación.
     */
    public static function generar(Arrendamiento $a): int
    {
        if (!in_array($a->estatus, ['vigente', 'terminado'], true)) return 0;
        $a->loadMissing('inmueble');
        $calc = Contrato::calcular($a);
        $existentes = ArrendamientoCargo::where('arrendamiento_id', $a->id)->where('tipo', 'renta')->pluck('numero')->all();
        $tope = $a->estatus === 'terminado' && $a->fecha_terminacion ? $a->fecha_terminacion : null;
        $n = 0;
        foreach ($calc['calendario'] as $f) {
            if (in_array($f['numero'], $existentes)) continue;
            if ($tope && Carbon::parse($f['desde'])->gt($tope)) continue;
            $lineas = self::lineasRenta($a, $f, $calc);
            ArrendamientoCargo::create([
                'arrendamiento_id' => $a->id, 'numero' => $f['numero'], 'tipo' => 'renta',
                'concepto' => "Renta {$f['numero']} de {$calc['meses']} · " . Carbon::parse($f['desde'])->format('d/m/Y') . ' al ' . Carbon::parse($f['hasta'])->format('d/m/Y'),
                'periodo_desde' => $f['desde'], 'periodo_hasta' => $f['hasta'], 'fecha_vencimiento' => $f['pago'], 'created_by' => auth()->id(),
            ] + self::importes($lineas));
            $n++;
        }
        $hayDeposito = ArrendamientoCargo::where('arrendamiento_id', $a->id)->where('tipo', 'deposito')->exists();
        if (!$hayDeposito && (float) $a->deposito_monto > 0) {
            ArrendamientoCargo::create([
                'arrendamiento_id' => $a->id, 'tipo' => 'deposito', 'concepto' => 'Depósito en garantía',
                'fecha_vencimiento' => ($a->fecha_firma ?? $a->fecha_inicio)->toDateString(), 'created_by' => auth()->id(),
            ] + self::importes([['concepto' => 'Depósito en garantía', 'importe' => round((float) $a->deposito_monto, 2), 'gravado' => false, 'factura' => false]]));
            $n++;
        }
        if ($n) $a->registrar('cargos', "$n cargo(s) generados del calendario.");
        return $n;
    }

    /** Desglose fiscal de una renta del calendario. */
    public static function lineasRenta(Arrendamiento $a, array $f, array $calc): array
    {
        $muebles = round($f['muebles'], 2);
        $lineas = [];
        if ($a->uso === 'comercial') {
            $lineas[] = ['concepto' => 'Renta', 'importe' => $f['renta'], 'gravado' => true, 'predial' => true];
        } else {
            $lineas[] = ['concepto' => 'Renta de casa habitación', 'importe' => round($f['renta'] - $muebles, 2), 'gravado' => false, 'predial' => true];
            if ($muebles > 0) $lineas[] = ['concepto' => 'Uso de muebles', 'importe' => $muebles, 'gravado' => true, 'predial' => false];
        }
        if ($f['mantenimiento'] > 0) $lineas[] = ['concepto' => 'Cuota de mantenimiento', 'importe' => $f['mantenimiento'], 'gravado' => $a->uso === 'comercial', 'predial' => false];
        return $lineas;
    }

    public static function importes(array $lineas): array
    {
        $lineas = array_values(array_filter($lineas, fn ($l) => $l['importe'] > 0));
        $exento = round(array_sum(array_map(fn ($l) => $l['gravado'] ? 0 : $l['importe'], $lineas)), 2);
        $gravado = round(array_sum(array_map(fn ($l) => $l['gravado'] ? $l['importe'] : 0, $lineas)), 2);
        $iva = round(array_sum(array_map(fn ($l) => $l['gravado'] ? round($l['importe'] * Contrato::TASA_IVA, 2) : 0, $lineas)), 2);
        return ['lineas' => $lineas, 'exento' => $exento, 'gravado' => $gravado, 'iva' => $iva, 'total' => round($exento + $gravado + $iva, 2)];
    }

    /**
     * Tras un ajuste de renta: las rentas desde $desde sin cobros ni factura se recalculan con el calendario nuevo;
     * las ya cobradas o facturadas se respetan y, si la renta subió, la diferencia queda como cargo aparte.
     */
    public static function recalcular(Arrendamiento $a, Carbon $desde): array
    {
        $a->loadMissing('inmueble');
        $calc = Contrato::calcular($a);
        $filas = collect($calc['calendario'])->keyBy('numero');
        $n = 0; $dif = 0;
        $rentas = ArrendamientoCargo::where('arrendamiento_id', $a->id)->where('tipo', 'renta')->whereNull('cancelado_at')
            ->whereDate('periodo_desde', '>=', $desde)->get();
        foreach ($rentas as $c) {
            $f = $filas[$c->numero] ?? null;
            if (!$f) continue;
            $nuevo = self::importes(self::lineasRenta($a, $f, $calc));
            if (self::pagado($c->id) <= 0 && !self::facturaViva($c)) {
                if (abs($nuevo['total'] - $c->total) > 0.009 || json_encode($nuevo['lineas']) !== json_encode($c->lineas)) { $c->update($nuevo); $n++; }
                continue;
            }
            // Bloqueada: diferencia positiva por concepto contra lo ya cargado (renta + diferencias previas)
            $previas = ArrendamientoCargo::where('origen_cargo_id', $c->id)->where('tipo', 'diferencia')->whereNull('cancelado_at')->get();
            $yaCargado = [];
            foreach (array_merge($c->lineas ?? [], ...$previas->map(fn ($p) => $p->lineas ?? [])->all()) as $l) {
                $yaCargado[$l['concepto']] = ($yaCargado[$l['concepto']] ?? 0) + (float) $l['importe'];
            }
            $lineas = [];
            foreach ($nuevo['lineas'] as $l) {
                $d = round($l['importe'] - ($yaCargado[$l['concepto']] ?? 0), 2);
                if ($d > 0.009) $lineas[] = ['concepto' => $l['concepto'] . ' (diferencia por ajuste)', 'importe' => $d, 'gravado' => $l['gravado'], 'predial' => $l['predial'] ?? false];
            }
            if ($lineas) {
                $lineas = array_map(fn ($l) => $l + ['concepto_base' => str_replace(' (diferencia por ajuste)', '', $l['concepto'])], $lineas);
                ArrendamientoCargo::create(['arrendamiento_id' => $a->id, 'tipo' => 'diferencia', 'origen_cargo_id' => $c->id,
                    'concepto' => "Diferencia por ajuste · {$c->concepto}", 'periodo_desde' => $c->periodo_desde, 'periodo_hasta' => $c->periodo_hasta,
                    'fecha_vencimiento' => max($c->fecha_vencimiento->toDateString(), today()->toDateString()), 'created_by' => auth()->id()]
                    + self::importes(array_map(fn ($l) => array_merge($l, ['concepto' => $l['concepto_base']]), $lineas)));
                $dif++;
            }
        }
        return ['actualizados' => $n, 'diferencias' => $dif];
    }

    /** Cargo manual: servicio, penalización u otro. */
    public static function cargoExtra(Arrendamiento $a, array $d): ArrendamientoCargo
    {
        if (!in_array($a->estatus, ['vigente', 'terminado'], true)) throw ValidationException::withMessages(['estatus' => 'Los cargos se registran con el contrato firmado.']);
        if (!in_array($d['tipo'] ?? '', ['servicio', 'penalizacion', 'danos', 'otro'], true)) throw ValidationException::withMessages(['tipo' => 'Elige el tipo de cargo.']);
        $importe = round((float) ($d['importe'] ?? 0), 2);
        if ($importe <= 0) throw ValidationException::withMessages(['importe' => 'El importe debe ser mayor a cero.']);
        $c = ArrendamientoCargo::create([
            'arrendamiento_id' => $a->id, 'tipo' => $d['tipo'], 'concepto' => $d['concepto'],
            'fecha_vencimiento' => $d['fecha_vencimiento'] ?? today()->toDateString(), 'created_by' => auth()->id(),
        ] + self::importes([['concepto' => $d['concepto'], 'importe' => $importe, 'gravado' => (bool) ($d['gravado'] ?? false), 'predial' => false]]));
        $a->registrar('cargo', ArrendamientoCargo::TIPOS[$c->tipo]['nombre'] . ": {$c->concepto} por " . Notificador::dinero($c->total) . '.');
        return $c;
    }

    public static function cancelarCargo(ArrendamientoCargo $c, string $motivo): void
    {
        if ($c->cancelado_at) throw ValidationException::withMessages(['cargo' => 'El cargo ya estaba cancelado.']);
        if (self::pagado($c->id) > 0) throw ValidationException::withMessages(['cargo' => 'El cargo tiene cobros aplicados: anula primero los cobros.']);
        if (self::facturaViva($c)) throw ValidationException::withMessages(['cargo' => 'El cargo tiene factura: cancélala primero en Facturación.']);
        $c->update(['cancelado_at' => now(), 'motivo_cancelacion' => $motivo]);
        $c->arrendamiento->registrar('cargo', "Cargo cancelado ({$c->concepto}): $motivo");
    }

    /**
     * Intereses moratorios a la fecha sobre las rentas vencidas: saldo × tasa mensual × días de atraso / 30, contados desde
     * el vencimiento una vez pasados los días de gracia. Descuenta lo ya cargado por cada renta.
     */
    public static function moratorios(Arrendamiento $a, ?Carbon $al = null): array
    {
        $al ??= today();
        $tasa = (float) $a->moratorio_pct / 100;
        $cargados = ArrendamientoCargo::where('arrendamiento_id', $a->id)->where('tipo', 'moratorio')->whereNull('cancelado_at')
            ->get()->groupBy('origen_cargo_id')->map(fn ($g) => round($g->sum(fn ($c) => $c->exento + $c->gravado), 2));
        $filas = [];
        foreach (self::cargos($a) as $c) {
            if ($c['tipo'] !== 'renta' || $c['saldo'] <= 0 || $c['cancelado']) continue;
            $dias = (int) Carbon::parse($c['fecha_vencimiento'])->diffInDays($al, false);
            if ($dias <= (int) $a->dias_gracia) continue;
            $interes = round($c['saldo'] * $tasa * $dias / 30, 2);
            $pendiente = round($interes - ($cargados[$c['id']] ?? 0), 2);
            if ($pendiente > 0) $filas[] = ['cargo_id' => $c['id'], 'concepto' => $c['concepto'], 'saldo' => $c['saldo'], 'dias' => $dias, 'importe' => $pendiente];
        }
        return $filas;
    }

    /** Convierte los moratorios calculados en cargos. Causan IVA si la renta lo causa (lo accesorio sigue a lo principal). */
    public static function cargarMoratorios(Arrendamiento $a): int
    {
        if (!in_array($a->estatus, ['vigente', 'terminado'], true)) throw ValidationException::withMessages(['estatus' => 'El contrato no está firmado.']);
        $filas = self::moratorios($a);
        if (!$filas) throw ValidationException::withMessages(['moratorios' => 'No hay rentas con atraso mayor a los días de gracia.']);
        DB::transaction(function () use ($a, $filas) {
            foreach ($filas as $f) {
                ArrendamientoCargo::create([
                    'arrendamiento_id' => $a->id, 'tipo' => 'moratorio', 'origen_cargo_id' => $f['cargo_id'],
                    'concepto' => "Intereses moratorios ({$f['dias']} días) · {$f['concepto']}", 'fecha_vencimiento' => today()->toDateString(), 'created_by' => auth()->id(),
                ] + self::importes([['concepto' => 'Intereses moratorios', 'importe' => $f['importe'], 'gravado' => $a->uso === 'comercial', 'predial' => false]]));
            }
            $a->registrar('cargo', count($filas) . ' cargo(s) de moratorios por ' . Notificador::dinero(array_sum(array_column($filas, 'importe'))) . ' más IVA si aplica.');
        });
        return count($filas);
    }

    /** Al terminar: se cancelan las rentas de periodos que empiezan después de la terminación (sin cobros ni factura). */
    public static function cancelarPosteriores(Arrendamiento $a, Carbon $fecha): int
    {
        $n = 0;
        foreach (ArrendamientoCargo::where('arrendamiento_id', $a->id)->where('tipo', 'renta')->whereNull('cancelado_at')->where('periodo_desde', '>', $fecha->toDateString())->get() as $c) {
            if (self::pagado($c->id) > 0 || self::facturaViva($c)) continue;
            $c->update(['cancelado_at' => now(), 'motivo_cancelacion' => 'Contrato terminado el ' . $fecha->format('d/m/Y')]);
            $n++;
        }
        if ($n) $a->registrar('cargos', "$n renta(s) posteriores a la terminación canceladas.");
        return $n;
    }

    // ------------------------------------------------------------------ cobros

    /** $interno: la aplicación del depósito al desocupar (no pasa por Tesorería ni cuenta como efectivo). */
    public static function cobrar(Arrendamiento $a, array $d, bool $interno = false): ArrendamientoCobro
    {
        if (!in_array($a->estatus, ['vigente', 'terminado'], true)) throw ValidationException::withMessages(['estatus' => 'Se cobra con el contrato firmado.']);
        if (!isset(Arrendamiento::FORMAS_COBRO[$d['forma'] ?? ''])) throw ValidationException::withMessages(['forma' => 'Elige la forma de cobro.']);
        if (!empty(Arrendamiento::FORMAS_COBRO[$d['forma']]['interna']) !== $interno) {
            throw ValidationException::withMessages(['forma' => 'El depósito se aplica desde la desocupación del contrato.']);
        }
        $monto = round((float) ($d['monto'] ?? 0), 2);
        if ($monto <= 0) throw ValidationException::withMessages(['monto' => 'El monto debe ser mayor a cero.']);
        $fecha = Carbon::parse($d['fecha'] ?? today());

        return DB::transaction(function () use ($a, $d, $monto, $fecha, $interno) {
            DB::select('select pg_advisory_xact_lock(?)', [self::LOCK]);
            $pendientes = collect(self::cargos($a))->filter(fn ($c) => !$c['cancelado'] && $c['saldo'] > 0 && (!$interno || $c['tipo'] !== 'deposito'));
            if (!empty($d['cargos'])) {
                $orden = array_map('intval', $d['cargos']);
                $pendientes = $pendientes->filter(fn ($c) => in_array($c['id'], $orden, true))->sortBy(fn ($c) => array_search($c['id'], $orden, true));
            }
            $saldo = round($pendientes->sum('saldo'), 2);
            if ($monto - $saldo > 0.009) {
                throw ValidationException::withMessages(['monto' => 'El cobro excede lo que se debe ' . (!empty($d['cargos']) ? 'en los cargos elegidos ' : '') . '(' . Notificador::dinero($saldo) . ').']);
            }
            if ($d['forma'] === 'efectivo') {
                $limite = round(Arrendamiento::UMA_EFECTIVO * VentaInmueble::uma(), 2);
                $mes = (float) ArrendamientoCobro::where('arrendamiento_id', $a->id)->whereNull('anulado_at')->where('forma', 'efectivo')
                    ->whereBetween('fecha', [$fecha->copy()->startOfMonth()->toDateString(), $fecha->copy()->endOfMonth()->toDateString()])->sum('monto');
                if ($mes + $monto >= $limite) {
                    throw ValidationException::withMessages(['forma' => 'La Ley Antilavado (art. 32) prohíbe recibir en efectivo ' . number_format(Arrendamiento::UMA_EFECTIVO) . ' UMA o más al mes por el uso de un inmueble ('
                        . Notificador::dinero($limite) . '); este mes van ' . Notificador::dinero($mes) . ' en efectivo. Pide transferencia o cheque.']);
                }
            }

            $cobro = ArrendamientoCobro::create([
                'arrendamiento_id' => $a->id, 'folio' => self::folioCobro(), 'fecha' => $fecha->toDateString(), 'monto' => $monto, 'forma' => $d['forma'],
                'referencia' => $d['referencia'] ?? null, 'cuenta_bancaria_id' => $d['cuenta_bancaria_id'] ?? null, 'notas' => $d['notas'] ?? null,
                'created_by' => auth()->id(),
            ]);
            $resta = $monto;
            $aplicado = [];
            foreach ($pendientes as $c) {
                if ($resta <= 0) break;
                $m = round(min($c['saldo'], $resta), 2);
                $cobro->aplicaciones()->create(['cargo_id' => $c['id'], 'monto' => $m]);
                $resta = round($resta - $m, 2);
                $aplicado[] = $c['concepto'];
                if ($c['factura_id'] && $c['factura_viva']) {
                    DB::table('facturas')->where('factura_id', $c['factura_id'])
                        ->update(['saldo_disponible' => DB::raw('GREATEST(0, saldo_disponible - ' . $m . ')'), 'updated_at' => now()]);
                }
            }
            if (!empty($d['cuenta_bancaria_id']) && !$interno) $cobro->update(['deposito_id' => self::deposito($a, $cobro)]);
            if ($interno) $a->update(['deposito_aplicado' => round((float) $a->deposito_aplicado + $monto, 2)]);
            $a->registrar('cobro', "{$cobro->folio}: " . Notificador::dinero($monto) . ' · ' . Arrendamiento::FORMAS_COBRO[$cobro->forma]['nombre']
                . ($cobro->referencia ? " · {$cobro->referencia}" : '') . '. Aplicado a: ' . implode('; ', $aplicado) . '.');

            if (!$interno) DB::afterCommit(function () use ($a, $cobro) {
                $a->loadMissing(['inmueble', 'inquilino']);
                Notificador::disparar('renta.cobro', [
                    'vars' => ['folio' => $a->folio, 'recibo' => $cobro->folio, 'monto' => Notificador::dinero($cobro->monto), 'inquilino' => $a->inquilino->nombre,
                        'inmueble' => $a->inmueble->nombre ?: $a->inmueble->clave, 'saldo' => Notificador::dinero(self::estadoCuenta($a)['totales']['vencido'])],
                    'url' => "/inmobiliaria/rentas/{$a->id}", 'involucrados' => [$a->responsable_id],
                ]);
            });
            return $cobro;
        });
    }

    public static function anularCobro(ArrendamientoCobro $c, string $motivo): void
    {
        if ($c->anulado_at) throw ValidationException::withMessages(['cobro' => 'El cobro ya estaba anulado.']);
        if ($c->complemento_pago_id) {
            $cp = ComplementoPago::find($c->complemento_pago_id);
            if ($cp && $cp->estatus === 'Timbrado') throw ValidationException::withMessages(['cobro' => "El cobro tiene el complemento de pago {$cp->folio} timbrado: cancélalo primero."]);
        }
        $deDeposito = (float) $c->aplicaciones()->whereHas('cargo', fn ($q) => $q->where('tipo', 'deposito'))->sum('monto');
        if ($deDeposito > 0) {
            $a = $c->arrendamiento;
            $quedaria = collect(self::cargos($a))->where('tipo', 'deposito')->where('cancelado', false)->sum('pagado') - $deDeposito;
            if ($quedaria + 0.009 < (float) $a->deposito_aplicado + (float) $a->deposito_devuelto) {
                throw ValidationException::withMessages(['cobro' => 'El depósito de este cobro ya se aplicó o se devolvió: anula primero esa aplicación o devolución.']);
            }
        }
        $dep = $c->deposito_id ? DB::table('depositos')->where('id', $c->deposito_id)->first() : null;
        if ($dep && !$dep->deleted_at && $dep->estatus !== 'pendiente') {
            throw ValidationException::withMessages(['cobro' => "El depósito {$dep->folio} ya está {$dep->estatus} en Tesorería: cancélalo allá primero."]);
        }
        DB::transaction(function () use ($c, $motivo, $dep) {
            if ($dep && !$dep->deleted_at) DB::table('depositos')->where('id', $dep->id)->update(['deleted_at' => now(), 'updated_at' => now()]);
            if ($c->complemento_pago_id) ComplementoPago::where('id', $c->complemento_pago_id)->where('estatus', 'Pendiente')->delete();
            foreach ($c->aplicaciones()->with('cargo')->get() as $ap) {
                if ($ap->cargo && self::facturaViva($ap->cargo)) {
                    DB::table('facturas')->where('factura_id', $ap->cargo->factura_id)
                        ->update(['saldo_disponible' => DB::raw('LEAST(total, saldo_disponible + ' . (float) $ap->monto . ')'), 'updated_at' => now()]);
                }
            }
            $c->update(['anulado_at' => now(), 'anulado_por' => auth()->id(), 'motivo_anulacion' => $motivo]);
            if ($c->forma === 'aplicacion_deposito') {
                $a = $c->arrendamiento;
                $a->update(['deposito_aplicado' => max(0, round((float) $a->deposito_aplicado - (float) $c->monto, 2))]);
            }
            $c->arrendamiento->registrar('cobro', "{$c->folio} anulado (" . Notificador::dinero($c->monto) . "): $motivo");
        });
    }

    /** Depósito pendiente en Tesorería: allá se aplica y mueve el saldo del banco. La factura ya quedó saldada aquí. */
    private static function deposito(Arrendamiento $a, ArrendamientoCobro $c): ?int
    {
        if (!class_exists(\App\Models\Deposito::class)) return null;
        $a->loadMissing(['inmueble', 'inquilino']);
        $tipo = DB::table('tipos_ingreso')->where('nombre', 'Arrendamiento')->value('id') ?? DB::table('tipos_ingreso')->where('activo', true)->orderBy('id')->value('id');
        return DB::table('depositos')->insertGetId([
            'folio' => \App\Models\Deposito::generarFolio(), 'fecha' => $c->fecha, 'monto' => $c->monto,
            'concepto' => mb_substr("Cobro renta {$a->folio} ({$c->folio}) · " . ($a->inmueble->nombre ?: $a->inmueble->clave), 0, 250),
            'cuenta_bancaria_id' => $c->cuenta_bancaria_id, 'proyecto_id' => $a->inmueble->proyecto_id, 'tipo_ingreso_id' => $tipo,
            'estatus' => 'pendiente', 'referencia' => $c->referencia,
            'observaciones' => "Generado desde Rentas. Inquilino: {$a->inquilino->nombre}. Ya aplicado a sus cargos y facturas en Rentas: no lo apliques a facturas otra vez.",
            'created_by' => auth()->id() ?? $a->created_by, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    // ------------------------------------------------------------------ CFDI

    /** El cliente fiscal (contactos) del inquilino: se liga por contacto_id o por RFC, o se crea. */
    public static function contacto(Arrendamiento $a): int
    {
        $q = $a->inquilino;
        $rfc = mb_strtoupper(trim((string) $q->rfc));
        if ($rfc === '' || blank($q->regimen_fiscal) || blank($q->codigo_postal)) {
            throw ValidationException::withMessages(['inquilino' => 'Para facturar, el inquilino necesita RFC, régimen fiscal y código postal.']);
        }
        $datos = ['razon_social' => mb_strtoupper(trim($q->nombre)), 'satcat_regimen_fiscal_clave' => $q->regimen_fiscal, 'codigo_postal' => $q->codigo_postal,
            'satcat_uso_cfdi_clave' => $q->uso_cfdi ?: 'G03'];
        $id = $q->contacto_id && DB::table('contactos')->where('contacto_id', $q->contacto_id)->exists() ? $q->contacto_id
            : DB::table('contactos')->where('rfc', $rfc)->value('contacto_id');
        if ($id) {
            DB::table('contactos')->where('contacto_id', $id)->update($datos + ['updated_at' => now()]);
        } else {
            $id = DB::table('contactos')->insertGetId($datos + ['rfc' => $rfc, 'email_facturacion' => $q->email, 'telefono' => mb_substr((string) $q->telefono, 0, 20) ?: null,
                'tipo' => 'cliente', 'estatus' => true, 'created_at' => now(), 'updated_at' => now()], 'contacto_id');
        }
        if ((int) $q->contacto_id !== (int) $id) $q->update(['contacto_id' => $id]);
        return (int) $id;
    }

    public static function facturaViva(ArrendamientoCargo $c): bool
    {
        return $c->factura_id && DB::table('facturas')->where('factura_id', $c->factura_id)->whereNull('deleted_at')->where('estatus', '!=', Motor::CANCELADA)->exists();
    }

    public static function facturar(ArrendamientoCargo $c, array $d = []): int
    {
        $a = $c->arrendamiento()->with(['inmueble', 'inquilino'])->firstOrFail();
        if ($c->cancelado_at) throw ValidationException::withMessages(['cargo' => 'El cargo está cancelado.']);
        if (!ArrendamientoCargo::TIPOS[$c->tipo]['factura']) throw ValidationException::withMessages(['cargo' => 'El depósito en garantía no es ingreso: no se factura (se devuelve al terminar).']);
        if (self::facturaViva($c)) throw ValidationException::withMessages(['cargo' => 'El cargo ya tiene factura.']);
        $contacto = self::contacto($a);

        return DB::transaction(function () use ($a, $c, $d, $contacto) {
            $serieId = ($d['cat_serie_id'] ?? null) ?: $a->cat_serie_id
                ?: DB::table('cat_series')->where('cat_tipo_comprobante', 'I')->where('activo', true)->orderBy('cat_serie_id')->value('cat_serie_id');
            if (!$serieId) throw ValidationException::withMessages(['serie' => 'No hay serie de facturación de ingreso activa.']);
            $serie = DB::table('cat_series')->where('cat_serie_id', $serieId)->lockForUpdate()->first();
            if (!$serie || !$serie->activo) throw ValidationException::withMessages(['serie' => 'La serie no existe o está inactiva.']);
            if ($serie->cat_tipo_comprobante !== 'I') throw ValidationException::withMessages(['serie' => "La serie {$serie->serie} no es de facturas de ingreso."]);
            if (!$a->cat_serie_id) $a->update(['cat_serie_id' => $serieId]);
            $folio = str_pad((string) (($serie->folio_actual ?? 0) + 1), 6, '0', STR_PAD_LEFT);

            // Pagado completo → PUE con la forma del cobro; si no → PPD y forma 99 (cada cobro emite complemento)
            $pagado = self::pagado($c->id);
            $pue = $pagado >= $c->total - 0.009;
            $forma = '99';
            if ($pue) {
                $ultimo = ArrendamientoCobro::join('arrendamiento_aplicaciones as ap', 'ap.cobro_id', '=', 'arrendamiento_cobros.id')
                    ->where('ap.cargo_id', $c->id)->whereNull('arrendamiento_cobros.anulado_at')->orderByDesc('ap.monto')->value('arrendamiento_cobros.forma');
                $forma = Arrendamiento::FORMAS_COBRO[$ultimo]['sat'] ?? '03';
            }
            $clave = self::CLAVES[$a->uso] ?? self::CLAVES['habitacional'];
            $predial = $a->inmueble->cuenta_predial;
            $periodo = $c->periodo_desde ? ' del ' . $c->periodo_desde->format('d/m/Y') . ' al ' . $c->periodo_hasta->format('d/m/Y') : '';
            $donde = trim(($a->inmueble->nombre ?: $a->inmueble->clave) . ' ' . ($a->inmueble->direccion() ?? ''));

            $fid = DB::table('facturas')->insertGetId([
                'contacto_id' => $contacto, 'proyecto_id' => $a->inmueble->proyecto_id, 'cat_serie_id' => $serieId,
                'cat_sucursal_id' => DB::table('cat_sucursales')->where('estatus', true)->value('cat_sucursal_id') ?? 1,
                'folio' => $folio, 'fecha' => $d['fecha'] ?? now()->toDateString(), 'fecha_vencimiento' => $c->fecha_vencimiento->toDateString(),
                'cat_monedas_clave' => 'MXN', 'tipo_cambio' => 1,
                'subtotal' => round($c->exento + $c->gravado, 2), 'descuento' => 0, 'iva' => $c->iva, 'total' => $c->total,
                'saldo_disponible' => round(max(0, $c->total - $pagado), 2),
                'satcat_uso_cfdi_clave' => $a->inquilino->uso_cfdi ?: 'G03', 'satcat_formas_pago_clave' => $forma, 'satcat_metodos_pago_clave' => $pue ? 'PUE' : 'PPD',
                'satcat_regimen_fiscal_clave' => $a->inquilino->regimen_fiscal,
                'tipo_comprobante' => 'I', 'observaciones' => "Contrato de arrendamiento {$a->folio} · {$c->concepto}",
                'arrendamiento_id' => $a->id, 'estatus' => 1, 'created_by' => auth()->id(), 'created_at' => now(), 'updated_at' => now(),
            ], 'factura_id');
            foreach ($c->lineas ?? [] as $l) {
                $base = round((float) $l['importe'], 2);
                $iva = $l['gravado'] ? round($base * Contrato::TASA_IVA, 2) : 0;
                DB::table('facturas_conceptos')->insert([
                    'factura_id' => $fid, 'descripcion' => mb_substr("{$l['concepto']}{$periodo} · {$donde}. Contrato {$a->folio}", 0, 255), 'cantidad' => 1,
                    'satcat_unidades_clave' => self::UNIDAD, 'satcat_clave_productos_clave' => $clave, 'valor_unitario' => $base, 'descuento' => 0,
                    'importe' => $base, 'subtotal' => $base, 'iva' => $iva, 'tasa_iva' => $l['gravado'] ? Contrato::TASA_IVA * 100 : 0,
                    'iva_exento' => !$l['gravado'], 'cuenta_predial' => !empty($l['predial']) && $predial ? $predial : null,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
            DB::table('cat_series')->where('cat_serie_id', $serieId)->update(['folio_actual' => ($serie->folio_actual ?? 0) + 1]);
            $c->update(['factura_id' => $fid]);
            $a->registrar('factura', "Factura {$serie->serie}-{$folio} (" . ($pue ? 'PUE' : 'PPD') . ") por {$c->concepto}: " . Notificador::dinero($c->total) . '.');
            return $fid;
        });
    }

    /** Timbra (real, con el PAC) la factura de un cargo. */
    public static function timbrar(int $facturaId): array
    {
        $f = Factura::whereNotNull('arrendamiento_id')->find($facturaId);
        if (!$f) throw ValidationException::withMessages(['factura' => 'Factura de renta no encontrada.']);
        if ((int) $f->estatus !== Motor::PENDIENTE) throw ValidationException::withMessages(['factura' => 'La factura no está pendiente de timbrar.']);
        $r = Motor::timbrar($f);
        if (!($r['success'] ?? false)) throw ValidationException::withMessages(['factura' => $r['error'] ?? 'No se pudo timbrar.']);
        return $r;
    }

    /**
     * Complemento de pago del cobro por lo aplicado a facturas PPD timbradas (con el monto exacto de cada aplicación).
     * Queda pendiente: se timbra con Pagos::timbrar.
     */
    public static function complemento(ArrendamientoCobro $cobro): ComplementoPago
    {
        if ($cobro->anulado_at) throw ValidationException::withMessages(['cobro' => 'El cobro está anulado.']);
        if ($cobro->complemento_pago_id && ($cp = ComplementoPago::find($cobro->complemento_pago_id))) return $cp;
        $a = $cobro->arrendamiento()->with('inquilino')->firstOrFail();
        $docs = [];
        foreach ($cobro->aplicaciones()->with('cargo')->get() as $ap) {
            $f = $ap->cargo?->factura_id ? Factura::find($ap->cargo->factura_id) : null;
            if (!$f || $f->deleted_at || $f->satcat_metodos_pago_clave !== 'PPD' || (int) $f->estatus !== Motor::TIMBRADA) continue;
            $saldo = Pagos::saldoFiscal($f->factura_id);
            if ($ap->monto - $saldo > 0.009) throw ValidationException::withMessages(['cobro' => "La factura {$f->folio} solo tiene " . Notificador::dinero($saldo) . ' de saldo fiscal.']);
            $docs[] = ['factura_id' => $f->factura_id, 'imp_pagado' => round($ap->monto, 2)];
        }
        if (!$docs) throw ValidationException::withMessages(['cobro' => 'El cobro no paga facturas PPD timbradas: no lleva complemento (timbra primero la factura del cargo).']);
        $contacto = self::contacto($a);
        return DB::transaction(function () use ($cobro, $docs, $contacto) {
            $forma = Arrendamiento::FORMAS_COBRO[$cobro->forma];
            $cp = ComplementoPago::create([
                'folio' => ComplementoPago::generarFolio(), 'cliente_id' => $contacto, 'rfc' => DB::table('contactos')->where('contacto_id', $contacto)->value('rfc'),
                'fecha_pago' => $cobro->fecha->toDateString(), 'forma_pago' => $forma['nombre'], 'forma_pago_sat' => $forma['sat'],
                'num_operacion' => $cobro->referencia, 'monto' => round(array_sum(array_column($docs, 'imp_pagado')), 2), 'estatus' => 'Pendiente',
                'created_by' => auth()->id(),
            ]);
            foreach ($docs as $doc) DB::table('complemento_pago_documentos')->insert($doc + ['complemento_pago_id' => $cp->id, 'created_at' => now(), 'updated_at' => now()]);
            $cobro->update(['complemento_pago_id' => $cp->id]);
            $cobro->arrendamiento->registrar('complemento', "Complemento de pago {$cp->folio} del cobro {$cobro->folio} por " . Notificador::dinero($cp->monto) . '.');
            return $cp;
        });
    }

    // ------------------------------------------------------------------ consulta

    public static function pagado(int $cargoId): float
    {
        return round((float) DB::table('arrendamiento_aplicaciones as ap')->join('arrendamiento_cobros as c', 'c.id', '=', 'ap.cobro_id')
            ->where('ap.cargo_id', $cargoId)->whereNull('c.anulado_at')->sum('ap.monto'), 2);
    }

    /** Cargos con lo pagado, saldo, atraso y su factura. */
    public static function cargos(Arrendamiento $a): array
    {
        $cargos = ArrendamientoCargo::where('arrendamiento_id', $a->id)->orderBy('fecha_vencimiento')->orderBy('id')->get();
        $pagos = DB::table('arrendamiento_aplicaciones as ap')->join('arrendamiento_cobros as c', 'c.id', '=', 'ap.cobro_id')
            ->whereIn('ap.cargo_id', $cargos->pluck('id'))->whereNull('c.anulado_at')->groupBy('ap.cargo_id')
            ->selectRaw('ap.cargo_id, sum(ap.monto) as pagado')->pluck('pagado', 'cargo_id');
        $facturas = DB::table('facturas as f')->leftJoin('cat_series as s', 's.cat_serie_id', '=', 'f.cat_serie_id')->leftJoin('cfdi', 'cfdi.factura_id', '=', 'f.factura_id')
            ->whereIn('f.factura_id', $cargos->pluck('factura_id')->filter())->whereNull('f.deleted_at')
            ->get(['f.factura_id', 'f.folio', 's.serie', 'f.estatus', 'f.satcat_metodos_pago_clave as metodo', 'cfdi.timbrefiscaldigitalUUID as uuid'])->keyBy('factura_id');
        $hoy = today();
        $gracia = (int) $a->dias_gracia;
        return $cargos->map(function ($c) use ($pagos, $facturas, $hoy, $gracia) {
            $pagado = round((float) ($pagos[$c->id] ?? 0), 2);
            $saldo = $c->cancelado_at ? 0.0 : round(max(0, $c->total - $pagado), 2);
            $atraso = $saldo > 0 ? (int) $c->fecha_vencimiento->diffInDays($hoy, false) : 0;
            $f = $c->factura_id ? ($facturas[$c->factura_id] ?? null) : null;
            $viva = $f && (int) $f->estatus !== Motor::CANCELADA;
            $estado = $c->cancelado_at ? 'cancelado' : ($saldo <= 0 ? 'pagado' : ($atraso > $gracia ? 'vencido' : ($pagado > 0 ? 'parcial' : ($atraso >= 0 ? 'por_pagar' : 'futuro'))));
            return [
                'id' => $c->id, 'numero' => $c->numero, 'tipo' => $c->tipo, 'tipo_nombre' => ArrendamientoCargo::TIPOS[$c->tipo]['nombre'] ?? $c->tipo,
                'concepto' => $c->concepto, 'periodo_desde' => $c->periodo_desde?->toDateString(), 'periodo_hasta' => $c->periodo_hasta?->toDateString(),
                'fecha_vencimiento' => $c->fecha_vencimiento->toDateString(), 'lineas' => $c->lineas ?? [],
                'exento' => $c->exento, 'gravado' => $c->gravado, 'iva' => $c->iva, 'total' => $c->total, 'pagado' => $pagado, 'saldo' => $saldo,
                'atraso' => max(0, $atraso), 'estado' => $estado, 'cancelado' => (bool) $c->cancelado_at, 'motivo_cancelacion' => $c->motivo_cancelacion,
                'facturable' => ArrendamientoCargo::TIPOS[$c->tipo]['factura'] ?? false,
                'factura_id' => $viva ? $c->factura_id : null, 'factura_viva' => $viva,
                'factura' => $viva ? ['id' => $f->factura_id, 'folio' => trim(($f->serie ?? '') . '-' . $f->folio, '-'), 'estatus' => (int) $f->estatus,
                    'timbrada' => (int) $f->estatus === Motor::TIMBRADA, 'metodo' => $f->metodo, 'uuid' => $f->uuid] : null,
            ];
        })->all();
    }

    public const ESTADOS = [
        'futuro' => ['nombre' => 'Por vencer', 'color' => '#64748b'], 'por_pagar' => ['nombre' => 'En plazo de pago', 'color' => '#ca8a04'],
        'parcial' => ['nombre' => 'Pago parcial', 'color' => '#2563eb'], 'vencido' => ['nombre' => 'Vencido', 'color' => '#dc2626'],
        'pagado' => ['nombre' => 'Pagado', 'color' => '#16a34a'], 'cancelado' => ['nombre' => 'Cancelado', 'color' => '#9ca3af'],
    ];

    /** Estado de cuenta: cargos, cobros, totales y antigüedad de lo vencido. */
    public static function estadoCuenta(Arrendamiento $a): array
    {
        $cargos = collect(self::cargos($a));
        $vivos = $cargos->where('cancelado', false);
        $hoy = today()->toDateString();
        $exigible = $vivos->filter(fn ($c) => $c['fecha_vencimiento'] <= $hoy);
        $antiguedad = ['1_30' => 0.0, '31_60' => 0.0, '61_90' => 0.0, '90_mas' => 0.0];
        foreach ($vivos->where('estado', 'vencido') as $c) {
            $k = $c['atraso'] <= 30 ? '1_30' : ($c['atraso'] <= 60 ? '31_60' : ($c['atraso'] <= 90 ? '61_90' : '90_mas'));
            $antiguedad[$k] = round($antiguedad[$k] + $c['saldo'], 2);
        }
        $deposito = $vivos->where('tipo', 'deposito');
        $cobros = ArrendamientoCobro::where('arrendamiento_id', $a->id)->with('aplicaciones.cargo')->orderByDesc('fecha')->orderByDesc('id')->get();
        $complementos = ComplementoPago::whereIn('id', $cobros->pluck('complemento_pago_id')->filter())->get(['id', 'folio', 'estatus', 'uuid'])->keyBy('id');
        $depositos = DB::table('depositos')->whereIn('id', $cobros->pluck('deposito_id')->filter())->get(['id', 'folio', 'estatus', 'deleted_at'])->keyBy('id');
        return [
            'cargos' => $cargos->all(),
            'cobros' => $cobros->map(fn ($c) => [
                'id' => $c->id, 'folio' => $c->folio, 'fecha' => $c->fecha->toDateString(), 'monto' => $c->monto, 'forma' => $c->forma,
                'forma_nombre' => Arrendamiento::FORMAS_COBRO[$c->forma]['nombre'] ?? $c->forma, 'referencia' => $c->referencia, 'notas' => $c->notas,
                'anulado' => (bool) $c->anulado_at, 'motivo_anulacion' => $c->motivo_anulacion,
                'aplicado' => $c->aplicaciones->map(fn ($ap) => ['concepto' => $ap->cargo?->concepto, 'monto' => $ap->monto])->all(),
                'deposito' => ($d = $depositos[$c->deposito_id] ?? null) ? ['folio' => $d->folio, 'estatus' => $d->deleted_at ? 'eliminado' : $d->estatus] : null,
                'complemento' => ($cp = $complementos[$c->complemento_pago_id] ?? null) ? ['id' => $cp->id, 'folio' => $cp->folio, 'estatus' => $cp->estatus, 'uuid' => $cp->uuid] : null,
                'admite_complemento' => !$c->anulado_at && !$cp && $c->aplicaciones->contains(fn ($ap) => $ap->cargo && $ap->cargo->factura_id
                    && DB::table('facturas')->where('factura_id', $ap->cargo->factura_id)->whereNull('deleted_at')->where('estatus', Motor::TIMBRADA)->where('satcat_metodos_pago_clave', 'PPD')->exists()),
            ])->all(),
            'totales' => [
                'cargado' => round($vivos->sum('total'), 2), 'pagado' => round($vivos->sum('pagado'), 2), 'saldo' => round($vivos->sum('saldo'), 2),
                'exigible' => round($exigible->sum('saldo'), 2), 'vencido' => round($vivos->where('estado', 'vencido')->sum('saldo'), 2),
                'por_vencer' => round($vivos->filter(fn ($c) => $c['fecha_vencimiento'] > $hoy)->sum('saldo'), 2),
                'rentas_vencidas' => $vivos->where('estado', 'vencido')->where('tipo', 'renta')->count(),
                'deposito_pactado' => round($deposito->sum('total'), 2), 'deposito_recibido' => round($deposito->sum('pagado'), 2),
                'moratorio_estimado' => round(array_sum(array_column(self::moratorios($a), 'importe')), 2),
                'por_facturar' => $vivos->filter(fn ($c) => $c['facturable'] && !$c['factura_id'] && $c['fecha_vencimiento'] <= $hoy)->count(),
            ],
            'antiguedad' => $antiguedad,
        ];
    }

    /** Cartera de todos los contratos firmados: para el tablero y la antigüedad de saldos. */
    public static function cartera(): Collection
    {
        return Arrendamiento::with(['inmueble', 'inquilino'])->whereIn('estatus', ['vigente', 'terminado'])->get()
            ->map(fn ($a) => ['arrendamiento' => $a, 'ec' => self::estadoCuenta($a)])
            ->filter(fn ($x) => $x['arrendamiento']->estatus === 'vigente' || $x['ec']['totales']['saldo'] > 0)->values();
    }

    private static function folioCobro(): string
    {
        $pre = 'REC-' . now()->year . '-';
        $n = ArrendamientoCobro::where('folio', 'like', $pre . '%')->pluck('folio')->map(fn ($f) => (int) substr($f, strlen($pre)))->max() ?? 0;
        return $pre . str_pad($n + 1, 5, '0', STR_PAD_LEFT);
    }
}
