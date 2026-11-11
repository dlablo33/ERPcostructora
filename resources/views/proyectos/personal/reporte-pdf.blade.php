<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Reporte de Personal Asignado</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'DejaVu Sans', Arial, sans-serif;
            font-size: 9px;
            color: #333;
            padding: 15px;
        }

        /* ===== ENCABEZADO ===== */
        .header {
            border-bottom: 3px solid #083CAE;
            padding-bottom: 10px;
            margin-bottom: 12px;
        }
        .header-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .header h1 {
            color: #083CAE;
            font-size: 18px;
            font-weight: bold;
            margin: 0;
        }
        .header .subtitulo {
            color: #6c757d;
            font-size: 9px;
            margin-top: 3px;
        }
        .header .meta {
            text-align: right;
            font-size: 9px;
            color: #495057;
            line-height: 1.4;
        }

        /* ===== FILTROS APLICADOS ===== */
        .filtros {
            background-color: #f0f4ff;
            border-left: 3px solid #2378e1;
            padding: 6px 10px;
            margin-bottom: 10px;
            font-size: 8.5px;
            color: #495057;
        }
        .filtros strong { color: #083CAE; }

        /* ===== RESUMEN / KPIs ===== */
        .resumen {
            display: flex;
            gap: 8px;
            margin-bottom: 12px;
        }
        .kpi-box {
            flex: 1;
            border: 1.5px solid #083CAE;
            border-radius: 6px;
            padding: 8px;
            text-align: center;
            background-color: #fff;
        }
        .kpi-box .label {
            color: #6c757d;
            font-size: 8px;
            text-transform: uppercase;
            font-weight: bold;
            margin-bottom: 3px;
        }
        .kpi-box .valor {
            color: #000;
            font-size: 16px;
            font-weight: bold;
        }

        /* ===== TABLA ===== */
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 5px;
        }
        thead th {
            background-color: #2378e1;
            color: #fff;
            padding: 6px 4px;
            border: 1px solid #1a5cb0;
            font-size: 8.5px;
            text-align: center;
            font-weight: bold;
        }
        tbody td {
            padding: 4px 4px;
            border: 1px solid #dee2e6;
            font-size: 8px;
            vertical-align: middle;
        }
        tbody tr:nth-child(even) {
            background-color: #f5f8ff;
        }
        tbody tr:nth-child(odd) {
            background-color: #fff;
        }

        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .text-left { text-align: left; }

        /* Badges tipo/status */
        .badge {
            display: inline-block;
            padding: 2px 5px;
            border-radius: 3px;
            font-size: 7.5px;
            font-weight: bold;
            text-transform: uppercase;
        }
        .badge-obrero        { background: #cce5ff; color: #0d6efd; }
        .badge-operador      { background: #d4edda; color: #28a745; }
        .badge-supervisor    { background: #fff3cd; color: #856404; }
        .badge-ingeniero     { background: #cce5ff; color: #0d6efd; }
        .badge-administrativo{ background: #e2e3e5; color: #6c757d; }

        .badge-activo     { background: #d4edda; color: #28a745; }
        .badge-inactivo   { background: #f8d7da; color: #dc3545; }
        .badge-vacaciones { background: #fff3cd; color: #856404; }
        .badge-permiso    { background: #e2e3e5; color: #6c757d; }

        /* Fila de totales */
        tfoot td {
            background-color: #e9ecef;
            font-weight: bold;
            padding: 6px 4px;
            border: 1px solid #ccc;
            font-size: 9px;
            color: #000;
        }

        /* ===== PIE DE PÁGINA ===== */
        .footer {
            margin-top: 15px;
            text-align: center;
            font-size: 8px;
            color: #999;
            border-top: 1px solid #dee2e6;
            padding-top: 6px;
        }

        .sin-datos {
            text-align: center;
            padding: 25px;
            color: #999;
            font-size: 11px;
            border: 1px dashed #ccc;
        }
    </style>
</head>
<body>

    <!-- ==================== ENCABEZADO ==================== -->
    <div class="header">
        <div class="header-top">
            <div>
                <h1>Personal Asignado a Proyectos</h1>
                <div class="subtitulo">Reporte generado desde el sistema de gestión</div>
            </div>
            <div class="meta">
                <div><strong>Fecha:</strong> {{ $fechaGeneracion }}</div>
                <div><strong>Registros:</strong> {{ $totalRegistros }}</div>
            </div>
        </div>
    </div>

    <!-- ==================== FILTROS APLICADOS ==================== -->
    @php
        $filtrosAplicados = [];
        if (!empty($filtros['busqueda'])) {
            $filtrosAplicados[] = 'Búsqueda: "' . $filtros['busqueda'] . '"';
        }
        if (!empty($filtros['tipo_personal'])) {
            $filtrosAplicados[] = 'Tipo: ' . ucfirst($filtros['tipo_personal']);
        }
        if (!empty($filtros['status'])) {
            $filtrosAplicados[] = 'Status: ' . ucfirst($filtros['status']);
        }
        if (!empty($filtros['proyectos']) && is_array($filtros['proyectos']) && count($filtros['proyectos']) > 0) {
            $filtrosAplicados[] = 'Proyectos filtrados: ' . count($filtros['proyectos']);
        }
    @endphp

    @if(count($filtrosAplicados) > 0)
        <div class="filtros">
            <strong>Filtros aplicados:</strong> {{ implode(' · ', $filtrosAplicados) }}
        </div>
    @endif

    <!-- ==================== RESUMEN / KPIs ==================== -->
    <div class="resumen">
        <div class="kpi-box">
            <div class="label">Total Registros</div>
            <div class="valor">{{ $totalRegistros }}</div>
        </div>
        <div class="kpi-box">
            <div class="label">Activos</div>
            <div class="valor">{{ $asignaciones->where('status', 'activo')->count() }}</div>
        </div>
        <div class="kpi-box">
            <div class="label">Total Salarios Activos</div>
            <div class="valor">${{ number_format($totalSalarios, 2) }}/día</div>
        </div>
    </div>

    <!-- ==================== TABLA ==================== -->
    @if($asignaciones->count() > 0)
        <table>
            <thead>
                <tr>
                    <th style="width: 7%;">No. Emp.</th>
                    <th style="width: 20%;">Nombre</th>
                    <th style="width: 9%;">Tipo</th>
                    <th style="width: 17%;">Proyecto</th>
                    <th style="width: 12%;">Rol</th>
                    <th style="width: 9%;">F. Ingreso</th>
                    <th style="width: 9%;">F. Fin</th>
                    <th style="width: 8%;">Salario</th>
                    <th style="width: 9%;">Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach($asignaciones as $a)
                    <tr>
                        <td class="text-center">{{ $a->empleado?->numero_empleado_interno ?? $a->empleado_id }}</td>
                        <td>{{ $a->nombre_completo }}</td>
                        <td class="text-center">
                            <span class="badge badge-{{ $a->tipo_personal }}">{{ $a->tipo_nombre }}</span>
                        </td>
                        <td>{{ $a->codigo_proyecto }} - {{ $a->nombre_proyecto }}</td>
                        <td>{{ $a->rol }}</td>
                        <td class="text-center">{{ $a->fecha_asignacion_formateada }}</td>
                        <td class="text-center">
                            {{-- ✅ Usa el accessor: fecha real o "Activo" --}}
                            {{ $a->fecha_fin_texto }}
                        </td>
                        <td class="text-right">${{ number_format((float) $a->salario_diario, 2) }}</td>
                        <td class="text-center">
                            <span class="badge badge-{{ $a->status }}">{{ $a->status_nombre }}</span>
                        </td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="7" class="text-right">Total salarios activos:</td>
                    <td class="text-right">${{ number_format($totalSalarios, 2) }}/día</td>
                    <td></td>
                </tr>
            </tfoot>
        </table>
    @else
        <div class="sin-datos">
            No hay personal asignado para mostrar con los filtros seleccionados.
        </div>
    @endif

    <!-- ==================== PIE ==================== -->
    <div class="footer">
        Sistema de Gestión de Proyectos — Documento generado automáticamente
    </div>

</body>
</html>