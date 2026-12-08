{{-- BI de licitaciones: embudo, tasa de éxito, competencia, margen contra el ganador y cartera de contratos --}}
@extends('layouts.navigation')

@section('content')
@include('proyectos.contratistas.partials.erp-ui')
<link rel="stylesheet" href="{{ asset('css/erp-reporte-impresion.css') }}">
<style>
    [x-cloak] { display: none !important; }
    .erp-ui .bi-viz { --series-1: #257de0; --series-2: #f47230; --text-secondary: #666666; --grid: #e9ecef; }
    .erp-ui .bi-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(540px, 1fr)); gap: 16px; }
    .erp-ui .bi-caja { background: #fff; border: 1px solid #e3e6ea; border-radius: 10px; padding: 14px 16px; }
    .erp-ui .bi-caja h4 { font-weight: 700; color: #083CAE; margin: 0 0 2px; font-size: 15px; }
    .erp-ui .bi-caja .bi-nota { font-size: 11px; color: #6c757d; margin-bottom: 8px; }
    .erp-ui .barra { height: 8px; border-radius: 4px; background: var(--series-1); min-width: 2px; }
    .erp-ui .barra-fondo { background: #eef1f5; border-radius: 4px; width: 100%; }
    .erp-ui table.bi td, .erp-ui table.bi th { padding: 5px 8px; font-size: 12.5px; }
    .erp-ui .neg { color: #b02a37; } .erp-ui .pos { color: #146c43; }
    .erp-ui .vacio { padding: 18px; text-align: center; color: #6c757d; font-size: 13px; }
    .erp-ui .lienzo { position: relative; height: 280px; }
</style>
<div class="erp-ui erp-reporte min-h-screen bg-gray-50 text-gray-800" x-data="biLicitaciones()" x-init="cargar()">
    <section class="content container-fluid py-3">
        <div class="card mt-2">
            <div class="card-header erp-head">
                <h2><i class="fas fa-chart-line"></i> Análisis de licitaciones</h2>
                <div class="erp-sub">Embudo, tasa de éxito, precios de la competencia, margen contra el ganador y cartera de contratos con dependencias</div>
            </div>
            <div class="card-body p-4">
                <div class="erp-toolbar erp-no-print">
                    <a href="{{ route('bi.licitaciones') }}" class="erp-btn b-gris"><i class="fas fa-arrow-left"></i> Tablero</a>
                    <label class="text-xs font-semibold">Publicadas del <input type="date" x-model="f.desde" @change="cargar()" class="rounded border-gray-300 text-sm"></label>
                    <label class="text-xs font-semibold">al <input type="date" x-model="f.hasta" @change="cargar()" class="rounded border-gray-300 text-sm"></label>
                    <select x-model="f.cliente_id" @change="cargar()" class="rounded border-gray-300 text-sm" style="max-width:260px">
                        <option value="">Todas las dependencias</option>
                        @foreach ($dependencias as $c)<option value="{{ $c->contacto_id }}">{{ $c->razon_social }}</option>@endforeach
                    </select>
                    <select x-model="f.ambito" @change="cargar()" class="rounded border-gray-300 text-sm">
                        <option value="">Todo ámbito</option>
                        @foreach ($ambitos as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
                    </select>
                    <select x-model="f.tipo_procedimiento" @change="cargar()" class="rounded border-gray-300 text-sm">
                        <option value="">Todo procedimiento</option>
                        @foreach ($procedimientos as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
                    </select>
                    <div class="ml-auto flex gap-2">
                        <button class="erp-btn b-verde" @click="excel('dependencias')"><i class="fas fa-file-excel"></i> Excel</button>
                        <button class="erp-btn b-oscuro" onclick="window.print()"><i class="fas fa-print"></i> Imprimir</button>
                    </div>
                </div>
                <div x-show="cargando" class="py-10 text-center text-gray-500"><i class="fas fa-spinner fa-spin"></i> Calculando…</div>

                <div x-show="!cargando" x-cloak class="bi-viz">
                    {{-- ======================= KPIs ======================= --}}
                    <div class="erp-kpis">
                        <div class="erp-kpi">
                            <div class="k-label"><i class="fas fa-gavel"></i> Participamos</div>
                            <div class="k-valor" x-text="k.participadas"></div>
                            <div class="k-nota" x-text="'de ' + k.registradas + ' registradas · ' + k.abiertas + ' abiertas'"></div>
                        </div>
                        <div class="erp-kpi c-verde">
                            <div class="k-label"><i class="fas fa-trophy"></i> Tasa de éxito</div>
                            <div class="k-valor" x-text="pct(k.tasa_exito)"></div>
                            <div class="k-nota" x-text="k.ganadas + ' ganadas de ' + (k.ganadas + k.perdidas) + ' con fallo · ' + pct(k.tasa_exito_monto) + ' por monto'"></div>
                        </div>
                        <div class="erp-kpi c-info">
                            <div class="k-label"><i class="fas fa-sack-dollar"></i> Monto ganado</div>
                            <div class="k-valor" x-text="moneyM(k.monto_ganado)"></div>
                            <div class="k-nota" x-text="moneyM(k.monto_en_juego) + ' en juego'"></div>
                        </div>
                        <div class="erp-kpi c-morado">
                            <div class="k-label"><i class="fas fa-percentage"></i> Margen ofertado</div>
                            <div class="k-valor" x-text="pct(k.margen_ofertado)"></div>
                            <div class="k-nota">Promedio de las versiones presentadas</div>
                        </div>
                        <div class="erp-kpi c-rojo">
                            <div class="k-label"><i class="fas fa-arrows-alt-h"></i> Sobre el ganador</div>
                            <div class="k-valor" x-text="k.diferencia_ganador === null ? '—' : signo(k.diferencia_ganador) + '%'"></div>
                            <div class="k-nota">Promedio en las que perdimos siendo solventes</div>
                        </div>
                        <div class="erp-kpi c-ambar">
                            <div class="k-label"><i class="fas fa-hand-holding-usd"></i> Dinero en la mesa</div>
                            <div class="k-valor" x-text="moneyM(k.dinero_en_la_mesa)"></div>
                            <div class="k-nota">Distancia al 2.º lugar en las ganadas</div>
                        </div>
                    </div>

                    <div class="bi-grid mb-4">
                        <div class="bi-caja">
                            <h4>Embudo por etapa</h4>
                            <div class="bi-nota">Licitaciones que alcanzaron cada etapa (publicadas en el periodo)</div>
                            <div class="lienzo"><canvas id="g-embudo" role="img" aria-label="Embudo de licitaciones por etapa"></canvas></div>
                            <table class="bi mt-2">
                                <thead><tr><th>Etapa</th><th class="text-right">Licitaciones</th><th class="text-right">% del total</th><th class="text-right">Monto</th></tr></thead>
                                <tbody><template x-for="e in d.embudo" :key="e.etapa"><tr><td x-text="e.etapa"></td><td class="text-right" x-text="e.cantidad"></td><td class="text-right" x-text="pct(e.pct)"></td><td class="text-right" x-text="money(e.monto)"></td></tr></template></tbody>
                            </table>
                        </div>
                        <div class="bi-caja">
                            <h4>Resultado por mes</h4>
                            <div class="bi-nota">Licitaciones en que participamos, por mes de publicación</div>
                            <div class="lienzo"><canvas id="g-tendencia" role="img" aria-label="Ganadas y perdidas por mes"></canvas></div>
                            <details class="mt-2 text-xs"><summary class="cursor-pointer text-blue-700">Ver tabla</summary>
                                <table class="bi mt-1">
                                    <thead><tr><th>Mes</th><th class="text-right">Participadas</th><th class="text-right">Ganadas</th><th class="text-right">Perdidas</th><th class="text-right">Monto ganado</th></tr></thead>
                                    <tbody><template x-for="t in d.tendencia" :key="t.mes"><tr><td x-text="t.mes"></td><td class="text-right" x-text="t.participadas"></td><td class="text-right" x-text="t.ganadas"></td><td class="text-right" x-text="t.perdidas"></td><td class="text-right" x-text="money(t.monto_ganado)"></td></tr></template></tbody>
                                </table>
                            </details>
                        </div>
                    </div>

                    {{-- ======================= ÉXITO POR DIMENSIÓN ======================= --}}
                    <div class="bi-grid mb-4">
                        <template x-for="t in tablasExito" :key="t.id">
                            <div class="bi-caja">
                                <h4 x-text="t.titulo"></h4>
                                <div class="bi-nota">Tasa de éxito = ganadas / (ganadas + perdidas)</div>
                                <div class="overflow-x-auto"><table class="bi">
                                    <thead><tr><th x-text="t.col"></th><th class="text-right">Part.</th><th class="text-right">Gan.</th><th class="text-right">Perd.</th><th style="width:30%">Tasa de éxito</th><th class="text-right">Monto ganado</th></tr></thead>
                                    <tbody>
                                        <template x-for="r in d[t.id]" :key="r.nombre">
                                            <tr>
                                                <td x-text="r.nombre"></td>
                                                <td class="text-right" x-text="r.participadas"></td>
                                                <td class="text-right" x-text="r.ganadas"></td>
                                                <td class="text-right" x-text="r.perdidas"></td>
                                                <td><div class="flex items-center gap-2"><div class="barra-fondo"><div class="barra" x-show="r.tasa !== null" :style="'width:' + (r.tasa || 0) + '%'"></div></div><span class="w-12 text-right text-xs" x-text="pct(r.tasa)"></span></div></td>
                                                <td class="text-right" x-text="moneyM(r.monto_ganado)"></td>
                                            </tr>
                                        </template>
                                        <tr x-show="!d[t.id]?.length || !d[t.id].some(r => r.participadas)"><td colspan="6" class="vacio">Sin participaciones en el periodo</td></tr>
                                    </tbody>
                                </table></div>
                            </div>
                        </template>
                    </div>

                    {{-- ======================= MARGEN CONTRA EL GANADOR ======================= --}}
                    <div class="bi-caja mb-4">
                        <div class="flex items-start justify-between">
                            <div><h4>Margen contra el ganador</h4>
                                <div class="bi-nota">Licitaciones perdidas: cuánto más caros fuimos y si nuestro margen alcanzaba para igualar al ganador sin perder dinero</div></div>
                            <button class="erp-ico b-verde erp-no-print" title="Excel" @click="excel('perdidas')"><i class="fas fa-file-excel"></i></button>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="bi">
                                <thead><tr><th>Licitación</th><th>Dependencia</th><th class="text-right">Nuestra propuesta</th><th>Ganador</th><th class="text-right">Propuesta ganadora</th><th class="text-right">Sobre el ganador</th><th class="text-right">Margen ofertado</th><th>¿Alcanzaba?</th></tr></thead>
                                <tbody>
                                    <template x-for="p in d.perdidas" :key="p.id">
                                        <tr>
                                            <td><a :href="'/proyectos/licitaciones/' + p.id + '/proceso'" class="font-semibold text-blue-700" x-text="p.no_licitacion"></a><div class="text-xs text-gray-500" x-text="corto(p.nombre, 60)"></div></td>
                                            <td class="text-xs" x-text="p.dependencia"></td>
                                            <td class="text-right" x-text="money(p.nuestro)"></td>
                                            <td class="text-xs" x-text="p.ganador || '—'"></td>
                                            <td class="text-right" x-text="money(p.ganador_monto)"></td>
                                            <td class="text-right font-semibold" :class="p.diferencia > 0 ? 'neg' : ''" x-text="p.diferencia === null ? '—' : signo(p.diferencia) + '%'"></td>
                                            <td class="text-right" x-text="pct(p.margen)"></td>
                                            <td class="text-xs">
                                                <span x-show="p.descalificada" class="erp-badge bg-red-100 text-red-700" :title="p.motivo || ''"><i class="fas fa-ban"></i> Descalificada</span>
                                                <span x-show="!p.descalificada && p.alcanzaba === true" class="erp-badge bg-amber-100 text-amber-800"><i class="fas fa-exclamation-triangle"></i> Sí: se pudo ganar</span>
                                                <span x-show="!p.descalificada && p.alcanzaba === false" class="erp-badge bg-gray-200 text-gray-700"><i class="fas fa-minus-circle"></i> No</span>
                                                <span x-show="!p.descalificada && p.alcanzaba === null" class="text-gray-400">Sin datos</span>
                                            </td>
                                        </tr>
                                    </template>
                                    <tr x-show="!d.perdidas.length"><td colspan="8" class="vacio">Sin licitaciones perdidas en el periodo</td></tr>
                                </tbody>
                            </table>
                        </div>
                        <p class="mt-2 text-xs text-gray-500">Para comparar se necesita nuestra propuesta y la del ganador del acta de apertura (pestaña Fallo del proceso) o el monto del fallo; el margen sale de la versión de oferta presentada.</p>
                    </div>

                    <div class="bi-grid mb-4">
                        {{-- ======================= COMPETENCIA ======================= --}}
                        <div class="bi-caja" style="grid-column: 1 / -1">
                            <div class="flex items-start justify-between">
                                <div><h4>Precios de la competencia</h4>
                                    <div class="bi-nota">Empresas registradas en las actas de apertura. "Frente a nosotros" = diferencia promedio de su propuesta contra la nuestra en la misma licitación (negativo: más baratas)</div></div>
                                <button class="erp-ico b-verde erp-no-print" title="Excel" @click="excel('competencia')"><i class="fas fa-file-excel"></i></button>
                            </div>
                            <div class="overflow-x-auto">
                                <table class="bi">
                                    <thead><tr><th>Empresa</th><th class="text-right">Encuentros</th><th class="text-right">Ganó</th><th class="text-right">Descalificada</th><th class="text-right">Propuesta promedio</th><th class="text-right">Frente a nosotros</th><th class="text-right">Más barata</th></tr></thead>
                                    <tbody>
                                        <template x-for="c in d.competencia" :key="c.empresa + (c.rfc || '')">
                                            <tr>
                                                <td><span class="font-semibold" x-text="c.empresa"></span> <span class="text-xs text-gray-500" x-text="c.rfc || ''"></span></td>
                                                <td class="text-right" x-text="c.encuentros"></td>
                                                <td class="text-right" x-text="c.ganadas"></td>
                                                <td class="text-right" x-text="c.descalificada"></td>
                                                <td class="text-right" x-text="money(c.propuesta_promedio)"></td>
                                                <td class="text-right font-semibold" :class="c.vs_nosotros < 0 ? 'neg' : (c.vs_nosotros > 0 ? 'pos' : '')" x-text="c.vs_nosotros === null ? '—' : signo(c.vs_nosotros) + '%'"></td>
                                                <td class="text-right" x-text="c.comparables ? c.mas_baratos + ' de ' + c.comparables : '—'"></td>
                                            </tr>
                                        </template>
                                        <tr x-show="!d.competencia.length"><td colspan="7" class="vacio">Sin competidores registrados. Se capturan en el acta de apertura de cada licitación.</td></tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        {{-- ======================= DINERO EN LA MESA ======================= --}}
                        <div class="bi-caja">
                            <h4>Dinero en la mesa</h4>
                            <div class="bi-nota">Licitaciones ganadas: distancia contra el segundo lugar solvente</div>
                            <table class="bi">
                                <thead><tr><th>Licitación</th><th class="text-right">Nuestra</th><th class="text-right">2.º lugar</th><th class="text-right">Diferencia</th></tr></thead>
                                <tbody>
                                    <template x-for="m in d.mesa" :key="m.id">
                                        <tr><td><span class="font-semibold" x-text="m.no_licitacion"></span><div class="text-xs text-gray-500" x-text="m.dependencia"></div></td>
                                            <td class="text-right" x-text="money(m.nuestro)"></td><td class="text-right" x-text="money(m.segundo)"></td>
                                            <td class="text-right"><span x-text="money(m.en_la_mesa)"></span><div class="text-xs text-gray-500" x-text="signo(m.diferencia) + '%'"></div></td></tr>
                                    </template>
                                    <tr x-show="!d.mesa.length"><td colspan="4" class="vacio">Sin ganadas con competidores registrados</td></tr>
                                </tbody>
                            </table>
                        </div>
                        {{-- ======================= MOTIVOS ======================= --}}
                        <div class="bi-caja">
                            <h4>Por qué no ganamos</h4>
                            <div class="bi-nota">Licitaciones del periodo que no terminaron en adjudicación</div>
                            <table class="bi">
                                <tbody>
                                    <template x-for="m in d.motivos" :key="m.motivo">
                                        <tr><td x-text="m.motivo"></td>
                                            <td style="width:45%"><div class="flex items-center gap-2"><div class="barra-fondo"><div class="barra" :style="'width:' + (m.cantidad / maxMotivo() * 100) + '%'"></div></div><span class="w-8 text-right text-xs" x-text="m.cantidad"></span></div></td></tr>
                                    </template>
                                    <tr x-show="!d.motivos.length"><td colspan="2" class="vacio">Sin datos</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    {{-- ======================= CONTRATOS ======================= --}}
                    <div class="bi-caja">
                        <div class="flex items-start justify-between">
                            <div><h4>Cartera de contratos con dependencias</h4>
                                <div class="bi-nota">Avance financiero, cobranza y anticipo de los contratos ganados (todos los periodos)</div></div>
                            <button class="erp-ico b-verde erp-no-print" title="Excel" @click="excel('contratos')"><i class="fas fa-file-excel"></i></button>
                        </div>
                        <div class="mb-3 flex flex-wrap gap-6 text-sm">
                            <div>Contratos: <b x-text="ct.contratos"></b> (<span x-text="ct.vigentes"></span> vigentes)</div>
                            <div>Monto: <b x-text="money(ct.monto)"></b></div>
                            <div>Ejecutado: <b x-text="money(ct.ejecutado)"></b></div>
                            <div>Cobrado: <b x-text="money(ct.cobrado)"></b></div>
                            <div>Por cobrar: <b x-text="money(ct.por_cobrar)"></b></div>
                            <div :class="ct.vencido > 0 ? 'neg font-semibold' : ''"><i x-show="ct.vencido > 0" class="fas fa-exclamation-circle"></i> Fuera de plazo: <b x-text="money(ct.vencido)"></b></div>
                            <div :class="ct.atrasados > 0 ? 'neg font-semibold' : ''">Con término vencido: <b x-text="ct.atrasados"></b></div>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="bi">
                                <thead><tr><th>Contrato</th><th>Dependencia</th><th>Estatus</th><th>Término</th><th class="text-right">Monto vigente</th><th style="width:16%">Avance</th><th class="text-right">Por cobrar</th><th class="text-right">Fuera de plazo</th><th class="text-right">Anticipo x amortizar</th></tr></thead>
                                <tbody>
                                    <template x-for="c in ct_filas" :key="c.id">
                                        <tr>
                                            <td><a :href="'/proyectos/contratos-obra/' + c.id" class="font-semibold text-blue-700" x-text="c.contrato"></a><div class="text-xs text-gray-500" x-text="corto(c.proyecto, 50)"></div></td>
                                            <td class="text-xs" x-text="c.dependencia || '—'"></td>
                                            <td><span class="erp-badge bg-gray-200 text-gray-700" x-text="c.estatus"></span></td>
                                            <td class="text-xs" :class="c.atrasado ? 'neg font-semibold' : ''"><span x-text="fecha(c.fin_vigente)"></span><span x-show="c.atrasado"> · vencido</span></td>
                                            <td class="text-right"><span x-text="money(c.monto)"></span><div x-show="Math.abs(c.variacion) > 0.005" class="text-xs text-gray-500" x-text="signo(c.variacion) + '% convenios'"></div></td>
                                            <td><div class="flex items-center gap-2"><div class="barra-fondo"><div class="barra" :style="'width:' + Math.min(100, c.avance) + '%'"></div></div><span class="w-12 text-right text-xs" x-text="pct(c.avance)"></span></div></td>
                                            <td class="text-right" x-text="money(c.por_cobrar)"></td>
                                            <td class="text-right" :class="c.vencido > 0 ? 'neg font-semibold' : ''" x-text="money(c.vencido)"></td>
                                            <td class="text-right" x-text="money(c.por_amortizar)"></td>
                                        </tr>
                                    </template>
                                    <tr x-show="!ct_filas.length"><td colspan="9" class="vacio">Sin contratos con dependencias. Se crean desde Proyectos → Licitaciones → Contratos con Dependencia.</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
function biLicitaciones() {
    const hoy = new Date();
    const iso = d => d.toISOString().slice(0, 10);
    const graficas = {};
    return {
        cargando: true,
        f: { desde: iso(new Date(hoy.getFullYear(), hoy.getMonth() - 11, 1)), hasta: iso(new Date(hoy.getFullYear(), hoy.getMonth() + 1, 0)), cliente_id: '', ambito: '', tipo_procedimiento: '' },
        d: { kpis: {}, embudo: [], por_dependencia: [], por_ambito: [], por_procedimiento: [], por_rango: [], competencia: [], perdidas: [], mesa: [], motivos: [], tendencia: [], contratos: { filas: [], totales: {} } },
        k: {}, ct: {}, ct_filas: [],
        tablasExito: [
            { id: 'por_dependencia', titulo: 'Éxito por dependencia', col: 'Dependencia' },
            { id: 'por_procedimiento', titulo: 'Éxito por procedimiento', col: 'Procedimiento' },
            { id: 'por_ambito', titulo: 'Éxito por ámbito', col: 'Ámbito' },
            { id: 'por_rango', titulo: 'Éxito por tamaño de obra', col: 'Monto estimado' },
        ],
        money(v) { if (v === null || v === undefined) return '—'; const n = Number(v) || 0; return (n < 0 ? '−$' : '$') + Math.abs(n).toLocaleString('es-MX', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); },
        moneyM(v) { const n = Number(v) || 0; return Math.abs(n) >= 1e6 ? '$' + (n / 1e6).toLocaleString('es-MX', { maximumFractionDigits: 1 }) + ' M' : this.money(n); },
        pct(v) { return v === null || v === undefined ? '—' : Number(v).toLocaleString('es-MX', { maximumFractionDigits: 1 }) + '%'; },
        signo(v) { const n = Number(v) || 0; return (n > 0 ? '+' : n < 0 ? '−' : '') + Math.abs(n).toLocaleString('es-MX', { maximumFractionDigits: 2 }); },
        fecha(v) { if (!v) return '—'; const [y, m, d] = String(v).slice(0, 10).split('-'); return `${d}/${m}/${y}`; },
        corto(t, n) { t = t || ''; return t.length > n ? t.slice(0, n) + '…' : t; },
        maxMotivo() { return Math.max(1, ...this.d.motivos.map(m => m.cantidad)); },
        params() { return new URLSearchParams(Object.fromEntries(Object.entries(this.f).filter(([k, v]) => v))).toString(); },
        excel(tabla) { location.href = '/bi/licitaciones/analisis/excel?tabla=' + tabla + '&' + this.params(); },
        async cargar() {
            this.cargando = true;
            try {
                const r = await fetch('/bi/licitaciones/analisis/datos?' + this.params(), { headers: { 'Accept': 'application/json' } });
                const j = await r.json();
                if (!r.ok || !j.success) throw new Error(j.message || 'Error ' + r.status);
                this.d = j; this.k = j.kpis; this.ct = j.contratos.totales; this.ct_filas = j.contratos.filas;
            } catch (e) { alert('No se pudo cargar el análisis: ' + e.message); }
            this.cargando = false;
            this.$nextTick(() => this.dibujar());
        },
        dibujar() {
            if (!window.Chart) return;
            const css = getComputedStyle(this.$el.querySelector('.bi-viz'));
            const s1 = css.getPropertyValue('--series-1').trim(), s2 = css.getPropertyValue('--series-2').trim();
            const tinta = css.getPropertyValue('--text-secondary').trim(), rejilla = css.getPropertyValue('--grid').trim();
            const money = v => this.money(v);
            Chart.defaults.font.family = 'inherit'; Chart.defaults.color = tinta;
            const pintar = (id, cfg) => { graficas[id]?.destroy(); graficas[id] = new Chart(document.getElementById(id), cfg); };
            pintar('g-embudo', {
                type: 'bar',
                data: { labels: this.d.embudo.map(e => e.etapa), datasets: [{ label: 'Licitaciones', data: this.d.embudo.map(e => e.cantidad), backgroundColor: s1, borderRadius: 4, borderSkipped: 'start', maxBarThickness: 22 }] },
                options: { indexAxis: 'y', maintainAspectRatio: false, plugins: { legend: { display: false },
                        tooltip: { callbacks: { label: c => ` ${c.raw} licitaciones · ${money(this.d.embudo[c.dataIndex].monto)}` } } },
                    scales: { x: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: rejilla } }, y: { grid: { display: false } } } },
            });
            const meses = this.d.tendencia.map(t => { const [y, m] = t.mes.split('-'); return new Date(y, m - 1, 1).toLocaleDateString('es-MX', { month: 'short', year: '2-digit' }); });
            pintar('g-tendencia', {
                type: 'bar',
                data: { labels: meses, datasets: [
                    { label: 'Ganadas', data: this.d.tendencia.map(t => t.ganadas), backgroundColor: s1, borderRadius: 4, maxBarThickness: 18 },
                    { label: 'Perdidas', data: this.d.tendencia.map(t => t.perdidas), backgroundColor: s2, borderRadius: 4, maxBarThickness: 18 },
                ] },
                options: { maintainAspectRatio: false, interaction: { mode: 'index', intersect: false },
                    plugins: { legend: { position: 'top', align: 'end', labels: { boxWidth: 12 } },
                        tooltip: { callbacks: { footer: items => { const t = this.d.tendencia[items[0].dataIndex]; return `Participadas: ${t.participadas} · Ganado: ${money(t.monto_ganado)}`; } } } },
                    scales: { x: { grid: { display: false } }, y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: rejilla } } } },
            });
        },
    };
}
</script>
@endsection
