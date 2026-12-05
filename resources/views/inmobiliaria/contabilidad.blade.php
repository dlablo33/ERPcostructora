@extends('layouts.navigation')
@section('title', 'Contabilidad inmobiliaria')

@section('content')
<style>[x-cloak]{display:none!important}</style>
<div class="min-h-screen bg-gray-50 text-gray-800 pt-2" x-data="contabilidadInmobiliaria(@js($paquete), @js($catalogo))" x-init="iniciar()">
    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-5">
        <div class="flex flex-col md:flex-row md:items-end md:justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold text-gray-900"><i class="fas fa-book text-[#083CAE] mr-1"></i> Contabilidad inmobiliaria</h1>
                <p class="text-sm text-gray-500 max-w-3xl">Obra propia como inventario: los costos de desarrollos y remates se capitalizan a obras en proceso, pasan a inventario al terminar y a costo de venta al escriturar.
                    Cada cierre registra solo la diferencia contra lo ya contabilizado.</p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('inmobiliaria.bi') }}" class="px-3 py-2 text-sm rounded-lg border border-gray-300 bg-white hover:bg-gray-50"><i class="fas fa-chart-line mr-1"></i> Tablero</a>
                <a :href="cat.url_polizas" class="px-3 py-2 text-sm rounded-lg border border-gray-300 bg-white hover:bg-gray-50"><i class="fas fa-list mr-1"></i> Pólizas</a>
            </div>
        </div>

        <div x-show="aviso" x-cloak class="p-3 rounded-lg text-sm" :class="aviso?.ok ? 'bg-green-50 border border-green-200 text-green-800' : 'bg-red-50 border border-red-200 text-red-700'">
            <template x-for="m in (aviso?.mensajes || [])"><div x-text="m"></div></template>
        </div>

        {{-- Saldos --}}
        <div class="grid grid-cols-2 lg:grid-cols-6 gap-3">
            <template x-for="s in tarjetas()" :key="s[0]">
                <div class="bg-white rounded-xl border border-gray-200 p-3">
                    <div class="text-xs text-gray-500" x-text="s[1]"></div>
                    <div class="text-lg font-bold" x-text="dinero(s[2])"></div>
                </div>
            </template>
        </div>

        {{-- Cuentas --}}
        <section class="bg-white rounded-xl border border-gray-200">
            <button @click="verCuentas = !verCuentas" class="w-full flex justify-between items-center px-4 py-3 text-left">
                <span class="font-semibold"><i class="fas fa-sitemap mr-1 text-[#083CAE]"></i> Cuentas contables
                    <span x-show="faltantes()" class="ml-2 text-xs px-2 py-0.5 rounded-full bg-red-100 text-red-700" x-text="faltantes() + ' sin asignar'"></span></span>
                <i class="fas" :class="verCuentas ? 'fa-chevron-up' : 'fa-chevron-down'"></i>
            </button>
            <div x-show="verCuentas" x-cloak class="border-t p-4">
                <div class="grid md:grid-cols-2 gap-x-6 gap-y-2 text-sm">
                    <template x-for="c in cat.conceptos" :key="c.clave">
                        <label class="flex items-center gap-3">
                            <span class="w-56 shrink-0"><span x-text="c.nombre"></span><span class="block text-[11px] text-gray-400" x-text="c.uso"></span></span>
                            <select x-model="mapa[c.clave]" class="flex-1 border rounded-lg px-2 py-1.5 text-sm" :class="mapa[c.clave] ? 'border-gray-300' : 'border-red-300 bg-red-50'">
                                <option value="" x-text="'— sin cuenta (sugerida ' + c.codigo + ') —'"></option>
                                <template x-for="x in cat.cuentas" :key="x.id"><option :value="String(x.id)" x-text="x.codigo + ' ' + x.nombre" :selected="String(x.id) === mapa[c.clave]"></option></template>
                            </select>
                        </label>
                    </template>
                </div>
                <div class="flex justify-end gap-2 mt-4">
                    <button @click="crearCuentas()" :disabled="ocupado || !faltantes()" class="px-3 py-2 text-sm rounded-lg border border-[#083CAE] text-[#083CAE] disabled:opacity-40"><i class="fas fa-magic mr-1"></i> Crear las que faltan</button>
                    <button @click="guardarCuentas()" :disabled="ocupado" class="px-4 py-2 text-sm rounded-lg bg-[#083CAE] text-white font-semibold disabled:opacity-50"><i class="fas fa-save mr-1"></i> Guardar cuentas</button>
                </div>
            </div>
        </section>

        {{-- Cierre --}}
        <section class="bg-white rounded-xl border border-gray-200">
            <div class="flex flex-wrap items-center gap-3 px-4 py-3 border-b">
                <div class="font-semibold"><i class="fas fa-calendar-check mr-1 text-[#083CAE]"></i> Cierre del mes</div>
                <input type="month" x-model="periodo" @change="cambiarPeriodo()" :max="hoyMes" class="border border-gray-300 rounded-lg px-2 py-1 text-sm">
                <span class="text-xs text-gray-500" x-text="'Pólizas con fecha ' + fecha(p.fecha)"></span>
                <button @click="generar()" :disabled="ocupado || !pendientes().length" class="ml-auto px-4 py-2 text-sm rounded-lg bg-[#083CAE] text-white font-semibold disabled:opacity-40">
                    <i class="fas fa-file-invoice mr-1"></i> <span x-text="pendientes().length ? 'Generar ' + pendientes().length + ' póliza(s)' : 'Sin movimientos por registrar'"></span></button>
            </div>
            <div class="p-4 space-y-4">
                <template x-for="c in p.cierre" :key="c.proyecto.id">
                    <div class="border rounded-lg" :class="c.bloqueo && c.lineas.length ? 'border-amber-300' : 'border-gray-200'">
                        <div class="flex flex-wrap items-center gap-2 px-3 py-2 bg-gray-50 rounded-t-lg">
                            <span class="text-[11px] px-2 py-0.5 rounded-full text-white" :class="c.proyecto.modalidad === 'desarrollo_propio' ? 'bg-green-700' : 'bg-amber-700'"
                                  x-text="c.proyecto.modalidad === 'desarrollo_propio' ? 'Desarrollo' : 'Remate'"></span>
                            <span class="font-medium" x-text="c.proyecto.codigo + ' · ' + c.proyecto.nombre"></span>
                            <span class="ml-auto text-xs" :class="c.lineas.length ? 'text-gray-700' : 'text-gray-400'" x-text="c.lineas.length ? 'Póliza por ' + dinero(c.debe) : 'Al corriente'"></span>
                            <button x-show="c.detalle.length" @click="abiertos[c.proyecto.id] = !abiertos[c.proyecto.id]" class="text-xs text-[#083CAE] hover:underline" x-text="abiertos[c.proyecto.id] ? 'Ocultar detalle' : 'Ver detalle'"></button>
                        </div>
                        <div x-show="c.bloqueo && c.lineas.length" class="px-3 py-2 text-xs text-amber-800 bg-amber-50" x-text="c.bloqueo"></div>
                        <table x-show="c.lineas.length" class="min-w-full text-sm">
                            <thead class="text-xs text-gray-500 uppercase"><tr><th class="px-3 py-1.5 text-left">Cuenta</th><th class="px-3 py-1.5 text-right w-40">Debe</th><th class="px-3 py-1.5 text-right w-40">Haber</th></tr></thead>
                            <tbody>
                                <template x-for="l in c.lineas" :key="l.concepto">
                                    <tr class="border-t border-gray-100">
                                        <td class="px-3 py-1.5" :class="l.haber ? 'pl-8' : ''"><span x-text="l.cuenta ? l.cuenta.codigo + ' ' + l.cuenta.nombre : l.nombre"></span>
                                            <span x-show="!l.cuenta" class="text-[11px] text-red-600"> (sin cuenta asignada)</span></td>
                                        <td class="px-3 py-1.5 text-right" x-text="l.debe ? dinero(l.debe) : ''"></td>
                                        <td class="px-3 py-1.5 text-right" x-text="l.haber ? dinero(l.haber) : ''"></td>
                                    </tr>
                                </template>
                            </tbody>
                            <tfoot class="border-t font-semibold"><tr><td class="px-3 py-1.5">Sumas</td><td class="px-3 py-1.5 text-right" x-text="dinero(c.debe)"></td><td class="px-3 py-1.5 text-right" x-text="dinero(c.haber)"></td></tr></tfoot>
                        </table>
                        <div x-show="abiertos[c.proyecto.id]" x-cloak class="border-t px-3 py-2 max-h-72 overflow-y-auto">
                            <table class="min-w-full text-xs">
                                <template x-for="d in c.detalle" :key="d.clave">
                                    <tr class="border-b border-gray-50"><td class="py-1 text-gray-600" x-text="d.texto"></td>
                                        <td class="py-1 text-gray-400" x-text="nombreConcepto(d.cuenta)"></td>
                                        <td class="py-1 text-right" :class="d.monto < 0 ? 'text-gray-500' : ''" x-text="(d.monto < 0 ? 'Haber ' : 'Debe ') + dinero(Math.abs(d.monto))"></td></tr>
                                </template>
                            </table>
                        </div>
                    </div>
                </template>
                <div x-show="!p.cierre.length" class="text-center text-gray-400 py-6">No hay proyectos de desarrollo o remate.</div>
            </div>
        </section>

        {{-- Pólizas generadas --}}
        <section class="bg-white rounded-xl border border-gray-200 overflow-x-auto">
            <div class="px-4 py-3 border-b font-semibold"><i class="fas fa-history mr-1 text-[#083CAE]"></i> Pólizas de cierres inmobiliarios</div>
            <table class="min-w-full text-sm">
                <thead class="bg-gray-50 text-xs text-gray-500 uppercase"><tr><th class="px-3 py-2 text-left">Folio</th><th class="px-3 py-2 text-left">Fecha</th>
                    <th class="px-3 py-2 text-left">Descripción</th><th class="px-3 py-2 text-right">Importe</th><th class="px-3 py-2"></th></tr></thead>
                <tbody>
                    <template x-for="x in p.polizas" :key="x.id">
                        <tr class="border-t border-gray-100 align-top">
                            <td class="px-3 py-2 font-medium" x-text="x.folio"></td>
                            <td class="px-3 py-2" x-text="fecha(x.fecha)"></td>
                            <td class="px-3 py-2"><div x-text="x.descripcion"></div>
                                <div x-show="verPoliza === x.id" class="mt-2 text-xs space-y-0.5">
                                    <template x-for="m in x.movimientos"><div class="flex justify-between gap-4" :class="+m.haber ? 'pl-6' : ''">
                                        <span x-text="(m.codigo || '') + ' ' + (m.nombre || '')"></span><span x-text="+m.debe ? 'Debe ' + dinero(m.debe) : 'Haber ' + dinero(m.haber)"></span></div></template>
                                </div></td>
                            <td class="px-3 py-2 text-right" x-text="dinero(x.total_debe)"></td>
                            <td class="px-3 py-2 text-right whitespace-nowrap">
                                <button @click="verPoliza = verPoliza === x.id ? null : x.id" class="text-xs text-[#083CAE] hover:underline mr-3" x-text="verPoliza === x.id ? 'Ocultar' : 'Movimientos'"></button>
                                <button x-show="x.ultima" @click="deshacer(x)" class="text-xs text-red-600 hover:underline">Deshacer</button>
                            </td>
                        </tr>
                    </template>
                    <tr x-show="!p.polizas.length"><td colspan="5" class="px-3 py-6 text-center text-gray-400">Aún no se genera ningún cierre.</td></tr>
                </tbody>
            </table>
        </section>
    </main>
</div>
<script>
function contabilidadInmobiliaria(paquete, cat) {
    const fmt = new Intl.NumberFormat('es-MX', { style: 'currency', currency: 'MXN' });
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
    const pedir = async (url, metodo, cuerpo) => {
        const r = await fetch(url, { method: metodo, credentials: 'same-origin',
            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf, 'Content-Type': 'application/json' }, body: cuerpo ? JSON.stringify(cuerpo) : undefined });
        return { ok: r.ok, data: await r.json().catch(() => ({})) };
    };
    const base = '{{ url('/inmobiliaria/contabilidad') }}';
    return {
        p: paquete, cat, periodo: paquete.periodo, hoyMes: new Date().toISOString().slice(0, 7), mapa: {}, verCuentas: false, abiertos: {}, verPoliza: null, aviso: null, ocupado: false,
        iniciar() { this.cargar(this.p); this.verCuentas = this.faltantes() > 0; },
        cargar(p) { this.p = p; this.periodo = p.periodo; this.mapa = Object.fromEntries(this.cat.conceptos.map(c => [c.clave, p.cuentas[c.clave] ? String(p.cuentas[c.clave].id) : ''])); },
        mostrar(ok, mensajes) { this.aviso = { ok, mensajes }; clearTimeout(this._t); this._t = setTimeout(() => this.aviso = null, ok ? 5000 : 10000); },
        async llamar(url, metodo, cuerpo) {
            this.ocupado = true;
            try {
                const r = await pedir(url, metodo, cuerpo);
                if (r.ok && r.data.success) {
                    if (r.data.catalogo) this.cat = r.data.catalogo;
                    this.cargar(r.data);
                    this.mostrar(true, [r.data.message, ...(r.data.omitidos || [])].filter(Boolean));
                } else this.mostrar(false, r.data.errors ? Object.values(r.data.errors).flat() : [r.data.message || 'No se pudo completar.']);
            } finally { this.ocupado = false; }
        },
        faltantes() { return this.cat.conceptos.filter(c => !this.mapa[c.clave]).length; },
        pendientes() { return this.p.cierre.filter(c => c.lineas.length && !c.bloqueo); },
        tarjetas() {
            const s = this.p.saldos;
            return [['obra_proceso', 'Obras en proceso', s.obra_proceso], ['inventario', 'Inventario de inmuebles', s.inventario],
                ['anticipos', 'Anticipos de clientes', -s.anticipos], ['clientes', 'Clientes', s.clientes],
                ['ventas', 'Ventas de inmuebles', -s.ventas], ['costo_venta', 'Costo de venta', s.costo_venta]];
        },
        nombreConcepto(k) { return this.cat.conceptos.find(c => c.clave === k)?.nombre || k; },
        async cambiarPeriodo() {
            if (!this.periodo) return;
            this.ocupado = true;
            const r = await pedir(base + '/vista?periodo=' + this.periodo, 'GET');
            this.ocupado = false;
            if (r.ok) this.cargar(r.data);
        },
        guardarCuentas() { return this.llamar(base + '/cuentas', 'PUT', { cuentas: this.mapa, periodo: this.periodo }); },
        crearCuentas() { return this.llamar(base + '/cuentas/crear', 'POST', { periodo: this.periodo }); },
        generar() {
            if (!confirm('¿Generar ' + this.pendientes().length + ' póliza(s) del cierre de ' + this.periodo + '?')) return;
            return this.llamar(base + '/generar', 'POST', { periodo: this.periodo });
        },
        deshacer(x) { if (confirm('¿Eliminar la póliza ' + x.folio + '? Lo que registraba volverá a salir en el siguiente cierre.')) return this.llamar(base + '/polizas/' + x.id + '?periodo=' + this.periodo, 'DELETE'); },
        dinero(v) { return fmt.format(+v || 0); },
        fecha(v) { if (!v) return '—'; const [y, m, d] = String(v).slice(0, 10).split('-'); return d + '/' + m + '/' + y; },
    };
}
</script>
@endsection
