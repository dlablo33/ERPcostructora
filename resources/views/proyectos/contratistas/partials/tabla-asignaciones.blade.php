{{-- resources/views/proyectos/contratistas/partials/tabla-asignaciones.blade.php --}}

<!-- Tabla de Asignaciones - Partial reutilizable -->
<div class="table-responsive">
    <table class="table table-hover table-striped" id="tablaAsignacionesPartial">
        <thead>
            <tr>
                <th>Contratista</th>
                <th>Proyecto</th>
                <th>Sección</th>
                <th>Presupuesto</th>
                <th>Gasto</th>
                <th>Saldo</th>
                <th>Avance</th>
                <th>Status</th>
                <th width="180">Acciones</th>
            </tr>
        </thead>
        <tbody>
            <!-- Se llena con JavaScript -->
        </tbody>
    </table>
</div>

@push('scripts')
<script>
// ============================================
// UTILIDADES (idempotentes: no rompen si ya existen)
// ============================================
if (typeof window.__asigTablaUtils === 'undefined') {
    window.__asigTablaUtils = true;

    window.__asigFormatMoney = function(v) {
        var n = Number(v);
        if (isNaN(n)) n = 0;
        return '$' + n.toLocaleString('es-MX', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    };

    window.__asigNorm = function(s) {
        return (s || '').toString().toLowerCase()
            .normalize('NFD').replace(/[\u0300-\u036f]/g, '');
    };
}

// ============================================
// RENDER
// ============================================
window.renderizarTablaAsignaciones = function(data) {
    var tbody = $('#tablaAsignacionesPartial tbody');
    tbody.empty();

    if (!Array.isArray(data) || data.length === 0) {
        tbody.html('<tr><td colspan="9" class="text-center text-muted">No hay asignaciones registradas</td></tr>');
        return;
    }

    var fmt = window.__asigFormatMoney;

    data.forEach(function(a) {
        var status = (a.status || '').toString();
        var statusBadge = status === 'finalizado' ? 'success' :
                         (status === 'en_progreso' ? 'primary' :
                         (status === 'pausado'   ? 'warning' :
                         (status === 'cancelado' ? 'danger'  : 'secondary')));

        var pct = Number(a.avance_porcentaje) || 0;
        var avanceColor = pct >= 90 ? 'success' : (pct >= 50 ? 'warning' : 'info');

        var row = `
            <tr>
                <td>
                    <a href="#" class="ver-contratista" data-id="${a.contratista_id || ''}">
                        ${a.contratista ? a.contratista.nombre_comercial : 'N/A'}
                    </a>
                </td>
                <td>${a.proyecto ? a.proyecto.nombre : 'N/A'}</td>
                <td>${a.seccion || 'N/A'}</td>
                <td><span class="text-primary">${fmt(a.presupuesto_asignado)}</span></td>
                <td><span class="text-danger">${fmt(a.gasto_acumulado)}</span></td>
                <td><span class="text-success">${fmt(a.saldo_disponible)}</span></td>
                <td>
                    <div class="progress" style="height: 20px;">
                        <div class="progress-bar bg-${avanceColor}" style="width: ${pct}%">${pct}%</div>
                    </div>
                </td>
                <td><span class="badge badge-${statusBadge}">${status.replace('_', ' ').toUpperCase()}</span></td>
                <td>
                    <div class="btn-group btn-group-sm">
                        <button class="btn btn-info ver-asignacion" data-id="${a.id}" title="Ver detalles">
                            <i class="fas fa-eye"></i>
                        </button>
                        <button class="btn btn-warning editar-asignacion" data-id="${a.id}" title="Editar">
                            <i class="fas fa-edit"></i>
                        </button>
                        <button class="btn btn-success registrar-gasto" data-id="${a.id}" title="Registrar Gasto">
                            <i class="fas fa-plus-circle"></i>
                        </button>
                        <button class="btn btn-primary pagar-asignacion" data-id="${a.id}" title="Registrar Pago">
                            <i class="fas fa-money-bill-wave"></i>
                        </button>
                        <button class="btn btn-danger eliminar-asignacion" data-id="${a.id}" title="Eliminar">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </td>
            </tr>
        `;
        tbody.append(row);
    });
};

// ============================================
// CARGA (con filtros en cliente + endpoint correcto)
// ============================================
window.__asigCache = window.__asigCache || [];   // guarda el dataset crudo

window.cargarTablaAsignaciones = function(filtros) {
    filtros = filtros || {};

    var tbody = $('#tablaAsignacionesPartial tbody');
    if (tbody.length === 0) return; // partial no presente en esta vista

    tbody.html('<tr><td colspan="9" class="text-center text-muted"><i class="fas fa-spinner fa-spin"></i> Cargando...</td></tr>');

    $.ajax({
        url: '/proyectos/api/asignaciones',      // 🔑 endpoint real
        method: 'GET',
        dataType: 'json',
        headers: { 'Accept': 'application/json' }
    })
    .done(function(response) {
        // Acepta array directo o { data: [...] }
        var lista = Array.isArray(response) ? response : (response && Array.isArray(response.data) ? response.data : []);
        window.__asigCache = lista;
        window.__asigAplicarFiltros(filtros);
    })
    .fail(function(xhr) {
        tbody.html('<tr><td colspan="9" class="text-center text-danger">Error al cargar los datos (' + xhr.status + ')</td></tr>');
    });
};

// Aplica filtros sobre el cache y renderiza
window.__asigAplicarFiltros = function(filtros) {
    filtros = filtros || {};

    var proyectoId = filtros.proyecto_id || $('#filtroProyecto').val() || '';
    var statusSel  = filtros.status     || $('#filtroStatusAsignacion').val() || '';
    var texto      = window.__asigNorm(filtros.q || $('#searchAsignacion').val() || '');

    var data = (window.__asigCache || []).filter(function(a) {
        // Proyecto
        if (proyectoId) {
            var pid = a.proyecto ? a.proyecto.id : null;
            if (String(pid) !== String(proyectoId)) return false;
        }
        // Status
        if (statusSel && a.status !== statusSel) return false;
        // Texto (contratista, proyecto, sección)
        if (texto) {
            var blob = window.__asigNorm(
                (a.contratista ? a.contratista.nombre_comercial : '') + ' ' +
                (a.proyecto ? a.proyecto.nombre : '') + ' ' +
                (a.seccion || '')
            );
            if (!blob.includes(texto)) return false;
        }
        return true;
    });

    window.renderizarTablaAsignaciones(data);
};

// ============================================
// EVENTOS (con guard para no duplicar handlers)
// ============================================
$(document).ready(function() {
    if (window.__asigEventsBound) return;
    window.__asigEventsBound = true;

    // Ver
    $(document).on('click', '.ver-asignacion', function() {
        var id = $(this).data('id');
        if (typeof window.cargarDetalleAsignacion === 'function') {
            window.cargarDetalleAsignacion(id);
        } else {
            console.log('Ver asignación', id);
        }
    });

    // Editar
    $(document).on('click', '.editar-asignacion', function() {
        var id = $(this).data('id');
        if (typeof window.cargarEditarAsignacion === 'function') {
            window.cargarEditarAsignacion(id);
        } else {
            console.log('Editar asignación', id);
        }
    });

    // Registrar gasto
    $(document).on('click', '.registrar-gasto', function() {
        var id = $(this).data('id');
        if (typeof window.abrirModalGastoConAsignacion === 'function') {
            window.abrirModalGastoConAsignacion(id);
        } else if (typeof window.abrirModalGasto === 'function') {
            window.abrirModalGasto(id);
        } else {
            console.log('Registrar gasto para asignación', id);
        }
    });

    // Registrar pago
    $(document).on('click', '.pagar-asignacion', function() {
        var id = $(this).data('id');
        $.get('/proyectos/api/asignaciones/' + id, function(response) {
            var a = response.asignacion || response;
            if (typeof window.abrirModalPago === 'function') {
                window.abrirModalPago(a.contratista_id, a.id);
            } else if (typeof window.abrirModalPagoNuevo === 'function') {
                window.abrirModalPagoNuevo();
            } else {
                console.log('Registrar pago para asignación', id);
            }
        }).fail(function() {
            if (typeof Swal !== 'undefined') {
                Swal.fire('Error', 'No se pudo cargar la asignación', 'error');
            }
        });
    });

    // Eliminar
    $(document).on('click', '.eliminar-asignacion', function() {
        var id = $(this).data('id');
        if (typeof Swal === 'undefined') {
            if (confirm('¿Eliminar esta asignación?')) window.eliminarAsignacion(id);
            return;
        }
        Swal.fire({
            title: '¿Estás seguro?',
            text: '¿Deseas eliminar esta asignación?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Sí, eliminar',
            cancelButtonText: 'Cancelar'
        }).then(function(result) {
            if (result.isConfirmed && typeof window.eliminarAsignacion === 'function') {
                window.eliminarAsignacion(id);
            }
        });
    });

    // Si existe la tabla pero nadie la cargó, carga inicial
    if ($('#tablaAsignacionesPartial').length && !$('#tablaAsignacionesPartial tbody tr').length) {
        window.cargarTablaAsignaciones();
    }
});

// Exponer helper de filtrado para que la vista padre lo use desde sus controles
window.filtrarTablaAsignaciones = function() {
    window.__asigAplicarFiltros();
};
</script>
@endpush