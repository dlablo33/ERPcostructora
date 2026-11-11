@extends('layouts.navigation')

@section('content')
{{-- ============================================================ --}}
{{-- PANEL DE DEBUG (solo visible con APP_DEBUG=true)              --}}
{{-- ============================================================ --}}
@if(config('app.debug'))
    <div id="debugBackend" style="background:#111; color:#0f0; font-family:monospace; font-size:11px; padding:8px; margin:4px; border-radius:4px;">
        <div>🔎 [BACKEND] tiposExpediente: {{ isset($tiposExpediente) ? $tiposExpediente->count() : 'NO ENVIADO' }}</div>
        <div>🔎 [BACKEND] empleados: {{ isset($empleados) ? $empleados->count() : 'NO ENVIADO' }}</div>
    </div>
@endif

<div class="min-h-screen bg-gray-50 text-gray-800">
    <section class="content container-fluid py-3">
        <!-- Expedientes -->
        <div class="semaforo card mt-2">
            <div class="semaforo card-header" style="background-color: #f4f6f9; border-bottom: 2px solid var(--color-primary); padding: 15px 20px;">
                <h2 style="color: var(--color-primary); font-weight: bold; margin: 0; font-size: 24px; text-align: center;">
                    Expedientes
                </h2>
            </div>

            <div class="card-body p-4">
                <!-- Filtros adicionales -->
                <div style="display: flex; gap: 15px; margin-bottom: 15px; flex-wrap: wrap;">
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <label style="font-size: 12px; font-weight: 600;">Filtrar por estatus:</label>
                        <select id="filtroEstatus" style="padding: 6px 10px; border: 1px solid #dee2e6; border-radius: 4px; font-size: 12px;">
                            <option value="">Todos</option>
                            <option value="Pendiente">Pendiente</option>
                            <option value="Aprobada">Aprobada</option>
                            <option value="Rechazada">Rechazada</option>
                            <option value="Resuelta">Resuelta</option>
                        </select>
                    </div>
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <label style="font-size: 12px; font-weight: 600;">Fecha desde:</label>
                        <input type="date" id="filtroFechaDesde" style="padding: 6px 10px; border: 1px solid #dee2e6; border-radius: 4px; font-size: 12px;">
                    </div>
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <label style="font-size: 12px; font-weight: 600;">Fecha hasta:</label>
                        <input type="date" id="filtroFechaHasta" style="padding: 6px 10px; border: 1px solid #dee2e6; border-radius: 4px; font-size: 12px;">
                    </div>
                    <div>
                        <button id="btnAplicarFiltros" style="background-color: var(--color-primary); color: white; border: none; border-radius: 4px; padding: 6px 15px; cursor: pointer; font-size: 12px;">
                            <i class="fas fa-search"></i> Aplicar
                        </button>
                        <button id="btnLimpiarFiltros" style="background-color: #6c757d; color: white; border: none; border-radius: 4px; padding: 6px 15px; cursor: pointer; font-size: 12px;">
                            <i class="fas fa-eraser"></i> Limpiar
                        </button>
                    </div>
                </div>

                <!-- Barra de herramientas -->
                <div style="display: flex; justify-content: space-between; align-items: center; gap: 10px; margin-bottom: 15px; flex-wrap: wrap;">
                    <!-- Grupo de agrupación -->
                    <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;" id="grupoAgrupacion">
                        <i class="fas fa-layer-group" style="color: var(--color-primary); font-size: 14px; cursor: pointer;" title="Arrastrar columnas para agrupar"></i>
                        <span style="color: #6c757d; font-size: 12px; font-style: italic;" id="textoAgrupar">arrastra una columna aquí para agrupar</span>
                        <div id="grupoColumnas" style="display: flex; gap: 5px; flex-wrap: wrap;"></div>
                    </div>

                    <!-- Botones -->
                    <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <label style="font-size: 12px;">Mostrar:</label>
                            <select id="perPage" style="padding: 6px 8px; border: 1px solid #dee2e6; border-radius: 4px; font-size: 12px;">
                                <option value="5">5</option>
                                <option value="10" selected>10</option>
                                <option value="25">25</option>
                                <option value="50">50</option>
                            </select>
                        </div>

                        <div>
                            <button id="btnAgregar"
                                    style="background-color: white; border: 1px solid var(--color-primary); border-radius: 4px; width: 36px; height: 36px; display: flex; align-items: center; justify-content: center; cursor: pointer;"
                                    title="Agregar expediente">
                                <i class="fas fa-plus" style="color: var(--color-primary);"></i>
                            </button>
                        </div>

                        <div>
                            <button id="btnExcel"
                                    style="background-color: white; border: 1px solid var(--color-primary); border-radius: 4px; padding: 8px 12px; cursor: pointer; font-size: 13px; display: flex; align-items: center; gap: 5px;">
                                <i class="fas fa-file-excel" style="color: var(--color-primary);"></i>
                                <span class="hide-mobile">Excel</span>
                            </button>
                        </div>

                        <div style="position: relative;">
                            <button id="btnColumnas"
                                    style="background-color: white; border: 1px solid var(--color-primary); border-radius: 4px; padding: 8px 12px; cursor: pointer; font-size: 13px; display: flex; align-items: center; gap: 5px;">
                                <i class="fas fa-columns" style="color: var(--color-primary);"></i>
                                <span class="hide-mobile">Columnas</span>
                            </button>

                            <div id="columnSelector" style="display: none; position: absolute; right: 0; top: 40px; background-color: white; border: 1px solid #dee2e6; border-radius: 4px; box-shadow: 0 4px 15px rgba(0,0,0,0.15); z-index: 9999; min-width: 250px; max-height: 350px; overflow-y: auto;">
                                <div style="padding: 10px; border-bottom: 1px solid #dee2e6; background-color: #f8f9fa; display: flex; justify-content: space-between;">
                                    <strong style="color: var(--color-primary); font-size: 13px;">Seleccionar Columnas</strong>
                                    <button onclick="cerrarColumnSelector()" style="border: none; background: none; cursor: pointer; font-size: 16px;">✕</button>
                                </div>
                                <div id="columnasLista" style="padding: 10px;"></div>
                            </div>
                        </div>

                        <div style="position: relative; min-width: 200px;">
                            <i class="fas fa-search" style="position: absolute; left: 10px; top: 50%; transform: translateY(-50%); color: var(--color-primary); font-size: 12px;"></i>
                            <input type="text" id="buscador" placeholder="Buscar..." style="width: 100%; padding: 8px 8px 8px 30px; border: 1px solid var(--color-primary); border-radius: 4px; font-size: 13px;">
                        </div>
                    </div>
                </div>

                <!-- Tabla de Expedientes -->
                <div class="table-container" style="border: 1px solid #dee2e6; border-radius: 4px; overflow-x: auto; background-color: white; width: 100%;">
                    <table class="table" id="tablaExpedientes" style="width: 100%; border-collapse: collapse; font-size: 12px; min-width: 800px;">
                        <thead style="background-color: var(--color-primary);">
                            <tr id="encabezadosTabla">
                                <th draggable="true" data-columna="expediente_id" style="padding: 12px 8px; border: 1px solid #dee2e6; background-color: var(--color-primary); color: white; text-align: center;">ID</th>
                                <th draggable="true" data-columna="estatus" style="padding: 12px 8px; border: 1px solid #dee2e6; background-color: var(--color-primary); color: white; text-align: center;">Estatus</th>
                                <th draggable="true" data-columna="empleado" style="padding: 12px 8px; border: 1px solid #dee2e6; background-color: var(--color-primary); color: white; text-align: center;">Empleado</th>
                                <th draggable="true" data-columna="tipo" style="padding: 12px 8px; border: 1px solid #dee2e6; background-color: var(--color-primary); color: white; text-align: center;">Tipo Expediente</th>
                                <th draggable="true" data-columna="descripcion" style="padding: 12px 8px; border: 1px solid #dee2e6; background-color: var(--color-primary); color: white; text-align: center;">Descripción</th>
                                <th draggable="true" data-columna="fecha" style="padding: 12px 8px; border: 1px solid #dee2e6; background-color: var(--color-primary); color: white; text-align: center;">Fecha</th>
                                <th style="padding: 12px 8px; border: 1px solid #dee2e6; background-color: var(--color-primary); color: white; text-align: center; position: sticky; right: 0; z-index: 35; box-shadow: -2px 0 5px rgba(0,0,0,0.1);">Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="tablaBody">
                            <tr>
                                <td colspan="7" style="text-align: center; padding: 40px;">
                                    <i class="fas fa-spinner fa-spin" style="font-size: 24px; color: var(--color-primary);"></i>
                                    <p style="margin-top: 10px;">Cargando expedientes...</p>
                                </td>
                            </tr>
                        </tbody>
                        <tfoot style="background-color: #f8f9fa;">
                            <tr id="totalesFooter">
                                <td colspan="7" style="padding: 10px; border: 1px solid #dee2e6; text-align: center; font-weight: bold; font-size: 13px;">
                                    Total: <span id="totalRegistros">0</span> |
                                    Pendientes: <span id="totalPendientes">0</span> |
                                    Aprobadas: <span id="totalAprobadas">0</span> |
                                    Rechazadas: <span id="totalRechazadas">0</span> |
                                    Resueltas: <span id="totalResueltas">0</span>
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <!-- Paginación -->
                <div id="paginacion" style="display: flex; justify-content: space-between; align-items: center; margin-top: 15px; padding: 10px; background-color: white; border: 1px solid #dee2e6; border-radius: 4px;">
                    <div style="font-size: 13px; color: #6c757d;">
                        Mostrando <span id="desde">0</span> a <span id="hasta">0</span> de <span id="total">0</span> registros
                    </div>
                    <div style="display: flex; gap: 5px;">
                        <button id="prevPage" style="padding: 6px 12px; border: 1px solid #dee2e6; background-color: white; border-radius: 4px; cursor: pointer; font-size: 13px;" disabled>Anterior</button>
                        <span id="paginaActual" style="padding: 6px 12px; background-color: var(--color-primary); color: white; border-radius: 4px; font-size: 13px;">1</span>
                        <button id="nextPage" style="padding: 6px 12px; border: 1px solid #dee2e6; background-color: white; border-radius: 4px; cursor: pointer; font-size: 13px;">Siguiente</button>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<!-- MODAL PARA AGREGAR/EDITAR EXPEDIENTE -->
<div id="modalExpediente" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.5); z-index: 100000; align-items: center; justify-content: center;">
    <div style="background-color: white; border-radius: 8px; width: 95%; max-width: 600px; max-height: 90vh; overflow-y: auto; position: relative; animation: slideIn 0.3s ease;">
        <div style="background: var(--color-primary); padding: 15px 20px; border-radius: 8px 8px 0 0; position: sticky; top: 0; z-index: 10;">
            <div style="display: flex; justify-content: space-between; align-items: center;">
                <h3 style="color: white; margin: 0; font-size: 18px;" id="modalTitulo">
                    <i class="fas fa-folder-open"></i> Nuevo Expediente
                </h3>
                <button onclick="cerrarModalExpediente()" style="background: rgba(255,255,255,0.2); border: none; width: 36px; height: 36px; border-radius: 50%; color: white; font-size: 18px; cursor: pointer;">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        </div>

        <form id="formExpediente" onsubmit="event.preventDefault(); guardarExpediente();">
            @csrf
            <input type="hidden" id="modalExpedienteId" value="">

            <div style="padding: 25px;">
                <!-- Empleado -->
                <div style="margin-bottom: 15px;">
                    <label style="font-size: 13px; font-weight: 600; display: block; margin-bottom: 5px;">Empleado *</label>
                    <select id="modalPlantillaId" style="width:100%; padding: 8px; border: 1px solid #ced4da; border-radius: 4px;" required>
                        <option value="">Cargando empleados...</option>
                    </select>
                </div>

                <!-- Tipo de Expediente -->
                <div style="margin-bottom: 15px;">
                    <label style="font-size: 13px; font-weight: 600; display: block; margin-bottom: 5px;">
                        Tipo de Expediente *
                        <button type="button" onclick="recargarTipos()" style="background:none; border:none; color:var(--color-primary); cursor:pointer; font-size:11px; margin-left:8px;" title="Recargar catálogo">🔄</button>
                        <button type="button" onclick="abrirNuevoTipo()" style="background:none; border:none; color:var(--color-primary); cursor:pointer; font-size:11px; margin-left:4px;" title="Crear nuevo tipo">➕</button>
                    </label>
                    <select id="modalCatTipoExpedienteId" style="width:100%; padding: 8px; border: 1px solid #ced4da; border-radius: 4px;" required>
                        <option value="">Cargando tipos...</option>
                    </select>
                    <small id="tipoInfo" style="display:block; margin-top:4px; font-size:11px; color:#6c757d;"></small>
                </div>

                <!-- Fecha del Expediente -->
                <div style="margin-bottom: 15px;">
                    <label style="font-size: 13px; font-weight: 600; display: block; margin-bottom: 5px;">Fecha del Expediente *</label>
                    <input type="date" id="modalFechaExpediente" style="width:100%; padding: 8px; border: 1px solid #ced4da; border-radius: 4px;" required>
                </div>

                <!-- Descripción -->
                <div style="margin-bottom: 15px;">
                    <label style="font-size: 13px; font-weight: 600; display: block; margin-bottom: 5px;">Descripción *</label>
                    <textarea id="modalDescripcion" rows="4" style="width:100%; padding: 8px; border: 1px solid #ced4da; border-radius: 4px;" placeholder="Describa el expediente..." required></textarea>
                </div>

                <!-- Estatus (solo para edición) -->
                <div style="margin-bottom: 15px; display: none;" id="campoEstatus">
                    <label style="font-size: 13px; font-weight: 600; display: block; margin-bottom: 5px;">Estatus</label>
                    <select id="modalEstatusExpediente" style="width:100%; padding: 8px; border: 1px solid #ced4da; border-radius: 4px;">
                        <option value="Pendiente">Pendiente</option>
                        <option value="Aprobada">Aprobada</option>
                        <option value="Rechazada">Rechazada</option>
                        <option value="Resuelta">Resuelta</option>
                    </select>
                </div>

                <!-- Comentarios de resolución (solo para edición) -->
                <div style="margin-bottom: 15px; display: none;" id="campoComentarios">
                    <label style="font-size: 13px; font-weight: 600; display: block; margin-bottom: 5px;">Comentarios de Resolución</label>
                    <textarea id="modalComentariosResolucion" rows="3" style="width:100%; padding: 8px; border: 1px solid #ced4da; border-radius: 4px;" placeholder="Comentarios sobre la resolución..."></textarea>
                </div>

                <!-- Botones -->
                <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px;">
                    <button type="button" onclick="cerrarModalExpediente()" style="padding: 8px 20px; border: 1px solid #ced4da; border-radius: 4px; background: white; cursor: pointer;">Cancelar</button>
                    <button type="submit" style="padding: 8px 30px; border: none; border-radius: 4px; background: var(--color-primary); color: white; cursor: pointer;">
                        <i class="fas fa-save"></i> Guardar
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- MODAL PARA VER DETALLE DE EXPEDIENTE -->
<div id="modalVerExpediente" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.5); z-index: 100000; align-items: center; justify-content: center;">
    <div style="background-color: white; border-radius: 8px; width: 95%; max-width: 700px; max-height: 90vh; overflow-y: auto; position: relative; animation: slideIn 0.3s ease;">
        <div style="background: var(--color-primary); padding: 15px 20px; border-radius: 8px 8px 0 0; position: sticky; top: 0;">
            <div style="display: flex; justify-content: space-between; align-items: center;">
                <h3 style="color: white; margin: 0;"><i class="fas fa-eye"></i> Detalle de Expediente</h3>
                <button onclick="cerrarModalVer()" style="background: rgba(255,255,255,0.2); border: none; width: 36px; height: 36px; border-radius: 50%; color: white; cursor: pointer;">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        </div>
        <div style="padding: 25px;" id="detalleExpedienteContenido"></div>
    </div>
</div>

<!-- MODAL PARA CAMBIAR ESTATUS DE EXPEDIENTE -->
<div id="modalCambiarEstatus" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.5); z-index: 100000; align-items: center; justify-content: center;">
    <div style="background-color: white; border-radius: 8px; width: 95%; max-width: 450px; max-height: 90vh; overflow-y: auto; position: relative; animation: slideIn 0.3s ease;">
        <div style="background: var(--color-primary); padding: 15px 20px; border-radius: 8px 8px 0 0; position: sticky; top: 0;">
            <div style="display: flex; justify-content: space-between; align-items: center;">
                <h3 style="color: white; margin: 0;"><i class="fas fa-exchange-alt"></i> Cambiar Estatus</h3>
                <button onclick="cerrarModalCambiarEstatus()" style="background: rgba(255,255,255,0.2); border: none; width: 36px; height: 36px; border-radius: 50%; color: white; cursor: pointer;">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        </div>
        <div style="padding: 25px;">
            <div style="margin-bottom: 15px;">
                <label style="font-size: 13px; font-weight: 600; display: block; margin-bottom: 5px;">Expediente ID: <span id="estatusExpedienteId" style="color: var(--color-primary);"></span></label>
            </div>
            <div style="margin-bottom: 15px;">
                <label style="font-size: 13px; font-weight: 600; display: block; margin-bottom: 5px;">Estatus Actual</label>
                <input type="text" id="estatusActual" readonly style="width:100%; padding: 8px; border: 1px solid #ced4da; border-radius: 4px; background-color: #e9ecef;">
            </div>
            <div style="margin-bottom: 15px;">
                <label style="font-size: 13px; font-weight: 600; display: block; margin-bottom: 5px;">Nuevo Estatus *</label>
                <select id="nuevoEstatus" style="width:100%; padding: 8px; border: 1px solid #ced4da; border-radius: 4px;">
                    <option value="Pendiente">Pendiente</option>
                    <option value="Aprobada">Aprobada</option>
                    <option value="Rechazada">Rechazada</option>
                    <option value="Resuelta">Resuelta</option>
                </select>
            </div>
            <div style="margin-bottom: 15px; display: none;" id="campoComentarioResolucion">
                <label style="font-size: 13px; font-weight: 600; display: block; margin-bottom: 5px;">Comentarios de Resolución</label>
                <textarea id="comentarioResolucion" rows="3" style="width:100%; padding: 8px; border: 1px solid #ced4da; border-radius: 4px;" placeholder="Agregar comentarios sobre la resolución..."></textarea>
            </div>
            <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px;">
                <button type="button" onclick="cerrarModalCambiarEstatus()" style="padding: 8px 20px; border: 1px solid #ced4da; border-radius: 4px; background: white; cursor: pointer;">Cancelar</button>
                <button type="button" onclick="actualizarEstatus()" style="padding: 8px 30px; border: none; border-radius: 4px; background: var(--color-primary); color: white; cursor: pointer;">
                    <i class="fas fa-save"></i> Actualizar
                </button>
            </div>
        </div>
    </div>
</div>

<!-- MODAL: NUEVO TIPO DE EXPEDIENTE -->
<div id="modalNuevoTipo" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.5); z-index: 100001; align-items: center; justify-content: center;">
    <div style="background-color: white; border-radius: 8px; width: 95%; max-width: 450px;">
        <div style="background: var(--color-primary); padding: 15px 20px; border-radius: 8px 8px 0 0; display: flex; justify-content: space-between;">
            <h3 style="color: white; margin: 0; font-size: 18px;">Nuevo Tipo de Expediente</h3>
            <button onclick="cerrarNuevoTipo()" style="background: none; border: none; color: white; font-size: 20px; cursor:pointer;">✕</button>
        </div>
        <div style="padding: 20px;">
            <div style="margin-bottom: 12px;">
                <label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 5px;">Nombre *</label>
                <input type="text" id="nuevoTipoNombre" style="width: 100%; padding: 8px; border: 1px solid #ced4da; border-radius: 4px;" placeholder="Ej. Permiso médico">
            </div>
            <div style="margin-bottom: 12px;">
                <label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 5px;">Descripción</label>
                <textarea id="nuevoTipoDescripcion" rows="2" style="width: 100%; padding: 8px; border: 1px solid #ced4da; border-radius: 4px;"></textarea>
            </div>
            <div style="margin-bottom: 12px;">
                <label style="display: flex; align-items: center; gap: 6px; font-size: 13px;">
                    <input type="checkbox" id="nuevoTipoRequiereComprobante"> Requiere comprobante
                </label>
            </div>
            <div style="margin-bottom: 12px;">
                <label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 5px;">Días máximos</label>
                <input type="number" id="nuevoTipoDiasMaximos" min="1" max="365" style="width: 100%; padding: 8px; border: 1px solid #ced4da; border-radius: 4px;" placeholder="Opcional">
            </div>
            <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px;">
                <button onclick="cerrarNuevoTipo()" style="padding: 8px 20px; border: 1px solid #ced4da; border-radius: 4px; background: white; cursor: pointer;">Cancelar</button>
                <button onclick="guardarNuevoTipo()" style="padding: 8px 20px; border: none; border-radius: 4px; background: var(--color-primary); color: white; cursor: pointer;">Crear</button>
            </div>
        </div>
    </div>
</div>

<!-- Notificación -->
<div id="notification" style="display: none; position: fixed; top: 20px; right: 20px; z-index: 1000000; min-width: 300px; background: white; border-radius: 8px; box-shadow: 0 4px 20px rgba(0,0,0,0.2); animation: slideInRight 0.3s ease; overflow: hidden;">
    <div id="notificationHeader" style="padding: 15px 20px; font-weight: bold; display: flex; align-items: center; gap: 10px;">
        <i id="notificationIcon" class="fas"></i>
        <span id="notificationTitle"></span>
    </div>
    <div id="notificationBody" style="padding: 15px 20px; border-top: 1px solid #eee;">
        <span id="notificationMessage"></span>
    </div>
</div>

<style>
    :root { --color-primary: #083CAE; }

    .table-container { border: 1px solid #dee2e6; border-radius: 4px; overflow-x: auto; background-color: white; width: 100%; box-shadow: 0 2px 4px rgba(0,0,0,0.05); }
    .table { width: 100%; border-collapse: collapse; font-size: 12px; min-width: 800px; }
    .table th { background-color: var(--color-primary) !important; color: white; padding: 12px 8px; border: 1px solid #dee2e6; font-size: 12px; white-space: nowrap; text-align: center; font-weight: 600; }
    .table td { padding: 10px 8px; border: 1px solid #dee2e6; font-size: 12px; vertical-align: middle; }
    tbody tr:nth-child(even) { background-color: #f8f9fa; }
    tbody tr:hover { background-color: #e8f0fe; }
    .table th:last-child, .table td:last-child { position: sticky !important; right: 0 !important; z-index: 35 !important; box-shadow: -2px 0 5px rgba(0, 0, 0, 0.1) !important; background-color: white !important; }
    .table th:last-child { background-color: var(--color-primary) !important; }
    .table td:last-child i { margin: 0 5px; font-size: 14px; cursor: pointer; transition: transform 0.2s; }
    .table td:last-child i:hover { transform: scale(1.2); }
    .table td:last-child i.fa-edit, .table td:last-child i.fa-eye { color: var(--color-primary); }
    .table td:last-child i.fa-exchange-alt { color: #17a2b8; }
    .table td:last-child i.fa-exchange-alt:hover { color: #0f6e8c; }
    .table td:last-child i.fa-trash { color: #dc3545; }

    .badge-activo { background-color: #28a745; color: white; padding: 4px 8px; border-radius: 3px; font-size: 11px; display: inline-block; min-width: 60px; text-align: center; }
    .badge-inactivo { background-color: #6c757d; color: white; padding: 4px 8px; border-radius: 3px; font-size: 11px; display: inline-block; min-width: 60px; text-align: center; }
    .badge-pendiente { background-color: #ffc107; color: #212529; padding: 4px 8px; border-radius: 3px; font-size: 11px; display: inline-block; min-width: 60px; text-align: center; }
    .badge-rechazada { background-color: #dc3545; color: white; padding: 4px 8px; border-radius: 3px; font-size: 11px; display: inline-block; min-width: 60px; text-align: center; }

    [draggable="true"] { cursor: grab; }
    .columna-agrupada { display: inline-flex; align-items: center; padding: 4px 12px; background-color: #e8f0fe; border-radius: 4px; color: var(--color-primary); font-size: 11px; border: 1px solid var(--color-primary); }
    .columna-agrupada .remover { margin-left: 5px; cursor: pointer; font-size: 12px; font-weight: bold; color: var(--color-primary); }

    #modalExpediente, #modalVerExpediente, #modalCambiarEstatus, #modalNuevoTipo { display: none; align-items: center; justify-content: center; }

    @keyframes slideIn { from { opacity: 0; transform: translateY(-50px); } to { opacity: 1; transform: translateY(0); } }
    @keyframes slideInRight { from { transform: translateX(100%); opacity: 0; } to { transform: translateX(0); opacity: 1; } }

    @media (max-width: 768px) {
        .hide-mobile { display: none !important; }
        .table-container { max-height: 400px; }
        .table td { padding: 8px 4px; font-size: 11px; }
        .table td:last-child i { margin: 0 3px; font-size: 12px; }
    }
</style>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
<meta name="csrf-token" content="{{ csrf_token() }}">

<script>
// ============================================================
// LOGS DE DEBUG
// ============================================================
const LOG = '🔷 [EXPEDIENTES]';
console.log(`${LOG} ============ INICIO DE CARGA ============`);
console.log(`${LOG} CSRF:`, document.querySelector('meta[name="csrf-token"]')?.content ? 'OK' : '❌ FALTA');

// ============================================================
// DATOS INICIALES DESDE EL BACKEND
// ============================================================
const tiposIniciales = @json($tiposExpediente ?? []);
const empleadosIniciales = @json($empleados ?? []);
console.log(`${LOG} Tipos iniciales desde backend:`, tiposIniciales.length, tiposIniciales);
console.log(`${LOG} Empleados iniciales desde backend:`, empleadosIniciales.length);

// ============================================================
// ESTADO GLOBAL
// ============================================================
let datosExpedientes = [];
let datosFiltrados = [];
let columnasAgrupadas = [];
let columnasVisibles = ['expediente_id', 'estatus', 'empleado', 'tipo', 'descripcion', 'fecha'];
let paginaActual = 1;
let registrosPorPagina = 10;
let totalRegistros = 0;
let modoAgrupado = false;
let datosAgrupados = [];
let expedienteIdActual = null;

const columnas = [
    { field: 'expediente_id', caption: 'ID', visible: true, type: 'number' },
    { field: 'estatus', caption: 'Estatus', visible: true, type: 'badge' },
    { field: 'empleado', caption: 'Empleado', visible: true },
    { field: 'tipo', caption: 'Tipo Expediente', visible: true },
    { field: 'descripcion', caption: 'Descripción', visible: true },
    { field: 'fecha', caption: 'Fecha', visible: true, type: 'date' }
];

// ============================================================
// UTILIDADES
// ============================================================
function mostrarNotificacion(tipo, mensaje) {
    const n = document.getElementById('notification');
    const h = document.getElementById('notificationHeader');
    const colores = { success: '#28a745', error: '#dc3545', warning: '#ffc107', info: '#17a2b8' };
    h.style.backgroundColor = colores[tipo] || colores.info;
    h.style.color = 'white';
    document.getElementById('notificationIcon').className = `fas fa-${tipo === 'success' ? 'check-circle' : tipo === 'error' ? 'times-circle' : tipo === 'warning' ? 'exclamation-triangle' : 'info-circle'}`;
    document.getElementById('notificationTitle').textContent = { success: 'Éxito', error: 'Error', warning: 'Advertencia', info: 'Información' }[tipo];
    document.getElementById('notificationMessage').textContent = mensaje;
    n.style.display = 'block';
    setTimeout(() => n.style.display = 'none', 3500);
}

function formatearValor(valor, tipo) {
    if (!valor && valor !== 0) return '-';
    if (typeof valor === 'object' && valor !== null) {
        if (valor.nombre_completo) return valor.nombre_completo;
        if (valor.nombre) {
            if (valor.apellido_paterno) {
                return `${valor.nombre} ${valor.apellido_paterno} ${valor.apellido_materno || ''}`.trim();
            }
            return valor.nombre;
        }
        if (valor.descripcion) return valor.descripcion;
        if (valor.toString && valor.toString() === '[object Object]') return '-';
        return JSON.stringify(valor);
    }
    if (tipo === 'badge') {
        const badges = {
            'Pendiente': '<span class="badge-pendiente">Pendiente</span>',
            'Aprobada': '<span class="badge-activo">Aprobada</span>',
            'Rechazada': '<span class="badge-rechazada">Rechazada</span>',
            'Resuelta': '<span class="badge-activo">Resuelta</span>'
        };
        return badges[valor] || `<span class="badge-pendiente">${valor}</span>`;
    }
    if (tipo === 'date' && valor) {
        try { return new Date(valor).toLocaleDateString('es-MX'); }
        catch { return valor; }
    }
    return valor;
}

function getCsrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.content
        || document.querySelector('input[name="_token"]')?.value
        || '';
}

// ============================================================
// CARGA DE DATOS
// ============================================================
function cargarExpedientes() {
    const params = new URLSearchParams();
    const buscar = document.getElementById('buscador')?.value || '';
    const estatus = document.getElementById('filtroEstatus')?.value || '';
    const fechaDesde = document.getElementById('filtroFechaDesde')?.value || '';
    const fechaHasta = document.getElementById('filtroFechaHasta')?.value || '';

    if (buscar) params.append('buscar', buscar);
    if (estatus) params.append('estatus', estatus);
    if (fechaDesde) params.append('fecha_desde', fechaDesde);
    if (fechaHasta) params.append('fecha_hasta', fechaHasta);

    const url = `/api/expedientes/datagrid?${params.toString()}`;
    console.log(`${LOG} → GET ${url}`);

    fetch(url, {
        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        credentials: 'same-origin'
    })
        .then(r => {
            console.log(`${LOG} ← Status expedientes: ${r.status}`);
            if (!r.ok) throw new Error(`HTTP ${r.status}`);
            return r.json();
        })
        .then(data => {
            console.log(`${LOG} 📦 Expedientes respuesta:`, data);
            if (data.success) {
                datosExpedientes = (data.data || []).map(exp => ({
                    ...exp,
                    empleado: exp.empleado || { nombre_completo: exp.empleado_nombre || '-' },
                    tipo: exp.tipo || exp.tipo_expediente || { nombre: exp.tipo_nombre || '-' },
                    fecha: exp.fecha_expediente || exp.fecha
                }));
                datosFiltrados = [...datosExpedientes];
                totalRegistros = datosExpedientes.length;

                document.getElementById('totalRegistros').textContent  = data.total ?? datosExpedientes.length;
                document.getElementById('totalPendientes').textContent = data.pendientes ?? 0;
                document.getElementById('totalAprobadas').textContent  = data.aprobadas ?? 0;
                document.getElementById('totalRechazadas').textContent = data.rechazadas ?? 0;
                document.getElementById('totalResueltas').textContent  = data.resueltas ?? 0;

                renderizarTabla();
                actualizarPaginacion();
            } else {
                mostrarNotificacion('error', data.message || 'Error al cargar datos');
                renderizarErrorTabla(data.message || 'No se pudieron cargar los expedientes');
            }
        })
        .catch(error => {
            console.error(`${LOG} ❌ Error cargando expedientes:`, error);
            mostrarNotificacion('error', 'Error de conexión: ' + error.message);
            renderizarErrorTabla('Error al cargar expedientes. Revisa la consola (F12) o el log de Laravel.');
        });
}

function renderizarErrorTabla(mensaje) {
    document.getElementById('tablaBody').innerHTML = `
        <tr><td colspan="7" style="text-align:center; padding:40px; color:#dc3545;">
            <i class="fas fa-exclamation-triangle" style="font-size:24px; margin-bottom:10px; display:block;"></i>
            ${mensaje}
        </td></tr>`;
}

// ============================================================
// CARGAR EMPLEADOS (con fallback)
// ============================================================
async function cargarEmpleados() {
    const select = document.getElementById('modalPlantillaId');
    console.log(`${LOG} 🔄 Cargando empleados...`);

    if (empleadosIniciales.length > 0) {
        console.log(`${LOG} ✅ Empleados del backend (${empleadosIniciales.length})`);
        select.innerHTML = '<option value="">-- Seleccionar empleado --</option>';
        empleadosIniciales.forEach(e => {
            const id = e.plantilla_id ?? e.id;
            const nombre = e.nombre_completo
                ?? `${e.nombre ?? ''} ${e.apellido_paterno ?? ''} ${e.apellido_materno ?? ''}`.trim();
            select.innerHTML += `<option value="${id}">${nombre}</option>`;
        });
        return;
    }

    console.log(`${LOG} 🌐 Sin empleados en backend, probando /api/plantilla/datagrid`);
    const urls = ['/api/empleados-disponibles', '/api/plantilla/datagrid', '/api/plantilla'];

    for (const url of urls) {
        try {
            console.log(`${LOG} → GET ${url}`);
            const res = await fetch(url, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin'
            });
            console.log(`${LOG} ← Status ${res.status} de ${url}`);
            if (!res.ok) continue;

            const data = await res.json();
            console.log(`${LOG} 📦 Empleados respuesta de ${url}:`, data);

            let lista = [];
            if (Array.isArray(data)) lista = data;
            else if (data.success && Array.isArray(data.data)) lista = data.data;
            else if (Array.isArray(data.data)) lista = data.data;

            if (lista.length > 0) {
                select.innerHTML = '<option value="">-- Seleccionar empleado --</option>';
                lista.forEach(e => {
                    const id = e.plantilla_id ?? e.id;
                    const nombre = e.nombre_completo
                        ?? `${e.nombre ?? ''} ${e.apellido_paterno ?? ''} ${e.apellido_materno ?? ''}`.trim();
                    select.innerHTML += `<option value="${id}">${nombre}</option>`;
                });
                console.log(`${LOG} ✅ Empleados cargados por AJAX: ${lista.length}`);
                return;
            }
        } catch (err) {
            console.error(`${LOG} ❌ Error en ${url}:`, err);
        }
    }
    console.error(`${LOG} ❌ No se pudieron cargar empleados`);
    select.innerHTML = '<option value="">❌ No se pudieron cargar empleados (revisa la tabla plantillas)</option>';
}

// ============================================================
// CARGAR TIPOS DE EXPEDIENTE (multi-fallback)
// ============================================================
async function cargarTiposExpediente() {
    const select = document.getElementById('modalCatTipoExpedienteId');
    console.log(`${LOG} 🔄 Cargando tipos de expediente...`);

    if (tiposIniciales.length > 0) {
        console.log(`${LOG} ✅ Tipos del backend (${tiposIniciales.length})`);
        poblarSelectTipos(select, tiposIniciales);
        return;
    }

    console.log(`${LOG} 🌐 Sin tipos en backend, probando endpoints AJAX...`);
    const urls = [
        '/api/expedientes/tipos',
        '/api/cat-tipos-expedientes/activos',
        '/api/cat-tipos-expedientes',
    ];

    for (const url of urls) {
        try {
            console.log(`${LOG} → GET ${url}`);
            const res = await fetch(url, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin'
            });
            console.log(`${LOG} ← Status ${res.status} de ${url}`);

            if (!res.ok) { console.warn(`${LOG} ⚠️ ${url} devolvió ${res.status}`); continue; }

            const data = await res.json();
            console.log(`${LOG} 📦 Tipos respuesta de ${url}:`, data);

            let tipos = [];
            if (Array.isArray(data)) tipos = data;
            else if (data.success && Array.isArray(data.data)) tipos = data.data;
            else if (Array.isArray(data.data)) tipos = data.data;

            if (tipos.length > 0) {
                poblarSelectTipos(select, tipos);
                return;
            }
        } catch (err) {
            console.error(`${LOG} ❌ Error en ${url}:`, err);
        }
    }

    console.error(`${LOG} ❌ No se pudieron cargar tipos`);
    select.innerHTML = '<option value="">❌ Sin tipos disponibles — usa ➕ para crear uno</option>';
}

function poblarSelectTipos(select, tipos) {
    select.innerHTML = '<option value="">-- Seleccionar tipo --</option>';
    tipos.forEach(t => {
        const id = t.cat_tipo_expediente_id ?? t.id;
        const nombre = t.nombre ?? '(sin nombre)';
        const requiere = t.requiere_comprobante ? ' 📎' : '';
        const diasMax = t.dias_maximos ?? '';
        if (!id) console.warn(`${LOG} ⚠️ Tipo sin ID:`, t);
        select.innerHTML += `<option value="${id}" data-dias="${diasMax}" data-requiere="${t.requiere_comprobante ? 1 : 0}">${nombre}${requiere}</option>`;
    });
    console.log(`${LOG} ✅ Select de tipos poblado con ${tipos.length} opciones`);
}

function recargarTipos() {
    tiposIniciales.length = 0;
    cargarTiposExpediente();
}

// ============================================================
// RENDERIZADO
// ============================================================
function renderizarTabla() {
    const tbody = document.getElementById('tablaBody');
    let datosMostrar = datosFiltrados;

    if (columnasAgrupadas.length) {
        const grupos = {};
        datosFiltrados.forEach(item => {
            let valor = item[columnasAgrupadas[0]] || 'Sin especificar';
            if (typeof valor === 'object') {
                valor = valor.nombre || valor.nombre_completo || 'Sin especificar';
            }
            if (!grupos[valor]) grupos[valor] = [];
            grupos[valor].push(item);
        });
        datosAgrupados = Object.entries(grupos).map(([v, i]) => ({ valor: v, items: i, count: i.length }));
        datosMostrar = datosAgrupados;
        modoAgrupado = true;
        totalRegistros = datosAgrupados.length;
    } else {
        modoAgrupado = false;
        totalRegistros = datosFiltrados.length;
    }

    const inicio = (paginaActual - 1) * registrosPorPagina;
    const pagina = datosMostrar.slice(inicio, inicio + registrosPorPagina);

    if (!pagina.length) {
        tbody.innerHTML = `<tr><td colspan="7" style="text-align:center; padding:40px;"><i class="fas fa-info-circle" style="font-size:24px; margin-bottom:10px; display:block;"></i>No hay expedientes registrados</td></tr>`;
        actualizarPaginacion();
        return;
    }

    let html = '';
    const accionesHtml = (item) => `
        <td style="padding:10px 8px; text-align:center; position: sticky; right: 0; background-color: white;">
            <i class="fas fa-eye" style="color:var(--color-primary); margin:0 5px; cursor:pointer;" onclick="verExpediente(${item.expediente_id})" title="Ver detalle"></i>
            <i class="fas fa-edit" style="color:var(--color-primary); margin:0 5px; cursor:pointer;" onclick="editarExpediente(${item.expediente_id})" title="Editar"></i>
            <i class="fas fa-exchange-alt" style="color:#17a2b8; margin:0 5px; cursor:pointer;" onclick="abrirModalCambiarEstatus(${item.expediente_id}, '${item.estatus}')" title="Cambiar estatus"></i>
            <i class="fas fa-trash" style="color:#dc3545; margin:0 5px; cursor:pointer;" onclick="eliminarExpediente(${item.expediente_id})" title="Eliminar"></i>
        </td>`;

    const filaHtml = (item) => {
        let tds = '';
        columnas.filter(c => columnasVisibles.includes(c.field)).forEach(c => {
            let valor = item[c.field];
            if (c.field === 'empleado' && typeof valor === 'object' && valor !== null) valor = valor.nombre_completo || valor.nombre || '-';
            if (c.field === 'tipo' && typeof valor === 'object' && valor !== null) valor = valor.nombre || '-';
            tds += `<td style="padding:10px 8px;">${formatearValor(valor, c.type)}</td>`;
        });
        return `<tr>${tds}${accionesHtml(item)}</tr>`;
    };

    if (modoAgrupado) {
        pagina.forEach(grupo => {
            html += `<tr style="background:#e3f2fd; font-weight:bold;"><td colspan="7" style="padding:10px 8px;"><i class="fas fa-folder-open"></i> ${columnasAgrupadas[0]}: ${grupo.valor} (${grupo.count} registros)</td></tr>`;
            grupo.items.forEach(item => { html += filaHtml(item); });
        });
    } else {
        pagina.forEach(item => { html += filaHtml(item); });
    }

    tbody.innerHTML = html;
    actualizarPaginacion();
}

function actualizarPaginacion() {
    const total = Math.ceil(totalRegistros / registrosPorPagina);
    const desde = totalRegistros === 0 ? 0 : (paginaActual - 1) * registrosPorPagina + 1;
    const hasta = Math.min(paginaActual * registrosPorPagina, totalRegistros);

    document.getElementById('desde').textContent = desde;
    document.getElementById('hasta').textContent = hasta;
    document.getElementById('total').textContent = totalRegistros;
    document.getElementById('paginaActual').textContent = paginaActual;
    document.getElementById('prevPage').disabled = paginaActual === 1;
    document.getElementById('nextPage').disabled = paginaActual === total || total === 0;
}

function cambiarPagina(dir) {
    const total = Math.ceil(totalRegistros / registrosPorPagina);
    if (dir === 'prev' && paginaActual > 1) paginaActual--;
    else if (dir === 'next' && paginaActual < total) paginaActual++;
    renderizarTabla();
}

function cambiarRegistrosPorPagina() {
    registrosPorPagina = parseInt(document.getElementById('perPage').value);
    paginaActual = 1;
    renderizarTabla();
}

function aplicarFiltros() {
    paginaActual = 1;
    cargarExpedientes();
}

function limpiarFiltros() {
    document.getElementById('filtroEstatus').value = '';
    document.getElementById('filtroFechaDesde').value = '';
    document.getElementById('filtroFechaHasta').value = '';
    document.getElementById('buscador').value = '';
    aplicarFiltros();
}

// ============================================================
// GUARDAR / EDITAR / ELIMINAR
// ============================================================
function guardarExpediente() {
    const id = document.getElementById('modalExpedienteId').value;
    const formData = new FormData();

    formData.append('plantilla_id', document.getElementById('modalPlantillaId').value);
    formData.append('cat_tipo_expediente_id', document.getElementById('modalCatTipoExpedienteId').value);
    formData.append('fecha_expediente', document.getElementById('modalFechaExpediente').value);
    formData.append('descripcion', document.getElementById('modalDescripcion').value);
    formData.append('_token', getCsrfToken());

    if (id) {
        formData.append('_method', 'PUT');
        formData.append('estatus', document.getElementById('modalEstatusExpediente').value);
        formData.append('comentarios_resolucion', document.getElementById('modalComentariosResolucion').value);
    }

    const url = id ? `/api/expedientes/${id}` : '/api/expedientes';
    console.log(`${LOG} 💾 Guardando en ${url}`, Object.fromEntries(formData.entries()));

    fetch(url, {
        method: 'POST',
        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        body: formData,
        credentials: 'same-origin'
    })
    .then(r => { console.log(`${LOG} ← Status guardar: ${r.status}`); return r.json(); })
    .then(data => {
        console.log(`${LOG} 📦 Respuesta guardar:`, data);
        if (data.success) {
            mostrarNotificacion('success', data.message || 'Expediente guardado exitosamente');
            cerrarModalExpediente();
            cargarExpedientes();
        } else {
            const errores = data.errors ? Object.values(data.errors).flat().join('\n') : (data.message || 'Error al guardar');
            mostrarNotificacion('error', errores);
        }
    })
    .catch(error => {
        console.error(`${LOG} ❌ Error guardando:`, error);
        mostrarNotificacion('error', 'Error de conexión: ' + error.message);
    });
}

function verExpediente(id) {
    fetch(`/api/expedientes/${id}`, {
        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        credentials: 'same-origin'
    })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                const exp = data.data;
                const getBadge = (estatus) => {
                    const badges = {
                        'Pendiente': '<span class="badge-pendiente">Pendiente</span>',
                        'Aprobada': '<span class="badge-activo">Aprobada</span>',
                        'Rechazada': '<span class="badge-rechazada">Rechazada</span>',
                        'Resuelta': '<span class="badge-activo">Resuelta</span>'
                    };
                    return badges[estatus] || estatus;
                };

                document.getElementById('detalleExpedienteContenido').innerHTML = `
                    <div style="background:#f8f9fa; padding:15px; border-radius:8px; margin-bottom:15px;">
                        <h4 style="color:var(--color-primary); margin:0 0 10px 0;">Información General</h4>
                        <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px;">
                            <div><strong>ID:</strong> ${exp.expediente_id}</div>
                            <div><strong>Estatus:</strong> ${getBadge(exp.estatus)}</div>
                            <div><strong>Empleado:</strong> ${exp.empleado?.nombre_completo || exp.empleado?.nombre || '-'}</div>
                            <div><strong>Tipo:</strong> ${exp.tipo_expediente?.nombre || '-'}</div>
                            <div><strong>Fecha:</strong> ${exp.fecha_expediente ? new Date(exp.fecha_expediente).toLocaleDateString('es-MX') : '-'}</div>
                            <div style="grid-column: span 2;"><strong>Descripción:</strong> ${exp.descripcion || '-'}</div>
                        </div>
                    </div>
                    ${exp.fecha_autorizacion ? `
                    <div style="background:#f8f9fa; padding:15px; border-radius:8px; margin-bottom:15px;">
                        <h4 style="color:var(--color-primary); margin:0 0 10px 0;">Autorización</h4>
                        <div><strong>Fecha autorización:</strong> ${new Date(exp.fecha_autorizacion).toLocaleDateString('es-MX')}</div>
                    </div>
                    ` : ''}
                    ${exp.comentarios_resolucion ? `
                    <div style="background:#f8f9fa; padding:15px; border-radius:8px;">
                        <h4 style="color:var(--color-primary); margin:0 0 10px 0;">Comentarios de Resolución</h4>
                        <div>${exp.comentarios_resolucion}</div>
                        <div><strong>Fecha resolución:</strong> ${exp.fecha_resolucion ? new Date(exp.fecha_resolucion).toLocaleDateString('es-MX') : '-'}</div>
                    </div>
                    ` : ''}
                `;
                document.getElementById('modalVerExpediente').style.display = 'flex';
                document.body.style.overflow = 'hidden';
            }
        })
        .catch(error => mostrarNotificacion('error', 'Error al cargar detalle'));
}

function editarExpediente(id) {
    fetch(`/api/expedientes/${id}`, {
        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        credentials: 'same-origin'
    })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                const exp = data.data;
                document.getElementById('modalExpedienteId').value = exp.expediente_id;
                document.getElementById('modalTitulo').innerHTML = '<i class="fas fa-edit"></i> Editar Expediente';
                document.getElementById('modalFechaExpediente').value = exp.fecha_expediente || '';
                document.getElementById('modalDescripcion').value = exp.descripcion || '';
                document.getElementById('modalEstatusExpediente').value = exp.estatus || 'Pendiente';
                document.getElementById('modalComentariosResolucion').value = exp.comentarios_resolucion || '';
                document.getElementById('campoEstatus').style.display = 'block';
                document.getElementById('campoComentarios').style.display = 'block';

                document.getElementById('modalExpediente').style.display = 'flex';
                document.body.style.overflow = 'hidden';

                // Poblar selects y luego asignar valores
                Promise.all([cargarEmpleados(), cargarTiposExpediente()]).then(() => {
                    setTimeout(() => {
                        document.getElementById('modalPlantillaId').value = exp.plantilla_id;
                        document.getElementById('modalCatTipoExpedienteId').value = exp.cat_tipo_expediente_id;
                    }, 100);
                });
            }
        })
        .catch(error => mostrarNotificacion('error', 'Error al cargar datos'));
}

function eliminarExpediente(id) {
    if (confirm('¿Estás seguro de eliminar este expediente?')) {
        fetch(`/api/expedientes/${id}`, {
            method: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': getCsrfToken(),
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            credentials: 'same-origin'
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                mostrarNotificacion('success', 'Expediente eliminado');
                cargarExpedientes();
            } else {
                mostrarNotificacion('error', data.message || 'Error al eliminar');
            }
        })
        .catch(error => mostrarNotificacion('error', 'Error de conexión'));
    }
}

// ============================================================
// MODALES
// ============================================================
function abrirModalNuevoExpediente() {
    console.log(`${LOG} ▶️ Abriendo modal nuevo expediente`);
    document.getElementById('formExpediente').reset();
    document.getElementById('modalExpedienteId').value = '';
    document.getElementById('modalTitulo').innerHTML = '<i class="fas fa-folder-open"></i> Nuevo Expediente';
    document.getElementById('campoEstatus').style.display = 'none';
    document.getElementById('campoComentarios').style.display = 'none';
    document.getElementById('modalFechaExpediente').value = new Date().toISOString().split('T')[0];
    document.getElementById('modalExpediente').style.display = 'flex';
    document.body.style.overflow = 'hidden';
    cargarTiposExpediente();
    cargarEmpleados();
}

function cerrarModalExpediente() {
    document.getElementById('modalExpediente').style.display = 'none';
    document.body.style.overflow = 'auto';
}

function cerrarModalVer() {
    document.getElementById('modalVerExpediente').style.display = 'none';
    document.body.style.overflow = 'auto';
}

function abrirModalCambiarEstatus(id, estatusActual) {
    expedienteIdActual = id;
    document.getElementById('estatusExpedienteId').textContent = id;
    document.getElementById('estatusActual').value = estatusActual;
    document.getElementById('nuevoEstatus').value = estatusActual;
    document.getElementById('campoComentarioResolucion').style.display =
        (estatusActual === 'Resuelta' || estatusActual === 'Aprobada' || estatusActual === 'Rechazada') ? 'block' : 'none';
    document.getElementById('modalCambiarEstatus').style.display = 'flex';
    document.body.style.overflow = 'hidden';
}

function cerrarModalCambiarEstatus() {
    document.getElementById('modalCambiarEstatus').style.display = 'none';
    document.body.style.overflow = 'auto';
    expedienteIdActual = null;
}

function actualizarEstatus() {
    if (!expedienteIdActual) return;

    const nuevoEstatus = document.getElementById('nuevoEstatus').value;
    const comentarios = document.getElementById('comentarioResolucion').value;

    const formData = new FormData();
    formData.append('estatus', nuevoEstatus);
    if (comentarios) formData.append('comentarios_resolucion', comentarios);
    if (nuevoEstatus === 'Resuelta' || nuevoEstatus === 'Aprobada' || nuevoEstatus === 'Rechazada') {
        formData.append('fecha_resolucion', new Date().toISOString().split('T')[0]);
    }
    formData.append('_method', 'PUT');
    formData.append('_token', getCsrfToken());

    fetch(`/api/expedientes/${expedienteIdActual}`, {
        method: 'POST',
        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        body: formData,
        credentials: 'same-origin'
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            mostrarNotificacion('success', `Estatus actualizado a "${nuevoEstatus}"`);
            cerrarModalCambiarEstatus();
            cargarExpedientes();
        } else {
            mostrarNotificacion('error', data.message || 'Error al actualizar estatus');
        }
    })
    .catch(error => {
        console.error(`${LOG} ❌ Error actualizando estatus:`, error);
        mostrarNotificacion('error', 'Error de conexión');
    });
}

// ============================================================
// MODAL NUEVO TIPO
// ============================================================
function abrirNuevoTipo() {
    document.getElementById('nuevoTipoNombre').value = '';
    document.getElementById('nuevoTipoDescripcion').value = '';
    document.getElementById('nuevoTipoRequiereComprobante').checked = false;
    document.getElementById('nuevoTipoDiasMaximos').value = '';
    document.getElementById('modalNuevoTipo').style.display = 'flex';
}

function cerrarNuevoTipo() {
    document.getElementById('modalNuevoTipo').style.display = 'none';
}

function guardarNuevoTipo() {
    const payload = {
        nombre: document.getElementById('nuevoTipoNombre').value.trim(),
        descripcion: document.getElementById('nuevoTipoDescripcion').value.trim() || null,
        requiere_comprobante: document.getElementById('nuevoTipoRequiereComprobante').checked,
        dias_maximos: document.getElementById('nuevoTipoDiasMaximos').value || null,
    };
    console.log(`${LOG} 💾 Creando nuevo tipo:`, payload);

    if (!payload.nombre) { alert('Escribe el nombre del tipo'); return; }

    fetch('/api/expedientes/tipos', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': getCsrfToken(),
            'X-Requested-With': 'XMLHttpRequest'
        },
        credentials: 'same-origin',
        body: JSON.stringify(payload)
    })
    .then(r => r.json())
    .then(data => {
        console.log(`${LOG} 📦 Respuesta nuevo tipo:`, data);
        if (data.success) {
            mostrarNotificacion('success', 'Tipo creado exitosamente');
            cerrarNuevoTipo();
            tiposIniciales.length = 0;
            cargarTiposExpediente();
        } else {
            const errores = data.errors ? Object.values(data.errors).flat().join('\n') : (data.message || 'No se pudo crear');
            mostrarNotificacion('error', errores);
        }
    })
    .catch(error => {
        console.error(`${LOG} ❌ Error creando tipo:`, error);
        mostrarNotificacion('error', 'Error de conexión');
    });
}

// ============================================================
// AGRUPACIÓN / COLUMNAS
// ============================================================
function actualizarGrupoColumnas() {
    const container = document.getElementById('grupoColumnas');
    const texto = document.getElementById('textoAgrupar');
    container.innerHTML = '';
    if (columnasAgrupadas.length === 0) {
        texto.style.display = 'inline';
    } else {
        texto.style.display = 'none';
        columnasAgrupadas.forEach(col => {
            const chip = document.createElement('span');
            chip.className = 'columna-agrupada';
            chip.innerHTML = `${col} <span class="remover" onclick="removerColumna('${col}')">&times;</span>`;
            container.appendChild(chip);
        });
    }
    paginaActual = 1;
    renderizarTabla();
}

function removerColumna(columna) {
    columnasAgrupadas = columnasAgrupadas.filter(c => c !== columna);
    actualizarGrupoColumnas();
}

function toggleColumnSelector() {
    const selector = document.getElementById('columnSelector');
    selector.style.display = selector.style.display === 'none' ? 'block' : 'none';
    if (selector.style.display === 'block') {
        const lista = document.getElementById('columnasLista');
        lista.innerHTML = columnas.map(col => `
            <div style="padding:5px 0; display:flex; align-items:center;">
                <input type="checkbox" id="chk_${col.field}" data-columna="${col.field}"
                    ${columnasVisibles.includes(col.field) ? 'checked' : ''}
                    onchange="toggleColumna('${col.field}', this.checked)"
                    style="margin-right:8px; accent-color:var(--color-primary);">
                <label for="chk_${col.field}" style="font-size:12px;">${col.caption}</label>
            </div>
        `).join('');
    }
}

function toggleColumna(columna, visible) {
    if (visible && !columnasVisibles.includes(columna)) columnasVisibles.push(columna);
    else if (!visible && columnasVisibles.includes(columna)) columnasVisibles = columnasVisibles.filter(c => c !== columna);
    renderizarTabla();
}

function cerrarColumnSelector() {
    document.getElementById('columnSelector').style.display = 'none';
}

// ============================================================
// INICIALIZACIÓN
// ============================================================
document.addEventListener('DOMContentLoaded', function () {
    console.log(`${LOG} ✅ DOM listo — iniciando carga de datos`);

    cargarExpedientes();
    cargarEmpleados();
    cargarTiposExpediente();

    document.getElementById('perPage').addEventListener('change', cambiarRegistrosPorPagina);
    document.getElementById('prevPage').addEventListener('click', () => cambiarPagina('prev'));
    document.getElementById('nextPage').addEventListener('click', () => cambiarPagina('next'));
    document.getElementById('btnAplicarFiltros').addEventListener('click', aplicarFiltros);
    document.getElementById('btnLimpiarFiltros').addEventListener('click', limpiarFiltros);
    document.getElementById('btnAgregar').addEventListener('click', abrirModalNuevoExpediente);
    document.getElementById('btnExcel').addEventListener('click', () => mostrarNotificacion('info', 'Exportando a Excel...'));
    document.getElementById('btnColumnas').addEventListener('click', toggleColumnSelector);

    let searchTimeout;
    document.getElementById('buscador').addEventListener('input', function () {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(aplicarFiltros, 400);
    });
    document.getElementById('filtroEstatus').addEventListener('change', aplicarFiltros);
    document.getElementById('filtroFechaDesde').addEventListener('change', aplicarFiltros);
    document.getElementById('filtroFechaHasta').addEventListener('change', aplicarFiltros);

    document.getElementById('nuevoEstatus').addEventListener('change', function () {
        document.getElementById('campoComentarioResolucion').style.display =
            (this.value === 'Resuelta' || this.value === 'Aprobada' || this.value === 'Rechazada') ? 'block' : 'none';
    });

    document.getElementById('modalCatTipoExpedienteId').addEventListener('change', function () {
        const opt = this.options[this.selectedIndex];
        const info = document.getElementById('tipoInfo');
        if (!opt || !opt.value) { info.textContent = ''; return; }
        const dias = opt.dataset.dias;
        const requiere = opt.dataset.requiere === '1';
        info.textContent = `Días máximos: ${dias || 'N/A'} · ${requiere ? 'Requiere comprobante 📎' : 'Sin comprobante'}`;
    });

    document.addEventListener('dragstart', (e) => {
        if (e.target.tagName === 'TH' && e.target.draggable) {
            e.dataTransfer.setData('text/plain', e.target.dataset.columna);
        }
    });

    document.getElementById('grupoAgrupacion').addEventListener('dragover', (e) => e.preventDefault());
    document.getElementById('grupoAgrupacion').addEventListener('drop', (e) => {
        e.preventDefault();
        const columna = e.dataTransfer.getData('text/plain');
        if (columna && !columnasAgrupadas.includes(columna)) {
            columnasAgrupadas.push(columna);
            actualizarGrupoColumnas();
        }
    });

    document.addEventListener('click', function (e) {
        if (!e.target.closest('#btnColumnas') && !e.target.closest('#columnSelector')) {
            document.getElementById('columnSelector').style.display = 'none';
        }
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            cerrarModalExpediente();
            cerrarModalVer();
            cerrarModalCambiarEstatus();
            cerrarNuevoTipo();
        }
    });

    document.getElementById('modalExpediente').addEventListener('click', function (e) {
        if (e.target === this) cerrarModalExpediente();
    });
    document.getElementById('modalVerExpediente').addEventListener('click', function (e) {
        if (e.target === this) cerrarModalVer();
    });
    document.getElementById('modalCambiarEstatus').addEventListener('click', function (e) {
        if (e.target === this) cerrarModalCambiarEstatus();
    });
    document.getElementById('modalNuevoTipo').addEventListener('click', function (e) {
        if (e.target === this) cerrarNuevoTipo();
    });
});
</script>
@endsection