@extends('layouts.navigation')
@section('title', 'Notificaciones')

@section('content')
<div class="min-h-screen bg-gray-50 text-gray-800 pt-2" x-data="historialNotificaciones()" x-init="cargar()">
    <main class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Notificaciones</h1>
                <p class="text-sm text-gray-500 mt-1">
                    <span x-text="unread"></span> sin leer · <span x-text="total"></span> en esta vista
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <button @click="marcarTodas()" :disabled="unread === 0"
                        class="px-3 py-2 text-sm rounded-lg bg-white border border-gray-300 hover:bg-gray-100 disabled:opacity-40">
                    <i class="fas fa-check-double mr-1"></i> Marcar todo como leído
                </button>
                <button @click="borrarLeidas()"
                        class="px-3 py-2 text-sm rounded-lg bg-white border border-gray-300 hover:bg-gray-100">
                    <i class="fas fa-broom mr-1"></i> Borrar leídas
                </button>
                <a href="{{ route('notificaciones.preferencias') }}"
                   class="px-3 py-2 text-sm rounded-lg bg-[#083CAE] text-white hover:bg-blue-800">
                    <i class="fas fa-sliders-h mr-1"></i> Preferencias
                </a>
            </div>
        </div>

        {{-- Filtros --}}
        <div class="bg-white rounded-xl border border-gray-200 p-4 mb-4 space-y-3">
            <div class="flex flex-wrap gap-2">
                <template x-for="e in [['todas','Todas'],['no_leidas','Sin leer'],['leidas','Leídas']]" :key="e[0]">
                    <button @click="estado = e[0]; pagina = 1; cargar()"
                            :class="estado === e[0] ? 'bg-[#083CAE] text-white border-[#083CAE]' : 'bg-white text-gray-700 border-gray-300 hover:bg-gray-100'"
                            class="px-3 py-1.5 text-sm rounded-full border" x-text="e[1]"></button>
                </template>
                <div class="flex-1"></div>
                <div class="relative w-full sm:w-64">
                    <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm"></i>
                    <input type="search" x-model="q" @input.debounce.400ms="pagina = 1; cargar()" placeholder="Buscar…"
                           class="w-full pl-9 pr-3 py-1.5 text-sm border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-600 focus:outline-none">
                </div>
            </div>
            <div class="flex flex-wrap gap-2">
                <button @click="modulo = ''; pagina = 1; cargar()"
                        :class="modulo === '' ? 'bg-gray-800 text-white border-gray-800' : 'bg-white text-gray-600 border-gray-300 hover:bg-gray-100'"
                        class="px-2.5 py-1 text-xs rounded-full border">Todos los módulos</button>
                @foreach($modulos as $clave => $nombre)
                    <button @click="modulo = '{{ $clave }}'; pagina = 1; cargar()"
                            :class="modulo === '{{ $clave }}' ? 'bg-gray-800 text-white border-gray-800' : 'bg-white text-gray-600 border-gray-300 hover:bg-gray-100'"
                            class="px-2.5 py-1 text-xs rounded-full border">
                        {{ $nombre }}
                        <span x-show="porModulo['{{ $clave }}']" x-text="porModulo['{{ $clave }}']"
                              class="ml-1 inline-block min-w-[18px] px-1 rounded-full bg-red-500 text-white text-[10px] leading-4 text-center"></span>
                    </button>
                @endforeach
            </div>
        </div>

        {{-- Lista --}}
        <div class="bg-white rounded-xl border border-gray-200 divide-y divide-gray-100">
            <template x-if="cargando">
                <div class="p-10 text-center text-gray-400"><i class="fas fa-spinner fa-spin text-2xl"></i></div>
            </template>
            <template x-if="!cargando && lista.length === 0">
                <div class="p-12 text-center text-gray-400">
                    <i class="fas fa-bell-slash text-4xl mb-3"></i>
                    <p>No hay notificaciones con estos filtros</p>
                </div>
            </template>
            <template x-for="n in lista" :key="n.id">
                <div class="flex gap-3 p-4 hover:bg-gray-50 group" :class="n.read ? '' : 'bg-blue-50/40'">
                    <div class="w-10 h-10 rounded-full flex items-center justify-center flex-shrink-0" :class="estilo(n.type).fondo">
                        <i class="fas" :class="estilo(n.type).icono"></i>
                    </div>
                    <div class="flex-1 min-w-0 cursor-pointer" @click="abrir(n)">
                        <div class="flex items-start gap-2">
                            <p class="text-sm text-gray-900 flex-1" :class="n.read ? '' : 'font-semibold'" x-text="n.title"></p>
                            <span x-show="!n.read" class="w-2 h-2 mt-1.5 rounded-full bg-blue-600 flex-shrink-0"></span>
                        </div>
                        <p class="text-sm text-gray-600 mt-0.5 break-words" x-text="n.message"></p>
                        <div class="flex flex-wrap items-center gap-2 mt-1.5 text-xs text-gray-400">
                            <span x-text="fecha(n.timestamp)"></span>
                            <span x-show="n.modulo_nombre" class="px-2 py-0.5 rounded-full bg-gray-100 text-gray-600" x-text="n.modulo_nombre"></span>
                            <span x-show="n.prioridad === 'alta'" class="px-2 py-0.5 rounded-full bg-red-100 text-red-700">Prioridad alta</span>
                            <span x-show="n.url" class="text-blue-700"><i class="fas fa-arrow-right mr-0.5"></i> Abrir</span>
                        </div>
                    </div>
                    <div class="flex flex-col gap-1 opacity-60 group-hover:opacity-100">
                        <button x-show="!n.read" @click="leer(n)" title="Marcar como leída"
                                class="w-8 h-8 rounded-lg hover:bg-gray-200 text-gray-500"><i class="fas fa-check"></i></button>
                        <button @click="borrar(n)" title="Eliminar"
                                class="w-8 h-8 rounded-lg hover:bg-red-100 text-gray-400 hover:text-red-600"><i class="fas fa-trash-alt"></i></button>
                    </div>
                </div>
            </template>
        </div>

        <div class="flex items-center justify-between mt-4 text-sm" x-show="ultima > 1">
            <button @click="pagina--; cargar()" :disabled="pagina <= 1"
                    class="px-3 py-1.5 rounded-lg border border-gray-300 bg-white disabled:opacity-40"><i class="fas fa-chevron-left mr-1"></i> Anterior</button>
            <span class="text-gray-500">Página <span x-text="pagina"></span> de <span x-text="ultima"></span></span>
            <button @click="pagina++; cargar()" :disabled="pagina >= ultima"
                    class="px-3 py-1.5 rounded-lg border border-gray-300 bg-white disabled:opacity-40">Siguiente <i class="fas fa-chevron-right ml-1"></i></button>
        </div>
    </main>
</div>

<script>
function historialNotificaciones() {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
    const pedir = (url, metodo = 'GET') => fetch(url, {
        method: metodo, credentials: 'same-origin',
        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' },
    }).then(r => r.json());

    return {
        lista: [], unread: 0, total: 0, porModulo: {}, pagina: 1, ultima: 1,
        estado: new URLSearchParams(location.search).get('estado') || 'todas', modulo: '', q: '', cargando: true,

        async cargar() {
            this.cargando = true;
            const p = new URLSearchParams({ page: this.pagina, per_page: 25, estado: this.estado });
            if (this.modulo) p.set('modulo', this.modulo);
            if (this.q) p.set('q', this.q);
            try {
                const d = await pedir('/api/notifications?' + p);
                this.lista = d.notifications || [];
                this.unread = d.unread || 0;
                this.total = d.total || 0;
                this.porModulo = d.unread_por_modulo || {};
                this.ultima = d.last_page || 1;
            } finally { this.cargando = false; }
        },
        async leer(n) {
            await pedir(`/api/notifications/${n.id}/read`, 'POST');
            n.read = true; this.unread = Math.max(0, this.unread - 1);
            window.dispatchEvent(new CustomEvent('notificaciones-cambiaron'));
        },
        async abrir(n) {
            if (!n.read) await this.leer(n);
            if (n.url) window.location.href = n.url;
        },
        async borrar(n) {
            await pedir(`/api/notifications/${n.id}`, 'DELETE');
            this.cargar();
            window.dispatchEvent(new CustomEvent('notificaciones-cambiaron'));
        },
        async marcarTodas() {
            const p = this.modulo ? '?modulo=' + this.modulo : '';
            await pedir('/api/notifications/mark-all-read' + p, 'POST');
            this.cargar();
            window.dispatchEvent(new CustomEvent('notificaciones-cambiaron'));
        },
        async borrarLeidas() {
            if (!confirm('¿Borrar todas las notificaciones ya leídas?')) return;
            await pedir('/api/notifications/clear-all', 'DELETE');
            this.pagina = 1; this.cargar();
        },
        estilo(t) {
            return {
                success: { fondo: 'bg-green-100 text-green-600', icono: 'fa-check-circle' },
                warning: { fondo: 'bg-amber-100 text-amber-600', icono: 'fa-exclamation-triangle' },
                danger: { fondo: 'bg-red-100 text-red-600', icono: 'fa-exclamation-circle' },
                error: { fondo: 'bg-red-100 text-red-600', icono: 'fa-exclamation-circle' },
            }[t] || { fondo: 'bg-blue-100 text-blue-600', icono: 'fa-info-circle' };
        },
        fecha(iso) {
            const d = new Date(iso), s = (Date.now() - d) / 1000;
            if (s < 60) return 'Hace un momento';
            if (s < 3600) return `Hace ${Math.floor(s / 60)} min`;
            if (s < 86400) return `Hace ${Math.floor(s / 3600)} h`;
            return d.toLocaleString('es-MX', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });
        },
    };
}
</script>
@endsection
