<?php

namespace App\Console\Commands;

use App\Services\Notificaciones\Notificador as N;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Revisión diaria (8:00): vencimientos, pagos del día, licitaciones por cerrar, mantenimientos,
 * stock bajo, proyectos atrasados o sobre presupuesto, documentos de contratistas y saldos negativos.
 *
 * Cada aviso lleva una "clave" para no repetirse: los de vencimiento se avisan una vez por umbral
 * (7, 3 días, el día), los vencidos y atrasados una vez por semana, sobre presupuesto una vez al mes.
 */
class NotificacionesDiarias extends Command
{
    protected $signature = 'notificaciones:diarias {--solo= : Revisar solo este evento (p. ej. factura.vencida)}';
    protected $description = 'Genera los avisos diarios (vencimientos, stock, proyectos, saldos…)';

    private Carbon $hoy;

    private const PROYECTO_CERRADO = ['terminado', 'finalizado', 'completado', 'cerrado', 'cancelado', 'entregado'];

    public function handle(): int
    {
        $this->hoy = now()->startOfDay();
        \App\Models\Licitacion::refrescarEstados();   // En Proceso / Por Vencer / Vencida según la fecha de cierre
        $revisiones = [
            'factura.por_vencer' => 'facturasPorVencer',
            'factura.vencida' => 'facturasVencidas',
            'cxp.por_vencer' => 'cxpPorVencer',
            'pago.programado_hoy' => 'pagosDeHoy',
            'licitacion.cierre_proximo' => 'licitacionesPorCerrar',
            'licitacion.evento_proximo' => 'eventosLicitacion',
            'licitacion.garantia_por_vencer' => 'garantiasLicitacion',
            'maquinaria.mantenimiento_proximo' => 'mantenimientos',
            'inventario.stock_bajo' => 'stockBajo',
            'proyecto.atrasado' => 'proyectosAtrasados',
            'proyecto.sobre_presupuesto' => 'sobrePresupuesto',
            'contratista.documento_por_vencer' => 'documentosContratista',
            'contratista.cumplimiento_pendiente' => 'cumplimientoContratistas',
            'tesoreria.saldo_negativo' => 'saldosNegativos',
            'tarea.por_vencer' => 'tareasPorVencer',
            'tarea.vencida' => 'tareasVencidas',
            'tarea.escalada' => 'tareasEscaladas',
        ];
        $solo = $this->option('solo');

        $total = 0;
        foreach ($revisiones as $evento => $metodo) {
            if ($solo && $solo !== $evento) continue;
            try {
                $n = $this->$metodo($evento);
                $total += $n;
                $this->line(str_pad($evento, 36) . " $n aviso(s)");
            } catch (\Throwable $e) {
                $this->error("$evento: " . $e->getMessage());
                \Log::error("notificaciones:diarias [$evento]: " . $e->getMessage());
            }
        }
        $this->info("Total: $total aviso(s) nuevos");
        return self::SUCCESS;
    }

    private function dias($fecha): int
    {
        return (int) $this->hoy->diffInDays(Carbon::parse($fecha)->startOfDay(), false);
    }

    private function disparar(string $evento, array $ctx): int
    {
        return N::disparar($evento, $ctx + ['actor' => null]);
    }

    private function facturasCliente()
    {
        return DB::table('facturas as f')
            ->leftJoin('contactos as c', 'f.contacto_id', '=', 'c.contacto_id')
            ->leftJoin('cat_series as s', 'f.cat_serie_id', '=', 's.cat_serie_id')
            ->whereNull('f.deleted_at')
            ->where(fn ($q) => $q->where('f.tipo_factura', 'cliente')->orWhereNull('f.tipo_factura'))
            ->whereNotIn('f.estatus', [1, 21])           // ni borradores ni canceladas
            ->where(fn ($q) => $q->where('f.tipo_comprobante', 'I')->orWhereNull('f.tipo_comprobante')) // sin notas de crédito
            ->where('f.saldo_disponible', '>', 0.009)
            ->whereNotNull('f.fecha_vencimiento')
            ->select('f.factura_id', 'f.folio', 'f.saldo_disponible', 'f.fecha_vencimiento', 'f.created_by',
                'c.razon_social', 's.serie');
    }

    private function folio($f): string
    {
        return trim(($f->serie ? $f->serie . '-' : '') . $f->folio);
    }

    private function facturasPorVencer(string $evento): int
    {
        $n = 0;
        $filas = $this->facturasCliente()
            ->whereBetween('f.fecha_vencimiento', [$this->hoy->toDateString(), $this->hoy->copy()->addDays(7)->toDateString()])->get();
        foreach ($filas as $f) {
            $d = $this->dias($f->fecha_vencimiento);
            $umbral = $d === 0 ? 'hoy' : ($d <= 3 ? '3' : '7');
            $n += $this->disparar($evento, [
                'vars' => ['folio' => $this->folio($f), 'cliente' => $f->razon_social ?? 'Sin cliente',
                    'saldo' => N::dinero($f->saldo_disponible), 'vence' => N::fecha($f->fecha_vencimiento), 'dias' => $d],
                'url' => '/cuentas-por-cobrar',
                'involucrados' => [$f->created_by],
                'clave' => "$evento:{$f->factura_id}:$umbral",
            ]);
        }
        return $n;
    }

    private function facturasVencidas(string $evento): int
    {
        $n = 0;
        foreach ($this->facturasCliente()->where('f.fecha_vencimiento', '<', $this->hoy->toDateString())->get() as $f) {
            $d = -$this->dias($f->fecha_vencimiento);
            $n += $this->disparar($evento, [
                'vars' => ['folio' => $this->folio($f), 'cliente' => $f->razon_social ?? 'Sin cliente',
                    'saldo' => N::dinero($f->saldo_disponible), 'vence' => N::fecha($f->fecha_vencimiento), 'dias' => $d],
                'url' => '/cuentas-por-cobrar',
                'involucrados' => [$f->created_by],
                'clave' => "$evento:{$f->factura_id}:s" . intdiv($d - 1, 7),
            ]);
        }
        return $n;
    }

    private function cxpPorVencer(string $evento): int
    {
        $n = 0;
        $filas = DB::table('facturas as f')
            ->leftJoin('contactos as c', 'f.contacto_id', '=', 'c.contacto_id')
            ->whereNull('f.deleted_at')->where('f.tipo_factura', 'proveedor')->where('f.estatus', '!=', 21)
            ->where(fn ($q) => $q->where('f.tipo_comprobante', 'I')->orWhereNull('f.tipo_comprobante'))
            ->where('f.saldo_disponible', '>', 0.009)
            ->whereBetween('f.fecha_vencimiento', [$this->hoy->toDateString(), $this->hoy->copy()->addDays(3)->toDateString()])
            ->get(['f.factura_id', 'f.folio', 'f.saldo_disponible', 'f.fecha_vencimiento', 'f.created_by', 'c.razon_social']);
        foreach ($filas as $f) {
            $n += $this->disparar($evento, [
                'vars' => ['folio' => $f->folio, 'proveedor' => $f->razon_social ?? 'Proveedor', 'saldo' => N::dinero($f->saldo_disponible),
                    'vence' => N::fecha($f->fecha_vencimiento), 'dias' => $this->dias($f->fecha_vencimiento)],
                'url' => '/admin/facturacionproveedores',
                'involucrados' => [$f->created_by],
                'clave' => "$evento:{$f->factura_id}",
            ]);
        }
        return $n;
    }

    private function pagosDeHoy(string $evento): int
    {
        $n = 0;
        $filas = DB::table('programacion_pagos as p')
            ->leftJoin('proveedores as pr', 'p.proveedor_id', '=', 'pr.id')
            ->whereNull('p.deleted_at')
            ->whereNotIn(DB::raw('lower(p.estatus)'), ['pagado', 'cancelado', 'cancelada'])
            ->whereDate(DB::raw('coalesce(p.fecha_estimada_pago, p.fecha)'), $this->hoy->toDateString())
            ->get(['p.id', 'p.folio', 'p.monto', 'p.saldo', 'p.descripcion', 'p.created_by', 'pr.nombre']);
        foreach ($filas as $p) {
            $n += $this->disparar($evento, [
                'vars' => ['folio' => $p->folio, 'monto' => N::dinero($p->saldo > 0 ? $p->saldo : $p->monto),
                    'proveedor' => $p->nombre ?? 'Proveedor', 'descripcion' => $p->descripcion ?: ''],
                'url' => '/admin/programacion',
                'involucrados' => [$p->created_by],
                'clave' => "$evento:{$p->id}:" . $this->hoy->toDateString(),
            ]);
        }
        return $n;
    }

    private function licitacionesPorCerrar(string $evento): int
    {
        $n = 0;
        $filas = DB::table('licitaciones as l')
            ->leftJoin('contactos as c', 'l.cliente_id', '=', 'c.contacto_id')
            ->whereNull('l.deleted_at')
            ->whereIn('l.estado', ['En Proceso', 'Por Vencer'])
            ->whereBetween('l.fecha_cierre', [$this->hoy->toDateString(), $this->hoy->copy()->addDays(3)->toDateString()])
            ->get(['l.id', 'l.no_licitacion', 'l.nombre', 'l.monto_estimado', 'l.fecha_cierre', 'l.created_by', 'c.razon_social']);
        foreach ($filas as $l) {
            $d = $this->dias($l->fecha_cierre);
            $n += $this->disparar($evento, [
                'vars' => ['folio' => $l->no_licitacion, 'nombre' => $l->nombre, 'cliente' => $l->razon_social ?? 'Sin cliente',
                    'monto' => N::dinero($l->monto_estimado), 'cierre' => N::fecha($l->fecha_cierre),
                    'cuando' => $d === 0 ? 'hoy' : ($d === 1 ? 'mañana' : "en $d días")],
                'url' => '/proyectos/activas?ver=' . $l->id,
                'involucrados' => [$l->created_by],
                'clave' => "$evento:{$l->id}:" . ($d === 0 ? 'hoy' : 'prox'),
            ]);
        }
        return $n;
    }

    private function eventosLicitacion(string $evento): int
    {
        $n = 0;
        $filas = DB::table('licitacion_eventos as e')->join('licitaciones as l', 'e.licitacion_id', '=', 'l.id')
            ->whereNull('l.deleted_at')
            ->whereIn('l.estado', \App\Models\Licitacion::ESTADOS_ABIERTOS)
            ->whereIn('e.tipo', ['visita_sitio', 'junta_aclaraciones', 'presentacion_apertura_tecnica', 'apertura_economica', 'fallo', 'firma_contrato', 'inscripcion_limite'])
            ->whereBetween('e.fecha_hora', [$this->hoy, $this->hoy->copy()->addDays(3)])
            ->get(['e.id', 'e.tipo', 'e.fecha_hora', 'e.lugar', 'l.id as licitacion_id', 'l.no_licitacion', 'l.nombre', 'l.created_by']);
        foreach ($filas as $e) {
            $d = $this->dias($e->fecha_hora);
            $n += $this->disparar($evento, [
                'vars' => ['folio' => $e->no_licitacion, 'nombre' => $e->nombre,
                    'evento' => \App\Services\Licitaciones\Proceso::EVENTOS[$e->tipo] ?? $e->tipo,
                    'fecha' => Carbon::parse($e->fecha_hora)->format('d/m/Y H:i'), 'lugar' => $e->lugar ? ' · ' . $e->lugar : '',
                    'cuando' => $d === 0 ? 'hoy' : ($d === 1 ? 'mañana' : "en $d días")],
                'url' => '/proyectos/licitaciones/' . $e->licitacion_id . '/proceso',
                'involucrados' => [$e->created_by],
                'clave' => "$evento:{$e->id}:" . ($d === 0 ? 'hoy' : 'prox'),
            ]);
        }
        return $n;
    }

    private function garantiasLicitacion(string $evento): int
    {
        $n = 0;
        $filas = DB::table('licitacion_garantias as g')->join('licitaciones as l', 'g.licitacion_id', '=', 'l.id')
            ->whereNull('l.deleted_at')
            ->whereIn('g.estatus', ['vigente', 'en_tramite'])
            ->whereNotNull('g.vigencia_hasta')
            ->whereBetween('g.vigencia_hasta', [$this->hoy->toDateString(), $this->hoy->copy()->addDays(15)->toDateString()])
            ->get(['g.id', 'g.tipo', 'g.emisor', 'g.numero', 'g.monto', 'g.vigencia_hasta', 'l.id as licitacion_id', 'l.no_licitacion', 'l.created_by']);
        foreach ($filas as $g) {
            $d = $this->dias($g->vigencia_hasta);
            $n += $this->disparar($evento, [
                'vars' => ['folio' => $g->no_licitacion, 'tipo' => \App\Services\Licitaciones\Proceso::TIPOS_GARANTIA[$g->tipo] ?? $g->tipo,
                    'emisor' => $g->emisor ?? 'Garantía', 'numero' => $g->numero ? 'núm. ' . $g->numero : '',
                    'monto' => N::dinero($g->monto), 'vigencia' => N::fecha($g->vigencia_hasta),
                    'cuando' => $d === 0 ? 'hoy' : ($d === 1 ? 'mañana' : "en $d días")],
                'url' => '/proyectos/licitaciones/' . $g->licitacion_id . '/proceso#garantias',
                'involucrados' => [$g->created_by],
                'clave' => "$evento:{$g->id}:" . ($d <= 3 ? 'ultimos' : 'aviso'),
            ]);
        }
        return $n;
    }

    private function mantenimientos(string $evento): int
    {
        $n = 0;
        // Servicio preventivo próximo (o ya pasado en el último mes) según la ficha de la máquina
        $maquinas = DB::table('activos_maquinaria as m')->join('activos as a', 'm.activo_id', '=', 'a.id')
            ->whereNull('a.deleted_at')
            ->whereBetween('m.proximo_servicio_fecha', [$this->hoy->copy()->subDays(30)->toDateString(), $this->hoy->copy()->addDays(7)->toDateString()])
            ->get(['m.id', 'm.proximo_servicio_fecha', 'a.nombre', 'a.codigo', 'a.responsable_asignado_id']);
        foreach ($maquinas as $m) {
            $d = $this->dias($m->proximo_servicio_fecha);
            $n += $this->disparar($evento, [
                'vars' => ['equipo' => trim("{$m->codigo} {$m->nombre}"),
                    'detalle' => $d < 0 ? 'Servicio preventivo vencido hace ' . (-$d) . ' días' : 'Servicio preventivo programado',
                    'fecha' => N::fecha($m->proximo_servicio_fecha)],
                'url' => '/proyectos/mantenimiento',
                'involucrados' => [$m->responsable_asignado_id],
                'clave' => "$evento:maq{$m->id}:{$m->proximo_servicio_fecha}",
                'nivel' => $d < 0 ? 'danger' : 'warning',
            ]);
        }
        // Órdenes de mantenimiento pendientes que inician en 3 días o menos
        $ordenes = DB::table('mantenimientos_activos as o')->join('activos as a', 'o.activo_id', '=', 'a.id')
            ->whereNull('o.deleted_at')->where('o.estatus', 'pendiente')
            ->where('o.fecha_inicio', '<=', $this->hoy->copy()->addDays(3)->toDateString())
            ->get(['o.id', 'o.folio', 'o.tipo_mantenimiento', 'o.fecha_inicio', 'o.responsable_id', 'o.created_by', 'a.nombre', 'a.codigo']);
        foreach ($ordenes as $o) {
            $n += $this->disparar($evento, [
                'vars' => ['equipo' => trim("{$o->codigo} {$o->nombre}"),
                    'detalle' => 'Orden ' . ($o->folio ?: "#{$o->id}") . ' (' . ($o->tipo_mantenimiento ?: 'mantenimiento') . ') pendiente de iniciar',
                    'fecha' => N::fecha($o->fecha_inicio)],
                'url' => '/proyectos/mantenimiento',
                'involucrados' => [$o->responsable_id, $o->created_by],
                'clave' => "$evento:ord{$o->id}:s" . $this->hoy->format('oW'),
            ]);
        }
        return $n;
    }

    private function stockBajo(string $evento): int
    {
        $n = 0;
        $filas = DB::table('inventario_proyecto as i')
            ->join('articulos as a', 'i.articulo_id', '=', 'a.id')
            ->leftJoin('proyectos as p', 'i.proyecto_id', '=', 'p.id')
            ->whereNull('i.deleted_at')
            ->where('i.cantidad_minima', '>', 0)
            ->whereColumn('i.cantidad_actual', '<=', 'i.cantidad_minima')
            ->orderBy('i.proyecto_id')
            ->get(['i.proyecto_id', 'i.cantidad_actual', 'i.cantidad_minima', 'i.unidad_medida', 'a.descripcion', 'a.codigo',
                'p.nombre as proyecto', 'p.responsable_id']);
        foreach ($filas->groupBy('proyecto_id') as $pid => $items) {
            $lista = $items->take(6)->map(fn ($i) => "{$i->descripcion} (" . (float) $i->cantidad_actual . ' de mín. ' . (float) $i->cantidad_minima . ')')
                ->implode(' · ') . ($items->count() > 6 ? ' · y ' . ($items->count() - 6) . ' más' : '');
            $n += $this->disparar($evento, [
                'vars' => ['cantidad' => $items->count(), 'proyecto' => $items->first()->proyecto ?? 'Almacén general', 'articulos' => $lista],
                'url' => '/almacen/inventariofisico',
                'involucrados' => [$items->first()->responsable_id],
                'clave' => "$evento:p{$pid}:s" . $this->hoy->format('oW'),
            ]);
        }
        return $n;
    }

    private function proyectosActivos()
    {
        return DB::table('proyectos')->whereNull('deleted_at')
            ->where(fn ($q) => $q->whereNull('estado')->orWhereNotIn(DB::raw('lower(estado)'), self::PROYECTO_CERRADO));
    }

    private function proyectosAtrasados(string $evento): int
    {
        $n = 0;
        foreach ($this->proyectosActivos()->where('fecha_fin', '<', $this->hoy->toDateString())->get() as $p) {
            $d = -$this->dias($p->fecha_fin);
            $n += $this->disparar($evento, [
                'vars' => ['proyecto' => $p->nombre, 'dias' => $d, 'fecha_fin' => N::fecha($p->fecha_fin),
                    'estado' => str_replace('_', ' ', (string) $p->estado)],
                'url' => '/proyectos/cartera',
                'involucrados' => [$p->responsable_id],
                'clave' => "$evento:{$p->id}:s" . intdiv($d - 1, 7),
            ]);
        }
        return $n;
    }

    private function sobrePresupuesto(string $evento): int
    {
        $n = 0;
        $filas = $this->proyectosActivos()->where('presupuesto_total', '>', 0)
            ->whereColumn('costo_total_proyecto', '>', 'presupuesto_total')->get();
        foreach ($filas as $p) {
            $exceso = ($p->costo_total_proyecto / $p->presupuesto_total - 1) * 100;
            $n += $this->disparar($evento, [
                'vars' => ['proyecto' => $p->nombre, 'porcentaje' => number_format($exceso, 1) . '%',
                    'costo' => N::dinero($p->costo_total_proyecto), 'presupuesto' => N::dinero($p->presupuesto_total)],
                'url' => '/proyectos/cartera',
                'involucrados' => [$p->responsable_id],
                'clave' => "$evento:{$p->id}:" . $this->hoy->format('Y-m'),
            ]);
        }
        return $n;
    }

    private function documentosContratista(string $evento): int
    {
        $n = 0;
        $requisitos = config('contratistas.requisitos', []);
        $filas = DB::table('documentos_contratista as d')
            ->join('contratistas as c', 'd.contratista_id', '=', 'c.id')
            ->whereNull('c.deleted_at')
            ->where(fn ($q) => $q->whereNull('d.estatus')->orWhere('d.estatus', 'aprobado'))
            ->whereBetween('d.fecha_vencimiento', [$this->hoy->toDateString(), $this->hoy->copy()->addDays(15)->toDateString()])
            // Solo el documento más reciente de cada tipo: si ya se cargó el que lo reemplaza, no se avisa
            ->whereNotExists(fn ($q) => $q->from('documentos_contratista as n')->whereColumn('n.contratista_id', 'd.contratista_id')
                ->whereColumn('n.tipo_documento', 'd.tipo_documento')->whereRaw('coalesce(n.subcontrato_id, 0) = coalesce(d.subcontrato_id, 0)')
                ->whereColumn('n.id', '>', 'd.id')->where('n.estatus', '!=', 'rechazado'))
            ->get(['d.id', 'd.tipo_documento', 'd.nombre_original', 'd.fecha_vencimiento', 'd.subido_por', 'c.id as contratista_id', 'c.nombre_comercial']);
        foreach ($filas as $doc) {
            $d = $this->dias($doc->fecha_vencimiento);
            $n += $this->disparar($evento, [
                'vars' => ['documento' => $requisitos[$doc->tipo_documento]['nombre'] ?? ($doc->tipo_documento ?: $doc->nombre_original), 'contratista' => $doc->nombre_comercial,
                    'vence' => N::fecha($doc->fecha_vencimiento), 'dias' => $d],
                'url' => isset($requisitos[$doc->tipo_documento]) ? "/proyectos/contratistas/{$doc->contratista_id}/cumplimiento" : '/proyectos/contratistas',
                'involucrados' => [$doc->subido_por],
                'clave' => "$evento:{$doc->id}:" . ($d <= 1 ? '1' : ($d <= 7 ? '7' : '15')),
            ]);
        }
        return $n;
    }

    /** Contratistas con trabajo en curso que no están al corriente (un aviso por semana mientras siga así). */
    private function cumplimientoContratistas(string $evento): int
    {
        $n = 0;
        foreach (DB::table('contratistas')->whereNull('deleted_at')->where('activo', true)->pluck('id') as $id) {
            if (!\App\Services\Contratistas\Cumplimiento::activo((int) $id)) continue;
            $ev = \App\Services\Contratistas\Cumplimiento::evaluar((int) $id, $this->hoy);
            if (!$ev['bloqueos']) continue;
            $n += $this->disparar($evento, [
                'vars' => ['contratista' => $ev['contratista']->nombre_comercial, 'pendientes' => implode('; ', array_slice($ev['bloqueos'], 0, 4))
                    . (count($ev['bloqueos']) > 4 ? '…' : ''), 'total' => count($ev['bloqueos'])],
                'url' => "/proyectos/contratistas/{$id}/cumplimiento",
                'clave' => "$evento:{$id}:" . $this->hoy->format('o-W') . ':' . md5(implode('|', $ev['bloqueos'])),
            ]);
        }
        return $n;
    }

    private function saldosNegativos(string $evento): int
    {
        $n = 0;
        $filas = DB::table('cuentas_bancarias as cb')->leftJoin('bancos as b', 'cb.banco_id', '=', 'b.id')
            ->whereNull('cb.deleted_at')->where('cb.activa', true)->where('cb.saldo_actual', '<', 0)
            ->get(['cb.id', 'cb.numero_cuenta', 'cb.saldo_actual', 'b.nombre']);
        foreach ($filas as $c) {
            $n += $this->disparar($evento, [
                'vars' => ['cuenta' => trim(($c->nombre ?? 'Cuenta') . ' ••' . substr((string) $c->numero_cuenta, -4)),
                    'saldo' => N::dinero($c->saldo_actual)],
                'url' => '/cuentas-bancarias',
                'clave' => "$evento:{$c->id}:" . $this->hoy->toDateString(),
            ]);
        }
        return $n;
    }

    // ------------------------------------------------------------------ tareas

    /** Tareas abiertas agrupadas por usuario (asignado, o todos los del rol si nadie la tomó). */
    private function tareasPorUsuario($consulta): \Illuminate\Support\Collection
    {
        $rolUsuarios = \App\Models\User::whereNull('deleted_at')->where('estatus', 'Activo')->get(['id', 'rol'])->groupBy('rol');
        $porUsuario = collect();
        foreach ($consulta->get() as $t) {
            $ids = $t->assigned_to ? [(int) $t->assigned_to] : ($rolUsuarios[$t->assigned_role] ?? collect())->pluck('id')->all();
            foreach ($ids as $id) $porUsuario[$id] = ($porUsuario[$id] ?? collect())->push($t);
        }
        return $porUsuario;
    }

    private function listaTareas($tareas, bool $conDias = false): string
    {
        return $tareas->take(5)->map(fn ($t) => '• ' . $t->title . ($conDias && $t->due_date
                ? ' (' . (int) abs($this->hoy->diffInDays(Carbon::parse($t->due_date)->startOfDay())) . ' d)' : ''))->implode("\n")
            . ($tareas->count() > 5 ? "\n… y " . ($tareas->count() - 5) . ' más' : '');
    }

    private function tareasAbiertas()
    {
        return \App\Models\WorkflowTask::whereIn('status', ['pending', 'in_progress'])->whereNotNull('due_date')->orderBy('due_date');
    }

    private function tareasPorVencer(string $evento): int
    {
        $n = 0;
        $q = $this->tareasAbiertas()->whereBetween('due_date', [$this->hoy, $this->hoy->copy()->addDay()->endOfDay()]);
        foreach ($this->tareasPorUsuario($q) as $userId => $tareas) {
            $hoy = $tareas->filter(fn ($t) => Carbon::parse($t->due_date)->isSameDay($this->hoy))->count();
            $n += $this->disparar($evento, [
                'vars' => ['cantidad' => $tareas->count(), 'cuando' => $hoy === $tareas->count() ? 'hoy' : ($hoy ? 'hoy o mañana' : 'mañana'),
                    'tareas' => $this->listaTareas($tareas)],
                'url' => '/tareas',
                'solo_para' => [$userId],
                'clave' => "$evento:u$userId:" . $this->hoy->toDateString(),
            ]);
        }
        return $n;
    }

    private function tareasVencidas(string $evento): int
    {
        $n = 0;
        $q = $this->tareasAbiertas()->where('due_date', '<', $this->hoy);
        foreach ($this->tareasPorUsuario($q) as $userId => $tareas) {
            $n += $this->disparar($evento, [
                'vars' => ['cantidad' => $tareas->count(), 'tareas' => $this->listaTareas($tareas, true)],
                'url' => '/tareas?vencidas=1',
                'solo_para' => [$userId],
                'clave' => "$evento:u$userId:" . $this->hoy->toDateString(),
            ]);
        }
        return $n;
    }

    private function tareasEscaladas(string $evento): int
    {
        $dias = 3;
        $tareas = $this->tareasAbiertas()->where('due_date', '<', $this->hoy->copy()->subDays($dias))->get();
        if ($tareas->isEmpty()) return 0;
        $nombres = \App\Models\User::whereIn('id', $tareas->pluck('assigned_to')->filter())->pluck('name', 'id');
        $lista = $tareas->take(8)->map(fn ($t) => '• ' . $t->title . ' — ' . ($t->assigned_to ? ($nombres[$t->assigned_to] ?? '¿?') : 'rol ' . $t->assigned_role)
            . ' (' . (int) abs($this->hoy->diffInDays(Carbon::parse($t->due_date)->startOfDay())) . ' d)')->implode("\n")
            . ($tareas->count() > 8 ? "\n… y " . ($tareas->count() - 8) . ' más' : '');

        return $this->disparar($evento, [
            'vars' => ['cantidad' => $tareas->count(), 'dias' => $dias, 'tareas' => $lista],
            'url' => '/tareas?vista=todas&vencidas=1',
            'involucrados' => [],
            'clave' => "$evento:s" . $this->hoy->format('oW'),
        ]);
    }
}
