@extends('layouts.navigation')

@section('content')
<div class="min-h-screen bg-gray-50 text-gray-800">
    <section class="content container-fluid py-3">
        <!-- Finiquitos y Liquidaciones -->
        <div class="semaforo card mt-2">
            <div class="semaforo card-header" style="background-color: #f4f6f9; border-bottom: 2px solid var(--color-primary); padding: 15px 20px;">
                <h2 style="color: var(--color-primary); font-weight: bold; margin: 0; font-size: 24px; text-align: center;">
                    <i class="fas fa-file-signature" style="margin-right: 10px;"></i> Finiquitos y Liquidaciones
                </h2>
            </div>

            <div class="card-body p-4">
                <!-- KPIs - Indicadores -->
                <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 15px; margin-bottom: 25px; width: 100%;">
                    <div style="border: 2px solid var(--color-primary); border-radius: 4px; padding: 12px 0; background-color: #2378e1; width: 100%; text-align: center;">
                        <div style="font-size: 14px; font-weight: 500; color: white; margin-bottom: 3px;">Total Procesos</div>
                        <div style="font-size: 32px; font-weight: bold; line-height: 1.2; color: white;">{{ $totalProcesos ?? 0 }}</div>
                    </div>
                    <div style="border: 2px solid var(--color-primary); border-radius: 4px; padding: 12px 0; background-color: #ffc107; width: 100%; text-align: center;">
                        <div style="font-size: 14px; font-weight: 500; color: #212529; margin-bottom: 3px;">Pendientes</div>
                        <div style="font-size: 32px; font-weight: bold; line-height: 1.2; color: #212529;">{{ $pendientes ?? 0 }}</div>
                    </div>
                    <div style="border: 2px solid var(--color-primary); border-radius: 4px; padding: 12px 0; background-color: #28a745; width: 100%; text-align: center;">
                        <div style="font-size: 14px; font-weight: 500; color: white; margin-bottom: 3px;">Autorizados</div>
                        <div style="font-size: 32px; font-weight: bold; line-height: 1.2; color: white;">{{ $autorizados ?? 0 }}</div>
                    </div>
                    <div style="border: 2px solid var(--color-primary); border-radius: 4px; padding: 12px 0; background-color: #17a2b8; width: 100%; text-align: center;">
                        <div style="font-size: 14px; font-weight: 500; color: white; margin-bottom: 3px;">Pagados</div>
                        <div style="font-size: 32px; font-weight: bold; line-height: 1.2; color: white;">{{ $pagados ?? 0 }}</div>
                    </div>
                </div>

                <!-- Barra de herramientas -->
                <div style="display: flex; justify-content: space-between; align-items: center; gap: 10px; margin-bottom: 15px; flex-wrap: wrap;">
                    <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;" id="grupoAgrupacion">
                        <i class="fas fa-layer-group" style="color: var(--color-primary); font-size: 14px;" title="Arrastra columnas aquí para agrupar"></i>
                        <span style="color: #6c757d; font-size: 12px; font-style: italic;" id="textoAgrupar">arrastra una columna aquí para agrupar</span>
                        <div id="grupoColumnas" style="display: flex; gap: 5px; flex-wrap: wrap;"></div>
                    </div>

                    <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                        <div>
                            <button id="btnAgregar" style="background-color: white; border: 1px solid var(--color-primary); border-radius: 4px; width: 36px; height: 36px; display: flex; align-items: center; justify-content: center; cursor: pointer; color: var(--color-primary); font-size: 16px;" title="Nuevo finiquito/liquidación" onclick="abrirModalFiniquito()">
                                <i class="fas fa-plus" style="color: var(--color-primary);"></i>
                            </button>
                        </div>
                        <div>
                            <button id="btnExcel" style="background-color: white; border: 1px solid var(--color-primary); border-radius: 4px; padding: 8px 12px; cursor: pointer; font-size: 13px; display: flex; align-items: center; gap: 5px; color: var(--color-primary);">
                                <i class="fas fa-file-excel" style="color: var(--color-primary);"></i>
                                <span class="hide-mobile">Excel</span>
                            </button>
                        </div>
                        <div style="position: relative;">
                            <button id="btnColumnas" style="background-color: white; border: 1px solid var(--color-primary); border-radius: 4px; padding: 8px 12px; cursor: pointer; font-size: 13px; display: flex; align-items: center; gap: 5px; color: var(--color-primary);" onclick="toggleColumnSelector(event)">
                                <i class="fas fa-columns" style="color: var(--color-primary);"></i>
                                <span class="hide-mobile">Columnas</span>
                            </button>
                            <div id="columnSelector" style="display: none; position: absolute; right: 0; top: 40px; background-color: white; border: 1px solid #dee2e6; border-radius: 4px; box-shadow: 0 4px 15px rgba(0,0,0,0.15); z-index: 9999; min-width: 300px; max-height: 400px; overflow-y: auto;">
                                <div style="padding: 10px; border-bottom: 1px solid #dee2e6; background-color: #f8f9fa; display: flex; justify-content: space-between; align-items: center;">
                                    <strong style="color: var(--color-primary); font-size: 13px;">Seleccionar Columnas</strong>
                                    <div style="display: flex; gap: 8px;">
                                        <button type="button" onclick="mostrarTodasColumnas()" style="border: none; background: none; cursor: pointer; font-size: 11px; color: var(--color-primary); font-weight: 600;">Mostrar todas</button>
                                        <button type="button" onclick="cerrarColumnSelector()" style="border: none; background: none; cursor: pointer; font-size: 16px;">✕</button>
                                    </div>
                                </div>
                                <div id="columnasLista" style="padding: 10px;"></div>
                            </div>
                        </div>
                        <div style="position: relative; min-width: 220px;">
                            <i class="fas fa-search" style="position: absolute; left: 10px; top: 50%; transform: translateY(-50%); color: var(--color-primary); font-size: 12px;"></i>
                            <input type="text" id="buscador" placeholder="Buscar por empleado, RFC, folio..." style="width: 100%; padding: 8px 8px 8px 30px; border: 1px solid var(--color-primary); border-radius: 4px; font-size: 13px;">
                        </div>
                    </div>
                </div>

                <!-- Tabla de Finiquitos -->
                <div class="table-container" style="border: 1px solid #dee2e6; border-radius: 4px; overflow-x: auto; background-color: white; width: 100%;">
                    <table class="table" id="tablaFiniquitos" style="width: 100%; border-collapse: collapse; font-size: 12px; min-width: 1400px;">
                        <thead style="background-color: var(--color-primary);">
                            <tr>
                                <th style="padding: 12px 8px; border: 1px solid #dee2e6; background-color: var(--color-primary); color: white; text-align: center;" draggable="true" data-columna="folio">Folio</th>
                                <th style="padding: 12px 8px; border: 1px solid #dee2e6; background-color: var(--color-primary); color: white; text-align: center;" draggable="true" data-columna="empleado">Empleado</th>
                                <th style="padding: 12px 8px; border: 1px solid #dee2e6; background-color: var(--color-primary); color: white; text-align: center;" draggable="true" data-columna="tipo">Tipo</th>
                                <th style="padding: 12px 8px; border: 1px solid #dee2e6; background-color: var(--color-primary); color: white; text-align: center;" draggable="true" data-columna="fecha_baja">Fecha Baja</th>
                                <th style="padding: 12px 8px; border: 1px solid #dee2e6; background-color: var(--color-primary); color: white; text-align: center;" draggable="true" data-columna="dias_vacaciones">Días Vac.</th>
                                <th style="padding: 12px 8px; border: 1px solid #dee2e6; background-color: var(--color-primary); color: white; text-align: center;" draggable="true" data-columna="prima_vacacional">Prima Vac.</th>
                                <th style="padding: 12px 8px; border: 1px solid #dee2e6; background-color: var(--color-primary); color: white; text-align: center;" draggable="true" data-columna="aguinaldo">Aguinaldo</th>
                                <th style="padding: 12px 8px; border: 1px solid #dee2e6; background-color: var(--color-primary); color: white; text-align: center;" draggable="true" data-columna="indemnizacion">Indemnización</th>
                                <th style="padding: 12px 8px; border: 1px solid #dee2e6; background-color: var(--color-primary); color: white; text-align: center;" draggable="true" data-columna="total">Total</th>
                                <th style="padding: 12px 8px; border: 1px solid #dee2e6; background-color: var(--color-primary); color: white; text-align: center;" draggable="true" data-columna="estatus">Estatus</th>
                                <th style="padding: 12px 8px; border: 1px solid #dee2e6; background-color: var(--color-primary); color: white; text-align: center; position: sticky; right: 0; z-index: 35; box-shadow: -2px 0 5px rgba(0,0,0,0.1);">Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="tablaFiniquitosBody">
                            @forelse($finiquitos as $finiquito)
                            <tr data-id="{{ $finiquito->id }}">
                                <td style="padding: 10px 8px; border: 1px solid #dee2e6; text-align: center;" data-columna="folio">{{ $finiquito->folio }}</td>
                                <td style="padding: 10px 8px; border: 1px solid #dee2e6; text-align: left;" data-columna="empleado">{{ $finiquito->nombre_empleado }}</td>
                                <td style="padding: 10px 8px; border: 1px solid #dee2e6; text-align: center;" data-columna="tipo">
                                    @if($finiquito->tipo == 'finiquito')
                                    <span class="badge-finiquito">Finiquito</span>
                                    @else
                                    <span class="badge-liquidacion">Liquidación</span>
                                    @endif
                                </td>
                                <td style="padding: 10px 8px; border: 1px solid #dee2e6; text-align: center;" data-columna="fecha_baja">{{ $finiquito->fecha_baja->format('d/m/Y') }}</td>
                                <td style="padding: 10px 8px; border: 1px solid #dee2e6; text-align: center;" data-columna="dias_vacaciones">{{ $finiquito->dias_vacaciones }}</td>
                                <td style="padding: 10px 8px; border: 1px solid #dee2e6; text-align: right;" data-columna="prima_vacacional">${{ number_format($finiquito->prima_vacacional, 2) }}</td>
                                <td style="padding: 10px 8px; border: 1px solid #dee2e6; text-align: right;" data-columna="aguinaldo">${{ number_format($finiquito->aguinaldo, 2) }}</td>
                                <td style="padding: 10px 8px; border: 1px solid #dee2e6; text-align: right;" data-columna="indemnizacion">${{ number_format($finiquito->indemnizacion, 2) }}</td>
                                <td style="padding: 10px 8px; border: 1px solid #dee2e6; text-align: right; font-weight: bold;" data-columna="total">${{ number_format($finiquito->total, 2) }}</td>
                                <td style="padding: 10px 8px; border: 1px solid #dee2e6; text-align: center;" data-columna="estatus">
                                    @php
                                        $badgeClass = match($finiquito->estatus) {
                                            'Pendiente' => 'badge-pendiente',
                                            'Autorizado' => 'badge-autorizado',
                                            'Pagado' => 'badge-pagado',
                                            'Cancelado' => 'badge-cancelado',
                                            default => 'badge-pendiente'
                                        };
                                    @endphp
                                    <span class="{{ $badgeClass }}">{{ $finiquito->estatus }}</span>
                                </td>
                                <td style="padding: 10px 8px; border: 1px solid #dee2e6; position: sticky; right: 0; background-color: white; box-shadow: -2px 0 5px rgba(0,0,0,0.1); text-align: center;">
                                    <i class="fas fa-eye" style="color: var(--color-primary); margin: 0 5px; cursor: pointer;" onclick="verDetalle({{ $finiquito->id }})" title="Ver detalle"></i>
                                    <i class="fas fa-edit" style="color: var(--color-primary); margin: 0 5px; cursor: pointer;" onclick="editarFiniquito({{ $finiquito->id }})" title="Editar"></i>
                                    @if($finiquito->estatus == 'Pendiente')
                                    <i class="fas fa-check-circle" style="color: #28a745; margin: 0 5px; cursor: pointer;" onclick="autorizarFiniquito({{ $finiquito->id }})" title="Autorizar"></i>
                                    @endif
                                    @if($finiquito->estatus == 'Autorizado')
                                    <i class="fas fa-money-bill-wave" style="color: #28a745; margin: 0 5px; cursor: pointer;" onclick="registrarPago({{ $finiquito->id }})" title="Registrar pago"></i>
                                    @endif
                                    <i class="fas fa-file-pdf" style="color: #dc3545; margin: 0 5px; cursor: pointer;" onclick="generarPDF({{ $finiquito->id }})" title="Generar PDF"></i>
                                    <i class="fas fa-trash" style="color: #dc3545; margin: 0 5px; cursor: pointer;" onclick="eliminarFiniquito({{ $finiquito->id }})" title="Eliminar"></i>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="11" style="text-align: center; padding: 40px;">
                                    <i class="fas fa-info-circle" style="font-size: 48px; color: #ccc;"></i>
                                    <p style="margin-top: 10px;">No hay finiquitos o liquidaciones registrados</p>
                                    <button onclick="abrirModalFiniquito()" style="margin-top: 10px; padding: 8px 20px; background-color: var(--color-primary); color: white; border: none; border-radius: 4px; cursor: pointer;">Registrar primer finiquito</button>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                        <tfoot style="background-color: #e9ecef; font-weight: bold;">
                            <tr>
                                <td colspan="8" style="padding: 12px 8px; border: 1px solid #dee2e6; text-align: right;">Total General:</td>
                                <td style="padding: 12px 8px; border: 1px solid #dee2e6; text-align: right; font-weight: bold;" data-columna="total">${{ number_format($finiquitos->sum('total'), 2) }}</td>
                                <td style="padding: 12px 8px; border: 1px solid #dee2e6; text-align: center;" data-columna="estatus">{{ $finiquitos->count() }} procesos</td>
                                <td style="padding: 12px 8px; border: 1px solid #dee2e6; position: sticky; right: 0; background-color: #e9ecef; box-shadow: -2px 0 5px rgba(0,0,0,0.1);"></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </section>
</div>

<!-- ================================================================ -->
<!-- MODAL DETALLE (SOLO LECTURA)                                     -->
<!-- ================================================================ -->
<div id="modalDetalle" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.5); z-index: 100001; align-items: center; justify-content: center;">
    <div style="background-color: white; border-radius: 8px; width: 95%; max-width: 900px; max-height: 90vh; overflow-y: auto; position: relative; animation: slideIn 0.3s ease;">
        <div style="background: var(--color-primary); padding: 15px 20px; border-radius: 8px 8px 0 0; display: flex; justify-content: space-between; align-items: center;">
            <h3 style="color: white; margin: 0; font-size: 18px;">
                <i class="fas fa-eye" style="margin-right: 8px;"></i> Detalle del Finiquito / Liquidación
            </h3>
            <button onclick="cerrarModalDetalle()" style="background: none; border: none; color: white; font-size: 20px; cursor: pointer;">✕</button>
        </div>

        <div id="detalleContenido" style="padding: 20px;">
            <!-- Spinner mientras carga -->
            <div id="detalleLoading" style="text-align: center; padding: 40px;">
                <i class="fas fa-spinner fa-spin" style="font-size: 32px; color: var(--color-primary);"></i>
                <p style="margin-top: 10px; color: #6c757d;">Cargando detalle...</p>
            </div>

            <div id="detalleData" style="display: none;">
                <!-- Encabezado: folio + estatus -->
                <div style="display: flex; justify-content: space-between; align-items: center; background: #f4f6f9; padding: 12px 15px; border-radius: 4px; margin-bottom: 15px;">
                    <div>
                        <div style="font-size: 11px; color: #6c757d; text-transform: uppercase; letter-spacing: 0.5px;">Folio</div>
                        <div style="font-size: 18px; font-weight: bold; color: var(--color-primary);" id="d_folio">—</div>
                    </div>
                    <div style="text-align: right;">
                        <div style="font-size: 11px; color: #6c757d; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 3px;">Estatus</div>
                        <div id="d_estatus">—</div>
                    </div>
                </div>

                <!-- Datos del empleado -->
                <h4 style="color: var(--color-primary); margin: 15px 0 10px; font-size: 14px; border-bottom: 1px solid #dee2e6; padding-bottom: 5px;">
                    <i class="fas fa-user" style="margin-right: 6px;"></i> Datos del Empleado
                </h4>
                <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 12px;">
                    <div>
                        <div style="font-size: 11px; color: #6c757d;">Empleado</div>
                        <div style="font-size: 14px; font-weight: 600;" id="d_empleado">—</div>
                    </div>
                    <div>
                        <div style="font-size: 11px; color: #6c757d;">RFC</div>
                        <div style="font-size: 14px; font-weight: 600;" id="d_rfc">—</div>
                    </div>
                    <div>
                        <div style="font-size: 11px; color: #6c757d;">Tipo</div>
                        <div style="font-size: 14px; font-weight: 600;" id="d_tipo">—</div>
                    </div>
                    <div>
                        <div style="font-size: 11px; color: #6c757d;">Antigüedad</div>
                        <div style="font-size: 14px; font-weight: 600;" id="d_antiguedad">—</div>
                    </div>
                    <div>
                        <div style="font-size: 11px; color: #6c757d;">Fecha de Ingreso</div>
                        <div style="font-size: 14px;" id="d_fecha_ingreso">—</div>
                    </div>
                    <div>
                        <div style="font-size: 11px; color: #6c757d;">Fecha de Baja</div>
                        <div style="font-size: 14px;" id="d_fecha_baja">—</div>
                    </div>
                    <div>
                        <div style="font-size: 11px; color: #6c757d;">Salario Diario</div>
                        <div style="font-size: 14px;" id="d_salario_diario">—</div>
                    </div>
                    <div>
                        <div style="font-size: 11px; color: #6c757d;">Salario Integrado</div>
                        <div style="font-size: 14px;" id="d_salario_integrado">—</div>
                    </div>
                    <div style="grid-column: span 2;">
                        <div style="font-size: 11px; color: #6c757d;">Motivo de Baja</div>
                        <div style="font-size: 14px;" id="d_motivo_baja">—</div>
                    </div>
                </div>

                <!-- Conceptos -->
                <h4 style="color: var(--color-primary); margin: 20px 0 10px; font-size: 14px; border-bottom: 1px solid #dee2e6; padding-bottom: 5px;">
                    <i class="fas fa-calculator" style="margin-right: 6px;"></i> Conceptos
                </h4>
                <table style="width: 100%; border-collapse: collapse; font-size: 13px;">
                    <tbody>
                        <tr>
                            <td style="padding: 8px; border: 1px solid #dee2e6;">Días de Vacaciones</td>
                            <td style="padding: 8px; border: 1px solid #dee2e6; text-align: right;" id="d_dias_vacaciones">—</td>
                        </tr>
                        <tr>
                            <td style="padding: 8px; border: 1px solid #dee2e6;">Prima Vacacional</td>
                            <td style="padding: 8px; border: 1px solid #dee2e6; text-align: right;" id="d_prima_vacacional">—</td>
                        </tr>
                        <tr>
                            <td style="padding: 8px; border: 1px solid #dee2e6;">Aguinaldo</td>
                            <td style="padding: 8px; border: 1px solid #dee2e6; text-align: right;" id="d_aguinaldo">—</td>
                        </tr>
                        <tr>
                            <td style="padding: 8px; border: 1px solid #dee2e6;">Indemnización</td>
                            <td style="padding: 8px; border: 1px solid #dee2e6; text-align: right;" id="d_indemnizacion">—</td>
                        </tr>
                        <tr style="background: #f4f6f9;">
                            <td style="padding: 10px; border: 1px solid #dee2e6; font-weight: bold;">TOTAL</td>
                            <td style="padding: 10px; border: 1px solid #dee2e6; text-align: right; font-weight: bold; color: var(--color-primary); font-size: 15px;" id="d_total">—</td>
                        </tr>
                    </tbody>
                </table>

                <!-- Observaciones -->
                <h4 style="color: var(--color-primary); margin: 20px 0 10px; font-size: 14px; border-bottom: 1px solid #dee2e6; padding-bottom: 5px;">
                    <i class="fas fa-comment-alt" style="margin-right: 6px;"></i> Observaciones
                </h4>
                <div style="background: #f8f9fa; padding: 12px; border-radius: 4px; font-size: 13px; min-height: 40px; white-space: pre-wrap;" id="d_observaciones">—</div>

                <!-- Info adicional (fechas de autorización/pago si existen) -->
                <div id="d_info_extra" style="display: none; margin-top: 20px;">
                    <h4 style="color: var(--color-primary); margin: 15px 0 10px; font-size: 14px; border-bottom: 1px solid #dee2e6; padding-bottom: 5px;">
                        <i class="fas fa-info-circle" style="margin-right: 6px;"></i> Información Adicional
                    </h4>
                    <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 12px;">
                        <div id="wrap_fecha_autorizacion" style="display: none;">
                            <div style="font-size: 11px; color: #6c757d;">Fecha de Autorización</div>
                            <div style="font-size: 14px;" id="d_fecha_autorizacion">—</div>
                        </div>
                        <div id="wrap_fecha_pago" style="display: none;">
                            <div style="font-size: 11px; color: #6c757d;">Fecha de Pago</div>
                            <div style="font-size: 14px;" id="d_fecha_pago">—</div>
                        </div>
                    </div>
                </div>
            </div>

            <div id="detalleError" style="display: none; text-align: center; padding: 30px;">
                <i class="fas fa-exclamation-triangle" style="font-size: 40px; color: #dc3545;"></i>
                <p style="margin-top: 10px; color: #dc3545;">No se pudo cargar el detalle.</p>
            </div>

            <!-- Footer del modal -->
            <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px; border-top: 1px solid #dee2e6; padding-top: 15px;">
                <button type="button" onclick="cerrarModalDetalle()" style="padding: 8px 20px; border: 1px solid #ced4da; border-radius: 4px; background: white; cursor: pointer;">
                    Cerrar
                </button>
                <button type="button" id="btnPDFDesdeDetalle" style="padding: 8px 20px; border: none; border-radius: 4px; background: #dc3545; color: white; cursor: pointer;">
                    <i class="fas fa-file-pdf" style="margin-right: 5px;"></i> Descargar PDF
                </button>
            </div>
        </div>
    </div>
</div>

<!-- MODAL PARA NUEVO/EDITAR FINIQUITO/LIQUIDACIÓN -->
<div id="modalFiniquito" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.5); z-index: 100000; align-items: center; justify-content: center;">
    <div style="background-color: white; border-radius: 8px; width: 95%; max-width: 900px; max-height: 90vh; overflow-y: auto; position: relative; animation: slideIn 0.3s ease;">
        <div style="background: var(--color-primary); padding: 15px 20px; border-radius: 8px 8px 0 0; display: flex; justify-content: space-between; align-items: center;">
            <h3 style="color: white; margin: 0; font-size: 18px;" id="modalTitulo">Nuevo Finiquito / Liquidación</h3>
            <button onclick="cerrarModalFiniquito()" style="background: none; border: none; color: white; font-size: 20px; cursor: pointer;">✕</button>
        </div>

        <form id="formFiniquito" onsubmit="return false;">
            <div style="padding: 20px;">
                <input type="hidden" id="finiquito_id" name="id">

                <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 15px;">
                    <div>
                        <label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 5px;">Tipo *</label>
                        <select id="tipo" name="tipo" required style="width: 100%; padding: 8px; border: 1px solid #ced4da; border-radius: 4px;" onchange="cambiarTipo()">
                            <option value="finiquito">Finiquito</option>
                            <option value="liquidacion">Liquidación</option>
                        </select>
                    </div>

                    <div>
                        <label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 5px;">Estatus</label>
                        <select id="estatus" name="estatus" style="width: 100%; padding: 8px; border: 1px solid #ced4da; border-radius: 4px;">
                            <option value="Pendiente">Pendiente</option>
                            <option value="Autorizado">Autorizado</option>
                            <option value="Pagado">Pagado</option>
                            <option value="Cancelado">Cancelado</option>
                        </select>
                    </div>

                    <div style="grid-column: span 2;">
                        <label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 5px;">Empleado *</label>
                        <select id="plantilla_id" name="plantilla_id" required style="width: 100%; padding: 8px; border: 1px solid #ced4da; border-radius: 4px;" onchange="cargarDatosEmpleado()">
                            <option value="">Seleccionar empleado</option>
                            @foreach($empleados as $empleado)
                            <option value="{{ $empleado->plantilla_id }}"
                                    data-fecha-ingreso="{{ $empleado->fecha_ingreso ? $empleado->fecha_ingreso->format('Y-m-d') : '' }}"
                                    data-sueldo-diario="{{ $empleado->sueldo_diario ?? 0 }}"
                                    data-rfc="{{ $empleado->rfc ?? '' }}">
                                {{ $empleado->nombre_completo }} - {{ $empleado->puesto_nombre ?? 'Sin puesto' }}
                            </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 5px;">Fecha de Baja *</label>
                        <input type="date" id="fecha_baja" name="fecha_baja" required style="width: 100%; padding: 8px; border: 1px solid #ced4da; border-radius: 4px;" onchange="calcularAntiguedad()">
                    </div>

                    <div>
                        <label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 5px;">Fecha de Ingreso</label>
                        <input type="date" id="fecha_ingreso" name="fecha_ingreso" readonly style="width: 100%; padding: 8px; border: 1px solid #ced4da; border-radius: 4px; background-color: #e9ecef;">
                    </div>

                    <div>
                        <label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 5px;">Salario Diario *</label>
                        <input type="number" id="salario_diario" name="salario_diario" step="0.01" required style="width: 100%; padding: 8px; border: 1px solid #ced4da; border-radius: 4px;" placeholder="250.00" onchange="calcularTotal()">
                    </div>

                    <div>
                        <label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 5px;">Salario Integrado *</label>
                        <input type="number" id="salario_integrado" name="salario_integrado" step="0.01" required
                               style="width: 100%; padding: 8px; border: 1px solid #ced4da; border-radius: 4px;"
                               placeholder="275.00" onchange="calcularTotal()">
                        <small style="color: #6c757d; font-size: 11px;">Se calcula automáticamente (Sueldo Diario × 1.0452), pero puedes editarlo.</small>
                    </div>
                </div>

                <h4 style="color: var(--color-primary); margin: 20px 0 15px; font-size: 15px; border-bottom: 1px solid #dee2e6; padding-bottom: 5px;">Conceptos a Liquidar</h4>

                <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 15px;">
                    <div>
                        <label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 5px;">Días de Vacaciones</label>
                        <input type="number" id="dias_vacaciones" name="dias_vacaciones" style="width: 100%; padding: 8px; border: 1px solid #ced4da; border-radius: 4px;" placeholder="12" onchange="calcularTotal()">
                    </div>

                    <div>
                        <label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 5px;">Prima Vacacional ($)</label>
                        <input type="number" id="prima_vacacional" name="prima_vacacional" step="0.01" style="width: 100%; padding: 8px; border: 1px solid #ced4da; border-radius: 4px;" placeholder="0.00" onchange="calcularTotal()">
                    </div>

                    <div>
                        <label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 5px;">Aguinaldo ($)</label>
                        <input type="number" id="aguinaldo" name="aguinaldo" step="0.01" style="width: 100%; padding: 8px; border: 1px solid #ced4da; border-radius: 4px;" placeholder="0.00" onchange="calcularTotal()">
                    </div>

                    <div>
                        <label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 5px;">Indemnización ($)</label>
                        <input type="number" id="indemnizacion" name="indemnizacion" step="0.01" style="width: 100%; padding: 8px; border: 1px solid #ced4da; border-radius: 4px;" placeholder="0.00" onchange="calcularTotal()">
                    </div>

                    <div>
                        <label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 5px;">Motivo de Baja</label>
                        <input type="text" id="motivo_baja" name="motivo_baja" style="width: 100%; padding: 8px; border: 1px solid #ced4da; border-radius: 4px;" placeholder="Ej: Renuncia voluntaria">
                    </div>
                </div>

                <div style="background-color: #f8f9fa; padding: 15px; border-radius: 4px; margin-top: 20px;">
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <span style="font-size: 16px; font-weight: bold;">TOTAL ESTIMADO:</span>
                        <span style="font-size: 24px; font-weight: bold; color: var(--color-primary);" id="totalEstimado">$0.00</span>
                    </div>
                </div>

                <div style="margin-top: 20px;">
                    <label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 5px;">Observaciones</label>
                    <textarea id="observaciones" name="observaciones" rows="3" style="width: 100%; padding: 8px; border: 1px solid #ced4da; border-radius: 4px;" placeholder="Observaciones..."></textarea>
                </div>

                <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px;">
                    <button type="button" onclick="cerrarModalFiniquito()" style="padding: 8px 20px; border: 1px solid #ced4da; border-radius: 4px; background: white; cursor: pointer;">Cancelar</button>
                    <button type="submit" onclick="guardarFiniquito()" style="padding: 8px 20px; border: none; border-radius: 4px; background: var(--color-primary); color: white; cursor: pointer;">Guardar</button>
                </div>
            </div>
        </form>
    </div>
</div>

<style>
    :root { --color-primary: #083CAE; }
    .badge-finiquito { background-color: #6f42c1; color: white; padding: 4px 8px; border-radius: 3px; font-size: 11px; display: inline-block; min-width: 70px; text-align: center; }
    .badge-liquidacion { background-color: #fd7e14; color: white; padding: 4px 8px; border-radius: 3px; font-size: 11px; display: inline-block; min-width: 70px; text-align: center; }
    .badge-pendiente { background-color: #ffc107; color: #212529; padding: 4px 8px; border-radius: 3px; font-size: 11px; display: inline-block; min-width: 80px; text-align: center; }
    .badge-autorizado { background-color: #28a745; color: white; padding: 4px 8px; border-radius: 3px; font-size: 11px; display: inline-block; min-width: 80px; text-align: center; }
    .badge-pagado { background-color: #17a2b8; color: white; padding: 4px 8px; border-radius: 3px; font-size: 11px; display: inline-block; min-width: 80px; text-align: center; }
    .badge-cancelado { background-color: #dc3545; color: white; padding: 4px 8px; border-radius: 3px; font-size: 11px; display: inline-block; min-width: 80px; text-align: center; }
    .table-container { border: 1px solid #dee2e6; border-radius: 4px; overflow-x: auto; background-color: white; width: 100%; }
    .table { width: 100%; border-collapse: collapse; font-size: 12px; min-width: 1400px; }
    .table th { background-color: var(--color-primary) !important; color: white; padding: 12px 8px; border: 1px solid #dee2e6; }
    .table td { padding: 10px 8px; border: 1px solid #dee2e6; }
    tbody tr:nth-child(even) { background-color: #f8f9fa; }
    tbody tr:hover { background-color: #e8f0fe; }
    .table th:last-child, .table td:last-child { position: sticky !important; right: 0 !important; z-index: 35 !important; box-shadow: -2px 0 5px rgba(0,0,0,0.1) !important; }
    .table td:last-child i { margin: 0 5px; cursor: pointer; transition: transform 0.2s; }
    .table td:last-child i:hover { transform: scale(1.2); }
    #modalFiniquito, #modalDetalle { display: none; align-items: center; justify-content: center; }
    @keyframes slideIn { from { opacity: 0; transform: translateY(-50px); } to { opacity: 1; transform: translateY(0); } }
    @media (max-width: 768px) { .hide-mobile { display: none !important; } .table-container { max-height: 500px; } }

    /* ====== ZONA DE AGRUPACIÓN / DRAG & DROP ====== */
    #grupoAgrupacion {
        min-height: 36px;
        padding: 4px 8px;
        border: 2px dashed transparent;
        border-radius: 4px;
        transition: all 0.2s;
        flex: 1;
    }
    #grupoAgrupacion.drag-over {
        border-color: var(--color-primary);
        background-color: rgba(8, 60, 174, 0.08);
    }
    .table th[draggable="true"] {
        cursor: grab;
        user-select: none;
    }
    .table th[draggable="true"]:active {
        cursor: grabbing;
    }
    .columna-agrupada {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        background: var(--color-primary);
        color: white;
        padding: 3px 10px;
        border-radius: 12px;
        font-size: 11px;
        font-weight: 500;
    }
    .columna-agrupada .remover {
        cursor: pointer;
        font-weight: bold;
        margin-left: 2px;
        font-size: 13px;
        line-height: 1;
    }
    .columna-agrupada .remover:hover {
        color: #ffc107;
    }
    tr.fila-grupo td {
        position: sticky;
        left: 0;
    }
    tr.fila-grupo:hover {
        background-color: #e8f0fe !important;
    }
</style>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

<script>
const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';
let columnasAgrupadas = [];
let columnaArrastrada = null;

const COLUMNAS_TABLA = [
    { field: 'folio', caption: 'Folio' },
    { field: 'empleado', caption: 'Empleado' },
    { field: 'tipo', caption: 'Tipo' },
    { field: 'fecha_baja', caption: 'Fecha Baja' },
    { field: 'dias_vacaciones', caption: 'Días Vac.' },
    { field: 'prima_vacacional', caption: 'Prima Vac.' },
    { field: 'aguinaldo', caption: 'Aguinaldo' },
    { field: 'indemnizacion', caption: 'Indemnización' },
    { field: 'total', caption: 'Total' },
    { field: 'estatus', caption: 'Estatus' }
];

function cambiarTipo() {
    console.log('Tipo seleccionado:', document.getElementById('tipo').value);
}

// ====== UTILIDADES DE FORMATO ======
function fmtMoney(v) {
    const n = parseFloat(v) || 0;
    return '$' + n.toLocaleString('es-MX', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}
function fmtDate(v) {
    if (!v) return '—';
    const d = String(v).split('T')[0];
    const parts = d.split('-');
    return parts.length === 3 ? `${parts[2]}/${parts[1]}/${parts[0]}` : d;
}

// ====== CARGA DE DATOS DEL EMPLEADO ======
function cargarDatosEmpleado() {
    const select = document.getElementById('plantilla_id');
    const selectedOption = select.options[select.selectedIndex];

    if (selectedOption && selectedOption.value) {
        const fechaIngreso = selectedOption.getAttribute('data-fecha-ingreso');
        const sueldoDiario = parseFloat(selectedOption.getAttribute('data-sueldo-diario')) || 0;

        document.getElementById('fecha_ingreso').value =
            (fechaIngreso && fechaIngreso !== '') ? fechaIngreso : '';

        if (sueldoDiario > 0) {
            document.getElementById('salario_diario').value = sueldoDiario.toFixed(2);
            recalcularSalarioIntegrado();
        } else {
            document.getElementById('salario_diario').value = '';
            document.getElementById('salario_integrado').value = '';
        }

        calcularAntiguedad();
        calcularTotal();
    }
}

function recalcularSalarioIntegrado() {
    const salarioDiario = parseFloat(document.getElementById('salario_diario').value) || 0;
    if (salarioDiario > 0) {
        document.getElementById('salario_integrado').value = (salarioDiario * 1.0452).toFixed(2);
    }
}

function calcularAntiguedad() {
    const fechaIngreso = document.getElementById('fecha_ingreso').value;
    const fechaBaja = document.getElementById('fecha_baja').value;

    if (fechaIngreso && fechaBaja) {
        const ingreso = new Date(fechaIngreso);
        const baja = new Date(fechaBaja);

        if (ingreso <= baja) {
            const diffTime = Math.abs(baja - ingreso);
            const diffDays = diffTime / (1000 * 60 * 60 * 24);
            const diffYears = diffDays / 365.25;
            const years = Math.floor(diffYears);

            let diasVacaciones = 6;
            if (years >= 1) diasVacaciones = 8;
            if (years >= 2) diasVacaciones = 10;
            if (years >= 3) diasVacaciones = 12;
            if (years >= 4) diasVacaciones = 14;
            if (years >= 5) diasVacaciones = 16;

            document.getElementById('dias_vacaciones').value = diasVacaciones;

            const salarioDiario = parseFloat(document.getElementById('salario_diario').value) || 0;
            const primaVacacional = (salarioDiario * diasVacaciones) * 0.25;
            document.getElementById('prima_vacacional').value = primaVacacional.toFixed(2);
        }
    }
}

function calcularTotal() {
    const salarioDiario = parseFloat(document.getElementById('salario_diario').value) || 0;
    const diasVacaciones = parseFloat(document.getElementById('dias_vacaciones').value) || 0;
    const primaVacacional = parseFloat(document.getElementById('prima_vacacional').value) || 0;
    const aguinaldo = parseFloat(document.getElementById('aguinaldo').value) || 0;
    const indemnizacion = parseFloat(document.getElementById('indemnizacion').value) || 0;

    const total = (salarioDiario * diasVacaciones) + primaVacacional + aguinaldo + indemnizacion;
    document.getElementById('totalEstimado').textContent = fmtMoney(total);
    return total;
}

function abrirModalFiniquito(id = null) {
    const modal = document.getElementById('modalFiniquito');
    const titulo = document.getElementById('modalTitulo');

    if (id) {
        titulo.textContent = 'Editar Finiquito / Liquidación';
        cargarFiniquito(id);
    } else {
        titulo.textContent = 'Nuevo Finiquito / Liquidación';
        document.getElementById('formFiniquito').reset();
        document.getElementById('finiquito_id').value = '';
        document.getElementById('fecha_baja').value = new Date().toISOString().split('T')[0];
        calcularTotal();
    }

    modal.style.display = 'flex';
    document.body.style.overflow = 'hidden';
}

function cerrarModalFiniquito() {
    document.getElementById('modalFiniquito').style.display = 'none';
    document.body.style.overflow = 'auto';
}

async function guardarFiniquito() {
    const id = document.getElementById('finiquito_id').value;
    const url = id ? `/rh/finiquito/${id}` : '/rh/finiquito';
    const method = id ? 'PUT' : 'POST';

    const salarioDiario = parseFloat(document.getElementById('salario_diario').value) || 0;
    let salarioIntegrado = parseFloat(document.getElementById('salario_integrado').value);

    if (isNaN(salarioIntegrado) || salarioIntegrado <= 0) {
        if (salarioDiario > 0) {
            salarioIntegrado = +(salarioDiario * 1.0452).toFixed(2);
            document.getElementById('salario_integrado').value = salarioIntegrado;
        } else {
            alert('Debes capturar el salario diario para poder calcular el salario integrado.');
            document.getElementById('salario_diario').focus();
            return;
        }
    }

    const total = calcularTotal();

    const formData = {
        plantilla_id: document.getElementById('plantilla_id').value,
        tipo: document.getElementById('tipo').value,
        fecha_baja: document.getElementById('fecha_baja').value,
        fecha_ingreso: document.getElementById('fecha_ingreso').value,
        salario_diario: salarioDiario,
        salario_integrado: salarioIntegrado,
        dias_vacaciones: document.getElementById('dias_vacaciones').value,
        prima_vacacional: document.getElementById('prima_vacacional').value,
        aguinaldo: document.getElementById('aguinaldo').value,
        indemnizacion: document.getElementById('indemnizacion').value,
        total: total,
        estatus: document.getElementById('estatus').value,
        observaciones: document.getElementById('observaciones').value,
        motivo_baja: document.getElementById('motivo_baja').value
    };

    if (!formData.plantilla_id) { alert('Por favor seleccione un empleado'); return; }
    if (!formData.fecha_baja) { alert('Por favor seleccione la fecha de baja'); return; }
    if (!formData.salario_diario || formData.salario_diario <= 0) {
        alert('Por favor capture el salario diario del empleado.');
        document.getElementById('salario_diario').focus();
        return;
    }

    try {
        const response = await fetch(url, {
            method: method,
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json'
            },
            body: JSON.stringify(formData)
        });

        const data = await response.json();

        if (data.success) {
            alert(data.message);
            cerrarModalFiniquito();
            location.reload();
        } else {
            if (data.errors) {
                alert('Errores de validación:\n' + Object.values(data.errors).flat().join('\n'));
            } else {
                alert('Error: ' + data.message);
            }
        }
    } catch (error) {
        console.error('Error:', error);
        alert('Error al guardar el registro');
    }
}

async function cargarFiniquito(id) {
    try {
        const response = await fetch(`/rh/finiquito/${id}`);
        const finiquito = await response.json();

        document.getElementById('finiquito_id').value = finiquito.id;
        document.getElementById('plantilla_id').value = finiquito.plantilla_id;
        document.getElementById('tipo').value = finiquito.tipo;
        document.getElementById('fecha_baja').value = finiquito.fecha_baja.split('T')[0];
        document.getElementById('fecha_ingreso').value = finiquito.fecha_ingreso ? finiquito.fecha_ingreso.split('T')[0] : '';
        document.getElementById('salario_diario').value = finiquito.salario_diario;

        const integrado = parseFloat(finiquito.salario_integrado);
        document.getElementById('salario_integrado').value =
            (!isNaN(integrado) && integrado > 0)
                ? integrado.toFixed(2)
                : (parseFloat(finiquito.salario_diario) * 1.0452).toFixed(2);

        document.getElementById('dias_vacaciones').value = finiquito.dias_vacaciones;
        document.getElementById('prima_vacacional').value = finiquito.prima_vacacional;
        document.getElementById('aguinaldo').value = finiquito.aguinaldo;
        document.getElementById('indemnizacion').value = finiquito.indemnizacion;
        document.getElementById('estatus').value = finiquito.estatus;
        document.getElementById('observaciones').value = finiquito.observaciones || '';
        document.getElementById('motivo_baja').value = finiquito.motivo_baja || '';

        calcularTotal();
    } catch (error) {
        console.error('Error:', error);
        alert('Error al cargar los datos');
    }
}

// ====== AUTORIZAR / PAGAR / ELIMINAR ======
async function autorizarFiniquito(id) {
    if (!confirm('¿Autorizar este finiquito/liquidación?')) return;
    try {
        const response = await fetch(`/rh/finiquito/${id}/autorizar`, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json', 'Content-Type': 'application/json' }
        });
        const data = await response.json();
        if (data.success) { alert(data.message); location.reload(); }
        else { alert('Error: ' + data.message); }
    } catch (error) { console.error(error); alert('Error al autorizar'); }
}

function registrarPago(id) {
    const fechaPago = prompt('Ingrese la fecha de pago (YYYY-MM-DD):', new Date().toISOString().split('T')[0]);
    if (fechaPago) confirmarPago(id, fechaPago);
}

async function confirmarPago(id, fechaPago) {
    try {
        const response = await fetch(`/rh/finiquito/${id}/pago`, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json', 'Content-Type': 'application/json' },
            body: JSON.stringify({ fecha_pago: fechaPago })
        });
        const data = await response.json();
        if (data.success) { alert(data.message); location.reload(); }
        else { alert('Error: ' + data.message); }
    } catch (error) { console.error(error); alert('Error al registrar pago'); }
}

function editarFiniquito(id) { abrirModalFiniquito(id); }

async function eliminarFiniquito(id) {
    if (!confirm('¿Está seguro de eliminar este finiquito/liquidación?')) return;
    try {
        const response = await fetch(`/rh/finiquito/${id}`, {
            method: 'DELETE',
            headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' }
        });
        const data = await response.json();
        if (data.success) { alert(data.message); location.reload(); }
        else { alert('Error: ' + data.message); }
    } catch (error) { console.error(error); alert('Error al eliminar'); }
}

// ====== VER DETALLE (MODAL) ======
let detalleIdActual = null;

async function verDetalle(id) {
    detalleIdActual = id;

    const modal = document.getElementById('modalDetalle');
    const loading = document.getElementById('detalleLoading');
    const dataEl = document.getElementById('detalleData');
    const errEl = document.getElementById('detalleError');

    loading.style.display = 'block';
    dataEl.style.display = 'none';
    errEl.style.display = 'none';

    modal.style.display = 'flex';
    document.body.style.overflow = 'hidden';

    try {
        const response = await fetch(`/rh/finiquito/${id}`, {
            headers: { 'Accept': 'application/json' }
        });

        if (!response.ok) throw new Error(`HTTP ${response.status}`);

        const finiquito = await response.json();
        pintarDetalle(finiquito);

        loading.style.display = 'none';
        dataEl.style.display = 'block';
    } catch (error) {
        console.error('Error cargando detalle:', error);
        loading.style.display = 'none';
        errEl.style.display = 'block';
    }
}

function pintarDetalle(f) {
    document.getElementById('d_folio').textContent = f.folio || '—';

    const estatus = f.estatus || 'Pendiente';
    const badge = {
        'Pendiente': 'badge-pendiente',
        'Autorizado': 'badge-autorizado',
        'Pagado': 'badge-pagado',
        'Cancelado': 'badge-cancelado'
    }[estatus] || 'badge-pendiente';
    document.getElementById('d_estatus').innerHTML = `<span class="${badge}">${estatus}</span>`;

    document.getElementById('d_empleado').textContent = f.nombre_empleado || f.empleado?.nombre_completo || '—';
    document.getElementById('d_rfc').textContent = f.rfc || f.empleado?.rfc || '—';
    document.getElementById('d_tipo').textContent = f.tipo === 'liquidacion' ? 'Liquidación' : 'Finiquito';
    document.getElementById('d_antiguedad').textContent = f.antiguedad || '—';
    document.getElementById('d_fecha_ingreso').textContent = fmtDate(f.fecha_ingreso);
    document.getElementById('d_fecha_baja').textContent = fmtDate(f.fecha_baja);
    document.getElementById('d_salario_diario').textContent = fmtMoney(f.salario_diario);
    document.getElementById('d_salario_integrado').textContent = fmtMoney(f.salario_integrado);
    document.getElementById('d_motivo_baja').textContent = f.motivo_baja || 'No especificado';

    document.getElementById('d_dias_vacaciones').textContent = f.dias_vacaciones ?? '—';
    document.getElementById('d_prima_vacacional').textContent = fmtMoney(f.prima_vacacional);
    document.getElementById('d_aguinaldo').textContent = fmtMoney(f.aguinaldo);
    document.getElementById('d_indemnizacion').textContent = fmtMoney(f.indemnizacion);
    document.getElementById('d_total').textContent = fmtMoney(f.total);

    document.getElementById('d_observaciones').textContent = f.observaciones || 'Sin observaciones';

    const wrapAut = document.getElementById('wrap_fecha_autorizacion');
    const wrapPago = document.getElementById('wrap_fecha_pago');
    const infoExtra = document.getElementById('d_info_extra');
    let mostrarExtra = false;

    if (f.fecha_autorizacion) {
        document.getElementById('d_fecha_autorizacion').textContent = fmtDate(f.fecha_autorizacion);
        wrapAut.style.display = 'block';
        mostrarExtra = true;
    } else {
        wrapAut.style.display = 'none';
    }

    if (f.fecha_pago) {
        document.getElementById('d_fecha_pago').textContent = fmtDate(f.fecha_pago);
        wrapPago.style.display = 'block';
        mostrarExtra = true;
    } else {
        wrapPago.style.display = 'none';
    }

    infoExtra.style.display = mostrarExtra ? 'block' : 'none';

    document.getElementById('btnPDFDesdeDetalle').onclick = () => generarPDF(detalleIdActual);
}

function cerrarModalDetalle() {
    document.getElementById('modalDetalle').style.display = 'none';
    document.body.style.overflow = 'auto';
    detalleIdActual = null;
}

document.getElementById('modalDetalle')?.addEventListener('click', function(e) {
    if (e.target === this) cerrarModalDetalle();
});

// ====== GENERAR PDF ======
async function generarPDF(id) {
    const url = `/rh/finiquito/${id}/pdf`;

    try {
        const response = await fetch(url, {
            method: 'GET',
            headers: { 'Accept': 'application/pdf' }
        });

        if (!response.ok) {
            let msg = `No se pudo generar el PDF (HTTP ${response.status}).`;
            if (response.status === 404) {
                msg = 'La ruta del PDF no existe en el backend. Verifica routes/web.php.';
            } else if (response.status === 500) {
                msg = 'Error interno al generar el PDF. Revisa storage/logs/laravel.log.';
            }
            alert(msg);
            return;
        }

        const contentType = response.headers.get('Content-Type') || '';
        if (!contentType.includes('application/pdf')) {
            alert('La respuesta del servidor no es un PDF.');
            return;
        }

        const blob = await response.blob();
        const objectUrl = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = objectUrl;
        a.download = `finiquito_${id}.pdf`;
        document.body.appendChild(a);
        a.click();
        a.remove();
        URL.revokeObjectURL(objectUrl);
    } catch (error) {
        console.error('Error generando PDF:', error);
        alert('Error de red al generar el PDF.');
    }
}

// ====== BÚSQUEDA ======
document.getElementById('buscador')?.addEventListener('input', function(e) {
    const termino = e.target.value.toLowerCase();
    document.querySelectorAll('#tablaFiniquitosBody tr').forEach(fila => {
        if (fila.classList.contains('fila-grupo')) return;
        if (fila.querySelector('td')) {
            const texto = fila.innerText.toLowerCase();
            fila.style.display = texto.includes(termino) ? '' : 'none';
        }
    });
});

// ====== EXCEL ======
document.getElementById('btnExcel')?.addEventListener('click', async () => {
    try {
        const response = await fetch('/rh/finiquito/export/excel');
        if (response.ok) {
            const blob = await response.blob();
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = `finiquitos_${new Date().toISOString().slice(0,10)}.csv`;
            document.body.appendChild(a);
            a.click();
            window.URL.revokeObjectURL(url);
        }
    } catch (error) {
        console.error('Error:', error);
        alert('Error al exportar');
    }
});

// ====== TECLADO ======
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        cerrarModalFiniquito();
        cerrarModalDetalle();
        cerrarColumnSelector();
    }
});

document.getElementById('modalFiniquito')?.addEventListener('click', function(e) {
    if (e.target === this) cerrarModalFiniquito();
});

// ====== DRAG & DROP PARA AGRUPAR (CORREGIDO) ======
document.addEventListener('dragstart', (e) => {
    const th = e.target.closest('th[draggable="true"]');
    if (!th) return;
    columnaArrastrada = th.dataset.columna;
    e.dataTransfer.setData('text/plain', columnaArrastrada);
    e.dataTransfer.effectAllowed = 'move';
    th.style.opacity = '0.4';
});

document.addEventListener('dragend', (e) => {
    const th = e.target.closest('th[draggable="true"]');
    if (th) th.style.opacity = '';
    columnaArrastrada = null;
    const zona = document.getElementById('grupoAgrupacion');
    if (zona) zona.classList.remove('drag-over');
});

const zonaAgrupacion = document.getElementById('grupoAgrupacion');

if (zonaAgrupacion) {
    zonaAgrupacion.addEventListener('dragover', (e) => {
        e.preventDefault();
        e.stopPropagation();
        e.dataTransfer.dropEffect = 'move';
        zonaAgrupacion.classList.add('drag-over');
    });

    zonaAgrupacion.addEventListener('dragleave', (e) => {
        if (!zonaAgrupacion.contains(e.relatedTarget)) {
            zonaAgrupacion.classList.remove('drag-over');
        }
    });

    zonaAgrupacion.addEventListener('drop', (e) => {
        e.preventDefault();
        e.stopPropagation();
        zonaAgrupacion.classList.remove('drag-over');

        const columna = e.dataTransfer.getData('text/plain') || columnaArrastrada;
        if (!columna) return;

        if (!columnasAgrupadas.includes(columna)) {
            columnasAgrupadas.push(columna);
            actualizarGrupoColumnas();
            aplicarAgrupacion();
        }
        columnaArrastrada = null;
    });
}

function actualizarGrupoColumnas() {
    const container = document.getElementById('grupoColumnas');
    const texto = document.getElementById('textoAgrupar');
    container.innerHTML = '';
    if (columnasAgrupadas.length === 0) {
        texto.style.display = 'inline';
    } else {
        texto.style.display = 'none';
        columnasAgrupadas.forEach(col => {
            const colInfo = COLUMNAS_TABLA.find(c => c.field === col);
            const caption = colInfo ? colInfo.caption : col;
            const chip = document.createElement('span');
            chip.className = 'columna-agrupada';
            chip.innerHTML = `${caption} <span class="remover" onclick="removerColumna('${col}')" title="Quitar">&times;</span>`;
            container.appendChild(chip);
        });
    }
}

window.removerColumna = function(columna) {
    columnasAgrupadas = columnasAgrupadas.filter(c => c !== columna);
    actualizarGrupoColumnas();
    aplicarAgrupacion();
};

// ====== AGRUPACIÓN REAL DE FILAS ======
function aplicarAgrupacion() {
    const tbody = document.getElementById('tablaFiniquitosBody');
    if (!tbody) return;

    // Quitar encabezados de grupo previos
    tbody.querySelectorAll('tr.fila-grupo').forEach(tr => tr.remove());

    // Restaurar visibilidad de todas las filas
    tbody.querySelectorAll('tr[data-id]').forEach(tr => tr.style.display = '');

    if (columnasAgrupadas.length === 0) return;

    const filas = Array.from(tbody.querySelectorAll('tr[data-id]'));
    const grupos = new Map();

    filas.forEach(fila => {
        const clave = columnasAgrupadas.map(col => {
            const td = fila.querySelector(`td[data-columna="${col}"]`);
            return td ? td.innerText.trim() : '';
        }).join(' | ');

        if (!grupos.has(clave)) grupos.set(clave, []);
        grupos.get(clave).push(fila);
    });

    const fragment = document.createDocumentFragment();

    grupos.forEach((filasGrupo, clave) => {
        const header = document.createElement('tr');
        header.className = 'fila-grupo';
        header.innerHTML = `
            <td colspan="11" style="background:#e8f0fe; font-weight:bold; color:var(--color-primary); padding:8px 10px; border:1px solid #dee2e6; text-align:left;">
                <i class="fas fa-layer-group" style="margin-right:6px;"></i>
                ${clave || '(vacío)'} <span style="color:#6c757d; font-weight:normal; margin-left:6px;">(${filasGrupo.length})</span>
            </td>`;
        fragment.appendChild(header);
        filasGrupo.forEach(f => fragment.appendChild(f));
    });

    tbody.appendChild(fragment);
}

// ====== SELECTOR DE COLUMNAS ======
function abrirColumnSelector() {
    document.getElementById('columnSelector').style.display = 'block';
    renderizarListaColumnas();
}
function cerrarColumnSelector() {
    document.getElementById('columnSelector').style.display = 'none';
}
window.toggleColumnSelector = function(event) {
    if (event) event.stopPropagation();
    const selector = document.getElementById('columnSelector');
    selector.style.display === 'block' ? cerrarColumnSelector() : abrirColumnSelector();
};
function renderizarListaColumnas() {
    const lista = document.getElementById('columnasLista');
    lista.innerHTML = COLUMNAS_TABLA.map(col => {
        const th = document.querySelector(`#tablaFiniquitos th[data-columna="${col.field}"]`);
        const visible = th ? th.style.display !== 'none' : true;
        return `
            <div style="padding: 6px 0; display: flex; align-items: center;">
                <input type="checkbox" id="chk_${col.field}" data-columna="${col.field}" ${visible ? 'checked' : ''}
                       style="margin-right: 8px; cursor: pointer;"
                       onchange="toggleColumnaTabla('${col.field}', this.checked)">
                <label for="chk_${col.field}" style="font-size: 12px; cursor: pointer;">${col.caption}</label>
            </div>
        `;
    }).join('');
}
window.toggleColumnaTabla = function(field, mostrar) {
    document.querySelectorAll(`#tablaFiniquitos [data-columna="${field}"]`).forEach(el => {
        el.style.display = mostrar ? '' : 'none';
    });
};
window.mostrarTodasColumnas = function() {
    COLUMNAS_TABLA.forEach(col => {
        document.querySelectorAll(`#tablaFiniquitos [data-columna="${col.field}"]`).forEach(el => el.style.display = '');
        const chk = document.getElementById(`chk_${col.field}`);
        if (chk) chk.checked = true;
    });
};
document.addEventListener('click', function(e) {
    const selector = document.getElementById('columnSelector');
    const btn = document.getElementById('btnColumnas');
    if (selector && selector.style.display === 'block' && !selector.contains(e.target) && !btn.contains(e.target)) {
        cerrarColumnSelector();
    }
});

// ====== RECALCULO / INIT ======
document.getElementById('salario_diario')?.addEventListener('input', recalcularSalarioIntegrado);

document.addEventListener('DOMContentLoaded', function() {
    actualizarGrupoColumnas();
    const fechaBajaInput = document.getElementById('fecha_baja');
    if (fechaBajaInput) fechaBajaInput.value = new Date().toISOString().split('T')[0];
});
</script>
@endsection