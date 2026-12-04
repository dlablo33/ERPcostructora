@extends('layouts.navigation')

@section('content')
<div class="min-h-screen bg-gray-50 text-gray-800">
    <section class="content container-fluid py-3">
        <div class="semaforo card mt-2">
            <div class="semaforo card-header" style="background-color: #f4f6f9; border-bottom: 2px solid #083CAE; padding: 15px 20px;">
                <h2 style="color: #083CAE; font-weight: bold; margin: 0; font-size: 24px; text-align: center;">
                    Diario General
                </h2>
            </div>

            <div class="card-body p-4">
                @php
                    // Los datos vienen de DiarioGeneralController@index (fechas, proyecto, cuenta bancaria y búsqueda).
                    $movimientos = $movimientos ?? collect();
                    $proyectos = $proyectos ?? collect();
                    $cuentasBancarias = $cuentasBancarias ?? collect();
                    $fechaInicio = $fechaInicio ?? date('Y-01-01');
                    $fechaFin = $fechaFin ?? date('Y-m-t');
                    $totalPolizas = $movimientos->unique('poliza')->count();
                    $totalCargos = $movimientos->sum('cargo');
                    $totalAbonos = $movimientos->sum('abono');
                @endphp

                <!-- 4 CUADROS ESTADÍSTICOS -->
                <div style="display: flex; flex-wrap: wrap; gap: 15px; margin-bottom: 20px; justify-content: center;">
                    <div style="flex: 0 1 calc(25% - 15px); min-width: 150px;">
                        <div class="custom-card" style="border: 2px solid #083CAE; border-radius: 10px; padding: 12px 20px; background-color: white; box-shadow: 0 2px 4px rgba(0,0,0,0.05); text-align: center;">
                            <div style="color: #6c757d; font-size: 14px; font-weight: 600;">Total Pólizas</div>
                            <div style="color: #000000; font-size: 36px; font-weight: bold;">{{ $totalPolizas }}</div>
                        </div>
                    </div>
                    <div style="flex: 0 1 calc(25% - 15px); min-width: 150px;">
                        <div class="custom-card" style="border: 2px solid #083CAE; border-radius: 10px; padding: 12px 20px; background-color: white; box-shadow: 0 2px 4px rgba(0,0,0,0.05); text-align: center;">
                            <div style="color: #6c757d; font-size: 14px; font-weight: 600;">Total Movimientos</div>
                            <div style="color: #000000; font-size: 36px; font-weight: bold;">{{ $movimientos->count() }}</div>
                        </div>
                    </div>
                    <div style="flex: 0 1 calc(25% - 15px); min-width: 150px;">
                        <div class="custom-card" style="border: 2px solid #083CAE; border-radius: 10px; padding: 12px 20px; background-color: white; box-shadow: 0 2px 4px rgba(0,0,0,0.05); text-align: center;">
                            <div style="color: #6c757d; font-size: 14px; font-weight: 600;">Total Cargos</div>
                            <div style="color: #000000; font-size: 28px; font-weight: bold;">${{ number_format($totalCargos, 2) }}</div>
                        </div>
                    </div>
                    <div style="flex: 0 1 calc(25% - 15px); min-width: 150px;">
                        <div class="custom-card" style="border: 2px solid #083CAE; border-radius: 10px; padding: 12px 20px; background-color: white; box-shadow: 0 2px 4px rgba(0,0,0,0.05); text-align: center;">
                            <div style="color: #6c757d; font-size: 14px; font-weight: 600;">Total Abonos</div>
                            <div style="color: #000000; font-size: 28px; font-weight: bold;">${{ number_format($totalAbonos, 2) }}</div>
                        </div>
                    </div>
                </div>

                <!-- FILTROS -->
                <form method="GET" action="{{ route('conta.diario') }}" id="filtrosForm">
                    <div style="display: flex; justify-content: space-between; align-items: center; gap: 10px; margin-bottom: 15px; flex-wrap: wrap;">
                        <div style="display: flex; align-items: center; gap: 8px;" id="grupoAgrupacion">
                            <i class="fas fa-layer-group" style="color: #2378e1; font-size: 14px; cursor: pointer;"></i>
                            <span id="textoAgrupar" style="color: #6c757d; font-size: 12px; font-style: italic;">arrastra una columna para agrupar</span>
                            <div id="grupoColumnas" style="display: flex; gap: 5px; flex-wrap: wrap;"></div>
                        </div>
                        
                        <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                            <input type="date" name="fecha_inicio" value="{{ request('fecha_inicio', $fechaInicio) }}" style="padding: 6px 10px; border: 1px solid #ced4da; border-radius: 4px; width: 140px;">
                            <input type="date" name="fecha_fin" value="{{ request('fecha_fin', $fechaFin) }}" style="padding: 6px 10px; border: 1px solid #ced4da; border-radius: 4px; width: 140px;">
                            
                            <select name="proyecto_id" style="padding: 6px 10px; border: 1px solid #083CAE; border-radius: 4px; min-width: 180px;">
                                <option value="">Todos los proyectos</option>
                                @foreach($proyectos as $proyecto)
                                    <option value="{{ $proyecto->id }}" {{ request('proyecto_id') == $proyecto->id ? 'selected' : '' }}>
                                        {{ $proyecto->codigo }} - {{ $proyecto->nombre }}
                                    </option>
                                @endforeach
                            </select>
                            
                            <select name="cuenta_bancaria_id" style="padding: 6px 10px; border: 1px solid #083CAE; border-radius: 4px; min-width: 200px;">
                                <option value="">Todas las cuentas bancarias</option>
                                @foreach($cuentasBancarias as $cuenta)
                                    <option value="{{ $cuenta->id }}" {{ request('cuenta_bancaria_id') == $cuenta->id ? 'selected' : '' }}>
                                        {{ $cuenta->nombre_display }}
                                    </option>
                                @endforeach
                            </select>
                            
                            <button type="submit" style="background: #083CAE; border: none; border-radius: 4px; padding: 6px 16px; color: white; cursor: pointer;">
                                <i class="fas fa-search"></i> Aplicar
                            </button>
                            
                            <a href="{{ route('conta.diario') }}" style="background: #6c757d; border-radius: 4px; padding: 6px 16px; color: white; text-decoration: none;">
                                <i class="fas fa-undo"></i> Limpiar
                            </a>
                            
                            <a href="{{ route('conta.diario.exportar', request()->all()) }}" style="background: white; border: 1px solid #083CAE; border-radius: 4px; padding: 6px 12px; color: #083CAE; text-decoration: none;">
                                <i class="fas fa-file-excel"></i> Excel
                            </a>
                            
                            <div style="position: relative;">
                                <i class="fas fa-search" style="position: absolute; left: 10px; top: 50%; transform: translateY(-50%); color: #083CAE;"></i>
                                <input type="text" name="search" placeholder="Buscar..." value="{{ request('search') }}" style="padding: 8px 8px 8px 35px; border: 1px solid #083CAE; border-radius: 4px; width: 200px;">
                            </div>
                        </div>
                    </div>
                </form>

                <!-- TABLA -->
                <div class="table-responsive" style="margin-top: 20px; border: 1px solid #dee2e6; border-radius: 8px; max-height: 600px; overflow-y: auto;">
                    <table class="table table-bordered" id="tablaDiario" style="width: 100%; font-size: 12px; margin-bottom: 0;">
                        <thead style="position: sticky; top: 0; background: #2378e1; z-index: 20;">
                            <tr>
                                <th style="background:#2378e1;color:white;">Fecha</th>
                                <th style="background:#2378e1;color:white;">Póliza</th>
                                <th style="background:#2378e1;color:white;">Cuenta</th>
                                <th style="background:#2378e1;color:white;">Nombre Cuenta</th>
                                <th style="background:#2378e1;color:white;">Concepto</th>
                                <th style="background:#2378e1;color:white;text-align:right;">Cargo</th>
                                <th style="background:#2378e1;color:white;text-align:right;">Abono</th>
                                <th style="background:#2378e1;color:white;">Tipo</th>
                                <th style="background:#2378e1;color:white;">Proyecto</th>
                                <th style="background:#2378e1;color:white;position:sticky;right:0;">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($movimientos as $mov)
                            <tr data-mov='@json($mov)'>
                                <td>{{ $mov->fecha_formateada }}</td>
                                <td>{{ $mov->poliza }}</td>
                                <td>{{ $mov->cuenta }}</td>
                                <td>{{ $mov->nombre_cuenta }}</td>
                                <td>{{ $mov->concepto }}</td>
                                <td style="text-align:right;">{{ $mov->cargo > 0 ? '$'.number_format($mov->cargo, 2) : '-' }}</td>
                                <td style="text-align:right;">{{ $mov->abono > 0 ? '$'.number_format($mov->abono, 2) : '-' }}</td>
                                <td><span class="badge {{ $mov->badge_class }}">{{ $mov->tipo }}</span></td>
                                <td>{{ $mov->proyecto_nombre ?? '-' }}</td>
                                <td style="background:white;position:sticky;right:0;">
                                    <div style="display:flex; gap:8px; justify-content:center;">
                                        <i class="fas fa-eye" data-accion="ver" style="cursor:pointer;color:#083CAE;" title="Ver detalle"></i>
                                        <i class="fas fa-edit" data-accion="editar" style="cursor:pointer;color:#083CAE;" title="Editar póliza"></i>
                                        <i class="fas fa-trash-alt" data-accion="eliminar" style="cursor:pointer;color:#dc3545;" title="Eliminar póliza"></i>
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="10" style="text-align:center; padding:40px;">
                                    <i class="fas fa-book" style="font-size:48px; color:#ced4da;"></i>
                                    <h3 style="color:#6c757d;">Sin datos</h3>
                                    <p style="color:#adb5bd;">No hay movimientos en el diario general para mostrar</p>
                                    <p style="color:#dc3545; font-size:12px;">
                                        <i class="fas fa-info-circle"></i> 
                                        No hay movimientos registrados. 
                                    </p>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                        @if($movimientos->count() > 0)
                        <tfoot style="position:sticky;bottom:0;background:#e9ecef;">
                            <tr>
                                <td colspan="5"><strong>Totales</strong></td>
                                <td style="text-align:right;"><strong>${{ number_format($totalCargos, 2) }}</strong></td>
                                <td style="text-align:right;"><strong>${{ number_format($totalAbonos, 2) }}</strong></td>
                                <td colspan="3"></td>
                            </tr>
                        </tfoot>
                        @endif
                    </table>
                </div>
            </div>
        </div>
    </section>
</div>

<style>
    .custom-card { transition: transform 0.2s; }
    .custom-card:hover { transform: translateY(-3px); box-shadow: 0 8px 16px rgba(8,60,174,0.15); }
    .badge { padding: 4px 8px; border-radius: 3px; font-size: 11px; display: inline-block; }
    .badge-ingreso { background: #28a745; color: white; }
    .badge-egreso { background: #dc3545; color: white; }
    .badge-diario { background: #17a2b8; color: white; }
    .table td { white-space: nowrap; padding: 8px 4px; }
    .table th { white-space: nowrap; padding: 10px 4px; }
</style>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('filtrosForm');
    const filtros = document.querySelectorAll('#filtrosForm select, #filtrosForm input[type="date"]');
    
    // Los filtros se aplican con "Aplicar" (o Enter en el buscador). Antes la página se recargaba con
    // cada cambio, incluso a medio escribir una fecha, y se perdía lo que el usuario estaba capturando.
    const btnAplicar = form.querySelector('button[type="submit"]');
    filtros.forEach(el => el.addEventListener('change', () => {
        btnAplicar.style.boxShadow = '0 0 0 3px rgba(255, 193, 7, .8)';
        btnAplicar.title = 'Hay cambios sin aplicar';
    }));
});
</script>
<script src="{{ asset('js/erp-detail-modal.js') }}?v={{ filemtime(public_path('js/erp-detail-modal.js')) }}"></script>
<script>
// Acciones por movimiento. Cada renglón es un movimiento de una póliza contable:
// Ver muestra el movimiento y la póliza completa; Editar y Eliminar operan sobre la póliza
// (eliminar un solo movimiento la dejaría desbalanceada).
(function () {
    const dinero = (n) => '$' + Number(n || 0).toLocaleString('es-MX', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const esc = (t) => { const d = document.createElement('div'); d.textContent = t ?? ''; return d.innerHTML; };

    async function ver(mov) {
        ErpDetalle.cargando('Detalle del Movimiento', 'fa-book');
        let poliza = null, movimientos = [];
        try {
            const r = await fetch(`/conta/poliza/${mov.poliza_contable_id}`, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' });
            const d = await r.json();
            if (d.success) { poliza = d.poliza; movimientos = d.movimientos || []; }
        } catch (e) { console.error(e); }
        const filas = movimientos.map(m => `<tr><td>${esc(m.cuenta_codigo || '')} ${esc(m.cuenta_nombre || '')}</td><td>${esc(m.descripcion || '')}</td>
            <td style="text-align:right">${m.debe > 0 ? dinero(m.debe) : '-'}</td><td style="text-align:right">${m.haber > 0 ? dinero(m.haber) : '-'}</td></tr>`).join('');
        ErpDetalle.abrir({
            titulo: 'Detalle del Movimiento',
            icono: 'fa-book',
            campos: [
                { label: 'Póliza', valor: mov.poliza },
                { label: 'Fecha', valor: mov.fecha_formateada },
                { label: 'Cuenta', valor: `${mov.cuenta} - ${mov.nombre_cuenta}` },
                { label: 'Proyecto', valor: mov.proyecto_nombre },
                { label: 'Cargo', valor: mov.cargo > 0 ? dinero(mov.cargo) : '-', destacado: mov.cargo > 0 },
                { label: 'Abono', valor: mov.abono > 0 ? dinero(mov.abono) : '-', destacado: mov.abono > 0 },
                { label: 'Tipo', html: `<span class="badge ${esc(mov.badge_class)}">${esc(mov.tipo)}</span>` },
                { label: 'Tipo de póliza', valor: mov.tipo_poliza },
                { label: 'Concepto del movimiento', valor: mov.concepto, completo: true },
                { label: 'Descripción de la póliza', valor: poliza?.descripcion ?? mov.poliza_concepto, completo: true },
            ],
            secciones: movimientos.length ? [{ titulo: `Movimientos de la póliza ${mov.poliza}`, html:
                `<table><thead><tr><th>Cuenta</th><th>Descripción</th><th style="text-align:right">Cargo</th><th style="text-align:right">Abono</th></tr></thead><tbody>${filas}</tbody></table>` }] : [],
            acciones: [{ texto: 'Editar póliza', icono: 'fa-edit', color: '#083CAE', onClick: () => editar(mov) }],
        });
    }

    function editar(mov) {
        window.location.href = `/conta/poliza?editar=${encodeURIComponent(mov.poliza_contable_id)}`;
    }

    async function eliminar(mov) {
        if (!confirm(`Este movimiento pertenece a la póliza ${mov.poliza}.\nSe eliminará la póliza completa con todos sus movimientos. ¿Continuar?`)) return;
        try {
            const r = await fetch(`/conta/poliza/${mov.poliza_contable_id}`, {
                method: 'DELETE', credentials: 'same-origin',
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
            });
            const d = await r.json().catch(() => ({}));
            if (r.ok && d.success) { alert(d.message || 'Póliza eliminada'); location.reload(); }
            else alert('Error: ' + (d.message || 'No se pudo eliminar la póliza'));
        } catch (e) { alert('Error al eliminar: ' + e.message); }
    }

    document.getElementById('tablaDiario').addEventListener('click', (e) => {
        const icono = e.target.closest('[data-accion]');
        const tr = icono?.closest('tr[data-mov]');
        if (!tr) return;
        const mov = JSON.parse(tr.dataset.mov);
        ({ ver, editar, eliminar })[icono.dataset.accion]?.(mov);
    });
})();
</script>
<script src="{{ asset('js/erp-table-grouping.js') }}?v={{ filemtime(public_path('js/erp-table-grouping.js')) }}"></script>
<script>
    ErpTableGrouping.attach({ table: '#tablaDiario', chips: '#grupoColumnas', dropTarget: '#grupoAgrupacion', hint: '#textoAgrupar' });
</script>
@endsection