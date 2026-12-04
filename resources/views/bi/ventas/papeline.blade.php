@extends('layouts.navigation')

@section('content')
<div class="min-h-screen bg-gray-50 text-gray-800">
    <section class="content container-fluid py-3">
        <div class="semaforo card mt-2">
            <div class="semaforo card-header" style="background-color: #f4f6f9; border-bottom: 2px solid #083CAE; padding: 15px 20px;">
                <h2 style="color: #083CAE; font-weight: bold; margin: 0; font-size: 24px; text-align: center;">
                    Pipeline de Ventas
                </h2>
                <div style="text-align:center;color:#6c757d;font-size:13px;margin-top:4px">Oportunidades tomadas de Licitaciones</div>
            </div>

            <div class="card-body p-4">
                <!-- KPIs -->
                <div class="pl-kpis">
                    <div class="pl-kpi"><div class="custom-card pl-card">
                        <div class="pl-kpi-label">Oportunidades Activas</div>
                        <div class="pl-kpi-valor" id="kpiActivas">—</div>
                        <div class="pl-kpi-sub" id="kpiActivasSub"></div>
                    </div></div>
                    <div class="pl-kpi"><div class="custom-card pl-card">
                        <div class="pl-kpi-label">Valor Total Pipeline</div>
                        <div class="pl-kpi-valor" id="kpiValor">—</div>
                        <div class="pl-kpi-sub" id="kpiValorSub"></div>
                    </div></div>
                    <div class="pl-kpi"><div class="custom-card pl-card">
                        <div class="pl-kpi-label">Pipeline Ponderado</div>
                        <div class="pl-kpi-valor" id="kpiPonderado">—</div>
                        <div class="pl-kpi-sub" id="kpiPonderadoSub"></div>
                    </div></div>
                    <div class="pl-kpi"><div class="custom-card pl-card">
                        <div class="pl-kpi-label">Ciclo Promedio</div>
                        <div class="pl-kpi-valor" id="kpiCiclo">—</div>
                        <div class="pl-kpi-sub" id="kpiCicloSub"></div>
                    </div></div>
                </div>

                <!-- Barra de herramientas -->
                <div style="display: flex; justify-content: space-between; align-items: center; gap: 10px; margin-bottom: 20px; flex-wrap: wrap;">
                    <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                        <select id="selectorEtapa" class="pl-input" style="min-width: 180px;">
                            <option value="">Todas las etapas</option>
                            @foreach($etapas as $clave => $e)
                                <option value="{{ $clave }}">{{ $e[0] }} ({{ $e[1] }}%)</option>
                            @endforeach
                        </select>
                        <select id="selectorVendedor" class="pl-input" style="min-width: 180px;">
                            <option value="">Todos los responsables</option>
                        </select>
                        <select id="selectorProbabilidad" class="pl-input" style="min-width: 150px;">
                            <option value="">Probabilidad</option>
                            <option value="25">25% o más</option>
                            <option value="50">50% o más</option>
                            <option value="75">75% o más</option>
                            <option value="90">90% o más</option>
                        </select>
                        <label style="font-size:13px;display:flex;align-items:center;gap:5px;color:#495057">
                            <input type="checkbox" id="soloActivas" checked> Solo activas
                        </label>
                    </div>
                    <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                        <a id="btnNueva" href="{{ route('proyectos.activas') }}?nueva=1" class="pl-btn pl-btn-primario">
                            <i class="fas fa-plus"></i> Nueva Oportunidad
                        </a>
                        <button id="btnKanban" type="button" class="pl-btn">
                            <i class="fas fa-columns"></i> <span>Vista Tabla</span>
                        </button>
                        <button id="btnExcel" type="button" class="pl-btn" title="Exportar a Excel">
                            <i class="fas fa-file-excel" style="color: #083CAE;"></i>
                        </button>
                        <div style="position: relative;">
                            <i class="fas fa-search" style="position: absolute; left: 10px; top: 50%; transform: translateY(-50%); color: #083CAE;"></i>
                            <input type="text" id="buscador" placeholder="Buscar oportunidad, cliente..." class="pl-input" style="padding-left: 35px; border-color: #083CAE; width: 220px;">
                        </div>
                    </div>
                </div>

                <!-- Kanban -->
                <div id="vistaKanban" style="margin-bottom: 20px;">
                    <h4 class="pl-titulo"><i class="fas fa-funnel-dollar"></i> Pipeline por Etapa</h4>
                    <div id="kanban" class="pl-kanban"></div>
                </div>

                <!-- Gráficas -->
                <div class="pl-grid" style="margin-bottom: 20px;">
                    <div class="pl-panel">
                        <h4 class="pl-titulo"><i class="fas fa-chart-bar"></i> Valor del Pipeline por Etapa</h4>
                        <div id="graficaEtapas" style="height: 220px; display: flex; align-items: flex-end; gap: 15px; justify-content: center;"></div>
                    </div>
                    <div class="pl-panel">
                        <h4 class="pl-titulo"><i class="fas fa-user-tie"></i> Pipeline por Responsable</h4>
                        <div id="porResponsable"></div>
                    </div>
                </div>

                <!-- Tabla -->
                <div id="vistaTabla" class="pl-panel" style="padding: 0; overflow: hidden;">
                    <div style="max-height: 520px; overflow: auto;">
                        <table class="table" style="width: 100%; font-size: 13px; border-collapse: collapse; margin: 0;">
                            <thead style="position: sticky; top: 0; z-index: 1;">
                                <tr>
                                    <th style="padding: 12px 8px; text-align: left;">Oportunidad</th>
                                    <th style="padding: 12px 8px; text-align: left;">Cliente</th>
                                    <th style="padding: 12px 8px; text-align: left;">Proyecto</th>
                                    <th style="padding: 12px 8px; text-align: center;">Etapa</th>
                                    <th style="padding: 12px 8px; text-align: center;">Prob.</th>
                                    <th style="padding: 12px 8px; text-align: right;">Valor</th>
                                    <th style="padding: 12px 8px; text-align: right;">Ponderado</th>
                                    <th style="padding: 12px 8px; text-align: center;">Cierre</th>
                                    <th style="padding: 12px 8px; text-align: center;">Responsable</th>
                                    <th style="padding: 12px 8px; text-align: center;">Acciones</th>
                                </tr>
                            </thead>
                            <tbody id="tablaOportunidades">
                                <tr><td colspan="10" style="text-align:center;padding:24px;color:#6c757d">
                                    <i class="fas fa-spinner fa-spin"></i> Cargando pipeline...
                                </td></tr>
                            </tbody>
                            <tfoot id="pieTabla"></tfoot>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<style>
    .pl-kpis { display: flex; flex-wrap: wrap; gap: 15px; margin-bottom: 20px; justify-content: center; }
    .pl-kpi { flex: 0 1 calc(25% - 15px); min-width: 180px; }
    .pl-card { border: 2px solid #083CAE; border-radius: 10px; padding: 12px 20px; background: white; box-shadow: 0 2px 4px rgba(0,0,0,0.05); min-height: 90px; text-align: center; }
    .pl-kpi-label { color: #6c757d; font-size: 14px; font-weight: 600; text-transform: uppercase; margin-bottom: 5px; }
    .pl-kpi-valor { color: #000; font-size: 32px; font-weight: bold; line-height: 1.2; }
    .pl-kpi-sub { font-size: 12px; color: #6c757d; margin-top: 2px; }
    .pl-input { padding: 8px 12px; border: 1px solid #ced4da; border-radius: 4px; font-size: 14px; background: white; }
    .pl-btn { background: white; border: 1px solid #083CAE; border-radius: 4px; padding: 8px 12px; cursor: pointer; font-size: 14px; display: inline-flex; align-items: center; gap: 5px; color: #083CAE; text-decoration: none; }
    .pl-btn-primario { background: #083CAE; color: white; }
    .pl-btn-primario:hover { color: white; background: #052a6b; }
    .pl-titulo { color: #083CAE; margin: 0 0 15px 0; font-size: 16px; font-weight: 600; }
    .pl-panel { background: white; border: 1px solid #dee2e6; border-radius: 12px; padding: 20px; }
    .pl-grid { display: grid; grid-template-columns: 2fr 1fr; gap: 20px; }
    .pl-kanban { display: grid; grid-template-columns: repeat(var(--cols, 6), minmax(190px, 1fr)); gap: 10px; overflow-x: auto; padding-bottom: 10px; }
    .pl-col { background: #f8f9fa; border-radius: 8px; border: 1px solid #dee2e6; min-width: 190px; }
    .pl-col-head { color: white; padding: 10px; border-radius: 8px 8px 0 0; display: flex; justify-content: space-between; align-items: center; gap: 6px; }
    .pl-col-head small { display: block; font-size: 11px; opacity: .85; font-weight: 400; }
    .pl-col-body { padding: 10px; min-height: 160px; max-height: 420px; overflow-y: auto; }
    .pl-tarjeta { background: white; border: 1px solid #dee2e6; border-radius: 6px; padding: 10px; margin-bottom: 10px; box-shadow: 0 2px 4px rgba(0,0,0,0.05); cursor: pointer; transition: box-shadow .15s; }
    .pl-tarjeta:hover { box-shadow: 0 4px 10px rgba(8,60,174,.18); }
    .pl-prob { padding: 2px 6px; border-radius: 12px; font-size: 10px; font-weight: 600; }
    .pl-etapa { padding: 3px 8px; border-radius: 12px; font-size: 11px; color: white; white-space: nowrap; }
    .pl-vacio { color: #6c757d; font-size: 12px; text-align: center; padding: 12px; }
    .custom-card { transition: transform 0.2s, box-shadow 0.2s; height: 100%; }
    .custom-card:hover { transform: translateY(-3px); box-shadow: 0 8px 16px rgba(8, 60, 174, 0.15) !important; }
    .table th { white-space: nowrap; font-size: 12px; background-color: #2378e1 !important; color: white; font-weight: 600; }
    .table td { white-space: nowrap; font-size: 12px; color: #000000 !important; padding: 8px; }
    .table tfoot td { font-weight: 700; background: #eef3fb; }
    #tablaOportunidades tr:nth-child(odd) { background-color: #ffffff; }
    #tablaOportunidades tr:nth-child(even) { background-color: #f2f2f2; }
    #tablaOportunidades tr:hover { background-color: #e0e0e0; }
    .pl-accion { color: #083CAE; margin: 0 4px; }
    .pl-accion:hover { transform: scale(1.2); }
    @media (max-width: 992px) { .pl-grid { grid-template-columns: 1fr; } .pl-kpi { flex-basis: 100%; } }
</style>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const URL_DATA = @json(route('ventas.papeline.data'));
    const URL_EXCEL = @json(route('ventas.papeline.excel'));
    const URL_LICITACIONES = @json(route('proyectos.activas'));
    const URL_PDF = @json(url('/proyectos/licitaciones')) + '/';
    const $ = (id) => document.getElementById(id);
    const fmt = new Intl.NumberFormat('es-MX', { style: 'currency', currency: 'MXN', maximumFractionDigits: 0 });
    const corto = (v) => {
        const a = Math.abs(v || 0);
        if (a >= 1e6) return '$' + (a / 1e6).toFixed(1) + 'M';
        if (a >= 1e3) return '$' + (a / 1e3).toFixed(1) + 'K';
        return '$' + a.toFixed(0);
    };
    const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const fecha = (v) => v ? v.slice(0, 10).split('-').reverse().join('/') : '—';
    const probEstilo = (p) => p >= 75 ? 'background:#d4edda;color:#155724' : p >= 40 ? 'background:#fff3cd;color:#856404' : 'background:#f8d7da;color:#721c24';
    let datos = null;
    let vista = 'kanban';

    function visibles() {
        if (!datos) return [];
        const etapa = $('selectorEtapa').value, resp = $('selectorVendedor').value;
        const prob = Number($('selectorProbabilidad').value || 0), soloActivas = $('soloActivas').checked && !etapa;
        const q = $('buscador').value.trim().toLowerCase();
        return datos.oportunidades.filter((o) => (!etapa || o.etapa === etapa) && (!resp || o.responsable === resp) &&
            o.probabilidad >= prob && (!soloActivas || o.activa) &&
            (!q || [o.no_licitacion, o.nombre, o.cliente, o.proyecto, o.responsable].join(' ').toLowerCase().includes(q)));
    }

    function pintarKpis(k) {
        $('kpiActivas').textContent = k.activas;
        const dif = k.nuevas_mes - k.nuevas_mes_ant;
        $('kpiActivasSub').innerHTML = `${k.nuevas_mes} nuevas este mes <span style="color:${dif >= 0 ? '#28a745' : '#dc3545'}">(${dif >= 0 ? '+' : ''}${dif} vs mes ant.)</span>`;
        $('kpiValor').textContent = corto(k.valor_pipeline);
        $('kpiValor').title = fmt.format(k.valor_pipeline);
        $('kpiValorSub').textContent = `${k.cierran_30d} cierran en los próximos 30 días`;
        $('kpiPonderado').textContent = corto(k.ponderado);
        $('kpiPonderado').title = fmt.format(k.ponderado);
        $('kpiPonderadoSub').textContent = `${k.probabilidad_media}% probabilidad media`;
        $('kpiCiclo').textContent = k.ciclo_promedio === null ? '—' : `${k.ciclo_promedio} días`;
        $('kpiCicloSub').textContent = `Publicación → adjudicación · ${k.ganadas} ganadas (${corto(k.monto_ganado)})` +
            (k.tasa_exito === null ? '' : ` · éxito ${k.tasa_exito}%`);
    }

    function tarjeta(o) {
        const dias = o.dias_cierre;
        const aviso = o.activa && dias !== null ? (dias < 0 ? `<span style="color:#dc3545">Venció hace ${-dias} d</span>` : dias <= 7 ? `<span style="color:#fd7e14">Cierra en ${dias} d</span>` : '') : '';
        return `<div class="pl-tarjeta" data-id="${o.id}" title="${esc(o.nombre)}">
            <div style="font-weight:600;font-size:13px">${esc(o.cliente)}</div>
            <div style="font-size:11px;color:#6c757d;margin:5px 0">${esc(o.no_licitacion)} · ${esc(o.nombre)}</div>
            <div style="display:flex;justify-content:space-between;align-items:center">
                <span style="font-size:12px;font-weight:600">${corto(o.monto)}</span>
                <span class="pl-prob" style="${probEstilo(o.probabilidad)}">${o.probabilidad}%</span>
            </div>
            <div style="display:flex;justify-content:space-between;margin-top:8px;font-size:10px;color:#6c757d;gap:6px">
                <span><i class="far fa-calendar"></i> ${fecha(o.fecha_cierre)}</span>
                <span style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><i class="far fa-user"></i> ${esc(o.responsable)}</span>
            </div>
            ${aviso ? `<div style="font-size:10px;margin-top:4px">${aviso}</div>` : ''}
        </div>`;
    }

    function pintarKanban(lista) {
        const etapas = datos.por_etapa.filter((e) => !$('soloActivas').checked || e.activa || $('selectorEtapa').value === e.clave);
        $('kanban').style.setProperty('--cols', etapas.length);
        $('kanban').innerHTML = etapas.map((e) => {
            const items = lista.filter((o) => o.etapa === e.clave);
            const total = items.reduce((s, o) => s + o.monto, 0);
            return `<div class="pl-col">
                <div class="pl-col-head" style="background:${e.color}">
                    <span style="font-weight:600">${esc(e.etiqueta)}<small>${e.probabilidad}% · ${corto(total)}</small></span>
                    <span style="background:rgba(255,255,255,0.25);padding:2px 8px;border-radius:12px">${items.length}</span>
                </div>
                <div class="pl-col-body">${items.map(tarjeta).join('') || '<div class="pl-vacio">Sin oportunidades</div>'}</div>
            </div>`;
        }).join('');
    }

    function pintarGraficas(lista) {
        const etapas = datos.por_etapa.map((e) => {
            const items = lista.filter((o) => o.etapa === e.clave);
            return { ...e, monto: items.reduce((s, o) => s + o.monto, 0), cantidad: items.length };
        }).filter((e) => e.cantidad);
        const max = Math.max(1, ...etapas.map((e) => e.monto));
        $('graficaEtapas').innerHTML = etapas.length ? etapas.map((e) => `
            <div style="text-align:center;width:80px;cursor:pointer" data-etapa="${e.clave}" title="${esc(e.etiqueta)}: ${fmt.format(e.monto)} (${e.cantidad})">
                <div style="font-size:10px;margin-bottom:4px">${corto(e.monto)}</div>
                <div style="height:${Math.max(4, Math.round(e.monto / max * 160))}px;background:${e.color};width:40px;margin:0 auto;border-radius:4px 4px 0 0"></div>
                <div style="margin-top:5px;font-size:11px">${esc(e.etiqueta)}</div>
                <div style="font-size:10px;color:#6c757d">${e.cantidad} op.</div>
            </div>`).join('') : '<div class="pl-vacio" style="align-self:center">Sin oportunidades para los filtros.</div>';

        const porResp = {};
        lista.forEach((o) => { (porResp[o.responsable] ||= { monto: 0, n: 0 }); porResp[o.responsable].monto += o.monto; porResp[o.responsable].n++; });
        const resp = Object.entries(porResp).sort((a, b) => b[1].monto - a[1].monto);
        const maxR = Math.max(1, ...resp.map((r) => r[1].monto));
        const colores = ['#083CAE', '#28a745', '#ffc107', '#17a2b8', '#fd7e14', '#6f42c1'];
        $('porResponsable').innerHTML = resp.length ? resp.slice(0, 8).map(([n, r], i) => `
            <div style="display:flex;align-items:center;margin-bottom:10px;cursor:pointer" data-responsable="${esc(n)}" title="${r.n} oportunidades">
                <div style="width:120px;font-size:13px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">${esc(n)}</div>
                <div style="flex:1;height:8px;background:#e9ecef;border-radius:4px;margin:0 10px">
                    <div style="width:${(r.monto / maxR * 100).toFixed(1)}%;height:8px;background:${colores[i % colores.length]};border-radius:4px"></div>
                </div>
                <div style="font-weight:600;font-size:13px">${corto(r.monto)}</div>
            </div>`).join('') : '<div class="pl-vacio">Sin datos</div>';
    }

    function pintarTabla(lista) {
        const tbody = $('tablaOportunidades');
        if (!lista.length) {
            tbody.innerHTML = '<tr><td colspan="10" style="text-align:center;padding:24px;color:#6c757d">No hay oportunidades para los filtros seleccionados.</td></tr>';
            $('pieTabla').innerHTML = '';
            return;
        }
        tbody.innerHTML = lista.map((o) => `<tr>
            <td><strong>${esc(o.no_licitacion)}</strong> · ${esc(o.nombre)}</td>
            <td>${esc(o.cliente)}</td>
            <td>${esc(o.proyecto || '—')}</td>
            <td style="text-align:center"><span class="pl-etapa" style="background:${o.color}">${esc(o.etapa_label)}</span></td>
            <td style="text-align:center"><span class="pl-prob" style="${probEstilo(o.probabilidad)}">${o.probabilidad}%</span></td>
            <td style="text-align:right">${fmt.format(o.monto)}</td>
            <td style="text-align:right">${fmt.format(o.ponderado)}</td>
            <td style="text-align:center">${fecha(o.fecha_cierre)}</td>
            <td style="text-align:center">${esc(o.responsable)}</td>
            <td style="text-align:center">
                <a class="pl-accion" href="${URL_LICITACIONES}?ver=${o.id}" title="Ver en Licitaciones"><i class="fas fa-eye"></i></a>
                <a class="pl-accion" href="${URL_PDF}${o.id}/pdf" target="_blank" title="Ficha PDF"><i class="fas fa-file-pdf"></i></a>
            </td>
        </tr>`).join('');
        const tot = lista.reduce((s, o) => s + o.monto, 0), pond = lista.reduce((s, o) => s + o.ponderado, 0);
        $('pieTabla').innerHTML = `<tr><td colspan="5">Total (${lista.length} oportunidades)</td>
            <td style="text-align:right">${fmt.format(tot)}</td><td style="text-align:right">${fmt.format(pond)}</td><td colspan="3"></td></tr>`;
    }

    function pintar() {
        const lista = visibles();
        pintarKanban(lista);
        pintarGraficas(lista);
        pintarTabla(lista);
        $('vistaKanban').style.display = vista === 'kanban' ? '' : 'none';
        $('btnKanban').querySelector('span').textContent = vista === 'kanban' ? 'Vista Tabla' : 'Vista Kanban';
    }

    async function cargar() {
        try {
            const res = await fetch(URL_DATA, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
            const json = await res.json();
            if (!res.ok || !json.success) throw new Error(json.message || 'No se pudo cargar el pipeline');
            datos = json;
            const sel = $('selectorVendedor');
            [...new Set(json.oportunidades.map((o) => o.responsable))].sort().forEach((r) => sel.add(new Option(r, r)));
            pintarKpis(json.kpis);
            pintar();
        } catch (e) {
            $('tablaOportunidades').innerHTML = `<tr><td colspan="10" style="text-align:center;padding:24px;color:#dc3545 !important">${esc(e.message)}</td></tr>`;
        }
    }

    ['selectorEtapa', 'selectorVendedor', 'selectorProbabilidad', 'soloActivas'].forEach((id) => $(id).addEventListener('change', pintar));
    $('buscador').addEventListener('input', pintar);
    $('btnKanban').addEventListener('click', () => {
        vista = vista === 'kanban' ? 'tabla' : 'kanban';
        pintar();
        if (vista === 'tabla') $('vistaTabla').scrollIntoView({ behavior: 'smooth' });
    });
    $('btnExcel').addEventListener('click', () => {
        const p = new URLSearchParams();
        if ($('selectorEtapa').value) p.set('etapa', $('selectorEtapa').value);
        if ($('selectorVendedor').value) p.set('responsable', $('selectorVendedor').value);
        window.location.href = URL_EXCEL + (p.toString() ? '?' + p : '');
    });
    document.addEventListener('click', (e) => {
        const t = e.target.closest('.pl-tarjeta');
        if (t) { window.location.href = `${URL_LICITACIONES}?ver=${t.dataset.id}`; return; }
        const et = e.target.closest('[data-etapa]');
        if (et) { $('selectorEtapa').value = et.dataset.etapa; pintar(); return; }
        const r = e.target.closest('[data-responsable]');
        if (r) { $('selectorVendedor').value = r.dataset.responsable; pintar(); }
    });

    cargar();
});
</script>
@endsection
