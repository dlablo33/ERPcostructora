{{-- Editor de un presupuesto con precios unitarios: factores, insumos, catálogo con análisis, explosión, programa y formatos --}}
@extends('layouts.navigation')

@section('content')
@include('proyectos.contratistas.partials.erp-ui')
<style>
    .erp-ui .modal-fondo { position: fixed; inset: 0; background: rgba(0, 0, 0, .45); z-index: 10050; display: flex; align-items: flex-start; justify-content: center; padding: 110px 12px 40px; overflow-y: auto; }
    .erp-ui .modal-caja { background: #fff; border-radius: 10px; width: 100%; max-width: 680px; box-shadow: 0 10px 30px rgba(0, 0, 0, .25); }
    .erp-ui .modal-caja.ancha { max-width: 1180px; }
    .erp-ui .modal-caja > header { background: #f4f6f9; border-bottom: 2px solid var(--azul); padding: 12px 18px; border-radius: 10px 10px 0 0; color: var(--azul); font-weight: 600; font-size: 17px; }
    .swal2-container { z-index: 10100 !important; }
    .erp-ui label.campo { display: block; font-size: 12px; font-weight: 600; color: #495057; margin-bottom: 3px; }
    .erp-ui .w-full-in input:not([type=checkbox]), .erp-ui .w-full-in select, .erp-ui .w-full-in textarea { width: 100%; }
    .erp-ui .num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
    .erp-ui input.celda { width: 100%; min-width: 64px; text-align: right; }
    .erp-ui tr.subtotal td { background: #eef3fc; font-weight: 600; }
    .erp-ui .tipo-material { color: #155724; } .erp-ui .tipo-mano_obra { color: #0c5460; } .erp-ui .tipo-equipo { color: #856404; } .erp-ui .tipo-subcontrato { color: #6f42c1; } .erp-ui .tipo-basico { color: #083CAE; }
</style>
<div class="erp-ui min-h-screen bg-gray-50 text-gray-800" x-data="puEditor({{ $presupuesto->id }})" x-init="cargar()">
    <section class="content container-fluid py-3">
        <div class="card mt-2">
            <div class="card-header erp-head">
                <h2><i class="fas fa-calculator"></i> <span x-text="p.nombre || 'Presupuesto'"></span>
                    <span x-show="p.estatus" class="erp-badge align-middle" :class="{ borrador: 'bg-gray-200 text-gray-700', revision: 'bg-amber-100 text-amber-800', cerrado: 'bg-green-100 text-green-800' }[p.estatus]" x-text="p.estatus"></span></h2>
                <div class="erp-sub" x-show="p.licitacion"><span x-text="p.licitacion?.no_licitacion"></span> · <span x-text="p.licitacion?.nombre"></span></div>
            </div>
            <div class="card-body p-4">
                <div class="erp-toolbar">
                    <a :href="'/proyectos/precios-unitarios' + (p.licitacion_id ? '?licitacion=' + p.licitacion_id : '')" class="erp-btn b-gris"><i class="fas fa-arrow-left"></i> Presupuestos</a>
                    <a x-show="p.licitacion_id" :href="'/proyectos/licitaciones/' + p.licitacion_id + '/proceso'" class="erp-btn b-morado"><i class="fas fa-gavel"></i> Proceso de la licitación</a>
                    <a x-show="p.licitacion_id" :href="'/proyectos/cotizaciones?licitacion=' + p.licitacion_id" class="erp-btn b-info"><i class="fas fa-file-invoice-dollar"></i> Ofertas</a>
                    <button x-show="p.licitacion_id" class="erp-btn b-verde ml-auto" @click="generarOferta()"><i class="fas fa-file-export"></i> Generar versión de oferta</button>
                </div>
                <div x-show="cargando" class="py-10 text-center text-gray-500"><i class="fas fa-spinner fa-spin"></i> Cargando…</div>
                <div x-show="!cargando && p.estatus === 'cerrado'" class="mb-3 rounded border border-green-300 bg-green-50 p-2 text-sm text-green-800"><i class="fas fa-lock"></i> Presupuesto cerrado: sólo lectura. Cámbialo a borrador en Datos y factores para editarlo.</div>

                <template x-if="!cargando">
                    <div>
                        <div class="erp-kpis">
                            <div class="erp-kpi"><div class="k-label">Costo directo</div><div class="k-valor" x-text="money(d.totales.costo_directo)"></div>
                                <div class="k-nota" x-text="d.totales.conceptos + ' conceptos' + (d.totales.sin_matriz ? ' · ' + d.totales.sin_matriz + ' sin análisis' : '')"></div></div>
                            <div class="erp-kpi c-morado"><div class="k-label">Factor de sobrecosto</div><div class="k-valor" x-text="num(d.factor.factor, 4)"></div>
                                <div class="k-nota" x-text="'Ind ' + pct(d.factor.indirectos) + ' · Fin ' + pct(d.factor.financiamiento) + ' · Util ' + pct(d.factor.utilidad) + ' · CA ' + pct(d.factor.cargos)"></div></div>
                            <div class="erp-kpi c-verde"><div class="k-label">Importe de la propuesta</div><div class="k-valor" x-text="money(d.totales.total)"></div>
                                <div class="k-nota" x-show="p.licitacion?.monto_estimado > 0" x-text="'Estimado de la convocatoria ' + money(p.licitacion?.monto_estimado) + ' (' + dif(d.totales.total, p.licitacion?.monto_estimado) + ')'"></div></div>
                            <div class="erp-kpi c-info"><div class="k-label">Factor de salario real</div><div class="k-valor" x-text="num(d.fsr.fsr, 4)"></div>
                                <div class="k-nota" x-text="'Tp ' + num(d.fsr.tp, 2) + ' / Tl ' + num(d.fsr.tl, 2) + ' · cargas ' + num(d.fsr.cargas, 2) + '%'"></div></div>
                        </div>

                        <div class="erp-nav">
                            <template x-for="t in tabs" :key="t.id">
                                <button type="button" :class="{ activo: tab === t.id }" @click="irA(t.id)"><i :class="t.icon"></i> <span x-text="t.label"></span>
                                    <span class="cuenta" x-show="t.count && t.count()" x-text="t.count && t.count()"></span></button>
                            </template>
                        </div>

                        {{-- ======================= DATOS Y FACTORES ======================= --}}
                        <div x-show="tab === 'datos'" class="grid gap-4 lg:grid-cols-3">
                            <div class="erp-panel w-full-in">
                                <h4 class="erp-h4"><i class="fas fa-info-circle"></i> Datos</h4>
                                <div class="grid grid-cols-2 gap-3">
                                    <div class="col-span-2"><label class="campo">Nombre</label><input type="text" x-model="f.nombre" maxlength="255"></div>
                                    <div class="col-span-2"><label class="campo">Licitación</label>
                                        <select x-model="f.licitacion_id"><option value="">Sin licitación</option>
                                            @foreach ($licitaciones as $l)<option value="{{ $l->id }}">{{ $l->no_licitacion }} — {{ \Illuminate\Support\Str::limit($l->nombre, 60) }}</option>@endforeach</select></div>
                                    <div><label class="campo">Fecha de precios</label><input type="date" x-model="f.fecha_base"></div>
                                    <div><label class="campo">Moneda</label><select x-model="f.moneda"><option>MXN</option><option>USD</option></select></div>
                                    <div><label class="campo">Inicio de la obra</label><input type="date" x-model="f.fecha_inicio"></div>
                                    <div><label class="campo">Plazo (días naturales)</label><input type="number" min="1" x-model="f.plazo_dias"></div>
                                    <div><label class="campo">Periodo del programa</label><select x-model="f.periodo_programa"><option value="semana">Semana</option><option value="quincena">Quincena</option><option value="mes">Mes</option></select></div>
                                    <div><label class="campo">Estatus</label><select x-model="f.estatus"><option value="borrador">Borrador</option><option value="revision">En revisión</option><option value="cerrado">Cerrado</option></select></div>
                                    <div class="col-span-2"><label class="campo">Notas</label><textarea rows="2" x-model="f.notas"></textarea></div>
                                </div>
                            </div>
                            <div class="erp-panel w-full-in">
                                <h4 class="erp-h4"><i class="fas fa-percentage"></i> Sobrecosto</h4>
                                <div class="grid grid-cols-2 gap-3">
                                    <div><label class="campo">Indirectos de oficina %</label><input type="number" step="0.0001" x-model="f.pct_indirectos_oficina"></div>
                                    <div><label class="campo">Indirectos de campo %</label><input type="number" step="0.0001" x-model="f.pct_indirectos_campo"></div>
                                    <div><label class="campo">Financiamiento %</label><input type="number" step="0.0001" x-model="f.pct_financiamiento"><div class="text-[11px] text-gray-500">Sobre CD + indirectos; negativo si el anticipo supera los egresos</div></div>
                                    <div><label class="campo">Utilidad %</label><input type="number" step="0.0001" x-model="f.pct_utilidad"><div class="text-[11px] text-gray-500">Sobre CD + I + F</div></div>
                                    <div><label class="campo">Cargos adicionales %</label><input type="number" step="0.0001" x-model="f.pct_cargos_adicionales"><div class="text-[11px] text-gray-500">Derechos e inspección que fije la convocante</div></div>
                                    <div><label class="campo">Herramienta menor %</label><input type="number" step="0.0001" x-model="f.pct_herramienta"><div class="text-[11px] text-gray-500">De la mano de obra de cada concepto</div></div>
                                </div>
                                <div class="mt-3 rounded bg-gray-50 p-2 text-sm">Factor resultante: <b x-text="num(factorLocal(), 4)"></b>
                                    <div class="text-xs text-gray-500">PU = CD × (1 + I) × (1 + F) × (1 + U) × (1 + CA)</div></div>
                            </div>
                            <div class="erp-panel w-full-in">
                                <h4 class="erp-h4"><i class="fas fa-hard-hat"></i> Factor de salario real</h4>
                                <div class="grid grid-cols-3 gap-2">
                                    <template x-for="c in camposFsr" :key="c.k">
                                        <div><label class="campo" x-text="c.label"></label><input type="number" step="0.01" min="0" x-model="f.fsr[c.k]"></div>
                                    </template>
                                </div>
                                <div class="mt-3 rounded bg-gray-50 p-2 text-sm">
                                    FSR = Tp / Tl × (1 + cargas) = <b x-text="num(fsrLocal().fsr, 4)"></b>
                                    <div class="text-xs text-gray-500" x-text="'Tp ' + num(fsrLocal().tp, 2) + ' días pagados · Tl ' + num(fsrLocal().tl, 2) + ' días laborados · cargas ' + num(fsrLocal().cargas, 2) + '%'"></div>
                                    <div class="text-[11px] text-gray-500">Las cuotas IMSS varían con el salario y la prima de riesgo de la empresa: ajústalas a tu determinación. Una categoría puede tener su propio FSR.</div>
                                </div>
                            </div>
                            <div class="lg:col-span-3 text-right"><button class="erp-btn" @click="guardarDatos()" :disabled="soloLectura() && f.estatus === 'cerrado'"><i class="fas fa-save"></i> Guardar y recalcular</button></div>
                        </div>

                        {{-- ======================= INSUMOS ======================= --}}
                        <div x-show="tab === 'insumos'">
                            <div class="erp-toolbar">
                                <select x-model="filtroTipo"><option value="">Todos los tipos</option>@foreach ($tipos as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select>
                                <input type="search" x-model="buscaInsumo" placeholder="Buscar clave o descripción">
                                <div class="ml-auto flex flex-wrap gap-2" x-show="!soloLectura()">
                                    <button class="erp-btn b-gris" @click="copiarInsumos()"><i class="fas fa-copy"></i> Copiar de otro presupuesto</button>
                                    <button class="erp-btn b-info" @click="pegar('insumos')"><i class="fas fa-paste"></i> Pegar de Excel</button>
                                    <button class="erp-btn" @click="abrirInsumo()"><i class="fas fa-plus"></i> Insumo</button>
                                </div>
                            </div>
                            <div class="overflow-x-auto">
                                <table>
                                    <thead><tr><th>Clave</th><th>Descripción</th><th>Unidad</th><th class="text-right">Costo base</th><th class="text-right">Costo real</th><th class="text-right">Usos</th><th></th></tr></thead>
                                    <tbody>
                                        <template x-for="i in insumosFiltrados()" :key="i.id">
                                            <tr>
                                                <td class="whitespace-nowrap"><b x-text="i.clave"></b><div class="text-[11px]" :class="'tipo-' + i.tipo" x-text="tipos[i.tipo]"></div></td>
                                                <td x-text="i.descripcion"></td>
                                                <td x-text="i.unidad"></td>
                                                <td class="num" x-text="money(i.costo, 4)"></td>
                                                <td class="num font-semibold"><span x-text="money(i.costo_real, 4)"></span>
                                                    <div class="text-[11px] font-normal text-gray-500" x-show="i.tipo === 'mano_obra'" x-text="'× FSR ' + num(i.fsr || d.fsr.fsr, 4) + (i.fsr ? ' (propio)' : '')"></div>
                                                    <div class="text-[11px] font-normal text-gray-500" x-show="i.tipo === 'equipo'">costo horario</div></td>
                                                <td class="num" x-text="i.usos"></td>
                                                <td class="whitespace-nowrap text-right" x-show="!soloLectura()">
                                                    <button class="erp-ico" title="Editar" @click="abrirInsumo(i)"><i class="fas fa-pen"></i></button>
                                                    <button class="erp-ico b-rojo" title="Eliminar" @click="eliminar('insumos', i)"><i class="fas fa-trash"></i></button>
                                                </td>
                                            </tr>
                                        </template>
                                        <tr x-show="!insumosFiltrados().length"><td colspan="7" class="py-6 text-center text-gray-500">Sin insumos. Agrégalos uno por uno, pégalos de Excel o cópialos de otro presupuesto.</td></tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        {{-- ======================= CATÁLOGO Y ANÁLISIS ======================= --}}
                        <div x-show="tab === 'catalogo' || tab === 'basicos'">
                            <div class="erp-toolbar">
                                <input type="search" x-model="buscaConcepto" placeholder="Buscar clave, descripción o partida">
                                <label class="flex items-center gap-1 text-sm" x-show="tab === 'catalogo'"><input type="checkbox" x-model="soloSinAnalisis"> Sólo sin análisis</label>
                                <div class="ml-auto flex flex-wrap gap-2" x-show="!soloLectura()">
                                    <template x-if="tab === 'catalogo'"><div class="flex gap-2">
                                        <button x-show="d.ofertas?.length" class="erp-btn b-gris" @click="importarOferta()"><i class="fas fa-file-import"></i> Catálogo de una oferta</button>
                                        <button class="erp-btn b-info" @click="pegar('conceptos')"><i class="fas fa-paste"></i> Pegar catálogo</button>
                                    </div></template>
                                    <button class="erp-btn" @click="abrirConcepto(null, tab === 'basicos')"><i class="fas fa-plus"></i> <span x-text="tab === 'basicos' ? 'Básico' : 'Concepto'"></span></button>
                                </div>
                            </div>
                            <p x-show="tab === 'basicos'" class="mb-3 text-xs text-gray-500">Básicos y auxiliares (concreto hecho en obra, mortero, cuadrillas…): se analizan una vez y se usan como insumo dentro de otras matrices, a costo directo.</p>
                            <div class="overflow-x-auto">
                                <table>
                                    <thead><tr><th>Clave</th><th>Descripción</th><th>Unidad</th><th class="text-right" x-show="tab === 'catalogo'">Cantidad</th><th class="text-right">Costo directo</th>
                                        <th class="text-right" x-show="tab === 'catalogo'">P. unitario</th><th class="text-right" x-show="tab === 'catalogo'">Importe</th><th x-show="tab === 'basicos'">Se usa en</th><th></th></tr></thead>
                                    <tbody>
                                        <template x-for="fila in filasCatalogo()" :key="fila.k">
                                            <tr :class="fila.sub ? 'subtotal' : ''">
                                                <template x-if="fila.sub"><td :colspan="tab === 'catalogo' ? 6 : 4" x-text="fila.sub"></td></template>
                                                <template x-if="fila.sub"><td class="num" x-text="tab === 'catalogo' ? money(fila.importe) : ''"></td></template>
                                                <template x-if="fila.sub"><td></td></template>
                                                <template x-if="!fila.sub"><td class="whitespace-nowrap font-semibold" x-text="fila.c.clave"></td></template>
                                                <template x-if="!fila.sub"><td><div class="line-clamp-2" x-text="fila.c.descripcion" :title="fila.c.descripcion"></div>
                                                    <span x-show="!fila.c.analisis.renglones.length" class="erp-badge bg-amber-100 text-amber-800">Sin análisis</span></td></template>
                                                <template x-if="!fila.sub"><td x-text="fila.c.unidad"></td></template>
                                                <template x-if="!fila.sub && tab === 'catalogo'"><td class="num" x-text="num(fila.c.cantidad, 4)"></td></template>
                                                <template x-if="!fila.sub"><td class="num" x-text="money(fila.c.costo_directo, 4)"></td></template>
                                                <template x-if="!fila.sub && tab === 'catalogo'"><td class="num font-semibold" x-text="money(fila.c.precio_unitario)"></td></template>
                                                <template x-if="!fila.sub && tab === 'catalogo'"><td class="num" x-text="money(fila.c.importe)"></td></template>
                                                <template x-if="!fila.sub && tab === 'basicos'"><td class="text-xs" x-text="fila.c.usado_en.join(', ') || '—'"></td></template>
                                                <template x-if="!fila.sub"><td class="whitespace-nowrap text-right">
                                                    <button class="erp-ico b-verde" title="Análisis de precio unitario" @click="abrirAnalisis(fila.c)"><i class="fas fa-calculator"></i></button>
                                                    <button x-show="!soloLectura()" class="erp-ico" title="Editar" @click="abrirConcepto(fila.c)"><i class="fas fa-pen"></i></button>
                                                    <button x-show="!soloLectura()" class="erp-ico b-rojo" title="Eliminar" @click="eliminar('conceptos', fila.c)"><i class="fas fa-trash"></i></button>
                                                </td></template>
                                            </tr>
                                        </template>
                                        <tr x-show="!filasCatalogo().length"><td colspan="9" class="py-6 text-center text-gray-500" x-text="tab === 'catalogo' ? 'Sin conceptos. Pega el catálogo de la convocatoria o tómalo de una oferta.' : 'Sin básicos.'"></td></tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        {{-- ======================= EXPLOSIÓN ======================= --}}
                        <div x-show="tab === 'explosion'">
                            <p class="mb-3 text-sm text-gray-600">Cantidades totales de cada insumo para ejecutar todo el catálogo, con los básicos desglosados. La suma más la herramienta menor es el costo directo del presupuesto.</p>
                            <div class="overflow-x-auto">
                                <table>
                                    <thead><tr><th>Clave</th><th>Descripción</th><th>Unidad</th><th class="text-right">Cantidad</th><th class="text-right">Costo</th><th class="text-right">Importe</th><th class="text-right">%</th></tr></thead>
                                    <tbody>
                                        <template x-for="fila in filasExplosion()" :key="fila.k">
                                            <tr :class="fila.sub ? 'subtotal' : ''">
                                                <td x-text="fila.sub ? '' : fila.e.clave" class="whitespace-nowrap"></td>
                                                <td x-text="fila.sub || fila.e.descripcion"></td>
                                                <td x-text="fila.sub ? '' : fila.e.unidad"></td>
                                                <td class="num" x-text="fila.sub ? '' : num(fila.e.cantidad, 4)"></td>
                                                <td class="num" x-text="fila.sub ? '' : money(fila.e.costo, 4)"></td>
                                                <td class="num" x-text="money(fila.sub ? fila.importe : fila.e.importe)"></td>
                                                <td class="num" x-text="num((fila.sub ? fila.importe : fila.e.importe) / (d.explosion.total || 1) * 100, 2) + '%'"></td>
                                            </tr>
                                        </template>
                                        <tr class="subtotal"><td></td><td>Herramienta menor</td><td colspan="3"></td><td class="num" x-text="money(d.explosion.herramienta)"></td><td></td></tr>
                                        <tr class="subtotal"><td></td><td>Total costo directo</td><td colspan="3"></td><td class="num" x-text="money(d.explosion.total)"></td><td></td></tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        {{-- ======================= PROGRAMA ======================= --}}
                        <div x-show="tab === 'programa'">
                            <div x-show="!d.programa.periodos.n" class="rounded border border-amber-300 bg-amber-50 p-3 text-sm text-amber-800">Captura el plazo de ejecución (y de preferencia el inicio) en Datos y factores para armar el programa.</div>
                            <template x-if="d.programa.periodos.n">
                                <div>
                                    <div class="erp-toolbar" x-show="!soloLectura()">
                                        <span class="text-sm">Repartir parejo del periodo</span>
                                        <input type="number" min="1" :max="d.programa.periodos.n" x-model.number="uniforme.desde" style="width:70px">
                                        <span class="text-sm">al</span>
                                        <input type="number" min="1" :max="d.programa.periodos.n" x-model.number="uniforme.hasta" style="width:70px">
                                        <button class="erp-btn chico b-gris" @click="repartir(true)">a los marcados</button>
                                        <button class="erp-btn chico b-gris" @click="repartir(false)">a todos</button>
                                        <button class="erp-btn ml-auto" @click="guardarPrograma()" :disabled="!programaSucio"><i class="fas fa-save"></i> Guardar programa</button>
                                    </div>
                                    <div x-show="d.programa.incompletos.length" class="mb-3 text-xs text-red-700" x-text="d.programa.incompletos.length + ' concepto(s) no suman 100%: ' + d.programa.incompletos.slice(0, 12).map(x => x.clave + ' (' + x.suma + '%)').join(', ')"></div>
                                    <div class="overflow-x-auto">
                                        <table>
                                            <thead><tr><th></th><th>Clave</th><th class="text-right">Importe</th>
                                                <template x-for="(et, k) in d.programa.periodos.etiquetas" :key="k"><th class="text-center" x-text="et"></th></template><th class="text-right">Suma</th></tr></thead>
                                            <tbody>
                                                <template x-for="c in catalogo()" :key="c.id">
                                                    <tr>
                                                        <td><input type="checkbox" :value="c.id" x-model.number="marcados"></td>
                                                        <td class="whitespace-nowrap" :title="c.descripcion" x-text="c.clave"></td>
                                                        <td class="num" x-text="money(c.importe)"></td>
                                                        <template x-for="(et, k) in d.programa.periodos.etiquetas" :key="k">
                                                            <td><input class="celda" type="number" step="0.01" min="0" max="100" :disabled="soloLectura()" :value="prog[c.id]?.[k] || ''" @change="setProg(c.id, k, $event.target.value)"></td>
                                                        </template>
                                                        <td class="num" :class="Math.abs(sumaProg(c.id) - 100) > 0.01 ? 'text-red-700 font-semibold' : 'text-green-800'" x-text="num(sumaProg(c.id), 2) + '%'"></td>
                                                    </tr>
                                                </template>
                                                <tr class="subtotal"><td></td><td>Montos</td><td class="num" x-text="money(d.totales.total)"></td>
                                                    <template x-for="(m, k) in montosLocal()" :key="k"><td class="num" x-text="money(m)"></td></template><td></td></tr>
                                                <tr class="subtotal"><td></td><td>Acumulado</td><td></td>
                                                    <template x-for="(m, k) in acumuladoLocal()" :key="k"><td class="num" x-text="money(m)"></td></template><td></td></tr>
                                            </tbody>
                                        </table>
                                    </div>
                                    <h4 class="erp-h4 mt-4">Erogaciones por tipo de insumo (costo directo)</h4>
                                    <div class="overflow-x-auto">
                                        <table>
                                            <thead><tr><th>Tipo</th><template x-for="(et, k) in d.programa.periodos.etiquetas" :key="k"><th class="text-center" x-text="et"></th></template></tr></thead>
                                            <tbody>
                                                <template x-for="(fila, t) in d.programa.por_tipo" :key="t">
                                                    <tr><td x-text="tipos[t] || 'Herramienta menor'"></td><template x-for="(v, k) in fila" :key="k"><td class="num" x-text="money(v)"></td></template></tr>
                                                </template>
                                            </tbody>
                                        </table>
                                        <p class="mt-1 text-xs text-gray-500">Calculado con el programa guardado.</p>
                                    </div>
                                </div>
                            </template>
                        </div>

                        {{-- ======================= FORMATOS ======================= --}}
                        <div x-show="tab === 'formatos'" class="grid gap-3 md:grid-cols-3">
                            <template x-for="fm in formatos" :key="fm.tipo">
                                <a class="erp-panel block hover:bg-blue-50" target="_blank" :href="'/proyectos/precios-unitarios/' + id + '/formato?tipo=' + fm.tipo">
                                    <div class="erp-h4 m-0"><i :class="fm.icon"></i> <span x-text="fm.titulo"></span></div>
                                    <div class="text-xs text-gray-500" x-text="fm.nota"></div>
                                </a>
                            </template>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </section>

    {{-- ======================= Editor de insumo ======================= --}}
    <div class="modal-fondo" x-show="ins.abierto" x-cloak @keydown.escape.window="ins.abierto = false" @click.self="ins.abierto = false">
        <div class="modal-caja w-full-in">
            <header x-text="ins.id ? 'Insumo ' + ins.f.clave : 'Nuevo insumo'"></header>
            <div class="grid grid-cols-2 gap-3 p-4">
                <div><label class="campo">Tipo *</label><select x-model="ins.f.tipo">@foreach ($tipos as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div>
                <div><label class="campo">Clave *</label><input type="text" maxlength="30" x-model="ins.f.clave"></div>
                <div class="col-span-2"><label class="campo">Descripción *</label><input type="text" maxlength="500" x-model="ins.f.descripcion"></div>
                <div><label class="campo">Unidad *</label><input type="text" maxlength="20" x-model="ins.f.unidad" :placeholder="{ mano_obra: 'jor', equipo: 'hr' }[ins.f.tipo] || 'm3, kg, pza…'"></div>
                <div><label class="campo" x-text="{ mano_obra: 'Salario base diario *', equipo: 'Valor de adquisición *' }[ins.f.tipo] || 'Costo *'"></label><input type="number" step="0.0001" min="0" x-model="ins.f.costo"></div>
                <template x-if="ins.f.tipo === 'mano_obra'">
                    <div class="col-span-2 grid grid-cols-2 gap-3">
                        <div><label class="campo">FSR propio (vacío = el del presupuesto)</label><input type="number" step="0.0001" min="1" max="5" x-model="ins.f.fsr" :placeholder="num(d.fsr.fsr, 4)"></div>
                        <div class="flex items-end text-sm">Salario real: <b class="ml-1" x-text="money((Number(ins.f.costo) || 0) * (Number(ins.f.fsr) || d.fsr.fsr), 4)"></b></div>
                    </div>
                </template>
                <template x-if="ins.f.tipo === 'equipo'">
                    <div class="col-span-2">
                        <h4 class="erp-h4 mt-2">Costo horario</h4>
                        <div class="grid grid-cols-3 gap-3">
                            <template x-for="c in camposCh" :key="c.k">
                                <div><label class="campo" x-text="c.label"></label><input type="number" step="0.0001" min="0" x-model="ins.f.datos[c.k]"></div>
                            </template>
                            <div><label class="campo">Operador</label>
                                <select x-model="ins.f.datos.operador_id"><option value="">Sin operador</option>
                                    <template x-for="o in d.insumos.filter(x => x.tipo === 'mano_obra')" :key="o.id"><option :value="o.id" x-text="o.clave + ' · ' + o.descripcion" :selected="String(o.id) === String(ins.f.datos.operador_id)"></option></template></select></div>
                        </div>
                        <table class="mt-3">
                            <tbody>
                                <template x-for="(v, k) in chLocal()" :key="k">
                                    <tr :class="k === 'total' ? 'subtotal' : ''"><td x-text="chEtiquetas[k]"></td><td class="num" x-text="money(v, 4)"></td></tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </template>
            </div>
            <div class="flex justify-end gap-2 border-t p-3">
                <button class="erp-btn b-gris" @click="ins.abierto = false">Cancelar</button>
                <button class="erp-btn" @click="guardarInsumo()"><i class="fas fa-save"></i> Guardar</button>
            </div>
        </div>
    </div>

    {{-- ======================= Editor de concepto ======================= --}}
    <div class="modal-fondo" x-show="con.abierto" x-cloak @keydown.escape.window="con.abierto = false" @click.self="con.abierto = false">
        <div class="modal-caja w-full-in">
            <header x-text="(con.f.es_basico ? 'Básico ' : 'Concepto ') + (con.f.clave || 'nuevo')"></header>
            <div class="grid grid-cols-3 gap-3 p-4">
                <div><label class="campo">Clave *</label><input type="text" maxlength="50" x-model="con.f.clave"></div>
                <div><label class="campo">Unidad *</label><input type="text" maxlength="20" x-model="con.f.unidad"></div>
                <div x-show="!con.f.es_basico"><label class="campo">Cantidad *</label><input type="number" step="0.0001" min="0" x-model="con.f.cantidad"></div>
                <div class="col-span-3"><label class="campo">Descripción *</label><textarea rows="4" maxlength="5000" x-model="con.f.descripcion"></textarea></div>
                <template x-if="!con.f.es_basico"><div class="col-span-3 grid grid-cols-3 gap-3">
                    <div><label class="campo">Frente</label><input type="text" maxlength="100" x-model="con.f.frente"></div>
                    <div><label class="campo">Partida</label><input type="text" maxlength="100" x-model="con.f.partida"></div>
                    <div><label class="campo">Subpartida</label><input type="text" maxlength="100" x-model="con.f.subpartida"></div>
                </div></template>
                <div><label class="campo">Herramienta % (vacío = general)</label><input type="number" step="0.0001" min="0" x-model="con.f.pct_herramienta" :placeholder="p.pct_herramienta"></div>
                <div><label class="campo">Orden</label><input type="number" min="0" x-model="con.f.orden"></div>
                <label class="mt-5 flex items-center gap-2 text-sm"><input type="checkbox" x-model="con.f.es_basico"> Es básico / auxiliar</label>
            </div>
            <div class="flex justify-end gap-2 border-t p-3">
                <button class="erp-btn b-gris" @click="con.abierto = false">Cancelar</button>
                <button class="erp-btn" @click="guardarConcepto()"><i class="fas fa-save"></i> Guardar</button>
            </div>
        </div>
    </div>

    {{-- ======================= Análisis de precio unitario ======================= --}}
    <div class="modal-fondo" x-show="apu.abierto" x-cloak @keydown.escape.window="apu.abierto = false" @click.self="apu.abierto = false">
        <div class="modal-caja ancha">
            <header><span x-text="'Análisis de precio unitario · ' + (apu.c?.clave || '')"></span> <span class="text-sm font-normal text-gray-600" x-text="'(' + (apu.c?.unidad || '') + ')'"></span></header>
            <div class="p-4">
                <p class="mb-3 text-sm" x-text="apu.c?.descripcion"></p>
                <div class="overflow-x-auto">
                    <table>
                        <thead><tr><th style="min-width:300px">Insumo / básico</th><th>Unidad</th><th class="text-right">Cantidad</th><th class="text-right" title="Para mano de obra y equipo: unidades del concepto por jornada u hora">Rendimiento</th>
                            <th class="text-right">Desp. %</th><th class="text-right">Costo</th><th class="text-right">Importe</th><th></th></tr></thead>
                        <tbody>
                            <template x-for="(r, k) in apu.renglones" :key="r._k">
                                <tr>
                                    <td><select x-model="r.ref" @change="refrescarRenglon(r)" :disabled="soloLectura()" class="w-full">
                                        <option value="">Elegir…</option>
                                        <template x-for="g in opcionesMatriz()" :key="g.label"><optgroup :label="g.label">
                                            <template x-for="o in g.items" :key="o.ref"><option :value="o.ref" x-text="o.t" :selected="o.ref === r.ref"></option></template>
                                        </optgroup></template>
                                    </select></td>
                                    <td x-text="infoRef(r.ref)?.unidad || ''"></td>
                                    <td><input class="celda" type="number" step="0.000001" min="0" x-model="r.cantidad" @input="r.rendimiento = r.cantidad > 0 ? +(1 / r.cantidad).toFixed(4) : ''" :disabled="soloLectura()"></td>
                                    <td><input class="celda" type="number" step="0.0001" min="0" x-model="r.rendimiento" x-show="['mano_obra', 'equipo'].includes(infoRef(r.ref)?.tipo)"
                                        @input="r.cantidad = r.rendimiento > 0 ? +(1 / r.rendimiento).toFixed(6) : ''" :disabled="soloLectura()"></td>
                                    <td><input class="celda" type="number" step="0.01" min="0" max="100" x-model="r.desperdicio" :disabled="soloLectura()"></td>
                                    <td class="num" x-text="money(infoRef(r.ref)?.costo || 0, 4)"></td>
                                    <td class="num font-semibold" x-text="money(importeRenglon(r), 4)"></td>
                                    <td><button x-show="!soloLectura()" class="erp-ico b-rojo" @click="apu.renglones.splice(k, 1)"><i class="fas fa-times"></i></button></td>
                                </tr>
                            </template>
                            <tr x-show="!soloLectura()"><td colspan="8"><button class="erp-btn chico" @click="apu.renglones.push({ _k: ++seq, ref: '', cantidad: '', rendimiento: '', desperdicio: 0 })"><i class="fas fa-plus"></i> Renglón</button>
                                <select class="ml-2" @change="copiarMatriz($event.target.value); $event.target.value = ''"><option value="">Copiar análisis de…</option>
                                    <template x-for="o in d.conceptos.filter(x => x.id !== apu.c?.id && x.analisis.renglones.length)" :key="o.id"><option :value="o.id" x-text="o.clave"></option></template></select></td></tr>
                        </tbody>
                    </table>
                </div>
                <div class="mt-3 grid gap-4 md:grid-cols-2">
                    <table>
                        <tbody>
                            <template x-for="t in ['material', 'mano_obra', 'equipo', 'subcontrato', 'basico']" :key="t">
                                <tr x-show="subtotalTipo(t)"><td x-text="t === 'basico' ? 'Básicos' : tipos[t]"></td><td class="num" x-text="money(subtotalTipo(t), 4)"></td></tr>
                            </template>
                            <tr><td x-text="'Herramienta menor ' + num(pctHerr(), 4) + '% de la mano de obra'"></td><td class="num" x-text="money(herramientaLocal(), 4)"></td></tr>
                            <tr class="subtotal"><td>Costo directo</td><td class="num" x-text="money(cdLocal(), 4)"></td></tr>
                        </tbody>
                    </table>
                    <table>
                        <tbody>
                            <template x-for="s in sobrecostoLocal().filas" :key="s.t"><tr><td x-text="s.t"></td><td class="num" x-text="money(s.v, 4)"></td></tr></template>
                            <tr class="subtotal"><td x-text="apu.c?.es_basico ? 'Precio (el básico entra a costo directo)' : 'Precio unitario'"></td><td class="num" x-text="money(sobrecostoLocal().pu)"></td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="flex justify-end gap-2 border-t p-3">
                <button class="erp-btn b-gris" @click="apu.abierto = false">Cerrar</button>
                <button x-show="!soloLectura()" class="erp-btn" @click="guardarMatriz()"><i class="fas fa-save"></i> Guardar análisis</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
function puEditor(id) {
    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
    const tipos = @json($tipos);
    const base = `/proyectos/precios-unitarios/${id}`;
    let seq = 0;
    return {
        id, tipos, cargando: true, p: {}, f: { fsr: {} }, tab: 'catalogo', seq: 0,
        // Estructura vacía mientras llegan los datos (los modales se evalúan desde el inicio)
        d: { insumos: [], conceptos: [], ofertas: [], otros: [], totales: {}, fsr: {}, ch_omision: {},
            factor: { indirectos: 0, financiamiento: 0, utilidad: 0, cargos: 0, factor: 1 },
            explosion: { filas: [], herramienta: 0, total: 0 }, programa: { periodos: { n: 0, etiquetas: [] }, incompletos: [], por_tipo: {}, montos: [], acumulado: [] } },
        filtroTipo: '', buscaInsumo: '', buscaConcepto: '', soloSinAnalisis: false,
        ins: { abierto: false, id: null, f: { datos: {} } }, con: { abierto: false, id: null, f: {} }, apu: { abierto: false, c: null, renglones: [] },
        prog: {}, programaSucio: false, marcados: [], uniforme: { desde: 1, hasta: 1 },
        camposFsr: [
            { k: 'aguinaldo', label: 'Aguinaldo (días)' }, { k: 'vacaciones', label: 'Vacaciones (días)' }, { k: 'prima_vacacional', label: 'Prima vacacional %' },
            { k: 'domingos', label: 'Domingos' }, { k: 'festivos', label: 'Festivos' }, { k: 'clima', label: 'Clima' },
            { k: 'costumbre', label: 'Costumbre' }, { k: 'otros_no_laborados', label: 'Otros no laborados' }, { k: 'imss', label: 'IMSS %' },
            { k: 'infonavit', label: 'INFONAVIT %' }, { k: 'retiro', label: 'Retiro (SAR) %' }, { k: 'isn', label: 'Impuesto sobre nómina %' },
        ],
        camposCh: [
            { k: 'rescate', label: 'Valor de rescate %' }, { k: 'vida_horas', label: 'Vida económica (hr)' }, { k: 'horas_anio', label: 'Horas trabajadas al año' },
            { k: 'tasa_interes', label: 'Tasa de interés anual %' }, { k: 'prima_seguros', label: 'Prima de seguros anual %' }, { k: 'ko', label: 'Factor de mantenimiento (Ko)' },
            { k: 'combustible_lh', label: 'Combustible (l/hr)' }, { k: 'precio_combustible', label: 'Precio combustible ($/l)' }, { k: 'lubricante_lh', label: 'Lubricante (l/hr)' },
            { k: 'precio_lubricante', label: 'Precio lubricante ($/l)' }, { k: 'valor_llantas', label: 'Valor de llantas' }, { k: 'vida_llantas', label: 'Vida de llantas (hr)' },
            { k: 'otros_hora', label: 'Otros consumos ($/hr)' }, { k: 'horas_turno', label: 'Horas efectivas por turno' },
        ],
        chEtiquetas: { depreciacion: 'Depreciación', inversion: 'Inversión', seguros: 'Seguros', mantenimiento: 'Mantenimiento', combustible: 'Combustible', lubricantes: 'Lubricantes',
            llantas: 'Llantas', otros: 'Otros consumos', operacion: 'Operación', total: 'Costo horario' },
        formatos: [
            { tipo: 'catalogo', titulo: 'Catálogo de conceptos', nota: 'Con precio unitario en número e importe', icon: 'fas fa-list' },
            { tipo: 'analisis', titulo: 'Análisis de precios unitarios', nota: 'Una matriz por concepto con su sobrecosto', icon: 'fas fa-calculator' },
            { tipo: 'basicos', titulo: 'Análisis de básicos', nota: 'Auxiliares usados en las matrices', icon: 'fas fa-cubes' },
            { tipo: 'explosion', titulo: 'Explosión de insumos', nota: 'Listado de insumos con cantidades e importes', icon: 'fas fa-boxes' },
            { tipo: 'fsr', titulo: 'Factor de salario real', nota: 'Cálculo y salarios reales por categoría', icon: 'fas fa-hard-hat' },
            { tipo: 'costo_horario', titulo: 'Costos horarios', nota: 'Análisis por equipo', icon: 'fas fa-truck-monster' },
            { tipo: 'programa', titulo: 'Programa de montos', nota: 'Erogaciones por periodo y por tipo de insumo', icon: 'fas fa-calendar-alt' },
        ],
        get tabs() {
            return [
                { id: 'datos', label: 'Datos y factores', icon: 'fas fa-sliders-h' },
                { id: 'insumos', label: 'Insumos', icon: 'fas fa-boxes', count: () => (this.d.insumos || []).length },
                { id: 'basicos', label: 'Básicos', icon: 'fas fa-cubes', count: () => (this.d.conceptos || []).filter(c => c.es_basico).length },
                { id: 'catalogo', label: 'Catálogo y análisis', icon: 'fas fa-calculator', count: () => this.d.totales?.sin_matriz || 0 },
                { id: 'explosion', label: 'Explosión de insumos', icon: 'fas fa-sitemap' },
                { id: 'programa', label: 'Programa', icon: 'fas fa-calendar-alt', count: () => this.d.programa?.incompletos?.length || 0 },
                { id: 'formatos', label: 'Formatos', icon: 'fas fa-print' },
            ];
        },

        // ---------------------------------------------------------- utilidades
        money(v, dec = 2) { return '$' + (Number(v) || 0).toLocaleString('es-MX', { minimumFractionDigits: 2, maximumFractionDigits: dec }); },
        num(v, dec = 2) { return (Number(v) || 0).toLocaleString('es-MX', { minimumFractionDigits: 0, maximumFractionDigits: dec }); },
        pct(v) { return this.num((Number(v) || 0) * 100, 2) + '%'; },
        dif(a, b) { const x = (a / b - 1) * 100; return (x > 0 ? '+' : '') + this.num(x, 2) + '%'; },
        soloLectura() { return this.p.estatus === 'cerrado'; },
        irA(t) { this.tab = t; history.replaceState(null, '', '#' + t); },
        ok(m) { Swal.fire({ icon: 'success', title: m, timer: 1600, showConfirmButton: false }); },
        error(m) { Swal.fire({ icon: 'error', title: 'No se pudo', html: String(m).split('\n').map(x => x.replace(/</g, '&lt;')).join('<br>'), confirmButtonColor: '#083CAE' }); },
        async api(method, url, body) {
            const r = await fetch(url, { method, headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token }, body: body ? JSON.stringify(body) : undefined });
            let j = {}; try { j = await r.json(); } catch (e) { j = { success: false, message: 'Respuesta inválida del servidor (' + r.status + ')' }; }
            if (!r.ok || j.success === false) throw new Error(j.errors ? Object.values(j.errors).flat().join('\n') : (j.message || 'Error ' + r.status));
            return j;
        },
        async ejecutar(fn, mensaje) {
            try { const j = await fn(); this.ok(mensaje || j.message || 'Listo'); await this.cargar(); return j || true; }
            catch (e) { this.error(e.message); return false; }
        },

        // ---------------------------------------------------------- carga
        async cargar() {
            const h = location.hash.slice(1);
            if (this.cargando && this.tabs.some(t => t.id === h)) this.tab = h;
            try {
                this.d = await this.api('GET', base + '/datos');
                this.p = this.d.presupuesto;
                if (this.cargando && !h && !this.d.insumos.length) this.tab = 'datos';
                const campos = ['nombre', 'licitacion_id', 'moneda', 'fecha_base', 'fecha_inicio', 'plazo_dias', 'periodo_programa', 'estatus', 'notas',
                    'pct_indirectos_oficina', 'pct_indirectos_campo', 'pct_financiamiento', 'pct_utilidad', 'pct_cargos_adicionales', 'pct_herramienta'];
                this.f = Object.fromEntries(campos.map(k => [k, this.p[k] ?? '']));
                this.f.licitacion_id = this.p.licitacion_id ? String(this.p.licitacion_id) : '';
                this.f.fsr = { ...this.d.fsr.parametros };
                this.prog = Object.fromEntries(this.d.conceptos.filter(c => !c.es_basico).map(c => [c.id, [...(c.programa || [])]]));
                this.programaSucio = false;
                this.uniforme.hasta = Math.max(1, this.d.programa.periodos.n);
                if (this.apu.abierto && this.apu.c) this.apu.c = this.d.conceptos.find(c => c.id === this.apu.c.id) || null;
            } catch (e) { this.error(e.message); }
            this.cargando = false;
        },

        // ---------------------------------------------------------- datos y factores
        fsrLocal() {
            const n = k => Number(this.f.fsr?.[k]) || 0;
            const tp = 365 + n('aguinaldo') + n('vacaciones') * n('prima_vacacional') / 100;
            const tl = 365 - n('domingos') - n('festivos') - n('vacaciones') - n('clima') - n('costumbre') - n('otros_no_laborados');
            const cargas = n('imss') + n('infonavit') + n('retiro') + n('isn');
            return { tp, tl, cargas, fsr: tl > 0 ? tp / tl * (1 + cargas / 100) : 0 };
        },
        factorLocal() {
            const n = k => (Number(this.f[k]) || 0) / 100;
            return (1 + n('pct_indirectos_oficina') + n('pct_indirectos_campo')) * (1 + n('pct_financiamiento')) * (1 + n('pct_utilidad')) * (1 + n('pct_cargos_adicionales'));
        },
        async guardarDatos() {
            const b = { ...this.f, fsr: { ...this.f.fsr } };
            ['licitacion_id', 'fecha_base', 'fecha_inicio', 'plazo_dias', 'notas'].forEach(k => { if (b[k] === '') b[k] = null; });
            await this.ejecutar(() => this.api('PUT', base, b));
        },

        // ---------------------------------------------------------- insumos
        insumosFiltrados() {
            const q = this.buscaInsumo.trim().toLowerCase();
            return (this.d.insumos || []).filter(i => (!this.filtroTipo || i.tipo === this.filtroTipo) && (!q || (i.clave + ' ' + i.descripcion).toLowerCase().includes(q)));
        },
        abrirInsumo(i = null) {
            const datos = { ...this.d.ch_omision, ...(i?.datos || {}) };
            datos.operador_id = datos.operador_id ? String(datos.operador_id) : '';
            this.ins = { abierto: true, id: i?.id || null, f: i ? { tipo: i.tipo, clave: i.clave, descripcion: i.descripcion, unidad: i.unidad, costo: i.costo, fsr: i.fsr ?? '', datos }
                : { tipo: this.filtroTipo || 'material', clave: '', descripcion: '', unidad: '', costo: '', fsr: '', datos } };
        },
        chLocal() {
            const g = k => Number(this.ins.f.datos?.[k]) || 0;
            const vm = Number(this.ins.f.costo) || 0, vr = vm * g('rescate') / 100, hea = Math.max(1, g('horas_anio'));
            const dep = g('vida_horas') > 0 ? (vm - vr) / g('vida_horas') : 0;
            const op = this.d.insumos.find(x => String(x.id) === String(this.ins.f.datos?.operador_id));
            const c = { depreciacion: dep, inversion: (vm + vr) / (2 * hea) * g('tasa_interes') / 100, seguros: (vm + vr) / (2 * hea) * g('prima_seguros') / 100,
                mantenimiento: g('ko') * dep, combustible: g('combustible_lh') * g('precio_combustible'), lubricantes: g('lubricante_lh') * g('precio_lubricante'),
                llantas: g('vida_llantas') > 0 ? g('valor_llantas') / g('vida_llantas') : 0, otros: g('otros_hora'),
                operacion: op && g('horas_turno') > 0 ? op.costo_real / g('horas_turno') : 0 };
            c.total = Object.values(c).reduce((s, v) => s + v, 0);
            return c;
        },
        async guardarInsumo() {
            const f = this.ins.f;
            const b = { tipo: f.tipo, clave: f.clave, descripcion: f.descripcion, unidad: f.unidad, costo: f.costo === '' ? null : f.costo, fsr: f.fsr === '' ? null : f.fsr,
                datos: f.tipo === 'equipo' ? Object.fromEntries(Object.entries(f.datos).map(([k, v]) => [k, v === '' ? null : v])) : null };
            const ok = await this.ejecutar(() => this.api(this.ins.id ? 'PUT' : 'POST', this.ins.id ? `${base}/insumos/${this.ins.id}` : `${base}/insumos`, b));
            if (ok) this.ins.abierto = false;
        },
        async copiarInsumos() {
            if (!this.d.otros.length) return this.error('No hay otros presupuestos.');
            const r = await Swal.fire({ title: 'Copiar insumos de…', input: 'select', inputOptions: Object.fromEntries(this.d.otros.map(o => [o.id, o.nombre])),
                text: 'Se copian los insumos cuya clave no exista aquí, con sus precios.', showCancelButton: true, confirmButtonText: 'Copiar', cancelButtonText: 'Cancelar', confirmButtonColor: '#083CAE' });
            if (r.isConfirmed) await this.ejecutar(() => this.api('POST', base + '/insumos/copiar', { origen_id: r.value }));
        },
        async pegar(que) {
            const esIns = que === 'insumos';
            const r = await Swal.fire({
                title: esIns ? 'Pegar insumos de Excel' : 'Pegar catálogo de conceptos', width: 720, showCancelButton: true, confirmButtonText: 'Agregar', cancelButtonText: 'Cancelar', confirmButtonColor: '#083CAE',
                html: (esIns ? `<select id="pg-tipo" class="swal2-select" style="display:flex;width:90%;margin:8px auto">${Object.entries(tipos).map(([k, v]) => `<option value="${k}" ${k === (this.filtroTipo || 'material') ? 'selected' : ''}>${v}</option>`).join('')}</select>` : '')
                    + `<p style="font-size:13px;margin:6px 0">Columnas: <b>${esIns ? 'clave · descripción · unidad · costo' : 'clave · descripción · unidad · cantidad · partida (opcional)'}</b>. Si la clave ya existe se actualiza.</p>`
                    + `<textarea id="pg-texto" class="swal2-textarea" style="width:90%;height:220px;font-family:monospace;font-size:12px" placeholder="Copia las celdas en Excel y pégalas aquí"></textarea>`,
                preConfirm: () => { const t = document.getElementById('pg-texto').value; if (!t.trim()) { Swal.showValidationMessage('Pega las filas'); return false; }
                    return { texto: t, tipo: esIns ? document.getElementById('pg-tipo').value : undefined }; },
            });
            if (r.isConfirmed) await this.ejecutar(() => this.api('POST', `${base}/${que}/pegar`, r.value));
        },

        // ---------------------------------------------------------- conceptos
        catalogo() { return (this.d.conceptos || []).filter(c => !c.es_basico); },
        filasCatalogo() {
            const basicos = this.tab === 'basicos';
            const q = this.buscaConcepto.trim().toLowerCase();
            const lista = (this.d.conceptos || []).filter(c => c.es_basico === basicos
                && (!q || [c.clave, c.descripcion, c.partida, c.frente].join(' ').toLowerCase().includes(q))
                && (!this.soloSinAnalisis || basicos || !c.analisis.renglones.length));
            if (basicos) return lista.map(c => ({ k: 'c' + c.id, c }));
            // Un subtotal al terminar cada grupo de frente / partida (sólo si hay más de un grupo)
            const filas = []; let actual = null, sub = 0, grupos = 0;
            const cerrar = () => { if (actual !== null) filas.push({ k: 's' + filas.length, sub: 'Subtotal ' + (actual || 'sin partida'), importe: sub }); };
            for (const c of lista) {
                const g = [c.frente, c.partida].filter(Boolean).join(' · ');
                if (g !== actual) { cerrar(); actual = g; sub = 0; grupos++; }
                filas.push({ k: 'c' + c.id, c }); sub += c.importe;
            }
            cerrar();
            return grupos > 1 ? filas : filas.filter(f => !f.sub);
        },
        abrirConcepto(c = null, basico = false) {
            this.con = { abierto: true, id: c?.id || null, f: c ? { es_basico: c.es_basico, frente: c.frente || '', partida: c.partida || '', subpartida: c.subpartida || '', clave: c.clave,
                descripcion: c.descripcion, unidad: c.unidad, cantidad: c.cantidad, pct_herramienta: c.pct_herramienta ?? '', orden: c.orden }
                : { es_basico: basico, frente: '', partida: '', subpartida: '', clave: '', descripcion: '', unidad: '', cantidad: 0, pct_herramienta: '', orden: '' } };
        },
        async guardarConcepto() {
            const b = { ...this.con.f };
            ['frente', 'partida', 'subpartida', 'pct_herramienta', 'orden'].forEach(k => { if (b[k] === '') b[k] = null; });
            const ok = await this.ejecutar(() => this.api(this.con.id ? 'PUT' : 'POST', this.con.id ? `${base}/conceptos/${this.con.id}` : `${base}/conceptos`, b));
            if (ok) this.con.abierto = false;
        },
        async importarOferta() {
            const r = await Swal.fire({ title: 'Catálogo de una versión de oferta', input: 'select',
                inputOptions: Object.fromEntries(this.d.ofertas.map(o => [o.id, 'Versión ' + o.version + ' · ' + this.money(o.importe)])),
                text: 'Toma claves, descripciones, unidades y cantidades. Los conceptos con la misma clave se actualizan.', showCancelButton: true, confirmButtonText: 'Importar', cancelButtonText: 'Cancelar', confirmButtonColor: '#083CAE' });
            if (r.isConfirmed) await this.ejecutar(() => this.api('POST', base + '/conceptos/importar-oferta', { oferta_id: r.value }));
        },
        async eliminar(que, x) {
            const r = await Swal.fire({ icon: 'warning', title: '¿Eliminar ' + x.clave + '?', showCancelButton: true, confirmButtonText: 'Eliminar', cancelButtonText: 'No', confirmButtonColor: '#dc3545' });
            if (r.isConfirmed) await this.ejecutar(() => this.api('DELETE', `${base}/${que}/${x.id}`));
        },

        // ---------------------------------------------------------- análisis de precio unitario
        abrirAnalisis(c) {
            this.apu = { abierto: true, c, renglones: c.analisis.renglones.map(r => ({ _k: ++seq, ref: r.insumo_id ? 'i' + r.insumo_id : 'b' + r.basico_id,
                cantidad: r.cantidad, rendimiento: r.rendimiento ?? '', desperdicio: r.desperdicio })) };
            if (!this.apu.renglones.length && !this.soloLectura()) this.apu.renglones.push({ _k: ++seq, ref: '', cantidad: '', rendimiento: '', desperdicio: 0 });
        },
        opcionesMatriz() {
            const grupos = Object.entries(tipos).map(([t, label]) => ({ label, items: this.d.insumos.filter(i => i.tipo === t).map(i => ({ ref: 'i' + i.id, t: i.clave + ' · ' + i.descripcion + ' (' + i.unidad + ')' })) }));
            grupos.push({ label: 'Básicos', items: this.d.conceptos.filter(c => c.es_basico && c.id !== this.apu.c?.id).map(c => ({ ref: 'b' + c.id, t: c.clave + ' · ' + c.descripcion.slice(0, 80) + ' (' + c.unidad + ')' })) });
            return grupos.filter(g => g.items.length);
        },
        infoRef(ref) {
            if (!ref) return null;
            if (ref[0] === 'i') { const i = this.d.insumos.find(x => x.id === +ref.slice(1)); return i && { tipo: i.tipo, unidad: i.unidad, costo: i.costo_real }; }
            const b = this.d.conceptos.find(x => x.id === +ref.slice(1)); return b && { tipo: 'basico', unidad: b.unidad, costo: b.costo_directo };
        },
        refrescarRenglon(r) { if (!['mano_obra', 'equipo'].includes(this.infoRef(r.ref)?.tipo)) r.rendimiento = ''; },
        importeRenglon(r) { return (Number(r.cantidad) || 0) * (1 + (Number(r.desperdicio) || 0) / 100) * (this.infoRef(r.ref)?.costo || 0); },
        subtotalTipo(t) { return this.apu.renglones.filter(r => this.infoRef(r.ref)?.tipo === t).reduce((s, r) => s + this.importeRenglon(r), 0); },
        pctHerr() { return this.apu.c?.pct_herramienta ?? this.p.pct_herramienta; },
        herramientaLocal() { return this.subtotalTipo('mano_obra') * this.pctHerr() / 100; },
        cdLocal() { return ['material', 'mano_obra', 'equipo', 'subcontrato', 'basico'].reduce((s, t) => s + this.subtotalTipo(t), 0) + this.herramientaLocal(); },
        sobrecostoLocal() {
            const k = this.d.factor, cd = this.cdLocal();
            const ind = cd * k.indirectos, fin = (cd + ind) * k.financiamiento, uti = (cd + ind + fin) * k.utilidad, car = (cd + ind + fin + uti) * k.cargos;
            return { pu: Math.round((cd + ind + fin + uti + car) * 100) / 100, filas: [
                { t: 'Indirectos ' + this.pct(k.indirectos), v: ind }, { t: 'Financiamiento ' + this.pct(k.financiamiento), v: fin },
                { t: 'Utilidad ' + this.pct(k.utilidad), v: uti }, { t: 'Cargos adicionales ' + this.pct(k.cargos), v: car }] };
        },
        async guardarMatriz() {
            const renglones = this.apu.renglones.filter(r => r.ref).map(r => ({ insumo_id: r.ref[0] === 'i' ? +r.ref.slice(1) : null, basico_id: r.ref[0] === 'b' ? +r.ref.slice(1) : null,
                cantidad: r.cantidad === '' ? null : r.cantidad, desperdicio: r.desperdicio === '' ? 0 : r.desperdicio }));
            await this.ejecutar(() => this.api('PUT', `${base}/conceptos/${this.apu.c.id}/matriz`, { renglones }));
            if (this.apu.c) this.abrirAnalisis(this.apu.c);
        },
        async copiarMatriz(origenId) {
            if (!origenId) return;
            const r = await Swal.fire({ icon: 'question', title: '¿Reemplazar el análisis?', text: 'Se copia la matriz del concepto elegido y se guarda.', showCancelButton: true, confirmButtonText: 'Copiar', cancelButtonText: 'No', confirmButtonColor: '#083CAE' });
            if (!r.isConfirmed) return;
            await this.ejecutar(() => this.api('POST', `${base}/conceptos/${this.apu.c.id}/copiar-matriz`, { origen_id: +origenId }));
            if (this.apu.c) this.abrirAnalisis(this.apu.c);
        },

        // ---------------------------------------------------------- explosión
        filasExplosion() {
            const filas = []; let actual = null, sub = 0;
            for (const e of this.d.explosion?.filas || []) {
                if (e.tipo !== actual) { if (actual) filas.push({ k: 's' + actual, sub: 'Subtotal ' + tipos[actual], importe: sub }); actual = e.tipo; sub = 0; }
                filas.push({ k: 'e' + e.insumo_id, e }); sub += e.importe;
            }
            if (actual) filas.push({ k: 's' + actual, sub: 'Subtotal ' + tipos[actual], importe: sub });
            return filas;
        },

        // ---------------------------------------------------------- programa
        setProg(cid, k, v) {
            const n = this.d.programa.periodos.n;
            const arr = [...(this.prog[cid] || [])]; while (arr.length < n) arr.push(0);
            arr[k] = v === '' ? 0 : Math.max(0, Math.min(100, Number(v) || 0));
            this.prog[cid] = arr; this.programaSucio = true;
        },
        sumaProg(cid) { return (this.prog[cid] || []).slice(0, this.d.programa.periodos.n).reduce((s, v) => s + (Number(v) || 0), 0); },
        montosLocal() {
            const n = this.d.programa.periodos.n, m = Array(n).fill(0);
            for (const c of this.catalogo()) (this.prog[c.id] || []).slice(0, n).forEach((v, k) => { m[k] += c.importe * (Number(v) || 0) / 100; });
            return m;
        },
        acumuladoLocal() { let s = 0; return this.montosLocal().map(v => (s += v)); },
        async guardarPrograma() {
            const conceptos = Object.fromEntries(Object.entries(this.prog).map(([cid, arr]) => [cid, arr.slice(0, this.d.programa.periodos.n).map(v => Number(v) || 0)]));
            await this.ejecutar(() => this.api('PUT', base + '/programa', { conceptos }));
        },
        async repartir(soloMarcados) {
            if (soloMarcados && !this.marcados.length) return this.error('Marca los conceptos a repartir.');
            if (this.programaSucio) { const r = await Swal.fire({ icon: 'warning', title: 'Hay cambios sin guardar en el programa', text: 'Se perderán. ¿Continuar?', showCancelButton: true, confirmButtonText: 'Continuar', cancelButtonText: 'No' }); if (!r.isConfirmed) return; }
            const ok = await this.ejecutar(() => this.api('POST', base + '/programa/uniforme', { ids: soloMarcados ? this.marcados : null, desde: this.uniforme.desde, hasta: this.uniforme.hasta }));
            if (ok) this.marcados = [];
        },

        // ---------------------------------------------------------- oferta
        async generarOferta() {
            const r = await Swal.fire({ icon: 'question', title: '¿Generar una versión de oferta?', html: `Se crea una versión nueva en la licitación con <b>${this.d.totales.conceptos}</b> conceptos por <b>${this.money(this.d.totales.total)}</b>: costo = costo directo, precio = precio unitario.`,
                showCancelButton: true, confirmButtonText: 'Generar', cancelButtonText: 'Cancelar', confirmButtonColor: '#28a745' });
            if (!r.isConfirmed) return;
            try {
                const j = await this.api('POST', base + '/generar-oferta');
                const s = await Swal.fire({ icon: 'success', title: j.message, showCancelButton: true, confirmButtonText: 'Ver la oferta', cancelButtonText: 'Quedarme aquí', confirmButtonColor: '#083CAE' });
                if (s.isConfirmed) location.href = j.url;
            } catch (e) { this.error(e.message); }
        },
    };
}
</script>
@endsection
