<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Justificante {{ $justificacion->folio }}</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 13px; margin: 30px; }
        h1 { color: #083CAE; font-size: 20px; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        td, th { border: 1px solid #ccc; padding: 8px; text-align: left; }
        th { background: #f4f6f9; width: 30%; }
    </style>
</head>
<body>
    <h1>Justificante / Permiso — {{ $justificacion->folio }}</h1>
    <table>
        <tr><th>Folio</th><td>{{ $justificacion->folio }}</td></tr>
        <tr><th>Empleado</th><td>{{ $justificacion->empleado_nombre }}</td></tr>
        <tr><th>Tipo</th><td>{{ $justificacion->tipo }}</td></tr>
        <tr><th>Fecha Inicio</th><td>{{ \Carbon\Carbon::parse($justificacion->fecha_inicio)->format('d/m/Y') }}</td></tr>
        <tr><th>Fecha Fin</th><td>{{ \Carbon\Carbon::parse($justificacion->fecha_fin)->format('d/m/Y') }}</td></tr>
        <tr><th>Días</th><td>{{ $justificacion->dias }}</td></tr>
        <tr><th>Estatus</th><td>{{ $justificacion->estatus }}</td></tr>
        <tr><th>Motivo</th><td>{{ $justificacion->motivo ?? '—' }}</td></tr>
    </table>
    <script>window.onload = () => window.print();</script>
</body>
</html>