@php
    $m = fn ($v) => '$' . number_format((float) $v, 2);
    $f = fn ($v) => $v ? \Carbon\Carbon::parse($v)->format('d/m/Y') : '—';
    $noEjecutado = round($edo['monto_vigente'] - $edo['estimado_autorizado'], 2);
    $fondoPend = round($edo['fondo_retenido'] - $edo['fondo_devuelto'], 2);
    $anticipoPend = round($edo['anticipo_por_amortizar'] * (1 + $edo['iva_tasa'] / 100), 2);
    $saldo = round($edo['por_pagar'] + $fondoPend - $anticipoPend, 2);
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<style>
    @page { margin: 28px 34px; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #222; }
    table { border-collapse: collapse; width: 100%; }
    h1 { font-size: 15px; color: #083CAE; margin: 0; }
    h2 { font-size: 10px; color: #083CAE; margin: 12px 0 4px; border-bottom: 1px solid #083CAE; padding-bottom: 2px; }
    .datos td { padding: 2px 4px; } .datos .k { color: #555; width: 22%; }
    .t td, .t th { padding: 3px 5px; border-bottom: 1px solid #ddd; } .t th { background: #083CAE; color: #fff; font-size: 8px; }
    .r { text-align: right; } .b { font-weight: bold; }
    .total td { border-top: 1.5px solid #083CAE; font-weight: bold; font-size: 11px; color: #083CAE; }
    .firmas td { text-align: center; padding-top: 48px; width: 33%; }
    .linea { border-top: 1px solid #333; margin: 0 16px; padding-top: 3px; }
    p { text-align: justify; line-height: 1.45; }
</style>
</head>
<body>
<table>
    <tr>
        @if($logo)<td style="width: 95px;"><img src="{{ $logo }}" style="max-width: 90px; max-height: 55px;"></td>@endif
        <td><h1>FINIQUITO DE CONTRATO</h1><div style="font-size: 10px;" class="b">{{ $empresa?->razon_social ?? $empresa?->nombre_comercial }}</div><div>{{ $empresa?->rfc }}</div></td>
        <td class="r" style="width: 170px;">Contrato <b>{{ $sc->folio }}</b><br>Terminación: <b>{{ $f($sc->fecha_terminacion) }}</b><br>Emitido {{ now()->format('d/m/Y') }}</td>
    </tr>
</table>

<h2>DATOS DEL CONTRATO</h2>
<table class="datos">
    <tr><td class="k">Contratista</td><td class="b">{{ $a->contratista?->nombre_comercial }} {{ $a->contratista?->proveedor?->rfc ? '· RFC ' . $a->contratista->proveedor->rfc : '' }}</td></tr>
    <tr><td class="k">Proyecto</td><td>{{ $a->proyecto?->nombre }}</td></tr>
    <tr><td class="k">Objeto</td><td>{{ $sc->objeto }}</td></tr>
    <tr><td class="k">Plazo</td><td>{{ $f($sc->fecha_inicio) }} al {{ $f($edo['fin_vigente']) }} @if($edo['fin_vigente'] !== $sc->fecha_fin)(original {{ $f($sc->fecha_fin) }})@endif</td></tr>
    <tr><td class="k">Fianzas</td><td>Anticipo: {{ $sc->fianza_anticipo ?: '—' }} · Cumplimiento: {{ $sc->fianza_cumplimiento ?: '—' }} · Vicios ocultos: {{ $sc->fianza_vicios_ocultos ?: '—' }}</td></tr>
</table>

<h2>MONTOS (SIN IVA)</h2>
<table class="t">
    <tr><td>Monto original contratado</td><td class="r">{{ $m($edo['monto_original']) }}</td></tr>
    @foreach($convenios as $c)
        <tr><td>Convenio {{ $c->numero }} ({{ $c->tipo }}{{ $c->dias_plazo ? ', +' . $c->dias_plazo . ' días' : '' }}): {{ \Illuminate\Support\Str::limit($c->motivo, 80) }}</td><td class="r">{{ $m($c->importe) }}</td></tr>
    @endforeach
    <tr class="b"><td>Monto vigente</td><td class="r">{{ $m($edo['monto_vigente']) }}</td></tr>
    <tr><td>Trabajos ejecutados y estimados ({{ count($estimaciones) }} estimaciones, {{ number_format($edo['avance_fisico'], 2) }}%)</td><td class="r">{{ $m($edo['estimado_autorizado']) }}</td></tr>
    <tr><td>Monto no ejecutado (se cancela con este finiquito)</td><td class="r">{{ $m($noEjecutado) }}</td></tr>
</table>

<h2>LIQUIDACIÓN</h2>
<table class="t">
    <tr><th style="text-align: left;">Concepto</th><th class="r">Importe</th></tr>
    <tr><td>Anticipo otorgado (con IVA)</td><td class="r">{{ $m($edo['anticipo_pagado']) }}</td></tr>
    <tr><td>Anticipo amortizado (sin IVA) / por amortizar</td><td class="r">{{ $m($edo['anticipo_amortizado']) }} / {{ $m($edo['anticipo_por_amortizar']) }}</td></tr>
    <tr><td>Penas convencionales aplicadas</td><td class="r">{{ $m($edo['penas']) }}</td></tr>
    <tr><td>Retenciones de impuestos</td><td class="r">{{ $m($edo['retenciones']) }}</td></tr>
    <tr><td>Neto autorizado de estimaciones</td><td class="r">{{ $m($edo['neto_autorizado']) }}</td></tr>
    <tr><td>Pagado por estimaciones</td><td class="r">{{ $m($edo['pagado_estimaciones']) }}</td></tr>
    <tr><td>Estimaciones por pagar</td><td class="r">{{ $m($edo['por_pagar']) }}</td></tr>
    <tr><td>Fondo de garantía retenido / devuelto</td><td class="r">{{ $m($edo['fondo_retenido']) }} / {{ $m($edo['fondo_devuelto']) }}</td></tr>
    <tr><td>Fondo de garantía por devolver (liberable a partir del {{ $f($liberable) }})</td><td class="r">{{ $m($fondoPend) }}</td></tr>
    @if($anticipoPend > 0.005)<tr><td>(−) Anticipo no amortizado a reintegrar (con IVA)</td><td class="r">{{ $m($anticipoPend) }}</td></tr>@endif
    <tr class="total"><td>{{ $saldo < 0 ? 'SALDO A CARGO DEL CONTRATISTA' : 'SALDO A FAVOR DEL CONTRATISTA' }}</td><td class="r">{{ $m($saldo) }}</td></tr>
</table>
@if($edo['anticipo_por_amortizar'] > 0.005)
    <p style="color: #b91c1c;"><b>Atención:</b> queda anticipo sin amortizar por {{ $m($edo['anticipo_por_amortizar']) }} (sin IVA), que se compensa contra el saldo a su favor; si el saldo es negativo, el contratista debe reintegrarlo.</p>
@endif

<p>Las partes reconocen que con los importes anteriores quedan liquidadas las obligaciones derivadas del contrato {{ $sc->folio }}, con excepción del fondo de garantía, que se devolverá al vencer el periodo de garantía de {{ $sc->garantia_meses }} meses contado desde la terminación, siempre que no existan vicios ocultos ni reclamaciones pendientes.</p>

<table class="firmas">
    <tr>
        <td><div class="linea">EL CONTRATISTA<br>{{ $a->contratista?->nombre_comercial }}</div></td>
        <td><div class="linea">RESIDENTE DE OBRA</div></td>
        <td><div class="linea">POR LA EMPRESA<br>{{ $empresa?->razon_social }}</div></td>
    </tr>
</table>
</body>
</html>
