@extends('layouts.navigation')

@section('content')
<div class="min-h-screen bg-gray-50 text-gray-800">
    <section class="content container-fluid py-3">
        <!-- Lista de Asistencia -->
        <div class="semaforo card mt-2">
            <div class="semaforo card-header" style="background-color: #f4f6f9; border-bottom: 2px solid var(--color-primary); padding: 15px 20px;">
                <h2 style="color: var(--color-primary); font-weight: bold; margin: 0; font-size: 24px; text-align: center;">
                    Lista de Asistencia por Día
                </h2>
            </div>

            <div class="card-body p-4">
                <!-- Barra de herramientas -->
                <div style="display: flex; justify-content: space-between; align-items: center; gap: 10px; margin-bottom: 15px; flex-wrap: wrap;">
                    <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;" id="grupoAgrupacion">
                        <div id="grupoColumnas" style="display: flex; gap: 5px; flex-wrap: wrap;"></div>
                    </div>

                    <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                        <div>
                            <button id="btnExcel"
                                    style="background-color: white; border: 1px solid var(--color-primary); border-radius: 4px; padding: 8px 12px; cursor: pointer; font-size: 13px; display: flex; align-items: center; gap: 5px; color: var(--color-primary);">
                                <i class="fas fa-file-excel"></i>
                            </button>
                        </div>

                        <div style="position: relative;">
                            <button id="btnColumnas"
                                    style="background-color: white; border: 1px solid var(--color-primary); border-radius: 4px; padding: 8px 12px; cursor: pointer; font-size: 13px; display: flex; align-items: center; gap: 5px; color: var(--color-primary);"
                                    onclick="toggleColumnSelector()">
                                <i class="fas fa-columns"></i>
                            </button>

                            <div id="columnSelector" style="display: none; position: absolute; right: 0; top: 40px; background-color: white; border: 1px solid #dee2e6; border-radius: 4px; box-shadow: 0 4px 15px rgba(0,0,0,0.15); z-index: 9999; min-width: 250px; max-height: 350px; overflow-y: auto;">
                                <div style="padding: 10px; border-bottom: 1px solid #dee2e6; background-color: #f8f9fa; display: flex; justify-content: space-between;">
                                    <strong style="color: var(--color-primary); font-size: 13px;">Seleccionar Columnas</strong>
                                    <button onclick="cerrarColumnSelector()" style="border: none; background: none; cursor: pointer; font-size: 16px;">✕</button>
                                </div>
                                <div id="columnasLista" style="padding: 10px;"></div>
                            </div>
                        </div>

                        <div style="position: relative; min-width: 220px;">
                            <i class="fas fa-search" style="position: absolute; left: 10px; top: 50%; transform: translateY(-50%); color: var(--color-primary); font-size: 12px;"></i>
                            <input type="text" id="buscador" placeholder="Buscar por fecha..." style="width: 100%; padding: 8px 8px 8px 30px; border: 1px solid var(--color-primary); border-radius: 4px; font-size: 13px;">
                        </div>
                    </div>
                </div>

                <!-- Tabla -->
                <div class="table-container" style="border: 1px solid #dee2e6; border-radius: 4px; overflow-x: auto; background-color: white; width: 100%;">
                    <table class="table" id="tablaAsistencia" style="width: 100%; border-collapse: collapse; font-size: 12px; min-width: 800px;">
                        <thead style="background-color: var(--color-primary);">
                            <tr>
                                <th data-columna="fecha" style="padding: 12px 8px; border: 1px solid #dee2e6; background-color: var(--color-primary); color: white; text-align: center;">Fecha</th>
                                <th data-columna="resumen" style="padding: 12px 8px; border: 1px solid #dee2e6; background-color: var(--color-primary); color: white; text-align: center;">Resumen</th>
                                <th style="padding: 12px 8px; border: 1px solid #dee2e6; background-color: var(--color-primary); color: white; text-align: center; position: sticky; right: 0; z-index: 35;">Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="tablaBody">
                            @if(isset($listas) && $listas->count() > 0)
                                @foreach($listas as $lista)
                                @php
                                    $fecha = $lista->fecha;
                                    $total = $lista->total_empleados;
                                    $presentes = $lista->presentes;
                                    $retardos = $lista->retardos;
                                    $ausentes = $lista->ausentes;
                                    $fechaFormateada = \Carbon\Carbon::parse($fecha)->format('d/m/Y');
                                    $nombreDia = \Carbon\Carbon::parse($fecha)->locale('es')->translatedFormat('l');
                                @endphp
                                <tr>
                                    <td data-columna="fecha" style="padding: 10px 8px; border: 1px solid #dee2e6; text-align: center;">
                                        <strong>{{ $fechaFormateada }}</strong><br>
                                        <small style="color: #6c757d;">{{ $nombreDia }}</small>
                                    </td>
                                    <td data-columna="resumen" style="padding: 10px 8px; border: 1px solid #dee2e6;">
                                        <div style="display: flex; flex-wrap: wrap; gap: 8px; justify-content: center;">
                                            <span style="background-color: #e9ecef; padding: 2px 8px; border-radius: 3px;">Total: {{ $total }}</span>
                                            <span style="background-color: #d4edda; color: #155724; padding: 2px 8px; border-radius: 3px;">Presentes: {{ $presentes }}</span>
                                            <span style="background-color: #fff3cd; color: #856404; padding: 2px 8px; border-radius: 3px;">Retardos: {{ $retardos }}</span>
                                            <span style="background-color: #f8d7da; color: #721c24; padding: 2px 8px; border-radius: 3px;">Ausentes: {{ $ausentes }}</span>
                                        </div>
                                    </td>
                                    <td style="padding: 10px 8px; border: 1px solid #dee2e6; position: sticky; right: 0; background-color: white; text-align: center;">
                                        <i class="fas fa-eye" style="color: var(--color-primary); margin: 0 5px; cursor: pointer;" onclick="verDetalleDia('{{ $fecha }}')" title="Ver detalle"></i>
                                        <i class="fas fa-file-pdf" style="color: #dc3545; margin: 0 5px; cursor: pointer;" onclick="generarPDFDia('{{ $fecha }}', this)" title="Generar PDF"></i>
                                        <i class="fas fa-file-excel" style="color: #28a745; margin: 0 5px; cursor: pointer;" onclick="generarExcelDia('{{ $fecha }}', this)" title="Generar Excel"></i>
                                    </td>
                                </tr>
                                @endforeach
                            @else
                                <tr>
                                    <td colspan="3" style="text-align: center; padding: 40px;">No hay registros de asistencia</td>
                                </tr>
                            @endif
                        </tbody>
                        <tfoot style="background-color: #f8f9fa;">
                            <tr>
                                <td data-columna="fecha" colspan="2" style="padding: 10px; border: 1px solid #dee2e6; text-align: center; font-weight: bold;" id="totalRegistros">
                                    Total Días: {{ isset($listas) ? $listas->count() : 0 }}
                                </td>
                                <td style="padding: 10px; border: 1px solid #dee2e6; position: sticky; right: 0; background-color: #f8f9fa;"></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <!-- Crear filtro -->
                <div style="margin-top: 15px; display: flex; justify-content: flex-start;">
                    <button id="btnCrearFiltro" style="background: transparent; border: 1px solid var(--color-primary); border-radius: 4px; padding: 8px 25px; cursor: pointer; color: var(--color-primary); font-size: 13px; display: flex; align-items: center; gap: 8px;">
                        <i class="fas fa-filter" style="font-size: 12px;"></i> Crear filtro
                    </button>
                </div>
            </div>
        </div>
    </section>
</div>

<!-- MODAL PARA VER DETALLE DEL DÍA -->
<div id="modalDetalleDia" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.5); z-index: 100000; align-items: center; justify-content: center;">
    <div style="background-color: white; border-radius: 8px; width: 95%; max-width: 1000px; max-height: 90vh; overflow-y: auto;">
        <div style="background: var(--color-primary); padding: 15px 20px; border-radius: 8px 8px 0 0; display: flex; justify-content: space-between;">
            <h3 style="color: white; margin: 0;" id="modalDetalleTitulo">Detalle de Asistencia</h3>
            <button onclick="cerrarModalDetalle()" style="background: none; border: none; color: white; font-size: 20px;">✕</button>
        </div>
        <div style="padding: 20px;">
            <div id="detalleAsistenciaContent"></div>
            <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px;">
                <button onclick="cerrarModalDetalle()" style="padding: 8px 20px; border: 1px solid #ced4da; border-radius: 4px; background: white; cursor: pointer;">Cerrar</button>
                <button id="btnExportarDetallePDF" style="padding: 8px 20px; border: none; border-radius: 4px; background: #dc3545; color: white; cursor: pointer;">
                    <i class="fas fa-file-pdf"></i> PDF
                </button>
                <button id="btnExportarDetalleExcel" style="padding: 8px 20px; border: none; border-radius: 4px; background: #28a745; color: white; cursor: pointer;">
                    <i class="fas fa-file-excel"></i> Excel
                </button>
            </div>
        </div>
    </div>
</div>

<style>
    :root {
        --color-primary: #083CAE;
    }

    .table td:last-child i {
        margin: 0 5px;
        cursor: pointer;
        font-size: 14px;
    }

    .table td:last-child i:hover {
        transform: scale(1.2);
    }

    .table td:last-child i.fa-eye {
        color: var(--color-primary);
    }

    .table td:last-child i.fa-file-pdf {
        color: #dc3545;
    }

    .table td:last-child i.fa-file-excel {
        color: #28a745;
    }

    tbody tr:nth-child(even) {
        background-color: #f8f9fa;
    }

    tbody tr:hover {
        background-color: #e8f0fe;
    }

    .table-container {
        border: 1px solid #dee2e6;
        border-radius: 4px;
        overflow-x: auto;
        background-color: white;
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
        margin-right: 5px;
    }

    .columna-agrupada .remover {
        margin-left: 5px;
        cursor: pointer;
        font-weight: bold;
    }

    .tabla-detalle {
        width: 100%;
        border-collapse: collapse;
        font-size: 12px;
    }

    .tabla-detalle th {
        background-color: #e9ecef;
        padding: 10px 8px;
        border: 1px solid #dee2e6;
        text-align: center;
        font-weight: 600;
    }

    .tabla-detalle td {
        padding: 8px;
        border: 1px solid #dee2e6;
        text-align: center;
        vertical-align: middle;
    }

    .tabla-detalle tr:hover {
        background-color: #f8f9fa;
    }

    .estado-presente {
        color: #28a745;
        font-weight: 600;
    }

    .estado-retardo {
        color: #fd7e14;
        font-weight: 600;
    }

    .estado-ausente {
        color: #dc3545;
        font-weight: 600;
    }

    .estado-justificado {
        color: #17a2b8;
        font-weight: 600;
    }

    .icono-pdf-cargando,
    .icono-excel-cargando {
        opacity: 0.4;
        pointer-events: none;
    }
</style>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
<meta name="csrf-token" content="{{ csrf_token() }}">

<script>
let listas = @json($listas ?? []);
let fechaDetalleActiva = null;

/* ============================================================
   FORMATEO DE FECHAS Y HORAS
   ============================================================ */
function formatearFecha(fechaISO) {
    if (!fechaISO) return '';
    if (/^\d{4}-\d{2}-\d{2}$/.test(fechaISO)) {
        const [y, m, d] = fechaISO.split('-');
        return `${d}/${m}/${y}`;
    }
    const f = new Date(fechaISO);
    if (isNaN(f.getTime())) return fechaISO;
    return `${f.getDate().toString().padStart(2,'0')}/${(f.getMonth()+1).toString().padStart(2,'0')}/${f.getFullYear()}`;
}

/**
 * Formatea la hora a formato 12h (HH:MM AM/PM).
 * Acepta: "08:30", "08:30:00", "2024-01-15 08:30:00", ISO datetime, null.
 */
function formatearHora(hora) {
    if (!hora) return '---';

    const horaStr = String(hora).trim();

    // Caso 1: "HH:MM" o "HH:MM:SS"
    const matchSimple = horaStr.match(/^(\d{1,2}):(\d{2})(?::(\d{2}))?$/);
    if (matchSimple) {
        const h = parseInt(matchSimple[1], 10);
        const m = parseInt(matchSimple[2], 10);
        const periodo = h >= 12 ? 'PM' : 'AM';
        const h12 = h % 12 === 0 ? 12 : h % 12;
        return `${String(h12).padStart(2,'0')}:${String(m).padStart(2,'0')} ${periodo}`;
    }

    // Caso 2: datetime "YYYY-MM-DD HH:MM:SS"
    const matchDatetime = horaStr.match(/^\d{4}-\d{2}-\d{2}[ T](\d{2}):(\d{2})(?::(\d{2}))?/);
    if (matchDatetime) {
        const h = parseInt(matchDatetime[1], 10);
        const m = parseInt(matchDatetime[2], 10);
        const periodo = h >= 12 ? 'PM' : 'AM';
        const h12 = h % 12 === 0 ? 12 : h % 12;
        return `${String(h12).padStart(2,'0')}:${String(m).padStart(2,'0')} ${periodo}`;
    }

    // Caso 3: ISO con "T" y/o "Z"
    const d = new Date(horaStr);
    if (!isNaN(d.getTime())) {
        let h = d.getHours();
        const m = d.getMinutes();
        const periodo = h >= 12 ? 'PM' : 'AM';
        h = h % 12 === 0 ? 12 : h % 12;
        return `${String(h).padStart(2,'0')}:${String(m).padStart(2,'0')} ${periodo}`;
    }

    return horaStr;
}

/* ============================================================
   VER DETALLE DEL DÍA (modal)
   ============================================================ */
async function verDetalleDia(fecha) {
    try {
        const response = await fetch(`/rh/lista/${encodeURIComponent(fecha)}`, {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        });
        const data = await response.json();

        if (data.success) {
            fechaDetalleActiva = data.fecha;

            const fechaFormateada = formatearFecha(data.fecha);
            document.getElementById('modalDetalleTitulo').innerHTML = `Detalle de Asistencia - ${fechaFormateada} (Folio: ${data.folio})`;

            const content = document.getElementById('detalleAsistenciaContent');
            content.innerHTML = `
                <div style="margin-bottom: 15px; padding: 10px; background-color: #f8f9fa; border-radius: 4px;">
                    <strong>Resumen:</strong> Total: ${data.resumen.total} | Presentes: ${data.resumen.presentes} | Retardos: ${data.resumen.retardos} | Ausentes: ${data.resumen.ausentes} | Justificados: ${data.resumen.justificados}
                </div>
                <table class="tabla-detalle">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Empleado</th>
                            <th>Puesto</th>
                            <th>Hora Entrada</th>
                            <th>Hora Salida</th>
                            <th>Estado</th>
                            <th>Observaciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${data.detalles.map((d, idx) => `
                            <tr>
                                <td>${idx + 1}</td>
                                <td><strong>${d.empleado_nombre}</strong></td>
                                <td>${d.puesto || 'N/A'}</td>
                                <td>${formatearHora(d.hora_entrada)}</td>
                                <td>${formatearHora(d.hora_salida)}</td>
                                <td class="estado-${d.estado}">${d.estado.toUpperCase()}</td>
                                <td>${d.observaciones || '---'}</td>
                            </tr>
                        `).join('')}
                    </tbody>
                </table>
            `;

            document.getElementById('modalDetalleDia').style.display = 'flex';
            document.body.style.overflow = 'hidden';
        } else {
            alert('Error: ' + (data.message || 'No se pudo cargar el detalle'));
        }
    } catch (error) {
        console.error('Error:', error);
        alert('Error al cargar el detalle');
    }
}

function cerrarModalDetalle() {
    document.getElementById('modalDetalleDia').style.display = 'none';
    document.body.style.overflow = 'auto';
    fechaDetalleActiva = null;
}

/* ============================================================
   DESCARGA GENÉRICA DE ARCHIVOS (PDF / Excel)
   ============================================================ */
async function descargarArchivo(url, tipoMime, nombreFallback) {
    const response = await fetch(url, {
        method: 'GET',
        headers: {
            'Accept': tipoMime,
            'X-Requested-With': 'XMLHttpRequest',
        },
        credentials: 'same-origin',
    });

    if (!response.ok) {
        let mensaje = 'No se pudo generar el archivo (HTTP ' + response.status + ')';
        try {
            const err = await response.json();
            if (err && err.message) mensaje = err.message;
        } catch (_) {}
        throw new Error(mensaje);
    }

    // Intentar leer el nombre del archivo del header Content-Disposition
    let nombreArchivo = nombreFallback;
    const cd = response.headers.get('Content-Disposition');
    if (cd) {
        const match = cd.match(/filename="?([^"]+)"?/i);
        if (match && match[1]) nombreArchivo = match[1];
    }

    const blob = await response.blob();

    if (blob.type.includes('text/html')) {
        throw new Error('La sesión expiró o la ruta no es válida. Recarga la página.');
    }

    const blobUrl = window.URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = blobUrl;
    a.download = nombreArchivo;
    document.body.appendChild(a);
    a.click();
    a.remove();
    window.URL.revokeObjectURL(blobUrl);
}

/* ============================================================
   PDF POR DÍA
   ============================================================ */
async function generarPDFDia(fecha, icono) {
    if (!fecha) {
        alert('Fecha inválida');
        return;
    }

    if (icono) icono.classList.add('icono-pdf-cargando');

    try {
        await descargarArchivo(
            `/rh/lista/${encodeURIComponent(fecha)}/pdf`,
            'application/pdf',
            `Asistencia_${fecha}.pdf`
        );
    } catch (err) {
        console.error('Error al generar PDF:', err);
        alert('Error al descargar el PDF: ' + err.message);
    } finally {
        if (icono) icono.classList.remove('icono-pdf-cargando');
    }
}

/* ============================================================
   EXCEL POR DÍA
   ============================================================ */
async function generarExcelDia(fecha, icono) {
    if (!fecha) {
        alert('Fecha inválida');
        return;
    }

    if (icono) icono.classList.add('icono-excel-cargando');

    try {
        await descargarArchivo(
            `/rh/lista/${encodeURIComponent(fecha)}/excel`,
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            `Asistencia_${fecha}.xlsx`
        );
    } catch (err) {
        console.error('Error al generar Excel:', err);
        alert('Error al descargar el Excel: ' + err.message);
    } finally {
        if (icono) icono.classList.remove('icono-excel-cargando');
    }
}

/* ============================================================
   SELECTOR DE COLUMNAS
   ============================================================ */
const COLUMNAS_DISPONIBLES = [
    { key: 'fecha',   label: 'FECHA'   },
    { key: 'resumen', label: 'RESUMEN' },
];

let columnasOcultas = new Set();

function aplicarVisibilidadColumnas() {
    COLUMNAS_DISPONIBLES.forEach(col => {
        const visible = !columnasOcultas.has(col.key);
        document.querySelectorAll(`[data-columna="${col.key}"]`).forEach(el => {
            el.style.display = visible ? '' : 'none';
        });
    });
}

window.toggleColumnSelector = function() {
    const selector = document.getElementById('columnSelector');
    selector.style.display = selector.style.display === 'none' ? 'block' : 'none';

    if (selector.style.display === 'block') {
        const lista = document.getElementById('columnasLista');
        lista.innerHTML = COLUMNAS_DISPONIBLES.map(col => {
            const checked = !columnasOcultas.has(col.key) ? 'checked' : '';
            return `
                <div style="padding: 6px 0; display: flex; align-items: center;">
                    <input type="checkbox" class="chk-columna"
                           id="chk_${col.key}" data-columna="${col.key}" ${checked}
                           style="margin-right: 8px; cursor: pointer;">
                    <label for="chk_${col.key}" style="font-size: 12px; cursor: pointer; user-select: none;">
                        ${col.label}
                    </label>
                </div>
            `;
        }).join('');

        lista.querySelectorAll('.chk-columna').forEach(chk => {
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

/* ============================================================
   Buscador
   ============================================================ */
document.getElementById('buscador')?.addEventListener('input', function(e) {
    const term = e.target.value.toLowerCase();
    const rows = document.querySelectorAll('#tablaBody tr');
    let count = 0;
    rows.forEach(row => {
        if (row.cells && row.cells[0]) {
            const text = row.cells[0].innerText.toLowerCase();
            if (text.includes(term)) {
                row.style.display = '';
                count++;
            } else {
                row.style.display = 'none';
            }
        }
    });
    document.getElementById('totalRegistros').innerHTML = `Total Días: ${count}`;
});

/* ============================================================
   Listeners globales
   ============================================================ */
document.addEventListener('DOMContentLoaded', function() {
    let columnasAgrupadas = [];

    function actualizarGrupoColumnas() {
        const container = document.getElementById('grupoColumnas');
        const texto = document.getElementById('textoAgrupar');
        container.innerHTML = '';
        if (columnasAgrupadas.length === 0) {
            if (texto) texto.style.display = 'inline';
        } else {
            if (texto) texto.style.display = 'none';
            columnasAgrupadas.forEach(col => {
                const chip = document.createElement('span');
                chip.className = 'columna-agrupada';
                chip.innerHTML = `${col} <span class="remover" onclick="removerColumna('${col}')">&times;</span>`;
                container.appendChild(chip);
            });
        }
    }

    window.removerColumna = function(columna) {
        columnasAgrupadas = columnasAgrupadas.filter(c => c !== columna);
        actualizarGrupoColumnas();
    };

    document.addEventListener('dragstart', (e) => {
        if (e.target.tagName === 'TH' && e.target.draggable) {
            e.dataTransfer.setData('text/plain', e.target.dataset.columna);
        }
    });

    const grupoAgrupacion = document.getElementById('grupoAgrupacion');
    if (grupoAgrupacion) {
        grupoAgrupacion.addEventListener('dragover', (e) => e.preventDefault());
        grupoAgrupacion.addEventListener('drop', (e) => {
            e.preventDefault();
            const columna = e.dataTransfer.getData('text/plain');
            if (columna && !columnasAgrupadas.includes(columna)) {
                columnasAgrupadas.push(columna);
                actualizarGrupoColumnas();
            }
        });
    }

    document.addEventListener('click', function(e) {
        if (!e.target.closest('#btnColumnas') && !e.target.closest('#columnSelector')) {
            const selector = document.getElementById('columnSelector');
            if (selector) selector.style.display = 'none';
        }
    });

    /* -------- Botón Excel del LISTADO GENERAL -------- */
    document.getElementById('btnExcel')?.addEventListener('click', async function () {
        const btn = this;
        const htmlOriginal = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';

        try {
            await descargarArchivo(
                `{{ route('rh.lista.excel') }}`,
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                `Listas_Asistencia_${new Date().toISOString().slice(0,10)}.xlsx`
            );
        } catch (err) {
            console.error('Error al exportar Excel:', err);
            alert('Error al descargar el Excel: ' + err.message);
        } finally {
            btn.disabled = false;
            btn.innerHTML = htmlOriginal;
        }
    });

    document.getElementById('btnCrearFiltro')?.addEventListener('click', () => alert('Funcionalidad de filtro en desarrollo'));

    /* -------- Botón Exportar PDF (modal) -------- */
    document.getElementById('btnExportarDetallePDF')?.addEventListener('click', async function () {
        if (!fechaDetalleActiva) {
            alert('No hay un día seleccionado');
            return;
        }
        const btn = this;
        const htmlOriginal = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';

        try {
            await descargarArchivo(
                `/rh/lista/${encodeURIComponent(fechaDetalleActiva)}/pdf`,
                'application/pdf',
                `Asistencia_${fechaDetalleActiva}.pdf`
            );
        } catch (err) {
            console.error('Error al exportar PDF:', err);
            alert('Error al descargar el PDF: ' + err.message);
        } finally {
            btn.disabled = false;
            btn.innerHTML = htmlOriginal;
        }
    });

    /* -------- Botón Exportar Excel (modal) -------- */
    document.getElementById('btnExportarDetalleExcel')?.addEventListener('click', async function () {
        if (!fechaDetalleActiva) {
            alert('No hay un día seleccionado');
            return;
        }
        const btn = this;
        const htmlOriginal = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';

        try {
            await descargarArchivo(
                `/rh/lista/${encodeURIComponent(fechaDetalleActiva)}/excel`,
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                `Asistencia_${fechaDetalleActiva}.xlsx`
            );
        } catch (err) {
            console.error('Error al exportar Excel:', err);
            alert('Error al descargar el Excel: ' + err.message);
        } finally {
            btn.disabled = false;
            btn.innerHTML = htmlOriginal;
        }
    });
});

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        cerrarModalDetalle();
    }
});

document.getElementById('modalDetalleDia')?.addEventListener('click', function(e) {
    if (e.target === this) cerrarModalDetalle();
});
</script>
@endsection