<?php

namespace App\Console\Commands;

use App\Models\Inmueble;
use App\Models\InmuebleCosto;
use App\Models\Proyecto;
use App\Services\Tareas\Tareas;
use App\Support\Giro;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Datos de demostración del giro inmobiliario: un fraccionamiento con lotes y dos casas de remate, con
 * costos de obra en los proyectos para ver el reparto. Todo queda marcado con [DEMO-INMOBILIARIO] y se
 * quita con --borrar.
 */
class InmueblesDemo extends Command
{
    protected $signature = 'inmuebles:demo {--borrar : Elimina los datos de demostración}';
    protected $description = 'Crea (o borra) datos de demostración de remates y desarrollos con lotes';

    private const MARCA = '[DEMO-INMOBILIARIO]';

    public function handle(): int
    {
        Tareas::$silencioso = true;
        $existentes = Proyecto::withTrashed()->where('descripcion', 'like', '%' . self::MARCA . '%')->pluck('id');

        if ($this->option('borrar')) {
            DB::transaction(function () use ($existentes) {
                $inm = Inmueble::withTrashed()->whereIn('proyecto_id', $existentes)->pluck('id');
                DB::table('inmueble_costos')->whereIn('inmueble_id', $inm)->delete();
                DB::table('inmueble_historial')->whereIn('inmueble_id', $inm)->delete();
                DB::table('inmueble_archivos')->whereIn('inmueble_id', $inm)->delete();
                DB::table('inmuebles')->whereIn('id', $inm)->delete();
                DB::table('costos_directos')->whereIn('proyecto_id', $existentes)->where('observaciones', self::MARCA)->delete();
                DB::table('costos_indirectos')->whereIn('proyecto_id', $existentes)->where('observaciones', self::MARCA)->delete();
                $tareas = DB::table('workflow_tasks')->where('clave', 'like', 'proyectos.%')->whereIn('record_id', $existentes)->pluck('id');
                DB::table('workflow_logs')->whereIn('workflow_task_id', $tareas)->delete();
                DB::table('notifications')->where('url', 'like', '/tareas?ver=%')->get(['id', 'url'])
                    ->filter(fn ($n) => $tareas->contains((int) substr($n->url, strlen('/tareas?ver='))))
                    ->each(fn ($n) => DB::table('notifications')->where('id', $n->id)->delete());
                DB::table('workflow_tasks')->whereIn('id', $tareas)->delete();
                DB::table('proyectos')->whereIn('id', $existentes)->delete();
            });
            $this->info("Datos de demostración eliminados ({$existentes->count()} proyectos).");
            return self::SUCCESS;
        }
        if ($existentes->isNotEmpty()) {
            $this->warn('Ya existen datos de demostración. Usa --borrar primero si quieres regenerarlos.');
            return self::FAILURE;
        }

        Giro::guardar(array_unique(array_merge(Giro::activos(), ['remates', 'desarrolladora'])));
        $unidad = fn ($clave) => DB::table('cat_unidades_negocio')->where('clave', $clave)->value('cat_unidad_negocio_id');
        $empresa = DB::table('company_info')->first(['razon_social', 'rfc']);
        $responsable = DB::table('users')->where('estatus', 'Activo')->where('rol', 'PM')->value('id');

        DB::transaction(function () use ($unidad, $empresa, $responsable) {
            // ---------------------------------------------------------- fraccionamiento
            $fracc = $this->proyecto('Fraccionamiento Valle Alto', 'desarrollo_propio', 'desarrollo_habitacional', $unidad('DESINM'),
                'García, NL', 21500000, '2026-03-01', '2027-12-15', $empresa, $responsable);
            $this->costoDirecto($fracc, 'subcontratos', 'Compra del terreno (3.2 ha) y escrituración', 6800000, '2026-02-10');
            $this->costoDirecto($fracc, 'subcontratos', 'Urbanización: terracerías, calles y redes', 4350000, '2026-04-15');
            $this->costoDirecto($fracc, 'materiales', 'Materiales de construcción de viviendas (avance)', 3980000, '2026-07-20');
            $this->costoDirecto($fracc, 'mano_obra', 'Mano de obra de viviendas (avance)', 2150000, '2026-08-30');
            $this->costoIndirecto($fracc, 'Licencias, factibilidades y proyecto ejecutivo', 620000, '2026-03-10');

            $plan = ['A' => [12, 120, 92, 'Encino', 1690000], 'B' => [8, 140, 110, 'Roble', 1980000]];
            $estatusA = [1 => 'escriturado', 2 => 'vendido', 3 => 'vendido', 4 => 'vendido', 5 => 'apartado', 6 => 'apartado', 7 => 'en_obra', 8 => 'en_obra', 9 => 'en_obra'];
            foreach ($plan as $mz => [$n, $m2t, $m2c, $proto, $precio]) {
                for ($l = 1; $l <= $n; $l++) {
                    $est = $mz === 'A' ? ($estatusA[$l] ?? 'disponible') : ($l === 8 ? 'bloqueado' : ($l <= 2 ? 'apartado' : 'disponible'));
                    $esquina = in_array($l, [1, $n], true);
                    $inm = Inmueble::create([
                        'proyecto_id' => $fracc->id, 'clave' => "{$fracc->codigo}-M{$mz}-L" . str_pad($l, 2, '0', STR_PAD_LEFT),
                        'tipo' => 'casa', 'origen' => 'desarrollo', 'estatus' => $est, 'manzana' => $mz, 'lote' => (string) $l,
                        'prototipo' => $proto, 'm2_terreno' => $m2t + ($esquina ? 18 : 0), 'm2_construccion' => $m2c,
                        'recamaras' => $mz === 'A' ? 3 : 3, 'banos' => $mz === 'A' ? 2 : 2.5, 'estacionamientos' => 2, 'niveles' => 2,
                        'calle' => $mz === 'A' ? 'Av. Valle Alto' : 'Calle Roble', 'num_exterior' => (string) (100 + $l), 'colonia' => 'Valle Alto',
                        'municipio' => 'García', 'estado' => 'Nuevo León', 'codigo_postal' => '66000',
                        'precio_lista' => $precio + ($esquina ? 90000 : 0),
                        'precio_venta' => in_array($est, ['vendido', 'escriturado'], true) ? $precio - 25000 : null,
                        'descripcion' => "Casa modelo $proto en dos niveles." . ($esquina ? ' Lote en esquina.' : ''),
                    ]);
                    $inm->registrar('creado', 'Datos de demostración.', null, $est);
                }
            }

            // ---------------------------------------------------------- remates
            $remates = [
                ['Remodelación Casa Cumbres', 'Casa Cumbres 3er Sector', 'Paseo de los Leones', '2814', 'Cumbres 3er Sector', 'Monterrey',
                    1250000, '2026-06-12', 'disponible', 2350000, null, 160, 185, 3, 2.5,
                    [['legal', 'Honorarios de abogado: adjudicación y escrituración', 85000], ['impuestos', 'ISAI y derechos de registro', 46000],
                        ['adeudos', 'Predial y agua atrasados', 31500], ['mantenimiento', 'Cerrajería, limpieza y vigilancia', 12800]],
                    [['materiales', 'Remodelación: pisos, cocina y baños', 268000], ['mano_obra', 'Mano de obra remodelación', 142000]]],
                ['Remodelación Depto Del Valle', 'Departamento Del Valle', 'Río Missouri', '455-B', 'Del Valle', 'San Pedro Garza García',
                    1980000, '2026-02-20', 'vendido', 3150000, 3080000, 0, 118, 2, 2,
                    [['legal', 'Honorarios legales y notaría', 96000], ['impuestos', 'ISAI y registro', 72000], ['adeudos', 'Cuotas de mantenimiento atrasadas', 54000],
                        ['comision', 'Comisión de venta 3%', 92400]],
                    [['materiales', 'Acabados y carpintería', 185000], ['mano_obra', 'Pintura e instalaciones', 96000]]],
                ['Remodelación Casa Anáhuac', 'Casa Anáhuac', 'Av. Las Torres', '1203', 'Anáhuac', 'San Nicolás de los Garza',
                    780000, '2026-10-05', 'en_obra', 1490000, null, 140, 150, 3, 2,
                    [['legal', 'Cesión de derechos y juicio', 68000], ['adeudos', 'Predial atrasado', 18500]],
                    [['materiales', 'Impermeabilización y fachada (avance)', 76000]]],
            ];
            foreach ($remates as [$nombreP, $nombre, $calle, $num, $col, $mun, $adq, $fecha, $est, $lista, $venta, $m2t, $m2c, $rec, $ban, $propios, $obra]) {
                $p = $this->proyecto($nombreP, 'remodelacion_remate', 'remodelacion', $unidad('REMATE'), "$mun, NL",
                    array_sum(array_column($obra, 2)) + 60000, $fecha, date('Y-m-d', strtotime("$fecha +4 months")), $empresa, $responsable);
                foreach ($obra as [$catg, $concepto, $monto]) $this->costoDirecto($p, $catg, $concepto, $monto, date('Y-m-d', strtotime("$fecha +1 month")));
                $inm = Inmueble::create([
                    'proyecto_id' => $p->id, 'clave' => 'REM-' . substr($fecha, 0, 4) . '-' . str_pad($p->id, 3, '0', STR_PAD_LEFT),
                    'nombre' => $nombre, 'tipo' => $m2t ? 'casa' : 'departamento', 'origen' => 'remate', 'estatus' => $est,
                    'calle' => $calle, 'num_exterior' => $num, 'colonia' => $col, 'municipio' => $mun, 'estado' => 'Nuevo León',
                    'm2_terreno' => $m2t ?: null, 'm2_construccion' => $m2c, 'recamaras' => $rec, 'banos' => $ban, 'estacionamientos' => 2,
                    'costo_adquisicion' => $adq, 'fecha_adquisicion' => $fecha, 'valor_avaluo' => round($lista * 0.97, -3),
                    'precio_lista' => $lista, 'precio_venta' => $venta,
                    'descripcion' => 'Adquirida en remate bancario. Datos de demostración.',
                ]);
                foreach ($propios as [$catg, $concepto, $monto]) {
                    InmuebleCosto::create(['inmueble_id' => $inm->id, 'categoria' => $catg, 'concepto' => $concepto, 'monto' => $monto, 'fecha' => $fecha]);
                }
                $inm->registrar('creado', 'Datos de demostración.', null, $est);
            }
        });

        $this->info('Datos de demostración creados: Fraccionamiento Valle Alto (20 lotes) y 3 casas de remate.');
        return self::SUCCESS;
    }

    private function proyecto(string $nombre, string $modalidad, string $tipo, $unidad, string $ubicacion, float $presupuesto,
                              string $inicio, string $fin, $empresa, $responsable): Proyecto
    {
        $prefijo = 'PRO-' . now()->year . '-';
        $max = Proyecto::withTrashed()->where('codigo', 'like', $prefijo . '%')->pluck('codigo')
            ->map(fn ($c) => preg_match('/^\d+$/', substr($c, strlen($prefijo))) ? (int) substr($c, strlen($prefijo)) : 0)->max() ?? 0;
        return Proyecto::create([
            'codigo' => $prefijo . str_pad($max + 1, 3, '0', STR_PAD_LEFT), 'nombre' => $nombre, 'modalidad' => $modalidad,
            'tipo_proyecto' => $tipo, 'prioridad' => 'media', 'unidad_negocio_id' => $unidad, 'ubicacion' => $ubicacion,
            'fecha_inicio' => $inicio, 'fecha_fin' => $fin, 'estado' => 'en_curso', 'status' => 'activo', 'moneda' => 'MXN', 'tipo_cambio' => 1,
            'cliente_nombre' => $empresa->razon_social ?? 'Empresa', 'cliente_rfc' => $empresa->rfc ?? null,
            'presupuesto_total' => $presupuesto, 'responsable_id' => $responsable,
            'created_by' => DB::table('users')->where('rol', 'Administrador')->where('estatus', 'Activo')->orderBy('id')->value('id'),
            'descripcion' => self::MARCA . ' Proyecto de demostración del giro inmobiliario.',
        ]);
    }

    private function costoDirecto(Proyecto $p, string $categoria, string $concepto, float $monto, string $fecha): void
    {
        DB::table('costos_directos')->insert([
            'proyecto_id' => $p->id, 'categoria' => $categoria, 'concepto' => $concepto, 'fecha' => $fecha, 'cantidad' => 1,
            'precio_unitario' => $monto, 'subtotal' => $monto, 'iva' => round($monto * 0.16, 2), 'total' => round($monto * 1.16, 2),
            'estatus_pago' => 'pagado', 'observaciones' => self::MARCA, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function costoIndirecto(Proyecto $p, string $concepto, float $monto, string $fecha): void
    {
        DB::table('costos_indirectos')->insert([
            'proyecto_id' => $p->id, 'categoria' => 'administracion', 'concepto' => $concepto, 'fecha' => $fecha,
            'subtotal' => $monto, 'iva' => round($monto * 0.16, 2), 'total' => round($monto * 1.16, 2),
            'estatus_pago' => 'pagado', 'observaciones' => self::MARCA, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }
}
