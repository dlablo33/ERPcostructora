@extends('layouts.navigation')

@section('content')
<div class="min-h-screen bg-gray-50 text-gray-800">
    <style>
        :root {
            --primary: #083CAE;
            --primary-dark: #0a4bc9;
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
            --gray-100: #f8f9fa;
            --gray-200: #e9ecef;
            --gray-300: #dee2e6;
            --gray-400: #ced4da;
            --gray-500: #adb5bd;
            --gray-600: #6c757d;
            --gray-700: #495057;
            --gray-800: #343a40;
        }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
        @keyframes slideIn { from { transform: translateX(-20px); opacity: 0; } to { transform: translateX(0); opacity: 1; } }
        @keyframes pulse { 0%, 100% { transform: scale(1); } 50% { transform: scale(1.03); } }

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

        .period-selector { display: flex; gap: 4px; background: var(--gray-100); padding: 4px; border-radius: 6px; }
        .period-option {
            padding: 8px 16px; border-radius: 6px; cursor: pointer; font-size: 13px;
            transition: all .2s; color: var(--gray-600); font-weight: 500;
            border: none; background: transparent;
        }
        .period-option:hover { color: var(--gray-900); background: rgba(8,60,174,.05); }
        .period-option.active { background: white; box-shadow: 0 2px 4px rgba(0,0,0,.04); color: var(--primary); font-weight: 600; }

        .filtros-container {
            background: white; border-radius: 12px; padding: 20px 24px;
            margin-bottom: 20px; box-shadow: 0 4px 15px rgba(0,0,0,.05);
            border: 1px solid var(--gray-200);
        }
        .filtros-header { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 16px; }
        .filtros-titulo { display: flex; align-items: center; gap: 10px; font-weight: 600; font-size: 15px; color: var(--gray-800); }
        .filtros-titulo i { color: var(--primary); font-size: 18px; }

        .filtros-actions { display: flex; gap: 8px; }
        .btn-filtro { padding: 8px 16px; border-radius: 6px; border: none; font-size: 13px; font-weight: 500; cursor: pointer; transition: all .2s; display: flex; align-items: center; gap: 6px; }
        .btn-filtro-clear { background: var(--gray-100); color: var(--gray-700); }
        .btn-filtro-clear:hover { background: var(--gray-200); }
        .btn-filtro-apply { background: var(--primary); color: white; }
        .btn-filtro-apply:hover { background: var(--primary-dark); }

        .filtros-fechas {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 12px;
        }
        .filtro-fecha { display: flex; flex-direction: column; }
        .filtro-fecha label {
            font-size: 11px; font-weight: 600; color: var(--gray-600);
            text-transform: uppercase; letter-spacing: .5px; margin-bottom: 4px;
        }
        .filtro-fecha input,
        .filtro-fecha select {
            width: 100%;
            padding: 10px 12px;
            border: 2px solid var(--gray-200);
            border-radius: 8px;
            font-size: 14px;
            background: var(--gray-100);
            color: var(--gray-800);
            transition: all .2s;
            font-family: inherit;
        }
        .filtro-fecha input:focus,
        .filtro-fecha select:focus {
            outline: none; border-color: var(--primary); background: white;
            box-shadow: 0 0 0 4px rgba(8,60,174,.08);
        }

        /* ✅ Workspace con alto dinámico controlado por JS */
        #workspace {
            position: relative;
            min-height: 900px; /* se recalcula en JS */
            background:
                linear-gradient(to right, rgba(8,60,174,.04) 1px, transparent 1px) 0 0 / 20px 20px,
                linear-gradient(to bottom, rgba(8,60,174,.04) 1px, transparent 1px) 0 0 / 20px 20px;
            border: 1px dashed rgba(8,60,174,.15);
            border-radius: 12px;
            overflow: hidden;
            padding-bottom: 80px;
            transition: min-height .3s ease;
        }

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
        }
        .win:hover { box-shadow: 0 10px 28px rgba(0,0,0,.12); }
        .win.dragging { box-shadow: 0 20px 40px rgba(0,0,0,.2); z-index: 9999 !important; }
        .win.resizing { z-index: 9999 !important; }
        .win.loading { opacity: .6; pointer-events: none; }

        .win-header {
            padding: 12px 16px; background: var(--primary); color: white;
            display: flex; justify-content: space-between; align-items: center;
            cursor: move; user-select: none; flex-shrink: 0;
        }
        .win-title { display: flex; align-items: center; gap: 10px; }
        .win-title i { font-size: 16px; }
        .win-title h3 { margin: 0; font-size: 14px; font-weight: 600; }

        .win-controls { display: flex; gap: 4px; align-items: center; }

        .win-type-selector {
            display: flex; gap: 2px;
            background: rgba(255,255,255,.15);
            padding: 2px; border-radius: 4px;
            margin-right: 6px;
        }
        .win-type-btn {
            width: 26px; height: 26px; border-radius: 4px; border: none;
            background: transparent; color: rgba(255,255,255,.85);
            cursor: pointer; font-size: 12px;
            transition: all .15s;
        }
        .win-type-btn:hover { background: rgba(255,255,255,.2); color: white; }
        .win-type-btn.active { background: white; color: var(--primary); }

        .win-btn {
            width: 28px; height: 28px; border-radius: 6px; border: none;
            background: rgba(255,255,255,.15); color: white; cursor: pointer;
            display: flex; align-items: center; justify-content: center; font-size: 12px;
            transition: background .15s;
        }
        .win-btn:hover { background: rgba(255,255,255,.3); }
        .win-btn.close:hover { background: #dc3545; }

        .win-content { flex: 1; padding: 16px; overflow: auto; font-size: 13px; }

        .resize-h { position: absolute; z-index: 10; }
        .resize-h.e  { right: 0;  top: 30px; bottom: 12px; width: 8px;  cursor: ew-resize; }
        .resize-h.w  { left: 0;   top: 30px; bottom: 12px; width: 8px;  cursor: ew-resize; }
        .resize-h.n  { top: 0;    left: 12px; right: 12px; height: 8px; cursor: ns-resize; }
        .resize-h.s  { bottom: 0; left: 12px; right: 12px; height: 8px; cursor: ns-resize; }
        .resize-h.ne { top: 0; right: 0; width: 14px; height: 14px; cursor: nesw-resize; }
        .resize-h.nw { top: 0; left: 0;  width: 14px; height: 14px; cursor: nwse-resize; }
        .resize-h.se { bottom: 0; right: 0; width: 14px; height: 14px; cursor: nwse-resize; }
        .resize-h.sw { bottom: 0; left: 0;  width: 14px; height: 14px; cursor: nesw-resize; }

        .kpi-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); gap: 12px; }
        .kpi-card { background: var(--gray-100); border-radius: 10px; padding: 12px; text-align: center; border: 1px solid var(--gray-200); }
        .kpi-card .label { font-size: 11px; color: var(--gray-600); text-transform: uppercase; font-weight: 600; margin-bottom: 4px; }
        .kpi-card .value { font-size: 22px; font-weight: 700; color: var(--gray-800); }
        .kpi-card .value.primary { color: var(--primary); }
        .kpi-card .value.success { color: var(--success); }
        .kpi-card .value.danger { color: var(--danger); }
        .kpi-card .value.warning { color: var(--warning); }
        .kpi-card .value.info { color: var(--info); }
        .kpi-card .value.purple { color: var(--purple); }

        .finance-table { width: 100%; border-collapse: collapse; font-size: 12px; }
        .finance-table th { text-align: left; padding: 8px; background: var(--primary-light); color: var(--primary); font-weight: 600; border-bottom: 2px solid var(--primary); }
        .finance-table td { padding: 8px; border-bottom: 1px solid var(--gray-200); }
        .finance-table tr:hover td { background: var(--primary-light); }
        .finance-table .positive { color: var(--success); font-weight: 500; }
        .finance-table .negative { color: var(--danger); font-weight: 500; }
        .finance-table .primary { color: var(--primary); font-weight: 500; }
        .finance-table .text-right { text-align: right; }
        .finance-table .text-center { text-align: center; }

        .badge-status { padding: 3px 10px; border-radius: 12px; font-size: 10px; font-weight: 600; display: inline-block; }
        .badge-status.success { background: var(--success-light); color: #155724; }
        .badge-status.warning { background: var(--warning-light); color: #856404; }
        .badge-status.danger { background: var(--danger-light); color: #721c24; }
        .badge-status.info { background: var(--info-light); color: #0c5460; }
        .badge-status.primary { background: var(--primary-light); color: var(--primary); }

        .alert-item {
            display: flex; align-items: center; gap: 12px; padding: 10px 14px;
            border-radius: 8px; margin-bottom: 8px; font-size: 13px;
            border-left: 4px solid transparent;
        }
        .alert-item.warning { border-left-color: var(--warning); background: var(--warning-light); }
        .alert-item.danger  { border-left-color: var(--danger);  background: var(--danger-light); }
        .alert-item.success { border-left-color: var(--success); background: var(--success-light); }
        .alert-item.info    { border-left-color: var(--info);    background: var(--info-light); }

        .progress-bar-bg { width: 100%; height: 8px; background: var(--gray-200); border-radius: 4px; overflow: hidden; margin-top: 4px; }
        .progress-bar-fill { height: 100%; border-radius: 4px; transition: width .8s ease; }
        .progress-bar-fill.primary { background: var(--primary); }
        .progress-bar-fill.success { background: var(--success); }
        .progress-bar-fill.warning { background: var(--warning); }
        .progress-bar-fill.danger  { background: var(--danger); }
        .progress-bar-fill.info    { background: var(--info); }
        .progress-header { display: flex; justify-content: space-between; font-size: 12px; margin-bottom: 4px; color: var(--gray-700); }
        .progress-bar-container { margin: 10px 0; }

        .er-metrics-grid { display: grid; grid-template-columns: repeat(5, 1fr); gap: 1px; background: #dee2e6; border-radius: 8px; overflow: hidden; margin-bottom: 20px; }
        .er-metric-card { background: #fff; padding: 15px; text-align: center; }
        .er-metric-card .er-metric-label { font-size: 11px; color: #6c757d; text-transform: uppercase; letter-spacing: .5px; }
        .er-metric-card .er-metric-value { font-size: 18px; font-weight: bold; }
        .er-metric-card .er-metric-value.positive { color: #28a745; }
        .er-metric-card .er-metric-value.negative { color: #dc3545; }
        .er-metric-card .er-metric-value.primary { color: #083CAE; }

        .er-table-container { border: 1px solid #dee2e6; border-radius: 8px; overflow-x: auto; }
        .er-table { width: 100%; font-size: 13px; margin-bottom: 0; border-collapse: collapse; }
        .er-table thead th { background: #083CAE; color: white; padding: 12px 8px; text-align: center; font-size: 12px; border: 1px solid #0a4bc9; }
        .er-table thead th:first-child { text-align: left; }
        .er-table tbody td { padding: 10px 8px; border: 1px solid #dee2e6; vertical-align: middle; }
        .er-table .er-section-header { background: #f8f9fa; font-weight: bold; cursor: pointer; }
        .er-table .er-section-ingresos { background: #d4edda; }
        .er-table .er-section-gastos { background: #f8d7da; }
        .er-table .er-section-resultado { background: #d1ecf1; font-weight: bold; }
        .er-table .er-fila-detalle { background: #fff; }
        .er-table .er-fila-detalle:hover { background: #e8f0fe; }
        .er-table .er-text-right { text-align: right; }
        .er-table .er-text-center { text-align: center; }
        .er-table .er-porcentaje-bar { display: inline-block; width: 50px; height: 6px; background: #e9ecef; border-radius: 3px; overflow: hidden; vertical-align: middle; margin-right: 6px; }
        .er-table .er-bar-fill { display: block; height: 100%; border-radius: 3px; }

        .table-bancos { font-size: 12px; width: 100%; border-collapse: collapse; }
        .table-bancos thead th { text-align: left; padding: 8px 6px; background: var(--gray-100); color: var(--gray-700); font-weight: 600; border-bottom: 2px solid var(--gray-200); font-size: 10px; text-transform: uppercase; }
        .table-bancos tbody td { padding: 6px; border-bottom: 1px solid var(--gray-200); }
        .table-bancos tbody tr:hover td { background: var(--primary-light); }
        .table-bancos .text-right { text-align: right; }
        .table-bancos .positive { color: var(--success); font-weight: 600; }
        .table-bancos .negative { color: var(--danger); font-weight: 600; }
        .table-bancos .primary { color: var(--primary); font-weight: 600; }
        .table-bancos .purple { color: var(--purple); font-weight: 600; }

        .chart-bars { display: flex; align-items: flex-end; gap: 8px; height: 200px; padding: 10px 0; }
        .chart-bar-col { flex: 1; display: flex; flex-direction: column; align-items: center; height: 100%; justify-content: flex-end; }
        .chart-bar { width: 80%; border-radius: 4px 4px 0 0; transition: height .5s ease; }
        .chart-bar-label { font-size: 9px; margin-top: 4px; text-align: center; color: var(--gray-600); }
        .chart-bar-value { font-size: 9px; color: var(--gray-500); }

        .chart-pie-wrap { display: flex; align-items: center; justify-content: center; padding: 10px 0; }
        .pie-svg { width: 160px; height: 160px; }
        .pie-legend { display: flex; flex-direction: column; gap: 6px; margin-left: 15px; }
        .pie-legend-item { display: flex; align-items: center; gap: 8px; font-size: 12px; }
        .pie-legend-color { width: 12px; height: 12px; border-radius: 3px; }

        .chart-line-svg { width: 100%; height: 200px; }
        .chart-line-svg polyline { fill: none; stroke-width: 3; }
        .chart-line-svg circle { transition: r .15s; }
        .chart-line-svg circle:hover { r: 6; }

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
            background: var(--primary); color: white;
            display: flex; justify-content: space-between; align-items: center;
            position: sticky; top: 0; z-index: 10;
        }
        .widget-selector-header h2 { margin: 0; font-size: 18px; color: white; }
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

        .toast-notification {
            position: fixed; bottom: 20px; right: 20px;
            padding: 14px 24px; border-radius: 8px;
            box-shadow: 0 8px 30px rgba(0,0,0,.12);
            z-index: 20000; font-size: 14px; font-weight: 500;
            max-width: 400px; display: flex; align-items: center; gap: 12px;
        }
        .toast-notification.success { background: var(--success); color: white; }
        .toast-notification.error { background: var(--danger); color: white; }
        .toast-notification.warning { background: var(--warning); color: #856404; }
        .toast-notification.info { background: var(--info); color: white; }
        .toast-close { cursor: pointer; background: transparent; border: none; color: inherit; font-size: 18px; }

        .hint-bar {
            background: #fffbe6; border: 1px solid #ffe58f; color: #856404;
            padding: 8px 14px; border-radius: 8px; font-size: 12px;
            margin-bottom: 12px; display: flex; align-items: center; gap: 8px;
        }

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

        @media (max-width: 768px) {
            .filtros-fechas { grid-template-columns: 1fr; }
            .header-title h1 { font-size: 22px; }
        }
    </style>

    <div class="dashboard-container">
        <!-- Header -->
        <div class="dashboard-header">
            <div class="header-title">
                <h1><i class="fas fa-chart-pie" style="color:var(--primary);"></i> Dashboard Ejecutivo</h1>
                <p>
                    <span style="display:inline-block;width:10px;height:10px;background:var(--success);border-radius:50%;animation:pulse 2s infinite;margin-right:6px;"></span>
                    <span id="fechaActual"></span>
                    <span id="horaActual" style="color:var(--gray-400);margin-left:6px;"></span>
                    <span style="color:var(--gray-400);margin:0 6px;">|</span>
                    <span style="color:var(--gray-500);font-size:12px;">Actualizado: <span id="ultimaActualizacionTime">--:--:--</span></span>
                </p>
            </div>
            <div class="header-controls">
                <div class="period-selector" id="periodSelector">
                    <button class="period-option" data-period="dia">Día</button>
                    <button class="period-option" data-period="semana">Semana</button>
                    <button class="period-option active" data-period="mes">Mes</button>
                    <button class="period-option" data-period="trimestre">Trimestre</button>
                    <button class="period-option" data-period="año">Año</button>
                </div>
                <div class="control-btn" onclick="abrirSelectorWidgets()">
                    <i class="fas fa-plus"></i><span>Agregar Widget</span>
                </div>
                <div class="control-btn" onclick="guardarLayout()">
                    <i class="fas fa-save"></i><span>Guardar Vista</span>
                </div>
                <div class="control-btn" onclick="resetearLayout()">
                    <i class="fas fa-undo"></i><span>Resetear</span>
                </div>
                <button class="control-btn primary" onclick="actualizarDashboard()">
                    <i class="fas fa-sync"></i> Actualizar
                </button>
            </div>
        </div>

        <!-- Filtros -->
        <div class="filtros-container">
            <div class="filtros-header">
                <div class="filtros-titulo">
                    <i class="fas fa-sliders-h"></i>
                    <span>Filtros</span>
                </div>
                <div class="filtros-actions">
                    <button class="btn-filtro btn-filtro-clear" onclick="limpiarFiltros()">
                        <i class="fas fa-undo"></i> Limpiar
                    </button>
                    <button class="btn-filtro btn-filtro-apply" onclick="aplicarFiltros()">
                        <i class="fas fa-check"></i> Aplicar
                    </button>
                </div>
            </div>

            <div class="filtros-fechas">
                <div class="filtro-fecha">
                    <label>Fecha Inicio</label>
                    <input type="date" id="filtroFechaInicio" onchange="onCambioFecha()">
                </div>
                <div class="filtro-fecha">
                    <label>Fecha Fin</label>
                    <input type="date" id="filtroFechaFin" onchange="onCambioFecha()">
                </div>
                <div class="filtro-fecha">
                    <label>Proyecto</label>
                    <select id="filtroProyecto" onchange="onCambioProyecto()">
                        <option value="">Todos los proyectos</option>
                    </select>
                </div>
            </div>
        </div>

        <div class="hint-bar">
            <i class="fas fa-hand-pointer"></i>
            <span>
                Arrastra el encabezado azul para mover cada ventana · Arrastra los bordes o esquinas para redimensionarla ·
                Usa los botones <b>📊 📋 📈 📉 🥧 📃</b> del encabezado para cambiar la vista de cada widget ·
                Los cambios se guardan automáticamente.
            </span>
        </div>

        <!-- Workspace -->
        <div id="workspace"></div>
    </div>

    <!-- Modal selector -->
    <div class="widget-selector-modal" id="widgetSelectorModal" onclick="cerrarSelectorWidgets(event)">
        <div class="widget-selector-content" onclick="event.stopPropagation()">
            <div class="widget-selector-header">
                <h2><i class="fas fa-edit"></i> Personalizar Dashboard</h2>
                <button onclick="cerrarSelectorWidgets(event)" style="background:rgba(255,255,255,.2);border:none;font-size:18px;cursor:pointer;color:white;width:36px;height:36px;border-radius:50%;">&times;</button>
            </div>

            <div class="widget-category">📊 KPIs y Métricas</div>
            <div class="widget-list">
                <div class="widget-option" data-widget="resumen-ejecutivo">
                    <input type="checkbox" class="widget-checkbox" checked>
                    <div class="widget-option-info"><h4>Resumen Ejecutivo</h4><p>Proyectos, contratistas, facturación</p></div>
                </div>
                <div class="widget-option" data-widget="alertas-sistema">
                    <input type="checkbox" class="widget-checkbox" checked>
                    <div class="widget-option-info"><h4>Alertas del Sistema</h4><p>Notificaciones y vencimientos</p></div>
                </div>
                <div class="widget-option" data-widget="proyectos-resumen">
                    <input type="checkbox" class="widget-checkbox" checked>
                    <div class="widget-option-info"><h4>Resumen de Proyectos</h4><p>Totales y estado</p></div>
                </div>
                <div class="widget-option" data-widget="contratistas-resumen">
                    <input type="checkbox" class="widget-checkbox" checked>
                    <div class="widget-option-info"><h4>Resumen de Contratistas</h4><p>Activos y riesgo</p></div>
                </div>
            </div>

            <div class="widget-category">📈 Ventas y Proyectos</div>
            <div class="widget-list">
                <div class="widget-option" data-widget="proyectos-tendencia">
                    <input type="checkbox" class="widget-checkbox" checked>
                    <div class="widget-option-info"><h4>Tendencia de Proyectos</h4><p>Top por presupuesto</p></div>
                </div>
                <div class="widget-option" data-widget="proyectos-top">
                    <input type="checkbox" class="widget-checkbox" checked>
                    <div class="widget-option-info"><h4>Top Proyectos</h4><p>Listado</p></div>
                </div>
                <div class="widget-option" data-widget="ventas-tendencia">
                    <input type="checkbox" class="widget-checkbox" checked>
                    <div class="widget-option-info"><h4>Tendencia de Ventas</h4><p>Evolución mensual</p></div>
                </div>
                <div class="widget-option" data-widget="ventas-proyecto">
                    <input type="checkbox" class="widget-checkbox" checked>
                    <div class="widget-option-info"><h4>Ventas por Proyecto</h4><p>Distribución</p></div>
                </div>
                <div class="widget-option" data-widget="facturacion-diaria">
                    <input type="checkbox" class="widget-checkbox" checked>
                    <div class="widget-option-info"><h4>Facturación Diaria</h4><p>KPIs del período</p></div>
                </div>
            </div>

            <div class="widget-category">💰 Finanzas</div>
            <div class="widget-list">
                <div class="widget-option" data-widget="cuentas-pagar">
                    <input type="checkbox" class="widget-checkbox" checked>
                    <div class="widget-option-info"><h4>Cuentas por Pagar</h4><p>Antigüedad</p></div>
                </div>
                <div class="widget-option" data-widget="cuentas-cobrar">
                    <input type="checkbox" class="widget-checkbox" checked>
                    <div class="widget-option-info"><h4>Cuentas por Cobrar</h4><p>Antigüedad</p></div>
                </div>
                <div class="widget-option" data-widget="rentabilidad">
                    <input type="checkbox" class="widget-checkbox" checked>
                    <div class="widget-option-info"><h4>Rentabilidad</h4><p>Margen por proyecto</p></div>
                </div>
                <div class="widget-option" data-widget="estado-resultados">
                    <input type="checkbox" class="widget-checkbox" checked>
                    <div class="widget-option-info"><h4>Estado de Resultados</h4><p>Real vs Presupuesto</p></div>
                </div>
                <div class="widget-option" data-widget="flujo-efectivo">
                    <input type="checkbox" class="widget-checkbox" checked>
                    <div class="widget-option-info"><h4>Flujo de Efectivo</h4><p>Por banco</p></div>
                </div>
                <div class="widget-option" data-widget="proyecciones-financieras">
                    <input type="checkbox" class="widget-checkbox" checked>
                    <div class="widget-option-info"><h4>Proyecciones Financieras</h4><p>Margen y utilidad</p></div>
                </div>
            </div>

            <div class="widget-category">👷 RH y Operaciones</div>
            <div class="widget-list">
                <div class="widget-option" data-widget="nomina-resumen">
                    <input type="checkbox" class="widget-checkbox" checked>
                    <div class="widget-option-info"><h4>Resumen de Nómina</h4><p>Empleados y costo</p></div>
                </div>
                <div class="widget-option" data-widget="nomina-proyectos">
                    <input type="checkbox" class="widget-checkbox" checked>
                    <div class="widget-option-info"><h4>Nómina por Proyecto</h4><p>Personal y costo</p></div>
                </div>
                <div class="widget-option" data-widget="asistencia-resumen">
                    <input type="checkbox" class="widget-checkbox" checked>
                    <div class="widget-option-info"><h4>Asistencia</h4><p>Ausentismo</p></div>
                </div>
                <div class="widget-option" data-widget="maquinaria-estado">
                    <input type="checkbox" class="widget-checkbox" checked>
                    <div class="widget-option-info"><h4>Estado de Maquinaria</h4><p>Operativos y mantención</p></div>
                </div>
                <div class="widget-option" data-widget="maquinaria-costos">
                    <input type="checkbox" class="widget-checkbox" checked>
                    <div class="widget-option-info"><h4>Costos de Maquinaria</h4><p>Operación y combustible</p></div>
                </div>
            </div>

            <div class="widget-category">🏗️ Obra</div>
            <div class="widget-list">
                <div class="widget-option" data-widget="inventario-resumen">
                    <input type="checkbox" class="widget-checkbox" checked>
                    <div class="widget-option-info"><h4>Inventario</h4><p>Valor y bajo stock</p></div>
                </div>
                <div class="widget-option" data-widget="bitacora-resumen">
                    <input type="checkbox" class="widget-checkbox" checked>
                    <div class="widget-option-info"><h4>Bitácora</h4><p>Entradas e incidencias</p></div>
                </div>
                <div class="widget-option" data-widget="licitaciones-resumen">
                    <input type="checkbox" class="widget-checkbox" checked>
                    <div class="widget-option-info"><h4>Licitaciones</h4><p>Activas y adjudicadas</p></div>
                </div>
                <div class="widget-option" data-widget="seguimiento-obra">
                    <input type="checkbox" class="widget-checkbox" checked>
                    <div class="widget-option-info"><h4>Seguimiento de Obra</h4><p>Avance global</p></div>
                </div>
                <div class="widget-option" data-widget="compras-resumen">
                    <input type="checkbox" class="widget-checkbox" checked>
                    <div class="widget-option-info"><h4>Compras</h4><p>Requisiciones</p></div>
                </div>
                <div class="widget-option" data-widget="estimaciones-resumen">
                    <input type="checkbox" class="widget-checkbox" checked>
                    <div class="widget-option-info"><h4>Estimaciones</h4><p>Aprobadas</p></div>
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
const STORAGE_KEY   = 'dashboardWindowsLayout_v3';
const API_PROYECTOS = '/api/dashboard/proyectos-list';
const API_DATOS     = '/api/dashboard/completo';

const workspace = document.getElementById('workspace');
let dashboardData = null;
let filtrosActuales = { fecha_inicio: '', fecha_fin: '' };
let proyectoSeleccionadoId = '';
let periodoActual = 'mes';
let autoRefreshInterval = null;
let expandedGroups = new Set(['INGRESOS', 'GASTOS']);
let zTop = 10;
const bumpZ = win => { win.style.zIndex = ++zTop; };

// ============================================
// CONFIG WIDGETS (con tipos de vista)
// ============================================
const widgetsConfig = {
    'resumen-ejecutivo':   { titulo: 'Resumen Ejecutivo',   icono: 'fa-chart-simple',     tipos: ['kpi','tabla','barra'],  render: (t) => renderResumenEjecutivo(t),   defaultSize: { w: 780, h: 240 } },
    'alertas-sistema':     { titulo: 'Alertas del Sistema', icono: 'fa-bell',             tipos: ['lista','tabla'],        render: (t) => renderAlertasSistema(t),     defaultSize: { w: 500, h: 320 } },
    'proyectos-resumen':   { titulo: 'Resumen de Proyectos',icono: 'fa-building',         tipos: ['kpi','barra'],          render: (t) => renderProyectosResumen(t),   defaultSize: { w: 420, h: 260 } },
    'proyectos-tendencia': { titulo: 'Tendencia de Proyectos',icono: 'fa-chart-line',     tipos: ['barra','tabla'],        render: (t) => renderProyectosTendencia(t), defaultSize: { w: 500, h: 320 } },
    'proyectos-top':       { titulo: 'Top Proyectos',       icono: 'fa-trophy',           tipos: ['tabla','barra'],        render: (t) => renderProyectosTop(t),       defaultSize: { w: 480, h: 320 } },
    'contratistas-resumen':{ titulo: 'Resumen de Contratistas',icono: 'fa-user-tie',      tipos: ['kpi','pastel'],         render: (t) => renderContratistasResumen(t),defaultSize: { w: 420, h: 260 } },
    'ventas-tendencia':    { titulo: 'Tendencia de Ventas', icono: 'fa-chart-line',       tipos: ['barra','linea','tabla'],render: (t) => renderVentasTendencia(t),    defaultSize: { w: 520, h: 300 } },
    'ventas-proyecto':     { titulo: 'Ventas por Proyecto', icono: 'fa-chart-pie',        tipos: ['barra','pastel','tabla'],render: (t) => renderVentasProyecto(t),    defaultSize: { w: 480, h: 320 } },
    'facturacion-diaria':  { titulo: 'Facturación Diaria',  icono: 'fa-calendar-day',     tipos: ['kpi','barra'],          render: (t) => renderFacturacionDiaria(t),  defaultSize: { w: 480, h: 240 } },
    'cuentas-pagar':       { titulo: 'Cuentas por Pagar',   icono: 'fa-arrow-up',         tipos: ['kpi','pastel'],         render: (t) => renderCuentasPagar(t),       defaultSize: { w: 380, h: 320 } },
    'cuentas-cobrar':      { titulo: 'Cuentas por Cobrar',  icono: 'fa-arrow-down',       tipos: ['kpi','pastel'],         render: (t) => renderCuentasCobrar(t),      defaultSize: { w: 380, h: 340 } },
    'rentabilidad':        { titulo: 'Rentabilidad',        icono: 'fa-chart-simple',     tipos: ['kpi','barra'],          render: (t) => renderRentabilidad(t),       defaultSize: { w: 500, h: 320 } },
    'estado-resultados':   { titulo: 'Estado de Resultados Real vs Presupuesto', icono: 'fa-file-invoice', tipos: ['tabla','barra','kpi'], render: (t) => renderEstadoResultados(t), defaultSize: { w: 900, h: 520 } },
    'flujo-efectivo':      { titulo: 'Flujo de Efectivo',   icono: 'fa-money-bill-transfer', tipos: ['kpi','tabla'],      render: (t) => renderFlujoEfectivo(t),      defaultSize: { w: 600, h: 400 } },
    'nomina-resumen':      { titulo: 'Resumen de Nómina',   icono: 'fa-users',            tipos: ['kpi','pastel'],         render: (t) => renderNominaResumen(t),      defaultSize: { w: 400, h: 240 } },
    'nomina-proyectos':    { titulo: 'Nómina por Proyecto', icono: 'fa-hard-hat',         tipos: ['kpi','barra'],          render: (t) => renderNominaProyectos(t),    defaultSize: { w: 480, h: 240 } },
    'asistencia-resumen':  { titulo: 'Asistencia',          icono: 'fa-clipboard-check',  tipos: ['kpi'],                  render: (t) => renderAsistenciaResumen(t),  defaultSize: { w: 400, h: 220 } },
    'maquinaria-estado':   { titulo: 'Estado de Maquinaria',icono: 'fa-tractor',          tipos: ['kpi','pastel'],         render: (t) => renderMaquinariaEstado(t),   defaultSize: { w: 420, h: 260 } },
    'maquinaria-costos':   { titulo: 'Costos de Maquinaria',icono: 'fa-tools',            tipos: ['kpi','pastel'],         render: (t) => renderMaquinariaCostos(t),   defaultSize: { w: 420, h: 240 } },
    'inventario-resumen':  { titulo: 'Inventario',          icono: 'fa-warehouse',        tipos: ['kpi','barra'],          render: (t) => renderInventarioResumen(t),  defaultSize: { w: 420, h: 240 } },
    'bitacora-resumen':    { titulo: 'Bitácora',            icono: 'fa-book',             tipos: ['kpi','barra'],          render: (t) => renderBitacoraResumen(t),    defaultSize: { w: 420, h: 240 } },
    'licitaciones-resumen':{ titulo: 'Licitaciones',        icono: 'fa-file-signature',   tipos: ['kpi'],                  render: (t) => renderLicitacionesResumen(t),defaultSize: { w: 420, h: 240 } },
    'seguimiento-obra':    { titulo: 'Seguimiento de Obra', icono: 'fa-ruler-combined',   tipos: ['kpi'],                  render: (t) => renderSeguimientoObra(t),    defaultSize: { w: 460, h: 240 } },
    'compras-resumen':     { titulo: 'Compras',             icono: 'fa-shopping-cart',    tipos: ['kpi'],                  render: (t) => renderComprasResumen(t),     defaultSize: { w: 400, h: 220 } },
    'estimaciones-resumen':{ titulo: 'Estimaciones de Obra',icono: 'fa-calculator',       tipos: ['kpi'],                  render: (t) => renderEstimacionesResumen(t),defaultSize: { w: 400, h: 220 } },
    'proyecciones-financieras': { titulo: 'Proyecciones Financieras', icono: 'fa-chart-simple', tipos: ['kpi'], render: (t) => renderProyeccionesFinancieras(t), defaultSize: { w: 480, h: 240 } },
};

const iconTipo = {
    kpi:    '📊',
    tabla:  '📋',
    barra:  '📈',
    linea:  '📉',
    pastel: '🥧',
    lista:  '📃',
};

// ============================================
// UTILIDADES
// ============================================
const fmtMoney = n => '$' + Number(n || 0).toLocaleString('es-MX', { maximumFractionDigits: 0 });
const fmtPct   = n => (Number(n || 0).toFixed(1)) + '%';
function formatCurrency(amount) {
    if (amount === undefined || amount === null || isNaN(amount)) amount = 0;
    return '$' + parseFloat(amount).toLocaleString('en-US', { minimumFractionDigits: 0, maximumFractionDigits: 0 });
}
function notificar(msg, tipo = 'info') {
    const colores = { success: 'var(--success)', error: 'var(--danger)', info: 'var(--info)', warning: 'var(--warning)' };
    const iconos  = { success: 'fa-check-circle', error: 'fa-exclamation-circle', info: 'fa-info-circle', warning: 'fa-triangle-exclamation' };
    const n = document.createElement('div');
    n.className = `toast-notification ${tipo}`;
    n.style.background = colores[tipo] || colores.info;
    n.style.color = tipo === 'warning' ? '#856404' : 'white';
    n.innerHTML = `<i class="fas ${iconos[tipo] || iconos.info}"></i><span>${msg}</span><button class="toast-close" onclick="this.parentElement.remove()"><i class="fas fa-times"></i></button>`;
    document.body.appendChild(n);
    setTimeout(() => { n.style.opacity = '0'; setTimeout(() => n.remove(), 300); }, 3000);
}
function mostrarLoading(show) { document.getElementById('loadingOverlay').classList.toggle('active', show); }

// ============================================
// ✅ ALTO DINÁMICO DEL WORKSPACE
// ============================================
/**
 * Recalcula el min-height del workspace según la ventana más baja.
 * Se debe llamar después de crear/mover/redimensionar/cerrar una ventana.
 */
function ajustarAlturaWorkspace() {
    let maxY = 0;
    document.querySelectorAll('.win').forEach(w => {
        const top = parseInt(w.style.top) || 0;
        const h   = parseInt(w.style.height) || 250;
        const bottom = top + h;
        if (bottom > maxY) maxY = bottom;
    });
    // Mínimo 900px + 120px de margen inferior
    const nuevoAlto = Math.max(900, maxY + 120);
    workspace.style.minHeight = nuevoAlto + 'px';
}

// ============================================
// HELPERS DE VISUALIZACIÓN
// ============================================
function renderBarChart(items, formato = 'money') {
    if (!items || !items.length) return '<div style="text-align:center;padding:20px;color:var(--gray-500);">Sin datos</div>';
    const max = Math.max(...items.map(i => Number(i.value || 0)), 1);
    return '<div class="chart-bars">' + items.map(i => {
        const altura = max > 0 ? ((Number(i.value) / max) * 160) : 10;
        const color = i.color || 'var(--primary)';
        const val = formato === 'money' ? fmtMoney(i.value) : (formato === 'pct' ? fmtPct(i.value) : i.value);
        return `<div class="chart-bar-col">
            <div class="chart-bar" style="height:${Math.max(altura, 10)}px;background:${color};"></div>
            <div class="chart-bar-value">${val}</div>
            <div class="chart-bar-label">${i.label || ''}</div>
        </div>`;
    }).join('') + '</div>';
}

function renderPieChart(items) {
    if (!items || !items.length) return '<div style="text-align:center;padding:20px;color:var(--gray-500);">Sin datos</div>';
    const total = items.reduce((s, i) => s + Number(i.value || 0), 0) || 1;
    const colores = ['#083CAE','#28a745','#ffc107','#dc3545','#17a2b8','#6f42c1','#fd7e14'];
    let acumulado = 0;
    let paths = '';
    const cx = 80, cy = 80, r = 70;
    items.forEach((item, idx) => {
        const valor = Number(item.value || 0);
        const pct = valor / total;
        const anguloInicio = acumulado * 2 * Math.PI - Math.PI / 2;
        const anguloFin    = (acumulado + pct) * 2 * Math.PI - Math.PI / 2;
        const x1 = cx + r * Math.cos(anguloInicio);
        const y1 = cy + r * Math.sin(anguloInicio);
        const x2 = cx + r * Math.cos(anguloFin);
        const y2 = cy + r * Math.sin(anguloFin);
        const largeArc = pct > 0.5 ? 1 : 0;
        const color = item.color || colores[idx % colores.length];
        if (pct > 0.999) {
            paths += `<circle cx="${cx}" cy="${cy}" r="${r}" fill="${color}" />`;
        } else if (pct > 0.001) {
            paths += `<path d="M ${cx} ${cy} L ${x1} ${y1} A ${r} ${r} 0 ${largeArc} 1 ${x2} ${y2} Z" fill="${color}" />`;
        }
        acumulado += pct;
    });
    const legend = items.map((item, idx) => {
        const color = item.color || colores[idx % colores.length];
        const pct = total > 0 ? (Number(item.value || 0) / total * 100).toFixed(1) : 0;
        return `<div class="pie-legend-item">
            <span class="pie-legend-color" style="background:${color};"></span>
            <span>${item.label}: <b>${pct}%</b></span>
        </div>`;
    }).join('');
    return `<div class="chart-pie-wrap">
        <svg class="pie-svg" viewBox="0 0 160 160">
            ${paths}
            <circle cx="${cx}" cy="${cy}" r="30" fill="white"/>
        </svg>
        <div class="pie-legend">${legend}</div>
    </div>`;
}

function renderLineChart(items) {
    if (!items || !items.length) return '<div style="text-align:center;padding:20px;color:var(--gray-500);">Sin datos</div>';
    const max = Math.max(...items.map(i => Number(i.value || 0)), 1);
    const width = 400, height = 180, padding = 30;
    const usableW = width - 2 * padding;
    const usableH = height - 2 * padding;
    const step = items.length > 1 ? usableW / (items.length - 1) : usableW;
    const puntos = items.map((item, i) => {
        const x = padding + i * step;
        const y = height - padding - (Number(item.value || 0) / max) * usableH;
        return { x, y, label: item.label, value: item.value };
    });
    const polyline = puntos.map(p => `${p.x},${p.y}`).join(' ');
    const circles = puntos.map(p => `<circle cx="${p.x}" cy="${p.y}" r="4" fill="var(--primary)" />`).join('');
    const labels = puntos.map(p => `<text x="${p.x}" y="${height - 8}" font-size="9" text-anchor="middle" fill="#6c757d">${p.label || ''}</text>`).join('');
    return `<svg class="chart-line-svg" viewBox="0 0 ${width} ${height}" preserveAspectRatio="none">
        <line x1="${padding}" y1="${height - padding}" x2="${width - padding}" y2="${height - padding}" stroke="#dee2e6" stroke-width="1"/>
        <polyline points="${polyline}" stroke="var(--primary)" stroke-width="3" fill="none" />
        ${circles}
        ${labels}
    </svg>`;
}

// ============================================
// CARGA DE PROYECTOS + DATOS
// ============================================
async function cargarProyectos() {
    try {
        const res = await fetch(API_PROYECTOS, { headers: { 'Accept': 'application/json' } });
        const data = await res.json();
        const proyectos = data.data ?? data ?? [];
        const select = document.getElementById('filtroProyecto');
        while (select.options.length > 1) select.remove(1);
        proyectos.forEach(p => {
            const opt = document.createElement('option');
            opt.value = p.id;
            opt.textContent = (p.codigo ? p.codigo + ' · ' : '') + (p.nombre || 'Sin nombre');
            select.appendChild(opt);
        });
    } catch (e) { console.error('Error cargando proyectos:', e); }
}

async function cargarDatos() {
    mostrarLoading(true);
    document.querySelectorAll('.win').forEach(w => w.classList.add('loading'));
    try {
        const params = new URLSearchParams();
        if (filtrosActuales.fecha_inicio) params.append('fecha_inicio', filtrosActuales.fecha_inicio);
        if (filtrosActuales.fecha_fin)    params.append('fecha_fin',    filtrosActuales.fecha_fin);
        if (proyectoSeleccionadoId !== '') params.append('proyecto_id', proyectoSeleccionadoId);
        params.append('periodo', periodoActual);
        params.append('incluir_presupuesto', 'true');

        const res = await fetch(`${API_DATOS}?${params}`, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
        if (!res.ok) throw new Error('HTTP ' + res.status);
        const data = await res.json();
        if (!data.success) throw new Error(data.message || 'Error backend');

        dashboardData = data.data;
        document.querySelectorAll('.win').forEach(win => {
            const id = win.dataset.widgetId;
            const tipo = win.dataset.tipo || widgetsConfig[id]?.tipos[0];
            const cfg = widgetsConfig[id];
            if (cfg) win.querySelector('.win-content').innerHTML = cfg.render(tipo);
        });

        document.getElementById('ultimaActualizacionTime').textContent = new Date().toLocaleTimeString('es-MX', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
    } catch (e) {
        console.error(e);
        notificar('Error al cargar datos: ' + e.message, 'error');
    } finally {
        mostrarLoading(false);
        document.querySelectorAll('.win').forEach(w => w.classList.remove('loading'));
    }
}

// ============================================
// FILTROS
// ============================================
function onCambioProyecto() {
    proyectoSeleccionadoId = document.getElementById('filtroProyecto').value;
    cargarDatos();
}
function onCambioFecha() {
    filtrosActuales.fecha_inicio = document.getElementById('filtroFechaInicio').value;
    filtrosActuales.fecha_fin    = document.getElementById('filtroFechaFin').value;
    cargarDatos();
}
function aplicarFiltros() {
    filtrosActuales.fecha_inicio = document.getElementById('filtroFechaInicio').value;
    filtrosActuales.fecha_fin    = document.getElementById('filtroFechaFin').value;
    proyectoSeleccionadoId       = document.getElementById('filtroProyecto').value;
    cargarDatos();
    notificar('Filtros aplicados', 'success');
}
function limpiarFiltros() {
    document.getElementById('filtroFechaInicio').value = '';
    document.getElementById('filtroFechaFin').value = '';
    document.getElementById('filtroProyecto').value = '';
    filtrosActuales.fecha_inicio = '';
    filtrosActuales.fecha_fin = '';
    proyectoSeleccionadoId = '';
    cargarDatos();
    notificar('Filtros limpiados', 'info');
}
function inicializarPeriodSelector() {
    const options = document.querySelectorAll('.period-option');
    options.forEach(el => {
        el.addEventListener('click', () => {
            options.forEach(p => p.classList.remove('active'));
            el.classList.add('active');
            periodoActual = el.dataset.period;
            document.getElementById('filtroFechaInicio').value = '';
            document.getElementById('filtroFechaFin').value = '';
            filtrosActuales.fecha_inicio = '';
            filtrosActuales.fecha_fin = '';
            cargarDatos();
        });
    });
}

// ============================================
// RENDERS (idénticos a versión anterior — cada uno acepta tipo)
// ============================================
function renderResumenEjecutivo(tipo = 'kpi') {
    const d = dashboardData ? dashboardData.resumen : null;
    if (!d) return '<div style="text-align:center;padding:20px;color:var(--gray-500);">No hay datos disponibles</div>';
    const items = [
        { label: 'Proyectos Activos', value: d.proyectos ? d.proyectos.activos : 0, color: 'var(--primary)' },
        { label: 'Contratistas Activos', value: d.contratistas ? d.contratistas.activos : 0, color: 'var(--info)' },
        { label: 'Facturación', value: d.facturacion_mes, color: 'var(--success)' },
        { label: 'Rentabilidad', value: d.rentabilidad, color: 'var(--purple)' },
    ];
    if (tipo === 'tabla') {
        return `<table class="finance-table"><thead><tr><th>Métrica</th><th class="text-right">Valor</th></tr></thead><tbody>
            ${items.map(i => `<tr><td>${i.label}</td><td class="text-right primary">${i.label.includes('Rent') ? fmtPct(i.value) : (i.label.includes('Fact') ? fmtMoney(i.value) : i.value)}</td></tr>`).join('')}
        </tbody></table>`;
    }
    if (tipo === 'barra') return renderBarChart(items);
    return `<div class="kpi-grid">
        <div class="kpi-card"><div class="label">Proyectos Activos</div><div class="value primary">${items[0].value}</div></div>
        <div class="kpi-card"><div class="label">Contratistas</div><div class="value info">${items[1].value}</div></div>
        <div class="kpi-card"><div class="label">Facturación</div><div class="value success">${fmtMoney(items[2].value)}</div></div>
        <div class="kpi-card"><div class="label">Rentabilidad</div><div class="value purple">${fmtPct(items[3].value)}</div></div>
    </div>`;
}

function renderAlertasSistema(tipo = 'lista') {
    const alertas = dashboardData ? dashboardData.alertas : null;
    if (!alertas || !alertas.alertas || !alertas.alertas.length) {
        return '<div style="text-align:center;padding:20px;color:var(--gray-500);"><i class="fas fa-check-circle" style="font-size:24px;color:var(--success);"></i><p style="margin-top:8px;">No hay alertas pendientes</p></div>';
    }
    if (tipo === 'tabla') {
        return `<table class="finance-table"><thead><tr><th>Nivel</th><th>Mensaje</th></tr></thead><tbody>
            ${alertas.alertas.map(a => `<tr><td><span class="badge-status ${a.nivel}">${a.nivel}</span></td><td>${a.mensaje}</td></tr>`).join('')}
        </tbody></table>`;
    }
    return '<div>' + alertas.alertas.map(a => {
        const nivel = a.nivel || 'info';
        const icono = nivel === 'danger' ? 'fa-exclamation-circle' : (nivel === 'warning' ? 'fa-triangle-exclamation' : 'fa-info-circle');
        return `<div class="alert-item ${nivel}">
            <i class="fas ${icono}" style="font-size:18px;"></i>
            <div style="flex:1;"><strong style="font-size:13px;">${a.mensaje}</strong></div>
        </div>`;
    }).join('') + '</div>';
}

function renderProyectosResumen(tipo = 'kpi') {
    const d = dashboardData ? dashboardData.proyectos : null;
    if (!d) return '<div style="text-align:center;padding:20px;color:var(--gray-500);">No hay datos disponibles</div>';
    const items = [
        { label: 'Total', value: d.total || 0, color: 'var(--primary)' },
        { label: 'Activos', value: d.activos || 0, color: 'var(--success)' },
        { label: 'Finalizados', value: d.finalizados || 0, color: 'var(--info)' },
    ];
    if (tipo === 'barra') return renderBarChart(items, 'num');
    let html = `<div class="kpi-grid">
        <div class="kpi-card"><div class="label">Total</div><div class="value primary">${items[0].value}</div></div>
        <div class="kpi-card"><div class="label">Activos</div><div class="value success">${items[1].value}</div></div>
        <div class="kpi-card"><div class="label">Finalizados</div><div class="value info">${items[2].value}</div></div>
    </div>`;
    if (d.tasa_actividad !== undefined) {
        html += `<div class="progress-bar-container">
            <div class="progress-header"><span>Tasa de Actividad</span><span>${d.tasa_actividad}%</span></div>
            <div class="progress-bar-bg"><div class="progress-bar-fill success" style="width:${d.tasa_actividad}%;"></div></div>
        </div>`;
    }
    return html;
}

function renderProyectosTendencia(tipo = 'barra') {
    const d = dashboardData ? dashboardData.proyectos : null;
    if (!d || !d.top_proyectos || !d.top_proyectos.length) return '<div style="text-align:center;padding:20px;color:var(--gray-500);">Sin datos de proyectos</div>';
    const items = d.top_proyectos.map(p => ({ label: p.nombre, value: parseFloat(p.presupuesto_total || 0) }));
    if (tipo === 'tabla') {
        return `<table class="finance-table"><thead><tr><th>Proyecto</th><th class="text-right">Presupuesto</th></tr></thead><tbody>
            ${items.map(i => `<tr><td>${i.label}</td><td class="text-right primary">${fmtMoney(i.value)}</td></tr>`).join('')}
        </tbody></table>`;
    }
    return renderBarChart(items);
}

function renderProyectosTop(tipo = 'tabla') {
    const d = dashboardData ? dashboardData.proyectos : null;
    if (!d || !d.top_proyectos || !d.top_proyectos.length) return '<div style="text-align:center;padding:20px;color:var(--gray-500);">Sin proyectos</div>';
    if (tipo === 'barra') {
        return renderBarChart(d.top_proyectos.map(p => ({ label: p.nombre, value: parseFloat(p.presupuesto_total || 0) })));
    }
    return `<table class="finance-table">
        <thead><tr><th>Proyecto</th><th class="text-right">Presupuesto</th><th class="text-center">Status</th></tr></thead>
        <tbody>${d.top_proyectos.map(p => {
            const status = p.status || 'activo';
            const badge = status === 'activo' ? 'success' : 'warning';
            return `<tr><td>${p.nombre}</td><td class="text-right primary">${fmtMoney(p.presupuesto_total)}</td><td class="text-center"><span class="badge-status ${badge}">${status}</span></td></tr>`;
        }).join('')}</tbody>
    </table>`;
}

function renderContratistasResumen(tipo = 'kpi') {
    const d = dashboardData ? dashboardData.contratistas : null;
    if (!d) return '<div style="text-align:center;padding:20px;color:var(--gray-500);">No hay datos disponibles</div>';
    if (tipo === 'pastel') {
        return renderPieChart([
            { label: 'Activos', value: d.activos || 0, color: '#28a745' },
            { label: 'Inactivos', value: d.inactivos || 0, color: '#6c757d' },
            { label: 'Riesgo Alto', value: d.riesgo_alto || 0, color: '#dc3545' },
        ]);
    }
    let html = `<div class="kpi-grid">
        <div class="kpi-card"><div class="label">Total</div><div class="value primary">${d.total || 0}</div></div>
        <div class="kpi-card"><div class="label">Activos</div><div class="value success">${d.activos || 0}</div></div>
        <div class="kpi-card"><div class="label">Riesgo Alto</div><div class="value danger">${d.riesgo_alto || 0}</div></div>
    </div>`;
    if (d.calificacion_promedio !== undefined) {
        html += `<div class="progress-bar-container">
            <div class="progress-header"><span>Calificación</span><span>${(d.calificacion_promedio || 0).toFixed(1)}</span></div>
            <div class="progress-bar-bg"><div class="progress-bar-fill primary" style="width:${(d.calificacion_promedio || 0) * 10}%;"></div></div>
        </div>`;
    }
    return html;
}

function renderVentasTendencia(tipo = 'barra') {
    const d = dashboardData ? dashboardData.ventas : null;
    if (!d || !d.labels || !d.labels.length) return '<div style="text-align:center;padding:20px;color:var(--gray-500);">Sin datos de ventas</div>';
    const items = d.labels.map((l, i) => ({ label: l, value: d.ventas[i] || 0 }));
    if (tipo === 'linea') return renderLineChart(items);
    if (tipo === 'tabla') {
        return `<table class="finance-table"><thead><tr><th>Mes</th><th class="text-right">Ventas</th></tr></thead><tbody>
            ${items.map(i => `<tr><td>${i.label}</td><td class="text-right success">${fmtMoney(i.value)}</td></tr>`).join('')}
        </tbody></table>`;
    }
    return renderBarChart(items);
}

function renderVentasProyecto(tipo = 'barra') {
    const d = dashboardData ? dashboardData.proyectos : null;
    const proyectos = d && d.top_proyectos ? d.top_proyectos : [];
    if (!proyectos.length) return '<div style="text-align:center;padding:20px;color:var(--gray-500);">Sin datos de ventas</div>';
    const items = proyectos.slice(0, 6).map(p => ({ label: p.nombre, value: parseFloat(p.presupuesto_total || 0) }));
    if (tipo === 'pastel') return renderPieChart(items);
    if (tipo === 'tabla') {
        return `<table class="finance-table"><thead><tr><th>Proyecto</th><th class="text-right">Monto</th></tr></thead><tbody>
            ${items.map(i => `<tr><td>${i.label}</td><td class="text-right primary">${fmtMoney(i.value)}</td></tr>`).join('')}
        </tbody></table>`;
    }
    return renderBarChart(items);
}

function renderFacturacionDiaria(tipo = 'kpi') {
    const d = dashboardData ? dashboardData.resumen : null;
    if (!d) return '<div style="text-align:center;padding:20px;color:var(--gray-500);">No hay datos disponibles</div>';
    const items = [
        { label: 'Facturación', value: d.facturacion_mes || 0, color: 'var(--success)' },
        { label: 'Rentabilidad', value: d.rentabilidad || 0, color: 'var(--purple)' },
        { label: 'Utilidad', value: d.utilidad || 0, color: 'var(--primary)' },
    ];
    if (tipo === 'barra') return renderBarChart(items);
    return `<div class="kpi-grid">
        <div class="kpi-card"><div class="label">Facturación</div><div class="value success">${fmtMoney(items[0].value)}</div></div>
        <div class="kpi-card"><div class="label">Rentabilidad</div><div class="value purple">${fmtPct(items[1].value)}</div></div>
        <div class="kpi-card"><div class="label">Utilidad</div><div class="value primary">${fmtMoney(items[2].value)}</div></div>
    </div>`;
}

function renderCuentasPagar(tipo = 'kpi') {
    const d = dashboardData ? dashboardData.finanzas : null;
    const cp = d ? d.cuentas_pagar : null;
    if (!cp) return '<div style="text-align:center;padding:20px;color:var(--gray-500);">No hay datos disponibles</div>';
    const total = cp.total || 0;
    const ant = cp.antiguedad || {};
    if (tipo === 'pastel') {
        return renderPieChart([
            { label: '0-30 días', value: ant['0-30'] || 0, color: '#28a745' },
            { label: '31-60 días', value: ant['31-60'] || 0, color: '#ffc107' },
            { label: '61-90 días', value: ant['61-90'] || 0, color: '#fd7e14' },
            { label: '91+ días',  value: ant['91+']   || 0, color: '#dc3545' },
        ]);
    }
    let html = `<div style="font-size:22px;font-weight:700;color:var(--danger);margin-bottom:10px;">${fmtMoney(total)}</div><div class="progress-bar-container">`;
    [['0-30','0-30 días','success'],['31-60','31-60 días','warning'],['61-90','61-90 días','warning'],['91+','91+ días','danger']].forEach(([k,label,color]) => {
        const val = ant[k] || 0;
        const pct = total > 0 ? (val / total) * 100 : 0;
        html += `<div class="progress-header"><span>${label}</span><span>${fmtMoney(val)}</span></div>
            <div class="progress-bar-bg"><div class="progress-bar-fill ${color}" style="width:${Math.min(pct,100)}%;"></div></div>`;
    });
    return html + '</div>';
}

function renderCuentasCobrar(tipo = 'kpi') {
    const d = dashboardData ? dashboardData.finanzas : null;
    const cc = d ? d.cuentas_cobrar : null;
    if (!cc) return '<div style="text-align:center;padding:20px;color:var(--gray-500);">No hay datos disponibles</div>';
    const total = cc.total || 0;
    const ant = cc.antiguedad || {};
    if (tipo === 'pastel') {
        return renderPieChart([
            { label: 'Corriente', value: ant['corriente'] || 0, color: '#28a745' },
            { label: '30-60', value: ant['30-60'] || 0, color: '#ffc107' },
            { label: '61-90', value: ant['61-90'] || 0, color: '#fd7e14' },
            { label: '91-120', value: ant['91-120'] || 0, color: '#dc3545' },
            { label: '120+',  value: ant['120+']  || 0, color: '#6c757d' },
        ]);
    }
    let html = `<div style="font-size:22px;font-weight:700;color:var(--success);margin-bottom:10px;">${fmtMoney(total)}</div><div class="progress-bar-container">`;
    [['corriente','Corriente','success'],['30-60','30-60','warning'],['61-90','61-90','warning'],['91-120','91-120','danger'],['120+','120+','danger']].forEach(([k,label,color]) => {
        const val = ant[k] || 0;
        const pct = total > 0 ? (val / total) * 100 : 0;
        html += `<div class="progress-header"><span>${label}</span><span>${fmtMoney(val)}</span></div>
            <div class="progress-bar-bg"><div class="progress-bar-fill ${color}" style="width:${Math.min(pct,100)}%;"></div></div>`;
    });
    return html + '</div>';
}

function renderRentabilidad(tipo = 'kpi') {
    const d = dashboardData ? dashboardData.finanzas : null;
    const r = d ? d.rentabilidad : null;
    if (!r) return '<div style="text-align:center;padding:20px;color:var(--gray-500);">No hay datos disponibles</div>';
    const proyectos = r.proyectos || [];
    if (tipo === 'barra') {
        const items = proyectos.slice(0, 8).map(p => ({ label: p.nombre, value: p.margen || 0, color: (p.margen || 0) >= 0 ? 'var(--success)' : 'var(--danger)' }));
        return renderBarChart(items, 'pct');
    }
    let html = `<div class="kpi-grid" style="margin-bottom:10px;">
        <div class="kpi-card"><div class="label">Margen</div><div class="value purple">${fmtPct(r.margen)}</div></div>
        <div class="kpi-card"><div class="label">Utilidad</div><div class="value success">${fmtMoney(r.utilidad)}</div></div>
    </div>`;
    if (proyectos.length) {
        const max = Math.max(...proyectos.map(p => p.margen || 0), 1);
        const colores = ['#28a745','#17a2b8','#ffc107','#dc3545','#6f42c1'];
        html += '<div style="display:flex;align-items:flex-end;gap:15px;height:120px;padding:5px 0;">';
        proyectos.slice(0, 5).forEach((p, i) => {
            const altura = max > 0 ? ((p.margen || 0) / max) * 100 : 20;
            html += `<div style="flex:1;display:flex;flex-direction:column;align-items:center;">
                <div style="width:40px;background:${colores[i % 5]};border-radius:4px 4px 0 0;height:${Math.max(altura,10)}px;"></div>
                <span style="font-size:9px;margin-top:4px;text-align:center;">${(p.nombre||'').substring(0,10)}</span>
                <span style="font-size:9px;color:var(--gray-500);">${p.margen}%</span>
            </div>`;
        });
        html += '</div>';
    }
    return html;
}

function renderEstadoResultados(tipo = 'tabla') {
    let data = dashboardData ? dashboardData.estado_resultados : null;
    if (!data || !data.real) return '<div style="text-align:center;padding:20px;color:var(--gray-500);">Sin datos</div>';

    const real = data.real;
    const presupuesto = data.presupuesto || {};
    const tienePresupuesto = Object.values(presupuesto).some(v => v);

    const totalIngresosReal = real.ingresos || 0;
    const totalGastosReal = (real.costos_directos||0) + (real.gastos_operacion||0) + (real.gastos_financieros||0) + (real.depreciacion||0);
    const utilidadReal = real.utilidad_neta || 0;
    const margenReal = totalIngresosReal > 0 ? ((utilidadReal / totalIngresosReal) * 100) : 0;

    if (tipo === 'kpi') {
        return `<div class="kpi-grid">
            <div class="kpi-card"><div class="label">Ingresos</div><div class="value success">${formatCurrency(totalIngresosReal)}</div></div>
            <div class="kpi-card"><div class="label">Gastos</div><div class="value danger">${formatCurrency(totalGastosReal)}</div></div>
            <div class="kpi-card"><div class="label">Utilidad</div><div class="value ${utilidadReal >= 0 ? 'success' : 'danger'}">${formatCurrency(utilidadReal)}</div></div>
            <div class="kpi-card"><div class="label">Margen</div><div class="value purple">${margenReal.toFixed(2)}%</div></div>
        </div>`;
    }
    if (tipo === 'barra') {
        return renderBarChart([
            { label: 'Ingresos', value: real.ingresos || 0, color: 'var(--primary)' },
            { label: 'Costos Dir.', value: real.costos_directos || 0, color: 'var(--danger)' },
            { label: 'U. Bruta', value: real.utilidad_bruta || 0, color: 'var(--success)' },
            { label: 'Gastos Op.', value: real.gastos_operacion || 0, color: 'var(--warning)' },
            { label: 'EBITDA', value: real.ebitda || 0, color: 'var(--info)' },
            { label: 'U. Neta', value: real.utilidad_neta || 0, color: 'var(--purple)' },
        ]);
    }

    let html = `<div class="er-metrics-grid">
        <div class="er-metric-card"><div class="er-metric-label">Período</div><div class="er-metric-value primary">${periodoActual.toUpperCase()}</div></div>
        <div class="er-metric-card"><div class="er-metric-label">Ingresos</div><div class="er-metric-value positive">${formatCurrency(totalIngresosReal)}</div></div>
        <div class="er-metric-card"><div class="er-metric-label">Gastos</div><div class="er-metric-value negative">${formatCurrency(totalGastosReal)}</div></div>
        <div class="er-metric-card"><div class="er-metric-label">Utilidad</div><div class="er-metric-value ${utilidadReal >= 0 ? 'positive' : 'negative'}">${formatCurrency(utilidadReal)}</div></div>
        <div class="er-metric-card"><div class="er-metric-label">Margen</div><div class="er-metric-value ${margenReal >= 0 ? 'positive' : 'negative'}">${margenReal.toFixed(2)}%</div></div>
    </div>`;

    html += '<div class="er-table-container"><table class="er-table"><thead><tr><th></th><th>Concepto</th><th class="er-text-right">Real</th>';
    if (tienePresupuesto) html += '<th class="er-text-right">Presupuesto</th><th class="er-text-right">Variación</th><th class="er-text-center">% Cumpl.</th>';
    html += '</tr></thead><tbody>';

    const filas = [
        { label: 'INGRESOS', key: 'ingresos', isTotal: true, group: 'INGRESOS' },
        { label: 'Costos Directos', key: 'costos_directos', isTotal: false, group: 'GASTOS' },
        { label: 'Utilidad Bruta', key: 'utilidad_bruta', isTotal: true, group: 'UTILIDAD' },
        { label: 'Gastos Operación', key: 'gastos_operacion', isTotal: false, group: 'GASTOS' },
        { label: 'EBITDA', key: 'ebitda', isTotal: true, group: 'UTILIDAD' },
        { label: 'Gastos Financieros', key: 'gastos_financieros', isTotal: false, group: 'GASTOS' },
        { label: 'Depreciación', key: 'depreciacion', isTotal: false, group: 'GASTOS' },
        { label: 'Utilidad Neta', key: 'utilidad_neta', isTotal: true, group: 'RESULTADO' }
    ];
    const grupos = { INGRESOS: {label:'INGRESOS', filas:[]}, GASTOS: {label:'GASTOS Y COSTOS', filas:[]}, UTILIDAD: {label:'UTILIDAD', filas:[]}, RESULTADO: {label:'RESULTADO DEL EJERCICIO', filas:[]} };
    filas.forEach(f => { if (grupos[f.group]) grupos[f.group].filas.push(f); });

    ['INGRESOS','GASTOS','UTILIDAD','RESULTADO'].forEach(gk => {
        const grupo = grupos[gk];
        if (!grupo.filas.length) return;
        const isExp = expandedGroups.has(gk);
        const icon = isExp ? 'fa-minus-square' : 'fa-plus-square';
        const totalReal = grupo.filas.reduce((s, f) => s + (real[f.key] || 0), 0);
        const totalPres = grupo.filas.reduce((s, f) => s + (presupuesto[f.key] || 0), 0);
        const bg = gk === 'INGRESOS' ? 'er-section-ingresos' : (gk === 'GASTOS' ? 'er-section-gastos' : (gk === 'RESULTADO' ? 'er-section-resultado' : ''));
        html += `<tr class="er-section-header ${bg}" onclick="toggleERGroup('${gk}')">
            <td class="er-text-center"><i class="fas ${icon}"></i></td>
            <td><strong>${grupo.label}</strong></td>
            <td class="er-text-right"><strong>${formatCurrency(totalReal)}</strong></td>`;
        if (tienePresupuesto) {
            const v = totalReal - totalPres;
            const pct = totalPres > 0 ? (totalReal / totalPres) * 100 : (totalReal > 0 ? 100 : 0);
            html += `<td class="er-text-right"><strong>${formatCurrency(totalPres)}</strong></td>
                <td class="er-text-right ${v >= 0 ? 'positive' : 'negative'}">${v >= 0 ? '+' : ''}${formatCurrency(v)}</td>
                <td class="er-text-center">${pct.toFixed(1)}%</td>`;
        }
        html += '</tr>';
        if (isExp) {
            grupo.filas.forEach(fila => {
                const vr = real[fila.key] || 0;
                const vp = presupuesto[fila.key] || 0;
                const vari = vr - vp;
                const pct = vp > 0 ? (vr / vp) * 100 : (vr > 0 ? 100 : 0);
                html += `<tr class="er-fila-detalle">
                    <td></td>
                    <td style="padding-left:${fila.isTotal ? '20px' : '40px'};${fila.isTotal ? 'font-weight:700;' : ''}">${fila.label}</td>
                    <td class="er-text-right ${vr >= 0 ? 'positive' : 'negative'}">${formatCurrency(vr)}</td>`;
                if (tienePresupuesto) {
                    html += `<td class="er-text-right">${formatCurrency(vp)}</td>
                        <td class="er-text-right ${vari >= 0 ? 'positive' : 'negative'}">${vari >= 0 ? '+' : ''}${formatCurrency(vari)}</td>
                        <td class="er-text-center">${pct.toFixed(1)}%</td>`;
                }
                html += '</tr>';
            });
        }
    });
    html += '</tbody></table></div>';
    return html;
}
function toggleERGroup(groupName) {
    if (expandedGroups.has(groupName)) expandedGroups.delete(groupName);
    else expandedGroups.add(groupName);
    document.querySelectorAll('.win[data-widget-id="estado-resultados"]').forEach(win => {
        const tipo = win.dataset.tipo || 'tabla';
        win.querySelector('.win-content').innerHTML = widgetsConfig['estado-resultados'].render(tipo);
    });
}

function renderFlujoEfectivo(tipo = 'kpi') {
    const d = dashboardData ? dashboardData.flujo_efectivo : null;
    if (!d) return '<div style="text-align:center;padding:20px;color:var(--gray-500);">No hay datos disponibles</div>';
    if (tipo === 'tabla') {
        let html = `<table class="finance-table"><thead><tr><th>Concepto</th><th class="text-right">Monto</th></tr></thead><tbody>
            <tr><td>Saldo Inicial</td><td class="text-right primary">${fmtMoney(d.saldo_inicial)}</td></tr>
            <tr><td>Ingresos</td><td class="text-right success">${fmtMoney(d.ingresos)}</td></tr>
            <tr><td>Egresos</td><td class="text-right negative">${fmtMoney(d.egresos)}</td></tr>
            <tr><td>Saldo Final</td><td class="text-right purple">${fmtMoney(d.saldo_final)}</td></tr>
        </tbody></table>`;
        if (d.bancos && d.bancos.length) {
            html += '<table class="table-bancos" style="margin-top:10px;"><thead><tr><th>Banco</th><th class="text-right">Saldo</th></tr></thead><tbody>';
            d.bancos.forEach(b => {
                html += `<tr><td>${b.nombre}</td><td class="text-right purple">${fmtMoney((b.saldo_inicial||0)+(b.flujo||0))}</td></tr>`;
            });
            html += '</tbody></table>';
        }
        return html;
    }
    return `<div class="kpi-grid">
        <div class="kpi-card"><div class="label">Saldo Inicial</div><div class="value primary">${fmtMoney(d.saldo_inicial)}</div></div>
        <div class="kpi-card"><div class="label">Ingresos</div><div class="value success">${fmtMoney(d.ingresos)}</div></div>
        <div class="kpi-card"><div class="label">Egresos</div><div class="value danger">${fmtMoney(d.egresos)}</div></div>
        <div class="kpi-card"><div class="label">Saldo Final</div><div class="value purple">${fmtMoney(d.saldo_final)}</div></div>
    </div>`;
}

function renderNominaResumen(tipo = 'kpi') {
    const d = dashboardData ? dashboardData.nomina : null;
    if (!d) return '<div style="text-align:center;padding:20px;color:var(--gray-500);">No hay datos disponibles</div>';
    if (tipo === 'pastel') {
        return renderPieChart([
            { label: 'Obreros', value: d.porcentaje_obreros || 0, color: '#28a745' },
            { label: 'Técnicos', value: d.porcentaje_tecnicos || 0, color: '#17a2b8' },
            { label: 'Administrativos', value: d.porcentaje_admin || 0, color: '#ffc107' },
        ]);
    }
    return `<div class="kpi-grid">
        <div class="kpi-card"><div class="label">Empleados</div><div class="value primary">${d.total_empleados || 0}</div></div>
        <div class="kpi-card"><div class="label">Costo</div><div class="value danger">${fmtMoney(d.costo_nomina)}</div></div>
    </div>`;
}

function renderNominaProyectos(tipo = 'kpi') {
    const d = dashboardData ? dashboardData.nomina : null;
    if (!d) return '<div style="text-align:center;padding:20px;color:var(--gray-500);">No hay datos disponibles</div>';
    if (tipo === 'barra') {
        return renderBarChart([
            { label: 'Obreros %', value: d.porcentaje_obreros || 0, color: 'var(--success)' },
            { label: 'Técnicos %', value: d.porcentaje_tecnicos || 0, color: 'var(--info)' },
            { label: 'Admin %', value: d.porcentaje_admin || 0, color: 'var(--warning)' },
        ], 'num');
    }
    return `<div class="kpi-grid">
        <div class="kpi-card"><div class="label">Empleados Proy.</div><div class="value primary">${d.empleados_en_proyectos || 0}</div></div>
        <div class="kpi-card"><div class="label">Costo</div><div class="value danger">${fmtMoney(d.costo_nomina)}</div></div>
    </div>`;
}

function renderAsistenciaResumen() {
    return '<div class="kpi-grid"><div class="kpi-card"><div class="label">Asistencia</div><div class="value success">85%</div></div><div class="kpi-card"><div class="label">Incidencias</div><div class="value danger">0</div></div></div>';
}

function renderMaquinariaEstado(tipo = 'kpi') {
    const d = dashboardData ? dashboardData.maquinaria : null;
    if (!d) return '<div style="text-align:center;padding:20px;color:var(--gray-500);">No hay datos disponibles</div>';
    if (tipo === 'pastel') {
        return renderPieChart([
            { label: 'Operativos', value: d.operativos || 0, color: '#28a745' },
            { label: 'Mantención', value: d.mantencion || 0, color: '#ffc107' },
            { label: 'Inactivos', value: d.inactivos || 0, color: '#dc3545' },
        ]);
    }
    return `<div class="kpi-grid">
        <div class="kpi-card"><div class="label">Total</div><div class="value primary">${d.total || 0}</div></div>
        <div class="kpi-card"><div class="label">Operativos</div><div class="value success">${d.operativos || 0}</div></div>
        <div class="kpi-card"><div class="label">Mantención</div><div class="value warning">${d.mantencion || 0}</div></div>
    </div>`;
}

function renderMaquinariaCostos(tipo = 'kpi') {
    const d = dashboardData && dashboardData.maquinaria ? dashboardData.maquinaria.costos : null;
    if (!d) return '<div style="text-align:center;padding:20px;color:var(--gray-500);">No hay datos disponibles</div>';
    const items = [
        { label: 'Operación', value: d.operacion || 0, color: 'var(--primary)' },
        { label: 'Mantención', value: d.mantenimiento || 0, color: 'var(--warning)' },
        { label: 'Combustible', value: d.combustible || 0, color: 'var(--danger)' },
    ];
    if (tipo === 'pastel') {
        if (!d.total) return '<div style="text-align:center;padding:20px;color:var(--gray-500);">Sin costos de maquinaria en el periodo</div>';
        return renderPieChart(items);
    }
    const sub = (t) => `<div style="font-size:11px;color:var(--gray-500);margin-top:2px">${t}</div>`;
    return `<div class="kpi-grid">
        <div class="kpi-card"><div class="label">Operación</div><div class="value primary">${fmtMoney(d.operacion)}</div>${sub('Asignaciones a obra')}</div>
        <div class="kpi-card"><div class="label">Mantención</div><div class="value warning">${fmtMoney(d.mantenimiento)}</div>${sub(`${d.mantenimientos} realizados · ${d.mantenimientos_pendientes} pendientes`)}</div>
        <div class="kpi-card"><div class="label">Combustible</div><div class="value danger">${fmtMoney(d.combustible)}</div>${sub(`${d.cargas_combustible} cargas · ${Number(d.litros || 0).toLocaleString('es-MX')} L`)}</div>
    </div>
    <div style="text-align:right;font-size:12px;color:var(--gray-500);margin-top:6px">Total del periodo: <strong>${fmtMoney(d.total)}</strong></div>`;
}

function renderInventarioResumen(tipo = 'kpi') {
    const d = dashboardData ? dashboardData.inventario : null;
    if (!d) return '<div style="text-align:center;padding:20px;color:var(--gray-500);">No hay datos disponibles</div>';
    if (tipo === 'barra') {
        return renderBarChart([
            { label: 'Artículos', value: d.total_articulos || 0, color: 'var(--primary)' },
            { label: 'Bajo Stock', value: d.bajo_stock || 0, color: 'var(--danger)' },
        ], 'num');
    }
    return `<div class="kpi-grid">
        <div class="kpi-card"><div class="label">Artículos</div><div class="value primary">${d.total_articulos || 0}</div></div>
        <div class="kpi-card"><div class="label">Valor</div><div class="value success">${fmtMoney(d.valor_total)}</div></div>
        <div class="kpi-card"><div class="label">Bajo Stock</div><div class="value danger">${d.bajo_stock || 0}</div></div>
    </div>`;
}

function renderBitacoraResumen(tipo = 'kpi') {
    const d = dashboardData ? dashboardData.bitacora : null;
    if (!d) return '<div style="text-align:center;padding:20px;color:var(--gray-500);">No hay datos disponibles</div>';
    if (tipo === 'barra') {
        return renderBarChart([
            { label: 'Entradas', value: d.total_entries || 0, color: 'var(--primary)' },
            { label: 'Incidencias', value: d.incidencias || 0, color: 'var(--danger)' },
            { label: 'Hitos', value: d.hitos || 0, color: 'var(--success)' },
        ], 'num');
    }
    return `<div class="kpi-grid">
        <div class="kpi-card"><div class="label">Entradas</div><div class="value primary">${d.total_entries || 0}</div></div>
        <div class="kpi-card"><div class="label">Incidencias</div><div class="value danger">${d.incidencias || 0}</div></div>
        <div class="kpi-card"><div class="label">Hitos</div><div class="value success">${d.hitos || 0}</div></div>
    </div>`;
}

function renderLicitacionesResumen() {
    return '<div class="kpi-grid"><div class="kpi-card"><div class="label">Total</div><div class="value primary">0</div></div><div class="kpi-card"><div class="label">Activas</div><div class="value success">0</div></div><div class="kpi-card"><div class="label">Adjudicadas</div><div class="value info">0</div></div></div>';
}
function renderSeguimientoObra() {
    return '<div class="kpi-grid"><div class="kpi-card"><div class="label">Avance</div><div class="value success">0%</div></div><div class="kpi-card"><div class="label">Partidas</div><div class="value primary">0</div></div></div>';
}
function renderComprasResumen() {
    return '<div class="kpi-grid"><div class="kpi-card"><div class="label">Requisiciones</div><div class="value primary">0</div></div><div class="kpi-card"><div class="label">Cotizaciones</div><div class="value info">0</div></div></div>';
}
function renderEstimacionesResumen() {
    return '<div class="kpi-grid"><div class="kpi-card"><div class="label">Estimaciones</div><div class="value primary">0</div></div><div class="kpi-card"><div class="label">Aprobadas</div><div class="value success">0</div></div></div>';
}
function renderProyeccionesFinancieras() {
    const d = dashboardData ? dashboardData.finanzas : null;
    const r = d ? d.rentabilidad : null;
    const margen = r ? r.margen || 0 : 0;
    const utilidad = r ? r.utilidad || 0 : 0;
    return `<div class="kpi-grid">
        <div class="kpi-card"><div class="label">Margen</div><div class="value purple">${fmtPct(margen + 2)}</div></div>
        <div class="kpi-card"><div class="label">Utilidad</div><div class="value success">${fmtMoney(utilidad * 1.1)}</div></div>
    </div>`;
}

// ============================================
// VENTANAS CON SELECTOR DE TIPO
// ============================================
function crearVentana(widgetId, opts = {}) {
    const cfg = widgetsConfig[widgetId];
    if (!cfg) return;
    const id = 'win_' + widgetId + '_' + Date.now();
    const size = opts.size || cfg.defaultSize;
    const pos  = opts.pos || { x: 20, y: 20 };
    const tipos = cfg.tipos || ['kpi'];
    const tipoActual = opts.tipo || tipos[0];

    const typeSelector = tipos.length > 1
        ? `<div class="win-type-selector">
            ${tipos.map(t => `<button class="win-type-btn ${t === tipoActual ? 'active' : ''}" onclick="cambiarTipo(this,'${t}')" title="${t}">${iconTipo[t] || '📊'}</button>`).join('')}
          </div>`
        : '';

    const html = `
        <div class="win" id="${id}" data-widget-id="${widgetId}" data-tipo="${tipoActual}"
             style="left:${pos.x}px;top:${pos.y}px;width:${size.w}px;height:${size.h}px;z-index:${++zTop};">
            <div class="win-header">
                <div class="win-title"><i class="fas ${cfg.icono}"></i><h3>${cfg.titulo}</h3></div>
                <div class="win-controls">
                    ${typeSelector}
                    <button class="win-btn" onclick="minimizarVentana(this)" title="Minimizar">—</button>
                    <button class="win-btn close" onclick="cerrarVentana(this)" title="Cerrar">×</button>
                </div>
            </div>
            <div class="win-content">${cfg.render(tipoActual)}</div>
            <div class="resize-h e" data-dir="e"></div><div class="resize-h w" data-dir="w"></div>
            <div class="resize-h n" data-dir="n"></div><div class="resize-h s" data-dir="s"></div>
            <div class="resize-h ne" data-dir="ne"></div><div class="resize-h nw" data-dir="nw"></div>
            <div class="resize-h se" data-dir="se"></div><div class="resize-h sw" data-dir="sw"></div>
        </div>`;
    workspace.insertAdjacentHTML('beforeend', html);
    const win = document.getElementById(id);
    activarDragYResize(win);
    bumpZ(win);
    ajustarAlturaWorkspace();   // ✅ Recalcular alto
    return win;
}

function cambiarTipo(btn, nuevoTipo) {
    const win = btn.closest('.win');
    if (!win) return;
    const widgetId = win.dataset.widgetId;
    const cfg = widgetsConfig[widgetId];
    if (!cfg) return;
    win.dataset.tipo = nuevoTipo;
    win.querySelectorAll('.win-type-btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    win.querySelector('.win-content').innerHTML = cfg.render(nuevoTipo);
    guardarLayout();
}

function cerrarVentana(el) {
    if (confirm('¿Cerrar esta ventana?')) {
        el.closest('.win').remove();
        ajustarAlturaWorkspace();
        guardarLayout();
    }
}
function minimizarVentana(el) {
    const win = el.closest('.win');
    const content = win.querySelector('.win-content');
    const isMin = win.dataset.min === '1';
    if (isMin) { win.style.height = win.dataset.prevH + 'px'; content.style.display = ''; win.dataset.min = '0'; el.textContent = '—'; }
    else { win.dataset.prevH = win.offsetHeight; win.style.height = 'auto'; content.style.display = 'none'; win.dataset.min = '1'; el.textContent = '▢'; }
    ajustarAlturaWorkspace();
    guardarLayout();
}

// ============================================
// DRAG + RESIZE (con ajustarAlturaWorkspace al terminar)
// ============================================
function activarDragYResize(win) {
    const header = win.querySelector('.win-header');
    header.addEventListener('mousedown', e => {
        if (e.target.closest('.win-btn') || e.target.closest('.win-type-btn')) return;
        e.preventDefault();
        bumpZ(win); win.classList.add('dragging');
        const sx = e.clientX, sy = e.clientY, sl = win.offsetLeft, st = win.offsetTop;
        const onMove = ev => {
            const mx = workspace.clientWidth - win.offsetWidth;
            const my = workspace.clientHeight - win.offsetHeight - 80;
            win.style.left = Math.max(0, Math.min(mx, sl + ev.clientX - sx)) + 'px';
            win.style.top  = Math.max(0, Math.min(my, st + ev.clientY - sy)) + 'px';
        };
        const onUp = () => {
            document.removeEventListener('mousemove', onMove);
            document.removeEventListener('mouseup', onUp);
            win.classList.remove('dragging');
            ajustarAlturaWorkspace();
            guardarLayout();
        };
        document.addEventListener('mousemove', onMove);
        document.addEventListener('mouseup', onUp);
    });
    win.querySelectorAll('.resize-h').forEach(h => {
        h.addEventListener('mousedown', e => {
            e.preventDefault(); e.stopPropagation(); bumpZ(win); win.classList.add('resizing');
            const dir = h.dataset.dir;
            const sx = e.clientX, sy = e.clientY, sl = win.offsetLeft, st = win.offsetTop, sw = win.offsetWidth, sh = win.offsetHeight;
            const onMove = ev => {
                const dx = ev.clientX - sx, dy = ev.clientY - sy;
                let nW = sw, nH = sh, nL = sl, nT = st;
                if (dir.includes('e')) nW = Math.max(240, sw + dx);
                if (dir.includes('w')) { nW = Math.max(240, sw - dx); nL = sl + (sw - nW); }
                if (dir.includes('s')) nH = Math.max(140, sh + dy);
                if (dir.includes('n')) { nH = Math.max(140, sh - dy); nT = st + (sh - nH); }
                if (nL < 0) { nW += nL; nL = 0; }
                if (nT < 0) { nH += nT; nT = 0; }
                win.style.width = nW + 'px'; win.style.height = nH + 'px'; win.style.left = nL + 'px'; win.style.top = nT + 'px';
            };
            const onUp = () => {
                document.removeEventListener('mousemove', onMove);
                document.removeEventListener('mouseup', onUp);
                win.classList.remove('resizing');
                ajustarAlturaWorkspace();
                guardarLayout();
            };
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
        wins.push({
            widgetId: w.dataset.widgetId,
            tipo: w.dataset.tipo || widgetsConfig[w.dataset.widgetId]?.tipos[0] || 'kpi',
            x: parseInt(w.style.left)||0, y: parseInt(w.style.top)||0,
            w: parseInt(w.style.width)||400, h: parseInt(w.style.height)||250,
            z: parseInt(w.style.zIndex)||1, min: w.dataset.min==='1'
        });
    });
    localStorage.setItem(STORAGE_KEY, JSON.stringify(wins));
    notificar('Layout guardado', 'success');
}
function cargarLayout() {
    workspace.innerHTML = '';
    const data = localStorage.getItem(STORAGE_KEY);
    if (!data) {
        const defaults = [
            // Fila 1
            ['resumen-ejecutivo',   780, 240,    20,   20],
            ['alertas-sistema',     500, 320,   820,   20],
            ['facturacion-diaria',  480, 240,  1340,   20],
            // Fila 2
            ['proyectos-resumen',   420, 260,    20,  290],
            ['contratistas-resumen',420, 260,   460,  290],
            ['proyectos-tendencia', 500, 320,   900,  290],
            ['proyectos-top',       480, 320,  1420,  290],
            // Fila 3
            ['ventas-tendencia',    520, 300,    20,  580],
            ['ventas-proyecto',     480, 320,   560,  580],
            ['rentabilidad',        500, 320,  1060,  580],
            ['proyecciones-financieras', 480, 240, 1580, 580],
            // Fila 4
            ['cuentas-pagar',       380, 320,    20,  920],
            ['cuentas-cobrar',      380, 340,   420,  920],
            ['flujo-efectivo',      600, 400,   820,  920],
            // Fila 5
            ['estado-resultados',   900, 520,    20, 1360],
            ['nomina-resumen',      400, 240,   940, 1360],
            ['nomina-proyectos',    480, 240,   940, 1630],
            ['asistencia-resumen',  400, 220,  1440, 1360],
            // Fila 6
            ['maquinaria-estado',   420, 260,    20, 1920],
            ['maquinaria-costos',   420, 240,   460, 1920],
            ['inventario-resumen',  420, 240,   900, 1920],
            ['bitacora-resumen',    420, 240,  1340, 1920],
            // Fila 7
            ['licitaciones-resumen',420, 240,    20, 2220],
            ['seguimiento-obra',    460, 240,   460, 2220],
            ['compras-resumen',     400, 220,   940, 2220],
            ['estimaciones-resumen',400, 220,  1360, 2220],
        ];
        defaults.forEach(([wid, w, h, x, y]) => crearVentana(wid, { size: {w,h}, pos: {x,y} }));
        guardarLayout();
    } else {
        try {
            JSON.parse(data).sort((a,b)=>(a.z||0)-(b.z||0)).forEach(item => {
                const win = crearVentana(item.widgetId, { size: { w: item.w, h: item.h }, pos: { x: item.x, y: item.y }, tipo: item.tipo });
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
    // ✅ Siempre recalcular al final
    ajustarAlturaWorkspace();
}
function resetearLayout() {
    if (confirm('¿Resetear el layout?')) {
        localStorage.removeItem(STORAGE_KEY);
        cargarLayout();
        ajustarAlturaWorkspace();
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
        const cfg = widgetsConfig[wid]; if (!cfg) return;
        const w = cfg.defaultSize.w, h = cfg.defaultSize.h;
        if (x + w > maxW) { x = 20; y += rowH + 20; rowH = 0; }
        crearVentana(wid, { size: { w, h }, pos: { x, y } });
        x += w + 20; rowH = Math.max(rowH, h);
    });
    document.getElementById('widgetSelectorModal').style.display = 'none';
    ajustarAlturaWorkspace();
    guardarLayout(); cargarDatos();
    notificar('Dashboard actualizado', 'success');
}

// ============================================
// INIT
// ============================================
function actualizarFechaHora() {
    const ahora = new Date();
    document.getElementById('fechaActual').textContent = ahora.toLocaleDateString('es-MX', { year:'numeric', month:'long', day:'numeric' });
    document.getElementById('horaActual').textContent = ahora.toLocaleTimeString('es-MX', { hour:'2-digit', minute:'2-digit', second:'2-digit' });
}

document.addEventListener('DOMContentLoaded', async () => {
    actualizarFechaHora();
    setInterval(actualizarFechaHora, 1000);
    inicializarPeriodSelector();
    ['filtroFechaInicio','filtroFechaFin'].forEach(id => {
        document.getElementById(id).addEventListener('change', onCambioFecha);
    });
    await cargarProyectos();
    cargarLayout();              // ya llama a ajustarAlturaWorkspace()
    await cargarDatos();
    ajustarAlturaWorkspace();    // por si acaso

    // Reajustar al redimensionar la ventana del navegador
    window.addEventListener('resize', () => ajustarAlturaWorkspace());

    if (autoRefreshInterval) clearInterval(autoRefreshInterval);
    autoRefreshInterval = setInterval(() => cargarDatos(), 60000);
});

// Exponer global
window.abrirSelectorWidgets = abrirSelectorWidgets;
window.cerrarSelectorWidgets = cerrarSelectorWidgets;
window.aplicarCambiosWidgets = aplicarCambiosWidgets;
window.guardarLayout = guardarLayout;
window.resetearLayout = resetearLayout;
window.actualizarDashboard = () => cargarDatos();
window.aplicarFiltros = aplicarFiltros;
window.limpiarFiltros = limpiarFiltros;
window.onCambioFecha = onCambioFecha;
window.onCambioProyecto = onCambioProyecto;
window.toggleERGroup = toggleERGroup;
window.cambiarTipo = cambiarTipo;
window.ajustarAlturaWorkspace = ajustarAlturaWorkspace;
</script>
@endsection