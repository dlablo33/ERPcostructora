<?php

namespace App\Services\Rentas;

use App\Models\Arrendamiento;
use App\Models\ArrendamientoAjuste;
use App\Models\ArrendamientoCargo;
use App\Models\ArrendamientoGasto;
use App\Models\ArrendamientoIncidencia;
use App\Models\Inmueble;
use App\Services\Inmuebles\Costeo;
use App\Services\Notificaciones\Notificador;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Operación del contrato vigente y su cierre:
 *  - Ajuste anual por INPC (variación entre el INPC del mes anterior al aniversario y el del mismo mes un año antes),
 *    convenio de renta y renovación (mueve el fin y puede fijar otra renta). Las rentas pendientes se recalculan; las ya
 *    cobradas o facturadas no se tocan: si la renta sube, la diferencia queda como cargo aparte.
 *  - Incidencias de mantenimiento: las paga el arrendador (gasto) o el inquilino (cargo).
 *  - Gastos del inmueble y rentabilidad del contrato.
 *  - Desocupación: recepción con inventario, cargos por daños, aplicación del depósito a lo que se debe y devolución
 *    del remanente (programada en Tesorería).
 */
class Operacion
{
    private const LOCK = 740013;

    // ------------------------------------------------------------------ INPC

    public static function inpc(?string $periodo): ?float
    {
        if (!$periodo) return null;
        $v = DB::table('inpc')->where('periodo', $periodo)->value('valor');
        return $v === null ? null : (float) $v;
    }

    public static function guardarInpc(string $periodo, float $valor): void
    {
        if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $periodo)) throw ValidationException::withMessages(['inpc' => "Periodo de INPC inválido: $periodo (usa AAAA-MM)."]);
        if ($valor <= 0) throw ValidationException::withMessages(['inpc' => 'El INPC debe ser mayor a cero.']);
        DB::table('inpc')->updateOrInsert(['periodo' => $periodo], ['valor' => round($valor, 4), 'created_by' => auth()->id(), 'updated_at' => now(), 'created_at' => now()]);
    }

    /**
     * Siguiente aniversario sin ajuste (para INPC): fecha en que aplica, periodos de INPC a comparar y la renta antes del ajuste.
     * Null si el contrato no se ajusta por INPC o ya no quedan aniversarios dentro del plazo.
     */
    public static function sugerenciaInpc(Arrendamiento $a): ?array
    {
        if ($a->estatus !== 'vigente' || $a->incremento_tipo !== 'inpc' || !$a->fecha_inicio || !$a->fecha_fin) return null;
        $fechas = ArrendamientoAjuste::where('arrendamiento_id', $a->id)->pluck('fecha_aplica');
        for ($n = 1; $n <= 50; $n++) {
            $aniv = Carbon::parse($a->fecha_inicio)->addMonthsNoOverflow(12 * $n);
            if ($aniv->gt($a->fecha_fin)) return null;
            if ($fechas->contains(fn ($f) => abs($f->diffInDays($aniv, false)) <= 31)) continue;
            $fin = $aniv->copy()->subMonthNoOverflow()->format('Y-m');
            $ini = $aniv->copy()->subMonthsNoOverflow(13)->format('Y-m');
            $base = self::rentaEn($a, $aniv);
            return ['fecha_aplica' => $aniv->toDateString(), 'inpc_inicial_periodo' => $ini, 'inpc_inicial' => self::inpc($ini),
                'inpc_final_periodo' => $fin, 'inpc_final' => self::inpc($fin), 'renta' => $base['renta'], 'muebles' => $base['muebles'],
                'mantenimiento' => $base['mantenimiento'], 'dias' => (int) today()->diffInDays($aniv, false)];
        }
        return null;
    }

    /** Renta del calendario en una fecha (la del periodo que la contiene o, si está fuera, la última). */
    public static function rentaEn(Arrendamiento $a, Carbon $fecha): array
    {
        $cal = Contrato::calcular($a)['calendario'];
        $f = collect($cal)->last(fn ($x) => $x['desde'] <= $fecha->toDateString()) ?? ($cal[0] ?? null);
        return $f ? ['renta' => $f['renta'], 'muebles' => $f['muebles'], 'mantenimiento' => $f['mantenimiento'], 'desde' => $f['desde']]
            : ['renta' => (float) $a->renta_mensual, 'muebles' => 0.0, 'mantenimiento' => (float) $a->cuota_mantenimiento, 'desde' => null];
    }

    // ------------------------------------------------------------------ ajustes y renovación

    /** Ajuste por INPC o convenio de renta a partir del inicio del periodo que contiene fecha_aplica. */
    public static function ajustar(Arrendamiento $a, array $d): ArrendamientoAjuste
    {
        if ($a->estatus !== 'vigente') throw ValidationException::withMessages(['estatus' => 'La renta se ajusta con el contrato vigente.']);
        $tipo = $d['tipo'] ?? '';
        if (!in_array($tipo, ['inpc', 'convenio'], true)) throw ValidationException::withMessages(['tipo' => 'Elige ajuste por INPC o convenio.']);
        $fecha = Carbon::parse($d['fecha_aplica'] ?? today());
        if ($fecha->lte($a->fecha_inicio) || $fecha->gt($a->fecha_fin)) {
            throw ValidationException::withMessages(['fecha_aplica' => 'El ajuste aplica dentro del plazo del contrato, después de la primera renta.']);
        }
        // Se alinea al inicio del periodo de renta que contiene la fecha
        $periodo = collect(Contrato::calcular($a)['calendario'])->last(fn ($x) => $x['desde'] <= $fecha->toDateString());
        $fecha = Carbon::parse($periodo['desde']);
        if ($fecha->eq($a->fecha_inicio)) throw ValidationException::withMessages(['fecha_aplica' => 'El ajuste aplica a partir de la segunda renta.']);
        if (ArrendamientoAjuste::where('arrendamiento_id', $a->id)->whereDate('fecha_aplica', $fecha)->exists()) {
            throw ValidationException::withMessages(['fecha_aplica' => 'Ya hay un ajuste desde el ' . $fecha->format('d/m/Y') . '.']);
        }
        if (ArrendamientoAjuste::where('arrendamiento_id', $a->id)->whereDate('fecha_aplica', '>', $fecha)->exists()) {
            throw ValidationException::withMessages(['fecha_aplica' => 'Hay un ajuste posterior: elimínalo antes de registrar uno anterior.']);
        }
        $base = self::rentaEn($a, $fecha);
        $extra = [];
        if ($tipo === 'inpc') {
            $ini = (float) ($d['inpc_inicial'] ?? 0);
            $fin = (float) ($d['inpc_final'] ?? 0);
            if ($ini <= 0 || $fin <= 0 || blank($d['inpc_inicial_periodo'] ?? null) || blank($d['inpc_final_periodo'] ?? null)) {
                throw ValidationException::withMessages(['inpc' => 'Captura los dos valores del INPC (INEGI) con su mes.']);
            }
            self::guardarInpc($d['inpc_inicial_periodo'], $ini);
            self::guardarInpc($d['inpc_final_periodo'], $fin);
            $pct = round(($fin / $ini - 1) * 100, 4);
            $factor = 1 + $pct / 100;
            $renta = round($base['renta'] * $factor, 2);
            $muebles = round($base['muebles'] * $factor, 2);
            $extra = ['inpc_inicial_periodo' => $d['inpc_inicial_periodo'], 'inpc_inicial' => $ini, 'inpc_final_periodo' => $d['inpc_final_periodo'], 'inpc_final' => $fin];
        } else {
            $renta = round((float) ($d['renta_nueva'] ?? 0), 2);
            if ($renta <= 0) throw ValidationException::withMessages(['renta_nueva' => 'Captura la nueva renta mensual.']);
            $pct = $base['renta'] > 0 ? round(($renta / $base['renta'] - 1) * 100, 4) : null;
            $muebles = array_key_exists('muebles_nueva', $d) && $d['muebles_nueva'] !== null ? round((float) $d['muebles_nueva'], 2)
                : ($base['renta'] > 0 ? round($base['muebles'] * $renta / $base['renta'], 2) : 0);
        }
        $mant = array_key_exists('mantenimiento_nuevo', $d) && $d['mantenimiento_nuevo'] !== null ? round((float) $d['mantenimiento_nuevo'], 2) : $base['mantenimiento'];
        if ($muebles > $renta) throw ValidationException::withMessages(['muebles_nueva' => 'La parte de muebles no puede ser mayor que la renta.']);

        return DB::transaction(function () use ($a, $tipo, $fecha, $base, $renta, $muebles, $mant, $pct, $extra, $d) {
            DB::select('select pg_advisory_xact_lock(?)', [self::LOCK]);
            $j = ArrendamientoAjuste::create([
                'arrendamiento_id' => $a->id, 'tipo' => $tipo, 'fecha_aplica' => $fecha->toDateString(),
                'renta_anterior' => $base['renta'], 'renta_nueva' => $renta, 'muebles_anterior' => $base['muebles'], 'muebles_nueva' => $muebles,
                'mantenimiento_anterior' => $base['mantenimiento'], 'mantenimiento_nuevo' => $mant, 'porcentaje' => $pct,
                'motivo' => $d['motivo'] ?? null, 'created_by' => auth()->id(),
            ] + $extra);
            $r = Cobranza::recalcular($a->fresh(), $fecha);
            $j->update(['cargos_actualizados' => $r['actualizados']]);
            $a->registrar('ajuste', ArrendamientoAjuste::TIPOS[$tipo] . ' desde el ' . $fecha->format('d/m/Y') . ': renta ' . Notificador::dinero($base['renta'])
                . ' → ' . Notificador::dinero($renta) . ($pct !== null ? ' (' . round($pct, 2) . ' %)' : '') . ". {$r['actualizados']} renta(s) pendientes recalculadas"
                . ($r['diferencias'] ? ", {$r['diferencias']} cargo(s) por diferencia" : '') . '.');
            return $j;
        });
    }

    /** Renovación: el contrato sigue vigente con un nuevo fin; desde el día siguiente al fin anterior puede cambiar la renta. */
    public static function renovar(Arrendamiento $a, array $d): ArrendamientoAjuste
    {
        if ($a->estatus !== 'vigente') throw ValidationException::withMessages(['estatus' => 'Se renueva un contrato vigente.']);
        $meses = (int) ($d['meses'] ?? 0);
        if ($meses < 1 || $meses > 120) throw ValidationException::withMessages(['meses' => 'La renovación es de 1 a 120 meses.']);
        $finAnterior = Carbon::parse($a->fecha_fin);
        $desde = $finAnterior->copy()->addDay();
        // El nuevo fin sigue el ciclo de los periodos (inicio + plazo total − 1 día)
        $plazo = (int) $a->plazo_meses + $meses;
        $finNuevo = Carbon::parse($a->fecha_inicio)->addMonthsNoOverflow($plazo)->subDay();
        if ($finNuevo->lte($finAnterior)) throw ValidationException::withMessages(['meses' => 'El nuevo fin debe ser posterior al actual.']);
        $base = self::rentaEn($a, $finAnterior);
        $renta = isset($d['renta_nueva']) && $d['renta_nueva'] !== null && $d['renta_nueva'] !== '' ? round((float) $d['renta_nueva'], 2) : $base['renta'];
        if ($renta <= 0) throw ValidationException::withMessages(['renta_nueva' => 'La renta debe ser mayor a cero.']);
        $muebles = $base['renta'] > 0 ? round($base['muebles'] * $renta / $base['renta'], 2) : 0;
        $mant = isset($d['mantenimiento_nuevo']) && $d['mantenimiento_nuevo'] !== null && $d['mantenimiento_nuevo'] !== '' ? round((float) $d['mantenimiento_nuevo'], 2) : $base['mantenimiento'];

        return DB::transaction(function () use ($a, $d, $meses, $plazo, $finAnterior, $finNuevo, $desde, $base, $renta, $muebles, $mant) {
            DB::select('select pg_advisory_xact_lock(?)', [self::LOCK]);
            $j = ArrendamientoAjuste::create([
                'arrendamiento_id' => $a->id, 'tipo' => 'renovacion', 'fecha_aplica' => $desde->toDateString(),
                'renta_anterior' => $base['renta'], 'renta_nueva' => $renta, 'muebles_anterior' => $base['muebles'], 'muebles_nueva' => $muebles,
                'mantenimiento_anterior' => $base['mantenimiento'], 'mantenimiento_nuevo' => $mant,
                'porcentaje' => $base['renta'] > 0 ? round(($renta / $base['renta'] - 1) * 100, 4) : null,
                'fecha_fin_anterior' => $finAnterior->toDateString(), 'fecha_fin_nueva' => $finNuevo->toDateString(),
                'motivo' => $d['motivo'] ?? null, 'created_by' => auth()->id(),
            ]);
            $a->update(['fecha_fin' => $finNuevo->toDateString(), 'plazo_meses' => $plazo, 'updated_by' => auth()->id()]);
            $n = Cobranza::generar($a->fresh());
            $j->update(['cargos_actualizados' => $n]);
            $a->registrar('renovacion', "Renovado $meses mes(es): fin " . $finAnterior->format('d/m/Y') . ' → ' . $finNuevo->format('d/m/Y')
                . '; renta ' . Notificador::dinero($renta) . ' desde el ' . $desde->format('d/m/Y') . ". $n cargo(s) nuevos.");
            return $j;
        });
    }

    /** Elimina el último ajuste: las rentas pendientes vuelven a calcularse; una renovación regresa el fin si sus rentas no tienen cobros ni factura. */
    public static function eliminarAjuste(ArrendamientoAjuste $j): void
    {
        $a = Arrendamiento::findOrFail($j->arrendamiento_id);
        if ($a->estatus !== 'vigente') throw ValidationException::withMessages(['ajuste' => 'El contrato ya no está vigente.']);
        $ultimo = ArrendamientoAjuste::where('arrendamiento_id', $a->id)->orderByDesc('fecha_aplica')->orderByDesc('id')->first();
        if ($ultimo->id !== $j->id) throw ValidationException::withMessages(['ajuste' => 'Solo se elimina el ajuste más reciente.']);
        DB::transaction(function () use ($a, $j) {
            if ($j->tipo === 'renovacion') {
                $extra = ArrendamientoCargo::where('arrendamiento_id', $a->id)->where('tipo', 'renta')->whereDate('periodo_desde', '>', $j->fecha_fin_anterior)->get();
                foreach ($extra as $c) {
                    if (Cobranza::pagado($c->id) > 0 || Cobranza::facturaViva($c)) {
                        throw ValidationException::withMessages(['ajuste' => "La renta «{$c->concepto}» de la renovación ya tiene cobros o factura: no se puede deshacer."]);
                    }
                }
                ArrendamientoCargo::whereIn('id', $extra->pluck('id'))->delete();
                $inicio = Carbon::parse($a->fecha_inicio);
                $a->update(['fecha_fin' => $j->fecha_fin_anterior->toDateString(),
                    'plazo_meses' => (int) round($inicio->diffInMonths($j->fecha_fin_anterior->copy()->addDay())), 'updated_by' => auth()->id()]);
            }
            $j->delete();
            $r = $j->tipo === 'renovacion' ? ['actualizados' => 0] : Cobranza::recalcular($a->fresh(), $j->fecha_aplica);
            $a->registrar('ajuste', ArrendamientoAjuste::TIPOS[$j->tipo] . ' del ' . $j->fecha_aplica->format('d/m/Y') . " eliminado. {$r['actualizados']} renta(s) recalculadas.");
        });
    }

    // ------------------------------------------------------------------ incidencias

    public static function guardarIncidencia(Arrendamiento $a, ?ArrendamientoIncidencia $i, array $d): ArrendamientoIncidencia
    {
        if (!in_array($a->estatus, ['vigente', 'terminado'], true)) throw ValidationException::withMessages(['estatus' => 'Las incidencias se registran con el contrato firmado.']);
        $nueva = !$i;
        if ($i && ($d['estatus'] ?? $i->estatus) !== $i->estatus) {
            $d['fecha_cierre'] = ArrendamientoIncidencia::ESTATUS[$d['estatus']]['abierta'] ? null : ($d['fecha_cierre'] ?? today()->toDateString());
        }
        if (!$i) {
            $i = ArrendamientoIncidencia::create($d + ['arrendamiento_id' => $a->id, 'estatus' => 'abierta', 'fecha_reporte' => $d['fecha_reporte'] ?? today()->toDateString(),
                'responsable_id' => $d['responsable_id'] ?? $a->responsable_id, 'created_by' => auth()->id()]);
            $a->registrar('incidencia', (ArrendamientoIncidencia::CATEGORIAS[$i->categoria] ?? $i->categoria) . ': ' . mb_strimwidth($i->descripcion, 0, 160, '…'));
        } else {
            $antes = $i->estatus;
            $i->update($d);
            if ($antes !== $i->estatus) $a->registrar('incidencia', 'Incidencia #' . $i->id . ': ' . ArrendamientoIncidencia::ESTATUS[$antes]['nombre'] . ' → ' . ArrendamientoIncidencia::ESTATUS[$i->estatus]['nombre']
                . ($i->solucion ? ". {$i->solucion}" : '') . '.');
        }
        if ($nueva) {
            $a->loadMissing(['inmueble', 'inquilino']);
            DB::afterCommit(fn () => Notificador::disparar('renta.incidencia', [
                'vars' => ['folio' => $a->folio, 'inmueble' => $a->inmueble->nombre ?: $a->inmueble->clave, 'inquilino' => $a->inquilino->nombre,
                    'categoria' => ArrendamientoIncidencia::CATEGORIAS[$i->categoria] ?? $i->categoria,
                    'prioridad' => ArrendamientoIncidencia::PRIORIDADES[$i->prioridad]['nombre'] ?? $i->prioridad, 'descripcion' => mb_strimwidth($i->descripcion, 0, 200, '…')],
                'url' => "/inmobiliaria/rentas/{$a->id}?tab=mantenimiento", 'involucrados' => [$i->responsable_id, $a->responsable_id],
            ]));
        }
        return $i;
    }

    /** La incidencia la paga el inquilino: se le carga el costo. */
    public static function cargarIncidencia(ArrendamientoIncidencia $i, bool $gravado = true): void
    {
        if ($i->paga !== 'inquilino') throw ValidationException::withMessages(['incidencia' => 'Esta incidencia la paga el arrendador: regístrala como gasto.']);
        if (!($i->costo > 0)) throw ValidationException::withMessages(['incidencia' => 'Captura el costo de la incidencia.']);
        if ($i->cargo_id && ArrendamientoCargo::whereKey($i->cargo_id)->whereNull('cancelado_at')->exists()) throw ValidationException::withMessages(['incidencia' => 'Ya se cargó al inquilino.']);
        DB::transaction(function () use ($i, $gravado) {
            $c = Cobranza::cargoExtra($i->arrendamiento, ['tipo' => 'servicio', 'concepto' => mb_substr('Reparación: ' . (ArrendamientoIncidencia::CATEGORIAS[$i->categoria] ?? '') . ' · ' . $i->descripcion, 0, 250),
                'importe' => $i->costo, 'gravado' => $gravado, 'fecha_vencimiento' => today()->addDays(5)->toDateString()]);
            $i->update(['cargo_id' => $c->id]);
        });
    }

    /** La incidencia la paga el arrendador: queda como gasto del inmueble (y se puede programar su pago). */
    public static function gastoIncidencia(ArrendamientoIncidencia $i, array $d = []): ArrendamientoGasto
    {
        if ($i->paga !== 'arrendador') throw ValidationException::withMessages(['incidencia' => 'Esta incidencia la paga el inquilino: cárgasela.']);
        if (!($i->costo > 0)) throw ValidationException::withMessages(['incidencia' => 'Captura el costo de la incidencia.']);
        if ($i->gasto_id && ArrendamientoGasto::whereKey($i->gasto_id)->exists()) throw ValidationException::withMessages(['incidencia' => 'La incidencia ya tiene su gasto.']);
        return DB::transaction(function () use ($i, $d) {
            $a = $i->arrendamiento;
            $g = self::registrarGasto(Inmueble::findOrFail($a->inmueble_id), $a, $d + ['categoria' => 'reparacion', 'fecha' => $i->fecha_cierre?->toDateString() ?? today()->toDateString(),
                'concepto' => mb_substr((ArrendamientoIncidencia::CATEGORIAS[$i->categoria] ?? 'Reparación') . ': ' . $i->descripcion, 0, 250),
                'monto' => $i->costo, 'proveedor_id' => $d['proveedor_id'] ?? $i->proveedor_id, 'incidencia_id' => $i->id]);
            $i->update(['gasto_id' => $g->id]);
            return $g;
        });
    }

    // ------------------------------------------------------------------ gastos

    public static function registrarGasto(Inmueble $inm, ?Arrendamiento $a, array $d): ArrendamientoGasto
    {
        if (!isset(ArrendamientoGasto::CATEGORIAS[$d['categoria'] ?? ''])) throw ValidationException::withMessages(['categoria' => 'Elige la categoría del gasto.']);
        if (!((float) ($d['monto'] ?? 0) > 0)) throw ValidationException::withMessages(['monto' => 'El monto debe ser mayor a cero.']);
        return DB::transaction(function () use ($inm, $a, $d) {
            $g = ArrendamientoGasto::create(['inmueble_id' => $inm->id, 'arrendamiento_id' => $a?->id, 'fecha' => $d['fecha'] ?? today()->toDateString(),
                'categoria' => $d['categoria'], 'concepto' => $d['concepto'], 'monto' => round((float) $d['monto'], 2), 'proveedor_id' => $d['proveedor_id'] ?? null,
                'incidencia_id' => $d['incidencia_id'] ?? null, 'created_by' => auth()->id()]);
            if (!empty($d['programar'])) {
                $g->update(['programacion_pago_id' => self::programar($g->monto, $d['proveedor_id'] ?? null, $d['fecha_pago'] ?? $g->fecha->toDateString(),
                    "Gasto renta {$inm->clave} · {$g->concepto}", $inm->proyecto_id, 'Generado desde Rentas (gasto del inmueble' . ($a ? " · contrato {$a->folio}" : '') . ').')]);
            }
            $a?->registrar('gasto', (ArrendamientoGasto::CATEGORIAS[$g->categoria]) . ": {$g->concepto} por " . Notificador::dinero($g->monto)
                . ($g->programacion_pago_id ? ' (pago programado en Tesorería)' : '') . '.');
            return $g;
        });
    }

    public static function eliminarGasto(ArrendamientoGasto $g): void
    {
        $pp = $g->programacion_pago_id ? DB::table('programacion_pagos')->where('id', $g->programacion_pago_id)->whereNull('deleted_at')->first() : null;
        if ($pp && !in_array($pp->estatus, ['Programado', 'Pendiente'], true)) {
            throw ValidationException::withMessages(['gasto' => "El pago {$pp->folio} ya está {$pp->estatus} en Tesorería: no se puede eliminar el gasto."]);
        }
        DB::transaction(function () use ($g, $pp) {
            if ($pp) DB::table('programacion_pagos')->where('id', $pp->id)->update(['deleted_at' => now(), 'updated_at' => now()]);
            ArrendamientoIncidencia::where('gasto_id', $g->id)->update(['gasto_id' => null]);
            $g->delete();
            if ($g->arrendamiento_id) Arrendamiento::find($g->arrendamiento_id)?->registrar('gasto', "Gasto eliminado: {$g->concepto} (" . Notificador::dinero($g->monto) . ').');
        });
    }

    /**
     * Rentabilidad del contrato: ingresos cobrados sin IVA (rentas, moratorios y cargos; no el depósito), gastos del
     * arrendador ligados al contrato, neto y rendimiento anualizado sobre el costo acumulado del inmueble.
     */
    public static function rentabilidad(Arrendamiento $a): array
    {
        $ingresos = (float) DB::table('arrendamiento_aplicaciones as ap')->join('arrendamiento_cobros as k', 'k.id', '=', 'ap.cobro_id')
            ->join('arrendamiento_cargos as c', 'c.id', '=', 'ap.cargo_id')->where('c.arrendamiento_id', $a->id)->whereNull('k.anulado_at')
            ->where('c.tipo', '!=', 'deposito')->where('c.total', '>', 0)->sum(DB::raw('ap.monto * (c.exento + c.gravado) / c.total'));
        $gastos = ArrendamientoGasto::where('arrendamiento_id', $a->id)->get();
        $porCategoria = $gastos->groupBy('categoria')->map(fn ($g, $k) => ['categoria' => ArrendamientoGasto::CATEGORIAS[$k] ?? $k, 'monto' => round($g->sum('monto'), 2)])->values();
        $totalGastos = round($gastos->sum('monto'), 2);
        $neto = round($ingresos - $totalGastos, 2);
        $hasta = Carbon::parse(min(today()->toDateString(), ($a->fecha_terminacion ?? $a->fecha_fin)->toDateString()));
        $meses = $a->fecha_inicio && $hasta->gt($a->fecha_inicio) ? max(1, round($a->fecha_inicio->diffInDays($hasta) / 30.4375, 1)) : 0;
        $costo = (float) (Costeo::uno($a->inmueble ?? Inmueble::find($a->inmueble_id))['total'] ?? 0);
        return ['ingresos' => round($ingresos, 2), 'gastos' => $totalGastos, 'neto' => $neto, 'por_categoria' => $porCategoria, 'meses' => $meses, 'costo_inmueble' => round($costo, 2),
            'rendimiento_anual' => $costo > 0 && $meses > 0 ? round($neto / $meses * 12 / $costo * 100, 2) : null];
    }

    // ------------------------------------------------------------------ desocupación

    /** Depósito recibido, aplicado, devuelto y lo que procede: aplicarlo a lo que se debe y devolver el resto. */
    public static function liquidacion(Arrendamiento $a): array
    {
        $cargos = collect(Cobranza::cargos($a))->where('cancelado', false);
        $recibido = round($cargos->where('tipo', 'deposito')->sum('pagado'), 2);
        $aplicado = round((float) $a->deposito_aplicado, 2);
        $devuelto = round((float) $a->deposito_devuelto, 2);
        $disponible = round(max(0, $recibido - $aplicado - $devuelto), 2);
        $saldo = round($cargos->where('tipo', '!=', 'deposito')->sum('saldo'), 2);
        $aplicable = round(min($disponible, $saldo), 2);
        $a->loadMissing('inventario');
        $danos = $a->inventario->filter(fn ($r) => in_array($r->estado_devolucion, ['malo', 'falta'], true) && $r->estado_entrega !== 'falta')
            ->map(fn ($r) => ['area' => $r->area, 'elemento' => $r->elemento, 'cantidad' => $r->cantidad, 'estado' => $r->estado_devolucion, 'notas' => $r->notas])->values();
        $pp = $a->devolucion_programacion_id ? DB::table('programacion_pagos')->where('id', $a->devolucion_programacion_id)->whereNull('deleted_at')->first(['id', 'folio', 'estatus']) : null;
        return [
            'recibido' => $recibido, 'aplicado' => $aplicado, 'devuelto' => $devuelto, 'disponible' => $disponible, 'saldo_pendiente' => $saldo,
            'aplicable' => $aplicable, 'a_devolver' => round(max(0, $disponible - $saldo), 2), 'falta_cobrar' => round(max(0, $saldo - $disponible), 2),
            'danos_sugeridos' => $danos, 'devolucion' => $pp ? ['folio' => $pp->folio, 'estatus' => $pp->estatus] : null,
            'recibido_inmueble' => (bool) $a->fecha_desocupacion,
            'cerrada' => (bool) $a->fecha_desocupacion && $disponible <= 0.009 && $saldo <= 0.009,
        ];
    }

    public static function recibir(Arrendamiento $a, array $d): void
    {
        if ($a->estatus !== 'terminado') throw ValidationException::withMessages(['estatus' => 'Primero termina el contrato; después se recibe el inmueble.']);
        $fecha = Carbon::parse($d['fecha'] ?? today());
        if ($a->fecha_firma && $fecha->lt($a->fecha_firma)) throw ValidationException::withMessages(['fecha' => 'La desocupación no puede ser antes de la firma.']);
        $a->update(['fecha_desocupacion' => $fecha->toDateString(), 'desocupacion_notas' => $d['notas'] ?? $a->desocupacion_notas, 'updated_by' => auth()->id()]);
        $danos = self::liquidacion($a->fresh())['danos_sugeridos']->count();
        $a->registrar('desocupacion', 'Inmueble recibido el ' . $fecha->format('d/m/Y') . ($danos ? "; $danos elemento(s) del inventario dañados o faltantes" : '; inventario sin daños') . '.');
    }

    /** Aplica el depósito disponible a lo que se debe (rentas, moratorios, daños). */
    public static function aplicarDeposito(Arrendamiento $a, ?float $monto = null, ?string $fecha = null): \App\Models\ArrendamientoCobro
    {
        if ($a->estatus !== 'terminado') throw ValidationException::withMessages(['estatus' => 'El depósito se aplica al terminar el contrato.']);
        $l = self::liquidacion($a);
        if ($l['disponible'] <= 0) throw ValidationException::withMessages(['deposito' => 'No hay depósito disponible para aplicar.']);
        if ($l['saldo_pendiente'] <= 0) throw ValidationException::withMessages(['deposito' => 'El inquilino no debe nada: devuelve el depósito.']);
        $monto = round($monto ?: $l['aplicable'], 2);
        if ($monto - $l['aplicable'] > 0.009) throw ValidationException::withMessages(['deposito' => 'Se puede aplicar hasta ' . Notificador::dinero($l['aplicable']) . '.']);
        return Cobranza::cobrar($a, ['fecha' => $fecha ?? today()->toDateString(), 'monto' => $monto, 'forma' => 'aplicacion_deposito',
            'referencia' => 'Depósito en garantía', 'notas' => 'Aplicación del depósito al desocupar.'], true);
    }

    /** Devuelve el depósito que sobra (programa el pago en Tesorería salvo que se indique lo contrario). */
    public static function devolverDeposito(Arrendamiento $a, array $d): void
    {
        if ($a->estatus !== 'terminado') throw ValidationException::withMessages(['estatus' => 'El depósito se devuelve al terminar el contrato.']);
        if (!$a->fecha_desocupacion) throw ValidationException::withMessages(['deposito' => 'Registra primero la recepción del inmueble (con su inventario).']);
        $l = self::liquidacion($a);
        if ($l['saldo_pendiente'] > 0.009) throw ValidationException::withMessages(['deposito' => 'El inquilino debe ' . Notificador::dinero($l['saldo_pendiente']) . ': aplica primero el depósito o cobra.']);
        if ($l['devolucion'] && in_array($l['devolucion']['estatus'], ['Programado', 'Pendiente', 'Parcial'], true)) {
            throw ValidationException::withMessages(['deposito' => "La devolución ya está programada ({$l['devolucion']['folio']})."]);
        }
        $monto = round((float) ($d['monto'] ?? $l['a_devolver']), 2);
        if ($monto <= 0 || $monto - $l['a_devolver'] > 0.009) throw ValidationException::withMessages(['monto' => 'Se pueden devolver hasta ' . Notificador::dinero($l['a_devolver']) . '.']);
        DB::transaction(function () use ($a, $d, $monto) {
            $a->loadMissing(['inmueble', 'inquilino']);
            $pp = !empty($d['programar']) ? self::programar($monto, null, $d['fecha'] ?? today()->toDateString(),
                "Devolución de depósito {$a->folio} · {$a->inquilino->nombre}", $a->inmueble->proyecto_id,
                "Generado desde Rentas. Devolver al inquilino {$a->inquilino->nombre}" . ($d['referencia'] ?? null ? " ({$d['referencia']})" : '') . '.') : null;
            $a->update(['deposito_devuelto' => round((float) $a->deposito_devuelto + $monto, 2), 'fecha_devolucion_deposito' => $d['fecha'] ?? today()->toDateString(),
                'devolucion_programacion_id' => $pp ?? $a->devolucion_programacion_id, 'updated_by' => auth()->id()]);
            $a->registrar('deposito', 'Devolución del depósito por ' . Notificador::dinero($monto) . ($pp ? ' programada en Tesorería' : ' registrada') . '.');
        });
    }

    public static function anularDevolucion(Arrendamiento $a): void
    {
        if (!($a->deposito_devuelto > 0)) throw ValidationException::withMessages(['deposito' => 'No hay devolución registrada.']);
        $pp = $a->devolucion_programacion_id ? DB::table('programacion_pagos')->where('id', $a->devolucion_programacion_id)->whereNull('deleted_at')->first() : null;
        if ($pp && !in_array($pp->estatus, ['Programado', 'Pendiente'], true)) {
            throw ValidationException::withMessages(['deposito' => "El pago {$pp->folio} ya está {$pp->estatus} en Tesorería."]);
        }
        DB::transaction(function () use ($a, $pp) {
            if ($pp) DB::table('programacion_pagos')->where('id', $pp->id)->update(['deleted_at' => now(), 'updated_at' => now()]);
            $monto = $a->deposito_devuelto;
            $a->update(['deposito_devuelto' => 0, 'fecha_devolucion_deposito' => null, 'devolucion_programacion_id' => null, 'updated_by' => auth()->id()]);
            $a->registrar('deposito', 'Devolución del depósito anulada (' . Notificador::dinero($monto) . ').');
        });
    }

    /** Contratos terminados cuya desocupación no está cerrada (inmueble sin recibir o depósito sin liquidar). */
    public static function desocupacionesPendientes(): array
    {
        return Arrendamiento::where('estatus', 'terminado')->get()->filter(function ($a) {
            if (!$a->fecha_desocupacion) return true;
            $l = self::liquidacion($a);
            return $l['disponible'] > 0.009;
        })->pluck('id')->all();
    }

    // ------------------------------------------------------------------ apoyo

    private static function programar(float $monto, ?int $proveedorId, string $fecha, string $descripcion, ?int $proyectoId, string $observaciones): int
    {
        $folio = 'PP-' . str_pad((DB::table('programacion_pagos')->max('id') ?? 0) + 1, 6, '0', STR_PAD_LEFT);
        return DB::table('programacion_pagos')->insertGetId([
            'folio' => $folio, 'estatus' => 'Programado', 'fecha' => now()->toDateString(), 'fecha_estimada_pago' => $fecha,
            'proveedor_id' => $proveedorId, 'monto' => $monto, 'saldo' => $monto, 'descripcion' => mb_substr($descripcion, 0, 250),
            'proyecto_id' => $proyectoId, 'observaciones' => $observaciones, 'created_by' => auth()->id(), 'created_at' => now(), 'updated_at' => now(),
        ]);
    }
}
