{{-- Desempeño del contratista: indicadores objetivos de la operación y evaluaciones del residente --}}
@extends('layouts.navigation')

@section('content')
@include('proyectos.contratistas.partials.erp-ui')
<div class="erp-ui min-h-screen bg-gray-50 text-gray-800" x-data="desempenoApp({{ $contratista->id }})" x-init="cargar()">
    <section class="content container-fluid py-3">
        <div class="card mt-2">
            <div class="card-header erp-head">
                <h2><i class="fas fa-star-half-alt"></i> Desempeño · {{ $contratista->nombre_comercial }}</h2>
                <div class="erp-sub">{{ $contratista->codigo }} @if($contratista->especialidad) · {{ $contratista->especialidad }} @endif</div>
            </div>

            <div class="card-body p-4">
                <div class="erp-toolbar">
                    <a href="{{ route('proyectos.contratistas.index') }}" class="erp-btn b-gris"><i class="fas fa-arrow-left"></i> Contratistas</a>
                    <a href="{{ route('proyectos.contratistas.cumplimiento', $contratista->id) }}" class="erp-btn b-morado"><i class="fas fa-user-shield"></i> Cumplimiento</a>
                    <a href="{{ route('proyectos.contratistas.estado-cuenta', $contratista->id) }}" class="erp-btn b-info"><i class="fas fa-file-invoice-dollar"></i> Estado de cuenta</a>
                    <div class="ml-auto erp-kpi flex items-center gap-3" style="text-align:left; padding:6px 18px" :class="kpiCal(d.contratista?.calificacion)">
                        <div class="k-valor" style="font-size:30px" x-text="d.evaluaciones?.length ? num(d.contratista?.calificacion, 1) : '—'"></div>
                        <div><div class="k-label" style="margin:0"><i class="fas fa-star"></i> Calificación</div><div class="k-nota" x-text="(d.evaluaciones?.length || 0) + ' evaluación(es)'"></div></div>
                    </div>
                </div>
                <div x-show="cargando" class="py-10 text-center text-gray-500"><i class="fas fa-spinner fa-spin"></i> Cargando…</div>
                <div x-show="!cargando">
                    <h4 class="erp-h4"><i class="fas fa-chart-line"></i> Indicadores de la operación <span class="text-xs font-normal text-gray-500">(contratos vigentes y terminados)</span></h4>
                    <div class="erp-kpis">
                        <template x-for="k in tarjetas(d.indicadores || {})" :key="k[0]">
                            <div class="erp-kpi" :class="k[2] && 'c-rojo'">
                                <div class="k-label" x-text="k[0]"></div>
                                <div class="k-valor" style="font-size:22px" x-text="k[1]"></div>
                            </div>
                        </template>
                    </div>

                    <div x-show="d.contratos?.length > 1" class="mb-6">
                        <h4 class="erp-h4"><i class="fas fa-file-contract"></i> Por contrato</h4>
                        <div class="overflow-x-auto">
                        <table class="w-full text-xs">
                            <thead><tr><th class="p-2 text-left">Contrato</th><th class="p-2">Estatus</th><th class="p-2 text-right">Monto</th><th class="p-2">Días de atraso</th><th class="p-2 text-right">Penas</th><th class="p-2">Estim. regresadas</th><th class="p-2">OT a tiempo</th><th class="p-2">Retrabajos</th><th class="p-2">Incidencias</th></tr></thead>
                            <tbody>
                                <template x-for="c in d.contratos" :key="c.id">
                                    <tr class="border-b">
                                        <td class="p-2"><a :href="'/proyectos/contratistas/asignaciones/' + c.asignacion_id + '/contrato'" class="font-bold text-blue-700" x-text="c.folio"></a> <span class="text-gray-500" x-text="c.proyecto"></span></td>
                                        <td class="p-2 text-center uppercase" x-text="c.estatus"></td>
                                        <td class="p-2 text-right" x-text="money(c.indicadores.monto_contratado)"></td>
                                        <td class="p-2 text-center" :class="c.indicadores.dias_atraso ? 'font-bold text-red-700' : ''" x-text="c.indicadores.dias_atraso"></td>
                                        <td class="p-2 text-right" x-text="money(c.indicadores.penas)"></td>
                                        <td class="p-2 text-center" x-text="c.indicadores.estimaciones_con_rechazo + ' / ' + c.indicadores.estimaciones"></td>
                                        <td class="p-2 text-center" x-text="c.indicadores.ot_con_plazo ? c.indicadores.ot_a_tiempo + ' / ' + c.indicadores.ot_con_plazo : '—'"></td>
                                        <td class="p-2 text-center" x-text="c.indicadores.ot_regresos"></td>
                                        <td class="p-2 text-center" x-text="c.indicadores.incidencias"></td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-6 lg:grid-cols-5">
                        <div class="lg:col-span-2">
                            <div class="erp-panel">
                                <h4 class="erp-h4"><i class="fas fa-clipboard-check"></i> Nueva evaluación</h4>
                                <div class="mb-3 grid grid-cols-2 gap-3">
                                    <div><label class="text-xs font-semibold text-gray-600">Contrato</label>
                                        <select x-model="f.subcontrato_id" @change="sugerir()" class="w-full rounded border-gray-300 text-sm">
                                            <option value="">General (todos)</option>
                                            <template x-for="c in d.contratos" :key="c.id"><option :value="c.id" x-text="c.folio"></option></template>
                                        </select></div>
                                    <div><label class="text-xs font-semibold text-gray-600">Fecha</label><input type="date" x-model="f.fecha_evaluacion" class="w-full rounded border-gray-300 text-sm"></div>
                                </div>
                                <template x-for="(nombre, k) in d.criterios" :key="k">
                                    <div class="mb-2">
                                        <div class="flex items-center justify-between text-sm"><span x-text="nombre"></span>
                                            <span><b x-text="num(f[k], 1)"></b> <span class="text-[10px] text-gray-400" x-text="'sugerido ' + num(sugerido()[k], 1)"></span></span></div>
                                        <input type="range" min="0" max="10" step="0.5" x-model.number="f[k]" class="w-full">
                                    </div>
                                </template>
                                <div class="mb-2 text-right text-sm">Promedio: <b x-text="num(promedio(), 2)"></b></div>
                                <div class="mb-2"><label class="text-xs font-semibold text-gray-600">Fortalezas</label><textarea x-model="f.fortalezas" rows="2" class="w-full rounded border-gray-300 text-sm"></textarea></div>
                                <div class="mb-2"><label class="text-xs font-semibold text-gray-600">Áreas de mejora</label><textarea x-model="f.areas_mejora" rows="2" class="w-full rounded border-gray-300 text-sm"></textarea></div>
                                <div class="mb-2"><label class="text-xs font-semibold text-gray-600">Comentarios</label><textarea x-model="f.comentarios" rows="2" class="w-full rounded border-gray-300 text-sm"></textarea></div>
                                <label class="mb-3 flex items-center gap-2 text-sm"><input type="checkbox" x-model="f.recomendable"> Lo volvería a contratar</label>
                                <button @click="guardar()" class="erp-btn w-full justify-center"><i class="fas fa-save"></i> Registrar evaluación</button>
                                <p class="mt-2 text-[11px] text-gray-500">Los valores sugeridos salen de los indicadores (atrasos, OT a tiempo, estimaciones regresadas, retrabajos, incidencias y cumplimiento). Tú decides la calificación.</p>
                            </div>
                        </div>
                        <div class="lg:col-span-3">
                            <h4 class="erp-h4"><i class="fas fa-history"></i> Historial</h4>
                            <template x-for="e in d.evaluaciones" :key="e.id">
                                <div class="erp-panel text-sm" style="margin-bottom:10px">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <div><b class="text-lg" :class="claseCal(e.promedio, true)" x-text="num(e.promedio, 2)"></b>
                                            <span class="ml-2 text-gray-600" x-text="fecha(e.fecha_evaluacion) + ' · ' + (e.evaluador || '—') + (e.contrato ? ' · ' + e.contrato : ' · general')"></span>
                                            <span x-show="!e.recomendable" class="erp-badge ml-1 bg-red-100 text-red-700">No recomendable</span></div>
                                        <button x-show="e.puede_borrar" @click="borrar(e)" class="erp-ico b-rojo" title="Eliminar"><i class="fas fa-trash"></i></button>
                                    </div>
                                    <div class="mt-1 flex flex-wrap gap-3 text-xs text-gray-600">
                                        <template x-for="(nombre, k) in d.criterios" :key="k"><span x-text="nombre + ': ' + num(e[k], 1)"></span></template>
                                    </div>
                                    <div x-show="e.fortalezas" class="mt-1 text-xs"><b>Fortalezas:</b> <span x-text="e.fortalezas"></span></div>
                                    <div x-show="e.areas_mejora" class="text-xs"><b>Mejorar:</b> <span x-text="e.areas_mejora"></span></div>
                                    <div x-show="e.comentarios" class="text-xs text-gray-600" x-text="e.comentarios"></div>
                                    <div x-show="e.indicadores" class="mt-1 text-[10px] text-gray-400" x-text="e.indicadores ? 'Al evaluar: ' + e.indicadores.dias_atraso + ' días de atraso · OT a tiempo ' + e.indicadores.ot_a_tiempo + '/' + e.indicadores.ot_con_plazo + ' · ' + e.indicadores.incidencias + ' incidencias · cumplimiento ' + e.indicadores.cumplimiento : ''"></div>
                                </div>
                            </template>
                            <div x-show="!d.evaluaciones?.length" class="py-6 text-center text-sm text-gray-500">Sin evaluaciones.</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
function desempenoApp(id) {
    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
    const hoy = () => new Date().toISOString().slice(0, 10);
    return {
        id, cargando: true, d: {}, f: {},
        money(v) { return '$' + (Number(v) || 0).toLocaleString('es-MX', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); },
        num(v, dec = 2) { return (Number(v) || 0).toLocaleString('es-MX', { minimumFractionDigits: dec, maximumFractionDigits: dec }); },
        fecha(v) { if (!v) return ''; const [y, m, dd] = String(v).slice(0, 10).split('-'); return `${dd}/${m}/${y}`; },
        claseCal(v, texto = false) {
            v = Number(v) || 0;
            if (texto) return v >= 8 ? 'text-green-700' : (v >= 6 ? 'text-amber-600' : 'text-red-700');
            if (!this.d.evaluaciones?.length) return 'border-gray-300 text-gray-500';
            return v >= 8 ? 'border-green-600 bg-green-50 text-green-700' : (v >= 6 ? 'border-amber-500 bg-amber-50 text-amber-700' : 'border-red-600 bg-red-50 text-red-700');
        },
        kpiCal(v) {
            if (!this.d.evaluaciones?.length) return 'c-gris';
            v = Number(v) || 0;
            return v >= 8 ? 'c-verde' : (v >= 6 ? 'c-ambar' : 'c-rojo');
        },
        tarjetas(i) {
            const pct = (a, b) => b ? Math.round(a / b * 100) + '%' : '—';
            return [
                ['Contratos', i.contratos ?? 0], ['Monto contratado', this.money(i.monto_contratado)],
                ['Contratos atrasados', i.contratos_atrasados ?? 0, i.contratos_atrasados > 0], ['Días de atraso', i.dias_atraso ?? 0, i.dias_atraso > 0],
                ['Penas aplicadas', this.money(i.penas), i.penas > 0], ['Penas / estimado', (i.penas_porcentaje ?? 0) + '%'],
                ['Estimaciones regresadas', (i.estimaciones_con_rechazo ?? 0) + ' / ' + (i.estimaciones ?? 0), i.estimaciones_con_rechazo > 0],
                ['OT a tiempo', pct(i.ot_a_tiempo, i.ot_con_plazo)], ['OT vencidas abiertas', i.ot_vencidas ?? 0, i.ot_vencidas > 0],
                ['OT rechazadas', i.ot_rechazadas ?? 0], ['Retrabajos en OT', i.ot_regresos ?? 0, i.ot_regresos > 0],
                ['Incidencias (abiertas)', (i.incidencias ?? 0) + ' (' + (i.incidencias_abiertas ?? 0) + ')', i.incidencias_abiertas > 0],
                ['Cumplimiento', { verde: 'Al corriente', amarillo: 'Con avisos', rojo: 'No al corriente' }[i.cumplimiento] || '—', i.cumplimiento === 'rojo'],
            ];
        },
        sugerido() {
            const c = (this.d.contratos || []).find(x => String(x.id) === String(this.f.subcontrato_id));
            return (c ? c.indicadores : this.d.indicadores)?.sugerido || {};
        },
        sugerir() { const s = this.sugerido(); Object.keys(this.d.criterios || {}).forEach(k => this.f[k] = s[k] ?? 8); },
        promedio() { const ks = Object.keys(this.d.criterios || {}); return ks.length ? ks.reduce((a, k) => a + (Number(this.f[k]) || 0), 0) / ks.length : 0; },
        nuevo() { this.f = { subcontrato_id: '', fecha_evaluacion: hoy(), fortalezas: '', areas_mejora: '', comentarios: '', recomendable: true }; this.sugerir(); },
        ok(m) { Swal.fire({ icon: 'success', title: m, timer: 1600, showConfirmButton: false }); },
        error(m) { Swal.fire({ icon: 'error', title: 'No se pudo', text: m, confirmButtonColor: '#083CAE' }); },
        async api(method, url, body) {
            const r = await fetch(url, { method, headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token }, body: body ? JSON.stringify(body) : undefined });
            const j = await r.json().catch(() => ({ success: false, message: 'Respuesta inválida (' + r.status + ')' }));
            if (!r.ok || j.success === false) throw new Error(j.message || (j.errors ? Object.values(j.errors).flat().join('\n') : 'Error ' + r.status));
            return j;
        },
        async cargar() {
            try { this.d = await this.api('GET', `/proyectos/api/contratistas/${this.id}/desempeno`); this.nuevo(); } catch (e) { this.error(e.message); }
            this.cargando = false;
        },
        async guardar() {
            try { const j = await this.api('POST', `/proyectos/api/contratistas/${this.id}/evaluaciones`, this.f); this.ok(j.message); await this.cargar(); } catch (e) { this.error(e.message); }
        },
        async borrar(e) {
            const r = await Swal.fire({ icon: 'warning', title: '¿Borrar la evaluación?', text: 'La calificación del contratista se recalcula.', showCancelButton: true, confirmButtonText: 'Borrar', cancelButtonText: 'No', confirmButtonColor: '#dc3545' });
            if (!r.isConfirmed) return;
            try { const j = await this.api('DELETE', `/proyectos/api/evaluaciones-contratista/${e.id}`); this.ok(j.message); await this.cargar(); } catch (err) { this.error(err.message); }
        },
    };
}
</script>
@endsection
