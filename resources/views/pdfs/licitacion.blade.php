<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Cotización {{ $licitacion->folio }}</title>
    <style>
        body { font-family: Arial, sans-serif; color: #333; padding: 30px; }
        .header { border-bottom: 3px solid #083CAE; padding-bottom: 15px; margin-bottom: 20px; }
        .header h1 { color: #083CAE; margin: 0; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { padding: 10px; border: 1px solid #ddd; text-align: left; }
        th { background: #f4f6f9; }
        .monto { font-size: 24px; color: #083CAE; font-weight: bold; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Cotización {{ $licitacion->folio }}</h1>
        <p>{{ $licitacion->nombre ?? '—' }}</p>
    </div>

    <table>
        <tr><th>Cliente</th><td>{{ $licitacion->cliente ?? '—' }}</td></tr>
        <tr><th>RFC</th><td>{{ $licitacion->cliente_rfc ?? '—' }}</td></tr>
        <tr><th>Proyecto</th><td>{{ $licitacion->proyecto ?? '—' }}</td></tr>
        <tr><th>Fecha</th><td>{{ $licitacion->fecha }}</td></tr>
        <tr><th>Vigencia</th><td>{{ $licitacion->fecha_limite ?? '—' }}</td></tr>
        <tr><th>Estado</th><td>{{ ucfirst($licitacion->estado) }}</td></tr>
        <tr><th>Monto</th><td class="monto">${{ number_format($licitacion->monto_estimado ?? 0, 2) }}</td></tr>
    </table>

    @if(!empty($licitacion->descripcion))
        <h3 style="margin-top:30px;color:#083CAE;">Descripción</h3>
        <p>{{ $licitacion->descripcion }}</p>
    @endif

    <div style="margin-top:40px;text-align:right;color:#999;font-size:12px;">
        Generado {{ now()->format('d/m/Y H:i') }}
    </div>
</body>
</html>