@extends('layouts.navigation')

@section('content')
<div class="min-h-screen bg-gray-50 text-gray-800">
    <style>
        :root {
            --primary: #083CAE;
            --primary-dark: #1a5bbf;
            --primary-light: #e8f0fe;
            --success: #28a745;
            --success-light: #d4edda;
            --warning: #ffc107;
            --warning-light: #fff3cd;
            --danger: #dc3545;
            --danger-light: #f8d7da;
            --info: #17a2b8;
            --info-light: #d1ecf1;
            --purple: #6f42c1;
            --purple-light: #e2d9f3;
            --gray-100: #f8f9fa;
            --gray-200: #e9ecef;
            --gray-300: #dee2e6;
            --gray-400: #ced4da;
            --gray-600: #6c757d;
            --gray-800: #343a40;
        }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
        @keyframes slideIn { from { transform: translateX(-20px); opacity: 0; } to { transform: translateX(0); opacity: 1; } }

        .dashboard-container { animation: fadeIn .5s ease; padding: 20px; }

        .dashboard-header {
            background: white; border-radius: 16px; padding: 20px; margin-bottom: 25px;
            box-shadow: 0 4px 15px rgba(0,0,0,.05);
            display: flex; justify-content: space-between; align-items: center;
            flex-wrap: wrap; gap: 15px;
        }
        .header-title h1 { font-size: 28px; font-weight: 700; color: var(--gray-800); margin: 0; }
        .header-title p { color: var(--gray-600); margin: 5px 0 0; font-size: 14px; }

        .header-controls { display: flex; gap: 10px; flex-wrap: wrap; align-items: center; }
        .control-btn {
            background: white; border: 1px solid var(--gray-200); border-radius: 8px;
            padding: 10px 15px; display: flex; align-items: center; gap: 8px;
            cursor: pointer; transition: all .3s ease; font-size: 13px;
        }
        .control-btn:hover { border-color: var(--primary); color: var(--primary); }
        .control-btn.primary { background: var(--primary); color: white; border: none; }
        .control-btn.primary:hover { background: var(--primary-dark); }

        .filter-bar {
            background: white; border-radius: 12px; padding: 15px 20px;
            box-shadow: 0 2px 8px rgba(0,0,0,.05);
            display: flex; flex-wrap: wrap; gap: 12px; align-items: flex-end;
            margin-bottom: 20px;
        }
        .filter-group { display: flex; flex-direction: column; gap: 4px; }
        .filter-group label { font-size: 11px; font-weight: 600; color: var(--gray-600); text-transform: uppercase; }
        .filter-group input,
        .filter-group select {
            padding: 8px 10px; border: 1px solid var(--gray-300);
            border-radius: 6px; font-size: 13px; background: white;
        }
        .filter-group input:focus,
        .filter-group select:focus { outline: none; border-color: var(--primary); }

        .quick-periods { display: flex; gap: 4px; margin-left: auto; }
        .quick-periods button {
            padding: 6px 12px; background: var(--gray-100);
            border: 1px solid var(--gray-200); border-radius: 6px;
            cursor: pointer; font-size: 12px; color: var(--gray-600);
            transition: all .2s;
        }
        .quick-periods button:hover { background: var(--primary-light); color: var(--primary); border-color: var(--primary); }
        .quick-periods button.active { background: var(--primary); color: white; border-color: var(--primary); }

        .btn-apply { padding: 8px 18px; background: var(--primary); color: white; border: none; border-radius: 6px; font-size: 13px; cursor: pointer; font-weight: 600; }
        .btn-apply:hover { background: var(--primary-dark); }
        .btn-reset { padding: 8px 14px; background: white; color: var(--gray-600); border: 1px solid var(--gray-300); border-radius: 6px; font-size: 13px; cursor: pointer; }
        .btn-reset:hover { color: var(--danger); border-color: var(--danger); }

        /* ============================================================
           ÁREA DE TRABAJO LIBRE (canvas tipo escritorio)
           ============================================================ */
        #workspace {
            position: relative;
            min-height: 900px;
            background:
                linear-gradient(to right, rgba(8,60,174,.04) 1px, transparent 1px) 0 0 / 20px 20px,
                linear-gradient(to bottom, rgba(8,60,174,.04) 1px, transparent 1px) 0 0 / 20px 20px;
            border: 1px dashed rgba(8,60,174,.15);
            border-radius: 12px;
            overflow: hidden;
        }

        /* ============================================================
           WIDGET CARD — comportamiento de ventana
           ============================================================ */
        .win {
            position: absolute;
            background: white;
            border-radius: 12px;
            box-shadow: 0 6px 22px rgba(0,0,0,.08), 0 1px 2px rgba(0,0,0,.05);
            border: 1px solid var(--gray-200);
            display: flex;
            flex-direction: column;
            overflow: hidden;
            transition: box-shadow .15s ease;
            will-change: transform, width, height;
        }
        .win:hover { box-shadow: 0 10px 28px rgba(0,0,0,.12), 0 2px 4px rgba(0,0,0,.06); }
        .win.dragging {
            box-shadow: 0 20px 40px rgba(0,0,0,.2);
            z-index: 9999 !important;
            cursor: grabbing;
        }
        .win.resizing { z-index: 9999 !important; }

        .win-header {
            padding: 12px 16px;
            background: var(--primary);
            color: white;
            display: flex;
            justify-content: space-between;
            align-items: center;
            cursor: move;
            user-select: none;
            flex-shrink: 0;
        }
        .win-title { display: flex; align-items: center; gap: 10px; }
        .win-title i { font-size: 16px; }
        .win-title h3 { margin: 0; font-size: 14px; font-weight: 600; }

        .win-controls { display: flex; gap: 4px; }
        .win-btn {
            width: 28px; height: 28px;
            border-radius: 6px;
            border: none;
            background: rgba(255,255,255,.15);
            color: white;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            transition: background .15s ease;
        }
        .win-btn:hover { background: rgba(255,255,255,.3); }
        .win-btn.close:hover { background: #dc3545; }

        .win-type-selector {
            display: flex; gap: 2px;
            background: rgba(255,255,255,.15);
            padding: 2px;
            border-radius: 4px;
        }
        .win-type-btn {
            width: 26px; height: 26px;
            border-radius: 4px;
            border: none;
            background: transparent;
            color: rgba(255,255,255,.85);
            cursor: pointer;
            font-size: 12px;
        }
        .win-type-btn:hover { background: rgba(255,255,255,.2); color: white; }
        .win-type-btn.active { background: white; color: var(--primary); }

        .win-content {
            flex: 1;
            padding: 16px;
            overflow: auto;
            font-size: 13px;
        }

        /* ============================================================
           HANDLES DE RESIZE (8 direcciones)
           ============================================================ */
        .resize-h {
            position: absolute;
            z-index: 10;
        }
        .resize-h.e  { right: 0;  top: 30px; bottom: 12px; width: 8px;  cursor: ew-resize; }
        .resize-h.w  { left: 0;   top: 30px; bottom: 12px; width: 8px;  cursor: ew-resize; }
        .resize-h.n  { top: 0;    left: 12px; right: 12px; height: 8px; cursor: ns-resize; }
        .resize-h.s  { bottom: 0; left: 12px; right: 12px; height: 8px; cursor: ns-resize; }
        .resize-h.ne { top: 0; right: 0; width: 14px; height: 14px; cursor: nesw-resize; }
        .resize-h.nw { top: 0; left: 0;  width: 14px; height: 14px; cursor: nwse-resize; }
        .resize-h.se { bottom: 0; right: 0; width: 14px; height: 14px; cursor: nwse-resize; }
        .resize-h.sw { bottom: 0; left: 0;  width: 14px; height: 14px; cursor: nesw-resize; }

        /* ============================================================
           KPIs y contenido interno
           ============================================================ */
        .kpi-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
            gap: 12px;
        }
        .kpi-card {
            background: var(--gray-100);
            border-radius: 10px;
            padding: 12px;
            text-align: center;
            border: 1px solid var(--gray-200);
        }
        .kpi-card .label { font-size: 11px; color: var(--gray-600); margin-bottom: 4px; text-transform: uppercase; font-weight: 600; }
        .kpi-card .value { font-size: 22px; font-weight: 700; color: var(--gray-800); }

        .tender-table { width: 100%; border-collapse: collapse; font-size: 12px; }
        .tender-table th { text-align: left; padding: 8px; background: var(--primary-light); color: var(--primary); font-weight: 600; border-bottom: 2px solid var(--primary); }
        .tender-table td { padding: 8px; border-bottom: 1px solid var(--gray-200); }
        .tender-table tr:hover td { background: var(--primary-light); }

        .badge { padding: 4px 8px; border-radius: 12px; font-size: 10px; font-weight: 600; display: inline-block; }
        .badge-success { background: var(--success-light); color: var(--success); }
        .badge-warning { background: var(--warning-light); color: #856404; }
        .badge-danger  { background: var(--danger-light); color: var(--danger); }
        .badge-info    { background: var(--info-light); color: var(--info); }

        .tender-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 12px; }
        .tender-card { background: var(--gray-100); border-radius: 10px; padding: 12px; border: 1px solid var(--gray-200); }
        .tender-card-title { font-weight: 600; font-size: 13px; margin-bottom: 6px; }
        .tender-card-amount { font-size: 16px; font-weight: 700; color: var(--primary); margin: 8px 0; }
        .tender-card-footer { display: flex; justify-content: space-between; font-size: 11px; color: var(--gray-600); }

        .timeline { padding: 10px 0; }
        .timeline-item {
            display: flex; align-items: center; margin-bottom: 10px;
            padding: 8px 10px; background: var(--gray-100);
            border-radius: 8px; border-left: 4px solid var(--warning);
        }
        .timeline-date { min-width: 75px; font-weight: 600; color: var(--gray-600); font-size: 12px; }
        .timeline-content { flex: 1; padding: 0 10px; font-size: 12px; }
        .timeline-title { font-weight: 600; }
        .timeline-amount { font-weight: 700; color: var(--primary); font-size: 12px; }

        .pipeline-stage { margin-bottom: 14px; }
        .stage-header { display: flex; justify-content: space-between; margin-bottom: 6px; font-size: 12px; }
        .stage-name { font-weight: 600; color: var(--primary); }
        .stage-count { background: var(--primary-light); color: var(--primary); padding: 2px 8px; border-radius: 12px; font-size: 11px; }
        .stage-bar { height: 24px; background: var(--gray-200); border-radius: 12px; overflow: hidden; }
        .stage-bar-fill { height: 100%; background: var(--primary); border-radius: 12px; color: white; display: flex; align-items: center; justify-content: flex-end; padding-right: 8px; font-size: 11px; font-weight: 600; }

        .loading-overlay {
            position: fixed; inset: 0; background: rgba(255,255,255,.75);
            display: none; align-items: center; justify-content: center;
            z-index: 99999; flex-direction: column; gap: 15px;
        }
        .loading-overlay.active { display: flex; }
        .loading-spinner {
            width: 50px; height: 50px;
            border: 4px solid var(--gray-200);
            border-top-color: var(--primary);
            border-radius: 50%;
            animation: spin .8s linear infinite;
        }
        @keyframes spin { to { transform: rotate(360deg); } }

        /* Modal selector widgets */
        .widget-selector-modal {
            position: fixed; inset: 0; background: rgba(0,0,0,.5);
            z-index: 10000; display: none; align-items: center; justify-content: center;
        }
        .widget-selector-content {
            background: white; border-radius: 16px;
            width: 90%; max-width: 720px; max-height: 80vh; overflow-y: auto;
        }
        .widget-selector-header {
            padding: 20px; border-bottom: 1px solid var(--gray-200);
            display: flex; justify-content: space-between; align-items: center;
            background: var(--primary); color: white; position: sticky; top: 0; z-index: 10;
        }
        .widget-selector-header h2 { font-size: 18px; margin: 0; color: white; }
        .widget-category { margin: 16px 0 8px; padding: 0 20px; font-weight: 600; color: var(--primary); font-size: 13px; }
        .widget-list { padding: 0 20px 16px; }
        .widget-option {
            display: flex; align-items: center; padding: 12px;
            border: 1px solid var(--gray-200); border-radius: 8px;
            margin-bottom: 8px; cursor: pointer; transition: all .2s;
        }
        .widget-option:hover { border-color: var(--primary); background: var(--primary-light); }
        .widget-option input[type="checkbox"] { margin-right: 12px; width: 16px; height: 16px; }
        .widget-option-info h4 { margin: 0 0 3px; font-size: 14px; }
        .widget-option-info p { margin: 0; font-size: 12px; color: var(--gray-600); }
        .modal-footer { padding: 16px 20px; border-top: 1px solid var(--gray-200); text-align: right; position: sticky; bottom: 0; background: white; }
        .apply-btn { padding: 10px 24px; background: var(--primary); color: white; border: none; border-radius: 8px; cursor: pointer; font-weight: 600; font-size: 13px; }

        .hint-bar {
            background: #fffbe6; border: 1px solid #ffe58f; color: #856404;
            padding: 8px 14px; border-radius: 8px; font-size: 12px;
            margin-bottom: 12px; display: flex; align-items: center; gap: 8px;
        }
    </style>

    <!-- Header -->
    <div class="dashboard-header">
        <div class="header-title">
            <h1>Licitaciones</h1>
            <p>
                <i class="fas fa-user"></i>
                Hola, {{ Auth::user()->name }} ·
                <span id="fechaActual"></span>
            </p>
        </div>
        <div class="header-controls">
            <a class="control-btn primary" href="{{ route('bi.licitaciones.analisis') }}">
                <i class="fas fa-chart-line"></i><span>Análisis (embudo, competencia, márgenes)</span>
            </a>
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
            <label>Estado</label>
            <select id="filtroEstado">
                <option value="">Todos</option>
                <option value="En Proceso">En Proceso</option>
                <option value="Por Vencer">Por Vencer</option>
                <option value="Adjudicada">Adjudicada</option>
                <option value="No Adjudicada">No Adjudicada</option>
                <option value="Vencida">Vencida</option>
            </select>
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

    <div class="hint-bar">
        <i class="fas fa-hand-pointer"></i>
        <span>
            Arrastra el encabezado azul para mover cada ventana · Arrastra los bordes o esquinas para redimensionarla ·
            Los cambios se guardan automáticamente.
        </span>
    </div>

    <!-- Workspace -->
    <div id="workspace"></div>

    <!-- Modal selector widgets -->
    <div class="widget-selector-modal" id="widgetSelectorModal" onclick="cerrarSelectorWidgets(event)">
        <div class="widget-selector-content" onclick="event.stopPropagation()">
            <div class="widget-selector-header">
                <h2><i class="fas fa-edit"></i> Personalizar Dashboard</h2>
                <button onclick="cerrarSelectorWidgets(event)" style="background:rgba(255,255,255,.2);border:none;font-size:18px;cursor:pointer;color:white;width:36px;height:36px;border-radius:50%;">&times;</button>
            </div>

            <div class="widget-category">📊 KPIs y Métricas</div>
            <div class="widget-list">
                <div class="widget-option" data-widget="kpis-licitaciones">
                    <input type="checkbox" class="widget-checkbox" checked>
                    <div class="widget-option-info"><h4>KPIs de Licitaciones</h4><p>Total, monto, tasa de éxito</p></div>
                </div>
                <div class="widget-option" data-widget="tasa-exito">
                    <input type="checkbox" class="widget-checkbox" checked>
                    <div class="widget-option-info"><h4>Tasa de Éxito</h4><p>Ganadas vs Perdidas vs En Proceso</p></div>
                </div>
            </div>

            <div class="widget-category">📋 Listados</div>
            <div class="widget-list">
                <div class="widget-option" data-widget="licitaciones-activas">
                    <input type="checkbox" class="widget-checkbox" checked>
                    <div class="widget-option-info"><h4>Licitaciones Activas</h4><p>Listado de licitaciones en curso</p></div>
                </div>
                <div class="widget-option" data-widget="proximos-cierres">
                    <input type="checkbox" class="widget-checkbox" checked>
                    <div class="widget-option-info"><h4>Próximos Cierres</h4><p>Cierres en los próximos días</p></div>
                </div>
                <div class="widget-option" data-widget="historial-licitaciones">
                    <input type="checkbox" class="widget-checkbox" checked>
                    <div class="widget-option-info"><h4>Historial</h4><p>Ganadas y perdidas</p></div>
                </div>
            </div>

            <div class="widget-category">📈 Análisis</div>
            <div class="widget-list">
                <div class="widget-option" data-widget="top-clientes">
                    <input type="checkbox" class="widget-checkbox" checked>
                    <div class="widget-option-info"><h4>Top Clientes</h4><p>Clientes con más licitaciones</p></div>
                </div>
                <div class="widget-option" data-widget="pipeline-ventas">
                    <input type="checkbox" class="widget-checkbox" checked>
                    <div class="widget-option-info"><h4>Pipeline</h4><p>Embudo por estado</p></div>
                </div>
                <div class="widget-option" data-widget="montos-por-mes">
                    <input type="checkbox" class="widget-checkbox" checked>
                    <div class="widget-option-info"><h4>Montos por Mes</h4><p>Evolución de montos</p></div>
                </div>
                <div class="widget-option" data-widget="timeline-licitaciones">
                    <input type="checkbox" class="widget-checkbox" checked>
                    <div class="widget-option-info"><h4>Timeline</h4><p>Línea de tiempo de próximos eventos</p></div>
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
// CONFIGURACIÓN GLOBAL
// ============================================
const API_DASHBOARD = '/proyectos/licitaciones/dashboard-data';
const API_PROYECTOS = '/api/proyectos/activos';
const STORAGE_KEY   = 'tenderWindowsLayout_v1';

const workspace = document.getElementById('workspace');

let dashboardData = {};
let filtrosActuales = { fecha_inicio: '', fecha_fin: '', estado: '', proyecto_id: '' };

// Última posición Z para stacking
let zTop = 10;
function bumpZ(win) { win.style.zIndex = ++zTop; }

// ============================================
// CONFIGURACIÓN DE WIDGETS
// ============================================
const widgetsConfig = {
    'kpis-licitaciones': {
        titulo: 'KPIs de Licitaciones',
        icono: 'fa-chart-line',
        tipos: ['kpi', 'barra', 'tabla'],
        contenido: (tipo) => generarKPIsLicitaciones(tipo),
        defaultSize: { w: 640, h: 260 },
    },
    'tasa-exito': {
        titulo: 'Tasa de Éxito',
        icono: 'fa-chart-pie',
        tipos: ['kpi', 'barra', 'pastel'],
        contenido: (tipo) => generarTasaExito(tipo),
        defaultSize: { w: 380, h: 260 },
    },
    'licitaciones-activas': {
        titulo: 'Licitaciones Activas',
        icono: 'fa-file-signature',
        tipos: ['tabla', 'cards'],
        contenido: (tipo) => generarLicitacionesActivas(tipo),
        defaultSize: { w: 600, h: 340 },
    },
    'proximos-cierres': {
        titulo: 'Próximos Cierres',
        icono: 'fa-clock',
        tipos: ['tabla', 'cards', 'timeline'],
        contenido: (tipo) => generarProximosCierres(tipo),
        defaultSize: { w: 500, h: 300 },
    },
    'historial-licitaciones': {
        titulo: 'Historial',
        icono: 'fa-history',
        tipos: ['tabla', 'cards'],
        contenido: (tipo) => generarHistorialLicitaciones(tipo),
        defaultSize: { w: 560, h: 300 },
    },
    'top-clientes': {
        titulo: 'Top Clientes',
        icono: 'fa-trophy',
        tipos: ['tabla', 'barra'],
        contenido: (tipo) => generarTopClientes(tipo),
        defaultSize: { w: 500, h: 300 },
    },
    'timeline-licitaciones': {
        titulo: 'Timeline',
        icono: 'fa-calendar-alt',
        tipos: ['timeline', 'tabla'],
        contenido: (tipo) => generarTimelineLicitaciones(tipo),
        defaultSize: { w: 480, h: 320 },
    },
    'pipeline-ventas': {
        titulo: 'Pipeline',
        icono: 'fa-filter',
        tipos: ['embudo', 'tabla'],
        contenido: (tipo) => generarPipelineVentas(tipo),
        defaultSize: { w: 500, h: 320 },
    },
    'montos-por-mes': {
        titulo: 'Montos por Mes',
        icono: 'fa-chart-bar',
        tipos: ['barra', 'tabla'],
        contenido: (tipo) => generarMontosPorMes(tipo),
        defaultSize: { w: 520, h: 300 },
    },
};

// ============================================
// UTILIDADES
// ============================================
const fmtMoney = n => '$' + Number(n || 0).toLocaleString('es-MX', { maximumFractionDigits: 0 });
const fmtDate  = f => f ? String(f).substring(0, 10) : '—';

function notificar(msg, tipo = 'info') {
    const colores = { success: 'var(--success)', error: 'var(--danger)', info: 'var(--info)', warning: 'var(--warning)' };
    const n = document.createElement('div');
    n.style.cssText = `
        position: fixed; top: 20px; right: 20px; padding: 14px 22px;
        background: ${colores[tipo] || colores.info}; color: white;
        border-radius: 8px; box-shadow: 0 5px 15px rgba(0,0,0,.2);
        z-index: 100000; font-size: 13px;
    `;
    n.textContent = msg;
    document.body.appendChild(n);
    setTimeout(() => n.remove(), 2500);
}
function mostrarLoading(show) {
    document.getElementById('loadingOverlay').classList.toggle('active', show);
}

// ============================================
// CARGA DE DATOS
// ============================================
async function cargarDatos() {
    mostrarLoading(true);
    try {
        const params = new URLSearchParams();
        Object.entries(filtrosActuales).forEach(([k, v]) => { if (v) params.append(k, v); });

        const res = await fetch(`${API_DASHBOARD}?${params}`, {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        });
        if (!res.ok) throw new Error('HTTP ' + res.status);
        const data = await res.json();
        if (!data.success) throw new Error(data.message || 'Error backend');

        dashboardData = data;

        // Re-renderizar el contenido de cada ventana
        document.querySelectorAll('.win').forEach(win => {
            const id = win.dataset.widgetId;
            const tipo = win.dataset.tipo;
            const cfg = widgetsConfig[id];
            if (cfg && tipo) {
                win.querySelector('.win-content').innerHTML = cfg.contenido(tipo);
            }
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
        case 'hoy':       desde = hasta; break;
        case 'mes':       desde = new Date(hoy.getFullYear(), hoy.getMonth(), 1).toISOString().split('T')[0]; break;
        case 'trimestre': const t = Math.floor(hoy.getMonth() / 3); desde = new Date(hoy.getFullYear(), t * 3, 1).toISOString().split('T')[0]; break;
        case 'año':       desde = new Date(hoy.getFullYear(), 0, 1).toISOString().split('T')[0]; break;
    }
    setFechas(desde, hasta);
    document.querySelectorAll('.quick-periods button').forEach(b => b.classList.toggle('active', b.dataset.periodo === periodo));
    aplicarFiltros();
}
function aplicarFiltros() {
    filtrosActuales.fecha_inicio = document.getElementById('filtroFechaInicio').value;
    filtrosActuales.fecha_fin    = document.getElementById('filtroFechaFin').value;
    filtrosActuales.estado       = document.getElementById('filtroEstado').value;
    filtrosActuales.proyecto_id  = document.getElementById('filtroProyecto').value;
    cargarDatos();
}
function limpiarFiltros() {
    document.getElementById('filtroEstado').value = '';
    document.getElementById('filtroProyecto').value = '';
    aplicarPeriodo('mes');
}

// ============================================
// RENDERIZADO DE CONTENIDO
// ============================================
function generarKPIsLicitaciones(tipo) {
    const k = dashboardData.kpis || {};
    if (tipo === 'tabla') {
        return `<table class="tender-table"><thead><tr><th>Métrica</th><th>Valor</th></tr></thead><tbody>
            <tr><td>Total</td><td><strong>${k.total_licitaciones || 0}</strong></td></tr>
            <tr><td>Monto total</td><td>${fmtMoney(k.monto_total)}</td></tr>
            <tr><td>Activas</td><td>${k.activas || 0}</td></tr>
            <tr><td>Adjudicadas</td><td>${k.adjudicadas || 0}</td></tr>
            <tr><td>No adjudicadas</td><td>${k.no_adjudicadas || 0}</td></tr>
            <tr><td>Tasa de éxito</td><td>${k.tasa_exito || 0}%</td></tr>
        </tbody></table>`;
    }
    if (tipo === 'barra') {
        const arr = [
            { k: 'Activas', v: k.activas || 0, c: 'var(--primary)' },
            { k: 'Adjudicadas', v: k.adjudicadas || 0, c: 'var(--success)' },
            { k: 'No Adj.', v: k.no_adjudicadas || 0, c: 'var(--danger)' },
            { k: 'Vencidas', v: k.vencidas || 0, c: 'var(--warning)' },
        ];
        const max = Math.max(...arr.map(a => a.v), 1);
        return `<div style="display:flex;align-items:flex-end;gap:16px;height:160px;justify-content:center;padding:10px;">
            ${arr.map(a => `
                <div style="text-align:center;">
                    <div style="height:${Math.max(20, (a.v / max) * 130)}px;width:38px;background:${a.c};border-radius:4px 4px 0 0;margin:0 auto;"></div>
                    <div style="margin-top:5px;font-size:12px;font-weight:700;">${a.v}</div>
                    <div style="font-size:10px;color:#6c757d;">${a.k}</div>
                </div>`).join('')}
        </div>`;
    }
    return `<div class="kpi-grid">
        <div class="kpi-card"><div class="label">Total</div><div class="value">${k.total_licitaciones || 0}</div></div>
        <div class="kpi-card"><div class="label">Monto Total</div><div class="value">${fmtMoney(k.monto_total)}</div></div>
        <div class="kpi-card"><div class="label">Activas</div><div class="value" style="color:var(--primary)">${k.activas || 0}</div></div>
        <div class="kpi-card"><div class="label">Adjudicadas</div><div class="value" style="color:var(--success)">${k.adjudicadas || 0}</div></div>
        <div class="kpi-card"><div class="label">Tasa Éxito</div><div class="value">${k.tasa_exito || 0}%</div></div>
        <div class="kpi-card"><div class="label">Monto Ganado</div><div class="value" style="color:var(--success)">${fmtMoney(k.monto_ganado)}</div></div>
    </div>`;
}

function generarTasaExito(tipo) {
    const k = dashboardData.kpis || {};
    const g = k.adjudicadas || 0, p = k.no_adjudicadas || 0, pr = k.activas || 0;
    const total = g + p + pr || 1;
    const pg = (g / total * 100).toFixed(0), pp = (pr / total * 100).toFixed(0), pe = (p / total * 100).toFixed(0);

    if (tipo === 'barra') {
        return `<div style="display:flex;flex-direction:column;gap:12px;">
            ${[['Ganadas', g, pg, 'var(--success)'], ['En Proceso', pr, pp, 'var(--warning)'], ['Perdidas', p, pe, 'var(--danger)']].map(([lbl, val, pct, c]) => `
                <div>
                    <div style="display:flex;justify-content:space-between;font-size:12px;"><span>${lbl}</span><strong>${val} (${pct}%)</strong></div>
                    <div style="height:16px;background:#e9ecef;border-radius:8px;overflow:hidden;margin-top:4px;">
                        <div style="width:${pct}%;height:100%;background:${c};"></div>
                    </div>
                </div>`).join('')}
        </div>`;
    }
    if (tipo === 'pastel') {
        return `<div style="display:flex;justify-content:center;align-items:center;height:180px;">
            <svg width="150" height="150" viewBox="0 0 42 42">
                <circle cx="21" cy="21" r="15.9" fill="transparent" stroke="var(--success)" stroke-width="6" stroke-dasharray="${pg} ${100 - pg}" stroke-dashoffset="0"/>
                <circle cx="21" cy="21" r="15.9" fill="transparent" stroke="var(--warning)" stroke-width="6" stroke-dasharray="${pp} ${100 - pp}" stroke-dashoffset="-${pg}"/>
                <circle cx="21" cy="21" r="15.9" fill="transparent" stroke="var(--danger)" stroke-width="6" stroke-dasharray="${pe} ${100 - pe}" stroke-dashoffset="-${+pg + +pp}"/>
                <text x="21" y="21" text-anchor="middle" dy=".3em" font-size="7" font-weight="bold">${k.tasa_exito || 0}%</text>
            </svg>
        </div>
        <div style="display:flex;justify-content:space-around;margin-top:8px;font-size:11px;">
            <span><span style="display:inline-block;width:8px;height:8px;background:var(--success);border-radius:50%;margin-right:3px;"></span>Ganadas ${g}</span>
            <span><span style="display:inline-block;width:8px;height:8px;background:var(--warning);border-radius:50%;margin-right:3px;"></span>Proceso ${pr}</span>
            <span><span style="display:inline-block;width:8px;height:8px;background:var(--danger);border-radius:50%;margin-right:3px;"></span>Perdidas ${p}</span>
        </div>`;
    }
    return `<div class="kpi-grid">
        <div class="kpi-card"><div class="label">Ganadas</div><div class="value" style="color:var(--success)">${g}</div><span class="badge badge-success">${pg}%</span></div>
        <div class="kpi-card"><div class="label">En Proceso</div><div class="value" style="color:var(--warning)">${pr}</div><span class="badge badge-warning">${pp}%</span></div>
        <div class="kpi-card"><div class="label">Perdidas</div><div class="value" style="color:var(--danger)">${p}</div><span class="badge badge-danger">${pe}%</span></div>
    </div>`;
}

function generarLicitacionesActivas(tipo) {
    const items = dashboardData.activas || [];
    if (!items.length) return '<div style="text-align:center;padding:20px;color:#6c757d;">Sin licitaciones activas</div>';
    if (tipo === 'cards') {
        return `<div class="tender-grid">${items.slice(0, 12).map(l => `
            <div class="tender-card">
                <div class="tender-card-title">${l.nombre || l.folio}</div>
                <span class="badge badge-warning">${l.estado}</span>
                <div class="tender-card-amount">${fmtMoney(l.monto_estimado)}</div>
                <div class="tender-card-footer"><span>${l.cliente || '—'}</span><span>${fmtDate(l.fecha_cierre)}</span></div>
            </div>`).join('')}</div>`;
    }
    return `<table class="tender-table">
        <thead><tr><th>Folio</th><th>Nombre</th><th>Cliente</th><th>Monto</th><th>Cierre</th><th>Estado</th></tr></thead>
        <tbody>${items.slice(0, 30).map(l => `
            <tr>
                <td><strong>${l.folio || '—'}</strong></td>
                <td>${l.nombre || '—'}</td>
                <td>${l.cliente || '—'}</td>
                <td>${fmtMoney(l.monto_estimado)}</td>
                <td>${fmtDate(l.fecha_cierre)}</td>
                <td><span class="badge badge-warning">${l.estado}</span></td>
            </tr>`).join('')}</tbody>
    </table>`;
}

function generarProximosCierres(tipo) {
    const items = dashboardData.proximos || [];
    if (!items.length) return '<div style="text-align:center;padding:20px;color:#6c757d;">Sin cierres próximos</div>';
    if (tipo === 'cards') {
        return `<div class="tender-grid">${items.map(l => `
            <div class="tender-card">
                <div class="tender-card-title">${l.nombre || l.folio}</div>
                <span class="badge ${l.dias_restantes <= 3 ? 'badge-danger' : 'badge-warning'}">${l.dias_restantes} días</span>
                <div class="tender-card-amount">${fmtMoney(l.monto_estimado)}</div>
                <div class="tender-card-footer"><span>${l.cliente || '—'}</span><span>${fmtDate(l.fecha_cierre)}</span></div>
            </div>`).join('')}</div>`;
    }
    if (tipo === 'timeline') return generarTimelineLicitaciones(tipo);
    return `<table class="tender-table">
        <thead><tr><th>Folio</th><th>Nombre</th><th>Cliente</th><th>Monto</th><th>Cierre</th><th>Días</th></tr></thead>
        <tbody>${items.map(l => `
            <tr>
                <td><strong>${l.folio || '—'}</strong></td>
                <td>${l.nombre || '—'}</td>
                <td>${l.cliente || '—'}</td>
                <td>${fmtMoney(l.monto_estimado)}</td>
                <td>${fmtDate(l.fecha_cierre)}</td>
                <td><span class="badge ${l.dias_restantes <= 3 ? 'badge-danger' : l.dias_restantes <= 7 ? 'badge-warning' : 'badge-info'}">${l.dias_restantes}</span></td>
            </tr>`).join('')}</tbody>
    </table>`;
}

function generarHistorialLicitaciones() {
    const items = dashboardData.historial || [];
    if (!items.length) return '<div style="text-align:center;padding:20px;color:#6c757d;">Sin historial</div>';
    return `<table class="tender-table">
        <thead><tr><th>Folio</th><th>Nombre</th><th>Cliente</th><th>Monto</th><th>Estado</th></tr></thead>
        <tbody>${items.slice(0, 30).map(l => `
            <tr>
                <td><strong>${l.folio || '—'}</strong></td>
                <td>${l.nombre || '—'}</td>
                <td>${l.cliente || '—'}</td>
                <td>${fmtMoney(l.monto_estimado)}</td>
                <td><span class="badge ${l.estado === 'Adjudicada' ? 'badge-success' : 'badge-danger'}">${l.estado}</span></td>
            </tr>`).join('')}</tbody>
    </table>`;
}

function generarTopClientes(tipo) {
    const items = dashboardData.top_clientes || [];
    if (!items.length) return '<div style="text-align:center;padding:20px;color:#6c757d;">Sin clientes</div>';
    if (tipo === 'barra') {
        const max = Math.max(...items.map(i => i.monto_total), 1);
        return `<div style="display:flex;flex-direction:column;gap:10px;">
            ${items.slice(0, 6).map(i => `
                <div>
                    <div style="display:flex;justify-content:space-between;font-size:12px;margin-bottom:4px;">
                        <span>${i.cliente}</span><strong>${fmtMoney(i.monto_total)}</strong>
                    </div>
                    <div style="height:8px;background:#e9ecef;border-radius:4px;overflow:hidden;">
                        <div style="width:${(i.monto_total / max) * 100}%;height:100%;background:var(--primary);"></div>
                    </div>
                </div>`).join('')}
        </div>`;
    }
    return `<table class="tender-table">
        <thead><tr><th>Cliente</th><th>Licit.</th><th>Monto</th><th>Ganadas</th></tr></thead>
        <tbody>${items.map(i => `
            <tr>
                <td><strong>${i.cliente}</strong></td>
                <td>${i.total_licitaciones}</td>
                <td>${fmtMoney(i.monto_total)}</td>
                <td><span class="badge badge-success">${i.ganadas || 0}</span></td>
            </tr>`).join('')}</tbody>
    </table>`;
}

function generarTimelineLicitaciones() {
    const items = dashboardData.proximos || [];
    if (!items.length) return '<div style="text-align:center;padding:20px;color:#6c757d;">Sin eventos</div>';
    return `<div class="timeline">
        ${items.map(l => `
            <div class="timeline-item">
                <div class="timeline-date">${fmtDate(l.fecha_cierre)}</div>
                <div class="timeline-content">
                    <div class="timeline-title">${l.nombre || l.folio}</div>
                    <div style="font-size:11px;color:#6c757d;">${l.cliente || '—'}</div>
                </div>
                <div class="timeline-amount">${fmtMoney(l.monto_estimado)}</div>
            </div>`).join('')}
    </div>`;
}

function generarPipelineVentas(tipo) {
    const items = dashboardData.pipeline || [];
    if (!items.length) return '<div style="text-align:center;padding:20px;color:#6c757d;">Sin pipeline</div>';
    if (tipo === 'tabla') {
        return `<table class="tender-table">
            <thead><tr><th>Estado</th><th>Licitaciones</th><th>Monto</th></tr></thead>
            <tbody>${items.map(p => `<tr><td><strong>${p.label}</strong></td><td>${p.total}</td><td>${fmtMoney(p.monto)}</td></tr>`).join('')}</tbody>
        </table>`;
    }
    return items.map(p => `
        <div class="pipeline-stage">
            <div class="stage-header"><span class="stage-name">${p.label}</span><span class="stage-count">${p.total}</span></div>
            <div class="stage-bar"><div class="stage-bar-fill" style="width:${p.pct}%;">${fmtMoney(p.monto)}</div></div>
        </div>`).join('');
}

function generarMontosPorMes(tipo) {
    const items = dashboardData.montos_mes || [];
    if (!items.length) return '<div style="text-align:center;padding:20px;color:#6c757d;">Sin datos por mes</div>';
    if (tipo === 'barra') {
        const max = Math.max(...items.map(i => i.monto_total), 1);
        return `<div style="display:flex;align-items:flex-end;gap:12px;height:160px;justify-content:center;padding:10px;">
            ${items.map(i => {
                const h = Math.max(20, (i.monto_total / max) * 130);
                return `<div style="text-align:center;">
                    <div style="height:${h}px;width:38px;background:var(--primary);border-radius:4px 4px 0 0;margin:0 auto;"></div>
                    <div style="margin-top:5px;font-size:10px;">${i.mes.substring(5)}</div>
                    <div style="font-size:9px;color:#6c757d;">${fmtMoney(i.monto_total)}</div>
                </div>`;
            }).join('')}
        </div>`;
    }
    return `<table class="tender-table">
        <thead><tr><th>Mes</th><th>Licit.</th><th>Monto</th><th>Ganadas</th></tr></thead>
        <tbody>${items.map(i => `<tr><td><strong>${i.mes}</strong></td><td>${i.total_licitaciones}</td><td>${fmtMoney(i.monto_total)}</td><td>${i.ganadas || 0}</td></tr>`).join('')}</tbody>
    </table>`;
}

// ============================================
// CREAR VENTANA (WIDGET)
// ============================================
function crearVentana(widgetId, opts = {}) {
    const cfg = widgetsConfig[widgetId];
    if (!cfg) return;

    const id = 'win_' + widgetId + '_' + Date.now();
    const tipo = opts.tipo || cfg.tipos[0];
    const size = opts.size || cfg.defaultSize;
    const pos  = opts.pos || { x: 20 + (zTop % 3) * 20, y: 20 + Object.keys(widgetsConfig).indexOf(widgetId) * 20 };

    const html = `
        <div class="win"
             id="${id}"
             data-widget-id="${widgetId}"
             data-tipo="${tipo}"
             style="left:${pos.x}px; top:${pos.y}px; width:${size.w}px; height:${size.h}px; z-index:${++zTop};">

            <div class="win-header">
                <div class="win-title">
                    <i class="fas ${cfg.icono}"></i>
                    <h3>${cfg.titulo}</h3>
                </div>
                <div class="win-controls">
                    <div class="win-type-selector">
                        ${cfg.tipos.map(t => `
                            <button class="win-type-btn ${t === tipo ? 'active' : ''}"
                                    title="Ver como ${t}"
                                    onclick="cambiarTipo(this, '${t}')">
                                ${iconTipo(t)}
                            </button>`).join('')}
                    </div>
                    <button class="win-btn" title="Minimizar" onclick="minimizarVentana(this)">—</button>
                    <button class="win-btn close" title="Cerrar" onclick="cerrarVentana(this)">×</button>
                </div>
            </div>

            <div class="win-content">${cfg.contenido(tipo)}</div>

            <!-- Handles de resize -->
            <div class="resize-h e"  data-dir="e"></div>
            <div class="resize-h w"  data-dir="w"></div>
            <div class="resize-h n"  data-dir="n"></div>
            <div class="resize-h s"  data-dir="s"></div>
            <div class="resize-h ne" data-dir="ne"></div>
            <div class="resize-h nw" data-dir="nw"></div>
            <div class="resize-h se" data-dir="se"></div>
            <div class="resize-h sw" data-dir="sw"></div>
        </div>`;

    workspace.insertAdjacentHTML('beforeend', html);

    const win = document.getElementById(id);
    activarDragYResize(win);
    bumpZ(win);
    return win;
}

function iconTipo(t) {
    const map = { kpi: '📊', tabla: '📋', barra: '📈', linea: '📉', pastel: '🥧', cards: '🗂️', timeline: '🕒', embudo: '🔻' };
    return map[t] || '📊';
}

function cambiarTipo(btn, tipo) {
    const win = btn.closest('.win');
    const id = win.dataset.widgetId;
    const cfg = widgetsConfig[id];
    win.dataset.tipo = tipo;
    win.querySelectorAll('.win-type-btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    win.querySelector('.win-content').innerHTML = cfg.contenido(tipo);
    guardarLayout();
}

function cerrarVentana(el) {
    const win = el.closest('.win');
    if (confirm('¿Cerrar esta ventana?')) {
        win.remove();
        guardarLayout();
    }
}

function minimizarVentana(el) {
    const win = el.closest('.win');
    const content = win.querySelector('.win-content');
    const isMin = win.dataset.min === '1';
    if (isMin) {
        win.style.height = win.dataset.prevH + 'px';
        content.style.display = '';
        win.dataset.min = '0';
        el.textContent = '—';
    } else {
        win.dataset.prevH = win.offsetHeight;
        win.style.height = 'auto';
        content.style.display = 'none';
        win.dataset.min = '1';
        el.textContent = '▢';
    }
    guardarLayout();
}

// ============================================
// DRAG (mover ventana)
// ============================================
function activarDragYResize(win) {
    const header = win.querySelector('.win-header');

    // --- DRAG ---
    header.addEventListener('mousedown', (e) => {
        if (e.target.closest('.win-btn') || e.target.closest('.win-type-btn')) return;
        e.preventDefault();
        bumpZ(win);
        win.classList.add('dragging');

        const startX = e.clientX;
        const startY = e.clientY;
        const startLeft = win.offsetLeft;
        const startTop = win.offsetTop;

        function onMove(ev) {
            const maxX = workspace.clientWidth - win.offsetWidth;
            const maxY = workspace.clientHeight - win.offsetHeight;
            win.style.left = Math.max(0, Math.min(maxX, startLeft + ev.clientX - startX)) + 'px';
            win.style.top  = Math.max(0, Math.min(maxY, startTop  + ev.clientY - startY)) + 'px';
        }
        function onUp() {
            document.removeEventListener('mousemove', onMove);
            document.removeEventListener('mouseup', onUp);
            win.classList.remove('dragging');
            guardarLayout();
        }
        document.addEventListener('mousemove', onMove);
        document.addEventListener('mouseup', onUp);
    });

    // --- RESIZE ---
    win.querySelectorAll('.resize-h').forEach(handle => {
        handle.addEventListener('mousedown', (e) => {
            e.preventDefault();
            e.stopPropagation();
            bumpZ(win);
            win.classList.add('resizing');

            const dir = handle.dataset.dir;
            const startX = e.clientX;
            const startY = e.clientY;
            const startLeft = win.offsetLeft;
            const startTop = win.offsetTop;
            const startW = win.offsetWidth;
            const startH = win.offsetHeight;

            function onMove(ev) {
                const dx = ev.clientX - startX;
                const dy = ev.clientY - startY;

                let newW = startW, newH = startH, newL = startLeft, newT = startTop;

                if (dir.includes('e')) newW = Math.max(220, startW + dx);
                if (dir.includes('w')) { newW = Math.max(220, startW - dx); newL = startLeft + (startW - newW); }
                if (dir.includes('s')) newH = Math.max(120, startH + dy);
                if (dir.includes('n')) { newH = Math.max(120, startH - dy); newT = startTop + (startH - newH); }

                // límites
                if (newL < 0) { newW += newL; newL = 0; }
                if (newT < 0) { newH += newT; newT = 0; }
                if (newL + newW > workspace.clientWidth)  newW = workspace.clientWidth  - newL;
                if (newT + newH > workspace.clientHeight) newH = workspace.clientHeight - newT;

                win.style.width  = newW + 'px';
                win.style.height = newH + 'px';
                win.style.left   = newL + 'px';
                win.style.top    = newT + 'px';
            }
            function onUp() {
                document.removeEventListener('mousemove', onMove);
                document.removeEventListener('mouseup', onUp);
                win.classList.remove('resizing');
                guardarLayout();
            }
            document.addEventListener('mousemove', onMove);
            document.addEventListener('mouseup', onUp);
        });
    });

    // Click para subir al frente
    win.addEventListener('mousedown', () => bumpZ(win));
}

// ============================================
// LAYOUT: GUARDAR / CARGAR / RESETEAR
// ============================================
function guardarLayout() {
    const wins = [];
    document.querySelectorAll('.win').forEach(w => {
        wins.push({
            widgetId: w.dataset.widgetId,
            tipo: w.dataset.tipo,
            x: parseInt(w.style.left) || 0,
            y: parseInt(w.style.top) || 0,
            w: parseInt(w.style.width) || 400,
            h: parseInt(w.style.height) || 250,
            z: parseInt(w.style.zIndex) || 1,
            min: w.dataset.min === '1',
        });
    });
    localStorage.setItem(STORAGE_KEY, JSON.stringify(wins));
    notificar('Layout guardado', 'success');
}

function cargarLayout() {
    workspace.innerHTML = '';
    const data = localStorage.getItem(STORAGE_KEY);
    if (!data) {
        // Layout por defecto
        const defaults = [
            ['kpis-licitaciones', 'kpi',    640, 260,  20, 20],
            ['licitaciones-activas', 'tabla', 640, 340,  20, 300],
            ['tasa-exito',       'pastel',  380, 260, 680, 20],
            ['pipeline-ventas',  'embudo',  380, 340, 680, 300],
            ['proximos-cierres', 'tabla',   520, 300,  20, 660],
            ['montos-por-mes',   'barra',   520, 300, 560, 660],
            ['top-clientes',     'tabla',   440, 300, 1100, 660],
            ['timeline-licitaciones', 'timeline', 440, 300, 1100, 20],
        ];
        defaults.forEach(([wid, tipo, w, h, x, y]) => {
            crearVentana(wid, { tipo, size: { w, h }, pos: { x, y } });
        });
        guardarLayout();
        return;
    }

    try {
        const layout = JSON.parse(data);
        layout.sort((a, b) => (a.z || 0) - (b.z || 0)).forEach(item => {
            const win = crearVentana(item.widgetId, {
                tipo: item.tipo,
                size: { w: item.w, h: item.h },
                pos:  { x: item.x, y: item.y },
            });
            if (win) {
                win.style.zIndex = item.z;
                zTop = Math.max(zTop, item.z);
                if (item.min) {
                    win.dataset.prevH = item.h;
                    win.style.height = 'auto';
                    win.querySelector('.win-content').style.display = 'none';
                    win.dataset.min = '1';
                }
            }
        });
    } catch (e) {
        console.error('Error cargando layout', e);
    }
}

function resetearLayout() {
    if (confirm('¿Resetear el layout a su estado original?')) {
        localStorage.removeItem(STORAGE_KEY);
        cargarLayout();
        notificar('Layout restaurado', 'success');
    }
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
    let x = 20, y = 20, rowH = 0;
    const maxW = workspace.clientWidth - 40;

    seleccionados.forEach(wid => {
        const cfg = widgetsConfig[wid];
        if (!cfg) return;
        const w = cfg.defaultSize.w, h = cfg.defaultSize.h;
        if (x + w > maxW) { x = 20; y += rowH + 20; rowH = 0; }
        crearVentana(wid, { size: { w, h }, pos: { x, y } });
        x += w + 20;
        rowH = Math.max(rowH, h);
    });

    document.getElementById('widgetSelectorModal').style.display = 'none';
    guardarLayout();
    cargarDatos();
    notificar('Dashboard actualizado', 'success');
}

// ============================================
// INIT
// ============================================
document.addEventListener('DOMContentLoaded', async () => {
    document.getElementById('fechaActual').textContent = new Date().toLocaleDateString('es-MX', {
        year: 'numeric', month: 'long', day: 'numeric', hour: '2-digit', minute: '2-digit'
    });

    document.querySelectorAll('.quick-periods button').forEach(btn => {
        btn.addEventListener('click', () => aplicarPeriodo(btn.dataset.periodo));
    });
    ['filtroFechaInicio','filtroFechaFin','filtroEstado','filtroProyecto'].forEach(id => {
        document.getElementById(id).addEventListener('change', aplicarFiltros);
    });

    await cargarProyectosFiltro();
    aplicarPeriodo('mes');
    cargarLayout();
    await cargarDatos();
});
</script>
@endsection