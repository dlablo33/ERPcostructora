{{-- Carátula de estimación y números generadores (para imprimir y entregar a la dependencia) --}}
@php
    $m = fn ($v) => '$' . number_format((float) $v, 2);
    $q = fn ($v) => rtrim(rtrim(number_format((float) $v, 4), '0'), '.');
    $f = fn ($v) => $v ? \Carbon\Carbon::parse($v)->format('d/m/Y') : '—';
    $base = (float) $e->importe + (float) $e->ajuste_costos;
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Estimación {{ $e->numero }} · {{ $c->numero_contrato ?: $c->folio }}</title>
    <style>
        body { font-family: Arial, Helvetica, sans-serif; font-size: 11px; color: #222; margin: 24px; }
        h1 { font-size: 16px; color: #083CAE; margin: 0 0 4px; }
        h2 { font-size: 13px; color: #083CAE; margin: 18px 0 6px; border-bottom: 2px solid #083CAE; padding-bottom: 3px; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #083CAE; color: #fff; font-weight: 600; padding: 5px; text-align: left; }
        td { padding: 4px 5px; border-bottom: 1px solid #e3e3e3; vertical-align: top; }
        .r { text-align: right; white-space: nowrap; }
        .datos td { border: none; padding: 2px 6px; }
        .tot td { font-weight: 700; border-top: 2px solid #083CAE; }
        .firmas { display: flex; gap: 30px; margin-top: 60px; }
        .firmas div { flex: 1; border-top: 1px solid #333; text-align: center; padding-top: 4px; }
        .nota { color: #666; font-size: 10px; }
        @media print { .no-print { display: none; } body { margin: 10mm; } }
    </style>
</head>
<body>
    <div class="no-print" style="text-align:right;margin-bottom:10px"><button onclick="window.print()">Imprimir</button></div>
    <h1>{{ $e->tipo === 'ajuste' ? 'Estimación de ajuste de costos' : 'Estimación de obra' }} No. {{ $e->numero }}</h1>
    <table class="datos">
        <tr><td><b>Contratista:</b> {{ $empresa->razon_social ?? '' }} {{ !empty($empresa->rfc) ? '· RFC ' . $empresa->rfc : '' }}</td><td><b>Contrato:</b> {{ $c->numero_contrato }} ({{ $c->folio }})</td></tr>
        <tr><td><b>Dependencia:</b> {{ $cliente->razon_social ?? '' }}</td><td><b>Periodo:</b> {{ $f($e->periodo_inicio) }} al {{ $f($e->periodo_fin) }}</td></tr>
        <tr><td><b>Obra:</b> {{ $c->objeto }}</td><td><b>Proyecto:</b> {{ $proyecto->codigo ?? '' }} {{ $proyecto->nombre ?? '' }}</td></tr>
        <tr><td><b>Monto vigente:</b> {{ $m($monto) }} sin IVA</td><td><b>Plazo:</b> {{ $f($c->fecha_inicio) }} al {{ $f($c->fecha_fin) }} · <b>Estatus:</b> {{ $e->estatus }}</td></tr>
    </table>

    @if ($e->tipo === 'obra')
        <h2>Números generadores</h2>
        <table>
            <thead><tr><th>Clave</th><th>Concepto</th><th>Unidad</th><th class="r">Contratado</th><th class="r">Anterior</th><th class="r">Esta estimación</th><th class="r">Acumulado</th><th class="r">P.U.</th><th class="r">Importe</th></tr></thead>
            <tbody>
                @foreach ($lineas as $l)
                    @php $ant = (float) ($previas[$l->id] ?? 0); @endphp
                    <tr>
                        <td>{{ $l->clave }}</td>
                        <td>{{ $l->descripcion }}@if ($l->observaciones)<div class="nota">{{ $l->observaciones }}</div>@endif</td>
                        <td>{{ $l->unidad }}</td>
                        <td class="r">{{ $q($l->contratado) }}</td>
                        <td class="r">{{ $q($ant) }}</td>
                        <td class="r">{{ $q($l->cantidad) }}</td>
                        <td class="r">{{ $q($ant + (float) $l->cantidad) }}</td>
                        <td class="r">{{ $m($l->precio_unitario) }}</td>
                        <td class="r">{{ $m($l->importe) }}</td>
                    </tr>
                @endforeach
                <tr class="tot"><td colspan="8" class="r">Importe de la estimación</td><td class="r">{{ $m($e->importe) }}</td></tr>
            </tbody>
        </table>
    @else
        <h2>Diferencias de ajuste de costos</h2>
        <table>
            <thead><tr><th>Estimación</th><th class="r">Importe</th><th class="r">Factor aplicado</th><th class="r">Factor autorizado</th><th class="r">Ajuste</th></tr></thead>
            <tbody>
                @foreach ($detalleAjuste as $r)
                    <tr><td>{{ $r['numero'] }}</td><td class="r">{{ $m($r['importe']) }}</td><td class="r">{{ number_format($r['factor_aplicado'] * 100, 4) }} %</td>
                        <td class="r">{{ number_format($r['factor_vigente'] * 100, 4) }} %</td><td class="r">{{ $m($r['monto']) }}</td></tr>
                @endforeach
            </tbody>
        </table>
        <p class="nota">El ajuste excluye la parte de la obra cubierta por el anticipo ({{ $q($c->anticipo_porcentaje) }} %).</p>
    @endif

    <h2>Carátula</h2>
    <table style="max-width:520px;margin-left:auto">
        <tr><td>Importe de obra ejecutada</td><td class="r">{{ $m($e->importe) }}</td></tr>
        @if ((float) $e->ajuste_costos != 0)<tr><td>Ajuste de costos{{ $e->tipo === 'obra' ? ' (factor ' . number_format($e->factor_ajuste * 100, 4) . ' %)' : '' }}</td><td class="r">{{ $m($e->ajuste_costos) }}</td></tr>@endif
        <tr><td>Subtotal</td><td class="r">{{ $m($base) }}</td></tr>
        <tr><td>IVA {{ $q($c->iva_tasa) }} %</td><td class="r">{{ $m($e->iva) }}</td></tr>
        <tr><td><b>Total estimación</b></td><td class="r"><b>{{ $m($base + (float) $e->iva) }}</b></td></tr>
        <tr><td>Amortización de anticipo ({{ $q($c->anticipo_porcentaje) }} %)</td><td class="r">− {{ $m($e->amortizacion_anticipo) }}</td></tr>
        <tr><td>IVA de la amortización</td><td class="r">− {{ $m($e->iva_amortizacion) }}</td></tr>
        @foreach ($retenciones as $r)<tr><td>{{ $r['nombre'] }} ({{ $q($r['porcentaje']) }} %)</td><td class="r">− {{ $m($r['monto']) }}</td></tr>@endforeach
        @if ((float) $e->pena > 0)<tr><td>Penas por atraso{{ $e->dias_atraso ? ' (' . $e->dias_atraso . ' días)' : '' }}</td><td class="r">− {{ $m($e->pena) }}</td></tr>@endif
        <tr class="tot"><td>Líquido a pagar</td><td class="r">{{ $m($e->neto) }}</td></tr>
    </table>
    <p class="nota">Acumulado autorizado anterior: {{ $m($acumPrevio) }} · Acumulado con esta estimación: {{ $m($acumPrevio + (float) $e->importe) }}
        ({{ $monto > 0 ? number_format(($acumPrevio + (float) $e->importe) / $monto * 100, 2) : 0 }} % del monto vigente).
        @if ($e->fecha_presentacion) Presentada el {{ $f($e->fecha_presentacion) }}. @endif
        @if ($e->fecha_autorizacion) Autorizada el {{ $f($e->fecha_autorizacion) }}; pago a más tardar el {{ $f($e->fecha_limite_pago) }}. @endif
    </p>
    @if ($e->observaciones)<p><b>Observaciones:</b> {{ $e->observaciones }}</p>@endif

    <div class="firmas">
        <div>Superintendente de construcción<br>{{ $empresa->razon_social ?? '' }}</div>
        <div>Residente de obra<br>{{ $cliente->razon_social ?? '' }}</div>
        <div>Supervisión</div>
    </div>
</body>
</html>
