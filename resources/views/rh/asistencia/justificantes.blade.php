@extends('layouts.navigation')

@section('content')
<div class="min-h-screen bg-gray-50 text-gray-800">
    <section class="content container-fluid py-3">
        <div class="semaforo card mt-2">
            <div class="semaforo card-header" style="background-color: #f4f6f9; border-bottom: 2px solid var(--color-primary); padding: 15px 20px;">
                <h2 style="color: var(--color-primary); font-weight: bold; margin: 0; font-size: 24px; text-align: center;">
                    Justificaciones y Permisos
                </h2>
            </div>

            <div class="card-body p-4">
                <!-- Barra de herramientas -->
                <div style="display: flex; justify-content: space-between; align-items: center; gap: 10px; margin-bottom: 15px; flex-wrap: wrap;">
                    <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;" id="grupoAgrupacion">
                        <i class="fas fa-layer-group" style="color: var(--color-primary); font-size: 14px; cursor: pointer;" title="Arrastrar columnas para agrupar"></i>
                        <span style="color: #6c757d; font-size: 12px; font-style: italic;" id="textoAgrupar">arrastra una columna aquí para agrupar</span>
                        <div id="grupoColumnas" style="display: flex; gap: 5px; flex-wrap: wrap;"></div>
                    </div>

                    <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                        <div>
                            <button id="btnAgregar"
                                    style="background-color: white; border: 1px solid var(--color-primary); border-radius: 4px; width: 36px; height: 36px; display: flex; align-items: center; justify-content: center; cursor: pointer;"
                                    onclick="abrirModalJustificacion()">
                                <i class="fas fa-plus" style="color: var(--color-primary);"></i>
                            </button>
                        </div>

                        <div>
                            <button id="btnExcel"
                                    style="background-color: white; border: 1px solid var(--color-primary); border-radius: 4px; padding: 8px 12px; cursor: pointer; font-size: 13px; display: flex; align-items: center; gap: 5px; color: var(--color-primary);">
                                <i class="fas fa-file-excel"></i>
                                <span class="hide-mobile">Excel</span>
                            </button>
                        </div>

                        <div style="position: relative;">
                            <button id="btnColumnas"
                                    style="background-color: white; border: 1px solid var(--color-primary); border-radius: 4px; padding: 8px 12px; cursor: pointer; font-size: 13px; display: flex; align-items: center; gap: 5px; color: var(--color-primary);"
                                    onclick="toggleColumnSelector()">
                                <i class="fas fa-columns"></i>
                                <span class="hide-mobile">Columnas</span>
                            </button>

                            <div id="columnSelector" style="display: none; position: absolute; right: 0; top: 40px; background-color: white; border: 1px solid #dee2e6; border-radius: 4px; box-shadow: 0 4px 15px rgba(0,0,0,0.15); z-index: 9999; min-width: 280px; max-height: 350px; overflow-y: auto;">
                                <div style="padding: 10px; border-bottom: 1px solid #dee2e6; background-color: #f8f9fa; display: flex; justify-content: space-between;">
                                    <strong style="color: var(--color-primary); font-size: 13px;">Seleccionar Columnas</strong>
                                    <button onclick="cerrarColumnSelector()" style="border: none; background: none; cursor: pointer; font-size: 16px;">✕</button>
                                </div>
                                <div id="columnasLista" style="padding: 10px;"></div>
                            </div>
                        </div>

                        <div style="position: relative; min-width: 220px;">
                            <i class="fas fa-search" style="position: absolute; left: 10px; top: 50%; transform: translateY(-50%); color: var(--color-primary); font-size: 12px;"></i>
                            <input type="text" id="buscador" placeholder="Buscar por empleado, tipo..." style="width: 100%; padding: 8px 8px 8px 30px; border: 1px solid var(--color-primary); border-radius: 4px; font-size: 13px;">
                        </div>
                    </div>
                </div>

                <!-- Tabla -->
                <div class="table-container" style="border: 1px solid #dee2e6; border-radius: 4px; overflow-x: auto; background-color: white;">
                    <table class="table" id="tablaJustificaciones" style="width: 100%; border-collapse: collapse; font-size: 12px; min-width: 1000px;">
                        <thead style="background-color: var(--color-primary);">
                            <tr>
                                <th style="padding: 12px 8px; border: 1px solid #dee2e6; background-color: var(--color-primary); color: white; text-align: center;" draggable="true" data-columna="folio" data-index="0">Folio</th>
                                <th style="padding: 12px 8px; border: 1px solid #dee2e6; background-color: var(--color-primary); color: white; text-align: center;" draggable="true" data-columna="empleado" data-index="1">Empleado</th>
                                <th style="padding: 12px 8px; border: 1px solid #dee2e6; background-color: var(--color-primary); color: white; text-align: center;" draggable="true" data-columna="tipo" data-index="2">Tipo</th>
                                <th style="padding: 12px 8px; border: 1px solid #dee2e6; background-color: var(--color-primary); color: white; text-align: center;" draggable="true" data-columna="fecha_inicio" data-index="3">Fecha Inicio</th>
                                <th style="padding: 12px 8px; border: 1px solid #dee2e6; background-color: var(--color-primary); color: white; text-align: center;" draggable="true" data-columna="fecha_fin" data-index="4">Fecha Fin</th>
                                <th style="padding: 12px 8px; border: 1px solid #dee2e6; background-color: var(--color-primary); color: white; text-align: center;" draggable="true" data-columna="dias" data-index="5">Días</th>
                                <th style="padding: 12px 8px; border: 1px solid #dee2e6; background-color: var(--color-primary); color: white; text-align: center;" draggable="true" data-columna="estatus" data-index="6">Estatus</th>
                                <th style="padding: 12px 8px; border: 1px solid #dee2e6; background-color: var(--color-primary); color: white; text-align: center;" draggable="true" data-columna="justificante" data-index="7">Justificante</th>
                                <th style="padding: 12px 8px; border: 1px solid #dee2e6; background-color: var(--color-primary); color: white; text-align: center; position: sticky; right: 0; z-index: 35;">Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="tablaBody">
                            @if(isset($justificaciones) && $justificaciones->count() > 0)
                                @forelse($justificaciones as $item)
                                <tr>
                                    <td style="padding: 10px 8px; border: 1px solid #dee2e6; text-align: center;"><strong>{{ $item->folio }}</strong></td>
                                    <td style="padding: 10px 8px; border: 1px solid #dee2e6; text-align: left;">{{ $item->empleado_nombre }}</td>
                                    <td style="padding: 10px 8px; border: 1px solid #dee2e6; text-align: center;">{{ $item->tipo }}</td>
                                    <td style="padding: 10px 8px; border: 1px solid #dee2e6; text-align: center;">{{ \Carbon\Carbon::parse($item->fecha_inicio)->format('d/m/Y') }}</td>
                                    <td style="padding: 10px 8px; border: 1px solid #dee2e6; text-align: center;">{{ \Carbon\Carbon::parse($item->fecha_fin)->format('d/m/Y') }}</td>
                                    <td style="padding: 10px 8px; border: 1px solid #dee2e6; text-align: center;">{{ $item->dias }}</td>
                                    <td style="padding: 10px 8px; border: 1px solid #dee2e6; text-align: center;">
                                        @if($item->estatus == 'Aprobado')
                                            <span style="background-color: #28a745; color: white; padding: 4px 8px; border-radius: 3px;">Aprobado</span>
                                        @elseif($item->estatus == 'Pendiente')
                                            <span style="background-color: #ffc107; color: #212529; padding: 4px 8px; border-radius: 3px;">Pendiente</span>
                                        @else
                                            <span style="background-color: #dc3545; color: white; padding: 4px 8px; border-radius: 3px;">Rechazado</span>
                                        @endif
                                    </td>
                                    <td style="padding: 10px 8px; border: 1px solid #dee2e6; text-align: center;">
                                        @if($item->tiene_justificante)
                                            <i class="fas fa-file-pdf" style="color: #dc3545; font-size: 18px; cursor: pointer;" onclick="verJustificante({{ $item->id }})"></i>
                                        @else
                                            —
                                        @endif
                                    </td>
                                    <td style="padding: 10px 8px; border: 1px solid #dee2e6; position: sticky; right: 0; background-color: white; text-align: center;">
                                        <i class="fas fa-eye" style="color: var(--color-primary); margin: 0 5px; cursor: pointer;" onclick="verDetalle({{ $item->id }})"></i>
                                        <i class="fas fa-edit" style="color: var(--color-primary); margin: 0 5px; cursor: pointer;" onclick="editarRegistro({{ $item->id }})"></i>
                                        <i class="fas fa-trash" style="color: #dc3545; margin: 0 5px; cursor: pointer;" onclick="eliminarRegistro({{ $item->id }})"></i>
                                        <i class="fas fa-print" style="color: var(--color-primary); margin: 0 5px; cursor: pointer;" onclick="imprimirRegistro({{ $item->id }})"></i>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="9" style="text-align: center; padding: 40px;">No hay registros de justificaciones y permisos</td>
                                </tr>
                                @endforelse
                            @else
                                <tr>
                                    <td colspan="9" style="text-align: center; padding: 40px;">No hay registros de justificaciones y permisos</td>
                                </tr>
                            @endif
                        </tbody>
                    </table>
                </div>

                <!-- Paginación -->
                @if(isset($justificaciones) && method_exists($justificaciones, 'links'))
                <div style="margin-top: 15px;">
                    {{ $justificaciones->withQueryString()->links() }}
                </div>
                @endif
            </div>
        </div>
    </section>
</div>

<!-- MODAL NUEVA JUSTIFICACIÓN -->
<div id="modalJustificacion" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.5); z-index: 100000; align-items: center; justify-content: center;">
    <div style="background-color: white; border-radius: 8px; width: 95%; max-width: 700px; max-height: 90vh; overflow-y: auto;">
        <div style="background: var(--color-primary); padding: 15px 20px; display: flex; justify-content: space-between;">
            <h3 style="color: white; margin: 0;">Nueva Justificación / Permiso</h3>
            <button onclick="cerrarModalJustificacion()" style="background: none; border: none; color: white; font-size: 20px;">✕</button>
        </div>
        <div style="padding: 20px;">
            <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 15px;">
                <div>
                    <label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 5px;">Folio</label>
                    <input type="text" id="nuevoFolio" style="width: 100%; padding: 8px; background: #e9ecef;" readonly>
                </div>
                <div>
                    <label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 5px;">Tipo *</label>
                    <select id="nuevoTipo" style="width: 100%; padding: 8px;">
                        <option value="">Seleccionar</option>
                        <option value="Permiso Médico">Permiso Médico</option>
                        <option value="Permiso Personal">Permiso Personal</option>
                        <option value="Permiso de Estudios">Permiso de Estudios</option>
                        <option value="Permiso por Luto">Permiso por Luto</option>
                        <option value="Incapacidad">Incapacidad</option>
                        <option value="Justificante de Retardo">Justificante de Retardo</option>
                        <option value="Otro">Otro</option>
                    </select>
                </div>
                <div style="grid-column: span 2;">
                    <label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 5px;">Empleado *</label>
                    <select id="nuevoEmpleado" style="width: 100%; padding: 8px;">
                        <option value="">Seleccionar empleado</option>
                        @foreach($empleados as $emp)
                            <option value="{{ $emp->id }}">{{ $emp->nombre }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 5px;">Fecha Inicio *</label>
                    <input type="date" id="nuevaFechaInicio" style="width: 100%; padding: 8px;">
                </div>
                <div>
                    <label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 5px;">Fecha Fin *</label>
                    <input type="date" id="nuevaFechaFin" style="width: 100%; padding: 8px;">
                </div>
                <div>
                    <label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 5px;">Días</label>
                    <input type="number" id="nuevosDias" style="width: 100%; padding: 8px; background: #e9ecef;" readonly>
                </div>
                <div>
                    <label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 5px;">Estatus</label>
                    <select id="nuevoEstatus" style="width: 100%; padding: 8px;">
                        <option value="Pendiente">Pendiente</option>
                        <option value="Aprobado">Aprobado</option>
                        <option value="Rechazado">Rechazado</option>
                    </select>
                </div>
                <div style="grid-column: span 2;">
                    <label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 5px;">Motivo</label>
                    <textarea id="nuevoMotivo" rows="3" style="width: 100%; padding: 8px;"></textarea>
                </div>
                <div style="grid-column: span 2;">
                    <label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 5px;">Justificante</label>
                    <input type="file" id="nuevoJustificante" accept=".pdf,.jpg,.jpeg,.png">
                </div>
            </div>
            <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px;">
                <button onclick="cerrarModalJustificacion()" style="padding: 8px 20px; background: white; border: 1px solid #ced4da; cursor: pointer;">Cancelar</button>
                <button onclick="guardarJustificacion()" style="padding: 8px 20px; background: var(--color-primary); color: white; border: none; cursor: pointer;">Guardar</button>
            </div>
        </div>
    </div>
</div>

<!-- MODAL VER DETALLE -->
<div id="modalVerJustificacion" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.5); z-index: 100000; align-items: center; justify-content: center;">
    <div style="background-color: white; border-radius: 8px; width: 95%; max-width: 600px;">
        <div style="background: var(--color-primary); padding: 15px 20px; display: flex; justify-content: space-between;">
            <h3 style="color: white; margin: 0;">Detalle de Justificación/Permiso</h3>
            <button onclick="cerrarModalVer()" style="background: none; border: none; color: white; font-size: 20px;">✕</button>
        </div>
        <div style="padding: 20px;" id="detalleContenido"></div>
        <div style="padding: 20px; text-align: right;">
            <button onclick="cerrarModalVer()" style="padding: 8px 20px; background: white; border: 1px solid #ced4da; cursor: pointer;">Cerrar</button>
        </div>
    </div>
</div>

<!-- MODAL EDITAR -->
<div id="modalEditarJustificacion" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.5); z-index: 100000; align-items: center; justify-content: center;">
    <div style="background-color: white; border-radius: 8px; width: 95%; max-width: 700px;">
        <div style="background: var(--color-primary); padding: 15px 20px; display: flex; justify-content: space-between;">
            <h3 style="color: white; margin: 0;">Editar Justificación / Permiso</h3>
            <button onclick="cerrarModalEditar()" style="background: none; border: none; color: white; font-size: 20px;">✕</button>
        </div>
        <div style="padding: 20px;">
            <input type="hidden" id="editId">
            <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 15px;">
                <div><label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 5px;">Folio</label><input type="text" id="editFolio" style="width:100%; padding:8px; background:#e9ecef;" readonly></div>
                <div><label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 5px;">Tipo</label>
                    <select id="editTipo" style="width:100%; padding:8px;">
                        <option value="Permiso Médico">Permiso Médico</option>
                        <option value="Permiso Personal">Permiso Personal</option>
                        <option value="Permiso de Estudios">Permiso de Estudios</option>
                        <option value="Permiso por Luto">Permiso por Luto</option>
                        <option value="Incapacidad">Incapacidad</option>
                        <option value="Justificante de Retardo">Justificante de Retardo</option>
                        <option value="Otro">Otro</option>
                    </select>
                </div>
                <div style="grid-column:span 2"><label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 5px;">Empleado</label>
                    <select id="editEmpleado" style="width:100%; padding:8px;">
                        @foreach($empleados as $emp)
                            <option value="{{ $emp->id }}">{{ $emp->nombre }}</option>
                        @endforeach
                    </select>
                </div>
                <div><label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 5px;">Fecha Inicio</label><input type="date" id="editFechaInicio" style="width:100%; padding:8px;"></div>
                <div><label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 5px;">Fecha Fin</label><input type="date" id="editFechaFin" style="width:100%; padding:8px;"></div>
                <div><label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 5px;">Días</label><input type="number" id="editDias" style="width:100%; padding:8px; background:#e9ecef;" readonly></div>
                <div><label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 5px;">Estatus</label>
                    <select id="editEstatus" style="width:100%; padding:8px;">
                        <option value="Pendiente">Pendiente</option>
                        <option value="Aprobado">Aprobado</option>
                        <option value="Rechazado">Rechazado</option>
                    </select>
                </div>
                <div style="grid-column:span 2"><label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 5px;">Motivo</label><textarea id="editMotivo" rows="3" style="width:100%; padding:8px;"></textarea></div>
            </div>
            <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px;">
                <button onclick="cerrarModalEditar()" style="padding: 8px 20px; background: white; border: 1px solid #ced4da; cursor: pointer;">Cancelar</button>
                <button onclick="actualizarJustificacion()" style="padding: 8px 20px; background: var(--color-primary); color: white; border: none; cursor: pointer;">Actualizar</button>
            </div>
        </div>
    </div>
</div>

<style>
    :root { --color-primary: #083CAE; }
    .table td:last-child i { margin: 0 5px; cursor: pointer; }
    .table td:last-child i:hover { transform: scale(1.2); }
    .table td:last-child i.fa-edit, .table td:last-child i.fa-eye, .table td:last-child i.fa-print { color: var(--color-primary); }
    .table td:last-child i.fa-trash { color: #dc3545; }
    tbody tr:nth-child(even) { background-color: #f8f9fa; }
    tbody tr:hover { background-color: #e8f0fe; }
    tbody tr.grupo-header { background-color: transparent !important; }
    tbody tr.grupo-header:hover { background-color: transparent !important; }
    .table-container { border: 1px solid #dee2e6; border-radius: 4px; overflow-x: auto; background-color: white; }
    .columna-agrupada { display: inline-flex; align-items: center; padding: 4px 12px; background-color: #e8f0fe; border-radius: 4px; color: var(--color-primary); font-size: 11px; border: 1px solid var(--color-primary); margin-right: 5px; }
    .columna-agrupada .remover { margin-left: 5px; cursor: pointer; font-weight: bold; }
</style>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
<meta name="csrf-token" content="{{ csrf_token() }}">

<script>
// ============ ESTADO GLOBAL ============
let empleados = @json($empleados);
let justificacionesData = @json($justificaciones->items());
let columnasOcultas = new Set();
let columnasAgrupadas = [];

const INDICE_MAP = {
    folio: 0, empleado: 1, tipo: 2, fecha_inicio: 3,
    fecha_fin: 4, dias: 5, estatus: 6, justificante: 7
};

const ETIQUETAS_COLUMNAS = {
    folio: 'Folio', empleado: 'Empleado', tipo: 'Tipo',
    fecha_inicio: 'Fecha Inicio', fecha_fin: 'Fecha Fin',
    dias: 'Días', estatus: 'Estatus', justificante: 'Justificante'
};

// ============ UTILIDADES ============

/**
 * Formatea una fecha a dd/mm/yyyy SIN pasar por new Date() cuando ya viene
 * en formato ISO (YYYY-MM-DD...). Así evitamos el desfase de zona horaria.
 */
function formatearFecha(fechaISO) {
    if (!fechaISO) return '';
    // Si ya viene YYYY-MM-DD o YYYY-MM-DDTHH:mm:ss → tomamos solo la parte de fecha
    if (typeof fechaISO === 'string' && /^\d{4}-\d{2}-\d{2}/.test(fechaISO)) {
        const [y, m, d] = fechaISO.slice(0, 10).split('-');
        return `${d}/${m}/${y}`;
    }
    // Fallback: parsear
    const f = new Date(fechaISO);
    if (isNaN(f)) return '';
    return `${String(f.getDate()).padStart(2,'0')}/${String(f.getMonth()+1).padStart(2,'0')}/${f.getFullYear()}`;
}

/**
 * 🔧 FIX TICKET 3:
 * Convierte CUALQUIER fecha que venga del backend a "YYYY-MM-DD",
 * que es el ÚNICO formato que acepta <input type="date">.
 * Acepta: "2024-03-15", "2024-03-15 00:00:00",
 *         "2024-03-15T06:00:00.000000Z", "15/03/2024".
 */
function toInputDate(fecha) {
    if (!fecha) return '';

    // Ya viene en formato correcto
    if (typeof fecha === 'string' && /^\d{4}-\d{2}-\d{2}$/.test(fecha)) {
        return fecha;
    }

    // Viene con hora ("2024-03-15T00:00:00..." o "2024-03-15 00:00:00")
    if (typeof fecha === 'string' && /^\d{4}-\d{2}-\d{2}[T ]/.test(fecha)) {
        return fecha.slice(0, 10);
    }

    // Viene en dd/mm/yyyy
    if (typeof fecha === 'string' && /^\d{2}\/\d{2}\/\d{4}$/.test(fecha)) {
        const [d, m, y] = fecha.split('/');
        return `${y}-${m}-${d}`;
    }

    // Fallback: parsear
    const dt = new Date(fecha);
    if (isNaN(dt)) return '';
    return `${dt.getFullYear()}-${String(dt.getMonth()+1).padStart(2,'0')}-${String(dt.getDate()).padStart(2,'0')}`;
}

function calcularDias(fechaInicio, fechaFin) {
    if (!fechaInicio || !fechaFin) return 0;
    const inicio = new Date(fechaInicio), fin = new Date(fechaFin);
    return Math.ceil(Math.abs(fin - inicio) / (1000*60*60*24)) + 1;
}

function getCSRF() {
    return document.querySelector('meta[name="csrf-token"]').content;
}

// ============ CRUD ============
async function verDetalle(id) {
    try {
        const res = await fetch(`/rh/justificantes/${id}`, {
            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': getCSRF() }
        });
        const r = await res.json();
        const badge = r.estatus === 'Aprobado' ? '<span style="background:#28a745;color:white;padding:4px 8px;border-radius:3px;">Aprobado</span>' :
                     (r.estatus === 'Pendiente' ? '<span style="background:#ffc107;color:#212529;padding:4px 8px;border-radius:3px;">Pendiente</span>' :
                      '<span style="background:#dc3545;color:white;padding:4px 8px;border-radius:3px;">Rechazado</span>');
        document.getElementById('detalleContenido').innerHTML = `
            <div style="margin-bottom: 10px;"><strong>Folio:</strong> ${r.folio}</div>
            <div style="margin-bottom: 10px;"><strong>Empleado:</strong> ${r.empleado_nombre}</div>
            <div style="margin-bottom: 10px;"><strong>Tipo:</strong> ${r.tipo}</div>
            <div style="margin-bottom: 10px;"><strong>Estatus:</strong> ${badge}</div>
            <div style="margin-bottom: 10px;"><strong>Fecha Inicio:</strong> ${formatearFecha(r.fecha_inicio)}</div>
            <div style="margin-bottom: 10px;"><strong>Fecha Fin:</strong> ${formatearFecha(r.fecha_fin)}</div>
            <div style="margin-bottom: 10px;"><strong>Días:</strong> ${r.dias}</div>
            <div style="margin-bottom: 10px;"><strong>Motivo:</strong> ${r.motivo || 'Sin motivo'}</div>
        `;
        document.getElementById('modalVerJustificacion').style.display = 'flex';
    } catch(e) { alert('Error al cargar detalle'); }
}

async function editarRegistro(id) {
    try {
        const res = await fetch(`/rh/justificantes/${id}`, {
            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': getCSRF() }
        });
        if (!res.ok) throw new Error('No se pudo cargar el registro');
        const r = await res.json();

        document.getElementById('editId').value          = r.id;
        document.getElementById('editFolio').value       = r.folio;
        document.getElementById('editTipo').value        = r.tipo;
        // 🔧 FIX TICKET 3: normalizar fechas al formato del input date
        document.getElementById('editFechaInicio').value = toInputDate(r.fecha_inicio);
        document.getElementById('editFechaFin').value    = toInputDate(r.fecha_fin);
        document.getElementById('editDias').value        = r.dias;
        document.getElementById('editEstatus').value     = r.estatus;
        document.getElementById('editMotivo').value      = r.motivo || '';
        document.getElementById('editEmpleado').value    = r.empleado_id;

        document.getElementById('modalEditarJustificacion').style.display = 'flex';

        const calcEdit = () => {
            const i = document.getElementById('editFechaInicio').value;
            const f = document.getElementById('editFechaFin').value;
            if (i && f) document.getElementById('editDias').value = calcularDias(i, f);
        };
        document.getElementById('editFechaInicio').onchange = calcEdit;
        document.getElementById('editFechaFin').onchange    = calcEdit;
    } catch(e) {
        console.error(e);
        alert('Error al cargar el registro: ' + e.message);
    }
}

async function actualizarJustificacion() {
    const id = document.getElementById('editId').value;
    const data = {
        tipo: document.getElementById('editTipo').value,
        empleado_id: document.getElementById('editEmpleado').value,
        empleado_nombre: empleados.find(e => e.id == document.getElementById('editEmpleado').value)?.nombre,
        fecha_inicio: document.getElementById('editFechaInicio').value,
        fecha_fin: document.getElementById('editFechaFin').value,
        estatus: document.getElementById('editEstatus').value,
        motivo: document.getElementById('editMotivo').value
    };
    try {
        const res = await fetch(`/rh/justificantes/${id}`, {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': getCSRF()
            },
            body: JSON.stringify(data)
        });
        const r = await res.json();
        if (r.success) location.reload();
        else alert(r.message || 'Error al actualizar');
    } catch(e) { alert('Error al actualizar: ' + e.message); }
}

async function eliminarRegistro(id) {
    if(confirm('¿Eliminar este registro?')) {
        const res = await fetch(`/rh/justificantes/${id}`, {
            method: 'DELETE',
            headers: { 'X-CSRF-TOKEN': getCSRF() }
        });
        const r = await res.json();
        if(r.success) location.reload();
        else alert(r.message);
    }
}

function imprimirRegistro(id) { window.open(`/rh/justificantes/${id}/print`, '_blank'); }
function verJustificante(id) { window.open(`/rh/justificantes/${id}/justificante`, '_blank'); }

async function guardarJustificacion() {
    const tipo = document.getElementById('nuevoTipo').value;
    const empleadoId = document.getElementById('nuevoEmpleado').value;
    const fechaInicio = document.getElementById('nuevaFechaInicio').value;
    const fechaFin = document.getElementById('nuevaFechaFin').value;
    const estatus = document.getElementById('nuevoEstatus').value;
    const motivo = document.getElementById('nuevoMotivo').value;

    if (!tipo || !empleadoId || !fechaInicio || !fechaFin) {
        alert('Por favor complete todos los campos obligatorios');
        return;
    }

    const emp = empleados.find(e => e.id == empleadoId);
    if (!emp) { alert('Empleado no encontrado'); return; }

    const dias = calcularDias(fechaInicio, fechaFin);

    const formData = new FormData();
    formData.append('tipo', tipo);
    formData.append('empleado_id', empleadoId);
    formData.append('empleado_nombre', emp.nombre);
    formData.append('fecha_inicio', fechaInicio);
    formData.append('fecha_fin', fechaFin);
    formData.append('dias', dias);
    formData.append('estatus', estatus);
    formData.append('motivo', motivo);

    const file = document.getElementById('nuevoJustificante').files[0];
    if (file) formData.append('justificante', file);

    try {
        const response = await fetch('/rh/justificantes', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': getCSRF(),
                'Accept': 'application/json'
            },
            body: formData
        });
        const data = await response.json();
        if (data.success) {
            alert('Justificación guardada exitosamente');
            location.reload();
        } else {
            alert('Error: ' + (data.message || 'Error desconocido'));
        }
    } catch (error) {
        alert('Error al guardar: ' + error.message);
    }
}

function abrirModalJustificacion() {
    const maxFolio = justificacionesData.length > 0
        ? Math.max(...justificacionesData.map(j => parseInt(j.folio.replace('JP-',''))))
        : 1000;
    document.getElementById('nuevoFolio').value = 'JP-' + (maxFolio + 1);
    document.getElementById('nuevoTipo').value = '';
    document.getElementById('nuevoEmpleado').value = '';
    document.getElementById('nuevaFechaInicio').value = '';
    document.getElementById('nuevaFechaFin').value = '';
    document.getElementById('nuevoEstatus').value = 'Pendiente';
    document.getElementById('nuevoMotivo').value = '';
    document.getElementById('nuevosDias').value = '';
    document.getElementById('nuevoJustificante').value = '';
    document.getElementById('modalJustificacion').style.display = 'flex';
}

function cerrarModalJustificacion() { document.getElementById('modalJustificacion').style.display = 'none'; }
function cerrarModalVer() { document.getElementById('modalVerJustificacion').style.display = 'none'; }
function cerrarModalEditar() { document.getElementById('modalEditarJustificacion').style.display = 'none'; }

// ============ VISIBILIDAD DE COLUMNAS ============
function aplicarVisibilidadColumnas() {
    const tbody = document.getElementById('tablaBody');
    const ths = document.querySelectorAll('#tablaJustificaciones thead th');

    Object.keys(INDICE_MAP).forEach(key => {
        const idx = INDICE_MAP[key];
        const oculta = columnasOcultas.has(key);
        if (ths[idx]) ths[idx].style.display = oculta ? 'none' : '';
    });

    tbody.querySelectorAll('tr').forEach(row => {
        if (row.classList.contains('grupo-header')) return;
        if (row.children.length < 9) return;
        Object.keys(INDICE_MAP).forEach(key => {
            const idx = INDICE_MAP[key];
            const celda = row.children[idx];
            if (celda) celda.style.display = columnasOcultas.has(key) ? 'none' : '';
        });
    });
}

// ============ BUSCADOR ============
function aplicarBusqueda(term) {
    document.querySelectorAll('#tablaBody tr').forEach(row => {
        if (row.classList.contains('grupo-header')) {
            row.style.display = '';
            return;
        }
        if (row.children.length < 9) return;
        const text = row.innerText.toLowerCase();
        row.style.display = text.includes(term) ? '' : 'none';
    });
}

// ============ INICIALIZACIÓN ============
document.addEventListener('DOMContentLoaded', function() {

    // ---- Cálculo de días en modal nuevo ----
    const calcNuevo = () => {
        const i = document.getElementById('nuevaFechaInicio').value;
        const f = document.getElementById('nuevaFechaFin').value;
        if(i && f) document.getElementById('nuevosDias').value = calcularDias(i, f);
    };
    document.getElementById('nuevaFechaInicio').onchange = calcNuevo;
    document.getElementById('nuevaFechaFin').onchange = calcNuevo;

    // ============================================================
    // 🔧 FIX 1: OCULTAR / MOSTRAR COLUMNAS
    // ============================================================
    window.toggleColumnSelector = function() {
        const selector = document.getElementById('columnSelector');
        const isOpen = selector.style.display === 'block';
        selector.style.display = isOpen ? 'none' : 'block';

        if (!isOpen) {
            const lista = document.getElementById('columnasLista');
            lista.innerHTML = Object.keys(ETIQUETAS_COLUMNAS).map(key => `
                <div style="padding: 6px 0; display: flex; align-items: center; border-bottom: 1px solid #f0f0f0;">
                    <input type="checkbox" id="chk_${key}"
                           data-columna="${key}"
                           ${columnasOcultas.has(key) ? '' : 'checked'}
                           style="margin-right: 8px; cursor: pointer;">
                    <label for="chk_${key}" style="font-size: 12px; cursor: pointer; flex: 1;">${ETIQUETAS_COLUMNAS[key]}</label>
                </div>
            `).join('');

            lista.querySelectorAll('input[type="checkbox"]').forEach(chk => {
                chk.addEventListener('change', function() {
                    const col = this.dataset.columna;
                    if (this.checked) {
                        columnasOcultas.delete(col);
                    } else {
                        columnasOcultas.add(col);
                    }
                    aplicarVisibilidadColumnas();
                });
            });
        }
    };

    window.cerrarColumnSelector = function() {
        document.getElementById('columnSelector').style.display = 'none';
    };

    document.addEventListener('click', function(e) {
        if (!e.target.closest('#btnColumnas') && !e.target.closest('#columnSelector')) {
            const sel = document.getElementById('columnSelector');
            if (sel) sel.style.display = 'none';
        }
    });

    // ============================================================
    // 🔧 FIX 2: EXPORTAR A EXCEL
    // ============================================================
    document.getElementById('btnExcel')?.addEventListener('click', async function() {
        const btn = this;
        btn.disabled = true;
        const originalHTML = btn.innerHTML;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Generando...';

        try {
            const search = document.getElementById('buscador')?.value || '';
            const url = `/rh/justificantes/export/excel${search ? '?search=' + encodeURIComponent(search) : ''}`;

            const res = await fetch(url, {
                headers: { 'X-CSRF-TOKEN': getCSRF() }
            });

            if (!res.ok) throw new Error('Error al generar Excel');

            const blob = await res.blob();
            const link = document.createElement('a');
            link.href = URL.createObjectURL(blob);
            link.download = `justificaciones_${new Date().toISOString().slice(0,10)}.csv`;
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
            URL.revokeObjectURL(link.href);
        } catch (err) {
            alert('Error al exportar: ' + err.message);
        } finally {
            btn.disabled = false;
            btn.innerHTML = originalHTML;
        }
    });

    // ============================================================
    // 🔧 FIX 3: DRAG & DROP CON AGRUPACIÓN REAL (jerárquica)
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
                chip.innerHTML = `${col.label} <span class="remover" data-col="${col.key}">&times;</span>`;
                chip.querySelector('.remover').addEventListener('click', function() {
                    removerColumna(this.dataset.col);
                });
                container.appendChild(chip);
            });
        }
    }

    function removerColumna(key) {
        columnasAgrupadas = columnasAgrupadas.filter(c => c.key !== key);
        actualizarGrupoColumnas();
        renderizarTablaAgrupada();
    }
    window.removerColumna = removerColumna;

    document.addEventListener('dragstart', (e) => {
        if (e.target.tagName === 'TH' && e.target.draggable) {
            e.dataTransfer.setData('text/plain', e.target.dataset.columna);
            e.dataTransfer.effectAllowed = 'copy';
        }
    });

    const grupoAgrupacion = document.getElementById('grupoAgrupacion');
    if (grupoAgrupacion) {
        grupoAgrupacion.addEventListener('dragover', (e) => {
            e.preventDefault();
            e.dataTransfer.dropEffect = 'copy';
        });
        grupoAgrupacion.addEventListener('drop', (e) => {
            e.preventDefault();
            const key = e.dataTransfer.getData('text/plain');
            if (!key) return;

            if (!columnasAgrupadas.some(c => c.key === key)) {
                columnasAgrupadas.push({ key, label: ETIQUETAS_COLUMNAS[key] || key });
                actualizarGrupoColumnas();
                renderizarTablaAgrupada();
            }
        });
    }

    /**
     * 🎯 AGRUPACIÓN REAL JERÁRQUICA
     */
    function renderizarTablaAgrupada() {
        const tbody = document.getElementById('tablaBody');

        // Si no hay agrupación → restaurar orden original
        if (columnasAgrupadas.length === 0) {
            tbody.querySelectorAll('tr.grupo-header').forEach(tr => tr.remove());
            if (window.__filasOriginales) {
                tbody.innerHTML = '';
                window.__filasOriginales.forEach(tr => {
                    tr.style.display = '';
                    tbody.appendChild(tr);
                });
            } else {
                tbody.querySelectorAll('tr').forEach(tr => {
                    tr.style.display = '';
                });
            }
            aplicarVisibilidadColumnas();
            return;
        }

        if (!window.__filasOriginales) {
            window.__filasOriginales = Array.from(tbody.querySelectorAll('tr'))
                .filter(tr => !tr.classList.contains('grupo-header') && tr.children.length >= 9);
        }

        let filas = window.__filasOriginales.map(tr => tr.cloneNode(true));

        filas.sort((a, b) => {
            for (const col of columnasAgrupadas) {
                const idx = INDICE_MAP[col.key];
                const va = a.children[idx]?.innerText.trim().toLowerCase() || '';
                const vb = b.children[idx]?.innerText.trim().toLowerCase() || '';
                if (va < vb) return -1;
                if (va > vb) return 1;
            }
            return 0;
        });

        const fragment = document.createDocumentFragment();
        let nivelAnterior = [];
        let filasDelGrupo = [];

        const flushGrupo = () => {
            if (filasDelGrupo.length === 0) return;

            for (let nivel = 0; nivel < nivelAnterior.length; nivel++) {
                const col = columnasAgrupadas[nivel];
                const valor = nivelAnterior[nivel];
                const header = document.createElement('tr');
                header.className = 'grupo-header';
                header.dataset.nivel = nivel;
                header.dataset.valor = valor;

                const td = document.createElement('td');
                td.colSpan = 9;
                td.style.cssText = `
                    padding: 10px 12px;
                    background-color: ${nivel === 0 ? '#dbe5f9' : '#eef3fc'};
                    font-weight: 600;
                    color: var(--color-primary);
                    border: 1px solid #dee2e6;
                    font-size: 12px;
                    cursor: pointer;
                    user-select: none;
                `;
                td.innerHTML = `
                    <i class="fas fa-chevron-down" style="margin-right: 6px; font-size: 10px;"></i>
                    <strong>${col.label}:</strong> ${valor || '(vacío)'}
                    <span style="margin-left: 10px; color: #6c757d; font-weight: normal; font-size: 11px;">
                        (${filasDelGrupo.length} registro${filasDelGrupo.length === 1 ? '' : 's'})
                    </span>
                `;

                header.appendChild(td);
                fragment.appendChild(header);
            }

            filasDelGrupo.forEach(tr => {
                tr.style.display = '';
                fragment.appendChild(tr);
            });
            filasDelGrupo = [];
        };

        filas.forEach(fila => {
            const combinacion = columnasAgrupadas.map(col => {
                const idx = INDICE_MAP[col.key];
                return fila.children[idx]?.innerText.trim() || '';
            });

            const cambio = combinacion.some((v, i) => v !== nivelAnterior[i]);

            if (cambio && filasDelGrupo.length > 0) {
                flushGrupo();
            }

            nivelAnterior = combinacion;
            filasDelGrupo.push(fila);
        });

        flushGrupo();

        tbody.innerHTML = '';
        tbody.appendChild(fragment);

        aplicarVisibilidadColumnas();

        const term = document.getElementById('buscador')?.value.toLowerCase() || '';
        if (term) aplicarBusqueda(term);
    }

    window.renderizarTablaAgrupada = renderizarTablaAgrupada;

    // ============================================================
    // BUSCADOR
    // ============================================================
    document.getElementById('buscador')?.addEventListener('input', function(e) {
        aplicarBusqueda(e.target.value.toLowerCase());
    });
});

// ============ CERRAR MODALES CON ESC ============
document.addEventListener('keydown', e => {
    if (e.key === 'Escape') {
        cerrarModalJustificacion();
        cerrarModalVer();
        cerrarModalEditar();
    }
});
</script>
@endsection