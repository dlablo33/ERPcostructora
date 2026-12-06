@php
    $p = $d['presupuesto'];
    $m = fn ($v, $dec = 2) => '$' . number_format((float) $v, $dec);
    $n = fn ($v, $dec = 2) => number_format((float) $v, $dec);
    $titulos = ['catalogo' => 'Catálogo de conceptos', 'analisis' => 'Análisis de precios unitarios', 'basicos' => 'Análisis de básicos', 'explosion' => 'Explosión de insumos',
        'fsr' => 'Factor de salario real', 'costo_horario' => 'Análisis de costos horarios', 'programa' => 'Programa de montos de la ejecución de los trabajos'];
    $catalogo = collect($d['conceptos'])->where('es_basico', false);
    $basicos = collect($d['conceptos'])->where('es_basico', true);
    $insumos = collect($d['insumos']);
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>{{ $titulos[$tipo] }} · {{ $p['nombre'] }}</title>
    <style>
        @page { size: letter {{ in_array($tipo, ['programa']) ? 'landscape' : 'portrait' }}; margin: 12mm 10mm; }
        body { font-family: Arial, Helvetica, sans-serif; font-size: 10px; color: #222; margin: 0; }
        .barra { position: sticky; top: 0; background: #083CAE; color: #fff; padding: 8px 14px; display: flex; gap: 10px; align-items: center; }
        .barra button { background: #fff; color: #083CAE; border: 0; border-radius: 5px; padding: 5px 14px; font-weight: bold; cursor: pointer; }
        .hoja { padding: 14px; }
        header.enc { border-bottom: 2px solid #083CAE; margin-bottom: 8px; padding-bottom: 4px; }
        header.enc h1 { font-size: 14px; margin: 0; color: #083CAE; }
        header.enc .datos { display: flex; justify-content: space-between; gap: 12px; margin-top: 3px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 8px; page-break-inside: auto; }
        th { background: #083CAE; color: #fff; padding: 4px; font-size: 9px; text-align: left; }
        td { padding: 3px 4px; border-bottom: 1px solid #e3e6ea; vertical-align: top; }
        tr { page-break-inside: avoid; }
        .r { text-align: right; white-space: nowrap; }
        .sub td { background: #eef3fc; font-weight: bold; }
        .apu { page-break-inside: avoid; margin-bottom: 14px; border: 1px solid #cfd6e0; padding: 6px; }
        .apu h3 { margin: 0 0 4px; font-size: 11px; }
        .firma { margin-top: 40px; display: flex; justify-content: space-around; }
        .firma div { border-top: 1px solid #333; width: 220px; text-align: center; padding-top: 3px; }
        @media print { .barra { display: none; } .hoja { padding: 0; } }
    </style>
</head>
<body>
<div class="barra"><b>{{ $titulos[$tipo] }}</b><span style="flex:1"></span><button onclick="window.print()">Imprimir / PDF</button></div>
<div class="hoja">
    <header class="enc">
        <h1>{{ $titulos[$tipo] }}</h1>
        <div class="datos">
            <div><b>{{ $p['nombre'] }}</b>@if ($p['licitacion']) · Licitación {{ $p['licitacion']['no_licitacion'] }}: {{ $p['licitacion']['nombre'] }}@endif</div>
            <div>Precios al {{ $p['fecha_base'] ? \Carbon\Carbon::parse($p['fecha_base'])->format('d/m/Y') : '—' }} · {{ $p['moneda'] }}</div>
        </div>
    </header>

    @if ($tipo === 'catalogo')
        <table>
            <thead><tr><th>Clave</th><th>Descripción</th><th>Unidad</th><th class="r">Cantidad</th><th class="r">P. unitario</th><th class="r">Importe</th></tr></thead>
            <tbody>
                @foreach ($catalogo->groupBy(fn ($c) => trim(($c['frente'] ? $c['frente'] . ' · ' : '') . ($c['partida'] ?? ''))) as $grupo => $items)
                    @if ($grupo !== '')<tr class="sub"><td colspan="6">{{ $grupo }}</td></tr>@endif
                    @foreach ($items as $c)
                        <tr><td>{{ $c['clave'] }}</td><td>{{ $c['descripcion'] }}</td><td>{{ $c['unidad'] }}</td><td class="r">{{ $n($c['cantidad'], 4) }}</td>
                            <td class="r">{{ $m($c['precio_unitario']) }}</td><td class="r">{{ $m($c['importe']) }}</td></tr>
                    @endforeach
                    @if ($grupo !== '')<tr class="sub"><td colspan="5">Subtotal {{ $grupo }}</td><td class="r">{{ $m($items->sum('importe')) }}</td></tr>@endif
                @endforeach
                <tr class="sub"><td colspan="5">Total (sin IVA)</td><td class="r">{{ $m($d['totales']['total']) }}</td></tr>
            </tbody>
        </table>
    @elseif (in_array($tipo, ['analisis', 'basicos']))
        @foreach ($tipo === 'analisis' ? $catalogo : $basicos as $c)
            @php $a = $c['analisis']; @endphp
            <div class="apu">
                <h3>{{ $c['clave'] }} · {{ $c['unidad'] }}</h3>
                <div style="margin-bottom:4px">{{ $c['descripcion'] }}</div>
                <table>
                    <thead><tr><th>Clave</th><th>Insumo</th><th>Unidad</th><th class="r">Cantidad</th><th class="r">Rend.</th><th class="r">Costo</th><th class="r">Importe</th></tr></thead>
                    <tbody>
                        @foreach (['material', 'mano_obra', 'equipo', 'subcontrato', 'basico'] as $t)
                            @php $rs = collect($a['renglones'])->where('tipo', $t); @endphp
                            @if ($rs->count())
                                @foreach ($rs as $r)
                                    <tr><td>{{ $r['clave'] }}</td><td>{{ $r['descripcion'] }}</td><td>{{ $r['unidad'] }}</td>
                                        <td class="r">{{ $n($r['cantidad'] * (1 + $r['desperdicio'] / 100), 6) }}</td><td class="r">{{ $r['rendimiento'] ? $n($r['rendimiento'], 4) : '' }}</td>
                                        <td class="r">{{ $m($r['costo'], 4) }}</td><td class="r">{{ $m($r['importe'], 4) }}</td></tr>
                                @endforeach
                                <tr class="sub"><td colspan="6">Subtotal {{ $t === 'basico' ? 'básicos' : mb_strtolower($tipos[$t]) }}</td><td class="r">{{ $m($rs->sum('importe'), 4) }}</td></tr>
                            @endif
                        @endforeach
                        @if ($a['herramienta']['importe'] > 0)
                            <tr><td></td><td>Herramienta menor ({{ $n($a['herramienta']['porcentaje'], 2) }}% de {{ $m($a['herramienta']['base'], 4) }})</td><td colspan="4"></td><td class="r">{{ $m($a['herramienta']['importe'], 4) }}</td></tr>
                        @endif
                        <tr class="sub"><td colspan="6">Costo directo</td><td class="r">{{ $m($c['costo_directo'], 4) }}</td></tr>
                        @if ($tipo === 'analisis')
                            @php $s = $a['sobrecosto']; $f = $d['factor']; @endphp
                            <tr><td colspan="6">Indirectos ({{ $n($f['indirectos'] * 100, 4) }}%)</td><td class="r">{{ $m($s['indirectos'], 4) }}</td></tr>
                            <tr><td colspan="6">Financiamiento ({{ $n($f['financiamiento'] * 100, 4) }}%)</td><td class="r">{{ $m($s['financiamiento'], 4) }}</td></tr>
                            <tr><td colspan="6">Utilidad ({{ $n($f['utilidad'] * 100, 4) }}%)</td><td class="r">{{ $m($s['utilidad'], 4) }}</td></tr>
                            <tr><td colspan="6">Cargos adicionales ({{ $n($f['cargos'] * 100, 4) }}%)</td><td class="r">{{ $m($s['cargos'], 4) }}</td></tr>
                            <tr class="sub"><td colspan="6">Precio unitario</td><td class="r">{{ $m($c['precio_unitario']) }}</td></tr>
                        @endif
                    </tbody>
                </table>
            </div>
        @endforeach
    @elseif ($tipo === 'explosion')
        <table>
            <thead><tr><th>Clave</th><th>Descripción</th><th>Unidad</th><th class="r">Cantidad</th><th class="r">Costo</th><th class="r">Importe</th></tr></thead>
            <tbody>
                @foreach (collect($d['explosion']['filas'])->groupBy('tipo') as $t => $filas)
                    <tr class="sub"><td colspan="6">{{ $tipos[$t] ?? $t }}</td></tr>
                    @foreach ($filas as $e)
                        <tr><td>{{ $e['clave'] }}</td><td>{{ $e['descripcion'] }}</td><td>{{ $e['unidad'] }}</td><td class="r">{{ $n($e['cantidad'], 4) }}</td><td class="r">{{ $m($e['costo'], 4) }}</td><td class="r">{{ $m($e['importe']) }}</td></tr>
                    @endforeach
                    <tr class="sub"><td colspan="5">Subtotal {{ mb_strtolower($tipos[$t] ?? $t) }}</td><td class="r">{{ $m($filas->sum('importe')) }}</td></tr>
                @endforeach
                <tr><td colspan="5">Herramienta menor</td><td class="r">{{ $m($d['explosion']['herramienta']) }}</td></tr>
                <tr class="sub"><td colspan="5">Total costo directo</td><td class="r">{{ $m($d['explosion']['total']) }}</td></tr>
            </tbody>
        </table>
    @elseif ($tipo === 'fsr')
        @php $f = $d['fsr']; $q = $f['parametros']; @endphp
        <table style="width:60%">
            <tbody>
                <tr class="sub"><td colspan="2">Días pagados al año (Tp)</td></tr>
                <tr><td>Días calendario</td><td class="r">365</td></tr>
                <tr><td>Aguinaldo</td><td class="r">{{ $n($q['aguinaldo']) }}</td></tr>
                <tr><td>Prima vacacional ({{ $n($q['prima_vacacional']) }}% de {{ $n($q['vacaciones']) }} días)</td><td class="r">{{ $n($q['vacaciones'] * $q['prima_vacacional'] / 100) }}</td></tr>
                <tr class="sub"><td>Tp</td><td class="r">{{ $n($f['tp']) }}</td></tr>
                <tr class="sub"><td colspan="2">Días laborados al año (Tl)</td></tr>
                @foreach (['domingos' => 'Domingos', 'festivos' => 'Días festivos', 'vacaciones' => 'Vacaciones', 'clima' => 'Pérdida por clima', 'costumbre' => 'Días por costumbre', 'otros_no_laborados' => 'Otros'] as $k => $t)
                    <tr><td>{{ $t }}</td><td class="r">−{{ $n($q[$k]) }}</td></tr>
                @endforeach
                <tr class="sub"><td>Tl</td><td class="r">{{ $n($f['tl']) }}</td></tr>
                <tr class="sub"><td colspan="2">Cargas sobre el salario</td></tr>
                @foreach (['imss' => 'Cuotas patronales IMSS', 'infonavit' => 'INFONAVIT', 'retiro' => 'Retiro (SAR)', 'isn' => 'Impuesto sobre nómina'] as $k => $t)
                    <tr><td>{{ $t }}</td><td class="r">{{ $n($q[$k]) }}%</td></tr>
                @endforeach
                <tr class="sub"><td>FSR = Tp / Tl × (1 + {{ $n($f['cargas']) }}%)</td><td class="r">{{ $n($f['fsr'], 4) }}</td></tr>
            </tbody>
        </table>
        <table>
            <thead><tr><th>Clave</th><th>Categoría</th><th>Unidad</th><th class="r">Salario base</th><th class="r">FSR</th><th class="r">Salario real</th></tr></thead>
            <tbody>
                @foreach ($insumos->where('tipo', 'mano_obra') as $i)
                    <tr><td>{{ $i['clave'] }}</td><td>{{ $i['descripcion'] }}</td><td>{{ $i['unidad'] }}</td><td class="r">{{ $m($i['costo'], 2) }}</td><td class="r">{{ $n($i['fsr'] ?: $f['fsr'], 4) }}</td><td class="r">{{ $m($i['costo_real'], 2) }}</td></tr>
                @endforeach
            </tbody>
        </table>
    @elseif ($tipo === 'costo_horario')
        @foreach ($insumos->where('tipo', 'equipo') as $i)
            @php $c = $i['ch']; $q = array_merge($d['ch_omision'], $i['datos'] ?? []); @endphp
            <div class="apu">
                <h3>{{ $i['clave'] }} · {{ $i['descripcion'] }}</h3>
                <div style="margin-bottom:4px">Valor de adquisición {{ $m($i['costo']) }} · rescate {{ $n($q['rescate']) }}% · vida {{ $n($q['vida_horas'], 0) }} hr · {{ $n($q['horas_anio'], 0) }} hr/año · interés {{ $n($q['tasa_interes']) }}% · seguros {{ $n($q['prima_seguros']) }}% · Ko {{ $n($q['ko'], 4) }}</div>
                <table style="width:55%">
                    <tbody>
                        <tr class="sub"><td colspan="2">Cargos fijos</td></tr>
                        <tr><td>Depreciación (Vm − Vr) / Ve</td><td class="r">{{ $m($c['depreciacion'], 4) }}</td></tr>
                        <tr><td>Inversión (Vm + Vr) / 2Hea × i</td><td class="r">{{ $m($c['inversion'], 4) }}</td></tr>
                        <tr><td>Seguros (Vm + Vr) / 2Hea × s</td><td class="r">{{ $m($c['seguros'], 4) }}</td></tr>
                        <tr><td>Mantenimiento Ko × D</td><td class="r">{{ $m($c['mantenimiento'], 4) }}</td></tr>
                        <tr class="sub"><td colspan="2">Consumos</td></tr>
                        <tr><td>Combustible ({{ $n($q['combustible_lh'], 4) }} l/hr × {{ $m($q['precio_combustible']) }})</td><td class="r">{{ $m($c['combustible'], 4) }}</td></tr>
                        <tr><td>Lubricantes ({{ $n($q['lubricante_lh'], 4) }} l/hr × {{ $m($q['precio_lubricante']) }})</td><td class="r">{{ $m($c['lubricantes'], 4) }}</td></tr>
                        <tr><td>Llantas</td><td class="r">{{ $m($c['llantas'], 4) }}</td></tr>
                        <tr><td>Otros consumos</td><td class="r">{{ $m($c['otros'], 4) }}</td></tr>
                        <tr class="sub"><td colspan="2">Operación</td></tr>
                        <tr><td>Salario real del operador / {{ $n($q['horas_turno'], 2) }} hr efectivas</td><td class="r">{{ $m($c['operacion'], 4) }}</td></tr>
                        <tr class="sub"><td>Costo horario</td><td class="r">{{ $m($c['total'], 4) }}</td></tr>
                    </tbody>
                </table>
            </div>
        @endforeach
    @elseif ($tipo === 'programa')
        @php $pg = $d['programa']; @endphp
        @if (!$pg['periodos']['n'])
            <p>Captura el plazo de ejecución para tener el programa.</p>
        @else
            <table>
                <thead><tr><th>Clave</th><th>Concepto</th><th class="r">Importe</th>@foreach ($pg['periodos']['etiquetas'] as $et)<th class="r">{{ $et }}</th>@endforeach</tr></thead>
                <tbody>
                    @foreach ($catalogo as $c)
                        <tr><td>{{ $c['clave'] }}</td><td>{{ \Illuminate\Support\Str::limit($c['descripcion'], 70) }}</td><td class="r">{{ $m($c['importe']) }}</td>
                            @for ($k = 0; $k < $pg['periodos']['n']; $k++)<td class="r">{{ !empty($c['programa'][$k]) ? $m($c['importe'] * $c['programa'][$k] / 100) : '' }}</td>@endfor</tr>
                    @endforeach
                    <tr class="sub"><td colspan="2">Montos por periodo</td><td class="r">{{ $m($d['totales']['total']) }}</td>@foreach ($pg['montos'] as $v)<td class="r">{{ $m($v) }}</td>@endforeach</tr>
                    <tr class="sub"><td colspan="3">Acumulado</td>@foreach ($pg['acumulado'] as $v)<td class="r">{{ $m($v) }}</td>@endforeach</tr>
                </tbody>
            </table>
            <table>
                <thead><tr><th>Erogaciones a costo directo</th>@foreach ($pg['periodos']['etiquetas'] as $et)<th class="r">{{ $et }}</th>@endforeach</tr></thead>
                <tbody>
                    @foreach ($pg['por_tipo'] as $t => $fila)
                        <tr><td>{{ $tipos[$t] ?? 'Herramienta menor' }}</td>@foreach ($fila as $v)<td class="r">{{ $m($v) }}</td>@endforeach</tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    @endif

    <div class="firma"><div>Elaboró</div><div>Representante legal</div></div>
</div>
</body>
</html>
