@extends('layouts.navigation')
@section('title', 'Inversionistas')

@section('content')
<style>[x-cloak]{display:none!important}.campo{margin-top:.25rem;width:100%;border:1px solid #d1d5db;border-radius:.5rem;padding:.5rem;font-size:.875rem;background:#fff}</style>
<div class="min-h-screen bg-gray-50 text-gray-800 pt-2" x-data="inversionistas(@js($inversionistas), @js($etapas))">
    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-5">
        <div class="flex flex-col md:flex-row md:items-end md:justify-between gap-3">
            <div>
                <a href="{{ route('remates.index') }}" class="text-sm text-[#083CAE] hover:underline"><i class="fas fa-arrow-left mr-1"></i> Remates</a>
                <h1 class="text-2xl font-bold text-gray-900 mt-1"><i class="fas fa-hand-holding-usd text-emerald-700 mr-1"></i> Inversionistas</h1>
                <p class="text-sm text-gray-500 mt-1">Capital aportado a remates y su parte de la utilidad: real en los vendidos, estimada en los que siguen en proceso.</p>
            </div>
            <button @click="editar({})" class="px-3 py-2 text-sm rounded-lg bg-[#083CAE] text-white hover:bg-blue-800"><i class="fas fa-plus mr-1"></i> Nuevo inversionista</button>
        </div>

        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
            <template x-for="k in kpis()" :key="k[0]">
                <div class="bg-white rounded-xl border border-gray-200 p-4">
                    <div class="text-xs text-gray-500" x-text="k[0]"></div>
                    <div class="text-xl font-bold mt-1" :style="k[2] ? 'color:' + k[2] : ''" x-text="k[1]"></div>
                </div>
            </template>
        </div>

        <div x-show="!lista.length" class="bg-white rounded-xl border border-gray-200 p-10 text-center text-gray-500">
            Aún no hay inversionistas. Agrégalos aquí o directamente en la ficha de un remate.</div>

        <div class="space-y-3">
            <template x-for="i in lista" :key="i.id">
                <div class="bg-white rounded-xl border border-gray-200 p-4" :class="!i.activo && 'opacity-60'">
                    <div class="flex flex-col md:flex-row md:items-center gap-3">
                        <div class="flex-1">
                            <div class="font-semibold text-gray-900"><span x-text="i.nombre"></span> <span x-show="!i.activo" class="text-xs text-gray-500">(inactivo)</span></div>
                            <div class="text-xs text-gray-500" x-text="[i.rfc, i.telefono, i.email].filter(Boolean).join(' · ') || 'Sin datos de contacto'"></div>
                        </div>
                        <div class="grid grid-cols-4 gap-4 text-sm text-right">
                            <div><div class="text-xs text-gray-500">Capital activo</div><b x-text="dinero(i.capital_activo)"></b></div>
                            <div><div class="text-xs text-gray-500">Capital histórico</div><span x-text="dinero(i.capital_total)"></span></div>
                            <div><div class="text-xs text-gray-500">Utilidad cobrada</div><b class="text-green-700" x-text="dinero(i.utilidad_real)"></b></div>
                            <div><div class="text-xs text-gray-500">Utilidad estimada</div><span class="text-indigo-700" x-text="dinero(i.utilidad_estimada)"></span></div>
                        </div>
                        <button @click="editar(i)" class="text-gray-400 hover:text-[#083CAE] px-2"><i class="fas fa-pen"></i></button>
                    </div>
                    <table class="w-full text-xs mt-3" x-show="i.inversiones.length">
                        <thead class="text-gray-500"><tr><th class="text-left py-1">Remate</th><th class="text-left">Etapa</th><th class="text-right">Capital</th><th class="text-right">% utilidad</th><th class="text-right">Utilidad</th><th class="text-right">ROI</th></tr></thead>
                        <tbody>
                            <template x-for="v in i.inversiones" :key="v.remate_id + '-' + v.fecha">
                                <tr class="border-t border-gray-100 hover:bg-blue-50 cursor-pointer" @click="location.href = '/remates/' + v.remate_id">
                                    <td class="py-1"><span class="text-gray-400" x-text="v.folio"></span> <span x-text="v.titulo"></span></td>
                                    <td><span class="px-1.5 py-0.5 rounded-full text-white" :style="'background:' + etapas[v.etapa].color" x-text="etapas[v.etapa].nombre"></span></td>
                                    <td class="text-right" x-text="dinero(v.capital)"></td>
                                    <td class="text-right" x-text="v.participacion_pct + '%'"></td>
                                    <td class="text-right" :class="v.base === 'real' ? 'text-green-700 font-semibold' : 'text-indigo-700'" x-text="dinero(v.utilidad) + (v.base === 'real' ? '' : ' est.')"></td>
                                    <td class="text-right" x-text="v.capital ? (v.utilidad / v.capital * 100).toFixed(1) + '%' : '—'"></td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </template>
        </div>
    </main>

    <div x-show="form" x-cloak class="fixed inset-0 bg-black/40 z-[99990] flex items-center justify-center p-4" @keydown.escape.window="form = null">
        <div class="bg-white rounded-xl shadow-xl w-full max-w-lg p-5 space-y-3" @click.outside="form = null">
            <h3 class="font-semibold" x-text="form?.id ? 'Editar inversionista' : 'Nuevo inversionista'"></h3>
            <template x-if="form">
                <div class="grid grid-cols-2 gap-3">
                    <label class="col-span-2 text-xs text-gray-500">Nombre o razón social *<input x-model="form.nombre" class="campo"></label>
                    <label class="text-xs text-gray-500">RFC<input x-model="form.rfc" class="campo"></label>
                    <label class="text-xs text-gray-500">Teléfono<input x-model="form.telefono" class="campo"></label>
                    <label class="col-span-2 text-xs text-gray-500">Correo<input x-model="form.email" class="campo"></label>
                    <label class="text-xs text-gray-500">Banco<input x-model="form.banco" class="campo"></label>
                    <label class="text-xs text-gray-500">CLABE<input x-model="form.clabe" class="campo" maxlength="18"></label>
                    <label class="col-span-2 text-xs text-gray-500">Notas<textarea x-model="form.notas" rows="2" class="campo"></textarea></label>
                    <label x-show="form.id" class="col-span-2 text-sm flex items-center gap-2"><input type="checkbox" x-model="form.activo" class="rounded"> Activo</label>
                </div>
            </template>
            <div x-show="errores.length" class="text-sm text-red-600"><template x-for="e in errores"><div x-text="e"></div></template></div>
            <div class="flex justify-end gap-2">
                <button @click="form = null" class="px-3 py-2 text-sm rounded-lg border border-gray-300">Cancelar</button>
                <button @click="guardar()" class="px-3 py-2 text-sm rounded-lg bg-[#083CAE] text-white">Guardar</button>
            </div>
        </div>
    </div>
</div>

<script>
function inversionistas(lista, etapas) {
    const fmt = new Intl.NumberFormat('es-MX', { style: 'currency', currency: 'MXN', maximumFractionDigits: 0 });
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
    return {
        lista, etapas, form: null, errores: [],
        dinero(v) { return fmt.format(+v || 0); },
        kpis() {
            const s = k => this.lista.reduce((a, i) => a + (+i[k] || 0), 0);
            return [['Inversionistas activos', this.lista.filter(i => i.activo).length], ['Capital activo en remates', this.dinero(s('capital_activo')), '#083CAE'],
                ['Utilidad pagada (vendidos)', this.dinero(s('utilidad_real')), '#15803d'], ['Utilidad estimada (en proceso)', this.dinero(s('utilidad_estimada')), '#4338ca']];
        },
        editar(i) {
            this.errores = [];
            this.form = { id: i.id || null, nombre: i.nombre || '', rfc: i.rfc || '', telefono: i.telefono || '', email: i.email || '',
                banco: i.banco || '', clabe: i.clabe || '', notas: i.notas || '', activo: i.activo ?? true };
        },
        async guardar() {
            const f = this.form;
            const cuerpo = Object.fromEntries(Object.entries(f).filter(([k]) => k !== 'id').map(([k, v]) => [k, v === '' ? null : v]));
            const r = await fetch(f.id ? `/remates/inversionistas/${f.id}` : '/remates/inversionistas', { method: f.id ? 'PUT' : 'POST', credentials: 'same-origin',
                headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf }, body: JSON.stringify(cuerpo) });
            const data = await r.json().catch(() => ({}));
            if (!r.ok) return this.errores = data.errors ? Object.values(data.errors).flat() : [data.message || 'Error'];
            location.reload();
        },
    };
}
</script>
@endsection
