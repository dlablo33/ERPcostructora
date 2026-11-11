@extends('layouts.navigation')

@section('content')
@php
    // ============================================================
    // Inferir el filtro activo según las fechas recibidas
    // (si el controlador envía $tipoFiltro, se respeta)
    // ============================================================
    $hoy = \Carbon\Carbon::today();

    if (isset($tipoFiltro) && $tipoFiltro) {
        $filtroActivo = $tipoFiltro;
    } else {
        // Sin rango → filtro único por $fecha
        if (empty($fechaInicio) && empty($fechaFin)) {
            $f = !empty($fecha) ? \Carbon\Carbon::parse($fecha)->toDateString() : $hoy->toDateString();
            if ($f === $hoy->toDateString()) {
                $filtroActivo = 'hoy';
            } elseif ($f === $hoy->copy()->subDay()->toDateString()) {
                $filtroActivo = 'ayer';
            } else {
                $filtroActivo = null;
            }
        } else {
            // Con rango → ¿coincide con "esta semana" o "este mes"?
            $ini = \Carbon\Carbon::parse($fechaInicio)->toDateString();
            $fin = \Carbon\Carbon::parse($fechaFin)->toDateString();

            $lunesSemana = $hoy->copy()->startOfWeek(\Carbon\Carbon::MONDAY)->toDateString();
            $primerMes   = $hoy->copy()->startOfMonth()->toDateString();

            if ($ini === $lunesSemana && $fin === $hoy->toDateString()) {
                $filtroActivo = 'semana';
            } elseif ($ini === $primerMes && $fin === $hoy->toDateString()) {
                $filtroActivo = 'mes';
            } else {
                $filtroActivo = null;
            }
        }
    }

    // Helper para pintar cada botón
    $btnStyle = function ($tipo) use ($filtroActivo) {
        return $filtroActivo === $tipo
            ? 'background-color: var(--color-primary); color: white; border: 1px solid var(--color-primary);'
            : 'background-color: transparent; color: var(--color-primary); border: 1px solid var(--color-primary);';
    };
@endphp

<div class="min-h-screen bg-gray-50 text-gray-800">
    <section class="content container-fluid py-3">
        <!-- Control de Horarios -->
        <div class="semaforo card mt-2">
            <div class="semaforo card-header" style="background-color: #f4f6f9; border-bottom: 2px solid var(--color-primary); padding: 15px 20px;">
                <h2 style="color: var(--color-primary); font-weight: bold; margin: 0; font-size: 24px; text-align: center;">
                    Control de Horarios
                </h2>
            </div>

            <div class="card-body p-4">
                <!-- KPIs - Indicadores de asistencia -->
                <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 15px; margin-bottom: 25px; width: 100%;">
                    <div style="border: 2px solid var(--color-primary); border-radius: 4px; padding: 12px 0; background-color: #2378e1; width: 100%; text-align: center;">
                        <div style="font-size: 14px; font-weight: 500; color: white; margin-bottom: 3px;">Total Empleados</div>
                        <div style="font-size: 32px; font-weight: bold; line-height: 1.2; color: white;" id="totalEmpleados">{{ $totalEmpleados ?? 0 }}</div>
                    </div>
                    <div style="border: 2px solid var(--color-primary); border-radius: 4px; padding: 12px 0; background-color: #28a745; width: 100%; text-align: center;">
                        <div style="font-size: 14px; font-weight: 500; color: white; margin-bottom: 3px;">En Horario</div>
                        <div style="font-size: 32px; font-weight: bold; line-height: 1.2; color: white;" id="presentes">{{ $presentes ?? 0 }}</div>
                    </div>
                    <div style="border: 2px solid var(--color-primary); border-radius: 4px; padding: 12px 0; background-color: #ffc107; width: 100%; text-align: center;">
                        <div style="font-size: 14px; font-weight: 500; color: #212529; margin-bottom: 3px;">Retardos</div>
                        <div style="font-size: 32px; font-weight: bold; line-height: 1.2; color: #212529;" id="retardos">{{ $retardos ?? 0 }}</div>
                    </div>
                    <div style="border: 2px solid var(--color-primary); border-radius: 4px; padding: 12px 0; background-color: #dc3545; width: 100%; text-align: center;">
                        <div style="font-size: 14px; font-weight: 500; color: white; margin-bottom: 3px;">Ausentes</div>
                        <div style="font-size: 32px; font-weight: bold; line-height: 1.2; color: white;" id="ausentes">{{ $ausentes ?? 0 }}</div>
                    </div>
                </div>

                <!-- Filtros rápidos de fecha -->
                <div style="display: flex; gap: 15px; margin-bottom: 20px; flex-wrap: wrap; align-items: center;">
                    <div style="display: flex; align-items: center; gap: 5px; background-color: #f8f9fa; padding: 5px 10px; border-radius: 4px; border: 1px solid #dee2e6;">
                        <i class="fas fa-calendar-alt" style="color: var(--color-primary); font-size: 14px;"></i>
                        <span style="font-size: 13px; font-weight: 500;">Fecha:</span>
                        <span style="font-size: 13px;" id="fechaSeleccionada">
                            @if(!empty($fechaInicio) && !empty($fechaFin))
                                {{ \Carbon\Carbon::parse($fechaInicio)->format('d/m/Y') }} — {{ \Carbon\Carbon::parse($fechaFin)->format('d/m/Y') }}
                            @else
                                {{ \Carbon\Carbon::parse($fecha ?? date('Y-m-d'))->format('d/m/Y') }}
                            @endif
                        </span>
                    </div>

                    <div style="display: flex; gap: 10px; flex-wrap: wrap;" id="grupoFiltrosFecha">
                        <button type="button" class="filtro-fecha" data-fecha="hoy"    data-activo="{{ $filtroActivo === 'hoy' ? '1' : '0' }}"
                            style="{{ $btnStyle('hoy') }} padding: 5px 15px; border-radius: 20px; font-size: 12px; cursor: pointer;">Hoy</button>
                        <button type="button" class="filtro-fecha" data-fecha="ayer"   data-activo="{{ $filtroActivo === 'ayer' ? '1' : '0' }}"
                            style="{{ $btnStyle('ayer') }} padding: 5px 15px; border-radius: 20px; font-size: 12px; cursor: pointer;">Ayer</button>
                        
                        <button type="button" class="filtro-fecha" data-fecha="mes"    data-activo="{{ $filtroActivo === 'mes' ? '1' : '0' }}"
                            style="{{ $btnStyle('mes') }} padding: 5px 15px; border-radius: 20px; font-size: 12px; cursor: pointer;">Este mes</button>
                    </div>

                    <div style="margin-left: auto; display: flex; gap: 10px;">
                        <div style="position: relative;">
                            <i class="fas fa-calendar" style="position: absolute; left: 10px; top: 50%; transform: translateY(-50%); color: var(--color-primary); font-size: 12px;"></i>
                            <input type="date" id="fechaInicio" value="{{ $fecha ?? date('Y-m-d') }}" style="padding: 6px 6px 6px 30px; border: 1px solid #dee2e6; border-radius: 4px; font-size: 12px;">
                        </div>
                        <button id="btnFiltrar" style="background-color: var(--color-primary); color: white; border: none; padding: 6px 15px; border-radius: 4px; font-size: 12px; cursor: pointer;">Filtrar</button>
                    </div>
                </div>

                <!-- Barra de herramientas -->
                <div style="display: flex; justify-content: space-between; align-items: center; gap: 10px; margin-bottom: 15px; flex-wrap: wrap;">
                    <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;" id="grupoAgrupacion">
                        <div id="grupoColumnas" style="display: flex; gap: 5px; flex-wrap: wrap;"></div>
                    </div>

                    <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                        <div>
                            <label style="font-size: 12px; color: #6c757d;">Mostrar:</label>
                            <select id="perPage" style="padding: 5px 8px; border: 1px solid #dee2e6; border-radius: 4px; font-size: 12px;">
                                <option value="10" {{ ($perPage ?? 10) == 10 ? 'selected' : '' }}>10</option>
                                <option value="25" {{ ($perPage ?? 10) == 25 ? 'selected' : '' }}>25</option>
                                <option value="50" {{ ($perPage ?? 10) == 50 ? 'selected' : '' }}>50</option>
                                <option value="100" {{ ($perPage ?? 10) == 100 ? 'selected' : '' }}>100</option>
                            </select>
                        </div>

                        <div>
                            <button id="btnRegistrar"
                                    style="background-color: var(--color-primary); border: none; border-radius: 4px; padding: 8px 15px; cursor: pointer; font-size: 13px; display: flex; align-items: center; gap: 5px; color: white;"
                                    onclick="abrirModalRegistroHorario()">
                                <i class="fas fa-clock"></i> Registrar
                            </button>
                        </div>

                        <div>
                            <button id="btnExcel"
                                    style="background-color: white; border: 1px solid var(--color-primary); border-radius: 4px; padding: 8px 12px; cursor: pointer; font-size: 13px; display: flex; align-items: center; gap: 5px; color: var(--color-primary);"
                                    title="Exportar a Excel">
                                <i class="fas fa-file-excel"></i>
                            </button>
                        </div>

                        <div style="position: relative;">
                            <button id="btnColumnas"
                                    style="background-color: white; border: 1px solid var(--color-primary); border-radius: 4px; padding: 8px 12px; cursor: pointer; font-size: 13px; display: flex; align-items: center; gap: 5px; color: var(--color-primary);"
                                    onclick="toggleColumnSelector()"
                                    title="Seleccionar columnas">
                                <i class="fas fa-columns"></i>
                            </button>

                            <div id="columnSelector" style="display: none; position: absolute; right: 0; top: 40px; background-color: white; border: 1px solid #dee2e6; border-radius: 4px; box-shadow: 0 4px 15px rgba(0,0,0,0.15); z-index: 9999; min-width: 280px; max-height: 350px; overflow-y: auto;">
                                <div style="padding: 10px; border-bottom: 1px solid #dee2e6; background-color: #f8f9fa; display: flex; justify-content: space-between;">
                                    <strong style="color: var(--color-primary); font-size: 13px;">Seleccionar Columnas</strong>
                                    <button onclick="cerrarColumnSelector()" style="border: none; background: none; cursor: pointer; font-size: 16px;">✕</button>
                                </div>
                                <div id="columnasLista" style="padding: 10px;"></div>
                            </div>
                        </div>

                        <div style="position: relative; min-width: 220px;">
                            <i class="fas fa-search" style="position: absolute; left: 10px; top: 50%; transform: translateY(-50%); color: var(--color-primary); font-size: 12px;"></i>
                            <input type="text" id="buscador" placeholder="Buscar por empleado..." value="{{ $search ?? '' }}" style="width: 100%; padding: 8px 8px 8px 30px; border: 1px solid var(--color-primary); border-radius: 4px; font-size: 13px;">
                        </div>
                    </div>
                </div>

                <!-- Tabla de Control de Horarios -->
                <div class="table-container" style="border: 1px solid #dee2e6; border-radius: 4px; overflow-x: auto; background-color: white; width: 100%;">
                    <table class="table" id="tablaHorarios" style="width: 100%; border-collapse: collapse; font-size: 12px; min-width: 1200px;">
                        <thead style="background-color: var(--color-primary);">
                            <tr>
                                <th style="padding: 12px 8px; border: 1px solid #dee2e6; background-color: var(--color-primary); color: white; text-align: center;" draggable="true" data-columna="empleado">Empleado</th>
                                <th style="padding: 12px 8px; border: 1px solid #dee2e6; background-color: var(--color-primary); color: white; text-align: center;" draggable="true" data-columna="puesto">Puesto</th>
                                <th style="padding: 12px 8px; border: 1px solid #dee2e6; background-color: var(--color-primary); color: white; text-align: center;" draggable="true" data-columna="fecha">Fecha</th>
                                <th style="padding: 12px 8px; border: 1px solid #dee2e6; background-color: var(--color-primary); color: white; text-align: center;" draggable="true" data-columna="entrada">Entrada</th>
                                <th style="padding: 12px 8px; border: 1px solid #dee2e6; background-color: var(--color-primary); color: white; text-align: center;" draggable="true" data-columna="salida">Salida</th>
                                <th style="padding: 12px 8px; border: 1px solid #dee2e6; background-color: var(--color-primary); color: white; text-align: center;" draggable="true" data-columna="horas">Horas</th>
                                <th style="padding: 12px 8px; border: 1px solid #dee2e6; background-color: var(--color-primary); color: white; text-align: center;" draggable="true" data-columna="estatus">Estatus</th>
                                <th style="padding: 12px 8px; border: 1px solid #dee2e6; background-color: var(--color-primary); color: white; text-align: center;" draggable="true" data-columna="observaciones">Observaciones</th>
                                <th style="padding: 12px 8px; border: 1px solid #dee2e6; background-color: var(--color-primary); color: white; text-align: center; position: sticky; right: 0; z-index: 35;">Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="tablaBody">
                            @forelse($registros ?? [] as $registro)
                            <tr>
                                <td data-col="empleado" style="padding: 10px 8px; border: 1px solid #dee2e6; text-align: left;">
                                    <strong>{{ $registro['empleado_nombre'] ?? 'N/A' }}</strong>
                                </td>
                                <td data-col="puesto" style="padding: 10px 8px; border: 1px solid #dee2e6; text-align: center;">
                                    {{ $registro['puesto'] ?? 'N/A' }}
                                </td>
                                <td data-col="fecha" style="padding: 10px 8px; border: 1px solid #dee2e6; text-align: center;">
                                    {{ \Carbon\Carbon::parse($registro['fecha'])->format('d/m/Y') }}
                                </td>
                                <td data-col="entrada" style="padding: 10px 8px; border: 1px solid #dee2e6; text-align: center;">
                                    {{ $registro['hora_entrada'] ?? '---' }}
                                </td>
                                <td data-col="salida" style="padding: 10px 8px; border: 1px solid #dee2e6; text-align: center;">
                                    {{ $registro['hora_salida'] ?? '---' }}
                                </td>
                                <td data-col="horas" style="padding: 10px 8px; border: 1px solid #dee2e6; text-align: center; font-weight: bold;">
                                    {{ $registro['horas_trabajadas'] ?? '0' }}
                                </td>
                                <td data-col="estatus" style="padding: 10px 8px; border: 1px solid #dee2e6; text-align: center;">
                                    @php
                                        $estado = $registro['estado'] ?? 'ausente';
                                        $badgeClass = '';
                                        $badgeText = '';
                                        switch($estado) {
                                            case 'presente':
                                                $badgeClass = 'badge-presente';
                                                $badgeText = 'Presente';
                                                break;
                                            case 'retardo':
                                                $badgeClass = 'badge-retardo';
                                                $badgeText = 'Retardo';
                                                break;
                                            case 'justificado':
                                                $badgeClass = 'badge-justificado';
                                                $badgeText = 'Justificado';
                                                break;
                                            default:
                                                $badgeClass = 'badge-ausente';
                                                $badgeText = 'Ausente';
                                        }
                                    @endphp
                                    <span class="{{ $badgeClass }}">{{ $badgeText }}</span>
                                </td>
                                <td data-col="observaciones" style="padding: 10px 8px; border: 1px solid #dee2e6; text-align: left;">
                                    {{ $registro['observaciones'] ?? '---' }}
                                </td>
                                <td style="padding: 10px 8px; border: 1px solid #dee2e6; position: sticky; right: 0; background-color: white; text-align: center;">
                                    <i class="fas fa-edit" style="color: var(--color-primary); margin: 0 5px; cursor: pointer;" onclick="editarRegistro({{ $registro['id'] }})" title="Editar registro"></i>
                                    <i class="fas fa-trash" style="color: #dc3545; margin: 0 5px; cursor: pointer;" onclick="eliminarRegistro({{ $registro['id'] }})" title="Eliminar registro"></i>
                                    <i class="fas fa-history" style="color: var(--color-primary); margin: 0 5px; cursor: pointer;" onclick="verHistorial({{ $registro['id'] }})" title="Ver historial"></i>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="9" style="text-align: center; padding: 40px;">
                                    <i class="fas fa-calendar-alt" style="font-size: 48px; color: #dee2e6; margin-bottom: 15px; display: block;"></i>
                                    No hay registros de asistencia para la fecha seleccionada
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                        <tfoot style="background-color: #e9ecef; font-weight: bold;">
                            <tr>
                                <td colspan="8" style="padding: 12px 8px; border: 1px solid #dee2e6; text-align: right;">Total Registros:</td>
                                <td style="padding: 12px 8px; border: 1px solid #dee2e6; text-align: center; background-color: #e9ecef;" id="totalRegistros">{{ $total ?? 0 }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <!-- Paginación -->
                @if(isset($paginador) && $paginador && $paginador->lastPage() > 1)
                <div style="margin-top: 20px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
                    <div style="font-size: 12px; color: #6c757d;">
                        Mostrando {{ $paginador->firstItem() }} a {{ $paginador->lastItem() }} de {{ $paginador->total() }} registros
                    </div>
                    <div>
                        {{ $paginador->appends([
                            'fecha'        => $fecha,
                            'fecha_inicio' => $fechaInicio ?? null,
                            'fecha_fin'    => $fechaFin ?? null,
                            'per_page'     => $perPage,
                            'search'       => $search ?? ''
                        ])->links() }}
                    </div>
                </div>
                @endif

                <!-- Resumen (sin botón "Crear filtro") -->
                <div style="margin-top: 15px; display: flex; justify-content: flex-end; align-items: center; flex-wrap: wrap; gap: 10px;">
                    <div style="display: flex; gap: 20px; font-size: 12px;">
                        <span><strong style="color: #28a745;">✓ En horario:</strong> <span id="resumenPresentes">{{ $presentes ?? 0 }}</span></span>
                        <span><strong style="color: #ffc107;">⚠ Retardos:</strong> <span id="resumenRetardos">{{ $retardos ?? 0 }}</span></span>
                        <span><strong style="color: #dc3545;">✗ Ausentes:</strong> <span id="resumenAusentes">{{ $ausentes ?? 0 }}</span></span>
                        <span><strong style="color: #17a2b8;">📋 Justificados:</strong> <span id="resumenJustificados">{{ $justificados ?? 0 }}</span></span>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<!-- MODAL PARA REGISTRO DE ENTRADA/SALIDA -->
<div id="modalRegistroHorario" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.5); z-index: 100000; align-items: center; justify-content: center;">
    <div style="background-color: white; border-radius: 8px; width: 95%; max-width: 500px; max-height: 90vh; overflow-y: auto; position: relative; animation: slideIn 0.3s ease;">
        <div style="background: var(--color-primary); padding: 15px 20px; border-radius: 8px 8px 0 0; display: flex; justify-content: space-between;">
            <h3 style="color: white; margin: 0; font-size: 18px;">Registrar Entrada/Salida</h3>
            <button onclick="cerrarModalRegistroHorario()" style="background: none; border: none; color: white; font-size: 20px;">✕</button>
        </div>
        <div style="padding: 20px;">
            <div style="text-align: center; margin-bottom: 20px;">
                <div style="font-size: 48px; color: var(--color-primary); margin-bottom: 10px;">
                    <i class="fas fa-clock"></i>
                </div>
                <div style="font-size: 24px; font-weight: bold; color: var(--color-primary);" id="horaActual">--:--:--</div>
                <div style="font-size: 14px; color: #6c757d;" id="fechaActual">--/--/----</div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr; gap: 15px;">
                <div>
                    <label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 5px;">Empleado *</label>
                    <select id="empleadoId" style="width: 100%; padding: 8px; border: 1px solid #ced4da; border-radius: 4px;">
                        <option value="">Seleccionar empleado</option>
                        @foreach($empleados ?? [] as $emp)
                            <option value="{{ $emp->id }}">{{ $emp->nombre_completo }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 5px;">Tipo de Registro *</label>
                    <div style="display: flex; gap: 15px;">
                        <label style="display: flex; align-items: center; gap: 5px;">
                            <input type="radio" name="tipoRegistro" value="entrada" checked> Entrada
                        </label>
                        <label style="display: flex; align-items: center; gap: 5px;">
                            <input type="radio" name="tipoRegistro" value="salida"> Salida
                        </label>
                        <label style="display: flex; align-items: center; gap: 5px;">
                            <input type="radio" name="tipoRegistro" value="ambos"> Ambos
                        </label>
                    </div>
                </div>

                <div>
                    <label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 5px;">Hora *</label>
                    <div style="display: flex; gap: 8px; align-items: center;">
                        <input type="time" id="registroHora" style="flex: 1; padding: 8px; border: 1px solid #ced4da; border-radius: 4px;">
                        <button type="button" onclick="setHoraActual('registroHora')"
                                style="padding: 8px 12px; border: 1px solid var(--color-primary); background: white; color: var(--color-primary); border-radius: 4px; cursor: pointer; font-size: 12px;">
                            Ahora
                        </button>
                    </div>
                </div>

                <div>
                    <label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 5px;">Observaciones</label>
                    <textarea id="registroObservaciones" rows="3" style="width: 100%; padding: 8px; border: 1px solid #ced4da; border-radius: 4px;" placeholder="Observaciones..."></textarea>
                </div>
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px;">
                <button onclick="cerrarModalRegistroHorario()" style="padding: 8px 20px; border: 1px solid #ced4da; border-radius: 4px; background: white; cursor: pointer;">Cancelar</button>
                <button onclick="guardarRegistro()" style="padding: 8px 20px; border: none; border-radius: 4px; background: var(--color-primary); color: white; cursor: pointer;">Guardar</button>
            </div>
        </div>
    </div>
</div>

<!-- MODAL PARA EDITAR REGISTRO -->
<div id="modalEditarRegistro" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.5); z-index: 100000; align-items: center; justify-content: center;">
    <div style="background-color: white; border-radius: 8px; width: 95%; max-width: 500px; max-height: 90vh; overflow-y: auto; animation: slideIn 0.3s ease;">
        <div style="background: var(--color-primary); padding: 15px 20px; border-radius: 8px 8px 0 0; display: flex; justify-content: space-between;">
            <h3 style="color: white; margin: 0; font-size: 18px;">Editar Registro</h3>
            <button onclick="cerrarModalEditar()" style="background: none; border: none; color: white; font-size: 20px;">✕</button>
        </div>
        <div style="padding: 20px;">
            <input type="hidden" id="editId">

            <div style="display: grid; grid-template-columns: 1fr; gap: 15px;">
                <div>
                    <label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 5px;">Hora Entrada</label>
                    <div style="display: flex; gap: 8px; align-items: center;">
                        <input type="time" id="editHoraEntrada" style="flex: 1; padding: 8px; border: 1px solid #ced4da; border-radius: 4px;">
                        <button type="button" onclick="setHoraActual('editHoraEntrada')"
                                style="padding: 8px 12px; border: 1px solid var(--color-primary); background: white; color: var(--color-primary); border-radius: 4px; cursor: pointer; font-size: 12px;">
                            Ahora
                        </button>
                    </div>
                </div>

                <div>
                    <label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 5px;">Hora Salida</label>
                    <div style="display: flex; gap: 8px; align-items: center;">
                        <input type="time" id="editHoraSalida" style="flex: 1; padding: 8px; border: 1px solid #ced4da; border-radius: 4px;">
                        <button type="button" onclick="setHoraActual('editHoraSalida')"
                                style="padding: 8px 12px; border: 1px solid var(--color-primary); background: white; color: var(--color-primary); border-radius: 4px; cursor: pointer; font-size: 12px;">
                            Ahora
                        </button>
                    </div>
                </div>

                <div>
                    <label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 5px;">Estado</label>
                    <select id="editEstado" style="width: 100%; padding: 8px; border: 1px solid #ced4da; border-radius: 4px;">
                        <option value="presente">Presente</option>
                        <option value="retardo">Retardo</option>
                        <option value="ausente">Ausente</option>
                        <option value="justificado">Justificado</option>
                    </select>
                </div>

                <div>
                    <label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 5px;">Observaciones</label>
                    <textarea id="editObservaciones" rows="3" style="width: 100%; padding: 8px; border: 1px solid #ced4da; border-radius: 4px;" placeholder="Observaciones..."></textarea>
                </div>
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px;">
                <button onclick="cerrarModalEditar()" style="padding: 8px 20px; border: 1px solid #ced4da; border-radius: 4px; background: white; cursor: pointer;">Cancelar</button>
                <button onclick="actualizarRegistro()" style="padding: 8px 20px; border: none; border-radius: 4px; background: var(--color-primary); color: white; cursor: pointer;">Guardar</button>
            </div>
        </div>
    </div>
</div>

<style>
    :root {
        --color-primary: #083CAE;
    }

    .badge-presente { background-color: #28a745; color: white; padding: 4px 8px; border-radius: 3px; font-size: 11px; display: inline-block; min-width: 70px; text-align: center; }
    .badge-retardo { background-color: #ffc107; color: #212529; padding: 4px 8px; border-radius: 3px; font-size: 11px; display: inline-block; min-width: 70px; text-align: center; }
    .badge-ausente { background-color: #dc3545; color: white; padding: 4px 8px; border-radius: 3px; font-size: 11px; display: inline-block; min-width: 70px; text-align: center; }
    .badge-justificado { background-color: #17a2b8; color: white; padding: 4px 8px; border-radius: 3px; font-size: 11px; display: inline-block; min-width: 70px; text-align: center; }

    .table td:last-child i { margin: 0 5px; cursor: pointer; }
    .table td:last-child i:hover { transform: scale(1.2); }
    .table td:last-child i.fa-edit, .table td:last-child i.fa-history { color: var(--color-primary); }
    .table td:last-child i.fa-trash { color: #dc3545; }
    tbody tr:nth-child(even) { background-color: #f8f9fa; }
    tbody tr:hover { background-color: #e8f0fe; }
    .table-container { border: 1px solid #dee2e6; border-radius: 4px; overflow-x: auto; background-color: white; }

    .columna-agrupada { display: inline-flex; align-items: center; padding: 4px 12px; background-color: #e8f0fe; border-radius: 4px; color: var(--color-primary); font-size: 11px; border: 1px solid var(--color-primary); margin-right: 5px; }
    .columna-agrupada .remover { margin-left: 5px; cursor: pointer; font-weight: bold; }

    .filtro-fecha { transition: all 0.2s; }
    .filtro-fecha:hover { transform: translateY(-1px); box-shadow: 0 2px 4px rgba(0,0,0,0.1); }

    /* Estilos para la paginación */
    .pagination {
        display: inline-flex;
        gap: 5px;
        list-style: none;
        padding: 0;
        margin: 0;
    }

    .pagination li {
        display: inline-block;
    }

    .pagination li a, .pagination li span {
        padding: 6px 12px;
        border: 1px solid #dee2e6;
        border-radius: 4px;
        font-size: 12px;
        color: var(--color-primary);
        text-decoration: none;
        transition: all 0.2s;
    }

    .pagination li a:hover {
        background-color: #e8f0fe;
        border-color: var(--color-primary);
    }

    .pagination li.active span {
        background-color: var(--color-primary);
        border-color: var(--color-primary);
        color: white;
    }

    .pagination li.disabled span {
        color: #6c757d;
        background-color: #f8f9fa;
        cursor: not-allowed;
    }

    #modalRegistroHorario, #modalEditarRegistro { display: none; align-items: center; justify-content: center; }

    @keyframes slideIn {
        from { opacity: 0; transform: translateY(-50px); }
        to { opacity: 1; transform: translateY(0); }
    }

    @media (max-width: 768px) {
        .hide-mobile { display: none !important; }
        div[style*="grid-template-columns: repeat(4, 1fr)"] { grid-template-columns: repeat(2, 1fr) !important; }
        .table-container { max-height: 500px; }
        .table td { padding: 8px 4px; font-size: 11px; }
        .table td:last-child i { margin: 0 3px; font-size: 12px; }
        .pagination li a, .pagination li span { padding: 4px 8px; font-size: 10px; }
    }
</style>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
<meta name="csrf-token" content="{{ csrf_token() }}">

<script>
let registros = @json($registros ?? []);
let empleados = @json($empleados ?? []);
let fechaActual = '{{ $fecha ?? date("Y-m-d") }}';
let perPage = {{ $perPage ?? 10 }};
let searchTerm = '{{ $search ?? '' }}';
let fechaInicioRango = '{{ $fechaInicio ?? '' }}';
let fechaFinRango    = '{{ $fechaFin ?? '' }}';

function formatearFecha(fechaISO) {
    if (!fechaISO) return '';
    const f = new Date(fechaISO);
    return `${f.getDate().toString().padStart(2,'0')}/${(f.getMonth()+1).toString().padStart(2,'0')}/${f.getFullYear()}`;
}

/* ============================================================
   PINTAR / DESPINTAR BOTONES DE FILTRO
   ============================================================ */
function pintarBotonFiltro(tipo) {
    document.querySelectorAll('.filtro-fecha').forEach(btn => {
        const esActivo = btn.dataset.fecha === tipo;
        btn.dataset.activo = esActivo ? '1' : '0';
        if (esActivo) {
            btn.style.backgroundColor = 'var(--color-primary)';
            btn.style.color = 'white';
            btn.style.borderColor = 'var(--color-primary)';
        } else {
            btn.style.backgroundColor = 'transparent';
            btn.style.color = 'var(--color-primary)';
            btn.style.borderColor = 'var(--color-primary)';
        }
    });
}

// Al cargar la página, respetar el filtro que el Blade marcó como activo
document.addEventListener('DOMContentLoaded', function () {
    const activo = document.querySelector('.filtro-fecha[data-activo="1"]');
    if (activo) {
        pintarBotonFiltro(activo.dataset.fecha);
    } else {
        // Ningún preset activo (filtro personalizado o rango manual) → todos desactivados
        pintarBotonFiltro(null);
    }
});

// Actualizar hora en tiempo real
function actualizarHora() {
    const ahora = new Date();
    const hora = ahora.getHours().toString().padStart(2, '0');
    const minutos = ahora.getMinutes().toString().padStart(2, '0');
    const segundos = ahora.getSeconds().toString().padStart(2, '0');
    const horaElement = document.getElementById('horaActual');
    if (horaElement) horaElement.textContent = `${hora}:${minutos}:${segundos}`;

    const fechaElement = document.getElementById('fechaActual');
    if (fechaElement) {
        const dia = ahora.getDate().toString().padStart(2, '0');
        const mes = (ahora.getMonth() + 1).toString().padStart(2, '0');
        const año = ahora.getFullYear();
        fechaElement.textContent = `${dia}/${mes}/${año}`;
    }
}

setInterval(actualizarHora, 1000);
actualizarHora();

// Establecer hora actual en un input de tipo time
function setHoraActual(inputId) {
    const ahora = new Date();
    const hh = ahora.getHours().toString().padStart(2, '0');
    const mm = ahora.getMinutes().toString().padStart(2, '0');
    const input = document.getElementById(inputId);
    if (input) input.value = `${hh}:${mm}`;
}

// Guardar registro
async function guardarRegistro() {
    const empleadoId = document.getElementById('empleadoId').value;
    const tipoRegistro = document.querySelector('input[name="tipoRegistro"]:checked').value;
    const hora = document.getElementById('registroHora').value;
    const observaciones = document.getElementById('registroObservaciones').value;

    if (!empleadoId) {
        alert('Por favor seleccione un empleado');
        return;
    }
    if (!hora) {
        alert('Por favor seleccione una hora');
        return;
    }

    try {
        const response = await fetch('/rh/control/registrar', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            },
            body: JSON.stringify({
                empleado_id: empleadoId,
                tipo_registro: tipoRegistro,
                hora: hora,
                observaciones: observaciones
            })
        });

        const data = await response.json();
        if (data.success) {
            alert(data.message);
            cerrarModalRegistroHorario();
            location.reload();
        } else {
            alert('Error: ' + data.message);
        }
    } catch (error) {
        console.error('Error:', error);
        alert('Error al guardar: ' + error.message);
    }
}

// Editar registro
function editarRegistro(id) {
    const registro = registros.find(r => r.id === id);
    if (registro) {
        document.getElementById('editId').value = id;
        document.getElementById('editHoraEntrada').value = registro.hora_entrada || '';
        document.getElementById('editHoraSalida').value = registro.hora_salida || '';
        document.getElementById('editEstado').value = registro.estado || 'ausente';
        document.getElementById('editObservaciones').value = registro.observaciones || '';
        document.getElementById('modalEditarRegistro').style.display = 'flex';
        document.body.style.overflow = 'hidden';
    }
}

async function actualizarRegistro() {
    const id = document.getElementById('editId').value;
    const data = {
        hora_entrada: document.getElementById('editHoraEntrada').value,
        hora_salida: document.getElementById('editHoraSalida').value,
        estado: document.getElementById('editEstado').value,
        observaciones: document.getElementById('editObservaciones').value
    };

    try {
        const response = await fetch(`/rh/control/${id}`, {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            },
            body: JSON.stringify(data)
        });

        const result = await response.json();
        if (result.success) {
            alert('Registro actualizado correctamente');
            cerrarModalEditar();
            location.reload();
        } else {
            alert('Error: ' + result.message);
        }
    } catch (error) {
        console.error('Error:', error);
        alert('Error al actualizar');
    }
}

async function eliminarRegistro(id) {
    if (confirm('¿Está seguro de eliminar este registro?')) {
        try {
            const response = await fetch(`/rh/control/${id}`, {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                }
            });

            const result = await response.json();
            if (result.success) {
                alert('Registro eliminado correctamente');
                location.reload();
            } else {
                alert('Error: ' + result.message);
            }
        } catch (error) {
            console.error('Error:', error);
            alert('Error al eliminar');
        }
    }
}

function verHistorial(id) {
    alert('Historial de registro ID: ' + id);
}

// Cargar por día único
function cargarPorFecha(fecha) {
    const url = new URL(window.location.href);
    url.searchParams.set('fecha', fecha);
    url.searchParams.delete('fecha_inicio');
    url.searchParams.delete('fecha_fin');
    url.searchParams.set('page', 1);
    window.location.href = url.toString();
}

// Cargar por rango de fechas
function cargarPorRango(fechaInicio, fechaFin) {
    const url = new URL(window.location.href);
    url.searchParams.set('fecha_inicio', fechaInicio);
    url.searchParams.set('fecha_fin', fechaFin);
    url.searchParams.delete('fecha');
    url.searchParams.set('page', 1);
    window.location.href = url.toString();
}

/* ============================================================
   FILTROS RÁPIDOS DE FECHA
   - Al hacer clic, primero pinta el botón y luego recarga.
   ============================================================ */
document.querySelectorAll('.filtro-fecha').forEach(btn => {
    btn.addEventListener('click', function () {
        const tipo = this.dataset.fecha;

        // 1) Pintar inmediatamente el botón clickeado
        pintarBotonFiltro(tipo);

        // 2) Calcular fechas y recargar
        const hoy = new Date();
        const fmt = (d) => {
            const y = d.getFullYear();
            const m = (d.getMonth() + 1).toString().padStart(2, '0');
            const dd = d.getDate().toString().padStart(2, '0');
            return `${y}-${m}-${dd}`;
        };

        let inicio, fin;

        switch (tipo) {
            case 'hoy':
                inicio = fin = hoy;
                break;
            case 'ayer': {
                const ayer = new Date(hoy);
                ayer.setDate(ayer.getDate() - 1);
                inicio = fin = ayer;
                break;
            }
            case 'semana': {
                // Lunes de esta semana hasta hoy
                const diaSemana = hoy.getDay() === 0 ? 7 : hoy.getDay(); // domingo = 7
                inicio = new Date(hoy);
                inicio.setDate(hoy.getDate() - (diaSemana - 1));
                fin = hoy;
                break;
            }
            case 'mes': {
                // 1er día del mes hasta hoy
                inicio = new Date(hoy.getFullYear(), hoy.getMonth(), 1);
                fin = hoy;
                break;
            }
        }

        // Si el rango es un solo día (hoy o ayer), usar filtro por fecha única
        if (fmt(inicio) === fmt(fin)) {
            cargarPorFecha(fmt(inicio));
        } else {
            cargarPorRango(fmt(inicio), fmt(fin));
        }
    });
});

// Botón Filtrar (fecha única)
document.getElementById('btnFiltrar')?.addEventListener('click', function () {
    const fechaInicio = document.getElementById('fechaInicio').value;
    if (fechaInicio) {
        // Es un filtro personalizado → desactivar todos los presets
        pintarBotonFiltro(null);
        cargarPorFecha(fechaInicio);
    }
});

// Selector de cantidad de registros por página
document.getElementById('perPage')?.addEventListener('change', function (e) {
    const perPage = e.target.value;
    const url = new URL(window.location.href);
    url.searchParams.set('per_page', perPage);
    url.searchParams.set('page', 1);
    window.location.href = url.toString();
});

// Buscador con debounce
let searchTimeout;
document.getElementById('buscador')?.addEventListener('input', function (e) {
    clearTimeout(searchTimeout);
    const term = e.target.value;

    searchTimeout = setTimeout(() => {
        const url = new URL(window.location.href);
        if (term) {
            url.searchParams.set('search', term);
        } else {
            url.searchParams.delete('search');
        }
        url.searchParams.set('page', 1);
        window.location.href = url.toString();
    }, 500);
});

// Modales
function abrirModalRegistroHorario() {
    document.getElementById('registroHora').value = new Date().toTimeString().slice(0, 5);
    document.getElementById('modalRegistroHorario').style.display = 'flex';
    document.body.style.overflow = 'hidden';
}

function cerrarModalRegistroHorario() {
    document.getElementById('modalRegistroHorario').style.display = 'none';
    document.body.style.overflow = 'auto';
}

function cerrarModalEditar() {
    document.getElementById('modalEditarRegistro').style.display = 'none';
    document.body.style.overflow = 'auto';
}

/* ============================================================
   EXPORTAR A EXCEL (CSV con BOM UTF-8)
   ============================================================ */
document.getElementById('btnExcel')?.addEventListener('click', function () {
    const url = new URL('{{ route("rh.control.export") }}', window.location.origin);

    if (fechaInicioRango && fechaFinRango) {
        url.searchParams.set('fecha_inicio', fechaInicioRango);
        url.searchParams.set('fecha_fin', fechaFinRango);
    } else {
        url.searchParams.set('fecha', fechaActual);
    }

    if (searchTerm) {
        url.searchParams.set('search', searchTerm);
    }

    // Descarga directa
    window.location.href = url.toString();
});

/* ============================================================
   DRAG & DROP Y SELECTOR DE COLUMNAS
   ============================================================ */
document.addEventListener('DOMContentLoaded', function () {
    let columnasAgrupadas = [];

    function actualizarGrupoColumnas() {
        const container = document.getElementById('grupoColumnas');
        const texto = document.getElementById('textoAgrupar');
        if (!container) return;
        container.innerHTML = '';
        if (columnasAgrupadas.length === 0) {
            if (texto) texto.style.display = 'inline';
        } else {
            if (texto) texto.style.display = 'none';
            columnasAgrupadas.forEach(col => {
                const chip = document.createElement('span');
                chip.className = 'columna-agrupada';
                chip.innerHTML = `${col} <span class="remover" onclick="removerColumna('${col}')">&times;</span>`;
                container.appendChild(chip);
            });
        }
    }

    window.removerColumna = function (columna) {
        columnasAgrupadas = columnasAgrupadas.filter(c => c !== columna);
        actualizarGrupoColumnas();
    };

    document.addEventListener('dragstart', (e) => {
        if (e.target.tagName === 'TH' && e.target.draggable) {
            e.dataTransfer.setData('text/plain', e.target.dataset.columna);
        }
    });

    const grupoAgrupacion = document.getElementById('grupoAgrupacion');
    if (grupoAgrupacion) {
        grupoAgrupacion.addEventListener('dragover', (e) => e.preventDefault());
        grupoAgrupacion.addEventListener('drop', (e) => {
            e.preventDefault();
            const columna = e.dataTransfer.getData('text/plain');
            if (columna && !columnasAgrupadas.includes(columna)) {
                columnasAgrupadas.push(columna);
                actualizarGrupoColumnas();
            }
        });
    }

    /* ========================================================
       SELECTOR DE COLUMNAS — construir checkboxes UNA SOLA VEZ
       y aplicar visibilidad al marcar/desmarcar.
       ======================================================== */
    const columnasDisponibles = ['empleado', 'puesto', 'fecha', 'entrada', 'salida', 'horas', 'estatus', 'observaciones'];
    const etiquetas = {
        empleado: 'Empleado', puesto: 'Puesto', fecha: 'Fecha',
        entrada: 'Entrada', salida: 'Salida', horas: 'Horas',
        estatus: 'Estatus', observaciones: 'Observaciones'
    };

    const lista = document.getElementById('columnasLista');
    if (lista) {
        lista.innerHTML = columnasDisponibles.map(col => `
            <div style="padding: 5px 0; display: flex; align-items: center;">
                <input type="checkbox" class="chk-columna" data-columna="${col}" checked id="chk_${col}" style="margin-right: 8px;">
                <label for="chk_${col}" style="font-size: 12px; cursor: pointer;">${etiquetas[col]}</label>
            </div>
        `).join('');

        // Aplicar visibilidad al marcar/desmarcar
        lista.querySelectorAll('.chk-columna').forEach(chk => {
            chk.addEventListener('change', function () {
                const col = this.dataset.columna;
                const visible = this.checked;
                document.querySelectorAll(`td[data-col="${col}"], th[data-columna="${col}"]`).forEach(el => {
                    el.style.display = visible ? '' : 'none';
                });
            });
        });
    }

    window.toggleColumnSelector = function () {
        const selector = document.getElementById('columnSelector');
        selector.style.display = selector.style.display === 'none' ? 'block' : 'none';
    };

    window.cerrarColumnSelector = function () {
        document.getElementById('columnSelector').style.display = 'none';
    };

    // Cerrar el selector al hacer clic fuera
    document.addEventListener('click', function (e) {
        if (!e.target.closest('#btnColumnas') && !e.target.closest('#columnSelector')) {
            const selector = document.getElementById('columnSelector');
            if (selector) selector.style.display = 'none';
        }
    });
});

document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
        cerrarModalRegistroHorario();
        cerrarModalEditar();
    }
});

document.getElementById('modalRegistroHorario')?.addEventListener('click', function (e) {
    if (e.target === this) cerrarModalRegistroHorario();
});

document.getElementById('modalEditarRegistro')?.addEventListener('click', function (e) {
    if (e.target === this) cerrarModalEditar();
});
</script>
@endsection