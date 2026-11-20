@extends('layouts.navigation')

@section('content')
<div class="min-h-screen bg-gray-50 text-gray-800">
    <section class="content container-fluid py-3">
        <div class="semaforo card mt-2">
            <div class="semaforo card-header" style="background-color: #f4f6f9; border-bottom: 2px solid var(--color-primary); padding: 15px 20px;">
                <h2 style="color: var(--color-primary); font-weight: bold; margin: 0; font-size: 24px; text-align: center;">
                    Préstamos y Descuentos
                </h2>
            </div>

            <div class="card-body p-4">
                <!-- Barra de herramientas -->
                <div style="display: flex; justify-content: space-between; align-items: center; gap: 10px; margin-bottom: 15px; flex-wrap: wrap;">
                    <!-- Zona de agrupación (drop zone) -->
                    <div id="grupoAgrupacion"
                         style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap; min-height: 38px; padding: 4px 10px; border: 1px dashed #cbd5e1; border-radius: 4px; transition: all 0.2s; background-color: #fafbfc;">
                        <i class="fas fa-layer-group" style="color: var(--color-primary); font-size: 14px;" title="Arrastra una columna aquí para agrupar"></i>
                        <span style="color: #6c757d; font-size: 12px; font-style: italic;" id="textoAgrupar">arrastra una columna aquí para agrupar</span>
                        <div id="grupoColumnas" style="display: flex; gap: 5px; flex-wrap: wrap;"></div>
                    </div>
                    
                    <!-- Botones -->
                    <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                        <div>
                            <button id="btnAgregar" 
                                    style="background-color: white; border: 1px solid var(--color-primary); border-radius: 4px; width: 36px; height: 36px; display: flex; align-items: center; justify-content: center; cursor: pointer; color: var(--color-primary); font-size: 16px;" 
                                    title="Agregar préstamo"
                                    onclick="abrirModalPrestamo()">
                                <i class="fas fa-plus" style="color: var(--color-primary);"></i>
                            </button>
                        </div>

                        <div>
                            <button id="btnExcel" 
                                    style="background-color: white; border: 1px solid var(--color-primary); border-radius: 4px; padding: 8px 12px; cursor: pointer; font-size: 13px; display: flex; align-items: center; gap: 5px; color: var(--color-primary);">
                                <i class="fas fa-file-excel" style="color: var(--color-primary);"></i>
                            </button>
                        </div>

                        <div style="position: relative;">
                            <button id="btnColumnas" 
                                    style="background-color: white; border: 1px solid var(--color-primary); border-radius: 4px; padding: 8px 12px; cursor: pointer; font-size: 13px; display: flex; align-items: center; gap: 5px; color: var(--color-primary);"
                                    onclick="toggleColumnSelector()">
                                <i class="fas fa-columns" style="color: var(--color-primary);"></i>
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

                <!-- Tabla de Préstamos DINÁMICA -->
                <div class="table-container" style="border: 1px solid #dee2e6; border-radius: 4px; overflow-x: auto; background-color: white; width: 100%;">
                    <table class="table" id="tablaPrestamos" style="width: 100%; border-collapse: collapse; font-size: 12px; min-width: 1400px;">
                        <thead style="background-color: var(--color-primary);">
                            <tr>
                                <th class="th-draggable" style="padding: 12px 8px; border: 1px solid #dee2e6; background-color: var(--color-primary); color: white; text-align: center;" draggable="true" data-columna="estatus" data-caption="Estatus">Estatus</th>
                                <th class="th-draggable" style="padding: 12px 8px; border: 1px solid #dee2e6; background-color: var(--color-primary); color: white; text-align: center;" draggable="true" data-columna="folio" data-caption="Folio">Folio</th>
                                <th class="th-draggable" style="padding: 12px 8px; border: 1px solid #dee2e6; background-color: var(--color-primary); color: white; text-align: center;" draggable="true" data-columna="fecha_inicio" data-caption="Fecha de Inicio">Fecha de Inicio</th>
                                <th class="th-draggable" style="padding: 12px 8px; border: 1px solid #dee2e6; background-color: var(--color-primary); color: white; text-align: center;" draggable="true" data-columna="operador" data-caption="Operador">Operador</th>
                                <th class="th-draggable" style="padding: 12px 8px; border: 1px solid #dee2e6; background-color: var(--color-primary); color: white; text-align: center;" draggable="true" data-columna="motivo" data-caption="Motivo">Motivo</th>
                                <th class="th-draggable" style="padding: 12px 8px; border: 1px solid #dee2e6; background-color: var(--color-primary); color: white; text-align: center;" draggable="true" data-columna="monto" data-caption="Monto">Monto</th>
                                <th class="th-draggable" style="padding: 12px 8px; border: 1px solid #dee2e6; background-color: var(--color-primary); color: white; text-align: center;" draggable="true" data-columna="monto_descuento" data-caption="Monto Descuento">Monto Descuento</th>
                                <th class="th-draggable" style="padding: 12px 8px; border: 1px solid #dee2e6; background-color: var(--color-primary); color: white; text-align: center;" draggable="true" data-columna="frecuencia" data-caption="Frecuencia">Frecuencia</th>
                                <th class="th-draggable" style="padding: 12px 8px; border: 1px solid #dee2e6; background-color: var(--color-primary); color: white; text-align: center;" draggable="true" data-columna="monto_restante" data-caption="Monto Restante">Monto Restante</th>
                                <th class="th-draggable" style="padding: 12px 8px; border: 1px solid #dee2e6; background-color: var(--color-primary); color: white; text-align: center;" draggable="true" data-columna="observaciones" data-caption="Observaciones">Observaciones</th>
                                <th class="th-draggable" style="padding: 12px 8px; border: 1px solid #dee2e6; background-color: var(--color-primary); color: white; text-align: center;" draggable="true" data-columna="gasto" data-caption="Gasto">Gasto</th>
                                <th style="padding: 12px 8px; border: 1px solid #dee2e6; background-color: var(--color-primary); color: white; text-align: center; position: sticky; right: 0; z-index: 35; box-shadow: -2px 0 5px rgba(0,0,0,0.1);">Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="tablaPrestamosBody">
                            @forelse($prestamos as $prestamo)
                            <tr data-id="{{ $prestamo->id }}"
                                data-estatus="{{ $prestamo->estatus }}"
                                data-folio="{{ $prestamo->folio }}"
                                data-fecha_inicio="{{ $prestamo->fecha_inicio->format('d/m/Y') }}"
                                data-operador="{{ $prestamo->nombre_empleado }}"
                                data-motivo="{{ $prestamo->motivo }}"
                                data-monto="{{ $prestamo->monto }}"
                                data-monto_descuento="{{ $prestamo->monto_descuento }}"
                                data-frecuencia="{{ $prestamo->numero_pagos }} pagos"
                                data-monto_restante="{{ $prestamo->monto_restante }}"
                                data-observaciones="{{ $prestamo->observaciones ?? '-' }}"
                                data-gasto="{{ $prestamo->gasto ?? '-' }}">
                                <td style="padding: 10px 8px; border: 1px solid #dee2e6; text-align: center;">
                                    @php
                                        $badgeClass = match($prestamo->estatus) {
                                            'Activo' => 'badge-activo',
                                            'Pendiente' => 'badge-pendiente',
                                            'Finalizado' => 'badge-finalizado',
                                            'Cancelado' => 'badge-cancelado',
                                            default => 'badge-activo'
                                        };
                                    @endphp
                                    <span class="{{ $badgeClass }}">{{ $prestamo->estatus }}</span>
                                </td>
                                <td style="padding: 10px 8px; border: 1px solid #dee2e6; text-align: center;">{{ $prestamo->folio }}</td>
                                <td style="padding: 10px 8px; border: 1px solid #dee2e6; text-align: center;">{{ $prestamo->fecha_inicio->format('d/m/Y') }}</td>
                                <td style="padding: 10px 8px; border: 1px solid #dee2e6; text-align: center;">{{ $prestamo->nombre_empleado }}</td>
                                <td style="padding: 10px 8px; border: 1px solid #dee2e6; text-align: left;">{{ $prestamo->motivo }}</td>
                                <td style="padding: 10px 8px; border: 1px solid #dee2e6; text-align: right;">${{ number_format($prestamo->monto, 2) }}</td>
                                <td style="padding: 10px 8px; border: 1px solid #dee2e6; text-align: right;">${{ number_format($prestamo->monto_descuento, 2) }}</td>
                                <td style="padding: 10px 8px; border: 1px solid #dee2e6; text-align: center;">{{ $prestamo->numero_pagos }} pagos</td>
                                <td style="padding: 10px 8px; border: 1px solid #dee2e6; text-align: right;">${{ number_format($prestamo->monto_restante, 2) }}</td>
                                <td style="padding: 10px 8px; border: 1px solid #dee2e6; text-align: left;">{{ $prestamo->observaciones ?? '-' }}</td>
                                <td style="padding: 10px 8px; border: 1px solid #dee2e6; text-align: center;">{{ $prestamo->gasto ?? '-' }}</td>
                                <td style="padding: 10px 8px; border: 1px solid #dee2e6; position: sticky; right: 0; background-color: white; box-shadow: -2px 0 5px rgba(0,0,0,0.1); text-align: center;">
                                    <i class="fas fa-eye" style="color: var(--color-primary); margin: 0 5px; cursor: pointer;" title="Ver detalle" onclick="verPrestamo({{ $prestamo->id }})"></i>
                                    <i class="fas fa-edit" style="color: var(--color-primary); margin: 0 5px; cursor: pointer;" title="Editar" onclick="editarPrestamo({{ $prestamo->id }})"></i>
                                    <i class="fas fa-trash" style="color: #dc3545; margin: 0 5px; cursor: pointer;" title="Eliminar" onclick="eliminarPrestamo({{ $prestamo->id }})"></i>
                                    <i class="fas fa-file-pdf" style="color: #dc3545; margin: 0 5px; cursor: pointer;" title="Generar PDF" onclick="generarPDF({{ $prestamo->id }})"></i>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="12" style="text-align: center; padding: 40px;">
                                    <i class="fas fa-info-circle" style="font-size: 48px; color: #ccc;"></i>
                                    <p style="margin-top: 10px;">No hay préstamos registrados</p>
                                    <button onclick="abrirModalPrestamo()" style="margin-top: 10px; padding: 8px 20px; background-color: var(--color-primary); color: white; border: none; border-radius: 4px; cursor: pointer;">
                                        Registrar primer préstamo
                                    </button>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                        <tfoot style="background-color: #f8f9fa;">
                            <tr>
                                <td colspan="12" style="padding: 10px; border: 1px solid #dee2e6; text-align: center; font-weight: bold; font-size: 13px;">
                                    Cantidad: {{ $prestamos->count() }}
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                <!-- Botón "Crear filtro" eliminado -->
            </div>
        </div>
    </section>
</div>

<!-- MODAL PARA NUEVO/EDITAR PRÉSTAMO -->
<div id="modalPrestamo" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.5); z-index: 100000; align-items: center; justify-content: center;">
    <div style="background-color: white; border-radius: 8px; width: 95%; max-width: 700px; max-height: 90vh; overflow-y: auto; position: relative; animation: slideIn 0.3s ease;">
        
        <div style="background: var(--color-primary); padding: 15px 20px; border-radius: 8px 8px 0 0; display: flex; justify-content: space-between; align-items: center;">
            <h3 style="color: white; margin: 0; font-size: 18px;" id="modalTitulo">Nuevo Préstamo</h3>
            <button onclick="cerrarModalPrestamo()" style="background: none; border: none; color: white; font-size: 20px; cursor: pointer;">✕</button>
        </div>
        
        <form id="formPrestamo" onsubmit="return false;">
            <div style="padding: 20px;">
                <input type="hidden" id="prestamo_id" name="id">
                
                <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 15px;">
                    <div>
                        <label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 5px;">Estatus *</label>
                        <select id="estatus" name="estatus" required style="width: 100%; padding: 8px; border: 1px solid #ced4da; border-radius: 4px;">
                            <option value="Activo">Activo</option>
                            <option value="Pendiente">Pendiente</option>
                            <option value="Finalizado">Finalizado</option>
                            <option value="Cancelado">Cancelado</option>
                        </select>
                    </div>
                    
                    <div>
                        <label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 5px;">Fecha de Inicio *</label>
                        <input type="date" id="fecha_inicio" name="fecha_inicio" required style="width: 100%; padding: 8px; border: 1px solid #ced4da; border-radius: 4px;">
                    </div>
                    
                    <div style="grid-column: span 2;">
                        <label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 5px;">Empleado*</label>
                        <select id="plantilla_id" name="plantilla_id" required style="width: 100%; padding: 8px; border: 1px solid #ced4da; border-radius: 4px;">
                            <option value="">Seleccionar Empleado</option>
                            @foreach($empleados as $empleado)
                            <option value="{{ $empleado->plantilla_id }}">
                                {{ $empleado->nombre_completo }} - {{ $empleado->puesto_nombre ?? 'Sin puesto' }}
                            </option>
                            @endforeach
                        </select>
                    </div>
                    
                    <div style="grid-column: span 2;">
                        <label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 5px;">Motivo *</label>
                        <input type="text" id="motivo" name="motivo" required style="width: 100%; padding: 8px; border: 1px solid #ced4da; border-radius: 4px;" placeholder="Motivo del préstamo">
                    </div>
                    
                    <div>
                        <label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 5px;">Monto *</label>
                        <input type="number" id="monto" name="monto" step="0.01" required style="width: 100%; padding: 8px; border: 1px solid #ced4da; border-radius: 4px;" placeholder="0.00" onchange="calcularMontoRestante()" onkeyup="calcularMontoRestante()">
                    </div>
                    
                    <div>
                        <label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 5px;">Monto Descuento *</label>
                        <input type="number" id="monto_descuento" name="monto_descuento" step="0.01" required style="width: 100%; padding: 8px; border: 1px solid #ced4da; border-radius: 4px;" placeholder="0.00" onchange="calcularMontoRestante()" onkeyup="calcularMontoRestante()">
                    </div>
                    
                    <div>
                        <label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 5px;">Número de Pagos *</label>
                        <input type="number" id="numero_pagos" name="numero_pagos" required style="width: 100%; padding: 8px; border: 1px solid #ced4da; border-radius: 4px;" placeholder="10" onchange="calcularMontoRestante()" onkeyup="calcularMontoRestante()">
                    </div>
                    
                    <div>
                        <label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 5px;">Frecuencia *</label>
                        <select id="frecuencia" name="frecuencia" required style="width: 100%; padding: 8px; border: 1px solid #ced4da; border-radius: 4px;">
                            <option value="Semanal">Semanal</option>
                            <option value="Quincenal">Quincenal</option>
                            <option value="Mensual">Mensual</option>
                        </select>
                    </div>
                    
                    <div>
                        <label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 5px;">Monto Restante *</label>
                        <input type="number" id="monto_restante" name="monto_restante" step="0.01" required style="width: 100%; padding: 8px; border: 1px solid #ced4da; border-radius: 4px;" placeholder="0.00" readonly>
                    </div>
                    
                    <div>
                        <label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 5px;">Gasto (Anticipo)</label>
                        <input type="text" id="gasto" name="gasto" style="width: 100%; padding: 8px; border: 1px solid #ced4da; border-radius: 4px;" placeholder="ANT-001">
                    </div>
                    
                    <div style="grid-column: span 2;">
                        <label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 5px;">Observaciones</label>
                        <textarea id="observaciones" name="observaciones" rows="3" style="width: 100%; padding: 8px; border: 1px solid #ced4da; border-radius: 4px;" placeholder="Observaciones..."></textarea>
                    </div>
                </div>
                
                <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px;">
                    <button type="button" onclick="cerrarModalPrestamo()" style="padding: 8px 20px; border: 1px solid #ced4da; border-radius: 4px; background: white; cursor: pointer;">Cancelar</button>
                    <button type="submit" onclick="guardarPrestamo()" style="padding: 8px 20px; border: none; border-radius: 4px; background: var(--color-primary); color: white; cursor: pointer;">Guardar</button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- MODAL PARA VER DETALLE DEL PRÉSTAMO (SOLO LECTURA) -->
<div id="modalVerPrestamo" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.5); z-index: 100001; align-items: center; justify-content: center;">
    <div style="background-color: white; border-radius: 8px; width: 95%; max-width: 600px; max-height: 90vh; overflow-y: auto; position: relative; animation: slideIn 0.3s ease;">
        <div style="background: var(--color-primary); padding: 15px 20px; border-radius: 8px 8px 0 0; display: flex; justify-content: space-between; align-items: center;">
            <h3 style="color: white; margin: 0; font-size: 18px;">Detalle del Préstamo</h3>
            <button onclick="cerrarModalVerPrestamo()" style="background: none; border: none; color: white; font-size: 20px; cursor: pointer;">✕</button>
        </div>
        <div style="padding: 20px;">
            <div id="verPrestamoContenido">
                <p style="text-align:center; color:#6c757d;">Cargando...</p>
            </div>
            <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px;">
                <button type="button" onclick="cerrarModalVerPrestamo()" style="padding: 8px 20px; border: 1px solid #ced4da; border-radius: 4px; background: white; cursor: pointer;">Cerrar</button>
                <button type="button" id="btnVerPrestamoPdf" style="padding: 8px 20px; border: none; border-radius: 4px; background: var(--color-primary); color: white; cursor: pointer;">
                    <i class="fas fa-file-pdf"></i> Descargar PDF
                </button>
            </div>
        </div>
    </div>
</div>

<style>
    :root {
        --color-primary: #083CAE;
        --color-secondary: #2CBF1F;
        --color-accent: #eaf512;
        --color-red: #FF0000;
    }

    .semaforo .card-header h2 {
        color: var(--color-primary) !important;
    }
    
    .table-container {
        border: 1px solid #dee2e6;
        border-radius: 4px;
        overflow-x: auto;
        background-color: white;
        width: 100%;
        box-shadow: 0 2px 4px rgba(0,0,0,0.05);
    }

    .table {
        width: 100%;
        border-collapse: collapse;
        font-size: 12px;
        min-width: 1400px;
    }

    .table th {
        background-color: var(--color-primary) !important;
        color: white;
        padding: 12px 8px;
        border: 1px solid #dee2e6;
        font-size: 12px;
        white-space: nowrap;
        text-align: center;
        font-weight: 600;
    }
    
    .table td {
        padding: 10px 8px;
        border: 1px solid #dee2e6;
        font-size: 12px;
        vertical-align: middle;
    }
    
    tbody tr:nth-child(even) {
        background-color: #f8f9fa;
    }
    
    tbody tr:hover {
        background-color: #e8f0fe;
    }
    
    .table th:last-child,
    .table td:last-child {
        position: sticky !important;
        right: 0 !important;
        z-index: 35 !important;
        box-shadow: -2px 0 5px rgba(0, 0, 0, 0.1) !important;
    }
    
    .table th:last-child {
        background-color: var(--color-primary) !important;
    }
    
    .table td:last-child {
        background-color: white !important;
        text-align: center !important;
    }
    
    tbody tr:nth-child(even) td:last-child {
        background-color: #f8f9fa !important;
    }
    
    tbody tr:hover td:last-child {
        background-color: #e8f0fe !important;
    }
    
    .table td:last-child i {
        margin: 0 5px;
        font-size: 14px;
        cursor: pointer;
        transition: transform 0.2s;
    }
    
    .table td:last-child i:hover {
        transform: scale(1.2);
    }

    /* ===== DRAG & DROP ===== */
    .th-draggable {
        cursor: grab;
        user-select: none;
        transition: background-color 0.2s, opacity 0.2s;
    }
    .th-draggable:active { cursor: grabbing; }
    .th-draggable.dragging { opacity: 0.5; }
    .th-draggable:hover { background-color: #0a4dd6 !important; }

    #grupoAgrupacion.drag-over {
        border-color: var(--color-primary) !important;
        background-color: #e8f0fe !important;
        box-shadow: 0 0 0 3px rgba(8, 60, 174, 0.15);
    }

    /* ===== FIN DRAG & DROP ===== */
    
    .badge-activo {
        background-color: #28a745;
        color: white;
        padding: 4px 8px;
        border-radius: 3px;
        font-size: 11px;
        display: inline-block;
        min-width: 60px;
        text-align: center;
    }
    
    .badge-pendiente {
        background-color: #ffc107;
        color: #212529;
        padding: 4px 8px;
        border-radius: 3px;
        font-size: 11px;
        display: inline-block;
        min-width: 60px;
        text-align: center;
    }
    
    .badge-finalizado {
        background-color: #6c757d;
        color: white;
        padding: 4px 8px;
        border-radius: 3px;
        font-size: 11px;
        display: inline-block;
        min-width: 60px;
        text-align: center;
    }
    
    .badge-cancelado {
        background-color: #dc3545;
        color: white;
        padding: 4px 8px;
        border-radius: 3px;
        font-size: 11px;
        display: inline-block;
        min-width: 60px;
        text-align: center;
    }
    
    .columna-agrupada {
        display: inline-flex;
        align-items: center;
        padding: 4px 12px;
        background-color: #e8f0fe;
        border-radius: 4px;
        color: var(--color-primary);
        font-size: 11px;
        border: 1px solid var(--color-primary);
        font-weight: 600;
    }
    
    .columna-agrupada .remover {
        margin-left: 5px;
        cursor: pointer;
        font-size: 14px;
        font-weight: bold;
        color: var(--color-primary);
        line-height: 1;
    }
    .columna-agrupada .remover:hover { color: #dc3545; }

    /* Fila de grupo */
    .fila-grupo {
        background-color: #e8f0fe !important;
        font-weight: 700;
        color: var(--color-primary);
    }
    .fila-grupo td {
        padding: 8px 12px !important;
        font-size: 12px !important;
        text-align: left !important;
        border-left: 4px solid var(--color-primary) !important;
    }
    .fila-grupo .toggle-grupo {
        cursor: pointer;
        margin-right: 8px;
        transition: transform 0.2s;
        display: inline-block;
    }
    .fila-grupo .toggle-grupo.collapsed { transform: rotate(-90deg); }
    
    #modalPrestamo, #modalVerPrestamo {
        display: none;
        align-items: center;
        justify-content: center;
    }
    
    @keyframes slideIn {
        from { opacity: 0; transform: translateY(-50px); }
        to { opacity: 1; transform: translateY(0); }
    }

    .detalle-fila {
        display: flex;
        padding: 8px 0;
        border-bottom: 1px solid #f0f0f0;
        font-size: 13px;
    }
    .detalle-fila:last-child { border-bottom: none; }
    .detalle-fila .etiqueta {
        font-weight: 600;
        color: var(--color-primary);
        width: 42%;
    }
    .detalle-fila .valor {
        color: #333;
        width: 58%;
    }
    .detalle-seccion {
        background-color: #f8f9fa;
        padding: 8px 12px;
        border-radius: 4px;
        margin: 15px 0 8px 0;
        font-size: 12px;
        font-weight: 700;
        color: var(--color-primary);
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    
    @media (max-width: 768px) {
        .hide-mobile { display: none !important; }
        .table-container { max-height: 500px; }
        .table td { padding: 8px 4px; font-size: 11px; }
        .table td:last-child i { margin: 0 3px; font-size: 12px; }
        #modalPrestamo > div {
            width: 100%;
            height: 100%;
            max-height: 100vh;
            border-radius: 0;
        }
        #modalPrestamo div[style*="grid-template-columns: repeat(2, 1fr)"] {
            grid-template-columns: 1fr !important;
        }
    }
</style>

<!-- Font Awesome -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

<script>
// ============================================================
// CONFIG GLOBAL
// ============================================================
const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';

let columnasAgrupadas = []; // [{columna, caption}, ...]

// Mapa de etiquetas amigables
const ETIQUETAS = {
    estatus: 'Estatus', folio: 'Folio', fecha_inicio: 'Fecha de Inicio',
    operador: 'Operador', motivo: 'Motivo', monto: 'Monto',
    monto_descuento: 'Monto Descuento', frecuencia: 'Frecuencia',
    monto_restante: 'Monto Restante', observaciones: 'Observaciones',
    gasto: 'Gasto'
};

// ============================================================
// DRAG & DROP — INICIALIZACIÓN
// ============================================================
function initDragAndDrop() {
    document.querySelectorAll('.th-draggable').forEach(th => {
        th.addEventListener('dragstart', (e) => {
            const columna = th.dataset.columna;
            const caption = th.dataset.caption || columna;
            e.dataTransfer.effectAllowed = 'copy';
            e.dataTransfer.setData('text/plain', columna);
            e.dataTransfer.setData('application/x-columna', JSON.stringify({ columna, caption }));
            th.classList.add('dragging');
        });

        th.addEventListener('dragend', () => {
            th.classList.remove('dragging');
            document.getElementById('grupoAgrupacion').classList.remove('drag-over');
        });
    });

    const zona = document.getElementById('grupoAgrupacion');
    if (!zona) return;

    zona.addEventListener('dragenter', (e) => {
        e.preventDefault();
        zona.classList.add('drag-over');
    });

    zona.addEventListener('dragover', (e) => {
        e.preventDefault();
        e.dataTransfer.dropEffect = 'copy';
        zona.classList.add('drag-over');
    });

    zona.addEventListener('dragleave', (e) => {
        if (!zona.contains(e.relatedTarget)) {
            zona.classList.remove('drag-over');
        }
    });

    zona.addEventListener('drop', (e) => {
        e.preventDefault();
        e.stopPropagation();
        zona.classList.remove('drag-over');

        let columna, caption;
        try {
            const raw = e.dataTransfer.getData('application/x-columna');
            if (raw) {
                const parsed = JSON.parse(raw);
                columna = parsed.columna;
                caption = parsed.caption;
            } else {
                columna = e.dataTransfer.getData('text/plain');
                caption = ETIQUETAS[columna] || columna;
            }
        } catch (err) {
            columna = e.dataTransfer.getData('text/plain');
            caption = ETIQUETAS[columna] || columna;
        }

        if (!columna) return;

        if (columnasAgrupadas.some(c => c.columna === columna)) {
            return;
        }

        columnasAgrupadas.push({ columna, caption });
        actualizarGrupoColumnas();
        aplicarAgrupacion();
    });
}

// ============================================================
// CHIPS DE AGRUPACIÓN
// ============================================================
function actualizarGrupoColumnas() {
    const container = document.getElementById('grupoColumnas');
    const texto = document.getElementById('textoAgrupar');

    container.innerHTML = '';

    if (columnasAgrupadas.length === 0) {
        texto.style.display = 'inline';
    } else {
        texto.style.display = 'none';
        columnasAgrupadas.forEach((item) => {
            const chip = document.createElement('span');
            chip.className = 'columna-agrupada';
            chip.innerHTML = `${item.caption} <span class="remover" onclick="removerColumna('${item.columna}')">&times;</span>`;
            container.appendChild(chip);
        });
    }
}

window.removerColumna = function(columna) {
    columnasAgrupadas = columnasAgrupadas.filter(c => c.columna !== columna);
    actualizarGrupoColumnas();
    aplicarAgrupacion();
};

// ============================================================
// AGRUPACIÓN REAL DE LA TABLA
// ============================================================
function aplicarAgrupacion() {
    const tbody = document.getElementById('tablaPrestamosBody');
    if (!tbody) return;

    tbody.querySelectorAll('tr.fila-grupo').forEach(tr => tr.remove());

    const filas = Array.from(tbody.querySelectorAll('tr[data-id]'));

    if (filas.length === 0) return;

    if (columnasAgrupadas.length === 0) {
        filas.forEach(f => { f.style.display = ''; });
        return;
    }

    filas.forEach(fila => {
        fila._grupoValores = columnasAgrupadas.map(item => {
            const v = fila.dataset[item.columna];
            return (v === undefined || v === null || v === '') ? '(vacío)' : v;
        });
        fila._grupoKey = fila._grupoValores.join(' || ');
    });

    filas.sort((a, b) => a._grupoKey.localeCompare(b._grupoKey, 'es', { numeric: true }));

    let ultimaKey = null;
    filas.forEach(fila => {
        if (fila._grupoKey !== ultimaKey) {
            ultimaKey = fila._grupoKey;

            const tr = document.createElement('tr');
            tr.className = 'fila-grupo';

            const totalCols = fila.querySelectorAll('td').length;
            const td = document.createElement('td');
            td.colSpan = totalCols;

            const etiqueta = columnasAgrupadas.map((item, i) => {
                return `<strong>${item.caption}:</strong> ${fila._grupoValores[i]}`;
            }).join(' &nbsp;·&nbsp; ');

            td.innerHTML = `<i class="fas fa-folder-open" style="margin-right:8px; color: var(--color-primary);"></i> ${etiqueta}`;
            tr.appendChild(td);
            tbody.appendChild(tr);
        }
        tbody.appendChild(fila);
        fila.style.display = '';
    });
}

// ============================================================
// MODAL PRÉSTAMO
// ============================================================
function abrirModalPrestamo(id = null) {
    const modal = document.getElementById('modalPrestamo');
    const titulo = document.getElementById('modalTitulo');
    
    if (id) {
        titulo.textContent = 'Editar Préstamo';
        cargarPrestamo(id);
    } else {
        titulo.textContent = 'Nuevo Préstamo';
        document.getElementById('formPrestamo').reset();
        document.getElementById('prestamo_id').value = '';
        document.getElementById('fecha_inicio').value = new Date().toISOString().split('T')[0];
        calcularMontoRestante();
    }
    
    modal.style.display = 'flex';
    document.body.style.overflow = 'hidden';
}

function cerrarModalPrestamo() {
    document.getElementById('modalPrestamo').style.display = 'none';
    document.body.style.overflow = 'auto';
}

function calcularMontoRestante() {
    const monto = parseFloat(document.getElementById('monto').value) || 0;
    document.getElementById('monto_restante').value = monto.toFixed(2);
}

// ============================================================
// CRUD
// ============================================================
async function guardarPrestamo() {
    const id = document.getElementById('prestamo_id').value;
    const url = id ? `/rh/prestamos/${id}` : '/rh/prestamos';
    const method = id ? 'PUT' : 'POST';
    
    const formData = {
        estatus: document.getElementById('estatus').value,
        fecha_inicio: document.getElementById('fecha_inicio').value,
        plantilla_id: document.getElementById('plantilla_id').value,
        motivo: document.getElementById('motivo').value,
        monto: document.getElementById('monto').value,
        monto_descuento: document.getElementById('monto_descuento').value,
        numero_pagos: document.getElementById('numero_pagos').value,
        frecuencia: document.getElementById('frecuencia').value,
        monto_restante: document.getElementById('monto_restante').value,
        gasto: document.getElementById('gasto').value,
        observaciones: document.getElementById('observaciones').value
    };
    
    if (!formData.plantilla_id) { alert('Por favor seleccione un operador'); return; }
    if (!formData.motivo) { alert('Por favor ingrese el motivo del préstamo'); return; }
    if (parseFloat(formData.monto) <= 0) { alert('El monto debe ser mayor a 0'); return; }
    if (parseFloat(formData.monto_descuento) <= 0) { alert('El monto de descuento debe ser mayor a 0'); return; }
    if (parseInt(formData.numero_pagos) <= 0) { alert('El número de pagos debe ser mayor a 0'); return; }
    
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
            cerrarModalPrestamo();
            location.reload();
        } else {
            alert('Error: ' + data.message);
        }
    } catch (error) {
        console.error('Error:', error);
        alert('Error al guardar el préstamo');
    }
}

async function cargarPrestamo(id) {
    try {
        const response = await fetch(`/rh/prestamos/${id}`, {
            headers: { 'Accept': 'application/json' }
        });
        const prestamo = await response.json();
        
        document.getElementById('prestamo_id').value = prestamo.id;
        document.getElementById('estatus').value = prestamo.estatus;
        document.getElementById('fecha_inicio').value = prestamo.fecha_inicio.split('T')[0];
        document.getElementById('plantilla_id').value = prestamo.plantilla_id;
        document.getElementById('motivo').value = prestamo.motivo;
        document.getElementById('monto').value = prestamo.monto;
        document.getElementById('monto_descuento').value = prestamo.monto_descuento;
        document.getElementById('numero_pagos').value = prestamo.numero_pagos;
        document.getElementById('frecuencia').value = prestamo.frecuencia;
        document.getElementById('monto_restante').value = prestamo.monto_restante;
        document.getElementById('gasto').value = prestamo.gasto || '';
        document.getElementById('observaciones').value = prestamo.observaciones || '';
        
    } catch (error) {
        console.error('Error:', error);
        alert('Error al cargar los datos del préstamo');
    }
}

// ============================================================
// VER PRÉSTAMO (modal de solo lectura) — CORREGIDO
// ============================================================
async function verPrestamo(id) {
    const modal = document.getElementById('modalVerPrestamo');
    const contenedor = document.getElementById('verPrestamoContenido');
    const btnPdf = document.getElementById('btnVerPrestamoPdf');

    // Estado inicial del modal
    contenedor.innerHTML = '<p style="text-align:center; color:#6c757d;">Cargando...</p>';
    btnPdf.disabled = true;
    btnPdf.style.opacity = '0.6';
    btnPdf.onclick = null;

    modal.style.display = 'flex';
    document.body.style.overflow = 'hidden';

    try {
        const response = await fetch(`/rh/prestamos/${id}`, {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        });

        if (!response.ok) {
            throw new Error(`HTTP ${response.status} - No se pudo obtener el préstamo`);
        }

        const p = await response.json();

        if (!p || !p.id) {
            throw new Error('Respuesta inválida del servidor');
        }

        // Helpers de formato con escape defensivo
        const esc = (val) => {
            if (val === null || val === undefined) return '';
            return String(val)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        };

        const formatoFecha = (f) => {
            if (!f) return '-';
            const d = new Date(f);
            if (isNaN(d.getTime())) return '-';
            return d.toLocaleDateString('es-MX', { day: '2-digit', month: '2-digit', year: 'numeric' });
        };

        const formatoMoneda = (n) => {
            if (n === null || n === undefined || n === '') return '-';
            const num = Number(n);
            if (isNaN(num)) return '-';
            return '$' + num.toLocaleString('es-MX', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        };

        // Nombre del empleado con múltiples fallbacks
        const nombreEmpleado =
            p.nombre_empleado ||
            (p.empleado && p.empleado.nombre_completo) ||
            (p.empleado && [p.empleado.nombre, p.empleado.apellido_paterno, p.empleado.apellido_materno].filter(Boolean).join(' ')) ||
            'N/D';

        const estatusTexto = esc(p.estatus || 'Activo');
        const estatusClass = {
            'Activo': 'badge-activo',
            'Pendiente': 'badge-pendiente',
            'Finalizado': 'badge-finalizado',
            'Cancelado': 'badge-cancelado'
        }[p.estatus] || 'badge-activo';

        const restante = Number(p.monto_restante) || 0;

        contenedor.innerHTML = `
            <div class="detalle-seccion">Información General</div>
            <div class="detalle-fila"><span class="etiqueta">Folio:</span><span class="valor">${esc(p.folio ?? '-')}</span></div>
            <div class="detalle-fila"><span class="etiqueta">Estatus:</span><span class="valor"><span class="${estatusClass}">${estatusTexto}</span></span></div>
            <div class="detalle-fila"><span class="etiqueta">Fecha de Inicio:</span><span class="valor">${formatoFecha(p.fecha_inicio)}</span></div>
            <div class="detalle-fila"><span class="etiqueta">Empleado:</span><span class="valor">${esc(nombreEmpleado)}</span></div>
            <div class="detalle-fila"><span class="etiqueta">Motivo:</span><span class="valor">${esc(p.motivo ?? '-')}</span></div>

            <div class="detalle-seccion">Montos y Pagos</div>
            <div class="detalle-fila"><span class="etiqueta">Monto Total:</span><span class="valor"><strong>${formatoMoneda(p.monto)}</strong></span></div>
            <div class="detalle-fila"><span class="etiqueta">Monto Descuento:</span><span class="valor">${formatoMoneda(p.monto_descuento)}</span></div>
            <div class="detalle-fila"><span class="etiqueta">Monto Restante:</span><span class="valor"><strong style="color:${restante > 0 ? '#dc3545' : '#28a745'};">${formatoMoneda(p.monto_restante)}</strong></span></div>
            <div class="detalle-fila"><span class="etiqueta">Número de Pagos:</span><span class="valor">${esc(p.numero_pagos ?? '-')}</span></div>
            <div class="detalle-fila"><span class="etiqueta">Frecuencia:</span><span class="valor">${esc(p.frecuencia ?? '-')}</span></div>

            <div class="detalle-seccion">Información Adicional</div>
            <div class="detalle-fila"><span class="etiqueta">Gasto (Anticipo):</span><span class="valor">${esc(p.gasto ?? '-')}</span></div>
            <div class="detalle-fila"><span class="etiqueta">Observaciones:</span><span class="valor">${esc(p.observaciones ?? 'Sin observaciones')}</span></div>
            <div class="detalle-fila"><span class="etiqueta">Fecha de Registro:</span><span class="valor">${p.created_at ? new Date(p.created_at).toLocaleString('es-MX') : '-'}</span></div>
        `;

        // Botón PDF solo se activa si tenemos id válido
        btnPdf.disabled = false;
        btnPdf.style.opacity = '1';
        btnPdf.onclick = () => generarPDF(p.id);

    } catch (error) {
        console.error('Error al cargar detalle del préstamo:', error);
        contenedor.innerHTML = `
            <div style="text-align:center; padding:20px;">
                <i class="fas fa-exclamation-triangle" style="font-size:36px; color:#dc3545; margin-bottom:10px;"></i>
                <p style="color:#dc3545; font-weight:600; margin:0;">No se pudo cargar el detalle</p>
                <p style="color:#6c757d; font-size:12px; margin-top:6px;">${esc(error.message || 'Error desconocido')}</p>
            </div>
        `;
    }
}

function cerrarModalVerPrestamo() {
    document.getElementById('modalVerPrestamo').style.display = 'none';
    document.body.style.overflow = 'auto';
}

function editarPrestamo(id) {
    abrirModalPrestamo(id);
}

async function eliminarPrestamo(id) {
    if (!confirm('¿Está seguro de eliminar este préstamo? Esta acción no se puede deshacer.')) return;
    
    try {
        const response = await fetch(`/rh/prestamos/${id}`, {
            method: 'DELETE',
            headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' }
        });
        
        const data = await response.json();
        
        if (data.success) {
            alert(data.message);
            location.reload();
        } else {
            alert('Error: ' + data.message);
        }
    } catch (error) {
        console.error('Error:', error);
        alert('Error al eliminar el préstamo');
    }
}

function generarPDF(id) {
    window.open(`/rh/prestamos/${id}/pdf`, '_blank');
}

// ============================================================
// SELECTOR DE COLUMNAS
// ============================================================
window.toggleColumnSelector = function() {
    const selector = document.getElementById('columnSelector');
    selector.style.display = selector.style.display === 'none' ? 'block' : 'none';
    
    if (selector.style.display === 'block') {
        const columnas = [
            { field: 'estatus', caption: 'Estatus' },
            { field: 'folio', caption: 'Folio' },
            { field: 'fecha_inicio', caption: 'Fecha de Inicio' },
            { field: 'operador', caption: 'Operador' },
            { field: 'motivo', caption: 'Motivo' },
            { field: 'monto', caption: 'Monto' },
            { field: 'monto_descuento', caption: 'Monto Descuento' },
            { field: 'frecuencia', caption: 'Frecuencia' },
            { field: 'monto_restante', caption: 'Monto Restante' },
            { field: 'observaciones', caption: 'Observaciones' },
            { field: 'gasto', caption: 'Gasto' }
        ];
        
        const lista = document.getElementById('columnasLista');
        lista.innerHTML = columnas.map(col => `
            <div style="padding: 5px 0; display: flex; align-items: center;">
                <input type="checkbox" 
                       id="chk_${col.field}"
                       data-columna="${col.field}"
                       checked
                       style="margin-right: 8px; accent-color: var(--color-primary);"
                       onchange="toggleColumna('${col.field}', this.checked)">
                <label for="chk_${col.field}" style="font-size: 12px;">${col.caption}</label>
            </div>
        `).join('');
    }
};

window.cerrarColumnSelector = function() {
    document.getElementById('columnSelector').style.display = 'none';
};

// Oculta/muestra la columna completa (th + tds de la fila)
function toggleColumna(columna, visible) {
    const ths = document.querySelectorAll(`th[data-columna="${columna}"]`);
    ths.forEach(th => th.style.display = visible ? '' : 'none');

    // Buscar la posición del th dentro del thead para ocultar los td correspondientes
    const thead = document.querySelector('#tablaPrestamos thead tr');
    if (!thead) return;
    const headers = Array.from(thead.querySelectorAll('th'));
    const idx = headers.findIndex(th => th.dataset.columna === columna);
    if (idx === -1) return;

    const filas = document.querySelectorAll('#tablaPrestamosBody tr[data-id]');
    filas.forEach(fila => {
        const tds = fila.querySelectorAll('td');
        if (tds[idx]) tds[idx].style.display = visible ? '' : 'none';
    });
}

// ============================================================
// BÚSQUEDA
// ============================================================
document.getElementById('buscador')?.addEventListener('input', function(e) {
    const termino = e.target.value.toLowerCase();
    const filas = document.querySelectorAll('#tablaPrestamosBody tr[data-id]');
    filas.forEach(fila => {
        const texto = fila.innerText.toLowerCase();
        fila.style.display = texto.includes(termino) ? '' : 'none';
    });
});

// ============================================================
// BOTÓN EXCEL
// ============================================================
document.getElementById('btnExcel')?.addEventListener('click', async () => {
    try {
        const response = await fetch('/rh/prestamos/export/excel');
        if (response.ok) {
            const blob = await response.blob();
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = 'prestamos.xlsx';
            document.body.appendChild(a);
            a.click();
            window.URL.revokeObjectURL(url);
        } else {
            const error = await response.json();
            alert('Error al exportar a Excel: ' + (error.message || 'Error desconocido'));
        }
    } catch (error) {
        console.error('Error:', error);
        alert('Error al exportar a Excel');
    }
});

// ============================================================
// EVENTOS GLOBALES
// ============================================================
document.addEventListener('click', function(e) {
    if (!e.target.closest('#btnColumnas') && !e.target.closest('#columnSelector')) {
        const selector = document.getElementById('columnSelector');
        if (selector) selector.style.display = 'none';
    }
});

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        cerrarModalPrestamo();
        cerrarModalVerPrestamo();
    }
});

document.getElementById('modalPrestamo')?.addEventListener('click', function(e) {
    if (e.target === this) cerrarModalPrestamo();
});
document.getElementById('modalVerPrestamo')?.addEventListener('click', function(e) {
    if (e.target === this) cerrarModalVerPrestamo();
});

// ============================================================
// INIT
// ============================================================
document.addEventListener('DOMContentLoaded', function() {
    initDragAndDrop();
    actualizarGrupoColumnas();
    calcularMontoRestante();
});
</script>
@endsection