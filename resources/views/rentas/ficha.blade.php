@extends('layouts.navigation')
@section('title', $paquete ? 'Renta ' . $paquete['contrato']['folio'] : 'Nuevo contrato de renta')

@section('content')
<style>[x-cloak]{display:none!important}.campo{margin-top:.25rem;width:100%;border:1px solid #d1d5db;border-radius:.5rem;padding:.5rem;font-size:.875rem;background:#fff;color:#1f2937}.campo:disabled{background:#f3f4f6;color:#6b7280}</style>
<div class="min-h-screen bg-gray-50 text-gray-800 pt-2"
     x-data="fichaRenta(@js($paquete), @js($nuevo), @js($disponibles), @js($inquilinos), @js($catalogos), @js($usuarios))">
    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-5">
        <div class="flex flex-col md:flex-row md:items-end md:justify-between gap-3">
            <div>
                <a href="{{ route('inmobiliaria.rentas.index') }}" class="text-sm text-[#083CAE] hover:underline"><i class="fas fa-arrow-left mr-1"></i> Rentas</a>
                <template x-if="!p"><h1 class="text-2xl font-bold text-gray-900 mt-1">Nuevo contrato de renta</h1></template>
                <template x-if="p">
                    <div>
                        <h1 class="text-2xl font-bold text-gray-900 mt-1"><span x-text="p.inmueble.nombre || p.inmueble.clave"></span> · <span x-text="p.inquilino.nombre"></span></h1>
                        <div class="flex flex-wrap items-center gap-2 mt-1 text-sm">
                            <span class="text-gray-500" x-text="p.contrato.folio"></span>
                            <span class="text-xs px-2 py-0.5 rounded-full text-white" :style="'background:' + cat.estatus[p.contrato.estatus].color" x-text="cat.estatus[p.contrato.estatus].nombre"></span>
                            <a :href="p.inmueble.url" class="text-[#083CAE] hover:underline"><i class="fas fa-home"></i> <span x-text="p.inmueble.clave"></span></a>
                            <span class="text-gray-400" x-text="p.inmueble.direccion"></span>
                        </div>
                    </div>
                </template>
            </div>
            <div class="flex gap-2" x-show="p">
                <a :href="p?.imprimir" target="_blank" class="px-3 py-2 text-sm rounded-lg bg-white border border-gray-300 hover:bg-gray-100"><i class="fas fa-print mr-1"></i> Contrato</a>
                <button x-show="p && ['borrador', 'vigente'].includes(p.contrato.estatus)" @click="guardar()" :disabled="ocupado" class="px-4 py-2 text-sm rounded-lg bg-[#083CAE] text-white font-semibold disabled:opacity-50"><i class="fas fa-save mr-1"></i> Guardar</button>
            </div>
        </div>

        <div x-show="errores.length" x-cloak class="p-3 rounded-lg bg-red-50 border border-red-200 text-sm text-red-700">
            <template x-for="e in errores"><div x-text="e"></div></template>
        </div>

        {{-- ===================== ALTA ===================== --}}
        <template x-if="!p">
            <section class="bg-white rounded-xl border border-gray-200 p-5 max-w-3xl">
                <h2 class="font-semibold text-[#0f766e] mb-3"><i class="fas fa-key mr-1"></i> Inmueble, inquilino y renta</h2>
                <div class="grid sm:grid-cols-2 gap-3 text-sm">
                    <label class="sm:col-span-2 text-xs text-gray-500">Inmueble * <span class="text-gray-400">(destino renta o venta o renta, disponible y sin otro contrato)</span>
                        <select x-model="n.inmueble_id" @change="elegirInmueble()" class="campo"><option value="">— Elige —</option>
                            <template x-for="i in disponibles" :key="i.id"><option :value="i.id" x-text="i.texto" :selected="i.id == n.inmueble_id"></option></template></select></label>
                    <p x-show="!disponibles.length" class="sm:col-span-2 text-xs text-amber-700">No hay inmuebles para renta disponibles. En la ficha del inmueble cambia su destino a renta y su estatus a disponible para renta.</p>
                    <label class="text-xs text-gray-500">Inquilino *
                        <select x-model="n.inquilino_id" class="campo"><option value="">— Nuevo —</option>
                            <template x-for="q in inquilinos" :key="q.id"><option :value="q.id" x-text="q.nombre + (q.rfc ? ' · ' + q.rfc : '')"></option></template></select></label>
                    <label class="text-xs text-gray-500">Responsable<select x-model="n.responsable_id" class="campo"><option value="">Yo</option>
                        <template x-for="u in usuarios" :key="u.id"><option :value="u.id" x-text="u.name"></option></template></select></label>
                    <template x-if="!n.inquilino_id">
                        <div class="sm:col-span-2 grid sm:grid-cols-4 gap-3 bg-gray-50 rounded-lg p-3">
                            <label class="text-xs text-gray-500">Tipo<select x-model="n.nuevo.tipo_persona" class="campo">
                                <template x-for="(t, k) in cat.tipos_persona" :key="k"><option :value="k" x-text="t"></option></template></select></label>
                            <label class="sm:col-span-3 text-xs text-gray-500">Nombre o razón social *<input x-model="n.nuevo.nombre" class="campo"></label>
                            <label class="text-xs text-gray-500">RFC<input x-model="n.nuevo.rfc" class="campo uppercase" maxlength="13"></label>
                            <label class="text-xs text-gray-500">Teléfono<input x-model="n.nuevo.telefono" class="campo"></label>
                            <label class="sm:col-span-2 text-xs text-gray-500">Correo<input x-model="n.nuevo.email" type="email" class="campo"></label>
                        </div>
                    </template>
                    <label class="text-xs text-gray-500">Renta mensual (sin IVA)<input type="number" step="0.01" min="0" x-model="n.renta_mensual" class="campo"></label>
                    <label class="text-xs text-gray-500">Inicio<input type="date" x-model="n.fecha_inicio" class="campo"></label>
                    <label class="text-xs text-gray-500">Plazo (meses)<input type="number" min="1" max="600" x-model="n.plazo_meses" class="campo"></label>
                </div>
                <p class="text-xs text-gray-500 mt-3">Se crea en borrador. Después completas las condiciones, el expediente y la garantía, y lo firmas: entonces el inmueble queda rentado.</p>
                <div class="mt-4 flex justify-end">
                    <button @click="crear()" :disabled="ocupado" class="px-4 py-2 text-sm rounded-lg bg-[#0f766e] text-white font-semibold disabled:opacity-50"><i class="fas fa-plus mr-1"></i> Crear borrador</button>
                </div>
            </section>
        </template>

        {{-- ===================== CONTRATO ===================== --}}
        <template x-if="p">
            <div class="grid lg:grid-cols-3 gap-5">
                <div class="lg:col-span-2 space-y-4">
                    <div class="flex flex-wrap gap-1 border-b border-gray-200">
                        <template x-for="t in pestanas()" :key="t[0]">
                            <button @click="tab = t[0]" class="px-3 py-2 text-sm -mb-px border-b-2" :class="tab === t[0] ? 'border-[#0f766e] text-[#0f766e] font-semibold' : 'border-transparent text-gray-500 hover:text-gray-800'">
                                <i class="fas mr-1" :class="t[1]"></i><span x-text="t[2]"></span>
                                <span x-show="t[3]" class="ml-1 text-[10px] px-1.5 rounded-full bg-amber-100 text-amber-800" x-text="t[3]"></span>
                            </button>
                        </template>
                    </div>

                    {{-- Condiciones --}}
                    <div x-show="tab === 'condiciones'" class="space-y-4">
                        <p x-show="!editable()" class="text-xs text-gray-500 bg-gray-100 rounded-lg p-2"><i class="fas fa-lock mr-1"></i> Contrato <span x-text="cat.estatus[p.contrato.estatus].nombre.toLowerCase()"></span>: las condiciones ya no se cambian. Puedes editar responsable, notas y la fecha del aviso antilavado.</p>
                        <section class="bg-white rounded-xl border border-gray-200 p-5">
                            <h2 class="font-semibold text-[#0f766e] mb-3"><i class="fas fa-calendar-alt mr-1"></i> Plazo</h2>
                            <div class="grid sm:grid-cols-4 gap-3">
                                <label class="text-xs text-gray-500">Inicio<input type="date" x-model="e.fecha_inicio" :disabled="!editable()" class="campo"></label>
                                <label class="text-xs text-gray-500">Plazo (meses)<input type="number" min="1" x-model="e.plazo_meses" @change="recalcularFin()" :disabled="!editable()" class="campo"></label>
                                <label class="text-xs text-gray-500">Fin<input type="date" x-model="e.fecha_fin" :disabled="!editable()" class="campo"></label>
                                <label class="text-xs text-gray-500">Responsable<select x-model="e.responsable_id" class="campo"><option value="">—</option>
                                    <template x-for="u in usuarios" :key="u.id"><option :value="u.id" x-text="u.name" :selected="u.id == e.responsable_id"></option></template></select></label>
                                <label class="sm:col-span-2 flex items-center gap-2 text-sm text-gray-700 mt-2"><input type="checkbox" x-model="e.renovacion_automatica" :disabled="!editable()" class="rounded"> Renovación automática si nadie avisa</label>
                            </div>
                        </section>
                        <section class="bg-white rounded-xl border border-gray-200 p-5">
                            <h2 class="font-semibold text-[#0f766e] mb-3"><i class="fas fa-dollar-sign mr-1"></i> Renta, IVA y pagos</h2>
                            <div class="grid sm:grid-cols-4 gap-3">
                                <label class="sm:col-span-2 text-xs text-gray-500">Uso para el IVA<select x-model="e.uso" :disabled="!editable()" class="campo">
                                    <template x-for="(u, k) in cat.usos" :key="k"><option :value="k" x-text="u.nombre" :selected="k === e.uso"></option></template></select></label>
                                <label class="text-xs text-gray-500">Renta mensual (sin IVA)<input type="number" step="0.01" min="0" x-model="e.renta_mensual" :disabled="!editable()" class="campo"></label>
                                <label class="text-xs text-gray-500">Cuota de mantenimiento<input type="number" step="0.01" min="0" x-model="e.cuota_mantenimiento" :disabled="!editable()" class="campo"></label>
                                <label class="sm:col-span-2 flex items-center gap-2 text-sm text-gray-700 mt-5" x-show="e.uso === 'habitacional'"><input type="checkbox" x-model="e.amueblado" :disabled="!editable()" class="rounded"> Se renta amueblada</label>
                                <label class="text-xs text-gray-500" x-show="e.uso === 'habitacional' && e.amueblado">Parte de la renta por muebles<input type="number" step="0.01" min="0" x-model="e.renta_muebles" :disabled="!editable()" class="campo"></label>
                                <div class="sm:col-span-4 text-xs text-gray-500" x-text="notaIva()"></div>
                                <label class="text-xs text-gray-500">Día de pago<input type="number" min="1" max="31" x-model="e.dia_pago" :disabled="!editable()" class="campo"></label>
                                <label class="text-xs text-gray-500">Días de gracia<input type="number" min="0" max="30" x-model="e.dias_gracia" :disabled="!editable()" class="campo"></label>
                                <label class="text-xs text-gray-500">Interés moratorio (% mensual)<input type="number" step="0.01" min="0" x-model="e.moratorio_pct" :disabled="!editable()" class="campo"></label>
                                <label class="text-xs text-gray-500">Penalización por salida anticipada (meses)<input type="number" step="0.5" min="0" x-model="e.penalizacion_meses" :disabled="!editable()" class="campo"></label>
                                <label class="sm:col-span-2 text-xs text-gray-500">Incremento anual<select x-model="e.incremento_tipo" :disabled="!editable()" class="campo">
                                    <template x-for="(t, k) in cat.incrementos" :key="k"><option :value="k" x-text="t" :selected="k === e.incremento_tipo"></option></template></select></label>
                                <label class="text-xs text-gray-500" x-show="e.incremento_tipo === 'fijo'">Incremento (%)<input type="number" step="0.01" min="0" x-model="e.incremento_pct" :disabled="!editable()" class="campo"></label>
                            </div>
                        </section>
                        <section class="bg-white rounded-xl border border-gray-200 p-5">
                            <h2 class="font-semibold text-[#0f766e] mb-3"><i class="fas fa-couch mr-1"></i> Uso y servicios</h2>
                            <div class="grid sm:grid-cols-4 gap-3">
                                <label class="sm:col-span-2 text-xs text-gray-500">Uso permitido<input x-model="e.uso_permitido" :disabled="!editable()" placeholder="Casa habitación, oficina, venta de…" class="campo"></label>
                                <label class="text-xs text-gray-500">Ocupantes<input type="number" min="0" x-model="e.ocupantes" :disabled="!editable()" class="campo"></label>
                                <label class="flex items-center gap-2 text-sm text-gray-700 mt-5"><input type="checkbox" x-model="e.mascotas" :disabled="!editable()" class="rounded"> Se permiten mascotas</label>
                            </div>
                            <div class="mt-3 grid sm:grid-cols-3 gap-2">
                                <template x-for="(s, k) in cat.servicios" :key="k">
                                    <label class="text-xs text-gray-500"><span x-text="s"></span> a cargo de
                                        <select x-model="e.servicios[k]" :disabled="!editable()" class="campo">
                                            <option value="inquilino">Inquilino</option><option value="arrendador">Arrendador</option><option value="no_aplica">No aplica</option>
                                        </select></label>
                                </template>
                            </div>
                        </section>
                        <section class="bg-white rounded-xl border border-gray-200 p-5">
                            <label class="text-xs text-gray-500">Notas internas<textarea x-model="e.notas" rows="2" class="campo"></textarea></label>
                        </section>
                    </div>

                    {{-- Inquilino y garantía --}}
                    <div x-show="tab === 'inquilino'" class="space-y-4">
                        <section class="bg-white rounded-xl border border-gray-200 p-5">
                            <div class="flex items-center justify-between mb-3">
                                <h2 class="font-semibold text-[#0f766e]"><i class="fas fa-user mr-1"></i> Inquilino</h2>
                                <button @click="guardarInquilino()" :disabled="ocupado" class="px-3 py-1.5 text-xs rounded-lg bg-[#0f766e] text-white disabled:opacity-50"><i class="fas fa-save mr-1"></i> Guardar inquilino</button>
                            </div>
                            <label x-show="editable()" class="block text-xs text-gray-500 mb-3">Cambiar a otro inquilino registrado
                                <select x-model="e.inquilino_id" @change="cambiarInquilino()" class="campo">
                                    <template x-for="q in inquilinos" :key="q.id"><option :value="q.id" x-text="q.nombre + (q.rfc ? ' · ' + q.rfc : '')" :selected="q.id == e.inquilino_id"></option></template></select></label>
                            <div class="grid sm:grid-cols-4 gap-3">
                                <label class="text-xs text-gray-500">Tipo<select x-model="q.tipo_persona" class="campo">
                                    <template x-for="(t, k) in cat.tipos_persona" :key="k"><option :value="k" x-text="t" :selected="k === q.tipo_persona"></option></template></select></label>
                                <label class="sm:col-span-3 text-xs text-gray-500">Nombre o razón social *<input x-model="q.nombre" class="campo"></label>
                                <label class="text-xs text-gray-500">RFC *<input x-model="q.rfc" maxlength="13" class="campo uppercase"></label>
                                <label class="sm:col-span-2 text-xs text-gray-500">Régimen fiscal *<select x-model="q.regimen_fiscal" class="campo"><option value="">—</option>
                                    <template x-for="(r, k) in cat.regimenes" :key="k"><option :value="k" x-text="k + ' · ' + r" :selected="k === q.regimen_fiscal"></option></template></select></label>
                                <label class="text-xs text-gray-500">C.P. fiscal *<input x-model="q.codigo_postal" maxlength="5" class="campo"></label>
                                <label class="sm:col-span-2 text-xs text-gray-500">Uso del CFDI<select x-model="q.uso_cfdi" class="campo">
                                    <template x-for="(u, k) in cat.usos_cfdi" :key="k"><option :value="k" x-text="k + ' · ' + u" :selected="k === q.uso_cfdi"></option></template></select></label>
                                <label class="text-xs text-gray-500" x-show="q.tipo_persona === 'fisica'">CURP<input x-model="q.curp" maxlength="18" class="campo uppercase"></label>
                                <label class="text-xs text-gray-500" x-show="q.tipo_persona === 'moral'">Representante legal *<input x-model="q.representante_legal" class="campo"></label>
                                <label class="text-xs text-gray-500">Teléfono<input x-model="q.telefono" class="campo"></label>
                                <label class="sm:col-span-2 text-xs text-gray-500">Correo<input type="email" x-model="q.email" class="campo"></label>
                                <label class="text-xs text-gray-500">Identificación<select x-model="q.identificacion_tipo" class="campo"><option value="">—</option>
                                    <template x-for="(t, k) in cat.identificaciones" :key="k"><option :value="k" x-text="t" :selected="k === q.identificacion_tipo"></option></template></select></label>
                                <label class="text-xs text-gray-500">Número de identificación<input x-model="q.identificacion_numero" class="campo"></label>
                                <label class="text-xs text-gray-500">Ocupación / giro<input x-model="q.ocupacion" class="campo"></label>
                                <label class="text-xs text-gray-500">Ingreso mensual<input type="number" step="0.01" min="0" x-model="q.ingreso_mensual" class="campo"></label>
                                <label class="sm:col-span-4 text-xs text-gray-500">Domicilio actual<input x-model="q.domicilio" class="campo"></label>
                            </div>
                            <p class="text-xs mt-2" x-show="+q.ingreso_mensual > 0" :class="+q.ingreso_mensual >= 3 * vista().total ? 'text-green-700' : 'text-amber-700'"
                               x-text="'La renta es el ' + (vista().total / q.ingreso_mensual * 100).toFixed(0) + ' % de su ingreso' + (+q.ingreso_mensual >= 3 * vista().total ? '.' : ': lo usual es pedir ingresos de 3 veces la renta.')"></p>
                        </section>
                        <section class="bg-white rounded-xl border border-gray-200 p-5">
                            <h2 class="font-semibold text-[#0f766e] mb-3"><i class="fas fa-shield-alt mr-1"></i> Depósito y garantía</h2>
                            <div class="grid sm:grid-cols-4 gap-3">
                                <label class="text-xs text-gray-500">Depósito (meses)<input type="number" step="0.5" min="0" x-model="e.deposito_meses" @change="e.deposito_monto = (+e.deposito_meses * +e.renta_mensual).toFixed(2)" :disabled="!editable()" class="campo"></label>
                                <label class="text-xs text-gray-500">Depósito ($)<input type="number" step="0.01" min="0" x-model="e.deposito_monto" :disabled="!editable()" class="campo"></label>
                                <label class="sm:col-span-2 text-xs text-gray-500">Garantía<select x-model="e.garantia_tipo" :disabled="!editable()" class="campo">
                                    <template x-for="(g, k) in cat.garantias" :key="k"><option :value="k" x-text="g" :selected="k === e.garantia_tipo"></option></template></select></label>
                            </div>
                            <div x-show="['fiador', 'fiador_poliza'].includes(e.garantia_tipo)" class="grid sm:grid-cols-4 gap-3 mt-3 bg-gray-50 rounded-lg p-3">
                                <div class="sm:col-span-4 text-xs font-semibold text-gray-600">Fiador</div>
                                <label class="sm:col-span-2 text-xs text-gray-500">Nombre *<input x-model="e.fiador.nombre" :disabled="!editable()" class="campo"></label>
                                <label class="text-xs text-gray-500">Teléfono<input x-model="e.fiador.telefono" :disabled="!editable()" class="campo"></label>
                                <label class="text-xs text-gray-500">Folio real del inmueble<input x-model="e.fiador.folio_registro" :disabled="!editable()" class="campo"></label>
                                <label class="sm:col-span-2 text-xs text-gray-500">Domicilio<input x-model="e.fiador.domicilio" :disabled="!editable()" class="campo"></label>
                                <label class="sm:col-span-2 text-xs text-gray-500">Inmueble en garantía<input x-model="e.fiador.inmueble_garantia" :disabled="!editable()" class="campo"></label>
                            </div>
                            <div x-show="['poliza', 'fiador_poliza'].includes(e.garantia_tipo)" class="grid sm:grid-cols-4 gap-3 mt-3 bg-gray-50 rounded-lg p-3">
                                <div class="sm:col-span-4 text-xs font-semibold text-gray-600">Póliza jurídica</div>
                                <label class="text-xs text-gray-500">Empresa *<input x-model="e.poliza.empresa" :disabled="!editable()" class="campo"></label>
                                <label class="text-xs text-gray-500">Número *<input x-model="e.poliza.numero" :disabled="!editable()" class="campo"></label>
                                <label class="text-xs text-gray-500">Vigencia<input type="date" x-model="e.poliza.vigencia" :disabled="!editable()" class="campo"></label>
                                <label class="text-xs text-gray-500">Costo<input type="number" step="0.01" min="0" x-model="e.poliza.costo" :disabled="!editable()" class="campo"></label>
                            </div>
                            <p class="text-xs text-gray-500 mt-2">El depósito no es ingreso: se devuelve al desocupar, menos daños o adeudos. Se cobra en la fase de cobranza.</p>
                        </section>
                    </div>

                    {{-- Expediente --}}
                    <div x-show="tab === 'expediente'" class="bg-white rounded-xl border border-gray-200 p-5">
                        <h2 class="font-semibold text-[#0f766e] mb-1"><i class="fas fa-folder-open mr-1"></i> Expediente</h2>
                        <p class="text-xs text-gray-500 mb-3">Identificación, comprobante de domicilio y constancia fiscal son obligatorios para firmar (Ley Antilavado); acta constitutiva y poder, si es persona moral. Se guardan en el disco privado.</p>
                        <div class="divide-y">
                            <template x-for="(d, k) in cat.documentos" :key="k">
                                <div class="py-2 flex flex-col sm:flex-row sm:items-center gap-2" x-show="aplicaDoc(k, d)">
                                    <div class="sm:w-72 text-sm">
                                        <i class="fas" :class="docs(k).length ? 'fa-check-circle text-green-600' : (requerido(k, d) ? 'fa-exclamation-circle text-amber-600' : 'fa-circle text-gray-300')"></i>
                                        <span x-text="d.nombre"></span> <span x-show="requerido(k, d)" class="text-xs text-amber-700">obligatorio</span>
                                    </div>
                                    <div class="flex-1 flex flex-wrap gap-2">
                                        <template x-for="a in docs(k)" :key="a.id">
                                            <span class="inline-flex items-center gap-1 text-xs bg-gray-100 rounded px-2 py-1">
                                                <a :href="a.url" target="_blank" class="text-[#083CAE] hover:underline max-w-[180px] truncate" x-text="a.nombre"></a>
                                                <button @click="quitarDoc(a)" class="text-gray-400 hover:text-red-600" title="Eliminar"><i class="fas fa-times"></i></button>
                                            </span>
                                        </template>
                                    </div>
                                    <label x-show="p.contrato.estatus !== 'cancelado'" class="text-xs px-2 py-1 rounded border border-gray-300 cursor-pointer hover:bg-gray-50 whitespace-nowrap"><i class="fas fa-upload mr-1"></i> Subir
                                        <input type="file" multiple class="hidden" @change="subir($event, k)"></label>
                                </div>
                            </template>
                        </div>
                    </div>

                    {{-- Entrega --}}
                    <div x-show="tab === 'entrega'" class="bg-white rounded-xl border border-gray-200 p-5 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h2 class="font-semibold text-[#0f766e]"><i class="fas fa-clipboard-check mr-1"></i> Inventario de entrega</h2>
                            <div class="flex gap-2">
                                <button x-show="!inv.length" @click="plantilla()" class="px-3 py-1.5 text-xs rounded-lg border border-gray-300 hover:bg-gray-50"><i class="fas fa-magic mr-1"></i> Plantilla básica</button>
                                <button @click="inv.push({ area: inv.length ? inv[inv.length - 1].area : '', elemento: '', cantidad: 1, estado_entrega: 'bueno', estado_devolucion: '', notas: '' })" class="px-3 py-1.5 text-xs rounded-lg border border-gray-300 hover:bg-gray-50"><i class="fas fa-plus mr-1"></i> Renglón</button>
                                <button @click="guardarInventario()" :disabled="ocupado" class="px-3 py-1.5 text-xs rounded-lg bg-[#0f766e] text-white disabled:opacity-50"><i class="fas fa-save mr-1"></i> Guardar inventario</button>
                            </div>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full text-sm">
                                <thead class="text-xs text-gray-500 bg-gray-50"><tr><th class="px-2 py-1.5 text-left">Área</th><th class="px-2 py-1.5 text-left">Elemento</th><th class="px-2 py-1.5 w-16">Cant.</th>
                                    <th class="px-2 py-1.5">Estado al entregar</th><th class="px-2 py-1.5">Al devolver</th><th class="px-2 py-1.5 text-left">Notas</th><th></th></tr></thead>
                                <tbody>
                                    <template x-for="(r, i) in inv" :key="i">
                                        <tr class="border-b">
                                            <td class="px-1 py-1"><input x-model="r.area" class="w-full border border-gray-200 rounded px-1.5 py-1 text-sm"></td>
                                            <td class="px-1 py-1"><input x-model="r.elemento" class="w-full border border-gray-200 rounded px-1.5 py-1 text-sm"></td>
                                            <td class="px-1 py-1"><input type="number" min="1" x-model="r.cantidad" class="w-full border border-gray-200 rounded px-1.5 py-1 text-sm"></td>
                                            <td class="px-1 py-1"><select x-model="r.estado_entrega" class="w-full border border-gray-200 rounded px-1 py-1 text-sm">
                                                <template x-for="(t, k) in cat.estados_inventario" :key="k"><option :value="k" x-text="t" :selected="k === r.estado_entrega"></option></template></select></td>
                                            <td class="px-1 py-1"><select x-model="r.estado_devolucion" :disabled="p.contrato.estatus === 'borrador'" class="w-full border border-gray-200 rounded px-1 py-1 text-sm disabled:bg-gray-50"><option value="">—</option>
                                                <template x-for="(t, k) in cat.estados_inventario" :key="k"><option :value="k" x-text="t" :selected="k === r.estado_devolucion"></option></template></select></td>
                                            <td class="px-1 py-1"><input x-model="r.notas" class="w-full border border-gray-200 rounded px-1.5 py-1 text-sm"></td>
                                            <td class="px-1"><button @click="inv.splice(i, 1)" class="text-gray-400 hover:text-red-600"><i class="fas fa-trash"></i></button></td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                            <p x-show="!inv.length" class="text-sm text-gray-400 py-4 text-center">Sin inventario. Usa la plantilla básica o agrega renglones.</p>
                        </div>
                        <div class="border-t pt-3 flex flex-wrap items-end gap-3">
                            <template x-if="p.contrato.fecha_entrega">
                                <p class="text-sm text-green-700"><i class="fas fa-check-circle mr-1"></i> Entregado el <span x-text="fecha(p.contrato.fecha_entrega)"></span>. Sube el acta firmada y las fotos en el expediente.</p>
                            </template>
                            <template x-if="!p.contrato.fecha_entrega && p.contrato.estatus === 'vigente'">
                                <div class="flex items-end gap-2">
                                    <label class="text-xs text-gray-500">Fecha de entrega<input type="date" x-model="entregaFecha" :max="hoy" class="campo"></label>
                                    <button @click="registrarEntrega()" :disabled="ocupado" class="px-3 py-2 text-sm rounded-lg bg-[#0f766e] text-white disabled:opacity-50"><i class="fas fa-key mr-1"></i> Registrar entrega</button>
                                </div>
                            </template>
                            <p x-show="p.contrato.estatus === 'borrador'" class="text-xs text-gray-500">La entrega se registra después de firmar el contrato.</p>
                        </div>
                    </div>

                    {{-- Calendario --}}
                    <div x-show="tab === 'calendario'" class="bg-white rounded-xl border border-gray-200 p-5">
                        <h2 class="font-semibold text-[#0f766e] mb-1"><i class="fas fa-list-ol mr-1"></i> Calendario de rentas</h2>
                        <p class="text-xs text-gray-500 mb-3">Con las condiciones guardadas. La cobranza (siguiente fase) convertirá cada renglón en un cargo por cobrar.</p>
                        <div class="overflow-x-auto max-h-[520px]">
                            <table class="w-full text-sm">
                                <thead class="text-xs text-gray-500 bg-gray-50 sticky top-0"><tr><th class="px-2 py-1.5 text-left">#</th><th class="px-2 py-1.5 text-left">Periodo</th><th class="px-2 py-1.5 text-left">Pago</th>
                                    <th class="px-2 py-1.5 text-right">Renta</th><th class="px-2 py-1.5 text-right">Mant.</th><th class="px-2 py-1.5 text-right">IVA</th><th class="px-2 py-1.5 text-right">Total</th><th class="px-2 py-1.5 text-left"></th></tr></thead>
                                <tbody>
                                    <template x-for="r in p.calculo.calendario" :key="r.numero">
                                        <tr class="border-b" :class="r.ajuste ? 'bg-amber-50' : ''">
                                            <td class="px-2 py-1" x-text="r.numero"></td>
                                            <td class="px-2 py-1 whitespace-nowrap" x-text="fecha(r.desde) + ' – ' + fecha(r.hasta)"></td>
                                            <td class="px-2 py-1" x-text="fecha(r.pago)"></td>
                                            <td class="px-2 py-1 text-right" x-text="dinero2(r.renta)"></td>
                                            <td class="px-2 py-1 text-right" x-text="r.mantenimiento ? dinero2(r.mantenimiento) : '—'"></td>
                                            <td class="px-2 py-1 text-right" x-text="r.iva ? dinero2(r.iva) : '—'"></td>
                                            <td class="px-2 py-1 text-right font-semibold" x-text="dinero2(r.total)"></td>
                                            <td class="px-2 py-1 text-xs text-amber-700" x-text="r.ajuste || ''"></td>
                                        </tr>
                                    </template>
                                </tbody>
                                <tfoot><tr class="font-semibold"><td colspan="6" class="px-2 py-2 text-right">Valor del contrato</td><td class="px-2 py-2 text-right" x-text="dinero2(p.calculo.valor_contrato)"></td><td></td></tr></tfoot>
                            </table>
                        </div>
                    </div>

                    {{-- Historial --}}
                    <div x-show="tab === 'historial'" class="bg-white rounded-xl border border-gray-200 p-5">
                        <template x-for="h in p.historial" :key="h.fecha + h.accion + h.comentario">
                            <div class="py-2 border-b text-sm">
                                <div class="flex justify-between"><b x-text="h.accion"></b><span class="text-xs text-gray-400" x-text="h.fecha + ' · ' + h.usuario"></span></div>
                                <div class="text-gray-600" x-text="(h.de ? cat.estatus[h.de]?.nombre + ' → ' + cat.estatus[h.a]?.nombre + '. ' : '') + (h.comentario || '')"></div>
                            </div>
                        </template>
                    </div>
                </div>

                {{-- Panel lateral --}}
                <aside class="space-y-4">
                    <section class="bg-white rounded-xl border border-gray-200 p-5 space-y-3">
                        <h2 class="font-semibold text-gray-800"><i class="fas fa-flag mr-1"></i> Estatus</h2>
                        <template x-if="p.contrato.estatus === 'borrador'">
                            <div class="space-y-2">
                                <div x-show="p.faltantes.length" class="text-xs bg-amber-50 border border-amber-200 rounded-lg p-2 text-amber-800">
                                    <div class="font-semibold mb-1">Para firmar falta:</div>
                                    <ul class="list-disc ml-4 space-y-0.5"><template x-for="f in p.faltantes"><li x-text="f"></li></template></ul>
                                </div>
                                <label class="block text-xs text-gray-500">Fecha de firma<input type="date" x-model="firma.fecha_firma" :max="hoy" class="campo"></label>
                                <button @click="firmar()" :disabled="ocupado || p.faltantes.length > 0" class="w-full px-3 py-2 text-sm rounded-lg bg-[#0f766e] text-white font-semibold disabled:opacity-40"><i class="fas fa-file-signature mr-1"></i> Firmar contrato</button>
                                <p class="text-xs text-gray-500">Guarda los cambios antes de firmar. Al firmar, el inmueble queda rentado.</p>
                                <button @click="cancelar()" :disabled="ocupado" class="w-full px-3 py-1.5 text-xs rounded-lg border border-red-200 text-red-700 hover:bg-red-50">Cancelar borrador</button>
                            </div>
                        </template>
                        <template x-if="p.contrato.estatus === 'vigente'">
                            <div class="space-y-2">
                                <p class="text-sm">Firmado el <b x-text="fecha(p.contrato.fecha_firma)"></b>.
                                    <span x-show="p.calculo.dias_para_vencer !== null" :class="p.calculo.dias_para_vencer <= 60 ? 'text-amber-700 font-semibold' : 'text-gray-600'"
                                          x-text="p.calculo.dias_para_vencer >= 0 ? 'Vence en ' + p.calculo.dias_para_vencer + ' días.' : 'Venció hace ' + (-p.calculo.dias_para_vencer) + ' días.'"></span></p>
                                <button x-show="!term.abierto" @click="term.abierto = true" class="w-full px-3 py-2 text-sm rounded-lg border border-gray-300 hover:bg-gray-50"><i class="fas fa-door-open mr-1"></i> Terminar contrato</button>
                                <div x-show="term.abierto" x-cloak class="space-y-2 bg-gray-50 rounded-lg p-3">
                                    <label class="block text-xs text-gray-500">Fecha<input type="date" x-model="term.fecha" class="campo"></label>
                                    <label class="block text-xs text-gray-500">Motivo<select x-model="term.motivo" class="campo">
                                        <template x-for="(m, k) in cat.motivos" :key="k"><option :value="k" x-text="m"></option></template></select></label>
                                    <textarea x-model="term.comentario" rows="2" placeholder="Comentario" class="campo"></textarea>
                                    <p class="text-xs text-gray-500">El inmueble vuelve a estar disponible para renta. La devolución del depósito y la revisión del inventario se llevan en la fase de operación.</p>
                                    <button @click="terminar()" :disabled="ocupado" class="w-full px-3 py-2 text-sm rounded-lg bg-gray-800 text-white disabled:opacity-50">Terminar</button>
                                </div>
                            </div>
                        </template>
                        <template x-if="['terminado', 'cancelado'].includes(p.contrato.estatus)">
                            <p class="text-sm text-gray-600"><span x-text="p.contrato.estatus === 'terminado' ? 'Terminado el ' + fecha(p.contrato.fecha_terminacion) + ': ' + (cat.motivos[p.contrato.motivo_terminacion] || '') + '.' : 'Cancelado.'"></span>
                                <span x-text="p.contrato.comentario_terminacion || ''"></span></p>
                        </template>
                    </section>

                    <section class="bg-white rounded-xl border border-gray-200 p-5 text-sm space-y-1.5">
                        <h2 class="font-semibold text-gray-800 mb-2"><i class="fas fa-calculator mr-1"></i> Importes</h2>
                        <div class="flex justify-between"><span class="text-gray-500">Renta</span><span x-text="dinero2(vista().renta)"></span></div>
                        <div class="flex justify-between" x-show="vista().mant"><span class="text-gray-500">Mantenimiento</span><span x-text="dinero2(vista().mant)"></span></div>
                        <div class="flex justify-between"><span class="text-gray-500" x-text="vista().iva ? 'IVA 16 % sobre ' + dinero2(vista().gravado) : 'IVA'"></span><span x-text="vista().iva ? dinero2(vista().iva) : 'Exento'"></span></div>
                        <div class="flex justify-between border-t pt-1.5 font-semibold"><span>Total mensual</span><span x-text="dinero2(vista().total)"></span></div>
                        <div class="flex justify-between"><span class="text-gray-500">Depósito</span><span x-text="dinero2(e.deposito_monto)"></span></div>
                        <div class="flex justify-between"><span class="text-gray-500">Valor del contrato</span><span x-text="dinero2(p.calculo.valor_contrato) + ' · ' + p.calculo.meses + ' meses'"></span></div>
                        <p x-show="cambiosSinGuardar()" class="text-xs text-amber-700"><i class="fas fa-info-circle"></i> Hay cambios sin guardar: el calendario y el valor se actualizan al guardar.</p>
                    </section>

                    <section class="rounded-xl border p-4 text-xs space-y-1" :class="p.calculo.pld.requiere_aviso ? 'bg-red-50 border-red-200 text-red-800' : (p.calculo.pld.requiere_identificacion ? 'bg-amber-50 border-amber-200 text-amber-800' : 'bg-white border-gray-200 text-gray-600')">
                        <div class="font-semibold text-sm"><i class="fas fa-balance-scale mr-1"></i> Ley Antilavado (art. 17 fr. XV)</div>
                        <div>Identificación del inquilino desde <b x-text="dinero(p.calculo.pld.umbral_identificacion)"></b> al mes; aviso al SAT desde <b x-text="dinero(p.calculo.pld.umbral_aviso)"></b> al mes (UMA <span x-text="p.calculo.pld.uma"></span>).</div>
                        <div x-show="p.calculo.pld.requiere_aviso" class="font-semibold">Esta renta requiere aviso mensual al SAT (a más tardar el día 17 del mes siguiente).</div>
                        <div x-show="!p.calculo.pld.requiere_aviso && p.calculo.pld.requiere_identificacion" class="font-semibold">Esta renta obliga a identificar al inquilino e integrar su expediente.</div>
                        <div>No se debe recibir en efectivo <span x-text="dinero(p.calculo.pld.limite_efectivo)"></span> o más al mes.</div>
                        <label x-show="p.calculo.pld.requiere_aviso" class="block text-xs mt-1">Último aviso presentado<input type="date" x-model="e.fecha_aviso_pld" class="campo"></label>
                    </section>
                </aside>
            </div>
        </template>
    </main>
</div>

<script>
function fichaRenta(paquete, nuevo, disponibles, inquilinos, cat, usuarios) {
    const fmt = new Intl.NumberFormat('es-MX', { style: 'currency', currency: 'MXN' });
    const fmt0 = new Intl.NumberFormat('es-MX', { style: 'currency', currency: 'MXN', maximumFractionDigits: 0 });
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
    const hoy = new Date().toISOString().slice(0, 10);
    const masMeses = (f, n) => { const d = new Date(f + 'T12:00:00'); const dia = d.getDate(); d.setDate(1); d.setMonth(d.getMonth() + n);
        d.setDate(Math.min(dia, new Date(d.getFullYear(), d.getMonth() + 1, 0).getDate())); return d.toISOString().slice(0, 10); };
    const menosDia = f => { const d = new Date(f + 'T12:00:00'); d.setDate(d.getDate() - 1); return d.toISOString().slice(0, 10); };
    const pedir = async (url, metodo, cuerpo, esForm = false) => {
        const r = await fetch(url, { method: metodo, credentials: 'same-origin',
            headers: Object.assign({ 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf }, esForm ? {} : { 'Content-Type': 'application/json' }),
            body: cuerpo ? (esForm ? cuerpo : JSON.stringify(cuerpo)) : undefined });
        return { ok: r.ok, status: r.status, data: await r.json().catch(() => ({})) };
    };
    const num = v => v === '' || v === null || v === undefined ? 0 : Number(v);
    const editable = c => ({
        inquilino_id: c.inquilino_id, responsable_id: c.responsable_id ?? '', fecha_inicio: c.fecha_inicio ?? '', fecha_fin: c.fecha_fin ?? '',
        plazo_meses: c.plazo_meses, renovacion_automatica: !!c.renovacion_automatica, uso: c.uso, renta_mensual: num(c.renta_mensual),
        amueblado: !!c.amueblado, renta_muebles: num(c.renta_muebles), cuota_mantenimiento: num(c.cuota_mantenimiento), dia_pago: c.dia_pago,
        dias_gracia: c.dias_gracia, moratorio_pct: num(c.moratorio_pct), incremento_tipo: c.incremento_tipo, incremento_pct: num(c.incremento_pct),
        deposito_meses: num(c.deposito_meses), deposito_monto: num(c.deposito_monto), garantia_tipo: c.garantia_tipo,
        fiador: Object.assign({ nombre: '', telefono: '', domicilio: '', inmueble_garantia: '', folio_registro: '' }, c.fiador || {}),
        poliza: Object.assign({ empresa: '', numero: '', vigencia: '', costo: '' }, c.poliza || {}),
        penalizacion_meses: num(c.penalizacion_meses), uso_permitido: c.uso_permitido ?? '', servicios: Object.assign({}, c.servicios || {}),
        ocupantes: c.ocupantes ?? '', mascotas: !!c.mascotas, fecha_aviso_pld: c.fecha_aviso_pld ?? '', notas: c.notas ?? '',
    });
    const inquilinoEditable = q => Object.fromEntries(Object.entries(q || {}).map(([k, v]) => [k, v ?? '']));

    return {
        p: paquete, disponibles, inquilinos, cat, usuarios, hoy, errores: [], ocupado: false, tab: 'condiciones',
        e: paquete ? editable(paquete.contrato) : {},
        base: paquete ? JSON.stringify(editable(paquete.contrato)) : '',
        q: paquete ? inquilinoEditable(paquete.inquilino) : {},
        inv: paquete ? paquete.inventario.map(r => Object.assign({}, r, { estado_devolucion: r.estado_devolucion || '', notas: r.notas || '' })) : [],
        firma: { fecha_firma: hoy }, entregaFecha: hoy,
        term: { abierto: false, fecha: hoy, motivo: 'vencimiento', comentario: '' },
        n: { inmueble_id: nuevo?.inmueble_id || '', inquilino_id: '', responsable_id: '', renta_mensual: '', fecha_inicio: '', plazo_meses: 12,
            nuevo: { tipo_persona: 'fisica', nombre: '', rfc: '', telefono: '', email: '' } },
        init() {
            if (!this.p) {
                const d = new Date(); d.setDate(1); d.setMonth(d.getMonth() + 1);
                this.n.fecha_inicio = d.toISOString().slice(0, 10);
                if (this.n.inmueble_id) this.elegirInmueble();
            } else if (this.p.faltantes.length && this.p.faltantes.every(f => f.startsWith('Expediente'))) this.tab = 'expediente';
        },
        dinero(v) { return v === null || v === undefined || v === '' ? '—' : fmt0.format(v); },
        dinero2(v) { return fmt.format(+v || 0); },
        fecha(v) { return v ? v.split('-').reverse().join('/') : ''; },
        editable() { return this.p && this.p.contrato.estatus === 'borrador'; },
        cambiosSinGuardar() { return this.p && JSON.stringify(this.e) !== this.base; },
        pestanas() {
            const docs = this.p.faltantes.filter(f => f.startsWith('Expediente')).length;
            return [['condiciones', 'fa-file-contract', 'Condiciones'], ['inquilino', 'fa-user-shield', 'Inquilino y garantía'],
                ['expediente', 'fa-folder-open', 'Expediente', docs], ['entrega', 'fa-clipboard-check', 'Entrega'],
                ['calendario', 'fa-list-ol', 'Calendario'], ['historial', 'fa-history', 'Historial']];
        },
        /** Importes con lo capturado (antes de guardar), con las mismas reglas que el servidor. */
        vista() {
            const e = this.e, renta = num(e.renta_mensual), mant = num(e.cuota_mantenimiento);
            const muebles = e.amueblado ? Math.min(num(e.renta_muebles), renta) : 0;
            const gravado = e.uso === 'comercial' ? renta + mant : muebles;
            const iva = Math.round(gravado * 16) / 100;
            return { renta, mant, gravado, iva, total: renta + mant + iva };
        },
        notaIva() {
            if (this.e.uso === 'comercial') return 'Uso comercial: la renta y el mantenimiento causan IVA 16 %.';
            return this.e.amueblado ? 'Casa habitación amueblada: solo la parte de los muebles causa IVA 16 %.' : 'Casa habitación: la renta está exenta de IVA.';
        },
        recalcularFin() { if (this.e.fecha_inicio && +this.e.plazo_meses > 0) this.e.fecha_fin = menosDia(masMeses(this.e.fecha_inicio, +this.e.plazo_meses)); },
        elegirInmueble() { const i = this.disponibles.find(x => String(x.id) === String(this.n.inmueble_id)); if (i && i.renta) this.n.renta_mensual = i.renta; },
        docs(k) { return this.p.documentos.filter(d => d.tipo === k); },
        aplicaDoc(k, d) {
            if (d.moral && this.q.tipo_persona !== 'moral') return this.docs(k).length > 0;
            if (d.garantia && !d.garantia.includes(this.e.garantia_tipo)) return this.docs(k).length > 0;
            return true;
        },
        requerido(k, d) { return d.obligatorio || (d.moral && this.q.tipo_persona === 'moral'); },
        falla(r) {
            this.errores = r.data.errors ? Object.values(r.data.errors).flat() : [r.data.message || 'Ocurrió un error'];
            window.scrollTo({ top: 0, behavior: 'smooth' });
        },
        aviso(texto, clase = 'bg-green-600') {
            const t = document.createElement('div');
            t.className = 'fixed top-20 right-4 z-[99999] px-4 py-3 rounded-lg shadow-lg text-white text-sm ' + clase;
            t.textContent = texto; document.body.appendChild(t); setTimeout(() => t.remove(), 4500);
        },
        aplicar(data) {
            if (!data.contrato) return;
            const pendientes = this.cambiosSinGuardar() ? JSON.parse(JSON.stringify(this.e)) : null;
            this.p = Object.assign({}, this.p, data);
            this.base = JSON.stringify(editable(this.p.contrato));
            this.e = pendientes && this.p.contrato.estatus === 'borrador' ? pendientes : editable(this.p.contrato);
            this.q = inquilinoEditable(this.p.inquilino);
            this.inv = this.p.inventario.map(r => Object.assign({}, r, { estado_devolucion: r.estado_devolucion || '', notas: r.notas || '' }));
        },
        async enviar(url, metodo, cuerpo, mensaje = null) {
            this.ocupado = true; this.errores = [];
            const r = await pedir(url, metodo, cuerpo);
            this.ocupado = false;
            if (!r.ok) { this.falla(r); return null; }
            this.aplicar(r.data);
            if (mensaje !== false) this.aviso(mensaje || r.data.message || 'Listo');
            return r.data;
        },
        cuerpo() {
            const c = JSON.parse(JSON.stringify(this.e));
            for (const k of ['responsable_id', 'fecha_aviso_pld', 'ocupantes', 'uso_permitido', 'notas']) if (c[k] === '') c[k] = null;
            for (const k of ['fiador', 'poliza']) c[k] = Object.fromEntries(Object.entries(c[k]).map(([x, v]) => [x, v === '' ? null : v]));
            if (!this.editable()) return { responsable_id: c.responsable_id, notas: c.notas, fecha_aviso_pld: c.fecha_aviso_pld };
            return c;
        },
        async guardar() {
            const d = await this.enviar(`/inmobiliaria/rentas/${this.p.contrato.id}`, 'PUT', this.cuerpo());
            if (d) { this.e = editable(this.p.contrato); this.base = JSON.stringify(this.e); }
            return d;
        },
        async crear() {
            const n = this.n, nulo = v => v === '' ? null : v;
            const cuerpo = { inmueble_id: nulo(n.inmueble_id), inquilino_id: nulo(n.inquilino_id), responsable_id: nulo(n.responsable_id),
                renta_mensual: nulo(n.renta_mensual), fecha_inicio: nulo(n.fecha_inicio), plazo_meses: nulo(n.plazo_meses) };
            if (!n.inquilino_id) cuerpo.nuevo_inquilino = Object.fromEntries(Object.entries(n.nuevo).map(([k, v]) => [k, nulo(v)]));
            this.ocupado = true; this.errores = [];
            const r = await pedir('/inmobiliaria/rentas', 'POST', cuerpo);
            this.ocupado = false;
            if (!r.ok) return this.falla(r);
            location.href = r.data.url;
        },
        async guardarInquilino() {
            const c = Object.fromEntries(Object.entries(this.q).map(([k, v]) => [k, v === '' ? null : v]));
            c.arrendamiento_id = this.p.contrato.id;
            const d = await this.enviar(`/inmobiliaria/rentas/inquilinos/${this.q.id}`, 'PUT', c);
            if (d?.inquilino) { const i = this.inquilinos.findIndex(x => x.id === d.inquilino.id); if (i >= 0) this.inquilinos[i] = Object.assign({}, this.inquilinos[i], d.inquilino); }
        },
        async cambiarInquilino() {
            if (String(this.e.inquilino_id) === String(this.p.contrato.inquilino_id)) return;
            if (!confirm('¿Cambiar el inquilino del contrato? Se guardan también los demás cambios.')) { this.e.inquilino_id = this.p.contrato.inquilino_id; return; }
            await this.guardar();
        },
        async firmar() {
            if (this.cambiosSinGuardar() && !(await this.guardar())) return;
            if (this.p.faltantes.length) return this.aviso('Completa lo que falta para firmar', 'bg-red-600');
            if (!confirm(`¿Firmar el contrato ${this.p.contrato.folio}? El inmueble quedará rentado y las condiciones ya no se podrán cambiar.`)) return;
            await this.enviar(`/inmobiliaria/rentas/${this.p.contrato.id}/firmar`, 'POST', { fecha_firma: this.firma.fecha_firma });
        },
        async terminar() {
            if (!confirm('¿Terminar el contrato? El inmueble volverá a estar disponible para renta.')) return;
            const d = await this.enviar(`/inmobiliaria/rentas/${this.p.contrato.id}/terminar`, 'POST',
                { fecha: this.term.fecha, motivo: this.term.motivo, comentario: this.term.comentario || null });
            if (d) this.term.abierto = false;
        },
        async cancelar() {
            const motivo = prompt('¿Por qué se cancela el borrador?');
            if (!motivo) return;
            await this.enviar(`/inmobiliaria/rentas/${this.p.contrato.id}/cancelar`, 'POST', { motivo });
        },
        async registrarEntrega() {
            await this.enviar(`/inmobiliaria/rentas/${this.p.contrato.id}/entrega`, 'POST', { fecha: this.entregaFecha });
        },
        plantilla() {
            const base = [['Acceso', 'Puerta principal con chapa y llaves'], ['Acceso', 'Control de portón / cochera'], ['Sala-comedor', 'Ventanas y cortinas'],
                ['Sala-comedor', 'Contactos y apagadores'], ['Cocina', 'Tarja y llave mezcladora'], ['Cocina', 'Estufa / parrilla'], ['Cocina', 'Campana'],
                ['Baño', 'WC'], ['Baño', 'Lavabo y regadera'], ['Recámaras', 'Closets y puertas'], ['Patio de servicio', 'Lavadero'],
                ['Instalaciones', 'Boiler / calentador'], ['Instalaciones', 'Medidores de luz y agua'], ['General', 'Pintura y muros'], ['General', 'Pisos']];
            this.inv = base.map(([area, elemento]) => ({ area, elemento, cantidad: 1, estado_entrega: 'bueno', estado_devolucion: '', notas: '' }));
        },
        async guardarInventario() {
            await this.enviar(`/inmobiliaria/rentas/${this.p.contrato.id}/inventario`, 'PUT',
                { filas: this.inv.map(r => Object.assign({}, r, { estado_devolucion: r.estado_devolucion || null, notas: r.notas || null, cantidad: +r.cantidad || 1 })) });
        },
        async subir(ev, tipo) {
            const files = [...ev.target.files]; ev.target.value = '';
            if (!files.length) return;
            const fd = new FormData(); fd.append('tipo', tipo); files.forEach(f => fd.append('archivos[]', f));
            this.ocupado = true;
            const r = await pedir(`/inmobiliaria/rentas/${this.p.contrato.id}/documentos`, 'POST', fd, true);
            this.ocupado = false;
            if (r.status === 413) return this.aviso('Los archivos superan el límite del servidor', 'bg-red-600');
            if (!r.ok) return this.aviso(Object.values(r.data.errors || {}).flat().join(' ') || r.data.message || 'Error al subir', 'bg-red-600');
            this.aplicar(r.data); this.aviso('Documento agregado');
        },
        async quitarDoc(a) {
            if (confirm(`¿Eliminar ${a.nombre}?`)) await this.enviar(`/inmobiliaria/rentas/documentos/${a.id}`, 'DELETE', null);
        },
    };
}
</script>
@endsection
