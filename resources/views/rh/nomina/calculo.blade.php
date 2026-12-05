@extends('layouts.navigation')

@section('content')
<div class="min-h-screen bg-gray-50 text-gray-800">
    <section class="content container-fluid py-3">
        <!-- Cálculo de Nómina -->
        <div class="semaforo card mt-2">
            <div class="semaforo card-header" style="background-color: #f4f6f9; border-bottom: 2px solid #083CAE; padding: 15px 20px;">
                <h2 style="color: #083CAE; font-weight: bold; margin: 0; font-size: 24px; text-align: center;">
                    <i class="fas fa-calculator" style="margin-right: 10px;"></i>
                    Cálculo de Nómina
                </h2>
            </div>

            <div class="card-body p-4">
               
                <!-- KPIs - Indicadores de nómina -->
                <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 15px; margin-bottom: 25px; width: 100%;">
                    <div style="border: 2px solid #083CAE; border-radius: 4px; padding: 12px 0; background-color: #2378e1; width: 100%; text-align: center;">
                        <div style="font-size: 14px; font-weight: 500; color: white; margin-bottom: 3px;">Total Nóminas</div>
                        <div style="font-size: 32px; font-weight: bold; line-height: 1.2; color: white;" id="totalNominas">{{ $totalNominas ?? 0 }}</div>
                    </div>
                    <div style="border: 2px solid #083CAE; border-radius: 4px; padding: 12px 0; background-color: #28a745; width: 100%; text-align: center;">
                        <div style="font-size: 14px; font-weight: 500; color: white; margin-bottom: 3px;">Total Pagado</div>
                        <div style="font-size: 32px; font-weight: bold; line-height: 1.2; color: white;" id="totalPagado">${{ number_format($totalPagado ?? 0, 2) }}</div>
                    </div>
                    <div style="border: 2px solid #083CAE; border-radius: 4px; padding: 12px 0; background-color: #ffc107; width: 100%; text-align: center;">
                        <div style="font-size: 14px; font-weight: 500; color: #212529; margin-bottom: 3px;">Pendientes</div>
                        <div style="font-size: 32px; font-weight: bold; line-height: 1.2; color: #212529;" id="pendientes">{{ $totalPendiente ?? 0 }}</div>
                    </div>
                    <div style="border: 2px solid #083CAE; border-radius: 4px; padding: 12px 0; background-color: #17a2b8; width: 100%; text-align: center;">
                        <div style="font-size: 14px; font-weight: 500; color: white; margin-bottom: 3px;">Período Actual</div>
                        <div style="font-size: 14px; font-weight: bold; line-height: 1.2; color: white;" id="periodoActual">{{ \Carbon\Carbon::now()->format('d/m/Y') }}</div>
                    </div>
                </div>

                <!-- Barra de herramientas -->
                <div style="display: flex; justify-content: space-between; align-items: center; gap: 10px; margin-bottom: 15px; flex-wrap: wrap;">
                    <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;" id="grupoAgrupacion">
                        <i class="fas fa-layer-group" style="color: #083CAE; font-size: 14px; cursor: pointer;" title="Arrastrar columnas para agrupar"></i>
                        <span style="color: #6c757d; font-size: 12px; font-style: italic;" id="textoAgrupar">arrastra una columna aquí para agrupar</span>
                        <div id="grupoColumnas" style="display: flex; gap: 5px; flex-wrap: wrap;"></div>
                    </div>
                    
                    <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                        <div>
                            <select id="periodoTipo" style="padding: 8px 12px; border: 1px solid #083CAE; border-radius: 4px; font-size: 13px; background-color: white; color: #083CAE;">
                                <option value="quincenal" {{ ($periodoTipo ?? 'quincenal') == 'quincenal' ? 'selected' : '' }}>Quincenal</option>
                                <option value="semanal" {{ ($periodoTipo ?? 'quincenal') == 'semanal' ? 'selected' : '' }}>Semanal</option>
                                <option value="mensual" {{ ($periodoTipo ?? 'quincenal') == 'mensual' ? 'selected' : '' }}>Mensual</option>
                            </select>
                        </div>
                        
                        <div>
                            <button id="btnCalcular" 
                                    style="background-color: #083CAE; border: none; border-radius: 4px; padding: 8px 15px; cursor: pointer; font-size: 13px; display: flex; align-items: center; gap: 5px; color: white;">
                                <i class="fas fa-calculator"></i> Calcular Nómina
                            </button>
                        </div>

                        <div>
                            <button id="btnTimbrarNominas" onclick="timbrarPendientes()" title="Timbra ante el SAT las nóminas calculadas de esta página"
                                    style="background-color: #198754; border: none; border-radius: 4px; padding: 8px 15px; cursor: pointer; font-size: 13px; display: flex; align-items: center; gap: 5px; color: white;">
                                <i class="fas fa-stamp"></i> <span class="hide-mobile">Timbrar</span>
                            </button>
                        </div>

                        <div>
                            <button id="btnExcel" 
                                    style="background-color: white; border: 1px solid #083CAE; border-radius: 4px; padding: 8px 12px; cursor: pointer; font-size: 13px; display: flex; align-items: center; gap: 5px; color: #083CAE;">
                                <i class="fas fa-file-excel"></i>
                                <span class="hide-mobile">Excel</span>
                            </button>
                        </div>

                        <div style="position: relative;">
                            <button id="btnColumnas" 
                                    style="background-color: white; border: 1px solid #083CAE; border-radius: 4px; padding: 8px 12px; cursor: pointer; font-size: 13px; display: flex; align-items: center; gap: 5px; color: #083CAE;">
                                <i class="fas fa-columns"></i>
                                <span class="hide-mobile">Columnas</span>
                            </button>
                            
                            <div id="columnSelector" style="display: none; position: absolute; right: 0; top: 40px; background-color: white; border: 1px solid #dee2e6; border-radius: 4px; box-shadow: 0 4px 15px rgba(0,0,0,0.15); z-index: 9999; min-width: 280px; max-height: 350px; overflow-y: auto;">
                                <div style="padding: 10px; border-bottom: 1px solid #dee2e6; background-color: #f8f9fa; display: flex; justify-content: space-between;">
                                    <strong style="color: #083CAE; font-size: 13px;">Seleccionar Columnas</strong>
                                    <button onclick="cerrarColumnSelector()" style="border: none; background: none; cursor: pointer; font-size: 16px;">✕</button>
                                </div>
                                <div id="columnasLista" style="padding: 10px;"></div>
                            </div>
                        </div>

                        <div style="position: relative; min-width: 220px;">
                            <i class="fas fa-search" style="position: absolute; left: 10px; top: 50%; transform: translateY(-50%); color: #083CAE; font-size: 12px;"></i>
                            <input type="text" id="buscador" placeholder="Buscar por folio, empleado..." value="{{ $search ?? '' }}" style="width: 100%; padding: 8px 8px 8px 30px; border: 1px solid #083CAE; border-radius: 4px; font-size: 13px;">
                        </div>
                    </div>
                </div>

                <!-- Tabla de Cálculo de Nómina -->
                <div class="table-container" style="border: 1px solid #dee2e6; border-radius: 4px; overflow-x: auto; background-color: white; width: 100%;">
                    <table class="table" id="tablaCalculoNomina" style="width: 100%; border-collapse: collapse; font-size: 12px; min-width: 1200px;">
                        <thead style="background-color: #083CAE;">
                            <tr>
                                <th style="padding: 12px 8px; border: 1px solid #dee2e6; background-color: #083CAE; color: white; text-align: center; min-width: 80px;" draggable="true" data-columna="folio">Folio</th>
                                <th style="padding: 12px 8px; border: 1px solid #dee2e6; background-color: #083CAE; color: white; text-align: center; min-width: 150px;" draggable="true" data-columna="empleado">Empleado</th>
                                <th style="padding: 12px 8px; border: 1px solid #dee2e6; background-color: #083CAE; color: white; text-align: center; min-width: 100px;" draggable="true" data-columna="periodicidad">Periodicidad</th>
                                <th style="padding: 12px 8px; border: 1px solid #dee2e6; background-color: #083CAE; color: white; text-align: center; min-width: 100px;" draggable="true" data-columna="periodo_inicio">Inicio</th>
                                <th style="padding: 12px 8px; border: 1px solid #dee2e6; background-color: #083CAE; color: white; text-align: center; min-width: 100px;" draggable="true" data-columna="periodo_fin">Fin</th>
                                <th style="padding: 12px 8px; border: 1px solid #dee2e6; background-color: #083CAE; color: white; text-align: center; min-width: 60px;" draggable="true" data-columna="dias">Días</th>
                                <th style="padding: 12px 8px; border: 1px solid #dee2e6; background-color: #083CAE; color: white; text-align: center; min-width: 100px;" draggable="true" data-columna="sueldo_base">Sueldo</th>
                                <th style="padding: 12px 8px; border: 1px solid #dee2e6; background-color: #083CAE; color: white; text-align: center; min-width: 100px;" draggable="true" data-columna="total">Neto</th>
                                <th style="padding: 12px 8px; border: 1px solid #dee2e6; background-color: #083CAE; color: white; text-align: center; min-width: 100px;" draggable="true" data-columna="estatus">Estatus</th>
                                <th style="padding: 12px 8px; border: 1px solid #dee2e6; background-color: #083CAE; color: white; text-align: center; min-width: 180px; position: sticky; right: 0; z-index: 35;">Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="tablaBody">
                            @if(isset($nominas) && $nominas->count() > 0)
                                @foreach($nominas as $nomina)
                                <tr data-id="{{ $nomina->id }}" data-empleado-id="{{ $nomina->empleado_id }}"
                                    data-timbrable="{{ $nomina->estatus_cfdi !== 'Timbrada' && $nomina->estatus !== 'Cancelada' ? 1 : 0 }}">
                                    <td style="padding: 10px 8px; border: 1px solid #dee2e6; text-align: center;"><strong>{{ $nomina->folio }}</strong></td>
                                    <td style="padding: 10px 8px; border: 1px solid #dee2e6; text-align: left;">
                                        <div>
                                            <strong>{{ $nomina->empleado_nombre }}</strong>
                                            <br>
                                            <small style="color: #6c757d; font-size: 10px;">{{ $nomina->puesto ?? 'Sin puesto' }}</small>
                                        </div>
                                    </td>
                                    <td style="padding: 10px 8px; border: 1px solid #dee2e6; text-align: center;">
                                        <span class="badge-periodo {{ $nomina->periodo_tipo }}">{{ ucfirst($nomina->periodo_tipo) }}</span>
                                    </td>
                                    <td style="padding: 10px 8px; border: 1px solid #dee2e6; text-align: center;">{{ \Carbon\Carbon::parse($nomina->periodo_inicio)->format('d/m/Y') }}</td>
                                    <td style="padding: 10px 8px; border: 1px solid #dee2e6; text-align: center;">{{ \Carbon\Carbon::parse($nomina->periodo_fin)->format('d/m/Y') }}</td>
                                    <td style="padding: 10px 8px; border: 1px solid #dee2e6; text-align: center;">{{ $nomina->dias_trabajados }}/{{ $nomina->periodo_tipo == 'semanal' ? 7 : ($nomina->periodo_tipo == 'mensual' ? 30 : 15) }}</td>
                                    <td style="padding: 10px 8px; border: 1px solid #dee2e6; text-align: right;">${{ number_format($nomina->sueldo_base ?? 0, 2) }}</td>
                                    <td style="padding: 10px 8px; border: 1px solid #dee2e6; text-align: right; font-weight: bold; color: #083CAE;">${{ number_format($nomina->neto_pagar, 2) }}</td>
                                    <td style="padding: 10px 8px; border: 1px solid #dee2e6; text-align: center;">
                                        @php
                                            $estatusClass = '';
                                            $estatusText = '';
                                            switch($nomina->estatus) {
                                                case 'Pagada':
                                                    $estatusClass = 'badge-pagada';
                                                    $estatusText = 'Pagada';
                                                    break;
                                                case 'Calculada':
                                                    $estatusClass = 'badge-calculada';
                                                    $estatusText = 'Calculada';
                                                    break;
                                                case 'Cancelada':
                                                    $estatusClass = 'badge-cancelada';
                                                    $estatusText = 'Cancelada';
                                                    break;
                                                default:
                                                    $estatusClass = 'badge-pendiente';
                                                    $estatusText = 'Pendiente';
                                            }
                                        @endphp
                                        <span class="{{ $estatusClass }}">{{ $estatusText }}</span>
                                        @if($nomina->estatus_cfdi === 'Timbrada')
                                            <div style="margin-top: 4px;"><span title="UUID {{ $nomina->uuid }}" style="background:#d1e7dd; color:#0f5132; padding:2px 8px; border-radius:3px; font-size:11px;"><i class="fas fa-stamp"></i> Timbrada</span></div>
                                        @elseif($nomina->estatus_cfdi === 'Cancelada')
                                            <div style="margin-top: 4px;"><span title="UUID {{ $nomina->uuid }}" style="background:#f8d7da; color:#842029; padding:2px 8px; border-radius:3px; font-size:11px;">CFDI cancelado</span></div>
                                        @endif
                                    </td>
                                    <td style="padding: 10px 8px; border: 1px solid #dee2e6; position: sticky; right: 0; background-color: white; text-align: center; z-index: 30;">
                                        <div style="display: flex; justify-content: center; gap: 5px; flex-wrap: wrap;">
                                            <i class="fas fa-eye" style="color: #083CAE; cursor: pointer; padding: 4px;" onclick="verDetalle({{ $nomina->id }})" title="Ver detalle"></i>
                                            <i class="fas fa-edit" style="color: #083CAE; cursor: pointer; padding: 4px;" onclick="editarEstatus({{ $nomina->id }})" title="Cambiar estatus"></i>
                                            <i class="fas fa-print" style="color: #083CAE; cursor: pointer; padding: 4px;" onclick="imprimirRecibo({{ $nomina->id }})" title="Imprimir recibo"></i>
                                            <i class="fas fa-file-pdf" style="color: #dc3545; cursor: pointer; padding: 4px;" onclick="generarPDF({{ $nomina->id }})" title="Generar PDF"></i>
                                            @if($nomina->estatus_cfdi === 'Timbrada')
                                                <i class="fas fa-file-code" style="color: #198754; cursor: pointer; padding: 4px;" onclick="window.open('/rh/{{ $nomina->id }}/xml', '_blank')" title="Descargar XML timbrado"></i>
                                                <i class="fas fa-ban" style="color: #dc3545; cursor: pointer; padding: 4px;" onclick="cancelarCfdiNomina({{ $nomina->id }})" title="Cancelar recibo ante el SAT"></i>
                                            @else
                                                @if($nomina->estatus != 'Cancelada')
                                                    <i class="fas fa-stamp" style="color: #198754; cursor: pointer; padding: 4px;" onclick="timbrarNominas([{{ $nomina->id }}])" title="Timbrar recibo de nómina"></i>
                                                @endif
                                                @if($nomina->estatus != 'Pagada' && $nomina->estatus != 'Cancelada')
                                                    <i class="fas fa-sync" style="color: #ffc107; cursor: pointer; padding: 4px;" onclick="recalcularNomina({{ $nomina->id }})" title="Recalcular"></i>
                                                    <i class="fas fa-trash-alt" style="color: #dc3545; cursor: pointer; padding: 4px;" onclick="cancelarNomina({{ $nomina->id }})" title="Cancelar"></i>
                                                @endif
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                                @endforeach
                            @else
                                <tr>
                                    <td colspan="10" style="text-align: center; padding: 40px;">
                                        <i class="fas fa-calculator" style="font-size: 48px; color: #dee2e6; margin-bottom: 15px; display: block;"></i>
                                        No hay cálculos de nómina registrados
                                        <br>
                                        <small style="color: #6c757d;">Presiona "Calcular Nómina" para generar</small>
                                    </td>
                                </tr>
                            @endif
                        </tbody>
                        <tfoot style="background-color: #e9ecef; font-weight: bold;">
                            <tr>
                                <td colspan="7" style="padding: 12px 8px; border: 1px solid #dee2e6; text-align: right;">Total General:</td>
                                <td style="padding: 12px 8px; border: 1px solid #dee2e6; text-align: right; background-color: #e9ecef;" id="totalSuma">${{ number_format(isset($nominas) ? $nominas->sum('neto_pagar') : 0, 2) }}</td>
                                <td colspan="2" style="padding: 12px 8px; border: 1px solid #dee2e6; position: sticky; right: 0; background-color: #e9ecef;"></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                
                <!-- Paginación -->
                @if(isset($nominas) && $nominas && method_exists($nominas, 'lastPage') && $nominas->lastPage() > 1)
                <div id="paginacionContainer" style="margin-top: 20px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
                    <div style="font-size: 12px; color: #6c757d;">
                        Mostrando {{ $nominas->firstItem() }} a {{ $nominas->lastItem() }} de {{ $nominas->total() }} registros
                    </div>
                    <div>
                        {{ $nominas->appends(['search' => $search ?? '', 'periodo_tipo' => $periodoTipo ?? 'quincenal'])->links() }}
                    </div>
                </div>
                @endif
            </div>
        </div>
    </section>
</div>

<!-- ============================================== -->
<!-- MODAL PARA CALCULAR NÓMINA -->
<!-- ============================================== -->
<div id="modalCalculoNomina" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.5); z-index: 100000; align-items: center; justify-content: center;">
    <div style="background-color: white; border-radius: 8px; width: 95%; max-width: 700px; max-height: 90vh; overflow-y: auto; position: relative; animation: slideIn 0.3s ease;">
        <div style="background: #083CAE; padding: 15px 20px; border-radius: 8px 8px 0 0; display: flex; justify-content: space-between; align-items: center;">
            <h3 style="color: white; margin: 0; font-size: 18px;">
                <i class="fas fa-calculator" style="margin-right: 10px;"></i>
                Calcular Nómina
            </h3>
            <button onclick="cerrarModalCalculoNomina()" style="background: none; border: none; color: white; font-size: 24px; cursor: pointer;">✕</button>
        </div>
        
        <div style="padding: 20px;">
            <div style="background: #fff3cd; padding: 10px; margin-bottom: 15px; border: 1px solid #ffeaa7; border-radius: 4px; font-size: 12px;">
                <strong>🔍 Debug Modal:</strong>
                <span id="debugEmpleadosModal">
                    @if(isset($empleados) && $empleados->count() > 0)
                        ✅ {{ $empleados->count() }} empleados activos cargados
                    @else
                        ❌ No hay empleados activos disponibles
                    @endif
                </span>
            </div>

            <div style="margin-bottom: 20px;">
                <label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 5px;">Tipo de Período *</label>
                <div style="display: flex; gap: 15px;">
                    <label style="display: flex; align-items: center; gap: 5px; cursor: pointer;">
                        <input type="radio" name="periodo_tipo_modal" value="quincenal" checked onchange="actualizarFechasPeriodo()"> 
                        Quincenal
                    </label>
                    <label style="display: flex; align-items: center; gap: 5px; cursor: pointer;">
                        <input type="radio" name="periodo_tipo_modal" value="semanal" onchange="actualizarFechasPeriodo()"> 
                        Semanal
                    </label>
                    <label style="display: flex; align-items: center; gap: 5px; cursor: pointer;">
                        <input type="radio" name="periodo_tipo_modal" value="mensual" onchange="actualizarFechasPeriodo()"> 
                        Mensual
                    </label>
                </div>
            </div>
            
            <div style="margin-bottom: 20px;">
                <label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 5px;">Fecha de Referencia</label>
                <input type="date" id="fechaReferencia" value="{{ date('Y-m-d') }}" style="width: 100%; padding: 8px; border: 1px solid #ced4da; border-radius: 4px;" onchange="actualizarFechasPeriodo()">
            </div>
            
            <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 15px; margin-bottom: 20px;">
                <div>
                    <label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 5px;">Fecha Inicio *</label>
                    <input type="date" id="periodoInicio" style="width: 100%; padding: 8px; border: 1px solid #ced4da; border-radius: 4px; background-color: #e9ecef;" readonly>
                </div>
                <div>
                    <label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 5px;">Fecha Fin *</label>
                    <input type="date" id="periodoFin" style="width: 100%; padding: 8px; border: 1px solid #ced4da; border-radius: 4px; background-color: #e9ecef;" readonly>
                </div>
            </div>
            
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 20px; align-items: end;">
                <div>
                    <label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 5px;">Fecha de pago</label>
                    <input type="date" id="fechaPagoNomina" style="width: 100%; padding: 8px; border: 1px solid #ced4da; border-radius: 4px;">
                    <small style="color: #6c757d; font-size: 11px;">Si se deja vacía se usa el fin del periodo.</small>
                </div>
                <label style="display: flex; align-items: center; gap: 8px; font-size: 13px; cursor: pointer; padding-bottom: 18px;">
                    <input type="checkbox" id="descontarFaltas" checked> Descontar faltas de las listas de asistencia
                </label>
            </div>

            <div style="margin-bottom: 20px;">
                <label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 5px;">
                    Seleccionar Empleados 
                    <span style="color: #6c757d; font-size: 12px;" id="contadorEmpleadosTotal">({{ isset($empleados) ? $empleados->count() : 0 }} disponibles)</span>
                </label>
                <div style="border: 1px solid #ced4da; border-radius: 4px; max-height: 280px; overflow-y: auto;">
                    <div style="padding: 10px; background-color: #f8f9fa; border-bottom: 1px solid #dee2e6; position: sticky; top: 0; z-index: 10;">
                        <label style="display: flex; align-items: center; gap: 8px; cursor: pointer;">
                            <input type="checkbox" id="seleccionarTodos" onchange="toggleSeleccionarTodos()"> 
                            <strong>Seleccionar todos</strong>
                            <span style="margin-left: 10px; color: #6c757d; font-size: 12px;" id="contadorEmpleadosSeleccionados">(0 seleccionados)</span>
                        </label>
                    </div>
                    <div id="listaEmpleados">
                        @if(isset($empleados) && $empleados->count() > 0)
                            @foreach($empleados as $emp)
                            <div style="padding: 8px 12px; border-bottom: 1px solid #eee; display: flex; align-items: center; transition: background-color 0.2s;" 
                                 onmouseover="this.style.backgroundColor='#f0f4ff'" 
                                 onmouseout="this.style.backgroundColor='transparent'">
                                <input type="checkbox" class="empleado-checkbox" 
                                       value="{{ $emp->plantilla_id ?? $emp->id }}" 
                                       style="margin-right: 10px; width: 16px; height: 16px; cursor: pointer;">
                                <label style="flex: 1; cursor: pointer; font-size: 13px;">
                                    <strong>{{ $emp->nombre_completo ?? $emp->nombre . ' ' . $emp->apellido_paterno }}</strong>
                                    <span style="color: #6c757d; margin-left: 8px;">
                                        <i class="fas fa-briefcase" style="font-size: 11px;"></i> 
                                        {{ $emp->puesto_nombre ?? ($emp->puesto ? $emp->puesto->nombre : 'Sin puesto') }}
                                    </span>
                                    <span style="color: #6c757d; margin-left: 8px; font-size: 11px;">
                                        <i class="fas fa-dollar-sign" style="font-size: 11px;"></i> 
                                        ${{ number_format($emp->sueldo_diario ?? ($emp->sueldo ? $emp->sueldo/30 : 0), 2) }}
                                    </span>
                                </label>
                            </div>
                            @endforeach
                        @else
                            <div style="padding: 30px 20px; text-align: center; color: #6c757d;">
                                <i class="fas fa-users" style="font-size: 32px; margin-bottom: 10px; display: block; color: #dee2e6;"></i>
                                No hay empleados activos registrados
                                <br>
                                <small style="font-size: 12px;">Verifica que haya empleados en la tabla plantillas</small>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
            
            <div style="margin-bottom: 20px; padding: 10px; background-color: #f8f9fa; border-radius: 4px; border: 1px solid #dee2e6;">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <span style="font-size: 13px;">Empleados seleccionados:</span>
                    <span style="font-weight: bold; color: #083CAE; font-size: 18px;" id="contadorSeleccionados">0</span>
                </div>
            </div>
            
            <div style="display: flex; justify-content: flex-end; gap: 10px; border-top: 1px solid #dee2e6; padding-top: 15px;">
                <button onclick="cerrarModalCalculoNomina()" style="padding: 10px 25px; border: 1px solid #ced4da; border-radius: 4px; background: white; cursor: pointer; font-size: 14px;">
                    Cancelar
                </button>
                <button id="btnCalcularNomina" style="padding: 10px 25px; border: none; border-radius: 4px; background: #083CAE; color: white; cursor: pointer; font-size: 14px;">
                    <i class="fas fa-calculator"></i> Calcular
                </button>
            </div>
        </div>
    </div>
</div>

<!-- ============================================== -->
<!-- MODAL PARA CAMBIAR ESTATUS -->
<!-- ============================================== -->
<div id="modalCambiarEstatus" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.5); z-index: 100000; align-items: center; justify-content: center;">
    <div style="background-color: white; border-radius: 8px; width: 95%; max-width: 400px; animation: slideIn 0.3s ease;">
        <div style="background: #083CAE; padding: 15px 20px; border-radius: 8px 8px 0 0; display: flex; justify-content: space-between; align-items: center;">
            <h3 style="color: white; margin: 0; font-size: 18px;">
                <i class="fas fa-edit" style="margin-right: 10px;"></i>
                Cambiar Estatus
            </h3>
            <button onclick="cerrarModalEstatus()" style="background: none; border: none; color: white; font-size: 24px; cursor: pointer;">✕</button>
        </div>
        <div style="padding: 20px;">
            <input type="hidden" id="estatusNominaId">
            <div style="margin-bottom: 15px;">
                <label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 5px;">Estatus</label>
                <select id="nuevoEstatus" style="width:100%; padding: 10px; border: 1px solid #ced4da; border-radius: 4px; font-size: 13px;">
                    <option value="Pendiente">Pendiente</option>
                    <option value="Calculada">Calculada</option>
                    <option value="Pagada">Pagada</option>
                    <option value="Cancelada">Cancelada</option>
                </select>
            </div>
            <div style="margin-bottom: 15px; display: none;" id="fechaPagoDiv">
                <label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 5px;">Fecha de Pago</label>
                <input type="date" id="fechaPago" style="width:100%; padding: 10px; border: 1px solid #ced4da; border-radius: 4px;">
            </div>
            <div style="display: flex; justify-content: flex-end; gap: 10px; border-top: 1px solid #dee2e6; padding-top: 15px;">
                <button onclick="cerrarModalEstatus()" style="padding: 10px 25px; background: white; border: 1px solid #ced4da; border-radius: 4px; cursor: pointer; font-size: 14px;">
                    Cancelar
                </button>
                <button onclick="guardarEstatus()" style="padding: 10px 25px; background: #083CAE; color: white; border: none; border-radius: 4px; cursor: pointer; font-size: 14px;">
                    <i class="fas fa-save"></i> Guardar
                </button>
            </div>
        </div>
    </div>
</div>

<!-- ============================================== -->
<!-- MODAL DE CONFIRMACIÓN -->
<!-- ============================================== -->
<div id="modalConfirmacion" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.5); z-index: 100000; align-items: center; justify-content: center;">
    <div style="background-color: white; border-radius: 8px; width: 95%; max-width: 400px; animation: slideIn 0.3s ease;">
        <div style="background: #dc3545; padding: 15px 20px; border-radius: 8px 8px 0 0; display: flex; justify-content: space-between; align-items: center;">
            <h3 style="color: white; margin: 0; font-size: 18px;">
                <i class="fas fa-exclamation-triangle" style="margin-right: 10px;"></i>
                Confirmar
            </h3>
            <button onclick="cerrarModalConfirmacion()" style="background: none; border: none; color: white; font-size: 24px; cursor: pointer;">✕</button>
        </div>
        <div style="padding: 20px;">
            <p id="mensajeConfirmacion" style="font-size: 14px; margin-bottom: 20px;">¿Estás seguro de realizar esta acción?</p>
            <input type="hidden" id="confirmacionId">
            <input type="hidden" id="confirmacionAccion">
            <div style="display: flex; justify-content: flex-end; gap: 10px; border-top: 1px solid #dee2e6; padding-top: 15px;">
                <button onclick="cerrarModalConfirmacion()" style="padding: 10px 25px; background: white; border: 1px solid #ced4da; border-radius: 4px; cursor: pointer; font-size: 14px;">
                    Cancelar
                </button>
                <button onclick="ejecutarConfirmacion()" style="padding: 10px 25px; background: #dc3545; color: white; border: none; border-radius: 4px; cursor: pointer; font-size: 14px;">
                    <i class="fas fa-check"></i> Confirmar
                </button>
            </div>
        </div>
    </div>
</div>

<!-- ============================================== -->
<!-- ✅ MODAL PARA VER DETALLE DE NÓMINA -->
<!-- ============================================== -->
<div id="modalDetalleNomina" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.5); z-index: 100001; align-items: center; justify-content: center;">
    <div style="background-color: white; border-radius: 8px; width: 95%; max-width: 800px; max-height: 90vh; overflow-y: auto; position: relative; animation: slideIn 0.3s ease;">
        <div style="background: #083CAE; padding: 15px 20px; border-radius: 8px 8px 0 0; display: flex; justify-content: space-between; align-items: center; position: sticky; top: 0; z-index: 10;">
            <h3 style="color: white; margin: 0; font-size: 18px;">
                <i class="fas fa-file-invoice-dollar" style="margin-right: 10px;"></i>
                Detalle de Nómina: <span id="detalleFolio">-</span>
            </h3>
            <button onclick="cerrarModalDetalle()" style="background: none; border: none; color: white; font-size: 24px; cursor: pointer;">✕</button>
        </div>
        
        <div id="detalleContenido" style="padding: 20px;">
            <div style="text-align: center; padding: 40px;">
                <i class="fas fa-spinner fa-spin" style="font-size: 32px; color: #083CAE;"></i>
                <p style="margin-top: 15px; color: #6c757d;">Cargando detalle...</p>
            </div>
        </div>
        
        <div style="padding: 15px 20px; border-top: 1px solid #dee2e6; display: flex; justify-content: flex-end; gap: 10px; background: #f8f9fa; border-radius: 0 0 8px 8px;">
            <button onclick="cerrarModalDetalle()" style="padding: 10px 25px; border: 1px solid #ced4da; border-radius: 4px; background: white; cursor: pointer; font-size: 14px;">
                Cerrar
            </button>
            <button id="btnDetallePDF" onclick="descargarPDFDesdeDetalle()" style="padding: 10px 25px; border: none; border-radius: 4px; background: #dc3545; color: white; cursor: pointer; font-size: 14px;">
                <i class="fas fa-file-pdf"></i> PDF
            </button>
            <button id="btnDetallePrint" onclick="imprimirDesdeDetalle()" style="padding: 10px 25px; border: none; border-radius: 4px; background: #083CAE; color: white; cursor: pointer; font-size: 14px;">
                <i class="fas fa-print"></i> Imprimir
            </button>
        </div>
    </div>
</div>

<style>
    :root {
        --color-primary: #083CAE;
    }

    /* Estilos para badges */
    .badge-periodo { 
        padding: 4px 10px; 
        border-radius: 3px; 
        font-size: 11px; 
        display: inline-block; 
        font-weight: 600;
    }
    .badge-periodo.semanal { background-color: #17a2b8; color: white; }
    .badge-periodo.quincenal { background-color: #6c757d; color: white; }
    .badge-periodo.mensual { background-color: #6610f2; color: white; }
    
    .badge-pagada { background-color: #28a745; color: white; padding: 4px 10px; border-radius: 3px; font-size: 11px; display: inline-block; min-width: 70px; text-align: center; font-weight: 600; }
    .badge-calculada { background-color: #ffc107; color: #212529; padding: 4px 10px; border-radius: 3px; font-size: 11px; display: inline-block; min-width: 70px; text-align: center; font-weight: 600; }
    .badge-pendiente { background-color: #17a2b8; color: white; padding: 4px 10px; border-radius: 3px; font-size: 11px; display: inline-block; min-width: 70px; text-align: center; font-weight: 600; }
    .badge-cancelada { background-color: #dc3545; color: white; padding: 4px 10px; border-radius: 3px; font-size: 11px; display: inline-block; min-width: 70px; text-align: center; font-weight: 600; }
    
    /* Estilos de tabla */
    .table td:last-child i { 
        margin: 0 3px; 
        cursor: pointer; 
        transition: transform 0.2s;
        font-size: 14px;
    }
    .table td:last-child i:hover { transform: scale(1.3); }
    
    tbody tr:nth-child(even) { background-color: #f8f9fa; }
    tbody tr:hover { background-color: #e8f0fe; }
    .table-container { border: 1px solid #dee2e6; border-radius: 4px; overflow-x: auto; background-color: white; }
    
    .columna-agrupada { 
        display: inline-flex; 
        align-items: center; 
        padding: 4px 12px; 
        background-color: #e8f0fe; 
        border-radius: 4px; 
        color: #083CAE; 
        font-size: 11px; 
        border: 1px solid #083CAE; 
        margin-right: 5px; 
    }
    .columna-agrupada .remover { margin-left: 5px; cursor: pointer; font-weight: bold; }
    
    /* Fila de grupo */
    .fila-grupo {
        background-color: #e8f0fe !important;
        font-weight: bold;
    }
    .fila-grupo:hover {
        background-color: #d0e2ff !important;
    }
    
    .pagination { display: inline-flex; gap: 5px; list-style: none; padding: 0; margin: 0; }
    .pagination li { display: inline-block; }
    .pagination li a, .pagination li span { 
        padding: 6px 12px; 
        border: 1px solid #dee2e6; 
        border-radius: 4px; 
        font-size: 12px; 
        color: #083CAE; 
        text-decoration: none; 
        transition: all 0.2s;
    }
    .pagination li a:hover { background-color: #e8f0fe; }
    .pagination li.active span { background-color: #083CAE; border-color: #083CAE; color: white; }
    
    #modalCalculoNomina, #modalCambiarEstatus, #modalConfirmacion, #modalDetalleNomina { 
        display: none; 
        align-items: center; 
        justify-content: center; 
    }
    
    @keyframes slideIn {
        from { opacity: 0; transform: translateY(-50px) scale(0.9); }
        to { opacity: 1; transform: translateY(0) scale(1); }
    }
    
    .empleado-checkbox:checked + label { color: #083CAE; }
    
    #listaEmpleados::-webkit-scrollbar { width: 6px; }
    #listaEmpleados::-webkit-scrollbar-track { background: #f1f1f1; border-radius: 3px; }
    #listaEmpleados::-webkit-scrollbar-thumb { background: #c1c1c1; border-radius: 3px; }
    #listaEmpleados::-webkit-scrollbar-thumb:hover { background: #a8a8a8; }
    
    /* Tablas dentro del modal detalle */
    #detalleContenido table tr:hover { background-color: #f0f4ff !important; }
    
    @media (max-width: 768px) {
        .hide-mobile { display: none !important; }
        div[style*="grid-template-columns: repeat(4, 1fr)"] { grid-template-columns: repeat(2, 1fr) !important; }
        .table-container { max-height: 500px; }
        .table td { padding: 8px 4px; font-size: 11px; }
        #modalCalculoNomina { width: 100%; }
        .table td:last-child i { font-size: 12px; margin: 0 2px; }
        #detalleContenido div[style*="grid-template-columns: repeat(2, 1fr)"] { grid-template-columns: 1fr !important; }
    }
</style>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
<meta name="csrf-token" content="{{ csrf_token() }}">

<script>
    // ════════════════════════════════════════════════════════════════
    // VARIABLES GLOBALES
    // ════════════════════════════════════════════════════════════════
    let empleados = @json($empleados ?? []);
    let calculandoNomina = false;
    let actualizandoEstatus = false;
    let confirmacionCallback = null;
    let columnasAgrupadas = [];
    let columnasOcultas = [];
    let nominaActualDetalle = null;

    // ════════════════════════════════════════════════════════════════
    // INICIALIZACIÓN
    // ════════════════════════════════════════════════════════════════
    document.addEventListener('DOMContentLoaded', function() {
        console.log('🚀 DOM cargado - Cálculo de Nómina');
        console.log('📋 Empleados disponibles:', empleados ? empleados.length : 0);
        
        actualizarContadorSeleccionados();
        actualizarFechasPeriodo();

        document.querySelectorAll('.empleado-checkbox').forEach(cb => {
            cb.addEventListener('change', actualizarContadorSeleccionados);
        });

        inicializarDragDrop();

        document.getElementById('btnCalcular')?.addEventListener('click', abrirModalCalculoNomina);
        document.getElementById('btnCalcularNomina')?.addEventListener('click', calcularNomina);
        document.getElementById('btnExcel')?.addEventListener('click', exportarExcel);
        document.getElementById('btnColumnas')?.addEventListener('click', toggleColumnSelector);

        document.getElementById('buscador')?.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                const term = e.target.value;
                const url = new URL(window.location.href);
                if (term) url.searchParams.set('search', term);
                else url.searchParams.delete('search');
                url.searchParams.set('page', 1);
                window.location.href = url.toString();
            }
        });

        document.getElementById('periodoTipo')?.addEventListener('change', function(e) {
            const url = new URL(window.location.href);
            url.searchParams.set('periodo_tipo', e.target.value);
            url.searchParams.set('page', 1);
            window.location.href = url.toString();
        });

        // ESC para cerrar todos los modales
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                cerrarModalCalculoNomina();
                cerrarModalEstatus();
                cerrarModalConfirmacion();
                cerrarModalDetalle();
            }
        });

        // Click fuera de modales
        document.getElementById('modalCalculoNomina')?.addEventListener('click', function(e) {
            if (e.target === this) cerrarModalCalculoNomina();
        });
        document.getElementById('modalCambiarEstatus')?.addEventListener('click', function(e) {
            if (e.target === this) cerrarModalEstatus();
        });
        document.getElementById('modalConfirmacion')?.addEventListener('click', function(e) {
            if (e.target === this) cerrarModalConfirmacion();
        });
        document.getElementById('modalDetalleNomina')?.addEventListener('click', function(e) {
            if (e.target === this) cerrarModalDetalle();
        });

        document.addEventListener('click', function(e) {
            const btnColumnas = document.getElementById('btnColumnas');
            const columnSelector = document.getElementById('columnSelector');
            if (btnColumnas && columnSelector && 
                !e.target.closest('#btnColumnas') && 
                !e.target.closest('#columnSelector')) {
                columnSelector.style.display = 'none';
            }
        });
    });

    // ════════════════════════════════════════════════════════════════
    // MODAL DE CÁLCULO
    // ════════════════════════════════════════════════════════════════
    function actualizarContadorSeleccionados() {
        const checkboxes = document.querySelectorAll('.empleado-checkbox:checked');
        const contador = document.getElementById('contadorSeleccionados');
        const contadorEmpleadosSeleccionados = document.getElementById('contadorEmpleadosSeleccionados');
        if (contador) contador.textContent = checkboxes.length;
        if (contadorEmpleadosSeleccionados) contadorEmpleadosSeleccionados.textContent = `(${checkboxes.length} seleccionados)`;
    }

    function toggleSeleccionarTodos() {
        const todos = document.getElementById('seleccionarTodos').checked;
        document.querySelectorAll('.empleado-checkbox').forEach(cb => cb.checked = todos);
        actualizarContadorSeleccionados();
    }

    function actualizarFechasPeriodo() {
        const tipoRadio = document.querySelector('input[name="periodo_tipo_modal"]:checked');
        if (!tipoRadio) return;
        const tipo = tipoRadio.value;
        const fechaRef = document.getElementById('fechaReferencia').value;
        const fecha = new Date(fechaRef);
        let inicio, fin;
        
        if (tipo === 'semanal') {
            const dia = fecha.getDay();
            const diffLunes = dia === 0 ? 6 : dia - 1;
            inicio = new Date(fecha);
            inicio.setDate(fecha.getDate() - diffLunes);
            fin = new Date(inicio);
            fin.setDate(inicio.getDate() + 6);
        } else if (tipo === 'mensual') {
            inicio = new Date(fecha.getFullYear(), fecha.getMonth(), 1);
            fin = new Date(fecha.getFullYear(), fecha.getMonth() + 1, 0);
        } else {
            const dia = fecha.getDate();
            if (dia <= 15) {
                inicio = new Date(fecha.getFullYear(), fecha.getMonth(), 1);
                fin = new Date(fecha.getFullYear(), fecha.getMonth(), 15);
            } else {
                inicio = new Date(fecha.getFullYear(), fecha.getMonth(), 16);
                fin = new Date(fecha.getFullYear(), fecha.getMonth() + 1, 0);
            }
        }
        
        document.getElementById('periodoInicio').value = inicio.toISOString().split('T')[0];
        document.getElementById('periodoFin').value = fin.toISOString().split('T')[0];
    }

    function abrirModalCalculoNomina() {
        document.querySelectorAll('.empleado-checkbox').forEach(cb => cb.checked = false);
        document.getElementById('seleccionarTodos').checked = false;
        actualizarContadorSeleccionados();
        actualizarFechasPeriodo();
        
        document.getElementById('modalCalculoNomina').style.display = 'flex';
        document.body.style.overflow = 'hidden';
    }

    function cerrarModalCalculoNomina() {
        document.getElementById('modalCalculoNomina').style.display = 'none';
        document.body.style.overflow = 'auto';
    }

    async function calcularNomina() {
        if (calculandoNomina) {
            alert('⚠️ Ya se está procesando un cálculo. Por favor espera.');
            return;
        }
        
        const periodoTipo = document.querySelector('input[name="periodo_tipo_modal"]:checked').value;
        const periodoInicio = document.getElementById('periodoInicio').value;
        const periodoFin = document.getElementById('periodoFin').value;
        const empleadosSeleccionados = Array.from(document.querySelectorAll('.empleado-checkbox:checked')).map(cb => cb.value);
        
        if (!periodoInicio || !periodoFin) {
            alert('⚠️ Seleccione un período válido');
            return;
        }
        
        if (empleadosSeleccionados.length === 0) {
            alert('⚠️ Seleccione al menos un empleado');
            return;
        }
        
        calculandoNomina = true;
        const botonCalcular = document.getElementById('btnCalcularNomina');
        const textoOriginal = botonCalcular.innerHTML;
        
        try {
            botonCalcular.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Calculando...';
            botonCalcular.disabled = true;
            
            const response = await fetch('/rh/calcular', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    periodo_tipo: periodoTipo,
                    periodo_inicio: periodoInicio,
                    periodo_fin: periodoFin,
                    fecha_pago: document.getElementById('fechaPagoNomina')?.value || null,
                    descontar_faltas: document.getElementById('descontarFaltas')?.checked ?? true,
                    empleados: empleadosSeleccionados
                })
            });
            
            const contentType = response.headers.get('content-type');
            if (!contentType || !contentType.includes('application/json')) {
                const text = await response.text();
                console.error('❌ Respuesta no es JSON:', text.substring(0, 200));
                throw new Error('El servidor devolvió HTML. Verifica que la ruta /rh/calcular exista.');
            }
            
            const data = await response.json();
            
            const errores = (data.data && data.data.errores) || [];
            if (data.success) {
                alert('✅ Se calcularon ' + data.data.creadas + ' nómina(s).' + (data.data.duplicados ? ' Omitidas por existir: ' + data.data.duplicados + '.' : '')
                    + (errores.length ? '\n\nNo se calcularon:\n• ' + errores.join('\n• ') : ''));
                cerrarModalCalculoNomina();
                window.location.reload();
            } else {
                alert('❌ ' + (errores.length ? 'No se calcularon:\n• ' + errores.join('\n• ') : (data.message || 'Error al calcular nómina')));
            }
        } catch (error) {
            console.error('❌ Error:', error);
            alert('❌ Error al calcular nómina: ' + error.message);
        } finally {
            calculandoNomina = false;
            botonCalcular.innerHTML = textoOriginal;
            botonCalcular.disabled = false;
        }
    }

    // ════════════════════════════════════════════════════════════════
    // EXPORTAR EXCEL
    // ════════════════════════════════════════════════════════════════
    function exportarExcel() {
        try {
            const params = new URLSearchParams();
            const periodo = document.getElementById('periodoTipo')?.value;
            const search = document.getElementById('buscador')?.value;
            
            if (periodo) params.set('periodo_tipo', periodo);
            if (search) params.set('search', search);
            
            const url = '/rh/exportar?' + params.toString();
            console.log('📊 Descargando Excel desde:', url);
            window.location.href = url;
            
        } catch (error) {
            console.error('❌ Error al exportar:', error);
            alert('❌ Error al exportar Excel: ' + error.message);
        }
    }

    // ════════════════════════════════════════════════════════════════
    // SELECCIONAR COLUMNAS
    // ════════════════════════════════════════════════════════════════
    function toggleColumnSelector() {
        const selector = document.getElementById('columnSelector');
        if (!selector) return;
        
        selector.style.display = selector.style.display === 'none' ? 'block' : 'none';
        
        if (selector.style.display === 'block') {
            const columnas = [
                { key: 'folio', label: 'Folio' },
                { key: 'empleado', label: 'Empleado' },
                { key: 'periodicidad', label: 'Periodicidad' },
                { key: 'periodo_inicio', label: 'Inicio' },
                { key: 'periodo_fin', label: 'Fin' },
                { key: 'dias', label: 'Días' },
                { key: 'sueldo_base', label: 'Sueldo' },
                { key: 'total', label: 'Neto' },
                { key: 'estatus', label: 'Estatus' },
            ];
            const lista = document.getElementById('columnasLista');
            if (lista) {
                lista.innerHTML = columnas.map(col => `
                    <div style="padding: 5px 0; display: flex; align-items: center;">
                        <input type="checkbox" id="chk_${col.key}" data-columna="${col.key}" 
                               ${columnasOcultas.includes(col.key) ? '' : 'checked'}
                               style="margin-right: 8px; cursor: pointer;"
                               onchange="toggleColumna('${col.key}', this.checked)">
                        <label for="chk_${col.key}" style="font-size: 12px; cursor: pointer;">${col.label}</label>
                    </div>
                `).join('');
            }
        }
    }

    window.toggleColumna = function(columna, visible) {
        const th = document.querySelector(`#tablaCalculoNomina thead th[data-columna="${columna}"]`);
        if (!th) return;
        
        const colIndex = Array.from(th.parentElement.children).indexOf(th) + 1;
        
        th.style.display = visible ? '' : 'none';
        
        document.querySelectorAll(`#tablaCalculoNomina tbody tr`).forEach(tr => {
            const td = tr.querySelector(`td:nth-child(${colIndex})`);
            if (td) td.style.display = visible ? '' : 'none';
        });
        
        document.querySelectorAll(`#tablaCalculoNomina tfoot tr`).forEach(tr => {
            const td = tr.querySelector(`td:nth-child(${colIndex})`);
            if (td) td.style.display = visible ? '' : 'none';
        });
        
        if (visible) {
            columnasOcultas = columnasOcultas.filter(c => c !== columna);
        } else {
            if (!columnasOcultas.includes(columna)) columnasOcultas.push(columna);
        }
    };

    window.cerrarColumnSelector = function() {
        const selector = document.getElementById('columnSelector');
        if (selector) selector.style.display = 'none';
    };

    // ════════════════════════════════════════════════════════════════
    // ✅ VER DETALLE EN MODAL
    // ════════════════════════════════════════════════════════════════
    async function verDetalle(id) {
        console.log('👁️ Abriendo detalle de nómina:', id);
        
        const modal = document.getElementById('modalDetalleNomina');
        const contenido = document.getElementById('detalleContenido');
        const folioSpan = document.getElementById('detalleFolio');
        
        if (!modal || !contenido) {
            alert('❌ Error: modal de detalle no encontrado');
            return;
        }
        
        // Mostrar modal con spinner
        contenido.innerHTML = `
            <div style="text-align: center; padding: 40px;">
                <i class="fas fa-spinner fa-spin" style="font-size: 32px; color: #083CAE;"></i>
                <p style="margin-top: 15px; color: #6c757d;">Cargando detalle...</p>
            </div>
        `;
        folioSpan.textContent = '-';
        modal.style.display = 'flex';
        document.body.style.overflow = 'hidden';
        
        try {
            const response = await fetch(`/rh/nomina/${id}`, {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });
            
            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }
            
            const data = await response.json();
            
            if (!data.success) {
                throw new Error(data.message || 'Error al cargar nómina');
            }
            
            const n = data.data;
            nominaActualDetalle = n;
            folioSpan.textContent = n.folio;
            
            contenido.innerHTML = `
                <!-- Info del Empleado -->
                <div style="background: #f8f9fa; padding: 15px; border-radius: 6px; margin-bottom: 20px; border-left: 4px solid #083CAE;">
                    <h4 style="margin: 0 0 12px 0; color: #083CAE; font-size: 15px;">
                        <i class="fas fa-user"></i> Información del Empleado
                    </h4>
                    <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 10px; font-size: 13px;">
                        <div><strong>Empleado:</strong> ${n.empleado_nombre}</div>
                        <div><strong>Puesto:</strong> ${n.puesto}</div>
                        <div><strong>Período:</strong> ${n.periodo_tipo}</div>
                        <div><strong>Estatus:</strong> ${getBadgeEstatusHTML(n.estatus)}</div>
                        <div><strong>Inicio:</strong> ${n.periodo_inicio}</div>
                        <div><strong>Fin:</strong> ${n.periodo_fin}</div>
                        <div><strong>Días trabajados:</strong> ${n.dias_trabajados}</div>
                        <div><strong>Sueldo diario:</strong> $${n.sueldo_diario}</div>
                        ${n.fecha_pago ? `<div><strong>Fecha de pago:</strong> ${n.fecha_pago}</div>` : ''}
                    </div>
                </div>
                
                ${bloqueCfdiNomina(n)}
                ${n.detalle ? desgloseFiscal(n) : `
                <!-- Percepciones -->
                <div style="margin-bottom: 20px;">
                    <h4 style="color: #28a745; font-size: 15px; margin-bottom: 10px; padding-bottom: 5px; border-bottom: 2px solid #28a745;">
                        <i class="fas fa-plus-circle"></i> Percepciones
                    </h4>
                    <table style="width: 100%; border-collapse: collapse; font-size: 13px;">
                        <tr style="background: #f8f9fa;">
                            <td style="padding: 8px; border: 1px solid #dee2e6;">Sueldo Base</td>
                            <td style="padding: 8px; border: 1px solid #dee2e6; text-align: right;">$${n.sueldo_base}</td>
                        </tr>
                        <tr>
                            <td style="padding: 8px; border: 1px solid #dee2e6;">Bono Asistencia</td>
                            <td style="padding: 8px; border: 1px solid #dee2e6; text-align: right;">$${n.bono_asistencia}</td>
                        </tr>
                        <tr style="background: #f8f9fa;">
                            <td style="padding: 8px; border: 1px solid #dee2e6;">Bono Productividad</td>
                            <td style="padding: 8px; border: 1px solid #dee2e6; text-align: right;">$${n.bono_productividad}</td>
                        </tr>
                        <tr>
                            <td style="padding: 8px; border: 1px solid #dee2e6;">Bono Administrativo</td>
                            <td style="padding: 8px; border: 1px solid #dee2e6; text-align: right;">$${n.bono_administrativo}</td>
                        </tr>
                        <tr style="background: #d4edda; font-weight: bold;">
                            <td style="padding: 10px; border: 1px solid #dee2e6;">Total Percepciones</td>
                            <td style="padding: 10px; border: 1px solid #dee2e6; text-align: right; color: #28a745;">$${n.total_percepciones}</td>
                        </tr>
                    </table>
                </div>
                
                <!-- Deducciones -->
                <div style="margin-bottom: 20px;">
                    <h4 style="color: #dc3545; font-size: 15px; margin-bottom: 10px; padding-bottom: 5px; border-bottom: 2px solid #dc3545;">
                        <i class="fas fa-minus-circle"></i> Deducciones
                    </h4>
                    <table style="width: 100%; border-collapse: collapse; font-size: 13px;">
                        <tr style="background: #f8f9fa;">
                            <td style="padding: 8px; border: 1px solid #dee2e6;">ISR</td>
                            <td style="padding: 8px; border: 1px solid #dee2e6; text-align: right;">-$${n.isr}</td>
                        </tr>
                        <tr>
                            <td style="padding: 8px; border: 1px solid #dee2e6;">IMSS</td>
                            <td style="padding: 8px; border: 1px solid #dee2e6; text-align: right;">-$${n.imss}</td>
                        </tr>
                        <tr style="background: #f8f9fa;">
                            <td style="padding: 8px; border: 1px solid #dee2e6;">INFONAVIT</td>
                            <td style="padding: 8px; border: 1px solid #dee2e6; text-align: right;">-$${n.infonavit}</td>
                        </tr>
                        <tr>
                            <td style="padding: 8px; border: 1px solid #dee2e6;">Pensión Alimenticia</td>
                            <td style="padding: 8px; border: 1px solid #dee2e6; text-align: right;">-$${n.pension_alimenticia}</td>
                        </tr>
                        <tr style="background: #f8f9fa;">
                            <td style="padding: 8px; border: 1px solid #dee2e6;">FONACOT</td>
                            <td style="padding: 8px; border: 1px solid #dee2e6; text-align: right;">-$${n.fonacot}</td>
                        </tr>
                        <tr style="background: #f8d7da; font-weight: bold;">
                            <td style="padding: 10px; border: 1px solid #dee2e6;">Total Deducciones</td>
                            <td style="padding: 10px; border: 1px solid #dee2e6; text-align: right; color: #dc3545;">-$${n.total_deducciones}</td>
                        </tr>
                    </table>
                </div>
                
                `}
                <!-- Neto a Pagar -->
                <div style="background: linear-gradient(135deg, #083CAE 0%, #1e5fd8 100%); padding: 20px; border-radius: 6px; text-align: center; color: white;">
                    <div style="font-size: 14px; margin-bottom: 5px; opacity: 0.9;">NETO A PAGAR</div>
                    <div style="font-size: 32px; font-weight: bold;">$${n.neto_pagar}</div>
                </div>
            `;
            
        } catch (error) {
            console.error('❌ Error al cargar detalle:', error);
            contenido.innerHTML = `
                <div style="text-align: center; padding: 40px; color: #dc3545;">
                    <i class="fas fa-exclamation-triangle" style="font-size: 48px; margin-bottom: 15px;"></i>
                    <h4>Error al cargar el detalle</h4>
                    <p style="color: #6c757d;">${error.message}</p>
                    <button onclick="cerrarModalDetalle()" style="margin-top: 15px; padding: 10px 20px; border: none; border-radius: 4px; background: #083CAE; color: white; cursor: pointer;">
                        Cerrar
                    </button>
                </div>
            `;
        }
    }

    // ════════════════════════════════════════════════════════════════
    // CÁLCULO FISCAL Y TIMBRADO
    // ════════════════════════════════════════════════════════════════
    const fmtN = v => Number(v || 0).toLocaleString('es-MX', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const escN = v => String(v ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const celdaN = 'padding: 6px 8px; border: 1px solid #dee2e6;';

    function bloqueCfdiNomina(n) {
        if (n.estatus_cfdi === 'Timbrada') {
            return `<div style="background:#d1e7dd; border-left:4px solid #198754; padding:10px 14px; border-radius:6px; margin-bottom:16px; font-size:13px;">
                <i class="fas fa-stamp"></i> <strong>Recibo timbrado</strong> ${escN(n.fecha_timbrado || '')}<br><span style="font-family:monospace;">${escN(n.uuid)}</span></div>`;
        }
        if (n.faltantes_timbrado && n.faltantes_timbrado.length) {
            return `<div style="background:#fff3cd; border-left:4px solid #f59e0b; padding:10px 14px; border-radius:6px; margin-bottom:16px; font-size:13px;">
                <strong>Para timbrar falta:</strong><ul style="margin:6px 0 0 18px; padding:0;">${n.faltantes_timbrado.map(f => `<li>${escN(f)}</li>`).join('')}</ul></div>`;
        }
        return n.estatus_cfdi === 'Cancelada'
            ? `<div style="background:#f8d7da; border-left:4px solid #dc3545; padding:10px 14px; border-radius:6px; margin-bottom:16px; font-size:13px;">El recibo <span style="font-family:monospace;">${escN(n.uuid)}</span> fue cancelado ante el SAT. Puedes recalcular y timbrar de nuevo.</div>`
            : '';
    }

    function desgloseFiscal(n) {
        const d = n.detalle, t = d.totales, isr = d.isr, imss = d.imss, sal = d.salario, per = d.periodo;
        const filasP = d.percepciones.map(x => `<tr><td style="${celdaN}">${escN(x.tipo)}</td><td style="${celdaN}">${escN(x.concepto)}</td>
            <td style="${celdaN} text-align:right;">$${fmtN(x.gravado)}</td><td style="${celdaN} text-align:right;">$${fmtN(x.exento)}</td></tr>`).join('');
        const filasO = d.otros_pagos.map(x => `<tr><td style="${celdaN}">OP ${escN(x.tipo)}</td><td style="${celdaN}">${escN(x.concepto)}${x.subsidio_causado ? ` <small style="color:#6c757d;">(causado $${fmtN(x.subsidio_causado)}, se aplica contra el ISR)</small>` : ''}</td>
            <td style="${celdaN} text-align:right;" colspan="2">$${fmtN(x.importe)}</td></tr>`).join('');
        const filasD = d.deducciones.map(x => `<tr><td style="${celdaN}">${escN(x.tipo)}</td><td style="${celdaN}">${escN(x.concepto)}</td>
            <td style="${celdaN} text-align:right;">-$${fmtN(x.importe)}</td></tr>`).join('');
        const filasImss = Object.entries(imss.conceptos || {}).map(([k, v]) => `<tr><td style="${celdaN}">${escN(k)}</td><td style="${celdaN} text-align:right;">$${fmtN(v)}</td></tr>`).join('');
        return `
            <div style="display:grid; grid-template-columns: repeat(4, 1fr); gap:8px; font-size:12px; margin-bottom:16px;">
                <div style="background:#f8f9fa; padding:8px; border-radius:4px;"><div style="color:#6c757d;">Días pagados</div><strong>${per.dias_pagados} de ${per.dias_periodo}</strong>${per.faltas ? `<div style="color:#dc3545;">${per.faltas} falta(s)</div>` : ''}${per.vacaciones ? `<div>${per.vacaciones} día(s) de vacaciones</div>` : ''}</div>
                <div style="background:#f8f9fa; padding:8px; border-radius:4px;"><div style="color:#6c757d;">Salario diario</div><strong>$${fmtN(sal.diario)}</strong></div>
                <div style="background:#f8f9fa; padding:8px; border-radius:4px;"><div style="color:#6c757d;">SDI (factor ${sal.factor_integracion})</div><strong>$${fmtN(sal.sdi)}</strong></div>
                <div style="background:#f8f9fa; padding:8px; border-radius:4px;"><div style="color:#6c757d;">UMA ${d.parametros.anio}</div><strong>$${fmtN(d.parametros.uma)}</strong></div>
            </div>
            <div style="margin-bottom: 16px;">
                <h4 style="color:#28a745; font-size:15px; margin-bottom:8px; padding-bottom:5px; border-bottom:2px solid #28a745;"><i class="fas fa-plus-circle"></i> Percepciones</h4>
                <table style="width:100%; border-collapse:collapse; font-size:13px;">
                    <tr style="background:#f8f9fa;"><th style="${celdaN} width:60px;">SAT</th><th style="${celdaN}">Concepto</th><th style="${celdaN} text-align:right;">Gravado</th><th style="${celdaN} text-align:right;">Exento</th></tr>
                    ${filasP}${filasO}
                    <tr style="background:#d4edda; font-weight:bold;"><td style="${celdaN}" colspan="2">Total percepciones</td><td style="${celdaN} text-align:right;" colspan="2">$${fmtN(t.percepciones + t.otros_pagos)}</td></tr>
                </table>
            </div>
            <div style="margin-bottom: 16px;">
                <h4 style="color:#dc3545; font-size:15px; margin-bottom:8px; padding-bottom:5px; border-bottom:2px solid #dc3545;"><i class="fas fa-minus-circle"></i> Deducciones</h4>
                <table style="width:100%; border-collapse:collapse; font-size:13px;">
                    ${filasD || `<tr><td style="${celdaN} color:#6c757d;" colspan="3">Sin deducciones</td></tr>`}
                    <tr style="background:#f8d7da; font-weight:bold;"><td style="${celdaN}" colspan="2">Total deducciones</td><td style="${celdaN} text-align:right;">-$${fmtN(t.deducciones)}</td></tr>
                </table>
            </div>
            <details style="margin-bottom:16px; font-size:12px;">
                <summary style="cursor:pointer; color:#083CAE; font-weight:600;">Cómo se calculó el ISR y el IMSS</summary>
                <table style="width:100%; border-collapse:collapse; margin-top:8px;">
                    <tr><td style="${celdaN}">Base gravable del periodo</td><td style="${celdaN} text-align:right;">$${fmtN(isr.base)}</td></tr>
                    <tr><td style="${celdaN}">Límite inferior (tarifa art. 96 × ${d.parametros.factor_isr})</td><td style="${celdaN} text-align:right;">$${fmtN(isr.limite)}</td></tr>
                    <tr><td style="${celdaN}">Excedente × ${isr.tasa}% + cuota fija $${fmtN(isr.cuota)}</td><td style="${celdaN} text-align:right;">$${fmtN(isr.isr)}</td></tr>
                    <tr><td style="${celdaN}">Subsidio para el empleo (causado / aplicado)</td><td style="${celdaN} text-align:right;">$${fmtN(isr.subsidio_causado)} / $${fmtN(isr.subsidio_aplicado)}</td></tr>
                    <tr style="font-weight:bold;"><td style="${celdaN}">ISR retenido</td><td style="${celdaN} text-align:right;">$${fmtN(isr.retenido)}</td></tr>
                    <tr><td style="${celdaN}" colspan="2"><strong>IMSS cuota obrera</strong> — SBC $${fmtN(imss.sbc)} × ${imss.dias} días${imss.absorbe_patron ? ' (salario mínimo: la cuota la paga el patrón)' : ''}</td></tr>
                    ${filasImss}
                </table>
                ${(d.avisos || []).length ? `<div style="margin-top:8px; color:#92400e;">⚠️ ${d.avisos.map(escN).join('<br>⚠️ ')}</div>` : ''}
            </details>`;
    }

    async function timbrarNominas(ids) {
        if (!ids.length) { alert('No hay nóminas por timbrar en esta página'); return; }
        if (!confirm(`¿Timbrar ${ids.length} recibo(s) de nómina ante el SAT?`)) return;
        const btn = document.getElementById('btnTimbrarNominas');
        if (btn) { btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Timbrando…'; }
        try {
            const r = await fetch('/rh/timbrar', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
                body: JSON.stringify({ ids })
            });
            const data = await r.json().catch(() => ({ message: 'El servidor no respondió JSON (HTTP ' + r.status + ')' }));
            const errores = data.errores || [];
            alert((data.success ? '✅ ' : '❌ ') + ((data.timbradas || []).length + ' de ' + ids.length + ' timbrada(s).')
                + (errores.length ? '\n\nNo se timbraron:\n• ' + errores.join('\n• ') : '')
                + (!data.timbradas && data.message ? '\n' + data.message : ''));
            if ((data.timbradas || []).length) window.location.reload();
        } catch (e) {
            alert('❌ Error al timbrar: ' + e.message);
        } finally {
            if (btn) { btn.disabled = false; btn.innerHTML = '<i class="fas fa-stamp"></i> <span class="hide-mobile">Timbrar</span>'; }
        }
    }

    function timbrarPendientes() {
        const ids = Array.from(document.querySelectorAll('#tablaBody tr[data-timbrable="1"]')).map(tr => Number(tr.dataset.id));
        timbrarNominas(ids);
    }

    async function cancelarCfdiNomina(id) {
        const motivo = prompt('Motivo de cancelación ante el SAT:\n01 - Con errores con relación (se sustituye por otro recibo)\n02 - Con errores sin relación\n03 - No se llevó a cabo la operación\n04 - Operación nominativa en factura global', '02');
        if (!motivo) return;
        if (!/^0[1-4]$/.test(motivo.trim())) { alert('Motivo inválido'); return; }
        let folio = null;
        if (motivo.trim() === '01') {
            folio = prompt('UUID del recibo que sustituye a éste:');
            if (!folio) return;
        }
        try {
            const r = await fetch(`/rh/${id}/cancelar-cfdi`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
                body: JSON.stringify({ motivo: motivo.trim(), folio_sustitucion: folio })
            });
            const data = await r.json();
            alert((data.success ? '✅ ' : '❌ ') + data.message);
            if (data.success) window.location.reload();
        } catch (e) {
            alert('❌ Error al cancelar: ' + e.message);
        }
    }

    function getBadgeEstatusHTML(estatus) {
        const badges = {
            'Pagada': '<span style="background:#28a745; color:white; padding:3px 10px; border-radius:3px; font-size:12px;">Pagada</span>',
            'Calculada': '<span style="background:#ffc107; color:#212529; padding:3px 10px; border-radius:3px; font-size:12px;">Calculada</span>',
            'Pendiente': '<span style="background:#17a2b8; color:white; padding:3px 10px; border-radius:3px; font-size:12px;">Pendiente</span>',
            'Cancelada': '<span style="background:#dc3545; color:white; padding:3px 10px; border-radius:3px; font-size:12px;">Cancelada</span>',
        };
        return badges[estatus] || badges['Pendiente'];
    }

    function cerrarModalDetalle() {
        const modal = document.getElementById('modalDetalleNomina');
        if (modal) modal.style.display = 'none';
        document.body.style.overflow = 'auto';
        nominaActualDetalle = null;
    }

    function descargarPDFDesdeDetalle() {
        if (nominaActualDetalle) {
            window.open(`/rh/${nominaActualDetalle.id}/pdf`, '_blank');
        }
    }

    function imprimirDesdeDetalle() {
        if (nominaActualDetalle) {
            window.open(`/rh/${nominaActualDetalle.id}/print`, '_blank');
        }
    }

    // ════════════════════════════════════════════════════════════════
    // OTRAS ACCIONES
    // ════════════════════════════════════════════════════════════════
    function editarEstatus(id) {
        const nominaElement = document.querySelector(`tr[data-id="${id}"]`);
        if (nominaElement) {
            const estatusSpan = nominaElement.querySelector('td:nth-child(9) span');
            const estatusActual = estatusSpan ? estatusSpan.innerText : 'Pendiente';
            
            document.getElementById('estatusNominaId').value = id;
            document.getElementById('nuevoEstatus').value = estatusActual;
            document.getElementById('fechaPago').value = '';
            
            const fechaPagoDiv = document.getElementById('fechaPagoDiv');
            fechaPagoDiv.style.display = estatusActual === 'Pagada' ? 'block' : 'none';
            
            document.getElementById('modalCambiarEstatus').style.display = 'flex';
            document.body.style.overflow = 'hidden';
            
            document.getElementById('nuevoEstatus').onchange = function() {
                fechaPagoDiv.style.display = this.value === 'Pagada' ? 'block' : 'none';
            };
        }
    }

    async function guardarEstatus() {
        if (actualizandoEstatus) return;
        
        const id = document.getElementById('estatusNominaId').value;
        const estatus = document.getElementById('nuevoEstatus').value;
        const fechaPago = document.getElementById('fechaPago').value;
        
        actualizandoEstatus = true;
        
        try {
            const response = await fetch(`/rh/${id}/estatus`, {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ estatus, fecha_pago: fechaPago })
            });
            
            const data = await response.json();
            if (data.success) {
                alert('✅ Estatus actualizado correctamente');
                cerrarModalEstatus();
                window.location.reload();
            } else {
                alert('❌ Error: ' + (data.message || 'Error al actualizar estatus'));
            }
        } catch (error) {
            console.error('❌ Error:', error);
            alert('❌ Error al actualizar estatus');
        } finally {
            actualizandoEstatus = false;
        }
    }

    function imprimirRecibo(id) {
        console.log('🖨️ Imprimiendo recibo:', id);
        window.open(`/rh/${id}/print`, '_blank');
    }

    function generarPDF(id) {
        console.log('📄 Generando PDF:', id);
        window.open(`/rh/${id}/pdf`, '_blank');
    }

    function cancelarNomina(id) {
        mostrarConfirmacion(
            '¿Estás seguro de cancelar esta nómina?',
            'Esta acción no se puede deshacer.',
            function() { ejecutarCancelarNomina(id); }
        );
    }

    async function ejecutarCancelarNomina(id) {
        try {
            const response = await fetch(`/rh/${id}/cancelar`, {
                method: 'DELETE',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Accept': 'application/json'
                }
            });
            
            const data = await response.json();
            if (data.success) {
                alert('✅ Nómina cancelada correctamente');
                window.location.reload();
            } else {
                alert('❌ Error: ' + (data.message || 'Error al cancelar nómina'));
            }
        } catch (error) {
            console.error('❌ Error:', error);
            alert('❌ Error al cancelar nómina');
        }
    }

    function recalcularNomina(id) {
        mostrarConfirmacion(
            '¿Recalcular esta nómina?',
            'Se recalcularán todos los conceptos basados en los datos actuales.',
            function() { ejecutarRecalcularNomina(id); }
        );
    }

    async function ejecutarRecalcularNomina(id) {
        try {
            const response = await fetch(`/rh/${id}/recalcular`, {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Accept': 'application/json'
                }
            });
            
            const data = await response.json();
            if (data.success) {
                alert('✅ Nómina recalculada correctamente');
                window.location.reload();
            } else {
                alert('❌ Error: ' + (data.message || 'Error al recalcular'));
            }
        } catch (error) {
            console.error('❌ Error:', error);
            alert('❌ Error al recalcular nómina');
        }
    }

    function cerrarModalEstatus() {
        document.getElementById('modalCambiarEstatus').style.display = 'none';
        document.body.style.overflow = 'auto';
    }

    function mostrarConfirmacion(titulo, mensaje, callback) {
        document.getElementById('mensajeConfirmacion').innerHTML = `
            <strong>${titulo}</strong>
            <br>
            <span style="color: #6c757d; font-size: 13px;">${mensaje}</span>
        `;
        confirmacionCallback = callback;
        document.getElementById('modalConfirmacion').style.display = 'flex';
        document.body.style.overflow = 'hidden';
    }

    function cerrarModalConfirmacion() {
        document.getElementById('modalConfirmacion').style.display = 'none';
        document.body.style.overflow = 'auto';
        confirmacionCallback = null;
    }

    function ejecutarConfirmacion() {
        if (typeof confirmacionCallback === 'function') {
            confirmacionCallback();
        }
        cerrarModalConfirmacion();
    }

    // ════════════════════════════════════════════════════════════════
    // DRAG & DROP + AGRUPACIÓN
    // ════════════════════════════════════════════════════════════════
    function inicializarDragDrop() {
        document.addEventListener('dragstart', (e) => {
            if (e.target.tagName === 'TH' && e.target.draggable) {
                e.dataTransfer.setData('text/plain', e.target.dataset.columna);
                e.target.style.opacity = '0.5';
            }
        });

        document.addEventListener('dragend', (e) => {
            if (e.target.tagName === 'TH') e.target.style.opacity = '1';
        });
        
        const grupoAgrupacion = document.getElementById('grupoAgrupacion');
        if (grupoAgrupacion) {
            grupoAgrupacion.addEventListener('dragover', (e) => {
                e.preventDefault();
                grupoAgrupacion.style.backgroundColor = '#e8f0fe';
            });
            
            grupoAgrupacion.addEventListener('dragleave', () => {
                grupoAgrupacion.style.backgroundColor = '';
            });
            
            grupoAgrupacion.addEventListener('drop', (e) => {
                e.preventDefault();
                grupoAgrupacion.style.backgroundColor = '';
                
                const columna = e.dataTransfer.getData('text/plain');
                if (columna && !columnasAgrupadas.includes(columna)) {
                    columnasAgrupadas.push(columna);
                    actualizarGrupoColumnas();
                }
            });
        }
    }

    function actualizarGrupoColumnas() {
        const container = document.getElementById('grupoColumnas');
        const texto = document.getElementById('textoAgrupar');
        
        if (container) container.innerHTML = '';
        if (texto) texto.style.display = columnasAgrupadas.length === 0 ? 'inline' : 'none';
        
        if (container) {
            columnasAgrupadas.forEach(col => {
                const chip = document.createElement('span');
                chip.className = 'columna-agrupada';
                const nombreColumna = {
                    'folio': 'Folio',
                    'empleado': 'Empleado',
                    'periodicidad': 'Periodicidad',
                    'periodo_inicio': 'Inicio',
                    'periodo_fin': 'Fin',
                    'dias': 'Días',
                    'sueldo_base': 'Sueldo',
                    'total': 'Neto',
                    'estatus': 'Estatus'
                }[col] || col;
                chip.innerHTML = `${nombreColumna} <span class="remover" onclick="removerColumna('${col}')">&times;</span>`;
                container.appendChild(chip);
            });
        }
        
        aplicarAgrupacion();
    }

    window.removerColumna = function(columna) {
        columnasAgrupadas = columnasAgrupadas.filter(c => c !== columna);
        actualizarGrupoColumnas();
    };

    function aplicarAgrupacion() {
        const tbody = document.getElementById('tablaBody');
        if (!tbody) return;
        
        if (!tbody.dataset.originalHtml) {
            tbody.dataset.originalHtml = tbody.innerHTML;
        }
        
        const filas = Array.from(tbody.querySelectorAll('tr[data-id]'));
        
        if (columnasAgrupadas.length === 0) {
            tbody.innerHTML = tbody.dataset.originalHtml;
            return;
        }
        
        const ths = Array.from(document.querySelectorAll('#tablaCalculoNomina thead th'));
        const indices = columnasAgrupadas.map(col => 
            ths.findIndex(th => th.dataset.columna === col)
        ).filter(i => i >= 0);
        
        if (indices.length === 0) {
            tbody.innerHTML = tbody.dataset.originalHtml;
            return;
        }
        
        const grupos = {};
        filas.forEach(fila => {
            const tds = fila.querySelectorAll('td');
            const clave = indices.map(i => tds[i]?.innerText.trim() || '').join(' | ');
            if (!grupos[clave]) grupos[clave] = [];
            grupos[clave].push(fila);
        });
        
        tbody.innerHTML = '';
        Object.keys(grupos).forEach(clave => {
            const grupoRow = document.createElement('tr');
            grupoRow.className = 'fila-grupo';
            grupoRow.style.cssText = 'background: #e8f0fe; font-weight: bold; cursor: pointer;';
            grupoRow.innerHTML = `<td colspan="10" style="padding: 10px 8px; color: #083CAE; border: 1px solid #dee2e6;">
                <span class="toggle-icon">▶</span> ${clave} (${grupos[clave].length} ${grupos[clave].length === 1 ? 'registro' : 'registros'})
            </td>`;
            grupoRow.onclick = () => toggleGrupo(grupoRow);
            tbody.appendChild(grupoRow);
            
            grupos[clave].forEach(fila => {
                fila.style.display = 'none';
                fila.dataset.grupo = clave;
                tbody.appendChild(fila);
            });
        });
        
        console.log(`📊 Agrupado por: ${columnasAgrupadas.join(', ')} - ${Object.keys(grupos).length} grupos`);
    }

    window.toggleGrupo = function(grupoRow) {
        const icon = grupoRow.querySelector('.toggle-icon');
        let next = grupoRow.nextElementSibling;
        const isHidden = next && next.style.display === 'none';
        
        while (next && !next.classList.contains('fila-grupo')) {
            next.style.display = isHidden ? '' : 'none';
            next = next.nextElementSibling;
        }
        
        if (icon) icon.textContent = isHidden ? '▼' : '▶';
    };
</script>
@endsection