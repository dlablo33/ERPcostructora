@php
    $i = $a->inmueble; $q = $a->inquilino;
    $d2 = fn ($v) => '$' . number_format((float) $v, 2);
    $arrendador = $empresa->razon_social ?? 'LA ARRENDADORA';
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Recibo {{ $c->folio }}</title>
    <style>
        body{font-family:Arial,sans-serif;color:#111;margin:0;padding:32px;font-size:13px}
        .hoja{max-width:720px;margin:0 auto;border:1px solid #ddd;border-radius:10px;padding:28px}
        .enc{display:flex;justify-content:space-between;align-items:flex-start;border-bottom:2px solid #0f766e;padding-bottom:12px;margin-bottom:16px}
        h1{font-size:18px;margin:0;color:#0f766e} .gris{color:#666;font-size:12px} .monto{font-size:22px;font-weight:bold;text-align:right}
        table{width:100%;border-collapse:collapse;margin-top:12px} th,td{border-bottom:1px solid #e5e7eb;padding:6px 4px;text-align:left} th{font-size:11px;color:#666;text-transform:uppercase}
        .der{text-align:right} .anulado{color:#b91c1c;font-weight:bold;border:2px solid #b91c1c;display:inline-block;padding:4px 10px;border-radius:6px;margin-bottom:10px}
        .firma{margin-top:56px;width:260px;border-top:1px solid #111;text-align:center;padding-top:6px;font-size:12px}
        .botones{max-width:720px;margin:0 auto 12px;text-align:right} .botones button{padding:6px 14px;border:0;border-radius:6px;background:#0f766e;color:#fff;cursor:pointer}
        .nota{font-size:11px;color:#666;margin-top:14px}
        @media print{.botones{display:none} body{padding:0} .hoja{border:0}}
    </style>
</head>
<body>
<div class="botones"><button onclick="window.print()">Imprimir</button></div>
<div class="hoja">
    <div class="enc">
        <div>
            <h1>Recibo de pago {{ $c->folio }}</h1>
            <div class="gris">{{ $arrendador }}{{ !empty($empresa->rfc) ? ' · RFC ' . $empresa->rfc : '' }}</div>
        </div>
        <div>
            <div class="gris der">{{ $c->fecha->locale('es')->isoFormat('D [de] MMMM [de] YYYY') }}</div>
            <div class="monto">{{ $d2($c->monto) }}</div>
        </div>
    </div>
    @if($c->anulado_at)<div class="anulado">ANULADO: {{ $c->motivo_anulacion }}</div>@endif
    <p>Recibimos de <b>{{ $q->nombre }}</b> la cantidad de <b>{{ $d2($c->monto) }} ({{ \App\Support\NumeroLetras::pesos((float) $c->monto) }})</b>
        por {{ mb_strtolower(\App\Models\Arrendamiento::FORMAS_COBRO[$c->forma]['nombre'] ?? $c->forma) }}{{ $c->referencia ? ' (referencia ' . $c->referencia . ')' : '' }},
        a cuenta del contrato de arrendamiento <b>{{ $a->folio }}</b> del inmueble {{ $i->nombre ?: $i->clave }}{{ $i->direccion() ? ', ' . $i->direccion() : '' }}.</p>
    <table>
        <thead><tr><th>Concepto</th><th>Vencimiento</th><th class="der">Aplicado</th></tr></thead>
        <tbody>
            @foreach($c->aplicaciones as $ap)
                <tr><td>{{ $ap->cargo?->concepto }}</td><td>{{ $ap->cargo?->fecha_vencimiento?->format('d/m/Y') }}</td><td class="der">{{ $d2($ap->monto) }}</td></tr>
            @endforeach
        </tbody>
    </table>
    <p class="nota">Saldo vencido a la fecha de impresión: <b>{{ $d2($ec['totales']['vencido']) }}</b>. Este recibo no es un comprobante fiscal: el CFDI de cada renta se emite por separado.</p>
    <div class="firma">Recibió · {{ $arrendador }}</div>
</div>
</body>
</html>
