@php
    $m = fn ($v) => '$' . number_format((float) $v, 2);
    $f = fn ($v) => $v ? \Carbon\Carbon::parse($v)->format('d/m/Y') : '—';
    $estatus = ['emitida' => 'Emitida', 'aceptada' => 'Aceptada', 'rechazada' => 'Rechazada', 'en_proceso' => 'En proceso',
        'terminada' => 'Terminada (por verificar)', 'verificada' => 'Verificada', 'cancelada' => 'Cancelada'][$ot->status] ?? $ot->status;
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<style>
    @page { margin: 28px 34px; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 9.5px; color: #222; }
    table { border-collapse: collapse; width: 100%; }
    h1 { font-size: 15px; color: #083CAE; margin: 0; }
    h2 { font-size: 10px; color: #083CAE; margin: 14px 0 4px; border-bottom: 1px solid #083CAE; padding-bottom: 2px; }
    .datos td { padding: 3px 4px; vertical-align: top; } .datos .k { color: #555; width: 22%; }
    .r { text-align: right; } .b { font-weight: bold; }
    .caja { border: 1px solid #ccc; padding: 8px; min-height: 60px; white-space: pre-wrap; line-height: 1.45; }
    .firmas td { text-align: center; padding-top: 55px; width: 50%; }
    .linea { border-top: 1px solid #333; margin: 0 30px; padding-top: 3px; }
    .sello { display: inline-block; padding: 2px 8px; border: 1px solid #083CAE; color: #083CAE; font-weight: bold; }
</style>
</head>
<body>
<table>
    <tr>
        @if($logo)<td style="width: 95px;"><img src="{{ $logo }}" style="max-width: 90px; max-height: 55px;"></td>@endif
        <td><h1>ORDEN DE TRABAJO</h1><div style="font-size: 10px;" class="b">{{ $empresa?->razon_social ?? $empresa?->nombre_comercial }}</div><div>{{ $empresa?->rfc }}</div></td>
        <td class="r" style="width: 190px;">Folio <b>{{ $ot->folio }}</b><br>Contrato <b>{{ $sc->folio }}</b><br>Emitida {{ $f($ot->fecha_emision) }}<br><span class="sello">{{ $estatus }}</span></td>
    </tr>
</table>

<h2>DATOS</h2>
<table class="datos">
    <tr><td class="k">Contratista</td><td class="b">{{ $a->contratista?->nombre_comercial }} {{ $a->contratista?->proveedor?->rfc ? '· RFC ' . $a->contratista->proveedor->rfc : '' }}</td></tr>
    <tr><td class="k">Proyecto</td><td>{{ $a->proyecto?->nombre }}</td></tr>
    <tr><td class="k">Trabajo</td><td class="b">{{ $ot->titulo }}</td></tr>
    <tr><td class="k">Ubicación</td><td>{{ $ot->ubicacion ?: '—' }}</td></tr>
    <tr><td class="k">Prioridad</td><td>{{ ucfirst($ot->prioridad) }}</td></tr>
    <tr><td class="k">Plazo</td><td>Inicio {{ $f($ot->fecha_inicio) }} · Compromiso {{ $f($ot->fecha_fin) }}@if($dias_atraso > 0) · <b style="color:#b91c1c;">{{ $dias_atraso }} días de atraso</b>@endif</td></tr>
    @if($ot->monto_estimado !== null)<tr><td class="k">Monto estimado</td><td>{{ $m($ot->monto_estimado) }} (sin IVA; se paga por estimación con los precios del contrato)</td></tr>@endif
</table>

<h2>DESCRIPCIÓN E INSTRUCCIONES</h2>
<div class="caja">{{ $ot->descripcion ?: $ot->titulo }}@if($ot->observaciones)

Observaciones: {{ $ot->observaciones }}@endif</div>

@if($ot->fecha_aceptacion || $ot->motivo_rechazo)
<h2>RESPUESTA DEL CONTRATISTA</h2>
<table class="datos">
    @if($ot->fecha_aceptacion)<tr><td class="k">Aceptada</td><td>{{ $f($ot->fecha_aceptacion) }}</td></tr>@endif
    @if($ot->motivo_rechazo)<tr><td class="k">Rechazo</td><td>{{ $ot->motivo_rechazo }}</td></tr>@endif
    @if($ot->fecha_terminacion)<tr><td class="k">Terminada</td><td>{{ $f($ot->fecha_terminacion) }} · avance {{ $ot->avance }}%</td></tr>@endif
    @if($ot->reporte_contratista)<tr><td class="k">Reporte</td><td>{{ $ot->reporte_contratista }}</td></tr>@endif
</table>
@endif

@if($ot->verificada_at || $ot->observaciones_verificacion)
<h2>VERIFICACIÓN DE LA OBRA</h2>
<table class="datos">
    @if($ot->verificada_at)<tr><td class="k">Verificada</td><td>{{ $f($ot->verificada_at) }} por {{ $usuarios[$ot->verificada_por] ?? '—' }}</td></tr>@endif
    @if($ot->regresos)<tr><td class="k">Retrabajos</td><td>Regresada {{ $ot->regresos }} {{ $ot->regresos == 1 ? 'vez' : 'veces' }}</td></tr>@endif
    @if($ot->observaciones_verificacion)<tr><td class="k">Observaciones</td><td>{{ $ot->observaciones_verificacion }}</td></tr>@endif
</table>
@endif

<table class="firmas">
    <tr>
        <td><div class="linea">Emite: {{ $usuarios[$ot->created_by] ?? 'Residente de obra' }}</div></td>
        <td><div class="linea">Recibe: {{ $a->contratista?->nombre_comercial }}</div></td>
    </tr>
</table>
</body>
</html>
