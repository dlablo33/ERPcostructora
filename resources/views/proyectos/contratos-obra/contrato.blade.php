{{-- Contrato de obra con la dependencia: catálogo, estimaciones, convenios, ajuste de costos, CFDI y finiquito --}}
@extends('layouts.navigation')

@section('content')
@include('proyectos.contratistas.partials.erp-ui')
<style>
    [x-cloak] { display: none !important; }
    .erp-ui .modal-fondo { position: fixed; inset: 0; background: rgba(0, 0, 0, .45); z-index: 10050; display: flex; align-items: flex-start; justify-content: center; padding: 120px 12px 40px; overflow-y: auto; }
    .swal2-container { z-index: 10100 !important; }
    .erp-ui .modal-caja { background: #fff; border-radius: 10px; width: 100%; max-width: 640px; box-shadow: 0 10px 30px rgba(0, 0, 0, .25); }
    .erp-ui .modal-caja.ancha { max-width: 1150px; }
    .erp-ui .modal-caja header { background: #f4f6f9; border-bottom: 2px solid var(--azul); padding: 12px 18px; border-radius: 10px 10px 0 0; color: var(--azul); font-weight: 600; font-size: 17px; }
    .erp-ui .modal-caja footer { border-top: 1px solid #e5e7eb; padding: 10px 18px; display: flex; gap: 8px; justify-content: flex-end; }
    .erp-ui label.campo { display: block; font-size: 12px; font-weight: 600; color: #495057; margin-bottom: 3px; }
    .erp-ui .w-full-in input:not([type=checkbox]), .erp-ui .w-full-in select, .erp-ui .w-full-in textarea { width: 100%; }
    .erp-ui input.cant { width: 110px; text-align: right; padding: 2px 6px; }
    .erp-ui .resumen td { padding: 3px 8px; }
    .erp-ui .resumen tr.total td { border-top: 2px solid #083CAE; font-weight: 700; }
</style>
<div class="erp-ui min-h-screen bg-gray-50 text-gray-800" x-data="contratoObra({{ $contrato->id }})" x-init="cargar()">
    <section class="content container-fluid py-3">
        <div class="card mt-2">
            <div class="card-header erp-head">
                <h2>
                    <i class="fas fa-landmark"></i> Contrato con la dependencia
                    <span class="erp-folio" x-text="c.numero_contrato || c.folio"></span>
                    <span class="erp-badge align-middle" :class="badge(c.estatus)" x-text="c.estatus"></span>
                </h2>
                <div class="erp-sub">
                    <b x-text="cliente()?.razon_social || 'Sin dependencia'"></b>
                    · <span x-text="d.proyecto?.codigo + ' ' + (d.proyecto?.nombre || '')"></span>
                    <span x-show="d.licitacion" x-text="'· Licitación ' + (d.licitacion?.no_licitacion || '')"></span>
                </div>
            </div>
            <div class="card-body p-4">
                <div class="erp-toolbar">
                    <a href="{{ route('proyectos.contratos_obra.index') }}" class="erp-btn b-gris"><i class="fas fa-arrow-left"></i> Contratos</a>
                    <a x-show="d.licitacion" :href="'/proyectos/licitaciones/' + d.licitacion?.id + '/proceso'" class="erp-btn b-info"><i class="fas fa-gavel"></i> Licitación</a>
                    <div class="ml-auto flex flex-wrap gap-2">
                        <button x-show="c.estatus === 'borrador'" @click="accion('/activar', null, '¿Activar el contrato? El catálogo queda fijo y los cambios van por convenio.')" class="erp-btn b-verde"><i class="fas fa-check"></i> Activar contrato</button>
                        <button x-show="c.estatus === 'vigente'" @click="recibir()" class="erp-btn b-oscuro"><i class="fas fa-flag-checkered"></i> Recepción de la obra</button>
                        <button x-show="c.estatus === 'terminado'" @click="accion('/estatus', { accion: 'reabrir' }, '¿Reabrir el contrato?')" class="erp-btn"><i class="fas fa-undo"></i> Reabrir</button>
                        <button x-show="['borrador','vigente'].includes(c.estatus)" @click="accion('/estatus', { accion: 'cancelar' }, '¿Cancelar el contrato?')" class="erp-btn b-linea"><i class="fas fa-ban"></i> Cancelar</button>
                    </div>
                </div>
                <div x-show="cargando" class="py-10 text-center text-gray-500"><i class="fas fa-spinner fa-spin"></i> Cargando…</div>

                <div x-show="!cargando" x-cloak>
                    {{-- ======================= KPIs ======================= --}}
                    <div class="erp-kpis">
                        <div class="erp-kpi">
                            <div class="k-label"><i class="fas fa-file-contract"></i> Monto vigente</div>
                            <div class="k-valor" x-text="money(e.monto_vigente)"></div>
                            <div class="k-nota" x-show="Math.abs(e.convenios) > 0.005" x-text="'Original ' + money(e.monto_original) + ' (' + num(e.variacion_monto) + '%)'"></div>
                        </div>
                        <div class="erp-kpi c-verde">
                            <div class="k-label"><i class="fas fa-check-circle"></i> Estimado autorizado</div>
                            <div class="k-valor" x-text="money(e.estimado_autorizado)"></div>
                            <div class="k-nota" x-show="e.estimado_en_tramite > 0" x-text="money(e.estimado_en_tramite) + ' en trámite'"></div>
                        </div>
                        <div class="erp-kpi c-info">
                            <div class="k-label"><i class="fas fa-tasks"></i> Avance financiero</div>
                            <div class="k-valor" x-text="num(e.avance_financiero) + '%'"></div>
                            <div class="mt-1 h-2 overflow-hidden rounded bg-gray-200"><div class="h-2" style="background:#17a2b8" :style="'width:' + Math.min(100, e.avance_financiero || 0) + '%'"></div></div>
                        </div>
                        <div class="erp-kpi c-ambar">
                            <div class="k-label"><i class="fas fa-hand-holding-usd"></i> Anticipo x amortizar</div>
                            <div class="k-valor" x-text="money(e.anticipo_por_amortizar)"></div>
                            <div class="k-nota" x-text="'Recibido ' + money(e.anticipo_recibido) + ' de ' + money(e.anticipo_base)"></div>
                        </div>
                        <div class="erp-kpi c-morado">
                            <div class="k-label"><i class="fas fa-chart-line"></i> Ajuste de costos</div>
                            <div class="k-valor" x-text="money(e.ajustes)"></div>
                            <div class="k-nota font-semibold" x-show="e.ajuste_pendiente > 0" x-text="money(e.ajuste_pendiente) + ' por estimar'"></div>
                        </div>
                        <div class="erp-kpi c-rojo">
                            <div class="k-label"><i class="fas fa-money-check-alt"></i> Por cobrar</div>
                            <div class="k-valor" x-text="money(e.por_cobrar)"></div>
                            <div class="k-nota" x-text="'Cobrado ' + money(e.cobrado)"></div>
                            <div class="k-nota font-semibold text-red-600" x-show="e.vencido > 0" x-text="money(e.vencido) + ' fuera de plazo'"></div>
                        </div>
                    </div>

                    <div class="erp-nav">
                        <template x-for="t in tabs" :key="t.id">
                            <button @click="tab = t.id" :class="tab === t.id && 'activo'">
                                <i :class="t.icon"></i> <span x-text="t.label"></span>
                                <span x-show="t.count && t.count()" class="cuenta" x-text="t.count && t.count()"></span>
                            </button>
                        </template>
                    </div>

                    {{-- ======================= CONTRATO ======================= --}}
                    <div x-show="tab === 'contrato'" class="w-full-in">
                        <div class="grid grid-cols-1 gap-4 md:grid-cols-4">
                            <div class="md:col-span-2"><label class="campo">Dependencia (receptor del CFDI)</label>
                                <select x-model="f.contacto_id" :disabled="!editable()"><option value="">—</option><template x-for="k in d.clientes" :key="k.contacto_id"><option :value="String(k.contacto_id)" x-text="k.razon_social + ' · ' + (k.rfc || '')"></option></template></select></div>
                            <div><label class="campo">Número de contrato</label><input x-model="f.numero_contrato" :disabled="!editable()"></div>
                            <div><label class="campo">Modalidad</label><select x-model="f.modalidad" :disabled="!editable()"><template x-for="(v, k) in d.modalidades" :key="k"><option :value="k" x-text="v"></option></template></select></div>
                            <div class="md:col-span-4"><label class="campo">Objeto</label><textarea x-model="f.objeto" rows="2" :disabled="!editable()"></textarea></div>
                            <div><label class="campo">Firma</label><input type="date" x-model="f.fecha_firma" :disabled="!editable()"></div>
                            <div><label class="campo">Inicio</label><input type="date" x-model="f.fecha_inicio" :disabled="!editable()"></div>
                            <div><label class="campo">Término</label><input type="date" x-model="f.fecha_fin" :disabled="!editable() || conEstimaciones()">
                                <div class="text-[11px] text-gray-500" x-show="e.fin_vigente && e.fin_vigente !== f.fecha_fin" x-text="'Vigente con convenios: ' + fecha(e.fin_vigente)"></div></div>
                            <div><label class="campo">Plazo de pago (días hábiles)</label><input type="number" min="1" x-model="f.plazo_pago_dias_habiles" :disabled="!editable()">
                                <div class="text-[11px] text-gray-500">Desde la autorización de la estimación</div></div>
                        </div>

                        <h4 class="erp-h4 mt-5">Condiciones económicas</h4>
                        <p class="mb-2 text-xs text-gray-500" x-show="conEstimaciones()">Ya hay estimaciones: anticipo, IVA, penas, retenciones y término solo cambian por convenio.</p>
                        <div class="grid grid-cols-2 gap-4 md:grid-cols-6">
                            <div><label class="campo">Anticipo %</label><input type="number" step="0.001" x-model="f.anticipo_porcentaje" :disabled="!editable() || conEstimaciones()"></div>
                            <div><label class="campo">IVA %</label><input type="number" step="0.01" x-model="f.iva_tasa" :disabled="!editable() || conEstimaciones()"></div>
                            <div><label class="campo">Pena diaria %</label><input type="number" step="0.0001" x-model="f.pena_diaria_porcentaje" :disabled="!editable() || conEstimaciones()">
                                <div class="text-[11px] text-gray-500">Del importe estimado por día de atraso</div></div>
                            <div><label class="campo">Tope de penas %</label><input type="number" step="0.01" x-model="f.pena_tope_porcentaje" :disabled="!editable() || conEstimaciones()"></div>
                            <div><label class="campo">Garantía cumplimiento %</label><input type="number" step="0.01" x-model="f.pct_cumplimiento" :disabled="!editable()"></div>
                            <div><label class="campo">Garantía vicios ocultos %</label><input type="number" step="0.01" x-model="f.pct_vicios_ocultos" :disabled="!editable()"></div>
                        </div>

                        <h4 class="erp-h4 mt-5">Retenciones de la dependencia <span class="text-xs font-normal text-gray-500">(sobre el importe sin IVA; no van en el CFDI, se descuentan al pagar)</span></h4>
                        <table class="max-w-2xl">
                            <thead><tr><th>Concepto</th><th class="text-right">%</th><th></th></tr></thead>
                            <tbody>
                                <template x-for="(r, i) in f.retenciones" :key="i">
                                    <tr>
                                        <td><input x-model="r.nombre" :disabled="!editable() || conEstimaciones()"></td>
                                        <td class="text-right" style="width:120px"><input type="number" step="0.0001" x-model="r.porcentaje" class="text-right" :disabled="!editable() || conEstimaciones()"></td>
                                        <td style="width:40px"><button x-show="editable() && !conEstimaciones()" class="erp-ico b-rojo" @click="f.retenciones.splice(i, 1)"><i class="fas fa-times"></i></button></td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                        <button x-show="editable() && !conEstimaciones()" class="erp-btn b-linea mt-2" @click="f.retenciones.push({ nombre: '', porcentaje: '' })"><i class="fas fa-plus"></i> Retención</button>

                        <h4 class="erp-h4 mt-5">Garantías</h4>
                        <div class="grid grid-cols-1 gap-4 md:grid-cols-4">
                            <div><label class="campo">Fianza de anticipo</label><input x-model="f.fianza_anticipo" :disabled="!editable()" placeholder="Número de póliza"></div>
                            <div><label class="campo">Fianza de cumplimiento</label><input x-model="f.fianza_cumplimiento" :disabled="!editable()" placeholder="Número de póliza">
                                <div class="text-[11px] text-gray-500" x-text="'Monto sugerido ' + money(e.garantia_cumplimiento)"></div></div>
                            <div><label class="campo">Fianza de vicios ocultos</label><input x-model="f.fianza_vicios_ocultos" :disabled="!editable() && c.estatus !== 'terminado'" placeholder="Al recibir la obra">
                                <div class="text-[11px] text-gray-500" x-text="'Monto sugerido ' + money(e.garantia_vicios_ocultos)"></div></div>
                            <div><label class="campo">Vigencia vicios ocultos (meses)</label><input type="number" min="0" x-model="f.garantia_meses" :disabled="!editable()">
                                <div class="text-[11px] text-gray-500" x-show="e.vicios_ocultos_hasta" x-text="'Hasta ' + fecha(e.vicios_ocultos_hasta)"></div></div>
                        </div>
                        <div x-show="d.garantias_licitacion.length" class="mt-2 text-xs text-gray-600">
                            De la licitación: <template x-for="g in d.garantias_licitacion" :key="g.id"><span class="mr-3" x-text="g.tipo + ' ' + (g.numero || g.folio || '') + ' ' + money(g.monto)"></span></template>
                        </div>

                        <h4 class="erp-h4 mt-5">Facturación</h4>
                        <div class="grid grid-cols-1 gap-4 md:grid-cols-4">
                            <div><label class="campo">Serie de ingreso</label><select x-model="f.cat_serie_id" :disabled="!editable()"><option value="">—</option><template x-for="s in d.series.filter(s => s.cat_tipo_comprobante === 'I')" :key="s.cat_serie_id"><option :value="String(s.cat_serie_id)" x-text="s.serie + ' · ' + (s.descripcion || '')"></option></template></select></div>
                            <div><label class="campo">Clave SAT del servicio</label><input x-model="f.clave_prod_serv" maxlength="8" :disabled="!editable()">
                                <div class="text-[11px] text-gray-500">Ajústala al tipo de obra (catálogo c_ClaveProdServ)</div></div>
                            <div><label class="campo">Uso del CFDI</label><input x-model="f.uso_cfdi" maxlength="3" :disabled="!editable()"></div>
                        </div>
                        <div class="mt-4"><label class="campo">Observaciones</label><textarea x-model="f.observaciones" rows="2" :disabled="!editable()"></textarea></div>
                        <div class="mt-4" x-show="editable() || c.estatus === 'terminado'"><button class="erp-btn" @click="guardarContrato()"><i class="fas fa-save"></i> Guardar contrato</button></div>
                    </div>

                    {{-- ======================= CATÁLOGO ======================= --}}
                    <div x-show="tab === 'catalogo'">
                        <div class="erp-toolbar" x-show="c.estatus === 'borrador'">
                            <button class="erp-btn b-info" @click="accion('/catalogo-sugerido', {}, '¿Reemplazar el catálogo con las partidas del proyecto a precio de venta?')"><i class="fas fa-download"></i> Cargar del presupuesto</button>
                            <button class="erp-btn b-linea" @click="cat.push({ clave: '', descripcion: '', unidad: '', cantidad: '', precio_unitario: '' })"><i class="fas fa-plus"></i> Concepto</button>
                            <button class="erp-btn ml-auto" @click="guardarCatalogo()"><i class="fas fa-save"></i> Guardar catálogo</button>
                        </div>
                        <div class="overflow-x-auto">
                            <table>
                                <thead><tr><th>Clave</th><th>Descripción</th><th>Unidad</th><th class="text-right">Cantidad</th><th class="text-right">P.U.</th><th class="text-right">Importe</th>
                                    <th class="text-right" x-show="c.estatus !== 'borrador'">Estimado</th><th class="text-right" x-show="c.estatus !== 'borrador'">Por estimar</th><th class="text-right" x-show="c.estatus !== 'borrador'">Avance</th><th x-show="c.estatus === 'borrador'"></th></tr></thead>
                                <tbody>
                                        <template x-for="(x, i) in (c.estatus === 'borrador' ? cat : [])" :key="'b' + i">
                                            <tr>
                                                <td><input x-model="x.clave" style="width:100px"></td>
                                                <td><textarea x-model="x.descripcion" rows="1" style="width:100%;min-width:280px"></textarea></td>
                                                <td><input x-model="x.unidad" style="width:70px"></td>
                                                <td class="text-right"><input type="number" step="0.0001" x-model="x.cantidad" class="cant"></td>
                                                <td class="text-right"><input type="number" step="0.01" x-model="x.precio_unitario" class="cant"></td>
                                                <td class="text-right" x-text="money((+x.cantidad || 0) * (+x.precio_unitario || 0))"></td>
                                                <td><button class="erp-ico b-rojo" @click="cat.splice(i, 1)"><i class="fas fa-times"></i></button></td>
                                            </tr>
                                        </template>
                                        <template x-for="x in (c.estatus !== 'borrador' ? d.conceptos : [])" :key="x.id">
                                            <tr>
                                                <td class="whitespace-nowrap font-semibold" x-text="x.clave"></td>
                                                <td class="text-xs"><span x-text="x.descripcion"></span> <span x-show="x.origen === 'extraordinario'" class="erp-badge bg-purple-100 text-purple-800">extraordinario</span></td>
                                                <td x-text="x.unidad"></td>
                                                <td class="text-right"><span x-text="num(x.cantidad, 4)"></span><div x-show="Math.abs(x.cantidad - x.cantidad_original) > 0.00005" class="text-[11px] text-gray-500" x-text="'orig. ' + num(x.cantidad_original, 4)"></div></td>
                                                <td class="text-right" x-text="money(x.precio_unitario)"></td>
                                                <td class="text-right" x-text="money(x.importe)"></td>
                                                <td class="text-right" x-text="num(x.estimado, 4)"></td>
                                                <td class="text-right" x-text="num(x.disponible, 4)"></td>
                                                <td class="text-right" x-text="num(x.avance) + '%'"></td>
                                            </tr>
                                        </template>
                                </tbody>
                                <tfoot><tr class="font-bold"><td colspan="5" class="text-right">Total sin IVA</td><td class="text-right" x-text="money(c.estatus === 'borrador' ? totalCat() : e.monto_vigente)"></td><td colspan="4"></td></tr></tfoot>
                            </table>
                        </div>
                    </div>

                    {{-- ======================= ESTIMACIONES ======================= --}}
                    <div x-show="tab === 'estimaciones'">
                        <div class="erp-toolbar">
                            <button x-show="['vigente','terminado'].includes(c.estatus)" class="erp-btn" @click="abrirEstimacion()"><i class="fas fa-plus"></i> Nueva estimación</button>
                            <button x-show="['vigente','terminado'].includes(c.estatus) && d.ajuste_pendiente.total > 0" class="erp-btn b-morado" @click="estimacionAjuste()"><i class="fas fa-chart-line"></i> Estimar ajuste de costos (<span x-text="money(d.ajuste_pendiente.total)"></span>)</button>
                            <span class="ml-auto text-xs text-gray-500">Periodos no mayores a un mes · pago a <span x-text="c.plazo_pago_dias_habiles"></span> días hábiles de la autorización</span>
                        </div>
                        <div class="overflow-x-auto">
                            <table>
                                <thead><tr><th>No.</th><th>Periodo</th><th class="text-right">Importe</th><th class="text-right">Ajuste</th><th class="text-right">Amortización</th><th class="text-right">Retenciones</th><th class="text-right">Penas</th><th class="text-right">Neto a cobrar</th><th>Estatus</th><th>CFDI</th><th></th></tr></thead>
                                <tbody>
                                    <template x-for="x in d.estimaciones" :key="x.id">
                                        <tr :class="x.estatus === 'cancelada' && 'opacity-50'">
                                            <td class="font-semibold"><span x-text="x.numero"></span> <span x-show="x.tipo === 'ajuste'" class="erp-badge bg-purple-100 text-purple-800">ajuste</span></td>
                                            <td class="whitespace-nowrap text-xs"><span x-text="fecha(x.periodo_inicio) + ' – ' + fecha(x.periodo_fin)"></span>
                                                <div x-show="x.fecha_limite_pago" :class="x.vencida ? 'font-semibold text-red-600' : 'text-gray-500'" x-text="'Pago a más tardar ' + fecha(x.fecha_limite_pago)"></div>
                                                <div x-show="x.motivo_rechazo && x.estatus === 'borrador'" class="text-red-600" x-text="'Rechazo: ' + x.motivo_rechazo"></div></td>
                                            <td class="text-right" x-text="money(x.importe)"></td>
                                            <td class="text-right" x-text="money(x.ajuste_costos)"></td>
                                            <td class="text-right" x-text="money(x.amortizacion_anticipo)"></td>
                                            <td class="text-right" x-text="money(x.retenciones)"></td>
                                            <td class="text-right"><span x-text="money(x.pena)"></span><div x-show="x.dias_atraso > 0" class="text-[11px] text-red-600" x-text="x.dias_atraso + ' días de atraso'"></div></td>
                                            <td class="text-right font-semibold" x-text="money(x.neto)"></td>
                                            <td><span class="erp-badge" :class="badgeEst(x.estatus)" x-text="x.estatus"></span></td>
                                            <td class="whitespace-nowrap text-xs">
                                                <template x-for="fa in facturasDe(x)" :key="fa.factura_id">
                                                    <div><span x-text="(fa.obra_tipo === 'aplicacion_anticipo' ? 'E ' : '') + (fa.serie || '') + fa.folio"></span> <span class="erp-badge" :class="badgeFac(fa.estatus)" x-text="txtFac(fa.estatus)"></span>
                                                        <button x-show="+fa.estatus === 1" class="erp-ico b-verde" title="Timbrar" @click="timbrar(fa)"><i class="fas fa-stamp"></i></button></div>
                                                </template>
                                            </td>
                                            <td class="whitespace-nowrap text-right">
                                                <a class="erp-ico" :href="'/proyectos/contratos-obra/estimaciones/' + x.id + '/imprimir'" target="_blank" title="Carátula y generadores"><i class="fas fa-print"></i></a>
                                                <button x-show="x.estatus === 'borrador' && x.tipo === 'obra'" class="erp-ico" title="Editar" @click="abrirEstimacion(x)"><i class="fas fa-pen"></i></button>
                                                <button x-show="x.estatus === 'borrador'" class="erp-ico b-info" title="Presentar a la dependencia" @click="transicion(x, 'presentar', 'Fecha de presentación')"><i class="fas fa-paper-plane"></i></button>
                                                <button x-show="x.estatus === 'presentada'" class="erp-ico b-verde" title="Autorizada por la dependencia" @click="transicion(x, 'autorizar', 'Fecha de autorización')"><i class="fas fa-check"></i></button>
                                                <button x-show="['autorizada','cobrada'].includes(x.estatus) && !facturaVigente(x)" class="erp-ico b-morado" title="Generar CFDI de la estimación" @click="post('/proyectos/contratos-obra/estimaciones/' + x.id + '/facturar', {}, '¿Generar la factura de la estimación ' + x.numero + '?')"><i class="fas fa-file-invoice"></i></button>
                                                <button x-show="['autorizada','cobrada'].includes(x.estatus) && x.amortizacion_anticipo > 0 && facturaTimbrada(x) && !notaVigente(x)" class="erp-ico b-ambar" title="CFDI de aplicación de anticipo" @click="post('/proyectos/contratos-obra/estimaciones/' + x.id + '/nota-anticipo', {}, '¿Generar el CFDI de egreso por la aplicación del anticipo (' + money(x.amortizacion_anticipo) + ' + IVA)?')"><i class="fas fa-receipt"></i></button>
                                                <button x-show="x.estatus === 'autorizada'" class="erp-ico b-verde" title="Marcar cobrada" @click="transicion(x, 'cobrar', 'Fecha de cobro')"><i class="fas fa-hand-holding-usd"></i></button>
                                                <button x-show="x.estatus === 'cobrada' && c.estatus !== 'finiquitado'" class="erp-ico" title="Quitar cobro" @click="transicion(x, 'descobrar')"><i class="fas fa-undo"></i></button>
                                                <button x-show="['presentada','autorizada'].includes(x.estatus)" class="erp-ico b-rojo" title="Rechazar (regresa a borrador)" @click="transicion(x, 'rechazar', null, true)"><i class="fas fa-reply"></i></button>
                                                <button x-show="['borrador','presentada','autorizada'].includes(x.estatus)" class="erp-ico b-rojo" title="Cancelar" @click="transicion(x, 'cancelar', null, true)"><i class="fas fa-ban"></i></button>
                                            </td>
                                        </tr>
                                    </template>
                                    <tr x-show="!d.estimaciones.length"><td colspan="11" class="py-6 text-center text-gray-500">Sin estimaciones.</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    {{-- ======================= CONVENIOS ======================= --}}
                    <div x-show="tab === 'convenios'">
                        <div class="erp-toolbar">
                            <button x-show="c.estatus === 'vigente'" class="erp-btn" @click="abrirConvenio()"><i class="fas fa-plus"></i> Nuevo convenio</button>
                            <span class="ml-auto text-xs" :class="(Math.abs(e.variacion_monto) > 25 || Math.abs(e.variacion_plazo) > 25) ? 'font-semibold text-red-600' : 'text-gray-500'"
                                  x-text="'Variación acumulada: monto ' + num(e.variacion_monto) + '% · plazo ' + num(e.variacion_plazo) + '% (límite 25% sin dictamen)'"></span>
                        </div>
                        <table>
                            <thead><tr><th>No.</th><th>Fecha</th><th>Tipo</th><th class="text-right">Importe</th><th class="text-right">Días</th><th>Motivo</th><th>Conceptos</th></tr></thead>
                            <tbody>
                                <template x-for="v in d.convenios" :key="v.id">
                                    <tr>
                                        <td class="font-semibold" x-text="v.numero"></td>
                                        <td x-text="fecha(v.fecha)"></td>
                                        <td><span x-text="v.tipo"></span> <span x-show="v.excede_25" class="erp-badge bg-red-100 text-red-700">&gt; 25%</span></td>
                                        <td class="text-right" x-text="money(v.importe)"></td>
                                        <td class="text-right" x-text="v.dias_plazo"></td>
                                        <td class="text-xs"><span x-text="v.motivo"></span><div x-show="v.dictamen" class="text-gray-500" x-text="'Dictamen: ' + v.dictamen"></div></td>
                                        <td class="text-xs"><template x-for="l in JSON.parse(v.lineas || '[]')" :key="l.concepto_id"><div x-text="l.clave + ': ' + (l.cantidad > 0 ? '+' : '') + num(l.cantidad, 4) + (l.nuevo ? ' (nuevo)' : '')"></div></template></td>
                                    </tr>
                                </template>
                                <tr x-show="!d.convenios.length"><td colspan="7" class="py-6 text-center text-gray-500">Sin convenios modificatorios.</td></tr>
                            </tbody>
                        </table>
                    </div>

                    {{-- ======================= AJUSTE DE COSTOS ======================= --}}
                    <div x-show="tab === 'ajustes'">
                        <div class="erp-toolbar">
                            <button x-show="['vigente','terminado'].includes(c.estatus)" class="erp-btn" @click="abrirAjuste()"><i class="fas fa-plus"></i> Solicitud de ajuste</button>
                            <span class="ml-auto text-xs text-gray-500">El factor es acumulado contra la fecha de la propuesta; se aplica a la obra ejecutada desde su vigencia, sin la parte cubierta por el anticipo.</span>
                        </div>
                        <table>
                            <thead><tr><th>No.</th><th>Solicitud</th><th>Aplica desde</th><th class="text-right">Factor</th><th>Método / índices</th><th>Oficio</th><th>Estatus</th><th></th></tr></thead>
                            <tbody>
                                <template x-for="a in d.ajustes" :key="a.id">
                                    <tr>
                                        <td class="font-semibold" x-text="a.numero"></td>
                                        <td x-text="fecha(a.fecha_solicitud)"></td>
                                        <td x-text="fecha(a.vigente_desde)"></td>
                                        <td class="text-right" x-text="(a.factor * 100).toFixed(4) + '%'"></td>
                                        <td class="text-xs" x-text="a.metodo || ''"></td>
                                        <td class="text-xs" x-text="a.oficio || ''"></td>
                                        <td><span class="erp-badge" :class="{ solicitado: 'bg-amber-100 text-amber-800', autorizado: 'bg-green-100 text-green-800', rechazado: 'bg-red-100 text-red-700' }[a.estatus]" x-text="a.estatus"></span></td>
                                        <td class="whitespace-nowrap text-right">
                                            <button x-show="a.estatus === 'solicitado'" class="erp-ico" title="Editar" @click="abrirAjuste(a)"><i class="fas fa-pen"></i></button>
                                            <button x-show="a.estatus === 'solicitado'" class="erp-ico b-verde" title="Autorizado por la dependencia" @click="autorizarAjuste(a)"><i class="fas fa-check"></i></button>
                                            <button x-show="a.estatus === 'solicitado'" class="erp-ico b-rojo" title="Rechazado" @click="post('/proyectos/contratos-obra/ajustes/' + a.id + '/rechazar', {}, '¿Marcar el ajuste como rechazado?')"><i class="fas fa-times"></i></button>
                                            <button class="erp-ico b-rojo" title="Eliminar" @click="post('/proyectos/contratos-obra/ajustes/' + a.id + '/eliminar', {}, '¿Eliminar la solicitud de ajuste?')"><i class="fas fa-trash"></i></button>
                                        </td>
                                    </tr>
                                </template>
                                <tr x-show="!d.ajustes.length"><td colspan="8" class="py-6 text-center text-gray-500">Sin solicitudes de ajuste de costos.</td></tr>
                            </tbody>
                        </table>
                        <div x-show="d.ajuste_pendiente.detalle.length" class="erp-panel mt-4">
                            <h4 class="erp-h4">Diferencias por estimar</h4>
                            <table class="text-sm">
                                <thead><tr><th>Estimación</th><th class="text-right">Importe</th><th class="text-right">Factor aplicado</th><th class="text-right">Factor vigente</th><th class="text-right">Ajuste</th></tr></thead>
                                <tbody><template x-for="r in d.ajuste_pendiente.detalle" :key="r.estimacion_id"><tr>
                                    <td x-text="r.numero"></td><td class="text-right" x-text="money(r.importe)"></td>
                                    <td class="text-right" x-text="(r.factor_aplicado * 100).toFixed(4) + '%'"></td><td class="text-right" x-text="(r.factor_vigente * 100).toFixed(4) + '%'"></td>
                                    <td class="text-right font-semibold" x-text="money(r.monto)"></td></tr></template></tbody>
                            </table>
                        </div>
                    </div>

                    {{-- ======================= ANTICIPO Y CFDI ======================= --}}
                    <div x-show="tab === 'cfdi'">
                        <div class="erp-panel mb-4">
                            <h4 class="erp-h4">Anticipo</h4>
                            <div class="flex flex-wrap items-center gap-4 text-sm">
                                <div>Pactado: <b x-text="money(e.anticipo_base)"></b> + IVA = <b x-text="money(e.anticipo_total)"></b> (<span x-text="num(c.anticipo_porcentaje)"></span>%)</div>
                                <div>Recibido: <b x-text="money(e.anticipo_recibido)"></b> <span x-show="c.anticipo_fecha" x-text="'el ' + fecha(c.anticipo_fecha)"></span></div>
                                <div>Amortizado: <b x-text="money(e.anticipo_amortizado)"></b></div>
                                <div class="ml-auto flex gap-2">
                                    <button x-show="['vigente','terminado'].includes(c.estatus) && e.anticipo_base > 0 && !anticipoFacturado()" class="erp-btn b-morado" @click="post('/proyectos/contratos-obra/' + id + '/facturar-anticipo', {}, '¿Generar el CFDI de anticipo por ' + money(e.anticipo_total) + '?')"><i class="fas fa-file-invoice"></i> CFDI de anticipo</button>
                                    <button x-show="['vigente','terminado'].includes(c.estatus) && e.anticipo_base > 0" class="erp-btn b-verde" @click="registrarAnticipo()"><i class="fas fa-hand-holding-usd"></i> Registrar anticipo recibido</button>
                                </div>
                            </div>
                            <p class="mt-2 text-xs text-gray-500">La amortización de cada estimación se calcula sobre el anticipo recibido. El CFDI de cada estimación se relaciona (07) con el del anticipo, y la amortización se ampara con un CFDI de egreso por aplicación de anticipo.</p>
                        </div>
                        <table>
                            <thead><tr><th>Tipo</th><th>Serie-folio</th><th>Fecha</th><th class="text-right">Total</th><th class="text-right">Saldo</th><th>UUID</th><th>Estatus</th><th></th></tr></thead>
                            <tbody>
                                <template x-for="fa in d.facturas" :key="fa.factura_id">
                                    <tr>
                                        <td x-text="{ anticipo: 'Anticipo', estimacion: 'Estimación ' + (numEst(fa.obra_estimacion_id) || ''), aplicacion_anticipo: 'Aplicación de anticipo ' + (numEst(fa.obra_estimacion_id) || '') }[fa.obra_tipo]"></td>
                                        <td x-text="(fa.serie || '') + '-' + fa.folio"></td>
                                        <td x-text="fecha(fa.fecha)"></td>
                                        <td class="text-right" x-text="money(fa.total)"></td>
                                        <td class="text-right" x-text="fa.tipo_comprobante === 'I' ? money(fa.saldo_disponible) : ''"></td>
                                        <td class="text-xs" x-text="fa.uuid || ''"></td>
                                        <td><span class="erp-badge" :class="badgeFac(fa.estatus)" x-text="txtFac(fa.estatus)"></span></td>
                                        <td class="text-right"><button x-show="+fa.estatus === 1" class="erp-btn b-verde" @click="timbrar(fa)"><i class="fas fa-stamp"></i> Timbrar</button></td>
                                    </tr>
                                </template>
                                <tr x-show="!d.facturas.length"><td colspan="8" class="py-6 text-center text-gray-500">Sin CFDI del contrato.</td></tr>
                            </tbody>
                        </table>
                        <p class="mt-2 text-xs text-gray-500">Los complementos de pago y las cancelaciones se hacen en Facturación; aquí se refleja el saldo.</p>
                    </div>

                    {{-- ======================= FINIQUITO ======================= --}}
                    <div x-show="tab === 'finiquito'">
                        <div x-show="!['terminado','finiquitado'].includes(c.estatus)" class="rounded border border-blue-200 bg-blue-50 p-4 text-sm text-blue-900">
                            El finiquito se elabora después de la recepción física de la obra. Usa <b>Recepción de la obra</b> cuando la dependencia la reciba.
                        </div>
                        <template x-if="fin">
                            <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                                <div class="erp-panel">
                                    <h4 class="erp-h4" x-text="c.estatus === 'finiquitado' ? 'Finiquito del ' + fecha(c.fecha_finiquito) : 'Vista previa del finiquito'"></h4>
                                    <table class="resumen text-sm">
                                        <tr><td>Monto original</td><td class="text-right" x-text="money(fin.monto_original)"></td></tr>
                                        <tr><td>Convenios</td><td class="text-right" x-text="money(fin.convenios)"></td></tr>
                                        <tr><td>Monto vigente</td><td class="text-right" x-text="money(fin.monto_vigente)"></td></tr>
                                        <tr><td>Obra ejecutada y autorizada</td><td class="text-right" x-text="money(fin.ejecutado)"></td></tr>
                                        <tr><td>Obra no ejecutada</td><td class="text-right" x-text="money(fin.no_ejecutado)"></td></tr>
                                        <tr><td>Ajuste de costos</td><td class="text-right" x-text="money(fin.ajuste_costos)"></td></tr>
                                        <tr><td>Anticipo recibido / amortizado</td><td class="text-right" x-text="money(fin.anticipo_recibido) + ' / ' + money(fin.anticipo_amortizado)"></td></tr>
                                        <tr><td>Retenciones</td><td class="text-right" x-text="money(fin.retenciones)"></td></tr>
                                        <tr><td>Penas</td><td class="text-right" x-text="money(fin.penas)"></td></tr>
                                        <tr><td>Cobrado</td><td class="text-right" x-text="money(fin.cobrado)"></td></tr>
                                        <tr><td>Por cobrar</td><td class="text-right" x-text="money(fin.por_cobrar)"></td></tr>
                                        <tr x-show="fin.anticipo_por_reintegrar > 0"><td>Anticipo por reintegrar (sin IVA)</td><td class="text-right text-red-600" x-text="money(fin.anticipo_por_reintegrar)"></td></tr>
                                        <tr class="total"><td>Saldo del finiquito</td><td class="text-right" x-text="money(fin.saldo)"></td></tr>
                                    </table>
                                </div>
                                <div class="erp-panel">
                                    <h4 class="erp-h4">Recepción y garantía</h4>
                                    <div class="text-sm">Recepción física: <b x-text="fecha(fin.fecha_recepcion)"></b></div>
                                    <div class="text-sm">Vicios ocultos hasta: <b x-text="fecha(fin.vicios_ocultos_hasta)"></b> · fianza <b x-text="fin.fianza_vicios_ocultos || 'sin registrar'"></b> por <b x-text="money(fin.monto_vicios_ocultos)"></b></div>
                                    <ul x-show="fin.avisos?.length" class="mt-3 list-disc pl-5 text-sm text-amber-700"><template x-for="a in fin.avisos" :key="a"><li x-text="a"></li></template></ul>
                                    <div x-show="c.estatus === 'terminado'" class="mt-4 w-full-in">
                                        <label class="campo">Observaciones del finiquito</label><textarea x-model="finObs" rows="3"></textarea>
                                        <button class="erp-btn b-verde mt-3" @click="registrarFiniquito()"><i class="fas fa-file-signature"></i> Registrar finiquito</button>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- ======================= MODAL ESTIMACIÓN ======================= --}}
    <div class="modal-fondo" x-show="est.abierto" x-cloak @keydown.escape.window="est.abierto = false">
        <div class="modal-caja ancha">
            <header x-text="est.id ? 'Editar estimación' : 'Nueva estimación'"></header>
            <div class="p-4">
                <div class="grid grid-cols-2 gap-3 md:grid-cols-5 w-full-in">
                    <div><label class="campo">Periodo del</label><input type="date" x-model="est.periodo_inicio" @change="previsualizar()"></div>
                    <div><label class="campo">al</label><input type="date" x-model="est.periodo_fin" @change="previsualizar()"></div>
                    <div><label class="campo">Pena manual (opcional)</label><input type="number" step="0.01" x-model="est.pena_manual" @change="previsualizar()" placeholder="Calculada"></div>
                    <div class="md:col-span-2"><label class="campo">Buscar concepto</label><input x-model="est.filtro" placeholder="Clave o descripción"></div>
                </div>
                <div class="mt-3 max-h-[45vh] overflow-auto">
                    <table class="text-sm">
                        <thead><tr><th>Clave</th><th>Descripción</th><th>Unidad</th><th class="text-right">Contratado</th><th class="text-right">Anterior</th><th class="text-right">Esta estimación</th><th class="text-right">P.U.</th><th class="text-right">Importe</th></tr></thead>
                        <tbody>
                            <template x-for="x in conceptosEst()" :key="x.id">
                                <tr>
                                    <td class="whitespace-nowrap font-semibold" x-text="x.clave"></td>
                                    <td class="text-xs" x-text="x.descripcion.length > 140 ? x.descripcion.slice(0, 140) + '…' : x.descripcion"></td>
                                    <td x-text="x.unidad"></td>
                                    <td class="text-right" x-text="num(x.cantidad, 4)"></td>
                                    <td class="text-right" x-text="num(anterior(x), 4)"></td>
                                    <td class="text-right"><input type="number" step="0.0001" min="0" class="cant" x-model="est.cant[x.id]" @change="previsualizar()"></td>
                                    <td class="text-right" x-text="money(x.precio_unitario)"></td>
                                    <td class="text-right" x-text="money((+est.cant[x.id] || 0) * x.precio_unitario)"></td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
                <div class="mt-3 grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div class="w-full-in"><label class="campo">Observaciones</label><textarea x-model="est.observaciones" rows="4"></textarea></div>
                    <div>
                        <div x-show="est.error" class="rounded border border-red-300 bg-red-50 p-2 text-sm text-red-700" x-text="est.error"></div>
                        <table class="resumen text-sm" x-show="est.prev && !est.error">
                            <tr><td>Importe de obra</td><td class="text-right" x-text="money(est.prev?.importe)"></td></tr>
                            <tr x-show="est.prev?.ajuste_costos"><td x-text="'Ajuste de costos (factor ' + ((est.prev?.factor_ajuste || 0) * 100).toFixed(4) + '%)'"></td><td class="text-right" x-text="money(est.prev?.ajuste_costos)"></td></tr>
                            <tr><td>IVA</td><td class="text-right" x-text="money(est.prev?.iva)"></td></tr>
                            <tr><td>Amortización de anticipo (+ IVA)</td><td class="text-right" x-text="'− ' + money((est.prev?.amortizacion_anticipo || 0) + (est.prev?.iva_amortizacion || 0))"></td></tr>
                            <template x-for="r in est.prev?.retenciones_detalle || []" :key="r.clave"><tr><td x-text="r.nombre"></td><td class="text-right" x-text="'− ' + money(r.monto)"></td></tr></template>
                            <tr x-show="est.prev?.pena > 0"><td x-text="'Penas' + (est.prev?.dias_atraso ? ' (' + est.prev.dias_atraso + ' días)' : '')"></td><td class="text-right" x-text="'− ' + money(est.prev?.pena)"></td></tr>
                            <tr class="total"><td>Neto a cobrar</td><td class="text-right" x-text="money(est.prev?.neto)"></td></tr>
                            <tr><td class="text-xs text-gray-500">Total del CFDI</td><td class="text-right text-xs text-gray-500" x-text="money(est.prev?.factura_total)"></td></tr>
                        </table>
                    </div>
                </div>
            </div>
            <footer>
                <button class="erp-btn b-gris" @click="est.abierto = false">Cerrar</button>
                <button class="erp-btn" @click="guardarEstimacion()" :disabled="est.guardando"><i class="fas fa-save"></i> Guardar</button>
            </footer>
        </div>
    </div>

    {{-- ======================= MODAL CONVENIO ======================= --}}
    <div class="modal-fondo" x-show="conv.abierto" x-cloak @keydown.escape.window="conv.abierto = false">
        <div class="modal-caja ancha">
            <header>Convenio modificatorio</header>
            <div class="p-4">
                <div class="grid grid-cols-2 gap-3 md:grid-cols-4 w-full-in">
                    <div><label class="campo">Fecha</label><input type="date" x-model="conv.fecha"></div>
                    <div><label class="campo">Días de ampliación (±)</label><input type="number" x-model="conv.dias_plazo"></div>
                    <div class="md:col-span-2"><label class="campo">Motivo</label><input x-model="conv.motivo"></div>
                    <div class="md:col-span-4"><label class="campo">Dictamen técnico (obligatorio si se rebasa el 25 % del monto o del plazo)</label><input x-model="conv.dictamen"></div>
                </div>
                <div class="mt-3 max-h-[35vh] overflow-auto">
                    <table class="text-sm">
                        <thead><tr><th>Clave</th><th>Descripción</th><th class="text-right">Vigente</th><th class="text-right">Estimado</th><th class="text-right">Aditiva (+) / deductiva (−)</th><th class="text-right">Importe</th></tr></thead>
                        <tbody>
                            <template x-for="x in d.conceptos" :key="x.id">
                                <tr>
                                    <td class="font-semibold" x-text="x.clave"></td>
                                    <td class="text-xs" x-text="x.descripcion.length > 110 ? x.descripcion.slice(0, 110) + '…' : x.descripcion"></td>
                                    <td class="text-right" x-text="num(x.cantidad, 4)"></td>
                                    <td class="text-right" x-text="num(x.estimado, 4)"></td>
                                    <td class="text-right"><input type="number" step="0.0001" class="cant" x-model="conv.delta[x.id]"></td>
                                    <td class="text-right" x-text="money((+conv.delta[x.id] || 0) * x.precio_unitario)"></td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
                <h4 class="erp-h4 mt-3">Conceptos extraordinarios</h4>
                <template x-for="(n, i) in conv.nuevos" :key="i">
                    <div class="mb-2 grid grid-cols-12 gap-2">
                        <input class="col-span-2" x-model="n.clave" placeholder="Clave">
                        <input class="col-span-5" x-model="n.descripcion" placeholder="Descripción">
                        <input class="col-span-1" x-model="n.unidad" placeholder="Unidad">
                        <input class="col-span-2 text-right" type="number" step="0.0001" x-model="n.cantidad" placeholder="Cantidad">
                        <input class="col-span-1 text-right" type="number" step="0.01" x-model="n.precio_unitario" placeholder="P.U.">
                        <button class="erp-ico b-rojo" @click="conv.nuevos.splice(i, 1)"><i class="fas fa-times"></i></button>
                    </div>
                </template>
                <button class="erp-btn b-linea" @click="conv.nuevos.push({ clave: '', descripcion: '', unidad: '', cantidad: '', precio_unitario: '' })"><i class="fas fa-plus"></i> Extraordinario</button>
                <div class="mt-3 text-right text-sm">Efecto en el monto: <b x-text="money(importeConvenio())"></b>
                    <span class="text-gray-500" x-text="'(' + (e.monto_original > 0 ? num((e.monto_vigente - e.monto_original + importeConvenio()) / e.monto_original * 100) : 0) + '% acumulado)'"></span></div>
            </div>
            <footer>
                <button class="erp-btn b-gris" @click="conv.abierto = false">Cerrar</button>
                <button class="erp-btn" @click="guardarConvenio()"><i class="fas fa-save"></i> Registrar convenio</button>
            </footer>
        </div>
    </div>

    {{-- ======================= MODAL AJUSTE ======================= --}}
    <div class="modal-fondo" x-show="aj.abierto" x-cloak @keydown.escape.window="aj.abierto = false">
        <div class="modal-caja">
            <header>Solicitud de ajuste de costos</header>
            <div class="grid grid-cols-2 gap-3 p-4 w-full-in">
                <div><label class="campo">Fecha de solicitud</label><input type="date" x-model="aj.fecha_solicitud"></div>
                <div><label class="campo">Aplica desde</label><input type="date" x-model="aj.vigente_desde"></div>
                <div><label class="campo">Factor acumulado (%)</label><input type="number" step="0.0001" x-model="aj.factor_pct" placeholder="3.45"></div>
                <div><label class="campo">Oficio</label><input x-model="aj.oficio"></div>
                <div class="col-span-2"><label class="campo">Método / índices</label><input x-model="aj.metodo" placeholder="Índices INPP (INEGI), mes base de la propuesta vs. mes de ajuste"></div>
                <div class="col-span-2"><label class="campo">Observaciones</label><textarea x-model="aj.observaciones" rows="2"></textarea></div>
            </div>
            <footer>
                <button class="erp-btn b-gris" @click="aj.abierto = false">Cerrar</button>
                <button class="erp-btn" @click="guardarAjuste()"><i class="fas fa-save"></i> Guardar</button>
            </footer>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
function contratoObra(id) {
    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
    const base = '/proyectos/contratos-obra/' + id;
    const hoy = () => new Date().toISOString().slice(0, 10);
    return {
        id, cargando: true, tab: 'contrato',
        d: { contrato: { retenciones: [] }, conceptos: [], convenios: [], ajustes: [], ajuste_pendiente: { detalle: [], total: 0 }, estimaciones: [], facturas: [],
             estado: {}, clientes: [], series: [], modalidades: {}, proyecto: {}, licitacion: null, garantias_licitacion: [] },
        c: {}, e: {}, f: { retenciones: [] }, cat: [], fin: null, finObs: '',
        est: { abierto: false, id: null, periodo_inicio: '', periodo_fin: '', pena_manual: '', observaciones: '', cant: {}, filtro: '', prev: null, error: '', guardando: false },
        conv: { abierto: false, fecha: '', dias_plazo: 0, motivo: '', dictamen: '', delta: {}, nuevos: [] },
        aj: { abierto: false, id: null, fecha_solicitud: '', vigente_desde: '', factor_pct: '', metodo: '', oficio: '', observaciones: '' },
        tabs: [],
        init() {
            this.tabs = [
                { id: 'contrato', label: 'Contrato', icon: 'fas fa-file-contract' },
                { id: 'catalogo', label: 'Catálogo', icon: 'fas fa-list-ol', count: () => this.d.conceptos.length },
                { id: 'estimaciones', label: 'Estimaciones', icon: 'fas fa-ruler-combined', count: () => this.d.estimaciones.filter(x => x.estatus !== 'cancelada').length },
                { id: 'convenios', label: 'Convenios', icon: 'fas fa-handshake', count: () => this.d.convenios.length },
                { id: 'ajustes', label: 'Ajuste de costos', icon: 'fas fa-chart-line', count: () => this.d.ajustes.filter(a => a.estatus === 'solicitado').length },
                { id: 'cfdi', label: 'Anticipo y CFDI', icon: 'fas fa-file-invoice-dollar', count: () => this.d.facturas.filter(f => +f.estatus === 1).length },
                { id: 'finiquito', label: 'Finiquito', icon: 'fas fa-file-signature' },
            ];
            if (location.hash) this.tab = location.hash.slice(1);
            this.$watch('tab', t => { history.replaceState(null, '', '#' + t); if (t === 'finiquito') this.cargarFiniquito(); });
        },
        money(v) { const n = Number(v) || 0; return (n < -0.004 ? '−$' : '$') + Math.abs(n).toLocaleString('es-MX', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); },
        num(v, dec = 2) { return (Number(v) || 0).toLocaleString('es-MX', { minimumFractionDigits: dec > 2 ? 0 : dec, maximumFractionDigits: dec }); },
        fecha(v) { if (!v) return '—'; const [y, m, d] = String(v).slice(0, 10).split('-'); return `${d}/${m}/${y}`; },
        badge(s) { return { borrador: 'bg-gray-200 text-gray-700', vigente: 'bg-blue-100 text-blue-800', terminado: 'bg-amber-100 text-amber-800', finiquitado: 'bg-green-100 text-green-800', cancelado: 'bg-red-100 text-red-700' }[s]; },
        badgeEst(s) { return { borrador: 'bg-gray-200 text-gray-700', presentada: 'bg-blue-100 text-blue-800', autorizada: 'bg-amber-100 text-amber-800', cobrada: 'bg-green-100 text-green-800', cancelada: 'bg-red-100 text-red-700' }[s]; },
        txtFac(s) { return { 1: 'pendiente', 10: 'timbrando', 19: 'timbrada', 20: 'cancelando', 21: 'cancelada' }[+s] || s; },
        badgeFac(s) { return { 1: 'bg-gray-200 text-gray-700', 10: 'bg-blue-100 text-blue-800', 19: 'bg-green-100 text-green-800', 20: 'bg-amber-100 text-amber-800', 21: 'bg-red-100 text-red-700' }[+s]; },
        cliente() { return this.d.clientes.find(k => String(k.contacto_id) === String(this.c.contacto_id)); },
        editable() { return ['borrador', 'vigente'].includes(this.c.estatus); },
        conEstimaciones() { return this.c.estatus !== 'borrador' && this.d.estimaciones.some(x => x.estatus !== 'cancelada'); },
        totalCat() { return this.cat.reduce((s, x) => s + (+x.cantidad || 0) * (+x.precio_unitario || 0), 0); },
        facturasDe(x) { return this.d.facturas.filter(f => f.obra_estimacion_id === x.id && +f.estatus !== 21); },
        facturaVigente(x) { return this.d.facturas.some(f => f.obra_estimacion_id === x.id && f.obra_tipo === 'estimacion' && +f.estatus !== 21); },
        facturaTimbrada(x) { return this.d.facturas.some(f => f.obra_estimacion_id === x.id && f.obra_tipo === 'estimacion' && +f.estatus === 19); },
        notaVigente(x) { return this.d.facturas.some(f => f.obra_estimacion_id === x.id && f.obra_tipo === 'aplicacion_anticipo' && +f.estatus !== 21); },
        anticipoFacturado() { return this.d.facturas.some(f => f.obra_tipo === 'anticipo' && +f.estatus !== 21); },
        numEst(eid) { return this.d.estimaciones.find(x => x.id === eid)?.numero; },
        async api(method, url, body) {
            const r = await fetch(url, { method, headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token }, body: body ? JSON.stringify(body) : undefined });
            let j = {}; try { j = await r.json(); } catch (e) { }
            if (!r.ok || j.success === false) throw new Error(j.message || 'Error ' + r.status);
            return j;
        },
        error(e) { Swal.fire({ icon: 'error', title: 'No se pudo', text: e.message }); },
        ok(j) { Swal.fire({ icon: 'success', title: j.message || 'Listo', timer: 1600, showConfirmButton: false }); },
        async cargar() {
            try {
                const j = await this.api('GET', base + '/datos');
                this.d = j; this.c = j.contrato; this.e = j.estado;
                this.f = JSON.parse(JSON.stringify(j.contrato));
                ['contacto_id', 'cat_serie_id'].forEach(k => this.f[k] = this.f[k] ? String(this.f[k]) : '');
                ['anticipo_porcentaje', 'iva_tasa', 'pena_diaria_porcentaje', 'pena_tope_porcentaje', 'pct_cumplimiento', 'pct_vicios_ocultos', 'anticipo_recibido']
                    .forEach(k => { this.c[k] = Number(this.c[k]); this.f[k] = Number(this.f[k]); });
                this.f.retenciones = (this.f.retenciones || []).map(r => ({ ...r }));
                this.cat = j.conceptos.map(x => ({ partida_id: x.partida_id, clave: x.clave, descripcion: x.descripcion, unidad: x.unidad, cantidad: x.cantidad, precio_unitario: x.precio_unitario }));
                if (this.tab === 'finiquito') this.cargarFiniquito();
            } catch (e) { this.error(e); }
            this.cargando = false;
        },
        async post(url, body, confirmar) {
            if (confirmar) { const r = await Swal.fire({ icon: 'question', title: confirmar, showCancelButton: true, confirmButtonText: 'Sí', cancelButtonText: 'No', confirmButtonColor: '#083CAE' }); if (!r.isConfirmed) return; }
            try { const j = await this.api('POST', url, body || {}); this.ok(j); await this.cargar(); return j; } catch (e) { this.error(e); }
        },
        accion(ruta, body, confirmar) { return this.post(base + ruta, body, confirmar); },
        async guardarContrato() {
            try { const j = await this.api('PUT', base, this.f); this.ok(j); await this.cargar(); } catch (e) { this.error(e); }
        },
        guardarCatalogo() { return this.post(base + '/conceptos', { conceptos: this.cat }); },
        async recibir() {
            const r = await Swal.fire({ title: 'Recepción física de la obra', input: 'date', inputValue: hoy(), text: 'Después de la recepción se elabora el finiquito. Las estimaciones en borrador deben presentarse o cancelarse.', showCancelButton: true, confirmButtonText: 'Registrar', cancelButtonText: 'Cancelar', confirmButtonColor: '#083CAE' });
            if (r.isConfirmed) { await this.accion('/estatus', { accion: 'recibir', fecha: r.value }); this.tab = 'finiquito'; }
        },
        async registrarAnticipo() {
            const r = await Swal.fire({ title: 'Anticipo recibido (sin IVA)', html: `<input id="an-monto" type="number" step="0.01" class="swal2-input" value="${this.e.anticipo_recibido || this.e.anticipo_base}"><input id="an-fecha" type="date" class="swal2-input" value="${this.c.anticipo_fecha || hoy()}">`,
                showCancelButton: true, confirmButtonText: 'Registrar', cancelButtonText: 'Cancelar', confirmButtonColor: '#083CAE',
                preConfirm: () => ({ monto: document.getElementById('an-monto').value, fecha: document.getElementById('an-fecha').value }) });
            if (r.isConfirmed) this.accion('/anticipo', r.value);
        },
        async transicion(x, acc, pideFecha, pideMotivo) {
            let body = {};
            if (pideFecha) {
                const r = await Swal.fire({ title: pideFecha, input: 'date', inputValue: hoy(), showCancelButton: true, confirmButtonText: 'Aceptar', cancelButtonText: 'Cancelar', confirmButtonColor: '#083CAE' });
                if (!r.isConfirmed) return; body.fecha = r.value;
            } else if (pideMotivo) {
                const r = await Swal.fire({ title: (acc === 'rechazar' ? 'Rechazar' : 'Cancelar') + ' la estimación ' + x.numero, input: 'text', inputPlaceholder: 'Motivo', showCancelButton: true, confirmButtonText: 'Aceptar', cancelButtonText: 'No', confirmButtonColor: '#dc3545' });
                if (!r.isConfirmed) return; body.motivo = r.value;
            }
            this.post('/proyectos/contratos-obra/estimaciones/' + x.id + '/' + acc, body);
        },
        async timbrar(fa) {
            const r = await Swal.fire({ icon: 'question', title: '¿Timbrar el CFDI ' + (fa.serie || '') + '-' + fa.folio + '?', text: 'Total ' + this.money(Math.abs(fa.total)), showCancelButton: true, confirmButtonText: 'Timbrar', cancelButtonText: 'No', confirmButtonColor: '#083CAE' });
            if (!r.isConfirmed) return;
            Swal.fire({ title: 'Timbrando…', allowOutsideClick: false, didOpen: () => Swal.showLoading() });
            try { const j = await this.api('POST', '/proyectos/contratos-obra/facturas/' + fa.factura_id + '/timbrar'); Swal.fire({ icon: 'success', title: 'CFDI timbrado', text: j.uuid || '' }); }
            catch (e) { this.error(e); }
            this.cargar();
        },
        // ---- estimaciones
        anterior(x) {
            const propia = this.est.id ? (this.d.estimaciones.find(e => e.id === this.est.id)?.lineas.find(l => l.concepto_id === x.id)?.cantidad || 0) : 0;
            return x.estimado - propia;
        },
        conceptosEst() {
            const q = this.est.filtro.trim().toLowerCase();
            return q ? this.d.conceptos.filter(x => (x.clave + ' ' + x.descripcion).toLowerCase().includes(q)) : this.d.conceptos;
        },
        abrirEstimacion(x) {
            const ult = this.d.estimaciones.filter(e => e.tipo === 'obra' && e.estatus !== 'cancelada').map(e => e.periodo_fin).sort().pop();
            let ini = ult ? new Date(ult + 'T00:00:00') : new Date((this.c.fecha_inicio || hoy()) + 'T00:00:00');
            if (ult) ini.setDate(ini.getDate() + 1);
            const fin = new Date(ini); fin.setMonth(fin.getMonth() + 1); fin.setDate(fin.getDate() - 1);
            const iso = dt => dt.toISOString().slice(0, 10);
            this.est = { abierto: true, id: x?.id || null, periodo_inicio: x ? x.periodo_inicio.slice(0, 10) : iso(ini), periodo_fin: x ? x.periodo_fin.slice(0, 10) : iso(fin),
                pena_manual: x?.pena_manual ? x.pena : '', observaciones: x?.observaciones || '', cant: {}, filtro: '', prev: null, error: '', guardando: false };
            (x?.lineas || []).forEach(l => this.est.cant[l.concepto_id] = +l.cantidad);
            this.previsualizar();
        },
        lineasEst() { return Object.entries(this.est.cant).filter(([k, v]) => +v > 0).map(([k, v]) => ({ concepto_id: +k, cantidad: +v })); },
        async previsualizar() {
            try {
                const j = await this.api('POST', base + '/preview', { periodo_inicio: this.est.periodo_inicio, periodo_fin: this.est.periodo_fin, lineas: this.lineasEst(),
                    estimacion_id: this.est.id, pena_manual: this.est.pena_manual === '' ? null : this.est.pena_manual });
                this.est.prev = j.data; this.est.error = '';
            } catch (e) { this.est.error = e.message; }
        },
        async guardarEstimacion() {
            this.est.guardando = true;
            try {
                const body = { periodo_inicio: this.est.periodo_inicio, periodo_fin: this.est.periodo_fin, lineas: this.lineasEst(), observaciones: this.est.observaciones,
                    pena_manual: this.est.pena_manual === '' ? null : this.est.pena_manual };
                const j = await this.api(this.est.id ? 'PUT' : 'POST', base + '/estimaciones' + (this.est.id ? '/' + this.est.id : ''), body);
                this.est.abierto = false; this.ok(j); await this.cargar();
            } catch (e) { this.error(e); }
            this.est.guardando = false;
        },
        estimacionAjuste() { this.accion('/estimacion-ajuste', {}, '¿Crear la estimación de ajuste de costos por ' + this.money(this.d.ajuste_pendiente.total) + '?'); },
        // ---- convenios
        abrirConvenio() { this.conv = { abierto: true, fecha: hoy(), dias_plazo: 0, motivo: '', dictamen: '', delta: {}, nuevos: [] }; },
        importeConvenio() {
            let s = this.d.conceptos.reduce((a, x) => a + (+this.conv.delta[x.id] || 0) * x.precio_unitario, 0);
            return s + this.conv.nuevos.reduce((a, n) => a + (+n.cantidad || 0) * (+n.precio_unitario || 0), 0);
        },
        async guardarConvenio() {
            const lineas = Object.entries(this.conv.delta).filter(([k, v]) => +v !== 0).map(([k, v]) => ({ concepto_id: +k, cantidad: +v }))
                .concat(this.conv.nuevos.filter(n => n.clave || n.descripcion).map(n => ({ ...n, nuevo: true })));
            try { const j = await this.api('POST', base + '/convenios', { fecha: this.conv.fecha, dias_plazo: this.conv.dias_plazo, motivo: this.conv.motivo, dictamen: this.conv.dictamen, lineas });
                this.conv.abierto = false; this.ok(j); await this.cargar(); } catch (e) { this.error(e); }
        },
        // ---- ajustes
        abrirAjuste(a) {
            this.aj = { abierto: true, id: a?.id || null, fecha_solicitud: a?.fecha_solicitud?.slice(0, 10) || hoy(), vigente_desde: a?.vigente_desde?.slice(0, 10) || '',
                factor_pct: a ? +(a.factor * 100).toFixed(4) : '', metodo: a?.metodo || '', oficio: a?.oficio || '', observaciones: a?.observaciones || '' };
        },
        async guardarAjuste() {
            const body = { ...this.aj, factor: (+this.aj.factor_pct || 0) / 100 };
            try { const j = await this.api(this.aj.id ? 'PUT' : 'POST', base + '/ajustes' + (this.aj.id ? '/' + this.aj.id : ''), body); this.aj.abierto = false; this.ok(j); await this.cargar(); }
            catch (e) { this.error(e); }
        },
        async autorizarAjuste(a) {
            const r = await Swal.fire({ title: 'Oficio de autorización', input: 'text', inputValue: a.oficio || '', showCancelButton: true, confirmButtonText: 'Autorizar', cancelButtonText: 'Cancelar', confirmButtonColor: '#083CAE' });
            if (r.isConfirmed) this.post('/proyectos/contratos-obra/ajustes/' + a.id + '/autorizar', { oficio: r.value });
        },
        // ---- finiquito
        async cargarFiniquito() {
            if (this.c.estatus === 'finiquitado') { this.fin = this.c.finiquito; return; }
            if (this.c.estatus !== 'terminado') { this.fin = null; return; }
            try { this.fin = (await this.api('GET', base + '/finiquito')).data; } catch (e) { this.error(e); }
        },
        async registrarFiniquito() {
            const r = await Swal.fire({ icon: 'warning', title: '¿Registrar el finiquito?', text: 'El contrato queda cerrado; solo seguirá vigente la garantía de vicios ocultos.', showCancelButton: true, confirmButtonText: 'Registrar', cancelButtonText: 'No', confirmButtonColor: '#083CAE' });
            if (r.isConfirmed) this.post(base + '/finiquito', { observaciones: this.finObs });
        },
    };
}
</script>
@endsection
