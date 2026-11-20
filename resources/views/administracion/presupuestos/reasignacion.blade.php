@extends('layouts.navigation')

@section('content')
<div class="min-h-screen bg-gray-50 text-gray-800">
    <section class="content container-fluid py-3">
        <!-- Reasignación de Gastos -->
        <div class="semaforo card mt-2">
            <div class="semaforo card-header" style="background-color: #f4f6f9; border-bottom: 2px solid #083CAE; padding: 15px 20px;">
                <h2 style="color: #083CAE !important; font-weight: bold; margin: 0; font-size: 24px; text-align: center;">
                    Reasignación de Gastos
                </h2>
            </div>

            <div class="card-body p-4">
                <!-- Barra de herramientas -->
                <div style="display: flex; justify-content: space-between; align-items: center; gap: 10px; margin-bottom: 15px; flex-wrap: wrap;">
                    <div style="display: flex; align-items: center; gap: 8px;" id="grupoAgrupacion">
                        <i class="fas fa-layer-group" style="color: #2378e1; font-size: 14px; cursor: pointer;" title="Arrastrar columnas para agrupar" id="iconoAgrupar"></i>
                        <span style="color: #6c757d; font-size: 12px; font-style: italic;" id="textoAgrupar">arrastra una columna para agrupar</span>
                        <div id="grupoColumnas" style="display: flex; gap: 5px; flex-wrap: wrap; min-height: 30px;"></div>
                    </div>

                    <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                        <div>
                            <input type="date" id="fechaInicio" value="{{ date('Y-m-01') }}" style="padding: 6px 10px; border: 1px solid #ced4da; border-radius: 4px; font-size: 14px; width: 140px;">
                        </div>
                        <div>
                            <input type="date" id="fechaFin" value="{{ date('Y-m-d') }}" style="padding: 6px 10px; border: 1px solid #ced4da; border-radius: 4px; font-size: 14px; width: 140px;">
                        </div>
                        <div>
                            <button id="btnAgregar" style="background-color: white; border: 1px solid #2378e1; border-radius: 4px; width: 36px; height: 36px; display: flex; align-items: center; justify-content: center; cursor: pointer; color: #2378e1; font-size: 16px;" title="Reasignar gasto">
                                <i class="fas fa-plus" style="color: #2378e1;"></i>
                            </button>
                        </div>
                        <div>
                            <button id="btnExcel" style="background-color: white; border: 1px solid #2378e1; border-radius: 4px; padding: 8px 12px; cursor: pointer; font-size: 14px; display: flex; align-items: center; gap: 5px; color: #2378e1;" title="Exportar todo">
                                <i class="fas fa-file-excel" style="color: #2378e1;"></i>
                            </button>
                        </div>
                        <div>
                            <button id="btnColumnas" style="background-color: white; border: 1px solid #2378e1; border-radius: 4px; padding: 8px 12px; cursor: pointer; font-size: 14px; display: flex; align-items: center; gap: 5px; color: #2378e1;" title="Seleccionar columnas">
                                <i class="fas fa-columns" style="color: #2378e1;"></i>
                            </button>
                        </div>
                        <div style="position: relative;">
                            <i class="fas fa-search" style="position: absolute; left: 10px; top: 50%; transform: translateY(-50%); color: #2378e1;"></i>
                            <input type="text" id="buscador" placeholder="Buscar..." style="padding: 8px 8px 8px 35px; border: 1px solid #2378e1; border-radius: 4px; font-size: 14px; width: 200px;">
                        </div>
                    </div>
                </div>

                <!-- Mensaje "Sin datos" -->
                <div style="text-align: center; padding: 40px 20px; background-color: #f8f9fa; border: 1px dashed #dee2e6; border-radius: 8px; margin: 20px 0; display: none;" id="sinDatosMensaje">
                    <i class="fas fa-exchange-alt" style="font-size: 48px; color: #ced4da; margin-bottom: 15px;"></i>
                    <h3 style="color: #6c757d; font-size: 18px; margin: 0;">Sin datos</h3>
                    <p style="color: #adb5bd; font-size: 14px; margin-top: 5px;">No hay gastos para reasignar</p>
                </div>

                <!-- Tabla -->
                <div class="table-responsive" style="margin-top: 20px; border: 1px solid #dee2e6; border-radius: 8px; max-height: 600px; overflow-y: auto; position: relative; display: block;" id="tablaContainer">
                    <table class="table table-bordered" id="tablaReasignacionGastos" style="width: 100%; margin-bottom: 0; font-size: 12px; border-collapse: collapse;">
                        <thead style="position: sticky; top: 0; z-index: 20; background-color: #2378e1; color: white;">
                            <tr>
                                <th style="border: 1px solid #dee2e6; padding: 10px 4px; text-align: center; background-color: #2378e1; color: white; position: sticky; top: 0;" draggable="true" data-columna="folio">
                                    <div style="display: flex; align-items: center; justify-content: space-between;">
                                        <span>Folio</span>
                                        <i class="fas fa-filter" style="font-size: 10px; cursor: pointer; opacity: 0.8; color: white;" title="Filtrar"></i>
                                    </div>
                                </th>
                                <th style="border: 1px solid #dee2e6; padding: 10px 4px; text-align: center; background-color: #2378e1; color: white; position: sticky; top: 0;" draggable="true" data-columna="estatus">
                                    <div style="display: flex; align-items: center; justify-content: space-between;">
                                        <span>Estatus</span>
                                        <i class="fas fa-filter" style="font-size: 10px; cursor: pointer; opacity: 0.8; color: white;" title="Filtrar"></i>
                                    </div>
                                </th>
                                <th style="border: 1px solid #dee2e6; padding: 10px 4px; text-align: center; background-color: #2378e1; color: white; position: sticky; top: 0;" draggable="true" data-columna="fecha">
                                    <div style="display: flex; align-items: center; justify-content: space-between;">
                                        <span>Fecha</span>
                                        <i class="fas fa-filter" style="font-size: 10px; cursor: pointer; opacity: 0.8; color: white;" title="Filtrar"></i>
                                    </div>
                                </th>
                                <th style="border: 1px solid #dee2e6; padding: 10px 4px; text-align: center; background-color: #2378e1; color: white; position: sticky; top: 0;" draggable="true" data-columna="proyecto">
                                    <div style="display: flex; align-items: center; justify-content: space-between;">
                                        <span>Proyecto</span>
                                        <i class="fas fa-filter" style="font-size: 10px; cursor: pointer; opacity: 0.8; color: white;" title="Filtrar"></i>
                                    </div>
                                </th>
                                <th style="border: 1px solid #dee2e6; padding: 10px 4px; text-align: center; background-color: #2378e1; color: white; position: sticky; top: 0;" draggable="true" data-columna="proveedor">
                                    <div style="display: flex; align-items: center; justify-content: space-between;">
                                        <span>Proveedor</span>
                                        <i class="fas fa-filter" style="font-size: 10px; cursor: pointer; opacity: 0.8; color: white;" title="Filtrar"></i>
                                    </div>
                                </th>
                                <th style="border: 1px solid #dee2e6; padding: 10px 4px; text-align: center; background-color: #2378e1; color: white; position: sticky; top: 0;" draggable="true" data-columna="categoria">
                                    <div style="display: flex; align-items: center; justify-content: space-between;">
                                        <span>Categoría</span>
                                        <i class="fas fa-filter" style="font-size: 10px; cursor: pointer; opacity: 0.8; color: white;" title="Filtrar"></i>
                                    </div>
                                </th>
                                <th style="border: 1px solid #dee2e6; padding: 10px 4px; text-align: center; background-color: #2378e1; color: white; position: sticky; top: 0;" draggable="true" data-columna="partida">
                                    <div style="display: flex; align-items: center; justify-content: space-between;">
                                        <span>Partida</span>
                                        <i class="fas fa-filter" style="font-size: 10px; cursor: pointer; opacity: 0.8; color: white;" title="Filtrar"></i>
                                    </div>
                                </th>
                                <th style="border: 1px solid #dee2e6; padding: 10px 4px; text-align: center; background-color: #2378e1; color: white; position: sticky; top: 0;" draggable="true" data-columna="notas">
                                    <div style="display: flex; align-items: center; justify-content: space-between;">
                                        <span>Notas</span>
                                        <i class="fas fa-filter" style="font-size: 10px; cursor: pointer; opacity: 0.8; color: white;" title="Filtrar"></i>
                                    </div>
                                </th>
                                <th style="border: 1px solid #dee2e6; padding: 10px 4px; text-align: right; background-color: #2378e1; color: white; position: sticky; top: 0;" draggable="true" data-columna="monto">
                                    <div style="display: flex; align-items: center; justify-content: space-between;">
                                        <span>Monto</span>
                                        <i class="fas fa-filter" style="font-size: 10px; cursor: pointer; opacity: 0.8; color: white;" title="Filtrar"></i>
                                    </div>
                                </th>
                                <th style="border: 1px solid #dee2e6; padding: 10px 4px; text-align: right; background-color: #2378e1; color: white; position: sticky; top: 0;" draggable="true" data-columna="avance">
                                    <div style="display: flex; align-items: center; justify-content: space-between;">
                                        <span>Avance</span>
                                        <i class="fas fa-filter" style="font-size: 10px; cursor: pointer; opacity: 0.8; color: white;" title="Filtrar"></i>
                                    </div>
                                </th>
                                <th style="border: 1px solid #dee2e6; padding: 10px 4px; text-align: center; background-color: #2378e1; color: white; position: sticky; top: 0;" draggable="true" data-columna="creado_por">
                                    <div style="display: flex; align-items: center; justify-content: space-between;">
                                        <span>Creado por</span>
                                        <i class="fas fa-filter" style="font-size: 10px; cursor: pointer; opacity: 0.8; color: white;" title="Filtrar"></i>
                                    </div>
                                </th>
                                <th style="border: 1px solid #dee2e6; padding: 10px 4px; text-align: center; background-color: #2378e1; color: white; position: sticky; right: 0; z-index: 30; box-shadow: -2px 0 5px rgba(0,0,0,0.1);">
                                    <span>Acciones</span>
                                </th>
                            </tr>
                        </thead>
                        <tbody id="tablaBody">
                            <!-- Filas dinámicas -->
                        </tbody>
                        <tfoot id="tablaFoot" style="position: sticky; bottom: 0; z-index: 20; background-color: #e9ecef; font-weight: bold; display: table-footer-group;">
                            <tr>
                                <td style="border: 1px solid #dee2e6; padding: 10px 4px; text-align: left; background-color: #e9ecef; color: #000000;" colspan="8">Registros: <span id="totalRegistros">0</span></td>
                                <td style="border: 1px solid #dee2e6; padding: 10px 4px; text-align: right; background-color: #e9ecef; color: #000000;" id="sumTotal">$0.00</td>
                                <td style="border: 1px solid #dee2e6; padding: 10px 4px; text-align: right; background-color: #e9ecef; color: #000000;" id="sumTotalMXN">$0.00</td>
                                <td style="border: 1px solid #dee2e6; padding: 10px 4px; background-color: #e9ecef; color: #000000;" colspan="2"></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <!-- Paginación -->
                <div id="paginacionContainer" style="display: flex; justify-content: flex-end; align-items: center; margin-top: 15px; gap: 5px;">
                    <div style="display: flex; align-items: center; gap: 5px;">
                        <button style="padding: 5px 10px; border: none; background: none; border-radius: 4px; cursor: pointer; color: #2378e1; font-size: 14px;" title="Primera página" id="btnPrimera">
                            <i class="fas fa-angle-double-left" style="color: #2378e1;"></i>
                        </button>
                        <button style="padding: 5px 10px; border: none; background: none; border-radius: 4px; cursor: pointer; color: #2378e1; font-size: 14px;" title="Página anterior" id="btnAnterior">
                            <i class="fas fa-angle-left" style="color: #2378e1;"></i>
                        </button>
                        <span style="padding: 5px 10px; background-color: #2378e1; color: white; border-radius: 4px; font-size: 14px;" id="paginaActual">1</span>
                        <button style="padding: 5px 10px; border: none; background: none; border-radius: 4px; cursor: pointer; color: #2378e1; font-size: 14px;" title="Página siguiente" id="btnSiguiente">
                            <i class="fas fa-angle-right" style="color: #2378e1;"></i>
                        </button>
                        <button style="padding: 5px 10px; border: none; background: none; border-radius: 4px; cursor: pointer; color: #2378e1; font-size: 14px;" title="Última página" id="btnUltima">
                            <i class="fas fa-angle-double-right" style="color: #2378e1;"></i>
                        </button>
                        <span style="margin-left: 10px; color: #2378e1; font-size: 14px;" id="paginacionInfo">Mostrando 0-0 de 0 registros</span>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<!-- Modal selector de columnas -->
<div id="modalColumnas" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.5); z-index: 9999; justify-content: center; align-items: center;">
    <div style="background: white; border-radius: 8px; padding: 20px; width: 400px; max-width: 90%; max-height: 80vh; overflow-y: auto; box-shadow: 0 4px 20px rgba(0,0,0,0.2);">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
            <h3 style="margin: 0; color: #083CAE; font-size: 18px;">Seleccionar Columnas</h3>
            <button id="cerrarModalColumnas" style="background: none; border: none; font-size: 24px; cursor: pointer; color: #6c757d;">&times;</button>
        </div>
        <div id="listaColumnas" style="display: flex; flex-direction: column; gap: 10px;"></div>
        <div style="display: flex; gap: 10px; margin-top: 20px; justify-content: flex-end;">
            <button id="btnCancelarColumnas" style="padding: 8px 16px; border: 1px solid #ced4da; background: white; border-radius: 4px; cursor: pointer; color: #6c757d;">Cancelar</button>
            <button id="btnAplicarColumnas" style="padding: 8px 16px; border: none; background: #2378e1; color: white; border-radius: 4px; cursor: pointer;">Aplicar</button>
        </div>
    </div>
</div>

<!-- Modal Editar Gasto -->
<div id="modalEditar" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.5); z-index: 9999; justify-content: center; align-items: center;">
    <div style="background: white; border-radius: 8px; padding: 20px; width: 500px; max-width: 90%; max-height: 80vh; overflow-y: auto; box-shadow: 0 4px 20px rgba(0,0,0,0.2);">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
            <h3 style="margin: 0; color: #083CAE; font-size: 18px;">Editar Gasto</h3>
            <button id="cerrarModalEditar" style="background: none; border: none; font-size: 24px; cursor: pointer; color: #6c757d;">&times;</button>
        </div>
        <form id="formEditar">
            <input type="hidden" id="editId">
            <div style="margin-bottom: 12px;">
                <label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 4px; color: #333;">Folio</label>
                <input type="text" id="editFolio" readonly style="width: 100%; padding: 8px; border: 1px solid #ced4da; border-radius: 4px; background: #f8f9fa;">
            </div>
            <div style="margin-bottom: 12px;">
                <label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 4px; color: #333;">Estatus</label>
                <select id="editEstatus" style="width: 100%; padding: 8px; border: 1px solid #ced4da; border-radius: 4px;">
                    <option value="Pendiente">Pendiente</option>
                    <option value="Aprobado">Aprobado</option>
                    <option value="Procesado">Procesado</option>
                    <option value="Rechazado">Rechazado</option>
                    <option value="Cancelado">Cancelado</option>
                </select>
            </div>
            <div style="margin-bottom: 12px;">
                <label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 4px; color: #333;">Partida</label>
                <input type="text" id="editPartida" style="width: 100%; padding: 8px; border: 1px solid #ced4da; border-radius: 4px;">
            </div>
            <div style="margin-bottom: 12px;">
                <label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 4px; color: #333;">Notas</label>
                <textarea id="editNotas" rows="3" style="width: 100%; padding: 8px; border: 1px solid #ced4da; border-radius: 4px;"></textarea>
            </div>
            <div style="margin-bottom: 12px;">
                <label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 4px; color: #333;">Monto</label>
                <input type="number" id="editMonto" step="0.01" style="width: 100%; padding: 8px; border: 1px solid #ced4da; border-radius: 4px;">
            </div>
            <div style="display: flex; gap: 10px; justify-content: flex-end; margin-top: 20px;">
                <button type="button" id="btnCancelarEditar" style="padding: 8px 16px; border: 1px solid #ced4da; background: white; border-radius: 4px; cursor: pointer; color: #6c757d;">Cancelar</button>
                <button type="submit" style="padding: 8px 16px; border: none; background: #2378e1; color: white; border-radius: 4px; cursor: pointer;">Guardar</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Detalles -->
<div id="modalDetalles" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.5); z-index: 9999; justify-content: center; align-items: center;">
    <div style="background: white; border-radius: 8px; padding: 20px; width: 600px; max-width: 90%; max-height: 80vh; overflow-y: auto; box-shadow: 0 4px 20px rgba(0,0,0,0.2);">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
            <h3 style="margin: 0; color: #083CAE; font-size: 18px;">Detalles del Gasto</h3>
            <button id="cerrarModalDetalles" style="background: none; border: none; font-size: 24px; cursor: pointer; color: #6c757d;">&times;</button>
        </div>
        <div id="contenidoDetalles" style="font-size: 13px;"></div>
        <div style="display: flex; justify-content: flex-end; margin-top: 20px;">
            <button id="btnCerrarDetalles" style="padding: 8px 16px; border: none; background: #2378e1; color: white; border-radius: 4px; cursor: pointer;">Cerrar</button>
        </div>
    </div>
</div>

<!-- Modal Reasignar -->
<div id="modalAgregar" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.5); z-index: 9999; justify-content: center; align-items: center;">
    <div style="background: white; border-radius: 8px; padding: 20px; width: 520px; max-width: 95%; box-shadow: 0 4px 20px rgba(0,0,0,0.2);">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
            <h3 style="margin: 0; color: #083CAE; font-size: 18px;">Reasignar Gasto</h3>
            <button id="cerrarModalAgregar" style="background: none; border: none; font-size: 24px; cursor: pointer; color: #6c757d;">&times;</button>
        </div>
        <form id="formAgregar">
            <div style="margin-bottom: 12px;">
                <label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 4px; color: #333;">Gasto *</label>
                <select id="addGasto" required style="width: 100%; padding: 8px; border: 1px solid #ced4da; border-radius: 4px;">
                    <option value="">-- Seleccione --</option>
                    @foreach($gastos as $g)
                        <option value="{{ $g['id'] }}">{{ $g['folio'] }} - {{ $g['partida'] }} (${{ number_format($g['monto'], 2) }})</option>
                    @endforeach
                </select>
            </div>
            <div style="margin-bottom: 12px;">
                <label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 4px; color: #333;">Proyecto destino *</label>
                <select id="addProyecto" required style="width: 100%; padding: 8px; border: 1px solid #ced4da; border-radius: 4px;">
                    <option value="">-- Seleccione --</option>
                    @foreach($proyectos as $p)
                        <option value="{{ $p->id }}">{{ $p->nombre }}</option>
                    @endforeach
                </select>
            </div>
            <div style="margin-bottom: 12px;">
                <label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 4px; color: #333;">Proveedor destino (opcional)</label>
                <select id="addProveedor" style="width: 100%; padding: 8px; border: 1px solid #ced4da; border-radius: 4px;">
                    <option value="">-- Sin cambio --</option>
                    @foreach($proveedores as $p)
                        <option value="{{ $p->id }}">{{ $p->nombre }}</option>
                    @endforeach
                </select>
            </div>
            <div style="margin-bottom: 12px;">
                <label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 4px; color: #333;">Motivo</label>
                <textarea id="addMotivo" rows="3" style="width: 100%; padding: 8px; border: 1px solid #ced4da; border-radius: 4px;"></textarea>
            </div>
            <div style="display: flex; gap: 10px; justify-content: flex-end; margin-top: 20px;">
                <button type="button" id="btnCancelarAgregar" style="padding: 8px 16px; border: 1px solid #ced4da; background: white; border-radius: 4px; cursor: pointer; color: #6c757d;">Cancelar</button>
                <button type="submit" style="padding: 8px 16px; border: none; background: #2378e1; color: white; border-radius: 4px; cursor: pointer;">Reasignar</button>
            </div>
        </form>
    </div>
</div>

<style>
    .semaforo .card-header {
        background-color: #f4f6f9;
        border-bottom: 2px solid #2378e1;
    }

    .semaforo .card-header h2 {
        color: #2378e1 !important;
    }

    .table th {
        white-space: nowrap;
        font-size: 12px;
        background-color: #2378e1 !important;
        color: white;
        font-weight: 600;
        padding: 10px 4px;
    }

    .table td {
        white-space: nowrap;
        font-size: 12px;
        padding: 10px 4px;
        color: #000000 !important;
    }

    #tablaBody tr:nth-child(odd) { background-color: #ffffff; }
    #tablaBody tr:nth-child(even) { background-color: #f2f2f2; }
    #tablaBody tr:hover { background-color: #e0e0e0; }

    #tablaBody td i {
        transition: transform 0.2s;
        font-size: 14px;
        color: #083CAE;
        cursor: pointer;
    }

    #tablaBody td i:hover { transform: scale(1.2); }

    .table th i { opacity: 0.7; transition: opacity 0.2s; color: white; }
    .table th i:hover { opacity: 1; }

    #tablaBody td:last-child {
        background-color: white;
        position: sticky;
        right: 0;
        box-shadow: -2px 0 5px rgba(0,0,0,0.1);
        z-index: 15;
    }

    .badge { font-size: 11px; font-weight: 600; padding: 4px 8px; display: inline-block; border-radius: 3px; }
    .badge-pendiente { background-color: #fd7e14; color: white; }
    .badge-aprobado  { background-color: #28a745; color: white; }
    .badge-rechazado { background-color: #dc3545; color: white; }
    .badge-procesado { background-color: #17a2b8; color: white; }
    .badge-cancelado { background-color: #6c757d; color: white; }

    tfoot td {
        font-weight: bold;
        background-color: #e9ecef !important;
        border-top: 2px solid #2378e1;
        color: #000000 !important;
    }

    [draggable="true"] { cursor: grab; }
    [draggable="true"]:active { cursor: grabbing; opacity: 0.7; }

    #grupoAgrupacion { position: relative; }
    #grupoColumnas { display: inline-flex; align-items: center; }

    .columna-agrupada {
        display: inline-flex;
        align-items: center;
        padding: 4px 10px;
        background-color: #f0f4ff;
        border-radius: 16px;
        color: #2378e1;
        font-size: 12px;
        margin: 2px;
        border: 1px solid #2378e1;
    }

    .columna-agrupada .remover { margin-left: 6px; cursor: pointer; font-size: 14px; font-weight: bold; color: #2378e1; }
    .columna-agrupada .remover:hover { opacity: 0.7; }

    .fila-grupo { background-color: #f0f7ff !important; font-weight: 500; cursor: pointer; }
    .fila-grupo:hover { background-color: #e1f0ff !important; }
    .fila-grupo td:first-child i { transition: transform 0.2s; margin-right: 8px; }
    .fila-grupo:not(.expandido) td:first-child i { transform: rotate(-90deg); }
    .fila-detalle { background-color: #ffffff; }
    .fila-detalle td { border-top: none !important; }
    .fila-detalle td:first-child { padding-left: 30px !important; }

    .drag-over #grupoColumnas { background-color: rgba(35, 120, 225, 0.1); border-radius: 4px; }

    #paginacionContainer { background: transparent !important; border: none !important; box-shadow: none !important; }
    #paginacionContainer button { background: transparent !important; border: none !important; color: #2378e1 !important; cursor: pointer; }
    #paginacionContainer button:hover { opacity: 0.7; }
    #paginacionContainer button i { color: #2378e1 !important; }
    #paginacionInfo { color: #2378e1 !important; }

    @media (max-width: 768px) {
        input[type="date"], select { width: 100% !important; }
        button { width: 100%; }
        div[style*="position: relative"] { width: 100%; }
        input#buscador { width: 100% !important; }
        #paginacionContainer { flex-direction: column; align-items: flex-start; }
    }

    .columna-check-item { display: flex; align-items: center; gap: 8px; padding: 6px 8px; border-radius: 4px; cursor: pointer; font-size: 13px; color: #333; }
    .columna-check-item:hover { background-color: #f0f4ff; }
    .columna-check-item input[type="checkbox"] { accent-color: #2378e1; width: 16px; height: 16px; cursor: pointer; }
</style>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
<meta name="csrf-token" content="{{ csrf_token() }}">

<script>
    document.addEventListener('DOMContentLoaded', function () {
        console.log('Reasignación de Gastos - Construcción');

        // ============ DATOS ============
        const datosReasignacionGastos = @json($gastos);
        const proyectosDisponibles    = @json($proyectos);
        const proveedoresDisponibles  = @json($proveedores);
        const categoriasDisponibles   = @json($categorias);

        let columnasAgrupadas = [];
        let expandedGroups = new Set();
        let datosOriginales = [...datosReasignacionGastos];
        let datosFiltrados  = [...datosReasignacionGastos];
        let paginaActual = 1;
        const registrosPorPagina = 8;

        const definicionColumnas = [
            { key: 'folio',      label: 'Folio',      visible: true },
            { key: 'estatus',    label: 'Estatus',    visible: true },
            { key: 'fecha',      label: 'Fecha',      visible: true },
            { key: 'proyecto',   label: 'Proyecto',   visible: true },
            { key: 'proveedor',  label: 'Proveedor',  visible: true },
            { key: 'categoria',  label: 'Categoría',  visible: true },
            { key: 'partida',    label: 'Partida',    visible: true },
            { key: 'notas',      label: 'Notas',      visible: true },
            { key: 'monto',      label: 'Monto',      visible: true },
            { key: 'avance',     label: 'Avance',     visible: true },
            { key: 'creado_por', label: 'Creado por', visible: true },
        ];

        let columnasVisibles = definicionColumnas.map(c => c.key);

        // ============ DOM ============
        const fechaInicio = document.getElementById('fechaInicio');
        const fechaFin    = document.getElementById('fechaFin');
        const btnAgregar  = document.getElementById('btnAgregar');
        const btnExcel    = document.getElementById('btnExcel');
        const btnColumnas = document.getElementById('btnColumnas');
        const buscador    = document.getElementById('buscador');
        const tablaBody   = document.getElementById('tablaBody');
        const sinDatosMensaje = document.getElementById('sinDatosMensaje');
        const tablaContainer  = document.getElementById('tablaContainer');
        const tablaFoot       = document.getElementById('tablaFoot');
        const totalRegistros  = document.getElementById('totalRegistros');
        const sumTotal        = document.getElementById('sumTotal');
        const sumTotalMXN     = document.getElementById('sumTotalMXN');
        const paginacionInfo  = document.getElementById('paginacionInfo');
        const textoAgrupar    = document.getElementById('textoAgrupar');
        const btnPrimera   = document.getElementById('btnPrimera');
        const btnAnterior  = document.getElementById('btnAnterior');
        const btnSiguiente = document.getElementById('btnSiguiente');
        const btnUltima    = document.getElementById('btnUltima');
        const paginaActualSpan = document.getElementById('paginaActual');

        // ============ HELPERS ============
        function formatCurrency(amount) {
            return '$' + (Number(amount) || 0).toFixed(2).replace(/\d(?=(\d{3})+\.)/g, '$&,');
        }

        function formatDate(dateString) {
            if (!dateString) return '-';
            const date = new Date(dateString + 'T00:00:00');
            return date.toLocaleDateString('es-MX', { year: 'numeric', month: '2-digit', day: '2-digit' });
        }

        function getBadgeClass(estatus) {
            if (estatus === 'Pendiente') return 'badge-pendiente';
            if (estatus === 'Aprobado')  return 'badge-aprobado';
            if (estatus === 'Rechazado') return 'badge-rechazado';
            if (estatus === 'Procesado') return 'badge-procesado';
            if (estatus === 'Cancelado') return 'badge-cancelado';
            return 'badge-pendiente';
        }

        function generarGrupoId(item, columnas) {
            return columnas.map(col => item[col] ?? '').join('||');
        }

        function agruparDatos(datos, columnas) {
            if (columnas.length === 0) return { grupos: [], items: datos };
            const gruposMap = new Map();
            datos.forEach(item => {
                const grupoId = generarGrupoId(item, columnas);
                if (!gruposMap.has(grupoId)) {
                    const valorGrupo = columnas.map(col => item[col] ?? '').join(' - ');
                    gruposMap.set(grupoId, {
                        id: grupoId,
                        valor: valorGrupo,
                        items: [item],
                        totalSuma: Number(item.monto) || 0,
                    });
                } else {
                    const grupo = gruposMap.get(grupoId);
                    grupo.items.push(item);
                    grupo.totalSuma += Number(item.monto) || 0;
                }
            });
            return { grupos: Array.from(gruposMap.values()), items: [] };
        }

        function getCurrentPageData(datos) {
            const start = (paginaActual - 1) * registrosPorPagina;
            return datos.slice(start, start + registrosPorPagina);
        }

        function actualizarPaginacion(total) {
            const totalPaginas = Math.ceil(total / registrosPorPagina);
            paginaActualSpan.textContent = paginaActual;
            const inicio = total > 0 ? (paginaActual - 1) * registrosPorPagina + 1 : 0;
            const fin = Math.min(paginaActual * registrosPorPagina, total);
            paginacionInfo.textContent = `Mostrando ${inicio}-${fin} de ${total} registros`;
        }

        function calcularTotales(datos) {
            let suma = 0;
            datos.forEach(item => suma += Number(item.monto) || 0);
            totalRegistros.textContent = datos.length;
            sumTotal.textContent = formatCurrency(suma);
            sumTotalMXN.textContent = formatCurrency(suma);
        }

        function renderFila(item) {
            const badgeClass = getBadgeClass(item.estatus);
            return `
                <td style="border:1px solid #dee2e6; padding:10px 4px;">${item.folio || '-'}</td>
                <td style="border:1px solid #dee2e6; padding:10px 4px;"><span class="badge ${badgeClass}">${item.estatus || '-'}</span></td>
                <td style="border:1px solid #dee2e6; padding:10px 4px; text-align:center;">${formatDate(item.fecha)}</td>
                <td style="border:1px solid #dee2e6; padding:10px 4px;">${item.proyecto || '-'}</td>
                <td style="border:1px solid #dee2e6; padding:10px 4px;">${item.proveedor || '-'}</td>
                <td style="border:1px solid #dee2e6; padding:10px 4px;">${item.categoria || '-'}</td>
                <td style="border:1px solid #dee2e6; padding:10px 4px;">${item.partida || '-'}</td>
                <td style="border:1px solid #dee2e6; padding:10px 4px;">${item.notas || '-'}</td>
                <td style="border:1px solid #dee2e6; padding:10px 4px; text-align:right;">${formatCurrency(item.monto)}</td>
                <td style="border:1px solid #dee2e6; padding:10px 4px; text-align:right;">${item.avance || 0}%</td>
                <td style="border:1px solid #dee2e6; padding:10px 4px;">${item.creado_por || '-'}</td>
                <td style="border:1px solid #dee2e6; padding:10px 4px; background-color: white; position: sticky; right: 0; box-shadow: -2px 0 5px rgba(0,0,0,0.1);">
                    <div style="display: flex; gap: 8px; justify-content: center;">
                        <i class="fas fa-edit" data-id="${item.id}" title="Editar"></i>
                        <i class="fas fa-trash-alt" data-id="${item.id}" title="Eliminar"></i>
                        <i class="fas fa-eye" data-id="${item.id}" title="Ver detalles"></i>
                        <i class="fas fa-exchange-alt" data-id="${item.id}" title="Reasignar"></i>
                    </div>
                </td>
            `;
        }

        function cargarTabla(datos) {
            if (!tablaBody) return;

            if (textoAgrupar) {
                textoAgrupar.style.display = columnasAgrupadas.length > 0 ? 'none' : 'inline';
            }

            const { grupos } = agruparDatos(datos, columnasAgrupadas);
            const hayGrupos = grupos.length > 0 && columnasAgrupadas.length > 0;

            tablaBody.innerHTML = '';

            if (datos.length === 0) {
                sinDatosMensaje.style.display = 'block';
                tablaContainer.style.display = 'none';
                if (tablaFoot) tablaFoot.style.display = 'none';
                totalRegistros.textContent = '0';
                sumTotal.textContent = formatCurrency(0);
                sumTotalMXN.textContent = formatCurrency(0);
                paginacionInfo.textContent = 'Mostrando 0-0 de 0 registros';
                return;
            }

            sinDatosMensaje.style.display = 'none';
            tablaContainer.style.display = 'block';

            if (hayGrupos) {
                if (tablaFoot) tablaFoot.style.display = 'none';
                grupos.forEach(grupo => {
                    const grupoRow = document.createElement('tr');
                    grupoRow.className = 'fila-grupo';
                    grupoRow.dataset.grupoId = grupo.id;
                    if (expandedGroups.has(grupo.id)) grupoRow.classList.add('expandido');

                    const colspanValue = columnasVisibles.length + 1;
                    grupoRow.innerHTML = `
                        <td style="border: 1px solid #dee2e6; padding: 10px 4px;" colspan="${colspanValue}">
                            <div style="display: flex; align-items: center; justify-content: space-between;">
                                <div>
                                    <i class="fas fa-caret-right" style="margin-right: 8px; color: #2378e1;"></i>
                                    <strong style="color: #2378e1;">${grupo.valor}</strong>
                                    <span style="color: #6c757d; font-size: 11px; margin-left: 10px;">
                                        (${grupo.items.length} registros - Total: ${formatCurrency(grupo.totalSuma)})
                                    </span>
                                </div>
                            </div>
                        </td>
                    `;
                    tablaBody.appendChild(grupoRow);

                    if (expandedGroups.has(grupo.id)) {
                        grupo.items.forEach(item => {
                            const detalleRow = document.createElement('tr');
                            detalleRow.className = 'fila-detalle';
                            detalleRow.innerHTML = renderFila(item);
                            tablaBody.appendChild(detalleRow);
                        });
                    }
                });
                paginacionInfo.textContent = `Mostrando ${grupos.length} grupos de ${datos.length} registros`;
            } else {
                getCurrentPageData(datos).forEach(item => {
                    const row = document.createElement('tr');
                    row.innerHTML = renderFila(item);
                    tablaBody.appendChild(row);
                });
                if (tablaFoot) tablaFoot.style.display = 'table-footer-group';
                calcularTotales(datos);
                actualizarPaginacion(datos.length);
            }
        }

        function actualizarGrupoColumnas() {
            const grupoContainer = document.getElementById('grupoColumnas');
            if (!grupoContainer) return;
            grupoContainer.innerHTML = '';
            if (columnasAgrupadas.length === 0) {
                if (textoAgrupar) textoAgrupar.style.display = 'inline';
            } else {
                if (textoAgrupar) textoAgrupar.style.display = 'none';
                const nombres = Object.fromEntries(definicionColumnas.map(c => [c.key, c.label]));
                columnasAgrupadas.forEach(col => {
                    const chip = document.createElement('span');
                    chip.className = 'columna-agrupada';
                    chip.innerHTML = `${nombres[col] || col}<span class="remover" data-columna="${col}">&times;</span>`;
                    grupoContainer.appendChild(chip);
                });
            }
            expandedGroups.clear();
            cargarTabla(datosFiltrados);
        }

        // ============ MODAL COLUMNAS ============
        const modalColumnas = document.getElementById('modalColumnas');
        const listaColumnas = document.getElementById('listaColumnas');
        const btnAplicarColumnas  = document.getElementById('btnAplicarColumnas');
        const btnCancelarColumnas = document.getElementById('btnCancelarColumnas');
        const cerrarModalColumnas = document.getElementById('cerrarModalColumnas');

        function abrirModalColumnas() {
            listaColumnas.innerHTML = '';
            definicionColumnas.forEach(col => {
                const label = document.createElement('label');
                label.className = 'columna-check-item';
                const checked = columnasVisibles.includes(col.key) ? 'checked' : '';
                label.innerHTML = `<input type="checkbox" data-col="${col.key}" ${checked}> <span>${col.label}</span>`;
                listaColumnas.appendChild(label);
            });
            modalColumnas.style.display = 'flex';
        }
        function cerrarModal() { modalColumnas.style.display = 'none'; }

        btnColumnas.addEventListener('click', abrirModalColumnas);
        btnCancelarColumnas.addEventListener('click', cerrarModal);
        cerrarModalColumnas.addEventListener('click', cerrarModal);
        modalColumnas.addEventListener('click', e => { if (e.target === modalColumnas) cerrarModal(); });

        btnAplicarColumnas.addEventListener('click', () => {
            const seleccionadas = [];
            listaColumnas.querySelectorAll('input[type="checkbox"]').forEach(cb => {
                if (cb.checked) seleccionadas.push(cb.dataset.col);
            });
            if (seleccionadas.length === 0) { alert('Debe seleccionar al menos una columna.'); return; }
            columnasVisibles = seleccionadas;
            actualizarCabecerasVisibles();
            cargarTabla(datosFiltrados);
            cerrarModal();
        });

        function actualizarCabecerasVisibles() {
            document.querySelectorAll('#tablaReasignacionGastos thead th[draggable="true"]').forEach(th => {
                const colKey = th.dataset.columna;
                th.style.display = columnasVisibles.includes(colKey) ? '' : 'none';
            });
        }

        // ============ FILTROS ============
        document.querySelectorAll('.table th i.fa-filter').forEach(icon => {
            icon.addEventListener('click', function (e) {
                e.stopPropagation();
                const th = this.closest('th');
                const colKey = th.dataset.columna;
                if (!colKey) return;

                const valoresUnicos = new Set();
                datosOriginales.forEach(item => {
                    const v = item[colKey];
                    if (v !== null && v !== undefined && v !== '') valoresUnicos.add(String(v));
                });
                const opciones = Array.from(valoresUnicos).sort().slice(0, 50);
                const seleccion = prompt(`Filtrar por ${definicionColumnas.find(c => c.key === colKey)?.label || colKey}:\n\n${opciones.join('\n')}\n\nEscriba el valor a filtrar (vacío = limpiar):`);
                if (seleccion === null) return;

                if (seleccion.trim() === '') {
                    datosFiltrados = [...datosOriginales];
                } else {
                    datosFiltrados = datosOriginales.filter(item => String(item[colKey] ?? '').toLowerCase().includes(seleccion.trim().toLowerCase()));
                }
                paginaActual = 1;
                cargarTabla(datosFiltrados);
            });
        });

        function aplicarFiltroFechas() {
            const inicio = fechaInicio.value;
            const fin = fechaFin.value;
            if (!inicio || !fin) {
                datosFiltrados = [...datosOriginales];
            } else {
                datosFiltrados = datosOriginales.filter(item => item.fecha && item.fecha >= inicio && item.fecha <= fin);
            }
            paginaActual = 1;
            cargarTabla(datosFiltrados);
        }
        fechaInicio.addEventListener('change', aplicarFiltroFechas);
        fechaFin.addEventListener('change', aplicarFiltroFechas);

        // ============ EDITAR ============
        const modalEditar = document.getElementById('modalEditar');
        const formEditar  = document.getElementById('formEditar');
        const cerrarModalEditar = document.getElementById('cerrarModalEditar');
        const btnCancelarEditar = document.getElementById('btnCancelarEditar');

        function abrirModalEditar(id) {
            const item = datosOriginales.find(d => d.id == id);
            if (!item) return;
            document.getElementById('editId').value      = item.id;
            document.getElementById('editFolio').value   = item.folio;
            document.getElementById('editEstatus').value = item.estatus || 'Pendiente';
            document.getElementById('editPartida').value = item.partida || '';
            document.getElementById('editNotas').value   = item.notas || '';
            document.getElementById('editMonto').value   = item.monto || 0;
            modalEditar.style.display = 'flex';
        }
        function cerrarEditar() { modalEditar.style.display = 'none'; }
        cerrarModalEditar.addEventListener('click', cerrarEditar);
        btnCancelarEditar.addEventListener('click', cerrarEditar);
        modalEditar.addEventListener('click', e => { if (e.target === modalEditar) cerrarEditar(); });

        formEditar.addEventListener('submit', async (e) => {
            e.preventDefault();
            const id = document.getElementById('editId').value;
            const payload = {
                estatus: document.getElementById('editEstatus').value,
                partida: document.getElementById('editPartida').value,
                notas:   document.getElementById('editNotas').value,
                monto:   parseFloat(document.getElementById('editMonto').value) || 0,
            };
            try {
                const res = await fetch(`/presupuestos/reasignacion/${id}`, {
                    method: 'PUT',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    },
                    body: JSON.stringify(payload),
                });
                const json = await res.json();
                if (!res.ok) { alert(json.message || 'Error al actualizar'); return; }
                const item = datosOriginales.find(d => d.id == id);
                if (item) { Object.assign(item, payload); }
                datosFiltrados = [...datosOriginales];
                cerrarEditar();
                cargarTabla(datosFiltrados);
            } catch (err) { console.error(err); alert('Error de red.'); }
        });

        // ============ DETALLES ============
        const modalDetalles = document.getElementById('modalDetalles');
        const contenidoDetalles = document.getElementById('contenidoDetalles');
        const cerrarModalDetalles = document.getElementById('cerrarModalDetalles');
        const btnCerrarDetalles = document.getElementById('btnCerrarDetalles');

        function abrirModalDetalles(id) {
            const item = datosOriginales.find(d => d.id == id);
            if (!item) return;
            contenidoDetalles.innerHTML = `
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                    <div><strong>Folio:</strong> ${item.folio}</div>
                    <div><strong>Estatus:</strong> <span class="badge ${getBadgeClass(item.estatus)}">${item.estatus}</span></div>
                    <div><strong>Fecha:</strong> ${formatDate(item.fecha)}</div>
                    <div><strong>Proyecto:</strong> ${item.proyecto}</div>
                    <div><strong>Proveedor:</strong> ${item.proveedor}</div>
                    <div><strong>Categoría:</strong> ${item.categoria}</div>
                    <div><strong>Partida:</strong> ${item.partida || '-'}</div>
                    <div><strong>Notas:</strong> ${item.notas || '-'}</div>
                    <div><strong>Monto:</strong> ${formatCurrency(item.monto)}</div>
                    <div><strong>Avance:</strong> ${item.avance || 0}%</div>
                    <div><strong>Creado por:</strong> ${item.creado_por}</div>
                </div>
            `;
            modalDetalles.style.display = 'flex';
        }
        function cerrarDetalles() { modalDetalles.style.display = 'none'; }
        cerrarModalDetalles.addEventListener('click', cerrarDetalles);
        btnCerrarDetalles.addEventListener('click', cerrarDetalles);
        modalDetalles.addEventListener('click', e => { if (e.target === modalDetalles) cerrarDetalles(); });

        // ============ REASIGNAR ============
        const modalAgregar       = document.getElementById('modalAgregar');
        const formAgregar        = document.getElementById('formAgregar');
        const cerrarModalAgregar = document.getElementById('cerrarModalAgregar');
        const btnCancelarAgregar = document.getElementById('btnCancelarAgregar');

        btnAgregar.addEventListener('click', () => {
            formAgregar.reset();
            modalAgregar.style.display = 'flex';
        });
        function cerrarAgregar() { modalAgregar.style.display = 'none'; }
        cerrarModalAgregar.addEventListener('click', cerrarAgregar);
        btnCancelarAgregar.addEventListener('click', cerrarAgregar);
        modalAgregar.addEventListener('click', e => { if (e.target === modalAgregar) cerrarAgregar(); });

        function abrirModalReasignar(id) {
            document.getElementById('addGasto').value = id;
            modalAgregar.style.display = 'flex';
        }

        formAgregar.addEventListener('submit', async (e) => {
            e.preventDefault();
            const payload = {
                gasto_proyecto_id:    document.getElementById('addGasto').value,
                proyecto_destino_id:  document.getElementById('addProyecto').value,
                proveedor_destino_id: document.getElementById('addProveedor').value || null,
                motivo:               document.getElementById('addMotivo').value,
            };
            try {
                const res = await fetch("{{ route('presupuestos.reasignacion.store') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    },
                    body: JSON.stringify(payload),
                });
                const json = await res.json();
                if (!res.ok) { alert(json.message || 'Error al reasignar'); return; }
                alert('Gasto reasignado correctamente.');
                cerrarAgregar();
                location.reload();
            } catch (err) { console.error(err); alert('Error de red.'); }
        });

        // ============ ACCIONES DE FILA ============
        document.addEventListener('click', function (e) {
            const t = e.target;
            if (t.classList.contains('fa-edit')) {
                abrirModalEditar(t.getAttribute('data-id'));
            } else if (t.classList.contains('fa-trash-alt')) {
                const id = t.getAttribute('data-id');
                if (!confirm(`¿Eliminar el gasto ID: ${id}?`)) return;
                fetch(`/presupuestos/reasignacion/${id}`, {
                    method: 'DELETE',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    },
                }).then(r => r.json()).then(json => {
                    if (json.ok) {
                        datosOriginales = datosOriginales.filter(d => d.id != id);
                        datosFiltrados = [...datosOriginales];
                        cargarTabla(datosFiltrados);
                    } else { alert(json.msg || 'Error'); }
                }).catch(() => alert('Error de red.'));
            } else if (t.classList.contains('fa-eye')) {
                abrirModalDetalles(t.getAttribute('data-id'));
            } else if (t.classList.contains('fa-exchange-alt')) {
                abrirModalReasignar(t.getAttribute('data-id'));
            }
        });

        // ============ DRAG & DROP ============
        function setupDragAndDrop() {
            const encabezados = document.querySelectorAll('th[draggable="true"]');
            const grupoAgrupacion = document.getElementById('grupoAgrupacion');

            encabezados.forEach(th => {
                th.addEventListener('dragstart', e => {
                    e.dataTransfer.setData('text/plain', th.dataset.columna);
                    e.dataTransfer.effectAllowed = 'copy';
                    th.style.opacity = '0.5';
                });
                th.addEventListener('dragend', () => { th.style.opacity = '1'; });
            });

            grupoAgrupacion.addEventListener('dragover', e => {
                e.preventDefault();
                e.dataTransfer.dropEffect = 'copy';
                grupoAgrupacion.classList.add('drag-over');
            });
            grupoAgrupacion.addEventListener('dragleave', () => grupoAgrupacion.classList.remove('drag-over'));
            grupoAgrupacion.addEventListener('drop', e => {
                e.preventDefault();
                grupoAgrupacion.classList.remove('drag-over');
                const columna = e.dataTransfer.getData('text/plain');
                if (columna && !columnasAgrupadas.includes(columna)) {
                    columnasAgrupadas.push(columna);
                    actualizarGrupoColumnas();
                }
            });

            document.addEventListener('click', e => {
                if (e.target.classList.contains('remover')) {
                    const columna = e.target.dataset.columna;
                    columnasAgrupadas = columnasAgrupadas.filter(c => c !== columna);
                    actualizarGrupoColumnas();
                }
            });
        }

        document.addEventListener('click', function (e) {
            const filaGrupo = e.target.closest('.fila-grupo');
            if (filaGrupo) {
                const grupoId = filaGrupo.dataset.grupoId;
                const icono = filaGrupo.querySelector('i');
                if (expandedGroups.has(grupoId)) {
                    expandedGroups.delete(grupoId);
                    filaGrupo.classList.remove('expandido');
                    if (icono) icono.className = 'fas fa-caret-right';
                } else {
                    expandedGroups.add(grupoId);
                    filaGrupo.classList.add('expandido');
                    if (icono) icono.className = 'fas fa-caret-down';
                }
                cargarTabla(datosFiltrados);
            }
        });

        // ============ BUSCADOR Y PAGINACIÓN ============
        function filtrarPorBusqueda() {
            const termino = buscador.value.toLowerCase().trim();
            if (termino === '') {
                datosFiltrados = [...datosOriginales];
            } else {
                datosFiltrados = datosOriginales.filter(item =>
                    String(item.folio || '').toLowerCase().includes(termino) ||
                    String(item.proyecto || '').toLowerCase().includes(termino) ||
                    String(item.proveedor || '').toLowerCase().includes(termino) ||
                    String(item.categoria || '').toLowerCase().includes(termino) ||
                    String(item.partida || '').toLowerCase().includes(termino) ||
                    String(item.estatus || '').toLowerCase().includes(termino)
                );
            }
            paginaActual = 1;
            cargarTabla(datosFiltrados);
        }

        function cambiarPagina(nuevaPagina) {
            const totalPaginas = Math.ceil(datosFiltrados.length / registrosPorPagina);
            if (nuevaPagina >= 1 && nuevaPagina <= totalPaginas) {
                paginaActual = nuevaPagina;
                cargarTabla(datosFiltrados);
            }
        }

        buscador.addEventListener('input', filtrarPorBusqueda);
        btnPrimera.addEventListener('click', () => cambiarPagina(1));
        btnAnterior.addEventListener('click', () => cambiarPagina(paginaActual - 1));
        btnSiguiente.addEventListener('click', () => cambiarPagina(paginaActual + 1));
        btnUltima.addEventListener('click', () => cambiarPagina(Math.ceil(datosFiltrados.length / registrosPorPagina)));

        // ============ EXCEL ============
        function exportTableToExcel(tableId, filename = '') {
            const table = document.getElementById(tableId);
            if (!table) return;
            const html = table.outerHTML;
            const url = 'data:application/vnd.ms-excel,' + encodeURIComponent(html);
            const link = document.createElement('a');
            link.href = url;
            link.download = filename + '.xls';
            link.click();
        }
        btnExcel.addEventListener('click', () => exportTableToExcel('tablaReasignacionGastos', 'ReasignacionGastos'));

        // ============ INIT ============
        cargarTabla(datosOriginales);
        setupDragAndDrop();
        actualizarCabecerasVisibles();
    });
</script>
@endsection