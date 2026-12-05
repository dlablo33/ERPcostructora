@extends('layouts.navigation')
@section('title', 'Tablero inmobiliario')

@section('content')
<style>[x-cloak]{display:none!important}</style>
<div class="min-h-screen bg-gray-50 text-gray-800 pt-2" x-data="tableroInmobiliario(@js($datos))">
    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-5">
        <div class="flex flex-col md:flex-row md:items-end md:justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold text-gray-900"><i class="fas fa-chart-line text-[#083CAE] mr-1"></i> Tablero inmobiliario</h1>
                <p class="text-sm text-gray-500">Inventario valuado, utilidad realizada, ROI de remates, tiempos de cada etapa y ritmo de ventas.</p>
            </div>
            <div class="flex items-center gap-2">
                <form method="GET" class="flex items-center gap-2 text-sm">
                    <label class="text-gray-500">Año</label>
                    <select name="anio" onchange="this.form.submit()" class="border border-gray-300 rounded-lg px-2 py-1.5">
                        @for($a = now()->year; $a >= now()->year - 4; $a--)<option value="{{ $a }}" @selected($a === $datos['anio'])>{{ $a }}</option>@endfor
                    </select>
                </form>
                <a href="{{ route('inmobiliaria.contabilidad') }}" class="px-3 py-2 text-sm rounded-lg border border-gray-300 bg-white hover:bg-gray-50"><i class="fas fa-book mr-1"></i> Contabilidad</a>
            </div>
        </div>

        {{-- KPIs --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
            <div class="bg-white rounded-xl border border-gray-200 p-4">
                <div class="text-xs text-gray-500">Inventario valuado (a costo)</div>
                <div class="text-2xl font-bold" x-text="corto(k.inventario_costo)"></div>
                <div class="text-[11px] text-gray-400" x-text="k.inventario_unidades + ' unidades · obra en proceso ' + corto(k.obra_proceso) + ' · terminado ' + corto(k.terminado)"></div>
            </div>
            <div class="bg-white rounded-xl border border-gray-200 p-4">
                <div class="text-xs text-gray-500">Valor de venta del inventario</div>
                <div class="text-2xl font-bold text-blue-700" x-text="corto(k.inventario_valor)"></div>
                <div class="text-[11px] text-gray-400" x-text="'plusvalía sobre costo ' + corto(k.inventario_valor - k.inventario_costo)"></div>
            </div>
            <div class="bg-white rounded-xl border border-gray-200 p-4">
                <div class="text-xs text-gray-500" x-text="'Utilidad realizada ' + d.anio"></div>
                <div class="text-2xl font-bold" :class="k.utilidad_realizada < 0 ? 'text-red-600' : 'text-green-700'" x-text="corto(k.utilidad_realizada)"></div>
                <div class="text-[11px] text-gray-400" x-text="k.escrituradas + ' escrituradas · ' + corto(k.ingreso_realizado) + (k.margen_realizado !== null ? ' · ' + k.margen_realizado + '% margen' : '')"></div>
            </div>
            <div class="bg-white rounded-xl border border-gray-200 p-4">
                <div class="text-xs text-gray-500" x-text="'Contratos firmados ' + d.anio"></div>
                <div class="text-2xl font-bold" x-text="k.firmadas"></div>
                <div class="text-[11px] text-gray-400" x-text="corto(k.firmadas_monto) + ' · cobrado en el año ' + corto(k.cobrado)"></div>
            </div>
            <div class="bg-white rounded-xl border border-gray-200 p-4">
                <div class="text-xs text-gray-500">Cartera por cobrar</div>
                <div class="text-2xl font-bold" x-text="corto(k.por_cobrar)"></div>
                <div class="text-[11px]" :class="k.vencido > 0 ? 'text-red-600' : 'text-gray-400'" x-text="'vencido ' + corto(k.vencido)"></div>
            </div>
            <div class="bg-white rounded-xl border border-gray-200 p-4">
                <div class="text-xs text-gray-500">ROI de remates vendidos</div>
                <div class="text-2xl font-bold text-amber-700" x-text="k.roi_remates === null ? '—' : k.roi_remates + '%'"></div>
                <div class="text-[11px] text-gray-400" x-text="k.remates_vendidos + ' vendido(s) de ' + d.remates.length + (k.roi_remates_curso !== null ? ' · en curso ' + k.roi_remates_curso + '% proyectado' : '')"></div>
            </div>
            <div class="bg-white rounded-xl border border-gray-200 p-4 col-span-2">
                <div class="flex justify-between text-xs text-gray-500"><span>Ventas por mes (últimos 12)</span>
                    <span class="flex gap-3"><span class="flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-green-600"></span>Desarrollos</span><span class="flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-amber-500"></span>Remates</span></span></div>
                <div class="flex items-end gap-1 h-16 mt-2">
                    <template x-for="m in d.absorcion" :key="m.mes">
                        <div class="flex-1 flex flex-col justify-end h-full" :title="mesNombre(m.mes) + ': ' + (m.desarrollo + m.remate) + ' ventas · ' + dinero(m.monto)">
                            <div class="bg-amber-500 rounded-t-sm" :style="'height:' + (m.remate / maxAbs() * 100) + '%'"></div>
                            <div class="bg-green-600" :class="m.remate ? '' : 'rounded-t-sm'" :style="'height:' + (m.desarrollo / maxAbs() * 100) + '%'"></div>
                            <div x-show="!m.desarrollo && !m.remate" class="bg-gray-200 h-0.5"></div>
                        </div>
                    </template>
                </div>
                <div class="flex gap-1 text-[9px] text-gray-400 mt-1"><template x-for="m in d.absorcion" :key="m.mes"><div class="flex-1 text-center" x-text="mesNombre(m.mes).slice(0, 3)"></div></template></div>
            </div>
        </div>

        <div class="grid lg:grid-cols-2 gap-5">
            {{-- Inventario valuado --}}
            <section class="bg-white rounded-xl border border-gray-200 overflow-hidden">
                <div class="px-4 py-3 border-b font-semibold"><i class="fas fa-warehouse mr-1 text-[#083CAE]"></i> Inventario valuado por proyecto</div>
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-50 text-xs text-gray-500 uppercase"><tr><th class="px-3 py-2 text-left">Proyecto</th><th class="px-3 py-2 text-right">Unidades</th>
                        <th class="px-3 py-2 text-right">Costo</th><th class="px-3 py-2 text-right">Valor venta</th></tr></thead>
                    <tbody>
                        <template x-for="p in d.inventario" :key="p.id">
                            <tr class="border-t border-gray-100">
                                <td class="px-3 py-2"><a :href="p.url" class="text-[#083CAE] hover:underline" x-text="p.nombre"></a>
                                    <div class="text-[11px] text-gray-400" x-text="p.proceso + ' en proceso (' + corto(p.costo_proceso) + ') · ' + p.terminados + ' terminados (' + corto(p.costo_terminado) + ')' + (p.apartados ? ' · ' + p.apartados + ' apartados' : '')"></div></td>
                                <td class="px-3 py-2 text-right" x-text="p.unidades"></td>
                                <td class="px-3 py-2 text-right" x-text="dinero(p.costo)"></td>
                                <td class="px-3 py-2 text-right" x-text="dinero(p.valor)"></td>
                            </tr>
                        </template>
                        <tr x-show="!d.inventario.length"><td colspan="4" class="px-3 py-6 text-center text-gray-400">Sin inventario.</td></tr>
                    </tbody>
                </table>
            </section>

            {{-- Utilidad por proyecto --}}
            <section class="bg-white rounded-xl border border-gray-200 overflow-hidden">
                <div class="px-4 py-3 border-b font-semibold"><i class="fas fa-coins mr-1 text-[#083CAE]"></i> Utilidad proyectada por proyecto</div>
                <div class="p-4 space-y-3">
                    <template x-for="p in d.utilidad" :key="p.nombre">
                        <div>
                            <div class="flex justify-between text-sm"><span class="font-medium" x-text="p.nombre"></span>
                                <span :class="p.utilidad < 0 ? 'text-red-600' : 'text-green-700'" class="font-semibold" x-text="corto(p.utilidad) + (p.margen !== null ? ' · ' + p.margen + '%' : '')"></span></div>
                            <div class="flex h-2.5 rounded-full overflow-hidden bg-gray-100 mt-1">
                                <div class="bg-gray-400" :style="'width:' + Math.min(100, p.costo / maxIngreso() * 100) + '%'" :title="'Costo total ' + dinero(p.costo)"></div>
                                <div :class="p.utilidad < 0 ? 'bg-red-500' : 'bg-green-600'" :style="'width:' + Math.max(0, p.utilidad) / maxIngreso() * 100 + '%'" :title="'Utilidad ' + dinero(p.utilidad)"></div>
                            </div>
                            <div class="text-[11px] text-gray-400" x-text="'Ingresos ' + corto(p.ingresos) + ' · costo con lo que falta construir ' + corto(p.costo) + (p.roi !== null ? ' · ROI ' + p.roi + '%' : '')"></div>
                        </div>
                    </template>
                </div>
            </section>
        </div>

        {{-- Remates --}}
        <section class="bg-white rounded-xl border border-gray-200 overflow-x-auto" x-show="d.remates.length">
            <div class="px-4 py-3 border-b font-semibold"><i class="fas fa-gavel mr-1 text-amber-700"></i> Remates: inversión y retorno</div>
            <table class="min-w-full text-sm">
                <thead class="bg-gray-50 text-xs text-gray-500 uppercase"><tr><th class="px-3 py-2 text-left">Remate</th><th class="px-3 py-2 text-right">Inversión</th>
                    <th class="px-3 py-2 text-right">Precio</th><th class="px-3 py-2 text-right">Utilidad</th><th class="px-3 py-2 text-right">ROI</th>
                    <th class="px-3 py-2 text-right" title="Desde la adjudicación hasta la venta (o hasta hoy)">Días</th><th class="px-3 py-2 text-right" title="Solo para remates vendidos">ROI anualizado</th></tr></thead>
                <tbody>
                    <template x-for="r in d.remates" :key="r.folio">
                        <tr class="border-t border-gray-100">
                            <td class="px-3 py-2"><a :href="r.url" class="text-[#083CAE] hover:underline" x-text="r.titulo"></a>
                                <div class="text-[11px] text-gray-400" x-text="r.folio + ' · ' + (r.vendido ? 'vendido' : 'en curso (precio de lista)')"></div></td>
                            <td class="px-3 py-2 text-right" x-text="dinero(r.inversion)"></td>
                            <td class="px-3 py-2 text-right" x-text="r.precio ? dinero(r.precio) : '—'"></td>
                            <td class="px-3 py-2 text-right" :class="r.utilidad < 0 ? 'text-red-600' : ''" x-text="r.utilidad === null ? '—' : dinero(r.utilidad)"></td>
                            <td class="px-3 py-2 text-right font-semibold" :class="r.roi === null ? '' : (r.roi >= r.objetivo ? 'text-green-700' : 'text-amber-600')"
                                :title="'Objetivo ' + r.objetivo + '%'" x-text="r.roi === null ? '—' : r.roi + '%'"></td>
                            <td class="px-3 py-2 text-right" x-text="r.dias ?? '—'"></td>
                            <td class="px-3 py-2 text-right" x-text="r.roi_anual === null ? '—' : r.roi_anual + '%'"></td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </section>

        <div class="grid lg:grid-cols-3 gap-5">
            {{-- Tiempos --}}
            <section class="bg-white rounded-xl border border-gray-200 p-4 space-y-2 text-sm">
                <div class="font-semibold"><i class="fas fa-stopwatch mr-1 text-[#083CAE]"></i> Días promedio · remates</div>
                <template x-for="t in d.tiempos.remates" :key="t[0]">
                    <div class="flex justify-between"><span class="text-gray-500" x-text="t[0]"></span><b x-text="t[1] === null ? '—' : t[1] + ' días'"></b></div>
                </template>
            </section>
            <section class="bg-white rounded-xl border border-gray-200 p-4 space-y-2 text-sm">
                <div class="font-semibold"><i class="fas fa-file-signature mr-1 text-[#083CAE]"></i> Días promedio · ventas</div>
                <template x-for="t in d.tiempos.ventas" :key="t[0]">
                    <div class="flex justify-between"><span class="text-gray-500" x-text="t[0]"></span><b x-text="t[1] === null ? '—' : t[1] + ' días'"></b></div>
                </template>
            </section>
            <section class="bg-white rounded-xl border border-gray-200 p-4 space-y-2 text-sm">
                <div class="font-semibold"><i class="fas fa-hard-hat mr-1 text-[#083CAE]"></i> Obra por prototipo (días)</div>
                <template x-for="o in d.tiempos.obra" :key="o.nombre">
                    <div>
                        <div class="flex justify-between"><span class="text-gray-500" x-text="o.nombre + ' · ' + o.terminadas + ' terminadas, ' + o.en_obra + ' en obra'"></span>
                            <b :class="o.real && o.plan && o.real > o.plan ? 'text-red-600' : 'text-green-700'" x-text="(o.real ?? '—') + ' / ' + (o.plan ?? '—')"></b></div>
                        <div class="text-[11px] text-gray-400">real promedio / plan del prototipo</div>
                    </div>
                </template>
                <div x-show="!d.tiempos.obra.length" class="text-gray-400 text-xs">Sin prototipos con obra.</div>
            </section>
        </div>

        {{-- Utilidad realizada --}}
        <section class="bg-white rounded-xl border border-gray-200 overflow-x-auto">
            <div class="px-4 py-3 border-b font-semibold" x-text="'Ventas escrituradas en ' + d.anio + ' (utilidad realizada)'"></div>
            <table class="min-w-full text-sm">
                <thead class="bg-gray-50 text-xs text-gray-500 uppercase"><tr><th class="px-3 py-2 text-left">Venta</th><th class="px-3 py-2 text-left">Escritura</th>
                    <th class="px-3 py-2 text-right">Precio</th><th class="px-3 py-2 text-right">Costo</th><th class="px-3 py-2 text-right">Comisión</th>
                    <th class="px-3 py-2 text-right">Utilidad</th><th class="px-3 py-2 text-right">Margen</th></tr></thead>
                <tbody>
                    <template x-for="v in d.realizada" :key="v.folio">
                        <tr class="border-t border-gray-100">
                            <td class="px-3 py-2"><a :href="v.url" class="text-[#083CAE] hover:underline" x-text="v.folio"></a> <span class="text-gray-500 text-xs" x-text="v.inmueble"></span></td>
                            <td class="px-3 py-2" x-text="fecha(v.fecha)"></td>
                            <td class="px-3 py-2 text-right" x-text="dinero(v.precio)"></td>
                            <td class="px-3 py-2 text-right" x-text="dinero(v.costo)"></td>
                            <td class="px-3 py-2 text-right" x-text="dinero(v.comision)"></td>
                            <td class="px-3 py-2 text-right font-semibold" :class="v.utilidad < 0 ? 'text-red-600' : 'text-green-700'" x-text="dinero(v.utilidad)"></td>
                            <td class="px-3 py-2 text-right" x-text="v.margen === null ? '—' : v.margen + '%'"></td>
                        </tr>
                    </template>
                    <tr x-show="!d.realizada.length"><td colspan="7" class="px-3 py-6 text-center text-gray-400">Sin escrituras en el año.</td></tr>
                </tbody>
            </table>
        </section>
    </main>
</div>
<script>
function tableroInmobiliario(d) {
    const fmt = new Intl.NumberFormat('es-MX', { style: 'currency', currency: 'MXN', maximumFractionDigits: 0 });
    return {
        d, get k() { return this.d.kpis; },
        dinero(v) { return fmt.format(+v || 0); },
        corto(v) { v = +v || 0; const s = v < 0 ? '-' : ''; v = Math.abs(v); return s + (v >= 1e6 ? '$' + (v / 1e6).toFixed(2) + ' M' : v >= 1e3 ? '$' + Math.round(v / 1e3) + ' mil' : fmt.format(v)); },
        fecha(v) { if (!v) return '—'; const [y, m, dd] = String(v).slice(0, 10).split('-'); return dd + '/' + m + '/' + y; },
        mesNombre(ym) { const [y, m] = ym.split('-'); return ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'][+m - 1] + ' ' + y; },
        maxAbs() { return Math.max(1, ...this.d.absorcion.map(m => m.desarrollo + m.remate)); },
        maxIngreso() { return Math.max(1, ...this.d.utilidad.map(p => Math.max(p.ingresos, p.costo))); },
    };
}
</script>
@endsection
