@extends('portal-contratista.layout')

@section('titulo', 'Portal de contratistas · ' . $contratista->nombre_comercial)

@section('contenido')
<div x-data="portalApp()" x-init="inicio()" x-cloak>
    {{-- Encabezado --}}
    <header class="bg-[#083CAE] text-white shadow">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-3 px-4 py-3">
            <div>
                <div class="text-xs opacity-80">{{ $empresa?->nombre_comercial ?? $empresa?->razon_social ?? config('app.name') }} · Portal de contratistas</div>
                <div class="text-lg font-bold">{{ $contratista->nombre_comercial }}</div>
                <div class="text-xs opacity-80">{{ $acceso->nombre }} @if($contratista->rfc) · RFC {{ $contratista->rfc }} @endif</div>
            </div>
            <div class="flex flex-wrap gap-2 text-sm">
                <button @click="vista = 'inicio'" class="rounded px-3 py-1.5" :class="vista === 'inicio' ? 'bg-white text-[#083CAE] font-semibold' : 'bg-white/10'"><i class="fas fa-home"></i> Inicio</button>
                <button @click="vista = 'cumplimiento'" class="rounded px-3 py-1.5" :class="vista === 'cumplimiento' ? 'bg-white text-[#083CAE] font-semibold' : 'bg-white/10'"><i class="fas fa-user-shield"></i> Documentos</button>
                <a href="{{ route('portal-contratista.estado-cuenta') }}" target="_blank" class="rounded bg-white/10 px-3 py-1.5"><i class="fas fa-file-invoice-dollar"></i> Estado de cuenta</a>
                <form method="POST" action="{{ route('portal-contratista.salir') }}">@csrf<button class="rounded bg-white/10 px-3 py-1.5"><i class="fas fa-sign-out-alt"></i> Salir</button></form>
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-6xl p-4">
        <div x-show="cargando" class="py-16 text-center text-gray-500"><i class="fas fa-spinner fa-spin"></i> Cargando…</div>

        {{-- ============================ INICIO ============================ --}}
        <div x-show="!cargando && vista === 'inicio'">
            <div class="mb-4 flex items-start gap-3 rounded-lg border-2 bg-white p-4" :class="claseSemaforo(r.cumplimiento?.semaforo)">
                <i class="fas fa-circle mt-1 text-2xl"></i>
                <div class="flex-1">
                    <div class="font-bold" x-text="{ verde: 'Tus documentos están al corriente', amarillo: 'Tienes documentos por vencer o en revisión', rojo: 'Te faltan documentos: tus pagos están detenidos' }[r.cumplimiento?.semaforo]"></div>
                    <ul x-show="r.cumplimiento?.bloqueos?.length" class="ml-5 mt-1 list-disc text-sm"><template x-for="b in r.cumplimiento?.bloqueos || []" :key="b"><li x-text="b"></li></template></ul>
                </div>
                <button @click="vista = 'cumplimiento'" class="rounded bg-[#083CAE] px-3 py-1.5 text-sm text-white">Ver documentos</button>
            </div>

            <h2 class="mb-2 text-lg font-bold text-[#083CAE]">Tus contratos</h2>
            <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                <template x-for="ct in r.contratos || []" :key="ct.id">
                    <button @click="abrirContrato(ct.id)" class="rounded-lg border bg-white p-4 text-left shadow-sm hover:border-[#083CAE]">
                        <div class="flex items-start justify-between gap-2">
                            <div><div class="font-bold text-[#083CAE]" x-text="ct.folio"></div><div class="text-sm text-gray-600" x-text="ct.proyecto"></div></div>
                            <span class="rounded px-2 py-0.5 text-xs font-bold uppercase" :class="ct.estatus === 'vigente' ? 'bg-green-100 text-green-800' : 'bg-blue-100 text-blue-800'" x-text="ct.estatus"></span>
                        </div>
                        <div class="mt-1 text-sm" x-text="ct.objeto"></div>
                        <div class="mt-2 h-2 rounded bg-gray-200"><div class="h-2 rounded bg-[#083CAE]" :style="'width:' + Math.min(100, ct.avance) + '%'"></div></div>
                        <div class="mt-2 grid grid-cols-3 gap-2 text-xs">
                            <div><div class="text-gray-500">Monto</div><b x-text="money(ct.monto)"></b></div>
                            <div><div class="text-gray-500">Avance</div><b x-text="num(ct.avance, 2) + '%'"></b></div>
                            <div><div class="text-gray-500">Por cobrar</div><b class="text-red-700" x-text="money(ct.por_pagar)"></b></div>
                        </div>
                        <div class="mt-2 text-xs text-gray-500"><span x-text="'Plazo al ' + fecha(ct.fin_vigente)"></span>
                            <span x-show="ct.en_tesoreria > 0" class="ml-2 font-semibold text-amber-700" x-text="money(ct.en_tesoreria) + ' en proceso de pago'"></span>
                            <span x-show="ct.ot_pendientes" class="ml-2 rounded bg-red-600 px-1.5 font-semibold text-white" x-text="ct.ot_pendientes + ' orden(es) por responder'"></span></div>
                    </button>
                </template>
            </div>
            <div x-show="!(r.contratos || []).length" class="rounded bg-white p-6 text-center text-gray-500">No tienes contratos vigentes.</div>
        </div>

        {{-- ============================ CONTRATO ============================ --}}
        <div x-show="!cargando && vista === 'contrato' && c.contrato">
            <button @click="vista = 'inicio'" class="mb-2 text-sm text-blue-700"><i class="fas fa-arrow-left"></i> Mis contratos</button>
            <div class="mb-3 rounded-lg bg-white p-4 shadow-sm">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div><div class="text-xl font-bold text-[#083CAE]" x-text="c.contrato?.folio"></div><div class="text-sm text-gray-600" x-text="c.contrato?.proyecto + ' · ' + (c.contrato?.objeto || '')"></div></div>
                    <div class="text-right text-xs text-gray-600"><div x-text="'Plazo: ' + fecha(c.contrato?.fecha_inicio) + ' al ' + fecha(c.estado_cuenta?.fin_vigente)"></div>
                        <div x-text="'Anticipo ' + c.contrato?.anticipo_porcentaje + '% · Fondo de garantía ' + c.contrato?.fondo_garantia_porcentaje + '% · IVA ' + c.contrato?.iva_tasa + '%'"></div></div>
                </div>
                <div class="mt-3 grid grid-cols-2 gap-2 text-sm md:grid-cols-5">
                    <div class="rounded bg-gray-50 p-2"><div class="text-xs text-gray-500">Monto vigente</div><b x-text="money(c.estado_cuenta?.monto_vigente)"></b></div>
                    <div class="rounded bg-gray-50 p-2"><div class="text-xs text-gray-500">Estimado autorizado</div><b x-text="money(c.estado_cuenta?.estimado_autorizado)"></b><div class="text-xs" x-text="num(c.estado_cuenta?.avance_fisico, 2) + '%'"></div></div>
                    <div class="rounded bg-gray-50 p-2"><div class="text-xs text-gray-500">Por estimar</div><b x-text="money(c.estado_cuenta?.por_estimar)"></b></div>
                    <div class="rounded bg-gray-50 p-2"><div class="text-xs text-gray-500">Fondo retenido</div><b x-text="money((c.estado_cuenta?.fondo_retenido || 0) - (c.estado_cuenta?.fondo_devuelto || 0))"></b></div>
                    <div class="rounded border-2 border-red-500 p-2"><div class="text-xs text-gray-500">Por cobrar</div><b class="text-red-700" x-text="money(c.estado_cuenta?.por_pagar)"></b>
                        <div class="text-xs text-amber-700" x-show="c.estado_cuenta?.en_tesoreria > 0" x-text="money(c.estado_cuenta?.en_tesoreria) + ' en proceso'"></div></div>
                </div>
            </div>

            <div class="mb-3 flex flex-wrap gap-2">
                <template x-for="t in pestanas()" :key="t.id">
                    <button @click="tab = t.id" class="rounded px-3 py-2 text-sm font-semibold" :class="tab === t.id ? 'bg-[#083CAE] text-white' : 'bg-white text-gray-700 shadow-sm'">
                        <i :class="t.icon"></i> <span x-text="t.label"></span>
                        <span x-show="t.n" class="ml-1 rounded-full bg-red-600 px-1.5 text-xs text-white" x-text="t.n"></span>
                    </button>
                </template>
            </div>

            {{-- Estimaciones --}}
            <div x-show="tab === 'estimaciones'">
                <div class="mb-2 flex justify-end"><button x-show="c.contrato?.estatus === 'vigente' && !est.abierto" @click="nuevaEstimacion()" class="rounded bg-[#083CAE] px-4 py-2 text-sm font-semibold text-white"><i class="fas fa-plus"></i> Capturar estimación</button></div>

                <div x-show="est.abierto" class="mb-4 rounded-lg border-2 border-[#083CAE] bg-white p-4">
                    <div class="mb-2 font-bold" x-text="est.id ? 'Corregir estimación ' + est.numero : 'Nueva estimación'"></div>
                    <div x-show="est.motivo_rechazo" class="mb-2 rounded bg-red-50 p-2 text-sm text-red-700" x-text="'Te la regresaron: ' + est.motivo_rechazo"></div>
                    <div class="mb-3 grid grid-cols-2 gap-3 md:grid-cols-4">
                        <div><label class="text-xs font-semibold text-gray-600">Periodo del</label><input type="date" x-model="est.periodo_inicio" class="w-full rounded border-gray-300 text-sm"></div>
                        <div><label class="text-xs font-semibold text-gray-600">al</label><input type="date" x-model="est.periodo_fin" class="w-full rounded border-gray-300 text-sm"></div>
                        <div class="col-span-2"><label class="text-xs font-semibold text-gray-600">Observaciones</label><input x-model="est.observaciones" class="w-full rounded border-gray-300 text-sm"></div>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-xs">
                            <thead class="bg-gray-700 text-white"><tr><th class="p-2 text-left">Concepto</th><th class="p-2 text-right">Contratado</th><th class="p-2 text-right">Disponible</th><th class="p-2 text-right">P.U.</th><th class="w-28 p-2 text-right">Cantidad</th><th class="p-2 text-right">Importe</th></tr></thead>
                            <tbody>
                                <template x-for="k in c.conceptos" :key="k.id">
                                    <tr class="border-b" x-show="!est.soloDisponibles || disponible(k) > 0 || est.cant[k.id]">
                                        <td class="p-1.5"><b x-text="k.clave"></b> <span x-text="k.descripcion"></span></td>
                                        <td class="p-1.5 text-right" x-text="num(k.cantidad, 4) + ' ' + k.unidad"></td>
                                        <td class="p-1.5 text-right" x-text="num(disponible(k), 4)"></td>
                                        <td class="p-1.5 text-right" x-text="money(k.precio_unitario)"></td>
                                        <td class="p-1"><input type="number" step="0.0001" min="0" x-model="est.cant[k.id]" @input="est.calculo = null" class="w-full rounded border-gray-300 text-right text-xs" :class="+est.cant[k.id] > disponible(k) + 0.00005 ? 'border-red-500 bg-red-50' : ''"></td>
                                        <td class="p-1.5 text-right" x-text="money((+est.cant[k.id] || 0) * k.precio_unitario)"></td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                    <label class="mt-1 flex items-center gap-1 text-xs"><input type="checkbox" x-model="est.soloDisponibles"> Solo conceptos con cantidad disponible</label>

                    <div x-show="est.calculo" class="mt-3 grid grid-cols-2 gap-x-6 gap-y-1 rounded bg-gray-50 p-3 text-sm md:grid-cols-3">
                        <template x-for="f in filasCalculo()" :key="f[0]"><div class="flex justify-between"><span x-text="f[0]"></span><b :class="f[2] || ''" x-text="money(f[1])"></b></div></template>
                        <div class="col-span-full text-xs text-gray-600" x-show="est.calculo?.dias_atraso > 0" x-text="'Atraso de ' + est.calculo?.dias_atraso + ' días respecto al plazo vigente'"></div>
                        <div class="col-span-full text-xs text-gray-600" x-text="'Tu factura de esta estimación deberá ser por ' + money(est.calculo?.factura_total) + ' (subtotal ' + money(est.calculo?.importe) + ' + IVA − retenciones)'"></div>
                    </div>
                    <div class="mt-3 flex flex-wrap justify-end gap-2">
                        <button @click="est.abierto = false" class="rounded border border-gray-400 px-4 py-2 text-sm">Cerrar</button>
                        <button @click="calcular()" class="rounded border border-[#083CAE] px-4 py-2 text-sm font-semibold text-[#083CAE]"><i class="fas fa-calculator"></i> Calcular</button>
                        <button @click="guardarEstimacion()" :disabled="!est.calculo" class="rounded bg-[#083CAE] px-4 py-2 text-sm font-semibold text-white disabled:opacity-40"><i class="fas fa-paper-plane"></i> Enviar a revisión</button>
                    </div>
                </div>

                <div class="overflow-x-auto rounded bg-white shadow-sm">
                    <table class="w-full text-sm">
                        <thead class="bg-[#083CAE] text-xs text-white"><tr><th class="p-2">No.</th><th class="p-2">Periodo</th><th class="p-2 text-right">Importe</th><th class="p-2 text-right">Neto a pagar</th><th class="p-2 text-right">Pagado</th><th class="p-2">Estatus</th><th class="p-2">Factura</th><th class="p-2"></th></tr></thead>
                        <tbody>
                            <template x-for="e in c.estimaciones" :key="e.id">
                                <tr class="border-b" :class="e.estatus === 'cancelada' ? 'text-gray-400 line-through' : ''">
                                    <td class="p-2 text-center font-bold" x-text="e.numero"></td>
                                    <td class="p-2 text-xs" x-text="fecha(e.periodo_inicio) + ' – ' + fecha(e.periodo_fin)"></td>
                                    <td class="p-2 text-right" x-text="money(e.importe)"></td>
                                    <td class="p-2 text-right font-semibold" x-text="money(e.neto)"></td>
                                    <td class="p-2 text-right" x-text="money(e.pagado)"></td>
                                    <td class="p-2 text-center"><span class="rounded px-2 py-0.5 text-xs font-bold uppercase" :class="badgeEst(e.estatus)" x-text="textoEst(e.estatus)"></span>
                                        <div x-show="e.estatus === 'borrador' && e.motivo_rechazo" class="text-[10px] text-red-600" x-text="'Regresada: ' + e.motivo_rechazo"></div></td>
                                    <td class="p-2 text-center text-xs"><span x-show="e.factura" x-text="e.factura"></span>
                                        <button x-show="!e.factura && ['revisada', 'autorizada'].includes(e.estatus)" @click="subirFactura('estimacion', e)" class="rounded bg-amber-500 px-2 py-1 font-semibold text-white"><i class="fas fa-upload"></i> XML</button>
                                        <span x-show="!e.factura && e.estatus === 'borrador'" class="text-gray-400">al revisarse</span></td>
                                    <td class="whitespace-nowrap p-2 text-right">
                                        <a :href="'/portal-contratista/estimaciones/' + e.id + '/pdf'" target="_blank" class="rounded border px-2 py-1 text-gray-700"><i class="fas fa-file-pdf"></i></a>
                                        <button x-show="e.estatus === 'borrador' && c.contrato?.estatus === 'vigente'" @click="editarEstimacion(e)" class="rounded border px-2 py-1 text-blue-700"><i class="fas fa-edit"></i></button>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                    <div x-show="!c.estimaciones?.length" class="p-6 text-center text-sm text-gray-500">Aún no hay estimaciones.</div>
                </div>
                <p class="mt-2 text-xs text-gray-500">Flujo: capturas la estimación → el residente la revisa → cargas tu factura (XML) → se autoriza → se programa el pago. Si te la regresan, corrígela y vuelve a enviarla.</p>
            </div>

            {{-- Facturas --}}
            <div x-show="tab === 'facturas'">
                <div class="mb-2 flex justify-end"><button x-show="c.anticipo_por_facturar > 0" @click="subirFactura('anticipo')" class="rounded bg-amber-500 px-4 py-2 text-sm font-semibold text-white"><i class="fas fa-upload"></i> Factura del anticipo (<span x-text="money(c.anticipo_por_facturar)"></span>)</button></div>
                <div class="overflow-x-auto rounded bg-white shadow-sm">
                    <table class="w-full text-sm">
                        <thead class="bg-[#083CAE] text-xs text-white"><tr><th class="p-2">Tipo</th><th class="p-2">Serie / folio</th><th class="p-2">UUID</th><th class="p-2">Fecha</th><th class="p-2 text-right">Total</th><th class="p-2">SAT</th></tr></thead>
                        <tbody>
                            <template x-for="f in c.facturas" :key="f.id">
                                <tr class="border-b"><td class="p-2 text-center" x-text="f.tipo === 'anticipo' ? 'Anticipo' : 'Estimación ' + numeroEst(f.estimacion_id)"></td><td class="p-2 text-center" x-text="((f.serie || '') + ' ' + (f.folio || '')).trim() || '—'"></td>
                                    <td class="p-2 font-mono text-[10px]" x-text="f.uuid"></td><td class="p-2 text-center" x-text="fecha(f.fecha)"></td><td class="p-2 text-right" x-text="money(f.total)"></td>
                                    <td class="p-2 text-center"><span class="rounded px-2 py-0.5 text-xs font-semibold" :class="f.estado_sat === 'Vigente' ? 'bg-green-100 text-green-800' : 'bg-amber-100 text-amber-800'" x-text="f.estado_sat || 'Sin verificar'"></span></td></tr>
                            </template>
                        </tbody>
                    </table>
                    <div x-show="!c.facturas?.length" class="p-6 text-center text-sm text-gray-500">Sin facturas.</div>
                </div>
                <p class="mt-2 text-xs text-gray-500">Se valida que el XML esté emitido por tu RFC a nombre de la empresa, que los importes coincidan con la estimación y que esté vigente ante el SAT.</p>
            </div>

            {{-- Órdenes de trabajo --}}
            <div x-show="tab === 'ordenes'">
                <div class="space-y-2">
                    <template x-for="o in c.ordenes" :key="o.id">
                        <div class="rounded-lg border bg-white p-3 shadow-sm" :class="o.status === 'emitida' ? 'border-l-4 border-l-red-500' : ''">
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <div><b x-text="o.folio"></b> · <span class="font-semibold" x-text="o.titulo"></span>
                                    <span class="ml-1 rounded px-1.5 text-xs font-semibold" :class="{ urgente: 'bg-red-100 text-red-800', alta: 'bg-amber-100 text-amber-800' }[o.prioridad] || 'bg-gray-100 text-gray-600'" x-text="o.prioridad"></span>
                                    <div class="text-xs text-gray-600" x-text="[o.ubicacion, o.fecha_inicio && 'Inicio ' + fecha(o.fecha_inicio), o.fecha_fin && 'Compromiso ' + fecha(o.fecha_fin)].filter(Boolean).join(' · ')"></div></div>
                                <span class="rounded px-2 py-0.5 text-xs font-bold uppercase" :class="badgeOt(o.status)" x-text="o.status.replace('_', ' ')"></span>
                            </div>
                            <div x-show="o.descripcion" class="mt-1 whitespace-pre-line text-sm" x-text="o.descripcion"></div>
                            <div x-show="o.atrasada" class="mt-1 text-xs font-bold text-red-600">Fecha compromiso vencida</div>
                            <div x-show="o.status === 'rechazada' && o.motivo_rechazo" class="mt-1 rounded bg-gray-50 p-2 text-xs text-gray-700" x-text="'Rechazaste esta orden: ' + o.motivo_rechazo + '. El residente puede corregirla y volver a enviarla.'"></div>
                            <div x-show="o.observaciones_verificacion" class="mt-1 rounded bg-amber-50 p-2 text-xs text-amber-800" x-text="'Observaciones del residente: ' + o.observaciones_verificacion"></div>
                            <div x-show="['aceptada', 'en_proceso', 'terminada', 'verificada'].includes(o.status)" class="mt-2 flex items-center gap-2 text-xs"><div class="h-2 w-40 rounded bg-gray-200"><div class="h-2 rounded bg-[#083CAE]" :style="'width:' + o.avance + '%'"></div></div><span x-text="o.avance + '%'"></span></div>
                            <div class="mt-2 flex flex-wrap gap-2">
                                <button x-show="o.status === 'emitida'" @click="accionOrden(o, 'aceptar')" class="rounded bg-green-600 px-3 py-1.5 text-sm font-semibold text-white"><i class="fas fa-check"></i> Aceptar</button>
                                <button x-show="o.status === 'emitida'" @click="accionOrden(o, 'rechazar')" class="rounded border border-red-500 px-3 py-1.5 text-sm text-red-600"><i class="fas fa-times"></i> Rechazar</button>
                                <button x-show="['aceptada', 'en_proceso'].includes(o.status)" @click="accionOrden(o, 'avance')" class="rounded border border-[#083CAE] px-3 py-1.5 text-sm text-[#083CAE]"><i class="fas fa-percent"></i> Reportar avance</button>
                                <button x-show="['aceptada', 'en_proceso'].includes(o.status)" @click="accionOrden(o, 'terminar')" class="rounded bg-[#083CAE] px-3 py-1.5 text-sm font-semibold text-white"><i class="fas fa-flag-checkered"></i> Terminé</button>
                            </div>
                        </div>
                    </template>
                </div>
                <div x-show="!c.ordenes?.length" class="rounded bg-white p-6 text-center text-sm text-gray-500">Sin órdenes de trabajo.</div>
            </div>

            {{-- Bitácora --}}
            <div x-show="tab === 'bitacora'">
                <div class="mb-3 rounded-lg bg-white p-4 shadow-sm">
                    <div class="mb-2 font-bold">Nueva nota</div>
                    <div class="grid grid-cols-1 gap-3 md:grid-cols-4">
                        <div><label class="text-xs font-semibold text-gray-600">Tipo</label><select x-model="bit.tipo" class="w-full rounded border-gray-300 text-sm"><option value="actividad">Actividad</option><option value="incidencia">Incidencia</option><option value="nota">Nota</option></select></div>
                        <div><label class="text-xs font-semibold text-gray-600">Fecha</label><input type="date" x-model="bit.fecha" class="w-full rounded border-gray-300 text-sm"></div>
                        <div class="md:col-span-2"><label class="text-xs font-semibold text-gray-600">Título</label><input x-model="bit.titulo" maxlength="200" class="w-full rounded border-gray-300 text-sm"></div>
                        <div class="md:col-span-4"><label class="text-xs font-semibold text-gray-600">Descripción</label><textarea x-model="bit.descripcion" rows="3" class="w-full rounded border-gray-300 text-sm"></textarea></div>
                        <div><label class="text-xs font-semibold text-gray-600">Personal en obra</label><input x-model="bit.personal" class="w-full rounded border-gray-300 text-sm"></div>
                        <div><label class="text-xs font-semibold text-gray-600">Maquinaria</label><input x-model="bit.maquinaria" class="w-full rounded border-gray-300 text-sm"></div>
                        <div class="md:col-span-2"><label class="text-xs font-semibold text-gray-600">Fotos (máx. 6)</label><input type="file" accept="image/*" multiple x-ref="fotos" class="w-full text-sm"></div>
                    </div>
                    <div class="mt-3 text-right"><button @click="guardarNota()" :disabled="enviando" class="rounded bg-[#083CAE] px-4 py-2 text-sm font-semibold text-white disabled:opacity-50"><i class="fas fa-save"></i> Registrar en bitácora</button></div>
                </div>
                <div class="space-y-2">
                    <template x-for="n in c.bitacora" :key="n.id">
                        <div class="rounded border bg-white p-3" :class="n.tipo === 'incidencia' ? 'border-l-4 border-l-red-500' : (n.tipo === 'acuerdo' ? 'border-l-4 border-l-amber-500' : '')">
                            <div class="flex flex-wrap justify-between gap-2"><div><span class="mr-1 rounded bg-gray-100 px-2 py-0.5 text-xs font-bold uppercase" x-text="c.tipos_bitacora?.[n.tipo] || n.tipo"></span><b x-text="n.titulo"></b></div>
                                <div class="text-xs text-gray-500" x-text="fecha(n.fecha) + ' ' + n.hora + ' · ' + n.responsable + (['incidencia', 'acuerdo'].includes(n.tipo) ? ' · ' + n.estado.replace('_', ' ') : '')"></div></div>
                            <div class="mt-1 whitespace-pre-line text-sm" x-text="n.descripcion"></div>
                            <div class="mt-2 flex flex-wrap gap-2" x-show="n.fotos.length"><template x-for="f in n.fotos" :key="f.id"><a :href="f.url" target="_blank"><img :src="f.url" class="h-20 w-20 rounded border object-cover"></a></template></div>
                        </div>
                    </template>
                </div>
                <div x-show="!c.bitacora?.length" class="rounded bg-white p-6 text-center text-sm text-gray-500">Sin notas.</div>
            </div>

            {{-- Pagos --}}
            <div x-show="tab === 'pagos'">
                <div class="overflow-x-auto rounded bg-white shadow-sm">
                    <table class="w-full text-sm">
                        <thead class="bg-[#083CAE] text-xs text-white"><tr><th class="p-2">Fecha</th><th class="p-2 text-left">Concepto</th><th class="p-2">Forma</th><th class="p-2">Referencia</th><th class="p-2 text-right">Monto</th></tr></thead>
                        <tbody>
                            <template x-for="p in c.pagos" :key="p.id">
                                <tr class="border-b"><td class="p-2 text-center" x-text="fecha(p.fecha_pago)"></td><td class="p-2" x-text="{ anticipo: 'Anticipo', devolucion_fondo: 'Devolución de fondo de garantía' }[p.tipo] || 'Estimación ' + numeroEst(p.estimacion_id)"></td>
                                    <td class="p-2 text-center capitalize" x-text="p.forma_pago"></td><td class="p-2 text-center" x-text="p.referencia || '—'"></td><td class="p-2 text-right font-semibold" x-text="money(p.monto)"></td></tr>
                            </template>
                        </tbody>
                    </table>
                    <div x-show="!c.pagos?.length" class="p-6 text-center text-sm text-gray-500">Sin pagos registrados.</div>
                </div>
            </div>
        </div>

        {{-- ============================ CUMPLIMIENTO ============================ --}}
        <div x-show="!cargando && vista === 'cumplimiento'">
            <h2 class="mb-1 text-lg font-bold text-[#083CAE]">Documentos de cumplimiento</h2>
            <p class="mb-3 text-sm text-gray-600">Lo que exige la ley para subcontratar obra: REPSE, opiniones de cumplimiento (SAT, IMSS, Infonavit), pago de cuotas, ICSOE/SISUB y SIROC. Lo que subes queda en revisión hasta que la empresa lo apruebe.</p>

            <div x-show="doc.abierto" class="mb-4 rounded-lg border-2 border-[#083CAE] bg-white p-4">
                <div class="mb-2 font-bold" x-text="'Subir: ' + (doc.req?.nombre || '') + (doc.req?.contrato ? ' · contrato ' + doc.req.contrato : '')"></div>
                <div class="mb-2 text-xs text-gray-600" x-show="doc.req?.ayuda" x-text="doc.req?.ayuda"></div>
                <div class="grid grid-cols-1 gap-3 md:grid-cols-4">
                    <div x-show="doc.req?.periodicidad === 'vigencia'"><label class="text-xs font-semibold text-gray-600">Fecha de emisión</label><input type="date" x-model="doc.fecha_emision" class="w-full rounded border-gray-300 text-sm"></div>
                    <div x-show="doc.req?.periodicidad === 'vigencia'"><label class="text-xs font-semibold text-gray-600">Vence <span class="font-normal" x-show="doc.req?.dias" x-text="'(si lo dejas vacío: ' + doc.req?.dias + ' días)'"></span></label><input type="date" x-model="doc.fecha_vencimiento" class="w-full rounded border-gray-300 text-sm"></div>
                    <div x-show="['mensual', 'cuatrimestral'].includes(doc.req?.periodicidad)"><label class="text-xs font-semibold text-gray-600" x-text="doc.req?.periodicidad === 'mensual' ? 'Mes que ampara (AAAA-MM)' : 'Cuatrimestre (AAAA-C1/C2/C3)'"></label><input x-model="doc.periodo" class="w-full rounded border-gray-300 text-sm"></div>
                    <div x-show="doc.req?.folio_label"><label class="text-xs font-semibold text-gray-600" x-text="doc.req?.folio_label"></label><input x-model="doc.folio" class="w-full rounded border-gray-300 text-sm"></div>
                    <div x-show="doc.req?.pide_resultado"><label class="text-xs font-semibold text-gray-600">Resultado</label><select x-model="doc.resultado" class="w-full rounded border-gray-300 text-sm"><option value="positiva">Positiva</option><option value="negativa">Negativa</option></select></div>
                    <div class="md:col-span-2"><label class="text-xs font-semibold text-gray-600">Archivo (PDF, imagen, XML o ZIP; máx. 10 MB)</label><input type="file" x-ref="archivoDoc" class="w-full text-sm"></div>
                </div>
                <div class="mt-3 flex justify-end gap-2"><button @click="doc.abierto = false" class="rounded border border-gray-400 px-4 py-2 text-sm">Cerrar</button>
                    <button @click="subirDocumento()" :disabled="enviando" class="rounded bg-[#083CAE] px-4 py-2 text-sm font-semibold text-white disabled:opacity-50"><i class="fas fa-upload"></i> Enviar</button></div>
            </div>

            <div class="overflow-x-auto rounded bg-white shadow-sm">
                <table class="w-full text-sm">
                    <thead class="bg-[#083CAE] text-xs text-white"><tr><th class="p-2 text-left">Requisito</th><th class="p-2">Periodo</th><th class="p-2">Estado</th><th class="p-2 text-left">Documento</th><th class="p-2"></th></tr></thead>
                    <tbody>
                        <template x-for="q in (r.cumplimiento?.requisitos || []).filter(x => x.estado !== 'no_aplica')" :key="q.clave + (q.subcontrato_id || '')">
                            <tr class="border-b align-top">
                                <td class="p-2"><b x-text="q.nombre"></b> <i x-show="q.bloquea" class="fas fa-lock text-xs text-red-500" title="Sin él no se te puede pagar"></i>
                                    <div class="text-xs text-gray-500" x-show="q.contrato" x-text="'Contrato ' + q.contrato"></div></td>
                                <td class="p-2 text-center text-xs" x-text="q.periodo || (q.vence ? 'Vence ' + fecha(q.vence) : '—')"></td>
                                <td class="p-2 text-center"><span class="rounded px-2 py-0.5 text-xs font-semibold" :class="claseEstado(q.estado)" x-text="r.etiquetas?.[q.estado] || q.estado"></span></td>
                                <td class="p-2 text-xs">
                                    <template x-if="q.documento"><div><a :href="'/portal-contratista/documentos/' + q.documento.id" target="_blank" class="text-blue-700" x-text="q.documento.nombre_original"></a>
                                        <div x-show="q.documento.estatus === 'rechazado'" class="text-red-600" x-text="'Rechazado: ' + (q.documento.motivo_rechazo || '')"></div></div></template>
                                    <template x-if="q.pendiente"><div class="text-blue-700" x-text="'En revisión: ' + q.pendiente.nombre_original"></div></template>
                                </td>
                                <td class="p-2 text-right"><button @click="abrirDocumento(q)" class="rounded bg-[#083CAE] px-3 py-1 text-xs font-semibold text-white"><i class="fas fa-upload"></i> Subir</button></td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>

<script>
function portalApp() {
    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
    const hoy = () => new Date().toISOString().slice(0, 10);
    return {
        cargando: true, vista: 'inicio', tab: 'estimaciones', r: {}, c: {}, est: { abierto: false, cant: {} }, bit: { tipo: 'actividad', fecha: hoy() }, doc: { abierto: false }, enviando: false,
        money(v) { return '$' + (Number(v) || 0).toLocaleString('es-MX', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); },
        num(v, dec = 2) { return (Number(v) || 0).toLocaleString('es-MX', { minimumFractionDigits: 0, maximumFractionDigits: dec }); },
        fecha(v) { if (!v) return ''; const [y, m, dd] = String(v).slice(0, 10).split('-'); return `${dd}/${m}/${y}`; },
        claseSemaforo(s) { return { verde: 'border-green-600 text-green-700', amarillo: 'border-amber-500 text-amber-700', rojo: 'border-red-600 text-red-700' }[s] || 'border-gray-200'; },
        claseEstado(e) { return { vigente: 'bg-green-100 text-green-800', por_vencer: 'bg-amber-100 text-amber-800', vencido: 'bg-red-100 text-red-800', faltante: 'bg-red-100 text-red-800',
            en_revision: 'bg-blue-100 text-blue-800', rechazado: 'bg-red-200 text-red-900', negativa: 'bg-red-200 text-red-900' }[e] || 'bg-gray-100'; },
        badgeEst(s) { return { borrador: 'bg-gray-200 text-gray-700', revisada: 'bg-cyan-100 text-cyan-800', autorizada: 'bg-green-100 text-green-800', pagada: 'bg-blue-100 text-blue-800', cancelada: 'bg-red-100 text-red-700' }[s] || ''; },
        textoEst(s) { return { borrador: 'En captura / revisión', revisada: 'Revisada', autorizada: 'Autorizada', pagada: 'Pagada', cancelada: 'Cancelada' }[s] || s; },
        badgeOt(s) { return { emitida: 'bg-red-100 text-red-700', aceptada: 'bg-cyan-100 text-cyan-800', rechazada: 'bg-gray-200 text-gray-600', en_proceso: 'bg-blue-100 text-blue-800', terminada: 'bg-amber-100 text-amber-800', verificada: 'bg-green-100 text-green-800', cancelada: 'bg-gray-100 text-gray-400' }[s] || ''; },
        numeroEst(id) { return (this.c.estimaciones || []).find(e => e.id === id)?.numero ?? ''; },
        ok(m) { Swal.fire({ icon: 'success', title: m, timer: 2200, showConfirmButton: false }); },
        error(m) { Swal.fire({ icon: 'error', title: 'No se pudo', text: m, confirmButtonColor: '#083CAE' }); },
        async api(method, url, body, form = false) {
            const headers = { 'Accept': 'application/json', 'X-CSRF-TOKEN': token };
            if (!form) headers['Content-Type'] = 'application/json';
            const r = await fetch(url, { method, headers, body: form ? body : (body ? JSON.stringify(body) : undefined) });
            if (r.status === 401 || r.status === 419) { window.location.reload(); throw new Error('Tu sesión terminó'); }
            const j = await r.json().catch(() => ({ success: false, message: 'Respuesta inválida (' + r.status + ')' }));
            if (!r.ok || j.success === false) throw new Error(j.message || (j.errors ? Object.values(j.errors).flat().join('\n') : 'Error ' + r.status));
            return j;
        },
        async inicio() {
            try { this.r = await this.api('GET', '/portal-contratista/api/resumen'); } catch (e) { this.error(e.message); }
            this.cargando = false;
        },
        async abrirContrato(id, mantenerTab = false) {
            if (!id) return;
            try {
                this.c = await this.api('GET', `/portal-contratista/api/contratos/${id}`);
                this.vista = 'contrato';
                if (!mantenerTab) this.tab = (this.c.ordenes || []).some(o => o.status === 'emitida') ? 'ordenes' : 'estimaciones';
            } catch (e) { this.error(e.message); }
        },
        recargar() { return Promise.all([this.abrirContrato(this.c.contrato.id, true), this.inicio()]); },
        pestanas() {
            return [
                { id: 'estimaciones', label: 'Estimaciones', icon: 'fas fa-ruler-combined', n: (this.c.estimaciones || []).filter(e => e.estatus === 'borrador' && e.motivo_rechazo).length },
                { id: 'facturas', label: 'Facturas', icon: 'fas fa-file-invoice', n: (this.c.estimaciones || []).filter(e => !e.factura && ['revisada', 'autorizada'].includes(e.estatus)).length },
                { id: 'ordenes', label: 'Órdenes de trabajo', icon: 'fas fa-clipboard-list', n: (this.c.ordenes || []).filter(o => o.status === 'emitida').length },
                { id: 'bitacora', label: 'Bitácora', icon: 'fas fa-book' },
                { id: 'pagos', label: 'Pagos', icon: 'fas fa-money-bill-wave' },
            ];
        },

        // ------------------------------------------------ estimaciones
        disponible(k) { return k.disponible + (this.est.id ? (this.est.propias[k.id] || 0) : 0); },
        nuevaEstimacion() {
            const ultima = [...(this.c.estimaciones || [])].filter(e => e.estatus !== 'cancelada').pop();
            let ini = ultima ? new Date(ultima.periodo_fin + 'T12:00:00') : null;
            if (ini) ini.setDate(ini.getDate() + 1);
            this.est = { abierto: true, id: null, cant: {}, propias: {}, periodo_inicio: ini ? ini.toISOString().slice(0, 10) : (this.c.contrato.fecha_inicio || hoy()), periodo_fin: hoy(), observaciones: '', calculo: null, soloDisponibles: true };
        },
        editarEstimacion(e) {
            const cant = {}, propias = {};
            (e.lineas || []).forEach(l => { cant[l.concepto_id] = Number(l.cantidad); propias[l.concepto_id] = Number(l.cantidad); });
            this.est = { abierto: true, id: e.id, numero: e.numero, cant, propias, periodo_inicio: e.periodo_inicio, periodo_fin: e.periodo_fin, observaciones: e.observaciones || '', motivo_rechazo: e.motivo_rechazo, calculo: null, soloDisponibles: false };
            window.scrollTo({ top: 0, behavior: 'smooth' });
        },
        lineas() { return Object.entries(this.est.cant).filter(([, v]) => Number(v) > 0).map(([id, v]) => ({ concepto_id: Number(id), cantidad: Number(v) })); },
        async calcular() {
            if (!this.lineas().length) return this.error('Captura al menos una cantidad');
            try {
                const j = await this.api('POST', `/portal-contratista/api/contratos/${this.c.contrato.id}/estimaciones/preview`, { periodo_inicio: this.est.periodo_inicio, periodo_fin: this.est.periodo_fin, lineas: this.lineas(), estimacion_id: this.est.id });
                this.est.calculo = j.calculo;
            } catch (e) { this.error(e.message); }
        },
        filasCalculo() {
            const k = this.est.calculo || {};
            return [['Importe', k.importe], ['IVA', k.iva], ['Amortización de anticipo', -(k.amortizacion_anticipo || 0) - (k.iva_amortizacion || 0), 'text-red-700'], ['Fondo de garantía', -(k.fondo_garantia || 0), 'text-red-700'],
                ['Pena por atraso', -(k.pena || 0), 'text-red-700'], ['Retenciones', -(k.retencion_isr || 0) - (k.retencion_iva || 0), 'text-red-700'], ['Neto a cobrar', k.neto, 'text-green-700']];
        },
        async guardarEstimacion() {
            const datos = { periodo_inicio: this.est.periodo_inicio, periodo_fin: this.est.periodo_fin, observaciones: this.est.observaciones, lineas: this.lineas() };
            try {
                const j = this.est.id ? await this.api('PUT', `/portal-contratista/api/estimaciones/${this.est.id}`, datos)
                    : await this.api('POST', `/portal-contratista/api/contratos/${this.c.contrato.id}/estimaciones`, datos);
                this.ok(j.message); this.est = { abierto: false, cant: {} }; await this.recargar();
            } catch (e) { this.error(e.message); }
        },

        // ------------------------------------------------ facturas
        async subirFactura(tipo, e = null) {
            const r = await Swal.fire({ title: tipo === 'anticipo' ? 'Factura del anticipo' : 'Factura de la estimación ' + e.numero,
                html: tipo === 'anticipo' ? '' : '<p class="text-sm">Debe ser por <b>' + this.money(e.factura_total) + '</b> (subtotal ' + this.money(e.importe) + ' + IVA − retenciones).</p>',
                input: 'file', inputAttributes: { accept: '.xml,text/xml,application/xml' }, showCancelButton: true, confirmButtonText: 'Enviar XML', cancelButtonText: 'Cancelar', confirmButtonColor: '#083CAE',
                inputValidator: (f) => !f && 'Selecciona el XML' });
            if (!r.isConfirmed) return;
            const fd = new FormData();
            fd.append('xml', r.value); fd.append('tipo', tipo); if (e) fd.append('estimacion_id', e.id);
            Swal.fire({ title: 'Validando con el SAT…', allowOutsideClick: false, didOpen: () => Swal.showLoading() });
            try {
                const j = await this.api('POST', `/portal-contratista/api/contratos/${this.c.contrato.id}/facturas`, fd, true);
                await Swal.fire({ icon: 'success', title: j.message, html: (j.avisos || []).map(a => '<div class="text-sm">• ' + a + '</div>').join(''), confirmButtonColor: '#083CAE' });
                await this.recargar();
            } catch (err) { this.error(err.message); }
        },

        // ------------------------------------------------ órdenes de trabajo
        async accionOrden(o, accion) {
            const cfg = {
                aceptar: { title: `¿Aceptar la orden ${o.folio}?`, text: o.titulo },
                rechazar: { title: `Rechazar ${o.folio}`, input: 'textarea', inputPlaceholder: 'Explica por qué no puedes realizarla así', campo: 'motivo', requerido: true },
                avance: { title: 'Avance de ' + o.folio + ' (%)', input: 'number', inputValue: o.avance, inputAttributes: { min: 0, max: 100, step: 5 }, campo: 'avance', requerido: true },
                terminar: { title: `¿Terminaste ${o.folio}?`, input: 'textarea', inputPlaceholder: 'Describe lo que se hizo (el residente lo verificará)', campo: 'reporte' },
            }[accion];
            const r = await Swal.fire({ icon: 'question', title: cfg.title, text: cfg.text, input: cfg.input, inputValue: cfg.inputValue, inputAttributes: cfg.inputAttributes, inputPlaceholder: cfg.inputPlaceholder,
                inputValidator: cfg.requerido ? (v) => (v === '' || v === null) && 'Es obligatorio' : undefined, showCancelButton: true, confirmButtonText: 'Confirmar', cancelButtonText: 'Cancelar', confirmButtonColor: '#083CAE' });
            if (!r.isConfirmed) return;
            try { const j = await this.api('POST', `/portal-contratista/api/ordenes/${o.id}/${accion}`, cfg.campo ? { [cfg.campo]: r.value } : {}); this.ok(j.message); await this.recargar(); }
            catch (e) { this.error(e.message); }
        },

        // ------------------------------------------------ bitácora
        async guardarNota() {
            const fd = new FormData();
            ['tipo', 'fecha', 'titulo', 'descripcion', 'personal', 'maquinaria'].forEach(k => fd.append(k, this.bit[k] || ''));
            [...(this.$refs.fotos?.files || [])].forEach(f => fd.append('fotos[]', f));
            this.enviando = true;
            try {
                const j = await this.api('POST', `/portal-contratista/api/contratos/${this.c.contrato.id}/bitacora`, fd, true);
                this.ok(j.message); this.bit = { tipo: 'actividad', fecha: hoy() }; if (this.$refs.fotos) this.$refs.fotos.value = '';
                await this.abrirContrato(this.c.contrato.id, true);
            } catch (e) { this.error(e.message); }
            this.enviando = false;
        },

        // ------------------------------------------------ documentos de cumplimiento
        abrirDocumento(q) {
            this.doc = { abierto: true, req: q, fecha_emision: '', fecha_vencimiento: '', periodo: q.periodo || '', folio: '', resultado: 'positiva' };
            if (this.$refs.archivoDoc) this.$refs.archivoDoc.value = '';
            window.scrollTo({ top: 0, behavior: 'smooth' });
        },
        async subirDocumento() {
            const f = this.$refs.archivoDoc.files[0];
            if (!f) return this.error('Selecciona el archivo');
            const q = this.doc.req, fd = new FormData();
            fd.append('archivo', f); fd.append('tipo_documento', q.clave);
            if (q.subcontrato_id) fd.append('subcontrato_id', q.subcontrato_id);
            ['fecha_emision', 'fecha_vencimiento', 'periodo', 'folio'].forEach(k => { if (this.doc[k]) fd.append(k, this.doc[k]); });
            if (q.pide_resultado) fd.append('resultado', this.doc.resultado);
            this.enviando = true;
            try { const j = await this.api('POST', '/portal-contratista/api/documentos', fd, true); this.ok(j.message); this.doc.abierto = false; await this.inicio(); }
            catch (e) { this.error(e.message); }
            this.enviando = false;
        },
    };
}
</script>
@endsection
