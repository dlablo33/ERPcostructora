<?php

namespace App\Console\Commands;

use App\Models\Inmueble;
use App\Models\InmuebleCosto;
use App\Models\Inversionista;
use App\Models\Remate;
use App\Models\RemateComparable;
use App\Models\RemateInversion;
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
                $remates = DB::table('remates')->where('notas', 'like', '%' . self::MARCA . '%')->pluck('id');
                $pasos = DB::table('remate_checklist')->whereIn('remate_id', $remates)->pluck('id');
                $tareasRem = DB::table('workflow_tasks')
                    ->where(fn ($q) => $q->where(fn ($q) => $q->where('clave', 'like', 'remates.audiencia:%')->orWhere('clave', 'like', 'remates.decidir:%'))
                        ->whereIn('record_id', $remates))
                    ->orWhere(fn ($q) => $q->where('clave', 'like', 'remates.paso_vencido:%')->whereIn('record_id', $pasos))->pluck('id');
                $this->borrarTareas($tareasRem);
                DB::table('remates')->whereIn('id', $remates)->delete();   // comparables, lista, historial, archivos e inversiones se van en cascada
                DB::table('inversionistas')->where('notas', 'like', '%' . self::MARCA . '%')
                    ->whereNotExists(fn ($q) => $q->from('remate_inversiones as ri')->whereColumn('ri.inversionista_id', 'inversionistas.id'))->delete();

                $inm = Inmueble::withTrashed()->whereIn('proyecto_id', $existentes)->pluck('id');
                DB::table('inmueble_costos')->whereIn('inmueble_id', $inm)->delete();
                DB::table('inmueble_historial')->whereIn('inmueble_id', $inm)->delete();
                DB::table('inmueble_archivos')->whereIn('inmueble_id', $inm)->delete();
                DB::table('inmuebles')->whereIn('id', $inm)->delete();
                DB::table('costos_directos')->whereIn('proyecto_id', $existentes)->where('observaciones', self::MARCA)->delete();
                DB::table('costos_indirectos')->whereIn('proyecto_id', $existentes)->where('observaciones', self::MARCA)->delete();
                $this->borrarTareas(DB::table('workflow_tasks')->where('clave', 'like', 'proyectos.%')->whereIn('record_id', $existentes)->pluck('id'));
                DB::table('proyectos')->whereIn('id', $existentes)->delete();
                $this->info("Datos de demostración eliminados ({$existentes->count()} proyectos, {$remates->count()} remates).");
            });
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
            $estimados = [
                // base, avalúo, adeudos, legal, remodelación, desalojo, mensual, meses, origen, riesgo, inversionistas [nombre, capital, %]
                'Casa Cumbres 3er Sector' => [1180000, 2280000, 30000, 80000, 380000, 0, 3000, 8, 'bancario', 'bajo', [['Grupo Patrimonial Norte', 600000, 30]]],
                'Departamento Del Valle' => [1850000, 3050000, 50000, 90000, 260000, 0, 4000, 7, 'bancario', 'bajo',
                    [['Grupo Patrimonial Norte', 1000000, 35], ['Laura Méndez Garza', 500000, 15]]],
                'Casa Anáhuac' => [700000, 1420000, 20000, 75000, 220000, 25000, 2000, 10, 'cesion_derechos', 'medio', [['Inversiones Sierra Madre', 400000, 40]]],
            ];
            $etapaDe = ['disponible' => 'en_venta', 'vendido' => 'vendida', 'en_obra' => 'remodelacion'];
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

                [$base, $aval, $adeu, $legal, $remod, $desal, $mens, $meses, $origen, $riesgo, $socios] = $estimados[$nombre];
                $etapa = $etapaDe[$est];
                $r = $this->remate([
                    'titulo' => $nombre, 'etapa' => $etapa, 'tipo_inmueble' => $inm->tipo, 'origen_remate' => $origen,
                    'fuente' => $origen === 'bancario' ? 'Cartera vencida Banco del Norte' : 'Despacho Treviño y Asociados',
                    'calle' => $calle, 'num_exterior' => $num, 'colonia' => $col, 'municipio' => $mun, 'estado' => 'Nuevo León',
                    'm2_terreno' => $m2t ?: null, 'm2_construccion' => $m2c, 'recamaras' => $rec, 'banos' => $ban,
                    'ocupacion' => 'desocupada', 'estado_legal' => $origen === 'bancario' ? 'adjudicada_banco' : 'en_cesion', 'riesgo_legal' => $riesgo,
                    'precio_base' => $base, 'valor_avaluo' => $aval, 'valor_mercado' => $lista, 'adeudos_estimados' => $adeu,
                    'costo_legal_estimado' => $legal, 'costo_remodelacion_estimado' => $remod, 'costo_desalojo_estimado' => $desal,
                    'costo_mensual_estimado' => $mens, 'meses_estimados' => $meses, 'oferta_presentada' => $adq, 'monto_adjudicacion' => $adq,
                    'fecha_deteccion' => date('Y-m-d', strtotime("$fecha -2 months")), 'fecha_adjudicacion' => $fecha,
                    'fecha_posesion' => $etapa !== 'remodelacion' ? date('Y-m-d', strtotime("$fecha +3 weeks")) : null,
                    'inmueble_id' => $inm->id, 'proyecto_id' => $p->id,
                ], $responsable, date('Y-m-d', strtotime("$fecha +1 month")));
                $hechos = $etapa === 'remodelacion' ? ['analisis', 'oferta', 'adjudicacion', 'posesion', 'cerraduras'] : ['analisis', 'oferta', 'legal', 'posesion'];
                $this->marcar($r, $hechos, $fecha);
                if ($etapa === 'remodelacion') {
                    DB::table('remate_checklist')->where('remate_id', $r->id)->where('clave', 'escritura')->update(['fecha_limite' => now()->subDays(6)->toDateString(),
                        'notas' => 'El notario espera la firma del cedente.']);
                }
                foreach ($socios as [$socio, $capital, $pct]) {
                    RemateInversion::create(['remate_id' => $r->id, 'inversionista_id' => $this->inversionista($socio)->id, 'capital' => $capital,
                        'participacion_pct' => $pct, 'fecha' => $fecha]);
                }
                $this->comparables($r, $lista, $m2c);
                $r->registrar('etapa', 'Datos de demostración.', 'oferta', 'adquirida');
                $r->registrar('etapa', 'Datos de demostración.', 'adquirida', $etapa);
            }

            // ---------------------------------------------------------- embudo de oportunidades (sin comprar aún)
            $hoy = now();
            $oportunidades = [
                ['Casa Mitras Centro', 'detectada', 'bancario', 'Cartera vencida Banco del Norte', 'Calle Rayón', '1840', 'Mitras Centro', 'Monterrey', 180, 160, 3, 2,
                    'desconocido', 'adjudicada_banco', 'medio', 980000, 1650000, 1750000, 25000, 70000, 180000, 0, 2500, 7, null, 10, [], []],
                ['Departamento Contry', 'detectada', 'particular', 'Anuncio en portal inmobiliario', 'Av. Revolución', '3010', 'Contry', 'Monterrey', 0, 95, 2, 2,
                    'desocupada', 'escriturada', 'bajo', 1150000, 1480000, 1590000, 15000, 45000, 90000, 0, 2500, 5, null, 2, [], []],
                ['Casa Linda Vista', 'analisis', 'judicial', 'Edicto del Juzgado Tercero Civil', 'Calle Bronce', '422', 'Linda Vista', 'Guadalupe', 150, 140, 3, 2,
                    'ocupada_deudor', 'sentencia', 'alto', 640000, 1220000, 1380000, 35000, 95000, 210000, 60000, 2000, 12, null, 5, ['cert_gravamen', 'expediente', 'visita'], [1290000, 1350000, 1420000]],
                ['Casa Puerta de Hierro', 'analisis', 'institucional', 'Subasta de vivienda recuperada Infonavit', 'Puerta del Sol', '118', 'Puerta de Hierro', 'Monterrey', 120, 110, 3, 1.5,
                    'desocupada', 'adjudicada_banco', 'bajo', 720000, 1180000, 1250000, 18000, 45000, 160000, 0, 1500, 6, null, 3, ['cert_gravamen', 'expediente', 'visita', 'adeudos', 'avaluo'], [1210000, 1260000, 1300000]],
                ['Casa Sendero Escobedo', 'oferta', 'bancario', 'Cartera vencida Banco Regional', 'Sendero de las Flores', '905', 'Sendero', 'General Escobedo', 140, 125, 3, 2,
                    'desocupada', 'adjudicada_banco', 'bajo', 690000, 1250000, 1360000, 22000, 60000, 170000, 0, 1800, 7, $hoy->copy()->addDays(2)->setTime(10, 0), 6,
                    ['cert_gravamen', 'expediente', 'visita', 'adeudos', 'avaluo', 'comparables', 'garantia'], [1320000, 1370000, 1395000]],
            ];
            foreach ($oportunidades as [$titulo, $etapa, $origen, $fuente, $calle, $num, $col, $mun, $m2t, $m2c, $rec, $ban, $ocup, $legalEdo, $riesgo,
                     $base, $aval, $mercado, $adeu, $legal, $remod, $desal, $mens, $meses, $subasta, $dias, $hechos, $comps]) {
                $r = $this->remate([
                    'titulo' => $titulo, 'etapa' => $etapa, 'tipo_inmueble' => $m2t ? 'casa' : 'departamento', 'origen_remate' => $origen, 'fuente' => $fuente,
                    'expediente' => $origen === 'judicial' ? '1184/2025' : null, 'juzgado' => $origen === 'judicial' ? 'Juzgado Tercero de lo Civil, Guadalupe' : null,
                    'calle' => $calle, 'num_exterior' => $num, 'colonia' => $col, 'municipio' => $mun, 'estado' => 'Nuevo León',
                    'm2_terreno' => $m2t ?: null, 'm2_construccion' => $m2c, 'recamaras' => $rec, 'banos' => $ban,
                    'ocupacion' => $ocup, 'estado_legal' => $legalEdo, 'riesgo_legal' => $riesgo,
                    'notas_legales' => $riesgo === 'alto' ? 'Ocupada por el demandado. Habrá que promover la posesión con actuario; estimar 3 a 5 meses.' : null,
                    'precio_base' => $base, 'valor_avaluo' => $aval, 'valor_mercado' => $mercado, 'adeudos_estimados' => $adeu,
                    'costo_legal_estimado' => $legal, 'costo_remodelacion_estimado' => $remod, 'costo_desalojo_estimado' => $desal,
                    'costo_mensual_estimado' => $mens, 'meses_estimados' => $meses, 'fecha_subasta' => $subasta,
                    'oferta_presentada' => $etapa === 'oferta' ? 760000 : null,
                    'fecha_deteccion' => $hoy->copy()->subDays($dias + 7)->toDateString(),
                ], $responsable, $hoy->copy()->subDays($dias));
                $this->marcar($r, $hechos, $hoy->copy()->subDays($dias)->toDateString());
                foreach ($comps as $i => $precio) {
                    RemateComparable::create(['remate_id' => $r->id, 'descripcion' => "Casa similar en $col (" . ($i + 1) . ')',
                        'm2_construccion' => $m2c + ($i - 1) * 8, 'precio' => $precio, 'fuente' => 'Portal inmobiliario', 'fecha' => $hoy->copy()->subDays(20 + $i * 5)->toDateString()]);
                }
                if ($etapa !== 'detectada') $r->registrar('etapa', 'Datos de demostración.', 'detectada', $etapa);
            }

            $descartadas = [
                ['Casa Valle Oriente', 'judicial', 'San Pedro Garza García', 'Valle Oriente', 210, 3150000, 4200000, 'Se perdió la subasta: se adjudicó en $3,620,000, arriba de nuestra oferta máxima de $3,240,000.'],
                ['Casa Santa Catarina Centro', 'cesion_derechos', 'Santa Catarina', 'Centro', 130, 450000, 980000, 'Riesgo legal alto: invadida y con juicio de nulidad del crédito. No se oferta.'],
            ];
            foreach ($descartadas as [$titulo, $origen, $mun, $col, $m2c, $base, $mercado, $motivo]) {
                $r = $this->remate([
                    'titulo' => $titulo, 'etapa' => 'descartada', 'tipo_inmueble' => 'casa', 'origen_remate' => $origen, 'colonia' => $col, 'municipio' => $mun,
                    'estado' => 'Nuevo León', 'm2_construccion' => $m2c, 'ocupacion' => $origen === 'judicial' ? 'desocupada' : 'ocupada_terceros',
                    'riesgo_legal' => $origen === 'judicial' ? 'medio' : 'alto', 'precio_base' => $base, 'valor_mercado' => $mercado, 'valor_avaluo' => $mercado * 0.95,
                    'costo_legal_estimado' => 90000, 'costo_remodelacion_estimado' => $m2c * 1800, 'costo_mensual_estimado' => 3000,
                    'motivo_descarte' => $motivo, 'fecha_deteccion' => $hoy->copy()->subDays(60)->toDateString(),
                ], $responsable, $hoy->copy()->subDays(25));
                $this->marcar($r, ['cert_gravamen', 'expediente', 'visita'], $hoy->copy()->subDays(40)->toDateString());
                $r->registrar('etapa', $motivo, 'oferta', 'descartada');
            }
        });

        $this->info('Datos de demostración creados: Fraccionamiento Valle Alto (20 lotes), 3 casas de remate y 7 oportunidades en el embudo.');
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

    private function remate(array $d, $responsable, $desde): Remate
    {
        $pre = 'RMT-' . now()->year . '-';
        $max = Remate::withTrashed()->where('folio', 'like', $pre . '%')->pluck('folio')->map(fn ($f) => (int) substr($f, strlen($pre)))->max() ?? 0;
        $r = Remate::create($d + [
            'folio' => $pre . str_pad($max + 1, 3, '0', STR_PAD_LEFT), 'etapa_desde' => $desde, 'responsable_id' => $responsable,
            'notas' => 'Datos de demostración. ' . self::MARCA,
            'created_by' => DB::table('users')->where('rol', 'Administrador')->where('estatus', 'Activo')->orderBy('id')->value('id'),
        ]);
        $r->oferta_maxima = \App\Services\Remates\Calculadora::calcular($r)['oferta_maxima'];
        $r->saveQuietly();
        $r->crearChecklist();
        $r->registrar('creado', 'Datos de demostración.', null, 'detectada');
        return $r;
    }

    /** Marca como hechos los pasos de esos grupos o claves. */
    private function marcar(Remate $r, array $grupos, string $fecha): void
    {
        DB::table('remate_checklist')->where('remate_id', $r->id)
            ->where(fn ($q) => $q->whereIn('grupo', $grupos)->orWhereIn('clave', $grupos))
            ->update(['completado_at' => $fecha . ' 12:00:00', 'completado_por' => $r->responsable_id]);
    }

    private function comparables(Remate $r, float $precio, float $m2): void
    {
        foreach ([0.96, 1.0, 1.05] as $i => $f) {
            RemateComparable::create(['remate_id' => $r->id, 'descripcion' => "Comparable en {$r->colonia} (" . ($i + 1) . ')',
                'm2_construccion' => $m2 + ($i - 1) * 10, 'precio' => round($precio * $f, -4), 'fuente' => 'Portal inmobiliario']);
        }
    }

    private function inversionista(string $nombre): Inversionista
    {
        return Inversionista::firstOrCreate(['nombre' => $nombre], [
            'telefono' => '81 ' . rand(1000, 9999) . ' ' . rand(1000, 9999), 'notas' => 'Datos de demostración. ' . self::MARCA,
        ]);
    }

    private function borrarTareas($ids): void
    {
        DB::table('workflow_logs')->whereIn('workflow_task_id', $ids)->delete();
        DB::table('notifications')->where('url', 'like', '/tareas?ver=%')->get(['id', 'url'])
            ->filter(fn ($n) => $ids->contains((int) substr($n->url, strlen('/tareas?ver='))))
            ->each(fn ($n) => DB::table('notifications')->where('id', $n->id)->delete());
        DB::table('workflow_tasks')->whereIn('id', $ids)->delete();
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
