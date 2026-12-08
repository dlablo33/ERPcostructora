{{-- Contratos de obra con la dependencia (cliente) --}}
@extends('layouts.navigation')

@section('content')
@include('proyectos.contratistas.partials.erp-ui')
<div class="erp-ui min-h-screen bg-gray-50 text-gray-800" x-data="coLista({{ $proyectoId ?? 'null' }})" x-init="cargar()">
    <section class="content container-fluid py-3">
        <div class="card mt-2">
            <div class="card-header erp-head">
                <h2><i class="fas fa-landmark"></i> Contratos con la dependencia</h2>
                <div class="erp-sub">Contrato de obra pública: catálogo, anticipo, estimaciones, convenios, ajuste de costos, CFDI y finiquito</div>
            </div>
            <div class="card-body p-4">
                <div class="erp-toolbar">
                    <a href="{{ route('proyectos.activas') }}" class="erp-btn b-gris"><i class="fas fa-arrow-left"></i> Licitaciones</a>
                    <input type="search" x-model="q" placeholder="Buscar contrato, proyecto o dependencia" class="rounded border-gray-300 text-sm" style="min-width:280px">
                    <button class="erp-btn ml-auto" @click="nuevo()"><i class="fas fa-plus"></i> Nuevo contrato</button>
                </div>
                <div class="overflow-x-auto">
                    <table>
                        <thead><tr><th>Contrato</th><th>Proyecto</th><th>Dependencia</th><th>Plazo</th><th class="text-right">Monto vigente</th><th class="text-right">Avance</th><th class="text-right">Por cobrar</th><th>Estatus</th><th></th></tr></thead>
                        <tbody>
                            <template x-for="c in filtrados()" :key="c.id">
                                <tr>
                                    <td>
                                        <a :href="'/proyectos/contratos-obra/' + c.id" class="font-semibold text-blue-700" x-text="c.numero_contrato || c.folio"></a>
                                        <div class="text-xs text-gray-500"><span x-text="c.folio"></span><span x-show="c.no_licitacion" x-text="' · ' + c.no_licitacion"></span></div>
                                    </td>
                                    <td><span x-text="c.proyecto"></span> <span class="text-xs text-gray-500" x-text="c.proyecto_codigo"></span></td>
                                    <td x-text="c.cliente || '—'"></td>
                                    <td class="whitespace-nowrap text-xs" x-text="fecha(c.fecha_inicio) + ' – ' + fecha(c.fecha_fin)"></td>
                                    <td class="text-right font-semibold" x-text="money(c.monto)"></td>
                                    <td class="text-right" x-text="Number(c.avance).toFixed(2) + '%'"></td>
                                    <td class="text-right">
                                        <span x-text="money(c.por_cobrar)"></span>
                                        <div x-show="c.vencido > 0" class="text-xs font-semibold text-red-600" x-text="money(c.vencido) + ' vencido'"></div>
                                    </td>
                                    <td><span class="erp-badge" :class="badge(c.estatus)" x-text="c.estatus"></span></td>
                                    <td class="text-right"><a class="erp-ico" :href="'/proyectos/contratos-obra/' + c.id" title="Abrir"><i class="fas fa-folder-open"></i></a></td>
                                </tr>
                            </template>
                            <tr x-show="!cargando && !filtrados().length"><td colspan="9" class="py-6 text-center text-gray-500">Sin contratos. Crea uno a partir del proyecto que se ganó en la licitación.</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </section>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<style>.swal2-container { z-index: 10100 !important; }</style>
<script>
function coLista(proyecto) {
    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
    const proyectos = @json($proyectos);
    return {
        lista: [], cargando: true, q: '',
        money(v) { return '$' + (Number(v) || 0).toLocaleString('es-MX', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); },
        fecha(v) { if (!v) return '—'; const [y, m, d] = String(v).slice(0, 10).split('-'); return `${d}/${m}/${y}`; },
        badge(s) { return { borrador: 'bg-gray-200 text-gray-700', vigente: 'bg-blue-100 text-blue-800', terminado: 'bg-amber-100 text-amber-800', finiquitado: 'bg-green-100 text-green-800', cancelado: 'bg-red-100 text-red-700' }[s]; },
        filtrados() {
            const q = this.q.trim().toLowerCase();
            return q ? this.lista.filter(c => [c.folio, c.numero_contrato, c.proyecto, c.cliente, c.no_licitacion].join(' ').toLowerCase().includes(q)) : this.lista;
        },
        async api(method, url, body) {
            const r = await fetch(url, { method, headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token }, body: body ? JSON.stringify(body) : undefined });
            let j = {}; try { j = await r.json(); } catch (e) { }
            if (!r.ok || j.success === false) throw new Error(j.message || 'Error ' + r.status);
            return j;
        },
        async cargar() {
            try { this.lista = (await this.api('GET', '/proyectos/contratos-obra/lista')).data; }
            catch (e) { Swal.fire({ icon: 'error', title: 'No se pudo', text: e.message }); }
            this.cargando = false;
            if (proyecto) this.nuevo();
        },
        async nuevo() {
            if (!proyectos.length) { Swal.fire({ icon: 'info', title: 'Sin proyectos disponibles', text: 'Todos los proyectos ya tienen contrato con la dependencia.' }); return; }
            const opts = proyectos.map(p => `<option value="${p.id}" ${p.id === proyecto ? 'selected' : ''}>${(p.codigo + ' — ' + p.nombre).replace(/</g, '&lt;')}</option>`).join('');
            proyecto = null;
            const r = await Swal.fire({
                title: 'Nuevo contrato con la dependencia', confirmButtonText: 'Crear', showCancelButton: true, cancelButtonText: 'Cancelar', confirmButtonColor: '#083CAE',
                html: `<p style="font-size:13px;color:#555">Se toman de la licitación ganada y del proyecto: dependencia, objeto, fechas, anticipo, garantías y el catálogo a precio de venta.</p>
                       <select id="co-proy" class="swal2-select" style="display:flex;width:90%;margin:12px auto">${opts}</select>`,
                preConfirm: () => ({ proyecto_id: document.getElementById('co-proy').value }),
            });
            if (!r.isConfirmed) return;
            try { const j = await this.api('POST', '/proyectos/contratos-obra', r.value); location.href = '/proyectos/contratos-obra/' + j.id; }
            catch (e) { Swal.fire({ icon: 'error', title: 'No se pudo', text: e.message }); }
        },
    };
}
</script>
@endsection
