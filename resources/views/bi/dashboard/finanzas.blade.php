@extends('layouts.navigation')

@section('content')
<div class="min-h-screen bg-gray-50 text-gray-800">
    <style>
        :root {
            --primary: #083CAE; --primary-dark: #063296; --primary-light: #e8f0fe;
            --success: #28a745; --success-light: #d4edda;
            --warning: #ffc107; --warning-light: #fff3cd;
            --danger: #dc3545;  --danger-light: #f8d7da;
            --info: #17a2b8;    --info-light: #d1ecf1;
            --gray-100: #f8f9fa; --gray-200: #e9ecef; --gray-300: #dee2e6;
            --gray-400: #ced4da; --gray-600: #6c757d; --gray-800: #343a40;
        }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(10px);} to { opacity: 1; transform: translateY(0);} }

        .dashboard-container { animation: fadeIn .3s ease; padding: 20px; }

        .dashboard-header {
            background: white; border-radius: 12px; padding: 16px 20px;
            margin-bottom: 20px; box-shadow: 0 2px 8px rgba(0,0,0,.04);
            display: flex; justify-content: space-between; align-items: center;
            flex-wrap: wrap; gap: 12px;
        }
        .header-title h1 { font-size: 20px; font-weight: 700; color: var(--primary); margin: 0; }
        .header-title p { color: var(--gray-600); margin: 4px 0 0; font-size: 13px; }

        .header-controls { display: flex; gap: 8px; flex-wrap: wrap; align-items: center; }
        .control-btn {
            background: white; border: 1px solid var(--gray-300); border-radius: 6px;
            padding: 8px 12px; display: flex; align-items: center; gap: 6px;
            cursor: pointer; font-size: 12px; color: var(--gray-700); transition: all .2s;
        }
        .control-btn:hover { background: var(--gray-100); border-color: var(--gray-400); }
        .control-btn.primary { background: var(--primary); border-color: var(--primary); color: white; }
        .control-btn.primary:hover { background: var(--primary-dark); }

        .filter-bar {
            background: white; border-radius: 10px; padding: 12px 16px;
            box-shadow: 0 1px 4px rgba(0,0,0,.04);
            display: flex; flex-wrap: wrap; gap: 10px; align-items: flex-end;
            margin-bottom: 16px;
        }
        .filter-group { display: flex; flex-direction: column; gap: 3px; }
        .filter-group label { font-size: 11px; font-weight: 600; color: var(--gray-600); text-transform: uppercase; }
        .filter-group input, .filter-group select {
            padding: 7px 10px; border: 1px solid var(--gray-300); border-radius: 6px;
            font-size: 13px; background: white;
        }
        .filter-group input:focus, .filter-group select:focus { outline: none; border-color: var(--primary); }

        .quick-periods { display: flex; gap: 4px; margin-left: auto; }
        .quick-periods button {
            padding: 6px 12px; background: var(--gray-100); border: 1px solid var(--gray-200);
            border-radius: 6px; cursor: pointer; font-size: 12px; color: var(--gray-600);
            transition: all .2s;
        }
        .quick-periods button:hover { background: var(--primary-light); color: var(--primary); border-color: var(--primary); }
        .quick-periods button.active { background: var(--primary); color: white; border-color: var(--primary); }

        .btn-apply { padding: 8px 18px; background: var(--primary); color: white; border: none; border-radius: 6px; font-size: 13px; cursor: pointer; font-weight: 600; }
        .btn-apply:hover { background: var(--primary-dark); }
        .btn-reset { padding: 8px 14px; background: white; color: var(--gray-600); border: 1px solid var(--gray-300); border-radius: 6px; font-size: 13px; cursor: pointer; }
        .btn-reset:hover { color: var(--danger); border-color: var(--danger); }

        /* Canvas */
        #workspace {
            position: relative; min-height: 900px;
            background:
                linear-gradient(to right, rgba(8,60,174,.04) 1px, transparent 1px) 0 0 / 20px 20px,
                linear-gradient(to bottom, rgba(8,60,174,.04) 1px, transparent 1px) 0 0 / 20px 20px;
            border: 1px dashed rgba(8,60,174,.15); border-radius: 12px; overflow: hidden;
        }

        /* Ventana */
        .win {
            position: absolute; background: white; border-radius: 12px;
            box-shadow: 0 6px 22px rgba(0,0,0,.08), 0 1px 2px rgba(0,0,0,.05);
            border: 1px solid var(--gray-200); display: flex; flex-direction: column;
            overflow: hidden; transition: box-shadow .15s ease;
        }
        .win:hover { box-shadow: 0 10px 28px rgba(0,0,0,.12); }
        .win.dragging, .win.resizing { z-index: 9999 !important; box-shadow: 0 20px 40px rgba(0,0,0,.2); }

        .win-header {
            padding: 12px 16px; background: var(--primary); color: white;
            display: flex; justify-content: space-between; align-items: center;
            cursor: move; user-select: none; flex-shrink: 0;
        }
        .win-title { display: flex; align-items: center; gap: 10px; }
        .win-title i { font-size: 16px; }
        .win-title h3 { margin: 0; font-size: 14px; font-weight: 600; }

        .win-controls { display: flex; gap: 4px; }
        .win-btn {
            width: 28px; height: 28px; border-radius: 6px; border: none;
            background: rgba(255,255,255,.15); color: white; cursor: pointer;
            display: flex; align-items: center; justify-content: center; font-size: 12px;
        }
        .win-btn:hover { background: rgba(255,255,255,.3); }
        .win-btn.close:hover { background: #dc3545; }

        .win-type-selector {
            display: flex; gap: 2px; background: rgba(255,255,255,.15);
            padding: 2px; border-radius: 4px;
        }
        .win-type-btn {
            width: 26px; height: 26px; border-radius: 4px; border: none;
            background: transparent; color: rgba(255,255,255,.85); cursor: pointer; font-size: 12px;
        }
        .win-type-btn:hover { background: rgba(255,255,255,.2); color: white; }
        .win-type-btn.active { background: white; color: var(--primary); }

        .win-content { flex: 1; padding: 16px; overflow: auto; font-size: 13px; }

        /* Handles resize */
        .resize-h { position: absolute; z-index: 10; }
        .resize-h.e  { right: 0;  top: 30px; bottom: 12px; width: 8px;  cursor: ew-resize; }
        .resize-h.w  { left: 0;   top: 30px; bottom: 12px; width: 8px;  cursor: ew-resize; }
        .resize-h.n  { top: 0;    left: 12px; right: 12px; height: 8px; cursor: ns-resize; }
        .resize-h.s  { bottom: 0; left: 12px; right: 12px; height: 8px; cursor: ns-resize; }
        .resize-h.ne { top: 0; right: 0; width: 14px; height: 14px; cursor: nesw-resize; }
        .resize-h.nw { top: 0; left: 0;  width: 14px; height: 14px; cursor: nwse-resize; }
        .resize-h.se { bottom: 0; right: 0; width: 14px; height: 14px; cursor: nwse-resize; }
        .resize-h.sw { bottom: 0; left: 0;  width: 14px; height: 14px; cursor: nesw-resize; }

        /* KPI */
        .kpi-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); gap: 12px; }
        .kpi-card { background: var(--gray-100); border-radius: 10px; padding: 12px; text-align: center; border: 1px solid var(--gray-200); }
        .kpi-card .label { font-size: 11px; color: var(--gray-600); text-transform: uppercase; font-weight: 600; margin-bottom: 4px; }
        .kpi-card .value { font-size: 22px; font-weight: 700; color: var(--gray-800); }
        .kpi-card .trend { font-size: 11px; margin-top: 4px; }
        .trend.positive { color: var(--success); }
        .trend.negative { color: var(--danger); }
        .trend.warning  { color: var(--warning); }

        /* Tablas */
        .finance-table { width: 100%; border-collapse: collapse; font-size: 12px; }
        .finance-table th { text-align: left; padding: 8px; background: var(--primary-light); color: var(--primary); font-weight: 600; border-bottom: 2px solid var(--primary); }
        .finance-table td { padding: 8px; border-bottom: 1px solid var(--gray-200); }
        .finance-table tr:hover td { background: var(--gray-100); }
        .finance-table .positive { color: var(--success); font-weight: 500; }
        .finance-table .negative { color: var(--danger); font-weight: 500; }
        .finance-table .warning  { color: var(--warning); font-weight: 500; }

        .badge { padding: 4px 8px; border-radius: 4px; font-size: 10px; font-weight: 600; text-transform: uppercase; display: inline-block; }
        .badge-success { background: var(--success-light); color: var(--success); }
        .badge-warning { background: var(--warning-light); color: #856404; }
        .badge-danger  { background: var(--danger-light); color: var(--danger); }
        .badge-info    { background: var(--info-light); color: var(--info); }

        .alert-item {
            display: flex; align-items: center; gap: 12px; padding: 12px 14px;
            background: var(--gray-100); border-radius: 8px; margin-bottom: 8px;
            border-left: 4px solid transparent;
        }
        .alert-item.warning { border-left-color: var(--warning); background: var(--warning-light); }
        .alert-item.danger  { border-left-color: var(--danger);  background: var(--danger-light); }
        .alert-item.success { border-left-color: var(--success); background: var(--success-light); }
        .alert-item.info    { border-left-color: var(--info);    background: var(--info-light); }

        .progress-bar-bg { width: 100%; height: 8px; background: var(--gray-200); border-radius: 4px; overflow: hidden; margin-top: 4px; }
        .progress-bar-fill { height: 100%; border-radius: 4px; }

        /* Modal selector */
        .widget-selector-modal {
            position: fixed; inset: 0; background: rgba(0,0,0,.5);
            z-index: 10000; display: none; align-items: center; justify-content: center;
        }
        .widget-selector-content {
            background: white; border-radius: 12px;
            width: 90%; max-width: 720px; max-height: 80vh; overflow-y: auto;
        }
        .widget-selector-header {
            padding: 16px 20px; border-bottom: 1px solid var(--gray-200);
            background: var(--primary); color: white;
            display: flex; justify-content: space-between; align-items: center;
            position: sticky; top: 0;
        }
        .widget-selector-header h2 { margin: 0; font-size: 18px; color: white; }
        .widget-list { padding: 12px 20px 20px; }
        .widget-category { margin: 16px 0 8px; padding: 0 20px; font-weight: 600; color: var(--primary); font-size: 13px; }
        .widget-option {
            display: flex; align-items: center; padding: 10px 12px;
            border: 1px solid var(--gray-200); border-radius: 8px;
            margin-bottom: 8px; cursor: pointer; transition: all .2s;
        }
        .widget-option:hover { border-color: var(--primary); background: var(--primary-light); }
        .widget-option input[type="checkbox"] { margin-right: 12px; width: 16px; height: 16px; }
        .widget-option-info h4 { margin: 0 0 3px; font-size: 14px; }
        .widget-option-info p { margin: 0; font-size: 12px; color: var(--gray-600); }
        .modal-footer { padding: 14px 20px; border-top: 1px solid var(--gray-200); text-align: right; background: white; }
        .apply-btn { padding: 10px 22px; background: var(--primary); color: white; border: none; border-radius: 6px; cursor: pointer; font-weight: 600; font-size: 13px; }

        .loading-overlay {
            position: fixed; inset: 0; background: rgba(255,255,255,.75);
            display: none; align-items: center; justify-content: center;
            z-index: 99999; flex-direction: column; gap: 15px;
        }
        .loading-overlay.active { display: flex; }
        .loading-spinner {
            width: 50px; height: 50px; border: 4px solid var(--gray-200);
            border-top-color: var(--primary); border-radius: 50%;
            animation: spin .8s linear infinite;
        }
        @keyframes spin { to { transform: rotate(360deg); } }
    </style>

    <!-- Header -->
    <div class="dashboard-header">
        <div class="header-title">
            <h1>Panel Financiero</h1>
            <p>
                <i class="fas fa-user"></i>
                Hola, {{ Auth::user()->name }} ·
                <span id="fechaActual"></span>
            </p>
        </div>
        <div class="header-controls">
            <div class="control-btn" onclick="abrirSelectorWidgets()">
                <i class="fas fa-plus"></i><span>Agregar Widget</span>
            </div>
            <div class="control-btn" onclick="guardarLayout()">
                <i class="fas fa-save"></i><span>Guardar Vista</span>
            </div>
            <div class="control-btn" onclick="resetearLayout()">
                <i class="fas fa-undo"></i><span>Resetear</span>
            </div>
        </div>
    </div>

    <!-- Filtros -->
    <div class="filter-bar">
        <div class="filter-group">
            <label>Fecha inicio</label>
            <input type="date" id="filtroFechaInicio">
        </div>
        <div class="filter-group">
            <label>Fecha fin</label>
            <input type="date" id="filtroFechaFin">
        </div>
        <div class="filter-group">
            <label>Proyecto</label>
            <select id="filtroProyecto"><option value="">Todos</option></select>
        </div>
        <div class="quick-periods">
            <button data-periodo="hoy">Hoy</button>
            <button data-periodo="mes" class="active">Este Mes</button>
            <button data-periodo="trimestre">Trimestre</button>
            <button data-periodo="año">Este Año</button>
        </div>
        <button class="btn-apply" onclick="aplicarFiltros()"><i class="fas fa-search"></i> Aplicar</button>
        <button class="btn-reset" onclick="limpiarFiltros()"><i class="fas fa-times"></i> Limpiar</button>
    </div>

    <!-- Canvas de ventanas -->
    <div id="workspace"></div>

    <!-- Modal selector -->
    <div class="widget-selector-modal" id="widgetSelectorModal" onclick="cerrarSelectorWidgets(event)">
        <div class="widget-selector-content" onclick="event.stopPropagation()">
            <div class="widget-selector-header">
                <h2><i class="fas fa-edit"></i> Personalizar Dashboard Financiero</h2>
                <button onclick="cerrarSelectorWidgets(event)" style="background:rgba(255,255,255,.2);border:none;font-size:18px;cursor:pointer;color:white;width:36px;height:36px;border-radius:50%;">&times;</button>
            </div>

            <div class="widget-category">📊 KPIs</div>
            <div class="widget-list">
                <div class="widget-option" data-widget="kpis-principales">
                    <input type="checkbox" class="widget-checkbox" checked>
                    <div class="widget-option-info"><h4>KPIs Principales</h4><p>Ingresos, EBITDA, Backlog, Márgenes</p></div>
                </div>
            </div>

            <div class="widget-category">📈 Estado de Resultados</div>
            <div class="widget-list">
                <div class="widget-option" data-widget="estado-resultados">
                    <input type="checkbox" class="widget-checkbox" checked>
                    <div class="widget-option-info"><h4>Estado de Resultados</h4><p>P&L con márgenes</p></div>
                </div>
            </div>

            <div class="widget-category">💰 Cuentas</div>
            <div class="widget-list">
                <div class="widget-option" data-widget="cuentas-cobrar">
                    <input type="checkbox" class="widget-checkbox" checked>
                    <div class="widget-option-info"><h4>Cuentas por Cobrar</h4><p>Cartera pendiente</p></div>
                </div>
                <div class="widget-option" data-widget="cuentas-pagar">
                    <input type="checkbox" class="widget-checkbox" checked>
                    <div class="widget-option-info"><h4>Cuentas por Pagar</h4><p>Obligaciones</p></div>
                </div>
            </div>

            <div class="widget-category">📊 Ratios y Análisis</div>
            <div class="widget-list">
                <div class="widget-option" data-widget="ratios">
                    <input type="checkbox" class="widget-checkbox" checked>
                    <div class="widget-option-info"><h4>Ratios Financieros</h4><p>Liquidez, endeudamiento, ROE</p></div>
                </div>
                <div class="widget-option" data-widget="proyectos">
                    <input type="checkbox" class="widget-checkbox" checked>
                    <div class="widget-option-info"><h4>Rentabilidad por Proyecto</h4><p>Ingresos por proyecto</p></div>
                </div>
                <div class="widget-option" data-widget="ventas-mes">
                    <input type="checkbox" class="widget-checkbox" checked>
                    <div class="widget-option-info"><h4>Ventas por Mes</h4><p>Evolución mensual</p></div>
                </div>
            </div>

            <div class="widget-category">⚠️ Alertas</div>
            <div class="widget-list">
                <div class="widget-option" data-widget="alertas">
                    <input type="checkbox" class="widget-checkbox" checked>
                    <div class="widget-option-info"><h4>Alertas</h4><p>Notificaciones y seguimiento</p></div>
                </div>
            </div>

            <div class="modal-footer">
                <button class="apply-btn" onclick="aplicarCambiosWidgets()">
                    <i class="fas fa-check"></i> Aplicar Cambios
                </button>
            </div>
        </div>
    </div>

    <!-- Loading -->
    <div class="loading-overlay" id="loadingOverlay">
        <div class="loading-spinner"></div>
        <div style="color: var(--gray-600); font-weight: 600;">Cargando datos...</div>
    </div>
</div>

<script>
// ============================================
// CONFIG
// ============================================
const API_DATA    = '{{ route("api.bi-finanzas.data") }}';
const API_EXPORT  = '{{ route("api.bi-finanzas.export") }}';
const API_PROYECTOS = '/api/proyectos/activos';
const STORAGE_KEY = 'finanzasWindowsLayout_v1';

const workspace = document.getElementById('workspace');
let dashboardData = {};
let filtrosActuales = { fecha_inicio: '', fecha_fin: '', proyecto_id: '' };
let zTop = 10;
const bumpZ = win => { win.style.zIndex = ++zTop; };

// ============================================
// CONFIG WIDGETS
// ============================================
const widgetsConfig = {
    'kpis-principales':   { titulo: 'KPIs Principales',   icono: 'fa-chart-line',     tipos: ['kpi','tabla'],      render: (t) => renderKPIs(t),       defaultSize: { w: 780, h: 240 } },
    'estado-resultados':  { titulo: 'Estado de Resultados', icono: 'fa-file-invoice',  tipos: ['tabla','barra'],    render: (t) => renderEstadoResultados(t), defaultSize: { w: 620, h: 340 } },
    'cuentas-cobrar':     { titulo: 'Cuentas por Cobrar', icono: 'fa-arrow-down',     tipos: ['kpi','tabla'],      render: (t) => renderCuentasCobrar(t), defaultSize: { w: 380, h: 240 } },
    'cuentas-pagar':      { titulo: 'Cuentas por Pagar',  icono: 'fa-arrow-up',       tipos: ['kpi','tabla'],      render: (t) => renderCuentasPagar(t), defaultSize: { w: 380, h: 240 } },
    'ratios':             { titulo: 'Ratios Financieros', icono: 'fa-calculator',     tipos: ['kpi','tabla','barra'], render: (t) => renderRatios(t),   defaultSize: { w: 500, h: 300 } },
    'proyectos':          { titulo: 'Rentabilidad por Proyecto', icono: 'fa-hard-hat', tipos: ['tabla','barra'], render: (t) => renderProyectos(t),  defaultSize: { w: 620, h: 320 } },
    'ventas-mes':         { titulo: 'Ventas por Mes',     icono: 'fa-chart-bar',      tipos: ['barra','tabla'],    render: (t) => renderVentasMes(t),  defaultSize: { w: 520, h: 300 } },
    'alertas':            { titulo: 'Alertas',            icono: 'fa-bell',           tipos: ['lista'],            render: (t) => renderAlertas(t),    defaultSize: { w: 400, h: 320 } },
};

// ============================================
// UTILIDADES
// ============================================
const fmtMoney = n => '$' + Number(n || 0).toLocaleString('es-MX', { maximumFractionDigits: 0 });
const fmtPct   = n => (Number(n || 0).toFixed(1)) + '%';
const fmtDate  = f => f ? String(f).substring(0, 10) : '—';

function notificar(msg, tipo='info') {
    const colores = { success: 'var(--success)', error: 'var(--danger)', info: 'var(--info)', warning: 'var(--warning)' };
    const n = document.createElement('div');
    n.style.cssText = `position:fixed;bottom:20px;right:20px;padding:12px 20px;background:${colores[tipo]||colores.info};color:#fff;border-radius:8px;box-shadow:0 5px 15px rgba(0,0,0,.2);z-index:100000;font-size:13px;`;
    n.textContent = msg;
    document.body.appendChild(n);
    setTimeout(() => n.remove(), 2500);
}
function mostrarLoading(show) { document.getElementById('loadingOverlay').classList.toggle('active', show); }

// ============================================
// CARGA DE DATOS
// ============================================
async function cargarDatos() {
    mostrarLoading(true);
    try {
        const params = new URLSearchParams();
        Object.entries(filtrosActuales).forEach(([k, v]) => { if (v) params.append(k, v); });

        const res = await fetch(`${API_DATA}?${params}`, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
        if (!res.ok) throw new Error('HTTP ' + res.status);
        const data = await res.json();
        if (!data.success) throw new Error(data.message || 'Error backend');

        dashboardData = data;
        document.querySelectorAll('.win').forEach(win => {
            const id = win.dataset.widgetId;
            const tipo = win.dataset.tipo;
            const cfg = widgetsConfig[id];
            if (cfg && tipo) win.querySelector('.win-content').innerHTML = cfg.render(tipo);
        });
    } catch (e) {
        console.error(e);
        notificar('Error al cargar datos: ' + e.message, 'error');
    } finally {
        mostrarLoading(false);
    }
}

async function cargarProyectosFiltro() {
    try {
        const res = await fetch(API_PROYECTOS, { headers: { 'Accept': 'application/json' } });
        const data = await res.json();
        const select = document.getElementById('filtroProyecto');
        (data.data ?? data ?? []).forEach(p => {
            const opt = document.createElement('option');
            opt.value = p.id;
            opt.textContent = `${p.codigo ? p.codigo + ' · ' : ''}${p.nombre}`;
            select.appendChild(opt);
        });
    } catch (e) { console.error(e); }
}

// ============================================
// FILTROS
// ============================================
function setFechas(desde, hasta) {
    document.getElementById('filtroFechaInicio').value = desde;
    document.getElementById('filtroFechaFin').value = hasta;
}
function aplicarPeriodo(periodo) {
    const hoy = new Date();
    let desde, hasta = hoy.toISOString().split('T')[0];
    switch (periodo) {
        case 'hoy': desde = hasta; break;
        case 'mes': desde = new Date(hoy.getFullYear(), hoy.getMonth(), 1).toISOString().split('T')[0]; break;
        case 'trimestre': const t = Math.floor(hoy.getMonth()/3); desde = new Date(hoy.getFullYear(), t*3, 1).toISOString().split('T')[0]; break;
        case 'año': desde = new Date(hoy.getFullYear(), 0, 1).toISOString().split('T')[0]; break;
    }
    setFechas(desde, hasta);
    document.querySelectorAll('.quick-periods button').forEach(b => b.classList.toggle('active', b.dataset.periodo === periodo));
    aplicarFiltros();
}
function aplicarFiltros() {
    filtrosActuales.fecha_inicio = document.getElementById('filtroFechaInicio').value;
    filtrosActuales.fecha_fin    = document.getElementById('filtroFechaFin').value;
    filtrosActuales.proyecto_id  = document.getElementById('filtroProyecto').value;
    cargarDatos();
}
function limpiarFiltros() {
    document.getElementById('filtroProyecto').value = '';
    aplicarPeriodo('mes');
}

// ============================================
// RENDERIZADO
// ============================================
function renderKPIs(tipo) {
    const k = dashboardData.kpis || {};
    if (tipo === 'tabla') {
        return `<table class="finance-table">
            <thead><tr><th>Métrica</th><th>Valor</th></tr></thead>
            <tbody>
                <tr><td>Ingresos</td><td class="positive">${fmtMoney(k.ingresos)}</td></tr>
                <tr><td>Egresos</td><td class="negative">${fmtMoney(k.egresos)}</td></tr>
                <tr><td>Utilidad Bruta</td><td class="${(k.utilidad_bruta||0)>=0?'positive':'negative'}">${fmtMoney(k.utilidad_bruta)}</td></tr>
                <tr><td>Margen</td><td>${fmtPct(k.margen)}</td></tr>
                <tr><td>Backlog</td><td>${fmtMoney(k.backlog)}</td></tr>
            </tbody>
        </table>`;
    }
    return `<div class="kpi-grid">
        <div class="kpi-card"><div class="label">Ingresos</div><div class="value">${fmtMoney(k.ingresos)}</div></div>
        <div class="kpi-card"><div class="label">Egresos</div><div class="value" style="color:var(--danger)">${fmtMoney(k.egresos)}</div></div>
        <div class="kpi-card"><div class="label">Utilidad Bruta</div><div class="value" style="color:var(--success)">${fmtMoney(k.utilidad_bruta)}</div></div>
        <div class="kpi-card"><div class="label">Margen</div><div class="value">${fmtPct(k.margen)}</div></div>
        <div class="kpi-card"><div class="label">Backlog</div><div class="value">${fmtMoney(k.backlog)}</div></div>
        <div class="kpi-card"><div class="label">Facturas</div><div class="value">${k.num_facturas || 0}</div></div>
    </div>`;
}

function renderEstadoResultados(tipo) {
    const e = dashboardData.estado_resultados || {};
    if (tipo === 'barra') {
        const arr = [
            { k: 'Ingresos', v: e.ingresos || 0, c: 'var(--primary)' },
            { k: 'U. Bruta', v: e.utilidad_bruta || 0, c: 'var(--success)' },
            { k: 'EBITDA', v: e.ebitda || 0, c: 'var(--warning)' },
            { k: 'U. Neta', v: e.utilidad_neta || 0, c: 'var(--info)' },
        ];
        const max = Math.max(...arr.map(a => Math.abs(a.v)), 1);
        return `<div style="display:flex;align-items:flex-end;gap:16px;height:180px;justify-content:center;padding:10px;">
            ${arr.map(a => `
                <div style="text-align:center;">
                    <div style="height:${Math.max(20,(Math.abs(a.v)/max)*130)}px;width:40px;background:${a.c};border-radius:4px 4px 0 0;margin:0 auto;"></div>
                    <div style="margin-top:5px;font-size:10px;color:#6c757d;">${a.k}</div>
                </div>`).join('')}
        </div>`;
    }
    return `<table class="finance-table">
        <thead><tr><th>Concepto</th><th>Monto</th></tr></thead>
        <tbody>
            <tr><td><strong>Ingresos</strong></td><td class="positive">${fmtMoney(e.ingresos)}</td></tr>
            <tr><td>Costos Directos</td><td class="negative">-${fmtMoney(e.costos_directos)}</td></tr>
            <tr><td><strong>Utilidad Bruta</strong></td><td class="positive">${fmtMoney(e.utilidad_bruta)}</td></tr>
            <tr><td>Gastos Operativos</td><td class="negative">-${fmtMoney(e.gastos_operativos)}</td></tr>
            <tr><td><strong>EBITDA</strong></td><td class="positive">${fmtMoney(e.ebitda)}</td></tr>
            <tr><td>Gastos Financieros</td><td class="negative">-${fmtMoney(e.gastos_financieros)}</td></tr>
            <tr><td><strong>Utilidad Neta</strong></td><td class="${(e.utilidad_neta||0)>=0?'positive':'negative'}">${fmtMoney(e.utilidad_neta)}</td></tr>
        </tbody>
    </table>`;
}

function renderCuentasCobrar(tipo) {
    const c = dashboardData.cxc || {};
    if (tipo === 'tabla') {
        return `<table class="finance-table">
            <thead><tr><th>Concepto</th><th>Valor</th></tr></thead>
            <tbody>
                <tr><td>Total por cobrar</td><td class="positive">${fmtMoney(c.total)}</td></tr>
                <tr><td>Facturas pendientes</td><td>${c.facturas || 0}</td></tr>
            </tbody>
        </table>`;
    }
    return `<div class="kpi-grid">
        <div class="kpi-card"><div class="label">Total por cobrar</div><div class="value">${fmtMoney(c.total)}</div></div>
        <div class="kpi-card"><div class="label">Facturas pendientes</div><div class="value">${c.facturas || 0}</div></div>
    </div>`;
}

function renderCuentasPagar(tipo) {
    const c = dashboardData.cpp || {};
    if (tipo === 'tabla') {
        return `<table class="finance-table">
            <thead><tr><th>Concepto</th><th>Valor</th></tr></thead>
            <tbody>
                <tr><td>Total por pagar</td><td class="negative">${fmtMoney(c.total)}</td></tr>
                <tr><td>Pagos pendientes</td><td>${c.pagos || 0}</td></tr>
            </tbody>
        </table>`;
    }
    return `<div class="kpi-grid">
        <div class="kpi-card"><div class="label">Total por pagar</div><div class="value" style="color:var(--danger)">${fmtMoney(c.total)}</div></div>
        <div class="kpi-card"><div class="label">Pagos pendientes</div><div class="value">${c.pagos || 0}</div></div>
    </div>`;
}

function renderRatios(tipo) {
    const r = dashboardData.ratios || {};
    if (tipo === 'barra') {
        const arr = [
            { k: 'Liquidez', v: r.liquidez || 0, c: 'var(--primary)' },
            { k: 'Endeud.', v: r.endeudamiento || 0, c: 'var(--warning)' },
            { k: 'ROE', v: r.roe || 0, c: 'var(--success)' },
            { k: 'ROA', v: r.roa || 0, c: 'var(--info)' },
        ];
        const max = Math.max(...arr.map(a => a.v), 1);
        return `<div style="display:flex;align-items:flex-end;gap:16px;height:180px;justify-content:center;padding:10px;">
            ${arr.map(a => `
                <div style="text-align:center;">
                    <div style="height:${Math.max(20,(a.v/max)*130)}px;width:40px;background:${a.c};border-radius:4px 4px 0 0;margin:0 auto;"></div>
                    <div style="margin-top:5px;font-size:10px;color:#6c757d;">${a.k}</div>
                    <div style="font-size:10px;font-weight:600;">${a.v}</div>
                </div>`).join('')}
        </div>`;
    }
    if (tipo === 'kpi') {
        return `<div class="kpi-grid">
            <div class="kpi-card"><div class="label">Liquidez</div><div class="value">${r.liquidez || 0}</div></div>
            <div class="kpi-card"><div class="label">Endeudamiento</div><div class="value">${fmtPct(r.endeudamiento)}</div></div>
            <div class="kpi-card"><div class="label">ROE</div><div class="value">${fmtPct(r.roe)}</div></div>
            <div class="kpi-card"><div class="label">ROA</div><div class="value">${fmtPct(r.roa)}</div></div>
        </div>`;
    }
    return `<table class="finance-table">
        <thead><tr><th>Ratio</th><th>Valor</th></tr></thead>
        <tbody>
            <tr><td>Liquidez</td><td>${r.liquidez || 0}</td></tr>
            <tr><td>Prueba ácida</td><td>${r.prueba_acida || 0}</td></tr>
            <tr><td>Endeudamiento</td><td>${fmtPct(r.endeudamiento)}</td></tr>
            <tr><td>ROE</td><td>${fmtPct(r.roe)}</td></tr>
            <tr><td>ROA</td><td>${fmtPct(r.roa)}</td></tr>
            <tr><td>Cobertura</td><td>${r.cobertura || 0}x</td></tr>
        </tbody>
    </table>`;
}

function renderProyectos(tipo) {
    const items = dashboardData.rentabilidad_proyectos || [];
    if (!items.length) return '<div style="text-align:center;padding:20px;color:#6c757d;">Sin proyectos con facturas en el rango</div>';
    if (tipo === 'barra') {
        const max = Math.max(...items.map(i => Number(i.ingresos || 0)), 1);
        return `<div style="display:flex;flex-direction:column;gap:10px;">
            ${items.slice(0, 6).map(i => `
                <div>
                    <div style="display:flex;justify-content:space-between;font-size:12px;margin-bottom:3px;">
                        <span>${i.proyecto}</span><strong>${fmtMoney(i.ingresos)}</strong>
                    </div>
                    <div class="progress-bar-bg"><div class="progress-bar-fill" style="background:var(--primary);width:${(i.ingresos/max)*100}%"></div></div>
                </div>`).join('')}
        </div>`;
    }
    return `<table class="finance-table">
        <thead><tr><th>Proyecto</th><th>Ingresos</th><th>Facturas</th></tr></thead>
        <tbody>${items.map(i => `
            <tr><td><strong>${i.proyecto}</strong></td><td class="positive">${fmtMoney(i.ingresos)}</td><td>${i.facturas}</td></tr>
        `).join('')}</tbody>
    </table>`;
}

function renderVentasMes(tipo) {
    const items = dashboardData.ventas_por_mes || [];
    if (!items.length) return '<div style="text-align:center;padding:20px;color:#6c757d;">Sin ventas en el rango</div>';
    if (tipo === 'barra') {
        const max = Math.max(...items.map(i => Number(i.total || 0)), 1);
        return `<div style="display:flex;align-items:flex-end;gap:12px;height:180px;justify-content:center;padding:10px;">
            ${items.map(i => `
                <div style="text-align:center;">
                    <div style="height:${Math.max(20,(i.total/max)*130)}px;width:38px;background:var(--primary);border-radius:4px 4px 0 0;margin:0 auto;"></div>
                    <div style="margin-top:5px;font-size:10px;">${i.mes.substring(5)}</div>
                    <div style="font-size:9px;color:#6c757d;">${fmtMoney(i.total)}</div>
                </div>`).join('')}
        </div>`;
    }
    return `<table class="finance-table">
        <thead><tr><th>Mes</th><th>Total</th></tr></thead>
        <tbody>${items.map(i => `<tr><td>${i.mes}</td><td class="positive">${fmtMoney(i.total)}</td></tr>`).join('')}</tbody>
    </table>`;
}

function renderAlertas(tipo) {
    const items = dashboardData.alertas || [];
    if (!items.length) return '<div style="text-align:center;padding:20px;color:#6c757d;">Sin alertas</div>';
    return `<div style="display:flex;flex-direction:column;gap:8px;">
        ${items.map(a => `
            <div class="alert-item ${a.tipo}">
                <i class="fas ${a.tipo==='danger'?'fa-exclamation-triangle':a.tipo==='warning'?'fa-exclamation-circle':a.tipo==='success'?'fa-check-circle':'fa-info-circle'}"></i>
                <div style="flex:1;">
                    <strong>${a.titulo}</strong>
                    <div style="font-size:11px;color:#6c757d;">${a.detalle}</div>
                </div>
            </div>`).join('')}
    </div>`;
}

// ============================================
// VENTANAS
// ============================================
function crearVentana(widgetId, opts = {}) {
    const cfg = widgetsConfig[widgetId];
    if (!cfg) return;
    const id = 'win_' + widgetId + '_' + Date.now();
    const tipo = opts.tipo || cfg.tipos[0];
    const size = opts.size || cfg.defaultSize;
    const pos  = opts.pos || { x: 20, y: 20 };

    const html = `
        <div class="win" id="${id}" data-widget-id="${widgetId}" data-tipo="${tipo}"
             style="left:${pos.x}px;top:${pos.y}px;width:${size.w}px;height:${size.h}px;z-index:${++zTop};">
            <div class="win-header">
                <div class="win-title"><i class="fas ${cfg.icono}"></i><h3>${cfg.titulo}</h3></div>
                <div class="win-controls">
                    <div class="win-type-selector">
                        ${cfg.tipos.map(t => `<button class="win-type-btn ${t===tipo?'active':''}" onclick="cambiarTipo(this,'${t}')" title="${t}">${iconTipo(t)}</button>`).join('')}
                    </div>
                    <button class="win-btn" onclick="minimizarVentana(this)" title="Minimizar">—</button>
                    <button class="win-btn close" onclick="cerrarVentana(this)" title="Cerrar">×</button>
                </div>
            </div>
            <div class="win-content">${cfg.render(tipo)}</div>
            <div class="resize-h e" data-dir="e"></div><div class="resize-h w" data-dir="w"></div>
            <div class="resize-h n" data-dir="n"></div><div class="resize-h s" data-dir="s"></div>
            <div class="resize-h ne" data-dir="ne"></div><div class="resize-h nw" data-dir="nw"></div>
            <div class="resize-h se" data-dir="se"></div><div class="resize-h sw" data-dir="sw"></div>
        </div>`;
    workspace.insertAdjacentHTML('beforeend', html);
    const win = document.getElementById(id);
    activarDragYResize(win);
    bumpZ(win);
    return win;
}

function iconTipo(t) {
    return { kpi: '📊', tabla: '📋', barra: '📈', lista: '📃' }[t] || '📊';
}
function cambiarTipo(btn, tipo) {
    const win = btn.closest('.win');
    const id = win.dataset.widgetId;
    const cfg = widgetsConfig[id];
    win.dataset.tipo = tipo;
    win.querySelectorAll('.win-type-btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    win.querySelector('.win-content').innerHTML = cfg.render(tipo);
    guardarLayout();
}
function cerrarVentana(el) {
    if (confirm('¿Cerrar esta ventana?')) { el.closest('.win').remove(); guardarLayout(); }
}
function minimizarVentana(el) {
    const win = el.closest('.win');
    const content = win.querySelector('.win-content');
    const isMin = win.dataset.min === '1';
    if (isMin) { win.style.height = win.dataset.prevH + 'px'; content.style.display=''; win.dataset.min='0'; el.textContent='—'; }
    else { win.dataset.prevH = win.offsetHeight; win.style.height = 'auto'; content.style.display='none'; win.dataset.min='1'; el.textContent='▢'; }
    guardarLayout();
}

// ============================================
// DRAG + RESIZE
// ============================================
function activarDragYResize(win) {
    const header = win.querySelector('.win-header');
    header.addEventListener('mousedown', e => {
        if (e.target.closest('.win-btn') || e.target.closest('.win-type-btn')) return;
        e.preventDefault();
        bumpZ(win); win.classList.add('dragging');
        const sx=e.clientX, sy=e.clientY, sl=win.offsetLeft, st=win.offsetTop;
        const onMove = ev => {
            const mx = workspace.clientWidth - win.offsetWidth;
            const my = workspace.clientHeight - win.offsetHeight;
            win.style.left = Math.max(0, Math.min(mx, sl + ev.clientX - sx)) + 'px';
            win.style.top  = Math.max(0, Math.min(my, st + ev.clientY - sy)) + 'px';
        };
        const onUp = () => { document.removeEventListener('mousemove', onMove); document.removeEventListener('mouseup', onUp); win.classList.remove('dragging'); guardarLayout(); };
        document.addEventListener('mousemove', onMove);
        document.addEventListener('mouseup', onUp);
    });
    win.querySelectorAll('.resize-h').forEach(h => {
        h.addEventListener('mousedown', e => {
            e.preventDefault(); e.stopPropagation(); bumpZ(win); win.classList.add('resizing');
            const dir = h.dataset.dir;
            const sx=e.clientX, sy=e.clientY, sl=win.offsetLeft, st=win.offsetTop, sw=win.offsetWidth, sh=win.offsetHeight;
            const onMove = ev => {
                const dx=ev.clientX-sx, dy=ev.clientY-sy;
                let nW=sw, nH=sh, nL=sl, nT=st;
                if (dir.includes('e')) nW = Math.max(220, sw+dx);
                if (dir.includes('w')) { nW = Math.max(220, sw-dx); nL = sl+(sw-nW); }
                if (dir.includes('s')) nH = Math.max(120, sh+dy);
                if (dir.includes('n')) { nH = Math.max(120, sh-dy); nT = st+(sh-nH); }
                if (nL<0){ nW+=nL; nL=0; }
                if (nT<0){ nH+=nT; nT=0; }
                if (nL+nW>workspace.clientWidth)  nW = workspace.clientWidth - nL;
                if (nT+nH>workspace.clientHeight) nH = workspace.clientHeight - nT;
                win.style.width=nW+'px'; win.style.height=nH+'px'; win.style.left=nL+'px'; win.style.top=nT+'px';
            };
            const onUp = () => { document.removeEventListener('mousemove', onMove); document.removeEventListener('mouseup', onUp); win.classList.remove('resizing'); guardarLayout(); };
            document.addEventListener('mousemove', onMove);
            document.addEventListener('mouseup', onUp);
        });
    });
    win.addEventListener('mousedown', () => bumpZ(win));
}

// ============================================
// LAYOUT
// ============================================
function guardarLayout() {
    const wins = [];
    document.querySelectorAll('.win').forEach(w => {
        wins.push({ widgetId: w.dataset.widgetId, tipo: w.dataset.tipo,
                    x: parseInt(w.style.left)||0, y: parseInt(w.style.top)||0,
                    w: parseInt(w.style.width)||400, h: parseInt(w.style.height)||250,
                    z: parseInt(w.style.zIndex)||1, min: w.dataset.min==='1' });
    });
    localStorage.setItem(STORAGE_KEY, JSON.stringify(wins));
    notificar('Layout guardado', 'success');
}
function cargarLayout() {
    workspace.innerHTML = '';
    const data = localStorage.getItem(STORAGE_KEY);
    if (!data) {
        const defaults = [
            ['kpis-principales',  'kpi',   900, 220,  20,  20],
            ['estado-resultados', 'tabla', 620, 340,  20, 260],
            ['ventas-mes',        'barra', 520, 300, 660, 260],
            ['cuentas-cobrar',    'kpi',   380, 200,  20, 620],
            ['cuentas-pagar',     'kpi',   380, 200, 420, 620],
            ['ratios',            'tabla', 500, 300, 820, 620],
            ['proyectos',         'tabla', 620, 320,  20, 840],
            ['alertas',           'lista', 400, 320, 660, 840],
        ];
        defaults.forEach(([wid, tipo, w, h, x, y]) => crearVentana(wid, { tipo, size: {w,h}, pos: {x,y} }));
        guardarLayout();
        return;
    }
    try {
        JSON.parse(data).sort((a,b)=>(a.z||0)-(b.z||0)).forEach(item => {
            const win = crearVentana(item.widgetId, { tipo: item.tipo, size: { w: item.w, h: item.h }, pos: { x: item.x, y: item.y } });
            if (win) {
                win.style.zIndex = item.z; zTop = Math.max(zTop, item.z);
                if (item.min) {
                    win.dataset.prevH = item.h;
                    win.style.height = 'auto';
                    win.querySelector('.win-content').style.display = 'none';
                    win.dataset.min = '1';
                }
            }
        });
    } catch (e) { console.error(e); }
}
function resetearLayout() {
    if (confirm('¿Resetear el layout?')) { localStorage.removeItem(STORAGE_KEY); cargarLayout(); notificar('Layout restaurado', 'success'); }
}

// ============================================
// MODAL SELECTOR
// ============================================
function abrirSelectorWidgets() {
    document.getElementById('widgetSelectorModal').style.display = 'flex';
    const actuales = Array.from(document.querySelectorAll('.win')).map(w => w.dataset.widgetId);
    document.querySelectorAll('.widget-option').forEach(opt => {
        opt.querySelector('.widget-checkbox').checked = actuales.includes(opt.dataset.widget);
    });
}
function cerrarSelectorWidgets(event) {
    if (event && event.target.closest('.widget-selector-content') && !event.target.closest('button')) return;
    document.getElementById('widgetSelectorModal').style.display = 'none';
}
function aplicarCambiosWidgets() {
    const seleccionados = [];
    document.querySelectorAll('.widget-option').forEach(opt => {
        if (opt.querySelector('.widget-checkbox').checked) seleccionados.push(opt.dataset.widget);
    });
    workspace.innerHTML = '';
    let x=20, y=20, rowH=0;
    const maxW = workspace.clientWidth - 40;
    seleccionados.forEach(wid => {
        const cfg = widgetsConfig[wid]; if (!cfg) return;
        const w = cfg.defaultSize.w, h = cfg.defaultSize.h;
        if (x + w > maxW) { x = 20; y += rowH + 20; rowH = 0; }
        crearVentana(wid, { size: { w, h }, pos: { x, y } });
        x += w + 20; rowH = Math.max(rowH, h);
    });
    document.getElementById('widgetSelectorModal').style.display = 'none';
    guardarLayout(); cargarDatos();
    notificar('Dashboard actualizado', 'success');
}

// ============================================
// INIT
// ============================================
document.addEventListener('DOMContentLoaded', async () => {
    document.getElementById('fechaActual').textContent = new Date().toLocaleDateString('es-MX', {
        year: 'numeric', month: 'long', day: 'numeric'
    });
    document.querySelectorAll('.quick-periods button').forEach(btn => btn.addEventListener('click', () => aplicarPeriodo(btn.dataset.periodo)));
    ['filtroFechaInicio','filtroFechaFin','filtroProyecto'].forEach(id => document.getElementById(id).addEventListener('change', aplicarFiltros));

    await cargarProyectosFiltro();
    aplicarPeriodo('mes');
    cargarLayout();
    await cargarDatos();
});
</script>
@endsection