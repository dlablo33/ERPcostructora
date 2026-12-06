{{-- Estado de cuenta del contratista: contratos, saldos y movimientos --}}
@extends('layouts.navigation')

@php
    $m = fn ($v) => '$' . number_format((float) $v, 2);
    $f = fn ($v) => $v ? \Carbon\Carbon::parse($v)->format('d/m/Y') : '';
@endphp

@section('content')
@include('proyectos.contratistas.partials.erp-ui')
<div class="erp-ui min-h-screen bg-gray-50 text-gray-800">
    <section class="content container-fluid py-3">
        <div class="card mt-2">
            <div class="card-header erp-head">
                <h2><i class="fas fa-file-invoice-dollar"></i> Estado de cuenta · {{ $contratista->nombre_comercial }}</h2>
                <div class="erp-sub">{{ $contratista->codigo }} @if($contratista->rfc) · RFC {{ $contratista->rfc }} @endif @if($contratista->especialidad) · {{ $contratista->especialidad }} @endif</div>
            </div>
            <div class="card-body p-4">
                <form method="GET" class="erp-toolbar items-end">
                    <a href="{{ route('proyectos.contratistas.index') }}" class="erp-btn b-gris"><i class="fas fa-arrow-left"></i> Contratistas</a>
                    <a href="{{ route('proyectos.contratistas.cumplimiento', $contratista->id) }}" class="erp-btn b-morado"><i class="fas fa-user-shield"></i> Cumplimiento</a>
                    <div class="ml-auto"><label class="block text-xs font-semibold text-gray-600">Desde</label><input type="date" name="desde" value="{{ $desde }}"></div>
                    <div><label class="block text-xs font-semibold text-gray-600">Hasta</label><input type="date" name="hasta" value="{{ $hasta }}"></div>
                    <button class="erp-btn"><i class="fas fa-filter"></i> Filtrar</button>
                    <a href="{{ request()->fullUrlWithQuery(['pdf' => 1]) }}" target="_blank" class="erp-btn b-rojo"><i class="fas fa-file-pdf"></i> PDF</a>
                </form>

                <div class="erp-kpis">
                    @foreach([['Contratado', $totales['monto_vigente'], '', 'fa-file-contract'], ['Estimado autorizado', $totales['estimado_autorizado'], 'c-verde', 'fa-check-circle'],
                              ['Por pagar', $saldo_final, 'c-rojo', 'fa-money-bill-wave'], ['Fondo por devolver', $totales['fondo_por_devolver'], 'c-morado', 'fa-piggy-bank'],
                              ['En Tesorería', $totales['en_tesoreria'], 'c-ambar', 'fa-university']] as [$t, $v, $c, $i])
                        <div class="erp-kpi {{ $c }}"><div class="k-label"><i class="fas {{ $i }}"></i> {{ $t }}</div><div class="k-valor">{{ $m($v) }}</div></div>
                    @endforeach
                </div>

                <h4 class="erp-h4"><i class="fas fa-file-contract"></i> Contratos</h4>
                <div class="mb-5 overflow-x-auto">
                    <table class="w-full text-xs">
                        <thead class="bg-[#083CAE] text-white"><tr><th class="p-2 text-left">Contrato</th><th class="p-2 text-left">Proyecto</th><th class="p-2">Estatus</th><th class="p-2 text-right">Monto vigente</th>
                            <th class="p-2 text-right">Estimado</th><th class="p-2 text-right">Avance</th><th class="p-2 text-right">Pagado</th><th class="p-2 text-right">Por pagar</th>
                            <th class="p-2 text-right">Anticipo x amortizar</th><th class="p-2 text-right">Fondo x devolver</th></tr></thead>
                        <tbody>
                        @forelse($contratos as $c)
                            <tr>
                                <td class="p-2"><a class="font-semibold text-blue-700 hover:underline" href="{{ route('proyectos.contratistas.contrato', $c['asignacion_id']) }}">{{ $c['folio'] }}</a></td>
                                <td class="p-2">{{ $c['proyecto'] }}</td><td class="p-2 text-center"><span class="erp-badge {{ ['vigente' => 'bg-green-100 text-green-800', 'terminado' => 'bg-blue-100 text-blue-800', 'cancelado' => 'bg-red-100 text-red-800'][$c['estatus']] ?? 'bg-gray-200 text-gray-700' }}">{{ $c['estatus'] }}</span></td>
                                <td class="p-2 text-right">{{ $m($c['monto_vigente']) }}</td><td class="p-2 text-right">{{ $m($c['estimado_autorizado']) }}</td>
                                <td class="p-2 text-right">{{ number_format($c['avance_fisico'], 1) }}%</td><td class="p-2 text-right">{{ $m($c['pagado_total']) }}</td>
                                <td class="p-2 text-right font-bold">{{ $m($c['por_pagar']) }}</td><td class="p-2 text-right">{{ $m($c['anticipo_por_amortizar']) }}</td>
                                <td class="p-2 text-right">{{ $m($c['fondo_retenido'] - $c['fondo_devuelto']) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="10" class="p-4 text-center text-gray-500">El contratista no tiene contratos.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>

                <h4 class="erp-h4"><i class="fas fa-exchange-alt"></i> Movimientos</h4>
                <div class="overflow-x-auto">
                    <table class="w-full text-xs">
                        <thead class="bg-[#083CAE] text-white"><tr><th class="p-2">Fecha</th><th class="p-2 text-left">Referencia</th><th class="p-2 text-left">Descripción</th><th class="p-2 text-right">Cargo</th><th class="p-2 text-right">Abono</th><th class="p-2 text-right">Saldo</th></tr></thead>
                        <tbody>
                            <tr class="bg-gray-100 font-semibold"><td colspan="5" class="p-2">Saldo inicial</td><td class="p-2 text-right">{{ $m($saldo_inicial) }}</td></tr>
                            @foreach($movimientos as $l)
                                <tr><td class="p-2 text-center">{{ $f($l['fecha']) }}</td><td class="p-2">{{ $l['referencia'] }}</td><td class="p-2">{{ $l['descripcion'] }}</td>
                                    <td class="p-2 text-right">{{ $l['cargo'] ? $m($l['cargo']) : '' }}</td><td class="p-2 text-right text-green-700">{{ $l['abono'] ? $m($l['abono']) : '' }}</td>
                                    <td class="p-2 text-right font-semibold">{{ $m($l['saldo']) }}</td></tr>
                            @endforeach
                            <tr class="bg-blue-50 font-bold"><td colspan="3" class="p-2">Saldo final por pagar</td><td class="p-2 text-right">{{ $m($cargos) }}</td><td class="p-2 text-right">{{ $m($abonos) }}</td><td class="p-2 text-right">{{ $m($saldo_final) }}</td></tr>
                        </tbody>
                    </table>
                </div>
                <p class="mt-2 text-xs text-gray-500">Cargo: lo que se le adeuda al contratista (anticipo pactado, neto de estimaciones autorizadas, fondo liberado y gastos). Abono: pagos aplicados. El fondo retenido entra al saldo cuando se libera.</p>
            </div>
        </div>
    </section>
</div>
@endsection
