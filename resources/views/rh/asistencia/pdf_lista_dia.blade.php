<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Lista de Asistencia - {{ $fechaFormateada }}</title>
    <style>
        * { font-family: DejaVu Sans, Arial, sans-serif; }
        body { font-size: 11px; color: #222; }
        h2 { text-align: center; color: #083CAE; margin: 0 0 4px 0; }
        .subtitulo { text-align: center; color: #555; margin-bottom: 12px; font-size: 12px; }
        .resumen { margin-bottom: 12px; }
        .resumen span {
            display: inline-block;
            padding: 3px 8px;
            margin-right: 5px;
            border: 1px solid #ccc;
            border-radius: 3px;
            font-size: 10px;
        }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #999; padding: 5px 6px; text-align: center; }
        th { background-color: #083CAE; color: #fff; font-size: 10px; }
        tr:nth-child(even) td { background-color: #f5f7fa; }
        .estado-presente { color: #28a745; font-weight: bold; }
        .estado-retardo  { color: #fd7e14; font-weight: bold; }
        .estado-ausente  { color: #dc3545; font-weight: bold; }
        .estado-justificado { color: #17a2b8; font-weight: bold; }
        .footer { margin-top: 15px; font-size: 9px; color: #777; text-align: right; }
        .encabezado-info { margin-bottom: 8px; font-size: 10px; }
        .encabezado-info strong { color: #083CAE; }
    </style>
</head>
<body>
    <h2>LISTA DE ASISTENCIA</h2>
    <div class="subtitulo">
        {{ $nombreDia }} {{ $fechaFormateada }} &nbsp;|&nbsp; Folio: <strong>{{ $folio }}</strong>
    </div>

    <div class="resumen">
        <span>Total: {{ $resumen['total'] }}</span>
        <span style="color:#28a745;">Presentes: {{ $resumen['presentes'] }}</span>
        <span style="color:#fd7e14;">Retardos: {{ $resumen['retardos'] }}</span>
        <span style="color:#dc3545;">Ausentes: {{ $resumen['ausentes'] }}</span>
        <span style="color:#17a2b8;">Justificados: {{ $resumen['justificados'] }}</span>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width:30px;">#</th>
                <th>Empleado</th>
                <th>Puesto</th>
                <th style="width:70px;">H. Entrada</th>
                <th style="width:70px;">H. Salida</th>
                <th style="width:80px;">Estado</th>
                <th style="width:60px;">Hrs. Trab.</th>
                <th>Observaciones</th>
            </tr>
        </thead>
        <tbody>
            @forelse($detalles as $i => $d)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td style="text-align:left;">{{ $d->empleado_nombre }}</td>
                    <td>{{ $d->puesto ?? 'N/A' }}</td>
                    <td>{{ $d->hora_entrada ?? '---' }}</td>
                    <td>{{ $d->hora_salida ?? '---' }}</td>
                    <td class="estado-{{ $d->estado }}">{{ strtoupper($d->estado) }}</td>
                    <td>{{ $d->horas_trabajadas ?? 0 }}</td>
                    <td style="text-align:left;">{{ $d->observaciones ?? '---' }}</td>
                </tr>
            @empty
                <tr><td colspan="8">Sin registros</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        Generado el {{ $generadoEn }}
    </div>
</body>
</html>