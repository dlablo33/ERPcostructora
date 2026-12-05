@extends('layouts.navigation')
@section('title', $paquete ? 'Venta ' . $paquete['venta']['folio'] : 'Apartar inmueble')

@section('content')
<style>[x-cloak]{display:none!important}.campo{margin-top:.25rem;width:100%;border:1px solid #d1d5db;border-radius:.5rem;padding:.5rem;font-size:.875rem;background:#fff;color:#1f2937}.campo:disabled{background:#f3f4f6;color:#6b7280}</style>
<div class="min-h-screen bg-gray-50 text-gray-800 pt-2"
     x-data="fichaVenta(@js($paquete), @js($nueva), @js($inmueblesLibres), @js($compradores), @js($catalogos), @js($usuarios), @js($cuentas), @js($proveedores))">
    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-5">
        <div class="flex flex-col md:flex-row md:items-end md:justify-between gap-3">
            <div>
                <a href="{{ route('inmobiliaria.ventas.index') }}" class="text-sm text-[#083CAE] hover:underline"><i class="fas fa-arrow-left mr-1"></i> Ventas inmobiliarias</a>
                <template x-if="!p"><h1 class="text-2xl font-bold text-gray-900 mt-1">Apartar inmueble</h1></template>
                <template x-if="p">
                    <div>
                        <h1 class="text-2xl font-bold text-gray-900 mt-1"><span x-text="p.inmueble.nombre || p.inmueble.clave"></span> · <span x-text="p.comprador.nombre"></span></h1>
                        <div class="flex flex-wrap items-center gap-2 mt-1 text-sm">
                            <span class="text-gray-500" x-text="p.venta.folio"></span>
                            <span class="text-xs px-2 py-0.5 rounded-full text-white" :style="'background:' + cat.estatus[p.venta.estatus].color" x-text="cat.estatus[p.venta.estatus].nombre"></span>
                            <a :href="p.inmueble.url" class="text-[#083CAE] hover:underline"><i class="fas fa-home"></i> <span x-text="p.inmueble.clave"></span></a>
                            <span class="text-gray-400" x-text="p.inmueble.proyecto"></span>
                        </div>
                    </div>
                </template>
            </div>
            <div class="flex gap-2" x-show="p">
                <a :href="p ? '/inmobiliaria/ventas/' + p.venta.id + '/estado-cuenta' : '#'" target="_blank" class="px-3 py-2 text-sm rounded-lg bg-white border border-gray-300 hover:bg-gray-100"><i class="fas fa-print mr-1"></i> Estado de cuenta</a>
                <button x-show="p?.venta.estatus !== 'cancelada'" @click="guardar()" :disabled="ocupado" class="px-4 py-2 text-sm rounded-lg bg-[#083CAE] text-white font-semibold disabled:opacity-50"><i class="fas fa-save mr-1"></i> Guardar</button>
            </div>
        </div>

        <div x-show="errores.length" x-cloak class="p-3 rounded-lg bg-red-50 border border-red-200 text-sm text-red-700">
            <template x-for="e in errores"><div x-text="e"></div></template>
        </div>

        {{-- ===================== ALTA (apartar) ===================== --}}
        <template x-if="!p">
            <div class="grid lg:grid-cols-3 gap-5">
                <div class="lg:col-span-2 space-y-5">
                    <section class="bg-white rounded-xl border border-gray-200 p-5">
                        <h2 class="font-semibold text-[#083CAE] mb-3"><i class="fas fa-home mr-1"></i> Inmueble y comprador</h2>
                        <div class="grid sm:grid-cols-2 gap-3 text-sm">
                            <label class="sm:col-span-2 text-xs text-gray-500">Inmueble * <span class="text-gray-400">(disponibles y en obra para preventa)</span>
                                <select x-model="n.inmueble_id" @change="elegirInmueble()" class="campo"><option value="">— Elige —</option>
                                    <template x-for="i in libres" :key="i.id"><option :value="i.id" x-text="(i.proyecto ? i.proyecto + ' · ' : '') + i.texto" :selected="i.id == n.inmueble_id"></option></template></select></label>
                            <label class="text-xs text-gray-500">Comprador *
                                <select x-model="n.comprador_id" class="campo"><option value="">— Nuevo —</option>
                                    <template x-for="c in compradores" :key="c.id"><option :value="c.id" x-text="c.nombre + (c.telefono ? ' · ' + c.telefono : '')" :selected="c.id == n.comprador_id"></option></template></select></label>
                            <label class="text-xs text-gray-500">Asesor<select x-model="n.asesor_id" class="campo"><option value="">Yo</option>
                                <template x-for="u in usuarios" :key="u.id"><option :value="u.id" x-text="u.name"></option></template></select></label>
                            <template x-if="!n.comprador_id">
                                <div class="sm:col-span-2 grid sm:grid-cols-4 gap-3 bg-gray-50 rounded-lg p-3">
                                    <label class="sm:col-span-2 text-xs text-gray-500">Nombre del comprador *<input x-model="n.nuevo.nombre" class="campo"></label>
                                    <label class="text-xs text-gray-500">Teléfono<input x-model="n.nuevo.telefono" class="campo"></label>
                                    <label class="text-xs text-gray-500">RFC<input x-model="n.nuevo.rfc" class="campo uppercase" maxlength="13"></label>
                                </div>
                            </template>
                        </div>
                    </section>
                    <section class="bg-white rounded-xl border border-gray-200 p-5">
                        <h2 class="font-semibold text-[#083CAE] mb-3"><i class="fas fa-tags mr-1"></i> Precio, apartado y forma de pago</h2>
                        <div class="grid sm:grid-cols-4 gap-3 text-sm">
                            <label class="text-xs text-gray-500">Precio de lista<input :value="dinero(inmuebleSel()?.precio_lista)" class="campo" disabled></label>
                            <label class="text-xs text-gray-500">Descuento<input type="number" x-model="n.descuento" @input="n.precio_venta = Math.max(0, (+inmuebleSel()?.precio_lista || 0) - (+n.descuento || 0))" class="campo"></label>
                            <label class="text-xs text-gray-500 sm:col-span-2">Precio de venta *<input type="number" x-model="n.precio_venta" class="campo font-semibold"></label>
                            <label class="text-xs text-gray-500">Monto de apartado<input type="number" x-model="n.monto_apartado" class="campo"></label>
                            <label class="text-xs text-gray-500">Fecha de apartado *<input type="date" x-model="n.fecha_apartado" class="campo"></label>
                            <label class="text-xs text-gray-500 sm:col-span-2">Vence el apartado (si no se firma contrato, se libera)<input type="date" x-model="n.vence_apartado" class="campo"></label>
                            <label class="text-xs text-gray-500 sm:col-span-2">Forma de pago *<select x-model="n.forma_pago" class="campo"><template x-for="(f, k) in cat.formas_pago" :key="k"><option :value="k" x-text="f"></option></template></select></label>
                            <template x-if="esCredito(n.forma_pago)">
                                <label class="text-xs text-gray-500">Institución<input x-model="n.institucion_credito" class="campo" placeholder="Infonavit, BBVA…"></label>
                            </template>
                            <template x-if="esCredito(n.forma_pago)">
                                <label class="text-xs text-gray-500">Monto del crédito *<input type="number" x-model="n.monto_credito" class="campo"></label>
                            </template>
                            <label class="text-xs text-gray-500">Comisión (%)<input type="number" step="0.1" x-model="n.comision_pct" class="campo"></label>
                            <label class="text-xs text-gray-500 sm:col-span-3">Comisionista (broker o asesor externo; vacío = asesor)<input x-model="n.comisionista" class="campo"></label>
                            <label class="text-xs text-gray-500 sm:col-span-4">Notas<textarea x-model="n.notas" rows="2" class="campo"></textarea></label>
                        </div>
                    </section>
                </div>
                <aside class="space-y-5">
                    <section class="bg-white rounded-xl border border-gray-200 p-5 text-sm space-y-3">
                        <h2 class="font-semibold"><i class="fas fa-receipt mr-1"></i> Cobro del apartado</h2>
                        <label class="flex items-center gap-2"><input type="checkbox" x-model="n.cobrar_apartado" class="rounded" :disabled="!(+n.monto_apartado > 0)"> Ya se recibió el apartado</label>
                        <template x-if="n.cobrar_apartado">
                            <div class="space-y-2">
                                <label class="block text-xs text-gray-500">Forma<select x-model="n.forma_cobro" class="campo"><template x-for="(f, k) in cat.formas_cobro" :key="k"><option :value="k" x-text="f"></option></template></select></label>
                                <label class="block text-xs text-gray-500">Cuenta bancaria (crea depósito pendiente en Tesorería)<select x-model="n.cuenta_bancaria_id" class="campo"><option value="">— Sin depósito —</option>
                                    <template x-for="c in cuentas" :key="c.id"><option :value="c.id" x-text="c.nombre"></option></template></select></label>
                            </div>
                        </template>
                        <div class="border-t pt-3 space-y-1">
                            <div class="flex justify-between"><span class="text-gray-500">Precio</span><b x-text="dinero(n.precio_venta)"></b></div>
                            <div class="flex justify-between"><span class="text-gray-500">Apartado</span><span x-text="dinero(n.monto_apartado)"></span></div>
                            <div class="flex justify-between" x-show="esCredito(n.forma_pago)"><span class="text-gray-500">Crédito</span><span x-text="dinero(n.monto_credito)"></span></div>
                            <div class="flex justify-between font-semibold"><span>Resto (enganche / saldo)</span><span x-text="dinero((+n.precio_venta || 0) - (+n.monto_apartado || 0) - (esCredito(n.forma_pago) ? +n.monto_credito || 0 : 0))"></span></div>
                            <div class="flex justify-between text-xs text-gray-500" x-show="+n.comision_pct > 0"><span>Comisión</span><span x-text="dinero(n.precio_venta * n.comision_pct / 100)"></span></div>
                        </div>
                        <p class="text-xs text-gray-400">Se crea un plan de pagos inicial; lo detallas (enganche, mensualidades, crédito) en la ficha antes de firmar el contrato.</p>
                        <button @click="apartar()" :disabled="ocupado" class="w-full px-4 py-2 rounded-lg bg-[#083CAE] text-white font-semibold disabled:opacity-50"><i class="fas fa-handshake mr-1"></i> Apartar</button>
                    </section>
                </aside>
            </div>
        </template>

        {{-- ===================== FICHA ===================== --}}
        <template x-if="p">
            <div class="grid lg:grid-cols-3 gap-5">
                <div class="lg:col-span-2 space-y-5">
                    {{-- Avance --}}
                    <section class="bg-white rounded-xl border border-gray-200 p-5">
                        <div class="flex flex-wrap items-center gap-2">
                            <template x-for="(k, i) in ['apartado', 'contrato', 'escriturada', 'entregada']" :key="k">
                                <div class="flex items-center gap-2">
                                    <div class="flex items-center gap-2 px-3 py-1.5 rounded-full text-sm"
                                         :class="p.venta.estatus === k ? 'text-white font-semibold' : (paso(k) < paso(p.venta.estatus) ? 'bg-green-50 text-green-700' : 'bg-gray-100 text-gray-500')"
                                         :style="p.venta.estatus === k ? 'background:' + cat.estatus[k].color : ''">
                                        <i class="fas" :class="paso(k) < paso(p.venta.estatus) ? 'fa-check' : 'fa-circle text-[8px]'"></i>
                                        <span x-text="cat.estatus[k].nombre"></span>
                                        <span class="text-xs opacity-75" x-text="fecha(p.venta[{apartado:'fecha_apartado',contrato:'fecha_contrato',escriturada:'fecha_escritura',entregada:'fecha_entrega'}[k]])"></span>
                                    </div>
                                    <i x-show="i < 3" class="fas fa-chevron-right text-gray-300 text-xs"></i>
                                </div>
                            </template>
                        </div>
                        <div x-show="p.venta.estatus === 'cancelada'" class="mt-3 p-3 rounded-lg bg-red-50 text-sm text-red-700">
                            <b>Cancelada.</b> <span x-text="p.venta.motivo_cancelacion"></span>
                            <div x-show="p.ec.cobrado > 0" class="mt-1">Cobrado <b x-text="dinero(p.ec.cobrado)"></b>, penalización <b x-text="dinero(p.venta.penalizacion)"></b>: a devolver al cliente <b x-text="dinero(p.ec.cobrado - p.venta.penalizacion)"></b>.</div>
                        </div>
                        <div x-show="p.venta.estatus === 'apartado' && p.venta.vence_apartado" class="mt-3 text-sm" :class="dias(p.venta.vence_apartado) <= 2 ? 'text-red-600 font-semibold' : 'text-gray-600'">
                            <i class="far fa-clock mr-1"></i> El apartado vence el <span x-text="fecha(p.venta.vence_apartado)"></span> (<span x-text="({0: 'hoy', 1: 'mañana'})[dias(p.venta.vence_apartado)] || (dias(p.venta.vence_apartado) > 1 ? 'en ' + dias(p.venta.vence_apartado) + ' días' : 'vencido')"></span>). Si no se firma el contrato, el inmueble se libera solo.
                        </div>
                        <div class="mt-3 flex flex-wrap gap-2" x-show="p.venta.estatus !== 'cancelada'">
                            <button x-show="siguiente()" @click="pedir(siguiente())" class="px-3 py-2 text-sm rounded-lg text-white font-semibold" :style="'background:' + cat.estatus[siguiente()]?.color"
                                    x-text="{contrato: 'Firmar contrato', escriturada: 'Escriturar', entregada: 'Entregar al comprador'}[siguiente()]"></button>
                            <button x-show="['apartado', 'contrato'].includes(p.venta.estatus)" @click="pedir('cancelada')" class="px-3 py-2 text-sm rounded-lg border border-red-300 text-red-600 hover:bg-red-50">Cancelar venta</button>
                        </div>
                    </section>

                    {{-- Operación --}}
                    <section class="bg-white rounded-xl border border-gray-200 p-5">
                        <h2 class="font-semibold text-[#083CAE] mb-3"><i class="fas fa-file-contract mr-1"></i> Operación</h2>
                        <div class="grid sm:grid-cols-4 gap-3 text-sm">
                            <label class="text-xs text-gray-500">Precio de lista<input :value="dinero(p.venta.precio_lista)" class="campo" disabled></label>
                            <label class="text-xs text-gray-500">Descuento<input type="number" x-model="e.descuento" class="campo" :disabled="p.venta.estatus !== 'apartado'"></label>
                            <label class="text-xs text-gray-500 sm:col-span-2">Precio de venta<input type="number" x-model="e.precio_venta" class="campo font-semibold" :disabled="p.venta.estatus !== 'apartado'"></label>
                            <label class="text-xs text-gray-500 sm:col-span-2">Forma de pago<select x-model="e.forma_pago" class="campo"><template x-for="(f, k) in cat.formas_pago" :key="k"><option :value="k" x-text="f" :selected="k === e.forma_pago"></option></template></select></label>
                            <label class="text-xs text-gray-500">Asesor<select x-model="e.asesor_id" class="campo"><option value="">—</option><template x-for="u in usuarios" :key="u.id"><option :value="u.id" x-text="u.name" :selected="u.id == e.asesor_id"></option></template></select></label>
                            <label class="text-xs text-gray-500" x-show="p.venta.estatus === 'apartado'">Vence apartado<input type="date" x-model="e.vence_apartado" class="campo"></label>
                            <template x-if="esCredito(e.forma_pago)">
                                <div class="sm:col-span-4 grid sm:grid-cols-3 gap-3 bg-blue-50 rounded-lg p-3">
                                    <label class="text-xs text-gray-500">Institución<input x-model="e.institucion_credito" class="campo"></label>
                                    <label class="text-xs text-gray-500">Monto del crédito<input type="number" x-model="e.monto_credito" class="campo"></label>
                                    <label class="text-xs text-gray-500">Estatus del crédito<select x-model="e.estatus_credito" class="campo"><option value="">—</option><template x-for="(f, k) in cat.estatus_credito" :key="k"><option :value="k" x-text="f" :selected="k === e.estatus_credito"></option></template></select></label>
                                </div>
                            </template>
                            <label class="text-xs text-gray-500">Notaría<input x-model="e.notaria" class="campo"></label>
                            <label class="text-xs text-gray-500">Núm. de escritura<input x-model="e.numero_escritura" class="campo"></label>
                            <label class="text-xs text-gray-500">Comisión (%)<input type="number" step="0.1" x-model="e.comision_pct" class="campo"></label>
                            <label class="text-xs text-gray-500">Comisionista<input x-model="e.comisionista" class="campo"></label>
                            <label class="text-xs text-gray-500 sm:col-span-4">Notas<textarea x-model="e.notas" rows="2" class="campo"></textarea></label>
                        </div>
                    </section>

                    {{-- Pestañas --}}
                    <section class="bg-white rounded-xl border border-gray-200">
                        <div class="flex border-b border-gray-200 overflow-x-auto text-sm">
                            <template x-for="t in pestanas()" :key="t[0]">
                                <button @click="tab = t[0]" class="px-4 py-3 whitespace-nowrap border-b-2" :class="tab === t[0] ? 'border-[#083CAE] text-[#083CAE] font-semibold' : 'border-transparent text-gray-500 hover:text-gray-800'">
                                    <i class="fas mr-1" :class="t[1]"></i> <span x-text="t[2]"></span>
                                    <span x-show="t[3]" class="ml-1 text-xs bg-red-600 text-white rounded-full px-1.5" x-text="t[3]"></span></button>
                            </template>
                        </div>
                        <div class="p-5">
                            {{-- Plan de pagos --}}
                            <div x-show="tab === 'plan'" class="space-y-3">
                                <div x-show="!p.ec.plan_cuadra" class="p-2 rounded bg-amber-50 text-amber-800 text-sm"><i class="fas fa-exclamation-triangle mr-1"></i>
                                    El plan suma <b x-text="dinero(p.ec.total_plan)"></b> y el precio es <b x-text="dinero(p.ec.precio)"></b>. Ajústalo antes de firmar el contrato.</div>
                                <template x-if="!editandoPlan">
                                    <div>
                                        <table class="w-full text-sm">
                                            <thead class="text-xs text-gray-500"><tr><th class="text-left py-1">#</th><th class="text-left">Concepto</th><th class="text-left">Vence</th><th class="text-right">Monto</th><th class="text-right">Pagado</th><th class="text-right">Saldo</th><th class="text-left pl-3">Estado</th></tr></thead>
                                            <tbody>
                                                <template x-for="f in p.ec.filas" :key="f.id">
                                                    <tr class="border-t border-gray-100" :class="f.estatus === 'vencido' ? 'bg-red-50' : ''">
                                                        <td class="py-1.5 text-gray-400" x-text="f.numero"></td><td x-text="f.concepto"></td><td x-text="fecha(f.fecha)"></td>
                                                        <td class="text-right" x-text="dinero(f.monto)"></td><td class="text-right text-green-700" x-text="f.pagado ? dinero(f.pagado) : ''"></td>
                                                        <td class="text-right font-semibold" x-text="f.saldo > 0 ? dinero(f.saldo) : ''"></td>
                                                        <td class="pl-3"><span class="text-xs px-2 py-0.5 rounded-full" :class="{pagado:'bg-green-100 text-green-800', parcial:'bg-blue-100 text-blue-800', vencido:'bg-red-100 text-red-700', pendiente:'bg-gray-100 text-gray-600'}[f.estatus]"
                                                                  x-text="f.estatus === 'vencido' ? 'Vencido ' + f.dias_vencido + 'd' : {pagado:'Pagado', parcial:'Parcial', pendiente:'Pendiente'}[f.estatus]"></span></td>
                                                    </tr>
                                                </template>
                                                <tr class="border-t font-semibold"><td colspan="3" class="py-1.5">Total</td><td class="text-right" x-text="dinero(p.ec.total_plan)"></td><td class="text-right text-green-700" x-text="dinero(p.ec.cobrado)"></td><td class="text-right" x-text="dinero(Math.max(0, p.ec.saldo))"></td><td></td></tr>
                                            </tbody>
                                        </table>
                                        <button x-show="['apartado', 'contrato'].includes(p.venta.estatus)" @click="abrirPlan()" class="mt-3 px-3 py-2 text-sm rounded-lg bg-gray-800 text-white"><i class="fas fa-edit mr-1"></i> Modificar plan de pagos</button>
                                    </div>
                                </template>
                                <template x-if="editandoPlan">
                                    <div class="space-y-3">
                                        <div class="bg-indigo-50 rounded-lg p-3 grid sm:grid-cols-6 gap-2 text-sm items-end">
                                            <div class="sm:col-span-6 text-xs font-semibold text-indigo-800">Generar plan</div>
                                            <label class="text-xs text-gray-600">Enganche total<input type="number" x-model="g.enganche" class="campo"></label>
                                            <label class="text-xs text-gray-600">Fecha enganche<input type="date" x-model="g.fecha_enganche" class="campo"></label>
                                            <label class="text-xs text-gray-600">Mensualidades<input type="number" min="0" max="240" x-model="g.meses" class="campo"></label>
                                            <label class="text-xs text-gray-600">Primera mensualidad<input type="date" x-model="g.fecha_mes" class="campo"></label>
                                            <label class="text-xs text-gray-600" x-text="esCredito(e.forma_pago) ? 'Crédito' : 'Contra escritura'"></label>
                                            <label class="text-xs text-gray-600">Fecha<input type="date" x-model="g.fecha_final" class="campo"></label>
                                            <div class="sm:col-span-6 flex flex-wrap items-center gap-3 text-xs text-gray-600">
                                                <span>Apartado <b x-text="dinero(p.venta.monto_apartado)"></b> (cuenta como parte del enganche)</span>
                                                <span x-show="esCredito(e.forma_pago)">Crédito <b x-text="dinero(e.monto_credito)"></b></span>
                                                <span>Mensualidad ≈ <b x-text="dinero(mensualidad())"></b></span>
                                                <span x-show="!esCredito(e.forma_pago) && !(+g.meses > 0)">El resto queda <b>contra escritura</b></span>
                                                <button @click="generar()" class="ml-auto px-3 py-1.5 rounded bg-indigo-700 text-white">Generar</button>
                                            </div>
                                        </div>
                                        <table class="w-full text-sm">
                                            <thead class="text-xs text-gray-500"><tr><th class="text-left">Tipo</th><th class="text-left">Concepto</th><th class="text-left">Vence</th><th class="text-right">Monto</th><th></th></tr></thead>
                                            <tbody>
                                                <template x-for="(f, i) in plan" :key="i">
                                                    <tr>
                                                        <td class="pr-1"><select x-model="f.tipo" class="campo !mt-0 !py-1"><template x-for="(t, k) in cat.tipos_plan" :key="k"><option :value="k" x-text="t" :selected="k === f.tipo"></option></template></select></td>
                                                        <td class="pr-1"><input x-model="f.concepto" class="campo !mt-0 !py-1"></td>
                                                        <td class="pr-1"><input type="date" x-model="f.fecha_vencimiento" class="campo !mt-0 !py-1"></td>
                                                        <td class="pr-1"><input type="number" step="0.01" x-model="f.monto" class="campo !mt-0 !py-1 text-right"></td>
                                                        <td><button @click="plan.splice(i, 1)" class="text-gray-300 hover:text-red-600"><i class="fas fa-times"></i></button></td>
                                                    </tr>
                                                </template>
                                            </tbody>
                                        </table>
                                        <div class="flex flex-wrap items-center gap-3 text-sm">
                                            <button @click="plan.push({ tipo: 'otro', concepto: '', fecha_vencimiento: '', monto: '' })" class="px-3 py-1.5 rounded border border-gray-300"><i class="fas fa-plus mr-1"></i> Pago</button>
                                            <span :class="Math.abs(sumaPlan() - p.venta.precio_venta) < 1 ? 'text-green-700' : 'text-red-600'">
                                                Suma <b x-text="dinero(sumaPlan())"></b> de <b x-text="dinero(p.venta.precio_venta)"></b>
                                                <span x-show="Math.abs(sumaPlan() - p.venta.precio_venta) >= 1" x-text="'(diferencia ' + dinero(p.venta.precio_venta - sumaPlan()) + ')'"></span></span>
                                            <div class="ml-auto flex gap-2">
                                                <button @click="editandoPlan = false" class="px-3 py-1.5 rounded border border-gray-300">Cancelar</button>
                                                <button @click="guardarPlan()" :disabled="ocupado" class="px-3 py-1.5 rounded bg-[#083CAE] text-white disabled:opacity-50">Guardar plan</button>
                                            </div>
                                        </div>
                                    </div>
                                </template>
                            </div>

                            {{-- Cobros --}}
                            <div x-show="tab === 'cobros'" class="space-y-3">
                                <div x-show="p.venta.estatus !== 'cancelada' && p.ec.saldo > 0" class="bg-green-50 rounded-lg p-3 grid sm:grid-cols-6 gap-2 text-sm items-end">
                                    <label class="text-xs text-gray-600">Fecha<input type="date" x-model="c.fecha" class="campo"></label>
                                    <label class="text-xs text-gray-600">Monto<input type="number" step="0.01" x-model="c.monto" class="campo"></label>
                                    <label class="text-xs text-gray-600">Forma<select x-model="c.forma" class="campo"><template x-for="(f, k) in cat.formas_cobro" :key="k"><option :value="k" x-text="f"></option></template></select></label>
                                    <label class="text-xs text-gray-600">Referencia<input x-model="c.referencia" class="campo"></label>
                                    <label class="text-xs text-gray-600">Cuenta (depósito)<select x-model="c.cuenta_bancaria_id" class="campo"><option value="">— Ninguna —</option>
                                        <template x-for="x in cuentas" :key="x.id"><option :value="x.id" x-text="x.nombre"></option></template></select></label>
                                    <button @click="cobrar()" :disabled="ocupado" class="px-3 py-2 rounded-lg bg-green-700 text-white disabled:opacity-50"><i class="fas fa-plus mr-1"></i> Registrar cobro</button>
                                    <div class="sm:col-span-6 text-xs text-gray-500">Siguiente pago: <b x-text="p.ec.siguiente ? p.ec.siguiente.concepto + ' · ' + dinero(p.ec.siguiente.saldo) + ' · ' + fecha(p.ec.siguiente.fecha) : '—'"></b>
                                        <button x-show="p.ec.siguiente" @click="c.monto = p.ec.siguiente.saldo" class="text-indigo-700 underline ml-1">usar</button>
                                        <span x-show="c.cuenta_bancaria_id" class="ml-2">· Se creará un depósito pendiente en Tesorería.</span></div>
                                </div>
                                <table class="w-full text-sm" x-show="p.cobros.length">
                                    <thead class="text-xs text-gray-500"><tr><th class="text-left py-1">Fecha</th><th class="text-right">Monto</th><th class="text-left pl-3">Forma</th><th class="text-left">Referencia</th><th class="text-left">Tesorería</th><th class="text-left">Registró</th><th></th></tr></thead>
                                    <tbody>
                                        <template x-for="x in p.cobros" :key="x.id">
                                            <tr class="border-t border-gray-100" :class="x.anulado ? 'line-through text-gray-400' : ''">
                                                <td class="py-1.5" x-text="fecha(x.fecha)"></td><td class="text-right font-semibold" x-text="dinero(x.monto)"></td>
                                                <td class="pl-3" x-text="cat.formas_cobro[x.forma]"></td><td x-text="x.referencia || ''"></td>
                                                <td class="text-xs" x-text="x.deposito ? x.deposito.folio + ' · ' + x.deposito.estatus : '—'"></td>
                                                <td class="text-xs text-gray-500" x-text="x.por || ''"></td>
                                                <td class="text-right whitespace-nowrap">
                                                    <a x-show="!x.anulado" :href="x.recibo" target="_blank" class="text-gray-400 hover:text-[#083CAE] px-1" title="Recibo"><i class="fas fa-print"></i></a>
                                                    <button x-show="!x.anulado && p.venta.estatus !== 'cancelada'" @click="anular(x)" class="text-gray-300 hover:text-red-600 px-1" title="Anular"><i class="fas fa-ban"></i></button>
                                                    <span x-show="x.anulado" class="text-xs no-underline" x-text="'Anulado: ' + (x.motivo_anulacion || '')"></span>
                                                </td>
                                            </tr>
                                        </template>
                                    </tbody>
                                </table>
                                <p x-show="!p.cobros.length" class="text-sm text-gray-500">Sin cobros registrados.</p>
                            </div>

                            {{-- Expediente --}}
                            <div x-show="tab === 'expediente'" class="space-y-3">
                                <div x-show="p.faltantes.length" class="p-2 rounded bg-amber-50 text-amber-800 text-sm"><i class="fas fa-id-card mr-1"></i> Para firmar el contrato falta: <b x-text="p.faltantes.join(', ')"></b>.</div>
                                <div class="divide-y divide-gray-100 border border-gray-100 rounded-lg">
                                    <template x-for="(d, k) in cat.documentos" :key="k">
                                        <div class="flex flex-wrap items-center gap-2 px-3 py-2 text-sm">
                                            <i class="fas w-4" :class="docs(k).length ? 'fa-check-circle text-green-600' : (d.obligatorio ? 'fa-exclamation-circle text-amber-500' : 'fa-circle text-gray-200')"></i>
                                            <span class="flex-1 min-w-[180px]"><span x-text="d.nombre"></span> <span x-show="d.obligatorio" class="text-xs text-amber-600">obligatorio</span></span>
                                            <template x-for="a in docs(k)" :key="a.id">
                                                <span class="text-xs bg-gray-100 rounded px-2 py-0.5"><a :href="a.url" target="_blank" class="hover:underline" x-text="a.nombre"></a>
                                                    <button @click="quitarDoc(a)" class="text-gray-400 hover:text-red-600 ml-1"><i class="fas fa-times"></i></button></span>
                                            </template>
                                            <label class="text-xs text-[#083CAE] cursor-pointer hover:underline"><i class="fas fa-upload"></i> Subir
                                                <input type="file" multiple class="hidden" @change="subir($event, k)"></label>
                                        </div>
                                    </template>
                                </div>
                                <p class="text-xs text-gray-400">El expediente se guarda en almacenamiento privado: solo se ve desde aquí.</p>
                            </div>

                            {{-- Postventa --}}
                            <div x-show="tab === 'postventa'" class="space-y-3">
                                <p x-show="!['escriturada', 'entregada'].includes(p.venta.estatus)" class="text-sm text-gray-500">La postventa (garantías y reportes del comprador) se abre al escriturar.</p>
                                <template x-if="['escriturada', 'entregada'].includes(p.venta.estatus)">
                                    <div class="grid sm:grid-cols-6 gap-2 items-end text-sm bg-gray-50 rounded-lg p-3">
                                        <label class="text-xs text-gray-500">Categoría<select x-model="pv.categoria" class="campo"><template x-for="(t, k) in cat.categorias_postventa" :key="k"><option :value="k" x-text="t"></option></template></select></label>
                                        <label class="sm:col-span-3 text-xs text-gray-500">Reporte del comprador<input x-model="pv.descripcion" class="campo" placeholder="Humedad en recámara principal…"></label>
                                        <label class="text-xs text-gray-500">Responsable<select x-model="pv.responsable_id" class="campo"><option value="">—</option><template x-for="u in usuarios" :key="u.id"><option :value="u.id" x-text="u.name"></option></template></select></label>
                                        <button @click="guardarPostventa()" class="px-3 py-2 rounded-lg bg-gray-800 text-white"><i class="fas fa-plus mr-1"></i> Reportar</button>
                                    </div>
                                </template>
                                <template x-for="r in p.postventa" :key="r.id">
                                    <div class="border border-gray-200 rounded-lg p-3 text-sm">
                                        <div class="flex flex-wrap justify-between gap-2">
                                            <div><b x-text="cat.categorias_postventa[r.categoria]"></b> · <span class="text-gray-500" x-text="fecha(r.fecha_reporte)"></span>
                                                <span class="text-xs text-gray-400" x-text="r.responsable ? ' · ' + r.responsable : ''"></span></div>
                                            <select :value="r.estatus" @change="cambiarPostventa(r, $event.target.value)" class="text-xs border rounded px-1 py-0.5"
                                                    :class="{abierto:'text-red-700', en_proceso:'text-amber-700', cerrado:'text-green-700'}[r.estatus]">
                                                <template x-for="(t, k) in cat.estatus_postventa" :key="k"><option :value="k" x-text="t" :selected="k === r.estatus"></option></template></select>
                                        </div>
                                        <div class="mt-1" x-text="r.descripcion"></div>
                                        <div x-show="r.solucion" class="mt-1 text-xs text-green-700" x-text="'Solución: ' + r.solucion + (r.fecha_cierre ? ' (' + fecha(r.fecha_cierre) + ')' : '')"></div>
                                    </div>
                                </template>
                            </div>

                            {{-- Historial --}}
                            <div x-show="tab === 'historial'" class="space-y-2 text-sm">
                                <template x-for="(h, i) in p.historial" :key="i">
                                    <div class="flex gap-3 border-b border-gray-100 pb-2">
                                        <div class="text-xs text-gray-400 w-28 shrink-0" x-text="h.fecha"></div>
                                        <div class="flex-1"><b x-text="h.usuario"></b> · <span x-text="h.accion"></span>
                                            <template x-if="h.a"><span> · <span x-text="h.de ? (cat.estatus[h.de]?.nombre || h.de) + ' → ' : ''"></span><b x-text="cat.estatus[h.a]?.nombre || h.a"></b></span></template>
                                            <div class="text-xs text-gray-500" x-text="h.comentario"></div></div>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </section>
                </div>

                <aside class="space-y-5">
                    <section class="bg-white rounded-xl border border-gray-200 p-5 text-sm space-y-1.5">
                        <h2 class="font-semibold mb-2"><i class="fas fa-wallet mr-1"></i> Estado de cuenta</h2>
                        <div class="flex justify-between"><span class="text-gray-500">Precio</span><b x-text="dinero(p.ec.precio)"></b></div>
                        <div class="flex justify-between"><span class="text-gray-500">Cobrado</span><span class="text-green-700 font-semibold" x-text="dinero(p.ec.cobrado)"></span></div>
                        <div class="h-2 bg-gray-100 rounded"><div class="h-2 rounded bg-green-600" :style="'width:' + p.ec.avance + '%'"></div></div>
                        <div class="flex justify-between"><span class="text-gray-500">Saldo</span><b x-text="dinero(Math.max(0, p.ec.saldo))"></b></div>
                        <div class="flex justify-between" x-show="p.ec.vencido > 0"><span class="text-red-600">Vencido</span><b class="text-red-600" x-text="dinero(p.ec.vencido) + ' (' + p.ec.dias_atraso + (p.ec.dias_atraso == 1 ? ' día)' : ' días)')"></b></div>
                        <div class="flex justify-between text-xs" x-show="p.ec.siguiente"><span class="text-gray-500">Siguiente</span><span x-text="p.ec.siguiente ? fecha(p.ec.siguiente.fecha) + ' · ' + dinero(p.ec.siguiente.saldo) : ''"></span></div>
                        <div class="flex justify-between text-xs" x-show="esCredito(p.venta.forma_pago)"><span class="text-gray-500">Crédito</span>
                            <span x-text="dinero(p.venta.monto_credito) + ' · ' + (cat.estatus_credito[p.venta.estatus_credito] || 'sin estatus')"></span></div>
                    </section>

                    <section class="bg-white rounded-xl border border-gray-200 p-5 text-sm space-y-1">
                        <h2 class="font-semibold mb-2"><i class="fas fa-user mr-1"></i> Comprador</h2>
                        <div class="font-semibold" x-text="p.comprador.nombre"></div>
                        <div class="text-gray-500" x-text="[p.comprador.telefono, p.comprador.email].filter(Boolean).join(' · ')"></div>
                        <div class="text-xs text-gray-500" x-text="[p.comprador.rfc && 'RFC ' + p.comprador.rfc, p.comprador.curp && 'CURP ' + p.comprador.curp].filter(Boolean).join(' · ')"></div>
                        <div class="text-xs text-gray-500" x-text="cat.estados_civiles[p.comprador.estado_civil] || ''"></div>
                        <div class="text-xs text-gray-500" x-text="p.inmueble.direccion"></div>
                    </section>

                    <section class="bg-white rounded-xl border p-5 text-sm space-y-1.5" :class="p.pld.requiere_aviso && !p.venta.fecha_aviso_pld ? 'border-amber-300' : 'border-gray-200'">
                        <h2 class="font-semibold mb-2"><i class="fas fa-shield-alt mr-1"></i> Antilavado (PLD)</h2>
                        <div class="text-xs text-gray-500" x-text="'UMA ' + dinero2(p.pld.uma) + ' · umbral 8,025 UMA = ' + dinero(p.pld.umbral_aviso)"></div>
                        <div x-show="p.pld.requiere_aviso" class="text-amber-800 bg-amber-50 rounded p-2 text-xs">Esta operación <b>requiere aviso al SAT</b> (a más tardar el día 17 del mes siguiente a la firma).
                            <label class="block mt-1">Fecha del aviso<input type="date" x-model="e.fecha_aviso_pld" class="campo !py-1"></label></div>
                        <div x-show="!p.pld.requiere_aviso" class="text-xs text-green-700">Por su monto no requiere aviso; el expediente de identificación sí es obligatorio.</div>
                        <div class="text-xs" :class="p.pld.efectivo > p.pld.limite_efectivo * 0.8 ? 'text-red-600' : 'text-gray-500'"
                             x-text="'Efectivo recibido ' + dinero(p.pld.efectivo) + ' de ' + dinero(p.pld.limite_efectivo) + ' permitidos'"></div>
                    </section>

                    <section class="bg-white rounded-xl border border-gray-200 p-5 text-sm space-y-2" x-show="p.venta.comision_monto > 0">
                        <h2 class="font-semibold"><i class="fas fa-percent mr-1"></i> Comisión</h2>
                        <div class="flex justify-between"><span class="text-gray-500" x-text="(p.venta.comisionista || 'Asesor') + ' · ' + p.venta.comision_pct + '%'"></span><b x-text="dinero(p.venta.comision_monto)"></b></div>
                        <div x-show="p.comision.programada" class="text-xs text-green-700" x-text="'Programada en Tesorería: ' + p.comision.programada?.folio + ' · ' + p.comision.programada?.estatus"></div>
                        <template x-if="!p.comision.programada && ['escriturada', 'entregada'].includes(p.venta.estatus)">
                            <div class="space-y-2">
                                <label class="block text-xs text-gray-500">Proveedor (si es broker externo)<select x-model="com.proveedor_id" class="campo"><option value="">—</option><template x-for="x in proveedores" :key="x.id"><option :value="x.id" x-text="x.nombre"></option></template></select></label>
                                <label class="block text-xs text-gray-500">Fecha de pago<input type="date" x-model="com.fecha" class="campo"></label>
                                <button @click="programarComision()" class="w-full px-3 py-2 rounded-lg bg-gray-800 text-white text-sm">Programar pago</button>
                            </div>
                        </template>
                        <div x-show="!p.comision.programada && !['escriturada', 'entregada'].includes(p.venta.estatus)" class="text-xs text-gray-500">Se paga al escriturar; entonces se suma al costo del inmueble y se programa en Tesorería.</div>
                    </section>
                </aside>
            </div>
        </template>
    </main>

    {{-- Avanzar / cancelar --}}
    <div x-show="mov" x-cloak class="fixed inset-0 bg-black/40 z-[99990] flex items-center justify-center p-4" @keydown.escape.window="mov = null">
        <template x-if="mov">
            <div class="bg-white rounded-xl shadow-xl w-full max-w-md p-5 space-y-3" @click.outside="mov = null">
                <h3 class="font-semibold" x-text="{contrato: 'Firmar contrato', escriturada: 'Escriturar', entregada: 'Entregar al comprador', cancelada: 'Cancelar venta'}[mov.estatus]"></h3>
                <p class="text-xs text-gray-500" x-text="{contrato: 'El inmueble pasa a vendido con el precio del contrato. Requiere el plan de pagos completo y la identificación del comprador.',
                    escriturada: 'Requiere la venta pagada (o el crédito aprobado por la diferencia). La comisión se suma al costo del inmueble.',
                    entregada: 'Entrega física: llaves y acta de entrega-recepción. Abre la postventa.',
                    cancelada: 'El inmueble vuelve a estar disponible. Lo cobrado se queda registrado; anota la penalización que retiene la empresa.'}[mov.estatus]"></p>
                <label x-show="mov.estatus !== 'cancelada'" class="block text-xs text-gray-500">Fecha<input type="date" x-model="mov.fecha" class="campo"></label>
                <template x-if="mov.estatus === 'escriturada'">
                    <div class="grid grid-cols-2 gap-2">
                        <label class="text-xs text-gray-500">Notaría<input x-model="mov.notaria" class="campo"></label>
                        <label class="text-xs text-gray-500">Núm. de escritura<input x-model="mov.numero_escritura" class="campo"></label>
                    </div>
                </template>
                <template x-if="mov.estatus === 'cancelada'">
                    <div class="space-y-2">
                        <label class="block text-xs text-gray-500">Motivo *<textarea x-model="mov.motivo_cancelacion" rows="2" class="campo"></textarea></label>
                        <label class="block text-xs text-gray-500">Penalización que retiene la empresa (de lo cobrado: <span x-text="dinero(p.ec.cobrado)"></span>)<input type="number" x-model="mov.penalizacion" class="campo"></label>
                    </div>
                </template>
                <label class="block text-xs text-gray-500">Comentario<input x-model="mov.comentario" class="campo"></label>
                <div class="flex justify-end gap-2">
                    <button @click="mov = null" class="px-3 py-2 text-sm rounded-lg border border-gray-300">Cerrar</button>
                    <button @click="avanzar()" :disabled="ocupado" class="px-3 py-2 text-sm rounded-lg text-white disabled:opacity-50" :class="mov.estatus === 'cancelada' ? 'bg-red-600' : 'bg-[#083CAE]'">Confirmar</button>
                </div>
            </div>
        </template>
    </div>
</div>

<script>
function fichaVenta(paquete, nueva, libres, compradores, cat, usuarios, cuentas, proveedores) {
    const fmt = new Intl.NumberFormat('es-MX', { style: 'currency', currency: 'MXN' });
    const fmt0 = new Intl.NumberFormat('es-MX', { style: 'currency', currency: 'MXN', maximumFractionDigits: 0 });
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
    const hoy = new Date().toISOString().slice(0, 10);
    const masDias = (f, n) => { const d = new Date(f + 'T12:00:00'); d.setDate(d.getDate() + n); return d.toISOString().slice(0, 10); };
    const masMeses = (f, n) => { const d = new Date(f + 'T12:00:00'); const dia = d.getDate(); d.setDate(1); d.setMonth(d.getMonth() + n);
        d.setDate(Math.min(dia, new Date(d.getFullYear(), d.getMonth() + 1, 0).getDate())); return d.toISOString().slice(0, 10); };
    const pedir = async (url, metodo, cuerpo, esForm = false) => {
        const r = await fetch(url, { method: metodo, credentials: 'same-origin',
            headers: Object.assign({ 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf }, esForm ? {} : { 'Content-Type': 'application/json' }),
            body: cuerpo ? (esForm ? cuerpo : JSON.stringify(cuerpo)) : undefined });
        return { ok: r.ok, status: r.status, data: await r.json().catch(() => ({})) };
    };
    const editable = v => ({ asesor_id: v.asesor_id ?? '', vence_apartado: v.vence_apartado ?? '', precio_venta: v.precio_venta, descuento: v.descuento ?? 0,
        forma_pago: v.forma_pago, institucion_credito: v.institucion_credito ?? '', monto_credito: v.monto_credito ?? 0, estatus_credito: v.estatus_credito ?? '',
        comision_pct: v.comision_pct ?? 0, comisionista: v.comisionista ?? '', notaria: v.notaria ?? '', numero_escritura: v.numero_escritura ?? '',
        fecha_aviso_pld: v.fecha_aviso_pld ?? '', notas: v.notas ?? '' });

    return {
        p: paquete, libres, compradores, cat, usuarios, cuentas, proveedores, errores: [], ocupado: false, mov: null, tab: 'plan',
        e: paquete ? editable(paquete.venta) : {},
        n: { inmueble_id: nueva?.inmueble_id || '', comprador_id: nueva?.comprador_id || '', asesor_id: '', nuevo: { nombre: '', telefono: '', rfc: '' },
            precio_venta: '', descuento: 0, monto_apartado: 20000, fecha_apartado: hoy, vence_apartado: masDias(hoy, 15), forma_pago: 'contado',
            institucion_credito: '', monto_credito: '', comision_pct: 3, comisionista: '', notas: '', cobrar_apartado: true, forma_cobro: 'transferencia', cuenta_bancaria_id: '' },
        c: { fecha: hoy, monto: '', forma: 'transferencia', referencia: '', cuenta_bancaria_id: '' },
        com: { proveedor_id: '', fecha: hoy },
        pv: { categoria: 'acabados', descripcion: '', responsable_id: '' },
        editandoPlan: false, plan: [], g: {},
        init() { if (!this.p && this.n.inmueble_id) this.elegirInmueble(); },
        dinero(v) { return v === null || v === undefined || v === '' ? '—' : fmt0.format(v); },
        dinero2(v) { return fmt.format(+v || 0); },
        fecha(v) { return v ? v.split('-').reverse().join('/') : ''; },
        dias(f) { return Math.round((new Date(f + 'T00:00:00') - new Date(hoy + 'T00:00:00')) / 86400000); },
        esCredito(f) { return ['credito_bancario', 'infonavit', 'fovissste', 'cofinavit'].includes(f); },
        inmuebleSel() { return this.libres.find(i => String(i.id) === String(this.n.inmueble_id)); },
        elegirInmueble() { const i = this.inmuebleSel(); if (i) { this.n.precio_venta = i.precio_lista || ''; this.n.descuento = 0; } },
        paso(k) { return ['apartado', 'contrato', 'escriturada', 'entregada'].indexOf(k); },
        siguiente() { return { apartado: 'contrato', contrato: 'escriturada', escriturada: 'entregada' }[this.p.venta.estatus] || null; },
        pestanas() { return [['plan', 'fa-calendar-alt', 'Plan de pagos', this.p.ec.pagos_vencidos], ['cobros', 'fa-money-bill-wave', 'Cobros (' + this.p.cobros.filter(x => !x.anulado).length + ')'],
            ['expediente', 'fa-id-card', 'Expediente', this.p.faltantes.length], ['postventa', 'fa-tools', 'Postventa', this.p.postventa.filter(r => r.estatus !== 'cerrado').length], ['historial', 'fa-history', 'Historial']]; },
        docs(k) { return this.p.documentos.filter(d => d.tipo === k); },
        aplicar(data) {
            ['venta', 'inmueble', 'comprador', 'ec', 'plan', 'cobros', 'documentos', 'faltantes', 'pld', 'comision', 'postventa', 'historial'].forEach(k => { if (data[k] !== undefined) this.p[k] = data[k]; });
            if (data.venta) this.e = editable(data.venta);
        },
        falla(r) {
            this.errores = r.data.errors ? Object.values(r.data.errors).flat() : [r.data.message || 'Ocurrió un error'];
            window.scrollTo({ top: 0, behavior: 'smooth' });
        },
        aviso(texto, clase = 'bg-green-600') {
            const t = document.createElement('div');
            t.className = 'fixed top-20 right-4 z-[99999] px-4 py-3 rounded-lg shadow-lg text-white text-sm ' + clase;
            t.textContent = texto; document.body.appendChild(t); setTimeout(() => t.remove(), 4500);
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
        async apartar() {
            const n = this.n, nulo = v => v === '' ? null : v;
            const cuerpo = { inmueble_id: nulo(n.inmueble_id), comprador_id: nulo(n.comprador_id), asesor_id: nulo(n.asesor_id), precio_venta: nulo(n.precio_venta),
                descuento: +n.descuento || 0, monto_apartado: +n.monto_apartado || 0, fecha_apartado: n.fecha_apartado, vence_apartado: nulo(n.vence_apartado),
                forma_pago: n.forma_pago, institucion_credito: nulo(n.institucion_credito), monto_credito: this.esCredito(n.forma_pago) ? nulo(n.monto_credito) : 0,
                comision_pct: +n.comision_pct || 0, comisionista: nulo(n.comisionista), notas: nulo(n.notas),
                cobrar_apartado: !!n.cobrar_apartado && +n.monto_apartado > 0, forma_cobro: n.forma_cobro, cuenta_bancaria_id: nulo(n.cuenta_bancaria_id) };
            if (!n.comprador_id) cuerpo.nuevo_comprador = { nombre: n.nuevo.nombre, telefono: nulo(n.nuevo.telefono), rfc: nulo(n.nuevo.rfc) };
            this.ocupado = true; this.errores = [];
            const r = await pedir('/inmobiliaria/ventas', 'POST', cuerpo);
            this.ocupado = false;
            if (!r.ok) return this.falla(r);
            location.href = r.data.url;
        },
        guardar() {
            const cuerpo = Object.fromEntries(Object.entries(this.e).map(([k, v]) => [k, v === '' ? null : v]));
            if (this.p.venta.estatus !== 'apartado') { delete cuerpo.precio_venta; delete cuerpo.descuento; }
            return this.enviar(`/inmobiliaria/ventas/${this.p.venta.id}`, 'PUT', cuerpo);
        },
        pedir(estatus) { this.mov = { estatus, fecha: hoy, comentario: '', motivo_cancelacion: '', penalizacion: 0, notaria: this.e.notaria, numero_escritura: this.e.numero_escritura }; },
        async avanzar() {
            const d = await this.enviar(`/inmobiliaria/ventas/${this.p.venta.id}/estatus`, 'POST', Object.fromEntries(Object.entries(this.mov).map(([k, v]) => [k, v === '' ? null : v])));
            this.mov = null;
        },
        abrirPlan() {
            this.plan = this.p.plan.map(f => Object.assign({}, f));
            const v = this.p.venta, credito = this.esCredito(this.e.forma_pago) ? +this.e.monto_credito || 0 : 0;
            this.g = { enganche: Math.max(+v.monto_apartado || 0, Math.round((v.precio_venta - credito) * (credito ? 1 : 0.2))), fecha_enganche: masDias(hoy, 7),
                meses: credito ? 0 : 12, fecha_mes: masMeses(hoy, 1), fecha_final: masMeses(hoy, credito ? 3 : 13) };
            this.editandoPlan = true;
        },
        mensualidad() {
            const v = this.p.venta, credito = this.esCredito(this.e.forma_pago) ? +this.e.monto_credito || 0 : 0, n = +this.g.meses || 0;
            return n > 0 ? Math.max(0, v.precio_venta - (+this.g.enganche || 0) - credito) / n : 0;
        },
        generar() {
            const v = this.p.venta, credito = this.esCredito(this.e.forma_pago) ? +this.e.monto_credito || 0 : 0;
            const apartado = +v.monto_apartado || 0, enganche = Math.max(+this.g.enganche || 0, apartado), n = Math.max(0, parseInt(this.g.meses) || 0);
            const filas = [];
            if (apartado > 0) filas.push({ tipo: 'apartado', concepto: 'Apartado', fecha_vencimiento: v.fecha_apartado, monto: apartado });
            if (enganche - apartado > 0) filas.push({ tipo: 'enganche', concepto: 'Enganche', fecha_vencimiento: this.g.fecha_enganche, monto: Math.round((enganche - apartado) * 100) / 100 });
            let resto = Math.round((v.precio_venta - enganche - credito) * 100) / 100;
            if (n > 0 && resto > 0) {
                const m = Math.floor(resto / n * 100) / 100;
                for (let i = 0; i < n; i++) {
                    const monto = i === n - 1 ? Math.round((resto - m * (n - 1)) * 100) / 100 : m;
                    filas.push({ tipo: 'mensualidad', concepto: `Mensualidad ${i + 1} de ${n}`, fecha_vencimiento: masMeses(this.g.fecha_mes, i), monto });
                }
                resto = 0;
            }
            if (resto > 0) filas.push({ tipo: 'contra_escritura', concepto: 'Saldo contra escritura', fecha_vencimiento: this.g.fecha_final, monto: resto });
            if (credito > 0) filas.push({ tipo: 'credito', concepto: 'Crédito ' + (this.cat.formas_pago[this.e.forma_pago] || ''), fecha_vencimiento: this.g.fecha_final, monto: credito });
            this.plan = filas;
        },
        sumaPlan() { return Math.round(this.plan.reduce((t, f) => t + (+f.monto || 0), 0) * 100) / 100; },
        async guardarPlan() {
            const d = await this.enviar(`/inmobiliaria/ventas/${this.p.venta.id}/plan`, 'PUT', { filas: this.plan });
            if (d) this.editandoPlan = false;
        },
        async cobrar() {
            const d = await this.enviar(`/inmobiliaria/ventas/${this.p.venta.id}/cobros`, 'POST', Object.fromEntries(Object.entries(this.c).map(([k, v]) => [k, v === '' ? null : v])));
            if (d) { this.c.monto = ''; this.c.referencia = ''; if (d.recibo && confirm('Cobro registrado. ¿Imprimir el recibo?')) window.open(d.recibo, '_blank'); }
        },
        async anular(x) {
            const motivo = prompt('Motivo para anular el cobro de ' + this.dinero(x.monto));
            if (motivo) await this.enviar(`/inmobiliaria/cobros/${x.id}/anular`, 'POST', { motivo });
        },
        async programarComision() {
            await this.enviar(`/inmobiliaria/ventas/${this.p.venta.id}/comision`, 'POST', { proveedor_id: this.com.proveedor_id || null, fecha: this.com.fecha });
        },
        async subir(ev, tipo) {
            const files = [...ev.target.files]; ev.target.value = '';
            if (!files.length) return;
            const fd = new FormData(); fd.append('tipo', tipo); files.forEach(f => fd.append('archivos[]', f));
            this.ocupado = true;
            const r = await pedir(`/inmobiliaria/ventas/${this.p.venta.id}/documentos`, 'POST', fd, true);
            this.ocupado = false;
            if (r.status === 413) return this.aviso('Los archivos superan el límite del servidor', 'bg-red-600');
            if (!r.ok) return this.aviso(Object.values(r.data.errors || {}).flat().join(' ') || 'Error al subir', 'bg-red-600');
            this.aplicar(r.data);
        },
        async quitarDoc(a) {
            if (confirm(`¿Eliminar ${a.nombre}?`)) await this.enviar(`/inmobiliaria/documentos/${a.id}`, 'DELETE', null, false);
        },
        async guardarPostventa() {
            const d = await this.enviar(`/inmobiliaria/ventas/${this.p.venta.id}/postventa`, 'POST', Object.assign({}, this.pv, { responsable_id: this.pv.responsable_id || null }), 'Reporte registrado');
            if (d) this.pv.descripcion = '';
        },
        async cambiarPostventa(r, estatus) {
            const solucion = estatus === 'cerrado' ? prompt('¿Cómo se resolvió?', r.solucion || '') : r.solucion;
            if (estatus === 'cerrado' && solucion === null) return;
            await this.enviar(`/inmobiliaria/ventas/${this.p.venta.id}/postventa/${r.id}`, 'PUT', { categoria: r.categoria, descripcion: r.descripcion, estatus, solucion, responsable_id: r.responsable_id }, false);
        },
    };
}
</script>
@endsection
