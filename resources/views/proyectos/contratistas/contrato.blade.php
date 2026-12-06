{{-- Contrato del contratista: catálogo a precio unitario, convenios, estimaciones y pagos --}}
@extends('layouts.navigation')

@section('content')
<div class="min-h-screen bg-gray-50 text-gray-800" x-data="contratoApp({{ $asignacion->id }})" x-init="cargar()">
    <section class="content container-fluid py-3">
        <div class="card mt-2">
            <div class="card-header" style="background-color:#f4f6f9; border-bottom:2px solid #083CAE; padding:15px 20px;">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <a href="{{ route('proyectos.contratistas.index') }}" class="text-sm text-blue-700 hover:underline"><i class="fas fa-arrow-left"></i> Contratistas</a>
                        <h2 style="color:#083CAE; font-weight:bold; margin:0; font-size:22px;">
                            <i class="fas fa-file-signature"></i> Contrato de obra
                            <span x-show="sc" class="ml-2 text-base font-semibold text-gray-600" x-text="sc?.folio"></span>
                            <span x-show="sc" class="ml-1 rounded px-2 py-0.5 text-xs font-bold uppercase" :class="badgeContrato(sc?.estatus)" x-text="sc?.estatus"></span>
                        </h2>
                        <div class="text-sm text-gray-600 mt-1">
                            <b x-text="d.contratista?.nombre"></b> <span x-show="d.contratista?.rfc" x-text="'· RFC ' + d.contratista?.rfc"></span>
                            · <span x-text="d.asignacion?.proyecto"></span>
                            <span x-show="d.asignacion?.seccion" x-text="'· ' + d.asignacion?.seccion"></span>
                            <span x-show="d.asignacion?.partida" x-text="'· ' + d.asignacion?.partida"></span>
                        </div>
                    </div>
                    <div class="flex flex-wrap gap-2" x-show="d.contratista">
                        <a :href="'/proyectos/contratistas/' + d.contratista?.id + '/estado-cuenta'" class="rounded border border-[#083CAE] px-3 py-2 text-sm font-semibold text-[#083CAE] hover:bg-blue-50"><i class="fas fa-file-invoice-dollar"></i> Estado de cuenta</a>
                        <a x-show="sc?.estatus === 'terminado'" :href="'/proyectos/api/subcontratos/' + sc?.id + '/finiquito'" target="_blank" class="rounded bg-gray-700 px-3 py-2 text-sm font-semibold text-white"><i class="fas fa-file-signature"></i> Finiquito</a>
                    </div>
                    <div class="flex flex-wrap gap-2" x-show="sc">
                        <button x-show="sc?.estatus === 'borrador'" @click="activar()" class="rounded bg-green-600 px-3 py-2 text-sm font-semibold text-white hover:bg-green-700"><i class="fas fa-check"></i> Activar contrato</button>
                        <button x-show="sc?.estatus === 'vigente'" @click="cambiarEstatus('terminado')" class="rounded bg-gray-700 px-3 py-2 text-sm font-semibold text-white hover:bg-gray-800"><i class="fas fa-flag-checkered"></i> Terminar</button>
                        <button x-show="sc?.estatus === 'terminado'" @click="cambiarEstatus('vigente')" class="rounded bg-blue-600 px-3 py-2 text-sm font-semibold text-white"><i class="fas fa-undo"></i> Reabrir</button>
                        <button x-show="['borrador','vigente'].includes(sc?.estatus)" @click="cambiarEstatus('cancelado')" class="rounded border border-red-600 px-3 py-2 text-sm font-semibold text-red-600 hover:bg-red-50"><i class="fas fa-ban"></i> Cancelar</button>
                    </div>
                </div>
            </div>

            <div class="card-body p-4">
                <div x-show="cargando" class="py-10 text-center text-gray-500"><i class="fas fa-spinner fa-spin"></i> Cargando…</div>

                {{-- ======================= SIN CONTRATO ======================= --}}
                <template x-if="!cargando && !sc">
                    <div class="mx-auto max-w-3xl rounded-lg border border-blue-200 bg-blue-50 p-5">
                        <h3 class="mb-2 text-lg font-bold text-blue-900">Esta asignación aún no tiene contrato</h3>
                        <p class="mb-4 text-sm text-blue-900">El contrato fija el catálogo de conceptos a precio unitario, el anticipo, el fondo de garantía, las retenciones y las penas. Con él se registran las estimaciones del contratista y su avance real.</p>
                        <button @click="crear()" class="rounded bg-[#083CAE] px-4 py-2 font-semibold text-white"><i class="fas fa-plus"></i> Crear contrato</button>
                    </div>
                </template>

                <div x-show="!cargando && d.cumplimiento?.bloqueos?.length" class="mb-4 rounded border border-red-300 bg-red-50 p-3 text-sm text-red-800">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <b><i class="fas fa-user-shield"></i> El contratista no está al corriente en su cumplimiento<span x-show="d.cumplimiento?.bloquear_pagos"> · pagos bloqueados</span></b>
                        <a :href="'/proyectos/contratistas/' + d.contratista?.id + '/cumplimiento'" class="rounded bg-red-600 px-3 py-1 text-xs font-semibold text-white">Ver expediente</a>
                    </div>
                    <ul class="ml-5 mt-1 list-disc text-xs"><template x-for="b in d.cumplimiento?.bloqueos || []" :key="b"><li x-text="b"></li></template></ul>
                </div>
                <div x-show="!cargando && d.cumplimiento?.semaforo === 'amarillo' && !d.cumplimiento?.bloqueos?.length" class="mb-4 rounded border border-amber-300 bg-amber-50 p-2 text-xs text-amber-800">
                    <i class="fas fa-exclamation-triangle"></i> Hay documentos de cumplimiento por vencer. <a :href="'/proyectos/contratistas/' + d.contratista?.id + '/cumplimiento'" class="font-semibold underline">Ver expediente</a>
                </div>

                <template x-if="!cargando && sc">
                    <div>
                        {{-- ======================= KPIs ======================= --}}
                        <div class="mb-4 grid grid-cols-2 gap-3 md:grid-cols-3 lg:grid-cols-6">
                            <div class="rounded-lg border-2 border-[#083CAE] bg-white p-3 text-center">
                                <div class="text-xs text-gray-500">Monto contratado</div>
                                <div class="text-lg font-bold text-[#083CAE]" x-text="money(edo.monto_vigente)"></div>
                                <div class="text-xs text-gray-500" x-show="Math.abs(edo.convenios) > 0.005" x-text="'Original ' + money(edo.monto_original)"></div>
                            </div>
                            <div class="rounded-lg border-2 border-green-600 bg-white p-3 text-center">
                                <div class="text-xs text-gray-500">Estimado autorizado</div>
                                <div class="text-lg font-bold text-green-700" x-text="money(edo.estimado_autorizado)"></div>
                                <div class="text-xs text-gray-500" x-show="edo.estimado_en_tramite > 0" x-text="money(edo.estimado_en_tramite) + ' en trámite'"></div>
                            </div>
                            <div class="rounded-lg border-2 border-cyan-600 bg-white p-3 text-center">
                                <div class="text-xs text-gray-500">Avance físico</div>
                                <div class="text-lg font-bold text-cyan-700" x-text="num(edo.avance_fisico, 2) + '%'"></div>
                                <div class="mt-1 h-2 overflow-hidden rounded bg-gray-200"><div class="h-2 bg-cyan-600" :style="'width:' + Math.min(100, edo.avance_fisico) + '%'"></div></div>
                            </div>
                            <div class="rounded-lg border-2 border-amber-500 bg-white p-3 text-center">
                                <div class="text-xs text-gray-500">Anticipo por amortizar</div>
                                <div class="text-lg font-bold text-amber-600" x-text="money(edo.anticipo_por_amortizar)"></div>
                                <div class="text-xs text-gray-500" x-text="'Pagado ' + money(edo.anticipo_pagado) + ' de ' + money(edo.anticipo_total)"></div>
                            </div>
                            <div class="rounded-lg border-2 border-purple-600 bg-white p-3 text-center">
                                <div class="text-xs text-gray-500">Fondo de garantía</div>
                                <div class="text-lg font-bold text-purple-700" x-text="money(edo.fondo_retenido - edo.fondo_devuelto)"></div>
                                <div class="text-xs text-gray-500" x-text="'Retenido ' + money(edo.fondo_retenido)"></div>
                                <div class="text-xs text-gray-500" x-show="edo.fondo_liberable_desde" x-text="'Liberable desde ' + fecha(edo.fondo_liberable_desde)"></div>
                            </div>
                            <div class="rounded-lg border-2 border-red-600 bg-white p-3 text-center">
                                <div class="text-xs text-gray-500">Por pagar</div>
                                <div class="text-lg font-bold text-red-700" x-text="money(edo.por_pagar)"></div>
                                <div class="text-xs text-gray-500" x-text="'Pagado total ' + money(edo.pagado_total)"></div>
                                <div class="text-xs font-semibold text-amber-600" x-show="edo.en_tesoreria > 0" x-text="money(edo.en_tesoreria) + ' en Tesorería'"></div>
                            </div>
                        </div>

                        {{-- ======================= PESTAÑAS ======================= --}}
                        <div class="mb-4 flex flex-wrap gap-2 border-b border-gray-200 pb-2">
                            <template x-for="t in tabs" :key="t.id">
                                <button @click="tab = t.id" class="rounded px-4 py-2 text-sm font-semibold"
                                        :class="tab === t.id ? 'bg-[#083CAE] text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300'">
                                    <i :class="t.icon"></i> <span x-text="t.label"></span>
                                    <span x-show="t.count && t.count()" class="ml-1 rounded-full bg-white/30 px-1.5 text-xs" x-text="t.count && t.count()"></span>
                                </button>
                            </template>
                        </div>

                        {{-- ======================= CONTRATO ======================= --}}
                        <div x-show="tab === 'contrato'">
                            <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
                                <div class="lg:col-span-3">
                                    <label class="text-xs font-semibold text-gray-600">Objeto del contrato</label>
                                    <textarea x-model="f.objeto" rows="2" class="w-full rounded border-gray-300 text-sm" :disabled="!editableContrato()"></textarea>
                                </div>
                                <div><label class="text-xs font-semibold text-gray-600">Fecha de firma</label><input type="date" x-model="f.fecha_firma" class="w-full rounded border-gray-300 text-sm" :disabled="!editableContrato()"></div>
                                <div><label class="text-xs font-semibold text-gray-600">Inicio</label><input type="date" x-model="f.fecha_inicio" class="w-full rounded border-gray-300 text-sm" :disabled="!editableContrato()"></div>
                                <div>
                                    <label class="text-xs font-semibold text-gray-600">Término</label><input type="date" x-model="f.fecha_fin" class="w-full rounded border-gray-300 text-sm" :disabled="!editableContrato() || bloqueoEconomico()">
                                    <div class="text-xs text-gray-500" x-show="edo.fin_vigente && edo.fin_vigente !== f.fecha_fin" x-text="'Término vigente con convenios: ' + fecha(edo.fin_vigente)"></div>
                                </div>
                            </div>
                            <h4 class="mb-2 mt-5 font-bold text-[#083CAE]">Condiciones económicas</h4>
                            <p class="mb-2 text-xs text-gray-500" x-show="bloqueoEconomico()">Ya hay estimaciones: estas condiciones solo cambian por convenio.</p>
                            <div class="grid grid-cols-2 gap-4 md:grid-cols-4">
                                <template x-for="c in camposPct" :key="c.k">
                                    <div>
                                        <label class="text-xs font-semibold text-gray-600" x-text="c.label"></label>
                                        <div class="flex items-center"><input type="number" step="0.0001" min="0" x-model="f[c.k]" class="w-full rounded border-gray-300 text-right text-sm" :disabled="!editableContrato() || (c.fijo && bloqueoEconomico())"><span class="ml-1 text-sm">%</span></div>
                                        <div class="text-[11px] text-gray-500" x-text="c.ayuda"></div>
                                    </div>
                                </template>
                            </div>
                            <div class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-3">
                                <div>
                                    <label class="text-xs font-semibold text-gray-600">Garantía (vicios ocultos)</label>
                                    <div class="flex items-center"><input type="number" min="0" max="120" x-model="f.garantia_meses" class="w-full rounded border-gray-300 text-right text-sm" :disabled="!editableContrato()"><span class="ml-1 text-sm">meses</span></div>
                                    <div class="text-[11px] text-gray-500">El fondo de garantía se devuelve al vencer, contado desde la terminación</div>
                                </div>
                                <div class="md:col-span-2">
                                    <label class="text-xs font-semibold text-gray-600">Cuenta bancaria para pagos</label>
                                    <select x-model="f.cuenta_bancaria_id" class="w-full rounded border-gray-300 text-sm" :disabled="!editableContrato()">
                                        <option value="">— Elegir al pagar —</option>
                                        <template x-for="c in d.cuentas" :key="c.id"><option :value="c.id" x-text="etiquetaCuenta(c)" :selected="String(c.id) === String(f.cuenta_bancaria_id)"></option></template>
                                    </select>
                                </div>
                            </div>
                            <h4 class="mb-2 mt-5 font-bold text-[#083CAE]">Fianzas</h4>
                            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                                <div><label class="text-xs font-semibold text-gray-600">Fianza de anticipo</label><input x-model="f.fianza_anticipo" placeholder="Afianzadora y número" class="w-full rounded border-gray-300 text-sm" :disabled="!editableContrato()"></div>
                                <div><label class="text-xs font-semibold text-gray-600">Fianza de cumplimiento</label><input x-model="f.fianza_cumplimiento" class="w-full rounded border-gray-300 text-sm" :disabled="!editableContrato()"></div>
                                <div><label class="text-xs font-semibold text-gray-600">Fianza de vicios ocultos</label><input x-model="f.fianza_vicios_ocultos" class="w-full rounded border-gray-300 text-sm" :disabled="!editableContrato()"></div>
                            </div>
                            <div class="mt-4"><label class="text-xs font-semibold text-gray-600">Observaciones</label><textarea x-model="f.observaciones" rows="2" class="w-full rounded border-gray-300 text-sm" :disabled="!editableContrato()"></textarea></div>
                            <div class="mt-4 flex justify-end" x-show="editableContrato()">
                                <button @click="guardarContrato()" class="rounded bg-[#083CAE] px-4 py-2 font-semibold text-white"><i class="fas fa-save"></i> Guardar contrato</button>
                            </div>
                            <div class="mt-4 rounded border border-gray-200 bg-white p-3 text-sm" x-show="sc.estatus === 'borrador'">
                                <b>Para activar:</b> captura fechas de inicio y término y el catálogo de conceptos. Una vez vigente, el catálogo solo cambia por convenio y ya se pueden pagar anticipo y estimaciones.
                            </div>
                        </div>

                        {{-- ======================= CATÁLOGO ======================= --}}
                        <div x-show="tab === 'catalogo'">
                            <template x-if="sc.estatus === 'borrador'">
                                <div>
                                    <div class="mb-3 flex flex-wrap gap-2">
                                        <button @click="agregarFila()" class="rounded bg-gray-700 px-3 py-1.5 text-sm text-white"><i class="fas fa-plus"></i> Concepto</button>
                                        <button @click="panel = panel === 'pegar' ? null : 'pegar'" class="rounded bg-gray-700 px-3 py-1.5 text-sm text-white"><i class="fas fa-paste"></i> Pegar desde Excel</button>
                                        <button @click="abrirPartidas()" class="rounded bg-gray-700 px-3 py-1.5 text-sm text-white"><i class="fas fa-list-ol"></i> Traer partidas del presupuesto</button>
                                        <div class="flex-1"></div>
                                        <button @click="guardarCatalogo()" class="rounded bg-[#083CAE] px-4 py-1.5 text-sm font-semibold text-white"><i class="fas fa-save"></i> Guardar catálogo</button>
                                    </div>
                                    <div x-show="panel === 'pegar'" class="mb-3 rounded border border-gray-300 bg-white p-3">
                                        <div class="mb-1 text-xs text-gray-600">Columnas: <b>Clave · Descripción · Unidad · Cantidad · Precio unitario</b> (copiadas de Excel, separadas por tabulador).</div>
                                        <textarea x-model="pegado" rows="5" class="w-full rounded border-gray-300 font-mono text-xs"></textarea>
                                        <div class="mt-2 flex gap-2"><button @click="procesarPegado(false)" class="rounded bg-[#083CAE] px-3 py-1 text-sm text-white">Agregar</button><button @click="procesarPegado(true)" class="rounded border border-[#083CAE] px-3 py-1 text-sm text-[#083CAE]">Reemplazar todo</button></div>
                                    </div>
                                    <div x-show="panel === 'partidas'" class="mb-3 max-h-80 overflow-auto rounded border border-gray-300 bg-white p-3">
                                        <div class="mb-2 text-xs text-gray-600">Se copian clave, descripción, unidad, cantidad y precio; ajusta el precio al pactado con el contratista.</div>
                                        <template x-for="p in d.partidas" :key="p.id">
                                            <label class="flex items-start gap-2 border-b border-gray-100 py-1 text-sm">
                                                <input type="checkbox" :value="p.id" x-model.number="partidasSel" class="mt-1">
                                                <span><b x-text="p.codigo"></b> <span x-text="p.nombre"></span> <span class="text-gray-500" x-text="'· ' + (p.seccion || '') + ' · ' + num(p.cantidad) + ' ' + p.unidad + ' × ' + money(p.precio_unitario)"></span></span>
                                            </label>
                                        </template>
                                        <div x-show="!d.partidas?.length" class="text-sm text-gray-500">El proyecto no tiene partidas.</div>
                                        <button @click="importarPartidas()" class="mt-2 rounded bg-[#083CAE] px-3 py-1 text-sm text-white">Agregar seleccionadas</button>
                                    </div>
                                    <div class="overflow-x-auto">
                                        <table class="w-full text-xs">
                                            <thead class="bg-[#083CAE] text-white"><tr><th class="p-2 w-24">Clave</th><th class="p-2">Descripción</th><th class="p-2 w-20">Unidad</th><th class="p-2 w-28">Cantidad</th><th class="p-2 w-28">P.U.</th><th class="p-2 w-32 text-right">Importe</th><th class="w-8"></th></tr></thead>
                                            <tbody>
                                                <template x-for="(r, i) in catalogo" :key="r._k">
                                                    <tr class="border-b">
                                                        <td class="p-1"><input x-model="r.clave" class="w-full rounded border-gray-300 text-xs"></td>
                                                        <td class="p-1"><textarea x-model="r.descripcion" rows="1" class="w-full rounded border-gray-300 text-xs"></textarea></td>
                                                        <td class="p-1"><input x-model="r.unidad" class="w-full rounded border-gray-300 text-xs"></td>
                                                        <td class="p-1"><input type="number" step="0.0001" x-model.number="r.cantidad" class="w-full rounded border-gray-300 text-right text-xs"></td>
                                                        <td class="p-1"><input type="number" step="0.01" x-model.number="r.precio_unitario" class="w-full rounded border-gray-300 text-right text-xs"></td>
                                                        <td class="p-1 text-right font-semibold" x-text="money((+r.cantidad || 0) * (+r.precio_unitario || 0))"></td>
                                                        <td class="p-1 text-center"><button @click="catalogo.splice(i, 1)" class="text-red-600"><i class="fas fa-times"></i></button></td>
                                                    </tr>
                                                </template>
                                            </tbody>
                                            <tfoot><tr class="bg-gray-100 font-bold"><td colspan="5" class="p-2 text-right">Total sin IVA</td><td class="p-2 text-right" x-text="money(totalCatalogo())"></td><td></td></tr></tfoot>
                                        </table>
                                        <div x-show="!catalogo.length" class="py-6 text-center text-sm text-gray-500">Sin conceptos. Agrégalos, pégalos de Excel o tráelos del presupuesto del proyecto.</div>
                                    </div>
                                </div>
                            </template>
                            <template x-if="sc.estatus !== 'borrador'">
                                <div class="overflow-x-auto">
                                    <table class="w-full text-xs">
                                        <thead class="bg-[#083CAE] text-white"><tr>
                                            <th class="p-2 text-left">Clave</th><th class="p-2 text-left">Descripción</th><th class="p-2">Unidad</th><th class="p-2 text-right">Original</th><th class="p-2 text-right">Vigente</th>
                                            <th class="p-2 text-right">P.U.</th><th class="p-2 text-right">Importe</th><th class="p-2 text-right">Estimado</th><th class="p-2 text-right">Por estimar</th><th class="p-2 w-32">Avance autorizado</th>
                                        </tr></thead>
                                        <tbody>
                                            <template x-for="c in d.conceptos" :key="c.id">
                                                <tr class="border-b hover:bg-gray-50">
                                                    <td class="p-2 font-semibold" x-text="c.clave"></td>
                                                    <td class="p-2"><span x-text="c.descripcion"></span> <span x-show="c.origen === 'aditiva'" class="rounded bg-amber-100 px-1 text-[10px] font-bold text-amber-800">EXTRAORDINARIO</span></td>
                                                    <td class="p-2 text-center" x-text="c.unidad"></td>
                                                    <td class="p-2 text-right" x-text="num(c.cantidad_original)"></td>
                                                    <td class="p-2 text-right" :class="Math.abs(c.cantidad - c.cantidad_original) > 0.00005 ? 'font-bold text-amber-700' : ''" x-text="num(c.cantidad)"></td>
                                                    <td class="p-2 text-right" x-text="money(c.precio_unitario)"></td>
                                                    <td class="p-2 text-right" x-text="money(c.importe)"></td>
                                                    <td class="p-2 text-right" x-text="num(c.estimado)"></td>
                                                    <td class="p-2 text-right" x-text="num(c.disponible)"></td>
                                                    <td class="p-2"><div class="h-3 overflow-hidden rounded bg-gray-200"><div class="h-3 bg-green-600" :style="'width:' + Math.min(100, c.avance) + '%'"></div></div><div class="text-right text-[10px]" x-text="num(c.avance, 2) + '%'"></div></td>
                                                </tr>
                                            </template>
                                        </tbody>
                                        <tfoot><tr class="bg-gray-100 font-bold"><td colspan="6" class="p-2 text-right">Total sin IVA</td><td class="p-2 text-right" x-text="money(edo.monto_vigente)"></td><td colspan="3"></td></tr></tfoot>
                                    </table>
                                </div>
                            </template>
                        </div>

                        {{-- ======================= ESTIMACIONES ======================= --}}
                        <div x-show="tab === 'estimaciones'">
                            <div class="mb-3 flex justify-between">
                                <div class="text-sm text-gray-600">Flujo: <b>borrador</b> → <b>revisada</b> (residente) → <b>autorizada</b> → <b>pagada</b>.</div>
                                <button x-show="sc.estatus === 'vigente'" @click="nuevaEstimacion()" class="rounded bg-[#083CAE] px-4 py-2 text-sm font-semibold text-white"><i class="fas fa-plus"></i> Nueva estimación</button>
                            </div>
                            <div x-show="sc.estatus !== 'vigente'" class="mb-3 rounded bg-yellow-50 p-2 text-sm text-yellow-800">Las estimaciones se registran con el contrato vigente.</div>

                            {{-- Editor --}}
                            <div x-show="est.abierto" class="mb-5 rounded-lg border-2 border-[#083CAE] bg-white p-4">
                                <div class="mb-3 flex items-center justify-between">
                                    <h4 class="font-bold text-[#083CAE]" x-text="est.id ? 'Editar estimación ' + est.numero : 'Nueva estimación'"></h4>
                                    <button @click="est.abierto = false" class="text-gray-500"><i class="fas fa-times"></i></button>
                                </div>
                                <div x-show="est.motivo_rechazo" class="mb-3 rounded bg-red-50 p-2 text-sm text-red-800"><b>Regresada:</b> <span x-text="est.motivo_rechazo"></span></div>
                                <div class="mb-3 grid grid-cols-2 gap-3 md:grid-cols-5">
                                    <div><label class="text-xs font-semibold text-gray-600">Periodo del</label><input type="date" x-model="est.periodo_inicio" @change="previsualizar()" class="w-full rounded border-gray-300 text-sm"></div>
                                    <div><label class="text-xs font-semibold text-gray-600">al</label><input type="date" x-model="est.periodo_fin" @change="previsualizar()" class="w-full rounded border-gray-300 text-sm"></div>
                                    <div><label class="text-xs font-semibold text-gray-600">Factura del contratista</label><input x-model="est.factura" placeholder="Folio o UUID" class="w-full rounded border-gray-300 text-sm"></div>
                                    <div><label class="text-xs font-semibold text-gray-600">Pena (manual)</label><input type="number" step="0.01" min="0" x-model="est.pena_manual" @change="previsualizar()" placeholder="Automática" class="w-full rounded border-gray-300 text-right text-sm"></div>
                                    <div class="flex items-end"><label class="flex items-center gap-2 text-xs"><input type="checkbox" x-model="est.soloConSaldo"> Solo conceptos con saldo</label></div>
                                </div>
                                <div class="max-h-[420px] overflow-auto">
                                    <table class="w-full text-xs">
                                        <thead class="sticky top-0 bg-gray-700 text-white"><tr>
                                            <th class="p-2 text-left">Clave</th><th class="p-2 text-left">Descripción</th><th class="p-2">Unidad</th><th class="p-2 text-right">Contratado</th>
                                            <th class="p-2 text-right">Anterior</th><th class="p-2 w-28 text-right">Esta estimación</th><th class="p-2 text-right">Acumulado</th><th class="p-2 text-right">Disponible</th><th class="p-2 text-right">Importe</th>
                                        </tr></thead>
                                        <tbody>
                                            <template x-for="c in conceptosEstimables()" :key="c.id">
                                                <tr class="border-b" :class="excede(c) ? 'bg-red-50' : ((+est.cantidades[c.id] || 0) > 0 ? 'bg-blue-50' : '')">
                                                    <td class="p-1.5 font-semibold" x-text="c.clave"></td>
                                                    <td class="p-1.5" x-text="c.descripcion"></td>
                                                    <td class="p-1.5 text-center" x-text="c.unidad"></td>
                                                    <td class="p-1.5 text-right" x-text="num(c.cantidad)"></td>
                                                    <td class="p-1.5 text-right" x-text="num(anterior(c))"></td>
                                                    <td class="p-1"><input type="number" step="0.0001" min="0" x-model="est.cantidades[c.id]" @change="previsualizar()" class="w-full rounded border-gray-300 text-right text-xs" :class="excede(c) ? 'border-red-500' : ''"></td>
                                                    <td class="p-1.5 text-right" x-text="num(anterior(c) + (+est.cantidades[c.id] || 0))"></td>
                                                    <td class="p-1.5 text-right" :class="excede(c) ? 'font-bold text-red-700' : ''" x-text="num(c.cantidad - anterior(c) - (+est.cantidades[c.id] || 0))"></td>
                                                    <td class="p-1.5 text-right" x-text="money((+est.cantidades[c.id] || 0) * c.precio_unitario)"></td>
                                                </tr>
                                            </template>
                                        </tbody>
                                    </table>
                                </div>
                                <div class="mt-4 grid grid-cols-1 gap-4 lg:grid-cols-2">
                                    <div><label class="text-xs font-semibold text-gray-600">Observaciones</label><textarea x-model="est.observaciones" rows="5" class="w-full rounded border-gray-300 text-sm"></textarea></div>
                                    <div class="rounded border border-gray-200 bg-gray-50 p-3 text-sm">
                                        <div x-show="est.error" class="mb-2 rounded bg-red-100 p-2 text-xs text-red-800" x-text="est.error"></div>
                                        <template x-if="est.calculo">
                                            <div>
                                                <div class="flex justify-between"><span>Importe de trabajos</span><b x-text="money(est.calculo.importe)"></b></div>
                                                <div class="flex justify-between"><span x-text="'IVA ' + num(sc.iva_tasa, 0) + '%'"></span><span x-text="money(est.calculo.iva)"></span></div>
                                                <div class="flex justify-between text-red-700" x-show="est.calculo.amortizacion_anticipo > 0"><span>− Amortización de anticipo (+IVA)</span><span x-text="money(est.calculo.amortizacion_anticipo + est.calculo.iva_amortizacion)"></span></div>
                                                <div class="flex justify-between text-red-700" x-show="est.calculo.fondo_garantia > 0"><span x-text="'− Fondo de garantía ' + num(sc.fondo_garantia_porcentaje, 2) + '%'"></span><span x-text="money(est.calculo.fondo_garantia)"></span></div>
                                                <div class="flex justify-between text-red-700" x-show="est.calculo.retencion_isr > 0"><span>− Retención ISR</span><span x-text="money(est.calculo.retencion_isr)"></span></div>
                                                <div class="flex justify-between text-red-700" x-show="est.calculo.retencion_iva > 0"><span>− Retención IVA</span><span x-text="money(est.calculo.retencion_iva)"></span></div>
                                                <div class="flex justify-between text-red-700" x-show="est.calculo.pena > 0 || est.calculo.dias_atraso > 0"><span x-text="'− Pena por atraso (' + est.calculo.dias_atraso + ' días' + (est.calculo.pena_manual ? ', manual' : '') + ')'"></span><span x-text="money(est.calculo.pena)"></span></div>
                                                <div class="mt-2 flex justify-between border-t pt-2 text-base font-bold text-[#083CAE]"><span>Neto a pagar</span><span x-text="money(est.calculo.neto)"></span></div>
                                                <div class="mt-1 text-xs text-gray-500" x-text="'La factura del contratista debe ser por ' + money(est.calculo.factura_total) + ' (importe + IVA − retenciones).'"></div>
                                            </div>
                                        </template>
                                        <div x-show="!est.calculo && !est.error" class="text-gray-500">Captura cantidades para ver el cálculo.</div>
                                    </div>
                                </div>
                                <div class="mt-3 flex justify-end gap-2">
                                    <button @click="est.abierto = false" class="rounded border border-gray-400 px-4 py-2 text-sm">Cerrar</button>
                                    <button @click="guardarEstimacion()" :disabled="!!est.error" class="rounded bg-[#083CAE] px-4 py-2 text-sm font-semibold text-white disabled:opacity-50"><i class="fas fa-save"></i> Guardar en borrador</button>
                                </div>
                            </div>

                            <div class="overflow-x-auto">
                                <table class="w-full text-xs">
                                    <thead class="bg-[#083CAE] text-white"><tr>
                                        <th class="p-2">No.</th><th class="p-2">Periodo</th><th class="p-2 text-right">Importe</th><th class="p-2 text-right">Amortización</th><th class="p-2 text-right">Fondo</th>
                                        <th class="p-2 text-right">Ret./Penas</th><th class="p-2 text-right">Neto</th><th class="p-2 text-right">Pagado</th><th class="p-2">Estatus</th><th class="p-2">CFDI contratista</th><th class="p-2">Acciones</th>
                                    </tr></thead>
                                    <tbody>
                                        <template x-for="e in d.estimaciones" :key="e.id">
                                            <tr class="border-b hover:bg-gray-50" :class="e.estatus === 'cancelada' ? 'text-gray-400 line-through' : ''">
                                                <td class="p-2 text-center font-bold"><span x-text="e.numero"></span><div x-show="e.origen === 'portal'" class="text-[9px] font-semibold text-purple-700" title="Capturada por el contratista en su portal">PORTAL</div></td>
                                                <td class="p-2" x-text="fecha(e.periodo_inicio) + ' – ' + fecha(e.periodo_fin)"></td>
                                                <td class="p-2 text-right" x-text="money(e.importe)"></td>
                                                <td class="p-2 text-right" x-text="money(+e.amortizacion_anticipo + +e.iva_amortizacion)"></td>
                                                <td class="p-2 text-right" x-text="money(e.fondo_garantia)"></td>
                                                <td class="p-2 text-right" x-text="money(+e.retencion_isr + +e.retencion_iva + +e.pena)"></td>
                                                <td class="p-2 text-right font-bold" x-text="money(e.neto)"></td>
                                                <td class="p-2 text-right" x-text="money(e.pagado)"></td>
                                                <td class="p-2 text-center">
                                                    <span class="rounded px-2 py-0.5 text-[10px] font-bold uppercase" :class="badgeEst(e.estatus)" x-text="e.estatus"></span>
                                                    <div class="text-[10px] text-gray-500" x-show="e.autorizada_por_nombre" x-text="'Aut. ' + e.autorizada_por_nombre"></div>
                                                    <div class="text-[10px] text-red-600" x-show="e.estatus === 'borrador' && e.motivo_rechazo" x-text="'Regresada: ' + e.motivo_rechazo"></div>
                                                </td>
                                                <td class="p-2 text-center">
                                                    <template x-if="facturaDe(e)">
                                                        <div>
                                                            <div class="font-mono text-[10px]" :title="facturaDe(e).uuid" x-text="(facturaDe(e).serie || '') + ' ' + (facturaDe(e).folio || facturaDe(e).uuid.substring(0, 8))"></div>
                                                            <span class="rounded px-1 text-[10px] font-bold" :class="badgeSat(facturaDe(e).estado_sat)" x-text="facturaDe(e).estado_sat"></span>
                                                            <div class="mt-0.5 flex justify-center gap-2">
                                                                <a :href="'/proyectos/api/facturas-subcontrato/' + facturaDe(e).id + '/xml'" class="text-gray-600" title="Descargar XML"><i class="fas fa-file-code"></i></a>
                                                                <button @click="reconsultar(facturaDe(e))" class="text-cyan-700" title="Consultar SAT"><i class="fas fa-sync"></i></button>
                                                                <button x-show="e.pagado <= 0" @click="quitarFactura(facturaDe(e))" class="text-red-600" title="Quitar"><i class="fas fa-times"></i></button>
                                                            </div>
                                                        </div>
                                                    </template>
                                                    <button x-show="!facturaDe(e) && ['revisada','autorizada'].includes(e.estatus)" @click="cargarFactura('estimacion', e)" class="rounded bg-teal-600 px-2 py-1 text-[10px] text-white"><i class="fas fa-upload"></i> Cargar XML</button>
                                                </td>
                                                <td class="p-2">
                                                    <div class="flex flex-wrap justify-center gap-1">
                                                        <a :href="'/proyectos/api/estimaciones-subcontrato/' + e.id + '/pdf'" target="_blank" class="rounded bg-gray-600 px-2 py-1 text-white" title="PDF"><i class="fas fa-file-pdf"></i></a>
                                                        <button x-show="e.estatus === 'borrador'" @click="editarEstimacion(e)" class="rounded bg-blue-600 px-2 py-1 text-white" title="Editar"><i class="fas fa-edit"></i></button>
                                                        <button x-show="e.estatus === 'borrador'" @click="accion(e, 'revisar')" class="rounded bg-cyan-600 px-2 py-1 text-white" title="Marcar revisada"><i class="fas fa-clipboard-check"></i></button>
                                                        <button x-show="e.estatus === 'revisada'" @click="accion(e, 'autorizar')" class="rounded bg-green-600 px-2 py-1 text-white" title="Autorizar"><i class="fas fa-check-double"></i></button>
                                                        <button x-show="['revisada','autorizada'].includes(e.estatus) && e.pagado <= 0" @click="accion(e, 'rechazar')" class="rounded bg-amber-500 px-2 py-1 text-white" title="Regresar a borrador"><i class="fas fa-reply"></i></button>
                                                        <button x-show="e.estatus === 'autorizada' && facturaDe(e)" @click="nuevoPago('estimacion', e)" class="rounded bg-[#083CAE] px-2 py-1 text-white" title="Pagar"><i class="fas fa-money-bill-wave"></i></button>
                                                        <button x-show="!['cancelada','pagada'].includes(e.estatus) && e.pagado <= 0" @click="accion(e, 'cancelar')" class="rounded bg-red-600 px-2 py-1 text-white" title="Cancelar"><i class="fas fa-ban"></i></button>
                                                    </div>
                                                </td>
                                            </tr>
                                        </template>
                                    </tbody>
                                </table>
                                <div x-show="!d.estimaciones?.length" class="py-6 text-center text-sm text-gray-500">Sin estimaciones.</div>
                            </div>
                        </div>

                        {{-- ======================= CONVENIOS ======================= --}}
                        <div x-show="tab === 'convenios'">
                            <div class="mb-3 flex justify-between">
                                <div class="text-sm text-gray-600">Aditivas, deductivas, conceptos extraordinarios y ampliaciones de plazo.</div>
                                <button x-show="sc.estatus === 'vigente'" @click="nuevoConvenio()" class="rounded bg-[#083CAE] px-4 py-2 text-sm font-semibold text-white"><i class="fas fa-plus"></i> Nuevo convenio</button>
                            </div>
                            <div x-show="conv.abierto" class="mb-5 rounded-lg border-2 border-[#083CAE] bg-white p-4">
                                <div class="mb-3 grid grid-cols-1 gap-3 md:grid-cols-4">
                                    <div><label class="text-xs font-semibold text-gray-600">Fecha</label><input type="date" x-model="conv.fecha" class="w-full rounded border-gray-300 text-sm"></div>
                                    <div><label class="text-xs font-semibold text-gray-600">Días de ampliación de plazo</label><input type="number" x-model.number="conv.dias_plazo" class="w-full rounded border-gray-300 text-right text-sm"></div>
                                    <div class="md:col-span-2"><label class="text-xs font-semibold text-gray-600">Motivo</label><input x-model="conv.motivo" class="w-full rounded border-gray-300 text-sm"></div>
                                </div>
                                <table class="w-full text-xs">
                                    <thead class="bg-gray-700 text-white"><tr><th class="p-2 text-left">Concepto</th><th class="p-2 text-right">Vigente</th><th class="p-2 text-right">Estimado</th><th class="p-2 w-32 text-right">Aditiva (+) / Deductiva (−)</th><th class="p-2 text-right">Nueva cantidad</th><th class="p-2 text-right">Efecto</th></tr></thead>
                                    <tbody>
                                        <template x-for="c in d.conceptos" :key="c.id">
                                            <tr class="border-b">
                                                <td class="p-1.5"><b x-text="c.clave"></b> <span x-text="c.descripcion.substring(0, 70)"></span></td>
                                                <td class="p-1.5 text-right" x-text="num(c.cantidad) + ' ' + c.unidad"></td>
                                                <td class="p-1.5 text-right" x-text="num(c.estimado)"></td>
                                                <td class="p-1"><input type="number" step="0.0001" x-model="conv.deltas[c.id]" class="w-full rounded border-gray-300 text-right text-xs"></td>
                                                <td class="p-1.5 text-right" :class="c.cantidad + (+conv.deltas[c.id] || 0) < c.estimado - 0.00005 ? 'font-bold text-red-700' : ''" x-text="num(c.cantidad + (+conv.deltas[c.id] || 0))"></td>
                                                <td class="p-1.5 text-right" x-text="money((+conv.deltas[c.id] || 0) * c.precio_unitario)"></td>
                                            </tr>
                                        </template>
                                    </tbody>
                                </table>
                                <h5 class="mb-1 mt-3 text-sm font-bold">Conceptos extraordinarios</h5>
                                <template x-for="(n, i) in conv.nuevos" :key="i">
                                    <div class="mb-1 grid grid-cols-12 gap-1">
                                        <input x-model="n.clave" placeholder="Clave" class="col-span-2 rounded border-gray-300 text-xs">
                                        <input x-model="n.descripcion" placeholder="Descripción" class="col-span-5 rounded border-gray-300 text-xs">
                                        <input x-model="n.unidad" placeholder="Unidad" class="col-span-1 rounded border-gray-300 text-xs">
                                        <input type="number" step="0.0001" x-model="n.cantidad" placeholder="Cantidad" class="col-span-1 rounded border-gray-300 text-right text-xs">
                                        <input type="number" step="0.01" x-model="n.precio_unitario" placeholder="P.U." class="col-span-2 rounded border-gray-300 text-right text-xs">
                                        <button @click="conv.nuevos.splice(i, 1)" class="col-span-1 text-red-600"><i class="fas fa-times"></i></button>
                                    </div>
                                </template>
                                <button @click="conv.nuevos.push({ clave: '', descripcion: '', unidad: '', cantidad: '', precio_unitario: '' })" class="rounded bg-gray-600 px-2 py-1 text-xs text-white"><i class="fas fa-plus"></i> Extraordinario</button>
                                <div class="mt-3 flex items-center justify-between">
                                    <div class="text-sm">Efecto en el monto: <b :class="efectoConvenio() < 0 ? 'text-red-700' : 'text-green-700'" x-text="money(efectoConvenio())"></b></div>
                                    <div class="flex gap-2"><button @click="conv.abierto = false" class="rounded border border-gray-400 px-4 py-2 text-sm">Cerrar</button><button @click="guardarConvenio()" class="rounded bg-[#083CAE] px-4 py-2 text-sm font-semibold text-white"><i class="fas fa-save"></i> Registrar convenio</button></div>
                                </div>
                            </div>
                            <table class="w-full text-xs">
                                <thead class="bg-[#083CAE] text-white"><tr><th class="p-2">No.</th><th class="p-2">Fecha</th><th class="p-2">Tipo</th><th class="p-2 text-left">Motivo</th><th class="p-2 text-right">Días</th><th class="p-2 text-right">Importe</th></tr></thead>
                                <tbody>
                                    <template x-for="c in d.convenios" :key="c.id">
                                        <tr class="border-b"><td class="p-2 text-center font-bold" x-text="c.numero"></td><td class="p-2 text-center" x-text="fecha(c.fecha)"></td><td class="p-2 text-center uppercase" x-text="c.tipo"></td><td class="p-2" x-text="c.motivo"></td><td class="p-2 text-right" x-text="c.dias_plazo"></td><td class="p-2 text-right" :class="+c.importe < 0 ? 'text-red-700' : ''" x-text="money(c.importe)"></td></tr>
                                    </template>
                                </tbody>
                            </table>
                            <div x-show="!d.convenios?.length" class="py-6 text-center text-sm text-gray-500">Sin convenios.</div>
                        </div>

                        {{-- ======================= PAGOS ======================= --}}
                        <div x-show="tab === 'pagos'">
                            <div class="mb-3 flex flex-wrap justify-end gap-2">
                                <button x-show="sc.estatus !== 'borrador' && edo.anticipo_total > 0" @click="cargarFactura('anticipo')" class="rounded border border-amber-500 px-3 py-2 text-sm font-semibold text-amber-600"><i class="fas fa-upload"></i> CFDI de anticipo</button>
                                <button x-show="sc.estatus === 'vigente' && edo.anticipo_total - edo.anticipo_pagado > 0.005" @click="nuevoPago('anticipo')" class="rounded bg-amber-500 px-3 py-2 text-sm font-semibold text-white"><i class="fas fa-hand-holding-usd"></i> Pagar anticipo</button>
                                <button x-show="sc.estatus === 'terminado' && edo.fondo_retenido - edo.fondo_devuelto > 0.005" @click="nuevoPago('devolucion_fondo')" class="rounded bg-purple-600 px-3 py-2 text-sm font-semibold text-white"><i class="fas fa-undo"></i> Devolver fondo de garantía</button>
                            </div>
                            <div x-show="pago.abierto" class="mb-5 rounded-lg border-2 border-[#083CAE] bg-white p-4">
                                <h4 class="mb-3 font-bold text-[#083CAE]" x-text="tituloPago()"></h4>
                                <div class="grid grid-cols-1 gap-3 md:grid-cols-3">
                                    <div class="md:col-span-2">
                                        <label class="text-xs font-semibold text-gray-600">Cuenta bancaria</label>
                                        <select x-model="pago.cuenta_bancaria_id" class="w-full rounded border-gray-300 text-sm">
                                            <option value="">— Selecciona —</option>
                                            <template x-for="c in d.cuentas" :key="c.id"><option :value="c.id" x-text="etiquetaCuenta(c)" :selected="String(c.id) === String(pago.cuenta_bancaria_id)"></option></template>
                                        </select>
                                    </div>
                                    <div class="flex items-end"><label class="flex items-center gap-2 text-sm"><input type="checkbox" x-model="pago.aplicar"> Aplicar ahora (sale de la cuenta)</label></div>
                                </div>
                                <div class="mb-2 text-xs text-gray-500" x-show="!pago.aplicar">Se enviará como solicitud pendiente a Tesorería; el pago cuenta cuando Tesorería lo aplique.</div>
                                <div class="mb-2 rounded bg-amber-50 p-2 text-xs text-amber-800" x-show="pago.tipo === 'devolucion_fondo' && fondoAnticipado()">
                                    La garantía vence el <b x-text="fecha(edo.fondo_liberable_desde)"></b>.
                                    <label class="ml-2 inline-flex items-center gap-1"><input type="checkbox" x-model="pago.anticipada"> Devolución anticipada (indica el motivo en observaciones)</label>
                                </div>
                                <div class="grid grid-cols-1 gap-3 md:grid-cols-5">
                                    <div><label class="text-xs font-semibold text-gray-600">Monto</label><input type="number" step="0.01" x-model="pago.monto" class="w-full rounded border-gray-300 text-right text-sm"><div class="text-[11px] text-gray-500" x-text="'Máximo ' + money(pago.maximo)"></div></div>
                                    <div><label class="text-xs font-semibold text-gray-600">Fecha</label><input type="date" x-model="pago.fecha_pago" class="w-full rounded border-gray-300 text-sm"></div>
                                    <div><label class="text-xs font-semibold text-gray-600">Forma</label><select x-model="pago.forma_pago" class="w-full rounded border-gray-300 text-sm"><option value="transferencia">Transferencia</option><option value="cheque">Cheque</option><option value="efectivo">Efectivo</option></select></div>
                                    <div><label class="text-xs font-semibold text-gray-600">Referencia</label><input x-model="pago.referencia" class="w-full rounded border-gray-300 text-sm"></div>
                                    <div><label class="text-xs font-semibold text-gray-600">Observaciones</label><input x-model="pago.observaciones" class="w-full rounded border-gray-300 text-sm"></div>
                                </div>
                                <div class="mt-3 flex justify-end gap-2"><button @click="pago.abierto = false" class="rounded border border-gray-400 px-4 py-2 text-sm">Cerrar</button><button @click="guardarPago()" class="rounded bg-[#083CAE] px-4 py-2 text-sm font-semibold text-white"><i class="fas fa-save"></i> Registrar pago</button></div>
                            </div>
                            <div x-show="d.solicitudes?.length" class="mb-4 rounded border border-amber-300 bg-amber-50 p-3">
                                <h5 class="mb-2 text-sm font-bold text-amber-800"><i class="fas fa-hourglass-half"></i> Solicitudes pendientes en Tesorería</h5>
                                <table class="w-full text-xs">
                                    <template x-for="t in d.solicitudes" :key="t.id">
                                        <tr class="border-b border-amber-200">
                                            <td class="p-1.5" x-text="t.folio"></td><td class="p-1.5" x-text="fecha(t.fecha_pago)"></td><td class="p-1.5" x-text="conceptoPago(t)"></td>
                                            <td class="p-1.5" x-text="(t.banco || '') + ' ' + ultimos(t.numero_cuenta)"></td><td class="p-1.5 text-right font-bold" x-text="money(t.monto)"></td>
                                            <td class="p-1.5 text-right"><button @click="aplicarSolicitud(t)" class="rounded bg-green-600 px-2 py-1 text-white"><i class="fas fa-check"></i> Aplicar</button>
                                                <button @click="cancelarSolicitud(t)" class="rounded bg-red-600 px-2 py-1 text-white"><i class="fas fa-times"></i></button></td>
                                        </tr>
                                    </template>
                                </table>
                            </div>
                            <table class="w-full text-xs">
                                <thead class="bg-[#083CAE] text-white"><tr><th class="p-2">Folio</th><th class="p-2">Fecha</th><th class="p-2">Concepto</th><th class="p-2">Cuenta</th><th class="p-2">Forma</th><th class="p-2">Referencia</th><th class="p-2 text-right">Monto</th><th class="p-2"></th></tr></thead>
                                <tbody>
                                    <template x-for="p in d.pagos" :key="p.id">
                                        <tr class="border-b">
                                            <td class="p-2" x-text="p.folio"></td><td class="p-2 text-center" x-text="fecha(p.fecha_pago)"></td>
                                            <td class="p-2" x-text="conceptoPago(p)"></td>
                                            <td class="p-2"><span x-text="p.banco ? p.banco + ' ' + ultimos(p.numero_cuenta) : '—'"></span><div class="text-[10px] text-gray-500" x-show="p.folio_tesoreria" x-text="'Tesorería ' + p.folio_tesoreria"></div></td>
                                            <td class="p-2 text-center capitalize" x-text="p.forma_pago"></td><td class="p-2" x-text="p.referencia || ''"></td>
                                            <td class="p-2 text-right font-bold" x-text="money(p.monto)"></td>
                                            <td class="p-2 text-center"><button @click="eliminarPago(p)" class="text-red-600" title="Eliminar"><i class="fas fa-trash"></i></button></td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                            <div x-show="!d.pagos?.length" class="py-6 text-center text-sm text-gray-500">Sin pagos.</div>
                            <div x-show="facturasAnticipo().length" class="mt-4">
                                <h5 class="mb-1 text-sm font-bold text-[#083CAE]">CFDI de anticipo</h5>
                                <template x-for="fa in facturasAnticipo()" :key="fa.id">
                                    <div class="flex items-center gap-3 border-b py-1 text-xs">
                                        <span class="font-mono" x-text="fa.uuid"></span><span x-text="fecha(fa.fecha)"></span><b x-text="money(fa.total)"></b>
                                        <span class="rounded px-1 text-[10px] font-bold" :class="badgeSat(fa.estado_sat)" x-text="fa.estado_sat"></span>
                                        <a :href="'/proyectos/api/facturas-subcontrato/' + fa.id + '/xml'" class="text-gray-600"><i class="fas fa-file-code"></i></a>
                                        <button @click="quitarFactura(fa)" class="text-red-600"><i class="fas fa-times"></i></button>
                                    </div>
                                </template>
                            </div>

                            <h4 class="mb-2 mt-6 font-bold text-[#083CAE]">Estado de cuenta</h4>
                            <div class="grid grid-cols-1 gap-x-8 gap-y-1 text-sm md:grid-cols-2">
                                <template x-for="r in filasEdo()" :key="r[0]">
                                    <div class="flex justify-between border-b border-gray-100 py-1"><span x-text="r[0]"></span><b x-text="money(r[1])"></b></div>
                                </template>
                            </div>
                        </div>

                        {{-- ======================= ÓRDENES DE TRABAJO ======================= --}}
                        <div x-show="tab === 'ordenes'">
                            <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                                <div class="text-sm text-gray-600">Instrucciones concretas al contratista: las acepta o rechaza (aquí o en su portal), reporta avance y terminación, y el residente verifica.</div>
                                <button x-show="sc.estatus === 'vigente'" @click="nuevaOrden()" class="rounded bg-[#083CAE] px-4 py-2 text-sm font-semibold text-white"><i class="fas fa-plus"></i> Nueva orden</button>
                            </div>
                            <div x-show="ot.abierto" class="mb-5 rounded-lg border-2 border-[#083CAE] bg-white p-4">
                                <div class="grid grid-cols-1 gap-3 md:grid-cols-6">
                                    <div class="md:col-span-4"><label class="text-xs font-semibold text-gray-600">Trabajo que se ordena *</label><input x-model="ot.titulo" maxlength="200" class="w-full rounded border-gray-300 text-sm"></div>
                                    <div class="md:col-span-2"><label class="text-xs font-semibold text-gray-600">Prioridad</label>
                                        <select x-model="ot.prioridad" class="w-full rounded border-gray-300 text-sm"><option value="baja">Baja</option><option value="normal">Normal</option><option value="alta">Alta</option><option value="urgente">Urgente</option></select></div>
                                    <div class="md:col-span-6"><label class="text-xs font-semibold text-gray-600">Descripción e instrucciones</label><textarea x-model="ot.descripcion" rows="3" class="w-full rounded border-gray-300 text-sm"></textarea></div>
                                    <div class="md:col-span-2"><label class="text-xs font-semibold text-gray-600">Ubicación (frente, nivel, eje)</label><input x-model="ot.ubicacion" class="w-full rounded border-gray-300 text-sm"></div>
                                    <div><label class="text-xs font-semibold text-gray-600">Inicio</label><input type="date" x-model="ot.fecha_inicio" class="w-full rounded border-gray-300 text-sm"></div>
                                    <div><label class="text-xs font-semibold text-gray-600">Fecha compromiso</label><input type="date" x-model="ot.fecha_fin" class="w-full rounded border-gray-300 text-sm"></div>
                                    <div class="md:col-span-2"><label class="text-xs font-semibold text-gray-600">Monto estimado (sin IVA, informativo)</label><input type="number" step="0.01" x-model="ot.monto_estimado" class="w-full rounded border-gray-300 text-right text-sm"></div>
                                    <div class="md:col-span-6"><label class="text-xs font-semibold text-gray-600">Observaciones</label><input x-model="ot.observaciones" class="w-full rounded border-gray-300 text-sm"></div>
                                </div>
                                <div class="mt-3 flex justify-end gap-2"><button @click="ot.abierto = false" class="rounded border border-gray-400 px-4 py-2 text-sm">Cerrar</button>
                                    <button @click="guardarOrden()" class="rounded bg-[#083CAE] px-4 py-2 text-sm font-semibold text-white"><i class="fas fa-paper-plane"></i> <span x-text="ot.id ? 'Guardar y reemitir' : 'Emitir orden'"></span></button></div>
                            </div>
                            <table class="w-full text-xs">
                                <thead class="bg-[#083CAE] text-white"><tr><th class="p-2">Folio</th><th class="p-2 text-left">Trabajo</th><th class="p-2">Prioridad</th><th class="p-2">Compromiso</th><th class="p-2">Avance</th><th class="p-2">Estatus</th><th class="p-2"></th></tr></thead>
                                <tbody>
                                    <template x-for="o in ordenes" :key="o.id">
                                        <tr class="border-b align-top hover:bg-gray-50" :class="o.status === 'cancelada' ? 'text-gray-400' : ''">
                                            <td class="p-2 font-bold" x-text="o.folio"></td>
                                            <td class="p-2">
                                                <div class="font-semibold" x-text="o.titulo"></div>
                                                <div class="text-gray-500" x-show="o.ubicacion" x-text="o.ubicacion"></div>
                                                <div class="text-red-600" x-show="o.motivo_rechazo && o.status === 'rechazada'" x-text="'Rechazo: ' + o.motivo_rechazo"></div>
                                                <div class="text-gray-600" x-show="o.reporte_contratista" x-text="'Reporte: ' + o.reporte_contratista"></div>
                                                <div class="text-amber-700" x-show="o.observaciones_verificacion" x-text="'Verificación: ' + o.observaciones_verificacion"></div>
                                                <div class="text-[10px] text-gray-400" x-text="'Emitió ' + (o.emitio || '—') + ' · ' + fecha(o.fecha_emision) + (o.regresos ? ' · ' + o.regresos + ' retrabajo(s)' : '')"></div>
                                            </td>
                                            <td class="p-2 text-center"><span class="rounded px-2 py-0.5 font-semibold" :class="{ urgente: 'bg-red-100 text-red-800', alta: 'bg-amber-100 text-amber-800', normal: 'bg-gray-100 text-gray-700', baja: 'bg-gray-50 text-gray-500' }[o.prioridad]" x-text="o.prioridad"></span></td>
                                            <td class="p-2 text-center"><span x-text="fecha(o.fecha_fin) || '—'"></span>
                                                <div x-show="o.atrasada" class="font-bold text-red-600">Vencida</div>
                                                <div x-show="o.a_tiempo === true" class="text-green-700">A tiempo</div>
                                                <div x-show="o.a_tiempo === false" class="text-red-600" x-text="'Tarde (' + fecha(o.fecha_terminacion) + ')'"></div></td>
                                            <td class="p-2 text-center"><div class="h-2 w-20 rounded bg-gray-200"><div class="h-2 rounded bg-[#083CAE]" :style="'width:' + o.avance + '%'"></div></div><span x-text="o.avance + '%'"></span></td>
                                            <td class="p-2 text-center"><span class="rounded px-2 py-0.5 font-bold uppercase" :class="badgeOt(o.status)" x-text="o.status.replace('_', ' ')"></span></td>
                                            <td class="whitespace-nowrap p-2 text-right">
                                                <a :href="'/proyectos/api/ordenes-contratista/' + o.id + '/pdf'" target="_blank" class="rounded border px-2 py-1 text-gray-700" title="PDF"><i class="fas fa-file-pdf"></i></a>
                                                <button x-show="['emitida', 'rechazada'].includes(o.status)" @click="editarOrden(o)" class="rounded border px-2 py-1 text-blue-700" title="Editar / reemitir"><i class="fas fa-edit"></i></button>
                                                <button x-show="o.status === 'emitida'" @click="accionOrden(o, 'aceptar')" class="rounded border px-2 py-1 text-green-700" title="Registrar que el contratista la aceptó"><i class="fas fa-check"></i></button>
                                                <button x-show="['aceptada', 'en_proceso'].includes(o.status)" @click="accionOrden(o, 'avance')" class="rounded border px-2 py-1 text-blue-700" title="Registrar avance"><i class="fas fa-percent"></i></button>
                                                <button x-show="['aceptada', 'en_proceso'].includes(o.status)" @click="accionOrden(o, 'terminar')" class="rounded border px-2 py-1 text-indigo-700" title="Marcar terminada"><i class="fas fa-flag-checkered"></i></button>
                                                <button x-show="o.status === 'terminada'" @click="accionOrden(o, 'verificar')" class="rounded bg-green-600 px-2 py-1 font-semibold text-white" title="Verificar"><i class="fas fa-clipboard-check"></i> Verificar</button>
                                                <button x-show="o.status === 'terminada'" @click="accionOrden(o, 'regresar')" class="rounded border border-amber-500 px-2 py-1 text-amber-700" title="Regresar por retrabajo"><i class="fas fa-undo"></i></button>
                                                <button x-show="['emitida', 'aceptada', 'rechazada', 'en_proceso'].includes(o.status)" @click="accionOrden(o, 'cancelar')" class="rounded border px-2 py-1 text-red-600" title="Cancelar"><i class="fas fa-ban"></i></button>
                                            </td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                            <div x-show="!ordenes.length" class="py-6 text-center text-sm text-gray-500">Sin órdenes de trabajo.</div>
                        </div>

                        {{-- ======================= BITÁCORA ======================= --}}
                        <div x-show="tab === 'bitacora'">
                            <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                                <div class="text-sm text-gray-600">Notas del residente y del contratista sobre este contrato. Se guardan también en la bitácora de obra del proyecto; no se editan ni se borran.</div>
                                <button x-show="['vigente', 'terminado'].includes(sc.estatus)" @click="bit.abierto = !bit.abierto" class="rounded bg-[#083CAE] px-4 py-2 text-sm font-semibold text-white"><i class="fas fa-plus"></i> Nueva nota</button>
                            </div>
                            <div x-show="bit.abierto" class="mb-5 rounded-lg border-2 border-[#083CAE] bg-white p-4">
                                <div class="grid grid-cols-1 gap-3 md:grid-cols-6">
                                    <div><label class="text-xs font-semibold text-gray-600">Tipo</label>
                                        <select x-model="bit.tipo" class="w-full rounded border-gray-300 text-sm"><template x-for="(l, k) in tiposBitacora" :key="k"><option :value="k" x-text="l"></option></template></select></div>
                                    <div><label class="text-xs font-semibold text-gray-600">Fecha</label><input type="date" x-model="bit.fecha" class="w-full rounded border-gray-300 text-sm"></div>
                                    <div class="md:col-span-4"><label class="text-xs font-semibold text-gray-600">Título *</label><input x-model="bit.titulo" maxlength="200" class="w-full rounded border-gray-300 text-sm"></div>
                                    <div class="md:col-span-6"><label class="text-xs font-semibold text-gray-600">Descripción *</label><textarea x-model="bit.descripcion" rows="3" class="w-full rounded border-gray-300 text-sm"></textarea></div>
                                    <div class="md:col-span-2"><label class="text-xs font-semibold text-gray-600">Personal</label><input x-model="bit.personal" class="w-full rounded border-gray-300 text-sm"></div>
                                    <div class="md:col-span-2"><label class="text-xs font-semibold text-gray-600">Maquinaria</label><input x-model="bit.maquinaria" class="w-full rounded border-gray-300 text-sm"></div>
                                    <div class="md:col-span-2"><label class="text-xs font-semibold text-gray-600">Materiales</label><input x-model="bit.materiales" class="w-full rounded border-gray-300 text-sm"></div>
                                    <div class="md:col-span-6"><label class="text-xs font-semibold text-gray-600">Fotos (máx. 6)</label><input type="file" accept="image/*" multiple x-ref="fotosBitacora" class="w-full text-sm"></div>
                                </div>
                                <div class="mt-3 flex justify-end gap-2"><button @click="bit.abierto = false" class="rounded border border-gray-400 px-4 py-2 text-sm">Cerrar</button>
                                    <button @click="guardarBitacora()" class="rounded bg-[#083CAE] px-4 py-2 text-sm font-semibold text-white"><i class="fas fa-save"></i> Registrar</button></div>
                            </div>
                            <div class="space-y-2">
                                <template x-for="n in bitacora" :key="n.id">
                                    <div class="rounded border bg-white p-3" :class="n.tipo === 'incidencia' ? 'border-l-4 border-l-red-500' : (n.tipo === 'acuerdo' ? 'border-l-4 border-l-amber-500' : '')">
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <div><span class="mr-1 rounded bg-gray-100 px-2 py-0.5 text-xs font-bold uppercase" x-text="tiposBitacora[n.tipo] || n.tipo"></span>
                                                <b x-text="n.titulo"></b>
                                                <span x-show="n.origen === 'portal'" class="ml-1 rounded bg-purple-100 px-1.5 text-[10px] font-semibold text-purple-700">CONTRATISTA</span></div>
                                            <div class="text-xs text-gray-500"><span x-text="fecha(n.fecha) + ' ' + n.hora + ' · ' + n.responsable"></span>
                                                <span x-show="['incidencia', 'acuerdo'].includes(n.tipo)" class="ml-2 rounded px-1.5 font-semibold" :class="['pendiente', 'en_proceso'].includes(n.estado) ? 'bg-amber-100 text-amber-800' : 'bg-green-100 text-green-800'" x-text="n.estado.replace('_', ' ')"></span>
                                                <button x-show="['incidencia', 'acuerdo'].includes(n.tipo) && ['pendiente', 'en_proceso'].includes(n.estado)" @click="cerrarNota(n)" class="ml-1 rounded border border-green-600 px-2 text-green-700">Cerrar</button></div>
                                        </div>
                                        <div class="mt-1 whitespace-pre-line text-sm" x-text="n.descripcion"></div>
                                        <div class="mt-1 text-xs text-gray-500" x-show="n.personal || n.maquinaria || n.materiales" x-text="[n.personal && 'Personal: ' + n.personal, n.maquinaria && 'Maquinaria: ' + n.maquinaria, n.materiales && 'Materiales: ' + n.materiales].filter(Boolean).join(' · ')"></div>
                                        <div class="mt-2 flex flex-wrap gap-2" x-show="n.fotos.length">
                                            <template x-for="foto in n.fotos" :key="foto.id"><a :href="foto.url" target="_blank"><img :src="foto.url" :alt="foto.nombre" class="h-20 w-20 rounded border object-cover"></a></template>
                                        </div>
                                    </div>
                                </template>
                            </div>
                            <div x-show="!bitacora.length" class="py-6 text-center text-sm text-gray-500">Sin notas en la bitácora del contrato.</div>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </section>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
function contratoApp(asignacionId) {
    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
    const hoy = () => new Date().toISOString().slice(0, 10);
    let seq = 0, timer = null;
    return {
        asignacionId, cargando: true, d: {}, sc: null, edo: {}, tab: 'contrato', f: {}, catalogo: [], panel: null, pegado: '', partidasSel: [],
        est: { abierto: false }, conv: { abierto: false }, pago: { abierto: false },
        ordenes: [], ot: { abierto: false }, bitacora: [], tiposBitacora: {}, bit: { abierto: false, tipo: 'nota', fecha: new Date().toISOString().slice(0, 10) },
        camposPct: [
            { k: 'anticipo_porcentaje', label: 'Anticipo', ayuda: 'Sobre el monto original; se amortiza en cada estimación', fijo: true },
            { k: 'fondo_garantia_porcentaje', label: 'Fondo de garantía', ayuda: 'Se retiene de cada estimación', fijo: true },
            { k: 'retencion_isr_porcentaje', label: 'Retención ISR', ayuda: 'Solo si el contratista es persona física', fijo: true },
            { k: 'retencion_iva_porcentaje', label: 'Retención IVA', ayuda: '6% en subcontratación de servicios', fijo: true },
            { k: 'iva_tasa', label: 'Tasa de IVA', ayuda: '16% general, 8% frontera', fijo: true },
            { k: 'pena_diaria_porcentaje', label: 'Pena diaria por atraso', ayuda: 'Del importe estimado, por día fuera de plazo' },
            { k: 'pena_tope_porcentaje', label: 'Tope de penas', ayuda: 'Del monto contratado' },
        ],
        get tabs() {
            return [
                { id: 'contrato', label: 'Contrato', icon: 'fas fa-file-contract' },
                { id: 'catalogo', label: 'Catálogo', icon: 'fas fa-list', count: () => (this.sc?.estatus === 'borrador' ? this.catalogo : this.d.conceptos || []).length },
                { id: 'estimaciones', label: 'Estimaciones', icon: 'fas fa-ruler-combined', count: () => (this.d.estimaciones || []).filter(e => ['borrador', 'revisada'].includes(e.estatus)).length },
                { id: 'convenios', label: 'Convenios', icon: 'fas fa-handshake', count: () => (this.d.convenios || []).length },
                { id: 'pagos', label: 'Pagos', icon: 'fas fa-money-bill-wave' },
                { id: 'ordenes', label: 'Órdenes de trabajo', icon: 'fas fa-clipboard-list', count: () => this.ordenes.filter(o => ['emitida', 'terminada'].includes(o.status) || o.atrasada).length },
                { id: 'bitacora', label: 'Bitácora', icon: 'fas fa-book', count: () => this.bitacora.filter(n => ['incidencia', 'acuerdo'].includes(n.tipo) && ['pendiente', 'en_proceso'].includes(n.estado)).length },
            ].filter(t => !['ordenes', 'bitacora'].includes(t.id) || (this.sc && this.sc.estatus !== 'borrador'));
        },

        // ---------------------------------------------------------- utilidades
        money(v) { return '$' + (Number(v) || 0).toLocaleString('es-MX', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); },
        num(v, dec = 4) { return (Number(v) || 0).toLocaleString('es-MX', { minimumFractionDigits: 0, maximumFractionDigits: dec }); },
        fecha(v) { if (!v) return ''; const [y, m, dd] = String(v).slice(0, 10).split('-'); return `${dd}/${m}/${y}`; },
        badgeContrato(s) { return { borrador: 'bg-gray-200 text-gray-700', vigente: 'bg-green-100 text-green-800', terminado: 'bg-blue-100 text-blue-800', cancelado: 'bg-red-100 text-red-800' }[s] || ''; },
        badgeEst(s) { return { borrador: 'bg-gray-200 text-gray-700', revisada: 'bg-cyan-100 text-cyan-800', autorizada: 'bg-green-100 text-green-800', pagada: 'bg-blue-100 text-blue-800', cancelada: 'bg-red-100 text-red-700' }[s] || ''; },
        ok(m) { Swal.fire({ icon: 'success', title: m, timer: 1800, showConfirmButton: false }); },
        error(m) { Swal.fire({ icon: 'error', title: 'No se pudo', text: m, confirmButtonColor: '#083CAE' }); },
        async api(method, url, body) {
            const r = await fetch(url, { method, headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token }, body: body ? JSON.stringify(body) : undefined });
            let j = {};
            try { j = await r.json(); } catch (e) { j = { success: false, message: 'Respuesta inválida del servidor (' + r.status + ')' }; }
            if (!r.ok || j.success === false) {
                const msg = j.message || (j.errors ? Object.values(j.errors).flat().join('\n') : 'Error ' + r.status);
                const err = new Error(msg); err.data = j;
                throw err;
            }
            return j;
        },
        async ejecutar(fn, mensaje) {
            try { const j = await fn(); this.ok(mensaje || j.message || 'Listo'); await this.cargar(); return j; }
            catch (e) { this.error(e.message); }
        },

        // ---------------------------------------------------------- carga
        async cargar() {
            try {
                const j = await this.api('GET', `/proyectos/api/asignaciones/${this.asignacionId}/subcontrato`);
                this.d = j; this.sc = j.subcontrato; this.edo = j.estado_cuenta || {};
                if (this.sc) {
                    const s = this.sc;
                    this.f = { objeto: s.objeto, fecha_firma: s.fecha_firma, fecha_inicio: s.fecha_inicio, fecha_fin: s.fecha_fin, fianza_anticipo: s.fianza_anticipo,
                        fianza_cumplimiento: s.fianza_cumplimiento, fianza_vicios_ocultos: s.fianza_vicios_ocultos, observaciones: s.observaciones,
                        garantia_meses: s.garantia_meses, cuenta_bancaria_id: s.cuenta_bancaria_id || '' };
                    this.camposPct.forEach(c => this.f[c.k] = Number(s[c.k]));
                    this.catalogo = (j.conceptos || []).map(c => ({ _k: ++seq, partida_id: c.partida_id, clave: c.clave, descripcion: c.descripcion, unidad: c.unidad, cantidad: c.cantidad, precio_unitario: c.precio_unitario }));
                }
                if (this.sc && this.sc.estatus !== 'borrador') await this.cargarOperacion();
            } catch (e) { this.error(e.message); }
            this.cargando = false;
        },
        editableContrato() { return this.sc && ['borrador', 'vigente'].includes(this.sc.estatus); },
        bloqueoEconomico() { return this.sc?.estatus !== 'borrador' && (this.d.estimaciones || []).some(e => e.estatus !== 'cancelada'); },

        // ---------------------------------------------------------- contrato
        async crear() {
            const a = this.d.asignacion || {};
            await this.ejecutar(() => this.api('POST', `/proyectos/api/asignaciones/${this.asignacionId}/subcontrato`, {
                objeto: [a.partida, a.seccion].filter(Boolean).join(' · ') || null, fecha_inicio: a.fecha_inicio, fecha_fin: a.fecha_fin,
                fondo_garantia_porcentaje: 5, iva_tasa: 16, pena_tope_porcentaje: 10,
            }));
            this.tab = 'contrato';
        },
        guardarContrato() { return this.ejecutar(() => this.api('PUT', `/proyectos/api/subcontratos/${this.sc.id}`, this.f)); },
        async activar() {
            const r = await Swal.fire({ icon: 'question', title: '¿Activar el contrato?', text: 'El catálogo queda fijo; los cambios posteriores van por convenio.', showCancelButton: true, confirmButtonText: 'Activar', cancelButtonText: 'Cancelar', confirmButtonColor: '#083CAE' });
            if (r.isConfirmed) await this.ejecutar(() => this.api('POST', `/proyectos/api/subcontratos/${this.sc.id}/activar`));
        },
        async cambiarEstatus(estatus) {
            const textos = { terminado: '¿Dar por terminado el contrato?', cancelado: '¿Cancelar el contrato?', vigente: '¿Reabrir el contrato?' };
            const term = estatus === 'terminado';
            const r = await Swal.fire({ icon: 'warning', title: textos[estatus], text: term ? 'Fecha del acta de entrega-recepción (desde ella corre la garantía):' : undefined,
                input: term ? 'date' : undefined, inputValue: term ? hoy() : undefined, showCancelButton: true, confirmButtonText: 'Sí', cancelButtonText: 'No', confirmButtonColor: '#083CAE' });
            if (r.isConfirmed) await this.ejecutar(() => this.api('POST', `/proyectos/api/subcontratos/${this.sc.id}/estatus`, { estatus, fecha_terminacion: term ? r.value : null }));
        },

        // ---------------------------------------------------------- catálogo
        agregarFila(r = {}) { this.catalogo.push({ _k: ++seq, partida_id: null, clave: '', descripcion: '', unidad: '', cantidad: '', precio_unitario: '', ...r }); },
        totalCatalogo() { return this.catalogo.reduce((s, r) => s + (Number(r.cantidad) || 0) * (Number(r.precio_unitario) || 0), 0); },
        numero(v) { return Number(String(v ?? '').replace(/[$\s,]/g, '')) || 0; },
        procesarPegado(reemplazar) {
            const filas = this.pegado.split(/\r?\n/).map(l => l.split('\t')).filter(c => c.join('').trim() !== '');
            if (!filas.length) return;
            if (reemplazar) this.catalogo = [];
            let n = 0;
            filas.forEach(c => {
                if (c.length < 5) return;
                const cant = this.numero(c[3]), pu = this.numero(c[4]);
                if (!cant && !pu && isNaN(Number(c[3]))) return; // encabezado
                this.agregarFila({ clave: c[0].trim(), descripcion: c[1].trim(), unidad: c[2].trim(), cantidad: cant, precio_unitario: pu }); n++;
            });
            this.pegado = ''; this.panel = null;
            if (!n) this.error('No se reconocieron filas con 5 columnas');
        },
        abrirPartidas() {
            const a = this.d.asignacion || {};
            this.partidasSel = (this.d.partidas || []).filter(p => a.partida_id ? p.id === a.partida_id : (a.seccion && p.seccion === a.seccion)).map(p => p.id);
            this.panel = this.panel === 'partidas' ? null : 'partidas';
        },
        importarPartidas() {
            const ya = new Set(this.catalogo.map(r => r.partida_id).filter(Boolean));
            (this.d.partidas || []).filter(p => this.partidasSel.includes(p.id) && !ya.has(p.id)).forEach(p => this.agregarFila({
                partida_id: p.id, clave: p.codigo, descripcion: p.descripcion || p.nombre, unidad: p.unidad, cantidad: Number(p.cantidad), precio_unitario: Number(p.precio_unitario),
            }));
            this.panel = null;
        },
        guardarCatalogo() { return this.ejecutar(() => this.api('PUT', `/proyectos/api/subcontratos/${this.sc.id}/conceptos`, { conceptos: this.catalogo })); },

        // ---------------------------------------------------------- estimaciones
        anterior(c) {
            // Estimado por otras estimaciones vivas (sin contar la que se edita)
            let v = c.estimado;
            if (this.est.id) { const l = (this.est.lineasOriginales || []).find(x => x.concepto_id === c.id); if (l) v -= Number(l.cantidad); }
            return Math.round(v * 10000) / 10000;
        },
        excede(c) { return this.anterior(c) + (Number(this.est.cantidades[c.id]) || 0) > c.cantidad + 0.00005; },
        conceptosEstimables() {
            const todos = this.d.conceptos || [];
            return this.est.soloConSaldo ? todos.filter(c => c.cantidad - this.anterior(c) > 0.00005 || Number(this.est.cantidades[c.id]) > 0) : todos;
        },
        nuevaEstimacion() {
            const ult = (this.d.estimaciones || []).filter(e => e.estatus !== 'cancelada').slice(-1)[0];
            let ini = this.sc.fecha_inicio;
            if (ult) { const x = new Date(ult.periodo_fin + 'T00:00:00'); x.setDate(x.getDate() + 1); ini = x.toISOString().slice(0, 10); }
            this.est = { abierto: true, id: null, numero: null, periodo_inicio: ini, periodo_fin: hoy() < ini ? ini : hoy(), factura: '', observaciones: '', pena_manual: '',
                cantidades: {}, lineasOriginales: [], soloConSaldo: true, calculo: null, error: null, motivo_rechazo: null };
        },
        editarEstimacion(e) {
            const cant = {}; e.lineas.forEach(l => cant[l.concepto_id] = Number(l.cantidad));
            this.est = { abierto: true, id: e.id, numero: e.numero, periodo_inicio: e.periodo_inicio, periodo_fin: e.periodo_fin, factura: e.factura || '', observaciones: e.observaciones || '',
                pena_manual: e.pena_manual ? e.pena : '', cantidades: cant, lineasOriginales: e.lineas.map(l => ({ concepto_id: l.concepto_id, cantidad: Number(l.cantidad) })),
                soloConSaldo: false, calculo: null, error: null, motivo_rechazo: e.motivo_rechazo };
            this.previsualizar();
            window.scrollTo({ top: 0, behavior: 'smooth' });
        },
        lineasEst() { return Object.entries(this.est.cantidades).filter(([, v]) => Number(v) > 0).map(([k, v]) => ({ concepto_id: Number(k), cantidad: Number(v) })); },
        previsualizar() {
            clearTimeout(timer);
            timer = setTimeout(async () => {
                const lineas = this.lineasEst();
                if (!lineas.length) { this.est.calculo = null; this.est.error = null; return; }
                try {
                    const j = await this.api('POST', `/proyectos/api/subcontratos/${this.sc.id}/estimaciones/preview`, {
                        lineas, periodo_inicio: this.est.periodo_inicio, periodo_fin: this.est.periodo_fin, estimacion_id: this.est.id, pena_manual: this.est.pena_manual });
                    this.est.calculo = j.calculo; this.est.error = null;
                } catch (e) { this.est.calculo = null; this.est.error = e.message; }
            }, 250);
        },
        async guardarEstimacion() {
            const body = { lineas: this.lineasEst(), periodo_inicio: this.est.periodo_inicio, periodo_fin: this.est.periodo_fin, factura: this.est.factura, observaciones: this.est.observaciones, pena_manual: this.est.pena_manual };
            if (!body.lineas.length) return this.error('Captura al menos una cantidad');
            const url = this.est.id ? `/proyectos/api/estimaciones-subcontrato/${this.est.id}` : `/proyectos/api/subcontratos/${this.sc.id}/estimaciones`;
            const j = await this.ejecutar(() => this.api(this.est.id ? 'PUT' : 'POST', url, body));
            if (j) this.est.abierto = false;
        },
        async accion(e, accion) {
            const titulos = { revisar: `¿Marcar la estimación ${e.numero} como revisada?`, autorizar: `¿Autorizar la estimación ${e.numero} por ${this.money(e.neto)}?`,
                rechazar: `Regresar la estimación ${e.numero} a borrador`, cancelar: `Cancelar la estimación ${e.numero}` };
            const conMotivo = ['rechazar', 'cancelar'].includes(accion);
            const r = await Swal.fire({ icon: conMotivo ? 'warning' : 'question', title: titulos[accion], input: conMotivo ? 'text' : undefined, inputPlaceholder: 'Motivo',
                inputValidator: v => accion === 'rechazar' && !v ? 'Indica el motivo' : undefined, showCancelButton: true, confirmButtonText: 'Sí', cancelButtonText: 'No', confirmButtonColor: '#083CAE' });
            if (r.isConfirmed) await this.ejecutar(() => this.api('POST', `/proyectos/api/estimaciones-subcontrato/${e.id}/${accion}`, { motivo: r.value || null }));
        },

        // ---------------------------------------------------------- convenios
        nuevoConvenio() { this.conv = { abierto: true, fecha: hoy(), dias_plazo: 0, motivo: '', deltas: {}, nuevos: [] }; },
        efectoConvenio() {
            let t = 0;
            (this.d.conceptos || []).forEach(c => t += (Number(this.conv.deltas?.[c.id]) || 0) * c.precio_unitario);
            (this.conv.nuevos || []).forEach(n => t += (Number(n.cantidad) || 0) * (Number(n.precio_unitario) || 0));
            return t;
        },
        async guardarConvenio() {
            const lineas = Object.entries(this.conv.deltas).filter(([, v]) => Number(v)).map(([k, v]) => ({ concepto_id: Number(k), cantidad: Number(v) }))
                .concat(this.conv.nuevos.filter(n => n.clave || n.descripcion).map(n => ({ nuevo: true, ...n, cantidad: Number(n.cantidad), precio_unitario: Number(n.precio_unitario) })));
            const j = await this.ejecutar(() => this.api('POST', `/proyectos/api/subcontratos/${this.sc.id}/convenios`, { fecha: this.conv.fecha, dias_plazo: this.conv.dias_plazo, motivo: this.conv.motivo, lineas }));
            if (j) this.conv.abierto = false;
        },

        // ---------------------------------------------------------- pagos
        nuevoPago(tipo, e = null) {
            const maximo = tipo === 'anticipo' ? this.edo.anticipo_total - this.edo.anticipo_pagado
                : tipo === 'devolucion_fondo' ? this.edo.fondo_retenido - this.edo.fondo_devuelto : Number(e.neto) - Number(e.pagado);
            this.pago = { abierto: true, tipo, estimacion_id: e?.id || null, numero: e?.numero, maximo: Math.round(maximo * 100) / 100, monto: (Math.round(maximo * 100) / 100).toFixed(2),
                fecha_pago: hoy(), forma_pago: 'transferencia', referencia: '', observaciones: '', cuenta_bancaria_id: this.sc.cuenta_bancaria_id || '', aplicar: true, anticipada: false };
            this.tab = 'pagos';
        },
        tituloPago() { return { anticipo: 'Pago de anticipo (con IVA)', devolucion_fondo: 'Devolución del fondo de garantía', estimacion: 'Pago de la estimación ' + this.pago.numero }[this.pago.tipo] || ''; },
        async guardarPago() {
            const { abierto, maximo, numero, ...body } = this.pago;
            if (!body.cuenta_bancaria_id) return this.error('Selecciona la cuenta bancaria');
            const j = await this.conExcepcion(extra => this.api('POST', `/proyectos/api/subcontratos/${this.sc.id}/pagos`, { ...body, ...extra }));
            if (j) this.pago.abierto = false;
        },
        // Si el contratista no está al corriente, un administrador puede autorizar el pago con motivo
        async conExcepcion(fn) {
            try { const j = await fn({}); this.ok(j.message || 'Listo'); await this.cargar(); return j; }
            catch (e) {
                if (!e.data?.cumplimiento) { this.error(e.message); return null; }
                if (!this.d.cumplimiento?.es_admin) { this.error(e.message); return null; }
                const lista = (e.data.bloqueos || []).map(b => '<li>' + String(b).replace(/</g, '&lt;') + '</li>').join('');
                const r = await Swal.fire({ icon: 'warning', title: 'Contratista no está al corriente',
                    html: '<div style="text-align:left;font-size:13px">Pendientes:<ul style="margin:6px 0 10px 18px;list-style:disc">' + lista + '</ul>Como administrador puedes autorizar el pago. Indica el motivo (queda registrado):</div>',
                    input: 'textarea', showCancelButton: true, confirmButtonText: 'Autorizar y pagar', cancelButtonText: 'Cancelar', confirmButtonColor: '#dc3545',
                    inputValidator: v => !v || !v.trim() ? 'Indica el motivo' : undefined });
                if (!r.isConfirmed) return null;
                try { const j = await fn({ excepcion_motivo: r.value.trim() }); this.ok(j.message || 'Listo'); await this.cargar(); return j; }
                catch (e2) { this.error(e2.message); return null; }
            }
        },
        async eliminarPago(p) {
            const r = await Swal.fire({ icon: 'warning', title: `¿Eliminar el pago ${p.folio}?`, showCancelButton: true, confirmButtonText: 'Eliminar', cancelButtonText: 'No', confirmButtonColor: '#dc3545' });
            if (r.isConfirmed) await this.ejecutar(() => this.api('DELETE', `/proyectos/api/pagos-subcontrato/${p.id}`));
        },
        etiquetaCuenta(c) { return `${c.banco || 'Cuenta'} ${this.ultimos(c.numero_cuenta)} · saldo ${this.money(c.saldo_actual)}`; },
        ultimos(n) { return n ? '•••' + String(n).slice(-4) : ''; },
        facturaDe(e) { return (this.d.facturas || []).find(f => f.estimacion_id === e.id) || null; },
        facturasAnticipo() { return (this.d.facturas || []).filter(f => f.tipo === 'anticipo'); },
        badgeSat(s) { return s === 'Vigente' ? 'bg-green-100 text-green-800' : (s === 'Cancelado' ? 'bg-red-100 text-red-800' : 'bg-gray-200 text-gray-700'); },
        fondoAnticipado() { return this.edo.fondo_liberable_desde && hoy() < this.edo.fondo_liberable_desde; },
        async cargarFactura(tipo, e = null) {
            const r = await Swal.fire({ title: tipo === 'anticipo' ? 'CFDI del anticipo' : `CFDI de la estimación ${e.numero}`, input: 'file',
                inputAttributes: { accept: '.xml,text/xml,application/xml' }, text: tipo === 'estimacion' ? `Debe amparar ${this.money(+e.importe + +e.iva - e.retencion_isr - e.retencion_iva)} (importe + IVA − retenciones).` : '',
                showCancelButton: true, confirmButtonText: 'Validar y cargar', cancelButtonText: 'Cancelar', confirmButtonColor: '#083CAE', inputValidator: v => !v ? 'Selecciona el XML' : undefined });
            if (!r.isConfirmed) return;
            const fd = new FormData(); fd.append('xml', r.value); fd.append('tipo', tipo); if (e) fd.append('estimacion_id', e.id);
            try {
                const res = await fetch(`/proyectos/api/subcontratos/${this.sc.id}/facturas`, { method: 'POST', headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': token }, body: fd });
                const j = await res.json().catch(() => ({ success: false, message: 'Respuesta inválida' }));
                if (!res.ok || !j.success) throw new Error(j.message || (j.errors ? Object.values(j.errors).flat().join('\n') : 'Error'));
                await Swal.fire({ icon: j.avisos?.length ? 'warning' : 'success', title: j.message, html: (j.avisos || []).map(a => '• ' + a).join('<br>'), confirmButtonColor: '#083CAE' });
                await this.cargar();
            } catch (err) { this.error(err.message); }
        },
        async quitarFactura(f) {
            const r = await Swal.fire({ icon: 'warning', title: '¿Quitar el CFDI?', text: f.uuid, showCancelButton: true, confirmButtonText: 'Quitar', cancelButtonText: 'No', confirmButtonColor: '#dc3545' });
            if (r.isConfirmed) await this.ejecutar(() => this.api('DELETE', `/proyectos/api/facturas-subcontrato/${f.id}`));
        },
        reconsultar(f) { return this.ejecutar(() => this.api('POST', `/proyectos/api/facturas-subcontrato/${f.id}/sat`)); },
        async aplicarSolicitud(t) {
            const r = await Swal.fire({ icon: 'question', title: `¿Aplicar ${t.folio} por ${this.money(t.monto)}?`, text: 'Sale de la cuenta bancaria y se registra el pago.', showCancelButton: true, confirmButtonText: 'Aplicar', cancelButtonText: 'No', confirmButtonColor: '#083CAE' });
            if (r.isConfirmed) await this.conExcepcion(extra => this.api('POST', `/proyectos/api/solicitudes-subcontrato/${t.id}/aplicar`, extra));
        },
        async cancelarSolicitud(t) {
            const r = await Swal.fire({ icon: 'warning', title: `¿Cancelar la solicitud ${t.folio}?`, showCancelButton: true, confirmButtonText: 'Cancelar solicitud', cancelButtonText: 'No', confirmButtonColor: '#dc3545' });
            if (r.isConfirmed) await this.ejecutar(() => this.api('DELETE', `/proyectos/api/solicitudes-subcontrato/${t.id}`));
        },
        // ---------------------------------------------------------- órdenes de trabajo y bitácora
        async cargarOperacion() {
            try {
                const [o, b] = await Promise.all([this.api('GET', `/proyectos/api/subcontratos/${this.sc.id}/ordenes`), this.api('GET', `/proyectos/api/subcontratos/${this.sc.id}/bitacora`)]);
                this.ordenes = o.ordenes || []; this.bitacora = b.entradas || []; this.tiposBitacora = b.tipos || {};
            } catch (e) { this.error(e.message); }
        },
        badgeOt(s) { return { emitida: 'bg-gray-200 text-gray-700', aceptada: 'bg-cyan-100 text-cyan-800', rechazada: 'bg-red-100 text-red-700', en_proceso: 'bg-blue-100 text-blue-800', terminada: 'bg-amber-100 text-amber-800', verificada: 'bg-green-100 text-green-800', cancelada: 'bg-gray-100 text-gray-400' }[s] || ''; },
        nuevaOrden() { this.ot = { abierto: true, id: null, titulo: '', descripcion: '', ubicacion: '', prioridad: 'normal', fecha_inicio: hoy(), fecha_fin: '', monto_estimado: '', observaciones: '' }; },
        editarOrden(o) {
            this.ot = { abierto: true, id: o.id, titulo: o.titulo, descripcion: o.descripcion || '', ubicacion: o.ubicacion || '', prioridad: o.prioridad, fecha_inicio: o.fecha_inicio || '',
                fecha_fin: o.fecha_fin || '', monto_estimado: o.monto_estimado ?? '', observaciones: o.observaciones || '' };
        },
        async guardarOrden() {
            const { abierto, id, ...datos } = this.ot;
            const j = await this.ejecutar(() => id ? this.api('PUT', `/proyectos/api/ordenes-contratista/${id}`, datos) : this.api('POST', `/proyectos/api/subcontratos/${this.sc.id}/ordenes`, datos));
            if (j) this.ot.abierto = false;
        },
        async accionOrden(o, accion) {
            const cfg = {
                aceptar: { title: `¿Registrar que el contratista aceptó ${o.folio}?` },
                avance: { title: 'Avance de ' + o.folio, input: 'range', inputValue: o.avance, inputAttributes: { min: 0, max: 100, step: 5 }, campo: 'avance' },
                terminar: { title: `¿Marcar ${o.folio} como terminada?`, input: 'textarea', inputPlaceholder: 'Reporte (opcional)', campo: 'reporte' },
                verificar: { title: `Verificar ${o.folio}`, input: 'textarea', inputPlaceholder: 'Observaciones de la verificación (opcional)', campo: 'observaciones' },
                regresar: { title: `Regresar ${o.folio} por retrabajo`, input: 'textarea', inputPlaceholder: 'Qué falta o qué se debe corregir', campo: 'observaciones', requerido: true },
                cancelar: { title: `¿Cancelar ${o.folio}?`, input: 'text', inputPlaceholder: 'Motivo', campo: 'motivo' },
            }[accion];
            const r = await Swal.fire({ icon: 'question', title: cfg.title, input: cfg.input, inputValue: cfg.inputValue, inputAttributes: cfg.inputAttributes, inputPlaceholder: cfg.inputPlaceholder,
                inputValidator: cfg.requerido ? (v) => !v && 'Es obligatorio' : undefined, showCancelButton: true, confirmButtonText: 'Aceptar', cancelButtonText: 'Cancelar', confirmButtonColor: '#083CAE' });
            if (!r.isConfirmed) return;
            await this.ejecutar(() => this.api('POST', `/proyectos/api/ordenes-contratista/${o.id}/${accion}`, cfg.campo ? { [cfg.campo]: r.value } : {}));
        },
        async guardarBitacora() {
            const fd = new FormData();
            ['tipo', 'fecha', 'titulo', 'descripcion', 'personal', 'maquinaria', 'materiales'].forEach(k => fd.append(k, this.bit[k] || ''));
            [...(this.$refs.fotosBitacora?.files || [])].forEach(f => fd.append('fotos[]', f));
            try {
                const r = await fetch(`/proyectos/api/subcontratos/${this.sc.id}/bitacora`, { method: 'POST', headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': token }, body: fd });
                const j = await r.json().catch(() => ({ success: false, message: 'Error ' + r.status }));
                if (!r.ok || j.success === false) throw new Error(j.message || (j.errors ? Object.values(j.errors).flat().join('\n') : 'Error ' + r.status));
                this.ok(j.message);
                this.bit = { abierto: false, tipo: 'nota', fecha: hoy() };
                if (this.$refs.fotosBitacora) this.$refs.fotosBitacora.value = '';
                await this.cargarOperacion();
            } catch (e) { this.error(e.message); }
        },
        async cerrarNota(n) {
            const r = await Swal.fire({ icon: 'question', title: 'Cerrar ' + (this.tiposBitacora[n.tipo] || '').toLowerCase(), input: 'textarea', inputPlaceholder: 'Cómo se resolvió', showCancelButton: true, confirmButtonText: 'Cerrar', cancelButtonText: 'Cancelar', confirmButtonColor: '#083CAE' });
            if (r.isConfirmed) await this.ejecutar(() => this.api('POST', `/proyectos/api/bitacora-contrato/${n.id}/estado`, { estado: 'cerrado', nota: r.value }));
        },

        conceptoPago(p) {
            if (p.tipo === 'anticipo') return 'Anticipo';
            if (p.tipo === 'devolucion_fondo') return 'Devolución de fondo de garantía';
            const e = (this.d.estimaciones || []).find(x => x.id === p.estimacion_id);
            return 'Estimación ' + (e ? e.numero : '');
        },
        filasEdo() {
            const e = this.edo;
            return [
                ['Monto original (sin IVA)', e.monto_original], ['Convenios', e.convenios], ['Monto vigente (sin IVA)', e.monto_vigente], ['Por estimar', e.por_estimar],
                ['Estimado autorizado', e.estimado_autorizado], ['Neto autorizado', e.neto_autorizado], ['Pagado por estimaciones', e.pagado_estimaciones], ['Por pagar', e.por_pagar],
                ['Anticipo total (con IVA)', e.anticipo_total], ['Anticipo pagado', e.anticipo_pagado], ['Anticipo amortizado (sin IVA)', e.anticipo_amortizado], ['Por amortizar', e.anticipo_por_amortizar],
                ['Fondo de garantía retenido', e.fondo_retenido], ['Fondo devuelto', e.fondo_devuelto], ['Penas aplicadas', e.penas], ['Retenciones', e.retenciones], ['Solicitado en Tesorería', e.en_tesoreria],
            ];
        },
    };
}
</script>
@endsection
