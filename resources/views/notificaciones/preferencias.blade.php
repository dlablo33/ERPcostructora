@extends('layouts.navigation')
@section('title', 'Preferencias de notificaciones')

@php
    $estadoInicial = [
        'general' => [
            'email' => $general ? (bool) ($general->email ?? true) : true,
            'push' => $general ? (bool) ($general->push ?? true) : true,
            'resumen_diario' => $general ? (bool) $general->resumen_diario : false,
        ],
        'eventos' => $eventos->flatten(1)->mapWithKeys(fn ($e) => [$e['clave'] => [
            'silenciar' => (bool) optional($prefs[$e['clave']] ?? null)->silenciar,
            'push' => optional($prefs[$e['clave']] ?? null)->push !== false,
            'email' => optional($prefs[$e['clave']] ?? null)->email !== false,
        ]]),
    ];
@endphp

@section('content')
<div class="min-h-screen bg-gray-50 text-gray-800 pt-2" x-data="preferenciasNotif(@js($estadoInicial))">
    <main class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-5">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Preferencias de notificaciones</h1>
                <p class="text-sm text-gray-500 mt-1">Elige qué avisos recibes y por dónde. La campana del sistema siempre los guarda.</p>
            </div>
            <a href="{{ route('notificaciones.index') }}" class="text-sm text-blue-700 hover:underline"><i class="fas fa-arrow-left mr-1"></i> Ver mis notificaciones</a>
        </div>

        {{-- Canales generales --}}
        <section class="bg-white rounded-xl border border-gray-200 p-5">
            <h2 class="font-semibold text-gray-900 mb-4">Canales</h2>
            <div class="space-y-4">
                <label class="flex items-start gap-3 cursor-pointer">
                    <input type="checkbox" x-model="general.push" class="mt-1 h-4 w-4 rounded text-blue-600">
                    <span>
                        <span class="font-medium">Notificaciones del navegador</span>
                        <span class="block text-sm text-gray-500">Aparecen en tu computadora o celular aunque no tengas el sistema abierto.</span>
                    </span>
                </label>
                <label class="flex items-start gap-3 cursor-pointer">
                    <input type="checkbox" x-model="general.email" class="mt-1 h-4 w-4 rounded text-blue-600">
                    <span>
                        <span class="font-medium">Correo electrónico</span>
                        <span class="block text-sm text-gray-500">A {{ Auth::user()->email }}, solo para los avisos que el administrador marcó con correo.</span>
                    </span>
                </label>
                <label class="flex items-start gap-3 cursor-pointer pl-7" :class="general.email ? '' : 'opacity-40 pointer-events-none'">
                    <input type="checkbox" x-model="general.resumen_diario" class="mt-1 h-4 w-4 rounded text-blue-600">
                    <span>
                        <span class="font-medium">Juntar los correos en un resumen diario</span>
                        <span class="block text-sm text-gray-500">Un solo correo a las 7:30 con los avisos del día anterior, en lugar de uno por aviso.</span>
                    </span>
                </label>
            </div>

            {{-- Este navegador --}}
            <div class="mt-5 rounded-lg border border-gray-200 bg-gray-50 p-4 flex flex-col sm:flex-row sm:items-center gap-3">
                <i class="fas fa-desktop text-2xl text-gray-400"></i>
                <div class="flex-1 text-sm">
                    <div class="font-medium text-gray-800">Este navegador</div>
                    <div class="text-gray-500" x-text="textoPermiso()"></div>
                    <div class="text-xs text-gray-400 mt-0.5">Dispositivos registrados: <span x-text="dispositivos">{{ $dispositivos }}</span></div>
                </div>
                <button x-show="permiso === 'default'" @click="activar()"
                        class="px-3 py-2 text-sm rounded-lg bg-[#083CAE] text-white hover:bg-blue-800">
                    <i class="fas fa-bell mr-1"></i> Activar en este navegador
                </button>
                <button x-show="permiso === 'granted'" @click="probar()" :disabled="probando"
                        class="px-3 py-2 text-sm rounded-lg bg-white border border-gray-300 hover:bg-gray-100">
                    <i class="fas" :class="probando ? 'fa-spinner fa-spin' : 'fa-paper-plane'"></i> Enviarme una prueba
                </button>
            </div>
        </section>

        {{-- Por evento --}}
        <section class="bg-white rounded-xl border border-gray-200">
            <div class="p-5 border-b border-gray-100">
                <h2 class="font-semibold text-gray-900">Avisos</h2>
                <p class="text-sm text-gray-500 mt-1">
                    <span class="inline-block px-1.5 rounded bg-blue-100 text-blue-800 text-xs">Por tu rol</span> te llegan siempre;
                    los demás solo cuando el registro es tuyo (lo creaste, eres responsable o te lo asignaron).
                </p>
            </div>
            @foreach($eventos as $modulo => $lista)
                <div class="px-5 pt-4 pb-1 text-xs font-semibold uppercase tracking-wide text-gray-400">{{ $modulos[$modulo] ?? $modulo }}</div>
                @foreach($lista as $e)
                    <div class="px-5 py-3 flex flex-col md:flex-row md:items-center gap-3 border-b border-gray-50 last:border-0 {{ $e['activo'] ? '' : 'opacity-50' }}">
                        <div class="flex-1 min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-medium text-sm text-gray-900">{{ $e['nombre'] }}</span>
                                @if($e['por_rol'])<span class="px-1.5 rounded bg-blue-100 text-blue-800 text-xs">Por tu rol</span>@endif
                                @if($e['tipo'] === 'diario')<span class="px-1.5 rounded bg-gray-100 text-gray-600 text-xs">Revisión diaria 8:00</span>@endif
                                @unless($e['activo'])<span class="px-1.5 rounded bg-gray-200 text-gray-600 text-xs">Desactivado por el administrador</span>@endunless
                            </div>
                            <p class="text-xs text-gray-500 mt-0.5">{{ $e['descripcion'] }}</p>
                        </div>
                        <div class="flex items-center gap-4 text-sm">
                            <label class="flex items-center gap-1.5 cursor-pointer" title="Recibir este aviso">
                                <input type="checkbox" :checked="!eventos['{{ $e['clave'] }}'].silenciar"
                                       @change="eventos['{{ $e['clave'] }}'].silenciar = !$event.target.checked" class="h-4 w-4 rounded text-blue-600">
                                Recibir
                            </label>
                            @if($e['canal_push'])
                                <label class="flex items-center gap-1.5 cursor-pointer" title="Notificación del navegador"
                                       :class="eventos['{{ $e['clave'] }}'].silenciar || !general.push ? 'opacity-30 pointer-events-none' : ''">
                                    <input type="checkbox" x-model="eventos['{{ $e['clave'] }}'].push" class="h-4 w-4 rounded text-blue-600">
                                    <i class="fas fa-desktop text-gray-400"></i>
                                </label>
                            @else
                                <span class="flex items-center gap-1.5 text-gray-300" title="Este aviso no se envía por este canal">
                                    <span class="w-4 text-center">—</span><i class="fas fa-desktop"></i>
                                </span>
                            @endif
                            @if($e['canal_email'])
                                <label class="flex items-center gap-1.5 cursor-pointer" title="Correo"
                                       :class="eventos['{{ $e['clave'] }}'].silenciar || !general.email ? 'opacity-30 pointer-events-none' : ''">
                                    <input type="checkbox" x-model="eventos['{{ $e['clave'] }}'].email" class="h-4 w-4 rounded text-blue-600">
                                    <i class="fas fa-envelope text-gray-400"></i>
                                </label>
                            @else
                                <span class="flex items-center gap-1.5 text-gray-300" title="Este aviso no se envía por este canal">
                                    <span class="w-4 text-center">—</span><i class="fas fa-envelope"></i>
                                </span>
                            @endif
                        </div>
                    </div>
                @endforeach
            @endforeach
        </section>

        <div class="sticky bottom-4 flex justify-end">
            <button @click="guardar()" :disabled="guardando"
                    class="px-5 py-2.5 rounded-lg bg-[#083CAE] text-white font-semibold shadow-lg hover:bg-blue-800 disabled:opacity-60">
                <i class="fas mr-1" :class="guardando ? 'fa-spinner fa-spin' : 'fa-save'"></i> Guardar preferencias
            </button>
        </div>
    </main>
</div>

<script>
function preferenciasNotif(inicial) {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
    return {
        general: inicial.general,
        eventos: inicial.eventos,
        guardando: false, probando: false,
        dispositivos: {{ (int) $dispositivos }},
        permiso: ('Notification' in window && 'PushManager' in window) ? Notification.permission : 'no-soportado',

        init() {
            window.addEventListener('notificaciones-push', (e) => {
                this.permiso = e.detail;
                if (e.detail === 'granted') setTimeout(() => this.dispositivos++, 1500);
            });
        },
        textoPermiso() {
            return {
                granted: 'Activadas: este navegador mostrará los avisos.',
                denied: 'Bloqueadas. Permite las notificaciones desde el candado junto a la dirección del sitio.',
                default: 'Aún no activadas en este navegador.',
            }[this.permiso] || 'Este navegador no admite notificaciones (en iPhone, primero agrega el sistema a la pantalla de inicio).';
        },
        activar() {
            if (typeof requestNotificationPermission === 'function') requestNotificationPermission();
        },
        async probar() {
            this.probando = true;
            try {
                const r = await fetch('/notification/demo', { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
                const d = await r.json();
                this.aviso(d.message, d.success ? 'success' : 'warning');
                window.dispatchEvent(new CustomEvent('notificaciones-cambiaron'));
            } finally { this.probando = false; }
        },
        async guardar() {
            this.guardando = true;
            try {
                const r = await fetch('{{ route('notificaciones.preferencias.guardar') }}', {
                    method: 'POST', credentials: 'same-origin',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                    body: JSON.stringify({ general: this.general, eventos: this.eventos }),
                });
                const d = await r.json();
                this.aviso(d.success ? 'Preferencias guardadas' : (d.message || 'No se pudo guardar'), d.success ? 'success' : 'error');
            } catch (e) {
                this.aviso('No se pudo guardar', 'error');
            } finally { this.guardando = false; }
        },
        aviso(texto, tipo) {
            const t = document.createElement('div');
            t.className = 'fixed top-20 right-4 z-[99999] px-4 py-3 rounded-lg shadow-lg text-white text-sm '
                + ({ success: 'bg-green-600', warning: 'bg-amber-600', error: 'bg-red-600' }[tipo] || 'bg-blue-600');
            t.textContent = texto;
            document.body.appendChild(t);
            setTimeout(() => t.remove(), 3000);
        },
    };
}
</script>
@endsection
