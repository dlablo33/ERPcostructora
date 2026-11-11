<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Recibo de Nómina - {{ $nomina->folio }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; font-size: 12px; padding: 20px; color: #333; }
        .header { background: #083CAE; color: white; padding: 15px 20px; display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
        .header h1 { font-size: 18px; }
        .header .folio { font-size: 14px; font-weight: normal; }
        .info { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 20px; padding: 15px; background: #f8f9fa; border-radius: 4px; }
        .info div strong { color: #083CAE; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        table th { background: #083CAE; color: white; padding: 10px; text-align: left; }
        table td { padding: 8px; border-bottom: 1px solid #dee2e6; }
        table td:last-child { text-align: right; }
        .seccion { margin-bottom: 20px; }
        .seccion h2 { color: #083CAE; font-size: 14px; margin-bottom: 10px; padding-bottom: 5px; border-bottom: 2px solid #083CAE; }
        .total { background: #e8f0fe; font-weight: bold; }
        .neto { background: #083CAE; color: white; padding: 15px; text-align: center; font-size: 18px; font-weight: bold; border-radius: 4px; margin-top: 20px; }
        .no-print { text-align: center; margin-bottom: 20px; }
        .no-print button { padding: 10px 25px; margin: 0 5px; border: none; border-radius: 4px; cursor: pointer; font-size: 14px; }
        .no-print .btn-print { background: #083CAE; color: white; }
        .no-print .btn-close { background: #6c757d; color: white; }
        @media print {
            .no-print { display: none; }
            body { padding: 0; }
            .header { background: #083CAE !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .neto { background: #083CAE !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }
    </style>
</head>
<body onload="setTimeout(function(){ window.print(); }, 600)">
    <div class="no-print">
        <button class="btn-print" onclick="window.print()">🖨️ Imprimir</button>
        <button class="btn-close" onclick="window.close()">✕ Cerrar</button>
    </div>

    <div class="header">
        <h1>RECIBO DE NÓMINA</h1>
        <span class="folio">Folio: {{ $nomina->folio }}</span>
    </div>

    <div class="info">
        <div><strong>Empleado:</strong> {{ $nomina->empleado_nombre }}</div>
        <div><strong>Puesto:</strong> {{ $nomina->puesto ?? 'Sin puesto' }}</div>
        <div><strong>Período:</strong> {{ ucfirst($nomina->periodo_tipo) }}</div>
        <div><strong>Estatus:</strong> {{ $nomina->estatus }}</div>
        <div><strong>Inicio:</strong> {{ \Carbon\Carbon::parse($nomina->periodo_inicio)->format('d/m/Y') }}</div>
        <div><strong>Fin:</strong> {{ \Carbon\Carbon::parse($nomina->periodo_fin)->format('d/m/Y') }}</div>
        <div><strong>Días trabajados:</strong> {{ $nomina->dias_trabajados }}</div>
        <div><strong>Sueldo diario:</strong> ${{ number_format($nomina->sueldo_diario ?? 0, 2) }}</div>
        @if($nomina->fecha_pago)
            <div><strong>Fecha de pago:</strong> {{ \Carbon\Carbon::parse($nomina->fecha_pago)->format('d/m/Y') }}</div>
        @endif
    </div>

    <div class="seccion">
        <h2>Percepciones</h2>
        <table>
            <thead><tr><th>Concepto</th><th style="text-align:right;">Monto</th></tr></thead>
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
        <h2>Deducciones</h2>
        <table>
            <thead><tr><th>Concepto</th><th style="text-align:right;">Monto</th></tr></thead>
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

    <div style="text-align:center; margin-top:30px; font-size:10px; color:#666;">
        Generado el {{ now()->format('d/m/Y H:i') }} - Documento no válido fiscalmente
    </div>
</body>
</html>