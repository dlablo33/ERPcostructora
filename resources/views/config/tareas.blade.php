@extends('layouts.navigation')
@section('title', 'Configuración de tareas')

@section('content')
<div class="min-h-screen bg-gray-50 text-gray-800 pt-2" x-data="reglasTareas(@js($tipos), @js($usuarios))">
    <main class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-5">
        <div class="flex flex-col md:flex-row md:items-end md:justify-between gap-3">
            <div>
                <a href="{{ route('config.index') }}" class="text-sm text-blue-700 hover:underline"><i class="fas fa-arrow-left mr-1"></i> Configuración</a>
                <h1 class="text-2xl font-bold text-gray-900 mt-1">Tareas automáticas</h1>
                <p class="text-sm text-gray-500 mt-1 max-w-3xl">
                    El sistema abre una tarea cuando un registro necesita una acción (autorizar, cotizar, surtir, pagar…) y la cierra sola
                    en cuanto se resuelve. Aquí eliges quién la recibe y en cuántos días vence. Si asignas un <b>rol</b>, cualquiera de ese rol la ve
                    y la puede tomar. Los avisos de tareas se configuran en <a href="{{ route('config.notificaciones') }}" class="text-blue-700 hover:underline">Notificaciones</a>.
                </p>
            </div>
            <div class="flex gap-2">
                <a href="{{ route('tareas.index') }}" class="px-3 py-2 text-sm rounded-lg bg-white border border-gray-300 hover:bg-gray-100"><i class="fas fa-tasks mr-1"></i> Ver tareas</a>
                <button @click="sincronizar()" :disabled="sincronizando" class="px-3 py-2 text-sm rounded-lg bg-[#083CAE] text-white hover:bg-blue-800 disabled:opacity-60">
                    <i class="fas fa-sync-alt mr-1" :class="sincronizando ? 'fa-spin' : ''"></i> Revisar ahora
                </button>
            </div>
        </div>
        <p class="text-xs text-gray-400 -mt-2">La revisión también corre sola cada hora y después de cada cambio en Compras, Almacén y Tesorería.
            @if($ultimaSync) Última tarea generada: {{ \Carbon\Carbon::parse($ultimaSync)->timezone('America/Mexico_City')->format('d/m/Y H:i') }}. @endif</p>

        @foreach($modulos as $modulo => $nombreModulo)
            <section class="bg-white rounded-xl border border-gray-200 overflow-hidden" x-show="tipos.some(t => t.modulo === '{{ $modulo }}')">
                <div class="px-5 py-3 bg-gray-50 border-b border-gray-200 font-semibold text-gray-700 text-sm">{{ $nombreModulo }}</div>
                <template x-for="t in tipos.filter(x => x.modulo === '{{ $modulo }}')" :key="t.tipo">
                    <div class="px-5 py-4 border-b border-gray-100 last:border-0 grid lg:grid-cols-12 gap-4 items-center" :class="t.activo ? '' : 'bg-gray-50'">
                        <div class="lg:col-span-5 min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-medium text-sm" :class="t.activo ? 'text-gray-900' : 'text-gray-400 line-through'" x-text="t.nombre"></span>
                                <span x-show="t.abiertas" class="px-1.5 rounded text-xs bg-blue-100 text-blue-800" x-text="t.abiertas + ' abierta(s)'"></span>
                                <span x-show="t.vencidas" class="px-1.5 rounded text-xs bg-red-100 text-red-700" x-text="t.vencidas + ' vencida(s)'"></span>
                                <span class="text-xs text-gray-400" x-text="t.cerradas_30d + ' resuelta(s) en 30 días'"></span>
                            </div>
                            <p class="text-xs text-gray-500 mt-0.5" x-text="t.descripcion"></p>
                            <a :href="t.url" class="text-xs text-blue-700 hover:underline"><i class="fas fa-external-link-alt mr-0.5"></i> <span x-text="t.url"></span></a>
                        </div>
                        <div class="lg:col-span-4 grid grid-cols-2 gap-2">
                            <label class="text-xs text-gray-500">Rol responsable
                                <select x-model="t.rol" @change="if (t.rol) t.usuario_id = ''; guardar(t)" class="mt-0.5 w-full text-sm border border-gray-300 rounded-lg px-2 py-1.5">
                                    <option value="">—</option>
                                    @foreach($roles as $rol)<option value="{{ $rol }}">{{ $rol }}</option>@endforeach
                                </select>
                            </label>
                            <label class="text-xs text-gray-500">o una persona
                                <select x-model="t.usuario_id" @change="if (t.usuario_id) t.rol = ''; guardar(t)" class="mt-0.5 w-full text-sm border border-gray-300 rounded-lg px-2 py-1.5">
                                    <option value="">—</option>
                                    <template x-for="u in usuarios" :key="u.id"><option :value="u.id" x-text="u.name" :selected="+t.usuario_id === u.id"></option></template>
                                </select>
                            </label>
                        </div>
                        <div class="lg:col-span-3 flex items-end gap-3">
                            <label class="text-xs text-gray-500 w-20">Vence en
                                <div class="flex items-center gap-1 mt-0.5">
                                    <input type="number" min="1" max="90" x-model.number="t.dias" @change="guardar(t)" class="w-14 text-sm border border-gray-300 rounded-lg px-2 py-1.5">
                                    <span class="text-xs">días</span>
                                </div>
                            </label>
                            <label class="text-xs text-gray-500">Prioridad
                                <select x-model="t.prioridad" @change="guardar(t)" class="mt-0.5 text-sm border border-gray-300 rounded-lg px-2 py-1.5">
                                    <option value="low">Baja</option><option value="medium">Media</option><option value="high">Alta</option>
                                </select>
                            </label>
                            <label class="flex items-center gap-1 text-xs text-gray-600 pb-2 cursor-pointer">
                                <input type="checkbox" x-model="t.activo" @change="guardar(t)" class="h-4 w-4 rounded text-green-600"> Activa
                            </label>
                            <span class="pb-2 w-4">
                                <i x-show="estado[t.tipo] === 'guardando'" class="fas fa-spinner fa-spin text-gray-400"></i>
                                <i x-show="estado[t.tipo] === 'ok'" class="fas fa-check text-green-600"></i>
                                <i x-show="estado[t.tipo] === 'error'" class="fas fa-exclamation-triangle text-red-600"></i>
                            </span>
                        </div>
                    </div>
                </template>
            </section>
        @endforeach
    </main>
</div>

<script>
function reglasTareas(tipos, usuarios) {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
    const pedir = (url, metodo, cuerpo) => fetch(url, {
        method: metodo, credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
        body: cuerpo ? JSON.stringify(cuerpo) : undefined,
    }).then(async r => ({ ok: r.ok, data: await r.json().catch(() => ({})) }));

    return {
        tipos: tipos.map(t => ({ ...t, usuario_id: t.usuario_id || '', rol: t.rol || '' })),
        usuarios, estado: {}, sincronizando: false,

        async guardar(t) {
            this.estado[t.tipo] = 'guardando';
            const { ok, data } = await pedir(`/config/tareas/${encodeURIComponent(t.tipo)}`, 'PUT', {
                rol: t.rol || null, usuario_id: t.usuario_id ? +t.usuario_id : null,
                dias: t.dias, prioridad: t.prioridad, activo: !!t.activo,
            });
            this.estado[t.tipo] = ok ? 'ok' : 'error';
            if (ok && (data.abiertas || data.cerradas || data.message !== 'Guardado')) {
                t.abiertas = Math.max(0, t.abiertas + (data.abiertas || 0) - (data.cerradas || 0));
                this.aviso(data.message + (data.abiertas ? ` · ${data.abiertas} tarea(s) nuevas` : ''), 'success');
            }
            if (!ok) this.aviso(data.message || 'No se pudo guardar', 'error');
            setTimeout(() => { if (this.estado[t.tipo] === 'ok') this.estado[t.tipo] = null; }, 2500);
        },
        async sincronizar() {
            this.sincronizando = true;
            const { ok, data } = await pedir('/config/tareas/sincronizar', 'POST');
            this.sincronizando = false;
            this.aviso(data.message || (ok ? 'Listo' : 'Error al sincronizar'), ok ? 'success' : 'error');
            if (ok) setTimeout(() => location.reload(), 1200);
        },
        aviso(texto, tipo) {
            const t = document.createElement('div');
            t.className = 'fixed top-20 right-4 z-[99999] px-4 py-3 rounded-lg shadow-lg text-white text-sm '
                + ({ success: 'bg-green-600', warning: 'bg-amber-600', error: 'bg-red-600' }[tipo] || 'bg-blue-600');
            t.textContent = texto;
            document.body.appendChild(t);
            setTimeout(() => t.remove(), 3500);
        },
    };
}
</script>
@endsection
