@extends('layouts.navigation')
@section('title', $remate ? 'Remate ' . $remate['folio'] : 'Nueva oportunidad de remate')

@section('content')
<style>[x-cloak]{display:none!important}</style>
<div class="min-h-screen bg-gray-50 text-gray-800 pt-2"
     x-data="fichaRemate(@js($remate), @js($paquete), @js($archivos), @js($catalogos), @js($inversionistas))">
    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-5">
        {{-- Encabezado --}}
        <div class="flex flex-col md:flex-row md:items-end md:justify-between gap-3">
            <div>
                <a href="{{ route('remates.index') }}" class="text-sm text-[#083CAE] hover:underline"><i class="fas fa-arrow-left mr-1"></i> Remates</a>
                <h1 class="text-2xl font-bold text-gray-900 mt-1" x-text="d.id ? d.titulo : 'Nueva oportunidad de remate'"></h1>
                <div class="flex flex-wrap items-center gap-2 mt-1 text-sm" x-show="d.id">
                    <span class="text-gray-500" x-text="d.folio"></span>
                    <span class="text-xs px-2 py-0.5 rounded-full text-white" :style="'background:' + cat.etapas[etapa].color" x-text="cat.etapas[etapa].nombre"></span>
                    <template x-if="p.vinculos?.inmueble"><a :href="p.vinculos.inmueble.url" class="text-[#083CAE] hover:underline"><i class="fas fa-home"></i> <span x-text="p.vinculos.inmueble.clave"></span></a></template>
                    <template x-if="p.vinculos?.proyecto"><a :href="p.vinculos.proyecto.url" class="text-[#083CAE] hover:underline"><i class="fas fa-hard-hat"></i> <span x-text="p.vinculos.proyecto.nombre"></span></a></template>
                </div>
            </div>
            <div class="flex gap-2">
                <button x-show="d.id && !p.vinculos?.inmueble" @click="eliminar()" class="px-3 py-2 text-sm rounded-lg border border-red-300 text-red-600 hover:bg-red-50"><i class="fas fa-trash mr-1"></i> Eliminar</button>
                <button @click="guardar()" :disabled="guardando" class="px-4 py-2 text-sm rounded-lg bg-[#083CAE] text-white hover:bg-blue-800 disabled:opacity-50 font-semibold">
                    <i class="fas fa-save mr-1"></i> <span x-text="d.id ? 'Guardar cambios' : 'Registrar oportunidad'"></span></button>
            </div>
        </div>

        <div x-show="errores.length" x-cloak class="p-3 rounded-lg bg-red-50 border border-red-200 text-sm text-red-700">
            <template x-for="e in errores"><div x-text="e"></div></template>
        </div>

        <div class="grid lg:grid-cols-3 gap-5">
            <div class="lg:col-span-2 space-y-5">
                {{-- Oportunidad --}}
                <section class="bg-white rounded-xl border border-gray-200 p-5">
                    <h2 class="font-semibold text-[#083CAE] mb-3"><i class="fas fa-search-dollar mr-1"></i> Oportunidad</h2>
                    <div class="grid sm:grid-cols-6 gap-3 text-sm">
                        <label class="sm:col-span-4 text-xs text-gray-500">Nombre o referencia *<input x-model="d.titulo" class="campo" placeholder="Casa en Cumbres 2o sector"></label>
                        <label class="sm:col-span-2 text-xs text-gray-500">Tipo *
                            <select x-model="d.tipo_inmueble" class="campo"><template x-for="(t, k) in cat.tipos" :key="k"><option :value="k" x-text="t" :selected="k === d.tipo_inmueble"></option></template></select></label>
                        <label class="sm:col-span-3 text-xs text-gray-500">Origen *
                            <select x-model="d.origen_remate" class="campo"><template x-for="(t, k) in cat.origenes" :key="k"><option :value="k" x-text="t" :selected="k === d.origen_remate"></option></template></select></label>
                        <label class="sm:col-span-3 text-xs text-gray-500">Fuente (banco, juzgado, broker)<input x-model="d.fuente" class="campo"></label>
                        <label class="sm:col-span-2 text-xs text-gray-500">Expediente<input x-model="d.expediente" class="campo"></label>
                        <label class="sm:col-span-4 text-xs text-gray-500">Juzgado<input x-model="d.juzgado" class="campo"></label>
                        <label class="sm:col-span-2 text-xs text-gray-500">Detectada el<input type="date" x-model="d.fecha_deteccion" class="campo"></label>
                        <label class="sm:col-span-2 text-xs text-gray-500">Subasta / audiencia<input type="datetime-local" x-model="d.fecha_subasta" class="campo"></label>
                        <label class="sm:col-span-2 text-xs text-gray-500">Responsable
                            <select x-model="d.responsable_id" class="campo"><option value="">—</option>
                                @foreach($usuarios as $u)<option value="{{ $u->id }}">{{ $u->name }}</option>@endforeach</select></label>
                    </div>
                </section>

                {{-- Ubicación --}}
                <section class="bg-white rounded-xl border border-gray-200 p-5">
                    <h2 class="font-semibold text-[#083CAE] mb-3"><i class="fas fa-map-marker-alt mr-1"></i> Ubicación y características</h2>
                    <p x-show="p.vinculos?.inmueble" class="text-xs text-gray-500 -mt-2 mb-2">Ya adquirida: los datos vigentes del inmueble se editan en su ficha.</p>
                    <div class="grid sm:grid-cols-6 gap-3 text-sm">
                        <label class="sm:col-span-3 text-xs text-gray-500">Calle<input x-model="d.calle" class="campo"></label>
                        <label class="sm:col-span-1 text-xs text-gray-500">Núm. ext.<input x-model="d.num_exterior" class="campo"></label>
                        <label class="sm:col-span-1 text-xs text-gray-500">Núm. int.<input x-model="d.num_interior" class="campo"></label>
                        <label class="sm:col-span-1 text-xs text-gray-500">C.P.<input x-model="d.codigo_postal" class="campo"></label>
                        <label class="sm:col-span-2 text-xs text-gray-500">Colonia<input x-model="d.colonia" class="campo"></label>
                        <label class="sm:col-span-2 text-xs text-gray-500">Municipio<input x-model="d.municipio" class="campo"></label>
                        <label class="sm:col-span-2 text-xs text-gray-500">Estado<input x-model="d.estado" class="campo"></label>
                        <label class="sm:col-span-1 text-xs text-gray-500">m² terreno<input type="number" step="0.01" x-model="d.m2_terreno" class="campo"></label>
                        <label class="sm:col-span-1 text-xs text-gray-500">m² constr.<input type="number" step="0.01" x-model="d.m2_construccion" class="campo"></label>
                        <label class="sm:col-span-1 text-xs text-gray-500">Recámaras<input type="number" x-model="d.recamaras" class="campo"></label>
                        <label class="sm:col-span-1 text-xs text-gray-500">Baños<input type="number" step="0.5" x-model="d.banos" class="campo"></label>
                    </div>
                </section>

                {{-- Situación legal --}}
                <section class="bg-white rounded-xl border border-gray-200 p-5">
                    <h2 class="font-semibold text-[#083CAE] mb-3"><i class="fas fa-balance-scale mr-1"></i> Situación legal</h2>
                    <div class="grid sm:grid-cols-3 gap-3 text-sm">
                        <label class="text-xs text-gray-500">Ocupación *
                            <select x-model="d.ocupacion" class="campo"><template x-for="(t, k) in cat.ocupacion" :key="k"><option :value="k" x-text="t" :selected="k === d.ocupacion"></option></template></select></label>
                        <label class="text-xs text-gray-500">Estado legal
                            <select x-model="d.estado_legal" class="campo"><option value="">—</option><template x-for="(t, k) in cat.estados_legales" :key="k"><option :value="k" x-text="t" :selected="k === d.estado_legal"></option></template></select></label>
                        <label class="text-xs text-gray-500">Riesgo legal *
                            <select x-model="d.riesgo_legal" class="campo" :style="'color:' + cat.riesgos[d.riesgo_legal]?.color"><template x-for="(t, k) in cat.riesgos" :key="k"><option :value="k" x-text="t.nombre" :selected="k === d.riesgo_legal"></option></template></select></label>
                        <label class="sm:col-span-3 text-xs text-gray-500">Notas legales (gravámenes, litigio, poseedores, observaciones del abogado)
                            <textarea x-model="d.notas_legales" rows="2" class="campo"></textarea></label>
                    </div>
                </section>

                {{-- Calculadora --}}
                <section class="bg-white rounded-xl border border-gray-200 p-5" id="calculadora">
                    <h2 class="font-semibold text-[#083CAE] mb-1"><i class="fas fa-calculator mr-1"></i> Calculadora de oferta máxima</h2>
                    <p class="text-xs text-gray-500 mb-3">La oferta máxima es el precio de compra con el que, después de impuestos, trámites, remodelación, el tiempo de tenerla y la comisión de venta, se obtiene el rendimiento objetivo.</p>
                    <div class="grid sm:grid-cols-4 gap-3 text-sm">
                        <label class="text-xs text-gray-500">Precio base / salida<input type="number" step="1000" x-model="d.precio_base" class="campo"></label>
                        <label class="text-xs text-gray-500">Avalúo<input type="number" step="1000" x-model="d.valor_avaluo" class="campo"></label>
                        <label class="text-xs text-gray-500 sm:col-span-2">Valor de venta esperado (ya remodelada)
                            <input type="number" step="1000" x-model="d.valor_mercado" class="campo">
                            <span x-show="sugerido()" class="text-[11px] text-indigo-600 cursor-pointer" @click="d.valor_mercado = sugerido()">
                                Comparables: <span x-text="dinero(sugerido())"></span> (<span x-text="dinero(m2Promedio())"></span>/m²) · usar</span></label>
                        <label class="text-xs text-gray-500">Adeudos (predial, agua, cuotas)<input type="number" step="1000" x-model="d.adeudos_estimados" class="campo"></label>
                        <label class="text-xs text-gray-500">Legal y notaría<input type="number" step="1000" x-model="d.costo_legal_estimado" class="campo"></label>
                        <label class="text-xs text-gray-500">Remodelación<input type="number" step="1000" x-model="d.costo_remodelacion_estimado" class="campo"></label>
                        <label class="text-xs text-gray-500">Desalojo / posesión<input type="number" step="1000" x-model="d.costo_desalojo_estimado" class="campo"></label>
                        <label class="text-xs text-gray-500">Costo mensual (vigilancia, servicios)<input type="number" step="100" x-model="d.costo_mensual_estimado" class="campo"></label>
                        <label class="text-xs text-gray-500">Meses hasta vender<input type="number" min="1" x-model="d.meses_estimados" class="campo"></label>
                        <label class="text-xs text-gray-500">ISAI y derechos (% compra)<input type="number" step="0.1" x-model="d.impuestos_pct" class="campo"></label>
                        <label class="text-xs text-gray-500">Comisión de venta (%)<input type="number" step="0.1" x-model="d.comision_pct" class="campo"></label>
                        <label class="text-xs text-gray-500">Rendimiento objetivo (%)<input type="number" step="1" x-model="d.roi_objetivo_pct" class="campo"></label>
                        <label class="text-xs text-gray-500">Oferta presentada<input type="number" step="1000" x-model="d.oferta_presentada" class="campo"></label>
                        <label class="text-xs text-gray-500" x-show="p.vinculos?.inmueble">Monto de adjudicación<input type="number" step="1000" x-model="d.monto_adjudicacion" class="campo"></label>
                    </div>

                    <div class="grid md:grid-cols-2 gap-4 mt-4">
                        <div class="rounded-lg p-4" :class="c().oferta_maxima > 0 ? 'bg-indigo-50' : 'bg-red-50'">
                            <div class="text-xs text-gray-600">Oferta máxima</div>
                            <div class="text-3xl font-bold" :class="c().oferta_maxima > 0 ? 'text-indigo-800' : 'text-red-700'" x-text="c().oferta_maxima === null ? 'Captura el valor de venta' : dinero(c().oferta_maxima)"></div>
                            <div class="text-xs mt-1" x-show="c().viable !== null" :class="c().viable ? 'text-green-700' : 'text-red-700'"
                                 x-text="c().viable ? 'Por arriba del precio base: hay margen para pujar (' + dinero(c().oferta_maxima - d.precio_base) + ').' : 'Por debajo del precio base: con este objetivo no conviene ofertar.'"></div>
                            <div class="text-xs text-gray-500 mt-1" x-show="c().oferta_maxima > 0 && +d.valor_avaluo > 0" x-text="'Equivale al ' + (c().oferta_maxima / d.valor_avaluo * 100).toFixed(1) + '% del avalúo'"></div>
                        </div>
                        <div class="rounded-lg border border-gray-200 p-4 text-sm space-y-1">
                            <div class="flex justify-between items-center mb-1">
                                <span class="text-xs text-gray-500">Evaluar comprando en</span>
                                <input type="number" step="1000" x-model="evaluar" class="w-36 text-right border border-gray-300 rounded px-2 py-1 text-sm" :placeholder="c().oferta_maxima">
                            </div>
                            <template x-for="f in desglose()" :key="f[0]">
                                <div class="flex justify-between" :class="f[2]"><span x-text="f[0]"></span><span x-text="dinero(f[1])"></span></div>
                            </template>
                            <div class="flex justify-between font-semibold border-t pt-1" :class="semaforo(ce().semaforo)">
                                <span>Utilidad · ROI</span><span x-text="ce().utilidad === null ? '—' : dinero(ce().utilidad) + ' · ' + ce().roi + '%'"></span></div>
                            <div class="flex justify-between text-xs text-gray-500"><span>ROI anualizado · margen sobre venta</span><span x-text="ce().roi_anual === null ? '—' : ce().roi_anual + '% · ' + ce().margen + '%'"></span></div>
                        </div>
                    </div>
                    <div class="mt-4 overflow-x-auto" x-show="sensibilidad().length">
                        <div class="text-xs text-gray-500 mb-1">Si se compra en…</div>
                        <table class="w-full text-xs">
                            <thead class="text-gray-500"><tr><th class="text-left py-1">Precio de compra</th><th class="text-right">% avalúo</th><th class="text-right">Inversión total</th><th class="text-right">Utilidad</th><th class="text-right">ROI</th><th class="text-right">ROI anual</th></tr></thead>
                            <tbody>
                                <template x-for="s in sensibilidad()" :key="s.oferta">
                                    <tr class="border-t border-gray-100" :class="s.marca ? 'font-semibold bg-indigo-50' : ''">
                                        <td class="py-1"><span x-text="dinero(s.oferta)"></span> <span class="text-gray-400" x-text="s.marca"></span></td>
                                        <td class="text-right" x-text="s.vs_avaluo !== null ? s.vs_avaluo + '%' : '—'"></td>
                                        <td class="text-right" x-text="dinero(s.inversion)"></td>
                                        <td class="text-right" x-text="dinero(s.utilidad)"></td>
                                        <td class="text-right" :class="semaforo(s.semaforo)" x-text="s.roi + '%'"></td>
                                        <td class="text-right" x-text="s.roi_anual !== null ? s.roi_anual + '%' : '—'"></td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </section>

                <section class="bg-white rounded-xl border border-gray-200 p-5">
                    <label class="text-xs text-gray-500 block">Notas<textarea x-model="d.notas" rows="2" class="campo"></textarea></label>
                </section>

                {{-- Pestañas --}}
                <section x-show="d.id" class="bg-white rounded-xl border border-gray-200" id="lista">
                    <div class="flex border-b border-gray-200 overflow-x-auto text-sm">
                        <template x-for="t in pestanas()" :key="t[0]">
                            <button @click="tab = t[0]" class="px-4 py-3 whitespace-nowrap border-b-2" :class="tab === t[0] ? 'border-[#083CAE] text-[#083CAE] font-semibold' : 'border-transparent text-gray-500 hover:text-gray-800'">
                                <i class="fas mr-1" :class="t[1]"></i> <span x-text="t[2]"></span></button>
                        </template>
                    </div>
                    <div class="p-5">
                        {{-- Lista legal --}}
                        <div x-show="tab === 'lista'" class="space-y-4">
                            <template x-for="(g, gk) in cat.grupos" :key="gk">
                                <div>
                                    <div class="flex justify-between text-sm font-semibold text-gray-700 mb-1">
                                        <span x-text="g"></span><span class="text-xs text-gray-400" x-text="pasos(gk).filter(x => x.hecho).length + ' de ' + pasos(gk).length"></span></div>
                                    <div class="divide-y divide-gray-100 border border-gray-100 rounded-lg">
                                        <template x-for="s in pasos(gk)" :key="s.id">
                                            <div class="flex flex-wrap items-center gap-2 px-3 py-2 text-sm" :class="s.vencido ? 'bg-red-50' : ''">
                                                <input type="checkbox" :checked="s.hecho" @change="paso(s, { hecho: $event.target.checked })" class="rounded">
                                                <span class="flex-1 min-w-[180px]" :class="s.hecho ? 'line-through text-gray-400' : ''" x-text="s.nombre"></span>
                                                <span x-show="s.hecho" class="text-xs text-green-700" x-text="s.completado + (s.por ? ' · ' + s.por : '')"></span>
                                                <input x-show="!s.hecho" type="date" :value="s.fecha_limite" @change="paso(s, { fecha_limite: $event.target.value || null })"
                                                       class="text-xs border border-gray-200 rounded px-1 py-0.5" :class="s.vencido ? 'text-red-700 border-red-300' : ''" title="Fecha límite">
                                                <button @click="nota(s)" class="text-xs" :class="s.notas ? 'text-indigo-600' : 'text-gray-300 hover:text-gray-500'" :title="s.notas || 'Agregar nota'"><i class="fas fa-sticky-note"></i></button>
                                                <button x-show="!s.clave" @click="quitarPaso(s)" class="text-xs text-gray-300 hover:text-red-600"><i class="fas fa-times"></i></button>
                                                <div x-show="s.notas" class="w-full text-xs text-gray-500 pl-6" x-text="s.notas"></div>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </template>
                            <div class="flex flex-wrap gap-2 items-end pt-2 border-t">
                                <label class="text-xs text-gray-500 flex-1 min-w-[200px]">Agregar paso<input x-model="np.nombre" class="campo" placeholder="Ej. Juicio de desocupación"></label>
                                <label class="text-xs text-gray-500">Grupo<select x-model="np.grupo" class="campo"><template x-for="(g, k) in cat.grupos" :key="k"><option :value="k" x-text="g"></option></template></select></label>
                                <label class="text-xs text-gray-500">Fecha límite<input type="date" x-model="np.fecha_limite" class="campo"></label>
                                <button @click="agregarPaso()" class="px-3 py-2 text-sm rounded-lg bg-gray-800 text-white"><i class="fas fa-plus"></i></button>
                            </div>
                            <p class="text-xs text-gray-400"><i class="fas fa-bell mr-1"></i> Los pasos con fecha límite vencida generan una tarea automática para el responsable. La subasta también.</p>
                        </div>

                        {{-- Comparables --}}
                        <div x-show="tab === 'comparables'" class="space-y-3">
                            <table class="w-full text-sm" x-show="p.comparables.length">
                                <thead class="text-xs text-gray-500"><tr><th class="text-left py-1">Comparable</th><th class="text-right">m²</th><th class="text-right">Precio</th><th class="text-right">$/m²</th><th class="text-left pl-3">Fuente</th><th></th></tr></thead>
                                <tbody>
                                    <template x-for="x in p.comparables" :key="x.id">
                                        <tr class="border-t border-gray-100">
                                            <td class="py-1.5"><span x-text="x.descripcion"></span> <a x-show="x.url" :href="x.url" target="_blank" rel="noopener" class="text-[#083CAE] text-xs"><i class="fas fa-external-link-alt"></i></a></td>
                                            <td class="text-right" x-text="x.m2_construccion ?? '—'"></td>
                                            <td class="text-right" x-text="dinero(x.precio)"></td>
                                            <td class="text-right" x-text="dinero(x.m2_precio)"></td>
                                            <td class="pl-3 text-xs text-gray-500" x-text="[x.fuente, fecha(x.fecha)].filter(v => v && v !== '—').join(' · ')"></td>
                                            <td class="text-right"><button @click="quitarComparable(x)" class="text-gray-300 hover:text-red-600"><i class="fas fa-times"></i></button></td>
                                        </tr>
                                    </template>
                                    <tr class="border-t font-semibold" x-show="m2Promedio()"><td class="py-1.5">Promedio</td><td></td><td class="text-right" x-text="dinero(p.comparables.reduce((s, x) => s + +x.precio, 0) / p.comparables.length)"></td><td class="text-right" x-text="dinero(m2Promedio())"></td><td colspan="2"></td></tr>
                                </tbody>
                            </table>
                            <p x-show="!p.comparables.length" class="text-sm text-gray-500">Sin comparables. Agrega casas parecidas en venta en la zona para estimar el valor de venta.</p>
                            <div class="grid sm:grid-cols-6 gap-2 items-end pt-2 border-t">
                                <label class="sm:col-span-2 text-xs text-gray-500">Descripción *<input x-model="nc.descripcion" class="campo" placeholder="Casa 3 rec. misma calle"></label>
                                <label class="text-xs text-gray-500">m²<input type="number" x-model="nc.m2_construccion" class="campo"></label>
                                <label class="text-xs text-gray-500">Precio *<input type="number" x-model="nc.precio" class="campo"></label>
                                <label class="text-xs text-gray-500">Fuente<input x-model="nc.fuente" class="campo" placeholder="Portal, agente…"></label>
                                <button @click="agregarComparable()" class="px-3 py-2 text-sm rounded-lg bg-gray-800 text-white"><i class="fas fa-plus mr-1"></i> Agregar</button>
                                <label class="sm:col-span-6 text-xs text-gray-500">Enlace<input x-model="nc.url" class="campo" placeholder="https://…"></label>
                            </div>
                        </div>

                        {{-- Inversionistas --}}
                        <div x-show="tab === 'inversion'" class="space-y-3">
                            <div class="text-xs text-gray-500">Cada inversionista recupera su capital más su porcentaje de la utilidad
                                <b x-text="p.reparto.base === 'real' ? '(real, ya vendida)' : '(estimada mientras no se venda)'"></b>; el resto de la utilidad es de la empresa.</div>
                            <table class="w-full text-sm" x-show="p.reparto.filas.length">
                                <thead class="text-xs text-gray-500"><tr><th class="text-left py-1">Inversionista</th><th class="text-right">Capital</th><th class="text-right">% utilidad</th><th class="text-right">Utilidad</th><th class="text-right">A devolver</th><th class="text-right">ROI</th><th></th></tr></thead>
                                <tbody>
                                    <template x-for="i in p.reparto.filas" :key="i.id">
                                        <tr class="border-t border-gray-100">
                                            <td class="py-1.5"><span x-text="i.inversionista"></span> <span class="text-xs text-gray-400" x-text="fecha(i.fecha)"></span></td>
                                            <td class="text-right" x-text="dinero(i.capital)"></td>
                                            <td class="text-right" x-text="i.participacion_pct + '%'"></td>
                                            <td class="text-right" x-text="dinero(i.utilidad)"></td>
                                            <td class="text-right font-semibold" x-text="dinero(i.a_devolver)"></td>
                                            <td class="text-right" x-text="i.roi !== null ? i.roi + '%' : '—'"></td>
                                            <td class="text-right"><button @click="quitarInversion(i)" class="text-gray-300 hover:text-red-600"><i class="fas fa-times"></i></button></td>
                                        </tr>
                                    </template>
                                    <tr class="border-t font-semibold"><td class="py-1.5">Inversionistas</td><td class="text-right" x-text="dinero(p.reparto.capital)"></td><td class="text-right" x-text="p.reparto.participacion_pct + '%'"></td>
                                        <td class="text-right" x-text="dinero(p.reparto.utilidad - p.reparto.empresa)"></td><td colspan="3"></td></tr>
                                    <tr class="text-green-700 font-semibold"><td class="py-1">Empresa</td><td></td><td class="text-right" x-text="(100 - p.reparto.participacion_pct) + '%'"></td><td class="text-right" x-text="dinero(p.reparto.empresa)"></td><td colspan="3"></td></tr>
                                </tbody>
                            </table>
                            <p x-show="!p.reparto.filas.length" class="text-sm text-gray-500">Sin inversionistas: todo el capital y la utilidad son de la empresa.</p>
                            <div class="grid sm:grid-cols-6 gap-2 items-end pt-2 border-t">
                                <label class="sm:col-span-2 text-xs text-gray-500">Inversionista
                                    <select x-model="ni.inversionista_id" class="campo"><option value="">— Nuevo —</option><template x-for="v in inversionistas" :key="v.id"><option :value="v.id" x-text="v.nombre"></option></template></select></label>
                                <label class="sm:col-span-2 text-xs text-gray-500" x-show="!ni.inversionista_id">Nombre del nuevo<input x-model="ni.nuevo_nombre" class="campo"></label>
                                <label class="text-xs text-gray-500">Capital *<input type="number" x-model="ni.capital" class="campo"></label>
                                <label class="text-xs text-gray-500">% utilidad *<input type="number" step="0.5" x-model="ni.participacion_pct" class="campo"></label>
                                <button @click="agregarInversion()" class="px-3 py-2 text-sm rounded-lg bg-gray-800 text-white"><i class="fas fa-plus mr-1"></i> Agregar</button>
                            </div>
                        </div>

                        {{-- Archivos --}}
                        <div x-show="tab === 'archivos'" class="space-y-3">
                            <div class="flex flex-wrap gap-2 items-center">
                                <select x-model="tipoArchivo" class="text-sm border border-gray-300 rounded-lg px-2 py-2"><template x-for="(t, k) in cat.tipos_archivo" :key="k"><option :value="k" x-text="t"></option></template></select>
                                <label class="px-3 py-2 text-sm rounded-lg bg-gray-800 text-white cursor-pointer"><i class="fas fa-upload mr-1"></i> <span x-text="subiendo ? 'Subiendo…' : 'Subir archivos'"></span>
                                    <input type="file" multiple class="hidden" @change="subir($event)" :disabled="subiendo"></label>
                                <span class="text-xs text-gray-400">Fotos, edicto, avalúo, certificado de gravamen… Al adquirirse pasan al inmueble.</span>
                            </div>
                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                                <template x-for="a in archivos" :key="a.id">
                                    <div class="border border-gray-200 rounded-lg overflow-hidden text-xs">
                                        <a :href="a.url" target="_blank" class="block h-24 bg-gray-100 flex items-center justify-center">
                                            <template x-if="a.imagen"><img :src="a.url" class="w-full h-full object-cover" loading="lazy"></template>
                                            <template x-if="!a.imagen"><i class="fas fa-file-alt text-3xl text-gray-300"></i></template>
                                        </a>
                                        <div class="p-2 flex justify-between gap-1"><div class="truncate"><div class="truncate" x-text="a.nombre" :title="a.nombre"></div><div class="text-gray-400" x-text="cat.tipos_archivo[a.tipo]"></div></div>
                                            <button @click="quitarArchivo(a)" class="text-gray-300 hover:text-red-600"><i class="fas fa-trash"></i></button></div>
                                    </div>
                                </template>
                            </div>
                        </div>

                        {{-- Historial --}}
                        <div x-show="tab === 'historial'" class="space-y-2 text-sm">
                            <template x-for="(h, i) in p.historial" :key="i">
                                <div class="flex gap-3 border-b border-gray-100 pb-2">
                                    <div class="text-xs text-gray-400 w-28 shrink-0" x-text="h.fecha"></div>
                                    <div class="flex-1">
                                        <div><b x-text="h.usuario"></b> · <span x-text="h.accion"></span>
                                            <template x-if="h.a"><span> · <span x-text="h.de ? (cat.etapas[h.de]?.nombre || h.de) + ' → ' : ''"></span><b x-text="cat.etapas[h.a]?.nombre || h.a"></b></span></template></div>
                                        <div class="text-xs text-gray-500" x-text="h.comentario"></div>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>
                </section>
            </div>

            {{-- Panel lateral --}}
            <aside class="space-y-5">
                <section x-show="d.id" class="bg-white rounded-xl border border-gray-200 p-5">
                    <h2 class="font-semibold mb-3"><i class="fas fa-filter mr-1"></i> Etapa</h2>
                    <ol class="space-y-1">
                        <template x-for="(e, k) in cat.etapas" :key="k">
                            <li class="flex items-center gap-2 text-sm rounded-lg px-2 py-1.5 cursor-pointer hover:bg-gray-50"
                                :class="etapa === k ? 'font-semibold' : (indice(k) < indice(etapa) && etapa !== 'descartada' && k !== 'descartada' ? 'text-gray-400' : 'text-gray-700')"
                                :style="etapa === k ? 'background:' + e.color + '1a;outline:1px solid ' + e.color : ''"
                                @click="etapa !== k && pedirMovimiento(k)" :title="e.ayuda">
                                <span class="w-5 h-5 rounded-full flex items-center justify-center text-[10px] text-white shrink-0" :style="'background:' + e.color">
                                    <i class="fas" :class="etapa === k ? 'fa-circle' : (indice(k) < indice(etapa) && etapa !== 'descartada' && k !== 'descartada' ? 'fa-check' : '')"></i></span>
                                <span x-text="e.nombre"></span>
                            </li>
                        </template>
                    </ol>
                    <button x-show="siguiente()" @click="pedirMovimiento(siguiente())" class="mt-3 w-full px-3 py-2 text-sm rounded-lg text-white font-semibold"
                            :style="'background:' + cat.etapas[siguiente()]?.color">Avanzar a <span x-text="cat.etapas[siguiente()]?.nombre"></span> <i class="fas fa-arrow-right ml-1"></i></button>
                    <div x-show="etapa === 'descartada' && p.datos?.motivo_descarte" class="mt-3 text-xs text-red-700 bg-red-50 rounded p-2" x-text="'Motivo: ' + p.datos?.motivo_descarte"></div>
                    <div x-show="pendientesAntes().length" class="mt-3 text-xs text-amber-700 bg-amber-50 rounded p-2">
                        <i class="fas fa-exclamation-triangle mr-1"></i> <span x-text="pendientesAntes().length"></span> paso(s) de la lista legal pendientes en etapas anteriores.</div>
                </section>

                <section class="bg-white rounded-xl border border-gray-200 p-5 text-sm space-y-1.5">
                    <h2 class="font-semibold mb-2"><i class="fas fa-chart-line mr-1"></i> Resumen</h2>
                    <div class="flex justify-between"><span class="text-gray-500">Precio base</span><span x-text="dinero(d.precio_base)"></span></div>
                    <div class="flex justify-between"><span class="text-gray-500">Avalúo</span><span x-text="dinero(d.valor_avaluo)"></span></div>
                    <div class="flex justify-between"><span class="text-gray-500">Valor de venta</span><span x-text="dinero(d.valor_mercado)"></span></div>
                    <div class="flex justify-between font-semibold text-indigo-800"><span>Oferta máxima</span><span x-text="dinero(c().oferta_maxima)"></span></div>
                    <div class="flex justify-between" x-show="d.oferta_presentada"><span class="text-gray-500">Oferta presentada</span><span x-text="dinero(d.oferta_presentada)"></span></div>
                    <div class="flex justify-between" x-show="p.vinculos?.inmueble"><span class="text-gray-500">Adjudicada en</span><b x-text="dinero(d.monto_adjudicacion)"></b></div>
                    <div class="flex justify-between font-semibold border-t pt-1.5" :class="semaforo(c().semaforo)"><span x-text="'ROI ' + (num(d.monto_adjudicacion) && p.vinculos?.inmueble ? 'con la adjudicación' : (num(d.oferta_presentada) ? 'con la oferta' : (num(d.precio_base) ? 'a precio base' : 'estimado')))"></span><span x-text="c().roi !== null ? c().roi + '% (' + c().roi_anual + '% anual)' : '—'"></span></div>
                </section>

                <section x-show="p.comparativo" class="bg-white rounded-xl border border-gray-200 p-5 text-sm">
                    <h2 class="font-semibold mb-2"><i class="fas fa-balance-scale-right mr-1"></i> Estimado contra real</h2>
                    <table class="w-full text-xs">
                        <thead class="text-gray-500"><tr><th class="text-left py-1">Concepto</th><th class="text-right">Estimado</th><th class="text-right">Real</th></tr></thead>
                        <tbody>
                            <template x-for="f in (p.comparativo?.filas || []).filter(f => f.estimado || f.real)" :key="f.concepto">
                                <tr class="border-t border-gray-100"><td class="py-1" x-text="f.concepto"></td><td class="text-right" x-text="dinero(f.estimado)"></td>
                                    <td class="text-right" :class="f.diferencia > 0.5 ? 'text-red-600' : (f.diferencia < -0.5 ? 'text-green-700' : '')" x-text="dinero(f.real)"></td></tr>
                            </template>
                            <tr class="border-t font-semibold"><td class="py-1">Costo total</td><td class="text-right" x-text="dinero(p.comparativo?.total.estimado)"></td><td class="text-right" x-text="dinero(p.comparativo?.total.real)"></td></tr>
                            <tr><td class="py-1" x-text="p.comparativo?.precio.es_venta ? 'Precio de venta' : 'Precio (de lista)'"></td><td class="text-right" x-text="dinero(p.comparativo?.precio.estimado)"></td><td class="text-right" x-text="dinero(p.comparativo?.precio.real)"></td></tr>
                            <tr class="font-semibold"><td class="py-1">Utilidad</td><td class="text-right" x-text="dinero(p.comparativo?.utilidad.estimado)"></td>
                                <td class="text-right" :class="p.comparativo?.utilidad.real < 0 ? 'text-red-600' : 'text-green-700'" x-text="dinero(p.comparativo?.utilidad.real)"></td></tr>
                            <tr class="font-semibold"><td class="py-1">ROI</td><td class="text-right" x-text="p.comparativo?.roi.estimado != null ? p.comparativo.roi.estimado + '%' : '—'"></td>
                                <td class="text-right" x-text="p.comparativo?.roi.real != null ? p.comparativo.roi.real + '%' : '—'"></td></tr>
                        </tbody>
                    </table>
                    <p class="text-[11px] text-gray-400 mt-2">El real sale del inmueble: adquisición, gastos propios y la obra del proyecto de remodelación (compras, contratistas, costos). La remodelación sigue sumando mientras haya obra.</p>
                </section>
            </aside>
        </div>
    </main>

    {{-- Datos para mover de etapa --}}
    <div x-show="mov" x-cloak class="fixed inset-0 bg-black/40 z-[99990] flex items-center justify-center p-4" @keydown.escape.window="mov = null">
        <template x-if="mov">
        <div class="bg-white rounded-xl shadow-xl w-full max-w-md p-5 space-y-3" @click.outside="mov = null">
            <h3 class="font-semibold text-gray-900">Mover a <span x-text="cat.etapas[mov?.etapa]?.nombre"></span></h3>
            <p class="text-xs text-gray-500" x-text="cat.etapas[mov?.etapa]?.ayuda"></p>
            <template x-if="mov?.pide === 'adquirir'">
                <div class="space-y-2">
                    <label class="block text-xs text-gray-500">Monto de adjudicación o compra *<input type="number" step="0.01" x-model="mov.monto_adjudicacion" class="campo"></label>
                    <label class="block text-xs text-gray-500">Fecha *<input type="date" x-model="mov.fecha_adjudicacion" class="campo"></label>
                    <p class="text-xs text-teal-700 bg-teal-50 rounded p-2"><i class="fas fa-magic"></i> Se creará el proyecto de remodelación y el inmueble con este costo de adquisición.</p>
                </div>
            </template>
            <template x-if="mov?.pide === 'vender'">
                <label class="block text-xs text-gray-500">Precio de venta *<input type="number" step="0.01" x-model="mov.precio_venta" class="campo"></label>
            </template>
            <template x-if="mov?.pide === 'descartar'">
                <label class="block text-xs text-gray-500">¿Por qué se descarta? *<textarea x-model="mov.motivo_descarte" rows="3" class="campo" placeholder="Se perdió la subasta, riesgo legal alto, no da el rendimiento…"></textarea></label>
            </template>
            <template x-if="mov?.pide === 'oferta'">
                <label class="block text-xs text-gray-500">Oferta o postura presentada<input type="number" step="0.01" x-model="mov.oferta_presentada" class="campo">
                    <span class="text-[11px] text-gray-400">Oferta máxima calculada: <span x-text="dinero(c().oferta_maxima)"></span></span></label>
            </template>
            <label class="block text-xs text-gray-500">Comentario<input x-model="mov.comentario" class="campo"></label>
            <div class="flex justify-end gap-2 pt-1">
                <button @click="mov = null" class="px-3 py-2 text-sm rounded-lg border border-gray-300">Cancelar</button>
                <button @click="mover()" :disabled="guardando" class="px-3 py-2 text-sm rounded-lg bg-[#083CAE] text-white disabled:opacity-50">Mover</button>
            </div>
        </div>
        </template>
    </div>
</div>

<style>.campo{margin-top:.25rem;width:100%;border:1px solid #d1d5db;border-radius:.5rem;padding:.5rem;font-size:.875rem;color:#1f2937;background:#fff}</style>
<script>
function fichaRemate(remate, paquete, archivos, cat, inversionistas) {
    const fmt = new Intl.NumberFormat('es-MX', { style: 'currency', currency: 'MXN' });
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
    const pedir = async (url, metodo, cuerpo, esForm = false) => {
        const r = await fetch(url, { method: metodo, credentials: 'same-origin',
            headers: Object.assign({ 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf }, esForm ? {} : { 'Content-Type': 'application/json' }),
            body: cuerpo ? (esForm ? cuerpo : JSON.stringify(cuerpo)) : undefined });
        return { ok: r.ok, status: r.status, data: await r.json().catch(() => ({})) };
    };
    const vacio = { titulo: '', tipo_inmueble: 'casa', origen_remate: 'bancario', fuente: '', expediente: '', juzgado: '',
        calle: '', num_exterior: '', num_interior: '', colonia: '', municipio: '', estado: '', codigo_postal: '',
        m2_terreno: '', m2_construccion: '', recamaras: '', banos: '', ocupacion: 'desconocido', estado_legal: '', riesgo_legal: 'medio', notas_legales: '',
        precio_base: '', valor_avaluo: '', valor_mercado: '', adeudos_estimados: 0, costo_legal_estimado: 0, costo_remodelacion_estimado: 0,
        costo_desalojo_estimado: 0, costo_mensual_estimado: 0, meses_estimados: 8, impuestos_pct: 3, comision_pct: 3, roi_objetivo_pct: 25,
        oferta_presentada: '', monto_adjudicacion: '', fecha_deteccion: new Date().toISOString().slice(0, 10), fecha_subasta: '',
        notas: '', responsable_id: '' };
    const d = Object.assign({}, vacio, Object.fromEntries(Object.entries(remate || {}).map(([k, v]) => [k, v ?? ''])));
    const num = v => +v || 0;
    const ETAPAS = Object.keys(cat.etapas);

    // Misma fórmula que App\Services\Remates\Calculadora
    const calcular = (d, oferta = null) => {
        const V = num(d.valor_mercado), c = num(d.comision_pct) / 100, t = num(d.impuestos_pct) / 100, obj = num(d.roi_objetivo_pct) / 100;
        const meses = Math.max(1, parseInt(d.meses_estimados) || 1), mantener = num(d.costo_mensual_estimado) * meses;
        const fijos = num(d.adeudos_estimados) + num(d.costo_legal_estimado) + num(d.costo_remodelacion_estimado) + num(d.costo_desalojo_estimado) + mantener;
        const comision = V * c, neto = V - comision;
        const maxima = V > 0 ? Math.max(0, Math.floor(((neto / (1 + obj)) - fijos) / (1 + t) / 1000) * 1000) : null;
        const P = oferta ?? (num(d.monto_adjudicacion) || num(d.oferta_presentada) || num(d.precio_base) || maxima);
        const impuestos = P ? P * t : 0, inversion = (P || 0) + impuestos + fijos;
        const utilidad = V > 0 && P ? neto - inversion : null;
        const roi = utilidad !== null && inversion > 0 ? utilidad / inversion : null;
        const anual = roi !== null && roi > -1 ? Math.pow(1 + roi, 12 / meses) - 1 : null;
        const r1 = x => Math.round(x * 1000) / 10;
        return { venta: V, comision, neto, mantener, fijos, oferta_maxima: maxima, oferta: P || null, impuestos, inversion, utilidad,
            roi: roi !== null ? r1(roi) : null, roi_anual: anual !== null ? r1(anual) : null, margen: utilidad !== null && V ? r1(utilidad / V) : null,
            vs_avaluo: P && num(d.valor_avaluo) ? r1(P / num(d.valor_avaluo)) : null,
            viable: maxima !== null && num(d.precio_base) > 0 ? maxima >= num(d.precio_base) : null,
            semaforo: roi === null ? null : (roi >= obj ? 'verde' : (roi >= obj / 2 ? 'amarillo' : 'rojo')) };
    };

    return {
        d, p: paquete || { comparables: [], checklist: [], historial: [], reparto: { filas: [] }, vinculos: {} }, archivos, cat, inversionistas,
        etapa: remate?.etapa || 'detectada', errores: [], guardando: false, tab: 'lista', mov: null,
        evaluar: '', tipoArchivo: 'foto', subiendo: false,
        np: { nombre: '', grupo: 'legal', fecha_limite: '' },
        nc: { descripcion: '', m2_construccion: '', precio: '', fuente: '', url: '' },
        ni: { inversionista_id: '', nuevo_nombre: '', capital: '', participacion_pct: '' },
        num,
        dinero(v) { return v === null || v === undefined || v === '' ? '—' : fmt.format(v); },
        fecha(v) { return v ? v.split('-').reverse().join('/') : '—'; },
        semaforo(s) { return { verde: 'text-green-700', amarillo: 'text-yellow-600', rojo: 'text-red-600' }[s] || 'text-gray-700'; },
        pestanas() { return [['lista', 'fa-tasks', 'Lista legal'], ['comparables', 'fa-clone', 'Comparables (' + this.p.comparables.length + ')'],
            ['inversion', 'fa-hand-holding-usd', 'Inversionistas'], ['archivos', 'fa-paperclip', 'Archivos (' + this.archivos.length + ')'], ['historial', 'fa-history', 'Historial']]; },
        c() { return calcular(this.d); },
        ce() { return calcular(this.d, num(this.evaluar) || null); },
        desglose() {
            const x = this.ce();
            return [['Compra', x.oferta, ''], ['ISAI y derechos', x.impuestos, 'text-gray-500'], ['Adeudos, legal, remodelación y desalojo', x.fijos - x.mantener, 'text-gray-500'],
                ['Tenerla ' + (parseInt(this.d.meses_estimados) || 1) + ' meses', x.mantener, 'text-gray-500'], ['Inversión total', x.inversion, 'font-semibold border-t pt-1'],
                ['Venta', x.venta, ''], ['Comisión de venta', -x.comision, 'text-gray-500']];
        },
        sensibilidad() {
            const x = this.c(); if (!x.oferta_maxima && !num(this.d.precio_base)) return [];
            const puntos = new Map();
            const add = (v, marca = '') => { v = Math.round(v / 1000) * 1000; if (v > 0) puntos.set(v, puntos.get(v) || marca); };
            if (num(this.d.precio_base)) add(num(this.d.precio_base), 'base');
            if (x.oferta_maxima) add(x.oferta_maxima, 'máxima');
            if (num(this.d.oferta_presentada)) add(num(this.d.oferta_presentada), 'presentada');
            const ref = x.oferta_maxima || num(this.d.precio_base);
            [0.8, 0.9, 1.1, 1.2].forEach(f => add(ref * f));
            return [...puntos.entries()].sort((a, b) => a[0] - b[0]).map(([v, marca]) => Object.assign(calcular(this.d, v), { oferta: v, marca }));
        },
        m2Promedio() {
            const l = this.p.comparables.filter(x => x.m2_precio);
            return l.length ? l.reduce((s, x) => s + +x.m2_precio, 0) / l.length : null;
        },
        sugerido() { return this.m2Promedio() && num(this.d.m2_construccion) ? Math.round(this.m2Promedio() * num(this.d.m2_construccion) / 1000) * 1000 : null; },
        indice(k) { return ETAPAS.indexOf(k); },
        siguiente() {
            const orden = ETAPAS.filter(k => k !== 'descartada' && k !== 'en_renta');
            const i = orden.indexOf(this.etapa);
            return i >= 0 && i < orden.length - 1 ? orden[i + 1] : null;
        },
        pasos(g) { return this.p.checklist.filter(s => s.grupo === g); },
        pendientesAntes() {
            const grupos = { detectada: [], analisis: [], oferta: ['analisis'], adquirida: ['analisis', 'oferta'], posesion: ['analisis', 'oferta'],
                remodelacion: ['analisis', 'oferta', 'legal'], en_venta: ['analisis', 'oferta', 'legal', 'posesion'], en_renta: ['analisis', 'oferta', 'legal', 'posesion'], vendida: ['analisis', 'oferta', 'legal', 'posesion'] }[this.etapa] || [];
            return this.p.checklist.filter(s => !s.hecho && grupos.includes(s.grupo));
        },
        aplicar(data) {
            ['comparables', 'checklist', 'historial', 'reparto', 'comparativo', 'vinculos', 'calc', 'datos'].forEach(k => { if (data[k] !== undefined) this.p[k] = data[k]; });
            if (data.etapa) this.etapa = data.etapa;
            if (data.datos) Object.entries(data.datos).forEach(([k, v]) => this.d[k] = v ?? '');
            if (data.inversionistas) this.inversionistas = data.inversionistas;
        },
        mostrarErrores(data) {
            this.errores = data.errors ? Object.values(data.errors).flat() : [data.message || 'Ocurrió un error'];
            window.scrollTo({ top: 0, behavior: 'smooth' });
        },
        async guardar() {
            this.guardando = true; this.errores = [];
            const cuerpo = Object.fromEntries(Object.entries(this.d).filter(([k]) => k in vacio).map(([k, v]) => [k, v === '' ? null : v]));
            const r = await pedir(this.d.id ? `/remates/${this.d.id}` : '/remates', this.d.id ? 'PUT' : 'POST', cuerpo);
            this.guardando = false;
            if (!r.ok) return this.mostrarErrores(r.data);
            if (!this.d.id) return location.href = r.data.url;
            this.aplicar(r.data);
            this.aviso(r.data.message, 'bg-green-600');
        },
        async eliminar() {
            if (!confirm('¿Eliminar esta oportunidad de remate?')) return;
            const r = await pedir(`/remates/${this.d.id}`, 'DELETE');
            if (!r.ok) return this.aviso(r.data.message, 'bg-red-600');
            location.href = @json(route('remates.index'));
        },
        pedirMovimiento(k) {
            const e = this.cat.etapas[k], tiene = !!this.p.vinculos?.inmueble;
            if (tiene && !e.adquirida) return this.aviso(k === 'descartada' ? 'Ya se adquirió: no se puede descartar.' : 'Ya se adquirió: no puede regresar a ' + e.nombre + '.', 'bg-red-600');
            const pide = k === 'descartada' ? 'descartar' : (e.adquirida && !tiene ? 'adquirir' : (k === 'vendida' ? 'vender' : (k === 'oferta' ? 'oferta' : null)));
            this.mov = { etapa: k, pide, comentario: '', motivo_descarte: '', monto_adjudicacion: this.d.oferta_presentada || this.c().oferta_maxima || '',
                fecha_adjudicacion: new Date().toISOString().slice(0, 10), precio_venta: this.p.vinculos?.inmueble?.precio_venta || this.d.valor_mercado || '',
                oferta_presentada: this.d.oferta_presentada || this.c().oferta_maxima || '' };
        },
        async mover() {
            const m = this.mov; this.guardando = true;
            const cuerpo = { etapa: m.etapa, comentario: m.comentario || null };
            if (m.pide === 'adquirir') Object.assign(cuerpo, { monto_adjudicacion: m.monto_adjudicacion, fecha_adjudicacion: m.fecha_adjudicacion });
            if (m.pide === 'vender') cuerpo.precio_venta = m.precio_venta;
            if (m.pide === 'descartar') cuerpo.motivo_descarte = m.motivo_descarte;
            if (m.pide === 'oferta' && m.oferta_presentada) cuerpo.oferta_presentada = m.oferta_presentada;
            const r = await pedir(`/remates/${this.d.id}/etapa`, 'POST', cuerpo);
            this.guardando = false;
            if (!r.ok) return this.aviso(r.data.message && !r.data.errors ? r.data.message : Object.values(r.data.errors || {}).flat().join(' ') || 'Error', 'bg-red-600');
            this.mov = null; this.aplicar(r.data);
            this.aviso(r.data.message, 'bg-green-600');
        },
        async paso(s, cambios) {
            const r = await pedir(`/remates/${this.d.id}/lista/${s.id}`, 'PUT', cambios);
            if (!r.ok) return this.aviso('No se pudo actualizar', 'bg-red-600');
            this.aplicar(r.data);
        },
        nota(s) {
            const t = prompt('Nota para "' + s.nombre + '"', s.notas || '');
            if (t !== null) this.paso(s, { notas: t || null });
        },
        async agregarPaso() {
            const r = await pedir(`/remates/${this.d.id}/lista`, 'POST', Object.assign({}, this.np, { fecha_limite: this.np.fecha_limite || null }));
            if (!r.ok) return this.aviso(Object.values(r.data.errors || {}).flat().join(' ') || 'Error', 'bg-red-600');
            this.aplicar(r.data); this.np.nombre = ''; this.np.fecha_limite = '';
        },
        async quitarPaso(s) {
            if (!confirm(`¿Quitar "${s.nombre}"?`)) return;
            const r = await pedir(`/remates/${this.d.id}/lista/${s.id}`, 'DELETE');
            if (!r.ok) return this.aviso(r.data.message, 'bg-red-600');
            this.aplicar(r.data);
        },
        async agregarComparable() {
            const r = await pedir(`/remates/${this.d.id}/comparables`, 'POST', Object.fromEntries(Object.entries(this.nc).map(([k, v]) => [k, v === '' ? null : v])));
            if (!r.ok) return this.aviso(Object.values(r.data.errors || {}).flat().join(' ') || 'Error', 'bg-red-600');
            this.aplicar(r.data); this.nc = { descripcion: '', m2_construccion: '', precio: '', fuente: '', url: '' };
        },
        async quitarComparable(x) {
            const r = await pedir(`/remates/${this.d.id}/comparables/${x.id}`, 'DELETE');
            if (r.ok) this.aplicar(r.data);
        },
        async agregarInversion() {
            const cuerpo = Object.fromEntries(Object.entries(this.ni).map(([k, v]) => [k, v === '' ? null : v]));
            const r = await pedir(`/remates/${this.d.id}/inversiones`, 'POST', cuerpo);
            if (!r.ok) return this.aviso(Object.values(r.data.errors || {}).flat().join(' ') || r.data.message || 'Error', 'bg-red-600');
            this.aplicar(r.data); this.ni = { inversionista_id: '', nuevo_nombre: '', capital: '', participacion_pct: '' };
        },
        async quitarInversion(i) {
            if (!confirm(`¿Quitar la inversión de ${i.inversionista}?`)) return;
            const r = await pedir(`/remates/${this.d.id}/inversiones/${i.id}`, 'DELETE');
            if (r.ok) this.aplicar(r.data);
        },
        async subir(ev) {
            const files = [...ev.target.files]; ev.target.value = '';
            if (!files.length) return;
            const fd = new FormData(); fd.append('tipo', this.tipoArchivo); files.forEach(f => fd.append('archivos[]', f));
            this.subiendo = true;
            const r = await pedir(`/remates/${this.d.id}/archivos`, 'POST', fd, true);
            this.subiendo = false;
            if (r.status === 413) return this.aviso('Los archivos superan el límite del servidor', 'bg-red-600');
            if (!r.ok) return this.aviso(Object.values(r.data.errors || {}).flat().join(' ') || 'Error al subir', 'bg-red-600');
            this.archivos.push(...r.data.archivos);
        },
        async quitarArchivo(a) {
            if (!confirm(`¿Eliminar ${a.nombre}?`)) return;
            const r = await pedir(`/remates/archivos/${a.id}`, 'DELETE');
            if (r.ok) this.archivos = this.archivos.filter(x => x.id !== a.id);
        },
        aviso(texto, clase) {
            const t = document.createElement('div');
            t.className = 'fixed top-20 right-4 z-[99999] px-4 py-3 rounded-lg shadow-lg text-white text-sm ' + clase;
            t.textContent = texto; document.body.appendChild(t); setTimeout(() => t.remove(), 4500);
        },
    };
}
</script>
@endsection
