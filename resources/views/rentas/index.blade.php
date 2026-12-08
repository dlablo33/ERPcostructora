@extends('layouts.navigation')
@section('title', 'Rentas')

@section('content')
<style>[x-cloak]{display:none!important}</style>
<div class="min-h-screen bg-gray-50 text-gray-800 pt-2" x-data="rentas(@js($contratos), @js($disponibles), @js($inquilinos), @js($catalogos), {{ (int) $totalRentables }})">
    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-5">
        <div class="flex flex-col md:flex-row md:items-end md:justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold text-gray-900"><i class="fas fa-key text-[#0f766e] mr-1"></i> Rentas</h1>
                <p class="text-sm text-gray-500 mt-1">Contratos de arrendamiento de casas, locales y bodegas: condiciones, inquilino, garantía, expediente, entrega, cobranza y facturación.</p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('inmobiliaria.rentas.tablero') }}" class="px-3 py-2 text-sm rounded-lg border border-gray-300 bg-white hover:bg-gray-50"><i class="fas fa-chart-line mr-1"></i> Tablero</a>
                <a href="{{ route('inmobiliaria.rentas.contabilidad') }}" class="px-3 py-2 text-sm rounded-lg border border-gray-300 bg-white hover:bg-gray-50"><i class="fas fa-book mr-1"></i> Contabilidad</a>
                <a href="{{ route('inmobiliaria.rentas.create') }}" class="px-4 py-2 text-sm rounded-lg bg-[#0f766e] text-white font-semibold hover:opacity-90"><i class="fas fa-plus mr-1"></i> Nuevo contrato</a>
            </div>
        </div>

        @unless($giroActivo)
            <div class="p-3 rounded-lg bg-amber-50 border border-amber-200 text-sm text-amber-800">
                El giro <b>Arrendamiento</b> no está activo: actívalo en <a href="{{ route('config.giro') }}" class="underline">Configuración › Giro de la empresa</a> para ver Rentas en el menú y los estatus de renta en Inmuebles.
            </div>
        @endunless

        <div class="grid grid-cols-2 lg:grid-cols-6 gap-3">
            <template x-for="k in kpis()" :key="k.titulo">
                <div class="bg-white rounded-xl border border-gray-200 p-4">
                    <div class="text-xs text-gray-500" x-text="k.titulo"></div>
                    <div class="text-xl font-bold mt-1" :style="k.color ? 'color:' + k.color : ''" x-text="k.valor"></div>
                    <div class="text-xs text-gray-400 mt-1" x-text="k.nota"></div>
                </div>
            </template>
        </div>

        <div class="flex flex-wrap gap-1 border-b border-gray-200">
            <template x-for="t in [['contratos', 'fa-file-contract', 'Contratos (' + contratos.length + ')'], ['disponibles', 'fa-door-open', 'Disponibles para renta (' + disponibles.length + ')'], ['cobranza', 'fa-hand-holding-usd', 'Cobranza'], ['inquilinos', 'fa-users', 'Inquilinos (' + inquilinos.length + ')']]" :key="t[0]">
                <button @click="tab = t[0]" class="px-3 py-2 text-sm -mb-px border-b-2" :class="tab === t[0] ? 'border-[#0f766e] text-[#0f766e] font-semibold' : 'border-transparent text-gray-500 hover:text-gray-800'">
                    <i class="fas mr-1" :class="t[1]"></i><span x-text="t[2]"></span></button>
            </template>
        </div>

        <div x-show="tab === 'contratos'" class="bg-white rounded-xl border border-gray-200">
            <div class="p-3 flex flex-wrap gap-3 items-end border-b">
                <label class="text-xs text-gray-500 flex-1 min-w-[200px]">Buscar<input x-model="f.q" placeholder="Folio, inmueble, inquilino…" class="mt-1 w-full text-sm border border-gray-300 rounded-lg px-3 py-2"></label>
                <label class="text-xs text-gray-500">Estatus<select x-model="f.estatus" class="mt-1 text-sm border border-gray-300 rounded-lg px-2 py-2">
                    <option value="">Activos</option><option value="todos">Todos</option>
                    <template x-for="(e, k) in cat.estatus" :key="k"><option :value="k" x-text="e.nombre"></option></template></select></label>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="text-xs text-gray-500 bg-gray-50"><tr>
                        <th class="px-3 py-2 text-left">Folio</th><th class="px-3 py-2 text-left">Inmueble</th><th class="px-3 py-2 text-left">Inquilino</th>
                        <th class="px-3 py-2 text-left">Estatus</th><th class="px-3 py-2 text-right">Renta mensual</th><th class="px-3 py-2 text-left">Vigencia</th><th class="px-3 py-2 text-left">Vence</th><th class="px-3 py-2 text-right">Saldo vencido</th></tr></thead>
                    <tbody>
                        <template x-for="c in filtrados()" :key="c.id">
                            <tr class="border-b hover:bg-gray-50 cursor-pointer" @click="location.href = c.url">
                                <td class="px-3 py-2 font-medium text-[#083CAE]" x-text="c.folio"></td>
                                <td class="px-3 py-2"><div x-text="c.inmueble"></div><div class="text-xs text-gray-400" x-text="c.tipo + (c.inmueble !== c.clave ? ' · ' + c.clave : '')"></div></td>
                                <td class="px-3 py-2"><div x-text="c.inquilino"></div><div class="text-xs text-gray-400" x-text="c.telefono || ''"></div></td>
                                <td class="px-3 py-2"><span class="text-xs px-2 py-0.5 rounded-full text-white" :style="'background:' + cat.estatus[c.estatus].color" x-text="cat.estatus[c.estatus].nombre"></span>
                                    <span x-show="c.estatus === 'vigente' && !c.entregado" class="ml-1 text-[11px] text-amber-700">sin entrega</span></td>
                                <td class="px-3 py-2 text-right"><div x-text="dinero(c.total_mensual)"></div><div class="text-xs text-gray-400" x-text="c.uso === 'comercial' ? 'con IVA' : 'exento'"></div></td>
                                <td class="px-3 py-2 whitespace-nowrap text-xs" x-text="fecha(c.inicio) + ' – ' + fecha(c.fin)"></td>
                                <td class="px-3 py-2 text-xs" :class="c.dias_para_vencer !== null && c.dias_para_vencer <= 60 ? 'text-amber-700 font-semibold' : 'text-gray-500'"
                                    x-text="c.dias_para_vencer === null ? '' : (c.dias_para_vencer >= 0 ? 'en ' + c.dias_para_vencer + ' días' : 'vencido')"></td>
                                <td class="px-3 py-2 text-right whitespace-nowrap" :class="c.cobranza?.vencido > 0 ? 'text-red-600 font-semibold' : 'text-gray-400'"
                                    x-text="c.cobranza ? (c.cobranza.vencido > 0 ? dinero(c.cobranza.vencido) : 'Al corriente') : ''"></td>
                            </tr>
                        </template>
                    </tbody>
                </table>
                <p x-show="!filtrados().length" class="text-sm text-gray-400 text-center py-8">No hay contratos con esos filtros.</p>
            </div>
        </div>

        <div x-show="tab === 'disponibles'" x-cloak class="grid sm:grid-cols-2 lg:grid-cols-3 gap-3">
            <template x-for="i in disponibles" :key="i.id">
                <div class="bg-white rounded-xl border border-gray-200 p-4 space-y-1">
                    <a :href="i.url" class="font-semibold text-gray-900 hover:underline" x-text="i.nombre || i.clave"></a>
                    <div class="text-xs text-gray-500" x-text="i.tipo + ' · ' + i.clave"></div>
                    <div class="flex items-center justify-between pt-2">
                        <span class="font-semibold text-[#0f766e]" x-text="i.renta ? dinero(i.renta) + '/mes' : 'Sin renta de lista'"></span>
                        <a :href="i.nuevo" class="text-xs px-3 py-1.5 rounded-lg bg-[#0f766e] text-white">Rentar</a>
                    </div>
                </div>
            </template>
            <p x-show="!disponibles.length" class="text-sm text-gray-400 py-6">No hay inmuebles disponibles para renta. En la ficha del inmueble cambia su destino a renta y su estatus a disponible para renta.</p>
        </div>

        <div x-show="tab === 'cobranza'" x-cloak class="bg-white rounded-xl border border-gray-200">
            <div class="p-3 border-b text-sm text-gray-600">Antigüedad de saldos vencidos (pasados los días de gracia) por contrato. El detalle, los cobros y las facturas están en la pestaña Cobranza de cada contrato.</div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="text-xs text-gray-500 bg-gray-50"><tr>
                        <th class="px-3 py-2 text-left">Contrato</th><th class="px-3 py-2 text-left">Inquilino</th>
                        <th class="px-3 py-2 text-right">1–30 días</th><th class="px-3 py-2 text-right">31–60</th><th class="px-3 py-2 text-right">61–90</th><th class="px-3 py-2 text-right">Más de 90</th>
                        <th class="px-3 py-2 text-right">Total vencido</th><th class="px-3 py-2 text-right">Depósito por cobrar</th><th class="px-3 py-2 text-right">Por facturar</th></tr></thead>
                    <tbody>
                        <template x-for="c in cartera()" :key="c.id">
                            <tr class="border-b hover:bg-gray-50 cursor-pointer" @click="location.href = c.url">
                                <td class="px-3 py-2"><div class="font-medium text-[#083CAE]" x-text="c.folio"></div><div class="text-xs text-gray-400" x-text="c.inmueble"></div></td>
                                <td class="px-3 py-2" x-text="c.inquilino"></td>
                                <template x-for="k in ['1_30', '31_60', '61_90', '90_mas']" :key="k">
                                    <td class="px-3 py-2 text-right" :class="c.cobranza.antiguedad[k] > 0 ? (k === '1_30' ? 'text-amber-700' : 'text-red-600 font-semibold') : 'text-gray-300'"
                                        x-text="c.cobranza.antiguedad[k] > 0 ? dinero(c.cobranza.antiguedad[k]) : '—'"></td>
                                </template>
                                <td class="px-3 py-2 text-right font-semibold" :class="c.cobranza.vencido > 0 ? 'text-red-600' : 'text-gray-400'" x-text="c.cobranza.vencido > 0 ? dinero(c.cobranza.vencido) : 'Al corriente'"></td>
                                <td class="px-3 py-2 text-right" x-text="c.cobranza.deposito_pendiente > 0 ? dinero(c.cobranza.deposito_pendiente) : '—'"></td>
                                <td class="px-3 py-2 text-right" x-text="c.cobranza.por_facturar || '—'"></td>
                            </tr>
                        </template>
                    </tbody>
                    <tfoot x-show="cartera().length" class="text-sm font-semibold bg-gray-50"><tr>
                        <td class="px-3 py-2" colspan="2">Total</td>
                        <template x-for="k in ['1_30', '31_60', '61_90', '90_mas']" :key="k"><td class="px-3 py-2 text-right" x-text="dinero(suma(c => c.cobranza.antiguedad[k]))"></td></template>
                        <td class="px-3 py-2 text-right text-red-600" x-text="dinero(suma(c => c.cobranza.vencido))"></td>
                        <td class="px-3 py-2 text-right" x-text="dinero(suma(c => c.cobranza.deposito_pendiente))"></td>
                        <td class="px-3 py-2 text-right" x-text="suma(c => c.cobranza.por_facturar)"></td></tr></tfoot>
                </table>
                <p x-show="!cartera().length" class="text-sm text-gray-400 text-center py-8">No hay contratos firmados con cobranza.</p>
            </div>
        </div>

        <div x-show="tab === 'inquilinos'" x-cloak class="bg-white rounded-xl border border-gray-200 overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="text-xs text-gray-500 bg-gray-50"><tr><th class="px-3 py-2 text-left">Inquilino</th><th class="px-3 py-2 text-left">RFC</th>
                    <th class="px-3 py-2 text-left">Contacto</th><th class="px-3 py-2 text-left">Tipo</th><th class="px-3 py-2 text-right">Contratos vigentes</th></tr></thead>
                <tbody>
                    <template x-for="q in inquilinos" :key="q.id">
                        <tr class="border-b"><td class="px-3 py-2" x-text="q.nombre"></td><td class="px-3 py-2" x-text="q.rfc || '—'"></td>
                            <td class="px-3 py-2 text-xs" x-text="[q.telefono, q.email].filter(Boolean).join(' · ') || '—'"></td>
                            <td class="px-3 py-2 text-xs" x-text="cat.tipos_persona[q.tipo_persona]"></td><td class="px-3 py-2 text-right" x-text="q.vigentes"></td></tr>
                    </template>
                </tbody>
            </table>
            <p x-show="!inquilinos.length" class="text-sm text-gray-400 text-center py-8">Los inquilinos se registran al crear un contrato.</p>
        </div>
    </main>
</div>

<script>
function rentas(contratos, disponibles, inquilinos, cat, rentables) {
    const fmt = new Intl.NumberFormat('es-MX', { style: 'currency', currency: 'MXN', maximumFractionDigits: 0 });
    return {
        contratos, disponibles, inquilinos, cat, rentables, tab: 'contratos', f: { q: '', estatus: '' },
        dinero(v) { return fmt.format(+v || 0); },
        fecha(v) { return v ? v.split('-').reverse().join('/') : ''; },
        filtrados() {
            const q = this.f.q.trim().toLowerCase();
            return this.contratos.filter(c => (!q || [c.folio, c.inmueble, c.clave, c.inquilino].some(v => (v || '').toLowerCase().includes(q)))
                && (this.f.estatus === 'todos' || (this.f.estatus ? c.estatus === this.f.estatus : ['borrador', 'vigente'].includes(c.estatus))));
        },
        cartera() {
            return this.contratos.filter(c => c.cobranza).sort((a, b) => b.cobranza.vencido - a.cobranza.vencido);
        },
        suma(fn) { return this.cartera().reduce((s, c) => s + (+fn(c) || 0), 0); },
        kpis() {
            const vig = this.contratos.filter(c => c.estatus === 'vigente');
            const porVencer = vig.filter(c => c.dias_para_vencer !== null && c.dias_para_vencer <= 60);
            return [
                { titulo: 'Contratos vigentes', valor: vig.length, nota: this.contratos.filter(c => c.estatus === 'borrador').length + ' en borrador', color: '#0f766e' },
                { titulo: 'Renta mensual contratada', valor: this.dinero(vig.reduce((s, c) => s + (+c.total_mensual || 0), 0)), nota: 'incluye IVA y mantenimiento' },
                { titulo: 'Ocupación', valor: this.rentables ? Math.round(vig.length / this.rentables * 100) + ' %' : '—', nota: vig.length + ' de ' + this.rentables + ' inmuebles para renta' },
                { titulo: 'Por vencer (60 días)', valor: porVencer.length, nota: 'renovar o preparar desocupación', color: porVencer.length ? '#b45309' : '' },
                { titulo: 'Sin entrega registrada', valor: vig.filter(c => !c.entregado).length, nota: 'contratos vigentes' },
                { titulo: 'Cartera vencida', valor: this.dinero(this.suma(c => c.cobranza.vencido)), nota: this.suma(c => c.cobranza.rentas_vencidas) + ' renta(s) vencida(s)',
                  color: this.suma(c => c.cobranza.vencido) > 0 ? '#dc2626' : '' },
            ];
        },
    };
}
</script>
@endsection
