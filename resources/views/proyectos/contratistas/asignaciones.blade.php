{{-- resources/views/proyectos/contratistas/asignaciones.blade.php --}}
@extends('layouts.navigation')

@section('title', 'Asignaciones de Contratistas')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div class="d-flex justify-content-between align-items-center">
                        <h3 class="card-title">
                            <i class="fas fa-project-diagram text-primary"></i> Asignaciones de Contratistas
                        </h3>
                        <div>
                            <a href="{{ route('proyectos.contratistas.index') }}" class="btn btn-secondary mr-2">
                                <i class="fas fa-arrow-left"></i> Volver
                            </a>
                            <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#modalAsignacion">
                                <i class="fas fa-plus"></i> Nueva Asignación
                            </button>
                        </div>
                    </div>
                </div>
                <div class="card-body">

                    <!-- Filtros -->
                    <div class="row mb-3">
                        <div class="col-md-3">
                            <select id="filtroProyecto" class="form-control">
                                <option value="">Todos los proyectos</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <select id="filtroStatusAsignacion" class="form-control">
                                <option value="">Todos los status</option>
                                <option value="asignado">Asignado</option>
                                <option value="en_progreso">En Progreso</option>
                                <option value="pausado">Pausado</option>
                                <option value="finalizado">Finalizado</option>
                                <option value="cancelado">Cancelado</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <div class="input-group">
                                <input type="text" id="searchAsignacion" class="form-control"
                                       placeholder="Buscar por contratista, proyecto o sección...">
                                <div class="input-group-append">
                                    <button class="btn btn-info" id="btnBuscarAsignacion" type="button">
                                        <i class="fas fa-search"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <button class="btn btn-secondary btn-block" id="btnLimpiarFiltrosAsignacion" type="button">
                                <i class="fas fa-undo"></i> Limpiar
                            </button>
                        </div>
                    </div>

                    <!-- Tabla de Asignaciones -->
                    <div class="table-responsive">
                        <table class="table table-hover table-striped" id="tablaAsignaciones">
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
                                    <th width="150">Acciones</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@include('proyectos.contratistas.partials.modal-asignacion')
@include('proyectos.contratistas.partials.modal-gasto')
@endsection

@push('scripts')
<script>
$(document).ready(function() {

    // ============================================================
    // 1) Utilidades
    // ============================================================
    function norm(s) {
        return (s || '').toString().toLowerCase()
            .normalize('NFD').replace(/[\u0300-\u036f]/g, '');
    }
    function money(v) {
        var n = Number(v); if (isNaN(n)) n = 0;
        return '$' + n.toLocaleString('es-MX', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    // ============================================================
    // 2) Cargar proyectos para el select de filtro
    // ============================================================
    (function cargarProyectosFiltro() {
        // Intentar el endpoint de catálogos; si falla, usar el de proyectos del módulo
        $.get('/api/catalogos/proyectos')
            .done(function(data) {
                llenarProyectos(Array.isArray(data) ? data : (data.data || []));
            })
            .fail(function() {
                $.get('/proyectos/api/proyectos')
                    .done(function(resp) {
                        var lista = Array.isArray(resp) ? resp : (resp.data || []);
                        llenarProyectos(lista);
                    })
                    .fail(function() {
                        // último fallback: si tampoco, dejamos solo "Todos"
                        $('#filtroProyecto').html('<option value="">Todos los proyectos</option>');
                    });
            });

        function llenarProyectos(lista) {
            var select = $('#filtroProyecto');
            select.empty().append('<option value="">Todos los proyectos</option>');
            lista.forEach(function(p) {
                var label = (p.codigo ? p.codigo + ' - ' : '') + (p.nombre || '');
                select.append('<option value="' + p.id + '">' + label + '</option>');
            });
        }
    })();

    // ============================================================
    // 3) DataTable CLIENT-SIDE
    //    El endpoint devuelve paginador Laravel: { data: [...] }
    //    -> dataSrc: json.data
    //    -> serverSide: false para que los filtros funcionen en cliente
    // ============================================================
    var table = $('#tablaAsignaciones').DataTable({
        processing: true,
        serverSide: false,
        ajax: {
            url: '/proyectos/api/asignaciones',   // ✅ ruta confirmada por route:list
            dataSrc: function(json) {
                if (Array.isArray(json)) return json;                 // por si acaso
                if (json && Array.isArray(json.data)) return json.data; // paginador Laravel
                return [];
            }
        },
        columns: [
            { data: 'contratista', render: function(d) { return d ? d.nombre_comercial : 'N/A'; } },
            { data: 'proyecto',    render: function(d) { return d ? d.nombre : 'N/A'; } },
            { data: 'seccion',     defaultContent: 'N/A' },
            { data: 'presupuesto_asignado', className: 'text-right', render: function(d) {
                return '<span class="text-primary">' + money(d) + '</span>';
            }},
            { data: 'gasto_acumulado', className: 'text-right', render: function(d) {
                return '<span class="text-danger">' + money(d) + '</span>';
            }},
            { data: 'saldo_disponible', className: 'text-right', render: function(d) {
                return '<span class="text-success">' + money(d) + '</span>';
            }},
            { data: 'avance_porcentaje', render: function(d) {
                var pct = Number(d) || 0;
                var color = pct >= 90 ? 'success' : (pct >= 50 ? 'warning' : 'info');
                return '<div class="progress" style="height:20px; min-width:80px;">'
                     + '<div class="progress-bar bg-' + color + '" style="width:' + pct + '%">'
                     + pct + '%</div></div>';
            }},
            { data: 'status', render: function(d) {
                var s = (d || '').toString();
                var b = s === 'finalizado'  ? 'success'   :
                        s === 'en_progreso' ? 'primary'   :
                        s === 'pausado'     ? 'warning'   :
                        s === 'cancelado'   ? 'danger'    : 'secondary';
                return '<span class="badge badge-' + b + '">'
                     + s.replace('_', ' ').toUpperCase() + '</span>';
            }},
            { data: 'id', orderable: false, render: function(id) {
                return '<div class="btn-group btn-group-sm">'
                     + '<button class="btn btn-info ver-asignacion" data-id="' + id + '" title="Ver"><i class="fas fa-eye"></i></button>'
                     + '<button class="btn btn-warning editar-asignacion" data-id="' + id + '" title="Editar"><i class="fas fa-edit"></i></button>'
                     + '<button class="btn btn-success registrar-gasto" data-id="' + id + '" title="Registrar gasto"><i class="fas fa-plus-circle"></i></button>'
                     + '</div>';
            }}
        ],
        language: {
            processing: '<i class="fas fa-spinner fa-spin"></i> Cargando...',
            zeroRecords: 'No se encontraron registros que coincidan',
            info: 'Mostrando _START_ a _END_ de _TOTAL_ registros',
            infoEmpty: 'No hay registros',
            infoFiltered: '(filtrado de _MAX_ totales)',
            paginate: { next: 'Siguiente', previous: 'Anterior' }
        },
        order: [[0, 'asc']],
        pageLength: 15
    });

    // ============================================================
    // 4) Filtros custom
    //    - proyecto: compara row.proyecto.id
    //    - status:   compara row.status
    //    - texto:    busca en contratista / proyecto / sección (sin acentos)
    // ============================================================
    $.fn.dataTable.ext.search.push(function(settings, data, idx) {
        if (settings.nTable.id !== 'tablaAsignaciones') return true;

        var proyectoId = $('#filtroProyecto').val();
        var statusSel  = $('#filtroStatusAsignacion').val();
        var texto      = norm($('#searchAsignacion').val());

        var row = settings.aoData[idx] && settings.aoData[idx]._aData
                ? settings.aoData[idx]._aData
                : null;

        if (proyectoId) {
            var pid = row && row.proyecto ? row.proyecto.id : null;
            if (String(pid) !== String(proyectoId)) return false;
        }

        if (statusSel) {
            if (!row || row.status !== statusSel) return false;
        }

        if (texto) {
            var blob = norm(
                (row && row.contratista ? row.contratista.nombre_comercial : '') + ' ' +
                (row && row.proyecto    ? row.proyecto.nombre               : '') + ' ' +
                (row && row.seccion     ? row.seccion                       : '')
            );
            if (blob.indexOf(texto) === -1) return false;
        }

        return true;
    });

    // ============================================================
    // 5) Handlers de filtros
    // ============================================================
    $('#filtroProyecto, #filtroStatusAsignacion').on('change', function() { table.draw(); });
    $('#searchAsignacion').on('input', function() { table.draw(); });
    $('#searchAsignacion').on('keypress', function(e) {
        if (e.which === 13) { e.preventDefault(); table.draw(); }
    });
    $('#btnBuscarAsignacion').on('click', function(e) { e.preventDefault(); table.draw(); });

    $('#btnLimpiarFiltrosAsignacion').on('click', function() {
        $('#filtroProyecto').val('');
        $('#filtroStatusAsignacion').val('');
        $('#searchAsignacion').val('');
        table.search('').draw();
    });

    // ============================================================
    // 6) Acciones de la tabla (delegación de eventos)
    // ============================================================
    $('#tablaAsignaciones tbody').on('click', '.ver-asignacion', function() {
        var id = $(this).data('id');
        if (typeof window.cargarDetalleAsignacion === 'function') {
            window.cargarDetalleAsignacion(id);
        } else {
            // fallback: consulta rápida al endpoint show
            $.get('/proyectos/api/asignaciones/' + id, function(resp) {
                var a = resp.asignacion || resp;
                Swal.fire({
                    title: 'Detalle de Asignación',
                    html: '<div style="text-align:left">'
                        + '<p><strong>Contratista:</strong> ' + (a.contratista ? a.contratista.nombre_comercial : 'N/A') + '</p>'
                        + '<p><strong>Proyecto:</strong> '   + (a.proyecto ? a.proyecto.nombre : 'N/A') + '</p>'
                        + '<p><strong>Sección:</strong> '    + (a.seccion || 'N/A') + '</p>'
                        + '<p><strong>Presupuesto:</strong> ' + money(a.presupuesto_asignado) + '</p>'
                        + '<p><strong>Gasto:</strong> '       + money(a.gasto_acumulado) + '</p>'
                        + '<p><strong>Saldo:</strong> '       + money(a.saldo_disponible) + '</p>'
                        + '<p><strong>Avance:</strong> '      + (a.avance_porcentaje || 0) + '%</p>'
                        + '<p><strong>Status:</strong> '      + (a.status || 'N/A') + '</p>'
                        + '</div>',
                    icon: 'info',
                    confirmButtonColor: '#083CAE'
                });
            }).fail(function() {
                Swal.fire('Error', 'No se pudo cargar la asignación', 'error');
            });
        }
    });

    $('#tablaAsignaciones tbody').on('click', '.editar-asignacion', function() {
        var id = $(this).data('id');
        if (typeof window.cargarEditarAsignacion === 'function') {
            window.cargarEditarAsignacion(id);
        } else {
            console.log('Editar asignación', id);
        }
    });

    $('#tablaAsignaciones tbody').on('click', '.registrar-gasto', function() {
        var id = $(this).data('id');
        if (typeof window.abrirModalGastoConAsignacion === 'function') {
            window.abrirModalGastoConAsignacion(id);
        } else if (typeof window.abrirModalGasto === 'function') {
            window.abrirModalGasto(id);
        } else {
            $('#modalGasto').modal('show');
            $('#gasto_asignacion_id').val(id);
        }
    });
});
</script>
@endpush