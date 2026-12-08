<?php

namespace App\Services\Ventas;

use App\Models\Comprador;
use App\Models\Inmueble;
use App\Models\InmuebleCosto;
use App\Models\VentaCobro;
use App\Models\VentaInmueble;
use App\Models\VentaPlanPago;
use App\Services\Notificaciones\Notificador;
use App\Services\Remates\Embudo;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Reglas de la venta de inmuebles y su efecto en el resto del ERP:
 *  - la venta lleva el estatus del inmueble (apartado → vendido → escriturado → entregado; al cancelar vuelve a disponible)
 *    y, si es una casa de remate, el embudo del remate le sigue;
 *  - cada cobro con cuenta bancaria crea un depósito pendiente en Tesorería (tipo de ingreso "Venta de inmuebles");
 *  - al escriturar, la comisión pasa como costo del inmueble; se puede programar su pago en Programación de pagos;
 *  - Ley Antilavado: no se acepta efectivo arriba del límite y se avisa cuando la operación requiere aviso al SAT.
 */
class Operacion
{
    private const LOCK = 740004;
    /** Estatus del inmueble con los que se puede apartar (en obra = preventa). */
    public const APARTABLE = ['disponible', 'en_obra'];

    public static function apartar(array $d, bool $cobrarApartado = false, ?int $cuentaId = null): VentaInmueble
    {
        $v = DB::transaction(function () use ($d, $cobrarApartado, $cuentaId) {
            DB::select('select pg_advisory_xact_lock(?)', [self::LOCK]);
            $inm = Inmueble::lockForUpdate()->findOrFail($d['inmueble_id']);
            if ($arr = \App\Models\Arrendamiento::where('inmueble_id', $inm->id)->whereIn('estatus', \App\Models\Arrendamiento::activos())->first()) {
                throw ValidationException::withMessages(['inmueble_id' => "El inmueble tiene el contrato de renta {$arr->folio} (" . mb_strtolower(\App\Models\Arrendamiento::ESTATUS[$arr->estatus]['nombre']) . '): termínalo o cancélalo antes de venderlo.']);
            }
            if (!in_array($inm->estatus, self::APARTABLE, true)) {
                throw ValidationException::withMessages(['inmueble_id' => "El inmueble {$inm->clave} está " . mb_strtolower(Inmueble::ESTATUS[$inm->estatus]['nombre'] ?? $inm->estatus) . ': solo se apartan inmuebles disponibles o en obra (preventa).']);
            }
            if (!$inm->seVende()) {
                throw ValidationException::withMessages(['inmueble_id' => "El inmueble {$inm->clave} está destinado solo a renta: cambia su destino a venta (o venta o renta) en su ficha."]);
            }
            if ($otra = VentaInmueble::where('inmueble_id', $inm->id)->whereIn('estatus', self::activas())->first()) {
                throw ValidationException::withMessages(['inmueble_id' => "El inmueble ya tiene la venta {$otra->folio}."]);
            }
            if (($d['monto_apartado'] ?? 0) > $d['precio_venta']) {
                throw ValidationException::withMessages(['monto_apartado' => 'El apartado no puede ser mayor que el precio.']);
            }

            $pre = 'VTA-' . now()->year . '-';
            $n = VentaInmueble::withTrashed()->where('folio', 'like', $pre . '%')->pluck('folio')->map(fn ($f) => (int) substr($f, strlen($pre)))->max() ?? 0;
            $v = VentaInmueble::create($d + [
                'folio' => $pre . str_pad($n + 1, 4, '0', STR_PAD_LEFT), 'estatus' => 'apartado',
                'precio_lista' => $inm->precio_lista,
                'comision_monto' => round(($d['precio_venta'] ?? 0) * ($d['comision_pct'] ?? 0) / 100, 2),
                'created_by' => auth()->id(), 'updated_by' => auth()->id(),
            ]);
            // Plan inicial: el apartado y el resto como un solo pago (crédito o contra escritura); se detalla en la ficha
            $credito = in_array($v->forma_pago, ['contado', 'directo'], true) ? 0 : (float) $v->monto_credito;
            $filas = [];
            if ($v->monto_apartado > 0) $filas[] = ['apartado', 'Apartado', $v->fecha_apartado, $v->monto_apartado];
            $resto = round($v->precio_venta - $v->monto_apartado - $credito, 2);
            if ($resto > 0) $filas[] = ['contra_escritura', $credito ? 'Enganche y gastos' : 'Saldo contra escritura', $v->fecha_apartado->copy()->addMonth(), $resto];
            if ($credito > 0) $filas[] = ['credito', 'Crédito ' . (VentaInmueble::FORMAS_PAGO[$v->forma_pago] ?? ''), $v->fecha_apartado->copy()->addMonths(3), $credito];
            foreach ($filas as $i => [$tipo, $concepto, $fecha, $monto]) {
                VentaPlanPago::create(['venta_id' => $v->id, 'numero' => $i + 1, 'tipo' => $tipo, 'concepto' => $concepto, 'fecha_vencimiento' => $fecha, 'monto' => $monto]);
            }

            self::alinearInmueble($v, $inm, 'apartado');
            Comprador::where('id', $v->comprador_id)->update(['estatus' => 'comprador', 'inmueble_interes_id' => $inm->id]);
            $v->registrar('creada', 'Apartado' . ($v->vence_apartado ? ' hasta el ' . $v->vence_apartado->format('d/m/Y') : '') . '.', null, 'apartado');
            if ($cobrarApartado && $v->monto_apartado > 0) {
                self::cobrar($v, ['fecha' => $v->fecha_apartado->toDateString(), 'monto' => $v->monto_apartado, 'forma' => $d['forma_cobro'] ?? 'transferencia',
                    'referencia' => 'Apartado', 'cuenta_bancaria_id' => $cuentaId], false);
            }
            return $v;
        });

        Notificador::disparar('venta.apartado', [
            'vars' => ['folio' => $v->folio, 'inmueble' => $v->inmueble->nombre ?: $v->inmueble->clave, 'comprador' => $v->comprador->nombre,
                'precio' => Notificador::dinero($v->precio_venta), 'vence' => Notificador::fecha($v->vence_apartado)],
            'url' => "/inmobiliaria/ventas/{$v->id}", 'involucrados' => [$v->asesor_id, $v->inmueble->responsable_id],
        ]);
        return $v;
    }

    public static function activas(): array
    {
        return array_keys(array_filter(VentaInmueble::ESTATUS, fn ($e) => $e['activa']));
    }

    /** Avanza la venta (contrato, escriturada, entregada) o la cancela. */
    public static function cambiar(VentaInmueble $v, string $nuevo, array $d = []): VentaInmueble
    {
        $orden = ['apartado' => 0, 'contrato' => 1, 'escriturada' => 2, 'entregada' => 3];
        if (!isset(VentaInmueble::ESTATUS[$nuevo]) || $nuevo === $v->estatus) {
            throw ValidationException::withMessages(['estatus' => 'Estatus no válido.']);
        }
        if ($v->estatus === 'cancelada') throw ValidationException::withMessages(['estatus' => 'La venta está cancelada.']);
        if ($nuevo === 'cancelada') {
            if ($orden[$v->estatus] >= 2) throw ValidationException::withMessages(['estatus' => 'Ya está escriturada: no se cancela desde aquí (sería una rescisión ante notario).']);
            if (blank($d['motivo_cancelacion'] ?? null)) throw ValidationException::withMessages(['motivo_cancelacion' => 'Escribe el motivo de la cancelación.']);
        } elseif (($orden[$nuevo] ?? 0) !== $orden[$v->estatus] + 1) {
            throw ValidationException::withMessages(['estatus' => 'Las ventas avanzan un paso a la vez: ' . implode(' → ', array_map(fn ($k) => VentaInmueble::ESTATUS[$k]['nombre'], array_keys($orden))) . '.']);
        }

        $v->loadMissing(['plan', 'cobros', 'documentos', 'inmueble']);
        $ec = EstadoCuenta::calcular($v);
        $cambios = ['estatus' => $nuevo, 'updated_by' => auth()->id()];

        if ($nuevo === 'contrato') {
            if (!$ec['plan_cuadra']) {
                throw ValidationException::withMessages(['plan' => 'El plan de pagos suma ' . Notificador::dinero($ec['total_plan']) . ' y el precio es ' . Notificador::dinero($ec['precio']) . '. Ajústalo antes de firmar.']);
            }
            $faltan = self::documentosFaltantes($v);
            if ($faltan) {
                throw ValidationException::withMessages(['documentos' => 'Falta en el expediente del comprador: ' . implode(', ', $faltan) . '. Es obligatorio identificarlo (Ley Antilavado).']);
            }
            $cambios['fecha_contrato'] = $d['fecha'] ?? now()->toDateString();
        }
        if ($nuevo === 'escriturada') {
            $porCredito = in_array($v->estatus_credito, ['aprobado'], true) ? (float) $v->monto_credito : 0;
            if ($ec['cobrado'] + $porCredito < $ec['precio'] - 1) {
                throw ValidationException::withMessages(['estatus' => 'Falta cobrar ' . Notificador::dinero($ec['precio'] - $ec['cobrado'] - $porCredito)
                    . '. Para escriturar debe estar pagada (o con el crédito aprobado por la diferencia).']);
            }
            $cambios['fecha_escritura'] = $d['fecha'] ?? now()->toDateString();
            foreach (['notaria', 'numero_escritura'] as $k) if (!blank($d[$k] ?? null)) $cambios[$k] = $d[$k];
        }
        if ($nuevo === 'entregada') $cambios['fecha_entrega'] = $d['fecha'] ?? now()->toDateString();
        if ($nuevo === 'cancelada') {
            $cambios['motivo_cancelacion'] = $d['motivo_cancelacion'];
            $cambios['penalizacion'] = min((float) ($d['penalizacion'] ?? 0), $ec['cobrado']);
        }

        $de = $v->estatus;
        DB::transaction(function () use ($v, $cambios, $nuevo, $de, $d) {
            $v->update($cambios);
            $inm = Inmueble::lockForUpdate()->find($v->inmueble_id);
            self::alinearInmueble($v, $inm, $nuevo);
            if ($nuevo === 'escriturada' && $v->comision_monto > 0
                && !InmuebleCosto::where('inmueble_id', $inm->id)->where('categoria', 'comision')->where('referencia', $v->folio)->exists()) {
                InmuebleCosto::create(['inmueble_id' => $inm->id, 'categoria' => 'comision', 'concepto' => 'Comisión de venta' . ($v->comisionista ? " ({$v->comisionista})" : ''),
                    'monto' => $v->comision_monto, 'fecha' => $v->fecha_escritura, 'referencia' => $v->folio]);
            }
            if ($nuevo === 'cancelada' && !VentaInmueble::where('comprador_id', $v->comprador_id)->where('id', '!=', $v->id)->whereIn('estatus', self::activas())->exists()) {
                Comprador::where('id', $v->comprador_id)->update(['estatus' => 'prospecto']);
            }
            $v->registrar('estatus', $d['comentario'] ?? ($nuevo === 'cancelada' ? $d['motivo_cancelacion'] : null), $de, $nuevo);
        });

        if ($nuevo === 'cancelada') {
            Notificador::disparar('venta.cancelada', [
                'vars' => ['folio' => $v->folio, 'inmueble' => $v->inmueble->nombre ?: $v->inmueble->clave, 'motivo' => $v->motivo_cancelacion],
                'url' => "/inmobiliaria/ventas/{$v->id}", 'involucrados' => [$v->asesor_id],
            ]);
        }
        return $v->fresh();
    }

    /** El inmueble toma el estatus de la venta (o vuelve a disponible si se cancela) y el remate, si lo hay, le sigue. */
    private static function alinearInmueble(VentaInmueble $v, Inmueble $inm, string $estatus): void
    {
        $objetivo = VentaInmueble::ESTATUS[$estatus]['inmueble'];
        if (!$objetivo) {
            // Al cancelar vuelve a como estaba antes del apartado (disponible, o en obra si era preventa)
            $antes = \App\Models\InmuebleHistorial::where('inmueble_id', $inm->id)->where('comentario', 'like', "Venta {$v->folio}: Apartado%")
                ->orderBy('id')->value('estatus_anterior');
            $objetivo = in_array($antes, self::APARTABLE, true) ? $antes : 'disponible';
            if ($objetivo === 'en_obra' && $inm->obra_terminada) $objetivo = 'disponible';   // la casa se terminó mientras estaba vendida
        }
        $cambios = ['estatus' => $objetivo, 'updated_by' => auth()->id()];
        if (Inmueble::ESTATUS[$objetivo]['vende']) $cambios['precio_venta'] = $v->precio_venta;
        if ($estatus === 'cancelada') $cambios['precio_venta'] = null;
        if ($inm->estatus === $objetivo && ($cambios['precio_venta'] ?? $inm->precio_venta) == $inm->precio_venta) return;
        $de = $inm->estatus;
        $inm->update($cambios);
        $inm->registrar('estatus', "Venta {$v->folio}: " . VentaInmueble::ESTATUS[$estatus]['nombre'] . '.', $de, $objetivo);
        Embudo::desdeInmueble($inm);
    }

    public static function documentosFaltantes(VentaInmueble $v): array
    {
        $tiene = $v->documentos->pluck('tipo')->unique()->all();
        return collect(VentaInmueble::DOCUMENTOS)->filter(fn ($d, $k) => $d['obligatorio'] && !in_array($k, $tiene, true))->pluck('nombre')->values()->all();
    }

    /** Reemplaza el plan de pagos (solo apartado o contrato). */
    public static function guardarPlan(VentaInmueble $v, array $filas): void
    {
        if (!in_array($v->estatus, ['apartado', 'contrato'], true)) {
            throw ValidationException::withMessages(['plan' => 'El plan solo se modifica antes de escriturar.']);
        }
        $total = round(array_sum(array_map(fn ($f) => (float) $f['monto'], $filas)), 2);
        if (abs($total - $v->precio_venta) >= 1) {
            throw ValidationException::withMessages(['plan' => 'El plan suma ' . Notificador::dinero($total) . ' y debe sumar el precio de venta, ' . Notificador::dinero($v->precio_venta) . '.']);
        }
        DB::transaction(function () use ($v, $filas, $total) {
            VentaPlanPago::where('venta_id', $v->id)->delete();
            foreach (array_values($filas) as $i => $f) {
                VentaPlanPago::create(['venta_id' => $v->id, 'numero' => $i + 1, 'tipo' => $f['tipo'], 'concepto' => $f['concepto'],
                    'fecha_vencimiento' => $f['fecha_vencimiento'], 'monto' => $f['monto']]);
            }
            $v->registrar('plan', count($filas) . ' pagos por ' . Notificador::dinero($total) . '.');
        });
    }

    public static function cobrar(VentaInmueble $v, array $d, bool $notificar = true): VentaCobro
    {
        if ($v->estatus === 'cancelada') throw ValidationException::withMessages(['monto' => 'La venta está cancelada.']);
        $v->loadMissing(['plan', 'cobros', 'inmueble']);
        $ec = EstadoCuenta::calcular($v);
        if ($d['monto'] > $ec['saldo'] + 0.5) {
            throw ValidationException::withMessages(['monto' => 'El cobro excede el saldo de la venta (' . Notificador::dinero($ec['saldo']) . ').']);
        }
        if ($d['forma'] === 'efectivo') {
            $limite = VentaInmueble::UMA_EFECTIVO * VentaInmueble::uma();
            $efectivo = $v->cobros->whereNull('anulado_at')->where('forma', 'efectivo')->sum('monto');
            if ($efectivo + $d['monto'] >= $limite) {
                throw ValidationException::withMessages(['forma' => 'La Ley Antilavado prohíbe recibir en efectivo ' . VentaInmueble::UMA_EFECTIVO . ' UMA o más por un inmueble ('
                    . Notificador::dinero($limite) . '); ya van ' . Notificador::dinero($efectivo) . ' en efectivo. Pide transferencia o cheque.']);
            }
        }

        return DB::transaction(function () use ($v, $d, $notificar) {
            $c = VentaCobro::create($d + ['venta_id' => $v->id, 'created_by' => auth()->id()]);
            if (!empty($d['cuenta_bancaria_id'])) {
                $c->update(['deposito_id' => self::deposito($v, $c)]);
            }
            $v->registrar('cobro', Notificador::dinero($c->monto) . ' · ' . (VentaInmueble::FORMAS_COBRO[$c->forma] ?? $c->forma) . ($c->referencia ? " · {$c->referencia}" : ''));
            $v->unsetRelation('cobros');
            if ($notificar) {
                DB::afterCommit(fn () => Notificador::disparar('venta.cobro', [
                    'vars' => ['folio' => $v->folio, 'monto' => Notificador::dinero($c->monto), 'comprador' => $v->comprador->nombre,
                        'inmueble' => $v->inmueble->nombre ?: $v->inmueble->clave, 'saldo' => Notificador::dinero(EstadoCuenta::calcular($v->fresh(['plan', 'cobros']))['saldo'])],
                    'url' => "/inmobiliaria/ventas/{$v->id}", 'involucrados' => [$v->asesor_id],
                ]));
            }
            return $c;
        });
    }

    /** Depósito pendiente en Tesorería: allá se aplica (con su código SAT) y entonces mueve el saldo del banco. */
    private static function deposito(VentaInmueble $v, VentaCobro $c): ?int
    {
        if (!class_exists(\App\Models\Deposito::class)) return null;
        $tipo = DB::table('tipos_ingreso')->where('nombre', 'Venta de inmuebles')->value('id') ?? DB::table('tipos_ingreso')->where('activo', true)->orderBy('id')->value('id');
        return DB::table('depositos')->insertGetId([
            'folio' => \App\Models\Deposito::generarFolio(), 'fecha' => $c->fecha, 'monto' => $c->monto,
            'concepto' => mb_substr("Cobro venta {$v->folio} · " . ($v->inmueble->nombre ?: $v->inmueble->clave), 0, 250),
            'cuenta_bancaria_id' => $c->cuenta_bancaria_id, 'proyecto_id' => $v->inmueble->proyecto_id, 'tipo_ingreso_id' => $tipo,
            'estatus' => 'pendiente', 'referencia' => $c->referencia,
            'observaciones' => 'Generado desde Ventas inmobiliarias. Comprador: ' . $v->comprador->nombre,
            'created_by' => auth()->id() ?? $v->created_by, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public static function anularCobro(VentaCobro $c, string $motivo): void
    {
        if ($c->anulado_at) throw ValidationException::withMessages(['cobro' => 'El cobro ya estaba anulado.']);
        $dep = $c->deposito_id ? DB::table('depositos')->where('id', $c->deposito_id)->first() : null;
        if ($dep && !$dep->deleted_at && $dep->estatus !== 'pendiente') {
            throw ValidationException::withMessages(['cobro' => "El depósito {$dep->folio} ya está {$dep->estatus} en Tesorería: cancélalo allá primero."]);
        }
        DB::transaction(function () use ($c, $motivo, $dep) {
            if ($dep && !$dep->deleted_at) DB::table('depositos')->where('id', $dep->id)->update(['deleted_at' => now(), 'updated_at' => now()]);
            $c->update(['anulado_at' => now(), 'anulado_por' => auth()->id(), 'motivo_anulacion' => $motivo]);
            $c->venta->registrar('cobro', 'Cobro anulado de ' . Notificador::dinero($c->monto) . ": $motivo");
        });
    }

    /** Programa el pago de la comisión en Tesorería (Programación de pagos). */
    public static function programarComision(VentaInmueble $v, ?int $proveedorId, string $fecha): int
    {
        if ($v->comision_monto <= 0) throw ValidationException::withMessages(['comision' => 'La venta no tiene comisión.']);
        if ($v->estatus === 'cancelada') throw ValidationException::withMessages(['comision' => 'La venta está cancelada.']);
        if ($v->comision_programacion_id && DB::table('programacion_pagos')->where('id', $v->comision_programacion_id)->whereNull('deleted_at')->where('estatus', '!=', 'Cancelado')->exists()) {
            throw ValidationException::withMessages(['comision' => 'La comisión ya está programada.']);
        }
        return DB::transaction(function () use ($v, $proveedorId, $fecha) {
            $folio = 'PP-' . str_pad((DB::table('programacion_pagos')->max('id') ?? 0) + 1, 6, '0', STR_PAD_LEFT);
            $id = DB::table('programacion_pagos')->insertGetId([
                'folio' => $folio, 'estatus' => 'Programado', 'fecha' => now()->toDateString(), 'fecha_estimada_pago' => $fecha,
                'proveedor_id' => $proveedorId, 'monto' => $v->comision_monto, 'saldo' => $v->comision_monto,
                'descripcion' => mb_substr("Comisión venta {$v->folio} · " . ($v->inmueble->nombre ?: $v->inmueble->clave) . ($v->comisionista ? " · {$v->comisionista}" : ''), 0, 250),
                'proyecto_id' => $v->inmueble->proyecto_id, 'observaciones' => 'Generado desde Ventas inmobiliarias.',
                'created_by' => auth()->id(), 'created_at' => now(), 'updated_at' => now(),
            ]);
            $v->update(['comision_programacion_id' => $id, 'comision_proveedor_id' => $proveedorId]);
            $v->registrar('comision', "Pago de comisión programado ($folio) para el " . \Carbon\Carbon::parse($fecha)->format('d/m/Y') . '.');
            return $id;
        });
    }

    /** Cancela los apartados vencidos y libera el inmueble (comando diario inmuebles:apartados). */
    public static function liberarVencidos(): int
    {
        $n = 0;
        VentaInmueble::where('estatus', 'apartado')->whereNotNull('vence_apartado')->where('vence_apartado', '<', now()->toDateString())->get()
            ->each(function ($v) use (&$n) {
                self::cambiar($v, 'cancelada', ['motivo_cancelacion' => 'Apartado vencido el ' . $v->vence_apartado->format('d/m/Y') . ' sin firmar contrato. Inmueble liberado.']);
                $n++;
            });
        return $n;
    }
}
