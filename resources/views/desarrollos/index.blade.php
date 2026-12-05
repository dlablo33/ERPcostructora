@extends('layouts.navigation')
@section('title', 'Desarrollos')

@section('content')
<style>[x-cloak]{display:none!important}</style>
<div class="min-h-screen bg-gray-50 text-gray-800 pt-2" x-data="desarrollos(@js($desarrollos), @js($estatus))">
    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-5">
        <div class="flex flex-col md:flex-row md:items-end md:justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold text-gray-900"><i class="fas fa-city text-[#083CAE] mr-1"></i> Desarrollos</h1>
                <p class="text-sm text-gray-500">Fraccionamientos propios: terreno y trámites, lotes y prototipos, avance de obra por vivienda, costos y ventas.</p>
            </div>
            <div class="flex gap-2">
                <a href="{{ route('inmobiliaria.ventas.index') }}" class="px-3 py-2 text-sm rounded-lg border border-gray-300 bg-white hover:bg-gray-50"><i class="fas fa-file-signature mr-1"></i> Ventas</a>
                <a href="{{ route('proyectos.create') }}" class="px-4 py-2 text-sm rounded-lg bg-[#083CAE] text-white hover:bg-blue-800 font-semibold"><i class="fas fa-plus mr-1"></i> Nuevo desarrollo</a>
            </div>
        </div>

        <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-3">
            <div class="bg-white rounded-xl border border-gray-200 p-4"><div class="text-xs text-gray-500">Desarrollos</div><div class="text-2xl font-bold" x-text="lista.length"></div></div>
            <div class="bg-white rounded-xl border border-gray-200 p-4"><div class="text-xs text-gray-500">Lotes</div><div class="text-2xl font-bold" x-text="suma('lotes')"></div>
                <div class="text-xs text-gray-400" x-text="suma('casas') + ' con vivienda'"></div></div>
            <div class="bg-white rounded-xl border border-gray-200 p-4"><div class="text-xs text-gray-500">Viviendas en obra</div><div class="text-2xl font-bold text-amber-600" x-text="suma('en_obra')"></div></div>
            <div class="bg-white rounded-xl border border-gray-200 p-4"><div class="text-xs text-gray-500">Vendidos</div><div class="text-2xl font-bold text-blue-600" x-text="suma('vendidos')"></div>
                <div class="text-xs text-gray-400" x-text="dinero(suma('ventas')) + ' en ventas activas'"></div></div>
        </div>

        <div x-show="!lista.length" class="bg-white rounded-xl border border-dashed border-gray-300 p-10 text-center text-gray-500">
            <i class="fas fa-city text-4xl text-gray-300 mb-3"></i>
            <div>No hay proyectos de desarrollo propio. Da de alta un proyecto con modalidad <b>Desarrollo propio</b> para empezar.</div>
        </div>

        <div class="grid md:grid-cols-2 gap-4">
            <template x-for="d in lista" :key="d.id">
                <a :href="d.url" class="block bg-white rounded-xl border border-gray-200 p-5 hover:shadow-md hover:border-blue-300 transition">
                    <div class="flex justify-between items-start gap-2">
                        <div>
                            <div class="font-semibold text-lg text-gray-900" x-text="d.nombre"></div>
                            <div class="text-xs text-gray-500"><span x-text="d.codigo"></span><span x-show="d.ubicacion" x-text="' · ' + d.ubicacion"></span></div>
                        </div>
                        <span x-show="!d.configurado" class="text-xs px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 whitespace-nowrap">Falta el terreno</span>
                        <span x-show="d.tramites_vencidos" class="text-xs px-2 py-0.5 rounded-full bg-red-100 text-red-700 whitespace-nowrap" x-text="d.tramites_vencidos + ' trámite(s) vencido(s)'"></span>
                    </div>
                    {{-- Barra de estatus de los lotes --}}
                    <div class="flex h-3 rounded-full overflow-hidden bg-gray-100 mt-4" x-show="d.lotes">
                        <template x-for="(e, k) in estatus" :key="k">
                            <div :style="'background:' + e.color + ';width:' + ((d.por_estatus[k] || 0) / d.lotes * 100) + '%'" :title="e.nombre + ': ' + (d.por_estatus[k] || 0)"></div>
                        </template>
                    </div>
                    <div class="flex flex-wrap gap-x-3 gap-y-1 mt-2 text-[11px] text-gray-500">
                        <template x-for="(e, k) in estatus" :key="k">
                            <span x-show="d.por_estatus[k]" class="flex items-center gap-1"><span class="w-2 h-2 rounded-full" :style="'background:' + e.color"></span><span x-text="e.nombre + ' ' + d.por_estatus[k]"></span></span>
                        </template>
                    </div>
                    <div class="grid grid-cols-4 gap-2 mt-4 text-center text-sm">
                        <div><div class="text-xs text-gray-500">Lotes</div><div class="font-semibold" x-text="d.lotes"></div></div>
                        <div><div class="text-xs text-gray-500">Avance obra</div><div class="font-semibold" x-text="d.avance === null ? '—' : d.avance + '%'"></div></div>
                        <div><div class="text-xs text-gray-500">Invertido</div><div class="font-semibold" x-text="corto(d.invertido)"></div></div>
                        <div><div class="text-xs text-gray-500">Trámites</div><div class="font-semibold" x-text="d.tramites ? d.tramites_ok + '/' + d.tramites : '—'"></div></div>
                    </div>
                </a>
            </template>
        </div>
    </main>
</div>
<script>
function desarrollos(lista, estatus) {
    const fmt = new Intl.NumberFormat('es-MX', { style: 'currency', currency: 'MXN', maximumFractionDigits: 0 });
    return {
        lista, estatus,
        suma(k) { return this.lista.reduce((s, d) => s + (+d[k] || 0), 0); },
        dinero(v) { return fmt.format(+v || 0); },
        corto(v) { v = +v || 0; return v >= 1e6 ? '$' + (v / 1e6).toFixed(1) + ' M' : v >= 1e3 ? '$' + Math.round(v / 1e3) + ' mil' : fmt.format(v); },
    };
}
</script>
@endsection
