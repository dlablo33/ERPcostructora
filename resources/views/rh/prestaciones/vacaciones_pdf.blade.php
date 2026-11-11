<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Vacaciones {{ $vacacion->folio }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #333; }
        .header { text-align: center; border-bottom: 2px solid #083CAE; padding-bottom: 10px; margin-bottom: 20px; }
        .header h1 { color: #083CAE; margin: 0; font-size: 18px; }
        .header p { margin: 2px 0; color: #666; font-size: 11px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #ccc; padding: 8px; text-align: left; }
        th { background-color: #083CAE; color: white; width: 35%; }
        .firma { margin-top: 60px; text-align: center; }
        .firma div { display: inline-block; width: 45%; }
        .firma .linea { border-top: 1px solid #333; margin-top: 50px; padding-top: 5px; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Comprobante de Vacaciones</h1>
        <p>Folio: {{ $vacacion->folio }}</p>
    </div>

    <table>
        <tr><th>Empleado</th><td>{{ $vacacion->nombre_empleado }}</td></tr>
        <tr><th>Fecha Inicio</th><td>{{ $vacacion->fecha_inicio->format('d/m/Y') }}</td></tr>
        <tr><th>Fecha Fin</th><td>{{ $vacacion->fecha_fin->format('d/m/Y') }}</td></tr>
        <tr><th>Días</th><td>{{ $vacacion->dias }}</td></tr>
        <tr><th>Estatus</th><td>{{ $vacacion->estatus }}</td></tr>
        <tr><th>Observaciones</th><td>{{ $vacacion->observaciones ?? 'Sin observaciones' }}</td></tr>
        <tr><th>Fecha de Registro</th><td>{{ $vacacion->created_at->format('d/m/Y H:i') }}</td></tr>
    </table>

    <div class="firma">
        <div>
            <div class="linea">Firma del Empleado</div>
        </div>
        <div>
            <div class="linea">Firma de Recursos Humanos</div>
        </div>
    </div>
</body>
</html>