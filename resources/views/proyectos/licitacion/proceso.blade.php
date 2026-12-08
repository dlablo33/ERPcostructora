{{-- Proceso de la licitación conforme a la ley (Nuevo León por omisión): procedimiento y calendario, aclaraciones,
     requisitos de las bases, garantías, apertura con competidores y fallo, expediente. --}}
@extends('layouts.navigation')

@section('content')
@include('proyectos.contratistas.partials.erp-ui')
<style>
    .erp-ui .semaforo { display: inline-flex; width: 22px; height: 22px; border-radius: 50%; align-items: center; justify-content: center; color: #fff; font-size: 11px; flex: none; }
    .erp-ui .modal-fondo { position: fixed; inset: 0; background: rgba(0, 0, 0, .45); z-index: 10050; display: flex; align-items: flex-start; justify-content: center; padding: 120px 12px 40px; overflow-y: auto; }
    /* Por encima de la barra del ERP; las alertas quedan sobre el editor */
    .swal2-container { z-index: 10100 !important; }
    .erp-ui .modal-caja { background: #fff; border-radius: 10px; width: 100%; max-width: 640px; box-shadow: 0 10px 30px rgba(0, 0, 0, .25); }
    .erp-ui .modal-caja header { background: #f4f6f9; border-bottom: 2px solid var(--azul); padding: 12px 18px; border-radius: 10px 10px 0 0; color: var(--azul); font-weight: 600; font-size: 17px; }
    .erp-ui label.campo { display: block; font-size: 12px; font-weight: 600; color: #495057; margin-bottom: 3px; }
    .erp-ui .w-full-in input:not([type=checkbox]), .erp-ui .w-full-in select, .erp-ui .w-full-in textarea { width: 100%; }
</style>
<div class="erp-ui min-h-screen bg-gray-50 text-gray-800" x-data="procesoApp({{ $licitacion->id }})" x-init="cargar()">
    <section class="content container-fluid py-3">
        <div class="card mt-2">
            <div class="card-header erp-head">
                <h2>
                    <i class="fas fa-gavel"></i> Proceso de licitación
                    <span class="erp-folio" x-text="l.no_licitacion"></span>
                    <span x-show="l.estado" class="erp-badge align-middle" :class="badgeEstado(l.estado)" x-text="l.estado"></span>
                </h2>
                <div class="erp-sub">
                    <b x-text="l.nombre"></b> · <span x-text="l.cliente"></span>
                    <span x-show="l.tipo_procedimiento" x-text="'· ' + (cat.procedimientos[l.tipo_procedimiento] || '')"></span>
                    <span x-show="l.ley_aplicable" x-text="'· ' + (cat.leyes[l.ley_aplicable] || '')"></span>
                </div>
            </div>

            <div class="card-body p-4">
                <div class="erp-toolbar">
                    <a href="{{ route('proyectos.activas') }}" class="erp-btn b-gris"><i class="fas fa-arrow-left"></i> Licitaciones</a>
                    <a :href="'/proyectos/cotizaciones?licitacion=' + id" class="erp-btn b-info"><i class="fas fa-file-invoice-dollar"></i> Ofertas (catálogo y versiones)</a>
                    <a :href="'/proyectos/precios-unitarios?licitacion=' + id" class="erp-btn b-verde"><i class="fas fa-calculator"></i> Precios unitarios</a>
                    <a x-show="l.proyecto_id" :href="'/proyectos/presupuesto?proyecto=' + l.proyecto_id" class="erp-btn b-morado"><i class="fas fa-hard-hat"></i> <span x-text="'Proyecto: ' + (l.proyecto || '')"></span></a>
                    <a x-show="l.proyecto_id && ['Ganadora', 'Adjudicada'].includes(l.estado)" :href="'/proyectos/contratos-obra?proyecto=' + l.proyecto_id" class="erp-btn"><i class="fas fa-landmark"></i> Contrato con la dependencia</a>
                    <a :href="'/proyectos/licitaciones/' + id + '/pdf'" target="_blank" class="erp-btn b-oscuro"><i class="fas fa-file-pdf"></i> Ficha PDF</a>
                </div>
                <div x-show="cargando" class="py-10 text-center text-gray-500"><i class="fas fa-spinner fa-spin"></i> Cargando…</div>

                <template x-if="!cargando">
                    <div>
                        {{-- ======================= KPIs ======================= --}}
                        <div class="erp-kpis">
                            <div class="erp-kpi" :class="l.final ? 'c-gris' : (diasLimite() !== null && diasLimite() <= 3 ? 'c-rojo' : 'c-info')">
                                <div class="k-label"><i class="fas fa-hourglass-half"></i> Presentación de propuestas</div>
                                <div class="k-valor" x-text="d.limite_presentacion ? fechaHora(d.limite_presentacion) : 'Sin fecha'"></div>
                                <div class="k-nota" x-text="textoLimite()"></div>
                            </div>
                            <div class="erp-kpi" :class="plazosFalla() ? 'c-rojo' : (plazosAviso() ? 'c-ambar' : 'c-verde')">
                                <div class="k-label"><i class="fas fa-balance-scale"></i> Plazos de ley</div>
                                <div class="k-valor" x-text="l.ley_aplicable !== 'NL' ? '—' : (plazosFalla() ? plazosFalla() + ' por revisar' : 'En regla')"></div>
                                <div class="k-nota" x-text="l.ley_aplicable !== 'NL' ? 'Sólo se revisan con la ley de NL' : (plazosAviso() ? plazosAviso() + ' aviso(s)' : (d.plazos || []).filter(p => p.estado === 'ok').length + ' reglas cumplidas')"></div>
                            </div>
                            <div class="erp-kpi" :class="reqPendientes() ? 'c-ambar' : 'c-verde'">
                                <div class="k-label"><i class="fas fa-tasks"></i> Requisitos listos</div>
                                <div class="k-valor" x-text="reqListos() + ' / ' + reqTotal()"></div>
                                <div class="k-nota" x-text="reqPendientes() ? reqPendientes() + ' obligatorio(s) pendiente(s)' : (reqTotal() ? 'Todo listo' : 'Carga la plantilla de NL')"></div>
                            </div>
                            <div class="erp-kpi c-morado">
                                <div class="k-label"><i class="fas fa-dollar-sign"></i> Nuestra propuesta</div>
                                <div class="k-valor" x-text="money(d.monto_propuesta)"></div>
                                <div class="k-nota" x-text="textoOferta()"></div>
                            </div>
                        </div>

                        <div x-show="l.final" class="mb-4 rounded border p-3 text-sm" :class="l.estado === 'Adjudicada' ? 'border-green-300 bg-green-50 text-green-800' : 'border-gray-300 bg-gray-50 text-gray-700'">
                            <b><i class="fas fa-flag-checkered"></i> Fallo: <span x-text="cat.resultados[l.fallo_resultado] || l.estado"></span></b>
                            <span x-show="l.fallo_fecha" x-text="' · ' + fecha(l.fallo_fecha)"></span>
                            <span x-show="l.fallo_referencia" x-text="' · ' + l.fallo_referencia"></span>
                            <span x-show="l.fallo_monto" x-text="' · ' + money(l.fallo_monto)"></span>
                            <span x-show="l.fallo_ganador" x-text="' · Ganador: ' + l.fallo_ganador"></span>
                            <div x-show="l.fallo_observaciones" class="mt-1 text-xs" x-text="l.fallo_observaciones"></div>
                        </div>

                        {{-- ======================= Pestañas ======================= --}}
                        <div class="erp-nav">
                            <template x-for="t in tabs" :key="t.id">
                                <button type="button" :class="{ activo: tab === t.id }" @click="irA(t.id)">
                                    <i :class="t.icon"></i> <span x-text="t.label"></span>
                                    <span class="cuenta" x-show="t.count && t.count()" x-text="t.count && t.count()"></span>
                                </button>
                            </template>
                        </div>

                        {{-- ======================= PROCEDIMIENTO Y CALENDARIO ======================= --}}
                        <div x-show="tab === 'procedimiento'">
                            <div class="grid gap-4 lg:grid-cols-5">
                                <div class="erp-panel lg:col-span-2 w-full-in">
                                    <h4 class="erp-h4"><i class="fas fa-landmark"></i> Datos del procedimiento</h4>
                                    <div class="grid grid-cols-2 gap-3">
                                        <div class="col-span-2"><label class="campo">Procedimiento</label>
                                            <select x-model="f.tipo_procedimiento"><template x-for="(v, k) in cat.procedimientos" :key="k"><option :value="k" x-text="v" :selected="k === f.tipo_procedimiento"></option></template></select></div>
                                        <div><label class="campo">Ley aplicable</label>
                                            <select x-model="f.ley_aplicable"><template x-for="(v, k) in cat.leyes" :key="k"><option :value="k" x-text="v" :selected="k === f.ley_aplicable"></option></template></select></div>
                                        <div><label class="campo">Ámbito</label>
                                            <select x-model="f.ambito"><template x-for="(v, k) in cat.ambitos" :key="k"><option :value="k" x-text="v" :selected="k === f.ambito"></option></template></select></div>
                                        <div x-show="f.ambito === 'municipal'"><label class="campo">Municipio</label><input type="text" x-model="f.municipio" maxlength="100"></div>
                                        <div :class="f.ambito === 'municipal' ? '' : 'col-span-2'"><label class="campo">Área convocante</label><input type="text" x-model="f.area_convocante" maxlength="200" placeholder="Secretaría / dirección"></div>
                                        <div><label class="campo">Modalidad del contrato</label>
                                            <select x-model="f.modalidad_contrato"><template x-for="(v, k) in cat.modalidades" :key="k"><option :value="k" x-text="v" :selected="k === f.modalidad_contrato"></option></template></select></div>
                                        <div><label class="campo">Medio</label>
                                            <select x-model="f.medio"><template x-for="(v, k) in cat.medios" :key="k"><option :value="k" x-text="v" :selected="k === f.medio"></option></template></select></div>
                                        <div class="col-span-2"><label class="campo">Criterio de evaluación</label>
                                            <select x-model="f.criterio_evaluacion"><template x-for="(v, k) in cat.criterios" :key="k"><option :value="k" x-text="v" :selected="k === f.criterio_evaluacion" :disabled="k === 'puntos_porcentajes' && f.ley_aplicable === 'NL'"></option></template></select></div>
                                        <div><label class="campo">Número en plataforma</label><input type="text" x-model="f.numero_plataforma" maxlength="100"></div>
                                        <div><label class="campo">Origen de los recursos</label><input type="text" x-model="f.origen_recursos" maxlength="150" placeholder="Estatal, federal, FISM…"></div>
                                        <div class="col-span-2"><label class="campo">Liga de la convocatoria</label><input type="url" x-model="f.url_convocatoria" maxlength="500" placeholder="https://"></div>
                                        <div><label class="campo">Capital contable mínimo</label><input type="number" step="0.01" min="0" x-model="f.capital_contable_minimo"></div>
                                        <div><label class="campo">Costo de las bases</label><input type="number" step="0.01" min="0" x-model="f.costo_bases"></div>
                                        <div><label class="campo">Plazo de ejecución (días naturales)</label><input type="number" min="1" x-model="f.plazo_ejecucion_dias"></div>
                                    </div>
                                    <h4 class="erp-h4 mt-4"><i class="fas fa-percent"></i> Garantías y anticipo</h4>
                                    <div class="grid grid-cols-3 gap-3">
                                        <template x-for="p in camposPct" :key="p.k">
                                            <div><label class="campo" x-text="p.label"></label><input type="number" step="0.01" min="0" max="100" x-model="f[p.k]"><div class="text-[11px] text-gray-500" x-text="p.ayuda"></div></div>
                                        </template>
                                    </div>
                                    <div class="mt-4 text-right"><button class="erp-btn" @click="guardarDatos()"><i class="fas fa-save"></i> Guardar datos</button></div>
                                </div>

                                <div class="lg:col-span-3">
                                    <div class="erp-panel">
                                        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                                            <h4 class="erp-h4 m-0"><i class="fas fa-calendar-alt"></i> Calendario del procedimiento</h4>
                                            <div class="flex gap-2">
                                                <button class="erp-btn chico b-gris" @click="sugerirCalendario()" title="Agrega los eventos que falten con los plazos mínimos de la ley"><i class="fas fa-magic"></i> Calendario sugerido</button>
                                                <button class="erp-btn chico" @click="abrir('eventos')"><i class="fas fa-plus"></i> Evento</button>
                                            </div>
                                        </div>
                                        <div class="overflow-x-auto">
                                            <table>
                                                <thead><tr><th>Evento</th><th>Fecha y hora</th><th>Lugar</th><th>Asistencia</th><th></th></tr></thead>
                                                <tbody>
                                                    <template x-for="e in d.eventos" :key="e.id">
                                                        <tr :class="esPasado(e.fecha_hora) ? 'text-gray-500' : ''">
                                                            <td><b x-text="cat.eventos[e.tipo] || e.tipo"></b><div class="text-xs text-gray-500" x-show="e.notas" x-text="e.notas"></div></td>
                                                            <td class="whitespace-nowrap" x-text="fechaHora(e.fecha_hora)"></td>
                                                            <td x-text="e.lugar || '—'"></td>
                                                            <td><span x-show="e.asistio === true" class="erp-badge bg-green-100 text-green-800">Asistió</span><span x-show="e.asistio === false" class="erp-badge bg-red-100 text-red-800">No asistió</span>
                                                                <span x-show="e.asistente" class="text-xs" x-text="' ' + e.asistente"></span></td>
                                                            <td class="whitespace-nowrap text-right">
                                                                <button class="erp-ico" title="Editar" @click="abrir('eventos', e)"><i class="fas fa-pen"></i></button>
                                                                <button class="erp-ico b-rojo" title="Eliminar" @click="eliminar('eventos', e)"><i class="fas fa-trash"></i></button>
                                                            </td>
                                                        </tr>
                                                    </template>
                                                    <tr x-show="!d.eventos?.length"><td colspan="5" class="py-6 text-center text-gray-500">Sin eventos. Usa <b>Calendario sugerido</b> para generarlos desde la publicación.</td></tr>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>

                                    <div class="erp-panel">
                                        <h4 class="erp-h4"><i class="fas fa-balance-scale"></i> Revisión de plazos y reglas de la ley</h4>
                                        <p x-show="l.ley_aplicable !== 'NL'" class="text-sm text-gray-500">La revisión automática sólo está disponible para la Ley de Obras Públicas de Nuevo León.</p>
                                        <ul class="space-y-2" x-show="l.ley_aplicable === 'NL'">
                                            <template x-for="p in d.plazos" :key="p.clave">
                                                <li class="flex items-start gap-3 text-sm">
                                                    <span class="semaforo" :style="'background:' + colorPlazo(p.estado)"><i :class="iconoPlazo(p.estado)"></i></span>
                                                    <div><div><span x-text="p.regla"></span> <span class="text-xs font-semibold text-blue-800" x-text="'(' + p.articulo + ')'"></span></div>
                                                        <div class="text-xs text-gray-500" x-text="p.detalle"></div></div>
                                                </li>
                                            </template>
                                        </ul>
                                        <p class="mt-3 text-[11px] text-gray-500">{{ $notaHabiles }}</p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- ======================= ACLARACIONES ======================= --}}
                        <div x-show="tab === 'aclaraciones'">
                            <div class="erp-toolbar">
                                <span class="text-sm text-gray-600">Las respuestas de la junta forman parte de las bases (art. 37). Marca las que cambian la propuesta para revisarlas antes de presentar.</span>
                                <button class="erp-btn ml-auto" @click="abrir('aclaraciones')"><i class="fas fa-plus"></i> Pregunta</button>
                            </div>
                            <div class="overflow-x-auto">
                                <table>
                                    <thead><tr><th>#</th><th>Origen</th><th>Pregunta</th><th>Respuesta</th><th>Afecta</th><th></th></tr></thead>
                                    <tbody>
                                        <template x-for="a in d.aclaraciones" :key="a.id">
                                            <tr>
                                                <td x-text="a.numero"></td>
                                                <td class="whitespace-nowrap" x-text="origenes[a.origen]"></td>
                                                <td class="whitespace-pre-line" x-text="a.pregunta"></td>
                                                <td class="whitespace-pre-line" :class="a.respuesta ? '' : 'text-gray-400'" x-text="a.respuesta || 'Sin respuesta'"></td>
                                                <td><span x-show="a.afecta_propuesta" class="erp-badge bg-amber-100 text-amber-800">Sí</span></td>
                                                <td class="whitespace-nowrap text-right">
                                                    <button class="erp-ico" title="Editar" @click="abrir('aclaraciones', a)"><i class="fas fa-pen"></i></button>
                                                    <button class="erp-ico b-rojo" title="Eliminar" @click="eliminar('aclaraciones', a)"><i class="fas fa-trash"></i></button>
                                                </td>
                                            </tr>
                                        </template>
                                        <tr x-show="!d.aclaraciones?.length"><td colspan="6" class="py-6 text-center text-gray-500">Sin preguntas registradas.</td></tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        {{-- ======================= REQUISITOS ======================= --}}
                        <div x-show="tab === 'requisitos'">
                            <div class="erp-kpis">
                                <template x-for="(a, sobre) in d.avance_requisitos" :key="sobre">
                                    <div class="erp-kpi" :class="a.pendientes_obligatorios ? 'c-ambar' : (a.total ? 'c-verde' : 'c-gris')">
                                        <div class="k-label" x-text="a.label"></div>
                                        <div class="k-valor" x-text="a.listos + ' / ' + a.total"></div>
                                        <div class="mt-1 h-2 overflow-hidden rounded bg-gray-200"><div class="h-2" style="background:#28a745" :style="'width:' + (a.total ? a.listos / a.total * 100 : 0) + '%'"></div></div>
                                    </div>
                                </template>
                            </div>
                            <div class="erp-toolbar">
                                <select x-model="filtroSobre"><option value="">Todos los sobres</option><template x-for="(v, k) in cat.sobres" :key="k"><option :value="k" x-text="v"></option></template></select>
                                <select x-model="filtroEstatus"><option value="">Todos los estatus</option><template x-for="(v, k) in cat.estatus_requisito" :key="k"><option :value="k" x-text="v"></option></template></select>
                                <div class="ml-auto flex gap-2">
                                    <button class="erp-btn b-gris" @click="cargarPlantilla()"><i class="fas fa-clipboard-list"></i> Plantilla Nuevo León</button>
                                    <button class="erp-btn" @click="abrir('requisitos')"><i class="fas fa-plus"></i> Requisito</button>
                                </div>
                            </div>
                            <div class="overflow-x-auto">
                                <table>
                                    <thead><tr><th>Clave</th><th>Requisito</th><th>Fundamento</th><th>Responsable</th><th>Compromiso</th><th>Archivo</th><th>Estatus</th><th></th></tr></thead>
                                    <tbody>
                                        <template x-for="r in requisitosFiltrados()" :key="r.id">
                                            <tr>
                                                <td class="whitespace-nowrap"><b x-text="r.clave || '—'"></b><div class="text-[11px] text-gray-500" x-text="cat.sobres[r.sobre]"></div></td>
                                                <td><span x-text="r.descripcion"></span> <span x-show="!r.obligatorio" class="text-[11px] text-gray-500">(opcional)</span>
                                                    <div class="text-xs text-gray-500" x-show="r.notas" x-text="r.notas"></div></td>
                                                <td class="whitespace-nowrap text-xs" x-text="r.fundamento || ''"></td>
                                                <td class="text-xs" x-text="nombreUsuario(r.responsable_id)"></td>
                                                <td class="whitespace-nowrap text-xs" :class="vencido(r) ? 'font-bold text-red-700' : ''" x-text="fecha(r.fecha_compromiso) || '—'"></td>
                                                <td class="text-xs"><a x-show="r.documento_id" :href="urlDoc(r.documento_id)" class="text-blue-700 underline" x-text="nombreDoc(r.documento_id)"></a></td>
                                                <td>
                                                    <select :value="r.estatus" @change="cambiarEstatusRequisito(r, $event.target.value)" class="text-xs">
                                                        <template x-for="(v, k) in cat.estatus_requisito" :key="k"><option :value="k" x-text="v" :selected="k === r.estatus"></option></template>
                                                    </select>
                                                </td>
                                                <td class="whitespace-nowrap text-right">
                                                    <button class="erp-ico" title="Editar" @click="abrir('requisitos', r)"><i class="fas fa-pen"></i></button>
                                                    <button class="erp-ico b-rojo" title="Eliminar" @click="eliminar('requisitos', r)"><i class="fas fa-trash"></i></button>
                                                </td>
                                            </tr>
                                        </template>
                                        <tr x-show="!requisitosFiltrados().length"><td colspan="8" class="py-6 text-center text-gray-500">Sin requisitos. Carga la <b>Plantilla Nuevo León</b> y ajústala a las bases de esta convocatoria.</td></tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        {{-- ======================= GARANTÍAS ======================= --}}
                        <div x-show="tab === 'garantias'">
                            <div class="erp-kpis">
                                <template x-for="(g, tipo) in d.garantias_sugeridas" :key="tipo">
                                    <div class="erp-kpi" :class="tieneGarantia(tipo) ? 'c-verde' : 'c-gris'">
                                        <div class="k-label" x-text="cat.tipos_garantia[tipo]"></div>
                                        <div class="k-valor" x-text="money(g.monto)"></div>
                                        <div class="k-nota" x-text="num(g.porcentaje, 2) + '% de ' + money(g.base)"></div>
                                        <button x-show="!tieneGarantia(tipo) && g.monto > 0" class="erp-ico mt-2" @click="abrir('garantias', null, { tipo, monto: g.monto, porcentaje: g.porcentaje })"><i class="fas fa-plus"></i> Registrar</button>
                                        <div x-show="tieneGarantia(tipo)" class="mt-1 text-xs font-semibold text-green-800"><i class="fas fa-check"></i> Registrada</div>
                                    </div>
                                </template>
                            </div>
                            <p class="mb-3 text-xs text-gray-500">Seriedad sobre el monto de la propuesta (art. 40 I); anticipo, cumplimiento (10%, dentro de 15 días hábiles del fallo) y vicios ocultos (10%, un año desde la recepción) sobre el monto adjudicado.</p>
                            <div class="erp-toolbar"><button class="erp-btn ml-auto" @click="abrir('garantias')"><i class="fas fa-plus"></i> Garantía</button></div>
                            <div class="overflow-x-auto">
                                <table>
                                    <thead><tr><th>Tipo</th><th>Forma</th><th>Emisor / número</th><th class="text-right">Monto</th><th>Emisión</th><th>Vigencia</th><th>Archivo</th><th>Estatus</th><th></th></tr></thead>
                                    <tbody>
                                        <template x-for="g in d.garantias" :key="g.id">
                                            <tr>
                                                <td><b x-text="cat.tipos_garantia[g.tipo]"></b><div class="text-[11px] text-gray-500" x-show="g.porcentaje" x-text="num(g.porcentaje, 2) + '%'"></div></td>
                                                <td x-text="cat.formas_garantia[g.forma]"></td>
                                                <td><span x-text="g.emisor || '—'"></span><div class="text-xs text-gray-500" x-text="g.numero || ''"></div></td>
                                                <td class="text-right font-semibold" x-text="money(g.monto)"></td>
                                                <td class="whitespace-nowrap" x-text="fecha(g.fecha_emision) || '—'"></td>
                                                <td class="whitespace-nowrap" :class="porVencer(g) ? 'font-bold text-red-700' : ''" x-text="fecha(g.vigencia_hasta) || '—'"></td>
                                                <td class="text-xs"><a x-show="g.documento_id" :href="urlDoc(g.documento_id)" class="text-blue-700 underline" x-text="nombreDoc(g.documento_id)"></a></td>
                                                <td><span class="erp-badge" :class="badgeGarantia(g.estatus)" x-text="cat.estatus_garantia[g.estatus]"></span></td>
                                                <td class="whitespace-nowrap text-right">
                                                    <button class="erp-ico" title="Editar" @click="abrir('garantias', g)"><i class="fas fa-pen"></i></button>
                                                    <button class="erp-ico b-rojo" title="Eliminar" @click="eliminar('garantias', g)"><i class="fas fa-trash"></i></button>
                                                </td>
                                            </tr>
                                        </template>
                                        <tr x-show="!d.garantias?.length"><td colspan="9" class="py-6 text-center text-gray-500">Sin garantías registradas.</td></tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        {{-- ======================= APERTURA Y FALLO ======================= --}}
                        <div x-show="tab === 'fallo'" id="fallo">
                            <div class="erp-panel">
                                <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                                    <h4 class="erp-h4 m-0"><i class="fas fa-users"></i> Acta de apertura: licitantes y montos</h4>
                                    <button class="erp-btn chico" @click="abrir('participantes')"><i class="fas fa-plus"></i> Licitante</button>
                                </div>
                                <p class="mb-3 text-xs text-gray-500">Criterio binario (arts. 32 VII y 58): entre las propuestas solventes gana la de precio más bajo. Si el ganador no firma, se puede adjudicar a la siguiente si no excede en más de 10% (art. 62).</p>
                                <div class="overflow-x-auto">
                                    <table>
                                        <thead><tr><th>Lugar</th><th>Licitante</th><th class="text-right">Monto propuesto</th><th class="text-right">vs. más baja</th><th class="text-right">vs. nuestra</th><th>Técnica</th><th>Económica</th><th></th></tr></thead>
                                        <tbody>
                                            <template x-for="p in d.participantes" :key="p.id">
                                                <tr :class="p.es_nuestra ? 'bg-blue-100' : ''">
                                                    <td class="text-center font-bold" x-text="p.lugar || '—'"></td>
                                                    <td><b x-text="p.empresa"></b> <span x-show="p.es_nuestra" class="erp-badge bg-blue-100 text-blue-800">Nosotros</span>
                                                        <span x-show="p.ganador" class="erp-badge bg-green-100 text-green-800">Ganador</span>
                                                        <span x-show="p.segundo_lugar_10" class="erp-badge bg-amber-100 text-amber-800" title="Art. 62">Dentro del 10%</span>
                                                        <div class="text-xs text-gray-500" x-text="p.rfc || ''"></div>
                                                        <div class="text-xs text-red-700" x-show="p.motivo_descalificacion" x-text="p.motivo_descalificacion"></div></td>
                                                    <td class="text-right font-semibold" x-text="p.monto_propuesta !== null ? money(p.monto_propuesta) : '—'"></td>
                                                    <td class="text-right" x-text="p.dif_vs_mejor !== null ? (p.dif_vs_mejor > 0 ? '+' : '') + num(p.dif_vs_mejor, 2) + '%' : ''"></td>
                                                    <td class="text-right" :class="p.vs_nuestra < 0 ? 'text-red-700' : 'text-green-800'" x-text="p.vs_nuestra !== null ? (p.vs_nuestra > 0 ? '+' : '') + num(p.vs_nuestra, 2) + '%' : ''"></td>
                                                    <td x-html="solv(p.solvente_tecnica)"></td>
                                                    <td x-html="solv(p.solvente_economica)"></td>
                                                    <td class="whitespace-nowrap text-right">
                                                        <button class="erp-ico" title="Editar" @click="abrir('participantes', p)"><i class="fas fa-pen"></i></button>
                                                        <button class="erp-ico b-rojo" title="Eliminar" @click="eliminar('participantes', p)"><i class="fas fa-trash"></i></button>
                                                    </td>
                                                </tr>
                                            </template>
                                            <tr x-show="!d.participantes?.length"><td colspan="8" class="py-6 text-center text-gray-500">Captura a los licitantes del acta de apertura, incluida nuestra empresa.</td></tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            <div class="erp-panel w-full-in" x-show="!l.final">
                                <h4 class="erp-h4"><i class="fas fa-gavel"></i> Registrar fallo</h4>
                                <div class="grid gap-3 md:grid-cols-4">
                                    <div><label class="campo">Resultado</label>
                                        <select x-model="fallo.resultado"><template x-for="(v, k) in cat.resultados" :key="k"><option :value="k" x-text="v"></option></template></select></div>
                                    <div><label class="campo">Fecha del fallo</label><input type="date" x-model="fallo.fecha" :max="hoy()"></div>
                                    <div class="md:col-span-2"><label class="campo">Referencia del acta</label><input type="text" x-model="fallo.referencia" maxlength="255" placeholder="Número u oficio del acta de fallo"></div>
                                    <template x-if="fallo.resultado === 'ganada'">
                                        <div class="contents">
                                            <div x-show="d.ofertas?.length"><label class="campo">Versión presentada</label>
                                                <select x-model="fallo.oferta_id"><option value="">Elegir…</option>
                                                    <template x-for="o in d.ofertas.filter(o => o.presentada_at)" :key="o.id"><option :value="o.id" x-text="'Versión ' + o.version + ' · ' + money(o.importe)"></option></template></select></div>
                                            <div class="md:col-span-2"><label class="campo">Proyecto de la obra</label>
                                                <select x-model="fallo.proyecto_id"><option value="">Elegir…</option>
                                                    @foreach ($proyectos as $p)<option value="{{ $p->id }}">{{ $p->codigo ? $p->codigo . ' · ' : '' }}{{ $p->nombre }}</option>@endforeach</select></div>
                                            <div x-show="d.ofertas?.length" class="flex items-end"><label class="flex items-center gap-2 text-sm"><input type="checkbox" x-model="fallo.copiar_presupuesto"> Copiar catálogo al presupuesto (costo y precio de venta)</label></div>
                                        </div>
                                    </template>
                                    <div><label class="campo">Monto adjudicado</label><input type="number" step="0.01" min="0" x-model="fallo.monto" :placeholder="fallo.resultado === 'ganada' ? 'Por omisión, el de la versión' : ''"></div>
                                    <div x-show="fallo.resultado !== 'ganada'" class="md:col-span-2"><label class="campo">Ganador</label>
                                        <input type="text" x-model="fallo.ganador" maxlength="255" list="lista-licitantes" placeholder="Empresa ganadora">
                                        <datalist id="lista-licitantes"><template x-for="p in d.participantes" :key="p.id"><option :value="p.empresa"></option></template></datalist></div>
                                    <div class="md:col-span-4"><label class="campo">Observaciones</label><textarea rows="2" x-model="fallo.observaciones" maxlength="2000" placeholder="Motivos de la descalificación, causas de la cancelación…"></textarea></div>
                                </div>
                                <div class="mt-3 text-right"><button class="erp-btn" :class="fallo.resultado === 'ganada' ? 'b-verde' : 'b-oscuro'" @click="registrarFallo()"><i class="fas fa-gavel"></i> Registrar fallo</button></div>
                            </div>
                        </div>

                        {{-- ======================= EXPEDIENTE ======================= --}}
                        <div x-show="tab === 'expediente'">
                            <div class="erp-panel">
                                <h4 class="erp-h4"><i class="fas fa-upload"></i> Agregar documentos</h4>
                                <div class="flex flex-wrap items-end gap-3">
                                    <div><label class="campo">Tipo</label>
                                        <select x-model="subida.tipo"><template x-for="(v, k) in cat.tipos_documento" :key="k"><option :value="k" x-text="v" :selected="k === subida.tipo"></option></template></select></div>
                                    <div><label class="campo">Archivos (hasta 5, 15 MB c/u)</label><input type="file" multiple x-ref="archivos" accept=".pdf,.docx,.xlsx,.csv,.txt,.jpg,.jpeg,.png"></div>
                                    <button class="erp-btn" @click="subir()" :disabled="subiendo"><i class="fas" :class="subiendo ? 'fa-spinner fa-spin' : 'fa-upload'"></i> Subir</button>
                                </div>
                            </div>
                            <div class="overflow-x-auto">
                                <table>
                                    <thead><tr><th>Documento</th><th>Tipo</th><th class="text-right">Tamaño</th><th>Fecha</th><th></th></tr></thead>
                                    <tbody>
                                        <template x-for="doc in d.documentos" :key="doc.id">
                                            <tr>
                                                <td><a :href="urlDoc(doc.id)" class="text-blue-700 underline" x-text="doc.nombre"></a></td>
                                                <td x-text="cat.tipos_documento[doc.tipo] || doc.tipo"></td>
                                                <td class="text-right" x-text="tamano(doc.tamano)"></td>
                                                <td class="whitespace-nowrap" x-text="fecha(doc.fecha)"></td>
                                                <td class="text-right"><button class="erp-ico b-rojo" title="Eliminar" @click="eliminarDoc(doc)"><i class="fas fa-trash"></i></button></td>
                                            </tr>
                                        </template>
                                        <tr x-show="!d.documentos?.length"><td colspan="5" class="py-6 text-center text-gray-500">Sin documentos en el expediente.</td></tr>
                                    </tbody>
                                </table>
                            </div>
                            <div class="erp-panel mt-4" x-show="d.historial?.length">
                                <h4 class="erp-h4"><i class="fas fa-history"></i> Historial</h4>
                                <ul class="space-y-1 text-sm">
                                    <template x-for="(h, i) in d.historial.slice(0, 30)" :key="i">
                                        <li><span class="text-xs text-gray-500" x-text="fechaHora(h.fecha)"></span> · <b x-text="h.evento"></b> <span class="text-gray-600" x-text="h.detalles ? '— ' + h.detalles : ''"></span> <span class="text-xs text-gray-500" x-text="'(' + (h.nombre_usuario || '') + ')'"></span></li>
                                    </template>
                                </ul>
                            </div>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </section>

    {{-- ======================= Editor genérico ======================= --}}
    <div class="modal-fondo" x-show="ed.abierto" x-cloak @keydown.escape.window="ed.abierto = false" @click.self="ed.abierto = false">
        <div class="modal-caja">
            <header x-text="ed.titulo"></header>
            <div class="grid grid-cols-2 gap-3 p-4 w-full-in">
                <template x-for="c in ed.campos" :key="c.k">
                    <div :class="c.ancho ? 'col-span-2' : ''">
                        <template x-if="c.tipo === 'check'"><label class="mt-5 flex items-center gap-2 text-sm"><input type="checkbox" x-model="ed.f[c.k]"> <span x-text="c.label"></span></label></template>
                        <template x-if="c.tipo !== 'check'"><label class="campo" x-text="c.label + (c.req ? ' *' : '')"></label></template>
                        <template x-if="c.tipo === 'select'">
                            <select x-model="ed.f[c.k]"><option value="" x-show="!c.req">—</option><template x-for="o in c.opciones" :key="o.v"><option :value="o.v" x-text="o.t" :selected="String(o.v) === String(ed.f[c.k])"></option></template></select>
                        </template>
                        <template x-if="c.tipo === 'tri'">
                            <select x-model="ed.f[c.k]"><option value="">Sin evaluar</option><option value="1">Solvente</option><option value="0">Descalificada</option></select>
                        </template>
                        <template x-if="c.tipo === 'textarea'"><textarea rows="3" x-model="ed.f[c.k]"></textarea></template>
                        <template x-if="['text', 'date', 'datetime-local', 'number'].includes(c.tipo)"><input :type="c.tipo" x-model="ed.f[c.k]" :step="c.tipo === 'number' ? '0.01' : null"></template>
                    </div>
                </template>
            </div>
            <div class="flex justify-end gap-2 border-t p-3">
                <button class="erp-btn b-gris" @click="ed.abierto = false">Cancelar</button>
                <button class="erp-btn" @click="guardarEditor()"><i class="fas fa-save"></i> Guardar</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
function procesoApp(id) {
    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
    const cat = @json($catalogos);
    const usuarios = @json($usuarios);
    const opc = obj => Object.entries(obj).map(([v, t]) => ({ v, t }));
    const base = `/proyectos/licitaciones/${id}/proceso`;
    return {
        id, cat, usuarios, cargando: true, d: {}, l: {}, f: {}, tab: 'procedimiento', filtroSobre: '', filtroEstatus: '',
        origenes: { nuestra: 'Nuestra', otro_licitante: 'Otro licitante', convocante: 'Convocante' },
        fallo: { resultado: 'ganada', fecha: new Date().toISOString().slice(0, 10), copiar_presupuesto: false },
        subida: { tipo: 'bases' }, subiendo: false,
        ed: { abierto: false, recurso: null, id: null, titulo: '', campos: [], f: {} },
        camposPct: [
            { k: 'pct_seriedad', label: 'Seriedad %', ayuda: 'Mínimo 5% (art. 40 I)' },
            { k: 'pct_cumplimiento', label: 'Cumplimiento %', ayuda: '10% (art. 40 II)' },
            { k: 'pct_vicios_ocultos', label: 'Vicios ocultos %', ayuda: '10%, un año (art. 79)' },
            { k: 'pct_anticipo_inicio', label: 'Anticipo inicio %', ayuda: 'Hasta 10% (art. 64)' },
            { k: 'pct_anticipo_materiales', label: 'Anticipo materiales %', ayuda: 'Hasta 20% (art. 64)' },
        ],
        get tabs() {
            return [
                { id: 'procedimiento', label: 'Procedimiento y calendario', icon: 'fas fa-calendar-alt', count: () => (this.d.plazos || []).filter(p => p.estado === 'falla').length },
                { id: 'aclaraciones', label: 'Aclaraciones', icon: 'fas fa-question-circle', count: () => (this.d.aclaraciones || []).filter(a => !a.respuesta).length },
                { id: 'requisitos', label: 'Requisitos', icon: 'fas fa-tasks', count: () => this.reqPendientes() },
                { id: 'garantias', label: 'Garantías', icon: 'fas fa-shield-alt', count: () => (this.d.garantias || []).filter(g => this.porVencer(g)).length },
                { id: 'fallo', label: 'Apertura y fallo', icon: 'fas fa-gavel', count: () => (this.d.participantes || []).length },
                { id: 'expediente', label: 'Expediente', icon: 'fas fa-folder-open', count: () => (this.d.documentos || []).length },
            ];
        },

        // ---------------------------------------------------------- utilidades
        money(v) { return '$' + (Number(v) || 0).toLocaleString('es-MX', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); },
        num(v, dec = 2) { return (Number(v) || 0).toLocaleString('es-MX', { minimumFractionDigits: 0, maximumFractionDigits: dec }); },
        hoy() { return new Date().toISOString().slice(0, 10); },
        fecha(v) { if (!v) return ''; const [y, m, dd] = String(v).slice(0, 10).split('-'); return `${dd}/${m}/${y}`; },
        fechaHora(v) { if (!v) return ''; const x = new Date(v); return isNaN(x) ? this.fecha(v) : x.toLocaleString('es-MX', { day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit' }); },
        aLocal(v) { if (!v) return ''; const x = new Date(v); if (isNaN(x)) return ''; x.setMinutes(x.getMinutes() - x.getTimezoneOffset()); return x.toISOString().slice(0, 16); },
        esPasado(v) { return v && new Date(v) < new Date(); },
        tamano(b) { b = Number(b) || 0; return b > 1048576 ? (b / 1048576).toFixed(1) + ' MB' : Math.ceil(b / 1024) + ' KB'; },
        badgeEstado(s) { return { 'En Proceso': 'bg-cyan-100 text-cyan-800', 'Por Vencer': 'bg-amber-100 text-amber-800', 'Vencida': 'bg-red-100 text-red-800', 'Adjudicada': 'bg-green-100 text-green-800', 'No Adjudicada': 'bg-gray-200 text-gray-700', 'Desierta': 'bg-gray-200 text-gray-700', 'Cancelada': 'bg-red-100 text-red-800' }[s] || ''; },
        badgeGarantia(s) { return { en_tramite: 'bg-amber-100 text-amber-800', vigente: 'bg-green-100 text-green-800', devuelta: 'bg-blue-100 text-blue-800', liberada: 'bg-blue-100 text-blue-800', cancelada: 'bg-gray-200 text-gray-700', ejecutada: 'bg-red-100 text-red-800' }[s] || ''; },
        colorPlazo(e) { return { ok: '#28a745', falla: '#dc3545', aviso: '#e0a800', sin_datos: '#adb5bd' }[e]; },
        iconoPlazo(e) { return { ok: 'fas fa-check', falla: 'fas fa-times', aviso: 'fas fa-exclamation', sin_datos: 'fas fa-minus' }[e]; },
        solv(v) { return v === true ? '<span class="erp-badge bg-green-100 text-green-800">Solvente</span>' : (v === false ? '<span class="erp-badge bg-red-100 text-red-800">Descalificada</span>' : '<span class="text-xs text-gray-400">Sin evaluar</span>'); },
        nombreUsuario(uid) { return uid ? (this.usuarios.find(u => u.id === uid)?.name || '') : ''; },
        urlDoc(docId) { return `/proyectos/licitaciones/${this.id}/expediente/${docId}`; },
        nombreDoc(docId) { return (this.d.documentos || []).find(x => x.id === docId)?.nombre || 'Archivo'; },
        vencido(r) { return r.fecha_compromiso && r.estatus !== 'listo' && r.estatus !== 'no_aplica' && r.fecha_compromiso.slice(0, 10) < this.hoy(); },
        porVencer(g) { if (!g.vigencia_hasta || !['vigente', 'en_tramite'].includes(g.estatus)) return false; const dias = (new Date(g.vigencia_hasta.slice(0, 10)) - new Date(this.hoy())) / 86400000; return dias <= 15; },
        tieneGarantia(tipo) { return (this.d.garantias || []).some(g => g.tipo === tipo && !['cancelada'].includes(g.estatus)); },
        diasLimite() { if (!this.d.limite_presentacion) return null; return Math.ceil((new Date(this.d.limite_presentacion) - new Date()) / 86400000); },
        textoLimite() { const n = this.diasLimite(); if (n === null) return 'Captura el evento de presentación'; if (n < 0) return 'Ya pasó · sin versiones nuevas'; return n === 0 ? 'Es hoy' : `Faltan ${n} día(s)`; },
        textoOferta() { const o = (this.d.ofertas || []); const p = o.find(x => x.presentada_at); return p ? `Versión ${p.version} presentada` : (o.length ? `${o.length} versión(es), sin presentar` : 'Monto estimado de la convocatoria'); },
        plazosFalla() { return (this.d.plazos || []).filter(p => p.estado === 'falla').length; },
        plazosAviso() { return (this.d.plazos || []).filter(p => p.estado === 'aviso').length; },
        reqTotal() { return Object.values(this.d.avance_requisitos || {}).reduce((s, a) => s + a.total, 0); },
        reqListos() { return Object.values(this.d.avance_requisitos || {}).reduce((s, a) => s + a.listos, 0); },
        reqPendientes() { return Object.values(this.d.avance_requisitos || {}).reduce((s, a) => s + a.pendientes_obligatorios, 0); },
        requisitosFiltrados() { return (this.d.requisitos || []).filter(r => (!this.filtroSobre || r.sobre === this.filtroSobre) && (!this.filtroEstatus || r.estatus === this.filtroEstatus)); },
        irA(t) { this.tab = t; history.replaceState(null, '', '#' + t); },
        ok(m) { Swal.fire({ icon: 'success', title: m, timer: 1800, showConfirmButton: false }); },
        error(m) { Swal.fire({ icon: 'error', title: 'No se pudo', text: m, confirmButtonColor: '#083CAE' }); },
        async api(method, url, body, esForm = false) {
            const headers = { 'Accept': 'application/json', 'X-CSRF-TOKEN': token };
            if (!esForm) headers['Content-Type'] = 'application/json';
            const r = await fetch(url, { method, headers, body: esForm ? body : (body ? JSON.stringify(body) : undefined) });
            let j = {};
            try { j = await r.json(); } catch (e) { j = { success: false, message: 'Respuesta inválida del servidor (' + r.status + ')' }; }
            if (!r.ok || j.success === false) {
                throw new Error(j.errors ? Object.values(j.errors).flat().join('\n') : (j.message || 'Error ' + r.status));
            }
            return j;
        },
        async ejecutar(fn, mensaje) {
            try { const j = await fn(); this.ok(mensaje || j.message || 'Listo'); await this.cargar(); return true; }
            catch (e) { this.error(e.message); return false; }
        },

        // ---------------------------------------------------------- carga
        async cargar() {
            const h = location.hash.slice(1);
            if (this.cargando && this.tabs.some(t => t.id === h)) this.tab = h;
            try {
                this.d = await this.api('GET', base + '/datos');
                this.l = this.d.licitacion;
                const campos = ['tipo_procedimiento', 'ley_aplicable', 'ambito', 'municipio', 'area_convocante', 'modalidad_contrato', 'criterio_evaluacion', 'medio',
                    'numero_plataforma', 'url_convocatoria', 'origen_recursos', 'capital_contable_minimo', 'costo_bases', 'plazo_ejecucion_dias', ...this.camposPct.map(c => c.k)];
                this.f = Object.fromEntries(campos.map(k => [k, this.l[k] ?? '']));
                const presentada = (this.d.ofertas || []).find(o => o.presentada_at);
                if (presentada && !this.fallo.oferta_id) this.fallo.oferta_id = String(presentada.id);
            } catch (e) { this.error(e.message); }
            this.cargando = false;
        },
        async guardarDatos() {
            const body = { ...this.f };
            ['municipio', 'area_convocante', 'numero_plataforma', 'url_convocatoria', 'origen_recursos', 'capital_contable_minimo', 'costo_bases', 'plazo_ejecucion_dias']
                .forEach(k => { if (body[k] === '') body[k] = null; });
            await this.ejecutar(() => this.api('PUT', base, body));
        },
        async sugerirCalendario() { await this.ejecutar(() => this.api('POST', base + '/calendario-sugerido')); },
        async cargarPlantilla() { await this.ejecutar(() => this.api('POST', base + '/requisitos/plantilla')); },
        async cambiarEstatusRequisito(r, estatus) {
            await this.ejecutar(() => this.api('PUT', `${base}/requisitos/${r.id}`, { ...this.limpiar('requisitos', r), estatus }), 'Estatus actualizado');
        },

        // ---------------------------------------------------------- editor genérico
        definicion(recurso) {
            const docs = (this.d.documentos || []).map(x => ({ v: x.id, t: x.nombre }));
            return {
                eventos: { titulo: 'Evento del calendario', campos: [
                    { k: 'tipo', label: 'Evento', tipo: 'select', opciones: opc(cat.eventos), req: true, ancho: true },
                    { k: 'fecha_hora', label: 'Fecha y hora', tipo: 'datetime-local', req: true },
                    { k: 'lugar', label: 'Lugar', tipo: 'text' },
                    { k: 'asistio', label: 'Asistimos', tipo: 'check' },
                    { k: 'asistente', label: 'Quién asistió', tipo: 'text' },
                    { k: 'notas', label: 'Notas', tipo: 'textarea', ancho: true },
                ], nuevo: { tipo: 'visita_sitio', asistio: false } },
                aclaraciones: { titulo: 'Pregunta de la junta de aclaraciones', campos: [
                    { k: 'origen', label: 'Quién pregunta', tipo: 'select', opciones: opc(this.origenes), req: true },
                    { k: 'afecta_propuesta', label: 'Cambia nuestra propuesta', tipo: 'check' },
                    { k: 'pregunta', label: 'Pregunta', tipo: 'textarea', req: true, ancho: true },
                    { k: 'respuesta', label: 'Respuesta de la convocante', tipo: 'textarea', ancho: true },
                ], nuevo: { origen: 'nuestra', afecta_propuesta: false } },
                requisitos: { titulo: 'Requisito de las bases', campos: [
                    { k: 'sobre', label: 'Sobre', tipo: 'select', opciones: opc(cat.sobres), req: true },
                    { k: 'clave', label: 'Clave', tipo: 'text' },
                    { k: 'descripcion', label: 'Descripción', tipo: 'textarea', req: true, ancho: true },
                    { k: 'fundamento', label: 'Fundamento (artículo / numeral de las bases)', tipo: 'text' },
                    { k: 'obligatorio', label: 'Obligatorio (causa de desechamiento)', tipo: 'check' },
                    { k: 'responsable_id', label: 'Responsable', tipo: 'select', opciones: this.usuarios.map(u => ({ v: u.id, t: u.name })) },
                    { k: 'fecha_compromiso', label: 'Fecha compromiso', tipo: 'date' },
                    { k: 'estatus', label: 'Estatus', tipo: 'select', opciones: opc(cat.estatus_requisito), req: true },
                    { k: 'documento_id', label: 'Archivo del expediente', tipo: 'select', opciones: docs },
                    { k: 'notas', label: 'Notas', tipo: 'textarea', ancho: true },
                ], nuevo: { sobre: 'legal', obligatorio: true, estatus: 'pendiente' } },
                garantias: { titulo: 'Garantía', campos: [
                    { k: 'tipo', label: 'Tipo', tipo: 'select', opciones: opc(cat.tipos_garantia), req: true },
                    { k: 'forma', label: 'Forma', tipo: 'select', opciones: opc(cat.formas_garantia), req: true },
                    { k: 'emisor', label: 'Afianzadora / banco', tipo: 'text' },
                    { k: 'numero', label: 'Número de póliza', tipo: 'text' },
                    { k: 'monto', label: 'Monto', tipo: 'number', req: true },
                    { k: 'porcentaje', label: 'Porcentaje', tipo: 'number' },
                    { k: 'fecha_emision', label: 'Emisión', tipo: 'date' },
                    { k: 'vigencia_hasta', label: 'Vigente hasta', tipo: 'date' },
                    { k: 'estatus', label: 'Estatus', tipo: 'select', opciones: opc(cat.estatus_garantia), req: true },
                    { k: 'documento_id', label: 'Archivo del expediente', tipo: 'select', opciones: docs },
                    { k: 'notas', label: 'Notas', tipo: 'textarea', ancho: true },
                ], nuevo: { tipo: 'seriedad', forma: 'fianza', estatus: 'en_tramite' } },
                participantes: { titulo: 'Licitante del acta de apertura', campos: [
                    { k: 'empresa', label: 'Empresa', tipo: 'text', req: true, ancho: true },
                    { k: 'rfc', label: 'RFC', tipo: 'text' },
                    { k: 'es_nuestra', label: 'Es nuestra empresa', tipo: 'check' },
                    { k: 'monto_propuesta', label: 'Monto propuesto (sin IVA)', tipo: 'number' },
                    { k: 'solvente_tecnica', label: 'Evaluación técnica', tipo: 'tri' },
                    { k: 'solvente_economica', label: 'Evaluación económica', tipo: 'tri' },
                    { k: 'motivo_descalificacion', label: 'Motivo de descalificación', tipo: 'textarea', ancho: true },
                ], nuevo: { es_nuestra: false } },
            }[recurso];
        },
        abrir(recurso, registro = null, extra = {}) {
            const def = this.definicion(recurso);
            const f = registro ? {} : { ...def.nuevo, ...extra };
            def.campos.forEach(c => {
                let v = registro ? registro[c.k] : f[c.k];
                if (c.tipo === 'datetime-local') v = this.aLocal(v);
                if (c.tipo === 'date' && v) v = String(v).slice(0, 10);
                if (c.tipo === 'tri') v = v === true ? '1' : (v === false ? '0' : '');
                if (c.tipo === 'check') v = !!v;
                f[c.k] = v ?? '';
            });
            this.ed = { abierto: true, recurso, id: registro?.id || null, titulo: def.titulo, campos: def.campos, f };
        },
        /** Convierte lo capturado al formato del API (vacíos a null, tri-estado a booleano). */
        limpiar(recurso, origen) {
            const out = {};
            this.definicion(recurso).campos.forEach(c => {
                let v = origen[c.k];
                if (c.tipo === 'tri') v = v === '1' || v === true ? true : (v === '0' || v === false ? false : null);
                else if (c.tipo === 'check') v = !!v;
                else if (v === '' || v === undefined) v = null;
                else if (c.tipo === 'date' && v) v = String(v).slice(0, 10);
                out[c.k] = v;
            });
            return out;
        },
        async guardarEditor() {
            const { recurso, id: rid, f } = this.ed;
            const ok = await this.ejecutar(() => this.api(rid ? 'PUT' : 'POST', rid ? `${base}/${recurso}/${rid}` : `${base}/${recurso}`, this.limpiar(recurso, f)));
            if (ok) this.ed.abierto = false;
        },
        async eliminar(recurso, registro) {
            const r = await Swal.fire({ icon: 'warning', title: '¿Eliminar el registro?', showCancelButton: true, confirmButtonText: 'Eliminar', cancelButtonText: 'No', confirmButtonColor: '#dc3545' });
            if (r.isConfirmed) await this.ejecutar(() => this.api('DELETE', `${base}/${recurso}/${registro.id}`));
        },

        // ---------------------------------------------------------- fallo y expediente
        async registrarFallo() {
            const t = { ganada: 'Ganada: se adjudica y se liga al proyecto', perdida: 'Perdida (No Adjudicada)', desierta: 'Desierta', cancelada: 'Cancelada' }[this.fallo.resultado];
            const r = await Swal.fire({ icon: 'question', title: '¿Registrar el fallo?', text: t + '. El resultado queda como final.', showCancelButton: true, confirmButtonText: 'Registrar', cancelButtonText: 'No', confirmButtonColor: '#083CAE' });
            if (!r.isConfirmed) return;
            const b = { ...this.fallo };
            ['monto', 'oferta_id', 'proyecto_id', 'referencia', 'ganador', 'observaciones'].forEach(k => { if (b[k] === '' || b[k] === undefined) b[k] = null; });
            if (b.resultado !== 'ganada') { b.oferta_id = null; b.proyecto_id = null; b.copiar_presupuesto = false; }
            await this.ejecutar(() => this.api('POST', base + '/fallo', b));
        },
        async subir() {
            const archivos = this.$refs.archivos.files;
            if (!archivos.length) return this.error('Elige al menos un archivo.');
            const fd = new FormData();
            fd.append('tipo_documento', this.subida.tipo);
            [...archivos].forEach(a => fd.append('documentos[]', a));
            this.subiendo = true;
            const ok = await this.ejecutar(() => this.api('POST', `/proyectos/licitaciones/${this.id}/expediente`, fd, true));
            this.subiendo = false;
            if (ok) this.$refs.archivos.value = '';
        },
        async eliminarDoc(doc) {
            const r = await Swal.fire({ icon: 'warning', title: '¿Eliminar el documento?', text: doc.nombre, showCancelButton: true, confirmButtonText: 'Eliminar', cancelButtonText: 'No', confirmButtonColor: '#dc3545' });
            if (r.isConfirmed) await this.ejecutar(() => this.api('DELETE', `/proyectos/licitaciones/${this.id}/documentos/${doc.id}`));
        },
    };
}
</script>
@endsection
