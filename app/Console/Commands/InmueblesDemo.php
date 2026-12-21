<?php

namespace App\Console\Commands;

use App\Models\Desarrollo;
use App\Models\Inmueble;
use App\Models\Prototipo;
use App\Services\Desarrollos\Obra;
use App\Models\InmuebleCosto;
use App\Models\Comprador;
use App\Models\VentaCobro;
use App\Models\VentaDocumento;
use App\Models\VentaInmueble;
use App\Models\VentaPlanPago;
use App\Models\VentaPostventa;
use App\Models\Inversionista;
use App\Models\Remate;
use App\Models\RemateComparable;
use App\Models\RemateInversion;
use App\Models\Proyecto;
use App\Services\Tareas\Tareas;
use App\Support\Giro;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Datos de demostración del giro inmobiliario: un fraccionamiento con lotes y dos casas de remate, con
 * costos de obra en los proyectos para ver el reparto. Todo queda marcado con [DEMO-INMOBILIARIO] y se
 * quita con --borrar.
 */
class InmueblesDemo extends Command
{
    protected $signature = 'inmuebles:demo {--borrar : Elimina los datos de demostración} {--modelos : Solo pone el modelo 3D de muestra a los prototipos demo que no tienen}';
    protected $description = 'Crea (o borra) datos de demostración de remates y desarrollos con lotes';

    private const MARCA = '[DEMO-INMOBILIARIO]';
    /** Casa de muestra (GLB, 2 niveles, techo a dos aguas) para la vista 3D del prototipo Encino. */
    private const MODELO_DEMO = 'database/demo/casa-muestra.glb';

    public function handle(): int
    {
        Tareas::$silencioso = true;
        $existentes = Proyecto::withTrashed()->where('descripcion', 'like', '%' . self::MARCA . '%')->pluck('id');

        if ($this->option('modelos')) {
            $n = 0;
            foreach (Prototipo::whereIn('proyecto_id', $existentes)->where('nombre', 'Encino')->whereNull('modelo_ruta')->get() as $proto) $n += $this->modeloDemo($proto);
            $this->info("Modelo 3D de muestra puesto en $n prototipo(s).");
            return self::SUCCESS;
        }
        if ($this->option('borrar')) {
            DB::transaction(function () use ($existentes) {
                $inmDemo = Inmueble::withTrashed()->whereIn('proyecto_id', $existentes)->pluck('id');
                $ventas = DB::table('inm_ventas')->whereIn('inmueble_id', $inmDemo)->pluck('id');
                $this->borrarTareas(DB::table('workflow_tasks')->where('clave', 'like', 'ventas_inm.%')->whereIn('record_id', $ventas)->pluck('id'));
                DB::table('depositos')->whereIn('id', DB::table('inm_venta_cobros')->whereIn('venta_id', $ventas)->whereNotNull('deposito_id')->pluck('deposito_id'))
                    ->where('estatus', 'pendiente')->update(['deleted_at' => now()]);
                DB::table('programacion_pagos')->whereIn('id', DB::table('inm_ventas')->whereIn('id', $ventas)->whereNotNull('comision_programacion_id')->pluck('comision_programacion_id'))
                    ->whereIn('estatus', ['Programado', 'Pendiente'])->update(['deleted_at' => now()]);
                foreach ($ventas as $v) Storage::disk('local')->deleteDirectory("ventas_inmuebles/$v");
                DB::table('inm_ventas')->whereIn('id', $ventas)->delete();   // plan, cobros, documentos, historial y postventa en cascada
                DB::table('compradores')->where('notas', 'like', '%' . self::MARCA . '%')
                    ->whereNotExists(fn ($q) => $q->from('inm_ventas as v')->whereColumn('v.comprador_id', 'compradores.id'))->delete();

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
                $desarrollos = DB::table('desarrollos')->whereIn('proyecto_id', $existentes)->pluck('id');
                $tramites = DB::table('desarrollo_tramites')->whereIn('desarrollo_id', $desarrollos)->pluck('id');
                $this->borrarTareas(DB::table('workflow_tasks')->where(fn ($q) => $q->where('clave', 'like', 'desarrollos.tramite:%')->whereIn('record_id', $tramites))
                    ->orWhere(fn ($q) => $q->where('clave', 'like', 'desarrollos.obra_detenida:%')->whereIn('record_id', $inm))->pluck('id'));
                DB::table('desarrollo_tramites')->whereIn('id', $tramites)->delete();
                DB::table('desarrollos')->whereIn('id', $desarrollos)->delete();
                foreach ($existentes as $pid) Storage::disk('local')->deleteDirectory("desarrollos/$pid");
                DB::table('inm_prototipos')->whereIn('proyecto_id', $existentes)->delete();
                DB::table('inm_obra_avance')->whereIn('inmueble_id', $inm)->delete();
                DB::table('inmueble_costos')->whereIn('inmueble_id', $inm)->delete();
                DB::table('inmueble_historial')->whereIn('inmueble_id', $inm)->delete();
                DB::table('inmueble_archivos')->whereIn('inmueble_id', $inm)->delete();
                DB::table('inmuebles')->whereIn('id', $inm)->delete();
                DB::table('costos_directos')->whereIn('proyecto_id', $existentes)->where('observaciones', self::MARCA)->delete();
                DB::table('costos_indirectos')->whereIn('proyecto_id', $existentes)->where('observaciones', self::MARCA)->delete();
                $this->borrarTareas(DB::table('workflow_tasks')->where('clave', 'like', 'proyectos.%')->whereIn('record_id', $existentes)->pluck('id'));
                DB::table('proyectos')->whereIn('id', $existentes)->delete();
                $this->info("Datos de demostración eliminados ({$existentes->count()} proyectos, {$remates->count()} remates, {$ventas->count()} ventas).");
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
            $this->costoDirecto($fracc, 'subcontratos', 'Compra del terreno (3.2 ha) y escrituración', 6800000, '2026-02-10', 'terreno');
            $this->costoDirecto($fracc, 'subcontratos', 'Urbanización: terracerías, calles y redes', 4350000, '2026-04-15', 'urbanizacion');
            $this->costoDirecto($fracc, 'materiales', 'Materiales de construcción de viviendas (avance)', 5980000, '2026-07-20', 'vivienda');
            $this->costoDirecto($fracc, 'mano_obra', 'Mano de obra de viviendas (avance)', 3950000, '2026-08-30', 'vivienda');
            $this->costoIndirecto($fracc, 'Licencias, factibilidades y proyecto ejecutivo', 620000, '2026-03-10', 'urbanizacion');
            $this->costoDirecto($fracc, 'maquinaria', 'Renta de retroexcavadora (noviembre)', 86000, '2026-11-20');
            $this->costoIndirecto($fracc, 'Vigilancia del fraccionamiento (noviembre)', 42000, '2026-11-30');

            $plan = ['A' => [12, 120, 92, 'Encino', 1690000], 'B' => [8, 140, 110, 'Roble', 1980000]];
            $estatusA = [1 => 'escriturado', 2 => 'vendido', 3 => 'vendido', 4 => 'vendido', 5 => 'apartado', 6 => 'apartado', 7 => 'en_obra', 8 => 'en_obra', 9 => 'en_obra'];
            foreach ($plan as $mz => [$n, $m2t, $m2c, $proto, $precio]) {
                for ($l = 1; $l <= $n; $l++) {
                    $est = $mz === 'A' ? ($estatusA[$l] ?? 'disponible') : ($l === 8 ? 'bloqueado' : ($l <= 2 ? 'apartado' : ($l <= 4 ? 'en_obra' : 'disponible')));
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

            $this->desarrolloDemo($fracc, $responsable);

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

            // ---------------------------------------------------------- ventas y prospectos
            $this->ventasDemo($fracc, $responsable);
        });

        $this->info('Datos de demostración creados: Fraccionamiento Valle Alto (30 lotes, 2 prototipos, 15 trámites), 3 casas de remate, 7 oportunidades en el embudo, 9 ventas y 5 prospectos.');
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

    /** Terreno, trámites, prototipos, manzana C de lotes solos y avance de obra del fraccionamiento. */
    private function desarrolloDemo(Proyecto $fracc, $responsable): void
    {
        $hoy = $this->hoy();
        $des = Desarrollo::create([
            'proyecto_id' => $fracc->id, 'nombre_comercial' => 'Residencial Valle Alto', 'ubicacion' => 'Carretera a Villa de García km 4, García, NL',
            'superficie_total' => 32000, 'superficie_vendible' => 19500, 'area_vialidades' => 8100, 'area_donacion' => 2900, 'area_verde' => 1500,
            'precio_terreno' => 6800000, 'fecha_compra_terreno' => '2026-02-10', 'uso_suelo' => 'Habitacional unifamiliar H3', 'densidad' => 42,
            'viviendas_autorizadas' => 128, 'clave_catastral' => '18-031-004', 'inicio_ventas' => '2026-03-15',
            'notas' => 'Primera etapa: manzanas A, B y C. ' . self::MARCA,
        ]);
        $des->crearTramites();
        // [estatus, fecha límite o resolución (días desde hoy), vigencia, costo, folio]
        $estado = [
            'titulo' => ['aprobado', -300, null, 18500, 'RPP-2026-11873'], 'predial' => ['aprobado', -290, null, 32400, null],
            'topografia' => ['aprobado', -280, null, 45000, null], 'uso_suelo' => ['aprobado', -260, null, 12800, 'DU/USO/0412/2026'],
            'mecanica_suelos' => ['aprobado', -250, null, 68000, null], 'agua' => ['aprobado', -230, null, 185000, 'SADM-FAC-2026-221'],
            'electrica' => ['aprobado', -225, null, 0, 'CFE-OF-77821'], 'impacto_ambiental' => ['aprobado', -210, null, 54000, 'SMA-MIA-2026-093'],
            'impacto_vial' => ['no_aplica', null, null, null, null], 'proyecto_urbano' => ['aprobado', -190, null, 96000, 'DU/LOT/0219/2026'],
            'lic_urbanizacion' => ['aprobado', -170, 200, 142000, 'DU/LU/0087/2026'], 'lic_construccion' => ['en_tramite', -4, null, 88000, 'DU/LC/0311/2026'],
            'ventas' => ['aprobado', -150, null, 25000, 'DU/AV/0044/2026'], 'donacion' => ['pendiente', 45, null, null, null],
            'municipalizacion' => ['pendiente', null, null, null, null],
        ];
        foreach ($des->tramites()->get() as $t) {
            [$est, $dias, $vig, $costo, $folio] = $estado[$t->clave] ?? ['pendiente', null, null, null, null];
            $fecha = $dias === null ? null : $hoy->copy()->addDays($dias)->toDateString();
            $t->update([
                'estatus' => $est, 'costo' => $costo, 'folio_oficio' => $folio, 'responsable_id' => $responsable,
                'fecha_solicitud' => $dias !== null ? $hoy->copy()->addDays(min($dias, 0) - 40)->toDateString() : null,
                'fecha_resolucion' => $est === 'aprobado' ? $fecha : null, 'fecha_limite' => $est === 'aprobado' ? null : $fecha,
                'vigencia_hasta' => $vig ? $hoy->copy()->addDays($vig)->toDateString() : null,
                'notas' => $t->clave === 'lic_construccion' ? 'Segunda etapa (manzana B): el municipio pidió corregir planos estructurales.' : null,
            ]);
        }
        if ($pdf = $this->pdfDemo('Licencia de urbanizacion DU/LU/0087/2026 - Residencial Valle Alto')) {
            $ruta = "desarrollos/{$fracc->id}/licencia_urbanizacion.pdf";
            Storage::disk('local')->put($ruta, $pdf);
            $des->tramites()->where('clave', 'lic_urbanizacion')->update(['archivo_ruta' => $ruta, 'archivo_nombre' => 'Licencia de urbanizacion.pdf']);
        }

        $protos = [
            'Encino' => Prototipo::create(['proyecto_id' => $fracc->id, 'nombre' => 'Encino', 'm2_construccion' => 92, 'm2_terreno_min' => 120, 'recamaras' => 3, 'banos' => 2,
                'niveles' => 2, 'estacionamientos' => 2, 'costo_m2' => 9800, 'dias_obra' => 150, 'precio_base' => 1690000, 'color' => '#0891b2',
                'descripcion' => 'Dos niveles, sala-comedor, cocina abierta, 3 recámaras y 2 baños completos.']),
            'Roble' => Prototipo::create(['proyecto_id' => $fracc->id, 'nombre' => 'Roble', 'm2_construccion' => 110, 'm2_terreno_min' => 140, 'recamaras' => 3, 'banos' => 2.5,
                'niveles' => 2, 'estacionamientos' => 2, 'costo_m2' => 10200, 'dias_obra' => 170, 'precio_base' => 1980000, 'color' => '#7c3aed',
                'descripcion' => 'Dos niveles, estudio en planta baja, recámara principal con vestidor y medio baño de visitas.']),
        ];
        $this->modeloDemo($protos['Encino']);
        foreach ($protos as $nombre => $proto) {
            Inmueble::where('proyecto_id', $fracc->id)->where('prototipo', $nombre)->update(['prototipo_id' => $proto->id]);
        }

        // Manzana C: lotes solos (sin vivienda) para venta de terreno
        for ($l = 1; $l <= 10; $l++) {
            $inm = Inmueble::create([
                'proyecto_id' => $fracc->id, 'clave' => "{$fracc->codigo}-MC-L" . str_pad($l, 2, '0', STR_PAD_LEFT), 'tipo' => 'lote', 'origen' => 'desarrollo',
                'estatus' => $l === 10 ? 'bloqueado' : 'disponible', 'manzana' => 'C', 'lote' => (string) $l, 'm2_terreno' => 160 + ($l === 1 ? 24 : 0),
                'calle' => 'Calle Nogal', 'num_exterior' => (string) (200 + $l), 'colonia' => 'Valle Alto', 'municipio' => 'García', 'estado' => 'Nuevo León',
                'codigo_postal' => '66000', 'precio_lista' => 690000 + ($l === 1 ? 95000 : 0),
                'descripcion' => 'Lote habitacional urbanizado.' . ($l === 10 ? ' Reservado para caseta de vigilancia.' : ''),
            ]);
            $inm->registrar('creado', 'Datos de demostración.', null, $inm->estatus);
        }

        // Avance de obra por vivienda: [manzana, lote, % total aproximado, días desde el último avance]
        $avances = [['A', 1, 100, 200], ['A', 2, 100, 150], ['A', 3, 100, 120], ['A', 4, 100, 95], ['A', 5, 100, 70], ['A', 6, 100, 60],
            ['A', 7, 80, 6], ['A', 8, 45, 9], ['A', 9, 20, 32], ['A', 10, 100, 40], ['A', 11, 100, 35], ['A', 12, 100, 30],
            ['B', 1, 60, 5], ['B', 2, 35, 8], ['B', 3, 15, 12], ['B', 4, 5, 3]];
        foreach ($avances as [$mz, $l, $total, $dias]) {
            $inm = Inmueble::where('clave', "{$fracc->codigo}-M{$mz}-L" . str_pad($l, 2, '0', STR_PAD_LEFT))->firstOrFail();
            $fecha = $hoy->copy()->subDays($dias);
            $inicio = $fecha->copy()->subDays((int) round(160 * $total / 100));
            $resto = $total;
            foreach (Obra::ETAPAS as $k => $e) {   // llena las etapas en orden hasta cubrir el total
                $pct = $resto >= $e['peso'] ? 100 : (int) round(max(0, $resto) / $e['peso'] * 100 / 5) * 5;
                $resto -= $e['peso'];
                if ($pct <= 0) continue;
                DB::table('inm_obra_avance')->insert(['inmueble_id' => $inm->id, 'etapa' => $k, 'porcentaje' => $pct, 'fecha_inicio' => $inicio->toDateString(),
                    'fecha_fin' => $pct >= 100 ? $fecha->toDateString() : null, 'updated_by' => $responsable, 'created_at' => $inicio, 'updated_at' => $fecha]);
            }
            $inm->update(['obra_inicio' => $inicio->toDateString(), 'obra_terminada' => $total >= 100 ? $fecha->toDateString() : null]);
        }

        // Un extra cargado directo a una casa (pedido del cliente)
        $a1 = Inmueble::where('clave', "{$fracc->codigo}-MA-L01")->value('id');
        $this->costoDirecto($fracc, 'materiales', 'Extra: cocina integral y cancelería (pedido del cliente, lote A1)', 38000, '2026-08-20', 'vivienda', $a1);
    }

    private function ventasDemo(Proyecto $fracc, $asesor): void
    {
        $lote = fn ($mz, $l) => Inmueble::where('clave', "{$fracc->codigo}-M{$mz}-L" . str_pad($l, 2, '0', STR_PAD_LEFT))->firstOrFail();
        $nota = 'Datos de demostración. ' . self::MARCA;
        $comprador = fn ($nombre, $tel, $rfc, $extra = []) => Comprador::create($extra + ['nombre' => $nombre, 'telefono' => $tel, 'rfc' => $rfc,
            'email' => strtolower(str_replace(' ', '.', \Illuminate\Support\Str::ascii(explode(' ', $nombre)[0] . ' ' . explode(' ', $nombre)[1]))) . '@correo.mx',
            'origen' => 'portal', 'estatus' => 'comprador', 'asesor_id' => $asesor, 'notas' => $nota]);
        $d = fn ($f) => \Carbon\Carbon::parse($f);

        // [inmueble, comprador, rfc, estatus, forma, crédito, estatus crédito, apartado, fecha apartado, vence, contrato, escritura, plan [tipo, concepto, fecha, monto, pagado?], docs faltantes]
        $ventas = [
            [$lote('A', 1), 'María Fernanda Treviño Salinas', 'TESM880412AB3', 'escriturada', 'infonavit', 1200000, 'depositado', 20000, '2026-03-20', null, '2026-04-02', '2026-09-15',
                [['enganche', 'Enganche', '2026-04-02', null, true], ['credito', 'Crédito Infonavit', '2026-09-15', 1200000, true]], []],
            [$lote('A', 2), 'Luis Alberto Garza Montemayor', 'GAML850923QW1', 'contrato', 'credito_bancario', 1300000, 'aprobado', 20000, '2026-08-10', null, '2026-08-25', null,
                [['enganche', 'Enganche', '2026-09-01', null, true], ['credito', 'Crédito bancario', '2026-12-20', 1300000, false]], []],
            [$lote('A', 3), 'Daniela Martínez Quiroga', 'MAQD900301KJ7', 'contrato', 'directo', 0, null, 20000, '2026-07-05', null, '2026-07-15', null,
                array_merge([['enganche', 'Enganche (20%)', '2026-07-20', 313000, true]], array_map(fn ($i) => ['mensualidad', 'Mensualidad ' . ($i + 1) . ' de 12',
                    \Carbon\Carbon::parse('2026-08-05')->addMonthsNoOverflow($i)->toDateString(), null, $i < 2], range(0, 11))), ['csf']],
            [$lote('A', 4), 'Ricardo Elizondo Cavazos', 'EICR781115PL2', 'contrato', 'contado', 0, null, 20000, '2026-10-01', null, '2026-10-10', null,
                [['enganche', 'Pago del 50%', '2026-10-15', 0.5, true], ['contra_escritura', 'Saldo contra escritura', '2027-01-15', -1, false]], []],
            [$lote('A', 5), 'Karla Ivonne Sepúlveda Ríos', null, 'apartado', 'infonavit', 1150000, 'en_tramite', 20000, '2026-11-28', '2026-12-13', null, null, null, []],
            [$lote('A', 6), 'Héctor Javier Morales Peña', null, 'apartado', 'contado', 0, null, 15000, '2026-11-22', $this->hoy()->addDay()->toDateString(), null, null, null, []],
            [$lote('B', 1), 'Gabriela Torres Leal', null, 'apartado', 'credito_bancario', 1500000, 'en_tramite', 25000, '2026-11-30', '2026-12-15', null, null, null, []],
            [$lote('B', 2), 'Óscar Eduardo Villarreal Garza', null, 'apartado', 'directo', 0, null, 25000, '2026-12-02', '2026-12-17', null, null, null, []],
            [Inmueble::where('nombre', 'Departamento Del Valle')->where('origen', 'remate')->latest('id')->firstOrFail(), 'Alejandra Cárdenas de la Fuente', 'CAFA820707MN4',
                'contrato', 'credito_bancario', 2400000, 'aprobado', 50000, '2026-08-05', null, '2026-08-20', null,
                [['enganche', 'Enganche', '2026-08-25', null, true], ['credito', 'Crédito bancario', '2026-12-15', 2400000, false]], []],
        ];

        $n = 0;
        foreach ($ventas as [$inm, $nombre, $rfc, $estatus, $forma, $credito, $estCredito, $apartado, $fApartado, $vence, $fContrato, $fEscritura, $plan, $faltan]) {
            $precio = (float) ($inm->precio_venta ?: ($inm->precio_lista - 25000));
            $c = $comprador($nombre, '81 ' . (1000 + $n * 731 % 9000) . ' ' . (2000 + $n * 457 % 8000), $rfc, ['forma_pago_interes' => $forma, 'inmueble_interes_id' => $inm->id]);
            $v = VentaInmueble::create([
                'folio' => 'VTA-' . now()->year . '-' . str_pad(++$n, 4, '0', STR_PAD_LEFT), 'inmueble_id' => $inm->id, 'comprador_id' => $c->id, 'asesor_id' => $asesor,
                'estatus' => $estatus, 'precio_lista' => $inm->precio_lista, 'descuento' => max(0, $inm->precio_lista - $precio), 'precio_venta' => $precio,
                'monto_apartado' => $apartado, 'fecha_apartado' => $fApartado, 'vence_apartado' => $vence ?? $d($fApartado)->addDays(15)->toDateString(),
                'forma_pago' => $forma, 'institucion_credito' => ['infonavit' => 'Infonavit', 'credito_bancario' => 'BBVA'][$forma] ?? null,
                'monto_credito' => $credito, 'estatus_credito' => $estCredito, 'fecha_contrato' => $fContrato, 'fecha_escritura' => $fEscritura,
                'notaria' => $fEscritura ? 'Notaría Pública 62, Monterrey' : null, 'numero_escritura' => $fEscritura ? '18,452' : null,
                'comision_pct' => $inm->origen === 'remate' ? 0 : 3, 'comision_monto' => $inm->origen === 'remate' ? 0 : round($precio * 0.03, 2),
                'comisionista' => $n % 2 ? null : 'Inmobiliaria Torres', 'notas' => $nota, 'created_by' => $asesor,
            ]);
            // Plan: apartado + filas; null = completa el precio; -1 = lo que falte
            $filas = [['apartado', 'Apartado', $fApartado, $apartado, true]];
            if ($plan === null) {
                $filas[] = $credito ? ['enganche', 'Enganche', $d($fApartado)->addMonth()->toDateString(), $precio - $apartado - $credito, false] : null;
                $filas[] = $credito ? ['credito', 'Crédito', $d($fApartado)->addMonths(3)->toDateString(), $credito, false]
                    : ['contra_escritura', 'Saldo contra escritura', $d($fApartado)->addMonths(2)->toDateString(), $precio - $apartado, false];
                $filas = array_values(array_filter($filas));
            } else {
                // 0 < monto < 1 = fracción del precio
                $plan = array_map(fn ($f) => is_float($f[3]) && $f[3] > 0 && $f[3] < 1 ? [$f[0], $f[1], $f[2], round($precio * $f[3], 2), $f[4]] : $f, $plan);
                $mens = array_filter($plan, fn ($f) => $f[0] === 'mensualidad');
                $fijo = $apartado + array_sum(array_map(fn ($f) => $f[3] > 0 ? $f[3] : 0, $plan));
                $cadaMes = $mens ? floor(($precio - $fijo) / count($mens) * 100) / 100 : 0;
                foreach ($plan as $i => $f) {
                    if ($f[0] === 'mensualidad') $f[3] = $i === array_key_last($plan) ? round($precio - $fijo - $cadaMes * (count($mens) - 1), 2) : $cadaMes;
                    $filas[] = $f;
                }
                $conocido = array_sum(array_map(fn ($f) => $f[3] !== null && $f[3] > 0 ? $f[3] : 0, $filas));
                foreach ($filas as &$f) if ($f[3] === null || $f[3] < 0) $f[3] = round($precio - $conocido, 2);
                unset($f);
            }
            foreach ($filas as $i => [$tipo, $concepto, $fecha, $monto, $pagado]) {
                VentaPlanPago::create(['venta_id' => $v->id, 'numero' => $i + 1, 'tipo' => $tipo, 'concepto' => $concepto, 'fecha_vencimiento' => $fecha, 'monto' => $monto]);
                if ($pagado) {
                    VentaCobro::create(['venta_id' => $v->id, 'fecha' => $fecha, 'monto' => $monto, 'forma' => $tipo === 'credito' ? 'credito_hipotecario' : 'transferencia',
                        'referencia' => $tipo === 'credito' ? 'Depósito ' . ($v->institucion_credito ?? 'institución') : 'SPEI ' . (100000 + $v->id * 37 + $i), 'created_by' => $asesor]);
                }
            }
            if ($estatus !== 'apartado') {
                foreach (['identificacion' => 'INE', 'comprobante_domicilio' => 'Comprobante de domicilio', 'csf' => 'Constancia de situación fiscal', 'contrato' => 'Contrato de compraventa'] as $tipo => $txt) {
                    if (in_array($tipo, $faltan, true)) continue;
                    $ruta = "ventas_inmuebles/{$v->id}/demo_{$tipo}.pdf";
                    Storage::disk('local')->put($ruta, $this->pdfDemo("$txt - $nombre (demostración)"));
                    VentaDocumento::create(['venta_id' => $v->id, 'tipo' => $tipo, 'nombre_original' => "$txt.pdf", 'ruta' => $ruta, 'mime_type' => 'application/pdf',
                        'tamano' => Storage::disk('local')->size($ruta), 'created_by' => $asesor]);
                }
            }
            if ($estatus === 'escriturada') {
                InmuebleCosto::create(['inmueble_id' => $inm->id, 'categoria' => 'comision', 'concepto' => 'Comisión de venta', 'monto' => $v->comision_monto,
                    'fecha' => $fEscritura, 'referencia' => $v->folio]);
                VentaPostventa::create(['venta_id' => $v->id, 'categoria' => 'humedad', 'descripcion' => 'Mancha de humedad en el muro del baño de la recámara principal.',
                    'estatus' => 'en_proceso', 'fecha_reporte' => $this->hoy()->subDays(12)->toDateString(), 'responsable_id' => $asesor, 'created_by' => $asesor]);
            }
            $v->registrar('creada', 'Datos de demostración.', null, 'apartado');
            if ($estatus !== 'apartado') $v->registrar('estatus', 'Datos de demostración.', 'apartado', 'contrato');
            if ($estatus === 'escriturada') $v->registrar('estatus', 'Datos de demostración.', 'contrato', 'escriturada');
        }

        $prospectos = [
            ['Jorge Luis Cantú Ramírez', 'portal', 1700000, 'infonavit', $lote('B', 4)->id, 'Casa de 3 recámaras; tiene precalificación Infonavit.', 0],
            ['Ana Sofía Garza Benavides', 'referido', 2000000, 'credito_bancario', $lote('B', 3)->id, 'Referida por María Fernanda Treviño. Quiere lote en esquina.', 2],
            ['Roberto Villarreal Sada', 'broker', 2400000, 'contado', Inmueble::where('nombre', 'Casa Cumbres 3er Sector')->latest('id')->value('id'), 'Inversionista; busca casas de remate remodeladas.', 1],
            ['Patricia Leal Zambrano', 'redes', 1600000, 'directo', null, 'Pregunta por mensualidades sin banco.', -1],
            ['Familia Rodríguez Peña', 'letrero', 1400000, 'infonavit', null, 'Su crédito no alcanza; descartado por ahora.', null],
        ];
        foreach ($prospectos as [$nombre, $origen, $presupuesto, $forma, $interes, $que, $diasContacto]) {
            Comprador::create(['nombre' => $nombre, 'telefono' => '81 ' . rand(1000, 9999) . ' ' . rand(1000, 9999), 'origen' => $origen,
                'estatus' => $diasContacto === null ? 'descartado' : 'prospecto', 'presupuesto' => $presupuesto, 'forma_pago_interes' => $forma,
                'inmueble_interes_id' => $interes, 'interes' => $que, 'asesor_id' => $asesor, 'notas' => $nota,
                'proximo_contacto' => $diasContacto === null ? null : $this->hoy()->addDays($diasContacto)->toDateString()]);
        }
    }

    private function hoy(): \Carbon\Carbon
    {
        return now()->timezone('America/Mexico_City')->startOfDay();
    }

    /** PDF mínimo de una página con un texto (para el expediente de demostración). */
    private function pdfDemo(string $texto): string
    {
        $texto = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], \Illuminate\Support\Str::ascii($texto));
        $stream = "BT /F1 16 Tf 60 750 Td ($texto) Tj ET";
        $objs = ['<< /Type /Catalog /Pages 2 0 R >>', '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
            '<< /Length ' . strlen($stream) . " >>\nstream\n$stream\nendstream", '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>'];
        $pdf = "%PDF-1.4\n"; $pos = [];
        foreach ($objs as $i => $o) { $pos[] = strlen($pdf); $pdf .= ($i + 1) . " 0 obj\n$o\nendobj\n"; }
        $xref = strlen($pdf);
        $pdf .= "xref\n0 " . (count($objs) + 1) . "\n0000000000 65535 f \n" . implode('', array_map(fn ($p) => str_pad($p, 10, '0', STR_PAD_LEFT) . " 00000 n \n", $pos));
        return $pdf . "trailer\n<< /Size " . (count($objs) + 1) . " /Root 1 0 R >>\nstartxref\n$xref\n%%EOF";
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

    /** Copia la casa de muestra como modelo 3D del prototipo (se borra con la carpeta del desarrollo). */
    private function modeloDemo(Prototipo $proto): int
    {
        $origen = base_path(self::MODELO_DEMO);
        if (!is_file($origen)) return 0;
        $ruta = "desarrollos/{$proto->proyecto_id}/prototipos/{$proto->id}_demo.glb";
        Storage::disk('local')->put($ruta, file_get_contents($origen));
        $proto->update(['modelo_ruta' => $ruta, 'modelo_nombre' => 'casa-muestra.glb', 'modelo_giro' => 0]);
        return 1;
    }

    private function borrarTareas($ids): void
    {
        DB::table('workflow_logs')->whereIn('workflow_task_id', $ids)->delete();
        DB::table('notifications')->where('url', 'like', '/tareas?ver=%')->get(['id', 'url'])
            ->filter(fn ($n) => $ids->contains((int) substr($n->url, strlen('/tareas?ver='))))
            ->each(fn ($n) => DB::table('notifications')->where('id', $n->id)->delete());
        DB::table('workflow_tasks')->whereIn('id', $ids)->delete();
    }

    private function costoDirecto(Proyecto $p, string $categoria, string $concepto, float $monto, string $fecha, ?string $destino = null, ?int $inmueble = null): int
    {
        return DB::table('costos_directos')->insertGetId([
            'proyecto_id' => $p->id, 'categoria' => $categoria, 'concepto' => $concepto, 'fecha' => $fecha, 'cantidad' => 1,
            'precio_unitario' => $monto, 'subtotal' => $monto, 'iva' => round($monto * 0.16, 2), 'total' => round($monto * 1.16, 2),
            'estatus_pago' => 'pagado', 'observaciones' => self::MARCA, 'created_at' => now(), 'updated_at' => now(),
            'destino_inm' => $destino, 'inmueble_id' => $inmueble,
        ]);
    }

    private function costoIndirecto(Proyecto $p, string $concepto, float $monto, string $fecha, ?string $destino = null): void
    {
        DB::table('costos_indirectos')->insert([
            'proyecto_id' => $p->id, 'categoria' => 'administracion', 'concepto' => $concepto, 'fecha' => $fecha,
            'subtotal' => $monto, 'iva' => round($monto * 0.16, 2), 'total' => round($monto * 1.16, 2),
            'estatus_pago' => 'pagado', 'observaciones' => self::MARCA, 'created_at' => now(), 'updated_at' => now(), 'destino_inm' => $destino,
        ]);
    }
}
