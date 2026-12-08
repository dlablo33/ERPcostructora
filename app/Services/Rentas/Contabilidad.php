<?php

namespace App\Services\Rentas;

use App\Models\Arrendamiento;
use App\Models\Inmueble;
use App\Models\VentaInmueble;
use App\Services\Inmuebles\Contabilidad as ContaInmuebles;
use App\Services\Inmuebles\Costeo;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Contabilidad del arrendamiento, por cierre mensual (una póliza por mes para todas las rentas):
 *
 *  - Activo fijo: el inmueble rentado sale del inventario (desarrollos y remates, que la contabilidad inmobiliaria
 *    lleva como inventario) o, si no es de obra propia, entra contra Acreedores diversos por su costo. Se separa
 *    en terreno (no se deprecia) y construcción.
 *  - Depreciación de la construcción en línea recta (5 % anual por omisión, art. 34 LISR), desde el mes siguiente
 *    al inicio del primer contrato; al venderse, la acumulada disminuye el costo de venta.
 *  - Cargos: Clientes contra Ingresos por arrendamiento (moratorios, penalizaciones y daños a Otros ingresos) y el
 *    IVA como no cobrado; al cobrar, Bancos contra Clientes y el IVA pasa a trasladado en proporción a lo pagado.
 *    Un cargo se reconoce al vencer o al recibir el primer pago, lo que ocurra antes.
 *  - Depósito en garantía: pasivo. Al aplicarse al desocupar disminuye el pasivo contra Clientes; al devolverse,
 *    contra Acreedores (Tesorería paga la devolución).
 *  - Gastos de los inmuebles rentados (mantenimiento, predial, etc.) contra Acreedores.
 *
 * Igual que el cierre inmobiliario: cada cierre calcula el saldo objetivo de cada clave a la fecha de corte y
 * contabiliza solo la diferencia contra lo registrado (tabla renta_contable).
 */
class Contabilidad
{
    private const LOCK = 740014;
    public const CONFIG = 'renta_cuentas_contables';
    public const PARAMETROS = 'renta_contabilidad';
    public const ORIGEN = 'Arrendamiento';
    public const TASA = 5.0;            // % anual de depreciación de construcciones (art. 34 fr. I LISR)
    public const TERRENO_PCT = 20.0;    // % del costo que es terreno si el inmueble no lo indica

    /** concepto => [código sugerido, nombre sugerido, tipo, naturaleza, uso] */
    public const CUENTAS = [
        'terrenos' => ['1117', 'Terrenos', 'activo', 'deudora', 'Parte de terreno de los inmuebles en arrendamiento (no se deprecia)'],
        'edificios' => ['1118', 'Edificios', 'activo', 'deudora', 'Construcción de los inmuebles en arrendamiento'],
        'dep_acumulada' => ['1120', 'Depreciación Acumulada', 'activo', 'acreedora', 'Depreciación acumulada de la construcción rentada'],
        'depreciacion' => ['6117', 'Depreciación', 'gasto', 'deudora', 'Depreciación mensual de la construcción rentada'],
        'inventario' => ['1121', 'Inventario de Inmuebles', 'activo', 'deudora', 'Origen del activo fijo cuando el inmueble es de un desarrollo o remate'],
        'acreedores' => ['2102', 'Acreedores Diversos', 'pasivo', 'acreedora', 'Costo de inmuebles que no son de obra propia, gastos y devoluciones de depósito'],
        'bancos' => ['1102', 'Bancos', 'activo', 'deudora', 'Cobros de rentas (Tesorería)'],
        'clientes' => ['1103', 'Clientes', 'activo', 'deudora', 'Rentas y cargos por cobrar a inquilinos'],
        'ingresos_renta' => ['4107', 'Ingresos por Arrendamiento', 'ingreso', 'acreedora', 'Rentas, mantenimiento, servicios y diferencias sin IVA'],
        'otros_ingresos' => ['4105', 'Otros Ingresos', 'ingreso', 'acreedora', 'Moratorios, penalizaciones y daños cobrados a inquilinos'],
        'iva_por_trasladar' => ['2112', 'IVA Trasladado No Cobrado', 'pasivo', 'acreedora', 'IVA de cargos aún no cobrados'],
        'iva_trasladado' => ['2105', 'IVA Trasladado', 'pasivo', 'acreedora', 'IVA de lo efectivamente cobrado'],
        'deposito_garantia' => ['2113', 'Depósitos en Garantía Recibidos', 'pasivo', 'acreedora', 'Depósitos de inquilinos mientras no se apliquen o devuelvan'],
        'gastos_inmuebles' => ['6119', 'Gastos de Inmuebles Arrendados', 'gasto', 'deudora', 'Mantenimiento, predial y demás gastos de los inmuebles rentados'],
        'costo_venta' => ['5111', 'Costo de Venta de Inmuebles', 'costo', 'deudora', 'Al vender un inmueble rentado: disminuye por la depreciación acumulada'],
    ];

    /** Conceptos que comparten cuenta con la contabilidad inmobiliaria: si aquí no se asignaron, se usa la de allá. */
    private const COMPARTIDAS = ['inventario', 'acreedores', 'bancos', 'clientes', 'otros_ingresos', 'costo_venta'];
    private const OTROS_INGRESOS = ['moratorio', 'penalizacion', 'danos'];
    private const MESES = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];

    // ------------------------------------------------------------------ cuentas y parámetros

    /** @return array<string, ?array{id:int, codigo:string, nombre:string}> */
    public static function cuentas(): array
    {
        $config = self::config(self::CONFIG);
        $inm = self::config(ContaInmuebles::CONFIG);
        $activas = DB::table('cuentas_contables')->whereNull('deleted_at')->where('activa', true)->get(['id', 'codigo', 'nombre']);
        $porId = $activas->keyBy('id');
        $porCodigo = $activas->keyBy('codigo');
        $res = [];
        foreach (self::CUENTAS as $k => [$codigo]) {
            $id = $config[$k] ?? (in_array($k, self::COMPARTIDAS, true) ? ($inm[$k] ?? null) : null);
            $c = $id ? ($porId[(int) $id] ?? null) : ($porCodigo[$codigo] ?? null);
            $res[$k] = $c ? ['id' => (int) $c->id, 'codigo' => $c->codigo, 'nombre' => $c->nombre] : null;
        }
        return $res;
    }

    public static function guardarCuentas(array $mapa): void
    {
        $validas = DB::table('cuentas_contables')->whereNull('deleted_at')->where('activa', true)->pluck('id')->map(fn ($i) => (int) $i)->all();
        $limpio = [];
        foreach (self::CUENTAS as $k => $_) {
            if (empty($mapa[$k])) continue;
            if (!in_array((int) $mapa[$k], $validas, true)) throw ValidationException::withMessages(["cuentas.$k" => 'Cuenta no válida para ' . self::CUENTAS[$k][1] . '.']);
            $limpio[$k] = (int) $mapa[$k];
        }
        self::guardarConfig(self::CONFIG, $limpio, 'Cuentas de la contabilidad de rentas', 'Cuenta contable de cada concepto del cierre de rentas.');
    }

    /** Da de alta en el catálogo las cuentas sugeridas que falten. @return string[] cuentas creadas */
    public static function crearFaltantes(): array
    {
        $creadas = [];
        DB::transaction(function () use (&$creadas) {
            $mapa = array_map(fn ($c) => $c['id'] ?? null, self::cuentas());
            foreach (self::CUENTAS as $k => [$codigo, $nombre, $tipo, $naturaleza, $uso]) {
                if (!empty($mapa[$k])) continue;
                $existe = DB::table('cuentas_contables')->where('codigo', $codigo)->first();
                if ($existe) {
                    DB::table('cuentas_contables')->where('id', $existe->id)->update(['activa' => true, 'deleted_at' => null, 'updated_at' => now()]);
                    $mapa[$k] = (int) $existe->id;
                    continue;
                }
                $mapa[$k] = DB::table('cuentas_contables')->insertGetId(['codigo' => $codigo, 'nombre' => $nombre, 'tipo' => $tipo, 'naturaleza' => $naturaleza,
                    'nivel' => 1, 'auxiliar' => false, 'activa' => true, 'descripcion' => $uso, 'created_at' => now(), 'updated_at' => now()]);
                $creadas[] = "$codigo $nombre";
            }
            self::guardarCuentas(array_filter($mapa));
        });
        return $creadas;
    }

    /** @return array{tasa: float, terreno_pct: float} */
    public static function parametros(): array
    {
        $p = self::config(self::PARAMETROS);
        return ['tasa' => isset($p['tasa']) ? (float) $p['tasa'] : self::TASA, 'terreno_pct' => isset($p['terreno_pct']) ? (float) $p['terreno_pct'] : self::TERRENO_PCT];
    }

    public static function guardarParametros(array $d): void
    {
        $tasa = (float) ($d['tasa'] ?? self::TASA);
        $terreno = (float) ($d['terreno_pct'] ?? self::TERRENO_PCT);
        if ($tasa < 0 || $tasa > 100) throw ValidationException::withMessages(['tasa' => 'La tasa de depreciación va de 0 a 100 %.']);
        if ($terreno < 0 || $terreno > 100) throw ValidationException::withMessages(['terreno_pct' => 'El porcentaje de terreno va de 0 a 100 %.']);
        self::guardarConfig(self::PARAMETROS, ['tasa' => round($tasa, 2), 'terreno_pct' => round($terreno, 2)],
            'Parámetros de la contabilidad de rentas', 'Tasa anual de depreciación de construcciones y % de terreno por omisión.');
    }

    public static function guardarTerreno(Inmueble $i, ?float $pct): void
    {
        if ($pct !== null && ($pct < 0 || $pct > 100)) throw ValidationException::withMessages(['terreno_pct' => 'El porcentaje de terreno va de 0 a 100 %.']);
        $i->forceFill(['terreno_pct' => $pct === null ? null : round($pct, 2)])->save();
    }

    // ------------------------------------------------------------------ cierre

    public static function fechaCierre(string $periodo): string
    {
        return ContaInmuebles::fechaCierre($periodo);
    }

    /** Vista previa del cierre del mes: póliza (diferencia contra lo contabilizado), detalle y activos fijos. */
    public static function preparar(string $periodo): array
    {
        $hasta = self::fechaCierre($periodo);
        $cuentas = self::cuentas();
        $registrado = DB::table('renta_contable as c')->join('polizas_contables as p', 'p.poliza_contable_id', '=', 'c.poliza_contable_id')
            ->whereNull('p.deleted_at')->groupBy('c.clave', 'c.cuenta')->selectRaw('c.clave, c.cuenta, sum(c.monto) as monto, max(c.inmueble_id) as inmueble_id, max(c.arrendamiento_id) as arrendamiento_id')
            ->get()->keyBy('clave');
        $ultima = DB::table('polizas_contables')->where('origen', self::ORIGEN)->whereNull('deleted_at')->max('fecha');

        [$objetivo, $activos] = self::objetivos($hasta);
        $detalle = [];
        foreach (array_unique(array_merge(array_keys($objetivo), $registrado->keys()->all())) as $clave) {
            $o = $objetivo[$clave] ?? null;
            $antes = $registrado[$clave] ?? null;
            $delta = round(($o['monto'] ?? 0) - (float) ($antes->monto ?? 0), 2);
            if (abs($delta) < 0.01) continue;
            $detalle[] = ['clave' => $clave, 'cuenta' => $o['cuenta'] ?? $antes->cuenta, 'texto' => $o['texto'] ?? $clave, 'monto' => $delta,
                'inmueble_id' => $o['inmueble_id'] ?? ($antes->inmueble_id ?? null), 'arrendamiento_id' => $o['arrendamiento_id'] ?? ($antes->arrendamiento_id ?? null)];
        }
        $lineas = [];
        foreach (collect($detalle)->groupBy('cuenta') as $cuenta => $filas) {
            $m = round($filas->sum('monto'), 2);
            if (abs($m) < 0.01) continue;
            $lineas[] = ['concepto' => $cuenta, 'cuenta' => $cuentas[$cuenta] ?? null, 'nombre' => self::CUENTAS[$cuenta][1], 'debe' => $m > 0 ? $m : 0, 'haber' => $m < 0 ? -$m : 0];
        }
        usort($lineas, fn ($a, $b) => [$b['debe'] > 0, $b['debe'] + $b['haber']] <=> [$a['debe'] > 0, $a['debe'] + $a['haber']]);
        $faltan = collect($lineas)->filter(fn ($l) => !$l['cuenta'])->pluck('nombre')->values()->all();
        $posterior = $ultima && $ultima > $hasta;
        return [
            'periodo' => $periodo, 'fecha' => $hasta, 'lineas' => $lineas, 'detalle' => $detalle, 'activos' => $activos,
            'debe' => round(collect($lineas)->sum('debe'), 2), 'haber' => round(collect($lineas)->sum('haber'), 2),
            'bloqueo' => $posterior ? 'Ya hay un cierre de rentas posterior (' . Carbon::parse($ultima)->format('d/m/Y') . '): genera los cierres en orden.'
                : ($faltan ? 'Falta asignar cuenta a: ' . implode(', ', $faltan) . '.' : null),
        ];
    }

    /** @return ?array{id:int, folio:string, total:float} */
    public static function generar(string $periodo): ?array
    {
        return DB::transaction(function () use ($periodo) {
            DB::select('select pg_advisory_xact_lock(?)', [self::LOCK]);
            $c = self::preparar($periodo);
            if (!$c['lineas']) return null;
            if ($c['bloqueo']) throw ValidationException::withMessages(['cierre' => $c['bloqueo']]);
            if (abs($c['debe'] - $c['haber']) > 0.02) throw ValidationException::withMessages(['cierre' => "La póliza no cuadra (debe {$c['debe']}, haber {$c['haber']})."]);
            $mes = Carbon::parse($c['fecha']);
            $folio = ContaInmuebles::folio($c['fecha']);
            $id = DB::table('polizas_contables')->insertGetId([
                'folio' => $folio, 'fecha' => $c['fecha'], 'origen' => self::ORIGEN, 'origen_id' => null,
                'descripcion' => 'Cierre de rentas ' . self::MESES[$mes->month - 1] . ' ' . $mes->year,
                'tipo' => 'diario', 'proyecto_id' => null, 'total_debe' => $c['debe'], 'total_haber' => $c['haber'],
                'created_by' => auth()->id(), 'created_at' => now(), 'updated_at' => now(),
            ], 'poliza_contable_id');
            foreach ($c['lineas'] as $l) {
                DB::table('movimientos_poliza')->insert(['poliza_contable_id' => $id, 'cuenta_contable_id' => $l['cuenta']['id'], 'debe' => $l['debe'], 'haber' => $l['haber'],
                    'descripcion' => self::CUENTAS[$l['concepto']][4], 'created_at' => now(), 'updated_at' => now()]);
            }
            foreach (array_chunk($c['detalle'], 500) as $bloque) {
                DB::table('renta_contable')->insert(array_map(fn ($d) => ['poliza_contable_id' => $id, 'inmueble_id' => $d['inmueble_id'], 'arrendamiento_id' => $d['arrendamiento_id'],
                    'periodo' => $periodo, 'clave' => $d['clave'], 'cuenta' => $d['cuenta'], 'concepto' => mb_substr($d['texto'], 0, 200), 'monto' => $d['monto'], 'created_at' => now()], $bloque));
            }
            return ['id' => $id, 'folio' => $folio, 'total' => $c['debe']];
        });
    }

    /** Elimina la póliza de un cierre de rentas (solo la última) para volver a generarlo. */
    public static function deshacer(int $polizaId): void
    {
        DB::transaction(function () use ($polizaId) {
            DB::select('select pg_advisory_xact_lock(?)', [self::LOCK]);
            $p = DB::table('polizas_contables')->where('poliza_contable_id', $polizaId)->where('origen', self::ORIGEN)->whereNull('deleted_at')->first();
            if (!$p) throw ValidationException::withMessages(['poliza' => 'La póliza no existe o no es de un cierre de rentas.']);
            $posterior = DB::table('polizas_contables')->where('origen', self::ORIGEN)->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('fecha', '>', $p->fecha)->orWhere(fn ($q) => $q->where('fecha', $p->fecha)->where('poliza_contable_id', '>', $p->poliza_contable_id)))->exists();
            if ($posterior) throw ValidationException::withMessages(['poliza' => 'Hay un cierre de rentas posterior: deshaz primero el más reciente.']);
            DB::table('movimientos_poliza')->where('poliza_contable_id', $polizaId)->update(['deleted_at' => now()]);
            DB::table('polizas_contables')->where('poliza_contable_id', $polizaId)->update(['deleted_at' => now()]);
            DB::table('renta_contable')->where('poliza_contable_id', $polizaId)->delete();
        });
    }

    /** Saldos acumulados por concepto según los cierres de rentas registrados. */
    public static function saldos(): array
    {
        $s = DB::table('renta_contable as c')->join('polizas_contables as p', 'p.poliza_contable_id', '=', 'c.poliza_contable_id')->whereNull('p.deleted_at')
            ->groupBy('c.cuenta')->selectRaw('c.cuenta, sum(c.monto) as monto')->pluck('monto', 'cuenta');
        return collect(self::CUENTAS)->map(fn ($c, $k) => round((float) ($s[$k] ?? 0), 2))->all();
    }

    // ------------------------------------------------------------------ saldos objetivo

    /**
     * Saldo que debería tener cada clave a la fecha de corte (positivo = deudor, negativo = acreedor); cada grupo
     * suma cero. También regresa la tabla de activos fijos (costo, terreno, depreciación, valor en libros).
     * @return array{0: array<string, array>, 1: array<int, array>}
     */
    public static function objetivos(string $hasta): array
    {
        $obj = [];
        $poner = function (string $clave, string $cuenta, float $monto, string $texto, ?int $inm = null, ?int $arr = null) use (&$obj) {
            if (abs($monto) >= 0.005) $obj[$clave] = ['cuenta' => $cuenta, 'monto' => round($monto, 2), 'texto' => $texto, 'inmueble_id' => $inm, 'arrendamiento_id' => $arr];
        };

        // 1. Activo fijo y depreciación por inmueble
        $activos = [];
        foreach (self::activosFijos($hasta) as $x) {
            $i = $x['inmueble']; $id = $i->id; $nom = $i->clave;
            $origen = $x['obra_propia'] ? 'inventario' : 'acreedores';
            $vendido = (bool) $x['fecha_venta'];
            $poner("af:t:$id", 'terrenos', $vendido ? 0 : $x['terreno'], "Terreno en arrendamiento · $nom", $id);
            $poner("af:e:$id", 'edificios', $vendido ? 0 : $x['construccion'], "Construcción en arrendamiento · $nom", $id);
            // De obra propia: sale del inventario mientras se renta (al venderse vuelve y el cierre inmobiliario lo lleva a costo de venta)
            $poner("af:o:$origen:$id", $origen, ($vendido && $x['obra_propia']) ? 0 : -$x['costo'],
                $x['obra_propia'] ? "Reclasificación de inventario a activo fijo · $nom" : "Costo del inmueble en arrendamiento · $nom", $id);
            $poner("dep:$id", 'depreciacion', $x['depreciacion'], "Depreciación · $nom", $id);
            $poner("da:$id", 'dep_acumulada', $vendido ? 0 : -$x['depreciacion'], "Depreciación acumulada · $nom", $id);
            if ($vendido) {
                $poner("baja:$id", 'costo_venta', $x['obra_propia'] ? -$x['depreciacion'] : $x['costo'] - $x['depreciacion'], "Venta de inmueble rentado · $nom", $id);
            }
            unset($x['inmueble']);
            $activos[] = $x;
        }

        // 2. Cargos, cobros y depósito en garantía por contrato
        $contratos = Arrendamiento::with('inmueble:id,clave,nombre')->whereIn('estatus', ['vigente', 'terminado'])->get();
        $cargos = DB::table('arrendamiento_cargos')->whereIn('arrendamiento_id', $contratos->pluck('id'))->get()->groupBy('arrendamiento_id');
        $pagos = DB::table('arrendamiento_aplicaciones as ap')->join('arrendamiento_cobros as k', 'k.id', '=', 'ap.cobro_id')
            ->whereIn('k.arrendamiento_id', $contratos->pluck('id'))->where('k.fecha', '<=', $hasta)
            ->where(fn ($q) => $q->whereNull('k.anulado_at')->orWhereRaw('k.anulado_at::date > ?', [$hasta]))
            ->get(['ap.cargo_id', 'ap.monto', 'k.forma', 'k.fecha'])->groupBy('cargo_id');
        foreach ($contratos as $a) {
            $f = $a->folio; $id = $a->id; $inm = $a->inmueble_id;
            $t = ['cli' => 0, 'bco' => 0, 'ing' => 0, 'otr' => 0, 'dg' => 0, 'ivt' => 0, 'ivp' => 0];
            foreach ($cargos[$id] ?? [] as $c) {
                $ap = $pagos[$c->id] ?? collect();
                $pagado = round((float) $ap->sum('monto'), 2);
                $interno = round((float) $ap->where('forma', 'aplicacion_deposito')->sum('monto'), 2);
                $cancelado = $c->cancelado_at && Carbon::parse($c->cancelado_at)->toDateString() <= $hasta;
                $reconocido = !$cancelado && ($c->fecha_vencimiento <= $hasta || $pagado > 0);
                $t['bco'] += $pagado - $interno;
                $t['dg'] += $interno;                      // el depósito aplicado disminuye el pasivo
                $t['cli'] -= $pagado;
                if (!$reconocido) continue;
                $total = (float) $c->total; $iva = (float) $c->iva;
                $t['cli'] += $total;
                if ($c->tipo === 'deposito') { $t['dg'] -= $total; continue; }
                $t[in_array($c->tipo, self::OTROS_INGRESOS, true) ? 'otr' : 'ing'] -= $total - $iva;
                $cobrado = $total > 0 ? round($iva * min(1, $pagado / $total), 2) : 0;
                $t['ivt'] -= $cobrado;
                $t['ivp'] -= $iva - $cobrado;
            }
            $dev = $a->deposito_devuelto > 0 && $a->fecha_devolucion_deposito && $a->fecha_devolucion_deposito->toDateString() <= $hasta ? (float) $a->deposito_devuelto : 0;
            $t['dg'] += $dev;
            $poner("cli:$id", 'clientes', $t['cli'], "Por cobrar $f", $inm, $id);
            $poner("bco:$id", 'bancos', $t['bco'], "Cobros $f", $inm, $id);
            $poner("ing:$id", 'ingresos_renta', $t['ing'], "Rentas $f", $inm, $id);
            $poner("otr:$id", 'otros_ingresos', $t['otr'], "Moratorios, penalizaciones y daños $f", $inm, $id);
            $poner("ivt:$id", 'iva_trasladado', $t['ivt'], "IVA cobrado $f", $inm, $id);
            $poner("ivp:$id", 'iva_por_trasladar', $t['ivp'], "IVA por cobrar $f", $inm, $id);
            $poner("dg:$id", 'deposito_garantia', $t['dg'], "Depósito en garantía $f", $inm, $id);
            $poner("dev:$id", 'acreedores', -$dev, "Devolución de depósito por pagar $f", $inm, $id);
        }

        // 3. Gastos de los inmuebles rentados
        $gastos = DB::table('arrendamiento_gastos as g')->join('inmuebles as i', 'i.id', '=', 'g.inmueble_id')->whereNull('g.deleted_at')->where('g.fecha', '<=', $hasta)
            ->groupBy('g.inmueble_id', 'i.clave')->selectRaw('g.inmueble_id, i.clave, sum(g.monto) as monto')->get();
        foreach ($gastos as $g) {
            $poner("gas:{$g->inmueble_id}", 'gastos_inmuebles', (float) $g->monto, "Gastos del inmueble · {$g->clave}", (int) $g->inmueble_id);
            $poner("gasacr:{$g->inmueble_id}", 'acreedores', -(float) $g->monto, "Gastos por pagar · {$g->clave}", (int) $g->inmueble_id);
        }
        return [$obj, $activos];
    }

    /**
     * Inmuebles que son activo fijo a la fecha: los que se han rentado (contrato firmado con inicio a la fecha) y los
     * que no son de obra propia, destinados a renta, desde su adquisición. Con costo, terreno, construcción y depreciación.
     */
    public static function activosFijos(string $hasta): array
    {
        $param = self::parametros();
        $inicios = DB::table('arrendamientos')->whereIn('estatus', ['vigente', 'terminado'])->whereNotNull('fecha_inicio')
            ->groupBy('inmueble_id')->selectRaw('inmueble_id, min(fecha_inicio) as inicio')->pluck('inicio', 'inmueble_id');
        $obraPropia = DB::table('proyectos')->whereIn('modalidad', ContaInmuebles::MODALIDADES)->pluck('id')->flip();
        $inmuebles = Inmueble::where(fn ($q) => $q->whereIn('id', $inicios->keys())->orWhere(fn ($q) => $q->whereIn('destino', ['renta', 'ambos'])
                ->where(fn ($q) => $q->whereNull('proyecto_id')->orWhereNotIn('proyecto_id', $obraPropia->keys()))))
            ->orderBy('clave')->get();
        if ($inmuebles->isEmpty()) return [];
        $costeo = Costeo::calcular($inmuebles, $hasta);
        $ventas = VentaInmueble::whereIn('inmueble_id', $inmuebles->pluck('id'))->whereIn('estatus', ['escriturada', 'entregada'])
            ->whereNotNull('fecha_escritura')->where('fecha_escritura', '<=', $hasta)->get()->groupBy('inmueble_id')->map(fn ($g) => $g->min('fecha_escritura'));
        $res = [];
        foreach ($inmuebles as $i) {
            $propia = $i->proyecto_id && isset($obraPropia[$i->proyecto_id]);
            $inicio = isset($inicios[$i->id]) ? Carbon::parse($inicios[$i->id])->toDateString() : null;
            $alta = $propia ? $inicio : collect([$i->fecha_adquisicion?->toDateString(), $inicio])->filter()->min();
            if (!$alta || $alta > $hasta) continue;
            $c = $costeo[$i->id] ?? ['total' => 0, 'por_categoria' => []];
            $costo = round($c['total'] - ($c['por_categoria']['comision'] ?? 0), 2);
            $pct = $i->tipo === 'lote' ? 100.0 : ($i->terreno_pct !== null ? (float) $i->terreno_pct : $param['terreno_pct']);
            $terreno = round($costo * $pct / 100, 2);
            $construccion = round($costo - $terreno, 2);
            $venta = isset($ventas[$i->id]) ? Carbon::parse($ventas[$i->id])->toDateString() : null;
            $meses = $inicio ? self::mesesDepreciacion($inicio, $venta && $venta < $hasta ? $venta : $hasta) : 0;
            $mensual = round($construccion * $param['tasa'] / 100 / 12, 2);
            $dep = min($construccion, round($construccion * $param['tasa'] / 100 / 12 * $meses, 2));
            $res[] = [
                'inmueble' => $i, 'id' => $i->id, 'clave' => $i->clave, 'nombre' => $i->nombre, 'tipo' => $i->tipo, 'obra_propia' => $propia,
                'alta' => $alta, 'inicio_renta' => $inicio, 'fecha_venta' => $venta, 'costo' => $costo,
                'terreno_pct' => $pct, 'terreno_pct_propio' => $i->terreno_pct !== null ? (float) $i->terreno_pct : null, 'terreno' => $terreno, 'construccion' => $construccion,
                'meses' => $meses, 'dep_mensual' => $dep >= $construccion ? 0 : $mensual, 'depreciacion' => $dep, 'valor_libros' => $venta ? 0 : round($costo - $dep, 2),
            ];
        }
        return $res;
    }

    /** Meses completos de depreciación: desde el mes siguiente al inicio de la renta hasta el último mes cerrado a la fecha. */
    public static function mesesDepreciacion(string $inicio, string $hasta): int
    {
        $desde = Carbon::parse($inicio)->startOfMonth()->addMonth();
        $h = Carbon::parse($hasta);
        $fin = $h->copy()->endOfMonth()->isSameDay($h) ? $h->copy()->startOfMonth()->addMonth() : $h->copy()->startOfMonth();
        return $fin->gt($desde) ? (int) $desde->diffInMonths($fin) : 0;
    }

    // ------------------------------------------------------------------ apoyo

    private static function config(string $key): array
    {
        return (array) json_decode((string) DB::table('system_config')->where('key', $key)->whereNull('deleted_at')->value('value'), true);
    }

    private static function guardarConfig(string $key, array $valor, string $label, string $descripcion): void
    {
        $datos = ['value' => json_encode($valor), 'group' => 'contabilidad', 'type' => 'json', 'label' => $label, 'description' => $descripcion,
            'is_editable' => true, 'is_visible' => false, 'updated_by' => auth()->id(), 'updated_at' => now(), 'deleted_at' => null];
        if (DB::table('system_config')->where('key', $key)->exists()) {
            DB::table('system_config')->where('key', $key)->update($datos);
        } else {
            DB::table('system_config')->insert($datos + ['key' => $key, 'created_by' => auth()->id(), 'created_at' => now()]);
        }
    }
}
