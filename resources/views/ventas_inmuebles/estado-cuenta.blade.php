<!DOCTYPE html>
<html lang="es"><head><meta charset="utf-8"><title>Estado de cuenta {{ $v->folio }}</title></head>
<body><div class="hoja">
@php $fmt = fn ($x) => '$' . number_format((float) $x, 2); $f = fn ($d) => $d ? \Carbon\Carbon::parse($d)->format('d/m/Y') : ''; @endphp
@include('ventas_inmuebles._impresion', ['titulo' => 'ESTADO DE CUENTA', 'subtitulo' => $v->folio . ' · al ' . now()->format('d/m/Y')])
<div class="caja">
    <div><span class="gris">Comprador:</span> <b>{{ $v->comprador->nombre }}</b></div>
    <div><span class="gris">Inmueble:</span> <b>{{ $v->inmueble->nombre ?: $v->inmueble->clave }}</b> ({{ $v->inmueble->clave }})</div>
    <div><span class="gris">Teléfono:</span> {{ $v->comprador->telefono ?: '—' }}</div>
    <div><span class="gris">Ubicación:</span> {{ $v->inmueble->direccion() ?: ($v->inmueble->proyecto->nombre ?? '—') }}</div>
    <div><span class="gris">Estatus:</span> {{ $cat['estatus'][$v->estatus]['nombre'] }}</div>
    <div><span class="gris">Forma de pago:</span> {{ $cat['formas_pago'][$v->forma_pago] ?? $v->forma_pago }}@if($v->monto_credito > 0) · crédito {{ $fmt($v->monto_credito) }}@endif</div>
</div>
<table style="margin-top:14px"><tr>
    <td><span class="gris">Precio de venta</span><br><b style="font-size:15px">{{ $fmt($ec['precio']) }}</b></td>
    <td><span class="gris">Pagado</span><br><b style="font-size:15px" class="verde">{{ $fmt($ec['cobrado']) }}</b></td>
    <td><span class="gris">Saldo</span><br><b style="font-size:15px">{{ $fmt(max(0, $ec['saldo'])) }}</b></td>
    <td><span class="gris">Vencido</span><br><b style="font-size:15px" class="{{ $ec['vencido'] > 0 ? 'rojo' : '' }}">{{ $fmt($ec['vencido']) }}</b></td>
</tr></table>
<h2>Plan de pagos</h2>
<table><thead><tr><th>#</th><th>Concepto</th><th>Vence</th><th class="der">Monto</th><th class="der">Pagado</th><th class="der">Saldo</th><th>Estado</th></tr></thead><tbody>
@foreach($ec['filas'] as $p)
<tr><td class="gris">{{ $p['numero'] }}</td><td>{{ $p['concepto'] }}</td><td>{{ $f($p['fecha']) }}</td><td class="der">{{ $fmt($p['monto']) }}</td>
    <td class="der">{{ $p['pagado'] ? $fmt($p['pagado']) : '' }}</td><td class="der b">{{ $p['saldo'] > 0 ? $fmt($p['saldo']) : '' }}</td>
    <td class="{{ $p['estatus'] === 'vencido' ? 'rojo b' : ($p['estatus'] === 'pagado' ? 'verde' : '') }}">{{ ['pagado' => 'Pagado', 'parcial' => 'Parcial', 'vencido' => 'Vencido ' . $p['dias_vencido'] . ' días', 'pendiente' => 'Pendiente'][$p['estatus']] }}</td></tr>
@endforeach
<tr class="b"><td colspan="3">Total</td><td class="der">{{ $fmt($ec['total_plan']) }}</td><td class="der">{{ $fmt($ec['cobrado']) }}</td><td class="der">{{ $fmt(max(0, $ec['saldo'])) }}</td><td></td></tr>
</tbody></table>
<h2>Pagos recibidos</h2>
<table><thead><tr><th>Fecha</th><th>Forma</th><th>Referencia</th><th class="der">Monto</th></tr></thead><tbody>
@forelse($v->cobros->whereNull('anulado_at') as $c)
<tr><td>{{ $c->fecha->format('d/m/Y') }}</td><td>{{ $cat['formas_cobro'][$c->forma] ?? $c->forma }}</td><td>{{ $c->referencia }}</td><td class="der">{{ $fmt($c->monto) }}</td></tr>
@empty
<tr><td colspan="4" class="gris">Sin pagos.</td></tr>
@endforelse
</tbody></table>
@if($ec['siguiente'])<p style="margin-top:14px">Próximo pago: <b>{{ $ec['siguiente']['concepto'] }}</b> por <b>{{ $fmt($ec['siguiente']['saldo']) }}</b> el <b>{{ $f($ec['siguiente']['fecha']) }}</b>.</p>@endif
<p class="gris" style="font-size:10px;margin-top:20px">Asesor: {{ $v->asesor?->name ?? '—' }}. Cualquier aclaración sobre este estado de cuenta, comunícate con nosotros.</p>
</div></body></html>
