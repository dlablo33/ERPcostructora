@php
    $m = fn ($v) => '$' . number_format((float) $v, 2);
    $f = fn ($v) => $v ? \Carbon\Carbon::parse($v)->format('d/m/Y') : '';
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<style>
    @page { margin: 22px 26px 30px 26px; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 8px; color: #222; }
    table { border-collapse: collapse; width: 100%; }
    h1 { font-size: 14px; color: #083CAE; margin: 0; }
    h2 { font-size: 9.5px; color: #083CAE; margin: 10px 0 3px; }
    .t th { background: #083CAE; color: #fff; padding: 3px; font-size: 7.5px; }
    .t td { border-bottom: 1px solid #ddd; padding: 2px 3px; }
    .r { text-align: right; } .c { text-align: center; } .b { font-weight: bold; }
    .tot td { background: #eef2fb; font-weight: bold; }
    .pie { position: fixed; bottom: -18px; left: 0; right: 0; font-size: 7px; color: #777; text-align: center; }
</style>
</head>
<body>
<div class="pie">Estado de cuenta · {{ $contratista->nombre_comercial }} · generado {{ now()->format('d/m/Y H:i') }}</div>
<table>
    <tr>
        @if($logo)<td style="width: 90px;"><img src="{{ $logo }}" style="max-width: 85px; max-height: 50px;"></td>@endif
        <td><h1>ESTADO DE CUENTA DE CONTRATISTA</h1><div class="b">{{ $empresa?->razon_social ?? $empresa?->nombre_comercial }}</div></td>
        <td class="r" style="width: 260px;">
            <div class="b" style="font-size: 10px;">{{ $contratista->nombre_comercial }}</div>
            <div>{{ $contratista->codigo }} {{ $contratista->rfc ? '· RFC ' . $contratista->rfc : '' }}</div>
            <div>Periodo: {{ $desde ? $f($desde) : 'inicio' }} al {{ $hasta ? $f($hasta) : 'hoy' }}</div>
        </td>
    </tr>
</table>

<h2>CONTRATOS</h2>
<table class="t">
    <tr><th>Contrato</th><th>Proyecto</th><th>Estatus</th><th class="r">Monto vigente</th><th class="r">Estimado</th><th class="r">Avance</th>
        <th class="r">Pagado</th><th class="r">Por pagar</th><th class="r">Anticipo x amortizar</th><th class="r">Fondo x devolver</th><th class="r">En Tesorería</th></tr>
    @foreach($contratos as $c)
        <tr><td>{{ $c['folio'] }}</td><td>{{ $c['proyecto'] }}</td><td class="c">{{ $c['estatus'] }}</td><td class="r">{{ $m($c['monto_vigente']) }}</td>
            <td class="r">{{ $m($c['estimado_autorizado']) }}</td><td class="r">{{ number_format($c['avance_fisico'], 1) }}%</td><td class="r">{{ $m($c['pagado_total']) }}</td>
            <td class="r">{{ $m($c['por_pagar']) }}</td><td class="r">{{ $m($c['anticipo_por_amortizar']) }}</td><td class="r">{{ $m($c['fondo_retenido'] - $c['fondo_devuelto']) }}</td>
            <td class="r">{{ $m($c['en_tesoreria']) }}</td></tr>
    @endforeach
    <tr class="tot"><td colspan="3">Totales</td><td class="r">{{ $m($totales['monto_vigente']) }}</td><td class="r">{{ $m($totales['estimado_autorizado']) }}</td><td></td>
        <td class="r">{{ $m($totales['pagado_total']) }}</td><td class="r">{{ $m($totales['por_pagar']) }}</td><td class="r">{{ $m($totales['anticipo_por_amortizar']) }}</td>
        <td class="r">{{ $m($totales['fondo_por_devolver']) }}</td><td class="r">{{ $m($totales['en_tesoreria']) }}</td></tr>
</table>
@if(!count($contratos))<div style="padding: 6px; color: #777;">Sin contratos.</div>@endif

<h2>MOVIMIENTOS</h2>
<table class="t">
    <tr><th style="width: 9%;">Fecha</th><th style="width: 14%;">Referencia</th><th>Descripción</th><th class="r" style="width: 11%;">Cargo</th><th class="r" style="width: 11%;">Abono</th><th class="r" style="width: 11%;">Saldo</th></tr>
    <tr><td colspan="5" class="b">Saldo inicial</td><td class="r b">{{ $m($saldo_inicial) }}</td></tr>
    @foreach($movimientos as $l)
        <tr><td class="c">{{ $f($l['fecha']) }}</td><td>{{ $l['referencia'] }}</td><td>{{ $l['descripcion'] }}</td>
            <td class="r">{{ $l['cargo'] ? $m($l['cargo']) : '' }}</td><td class="r">{{ $l['abono'] ? $m($l['abono']) : '' }}</td><td class="r">{{ $m($l['saldo']) }}</td></tr>
    @endforeach
    <tr class="tot"><td colspan="3">Saldo final por pagar</td><td class="r">{{ $m($cargos) }}</td><td class="r">{{ $m($abonos) }}</td><td class="r">{{ $m($saldo_final) }}</td></tr>
</table>
<div style="margin-top: 6px; color: #555;">Cargo: lo que la empresa adeuda al contratista (anticipo pactado, neto de estimaciones autorizadas, fondo liberado y gastos). Abono: pagos aplicados. El fondo de garantía retenido no forma parte del saldo hasta que se libera.</div>
</body>
</html>
