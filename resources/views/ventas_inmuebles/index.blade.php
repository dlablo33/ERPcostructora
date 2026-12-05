@extends('layouts.navigation')
@section('title', 'Ventas inmobiliarias')

@section('content')
<style>[x-cloak]{display:none!important}.campo{margin-top:.25rem;width:100%;border:1px solid #d1d5db;border-radius:.5rem;padding:.5rem;font-size:.875rem;background:#fff;color:#1f2937}</style>
<div class="min-h-screen bg-gray-50 text-gray-800 pt-2"
     x-data="ventasInmuebles(@js($ventas), @js($cobranza), @js($compradores), @js($catalogos), @js($usuarios), @js($inmueblesLibres), {{ $cobradoMes }}, {{ $cobradoMesAnterior }})">
    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-5">
        <div class="flex flex-col md:flex-row md:items-end md:justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold text-gray-900"><i class="fas fa-file-signature text-[#083CAE] mr-1"></i> Ventas inmobiliarias</h1>
                <p class="text-sm text-gray-500 mt-1">Prospectos, apartados, contratos con plan de pagos, cobranza, escrituración y entrega de casas, lotes y departamentos.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('inmuebles.index') }}" class="px-3 py-2 text-sm rounded-lg bg-white border border-gray-300 hover:bg-gray-100"><i class="fas fa-home mr-1"></i> Inmuebles</a>
                <button @click="editarComprador({})" class="px-3 py-2 text-sm rounded-lg bg-white border border-gray-300 hover:bg-gray-100"><i class="fas fa-user-plus mr-1"></i> Nuevo prospecto</button>
                <a href="{{ route('inmobiliaria.ventas.create') }}" class="px-3 py-2 text-sm rounded-lg bg-[#083CAE] text-white hover:bg-blue-800"><i class="fas fa-handshake mr-1"></i> Apartar inmueble</a>
            </div>
        </div>

        <div class="grid grid-cols-2 lg:grid-cols-6 gap-3">
            <template x-for="k in kpis()" :key="k.titulo">
                <div class="bg-white rounded-xl border border-gray-200 p-4">
                    <div class="text-xs text-gray-500" x-text="k.titulo"></div>
                    <div class="text-xl font-bold mt-1 truncate" :style="k.color ? 'color:' + k.color : ''" x-text="k.valor"></div>
                    <div class="text-xs text-gray-400 mt-0.5 truncate" x-text="k.nota" :title="k.nota"></div>
                </div>
            </template>
        </div>

        <div class="bg-white rounded-xl border border-gray-200">
            <div class="flex border-b border-gray-200 overflow-x-auto text-sm">
                <template x-for="t in [['ventas','fa-file-signature','Ventas'],['cobranza','fa-hand-holding-usd','Cobranza'],['prospectos','fa-user-friends','Prospectos y compradores'],['comisiones','fa-percent','Comisiones']]" :key="t[0]">
                    <button @click="tab = t[0]" class="px-4 py-3 whitespace-nowrap border-b-2" :class="tab === t[0] ? 'border-[#083CAE] text-[#083CAE] font-semibold' : 'border-transparent text-gray-500 hover:text-gray-800'">
                        <i class="fas mr-1" :class="t[1]"></i> <span x-text="t[2]"></span>
                        <span x-show="t[0] === 'cobranza' && vencidos().length" class="ml-1 text-xs bg-red-600 text-white rounded-full px-1.5" x-text="vencidos().length"></span></button>
                </template>
            </div>

            {{-- Ventas --}}
            <div x-show="tab === 'ventas'" class="p-4 space-y-3">
                <div class="flex flex-wrap gap-3 items-end">
                    <label class="text-xs text-gray-500 flex-1 min-w-[200px]">Buscar<input x-model="f.q" class="campo" placeholder="Folio, comprador, inmueble…"></label>
                    <label class="text-xs text-gray-500">Estatus<select x-model="f.estatus" class="campo w-44"><option value="">Activas</option><option value="todas">Todas</option>
                        <template x-for="(e, k) in cat.estatus" :key="k"><option :value="k" x-text="e.nombre"></option></template></select></label>
                    <label class="text-xs text-gray-500">Proyecto<select x-model="f.proyecto" class="campo w-56"><option value="">Todos</option>
                        <template x-for="p in proyectos()" :key="p[0]"><option :value="p[0]" x-text="p[1]"></option></template></select></label>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-gray-50 text-gray-600 text-xs uppercase"><tr>
                            <th class="text-left px-3 py-2">Folio</th><th class="text-left px-3 py-2">Inmueble</th><th class="text-left px-3 py-2">Comprador</th>
                            <th class="text-left px-3 py-2">Estatus</th><th class="text-left px-3 py-2">Forma de pago</th><th class="text-right px-3 py-2">Precio</th>
                            <th class="px-3 py-2 w-40">Cobrado</th><th class="text-right px-3 py-2">Saldo</th><th class="text-left px-3 py-2">Siguiente pago</th>
                        </tr></thead>
                        <tbody>
                            <template x-for="v in ventasFiltradas()" :key="v.id">
                                <tr class="border-t border-gray-100 hover:bg-blue-50 cursor-pointer" @click="location.href = v.url">
                                    <td class="px-3 py-2 font-medium" x-text="v.folio"></td>
                                    <td class="px-3 py-2"><span x-text="v.inmueble"></span><div class="text-xs text-gray-400" x-text="v.proyecto"></div></td>
                                    <td class="px-3 py-2"><span x-text="v.comprador"></span><div class="text-xs text-gray-400" x-text="v.asesor ? 'Asesor: ' + v.asesor : ''"></div></td>
                                    <td class="px-3 py-2"><span class="text-xs px-2 py-0.5 rounded-full text-white whitespace-nowrap" :style="'background:' + cat.estatus[v.estatus].color" x-text="cat.estatus[v.estatus].nombre"></span>
                                        <div x-show="v.estatus === 'apartado' && v.vence_apartado" class="text-[11px] mt-0.5" :class="dias(v.vence_apartado) <= 2 ? 'text-red-600' : 'text-gray-400'" x-text="'vence ' + fecha(v.vence_apartado)"></div></td>
                                    <td class="px-3 py-2 text-xs text-gray-600" x-text="cat.formas_pago[v.forma_pago]"></td>
                                    <td class="px-3 py-2 text-right" x-text="dinero(v.precio)"></td>
                                    <td class="px-3 py-2"><div class="h-2 bg-gray-100 rounded"><div class="h-2 rounded bg-green-600" :style="'width:' + v.avance + '%'"></div></div>
                                        <div class="text-[11px] text-gray-500 mt-0.5" x-text="dinero(v.cobrado) + ' · ' + v.avance + '%'"></div></td>
                                    <td class="px-3 py-2 text-right"><span x-text="dinero(v.saldo)"></span>
                                        <div x-show="v.vencido > 0" class="text-[11px] text-red-600 font-semibold" x-text="dinero(v.vencido) + ' vencido'"></div></td>
                                    <td class="px-3 py-2 text-xs" x-text="v.siguiente && v.estatus !== 'cancelada' ? fecha(v.siguiente.fecha) + ' · ' + dinero(v.siguiente.saldo) : '—'"></td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                    <p x-show="!ventasFiltradas().length" class="text-center text-gray-500 py-8">Sin ventas con estos filtros.</p>
                </div>
            </div>

            {{-- Cobranza --}}
            <div x-show="tab === 'cobranza'" class="p-4 space-y-3">
                <div class="grid grid-cols-2 md:grid-cols-5 gap-3 text-sm">
                    <template x-for="b in antiguedad()" :key="b[0]">
                        <div class="rounded-lg border p-3" :class="b[2]"><div class="text-xs" x-text="b[0]"></div><div class="font-bold" x-text="dinero(b[1])"></div></div>
                    </template>
                </div>
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 text-gray-600 text-xs uppercase"><tr>
                        <th class="text-left px-3 py-2">Vence</th><th class="text-left px-3 py-2">Comprador</th><th class="text-left px-3 py-2">Inmueble</th>
                        <th class="text-left px-3 py-2">Concepto</th><th class="text-right px-3 py-2">Monto</th><th class="text-right px-3 py-2">Saldo</th><th class="text-left px-3 py-2">Asesor</th>
                    </tr></thead>
                    <tbody>
                        <template x-for="c in cobranza" :key="c.id">
                            <tr class="border-t border-gray-100 hover:bg-blue-50 cursor-pointer" @click="location.href = '/inmobiliaria/ventas/' + c.venta_id" :class="c.estatus === 'vencido' ? 'bg-red-50' : ''">
                                <td class="px-3 py-2"><span x-text="fecha(c.fecha)"></span>
                                    <div class="text-[11px]" :class="c.estatus === 'vencido' ? 'text-red-600 font-semibold' : 'text-gray-400'" x-text="c.estatus === 'vencido' ? c.dias_vencido + ' días de atraso' : 'en ' + dias(c.fecha) + ' días'"></div></td>
                                <td class="px-3 py-2"><span x-text="c.comprador"></span><div class="text-xs text-gray-400" x-text="c.telefono || ''"></div></td>
                                <td class="px-3 py-2 text-gray-600"><span x-text="c.inmueble"></span> <span class="text-xs text-gray-400" x-text="c.folio"></span></td>
                                <td class="px-3 py-2" x-text="c.concepto"></td>
                                <td class="px-3 py-2 text-right" x-text="dinero(c.monto)"></td>
                                <td class="px-3 py-2 text-right font-semibold" x-text="dinero(c.saldo)"></td>
                                <td class="px-3 py-2 text-xs text-gray-500" x-text="c.asesor || '—'"></td>
                            </tr>
                        </template>
                    </tbody>
                </table>
                <p x-show="!cobranza.length" class="text-center text-gray-500 py-8">Sin pagos vencidos ni por vencer en los próximos 30 días.</p>
            </div>

            {{-- Prospectos --}}
            <div x-show="tab === 'prospectos'" class="p-4 space-y-3">
                <div class="flex flex-wrap gap-3 items-end">
                    <label class="text-xs text-gray-500 flex-1 min-w-[200px]">Buscar<input x-model="fc.q" class="campo" placeholder="Nombre, teléfono, correo…"></label>
                    <label class="text-xs text-gray-500">Estatus<select x-model="fc.estatus" class="campo w-40"><option value="">Todos</option>
                        <template x-for="(e, k) in cat.estatus_comprador" :key="k"><option :value="k" x-text="e"></option></template></select></label>
                </div>
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 text-gray-600 text-xs uppercase"><tr>
                        <th class="text-left px-3 py-2">Nombre</th><th class="text-left px-3 py-2">Contacto</th><th class="text-left px-3 py-2">Origen</th>
                        <th class="text-left px-3 py-2">Interés</th><th class="text-right px-3 py-2">Presupuesto</th><th class="text-left px-3 py-2">Próximo contacto</th>
                        <th class="text-left px-3 py-2">Estatus</th><th></th>
                    </tr></thead>
                    <tbody>
                        <template x-for="c in compradoresFiltrados()" :key="c.id">
                            <tr class="border-t border-gray-100 hover:bg-gray-50">
                                <td class="px-3 py-2 font-medium"><span x-text="c.nombre"></span><div class="text-xs text-gray-400" x-text="c.asesor ? 'Asesor: ' + c.asesor : ''"></div></td>
                                <td class="px-3 py-2 text-xs"><div x-text="c.telefono || ''"></div><div class="text-gray-400" x-text="c.email || ''"></div></td>
                                <td class="px-3 py-2 text-xs text-gray-600" x-text="cat.origenes[c.origen]"></td>
                                <td class="px-3 py-2 text-xs"><span x-text="c.inmueble_interes || c.interes || '—'"></span>
                                    <div class="text-gray-400" x-text="c.forma_pago_interes ? cat.formas_pago[c.forma_pago_interes] : ''"></div></td>
                                <td class="px-3 py-2 text-right" x-text="c.presupuesto ? dinero(c.presupuesto) : '—'"></td>
                                <td class="px-3 py-2 text-xs" :class="c.proximo_contacto && dias(c.proximo_contacto) <= 0 && c.estatus === 'prospecto' ? 'text-red-600 font-semibold' : ''" x-text="fecha(c.proximo_contacto)"></td>
                                <td class="px-3 py-2"><span class="text-xs px-2 py-0.5 rounded-full" :class="{prospecto:'bg-amber-100 text-amber-800', comprador:'bg-green-100 text-green-800', descartado:'bg-gray-100 text-gray-500'}[c.estatus]" x-text="cat.estatus_comprador[c.estatus]"></span></td>
                                <td class="px-3 py-2 text-right whitespace-nowrap">
                                    <button @click="editarComprador(c)" class="text-gray-400 hover:text-[#083CAE] px-1" title="Editar"><i class="fas fa-pen"></i></button>
                                    <a x-show="c.estatus !== 'descartado'" :href="'/inmobiliaria/ventas/nueva?comprador=' + c.id + (c.inmueble_interes_id ? '&inmueble=' + c.inmueble_interes_id : '')" class="text-gray-400 hover:text-green-700 px-1" title="Apartar un inmueble"><i class="fas fa-handshake"></i></a>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            {{-- Comisiones --}}
            <div x-show="tab === 'comisiones'" class="p-4">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 text-gray-600 text-xs uppercase"><tr>
                        <th class="text-left px-3 py-2">Venta</th><th class="text-left px-3 py-2">Inmueble</th><th class="text-left px-3 py-2">Comisionista / asesor</th>
                        <th class="text-left px-3 py-2">Estatus venta</th><th class="text-right px-3 py-2">Comisión</th><th class="text-left px-3 py-2">Pago</th>
                    </tr></thead>
                    <tbody>
                        <template x-for="v in ventas.filter(v => v.comision > 0 && v.estatus !== 'cancelada')" :key="v.id">
                            <tr class="border-t border-gray-100 hover:bg-blue-50 cursor-pointer" @click="location.href = v.url">
                                <td class="px-3 py-2 font-medium" x-text="v.folio"></td><td class="px-3 py-2" x-text="v.inmueble"></td>
                                <td class="px-3 py-2" x-text="v.comisionista || v.asesor || '—'"></td>
                                <td class="px-3 py-2"><span class="text-xs px-2 py-0.5 rounded-full text-white" :style="'background:' + cat.estatus[v.estatus].color" x-text="cat.estatus[v.estatus].nombre"></span></td>
                                <td class="px-3 py-2 text-right font-semibold" x-text="dinero(v.comision)"></td>
                                <td class="px-3 py-2 text-xs" :class="v.comision_programada ? 'text-green-700' : 'text-gray-500'" x-text="v.comision_programada ? 'Programada en Tesorería' : (['escriturada','entregada'].includes(v.estatus) ? 'Por programar' : 'Al escriturar')"></td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    {{-- Prospecto / comprador --}}
    <div x-show="fcom" x-cloak class="fixed inset-0 bg-black/40 z-[99990] flex items-center justify-center p-4" @keydown.escape.window="fcom = null">
        <template x-if="fcom">
        <div class="bg-white rounded-xl shadow-xl w-full max-w-2xl p-5 space-y-3 max-h-[90vh] overflow-y-auto" @click.outside="fcom = null">
            <h3 class="font-semibold" x-text="fcom.id ? 'Editar ' + fcom.nombre : 'Nuevo prospecto'"></h3>
            <div class="grid sm:grid-cols-3 gap-3">
                <label class="sm:col-span-2 text-xs text-gray-500">Nombre *<input x-model="fcom.nombre" class="campo"></label>
                <label class="text-xs text-gray-500">Origen *<select x-model="fcom.origen" class="campo"><template x-for="(o, k) in cat.origenes" :key="k"><option :value="k" x-text="o" :selected="k === fcom.origen"></option></template></select></label>
                <label class="text-xs text-gray-500">Teléfono<input x-model="fcom.telefono" class="campo"></label>
                <label class="text-xs text-gray-500">Correo<input x-model="fcom.email" class="campo"></label>
                <label class="text-xs text-gray-500">Asesor<select x-model="fcom.asesor_id" class="campo"><option value="">—</option><template x-for="u in usuarios" :key="u.id"><option :value="u.id" x-text="u.name" :selected="u.id == fcom.asesor_id"></option></template></select></label>
                <label class="text-xs text-gray-500">Presupuesto<input type="number" x-model="fcom.presupuesto" class="campo"></label>
                <label class="text-xs text-gray-500">Forma de pago<select x-model="fcom.forma_pago_interes" class="campo"><option value="">—</option><template x-for="(o, k) in cat.formas_pago" :key="k"><option :value="k" x-text="o" :selected="k === fcom.forma_pago_interes"></option></template></select></label>
                <label class="text-xs text-gray-500">Próximo contacto<input type="date" x-model="fcom.proximo_contacto" class="campo"></label>
                <label class="sm:col-span-2 text-xs text-gray-500">Inmueble de interés<select x-model="fcom.inmueble_interes_id" class="campo"><option value="">—</option><template x-for="i in libres" :key="i.id"><option :value="i.id" x-text="i.texto" :selected="i.id == fcom.inmueble_interes_id"></option></template></select></label>
                <label class="text-xs text-gray-500">Estatus<select x-model="fcom.estatus" class="campo"><template x-for="(o, k) in cat.estatus_comprador" :key="k"><option :value="k" x-text="o" :selected="k === fcom.estatus"></option></template></select></label>
                <label class="sm:col-span-3 text-xs text-gray-500">Qué busca<input x-model="fcom.interes" class="campo" placeholder="3 recámaras, cerca de escuelas, crédito Infonavit…"></label>
                <label class="text-xs text-gray-500">RFC<input x-model="fcom.rfc" class="campo uppercase" maxlength="13"></label>
                <label class="text-xs text-gray-500">CURP<input x-model="fcom.curp" class="campo uppercase" maxlength="18"></label>
                <label class="text-xs text-gray-500">Estado civil<select x-model="fcom.estado_civil" class="campo"><option value="">—</option><template x-for="(o, k) in cat.estados_civiles" :key="k"><option :value="k" x-text="o" :selected="k === fcom.estado_civil"></option></template></select></label>
                <label class="sm:col-span-3 text-xs text-gray-500">Notas del seguimiento<textarea x-model="fcom.notas" rows="2" class="campo"></textarea></label>
            </div>
            <div x-show="errores.length" class="text-sm text-red-600"><template x-for="e in errores"><div x-text="e"></div></template></div>
            <div class="flex justify-end gap-2">
                <button @click="fcom = null" class="px-3 py-2 text-sm rounded-lg border border-gray-300">Cancelar</button>
                <button @click="guardarComprador()" class="px-3 py-2 text-sm rounded-lg bg-[#083CAE] text-white">Guardar</button>
            </div>
        </div>
        </template>
    </div>
</div>

<script>
function ventasInmuebles(ventas, cobranza, compradores, cat, usuarios, libres, cobradoMes, cobradoMesAnterior) {
    const fmt = new Intl.NumberFormat('es-MX', { style: 'currency', currency: 'MXN', maximumFractionDigits: 0 });
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
    const hoy = new Date().toISOString().slice(0, 10);
    return {
        ventas, cobranza, compradores, cat, usuarios, libres, tab: 'ventas', fcom: null, errores: [],
        f: { q: '', estatus: '', proyecto: '' }, fc: { q: '', estatus: '' },
        dinero(v) { return fmt.format(+v || 0); },
        fecha(v) { return v ? v.split('-').reverse().join('/') : '—'; },
        dias(f) { return Math.round((new Date(f + 'T00:00:00') - new Date(hoy + 'T00:00:00')) / 86400000); },
        proyectos() { return [...new Map(this.ventas.filter(v => v.proyecto_id).map(v => [String(v.proyecto_id), v.proyecto])).entries()]; },
        ventasFiltradas() {
            const q = this.f.q.trim().toLowerCase();
            return this.ventas.filter(v => (this.f.estatus === 'todas' || (this.f.estatus ? v.estatus === this.f.estatus : this.cat.estatus[v.estatus].activa))
                && (!this.f.proyecto || String(v.proyecto_id) === this.f.proyecto)
                && (!q || [v.folio, v.comprador, v.inmueble, v.clave].join(' ').toLowerCase().includes(q)));
        },
        compradoresFiltrados() {
            const q = this.fc.q.trim().toLowerCase();
            return this.compradores.filter(c => (!this.fc.estatus || c.estatus === this.fc.estatus) && (!q || [c.nombre, c.telefono, c.email].join(' ').toLowerCase().includes(q)));
        },
        vencidos() { return this.cobranza.filter(c => c.estatus === 'vencido'); },
        antiguedad() {
            const v = this.vencidos(), s = (a, b) => v.filter(c => c.dias_vencido >= a && c.dias_vencido <= b).reduce((t, c) => t + c.saldo, 0);
            return [['Por vencer (30 días)', this.cobranza.filter(c => c.estatus !== 'vencido').reduce((t, c) => t + c.saldo, 0), 'border-gray-200'],
                ['Vencido 1-30 días', s(0, 30), 'border-amber-200 bg-amber-50'], ['31-60 días', s(31, 60), 'border-orange-200 bg-orange-50'],
                ['61-90 días', s(61, 90), 'border-red-200 bg-red-50'], ['Más de 90 días', s(91, 99999), 'border-red-300 bg-red-100']];
        },
        kpis() {
            const act = this.ventas.filter(v => this.cat.estatus[v.estatus].activa);
            const ap = act.filter(v => v.estatus === 'apartado'), anio = hoy.slice(0, 4);
            const vendidas = this.ventas.filter(v => v.fecha_contrato && v.fecha_contrato.startsWith(anio) && v.estatus !== 'cancelada');
            const porVencer = ap.filter(v => v.vence_apartado && this.dias(v.vence_apartado) <= 2).length;
            const suma = (l, k) => l.reduce((t, v) => t + (+v[k] || 0), 0);
            const prosp = this.compradores.filter(c => c.estatus === 'prospecto');
            return [
                { titulo: 'Apartados', valor: ap.length, nota: porVencer ? `${porVencer} vencen en 2 días` : this.dinero(suma(ap, 'precio')), color: porVencer ? '#dc2626' : '#ca8a04' },
                { titulo: 'Vendidas ' + anio, valor: vendidas.length, nota: this.dinero(suma(vendidas, 'precio')), color: '#2563eb' },
                { titulo: 'Cobrado este mes', valor: this.dinero(cobradoMes), nota: 'mes anterior ' + this.dinero(cobradoMesAnterior), color: '#15803d' },
                { titulo: 'Por cobrar', valor: this.dinero(suma(act, 'saldo')), nota: `${act.length} ventas activas` },
                { titulo: 'Vencido', valor: this.dinero(suma(act, 'vencido')), nota: `${act.filter(v => v.vencido > 0).length} compradores con atraso`, color: suma(act, 'vencido') > 0 ? '#dc2626' : '' },
                { titulo: 'Prospectos', valor: prosp.length, nota: `${prosp.filter(c => c.proximo_contacto && this.dias(c.proximo_contacto) <= 0).length} por contactar hoy` },
            ];
        },
        editarComprador(c) {
            this.errores = [];
            this.fcom = Object.assign({ id: null, nombre: '', telefono: '', email: '', rfc: '', curp: '', estado_civil: '', ocupacion: '', domicilio: '', origen: 'portal',
                estatus: 'prospecto', presupuesto: '', forma_pago_interes: '', inmueble_interes_id: '', interes: '', proximo_contacto: '', asesor_id: '', notas: '' },
                Object.fromEntries(Object.entries(c).map(([k, v]) => [k, v ?? ''])));
        },
        async guardarComprador() {
            const f = this.fcom;
            const cuerpo = Object.fromEntries(Object.entries(f).filter(([k]) => !['id', 'asesor', 'inmueble_interes', 'ventas_activas'].includes(k)).map(([k, v]) => [k, v === '' ? null : v]));
            const r = await fetch(f.id ? `/inmobiliaria/compradores/${f.id}` : '/inmobiliaria/compradores', { method: f.id ? 'PUT' : 'POST', credentials: 'same-origin',
                headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf }, body: JSON.stringify(cuerpo) });
            const data = await r.json().catch(() => ({}));
            if (!r.ok) return this.errores = data.errors ? Object.values(data.errors).flat() : [data.message || 'Error'];
            const i = this.compradores.findIndex(c => c.id === data.comprador.id);
            if (i >= 0) this.compradores.splice(i, 1, data.comprador); else this.compradores.unshift(data.comprador);
            this.fcom = null; this.tab = 'prospectos';
        },
    };
}
</script>
@endsection
