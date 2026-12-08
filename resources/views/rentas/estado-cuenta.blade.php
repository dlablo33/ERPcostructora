@php
    $i = $a->inmueble; $q = $a->inquilino; $t = $ec['totales'];
    $d2 = fn ($v) => '$' . number_format((float) $v, 2);
    $fx = fn ($v) => $v ? \Carbon\Carbon::parse($v)->format('d/m/Y') : '';
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Estado de cuenta {{ $a->folio }}</title>
    <style>
        body{font-family:Arial,sans-serif;color:#111;margin:0;padding:28px;font-size:12px}
        .hoja{max-width:900px;margin:0 auto} h1{font-size:18px;margin:0;color:#0f766e} .gris{color:#666}
        .enc{display:flex;justify-content:space-between;border-bottom:2px solid #0f766e;padding-bottom:10px;margin-bottom:14px}
        .kpis{display:grid;grid-template-columns:repeat(5,1fr);gap:8px;margin-bottom:14px} .kpis div{border:1px solid #e5e7eb;border-radius:8px;padding:8px} .kpis b{display:block;font-size:15px;margin-top:2px}
        table{width:100%;border-collapse:collapse;margin-bottom:16px} th,td{border-bottom:1px solid #e5e7eb;padding:4px;text-align:left;vertical-align:top} th{font-size:10px;color:#666;text-transform:uppercase;background:#f9fafb}
        .der{text-align:right} .rojo{color:#b91c1c} h2{font-size:13px;margin:14px 0 6px}
        .pill{display:inline-block;padding:1px 7px;border-radius:9px;color:#fff;font-size:10px}
        .botones{text-align:right;margin-bottom:10px} .botones button{padding:6px 14px;border:0;border-radius:6px;background:#0f766e;color:#fff;cursor:pointer}
        @media print{.botones{display:none} body{padding:0}}
    </style>
</head>
<body>
<div class="hoja">
    <div class="botones"><button onclick="window.print()">Imprimir</button></div>
    <div class="enc">
        <div>
            <h1>Estado de cuenta · {{ $a->folio }}</h1>
            <div>{{ $q->nombre }}{{ $q->rfc ? ' · ' . $q->rfc : '' }}</div>
            <div class="gris">{{ $i->nombre ?: $i->clave }}{{ $i->direccion() ? ' · ' . $i->direccion() : '' }}</div>
        </div>
        <div class="der">
            <div>{{ $empresa->razon_social ?? '' }}</div>
            <div class="gris">Al {{ now()->locale('es')->isoFormat('D [de] MMMM [de] YYYY') }}</div>
            <div class="gris">Contrato del {{ $fx($a->fecha_inicio) }} al {{ $fx($a->fecha_fin) }}</div>
        </div>
    </div>
    <div class="kpis">
        <div>Vencido<b class="{{ $t['vencido'] > 0 ? 'rojo' : '' }}">{{ $d2($t['vencido']) }}</b></div>
        <div>Exigible hoy<b>{{ $d2($t['exigible']) }}</b></div>
        <div>Por vencer<b>{{ $d2($t['por_vencer']) }}</b></div>
        <div>Cobrado<b>{{ $d2($t['pagado']) }}</b></div>
        <div>Depósito recibido<b>{{ $d2($t['deposito_recibido']) }}</b><span class="gris">de {{ $d2($t['deposito_pactado']) }}</span></div>
    </div>
    @if($t['moratorio_estimado'] > 0)
        <p class="rojo">Intereses moratorios a la fecha sin cargar: {{ $d2($t['moratorio_estimado']) }} ({{ (float) $a->moratorio_pct }} % mensual sobre rentas vencidas).</p>
    @endif

    <h2>Cargos</h2>
    <table>
        <thead><tr><th>Concepto</th><th>Vence</th><th class="der">Total</th><th class="der">Pagado</th><th class="der">Saldo</th><th>Estado</th><th>Factura</th></tr></thead>
        <tbody>
            @foreach(collect($ec['cargos'])->where('cancelado', false)->filter(fn ($c) => $c['estado'] !== 'futuro' || $c['pagado'] > 0) as $c)
                <tr>
                    <td>{{ $c['concepto'] }}</td><td>{{ $fx($c['fecha_vencimiento']) }}</td>
                    <td class="der">{{ $d2($c['total']) }}</td><td class="der">{{ $c['pagado'] ? $d2($c['pagado']) : '' }}</td>
                    <td class="der {{ $c['estado'] === 'vencido' ? 'rojo' : '' }}">{{ $c['saldo'] ? $d2($c['saldo']) : '' }}</td>
                    <td><span class="pill" style="background:{{ $estados[$c['estado']]['color'] }}">{{ $estados[$c['estado']]['nombre'] }}</span>{{ $c['estado'] === 'vencido' ? ' ' . $c['atraso'] . ' días' : '' }}</td>
                    <td>{{ $c['factura']['folio'] ?? '' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <h2>Cobros</h2>
    <table>
        <thead><tr><th>Recibo</th><th>Fecha</th><th>Forma</th><th>Referencia</th><th class="der">Monto</th></tr></thead>
        <tbody>
            @forelse(collect($ec['cobros'])->where('anulado', false) as $k)
                <tr><td>{{ $k['folio'] }}</td><td>{{ $fx($k['fecha']) }}</td><td>{{ $k['forma_nombre'] }}</td><td>{{ $k['referencia'] }}</td><td class="der">{{ $d2($k['monto']) }}</td></tr>
            @empty
                <tr><td colspan="5" class="gris">Sin cobros.</td></tr>
            @endforelse
        </tbody>
    </table>
    <p class="gris">Las rentas futuras no se muestran hasta su vencimiento. Los pagos se aplican del cargo más antiguo al más nuevo.</p>
</div>
</body>
</html>
