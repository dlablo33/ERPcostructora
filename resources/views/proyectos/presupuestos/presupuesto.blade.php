@extends('layouts.navigation')

@section('content')
<style>
    .project-budget { color: #172943; }
    .project-budget [hidden] { display: none !important; }
    .budget-original-kpis {
        display:grid;
        grid-template-columns:repeat(auto-fit,minmax(min(100%,170px),1fr));
        gap:12px;
        margin-bottom:20px;
    }
    .budget-original-kpi { min-width:0; }
    .budget-original-kpi .custom-card { height:100%; box-shadow:0 2px 10px rgba(8,60,174,.08); }
    .budget-original-kpi [id] { font-variant-numeric:tabular-nums; overflow-wrap:anywhere; }
    .budget-info-grid, .budget-chart-grid {
        display:grid;
        gap:15px;
        grid-template-columns:repeat(auto-fit,minmax(min(100%,170px),1fr));
        margin-bottom:16px;
    }
    .budget-original-toolbar select, .budget-original-toolbar input {
        color:#172943 !important;
        -webkit-text-fill-color:#172943 !important;
        background:#fff !important;
        max-width:100%;
    }
    .budget-original-toolbar .vista-btn.active { background:#083CAE !important; color:#fff !important; }
    .budget-original-toolbar .vista-btn:not(.active) { background:transparent !important; color:#495057 !important; }
    .budget-original-toolbar button:disabled { opacity:.55; cursor:not-allowed !important; }
    .budget-filter-results { display:flex; flex-wrap:wrap; align-items:center; gap:12px; margin-bottom:12px; font-size:.84rem; color:#465b76; }
    .budget-filter-clear { border:0; background:transparent; color:#083CAE; text-decoration:underline; }
    @media (max-width:640px) {
        .budget-original-toolbar select, #buscador { min-width:0 !important; }
    }
    .budget-status { margin:0 0 14px; padding:10px 13px; border-radius:6px; background:#edf4ff; color:#062D8A; }
    .budget-status.is-error { background:#fff0ec; color:#8a2f10; }
    .project-budget table { min-width:700px; }
    #vistaPartidas table { min-width:1120px; }
    .project-budget td { vertical-align:middle; }
    .project-budget tbody tr:hover { background:#f5f8ff; }
    .budget-icon { border:0; background:transparent; color:#083CAE; min-width:30px; min-height:30px; border-radius:5px; }
    .budget-icon:hover, .budget-icon:focus-visible { background:#e5eeff; }
    #modalPartida input, #modalPartida select { color:#172943 !important; -webkit-text-fill-color:#172943 !important; background:white !important; }
</style>

<div class="min-h-screen bg-gray-50 text-gray-800 project-budget">
    <section class="content container-fluid py-3">
        <!-- Presupuesto de Proyecto -->
        <div class="semaforo card mt-2">
            <div class="semaforo card-header" style="background-color: #f4f6f9; border-bottom: 2px solid #083CAE; padding: 15px 20px;">
                <h2 style="color: #083CAE; font-weight: bold; margin: 0; font-size: 24px; text-align: center;">
                    Presupuesto de Proyecto
                </h2>
            </div>

            <div class="card-body p-3 p-md-4">
                <p id="presupuestoEstado" class="budget-status" role="status">Cargando proyectos…</p>
                <!-- 4 CUADROS DE RESUMEN -->
                <div class="budget-original-kpis">
                    <div class="budget-original-kpi">
                        <div class="custom-card" style="border: 2px solid #083CAE; border-radius: 10px; padding: 12px 20px; background-color: white; text-align: center;">
                            <div style="color: #6c757d; font-size: 14px; font-weight: 600; text-transform: uppercase;">Presupuesto Total</div>
                            <div style="color: #000000; font-size: 28px; font-weight: bold;" id="totalPresupuesto">—</div>
                        </div>
                    </div>

                    <div class="budget-original-kpi">
                        <div class="custom-card" style="border: 2px solid #083CAE; border-radius: 10px; padding: 12px 20px; background-color: white; text-align: center;">
                            <div style="color: #6c757d; font-size: 14px; font-weight: 600; text-transform: uppercase;">Avance valorizado</div>
                            <div style="color: #000000; font-size: 28px; font-weight: bold;" id="ejecutado">—</div>
                        </div>
                    </div>

                    <div class="budget-original-kpi">
                        <div class="custom-card" style="border: 2px solid #083CAE; border-radius: 10px; padding: 12px 20px; background-color: white; text-align: center;">
                            <div style="color: #6c757d; font-size: 14px; font-weight: 600; text-transform: uppercase;">Por Ejecutar</div>
                            <div style="color: #000000; font-size: 28px; font-weight: bold;" id="porEjecutar">—</div>
                        </div>
                    </div>

                    <div class="budget-original-kpi">
                        <div class="custom-card" style="border: 2px solid #083CAE; border-radius: 10px; padding: 12px 20px; background-color: white; text-align: center;">
                            <div style="color: #6c757d; font-size: 14px; font-weight: 600; text-transform: uppercase;">Avance Global</div>
                            <div style="color: #000000; font-size: 28px; font-weight: bold;" id="avanceGlobal">—</div>
                        </div>
                    </div>
                </div>

                <!-- Barra de herramientas -->
                <div class="budget-original-toolbar" style="display: flex; justify-content: space-between; align-items: center; gap: 10px; margin-bottom: 15px; flex-wrap: wrap;">
                    <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                        <select id="selectorProyecto" aria-label="Proyecto" disabled style="padding: 8px 12px; border: 1px solid #ced4da; border-radius: 4px; font-size: 14px; min-width: 350px;">
                            <option value="">Cargando proyectos...</option>
                        </select>

                        <div style="display: flex; align-items: center; gap: 8px;" id="grupoAgrupacion">
                            <div id="grupoColumnas" style="display: flex; gap: 5px; flex-wrap: wrap;"></div>
                        </div>
                    </div>

                    <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                        <div>
                            <select id="selectorSeccion" aria-label="Sección" disabled style="padding: 8px 12px; border: 1px solid #ced4da; border-radius: 4px; font-size: 14px; min-width: 200px;">
                                <option value="">Todas las secciones</option>
                            </select>
                        </div>

                        <div style="display: flex; gap: 5px; background-color: #e9ecef; padding: 4px; border-radius: 8px;">
                            <button type="button" class="vista-btn active" data-vista="proyecto" aria-pressed="true" disabled style="padding: 6px 12px; background-color: #083CAE; color: white; border: none; border-radius: 6px; cursor: pointer; font-size: 13px;">
                                <i class="fas fa-building"></i> Por Proyecto
                            </button>
                            <button type="button" class="vista-btn" data-vista="partidas" aria-pressed="false" disabled style="padding: 6px 12px; background-color: transparent; color: #495057; border: none; border-radius: 6px; cursor: pointer; font-size: 13px;">
                                <i class="fas fa-list"></i> Por Partidas
                            </button>
                        </div>

                        <div>
                            <button type="button" id="btnAgregar" aria-label="Agregar partida" disabled style="background-color: white; border: 1px solid #083CAE; border-radius: 4px; width: 36px; height: 36px; cursor: pointer; color: #083CAE;" title="Agregar Partida">
                                <i class="fas fa-plus"></i>
                            </button>
                        </div>

                        <div>
                            <button type="button" id="btnExcel" disabled style="background-color: white; border: 1px solid #083CAE; border-radius: 4px; padding: 8px 12px; cursor: pointer; display: flex; align-items: center; gap: 5px; color: #083CAE;" title="Exportar a Excel">
                                <i class="fas fa-file-excel"></i> Excel
                            </button>
                        </div>

                        <div style="position: relative;">
                            <i class="fas fa-search" style="position: absolute; left: 10px; top: 50%; transform: translateY(-50%); color: #083CAE;"></i>
                            <input type="search" id="buscador" aria-label="Buscar partida por código o nombre" disabled placeholder="Buscar partida..." style="padding: 8px 8px 8px 35px; border: 1px solid #083CAE; border-radius: 4px; font-size: 14px; width: 200px;">
                        </div>
                    </div>
                </div>

                <div class="budget-filter-results">
                    <span id="presupuestoResultados" role="status"></span>
                    <button type="button" id="limpiarFiltrosPresupuesto" class="budget-filter-clear" hidden>Limpiar filtros</button>
                    <button type="button" id="exportarPresupuestoFiltrado" class="budget-filter-clear" hidden>Exportar partidas filtradas</button>
                </div>

                <!-- Info Proyecto -->
                <div id="infoProyecto" style="background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%); border: 1px solid #dee2e6; border-radius: 12px; padding: 20px; margin-bottom: 20px;">
                    <div class="budget-info-grid">
                        <div>
                            <div style="color: #6c757d; font-size: 12px;">Proyecto</div>
                            <div style="font-weight: 600; color: #083CAE; font-size: 18px;" id="proyectoNombre">-</div>
                            <div style="font-size: 13px; color: #495057;" id="proyectoTipo">-</div>
                        </div>
                        <div>
                            <div style="color: #6c757d; font-size: 12px;">Cliente</div>
                            <div style="font-weight: 500;" id="proyectoCliente">-</div>
                            <div style="font-size: 12px; color: #6c757d;" id="proyectoClienteRFC">-</div>
                        </div>
                        <div>
                            <div style="color: #6c757d; font-size: 12px;">Fechas</div>
                            <div style="font-weight: 500;" id="proyectoFechas">-</div>
                            <div style="font-size: 12px; color: #6c757d;" id="proyectoDuracion"></div>
                        </div>
                        <div>
                            <div style="color: #6c757d; font-size: 12px;">Ubicación</div>
                            <div style="font-weight: 500;" id="proyectoUbicacion">-</div>
                        </div>
                    </div>
                </div>

                <!-- Loading Spinner -->
                <div id="loadingSpinner" style="text-align: center; padding: 40px; display: none;">
                    <i class="fas fa-spinner fa-spin" style="font-size: 48px; color: #083CAE;"></i>
                    <p style="margin-top: 10px; color: #6c757d;">Cargando datos...</p>
                </div>

                <!-- Mensaje Sin Datos -->
                <div id="sinDatosMensaje" style="text-align: center; padding: 40px; background-color: #f8f9fa; border: 1px dashed #dee2e6; border-radius: 8px; display: none;">
                    <i class="fas fa-calculator" style="font-size: 48px; color: #ced4da;"></i>
                    <h3 style="color: #6c757d;">Sin datos</h3>
                    <p style="color: #adb5bd;">No hay partidas para mostrar</p>
                </div>

                <!-- VISTA POR PROYECTO -->
                <div id="vistaProyecto" class="vista-content active" style="display:none;">
                    <div class="budget-chart-grid">
                        <div style="background-color: white; border: 1px solid #dee2e6; border-radius: 12px; padding: 20px;">
                            <h4 style="color: #083CAE; margin-bottom: 15px;"><i class="fas fa-chart-pie"></i> Distribución por Categoría</h4>
                            <div id="distribucionCategorias"></div>
                        </div>
                        <div style="background-color: white; border: 1px solid #dee2e6; border-radius: 12px; padding: 20px;">
                            <h4 style="color: #083CAE; margin-bottom: 15px;"><i class="fas fa-chart-line"></i> Avance por Categoría</h4>
                            <div id="avanceCategorias"></div>
                        </div>
                        <div style="background-color: white; border: 1px solid #dee2e6; border-radius: 12px; padding: 20px;">
                            <h4 style="color: #083CAE; margin-bottom: 15px;"><i class="fas fa-chart-bar"></i> Métricas Clave</h4>
                            <div id="metricasClave"></div>
                        </div>
                    </div>

                    <div style="background-color: white; border: 1px solid #e0e0e0; border-radius: 12px; overflow-x: auto; box-shadow: 0 2px 8px rgba(0,0,0,0.05);">
                        <div style="background-color: #083CAE; padding: 16px 24px;">
                            <h5 style="margin: 0; color: white; font-weight: 600;">
                                <i class="fas fa-chart-simple" style="margin-right: 8px;"></i> 
                                Resumen por Secciones
                                <span style="font-size: 12px; font-weight: normal; opacity: 0.9; margin-left: 10px;">Haz clic en cualquier fila para ver los detalles</span>
                            </h5>
                        </div>
                        <div style="overflow-x: auto;">
                            <table id="tablaResumenSecciones" style="width: 100%; font-size: 13px; border-collapse: collapse; min-width: 800px; table-layout: fixed;">
                                <colgroup>
                                    <col style="width: 40px;">
                                    <col style="width: 22%;">
                                    <col style="width: 13%;">
                                    <col style="width: 13%;">
                                    <col style="width: 13%;">
                                    <col style="width: 13%;">
                                    <col style="width: 10%;">
                                </colgroup>
                                <thead style="position: sticky; top: 0; z-index: 10;">
                                    <tr style="background-color: #083CAE; color: white;">
                                        <th style="width: 40px; padding: 14px 12px; text-align: center; font-weight: 600;"></th>
                                        <th style="padding: 14px 12px; text-align: left; font-weight: 600;">Sección</th>
                                        <th style="padding: 14px 12px; text-align: right; font-weight: 600;">Presupuesto</th>
                                        <th style="padding: 14px 12px; text-align: right; font-weight: 600;">Ejecutado</th>
                                        <th style="padding: 14px 12px; text-align: right; font-weight: 600;">Pendiente</th>
                                        <th style="padding: 14px 12px; text-align: center; font-weight: 600;">Avance</th>
                                        <th style="padding: 14px 12px; text-align: center; font-weight: 600;">Partidas</th>
                                    </tr>
                                </thead>
                                <tbody id="resumenSeccionesBody"></tbody>
                                <tfoot id="resumenSeccionesFoot" style="background-color: #f8f9fc; border-top: 2px solid #e0e0e0;"></tfoot>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- VISTA POR PARTIDAS -->
                <div id="vistaPartidas" class="vista-content" style="display: none;">
                    <div class="table-responsive" style="border: 1px solid #dee2e6; border-radius: 12px; max-height: 600px; overflow-y: auto;">
                        <div id="arbolPresupuesto" class="budget-tree"></div>
                        <table class="table table-bordered" style="width: 100%; font-size: 12px;">
                            <thead style="position: sticky; top: 0; background-color: #083CAE; color: white;">
                                <tr>
                                    <th>Sección</th>
                                    <th>Código</th>
                                    <th>Partida</th>
                                    <th>Categoría</th>
                                    <th>Unidad</th>
                                    <th>Cantidad Presupuestada</th>
                                    <th>Cantidad Ejecutada</th>
                                    <th>P.U.</th>
                                    <th>Importe</th>
                                    <th>Avance valorizado</th>
                                    <th>Egresos aplicados</th>
                                    <th>Pendiente</th>
                                    <th>% Avance</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody id="tablaBodyPartidas"></tbody>
                            <tfoot id="tablaFootPartidas" style="background-color: #e9ecef; font-weight: bold;"></tfoot>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<!-- Modal para Partida -->
<div id="modalPartida" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; align-items: center; justify-content: center;">
    <div style="background: white; border-radius: 8px; width: 90%; max-width: 800px; max-height: 90vh; overflow-y: auto;">
        <div style="padding: 20px; border-bottom: 1px solid #dee2e6;">
            <h3 style="margin: 0; color: #083CAE;"><span id="modalTitulo">Agregar Partida</span></h3>
            <p id="presupuestoModalEstado" class="budget-status is-error" role="alert" hidden></p>
        </div>
        <div style="padding: 20px;">
            <input type="hidden" id="modalPartidaId">
            <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 15px; margin-bottom: 15px;">
                <div><label for="modalSeccion">Partida</label><input type="text" id="modalSeccion" class="form-control" style="width:100%; padding:8px; border:1px solid #ced4da; border-radius:4px;"></div>
                <div><label>Código *</label><input type="text" id="modalCodigo" class="form-control" style="width:100%; padding:8px; border:1px solid #ced4da; border-radius:4px;"></div>
                <div><label>Categoría *</label>
                    <select id="modalCategoria" style="width:100%; padding:8px; border:1px solid #ced4da; border-radius:4px;">
                        <option value="materiales">Materiales</option>
                        <option value="mano_obra">Mano de Obra</option>
                        <option value="maquinaria">Maquinaria</option>
                        <option value="subcontratos">Subcontratos</option>
                        <option value="indirectos">Indirectos</option>
                    </select>
                </div>
            </div>
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px; margin-bottom:15px;">
                <div><label for="modalFrente">Frente (opcional)</label><input id="modalFrente" type="text" maxlength="100" class="form-control" style="width:100%"></div>
                <div><label for="modalSubpartida">Subpartida (opcional)</label><input id="modalSubpartida" type="text" maxlength="100" class="form-control" style="width:100%"></div>
            </div>
            <div style="margin-bottom:15px"><label>Descripción *</label><input type="text" id="modalNombre" style="width:100%; padding:8px; border:1px solid #ced4da; border-radius:4px;"></div>
            <div style="display:grid; grid-template-columns:1fr 1fr 1fr 1fr; gap:15px; margin-bottom:15px">
                <div>
                    <label>Unidad *</label>
                    {{-- ✅ TICKET #3: ahora es un select, no un input libre --}}
                    <select id="modalUnidad" style="width:100%; padding:8px; border:1px solid #ced4da; border-radius:4px;">
                        <option value="">Cargando unidades...</option>
                    </select>
                </div>
                <div><label>Cantidad</label><input type="number" id="modalCantidad" step="0.01" style="width:100%; padding:8px; border:1px solid #ced4da; border-radius:4px;"></div>
                <div><label>Precio Unitario</label><input type="number" id="modalPrecioUnitario" step="0.01" style="width:100%; padding:8px; border:1px solid #ced4da; border-radius:4px;"></div>
                <div><label>Importe</label><div id="modalImporte" style="background:#f8f9fa; padding:8px; border:1px solid #ced4da; border-radius:4px;">$0.00</div></div>
            </div>
        </div>
        <div style="padding:20px; border-top:1px solid #dee2e6; text-align:right">
            <button id="btnCancelarModal" style="padding:8px 20px; background:white; border:1px solid #6c757d; border-radius:4px; margin-right:10px; cursor:pointer;">Cancelar</button>
            <button id="btnGuardarModal" style="padding:8px 20px; background:#083CAE; color:white; border:none; border-radius:4px; cursor:pointer;">Guardar</button>
        </div>
    </div>
</div>

<style>
    .custom-card { transition: transform 0.2s; }
    .custom-card:hover { transform: translateY(-3px); box-shadow: 0 8px 16px rgba(8,60,174,0.15); }
    
    .badge-categoria { font-size: 11px; padding: 4px 8px; border-radius: 4px; display: inline-block; }
    .badge-materiales { background: #cce5ff; color: #0d6efd; }
    .badge-mano_obra { background: #d4edda; color: #155724; }
    .badge-maquinaria { background: #fff3cd; color: #856404; }
    .badge-subcontratos { background: #f8d7da; color: #721c24; }
    .badge-indirectos { background: #e9ecef; color: #495057; }
    
    .progress-mini { width: 60px; height: 6px; background: #e9ecef; border-radius: 3px; display: inline-block; margin-right: 5px; }
    .progress-mini-fill { height: 100%; border-radius: 3px; }
    .progress-mini-fill.success { background: #28a745; }
    .progress-mini-fill.warning { background: #ff8c00; }
    .progress-mini-fill.danger { background: #dc3545; }
    
    .vista-btn { transition: all 0.3s; cursor: pointer; }
    .vista-btn.active { background-color: #083CAE !important; color: white !important; }
    
    .budget-tree { margin-bottom: 16px; }
    .budget-tree details details, .budget-tree ul { margin-left: 20px; }
    .budget-tree summary { cursor: pointer; padding: 4px 0; }
    .fila-seccion { cursor: pointer; transition: all 0.2s ease; border-bottom: 1px solid #f0f0f0; }
    .fila-seccion:hover { background-color: #e8f0fe !important; }
    .fila-seccion.expandida { background-color: #e8f0fe !important; border-left: 3px solid #083CAE; }
    .fila-seccion td { padding: 12px 8px; vertical-align: middle; }
    .fila-seccion.filtro-oculta { display: none; }
    
    .texto-ejecutado { color: #00A86B !important; font-weight: 600 !important; }
    .texto-pendiente { color: #FF6B00 !important; font-weight: 600 !important; }
    
    .fila-mini-header {
        background-color: #2378e1 !important;
        color: white !important;
        font-weight: 600 !important;
        font-size: 11px !important;
    }
    .fila-mini-header td {
        background-color: #2378e1 !important;
        color: white !important;
        font-weight: 600;
        font-size: 11px;
        padding: 8px 6px;
        text-align: center;
        white-space: nowrap;
    }
    .fila-mini-header td.col-izq { padding-left: 40px; text-align: left; }
    .fila-mini-header.filtro-oculta { display: none; }
    
    .fila-partida-expandida { background-color: #ffffff; border-bottom: 1px solid #f0f0f0; }
    .fila-partida-expandida:hover { background-color: #f8f9fc !important; }
    .fila-partida-expandida td {
        padding: 10px 6px;
        vertical-align: middle;
        font-size: 12px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .fila-partida-expandida td.col-izq { padding-left: 40px; }
    .fila-partida-expandida.filtro-oculta { display: none; }
    .fila-partida-expandida .cell-wrap {
        display: flex;
        flex-direction: column;
        gap: 2px;
        line-height: 1.2;
    }
    .fila-partida-expandida .cell-wrap .sub {
        font-size: 10px;
        color: #6c757d;
    }
    
    .fila-partida { background-color: #ffffff; border-bottom: 1px solid #f0f0f0; }
    .fila-partida:hover { background-color: #f8f9fc !important; }
    .fila-partida td { padding: 10px 6px; vertical-align: middle; font-size: 12px; }
    .fila-partida.filtro-oculta { display: none; }
    
    .icono-expandir { transition: transform 0.2s ease; display: inline-block; color: #083CAE; font-size: 12px; }
    .icono-expandir.rotado { transform: rotate(90deg); }
    
    .badge-partidas { display: inline-block; background-color: #e9ecef; color: #495057; padding: 4px 8px; border-radius: 20px; font-size: 11px; font-weight: 600; }
    .texto-avance { font-weight: 600; font-size: 12px; }
    
    @media (max-width: 768px) { 
        select, input, button { width:100% !important; } 
        .fila-partida-expandida td { padding: 6px 3px; font-size: 10px; }
        .fila-mini-header td { font-size: 9px; padding: 5px 3px; }
        .badge-categoria { font-size: 9px; padding: 2px 5px; }
        table { min-width: 700px; }
    }
</style>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
<meta name="csrf-token" content="{{ csrf_token() }}">

<script>
document.addEventListener('DOMContentLoaded', function() {
    let currentProjectId = null;
    let seccionesExpandidas = new Set();
    let proyectosList = [];
    let partidasPorSeccion = Object.create(null);
    let unidadesCatalogo = Object.create(null); // ✅ TICKET #3: cache del catálogo de unidades
    
    // ✅ NUEVO: estado de los filtros
    let filtroSeccion = '';
    let filtroBusqueda = '';

    const money = new Intl.NumberFormat('es-MX', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const byId = id => document.getElementById(id);
    const escapeText = value => String(value ?? '').replace(/[&<>"']/g, char => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    })[char]);

    function formatCurrencyFull(amount) {
        return amount === null || amount === undefined || !Number.isFinite(Number(amount)) ? '—' : '$' + money.format(Number(amount));
    }

    function status(message, error = false) {
        const inModal = error && byId('modalPartida').style.display === 'flex';
        const element = byId(inModal ? 'presupuestoModalEstado' : 'presupuestoEstado');
        element.hidden = !message;
        element.textContent = message;
        element.classList.toggle('is-error', error);
    }

    async function json(url, options = {}) {
        const response = await fetch(url, { ...options, headers: { Accept: 'application/json', ...options.headers } });
        const data = await response.json();
        if (!response.ok || !data.success) {
            const fields = Object.values(data.errors || {}).flat();
            throw new Error(fields[0] || 'No se pudo completar la consulta.');
        }
        return data;
    }

    function selectView(view) {
        document.querySelectorAll('.vista-btn').forEach(button => {
            const selected = button.dataset.vista === view;
            button.classList.toggle('active', selected);
            button.setAttribute('aria-pressed', selected);
        });
        byId('vistaProyecto').style.display = view === 'proyecto' ? 'block' : 'none';
        byId('vistaPartidas').style.display = view === 'partidas' ? 'block' : 'none';
        aplicarFiltros();
    }

    async function loadProject(id) {
        currentProjectId = id;
        partidasPorSeccion = Object.create(null);
        seccionesExpandidas.clear();
        const selector = byId('selectorProyecto');
        selector.disabled = true;
        const controls = [byId('selectorSeccion'), byId('buscador'), byId('btnAgregar'), byId('btnExcel'), ...document.querySelectorAll('.vista-btn')];
        controls.forEach(control => { control.disabled = true; });
        byId('vistaProyecto').style.display = 'none';
        byId('vistaPartidas').style.display = 'none';
        byId('infoProyecto').hidden = true;
        byId('sinDatosMensaje').style.display = 'none';
        ['totalPresupuesto', 'ejecutado', 'porEjecutar', 'avanceGlobal'].forEach(key => { byId(key).textContent = '—'; });
        if (!id) {
            status('Selecciona un proyecto para consultar su presupuesto.');
            selector.disabled = false;
            return;
        }
        status('Cargando presupuesto…');
        try {
            await Promise.all([cargarPresupuesto(id), renderResumenSecciones(), cargarPartidas(id)]);
            controls.forEach(control => { control.disabled = false; });
            byId('infoProyecto').hidden = false;
            status('');
            selectView(document.querySelector('.vista-btn.active')?.dataset.vista || 'proyecto');
        } catch (error) {
            status(error.message || 'No se pudo cargar el presupuesto.', true);
        } finally {
            selector.disabled = false;
        }
    }

    // ✅ TICKET #1: fallback seguro por si el backend no envía 'categoria' raw
    function getCategoriaBadge(categoria, categoriaNombre) {
        const classes = { 
            materiales:'badge-materiales', 
            mano_obra:'badge-mano_obra', 
            maquinaria:'badge-maquinaria', 
            subcontratos:'badge-subcontratos', 
            indirectos:'badge-indirectos' 
        };
        const labels = { 
            materiales:'Materiales', 
            mano_obra:'Mano Obra', 
            maquinaria:'Maquinaria', 
            subcontratos:'Subcontratos', 
            indirectos:'Indirectos' 
        };
        
        let key = categoria;
        if (!key && categoriaNombre) {
            const mapNombre = {
                'Materiales': 'materiales',
                'Mano de Obra': 'mano_obra',
                'Mano Obra': 'mano_obra',
                'Maquinaria': 'maquinaria',
                'Subcontratos': 'subcontratos',
                'Gastos Indirectos': 'indirectos',
                'Indirectos': 'indirectos'
            };
            key = mapNombre[categoriaNombre] || '';
        }
        if (!key) {
            return `<span class="badge-categoria badge-indirectos">-</span>`;
        }
        return `<span class="badge-categoria ${classes[key] || ''}">${escapeText(labels[key] || categoriaNombre || key)}</span>`;
    }
    
    function getProgressClass(avance) {
        if (avance >= 75) return 'success';
        if (avance >= 50) return 'warning';
        return 'danger';
    }

    // ✅ TICKET #3: obtener etiqueta de unidad legible
    function getUnidadLabel(unidad, unidadLabel) {
        if (unidadLabel) return unidadLabel;
        if (unidadesCatalogo[unidad]) return unidadesCatalogo[unidad];
        return unidad || '-';
    }

    // ✅ TICKET #3: cargar catálogo de unidades y poblar el select
    async function cargarUnidades() {
        try {
            const response = await fetch('/api/unidades', {
                headers: { 'Accept': 'application/json' }
            });
            const result = await response.json();
            const select = document.getElementById('modalUnidad');
            if (result.success && Array.isArray(result.data)) {
                unidadesCatalogo = Object.create(null);
                let options = '<option value="">Seleccione...</option>';
                result.data.forEach(u => {
                    unidadesCatalogo[u.value] = u.label;
                    options += `<option value="${escapeText(u.value)}">${escapeText(u.label)}</option>`;
                });
                select.innerHTML = options;
            } else {
                select.innerHTML = '<option value="">Error cargando unidades</option>';
            }
        } catch (error) {
            console.error('Error cargando unidades:', error);
            document.getElementById('modalUnidad').innerHTML = '<option value="">Error cargando unidades</option>';
        }
    }

    // Cargar proyectos
    async function cargarProyectos() {
        try {
            const data = await json('/api/proyectos');
            proyectosList = data.data || [];
            const select = document.getElementById('selectorProyecto');
            select.innerHTML = '<option value="">Seleccionar proyecto...</option>';
            proyectosList.forEach(p => {
                select.add(new Option(p.codigo + ' - ' + p.nombre, p.id));
            });
            if (proyectosList.length > 0) {
                // ?proyecto=ID (p. ej. desde el alta de proyecto o una tarea) abre ese proyecto
                const pedido = new URLSearchParams(location.search).get('proyecto');
                const inicial = proyectosList.find(p => String(p.id) === pedido) || proyectosList[0];
                select.value = inicial.id;
                await loadProject(String(inicial.id));
            } else {
                status('No hay proyectos activos disponibles.');
            }
        } catch (error) {
            status('No se pudieron cargar los proyectos.', true);
        }
    }

    // Cargar presupuesto
    async function cargarPresupuesto(proyectoId) {
        try {
            const result = await json(`/api/proyectos/${proyectoId}/presupuesto`);
            if (result.success) {
                const p = result.proyecto;
                document.getElementById('totalPresupuesto').textContent = formatCurrencyFull(p.presupuesto_total);
                document.getElementById('ejecutado').textContent = formatCurrencyFull(p.ejecutado_total);
                document.getElementById('porEjecutar').textContent = formatCurrencyFull(p.pendiente_total);
                document.getElementById('avanceGlobal').textContent = p.avance_global + '%';
                
                document.getElementById('proyectoNombre').textContent = p.nombre;
                document.getElementById('proyectoTipo').textContent = p.tipo_proyecto || '-';
                document.getElementById('proyectoCliente').textContent = p.cliente_nombre || '-';
                document.getElementById('proyectoClienteRFC').textContent = p.cliente_rfc || '-';
                document.getElementById('proyectoFechas').textContent = (p.fecha_inicio || '-') + ' - ' + (p.fecha_fin || '-');
                document.getElementById('proyectoUbicacion').textContent = p.ubicacion || '-';
                
                const cats = result.categorias;
                let distHtml = '';
                let avanceHtml = '';
                let colores = { materiales:'#2378e1', mano_obra:'#28a745', maquinaria:'#ff8c00', subcontratos:'#17a2b8', indirectos:'#6c757d' };
                for (let [key, data] of Object.entries(cats)) {
                    let pct = data.presupuesto > 0 ? (data.presupuesto / p.presupuesto_total * 100).toFixed(1) : 0;
                    distHtml += `<div style="margin-bottom:10px"><div style="display:flex; justify-content:space-between"><span>${escapeText(data.nombre)}</span><span>${formatCurrencyFull(data.presupuesto)} (${pct}%)</span></div>
                        <div style="width:100%; height:8px; background:#e9ecef; border-radius:4px"><div style="width:${pct}%; height:8px; background:${colores[key]}; border-radius:4px"></div></div></div>`;
                    avanceHtml += `<div style="margin-bottom:10px"><div style="display:flex; justify-content:space-between"><span>${escapeText(data.nombre)}</span><span>${data.avance}%</span></div>
                        <div style="width:100%; height:8px; background:#e9ecef; border-radius:4px"><div style="width:${data.avance}%; height:8px; background:${data.avance>=75?'#28a745':'#ff8c00'}; border-radius:4px"></div></div></div>`;
                }
                document.getElementById('distribucionCategorias').innerHTML = distHtml;
                document.getElementById('avanceCategorias').innerHTML = avanceHtml;
                
                document.getElementById('metricasClave').innerHTML = `
                    <div><div style="color:#6c757d; font-size:12px">Presupuesto Total</div><div style="font-size:22px; font-weight:700; color:#083CAE">${formatCurrencyFull(p.presupuesto_total)}</div></div>
                    <div style="margin-top:15px"><div style="color:#6c757d; font-size:12px">Partidas Activas</div><div style="font-size:22px; font-weight:700; color:#083CAE">${p.partidas_activas || 0}</div></div>
                    <div style="margin-top:15px"><div style="color:#6c757d; font-size:12px">Ejecutado vs Presupuesto</div><div style="font-size:22px; font-weight:700; color:${p.avance_global >= 75 ? '#00A86B' : (p.avance_global >= 50 ? '#FF6B00' : '#dc3545')}">${p.avance_global}%</div></div>
                    <div style="margin-top:15px"><div style="color:#6c757d;font-size:12px">Egresos aplicados a partidas</div><div style="font-size:22px;font-weight:700;color:#083CAE">${formatCurrencyFull(p.costo_incurrido)}</div></div>`;
            }
        } catch (error) {
            throw error;
        }
    }

    // Cargar partidas de una sección
    async function cargarPartidasDeSeccion(seccion) {
        if (partidasPorSeccion[seccion]) {
            return partidasPorSeccion[seccion];
        }
        
        try {
            const response = await fetch(`/api/proyectos/${currentProjectId}/partidas-por-seccion/${encodeURIComponent(seccion)}`);
            const result = await response.json();
            if (result.success) {
                partidasPorSeccion[seccion] = result.data;
                return result.data;
            }
            return [];
        } catch (error) {
            console.error(`Error cargando partidas de sección ${escapeText(seccion)}:`, error);
            return [];
        }
    }

    // Toggle sección
    window.toggleSeccion = async function(seccion) {
        if (seccionesExpandidas.has(seccion)) {
            seccionesExpandidas.delete(seccion);
        } else {
            seccionesExpandidas.add(seccion);
            await cargarPartidasDeSeccion(seccion);
        }
        await renderResumenSecciones();
    };

    // ============================================================
    // ✅ NUEVO: FILTROS (sección + buscador)
    // ============================================================

    // Poblar el selector de secciones con las secciones reales
    function poblarSelectorSecciones(secciones) {
        const select = document.getElementById('selectorSeccion');
        const valorPrevio = select.value;
        select.replaceChildren(new Option('Todas las secciones', ''));
        secciones.sort().forEach(section => select.add(new Option(section, section)));
        // Conservar la selección previa si aún existe
        if (Array.from(select.options).some(o => o.value === valorPrevio)) {
            select.value = valorPrevio;
        } else {
            select.value = '';
            filtroSeccion = '';
        }
    }

    // Aplicar filtros según la vista activa
    function aplicarFiltros() {
        const partidas = document.querySelector('.vista-btn.active')?.dataset.vista === 'partidas';
        if (partidas) filtrarTablaPartidas();
        else filtrarTablaSecciones();

        const filtered = Boolean(filtroSeccion || filtroBusqueda);
        byId('limpiarFiltrosPresupuesto').hidden = !filtered;
        byId('exportarPresupuestoFiltrado').hidden = !filtered;
        const rows = [...document.querySelectorAll('#tablaBodyPartidas tr')].filter(row => row.cells.length > 1);
        const visible = rows.filter(row => {
            const [section, code, name] = [...row.cells].map(cell => cell.textContent.trim());
            return (!filtroSeccion || section === filtroSeccion)
                && (!filtroBusqueda || [code, name].some(value => value.toLowerCase().includes(filtroBusqueda)));
        }).length;
        byId('presupuestoResultados').textContent = currentProjectId
            ? `${visible} de ${rows.length} partidas`
            : '';
    }

    // Filtrar la tabla de resumen por secciones
    function filtrarTablaSecciones() {
        const body = document.getElementById('resumenSeccionesBody');
        if (!body) return;

        const filas = body.querySelectorAll('tr');
        filas.forEach(fila => {
            // Las filas de detalle (mini-header y partidas expandidas) se ocultan
            // si la sección padre está oculta; se manejan más abajo.
            if (fila.classList.contains('fila-seccion')) {
                const nombreSeccion = fila.querySelector('td:nth-child(2)')?.textContent.trim() || '';
                const textoFila = fila.textContent.toLowerCase();
                const pasaSeccion = !filtroSeccion || nombreSeccion === filtroSeccion;
                const pasaBusqueda = !filtroBusqueda || textoFila.includes(filtroBusqueda);
                fila.classList.toggle('filtro-oculta', !(pasaSeccion && pasaBusqueda));
            } else if (fila.classList.contains('fila-mini-header')) {
                // El mini-header se oculta si la sección padre está oculta
                const seccionPadre = fila.dataset.seccionPadre;
                const padre = body.querySelector(`.fila-seccion[data-seccion="${CSS.escape(seccionPadre)}"]`);
                const padreOculto = padre && padre.classList.contains('filtro-oculta');
                fila.classList.toggle('filtro-oculta', padreOculto);
            } else if (fila.classList.contains('fila-partida-expandida')) {
                // Partida: se oculta si la sección padre está oculta O si no coincide con la búsqueda
                const seccionPadre = fila.dataset.seccionPadre;
                const padre = body.querySelector(`.fila-seccion[data-seccion="${CSS.escape(seccionPadre)}"]`);
                const padreOculto = padre && padre.classList.contains('filtro-oculta');
                const textoFila = fila.textContent.toLowerCase();
                const pasaBusqueda = !filtroBusqueda || textoFila.includes(filtroBusqueda);
                fila.classList.toggle('filtro-oculta', padreOculto || !pasaBusqueda);
            }
        });
    }

    // Filtrar la tabla de partidas (vista detalle)
    function filtrarTablaPartidas() {
        const tbody = document.getElementById('tablaBodyPartidas');
        if (!tbody) return;

        const filas = tbody.querySelectorAll('tr');
        let visibles = 0;
        filas.forEach(fila => {
            const celdas = fila.querySelectorAll('td');
            if (celdas.length < 3) return; // fila "No hay partidas"

            const seccion = celdas[0].textContent.trim();
            const codigo  = celdas[1].textContent.trim().toLowerCase();
            const nombre  = celdas[2].textContent.trim().toLowerCase();
            const textoFila = fila.textContent.toLowerCase();

            const pasaSeccion  = !filtroSeccion || seccion === filtroSeccion;
            const pasaBusqueda = !filtroBusqueda
                || codigo.includes(filtroBusqueda)
                || nombre.includes(filtroBusqueda);

            const visible = pasaSeccion && pasaBusqueda;
            fila.classList.toggle('filtro-oculta', !visible);
            if (visible) visibles++;
        });

        // Mostrar mensaje si todos están filtrados
        let mensaje = document.getElementById('filtroSinResultados');
        if (!mensaje) {
            mensaje = document.createElement('div');
            mensaje.id = 'filtroSinResultados';
            mensaje.style.cssText = 'text-align:center;padding:20px;color:#6c757d;font-style:italic;display:none;';
            mensaje.textContent = 'No hay partidas que coincidan con el filtro.';
            tbody.parentElement.appendChild(mensaje);
        }
        mensaje.style.display = (visibles === 0 && filas.length > 0) ? 'block' : 'none';
    }

    // ============================================================
    // Render resumen secciones
    // ============================================================
    async function renderResumenSecciones() {
        try {
            const result = await json(`/api/proyectos/${currentProjectId}/resumen-seccion`);
            
            if (result.success) {
                let html = '';
                let totalPresupuesto = 0, totalEjecutado = 0, totalPartidasCount = 0;
                
                for (let [seccion, data] of Object.entries(result.data)) {
                    totalPresupuesto += data.presupuesto;
                    totalEjecutado += data.ejecutado;
                    totalPartidasCount += data.partidas;
                    
                    const progressClass = data.avance >= 75 ? 'success' : (data.avance >= 50 ? 'warning' : 'danger');
                    const estaExpandida = seccionesExpandidas.has(seccion);
                    
                    html += `
                        <tr class="fila-seccion ${estaExpandida ? 'expandida' : ''}" data-seccion="${escapeText(seccion)}">
                            <td style="text-align:center;"><button type="button" class="budget-icon" data-budget-section aria-expanded="${estaExpandida}" aria-label="Ver partidas de ${escapeText(seccion)}"><i class="fas fa-chevron-right icono-expandir ${estaExpandida ? 'rotado' : ''}" aria-hidden="true"></i></button></td>
                            <td style="font-weight: 600; color: #2c3e50;">${escapeText(seccion)}</td>
                            <td style="text-align: right; font-weight: 500;">${formatCurrencyFull(data.presupuesto)}</td>
                            <td style="text-align: right; color: #00A86B; font-weight: 600;">${formatCurrencyFull(data.ejecutado)}</td>
                            <td style="text-align: right; color: #FF6B00; font-weight: 600;">${formatCurrencyFull(data.pendiente)}</td>
                            <td style="text-align: center;">
                                <div style="display: flex; align-items: center; justify-content: center; gap: 8px;">
                                    <div class="progress-mini"><div class="progress-mini-fill ${progressClass}" style="width: ${data.avance}%"></div></div>
                                    <span class="texto-avance" style="color: ${progressClass === 'success' ? '#00A86B' : (progressClass === 'warning' ? '#FF6B00' : '#dc3545')};">${data.avance}%</span>
                                </div>
                            </td>
                            <td style="text-align: center;"><span class="badge-partidas">${data.partidas}</span></td>
                        </tr>
                    `;
                    
                    if (estaExpandida && partidasPorSeccion[seccion] && partidasPorSeccion[seccion].length > 0) {
                        // Mini-header con 7 columnas + atributo data-seccion-padre
                        html += `
                            <tr class="fila-mini-header" data-seccion-padre="${escapeText(seccion)}">
                                <td colspan="2" class="col-izq">Código / Partida</td>
                                <td>Categoría</td>
                                <td>Unidad</td>
                                <td>Cantidad / P.U.</td>
                                <td>Importe / Ejecutado</td>
                                <td>Avance / Acciones</td>
                            </tr>
                        `;
                        
                        const partidas = partidasPorSeccion[seccion];
                        partidas.forEach(partida => {
                            const progressClassPartida = partida.avance >= 75 ? 'success' : (partida.avance >= 50 ? 'warning' : 'danger');
                            const unidadLabel = getUnidadLabel(partida.unidad, partida.unidad_label);
                            const categoriaBadge = getCategoriaBadge(partida.categoria, partida.categoria_nombre);
                            
                            html += `
                                <tr class="fila-partida-expandida" data-seccion-padre="${escapeText(seccion)}">
                                    <td colspan="2" class="col-izq">
                                        <div class="cell-wrap">
                                            <span><code style="background: #f5f5f5; padding: 2px 6px; border-radius: 4px;">${escapeText(partida.codigo)}</code> <strong>${escapeText(partida.nombre)}</strong></span>
                                        </div>
                                    </td>
                                    <td style="text-align: center;">${categoriaBadge}</td>
                                    <td style="text-align: center;">${escapeText(unidadLabel)}</td>
                                    <td style="text-align: right;">
                                        <div class="cell-wrap">
                                            <span>${parseFloat(partida.cantidad).toFixed(2)}</span>
                                            <span class="sub">${formatCurrencyFull(partida.precio_unitario)}</span>
                                        </div>
                                    </td>
                                    <td style="text-align: right;">
                                        <div class="cell-wrap">
                                            <span style="font-weight: 600; color: #083CAE;">${formatCurrencyFull(partida.importe)}</span>
                                            <span class="sub" style="color: #00A86B;">Ejec: ${formatCurrencyFull(partida.ejecutado)}</span>
                                        </div>
                                    </td>
                                    <td style="text-align: center;">
                                        <div style="display: flex; flex-direction: column; align-items: center; gap: 4px;">
                                            <div style="display: flex; align-items: center; gap: 6px;">
                                                <div class="progress-mini"><div class="progress-mini-fill ${progressClassPartida}" style="width: ${partida.avance}%"></div></div>
                                                <span style="font-size: 11px;">${partida.avance}%</span>
                                            </div>
                                            <div>
                                                <i class="fas fa-edit" onclick="event.stopPropagation(); editarPartida(${Number(partida.id)})" style="cursor:pointer; margin:0 5px; color:#083CAE;"></i>
                                                <i class="fas fa-trash" onclick="event.stopPropagation(); eliminarPartida(${Number(partida.id)})" style="cursor:pointer; margin:0 5px; color:#dc3545;"></i>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            `;
                        });
                    }
                }
                
                document.getElementById('resumenSeccionesBody').innerHTML = html;
                document.getElementById('resumenSeccionesFoot').innerHTML = `
                    <tr style="background-color: #f8f9fc;">
                        <td colspan="2" style="padding: 12px; font-weight: 700;">TOTALES</td>
                        <td style="padding: 12px; text-align: right; font-weight: 700;">${formatCurrencyFull(totalPresupuesto)}</td>
                        <td style="padding: 12px; text-align: right; font-weight: 700;">${formatCurrencyFull(totalEjecutado)}</td>
                        <td style="padding: 12px; text-align: right; font-weight: 700;">${formatCurrencyFull(totalPresupuesto - totalEjecutado)}</td>
                        <td style="padding: 12px; text-align: center; font-weight: 700;">${totalPresupuesto > 0 ? Math.round(totalEjecutado / totalPresupuesto * 100) : 0}%</td>
                        <td style="padding: 12px; text-align: center; font-weight: 700;">${totalPartidasCount}</td>
                      </tr>
                `;
                
                // ✅ Poblar el selector de secciones con las secciones reales
                poblarSelectorSecciones(Object.keys(result.data));
                
                // ✅ Reaplicar filtros vigentes
                filtrarTablaSecciones();
            }
        } catch (error) {
            throw error;
        }
    }
    
    // Cargar partidas (vista detalle)
    async function cargarPartidas(proyectoId) {
        if (!proyectoId) return;
        
        try {
            const result = await json(`/api/proyectos/${proyectoId}/partidas`);
            
            if (result.success && result.data) {
                renderTablaPartidas(result.data);
                if (result.data.length === 0) {
                    document.getElementById('sinDatosMensaje').style.display = 'block';
                } else {
                    document.getElementById('sinDatosMensaje').style.display = 'none';
                }
            } else {
                document.getElementById('sinDatosMensaje').style.display = 'block';
            }
        } catch (error) {
            throw error;
        }
    }
    
    function renderArbolPresupuesto(conceptos) {
        const raiz = { grupos: new Map(), conceptos: [], importe: 0 };
        conceptos.forEach(concepto => {
            let nivel = raiz;
            const importe = Math.round(Number(concepto.importe) * 100);
            for (const [tipo, grupo] of Object.entries(concepto.ruta || {})) {
                if (!nivel.grupos.has(grupo.id)) {
                    nivel.grupos.set(grupo.id, {
                        tipo, nombre: grupo.nombre, grupos: new Map(), conceptos: [], importe: 0,
                    });
                }
                nivel = nivel.grupos.get(grupo.id);
                nivel.importe += importe;
            }
            nivel.conceptos.push(concepto);
        });

        function renderNivel(nivel) {
            const grupos = [...nivel.grupos.values()].map(grupo =>
                `<details><summary><strong>${escapeText(grupo.nombre)}</strong>
                    <span> · ${escapeText(grupo.tipo)} · ${formatCurrencyFull(grupo.importe / 100)}</span>
                </summary>${renderNivel(grupo)}</details>`
            ).join('');
            const renglones = nivel.conceptos.map(concepto =>
                `<li>${escapeText(concepto.codigo)} — ${escapeText(concepto.nombre)}
                    · ${formatCurrencyFull(concepto.importe)}
                    <small> · Compras autorizadas ${formatCurrencyFull(concepto.compras_autorizadas)}
                    · Facturadas ${formatCurrencyFull(concepto.compras_facturadas)}
                    · Con póliza ${formatCurrencyFull(concepto.compras_con_poliza)}
                    · Disponible para compras ${formatCurrencyFull(concepto.saldo_para_compras)}</small></li>`
            ).join('');
            return grupos + (renglones ? `<ul>${renglones}</ul>` : '');
        }

        byId('arbolPresupuesto').innerHTML = conceptos.length
            ? `<details open><summary><strong>Jerarquía del presupuesto</strong></summary>${renderNivel(raiz)}</details>`
            : '';
    }

    function renderTablaPartidas(partidas) {
        renderArbolPresupuesto(partidas || []);
        const tbody = document.getElementById('tablaBodyPartidas');
        const tfoot = document.getElementById('tablaFootPartidas');
        
        if (!partidas || partidas.length === 0) {
            tbody.innerHTML = '<tr><td colspan="14" style="text-align: center;">No hay partidas para mostrar</td></tr>';
            tfoot.innerHTML = '';
            return;
        }
        
        tbody.innerHTML = partidas.map(item => {
            const progressClass = getProgressClass(item.avance);
            const unidadLabel = getUnidadLabel(item.unidad, item.unidad_label);
            const categoriaBadge = getCategoriaBadge(item.categoria, item.categoria_nombre);
            return `
                <tr>
                    <td>${escapeText(item.seccion || '-')}</td>
                    <td><code style="background:#f5f5f5; padding:2px 6px; border-radius:4px;">${escapeText(item.codigo)}</code></td>
                    <td><strong>${escapeText(item.nombre)}</strong></td>
                    <td style="text-align: center;">${categoriaBadge}</td>
                    <td style="text-align: center;">${escapeText(unidadLabel)}</td>
                    <td style="text-align: right;">${parseFloat(item.cantidad).toFixed(2)}</td>
                    <td style="text-align: right; font-weight: 600;">${parseFloat(item.cantidad_ejecutada || 0).toFixed(2)}</td>
                    <td style="text-align: right;">${formatCurrencyFull(item.precio_unitario)}</td>
                    <td style="text-align: right; font-weight: 600; color: #083CAE;">${formatCurrencyFull(item.importe)}</td>
                    <td style="text-align: right; color: #00A86B; font-weight: 600;">${formatCurrencyFull(item.ejecutado)}</td>
                    <td style="text-align:right;">${formatCurrencyFull(item.costo_incurrido)}</td>
                    <td style="text-align: right; color: #FF6B00; font-weight: 600;">${formatCurrencyFull(item.pendiente)}</td>
                    <td style="text-align: center;">
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <div class="progress-mini"><div class="progress-mini-fill ${progressClass}" style="width: ${item.avance}%"></div></div>
                            <span style="font-size: 11px;">${item.avance}%</span>
                        </div>
                    </td>
                    <td style="text-align: center;">
                        <i class="fas fa-edit" onclick="editarPartida(${Number(item.id)})" style="cursor:pointer; margin:0 5px; color:#083CAE;"></i>
                        <i class="fas fa-trash" onclick="eliminarPartida(${Number(item.id)})" style="cursor:pointer; margin:0 5px; color:#dc3545;"></i>
                    </td>
                </tr>
            `;
        }).join('');
        
        let totalImporte = partidas.reduce((s,i)=>s+Number(i.importe),0);
        let totalEjecutado = partidas.reduce((s,i)=>s+Number(i.ejecutado),0);
        let totalCantidadPresupuestada = partidas.reduce((s,i)=>s+parseFloat(i.cantidad),0);
        let totalCantidadEjecutada = partidas.reduce((s,i)=>s+parseFloat(i.cantidad_ejecutada || 0),0);
        
        const sameUnit = new Set(partidas.map(partida => partida.unidad)).size === 1;
        const recordedExpenses = partidas.filter(partida => partida.costo_incurrido !== null && partida.costo_incurrido !== undefined);
        const totalExpenses = recordedExpenses.length
            ? recordedExpenses.reduce((sum, partida) => sum + Number(partida.costo_incurrido), 0) : null;
        tfoot.innerHTML = `<tr>
            <td colspan="5" style="text-align: center;"><strong>TOTALES</strong></td>
            <td style="text-align: right;"><strong>${sameUnit ? totalCantidadPresupuestada.toFixed(2) : '—'}</strong></td>
            <td style="text-align: right;"><strong>${sameUnit ? totalCantidadEjecutada.toFixed(2) : '—'}</strong></td>
            <td></td><td style="text-align:right;"><strong>${formatCurrencyFull(totalImporte)}</strong></td>
            <td style="text-align: right;"><strong>${formatCurrencyFull(totalEjecutado)}</strong></td>
            <td style="text-align:right;"><strong>${formatCurrencyFull(totalExpenses)}</strong></td>
            <td style="text-align: right;"><strong>${formatCurrencyFull(totalImporte - totalEjecutado)}</strong></td>
            <td style="text-align: center;"><strong>${totalImporte>0 ? Math.round(totalEjecutado/totalImporte*100) : 0}%</strong></td>
            <td></td>
        </tr>`;
        
        // ✅ Reaplicar filtros vigentes
        filtrarTablaPartidas();
    }

    // CRUD Partidas
    window.editarPartida = async function(id) {
        try {
            const response = await fetch(`/api/proyectos/${currentProjectId}/partidas/${id}`);
            const result = await response.json();
            if (result.success) {
                const p = result.data;
                document.getElementById('modalPartidaId').value = p.id;
                document.getElementById('modalCodigo').value = p.codigo;
                document.getElementById('modalNombre').value = p.nombre;
                document.getElementById('modalSeccion').value = p.seccion || '';
                byId('modalFrente').value = p.ruta?.frente?.nombre ?? '';
                byId('modalSubpartida').value = p.ruta?.subpartida?.nombre ?? '';
                document.getElementById('modalCategoria').value = p.categoria;
                const unidadSelect = document.getElementById('modalUnidad');
                const unidadValor = p.unidad || '';
                if (unidadValor && !Array.from(unidadSelect.options).some(o => o.value === unidadValor)) {
                    const opt = document.createElement('option');
                    opt.value = unidadValor;
                    opt.textContent = p.unidad_label || unidadValor;
                    unidadSelect.appendChild(opt);
                }
                unidadSelect.value = unidadValor;
                
                document.getElementById('modalCantidad').value = p.cantidad;
                document.getElementById('modalPrecioUnitario').value = p.precio_unitario;
                document.getElementById('modalTitulo').textContent = 'Editar Partida';
                byId('presupuestoModalEstado').hidden = true;
                document.getElementById('modalPartida').style.display = 'flex';
                calcularImporteModal();
            }
        } catch (error) { console.error(error); }
    };
    
    window.eliminarPartida = async function(id) {
        if (!confirm('¿Eliminar esta partida?')) return;
        try {
            const response = await fetch(`/api/proyectos/${currentProjectId}/partidas/${id}`, { 
                method: 'DELETE', 
                headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content } 
            });
            const result = await response.json();
            if (result.success) {
                // Invalidar cache de esa sección para que se recargue
                partidasPorSeccion = Object.create(null);
                await loadProject(currentProjectId);
            } else {
                status(Object.values(result.errors || {}).flat()[0] || result.message || 'No se pudo guardar la partida.', true);
            }
        } catch (error) {
            status('No se pudo guardar la partida.', true);
        }
    };
    
    function calcularImporteModal() {
        const cantidad = parseFloat(document.getElementById('modalCantidad').value) || 0;
        const pu = parseFloat(document.getElementById('modalPrecioUnitario').value) || 0;
        document.getElementById('modalImporte').textContent = formatCurrencyFull(cantidad * pu);
    }
    
    async function guardarPartida() {
        const id = document.getElementById('modalPartidaId').value;
        const data = {
            codigo: document.getElementById('modalCodigo').value,
            nombre: document.getElementById('modalNombre').value,
            seccion: document.getElementById('modalSeccion').value.trim(),
            frente: byId('modalFrente').value.trim(),
            subpartida: byId('modalSubpartida').value.trim(),
            categoria: document.getElementById('modalCategoria').value,
            unidad: document.getElementById('modalUnidad').value,
            cantidad: parseFloat(document.getElementById('modalCantidad').value) || 0,
            precio_unitario: parseFloat(document.getElementById('modalPrecioUnitario').value) || 0
        };
        if (!data.codigo.trim() || !data.nombre.trim() || !data.unidad) {
            status('Completa código, nombre y unidad.', true);
            return;
        }
        
        const button = byId('btnGuardarModal');
        if (button.disabled) return;
        button.disabled = true;
        byId('presupuestoModalEstado').hidden = true;
        try {
            const url = id ? `/api/proyectos/${currentProjectId}/partidas/${id}` : `/api/proyectos/${currentProjectId}/partidas`;
            const method = id ? 'PUT' : 'POST';
            const response = await fetch(url, {
                method, 
                headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
                body: JSON.stringify(data)
            });
            const result = await response.json();
            if (result.success) {
                document.getElementById('modalPartida').style.display = 'none';
                partidasPorSeccion = Object.create(null); // invalidar cache
                await loadProject(currentProjectId);
            } else {
                status(result.message || 'No se pudo completar la operación.', true);
            }
        } catch (error) { console.error(error); }
    }

    // Eventos
    byId('resumenSeccionesBody').addEventListener('click', event => {
        const button = event.target.closest('[data-budget-section]');
        if (!button) return;
        toggleSeccion(button.closest('tr').dataset.seccion).catch(error => status(error.message, true));
    });

    byId('selectorProyecto').addEventListener('change', event => {
        filtroSeccion = '';
        filtroBusqueda = '';
        byId('selectorSeccion').value = '';
        byId('buscador').value = '';
        loadProject(event.target.value);
    });

    // ✅ NUEVO: listener del selector de sección
    document.getElementById('selectorSeccion').addEventListener('change', function() {
        filtroSeccion = this.value;
        aplicarFiltros();
    });
    
    // ✅ NUEVO: listener del buscador con debounce
    let debounceTimer;
    document.getElementById('buscador').addEventListener('input', function() {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(() => {
            filtroBusqueda = this.value.toLowerCase().trim();
            if (filtroBusqueda) selectView('partidas');
            else aplicarFiltros();
        }, 200);
    });
    
    document.getElementById('btnAgregar').addEventListener('click', () => {
        document.getElementById('modalPartidaId').value = '';
        document.getElementById('modalCodigo').value = '';
        document.getElementById('modalNombre').value = '';
        document.getElementById('modalSeccion').value = '';
        byId('modalFrente').value = '';
        byId('modalSubpartida').value = '';
        document.getElementById('modalCategoria').value = 'materiales';
        document.getElementById('modalUnidad').value = '';
        document.getElementById('modalCantidad').value = '';
        document.getElementById('modalPrecioUnitario').value = '';
        document.getElementById('modalTitulo').textContent = 'Agregar Partida';
        byId('presupuestoModalEstado').hidden = true;
                document.getElementById('modalPartida').style.display = 'flex';
        calcularImporteModal();
    });
    
    byId('limpiarFiltrosPresupuesto').addEventListener('click', () => {
        clearTimeout(debounceTimer);
        filtroSeccion = '';
        filtroBusqueda = '';
        byId('selectorSeccion').value = '';
        byId('buscador').value = '';
        aplicarFiltros();
    });

    byId('exportarPresupuestoFiltrado').addEventListener('click', () => {
        if (!currentProjectId) return;
        const filters = new URLSearchParams();
        if (filtroSeccion) filters.set('seccion', filtroSeccion);
        if (filtroBusqueda) filters.set('search', filtroBusqueda);
        window.open(`/api/proyectos/${currentProjectId}/exportar-excel?${filters}`, '_blank', 'noopener');
    });

    document.getElementById('btnExcel').addEventListener('click', () => {
        if (currentProjectId) window.open(`/api/proyectos/${currentProjectId}/exportar-excel`, '_blank');
    });
    
    document.getElementById('btnCancelarModal').addEventListener('click', () => document.getElementById('modalPartida').style.display = 'none');
    document.getElementById('btnGuardarModal').addEventListener('click', guardarPartida);
    document.getElementById('modalCantidad').addEventListener('input', calcularImporteModal);
    document.getElementById('modalPrecioUnitario').addEventListener('input', calcularImporteModal);
    
    document.querySelectorAll('.vista-btn').forEach(button => {
        button.addEventListener('click', () => selectView(button.dataset.vista));
    });

    // Inicializar
    (async function init() {
        await cargarUnidades();
        await cargarProyectos();
    })();
});
</script>
@endsection