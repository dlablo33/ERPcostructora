@extends('layouts.navigation')

@section('content')
<link rel="stylesheet" href="{{ asset('css/erp-reporte-impresion.css') }}?v={{ filemtime(public_path('css/erp-reporte-impresion.css')) }}">
<div class="min-h-screen bg-gray-50 text-gray-800 erp-reporte">
    <section class="content container-fluid py-3">
        <div class="semaforo card mt-2">
            <div class="card-header" style="background:#f4f6f9;border-bottom:2px solid #083CAE;padding:15px 20px;">
                <h2 style="color:#083CAE;font-weight:bold;margin:0;font-size:24px;text-align:center;">Propuestas y Cotizaciones</h2>
            </div>

            <div class="card-body p-4">
                {{-- ============ KPIs ============ --}}
                <div style="display:flex;flex-wrap:wrap;gap:15px;margin-bottom:20px;justify-content:center;">
                    <div style="flex:0 1 calc(25% - 15px);min-width:150px;">
                        <div class="custom-card" style="border:2px solid #083CAE;border-radius:10px;padding:12px 20px;background:#fff;min-height:90px;text-align:center;display:flex;flex-direction:column;justify-content:center;">
                            <div style="color:#6c757d;font-size:14px;font-weight:600;text-transform:uppercase;">Cotizaciones Activas</div>
                            <div id="kpi-activas" style="color:#000;font-size:36px;font-weight:bold;">0</div>
                        </div>
                    </div>
                    <div style="flex:0 1 calc(25% - 15px);min-width:150px;">
                        <div class="custom-card" style="border:2px solid #083CAE;border-radius:10px;padding:12px 20px;background:#fff;min-height:90px;text-align:center;display:flex;flex-direction:column;justify-content:center;">
                            <div style="color:#6c757d;font-size:14px;font-weight:600;text-transform:uppercase;">Monto Cotizado</div>
                            <div id="kpi-monto" style="color:#000;font-size:36px;font-weight:bold;">$0</div>
                        </div>
                    </div>
                    <div style="flex:0 1 calc(25% - 15px);min-width:150px;">
                        <div class="custom-card" style="border:2px solid #083CAE;border-radius:10px;padding:12px 20px;background:#fff;min-height:90px;text-align:center;display:flex;flex-direction:column;justify-content:center;">
                            <div style="color:#6c757d;font-size:14px;font-weight:600;text-transform:uppercase;">Tasa de Éxito</div>
                            <div id="kpi-tasa" style="color:#000;font-size:36px;font-weight:bold;">0%</div>
                        </div>
                    </div>
                    <div style="flex:0 1 calc(25% - 15px);min-width:150px;">
                        <div class="custom-card" style="border:2px solid #083CAE;border-radius:10px;padding:12px 20px;background:#fff;min-height:90px;text-align:center;display:flex;flex-direction:column;justify-content:center;">
                            <div style="color:#6c757d;font-size:14px;font-weight:600;text-transform:uppercase;">Tiempo Respuesta</div>
                            <div id="kpi-tiempo" style="color:#000;font-size:36px;font-weight:bold;">0 días</div>
                        </div>
                    </div>
                </div>

                {{-- ============ FILTROS ============ --}}
                <div class="erp-no-print" style="display:flex;justify-content:space-between;align-items:center;gap:10px;margin-bottom:20px;flex-wrap:wrap;">
                    <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
                        <select id="selectorEstado" style="padding:8px 12px;border:1px solid #ced4da;border-radius:4px;font-size:14px;min-width:170px;">
                            <option value="">Todos los estados</option>
                            <option value="En Proceso">En Proceso</option>
                            <option value="Por Vencer">Por Vencer</option>
                            <option value="Adjudicada">Adjudicada</option>
                            <option value="No Adjudicada">No Adjudicada</option>
                            <option value="Vencida">Vencida</option>
                        </select>

                        <select id="selectorProyecto" style="padding:8px 12px;border:1px solid #ced4da;border-radius:4px;font-size:14px;min-width:220px;">
                            <option value="">Todos los proyectos</option>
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
                            <input type="text" id="buscador" placeholder="Buscar cotización, cliente..." style="padding:8px 8px 8px 35px;border:1px solid #083CAE;border-radius:4px;font-size:14px;width:220px;">
                        </div>
                    </div>
                </div>

                {{-- ============ GRÁFICOS ============ --}}
                <div style="display:grid;grid-template-columns:2fr 1fr;gap:20px;margin-bottom:20px;">
                    <div style="background:#fff;border:1px solid #dee2e6;border-radius:12px;padding:20px;">
                        <h4 style="color:#083CAE;margin:0 0 15px 0;font-size:16px;">
                            <i class="fas fa-chart-line"></i> Evolución de Cotizaciones
                        </h4>
                        <div id="chart-meses" style="height:220px;display:flex;align-items:flex-end;gap:20px;justify-content:center;">
                            <div style="color:#6c757d;font-size:13px;">Cargando...</div>
                        </div>
                    </div>

                    <div style="background:#fff;border:1px solid #dee2e6;border-radius:12px;padding:20px;">
                        <h4 style="color:#083CAE;margin:0 0 15px 0;font-size:16px;">
                            <i class="fas fa-chart-pie"></i> Cotizaciones por Estado
                        </h4>
                        <div id="chart-estados" style="margin-top:20px;">
                            <div style="color:#6c757d;font-size:13px;">Cargando...</div>
                        </div>
                    </div>
                </div>

                <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:20px;margin-bottom:20px;">
                    <div style="background:#fff;border:1px solid #dee2e6;border-radius:12px;padding:15px;">
                        <h4 style="color:#083CAE;margin:0 0 15px 0;font-size:15px;">
                            <i class="fas fa-chart-bar"></i> Proyectos más Cotizados
                        </h4>
                        <div id="chart-proyectos"><div style="color:#6c757d;font-size:13px;">Cargando...</div></div>
                    </div>

                    <div style="background:#fff;border:1px solid #dee2e6;border-radius:12px;padding:15px;">
                        <h4 style="color:#083CAE;margin:0 0 15px 0;font-size:15px;">
                            <i class="fas fa-list-ol"></i> Resumen por Estado
                        </h4>
                        <div id="chart-estados-resumen"><div style="color:#6c757d;font-size:13px;">Cargando...</div></div>
                    </div>

                    <div style="background:#fff;border:1px solid #dee2e6;border-radius:12px;padding:15px;">
                        <h4 style="color:#083CAE;margin:0 0 15px 0;font-size:15px;">
                            <i class="fas fa-clock"></i> Próximos a Vencer (7 días)
                        </h4>
                        <div id="proximos-vencer"><div style="color:#6c757d;font-size:13px;">Cargando...</div></div>
                    </div>
                </div>

                {{-- ============ TABLA ============ --}}
                <div class="table-responsive" style="border:1px solid #dee2e6;border-radius:12px;max-height:480px;overflow-y:auto;">
                    <table class="table" style="width:100%;font-size:13px;border-collapse:collapse;">
                        <thead style="position:sticky;top:0;background:#2378e1;color:#fff;z-index:2;">
                            <tr>
                                <th style="padding:12px 8px;text-align:left;">Folio</th>
                                <th style="padding:12px 8px;text-align:left;">Fecha</th>
                                <th style="padding:12px 8px;text-align:left;">Cliente</th>
                                <th style="padding:12px 8px;text-align:left;">Proyecto</th>
                                <th style="padding:12px 8px;text-align:right;">Monto</th>
                                <th style="padding:12px 8px;text-align:center;">Vigencia</th>
                                <th style="padding:12px 8px;text-align:center;">Estado</th>
                                <th style="padding:12px 8px;text-align:center;">Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="tabla-body">
                            <tr><td colspan="8" style="text-align:center;padding:20px;color:#6c757d;">Cargando...</td></tr>
                        </tbody>
                    </table>
                </div>

                <div style="display:flex;justify-content:space-between;align-items:center;margin-top:15px;">
                    <div id="totales" style="color:#6c757d;font-size:13px;"></div>
                </div>
            </div>
        </div>
    </section>
</div>

{{-- ============ MODAL ============ --}}
<div id="modalDetalle" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.7);z-index:9999;align-items:center;justify-content:center;">
    <div style="background:#fff;border-radius:8px;max-width:680px;width:92%;max-height:88vh;overflow-y:auto;">
        <div style="padding:15px 20px;border-bottom:1px solid #dee2e6;display:flex;justify-content:space-between;align-items:center;background:linear-gradient(135deg,#083CAE,#052a6b);border-radius:8px 8px 0 0;">
            <h3 style="margin:0;color:#fff;" id="modalTitulo">Detalle</h3>
            <button onclick="cerrarModal()" style="background:rgba(255,255,255,.2);border:none;font-size:20px;cursor:pointer;color:#fff;width:36px;height:36px;border-radius:50%;">&times;</button>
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
    const URL_DATA       = '{{ route("proyectos.licitaciones.data") }}';
    const URL_PDF        = id => `/proyectos/licitaciones/${id}/pdf`;
    const URL_EDIT       = id => `/proyectos/licitaciones/${id}/editar`;
    const URL_SHOW       = id => `/proyectos/licitaciones/${id}`;
    const URL_PROYECTOS  = '/api/proyectos/activos';
    const CSRF           = '{{ csrf_token() }}';

    const $ = id => document.getElementById(id);

    // ---------- utilidades ----------
    const fmtMoney = (n, moneda = 'MXN') => {
        const simbolo = { MXN: '$', USD: 'US$', EUR: '€' }[moneda] || '$';
        return simbolo + Number(n || 0).toLocaleString('es-MX', {maximumFractionDigits: 0});
    };

    const fmtFecha = (f) => {
        if (!f) return '—';
        return String(f).substring(0, 10);
    };

    const resolverTexto = (val, ...fallbacks) => {
        if (val == null) {
            for (const f of fallbacks) { if (f != null && f !== '') return f; }
            return '—';
        }
        if (typeof val === 'string' || typeof val === 'number') return val;
        if (typeof val === 'object') {
            return val.razon_social
                ?? val.nombre
                ?? val.name
                ?? val.contacto_nombre
                ?? val.proyecto_nombre
                ?? val.cliente_nombre
                ?? val.responsable_nombre
                ?? (val.id != null ? `#${val.id}` : '—');
        }
        return '—';
    };

    const renderProyecto = (val, fallbackA, fallbackB) => {
        const txt = resolverTexto(val, fallbackA, fallbackB);
        if (!txt || txt === '—' || txt === '(Sin proyecto asignado)') {
            return '<span style="color:#adb5bd;font-style:italic;">Sin asignar</span>';
        }
        return txt;
    };

    // ---- Badges: 5 estados reales, case-insensitive ----
    const ESTADOS = {
        'en proceso':    { bg: '#0d6efd', color: '#fff', label: 'En Proceso' },
        'por vencer':    { bg: '#fd7e14', color: '#fff', label: 'Por Vencer' },
        'adjudicada':    { bg: '#28a745', color: '#fff', label: 'Adjudicada' },
        'no adjudicada': { bg: '#dc3545', color: '#fff', label: 'No Adjudicada' },
        'vencida':       { bg: '#6c757d', color: '#fff', label: 'Vencida' },
    };

    const badgeEstado = est => {
        const raw = String(est ?? '').trim();
        const cfg = ESTADOS[raw.toLowerCase()] ?? { bg: '#6c757d', color: '#fff', label: raw || '—' };
        return `<span style="background:${cfg.bg};color:${cfg.color};padding:4px 8px;border-radius:4px;font-size:11px;">${cfg.label}</span>`;
    };

    const diasRestantes = fecha => {
        if (!fecha) return null;
        const hoy = new Date(); hoy.setHours(0,0,0,0);
        const f = new Date(String(fecha).substring(0, 10));
        if (isNaN(f.getTime())) return null;
        return Math.round((f - hoy) / 86400000);
    };

    // ---------- combos ----------
    async function cargarCombos() {
        try {
            const res = await fetch(URL_PROYECTOS, { headers: {'Accept':'application/json'} });
            const proy = await res.json();
            const sel = $('selectorProyecto');
            (proy.data ?? proy ?? []).forEach(p => {
                const opt = document.createElement('option');
                opt.value = p.id;
                opt.textContent = `${p.codigo ? p.codigo + ' · ' : ''}${p.nombre ?? ''}`;
                sel.appendChild(opt);
            });
        } catch (e) { console.error('Error cargando proyectos', e); }
    }

    // ---------- filtros ----------
    function filtros() {
        return {
            estado:       $('selectorEstado').value,
            proyecto_id:  $('selectorProyecto').value,
            fecha_inicio: $('fechaInicio').value,
            fecha_fin:    $('fechaFin').value,
            search:       $('buscador').value,
        };
    }

    // ---------- carga de datos ----------
    async function cargarDatos() {
        const params = new URLSearchParams();
        Object.entries(filtros()).forEach(([k,v]) => { if (v) params.append(k, v); });

        try {
            const res = await fetch(`${URL_DATA}?${params}`, { headers: {'Accept':'application/json'} });
            if (!res.ok) throw new Error('HTTP ' + res.status);
            const data = await res.json();
            if (!data.success) throw new Error(data.message || 'Error backend');

            pintarKPIs(data.kpis || {});
            pintarCharts(data.charts || {});
            pintarTabla(data.data || []);
        } catch (e) {
            console.error(e);
            $('tabla-body').innerHTML = `<tr><td colspan="8" style="text-align:center;padding:20px;color:#dc3545;">Error: ${e.message}</td></tr>`;
        }
    }

    // ---------- KPIs ----------
    function pintarKPIs(k) {
        $('kpi-activas').textContent = k.activas ?? 0;
        $('kpi-monto').textContent   = fmtMoney(k.monto_cotizado);
        $('kpi-tasa').textContent    = (k.tasa_exito ?? 0) + '%';
        $('kpi-tiempo').textContent  = (k.tiempo_respuesta ?? 0) + ' días';
    }

    // ---------- gráficos ----------
    function pintarCharts(c) {
        // Evolución por mes
        const meses = c.por_mes || [];
        if (!meses.length) {
            $('chart-meses').innerHTML = '<div style="color:#6c757d;font-size:13px;">Sin datos</div>';
        } else {
            const max = Math.max(...meses.map(m => Number(m.total || 0)));
            $('chart-meses').innerHTML = meses.map(m => {
                const h = max > 0 ? Math.max(20, (Number(m.total) / max) * 180) : 20;
                return `
                    <div style="text-align:center;width:70px;">
                        <div style="height:${h}px;background:linear-gradient(to top,#083CAE,#2378e1);width:40px;margin:0 auto;border-radius:4px 4px 0 0;"></div>
                        <div style="margin-top:5px;font-weight:600;">${m.mes ?? '—'}</div>
                        <div style="font-size:11px;">${m.total ?? 0} cotiz.</div>
                    </div>`;
            }).join('');
        }

        // Por estado
        const estados = c.por_estado || [];
        const totalEstados = estados.reduce((s, e) => s + Number(e.total || 0), 0);

        if (!estados.length) {
            $('chart-estados').innerHTML = '<div style="color:#6c757d;font-size:13px;">Sin datos</div>';
            $('chart-estados-resumen').innerHTML = '<div style="color:#6c757d;font-size:13px;">Sin datos</div>';
        } else {
            $('chart-estados').innerHTML = estados.map(e => {
                const total = Number(e.total || 0);
                const pct = totalEstados > 0 ? (total / totalEstados * 100).toFixed(0) : 0;
                const key = String(e.estado ?? '').toLowerCase().trim();
                const cfg = ESTADOS[key] ?? { bg: '#083CAE', label: e.estado };
                return `
                    <div style="margin-bottom:12px;">
                        <div style="display:flex;justify-content:space-between;margin-bottom:3px;">
                            <span style="font-size:13px;">${cfg.label}</span>
                            <span style="font-size:13px;font-weight:600;">${total} (${pct}%)</span>
                        </div>
                        <div style="width:100%;height:6px;background:#e9ecef;border-radius:4px;">
                            <div style="width:${pct}%;height:6px;background:${cfg.bg};border-radius:4px;"></div>
                        </div>
                    </div>`;
            }).join('');

            $('chart-estados-resumen').innerHTML = estados.map(e => {
                const key = String(e.estado ?? '').toLowerCase().trim();
                const cfg = ESTADOS[key] ?? { label: e.estado };
                return `
                    <div style="display:flex;justify-content:space-between;margin-bottom:8px;">
                        <span style="font-size:13px;">${cfg.label}</span>
                        <span style="font-size:13px;font-weight:600;">${e.total ?? 0}</span>
                    </div>`;
            }).join('');
        }

        // Proyectos
        const proys = c.por_proyecto || [];
        if (!proys.length) {
            $('chart-proyectos').innerHTML = '<div style="color:#6c757d;font-size:13px;">Sin datos</div>';
        } else {
            const max = Math.max(...proys.map(p => Number(p.total || 0)));
            const colors = ['#083CAE','#28a745','#ffc107','#dc3545','#17a2b8'];
            $('chart-proyectos').innerHTML = proys.map((p, i) => {
                const pct = max > 0 ? (Number(p.total) / max * 100) : 0;
                const label = p.proyecto === '(Sin proyecto asignado)' ? '<span style="color:#adb5bd;font-style:italic;">Sin asignar</span>' : (p.proyecto ?? '—');
                return `
                    <div style="margin-bottom:10px;">
                        <div style="display:flex;justify-content:space-between;margin-bottom:3px;">
                            <span style="font-size:13px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;max-width:150px;">${label}</span>
                            <span style="font-size:13px;font-weight:600;">${p.total ?? 0}</span>
                        </div>
                        <div style="width:100%;height:8px;background:#e9ecef;border-radius:4px;">
                            <div style="width:${pct}%;height:8px;background:${colors[i % colors.length]};border-radius:4px;"></div>
                        </div>
                    </div>`;
            }).join('');
        }

        // Próximos a vencer
        const proximos = c.proximos_vencer || [];
        if (!proximos.length) {
            $('proximos-vencer').innerHTML = '<div style="color:#6c757d;font-size:13px;">Sin vencimientos próximos</div>';
        } else {
            $('proximos-vencer').innerHTML = proximos.map(p => {
                const dias = diasRestantes(p.fecha_limite);
                const color = dias === null ? '#6c757d' : (dias <= 1 ? '#dc3545' : (dias <= 3 ? '#ffc107' : '#17a2b8'));
                const etiquetaDias = dias === null ? '—' : (dias === 0 ? 'Vence hoy' : dias + ' día(s)');
                return `
                    <div style="display:flex;align-items:center;gap:10px;margin-bottom:12px;cursor:pointer;" onclick="verDetalle(${p.id})">
                        <span style="background:${color};color:#fff;width:24px;height:24px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:12px;">!</span>
                        <div style="flex:1;min-width:0;">
                            <div style="font-weight:600;font-size:13px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">${p.folio ?? ('#' + p.id)}</div>
                            <div style="font-size:11px;color:#6c757d;">${renderProyecto(p.proyecto)} • ${etiquetaDias}</div>
                        </div>
                        <div style="font-weight:600;color:${color};">${fmtMoney(p.monto)}</div>
                    </div>`;
            }).join('');
        }
    }

    // ---------- tabla ----------
    function pintarTabla(rows) {
        const tbody = $('tabla-body');
        if (!rows.length) {
            tbody.innerHTML = '<tr><td colspan="8" style="text-align:center;padding:20px;color:#6c757d;">Sin resultados</td></tr>';
        } else {
            tbody.innerHTML = rows.map(r => {
                const clienteTxt = resolverTexto(r.cliente, r.cliente_nombre);
                const proyectoTxt = renderProyecto(r.proyecto, r.proyecto_nombre, r.projeto_nombre);
                return `
                <tr>
                    <td style="padding:10px 8px;font-weight:600;">${r.folio ?? r.no_licitacion ?? r.id}</td>
                    <td style="padding:10px 8px;">${fmtFecha(r.fecha)}</td>
                    <td style="padding:10px 8px;">${clienteTxt}</td>
                    <td style="padding:10px 8px;">${proyectoTxt}</td>
                    <td style="padding:10px 8px;text-align:right;">${fmtMoney(r.monto, r.moneda)}</td>
                    <td style="padding:10px 8px;text-align:center;">${fmtFecha(r.fecha_limite)}</td>
                    <td style="padding:10px 8px;text-align:center;">${badgeEstado(r.estado)}</td>
                    <td style="padding:10px 8px;text-align:center;">
                        <i class="fas fa-eye"      style="color:#083CAE;margin:0 3px;" onclick="verDetalle(${r.id})"></i>
                        <i class="fas fa-edit"     style="color:#ffc107;margin:0 3px;" onclick="editarCotizacion(${r.id})"></i>
                        <i class="fas fa-file-pdf" style="color:#dc3545;margin:0 3px;" onclick="descargarPdf(${r.id})"></i>
                    </td>
                </tr>`;
            }).join('');
        }

        const total = rows.reduce((s, r) => s + Number(r.monto || 0), 0);
        $('totales').textContent = `Mostrando ${rows.length} cotizaciones · Total: ${fmtMoney(total)}`;
    }

    // ---------- modal ver ----------
    window.verDetalle = async (id) => {
        $('modalTitulo').textContent = 'Detalle de cotización';
        $('modalContenido').innerHTML = 'Cargando...';
        $('modalDetalle').style.display = 'flex';

        try {
            const res = await fetch(URL_SHOW(id), { headers: {'Accept':'application/json'} });
            if (!res.ok) throw new Error('HTTP ' + res.status);
            const json = await res.json();
            if (!json.success && !json.data) throw new Error(json.message || 'Sin datos');

            const d = json.data ?? json;

            const folio      = d.folio ?? d.no_licitacion ?? d.id;
            const cliente    = resolverTexto(d.cliente, d.cliente_nombre, d.nombre_cliente);
            const rfc        = d.cliente_rfc ?? d.rfc ?? '—';
            const proyecto   = renderProyecto(d.proyecto, d.proyecto_nombre, d.nombre_proyecto);
            const responsable= resolverTexto(d.responsable, d.responsable_nombre, d.nombre_responsable);
            const fecha      = fmtFecha(d.fecha ?? d.fecha_publicacion);
            const vigencia   = fmtFecha(d.fecha_limite ?? d.fecha_cierre);
            const estado     = d.estado ?? '—';
            const monto      = d.monto ?? d.monto_estimado ?? 0;
            const moneda     = d.moneda ?? 'MXN';
            const descripcion= d.descripcion ?? '';
            const observaciones = d.observaciones ?? '';

            $('modalTitulo').textContent = `Cotización ${folio}`;
            $('modalContenido').innerHTML = `
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:15px;">
                    <div><strong>Cliente:</strong> ${cliente}</div>
                    <div><strong>RFC:</strong> ${rfc}</div>
                    <div><strong>Proyecto:</strong> ${proyecto}</div>
                    <div><strong>Responsable:</strong> ${responsable}</div>
                    <div><strong>Fecha publicación:</strong> ${fecha}</div>
                    <div><strong>Vigencia:</strong> ${vigencia}</div>
                    <div><strong>Estado:</strong> ${badgeEstado(estado)}</div>
                    <div><strong>Monto:</strong> ${fmtMoney(monto, moneda)}</div>
                </div>
                ${descripcion ? `<div style="margin-top:15px;"><strong>Descripción:</strong><p style="margin-top:5px;">${descripcion}</p></div>` : ''}
                ${observaciones ? `<div style="margin-top:15px;"><strong>Observaciones:</strong><p style="margin-top:5px;">${observaciones}</p></div>` : ''}
                <div style="margin-top:20px;display:flex;gap:10px;">
                    <a href="${URL_PDF(id)}" target="_blank" style="padding:8px 14px;background:#dc3545;color:#fff;border-radius:4px;text-decoration:none;">
                        <i class="fas fa-file-pdf"></i> Descargar PDF
                    </a>
                    <button onclick="editarCotizacion(${id})" style="padding:8px 14px;background:#ffc107;color:#856404;border:none;border-radius:4px;cursor:pointer;">
                        <i class="fas fa-edit"></i> Editar
                    </button>
                </div>`;
        } catch (e) {
            $('modalContenido').innerHTML = `<p style="color:#dc3545;">Error: ${e.message}</p>`;
        }
    };

    // ---------- modal editar ----------
    window.editarCotizacion = async (id) => {
        $('modalTitulo').textContent = 'Editar cotización';
        $('modalContenido').innerHTML = 'Cargando...';
        $('modalDetalle').style.display = 'flex';

        try {
            const res = await fetch(URL_EDIT(id), { headers: {'Accept':'application/json'} });
            if (!res.ok) throw new Error('HTTP ' + res.status);
            const json = await res.json();
            if (!json.success) throw new Error(json.message || 'Sin datos');

            const d = json.data;
            const folio     = d.no_licitacion ?? d.folio ?? d.id;
            const nombre    = d.nombre ?? '';
            const desc      = d.descripcion ?? '';
            const obs       = d.observaciones ?? '';
            const fechaPub  = fmtFecha(d.fecha_publicacion ?? d.fecha);
            const fechaCie  = fmtFecha(d.fecha_cierre ?? d.fecha_limite);
            const monto     = d.monto_estimado ?? d.monto ?? 0;
            const moneda    = d.moneda ?? 'MXN';
            const estado    = d.estado ?? '';
            const proyectoId= d.proyecto_id ?? '';

            // Opciones de proyecto
            let proyectosOptions = '<option value="">— Sin proyecto —</option>';
            try {
                const rp = await fetch(URL_PROYECTOS, { headers: {'Accept':'application/json'} });
                const lp = await rp.json();
                (lp.data ?? lp ?? []).forEach(p => {
                    const sel = Number(p.id) === Number(proyectoId) ? 'selected' : '';
                    proyectosOptions += `<option value="${p.id}" ${sel}>${p.codigo ? p.codigo + ' · ' : ''}${p.nombre}</option>`;
                });
            } catch (e) {}

            // ---- Select de estado: SOLO los 5 valores del CHECK constraint ----
            const estados = [
                { value: 'En Proceso',    label: 'En Proceso' },
                { value: 'Por Vencer',    label: 'Por Vencer' },
                { value: 'Adjudicada',    label: 'Adjudicada' },
                { value: 'No Adjudicada', label: 'No Adjudicada' },
                { value: 'Vencida',       label: 'Vencida' },
            ];
            const estadoSel = String(estado).trim().toLowerCase();
            const estadosOptions = estados.map(e => {
                const sel = e.value.toLowerCase() === estadoSel ? 'selected' : '';
                return `<option value="${e.value}" ${sel}>${e.label}</option>`;
            }).join('');

            $('modalTitulo').textContent = `Editar Cotización ${folio}`;
            $('modalContenido').innerHTML = `
                <form id="formEditarLicitacion" style="display:grid;gap:12px;">
                    <div>
                        <label style="font-size:13px;color:#6c757d;">No. Licitación</label>
                        <input type="text" value="${folio}" disabled style="width:100%;padding:8px;border:1px solid #ced4da;border-radius:4px;background:#f8f9fa;">
                    </div>
                    <div>
                        <label style="font-size:13px;color:#6c757d;">Nombre *</label>
                        <input type="text" name="nombre" value="${nombre}" required style="width:100%;padding:8px;border:1px solid #ced4da;border-radius:4px;">
                    </div>
                    <div>
                        <label style="font-size:13px;color:#6c757d;">Proyecto</label>
                        <select name="proyecto_id" style="width:100%;padding:8px;border:1px solid #ced4da;border-radius:4px;">
                            ${proyectosOptions}
                        </select>
                    </div>
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                        <div>
                            <label style="font-size:13px;color:#6c757d;">Fecha publicación</label>
                            <input type="date" name="fecha_publicacion" value="${fechaPub}" style="width:100%;padding:8px;border:1px solid #ced4da;border-radius:4px;">
                        </div>
                        <div>
                            <label style="font-size:13px;color:#6c757d;">Fecha cierre</label>
                            <input type="date" name="fecha_cierre" value="${fechaCie}" style="width:100%;padding:8px;border:1px solid #ced4da;border-radius:4px;">
                        </div>
                    </div>
                    <div style="display:grid;grid-template-columns:2fr 1fr;gap:12px;">
                        <div>
                            <label style="font-size:13px;color:#6c757d;">Monto estimado</label>
                            <input type="number" step="0.01" name="monto_estimado" value="${monto}" style="width:100%;padding:8px;border:1px solid #ced4da;border-radius:4px;">
                        </div>
                        <div>
                            <label style="font-size:13px;color:#6c757d;">Moneda</label>
                            <select name="moneda" style="width:100%;padding:8px;border:1px solid #ced4da;border-radius:4px;">
                                <option value="MXN" ${moneda==='MXN'?'selected':''}>MXN</option>
                                <option value="USD" ${moneda==='USD'?'selected':''}>USD</option>
                                <option value="EUR" ${moneda==='EUR'?'selected':''}>EUR</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label style="font-size:13px;color:#6c757d;">Estado</label>
                        <select name="estado" style="width:100%;padding:8px;border:1px solid #ced4da;border-radius:4px;">
                            ${estadosOptions}
                        </select>
                    </div>
                    <div>
                        <label style="font-size:13px;color:#6c757d;">Descripción</label>
                        <textarea name="descripcion" rows="2" style="width:100%;padding:8px;border:1px solid #ced4da;border-radius:4px;">${desc}</textarea>
                    </div>
                    <div>
                        <label style="font-size:13px;color:#6c757d;">Observaciones</label>
                        <textarea name="observaciones" rows="2" style="width:100%;padding:8px;border:1px solid #ced4da;border-radius:4px;">${obs}</textarea>
                    </div>
                    <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:10px;">
                        <button type="button" onclick="cerrarModal()" style="padding:8px 14px;background:#fff;border:1px solid #ced4da;border-radius:4px;cursor:pointer;">Cancelar</button>
                        <button type="submit" style="padding:8px 14px;background:#083CAE;color:#fff;border:none;border-radius:4px;cursor:pointer;">Guardar cambios</button>
                    </div>
                </form>`;

            document.getElementById('formEditarLicitacion').addEventListener('submit', async (ev) => {
                ev.preventDefault();
                const fd = new FormData(ev.target);
                const payload = Object.fromEntries(fd.entries());

                // Normalizar vacíos
                if (payload.proyecto_id === '') payload.proyecto_id = null;
                if (payload.monto_estimado === '') payload.monto_estimado = 0;
                if (payload.fecha_publicacion === '') payload.fecha_publicacion = null;
                if (payload.fecha_cierre === '') payload.fecha_cierre = null;

                try {
                    const putRes = await fetch(`/proyectos/licitaciones/${id}`, {
                        method: 'PUT',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': CSRF,
                        },
                        body: JSON.stringify(payload),
                    });

                    const putJson = await putRes.json().catch(() => ({}));

                    if (!putRes.ok || putJson.success === false) {
                        let msg = putJson.message || 'No se pudo actualizar';
                        if (putJson.errors && typeof putJson.errors === 'object') {
                            const detalle = Object.entries(putJson.errors)
                                .map(([campo, msgs]) => `• ${campo}: ${Array.isArray(msgs) ? msgs.join(', ') : msgs}`)
                                .join('\n');
                            if (detalle) msg += '\n\n' + detalle;
                        }
                        throw new Error(msg);
                    }

                    cerrarModal();
                    cargarDatos();

                    // Toast de éxito
                    const notif = document.createElement('div');
                    notif.textContent = '✅ Cotización actualizada';
                    notif.style.cssText = 'position:fixed;bottom:20px;right:20px;background:#28a745;color:#fff;padding:12px 20px;border-radius:6px;z-index:99999;font-size:14px;box-shadow:0 4px 12px rgba(0,0,0,.2);';
                    document.body.appendChild(notif);
                    setTimeout(() => notif.remove(), 2500);

                } catch (err) {
                    alert('Error al guardar:\n' + err.message);
                }
            });

        } catch (e) {
            $('modalContenido').innerHTML = `<p style="color:#dc3545;">Error: ${e.message}</p>`;
        }
    };

    window.descargarPdf = (id) => window.open(URL_PDF(id), '_blank');
    window.cerrarModal = () => { $('modalDetalle').style.display = 'none'; };

    // ---------- eventos ----------
    ['selectorEstado','selectorProyecto','fechaInicio','fechaFin']
        .forEach(id => $(id).addEventListener('change', cargarDatos));

    let t;
    $('buscador').addEventListener('input', () => {
        clearTimeout(t);
        t = setTimeout(cargarDatos, 350);
    });

    // Botón Excel: descarga directa sin navegar
    $('btnExcel').addEventListener('click', () => {
        const params = new URLSearchParams();
        Object.entries(filtros()).forEach(([k, v]) => { if (v) params.append(k, v); });
        const a = document.createElement('a');
        a.href = `/proyectos/licitaciones/exportar?${params.toString()}`;
        a.download = '';
        document.body.appendChild(a);
        a.click();
        a.remove();
    });

    $('btnReporte').addEventListener('click', () => window.print());

    // ---------- init ----------
    document.addEventListener('DOMContentLoaded', async () => {
        await cargarCombos();
        await cargarDatos();
    });
})();
</script>
@endsection