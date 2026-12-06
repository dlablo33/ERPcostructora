{{-- Expediente de cumplimiento del contratista: REPSE, opiniones SAT/IMSS/Infonavit, cuotas, ICSOE/SISUB y SIROC --}}
@extends('layouts.navigation')

@section('content')
<div class="min-h-screen bg-gray-50 text-gray-800" x-data="cumplimientoApp({{ $contratista->id }})" x-init="cargar()">
    <section class="content container-fluid py-3">
        <div class="card mt-2">
            <div class="card-header" style="background-color:#f4f6f9; border-bottom:2px solid #083CAE; padding:15px 20px;">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <a href="{{ route('proyectos.contratistas.index') }}" class="text-sm text-blue-700 hover:underline"><i class="fas fa-arrow-left"></i> Contratistas</a>
                        <h2 style="color:#083CAE; font-weight:bold; margin:0; font-size:22px;"><i class="fas fa-user-shield"></i> Cumplimiento · {{ $contratista->nombre_comercial }}</h2>
                        <div class="text-sm text-gray-600">{{ $contratista->codigo }} @if($contratista->rfc) · RFC {{ $contratista->rfc }} @else · <span class="text-red-600">sin RFC</span> @endif</div>
                        <a href="{{ route('proyectos.contratistas.desempeno', $contratista->id) }}" class="text-sm text-blue-700 hover:underline"><i class="fas fa-star-half-alt"></i> Desempeño y evaluaciones</a>
                    </div>
                    <div x-show="d.semaforo" class="flex items-center gap-3 rounded-lg border-2 px-4 py-2" :class="claseSemaforo(d.semaforo)">
                        <i class="fas fa-circle text-2xl"></i>
                        <div>
                            <div class="font-bold" x-text="{ verde: 'Al corriente', amarillo: 'Con avisos', rojo: 'No está al corriente' }[d.semaforo]"></div>
                            <div class="text-xs" x-text="d.semaforo === 'rojo' ? (d.bloquear_pagos ? 'Pagos bloqueados' : 'Bloqueo de pagos desactivado') : (d.activo ? 'Con trabajo en curso' : 'Sin trabajo en curso')"></div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card-body p-4">
                <div x-show="cargando" class="py-10 text-center text-gray-500"><i class="fas fa-spinner fa-spin"></i> Cargando…</div>
                <div x-show="!cargando">
                    <div x-show="d.bloqueos?.length" class="mb-4 rounded border border-red-300 bg-red-50 p-3 text-sm text-red-800">
                        <b><i class="fas fa-ban"></i> Pendientes que impiden pagar:</b>
                        <ul class="ml-5 mt-1 list-disc"><template x-for="b in d.bloqueos" :key="b"><li x-text="b"></li></template></ul>
                    </div>

                    <div class="mb-4 flex flex-wrap items-end gap-4 rounded border border-gray-200 bg-white p-3">
                        <div>
                            <label class="text-xs font-semibold text-gray-600">Tipo de persona</label>
                            <select x-model="cfg.tipo_persona" class="rounded border-gray-300 text-sm">
                                <option value="" x-text="'Según RFC (' + (d.tipo_persona || 'sin dato') + ')'"></option>
                                <option value="moral">Moral</option><option value="fisica">Física</option>
                            </select>
                        </div>
                        <label class="flex items-center gap-2 text-sm"><input type="checkbox" x-model="cfg.requiere_repse"> Presta servicios u obras especializadas (REPSE, ICSOE, SISUB)</label>
                        <button @click="guardarCfg()" class="rounded bg-gray-700 px-3 py-1.5 text-sm text-white"><i class="fas fa-save"></i> Guardar</button>
                    </div>

                    {{-- Subir documento --}}
                    <div x-show="form.abierto" class="mb-4 rounded-lg border-2 border-[#083CAE] bg-white p-4">
                        <div class="mb-2 flex justify-between"><h4 class="font-bold text-[#083CAE]" x-text="'Cargar: ' + (req()?.nombre || '')"></h4><button @click="form.abierto = false" class="text-gray-500"><i class="fas fa-times"></i></button></div>
                        <div class="mb-2 text-xs text-gray-500" x-text="req()?.ayuda"></div>
                        <div class="grid grid-cols-1 gap-3 md:grid-cols-4">
                            <div class="md:col-span-2"><label class="text-xs font-semibold text-gray-600">Archivo (PDF, imagen, XML o ZIP)</label><input type="file" x-ref="archivo" accept=".pdf,.jpg,.jpeg,.png,.xml,.zip" class="w-full text-sm"></div>
                            <div x-show="req()?.periodicidad === 'vigencia'"><label class="text-xs font-semibold text-gray-600">Fecha de emisión</label><input type="date" x-model="form.fecha_emision" class="w-full rounded border-gray-300 text-sm"></div>
                            <div x-show="req()?.periodicidad === 'vigencia'"><label class="text-xs font-semibold text-gray-600">Vence</label><input type="date" x-model="form.fecha_vencimiento" class="w-full rounded border-gray-300 text-sm" :placeholder="''">
                                <div class="text-[11px] text-gray-500" x-show="req()?.dias" x-text="'Si lo dejas vacío: emisión + ' + req()?.dias + ' días'"></div></div>
                            <div x-show="req()?.periodicidad === 'mensual'"><label class="text-xs font-semibold text-gray-600">Mes que ampara</label><input type="month" x-model="form.periodo" class="w-full rounded border-gray-300 text-sm"></div>
                            <div x-show="req()?.periodicidad === 'cuatrimestral'"><label class="text-xs font-semibold text-gray-600">Cuatrimestre</label>
                                <select x-model="form.periodo" class="w-full rounded border-gray-300 text-sm"><template x-for="p in cuatrimestres()" :key="p"><option :value="p" x-text="etiquetaCuatri(p)"></option></template></select></div>
                            <div x-show="req()?.ambito === 'contrato'"><label class="text-xs font-semibold text-gray-600">Contrato</label>
                                <select x-model="form.subcontrato_id" class="w-full rounded border-gray-300 text-sm"><option value="">—</option><template x-for="c in d.contratos" :key="c.id"><option :value="c.id" x-text="c.folio"></option></template></select></div>
                            <div x-show="req()?.folio_label"><label class="text-xs font-semibold text-gray-600" x-text="req()?.folio_label"></label><input x-model="form.folio" class="w-full rounded border-gray-300 text-sm"></div>
                            <div x-show="req()?.pide_resultado"><label class="text-xs font-semibold text-gray-600">Sentido de la opinión</label>
                                <select x-model="form.resultado" class="w-full rounded border-gray-300 text-sm"><option value="">—</option><option value="positiva">Positiva</option><option value="negativa">Negativa</option></select></div>
                            <div class="md:col-span-2"><label class="text-xs font-semibold text-gray-600">Observaciones</label><input x-model="form.observaciones" class="w-full rounded border-gray-300 text-sm"></div>
                        </div>
                        <div class="mt-3 flex items-center justify-between">
                            <label class="flex items-center gap-2 text-sm"><input type="checkbox" x-model="form.aprobar"> Revisado y aprobado (si no, queda en revisión)</label>
                            <button @click="subir()" :disabled="subiendo" class="rounded bg-[#083CAE] px-4 py-2 text-sm font-semibold text-white disabled:opacity-50"><i class="fas fa-upload"></i> Cargar</button>
                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-xs">
                            <thead class="bg-[#083CAE] text-white"><tr>
                                <th class="p-2 text-left">Requisito</th><th class="p-2">Estado</th><th class="p-2 text-left">Documento vigente</th><th class="p-2">Vence</th><th class="p-2 text-left">En revisión</th><th class="p-2">Acciones</th>
                            </tr></thead>
                            <tbody>
                                <template x-for="(r, i) in d.requisitos" :key="r.clave + (r.subcontrato_id || '')">
                                    <tr class="border-b align-top" :class="r.estado === 'no_aplica' ? 'text-gray-400' : ''">
                                        <td class="p-2">
                                            <div class="font-semibold"><span x-text="r.nombre"></span> <i x-show="r.bloquea && r.estado !== 'no_aplica'" class="fas fa-lock text-[10px] text-red-500" title="Sin este requisito no se paga"></i></div>
                                            <div class="text-[11px] text-gray-500"><span x-show="r.contrato" x-text="'Contrato ' + r.contrato + ' · '"></span><span x-show="r.periodo" x-text="'Periodo exigido: ' + etiquetaPeriodo(r.periodo)"></span>
                                                <span x-show="!r.periodo && !r.contrato" x-text="{ vigencia: 'Con vigencia', unico: 'Una sola vez' }[r.periodicidad]"></span></div>
                                            <button x-show="r.historial.length" @click="abierto = abierto === i ? null : i" class="text-[11px] text-blue-700" x-text="(abierto === i ? 'Ocultar' : 'Ver') + ' historial (' + r.historial.length + ')'"></button>
                                            <div x-show="abierto === i" class="mt-1 rounded bg-gray-50 p-2">
                                                <template x-for="h in r.historial" :key="h.id">
                                                    <div class="flex flex-wrap items-center gap-2 border-b border-gray-200 py-0.5 text-[11px]">
                                                        <a :href="'/proyectos/api/documentos-cumplimiento/' + h.id + '/archivo'" target="_blank" class="text-blue-700"><i class="fas fa-file"></i></a>
                                                        <span x-text="fecha(h.subido)"></span><span x-show="h.periodo" x-text="etiquetaPeriodo(h.periodo)"></span>
                                                        <span x-show="h.folio" x-text="'#' + h.folio"></span><span x-show="h.resultado" x-text="h.resultado"></span>
                                                        <span class="rounded px-1" :class="{ aprobado: 'bg-green-100', pendiente: 'bg-amber-100', rechazado: 'bg-red-100' }[h.estatus]" x-text="h.estatus"></span>
                                                        <span x-show="h.motivo_rechazo" class="text-red-600" x-text="h.motivo_rechazo"></span>
                                                        <button x-show="h.estatus === 'aprobado'" @click="revisar(h, 'rechazar')" class="text-red-600" title="Rechazar"><i class="fas fa-times-circle"></i></button>
                                                        <button x-show="h.estatus !== 'aprobado'" @click="eliminar(h)" class="text-gray-500" title="Borrar"><i class="fas fa-trash"></i></button>
                                                    </div>
                                                </template>
                                            </div>
                                        </td>
                                        <td class="p-2 text-center"><span class="rounded px-2 py-0.5 text-[10px] font-bold uppercase" :class="claseEstado(r.estado)" x-text="d.etiquetas?.[r.estado]"></span></td>
                                        <td class="p-2">
                                            <template x-if="r.documento">
                                                <div>
                                                    <a :href="'/proyectos/api/documentos-cumplimiento/' + r.documento.id + '/archivo'" target="_blank" class="text-blue-700 hover:underline" x-text="r.documento.nombre_original"></a>
                                                    <div class="text-[11px] text-gray-500">
                                                        <span x-show="r.documento.fecha_emision" x-text="'Emitido ' + fecha(r.documento.fecha_emision)"></span>
                                                        <span x-show="r.documento.periodo" x-text="etiquetaPeriodo(r.documento.periodo)"></span>
                                                        <span x-show="r.documento.folio" x-text="' · ' + (r.folio_label || 'Folio') + ' ' + r.documento.folio"></span>
                                                        <span x-show="r.documento.resultado" :class="r.documento.resultado === 'positiva' ? 'text-green-700' : 'text-red-700 font-bold'" x-text="' · ' + r.documento.resultado"></span>
                                                    </div>
                                                </div>
                                            </template>
                                        </td>
                                        <td class="p-2 text-center"><span x-text="fecha(r.vence)"></span><div class="text-[10px]" :class="r.dias_restantes < 0 ? 'text-red-600' : 'text-gray-500'" x-show="r.dias_restantes !== null" x-text="r.dias_restantes < 0 ? 'hace ' + (-r.dias_restantes) + ' días' : 'en ' + r.dias_restantes + ' días'"></div></td>
                                        <td class="p-2">
                                            <template x-if="r.pendiente">
                                                <div>
                                                    <a :href="'/proyectos/api/documentos-cumplimiento/' + r.pendiente.id + '/archivo'" target="_blank" class="text-blue-700" x-text="r.pendiente.nombre_original"></a><span x-show="r.pendiente.origen === 'portal'" class="ml-1 rounded bg-purple-100 px-1 text-[10px] font-semibold text-purple-700">PORTAL</span>
                                                    <div class="mt-1 flex gap-1">
                                                        <button @click="revisar(r.pendiente, 'aprobar')" class="rounded bg-green-600 px-2 py-0.5 text-white"><i class="fas fa-check"></i> Aprobar</button>
                                                        <button @click="revisar(r.pendiente, 'rechazar')" class="rounded bg-red-600 px-2 py-0.5 text-white"><i class="fas fa-times"></i></button>
                                                    </div>
                                                </div>
                                            </template>
                                        </td>
                                        <td class="p-2 text-center"><button x-show="r.estado !== 'no_aplica'" @click="abrir(r)" class="rounded bg-[#083CAE] px-2 py-1 text-white"><i class="fas fa-upload"></i> Cargar</button></td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                        <p class="mt-1 text-[11px] text-gray-500"><i class="fas fa-lock text-red-500"></i> Requisitos que bloquean pagos. Los de ámbito contrato (SIROC) solo bloquean los pagos de ese contrato.</p>
                    </div>

                    <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-2">
                        <div>
                            <h4 class="mb-2 font-bold text-[#083CAE]">Pagos autorizados por excepción</h4>
                            <template x-for="x in d.excepciones" :key="x.id">
                                <div class="mb-2 rounded border border-amber-200 bg-amber-50 p-2 text-xs">
                                    <div class="flex justify-between"><b x-text="money(x.monto) + (x.contrato ? ' · ' + x.contrato : ' · gastos')"></b><span x-text="fecha(x.created_at) + ' · ' + (x.autorizo || '')"></span></div>
                                    <div x-text="'Motivo: ' + x.motivo"></div>
                                    <div class="text-[10px] text-gray-600" x-text="'Pendientes: ' + (x.lista || []).join('; ')"></div>
                                </div>
                            </template>
                            <div x-show="!d.excepciones?.length" class="text-sm text-gray-500">Ninguno.</div>
                        </div>
                        <div>
                            <h4 class="mb-2 font-bold text-[#083CAE]">Otros documentos del contratista</h4>
                            <template x-for="o in d.otros" :key="o.id">
                                <div class="flex justify-between border-b py-1 text-xs"><a :href="'/proyectos/api/documentos-cumplimiento/' + o.id + '/archivo'" target="_blank" class="text-blue-700" x-text="o.nombre_original"></a><span class="text-gray-500" x-text="o.tipo_documento + ' · ' + fecha(o.fecha_subida)"></span></div>
                            </template>
                            <div x-show="!d.otros?.length" class="text-sm text-gray-500">Ninguno.</div>
                        </div>
                    </div>

                    {{-- Portal del contratista --}}
                    <div class="mt-6 rounded border border-purple-200 bg-white p-4">
                        <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <h4 class="font-bold text-[#083CAE]"><i class="fas fa-door-open"></i> Portal del contratista</h4>
                                <div class="text-xs text-gray-600">Enlace personal para que el contratista capture estimaciones, cargue sus CFDI y documentos (quedan pendientes de revisión), atienda órdenes de trabajo y escriba en la bitácora. No necesita usuario del ERP.</div>
                            </div>
                            <button @click="acc.abierto = !acc.abierto" class="rounded bg-purple-700 px-3 py-2 text-sm font-semibold text-white"><i class="fas fa-link"></i> Generar enlace</button>
                        </div>
                        <div x-show="acc.abierto" class="mb-3 grid grid-cols-1 items-end gap-3 rounded bg-purple-50 p-3 md:grid-cols-6">
                            <div class="md:col-span-2"><label class="text-xs font-semibold text-gray-600">Persona del contratista *</label><input x-model="acc.nombre" class="w-full rounded border-gray-300 text-sm" placeholder="Nombre de quien lo usará"></div>
                            <div class="md:col-span-2"><label class="text-xs font-semibold text-gray-600">Correo</label><input type="email" x-model="acc.email" class="w-full rounded border-gray-300 text-sm"></div>
                            <div><label class="text-xs font-semibold text-gray-600">Vigencia (días)</label><input type="number" min="1" max="365" x-model.number="acc.dias" class="w-full rounded border-gray-300 text-right text-sm"></div>
                            <div><label class="flex items-center gap-1 text-xs"><input type="checkbox" x-model="acc.enviar" :disabled="!acc.email"> Enviar por correo</label>
                                <button @click="generarAcceso()" class="mt-1 w-full rounded bg-purple-700 px-3 py-2 text-sm font-semibold text-white">Generar</button></div>
                        </div>
                        <table class="w-full text-xs">
                            <thead class="bg-gray-100"><tr><th class="p-2 text-left">Persona</th><th class="p-2">Vence</th><th class="p-2">Último acceso</th><th class="p-2">Entradas</th><th class="p-2">Estado</th><th class="p-2"></th></tr></thead>
                            <tbody>
                                <template x-for="a in accesos" :key="a.id">
                                    <tr class="border-b">
                                        <td class="p-2"><b x-text="a.nombre"></b> <span class="text-gray-500" x-text="a.email || ''"></span><div class="text-[10px] text-gray-400" x-text="'Generó ' + (a.genero || '—') + ' · ' + fecha(a.created_at)"></div></td>
                                        <td class="p-2 text-center" x-text="fecha(a.expira_at)"></td>
                                        <td class="p-2 text-center" x-text="a.ultimo_acceso_at ? fecha(a.ultimo_acceso_at) + ' ' + String(a.ultimo_acceso_at).slice(11, 16) : 'Nunca'"></td>
                                        <td class="p-2 text-center" x-text="a.accesos"></td>
                                        <td class="p-2 text-center"><span class="rounded px-2 py-0.5 font-semibold" :class="a.vigente ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-500'" x-text="a.revocado_at ? 'Revocado' : (a.vigente ? 'Vigente' : 'Vencido')"></span></td>
                                        <td class="p-2 text-right"><button x-show="a.vigente" @click="revocarAcceso(a)" class="rounded border border-red-500 px-2 py-0.5 text-red-600">Revocar</button></td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                        <div x-show="!accesos.length" class="py-3 text-center text-sm text-gray-500">Sin accesos generados.</div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
function cumplimientoApp(id) {
    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
    return {
        id, cargando: true, d: {}, cfg: {}, form: { abierto: false }, subiendo: false, abierto: null,
        accesos: [], acc: { abierto: false, nombre: '', email: '', dias: 90, enviar: true },
        money(v) { return '$' + (Number(v) || 0).toLocaleString('es-MX', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); },
        fecha(v) { if (!v) return ''; const [y, m, dd] = String(v).slice(0, 10).split('-'); return `${dd}/${m}/${y}`; },
        etiquetaCuatri(p) { const [y, c] = p.split('-'); return { C1: 'Ene–Abr', C2: 'May–Ago', C3: 'Sep–Dic' }[c] + ' ' + y; },
        etiquetaPeriodo(p) { if (!p) return ''; if (p.includes('C')) return this.etiquetaCuatri(p); const [y, m] = p.split('-'); return ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'][+m - 1] + ' ' + y; },
        cuatrimestres() { const y = new Date().getFullYear(), out = []; for (const a of [y, y - 1]) for (const c of ['C3', 'C2', 'C1']) out.push(`${a}-${c}`); return out; },
        claseSemaforo(s) { return { verde: 'border-green-600 bg-green-50 text-green-700', amarillo: 'border-amber-500 bg-amber-50 text-amber-700', rojo: 'border-red-600 bg-red-50 text-red-700' }[s] || ''; },
        claseEstado(e) { return { vigente: 'bg-green-100 text-green-800', por_vencer: 'bg-amber-100 text-amber-800', vencido: 'bg-red-100 text-red-800', faltante: 'bg-red-100 text-red-800',
            en_revision: 'bg-blue-100 text-blue-800', rechazado: 'bg-red-200 text-red-900', negativa: 'bg-red-200 text-red-900', no_aplica: 'bg-gray-100 text-gray-500' }[e] || ''; },
        ok(m) { Swal.fire({ icon: 'success', title: m, timer: 1600, showConfirmButton: false }); },
        error(m) { Swal.fire({ icon: 'error', title: 'No se pudo', text: m, confirmButtonColor: '#083CAE' }); },
        async api(method, url, body, form = false) {
            const headers = { 'Accept': 'application/json', 'X-CSRF-TOKEN': token };
            if (!form) headers['Content-Type'] = 'application/json';
            const r = await fetch(url, { method, headers, body: form ? body : (body ? JSON.stringify(body) : undefined) });
            const j = await r.json().catch(() => ({ success: false, message: 'Respuesta inválida (' + r.status + ')' }));
            if (!r.ok || j.success === false) throw new Error(j.message || (j.errors ? Object.values(j.errors).flat().join('\n') : 'Error ' + r.status));
            return j;
        },
        async cargar() {
            try {
                this.d = await this.api('GET', `/proyectos/api/contratistas/${this.id}/cumplimiento`);
                this.cfg = { tipo_persona: this.d.contratista.tipo_persona || '', requiere_repse: !!this.d.contratista.requiere_repse };
                this.accesos = (await this.api('GET', `/proyectos/api/contratistas/${this.id}/portal-accesos`)).accesos || [];
            } catch (e) { this.error(e.message); }
            this.cargando = false;
        },
        req() { return (this.d.requisitos || []).find(r => r.clave === this.form.clave && (r.subcontrato_id || null) === (this.form.subcontrato_fila || null)); },
        abrir(r) {
            this.form = { abierto: true, clave: r.clave, subcontrato_fila: r.subcontrato_id || null, subcontrato_id: r.subcontrato_id || '', fecha_emision: '', fecha_vencimiento: '',
                periodo: r.periodicidad === 'mensual' ? r.periodo : (r.periodicidad === 'cuatrimestral' ? r.periodo : ''), folio: '', resultado: r.pide_resultado ? 'positiva' : '', observaciones: '', aprobar: true };
            if (this.$refs.archivo) this.$refs.archivo.value = '';
            window.scrollTo({ top: 0, behavior: 'smooth' });
        },
        async subir() {
            const f = this.$refs.archivo.files[0];
            if (!f) return this.error('Selecciona el archivo');
            const fd = new FormData();
            fd.append('archivo', f); fd.append('tipo_documento', this.form.clave);
            ['fecha_emision', 'fecha_vencimiento', 'periodo', 'folio', 'resultado', 'observaciones', 'subcontrato_id'].forEach(k => { if (this.form[k]) fd.append(k, this.form[k]); });
            fd.append('aprobar', this.form.aprobar ? '1' : '0');
            this.subiendo = true;
            try { const j = await this.api('POST', `/proyectos/api/contratistas/${this.id}/cumplimiento/documentos`, fd, true); this.ok(j.message); this.form.abierto = false; await this.cargar(); }
            catch (e) { this.error(e.message); }
            this.subiendo = false;
        },
        async revisar(doc, accion) {
            let motivo = null;
            if (accion === 'rechazar') {
                const r = await Swal.fire({ icon: 'warning', title: 'Rechazar documento', input: 'text', inputPlaceholder: 'Motivo', inputValidator: v => !v ? 'Indica el motivo' : undefined, showCancelButton: true, confirmButtonText: 'Rechazar', cancelButtonText: 'Cancelar', confirmButtonColor: '#dc3545' });
                if (!r.isConfirmed) return; motivo = r.value;
            }
            try { const j = await this.api('POST', `/proyectos/api/documentos-cumplimiento/${doc.id}/${accion}`, { motivo }); this.ok(j.message); await this.cargar(); } catch (e) { this.error(e.message); }
        },
        async eliminar(doc) {
            const r = await Swal.fire({ icon: 'warning', title: '¿Borrar el documento?', showCancelButton: true, confirmButtonText: 'Borrar', cancelButtonText: 'No', confirmButtonColor: '#dc3545' });
            if (!r.isConfirmed) return;
            try { const j = await this.api('DELETE', `/proyectos/api/documentos-cumplimiento/${doc.id}`); this.ok(j.message); await this.cargar(); } catch (e) { this.error(e.message); }
        },
        async generarAcceso() {
            try {
                const j = await this.api('POST', `/proyectos/api/contratistas/${this.id}/portal-accesos`, { nombre: this.acc.nombre, email: this.acc.email, dias: this.acc.dias, enviar: this.acc.enviar && !!this.acc.email });
                this.acc = { abierto: false, nombre: '', email: '', dias: 90, enviar: true };
                await this.cargar();
                await Swal.fire({ icon: 'success', title: j.message, confirmButtonColor: '#083CAE', width: 640,
                    html: '<p class="text-sm mb-2">Este enlace solo se muestra ahora. Cópialo y compártelo con la persona del contratista (vence el ' + this.fecha(j.expira) + ').</p>'
                        + '<input id="enlacePortal" readonly class="w-full rounded border px-2 py-1 text-xs" value="' + j.url + '">',
                    confirmButtonText: '<i class="fas fa-copy"></i> Copiar y cerrar',
                    preConfirm: () => { const i = document.getElementById('enlacePortal'); i.select(); navigator.clipboard?.writeText(i.value).catch(() => document.execCommand('copy')); } });
            } catch (e) { this.error(e.message); }
        },
        async revocarAcceso(a) {
            const r = await Swal.fire({ icon: 'warning', title: `¿Revocar el acceso de ${a.nombre}?`, text: 'El enlace deja de funcionar de inmediato.', showCancelButton: true, confirmButtonText: 'Revocar', cancelButtonText: 'No', confirmButtonColor: '#dc3545' });
            if (!r.isConfirmed) return;
            try { const j = await this.api('DELETE', `/proyectos/api/portal-accesos/${a.id}`); this.ok(j.message); await this.cargar(); } catch (e) { this.error(e.message); }
        },
        async guardarCfg() {
            try { const j = await this.api('PUT', `/proyectos/api/contratistas/${this.id}/cumplimiento`, this.cfg); this.ok(j.message); await this.cargar(); } catch (e) { this.error(e.message); }
        },
    };
}
</script>
@endsection
