@extends('layouts.navigation')
@section('title', 'Desarrollo ' . ($paquete['desarrollo']['nombre_comercial'] ?? $paquete['proyecto']['nombre']))

@section('content')
<style>
[x-cloak]{display:none!important}
.campo{margin-top:.25rem;width:100%;border:1px solid #d1d5db;border-radius:.5rem;padding:.45rem .5rem;font-size:.875rem;color:#1f2937;background:#fff}
.lote{width:4.25rem;height:4.25rem}
.celda-av{width:3.6rem;border:1px solid #e5e7eb;border-radius:.375rem;padding:.2rem .25rem;font-size:.75rem;text-align:right}
</style>
<div class="min-h-screen bg-gray-50 text-gray-800 pt-2" x-data="fichaDesarrollo(@js($paquete), @js($catalogos))" x-init="iniciar()">
    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-5">
        {{-- Encabezado --}}
        <div class="flex flex-col md:flex-row md:items-end md:justify-between gap-3">
            <div>
                <a :href="cat.urls.index" class="text-sm text-[#083CAE] hover:underline"><i class="fas fa-arrow-left mr-1"></i> Desarrollos</a>
                <h1 class="text-2xl font-bold text-gray-900 mt-1" x-text="p.desarrollo?.nombre_comercial || p.proyecto.nombre"></h1>
                <div class="flex flex-wrap items-center gap-2 mt-1 text-sm text-gray-500">
                    <a :href="p.proyecto.url" class="text-[#083CAE] hover:underline"><i class="fas fa-hard-hat"></i> <span x-text="p.proyecto.codigo + ' · ' + p.proyecto.nombre"></span></a>
                    <span x-show="p.desarrollo?.ubicacion || p.proyecto.ubicacion" x-text="'· ' + (p.desarrollo?.ubicacion || p.proyecto.ubicacion)"></span>
                </div>
            </div>
            <div class="flex gap-2">
                <a href="{{ route('inmobiliaria.ventas.index') }}" class="px-3 py-2 text-sm rounded-lg border border-gray-300 bg-white hover:bg-gray-50"><i class="fas fa-file-signature mr-1"></i> Ventas</a>
                <button @click="modalLotes = true" class="px-3 py-2 text-sm rounded-lg border border-[#083CAE] text-[#083CAE] bg-white hover:bg-blue-50"><i class="fas fa-th mr-1"></i> Lotificar manzana</button>
            </div>
        </div>

        <div x-show="aviso" x-cloak class="p-3 rounded-lg text-sm" :class="aviso?.ok ? 'bg-green-50 border border-green-200 text-green-800' : 'bg-red-50 border border-red-200 text-red-700'">
            <template x-for="m in (aviso?.mensajes || [])"><div x-text="m"></div></template>
        </div>
        <div x-show="!p.desarrollo" class="p-3 rounded-lg bg-amber-50 border border-amber-200 text-sm text-amber-800">
            <i class="fas fa-info-circle mr-1"></i> Captura los datos del terreno en la pestaña <b>Terreno</b> para activar la lista de trámites (due diligence, factibilidades y licencias).
        </div>

        {{-- Indicadores --}}
        <div class="grid grid-cols-2 lg:grid-cols-6 gap-3">
            <div class="bg-white rounded-xl border border-gray-200 p-3">
                <div class="text-xs text-gray-500">Lotes</div><div class="text-xl font-bold" x-text="r.lotes"></div>
                <div class="text-[11px] text-gray-400" x-text="r.casas + ' con vivienda · ' + r.lotes_solos + ' solo lote'"></div>
            </div>
            <div class="bg-white rounded-xl border border-gray-200 p-3">
                <div class="text-xs text-gray-500">Vendidos / apartados</div>
                <div class="text-xl font-bold text-blue-600" x-text="vendidos() + ' / ' + (r.por_estatus.apartado || 0)"></div>
                <div class="text-[11px] text-gray-400" x-text="'cobrado ' + corto(r.cobrado)"></div>
            </div>
            <div class="bg-white rounded-xl border border-gray-200 p-3">
                <div class="text-xs text-gray-500">Obra de vivienda</div>
                <div class="text-xl font-bold text-amber-600" x-text="r.avance === null ? '—' : r.avance + '%'"></div>
                <div class="text-[11px] text-gray-400" x-text="r.en_obra + ' en obra · ' + r.terminadas + ' terminadas · ' + r.sin_iniciar + ' sin iniciar'"></div>
            </div>
            <div class="bg-white rounded-xl border border-gray-200 p-3">
                <div class="text-xs text-gray-500">Ingreso proyectado</div><div class="text-xl font-bold" x-text="corto(r.ingresos)"></div>
                <div class="text-[11px] text-gray-400" x-text="corto(r.ingreso_vendido) + ' vendido · ' + corto(r.ingreso_inventario) + ' inventario'"></div>
            </div>
            <div class="bg-white rounded-xl border border-gray-200 p-3" title="Ingresos − costo a la fecha − construcción por ejercer (presupuesto del prototipo × lo que falta de obra)">
                <div class="text-xs text-gray-500">Utilidad proyectada</div>
                <div class="text-xl font-bold" :class="r.utilidad < 0 ? 'text-red-600' : 'text-green-700'" x-text="corto(r.utilidad)"></div>
                <div class="text-[11px] text-gray-400" x-text="(r.margen === null ? '—' : r.margen + '% margen') + ' · por ejercer ' + corto(r.por_ejercer)"></div>
            </div>
            <div class="bg-white rounded-xl border border-gray-200 p-3" title="Ventas por mes (apartados y más, sin canceladas) de los últimos 6 meses">
                <div class="text-xs text-gray-500">Absorción</div>
                <div class="flex items-end gap-1 h-8 mt-1">
                    <template x-for="m in r.absorcion" :key="m.mes">
                        <div class="flex-1 bg-blue-500 rounded-t" :style="'height:' + Math.max(6, m.ventas / maxAbs() * 100) + '%;opacity:' + (m.ventas ? 1 : .25)" :title="mesNombre(m.mes) + ': ' + m.ventas"></div>
                    </template>
                </div>
                <div class="text-[11px] text-gray-400 mt-1" x-text="r.ritmo + ' ventas/mes' + (r.meses_agotar !== null ? ' · agota en ' + r.meses_agotar + ' meses' : '')"></div>
            </div>
        </div>

        {{-- Pestañas --}}
        <div class="bg-white rounded-xl border border-gray-200">
            <div class="flex flex-wrap border-b border-gray-200 px-2">
                <template x-for="t in pestañas" :key="t[0]">
                    <button @click="ir(t[0])" class="px-4 py-3 text-sm -mb-px border-b-2 flex items-center gap-1.5"
                            :class="tab === t[0] ? 'border-[#083CAE] text-[#083CAE] font-semibold' : 'border-transparent text-gray-600 hover:text-gray-900'">
                        <i class="fas" :class="t[1]"></i><span x-text="t[2]"></span>
                        <span x-show="t[3] && t[3]()" class="text-[10px] px-1.5 rounded-full bg-red-600 text-white" x-text="t[3] && t[3]()"></span>
                    </button>
                </template>
            </div>

            {{-- ============================== PLANO ============================== --}}
            <div x-show="tab === 'plano'" class="p-4">
                <div class="flex flex-wrap items-center gap-3 mb-3 text-sm">
                    <label class="flex items-center gap-2">Colorear por
                        <select x-model="colorPor" class="border border-gray-300 rounded-lg px-2 py-1 text-sm">
                            <option value="estatus">Estatus de venta</option><option value="prototipo">Prototipo</option><option value="avance">Avance de obra</option>
                        </select>
                    </label>
                    <span class="text-gray-400">|</span>
                    <span x-text="sel.length ? sel.length + ' seleccionado(s)' : 'Clic en los lotes para seleccionarlos'" class="text-gray-600"></span>
                    <button x-show="sel.length" @click="sel = []" class="text-xs text-gray-500 hover:underline">Limpiar</button>
                    <div class="flex gap-2 ml-auto" x-show="sel.length" x-cloak>
                        <button @click="abrirProto()" class="px-3 py-1.5 rounded-lg bg-white border border-gray-300 hover:bg-gray-50 text-xs"><i class="fas fa-home mr-1"></i> Prototipo</button>
                        <button @click="abrirAvance(sel)" class="px-3 py-1.5 rounded-lg bg-white border border-gray-300 hover:bg-gray-50 text-xs"><i class="fas fa-hard-hat mr-1"></i> Avance de obra</button>
                        <button @click="abrirPrecio()" class="px-3 py-1.5 rounded-lg bg-white border border-gray-300 hover:bg-gray-50 text-xs"><i class="fas fa-tag mr-1"></i> Precio</button>
                    </div>
                </div>
                {{-- Leyenda --}}
                <div class="flex flex-wrap gap-3 text-xs mb-3">
                    <template x-for="l in leyenda()" :key="l.nombre">
                        <span class="flex items-center gap-1"><span class="w-3 h-3 rounded" :style="'background:' + l.color"></span><span x-text="l.nombre"></span></span>
                    </template>
                </div>

                <div class="grid lg:grid-cols-4 gap-4">
                    <div class="lg:col-span-3 space-y-4">
                        <div x-show="!p.lotes.length" class="p-8 text-center text-gray-500 border border-dashed rounded-lg">
                            Aún no hay lotes. Usa <b>Lotificar manzana</b> para crearlos.
                        </div>
                        <template x-for="m in manzanas()" :key="m.nombre">
                            <div class="border border-gray-200 rounded-lg p-3">
                                <div class="flex justify-between items-center mb-2">
                                    <div class="text-sm font-semibold text-gray-700" x-text="'Manzana ' + m.nombre"></div>
                                    <div class="flex items-center gap-3 text-xs text-gray-500">
                                        <span x-text="m.items.length + ' lotes · ' + m.m2.toLocaleString('es-MX') + ' m²'"></span>
                                        <button @click="seleccionarManzana(m)" class="text-[#083CAE] hover:underline">Seleccionar manzana</button>
                                    </div>
                                </div>
                                <div class="flex flex-wrap gap-1.5">
                                    <template x-for="l in m.items" :key="l.id">
                                        <button type="button" @click="clicLote(l)" class="lote rounded-md text-white text-xs flex flex-col items-center justify-between py-1 relative transition"
                                                :class="sel.includes(l.id) ? 'ring-4 ring-offset-1 ring-blue-500 scale-95' : (actual?.id === l.id ? 'ring-2 ring-offset-1 ring-gray-700' : 'hover:ring-2 hover:ring-offset-1 hover:ring-blue-300')"
                                                :style="'background:' + colorLote(l)" :title="tituloLote(l)">
                                            <span class="font-bold text-sm leading-none mt-0.5" x-text="l.lote || '•'"></span>
                                            <span class="text-[10px] opacity-90 truncate w-full text-center px-0.5" x-text="l.prototipo || (l.m2_terreno ? l.m2_terreno + ' m²' : 'lote')"></span>
                                            <span class="w-11/12 h-1.5 rounded-full bg-white/30 overflow-hidden" x-show="l.m2_construccion">
                                                <span class="block h-full bg-white" :style="'width:' + l.avance + '%'"></span>
                                            </span>
                                            <span x-show="!l.m2_construccion" class="h-1.5"></span>
                                        </button>
                                    </template>
                                </div>
                            </div>
                        </template>
                    </div>

                    {{-- Panel del lote --}}
                    <aside class="space-y-3">
                        <div x-show="!actual" class="border border-dashed border-gray-300 rounded-lg p-4 text-sm text-gray-500 text-center">Elige un lote para ver su detalle.</div>
                        <template x-if="actual">
                            <div class="border border-gray-200 rounded-lg p-4 text-sm space-y-2">
                                <div class="flex justify-between items-start gap-2">
                                    <div>
                                        <div class="font-semibold text-gray-900" x-text="'Mz ' + actual.manzana + ' · Lote ' + actual.lote"></div>
                                        <div class="text-[11px] text-gray-400" x-text="actual.clave"></div>
                                    </div>
                                    <span class="text-[11px] px-2 py-0.5 rounded-full text-white whitespace-nowrap" :style="'background:' + cat.estatus[actual.estatus].color" x-text="cat.estatus[actual.estatus].nombre"></span>
                                </div>
                                <div class="grid grid-cols-2 gap-1 text-xs">
                                    <span class="text-gray-500">Terreno</span><span class="text-right" x-text="actual.m2_terreno ? actual.m2_terreno + ' m²' : '—'"></span>
                                    <span class="text-gray-500">Vivienda</span><span class="text-right" x-text="actual.prototipo ? actual.prototipo + ' · ' + actual.m2_construccion + ' m²' : 'Solo lote'"></span>
                                    <span class="text-gray-500">Precio</span><span class="text-right font-semibold" x-text="actual.precio ? dinero(actual.precio) : '—'"></span>
                                    <span class="text-gray-500">Costo a la fecha</span><span class="text-right" x-text="dinero(actual.costo.total)"></span>
                                    <span class="text-gray-500" x-show="actual.costo.presupuesto && actual.avance < 100">Costo proyectado</span><span class="text-right" x-show="actual.costo.presupuesto && actual.avance < 100" x-text="dinero(actual.costo.proyectado)"></span>
                                    <span class="text-gray-500" title="Precio contra el costo a la fecha más lo que falta de construir (presupuesto del prototipo)">Margen proyectado</span><span class="text-right" :class="actual.costo.margen_proy < 0 ? 'text-red-600' : 'text-green-700'" x-text="actual.costo.margen_proy === null ? '—' : actual.costo.margen_proy + '%'"></span>
                                </div>
                                <div x-show="actual.m2_construccion" class="pt-2 border-t">
                                    <div class="flex justify-between text-xs mb-1"><span class="text-gray-500">Avance de obra</span><b x-text="actual.avance + '%'"></b></div>
                                    <template x-for="(e, k) in cat.etapas" :key="k">
                                        <div class="flex items-center gap-2 text-[11px]">
                                            <span class="w-28 text-gray-500 truncate" x-text="e.nombre"></span>
                                            <span class="flex-1 h-1.5 bg-gray-100 rounded-full overflow-hidden"><span class="block h-full bg-amber-500" :style="'width:' + actual.etapas[k] + '%'"></span></span>
                                            <span class="w-8 text-right" x-text="actual.etapas[k] + '%'"></span>
                                        </div>
                                    </template>
                                    <div class="text-[11px] text-gray-400 mt-1" x-show="actual.actualizado" x-text="'Último avance: ' + fecha(actual.actualizado)"></div>
                                </div>
                                <div x-show="actual.venta" class="pt-2 border-t text-xs">
                                    <a :href="actual.venta?.url" class="text-[#083CAE] hover:underline"><i class="fas fa-file-signature mr-1"></i><span x-text="actual.venta?.folio + ' · ' + actual.venta?.comprador"></span></a>
                                </div>
                                <div class="flex flex-wrap gap-2 pt-2 border-t">
                                    <a :href="actual.url" class="px-2.5 py-1.5 text-xs rounded-lg border border-gray-300 hover:bg-gray-50"><i class="fas fa-home mr-1"></i> Ficha</a>
                                    <button x-show="actual.m2_construccion" @click="abrirAvance([actual.id])" class="px-2.5 py-1.5 text-xs rounded-lg border border-gray-300 hover:bg-gray-50"><i class="fas fa-hard-hat mr-1"></i> Avance</button>
                                    <a x-show="actual.apartar" :href="actual.apartar" class="px-2.5 py-1.5 text-xs rounded-lg bg-[#083CAE] text-white hover:bg-blue-800"><i class="fas fa-handshake mr-1"></i> Apartar</a>
                                </div>
                            </div>
                        </template>
                        <div class="border border-gray-200 rounded-lg p-4 text-xs space-y-1">
                            <div class="font-semibold text-gray-700 mb-1">Inventario</div>
                            <template x-for="(e, k) in cat.estatus" :key="k">
                                <div x-show="r.por_estatus[k]" class="flex justify-between"><span class="flex items-center gap-1"><span class="w-2 h-2 rounded-full" :style="'background:' + e.color"></span><span x-text="e.nombre"></span></span><b x-text="r.por_estatus[k]"></b></div>
                            </template>
                        </div>
                    </aside>
                </div>
            </div>

            {{-- ============================== OBRA ============================== --}}
            <div x-show="tab === 'obra'" x-cloak class="p-4">
                <div class="flex flex-wrap items-center gap-3 mb-3 text-sm">
                    <select x-model="filtroObra" class="border border-gray-300 rounded-lg px-2 py-1 text-sm">
                        <option value="activas">En obra y sin iniciar</option><option value="obra">En obra</option><option value="sin">Sin iniciar</option>
                        <option value="terminadas">Terminadas</option><option value="todas">Todas las viviendas</option>
                    </select>
                    <span class="text-xs text-gray-500">Edita los porcentajes y guarda. Pesos: <template x-for="(e, k) in cat.etapas" :key="k"><span x-text="e.nombre + ' ' + e.peso + '% · '"></span></template></span>
                    <button @click="guardarAvancesTabla()" :disabled="!cambiosObra() || ocupado" class="ml-auto px-4 py-2 text-sm rounded-lg bg-[#083CAE] text-white hover:bg-blue-800 disabled:opacity-40 font-semibold">
                        <i class="fas fa-save mr-1"></i> Guardar avance <span x-show="cambiosObra()" x-text="'(' + cambiosObra() + ')'"></span></button>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="bg-gray-50 text-xs text-gray-500 uppercase">
                            <tr><th class="px-2 py-2 text-left">Vivienda</th><th class="px-2 py-2 text-left">Estatus</th>
                                <template x-for="(e, k) in cat.etapas" :key="k"><th class="px-1 py-2 text-right normal-case" x-text="e.nombre"></th></template>
                                <th class="px-2 py-2 text-left w-40">Total</th><th class="px-2 py-2 text-left">Inicio</th><th class="px-2 py-2 text-left">Último avance</th></tr>
                        </thead>
                        <tbody>
                            <template x-for="l in viviendas()" :key="l.id">
                                <tr class="border-t border-gray-100" :class="detenida(l) ? 'bg-red-50/60' : ''">
                                    <td class="px-2 py-1.5"><a :href="l.url" class="text-[#083CAE] hover:underline font-medium" x-text="'Mz ' + l.manzana + ' L' + l.lote"></a>
                                        <div class="text-[11px] text-gray-400" x-text="l.prototipo"></div></td>
                                    <td class="px-2 py-1.5"><span class="text-[11px] px-2 py-0.5 rounded-full text-white" :style="'background:' + cat.estatus[l.estatus].color" x-text="cat.estatus[l.estatus].nombre"></span></td>
                                    <template x-for="(e, k) in cat.etapas" :key="k">
                                        <td class="px-1 py-1.5 text-right"><input type="number" min="0" max="100" step="5" class="celda-av" x-model.number="edicion[l.id][k]"
                                               :class="edicion[l.id][k] != l.etapas[k] ? 'bg-yellow-50 border-yellow-400' : (l.etapas[k] >= 100 ? 'bg-green-50' : '')"></td>
                                    </template>
                                    <td class="px-2 py-1.5"><div class="flex items-center gap-2"><div class="flex-1 h-2 bg-gray-100 rounded-full overflow-hidden">
                                        <div class="h-full" :class="totalEdicion(l) >= 100 ? 'bg-green-600' : 'bg-amber-500'" :style="'width:' + totalEdicion(l) + '%'"></div></div>
                                        <b class="text-xs w-10 text-right" x-text="totalEdicion(l) + '%'"></b></div></td>
                                    <td class="px-2 py-1.5 text-xs text-gray-500" x-text="fecha(l.obra_inicio)"></td>
                                    <td class="px-2 py-1.5 text-xs" :class="detenida(l) ? 'text-red-600 font-semibold' : 'text-gray-500'"
                                        x-text="l.obra_terminada ? 'Terminada ' + fecha(l.obra_terminada) : (l.actualizado ? fecha(l.actualizado) + (detenida(l) ? ' · detenida' : '') : '—')"></td>
                                </tr>
                            </template>
                            <tr x-show="!viviendas().length"><td colspan="11" class="px-2 py-6 text-center text-gray-400">Sin viviendas en este filtro. Asigna prototipos a los lotes en el plano.</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- ============================== PROTOTIPOS ============================== --}}
            {{-- ============================== VISTA 3D ============================== --}}
            <div x-show="tab === 'vista3d'" x-cloak class="p-4 space-y-3">
                <div class="flex flex-wrap items-center gap-3 text-sm">
                    <label class="flex items-center gap-2">Colorear por
                        <select x-model="colorPor" class="border border-gray-300 rounded-lg px-2 py-1 text-sm">
                            <option value="estatus">Estatus de venta</option><option value="prototipo">Prototipo</option><option value="avance">Avance de obra</option>
                        </select>
                    </label>
                    <button @click="vistaGeneral3d()" class="px-3 py-1.5 rounded-lg border border-gray-300 bg-white hover:bg-gray-50 text-xs"><i class="fas fa-expand mr-1"></i> Vista general</button>
                    <button x-show="!v3d.editando" @click="editarAcomodo(true)" :disabled="!p.lotes.length || !p.desarrollo" :title="p.desarrollo ? '' : 'Primero guarda los datos del terreno'" class="px-3 py-1.5 rounded-lg border border-[#083CAE] text-[#083CAE] bg-white text-xs disabled:opacity-40"><i class="fas fa-arrows-alt mr-1"></i> Editar acomodo</button>
                    <span x-show="!v3d.editando && p.acomodo3d" class="text-xs px-2 py-1 rounded bg-blue-50 text-blue-700">Acomodo guardado</span>
                    <span x-show="!v3d.editando" class="text-xs text-gray-400 ml-auto">Clic en un lote para ver su información · arrastra para girar · rueda para acercar</span>
                </div>
                <div x-show="v3d.editando" x-cloak class="flex flex-wrap items-center gap-2 text-sm bg-blue-50 border border-blue-200 rounded-lg px-3 py-2">
                    <span class="font-semibold text-blue-800"><i class="fas fa-arrows-alt mr-1"></i> Editando acomodo</span>
                    <span class="text-xs text-blue-700">Arrastra una manzana para moverla · clic para elegirla</span>
                    <button @click="girarManzana()" :disabled="!v3d.manzana" class="px-3 py-1.5 rounded-lg border border-gray-300 bg-white text-gray-700 disabled:opacity-40"><i class="fas fa-redo mr-1"></i> Girar 90° <span x-show="v3d.manzana" x-text="'manzana ' + v3d.manzana"></span></button>
                    <div class="ml-auto flex items-center gap-2">
                        <button @click="guardarAcomodo()" :disabled="ocupado" class="px-3 py-1.5 rounded-lg bg-[#083CAE] text-white disabled:opacity-50"><i class="fas fa-save mr-1"></i> Guardar acomodo</button>
                        <button x-show="p.acomodo3d" @click="if (confirm('¿Volver al acomodo automático de manzanas?')) guardarAcomodo(true)" :disabled="ocupado" class="px-3 py-1.5 rounded-lg border border-gray-300 bg-white text-gray-700"><i class="fas fa-undo mr-1"></i> Restablecer</button>
                        <button @click="editarAcomodo(false)" class="px-3 py-1.5 rounded-lg border border-gray-300 bg-white text-gray-700">Cancelar</button>
                    </div>
                </div>
                <div class="flex flex-wrap gap-3 text-xs">
                    <template x-for="l in leyenda()" :key="l.nombre">
                        <span class="flex items-center gap-1"><span class="w-3 h-3 rounded" :style="'background:' + l.color"></span><span x-text="l.nombre"></span></span>
                    </template>
                    <span class="text-gray-400">· Casa transparente = por construir · gris = en obra (altura según avance) · blanca o modelo = terminada</span>
                </div>
                <div x-ref="visor3d" class="relative w-full h-[600px] rounded-lg overflow-hidden bg-slate-100 border border-gray-200">
                    <div x-show="v3d.cargando" class="absolute inset-0 flex items-center justify-center text-gray-400 text-sm"><i class="fas fa-spinner fa-spin mr-2"></i> Generando vista 3D…</div>
                    <div x-show="!p.lotes.length" class="absolute inset-0 flex items-center justify-center text-gray-500 text-sm">Aún no hay lotes. Usa <b class="mx-1">Lotificar manzana</b> para crearlos.</div>
                    <template x-if="v3d.lote">
                        <div class="absolute top-3 right-3 z-10 w-72 bg-white/95 rounded-xl shadow-lg border border-gray-200 p-4 text-sm space-y-1">
                            <div class="flex justify-between items-start">
                                <div><div class="font-semibold" x-text="v3d.lote.clave"></div>
                                    <div class="text-xs text-gray-500" x-text="'Manzana ' + (v3d.lote.manzana || '—') + ' · lote ' + (v3d.lote.lote || '—')"></div></div>
                                <button @click="deseleccionar3d()" class="text-gray-400 hover:text-gray-700"><i class="fas fa-times"></i></button>
                            </div>
                            <div><span class="px-2 py-0.5 rounded-full text-xs text-white" :style="'background:' + (cat.estatus[v3d.lote.estatus]?.color || '#64748b')" x-text="cat.estatus[v3d.lote.estatus]?.nombre || v3d.lote.estatus"></span></div>
                            <div class="grid grid-cols-2 gap-x-2 text-xs pt-1">
                                <span class="text-gray-500">Prototipo</span><span class="text-right" x-text="v3d.lote.prototipo || 'Solo lote'"></span>
                                <span class="text-gray-500">Terreno</span><span class="text-right" x-text="v3d.lote.m2_terreno ? num(v3d.lote.m2_terreno) + ' m²' : '—'"></span>
                                <span class="text-gray-500">Construcción</span><span class="text-right" x-text="v3d.lote.m2_construccion ? num(v3d.lote.m2_construccion) + ' m²' : '—'"></span>
                                <span class="text-gray-500" x-show="v3d.lote.m2_construccion">Avance de obra</span><span class="text-right" x-show="v3d.lote.m2_construccion" x-text="num(v3d.lote.avance) + ' %'"></span>
                                <span class="text-gray-500">Precio</span><b class="text-right" x-text="v3d.lote.precio ? dinero(v3d.lote.precio) : '—'"></b>
                            </div>
                            <div x-show="v3d.lote.venta" class="text-xs pt-1"><a :href="v3d.lote.venta?.url" class="text-[#083CAE] hover:underline" x-text="'Venta ' + v3d.lote.venta?.folio + ' · ' + (v3d.lote.venta?.comprador || '')"></a></div>
                            <div class="flex gap-2 pt-2">
                                <a :href="v3d.lote.url + '#vista3d'" class="flex-1 text-center px-2 py-1.5 rounded-lg border border-gray-300 hover:bg-gray-50 text-xs"><i class="fas fa-home mr-1"></i> Ficha</a>
                                <a x-show="v3d.lote.apartar" :href="v3d.lote.apartar" class="flex-1 text-center px-2 py-1.5 rounded-lg bg-[#083CAE] text-white text-xs"><i class="fas fa-file-signature mr-1"></i> Apartar</a>
                            </div>
                        </div>
                    </template>
                </div>
                <p x-show="v3d.error" class="text-sm text-red-700" x-text="v3d.error"></p>
                <p class="text-xs text-gray-500">Acomodo esquemático: los lotes salen de sus m² de terreno, en dos hileras por manzana, y las manzanas se separan con calles. Las casas usan el modelo 3D del prototipo cuando lo tiene.</p>
            </div>

            <div x-show="tab === 'prototipos'" x-cloak class="p-4">
                <div class="flex justify-between items-center mb-3">
                    <p class="text-sm text-gray-500">Modelos de vivienda del desarrollo. El costo por m² da el presupuesto de construcción con que se compara el costo real.</p>
                    <button @click="editarProto(null)" class="px-4 py-2 text-sm rounded-lg bg-[#083CAE] text-white hover:bg-blue-800 font-semibold"><i class="fas fa-plus mr-1"></i> Prototipo</button>
                </div>
                <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-4">
                    <template x-for="x in p.prototipos" :key="x.id">
                        <div class="border border-gray-200 rounded-xl p-4 border-t-4" :style="'border-top-color:' + x.color">
                            <div class="flex justify-between items-start">
                                <div class="font-semibold text-lg" x-text="x.nombre"></div>
                                <div class="flex gap-2 text-gray-400">
                                    <button @click="editarProto(x)" class="hover:text-[#083CAE]" title="Editar"><i class="fas fa-pen"></i></button>
                                    <button @click="eliminarProto(x)" class="hover:text-red-600" title="Eliminar"><i class="fas fa-trash"></i></button>
                                </div>
                            </div>
                            <div class="text-sm text-gray-600 mt-1" x-text="x.m2_construccion + ' m² · ' + (x.recamaras ?? '—') + ' rec · ' + (x.banos ?? '—') + ' baños · ' + (x.niveles ?? '—') + ' nivel(es)'"></div>
                            <div class="grid grid-cols-2 gap-1 text-xs mt-3">
                                <span class="text-gray-500">Precio base</span><b class="text-right" x-text="x.precio_base ? dinero(x.precio_base) : '—'"></b>
                                <span class="text-gray-500">Presupuesto obra</span><span class="text-right" x-text="x.presupuesto ? dinero(x.presupuesto) + ' (' + dinero(x.costo_m2) + '/m²)' : '—'"></span>
                                <span class="text-gray-500">Terreno mínimo</span><span class="text-right" x-text="x.m2_terreno_min ? x.m2_terreno_min + ' m²' : '—'"></span>
                                <span class="text-gray-500">Duración de obra</span><span class="text-right" x-text="x.dias_obra ? x.dias_obra + ' días' : '—'"></span>
                                <span class="text-gray-500">Lotes</span><span class="text-right" x-text="x.lotes + ' (' + x.vendidos + ' vendidos)'"></span>
                            </div>
                            <p class="text-xs text-gray-500 mt-2" x-show="x.descripcion" x-text="x.descripcion"></p>
                            <div class="mt-3 pt-3 border-t border-gray-100 text-xs">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-gray-500"><i class="fas fa-cube mr-1"></i> Modelo 3D</span>
                                    <span x-show="x.modelo" class="truncate text-gray-700" x-text="x.modelo?.nombre"></span>
                                    <span x-show="!x.modelo" class="text-gray-400">Sin modelo (se usa el plano tipo)</span>
                                </div>
                                <div class="flex flex-wrap gap-2 mt-2">
                                    <label class="px-2 py-1 rounded-lg border border-gray-300 hover:bg-gray-50 cursor-pointer" :class="ocupado && 'opacity-50 pointer-events-none'">
                                        <i class="fas fa-upload mr-1"></i><span x-text="x.modelo ? 'Reemplazar .glb' : 'Subir .glb'"></span>
                                        <input type="file" accept=".glb" class="hidden" @change="subirModelo(x, $event)">
                                    </label>
                                    <template x-if="x.modelo">
                                        <span class="flex gap-2">
                                            <button @click="verModelo(x)" class="px-2 py-1 rounded-lg border border-gray-300 hover:bg-gray-50"><i class="fas fa-eye mr-1"></i> Ver</button>
                                            <button @click="girarModelo(x)" class="px-2 py-1 rounded-lg border border-gray-300 hover:bg-gray-50" title="Gira el modelo 90° para que el frente quede hacia la calle"><i class="fas fa-redo mr-1"></i> <span x-text="x.modelo.giro + '°'"></span></button>
                                            <button @click="quitarModelo(x)" class="px-2 py-1 rounded-lg border border-gray-300 hover:bg-red-50 text-red-600"><i class="fas fa-trash"></i></button>
                                        </span>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </template>
                    <div x-show="!p.prototipos.length" class="md:col-span-3 p-8 text-center text-gray-500 border border-dashed rounded-lg">Sin prototipos. Agrega el primero (por ejemplo: Casa Encino, 92 m², 3 recámaras).</div>
                </div>
            </div>

            {{-- ============================== TRÁMITES ============================== --}}
            <div x-show="tab === 'tramites'" x-cloak class="p-4">
                <template x-if="!p.desarrollo">
                    <div class="p-8 text-center text-gray-500">Guarda primero los datos del terreno para generar la lista de trámites.</div>
                </template>
                <template x-if="p.desarrollo">
                    <div>
                        <div class="flex flex-wrap items-center gap-4 mb-4">
                            <div class="flex-1 min-w-[240px]">
                                <div class="flex justify-between text-xs text-gray-500 mb-1"><span>Avance de trámites</span><span x-text="tramitesOk() + ' de ' + p.tramites.length + ' cerrados'"></span></div>
                                <div class="h-2 bg-gray-100 rounded-full overflow-hidden"><div class="h-full bg-green-600" :style="'width:' + (p.tramites.length ? tramitesOk() / p.tramites.length * 100 : 0) + '%'"></div></div>
                            </div>
                            <button @click="editarTramite(null)" class="px-4 py-2 text-sm rounded-lg bg-[#083CAE] text-white hover:bg-blue-800 font-semibold"><i class="fas fa-plus mr-1"></i> Trámite</button>
                        </div>
                        <template x-for="(g, gk) in cat.grupos" :key="gk">
                            <div class="mb-4" x-show="p.tramites.some(t => t.grupo === gk)">
                                <div class="text-xs font-semibold uppercase text-gray-500 mb-1" x-text="g"></div>
                                <div class="border border-gray-200 rounded-lg divide-y">
                                    <template x-for="t in p.tramites.filter(t => t.grupo === gk)" :key="t.id">
                                        <div class="flex flex-wrap items-center gap-3 px-3 py-2 text-sm" :class="t.vencido ? 'bg-red-50/70' : ''">
                                            <span class="text-[11px] px-2 py-0.5 rounded-full text-white w-28 text-center" :style="'background:' + cat.estatus_tramite[t.estatus].color" x-text="cat.estatus_tramite[t.estatus].nombre"></span>
                                            <div class="flex-1 min-w-[220px]">
                                                <div class="font-medium" :class="t.estatus === 'no_aplica' ? 'line-through text-gray-400' : ''" x-text="t.nombre"></div>
                                                <div class="text-[11px] text-gray-500" x-text="[t.dependencia, t.folio_oficio ? 'Oficio ' + t.folio_oficio : null, t.responsable].filter(Boolean).join(' · ')"></div>
                                            </div>
                                            <div class="text-xs text-right w-44">
                                                <div x-show="t.fecha_limite && !['aprobado','no_aplica'].includes(t.estatus)" :class="t.vencido ? 'text-red-600 font-semibold' : (t.por_vencer ? 'text-amber-600' : 'text-gray-500')"
                                                     x-text="'Límite ' + fecha(t.fecha_limite) + (t.vencido ? ' · vencido' : '')"></div>
                                                <div x-show="t.estatus === 'aprobado'" class="text-green-700" x-text="'Aprobado ' + fecha(t.fecha_resolucion)"></div>
                                                <div x-show="t.vigencia_hasta" :class="t.vigencia_vence ? 'text-amber-600' : 'text-gray-400'" x-text="'Vigente hasta ' + fecha(t.vigencia_hasta)"></div>
                                            </div>
                                            <div class="w-24 text-right text-xs text-gray-500" x-text="t.costo ? dinero(t.costo) : ''"></div>
                                            <div class="flex items-center gap-3 text-gray-400">
                                                <a x-show="t.archivo" :href="t.archivo?.url" target="_blank" class="hover:text-[#083CAE]" :title="t.archivo?.nombre"><i class="fas fa-paperclip"></i></a>
                                                <label class="hover:text-[#083CAE] cursor-pointer" title="Adjuntar oficio o documento"><i class="fas fa-upload"></i>
                                                    <input type="file" class="hidden" @change="subirTramite(t, $event)"></label>
                                                <button @click="editarTramite(t)" class="hover:text-[#083CAE]" title="Editar"><i class="fas fa-pen"></i></button>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </template>
                    </div>
                </template>
            </div>

            {{-- ============================== COSTOS ============================== --}}
            <div x-show="tab === 'costos'" x-cloak class="p-4 space-y-5">
                <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-3">
                    <template x-for="(c, k) in r.capas" :key="k">
                        <div class="border rounded-lg p-3" :class="k === 'sin_clasificar' && c.total ? 'border-amber-300 bg-amber-50' : 'border-gray-200'">
                            <div class="text-xs text-gray-500" x-text="c.nombre"></div>
                            <div class="text-lg font-bold" x-text="dinero(c.total)"></div>
                            <div class="text-[11px] text-gray-400" x-text="baseCapa(k)"></div>
                        </div>
                    </template>
                </div>
                <div class="text-xs text-gray-500 -mt-2">
                    Costo de obra del proyecto: <b x-text="dinero(r.costo_proyecto)"></b>. Lo asignado a un lote concreto (<span x-text="dinero(r.asignado_directo)"></span>) se le carga completo.
                    Los costos se capturan en el proyecto (costos directos, indirectos y contratistas); aquí solo se clasifican.
                </div>

                {{-- Clasificación --}}
                <div class="border border-gray-200 rounded-lg">
                    <div class="flex flex-wrap items-center gap-3 px-3 py-2 border-b bg-gray-50">
                        <div class="font-semibold text-sm">Clasificar costos del proyecto</div>
                        <input x-model="buscaCosto" placeholder="Buscar concepto o proveedor…" class="border border-gray-300 rounded-lg px-2 py-1 text-sm w-56">
                        <select x-model="filtroCapa" class="border border-gray-300 rounded-lg px-2 py-1 text-sm">
                            <option value="">Todos</option><template x-for="(n, k) in cat.capas" :key="k"><option :value="k" x-text="n"></option></template>
                        </select>
                        <span x-show="selCostos.length" class="text-xs flex items-center gap-2">
                            <span x-text="selCostos.length + ' marcados →'"></span>
                            <select @change="if ($event.target.value) { aplicarDestino($event.target.value); $event.target.value = '' }" class="border border-gray-300 rounded px-1 py-0.5 text-xs">
                                <option value="">Destino…</option><template x-for="(n, k) in cat.capas" :key="k"><option :value="k" x-text="n"></option></template>
                            </select>
                        </span>
                        <button @click="guardarCostos()" :disabled="!cambiosCostos().length || ocupado" class="ml-auto px-4 py-1.5 text-sm rounded-lg bg-[#083CAE] text-white hover:bg-blue-800 disabled:opacity-40 font-semibold">
                            <i class="fas fa-save mr-1"></i> Guardar <span x-show="cambiosCostos().length" x-text="'(' + cambiosCostos().length + ')'"></span></button>
                    </div>
                    <div class="overflow-x-auto max-h-[28rem] overflow-y-auto">
                        <table class="min-w-full text-sm">
                            <thead class="bg-white text-xs text-gray-500 uppercase sticky top-0 shadow-sm">
                                <tr><th class="px-2 py-2"><input type="checkbox" @change="selCostos = $event.target.checked ? costosFiltrados().map(c => c.tabla + c.id) : []"></th>
                                    <th class="px-2 py-2 text-left">Fecha</th><th class="px-2 py-2 text-left">Concepto</th><th class="px-2 py-2 text-right">Monto</th>
                                    <th class="px-2 py-2 text-left">Destino</th><th class="px-2 py-2 text-left">Cargar a</th></tr>
                            </thead>
                            <tbody>
                                <template x-for="c in costosFiltrados()" :key="c.tabla + c.id">
                                    <tr class="border-t border-gray-100" :class="cambiado(c) ? 'bg-yellow-50' : ''">
                                        <td class="px-2 py-1.5"><input type="checkbox" :value="c.tabla + c.id" x-model="selCostos"></td>
                                        <td class="px-2 py-1.5 text-xs text-gray-500 whitespace-nowrap" x-text="fecha(c.fecha)"></td>
                                        <td class="px-2 py-1.5"><div x-text="c.concepto"></div>
                                            <div class="text-[11px] text-gray-400" x-text="cat.tablas[c.tabla] + ' · ' + c.categoria + (c.proveedor ? ' · ' + c.proveedor : '')"></div></td>
                                        <td class="px-2 py-1.5 text-right whitespace-nowrap" x-text="dinero(c.monto)"></td>
                                        <td class="px-2 py-1.5"><select x-model="clasif[c.tabla + c.id].destino" class="border border-gray-300 rounded px-1 py-1 text-xs w-48">
                                            <template x-for="(n, k) in cat.capas" :key="k"><option :value="k" x-text="n" :selected="k === clasif[c.tabla + c.id].destino"></option></template></select></td>
                                        <td class="px-2 py-1.5"><select x-model="clasif[c.tabla + c.id].inmueble_id" class="border border-gray-300 rounded px-1 py-1 text-xs w-40">
                                            <option value="">Repartir</option>
                                            <template x-for="l in p.lotes" :key="l.id"><option :value="String(l.id)" x-text="'Mz ' + l.manzana + ' L' + l.lote" :selected="String(l.id) === clasif[c.tabla + c.id].inmueble_id"></option></template></select></td>
                                    </tr>
                                </template>
                                <tr x-show="!costosFiltrados().length"><td colspan="6" class="px-2 py-6 text-center text-gray-400">Sin costos registrados en el proyecto.</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- Costeo por lote --}}
                <div class="border border-gray-200 rounded-lg overflow-x-auto">
                    <div class="px-3 py-2 border-b bg-gray-50 font-semibold text-sm">Costo y margen por lote</div>
                    <table class="min-w-full text-sm">
                        <thead class="text-xs text-gray-500 uppercase">
                            <tr><th class="px-2 py-2 text-left">Lote</th><th class="px-2 py-2 text-right">Terreno</th><th class="px-2 py-2 text-right">Urbanización</th>
                                <th class="px-2 py-2 text-right">Vivienda</th><th class="px-2 py-2 text-right" title="Presupuesto del prototipo × avance">Ppto. × avance</th>
                                <th class="px-2 py-2 text-right">Otros</th><th class="px-2 py-2 text-right">Total a la fecha</th><th class="px-2 py-2 text-right" title="Total a la fecha + lo que falta de construir según el presupuesto del prototipo">Proyectado</th><th class="px-2 py-2 text-right">Precio</th><th class="px-2 py-2 text-right" title="Contra el costo proyectado">Margen</th></tr>
                        </thead>
                        <tbody>
                            <template x-for="l in p.lotes" :key="l.id">
                                <tr class="border-t border-gray-100">
                                    <td class="px-2 py-1.5"><a :href="l.url" class="text-[#083CAE] hover:underline" x-text="'Mz ' + l.manzana + ' L' + l.lote"></a>
                                        <span class="text-[11px] text-gray-400" x-text="l.prototipo ? ' · ' + l.prototipo + ' ' + l.avance + '%' : ' · lote'"></span></td>
                                    <td class="px-2 py-1.5 text-right" x-text="dinero(l.costo.capas.terreno || 0)"></td>
                                    <td class="px-2 py-1.5 text-right" x-text="dinero(l.costo.capas.urbanizacion || 0)"></td>
                                    <td class="px-2 py-1.5 text-right" x-text="dinero(l.costo.capas.vivienda || 0)"></td>
                                    <td class="px-2 py-1.5 text-right text-gray-500" :class="desvio(l) > 10 ? 'text-red-600' : ''" x-text="l.costo.presupuesto ? dinero(l.costo.presupuesto * l.avance / 100) : '—'"></td>
                                    <td class="px-2 py-1.5 text-right" x-text="dinero((l.costo.capas.sin_clasificar || 0) + l.costo.propios)"></td>
                                    <td class="px-2 py-1.5 text-right font-semibold" x-text="dinero(l.costo.total)"></td>
                                    <td class="px-2 py-1.5 text-right" x-text="dinero(l.costo.proyectado)"></td>
                                    <td class="px-2 py-1.5 text-right" x-text="l.precio ? dinero(l.precio) : '—'"></td>
                                    <td class="px-2 py-1.5 text-right" :class="l.costo.margen_proy < 0 ? 'text-red-600' : 'text-green-700'" x-text="l.costo.margen_proy === null ? '—' : l.costo.margen_proy + '%'"></td>
                                </tr>
                            </template>
                        </tbody>
                        <tfoot class="border-t-2 font-semibold">
                            <tr><td class="px-2 py-2">Total</td>
                                <td class="px-2 py-2 text-right" x-text="dinero(sumaLotes(l => l.costo.capas.terreno || 0))"></td>
                                <td class="px-2 py-2 text-right" x-text="dinero(sumaLotes(l => l.costo.capas.urbanizacion || 0))"></td>
                                <td class="px-2 py-2 text-right" x-text="dinero(sumaLotes(l => l.costo.capas.vivienda || 0))"></td>
                                <td class="px-2 py-2 text-right" x-text="dinero(sumaLotes(l => (l.costo.presupuesto || 0) * l.avance / 100))"></td>
                                <td class="px-2 py-2 text-right" x-text="dinero(sumaLotes(l => (l.costo.capas.sin_clasificar || 0) + l.costo.propios))"></td>
                                <td class="px-2 py-2 text-right" x-text="dinero(r.costo_fecha)"></td>
                                <td class="px-2 py-2 text-right" x-text="dinero(r.costo_fecha + r.por_ejercer)"></td>
                                <td class="px-2 py-2 text-right" x-text="dinero(r.ingresos)"></td>
                                <td class="px-2 py-2 text-right" x-text="r.margen === null ? '—' : r.margen + '%'"></td></tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            {{-- ============================== TERRENO ============================== --}}
            <div x-show="tab === 'terreno'" x-cloak class="p-4">
                <div class="grid lg:grid-cols-3 gap-5">
                    <div class="lg:col-span-2 grid sm:grid-cols-6 gap-3 text-sm">
                        <label class="sm:col-span-3 text-xs text-gray-500">Nombre comercial<input x-model="t.nombre_comercial" class="campo" :placeholder="p.proyecto.nombre"></label>
                        <label class="sm:col-span-3 text-xs text-gray-500">Ubicación<input x-model="t.ubicacion" class="campo" :placeholder="p.proyecto.ubicacion || 'Municipio, estado'"></label>
                        <label class="sm:col-span-2 text-xs text-gray-500">Superficie total (m²)<input type="number" step="0.01" x-model="t.superficie_total" class="campo"></label>
                        <label class="sm:col-span-2 text-xs text-gray-500">Vendible (lotes, m²)<input type="number" step="0.01" x-model="t.superficie_vendible" class="campo"></label>
                        <label class="sm:col-span-2 text-xs text-gray-500">Vialidades (m²)<input type="number" step="0.01" x-model="t.area_vialidades" class="campo"></label>
                        <label class="sm:col-span-2 text-xs text-gray-500">Área de donación (m²)<input type="number" step="0.01" x-model="t.area_donacion" class="campo"></label>
                        <label class="sm:col-span-2 text-xs text-gray-500">Áreas verdes (m²)<input type="number" step="0.01" x-model="t.area_verde" class="campo"></label>
                        <label class="sm:col-span-2 text-xs text-gray-500">Viviendas autorizadas<input type="number" x-model="t.viviendas_autorizadas" class="campo"></label>
                        <label class="sm:col-span-2 text-xs text-gray-500">Precio del terreno<input type="number" step="0.01" x-model="t.precio_terreno" class="campo"></label>
                        <label class="sm:col-span-2 text-xs text-gray-500">Fecha de compra<input type="date" x-model="t.fecha_compra_terreno" class="campo"></label>
                        <label class="sm:col-span-2 text-xs text-gray-500">Inicio de ventas<input type="date" x-model="t.inicio_ventas" class="campo"></label>
                        <label class="sm:col-span-2 text-xs text-gray-500">Uso de suelo<input x-model="t.uso_suelo" class="campo" placeholder="Habitacional H3"></label>
                        <label class="sm:col-span-2 text-xs text-gray-500">Densidad (viv/ha)<input type="number" step="0.01" x-model="t.densidad" class="campo"></label>
                        <label class="sm:col-span-2 text-xs text-gray-500">Clave catastral<input x-model="t.clave_catastral" class="campo"></label>
                        <label class="sm:col-span-6 text-xs text-gray-500">Notas<textarea x-model="t.notas" rows="3" class="campo"></textarea></label>
                        <div class="sm:col-span-6 flex justify-end">
                            <button @click="guardarTerreno()" :disabled="ocupado" class="px-4 py-2 text-sm rounded-lg bg-[#083CAE] text-white hover:bg-blue-800 disabled:opacity-50 font-semibold">
                                <i class="fas fa-save mr-1"></i> <span x-text="p.desarrollo ? 'Guardar terreno' : 'Guardar y crear lista de trámites'"></span></button>
                        </div>
                    </div>
                    <aside class="space-y-3 text-sm">
                        <div class="border border-gray-200 rounded-lg p-4">
                            <div class="font-semibold mb-2">Distribución del terreno</div>
                            <div class="flex h-4 rounded-full overflow-hidden bg-gray-100">
                                <template x-for="a in areas()" :key="a.nombre"><div :style="'background:' + a.color + ';width:' + a.pct + '%'" :title="a.nombre + ' ' + a.pct.toFixed(1) + '%'"></div></template>
                            </div>
                            <template x-for="a in areas()" :key="a.nombre">
                                <div class="flex justify-between text-xs mt-1"><span class="flex items-center gap-1"><span class="w-2 h-2 rounded-full" :style="'background:' + a.color"></span><span x-text="a.nombre"></span></span>
                                    <span x-text="num(a.m2) + ' m² · ' + a.pct.toFixed(1) + '%'"></span></div>
                            </template>
                        </div>
                        <div class="border border-gray-200 rounded-lg p-4 space-y-1 text-xs">
                            <div class="flex justify-between"><span class="text-gray-500">Terreno por m² total</span><span x-text="+t.precio_terreno && +t.superficie_total ? dinero(t.precio_terreno / t.superficie_total) : '—'"></span></div>
                            <div class="flex justify-between"><span class="text-gray-500">Terreno por m² vendible</span><b x-text="+t.precio_terreno && +t.superficie_vendible ? dinero(t.precio_terreno / t.superficie_vendible) : '—'"></b></div>
                            <div class="flex justify-between"><span class="text-gray-500">m² en lotes capturados</span><span x-text="num(r.m2_lotes) + (r.m2_vendible_lotificado !== null ? ' (' + r.m2_vendible_lotificado + '% del vendible)' : '')"></span></div>
                            <div class="flex justify-between"><span class="text-gray-500">Lotes / autorizadas</span><span x-text="r.lotes + ' / ' + (t.viviendas_autorizadas || '—')"></span></div>
                        </div>
                    </aside>
                </div>
            </div>
        </div>
    </main>

    {{-- ============================== MODALES ============================== --}}
    <div x-show="modal" x-cloak class="fixed inset-0 z-[1100] bg-black/40 flex items-center justify-center p-4" @keydown.escape.window="modal = null">
        <div class="bg-white rounded-xl shadow-xl w-full max-h-[90vh] overflow-y-auto" :class="modal === 'modelo3d' ? 'max-w-4xl' : 'max-w-lg'" @click.outside="modal = null">
            {{-- Prototipo a lotes --}}
            <template x-if="modal === 'asignar'">
                <div class="p-5 space-y-3 text-sm">
                    <h3 class="font-semibold text-lg">Prototipo para <span x-text="sel.length"></span> lote(s)</h3>
                    <label class="block text-xs text-gray-500">Prototipo
                        <select x-model="f.prototipo_id" class="campo"><option value="">— Sin vivienda (solo lote) —</option>
                            <template x-for="x in p.prototipos" :key="x.id"><option :value="String(x.id)" x-text="x.nombre + ' · ' + x.m2_construccion + ' m²' + (x.precio_base ? ' · ' + dinero(x.precio_base) : '')"></option></template></select></label>
                    <label class="flex items-center gap-2"><input type="checkbox" x-model="f.aplicar_precio"> Usar el precio base del prototipo como precio de lista</label>
                    <p class="text-xs text-gray-500">Los lotes vendidos o con obra iniciada no cambian de prototipo.</p>
                    <div class="flex justify-end gap-2"><button @click="modal = null" class="px-3 py-2 rounded-lg border">Cancelar</button>
                        <button @click="enviar('/asignar-prototipo', 'POST', { inmuebles: sel, prototipo_id: f.prototipo_id ? +f.prototipo_id : null, aplicar_precio: f.aplicar_precio })" :disabled="ocupado" class="px-4 py-2 rounded-lg bg-[#083CAE] text-white font-semibold disabled:opacity-50">Asignar</button></div>
                </div>
            </template>
            {{-- Avance --}}
            <template x-if="modal === 'avance'">
                <div class="p-5 space-y-3 text-sm">
                    <h3 class="font-semibold text-lg">Avance de obra · <span x-text="f.inmuebles.length === 1 ? nombreLote(f.inmuebles[0]) : f.inmuebles.length + ' viviendas'"></span></h3>
                    <p class="text-xs text-gray-500">Escribe el porcentaje de cada etapa; las vacías no cambian.</p>
                    <template x-for="(e, k) in cat.etapas" :key="k">
                        <label class="flex items-center gap-3"><span class="flex-1" x-text="e.nombre + ' (' + e.peso + '%)'"></span>
                            <input type="number" min="0" max="100" step="5" x-model="f.etapas[k]" class="border border-gray-300 rounded-lg px-2 py-1 w-24 text-right" placeholder="—"><span>%</span></label>
                    </template>
                    <label class="block text-xs text-gray-500">Fecha del avance<input type="date" x-model="f.fecha" class="campo"></label>
                    <div class="flex justify-end gap-2"><button @click="modal = null" class="px-3 py-2 rounded-lg border">Cancelar</button>
                        <button @click="enviar('/avance', 'POST', { inmuebles: f.inmuebles, etapas: f.etapas, fecha: f.fecha })" :disabled="ocupado" class="px-4 py-2 rounded-lg bg-[#083CAE] text-white font-semibold disabled:opacity-50">Registrar</button></div>
                </div>
            </template>
            {{-- Precio --}}
            <template x-if="modal === 'precio'">
                <div class="p-5 space-y-3 text-sm">
                    <h3 class="font-semibold text-lg">Precio de lista · <span x-text="sel.length"></span> lote(s)</h3>
                    <label class="block text-xs text-gray-500">Cómo
                        <select x-model="f.modo" class="campo"><option value="porcentaje">Subir o bajar un porcentaje</option><option value="monto">Sumar o restar un monto</option><option value="fijo">Poner un precio fijo</option></select></label>
                    <label class="block text-xs text-gray-500"><span x-text="f.modo === 'porcentaje' ? 'Porcentaje (negativo para bajar)' : (f.modo === 'monto' ? 'Monto (negativo para bajar)' : 'Precio')"></span>
                        <input type="number" step="0.01" x-model="f.valor" class="campo"></label>
                    <p class="text-xs text-gray-500">Se redondea a cientos. Los apartados y vendidos conservan su precio.</p>
                    <div class="flex justify-end gap-2"><button @click="modal = null" class="px-3 py-2 rounded-lg border">Cancelar</button>
                        <button @click="enviar('/precios', 'POST', { inmuebles: sel, modo: f.modo, valor: f.valor })" :disabled="ocupado || f.valor === ''" class="px-4 py-2 rounded-lg bg-[#083CAE] text-white font-semibold disabled:opacity-50">Aplicar</button></div>
                </div>
            </template>
            {{-- Vista previa del modelo 3D de un prototipo --}}
            <template x-if="modal === 'modelo3d'">
                <div class="p-5 space-y-3 text-sm">
                    <div class="flex justify-between items-center">
                        <h3 class="font-semibold text-lg" x-text="'Modelo 3D · ' + f.nombre"></h3>
                        <button @click="cerrarModelo()" class="text-gray-400 hover:text-gray-700"><i class="fas fa-times"></i></button>
                    </div>
                    <div x-ref="previa3d" class="relative w-full h-[460px] rounded-lg overflow-hidden bg-slate-100 border border-gray-200"></div>
                    <p class="text-xs text-gray-500" x-text="f.info || 'Cargando…'"></p>
                    <p class="text-xs text-gray-500">La calle queda al frente del lote. Si el modelo da la espalda a la calle, usa el botón de giro en la tarjeta del prototipo.</p>
                </div>
            </template>
            {{-- Prototipo (alta / edición) --}}
            <template x-if="modal === 'prototipo'">
                <div class="p-5 space-y-3 text-sm">
                    <h3 class="font-semibold text-lg" x-text="f.id ? 'Editar prototipo' : 'Nuevo prototipo'"></h3>
                    <div class="grid grid-cols-6 gap-3">
                        <label class="col-span-4 text-xs text-gray-500">Nombre *<input x-model="f.nombre" class="campo" placeholder="Casa Encino"></label>
                        <label class="col-span-2 text-xs text-gray-500">Color<input type="color" x-model="f.color" class="campo h-10 p-1"></label>
                        <label class="col-span-2 text-xs text-gray-500">m² construcción *<input type="number" step="0.01" x-model="f.m2_construccion" class="campo"></label>
                        <label class="col-span-2 text-xs text-gray-500">Terreno mínimo m²<input type="number" step="0.01" x-model="f.m2_terreno_min" class="campo"></label>
                        <label class="col-span-2 text-xs text-gray-500">Niveles<input type="number" x-model="f.niveles" class="campo"></label>
                        <label class="col-span-2 text-xs text-gray-500">Recámaras<input type="number" x-model="f.recamaras" class="campo"></label>
                        <label class="col-span-2 text-xs text-gray-500">Baños<input type="number" step="0.5" x-model="f.banos" class="campo"></label>
                        <label class="col-span-2 text-xs text-gray-500">Estacionamientos<input type="number" x-model="f.estacionamientos" class="campo"></label>
                        <label class="col-span-2 text-xs text-gray-500">Costo por m²<input type="number" step="0.01" x-model="f.costo_m2" class="campo"></label>
                        <label class="col-span-2 text-xs text-gray-500">Días de obra<input type="number" x-model="f.dias_obra" class="campo"></label>
                        <label class="col-span-2 text-xs text-gray-500">Precio base<input type="number" step="0.01" x-model="f.precio_base" class="campo"></label>
                        <label class="col-span-6 text-xs text-gray-500">Descripción<textarea x-model="f.descripcion" rows="2" class="campo"></textarea></label>
                    </div>
                    <p class="text-xs text-gray-500" x-show="+f.costo_m2 && +f.m2_construccion" x-text="'Presupuesto de obra por vivienda: ' + dinero(f.costo_m2 * f.m2_construccion)"></p>
                    <div class="flex justify-end gap-2"><button @click="modal = null" class="px-3 py-2 rounded-lg border">Cancelar</button>
                        <button @click="enviar('/prototipos' + (f.id ? '/' + f.id : ''), f.id ? 'PUT' : 'POST', limpio(f))" :disabled="ocupado" class="px-4 py-2 rounded-lg bg-[#083CAE] text-white font-semibold disabled:opacity-50">Guardar</button></div>
                </div>
            </template>
            {{-- Trámite --}}
            <template x-if="modal === 'tramite'">
                <div class="p-5 space-y-3 text-sm">
                    <h3 class="font-semibold text-lg" x-text="f.id ? 'Trámite' : 'Nuevo trámite'"></h3>
                    <div class="grid grid-cols-6 gap-3">
                        <label class="col-span-6 text-xs text-gray-500">Trámite *<input x-model="f.nombre" class="campo"></label>
                        <label class="col-span-3 text-xs text-gray-500">Grupo<select x-model="f.grupo" class="campo"><template x-for="(g, k) in cat.grupos" :key="k"><option :value="k" x-text="g" :selected="k === f.grupo"></option></template></select></label>
                        <label class="col-span-3 text-xs text-gray-500">Estatus<select x-model="f.estatus" class="campo"><template x-for="(e, k) in cat.estatus_tramite" :key="k"><option :value="k" x-text="e.nombre" :selected="k === f.estatus"></option></template></select></label>
                        <label class="col-span-4 text-xs text-gray-500">Dependencia<input x-model="f.dependencia" class="campo"></label>
                        <label class="col-span-2 text-xs text-gray-500">Folio / oficio<input x-model="f.folio_oficio" class="campo"></label>
                        <label class="col-span-2 text-xs text-gray-500">Solicitado<input type="date" x-model="f.fecha_solicitud" class="campo"></label>
                        <label class="col-span-2 text-xs text-gray-500">Fecha límite<input type="date" x-model="f.fecha_limite" class="campo"></label>
                        <label class="col-span-2 text-xs text-gray-500">Resolución<input type="date" x-model="f.fecha_resolucion" class="campo"></label>
                        <label class="col-span-2 text-xs text-gray-500">Vigente hasta<input type="date" x-model="f.vigencia_hasta" class="campo"></label>
                        <label class="col-span-2 text-xs text-gray-500">Costo (derechos)<input type="number" step="0.01" x-model="f.costo" class="campo"></label>
                        <label class="col-span-2 text-xs text-gray-500">Responsable<select x-model="f.responsable_id" class="campo"><option value="">—</option>
                            <template x-for="u in cat.usuarios" :key="u.id"><option :value="String(u.id)" x-text="u.name" :selected="String(u.id) === f.responsable_id"></option></template></select></label>
                        <label class="col-span-6 text-xs text-gray-500">Notas<textarea x-model="f.notas" rows="2" class="campo"></textarea></label>
                    </div>
                    <div class="flex justify-between gap-2">
                        <button x-show="f.id" @click="if (confirm('¿Eliminar el trámite?')) enviar('/tramites/' + f.id, 'DELETE')" class="px-3 py-2 rounded-lg border border-red-300 text-red-600">Eliminar</button>
                        <div class="flex gap-2 ml-auto"><button @click="modal = null" class="px-3 py-2 rounded-lg border">Cancelar</button>
                            <button @click="enviar('/tramites' + (f.id ? '/' + f.id : ''), f.id ? 'PUT' : 'POST', limpio(f))" :disabled="ocupado" class="px-4 py-2 rounded-lg bg-[#083CAE] text-white font-semibold disabled:opacity-50">Guardar</button></div>
                    </div>
                </div>
            </template>
        </div>
    </div>

    {{-- Lotificar manzana (usa la generación de lotes de Inmuebles) --}}
    <div x-show="modalLotes" x-cloak class="fixed inset-0 z-[1100] bg-black/40 flex items-center justify-center p-4">
        <div class="bg-white rounded-xl shadow-xl w-full max-w-lg p-5 space-y-3 text-sm" @click.outside="modalLotes = false">
            <h3 class="font-semibold text-lg">Lotificar manzana</h3>
            <div class="grid grid-cols-6 gap-3">
                <label class="col-span-2 text-xs text-gray-500">Manzana *<input x-model="lot.manzana" class="campo" placeholder="C"></label>
                <label class="col-span-2 text-xs text-gray-500">Del lote *<input type="number" x-model="lot.desde" class="campo"></label>
                <label class="col-span-2 text-xs text-gray-500">Al lote *<input type="number" x-model="lot.hasta" class="campo"></label>
                <label class="col-span-3 text-xs text-gray-500">m² de terreno<input type="number" step="0.01" x-model="lot.m2_terreno" class="campo"></label>
                <label class="col-span-3 text-xs text-gray-500">Precio de lista<input type="number" step="0.01" x-model="lot.precio_lista" class="campo"></label>
                <label class="col-span-6 text-xs text-gray-500">Prototipo (opcional)
                    <select x-model="lot.prototipo_id" class="campo"><option value="">— Solo lote —</option>
                        <template x-for="x in p.prototipos" :key="x.id"><option :value="String(x.id)" x-text="x.nombre"></option></template></select></label>
            </div>
            <div class="flex justify-end gap-2"><button @click="modalLotes = false" class="px-3 py-2 rounded-lg border">Cancelar</button>
                <button @click="lotificar()" :disabled="ocupado" class="px-4 py-2 rounded-lg bg-[#083CAE] text-white font-semibold disabled:opacity-50">Crear lotes</button></div>
        </div>
    </div>
</div>

<script>
function fichaDesarrollo(paquete, cat) {
    const fmt = new Intl.NumberFormat('es-MX', { style: 'currency', currency: 'MXN' });
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
    const pedir = async (url, metodo, cuerpo, esForm = false) => {
        const r = await fetch(url, { method: metodo, credentials: 'same-origin',
            headers: Object.assign({ 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf }, esForm ? {} : { 'Content-Type': 'application/json' }),
            body: cuerpo ? (esForm ? cuerpo : JSON.stringify(cuerpo)) : undefined });
        return { ok: r.ok, status: r.status, data: await r.json().catch(() => ({})) };
    };
    let visor3d = null, previa3d = null;   // Three.js fuera del estado de Alpine (no debe volverse reactivo)
    const PALETA_AVANCE = [[0, '#9ca3af'], [1, '#fcd34d'], [35, '#f59e0b'], [70, '#d97706'], [100, '#16a34a']];
    const terrenoVacio = { nombre_comercial: '', ubicacion: '', superficie_total: '', superficie_vendible: '', area_vialidades: '', area_donacion: '', area_verde: '',
        precio_terreno: '', fecha_compra_terreno: '', uso_suelo: '', densidad: '', viviendas_autorizadas: '', clave_catastral: '', inicio_ventas: '', notas: '' };

    return {
        p: paquete, cat, tab: 'plano', colorPor: 'estatus', sel: [], actual: null, modal: null, modalLotes: false, f: {}, aviso: null, ocupado: false,
        filtroObra: 'activas', edicion: {}, clasif: {}, selCostos: [], buscaCosto: '', filtroCapa: '', t: {},
        lot: { manzana: '', desde: 1, hasta: 10, m2_terreno: '', precio_lista: '', prototipo_id: '' },
        v3d: { listo: false, cargando: false, error: '', lote: null, sucio: false, editando: false, manzana: null, movido: false },
        get r() { return this.p.resumen; },
        get pestañas() {
            return [['plano', 'fa-border-all', 'Plano'], ['vista3d', 'fa-cube', 'Vista 3D'], ['obra', 'fa-hard-hat', 'Obra', () => this.p.lotes.filter(l => this.detenida(l)).length],
                ['prototipos', 'fa-home', 'Prototipos'], ['tramites', 'fa-stamp', 'Trámites', () => this.p.tramites.filter(t => t.vencido).length],
                ['costos', 'fa-coins', 'Costos', () => this.r.sin_clasificar], ['terreno', 'fa-map', 'Terreno']];
        },

        iniciar() {
            this.cargar(this.p);
            const h = location.hash.replace('#', '');
            if (this.pestañas.some(t => t[0] === h)) this.tab = h;
            else if (!this.p.desarrollo) this.tab = 'terreno';
            if (this.tab === 'vista3d') this.$nextTick(() => this.abrir3d());
            this.$watch('colorPor', () => visor3d?.colorear(this.coloresLotes()));
            this.$watch('modal', (m) => { if (m !== 'modelo3d' && previa3d) { previa3d.destruir(); previa3d = null; } });
        },
        cargar(paq) {
            this.p = paq;
            this.t = Object.assign({}, terrenoVacio, Object.fromEntries(Object.entries(paq.desarrollo || {}).map(([k, v]) => [k, v ?? ''])));
            this.edicion = Object.fromEntries(paq.lotes.map(l => [l.id, Object.assign({}, l.etapas)]));
            this.clasif = Object.fromEntries(paq.costos.map(c => [c.tabla + c.id, { destino: c.destino, inmueble_id: c.inmueble_id ? String(c.inmueble_id) : '' }]));
            if (this.actual) this.actual = paq.lotes.find(l => l.id === this.actual.id) || null;
            this.sel = this.sel.filter(id => paq.lotes.some(l => l.id === id));
            this.selCostos = [];
            if (visor3d) {
                this.v3d.sucio = true;
                if (this.tab === 'vista3d') this.$nextTick(() => this.abrir3d());
            }
        },
        ir(t) {
            this.tab = t; history.replaceState(null, '', '#' + t);
            if (t === 'vista3d') this.$nextTick(() => this.abrir3d());
        },

        // ---------- vista 3D
        coloresLotes() { return Object.fromEntries(this.p.lotes.map(l => [l.id, this.colorLote(l)])); },
        async abrir3d() {
            if (!this.p.lotes.length || (visor3d && !this.v3d.sucio)) return;
            this.v3d.cargando = true; this.v3d.error = '';
            try {
                const { VisorDesarrollo } = await import('/js/visor3d-desarrollo.js');
                const anterior = this.v3d.lote?.id;
                visor3d?.destruir();
                visor3d = new VisorDesarrollo(this.$refs.visor3d, JSON.parse(JSON.stringify(this.p.lotes)), {
                    colores: this.coloresLotes(), prototipos: JSON.parse(JSON.stringify(this.p.prototipos)),
                    acomodo: this.p.acomodo3d ? JSON.parse(JSON.stringify(this.p.acomodo3d)) : null,
                    alSeleccionar: (l) => { this.v3d.lote = l ? this.p.lotes.find(x => x.id === l.id) : null; },
                    alManzana: (m) => { this.v3d.manzana = m?.nombre || null; if (m?.cambio) this.v3d.movido = true; },
                });
                this.v3d.sucio = false; this.v3d.editando = false; this.v3d.manzana = null; this.v3d.movido = false;
                if (anterior) { this.v3d.lote = this.p.lotes.find(x => x.id === anterior) || null; visor3d.seleccionar(this.v3d.lote?.id ?? null); }
            } catch (e) {
                console.error(e);
                this.v3d.error = 'No se pudo cargar la vista 3D (se necesita internet para descargar Three.js): ' + e.message;
            } finally { this.v3d.cargando = false; }
        },

        vistaGeneral3d() { visor3d?.vistaGeneral(); },
        editarAcomodo(activo) {
            if (!activo && this.v3d.movido) {
                if (!confirm('¿Descartar los cambios al acomodo?')) return;
                this.v3d.sucio = true; return this.abrir3d();
            }
            this.deseleccionar3d();
            this.v3d.editando = activo; this.v3d.manzana = null; this.v3d.movido = false;
            visor3d?.editar(activo);
            if (!activo) visor3d?.vistaGeneral();
        },
        girarManzana() { visor3d?.girar(); },
        async guardarAcomodo(restablecer = false) {
            if (!visor3d) return;
            await this.enviar('/acomodo-3d', 'PUT', { manzanas: restablecer ? null : visor3d.acomodoActual().manzanas });
        },
        deseleccionar3d() { this.v3d.lote = null; visor3d?.seleccionar(null); },

        // ---------- modelo 3D de los prototipos
        async subirModelo(x, ev) {
            const file = ev.target.files[0]; if (!file) return;
            const fd = new FormData(); fd.append('modelo', file);
            this.ocupado = true;
            const r = await pedir(this.cat.urls.base + '/prototipos/' + x.id + '/modelo', 'POST', fd, true);
            this.ocupado = false; ev.target.value = '';
            if (r.ok && r.data.success) { this.cargar(r.data); this.mostrar(true, [r.data.message]); }
            else this.mostrar(false, r.data.errors ? Object.values(r.data.errors).flat() : [r.data.message || (r.status === 413 ? 'El archivo es demasiado grande para el servidor.' : 'No se pudo subir el modelo.')]);
        },
        async girarModelo(x) { await this.enviar('/prototipos/' + x.id + '/modelo', 'PUT', { giro: ((x.modelo?.giro || 0) + 90) % 360 }); },
        async quitarModelo(x) { if (confirm('¿Quitar el modelo 3D de ' + x.nombre + '?')) await this.enviar('/prototipos/' + x.id + '/modelo', 'DELETE'); },
        async verModelo(x) {
            this.f = { nombre: x.nombre, info: '' };
            this.modal = 'modelo3d';
            await this.$nextTick();
            const { Visor3D } = await import('/js/visor3d-inmueble.js');
            previa3d?.destruir();
            previa3d = new Visor3D(this.$refs.previa3d, { tipo: 'casa', m2_terreno: x.m2_terreno_min || 160, m2_construccion: x.m2_construccion, niveles: x.niveles,
                recamaras: x.recamaras, banos: x.banos, estacionamientos: x.estacionamientos }, { color: x.color, modelo: x.modelo,
                alListo: (info) => { this.f.info = info.error || (info.modelo ? `Medidas del modelo: ${info.modelo.ancho.toFixed(1)} × ${info.modelo.fondo.toFixed(1)} m, ${info.modelo.alto.toFixed(1)} m de alto. ` + (info.avisos || []).join(' ') : ''); } });
        },
        cerrarModelo() { this.modal = null; },
        mostrar(ok, mensajes) { this.aviso = { ok, mensajes }; clearTimeout(this._av); this._av = setTimeout(() => this.aviso = null, ok ? 4000 : 9000); },

        async enviar(ruta, metodo, cuerpo) {
            this.ocupado = true;
            try {
                const r = await pedir(this.cat.urls.base + ruta, metodo, cuerpo);
                if (r.ok && r.data.success) { this.cargar(r.data); this.modal = null; this.mostrar(true, [r.data.message]); return true; }
                this.mostrar(false, r.data.errors ? Object.values(r.data.errors).flat() : [r.data.message || 'No se pudo guardar.']);
                return false;
            } finally { this.ocupado = false; }
        },
        limpio(o) { return Object.fromEntries(Object.entries(o).map(([k, v]) => [k, v === '' ? null : v])); },

        // ---------- plano
        manzanas() {
            const g = {};
            this.p.lotes.forEach(l => { const m = l.manzana || 'Sin manzana'; (g[m] = g[m] || { nombre: m, items: [], m2: 0 }).items.push(l); g[m].m2 += +l.m2_terreno || 0; });
            return Object.values(g);
        },
        clicLote(l) { this.actual = l; this.sel = this.sel.includes(l.id) ? this.sel.filter(i => i !== l.id) : [...this.sel, l.id]; },
        seleccionarManzana(m) { const ids = m.items.map(l => l.id); const todos = ids.every(i => this.sel.includes(i));
            this.sel = todos ? this.sel.filter(i => !ids.includes(i)) : [...new Set([...this.sel, ...ids])]; },
        colorLote(l) {
            if (this.colorPor === 'prototipo') return l.prototipo_id ? (this.p.prototipos.find(x => x.id === l.prototipo_id)?.color || '#64748b') : '#cbd5e1';
            if (this.colorPor === 'avance') { if (!l.m2_construccion) return '#e5e7eb'; let c = PALETA_AVANCE[0][1]; PALETA_AVANCE.forEach(([v, col]) => { if (l.avance >= v) c = col; }); return c; }
            return this.cat.estatus[l.estatus]?.color || '#6b7280';
        },
        leyenda() {
            if (this.colorPor === 'prototipo') return [...this.p.prototipos.map(x => ({ nombre: x.nombre, color: x.color })), { nombre: 'Solo lote', color: '#cbd5e1' }];
            if (this.colorPor === 'avance') return [{ nombre: 'Sin iniciar', color: '#9ca3af' }, { nombre: '1-34 %', color: '#fcd34d' }, { nombre: '35-69 %', color: '#f59e0b' },
                { nombre: '70-99 %', color: '#d97706' }, { nombre: 'Terminada', color: '#16a34a' }, { nombre: 'Solo lote', color: '#e5e7eb' }];
            return Object.values(this.cat.estatus).map(e => ({ nombre: e.nombre, color: e.color }));
        },
        tituloLote(l) { return [l.clave, this.cat.estatus[l.estatus]?.nombre, l.prototipo || 'Solo lote', l.m2_terreno ? l.m2_terreno + ' m²' : null,
            l.precio ? this.dinero(l.precio) : null, l.m2_construccion ? 'Obra ' + l.avance + '%' : null, l.venta ? l.venta.comprador : null].filter(Boolean).join(' · '); },
        nombreLote(id) { const l = this.p.lotes.find(x => x.id === id); return l ? 'Mz ' + l.manzana + ' L' + l.lote : ''; },
        vendidos() { return this.p.lotes.filter(l => this.cat.estatus[l.estatus]?.vende).length; },
        abrirProto() { this.f = { prototipo_id: '', aplicar_precio: true }; this.modal = 'asignar'; },
        abrirAvance(ids) {
            const casas = ids.filter(id => this.p.lotes.find(l => l.id === id)?.m2_construccion);
            if (!casas.length) return this.mostrar(false, ['Los lotes elegidos no tienen vivienda: asígnales un prototipo primero.']);
            const uno = casas.length === 1 ? this.p.lotes.find(l => l.id === casas[0]) : null;
            this.f = { inmuebles: casas, etapas: uno ? Object.assign({}, uno.etapas) : {}, fecha: new Date().toISOString().slice(0, 10) };
            this.modal = 'avance';
        },
        abrirPrecio() { this.f = { modo: 'porcentaje', valor: '' }; this.modal = 'precio'; },
        async lotificar() {
            this.ocupado = true;
            let r;
            try {
                r = await pedir(this.cat.urls.lotes, 'POST', { proyecto_id: this.p.proyecto.id, manzana: this.lot.manzana, desde: this.lot.desde, hasta: this.lot.hasta,
                    tipo: 'lote', m2_terreno: this.lot.m2_terreno || null, precio_lista: this.lot.precio_lista || null, estatus: 'disponible' });
                if (!r.ok) return this.mostrar(false, r.data.errors ? Object.values(r.data.errors).flat() : [r.data.message || 'No se pudieron crear los lotes.']);
                const fresco = await pedir(this.cat.urls.base, 'GET');
                if (fresco.ok) this.cargar(fresco.data);
            } finally { this.ocupado = false; }
            this.modalLotes = false;
            const mz = this.lot.manzana.trim().toUpperCase();
            const nuevos = this.p.lotes.filter(l => l.manzana === mz && +l.lote >= +this.lot.desde && +l.lote <= +this.lot.hasta && !l.prototipo_id).map(l => l.id);
            if (this.lot.prototipo_id && nuevos.length) {
                await this.enviar('/asignar-prototipo', 'POST', { inmuebles: nuevos, prototipo_id: +this.lot.prototipo_id, aplicar_precio: !this.lot.precio_lista });
            }
            this.mostrar(true, [r.data.message]);
            this.ir('plano');
        },

        // ---------- obra
        viviendas() {
            const f = this.filtroObra;
            return this.p.lotes.filter(l => l.m2_construccion).filter(l =>
                f === 'todas' || (f === 'obra' && l.avance > 0 && l.avance < 100) || (f === 'sin' && l.avance === 0) || (f === 'terminadas' && l.avance >= 100) || (f === 'activas' && l.avance < 100));
        },
        totalEdicion(l) { const e = this.edicion[l.id] || {}; let t = 0; Object.entries(this.cat.etapas).forEach(([k, x]) => t += Math.min(100, Math.max(0, +e[k] || 0)) * x.peso / 100); return Math.round(t * 10) / 10; },
        filasCambiadas() { return this.p.lotes.filter(l => l.m2_construccion && Object.keys(this.cat.etapas).some(k => +this.edicion[l.id][k] !== +l.etapas[k])); },
        cambiosObra() { return this.filasCambiadas().length; },
        async guardarAvancesTabla() {
            const filas = this.filasCambiadas(); let ok = 0;
            for (const l of filas) {
                const etapas = {}; Object.keys(this.cat.etapas).forEach(k => { if (+this.edicion[l.id][k] !== +l.etapas[k]) etapas[k] = +this.edicion[l.id][k] || 0; });
                const edicionActual = JSON.parse(JSON.stringify(this.edicion));
                if (await this.enviar('/avance', 'POST', { inmuebles: [l.id], etapas })) { ok++;
                    // conserva lo que se estaba editando en otras filas
                    filas.forEach(o => { if (o.id !== l.id && this.edicion[o.id]) this.edicion[o.id] = edicionActual[o.id]; });
                } else break;
            }
            if (ok > 1) this.mostrar(true, ['Avance registrado en ' + ok + ' viviendas.']);
        },
        detenida(l) { return l.m2_construccion && l.avance > 0 && l.avance < 100 && l.actualizado && (Date.now() - new Date(l.actualizado.replace(' ', 'T'))) / 864e5 > 21; },

        // ---------- prototipos y trámites
        editarProto(x) {
            this.f = x ? Object.fromEntries(Object.entries(x).map(([k, v]) => [k, v ?? ''])) : { nombre: '', color: '#2563eb', m2_construccion: '', m2_terreno_min: '', recamaras: 3, banos: 2,
                niveles: 2, estacionamientos: 2, costo_m2: '', dias_obra: 150, precio_base: '', descripcion: '' };
            ['presupuesto', 'lotes', 'vendidos', 'proyecto_id'].forEach(k => delete this.f[k]);
            this.modal = 'prototipo';
        },
        async eliminarProto(x) { if (confirm('¿Eliminar el prototipo ' + x.nombre + '?')) await this.enviar('/prototipos/' + x.id, 'DELETE'); },
        editarTramite(x) {
            this.f = x ? Object.fromEntries(Object.entries(x).map(([k, v]) => [k, v === null ? '' : (k === 'responsable_id' ? String(v) : v)]))
                : { nombre: '', grupo: 'licencias', estatus: 'pendiente', dependencia: '', folio_oficio: '', fecha_solicitud: '', fecha_limite: '', fecha_resolucion: '',
                    vigencia_hasta: '', costo: '', responsable_id: '', notas: '' };
            ['archivo', 'vencido', 'por_vencer', 'vigencia_vence', 'responsable', 'clave'].forEach(k => delete this.f[k]);
            this.modal = 'tramite';
        },
        tramitesOk() { return this.p.tramites.filter(t => ['aprobado', 'no_aplica'].includes(t.estatus)).length; },
        async subirTramite(t, ev) {
            const file = ev.target.files[0]; if (!file) return;
            const fd = new FormData(); fd.append('archivo', file);
            this.ocupado = true;
            const r = await pedir(this.cat.urls.base + '/tramites/' + t.id + '/archivo', 'POST', fd, true);
            this.ocupado = false; ev.target.value = '';
            if (r.ok) { this.cargar(r.data); this.mostrar(true, [r.data.message]); }
            else this.mostrar(false, r.data.errors ? Object.values(r.data.errors).flat() : [r.data.message || 'No se pudo subir.']);
        },

        // ---------- costos
        costosFiltrados() {
            const b = this.buscaCosto.toLowerCase();
            return this.p.costos.filter(c => (!this.filtroCapa || this.clasif[c.tabla + c.id].destino === this.filtroCapa)
                && (!b || (c.concepto + ' ' + (c.proveedor || '')).toLowerCase().includes(b)));
        },
        cambiado(c) { const x = this.clasif[c.tabla + c.id]; return x.destino !== c.destino || x.inmueble_id !== (c.inmueble_id ? String(c.inmueble_id) : ''); },
        cambiosCostos() { return this.p.costos.filter(c => this.cambiado(c)); },
        aplicarDestino(d) { this.selCostos.forEach(k => { if (this.clasif[k]) this.clasif[k].destino = d; }); this.selCostos = []; },
        async guardarCostos() {
            await this.enviar('/costos', 'PUT', { costos: this.cambiosCostos().map(c => ({ tabla: c.tabla, id: c.id, destino: this.clasif[c.tabla + c.id].destino,
                inmueble_id: this.clasif[c.tabla + c.id].inmueble_id ? +this.clasif[c.tabla + c.id].inmueble_id : null })) });
        },
        baseCapa(k) {
            return { terreno: 'Se reparte por m² de terreno', urbanizacion: 'Se reparte por m² de terreno', vivienda: 'Entre las casas por m² × avance de obra',
                sin_clasificar: this.r.sin_clasificar ? this.r.sin_clasificar + ' renglón(es) por clasificar' : 'Reparto general' }[k];
        },
        desvio(l) { const ppto = (l.costo.presupuesto || 0) * l.avance / 100; return ppto > 0 ? ((l.costo.capas.vivienda || 0) - ppto) / ppto * 100 : 0; },
        sumaLotes(fn) { return this.p.lotes.reduce((s, l) => s + fn(l), 0); },

        // ---------- terreno
        async guardarTerreno() { await this.enviar('', 'PUT', this.limpio(this.t)); },
        areas() {
            const tot = +this.t.superficie_total || 0; if (!tot) return [];
            const a = [['Vendible', this.t.superficie_vendible, '#16a34a'], ['Vialidades', this.t.area_vialidades, '#6b7280'], ['Donación', this.t.area_donacion, '#2563eb'], ['Áreas verdes', this.t.area_verde, '#84cc16']]
                .map(([nombre, m2, color]) => ({ nombre, m2: +m2 || 0, color, pct: (+m2 || 0) / tot * 100 }));
            const resto = tot - a.reduce((s, x) => s + x.m2, 0);
            if (resto > 0.5) a.push({ nombre: 'Sin asignar', m2: resto, color: '#e5e7eb', pct: resto / tot * 100 });
            return a;
        },

        // ---------- formato
        dinero(v) { return fmt.format(+v || 0); },
        corto(v) { v = +v || 0; const s = v < 0 ? '-' : ''; v = Math.abs(v); return s + (v >= 1e6 ? '$' + (v / 1e6).toFixed(2) + ' M' : v >= 1e3 ? '$' + Math.round(v / 1e3) + ' mil' : fmt.format(v)); },
        num(v) { return (+v || 0).toLocaleString('es-MX', { maximumFractionDigits: 2 }); },
        fecha(v) { if (!v) return '—'; const [y, m, d] = String(v).slice(0, 10).split('-'); return d + '/' + m + '/' + y; },
        mesNombre(ym) { const [y, m] = ym.split('-'); return ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'][+m - 1] + ' ' + y; },
        maxAbs() { return Math.max(1, ...this.r.absorcion.map(m => m.ventas)); },
    };
}
</script>
@endsection
