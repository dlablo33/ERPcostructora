<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Préstamo {{ $prestamo->folio }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #333; }
        .header { text-align: center; border-bottom: 2px solid #083CAE; padding-bottom: 10px; margin-bottom: 20px; }
        .header h2 { color: #083CAE; margin: 0; }
        .header small { color: #666; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        td { padding: 8px; border: 1px solid #ccc; font-size: 11px; }
        .label { font-weight: bold; background-color: #f2f2f2; width: 30%; }
        .footer { margin-top: 30px; text-align: center; font-size: 9px; color: #888; }
    </style>
</head>
<body>
    <div class="header">
        <h2>Comprobante de Préstamo</h2>
        <small>Folio: {{ $prestamo->folio }} — Generado: {{ now()->format('d/m/Y H:i') }}</small>
    </div>

    <table>
        <tr><td class="label">Empleado</td><td>{{ $prestamo->nombre_empleado }}</td></tr>
        <tr><td class="label">Estatus</td><td>{{ $prestamo->estatus }}</td></tr>
        <tr><td class="label">Fecha Inicio</td><td>{{ $prestamo->fecha_inicio->format('d/m/Y') }}</td></tr>
        <tr><td class="label">Motivo</td><td>{{ $prestamo->motivo }}</td></tr>
        <tr><td class="label">Monto</td><td>${{ number_format($prestamo->monto, 2) }}</td></tr>
        <tr><td class="label">Monto Descuento</td><td>${{ number_format($prestamo->monto_descuento, 2) }}</td></tr>
        <tr><td class="label">Número de Pagos</td><td>{{ $prestamo->numero_pagos }}</td></tr>
        <tr><td class="label">Frecuencia</td><td>{{ $prestamo->frecuencia }}</td></tr>
        <tr><td class="label">Monto Restante</td><td>${{ number_format($prestamo->monto_restante, 2) }}</td></tr>
        <tr><td class="label">Gasto</td><td>{{ $prestamo->gasto ?? '-' }}</td></tr>
        <tr><td class="label">Observaciones</td><td>{{ $prestamo->observaciones ?? '-' }}</td></tr>
    </table>

    <div class="footer">
        Documento generado automáticamente por el sistema de RH.
    </div>
</body>
</html>