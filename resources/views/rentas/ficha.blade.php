@extends('layouts.navigation')
@section('title', $paquete ? 'Renta ' . $paquete['contrato']['folio'] : 'Nuevo contrato de renta')

@section('content')
<style>[x-cloak]{display:none!important}.campo{margin-top:.25rem;width:100%;border:1px solid #d1d5db;border-radius:.5rem;padding:.5rem;font-size:.875rem;background:#fff;color:#1f2937}.campo:disabled{background:#f3f4f6;color:#6b7280}</style>
<div class="min-h-screen bg-gray-50 text-gray-800 pt-2"
     x-data="fichaRenta(@js($paquete), @js($nuevo), @js($disponibles), @js($inquilinos), @js($catalogos), @js($usuarios), @js($cuentas), @js($series), @js($proveedores))">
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
                        <p class="text-xs text-gray-500 mb-3">Con las condiciones guardadas. Al firmar, cada renglón se vuelve un cargo por cobrar (pestaña Cobranza).</p>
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

                    {{-- Cobranza --}}
                    <div x-show="tab === 'cobranza'" class="space-y-4">
                        <template x-if="!p.cobranza">
                            <div class="bg-white rounded-xl border border-gray-200 p-5 text-sm text-gray-500">La cobranza empieza al firmar el contrato: el calendario se vuelve cargos y aquí se registran los cobros y las facturas.</div>
                        </template>
                        <template x-if="p.cobranza">
                            <div class="space-y-4">
                                <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                                    <template x-for="k in resumenCobranza()" :key="k.t">
                                        <div class="bg-white rounded-xl border border-gray-200 p-3">
                                            <div class="text-xs text-gray-500" x-text="k.t"></div>
                                            <div class="text-lg font-bold mt-0.5" :style="k.c ? 'color:' + k.c : ''" x-text="k.v"></div>
                                            <div class="text-[11px] text-gray-400" x-text="k.n"></div>
                                        </div>
                                    </template>
                                </div>

                                <div class="bg-white rounded-xl border border-gray-200 p-4 flex flex-wrap items-end gap-2">
                                    <button @click="abrirCobro()" :disabled="ocupado" class="px-3 py-2 text-sm rounded-lg bg-[#0f766e] text-white font-semibold disabled:opacity-50"><i class="fas fa-hand-holding-usd mr-1"></i> Registrar cobro</button>
                                    <button @click="cargo.abierto = !cargo.abierto; cobro.abierto = false" class="px-3 py-2 text-sm rounded-lg border border-gray-300 hover:bg-gray-50"><i class="fas fa-plus mr-1"></i> Cargo extra</button>
                                    <button x-show="p.cobranza.moratorios.length" @click="cargarMoratorios()" :disabled="ocupado" class="px-3 py-2 text-sm rounded-lg border border-red-200 text-red-700 hover:bg-red-50">
                                        <i class="fas fa-percent mr-1"></i> Cargar moratorios (<span x-text="dinero2(p.cobranza.totales.moratorio_estimado)"></span>)</button>
                                    <a :href="p.cobranza.estado_cuenta" target="_blank" class="px-3 py-2 text-sm rounded-lg border border-gray-300 hover:bg-gray-50"><i class="fas fa-print mr-1"></i> Estado de cuenta</a>
                                    <label class="text-xs text-gray-500 ml-auto">Serie de facturación
                                        <select x-model="serie" @change="guardarSerie()" class="campo !w-44">
                                            <option value="">La primera activa</option>
                                            <template x-for="s in series" :key="s.id"><option :value="String(s.id)" x-text="s.serie" :selected="String(s.id) === serie"></option></template>
                                        </select></label>
                                </div>
                                <p x-show="!p.cobranza.cuenta_predial && p.cobranza.cargos.some(c => c.tipo === 'renta')" class="text-xs text-amber-700 -mt-2">
                                    El inmueble no tiene cuenta predial: captúrala en su ficha para que vaya en el CFDI de la renta.</p>

                                {{-- Registrar cobro --}}
                                <div x-show="cobro.abierto" x-cloak class="bg-white rounded-xl border-2 border-[#0f766e] p-4 space-y-3">
                                    <h3 class="font-semibold text-[#0f766e]">Registrar cobro</h3>
                                    <div class="grid sm:grid-cols-3 gap-3">
                                        <label class="text-xs text-gray-500">Fecha<input type="date" x-model="cobro.fecha" :max="hoy" class="campo"></label>
                                        <label class="text-xs text-gray-500">Monto<input type="number" step="0.01" min="0" x-model="cobro.monto" class="campo"></label>
                                        <label class="text-xs text-gray-500">Forma<select x-model="cobro.forma" class="campo">
                                            <template x-for="(f, k) in cat.formas_cobro" :key="k"><option x-show="!f.interna" :disabled="f.interna" :value="k" x-text="f.nombre"></option></template></select></label>
                                        <label class="text-xs text-gray-500">Referencia<input x-model="cobro.referencia" maxlength="120" class="campo" placeholder="Folio SPEI, núm. de cheque…"></label>
                                        <label class="text-xs text-gray-500 sm:col-span-2">Cuenta donde entró <span class="text-gray-400">(genera el depósito pendiente en Tesorería)</span><select x-model="cobro.cuenta_bancaria_id" class="campo">
                                            <option value="">Sin cuenta (no genera depósito)</option>
                                            <template x-for="c in cuentas" :key="c.id"><option :value="c.id" x-text="c.nombre"></option></template></select></label>
                                        <label class="text-xs text-gray-500 sm:col-span-3">Notas<input x-model="cobro.notas" maxlength="1000" class="campo"></label>
                                    </div>
                                    <p class="text-xs text-gray-500" x-text="sel.length ? 'Se aplica a los ' + sel.length + ' cargo(s) marcados, en el orden de la tabla (saldo ' + dinero2(saldoSel()) + ').' : 'Se aplica automáticamente del cargo más antiguo al más nuevo. Para elegir, marca los cargos en la tabla.'"></p>
                                    <p x-show="cobro.forma === 'efectivo'" class="text-xs text-amber-700">Ley Antilavado: el efectivo por el uso de un inmueble no puede llegar a <span x-text="dinero(p.calculo.pld.limite_efectivo)"></span> al mes.</p>
                                    <div class="flex gap-2">
                                        <button @click="registrarCobro()" :disabled="ocupado" class="px-4 py-2 text-sm rounded-lg bg-[#0f766e] text-white font-semibold disabled:opacity-50">Guardar cobro</button>
                                        <button @click="cobro.abierto = false" class="px-3 py-2 text-sm rounded-lg border border-gray-300">Cerrar</button>
                                    </div>
                                </div>

                                {{-- Cargo extra --}}
                                <div x-show="cargo.abierto" x-cloak class="bg-white rounded-xl border-2 border-gray-300 p-4 space-y-3">
                                    <h3 class="font-semibold text-gray-800">Cargo extra</h3>
                                    <div class="grid sm:grid-cols-4 gap-3">
                                        <label class="text-xs text-gray-500">Tipo<select x-model="cargo.tipo" class="campo">
                                            <option value="servicio">Servicio</option><option value="penalizacion">Penalización</option><option value="otro">Otro cargo</option></select></label>
                                        <label class="text-xs text-gray-500 sm:col-span-3">Concepto<input x-model="cargo.concepto" maxlength="250" class="campo" placeholder="Recibo de agua de marzo, reparación por daño…"></label>
                                        <label class="text-xs text-gray-500">Importe sin IVA<input type="number" step="0.01" min="0" x-model="cargo.importe" class="campo"></label>
                                        <label class="text-xs text-gray-500">Vence<input type="date" x-model="cargo.fecha_vencimiento" class="campo"></label>
                                        <label class="text-xs text-gray-600 flex items-center gap-2 mt-5"><input type="checkbox" x-model="cargo.gravado"> Causa IVA 16 %</label>
                                    </div>
                                    <div class="flex gap-2">
                                        <button @click="registrarCargo()" :disabled="ocupado" class="px-4 py-2 text-sm rounded-lg bg-[#083CAE] text-white font-semibold disabled:opacity-50">Guardar cargo</button>
                                        <button @click="cargo.abierto = false" class="px-3 py-2 text-sm rounded-lg border border-gray-300">Cerrar</button>
                                    </div>
                                </div>

                                {{-- Cargos --}}
                                <div class="bg-white rounded-xl border border-gray-200">
                                    <div class="p-3 border-b flex flex-wrap items-center gap-3">
                                        <h3 class="font-semibold text-gray-800"><i class="fas fa-file-invoice-dollar mr-1"></i> Cargos</h3>
                                        <label class="text-xs text-gray-500 flex items-center gap-1"><input type="checkbox" x-model="verTodos"> Ver pagados, futuros y cancelados</label>
                                        <button x-show="!p.cobranza.cargos.length" @click="generarCargos()" class="ml-auto text-xs px-3 py-1.5 rounded-lg border border-gray-300">Generar cargos del calendario</button>
                                    </div>
                                    <div class="overflow-x-auto max-h-[560px]">
                                        <table class="w-full text-sm">
                                            <thead class="text-xs text-gray-500 bg-gray-50 sticky top-0 z-10"><tr><th class="px-2 py-1.5"></th><th class="px-2 py-1.5 text-left">Concepto</th><th class="px-2 py-1.5 text-left">Vence</th>
                                                <th class="px-2 py-1.5 text-right">Total</th><th class="px-2 py-1.5 text-right">Pagado</th><th class="px-2 py-1.5 text-right">Saldo</th><th class="px-2 py-1.5 text-left">Estado</th><th class="px-2 py-1.5 text-left">Factura</th><th></th></tr></thead>
                                            <tbody>
                                                <template x-for="c in cargosVisibles()" :key="c.id">
                                                    <tr class="border-b align-top" :class="c.cancelado ? 'opacity-50' : ''">
                                                        <td class="px-2 py-1.5"><input type="checkbox" x-show="c.saldo > 0" :checked="sel.includes(c.id)" @change="alternar(c.id)"></td>
                                                        <td class="px-2 py-1.5"><div class="font-medium" x-text="c.concepto.split(' · ')[0]"></div>
                                                            <div class="text-[11px] text-gray-500" x-text="c.concepto.split(' · ').slice(1).join(' · ')"></div>
                                                            <div class="text-[11px] text-gray-400" x-text="c.tipo_nombre + (c.iva ? ' · IVA ' + dinero2(c.iva) : (c.facturable ? ' · exento' : ''))"></div>
                                                            <div x-show="c.cancelado" class="text-[11px] text-gray-500" x-text="'Cancelado: ' + (c.motivo_cancelacion || '')"></div></td>
                                                        <td class="px-2 py-1.5 whitespace-nowrap" x-text="fecha(c.fecha_vencimiento)"></td>
                                                        <td class="px-2 py-1.5 text-right" x-text="dinero2(c.total)"></td>
                                                        <td class="px-2 py-1.5 text-right text-green-700" x-text="c.pagado ? dinero2(c.pagado) : '—'"></td>
                                                        <td class="px-2 py-1.5 text-right font-semibold" x-text="c.saldo ? dinero2(c.saldo) : '—'"></td>
                                                        <td class="px-2 py-1.5 whitespace-nowrap"><span class="text-[11px] px-2 py-0.5 rounded-full text-white" :style="'background:' + cat.estados_cargo[c.estado].color" x-text="cat.estados_cargo[c.estado].nombre"></span>
                                                            <div x-show="c.estado === 'vencido'" class="text-[11px] text-red-600" x-text="c.atraso + ' días'"></div></td>
                                                        <td class="px-2 py-1.5 whitespace-nowrap text-xs">
                                                            <template x-if="c.factura">
                                                                <div><span class="font-medium" x-text="c.factura.folio"></span> <span class="text-gray-400" x-text="c.factura.metodo"></span>
                                                                    <div x-show="c.factura.timbrada" class="text-green-700"><i class="fas fa-check-circle"></i> Timbrada</div>
                                                                    <button x-show="!c.factura.timbrada && c.factura.estatus === 1" @click="timbrar(c)" :disabled="ocupado" class="mt-0.5 px-2 py-0.5 rounded bg-[#083CAE] text-white">Timbrar</button>
                                                                    <div x-show="c.factura.estatus === 10" class="text-amber-700">Timbrando…</div></div>
                                                            </template>
                                                            <button x-show="!c.factura && c.facturable && !c.cancelado" @click="facturar(c)" :disabled="ocupado" class="px-2 py-0.5 rounded border border-[#083CAE] text-[#083CAE] hover:bg-blue-50">Facturar</button>
                                                            <span x-show="!c.facturable" class="text-gray-400">No se factura</span>
                                                        </td>
                                                        <td class="px-2 py-1.5"><button x-show="!c.cancelado && !c.pagado && !c.factura" @click="cancelarCargo(c)" class="text-gray-400 hover:text-red-600" title="Cancelar cargo"><i class="fas fa-times"></i></button></td>
                                                    </tr>
                                                </template>
                                            </tbody>
                                        </table>
                                        <p x-show="!cargosVisibles().length" class="text-sm text-gray-400 text-center py-6">Sin cargos pendientes. Marca "Ver pagados, futuros y cancelados" para ver todo.</p>
                                    </div>
                                </div>

                                {{-- Cobros --}}
                                <div class="bg-white rounded-xl border border-gray-200">
                                    <h3 class="p-3 border-b font-semibold text-gray-800"><i class="fas fa-receipt mr-1"></i> Cobros</h3>
                                    <div class="overflow-x-auto">
                                        <table class="w-full text-sm">
                                            <thead class="text-xs text-gray-500 bg-gray-50"><tr><th class="px-2 py-1.5 text-left">Recibo</th><th class="px-2 py-1.5 text-left">Fecha</th><th class="px-2 py-1.5 text-right">Monto</th>
                                                <th class="px-2 py-1.5 text-left">Forma</th><th class="px-2 py-1.5 text-left">Aplicado a</th><th class="px-2 py-1.5 text-left">Tesorería / CFDI</th><th></th></tr></thead>
                                            <tbody>
                                                <template x-for="k in p.cobranza.cobros" :key="k.id">
                                                    <tr class="border-b align-top" :class="k.anulado ? 'opacity-50' : ''">
                                                        <td class="px-2 py-1.5"><a :href="'/inmobiliaria/rentas/cobros/' + k.id + '/recibo'" target="_blank" class="text-[#083CAE] hover:underline" x-text="k.folio"></a>
                                                            <div x-show="k.anulado" class="text-[11px] text-red-600" x-text="'Anulado: ' + (k.motivo_anulacion || '')"></div></td>
                                                        <td class="px-2 py-1.5 whitespace-nowrap" x-text="fecha(k.fecha)"></td>
                                                        <td class="px-2 py-1.5 text-right font-semibold" x-text="dinero2(k.monto)"></td>
                                                        <td class="px-2 py-1.5"><div x-text="k.forma_nombre"></div><div class="text-[11px] text-gray-400" x-text="k.referencia || ''"></div></td>
                                                        <td class="px-2 py-1.5 text-xs"><template x-for="ap in k.aplicado"><div><span x-text="(ap.concepto || '').split(' · ')[0]"></span>: <b x-text="dinero2(ap.monto)"></b></div></template></td>
                                                        <td class="px-2 py-1.5 text-xs whitespace-nowrap">
                                                            <div x-show="k.deposito" x-text="k.deposito ? 'Depósito ' + k.deposito.folio + ' (' + k.deposito.estatus + ')' : ''"></div>
                                                            <div x-show="k.complemento" :class="k.complemento?.estatus === 'Timbrado' ? 'text-green-700' : 'text-amber-700'"
                                                                 x-text="k.complemento ? 'Complemento ' + k.complemento.folio + ' · ' + k.complemento.estatus : ''"></div>
                                                            <button x-show="k.admite_complemento || (k.complemento && k.complemento.estatus === 'Pendiente')" @click="complemento(k)" :disabled="ocupado"
                                                                    class="mt-0.5 px-2 py-0.5 rounded bg-[#083CAE] text-white">Timbrar complemento de pago</button>
                                                        </td>
                                                        <td class="px-2 py-1.5"><button x-show="!k.anulado" @click="anularCobro(k)" class="text-gray-400 hover:text-red-600" title="Anular cobro"><i class="fas fa-ban"></i></button></td>
                                                    </tr>
                                                </template>
                                            </tbody>
                                        </table>
                                        <p x-show="!p.cobranza.cobros.length" class="text-sm text-gray-400 text-center py-6">Todavía no hay cobros.</p>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>

                    {{-- Operación: renta vigente, ajustes y renovación --}}
                    <div x-show="tab === 'operacion'" class="space-y-4">
                        <template x-if="!p.operacion"><div class="bg-white rounded-xl border border-gray-200 p-5 text-sm text-gray-500">Los ajustes y renovaciones se registran con el contrato firmado.</div></template>
                        <template x-if="p.operacion">
                            <div class="space-y-4">
                                <div class="bg-white rounded-xl border border-gray-200 p-5">
                                    <h2 class="font-semibold text-[#0f766e] mb-2"><i class="fas fa-chart-line mr-1"></i> Renta vigente</h2>
                                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-sm" x-show="p.operacion.vigente">
                                        <div><div class="text-xs text-gray-500">Renta</div><div class="font-semibold" x-text="dinero2(p.operacion.vigente?.renta)"></div></div>
                                        <div><div class="text-xs text-gray-500">Mantenimiento</div><div class="font-semibold" x-text="dinero2(p.operacion.vigente?.mantenimiento)"></div></div>
                                        <div><div class="text-xs text-gray-500">IVA</div><div class="font-semibold" x-text="p.operacion.vigente?.iva ? dinero2(p.operacion.vigente.iva) : 'Exento'"></div></div>
                                        <div><div class="text-xs text-gray-500">Total mensual</div><div class="font-bold text-[#0f766e]" x-text="dinero2(p.operacion.vigente?.total)"></div></div>
                                    </div>
                                    <p class="text-xs text-gray-500 mt-2" x-text="'Incremento pactado: ' + cat.incrementos[p.contrato.incremento_tipo] + (p.contrato.incremento_tipo === 'fijo' ? ' (' + p.contrato.incremento_pct + ' % anual, automático en el calendario)' : '') + '. Vence el ' + fecha(p.contrato.fecha_fin) + '.'"></p>
                                </div>

                                <div x-show="p.contrato.estatus === 'vigente'" class="bg-white rounded-xl border border-gray-200 p-5 space-y-3">
                                    <div class="flex flex-wrap gap-2">
                                        <template x-for="o in [['inpc', 'fa-percentage', 'Ajuste por INPC'], ['convenio', 'fa-handshake', 'Convenio de renta'], ['renovacion', 'fa-redo', 'Renovar contrato']]" :key="o[0]">
                                            <button @click="aj.tipo = aj.tipo === o[0] ? '' : o[0]; prepararAjuste()" class="px-3 py-2 text-sm rounded-lg border"
                                                    :class="aj.tipo === o[0] ? 'bg-[#0f766e] text-white border-[#0f766e]' : 'border-gray-300 hover:bg-gray-50'"><i class="fas mr-1" :class="o[1]"></i><span x-text="o[2]"></span></button>
                                        </template>
                                    </div>
                                    <div x-show="p.operacion.sugerencia_inpc && !aj.tipo" class="text-xs p-2 rounded-lg bg-amber-50 border border-amber-200 text-amber-800"
                                         x-text="p.operacion.sugerencia_inpc ? 'Próximo ajuste por INPC: ' + fecha(p.operacion.sugerencia_inpc.fecha_aplica) + (p.operacion.sugerencia_inpc.dias < 0 ? ' (ya pasó)' : ' (en ' + p.operacion.sugerencia_inpc.dias + ' días)') + '.' : ''"></div>

                                    <div x-show="aj.tipo === 'inpc'" x-cloak class="space-y-3">
                                        <p class="text-xs text-gray-500">La renta se actualiza con la variación del INPC (INEGI) entre el mes anterior al aniversario y el mismo mes del año previo. Los valores capturados se guardan para los demás contratos.</p>
                                        <div class="grid sm:grid-cols-3 gap-3">
                                            <label class="text-xs text-gray-500">Aplica desde<input type="date" x-model="aj.fecha_aplica" class="campo"></label>
                                            <label class="text-xs text-gray-500">Mes INPC inicial<input type="month" x-model="aj.inpc_inicial_periodo" class="campo"></label>
                                            <label class="text-xs text-gray-500">INPC inicial<input type="number" step="0.0001" x-model="aj.inpc_inicial" class="campo"></label>
                                            <div></div>
                                            <label class="text-xs text-gray-500">Mes INPC final<input type="month" x-model="aj.inpc_final_periodo" class="campo"></label>
                                            <label class="text-xs text-gray-500">INPC final<input type="number" step="0.0001" x-model="aj.inpc_final" class="campo"></label>
                                        </div>
                                        <p class="text-sm" x-show="+aj.inpc_inicial > 0 && +aj.inpc_final > 0">Variación <b x-text="pctInpc().toFixed(2) + ' %'"></b>: renta <span x-text="dinero2(aj.base)"></span> → <b x-text="dinero2(aj.base * (1 + pctInpc() / 100))"></b></p>
                                    </div>
                                    <div x-show="aj.tipo === 'convenio'" x-cloak class="grid sm:grid-cols-3 gap-3">
                                        <label class="text-xs text-gray-500">Aplica desde<input type="date" x-model="aj.fecha_aplica" class="campo"></label>
                                        <label class="text-xs text-gray-500">Nueva renta mensual<input type="number" step="0.01" min="0" x-model="aj.renta_nueva" class="campo"></label>
                                        <label class="text-xs text-gray-500">Mantenimiento <span class="text-gray-400">(vacío = igual)</span><input type="number" step="0.01" min="0" x-model="aj.mantenimiento_nuevo" class="campo"></label>
                                    </div>
                                    <div x-show="aj.tipo === 'renovacion'" x-cloak class="grid sm:grid-cols-3 gap-3">
                                        <label class="text-xs text-gray-500">Meses de renovación<input type="number" min="1" max="120" x-model="aj.meses" class="campo"></label>
                                        <label class="text-xs text-gray-500">Renta desde el <span x-text="fecha(diaSiguiente(p.contrato.fecha_fin))"></span> <span class="text-gray-400">(vacío = la actual)</span><input type="number" step="0.01" min="0" x-model="aj.renta_nueva" class="campo"></label>
                                        <label class="text-xs text-gray-500">Mantenimiento <span class="text-gray-400">(vacío = igual)</span><input type="number" step="0.01" min="0" x-model="aj.mantenimiento_nuevo" class="campo"></label>
                                        <p class="sm:col-span-3 text-xs text-gray-500" x-text="'Nuevo fin: ' + fecha(menosDia(masMeses(p.contrato.fecha_inicio, +p.contrato.plazo_meses + (+aj.meses || 0)))) + '. Se generan los cargos de los meses nuevos. Imprime y firma el convenio de renovación con el inquilino.'"></p>
                                    </div>
                                    <div x-show="aj.tipo" x-cloak class="space-y-2">
                                        <label class="block text-xs text-gray-500">Motivo / notas<input x-model="aj.motivo" maxlength="1000" class="campo"></label>
                                        <p class="text-xs text-gray-500">Las rentas pendientes sin cobros ni factura se recalculan; si una renta ya cobrada o facturada sube, la diferencia queda como cargo aparte.</p>
                                        <button @click="guardarAjuste()" :disabled="ocupado" class="px-4 py-2 text-sm rounded-lg bg-[#0f766e] text-white font-semibold disabled:opacity-50">Registrar</button>
                                    </div>
                                </div>

                                <div class="bg-white rounded-xl border border-gray-200">
                                    <h3 class="p-3 border-b font-semibold text-gray-800"><i class="fas fa-history mr-1"></i> Ajustes y renovaciones</h3>
                                    <table class="w-full text-sm">
                                        <thead class="text-xs text-gray-500 bg-gray-50"><tr><th class="px-3 py-1.5 text-left">Tipo</th><th class="px-3 py-1.5 text-left">Desde</th><th class="px-3 py-1.5 text-right">Renta</th>
                                            <th class="px-3 py-1.5 text-left">Detalle</th><th></th></tr></thead>
                                        <tbody>
                                            <template x-for="(j, n) in p.operacion.ajustes" :key="j.id">
                                                <tr class="border-b align-top">
                                                    <td class="px-3 py-2" x-text="cat.tipos_ajuste[j.tipo]"></td>
                                                    <td class="px-3 py-2" x-text="fecha(j.fecha_aplica)"></td>
                                                    <td class="px-3 py-2 text-right whitespace-nowrap"><span class="text-gray-400" x-text="dinero2(j.renta_anterior)"></span> → <b x-text="dinero2(j.renta_nueva)"></b>
                                                        <div class="text-xs text-gray-500" x-show="j.porcentaje !== null" x-text="(j.porcentaje >= 0 ? '+' : '') + (+j.porcentaje).toFixed(2) + ' %'"></div></td>
                                                    <td class="px-3 py-2 text-xs text-gray-600">
                                                        <div x-show="j.tipo === 'inpc'" x-text="'INPC ' + j.inpc_inicial_periodo + ': ' + j.inpc_inicial + ' → ' + j.inpc_final_periodo + ': ' + j.inpc_final"></div>
                                                        <div x-show="j.tipo === 'renovacion'" x-text="'Fin ' + fecha(j.fecha_fin_anterior) + ' → ' + fecha(j.fecha_fin_nueva)"></div>
                                                        <div x-show="j.mantenimiento_nuevo != j.mantenimiento_anterior" x-text="'Mantenimiento ' + dinero2(j.mantenimiento_anterior) + ' → ' + dinero2(j.mantenimiento_nuevo)"></div>
                                                        <div x-text="j.motivo || ''"></div></td>
                                                    <td class="px-3 py-2"><button x-show="n === p.operacion.ajustes.length - 1 && p.contrato.estatus === 'vigente'" @click="eliminarAjuste(j)" class="text-gray-400 hover:text-red-600" title="Eliminar ajuste"><i class="fas fa-trash"></i></button></td>
                                                </tr>
                                            </template>
                                        </tbody>
                                    </table>
                                    <p x-show="!p.operacion.ajustes.length" class="text-sm text-gray-400 text-center py-5">Sin ajustes: la renta es la del contrato.</p>
                                </div>
                            </div>
                        </template>
                    </div>

                    {{-- Mantenimiento: incidencias, gastos y rentabilidad --}}
                    <div x-show="tab === 'mantenimiento'" class="space-y-4">
                        <template x-if="!p.operacion"><div class="bg-white rounded-xl border border-gray-200 p-5 text-sm text-gray-500">El mantenimiento y los gastos se registran con el contrato firmado.</div></template>
                        <template x-if="p.operacion">
                            <div class="space-y-4">
                                <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                                    <template x-for="k in [['Ingresos cobrados', dinero2(p.operacion.rentabilidad.ingresos), 'sin IVA ni depósito'], ['Gastos', dinero2(p.operacion.rentabilidad.gastos), 'del arrendador'],
                                                           ['Neto', dinero2(p.operacion.rentabilidad.neto), p.operacion.rentabilidad.meses + ' meses de contrato'],
                                                           ['Rendimiento anual', p.operacion.rentabilidad.rendimiento_anual === null ? '—' : p.operacion.rentabilidad.rendimiento_anual + ' %', 'sobre el costo ' + dinero(p.operacion.rentabilidad.costo_inmueble)]]" :key="k[0]">
                                        <div class="bg-white rounded-xl border border-gray-200 p-3"><div class="text-xs text-gray-500" x-text="k[0]"></div><div class="text-lg font-bold" x-text="k[1]"></div><div class="text-[11px] text-gray-400" x-text="k[2]"></div></div>
                                    </template>
                                </div>

                                <div class="bg-white rounded-xl border border-gray-200">
                                    <div class="p-3 border-b flex items-center gap-2">
                                        <h3 class="font-semibold text-gray-800"><i class="fas fa-tools mr-1"></i> Incidencias de mantenimiento</h3>
                                        <button @click="inc.abierto = !inc.abierto" class="ml-auto text-xs px-3 py-1.5 rounded-lg bg-[#0f766e] text-white"><i class="fas fa-plus mr-1"></i> Reportar</button>
                                    </div>
                                    <div x-show="inc.abierto" x-cloak class="p-4 border-b bg-gray-50 grid sm:grid-cols-4 gap-3">
                                        <label class="text-xs text-gray-500">Categoría<select x-model="inc.categoria" class="campo"><template x-for="(c, k) in cat.categorias_incidencia" :key="k"><option :value="k" x-text="c"></option></template></select></label>
                                        <label class="text-xs text-gray-500">Prioridad<select x-model="inc.prioridad" class="campo"><template x-for="(c, k) in cat.prioridades" :key="k"><option :value="k" x-text="c.nombre"></option></template></select></label>
                                        <label class="text-xs text-gray-500">Quién paga<select x-model="inc.paga" class="campo"><template x-for="(c, k) in cat.paga" :key="k"><option :value="k" x-text="c"></option></template></select></label>
                                        <label class="text-xs text-gray-500">Reportada el<input type="date" x-model="inc.fecha_reporte" :max="hoy" class="campo"></label>
                                        <label class="text-xs text-gray-500 sm:col-span-3">Descripción<input x-model="inc.descripcion" maxlength="3000" class="campo" placeholder="Fuga en el baño principal, no enciende el boiler…"></label>
                                        <label class="text-xs text-gray-500">Responsable<select x-model="inc.responsable_id" class="campo"><option value="">El del contrato</option><template x-for="u in usuarios" :key="u.id"><option :value="u.id" x-text="u.name"></option></template></select></label>
                                        <div class="sm:col-span-4"><button @click="reportar()" :disabled="ocupado" class="px-4 py-2 text-sm rounded-lg bg-[#0f766e] text-white font-semibold disabled:opacity-50">Guardar incidencia</button></div>
                                    </div>
                                    <div class="divide-y">
                                        <template x-for="i in p.operacion.incidencias" :key="i.id">
                                            <div class="p-3 text-sm space-y-2">
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <span class="text-[11px] px-2 py-0.5 rounded-full text-white" :style="'background:' + cat.estatus_incidencia[i.estatus].color" x-text="cat.estatus_incidencia[i.estatus].nombre"></span>
                                                    <span class="text-[11px] px-2 py-0.5 rounded-full border" :style="'color:' + cat.prioridades[i.prioridad].color + ';border-color:' + cat.prioridades[i.prioridad].color" x-text="cat.prioridades[i.prioridad].nombre"></span>
                                                    <b x-text="cat.categorias_incidencia[i.categoria]"></b>
                                                    <span class="text-xs text-gray-400" x-text="fecha(i.fecha_reporte) + (i.responsable ? ' · ' + i.responsable : '') + ' · paga ' + (i.paga === 'inquilino' ? 'el inquilino' : 'el arrendador')"></span>
                                                </div>
                                                <div class="text-gray-700" x-text="i.descripcion"></div>
                                                <div class="grid sm:grid-cols-4 gap-2 items-end">
                                                    <label class="text-xs text-gray-500">Estatus<select x-model="i.estatus" class="campo"><template x-for="(c, k) in cat.estatus_incidencia" :key="k"><option :value="k" x-text="c.nombre" :selected="k === i.estatus"></option></template></select></label>
                                                    <label class="text-xs text-gray-500">Costo<input type="number" step="0.01" min="0" x-model="i.costo" class="campo"></label>
                                                    <label class="text-xs text-gray-500">Proveedor<select x-model="i.proveedor_id" class="campo"><option value="">—</option><template x-for="v in proveedores" :key="v.id"><option :value="v.id" x-text="v.nombre" :selected="v.id == i.proveedor_id"></option></template></select></label>
                                                    <button @click="actualizarIncidencia(i)" :disabled="ocupado" class="px-3 py-2 text-xs rounded-lg border border-gray-300 hover:bg-gray-50">Guardar</button>
                                                    <label class="text-xs text-gray-500 sm:col-span-4">Solución<input x-model="i.solucion" maxlength="3000" class="campo"></label>
                                                </div>
                                                <div class="flex flex-wrap gap-2 text-xs">
                                                    <button x-show="i.paga === 'inquilino' && i.costo > 0 && !i.cargado" @click="cargarIncidencia(i)" class="px-2 py-1 rounded border border-[#083CAE] text-[#083CAE]">Cargar al inquilino</button>
                                                    <span x-show="i.cargado" class="text-green-700"><i class="fas fa-check"></i> Cargada al inquilino (pestaña Cobranza)</span>
                                                    <button x-show="i.paga === 'arrendador' && i.costo > 0 && !i.gasto_id" @click="gastoIncidencia(i)" class="px-2 py-1 rounded border border-[#083CAE] text-[#083CAE]">Registrar gasto y programar pago</button>
                                                    <span x-show="i.gasto_id" class="text-green-700"><i class="fas fa-check"></i> Registrada como gasto</span>
                                                </div>
                                            </div>
                                        </template>
                                    </div>
                                    <p x-show="!p.operacion.incidencias.length" class="text-sm text-gray-400 text-center py-5">Sin incidencias.</p>
                                </div>

                                <div class="bg-white rounded-xl border border-gray-200">
                                    <div class="p-3 border-b flex items-center gap-2">
                                        <h3 class="font-semibold text-gray-800"><i class="fas fa-receipt mr-1"></i> Gastos del inmueble</h3>
                                        <button @click="gasto.abierto = !gasto.abierto" class="ml-auto text-xs px-3 py-1.5 rounded-lg border border-gray-300"><i class="fas fa-plus mr-1"></i> Gasto</button>
                                    </div>
                                    <div x-show="gasto.abierto" x-cloak class="p-4 border-b bg-gray-50 grid sm:grid-cols-4 gap-3">
                                        <label class="text-xs text-gray-500">Fecha<input type="date" x-model="gasto.fecha" class="campo"></label>
                                        <label class="text-xs text-gray-500">Categoría<select x-model="gasto.categoria" class="campo"><template x-for="(c, k) in cat.categorias_gasto" :key="k"><option :value="k" x-text="c"></option></template></select></label>
                                        <label class="text-xs text-gray-500 sm:col-span-2">Concepto<input x-model="gasto.concepto" maxlength="250" class="campo" placeholder="Predial 2027, póliza de seguro…"></label>
                                        <label class="text-xs text-gray-500">Monto (total pagado)<input type="number" step="0.01" min="0" x-model="gasto.monto" class="campo"></label>
                                        <label class="text-xs text-gray-500 sm:col-span-2">Proveedor<select x-model="gasto.proveedor_id" class="campo"><option value="">—</option><template x-for="v in proveedores" :key="v.id"><option :value="v.id" x-text="v.nombre"></option></template></select></label>
                                        <label class="text-xs text-gray-600 flex items-center gap-2 mt-5"><input type="checkbox" x-model="gasto.programar"> Programar el pago en Tesorería</label>
                                        <label x-show="gasto.programar" class="text-xs text-gray-500">Fecha de pago<input type="date" x-model="gasto.fecha_pago" class="campo"></label>
                                        <div class="sm:col-span-4"><button @click="registrarGasto()" :disabled="ocupado" class="px-4 py-2 text-sm rounded-lg bg-[#083CAE] text-white font-semibold disabled:opacity-50">Guardar gasto</button></div>
                                    </div>
                                    <table class="w-full text-sm">
                                        <thead class="text-xs text-gray-500 bg-gray-50"><tr><th class="px-3 py-1.5 text-left">Fecha</th><th class="px-3 py-1.5 text-left">Concepto</th><th class="px-3 py-1.5 text-right">Monto</th><th class="px-3 py-1.5 text-left">Pago</th><th></th></tr></thead>
                                        <tbody>
                                            <template x-for="g in p.operacion.gastos" :key="g.id">
                                                <tr class="border-b"><td class="px-3 py-2 whitespace-nowrap" x-text="fecha(g.fecha)"></td>
                                                    <td class="px-3 py-2"><div x-text="g.concepto"></div><div class="text-xs text-gray-400" x-text="cat.categorias_gasto[g.categoria] + (g.proveedor ? ' · ' + g.proveedor : '')"></div></td>
                                                    <td class="px-3 py-2 text-right" x-text="dinero2(g.monto)"></td>
                                                    <td class="px-3 py-2 text-xs" x-text="g.pago ? g.pago.folio + ' · ' + g.pago.estatus : '—'"></td>
                                                    <td class="px-3 py-2"><button @click="eliminarGasto(g)" class="text-gray-400 hover:text-red-600" title="Eliminar"><i class="fas fa-trash"></i></button></td></tr>
                                            </template>
                                        </tbody>
                                    </table>
                                    <p x-show="!p.operacion.gastos.length" class="text-sm text-gray-400 text-center py-5">Sin gastos registrados.</p>
                                </div>
                            </div>
                        </template>
                    </div>

                    {{-- Desocupación --}}
                    <div x-show="tab === 'desocupacion'" class="space-y-4">
                        <template x-if="p.operacion && p.contrato.estatus === 'terminado'">
                            <div class="space-y-4">
                                <div class="bg-white rounded-xl border border-gray-200 p-5 space-y-3">
                                    <h2 class="font-semibold text-[#0f766e]"><span class="inline-block w-6 h-6 rounded-full bg-[#0f766e] text-white text-center text-xs leading-6 mr-1">1</span> Recepción del inmueble</h2>
                                    <p class="text-xs text-gray-500">Revisa el inventario contra la entrega: marca el estado de devolución de cada elemento en la pestaña <a href="#" @click.prevent="tab = 'entrega'" class="text-[#083CAE] underline">Entrega</a> y guárdalo.</p>
                                    <div class="grid sm:grid-cols-3 gap-3">
                                        <label class="text-xs text-gray-500">Fecha de desocupación<input type="date" x-model="des.fecha" :max="hoy" class="campo"></label>
                                        <label class="text-xs text-gray-500 sm:col-span-2">Notas (llaves, lecturas de medidores, estado general)<input x-model="des.notas" maxlength="3000" class="campo"></label>
                                    </div>
                                    <button @click="recibir()" :disabled="ocupado" class="px-4 py-2 text-sm rounded-lg bg-[#0f766e] text-white font-semibold disabled:opacity-50"
                                            x-text="p.operacion.fecha_desocupacion ? 'Actualizar recepción' : 'Registrar recepción'"></button>
                                    <p x-show="p.operacion.fecha_desocupacion" class="text-sm text-green-700"><i class="fas fa-check-circle"></i> Recibido el <span x-text="fecha(p.operacion.fecha_desocupacion)"></span>.</p>
                                </div>

                                <div class="bg-white rounded-xl border border-gray-200 p-5 space-y-3">
                                    <h2 class="font-semibold text-[#0f766e]"><span class="inline-block w-6 h-6 rounded-full bg-[#0f766e] text-white text-center text-xs leading-6 mr-1">2</span> Daños y faltantes</h2>
                                    <template x-if="p.operacion.liquidacion.danos_sugeridos.length">
                                        <ul class="text-sm list-disc ml-5"><template x-for="d in p.operacion.liquidacion.danos_sugeridos"><li x-text="d.area + ': ' + d.elemento + ' (' + cat.estados_inventario[d.estado] + ')' + (d.notas ? ' · ' + d.notas : '')"></li></template></ul>
                                    </template>
                                    <p x-show="!p.operacion.liquidacion.danos_sugeridos.length" class="text-sm text-gray-500">El inventario no tiene elementos en mal estado ni faltantes.</p>
                                    <div class="grid sm:grid-cols-4 gap-3 items-end">
                                        <label class="text-xs text-gray-500 sm:col-span-2">Concepto<input x-model="dano.concepto" maxlength="250" class="campo" placeholder="Reposición de puerta de clóset dañada…"></label>
                                        <label class="text-xs text-gray-500">Importe<input type="number" step="0.01" min="0" x-model="dano.importe" class="campo"></label>
                                        <label class="text-xs text-gray-600 flex items-center gap-2"><input type="checkbox" x-model="dano.gravado"> Causa IVA</label>
                                    </div>
                                    <button @click="cargarDano()" :disabled="ocupado" class="px-3 py-2 text-sm rounded-lg border border-gray-300 hover:bg-gray-50"><i class="fas fa-plus mr-1"></i> Cargar daño al inquilino</button>
                                </div>

                                <div class="bg-white rounded-xl border border-gray-200 p-5 space-y-3">
                                    <h2 class="font-semibold text-[#0f766e]"><span class="inline-block w-6 h-6 rounded-full bg-[#0f766e] text-white text-center text-xs leading-6 mr-1">3</span> Liquidación del depósito</h2>
                                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-sm">
                                        <div><div class="text-xs text-gray-500">Depósito recibido</div><div class="font-semibold" x-text="dinero2(p.operacion.liquidacion.recibido)"></div></div>
                                        <div><div class="text-xs text-gray-500">Aplicado a adeudos</div><div class="font-semibold" x-text="dinero2(p.operacion.liquidacion.aplicado)"></div></div>
                                        <div><div class="text-xs text-gray-500">Devuelto</div><div class="font-semibold" x-text="dinero2(p.operacion.liquidacion.devuelto)"></div></div>
                                        <div><div class="text-xs text-gray-500">Disponible</div><div class="font-bold text-[#0f766e]" x-text="dinero2(p.operacion.liquidacion.disponible)"></div></div>
                                    </div>
                                    <p class="text-sm" :class="p.operacion.liquidacion.saldo_pendiente > 0 ? 'text-red-700' : 'text-green-700'"
                                       x-text="p.operacion.liquidacion.saldo_pendiente > 0 ? 'El inquilino debe ' + dinero2(p.operacion.liquidacion.saldo_pendiente) + ' (rentas, moratorios y daños).' + (p.operacion.liquidacion.falta_cobrar > 0 ? ' Aun aplicando el depósito faltan ' + dinero2(p.operacion.liquidacion.falta_cobrar) + ': cóbralos en Cobranza.' : '') : 'El inquilino no debe nada.'"></p>
                                    <button x-show="p.operacion.liquidacion.aplicable > 0" @click="aplicarDeposito()" :disabled="ocupado" class="px-4 py-2 text-sm rounded-lg bg-[#083CAE] text-white font-semibold disabled:opacity-50"
                                            x-text="'Aplicar ' + dinero2(p.operacion.liquidacion.aplicable) + ' del depósito a lo que debe'"></button>
                                    <div x-show="p.operacion.liquidacion.saldo_pendiente <= 0 && p.operacion.liquidacion.a_devolver > 0" class="grid sm:grid-cols-4 gap-3 items-end border-t pt-3">
                                        <label class="text-xs text-gray-500">Monto a devolver<input type="number" step="0.01" min="0" x-model="dev.monto" class="campo"></label>
                                        <label class="text-xs text-gray-500">Fecha de pago<input type="date" x-model="dev.fecha" class="campo"></label>
                                        <label class="text-xs text-gray-600 flex items-center gap-2"><input type="checkbox" x-model="dev.programar"> Programar en Tesorería</label>
                                        <button @click="devolverDeposito()" :disabled="ocupado || !p.operacion.fecha_desocupacion" class="px-4 py-2 text-sm rounded-lg bg-[#0f766e] text-white font-semibold disabled:opacity-40">Devolver depósito</button>
                                        <p x-show="!p.operacion.fecha_desocupacion" class="sm:col-span-4 text-xs text-amber-700">Registra primero la recepción del inmueble.</p>
                                    </div>
                                    <div x-show="p.operacion.liquidacion.devuelto > 0" class="text-sm flex items-center gap-3">
                                        <span x-text="'Devolución de ' + dinero2(p.operacion.liquidacion.devuelto) + ' el ' + fecha(p.operacion.fecha_devolucion_deposito) + (p.operacion.liquidacion.devolucion ? ' · Tesorería ' + p.operacion.liquidacion.devolucion.folio + ' (' + p.operacion.liquidacion.devolucion.estatus + ')' : '')"></span>
                                        <button @click="anularDevolucion()" class="text-xs text-red-700 underline">Anular devolución</button>
                                    </div>
                                    <p x-show="p.operacion.liquidacion.cerrada" class="text-sm font-semibold text-green-700"><i class="fas fa-check-circle"></i> Desocupación cerrada: inmueble recibido y depósito liquidado.</p>
                                </div>
                            </div>
                        </template>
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
                        <p x-show="p.operacion?.vigente && Math.abs(p.operacion.vigente.total - vista().total) > 0.01" class="text-xs text-[#0f766e] border-t pt-1.5">
                            Con ajustes, la renta actual es <b x-text="dinero2(p.operacion?.vigente?.total)"></b> al mes (pestaña Operación).</p>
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
function fichaRenta(paquete, nuevo, disponibles, inquilinos, cat, usuarios, cuentas, series, proveedores) {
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
        p: paquete, disponibles, inquilinos, cat, usuarios, cuentas, series, proveedores, hoy, errores: [], ocupado: false, tab: 'condiciones', masMeses, menosDia,
        aj: { tipo: '', fecha_aplica: '', inpc_inicial_periodo: '', inpc_inicial: '', inpc_final_periodo: '', inpc_final: '', renta_nueva: '', mantenimiento_nuevo: '', meses: 12, motivo: '', base: 0 },
        inc: { abierto: false, categoria: 'plomeria', prioridad: 'media', paga: 'arrendador', fecha_reporte: hoy, descripcion: '', responsable_id: '' },
        gasto: { abierto: false, fecha: hoy, categoria: 'predial', concepto: '', monto: '', proveedor_id: '', programar: false, fecha_pago: hoy },
        des: { fecha: paquete?.operacion?.fecha_desocupacion || hoy, notas: paquete?.operacion?.desocupacion_notas || '' },
        dano: { concepto: '', importe: '', gravado: false },
        dev: { monto: paquete?.operacion?.liquidacion.a_devolver || '', fecha: hoy, programar: true },
        cobro: { abierto: false, fecha: hoy, monto: '', forma: 'transferencia', referencia: '', cuenta_bancaria_id: '', notas: '' },
        cargo: { abierto: false, tipo: 'servicio', concepto: '', importe: '', gravado: false, fecha_vencimiento: hoy },
        sel: [], verTodos: false, serie: paquete?.cobranza?.cat_serie_id ? String(paquete.cobranza.cat_serie_id) : '',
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
            else if (this.p.cobranza && ['cobranza', 'operacion', 'mantenimiento', 'desocupacion'].includes(new URLSearchParams(location.search).get('tab'))) this.tab = new URLSearchParams(location.search).get('tab');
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
                ['calendario', 'fa-list-ol', 'Calendario'], ['cobranza', 'fa-hand-holding-usd', 'Cobranza', this.p.cobranza?.totales.rentas_vencidas || 0],
                ['operacion', 'fa-chart-line', 'Operación', this.p.operacion?.sugerencia_inpc && this.p.operacion.sugerencia_inpc.dias <= 15 ? '!' : 0],
                ['mantenimiento', 'fa-tools', 'Mantenimiento', (this.p.operacion?.incidencias || []).filter(i => cat.estatus_incidencia[i.estatus].abierta).length],
                ...(this.p.contrato.estatus === 'terminado' ? [['desocupacion', 'fa-door-closed', 'Desocupación', this.p.operacion?.liquidacion.cerrada ? 0 : '!']] : []),
                ['historial', 'fa-history', 'Historial']];
        },
        // ---------------------------------------------------------------- cobranza
        resumenCobranza() {
            const t = this.p.cobranza.totales;
            return [
                { t: 'Vencido', v: this.dinero2(t.vencido), n: t.rentas_vencidas + ' renta(s) pasado el plazo de gracia', c: t.vencido > 0 ? '#dc2626' : '#16a34a' },
                { t: 'Exigible hoy', v: this.dinero2(t.exigible), n: 'vencido + en plazo de pago' },
                { t: 'Cobrado', v: this.dinero2(t.pagado), n: 'de ' + this.dinero2(t.cargado) + ' cargado' },
                { t: 'Depósito en garantía', v: this.dinero2(t.deposito_recibido), n: 'de ' + this.dinero2(t.deposito_pactado) + ' pactado',
                  c: t.deposito_recibido < t.deposito_pactado ? '#b45309' : '' },
            ];
        },
        cargosVisibles() {
            const c = this.p.cobranza.cargos;
            return this.verTodos ? c : c.filter(x => x.saldo > 0 && (x.estado !== 'futuro' || this.sel.includes(x.id)) || (x.facturable && !x.factura && !x.cancelado && x.fecha_vencimiento <= hoy)
                || (x.factura && !x.factura.timbrada));
        },
        alternar(id) { this.sel = this.sel.includes(id) ? this.sel.filter(x => x !== id) : [...this.sel, id]; },
        saldoSel() { return this.p.cobranza.cargos.filter(c => this.sel.includes(c.id)).reduce((s, c) => s + c.saldo, 0); },
        abrirCobro() {
            this.cargo.abierto = false;
            this.cobro = Object.assign(this.cobro, { abierto: true, fecha: hoy, monto: (this.sel.length ? this.saldoSel() : this.p.cobranza.totales.exigible || '').toString() });
        },
        async registrarCobro() {
            const k = this.cobro;
            // los marcados se aplican en el orden de la tabla
            const orden = this.p.cobranza.cargos.filter(c => this.sel.includes(c.id)).map(c => c.id);
            const d = await this.enviar(`/inmobiliaria/rentas/${this.p.contrato.id}/cobros`, 'POST', { fecha: k.fecha, monto: k.monto, forma: k.forma,
                referencia: k.referencia || null, cuenta_bancaria_id: k.cuenta_bancaria_id || null, notas: k.notas || null, cargos: orden.length ? orden : null });
            if (d) { this.cobro.abierto = false; this.cobro.referencia = ''; this.cobro.notas = ''; this.sel = []; if (d.recibo) window.open(d.recibo, '_blank'); }
        },
        async registrarCargo() {
            const k = this.cargo;
            const d = await this.enviar(`/inmobiliaria/rentas/${this.p.contrato.id}/cargos`, 'POST',
                { tipo: k.tipo, concepto: k.concepto, importe: k.importe, gravado: !!k.gravado, fecha_vencimiento: k.fecha_vencimiento });
            if (d) Object.assign(this.cargo, { abierto: false, concepto: '', importe: '', gravado: false });
        },
        async cancelarCargo(c) {
            const motivo = prompt(`¿Por qué se cancela "${c.concepto}"?`);
            if (motivo) await this.enviar(`/inmobiliaria/rentas/cargos/${c.id}/cancelar`, 'POST', { motivo });
        },
        async cargarMoratorios() {
            const m = this.p.cobranza.moratorios;
            if (!confirm(`¿Cargar intereses moratorios por ${this.dinero2(this.p.cobranza.totales.moratorio_estimado)} (${m.length} renta(s) vencida(s), ${this.p.contrato.moratorio_pct} % mensual)?`)) return;
            await this.enviar(`/inmobiliaria/rentas/${this.p.contrato.id}/moratorios`, 'POST', {});
        },
        async generarCargos() { await this.enviar(`/inmobiliaria/rentas/${this.p.contrato.id}/cargos/generar`, 'POST', {}); },
        async guardarSerie() { await this.enviar(`/inmobiliaria/rentas/${this.p.contrato.id}/serie`, 'PUT', { cat_serie_id: this.serie || null }); },
        async facturar(c) {
            const metodo = c.saldo <= 0 ? 'PUE (ya está pagado)' : 'PPD (cada cobro emitirá su complemento de pago)';
            if (!confirm(`¿Crear la factura de "${c.concepto}" por ${this.dinero2(c.total)}?\nMétodo: ${metodo}.\nQueda pendiente de timbrar.`)) return;
            await this.enviar(`/inmobiliaria/rentas/cargos/${c.id}/facturar`, 'POST', { cat_serie_id: this.serie || null });
        },
        async timbrar(c) {
            if (!confirm(`¿Timbrar la factura ${c.factura.folio}? Se emite un CFDI real ante el SAT a nombre de ${this.p.inquilino.nombre}.`)) return;
            await this.enviar(`/inmobiliaria/rentas/facturas/${c.factura.id}/timbrar`, 'POST', {});
        },
        async complemento(k) {
            if (!confirm(`¿Timbrar el complemento de pago del cobro ${k.folio}? Se emite un CFDI real ante el SAT.`)) return;
            await this.enviar(`/inmobiliaria/rentas/cobros/${k.id}/complemento`, 'POST', {});
        },
        async anularCobro(k) {
            const motivo = prompt(`¿Por qué se anula el cobro ${k.folio} por ${this.dinero2(k.monto)}?`);
            if (motivo) await this.enviar(`/inmobiliaria/rentas/cobros/${k.id}/anular`, 'POST', { motivo });
        },
        // ---------------------------------------------------------------- operación
        diaSiguiente(f) { if (!f) return ''; const d = new Date(f + 'T12:00:00'); d.setDate(d.getDate() + 1); return d.toISOString().slice(0, 10); },
        prepararAjuste() {
            const s = this.p.operacion.sugerencia_inpc, v = this.p.operacion.vigente;
            Object.assign(this.aj, { renta_nueva: '', mantenimiento_nuevo: '', motivo: '', base: s?.renta ?? v?.renta ?? 0 });
            if (this.aj.tipo === 'inpc' && s) Object.assign(this.aj, { fecha_aplica: s.fecha_aplica, inpc_inicial_periodo: s.inpc_inicial_periodo, inpc_inicial: s.inpc_inicial ?? '',
                inpc_final_periodo: s.inpc_final_periodo, inpc_final: s.inpc_final ?? '' });
            else if (!this.aj.fecha_aplica) this.aj.fecha_aplica = hoy;
        },
        pctInpc() { return +this.aj.inpc_inicial > 0 ? (+this.aj.inpc_final / +this.aj.inpc_inicial - 1) * 100 : 0; },
        async guardarAjuste() {
            const a = this.aj, nulo = v => v === '' || v === null ? null : v;
            if (a.tipo === 'renovacion') {
                if (!confirm(`¿Renovar el contrato ${a.meses} mes(es)?`)) return;
                const d = await this.enviar(`/inmobiliaria/rentas/${this.p.contrato.id}/renovar`, 'POST', { meses: a.meses, renta_nueva: nulo(a.renta_nueva), mantenimiento_nuevo: nulo(a.mantenimiento_nuevo), motivo: nulo(a.motivo) });
                if (d) a.tipo = '';
                return;
            }
            const c = { tipo: a.tipo, fecha_aplica: a.fecha_aplica, motivo: nulo(a.motivo), mantenimiento_nuevo: nulo(a.mantenimiento_nuevo) };
            if (a.tipo === 'inpc') Object.assign(c, { inpc_inicial_periodo: a.inpc_inicial_periodo, inpc_inicial: nulo(a.inpc_inicial), inpc_final_periodo: a.inpc_final_periodo, inpc_final: nulo(a.inpc_final) });
            else c.renta_nueva = nulo(a.renta_nueva);
            const d = await this.enviar(`/inmobiliaria/rentas/${this.p.contrato.id}/ajustes`, 'POST', c);
            if (d) a.tipo = '';
        },
        async eliminarAjuste(j) {
            if (confirm(`¿Eliminar el ${this.cat.tipos_ajuste[j.tipo].toLowerCase()} del ${this.fecha(j.fecha_aplica)}? Las rentas pendientes vuelven a calcularse.`))
                await this.enviar(`/inmobiliaria/rentas/ajustes/${j.id}`, 'DELETE');
        },
        async reportar() {
            const i = this.inc;
            const d = await this.enviar(`/inmobiliaria/rentas/${this.p.contrato.id}/incidencias`, 'POST', { categoria: i.categoria, prioridad: i.prioridad, paga: i.paga,
                fecha_reporte: i.fecha_reporte, descripcion: i.descripcion, responsable_id: i.responsable_id || null });
            if (d) Object.assign(this.inc, { abierto: false, descripcion: '' });
        },
        async actualizarIncidencia(i) {
            await this.enviar(`/inmobiliaria/rentas/incidencias/${i.id}`, 'PUT', { estatus: i.estatus, costo: i.costo === '' ? null : i.costo,
                proveedor_id: i.proveedor_id || null, solucion: i.solucion || null });
        },
        async cargarIncidencia(i) {
            const gravado = confirm(`Cargar ${this.dinero2(i.costo)} al inquilino.\n¿El cargo causa IVA 16 %? (Aceptar = sí, Cancelar = no)`);
            await this.enviar(`/inmobiliaria/rentas/incidencias/${i.id}/cargar`, 'POST', { gravado });
        },
        async gastoIncidencia(i) {
            if (!confirm(`¿Registrar ${this.dinero2(i.costo)} como gasto del inmueble y programar su pago en Tesorería?`)) return;
            await this.enviar(`/inmobiliaria/rentas/incidencias/${i.id}/gasto`, 'POST', { proveedor_id: i.proveedor_id || null, programar: true, fecha_pago: hoy });
        },
        async registrarGasto() {
            const g = this.gasto;
            const d = await this.enviar(`/inmobiliaria/rentas/${this.p.contrato.id}/gastos`, 'POST', { fecha: g.fecha, categoria: g.categoria, concepto: g.concepto, monto: g.monto,
                proveedor_id: g.proveedor_id || null, programar: !!g.programar, fecha_pago: g.programar ? g.fecha_pago : null });
            if (d) Object.assign(this.gasto, { abierto: false, concepto: '', monto: '' });
        },
        async eliminarGasto(g) { if (confirm(`¿Eliminar el gasto "${g.concepto}"?`)) await this.enviar(`/inmobiliaria/rentas/gastos/${g.id}`, 'DELETE'); },
        async recibir() { await this.enviar(`/inmobiliaria/rentas/${this.p.contrato.id}/desocupacion`, 'POST', { fecha: this.des.fecha, notas: this.des.notas || null }); },
        async cargarDano() {
            const d = await this.enviar(`/inmobiliaria/rentas/${this.p.contrato.id}/cargos`, 'POST', { tipo: 'danos', concepto: this.dano.concepto, importe: this.dano.importe,
                gravado: !!this.dano.gravado, fecha_vencimiento: hoy });
            if (d) Object.assign(this.dano, { concepto: '', importe: '' });
        },
        async aplicarDeposito() {
            const l = this.p.operacion.liquidacion;
            if (confirm(`¿Aplicar ${this.dinero2(l.aplicable)} del depósito a lo que debe el inquilino (del cargo más antiguo al más nuevo)?`))
                await this.enviar(`/inmobiliaria/rentas/${this.p.contrato.id}/deposito/aplicar`, 'POST', {});
        },
        async devolverDeposito() {
            if (!confirm(`¿Devolver ${this.dinero2(this.dev.monto)} del depósito al inquilino?`)) return;
            await this.enviar(`/inmobiliaria/rentas/${this.p.contrato.id}/deposito/devolver`, 'POST', { monto: this.dev.monto, fecha: this.dev.fecha, programar: !!this.dev.programar });
        },
        async anularDevolucion() { if (confirm('¿Anular la devolución del depósito?')) await this.enviar(`/inmobiliaria/rentas/${this.p.contrato.id}/deposito/anular-devolucion`, 'POST', {}); },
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
            if (this.p.operacion) this.dev.monto = this.p.operacion.liquidacion.a_devolver || '';
        },
        async enviar(url, metodo, cuerpo, mensaje = null) {
            this.ocupado = true; this.errores = [];
            const r = await pedir(url, metodo, cuerpo);
            this.ocupado = false;
            if (!r.ok) { if (r.data.contrato) this.aplicar(r.data); this.falla(r); return null; }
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
