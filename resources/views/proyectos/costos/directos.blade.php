@extends('layouts.navigation')

@section('content')
<div class="min-h-screen bg-gray-50 text-gray-800">
    <section class="content container-fluid py-3">
        <!-- Costos Directos -->
        <div class="semaforo card mt-2">
            <div class="semaforo card-header" style="background-color: #f4f6f9; border-bottom: 2px solid #083CAE; padding: 15px 20px;">
                <h2 style="color: #083CAE; font-weight: bold; margin: 0; font-size: 24px; text-align: center;">
                    Costos Directos
                </h2>
            </div>

            <div class="card-body p-4">
                <!-- 4 CUADROS DE COSTOS DIRECTOS -->
                <div style="display: flex; flex-wrap: wrap; gap: 15px; margin-bottom: 20px; justify-content: center;">
                    <div style="flex: 0 1 calc(25% - 15px); min-width: 150px;">
                        <div class="custom-card" style="border: 2px solid #083CAE; border-radius: 10px; padding: 12px 20px; background-color: white; box-shadow: 0 2px 4px rgba(0,0,0,0.05); height: 100%; min-height: 90px; text-align: center; display: flex; flex-direction: column; justify-content: center;">
                            <div style="color: #6c757d; font-size: 14px; font-weight: 600; text-transform: uppercase; margin-bottom: 5px;">Total Directos</div>
                            <div style="color: #000000; font-size: 36px; font-weight: bold; line-height: 1.2;" id="totalDirectos">$0</div>
                        </div>
                    </div>

                    <div style="flex: 0 1 calc(25% - 15px); min-width: 150px;">
                        <div class="custom-card" style="border: 2px solid #083CAE; border-radius: 10px; padding: 12px 20px; background-color: white; box-shadow: 0 2px 4px rgba(0,0,0,0.05); height: 100%; min-height: 90px; text-align: center; display: flex; flex-direction: column; justify-content: center;">
                            <div style="color: #6c757d; font-size: 14px; font-weight: 600; text-transform: uppercase; margin-bottom: 5px;">Materiales</div>
                            <div style="color: #000000; font-size: 36px; font-weight: bold; line-height: 1.2;" id="totalMateriales">$0</div>
                        </div>
                    </div>

                    <div style="flex: 0 1 calc(25% - 15px); min-width: 150px;">
                        <div class="custom-card" style="border: 2px solid #083CAE; border-radius: 10px; padding: 12px 20px; background-color: white; box-shadow: 0 2px 4px rgba(0,0,0,0.05); height: 100%; min-height: 90px; text-align: center; display: flex; flex-direction: column; justify-content: center;">
                            <div style="color: #6c757d; font-size: 14px; font-weight: 600; text-transform: uppercase; margin-bottom: 5px;">Mano de Obra</div>
                            <div style="color: #000000; font-size: 36px; font-weight: bold; line-height: 1.2;" id="totalManoObra">$0</div>
                        </div>
                    </div>

                    <div style="flex: 0 1 calc(25% - 15px); min-width: 150px;">
                        <div class="custom-card" style="border: 2px solid #083CAE; border-radius: 10px; padding: 12px 20px; background-color: white; box-shadow: 0 2px 4px rgba(0,0,0,0.05); height: 100%; min-height: 90px; text-align: center; display: flex; flex-direction: column; justify-content: center;">
                            <div style="color: #6c757d; font-size: 14px; font-weight: 600; text-transform: uppercase; margin-bottom: 5px;">Maquinaria</div>
                            <div style="color: #000000; font-size: 36px; font-weight: bold; line-height: 1.2;" id="totalMaquinaria">$0</div>
                        </div>
                    </div>
                </div>

                <!-- Barra de herramientas -->
                <div style="display: flex; justify-content: space-between; align-items: center; gap: 10px; margin-bottom: 15px; flex-wrap: wrap;">
                    <div style="display: flex; align-items: center; gap: 8px;" id="grupoAgrupacion">
                        <div id="grupoColumnas" style="display: flex; gap: 5px; flex-wrap: wrap; min-height: 30px;"></div>
                    </div>

                    <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                        <!-- Filtro de Proyectos -->
                        <div style="position: relative; min-width: 220px;" id="proyectoFilterContainer">
                            <button type="button" id="btnFiltroProyectos" style="width: 100%; padding: 6px 12px; border: 1px solid #ced4da; border-radius: 4px; background-color: white; cursor: pointer; font-size: 14px; display: flex; justify-content: space-between; align-items: center; min-height: 38px;">
                                <span id="filtroProyectosLabel">Todos los proyectos</span>
                                <i class="fas fa-chevron-down" style="color: #6c757d; font-size: 12px;"></i>
                            </button>

                            <div id="filtroProyectosDropdown" style="display: none; position: absolute; top: 100%; left: 0; right: 0; background: white; border: 1px solid #ced4da; border-radius: 4px; box-shadow: 0 4px 12px rgba(0,0,0,0.15); z-index: 1000; max-height: 280px; overflow: hidden; padding: 8px 0; margin-top: 2px;">
                                <div style="padding: 0 12px 8px 12px; border-bottom: 1px solid #e9ecef;">
                                    <input type="text" id="filtroProyectosBuscar" placeholder="Buscar proyecto..." style="width: 100%; padding: 6px 8px; border: 1px solid #ced4da; border-radius: 4px; font-size: 13px;">
                                </div>
                                <div id="filtroProyectosLista" style="max-height: 180px; overflow-y: auto; padding: 8px 0;"></div>
                                <div style="padding: 8px 12px; border-top: 1px solid #e9ecef; display: flex; gap: 10px; flex-wrap: wrap;">
                                    <button id="btnSeleccionarTodos" style="background: none; border: none; color: #083CAE; cursor: pointer; font-size: 12px; font-weight: 600;">Seleccionar todos</button>
                                    <button id="btnDeseleccionarTodos" style="background: none; border: none; color: #6c757d; cursor: pointer; font-size: 12px;">Deseleccionar todos</button>
                                    <button id="btnCerrarFiltro" style="background: none; border: none; color: #dc3545; cursor: pointer; font-size: 12px; margin-left: auto;">Cerrar</button>
                                </div>
                            </div>
                        </div>

                        <!-- Filtro Categoría -->
                        <div>
                            <select id="filtroCategoria" style="padding: 6px 10px; border: 1px solid #ced4da; border-radius: 4px; font-size: 14px; min-width: 150px; height: 38px;">
                                <option value="todos">Todas las categorías</option>
                                <option value="materiales">📦 Materiales</option>
                                <option value="mano_obra">👷 Mano de Obra</option>
                                <option value="maquinaria">🚜 Maquinaria</option>
                                <option value="subcontratos">🤝 Subcontratos</option>
                                <option value="equipos">🔧 Equipos</option>
                            </select>
                        </div>

                        <!-- Filtro Estatus Pago -->
                        <div>
                            <select id="filtroEstatusPago" style="padding: 6px 10px; border: 1px solid #ced4da; border-radius: 4px; font-size: 14px; min-width: 150px; height: 38px;">
                                <option value="">Todos los estatus</option>
                                <option value="pagado">Pagado</option>
                                <option value="pendiente">Pendiente</option>
                                <option value="programado">Programado</option>
                                <option value="vencido">Vencido</option>
                            </select>
                        </div>

                        <!-- Filtro Forma de Pago -->
                        <div>
                            <select id="filtroFormaPago" style="padding: 6px 10px; border: 1px solid #ced4da; border-radius: 4px; font-size: 14px; min-width: 150px; height: 38px;">
                                <option value="">Todas las formas de pago</option>
                                <option value="efectivo">Efectivo</option>
                                <option value="transferencia">Transferencia</option>
                                <option value="cheque">Cheque</option>
                                <option value="tarjeta">Tarjeta</option>
                                <option value="credito">Crédito</option>
                            </select>
                        </div>

                        <div>
                            <input type="date" id="fechaInicio" style="padding: 6px 10px; border: 1px solid #ced4da; border-radius: 4px; font-size: 14px; width: 140px; height: 38px;">
                        </div>
                        <div>
                            <input type="date" id="fechaFin" style="padding: 6px 10px; border: 1px solid #ced4da; border-radius: 4px; font-size: 14px; width: 140px; height: 38px;">
                        </div>
                        <div>
                            <button id="btnAgregarCosto" style="background-color: #28a745; border: none; border-radius: 4px; padding: 8px 16px; cursor: pointer; font-size: 14px; display: flex; align-items: center; gap: 5px; color: white; height: 38px;" title="Agregar nuevo costo directo">
                                <i class="fas fa-plus-circle"></i> Agregar Costo
                            </button>
                        </div>
                        <div>
                            <button id="btnExcel" style="background-color: white; border: 1px solid #083CAE; border-radius: 4px; padding: 8px 12px; cursor: pointer; font-size: 14px; display: flex; align-items: center; gap: 5px; color: #083CAE; height: 38px;" title="Exportar todo">
                                <i class="fas fa-file-excel" style="color: #083CAE;"></i> Exportar
                            </button>
                        </div>
                        <div>
                            <button id="btnColumnas" style="background-color: white; border: 1px solid #083CAE; border-radius: 4px; padding: 8px 12px; cursor: pointer; font-size: 14px; display: flex; align-items: center; gap: 5px; color: #083CAE; height: 38px;" title="Seleccionar columnas">
                                <i class="fas fa-columns" style="color: #083CAE;"></i>
                            </button>
                        </div>
                        <div style="position: relative;">
                            <i class="fas fa-search" style="position: absolute; left: 10px; top: 50%; transform: translateY(-50%); color: #083CAE;"></i>
                            <input type="text" id="buscador" placeholder="Buscar..." style="padding: 8px 8px 8px 35px; border: 1px solid #083CAE; border-radius: 4px; font-size: 14px; width: 200px; height: 38px;">
                        </div>
                    </div>
                </div>

                <!-- Loading -->
                <div id="loadingSpinner" style="text-align: center; padding: 40px; display: none;">
                    <i class="fas fa-spinner fa-spin" style="font-size: 48px; color: #083CAE;"></i>
                    <p style="margin-top: 10px; color: #6c757d;">Cargando costos...</p>
                </div>

                <!-- Sin datos -->
                <div style="text-align: center; padding: 40px 20px; background-color: #f8f9fa; border: 1px dashed #dee2e6; border-radius: 8px; margin: 20px 0; display: none;" id="sinDatosMensaje">
                    <i class="fas fa-hard-hat" style="font-size: 48px; color: #ced4da; margin-bottom: 15px;"></i>
                    <h3 style="color: #6c757d; font-size: 18px; margin: 0;">Sin datos</h3>
                    <p style="color: #adb5bd; font-size: 14px; margin-top: 5px;">No hay registros para mostrar</p>
                </div>

                <!-- Tabla -->
                <div class="table-responsive" style="margin-top: 20px; border: 1px solid #dee2e6; border-radius: 8px; max-height: 600px; overflow-y: auto; position: relative; display: block;" id="tablaContainer">
                    <table class="table table-bordered" id="tablaCostosDirectos" style="width: 100%; margin-bottom: 0; font-size: 12px; border-collapse: collapse;">
                        <thead style="position: sticky; top: 0; z-index: 20; background-color: #2378e1; color: white;">
                            <tr id="tablaHeadersRow">
                                <th data-columna="proyecto" data-sortable="true" draggable="true" class="th-sortable" style="border: 1px solid #dee2e6; padding: 10px 4px; text-align: center; background-color: #2378e1; color: white; position: sticky; top: 0; cursor: pointer;">
                                    Proyecto <span class="sort-indicator"></span>
                                </th>
                                <th data-columna="categoria" data-sortable="true" draggable="true" class="th-sortable" style="border: 1px solid #dee2e6; padding: 10px 4px; text-align: center; background-color: #2378e1; color: white; position: sticky; top: 0; cursor: pointer;">
                                    Categoría <span class="sort-indicator"></span>
                                </th>
                                <th data-columna="concepto" data-sortable="true" draggable="true" class="th-sortable" style="border: 1px solid #dee2e6; padding: 10px 4px; text-align: center; background-color: #2378e1; color: white; position: sticky; top: 0; cursor: pointer;">
                                    Concepto <span class="sort-indicator"></span>
                                </th>
                                <th data-columna="fecha" data-sortable="true" draggable="true" class="th-sortable" style="border: 1px solid #dee2e6; padding: 10px 4px; text-align: center; background-color: #2378e1; color: white; position: sticky; top: 0; cursor: pointer;">
                                    Fecha <span class="sort-indicator"></span>
                                </th>
                                <th data-columna="proveedor" data-sortable="true" draggable="true" class="th-sortable" style="border: 1px solid #dee2e6; padding: 10px 4px; text-align: center; background-color: #2378e1; color: white; position: sticky; top: 0; cursor: pointer;">
                                    Proveedor <span class="sort-indicator"></span>
                                </th>
                                <th data-columna="rfc" data-sortable="true" draggable="true" class="th-sortable" style="border: 1px solid #dee2e6; padding: 10px 4px; text-align: center; background-color: #2378e1; color: white; position: sticky; top: 0; cursor: pointer;">
                                    RFC <span class="sort-indicator"></span>
                                </th>
                                <th data-columna="factura" data-sortable="true" draggable="true" class="th-sortable" style="border: 1px solid #dee2e6; padding: 10px 4px; text-align: center; background-color: #2378e1; color: white; position: sticky; top: 0; cursor: pointer;">
                                    Factura/Recibo <span class="sort-indicator"></span>
                                </th>
                                <th data-columna="descripcion" data-sortable="true" draggable="true" class="th-sortable" style="border: 1px solid #dee2e6; padding: 10px 4px; text-align: center; background-color: #2378e1; color: white; position: sticky; top: 0; cursor: pointer;">
                                    Descripción <span class="sort-indicator"></span>
                                </th>
                                <th data-columna="unidad" data-sortable="true" draggable="true" class="th-sortable" style="border: 1px solid #dee2e6; padding: 10px 4px; text-align: center; background-color: #2378e1; color: white; position: sticky; top: 0; cursor: pointer;">
                                    Unidad <span class="sort-indicator"></span>
                                </th>
                                <th data-columna="cantidad" data-sortable="true" draggable="true" class="th-sortable" style="border: 1px solid #dee2e6; padding: 10px 4px; text-align: center; background-color: #2378e1; color: white; position: sticky; top: 0; cursor: pointer;">
                                    Cantidad <span class="sort-indicator"></span>
                                </th>
                                <th data-columna="precio_unitario" data-sortable="true" draggable="true" class="th-sortable" style="border: 1px solid #dee2e6; padding: 10px 4px; text-align: center; background-color: #2378e1; color: white; position: sticky; top: 0; cursor: pointer;">
                                    Precio Unit. <span class="sort-indicator"></span>
                                </th>
                                <th data-columna="subtotal" data-sortable="true" draggable="true" class="th-sortable" style="border: 1px solid #dee2e6; padding: 10px 4px; text-align: center; background-color: #2378e1; color: white; position: sticky; top: 0; cursor: pointer;">
                                    Subtotal <span class="sort-indicator"></span>
                                </th>
                                <th data-columna="iva" data-sortable="true" draggable="true" class="th-sortable" style="border: 1px solid #dee2e6; padding: 10px 4px; text-align: center; background-color: #2378e1; color: white; position: sticky; top: 0; cursor: pointer;">
                                    IVA <span class="sort-indicator"></span>
                                </th>
                                <th data-columna="total" data-sortable="true" draggable="true" class="th-sortable" style="border: 1px solid #dee2e6; padding: 10px 4px; text-align: center; background-color: #2378e1; color: white; position: sticky; top: 0; cursor: pointer;">
                                    Total <span class="sort-indicator"></span>
                                </th>
                                <th data-columna="fecha_pago" data-sortable="true" draggable="true" class="th-sortable" style="border: 1px solid #dee2e6; padding: 10px 4px; text-align: center; background-color: #2378e1; color: white; position: sticky; top: 0; cursor: pointer;">
                                    Fecha Pago <span class="sort-indicator"></span>
                                </th>
                                <th data-columna="estatus_pago" data-sortable="true" draggable="true" class="th-sortable" style="border: 1px solid #dee2e6; padding: 10px 4px; text-align: center; background-color: #2378e1; color: white; position: sticky; top: 0; cursor: pointer;">
                                    Estatus Pago <span class="sort-indicator"></span>
                                </th>
                                <th data-columna="observaciones" data-sortable="true" draggable="true" class="th-sortable" style="border: 1px solid #dee2e6; padding: 10px 4px; text-align: center; background-color: #2378e1; color: white; position: sticky; top: 0; cursor: pointer;">
                                    Observaciones <span class="sort-indicator"></span>
                                </th>
                                <th data-columna="acciones" data-sortable="false" style="border: 1px solid #dee2e6; padding: 10px 4px; text-align: center; background-color: #2378e1; color: white; position: sticky; right: 0; z-index: 30; box-shadow: -2px 0 5px rgba(0,0,0,0.1);">
                                    Acciones
                                </th>
                            </tr>
                        </thead>
                        <tbody id="tablaBody"></tbody>
                        <tfoot id="tablaFoot" style="position: sticky; bottom: 0; z-index: 20; background-color: #e9ecef; font-weight: bold;">
                            <tr>
                                <td id="footColspan" style="border: 1px solid #dee2e6; padding: 10px 4px; text-align: center; background-color: #e9ecef; color: #000000;" colspan="11">Totales:</td>
                                <td style="border: 1px solid #dee2e6; padding: 10px 4px; text-align: right; background-color: #e9ecef; color: #000000;" id="sumSubtotal">$0.00</td>
                                <td style="border: 1px solid #dee2e6; padding: 10px 4px; text-align: right; background-color: #e9ecef; color: #000000;" id="sumIva">$0.00</td>
                                <td style="border: 1px solid #dee2e6; padding: 10px 4px; text-align: right; background-color: #e9ecef; color: #000000;" id="sumTotal">$0.00</td>
                                <td id="footColspanRest" style="border: 1px solid #dee2e6; padding: 10px 4px; background-color: #e9ecef; color: #000000;" colspan="4"></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <!-- Paginación -->
                <div id="paginacionContainer" style="display: flex; justify-content: space-between; align-items: center; margin-top: 15px; gap: 5px;">
                    <div style="visibility: hidden;"></div>
                    <div style="display: flex; align-items: center; gap: 5px;">
                        <button id="btnPrimera" style="padding: 5px 10px; border: none; background: none; border-radius: 4px; cursor: pointer; color: #2378e1;"><i class="fas fa-angle-double-left"></i></button>
                        <button id="btnAnterior" style="padding: 5px 10px; border: none; background: none; border-radius: 4px; cursor: pointer; color: #2378e1;"><i class="fas fa-angle-left"></i></button>
                        <span id="paginaActual" style="padding: 5px 12px; background-color: #2378e1; color: white; border-radius: 4px;">1</span>
                        <span id="totalPaginas" style="margin-left: 5px; color: #6c757d;">de 1</span>
                        <button id="btnSiguiente" style="padding: 5px 10px; border: none; background: none; border-radius: 4px; cursor: pointer; color: #2378e1;"><i class="fas fa-angle-right"></i></button>
                        <button id="btnUltima" style="padding: 5px 10px; border: none; background: none; border-radius: 4px; cursor: pointer; color: #2378e1;"><i class="fas fa-angle-double-right"></i></button>
                        <span id="paginacionInfo" style="margin-left: 10px; color: #2378e1;"></span>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<!-- ============================================================
     MODAL AGREGAR COSTO DIRECTO
============================================================ -->
<div id="modalAgregarCosto" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.6); z-index: 99999; align-items: center; justify-content: center;">
    <div style="background-color: white; border-radius: 12px; width: 90%; max-width: 900px; max-height: 90vh; overflow-y: auto; position: relative; z-index: 100000; box-shadow: 0 10px 40px rgba(0,0,0,0.3);">
        <div style="padding: 15px 20px; border-bottom: 1px solid #dee2e6; display: flex; justify-content: space-between; align-items: center; background: linear-gradient(135deg, #28a745 0%, #1e7e34 100%); border-radius: 12px 12px 0 0;">
            <h3 style="margin: 0; color: white; display: flex; align-items: center; gap: 10px;">
                <i class="fas fa-plus-circle"></i> Agregar Costo Directo
            </h3>
            <button id="btnCerrarModalAgregar" style="background: rgba(255,255,255,0.2); border: none; font-size: 20px; cursor: pointer; color: white; width: 36px; height: 36px; border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                <i class="fas fa-times"></i>
            </button>
        </div>

        <div style="padding: 20px;">
            <form id="formAgregarCosto">
                <!-- Proyecto + Categoría -->
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px;">
                    <div>
                        <label style="display: block; margin-bottom: 5px; font-weight: 600; font-size: 13px; color: #495057;">
                            Proyecto <span style="color: #dc3545;">*</span>
                        </label>
                        <select id="campoProyecto" name="proyecto_id" required style="width: 100%; padding: 8px 12px; border: 1px solid #ced4da; border-radius: 4px; font-size: 14px;">
                            <option value="">Seleccionar proyecto</option>
                        </select>
                    </div>
                    <div>
                        <label style="display: block; margin-bottom: 5px; font-weight: 600; font-size: 13px; color: #495057;">
                            Categoría <span style="color: #dc3545;">*</span>
                        </label>
                        <select id="campoCategoria" name="categoria" required style="width: 100%; padding: 8px 12px; border: 1px solid #ced4da; border-radius: 4px; font-size: 14px;">
                            <option value="">Seleccionar categoría</option>
                            <option value="materiales">📦 Materiales</option>
                            <option value="mano_obra">👷 Mano de Obra</option>
                            <option value="maquinaria">🚜 Maquinaria</option>
                            <option value="subcontratos">🤝 Subcontratos</option>
                            <option value="equipos">🔧 Equipos</option>
                        </select>
                    </div>
                </div>

                <!-- Concepto -->
                <div style="margin-bottom: 15px;">
                    <label style="display: block; margin-bottom: 5px; font-weight: 600; font-size: 13px; color: #495057;">
                        Concepto <span style="color: #dc3545;">*</span>
                    </label>
                    <input type="text" id="campoConcepto" name="concepto" required placeholder="Ej. Concreto premezclado, Armado de acero, etc." style="width: 100%; padding: 8px 12px; border: 1px solid #ced4da; border-radius: 4px; font-size: 14px;">
                </div>

                <!-- Fecha + Proveedor -->
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px;">
                    <div>
                        <label style="display: block; margin-bottom: 5px; font-weight: 600; font-size: 13px; color: #495057;">
                            Fecha <span style="color: #dc3545;">*</span>
                        </label>
                        <input type="date" id="campoFecha" name="fecha" required style="width: 100%; padding: 8px 12px; border: 1px solid #ced4da; border-radius: 4px; font-size: 14px;">
                    </div>
                    <div>
                        <label style="display: block; margin-bottom: 5px; font-weight: 600; font-size: 13px; color: #495057;">
                            Proveedor (catálogo)
                        </label>
                        <select id="campoProveedor" name="proveedor_id" style="width: 100%; padding: 8px 12px; border: 1px solid #ced4da; border-radius: 4px; font-size: 14px;">
                            <option value="">Seleccionar proveedor</option>
                        </select>
                    </div>
                </div>

                <!-- Proveedor manual -->
                <div style="margin-bottom: 15px;">
                    <label style="display: block; margin-bottom: 5px; font-weight: 600; font-size: 13px; color: #495057;">
                        O escribir proveedor manualmente
                    </label>
                    <input type="text" id="campoProveedorNombre" name="proveedor_nombre" placeholder="Nombre del proveedor (si no está en la lista)" style="width: 100%; padding: 8px 12px; border: 1px solid #ced4da; border-radius: 4px; font-size: 14px;">
                </div>

                <!-- RFC + Factura -->
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px;">
                    <div>
                        <label style="display: block; margin-bottom: 5px; font-weight: 600; font-size: 13px; color: #495057;">RFC</label>
                        <input type="text" id="campoRFC" name="rfc" placeholder="RFC del proveedor" style="width: 100%; padding: 8px 12px; border: 1px solid #ced4da; border-radius: 4px; font-size: 14px;">
                    </div>
                    <div>
                        <label style="display: block; margin-bottom: 5px; font-weight: 600; font-size: 13px; color: #495057;">Factura/Recibo</label>
                        <input type="text" id="campoFactura" name="factura" placeholder="Número de factura o recibo" style="width: 100%; padding: 8px 12px; border: 1px solid #ced4da; border-radius: 4px; font-size: 14px;">
                    </div>
                </div>

                <!-- Descripción -->
                <div style="margin-bottom: 15px;">
                    <label style="display: block; margin-bottom: 5px; font-weight: 600; font-size: 13px; color: #495057;">Descripción</label>
                    <textarea id="campoDescripcion" name="descripcion" rows="2" placeholder="Descripción detallada del concepto" style="width: 100%; padding: 8px 12px; border: 1px solid #ced4da; border-radius: 4px; font-size: 14px; resize: vertical;"></textarea>
                </div>

                <!-- Unidad + Cantidad + Precio -->
                <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 15px; margin-bottom: 15px;">
                    <div>
                        <label style="display: block; margin-bottom: 5px; font-weight: 600; font-size: 13px; color: #495057;">Unidad</label>
                        <select id="campoUnidad" name="unidad" style="width: 100%; padding: 8px 12px; border: 1px solid #ced4da; border-radius: 4px; font-size: 14px;">
                            <option value="Pieza">Pieza</option>
                            <option value="Metro">Metro</option>
                            <option value="Metro2">Metro²</option>
                            <option value="Metro3">Metro³</option>
                            <option value="Kilogramo">Kilogramo</option>
                            <option value="Tonelada">Tonelada</option>
                            <option value="Litro">Litro</option>
                            <option value="Hora">Hora</option>
                            <option value="Día">Día</option>
                            <option value="Jornada">Jornada</option>
                            <option value="Global">Global</option>
                        </select>
                    </div>
                    <div>
                        <label style="display: block; margin-bottom: 5px; font-weight: 600; font-size: 13px; color: #495057;">Cantidad <span style="color: #dc3545;">*</span></label>
                        <input type="number" id="campoCantidad" name="cantidad" step="0.01" min="0" value="1.00" required style="width: 100%; padding: 8px 12px; border: 1px solid #ced4da; border-radius: 4px; font-size: 14px;">
                    </div>
                    <div>
                        <label style="display: block; margin-bottom: 5px; font-weight: 600; font-size: 13px; color: #495057;">Precio Unitario <span style="color: #dc3545;">*</span></label>
                        <input type="number" id="campoPrecioUnitario" name="precio_unitario" step="0.01" min="0" value="0.00" required style="width: 100%; padding: 8px 12px; border: 1px solid #ced4da; border-radius: 4px; font-size: 14px;">
                    </div>
                </div>

                <!-- Subtotal + IVA + Total -->
                <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 15px; margin-bottom: 15px;">
                    <div>
                        <label style="display: block; margin-bottom: 5px; font-weight: 600; font-size: 13px; color: #495057;">Subtotal</label>
                        <input type="number" id="campoSubtotal" step="0.01" min="0" value="0.00" readonly style="width: 100%; padding: 8px 12px; border: 1px solid #ced4da; border-radius: 4px; font-size: 14px; background-color: #e9ecef;">
                    </div>
                    <div>
                        <label style="display: block; margin-bottom: 5px; font-weight: 600; font-size: 13px; color: #495057;">IVA</label>
                        <input type="number" id="campoIva" name="iva" step="0.01" min="0" value="0.00" style="width: 100%; padding: 8px 12px; border: 1px solid #ced4da; border-radius: 4px; font-size: 14px;">
                    </div>
                    <div>
                        <label style="display: block; margin-bottom: 5px; font-weight: 600; font-size: 13px; color: #495057;">Total</label>
                        <input type="number" id="campoTotal" step="0.01" min="0" value="0.00" readonly style="width: 100%; padding: 8px 12px; border: 1px solid #ced4da; border-radius: 4px; font-size: 14px; background-color: #e9ecef;">
                    </div>
                </div>

                <!-- Fecha Pago + Estatus Pago -->
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px;">
                    <div>
                        <label style="display: block; margin-bottom: 5px; font-weight: 600; font-size: 13px; color: #495057;">Fecha de Pago</label>
                        <input type="date" id="campoFechaPago" name="fecha_pago" style="width: 100%; padding: 8px 12px; border: 1px solid #ced4da; border-radius: 4px; font-size: 14px;">
                    </div>
                    <div>
                        <label style="display: block; margin-bottom: 5px; font-weight: 600; font-size: 13px; color: #495057;">Estatus de Pago</label>
                        <select id="campoEstatusPago" name="estatus_pago" style="width: 100%; padding: 8px 12px; border: 1px solid #ced4da; border-radius: 4px; font-size: 14px;">
                            <option value="pagado">Pagado</option>
                            <option value="pendiente" selected>Pendiente</option>
                            <option value="programado">Programado</option>
                            <option value="vencido">Vencido</option>
                        </select>
                    </div>
                </div>

                <!-- ✅ NUEVO: Forma de Pago + Referencia -->
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px;">
                    <div>
                        <label style="display: block; margin-bottom: 5px; font-weight: 600; font-size: 13px; color: #495057;">Forma de Pago</label>
                        <select id="campoFormaPago" name="forma_pago" style="width: 100%; padding: 8px 12px; border: 1px solid #ced4da; border-radius: 4px; font-size: 14px;">
                            <option value="">Seleccionar</option>
                            <option value="efectivo">Efectivo</option>
                            <option value="transferencia">Transferencia</option>
                            <option value="cheque">Cheque</option>
                            <option value="tarjeta">Tarjeta</option>
                            <option value="credito">Crédito</option>
                        </select>
                    </div>
                    <div>
                        <label style="display: block; margin-bottom: 5px; font-weight: 600; font-size: 13px; color: #495057;">Referencia de Pago</label>
                        <input type="text" id="campoReferenciaPago" name="referencia_pago" placeholder="Folio / número de operación" style="width: 100%; padding: 8px 12px; border: 1px solid #ced4da; border-radius: 4px; font-size: 14px;">
                    </div>
                </div>

                <!-- Observaciones -->
                <div style="margin-bottom: 20px;">
                    <label style="display: block; margin-bottom: 5px; font-weight: 600; font-size: 13px; color: #495057;">Observaciones</label>
                    <textarea id="campoObservaciones" name="observaciones" rows="2" placeholder="Observaciones adicionales" style="width: 100%; padding: 8px 12px; border: 1px solid #ced4da; border-radius: 4px; font-size: 14px; resize: vertical;"></textarea>
                </div>

                <div id="erroresAgregar" style="display: none; background-color: #f8d7da; border: 1px solid #f5c6cb; border-radius: 4px; padding: 10px 15px; margin-bottom: 15px; color: #721c24; font-size: 13px;"></div>

                <div style="display: flex; justify-content: flex-end; gap: 10px; border-top: 1px solid #dee2e6; padding-top: 20px;">
                    <button type="button" id="btnCancelarAgregar" style="padding: 8px 20px; background-color: #6c757d; color: white; border: none; border-radius: 4px; cursor: pointer; font-size: 14px;">Cancelar</button>
                    <button type="submit" id="btnGuardarAgregar" style="padding: 8px 20px; background-color: #28a745; color: white; border: none; border-radius: 4px; cursor: pointer; font-size: 14px; display: flex; align-items: center; gap: 5px;">
                        <i class="fas fa-save"></i> Guardar Costo
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ============================================================
     MODAL EDITAR COSTO DIRECTO
============================================================ -->
<div id="modalEditarCosto" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.6); z-index: 99999; align-items: center; justify-content: center;">
    <div style="background-color: white; border-radius: 12px; width: 90%; max-width: 900px; max-height: 90vh; overflow-y: auto; position: relative; z-index: 100000; box-shadow: 0 10px 40px rgba(0,0,0,0.3);">
        <div style="padding: 15px 20px; border-bottom: 1px solid #dee2e6; display: flex; justify-content: space-between; align-items: center; background: linear-gradient(135deg, #ffc107 0%, #d39e00 100%); border-radius: 12px 12px 0 0;">
            <h3 style="margin: 0; color: white; display: flex; align-items: center; gap: 10px;">
                <i class="fas fa-edit"></i> Editar Costo Directo
            </h3>
            <button id="btnCerrarModalEditar" style="background: rgba(255,255,255,0.2); border: none; font-size: 20px; cursor: pointer; color: white; width: 36px; height: 36px; border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                <i class="fas fa-times"></i>
            </button>
        </div>

        <div style="padding: 20px;">
            <form id="formEditarCosto">
                <input type="hidden" id="editId">
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px;">
                    <div>
                        <label style="display: block; margin-bottom: 5px; font-weight: 600; font-size: 13px; color: #495057;">Proyecto <span style="color: #dc3545;">*</span></label>
                        <select id="editProyecto" name="proyecto_id" required style="width: 100%; padding: 8px 12px; border: 1px solid #ced4da; border-radius: 4px; font-size: 14px;">
                            <option value="">Seleccionar proyecto</option>
                        </select>
                    </div>
                    <div>
                        <label style="display: block; margin-bottom: 5px; font-weight: 600; font-size: 13px; color: #495057;">Categoría <span style="color: #dc3545;">*</span></label>
                        <select id="editCategoria" name="categoria" required style="width: 100%; padding: 8px 12px; border: 1px solid #ced4da; border-radius: 4px; font-size: 14px;">
                            <option value="">Seleccionar categoría</option>
                            <option value="materiales">Materiales</option>
                            <option value="mano_obra">Mano de Obra</option>
                            <option value="maquinaria">Maquinaria</option>
                            <option value="subcontratos">Subcontratos</option>
                            <option value="equipos">Equipos</option>
                        </select>
                    </div>
                </div>

                <div style="margin-bottom: 15px;">
                    <label style="display: block; margin-bottom: 5px; font-weight: 600; font-size: 13px; color: #495057;">Concepto <span style="color: #dc3545;">*</span></label>
                    <input type="text" id="editConcepto" name="concepto" required placeholder="Ej. Concreto premezclado, Armado de acero, etc." style="width: 100%; padding: 8px 12px; border: 1px solid #ced4da; border-radius: 4px; font-size: 14px;">
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px;">
                    <div>
                        <label style="display: block; margin-bottom: 5px; font-weight: 600; font-size: 13px; color: #495057;">Fecha <span style="color: #dc3545;">*</span></label>
                        <input type="date" id="editFecha" name="fecha" required style="width: 100%; padding: 8px 12px; border: 1px solid #ced4da; border-radius: 4px; font-size: 14px;">
                    </div>
                    <div>
                        <label style="display: block; margin-bottom: 5px; font-weight: 600; font-size: 13px; color: #495057;">Proveedor (catálogo)</label>
                        <select id="editProveedor" name="proveedor_id" style="width: 100%; padding: 8px 12px; border: 1px solid #ced4da; border-radius: 4px; font-size: 14px;">
                            <option value="">Seleccionar proveedor</option>
                        </select>
                    </div>
                </div>

                <div style="margin-bottom: 15px;">
                    <label style="display: block; margin-bottom: 5px; font-weight: 600; font-size: 13px; color: #495057;">O escribir proveedor manualmente</label>
                    <input type="text" id="editProveedorNombre" name="proveedor_nombre" placeholder="Nombre del proveedor (si no está en la lista)" style="width: 100%; padding: 8px 12px; border: 1px solid #ced4da; border-radius: 4px; font-size: 14px;">
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px;">
                    <div>
                        <label style="display: block; margin-bottom: 5px; font-weight: 600; font-size: 13px; color: #495057;">RFC</label>
                        <input type="text" id="editRFC" name="rfc" placeholder="RFC del proveedor" style="width: 100%; padding: 8px 12px; border: 1px solid #ced4da; border-radius: 4px; font-size: 14px;">
                    </div>
                    <div>
                        <label style="display: block; margin-bottom: 5px; font-weight: 600; font-size: 13px; color: #495057;">Factura/Recibo</label>
                        <input type="text" id="editFactura" name="factura" placeholder="Número de factura o recibo" style="width: 100%; padding: 8px 12px; border: 1px solid #ced4da; border-radius: 4px; font-size: 14px;">
                    </div>
                </div>

                <div style="margin-bottom: 15px;">
                    <label style="display: block; margin-bottom: 5px; font-weight: 600; font-size: 13px; color: #495057;">Descripción</label>
                    <textarea id="editDescripcion" name="descripcion" rows="2" placeholder="Descripción detallada del concepto" style="width: 100%; padding: 8px 12px; border: 1px solid #ced4da; border-radius: 4px; font-size: 14px; resize: vertical;"></textarea>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 15px; margin-bottom: 15px;">
                    <div>
                        <label style="display: block; margin-bottom: 5px; font-weight: 600; font-size: 13px; color: #495057;">Unidad</label>
                        <select id="editUnidad" name="unidad" style="width: 100%; padding: 8px 12px; border: 1px solid #ced4da; border-radius: 4px; font-size: 14px;">
                            <option value="Pieza">Pieza</option>
                            <option value="Metro">Metro</option>
                            <option value="Metro2">Metro²</option>
                            <option value="Metro3">Metro³</option>
                            <option value="Kilogramo">Kilogramo</option>
                            <option value="Tonelada">Tonelada</option>
                            <option value="Litro">Litro</option>
                            <option value="Hora">Hora</option>
                            <option value="Día">Día</option>
                            <option value="Jornada">Jornada</option>
                            <option value="Global">Global</option>
                        </select>
                    </div>
                    <div>
                        <label style="display: block; margin-bottom: 5px; font-weight: 600; font-size: 13px; color: #495057;">Cantidad <span style="color: #dc3545;">*</span></label>
                        <input type="number" id="editCantidad" name="cantidad" step="0.01" min="0" required style="width: 100%; padding: 8px 12px; border: 1px solid #ced4da; border-radius: 4px; font-size: 14px;">
                    </div>
                    <div>
                        <label style="display: block; margin-bottom: 5px; font-weight: 600; font-size: 13px; color: #495057;">Precio Unitario <span style="color: #dc3545;">*</span></label>
                        <input type="number" id="editPrecioUnitario" name="precio_unitario" step="0.01" min="0" required style="width: 100%; padding: 8px 12px; border: 1px solid #ced4da; border-radius: 4px; font-size: 14px;">
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 15px; margin-bottom: 15px;">
                    <div>
                        <label style="display: block; margin-bottom: 5px; font-weight: 600; font-size: 13px; color: #495057;">Subtotal</label>
                        <input type="number" id="editSubtotal" step="0.01" min="0" readonly style="width: 100%; padding: 8px 12px; border: 1px solid #ced4da; border-radius: 4px; font-size: 14px; background-color: #e9ecef;">
                    </div>
                    <div>
                        <label style="display: block; margin-bottom: 5px; font-weight: 600; font-size: 13px; color: #495057;">IVA</label>
                        <input type="number" id="editIva" name="iva" step="0.01" min="0" style="width: 100%; padding: 8px 12px; border: 1px solid #ced4da; border-radius: 4px; font-size: 14px;">
                    </div>
                    <div>
                        <label style="display: block; margin-bottom: 5px; font-weight: 600; font-size: 13px; color: #495057;">Total</label>
                        <input type="number" id="editTotal" step="0.01" min="0" readonly style="width: 100%; padding: 8px 12px; border: 1px solid #ced4da; border-radius: 4px; font-size: 14px; background-color: #e9ecef;">
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px;">
                    <div>
                        <label style="display: block; margin-bottom: 5px; font-weight: 600; font-size: 13px; color: #495057;">Fecha de Pago</label>
                        <input type="date" id="editFechaPago" name="fecha_pago" style="width: 100%; padding: 8px 12px; border: 1px solid #ced4da; border-radius: 4px; font-size: 14px;">
                    </div>
                    <div>
                        <label style="display: block; margin-bottom: 5px; font-weight: 600; font-size: 13px; color: #495057;">Estatus de Pago</label>
                        <select id="editEstatusPago" name="estatus_pago" style="width: 100%; padding: 8px 12px; border: 1px solid #ced4da; border-radius: 4px; font-size: 14px;">
                            <option value="pagado">Pagado</option>
                            <option value="pendiente">Pendiente</option>
                            <option value="programado">Programado</option>
                            <option value="vencido">Vencido</option>
                        </select>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px;">
                    <div>
                        <label style="display: block; margin-bottom: 5px; font-weight: 600; font-size: 13px; color: #495057;">Forma de Pago</label>
                        <select id="editFormaPago" name="forma_pago" style="width: 100%; padding: 8px 12px; border: 1px solid #ced4da; border-radius: 4px; font-size: 14px;">
                            <option value="">Seleccionar</option>
                            <option value="efectivo">Efectivo</option>
                            <option value="transferencia">Transferencia</option>
                            <option value="cheque">Cheque</option>
                            <option value="tarjeta">Tarjeta</option>
                            <option value="credito">Crédito</option>
                        </select>
                    </div>
                    <div>
                        <label style="display: block; margin-bottom: 5px; font-weight: 600; font-size: 13px; color: #495057;">Referencia de Pago</label>
                        <input type="text" id="editReferenciaPago" name="referencia_pago" placeholder="Folio / número de operación" style="width: 100%; padding: 8px 12px; border: 1px solid #ced4da; border-radius: 4px; font-size: 14px;">
                    </div>
                </div>

                <div style="margin-bottom: 20px;">
                    <label style="display: block; margin-bottom: 5px; font-weight: 600; font-size: 13px; color: #495057;">Observaciones</label>
                    <textarea id="editObservaciones" name="observaciones" rows="2" placeholder="Observaciones adicionales" style="width: 100%; padding: 8px 12px; border: 1px solid #ced4da; border-radius: 4px; font-size: 14px; resize: vertical;"></textarea>
                </div>

                <!-- Documentos adjuntos -->
                <div style="margin-bottom: 20px; background-color: #f8f9fa; border: 1px solid #dee2e6; border-radius: 8px; padding: 12px;">
                    <label style="display: block; margin-bottom: 8px; font-weight: 600; font-size: 13px; color: #495057;">
                        <i class="fas fa-paperclip" style="color: #083CAE;"></i> Documentos adjuntos
                    </label>
                    <div style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap; margin-bottom: 10px;">
                        <button type="button" id="btnSubirDocumentoEditar" style="padding: 8px 14px; background-color: #083CAE; color: white; border: none; border-radius: 4px; cursor: pointer; font-size: 13px; display: flex; align-items: center; gap: 6px;">
                            <i class="fas fa-upload"></i> Adjuntar documento
                        </button>
                        <input type="file" id="editDocumentosInput" multiple style="display: none;">
                        <span style="font-size: 12px; color: #6c757d;">PDF, JPG, PNG, DOC, XLS — máx. 10MB c/u</span>
                    </div>
                    <div id="listaDocumentosEditar" style="display: flex; gap: 8px; flex-wrap: wrap;"></div>
                </div>

                <div id="erroresEditar" style="display: none; background-color: #f8d7da; border: 1px solid #f5c6cb; border-radius: 4px; padding: 10px 15px; margin-bottom: 15px; color: #721c24; font-size: 13px;"></div>

                <div style="display: flex; justify-content: flex-end; gap: 10px; border-top: 1px solid #dee2e6; padding-top: 20px;">
                    <button type="button" id="btnCancelarEditar" style="padding: 8px 20px; background-color: #6c757d; color: white; border: none; border-radius: 4px; cursor: pointer; font-size: 14px;">Cancelar</button>
                    <button type="submit" style="padding: 8px 20px; background-color: #ffc107; color: #856404; border: none; border-radius: 4px; cursor: pointer; font-size: 14px; display: flex; align-items: center; gap: 5px;">
                        <i class="fas fa-save"></i> Actualizar Costo
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ============================================================
     MODAL VER DETALLE
============================================================ -->
<div id="modalVerDetalle" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.6); z-index: 99999; align-items: center; justify-content: center;">
    <div style="background-color: white; border-radius: 12px; width: 90%; max-width: 700px; max-height: 80vh; overflow-y: auto; position: relative; z-index: 100000; box-shadow: 0 10px 40px rgba(0,0,0,0.3);">
        <div style="padding: 15px 20px; border-bottom: 1px solid #dee2e6; display: flex; justify-content: space-between; align-items: center; background: linear-gradient(135deg, #2378e1 0%, #1a5cb0 100%); border-radius: 12px 12px 0 0;">
            <h3 style="margin: 0; color: white; display: flex; align-items: center; gap: 10px;">
                <i class="fas fa-info-circle"></i> <span id="modalTitulo">Detalle de Costo Directo</span>
            </h3>
            <button id="btnCerrarModalDetalle" style="background: rgba(255,255,255,0.2); border: none; font-size: 20px; cursor: pointer; color: white; width: 36px; height: 36px; border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div style="padding: 20px;" id="modalContenidoDetalle"></div>
    </div>
</div>

<!-- ============================================================
     MODAL SELECTOR DE COLUMNAS
============================================================ -->
<div id="modalColumnas" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.6); z-index: 99999; align-items: center; justify-content: center;">
    <div style="background-color: white; border-radius: 12px; width: 90%; max-width: 500px; max-height: 80vh; overflow-y: auto; position: relative; z-index: 100000; box-shadow: 0 10px 40px rgba(0,0,0,0.3);">
        <div style="padding: 15px 20px; border-bottom: 1px solid #dee2e6; display: flex; justify-content: space-between; align-items: center; background: linear-gradient(135deg, #083CAE 0%, #052a7a 100%); border-radius: 12px 12px 0 0;">
            <h3 style="margin: 0; color: white; display: flex; align-items: center; gap: 10px;">
                <i class="fas fa-columns"></i> Seleccionar Columnas
            </h3>
            <button id="btnCerrarModalColumnas" style="background: rgba(255,255,255,0.2); border: none; font-size: 20px; cursor: pointer; color: white; width: 36px; height: 36px; border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div style="padding: 20px;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; padding-bottom: 10px; border-bottom: 1px solid #dee2e6;">
                <span style="font-size: 13px; color: #6c757d;">Selecciona las columnas que deseas visualizar</span>
                <div style="display: flex; gap: 10px;">
                    <button type="button" id="btnSeleccionarTodasColumnas" style="background: none; border: none; color: #083CAE; cursor: pointer; font-size: 12px; font-weight: 600;">Todas</button>
                    <button type="button" id="btnRestablecerColumnas" style="background: none; border: none; color: #6c757d; cursor: pointer; font-size: 12px;">Restablecer</button>
                </div>
            </div>
            <div id="listaColumnasModal" style="display: grid; grid-template-columns: 1fr 1fr; gap: 8px;"></div>
            <div style="display: flex; justify-content: flex-end; gap: 10px; border-top: 1px solid #dee2e6; padding-top: 20px; margin-top: 20px;">
                <button type="button" id="btnAplicarColumnas" style="padding: 8px 20px; background-color: #083CAE; color: white; border: none; border-radius: 4px; cursor: pointer; font-size: 14px; display: flex; align-items: center; gap: 5px;">
                    <i class="fas fa-check"></i> Aplicar
                </button>
            </div>
        </div>
    </div>
</div>

<style>
    .semaforo .card-header { background-color: #f4f6f9; border-bottom: 2px solid #083CAE; }
    .semaforo .card-header h2 { color: #083CAE !important; }
    .custom-card { transition: transform 0.2s, box-shadow 0.2s; height: 100%; }
    .custom-card:hover { transform: translateY(-3px); box-shadow: 0 8px 16px rgba(8, 60, 174, 0.15) !important; border-color: #083CAE !important; }
    .table th { white-space: nowrap; font-size: 12px; background-color: #2378e1 !important; color: white; font-weight: 600; padding: 10px 4px; }
    .table td { white-space: nowrap; font-size: 12px; padding: 10px 4px; color: #000000 !important; }
    #tablaBody tr:nth-child(odd) { background-color: #ffffff; }
    #tablaBody tr:nth-child(even) { background-color: #f2f2f2; }
    #tablaBody tr:hover { background-color: #e0e0e0; }

    .badge { font-size: 11px; font-weight: 600; padding: 4px 8px; display: inline-block; border-radius: 3px; }
    .badge-pagado { background-color: #28a745; color: white; }
    .badge-pendiente { background-color: #ffc107; color: black; }
    .badge-programado { background-color: #17a2b8; color: white; }
    .badge-vencido { background-color: #dc3545; color: white; }

    tfoot td { font-weight: bold; background-color: #e9ecef !important; border-top: 2px solid #083CAE; color: #000000 !important; }

    .toast-notification { position: fixed; bottom: 20px; right: 20px; z-index: 100000; animation: slideIn 0.3s ease; padding: 12px 20px; border-radius: 8px; margin-bottom: 10px; box-shadow: 0 4px 12px rgba(0,0,0,0.15); font-size: 14px; }
    .toast-notification.success { background-color: #28a745; color: white; }
    .toast-notification.error { background-color: #dc3545; color: white; }
    .toast-notification.warning { background-color: #ffc107; color: #333; }

    @keyframes slideIn { from { transform: translateX(100%); opacity: 0; } to { transform: translateX(0); opacity: 1; } }

    [draggable="true"] { cursor: grab; }
    [draggable="true"]:active { cursor: grabbing; opacity: 0.7; }
    .columna-agrupada { display: inline-flex; align-items: center; padding: 4px 10px; background-color: #f0f4ff; border-radius: 16px; color: #2378e1; font-size: 12px; margin: 2px; border: 1px solid #2378e1; }
    .columna-agrupada .remover { margin-left: 6px; cursor: pointer; font-size: 14px; font-weight: bold; color: #2378e1; }
    .columna-agrupada .remover:hover { opacity: 0.7; }
    .fila-grupo { background-color: #f0f7ff !important; font-weight: 500; cursor: pointer; }
    .fila-grupo:hover { background-color: #e1f0ff !important; }
    .fila-grupo td:first-child i { transition: transform 0.2s; margin-right: 8px; }
    .fila-grupo:not(.expandido) td:first-child i { transform: rotate(-90deg); }
    .fila-detalle { background-color: #ffffff !important; }
    .fila-detalle td { border-top: none !important; }
    .fila-detalle td:first-child { padding-left: 30px !important; }
    .drag-over #grupoColumnas { background-color: rgba(35, 120, 225, 0.1); border-radius: 4px; }

    #filtroProyectosDropdown { min-width: 250px; }
    #filtroProyectosLista label { display: flex; align-items: center; padding: 4px 12px; cursor: pointer; font-size: 13px; transition: background 0.2s; }
    #filtroProyectosLista label:hover { background-color: #f0f4ff; }
    #filtroProyectosLista input[type="checkbox"] { margin-right: 8px; cursor: pointer; }

    .columna-oculta { display: none !important; }

    .th-sortable { transition: background-color 0.2s; }
    .th-sortable:hover { background-color: #1a5cb0 !important; }
    .sort-indicator { font-size: 10px; margin-left: 4px; opacity: 0.9; }
    .th-sortable.sort-asc .sort-indicator::after { content: '▲'; color: #ffc107; }
    .th-sortable.sort-desc .sort-indicator::after { content: '▼'; color: #ffc107; }
    .th-sortable:not(.sort-asc):not(.sort-desc) .sort-indicator::after { content: '⇅'; opacity: 0.4; }

    .columna-item { display: flex; align-items: center; padding: 6px 10px; border-radius: 4px; cursor: pointer; transition: background 0.15s; font-size: 13px; }
    .columna-item:hover { background-color: #f0f4ff; }
    .columna-item input[type="checkbox"] { margin-right: 8px; cursor: pointer; }

    .doc-chip { display: inline-flex; align-items: center; gap: 6px; padding: 4px 10px; background: #f0f4ff; border: 1px solid #083CAE; border-radius: 16px; font-size: 12px; color: #083CAE; }
    .doc-chip a { color: #083CAE; text-decoration: none; }
    .doc-chip .del { color: #dc3545; cursor: pointer; }

    @media (max-width: 768px) {
        input[type="date"] { width: 100% !important; }
        input#buscador { width: 100% !important; }
        #proyectoFilterContainer { min-width: 100% !important; }
        #filtroProyectosDropdown { min-width: 100% !important; }
        #paginacionContainer { flex-direction: column; align-items: flex-start; }
        #modalAgregarCosto > div, #modalEditarCosto > div, #modalVerDetalle > div, #modalColumnas > div { width: 95%; margin: 10px; }
        #listaColumnasModal { grid-template-columns: 1fr !important; }
    }
</style>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

<script>
    // ============================================
    // CONFIGURACIÓN
    // ============================================
    const API_BASE = '/proyectos/costos-directos';
    let currentPage = 1;
    let totalPages = 1;
    let columnasAgrupadas = [];
    let expandedGroups = new Set();
    let proyectosLista = [];

    let ultimosDatos = [];
    let ultimaPaginacion = null;

    let currentSortBy = 'fecha';
    let currentSortDir = 'desc';

    const COLUMNAS_DISPONIBLES = [
        { key: 'proyecto', label: 'Proyecto', sortable: true },
        { key: 'categoria', label: 'Categoría', sortable: true },
        { key: 'concepto', label: 'Concepto', sortable: true },
        { key: 'fecha', label: 'Fecha', sortable: true },
        { key: 'proveedor', label: 'Proveedor', sortable: true },
        { key: 'rfc', label: 'RFC', sortable: true },
        { key: 'factura', label: 'Factura/Recibo', sortable: true },
        { key: 'descripcion', label: 'Descripción', sortable: true },
        { key: 'unidad', label: 'Unidad', sortable: true },
        { key: 'cantidad', label: 'Cantidad', sortable: true },
        { key: 'precio_unitario', label: 'Precio Unit.', sortable: true },
        { key: 'subtotal', label: 'Subtotal', sortable: true },
        { key: 'iva', label: 'IVA', sortable: true },
        { key: 'total', label: 'Total', sortable: true },
        { key: 'fecha_pago', label: 'Fecha Pago', sortable: true },
        { key: 'estatus_pago', label: 'Estatus Pago', sortable: true },
        { key: 'observaciones', label: 'Observaciones', sortable: true }
    ];

    const STORAGE_KEY_COLUMNAS = 'costos_directos_columnas_visibles';

    let columnasVisibles = cargarColumnasVisibles();

    let currentFilters = {
        busqueda: '',
        proyecto_id: [],
        categoria: 'todos',
        estatus_pago: '',
        forma_pago: '',
        fecha_inicio: '',
        fecha_fin: '',
        sort_by: currentSortBy,
        sort_dir: currentSortDir,
        page: 1,
        per_page: 10
    };

    // ============================================
    // HELPERS
    // ============================================
    function fechaLocalISO(date) {
        const y = date.getFullYear();
        const m = String(date.getMonth() + 1).padStart(2, '0');
        const d = String(date.getDate()).padStart(2, '0');
        return `${y}-${m}-${d}`;
    }

    function getCSRFToken() {
        return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    }

    function escapeHtml(value) {
        if (value === null || value === undefined) return '';
        return String(value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    // ============================================
    // COLUMNAS VISIBLES
    // ============================================
    function cargarColumnasVisibles() {
        try {
            const saved = localStorage.getItem(STORAGE_KEY_COLUMNAS);
            if (saved) {
                const arr = JSON.parse(saved);
                if (Array.isArray(arr) && arr.length > 0) {
                    const keysValidas = COLUMNAS_DISPONIBLES.map(c => c.key);
                    return arr.filter(k => keysValidas.includes(k));
                }
            }
        } catch (e) { console.warn('[CostosDirectos] Error leyendo columnas:', e); }
        return COLUMNAS_DISPONIBLES.map(c => c.key);
    }

    function guardarColumnasVisibles() {
        try { localStorage.setItem(STORAGE_KEY_COLUMNAS, JSON.stringify(columnasVisibles)); }
        catch (e) { console.warn('[CostosDirectos] Error guardando columnas:', e); }
    }

    function aplicarColumnasVisibles() {
        document.querySelectorAll('#tablaHeadersRow th[data-columna]').forEach(th => {
            const key = th.dataset.columna;
            if (key === 'acciones') return;
            th.classList.toggle('columna-oculta', !columnasVisibles.includes(key));
        });

        document.querySelectorAll('#tablaBody tr').forEach(tr => {
            tr.querySelectorAll('td[data-columna]').forEach(td => {
                const key = td.dataset.columna;
                if (key === 'acciones') return;
                td.classList.toggle('columna-oculta', !columnasVisibles.includes(key));
            });
        });

        actualizarColspanGrupos();
        actualizarTfootColspan();
    }

    function actualizarColspanGrupos() {
        const colspan = columnasVisibles.length + 1;
        document.querySelectorAll('#tablaBody .fila-grupo td[colspan]').forEach(td => {
            td.colSpan = colspan;
        });
    }

    function actualizarTfootColspan() {
        const columnasAntesDeSubtotal = ['proyecto','categoria','concepto','fecha','proveedor','rfc','factura','descripcion','unidad','cantidad','precio_unitario'];
        const columnasDespuesDeTotal = ['fecha_pago','estatus_pago','observaciones'];

        let colspanInicio = columnasAntesDeSubtotal.filter(k => columnasVisibles.includes(k)).length;
        let colspanFin = columnasDespuesDeTotal.filter(k => columnasVisibles.includes(k)).length;

        const subtotalVisible = columnasVisibles.includes('subtotal');
        const ivaVisible = columnasVisibles.includes('iva');
        const totalVisible = columnasVisibles.includes('total');

        if (!subtotalVisible) colspanInicio += 1;
        if (!ivaVisible) colspanFin += 1;
        if (!totalVisible) colspanFin += 1;

        const footColspan = document.getElementById('footColspan');
        const footColspanRest = document.getElementById('footColspanRest');
        if (footColspan) footColspan.colSpan = Math.max(1, colspanInicio);
        if (footColspanRest) footColspanRest.colSpan = Math.max(0, colspanFin);

        const sumSubtotal = document.getElementById('sumSubtotal');
        const sumIva = document.getElementById('sumIva');
        const sumTotal = document.getElementById('sumTotal');
        if (sumSubtotal) sumSubtotal.style.display = subtotalVisible ? '' : 'none';
        if (sumIva) sumIva.style.display = ivaVisible ? '' : 'none';
        if (sumTotal) sumTotal.style.display = totalVisible ? '' : 'none';
    }

    function renderizarListaColumnasModal() {
        const cont = document.getElementById('listaColumnasModal');
        if (!cont) return;
        cont.innerHTML = '';
        COLUMNAS_DISPONIBLES.forEach(col => {
            const checked = columnasVisibles.includes(col.key) ? 'checked' : '';
            const item = document.createElement('label');
            item.className = 'columna-item';
            item.innerHTML = `<input type="checkbox" value="${col.key}" ${checked}><span>${escapeHtml(col.label)}</span>`;
            cont.appendChild(item);
        });
    }

    function aplicarSeleccionColumnas() {
        const checkboxes = document.querySelectorAll('#listaColumnasModal input[type="checkbox"]:checked');
        const nuevas = [];
        checkboxes.forEach(cb => nuevas.push(cb.value));

        if (nuevas.length === 0) {
            mostrarNotificacion('Debes seleccionar al menos una columna', 'warning');
            return;
        }

        columnasVisibles = nuevas;
        guardarColumnasVisibles();
        aplicarColumnasVisibles();
        cerrarModalColumnas();
        mostrarNotificacion('Columnas actualizadas', 'success');
    }

    function abrirModalColumnas() {
        renderizarListaColumnasModal();
        abrirModal('modalColumnas');
    }

    function cerrarModalColumnas() { cerrarModal('modalColumnas'); }
    function seleccionarTodasColumnas() {
        document.querySelectorAll('#listaColumnasModal input[type="checkbox"]').forEach(cb => cb.checked = true);
    }
    function restablecerColumnas() {
        document.querySelectorAll('#listaColumnasModal input[type="checkbox"]').forEach(cb => cb.checked = true);
        mostrarNotificacion('Selección restablecida (recuerda Aplicar)', 'info');
    }

    // ============================================
    // ORDENAMIENTO
    // ============================================
    function setupSortHeaders() {
        document.querySelectorAll('#tablaHeadersRow th.th-sortable').forEach(th => {
            th.addEventListener('click', function() {
                const key = this.dataset.columna;
                if (!key) return;

                if (currentSortBy === key) {
                    currentSortDir = currentSortDir === 'asc' ? 'desc' : 'asc';
                } else {
                    currentSortBy = key;
                    currentSortDir = 'asc';
                }

                currentFilters.sort_by = currentSortBy;
                currentFilters.sort_dir = currentSortDir;
                currentFilters.page = 1;

                actualizarIndicadoresSort();
                cargarCostos();
            });
        });
    }

    function actualizarIndicadoresSort() {
        document.querySelectorAll('#tablaHeadersRow th.th-sortable').forEach(th => {
            th.classList.remove('sort-asc', 'sort-desc');
            if (th.dataset.columna === currentSortBy) {
                th.classList.add(currentSortDir === 'asc' ? 'sort-asc' : 'sort-desc');
            }
        });
    }

    // ============================================
    // CARGA
    // ============================================
    async function cargarCostos() {
        mostrarLoading(true);
        try {
            if (!currentFilters.fecha_inicio) {
                const hoy = new Date();
                const seisMesesAtras = new Date();
                seisMesesAtras.setMonth(hoy.getMonth() - 6);
                currentFilters.fecha_inicio = fechaLocalISO(seisMesesAtras);
                currentFilters.fecha_fin = fechaLocalISO(hoy);
                document.getElementById('fechaInicio').value = currentFilters.fecha_inicio;
                document.getElementById('fechaFin').value = currentFilters.fecha_fin;
            }

            const proyectosSeleccionados = getProyectosSeleccionados();
            currentFilters.proyecto_id = proyectosSeleccionados;

            const params = new URLSearchParams();
            params.append('busqueda', currentFilters.busqueda || '');
            params.append('categoria', currentFilters.categoria || 'todos');
            params.append('estatus_pago', currentFilters.estatus_pago || '');
            params.append('forma_pago', currentFilters.forma_pago || '');
            params.append('fecha_inicio', currentFilters.fecha_inicio || '');
            params.append('fecha_fin', currentFilters.fecha_fin || '');
            params.append('sort_by', currentFilters.sort_by || 'fecha');
            params.append('sort_dir', currentFilters.sort_dir || 'desc');
            params.append('page', currentFilters.page || 1);
            params.append('per_page', currentFilters.per_page || 10);

            if (proyectosSeleccionados.length > 0) {
                proyectosSeleccionados.forEach(id => params.append('proyecto_id[]', id));
            }

            const response = await fetch(`${API_BASE}?${params.toString()}`, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': getCSRFToken()
                },
                credentials: 'same-origin',
                cache: 'no-store'
            });

            if (!response.ok) throw new Error(`HTTP ${response.status}`);

            const result = await response.json();

            if (result.success) {
                const data = result.data.data || [];
                const pagination = result.data;

                ultimosDatos = data;
                ultimaPaginacion = pagination;

                actualizarEstadisticas(result.estadisticas);
                renderizarTabla(data);
                calcularTotales(data);
                actualizarPaginacion(pagination);
                actualizarIndicadoresSort();

                currentPage = pagination.current_page || 1;
                totalPages = pagination.last_page || 1;
            } else {
                mostrarNotificacion(result.message || 'Error al cargar datos', 'error');
                limpiarTablaEnError();
            }
        } catch (error) {
            console.error('[CostosDirectos] Error:', error);
            mostrarNotificacion('Error al cargar los costos: ' + error.message, 'error');
            limpiarTablaEnError();
        } finally {
            mostrarLoading(false);
        }
    }

    function limpiarTablaEnError() {
        ultimosDatos = [];
        renderizarTabla([]);
        calcularTotales([]);
        actualizarEstadisticas({ total_directos: 0, total_materiales: 0, total_mano_obra: 0, total_maquinaria: 0 });
    }

    // ============================================
    // FILTRO PROYECTOS
    // ============================================
    function getProyectosSeleccionados() {
        const checkboxes = document.querySelectorAll('#filtroProyectosLista input[type="checkbox"]:checked');
        const selected = [];
        checkboxes.forEach(cb => { if (cb.value) selected.push(cb.value); });
        return selected;
    }

    function actualizarLabelProyectos() {
        const total = document.querySelectorAll('#filtroProyectosLista input[type="checkbox"]').length;
        const selected = getProyectosSeleccionados().length;
        const label = document.getElementById('filtroProyectosLabel');
        if (selected === 0 || selected === total) {
            label.textContent = 'Todos los proyectos';
        } else {
            label.textContent = `${selected} proyecto${selected > 1 ? 's' : ''} seleccionado${selected > 1 ? 's' : ''}`;
        }
    }

    function toggleDropdown() {
        const dropdown = document.getElementById('filtroProyectosDropdown');
        dropdown.style.display = dropdown.style.display === 'block' ? 'none' : 'block';
    }
    function cerrarDropdown() {
        document.getElementById('filtroProyectosDropdown').style.display = 'none';
    }

    function renderizarCheckboxesProyectos(proyectos, preservarSeleccion = true) {
        const lista = document.getElementById('filtroProyectosLista');
        const seleccionadosPrevios = preservarSeleccion ? getProyectosSeleccionados() : [];

        lista.innerHTML = '';
        if (!proyectos || proyectos.length === 0) {
            lista.innerHTML = '<div style="padding: 8px 12px; color: #6c757d; font-size: 13px;">No hay proyectos disponibles</div>';
            return;
        }

        proyectos.forEach(proyecto => {
            const checked = seleccionadosPrevios.includes(String(proyecto.id)) ? 'checked' : '';
            const label = document.createElement('label');
            label.innerHTML = `
                <input type="checkbox" value="${escapeHtml(proyecto.id)}" ${checked}>
                <span>${escapeHtml(proyecto.nombre_completo || proyecto.nombre)}</span>
            `;
            lista.appendChild(label);
        });

        actualizarLabelProyectos();
    }

    function filtrarProyectosLista(busqueda) {
        const labels = document.querySelectorAll('#filtroProyectosLista label');
        const term = busqueda.toLowerCase().trim();
        labels.forEach(label => {
            const text = label.textContent.toLowerCase();
            label.style.display = text.includes(term) ? 'flex' : 'none';
        });
    }

    function seleccionarTodosProyectos() {
        document.querySelectorAll('#filtroProyectosLista label:not([style*="display: none"])').forEach(label => {
            const cb = label.querySelector('input[type="checkbox"]');
            if (cb) cb.checked = true;
        });
        actualizarLabelProyectos();
        aplicarFiltrosGenerales();
    }

    function deseleccionarTodosProyectos() {
        document.querySelectorAll('#filtroProyectosLista input[type="checkbox"]').forEach(cb => cb.checked = false);
        actualizarLabelProyectos();
        aplicarFiltrosGenerales();
    }

    function aplicarFiltrosGenerales() {
        currentFilters.page = 1;
        cargarCostos();
    }

    // ============================================
    // CATÁLOGOS
    // ============================================
    async function cargarCatalogos() {
        try {
            const proyectosResp = await fetch(`${API_BASE}/catalogos/proyectos`, {
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': getCSRFToken() },
                credentials: 'same-origin', cache: 'no-store'
            });
            const proyectosResult = await proyectosResp.json();

            if (proyectosResult.success) {
                const options = proyectosResult.data.map(p =>
                    `<option value="${escapeHtml(p.id)}">${escapeHtml(p.nombre_completo || p.nombre)}</option>`
                ).join('');
                document.getElementById('campoProyecto').innerHTML = `<option value="">Seleccionar proyecto</option>${options}`;
                document.getElementById('editProyecto').innerHTML = `<option value="">Seleccionar proyecto</option>${options}`;

                proyectosLista = proyectosResult.data;
                renderizarCheckboxesProyectos(proyectosLista, true);
            }

            const proveedoresResp = await fetch(`${API_BASE}/catalogos/proveedores?incluir_inactivos=1`, {
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': getCSRFToken() },
                credentials: 'same-origin', cache: 'no-store'
            });
            const proveedoresResult = await proveedoresResp.json();

            if (proveedoresResult.success) {
                const options = proveedoresResult.data.map(p => {
                    const sufijo = p.activo ? '' : ' (inactivo)';
                    return `<option value="${escapeHtml(p.id)}">${escapeHtml(p.nombre)}${p.rfc ? ' - ' + escapeHtml(p.rfc) : ''}${sufijo}</option>`;
                }).join('');
                document.getElementById('campoProveedor').innerHTML = `<option value="">Seleccionar proveedor</option>${options}`;
                document.getElementById('editProveedor').innerHTML = `<option value="">Seleccionar proveedor</option>${options}`;
            }
        } catch (error) {
            console.error('[CostosDirectos] Error cargando catálogos:', error);
        }
    }

    // ============================================
    // RENDER
    // ============================================
    function renderizarTabla(costos) {
        const tbody = document.getElementById('tablaBody');
        const sinDatos = document.getElementById('sinDatosMensaje');
        const tablaContainer = document.getElementById('tablaContainer');

        if (!tbody) return;

        const { grupos } = agruparDatos(costos, columnasAgrupadas);
        const hayGrupos = grupos.length > 0 && columnasAgrupadas.length > 0;

        tbody.innerHTML = '';

        if (!costos || costos.length === 0) {
            sinDatos.style.display = 'block';
            sinDatos.querySelector('h3').textContent = 'Sin datos';
            sinDatos.querySelector('p').textContent = 'No hay registros para mostrar';
            tablaContainer.style.display = 'none';
            document.getElementById('tablaFoot').style.display = 'none';
            return;
        }

        sinDatos.style.display = 'none';
        tablaContainer.style.display = 'block';

        if (hayGrupos) {
            document.getElementById('tablaFoot').style.display = 'none';

            grupos.forEach(grupo => {
                const grupoRow = document.createElement('tr');
                grupoRow.className = 'fila-grupo';
                grupoRow.dataset.grupoId = grupo.id;
                if (expandedGroups.has(grupo.id)) grupoRow.classList.add('expandido');

                const colspan = columnasVisibles.length + 1;
                grupoRow.innerHTML = `
                    <td style="border: 1px solid #dee2e6; padding: 10px 4px;" colspan="${colspan}">
                        <div style="display: flex; align-items: center; justify-content: space-between;">
                            <div>
                                <i class="fas fa-caret-right" style="margin-right: 8px; color: #2378e1;"></i>
                                <strong style="color: #2378e1;">${escapeHtml(grupo.valor)}</strong>
                                <span style="color: #6c757d; font-size: 11px; margin-left: 10px;">
                                    (${grupo.items.length} registros - Total: ${formatCurrency(grupo.totalGeneral)})
                                </span>
                            </div>
                        </div>
                    </td>
                `;
                tbody.appendChild(grupoRow);

                if (expandedGroups.has(grupo.id)) {
                    grupo.items.forEach(item => tbody.appendChild(crearFilaDetalle(item)));
                }
            });
        } else {
            document.getElementById('tablaFoot').style.display = 'table-footer-group';
            costos.forEach(item => tbody.appendChild(crearFila(item)));
        }

        aplicarColumnasVisibles();
        actualizarIndicadoresSort();
    }

    function crearFila(item) {
        const row = document.createElement('tr');
        const badgeClass = getEstatusBadge(item.estatus_pago);

        const cantidad = parseFloat(item.cantidad) || 0;
        const precioUnitario = parseFloat(item.precio_unitario) || 0;
        const subtotal = parseFloat(item.subtotal) || 0;
        const iva = parseFloat(item.iva) || 0;
        const total = parseFloat(item.total) || 0;

        const nombreProveedor = item.nombre_proveedor || item.proveedor_nombre || item.proveedor?.nombre || '-';

        row.innerHTML = `
            <td data-columna="proyecto" style="padding: 10px 4px;">${escapeHtml(item.proyecto?.nombre || '-')}</td>
            <td data-columna="categoria" style="padding: 10px 4px;">${escapeHtml(item.categoria_nombre || '-')}</td>
            <td data-columna="concepto" style="padding: 10px 4px;">${escapeHtml(item.concepto || '-')}</td>
            <td data-columna="fecha" style="padding: 10px 4px;">${formatDate(item.fecha)}</td>
            <td data-columna="proveedor" style="padding: 10px 4px;">${escapeHtml(nombreProveedor)}</td>
            <td data-columna="rfc" style="padding: 10px 4px;">${escapeHtml(item.rfc || '-')}</td>
            <td data-columna="factura" style="padding: 10px 4px;">${escapeHtml(item.factura || '-')}</td>
            <td data-columna="descripcion" style="padding: 10px 4px;">${escapeHtml(item.descripcion || '-')}</td>
            <td data-columna="unidad" style="padding: 10px 4px;">${escapeHtml(item.unidad || '-')}</td>
            <td data-columna="cantidad" style="padding: 10px 4px; text-align: right;">${cantidad ? cantidad.toFixed(2) : '-'}</td>
            <td data-columna="precio_unitario" style="padding: 10px 4px; text-align: right;">${precioUnitario ? formatCurrency(precioUnitario) : '-'}</td>
            <td data-columna="subtotal" style="padding: 10px 4px; text-align: right;">${subtotal ? formatCurrency(subtotal) : '-'}</td>
            <td data-columna="iva" style="padding: 10px 4px; text-align: right;">${iva ? formatCurrency(iva) : '-'}</td>
            <td data-columna="total" style="padding: 10px 4px; text-align: right; font-weight: 600; color: #083CAE;">${total ? formatCurrency(total) : '-'}</td>
            <td data-columna="fecha_pago" style="padding: 10px 4px;">${formatDate(item.fecha_pago)}</td>
            <td data-columna="estatus_pago" style="padding: 10px 4px;"><span class="badge ${badgeClass}">${escapeHtml(item.estatus_nombre || '-')}</span></td>
            <td data-columna="observaciones" style="padding: 10px 4px;">${escapeHtml(item.observaciones || '-')}</td>
            <td data-columna="acciones" style="padding: 10px 4px; background-color: white; position: sticky; right: 0;">
                <div style="display: flex; gap: 8px; justify-content: center;">
                    <i class="fas fa-eye" style="color: #083CAE; cursor: pointer; font-size: 14px;" title="Ver detalle" onclick="verDetalle(${item.id})"></i>
                    <i class="fas fa-edit" style="color: #083CAE; cursor: pointer; font-size: 14px;" title="Editar" onclick="editarCosto(${item.id})"></i>
                    <i class="fas fa-trash-alt" style="color: #dc3545; cursor: pointer; font-size: 14px;" title="Eliminar" onclick="eliminarCosto(${item.id})"></i>
                </div>
            </td>
        `;
        return row;
    }

    function crearFilaDetalle(item) {
        const row = crearFila(item);
        row.classList.add('fila-detalle');
        const firstTd = row.querySelector('td');
        if (firstTd) firstTd.style.paddingLeft = '30px';
        return row;
    }

    function actualizarEstadisticas(stats) {
        if (!stats) return;
        document.getElementById('totalDirectos').textContent = formatCurrency(stats.total_directos || 0);
        document.getElementById('totalMateriales').textContent = formatCurrency(stats.total_materiales || 0);
        document.getElementById('totalManoObra').textContent = formatCurrency(stats.total_mano_obra || 0);
        document.getElementById('totalMaquinaria').textContent = formatCurrency(stats.total_maquinaria || 0);
    }

    function calcularTotales(costos) {
        let totalSubtotal = 0, totalIva = 0, totalGeneral = 0;
        costos.forEach(item => {
            totalSubtotal += parseFloat(item.subtotal) || 0;
            totalIva += parseFloat(item.iva) || 0;
            totalGeneral += parseFloat(item.total) || 0;
        });
        document.getElementById('sumSubtotal').textContent = formatCurrency(totalSubtotal);
        document.getElementById('sumIva').textContent = formatCurrency(totalIva);
        document.getElementById('sumTotal').textContent = formatCurrency(totalGeneral);
    }

    function actualizarPaginacion(pagination) {
        if (!pagination) return;
        document.getElementById('paginaActual').textContent = pagination.current_page || 1;
        document.getElementById('totalPaginas').textContent = `de ${pagination.last_page || 1}`;
        document.getElementById('paginacionInfo').textContent =
            `Mostrando ${pagination.from || 0}-${pagination.to || 0} de ${pagination.total || 0} registros`;
    }

    // ============================================
    // AUX
    // ============================================
    function formatCurrency(amount) {
        return '$' + parseFloat(amount || 0).toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ',');
    }

    function formatDate(dateString) {
        if (!dateString) return '-';
        try {
            const match = String(dateString).match(/^(\d{4})-(\d{2})-(\d{2})/);
            if (match) {
                const [_, y, m, d] = match;
                return `${d}/${m}/${y}`;
            }
            return new Date(dateString).toLocaleDateString('es-MX');
        } catch { return '-'; }
    }

    function getEstatusBadge(estatus) {
        const badges = {
            'pagado': 'badge-pagado', 'pendiente': 'badge-pendiente',
            'programado': 'badge-programado', 'vencido': 'badge-vencido'
        };
        return badges[estatus] || 'badge-pendiente';
    }

    function mostrarLoading(show) {
        document.getElementById('loadingSpinner').style.display = show ? 'block' : 'none';
    }

    function mostrarNotificacion(mensaje, tipo = 'success') {
        const notificacion = document.createElement('div');
        notificacion.className = `toast-notification ${tipo}`;
        let icono = 'fa-check-circle';
        if (tipo === 'error') icono = 'fa-exclamation-circle';
        else if (tipo === 'warning') icono = 'fa-exclamation-triangle';
        notificacion.innerHTML = `<i class="fas ${icono}"></i> ${escapeHtml(mensaje)}`;
        document.body.appendChild(notificacion);
        setTimeout(() => notificacion.remove(), 3500);
    }

    function mostrarErroresValidacion(containerId, errors) {
        const box = document.getElementById(containerId);
        if (!box) return;
        const mensajes = [];
        Object.keys(errors || {}).forEach(k => {
            (errors[k] || []).forEach(m => mensajes.push(`• ${m}`));
        });
        if (mensajes.length === 0) { box.style.display = 'none'; box.innerHTML = ''; return; }
        box.innerHTML = `<strong>Corrige los siguientes errores:</strong><ul style="margin: 8px 0 0 0; padding-left: 20px;">${mensajes.map(m => `<li>${escapeHtml(m)}</li>`).join('')}</ul>`;
        box.style.display = 'block';
    }

    // ============================================
    // AGRUPACIÓN
    // ============================================
    function generarGrupoId(item, columnas) {
        return columnas.map(col => {
            switch(col) {
                case 'proyecto': return item.proyecto?.nombre || 'Sin proyecto';
                case 'categoria': return item.categoria_nombre || 'Sin categoría';
                case 'estatus_pago': return item.estatus_nombre || 'Sin estatus';
                default: return '';
            }
        }).join('||');
    }

    function agruparDatos(datos, columnas) {
        if (columnas.length === 0 || !datos) return { grupos: [], items: datos || [] };
        const gruposMap = new Map();

        datos.forEach(item => {
            const grupoId = generarGrupoId(item, columnas);
            if (!gruposMap.has(grupoId)) {
                const valorGrupo = columnas.map(col => {
                    switch(col) {
                        case 'proyecto': return item.proyecto?.nombre || 'Sin proyecto';
                        case 'categoria': return item.categoria_nombre || 'Sin categoría';
                        case 'estatus_pago': return item.estatus_nombre || 'Sin estatus';
                        default: return '';
                    }
                }).join(' - ');

                gruposMap.set(grupoId, {
                    id: grupoId, valor: valorGrupo,
                    items: [item], totalGeneral: parseFloat(item.total || 0)
                });
            } else {
                const grupo = gruposMap.get(grupoId);
                grupo.items.push(item);
                grupo.totalGeneral += parseFloat(item.total || 0);
            }
        });

        return { grupos: Array.from(gruposMap.values()), items: [] };
    }

    function actualizarGrupoColumnas() {
        const grupoContainer = document.getElementById('grupoColumnas');
        if (!grupoContainer) return;
        grupoContainer.innerHTML = '';

        columnasAgrupadas.forEach(col => {
            const nombreColumna = {
                'proyecto': 'Proyecto', 'categoria': 'Categoría', 'estatus_pago': 'Estatus Pago'
            }[col] || col;

            const chip = document.createElement('span');
            chip.className = 'columna-agrupada';
            chip.innerHTML = `${escapeHtml(nombreColumna)} <span class="remover" data-columna="${escapeHtml(col)}">&times;</span>`;
            grupoContainer.appendChild(chip);
        });

        expandedGroups.clear();
        renderizarTabla(ultimosDatos);
        calcularTotales(ultimosDatos);
    }

    function setupDragAndDrop() {
        const encabezados = document.querySelectorAll('th[draggable="true"]');
        const grupoAgrupacion = document.getElementById('grupoAgrupacion');

        encabezados.forEach(th => {
            th.addEventListener('dragstart', (e) => {
                e.dataTransfer.setData('text/plain', th.dataset.columna);
                e.dataTransfer.effectAllowed = 'copy';
                th.style.opacity = '0.5';
            });
            th.addEventListener('dragend', () => { th.style.opacity = '1'; });
        });

        if (grupoAgrupacion) {
            grupoAgrupacion.addEventListener('dragover', (e) => {
                e.preventDefault();
                e.dataTransfer.dropEffect = 'copy';
                grupoAgrupacion.classList.add('drag-over');
            });
            grupoAgrupacion.addEventListener('dragleave', () => grupoAgrupacion.classList.remove('drag-over'));
            grupoAgrupacion.addEventListener('drop', (e) => {
                e.preventDefault();
                grupoAgrupacion.classList.remove('drag-over');
                const columna = e.dataTransfer.getData('text/plain');
                if (columna && !columnasAgrupadas.includes(columna)) {
                    columnasAgrupadas.push(columna);
                    actualizarGrupoColumnas();
                }
            });
        }

        document.addEventListener('click', (e) => {
            if (e.target.classList.contains('remover')) {
                const columna = e.target.dataset.columna;
                columnasAgrupadas = columnasAgrupadas.filter(c => c !== columna);
                actualizarGrupoColumnas();
            }
        });
    }

    // ============================================
    // ACCIONES
    // ============================================
    window.verDetalle = async function(id) {
        try {
            const response = await fetch(`${API_BASE}/${id}`, {
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': getCSRFToken() },
                credentials: 'same-origin', cache: 'no-store'
            });
            const result = await response.json();

            if (result.success) {
                const item = result.data;
                const badgeClass = getEstatusBadge(item.estatus_pago);
                const nombreProveedor = item.nombre_proveedor || item.proveedor_nombre || item.proveedor?.nombre || '-';

                document.getElementById('modalTitulo').textContent =
                    `${item.concepto} - ${item.proyecto?.nombre || 'Sin proyecto'}`;

                const contenido = `
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 20px;">
                        <div>
                            <div style="color: #6c757d; font-size: 12px;">Proyecto</div>
                            <div style="font-size: 16px; font-weight: 600;">${escapeHtml(item.proyecto?.nombre || '-')}</div>
                        </div>
                        <div>
                            <div style="color: #6c757d; font-size: 12px;">Categoría</div>
                            <div style="font-size: 16px; font-weight: 600;">${escapeHtml(item.categoria_nombre)}</div>
                        </div>
                        <div>
                            <div style="color: #6c757d; font-size: 12px;">Concepto</div>
                            <div style="font-size: 16px; font-weight: 600;">${escapeHtml(item.concepto)}</div>
                        </div>
                        <div>
                            <div style="color: #6c757d; font-size: 12px;">Fecha</div>
                            <div style="font-size: 16px;">${formatDate(item.fecha)}</div>
                        </div>
                    </div>

                    <div style="background-color: #f8f9fa; border-radius: 8px; padding: 15px; margin-bottom: 20px;">
                        <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 15px;">
                            <div>
                                <div style="color: #6c757d; font-size: 11px;">Cantidad</div>
                                <div style="font-size: 16px; font-weight: 600;">${item.cantidad} ${escapeHtml(item.unidad || '')}</div>
                            </div>
                            <div>
                                <div style="color: #6c757d; font-size: 11px;">Precio Unitario</div>
                                <div style="font-size: 16px; font-weight: 600;">${formatCurrency(item.precio_unitario)}</div>
                            </div>
                            <div>
                                <div style="color: #6c757d; font-size: 11px;">Subtotal</div>
                                <div style="font-size: 16px; font-weight: 600;">${formatCurrency(item.subtotal)}</div>
                            </div>
                            <div>
                                <div style="color: #6c757d; font-size: 11px;">IVA</div>
                                <div style="font-size: 16px; font-weight: 600;">${formatCurrency(item.iva)}</div>
                            </div>
                            <div>
                                <div style="color: #6c757d; font-size: 11px;">Total</div>
                                <div style="font-size: 24px; font-weight: 700; color: #28a745;">${formatCurrency(item.total)}</div>
                            </div>
                            <div>
                                <div style="color: #6c757d; font-size: 11px;">Estatus</div>
                                <div><span class="badge ${badgeClass}">${escapeHtml(item.estatus_nombre)}</span></div>
                            </div>
                        </div>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px;">
                        <div>
                            <div style="color: #6c757d; font-size: 12px;">Proveedor</div>
                            <div style="font-size: 14px;">${escapeHtml(nombreProveedor)}</div>
                        </div>
                        <div>
                            <div style="color: #6c757d; font-size: 12px;">RFC</div>
                            <div style="font-size: 14px;">${escapeHtml(item.rfc || '-')}</div>
                        </div>
                        <div>
                            <div style="color: #6c757d; font-size: 12px;">Factura</div>
                            <div style="font-size: 14px;">${escapeHtml(item.factura || '-')}</div>
                        </div>
                        <div>
                            <div style="color: #6c757d; font-size: 12px;">Fecha de Pago</div>
                            <div style="font-size: 14px;">${formatDate(item.fecha_pago)}</div>
                        </div>
                        ${item.forma_pago ? `
                        <div>
                            <div style="color: #6c757d; font-size: 12px;">Forma de Pago</div>
                            <div style="font-size: 14px;">${escapeHtml(item.forma_pago_nombre || item.forma_pago)}</div>
                        </div>` : ''}
                        ${item.referencia_pago ? `
                        <div>
                            <div style="color: #6c757d; font-size: 12px;">Referencia de Pago</div>
                            <div style="font-size: 14px;">${escapeHtml(item.referencia_pago)}</div>
                        </div>` : ''}
                    </div>

                    ${item.descripcion ? `
                    <div style="margin-bottom: 15px;">
                        <div style="color: #6c757d; font-size: 12px;">Descripción</div>
                        <div style="background-color: #f8f9fa; border: 1px solid #dee2e6; border-radius: 4px; padding: 10px; font-size: 13px;">${escapeHtml(item.descripcion)}</div>
                    </div>` : ''}

                    ${item.observaciones ? `
                    <div style="margin-bottom: 15px;">
                        <div style="color: #6c757d; font-size: 12px;">Observaciones</div>
                        <div style="background-color: #f8f9fa; border: 1px solid #dee2e6; border-radius: 4px; padding: 10px; font-size: 13px;">${escapeHtml(item.observaciones)}</div>
                    </div>` : ''}

                    ${item.documentos && item.documentos.length > 0 ? `
                    <div style="margin-bottom: 15px;">
                        <div style="color: #6c757d; font-size: 12px; margin-bottom: 8px;">Documentos adjuntos</div>
                        <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                            ${item.documentos.map(doc => {
                                const icon = doc.tipo?.includes('pdf') ? 'fa-file-pdf'
                                           : doc.tipo?.includes('image') ? 'fa-file-image'
                                           : 'fa-file';
                                return `<a href="${API_BASE}/${item.id}/documentos/${doc.id}/descargar" target="_blank"
                                           style="display:inline-flex; align-items:center; gap:6px; padding:4px 10px; background:#f0f4ff; border:1px solid #083CAE; border-radius:16px; font-size:12px; color:#083CAE; text-decoration:none;">
                                    <i class="fas ${icon}"></i> ${escapeHtml(doc.nombre_original)}
                                    <i class="fas fa-download"></i>
                                </a>`;
                            }).join('')}
                        </div>
                    </div>` : ''}

                    <div style="border-top: 1px solid #dee2e6; padding-top: 15px; margin-top: 15px; display: flex; justify-content: flex-end; gap: 10px;">
                        <button onclick="cerrarModalDetalle()" style="padding: 8px 15px; background-color: #6c757d; color: white; border: none; border-radius: 4px; cursor: pointer;">Cerrar</button>
                    </div>
                `;

                document.getElementById('modalContenidoDetalle').innerHTML = contenido;
                abrirModal('modalVerDetalle');
            }
        } catch (error) {
            mostrarNotificacion('Error al cargar el detalle', 'error');
        }
    };

    window.editarCosto = async function(id) {
        try {
            const response = await fetch(`${API_BASE}/${id}`, {
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': getCSRFToken() },
                credentials: 'same-origin', cache: 'no-store'
            });
            const result = await response.json();

            if (result.success) {
                const item = result.data;

                document.getElementById('editId').value = item.id;
                document.getElementById('editProyecto').value = item.proyecto_id || '';
                document.getElementById('editCategoria').value = item.categoria || '';
                document.getElementById('editConcepto').value = item.concepto || '';
                document.getElementById('editFecha').value = item.fecha || '';
                document.getElementById('editProveedor').value = item.proveedor_id || '';
                document.getElementById('editProveedorNombre').value = item.proveedor_nombre || '';
                document.getElementById('editRFC').value = item.rfc || '';
                document.getElementById('editFactura').value = item.factura || '';
                document.getElementById('editDescripcion').value = item.descripcion || '';
                document.getElementById('editUnidad').value = item.unidad || '';
                document.getElementById('editCantidad').value = item.cantidad || 0;
                document.getElementById('editPrecioUnitario').value = item.precio_unitario || 0;
                document.getElementById('editSubtotal').value = item.subtotal || 0;
                document.getElementById('editIva').value = item.iva || 0;
                document.getElementById('editTotal').value = item.total || 0;
                document.getElementById('editFechaPago').value = item.fecha_pago || '';
                document.getElementById('editEstatusPago').value = item.estatus_pago || 'pendiente';
                document.getElementById('editFormaPago').value = item.forma_pago || '';
                document.getElementById('editReferenciaPago').value = item.referencia_pago || '';
                document.getElementById('editObservaciones').value = item.observaciones || '';

                document.getElementById('erroresEditar').style.display = 'none';
                renderizarDocumentosEditar(item);
                abrirModal('modalEditarCosto');
            }
        } catch (error) {
            mostrarNotificacion('Error al cargar el costo para editar', 'error');
        }
    };

    function renderizarDocumentosEditar(item) {
        const docsContainer = document.getElementById('listaDocumentosEditar');
        if (!docsContainer) return;
        docsContainer.innerHTML = '';

        (item.documentos || []).forEach(doc => {
            const icon = doc.tipo?.includes('pdf') ? 'fa-file-pdf'
                       : doc.tipo?.includes('image') ? 'fa-file-image'
                       : 'fa-file';
            const chip = document.createElement('span');
            chip.className = 'doc-chip';
            chip.innerHTML = `
                <i class="fas ${icon}"></i>
                <span>${escapeHtml(doc.nombre_original)}</span>
                <a href="${API_BASE}/${item.id}/documentos/${doc.id}/descargar" target="_blank" title="Descargar"><i class="fas fa-download"></i></a>
                <i class="fas fa-times del" title="Eliminar" onclick="eliminarDocumento(${item.id}, ${doc.id})"></i>
            `;
            docsContainer.appendChild(chip);
        });

        if (!item.documentos || item.documentos.length === 0) {
            docsContainer.innerHTML = '<span style="font-size: 12px; color: #6c757d;">Sin documentos adjuntos</span>';
        }
    }

    window.eliminarDocumento = async function(costoId, docId) {
        if (!confirm('¿Eliminar este documento?')) return;
        try {
            const resp = await fetch(`${API_BASE}/${costoId}/documentos/${docId}`, {
                method: 'DELETE',
                headers: { 'X-CSRF-TOKEN': getCSRFToken(), 'Accept': 'application/json' },
                credentials: 'same-origin'
            });
            const result = await resp.json();
            if (result.success) {
                mostrarNotificacion('Documento eliminado', 'success');
                editarCosto(costoId);
            } else {
                mostrarNotificacion(result.message || 'Error al eliminar', 'error');
            }
        } catch {
            mostrarNotificacion('Error al eliminar documento', 'error');
        }
    };

    window.eliminarCosto = function(id) {
        if (!confirm('¿Está seguro de eliminar este costo directo?')) return;

        fetch(`${API_BASE}/${id}`, {
            method: 'DELETE',
            headers: { 'X-CSRF-TOKEN': getCSRFToken(), 'Accept': 'application/json' },
            credentials: 'same-origin'
        })
        .then(response => response.json())
        .then(result => {
            if (result.success) {
                mostrarNotificacion(result.message, 'success');
                currentFilters.page = 1;
                cargarCostos();
            } else {
                mostrarNotificacion(result.message || 'Error al eliminar', 'error');
            }
        })
        .catch(() => mostrarNotificacion('Error al eliminar el costo', 'error'));
    };

    window.cerrarModalDetalle = function() { cerrarModal('modalVerDetalle'); };

    async function exportarExcel() {
        try {
            const proyectosSeleccionados = getProyectosSeleccionados();

            const params = new URLSearchParams();
            params.append('busqueda', currentFilters.busqueda || '');
            params.append('categoria', currentFilters.categoria || 'todos');
            params.append('estatus_pago', currentFilters.estatus_pago || '');
            params.append('forma_pago', currentFilters.forma_pago || '');
            params.append('fecha_inicio', currentFilters.fecha_inicio || '');
            params.append('fecha_fin', currentFilters.fecha_fin || '');
            params.append('sort_by', currentFilters.sort_by || 'fecha');
            params.append('sort_dir', currentFilters.sort_dir || 'desc');

            if (proyectosSeleccionados.length > 0) {
                proyectosSeleccionados.forEach(id => params.append('proyecto_id[]', id));
            }

            const response = await fetch(`${API_BASE}/exportar?${params.toString()}`, {
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': getCSRFToken() },
                credentials: 'same-origin', cache: 'no-store'
            });
            const result = await response.json();

            if (result.success && result.data) {
                const headers = result.data.headers || [];
                const rows = result.data.rows || [];

                if (headers.length === 0 || rows.length === 0) {
                    mostrarNotificacion('No hay datos para exportar', 'warning');
                    return;
                }

                const esc = (v) => `"${String(v ?? '').replace(/"/g, '""')}"`;
                const csvContent = [
                    headers.map(esc).join(','),
                    ...rows.map(row => row.map(esc).join(','))
                ].join('\n');

                const blob = new Blob(['\uFEFF' + csvContent], { type: 'text/csv;charset=utf-8;' });
                const link = document.createElement('a');
                link.href = URL.createObjectURL(blob);
                link.download = `CostosDirectos_${fechaLocalISO(new Date())}.csv`;
                link.click();
                URL.revokeObjectURL(link.href);
                mostrarNotificacion('Exportación completada', 'success');
            } else {
                mostrarNotificacion(result.message || 'No se pudo exportar', 'warning');
            }
        } catch (error) {
            mostrarNotificacion('Error al exportar', 'error');
        }
    }

    // ============================================
    // CÁLCULOS FORM
    // ============================================
    function calcularSubtotal() {
        const cantidad = parseFloat(document.getElementById('campoCantidad').value) || 0;
        const precio = parseFloat(document.getElementById('campoPrecioUnitario').value) || 0;
        document.getElementById('campoSubtotal').value = (cantidad * precio).toFixed(2);
        calcularTotal();
    }

    function calcularTotal() {
        const subtotal = parseFloat(document.getElementById('campoSubtotal').value) || 0;
        const iva = parseFloat(document.getElementById('campoIva').value) || 0;
        document.getElementById('campoTotal').value = (subtotal + iva).toFixed(2);
    }

    function calcularSubtotalEditar() {
        const cantidad = parseFloat(document.getElementById('editCantidad').value) || 0;
        const precio = parseFloat(document.getElementById('editPrecioUnitario').value) || 0;
        document.getElementById('editSubtotal').value = (cantidad * precio).toFixed(2);
        calcularTotalEditar();
    }

    function calcularTotalEditar() {
        const subtotal = parseFloat(document.getElementById('editSubtotal').value) || 0;
        const iva = parseFloat(document.getElementById('editIva').value) || 0;
        document.getElementById('editTotal').value = (subtotal + iva).toFixed(2);
    }

    // ============================================
    // MODALES
    // ============================================
    function abrirModal(id) {
        document.getElementById(id).style.display = 'flex';
        document.body.style.overflow = 'hidden';
    }

    function cerrarModal(id) {
        document.getElementById(id).style.display = 'none';
        const abiertos = ['modalAgregarCosto', 'modalEditarCosto', 'modalVerDetalle', 'modalColumnas']
            .some(mid => document.getElementById(mid).style.display === 'flex');
        if (!abiertos) document.body.style.overflow = 'auto';
    }

    function abrirModalAgregar() {
        document.getElementById('formAgregarCosto').reset();
        document.getElementById('erroresAgregar').style.display = 'none';
        document.getElementById('campoSubtotal').value = '0.00';
        document.getElementById('campoIva').value = '0.00';
        document.getElementById('campoTotal').value = '0.00';
        document.getElementById('campoCantidad').value = '1.00';
        document.getElementById('campoPrecioUnitario').value = '0.00';
        document.getElementById('campoProveedorNombre').value = '';

        // ✅ Limpiar forma de pago y referencia
        document.getElementById('campoFormaPago').value = '';
        document.getElementById('campoReferenciaPago').value = '';

        const hoyISO = fechaLocalISO(new Date());
        document.getElementById('campoFecha').value = hoyISO;
        document.getElementById('campoFechaPago').value = hoyISO;

        abrirModal('modalAgregarCosto');
    }

    function cerrarModalAgregar() { cerrarModal('modalAgregarCosto'); }
    function cerrarModalEditar()  { cerrarModal('modalEditarCosto'); }

    // ============================================
    // ENVÍO
    // ============================================
    async function enviarFormularioAgregar(e) {
        e.preventDefault();
        const form = e.target;
        const btn = document.getElementById('btnGuardarAgregar');
        const btnOriginal = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Guardando...';
        document.getElementById('erroresAgregar').style.display = 'none';

        try {
            const formData = new FormData(form);
            const response = await fetch(API_BASE, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': getCSRFToken(), 'Accept': 'application/json' },
                credentials: 'same-origin',
                body: formData
            });

            const result = await response.json().catch(() => ({}));

            if (response.status === 422) {
                mostrarErroresValidacion('erroresAgregar', result.errors || {});
                mostrarNotificacion(result.message || 'Errores de validación', 'error');
                return;
            }

            if (response.ok && result.success) {
                mostrarNotificacion(result.message || 'Costo creado', 'success');
                cerrarModalAgregar();
                currentFilters.page = 1;
                await cargarCostos();
            } else {
                mostrarNotificacion(result.message || 'Error al guardar', 'error');
            }
        } catch (error) {
            console.error('[CostosDirectos] Error al guardar:', error);
            mostrarNotificacion('Error al guardar el costo: ' + error.message, 'error');
        } finally {
            btn.disabled = false;
            btn.innerHTML = btnOriginal;
        }
    }

    async function enviarFormularioEditar(e) {
        e.preventDefault();
        const form = e.target;
        const id = document.getElementById('editId').value;
        const btn = form.querySelector('button[type="submit"]');
        const btnOriginal = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Actualizando...';
        document.getElementById('erroresEditar').style.display = 'none';

        try {
            const formData = new FormData(form);
            formData.append('_method', 'PUT');

            const response = await fetch(`${API_BASE}/${id}`, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': getCSRFToken(), 'Accept': 'application/json' },
                credentials: 'same-origin',
                body: formData
            });

            const result = await response.json().catch(() => ({}));

            if (response.status === 422) {
                mostrarErroresValidacion('erroresEditar', result.errors || {});
                mostrarNotificacion(result.message || 'Errores de validación', 'error');
                return;
            }

            if (response.ok && result.success) {
                mostrarNotificacion(result.message || 'Costo actualizado', 'success');
                cerrarModalEditar();
                await cargarCostos();
            } else {
                mostrarNotificacion(result.message || 'Error al actualizar', 'error');
            }
        } catch (error) {
            console.error('[CostosDirectos] Error al actualizar:', error);
            mostrarNotificacion('Error al actualizar el costo: ' + error.message, 'error');
        } finally {
            btn.disabled = false;
            btn.innerHTML = btnOriginal;
        }
    }

    // ============================================
    // INICIALIZACIÓN
    // ============================================
    document.addEventListener('DOMContentLoaded', async function() {
        console.log('[CostosDirectos] DOM cargado. API_BASE =', API_BASE);

        const hoy = new Date();
        const seisMesesAtras = new Date();
        seisMesesAtras.setMonth(hoy.getMonth() - 6);
        document.getElementById('fechaInicio').value = fechaLocalISO(seisMesesAtras);
        document.getElementById('fechaFin').value = fechaLocalISO(hoy);
        currentFilters.fecha_inicio = document.getElementById('fechaInicio').value;
        currentFilters.fecha_fin = document.getElementById('fechaFin').value;

        setupDragAndDrop();
        setupSortHeaders();

        await cargarCatalogos();
        await cargarCostos();

        // Dropdown proyectos
        document.getElementById('btnFiltroProyectos')?.addEventListener('click', (e) => {
            e.stopPropagation();
            toggleDropdown();
        });
        document.getElementById('btnCerrarFiltro')?.addEventListener('click', (e) => {
            e.stopPropagation();
            cerrarDropdown();
        });
        document.getElementById('btnSeleccionarTodos')?.addEventListener('click', (e) => {
            e.stopPropagation();
            seleccionarTodosProyectos();
        });
        document.getElementById('btnDeseleccionarTodos')?.addEventListener('click', (e) => {
            e.stopPropagation();
            deseleccionarTodosProyectos();
        });
        document.getElementById('filtroProyectosBuscar')?.addEventListener('input', (e) => {
            e.stopPropagation();
            filtrarProyectosLista(e.target.value);
        });
        document.getElementById('filtroProyectosLista')?.addEventListener('change', (e) => {
            if (e.target.type === 'checkbox') {
                actualizarLabelProyectos();
                aplicarFiltrosGenerales();
            }
        });
        document.addEventListener('click', (e) => {
            const container = document.getElementById('proyectoFilterContainer');
            if (container && !container.contains(e.target)) cerrarDropdown();
        });

        // Filtros
        let buscadorTimeout;
        document.getElementById('buscador')?.addEventListener('input', (e) => {
            clearTimeout(buscadorTimeout);
            const valor = e.target.value;
            buscadorTimeout = setTimeout(() => {
                currentFilters.busqueda = valor;
                aplicarFiltrosGenerales();
            }, 300);
        });
        document.getElementById('fechaInicio')?.addEventListener('change', (e) => {
            currentFilters.fecha_inicio = e.target.value;
            aplicarFiltrosGenerales();
        });
        document.getElementById('fechaFin')?.addEventListener('change', (e) => {
            currentFilters.fecha_fin = e.target.value;
            aplicarFiltrosGenerales();
        });
        document.getElementById('filtroCategoria')?.addEventListener('change', (e) => {
            currentFilters.categoria = e.target.value || 'todos';
            aplicarFiltrosGenerales();
        });
        document.getElementById('filtroEstatusPago')?.addEventListener('change', (e) => {
            currentFilters.estatus_pago = e.target.value || '';
            aplicarFiltrosGenerales();
        });
        document.getElementById('filtroFormaPago')?.addEventListener('change', (e) => {
            currentFilters.forma_pago = e.target.value || '';
            aplicarFiltrosGenerales();
        });

        // Botones
        document.getElementById('btnAgregarCosto')?.addEventListener('click', abrirModalAgregar);
        document.getElementById('btnExcel')?.addEventListener('click', exportarExcel);
        document.getElementById('btnColumnas')?.addEventListener('click', abrirModalColumnas);

        // Modal columnas
        document.getElementById('btnCerrarModalColumnas')?.addEventListener('click', cerrarModalColumnas);
        document.getElementById('btnAplicarColumnas')?.addEventListener('click', aplicarSeleccionColumnas);
        document.getElementById('btnSeleccionarTodasColumnas')?.addEventListener('click', seleccionarTodasColumnas);
        document.getElementById('btnRestablecerColumnas')?.addEventListener('click', restablecerColumnas);

        // Paginación
        document.getElementById('btnPrimera')?.addEventListener('click', () => {
            if (currentPage > 1) { currentFilters.page = 1; cargarCostos(); }
        });
        document.getElementById('btnAnterior')?.addEventListener('click', () => {
            if (currentPage > 1) { currentFilters.page = currentPage - 1; cargarCostos(); }
        });
        document.getElementById('btnSiguiente')?.addEventListener('click', () => {
            if (currentPage < totalPages) { currentFilters.page = currentPage + 1; cargarCostos(); }
        });
        document.getElementById('btnUltima')?.addEventListener('click', () => {
            if (currentPage < totalPages) { currentFilters.page = totalPages; cargarCostos(); }
        });

        // Cerrar modales
        document.getElementById('btnCerrarModalAgregar')?.addEventListener('click', cerrarModalAgregar);
        document.getElementById('btnCancelarAgregar')?.addEventListener('click', cerrarModalAgregar);
        document.getElementById('btnCerrarModalEditar')?.addEventListener('click', cerrarModalEditar);
        document.getElementById('btnCancelarEditar')?.addEventListener('click', cerrarModalEditar);
        document.getElementById('btnCerrarModalDetalle')?.addEventListener('click', cerrarModalDetalle);

        // Cálculos
        document.getElementById('campoCantidad')?.addEventListener('input', calcularSubtotal);
        document.getElementById('campoPrecioUnitario')?.addEventListener('input', calcularSubtotal);
        document.getElementById('campoIva')?.addEventListener('input', calcularTotal);

        document.getElementById('editCantidad')?.addEventListener('input', calcularSubtotalEditar);
        document.getElementById('editPrecioUnitario')?.addEventListener('input', calcularSubtotalEditar);
        document.getElementById('editIva')?.addEventListener('input', calcularTotalEditar);

        // Subir documentos en editar
        document.getElementById('btnSubirDocumentoEditar')?.addEventListener('click', () => {
            document.getElementById('editDocumentosInput').click();
        });

        document.getElementById('editDocumentosInput')?.addEventListener('change', async function() {
            const id = document.getElementById('editId').value;
            if (!id || !this.files || this.files.length === 0) return;

            for (const file of this.files) {
                const fd = new FormData();
                fd.append('documento', file);
                try {
                    await fetch(`${API_BASE}/${id}/documentos`, {
                        method: 'POST',
                        headers: { 'X-CSRF-TOKEN': getCSRFToken(), 'Accept': 'application/json' },
                        credentials: 'same-origin',
                        body: fd
                    });
                } catch (err) { console.error('Error subiendo documento:', err); }
            }
            mostrarNotificacion('Documentos subidos', 'success');
            editarCosto(id);
        });

        // Submit forms
        document.getElementById('formAgregarCosto')?.addEventListener('submit', enviarFormularioAgregar);
        document.getElementById('formEditarCosto')?.addEventListener('submit', enviarFormularioEditar);

        // Click fuera cierra
        window.addEventListener('click', (event) => {
            if (event.target === document.getElementById('modalAgregarCosto')) cerrarModalAgregar();
            if (event.target === document.getElementById('modalEditarCosto')) cerrarModalEditar();
            if (event.target === document.getElementById('modalVerDetalle')) cerrarModalDetalle();
            if (event.target === document.getElementById('modalColumnas')) cerrarModalColumnas();
        });

        // Expandir/colapsar grupos
        document.getElementById('tablaBody')?.addEventListener('click', function(e) {
            const filaGrupo = e.target.closest('.fila-grupo');
            if (!filaGrupo) return;

            const grupoId = filaGrupo.dataset.grupoId;
            if (expandedGroups.has(grupoId)) {
                expandedGroups.delete(grupoId);
                filaGrupo.classList.remove('expandido');
            } else {
                expandedGroups.add(grupoId);
                filaGrupo.classList.add('expandido');
            }
            renderizarTabla(ultimosDatos);
        });
    });
</script>
@endsection