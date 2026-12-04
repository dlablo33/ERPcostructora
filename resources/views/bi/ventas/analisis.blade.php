@extends('layouts.navigation')

@section('content')
<link rel="stylesheet" href="{{ asset('css/erp-reporte-impresion.css') }}?v={{ filemtime(public_path('css/erp-reporte-impresion.css')) }}">
<div class="min-h-screen bg-gray-50 text-gray-800 erp-reporte">
    <section class="content container-fluid py-3">
        <div class="semaforo card mt-2">
            <div class="card-header" style="background:#f4f6f9;border-bottom:2px solid #083CAE;padding:15px 20px;">
                <h2 style="color:#083CAE;font-weight:bold;margin:0;font-size:24px;text-align:center;">Análisis de Ventas</h2>
            </div>

            <div class="card-body p-4">
                {{-- ============ KPIs ============ --}}
                <div style="display:flex;flex-wrap:wrap;gap:15px;margin-bottom:20px;justify-content:center;">
                    <div style="flex:0 1 calc(25% - 15px);min-width:150px;">
                        <div class="custom-card" style="border:2px solid #083CAE;border-radius:10px;padding:12px 20px;background:#fff;min-height:90px;text-align:center;display:flex;flex-direction:column;justify-content:center;">
                            <div style="color:#6c757d;font-size:14px;font-weight:600;text-transform:uppercase;">Ventas Totales</div>
                            <div id="kpi-ventas" style="color:#000;font-size:36px;font-weight:bold;">$0</div>
                        </div>
                    </div>
                    <div style="flex:0 1 calc(25% - 15px);min-width:150px;">
                        <div class="custom-card" style="border:2px solid #083CAE;border-radius:10px;padding:12px 20px;background:#fff;min-height:90px;text-align:center;display:flex;flex-direction:column;justify-content:center;">
                            <div style="color:#6c757d;font-size:14px;font-weight:600;text-transform:uppercase;">Unidades Vendidas</div>
                            <div id="kpi-unidades" style="color:#000;font-size:36px;font-weight:bold;">0</div>
                        </div>
                    </div>
                    <div style="flex:0 1 calc(25% - 15px);min-width:150px;">
                        <div class="custom-card" style="border:2px solid #083CAE;border-radius:10px;padding:12px 20px;background:#fff;min-height:90px;text-align:center;display:flex;flex-direction:column;justify-content:center;">
                            <div style="color:#6c757d;font-size:14px;font-weight:600;text-transform:uppercase;">Ticket Promedio</div>
                            <div id="kpi-ticket" style="color:#000;font-size:36px;font-weight:bold;">$0</div>
                        </div>
                    </div>
                    <div style="flex:0 1 calc(25% - 15px);min-width:150px;">
                        <div class="custom-card" style="border:2px solid #083CAE;border-radius:10px;padding:12px 20px;background:#fff;min-height:90px;text-align:center;display:flex;flex-direction:column;justify-content:center;">
                            <div style="color:#6c757d;font-size:14px;font-weight:600;text-transform:uppercase;">Tasa Conversión</div>
                            <div id="kpi-tasa" style="color:#000;font-size:36px;font-weight:bold;">0%</div>
                        </div>
                    </div>
                </div>

                {{-- ============ FILTROS ============ --}}
                <div class="erp-no-print" style="display:flex;justify-content:space-between;align-items:center;gap:10px;margin-bottom:20px;flex-wrap:wrap;">
                    <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
                        <select id="selectorProyecto" style="padding:8px 12px;border:1px solid #ced4da;border-radius:4px;font-size:14px;min-width:220px;">
                            <option value="">Todos los proyectos</option>
                        </select>

                        <input type="date" id="fechaInicio" style="padding:6px 10px;border:1px solid #ced4da;border-radius:4px;font-size:14px;">
                        <input type="date" id="fechaFin"    style="padding:6px 10px;border:1px solid #ced4da;border-radius:4px;font-size:14px;">

                        <button id="btnAplicar" style="background:#083CAE;color:#fff;border:none;border-radius:4px;padding:8px 14px;cursor:pointer;font-size:14px;">
                            <i class="fas fa-search"></i> Aplicar
                        </button>
                        <button id="btnLimpiar" style="background:#fff;color:#6c757d;border:1px solid #ced4da;border-radius:4px;padding:8px 14px;cursor:pointer;font-size:14px;">
                            <i class="fas fa-times"></i> Limpiar
                        </button>
                    </div>

                    <div style="display:flex;align-items:center;gap:10px;">
                        <button id="btnExcel" style="background:#fff;border:1px solid #083CAE;border-radius:4px;padding:8px 12px;cursor:pointer;color:#083CAE;" title="Exportar">
                            <i class="fas fa-file-excel"></i>
                        </button>
                        <button id="btnReporte" style="background:#fff;border:1px solid #28a745;border-radius:4px;padding:8px 12px;cursor:pointer;color:#28a745;" title="Reporte">
                            <i class="fas fa-file-pdf"></i>
                        </button>
                        <div style="position:relative;">
                            <i class="fas fa-search" style="position:absolute;left:10px;top:50%;transform:translateY(-50%);color:#083CAE;"></i>
                            <input type="text" id="buscador" placeholder="Buscar cliente, proyecto..." style="padding:8px 8px 8px 35px;border:1px solid #083CAE;border-radius:4px;font-size:14px;width:220px;">
                        </div>
                    </div>
                </div>

                {{-- ============ GRÁFICOS ============ --}}
                <div style="display:grid;grid-template-columns:2fr 1fr;gap:20px;margin-bottom:20px;">
                    <div style="background:#fff;border:1px solid #dee2e6;border-radius:12px;padding:20px;">
                        <h4 style="color:#083CAE;margin:0 0 15px 0;font-size:16px;">
                            <i class="fas fa-chart-line"></i> Evolución de Ventas
                        </h4>
                        <div id="chart-meses" style="height:220px;display:flex;align-items:flex-end;gap:20px;justify-content:center;padding:10px;">
                            <div style="color:#6c757d;font-size:13px;">Cargando...</div>
                        </div>
                    </div>

                    <div style="background:#fff;border:1px solid #dee2e6;border-radius:12px;padding:20px;">
                        <h4 style="color:#083CAE;margin:0 0 15px 0;font-size:16px;">
                            <i class="fas fa-chart-pie"></i> Ventas por Estado
                        </h4>
                        <div id="chart-estados" style="margin-top:15px;">
                            <div style="color:#6c757d;font-size:13px;">Cargando...</div>
                        </div>
                    </div>
                </div>

                <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-bottom:20px;">
                    <div style="background:#fff;border:1px solid #dee2e6;border-radius:12px;padding:15px;">
                        <h4 style="color:#083CAE;margin:0 0 15px 0;font-size:15px;">
                            <i class="fas fa-crown"></i> Top Clientes
                        </h4>
                        <div id="top-clientes"><div style="color:#6c757d;font-size:13px;">Cargando...</div></div>
                    </div>

                    <div style="background:#fff;border:1px solid #dee2e6;border-radius:12px;padding:15px;">
                        <h4 style="color:#083CAE;margin:0 0 15px 0;font-size:15px;">
                            <i class="fas fa-chart-bar"></i> Ventas por Proyecto
                        </h4>
                        <div id="chart-proyectos"><div style="color:#6c757d;font-size:13px;">Cargando...</div></div>
                    </div>
                </div>

                {{-- ============ TABLA ============ --}}
                <div class="table-responsive" style="border:1px solid #dee2e6;border-radius:12px;max-height:450px;overflow-y:auto;">
                    <table class="table" style="width:100%;font-size:13px;border-collapse:collapse;">
                        <thead style="position:sticky;top:0;background:#2378e1;color:#fff;z-index:2;">
                            <tr>
                                <th style="padding:12px 8px;text-align:left;">Fecha</th>
                                <th style="padding:12px 8px;text-align:left;">Folio</th>
                                <th style="padding:12px 8px;text-align:left;">Cliente</th>
                                <th style="padding:12px 8px;text-align:left;">Proyecto</th>
                                <th style="padding:12px 8px;text-align:right;">Monto</th>
                                <th style="padding:12px 8px;text-align:center;">Estado</th>
                                <th style="padding:12px 8px;text-align:center;">Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="tabla-body">
                            <tr><td colspan="7" style="text-align:center;padding:20px;color:#6c757d;">Cargando...</td></tr>
                        </tbody>
                    </table>
                </div>

                <div style="display:flex;justify-content:space-between;align-items:center;margin-top:15px;">
                    <div id="totales" style="color:#6c757d;font-size:13px;"></div>
                </div>
            </div>
        </div>
    </section>
</div>

{{-- Modal detalle --}}
<div id="modalDetalle" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.6);z-index:9999;align-items:center;justify-content:center;">
    <div style="background:#fff;border-radius:12px;max-width:600px;width:92%;max-height:85vh;overflow-y:auto;">
        <div style="padding:15px 20px;border-bottom:1px solid #dee2e6;display:flex;justify-content:space-between;align-items:center;background:linear-gradient(135deg,#083CAE,#052a6b);border-radius:12px 12px 0 0;">
            <h3 style="margin:0;color:#fff;" id="modalTitulo">Detalle de venta</h3>
            <button onclick="cerrarModal()" style="background:rgba(255,255,255,.2);border:none;font-size:20px;cursor:pointer;color:#fff;width:36px;height:36px;border-radius:50%;">&times;</button>
        </div>
        <div style="padding:20px;" id="modalContenido"></div>
    </div>
</div>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
<style>
.custom-card{transition:transform .2s,box-shadow .2s;}
.custom-card:hover{transform:translateY(-3px);box-shadow:0 8px 16px rgba(8,60,174,.15)!important;border-color:#083CAE!important;}
.table th{white-space:nowrap;font-size:12px;background:#2378e1!important;color:#fff;font-weight:600;}
.table td{white-space:nowrap;font-size:12px;color:#000!important;}
tbody tr:nth-child(odd){background:#fff;}
tbody tr:nth-child(even){background:#f2f2f2;}
tbody tr:hover{background:#e0e0e0;}
td i{cursor:pointer;transition:transform .2s;}
td i:hover{transform:scale(1.2);}
</style>

<script>
(() => {
    const URL_DATA       = '{{ route("api.ventas.analisis") }}';
    const URL_EXPORT     = '{{ route("api.ventas.analisis.export") }}';
    const URL_PROYECTOS  = '/api/proyectos/activos';
    const URL_FACTURA    = id => `/facturacion/${id}`;
    const URL_PDF        = id => `/facturacion/${id}/pdf`;

    const $ = id => document.getElementById(id);
    const fmtMoney = n => '$' + Number(n || 0).toLocaleString('es-MX', {maximumFractionDigits: 0});
    const fmtDate  = f => f ? String(f).substring(0, 10) : '—';

    let dashboardData = {};
    let filtros = { fecha_inicio: '', fecha_fin: '', proyecto_id: '', search: '' };

    // ---- Combos de proyectos ----
    async function cargarProyectos() {
        try {
            const res = await fetch(URL_PROYECTOS, { headers: {'Accept':'application/json'} });
            const data = await res.json();
            const sel = $('selectorProyecto');
            (data.data ?? data ?? []).forEach(p => {
                const opt = document.createElement('option');
                opt.value = p.id;
                opt.textContent = `${p.codigo ? p.codigo + ' · ' : ''}${p.nombre}`;
                sel.appendChild(opt);
            });
        } catch (e) { console.error('Error cargando proyectos', e); }
    }

    // ---- Carga de datos ----
    async function cargarDatos() {
        const params = new URLSearchParams();
        Object.entries(filtros).forEach(([k,v]) => { if (v) params.append(k, v); });

        try {
            const res = await fetch(`${URL_DATA}?${params}`, { headers: {'Accept':'application/json'} });
            if (!res.ok) throw new Error('HTTP ' + res.status);
            const data = await res.json();
            if (!data.success) throw new Error(data.message || 'Error backend');

            dashboardData = data;
            pintarKPIs(data.kpis || {});
            pintarCharts(data);
            pintarTabla(data.ventas || []);
        } catch (e) {
            console.error(e);
            $('tabla-body').innerHTML = `<tr><td colspan="7" style="text-align:center;padding:20px;color:#dc3545;">Error: ${e.message}</td></tr>`;
        }
    }

    // ---- KPIs ----
    function pintarKPIs(k) {
        $('kpi-ventas').textContent    = fmtMoney(k.ventas_totales);
        $('kpi-unidades').textContent  = k.unidades ?? 0;
        $('kpi-ticket').textContent    = fmtMoney(k.ticket_promedio);
        $('kpi-tasa').textContent      = (k.tasa_conversion ?? 0) + '%';
    }

    // ---- Gráficos ----
    function pintarCharts(d) {
        // Evolución por mes
        const meses = d.ventas_por_mes || [];
        if (!meses.length) {
            $('chart-meses').innerHTML = '<div style="color:#6c757d;font-size:13px;">Sin datos en el rango</div>';
        } else {
            const max = Math.max(...meses.map(m => Number(m.total || 0)));
            $('chart-meses').innerHTML = meses.map(m => {
                const h = max > 0 ? Math.max(20, (Number(m.total) / max) * 170) : 20;
                return `
                    <div style="text-align:center;width:70px;">
                        <div style="height:${h}px;background:linear-gradient(to top,#083CAE,#2378e1);width:44px;margin:0 auto;border-radius:4px 4px 0 0;"></div>
                        <div style="margin-top:5px;font-size:12px;font-weight:600;">${m.mes.substring(5)}</div>
                        <div style="font-size:10px;color:#083CAE;">${fmtMoney(m.total)}</div>
                    </div>`;
            }).join('');
        }

        // Estado
        const estados = d.ventas_por_estado || [];
        const estatusLabel = { 1: 'Pendiente', 10: 'Timbrando', 19: 'Pagada', 21: 'Cancelada' };
        const estatusColor = { 1: '#ffc107', 10: '#17a2b8', 19: '#28a745', 21: '#6c757d' };
        if (!estados.length) {
            $('chart-estados').innerHTML = '<div style="color:#6c757d;font-size:13px;">Sin datos</div>';
        } else {
            const total = estados.reduce((s,e) => s + Number(e.total || 0), 0);
            $('chart-estados').innerHTML = estados.map(e => {
                const pct = total > 0 ? (Number(e.total) / total * 100).toFixed(0) : 0;
                const bg = estatusColor[e.estatus] ?? '#6c757d';
                return `
                    <div style="margin-bottom:12px;">
                        <div style="display:flex;justify-content:space-between;margin-bottom:3px;">
                            <span style="font-size:13px;">${estatusLabel[e.estatus] ?? e.estatus}</span>
                            <span style="font-size:13px;font-weight:600;">${e.total} (${pct}%)</span>
                        </div>
                        <div style="width:100%;height:6px;background:#e9ecef;border-radius:4px;">
                            <div style="width:${pct}%;height:6px;background:${bg};border-radius:4px;"></div>
                        </div>
                    </div>`;
            }).join('');
        }

        // Top clientes
        const clientes = d.top_clientes || [];
        if (!clientes.length) {
            $('top-clientes').innerHTML = '<div style="color:#6c757d;font-size:13px;">Sin datos</div>';
        } else {
            const colors = ['#083CAE','#28a745','#ffc107','#dc3545','#17a2b8'];
            $('top-clientes').innerHTML = clientes.slice(0, 5).map((c, i) => `
                <div style="display:flex;align-items:center;gap:10px;margin-bottom:12px;">
                    <span style="background:${colors[i % colors.length]};color:#fff;width:24px;height:24px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:12px;">${i+1}</span>
                    <div style="flex:1;min-width:0;">
                        <div style="font-weight:600;font-size:13px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">${c.cliente}</div>
                        <div style="font-size:11px;color:#6c757d;">${c.facturas} factura(s)</div>
                    </div>
                    <div style="font-weight:600;color:#28a745;">${fmtMoney(c.total)}</div>
                </div>`).join('');
        }

        // Proyectos
        const proys = d.ventas_por_proyecto || [];
        if (!proys.length) {
            $('chart-proyectos').innerHTML = '<div style="color:#6c757d;font-size:13px;">Sin datos</div>';
        } else {
            const max = Math.max(...proys.map(p => Number(p.total || 0)));
            const colors = ['#083CAE','#28a745','#ffc107','#dc3545','#17a2b8'];
            $('chart-proyectos').innerHTML = proys.slice(0, 6).map((p, i) => {
                const pct = max > 0 ? (Number(p.total) / max * 100) : 0;
                return `
                    <div style="margin-bottom:10px;">
                        <div style="display:flex;justify-content:space-between;margin-bottom:3px;">
                            <span style="font-size:13px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;max-width:200px;">${p.proyecto}</span>
                            <span style="font-size:13px;font-weight:600;">${fmtMoney(p.total)}</span>
                        </div>
                        <div style="width:100%;height:8px;background:#e9ecef;border-radius:4px;">
                            <div style="width:${pct}%;height:8px;background:${colors[i % colors.length]};border-radius:4px;"></div>
                        </div>
                    </div>`;
            }).join('');
        }
    }

    // ---- Tabla ----
    function pintarTabla(rows) {
        const tbody = $('tabla-body');
        const estatusBadge = { 1: ['#ffc107','#856404','Pendiente'], 10: ['#17a2b8','#fff','Timbrando'], 19: ['#28a745','#fff','Pagada'], 21: ['#6c757d','#fff','Cancelada'] };

        if (!rows.length) {
            tbody.innerHTML = '<tr><td colspan="7" style="text-align:center;padding:20px;color:#6c757d;">Sin resultados</td></tr>';
        } else {
            tbody.innerHTML = rows.map(r => {
                const [bg, color, label] = estatusBadge[r.estatus] ?? ['#6c757d','#fff', r.estatus];
                return `
                <tr>
                    <td style="padding:10px 8px;">${fmtDate(r.fecha)}</td>
                    <td style="padding:10px 8px;font-weight:600;">${r.folio || '—'}</td>
                    <td style="padding:10px 8px;">${r.cliente || '—'}</td>
                    <td style="padding:10px 8px;">${r.proyecto || '<span style="color:#adb5bd;font-style:italic;">Sin asignar</span>'}</td>
                    <td style="padding:10px 8px;text-align:right;">${fmtMoney(r.monto)}</td>
                    <td style="padding:10px 8px;text-align:center;">
                        <span style="background:${bg};color:${color};padding:4px 8px;border-radius:4px;font-size:11px;">${label}</span>
                    </td>
                    <td style="padding:10px 8px;text-align:center;">
                        <i class="fas fa-eye"      style="color:#083CAE;margin:0 3px;" onclick="verDetalle(${r.id})"></i>
                        <i class="fas fa-file-pdf" style="color:#dc3545;margin:0 3px;" onclick="descargarPdf(${r.id})"></i>
                    </td>
                </tr>`;
            }).join('');
        }

        const total = rows.reduce((s,r) => s + Number(r.monto || 0), 0);
        $('totales').textContent = `Mostrando ${rows.length} ventas · Total: ${fmtMoney(total)}`;
    }

    // ---- Acciones ----
    window.verDetalle = async (id) => {
        $('modalTitulo').textContent = 'Detalle de venta';
        $('modalContenido').innerHTML = 'Cargando...';
        $('modalDetalle').style.display = 'flex';
        try {
            const res = await fetch(URL_FACTURA(id), { headers: {'Accept':'application/json'} });
            if (!res.ok) throw new Error('HTTP ' + res.status);
            const json = await res.json();
            const f = json.data ?? json;

            const estatusLabel = { 1: 'Pendiente', 10: 'Timbrando', 19: 'Pagada', 21: 'Cancelada' };

            $('modalTitulo').textContent = `Factura ${f.folio ?? id}`;
            $('modalContenido').innerHTML = `
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:15px;">
                    <div><strong>Cliente:</strong> ${f.cliente ?? f.cliente_nombre ?? '—'}</div>
                    <div><strong>RFC:</strong> ${f.cliente_rfc ?? f.rfc ?? '—'}</div>
                    <div><strong>Proyecto:</strong> ${f.proyecto ?? f.proyecto_nombre ?? 'Sin asignar'}</div>
                    <div><strong>Fecha:</strong> ${fmtDate(f.fecha ?? f.fecha_emision)}</div>
                    <div><strong>Subtotal:</strong> ${fmtMoney(f.subtotal)}</div>
                    <div><strong>IVA:</strong> ${fmtMoney(f.iva)}</div>
                    <div><strong>Total:</strong> <span style="font-weight:700;color:#083CAE;">${fmtMoney(f.total ?? f.monto)}</span></div>
                    <div><strong>Estado:</strong> ${estatusLabel[f.estatus] ?? f.estatus}</div>
                </div>
                <div style="margin-top:20px;">
                    <a href="${URL_PDF(id)}" target="_blank" style="padding:8px 14px;background:#dc3545;color:#fff;border-radius:4px;text-decoration:none;">
                        <i class="fas fa-file-pdf"></i> Descargar PDF
                    </a>
                </div>`;
        } catch (e) {
            $('modalContenido').innerHTML = `<p style="color:#dc3545;">Error: ${e.message}</p>`;
        }
    };

    window.cerrarModal = () => { $('modalDetalle').style.display = 'none'; };
    window.descargarPdf = (id) => window.open(URL_PDF(id), '_blank');

    // ---- Eventos ----
    function aplicarFiltros() {
        filtros.fecha_inicio = $('fechaInicio').value;
        filtros.fecha_fin    = $('fechaFin').value;
        filtros.proyecto_id  = $('selectorProyecto').value;
        filtros.search       = $('buscador').value;
        cargarDatos();
    }

    $('selectorProyecto').addEventListener('change', aplicarFiltros);
    $('fechaInicio').addEventListener('change', aplicarFiltros);
    $('fechaFin').addEventListener('change', aplicarFiltros);
    $('btnAplicar').addEventListener('click', aplicarFiltros);

    let t;
    $('buscador').addEventListener('input', () => {
        clearTimeout(t);
        t = setTimeout(aplicarFiltros, 350);
    });

    $('btnLimpiar').addEventListener('click', () => {
        $('selectorProyecto').value = '';
        $('buscador').value = '';
        // fechas por defecto: año actual
        const hoy = new Date();
        const inicioAnio = new Date(hoy.getFullYear(), 0, 1);
        $('fechaInicio').value = inicioAnio.toISOString().split('T')[0];
        $('fechaFin').value = hoy.toISOString().split('T')[0];
        aplicarFiltros();
    });

    $('btnExcel').addEventListener('click', () => {
        const params = new URLSearchParams();
        Object.entries(filtros).forEach(([k,v]) => { if (v) params.append(k, v); });
        const a = document.createElement('a');
        a.href = `${URL_EXPORT}?${params.toString()}`;
        a.download = '';
        document.body.appendChild(a);
        a.click();
        a.remove();
    });

    $('btnReporte').addEventListener('click', () => window.print());

    // ---- Init ----
    document.addEventListener('DOMContentLoaded', async () => {
        // Fechas por defecto: año en curso
        const hoy = new Date();
        const inicioAnio = new Date(hoy.getFullYear(), 0, 1);
        $('fechaInicio').value = inicioAnio.toISOString().split('T')[0];
        $('fechaFin').value = hoy.toISOString().split('T')[0];
        filtros.fecha_inicio = $('fechaInicio').value;
        filtros.fecha_fin    = $('fechaFin').value;

        await cargarProyectos();
        await cargarDatos();
    });
})();
</script>
@endsection