<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Finiquito {{ $finiquito->folio }}</title>
    <style>
        body { font-family: sans-serif; font-size: 12px; }
        h1 { color: #083CAE; text-align: center; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th, td { border: 1px solid #ccc; padding: 6px 8px; }
        th { background: #083CAE; color: white; text-align: left; }
        .total { font-weight: bold; font-size: 14px; text-align: right; }
    </style>
</head>
<body>
    <h1>Finiquito / Liquidación</h1>
    <p><strong>Folio:</strong> {{ $finiquito->folio }}</p>
    <p><strong>Empleado:</strong> {{ $finiquito->nombre_empleado }}</p>
    <p><strong>Tipo:</strong> {{ ucfirst($finiquito->tipo) }}</p>
    <p><strong>Fecha de baja:</strong> {{ $finiquito->fecha_baja->format('d/m/Y') }}</p>

    <table>
        <tr><th>Concepto</th><th>Monto</th></tr>
        <tr><td>Días de vacaciones</td><td>{{ $finiquito->dias_vacaciones }}</td></tr>
        <tr><td>Prima vacacional</td><td>${{ number_format($finiquito->prima_vacacional, 2) }}</td></tr>
        <tr><td>Aguinaldo</td><td>${{ number_format($finiquito->aguinaldo, 2) }}</td></tr>
        <tr><td>Indemnización</td><td>${{ number_format($finiquito->indemnizacion, 2) }}</td></tr>
        <tr class="total"><td>Total</td><td>${{ number_format($finiquito->total, 2) }}</td></tr>
    </table>

    <p style="margin-top: 30px;">Estatus: <strong>{{ $finiquito->estatus }}</strong></p>
    <p>Observaciones: {{ $finiquito->observaciones ?: 'N/A' }}</p>
</body>
</html>