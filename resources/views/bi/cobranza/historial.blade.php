@extends('layouts.navigation')

@section('content')
{{-- BI → Cobranza → Historial de Pagos. Datos: depósitos de Tesorería (HistorialPagosController). --}}
<link rel="stylesheet" href="{{ asset('css/erp-reporte-impresion.css') }}?v={{ filemtime(public_path('css/erp-reporte-impresion.css')) }}">
<div class="min-h-screen bg-gray-50 text-gray-800 erp-reporte">
    <section class="content container-fluid py-3">
        <div class="semaforo card mt-2">
            <div class="semaforo card-header" style="background-color: #f4f6f9; border-bottom: 2px solid #083CAE; padding: 15px 20px;">
                <h2 style="color: #083CAE; font-weight: bold; margin: 0; font-size: 24px; text-align: center;">Historial de Pagos</h2>
            </div>

            <div class="card-body p-4">
                {{-- ============ KPIs ============ --}}
                <div style="display: flex; flex-wrap: wrap; gap: 15px; margin-bottom: 20px; justify-content: center;">
                    @foreach ([['kpiTotal', 'Total Cobrado', 'total'], ['kpiMes', 'Pagos del Mes', 'mes'], ['kpiPromedio', 'Pago Promedio', 'promedio'], ['kpiCantidad', 'Pagos Recibidos', 'cantidad']] as [$id, $titulo, $clave])
                        <div style="flex: 0 1 calc(25% - 15px); min-width: 150px; cursor: pointer;" onclick="verDetalleKpi('{{ $clave }}')">
                            <div class="custom-card" style="border: 2px solid #083CAE; border-radius: 10px; padding: 12px 20px; background-color: white; box-shadow: 0 2px 4px rgba(0,0,0,0.05); height: 100%; min-height: 90px; text-align: center; display: flex; flex-direction: column; justify-content: center;">
                                <div style="color: #6c757d; font-size: 14px; font-weight: 600; text-transform: uppercase; margin-bottom: 5px;">{{ $titulo }}</div>
                                <div id="{{ $id }}" style="color: #000000; font-size: 36px; font-weight: bold; line-height: 1.2;">—</div>
                                <div id="{{ $id }}Sub" style="color: #6c757d; font-size: 12px;"></div>
                            </div>
                        </div>
                    @endforeach
                </div>

                {{-- ============ FILTROS ============ --}}
                <div class="erp-no-print" style="display: flex; justify-content: space-between; align-items: center; gap: 10px; margin-bottom: 20px; flex-wrap: wrap;">
                    <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                        <select id="selectorPeriodo" class="hp-filtro" title="Período">
                            <option value="mes">Este mes</option>
                            <option value="trimestre">Este trimestre</option>
                            <option value="semestre">Este semestre</option>
                            <option value="anio" selected>Este año</option>
                            <option value="personalizado">Personalizado</option>
                        </select>
                        <select id="selectorProyecto" class="hp-filtro" style="min-width: 200px;" title="Proyecto">
                            <option value="">Todos los proyectos</option>
                            @foreach ($proyectos as $p)
                                <option value="{{ $p->id }}">{{ $p->codigo ? $p->codigo . ' · ' : '' }}{{ $p->nombre }}</option>
                            @endforeach
                            <option value="sin">Sin proyecto</option>
                        </select>
                        <select id="selectorTipo" class="hp-filtro" style="min-width: 180px;" title="Tipo de ingreso">
                            <option value="">Todos los tipos de ingreso</option>
                            @foreach ($tiposIngreso as $t)
                                <option value="{{ $t->id }}">{{ $t->nombre }}</option>
                            @endforeach
                        </select>
                        <select id="selectorCuenta" class="hp-filtro" style="min-width: 200px;" title="Cuenta bancaria">
                            <option value="">Todas las cuentas</option>
                            @foreach ($cuentasBancarias as $c)
                                <option value="{{ $c->id }}">{{ $c->nombre }}</option>
                            @endforeach
                        </select>
                        <input type="date" id="fechaInicio" class="hp-filtro" style="width: 140px;" title="Desde">
                        <input type="date" id="fechaFin" class="hp-filtro" style="width: 140px;" title="Hasta">
                    </div>
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <button id="btnImprimir" title="Imprimir / PDF" style="background: #fff; border: 1px solid #dc3545; border-radius: 4px; padding: 8px 12px; color: #dc3545; cursor: pointer;"><i class="fas fa-file-pdf"></i></button>
                        <div style="position: relative;">
                            <i class="fas fa-search" id="btnBuscar" title="Buscar" style="position: absolute; left: 10px; top: 50%; transform: translateY(-50%); color: #083CAE; cursor: pointer;"></i>
                            <input type="text" id="buscador" placeholder="Buscar folio, concepto... (Enter)" style="padding: 8px 8px 8px 35px; border: 1px solid #083CAE; border-radius: 4px; font-size: 14px; width: 250px;">
                        </div>
                    </div>
                </div>

                {{-- ============ GRÁFICOS ============ --}}
                <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 20px; margin-bottom: 20px;">
                    <div style="background-color: white; border: 1px solid #dee2e6; border-radius: 12px; padding: 20px;">
                        <h4 style="color: #083CAE; margin: 0 0 15px 0; font-size: 16px;"><i class="fas fa-chart-line"></i> Evolución de Pagos <span id="tituloPeriodo" style="color: #6c757d; font-size: 13px; font-weight: normal;"></span></h4>
                        <div id="chartEvolucion" style="height:220px; display: flex; align-items: flex-end; gap: 12px; justify-content: center; overflow-x: auto;"></div>
                    </div>
                    <div style="background-color: white; border: 1px solid #dee2e6; border-radius: 12px; padding: 20px;">
                        <h4 style="color: #083CAE; margin: 0 0 15px 0; font-size: 16px;"><i class="fas fa-university"></i> Pagos por Cuenta Bancaria</h4>
                        <div id="chartCuentas"></div>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 20px; margin-bottom: 20px;">
                    <div style="background-color: white; border: 1px solid #dee2e6; border-radius: 12px; padding: 15px;">
                        <h4 style="color: #083CAE; margin: 0 0 15px 0; font-size: 15px;"><i class="fas fa-trophy"></i> Por Tipo de Ingreso</h4>
                        <div id="chartTipos" style="display: flex; flex-direction: column; gap: 12px;"></div>
                    </div>
                    <div style="background-color: white; border: 1px solid #dee2e6; border-radius: 12px; padding: 15px;">
                        <h4 style="color: #083CAE; margin: 0 0 15px 0; font-size: 15px;"><i class="fas fa-chart-bar"></i> Pagos por Proyecto</h4>
                        <div id="chartProyectos" style="display: flex; flex-direction: column; gap: 10px;"></div>
                    </div>
                    <div style="background-color: white; border: 1px solid #dee2e6; border-radius: 12px; padding: 15px;">
                        <h4 style="color: #083CAE; margin: 0 0 15px 0; font-size: 15px;"><i class="fas fa-clock"></i> Últimos Pagos</h4>
                        <div id="listaUltimos" style="display: flex; flex-direction: column; gap: 12px;"></div>
                    </div>
                </div>

                {{-- ============ TABLA ============ --}}
                <div class="table-responsive" style="border: 1px solid #dee2e6; border-radius: 12px; max-height: 420px; overflow-y: auto; margin-top: 20px;">
                    <table class="table" id="tablaHistorial" style="width: 100%; font-size: 13px; border-collapse: collapse;">
                        <thead style="position: sticky; top: 0; background-color: #2378e1; color: white; z-index: 2;">
                            <tr>
                                <th style="padding: 12px 8px; text-align: left;">Fecha</th>
                                <th style="padding: 12px 8px; text-align: left;">Folio</th>
                                <th style="padding: 12px 8px; text-align: left;">Concepto</th>
                                <th style="padding: 12px 8px; text-align: left;">Proyecto</th>
                                <th style="padding: 12px 8px; text-align: left;">Tipo de ingreso</th>
                                <th style="padding: 12px 8px; text-align: left;">Cuenta</th>
                                <th style="padding: 12px 8px; text-align: right;">Monto</th>
                                <th style="padding: 12px 8px; text-align: center;">Estatus</th>
                                <th style="padding: 12px 8px; text-align: center;">Detalle</th>
                            </tr>
                        </thead>
                        <tbody id="tablaBody">
                            <tr><td colspan="9" style="text-align: center; padding: 30px; color: #6c757d;">Cargando...</td></tr>
                        </tbody>
                    </table>
                </div>

                <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 15px; flex-wrap: wrap; gap: 10px;">
                    <div style="display: flex; gap: 30px;">
                        <div><span style="color: #6c757d; font-size: 13px;">Total Período:</span> <span id="totalPeriodo" style="font-weight: 600; font-size: 16px; margin-left: 10px;">$0</span></div>
                        <div><span style="color: #6c757d; font-size: 13px;">Pagos Registrados:</span> <span id="totalRegistros" style="font-weight: 600; font-size: 16px; margin-left: 10px;">0</span></div>
                    </div>
                    <div class="erp-no-print" style="display: flex; align-items: center; gap: 5px;">
                        <button class="hp-pag" data-ir="primera" title="Primera"><i class="fas fa-angle-double-left"></i></button>
                        <button class="hp-pag" data-ir="anterior" title="Anterior"><i class="fas fa-angle-left"></i></button>
                        <span id="paginaInfo" style="color: #2378e1; font-size: 13px; padding: 0 8px;"></span>
                        <button class="hp-pag" data-ir="siguiente" title="Siguiente"><i class="fas fa-angle-right"></i></button>
                        <button class="hp-pag" data-ir="ultima" title="Última"><i class="fas fa-angle-double-right"></i></button>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

{{-- ============ MODAL DETALLE ============ --}}
<div id="modalVerDetalle" style="display: none; position: fixed; inset: 0; background-color: rgba(0,0,0,0.5); z-index: 30000; align-items: center; justify-content: center; padding: 16px;">
    <div style="background-color: white; border-radius: 10px; width: 100%; max-width: 640px; max-height: 90vh; display: flex; flex-direction: column; box-shadow: 0 10px 30px rgba(0,0,0,0.3);">
        <div style="padding: 15px 20px; border-bottom: 2px solid #2378e1; display: flex; justify-content: space-between; align-items: center;">
            <h3 id="modalTitulo" style="margin: 0; color: #083CAE; font-weight: bold; font-size: 18px;">Detalle</h3>
            <button type="button" id="btnCerrarModal" style="background: none; border: none; font-size: 24px; color: #6c757d; cursor: pointer;">&times;</button>
        </div>
        <div id="modalContenido" style="padding: 20px; overflow-y: auto;"></div>
    </div>
</div>

<style>
    .hp-filtro { padding: 8px 12px; border: 1px solid #ced4da; border-radius: 4px; font-size: 14px; background: #fff; }
    .hp-pag { padding: 5px 10px; border: none; background: none; border-radius: 4px; cursor: pointer; color: #2378e1; }
    .hp-pag:disabled { color: #ced4da; cursor: default; }
    .custom-card { transition: transform 0.2s; }
    .custom-card:hover { transform: translateY(-3px); box-shadow: 0 8px 16px rgba(8,60,174,0.15) !important; }
    #tablaBody tr:nth-child(even) { background-color: #f8f9fa; }
    #tablaBody tr:hover { background-color: #e9f2ff; }
    #tablaBody tr { cursor: pointer; }
    .hp-dl { display: grid; grid-template-columns: 150px 1fr; gap: 8px 12px; font-size: 14px; }
    .hp-dl dt { color: #6c757d; font-weight: 600; } .hp-dl dd { margin: 0; }
    @media (max-width: 768px) {
        div[style*="grid-template-columns: 2fr 1fr"], div[style*="grid-template-columns: 1fr 1fr 1fr"] { grid-template-columns: 1fr !important; }
    }
</style>

<script>
(function () {
    'use strict';
    const URL_DATA = '{{ route('cobranza.historial.data') }}';
    const COLORES = ['#083CAE', '#28a745', '#ffc107', '#17a2b8', '#fd7e14', '#6f42c1', '#e83e8c', '#6c757d'];
    const MESES = ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];
    const POR_PAGINA = 15;
    const $ = (id) => document.getElementById(id);
    const esc = (t) => { const d = document.createElement('div'); d.textContent = t == null ? '' : String(t); return d.innerHTML; };
    const dinero = (n) => '$' + Number(n || 0).toLocaleString('es-MX', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const corto = (n) => { n = Number(n || 0); const a = Math.abs(n);
        return a >= 1e6 ? '$' + (n / 1e6).toFixed(1) + 'M' : a >= 1e3 ? '$' + (n / 1e3).toFixed(0) + 'K' : '$' + n.toFixed(0); };
    const fecha = (f) => f ? f.substring(0, 10).split('-').reverse().join('/') : '—';
    const iso = (d) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;

    let datos = null;
    let pagina = 1;

    // ---------- Período → fechas ----------
    function aplicarPeriodo() {
        const p = $('selectorPeriodo').value;
        if (p === 'personalizado') return;
        const hoy = new Date(); const y = hoy.getFullYear(); const m = hoy.getMonth();
        const rangos = {
            mes: [new Date(y, m, 1), new Date(y, m + 1, 0)],
            trimestre: [new Date(y, Math.floor(m / 3) * 3, 1), new Date(y, Math.floor(m / 3) * 3 + 3, 0)],
            semestre: [new Date(y, m < 6 ? 0 : 6, 1), new Date(y, m < 6 ? 6 : 12, 0)],
            anio: [new Date(y, 0, 1), new Date(y, 11, 31)],
        };
        $('fechaInicio').value = iso(rangos[p][0]);
        $('fechaFin').value = iso(rangos[p][1]);
    }

    // ---------- Carga ----------
    async function cargar() {
        const params = new URLSearchParams({ fecha_inicio: $('fechaInicio').value, fecha_fin: $('fechaFin').value });
        [['proyecto_id', 'selectorProyecto'], ['tipo_ingreso_id', 'selectorTipo'], ['cuenta_bancaria_id', 'selectorCuenta']]
            .forEach(([k, id]) => { if ($(id).value) params.set(k, $(id).value); });
        if ($('buscador').value.trim()) params.set('buscar', $('buscador').value.trim());

        $('tablaBody').innerHTML = '<tr><td colspan="9" style="text-align:center;padding:30px;color:#6c757d;">Cargando...</td></tr>';
        try {
            const res = await fetch(URL_DATA + '?' + params, { headers: { 'Accept': 'application/json' } });
            const json = await res.json();
            if (!res.ok || !json.success) throw new Error(json.message || 'HTTP ' + res.status);
            datos = json; pagina = 1;
            pintar();
        } catch (e) {
            console.error(e);
            $('tablaBody').innerHTML = `<tr><td colspan="9" style="text-align:center;padding:30px;color:#dc3545;">Error al cargar: ${esc(e.message)}</td></tr>`;
        }
    }

    function barras(lista, cont, conCantidad) {
        if (!lista.length) { cont.innerHTML = '<div style="color:#6c757d;font-size:13px;">Sin datos en el período</div>'; return; }
        const max = Math.max(...lista.map(x => x.total)) || 1;
        const total = lista.reduce((s, x) => s + x.total, 0) || 1;
        cont.innerHTML = lista.slice(0, 6).map((x, i) => `
            <div style="margin-bottom: 10px;">
                <div style="display: flex; justify-content: space-between; gap: 8px; margin-bottom: 3px; font-size: 13px;">
                    <span><span style="display:inline-block;width:10px;height:10px;background:${COLORES[i % COLORES.length]};border-radius:50%;margin-right:5px;"></span>${esc(x.nombre)}${conCantidad ? ` <small style="color:#6c757d;">(${x.cantidad})</small>` : ''}</span>
                    <span style="font-weight: 600; white-space: nowrap;">${corto(x.total)} (${Math.round(x.total / total * 100)}%)</span>
                </div>
                <div style="width: 100%; height: 7px; background: #e9ecef; border-radius: 4px;"><div style="width: ${Math.max(2, x.total / max * 100)}%; height: 7px; background: ${COLORES[i % COLORES.length]}; border-radius: 4px;"></div></div>
            </div>`).join('');
    }

    function pintar() {
        const k = datos.kpis;
        const [ay, am] = k.mes.split('-');
        $('kpiTotal').textContent = corto(k.total);        $('kpiTotalSub').textContent = `${fecha(datos.periodo.inicio)} – ${fecha(datos.periodo.fin)}`;
        $('kpiMes').textContent = corto(k.del_mes);        $('kpiMesSub').textContent = `${MESES[+am - 1]} ${ay}`;
        $('kpiPromedio').textContent = corto(k.promedio);  $('kpiPromedioSub').textContent = 'Por depósito';
        $('kpiCantidad').textContent = k.cantidad;         $('kpiCantidadSub').textContent = 'Depósitos aplicados';
        $('tituloPeriodo').textContent = `(${fecha(datos.periodo.inicio)} – ${fecha(datos.periodo.fin)})`;

        // Evolución mensual
        const ev = datos.evolucion;
        if (!ev.length) {
            $('chartEvolucion').innerHTML = '<div style="color:#6c757d;font-size:13px;align-self:center;">Sin pagos en el período</div>';
        } else {
            const max = Math.max(...ev.map(x => x.total)) || 1;
            const ancho = ev.length > 8 ? 34 : 50;
            $('chartEvolucion').innerHTML = ev.map((x, i) => {
                const [y, m] = x.mes.split('-');
                const ultimo = i === ev.length - 1;
                return `<div style="text-align:center;min-width:${ancho + 16}px;" title="${x.cantidad} pagos · ${dinero(x.total)}">
                    <div style="height:${Math.max(6, x.total / max * 150)}px;background:linear-gradient(to top, ${ultimo ? '#28a745,#34ce57' : '#083CAE,#2378e1'});width:${ancho}px;margin:0 auto;border-radius:4px 4px 0 0;"></div>
                    <div style="margin-top:5px;font-weight:600;font-size:12px;">${MESES[+m - 1]} ${y.slice(2)}</div>
                    <div style="font-size:11px;color:${ultimo ? '#28a745' : '#083CAE'};">${corto(x.total)}</div></div>`;
            }).join('');
        }

        barras(datos.por_cuenta, $('chartCuentas'), true);
        barras(datos.por_tipo, $('chartTipos'), true);
        barras(datos.por_proyecto, $('chartProyectos'), false);

        $('listaUltimos').innerHTML = datos.registros.slice(0, 5).map(r => `
            <div style="display:flex;align-items:center;gap:10px;cursor:pointer;" onclick="verDetalleDeposito(${r.id})">
                <div style="background:#28a745;width:8px;height:8px;border-radius:50%;"></div>
                <div style="flex:1;min-width:0;"><div style="font-weight:600;font-size:13px;">${esc(r.folio)}</div>
                    <div style="font-size:11px;color:#6c757d;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">${fecha(r.fecha)} • ${esc(r.proyecto || 'Sin proyecto')}</div></div>
                <div style="font-weight:600;color:#28a745;white-space:nowrap;">${dinero(r.monto)}</div>
            </div>`).join('') || '<div style="color:#6c757d;font-size:13px;">Sin pagos en el período</div>';

        $('totalPeriodo').textContent = dinero(k.total);
        $('totalRegistros').textContent = k.cantidad;
        pintarTabla();
    }

    function pintarTabla() {
        const regs = datos.registros;
        const paginas = Math.max(1, Math.ceil(regs.length / POR_PAGINA));
        pagina = Math.min(Math.max(1, pagina), paginas);
        const vista = regs.slice((pagina - 1) * POR_PAGINA, pagina * POR_PAGINA);
        $('tablaBody').innerHTML = vista.length ? vista.map(r => `
            <tr onclick="verDetalleDeposito(${r.id})">
                <td style="padding:10px 8px;">${fecha(r.fecha)}</td>
                <td style="padding:10px 8px;font-weight:600;">${esc(r.folio)}</td>
                <td style="padding:10px 8px;">${esc(r.concepto || '—')}</td>
                <td style="padding:10px 8px;">${esc(r.proyecto || 'Sin proyecto')}</td>
                <td style="padding:10px 8px;">${esc(r.tipo_ingreso || '—')}</td>
                <td style="padding:10px 8px;">${esc(r.cuenta)}</td>
                <td style="padding:10px 8px;text-align:right;">${dinero(r.monto)}</td>
                <td style="padding:10px 8px;text-align:center;"><span style="background:#28a745;color:#fff;padding:4px 8px;border-radius:4px;font-size:11px;text-transform:capitalize;">${esc(r.estatus || '')}</span></td>
                <td style="padding:10px 8px;text-align:center;"><i class="fas fa-eye" style="color:#083CAE;"></i></td>
            </tr>`).join('')
            : '<tr><td colspan="9" style="text-align:center;padding:30px;color:#6c757d;">No hay pagos con los filtros seleccionados</td></tr>';
        const desde = regs.length ? (pagina - 1) * POR_PAGINA + 1 : 0;
        $('paginaInfo').textContent = `${desde}-${Math.min(pagina * POR_PAGINA, regs.length)} de ${regs.length}`;
        document.querySelectorAll('.hp-pag').forEach(b => {
            b.disabled = (['primera', 'anterior'].includes(b.dataset.ir) && pagina === 1) || (['siguiente', 'ultima'].includes(b.dataset.ir) && pagina === paginas);
        });
    }

    // ---------- Detalles ----------
    function abrirModal(titulo, html) {
        $('modalTitulo').textContent = titulo;
        $('modalContenido').innerHTML = html;
        $('modalVerDetalle').style.display = 'flex';
    }
    function cerrarModal() { $('modalVerDetalle').style.display = 'none'; }

    window.verDetalleDeposito = function (id) {
        const r = datos && datos.registros.find(x => x.id === id);
        if (!r) return;
        abrirModal('Depósito ' + r.folio, `<dl class="hp-dl">
            <dt>Folio</dt><dd>${esc(r.folio)}</dd>
            <dt>Fecha</dt><dd>${fecha(r.fecha)}</dd>
            <dt>Monto</dt><dd style="font-weight:700;color:#28a745;">${dinero(r.monto)}</dd>
            <dt>Concepto</dt><dd>${esc(r.concepto || '—')}</dd>
            <dt>Proyecto</dt><dd>${esc(r.proyecto || 'Sin proyecto')}</dd>
            <dt>Tipo de ingreso</dt><dd>${esc(r.tipo_ingreso || '—')}</dd>
            <dt>Cuenta bancaria</dt><dd>${esc(r.cuenta)}</dd>
            <dt>Referencia</dt><dd>${esc(r.referencia || '—')}</dd>
            <dt>Estatus</dt><dd style="text-transform:capitalize;">${esc(r.estatus || '—')}</dd>
            <dt>Observaciones</dt><dd>${esc(r.observaciones || '—')}</dd></dl>`);
    };

    window.verDetalleKpi = function () {
        if (!datos) return;
        const filas = datos.evolucion.slice().reverse().map(x => {
            const [y, m] = x.mes.split('-');
            return `<div style="display:flex;justify-content:space-between;padding:6px 0;border-bottom:1px solid #f1f3f5;"><span>${MESES[+m - 1]} ${y} <small style="color:#6c757d;">(${x.cantidad} pagos)</small></span><span style="font-weight:600;">${dinero(x.total)}</span></div>`;
        }).join('') || '<div style="color:#6c757d;">Sin pagos en el período</div>';
        abrirModal('Pagos por mes', `<div style="text-align:center;margin-bottom:16px;"><div style="font-size:36px;font-weight:bold;color:#083CAE;">${dinero(datos.kpis.total)}</div>
            <div style="color:#6c757d;">${datos.kpis.cantidad} pagos · ${fecha(datos.periodo.inicio)} – ${fecha(datos.periodo.fin)}</div></div>${filas}`);
    };

    // ---------- Eventos ----------
    $('selectorPeriodo').addEventListener('change', () => { aplicarPeriodo(); cargar(); });
    ['selectorProyecto', 'selectorTipo', 'selectorCuenta'].forEach(id => $(id).addEventListener('change', cargar));
    ['fechaInicio', 'fechaFin'].forEach(id => $(id).addEventListener('change', () => {
        $('selectorPeriodo').value = 'personalizado';
        if ($('fechaInicio').value && $('fechaFin').value) cargar();
    }));
    $('buscador').addEventListener('keydown', (e) => { if (e.key === 'Enter') cargar(); });
    $('btnBuscar').addEventListener('click', cargar);
    $('btnImprimir').addEventListener('click', () => window.print());
    document.querySelectorAll('.hp-pag').forEach(b => b.addEventListener('click', () => {
        const paginas = Math.max(1, Math.ceil(((datos && datos.registros.length) || 0) / POR_PAGINA));
        pagina = { primera: 1, anterior: pagina - 1, siguiente: pagina + 1, ultima: paginas }[b.dataset.ir];
        pintarTabla();
    }));
    $('btnCerrarModal').addEventListener('click', cerrarModal);
    $('modalVerDetalle').addEventListener('click', (e) => { if (e.target.id === 'modalVerDetalle') cerrarModal(); });
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') cerrarModal(); });

    aplicarPeriodo();
    cargar();
})();
</script>
@endsection
