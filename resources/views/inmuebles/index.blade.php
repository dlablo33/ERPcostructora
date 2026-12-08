@extends('layouts.navigation')
@section('title', 'Inmuebles')

@section('content')
<style>[x-cloak]{display:none!important}</style>
<div class="min-h-screen bg-gray-50 text-gray-800 pt-2" x-data="tableroInmuebles(@js($inmuebles), @js($catalogos))">
    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-5">
        <div class="flex flex-col md:flex-row md:items-end md:justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold text-gray-900"><i class="fas fa-home text-[#083CAE] mr-1"></i> Inmuebles</h1>
                <p class="text-sm text-gray-500 mt-1">Casas, lotes y viviendas con su costo acumulado (adquisición + gastos propios + parte de la obra del proyecto) y su estatus de venta.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                @if(count($proyectosDesarrollo))
                <button @click="modalLotes = true" class="px-3 py-2 text-sm rounded-lg bg-white border border-gray-300 hover:bg-gray-100"><i class="fas fa-th mr-1"></i> Generar lotes</button>
                @endif
                <a href="{{ route('inmuebles.create') }}" class="px-3 py-2 text-sm rounded-lg bg-[#083CAE] text-white hover:bg-blue-800"><i class="fas fa-plus mr-1"></i> Nuevo inmueble</a>
            </div>
        </div>

        @unless($giroInmobiliario)
        <div class="p-4 rounded-lg bg-amber-50 border border-amber-200 text-sm text-amber-800">
            <i class="fas fa-info-circle mr-1"></i> La empresa no tiene activo un giro inmobiliario. Actívalo en
            <a href="{{ route('config.giro') }}" class="underline font-semibold">Configuración › Giro de la empresa</a> para dar de alta desarrollos y remates.
        </div>
        @endunless

        {{-- Indicadores --}}
        <div class="grid grid-cols-2 gap-3" :class="cat.rentas ? 'lg:grid-cols-7' : 'lg:grid-cols-6'">
            <template x-for="k in kpis()" :key="k.titulo">
                <div class="bg-white rounded-xl border border-gray-200 p-4">
                    <div class="text-xs text-gray-500" x-text="k.titulo"></div>
                    <div class="text-xl font-bold mt-1" :style="k.color ? 'color:' + k.color : ''" x-text="k.valor"></div>
                    <div class="text-xs text-gray-400 mt-0.5" x-text="k.nota"></div>
                </div>
            </template>
        </div>

        {{-- Filtros y vista --}}
        <div class="bg-white rounded-xl border border-gray-200 p-4 flex flex-col lg:flex-row lg:flex-wrap gap-3 lg:items-end">
            <label class="text-xs text-gray-500 flex-1 lg:min-w-[220px]">Buscar
                <input x-model="f.q" type="text" placeholder="Clave, nombre, dirección, prototipo…" class="mt-1 w-full text-sm border border-gray-300 rounded-lg px-3 py-2">
            </label>
            <label class="text-xs text-gray-500">Proyecto
                <select x-model="f.proyecto" class="mt-1 w-full lg:w-56 text-sm border border-gray-300 rounded-lg px-2 py-2">
                    <option value="">Todos</option>
                    @foreach($proyectos as $p)<option value="{{ $p['id'] }}">{{ $p['nombre'] }}</option>@endforeach
                    <option value="sin">Sin proyecto</option>
                </select>
            </label>
            <label class="text-xs text-gray-500">Estatus
                <select x-model="f.estatus" class="mt-1 w-full lg:w-44 text-sm border border-gray-300 rounded-lg px-2 py-2">
                    <option value="">Todos</option>
                    <option value="inventario">En inventario para venta</option>
                    <template x-for="(e, k) in cat.estatus" :key="k"><option :value="k" x-text="e.nombre"></option></template>
                </select>
            </label>
            <label class="text-xs text-gray-500" x-show="cat.rentas" x-cloak>Destino
                <select x-model="f.destino" class="mt-1 w-full lg:w-36 text-sm border border-gray-300 rounded-lg px-2 py-2">
                    <option value="">Todos</option>
                    <template x-for="(t, k) in cat.destinos" :key="k"><option :value="k" x-text="t"></option></template>
                </select>
            </label>
            <label class="text-xs text-gray-500">Tipo
                <select x-model="f.tipo" class="mt-1 w-full lg:w-36 text-sm border border-gray-300 rounded-lg px-2 py-2">
                    <option value="">Todos</option>
                    <template x-for="(t, k) in cat.tipos" :key="k"><option :value="k" x-text="t"></option></template>
                </select>
            </label>
            <div class="flex rounded-lg border border-gray-300 overflow-hidden text-sm">
                <template x-for="v in [['tarjetas','fa-th-large','Tarjetas'],['tabla','fa-list','Tabla'],['plano','fa-border-all','Plano']]" :key="v[0]">
                    <button @click="vista = v[0]" class="px-3 py-2" :class="vista === v[0] ? 'bg-[#083CAE] text-white' : 'bg-white hover:bg-gray-100'" :title="v[2]">
                        <i class="fas" :class="v[1]"></i> <span class="hidden sm:inline" x-text="v[2]"></span>
                    </button>
                </template>
            </div>
        </div>

        <div x-show="!filtrados().length" class="bg-white rounded-xl border border-gray-200 p-10 text-center text-gray-500">
            <i class="fas fa-home text-4xl text-gray-300"></i>
            <p class="mt-2" x-text="todos.length ? 'No hay inmuebles con esos filtros.' : 'Aún no hay inmuebles. Da de alta uno o genera los lotes de un desarrollo.'"></p>
        </div>

        {{-- Tarjetas --}}
        <div x-show="vista === 'tarjetas' && filtrados().length" class="grid sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
            <template x-for="i in filtrados()" :key="i.id">
                <a :href="i.url" class="bg-white rounded-xl border border-gray-200 overflow-hidden hover:shadow-md transition block">
                    <div class="h-32 bg-gray-100 flex items-center justify-center relative">
                        <template x-if="i.foto"><img :src="i.foto" class="w-full h-full object-cover" loading="lazy"></template>
                        <template x-if="!i.foto"><i class="fas text-4xl text-gray-300" :class="i.tipo === 'lote' || i.tipo === 'terreno' ? 'fa-vector-square' : 'fa-home'"></i></template>
                        <span class="absolute top-2 right-2 text-xs px-2 py-0.5 rounded-full text-white" :style="'background:' + color(i.estatus)" x-text="nombreEstatus(i.estatus)"></span>
                    </div>
                    <div class="p-3 space-y-1">
                        <div class="font-semibold text-sm text-gray-900 truncate" x-text="i.nombre || i.clave"></div>
                        <div class="text-xs text-gray-500 truncate" x-text="i.nombre ? i.clave : (i.proyecto || cat.origenes[i.origen])"></div>
                        <div class="text-xs text-gray-500 truncate" x-text="detalle(i)"></div>
                        <div class="flex justify-between text-sm pt-1">
                            <span class="text-gray-500">Costo <b class="text-gray-800" x-text="dinero(i.costo)"></b></span>
                            <span class="font-semibold text-[#083CAE]" x-show="i.destino !== 'renta'" x-text="i.precio ? dinero(i.precio) : 'Sin precio'"></span>
                            <span class="font-semibold text-[#0f766e]" x-show="i.destino === 'renta'" x-text="i.renta_lista ? dinero(i.renta_lista) + '/mes' : 'Sin renta'"></span>
                        </div>
                        <div class="text-xs text-[#0f766e]" x-show="i.destino === 'ambos' && i.renta_lista" x-text="'Renta ' + dinero(i.renta_lista) + '/mes'"></div>
                        <div class="text-xs" x-show="i.margen !== null" :class="i.margen < 0 ? 'text-red-600' : 'text-green-700'"
                             x-text="'Utilidad ' + dinero(i.utilidad) + ' (' + i.margen + '%)'"></div>
                    </div>
                </a>
            </template>
        </div>

        {{-- Tabla --}}
        <div x-show="vista === 'tabla' && filtrados().length" class="bg-white rounded-xl border border-gray-200 overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 text-gray-600 text-xs uppercase">
                    <tr>
                        <th class="text-left px-3 py-2">Clave</th><th class="text-left px-3 py-2">Inmueble</th><th class="text-left px-3 py-2">Proyecto</th>
                        <th class="text-left px-3 py-2">Estatus</th><th class="text-right px-3 py-2">m² terr. / const.</th>
                        <th class="text-right px-3 py-2">Costo</th><th class="text-right px-3 py-2">Precio</th><th class="text-right px-3 py-2">Utilidad</th>
                    </tr>
                </thead>
                <tbody>
                    <template x-for="i in filtrados()" :key="i.id">
                        <tr class="border-t border-gray-100 hover:bg-blue-50 cursor-pointer" @click="location.href = i.url">
                            <td class="px-3 py-2 font-medium" x-text="i.clave"></td>
                            <td class="px-3 py-2"><span x-text="i.nombre || cat.tipos[i.tipo]"></span> <span class="text-xs text-gray-400" x-text="detalle(i)"></span></td>
                            <td class="px-3 py-2 text-gray-500" x-text="i.proyecto || '—'"></td>
                            <td class="px-3 py-2"><span class="text-xs px-2 py-0.5 rounded-full text-white" :style="'background:' + color(i.estatus)" x-text="nombreEstatus(i.estatus)"></span></td>
                            <td class="px-3 py-2 text-right" x-text="(i.m2_terreno ?? '—') + ' / ' + (i.m2_construccion ?? '—')"></td>
                            <td class="px-3 py-2 text-right" x-text="dinero(i.costo)"></td>
                            <td class="px-3 py-2 text-right" x-text="i.precio ? dinero(i.precio) : '—'"></td>
                            <td class="px-3 py-2 text-right" :class="i.utilidad < 0 ? 'text-red-600' : 'text-green-700'"
                                x-text="i.utilidad !== null ? dinero(i.utilidad) + ' (' + i.margen + '%)' : '—'"></td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>

        {{-- Plano por proyecto y manzana --}}
        <div x-show="vista === 'plano' && filtrados().length" class="space-y-4">
            <div class="flex flex-wrap gap-3 text-xs">
                <template x-for="(e, k) in cat.estatus" :key="k">
                    <span class="flex items-center gap-1"><span class="w-3 h-3 rounded" :style="'background:' + e.color"></span><span x-text="e.nombre"></span></span>
                </template>
            </div>
            <template x-for="g in porProyecto()" :key="g.clave">
                <div class="bg-white rounded-xl border border-gray-200 p-4">
                    <div class="flex justify-between items-center mb-3">
                        <div class="font-semibold text-gray-800" x-text="g.nombre"></div>
                        <div class="text-xs text-gray-500" x-text="g.resumen"></div>
                    </div>
                    <template x-for="m in g.manzanas" :key="m.nombre">
                        <div class="mb-3">
                            <div class="text-xs font-semibold text-gray-500 mb-1" x-text="m.nombre"></div>
                            <div class="flex flex-wrap gap-1.5">
                                <template x-for="i in m.items" :key="i.id">
                                    <a :href="i.url" class="w-14 h-14 rounded-md text-white text-xs flex flex-col items-center justify-center hover:ring-2 hover:ring-offset-1 hover:ring-blue-400"
                                       :style="'background:' + color(i.estatus)"
                                       :title="i.clave + ' · ' + nombreEstatus(i.estatus) + (i.precio ? ' · ' + dinero(i.precio) : '') + (i.m2_terreno ? ' · ' + i.m2_terreno + ' m²' : '')">
                                        <span class="font-bold text-sm" x-text="i.lote || '•'"></span>
                                        <span class="opacity-80 truncate w-full text-center px-0.5" x-text="i.lote ? (i.m2_terreno ? i.m2_terreno + 'm²' : '') : i.clave"></span>
                                    </a>
                                </template>
                            </div>
                        </div>
                    </template>
                </div>
            </template>
        </div>
    </main>

    {{-- Generar lotes --}}
    <div x-show="modalLotes" x-cloak class="fixed inset-0 bg-black/40 z-[9000] flex items-center justify-center p-4" @keydown.escape.window="modalLotes = false">
        <div class="bg-white rounded-xl shadow-xl w-full max-w-lg" @click.outside="modalLotes = false">
            <div class="px-5 py-4 border-b font-semibold text-gray-800"><i class="fas fa-th mr-1"></i> Generar lotes de una manzana</div>
            <div class="p-5 grid grid-cols-2 gap-3 text-sm">
                <label class="col-span-2 text-xs text-gray-500">Desarrollo *
                    <select x-model="lotes.proyecto_id" class="mt-1 w-full border border-gray-300 rounded-lg px-2 py-2 text-sm">
                        <option value="">Seleccionar…</option>
                        @foreach($proyectosDesarrollo as $p)<option value="{{ $p->id }}">{{ $p->codigo }} · {{ $p->nombre }}</option>@endforeach
                    </select>
                </label>
                <label class="text-xs text-gray-500">Manzana *<input x-model="lotes.manzana" class="mt-1 w-full border border-gray-300 rounded-lg px-2 py-2 text-sm" placeholder="A"></label>
                <label class="text-xs text-gray-500">Tipo
                    <select x-model="lotes.tipo" class="mt-1 w-full border border-gray-300 rounded-lg px-2 py-2 text-sm">
                        <template x-for="(t, k) in cat.tipos" :key="k"><option :value="k" x-text="t"></option></template>
                    </select>
                </label>
                <label class="text-xs text-gray-500">Del lote *<input type="number" min="1" x-model.number="lotes.desde" class="mt-1 w-full border border-gray-300 rounded-lg px-2 py-2 text-sm"></label>
                <label class="text-xs text-gray-500">Al lote *<input type="number" min="1" x-model.number="lotes.hasta" class="mt-1 w-full border border-gray-300 rounded-lg px-2 py-2 text-sm"></label>
                <label class="text-xs text-gray-500">m² de terreno<input type="number" step="0.01" x-model="lotes.m2_terreno" class="mt-1 w-full border border-gray-300 rounded-lg px-2 py-2 text-sm"></label>
                <label class="text-xs text-gray-500">m² de construcción<input type="number" step="0.01" x-model="lotes.m2_construccion" class="mt-1 w-full border border-gray-300 rounded-lg px-2 py-2 text-sm"></label>
                <label class="text-xs text-gray-500">Prototipo<input x-model="lotes.prototipo" class="mt-1 w-full border border-gray-300 rounded-lg px-2 py-2 text-sm" placeholder="Modelo Encino"></label>
                <label class="text-xs text-gray-500">Precio de lista<input type="number" step="0.01" x-model="lotes.precio_lista" class="mt-1 w-full border border-gray-300 rounded-lg px-2 py-2 text-sm"></label>
                <p class="col-span-2 text-xs text-gray-400">Se crean con clave CÓDIGO-M{manzana}-L{lote}. Los lotes que ya existan se omiten.</p>
            </div>
            <div class="px-5 py-3 border-t flex justify-end gap-2">
                <button @click="modalLotes = false" class="px-4 py-2 text-sm rounded-lg border border-gray-300">Cancelar</button>
                <button @click="generarLotes()" :disabled="enviando" class="px-4 py-2 text-sm rounded-lg bg-[#083CAE] text-white disabled:opacity-60">
                    <i class="fas" :class="enviando ? 'fa-spinner fa-spin' : 'fa-check'"></i> Generar
                </button>
            </div>
        </div>
    </div>
</div>

<script>
function tableroInmuebles(todos, cat) {
    const fmt = new Intl.NumberFormat('es-MX', { style: 'currency', currency: 'MXN', maximumFractionDigits: 0 });
    return {
        todos, cat, vista: localStorage.getItem('inmuebles.vista') || 'tarjetas',
        f: { q: '', proyecto: '', estatus: '', tipo: '', destino: '' },
        modalLotes: false, enviando: false,
        lotes: { proyecto_id: '', manzana: '', tipo: 'casa', desde: 1, hasta: 10, m2_terreno: '', m2_construccion: '', prototipo: '', precio_lista: '' },
        init() { this.$watch('vista', v => localStorage.setItem('inmuebles.vista', v)); },
        dinero(v) { return v === null || v === undefined ? '—' : fmt.format(v); },
        color(e) { return cat.estatus[e]?.color || '#6b7280'; },
        nombreEstatus(e) { return cat.estatus[e]?.nombre || e; },
        vendido(i) { return !!cat.estatus[i.estatus]?.vende; },
        /** Inventario para venta: ni vendido ni en el ciclo de renta. */
        enInventario(i) { return !this.vendido(i) && !cat.estatus[i.estatus]?.renta; },
        detalle(i) {
            return [cat.tipos[i.tipo], i.manzana && i.lote ? `Mz ${i.manzana} Lt ${i.lote}` : null, i.prototipo,
                i.m2_construccion ? i.m2_construccion + ' m² const.' : (i.m2_terreno ? i.m2_terreno + ' m²' : null),
                i.recamaras ? i.recamaras + ' rec.' : null].filter(Boolean).join(' · ');
        },
        filtrados() {
            const q = this.f.q.trim().toLowerCase();
            return this.todos.filter(i =>
                (!q || [i.clave, i.nombre, i.direccion, i.prototipo, i.proyecto].some(v => (v || '').toLowerCase().includes(q)))
                && (!this.f.proyecto || (this.f.proyecto === 'sin' ? !i.proyecto_id : String(i.proyecto_id) === this.f.proyecto))
                && (!this.f.estatus || (this.f.estatus === 'inventario' ? this.enInventario(i) : i.estatus === this.f.estatus))
                && (!this.f.destino || (i.destino || 'venta') === this.f.destino)
                && (!this.f.tipo || i.tipo === this.f.tipo));
        },
        kpis() {
            const l = this.filtrados();
            const inv = l.filter(i => this.enInventario(i));
            const rentados = l.filter(i => i.estatus === 'rentado');
            const disp = l.filter(i => i.estatus === 'disponible');
            const vend = l.filter(i => this.vendido(i));
            const suma = (arr, k) => arr.reduce((s, i) => s + (Number(i[k]) || 0), 0);
            const utilInv = inv.filter(i => i.utilidad !== null);
            return [
                { titulo: 'Inmuebles', valor: l.length, nota: `${inv.length} en inventario` },
                { titulo: 'Disponibles', valor: disp.length, nota: this.dinero(suma(disp, 'precio')) + ' a precio', color: cat.estatus.disponible.color },
                { titulo: 'Apartados', valor: l.filter(i => i.estatus === 'apartado').length, nota: 'pendientes de cerrar', color: cat.estatus.apartado.color },
                { titulo: 'Vendidos', valor: vend.length, nota: this.dinero(suma(vend, 'precio')), color: cat.estatus.vendido.color },
                ...(cat.rentas ? [{ titulo: 'Rentados', valor: rentados.length + ' / ' + l.filter(i => cat.estatus[i.estatus]?.renta).length,
                    nota: this.dinero(suma(rentados, 'renta_lista')) + ' de renta al mes', color: cat.estatus.rentado.color }] : []),
                { titulo: 'Inventario a costo', valor: this.dinero(suma(inv, 'costo')), nota: 'capital invertido sin vender' },
                { titulo: 'Utilidad esperada', valor: this.dinero(suma(utilInv, 'utilidad')), nota: 'del inventario con precio',
                  color: suma(utilInv, 'utilidad') < 0 ? '#dc2626' : '#15803d' },
            ];
        },
        porProyecto() {
            const grupos = {};
            this.filtrados().forEach(i => {
                const g = grupos[i.proyecto_id || 0] ??= { clave: i.proyecto_id || 0, nombre: i.proyecto || 'Sin proyecto', items: [] };
                g.items.push(i);
            });
            return Object.values(grupos).map(g => {
                const manzanas = {};
                g.items.forEach(i => (manzanas[i.manzana ? 'Manzana ' + i.manzana : 'Inmuebles'] ??= []).push(i));
                const cuenta = k => g.items.filter(i => i.estatus === k).length;
                return { ...g, manzanas: Object.entries(manzanas).map(([nombre, items]) => ({ nombre, items })),
                    resumen: `${g.items.length} · ${cuenta('disponible')} disponibles · ${cuenta('apartado')} apartados · ${g.items.filter(i => this.vendido(i)).length} vendidos` };
            });
        },
        async generarLotes() {
            this.enviando = true;
            const r = await fetch(@json(route('inmuebles.generar-lotes')), {
                method: 'POST', credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content },
                body: JSON.stringify(this.lotes),
            });
            const data = await r.json().catch(() => ({}));
            this.enviando = false;
            this.aviso(data.message || Object.values(data.errors || {}).flat().join(' ') || 'Error', r.ok ? 'bg-green-600' : 'bg-red-600');
            if (r.ok) setTimeout(() => location.reload(), 900);
        },
        aviso(texto, clase) {
            const t = document.createElement('div');
            t.className = 'fixed top-20 right-4 z-[99999] px-4 py-3 rounded-lg shadow-lg text-white text-sm ' + clase;
            t.textContent = texto; document.body.appendChild(t); setTimeout(() => t.remove(), 4000);
        },
    };
}
</script>
@endsection
