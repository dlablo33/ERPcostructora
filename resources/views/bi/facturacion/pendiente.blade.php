@extends('layouts.navigation')

@section('content')
<div class="min-h-screen bg-gray-50 text-gray-800">
    <section class="content container-fluid py-3">
        <div class="semaforo card mt-2">
            <div class="card-header" style="background:#f4f6f9;border-bottom:2px solid #083CAE;padding:15px 20px;">
                <h2 style="color:#083CAE;font-weight:bold;margin:0;font-size:24px;text-align:center;">Pendiente de Facturar</h2>
            </div>

            <div class="card-body p-4">
                {{-- ============ KPIs ============ --}}
                <div style="display:flex;flex-wrap:wrap;gap:15px;margin-bottom:20px;justify-content:center;">
                    <div style="flex:0 1 calc(25% - 15px);min-width:150px;cursor:pointer;" onclick="verDetalleKPI('total_pendiente')">
                        <div class="custom-card" style="border:2px solid #083CAE;border-radius:10px;padding:12px 20px;background:#fff;min-height:90px;text-align:center;display:flex;flex-direction:column;justify-content:center;">
                            <div style="color:#6c757d;font-size:14px;font-weight:600;text-transform:uppercase;">Por Facturar Total</div>
                            <div id="kpi-total" style="color:#000;font-size:36px;font-weight:bold;">$0</div>
                        </div>
                    </div>
                    <div style="flex:0 1 calc(25% - 15px);min-width:150px;cursor:pointer;" onclick="verDetalleKPI('avance')">
                        <div class="custom-card" style="border:2px solid #083CAE;border-radius:10px;padding:12px 20px;background:#fff;min-height:90px;text-align:center;display:flex;flex-direction:column;justify-content:center;">
                            <div style="color:#6c757d;font-size:14px;font-weight:600;text-transform:uppercase;">Avance por Facturar</div>
                            <div id="kpi-avance" style="color:#000;font-size:36px;font-weight:bold;">$0</div>
                        </div>
                    </div>
                    <div style="flex:0 1 calc(25% - 15px);min-width:150px;cursor:pointer;" onclick="verDetalleKPI('anticipos')">
                        <div class="custom-card" style="border:2px solid #083CAE;border-radius:10px;padding:12px 20px;background:#fff;min-height:90px;text-align:center;display:flex;flex-direction:column;justify-content:center;">
                            <div style="color:#6c757d;font-size:14px;font-weight:600;text-transform:uppercase;">Anticipos Pendientes</div>
                            <div id="kpi-anticipos" style="color:#000;font-size:36px;font-weight:bold;">$0</div>
                        </div>
                    </div>
                    <div style="flex:0 1 calc(25% - 15px);min-width:150px;cursor:pointer;" onclick="verDetalleKPI('facturas_por_emitir')">
                        <div class="custom-card" style="border:2px solid #083CAE;border-radius:10px;padding:12px 20px;background:#fff;min-height:90px;text-align:center;display:flex;flex-direction:column;justify-content:center;">
                            <div style="color:#6c757d;font-size:14px;font-weight:600;text-transform:uppercase;">Facturas por Emitir</div>
                            <div id="kpi-facturas" style="color:#000;font-size:36px;font-weight:bold;">0</div>
                        </div>
                    </div>
                </div>

                {{-- ============ FILTROS ============ --}}
                <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;margin-bottom:20px;flex-wrap:wrap;">
                    <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
                        <select id="selectorTipo" style="padding:8px 12px;border:1px solid #ced4da;border-radius:4px;font-size:14px;min-width:180px;">
                            <option value="">Todos los tipos</option>
                            <option value="avance">📊 Estimación de Avance</option>
                            <option value="anticipo">💰 Anticipo</option>
                            <option value="adicional">➕ Obra Adicional</option>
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

                    <div style="position:relative;">
                        <i class="fas fa-search" style="position:absolute;left:10px;top:50%;transform:translateY(-50%);color:#083CAE;"></i>
                        <input type="text" id="buscador" placeholder="Buscar concepto, proyecto..." style="padding:8px 8px 8px 35px;border:1px solid #083CAE;border-radius:4px;font-size:14px;width:250px;">
                    </div>
                </div>

                {{-- ============ GRÁFICOS ============ --}}
                <div style="display:grid;grid-template-columns:2fr 1fr;gap:20px;margin-bottom:20px;">
                    <div style="background:#fff;border:1px solid #dee2e6;border-radius:12px;padding:20px;">
                        <h4 style="color:#083CAE;margin:0 0 15px 0;font-size:16px;">
                            <i class="fas fa-chart-bar"></i> Pendiente por Proyecto (Top 5)
                        </h4>
                        <div id="chart-proyectos" style="height:220px;display:flex;align-items:flex-end;gap:15px;justify-content:center;">
                            <div style="color:#6c757d;font-size:13px;">Cargando...</div>
                        </div>
                    </div>

                    <div style="background:#fff;border:1px solid #dee2e6;border-radius:12px;padding:20px;">
                        <h4 style="color:#083CAE;margin:0 0 15px 0;font-size:16px;">
                            <i class="fas fa-chart-pie"></i> Por Tipo de Concepto
                        </h4>
                        <div id="chart-tipos" style="margin-top:20px;">
                            <div style="color:#6c757d;font-size:13px;">Cargando...</div>
                        </div>
                    </div>
                </div>

                <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:20px;margin-bottom:20px;">
                    <div style="background:#fff;border:1px solid #dee2e6;border-radius:12px;padding:15px;">
                        <h4 style="color:#083CAE;margin:0 0 15px 0;font-size:15px;">
                            <i class="fas fa-building"></i> Pendiente por Cliente
                        </h4>
                        <div id="chart-clientes">
                            <div style="color:#6c757d;font-size:13px;">Cargando...</div>
                        </div>
                    </div>

                    <div style="background:#fff;border:1px solid #dee2e6;border-radius:12px;padding:15px;">
                        <h4 style="color:#083CAE;margin:0 0 15px 0;font-size:15px;">
                            <i class="fas fa-exclamation-triangle"></i> Próximos a Vencer (7 días)
                        </h4>
                        <div id="proximos-vencer">
                            <div style="color:#6c757d;font-size:13px;">Cargando...</div>
                        </div>
                    </div>

                    <div style="background:#fff;border:1px solid #dee2e6;border-radius:12px;padding:15px;">
                        <h4 style="color:#083CAE;margin:0 0 15px 0;font-size:15px;">
                            <i class="fas fa-calendar-alt"></i> Vencimientos por Mes
                        </h4>
                        <div id="chart-meses">
                            <div style="color:#6c757d;font-size:13px;">Cargando...</div>
                        </div>
                    </div>
                </div>

                {{-- ============ TABLA ============ --}}
                <div class="table-responsive" style="border:1px solid #dee2e6;border-radius:12px;max-height:420px;overflow-y:auto;margin-top:20px;">
                    <table class="table" style="width:100%;font-size:13px;border-collapse:collapse;">
                        <thead style="position:sticky;top:0;background:#2378e1;color:#fff;">
                            <tr>
                                <th style="padding:12px 8px;text-align:left;">Concepto</th>
                                <th style="padding:12px 8px;text-align:left;">Tipo</th>
                                <th style="padding:12px 8px;text-align:left;">Proyecto</th>
                                <th style="padding:12px 8px;text-align:left;">Cliente</th>
                                <th style="padding:12px 8px;text-align:right;">Monto</th>
                                <th style="padding:12px 8px;text-align:center;">Fecha Estimación</th>
                                <th style="padding:12px 8px;text-align:center;">Fecha Límite</th>
                                <th style="padding:12px 8px;text-align:center;">Días</th>
                                <th style="padding:12px 8px;text-align:center;">Detalle</th>
                            </tr>
                        </thead>
                        <tbody id="tabla-body">
                            <tr><td colspan="9" style="text-align:center;padding:20px;color:#6c757d;">Cargando...</td></tr>
                        </tbody>
                    </table>
                </div>

                <div style="display:flex;justify-content:space-between;align-items:center;margin-top:15px;">
                    <div id="totales" style="display:flex;gap:30px;"></div>
                    <div id="info-paginacion" style="color:#6c757d;font-size:13px;"></div>
                </div>
            </div>
        </div>
    </section>
</div>

{{-- Modal --}}
<div id="modalVerDetalle" style="display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,.8);z-index:1000;align-items:center;justify-content:center;">
    <div style="background:#fff;border-radius:8px;width:90%;max-width:600px;max-height:80vh;overflow-y:auto;">
        <div style="padding:15px 20px;border-bottom:1px solid #dee2e6;display:flex;justify-content:space-between;align-items:center;background:linear-gradient(135deg,#083CAE,#052a6b);border-radius:8px 8px 0 0;">
            <h3 style="margin:0;color:#fff;"><i class="fas fa-info-circle"></i> <span id="modalTitulo">Detalle</span></h3>
            <button onclick="cerrarModal()" style="background:rgba(255,255,255,.2);border:none;font-size:20px;cursor:pointer;color:#fff;width:36px;height:36px;border-radius:50%;">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div style="padding:20px;" id="modalContenido"></div>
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
td i{cursor:pointer;transition:transform .2s;}
td i:hover{transform:scale(1.2);}
</style>

<script>
(() => {
    const URL_DATA       = '{{ route("pendiente-facturar.data") }}';
    const URL_PROYECTOS  = '/api/proyectos/activos';
    const URL_CLIENTES   = '/api/contactos';

    const $ = id => document.getElementById(id);
    const fmtMoney = n => '$' + Number(n || 0).toLocaleString('es-MX', {maximumFractionDigits: 0});
    let cacheData = null;

    const diasRestantes = (fechaLimite) => {
        if (!fechaLimite) return '—';
        const hoy = new Date(); hoy.setHours(0,0,0,0);
        const dias = Math.round((new Date(fechaLimite) - hoy) / 86400000);
        return dias;
    };

    // ---------- Combos ----------
    async function cargarCombos() {
        try {
            const [rp, rc] = await Promise.all([
                fetch(URL_PROYECTOS, { headers: {'Accept':'application/json'} }),
                fetch(URL_CLIENTES,  { headers: {'Accept':'application/json'} }),
            ]);
            const proy = await rp.json();
            const cli  = await rc.json();

            const selP = $('selectorProyecto');
            (proy.data ?? proy ?? []).forEach(p => {
                const opt = document.createElement('option');
                opt.value = p.id;
                opt.textContent = `${p.codigo ? p.codigo + ' · ' : ''}${p.nombre}`;
                selP.appendChild(opt);
            });

            const selC = $('selectorCliente');
            (cli.data ?? cli ?? []).forEach(c => {
                const opt = document.createElement('option');
                opt.value = c.contacto_id ?? c.id;
                opt.textContent = c.razon_social ?? c.nombre ?? 'Cliente';
                selC.appendChild(opt);
            });
        } catch (e) { console.error('Error combos', e); }
    }

    // ---------- Filtros ----------
    function filtros() {
        return {
            tipo:         $('selectorTipo').value,
            proyecto_id:  $('selectorProyecto').value,
            cliente_id:   $('selectorCliente').value,
            fecha_inicio: $('fechaInicio').value,
            fecha_fin:    $('fechaFin').value,
            search:       $('buscador').value,
        };
    }

    // ---------- Carga ----------
    async function cargarDatos() {
        const params = new URLSearchParams();
        Object.entries(filtros()).forEach(([k,v]) => { if (v) params.append(k, v); });

        try {
            const res = await fetch(`${URL_DATA}?${params}`, { headers: {'Accept':'application/json'} });
            if (!res.ok) throw new Error('HTTP ' + res.status);
            const data = await res.json();
            if (!data.success) throw new Error(data.message || 'Error backend');

            cacheData = data;
            pintarKPIs(data.kpis || {});
            pintarGraficos(data.charts || {});
            pintarTabla(data.data || []);
        } catch (e) {
            console.error(e);
            $('tabla-body').innerHTML = `<tr><td colspan="9" style="text-align:center;padding:20px;color:#dc3545;">Error: ${e.message}</td></tr>`;
        }
    }

    function pintarKPIs(k) {
        $('kpi-total').textContent     = fmtMoney(k.total_pendiente);
        $('kpi-avance').textContent    = fmtMoney(k.avance);
        $('kpi-anticipos').textContent = fmtMoney(k.anticipos);
        $('kpi-facturas').textContent  = k.facturas_por_emitir ?? 0;
    }

    function pintarGraficos(charts) {
        // Proyectos (barras)
        const proy = charts.por_proyecto || [];
        if (!proy.length) {
            $('chart-proyectos').innerHTML = '<div style="color:#6c757d;font-size:13px;">Sin datos</div>';
        } else {
            const max = Math.max(...proy.map(p => p.monto));
            $('chart-proyectos').innerHTML = proy.map((p, i) => {
                const h = max > 0 ? Math.max(20, (p.monto / max) * 180) : 20;
                const colors = ['#083CAE','#28a745','#ffc107','#fd7e14','#17a2b8'];
                return `
                    <div style="text-align:center;width:80px;">
                        <div style="height:${h}px;background:${colors[i % colors.length]};width:50px;margin:0 auto;border-radius:4px 4px 0 0;"></div>
                        <div style="margin-top:5px;font-size:11px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">${p.label}</div>
                        <div style="font-size:10px;color:#083CAE;font-weight:600;">${fmtMoney(p.monto)}</div>
                    </div>`;
            }).join('');
        }

        // Tipos (barras horizontales)
        const tipos = charts.por_tipo || [];
        const totalTipos = tipos.reduce((s,t) => s + t.monto, 0);
        if (!tipos.length) {
            $('chart-tipos').innerHTML = '<div style="color:#6c757d;font-size:13px;">Sin datos</div>';
        } else {
            const colors = { avance:'#083CAE', anticipo:'#28a745', adicional:'#ffc107', penalizacion:'#dc3545', ajuste:'#fd7e14' };
            $('chart-tipos').innerHTML = tipos.map(t => {
                const pct = totalTipos > 0 ? (t.monto / totalTipos * 100).toFixed(0) : 0;
                return `
                    <div style="margin-bottom:12px;">
                        <div style="display:flex;justify-content:space-between;margin-bottom:3px;">
                            <span style="font-size:13px;">${t.label}</span>
                            <span style="font-size:13px;font-weight:600;">${fmtMoney(t.monto)} (${pct}%)</span>
                        </div>
                        <div style="width:100%;height:6px;background:#e9ecef;border-radius:4px;">
                            <div style="width:${pct}%;height:6px;background:${colors[t.tipo] ?? '#083CAE'};border-radius:4px;"></div>
                        </div>
                    </div>`;
            }).join('');
        }

        // Clientes
        const clientes = charts.por_cliente || [];
        if (!clientes.length) {
            $('chart-clientes').innerHTML = '<div style="color:#6c757d;font-size:13px;">Sin datos</div>';
        } else {
            const max = Math.max(...clientes.map(c => c.monto));
            $('chart-clientes').innerHTML = clientes.map((c, i) => {
                const colors = ['#083CAE','#28a745','#ffc107','#fd7e14','#17a2b8'];
                const pct = max > 0 ? (c.monto / max * 100) : 0;
                return `
                    <div style="margin-bottom:10px;">
                        <div style="display:flex;justify-content:space-between;margin-bottom:3px;">
                            <span style="font-size:13px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;max-width:150px;">${c.label}</span>
                            <span style="font-size:13px;font-weight:600;">${fmtMoney(c.monto)}</span>
                        </div>
                        <div style="width:100%;height:8px;background:#e9ecef;border-radius:4px;">
                            <div style="width:${pct}%;height:8px;background:${colors[i % colors.length]};border-radius:4px;"></div>
                        </div>
                    </div>`;
            }).join('');
        }

        // Próximos a vencer (7 días) — top 3
        const items = cacheData?.data || [];
        const proximos = items
            .map(i => ({...i, dias: diasRestantes(i.fecha_limite)}))
            .filter(i => typeof i.dias === 'number' && i.dias >= 0 && i.dias <= 7)
            .sort((a,b) => a.dias - b.dias)
            .slice(0, 3);

        if (!proximos.length) {
            $('proximos-vencer').innerHTML = '<div style="color:#6c757d;font-size:13px;">Sin vencimientos próximos</div>';
        } else {
            $('proximos-vencer').innerHTML = proximos.map((p, idx) => {
                const color = p.dias <= 1 ? '#dc3545' : (p.dias <= 3 ? '#ffc107' : '#17a2b8');
                const label = p.dias <= 1 ? 'Urgente' : (p.dias <= 3 ? 'Próximo' : 'Programado');
                return `
                    <div style="display:flex;align-items:center;gap:10px;margin-bottom:12px;cursor:pointer;" onclick="verDetalleItem(${p.origen_id}, '${p.tipo}')">
                        <span style="background:${color};color:#fff;width:24px;height:24px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:12px;">${idx+1}</span>
                        <div style="flex:1;min-width:0;">
                            <div style="font-weight:600;font-size:13px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">${p.concepto}</div>
                            <div style="font-size:11px;color:#6c757d;">${p.dias === 0 ? 'Vence hoy' : 'Vence en ' + p.dias + ' día(s)'} • ${fmtMoney(p.monto)}</div>
                        </div>
                        <span style="background:${color};color:#fff;padding:2px 6px;border-radius:4px;font-size:10px;">${label}</span>
                    </div>`;
            }).join('');
        }

        // Vencimientos por mes
        const meses = charts.por_mes || [];
        if (!meses.length) {
            $('chart-meses').innerHTML = '<div style="color:#6c757d;font-size:13px;">Sin datos</div>';
        } else {
            $('chart-meses').innerHTML = meses.map((m, i) => {
                const color = i === 0 ? '#dc3545' : (i === 1 ? '#ffc107' : (i === 2 ? '#28a745' : '#17a2b8'));
                return `
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
                        <span style="font-size:13px;">${m.label}</span>
                        <span style="font-weight:600;color:${color};">${fmtMoney(m.monto)}</span>
                    </div>`;
            }).join('') + `
                <div style="margin-top:10px;padding-top:10px;border-top:1px solid #dee2e6;">
                    <div style="display:flex;justify-content:space-between;">
                        <span style="font-size:13px;font-weight:600;">Total</span>
                        <span style="font-size:13px;font-weight:600;">${fmtMoney(meses.reduce((s,m) => s + m.monto, 0))}</span>
                    </div>
                </div>`;
        }
    }

    function pintarTabla(rows) {
        const tbody = $('tabla-body');

        if (!rows.length) {
            tbody.innerHTML = '<tr><td colspan="9" style="text-align:center;padding:20px;color:#6c757d;">Sin registros pendientes</td></tr>';
        } else {
            tbody.innerHTML = rows.map(r => {
                const dias = diasRestantes(r.fecha_limite);
                const diasNum = typeof dias === 'number' ? dias : null;
                const diasColor = diasNum === null ? '#6c757d' : (diasNum <= 1 ? '#dc3545' : (diasNum <= 7 ? '#ffc107' : '#28a745'));
                const diasLabel = diasNum === null ? '—' : (diasNum === 0 ? 'Hoy' : diasNum + ' día(s)');

                return `
                    <tr style="cursor:pointer;" onclick="verDetalleItem(${r.origen_id}, '${r.tipo}')">
                        <td style="padding:10px 8px;font-weight:600;">${r.concepto ?? '—'}</td>
                        <td style="padding:10px 8px;">${r.tipo_label ?? r.tipo ?? '—'}</td>
                        <td style="padding:10px 8px;">${r.proyecto ?? '—'}</td>
                        <td style="padding:10px 8px;">${r.cliente ?? '—'}</td>
                        <td style="padding:10px 8px;text-align:right;">${fmtMoney(r.monto)}</td>
                        <td style="padding:10px 8px;text-align:center;">${(r.fecha_estimacion ?? '').substring(0,10) || '—'}</td>
                        <td style="padding:10px 8px;text-align:center;">${(r.fecha_limite ?? '').substring(0,10) || '—'}</td>
                        <td style="padding:10px 8px;text-align:center;"><span style="color:${diasColor};font-weight:600;">${diasLabel}</span></td>
                        <td style="padding:10px 8px;text-align:center;">
                            <i class="fas fa-eye" style="color:#083CAE;"></i>
                        </td>
                    </tr>`;
            }).join('');
        }

        const total = rows.reduce((s,r) => s + Number(r.monto || 0), 0);
        $('totales').innerHTML = `<div><span style="color:#6c757d;font-size:13px;">Total Pendiente:</span> <span style="font-weight:600;font-size:16px;">${fmtMoney(total)}</span></div>`;
        $('info-paginacion').textContent = `Mostrando ${rows.length} registros`;
    }

    // ---------- Modal ----------
    window.verDetalleItem = (origenId, tipo) => {
        const item = (cacheData?.data || []).find(i => i.origen_id === origenId && i.tipo === tipo);
        if (!item) return;

        $('modalTitulo').textContent = item.concepto ?? 'Detalle';
        const dias = diasRestantes(item.fecha_limite);
        const color = dias === null ? '#6c757d' : (dias <= 1 ? '#dc3545' : (dias <= 7 ? '#ffc107' : '#28a745'));

        $('modalContenido').innerHTML = `
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:15px;margin-bottom:20px;">
                <div><div style="color:#6c757d;font-size:12px;">Tipo</div><div style="font-weight:600;">${item.tipo_label ?? item.tipo}</div></div>
                <div><div style="color:#6c757d;font-size:12px;">Monto</div><div style="font-size:20px;font-weight:700;color:#28a745;">${fmtMoney(item.monto)}</div></div>
                <div><div style="color:#6c757d;font-size:12px;">Proyecto</div><div style="font-weight:600;">${item.proyecto ?? '—'}</div></div>
                <div><div style="color:#6c757d;font-size:12px;">Cliente</div><div style="font-weight:600;">${item.cliente ?? '—'}</div></div>
            </div>
            <div style="background:#f8f9fa;border-radius:8px;padding:15px;">
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:15px;">
                    <div><div style="color:#6c757d;font-size:11px;">Fecha Estimación</div><div>${(item.fecha_estimacion ?? '').substring(0,10) || '—'}</div></div>
                    <div><div style="color:#6c757d;font-size:11px;">Fecha Límite</div><div>${(item.fecha_limite ?? '').substring(0,10) || '—'}</div></div>
                    <div><div style="color:#6c757d;font-size:11px;">Días restantes</div><div style="color:${color};font-weight:600;">${dias === null ? '—' : dias + ' día(s)'}</div></div>
                    <div><div style="color:#6c757d;font-size:11px;">Origen ID</div><div>#${item.origen_id}</div></div>
                </div>
            </div>`;
        $('modalVerDetalle').style.display = 'flex';
        document.body.style.overflow = 'hidden';
    };

    window.cerrarModal = () => {
        $('modalVerDetalle').style.display = 'none';
        document.body.style.overflow = 'auto';
    };

    window.verDetalleKPI = (key) => {
        if (!cacheData) return;
        const k = cacheData.kpis || {};
        const labels = {
            total_pendiente: 'Por Facturar Total',
            avance: 'Avance por Facturar',
            anticipos: 'Anticipos Pendientes',
            facturas_por_emitir: 'Facturas por Emitir',
        };
        $('modalTitulo').textContent = labels[key] ?? key;
        const valor = key === 'facturas_por_emitir' ? k[key] : fmtMoney(k[key]);
        $('modalContenido').innerHTML = `
            <div style="text-align:center;margin-bottom:20px;">
                <div style="font-size:48px;font-weight:bold;color:#083CAE;">${valor}</div>
                <div style="color:#6c757d;margin-top:10px;">${labels[key]}</div>
            </div>`;
        $('modalVerDetalle').style.display = 'flex';
        document.body.style.overflow = 'hidden';
    };

    // ---------- Eventos ----------
    ['selectorTipo','selectorProyecto','selectorCliente','fechaInicio','fechaFin']
        .forEach(id => $(id).addEventListener('change', cargarDatos));

    let tBuscar;
    $('buscador').addEventListener('input', () => {
        clearTimeout(tBuscar);
        tBuscar = setTimeout(cargarDatos, 350);
    });

    // ---------- Init ----------
    document.addEventListener('DOMContentLoaded', async () => {
        await cargarCombos();
        await cargarDatos();
    });
})();
</script>
@endsection