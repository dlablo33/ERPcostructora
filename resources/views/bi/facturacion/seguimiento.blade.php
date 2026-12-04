@extends('layouts.navigation')

@section('content')
<style>
    :root {
        --primary-green: #2e7d32;
        --primary-green-light: #4caf50;
        --primary-green-dark: #1b5e20;
        --primary-red: #c62828;
        --primary-blue: #1565c0;
        --primary-purple: #6a1b9a;
        --primary-cyan: #00838f;
        --secondary-blue: #0277bd;
        --accent-teal: #00695c;
        --accent-amber: #ff8f00;
        --dark-bg: #1a237e;
        --light-bg: #f5f7fa;
        --card-bg: #ffffff;
        --text-dark: #263238;
        --text-medium: #546e7a;
        --text-light: #78909c;
        --border-light: #e0e0e0;
        --border-medium: #bdbdbd;
        --success: #4caf50;
        --warning: #ff9800;
        --error: #f44336;
        --info: #2196f3;
    }
    
    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
        font-family: 'Segoe UI', 'Roboto', sans-serif;
    }
    
    body {
        background-color: var(--light-bg);
        color: var(--text-dark);
    }
    
    /* Contenido principal */
    .main-content {
        padding: 2rem;
        max-width: 1800px;
        margin: 0 auto;
    }
    
    /* Header con título y acciones */
    .page-header {
        background: linear-gradient(135deg, #ffffff, #f8f9fa);
        border-radius: 12px;
        padding: 2rem;
        margin-bottom: 2rem;
        box-shadow: 0 2px 12px rgba(0, 0, 0, 0.08);
        border: 1px solid var(--border-light);
    }
    
    .header-content {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 1.5rem;
    }
    
    .title-section {
        flex: 1;
    }
    
    .page-title {
        font-size: 2.2rem;
        color: var(--dark-bg);
        font-weight: 600;
        display: flex;
        align-items: center;
        gap: 1rem;
        margin-bottom: 0.5rem;
    }
    
    .title-icon {
        font-size: 2rem;
        color: var(--primary-cyan);
    }
    
    .date-range {
        display: flex;
        align-items: center;
        gap: 1rem;
        margin-top: 1rem;
        flex-wrap: wrap;
    }
    
    .date-item {
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }
    
    .date-label {
        font-size: 0.9rem;
        color: var(--text-medium);
        font-weight: 600;
    }
    
    .date-input {
        padding: 0.6rem 1rem;
        border: 2px solid var(--border-light);
        border-radius: 8px;
        font-size: 0.9rem;
        color: var(--text-dark);
        background-color: white;
        cursor: pointer;
        transition: all 0.3s ease;
    }
    
    select.date-input {
        max-width: 220px;
    }

    .date-input:focus {
        outline: none;
        border-color: var(--primary-blue);
        box-shadow: 0 0 0 3px rgba(21, 101, 192, 0.1);
    }
    
    .header-actions {
        display: flex;
        gap: 1rem;
        align-items: center;
    }
    
    .btn {
        padding: 0.85rem 1.75rem;
        border: none;
        border-radius: 8px;
        font-weight: 600;
        cursor: pointer;
        display: flex;
        align-items: center;
        gap: 0.75rem;
        transition: all 0.3s ease;
        font-size: 0.95rem;
    }
    
    .btn-excel {
        background: linear-gradient(135deg, #217346, #2d9558);
        color: white;
        box-shadow: 0 4px 12px rgba(33, 115, 70, 0.3);
    }
    
    .btn-excel:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(33, 115, 70, 0.4);
    }
    
    .btn-pdf {
        background: linear-gradient(135deg, #c62828, #e53935);
        color: white;
        box-shadow: 0 4px 12px rgba(198, 40, 40, 0.3);
    }
    
    .btn-pdf:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(198, 40, 40, 0.4);
    }
    
    .btn-refresh {
        background: linear-gradient(135deg, var(--primary-blue), #1976d2);
        color: white;
        padding: 0.85rem 1.25rem;
        box-shadow: 0 4px 12px rgba(21, 101, 192, 0.3);
    }
    
    .btn-refresh:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(21, 101, 192, 0.4);
    }
    
    .btn-filter {
        background: linear-gradient(135deg, var(--primary-cyan), #0097a7);
        color: white;
        box-shadow: 0 4px 12px rgba(0, 131, 143, 0.3);
    }
    
    .btn-filter:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(0, 131, 143, 0.4);
    }
    
    /* KPI Cards Grid - Estilo específico para facturación */
    .kpi-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
        gap: 1.5rem;
        margin-bottom: 2rem;
    }
    
    .kpi-card {
        background: white;
        border-radius: 12px;
        padding: 1.5rem;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
        border: 2px solid;
        display: flex;
        align-items: center;
        gap: 1.25rem;
        transition: all 0.3s ease;
        position: relative;
        overflow: hidden;
    }
    
    .kpi-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 4px;
    }
    
    .kpi-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.12);
    }
    
    /* Estilos específicos para cada tipo de KPI */
    .kpi-card.remisionado-monto {
        border-color: var(--primary-blue);
        background: linear-gradient(135deg, #e1f5fe 0%, #ffffff 100%);
    }
    
    .kpi-card.remisionado-monto::before {
        background: linear-gradient(90deg, var(--primary-blue), #42a5f5);
    }
    
    .kpi-card.facturado-monto {
        border-color: var(--success);
        background: linear-gradient(135deg, #e8f5e9 0%, #ffffff 100%);
    }
    
    .kpi-card.facturado-monto::before {
        background: linear-gradient(90deg, var(--success), #66bb6a);
    }
    
    .kpi-card.por-facturar-monto {
        border-color: var(--warning);
        background: linear-gradient(135deg, #fff3e0 0%, #ffffff 100%);
    }
    
    .kpi-card.por-facturar-monto::before {
        background: linear-gradient(90deg, var(--warning), #ffb74d);
    }
    
    .kpi-card.cobrado-monto {
        border-color: var(--primary-green);
        background: linear-gradient(135deg, #e8f5e9 0%, #ffffff 100%);
    }
    
    .kpi-card.cobrado-monto::before {
        background: linear-gradient(90deg, var(--primary-green), #66bb6a);
    }
    
    .kpi-card.remisionado-count {
        border-color: #5e35b1;
        background: linear-gradient(135deg, #ede7f6 0%, #ffffff 100%);
    }
    
    .kpi-card.remisionado-count::before {
        background: linear-gradient(90deg, #5e35b1, #7e57c2);
    }
    
    .kpi-card.facturado-count {
        border-color: #00838f;
        background: linear-gradient(135deg, #e0f7fa 0%, #ffffff 100%);
    }
    
    .kpi-card.facturado-count::before {
        background: linear-gradient(90deg, #00838f, #00acc1);
    }
    
    .kpi-card.por-facturar-count {
        border-color: #ef6c00;
        background: linear-gradient(135deg, #fff3e0 0%, #ffffff 100%);
    }
    
    .kpi-card.por-facturar-count::before {
        background: linear-gradient(90deg, #ef6c00, #fb8c00);
    }
    
    .kpi-card.cobrado-count {
        border-color: #2e7d32;
        background: linear-gradient(135deg, #e8f5e9 0%, #ffffff 100%);
    }
    
    .kpi-card.cobrado-count::before {
        background: linear-gradient(90deg, #2e7d32, #4caf50);
    }
    
    .kpi-icon-box {
        width: 60px;
        height: 60px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.75rem;
        color: white;
        flex-shrink: 0;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
    }
    
    .kpi-icon-box.blue {
        background: linear-gradient(135deg, var(--primary-blue), #42a5f5);
    }
    
    .kpi-icon-box.green {
        background: linear-gradient(135deg, var(--success), #66bb6a);
    }
    
    .kpi-icon-box.orange {
        background: linear-gradient(135deg, var(--warning), #ffb74d);
    }
    
    .kpi-icon-box.purple {
        background: linear-gradient(135deg, #5e35b1, #7e57c2);
    }
    
    .kpi-icon-box.teal {
        background: linear-gradient(135deg, #00838f, #00acc1);
    }
    
    .kpi-icon-box.dark-orange {
        background: linear-gradient(135deg, #ef6c00, #fb8c00);
    }
    
    .kpi-icon-box.dark-green {
        background: linear-gradient(135deg, #2e7d32, #4caf50);
    }
    
    .kpi-info {
        flex: 1;
    }
    
    .kpi-label {
        font-size: 0.8rem;
        color: var(--text-medium);
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-bottom: 0.25rem;
    }
    
    .kpi-value {
        font-size: 1.8rem;
        font-weight: 700;
        color: var(--text-dark);
        font-family: 'Roboto Mono', monospace;
        line-height: 1.2;
        white-space: nowrap;
    }
    
    .kpi-subtext {
        font-size: 0.75rem;
        color: var(--text-light);
        margin-top: 0.2rem;
    }
    
    /* Tabla de Datos */
    .table-section {
        background: white;
        border-radius: 12px;
        padding: 0;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
        overflow: hidden;
        margin-bottom: 2rem;
    }
    
    .table-responsive {
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }
    
    .data-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 0.8rem;
    }
    
    /* Encabezados agrupados */
    .data-table thead tr:first-child th {
        background: linear-gradient(135deg, #00838f, #00acc1);
        color: white;
        padding: 0.9rem 0.6rem;
        font-weight: 600;
        text-align: center;
        border-right: 1px solid rgba(255, 255, 255, 0.2);
        font-size: 0.8rem;
        letter-spacing: 0.5px;
    }
    
    .data-table thead tr:nth-child(2) th {
        background: linear-gradient(135deg, #e0f7fa, #b2ebf2);
        color: #006064;
        padding: 0.7rem 0.5rem;
        font-weight: 600;
        text-align: center;
        font-size: 0.75rem;
        border-right: 1px solid var(--border-light);
        border-bottom: 2px solid #00838f;
    }
    
    .header-pedidos {
        background: linear-gradient(135deg, #5e35b1, #7e57c2) !important;
        color: white !important;
    }
    
    .header-viajes {
        background: linear-gradient(135deg, #ef6c00, #fb8c00) !important;
        color: white !important;
    }
    
    .header-facturacion {
        background: linear-gradient(135deg, #2e7d32, #4caf50) !important;
        color: white !important;
    }
    
    .header-cobranza {
        background: linear-gradient(135deg, #c62828, #e53935) !important;
        color: white !important;
    }
    
    /* Cuerpo de la tabla */
    .data-table tbody td {
        padding: 0.7rem 0.5rem;
        text-align: center;
        border-right: 1px solid var(--border-light);
        border-bottom: 1px solid var(--border-light);
        font-size: 0.75rem;
        vertical-align: middle;
    }
    
    .data-table tbody td:first-child {
        text-align: left;
        font-weight: 600;
        color: var(--text-dark);
        background-color: #fafafa;
        position: sticky;
        left: 0;
        z-index: 1;
    }
    
    .data-table tbody tr:hover {
        background-color: rgba(0, 0, 0, 0.02);
    }
    
    .data-table tbody tr:hover td:first-child {
        background-color: #f0f0f0;
    }
    
    /* Montos */
    .amount {
        font-family: 'Roboto Mono', monospace;
        font-weight: 600;
    }
    
    .amount.positive {
        color: var(--success);
    }
    
    .amount.warning {
        color: #ef6c00;
    }
    
    .amount.danger {
        color: #c62828;
    }
    
    .empty-cell {
        color: var(--text-light);
    }
    
    /* Badges */
    .badge {
        display: inline-block;
        padding: 0.2rem 0.4rem;
        border-radius: 4px;
        font-size: 0.65rem;
        font-weight: 600;
    }
    
    .badge-success {
        background-color: #e8f5e9;
        color: #2e7d32;
    }
    
    .badge-warning {
        background-color: #fff3e0;
        color: #ef6c00;
    }
    
    .badge-danger {
        background-color: #ffebee;
        color: #c62828;
    }

    .badge-pedido {
        background-color: #ede7f6;
        color: #5e35b1;
    }

    .badge-info {
        background-color: #e1f5fe;
        color: #0288d1;
    }
    
    /* Resumen cards inferiores */
    .summary-cards {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 1.5rem;
        margin-top: 1.5rem;
    }
    
    .summary-card {
        background: white;
        border-radius: 10px;
        padding: 1.25rem;
        box-shadow: 0 2px 12px rgba(0, 0, 0, 0.06);
        border-left: 5px solid;
        display: flex;
        flex-direction: column;
    }
    
    .summary-card.pedidos {
        border-left-color: #5e35b1;
    }
    
    .summary-card.viajes {
        border-left-color: #ef6c00;
    }
    
    .summary-card.facturas {
        border-left-color: #2e7d32;
    }
    
    .summary-card.cobranza {
        border-left-color: #c62828;
    }
    
    .summary-card-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 0.75rem;
    }
    
    .summary-card-title {
        font-size: 0.85rem;
        font-weight: 600;
        color: var(--text-medium);
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    
    .summary-card-icon {
        width: 35px;
        height: 35px;
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
    }
    
    .summary-card-value {
        font-size: 1.5rem;
        font-weight: 700;
        color: var(--text-dark);
        font-family: 'Roboto Mono', monospace;
    }
    
    .summary-card-sub {
        font-size: 0.7rem;
        color: var(--text-light);
        margin-top: 0.25rem;
    }
    
    /* Columnas específicas */
    .col-cliente {
        min-width: 180px;
    }
    
    .col-pedido {
        min-width: 70px;
    }
    
    .col-fecha {
        min-width: 90px;
    }
    
    .col-operator {
        min-width: 160px;
    }
    
    .col-equipo {
        min-width: 80px;
    }
    
    .col-monto {
        min-width: 100px;
    }
    
    /* Responsive */
    @media (max-width: 1400px) {
        .kpi-grid {
            grid-template-columns: repeat(4, 1fr);
        }
        
        .summary-cards {
            grid-template-columns: repeat(2, 1fr);
        }
    }
    
    @media (max-width: 992px) {
        .kpi-grid {
            grid-template-columns: repeat(2, 1fr);
        }
    }
    
    @media (max-width: 768px) {
        .main-content {
            padding: 1rem;
        }
        
        .page-header {
            padding: 1.5rem;
        }
        
        .header-content {
            flex-direction: column;
            align-items: flex-start;
        }
        
        .header-actions {
            width: 100%;
            flex-wrap: wrap;
        }
        
        .btn {
            flex: 1;
            justify-content: center;
        }
        
        .date-range {
            flex-direction: column;
            align-items: flex-start;
            width: 100%;
        }
        
        .date-item {
            width: 100%;
        }
        
        .date-input {
            width: 100%;
        }
        
        .kpi-grid {
            grid-template-columns: 1fr;
        }
        
        .summary-cards {
            grid-template-columns: 1fr;
        }
        
        .data-table tbody td:first-child {
            position: static;
        }
    }
</style>

<div class="main-content">
    <!-- Header -->
    <div class="page-header">
        <div class="header-content">
            <div class="title-section">
                <h1 class="page-title">
                    <i class="fas fa-file-invoice title-icon"></i>
                    Seguimiento Facturación
                </h1>
                <div class="date-range">
                    <div class="date-item">
                        <span class="date-label">Fecha inicio:</span>
                        <input type="date" class="date-input" id="fecha-inicio" value="{{ now()->startOfYear()->toDateString() }}">
                    </div>
                    <div class="date-item">
                        <span class="date-label">Fecha fin:</span>
                        <input type="date" class="date-input" id="fecha-fin" value="{{ now()->endOfYear()->toDateString() }}">
                    </div>
                    <div class="date-item">
                        <span class="date-label">Proyecto:</span>
                        <select class="date-input" id="filtro-proyecto">
                            <option value="">Todos</option>
                            @foreach($proyectos as $p)
                                <option value="{{ $p->id }}">{{ $p->nombre }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="date-item">
                        <span class="date-label">Cliente:</span>
                        <select class="date-input" id="filtro-cliente">
                            <option value="">Todos</option>
                            @foreach($clientes as $c)
                                <option value="{{ $c->contacto_id }}">{{ $c->razon_social }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="date-item">
                        <span class="date-label">Estatus:</span>
                        <select class="date-input" id="filtro-estatus">
                            <option value="">Todos</option>
                            <option>Por facturar</option>
                            <option>Por cobrar</option>
                            <option>Cobro parcial</option>
                            <option>Vencida</option>
                            <option>Cobrada</option>
                        </select>
                    </div>
                    <button class="btn btn-filter" id="apply-filter">
                        <i class="fas fa-filter"></i>
                        Aplicar Filtro
                    </button>
                </div>
            </div>
            <div class="header-actions">
                <button class="btn btn-excel" id="export-excel" title="Exportar a Excel">
                    <i class="fas fa-file-excel"></i>
                    Excel
                </button>
                <button class="btn btn-pdf" id="export-pdf" title="Exportar a PDF">
                    <i class="fas fa-file-pdf"></i>
                    PDF
                </button>
                <button class="btn btn-refresh" id="refresh-data" title="Actualizar">
                    <i class="fas fa-sync-alt"></i>
                </button>
            </div>
        </div>
    </div>

    <!-- KPIs Grid - Montos -->
    <div class="kpi-grid">
        <div class="kpi-card remisionado-monto">
            <div class="kpi-icon-box blue"><i class="fas fa-hard-hat"></i></div>
            <div class="kpi-info">
                <div class="kpi-label">Por Facturar</div>
                <div class="kpi-value" data-kpi="por_facturar">—</div>
                <div class="kpi-subtext">Estimaciones y notas de venta sin factura</div>
            </div>
        </div>
        <div class="kpi-card facturado-monto">
            <div class="kpi-icon-box green"><i class="fas fa-file-invoice"></i></div>
            <div class="kpi-info">
                <div class="kpi-label">Facturado</div>
                <div class="kpi-value" data-kpi="facturado">—</div>
                <div class="kpi-subtext">Facturas de cliente vigentes</div>
            </div>
        </div>
        <div class="kpi-card por-facturar-monto">
            <div class="kpi-icon-box orange"><i class="fas fa-clock"></i></div>
            <div class="kpi-info">
                <div class="kpi-label">Saldo por Cobrar</div>
                <div class="kpi-value" data-kpi="saldo">—</div>
                <div class="kpi-subtext">Vencido: <span data-kpi="vencido">—</span></div>
            </div>
        </div>
        <div class="kpi-card cobrado-monto">
            <div class="kpi-icon-box dark-green"><i class="fas fa-hand-holding-usd"></i></div>
            <div class="kpi-info">
                <div class="kpi-label">Cobrado</div>
                <div class="kpi-value" data-kpi="cobrado">—</div>
                <div class="kpi-subtext">Aplicado a facturas del periodo</div>
            </div>
        </div>
    </div>

    <!-- KPIs Grid - Cantidades -->
    <div class="kpi-grid">
        <div class="kpi-card remisionado-count">
            <div class="kpi-icon-box purple"><i class="fas fa-boxes"></i></div>
            <div class="kpi-info">
                <div class="kpi-label">Por Facturar</div>
                <div class="kpi-value" data-kpi="n_por_facturar">—</div>
                <div class="kpi-subtext">Conceptos pendientes</div>
            </div>
        </div>
        <div class="kpi-card facturado-count">
            <div class="kpi-icon-box teal"><i class="fas fa-file-invoice"></i></div>
            <div class="kpi-info">
                <div class="kpi-label">Total Facturado</div>
                <div class="kpi-value" data-kpi="n_facturas">—</div>
                <div class="kpi-subtext">Facturas emitidas</div>
            </div>
        </div>
        <div class="kpi-card por-facturar-count">
            <div class="kpi-icon-box dark-orange"><i class="fas fa-hourglass-half"></i></div>
            <div class="kpi-info">
                <div class="kpi-label">Vencidas</div>
                <div class="kpi-value" data-kpi="n_vencidas">—</div>
                <div class="kpi-subtext">Facturas con saldo vencido</div>
            </div>
        </div>
        <div class="kpi-card cobrado-count">
            <div class="kpi-icon-box green"><i class="fas fa-check-circle"></i></div>
            <div class="kpi-info">
                <div class="kpi-label">Cobradas</div>
                <div class="kpi-value" data-kpi="n_cobradas">—</div>
                <div class="kpi-subtext">Parciales: <span data-kpi="n_parciales">—</span></div>
            </div>
        </div>
    </div>

    <!-- Tabla de Seguimiento -->
    <div class="table-section">
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th rowspan="2" class="col-cliente">Cliente</th>
                        <th colspan="3" class="header-pedidos">Origen</th>
                        <th colspan="4" class="header-facturacion">Facturación</th>
                        <th colspan="3" class="header-cobranza">Cobranza</th>
                        <th rowspan="2" class="header-viajes">Estatus</th>
                    </tr>
                    <tr>
                        <th>Proyecto</th>
                        <th>Concepto</th>
                        <th>Fecha</th>
                        <th>Factura</th>
                        <th>Fecha</th>
                        <th>Vence</th>
                        <th>Monto</th>
                        <th>Recibos</th>
                        <th>Cobrado</th>
                        <th>Saldo</th>
                    </tr>
                </thead>
                <tbody id="seguimiento-body">
                    <tr><td colspan="12" class="empty-cell" style="text-align:center;padding:2rem">
                        <i class="fas fa-spinner fa-spin"></i> Cargando seguimiento...
                    </td></tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Resumen -->
    <div class="summary-cards">
        <div class="summary-card pedidos">
            <div class="summary-card-header">
                <span class="summary-card-title">Clientes</span>
                <span class="summary-card-icon" style="background: linear-gradient(135deg, #5e35b1, #7e57c2);">
                    <i class="fas fa-users"></i>
                </span>
            </div>
            <div class="summary-card-value" data-kpi="n_clientes">—</div>
            <div class="summary-card-sub">Con movimientos en el periodo</div>
        </div>
        <div class="summary-card viajes">
            <div class="summary-card-header">
                <span class="summary-card-title">Proyectos</span>
                <span class="summary-card-icon" style="background: linear-gradient(135deg, #ef6c00, #fb8c00);">
                    <i class="fas fa-building"></i>
                </span>
            </div>
            <div class="summary-card-value" data-kpi="n_proyectos">—</div>
            <div class="summary-card-sub">Con facturación o pendientes</div>
        </div>
        <div class="summary-card facturas">
            <div class="summary-card-header">
                <span class="summary-card-title">Facturación</span>
                <span class="summary-card-icon" style="background: linear-gradient(135deg, #2e7d32, #4caf50);">
                    <i class="fas fa-file-invoice"></i>
                </span>
            </div>
            <div class="summary-card-value" data-kpi="n_facturas">—</div>
            <div class="summary-card-sub">Facturas emitidas</div>
        </div>
        <div class="summary-card cobranza">
            <div class="summary-card-header">
                <span class="summary-card-title">Cobranza</span>
                <span class="summary-card-icon" style="background: linear-gradient(135deg, #c62828, #e53935);">
                    <i class="fas fa-hand-holding-usd"></i>
                </span>
            </div>
            <div class="summary-card-value" data-kpi="n_cobros">—</div>
            <div class="summary-card-sub">Recibos de cobro aplicados</div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const URL_DATA = @json(route('facturacion.seguimiento.data'));
    const URL_EXCEL = @json(route('facturacion.seguimiento.excel'));
    const URL_PDF = @json(route('facturacion.seguimiento.pdf'));
    const $ = (id) => document.getElementById(id);
    const tbody = $('seguimiento-body');
    const fmt = new Intl.NumberFormat('es-MX', { style: 'currency', currency: 'MXN' });
    const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const fecha = (v) => v ? v.slice(0, 10).split('-').reverse().join('/') : '—';
    const ESTATUS_CLASE = { 'Cobrada': 'badge-success', 'Cobro parcial': 'badge-info', 'Por cobrar': 'badge-warning',
        'Vencida': 'badge-danger', 'Por facturar': 'badge-pedido' };
    let registros = [];

    function filtros() {
        const p = new URLSearchParams();
        const add = (k, id) => { const v = $(id).value; if (v) p.set(k, v); };
        add('fecha_inicio', 'fecha-inicio'); add('fecha_fin', 'fecha-fin');
        add('proyecto_id', 'filtro-proyecto'); add('cliente_id', 'filtro-cliente');
        return p;
    }

    function notificar(message, type = 'success') {
        window.dispatchEvent(new CustomEvent('new-notification', {
            detail: { title: type === 'success' ? 'Éxito' : 'Aviso', message, type }
        }));
    }

    function pintarKpis(k) {
        document.querySelectorAll('[data-kpi]').forEach((el) => {
            const v = k[el.dataset.kpi];
            el.textContent = el.dataset.kpi.startsWith('n_') ? (v ?? 0).toLocaleString('es-MX') : fmt.format(v || 0);
        });
    }

    function pintarTabla() {
        const estatus = $('filtro-estatus').value;
        const filas = estatus ? registros.filter((r) => r.estatus === estatus) : registros;
        if (!filas.length) {
            tbody.innerHTML = '<tr><td colspan="12" class="empty-cell" style="text-align:center;padding:2rem">No hay movimientos para los filtros seleccionados.</td></tr>';
            return;
        }
        tbody.innerHTML = filas.map((r) => {
            const recibos = r.cobros.length
                ? r.cobros.map((c) => `<div title="${esc(c.forma_pago || '')}">${esc(c.folio)} · ${fecha(c.fecha)} · ${fmt.format(c.monto)}</div>`).join('')
                : `<span class="empty-cell">${r.cobrado > 0 ? 'Saldada sin recibo' : '—'}</span>`;
            const porFacturar = r.etapa === 'Por facturar';
            return `<tr>
                <td class="col-cliente"><strong>${esc(r.cliente)}</strong></td>
                <td>${esc(r.proyecto)}</td>
                <td>${esc(r.concepto)}</td>
                <td>${fecha(r.fecha_origen)}</td>
                <td>${porFacturar ? '<span class="empty-cell">Sin factura</span>' : esc(r.factura)}</td>
                <td>${porFacturar ? '—' : fecha(r.fecha_factura)}</td>
                <td>${fecha(r.vencimiento)}</td>
                <td class="amount ${porFacturar ? 'warning' : ''}">${fmt.format(r.facturado)}</td>
                <td style="font-size:.7rem">${recibos}</td>
                <td class="amount positive">${porFacturar ? '—' : fmt.format(r.cobrado)}</td>
                <td class="amount ${r.saldo > 0 ? 'danger' : ''}">${porFacturar ? '—' : fmt.format(r.saldo)}</td>
                <td><span class="badge ${ESTATUS_CLASE[r.estatus] || 'badge-info'}">${esc(r.estatus)}</span></td>
            </tr>`;
        }).join('');
    }

    async function cargar(boton) {
        const original = boton ? boton.innerHTML : null;
        if (boton) { boton.disabled = true; boton.innerHTML = '<i class="fas fa-spinner fa-spin"></i>' + (boton.id === 'refresh-data' ? '' : ' Cargando...'); }
        try {
            const res = await fetch(URL_DATA + '?' + filtros(), { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
            const json = await res.json();
            if (!res.ok || !json.success) throw new Error(json.message || 'No se pudo cargar el seguimiento');
            registros = json.registros || [];
            pintarKpis(json.kpis || {});
            pintarTabla();
            if (boton) notificar('Seguimiento actualizado');
        } catch (e) {
            tbody.innerHTML = `<tr><td colspan="12" class="empty-cell" style="text-align:center;padding:2rem;color:#c62828">${esc(e.message)}</td></tr>`;
            notificar(e.message, 'error');
        } finally {
            if (boton) { boton.disabled = false; boton.innerHTML = original; }
        }
    }

    $('apply-filter').addEventListener('click', function () {
        if ($('fecha-inicio').value && $('fecha-fin').value && $('fecha-inicio').value > $('fecha-fin').value) {
            notificar('La fecha inicio no puede ser mayor que la fecha fin', 'error');
            return;
        }
        cargar(this);
    });
    $('refresh-data').addEventListener('click', function () { cargar(this); });
    $('filtro-estatus').addEventListener('change', pintarTabla);
    $('export-excel').addEventListener('click', () => { window.location.href = URL_EXCEL + '?' + filtros(); });
    $('export-pdf').addEventListener('click', () => { window.open(URL_PDF + '?' + filtros(), '_blank'); });

    cargar();
});
</script>
@endsection