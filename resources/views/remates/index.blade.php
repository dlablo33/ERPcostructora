@extends('layouts.navigation')
@section('title', 'Remates')

@section('content')
<style>
    [x-cloak]{display:none!important}
    .col-embudo{min-width:212px;max-width:280px}
    .col-embudo.sobre{outline:2px dashed #083CAE;outline-offset:-2px;background:#eff6ff}
</style>
<div class="min-h-screen bg-gray-50 text-gray-800 pt-2" x-data="embudoRemates(@js($remates), @js($catalogos))">
    <main class="max-w-[1600px] mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-5">
        <div class="flex flex-col md:flex-row md:items-end md:justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold text-gray-900"><i class="fas fa-gavel text-[#b45309] mr-1"></i> Remates</h1>
                <p class="text-sm text-gray-500 mt-1">Casas de remate desde que se detectan hasta que se venden: análisis, oferta máxima, trámite legal, remodelación y venta.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('remates.inversionistas') }}" class="px-3 py-2 text-sm rounded-lg bg-white border border-gray-300 hover:bg-gray-100"><i class="fas fa-hand-holding-usd mr-1"></i> Inversionistas</a>
                <a href="{{ route('inmuebles.index') }}" class="px-3 py-2 text-sm rounded-lg bg-white border border-gray-300 hover:bg-gray-100"><i class="fas fa-home mr-1"></i> Inmuebles</a>
                <a href="{{ route('remates.create') }}" class="px-3 py-2 text-sm rounded-lg bg-[#083CAE] text-white hover:bg-blue-800"><i class="fas fa-plus mr-1"></i> Nueva oportunidad</a>
            </div>
        </div>

        {{-- Indicadores --}}
        <div class="grid grid-cols-2 lg:grid-cols-6 gap-3">
            <template x-for="k in kpis()" :key="k.titulo">
                <div class="bg-white rounded-xl border border-gray-200 p-4">
                    <div class="text-xs text-gray-500" x-text="k.titulo"></div>
                    <div class="text-xl font-bold mt-1 truncate" :style="k.color ? 'color:' + k.color : ''" x-text="k.valor"></div>
                    <div class="text-xs text-gray-400 mt-0.5 truncate" x-text="k.nota" :title="k.nota"></div>
                </div>
            </template>
        </div>

        {{-- Filtros --}}
        <div class="bg-white rounded-xl border border-gray-200 p-4 flex flex-col lg:flex-row gap-3 lg:items-end">
            <label class="text-xs text-gray-500 flex-1">Buscar
                <input x-model="f.q" type="text" placeholder="Folio, nombre, colonia, municipio…" class="mt-1 w-full text-sm border border-gray-300 rounded-lg px-3 py-2">
            </label>
            <label class="text-xs text-gray-500">Origen
                <select x-model="f.origen" class="mt-1 w-full lg:w-60 text-sm border border-gray-300 rounded-lg px-2 py-2">
                    <option value="">Todos</option>
                    <template x-for="(o, k) in cat.origenes" :key="k"><option :value="k" x-text="o"></option></template>
                </select>
            </label>
            <label class="text-xs text-gray-500">Riesgo legal
                <select x-model="f.riesgo" class="mt-1 w-full lg:w-32 text-sm border border-gray-300 rounded-lg px-2 py-2">
                    <option value="">Todos</option>
                    <template x-for="(o, k) in cat.riesgos" :key="k"><option :value="k" x-text="o.nombre"></option></template>
                </select>
            </label>
            <label class="text-xs text-gray-600 flex items-center gap-2 py-2"><input type="checkbox" x-model="f.cerradas" class="rounded"> Ver vendidas y descartadas</label>
            <div class="flex rounded-lg border border-gray-300 overflow-hidden text-sm">
                <template x-for="v in [['embudo','fa-columns','Embudo'],['tabla','fa-list','Tabla']]" :key="v[0]">
                    <button @click="vista = v[0]" class="px-3 py-2" :class="vista === v[0] ? 'bg-[#083CAE] text-white' : 'bg-white hover:bg-gray-100'" :title="v[2]">
                        <i class="fas" :class="v[1]"></i> <span class="hidden sm:inline" x-text="v[2]"></span>
                    </button>
                </template>
            </div>
        </div>

        <div x-show="!todos.length" class="bg-white rounded-xl border border-gray-200 p-10 text-center text-gray-500">
            <i class="fas fa-gavel text-4xl text-gray-300"></i>
            <p class="mt-2">Aún no hay oportunidades. Registra la primera casa de remate que estés evaluando.</p>
        </div>

        {{-- Embudo --}}
        <div x-show="vista === 'embudo' && todos.length" class="flex gap-3 overflow-x-auto pb-3">
            <template x-for="(e, k) in columnas()" :key="k">
                <div class="col-embudo flex-1 bg-gray-100 rounded-xl p-2 flex flex-col"
                     @dragover.prevent="sobre = k" @dragleave="sobre = sobre === k ? null : sobre" @drop.prevent="soltar(k)" :class="sobre === k && 'sobre'">
                    <div class="px-2 py-1.5 flex items-center justify-between">
                        <div class="flex items-center gap-2 text-sm font-semibold text-gray-700">
                            <span class="w-2.5 h-2.5 rounded-full" :style="'background:' + e.color"></span><span x-text="e.nombre"></span>
                        </div>
                        <span class="text-xs bg-white rounded-full px-2 py-0.5 text-gray-600" x-text="enEtapa(k).length"></span>
                    </div>
                    <div class="px-2 pb-1 text-[11px] text-gray-500" x-text="resumenColumna(k)"></div>
                    <div class="space-y-2 flex-1 min-h-[80px]">
                        <template x-for="r in enEtapa(k)" :key="r.id">
                            <a :href="'/remates/' + r.id" draggable="true" @dragstart="arrastrando = r" @dragend="arrastrando = null; sobre = null"
                               class="block bg-white rounded-lg border border-gray-200 p-2.5 hover:shadow-md transition cursor-grab">
                                <template x-if="r.foto"><img :src="r.foto" class="w-full h-20 object-cover rounded mb-2" loading="lazy"></template>
                                <div class="flex justify-between gap-2">
                                    <span class="text-[11px] text-gray-400" x-text="r.folio"></span>
                                    <span class="text-[11px] px-1.5 rounded text-white" :style="'background:' + cat.riesgos[r.riesgo]?.color" x-text="'Riesgo ' + (cat.riesgos[r.riesgo]?.nombre || '').toLowerCase()"></span>
                                </div>
                                <div class="text-sm font-semibold text-gray-900 leading-tight mt-0.5" x-text="r.titulo"></div>
                                <div class="text-xs text-gray-500 truncate" x-text="[r.colonia, r.municipio].filter(Boolean).join(', ') || cat.origenes[r.origen]"></div>
                                <div class="mt-1.5 text-xs space-y-0.5">
                                    <template x-if="!r.inmueble">
                                        <div>
                                            <div class="flex justify-between"><span class="text-gray-500">Base</span><span x-text="dinero(r.precio_base)"></span></div>
                                            <div class="flex justify-between"><span class="text-gray-500">Oferta máx.</span><b x-text="dinero(r.oferta_maxima)"></b></div>
                                            <div class="flex justify-between" x-show="r.roi !== null"><span class="text-gray-500" x-text="'ROI ' + ({ presentada: 'con oferta', base: 'a precio base', adjudicacion: 'adjudicada' }[r.oferta_tipo] || 'estimado')"></span>
                                                <span class="font-semibold" :class="semaforo(r.semaforo)" x-text="r.roi + '%'"></span></div>
                                        </div>
                                    </template>
                                    <template x-if="r.inmueble && r.real">
                                        <div>
                                            <div class="flex justify-between"><span class="text-gray-500">Invertido</span><b x-text="dinero(r.real.total)"></b></div>
                                            <div class="flex justify-between"><span class="text-gray-500" x-text="r.real.vendido ? 'Vendida en' : 'Precio'"></span><span x-text="dinero(r.real.precio)"></span></div>
                                            <div class="flex justify-between" x-show="r.real.roi !== null"><span class="text-gray-500" x-text="r.real.vendido ? 'ROI real' : 'ROI esperado'"></span>
                                                <span class="font-semibold" :class="r.real.roi < 0 ? 'text-red-600' : 'text-green-700'" x-text="r.real.roi + '%'"></span></div>
                                        </div>
                                    </template>
                                </div>
                                <div class="mt-2 flex flex-wrap gap-1 text-[11px]">
                                    <span x-show="r.fecha_subasta && ['detectada','analisis','oferta'].includes(r.etapa)" class="px-1.5 rounded"
                                          :class="diasA(r.fecha_subasta) <= 3 ? 'bg-red-100 text-red-700' : 'bg-indigo-50 text-indigo-700'">
                                        <i class="fas fa-calendar-day"></i> <span x-text="fechaCorta(r.fecha_subasta)"></span></span>
                                    <span class="px-1.5 rounded bg-gray-100 text-gray-600" :title="'Lista legal: ' + r.checklist.hechos + ' de ' + r.checklist.total">
                                        <i class="fas fa-tasks"></i> <span x-text="r.checklist.hechos + '/' + r.checklist.total"></span></span>
                                    <span x-show="r.dias_etapa !== null" class="px-1.5 rounded bg-gray-100 text-gray-600" title="Días en esta etapa"><i class="far fa-clock"></i> <span x-text="r.dias_etapa + 'd'"></span></span>
                                    <span x-show="r.capital_inversionistas > 0" class="px-1.5 rounded bg-emerald-50 text-emerald-700" title="Capital de inversionistas"><i class="fas fa-hand-holding-usd"></i></span>
                                    <span x-show="r.inmueble?.estatus === 'apartado'" class="px-1.5 rounded bg-yellow-100 text-yellow-800">Apartada</span>
                                </div>
                                <div x-show="r.etapa === 'descartada' && r.motivo_descarte" class="mt-1 text-[11px] text-red-700 line-clamp-2" x-text="r.motivo_descarte"></div>
                            </a>
                        </template>
                    </div>
                </div>
            </template>
        </div>

        {{-- Tabla --}}
        <div x-show="vista === 'tabla' && todos.length" class="bg-white rounded-xl border border-gray-200 overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 text-gray-600 text-xs uppercase">
                    <tr>
                        <th class="text-left px-3 py-2">Folio</th><th class="text-left px-3 py-2">Oportunidad</th><th class="text-left px-3 py-2">Etapa</th>
                        <th class="text-left px-3 py-2">Origen</th><th class="text-right px-3 py-2">Base</th><th class="text-right px-3 py-2">Valor mercado</th>
                        <th class="text-right px-3 py-2">Oferta máx.</th><th class="text-right px-3 py-2">Adjudicada</th><th class="text-right px-3 py-2">ROI</th>
                        <th class="text-left px-3 py-2">Responsable</th>
                    </tr>
                </thead>
                <tbody>
                    <template x-for="r in filtrados()" :key="r.id">
                        <tr class="border-t border-gray-100 hover:bg-blue-50 cursor-pointer" @click="location.href = '/remates/' + r.id">
                            <td class="px-3 py-2 font-medium" x-text="r.folio"></td>
                            <td class="px-3 py-2"><span x-text="r.titulo"></span> <span class="text-xs text-gray-400" x-text="[r.colonia, r.municipio].filter(Boolean).join(', ')"></span></td>
                            <td class="px-3 py-2"><span class="text-xs px-2 py-0.5 rounded-full text-white whitespace-nowrap" :style="'background:' + cat.etapas[r.etapa].color" x-text="cat.etapas[r.etapa].nombre"></span></td>
                            <td class="px-3 py-2 text-gray-500 text-xs" x-text="cat.origenes[r.origen]"></td>
                            <td class="px-3 py-2 text-right" x-text="dinero(r.precio_base)"></td>
                            <td class="px-3 py-2 text-right" x-text="dinero(r.valor_mercado)"></td>
                            <td class="px-3 py-2 text-right font-semibold" x-text="dinero(r.oferta_maxima)"></td>
                            <td class="px-3 py-2 text-right" x-text="dinero(r.monto_adjudicacion)"></td>
                            <td class="px-3 py-2 text-right font-semibold" :class="r.real ? (r.real.roi < 0 ? 'text-red-600' : 'text-green-700') : semaforo(r.semaforo)"
                                x-text="r.real?.roi != null ? r.real.roi + '%' + (r.real.vendido ? ' real' : '') : (r.roi !== null ? r.roi + '%' : '—')"></td>
                            <td class="px-3 py-2 text-gray-500" x-text="r.responsable || '—'"></td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </main>

    {{-- Datos para mover de etapa --}}
    <div x-show="mov" x-cloak class="fixed inset-0 bg-black/40 z-[99990] flex items-center justify-center p-4" @keydown.escape.window="mov = null">
        <template x-if="mov">
        <div class="bg-white rounded-xl shadow-xl w-full max-w-md p-5 space-y-3" @click.outside="mov = null">
            <h3 class="font-semibold text-gray-900">Mover <span x-text="mov?.r.folio"></span> a <span x-text="cat.etapas[mov?.etapa]?.nombre"></span></h3>
            <p class="text-xs text-gray-500" x-text="cat.etapas[mov?.etapa]?.ayuda"></p>
            <template x-if="mov?.pide === 'adquirir'">
                <div class="space-y-2">
                    <label class="block text-xs text-gray-500">Monto de adjudicación o compra *
                        <input type="number" step="0.01" x-model="mov.monto_adjudicacion" class="mt-1 w-full border border-gray-300 rounded-lg px-2 py-2 text-sm"></label>
                    <label class="block text-xs text-gray-500">Fecha *
                        <input type="date" x-model="mov.fecha_adjudicacion" class="mt-1 w-full border border-gray-300 rounded-lg px-2 py-2 text-sm"></label>
                    <p class="text-xs text-teal-700 bg-teal-50 rounded p-2"><i class="fas fa-magic"></i> Se creará el proyecto de remodelación y el inmueble con este costo de adquisición.</p>
                </div>
            </template>
            <template x-if="mov?.pide === 'vender'">
                <label class="block text-xs text-gray-500">Precio de venta *
                    <input type="number" step="0.01" x-model="mov.precio_venta" class="mt-1 w-full border border-gray-300 rounded-lg px-2 py-2 text-sm"></label>
            </template>
            <template x-if="mov?.pide === 'descartar'">
                <label class="block text-xs text-gray-500">¿Por qué se descarta? *
                    <textarea x-model="mov.motivo_descarte" rows="3" class="mt-1 w-full border border-gray-300 rounded-lg px-2 py-2 text-sm" placeholder="Se perdió la subasta, riesgo legal alto, no da el rendimiento…"></textarea></label>
            </template>
            <template x-if="mov?.pide === 'oferta'">
                <label class="block text-xs text-gray-500">Oferta o postura presentada
                    <input type="number" step="0.01" x-model="mov.oferta_presentada" class="mt-1 w-full border border-gray-300 rounded-lg px-2 py-2 text-sm">
                    <span class="text-[11px] text-gray-400">Oferta máxima calculada: <span x-text="dinero(mov?.r.oferta_maxima)"></span></span></label>
            </template>
            <label class="block text-xs text-gray-500">Comentario
                <input x-model="mov.comentario" class="mt-1 w-full border border-gray-300 rounded-lg px-2 py-2 text-sm"></label>
            <div class="flex justify-end gap-2 pt-1">
                <button @click="mov = null" class="px-3 py-2 text-sm rounded-lg border border-gray-300">Cancelar</button>
                <button @click="confirmarMovimiento()" :disabled="enviando" class="px-3 py-2 text-sm rounded-lg bg-[#083CAE] text-white disabled:opacity-50">Mover</button>
            </div>
        </div>
        </template>
    </div>
</div>

<script>
function embudoRemates(remates, cat) {
    const fmt = new Intl.NumberFormat('es-MX', { style: 'currency', currency: 'MXN', maximumFractionDigits: 0 });
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
    const guardada = JSON.parse(localStorage.getItem('remates.vista') || '{}');
    return {
        todos: remates, cat, arrastrando: null, sobre: null, mov: null, enviando: false,
        vista: guardada.vista || 'embudo',
        f: { q: '', origen: '', riesgo: '', cerradas: false },
        init() { this.$watch('vista', v => localStorage.setItem('remates.vista', JSON.stringify({ vista: v }))); },
        dinero(v) { return v === null || v === undefined || v === '' ? '—' : fmt.format(v); },
        semaforo(s) { return { verde: 'text-green-700', amarillo: 'text-yellow-600', rojo: 'text-red-600' }[s] || 'text-gray-600'; },
        diasA(f) { if (!f) return null; return Math.ceil((new Date(f.replace(' ', 'T')) - new Date()) / 86400000); },
        fechaCorta(f) { if (!f) return ''; const d = new Date(f.replace(' ', 'T')); return d.toLocaleDateString('es-MX', { day: '2-digit', month: 'short' }) + ' ' + f.slice(11, 16); },
        filtrados() {
            const q = this.f.q.trim().toLowerCase();
            return this.todos.filter(r => (!q || [r.folio, r.titulo, r.colonia, r.municipio].join(' ').toLowerCase().includes(q))
                && (!this.f.origen || r.origen === this.f.origen) && (!this.f.riesgo || r.riesgo === this.f.riesgo));
        },
        columnas() {
            return Object.fromEntries(Object.entries(this.cat.etapas).filter(([k, e]) => this.f.cerradas || !e.cerrada));
        },
        enEtapa(k) { return this.filtrados().filter(r => r.etapa === k); },
        resumenColumna(k) {
            const l = this.enEtapa(k); if (!l.length) return '';
            const e = this.cat.etapas[k];
            if (!e.adquirida) return k === 'descartada' ? '' : 'Ofertas máx. ' + this.dinero(l.reduce((s, r) => s + (+r.oferta_maxima || 0), 0));
            return 'Invertido ' + this.dinero(l.reduce((s, r) => s + (+r.real?.total || 0), 0));
        },
        kpis() {
            const l = this.filtrados();
            const activas = l.filter(r => ['detectada', 'analisis', 'oferta'].includes(r.etapa));
            const proceso = l.filter(r => r.inmueble && r.real && !r.real.vendido);
            const vendidas = l.filter(r => r.real?.vendido);
            const descartadas = l.filter(r => r.etapa === 'descartada').length;
            const adquiridas = l.filter(r => r.inmueble).length;
            const prox = l.filter(r => r.fecha_subasta && ['detectada', 'analisis', 'oferta'].includes(r.etapa) && this.diasA(r.fecha_subasta) >= 0)
                .sort((a, b) => a.fecha_subasta.localeCompare(b.fecha_subasta))[0];
            const suma = (a, f) => a.reduce((s, r) => s + (+f(r) || 0), 0);
            const utilReal = suma(vendidas, r => r.real.utilidad), invVend = suma(vendidas, r => r.real.total);
            return [
                { titulo: 'Oportunidades activas', valor: activas.length, nota: `${activas.filter(r => r.etapa === 'oferta').length} en oferta / puja` },
                { titulo: 'Próxima subasta', valor: prox ? this.fechaCorta(prox.fecha_subasta) : '—', nota: prox ? prox.titulo : 'Sin subastas programadas',
                    color: prox && this.diasA(prox.fecha_subasta) <= 3 ? '#dc2626' : '' },
                { titulo: 'Capital invertido', valor: this.dinero(suma(proceso, r => r.real.total)), nota: `${proceso.length} casa(s) en proceso o en venta` },
                { titulo: 'Venta esperada', valor: this.dinero(suma(proceso, r => r.real.precio)), nota: 'de las casas aún no vendidas', color: '#083CAE' },
                { titulo: 'Utilidad realizada', valor: this.dinero(utilReal), nota: vendidas.length ? `${vendidas.length} vendida(s) · ROI ${invVend ? (utilReal / invVend * 100).toFixed(1) : 0}%` : 'Aún sin ventas',
                    color: utilReal < 0 ? '#dc2626' : '#15803d' },
                { titulo: 'Conversión', valor: adquiridas + descartadas ? Math.round(adquiridas / (adquiridas + descartadas) * 100) + '%' : '—', nota: `${adquiridas} adquiridas · ${descartadas} descartadas` },
            ];
        },
        soltar(k) {
            const r = this.arrastrando; this.sobre = null; this.arrastrando = null;
            if (!r || r.etapa === k) return;
            const e = this.cat.etapas[k];
            if (r.inmueble && !e.adquirida) return this.aviso(k === 'descartada' ? 'Ya se adquirió: no se puede descartar.' : 'Ya se adquirió: no puede regresar a ' + e.nombre + '.', 'bg-red-600');
            const pide = k === 'descartada' ? 'descartar' : (e.adquirida && !r.inmueble ? 'adquirir' : (k === 'vendida' ? 'vender' : (k === 'oferta' ? 'oferta' : null)));
            this.mov = { r, etapa: k, pide, comentario: '', motivo_descarte: '', monto_adjudicacion: (r.oferta_tipo === 'presentada' ? r.oferta : r.oferta_maxima) || '',
                fecha_adjudicacion: new Date().toISOString().slice(0, 10), precio_venta: r.real?.precio || r.valor_mercado || '', oferta_presentada: (r.oferta_tipo === 'presentada' ? r.oferta : r.oferta_maxima) || '' };
        },
        async confirmarMovimiento() {
            const m = this.mov; this.enviando = true;
            const cuerpo = { etapa: m.etapa, comentario: m.comentario || null };
            if (m.pide === 'adquirir') Object.assign(cuerpo, { monto_adjudicacion: m.monto_adjudicacion, fecha_adjudicacion: m.fecha_adjudicacion });
            if (m.pide === 'vender') cuerpo.precio_venta = m.precio_venta;
            if (m.pide === 'descartar') cuerpo.motivo_descarte = m.motivo_descarte;
            if (m.pide === 'oferta' && m.oferta_presentada) cuerpo.oferta_presentada = m.oferta_presentada;
            const r = await fetch(`/remates/${m.r.id}/etapa`, { method: 'POST', credentials: 'same-origin',
                headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf }, body: JSON.stringify(cuerpo) });
            const data = await r.json().catch(() => ({}));
            this.enviando = false;
            if (!r.ok) return this.aviso(data.message && !data.errors ? data.message : Object.values(data.errors || {}).flat().join(' ') || 'Error', 'bg-red-600');
            this.mov = null;
            this.aviso(data.message, 'bg-green-600');
            setTimeout(() => location.reload(), 700);
        },
        aviso(texto, clase) {
            const t = document.createElement('div');
            t.className = 'fixed top-20 right-4 z-[99999] px-4 py-3 rounded-lg shadow-lg text-white text-sm ' + clase;
            t.textContent = texto; document.body.appendChild(t); setTimeout(() => t.remove(), 4500);
        },
    };
}
</script>
@endsection
