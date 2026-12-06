@php
    $m = fn ($v) => '$' . number_format((float) $v, 2);
    $q = fn ($v) => rtrim(rtrim(number_format((float) $v, 4), '0'), '.');
    $f = fn ($v) => $v ? \Carbon\Carbon::parse($v)->format('d/m/Y') : '';
    $tasa = (float) $sc->iva_tasa;
    $acumImporte = 0;
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<style>
    @page { margin: 18px 22px 30px 22px; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 8px; color: #222; }
    table { border-collapse: collapse; width: 100%; }
    .enc td { vertical-align: top; }
    .titulo { font-size: 14px; font-weight: bold; color: #083CAE; }
    .caja { border: 1px solid #083CAE; padding: 4px 6px; }
    .datos td { padding: 2px 4px; }
    .datos .k { color: #555; width: 15%; }
    .grid th { background: #083CAE; color: #fff; padding: 3px; font-size: 7.5px; }
    .grid td { border-bottom: 1px solid #ddd; padding: 2px 3px; }
    .r { text-align: right; } .c { text-align: center; }
    .tot td { padding: 2px 6px; }
    .tot .neto td { border-top: 1.5px solid #083CAE; font-weight: bold; font-size: 10px; color: #083CAE; }
    .firmas td { text-align: center; padding-top: 34px; width: 33%; }
    .firmas .linea { border-top: 1px solid #333; margin: 0 20px; padding-top: 3px; }
    .sello { font-size: 9px; font-weight: bold; padding: 2px 8px; border: 1.5px solid; display: inline-block; }
    .pie { position: fixed; bottom: -18px; left: 0; right: 0; font-size: 7px; color: #777; text-align: center; }
</style>
</head>
<body>
<div class="pie">{{ $sc->folio }} · Estimación {{ $e->numero }} · Generado {{ now()->format('d/m/Y H:i') }}</div>

<table class="enc">
    <tr>
        @if($logo)<td style="width: 90px;"><img src="{{ $logo }}" style="max-width: 90px; max-height: 55px;"></td>@endif
        <td>
            <div class="titulo">ESTIMACIÓN No. {{ $e->numero }}</div>
            <div style="font-size: 10px; font-weight: bold;">{{ $empresa?->razon_social ?? $empresa?->nombre_comercial }}</div>
            <div>{{ $empresa?->rfc }}</div>
        </td>
        <td style="width: 200px; text-align: right;">
            @php $col = ['borrador' => '#777', 'revisada' => '#0891b2', 'autorizada' => '#16a34a', 'pagada' => '#083CAE', 'cancelada' => '#dc2626'][$e->estatus] ?? '#333'; @endphp
            <span class="sello" style="color: {{ $col }}; border-color: {{ $col }};">{{ mb_strtoupper($e->estatus) }}</span>
            <div style="margin-top: 4px;">Contrato <b>{{ $sc->folio }}</b></div>
            <div>Periodo: <b>{{ $f($e->periodo_inicio) }} al {{ $f($e->periodo_fin) }}</b></div>
            @if($e->factura)<div>Factura: {{ $e->factura }}</div>@endif
        </td>
    </tr>
</table>

<table class="datos caja" style="margin-top: 6px;">
    <tr><td class="k">Contratista</td><td><b>{{ $a->contratista?->nombre_comercial }}</b> {{ $a->contratista?->proveedor?->rfc ? '· RFC ' . $a->contratista->proveedor->rfc : '' }}</td>
        <td class="k">Proyecto</td><td><b>{{ $a->proyecto?->nombre }}</b></td></tr>
    <tr><td class="k">Objeto</td><td>{{ $sc->objeto }}</td>
        <td class="k">Plazo</td><td>{{ $f($sc->fecha_inicio) }} al {{ $f($edo['fin_vigente']) }}@if($edo['fin_vigente'] !== $sc->fecha_fin) (original {{ $f($sc->fecha_fin) }})@endif</td></tr>
    <tr><td class="k">Monto contratado</td><td>{{ $m($edo['monto_vigente']) }} + IVA @if(abs($edo['convenios']) > 0.005) (original {{ $m($edo['monto_original']) }}) @endif</td>
        <td class="k">Avance autorizado</td><td>{{ number_format($edo['avance_fisico'], 2) }}%</td></tr>
</table>

<div style="margin-top: 8px; font-weight: bold; color: #083CAE;">GENERADOR</div>
<table class="grid">
    <thead>
        <tr>
            <th style="width: 7%;">Clave</th><th>Descripción</th><th style="width: 5%;">Unidad</th><th style="width: 8%;">Contratado</th>
            <th style="width: 8%;">Anterior</th><th style="width: 8%;">Esta estimación</th><th style="width: 8%;">Acumulado</th><th style="width: 7%;">Por estimar</th>
            <th style="width: 8%;">P.U.</th><th style="width: 9%;">Importe</th>
        </tr>
    </thead>
    <tbody>
        @foreach($lineas as $l)
            @php $ant = (float) ($previas[$l->id] ?? 0); @endphp
            <tr>
                <td>{{ $l->clave }}</td>
                <td>{{ $l->descripcion }}@if($l->observaciones)<br><i style="color: #666;">{{ $l->observaciones }}</i>@endif</td>
                <td class="c">{{ $l->unidad }}</td>
                <td class="r">{{ $q($l->contratado) }}</td>
                <td class="r">{{ $q($ant) }}</td>
                <td class="r"><b>{{ $q($l->cantidad) }}</b></td>
                <td class="r">{{ $q($ant + $l->cantidad) }}</td>
                <td class="r">{{ $q($l->contratado - $ant - $l->cantidad) }}</td>
                <td class="r">{{ $m($l->precio_unitario) }}</td>
                <td class="r">{{ $m($l->importe) }}</td>
            </tr>
        @endforeach
    </tbody>
</table>

<table style="margin-top: 8px;">
    <tr>
        <td style="width: 55%; vertical-align: top;">
            @if($e->observaciones)<div class="caja"><b>Observaciones:</b> {{ $e->observaciones }}</div>@endif
            <table class="tot" style="margin-top: 6px; width: 90%;">
                <tr><td colspan="2" style="font-weight: bold; color: #083CAE;">Resumen del contrato</td></tr>
                <tr><td>Estimado autorizado acumulado</td><td class="r">{{ $m($edo['estimado_autorizado']) }}</td></tr>
                <tr><td>Por estimar</td><td class="r">{{ $m($edo['por_estimar']) }}</td></tr>
                <tr><td>Anticipo pagado / por amortizar</td><td class="r">{{ $m($edo['anticipo_pagado']) }} / {{ $m($edo['anticipo_por_amortizar']) }}</td></tr>
                <tr><td>Fondo de garantía retenido</td><td class="r">{{ $m($edo['fondo_retenido']) }}</td></tr>
            </table>
        </td>
        <td style="vertical-align: top;">
            <table class="tot caja">
                <tr><td>Importe de trabajos ejecutados</td><td class="r"><b>{{ $m($e->importe) }}</b></td></tr>
                <tr><td>IVA {{ rtrim(rtrim(number_format($tasa, 2), '0'), '.') }}%</td><td class="r">{{ $m($e->iva) }}</td></tr>
                <tr><td>Subtotal</td><td class="r">{{ $m($e->importe + $e->iva) }}</td></tr>
                @if($e->amortizacion_anticipo > 0)<tr><td>(−) Amortización de anticipo {{ number_format($sc->anticipo_porcentaje, 2) }}%</td><td class="r">{{ $m($e->amortizacion_anticipo) }}</td></tr>
                <tr><td>(−) IVA de la amortización</td><td class="r">{{ $m($e->iva_amortizacion) }}</td></tr>@endif
                @if($e->fondo_garantia > 0)<tr><td>(−) Fondo de garantía {{ number_format($sc->fondo_garantia_porcentaje, 2) }}%</td><td class="r">{{ $m($e->fondo_garantia) }}</td></tr>@endif
                @if($e->retencion_isr > 0)<tr><td>(−) Retención ISR</td><td class="r">{{ $m($e->retencion_isr) }}</td></tr>@endif
                @if($e->retencion_iva > 0)<tr><td>(−) Retención IVA</td><td class="r">{{ $m($e->retencion_iva) }}</td></tr>@endif
                @if($e->pena > 0)<tr><td>(−) Pena por atraso ({{ $e->dias_atraso }} días)</td><td class="r">{{ $m($e->pena) }}</td></tr>@endif
                <tr class="neto"><td>NETO A PAGAR</td><td class="r">{{ $m($e->neto) }}</td></tr>
            </table>
        </td>
    </tr>
</table>

<table class="firmas">
    <tr>
        <td><div class="linea">ELABORÓ (CONTRATISTA)<br>{{ $a->contratista?->nombre_comercial }}</div></td>
        <td><div class="linea">REVISÓ (RESIDENTE)<br>{{ $usuarios[$e->revisada_por] ?? '' }} {{ $e->revisada_at ? '· ' . $f($e->revisada_at) : '' }}</div></td>
        <td><div class="linea">AUTORIZÓ<br>{{ $usuarios[$e->autorizada_por] ?? '' }} {{ $e->autorizada_at ? '· ' . $f($e->autorizada_at) : '' }}</div></td>
    </tr>
</table>
</body>
</html>
