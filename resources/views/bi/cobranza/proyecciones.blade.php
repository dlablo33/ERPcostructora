@extends('layouts.navigation')

@section('content')
<div class="min-h-screen bg-gray-50 text-gray-800">
    <section class="content container-fluid py-3">
        <div class="semaforo card mt-2">
            <div class="semaforo card-header" style="background-color: #f4f6f9; border-bottom: 2px solid #083CAE; padding: 15px 20px;">
                <h2 style="color: #083CAE; font-weight: bold; margin: 0; font-size: 24px; text-align: center;">
                    Proyección de Flujo
                </h2>
            </div>

            <div class="card-body p-4">
                <!-- KPIs -->
                <div class="pf-kpis">
                    <div class="pf-kpi" data-detalle="saldo_bancos">
                        <div class="custom-card pf-card">
                            <div class="pf-kpi-label">Saldo en Bancos</div>
                            <div class="pf-kpi-valor" data-kpi="saldo_bancos">—</div>
                            <div class="pf-kpi-sub">Saldo actual de cuentas</div>
                        </div>
                    </div>
                    <div class="pf-kpi" data-detalle="ingresos">
                        <div class="custom-card pf-card">
                            <div class="pf-kpi-label">Ingresos Proyectados</div>
                            <div class="pf-kpi-valor" style="color:#28a745" data-kpi="ingresos">—</div>
                            <div class="pf-kpi-sub">Vencido por cobrar: <span data-kpi="ingresos_vencidos">—</span></div>
                        </div>
                    </div>
                    <div class="pf-kpi" data-detalle="egresos">
                        <div class="custom-card pf-card">
                            <div class="pf-kpi-label">Egresos Proyectados</div>
                            <div class="pf-kpi-valor" style="color:#dc3545" data-kpi="egresos">—</div>
                            <div class="pf-kpi-sub">Vencido por pagar: <span data-kpi="egresos_vencidos">—</span></div>
                        </div>
                    </div>
                    <div class="pf-kpi" data-detalle="saldo_final">
                        <div class="custom-card pf-card">
                            <div class="pf-kpi-label">Saldo Final Proyectado</div>
                            <div class="pf-kpi-valor" data-kpi="saldo_final">—</div>
                            <div class="pf-kpi-sub">Flujo neto: <span data-kpi="neto">—</span></div>
                        </div>
                    </div>
                </div>

                <!-- Filtros -->
                <div style="display: flex; justify-content: space-between; align-items: center; gap: 10px; margin-bottom: 20px; flex-wrap: wrap;">
                    <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                        <select id="selectorPeriodo" class="pf-input" style="min-width: 150px;">
                            <option value="3">Próximos 3 meses</option>
                            <option value="6" selected>Próximos 6 meses</option>
                            <option value="12">Próximos 12 meses</option>
                            <option value="personalizado">Personalizado</option>
                        </select>
                        <select id="selectorProyecto" class="pf-input" style="min-width: 200px; max-width: 260px;">
                            <option value="">Todos los proyectos</option>
                            @foreach($proyectos as $p)
                                <option value="{{ $p->id }}">{{ $p->nombre }}</option>
                            @endforeach
                        </select>
                        <select id="selectorTipo" class="pf-input" style="min-width: 150px;">
                            <option value="">Todos los conceptos</option>
                            <option value="ingreso">Ingresos</option>
                            <option value="egreso">Egresos</option>
                        </select>
                        <input type="date" id="fechaInicio" class="pf-input" style="width: 150px;">
                        <input type="date" id="fechaFin" class="pf-input" style="width: 150px;">
                        <button type="button" id="btnAplicar" class="pf-btn"><i class="fas fa-filter"></i> Aplicar</button>
                    </div>
                    <div style="position: relative;">
                        <i class="fas fa-search" style="position: absolute; left: 10px; top: 50%; transform: translateY(-50%); color: #083CAE;"></i>
                        <input type="text" id="buscador" placeholder="Buscar proyecto, concepto, tercero..." class="pf-input" style="padding-left: 35px; border-color: #083CAE; width: 260px;">
                    </div>
                </div>

                <!-- Gráfica principal -->
                <div class="pf-panel" style="margin-bottom: 20px;">
                    <h4 class="pf-titulo"><i class="fas fa-chart-line"></i> <span id="tituloGrafica">Proyección de Flujo</span></h4>
                    <div id="graficaFlujo" style="min-height: 240px;"></div>
                    <div style="display: flex; justify-content: center; gap: 30px; margin-top: 10px; flex-wrap: wrap;">
                        <span class="pf-leyenda"><span style="background:#28a745"></span> Ingresos</span>
                        <span class="pf-leyenda"><span style="background:#dc3545"></span> Egresos</span>
                        <span class="pf-leyenda"><span style="background:#083CAE"></span> Saldo acumulado</span>
                    </div>
                </div>

                <!-- Por proyecto / Composición -->
                <div class="pf-grid-2" style="margin-bottom: 20px;">
                    <div class="pf-panel">
                        <h4 class="pf-titulo"><i class="fas fa-chart-bar"></i> Flujo Proyectado por Proyecto</h4>
                        <div id="porProyecto" style="display: flex; flex-direction: column; gap: 12px;"></div>
                    </div>
                    <div class="pf-panel">
                        <h4 class="pf-titulo"><i class="fas fa-chart-pie"></i> Composición de Flujo</h4>
                        <div class="pf-grid-2" style="gap: 20px;">
                            <div>
                                <h5 style="color: #28a745; margin: 0 0 10px 0; font-size: 14px;">Ingresos <span data-kpi="ingresos"></span></h5>
                                <div id="compIngresos"></div>
                            </div>
                            <div>
                                <h5 style="color: #dc3545; margin: 0 0 10px 0; font-size: 14px;">Egresos <span data-kpi="egresos"></span></h5>
                                <div id="compEgresos"></div>
                            </div>
                        </div>
                        <div style="margin-top: 15px; padding-top: 10px; border-top: 1px solid #dee2e6; display: flex; justify-content: space-between; align-items: center;">
                            <span style="font-size: 14px; font-weight: 600;">Flujo Neto</span>
                            <span style="font-size: 18px; font-weight: 700;" data-kpi="neto" data-signo="1">—</span>
                        </div>
                    </div>
                </div>

                <!-- Próximos movimientos -->
                <div class="pf-grid-2" style="margin-bottom: 20px;">
                    <div class="pf-panel">
                        <h4 class="pf-titulo" style="color:#28a745"><i class="fas fa-arrow-down"></i> Próximos Ingresos Importantes</h4>
                        <div id="proximosIngresos" class="pf-lista"></div>
                    </div>
                    <div class="pf-panel">
                        <h4 class="pf-titulo" style="color:#dc3545"><i class="fas fa-arrow-up"></i> Próximos Egresos Importantes</h4>
                        <div id="proximosEgresos" class="pf-lista"></div>
                    </div>
                </div>

                <!-- Detalle -->
                <div class="pf-panel" style="padding: 0; overflow: hidden;">
                    <div style="max-height: 520px; overflow: auto;">
                        <table class="table" style="width: 100%; font-size: 13px; border-collapse: collapse; margin: 0;">
                            <thead style="position: sticky; top: 0; z-index: 1;">
                                <tr>
                                    <th style="padding: 12px 8px; text-align: left;">Fecha</th>
                                    <th style="padding: 12px 8px; text-align: left;">Proyecto</th>
                                    <th style="padding: 12px 8px; text-align: left;">Concepto</th>
                                    <th style="padding: 12px 8px; text-align: left;">Cliente / Proveedor</th>
                                    <th style="padding: 12px 8px; text-align: left;">Categoría</th>
                                    <th style="padding: 12px 8px; text-align: right;">Ingresos</th>
                                    <th style="padding: 12px 8px; text-align: right;">Egresos</th>
                                    <th style="padding: 12px 8px; text-align: center;">Detalle</th>
                                </tr>
                            </thead>
                            <tbody id="tablaPartidas">
                                <tr><td colspan="8" style="text-align:center;padding:24px;color:#6c757d">
                                    <i class="fas fa-spinner fa-spin"></i> Cargando proyección...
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

<!-- Modal -->
<div id="modalVerDetalle" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.8); z-index: 26000; align-items: center; justify-content: center;">
    <div style="background-color: white; border-radius: 8px; width: 90%; max-width: 640px; max-height: 80vh; overflow-y: auto;">
        <div style="padding: 15px 20px; border-bottom: 1px solid #dee2e6; display: flex; justify-content: space-between; align-items: center; background: linear-gradient(135deg, #083CAE 0%, #052a6b 100%); border-radius: 8px 8px 0 0;">
            <h3 style="margin: 0; color: white; display: flex; align-items: center; gap: 10px; font-size: 18px;">
                <i class="fas fa-info-circle"></i> <span id="modalTitulo">Detalle de Proyección</span>
            </h3>
            <button id="btnCerrarModal" type="button" style="background: rgba(255,255,255,0.2); border: none; font-size: 20px; cursor: pointer; color: white; width: 36px; height: 36px; border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div style="padding: 20px;" id="modalContenido"></div>
    </div>
</div>

<style>
    .pf-kpis { display: flex; flex-wrap: wrap; gap: 15px; margin-bottom: 20px; justify-content: center; }
    .pf-kpi { flex: 0 1 calc(25% - 15px); min-width: 180px; cursor: pointer; }
    .pf-card { border: 2px solid #083CAE; border-radius: 10px; padding: 12px 20px; background: white; box-shadow: 0 2px 4px rgba(0,0,0,0.05); min-height: 90px; text-align: center; }
    .pf-kpi-label { color: #6c757d; font-size: 14px; font-weight: 600; text-transform: uppercase; margin-bottom: 5px; }
    .pf-kpi-valor { color: #000; font-size: 28px; font-weight: bold; line-height: 1.2; }
    .pf-kpi-sub { color: #6c757d; font-size: 12px; margin-top: 4px; }
    .pf-input { padding: 8px 12px; border: 1px solid #ced4da; border-radius: 4px; font-size: 14px; background: white; }
    .pf-btn { padding: 8px 14px; background: #083CAE; color: white; border: none; border-radius: 4px; font-size: 14px; cursor: pointer; }
    .pf-btn:disabled { opacity: .6; cursor: wait; }
    .pf-panel { background: white; border: 1px solid #dee2e6; border-radius: 12px; padding: 15px; }
    .pf-titulo { color: #083CAE; margin: 0 0 15px 0; font-size: 15px; font-weight: 600; }
    .pf-grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
    .pf-leyenda { font-size: 12px; display: flex; align-items: center; gap: 5px; }
    .pf-leyenda span { display: inline-block; width: 12px; height: 12px; }
    .pf-lista { display: flex; flex-direction: column; gap: 12px; }
    .pf-item { display: flex; align-items: center; gap: 10px; cursor: pointer; }
    .pf-item:hover { background: #f8f9fa; }
    .pf-punto { width: 8px; height: 8px; border-radius: 50%; flex: none; }
    .pf-vacio { color: #6c757d; font-size: 13px; text-align: center; padding: 16px; }
    .pf-tag { display: inline-block; padding: 2px 6px; border-radius: 4px; font-size: 10px; font-weight: 600; }
    .custom-card { transition: transform 0.2s, box-shadow 0.2s; height: 100%; }
    .custom-card:hover { transform: translateY(-3px); box-shadow: 0 8px 16px rgba(8, 60, 174, 0.15) !important; }
    .table th { white-space: nowrap; font-size: 12px; background-color: #2378e1 !important; color: white; font-weight: 600; }
    .table td { white-space: nowrap; font-size: 12px; color: #000000 !important; padding: 8px; }
    .table tfoot td { font-weight: 700; background: #eef3fb; }
    #tablaPartidas tr:nth-child(odd) { background-color: #ffffff; }
    #tablaPartidas tr:nth-child(even) { background-color: #f2f2f2; }
    #tablaPartidas tr:hover { background-color: #e0e0e0; }
    #tablaPartidas tr { cursor: pointer; }
    @media (max-width: 768px) {
        .pf-grid-2 { grid-template-columns: 1fr; }
        .pf-kpi { flex-basis: 100%; }
    }
</style>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const URL_DATA = @json(route('cobranza.proyecciones.data'));
    const $ = (id) => document.getElementById(id);
    const fmt = new Intl.NumberFormat('es-MX', { style: 'currency', currency: 'MXN', maximumFractionDigits: 0 });
    const fmt2 = new Intl.NumberFormat('es-MX', { style: 'currency', currency: 'MXN' });
    const corto = (v) => {
        const a = Math.abs(v), s = v < 0 ? '-' : '';
        if (a >= 1e6) return s + '$' + (a / 1e6).toFixed(1) + 'M';
        if (a >= 1e3) return s + '$' + (a / 1e3).toFixed(1) + 'K';
        return s + '$' + a.toFixed(0);
    };
    const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const fecha = (v) => v ? v.slice(0, 10).split('-').reverse().join('/') : '—';
    const ymd = (d) => d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
    let datos = null;

    function rangoPeriodo(meses) {
        const hoy = new Date();
        const ini = new Date(hoy.getFullYear(), hoy.getMonth(), 1);
        const fin = new Date(hoy.getFullYear(), hoy.getMonth() + Number(meses), 0);
        $('fechaInicio').value = ymd(ini);
        $('fechaFin').value = ymd(fin);
    }

    function partidasVisibles() {
        if (!datos) return [];
        const tipo = $('selectorTipo').value;
        const q = $('buscador').value.trim().toLowerCase();
        return datos.partidas.filter((p) => (!tipo || p.tipo === tipo) &&
            (!q || [p.proyecto, p.concepto, p.tercero, p.categoria, p.referencia].join(' ').toLowerCase().includes(q)));
    }

    function pintarKpis(k) {
        document.querySelectorAll('[data-kpi]').forEach((el) => {
            const v = k[el.dataset.kpi] ?? 0;
            el.textContent = el.classList.contains('pf-kpi-valor') ? corto(v) : fmt.format(v);
            el.title = fmt2.format(v);
            if (el.dataset.signo) el.style.color = v >= 0 ? '#28a745' : '#dc3545';
        });
        document.querySelector('[data-kpi="saldo_final"]').style.color = k.saldo_final >= 0 ? '#000' : '#dc3545';
    }

    function pintarGrafica(meses) {
        const cont = $('graficaFlujo');
        if (!meses.length) { cont.innerHTML = '<div class="pf-vacio">Sin meses en el periodo.</div>'; return; }
        const W = 760, H = 240, PL = 70, PB = 30, PT = 10;
        const max = Math.max(1, ...meses.map((m) => Math.max(m.ingresos, m.egresos)));
        const saldos = meses.map((m) => m.saldo);
        const sMin = Math.min(...saldos), sMax = Math.max(...saldos), sRango = (sMax - sMin) || Math.abs(sMax) || 1;
        const paso = (W - PL - 10) / meses.length, ancho = Math.min(28, paso / 3);
        const y = (v) => PT + (H - PT - PB) * (1 - v / max);
        const ys = (v) => PT + (H - PT - PB) * (1 - (v - sMin + sRango * 0.1) / (sRango * 1.2));
        let svg = `<svg width="100%" viewBox="0 0 ${W} ${H}" preserveAspectRatio="xMidYMid meet" style="max-height:260px">`;
        [0, 0.5, 1].forEach((f) => {
            const yy = y(max * f);
            svg += `<line x1="${PL}" x2="${W - 10}" y1="${yy}" y2="${yy}" stroke="#eef0f3"/>` +
                `<text x="${PL - 6}" y="${yy + 4}" font-size="10" text-anchor="end" fill="#6c757d">${corto(max * f)}</text>`;
        });
        const puntos = [];
        meses.forEach((m, i) => {
            const cx = PL + paso * i + paso / 2;
            svg += `<rect x="${cx - ancho - 1}" y="${y(m.ingresos)}" width="${ancho}" height="${H - PB - y(m.ingresos)}" fill="#28a745" rx="2"><title>${m.etiqueta} · Ingresos ${fmt2.format(m.ingresos)}</title></rect>`;
            svg += `<rect x="${cx + 1}" y="${y(m.egresos)}" width="${ancho}" height="${H - PB - y(m.egresos)}" fill="#dc3545" rx="2"><title>${m.etiqueta} · Egresos ${fmt2.format(m.egresos)}</title></rect>`;
            svg += `<text x="${cx}" y="${H - 10}" font-size="10" text-anchor="middle" fill="#6c757d">${esc(m.etiqueta)}</text>`;
            puntos.push([cx, ys(m.saldo), m]);
        });
        svg += `<polyline points="${puntos.map((p) => p[0] + ',' + p[1]).join(' ')}" fill="none" stroke="#083CAE" stroke-width="2.5"/>`;
        puntos.forEach(([cx, cy, m]) => {
            svg += `<circle cx="${cx}" cy="${cy}" r="4" fill="#083CAE"><title>${m.etiqueta} · Saldo acumulado ${fmt2.format(m.saldo)}</title></circle>`;
        });
        cont.innerHTML = svg + '</svg>';
    }

    function pintarPorProyecto(lista) {
        const cont = $('porProyecto');
        if (!lista.length) { cont.innerHTML = '<div class="pf-vacio">Sin movimientos proyectados.</div>'; return; }
        const max = Math.max(...lista.map((p) => p.ingresos + p.egresos)) || 1;
        cont.innerHTML = lista.slice(0, 8).map((p) => {
            const total = p.ingresos + p.egresos, pctIng = total ? p.ingresos / total * 100 : 0;
            return `<div class="pf-item" data-proyecto="${esc(p.nombre)}" style="display:block">
                <div style="display:flex;justify-content:space-between;margin-bottom:3px">
                    <span style="font-size:13px">${esc(p.nombre)}</span>
                    <span style="font-size:13px;font-weight:600;color:${p.neto >= 0 ? '#28a745' : '#dc3545'}">${corto(p.neto)}</span>
                </div>
                <div style="width:100%;height:8px;background:#e9ecef;border-radius:4px">
                    <div style="width:${(total / max * 100).toFixed(1)}%;height:8px;border-radius:4px;background:linear-gradient(90deg,#28a745 ${pctIng.toFixed(1)}%,#dc3545 ${pctIng.toFixed(1)}%)"></div>
                </div>
                <div style="display:flex;justify-content:space-between;font-size:10px;color:#6c757d;margin-top:2px">
                    <span>↓ ${corto(p.ingresos)}</span><span>↑ ${corto(p.egresos)}</span>
                </div>
            </div>`;
        }).join('');
    }

    function pintarComposicion(id, lista, color) {
        const total = lista.reduce((s, c) => s + c.monto, 0);
        $(id).innerHTML = lista.length ? lista.map((c) => {
            const pct = total ? Math.round(c.monto / total * 100) : 0;
            return `<div style="margin-bottom:8px">
                <div style="display:flex;justify-content:space-between;margin-bottom:2px;gap:6px">
                    <span style="font-size:12px">${esc(c.nombre)} (${c.cantidad})</span>
                    <span style="font-size:12px;font-weight:600;white-space:nowrap">${corto(c.monto)} (${pct}%)</span>
                </div>
                <div style="width:100%;height:6px;background:#e9ecef;border-radius:4px">
                    <div style="width:${pct}%;height:6px;background:${color};border-radius:4px"></div>
                </div>
            </div>`;
        }).join('') : '<div class="pf-vacio">Sin partidas.</div>';
    }

    function pintarProximos(id, tipo, color) {
        const hoy = ymd(new Date());
        const lista = partidasVisibles().filter((p) => p.tipo === tipo)
            .sort((a, b) => b.monto - a.monto).slice(0, 5)
            .sort((a, b) => a.fecha_proyectada.localeCompare(b.fecha_proyectada));
        $(id).innerHTML = lista.length ? lista.map((p) => `
            <div class="pf-item" data-idx="${datos.partidas.indexOf(p)}">
                <div class="pf-punto" style="background:${p.vencido ? '#ffc107' : color}"></div>
                <div style="flex:1;min-width:0">
                    <div style="font-weight:600;font-size:13px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">${esc(p.concepto)} - ${esc(p.proyecto)}</div>
                    <div style="font-size:11px;color:#6c757d">${fecha(p.fecha)} • ${esc(p.tercero)}${p.vencido ? ' • <b style="color:#b8860b">Vencido</b>' : ''}</div>
                </div>
                <div style="font-weight:600;color:${color};white-space:nowrap">${corto(p.monto)}</div>
            </div>`).join('') : '<div class="pf-vacio">Sin partidas en el periodo.</div>';
    }

    function pintarTabla() {
        const filas = partidasVisibles();
        const tbody = $('tablaPartidas');
        if (!filas.length) {
            tbody.innerHTML = '<tr><td colspan="8" style="text-align:center;padding:24px;color:#6c757d">No hay partidas para los filtros seleccionados.</td></tr>';
            $('pieTabla').innerHTML = '';
            return;
        }
        let ing = 0, egr = 0;
        tbody.innerHTML = filas.map((p) => {
            const esIng = p.tipo === 'ingreso';
            esIng ? ing += p.monto : egr += p.monto;
            return `<tr data-idx="${datos.partidas.indexOf(p)}">
                <td>${fecha(p.fecha_proyectada)}${p.vencido ? ' <span class="pf-tag" style="background:#fff3cd;color:#856404" title="Vencía el ' + fecha(p.fecha) + '">Vencido</span>' : ''}</td>
                <td>${esc(p.proyecto)}</td>
                <td>${esc(p.concepto)}</td>
                <td>${esc(p.tercero)}</td>
                <td>${esc(p.categoria)}</td>
                <td style="text-align:right;color:#28a745 !important">${esIng ? fmt2.format(p.monto) : ''}</td>
                <td style="text-align:right;color:#dc3545 !important">${esIng ? '' : fmt2.format(p.monto)}</td>
                <td style="text-align:center"><i class="fas fa-eye" style="color:#083CAE"></i></td>
            </tr>`;
        }).join('');
        $('pieTabla').innerHTML = `<tr><td colspan="5">Total (${filas.length} partidas) · Neto ${fmt2.format(ing - egr)}</td>
            <td style="text-align:right">${fmt2.format(ing)}</td><td style="text-align:right">${fmt2.format(egr)}</td><td></td></tr>`;
    }

    function pintarListas() {
        pintarProximos('proximosIngresos', 'ingreso', '#28a745');
        pintarProximos('proximosEgresos', 'egreso', '#dc3545');
        pintarTabla();
    }

    function abrirModal(titulo, html) {
        $('modalTitulo').textContent = titulo;
        $('modalContenido').innerHTML = html;
        $('modalVerDetalle').style.display = 'flex';
        document.body.style.overflow = 'hidden';
    }
    function cerrarModal() {
        $('modalVerDetalle').style.display = 'none';
        document.body.style.overflow = '';
    }

    function detallePartida(p) {
        const campo = (l, v) => `<div><div style="color:#6c757d;font-size:12px">${l}</div><div style="font-size:15px;font-weight:600">${v}</div></div>`;
        abrirModal(p.concepto, `<div style="display:grid;grid-template-columns:1fr 1fr;gap:15px">
            ${campo('Tipo', p.tipo === 'ingreso' ? '<span style="color:#28a745">Ingreso</span>' : '<span style="color:#dc3545">Egreso</span>')}
            ${campo('Monto', fmt2.format(p.monto))}
            ${campo('Proyecto', esc(p.proyecto))}
            ${campo(p.tipo === 'ingreso' ? 'Cliente' : 'Proveedor', esc(p.tercero))}
            ${campo('Categoría', esc(p.categoria))}
            ${campo('Estatus', esc(p.estatus || '—'))}
            ${campo('Fecha esperada', fecha(p.fecha))}
            ${campo('Proyectado en', fecha(p.fecha_proyectada) + (p.vencido ? ' <span class="pf-tag" style="background:#fff3cd;color:#856404">Vencido</span>' : ''))}
        </div>`);
    }

    function detalleMensual(titulo, campo, color) {
        const filas = datos.meses.map((m) => `<div style="display:flex;justify-content:space-between;padding:6px 0;border-bottom:1px solid #f1f1f1">
            <span>${esc(m.etiqueta)}</span><span style="font-weight:600;color:${color}">${fmt2.format(m[campo])}</span></div>`).join('');
        abrirModal(titulo, `<div style="text-align:center;margin-bottom:16px">
            <div style="font-size:34px;font-weight:bold;color:#083CAE">${fmt2.format(datos.kpis[campo === 'saldo' ? 'saldo_final' : campo] ?? 0)}</div>
            <div style="color:#6c757d">${fecha(datos.periodo.inicio)} al ${fecha(datos.periodo.fin)}</div></div>
            <h4 style="color:#083CAE;font-size:15px">Distribución por mes</h4>${filas}`);
    }

    async function cargar() {
        const btn = $('btnAplicar');
        if ($('fechaInicio').value && $('fechaFin').value && $('fechaInicio').value > $('fechaFin').value) {
            alert('La fecha inicio no puede ser mayor que la fecha fin');
            return;
        }
        btn.disabled = true;
        const p = new URLSearchParams({ fecha_inicio: $('fechaInicio').value, fecha_fin: $('fechaFin').value });
        if ($('selectorProyecto').value) p.set('proyecto_id', $('selectorProyecto').value);
        try {
            const res = await fetch(URL_DATA + '?' + p, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
            const json = await res.json();
            if (!res.ok || !json.success) throw new Error(json.message || 'No se pudo cargar la proyección');
            datos = json;
            $('tituloGrafica').textContent = `Proyección de Flujo · ${fecha(json.periodo.inicio)} al ${fecha(json.periodo.fin)}`;
            pintarKpis(json.kpis);
            pintarGrafica(json.meses);
            pintarPorProyecto(json.por_proyecto);
            pintarComposicion('compIngresos', json.composicion.ingresos, '#28a745');
            pintarComposicion('compEgresos', json.composicion.egresos, '#dc3545');
            pintarListas();
        } catch (e) {
            $('tablaPartidas').innerHTML = `<tr><td colspan="8" style="text-align:center;padding:24px;color:#dc3545 !important">${esc(e.message)}</td></tr>`;
        } finally {
            btn.disabled = false;
        }
    }

    // Eventos
    $('selectorPeriodo').addEventListener('change', function () {
        if (this.value !== 'personalizado') { rangoPeriodo(this.value); cargar(); }
        else $('fechaInicio').focus();
    });
    ['fechaInicio', 'fechaFin'].forEach((id) => $(id).addEventListener('change', () => { $('selectorPeriodo').value = 'personalizado'; }));
    $('selectorProyecto').addEventListener('change', cargar);
    $('btnAplicar').addEventListener('click', cargar);
    $('selectorTipo').addEventListener('change', pintarListas);
    $('buscador').addEventListener('input', pintarListas);
    $('btnCerrarModal').addEventListener('click', cerrarModal);
    $('modalVerDetalle').addEventListener('click', (e) => { if (e.target.id === 'modalVerDetalle') cerrarModal(); });
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') cerrarModal(); });

    document.addEventListener('click', (e) => {
        const item = e.target.closest('[data-idx]');
        if (item && datos) { detallePartida(datos.partidas[item.dataset.idx]); return; }
        const proy = e.target.closest('[data-proyecto]');
        if (proy) { $('buscador').value = proy.dataset.proyecto; pintarListas(); $('tablaPartidas').scrollIntoView({ behavior: 'smooth', block: 'center' }); return; }
        const kpi = e.target.closest('[data-detalle]');
        if (kpi && datos) {
            const d = kpi.dataset.detalle;
            if (d === 'ingresos') detalleMensual('Ingresos proyectados', 'ingresos', '#28a745');
            else if (d === 'egresos') detalleMensual('Egresos proyectados', 'egresos', '#dc3545');
            else if (d === 'saldo_final') detalleMensual('Saldo acumulado proyectado', 'saldo', '#083CAE');
            else abrirModal('Saldo en bancos', `<div style="text-align:center"><div style="font-size:34px;font-weight:bold;color:#083CAE">${fmt2.format(datos.kpis.saldo_bancos)}</div>
                <div style="color:#6c757d;margin-top:8px">Suma del saldo actual de las cuentas bancarias. Es el punto de partida de la proyección.</div></div>`);
        }
    });

    rangoPeriodo(6);
    cargar();
});
</script>
@endsection
