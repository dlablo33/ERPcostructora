{{-- Presupuestos de obra con precios unitarios (propuestas económicas) --}}
@extends('layouts.navigation')

@section('content')
@include('proyectos.contratistas.partials.erp-ui')
<div class="erp-ui min-h-screen bg-gray-50 text-gray-800" x-data="puLista({{ $licitacionId ?? 'null' }})" x-init="cargar()">
    <section class="content container-fluid py-3">
        <div class="card mt-2">
            <div class="card-header erp-head">
                <h2><i class="fas fa-calculator"></i> Precios unitarios</h2>
                <div class="erp-sub">Presupuestos de obra: insumos, análisis de precio unitario, sobrecosto, explosión de insumos y programa</div>
            </div>
            <div class="card-body p-4">
                <div class="erp-toolbar">
                    <a href="{{ route('proyectos.activas') }}" class="erp-btn b-gris"><i class="fas fa-arrow-left"></i> Licitaciones</a>
                    <select x-model="filtro" @change="cargar()">
                        <option value="">Todas las licitaciones</option>
                        @foreach ($licitaciones as $l)<option value="{{ $l->id }}">{{ $l->no_licitacion }} — {{ \Illuminate\Support\Str::limit($l->nombre, 60) }}</option>@endforeach
                    </select>
                    <button class="erp-btn ml-auto" @click="nuevo()"><i class="fas fa-plus"></i> Nuevo presupuesto</button>
                </div>
                <div class="overflow-x-auto">
                    <table>
                        <thead><tr><th>Presupuesto</th><th>Licitación</th><th class="text-right">Conceptos</th><th class="text-right">Importe</th><th>Estatus</th><th>Actualizado</th><th></th></tr></thead>
                        <tbody>
                            <template x-for="p in lista" :key="p.id">
                                <tr>
                                    <td><a :href="'/proyectos/precios-unitarios/' + p.id" class="font-semibold text-blue-700" x-text="p.nombre"></a></td>
                                    <td><span x-text="p.no_licitacion || '—'"></span> <span class="text-xs text-gray-500" x-text="p.licitacion_nombre || ''"></span></td>
                                    <td class="text-right" x-text="p.conceptos"></td>
                                    <td class="text-right font-semibold" x-text="money(p.total)"></td>
                                    <td><span class="erp-badge" :class="{ borrador: 'bg-gray-200 text-gray-700', revision: 'bg-amber-100 text-amber-800', cerrado: 'bg-green-100 text-green-800' }[p.estatus]" x-text="p.estatus"></span></td>
                                    <td class="text-xs" x-text="fecha(p.updated_at)"></td>
                                    <td class="whitespace-nowrap text-right">
                                        <a class="erp-ico" :href="'/proyectos/precios-unitarios/' + p.id" title="Abrir"><i class="fas fa-folder-open"></i></a>
                                        <button class="erp-ico b-rojo" title="Eliminar" @click="eliminar(p)"><i class="fas fa-trash"></i></button>
                                    </td>
                                </tr>
                            </template>
                            <tr x-show="!cargando && !lista.length"><td colspan="7" class="py-6 text-center text-gray-500">Sin presupuestos. Crea uno para armar la propuesta económica de una licitación.</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </section>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
function puLista(licitacion) {
    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
    const licitaciones = @json($licitaciones->map(fn ($l) => ['id' => $l->id, 't' => $l->no_licitacion . ' — ' . \Illuminate\Support\Str::limit($l->nombre, 60)]));
    return {
        lista: [], cargando: true, filtro: licitacion ? String(licitacion) : '',
        money(v) { return '$' + (Number(v) || 0).toLocaleString('es-MX', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); },
        fecha(v) { return v ? new Date(v).toLocaleDateString('es-MX') : ''; },
        async api(method, url, body) {
            const r = await fetch(url, { method, headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token }, body: body ? JSON.stringify(body) : undefined });
            let j = {}; try { j = await r.json(); } catch (e) { }
            if (!r.ok || j.success === false) throw new Error(j.errors ? Object.values(j.errors).flat().join('\n') : (j.message || 'Error ' + r.status));
            return j;
        },
        async cargar() {
            try { this.lista = (await this.api('GET', '/proyectos/precios-unitarios/lista' + (this.filtro ? '?licitacion=' + this.filtro : ''))).data; }
            catch (e) { Swal.fire({ icon: 'error', title: 'No se pudo', text: e.message }); }
            this.cargando = false;
        },
        async nuevo() {
            const opts = licitaciones.map(l => `<option value="${l.id}" ${String(l.id) === this.filtro ? 'selected' : ''}>${l.t.replace(/</g, '&lt;')}</option>`).join('');
            const copias = this.lista.map(p => `<option value="${p.id}">${p.nombre.replace(/</g, '&lt;')}</option>`).join('');
            const r = await Swal.fire({
                title: 'Nuevo presupuesto', confirmButtonText: 'Crear', showCancelButton: true, cancelButtonText: 'Cancelar', confirmButtonColor: '#083CAE',
                html: `<input id="pu-nombre" class="swal2-input" placeholder="Nombre" maxlength="255">
                       <select id="pu-lic" class="swal2-select" style="display:flex;width:80%;margin:12px auto"><option value="">Sin licitación</option>${opts}</select>
                       <select id="pu-copia" class="swal2-select" style="display:flex;width:80%;margin:12px auto"><option value="">Empezar en blanco</option>${copias ? '<optgroup label="Copiar insumos y factores de">' + copias + '</optgroup>' : ''}</select>`,
                preConfirm: () => {
                    const nombre = document.getElementById('pu-nombre').value.trim();
                    if (!nombre) { Swal.showValidationMessage('Escribe un nombre'); return false; }
                    return { nombre, licitacion_id: document.getElementById('pu-lic').value || null, copiar_de: document.getElementById('pu-copia').value || null };
                },
            });
            if (!r.isConfirmed) return;
            try { const j = await this.api('POST', '/proyectos/precios-unitarios', r.value); location.href = '/proyectos/precios-unitarios/' + j.id; }
            catch (e) { Swal.fire({ icon: 'error', title: 'No se pudo', text: e.message }); }
        },
        async eliminar(p) {
            const r = await Swal.fire({ icon: 'warning', title: '¿Eliminar el presupuesto?', text: p.nombre, showCancelButton: true, confirmButtonText: 'Eliminar', cancelButtonText: 'No', confirmButtonColor: '#dc3545' });
            if (!r.isConfirmed) return;
            try { await this.api('DELETE', '/proyectos/precios-unitarios/' + p.id); this.cargar(); }
            catch (e) { Swal.fire({ icon: 'error', title: 'No se pudo', text: e.message }); }
        },
    };
}
</script>
@endsection
