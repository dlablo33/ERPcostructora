@extends('layouts.navigation')
@section('title', 'Giro de la empresa')

@section('content')
<div class="min-h-screen bg-gray-50 text-gray-800 pt-2" x-data="giroEmpresa(@js($activos))">
    <main class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-5">
        <div>
            <a href="{{ route('config.index') }}" class="text-sm text-blue-700 hover:underline"><i class="fas fa-arrow-left mr-1"></i> Configuración</a>
            <h1 class="text-2xl font-bold text-gray-900 mt-1">Giro de la empresa</h1>
            <p class="text-sm text-gray-500 mt-1 max-w-3xl">
                Elige los negocios que maneja la empresa. Puedes activar varios: una constructora que también desarrolla o compra remates
                usa los mismos proyectos, compras, almacén, tesorería y contabilidad, y cada proyecto indica su <b>modalidad</b>
                para separar resultados.
            </p>
        </div>

        <div class="grid md:grid-cols-2 xl:grid-cols-4 gap-4">
            @foreach($giros as $clave => $g)
                @php $m = $g['modalidad'] ? $modalidades[$g['modalidad']] : ['nombre' => null, 'color' => '#0f766e']; @endphp
                <label class="block bg-white rounded-xl border-2 p-5 cursor-pointer transition"
                       :class="seleccion.includes('{{ $clave }}') ? 'border-blue-700 shadow-md' : 'border-gray-200 opacity-80'">
                    <div class="flex items-start justify-between">
                        <i class="fas {{ $g['icono'] }} text-3xl" style="color: {{ $m['color'] }}"></i>
                        <input type="checkbox" value="{{ $clave }}" x-model="seleccion" class="h-5 w-5 rounded text-blue-700">
                    </div>
                    <div class="mt-3 font-semibold text-gray-900">{{ $g['nombre'] }}</div>
                    <p class="text-sm text-gray-500 mt-1">{{ $g['descripcion'] }}</p>
                    @if($g['modalidad'])
                        <p class="text-xs text-gray-400 mt-3">Modalidad de proyecto: <b>{{ $m['nombre'] }}</b>
                            · {{ $porModalidad[$g['modalidad']] ?? 0 }} proyecto(s)</p>
                    @else
                        <p class="text-xs text-gray-400 mt-3">Sin modalidad de proyecto: renta los inmuebles existentes
                            · {{ $enRenta }} inmueble(s) para renta</p>
                    @endif
                </label>
            @endforeach
        </div>

        <div class="bg-white rounded-xl border border-gray-200 p-5 text-sm text-gray-600 space-y-2">
            <div class="font-semibold text-gray-800">Qué cambia al activar un giro inmobiliario</div>
            <ul class="list-disc ml-5 space-y-1">
                <li>En el alta de proyecto aparece la <b>modalidad</b>. Un proyecto propio (desarrollo o remate) no exige cliente ni contrato: el cliente es la propia empresa y los compradores se registran por inmueble.</li>
                <li>Se usan las unidades de negocio <b>Desarrollos inmobiliarios</b> y <b>Remates</b> para separar el estado de resultados.</li>
                <li>La cartera de proyectos se puede filtrar por modalidad.</li>
                <li>Los módulos inmobiliarios (inmuebles, ventas y cobranza a compradores) se irán habilitando para estos giros.</li>
                <li>Con <b>Arrendamiento</b>, cada inmueble indica su destino (venta, renta o ambos) y su uso para el IVA de la renta, y aparecen los estatus <b>Disponible para renta</b> y <b>Rentado</b>. Un remate se puede mover a la etapa <b>En renta</b>.</li>
            </ul>
            <p class="text-xs text-gray-400">No se puede desactivar un giro que ya tiene proyectos de su modalidad, ni Arrendamiento si hay inmuebles rentados.</p>
        </div>

        <div class="flex justify-end">
            <button @click="guardar()" :disabled="guardando || !seleccion.length"
                    class="px-5 py-2 rounded-lg bg-[#083CAE] text-white font-semibold hover:bg-blue-800 disabled:opacity-60">
                <i class="fas" :class="guardando ? 'fa-spinner fa-spin' : 'fa-save'"></i> Guardar
            </button>
        </div>
    </main>
</div>

<script>
function giroEmpresa(activos) {
    return {
        seleccion: [...activos], guardando: false,
        async guardar() {
            this.guardando = true;
            const r = await fetch(@json(route('config.giro.update')), {
                method: 'PUT', credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content },
                body: JSON.stringify({ giros: this.seleccion }),
            });
            const data = await r.json().catch(() => ({}));
            this.guardando = false;
            const msg = data.message || (data.errors ? Object.values(data.errors).flat().join(' ') : 'Error al guardar');
            this.aviso(msg, r.ok ? 'bg-green-600' : 'bg-red-600');
            if (r.ok) this.seleccion = data.activos;
        },
        aviso(texto, clase) {
            const t = document.createElement('div');
            t.className = 'fixed top-20 right-4 z-[99999] px-4 py-3 rounded-lg shadow-lg text-white text-sm ' + clase;
            t.textContent = texto;
            document.body.appendChild(t);
            setTimeout(() => t.remove(), 3500);
        },
    };
}
</script>
@endsection
