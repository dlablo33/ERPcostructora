@extends('layouts.navigation')

@section('content')
<div class="min-h-screen bg-gray-50 text-gray-800">
    <section class="content container-fluid py-3">
        <!-- Contrarecibos -->
        <div class="semaforo card mt-2">
            <div class="semaforo card-header" style="background-color: #f4f6f9; border-bottom: 2px solid #083CAE; padding: 15px 20px;">
                <h2 style="color: #083CAE; font-weight: bold; margin: 0; font-size: 24px; text-align: center;">
                    <i class="fas fa-receipt"></i> Contrarecibos
                </h2>
            </div>

            <div class="card-body p-4">
                <!-- 5 CUADROS DE ESTADÍSTICAS -->
                <div style="display: flex; flex-wrap: wrap; gap: 15px; margin-bottom: 20px; justify-content: center;">
                    <div style="flex: 0 1 calc(20% - 15px); min-width: 150px;">
                        <div class="custom-card" style="border: 2px solid #083CAE; border-radius: 10px; padding: 12px 20px; background-color: white; text-align: center;">
                            <div style="color: #6c757d; font-size: 14px;">Total</div>
                            <div style="color: #083CAE; font-size: 36px; font-weight: bold;" id="totalContrarecibos">0</div>
                        </div>
                    </div>
                    <div style="flex: 0 1 calc(20% - 15px); min-width: 150px;">
                        <div class="custom-card" style="border: 2px solid #ffc107; border-radius: 10px; padding: 12px 20px; background-color: white; text-align: center;">
                            <div style="color: #6c757d; font-size: 14px;">Pendientes</div>
                            <div style="color: #ffc107; font-size: 36px; font-weight: bold;" id="totalPendientes">0</div>
                        </div>
                    </div>
                    <div style="flex: 0 1 calc(20% - 15px); min-width: 150px;">
                        <div class="custom-card" style="border: 2px solid #28a745; border-radius: 10px; padding: 12px 20px; background-color: white; text-align: center;">
                            <div style="color: #6c757d; font-size: 14px;">Aplicados</div>
                            <div style="color: #28a745; font-size: 36px; font-weight: bold;" id="totalAplicados">0</div>
                        </div>
                    </div>
                    <div style="flex: 0 1 calc(20% - 15px); min-width: 150px;">
                        <div class="custom-card" style="border: 2px solid #17a2b8; border-radius: 10px; padding: 12px 20px; background-color: white; text-align: center;">
                            <div style="color: #6c757d; font-size: 14px;">Monto Total</div>
                            <div style="color: #17a2b8; font-size: 36px; font-weight: bold;" id="montoTotal">$0.00</div>
                        </div>
                    </div>
                    <div style="flex: 0 1 calc(20% - 15px); min-width: 150px;">
                        <div class="custom-card" style="border: 2px solid #6c757d; border-radius: 10px; padding: 12px 20px; background-color: white; text-align: center;">
                            <div style="color: #6c757d; font-size: 14px;">Código SAT</div>
                            <div style="color: #6c757d; font-size: 24px; font-weight: bold;" id="totalConCodigoSAT">0</div>
                        </div>
                    </div>
                </div>

                <!-- Barra de herramientas -->
                <div style="display: flex; justify-content: space-between; align-items: center; gap: 10px; margin-bottom: 15px; flex-wrap: wrap;">
                    <div style="display: flex; align-items: center; gap: 8px; flex: 1; min-width: 300px;">
                        <i class="fas fa-layer-group" style="color: #083CAE; font-size: 14px;"></i>
                        <span style="color: #6c757d; font-size: 12px; white-space: nowrap;">Arrastra columna para agrupar:</span>
                        <div id="zonaAgrupacion" style="flex: 1; min-height: 32px; border: 2px dashed #ccc; border-radius: 6px; padding: 4px 8px; display: flex; align-items: center; gap: 6px; flex-wrap: wrap; background: #fafafa; transition: all 0.2s;">
                            <span id="agrupacionPlaceholder" style="color: #999; font-size: 12px;">Suelta aquí una columna…</span>
                        </div>
                    </div>

                    <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                        <div>
                            <input type="date" id="fechaInicio" style="padding: 8px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;">
                        </div>
                        <div>
                            <input type="date" id="fechaFin" style="padding: 8px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;">
                        </div>
                        <div>
                            <button id="btnAgregar" style="background-color: #083CAE; color: white; border: none; border-radius: 4px; width: 36px; height: 36px; cursor: pointer;">
                                <i class="fas fa-plus"></i>
                            </button>
                        </div>
                        <div>
                            <button id="btnExcel" style="background-color: #28a745; color: white; border: none; border-radius: 4px; padding: 8px 12px; cursor: pointer;">
                                <i class="fas fa-file-excel"></i> Excel
                            </button>
                        </div>
                        <div style="position: relative;">
                            <button id="btnColumnas" style="background-color: #6c757d; color: white; border: none; border-radius: 4px; padding: 8px 12px; cursor: pointer;">
                                <i class="fas fa-columns"></i> Columnas
                            </button>
                            <!-- Dropdown de columnas -->
                            <div id="dropdownColumnas" style="display: none; position: absolute; top: 100%; right: 0; margin-top: 5px; background: white; border: 1px solid #ddd; border-radius: 6px; box-shadow: 0 4px 12px rgba(0,0,0,0.15); z-index: 100; min-width: 220px; max-height: 350px; overflow-y: auto; padding: 8px;">
                                <div style="padding: 6px 10px; font-size: 11px; color: #999; text-transform: uppercase; font-weight: 600;">Mostrar columnas</div>
                                <div id="listaColumnas"></div>
                                <div style="border-top: 1px solid #eee; margin-top: 6px; padding-top: 6px;">
                                    <button id="btnResetColumnas" style="width: 100%; background: none; border: none; color: #083CAE; cursor: pointer; padding: 6px; font-size: 12px; text-align: left;">
                                        <i class="fas fa-undo"></i> Restablecer
                                    </button>
                                </div>
                            </div>
                        </div>
                        <div style="position: relative;">
                            <i class="fas fa-search" style="position: absolute; left: 10px; top: 50%; transform: translateY(-50%); color: #999;"></i>
                            <input type="text" id="buscador" placeholder="Buscar..." style="padding: 8px 8px 8px 35px; border: 1px solid #ddd; border-radius: 4px; width: 250px;">
                        </div>
                    </div>
                </div>

                <!-- Loading -->
                <div id="loadingIndicator" style="text-align: center; padding: 40px; display: none;">
                    <i class="fas fa-spinner fa-spin" style="font-size: 48px; color: #083CAE;"></i>
                    <p>Cargando datos...</p>
                </div>

                <!-- Sin datos -->
                <div id="sinDatosMensaje" style="text-align: center; padding: 60px; background: #f8f9fa; border-radius: 8px; display: none;">
                    <i class="fas fa-receipt" style="font-size: 64px; color: #dee2e6;"></i>
                    <h3 style="color: #6c757d;">No hay contrarecibos registrados</h3>
                </div>

                <!-- Tabla -->
                <div class="table-responsive" style="margin-top: 20px; border: 1px solid #dee2e6; border-radius: 8px; max-height: 500px; overflow-y: auto;" id="tablaContainer">
                    <table class="table table-bordered" id="tablaContrarecibos" style="width: 100%; font-size: 12px;">
                        <thead style="position: sticky; top: 0; background-color: #083CAE; color: white; z-index: 10;">
                            <tr id="theadRow">
                                <th data-col="estatus" draggable="true" style="padding: 12px 6px; text-align: center; cursor: grab;">Estatus</th>
                                <th data-col="fecha" draggable="true" style="padding: 12px 6px; text-align: center; cursor: grab;">Fecha</th>
                                <th data-col="folio" draggable="true" style="padding: 12px 6px; text-align: center; cursor: grab;">Folio</th>
                                <th data-col="cliente" draggable="true" style="padding: 12px 6px; cursor: grab;">Cliente</th>
                                <th data-col="rfc" draggable="true" style="padding: 12px 6px; cursor: grab;">RFC</th>
                                <th data-col="forma_pago" draggable="true" style="padding: 12px 6px; cursor: grab;">Forma de Pago</th>
                                <th data-col="referencia_bancaria" draggable="true" style="padding: 12px 6px; cursor: grab;">Referencia</th>
                                <th data-col="codigo_sat" draggable="true" style="padding: 12px 6px; cursor: grab;">Código SAT</th>
                                <th data-col="monto" draggable="true" style="padding: 12px 6px; text-align: right; cursor: grab;">Monto</th>
                                <th data-col="acciones" style="padding: 12px 6px; text-align: center; position: sticky; right: 0; background-color: #083CAE; z-index: 20;">Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="tablaBody"></tbody>
                        <tfoot style="position: sticky; bottom: 0; background-color: #e9ecef; font-weight: bold;">
                            <tr>
                                <td colspan="8" style="padding: 10px; text-align: right;"><strong>TOTAL:</strong></td>
                                <td style="padding: 10px; text-align: right;" id="sumTotal">$0.00</td>
                                <td style="padding: 10px;"></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <!-- Paginación -->
                <div style="display: flex; justify-content: flex-end; align-items: center; margin-top: 15px;">
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <button id="btnPrimeraPagina" style="border: none; background: none; color: #083CAE; cursor: pointer;">
                            <i class="fas fa-angle-double-left"></i>
                        </button>
                        <button id="btnAnteriorPagina" style="border: none; background: none; color: #083CAE; cursor: pointer;">
                            <i class="fas fa-angle-left"></i>
                        </button>
                        <span style="padding: 5px 12px; background-color: #083CAE; color: white; border-radius: 4px;" id="paginaActual">1</span>
                        <span id="paginacionInfo" style="color: #666; font-size: 12px;">Mostrando 0-0 de 0 registros</span>
                        <button id="btnSiguientePagina" style="border: none; background: none; color: #083CAE; cursor: pointer;">
                            <i class="fas fa-angle-right"></i>
                        </button>
                        <button id="btnUltimaPagina" style="border: none; background: none; color: #083CAE; cursor: pointer;">
                            <i class="fas fa-angle-double-right"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<!-- MODAL NUEVO CONTRARECIBO -->
<div id="modalNuevoContrarecibo" style="display: none; position: fixed; z-index: 10001; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.7); overflow-y: auto;">
    <div style="background-color: white; margin: 5% auto; width: 95%; max-width: 800px; border-radius: 12px; box-shadow: 0 10px 40px rgba(0,0,0,0.3);">

        <div style="background: linear-gradient(135deg, #083CAE 0%, #0a4bc9 100%); color: white; padding: 20px 25px; border-radius: 12px 12px 0 0; display: flex; justify-content: space-between; align-items: center;">
            <div>
                <i class="fas fa-plus-circle" style="font-size: 24px; margin-right: 10px;"></i>
                <span style="font-size: 20px; font-weight: bold;">Nuevo Contrarecibo</span>
            </div>
            <button id="cerrarModal" style="background: none; border: none; color: white; font-size: 32px; cursor: pointer;">&times;</button>
        </div>

        <div style="padding: 25px; max-height: 70vh; overflow-y: auto;">
            <form id="formNuevoContrarecibo">
                <input type="hidden" name="_token" id="csrf_token" value="{{ csrf_token() }}">

                <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px; margin-bottom: 30px;">
                    <div>
                        <label style="display: block; margin-bottom: 5px; font-weight: 600;">Cliente *</label>
                        <select id="contacto_id" required style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 6px;">
                            <option value="">Seleccionar cliente...</option>
                        </select>
                    </div>

                    <div>
                        <label style="display: block; margin-bottom: 5px; font-weight: 600;">Fecha de Pago *</label>
                        <input type="date" id="fecha_pago" required style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 6px;">
                    </div>

                    <div>
                        <label style="display: block; margin-bottom: 5px; font-weight: 600;">Forma de Pago</label>
                        <select id="forma_pago" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 6px;">
                            <option value="">Seleccionar...</option>
                            <option value="Efectivo">Efectivo</option>
                            <option value="Transferencia">Transferencia</option>
                            <option value="Cheque">Cheque</option>
                            <option value="Tarjeta">Tarjeta de crédito</option>
                        </select>
                    </div>

                    <div>
                        <label style="display: block; margin-bottom: 5px; font-weight: 600;">Referencia Bancaria</label>
                        <input type="text" id="referencia_bancaria" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 6px;" placeholder="Folio de transferencia o número de cheque">
                    </div>

                    <div style="grid-column: span 2;">
                        <label style="display: block; margin-bottom: 5px; font-weight: 600;">Código SAT *</label>
                        <select id="codigo_sat_id" required style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 6px;">
                            <option value="">Cargando códigos SAT...</option>
                        </select>
                        <small id="codigo_sat_hint" style="color: #6c757d; margin-top: 5px; display: block;">
                            <i class="fas fa-spinner fa-spin"></i> Cargando códigos SAT desde el servidor...
                        </small>
                    </div>

                    <div style="grid-column: span 2;">
                        <label style="display: block; margin-bottom: 5px; font-weight: 600;">Observaciones</label>
                        <textarea id="observaciones" rows="2" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 6px;" placeholder="Notas adicionales..."></textarea>
                    </div>

                    <div style="grid-column: span 2; margin-top: 10px;">
                        <div style="background: #f8f9fa; padding: 15px; border-radius: 8px;">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                                <h4 style="margin: 0; color: #083CAE;">Facturas a pagar</h4>
                                <button type="button" id="btnAgregarFactura" style="background-color: #28a745; color: white; border: none; padding: 5px 15px; border-radius: 4px; cursor: pointer;">
                                    <i class="fas fa-plus"></i> Agregar Factura
                                </button>
                            </div>
                            <div id="facturasContainer">
                                <div id="facturasList"></div>
                                <div class="alert alert-info" id="noFacturasMsg" style="background: #e3f2fd; padding: 10px; border-radius: 4px; margin-top: 10px;">
                                    <small><i class="fas fa-info-circle"></i> Seleccione un cliente y agregue al menos una factura para aplicar el pago</small>
                                </div>
                                <div class="alert alert-warning" id="loadingFacturasMsg" style="background: #fff3cd; padding: 10px; border-radius: 4px; margin-top: 10px; display: none;">
                                    <small><i class="fas fa-spinner fa-spin"></i> Cargando facturas del cliente...</small>
                                </div>
                            </div>

                            <div style="margin-top: 15px; padding-top: 15px; border-top: 1px solid #dee2e6;">
                                <div style="display: flex; justify-content: flex-end; gap: 20px;">
                                    <div style="text-align: right;">
                                        <div style="color: #666; font-size: 14px;">Total a Pagar:</div>
                                        <div style="font-size: 24px; font-weight: bold; color: #28a745;" id="totalPagar">$0.00</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>

        <div style="padding: 20px 25px; background-color: #f8f9fa; border-radius: 0 0 12px 12px; display: flex; justify-content: flex-end; gap: 12px;">
            <button id="btnCancelar" style="background-color: #6c757d; color: white; border: none; padding: 12px 25px; border-radius: 6px; cursor: pointer;">Cancelar</button>
            <button id="btnGuardar" style="background-color: #28a745; color: white; border: none; padding: 12px 25px; border-radius: 6px; cursor: pointer;">
                <i class="fas fa-save"></i> Guardar Contrarecibo
            </button>
        </div>
    </div>
</div>

<!-- MODAL EDITAR CONTRARECIBO -->
<div id="modalEditarContrarecibo" style="display: none; position: fixed; z-index: 10001; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.7); overflow-y: auto;">
    <div style="background-color: white; margin: 10% auto; width: 95%; max-width: 500px; border-radius: 12px; box-shadow: 0 10px 40px rgba(0,0,0,0.3);">
        <div style="background: linear-gradient(135deg, #ffc107 0%, #ffca2c 100%); color: #333; padding: 20px 25px; border-radius: 12px 12px 0 0; display: flex; justify-content: space-between; align-items: center;">
            <div>
                <i class="fas fa-edit" style="font-size: 24px; margin-right: 10px;"></i>
                <span style="font-size: 20px; font-weight: bold;">Editar Contrarecibo</span>
            </div>
            <button id="cerrarModalEditar" style="background: none; border: none; color: #333; font-size: 32px; cursor: pointer;">&times;</button>
        </div>
        <div style="padding: 25px;">
            <form id="formEditarContrarecibo">
                <input type="hidden" id="edit_contrarecibo_id">
                <div style="margin-bottom: 15px;">
                    <label>Fecha de Pago *</label>
                    <input type="date" id="edit_fecha_pago" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 6px;">
                </div>
                <div style="margin-bottom: 15px;">
                    <label>Forma de Pago</label>
                    <select id="edit_forma_pago" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 6px;">
                        <option value="">Seleccionar...</option>
                        <option value="Efectivo">Efectivo</option>
                        <option value="Transferencia">Transferencia</option>
                        <option value="Cheque">Cheque</option>
                        <option value="Tarjeta">Tarjeta de crédito</option>
                    </select>
                </div>
                <div style="margin-bottom: 15px;">
                    <label>Referencia Bancaria</label>
                    <input type="text" id="edit_referencia_bancaria" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 6px;">
                </div>
                <div style="margin-bottom: 15px;">
                    <label>Código SAT *</label>
                    <select id="edit_codigo_sat_id" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 6px;">
                        <option value="">Cargando códigos SAT...</option>
                    </select>
                </div>
                <div style="margin-bottom: 15px;">
                    <label>Observaciones</label>
                    <textarea id="edit_observaciones" rows="3" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 6px;"></textarea>
                </div>
            </form>
        </div>
        <div style="padding: 20px 25px; background-color: #f8f9fa; border-radius: 0 0 12px 12px; display: flex; justify-content: flex-end; gap: 12px;">
            <button id="btnCancelarEditar" style="background-color: #6c757d; color: white; border: none; padding: 10px 20px; border-radius: 6px; cursor: pointer;">Cancelar</button>
            <button id="btnGuardarEditar" style="background-color: #ffc107; color: #333; border: none; padding: 10px 20px; border-radius: 6px; cursor: pointer;">Actualizar</button>
        </div>
    </div>
</div>

<!-- Loading Overlay -->
<div id="loadingOverlay" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.8); z-index: 20000; justify-content: center; align-items: center;">
    <div style="background: white; padding: 30px; border-radius: 12px; text-align: center;">
        <i class="fas fa-spinner fa-spin" style="font-size: 48px; color: #083CAE;"></i>
        <p style="margin-top: 15px;">Procesando...</p>
    </div>
</div>

<style>
    .custom-card { transition: transform 0.2s, box-shadow 0.2s; }
    .custom-card:hover { transform: translateY(-3px); box-shadow: 0 8px 16px rgba(0,0,0,0.1); }

    .badge { padding: 4px 10px; border-radius: 20px; font-size: 11px; font-weight: 600; display: inline-block; }
    .badge-pendiente { background-color: #ffc107; color: #333; }
    .badge-aplicado { background-color: #28a745; color: white; }
    .badge-cancelado { background-color: #dc3545; color: white; }

    .table td { padding: 10px 6px; vertical-align: middle; }
    #tablaBody tr:nth-child(even) { background-color: #f8f9fa; }
    #tablaBody tr:hover { background-color: #e3f2fd; }
    .factura-row { background: white; padding: 10px; border-radius: 6px; margin-bottom: 10px; border: 1px solid #e0e0e0; }

    /* ===== Agrupación ===== */
    #zonaAgrupacion.drag-over {
        border-color: #083CAE !important;
        background-color: #e3f2fd !important;
        border-style: solid !important;
    }
    .grupo-chip {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: #083CAE;
        color: white;
        padding: 3px 10px;
        border-radius: 14px;
        font-size: 12px;
        font-weight: 600;
    }
    .grupo-chip .remove-grupo {
        cursor: pointer;
        opacity: 0.8;
        font-size: 14px;
        line-height: 1;
    }
    .grupo-chip .remove-grupo:hover { opacity: 1; }

    /* Fila de cabecera de grupo */
    .grupo-header td {
        background-color: #e3f2fd !important;
        font-weight: 700;
        color: #083CAE;
        padding: 10px !important;
        cursor: pointer;
        border-top: 2px solid #083CAE;
    }
    .grupo-header:hover td { background-color: #d0e3fa !important; }
    .grupo-header .grupo-toggle {
        display: inline-block;
        width: 18px;
        text-align: center;
        margin-right: 6px;
        transition: transform 0.2s;
    }
    .grupo-header .grupo-toggle.collapsed { transform: rotate(-90deg); }
    .grupo-count {
        background: #083CAE;
        color: white;
        padding: 1px 8px;
        border-radius: 10px;
        font-size: 11px;
        margin-left: 8px;
    }
    .grupo-subtotal {
        color: #28a745;
        margin-left: 8px;
        font-weight: 700;
    }

    /* Dropdown columnas */
    .col-check {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 6px 10px;
        cursor: pointer;
        border-radius: 4px;
        font-size: 13px;
        user-select: none;
    }
    .col-check:hover { background: #f0f4fa; }
    .col-check input { cursor: pointer; }
    .col-check input:disabled + span { color: #aaa; }

    @media (max-width: 768px) {
        div[style*="grid-template-columns: repeat(2, 1fr)"] { grid-template-columns: 1fr !important; }
    }
</style>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
// ============================================
// CONFIGURACIÓN
// ============================================
const ENDPOINTS = {
    contrarecibos:     '/admin/api/contrarecibos',
    codigosSat:        '/admin/api/contrarecibos/codigos-sat',
    facturasParaPago:  '/admin/api/facturas-para-pago',
    contactos:         '/api/contactos-para-contrarecibo',
};

// Definición central de columnas (clave => {label, getValue, align})
const COLUMNAS_DEF = {
    estatus:             { label: 'Estatus',       align: 'center' },
    fecha:               { label: 'Fecha',         align: 'center' },
    folio:               { label: 'Folio',         align: 'center' },
    cliente:             { label: 'Cliente',       align: 'left'   },
    rfc:                 { label: 'RFC',           align: 'left'   },
    forma_pago:          { label: 'Forma de Pago', align: 'left'   },
    referencia_bancaria: { label: 'Referencia',    align: 'left'   },
    codigo_sat:          { label: 'Código SAT',    align: 'left'   },
    monto:               { label: 'Monto',         align: 'right'  },
    acciones:            { label: 'Acciones',      align: 'center' },
};

// Columnas que NO se pueden ocultar ni agrupar
const COLUMNAS_FIJAS = ['acciones'];

// ============================================
// VARIABLES GLOBALES
// ============================================
let datosContrarecibos = [];
let datosFiltrados = [];
let currentPage = 1;
const rowsPerPage = 10;
let facturasSeleccionadas = [];
let facturasDisponiblesCliente = [];
let cargandoFacturas = false;

let codigosSatCache = null;
let codigosSatCargando = false;

// Estado de columnas visibles (persistido)
let columnasVisibles = {};

// Estado de agrupación (una sola columna por simplicidad, como en el ticket original)
let columnaAgrupada = null;
// Grupos colapsados (por valor)
let gruposColapsados = new Set();

// ============================================
// UTILIDADES
// ============================================
function formatCurrency(amount) {
    if (amount === null || amount === undefined) amount = 0;
    return '$' + parseFloat(amount).toFixed(2).replace(/\d(?=(\d{3})+\.)/g, '$&,');
}

function formatDate(dateString) {
    if (!dateString) return '-';
    try {
        const date = new Date(dateString);
        if (isNaN(date.getTime())) return dateString;
        return date.toLocaleDateString('es-MX');
    } catch (e) { return dateString; }
}

function getBadgeClass(estatus) {
    const map = { 1: 'badge-pendiente', 19: 'badge-aplicado', 21: 'badge-cancelado' };
    return map[estatus] || 'badge-pendiente';
}

function getEstatusDisplay(estatus) {
    const map = { 1: 'Pendiente', 19: 'Aplicado', 21: 'Cancelado' };
    return map[estatus] || 'Pendiente';
}

function showLoading(show) {
    const overlay = document.getElementById('loadingOverlay');
    if (overlay) overlay.style.display = show ? 'flex' : 'none';
}

function showError(msg) {
    Swal.fire({ icon: 'error', title: 'Error', text: msg, confirmButtonColor: '#083CAE' });
}

function showSuccess(msg) {
    Swal.fire({ icon: 'success', title: 'Éxito', text: msg, confirmButtonColor: '#083CAE', timer: 3000, showConfirmButton: false });
}

async function fetchJSON(url, options = {}) {
    const response = await fetch(url, options);
    const contentType = response.headers.get('content-type') || '';
    const text = await response.text();

    if (!contentType.includes('application/json')) {
        console.error(`[fetchJSON] ${url} NO devolvió JSON. Status: ${response.status}`, text.substring(0, 300));
        let hint = '';
        if (response.status === 401 || response.status === 302 || text.includes('login')) {
            hint = 'Sesión expirada. Recarga la página e inicia sesión de nuevo.';
        } else if (response.status === 404) {
            hint = `La ruta ${url} no existe.`;
        } else if (response.status === 500) {
            hint = 'Error 500 del servidor. Revisa storage/logs/laravel.log.';
        } else {
            hint = `Respuesta inesperada (HTTP ${response.status}).`;
        }
        throw new Error(hint);
    }

    if (!response.ok) {
        let json = {};
        try { json = JSON.parse(text); } catch (e) {}
        throw new Error(json.message || `HTTP ${response.status}`);
    }

    return JSON.parse(text);
}

// ============================================
// COLUMNAS: visibilidad + persistencia
// ============================================
const STORAGE_COLS_KEY = 'contrarecibos_columnas_visibles';
const STORAGE_GRUPO_KEY = 'contrarecibos_columna_agrupada';

function inicializarColumnas() {
    const saved = localStorage.getItem(STORAGE_COLS_KEY);
    if (saved) {
        try {
            const parsed = JSON.parse(saved);
            Object.keys(COLUMNAS_DEF).forEach(k => {
                columnasVisibles[k] = COLUMNAS_FIJAS.includes(k) ? true : (parsed[k] !== false);
            });
            return;
        } catch (e) { /* ignore */ }
    }
    Object.keys(COLUMNAS_DEF).forEach(k => { columnasVisibles[k] = true; });
}

function guardarColumnas() {
    localStorage.setItem(STORAGE_COLS_KEY, JSON.stringify(columnasVisibles));
}

function renderListaColumnas() {
    const cont = document.getElementById('listaColumnas');
    if (!cont) return;
    let html = '';
    Object.entries(COLUMNAS_DEF).forEach(([key, def]) => {
        const checked = columnasVisibles[key] ? 'checked' : '';
        const disabled = COLUMNAS_FIJAS.includes(key) ? 'disabled' : '';
        const title = COLUMNAS_FIJAS.includes(key) ? 'title="Columna fija"' : '';
        html += `
            <label class="col-check" ${title}>
                <input type="checkbox" data-col="${key}" ${checked} ${disabled}>
                <span>${def.label}</span>
            </label>
        `;
    });
    cont.innerHTML = html;

    cont.querySelectorAll('input[type="checkbox"]').forEach(chk => {
        chk.addEventListener('change', (e) => {
            const col = e.target.dataset.col;
            columnasVisibles[col] = e.target.checked;
            guardarColumnas();
            aplicarVisibilidadColumnas();
        });
    });
}

function aplicarVisibilidadColumnas() {
    // Aplica a <th> y a cada <td> (por data-col en th, index en td)
    const ths = document.querySelectorAll('#theadRow th');
    ths.forEach(th => {
        const col = th.dataset.col;
        if (!col) return;
        th.style.display = columnasVisibles[col] ? '' : 'none';
    });

    // Los <td> se regeneran en cargarTabla, pero los actuales deben ajustarse también
    document.querySelectorAll('#tablaBody tr').forEach(tr => {
        if (tr.classList.contains('grupo-header')) return;
        const tds = tr.querySelectorAll('td');
        Object.keys(COLUMNAS_DEF).forEach((col, idx) => {
            if (tds[idx]) tds[idx].style.display = columnasVisibles[col] ? '' : 'none';
        });
    });

    // tfoot: total ocupa columnas visibles
    const tfoot = document.querySelector('#tablaContrarecibos tfoot tr');
    if (tfoot) {
        const tds = tfoot.querySelectorAll('td');
        const visibles = Object.keys(COLUMNAS_DEF).filter(k => columnasVisibles[k]);
        // tfoot tiene: [colspan label][monto][acciones vacío]
        // Recalcular colspan para que el total quede alineado con la columna monto
        const visiblesAntesDeMonto = visibles.slice(0, visibles.indexOf('monto')).length;
        tds[0].setAttribute('colspan', visiblesAntesDeMonto);
        tds[0].style.display = visibles.includes('monto') ? '' : 'none';
        tds[1].style.display = visibles.includes('monto') ? '' : 'none';
        tds[2].style.display = visibles.includes('acciones') ? '' : 'none';
    }
}

// ============================================
// AGRUPACIÓN: drag & drop
// ============================================
function inicializarAgrupacion() {
    const saved = localStorage.getItem(STORAGE_GRUPO_KEY);
    if (saved && COLUMNAS_DEF[saved]) columnaAgrupada = saved;

    const ths = document.querySelectorAll('#theadRow th[draggable="true"]');
    ths.forEach(th => {
        th.addEventListener('dragstart', (e) => {
            const col = th.dataset.col;
            if (!col || COLUMNAS_FIJAS.includes(col)) { e.preventDefault(); return; }
            e.dataTransfer.setData('text/plain', col);
            e.dataTransfer.effectAllowed = 'move';
        });
    });

    const zona = document.getElementById('zonaAgrupacion');
    if (!zona) return;

    zona.addEventListener('dragover', (e) => {
        e.preventDefault();
        e.dataTransfer.dropEffect = 'move';
        zona.classList.add('drag-over');
    });
    zona.addEventListener('dragleave', () => {
        zona.classList.remove('drag-over');
    });
    zona.addEventListener('drop', (e) => {
        e.preventDefault();
        zona.classList.remove('drag-over');
        const col = e.dataTransfer.getData('text/plain');
        if (!col || !COLUMNAS_DEF[col] || COLUMNAS_FIJAS.includes(col)) return;
        columnaAgrupada = col;
        gruposColapsados.clear();
        localStorage.setItem(STORAGE_GRUPO_KEY, col);
        renderZonaAgrupacion();
        currentPage = 1;
        cargarTabla();
    });

    renderZonaAgrupacion();
}

function renderZonaAgrupacion() {
    const zona = document.getElementById('zonaAgrupacion');
    const placeholder = document.getElementById('agrupacionPlaceholder');
    if (!zona) return;

    if (!columnaAgrupada) {
        zona.innerHTML = '<span id="agrupacionPlaceholder" style="color: #999; font-size: 12px;">Suelta aquí una columna…</span>';
        return;
    }

    const label = COLUMNAS_DEF[columnaAgrupada].label;
    zona.innerHTML = `
        <span class="grupo-chip">
            <i class="fas fa-layer-group"></i>
            ${label}
            <span class="remove-grupo" data-col="${columnaAgrupada}">&times;</span>
        </span>
    `;
    const btnRemove = zona.querySelector('.remove-grupo');
    btnRemove.addEventListener('click', () => {
        columnaAgrupada = null;
        gruposColapsados.clear();
        localStorage.removeItem(STORAGE_GRUPO_KEY);
        renderZonaAgrupacion();
        currentPage = 1;
        cargarTabla();
    });
}

// Obtiene el valor "de agrupación" de un item para una columna dada
function valorParaAgrupar(item, col) {
    switch (col) {
        case 'estatus':             return getEstatusDisplay(item.estatus);
        case 'fecha':               return formatDate(item.fecha);
        case 'folio':               return item.folio || '(sin folio)';
        case 'cliente':             return item.cliente || '(sin cliente)';
        case 'rfc':                 return item.rfc || '(sin RFC)';
        case 'forma_pago':          return item.forma_pago || '(sin forma de pago)';
        case 'referencia_bancaria': return item.referencia_bancaria || '(sin referencia)';
        case 'codigo_sat':          return item.codigo_sat_codigo
                                        ? `${item.codigo_sat_codigo} - ${item.codigo_sat_nombre || ''}`
                                        : '(sin código SAT)';
        case 'monto':               return formatCurrency(item.monto);
        default:                    return '-';
    }
}

// ============================================
// CARGA DE CÓDIGOS SAT (desde endpoint)
// ============================================
async function cargarCodigosSat() {
    if (codigosSatCache) return codigosSatCache;
    if (codigosSatCargando) {
        while (codigosSatCargando) {
            await new Promise(r => setTimeout(r, 100));
        }
        return codigosSatCache;
    }

    codigosSatCargando = true;

    try {
        const resp = await fetchJSON(ENDPOINTS.codigosSat);
        if (resp.success && Array.isArray(resp.data)) {
            codigosSatCache = resp.data;
            return codigosSatCache;
        } else {
            throw new Error(resp.message || 'Respuesta inválida del endpoint');
        }
    } catch (error) {
        console.error('[cargarCodigosSat] Error:', error);
        codigosSatCache = [];
        return [];
    } finally {
        codigosSatCargando = false;
    }
}

function llenarSelectCodigosSat(selectElement, valorSeleccionado = null) {
    const codigos = codigosSatCache || [];
    const hint = document.getElementById('codigo_sat_hint');

    if (codigos.length === 0) {
        selectElement.innerHTML = '<option value="" disabled>⚠️ No hay códigos SAT disponibles</option>';
        if (hint) {
            hint.innerHTML = '<i class="fas fa-exclamation-triangle" style="color:#dc3545;"></i> No se pudieron cargar los códigos SAT. Revisa la consola.';
            hint.style.color = '#dc3545';
        }
        return;
    }

    let html = '<option value="">Seleccionar código SAT...</option>';
    codigos.forEach(c => {
        const codigo = c.codigo_agrupador || c.codigo || '';
        const nombre = c.nombre_cuenta || c.nombre || '';
        const selected = valorSeleccionado && valorSeleccionado == c.id ? ' selected' : '';
        html += `<option value="${c.id}"${selected}>${codigo} - ${nombre}</option>`;
    });
    selectElement.innerHTML = html;

    if (hint) {
        hint.innerHTML = `<i class="fas fa-info-circle"></i> ${codigos.length} códigos SAT disponibles`;
        hint.style.color = '#6c757d';
    }
}

// ============================================
// CARGA DE DATOS
// ============================================
async function cargarDatos() {
    showLoading(true);

    const params = new URLSearchParams();
    const fi = document.getElementById('fechaInicio').value;
    const ff = document.getElementById('fechaFin').value;

    if (fi) params.append('fecha_inicio', fi);
    if (ff) params.append('fecha_fin', ff);

    try {
        const response = await fetchJSON(ENDPOINTS.contrarecibos + '?' + params.toString());

        if (response.success && response.data) {
            datosContrarecibos = response.data;
            datosFiltrados = [...datosContrarecibos];
            actualizarContadores(response.stats);
        } else {
            datosContrarecibos = [];
            datosFiltrados = [];
            actualizarContadores({ total: 0, pendientes: 0, aplicados: 0, cancelados: 0, monto_total: 0 });
        }
    } catch (error) {
        console.error('cargarDatos error:', error);
        datosContrarecibos = [];
        datosFiltrados = [];
        actualizarContadores({ total: 0, pendientes: 0, aplicados: 0, cancelados: 0, monto_total: 0 });
        Swal.fire({
            icon: 'warning',
            title: 'No se pudieron cargar los contrarecibos',
            html: `<div style="text-align:left; font-size:13px;">
                <p>${error.message}</p>
                <hr>
                <p style="color:#666;">Abre la consola del navegador (F12) para ver el detalle.</p>
            </div>`,
            confirmButtonColor: '#083CAE'
        });
    } finally {
        // Aplicar filtro de texto si hay búsqueda activa
        aplicarFiltros(false);
        cargarTabla();
        showLoading(false);
    }
}

function actualizarContadores(stats) {
    document.getElementById('totalContrarecibos').textContent = stats.total || 0;
    document.getElementById('totalPendientes').textContent = stats.pendientes || 0;
    document.getElementById('totalAplicados').textContent = stats.aplicados || 0;
    document.getElementById('montoTotal').textContent = formatCurrency(stats.monto_total || 0);
    const conCodigoSAT = datosContrarecibos.filter(c => c.codigo_sat_id).length;
    document.getElementById('totalConCodigoSAT').textContent = conCodigoSAT;
}

function calcularTotales(datos) {
    let total = 0;
    datos.forEach(item => { total += parseFloat(item.monto || 0); });
    document.getElementById('sumTotal').textContent = formatCurrency(total);
}

// ============================================
// RENDER TABLA (con agrupación + columnas)
// ============================================
function crearCelda(item, col) {
    const def = COLUMNAS_DEF[col];
    let contenido = '';
    let extra = '';
    switch (col) {
        case 'estatus':
            contenido = `<span class="badge ${getBadgeClass(item.estatus)}">${getEstatusDisplay(item.estatus)}</span>`;
            break;
        case 'fecha':
            contenido = formatDate(item.fecha);
            break;
        case 'folio':
            contenido = `<strong>${item.folio || '-'}</strong>`;
            break;
        case 'cliente':
            contenido = item.cliente || '-';
            break;
        case 'rfc':
            contenido = item.rfc || '-';
            break;
        case 'forma_pago':
            contenido = item.forma_pago || '-';
            break;
        case 'referencia_bancaria':
            contenido = item.referencia_bancaria || '-';
            break;
        case 'codigo_sat':
            contenido = item.codigo_sat_codigo
                ? `<small>${item.codigo_sat_codigo} - ${item.codigo_sat_nombre || ''}</small>`
                : '-';
            break;
        case 'monto':
            contenido = `<strong>${formatCurrency(item.monto)}</strong>`;
            break;
        case 'acciones':
            contenido = `
                <div style="display: flex; gap: 8px; justify-content: center;">
                    <i class="fas fa-edit" style="color: #ffc107; cursor: pointer;" title="Editar" data-id="${item.contrarecibo_id}"></i>
                    <i class="fas fa-eye" style="color: #083CAE; cursor: pointer;" title="Ver" data-id="${item.contrarecibo_id}"></i>
                    <i class="fas fa-trash-alt" style="color: #dc3545; cursor: pointer;" title="Eliminar" data-id="${item.contrarecibo_id}"></i>
                    <i class="fas fa-file-pdf" style="color: #dc3545; cursor: pointer;" title="PDF" data-id="${item.contrarecibo_id}"></i>
                    <i class="fas fa-print" style="color: #17a2b8; cursor: pointer;" title="Imprimir" data-id="${item.contrarecibo_id}"></i>
                </div>
            `;
            break;
        default:
            contenido = '-';
    }
    const align = def.align || 'left';
    const sticky = col === 'acciones'
        ? 'position: sticky; right: 0; background: white; box-shadow: -2px 0 5px rgba(0,0,0,0.1);'
        : '';
    return `<td style="padding: 10px 6px; text-align: ${align}; ${sticky}">${contenido}</td>`;
}

function renderFilaDatos(item) {
    let html = '<tr>';
    Object.keys(COLUMNAS_DEF).forEach(col => {
        if (!columnasVisibles[col]) return;
        html += crearCelda(item, col);
    });
    html += '</tr>';
    return html;
}

function cargarTabla() {
    const tbody = document.getElementById('tablaBody');
    const sinDatos = document.getElementById('sinDatosMensaje');
    const tablaContainer = document.getElementById('tablaContainer');
    if (!tbody) return;

    if (datosFiltrados.length === 0) {
        sinDatos.style.display = 'block';
        tablaContainer.style.display = 'none';
        calcularTotales([]);
        actualizarPaginacion(0);
        return;
    }

    sinDatos.style.display = 'none';
    tablaContainer.style.display = 'block';

    const start = (currentPage - 1) * rowsPerPage;
    const end = start + rowsPerPage;
    const pageData = datosFiltrados.slice(start, end);
    let html = '';

    if (!columnaAgrupada) {
        // ---- Sin agrupación ----
        pageData.forEach(item => {
            html += renderFilaDatos(item);
        });
    } else {
        // ---- Con agrupación ----
        // Agrupar los datos DE LA PÁGINA por el valor de la columna
        const grupos = new Map();
        pageData.forEach(item => {
            const v = valorParaAgrupar(item, columnaAgrupada);
            if (!grupos.has(v)) grupos.set(v, []);
            grupos.get(v).push(item);
        });

        const visiblesCols = Object.keys(COLUMNAS_DEF).filter(k => columnasVisibles[k]);
        const colspan = visiblesCols.length;

        grupos.forEach((items, valor) => {
            const colapsado = gruposColapsados.has(valor);
            const subtotal = items.reduce((s, i) => s + parseFloat(i.monto || 0), 0);
            const labelCol = COLUMNAS_DEF[columnaAgrupada].label;

            // Fila cabecera de grupo
            html += `
                <tr class="grupo-header" data-grupo="${encodeURIComponent(valor)}">
                    <td colspan="${colspan}" style="background-color: #e3f2fd; font-weight: 700; color: #083CAE; padding: 10px; cursor: pointer; border-top: 2px solid #083CAE;">
                        <span class="grupo-toggle ${colapsado ? 'collapsed' : ''}">
                            <i class="fas fa-chevron-down"></i>
                        </span>
                        <span>${labelCol}: <strong>${valor}</strong></span>
                        <span class="grupo-count">${items.length} registro${items.length !== 1 ? 's' : ''}</span>
                        <span class="grupo-subtotal">Subtotal: ${formatCurrency(subtotal)}</span>
                    </td>
                </tr>
            `;

            if (!colapsado) {
                items.forEach(item => {
                    html += renderFilaDatos(item);
                });
            }
        });
    }

    tbody.innerHTML = html;

    // Listeners: acciones
    tbody.querySelectorAll('.fa-edit').forEach(el => el.addEventListener('click', () => editarContrarecibo(el.dataset.id)));
    tbody.querySelectorAll('.fa-eye').forEach(el => el.addEventListener('click', () => verContrarecibo(el.dataset.id)));
    tbody.querySelectorAll('.fa-trash-alt').forEach(el => el.addEventListener('click', () => eliminarContrarecibo(el.dataset.id)));
    tbody.querySelectorAll('.fa-file-pdf').forEach(el => el.addEventListener('click', () => showSuccess('Generación de PDF en desarrollo')));
    tbody.querySelectorAll('.fa-print').forEach(el => el.addEventListener('click', () => window.print()));

    // Listeners: colapsar/expandir grupos
    tbody.querySelectorAll('.grupo-header').forEach(tr => {
        tr.addEventListener('click', () => {
            const valor = decodeURIComponent(tr.dataset.grupo);
            if (gruposColapsados.has(valor)) gruposColapsados.delete(valor);
            else gruposColapsados.add(valor);
            cargarTabla();
        });
    });

    calcularTotales(datosFiltrados);
    actualizarPaginacion(datosFiltrados.length);
    aplicarVisibilidadColumnas();
}

function actualizarPaginacion(total) {
    const start = (currentPage - 1) * rowsPerPage + 1;
    const end = Math.min(currentPage * rowsPerPage, total);
    document.getElementById('paginaActual').textContent = currentPage;
    document.getElementById('paginacionInfo').textContent = `Mostrando ${total === 0 ? 0 : start}-${end} de ${total} registros`;
}

// ============================================
// VER / EDITAR / ELIMINAR
// ============================================
async function verContrarecibo(id) {
    try {
        const data = await fetchJSON(`${ENDPOINTS.contrarecibos}/${id}`);
        if (!data.success) { showError(data.message || 'No encontrado'); return; }

        let facturasHtml = '';
        if (data.facturas && data.facturas.length > 0) {
            facturasHtml = '<hr><strong>Facturas aplicadas:</strong><table style="width:100%; margin-top:10px; font-size:12px;"><tr><th style="text-align:left;">Factura</th><th style="text-align:right;">Monto aplicado</th></tr>';
            data.facturas.forEach(f => {
                facturasHtml += `<tr><td>${f.serie || ''}-${f.folio || ''}</td><td style="text-align:right;">${formatCurrency(f.monto_aplicado)}</td></tr>`;
            });
            facturasHtml += '</table>';
        }

        const codigoSatInfo = data.data.codigo_sat_codigo
            ? `<p><strong>Código SAT:</strong> ${data.data.codigo_sat_codigo} - ${data.data.codigo_sat_nombre || ''}</p>`
            : '';

        Swal.fire({
            title: `Contrarecibo ${data.data.folio}`,
            html: `<div style="text-align:left; font-size:14px;">
                <p><strong>Cliente:</strong> ${data.data.cliente || '-'}</p>
                <p><strong>Fecha:</strong> ${formatDate(data.data.fecha_pago)}</p>
                <p><strong>Forma de Pago:</strong> ${data.data.forma_pago || '-'}</p>
                <p><strong>Referencia:</strong> ${data.data.referencia_bancaria || '-'}</p>
                <p><strong>Monto:</strong> ${formatCurrency(data.data.monto)}</p>
                ${codigoSatInfo}
                <p><strong>Observaciones:</strong> ${data.data.observaciones || '-'}</p>
                <p><strong>Estatus:</strong> <span class="badge ${getBadgeClass(data.data.estatus)}">${getEstatusDisplay(data.data.estatus)}</span></p>
                ${facturasHtml}
            </div>`,
            width: '600px',
            confirmButtonColor: '#083CAE'
        });
    } catch (error) {
        showError(error.message);
    }
}

async function editarContrarecibo(id) {
    try {
        const data = await fetchJSON(`${ENDPOINTS.contrarecibos}/${id}`);
        if (data.success) {
            document.getElementById('edit_contrarecibo_id').value = id;
            document.getElementById('edit_fecha_pago').value = data.data.fecha_pago;
            document.getElementById('edit_forma_pago').value = data.data.forma_pago || '';
            document.getElementById('edit_referencia_bancaria').value = data.data.referencia_bancaria || '';
            document.getElementById('edit_observaciones').value = data.data.observaciones || '';

            await cargarCodigosSat();
            llenarSelectCodigosSat(document.getElementById('edit_codigo_sat_id'), data.data.codigo_sat_id);

            document.getElementById('modalEditarContrarecibo').style.display = 'block';
            document.body.style.overflow = 'hidden';
        }
    } catch (error) {
        showError(error.message);
    }
}

function eliminarContrarecibo(id) {
    Swal.fire({
        title: '¿Eliminar contrarecibo?',
        text: 'Esta acción no se puede deshacer',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc3545',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Sí, eliminar',
        cancelButtonText: 'Cancelar'
    }).then(async (result) => {
        if (result.isConfirmed) {
            try {
                const data = await fetchJSON(`${ENDPOINTS.contrarecibos}/${id}`, {
                    method: 'DELETE',
                    headers: { 'X-CSRF-TOKEN': document.getElementById('csrf_token').value }
                });
                if (data.success) {
                    showSuccess(data.message);
                    cargarDatos();
                } else {
                    showError(data.message);
                }
            } catch (error) {
                showError(error.message);
            }
        }
    });
}

async function guardarEdicionContrarecibo() {
    const id = document.getElementById('edit_contrarecibo_id').value;
    const codigoSat = document.getElementById('edit_codigo_sat_id').value;
    if (!codigoSat) { showError('Seleccione un código SAT'); return; }

    const data = {
        fecha_pago: document.getElementById('edit_fecha_pago').value,
        forma_pago: document.getElementById('edit_forma_pago').value,
        referencia_bancaria: document.getElementById('edit_referencia_bancaria').value,
        observaciones: document.getElementById('edit_observaciones').value,
        codigo_sat_id: codigoSat
    };

    try {
        const resp = await fetchJSON(`${ENDPOINTS.contrarecibos}/${id}`, {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.getElementById('csrf_token').value },
            body: JSON.stringify(data)
        });
        if (resp.success) {
            showSuccess(resp.message);
            cerrarModalEditar();
            cargarDatos();
        } else {
            showError(resp.message);
        }
    } catch (error) {
        showError(error.message);
    }
}

function cerrarModalEditar() {
    document.getElementById('modalEditarContrarecibo').style.display = 'none';
    document.body.style.overflow = 'auto';
}

// ============================================
// MODAL NUEVO CONTRARECIBO
// ============================================
async function abrirModalNuevoContrarecibo() {
    const modal = document.getElementById('modalNuevoContrarecibo');
    if (!modal) return;

    document.getElementById('formNuevoContrarecibo').reset();
    facturasSeleccionadas = [];
    facturasDisponiblesCliente = [];
    actualizarListaFacturas();

    const hoy = new Date().toISOString().split('T')[0];
    document.getElementById('fecha_pago').value = hoy;

    modal.style.display = 'block';
    document.body.style.overflow = 'hidden';

    await Promise.all([
        cargarCombos(),
        cargarCodigosSat()
    ]);

    llenarSelectCodigosSat(document.getElementById('codigo_sat_id'));
}

function cerrarModalContrarecibo() {
    const modal = document.getElementById('modalNuevoContrarecibo');
    if (modal) { modal.style.display = 'none'; document.body.style.overflow = 'auto'; }
}

async function cargarCombos() {
    const selectContacto = document.getElementById('contacto_id');
    selectContacto.innerHTML = '<option value="">Cargando clientes...</option>';

    try {
        const data = await fetchJSON(ENDPOINTS.contactos);
        if (Array.isArray(data)) {
            selectContacto.innerHTML = '<option value="">Seleccionar cliente...</option>';
            if (data.length === 0) {
                selectContacto.innerHTML += '<option value="" disabled>No hay clientes registrados</option>';
            }
            data.forEach(c => {
                selectContacto.innerHTML += `<option value="${c.contacto_id}">${c.razon_social}${c.rfc ? ' - ' + c.rfc : ''}</option>`;
            });
        } else {
            throw new Error('Respuesta inesperada del endpoint de contactos');
        }
    } catch (error) {
        console.error('cargarCombos error:', error);
        selectContacto.innerHTML = '<option value="">Error al cargar clientes</option>';
        showError('No se pudieron cargar los clientes: ' + error.message);
    }

    selectContacto.onchange = function () {
        cargarFacturasDisponibles(this.value);
    };
}

async function cargarFacturasDisponibles(clienteId) {
    const noFacturasMsg = document.getElementById('noFacturasMsg');
    const loadingMsg = document.getElementById('loadingFacturasMsg');

    facturasSeleccionadas = [];
    facturasDisponiblesCliente = [];
    actualizarListaFacturas();

    if (!clienteId) {
        if (noFacturasMsg) {
            noFacturasMsg.style.display = 'block';
            noFacturasMsg.innerHTML = '<small><i class="fas fa-info-circle"></i> Seleccione un cliente para ver sus facturas disponibles</small>';
        }
        return;
    }

    if (loadingMsg) loadingMsg.style.display = 'block';
    if (noFacturasMsg) noFacturasMsg.style.display = 'none';
    cargandoFacturas = true;

    try {
        const data = await fetchJSON(ENDPOINTS.facturasParaPago + '?cliente_id=' + encodeURIComponent(clienteId));

        if (Array.isArray(data)) {
            facturasDisponiblesCliente = data;
            if (data.length === 0) {
                if (noFacturasMsg) {
                    noFacturasMsg.style.display = 'block';
                    noFacturasMsg.innerHTML = '<small><i class="fas fa-exclamation-triangle" style="color:#dc3545;"></i> Este cliente no tiene facturas con saldo pendiente</small>';
                }
            } else {
                if (noFacturasMsg) noFacturasMsg.style.display = 'none';
            }
        } else {
            throw new Error('El endpoint de facturas no devolvió un array');
        }
    } catch (error) {
        console.error('cargarFacturasDisponibles error:', error);
        facturasDisponiblesCliente = [];
        if (noFacturasMsg) {
            noFacturasMsg.style.display = 'block';
            noFacturasMsg.innerHTML = `<small><i class="fas fa-exclamation-triangle" style="color:#dc3545;"></i> ${error.message}</small>`;
        }
    } finally {
        cargandoFacturas = false;
        if (loadingMsg) loadingMsg.style.display = 'none';
    }
}

function agregarFactura() {
    const clienteId = document.getElementById('contacto_id').value;
    if (!clienteId) { showError('Primero seleccione un cliente'); return; }
    if (cargandoFacturas) { showError('Espere, cargando facturas...'); return; }
    if (facturasDisponiblesCliente.length === 0) { showError('Este cliente no tiene facturas con saldo pendiente'); return; }
    facturasSeleccionadas.push({ factura_id: '', monto: 0 });
    actualizarListaFacturas();
}

function removerFactura(index) {
    facturasSeleccionadas.splice(index, 1);
    actualizarListaFacturas();
}

function construirOpcionesFactura(indexActual) {
    let html = '<option value="">Seleccionar factura...</option>';
    facturasDisponiblesCliente.forEach(f => {
        const yaSeleccionada = facturasSeleccionadas.some((fs, i) => i !== indexActual && fs.factura_id == f.factura_id);
        if (yaSeleccionada) return;
        const saldo = parseFloat(f.saldo_restante || f.saldo_disponible || f.total || 0);
        const serie = f.serie || '';
        const folio = f.folio || '';
        const label = `${serie}${serie ? '-' : ''}${folio} | Saldo: ${formatCurrency(saldo)}`;
        html += `<option value="${f.factura_id}" data-saldo="${saldo}" data-total="${f.total}">${label}</option>`;
    });
    return html;
}

function actualizarListaFacturas() {
    const container = document.getElementById('facturasList');
    const noFacturasMsg = document.getElementById('noFacturasMsg');
    if (!container) return;

    if (facturasSeleccionadas.length === 0) {
        container.innerHTML = '';
        if (noFacturasMsg) noFacturasMsg.style.display = 'block';
        actualizarTotalPagar();
        return;
    }
    if (noFacturasMsg) noFacturasMsg.style.display = 'none';

    let html = '';
    facturasSeleccionadas.forEach((factura, index) => {
        html += `
            <div class="factura-row" data-index="${index}">
                <div style="display: flex; gap: 10px; align-items: center;">
                    <select class="factura-select" data-index="${index}" style="flex: 2; padding: 8px; border: 1px solid #ddd; border-radius: 4px;">
                        ${construirOpcionesFactura(index)}
                    </select>
                    <input type="number" class="factura-monto" data-index="${index}" placeholder="Monto a aplicar" step="0.01" min="0.01" value="${factura.monto || ''}" style="flex: 1; padding: 8px; border: 1px solid #ddd; border-radius: 4px;">
                    <button type="button" class="btn-remover-factura" data-index="${index}" style="background-color: #dc3545; color: white; border: none; padding: 8px 12px; border-radius: 4px; cursor: pointer;">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
                <small id="saldo-disponible-${index}" style="display: block; margin-top: 5px; color: #666;"></small>
            </div>
        `;
    });
    container.innerHTML = html;

    document.querySelectorAll('.factura-select').forEach(select => {
        const idx = parseInt(select.dataset.index);
        if (facturasSeleccionadas[idx]?.factura_id) {
            select.value = facturasSeleccionadas[idx].factura_id;
            const opt = select.options[select.selectedIndex];
            if (opt && opt.dataset.saldo) {
                const saldoEl = document.getElementById(`saldo-disponible-${idx}`);
                if (saldoEl) saldoEl.innerHTML = `<i class="fas fa-money-bill-wave"></i> Saldo disponible: ${formatCurrency(parseFloat(opt.dataset.saldo))}`;
            }
        }
        select.addEventListener('change', (e) => {
            const idxSel = parseInt(e.target.dataset.index);
            const option = e.target.options[e.target.selectedIndex];
            facturasSeleccionadas[idxSel].factura_id = e.target.value ? parseInt(e.target.value) : '';
            if (option && option.dataset.saldo) {
                const maxMonto = parseFloat(option.dataset.saldo);
                const montoInput = document.querySelector(`.factura-monto[data-index="${idxSel}"]`);
                if (montoInput) {
                    if (!montoInput.value || parseFloat(montoInput.value) > maxMonto) {
                        montoInput.value = maxMonto.toFixed(2);
                        facturasSeleccionadas[idxSel].monto = maxMonto;
                    }
                }
                const saldoEl = document.getElementById(`saldo-disponible-${idxSel}`);
                if (saldoEl) saldoEl.innerHTML = `<i class="fas fa-money-bill-wave"></i> Saldo disponible: ${formatCurrency(maxMonto)}`;
            } else {
                const saldoEl = document.getElementById(`saldo-disponible-${idxSel}`);
                if (saldoEl) saldoEl.innerHTML = '';
            }
            actualizarTotalPagar();
        });
    });

    document.querySelectorAll('.factura-monto').forEach(input => {
        const idx = parseInt(input.dataset.index);
        input.addEventListener('input', (e) => {
            const monto = parseFloat(e.target.value) || 0;
            const select = document.querySelector(`.factura-select[data-index="${idx}"]`);
            const option = select?.options[select.selectedIndex];
            const maxMonto = option && option.dataset.saldo ? parseFloat(option.dataset.saldo) : Infinity;
            if (monto > maxMonto) {
                e.target.value = maxMonto.toFixed(2);
                facturasSeleccionadas[idx].monto = maxMonto;
                showError(`El monto no puede exceder el saldo disponible (${formatCurrency(maxMonto)})`);
            } else {
                facturasSeleccionadas[idx].monto = monto;
            }
            actualizarTotalPagar();
        });
    });

    document.querySelectorAll('.btn-remover-factura').forEach(btn => {
        const idx = parseInt(btn.dataset.index);
        btn.addEventListener('click', () => removerFactura(idx));
    });

    actualizarTotalPagar();
}

function actualizarTotalPagar() {
    let total = 0;
    facturasSeleccionadas.forEach(f => { total += parseFloat(f.monto) || 0; });
    document.getElementById('totalPagar').textContent = formatCurrency(total);
}

async function guardarContrarecibo() {
    const contacto_id = document.getElementById('contacto_id').value;
    const fecha_pago = document.getElementById('fecha_pago').value;
    const codigo_sat_id = document.getElementById('codigo_sat_id').value;

    if (!contacto_id) { showError('Seleccione un cliente'); return; }
    if (!fecha_pago) { showError('Seleccione una fecha de pago'); return; }
    if (!codigo_sat_id) { showError('Seleccione un código SAT'); return; }

    const facturasValidas = facturasSeleccionadas.filter(f => f.factura_id && parseFloat(f.monto) > 0);
    if (facturasValidas.length === 0) { showError('Agregue al menos una factura con monto válido'); return; }

    const total = facturasValidas.reduce((sum, f) => sum + parseFloat(f.monto), 0);

    const data = {
        contacto_id: parseInt(contacto_id),
        fecha_pago: fecha_pago,
        forma_pago: document.getElementById('forma_pago').value || null,
        referencia_bancaria: document.getElementById('referencia_bancaria').value || null,
        observaciones: document.getElementById('observaciones').value || null,
        codigo_sat_id: parseInt(codigo_sat_id),
        monto: total,
        facturas: facturasValidas.map(f => ({ factura_id: parseInt(f.factura_id), monto: parseFloat(f.monto) }))
    };

    showLoading(true);
    try {
        const resp = await fetchJSON(ENDPOINTS.contrarecibos, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.getElementById('csrf_token').value },
            body: JSON.stringify(data)
        });
        if (resp.success) {
            showSuccess(resp.message);
            cerrarModalContrarecibo();
            cargarDatos();
        } else {
            let msg = resp.message || 'Error al guardar';
            if (resp.errors) msg = Object.values(resp.errors).flat().join('\n');
            showError(msg);
        }
    } catch (error) {
        showError(error.message);
    } finally {
        showLoading(false);
    }
}

// ============================================
// EXPORTAR / FILTROS / PAGINACIÓN
// ============================================
function exportToExcel() {
    if (datosFiltrados.length === 0) { showError('No hay datos'); return; }
    const cols = Object.keys(COLUMNAS_DEF).filter(k => columnasVisibles[k] && k !== 'acciones');
    const headers = cols.map(c => COLUMNAS_DEF[c].label).join(',');
    let csv = headers + '\n';
    datosFiltrados.forEach(i => {
        const row = cols.map(c => {
            switch (c) {
                case 'estatus': return getEstatusDisplay(i.estatus);
                case 'fecha': return formatDate(i.fecha);
                case 'folio': return i.folio || '-';
                case 'cliente': return `"${i.cliente || '-'}"`;
                case 'rfc': return i.rfc || '-';
                case 'forma_pago': return i.forma_pago || '-';
                case 'referencia_bancaria': return i.referencia_bancaria || '-';
                case 'codigo_sat': return i.codigo_sat_codigo ? `"${i.codigo_sat_codigo} ${i.codigo_sat_nombre || ''}"` : '-';
                case 'monto': return i.monto || 0;
                default: return '-';
            }
        });
        csv += row.join(',') + '\n';
    });
    const blob = new Blob(["\uFEFF" + csv], { type: 'text/csv;charset=utf-8;' });
    const link = document.createElement('a');
    link.href = URL.createObjectURL(blob);
    link.download = `contrarecibos_${new Date().toISOString().split('T')[0]}.csv`;
    link.click();
    URL.revokeObjectURL(link.href);
    showSuccess('Exportación completada');
}

// Filtro local de búsqueda. Si `recargarTabla`=true, re-renderiza.
function aplicarFiltros(recargarTabla = true) {
    const fi = document.getElementById('fechaInicio').value;
    const ff = document.getElementById('fechaFin').value;
    const busq = (document.getElementById('buscador').value || '').toLowerCase().trim();

    let filtrados = [...datosContrarecibos];
    if (fi) filtrados = filtrados.filter(f => f.fecha >= fi);
    if (ff) filtrados = filtrados.filter(f => f.fecha <= ff);
    if (busq) {
        filtrados = filtrados.filter(f =>
            (f.cliente || '').toLowerCase().includes(busq) ||
            (f.folio || '').toLowerCase().includes(busq) ||
            (f.referencia_bancaria || '').toLowerCase().includes(busq)
        );
    }
    datosFiltrados = filtrados;
    currentPage = 1;
    if (recargarTabla) cargarTabla();
}

// ============================================
// INICIALIZACIÓN
// ============================================
document.addEventListener('DOMContentLoaded', function () {
    inicializarColumnas();
    renderListaColumnas();

    // Fechas por defecto ANTES de cargar
    const hoy = new Date();
    const hace30 = new Date(); hace30.setDate(hoy.getDate() - 30);
    document.getElementById('fechaInicio').value = hace30.toISOString().split('T')[0];
    document.getElementById('fechaFin').value = hoy.toISOString().split('T')[0];

    cargarDatos();
    inicializarAgrupacion();

    document.getElementById('btnAgregar').addEventListener('click', abrirModalNuevoContrarecibo);
    document.getElementById('btnExcel').addEventListener('click', exportToExcel);

    document.getElementById('fechaInicio').addEventListener('change', () => cargarDatos());
    document.getElementById('fechaFin').addEventListener('change', () => cargarDatos());
    document.getElementById('buscador').addEventListener('input', () => aplicarFiltros(true));

    // Toggle dropdown de columnas
    const btnColumnas = document.getElementById('btnColumnas');
    const dropdown = document.getElementById('dropdownColumnas');
    btnColumnas.addEventListener('click', (e) => {
        e.stopPropagation();
        dropdown.style.display = dropdown.style.display === 'none' ? 'block' : 'none';
    });
    document.addEventListener('click', (e) => {
        if (!dropdown.contains(e.target) && e.target !== btnColumnas && !btnColumnas.contains(e.target)) {
            dropdown.style.display = 'none';
        }
    });
    document.getElementById('btnResetColumnas').addEventListener('click', () => {
        Object.keys(COLUMNAS_DEF).forEach(k => { columnasVisibles[k] = true; });
        guardarColumnas();
        renderListaColumnas();
        aplicarVisibilidadColumnas();
    });

    document.getElementById('btnPrimeraPagina').addEventListener('click', () => { currentPage = 1; cargarTabla(); });
    document.getElementById('btnAnteriorPagina').addEventListener('click', () => { if (currentPage > 1) { currentPage--; cargarTabla(); } });
    document.getElementById('btnSiguientePagina').addEventListener('click', () => { const max = Math.ceil(datosFiltrados.length / rowsPerPage); if (currentPage < max) { currentPage++; cargarTabla(); } });
    document.getElementById('btnUltimaPagina').addEventListener('click', () => { currentPage = Math.ceil(datosFiltrados.length / rowsPerPage); cargarTabla(); });

    document.getElementById('cerrarModal').addEventListener('click', cerrarModalContrarecibo);
    document.getElementById('btnCancelar').addEventListener('click', cerrarModalContrarecibo);
    document.getElementById('btnGuardar').addEventListener('click', guardarContrarecibo);
    document.getElementById('btnAgregarFactura').addEventListener('click', agregarFactura);

    document.getElementById('cerrarModalEditar').addEventListener('click', cerrarModalEditar);
    document.getElementById('btnCancelarEditar').addEventListener('click', cerrarModalEditar);
    document.getElementById('btnGuardarEditar').addEventListener('click', guardarEdicionContrarecibo);

    window.addEventListener('click', (e) => {
        if (e.target === document.getElementById('modalNuevoContrarecibo')) cerrarModalContrarecibo();
        if (e.target === document.getElementById('modalEditarContrarecibo')) cerrarModalEditar();
    });
});
</script>

@endsection