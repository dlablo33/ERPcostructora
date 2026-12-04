@extends('layouts.navigation')

@section('content')
<link rel="stylesheet" href="{{ asset('css/erp-reporte-impresion.css') }}?v={{ filemtime(public_path('css/erp-reporte-impresion.css')) }}">
<div class="min-h-screen bg-gray-50 text-gray-800 erp-reporte">
    <section class="content container-fluid py-3">
        <div class="semaforo card mt-2">
            <div class="card-header" style="background:#f4f6f9;border-bottom:2px solid #083CAE;padding:15px 20px;">
                <h2 style="color:#083CAE;font-weight:bold;margin:0;font-size:24px;text-align:center;">Facturación</h2>
            </div>

            <div class="card-body p-4">
                {{-- ============ KPIs DINÁMICOS ============ --}}
                <div style="display:flex;flex-wrap:wrap;gap:15px;margin-bottom:20px;justify-content:center;">
                    <div style="flex:0 1 calc(25% - 15px);min-width:150px;">
                        <div class="custom-card" style="border:2px solid #083CAE;border-radius:10px;padding:12px 20px;background:#fff;min-height:90px;text-align:center;display:flex;flex-direction:column;justify-content:center;">
                            <div style="color:#6c757d;font-size:14px;font-weight:600;text-transform:uppercase;">Facturado del Mes</div>
                            <div id="kpi-facturado" style="color:#000;font-size:36px;font-weight:bold;">$0</div>
                        </div>
                    </div>
                    <div style="flex:0 1 calc(25% - 15px);min-width:150px;">
                        <div class="custom-card" style="border:2px solid #083CAE;border-radius:10px;padding:12px 20px;background:#fff;min-height:90px;text-align:center;display:flex;flex-direction:column;justify-content:center;">
                            <div style="color:#6c757d;font-size:14px;font-weight:600;text-transform:uppercase;">Por Facturar</div>
                            <div id="kpi-porfacturar" style="color:#000;font-size:36px;font-weight:bold;">$0</div>
                        </div>
                    </div>
                    <div style="flex:0 1 calc(25% - 15px);min-width:150px;">
                        <div class="custom-card" style="border:2px solid #083CAE;border-radius:10px;padding:12px 20px;background:#fff;min-height:90px;text-align:center;display:flex;flex-direction:column;justify-content:center;">
                            <div style="color:#6c757d;font-size:14px;font-weight:600;text-transform:uppercase;">Cobrado</div>
                            <div id="kpi-cobrado" style="color:#000;font-size:36px;font-weight:bold;">$0</div>
                        </div>
                    </div>
                    <div style="flex:0 1 calc(25% - 15px);min-width:150px;">
                        <div class="custom-card" style="border:2px solid #083CAE;border-radius:10px;padding:12px 20px;background:#fff;min-height:90px;text-align:center;display:flex;flex-direction:column;justify-content:center;">
                            <div style="color:#6c757d;font-size:14px;font-weight:600;text-transform:uppercase;">Vencido</div>
                            <div id="kpi-vencido" style="color:#000;font-size:36px;font-weight:bold;">$0</div>
                        </div>
                    </div>
                </div>

                {{-- ============ FILTROS ============ --}}
                <div class="erp-no-print" style="display:flex;justify-content:space-between;align-items:center;gap:10px;margin-bottom:20px;flex-wrap:wrap;">
                    <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
                        <select id="selectorEstado" style="padding:8px 12px;border:1px solid #ced4da;border-radius:4px;font-size:14px;min-width:160px;">
                            <option value="">Todos los estados</option>
                            <option value="pagada">✅ Timbrada (cobrada)</option>
                            <option value="pendiente">⏳ Pendiente</option>
                            <option value="vencida">⚠️ Vencida</option>
                            <option value="timbrando">🕓 Timbrando</option>
                            <option value="cancelada">❌ Cancelada</option>
                        </select>

                        {{-- ✅ NUEVO: filtro por tipo (ticket) --}}
                        <select id="selectorTipo" style="padding:8px 12px;border:1px solid #ced4da;border-radius:4px;font-size:14px;min-width:150px;">
                            <option value="">Todos los tipos</option>
                            <option value="I">Ingreso</option>
                            <option value="E">Egreso</option>
                        </select>

                        <select id="selectorProyecto" style="padding:8px 12px;border:1px solid #ced4da;border-radius:4px;font-size:14px;min-width:220px;">
                            <option value="">Todos los proyectos</option>
                        </select>

                        <select id="selectorCliente" style="padding:8px 12px;border:1px solid #ced4da;border-radius:4px;font-size:14px;min-width:220px;">
                            <option value="">Todos los clientes</option>
                        </select>

                        <input type="date" id="fechaInicio" style="padding:6px 10px;border:1px solid #ced4da;border-radius:4px;font-size:14px;">
                        <input type="date" id="fechaFin"    style="padding:6px 10px;border:1px solid #ced4da;border-radius:4px;font-size:14px;">
                    </div>

                    <div style="display:flex;align-items:center;gap:10px;">
                        <button id="btnExcel" style="background:#fff;border:1px solid #083CAE;border-radius:4px;padding:8px 12px;cursor:pointer;color:#083CAE;" title="Exportar">
                            <i class="fas fa-file-excel"></i>
                        </button>
                        <button id="btnReporte" style="background:#fff;border:1px solid #28a745;border-radius:4px;padding:8px 12px;cursor:pointer;color:#28a745;" title="Reporte">
                            <i class="fas fa-file-pdf"></i>
                        </button>
                        <div style="position:relative;">
                            <i class="fas fa-search" style="position:absolute;left:10px;top:50%;transform:translateY(-50%);color:#083CAE;"></i>
                            <input type="text" id="buscador" placeholder="Buscar factura, cliente..." style="padding:8px 8px 8px 35px;border:1px solid #083CAE;border-radius:4px;font-size:14px;width:220px;">
                        </div>
                    </div>
                </div>

                {{-- ============ TABLA ============ --}}
                <div class="table-responsive" style="border:1px solid #dee2e6;border-radius:12px;max-height:460px;overflow-y:auto;">
                    <table class="table" style="width:100%;font-size:13px;border-collapse:collapse;">
                        <thead style="position:sticky;top:0;background-color:#2378e1;color:#fff;">
                            <tr>
                                <th style="padding:12px 8px;text-align:left;">Folio</th>
                                <th style="padding:12px 8px;text-align:left;">Fecha</th>
                                <th style="padding:12px 8px;text-align:left;">Cliente</th>
                                <th style="padding:12px 8px;text-align:left;">Proyecto</th>
                                <th style="padding:12px 8px;text-align:right;">Total</th>
                                <th style="padding:12px 8px;text-align:center;">Vencimiento</th>
                                <th style="padding:12px 8px;text-align:center;">Días</th>
                                <th style="padding:12px 8px;text-align:center;">Estado</th>
                                <th style="padding:12px 8px;text-align:center;">Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="tabla-body">
                            <tr><td colspan="9" style="text-align:center;padding:20px;color:#6c757d;">Cargando...</td></tr>
                        </tbody>
                    </table>
                </div>

                <div style="display:flex;justify-content:space-between;align-items:center;margin-top:15px;flex-wrap:wrap;gap:10px;">
                    <div id="totales" style="display:flex;gap:30px;flex-wrap:wrap;"></div>
                    <div id="info-paginacion" style="color:#6c757d;font-size:13px;"></div>
                </div>
            </div>
        </div>
    </section>
</div>

{{-- ============ MODAL DETALLE ============ --}}
<div id="modalDetalle" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:9999;align-items:center;justify-content:center;">
    <div style="background:#fff;border-radius:12px;max-width:680px;width:92%;padding:20px;max-height:85vh;overflow:auto;">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:15px;">
            <h3 id="modalTitulo" style="margin:0;color:#083CAE;">Detalle de factura</h3>
            <button onclick="cerrarModal()" style="border:none;background:transparent;font-size:22px;cursor:pointer;">&times;</button>
        </div>
        <div id="modalContenido">Cargando...</div>
    </div>
</div>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

<style>
.custom-card{transition:transform .2s,box-shadow .2s;}
.custom-card:hover{transform:translateY(-3px);box-shadow:0 8px 16px rgba(8,60,174,.15)!important;border-color:#083CAE!important;}
.table th{white-space:nowrap;font-size:12px;background:#2378e1!important;color:#fff;font-weight:600;}
.table td{white-space:nowrap;font-size:12px;color:#000!important;}
tbody tr:nth-child(odd){background:#fff;}
tbody tr:nth-child(even){background:#f2f2f2;}
tbody tr:hover{background:#e0e0e0;}
td i{transition:transform .2s;cursor:pointer;}
td i:hover{transform:scale(1.2);}
</style>

<script>
(() => {
    const URL_DATA       = '{{ route("facturacion.data") }}';
    const URL_SHOW       = id => `/facturacion/${id}`;
    const URL_PDF        = id => `/facturacion/${id}/pdf`;
    const URL_XML        = id => `/facturacion/${id}/xml`;
    const URL_PROYECTOS  = '/api/proyectos/activos';
    const URL_CLIENTES   = '/api/contactos';

    const $ = id => document.getElementById(id);

    const fmtMoney = n => '$' + Number(n || 0).toLocaleString('es-MX', {maximumFractionDigits: 0});

    // Mapeo entre el valor string del <select> y los estatus internos (1, 10, 19, 21)
    // El backend ya lo traduce (agregado en el parche), pero lo dejamos documentado.
    const badgeEstado = est => {
        const map = {
            pagada:    ['#28a745','#fff','Timbrada'],
            pendiente: ['#ffc107','#856404','Pendiente'],
            vencida:   ['#dc3545','#fff','Vencida'],
            timbrando: ['#17a2b8','#fff','Timbrando'],
            timbrada:  ['#28a745','#fff','Timbrada'],
            cancelada: ['#6c757d','#fff','Cancelada'],
        };
        const [bg,color,label] = map[est] || ['#6c757d','#fff', est ?? '—'];
        return `<span style="background:${bg};color:${color};padding:4px 8px;border-radius:4px;font-size:11px;">${label}</span>`;
    };

    const diasRestantes = fv => {
        if (!fv) return '—';
        const hoy = new Date(); hoy.setHours(0,0,0,0);
        return Math.round((new Date(fv) - hoy) / 86400000);
    };

    // ---------- Combos dinámicos (TICKET: no aparecen todos los clientes) ----------
    async function cargarCombos() {
        try {
            const [rp, rc] = await Promise.all([
                fetch(URL_PROYECTOS, { headers: {'Accept':'application/json','X-Requested-With':'XMLHttpRequest'} }),
                fetch(URL_CLIENTES,  { headers: {'Accept':'application/json','X-Requested-With':'XMLHttpRequest'} }),
            ]);
            const proy = await rp.json();
            const cli  = await rc.json();

            const selP = $('selectorProyecto');
            (proy.data ?? proy ?? []).forEach(p => {
                const opt = document.createElement('option');
                opt.value = p.id;
                opt.textContent = `${p.codigo ? p.codigo + ' · ' : ''}${p.nombre ?? ''}`;
                selP.appendChild(opt);
            });

            const selC = $('selectorCliente');
            (cli.data ?? cli ?? []).forEach(c => {
                const opt = document.createElement('option');
                opt.value = c.contacto_id ?? c.id;
                opt.textContent = c.razon_social ?? c.nombre ?? 'Cliente';
                selC.appendChild(opt);
            });
        } catch (e) {
            console.error('Error cargando combos', e);
        }
    }

    // ---------- Filtros → query string para el backend ----------
    function filtros() {
        return {
            estado:       $('selectorEstado').value,
            tipo:         $('selectorTipo').value,           // I | E
            cliente_id:   $('selectorCliente').value,
            proyecto_id:  $('selectorProyecto').value,
            fecha_inicio: $('fechaInicio').value,
            fecha_fin:    $('fechaFin').value,
            search:       $('buscador').value,               // ojo: backend usa `search`, no `buscar`
        };
    }

    // ---------- Carga principal ----------
    async function cargarFacturas() {
        const params = new URLSearchParams();
        Object.entries(filtros()).forEach(([k,v]) => { if (v) params.append(k, v); });

        try {
            const res = await fetch(`${URL_DATA}?${params}`, {
                headers: {'Accept':'application/json','X-Requested-With':'XMLHttpRequest'},
            });
            if (!res.ok) throw new Error('HTTP ' + res.status);
            const data = await res.json();
            if (data.success === false) throw new Error(data.message || 'Error backend');

            pintarKPIs(data.kpis ?? {});
            pintarTabla(data.data ?? [], data.stats ?? {}, data.total_rows ?? 0);
        } catch (e) {
            console.error(e);
            $('tabla-body').innerHTML =
                `<tr><td colspan="9" style="text-align:center;padding:20px;color:#dc3545;">Error al cargar facturas: ${e.message}</td></tr>`;
        }
    }

    function pintarKPIs(k) {
        $('kpi-facturado').textContent   = fmtMoney(k.facturado_mes);
        $('kpi-porfacturar').textContent = fmtMoney(k.por_facturar);
        $('kpi-cobrado').textContent     = fmtMoney(k.cobrado);
        $('kpi-vencido').textContent     = fmtMoney(k.vencido);
    }

    function pintarTabla(rows, stats, totalRows) {
        const tbody = $('tabla-body');

        if (!rows.length) {
            tbody.innerHTML = `<tr><td colspan="9" style="text-align:center;padding:20px;color:#6c757d;">Sin resultados</td></tr>`;
        } else {
            tbody.innerHTML = rows.map(f => {
                const cliente  = f.cliente_nombre ?? '—';
                const proyecto = f.projeto_nombre ?? f.proyecto_nombre ?? '—';
                const fechaEm  = (f.fecha ?? '').substring(0,10);
                const fechaVe  = (f.fecha_vencimiento ?? '').substring(0,10);
                const estadoKey = (f.estatus_texto ?? '').trim(); // pendiente | timbrada | cancelada | timbrando
                const dias = diasRestantes(fechaVe);

                return `
                <tr>
                    <td style="padding:10px 8px;font-weight:600;">${f.serie ?? ''}${f.folio ?? f.factura_id}</td>
                    <td style="padding:10px 8px;">${fechaEm}</td>
                    <td style="padding:10px 8px;">${cliente}</td>
                    <td style="padding:10px 8px;">${proyecto}</td>
                    <td style="padding:10px 8px;text-align:right;">${fmtMoney(f.total)}</td>
                    <td style="padding:10px 8px;text-align:center;">${fechaVe || '—'}</td>
                    <td style="padding:10px 8px;text-align:center;">${dias}</td>
                    <td style="padding:10px 8px;text-align:center;">${badgeEstado(estadoKey)}</td>
                    <td style="padding:10px 8px;text-align:center;">
                        <i class="fas fa-eye"      style="color:#083CAE;margin:0 3px;" onclick="verDetalle(${f.factura_id})"></i>
                        <i class="fas fa-file-pdf" style="color:#dc3545;margin:0 3px;" onclick="descargarPdf(${f.factura_id})"></i>
                        <i class="fas fa-download" style="color:#28a745;margin:0 3px;" onclick="descargarXml(${f.factura_id})"></i>
                    </td>
                </tr>`;
            }).join('');
        }

        // Totales
        const total = rows.reduce((s,f) => s + parseFloat(f.total ?? 0), 0);
        const cob   = rows
            .filter(f => (f.estatus_texto ?? '') === 'timbrada')
            .reduce((s,f) => s + parseFloat(f.total ?? 0), 0);

        $('totales').innerHTML = `
            <div><span style="color:#6c757d;font-size:13px;">Total en pantalla:</span> <span style="font-weight:600;">${fmtMoney(total)}</span></div>
            <div><span style="color:#6c757d;font-size:13px;">Cobrado:</span> <span style="font-weight:600;color:#28a745;">${fmtMoney(cob)}</span></div>
            <div><span style="color:#6c757d;font-size:13px;">Por cobrar:</span> <span style="font-weight:600;color:#ffc107;">${fmtMoney(total - cob)}</span></div>
        `;

        $('info-paginacion').textContent =
            `Mostrando ${rows.length} de ${totalRows} facturas · Activas: ${stats.activas ?? 0} · Canceladas: ${stats.canceladas ?? 0}`;
    }

    // ---------- Acciones (TICKETS: ver / pdf / xml) ----------
    window.verDetalle = async (id) => {
        const modal = $('modalDetalle');
        $('modalTitulo').textContent = 'Detalle de factura';
        $('modalContenido').innerHTML = 'Cargando...';
        modal.style.display = 'flex';

        try {
            const res = await fetch(URL_SHOW(id), { headers: {'Accept':'application/json'} });
            if (!res.ok) throw new Error('HTTP ' + res.status);
            const json = await res.json();
            if (!json.success) throw new Error(json.message || 'Sin datos');

            const f = json.data;
            const conceptos = json.conceptos ?? [];

            $('modalTitulo').textContent = `Factura ${f.serie ?? ''}${f.folio ?? f.factura_id}`;

            const rowsConceptos = conceptos.length ? conceptos.map(c => `
                <tr>
                    <td style="padding:6px;border-bottom:1px solid #eee;">${c.descripcion ?? ''}</td>
                    <td style="padding:6px;border-bottom:1px solid #eee;text-align:right;">${Number(c.cantidad).toFixed(2)}</td>
                    <td style="padding:6px;border-bottom:1px solid #eee;text-align:right;">${fmtMoney(c.valor_unitario)}</td>
                    <td style="padding:6px;border-bottom:1px solid #eee;text-align:right;">${fmtMoney(c.importe)}</td>
                </tr>
            `).join('') : '<tr><td colspan="4" style="text-align:center;padding:10px;color:#6c757d;">Sin conceptos</td></tr>';

            $('modalContenido').innerHTML = `
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:15px;">
                    <p><strong>Cliente:</strong> ${f.cliente_nombre ?? '—'}</p>
                    <p><strong>RFC:</strong> ${f.cliente_rfc ?? '—'}</p>
                    <p><strong>Fecha:</strong> ${(f.fecha ?? '').substring(0,10)}</p>
                    <p><strong>Vencimiento:</strong> ${(f.fecha_vencimiento ?? '').substring(0,10) || '—'}</p>
                    <p><strong>Subtotal:</strong> ${fmtMoney(f.subtotal)}</p>
                    <p><strong>IVA:</strong> ${fmtMoney(f.iva)}</p>
                    <p><strong>Total:</strong> <span style="font-weight:700;color:#083CAE;">${fmtMoney(f.total)}</span></p>
                    <p><strong>Estado:</strong> ${badgeEstado(f.estatus_texto ?? '')}</p>
                    <p><strong>UUID:</strong> <span style="font-size:11px;">${f.uuid ?? '—'}</span></p>
                </div>
                <h4 style="margin:15px 0 8px;color:#083CAE;font-size:14px;">Conceptos</h4>
                <table style="width:100%;font-size:12px;border-collapse:collapse;">
                    <thead>
                        <tr style="background:#f4f6f9;">
                            <th style="padding:6px;text-align:left;">Descripción</th>
                            <th style="padding:6px;text-align:right;">Cant.</th>
                            <th style="padding:6px;text-align:right;">P. Unit.</th>
                            <th style="padding:6px;text-align:right;">Importe</th>
                        </tr>
                    </thead>
                    <tbody>${rowsConceptos}</tbody>
                </table>
                <div style="margin-top:15px;display:flex;gap:10px;">
                    <a href="${URL_PDF(id)}" target="_blank" style="padding:8px 14px;background:#dc3545;color:#fff;border-radius:4px;text-decoration:none;">
                        <i class="fas fa-file-pdf"></i> PDF
                    </a>
                    <a href="${URL_XML(id)}" style="padding:8px 14px;background:#28a745;color:#fff;border-radius:4px;text-decoration:none;">
                        <i class="fas fa-download"></i> XML
                    </a>
                </div>`;
        } catch (e) {
            $('modalContenido').innerHTML = `<p style="color:#dc3545;">Error: ${e.message}</p>`;
        }
    };

    window.cerrarModal = () => { $('modalDetalle').style.display = 'none'; };
    window.descargarPdf = (id) => window.open(URL_PDF(id), '_blank');
    window.descargarXml = (id) => { window.location.href = URL_XML(id); };

    // ---------- Eventos ----------
    ['selectorEstado','selectorTipo','selectorProyecto','selectorCliente','fechaInicio','fechaFin']
        .forEach(id => $(id).addEventListener('change', cargarFacturas));

    let tBuscar;
    $('buscador').addEventListener('input', () => {
        clearTimeout(tBuscar);
        tBuscar = setTimeout(cargarFacturas, 350);
    });

    $('btnExcel').addEventListener('click', () => {
        const params = new URLSearchParams();
        Object.entries(filtros()).forEach(([k,v]) => { if (v) params.append(k, v); });
        window.location.href = '{{ route("facturacion.excel") }}?' + params.toString();
    });
    $('btnReporte').addEventListener('click', () => window.print());

    // ---------- Init ----------
    document.addEventListener('DOMContentLoaded', async () => {
        await cargarCombos();
        await cargarFacturas();
    });
})();
</script>
@endsection