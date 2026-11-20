@extends('layouts.navigation')

@section('content')
<div class="min-h-screen bg-gray-50 text-gray-800">
    <section class="content container-fluid py-3">
        <div class="semaforo card mt-2">
            <div class="semaforo card-header" style="background-color: #f4f6f9; border-bottom: 2px solid var(--color-primary); padding: 15px 20px;">
                <h2 style="color: var(--color-primary); font-weight: bold; margin: 0; font-size: 24px; text-align: center;">
                    Registro de Vacaciones
                </h2>
            </div>

            <div class="card-body p-4">
                <!-- Barra de herramientas -->
                <div style="display: flex; justify-content: space-between; align-items: center; gap: 10px; margin-bottom: 15px; flex-wrap: wrap;">
                    <!-- ZONA DE AGRUPACIÓN (drop target) -->
                    <div id="grupoAgrupacion"
                         style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap; min-height: 40px; padding: 6px 10px; border: 2px dashed #ced4da; border-radius: 6px; background-color: #fafbfc; transition: all 0.2s; flex: 1; min-width: 280px;">
                        <i class="fas fa-layer-group" style="color: var(--color-primary); font-size: 14px;" title="Arrastra columnas aquí para agrupar"></i>
                        <span style="color: #6c757d; font-size: 12px; font-style: italic;" id="textoAgrupar">arrastra una columna aquí para agrupar</span>
                        <div id="grupoColumnas" style="display: flex; gap: 5px; flex-wrap: wrap;"></div>
                    </div>
                    
                    <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                        <div>
                            <button id="btnAgregar" 
                                    style="background-color: white; border: 1px solid var(--color-primary); border-radius: 4px; width: 36px; height: 36px; display: flex; align-items: center; justify-content: center; cursor: pointer; color: var(--color-primary); font-size: 16px;" 
                                    title="Agregar registro de vacaciones"
                                    onclick="abrirModalVacaciones()">
                                <i class="fas fa-plus" style="color: var(--color-primary);"></i>
                            </button>
                        </div>

                        <div>
                            <button id="btnExcel" 
                                    style="background-color: white; border: 1px solid var(--color-primary); border-radius: 4px; padding: 8px 12px; cursor: pointer; font-size: 13px; display: flex; align-items: center; gap: 5px; color: var(--color-primary);">
                                <i class="fas fa-file-excel" style="color: var(--color-primary);"></i>
                                <span class="hide-mobile">Excel</span>
                            </button>
                        </div>

                        <div style="position: relative;">
                            <button id="btnColumnas" 
                                    style="background-color: white; border: 1px solid var(--color-primary); border-radius: 4px; padding: 8px 12px; cursor: pointer; font-size: 13px; display: flex; align-items: center; gap: 5px; color: var(--color-primary);"
                                    onclick="toggleColumnSelector(event)">
                                <i class="fas fa-columns" style="color: var(--color-primary);"></i>
                                <span class="hide-mobile">Columnas</span>
                            </button>
                            
                            <div id="columnSelector" style="display: none; position: absolute; right: 0; top: 40px; background-color: white; border: 1px solid #dee2e6; border-radius: 4px; box-shadow: 0 4px 15px rgba(0,0,0,0.15); z-index: 9999; min-width: 250px; max-height: 350px; overflow-y: auto;">
                                <div style="padding: 10px; border-bottom: 1px solid #dee2e6; background-color: #f8f9fa; display: flex; justify-content: space-between; align-items: center;">
                                    <strong style="color: var(--color-primary); font-size: 13px;">Seleccionar Columnas</strong>
                                    <button onclick="cerrarColumnSelector()" style="border: none; background: none; cursor: pointer; font-size: 16px;">✕</button>
                                </div>
                                <div id="columnasLista" style="padding: 10px;"></div>
                            </div>
                        </div>

                        <div style="position: relative; min-width: 220px;">
                            <i class="fas fa-search" style="position: absolute; left: 10px; top: 50%; transform: translateY(-50%); color: var(--color-primary); font-size: 12px;"></i>
                            <input type="text" id="buscador" placeholder="Buscar por empleado, folio..." style="width: 100%; padding: 8px 8px 8px 30px; border: 1px solid var(--color-primary); border-radius: 4px; font-size: 13px;">
                        </div>
                    </div>
                </div>

                <!-- Tabla de Vacaciones DINÁMICA -->
                <div class="table-container" style="border: 1px solid #dee2e6; border-radius: 4px; overflow-x: auto; background-color: white; width: 100%;">
                    <table class="table" id="tablaVacaciones" style="width: 100%; border-collapse: collapse; font-size: 12px; min-width: 800px;">
                        <thead style="background-color: var(--color-primary);">
                            <tr>
                                <th style="padding: 12px 8px; border: 1px solid #dee2e6; background-color: var(--color-primary); color: white; text-align: center;" draggable="true" data-columna="folio">Folio</th>
                                <th style="padding: 12px 8px; border: 1px solid #dee2e6; background-color: var(--color-primary); color: white; text-align: center;" draggable="true" data-columna="empleado">Empleado</th>
                                <th style="padding: 12px 8px; border: 1px solid #dee2e6; background-color: var(--color-primary); color: white; text-align: center;" draggable="true" data-columna="fecha_inicio">Fecha Inicio</th>
                                <th style="padding: 12px 8px; border: 1px solid #dee2e6; background-color: var(--color-primary); color: white; text-align: center;" draggable="true" data-columna="fecha_fin">Fecha Fin</th>
                                <th style="padding: 12px 8px; border: 1px solid #dee2e6; background-color: var(--color-primary); color: white; text-align: center;" draggable="true" data-columna="dias">Días</th>
                                <th style="padding: 12px 8px; border: 1px solid #dee2e6; background-color: var(--color-primary); color: white; text-align: center;" draggable="true" data-columna="estatus">Estatus</th>
                                <th style="padding: 12px 8px; border: 1px solid #dee2e6; background-color: var(--color-primary); color: white; text-align: center; position: sticky; right: 0; z-index: 35; box-shadow: -2px 0 5px rgba(0,0,0,0.1);">Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="tablaVacacionesBody">
                            @forelse($vacaciones as $vacacion)
                            <tr data-id="{{ $vacacion->id }}">
                                <td style="padding: 10px 8px; border: 1px solid #dee2e6; text-align: center;" data-columna="folio">{{ $vacacion->folio }}</td>
                                <td style="padding: 10px 8px; border: 1px solid #dee2e6; text-align: left;" data-columna="empleado">{{ $vacacion->nombre_empleado }}</td>
                                <td style="padding: 10px 8px; border: 1px solid #dee2e6; text-align: center;" data-columna="fecha_inicio">{{ $vacacion->fecha_inicio->format('d/m/Y') }}</td>
                                <td style="padding: 10px 8px; border: 1px solid #dee2e6; text-align: center;" data-columna="fecha_fin">{{ $vacacion->fecha_fin->format('d/m/Y') }}</td>
                                <td style="padding: 10px 8px; border: 1px solid #dee2e6; text-align: center; font-weight: bold;" data-columna="dias">{{ $vacacion->dias }}</td>
                                <td style="padding: 10px 8px; border: 1px solid #dee2e6; text-align: center;" data-columna="estatus">
                                    @php
                                        $badgeClass = match($vacacion->estatus) {
                                            'Programado' => 'badge-programado',
                                            'En curso' => 'badge-curso',
                                            'Finalizado' => 'badge-finalizado',
                                            'Cancelado' => 'badge-cancelado',
                                            default => 'badge-programado'
                                        };
                                    @endphp
                                    <span class="{{ $badgeClass }}">{{ $vacacion->estatus }}</span>
                                </td>
                                <td style="padding: 10px 8px; border: 1px solid #dee2e6; position: sticky; right: 0; background-color: white; box-shadow: -2px 0 5px rgba(0,0,0,0.1); text-align: center;">
                                    <i class="fas fa-eye" style="color: var(--color-primary); margin: 0 5px; cursor: pointer;" title="Ver registro" onclick="verVacacion({{ $vacacion->id }})"></i>
                                    <i class="fas fa-edit" style="color: var(--color-primary); margin: 0 5px; cursor: pointer;" title="Editar" onclick="editarVacacion({{ $vacacion->id }})"></i>
                                    <i class="fas fa-trash" style="color: #dc3545; margin: 0 5px; cursor: pointer;" title="Eliminar" onclick="eliminarVacacion({{ $vacacion->id }})"></i>
                                    <i class="fas fa-file-pdf" style="color: #dc3545; margin: 0 5px; cursor: pointer;" title="Generar PDF" onclick="generarPDF({{ $vacacion->id }})"></i>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="7" style="text-align: center; padding: 40px;">
                                    <i class="fas fa-info-circle" style="font-size: 48px; color: #ccc;"></i>
                                    <p style="margin-top: 10px;">No hay registros de vacaciones</p>
                                    <button onclick="abrirModalVacaciones()" style="margin-top: 10px; padding: 8px 20px; background-color: var(--color-primary); color: white; border: none; border-radius: 4px; cursor: pointer;">
                                        Registrar primeras vacaciones
                                    </button>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                        <tfoot style="background-color: #e9ecef; font-weight: bold;">
                            <tr>
                                <td colspan="6" style="padding: 12px 8px; border: 1px solid #dee2e6; text-align: right;">Total Registros:</td>
                                <td style="padding: 12px 8px; border: 1px solid #dee2e6; text-align: center; background-color: #e9ecef;" id="totalRegistros">{{ $vacaciones->count() }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </section>
</div>

<!-- MODAL PARA NUEVO/EDITAR VACACIONES -->
<div id="modalVacaciones" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.5); z-index: 100000; align-items: center; justify-content: center;">
    <div style="background-color: white; border-radius: 8px; width: 95%; max-width: 600px; max-height: 90vh; overflow-y: auto; position: relative; animation: slideIn 0.3s ease;">
        <div style="background: var(--color-primary); padding: 15px 20px; border-radius: 8px 8px 0 0; display: flex; justify-content: space-between; align-items: center;">
            <h3 style="color: white; margin: 0; font-size: 18px;" id="modalTitulo">Nuevo Registro de Vacaciones</h3>
            <button onclick="cerrarModalVacaciones()" style="background: none; border: none; color: white; font-size: 20px; cursor: pointer;">✕</button>
        </div>
        <form id="formVacaciones" onsubmit="return false;">
            <div style="padding: 20px;">
                <input type="hidden" id="vacacion_id" name="id">
                <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 15px;">
                    <div style="grid-column: span 2;">
                        <label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 5px;">Empleado *</label>
                        <select id="plantilla_id" name="plantilla_id" required style="width: 100%; padding: 8px; border: 1px solid #ced4da; border-radius: 4px;">
                            <option value="">Seleccionar empleado</option>
                            @foreach($empleados as $empleado)
                            <option value="{{ $empleado->plantilla_id }}">
                                {{ $empleado->nombre_completo }} - {{ $empleado->puesto_nombre ?? 'Sin puesto' }}
                            </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 5px;">Fecha Inicio *</label>
                        <input type="date" id="fecha_inicio" name="fecha_inicio" required style="width: 100%; padding: 8px; border: 1px solid #ced4da; border-radius: 4px;" onchange="calcularDias()">
                    </div>
                    <div>
                        <label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 5px;">Fecha Fin *</label>
                        <input type="date" id="fecha_fin" name="fecha_fin" required style="width: 100%; padding: 8px; border: 1px solid #ced4da; border-radius: 4px;" onchange="calcularDias()">
                    </div>
                    <div>
                        <label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 5px;">Días *</label>
                        <input type="number" id="dias" name="dias" required style="width: 100%; padding: 8px; border: 1px solid #ced4da; border-radius: 4px;" placeholder="0" readonly>
                    </div>
                    <div>
                        <label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 5px;">Estatus *</label>
                        <select id="estatus" name="estatus" required style="width: 100%; padding: 8px; border: 1px solid #ced4da; border-radius: 4px;">
                            <option value="Programado">Programado</option>
                            <option value="En curso">En curso</option>
                            <option value="Finalizado">Finalizado</option>
                            <option value="Cancelado">Cancelado</option>
                        </select>
                    </div>
                    <div style="grid-column: span 2;">
                        <label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 5px;">Observaciones</label>
                        <textarea id="observaciones" name="observaciones" rows="3" style="width: 100%; padding: 8px; border: 1px solid #ced4da; border-radius: 4px;" placeholder="Observaciones..."></textarea>
                    </div>
                </div>
                <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px;">
                    <button type="button" onclick="cerrarModalVacaciones()" style="padding: 8px 20px; border: 1px solid #ced4da; border-radius: 4px; background: white; cursor: pointer;">Cancelar</button>
                    <button type="submit" onclick="guardarVacacion()" style="padding: 8px 20px; border: none; border-radius: 4px; background: var(--color-primary); color: white; cursor: pointer;">Guardar</button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- MODAL PARA VER VACACIONES (SOLO LECTURA) -->
<div id="modalVerVacacion" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.5); z-index: 100001; align-items: center; justify-content: center;">
    <div style="background-color: white; border-radius: 8px; width: 95%; max-width: 560px; max-height: 90vh; overflow-y: auto; position: relative; animation: slideIn 0.3s ease;">
        <div style="background: var(--color-primary); padding: 15px 20px; border-radius: 8px 8px 0 0; display: flex; justify-content: space-between; align-items: center;">
            <h3 style="color: white; margin: 0; font-size: 18px;">Detalle del Registro de Vacaciones</h3>
            <button onclick="cerrarModalVerVacacion()" style="background: none; border: none; color: white; font-size: 20px; cursor: pointer;">✕</button>
        </div>
        <div style="padding: 20px;">
            <div id="verContenido">
                <p style="text-align:center; color:#6c757d;">Cargando...</p>
            </div>
            <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px;">
                <button type="button" onclick="cerrarModalVerVacacion()" style="padding: 8px 20px; border: 1px solid #ced4da; border-radius: 4px; background: white; cursor: pointer;">Cerrar</button>
                <button type="button" id="btnVerPdf" style="padding: 8px 20px; border: none; border-radius: 4px; background: var(--color-primary); color: white; cursor: pointer;">
                    <i class="fas fa-file-pdf"></i> Descargar PDF
                </button>
            </div>
        </div>
    </div>
</div>

<style>
    :root { --color-primary: #083CAE; }
    
    .badge-programado { background-color: #17a2b8; color: white; padding: 4px 8px; border-radius: 3px; font-size: 11px; display: inline-block; min-width: 70px; text-align: center; }
    .badge-curso { background-color: #ffc107; color: #212529; padding: 4px 8px; border-radius: 3px; font-size: 11px; display: inline-block; min-width: 70px; text-align: center; }
    .badge-finalizado { background-color: #28a745; color: white; padding: 4px 8px; border-radius: 3px; font-size: 11px; display: inline-block; min-width: 70px; text-align: center; }
    .badge-cancelado { background-color: #dc3545; color: white; padding: 4px 8px; border-radius: 3px; font-size: 11px; display: inline-block; min-width: 70px; text-align: center; }
    
    .table-container { border: 1px solid #dee2e6; border-radius: 4px; overflow-x: auto; background-color: white; width: 100%; box-shadow: 0 2px 4px rgba(0,0,0,0.05); }
    .table { width: 100%; border-collapse: collapse; font-size: 12px; min-width: 800px; }
    .table th { background-color: var(--color-primary) !important; color: white; padding: 12px 8px; border: 1px solid #dee2e6; font-size: 12px; white-space: nowrap; text-align: center; font-weight: 600; }
    .table td { padding: 10px 8px; border: 1px solid #dee2e6; font-size: 12px; vertical-align: middle; }
    tbody tr:nth-child(even) { background-color: #f8f9fa; }
    tbody tr:hover { background-color: #e8f0fe; }
    
    .table th:last-child, .table td:last-child { position: sticky !important; right: 0 !important; z-index: 35 !important; box-shadow: -2px 0 5px rgba(0,0,0,0.1) !important; }
    .table td:last-child i { margin: 0 5px; font-size: 14px; cursor: pointer; transition: transform 0.2s; }
    .table td:last-child i:hover { transform: scale(1.2); }
    .table td:last-child i.fa-edit, .table td:last-child i.fa-eye { color: var(--color-primary); }
    .table td:last-child i.fa-trash, .table td:last-child i.fa-file-pdf { color: #dc3545; }
    
    [draggable="true"] { cursor: grab; }
    [draggable="true"]:active { cursor: grabbing; }
    [draggable="true"].dragging { opacity: 0.4; }

    /* Zona de agrupación */
    #grupoAgrupacion.drag-over {
        background-color: #e8f0fe !important;
        border-color: var(--color-primary) !important;
        box-shadow: 0 0 0 3px rgba(8,60,174,0.15);
    }
    .columna-agrupada {
        display: inline-flex; align-items: center; padding: 4px 10px;
        background-color: #e8f0fe; border-radius: 4px; color: var(--color-primary);
        font-size: 11px; border: 1px solid var(--color-primary); font-weight: 600;
    }
    .columna-agrupada .remover {
        margin-left: 6px; cursor: pointer; font-size: 12px; font-weight: bold;
        color: var(--color-primary); line-height: 1;
    }
    .columna-agrupada .remover:hover { color: #dc3545; }

    /* Filas de grupo */
    .fila-grupo {
        background-color: #e8f0fe !important; font-weight: 600; cursor: pointer;
    }
    .fila-grupo:hover { background-color: #d6e4fb !important; }
    .fila-grupo td { padding: 8px !important; color: var(--color-primary); }
    .fila-grupo .toggle-icono { display: inline-block; width: 16px; transition: transform 0.2s; }
    .fila-grupo.colapsado .toggle-icono { transform: rotate(-90deg); }
    .fila-grupo .contador { background: var(--color-primary); color: white; padding: 1px 8px; border-radius: 10px; font-size: 10px; margin-left: 8px; }

    #modalVacaciones, #modalVerVacacion { display: none; align-items: center; justify-content: center; }
    @keyframes slideIn { from { opacity: 0; transform: translateY(-50px); } to { opacity: 1; transform: translateY(0); } }

    .detalle-fila { display: flex; padding: 8px 0; border-bottom: 1px solid #f0f0f0; font-size: 13px; }
    .detalle-fila:last-child { border-bottom: none; }
    .detalle-fila .etiqueta { font-weight: 600; color: var(--color-primary); width: 40%; }
    .detalle-fila .valor { color: #333; width: 60%; }
    
    @media (max-width: 768px) { .hide-mobile { display: none !important; } .table-container { max-height: 500px; } .table td { padding: 8px 4px; font-size: 11px; } }
</style>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

<script>
const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';

/* ============================================================
   ESTADO GLOBAL
   ============================================================ */
let columnasAgrupadas = [];      // array de claves de columnas agrupadas en orden
let gruposColapsados = new Set(); // claves compuestas "col=valor" de grupos colapsados
let filasOriginales = [];        // snapshot de las filas originales para restaurar

const NOMBRES_COLUMNAS = {
    folio: 'Folio',
    empleado: 'Empleado',
    fecha_inicio: 'Fecha Inicio',
    fecha_fin: 'Fecha Fin',
    dias: 'Días',
    estatus: 'Estatus'
};

/* ============================================================
   SELECTOR DE COLUMNAS (ocultar/mostrar)
   ============================================================ */
const COLUMNAS_DISPONIBLES = [
    { key: 'folio',        label: 'Folio' },
    { key: 'empleado',     label: 'Empleado' },
    { key: 'fecha_inicio', label: 'Fecha Inicio' },
    { key: 'fecha_fin',    label: 'Fecha Fin' },
    { key: 'dias',         label: 'Días' },
    { key: 'estatus',      label: 'Estatus' }
];

const columnasOcultas = new Set();

function construirListaColumnas() {
    const cont = document.getElementById('columnasLista');
    if (!cont) return;
    cont.innerHTML = '';

    COLUMNAS_DISPONIBLES.forEach(col => {
        const visible = !columnasOcultas.has(col.key);
        const item = document.createElement('label');
        item.style.cssText = 'display:flex; align-items:center; gap:8px; padding:6px 4px; cursor:pointer; font-size:13px; border-radius:4px;';
        item.innerHTML = `
            <input type="checkbox" ${visible ? 'checked' : ''} data-col="${col.key}" style="cursor:pointer;">
            <span>${col.label}</span>
        `;
        item.querySelector('input').addEventListener('change', (e) => {
            const key = e.target.dataset.col;
            if (e.target.checked) columnasOcultas.delete(key);
            else columnasOcultas.add(key);
            aplicarVisibilidadColumnas();
            guardarPreferenciasColumnas();
        });
        cont.appendChild(item);
    });

    const reset = document.createElement('button');
    reset.textContent = 'Mostrar todas';
    reset.style.cssText = 'margin-top:8px; width:100%; padding:6px; border:1px solid var(--color-primary); background:white; color:var(--color-primary); border-radius:4px; cursor:pointer; font-size:12px;';
    reset.addEventListener('click', () => {
        columnasOcultas.clear();
        construirListaColumnas();
        aplicarVisibilidadColumnas();
        guardarPreferenciasColumnas();
    });
    cont.appendChild(reset);
}

function aplicarVisibilidadColumnas() {
    document.querySelectorAll('#tablaVacaciones thead th[data-columna]').forEach(th => {
        th.style.display = columnasOcultas.has(th.dataset.columna) ? 'none' : '';
    });
    document.querySelectorAll('#tablaVacacionesBody td[data-columna]').forEach(td => {
        td.style.display = columnasOcultas.has(td.dataset.columna) ? 'none' : '';
    });
}

function guardarPreferenciasColumnas() {
    try { localStorage.setItem('vacaciones_columnas_ocultas', JSON.stringify([...columnasOcultas])); } catch (e) {}
}

function cargarPreferenciasColumnas() {
    try {
        const saved = localStorage.getItem('vacaciones_columnas_ocultas');
        if (saved) JSON.parse(saved).forEach(k => columnasOcultas.add(k));
    } catch (e) {}
    aplicarVisibilidadColumnas();
}

function toggleColumnSelector(ev) {
    if (ev) ev.stopPropagation();
    const sel = document.getElementById('columnSelector');
    if (!sel) return;
    sel.style.display = (sel.style.display === 'none' || !sel.style.display) ? 'block' : 'none';
}

function cerrarColumnSelector() {
    const sel = document.getElementById('columnSelector');
    if (sel) sel.style.display = 'none';
}

document.addEventListener('click', function(e) {
    const sel = document.getElementById('columnSelector');
    const btn = document.getElementById('btnColumnas');
    if (!sel) return;
    if (sel.style.display === 'block' && !sel.contains(e.target) && !btn.contains(e.target)) {
        sel.style.display = 'none';
    }
});

/* ============================================================
   DRAG & DROP DE COLUMNAS PARA AGRUPAR
   ============================================================ */
function inicializarDragDrop() {
    const headers = document.querySelectorAll('#tablaVacaciones thead th[data-columna]');
    const zona = document.getElementById('grupoAgrupacion');

    headers.forEach(th => {
        th.addEventListener('dragstart', (e) => {
            e.dataTransfer.setData('text/plain', th.dataset.columna);
            e.dataTransfer.effectAllowed = 'copy';
            th.classList.add('dragging');
        });
        th.addEventListener('dragend', () => th.classList.remove('dragging'));
    });

    // La zona es el drop target principal
    zona.addEventListener('dragover', (e) => {
        e.preventDefault();
        e.dataTransfer.dropEffect = 'copy';
        zona.classList.add('drag-over');
    });
    zona.addEventListener('dragleave', (e) => {
        // Solo quitar el estilo si salimos completamente de la zona
        if (!zona.contains(e.relatedTarget)) zona.classList.remove('drag-over');
    });
    zona.addEventListener('drop', (e) => {
        e.preventDefault();
        zona.classList.remove('drag-over');
        const col = e.dataTransfer.getData('text/plain');
        if (col) agregarColumnaAgrupada(col);
    });

    // Soporte: también permitir soltar sobre las píldoras ya existentes (reordenar)
    // Se maneja con el mismo drop del contenedor.
}

function agregarColumnaAgrupada(col) {
    if (!NOMBRES_COLUMNAS[col]) return;
    if (columnasAgrupadas.includes(col)) {
        // Si ya está, no hacer nada (o podríamos permitir reordenar; dejamos simple)
        return;
    }
    columnasAgrupadas.push(col);
    renderizarPildoras();
    aplicarAgrupacion();
    guardarPreferenciasAgrupacion();
}

function quitarColumnaAgrupada(col) {
    columnasAgrupadas = columnasAgrupadas.filter(c => c !== col);
    renderizarPildoras();
    aplicarAgrupacion();
    guardarPreferenciasAgrupacion();
}

function renderizarPildoras() {
    const cont = document.getElementById('grupoColumnas');
    const texto = document.getElementById('textoAgrupar');
    cont.innerHTML = '';

    if (columnasAgrupadas.length === 0) {
        texto.style.display = 'inline';
        return;
    }
    texto.style.display = 'none';

    columnasAgrupadas.forEach(col => {
        const pill = document.createElement('span');
        pill.className = 'columna-agrupada';
        pill.innerHTML = `${NOMBRES_COLUMNAS[col] || col}<span class="remover" title="Quitar agrupación">✕</span>`;
        pill.querySelector('.remover').addEventListener('click', () => quitarColumnaAgrupada(col));
        cont.appendChild(pill);
    });

    // Botón "Limpiar todo"
    if (columnasAgrupadas.length > 0) {
        const limpiar = document.createElement('button');
        limpiar.textContent = 'Limpiar';
        limpiar.style.cssText = 'background:transparent; border:none; color:#dc3545; font-size:11px; cursor:pointer; text-decoration:underline; margin-left:4px;';
        limpiar.addEventListener('click', () => {
            columnasAgrupadas = [];
            renderizarPildoras();
            aplicarAgrupacion();
            guardarPreferenciasAgrupacion();
        });
        cont.appendChild(limpiar);
    }
}

/* ============================================================
   APLICAR AGRUPACIÓN: reconstruye el tbody
   ============================================================ */
function capturarFilasOriginales() {
    const tbody = document.getElementById('tablaVacacionesBody');
    const filas = Array.from(tbody.querySelectorAll('tr[data-id]'));
    filasOriginales = filas.map(tr => {
        const datos = {};
        tr.querySelectorAll('td[data-columna]').forEach(td => {
            datos[td.dataset.columna] = td.textContent.trim();
        });
        return { id: tr.dataset.id, datos, html: tr.outerHTML };
    });
}

function aplicarAgrupacion() {
    const tbody = document.getElementById('tablaVacacionesBody');

    // Sin agrupación → restaurar filas originales
    if (columnasAgrupadas.length === 0) {
        if (filasOriginales.length === 0) capturarFilasOriginales();
        tbody.innerHTML = filasOriginales.map(f => f.html).join('');
        aplicarVisibilidadColumnas();
        actualizarTotal(filasOriginales.length);
        return;
    }

    if (filasOriginales.length === 0) capturarFilasOriginales();

    // Agrupar recursivamente por cada columna en orden
    const grupos = agruparRecursivo(filasOriginales, 0);

    tbody.innerHTML = '';
    renderizarGrupos(tbody, grupos, 0, '');

    aplicarVisibilidadColumnas();
    actualizarTotal(filasOriginales.length);
}

function agruparRecursivo(filas, nivel) {
    if (nivel >= columnasAgrupadas.length) return filas;

    const col = columnasAgrupadas[nivel];
    const mapa = new Map();
    filas.forEach(f => {
        const valor = f.datos[col] || '(vacío)';
        if (!mapa.has(valor)) mapa.set(valor, []);
        mapa.get(valor).push(f);
    });

    return Array.from(mapa.entries())
        .sort((a, b) => String(a[0]).localeCompare(String(b[0])))
        .map(([valor, items]) => ({
            col,
            valor,
            items: nivel + 1 < columnasAgrupadas.length
                ? agruparRecursivo(items, nivel + 1)
                : items
        }));
}

function renderizarGrupos(tbody, grupos, nivel, rutaClave) {
    grupos.forEach(g => {
        const claveGrupo = rutaClave ? `${rutaClave}|${g.col}=${g.valor}` : `${g.col}=${g.valor}`;
        const colapsado = gruposColapsados.has(claveGrupo);
        const totalItems = contarItems(g.items);
        const indent = nivel * 20;

        // Fila de encabezado de grupo
        const trGrupo = document.createElement('tr');
        trGrupo.className = 'fila-grupo' + (colapsado ? ' colapsado' : '');
        trGrupo.dataset.grupoKey = claveGrupo;
        const colspan = document.querySelectorAll('#tablaVacaciones thead th').length;
        trGrupo.innerHTML = `
            <td colspan="${colspan}" style="padding-left:${12 + indent}px !important;">
                <span class="toggle-icono">▼</span>
                <strong>${NOMBRES_COLUMNAS[g.col] || g.col}:</strong> ${escaparHtml(g.valor)}
                <span class="contador">${totalItems}</span>
            </td>
        `;
        trGrupo.addEventListener('click', () => {
            if (gruposColapsados.has(claveGrupo)) gruposColapsados.delete(claveGrupo);
            else gruposColapsados.add(claveGrupo);
            aplicarAgrupacion();
        });
        tbody.appendChild(trGrupo);

        if (colapsado) return;

        // Si hay subgrupos, renderizar recursivo
        if (g.items.length > 0 && g.items[0].col !== undefined) {
            renderizarGrupos(tbody, g.items, nivel + 1, claveGrupo);
        } else {
            // Filas de datos
            g.items.forEach(f => {
                const tr = document.createElement('tr');
                tr.innerHTML = f.html.replace(/^<tr[^>]*>|<\/tr>$/g, '');
                // Aplicar indentación visual al primer td
                const primerTd = tr.querySelector('td');
                if (primerTd) primerTd.style.paddingLeft = (12 + indent + 20) + 'px';
                // Restaurar data-id y listeners
                const idOriginal = f.id;
                tr.dataset.id = idOriginal;
                // Re-enganchar botones de acción (se pierden al reconstruir)
                reengancharAcciones(tr, idOriginal);
                tbody.appendChild(tr);
            });
        }
    });
}

function reengancharAcciones(tr, id) {
    const iconos = tr.querySelectorAll('td:last-child i');
    iconos.forEach(icono => {
        if (icono.classList.contains('fa-eye')) icono.onclick = () => verVacacion(id);
        else if (icono.classList.contains('fa-edit')) icono.onclick = () => editarVacacion(id);
        else if (icono.classList.contains('fa-trash')) icono.onclick = () => eliminarVacacion(id);
        else if (icono.classList.contains('fa-file-pdf')) icono.onclick = () => generarPDF(id);
    });
}

function contarItems(items) {
    let total = 0;
    items.forEach(it => {
        if (it.col !== undefined) total += contarItems(it.items);
        else total += 1;
    });
    return total;
}

function actualizarTotal(n) {
    const el = document.getElementById('totalRegistros');
    if (el) el.textContent = n;
}

function escaparHtml(str) {
    return String(str).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
}

/* ============================================================
   PERSISTENCIA DE AGRUPACIÓN
   ============================================================ */
function guardarPreferenciasAgrupacion() {
    try { localStorage.setItem('vacaciones_agrupacion', JSON.stringify(columnasAgrupadas)); } catch (e) {}
}
function cargarPreferenciasAgrupacion() {
    try {
        const saved = localStorage.getItem('vacaciones_agrupacion');
        if (saved) columnasAgrupadas = JSON.parse(saved) || [];
    } catch (e) { columnasAgrupadas = []; }
    renderizarPildoras();
    if (columnasAgrupadas.length > 0) aplicarAgrupacion();
}

/* ============================================================
   CRUD + PDF + BÚSQUEDA + EXCEL
   ============================================================ */
function calcularDias() {
    const inicio = document.getElementById('fecha_inicio').value;
    const fin = document.getElementById('fecha_fin').value;
    if (inicio && fin) {
        const diff = Math.abs(new Date(fin) - new Date(inicio));
        document.getElementById('dias').value = Math.ceil(diff / (1000 * 60 * 60 * 24)) + 1;
    }
}

function abrirModalVacaciones(id = null) {
    const modal = document.getElementById('modalVacaciones');
    const titulo = document.getElementById('modalTitulo');
    if (id) { titulo.textContent = 'Editar Registro de Vacaciones'; cargarVacacion(id); }
    else {
        titulo.textContent = 'Nuevo Registro de Vacaciones';
        document.getElementById('formVacaciones').reset();
        document.getElementById('vacacion_id').value = '';
        document.getElementById('dias').value = '';
    }
    modal.style.display = 'flex';
    document.body.style.overflow = 'hidden';
}

function cerrarModalVacaciones() {
    document.getElementById('modalVacaciones').style.display = 'none';
    document.body.style.overflow = 'auto';
}

async function guardarVacacion() {
    const id = document.getElementById('vacacion_id').value;
    const url = id ? `/rh/vacaciones/${id}` : '/rh/vacaciones';
    const method = id ? 'PUT' : 'POST';
    const formData = {
        plantilla_id: document.getElementById('plantilla_id').value,
        fecha_inicio: document.getElementById('fecha_inicio').value,
        fecha_fin: document.getElementById('fecha_fin').value,
        dias: document.getElementById('dias').value,
        estatus: document.getElementById('estatus').value,
        observaciones: document.getElementById('observaciones').value
    };
    if (!formData.plantilla_id) return alert('Por favor seleccione un empleado');
    if (!formData.fecha_inicio || !formData.fecha_fin) return alert('Por favor seleccione las fechas');
    try {
        const response = await fetch(url, {
            method, headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
            body: JSON.stringify(formData)
        });
        const data = await response.json();
        if (data.success) { alert(data.message); cerrarModalVacaciones(); location.reload(); }
        else alert('Error: ' + data.message);
    } catch (error) { console.error(error); alert('Error al guardar el registro'); }
}

async function cargarVacacion(id) {
    try {
        const response = await fetch(`/rh/vacaciones/${id}`, { headers: { 'Accept': 'application/json' } });
        const v = await response.json();
        document.getElementById('vacacion_id').value = v.id;
        document.getElementById('plantilla_id').value = v.plantilla_id;
        document.getElementById('fecha_inicio').value = v.fecha_inicio.split('T')[0];
        document.getElementById('fecha_fin').value = v.fecha_fin.split('T')[0];
        document.getElementById('dias').value = v.dias;
        document.getElementById('estatus').value = v.estatus;
        document.getElementById('observaciones').value = v.observaciones || '';
    } catch (error) { console.error(error); alert('Error al cargar los datos'); }
}

async function verVacacion(id) {
    const modal = document.getElementById('modalVerVacacion');
    const contenedor = document.getElementById('verContenido');
    contenedor.innerHTML = '<p style="text-align:center; color:#6c757d;">Cargando...</p>';
    modal.style.display = 'flex';
    document.body.style.overflow = 'hidden';
    try {
        const response = await fetch(`/rh/vacaciones/${id}`, { headers: { 'Accept': 'application/json' } });
        if (!response.ok) throw new Error('No se pudo obtener el registro');
        const v = await response.json();
        const formatoFecha = (f) => !f ? '-' : new Date(f).toLocaleDateString('es-MX', { day: '2-digit', month: '2-digit', year: 'numeric' });
        const nombreEmpleado = v.nombre_empleado || v.empleado?.nombre_completo || v.empleado?.nombre || 'N/D';
        const estatusClass = { 'Programado':'badge-programado','En curso':'badge-curso','Finalizado':'badge-finalizado','Cancelado':'badge-cancelado' }[v.estatus] || 'badge-programado';
        contenedor.innerHTML = `
            <div class="detalle-fila"><span class="etiqueta">Folio:</span><span class="valor">${v.folio ?? '-'}</span></div>
            <div class="detalle-fila"><span class="etiqueta">Empleado:</span><span class="valor">${nombreEmpleado}</span></div>
            <div class="detalle-fila"><span class="etiqueta">Fecha Inicio:</span><span class="valor">${formatoFecha(v.fecha_inicio)}</span></div>
            <div class="detalle-fila"><span class="etiqueta">Fecha Fin:</span><span class="valor">${formatoFecha(v.fecha_fin)}</span></div>
            <div class="detalle-fila"><span class="etiqueta">Días:</span><span class="valor"><strong>${v.dias ?? '-'}</strong></span></div>
            <div class="detalle-fila"><span class="etiqueta">Estatus:</span><span class="valor"><span class="${estatusClass}">${v.estatus ?? '-'}</span></span></div>
            <div class="detalle-fila"><span class="etiqueta">Observaciones:</span><span class="valor">${v.observaciones ?? 'Sin observaciones'}</span></div>
            <div class="detalle-fila"><span class="etiqueta">Fecha de Registro:</span><span class="valor">${v.created_at ? new Date(v.created_at).toLocaleString('es-MX') : '-'}</span></div>
        `;
        document.getElementById('btnVerPdf').onclick = () => generarPDF(v.id);
    } catch (error) {
        console.error(error);
        contenedor.innerHTML = '<p style="text-align:center; color:#dc3545;">Error al cargar el registro.</p>';
    }
}

function cerrarModalVerVacacion() {
    document.getElementById('modalVerVacacion').style.display = 'none';
    document.body.style.overflow = 'auto';
}

function editarVacacion(id) { abrirModalVacaciones(id); }

async function eliminarVacacion(id) {
    if (!confirm('¿Está seguro de eliminar este registro de vacaciones?')) return;
    try {
        const response = await fetch(`/rh/vacaciones/${id}`, {
            method: 'DELETE', headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' }
        });
        const data = await response.json();
        if (data.success) { alert(data.message); location.reload(); }
        else alert('Error: ' + data.message);
    } catch (error) { console.error(error); alert('Error al eliminar el registro'); }
}

function generarPDF(id) { window.open(`/rh/vacaciones/${id}/pdf`, '_blank'); }

document.getElementById('buscador')?.addEventListener('input', function(e) {
    const termino = e.target.value.toLowerCase();
    document.querySelectorAll('#tablaVacacionesBody tr[data-id]').forEach(fila => {
        const texto = fila.innerText.toLowerCase();
        fila.style.display = texto.includes(termino) ? '' : 'none';
    });
});

document.getElementById('btnExcel')?.addEventListener('click', async () => {
    try {
        const response = await fetch('/rh/vacaciones/export/excel');
        if (response.ok) {
            const blob = await response.blob();
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = `vacaciones_${new Date().toISOString().slice(0,10)}.csv`;
            document.body.appendChild(a); a.click(); window.URL.revokeObjectURL(url);
        }
    } catch (error) { console.error(error); alert('Error al exportar'); }
});

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') { cerrarModalVacaciones(); cerrarModalVerVacacion(); cerrarColumnSelector(); }
});
document.getElementById('modalVacaciones')?.addEventListener('click', function(e) { if (e.target === this) cerrarModalVacaciones(); });
document.getElementById('modalVerVacacion')?.addEventListener('click', function(e) { if (e.target === this) cerrarModalVerVacacion(); });

/* ============================================================
   INICIALIZACIÓN
   ============================================================ */
document.addEventListener('DOMContentLoaded', function() {
    construirListaColumnas();
    cargarPreferenciasColumnas();
    capturarFilasOriginales();
    inicializarDragDrop();
    cargarPreferenciasAgrupacion();
});
</script>
@endsection