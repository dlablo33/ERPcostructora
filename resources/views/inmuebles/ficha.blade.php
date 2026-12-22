@extends('layouts.navigation')
@section('title', $inmueble ? 'Inmueble ' . $inmueble->clave : 'Nuevo inmueble')

@section('content')
<style>[x-cloak]{display:none!important}</style>
<div class="min-h-screen bg-gray-50 text-gray-800 pt-2"
     x-data="fichaInmueble(@js($datos), @js($costeo), @js($costos), @js($archivos), @js($historial), @js($catalogos), @js($proyectos), @js($modelo3d ?? null), @js($plano3d ?? null))">
    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-5">
        <div class="flex flex-col md:flex-row md:items-end md:justify-between gap-3">
            <div>
                <a href="{{ route('inmuebles.index') }}" class="text-sm text-blue-700 hover:underline"><i class="fas fa-arrow-left mr-1"></i> Inmuebles</a>
                <h1 class="text-2xl font-bold text-gray-900 mt-1">
                    @if($inmueble) {{ $inmueble->nombre ?: $inmueble->clave }} @else Nuevo inmueble @endif
                </h1>
                @if($inmueble)
                <div class="text-sm text-gray-500 mt-1 flex flex-wrap items-center gap-2">
                    <span>{{ $inmueble->clave }}</span>
                    <span class="text-xs px-2 py-0.5 rounded-full text-white" :style="'background:' + cat.estatus[d.estatus].color" x-text="cat.estatus[d.estatus].nombre"></span>
                    @if($inmueble->proyecto)<a href="{{ route('proyectos.edit', $inmueble->proyecto_id) }}" class="text-blue-700 hover:underline">{{ $inmueble->proyecto->codigo }} · {{ $inmueble->proyecto->nombre }}</a>@endif
                    @if($inmueble->remate)<a href="{{ route('remates.show', $inmueble->remate->id) }}" class="text-amber-700 hover:underline"><i class="fas fa-gavel"></i> Remate {{ $inmueble->remate->folio }}</a>@endif
                    @if($inmueble->proyecto?->modalidad === 'desarrollo_propio')<a href="{{ route('desarrollos.show', $inmueble->proyecto_id) }}#plano" class="text-green-700 hover:underline"><i class="fas fa-city"></i> Plano del desarrollo</a>@endif
                    @if($inmueble->m2_construccion > 0 && $inmueble->proyecto?->modalidad === 'desarrollo_propio')
                        @php
                            $av = \App\Services\Desarrollos\Obra::avances([$inmueble->id])[$inmueble->id];
                            $avTitulo = collect(\App\Services\Desarrollos\Obra::ETAPAS)->map(fn ($e, $k) => $e['nombre'] . ' ' . $av['etapas'][$k] . '%')->implode(' · ');
                        @endphp
                        <a href="{{ route('desarrollos.show', $inmueble->proyecto_id) }}#obra" class="text-xs px-2 py-0.5 rounded-full {{ $av['total'] >= 100 ? 'bg-green-100 text-green-800' : 'bg-amber-100 text-amber-800' }}" title="{{ $avTitulo }}">
                            <i class="fas fa-hard-hat"></i> {{ $inmueble->prototipo }} · obra {{ rtrim(rtrim(number_format($av['total'], 1), '0'), '.') }}%</a>
                    @endif
                </div>
                @endif
            </div>
            <div class="flex gap-2">
                @if($inmueble)
                <button @click="eliminar()" class="px-3 py-2 text-sm rounded-lg bg-white border border-red-300 text-red-700 hover:bg-red-50"><i class="fas fa-trash-alt mr-1"></i> Eliminar</button>
                @endif
                <button @click="guardar()" :disabled="guardando" class="px-4 py-2 text-sm rounded-lg bg-[#083CAE] text-white font-semibold hover:bg-blue-800 disabled:opacity-60">
                    <i class="fas" :class="guardando ? 'fa-spinner fa-spin' : 'fa-save'"></i> {{ $inmueble ? 'Guardar cambios' : 'Registrar inmueble' }}
                </button>
            </div>
        </div>

        <div x-show="errores.length" x-cloak class="p-4 rounded-lg bg-red-50 border border-red-200 text-sm text-red-800">
            <b><i class="fas fa-exclamation-circle"></i> Revisa estos datos:</b>
            <ul class="list-disc ml-5 mt-1"><template x-for="e in errores"><li x-text="e"></li></template></ul>
        </div>

        <div class="grid lg:grid-cols-3 gap-5">
            {{-- Datos --}}
            <div class="lg:col-span-2 space-y-5">
                <section class="bg-white rounded-xl border border-gray-200 p-5">
                    <h2 class="font-semibold text-[#083CAE] mb-3"><i class="fas fa-id-card mr-1"></i> Identificación</h2>
                    <div class="grid sm:grid-cols-3 gap-3 text-sm">
                        <label class="sm:col-span-2 text-xs text-gray-500">Proyecto (desarrollo o remodelación)
                            <select x-model="d.proyecto_id" @change="sugerirOrigen()" class="mt-1 w-full border border-gray-300 rounded-lg px-2 py-2 text-sm">
                                <option value="">Sin proyecto</option>
                                <template x-for="p in proyectos" :key="p.id"><option :value="p.id" x-text="p.nombre + (p.modalidad_nombre ? ' (' + p.modalidad_nombre + ')' : '')" :selected="String(p.id) === String(d.proyecto_id)"></option></template>
                            </select>
                            <span class="text-[11px] text-gray-400">Su obra (compras, contratistas, costos) se reparte entre los inmuebles del proyecto.</span>
                        </label>
                        <label class="text-xs text-gray-500">Clave
                            <input x-model="d.clave" class="mt-1 w-full border border-gray-300 rounded-lg px-2 py-2 text-sm" placeholder="Automática">
                        </label>
                        <label class="sm:col-span-2 text-xs text-gray-500">Nombre o referencia
                            <input x-model="d.nombre" class="mt-1 w-full border border-gray-300 rounded-lg px-2 py-2 text-sm" placeholder="Ej: Casa Cumbres 3er sector">
                        </label>
                        <label class="text-xs text-gray-500">Tipo *
                            <select x-model="d.tipo" class="mt-1 w-full border border-gray-300 rounded-lg px-2 py-2 text-sm">
                                <template x-for="(t, k) in cat.tipos" :key="k"><option :value="k" x-text="t" :selected="k === d.tipo"></option></template>
                            </select>
                        </label>
                        <label class="text-xs text-gray-500">Origen *
                            <select x-model="d.origen" class="mt-1 w-full border border-gray-300 rounded-lg px-2 py-2 text-sm">
                                <template x-for="(t, k) in cat.origenes" :key="k"><option :value="k" x-text="t" :selected="k === d.origen"></option></template>
                            </select>
                        </label>
                        <label class="text-xs text-gray-500">Manzana<input x-model="d.manzana" class="mt-1 w-full border border-gray-300 rounded-lg px-2 py-2 text-sm"></label>
                        <label class="text-xs text-gray-500">Lote<input x-model="d.lote" class="mt-1 w-full border border-gray-300 rounded-lg px-2 py-2 text-sm"></label>
                        <label class="text-xs text-gray-500">Prototipo / modelo<input x-model="d.prototipo" class="mt-1 w-full border border-gray-300 rounded-lg px-2 py-2 text-sm"></label>
                        <label class="text-xs text-gray-500">Responsable
                            <select x-model="d.responsable_id" class="mt-1 w-full border border-gray-300 rounded-lg px-2 py-2 text-sm">
                                <option value="">—</option>
                                @foreach($usuarios as $u)<option value="{{ $u->id }}">{{ $u->name }}</option>@endforeach
                            </select>
                        </label>
                        @unless($inmueble)
                        <label class="text-xs text-gray-500">Estatus inicial
                            <select x-model="d.estatus" class="mt-1 w-full border border-gray-300 rounded-lg px-2 py-2 text-sm">
                                <template x-for="(e, k) in cat.estatus" :key="k"><option :value="k" x-text="e.nombre" x-show="!e.vende && permitido(k)" :selected="k === d.estatus"></option></template>
                            </select>
                        </label>
                        @endunless
                    </div>
                </section>

                <section class="bg-white rounded-xl border border-gray-200 p-5">
                    <h2 class="font-semibold text-[#083CAE] mb-3"><i class="fas fa-map-marker-alt mr-1"></i> Ubicación</h2>
                    <div class="grid sm:grid-cols-4 gap-3">
                        <label class="sm:col-span-2 text-xs text-gray-500">Calle<input x-model="d.calle" class="mt-1 w-full border border-gray-300 rounded-lg px-2 py-2 text-sm"></label>
                        <label class="text-xs text-gray-500">Núm. ext.<input x-model="d.num_exterior" class="mt-1 w-full border border-gray-300 rounded-lg px-2 py-2 text-sm"></label>
                        <label class="text-xs text-gray-500">Núm. int.<input x-model="d.num_interior" class="mt-1 w-full border border-gray-300 rounded-lg px-2 py-2 text-sm"></label>
                        <label class="sm:col-span-2 text-xs text-gray-500">Colonia<input x-model="d.colonia" class="mt-1 w-full border border-gray-300 rounded-lg px-2 py-2 text-sm"></label>
                        <label class="text-xs text-gray-500">Municipio<input x-model="d.municipio" class="mt-1 w-full border border-gray-300 rounded-lg px-2 py-2 text-sm"></label>
                        <label class="text-xs text-gray-500">Estado<input x-model="d.estado" class="mt-1 w-full border border-gray-300 rounded-lg px-2 py-2 text-sm"></label>
                        <label class="text-xs text-gray-500">C.P.<input x-model="d.codigo_postal" class="mt-1 w-full border border-gray-300 rounded-lg px-2 py-2 text-sm"></label>
                    </div>
                </section>

                <section class="bg-white rounded-xl border border-gray-200 p-5">
                    <h2 class="font-semibold text-[#083CAE] mb-3"><i class="fas fa-ruler-combined mr-1"></i> Características</h2>
                    <div class="grid grid-cols-2 sm:grid-cols-6 gap-3">
                        <label class="text-xs text-gray-500">m² terreno<input type="number" step="0.01" x-model="d.m2_terreno" class="mt-1 w-full border border-gray-300 rounded-lg px-2 py-2 text-sm"></label>
                        <label class="text-xs text-gray-500">m² construcción<input type="number" step="0.01" x-model="d.m2_construccion" class="mt-1 w-full border border-gray-300 rounded-lg px-2 py-2 text-sm"></label>
                        <label class="text-xs text-gray-500">Recámaras<input type="number" x-model="d.recamaras" class="mt-1 w-full border border-gray-300 rounded-lg px-2 py-2 text-sm"></label>
                        <label class="text-xs text-gray-500">Baños<input type="number" step="0.5" x-model="d.banos" class="mt-1 w-full border border-gray-300 rounded-lg px-2 py-2 text-sm"></label>
                        <label class="text-xs text-gray-500">Estacionam.<input type="number" x-model="d.estacionamientos" class="mt-1 w-full border border-gray-300 rounded-lg px-2 py-2 text-sm"></label>
                        <label class="text-xs text-gray-500">Niveles<input type="number" x-model="d.niveles" class="mt-1 w-full border border-gray-300 rounded-lg px-2 py-2 text-sm"></label>
                        <label class="col-span-2 sm:col-span-6 text-xs text-gray-500">Descripción
                            <textarea x-model="d.descripcion" rows="2" class="mt-1 w-full border border-gray-300 rounded-lg px-2 py-2 text-sm"></textarea>
                        </label>
                    </div>
                </section>

                <section class="bg-white rounded-xl border border-gray-200 p-5">
                    <h2 class="font-semibold text-[#083CAE] mb-3"><i class="fas fa-dollar-sign mr-1"></i> Adquisición y precio</h2>
                    <div class="grid sm:grid-cols-3 gap-3">
                        <label class="text-xs text-gray-500">Costo de adquisición<input type="number" step="0.01" x-model="d.costo_adquisicion" class="mt-1 w-full border border-gray-300 rounded-lg px-2 py-2 text-sm"></label>
                        <label class="text-xs text-gray-500">Fecha de adquisición<input type="date" x-model="d.fecha_adquisicion" class="mt-1 w-full border border-gray-300 rounded-lg px-2 py-2 text-sm"></label>
                        <label class="text-xs text-gray-500">Valor de avalúo<input type="number" step="0.01" x-model="d.valor_avaluo" class="mt-1 w-full border border-gray-300 rounded-lg px-2 py-2 text-sm"></label>
                        <label class="text-xs text-gray-500">Precio de lista<input type="number" step="0.01" x-model="d.precio_lista" class="mt-1 w-full border border-gray-300 rounded-lg px-2 py-2 text-sm"></label>
                        <label class="text-xs text-gray-500">Precio de venta (cierre)<input type="number" step="0.01" x-model="d.precio_venta" class="mt-1 w-full border border-gray-300 rounded-lg px-2 py-2 text-sm"></label>
                        <label class="text-xs text-gray-500">Fecha de avalúo<input type="date" x-model="d.fecha_avaluo" class="mt-1 w-full border border-gray-300 rounded-lg px-2 py-2 text-sm"></label>
                        <label class="sm:col-span-3 text-xs text-gray-500">Notas internas
                            <textarea x-model="d.notas" rows="2" class="mt-1 w-full border border-gray-300 rounded-lg px-2 py-2 text-sm"></textarea>
                        </label>
                    </div>
                </section>

                <section class="bg-white rounded-xl border border-gray-200 p-5" x-show="cat.rentas || d.destino !== 'venta'" x-cloak>
                    <h2 class="font-semibold text-[#0f766e] mb-3"><i class="fas fa-key mr-1"></i> Renta</h2>
                    <div class="grid sm:grid-cols-3 gap-3">
                        <label class="text-xs text-gray-500">Destino
                            <select x-model="d.destino" class="mt-1 w-full border border-gray-300 rounded-lg px-2 py-2 text-sm">
                                <template x-for="(t, k) in cat.destinos" :key="k"><option :value="k" x-text="t" :selected="k === d.destino"></option></template>
                            </select>
                        </label>
                        <label class="text-xs text-gray-500" x-show="d.destino !== 'venta'">Uso para el arrendamiento
                            <select x-model="d.uso_renta" class="mt-1 w-full border border-gray-300 rounded-lg px-2 py-2 text-sm">
                                <option value="" x-text="'Según el tipo (' + usoSugerido() + ')'"></option>
                                <template x-for="(u, k) in cat.usosRenta" :key="k"><option :value="k" x-text="u.nombre" :selected="k === d.uso_renta"></option></template>
                            </select>
                        </label>
                        <label class="text-xs text-gray-500" x-show="d.destino !== 'venta'">Renta mensual de lista
                            <input type="number" step="0.01" min="0" x-model="d.renta_lista" class="mt-1 w-full border border-gray-300 rounded-lg px-2 py-2 text-sm">
                        </label>
                        <label class="text-xs text-gray-500" x-show="d.destino !== 'venta'">Cuenta predial <span class="text-gray-400">(va en el CFDI de la renta)</span>
                            <input type="text" maxlength="150" x-model="d.cuenta_predial" class="mt-1 w-full border border-gray-300 rounded-lg px-2 py-2 text-sm">
                        </label>
                    </div>
                    <p class="text-xs text-gray-500 mt-3" x-show="d.destino !== 'venta'">
                        <span x-text="cat.usosRenta[d.uso_renta || usoSugerido()]?.iva ? 'La renta causa IVA 16 %.' : 'Casa habitación: la renta está exenta de IVA.'"></span>
                        <template x-if="rendimiento() !== null"><span> Rendimiento bruto anual sobre el costo acumulado: <b x-text="rendimiento() + ' %'"></b>.</span></template>
                    </p>
                </section>

                @if($inmueble)
                {{-- Costos propios / archivos / historial --}}
                <section class="bg-white rounded-xl border border-gray-200">
                    <div class="flex border-b text-sm">
                        <template x-for="t in [['costos','Costos propios'],['archivos','Fotos y archivos'],['vista3d','Vista 3D'],['historial','Historial']]" :key="t[0]">
                            <button @click="tab = t[0]; if (t[0] === 'vista3d') $nextTick(() => abrir3d())" class="px-4 py-3 -mb-px border-b-2" :class="tab === t[0] ? 'border-[#083CAE] text-[#083CAE] font-semibold' : 'border-transparent text-gray-500'"
                                    x-text="t[1] + (t[0] === 'costos' ? ' (' + costos.length + ')' : t[0] === 'archivos' ? ' (' + archivos.length + ')' : '')"></button>
                        </template>
                    </div>

                    <div x-show="tab === 'costos'" class="p-5 space-y-3">
                        <p class="text-xs text-gray-500">Gastos que son de este inmueble y no pasan por compras del proyecto: notaría, ISAI, adeudos de predial o agua, cerrajería, vigilancia, comisiones…</p>
                        <div class="grid sm:grid-cols-6 gap-2 items-end">
                            <label class="sm:col-span-2 text-xs text-gray-500">Categoría
                                <select x-model="nc.categoria" class="mt-1 w-full border border-gray-300 rounded-lg px-2 py-2 text-sm">
                                    <template x-for="(c, k) in cat.categorias" :key="k"><option :value="k" x-text="c"></option></template>
                                </select>
                            </label>
                            <label class="sm:col-span-2 text-xs text-gray-500">Concepto<input x-model="nc.concepto" class="mt-1 w-full border border-gray-300 rounded-lg px-2 py-2 text-sm"></label>
                            <label class="text-xs text-gray-500">Monto<input type="number" step="0.01" x-model="nc.monto" class="mt-1 w-full border border-gray-300 rounded-lg px-2 py-2 text-sm"></label>
                            <label class="text-xs text-gray-500">Fecha<input type="date" x-model="nc.fecha" class="mt-1 w-full border border-gray-300 rounded-lg px-2 py-2 text-sm"></label>
                            <label class="sm:col-span-5 text-xs text-gray-500">Referencia (factura, recibo)<input x-model="nc.referencia" class="mt-1 w-full border border-gray-300 rounded-lg px-2 py-2 text-sm"></label>
                            <button @click="agregarCosto()" class="px-3 py-2 text-sm rounded-lg bg-[#083CAE] text-white"><i class="fas fa-plus"></i> Agregar</button>
                        </div>
                        <table class="w-full text-sm" x-show="costos.length">
                            <thead class="text-xs text-gray-500 border-b"><tr><th class="text-left py-2">Fecha</th><th class="text-left">Categoría</th><th class="text-left">Concepto</th><th class="text-right">Monto</th><th></th></tr></thead>
                            <tbody>
                                <template x-for="c in costos" :key="c.id">
                                    <tr class="border-b border-gray-100">
                                        <td class="py-2" x-text="fecha(c.fecha)"></td>
                                        <td x-text="cat.categorias[c.categoria]"></td>
                                        <td><span x-text="c.concepto"></span> <span class="text-xs text-gray-400" x-text="c.referencia || ''"></span></td>
                                        <td class="text-right" x-text="dinero(c.monto)"></td>
                                        <td class="text-right"><button @click="quitarCosto(c)" class="text-red-600 px-2" title="Eliminar"><i class="fas fa-trash-alt"></i></button></td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>

                    <div x-show="tab === 'archivos'" x-cloak class="p-5 space-y-4">
                        <div class="flex flex-wrap gap-2 items-end">
                            <label class="text-xs text-gray-500">Tipo
                                <select x-model="tipoArchivo" class="mt-1 border border-gray-300 rounded-lg px-2 py-2 text-sm">
                                    <template x-for="(t, k) in cat.tiposArchivo" :key="k"><option :value="k" x-text="t"></option></template>
                                </select>
                            </label>
                            <label class="px-3 py-2 text-sm rounded-lg bg-[#083CAE] text-white cursor-pointer">
                                <i class="fas" :class="subiendo ? 'fa-spinner fa-spin' : 'fa-upload'"></i> Subir archivos
                                <input type="file" multiple class="hidden" @change="subir($event)" accept=".jpg,.jpeg,.png,.webp,.pdf,.doc,.docx,.xls,.xlsx,.dwg,.dxf,.zip">
                            </label>
                            <span class="text-xs text-gray-400">Máximo 20 MB por archivo.</span>
                        </div>
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3" x-show="archivos.some(a => a.imagen)">
                            <template x-for="a in archivos.filter(a => a.imagen)" :key="a.id">
                                <div class="relative group rounded-lg overflow-hidden border border-gray-200">
                                    <a :href="a.url" target="_blank"><img :src="a.url" class="w-full h-32 object-cover" loading="lazy"></a>
                                    <button @click="quitarArchivo(a)" class="absolute top-1 right-1 bg-white/90 text-red-600 rounded px-1.5 py-0.5 text-xs opacity-0 group-hover:opacity-100"><i class="fas fa-trash-alt"></i></button>
                                    <div class="text-[11px] px-2 py-1 bg-white truncate" x-text="cat.tiposArchivo[a.tipo] + ' · ' + a.nombre"></div>
                                </div>
                            </template>
                        </div>
                        <ul class="divide-y text-sm" x-show="archivos.some(a => !a.imagen)">
                            <template x-for="a in archivos.filter(a => !a.imagen)" :key="a.id">
                                <li class="py-2 flex justify-between items-center">
                                    <a :href="a.descargar" class="text-blue-700 hover:underline"><i class="fas fa-file mr-1"></i> <span x-text="a.nombre"></span></a>
                                    <span class="text-xs text-gray-500"><span x-text="cat.tiposArchivo[a.tipo]"></span> · <span x-text="bytes(a.tamano)"></span>
                                        <button @click="quitarArchivo(a)" class="text-red-600 ml-2"><i class="fas fa-trash-alt"></i></button></span>
                                </li>
                            </template>
                        </ul>
                        <p x-show="!archivos.length" class="text-sm text-gray-400">Sin archivos. Sube fotos del inmueble, escritura, avalúo o documentos legales.</p>
                    </div>

                    <div x-show="tab === 'vista3d'" x-cloak class="p-5 space-y-3">
                        <div x-show="!v3.editando" class="flex flex-wrap items-center gap-2 text-sm">
                            <div class="inline-flex rounded-lg border border-gray-300 overflow-hidden">
                                <button @click="modo3d('exterior')" class="px-3 py-1.5" :class="v3.modo === 'exterior' ? 'bg-[#083CAE] text-white' : 'bg-white text-gray-700'"><i class="fas fa-home mr-1"></i> Exterior</button>
                                <button @click="modo3d('interior')" class="px-3 py-1.5 border-l border-gray-300" :class="v3.modo === 'interior' ? 'bg-[#083CAE] text-white' : 'bg-white text-gray-700'"><i class="fas fa-th-large mr-1"></i> Por dentro</button>
                            </div>
                            <select x-show="v3.modo === 'interior' && v3.niveles.length > 1" x-model="v3.nivel" @change="modo3d('interior')" class="border border-gray-300 rounded-lg px-2 py-1.5 text-sm">
                                <template x-for="(n, i) in v3.niveles" :key="i"><option :value="i" x-text="n"></option></template>
                            </select>
                            <select x-show="modelo3d" x-model="v3.fuente" @change="abrir3d(true)" class="border border-gray-300 rounded-lg px-2 py-1.5 text-sm">
                                <option value="modelo">Modelo del prototipo</option><option value="plano">Plano tipo (generado)</option>
                            </select>
                            <button @click="abrir3d(true)" class="px-3 py-1.5 rounded-lg border border-gray-300 bg-white text-gray-700" title="Vuelve a generar con los datos capturados en la ficha (aunque no estén guardados)"><i class="fas fa-sync-alt mr-1"></i> Regenerar</button>
                            <button x-show="v3.fuente !== 'modelo' || !modelo3d" @click="editar3d(true)" :disabled="!v3.niveles.length" class="px-3 py-1.5 rounded-lg border border-[#083CAE] text-[#083CAE] bg-white disabled:opacity-40"><i class="fas fa-pencil-ruler mr-1"></i> Editar distribución</button>
                            <span x-show="plano3d?.origen" class="text-xs px-2 py-1 rounded bg-blue-50 text-blue-700" x-text="plano3d?.origen === 'inmueble' ? 'Distribución propia de este inmueble' : 'Distribución del prototipo ' + (plano3d?.prototipo || '')"></span>
                            <span class="text-xs text-gray-400 ml-auto">Arrastra para girar · rueda para acercar · clic derecho para mover</span>
                        </div>
                        <div x-show="v3.editando" x-cloak class="flex flex-wrap items-center gap-2 text-sm bg-blue-50 border border-blue-200 rounded-lg px-3 py-2">
                            <span class="font-semibold text-blue-800"><i class="fas fa-pencil-ruler mr-1"></i> Editando distribución</span>
                            <select x-show="v3.niveles.length > 1" x-model="v3.nivelEd" @change="visor3dNivel()" class="border border-gray-300 rounded-lg px-2 py-1.5 text-sm">
                                <template x-for="(n, i) in v3.niveles" :key="i"><option :value="i" x-text="n"></option></template>
                            </select>
                            <span class="text-xs text-blue-700">Arrastra las barras azules para mover paredes · clic en un cuarto para elegirlo</span>
                            <div class="ml-auto flex items-center gap-2">
                                <select x-model="v3.alcance" class="border border-gray-300 rounded-lg px-2 py-1.5 text-sm">
                                    <option value="inmueble">Solo este inmueble</option>
                                    <option value="prototipo" x-show="d.prototipo_id" x-text="'Todo el prototipo' + (plano3d?.prototipo ? ' ' + plano3d.prototipo : '')"></option>
                                </select>
                                <button @click="guardar3d()" :disabled="v3.guardando" class="px-3 py-1.5 rounded-lg bg-[#083CAE] text-white disabled:opacity-50"><i class="fas fa-save mr-1"></i> Guardar</button>
                                <button x-show="plano3d?.origen" @click="restablecer3d()" :disabled="v3.guardando" class="px-3 py-1.5 rounded-lg border border-gray-300 bg-white text-gray-700" title="Quita la distribución guardada y vuelve al plano tipo (o al del prototipo)"><i class="fas fa-undo mr-1"></i> Restablecer</button>
                                <button @click="editar3d(false, true)" class="px-3 py-1.5 rounded-lg border border-gray-300 bg-white text-gray-700">Cancelar</button>
                            </div>
                        </div>
                        <div x-ref="visor3d" class="relative w-full h-[480px] rounded-lg overflow-hidden bg-slate-100 border border-gray-200">
                            <div x-show="v3.cargando" class="absolute inset-0 flex items-center justify-center text-gray-400 text-sm"><i class="fas fa-spinner fa-spin mr-2"></i> Generando vista 3D…</div>
                            <div x-show="v3.editando && v3.cuarto" x-cloak class="absolute top-3 right-3 w-64 bg-white/95 rounded-lg shadow-lg border border-gray-200 p-3 text-sm space-y-2 z-10">
                                <div class="flex items-center justify-between">
                                    <span class="font-semibold text-gray-800">Cuarto</span>
                                    <span class="text-xs text-gray-500" x-text="v3.cuarto ? v3.cuarto.ancho + ' × ' + v3.cuarto.fondo + ' m · ' + v3.cuarto.m2 + ' m²' : ''"></span>
                                </div>
                                <input type="text" maxlength="40" :value="v3.cuarto?.nombre" @change="operar3d('renombrar', { nombre: $event.target.value })" class="w-full border border-gray-300 rounded px-2 py-1">
                                <select :value="v3.cuarto?.tipo" @change="operar3d('tipo', { tipo: $event.target.value })" class="w-full border border-gray-300 rounded px-2 py-1">
                                    <template x-for="(t, k) in v3.tipos" :key="k"><option :value="k" x-text="t" :selected="v3.cuarto?.tipo === k"></option></template>
                                </select>
                                <div class="grid grid-cols-2 gap-1.5 text-xs">
                                    <button @click="operar3d('dividir')" class="px-2 py-1.5 rounded border border-gray-300 hover:bg-gray-50" title="Pone una pared a la mitad, de frente a fondo"><i class="fas fa-columns mr-1"></i> Dividir</button>
                                    <button @click="operar3d('dividirFondo')" class="px-2 py-1.5 rounded border border-gray-300 hover:bg-gray-50" title="Parte la franja completa a lo largo"><i class="fas fa-grip-lines mr-1"></i> Partir franja</button>
                                    <button @click="operar3d('unir')" class="col-span-2 px-2 py-1.5 rounded border border-gray-300 hover:bg-gray-50" title="Quita la pared con el cuarto vecino"><i class="fas fa-object-group mr-1"></i> Unir con el vecino</button>
                                </div>
                            </div>
                            <div x-show="v3.aviso" x-cloak class="absolute bottom-3 left-3 bg-amber-50 border border-amber-300 text-amber-800 text-xs rounded px-2 py-1 z-10" x-text="v3.aviso"></div>
                        </div>
                        <p x-show="v3.error" class="text-sm text-red-700" x-text="v3.error"></p>
                        <div x-show="v3.resumen" class="text-xs text-gray-500 space-y-1">
                            <p x-text="v3.resumen"></p>
                            <template x-for="s in v3.supuestos"><p class="text-amber-700"><i class="fas fa-info-circle mr-1"></i><span x-text="s"></span></p></template>
                            <p x-show="v3.fuente !== 'modelo' || !modelo3d">Vista aproximada generada con los m², niveles, recámaras y baños de la ficha; no es el plano arquitectónico. El contorno del lote toma el color del estatus.</p>
                            <p x-show="v3.fuente === 'modelo' && modelo3d">Modelo 3D cargado en el prototipo. “Por dentro” lo corta a 1.3 m sobre el piso del nivel elegido. El contorno del lote toma el color del estatus.</p>
                        </div>
                    </div>

                    <div x-show="tab === 'historial'" x-cloak class="p-5">
                        <ul class="space-y-3 text-sm">
                            <template x-for="h in historial">
                                <li class="border-l-2 border-gray-200 pl-3">
                                    <div class="text-xs text-gray-400"><span x-text="h.fecha"></span> · <span x-text="h.usuario"></span></div>
                                    <div x-show="h.a && h.de !== h.a">
                                        <span x-text="h.de ? (cat.estatus[h.de]?.nombre || h.de) + ' → ' : ''"></span><b x-text="cat.estatus[h.a]?.nombre || h.a"></b>
                                    </div>
                                    <div class="text-gray-600" x-text="h.comentario"></div>
                                </li>
                            </template>
                        </ul>
                    </div>
                </section>
                @endif
            </div>

            {{-- Panel lateral --}}
            <aside class="space-y-5">
                @if($inmueble)
                <section class="bg-white rounded-xl border border-gray-200 p-5 space-y-3">
                    <h2 class="font-semibold text-gray-800"><i class="fas fa-flag mr-1"></i> Estatus</h2>
                    @php $ventaActiva = \App\Models\VentaInmueble::where('inmueble_id', $inmueble->id)->whereIn('estatus', \App\Services\Ventas\Operacion::activas())->first(); @endphp
                    @if($ventaActiva)
                    <div class="p-3 rounded-lg bg-blue-50 text-sm">
                        <a href="{{ route('inmobiliaria.ventas.show', $ventaActiva->id) }}" class="font-semibold text-[#083CAE] hover:underline"><i class="fas fa-file-signature mr-1"></i> Venta {{ $ventaActiva->folio }}</a>
                        · {{ \App\Models\VentaInmueble::ESTATUS[$ventaActiva->estatus]['nombre'] }} · {{ $ventaActiva->comprador?->nombre }}
                        <div class="text-xs text-gray-500 mt-1">El estatus del inmueble lo lleva la venta: avánzala o cancélala desde allá.</div>
                    </div>
                    @elseif(in_array($inmueble->estatus, \App\Services\Ventas\Operacion::APARTABLE, true) && $inmueble->seVende())
                    <a href="{{ route('inmobiliaria.ventas.create', ['inmueble' => $inmueble->id]) }}" class="block text-center px-3 py-2 text-sm rounded-lg bg-green-700 text-white hover:bg-green-800"><i class="fas fa-handshake mr-1"></i> Apartar / vender</a>
                    @endif
                    @php $rentaActiva = \App\Models\Arrendamiento::with('inquilino:id,nombre')->where('inmueble_id', $inmueble->id)->whereIn('estatus', \App\Models\Arrendamiento::activos())->first(); @endphp
                    @if($rentaActiva)
                    <div class="p-3 rounded-lg bg-teal-50 text-sm">
                        <a href="{{ route('inmobiliaria.rentas.show', $rentaActiva->id) }}" class="font-semibold text-[#0f766e] hover:underline"><i class="fas fa-key mr-1"></i> Contrato {{ $rentaActiva->folio }}</a>
                        · {{ \App\Models\Arrendamiento::ESTATUS[$rentaActiva->estatus]['nombre'] }} · {{ $rentaActiva->inquilino?->nombre }}
                        @if($rentaActiva->estatus === 'vigente')<div class="text-xs text-gray-500 mt-1">El estatus del inmueble lo lleva el contrato: termínalo desde Rentas.</div>@endif
                    </div>
                    @elseif(!$ventaActiva && $inmueble->seRenta() && in_array($inmueble->estatus, \App\Services\Rentas\Contrato::RENTABLE, true))
                    <a href="{{ route('inmobiliaria.rentas.create', ['inmueble' => $inmueble->id]) }}" class="block text-center px-3 py-2 text-sm rounded-lg bg-[#0f766e] text-white hover:opacity-90"><i class="fas fa-key mr-1"></i> Rentar</a>
                    @endif
                    <div class="grid grid-cols-2 gap-1.5" @if($ventaActiva || ($rentaActiva && $rentaActiva->estatus === 'vigente')) style="display:none" @endif>
                        <template x-for="(e, k) in cat.estatus" :key="k">
                            <button @click="ne.estatus = k" x-show="permitido(k) || d.estatus === k" class="text-xs px-2 py-1.5 rounded-lg border text-left"
                                    :style="(ne.estatus === k ? 'background:' + e.color + ';color:white;border-color:' + e.color : '') + (d.estatus === k ? ';outline:2px solid ' + e.color + ';outline-offset:1px' : '')"
                                    x-text="e.nombre"></button>
                        </template>
                    </div>
                    <div x-show="ne.estatus && ne.estatus !== d.estatus" x-cloak class="space-y-2">
                        <label x-show="cat.estatus[ne.estatus]?.vende" class="block text-xs text-gray-500">Precio de venta *
                            <input type="number" step="0.01" x-model="ne.precio_venta" class="mt-1 w-full border border-gray-300 rounded-lg px-2 py-2 text-sm">
                        </label>
                        <textarea x-model="ne.comentario" rows="2" placeholder="Comentario (opcional)" class="w-full border border-gray-300 rounded-lg px-2 py-2 text-sm"></textarea>
                        <button @click="cambiarEstatus()" class="w-full px-3 py-2 text-sm rounded-lg bg-[#083CAE] text-white">
                            Cambiar a <span x-text="cat.estatus[ne.estatus]?.nombre"></span>
                        </button>
                    </div>
                </section>
                @endif

                <section class="bg-white rounded-xl border border-gray-200 p-5 space-y-2 text-sm">
                    <h2 class="font-semibold text-gray-800"><i class="fas fa-calculator mr-1"></i> Costo y utilidad</h2>
                    <template x-if="!costeo"><p class="text-gray-400 text-xs">Se calcula al registrar el inmueble.</p></template>
                    <template x-if="costeo">
                        <div class="space-y-1.5">
                            <div class="flex justify-between"><span class="text-gray-500">Adquisición</span><span x-text="dinero(costeo.adquisicion)"></span></div>
                            <template x-for="(v, k) in costeo.por_categoria" :key="k">
                                <div class="flex justify-between"><span class="text-gray-500" x-text="cat.categorias[k]"></span><span x-text="dinero(v)"></span></div>
                            </template>
                            <div class="flex justify-between"><span class="text-gray-500">Obra asignada</span><span x-text="dinero(costeo.obra)"></span></div>
                            <template x-if="costeo.capas && Object.keys(costeo.capas).some(k => k !== 'sin_clasificar')">
                                <div class="pl-3 border-l-2 border-gray-100 space-y-0.5 text-xs">
                                    <template x-for="(v, k) in costeo.capas" :key="k">
                                        <div class="flex justify-between"><span class="text-gray-500" x-text="({terreno: 'Terreno', urbanizacion: 'Urbanización', vivienda: 'Construcción de vivienda', sin_clasificar: 'Obra sin clasificar'})[k]"></span><span x-text="dinero(v)"></span></div>
                                    </template>
                                    <div class="flex justify-between text-gray-400" x-show="costeo.presupuesto_vivienda"><span x-text="'Presupuesto de vivienda × avance (' + costeo.avance + '%)'"></span><span x-text="dinero(costeo.presupuesto_vivienda * costeo.avance / 100)"></span></div>
                                </div>
                            </template>
                            <div class="text-[11px] text-gray-400" x-show="costeo.obra_detalle">
                                <span x-text="(costeo.factor * 100).toFixed(1) + '% de ' + dinero(costeo.obra_proyecto) + ' del proyecto, por ' + costeo.base_reparto"></span>
                                <span x-show="costeo.obra_detalle" x-text="' (directos ' + dinero(costeo.obra_detalle?.directos) + ', indirectos ' + dinero(costeo.obra_detalle?.indirectos) + ', contratistas ' + dinero(costeo.obra_detalle?.contratistas) + ')'"></span>
                            </div>
                            <div class="flex justify-between border-t pt-2 font-semibold"><span title="Incluye solo lo ya registrado: la obra en proceso se sigue sumando">Costo acumulado a la fecha</span><span x-text="dinero(costeo.total)"></span></div>
                            <div class="flex justify-between text-xs text-gray-500" x-show="costeo.costo_m2"><span>Costo por m² construido</span><span x-text="dinero(costeo.costo_m2)"></span></div>
                            <div class="flex justify-between"><span class="text-gray-500" x-text="d.precio_venta ? 'Precio de venta' : 'Precio de lista'"></span><span x-text="costeo.precio ? dinero(costeo.precio) : '—'"></span></div>
                            <div class="flex justify-between font-semibold" :class="costeo.utilidad < 0 ? 'text-red-600' : 'text-green-700'" x-show="costeo.utilidad !== null">
                                <span>Utilidad</span><span x-text="dinero(costeo.utilidad) + ' (' + costeo.margen + '%)'"></span>
                            </div>
                        </div>
                    </template>
                </section>
            </aside>
        </div>
    </main>
</div>

<script>
function fichaInmueble(datos, costeo, costos, archivos, historial, cat, proyectos, modelo3d, plano3d) {
    const fmt = new Intl.NumberFormat('es-MX', { style: 'currency', currency: 'MXN' });
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
    const pedir = async (url, metodo, cuerpo, esForm = false) => {
        const r = await fetch(url, { method: metodo, credentials: 'same-origin',
            headers: Object.assign({ 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf }, esForm ? {} : { 'Content-Type': 'application/json' }),
            body: cuerpo ? (esForm ? cuerpo : JSON.stringify(cuerpo)) : undefined });
        return { ok: r.ok, status: r.status, data: await r.json().catch(() => ({})) };
    };
    const vacio = { proyecto_id: '', clave: '', nombre: '', tipo: 'casa', origen: 'desarrollo', estatus: 'adquisicion', manzana: '', lote: '',
        prototipo: '', calle: '', num_exterior: '', num_interior: '', colonia: '', municipio: '', estado: '', codigo_postal: '',
        m2_terreno: '', m2_construccion: '', recamaras: '', banos: '', estacionamientos: '', niveles: '', precio_lista: '', precio_venta: '',
        costo_adquisicion: '', fecha_adquisicion: '', valor_avaluo: '', fecha_avaluo: '', descripcion: '', notas: '', responsable_id: '',
        destino: 'venta', uso_renta: '', renta_lista: '', cuenta_predial: '' };
    const d = Object.assign({}, vacio, Object.fromEntries(Object.entries(datos).map(([k, v]) => [k, v ?? ''])));
    let visor = null;   // Three.js fuera del estado de Alpine (no debe volverse reactivo)
    return {
        d, costeo, costos, archivos, historial, cat, proyectos, errores: [], guardando: false, tab: 'costos',
        modelo3d, plano3d,
        init() {
            // Desde la vista 3D del desarrollo se llega con #vista3d
            if (this.d.id && location.hash === '#vista3d') { this.tab = 'vista3d'; this.$nextTick(() => this.abrir3d()); }
        },
        v3: { modo: 'exterior', nivel: 0, niveles: [], cargando: false, error: '', resumen: '', supuestos: [], fuente: modelo3d ? 'modelo' : 'plano',
            editando: false, nivelEd: 0, cuarto: null, tipos: {}, alcance: 'inmueble', guardando: false, aviso: '', sucio: false },
        async abrir3d(regenerar = false) {
            if (visor && !regenerar) return;
            this.v3.cargando = true; this.v3.error = '';
            try {
                const { Visor3D, TIPOS_CUARTO } = await import('/js/visor3d-inmueble.js');
                this.v3.tipos = TIPOS_CUARTO;
                visor?.destruir();
                this.v3.editando = false; this.v3.cuarto = null; this.v3.sucio = false;
                const conModelo = this.v3.fuente === 'modelo' && this.modelo3d;
                visor = new Visor3D(this.$refs.visor3d, JSON.parse(JSON.stringify(this.d)), {
                    color: this.cat.estatus[this.d.estatus]?.color,
                    modelo: conModelo ? this.modelo3d : null,
                    esquema: this.plano3d?.esquema || null,
                    alCuarto: (c) => { this.v3.cuarto = c; },
                    alCambio: (r) => {
                        if (r.error) { this.v3.aviso = r.error; clearTimeout(this._tAviso); this._tAviso = setTimeout(() => this.v3.aviso = '', 3500); return; }
                        this.v3.sucio = true;
                        this.v3.niveles = visor.esquema.niveles.map(n => n.nombre);
                    },
                    alListo: (info) => {
                        this.v3.cargando = false;
                        if (info.error) { this.v3.error = info.error; return; }
                        this.v3.niveles = info.niveles;
                        this.v3.nivel = Math.max(0, info.niveles.length - 1);
                        const p = visor.plano;
                        const lote = `Lote de ${p.lote.m2.toFixed(0)} m² (${p.lote.frente.toFixed(1)} × ${p.lote.fondo.toFixed(1)} m)`;
                        if (info.modelo) {
                            this.v3.supuestos = info.avisos || [];
                            this.v3.resumen = `${lote} · modelo ${this.modelo3d.nombre || ''} de ${info.modelo.ancho.toFixed(1)} × ${info.modelo.fondo.toFixed(1)} m y ${info.modelo.alto.toFixed(1)} m de alto`;
                        } else {
                            this.v3.supuestos = p.supuestos;
                            this.v3.resumen = p.casa
                                ? `${lote} · casa de ${p.casa.ancho.toFixed(1)} × ${p.casa.fondo.toFixed(1)} m en ${p.casa.niveles} nivel(es), ${(p.casa.ancho * p.casa.fondo * p.casa.niveles).toFixed(0)} m² construidos`
                                : lote;
                        }
                        this.modo3d(this.v3.modo);
                    },
                });
            } catch (e) {
                console.error(e);
                this.v3.cargando = false;
                this.v3.error = 'No se pudo cargar la vista 3D (se necesita internet para descargar Three.js): ' + e.message;
            }
        },
        modo3d(m) {
            this.v3.modo = m;
            visor?.modo(m, m === 'interior' ? Number(this.v3.nivel) : null);
        },
        editar3d(activo, cancelar = false) {
            if (cancelar && this.v3.sucio && !confirm('¿Descartar los cambios a la distribución?')) return;
            if (cancelar && this.v3.sucio) return this.abrir3d(true);
            this.v3.editando = activo; this.v3.cuarto = null; this.v3.sucio = false;
            if (activo) this.v3.alcance = this.plano3d?.origen === 'prototipo' ? 'prototipo' : 'inmueble';
            this.v3.nivelEd = Number(this.v3.modo === 'interior' ? this.v3.nivel : 0);
            visor?.editar(activo, this.v3.nivelEd);
        },
        visor3dNivel() { visor?.nivelEdicion(Number(this.v3.nivelEd)); },
        operar3d(op, args = {}) { visor?.operar(op, args); },
        async guardar3d(restablecer = false) {
            if (!visor) return;
            if (!restablecer && this.v3.alcance === 'prototipo' && !confirm('La distribución se aplicará a todas las viviendas del prototipo que no tengan una propia. ¿Continuar?')) return;
            this.v3.guardando = true;
            const esquema = restablecer ? null : { niveles: visor.esquema.niveles.map(n => ({ franjas: n.franjas.map(f => ({ p: f.p, cuartos: f.cuartos.map(c => ({ nombre: c.nombre, tipo: c.tipo, w: c.w })) })) })) };
            const alcance = restablecer ? this.plano3d.origen : this.v3.alcance;
            const r = await pedir(`/inmuebles/${this.d.id}/plano-3d`, 'PUT', { esquema, alcance });
            this.v3.guardando = false;
            if (!r.ok) return this.aviso(Object.values(r.data.errors || {}).flat().join(' ') || r.data.message || 'No se pudo guardar la distribución.', 'bg-red-600');
            this.plano3d = r.data.plano3d;
            this.aviso(r.data.message, 'bg-green-600');
            this.v3.editando = false;
            if (restablecer) return this.abrir3d(true);
            this.v3.sucio = false;
            visor.editar(false);
        },
        restablecer3d() {
            if (!confirm(this.plano3d.origen === 'prototipo' ? 'Se quitará la distribución de todo el prototipo. ¿Continuar?' : 'Se quitará la distribución propia de este inmueble. ¿Continuar?')) return;
            this.guardar3d(true);
        },
        ne: { estatus: '', comentario: '', precio_venta: d.precio_venta || d.precio_lista || '' },
        destinoGuardado: d.destino || 'venta',
        nc: { categoria: 'legal', concepto: '', monto: '', fecha: new Date().toISOString().slice(0, 10), referencia: '' },
        tipoArchivo: 'foto', subiendo: false,
        dinero(v) { return v === null || v === undefined || v === '' ? '—' : fmt.format(v); },
        /** Estatus compatible con el destino guardado (venta no usa los de renta; renta no usa los de venta). */
        permitido(k) {
            const dest = this.d.id ? (this.destinoGuardado || 'venta') : this.d.destino;
            if (dest === 'venta' && this.cat.estatus[k]?.renta) return false;
            if (dest === 'renta' && ['apartado', 'vendido', 'escriturado', 'entregado'].includes(k)) return false;
            return true;
        },
        usoSugerido() { return ['casa', 'departamento'].includes(this.d.tipo) ? 'habitacional' : 'comercial'; },
        rendimiento() {
            const r = Number(this.d.renta_lista), c = Number(this.costeo?.total);
            return r > 0 && c > 0 ? (r * 12 / c * 100).toFixed(1) : null;
        },
        fecha(v) { return v ? v.split('-').reverse().join('/') : '—'; },
        bytes(b) { b = Number(b) || 0; const u = ['B', 'KB', 'MB', 'GB']; const i = b ? Math.min(3, Math.floor(Math.log(b) / Math.log(1024))) : 0; return (b / 1024 ** i).toFixed(i ? 1 : 0) + ' ' + u[i]; },
        sugerirOrigen() {
            const p = this.proyectos.find(p => String(p.id) === String(this.d.proyecto_id));
            if (p?.modalidad === 'remodelacion_remate') this.d.origen = 'remate';
            if (p?.modalidad === 'desarrollo_propio') this.d.origen = 'desarrollo';
        },
        mostrarErrores(data) {
            this.errores = data.errors ? Object.values(data.errors).flat() : [data.message || 'No se pudo guardar'];
            window.scrollTo({ top: 0, behavior: 'smooth' });
        },
        async guardar() {
            this.guardando = true; this.errores = [];
            const cuerpo = Object.fromEntries(Object.entries(this.d).filter(([k]) => k !== 'id').map(([k, v]) => [k, v === '' ? null : v]));
            const r = this.d.id ? await pedir(`/inmuebles/${this.d.id}`, 'PUT', cuerpo) : await pedir('/inmuebles', 'POST', cuerpo);
            this.guardando = false;
            if (!r.ok) return this.mostrarErrores(r.data);
            this.aviso(r.data.message, 'bg-green-600');
            if (!this.d.id) location.href = r.data.url;
            else { this.destinoGuardado = this.d.destino; if (r.data.costeo) this.costeo = r.data.costeo; }
        },
        async cambiarEstatus() {
            const r = await pedir(`/inmuebles/${this.d.id}/estatus`, 'POST', { estatus: this.ne.estatus, comentario: this.ne.comentario || null,
                precio_venta: this.cat.estatus[this.ne.estatus]?.vende ? this.ne.precio_venta : null });
            if (!r.ok) return this.aviso(Object.values(r.data.errors || {}).flat().join(' ') || r.data.message, 'bg-red-600');
            this.aviso(r.data.message, 'bg-green-600');
            setTimeout(() => location.reload(), 700);
        },
        async eliminar() {
            if (!confirm('¿Eliminar este inmueble?')) return;
            const r = await pedir(`/inmuebles/${this.d.id}`, 'DELETE');
            if (!r.ok) return this.aviso(r.data.message, 'bg-red-600');
            location.href = @json(route('inmuebles.index'));
        },
        async agregarCosto() {
            const r = await pedir(`/inmuebles/${this.d.id}/costos`, 'POST', this.nc);
            if (!r.ok) return this.aviso(Object.values(r.data.errors || {}).flat().join(' ') || 'Error', 'bg-red-600');
            this.costos.push(r.data.costo); this.costeo = r.data.costeo;
            Object.assign(this.nc, { concepto: '', monto: '', referencia: '' });
        },
        async quitarCosto(c) {
            if (!confirm(`¿Eliminar el costo "${c.concepto}"?`)) return;
            const r = await pedir(`/inmuebles/${this.d.id}/costos/${c.id}`, 'DELETE');
            if (r.ok) { this.costos = this.costos.filter(x => x.id !== c.id); this.costeo = r.data.costeo; }
        },
        async subir(ev) {
            const files = [...ev.target.files]; ev.target.value = '';
            if (!files.length) return;
            const fd = new FormData(); fd.append('tipo', this.tipoArchivo); files.forEach(f => fd.append('archivos[]', f));
            this.subiendo = true;
            const r = await pedir(`/inmuebles/${this.d.id}/archivos`, 'POST', fd, true);
            this.subiendo = false;
            if (r.status === 413) return this.aviso('Los archivos superan el límite del servidor', 'bg-red-600');
            if (!r.ok) return this.aviso(Object.values(r.data.errors || {}).flat().join(' ') || 'Error al subir', 'bg-red-600');
            this.archivos.push(...r.data.archivos);
            this.aviso(`${r.data.archivos.length} archivo(s) subidos`, 'bg-green-600');
        },
        async quitarArchivo(a) {
            if (!confirm(`¿Eliminar ${a.nombre}?`)) return;
            const r = await pedir(`/inmuebles/archivos/${a.id}`, 'DELETE');
            if (r.ok) this.archivos = this.archivos.filter(x => x.id !== a.id);
        },
        aviso(texto, clase) {
            const t = document.createElement('div');
            t.className = 'fixed top-20 right-4 z-[99999] px-4 py-3 rounded-lg shadow-lg text-white text-sm ' + clase;
            t.textContent = texto; document.body.appendChild(t); setTimeout(() => t.remove(), 4000);
        },
    };
}
</script>
@endsection
