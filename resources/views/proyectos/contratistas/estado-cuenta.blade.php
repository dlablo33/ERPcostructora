{{-- Estado de cuenta del contratista: contratos, saldos y movimientos --}}
@extends('layouts.navigation')

@php
    $m = fn ($v) => '$' . number_format((float) $v, 2);
    $f = fn ($v) => $v ? \Carbon\Carbon::parse($v)->format('d/m/Y') : '';
@endphp

@section('content')
<div class="min-h-screen bg-gray-50 text-gray-800">
    <section class="content container-fluid py-3">
        <div class="card mt-2">
            <div class="card-header" style="background-color:#f4f6f9; border-bottom:2px solid #083CAE; padding:15px 20px;">
                <a href="{{ route('proyectos.contratistas.index') }}" class="text-sm text-blue-700 hover:underline"><i class="fas fa-arrow-left"></i> Contratistas</a>
                <h2 style="color:#083CAE; font-weight:bold; margin:0; font-size:22px;"><i class="fas fa-file-invoice-dollar"></i> Estado de cuenta · {{ $contratista->nombre_comercial }}</h2>
                <div class="text-sm text-gray-600">{{ $contratista->codigo }} @if($contratista->rfc) · RFC {{ $contratista->rfc }} @endif @if($contratista->especialidad) · {{ $contratista->especialidad }} @endif</div>
            </div>
            <div class="card-body p-4">
                <form method="GET" class="mb-4 flex flex-wrap items-end gap-3">
                    <div><label class="text-xs font-semibold text-gray-600">Desde</label><input type="date" name="desde" value="{{ $desde }}" class="rounded border-gray-300 text-sm"></div>
                    <div><label class="text-xs font-semibold text-gray-600">Hasta</label><input type="date" name="hasta" value="{{ $hasta }}" class="rounded border-gray-300 text-sm"></div>
                    <button class="rounded bg-[#083CAE] px-4 py-2 text-sm font-semibold text-white"><i class="fas fa-filter"></i> Filtrar</button>
                    <a href="{{ request()->fullUrlWithQuery(['pdf' => 1]) }}" target="_blank" class="rounded bg-gray-700 px-4 py-2 text-sm font-semibold text-white"><i class="fas fa-file-pdf"></i> PDF</a>
                </form>

                <div class="mb-4 grid grid-cols-2 gap-3 md:grid-cols-5">
                    @foreach([['Monto contratado', $totales['monto_vigente'], 'border-[#083CAE] text-[#083CAE]'], ['Estimado autorizado', $totales['estimado_autorizado'], 'border-green-600 text-green-700'],
                              ['Por pagar', $saldo_final, 'border-red-600 text-red-700'], ['Fondo por devolver', $totales['fondo_por_devolver'], 'border-purple-600 text-purple-700'],
                              ['En Tesorería', $totales['en_tesoreria'], 'border-amber-500 text-amber-600']] as [$t, $v, $c])
                        <div class="rounded-lg border-2 bg-white p-3 text-center {{ $c }}"><div class="text-xs text-gray-500">{{ $t }}</div><div class="text-lg font-bold">{{ $m($v) }}</div></div>
                    @endforeach
                </div>

                <h4 class="mb-2 font-bold text-[#083CAE]">Contratos</h4>
                <div class="mb-5 overflow-x-auto">
                    <table class="w-full text-xs">
                        <thead class="bg-[#083CAE] text-white"><tr><th class="p-2 text-left">Contrato</th><th class="p-2 text-left">Proyecto</th><th class="p-2">Estatus</th><th class="p-2 text-right">Monto vigente</th>
                            <th class="p-2 text-right">Estimado</th><th class="p-2 text-right">Avance</th><th class="p-2 text-right">Pagado</th><th class="p-2 text-right">Por pagar</th>
                            <th class="p-2 text-right">Anticipo x amortizar</th><th class="p-2 text-right">Fondo x devolver</th></tr></thead>
                        <tbody>
                        @forelse($contratos as $c)
                            <tr class="border-b hover:bg-gray-50">
                                <td class="p-2"><a class="font-semibold text-blue-700 hover:underline" href="{{ route('proyectos.contratistas.contrato', $c['asignacion_id']) }}">{{ $c['folio'] }}</a></td>
                                <td class="p-2">{{ $c['proyecto'] }}</td><td class="p-2 text-center uppercase">{{ $c['estatus'] }}</td>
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

                <h4 class="mb-2 font-bold text-[#083CAE]">Movimientos</h4>
                <div class="overflow-x-auto">
                    <table class="w-full text-xs">
                        <thead class="bg-[#083CAE] text-white"><tr><th class="p-2">Fecha</th><th class="p-2 text-left">Referencia</th><th class="p-2 text-left">Descripción</th><th class="p-2 text-right">Cargo</th><th class="p-2 text-right">Abono</th><th class="p-2 text-right">Saldo</th></tr></thead>
                        <tbody>
                            <tr class="bg-gray-100 font-semibold"><td colspan="5" class="p-2">Saldo inicial</td><td class="p-2 text-right">{{ $m($saldo_inicial) }}</td></tr>
                            @foreach($movimientos as $l)
                                <tr class="border-b"><td class="p-2 text-center">{{ $f($l['fecha']) }}</td><td class="p-2">{{ $l['referencia'] }}</td><td class="p-2">{{ $l['descripcion'] }}</td>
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
