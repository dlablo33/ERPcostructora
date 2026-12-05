<?php

namespace App\Services\Inmuebles;

use App\Models\Inmueble;
use App\Models\Proyecto;
use App\Models\VentaInmueble;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Contabilidad de obra propia (desarrollos y remates) como inventario, por cierre mensual de cada proyecto:
 *
 *  - Capitalización: los costos de obra del proyecto (capturados en costos directos, indirectos y contratistas,
 *    que van a cuentas de costo 51xx) se traspasan a Obras en proceso; la adquisición y los gastos propios del
 *    inmueble entran contra Acreedores diversos.
 *  - Casa terminada, lote urbanizado o remate listo para venta: de Obras en proceso a Inventario de inmuebles.
 *  - Escrituración: el costo pasa a Costo de venta; el precio a Venta de inmuebles contra los anticipos
 *    cobrados y Clientes por el resto; la comisión a gasto.
 *  - Cobros: Bancos contra Anticipo de clientes (o Clientes si ya se escrituró). Cancelación: la penalización
 *    retenida a Otros ingresos; el resto sigue como anticipo hasta que Tesorería lo devuelva.
 *
 * Cada cierre calcula el saldo que debería tener cada concepto a la fecha de corte y contabiliza solo la
 * diferencia contra lo ya registrado (tabla inm_contable), así que repetir un cierre no duplica nada y los
 * cambios posteriores (un costo nuevo, una venta cancelada) salen como ajuste en el siguiente.
 */
class Contabilidad
{
    private const LOCK = 740005;
    public const CONFIG = 'inm_cuentas_contables';
    public const ORIGEN = 'Inmobiliaria';
    public const MODALIDADES = ['desarrollo_propio', 'remodelacion_remate'];

    /** concepto => [código sugerido, nombre sugerido, tipo, naturaleza, uso] */
    public const CUENTAS = [
        'obra_proceso' => ['1116', 'Obras en Proceso', 'activo', 'deudora', 'Costo acumulado de casas, lotes y remates en construcción o remodelación'],
        'inventario' => ['1121', 'Inventario de Inmuebles', 'activo', 'deudora', 'Casas terminadas, lotes urbanizados y remates listos para vender'],
        'bancos' => ['1102', 'Bancos', 'activo', 'deudora', 'Cobros de las ventas'],
        'clientes' => ['1103', 'Clientes', 'activo', 'deudora', 'Saldo por cobrar de ventas escrituradas (incluye créditos por depositar)'],
        'anticipos' => ['2110', 'Anticipo de Clientes', 'pasivo', 'acreedora', 'Apartados, enganches y mensualidades antes de escriturar'],
        'acreedores' => ['2102', 'Acreedores Diversos', 'pasivo', 'acreedora', 'Contrapartida de la adquisición, gastos propios del inmueble y comisiones'],
        'ventas' => ['4106', 'Venta de Inmuebles', 'ingreso', 'acreedora', 'Precio de venta al escriturar (casa habitación y terreno: exentos de IVA)'],
        'otros_ingresos' => ['4105', 'Otros Ingresos', 'ingreso', 'acreedora', 'Penalizaciones retenidas al cancelar'],
        'costo_venta' => ['5111', 'Costo de Venta de Inmuebles', 'costo', 'deudora', 'Costo acumulado del inmueble al escriturar'],
        'comisiones' => ['6114', 'Comisiones', 'gasto', 'deudora', 'Comisiones de venta al escriturar'],
        'materiales' => ['5101', 'Materiales Directos', 'costo', 'deudora', 'Se acredita al capitalizar materiales'],
        'mano_obra' => ['5102', 'Mano de Obra Directa', 'costo', 'deudora', 'Se acredita al capitalizar mano de obra'],
        'maquinaria' => ['5103', 'Maquinaria y Equipo', 'costo', 'deudora', 'Se acredita al capitalizar maquinaria y equipo'],
        'subcontratos' => ['5104', 'Subcontratación', 'costo', 'deudora', 'Se acredita al capitalizar subcontratos y contratistas'],
        'indirectos' => ['5105', 'Gastos Indirectos de Obra', 'costo', 'deudora', 'Se acredita al capitalizar indirectos'],
    ];

    private const CATEGORIA_CUENTA = ['materiales' => 'materiales', 'mano_obra' => 'mano_obra', 'maquinaria' => 'maquinaria', 'equipos' => 'maquinaria', 'subcontratos' => 'subcontratos'];
    private const MESES = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];

    // ------------------------------------------------------------------ cuentas

    /** @return array<string, ?array{id:int, codigo:string, nombre:string}> */
    public static function cuentas(): array
    {
        $config = (array) json_decode((string) DB::table('system_config')->where('key', self::CONFIG)->whereNull('deleted_at')->value('value'), true);
        $activas = DB::table('cuentas_contables')->whereNull('deleted_at')->where('activa', true)->get(['id', 'codigo', 'nombre']);
        $porId = $activas->keyBy('id');
        $porCodigo = $activas->keyBy('codigo');
        $res = [];
        foreach (self::CUENTAS as $k => [$codigo]) {
            $c = isset($config[$k]) ? ($porId[(int) $config[$k]] ?? null) : ($porCodigo[$codigo] ?? null);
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
        $datos = ['value' => json_encode($limpio), 'group' => 'contabilidad', 'type' => 'json', 'label' => 'Cuentas de la contabilidad inmobiliaria',
            'description' => 'Cuenta contable de cada concepto del cierre inmobiliario.', 'is_editable' => true, 'is_visible' => false,
            'updated_by' => auth()->id(), 'updated_at' => now(), 'deleted_at' => null];
        if (DB::table('system_config')->where('key', self::CONFIG)->exists()) {
            DB::table('system_config')->where('key', self::CONFIG)->update($datos);
        } else {
            DB::table('system_config')->insert($datos + ['key' => self::CONFIG, 'created_by' => auth()->id(), 'created_at' => now()]);
        }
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

    // ------------------------------------------------------------------ cierre

    public static function proyectos(): \Illuminate\Support\Collection
    {
        return Proyecto::whereIn('modalidad', self::MODALIDADES)->orderBy('nombre')->get(['id', 'codigo', 'nombre', 'modalidad']);
    }

    /** Fecha de la póliza del cierre de un mes: el último día, o hoy si el mes no ha terminado. */
    public static function fechaCierre(string $periodo): string
    {
        $fin = Carbon::createFromFormat('Y-m', $periodo)->endOfMonth()->startOfDay();
        if ($fin->gt(today())) $fin = today();
        return $fin->toDateString();
    }

    /**
     * Vista previa del cierre: por proyecto, los movimientos (diferencia contra lo contabilizado).
     * @return array<int, array>
     */
    public static function preparar(string $periodo, ?array $soloProyectos = null): array
    {
        $hasta = self::fechaCierre($periodo);
        $cuentas = self::cuentas();
        $proyectos = self::proyectos()->when($soloProyectos, fn ($c) => $c->whereIn('id', $soloProyectos));
        $ids = $proyectos->pluck('id');
        $registrado = DB::table('inm_contable as c')->join('polizas_contables as p', 'p.poliza_contable_id', '=', 'c.poliza_contable_id')
            ->whereNull('p.deleted_at')->whereIn('c.proyecto_id', $ids)
            ->groupBy('c.proyecto_id', 'c.clave', 'c.cuenta')->selectRaw('c.proyecto_id, c.clave, c.cuenta, sum(c.monto) as monto')->get()->groupBy('proyecto_id');
        $ultima = DB::table('inm_contable as c')->join('polizas_contables as p', 'p.poliza_contable_id', '=', 'c.poliza_contable_id')
            ->whereNull('p.deleted_at')->whereIn('c.proyecto_id', $ids)->groupBy('c.proyecto_id')->selectRaw('c.proyecto_id, max(p.fecha) as fecha')->pluck('fecha', 'proyecto_id');

        $res = [];
        foreach ($proyectos as $p) {
            [$objetivo, $textos] = self::objetivos($p, $hasta);
            $antes = collect($registrado[$p->id] ?? [])->keyBy('clave');
            $detalle = [];
            foreach (array_unique(array_merge(array_keys($objetivo), $antes->keys()->all())) as $clave) {
                $delta = round(($objetivo[$clave]['monto'] ?? 0) - (float) ($antes[$clave]->monto ?? 0), 2);
                if (abs($delta) < 0.01) continue;
                $detalle[] = ['clave' => $clave, 'cuenta' => $objetivo[$clave]['cuenta'] ?? $antes[$clave]->cuenta, 'texto' => $textos[$clave] ?? $clave, 'monto' => $delta];
            }
            $lineas = [];
            foreach (collect($detalle)->groupBy('cuenta') as $cuenta => $filas) {
                $m = round($filas->sum('monto'), 2);
                if (abs($m) < 0.01) continue;
                $lineas[] = ['concepto' => $cuenta, 'cuenta' => $cuentas[$cuenta] ?? null, 'nombre' => self::CUENTAS[$cuenta][1],
                    'debe' => $m > 0 ? $m : 0, 'haber' => $m < 0 ? -$m : 0];
            }
            usort($lineas, fn ($a, $b) => [$b['debe'] > 0, $b['debe'] + $b['haber']] <=> [$a['debe'] > 0, $a['debe'] + $a['haber']]);
            $posterior = isset($ultima[$p->id]) && $ultima[$p->id] > $hasta;
            $faltan = collect($lineas)->filter(fn ($l) => !$l['cuenta'])->pluck('nombre')->values()->all();
            $res[] = [
                'proyecto' => ['id' => $p->id, 'codigo' => $p->codigo, 'nombre' => $p->nombre, 'modalidad' => $p->modalidad],
                'fecha' => $hasta, 'lineas' => $lineas, 'detalle' => $detalle,
                'debe' => round(collect($lineas)->sum('debe'), 2), 'haber' => round(collect($lineas)->sum('haber'), 2),
                'bloqueo' => $posterior ? 'Ya hay un cierre posterior (' . Carbon::parse($ultima[$p->id])->format('d/m/Y') . '): genera los cierres en orden.'
                    : ($faltan ? 'Falta asignar cuenta a: ' . implode(', ', $faltan) . '.' : null),
            ];
        }
        return $res;
    }

    /** @return array{pólizas: array, omitidos: array} */
    public static function generar(string $periodo, ?array $soloProyectos = null): array
    {
        $creadas = []; $omitidos = [];
        DB::transaction(function () use ($periodo, $soloProyectos, &$creadas, &$omitidos) {
            DB::select('select pg_advisory_xact_lock(?)', [self::LOCK]);
            foreach (self::preparar($periodo, $soloProyectos) as $c) {
                if (!$c['lineas']) continue;
                if ($c['bloqueo']) { $omitidos[] = "{$c['proyecto']['nombre']}: {$c['bloqueo']}"; continue; }
                if (abs($c['debe'] - $c['haber']) > 0.02) { $omitidos[] = "{$c['proyecto']['nombre']}: no cuadra (debe {$c['debe']}, haber {$c['haber']})."; continue; }
                $mes = Carbon::parse($c['fecha']);
                $id = DB::table('polizas_contables')->insertGetId([
                    'folio' => self::folio($c['fecha']), 'fecha' => $c['fecha'], 'origen' => self::ORIGEN, 'origen_id' => $c['proyecto']['id'],
                    'descripcion' => mb_substr('Cierre inmobiliario ' . self::MESES[$mes->month - 1] . ' ' . $mes->year . ': ' . $c['proyecto']['nombre'], 0, 250),
                    'tipo' => 'diario', 'proyecto_id' => $c['proyecto']['id'], 'total_debe' => $c['debe'], 'total_haber' => $c['haber'],
                    'created_by' => auth()->id(), 'created_at' => now(), 'updated_at' => now(),
                ], 'poliza_contable_id');
                foreach ($c['lineas'] as $l) {
                    DB::table('movimientos_poliza')->insert(['poliza_contable_id' => $id, 'cuenta_contable_id' => $l['cuenta']['id'], 'debe' => $l['debe'], 'haber' => $l['haber'],
                        'descripcion' => self::CUENTAS[$l['concepto']][4], 'created_at' => now(), 'updated_at' => now()]);
                }
                foreach ($c['detalle'] as $d) {
                    DB::table('inm_contable')->insert(['poliza_contable_id' => $id, 'proyecto_id' => $c['proyecto']['id'], 'periodo' => $periodo,
                        'clave' => $d['clave'], 'cuenta' => $d['cuenta'], 'concepto' => mb_substr($d['texto'], 0, 200), 'monto' => $d['monto'], 'created_at' => now()]);
                }
                $creadas[] = ['id' => $id, 'proyecto' => $c['proyecto']['nombre'], 'total' => $c['debe']];
            }
        });
        return ['polizas' => $creadas, 'omitidos' => $omitidos];
    }

    /** Elimina la póliza de un cierre (la última del proyecto) para volver a generarlo. */
    public static function deshacer(int $polizaId): void
    {
        DB::transaction(function () use ($polizaId) {
            DB::select('select pg_advisory_xact_lock(?)', [self::LOCK]);
            $p = DB::table('polizas_contables')->where('poliza_contable_id', $polizaId)->where('origen', self::ORIGEN)->whereNull('deleted_at')->first();
            if (!$p) throw ValidationException::withMessages(['poliza' => 'La póliza no existe o no es de un cierre inmobiliario.']);
            $posterior = DB::table('polizas_contables')->where('origen', self::ORIGEN)->where('proyecto_id', $p->proyecto_id)->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('fecha', '>', $p->fecha)->orWhere(fn ($q) => $q->where('fecha', $p->fecha)->where('poliza_contable_id', '>', $p->poliza_contable_id)))->exists();
            if ($posterior) throw ValidationException::withMessages(['poliza' => 'Hay un cierre posterior del mismo proyecto: deshaz primero el más reciente.']);
            DB::table('movimientos_poliza')->where('poliza_contable_id', $polizaId)->update(['deleted_at' => now()]);
            DB::table('polizas_contables')->where('poliza_contable_id', $polizaId)->update(['deleted_at' => now()]);
            DB::table('inm_contable')->where('poliza_contable_id', $polizaId)->delete();
        });
    }

    /** Saldos acumulados por concepto según los cierres registrados. */
    public static function saldos(): array
    {
        $s = DB::table('inm_contable as c')->join('polizas_contables as p', 'p.poliza_contable_id', '=', 'c.poliza_contable_id')->whereNull('p.deleted_at')
            ->groupBy('c.cuenta')->selectRaw('c.cuenta, sum(c.monto) as monto')->pluck('monto', 'cuenta');
        return collect(self::CUENTAS)->map(fn ($c, $k) => round((float) ($s[$k] ?? 0), 2))->all();
    }

    // ------------------------------------------------------------------ saldos objetivo

    /**
     * Saldo que debería tener cada clave a la fecha de corte (positivo = deudor, negativo = acreedor).
     * Cada grupo suma cero, así que la póliza siempre cuadra.
     * @return array{0: array<string, array{cuenta:string, monto:float}>, 1: array<string, string>}
     */
    public static function objetivos(Proyecto $p, string $hasta): array
    {
        $obj = []; $txt = [];
        $poner = function (string $clave, string $cuenta, float $monto, string $texto) use (&$obj, &$txt) {
            $txt[$clave] = $texto;
            if (abs($monto) >= 0.005) $obj[$clave] = ['cuenta' => $cuenta, 'monto' => round($monto, 2)];
        };

        // 1. Capitalización de costos a obra en proceso
        $credito = [];
        foreach (DB::table('costos_directos')->where('proyecto_id', $p->id)->whereNull('deleted_at')->where('fecha', '<=', $hasta)
                     ->groupBy('categoria')->selectRaw('categoria, sum(subtotal) as t')->pluck('t', 'categoria') as $cat => $t) {
            $k = self::CATEGORIA_CUENTA[$cat] ?? 'materiales';
            $credito[$k] = ($credito[$k] ?? 0) + (float) $t;
        }
        $credito['indirectos'] = ($credito['indirectos'] ?? 0) + (float) DB::table('costos_indirectos')->where('proyecto_id', $p->id)->whereNull('deleted_at')->where('fecha', '<=', $hasta)->sum('subtotal');
        $credito['subcontratos'] = ($credito['subcontratos'] ?? 0) + (float) DB::table('gastos_contratista')->where('proyecto_id', $p->id)->whereNull('deleted_at')->where('fecha_gasto', '<=', $hasta)->sum('monto');

        $inmuebles = Inmueble::where('proyecto_id', $p->id)->get();
        $adq = $inmuebles->filter(fn ($i) => !$i->fecha_adquisicion || $i->fecha_adquisicion->toDateString() <= $hasta)->sum('costo_adquisicion');
        $propios = (float) DB::table('inmueble_costos')->whereIn('inmueble_id', $inmuebles->pluck('id'))->whereNull('deleted_at')->where('categoria', '!=', 'comision')
            ->where(fn ($q) => $q->whereNull('fecha')->orWhere('fecha', '<=', $hasta))->sum('monto');
        $credito['acreedores'] = ($credito['acreedores'] ?? 0) + $adq + $propios;

        $nombres = ['materiales' => 'materiales', 'mano_obra' => 'mano de obra', 'maquinaria' => 'maquinaria y equipo', 'subcontratos' => 'subcontratos y contratistas',
            'indirectos' => 'indirectos de obra', 'acreedores' => 'adquisición y gastos propios de los inmuebles'];
        foreach ($credito as $k => $t) $poner("cap:$k", $k, -$t, 'Capitalización de ' . $nombres[$k]);
        $poner('cap:obra', 'obra_proceso', array_sum($credito), 'Costos capitalizados a obras en proceso');

        // 2. Cada inmueble: en proceso, en inventario o vendido (escriturado)
        $costeo = Costeo::calcular($inmuebles, $hasta);
        $ventas = VentaInmueble::with('cobros')->whereIn('inmueble_id', $inmuebles->pluck('id'))->where('fecha_apartado', '<=', $hasta)->orderBy('id')->get();
        $escrituradas = $ventas->filter(fn ($v) => in_array($v->estatus, ['escriturada', 'entregada'], true) && $v->fecha_escritura && $v->fecha_escritura->toDateString() <= $hasta)->keyBy('inmueble_id');
        $salida = 0;
        foreach ($inmuebles as $i) {
            $c = $costeo[$i->id];
            $costo = round($c['total'] - ($c['por_categoria']['comision'] ?? 0), 2);
            $estado = isset($escrituradas[$i->id]) ? 'vendido' : self::estado($i, $p, $hasta);
            $poner("inv:{$i->id}", 'inventario', $estado === 'inventario' ? $costo : 0, "Inventario · {$i->clave}");
            $poner("cv:{$i->id}", 'costo_venta', $estado === 'vendido' ? $costo : 0, "Costo de venta · {$i->clave}");
            if ($estado !== 'proceso') $salida += $costo;
        }
        $poner('obra:salida', 'obra_proceso', -$salida, 'Traspaso de obras en proceso a inventario y costo de venta');

        // 3. Ventas: cobros, anticipos, ingreso al escriturar, comisión y cancelaciones
        foreach ($ventas as $v) {
            $cobrado = round($v->cobros->filter(fn ($c) => $c->fecha->toDateString() <= $hasta && (!$c->anulado_at || $c->anulado_at->toDateString() > $hasta))->sum('monto'), 2);
            $poner("bco:{$v->id}", 'bancos', $cobrado, "Cobros {$v->folio}");
            $escriturada = isset($escrituradas[$v->inmueble_id]) && $escrituradas[$v->inmueble_id]->id === $v->id;
            $cancelada = $v->estatus === 'cancelada' && ($f = self::fechaCancelacion($v)) && $f <= $hasta;
            $pen = $cancelada ? min((float) $v->penalizacion, $cobrado) : 0;
            $poner("ant:{$v->id}", 'anticipos', $escriturada ? 0 : -($cobrado - $pen), "Anticipos {$v->folio}");
            $poner("otr:{$v->id}", 'otros_ingresos', -$pen, "Penalización retenida {$v->folio}");
            $poner("vta:{$v->id}", 'ventas', $escriturada ? -(float) $v->precio_venta : 0, "Venta {$v->folio}");
            $poner("cli:{$v->id}", 'clientes', $escriturada ? (float) $v->precio_venta - $cobrado : 0, "Por cobrar {$v->folio}");
            $com = $escriturada ? (float) $v->comision_monto : 0;
            $poner("com:{$v->id}", 'comisiones', $com, "Comisión {$v->folio}");
            $poner("comacr:{$v->id}", 'acreedores', -$com, "Comisión por pagar {$v->folio}");
        }
        return [$obj, $txt];
    }

    /** proceso = se sigue construyendo o remodelando; inventario = listo para vender. */
    public static function estado(Inmueble $i, Proyecto $p, string $hasta): string
    {
        if ($p->modalidad === 'desarrollo_propio' && $i->m2_construccion > 0) {
            return $i->obra_terminada && $i->obra_terminada->toDateString() <= $hasta ? 'inventario' : 'proceso';
        }
        return in_array($i->estatus, ['adquisicion', 'en_obra'], true) ? 'proceso' : 'inventario';
    }

    private static function fechaCancelacion(VentaInmueble $v): ?string
    {
        $f = DB::table('inm_venta_historial')->where('venta_id', $v->id)->where('estatus_nuevo', 'cancelada')->max('created_at');
        return $f ? Carbon::parse($f)->toDateString() : $v->updated_at?->toDateString();
    }

    private static function folio(string $fecha): string
    {
        $f = Carbon::parse($fecha);
        $pre = 'P-' . $f->format('Ym') . '-';
        $max = DB::table('polizas_contables')->where('folio', 'like', $pre . '%')->pluck('folio')
            ->map(fn ($x) => (int) substr($x, strlen($pre)))->max() ?? 0;
        return $pre . str_pad($max + 1, 4, '0', STR_PAD_LEFT);
    }
}
