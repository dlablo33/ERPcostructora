@extends('layouts.navigation')

@section('content')
<div class="min-h-screen bg-gray-50 text-gray-800">
    <section class="content container-fluid py-3">
        <div class="semaforo card mt-2">
            <div class="semaforo card-header" style="background-color: #f4f6f9; border-bottom: 2px solid var(--color-primary); padding: 15px 20px;">
                <h2 style="color: var(--color-primary); font-weight: bold; margin: 0; font-size: 24px; text-align: center;">
                    Pagos de Nómina
                </h2>
            </div>

            <div class="card-body p-4">
                <!-- Barra de herramientas -->
                <div style="display: flex; justify-content: space-between; align-items: center; gap: 10px; margin-bottom: 15px; flex-wrap: wrap;">
                    <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;" id="grupoAgrupacion">
                        <i class="fas fa-layer-group" style="color: var(--color-primary); font-size: 14px;" title="Agrupación"></i>
                        <span style="color: #6c757d; font-size: 12px; font-style: italic;" id="textoAgrupar">arrastra una columna aquí para agrupar</span>
                        <div id="grupoColumnas" style="display: flex; gap: 5px; flex-wrap: wrap;"></div>
                    </div>
                    
                    <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                        <button id="btnAgregar" 
                                style="background-color: white; border: 1px solid var(--color-primary); border-radius: 4px; width: 36px; height: 36px; display: flex; align-items: center; justify-content: center; cursor: pointer; color: var(--color-primary);" 
                                title="Agregar pago"
                                onclick="abrirModalPagoNomina()">
                            <i class="fas fa-plus" style="color: var(--color-primary);"></i>
                        </button>

                        <button id="btnExcel" 
                                style="background-color: white; border: 1px solid var(--color-primary); border-radius: 4px; padding: 8px 12px; cursor: pointer; font-size: 13px; display: flex; align-items: center; gap: 5px; color: var(--color-primary);"
                                onclick="exportarExcelPagos()">
                            <i class="fas fa-file-excel" style="color: #28a745;"></i>
                            <span class="hide-mobile">Excel</span>
                        </button>

                        <div style="position: relative;">
                            <button id="btnColumnas" 
                                    style="background-color: white; border: 1px solid var(--color-primary); border-radius: 4px; padding: 8px 12px; cursor: pointer; font-size: 13px; display: flex; align-items: center; gap: 5px; color: var(--color-primary);"
                                    onclick="toggleColumnSelector()">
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

                        <div style="position: relative; min-width: 240px;">
                            <i class="fas fa-search" style="position: absolute; left: 10px; top: 50%; transform: translateY(-50%); color: var(--color-primary); font-size: 12px;"></i>
                            <input type="text" id="buscador" 
                                   placeholder="Buscar por folio, empleado..." 
                                   value="{{ $filtros['buscar'] ?? '' }}"
                                   style="width: 100%; padding: 8px 35px 8px 30px; border: 1px solid var(--color-primary); border-radius: 4px; font-size: 13px;">
                            <button id="btnClearSearch" 
                                    onclick="limpiarBuscador()"
                                    title="Limpiar búsqueda"
                                    style="display: {{ !empty($filtros['buscar']) ? 'flex' : 'none' }}; position: absolute; right: 5px; top: 50%; transform: translateY(-50%); background: #dc3545; color: white; border: none; border-radius: 50%; width: 22px; height: 22px; align-items: center; justify-content: center; cursor: pointer; font-size: 11px;">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Tabla de Pagos -->
                <div class="table-container" style="border: 1px solid #dee2e6; border-radius: 4px; overflow-x: auto; background-color: white; width: 100%;">
                    <table class="table" id="tablaPagosNomina" style="width: 100%; border-collapse: collapse; font-size: 12px; min-width: 900px;">
                        <thead style="background-color: var(--color-primary);">
                            <tr>
                                <th style="padding: 12px 8px; border: 1px solid #dee2e6; background-color: var(--color-primary); color: white; text-align: center;" draggable="true" data-columna="folio">Folio</th>
                                <th style="padding: 12px 8px; border: 1px solid #dee2e6; background-color: var(--color-primary); color: white; text-align: center;" draggable="true" data-columna="fecha_pago">Fecha Pago</th>
                                <th style="padding: 12px 8px; border: 1px solid #dee2e6; background-color: var(--color-primary); color: white; text-align: center;" draggable="true" data-columna="periodo_inicio">Inicio</th>
                                <th style="padding: 12px 8px; border: 1px solid #dee2e6; background-color: var(--color-primary); color: white; text-align: center;" draggable="true" data-columna="periodo_fin">Fin</th>
                                <th style="padding: 12px 8px; border: 1px solid #dee2e6; background-color: var(--color-primary); color: white; text-align: center;" draggable="true" data-columna="empleado_nombre">Empleado</th>
                                <th style="padding: 12px 8px; border: 1px solid #dee2e6; background-color: var(--color-primary); color: white; text-align: center;" draggable="true" data-columna="neto_pagar">Neto</th>
                                <th style="padding: 12px 8px; border: 1px solid #dee2e6; background-color: var(--color-primary); color: white; text-align: center;" draggable="true" data-columna="estatus">Estatus</th>
                                <th style="padding: 12px 8px; border: 1px solid #dee2e6; background-color: var(--color-primary); color: white; text-align: center; position: sticky; right: 0; z-index: 35; box-shadow: -2px 0 5px rgba(0,0,0,0.1);">Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="tablaPagosBody">
                            @forelse($nominas ?? [] as $nomina)
                            <tr data-id="{{ $nomina->id }}">
                                <td style="padding: 10px 8px; border: 1px solid #dee2e6; text-align: center;">{{ $nomina->folio }}</td>
                                <td style="padding: 10px 8px; border: 1px solid #dee2e6; text-align: center;">
                                    {{ $nomina->fecha_pago ? \Carbon\Carbon::parse($nomina->fecha_pago)->format('d/m/Y') : '-' }}
                                </td>
                                <td style="padding: 10px 8px; border: 1px solid #dee2e6; text-align: center;">
                                    {{ $nomina->periodo_inicio ? \Carbon\Carbon::parse($nomina->periodo_inicio)->format('d/m/Y') : '-' }}
                                </td>
                                <td style="padding: 10px 8px; border: 1px solid #dee2e6; text-align: center;">
                                    {{ $nomina->periodo_fin ? \Carbon\Carbon::parse($nomina->periodo_fin)->format('d/m/Y') : '-' }}
                                </td>
                                <td style="padding: 10px 8px; border: 1px solid #dee2e6; text-align: left;">
                                    {{ $nomina->empleado_nombre ?? 'Sin nombre' }}
                                </td>
                                <td style="padding: 10px 8px; border: 1px solid #dee2e6; text-align: right; font-weight: bold; color: var(--color-primary);">
                                    ${{ number_format($nomina->neto_pagar ?? 0, 2) }}
                                </td>
                                <td style="padding: 10px 8px; border: 1px solid #dee2e6; text-align: center;">
                                    @php
                                        $estatusColors = [
                                            'Pagada' => '#28a745',
                                            'Pendiente' => '#ffc107',
                                            'Cancelada' => '#dc3545',
                                            'Calculada' => '#17a2b8',
                                        ];
                                        $color = $estatusColors[$nomina->estatus] ?? '#6c757d';
                                    @endphp
                                    <span style="background-color: {{ $color }}; color: {{ $nomina->estatus === 'Pendiente' ? '#212529' : 'white' }}; padding: 4px 8px; border-radius: 3px; font-size: 11px; display: inline-block; min-width: 70px; text-align: center;">
                                        {{ $nomina->estatus ?? 'Pendiente' }}
                                    </span>
                                </td>
                                <td style="padding: 10px 8px; border: 1px solid #dee2e6; position: sticky; right: 0; background-color: white; box-shadow: -2px 0 5px rgba(0,0,0,0.1); text-align: center;">
                                    <i class="fas fa-eye" style="color: var(--color-primary); margin: 0 5px; cursor: pointer;" onclick="verDetallePago({{ $nomina->id }})" title="Ver detalle"></i>
                                    <i class="fas fa-edit" style="color: var(--color-primary); margin: 0 5px; cursor: pointer;" onclick="editarPago({{ $nomina->id }})" title="Editar"></i>
                                    <i class="fas fa-trash" style="color: #dc3545; margin: 0 5px; cursor: pointer;" onclick="eliminarPago({{ $nomina->id }})" title="Eliminar"></i>
                                    <i class="fas fa-file-pdf" style="color: #dc3545; margin: 0 5px; cursor: pointer;" onclick="generarPDFPago({{ $nomina->id }})" title="PDF"></i>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="8" style="padding: 30px; text-align: center; color: #6c757d;">
                                    <i class="fas fa-inbox" style="font-size: 48px; display: block; margin-bottom: 10px;"></i>
                                    No hay pagos de nómina registrados
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                        <tfoot style="background-color: #f8f9fa;">
                            <tr>
                                <td colspan="8" style="padding: 10px; border: 1px solid #dee2e6; text-align: center; font-weight: bold; font-size: 13px;">
                                    Total Pagos: {{ $nominas->total() ?? 0 }}
                                    @if(isset($estadisticas))
                                    | Total Pagado: ${{ number_format($estadisticas['monto_pagado'] ?? 0, 2) }}
                                    | Total General: ${{ number_format($estadisticas['total_monto'] ?? 0, 2) }}
                                    @endif
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                
                @if(isset($nominas) && method_exists($nominas, 'links'))
                <div style="margin-top: 15px; display: flex; justify-content: center;">
                    {{ $nominas->appends(request()->query())->links() }}
                </div>
                @endif
            </div>
        </div>
    </section>
</div>

<!-- ============================================== -->
<!-- MODAL PARA NUEVO PAGO DE NÓMINA -->
<!-- ============================================== -->
<div id="modalPagoNomina" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.5); z-index: 100000; align-items: center; justify-content: center;">
    <div style="background-color: white; border-radius: 8px; width: 95%; max-width: 600px; max-height: 90vh; overflow-y: auto; position: relative; animation: slideIn 0.3s ease;">
        <div style="background: var(--color-primary); padding: 15px 20px; border-radius: 8px 8px 0 0; display: flex; justify-content: space-between; align-items: center;">
            <h3 style="color: white; margin: 0; font-size: 18px;" id="modalPagoTitulo">Nuevo Pago de Nómina</h3>
            <button onclick="cerrarModalPagoNomina()" style="background: none; border: none; color: white; font-size: 20px; cursor: pointer;">✕</button>
        </div>
        
        <form id="formPagoNomina" style="padding: 20px;">
            @csrf
            <input type="hidden" id="pago_id" name="pago_id">
            <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 15px;">
                <div style="grid-column: span 2;">
                    <label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 5px;">Empleado *</label>
                    <select id="empleado_id" name="empleado_id" style="width: 100%; padding: 8px; border: 1px solid #ced4da; border-radius: 4px;" required>
                        <option value="">Seleccione un empleado</option>
                    </select>
                </div>
                
                <div>
                    <label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 5px;">Período *</label>
                    <select id="periodo_tipo" name="periodo_tipo" style="width: 100%; padding: 8px; border: 1px solid #ced4da; border-radius: 4px;" required>
                        <option value="Semanal">Semanal</option>
                        <option value="Quincenal" selected>Quincenal</option>
                        <option value="Mensual">Mensual</option>
                    </select>
                </div>
                
                <div>
                    <label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 5px;">Días Trabajados *</label>
                    <input type="number" id="dias_trabajados" name="dias_trabajados" value="15" min="1" max="31" style="width: 100%; padding: 8px; border: 1px solid #ced4da; border-radius: 4px;" required>
                </div>
                
                <div>
                    <label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 5px;">Fecha Inicio *</label>
                    <input type="date" id="periodo_inicio" name="periodo_inicio" style="width: 100%; padding: 8px; border: 1px solid #ced4da; border-radius: 4px;" required>
                </div>
                
                <div>
                    <label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 5px;">Fecha Fin *</label>
                    <input type="date" id="periodo_fin" name="periodo_fin" style="width: 100%; padding: 8px; border: 1px solid #ced4da; border-radius: 4px;" required>
                </div>
                
                <div>
                    <label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 5px;">Sueldo Diario *</label>
                    <input type="number" id="sueldo_diario" name="sueldo_diario" step="0.01" min="0" style="width: 100%; padding: 8px; border: 1px solid #ced4da; border-radius: 4px;" required>
                </div>
                
                <div>
                    <label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 5px;">Neto a Pagar</label>
                    <input type="number" id="neto_pagar" name="neto_pagar" step="0.01" min="0" style="width: 100%; padding: 8px; border: 1px solid #ced4da; border-radius: 4px;" readonly>
                </div>
                
                <div>
                    <label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 5px;">Estatus *</label>
                    <select id="estatus" name="estatus" style="width: 100%; padding: 8px; border: 1px solid #ced4da; border-radius: 4px;" required>
                        <option value="Pendiente">Pendiente</option>
                        <option value="Pagada">Pagada</option>
                        <option value="Calculada">Calculada</option>
                        <option value="Cancelada">Cancelada</option>
                    </select>
                </div>
                
                <div>
                    <label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 5px;">Fecha Pago</label>
                    <input type="date" id="fecha_pago" name="fecha_pago" style="width: 100%; padding: 8px; border: 1px solid #ced4da; border-radius: 4px;">
                </div>
                
                <div style="grid-column: span 2;">
                    <label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 5px;">Observaciones</label>
                    <textarea id="observaciones" name="observaciones" rows="3" style="width: 100%; padding: 8px; border: 1px solid #ced4da; border-radius: 4px;" placeholder="Observaciones del pago..."></textarea>
                </div>
            </div>
            
            <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px;">
                <button type="button" onclick="cerrarModalPagoNomina()" style="padding: 8px 20px; border: 1px solid #ced4da; border-radius: 4px; background: white; cursor: pointer;">Cancelar</button>
                <button type="submit" style="padding: 8px 20px; border: none; border-radius: 4px; background: var(--color-primary); color: white; cursor: pointer;">
                    <i class="fas fa-save"></i> Guardar
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ============================================== -->
<!-- MODAL VER DETALLE -->
<!-- ============================================== -->
<div id="modalDetallePago" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.5); z-index: 100001; align-items: center; justify-content: center;">
    <div style="background-color: white; border-radius: 8px; width: 95%; max-width: 800px; max-height: 90vh; overflow-y: auto; animation: slideIn 0.3s ease;">
        <div style="background: var(--color-primary); padding: 15px 20px; border-radius: 8px 8px 0 0; display: flex; justify-content: space-between; align-items: center; position: sticky; top: 0; z-index: 10;">
            <h3 style="color: white; margin: 0; font-size: 18px;">
                <i class="fas fa-file-invoice-dollar"></i> Detalle de Pago: <span id="detallePagoFolio">-</span>
            </h3>
            <button onclick="cerrarModalDetallePago()" style="background: none; border: none; color: white; font-size: 24px; cursor: pointer;">✕</button>
        </div>
        <div id="detallePagoContenido" style="padding: 20px;">
            <div style="text-align: center; padding: 40px;">
                <i class="fas fa-spinner fa-spin" style="font-size: 32px; color: var(--color-primary);"></i>
                <p style="margin-top: 15px; color: #6c757d;">Cargando detalle...</p>
            </div>
        </div>
        <div style="padding: 15px 20px; border-top: 1px solid #dee2e6; display: flex; justify-content: flex-end; gap: 10px; background: #f8f9fa; border-radius: 0 0 8px 8px;">
            <button onclick="cerrarModalDetallePago()" style="padding: 10px 25px; border: 1px solid #ced4da; border-radius: 4px; background: white; cursor: pointer;">Cerrar</button>
            <button onclick="descargarPDFDesdeDetalle()" style="padding: 10px 25px; border: none; border-radius: 4px; background: #dc3545; color: white; cursor: pointer;">
                <i class="fas fa-file-pdf"></i> PDF
            </button>
        </div>
    </div>
</div>

<style>
    :root {
        --color-primary: #083CAE;
    }

    .table-container { border: 1px solid #dee2e6; border-radius: 4px; overflow-x: auto; background-color: white; width: 100%; box-shadow: 0 2px 4px rgba(0,0,0,0.05); }
    .table { width: 100%; border-collapse: collapse; font-size: 12px; min-width: 900px; }
    .table th { background-color: var(--color-primary) !important; color: white; padding: 12px 8px; border: 1px solid #dee2e6; font-size: 12px; white-space: nowrap; text-align: center; font-weight: 600; }
    .table td { padding: 10px 8px; border: 1px solid #dee2e6; font-size: 12px; vertical-align: middle; }
    tbody tr:nth-child(even) { background-color: #f8f9fa; }
    tbody tr:hover { background-color: #e8f0fe; }
    .table th:last-child, .table td:last-child { position: sticky !important; right: 0 !important; z-index: 35 !important; box-shadow: -2px 0 5px rgba(0,0,0,0.1) !important; }
    .table th:last-child { background-color: var(--color-primary) !important; }
    .table td:last-child { background-color: white !important; text-align: center !important; }
    tbody tr:nth-child(even) td:last-child { background-color: #f8f9fa !important; }
    tbody tr:hover td:last-child { background-color: #e8f0fe !important; }
    .table td:last-child i { margin: 0 5px; font-size: 14px; cursor: pointer; transition: transform 0.2s; }
    .table td:last-child i:hover { transform: scale(1.2); }
    [draggable="true"] { cursor: grab; }
    .columna-agrupada { display: inline-flex; align-items: center; padding: 4px 12px; background-color: #e8f0fe; border-radius: 4px; color: var(--color-primary); font-size: 11px; border: 1px solid var(--color-primary); }
    .columna-agrupada .remover { margin-left: 5px; cursor: pointer; font-size: 12px; font-weight: bold; color: var(--color-primary); }
    .fila-grupo { background-color: #e8f0fe !important; font-weight: bold; cursor: pointer; }
    .fila-grupo:hover { background-color: #d0e2ff !important; }
    #modalPagoNomina, #modalDetallePago { display: none; align-items: center; justify-content: center; }
    @keyframes slideIn {
        from { opacity: 0; transform: translateY(-50px); }
        to { opacity: 1; transform: translateY(0); }
    }
    .columna-oculta { display: none !important; }
    @media (max-width: 768px) {
        .hide-mobile { display: none !important; }
        .table-container { max-height: 500px; }
        .table td { padding: 8px 4px; font-size: 11px; }
        #modalPagoNomina > div { width: 100%; height: 100%; max-height: 100vh; border-radius: 0; }
        #modalPagoNomina div[style*="grid-template-columns: repeat(2, 1fr)"] { grid-template-columns: 1fr !important; }
    }
</style>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
<meta name="csrf-token" content="{{ csrf_token() }}">

<script>
// ════════════════════════════════════════════════════════════════
// VARIABLES GLOBALES
// ════════════════════════════════════════════════════════════════
let columnasAgrupadas = [];
let columnasOcultas = [];
let nominaDetalleActual = null;
let modoEdicion = false;

// ════════════════════════════════════════════════════════════════
// INIT
// ════════════════════════════════════════════════════════════════
document.addEventListener('DOMContentLoaded', function() {
    // Buscador con debounce
    const buscador = document.getElementById('buscador');
    let timeoutBusqueda = null;
    
    buscador?.addEventListener('input', function(e) {
        const btn = document.getElementById('btnClearSearch');
        if (btn) btn.style.display = e.target.value ? 'flex' : 'none';
        
        clearTimeout(timeoutBusqueda);
        timeoutBusqueda = setTimeout(() => {
            aplicarBuscador();
        }, 600);
    });
    
    buscador?.addEventListener('keypress', function(e) {
        if (e.key === 'Enter') {
            clearTimeout(timeoutBusqueda);
            aplicarBuscador();
        }
    });

    // Cerrar selector columnas
    document.addEventListener('click', function(e) {
        if (!e.target.closest('#btnColumnas') && !e.target.closest('#columnSelector')) {
            document.getElementById('columnSelector').style.display = 'none';
        }
    });

    // Drag & drop
    inicializarDragDrop();
});

// ════════════════════════════════════════════════════════════════
// BUSCADOR
// ════════════════════════════════════════════════════════════════
function aplicarBuscador() {
    const termino = document.getElementById('buscador').value.trim();
    const url = new URL(window.location.href);
    if (termino) {
        url.searchParams.set('buscar', termino);
    } else {
        url.searchParams.delete('buscar');
    }
    window.location.href = url.toString();
}

function limpiarBuscador() {
    document.getElementById('buscador').value = '';
    document.getElementById('btnClearSearch').style.display = 'none';
    const url = new URL(window.location.href);
    url.searchParams.delete('buscar');
    window.location.href = url.toString();
}

// ════════════════════════════════════════════════════════════════
// EXPORTAR EXCEL
// ════════════════════════════════════════════════════════════════
function exportarExcelPagos() {
    const params = new URLSearchParams();
    const buscar = document.getElementById('buscador').value;
    
    if (buscar) params.set('search', buscar);
    params.set('estatus', '{{ $filtros["estatus"] ?? "" }}');
    
    window.location.href = '/rh/exportar?' + params.toString();
}

// ════════════════════════════════════════════════════════════════
// COLUMNAS
// ════════════════════════════════════════════════════════════════
function toggleColumnSelector() {
    const selector = document.getElementById('columnSelector');
    if (!selector) return;
    
    selector.style.display = selector.style.display === 'none' ? 'block' : 'none';
    
    if (selector.style.display === 'block') {
        const columnas = [
            { field: 'folio', caption: 'Folio' },
            { field: 'fecha_pago', caption: 'Fecha Pago' },
            { field: 'periodo_inicio', caption: 'Inicio' },
            { field: 'periodo_fin', caption: 'Fin' },
            { field: 'empleado_nombre', caption: 'Empleado' },
            { field: 'neto_pagar', caption: 'Neto' },
            { field: 'estatus', caption: 'Estatus' }
        ];
        const lista = document.getElementById('columnasLista');
        lista.innerHTML = columnas.map(col => `
            <div style="padding: 5px 0; display: flex; align-items: center;">
                <input type="checkbox" 
                       id="chk_${col.field}"
                       data-columna="${col.field}"
                       ${columnasOcultas.includes(col.field) ? '' : 'checked'}
                       style="margin-right: 8px; accent-color: var(--color-primary); cursor: pointer;"
                       onchange="toggleColumna('${col.field}', this.checked)">
                <label for="chk_${col.field}" style="font-size: 12px; cursor: pointer;">${col.caption}</label>
            </div>
        `).join('');
    }
}

function cerrarColumnSelector() {
    document.getElementById('columnSelector').style.display = 'none';
}

function toggleColumna(columna, visible) {
    const th = document.querySelector(`#tablaPagosNomina thead th[data-columna="${columna}"]`);
    if (!th) return;
    
    const colIndex = Array.from(th.parentElement.children).indexOf(th) + 1;
    
    th.style.display = visible ? '' : 'none';
    
    document.querySelectorAll(`#tablaPagosNomina tbody tr`).forEach(tr => {
        const td = tr.querySelector(`td:nth-child(${colIndex})`);
        if (td) td.style.display = visible ? '' : 'none';
    });
    
    document.querySelectorAll(`#tablaPagosNomina tfoot tr`).forEach(tr => {
        const td = tr.querySelector(`td:nth-child(${colIndex})`);
        if (td) td.style.display = visible ? '' : 'none';
    });
    
    if (visible) {
        columnasOcultas = columnasOcultas.filter(c => c !== columna);
    } else {
        if (!columnasOcultas.includes(columna)) columnasOcultas.push(columna);
    }
}

// ════════════════════════════════════════════════════════════════
// DRAG & DROP + AGRUPACIÓN
// ════════════════════════════════════════════════════════════════
function inicializarDragDrop() {
    document.addEventListener('dragstart', (e) => {
        if (e.target.tagName === 'TH' && e.target.draggable) {
            e.dataTransfer.setData('text/plain', e.target.dataset.columna);
            e.target.style.opacity = '0.5';
        }
    });

    document.addEventListener('dragend', (e) => {
        if (e.target.tagName === 'TH') e.target.style.opacity = '1';
    });

    const grupo = document.getElementById('grupoAgrupacion');
    if (grupo) {
        grupo.addEventListener('dragover', (e) => {
            e.preventDefault();
            grupo.style.backgroundColor = '#e8f0fe';
        });
        grupo.addEventListener('dragleave', () => {
            grupo.style.backgroundColor = '';
        });
        grupo.addEventListener('drop', (e) => {
            e.preventDefault();
            grupo.style.backgroundColor = '';
            
            const columna = e.dataTransfer.getData('text/plain');
            if (columna && !columnasAgrupadas.includes(columna)) {
                columnasAgrupadas.push(columna);
                actualizarGrupoColumnas();
            }
        });
    }
}

function actualizarGrupoColumnas() {
    const container = document.getElementById('grupoColumnas');
    const texto = document.getElementById('textoAgrupar');
    
    if (container) container.innerHTML = '';
    if (texto) texto.style.display = columnasAgrupadas.length === 0 ? 'inline' : 'none';
    
    if (container) {
        columnasAgrupadas.forEach(col => {
            const chip = document.createElement('span');
            chip.className = 'columna-agrupada';
            const nombre = {
                'folio': 'Folio',
                'fecha_pago': 'Fecha Pago',
                'periodo_inicio': 'Inicio',
                'periodo_fin': 'Fin',
                'empleado_nombre': 'Empleado',
                'neto_pagar': 'Neto',
                'estatus': 'Estatus'
            }[col] || col;
            chip.innerHTML = `${nombre} <span class="remover" onclick="removerColumna('${col}')">&times;</span>`;
            container.appendChild(chip);
        });
    }
    
    aplicarAgrupacion();
}

function removerColumna(columna) {
    columnasAgrupadas = columnasAgrupadas.filter(c => c !== columna);
    actualizarGrupoColumnas();
}

function aplicarAgrupacion() {
    const tbody = document.getElementById('tablaPagosBody');
    if (!tbody) return;
    
    if (!tbody.dataset.originalHtml) {
        tbody.dataset.originalHtml = tbody.innerHTML;
    }
    
    const filas = Array.from(tbody.querySelectorAll('tr[data-id]'));
    
    if (columnasAgrupadas.length === 0) {
        tbody.innerHTML = tbody.dataset.originalHtml;
        return;
    }
    
    const ths = Array.from(document.querySelectorAll('#tablaPagosNomina thead th'));
    const indices = columnasAgrupadas.map(col => 
        ths.findIndex(th => th.dataset.columna === col)
    ).filter(i => i >= 0);
    
    if (indices.length === 0) {
        tbody.innerHTML = tbody.dataset.originalHtml;
        return;
    }
    
    const grupos = {};
    filas.forEach(fila => {
        const tds = fila.querySelectorAll('td');
        const clave = indices.map(i => tds[i]?.innerText.trim() || '').join(' | ');
        if (!grupos[clave]) grupos[clave] = [];
        grupos[clave].push(fila);
    });
    
    tbody.innerHTML = '';
    Object.keys(grupos).forEach(clave => {
        const grupoRow = document.createElement('tr');
        grupoRow.className = 'fila-grupo';
        grupoRow.innerHTML = `<td colspan="8" style="padding: 10px 8px; color: var(--color-primary); border: 1px solid #dee2e6;">
            <span class="toggle-icon">▶</span> ${clave} (${grupos[clave].length} ${grupos[clave].length === 1 ? 'registro' : 'registros'})
        </td>`;
        grupoRow.onclick = () => toggleGrupo(grupoRow);
        tbody.appendChild(grupoRow);
        
        grupos[clave].forEach(fila => {
            fila.style.display = 'none';
            tbody.appendChild(fila);
        });
    });
}

function toggleGrupo(grupoRow) {
    const icon = grupoRow.querySelector('.toggle-icon');
    let next = grupoRow.nextElementSibling;
    const isHidden = next && next.style.display === 'none';
    
    while (next && !next.classList.contains('fila-grupo')) {
        next.style.display = isHidden ? '' : 'none';
        next = next.nextElementSibling;
    }
    
    if (icon) icon.textContent = isHidden ? '▼' : '▶';
}

// ════════════════════════════════════════════════════════════════
// MODAL PAGO (crear/editar)
// ════════════════════════════════════════════════════════════════
function abrirModalPagoNomina() {
    modoEdicion = false;
    document.getElementById('modalPagoTitulo').textContent = 'Nuevo Pago de Nómina';
    document.getElementById('formPagoNomina').reset();
    document.getElementById('pago_id').value = '';
    document.getElementById('modalPagoNomina').style.display = 'flex';
    document.body.style.overflow = 'hidden';
    cargarEmpleados();
    establecerFechas();
}

function cerrarModalPagoNomina() {
    document.getElementById('modalPagoNomina').style.display = 'none';
    document.body.style.overflow = 'auto';
    document.getElementById('formPagoNomina').reset();
    modoEdicion = false;
}

function cargarEmpleados() {
    fetch('/rh/empleados/disponibles', {
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'Accept': 'application/json'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            const select = document.getElementById('empleado_id');
            select.innerHTML = '<option value="">Seleccione un empleado</option>' +
                data.data.map(emp => 
                    `<option value="${emp.plantilla_id}" data-sueldo="${emp.sueldo_diario || 0}">
                        ${emp.nombre_completo} - ${emp.rfc || ''} - ${emp.puesto || 'Sin puesto'}
                    </option>`
                ).join('');
        }
    })
    .catch(error => console.error('Error cargando empleados:', error));
}

function establecerFechas() {
    const hoy = new Date();
    const inicio = new Date(hoy.getFullYear(), hoy.getMonth(), 1);
    const fin = new Date(hoy.getFullYear(), hoy.getMonth(), 15);
    
    document.getElementById('periodo_inicio').value = inicio.toISOString().split('T')[0];
    document.getElementById('periodo_fin').value = fin.toISOString().split('T')[0];
    document.getElementById('fecha_pago').value = hoy.toISOString().split('T')[0];
}

// Autocompletar sueldo al cambiar empleado
document.getElementById('empleado_id')?.addEventListener('change', function() {
    const option = this.options[this.selectedIndex];
    const sueldo = parseFloat(option.dataset.sueldo) || 0;
    if (sueldo > 0) {
        document.getElementById('sueldo_diario').value = sueldo.toFixed(2);
        calcularNeto();
    }
});

function calcularNeto() {
    const sueldoDiario = parseFloat(document.getElementById('sueldo_diario').value) || 0;
    const dias = parseInt(document.getElementById('dias_trabajados').value) || 0;
    const neto = sueldoDiario * dias;
    document.getElementById('neto_pagar').value = neto.toFixed(2);
}

document.getElementById('sueldo_diario')?.addEventListener('input', calcularNeto);
document.getElementById('dias_trabajados')?.addEventListener('input', calcularNeto);

// Submit form (crear o actualizar)
document.getElementById('formPagoNomina').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    const data = Object.fromEntries(formData.entries());
    const id = data.pago_id;
    
    const url = id ? `/rh/pagos-api/${id}` : '/rh/pagos-api';
    const method = id ? 'PUT' : 'POST';
    
    fetch(url, {
        method: method,
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'Accept': 'application/json',
            'Content-Type': 'application/json'
        },
        body: JSON.stringify(data)
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('✅ ' + data.message);
            cerrarModalPagoNomina();
            location.reload();
        } else {
            alert('❌ Error: ' + (data.message || 'Error al guardar'));
            if (data.errors) console.error('Errores:', data.errors);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('❌ Error al guardar: ' + error.message);
    });
});

// ════════════════════════════════════════════════════════════════
// VER DETALLE EN MODAL
// ════════════════════════════════════════════════════════════════
function verDetallePago(id) {
    const modal = document.getElementById('modalDetallePago');
    const contenido = document.getElementById('detallePagoContenido');
    const folio = document.getElementById('detallePagoFolio');
    
    contenido.innerHTML = `<div style="text-align: center; padding: 40px;"><i class="fas fa-spinner fa-spin" style="font-size: 32px; color: var(--color-primary);"></i><p style="margin-top: 15px;">Cargando...</p></div>`;
    folio.textContent = '-';
    modal.style.display = 'flex';
    document.body.style.overflow = 'hidden';
    
    fetch(`/rh/pagos-api/${id}`, {
        headers: {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(r => r.json())
    .then(data => {
        if (!data.success) throw new Error(data.message || 'Error');
        
        const n = data.data;
        nominaDetalleActual = n;
        folio.textContent = n.folio;
        
        contenido.innerHTML = `
            <div style="background: #f8f9fa; padding: 15px; border-radius: 6px; margin-bottom: 20px; border-left: 4px solid var(--color-primary);">
                <h4 style="margin: 0 0 12px 0; color: var(--color-primary); font-size: 15px;"><i class="fas fa-user"></i> Información</h4>
                <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 10px; font-size: 13px;">
                    <div><strong>Empleado:</strong> ${n.empleado_nombre}</div>
                    <div><strong>Puesto:</strong> ${n.puesto || 'Sin puesto'}</div>
                    <div><strong>Período:</strong> ${n.periodo_tipo}</div>
                    <div><strong>Estatus:</strong> ${getBadgeEstatus(n.estatus)}</div>
                    <div><strong>Inicio:</strong> ${n.periodo_inicio}</div>
                    <div><strong>Fin:</strong> ${n.periodo_fin}</div>
                    <div><strong>Días:</strong> ${n.dias_trabajados}</div>
                    <div><strong>Sueldo diario:</strong> $${n.sueldo_diario}</div>
                    ${n.fecha_pago ? `<div><strong>Fecha de pago:</strong> ${n.fecha_pago}</div>` : ''}
                </div>
            </div>
            
            <div style="margin-bottom: 20px;">
                <h4 style="color: #28a745; font-size: 15px; margin-bottom: 10px; padding-bottom: 5px; border-bottom: 2px solid #28a745;"><i class="fas fa-plus-circle"></i> Percepciones</h4>
                <table style="width: 100%; border-collapse: collapse; font-size: 13px;">
                    <tr><td style="padding: 8px; border: 1px solid #dee2e6;">Sueldo Base</td><td style="padding: 8px; border: 1px solid #dee2e6; text-align: right;">$${n.sueldo_base}</td></tr>
                    <tr style="background: #f8f9fa;"><td style="padding: 8px; border: 1px solid #dee2e6;">Bono Asistencia</td><td style="padding: 8px; border: 1px solid #dee2e6; text-align: right;">$${n.bono_asistencia}</td></tr>
                    <tr><td style="padding: 8px; border: 1px solid #dee2e6;">Bono Productividad</td><td style="padding: 8px; border: 1px solid #dee2e6; text-align: right;">$${n.bono_productividad}</td></tr>
                    <tr style="background: #f8f9fa;"><td style="padding: 8px; border: 1px solid #dee2e6;">Bono Administrativo</td><td style="padding: 8px; border: 1px solid #dee2e6; text-align: right;">$${n.bono_administrativo}</td></tr>
                    <tr style="background: #d4edda; font-weight: bold;"><td style="padding: 10px; border: 1px solid #dee2e6;">Total Percepciones</td><td style="padding: 10px; border: 1px solid #dee2e6; text-align: right; color: #28a745;">$${n.total_percepciones}</td></tr>
                </table>
            </div>
            
            <div style="margin-bottom: 20px;">
                <h4 style="color: #dc3545; font-size: 15px; margin-bottom: 10px; padding-bottom: 5px; border-bottom: 2px solid #dc3545;"><i class="fas fa-minus-circle"></i> Deducciones</h4>
                <table style="width: 100%; border-collapse: collapse; font-size: 13px;">
                    <tr><td style="padding: 8px; border: 1px solid #dee2e6;">ISR</td><td style="padding: 8px; border: 1px solid #dee2e6; text-align: right;">-$${n.isr}</td></tr>
                    <tr style="background: #f8f9fa;"><td style="padding: 8px; border: 1px solid #dee2e6;">IMSS</td><td style="padding: 8px; border: 1px solid #dee2e6; text-align: right;">-$${n.imss}</td></tr>
                    <tr><td style="padding: 8px; border: 1px solid #dee2e6;">INFONAVIT</td><td style="padding: 8px; border: 1px solid #dee2e6; text-align: right;">-$${n.infonavit}</td></tr>
                    <tr style="background: #f8f9fa;"><td style="padding: 8px; border: 1px solid #dee2e6;">Pensión Alimenticia</td><td style="padding: 8px; border: 1px solid #dee2e6; text-align: right;">-$${n.pension_alimenticia}</td></tr>
                    <tr><td style="padding: 8px; border: 1px solid #dee2e6;">FONACOT</td><td style="padding: 8px; border: 1px solid #dee2e6; text-align: right;">-$${n.fonacot}</td></tr>
                    <tr style="background: #f8d7da; font-weight: bold;"><td style="padding: 10px; border: 1px solid #dee2e6;">Total Deducciones</td><td style="padding: 10px; border: 1px solid #dee2e6; text-align: right; color: #dc3545;">-$${n.total_deducciones}</td></tr>
                </table>
            </div>
            
            <div style="background: linear-gradient(135deg, var(--color-primary) 0%, #1e5fd8 100%); padding: 20px; border-radius: 6px; text-align: center; color: white;">
                <div style="font-size: 14px; margin-bottom: 5px; opacity: 0.9;">NETO A PAGAR</div>
                <div style="font-size: 32px; font-weight: bold;">$${n.neto_pagar}</div>
            </div>
        `;
    })
    .catch(error => {
        contenido.innerHTML = `<div style="text-align: center; padding: 40px; color: #dc3545;">
            <i class="fas fa-exclamation-triangle" style="font-size: 48px; margin-bottom: 15px;"></i>
            <h4>Error al cargar</h4>
            <p>${error.message}</p>
        </div>`;
    });
}

function getBadgeEstatus(estatus) {
    const badges = {
        'Pagada': '<span style="background:#28a745; color:white; padding:3px 10px; border-radius:3px; font-size:12px;">Pagada</span>',
        'Calculada': '<span style="background:#ffc107; color:#212529; padding:3px 10px; border-radius:3px; font-size:12px;">Calculada</span>',
        'Pendiente': '<span style="background:#17a2b8; color:white; padding:3px 10px; border-radius:3px; font-size:12px;">Pendiente</span>',
        'Cancelada': '<span style="background:#dc3545; color:white; padding:3px 10px; border-radius:3px; font-size:12px;">Cancelada</span>',
    };
    return badges[estatus] || badges['Pendiente'];
}

function cerrarModalDetallePago() {
    document.getElementById('modalDetallePago').style.display = 'none';
    document.body.style.overflow = 'auto';
    nominaDetalleActual = null;
}

function descargarPDFDesdeDetalle() {
    if (nominaDetalleActual) {
        window.open(`/rh/pagos-api/${nominaDetalleActual.id}/pdf`, '_blank');
    }
}

// ════════════════════════════════════════════════════════════════
// EDITAR
// ════════════════════════════════════════════════════════════════
function editarPago(id) {
    fetch(`/rh/pagos-api/${id}`, {
        headers: {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(r => r.json())
    .then(data => {
        if (!data.success) throw new Error(data.message);
        
        const n = data.data;
        modoEdicion = true;
        
        document.getElementById('modalPagoTitulo').textContent = 'Editar Pago de Nómina';
        document.getElementById('pago_id').value = n.id;
        document.getElementById('empleado_id').value = n.empleado_id;
        document.getElementById('periodo_tipo').value = n.periodo_tipo;
        document.getElementById('dias_trabajados').value = n.dias_trabajados;
        document.getElementById('periodo_inicio').value = n.periodo_inicio_raw || n.periodo_inicio;
        document.getElementById('periodo_fin').value = n.periodo_fin_raw || n.periodo_fin;
        document.getElementById('sueldo_diario').value = n.sueldo_diario_raw || n.sueldo_diario;
        document.getElementById('neto_pagar').value = n.neto_pagar_raw || n.neto_pagar;
        document.getElementById('estatus').value = n.estatus;
        document.getElementById('fecha_pago').value = n.fecha_pago_raw || '';
        document.getElementById('observaciones').value = n.observaciones || '';
        
        document.getElementById('modalPagoNomina').style.display = 'flex';
        document.body.style.overflow = 'hidden';
    })
    .catch(error => {
        alert('❌ Error al cargar: ' + error.message);
    });
}

// ════════════════════════════════════════════════════════════════
// ELIMINAR
// ════════════════════════════════════════════════════════════════
function eliminarPago(id) {
    if (!confirm('¿Estás seguro de eliminar este pago de nómina?\nEsta acción no se puede deshacer.')) return;
    
    fetch(`/rh/pagos-api/${id}`, {
        method: 'DELETE',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'Accept': 'application/json',
            'Content-Type': 'application/json'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('✅ ' + data.message);
            location.reload();
        } else {
            alert('❌ Error: ' + data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('❌ Error al eliminar: ' + error.message);
    });
}

// ════════════════════════════════════════════════════════════════
// PDF DIRECTO
// ════════════════════════════════════════════════════════════════
function generarPDFPago(id) {
    window.open(`/rh/pagos-api/${id}/pdf`, '_blank');
}

// ════════════════════════════════════════════════════════════════
// CERRAR MODALES CON ESC
// ════════════════════════════════════════════════════════════════
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        cerrarModalPagoNomina();
        cerrarModalDetallePago();
        cerrarColumnSelector();
    }
});

// Click fuera para cerrar modales
document.getElementById('modalPagoNomina')?.addEventListener('click', function(e) {
    if (e.target === this) cerrarModalPagoNomina();
});

document.getElementById('modalDetallePago')?.addEventListener('click', function(e) {
    if (e.target === this) cerrarModalDetallePago();
});
</script>
@endsection