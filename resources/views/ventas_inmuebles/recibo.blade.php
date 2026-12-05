<!DOCTYPE html>
<html lang="es"><head><meta charset="utf-8"><title>Recibo {{ $v->folio }}-{{ $c->id }}</title></head>
<body><div class="hoja">
@php $fmt = fn ($x) => '$' . number_format((float) $x, 2); @endphp
@include('ventas_inmuebles._impresion', ['titulo' => 'RECIBO DE PAGO', 'subtitulo' => 'No. ' . $v->folio . '-' . str_pad($c->id, 5, '0', STR_PAD_LEFT) . ' · ' . $c->fecha->format('d/m/Y')])
@if($c->anulado_at)<p class="rojo b" style="font-size:16px">ANULADO: {{ $c->motivo_anulacion }}</p>@endif
<p style="font-size:14px;margin-top:18px">Recibimos de <b>{{ $v->comprador->nombre }}</b>@if($v->comprador->rfc) (RFC {{ $v->comprador->rfc }})@endif la cantidad de
    <b>{{ $fmt($c->monto) }}</b> ({{ \App\Support\NumeroLetras::pesos($c->monto) }}) por concepto de pago a cuenta de la compraventa del inmueble
    <b>{{ $v->inmueble->nombre ?: $v->inmueble->clave }}</b> ({{ $v->inmueble->clave }}){{ $v->inmueble->direccion() ? ', ubicado en ' . $v->inmueble->direccion() : '' }}.</p>
<div class="caja">
    <div><span class="gris">Forma de pago:</span> {{ $cat['formas_cobro'][$c->forma] ?? $c->forma }}</div>
    <div><span class="gris">Referencia:</span> {{ $c->referencia ?: '—' }}</div>
    <div><span class="gris">Venta:</span> {{ $v->folio }}</div>
    <div><span class="gris">Precio de venta:</span> {{ $fmt($v->precio_venta) }}</div>
    <div><span class="gris">Total pagado a la fecha:</span> <b class="verde">{{ $fmt($ec['cobrado']) }}</b></div>
    <div><span class="gris">Saldo pendiente:</span> <b>{{ $fmt(max(0, $ec['saldo'])) }}</b></div>
</div>
@if($c->notas)<p class="gris">{{ $c->notas }}</p>@endif
<table style="margin-top:60px"><tr>
    <td style="border:0;width:50%;text-align:center"><div style="border-top:1px solid #9ca3af;margin:0 30px;padding-top:4px">Recibió<br>{{ $c->creador?->name }}</div></td>
    <td style="border:0;width:50%;text-align:center"><div style="border-top:1px solid #9ca3af;margin:0 30px;padding-top:4px">Entregó<br>{{ $v->comprador->nombre }}</div></td>
</tr></table>
<p class="gris" style="margin-top:30px;font-size:10px">Este recibo no es un comprobante fiscal. La factura (CFDI) se emite conforme a lo pactado en el contrato.</p>
</div></body></html>
