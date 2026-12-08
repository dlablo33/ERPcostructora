@extends('layouts.navigation')
@section('title', 'Tablero de rentas')

@section('content')
<style>[x-cloak]{display:none!important}</style>
<div class="min-h-screen bg-gray-50 text-gray-800 pt-2" x-data="tableroRentas(@js($datos))">
    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-5">
        <div class="flex flex-col md:flex-row md:items-end md:justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold text-gray-900"><i class="fas fa-chart-line text-[#0f766e] mr-1"></i> Tablero de rentas</h1>
                <p class="text-sm text-gray-500">Ocupación, renta vigente, cobranza, cartera, depósitos y rendimiento de cada inmueble sobre su costo. Importes sin IVA.</p>
            </div>
            <div class="flex items-center gap-2">
                <form method="GET" class="flex items-center gap-2 text-sm">
                    <label class="text-gray-500">Año</label>
                    <select name="anio" onchange="this.form.submit()" class="border border-gray-300 rounded-lg px-2 py-1.5">
                        @for($a = now()->year; $a >= now()->year - 4; $a--)<option value="{{ $a }}" @selected($a === $datos['anio'])>{{ $a }}</option>@endfor
                    </select>
                </form>
                <a href="{{ route('inmobiliaria.rentas.index') }}" class="px-3 py-2 text-sm rounded-lg border border-gray-300 bg-white hover:bg-gray-50"><i class="fas fa-key mr-1"></i> Rentas</a>
                <a href="{{ route('inmobiliaria.rentas.contabilidad') }}" class="px-3 py-2 text-sm rounded-lg border border-gray-300 bg-white hover:bg-gray-50"><i class="fas fa-book mr-1"></i> Contabilidad</a>
            </div>
        </div>

        {{-- KPIs --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
            <div class="bg-white rounded-xl border border-gray-200 p-4">
                <div class="text-xs text-gray-500">Ocupación</div>
                <div class="text-2xl font-bold" x-text="k.ocupacion === null ? '—' : k.ocupacion + '%'"></div>
                <div class="text-[11px] text-gray-400" x-text="k.ocupadas + ' rentado(s) de ' + k.unidades + (k.vacante_lista ? ' · vacantes dejan de rentar ' + corto(k.vacante_lista) + '/mes' : '')"></div>
            </div>
            <div class="bg-white rounded-xl border border-gray-200 p-4">
                <div class="text-xs text-gray-500">Renta mensual vigente</div>
                <div class="text-2xl font-bold text-[#0f766e]" x-text="corto(k.renta_mensual)"></div>
                <div class="text-[11px] text-gray-400" x-text="'anualizada ' + corto(k.renta_mensual * 12) + (k.rendimiento_bruto !== null ? ' · ' + k.rendimiento_bruto + '% bruto sobre costo' : '')"></div>
            </div>
            <div class="bg-white rounded-xl border border-gray-200 p-4">
                <div class="text-xs text-gray-500" x-text="'Cobrado ' + d.anio"></div>
                <div class="text-2xl font-bold" x-text="corto(k.cobrado)"></div>
                <div class="text-[11px] text-gray-400" x-text="'devengado ' + corto(k.devengado) + (k.eficiencia !== null ? ' · eficiencia de cobranza ' + k.eficiencia + '%' : '')"></div>
            </div>
            <div class="bg-white rounded-xl border border-gray-200 p-4">
                <div class="text-xs text-gray-500" x-text="'Ingreso neto ' + d.anio"></div>
                <div class="text-2xl font-bold" :class="k.neto < 0 ? 'text-red-600' : 'text-green-700'" x-text="corto(k.neto)"></div>
                <div class="text-[11px] text-gray-400" x-text="'gastos ' + corto(k.gastos) + (k.rendimiento !== null ? ' · rendimiento ' + k.rendimiento + '% anual' : '')"></div>
            </div>
            <div class="bg-white rounded-xl border border-gray-200 p-4">
                <div class="text-xs text-gray-500">Cartera exigible</div>
                <div class="text-2xl font-bold" x-text="corto(k.por_cobrar)"></div>
                <div class="text-[11px]" :class="k.vencido > 0 ? 'text-red-600' : 'text-gray-400'" x-text="'vencido ' + corto(k.vencido)"></div>
            </div>
            <div class="bg-white rounded-xl border border-gray-200 p-4">
                <div class="text-xs text-gray-500">Depósitos en garantía en custodia</div>
                <div class="text-2xl font-bold" x-text="corto(k.custodia)"></div>
                <div class="text-[11px] text-gray-400">pasivo: se aplican o devuelven al desocupar</div>
            </div>
            <div class="bg-white rounded-xl border border-gray-200 p-4 col-span-2">
                <div class="text-xs text-gray-500">Inmuebles en renta (activo fijo)</div>
                <div class="flex items-baseline gap-6 mt-1">
                    <div><div class="text-2xl font-bold" x-text="corto(k.costo)"></div><div class="text-[11px] text-gray-400">costo</div></div>
                    <div><div class="text-lg font-semibold text-gray-600" x-text="'− ' + corto(k.depreciacion)"></div><div class="text-[11px] text-gray-400">depreciación acumulada</div></div>
                    <div><div class="text-lg font-semibold" x-text="corto(k.valor_libros)"></div><div class="text-[11px] text-gray-400">valor en libros</div></div>
                </div>
            </div>
        </div>

        <div class="grid lg:grid-cols-3 gap-5">
            {{-- Devengado contra cobrado --}}
            <section class="bg-white rounded-xl border border-gray-200 p-4 lg:col-span-2">
                <div class="flex flex-wrap justify-between gap-2 text-sm">
                    <span class="font-semibold"><i class="fas fa-chart-bar mr-1 text-[#0f766e]"></i> Devengado contra cobrado por mes</span>
                    <span class="flex gap-3 text-xs text-gray-600">
                        <span class="flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-sm bg-slate-300"></span>Devengado</span>
                        <span class="flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-sm bg-[#0f766e]"></span>Cobrado</span></span>
                </div>
                <div class="relative flex items-end gap-2 h-44 mt-3 border-b border-gray-200">
                    <template x-for="m in d.meses" :key="m.mes">
                        <div class="flex-1 h-full flex items-end justify-center gap-0.5 relative group">
                            <div class="w-1/2 max-w-[14px] bg-slate-300 rounded-t" :style="'height:' + alto(m.devengado) + '%'"></div>
                            <div class="w-1/2 max-w-[14px] bg-[#0f766e] rounded-t" :style="'height:' + alto(m.cobrado) + '%'"></div>
                            <div class="absolute bottom-full mb-1 left-1/2 -translate-x-1/2 hidden group-hover:block z-10 whitespace-nowrap bg-gray-900 text-white text-[11px] rounded px-2 py-1 shadow">
                                <div class="font-semibold" x-text="mesNombre(m.mes)"></div>
                                <div x-text="'Devengado ' + dinero(m.devengado)"></div><div x-text="'Cobrado ' + dinero(m.cobrado)"></div>
                                <div x-show="m.ocupadas !== null" x-text="'Ocupados ' + m.ocupadas"></div>
                            </div>
                        </div>
                    </template>
                </div>
                <div class="flex gap-2 text-[10px] text-gray-400 mt-1"><template x-for="m in d.meses" :key="m.mes"><div class="flex-1 text-center" x-text="mesNombre(m.mes).slice(0, 3)"></div></template></div>
                <div class="flex gap-2 text-[10px] text-gray-500 mt-1"><template x-for="m in d.meses" :key="m.mes"><div class="flex-1 text-center" x-text="m.ocupadas === null ? '' : m.ocupadas" title="Inmuebles ocupados al cierre del mes"></div></template></div>
                <div class="text-[10px] text-gray-400 text-right">fila inferior: inmuebles ocupados al cierre de cada mes</div>
            </section>

            {{-- Antigüedad de cartera --}}
            <section class="bg-white rounded-xl border border-gray-200 p-4">
                <div class="font-semibold text-sm"><i class="fas fa-hourglass-half mr-1 text-[#0f766e]"></i> Antigüedad de lo vencido</div>
                <div class="mt-3 space-y-3">
                    <template x-for="b in antiguedad()" :key="b[0]">
                        <div>
                            <div class="flex justify-between text-xs"><span class="text-gray-600" x-text="b[1]"></span><span class="font-medium" x-text="dinero(b[2])"></span></div>
                            <div class="h-2 bg-gray-100 rounded mt-1"><div class="h-2 rounded" :style="'width:' + b[3] + '%;background:' + b[4]"></div></div>
                        </div>
                    </template>
                    <div x-show="!k.vencido" class="text-xs text-gray-400">Sin cartera vencida.</div>
                </div>
            </section>
        </div>

        {{-- Por inmueble --}}
        <section class="bg-white rounded-xl border border-gray-200 overflow-x-auto">
            <div class="px-4 py-3 border-b font-semibold flex items-center gap-2"><i class="fas fa-building text-[#0f766e]"></i> Rentabilidad por inmueble <span class="text-xs font-normal text-gray-500" x-text="'· ' + d.anio"></span></div>
            <table class="min-w-full text-sm">
                <thead class="bg-gray-50 text-xs text-gray-500 uppercase"><tr>
                    <th class="px-3 py-2 text-left">Inmueble</th><th class="px-3 py-2 text-left">Inquilino</th><th class="px-3 py-2 text-right">Renta mensual</th>
                    <th class="px-3 py-2 text-right">Cobrado</th><th class="px-3 py-2 text-right">Gastos</th><th class="px-3 py-2 text-right">Neto</th>
                    <th class="px-3 py-2 text-right">Costo</th><th class="px-3 py-2 text-right">Rend. anual</th><th class="px-3 py-2 text-right">Saldo</th></tr></thead>
                <tbody>
                    <template x-for="i in d.inmuebles" :key="i.id">
                        <tr class="border-t border-gray-100">
                            <td class="px-3 py-2"><div class="font-medium" x-text="i.clave"></div><div class="text-[11px] text-gray-400" x-text="i.nombre"></div></td>
                            <td class="px-3 py-2">
                                <template x-if="i.contrato"><a :href="url + '/' + i.contrato.id" class="text-[#0f766e] hover:underline"><span x-text="i.contrato.inquilino"></span>
                                    <span class="block text-[11px] text-gray-400" x-text="i.contrato.folio + (i.contrato.fin ? ' · vence ' + fecha(i.contrato.fin) : '')"></span></a></template>
                                <template x-if="!i.contrato"><span class="text-xs px-2 py-0.5 rounded-full bg-amber-100 text-amber-800" x-text="'Vacante' + (i.renta_lista ? ' · lista ' + dinero(i.renta_lista) : '')"></span></template>
                            </td>
                            <td class="px-3 py-2 text-right" x-text="i.renta ? dinero(i.renta) : '—'"></td>
                            <td class="px-3 py-2 text-right" x-text="dinero(i.ingresos)"></td>
                            <td class="px-3 py-2 text-right" x-text="dinero(i.gastos)"></td>
                            <td class="px-3 py-2 text-right font-medium" :class="i.neto < 0 ? 'text-red-600' : ''" x-text="dinero(i.neto)"></td>
                            <td class="px-3 py-2 text-right"><div x-text="dinero(i.costo)"></div><div class="text-[11px] text-gray-400" x-show="i.valor_libros !== null" x-text="'libros ' + dinero(i.valor_libros)"></div></td>
                            <td class="px-3 py-2 text-right"><div x-text="i.rendimiento === null ? '—' : i.rendimiento + '%'"></div>
                                <div class="text-[11px] text-gray-400" x-show="i.rendimiento_bruto !== null" x-text="'bruto ' + i.rendimiento_bruto + '%'"></div></td>
                            <td class="px-3 py-2 text-right" :class="i.saldo > 0 ? 'text-red-600' : 'text-gray-400'" x-text="i.saldo > 0 ? dinero(i.saldo) : '—'"></td>
                        </tr>
                    </template>
                    <tr x-show="!d.inmuebles.length"><td colspan="9" class="px-3 py-6 text-center text-gray-400">No hay inmuebles para renta.</td></tr>
                </tbody>
            </table>
            <div class="px-4 py-2 text-[11px] text-gray-400 border-t">Rendimiento anual: (cobrado sin IVA − gastos) anualizado entre el costo del inmueble. Bruto: renta vigente × 12 entre el costo.</div>
        </section>

        <div class="grid lg:grid-cols-2 gap-5">
            <section class="bg-white rounded-xl border border-gray-200">
                <div class="px-4 py-3 border-b font-semibold text-sm"><i class="fas fa-calendar-times mr-1 text-[#0f766e]"></i> Contratos que vencen en 6 meses</div>
                <template x-for="v in d.vencimientos" :key="v.id">
                    <a :href="url + '/' + v.id + '?tab=operacion'" class="flex items-center justify-between gap-3 px-4 py-2 border-b border-gray-50 hover:bg-gray-50 text-sm">
                        <span><span class="font-medium" x-text="v.inmueble"></span> · <span x-text="v.inquilino"></span>
                            <span class="block text-[11px] text-gray-400" x-text="v.folio + (v.renovacion_automatica ? ' · renovación automática' : '')"></span></span>
                        <span class="text-xs px-2 py-0.5 rounded-full" :class="v.dias < 0 ? 'bg-red-100 text-red-700' : (v.dias <= 60 ? 'bg-amber-100 text-amber-800' : 'bg-gray-100 text-gray-600')"
                              x-text="fecha(v.fin) + (v.dias < 0 ? ' · vencido' : ' · ' + v.dias + ' días')"></span>
                    </a>
                </template>
                <div x-show="!d.vencimientos.length" class="px-4 py-6 text-center text-sm text-gray-400">Ningún contrato vence en los próximos 6 meses.</div>
            </section>
            <section class="bg-white rounded-xl border border-gray-200">
                <div class="px-4 py-3 border-b font-semibold text-sm"><i class="fas fa-percentage mr-1 text-[#0f766e]"></i> Ajustes por INPC próximos (45 días)</div>
                <template x-for="j in d.ajustes" :key="j.id">
                    <a :href="url + '/' + j.id + '?tab=operacion'" class="flex items-center justify-between gap-3 px-4 py-2 border-b border-gray-50 hover:bg-gray-50 text-sm">
                        <span><span class="font-medium" x-text="j.inmueble"></span> · <span x-text="j.folio"></span>
                            <span x-show="j.falta_inpc" class="block text-[11px] text-amber-700">Falta capturar el INPC del periodo</span></span>
                        <span class="text-xs px-2 py-0.5 rounded-full" :class="j.dias < 0 ? 'bg-red-100 text-red-700' : 'bg-gray-100 text-gray-600'" x-text="fecha(j.fecha) + (j.dias < 0 ? ' · atrasado' : ' · ' + j.dias + ' días')"></span>
                    </a>
                </template>
                <div x-show="!d.ajustes.length" class="px-4 py-6 text-center text-sm text-gray-400">Sin ajustes pendientes.</div>
            </section>
        </div>
    </main>
</div>
<script>
function tableroRentas(datos) {
    const fmt = new Intl.NumberFormat('es-MX', { style: 'currency', currency: 'MXN' });
    const MESES = ['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];
    return {
        d: datos, k: datos.kpis, url: '{{ url('/inmobiliaria/rentas') }}',
        maximo() { return Math.max(1, ...this.d.meses.map(m => Math.max(m.devengado, m.cobrado))); },
        alto(v) { return v > 0 ? Math.max(1.5, v / this.maximo() * 100) : 0; },
        antiguedad() {
            const a = this.d.antiguedad, max = Math.max(1, ...Object.values(a));
            return [['1_30', '1 a 30 días', a['1_30'], '#ca8a04'], ['31_60', '31 a 60 días', a['31_60'], '#ea580c'], ['61_90', '61 a 90 días', a['61_90'], '#dc2626'], ['90_mas', 'Más de 90 días', a['90_mas'], '#991b1b']]
                .map(b => [b[0], b[1], b[2], b[2] / max * 100, b[3]]);
        },
        mesNombre(m) { return MESES[+String(m).slice(5, 7) - 1] || m; },
        dinero(v) { return fmt.format(+v || 0); },
        corto(v) { v = +v || 0; const a = Math.abs(v); return a >= 1e6 ? '$' + (v / 1e6).toFixed(2) + ' M' : (a >= 1e4 ? '$' + (v / 1e3).toFixed(1) + ' mil' : this.dinero(v)); },
        fecha(v) { if (!v) return '—'; const [y, m, d] = String(v).slice(0, 10).split('-'); return d + '/' + m + '/' + y; },
    };
}
</script>
@endsection
