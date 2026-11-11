<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Recibo {{ $nomina->folio }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 11px; color: #333; padding: 20px; }
        .header { background: #083CAE; color: white; padding: 15px; text-align: center; margin-bottom: 20px; }
        .header h1 { font-size: 18px; margin-bottom: 5px; }
        .header p { font-size: 12px; }
        .info { margin-bottom: 20px; }
        .info table { width: 100%; border-collapse: collapse; }
        .info td { padding: 5px 8px; border-bottom: 1px solid #eee; }
        .info td:first-child { font-weight: bold; color: #083CAE; width: 30%; }
        .seccion { margin-bottom: 20px; }
        .seccion h2 { color: #083CAE; font-size: 13px; margin-bottom: 8px; padding-bottom: 4px; border-bottom: 2px solid #083CAE; }
        .seccion table { width: 100%; border-collapse: collapse; }
        .seccion th { background: #083CAE; color: white; padding: 6px 8px; text-align: left; font-size: 11px; }
        .seccion th:last-child { text-align: right; }
        .seccion td { padding: 6px 8px; border-bottom: 1px solid #dee2e6; }
        .seccion td:last-child { text-align: right; }
        .total td { background: #e8f0fe; font-weight: bold; }
        .neto { background: #083CAE; color: white; padding: 15px; text-align: center; font-size: 16px; font-weight: bold; margin-top: 20px; }
        .footer { text-align: center; margin-top: 20px; font-size: 9px; color: #666; }
    </style>
</head>
<body>
    <div class="header">
        <h1>RECIBO DE NÓMINA</h1>
        <p>Folio: {{ $nomina->folio }}</p>
    </div>

    <div class="info">
        <table>
            <tr><td>Empleado:</td><td>{{ $nomina->empleado_nombre }}</td></tr>
            <tr><td>Puesto:</td><td>{{ $nomina->puesto ?? 'Sin puesto' }}</td></tr>
            <tr><td>Período:</td><td>{{ ucfirst($nomina->periodo_tipo) }} ({{ \Carbon\Carbon::parse($nomina->periodo_inicio)->format('d/m/Y') }} - {{ \Carbon\Carbon::parse($nomina->periodo_fin)->format('d/m/Y') }})</td></tr>
            <tr><td>Días trabajados:</td><td>{{ $nomina->dias_trabajados }}</td></tr>
            <tr><td>Sueldo diario:</td><td>${{ number_format($nomina->sueldo_diario ?? 0, 2) }}</td></tr>
            <tr><td>Estatus:</td><td>{{ $nomina->estatus }}</td></tr>
            @if($nomina->fecha_pago)
                <tr><td>Fecha de pago:</td><td>{{ \Carbon\Carbon::parse($nomina->fecha_pago)->format('d/m/Y') }}</td></tr>
            @endif
        </table>
    </div>

    <div class="seccion">
        <h2>PERCEPCIONES</h2>
        <table>
            <thead><tr><th>Concepto</th><th>Monto</th></tr></thead>
            <tbody>
                <tr><td>Sueldo Base</td><td>${{ number_format($nomina->sueldo_base ?? 0, 2) }}</td></tr>
                <tr><td>Bono Asistencia</td><td>${{ number_format($nomina->bono_asistencia ?? 0, 2) }}</td></tr>
                <tr><td>Bono Productividad</td><td>${{ number_format($nomina->bono_productividad ?? 0, 2) }}</td></tr>
                <tr><td>Bono Administrativo</td><td>${{ number_format($nomina->bono_administrativo ?? 0, 2) }}</td></tr>
                <tr class="total"><td>Total Percepciones</td><td>${{ number_format($nomina->total_percepciones ?? 0, 2) }}</td></tr>
            </tbody>
        </table>
    </div>

    <div class="seccion">
        <h2>DEDUCCIONES</h2>
        <table>
            <thead><tr><th>Concepto</th><th>Monto</th></tr></thead>
            <tbody>
                <tr><td>ISR</td><td>-${{ number_format($nomina->isr ?? 0, 2) }}</td></tr>
                <tr><td>IMSS</td><td>-${{ number_format($nomina->imss ?? 0, 2) }}</td></tr>
                <tr><td>INFONAVIT</td><td>-${{ number_format($nomina->infonavit ?? 0, 2) }}</td></tr>
                <tr><td>Pensión Alimenticia</td><td>-${{ number_format($nomina->pension_alimenticia ?? 0, 2) }}</td></tr>
                <tr><td>FONACOT</td><td>-${{ number_format($nomina->fonacot ?? 0, 2) }}</td></tr>
                <tr class="total"><td>Total Deducciones</td><td>-${{ number_format($nomina->total_deducciones ?? 0, 2) }}</td></tr>
            </tbody>
        </table>
    </div>

    <div class="neto">
        NETO A PAGAR: ${{ number_format($nomina->neto_pagar ?? 0, 2) }}
    </div>

    <div class="footer">
        Generado el {{ now()->format('d/m/Y H:i') }} - Documento no válido fiscalmente
    </div>
</body>
</html>