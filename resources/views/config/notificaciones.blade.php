@extends('layouts.navigation')
@section('title', 'Configuración de notificaciones')

@section('content')
<div class="min-h-screen bg-gray-50 text-gray-800 pt-2"
     x-data="reglasNotif(@js($eventos), @js($usuarios->map(fn ($u) => ['id' => $u->id, 'name' => $u->name, 'rol' => $u->rol])->values()))">
    <main class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-5">
        <div class="flex flex-col md:flex-row md:items-end md:justify-between gap-3">
            <div>
                <a href="{{ route('config.index') }}" class="text-sm text-blue-700 hover:underline"><i class="fas fa-arrow-left mr-1"></i> Configuración</a>
                <h1 class="text-2xl font-bold text-gray-900 mt-1">Notificaciones</h1>
                <p class="text-sm text-gray-500 mt-1 max-w-3xl">
                    Define quién recibe cada aviso y por qué canal. La campana siempre lo guarda; el navegador y el correo son opcionales.
                    Cada usuario puede además silenciar avisos en sus <a href="{{ route('notificaciones.preferencias') }}" class="text-blue-700 hover:underline">preferencias</a>.
                </p>
            </div>
            <div class="relative w-full md:w-72">
                <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm"></i>
                <input type="search" x-model="filtro" placeholder="Buscar aviso…"
                       class="w-full pl-9 pr-3 py-2 text-sm border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-600 focus:outline-none">
            </div>
        </div>

        {{-- Estado de los canales --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 text-sm">
            <div class="bg-white rounded-xl border border-gray-200 p-4">
                <div class="text-gray-500 text-xs">Navegador (push)</div>
                <div class="font-semibold mt-1 {{ $estado['push'] ? 'text-green-700' : 'text-red-600' }}">
                    {{ $estado['push'] ? 'Configurado' : 'Sin claves VAPID' }}
                </div>
                <div class="text-xs text-gray-400 mt-0.5">{{ $estado['suscripciones'] }} dispositivo(s) registrados</div>
            </div>
            <div class="bg-white rounded-xl border border-gray-200 p-4">
                <div class="text-gray-500 text-xs">Correo</div>
                <div class="font-semibold mt-1 text-gray-800 truncate" title="{{ $estado['correo'] }}">{{ $estado['correo'] }}</div>
                <div class="text-xs text-gray-400 mt-0.5">Se configura en <a href="{{ route('config.index', ['tab' => 'email']) }}" class="text-blue-700 hover:underline">Configuración › Correo</a></div>
            </div>
            <div class="bg-white rounded-xl border border-gray-200 p-4">
                <div class="text-gray-500 text-xs">Envíos en cola</div>
                <div class="font-semibold mt-1 {{ $estado['cola_pendientes'] > 50 ? 'text-amber-600' : 'text-gray-800' }}">{{ $estado['cola_pendientes'] }} pendientes</div>
                <div class="text-xs mt-0.5 {{ $estado['cola_fallidos'] ? 'text-red-600' : 'text-gray-400' }}">{{ $estado['cola_fallidos'] }} fallidos</div>
            </div>
            <div class="bg-white rounded-xl border border-gray-200 p-4">
                <div class="text-gray-500 text-xs">Revisión diaria</div>
                <div class="font-semibold mt-1 text-gray-800">8:00 a. m.</div>
                <div class="text-xs text-gray-400 mt-0.5">Resumen por correo 7:30 · limpieza semanal</div>
            </div>
        </div>

        {{-- Reglas por módulo --}}
        @foreach($modulos as $modulo => $nombreModulo)
            <section class="bg-white rounded-xl border border-gray-200 overflow-hidden"
                     x-show="visibles('{{ $modulo }}').length">
                <div class="px-5 py-3 bg-gray-50 border-b border-gray-200 font-semibold text-gray-700 text-sm">{{ $nombreModulo }}</div>
                <template x-for="e in visibles('{{ $modulo }}')" :key="e.clave">
                    <div class="border-b border-gray-100 last:border-0" :class="e.activo ? '' : 'bg-gray-50'">
                        {{-- Fila resumida --}}
                        <div class="px-5 py-3 flex flex-col lg:flex-row lg:items-center gap-3">
                            <div class="flex-1 min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-medium text-sm" :class="e.activo ? 'text-gray-900' : 'text-gray-400 line-through'" x-text="e.nombre"></span>
                                    <span class="px-1.5 rounded text-xs" :class="e.tipo === 'diario' ? 'bg-purple-100 text-purple-700' : 'bg-gray-100 text-gray-600'"
                                          x-text="e.tipo === 'diario' ? 'Diario 8:00' : 'Al momento'"></span>
                                    <span x-show="e.prioridad === 'alta'" class="px-1.5 rounded text-xs bg-red-100 text-red-700">Prioridad alta</span>
                                    <span class="text-xs text-gray-400" x-text="e.enviadas_30d + ' en 30 días'"></span>
                                </div>
                                <p class="text-xs text-gray-500 mt-0.5" x-text="e.descripcion"></p>
                                <p class="text-xs text-gray-600 mt-1">
                                    <i class="fas fa-users text-gray-400 mr-1"></i><span x-text="resumenDestinatarios(e)"></span>
                                </p>
                            </div>
                            <div class="flex items-center gap-4 text-xs text-gray-600">
                                <span class="flex items-center gap-1" title="Campana del sistema (siempre)"><i class="fas fa-bell text-blue-600"></i></span>
                                <label class="flex items-center gap-1 cursor-pointer" title="Notificación del navegador">
                                    <input type="checkbox" x-model="e.canal_push" @change="guardar(e)" class="h-4 w-4 rounded text-blue-600">
                                    <i class="fas fa-desktop"></i>
                                </label>
                                <label class="flex items-center gap-1 cursor-pointer" title="Correo electrónico">
                                    <input type="checkbox" x-model="e.canal_email" @change="guardar(e)" class="h-4 w-4 rounded text-blue-600">
                                    <i class="fas fa-envelope"></i>
                                </label>
                                <label class="flex items-center gap-1 cursor-pointer" title="Aviso activo">
                                    <input type="checkbox" x-model="e.activo" @change="guardar(e)" class="h-4 w-4 rounded text-green-600">
                                    Activo
                                </label>
                                <button @click="abierto = abierto === e.clave ? null : e.clave"
                                        class="px-2.5 py-1.5 rounded-lg border border-gray-300 hover:bg-gray-100 text-gray-700">
                                    <i class="fas" :class="abierto === e.clave ? 'fa-chevron-up' : 'fa-pen'"></i>
                                    <span x-text="abierto === e.clave ? 'Cerrar' : 'Editar'"></span>
                                </button>
                                <span class="w-5 text-center">
                                    <i x-show="estado[e.clave] === 'guardando'" class="fas fa-spinner fa-spin text-gray-400"></i>
                                    <i x-show="estado[e.clave] === 'ok'" class="fas fa-check text-green-600"></i>
                                    <i x-show="estado[e.clave] === 'error'" class="fas fa-exclamation-triangle text-red-600"></i>
                                </span>
                            </div>
                        </div>

                        {{-- Edición --}}
                        <div x-show="abierto === e.clave" class="px-5 pb-5 grid md:grid-cols-2 gap-5 bg-blue-50/30 border-t border-blue-100">
                            <div class="space-y-4 pt-4">
                                <div>
                                    <div class="text-xs font-semibold text-gray-600 mb-1.5">Roles que lo reciben</div>
                                    <div class="flex flex-wrap gap-2">
                                        @foreach($roles as $rol)
                                            <label class="flex items-center gap-1.5 px-2.5 py-1 rounded-full border text-xs cursor-pointer"
                                                   :class="e.roles.includes(@js($rol)) ? 'bg-blue-600 text-white border-blue-600' : 'bg-white text-gray-700 border-gray-300'">
                                                <input type="checkbox" class="hidden" :value="@js($rol)" x-model="e.roles"> {{ $rol }}
                                            </label>
                                        @endforeach
                                    </div>
                                </div>
                                <div>
                                    <div class="text-xs font-semibold text-gray-600 mb-1.5">Usuarios adicionales</div>
                                    <div class="flex flex-wrap gap-1.5 mb-2">
                                        <template x-for="id in e.usuarios" :key="id">
                                            <span class="flex items-center gap-1 px-2 py-0.5 rounded-full bg-gray-200 text-xs">
                                                <span x-text="nombreUsuario(id)"></span>
                                                <button @click="e.usuarios = e.usuarios.filter(x => x !== id)" class="text-gray-500 hover:text-red-600"><i class="fas fa-times"></i></button>
                                            </span>
                                        </template>
                                    </div>
                                    <select @change="if ($event.target.value) { const v = +$event.target.value; if (!e.usuarios.includes(v)) e.usuarios.push(v); } $event.target.value = ''"
                                            class="w-full text-sm border border-gray-300 rounded-lg px-2 py-1.5">
                                        <option value="">+ Agregar usuario…</option>
                                        <template x-for="u in usuarios" :key="u.id">
                                            <option :value="u.id" x-text="u.name + (u.rol ? ' (' + u.rol + ')' : '')"></option>
                                        </template>
                                    </select>
                                </div>
                                <label class="flex items-start gap-2 text-sm cursor-pointer">
                                    <input type="checkbox" x-model="e.incluir_involucrados" class="mt-0.5 h-4 w-4 rounded text-blue-600">
                                    <span>Incluir a los involucrados <span class="block text-xs text-gray-500">Quien creó el registro, su responsable o a quien se le asignó.</span></span>
                                </label>
                                <div class="flex items-center gap-2 text-sm">
                                    <span class="text-xs font-semibold text-gray-600">Prioridad</span>
                                    <select x-model="e.prioridad" class="text-sm border border-gray-300 rounded-lg px-2 py-1">
                                        <option value="baja">Baja</option><option value="normal">Normal</option><option value="alta">Alta</option>
                                    </select>
                                </div>
                            </div>
                            <div class="space-y-3 pt-4">
                                <div>
                                    <label class="text-xs font-semibold text-gray-600">Título</label>
                                    <input type="text" x-model="e.titulo" maxlength="250" class="w-full text-sm border border-gray-300 rounded-lg px-2 py-1.5 mt-1">
                                </div>
                                <div>
                                    <label class="text-xs font-semibold text-gray-600">Texto</label>
                                    <textarea x-model="e.cuerpo" rows="3" maxlength="2000" class="w-full text-sm border border-gray-300 rounded-lg px-2 py-1.5 mt-1"></textarea>
                                </div>
                                <div class="text-xs text-gray-500">
                                    Variables:
                                    <template x-for="v in e.variables" :key="v">
                                        <button type="button" @click="e.cuerpo = (e.cuerpo || '') + ' {' + v + '}'"
                                                class="inline-block px-1.5 py-0.5 m-0.5 rounded bg-gray-100 hover:bg-gray-200 font-mono" x-text="'{' + v + '}'"></button>
                                    </template>
                                    <button type="button" @click="e.titulo = e.titulo_def; e.cuerpo = e.cuerpo_def" class="ml-2 text-blue-700 hover:underline">Restaurar texto original</button>
                                </div>
                                <div class="flex flex-wrap gap-2 pt-2">
                                    <button @click="guardar(e)" class="px-4 py-2 rounded-lg bg-[#083CAE] text-white text-sm font-semibold hover:bg-blue-800">
                                        <i class="fas fa-save mr-1"></i> Guardar
                                    </button>
                                    <button @click="probar(e)" class="px-4 py-2 rounded-lg bg-white border border-gray-300 text-sm hover:bg-gray-100">
                                        <i class="fas fa-paper-plane mr-1"></i> Enviarme un ejemplo
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </template>
            </section>
        @endforeach
    </main>
</div>

<script>
function reglasNotif(eventos, usuarios) {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
    const pedir = (url, metodo, cuerpo) => fetch(url, {
        method: metodo, credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
        body: cuerpo ? JSON.stringify(cuerpo) : undefined,
    }).then(async r => ({ ok: r.ok, data: await r.json().catch(() => ({})) }));

    return {
        eventos, usuarios, filtro: '', abierto: null, estado: {},

        visibles(modulo) {
            const f = this.filtro.trim().toLowerCase();
            return this.eventos.filter(e => e.modulo === modulo
                && (!f || (e.nombre + ' ' + e.descripcion + ' ' + e.clave).toLowerCase().includes(f)));
        },
        nombreUsuario(id) {
            return this.usuarios.find(u => u.id === id)?.name || ('#' + id);
        },
        resumenDestinatarios(e) {
            const partes = [];
            if (e.roles.length) partes.push('Roles: ' + e.roles.join(', '));
            if (e.usuarios.length) partes.push(e.usuarios.map(id => this.nombreUsuario(id)).join(', '));
            if (e.incluir_involucrados) partes.push(partes.length ? 'y los involucrados' : 'Solo los involucrados');
            return partes.length ? partes.join(' · ') : 'Nadie (no se enviará)';
        },
        async guardar(e) {
            this.estado[e.clave] = 'guardando';
            const { ok, data } = await pedir(`/config/notificaciones/${encodeURIComponent(e.clave)}`, 'PUT', {
                roles: e.roles, usuarios: e.usuarios, incluir_involucrados: e.incluir_involucrados,
                canal_push: e.canal_push, canal_email: e.canal_email, prioridad: e.prioridad, activo: e.activo,
                titulo: e.titulo, cuerpo: e.cuerpo,
            });
            this.estado[e.clave] = ok ? 'ok' : 'error';
            if (!ok) this.aviso(data.message || 'No se pudo guardar', 'error');
            setTimeout(() => { if (this.estado[e.clave] === 'ok') this.estado[e.clave] = null; }, 2500);
        },
        async probar(e) {
            await this.guardar(e);
            const { ok, data } = await pedir(`/config/notificaciones/${encodeURIComponent(e.clave)}/probar`, 'POST');
            this.aviso(data.message || (ok ? 'Enviado' : 'No se envió'), ok ? 'success' : 'warning');
            window.dispatchEvent(new CustomEvent('notificaciones-cambiaron'));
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
