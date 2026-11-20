<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Reporte de Desviaciones - {{ ucfirst($vista) }}</title>
    <style>
        * { font-family: DejaVu Sans, Arial, sans-serif; }
        body { font-size: 11px; color: #333; margin: 0; padding: 15px; }
        h1 { color: #083CAE; font-size: 18px; margin: 0 0 5px 0; text-align: center; }
        .subtitle { text-align: center; color: #6c757d; font-size: 11px; margin-bottom: 15px; }
        .filtros { background: #f4f6f9; border: 1px solid #dee2e6; padding: 8px 12px; margin-bottom: 15px; font-size: 10px; }
        .filtros span { margin-right: 15px; }
        table { width: 100%; border-collapse: collapse; font-size: 10px; }
        th { background: #2378e1; color: white; padding: 6px 4px; text-align: center; border: 1px solid #1a5db5; }
        td { padding: 5px 4px; border: 1px solid #dee2e6; color: #000; }
        td.num { text-align: right; }
        td.center { text-align: center; }
        tr:nth-child(even) td { background: #f8f9fa; }
        .footer { position: fixed; bottom: -10px; left: 0; right: 0; text-align: center; font-size: 9px; color: #999; }
        .rojo { color: #dc3545; font-weight: bold; }
        .verde { color: #28a745; font-weight: bold; }
        .neutro { color: #856404; font-weight: bold; }
        .resumen-box { border: 1px solid #083CAE; padding: 10px; margin-bottom: 15px; }
        .resumen-box .lbl { color: #6c757d; font-size: 9px; text-transform: uppercase; }
        .resumen-box .val { color: #000; font-size: 16px; font-weight: bold; }
    </style>
</head>
<body>

    <h1>Reporte de Desviaciones de Costo y Tiempo</h1>
    <div class="subtitle">
        Vista: {{ ucfirst($vista) }} &middot; Generado el {{ $fecha_generacion }}
    </div>

    @if($proyecto_id || $fecha_inicio || $fecha_fin)
    <div class="filtros">
        <strong>Filtros aplicados:</strong>
        @if($proyecto_id) <span>Proyecto ID: {{ $proyecto_id }}</span> @endif
        @if($fecha_inicio) <span>Desde: {{ $fecha_inicio }}</span> @endif
        @if($fecha_fin) <span>Hasta: {{ $fecha_fin }}</span> @endif
    </div>
    @endif

    {{-- ═══════════════════════════════════════════════════════════ --}}
    {{-- VISTA RESUMEN --}}
    {{-- ═══════════════════════════════════════════════════════════ --}}
    @if($vista === 'resumen')
        <table>
            <thead>
                <tr>
                    <th>Proyecto</th>
                    <th>Presupuesto</th>
                    <th>Costo Real</th>
                    <th>Desviación $</th>
                    <th>Desv. %</th>
                    <th>Plazo Plan</th>
                    <th>Plazo Real</th>
                    <th>Desv. T</th>
                    <th>CPI</th>
                    <th>SPI</th>
                </tr>
            </thead>
            <tbody>
                @forelse($data as $row)
                    @php
                        $colorDesv = $row['desviacion_monto'] > 0 ? 'rojo' : ($row['desviacion_monto'] < 0 ? 'verde' : 'neutro');
                        $colorT    = $row['desviacion_tiempo'] > 0 ? 'rojo' : ($row['desviacion_tiempo'] < 0 ? 'verde' : 'neutro');
                    @endphp
                    <tr>
                        <td>{{ $row['proyecto'] }}</td>
                        <td class="num">${{ number_format($row['presupuesto'], 2) }}</td>
                        <td class="num">${{ number_format($row['costo_real'], 2) }}</td>
                        <td class="num {{ $colorDesv }}">${{ number_format($row['desviacion_monto'], 2) }}</td>
                        <td class="center {{ $colorDesv }}">{{ $row['desviacion_porcentaje'] > 0 ? '+' : '' }}{{ $row['desviacion_porcentaje'] }}%</td>
                        <td class="center">{{ $row['plazo_plan'] }}</td>
                        <td class="center">{{ $row['plazo_real'] }}</td>
                        <td class="center {{ $colorT }}">{{ $row['desviacion_tiempo'] > 0 ? '+' : '' }}{{ $row['desviacion_tiempo'] }} días</td>
                        <td class="center">{{ $row['cpi'] }}</td>
                        <td class="center">{{ $row['spi'] }}</td>
                    </tr>
                @empty
                    <tr><td colspan="10" class="center">Sin registros</td></tr>
                @endforelse
            </tbody>
        </table>
    @endif

    {{-- ═══════════════════════════════════════════════════════════ --}}
    {{-- VISTA COSTOS --}}
    {{-- ═══════════════════════════════════════════════════════════ --}}
    @if($vista === 'costos')
        <table>
            <thead>
                <tr>
                    <th>Proyecto</th>
                    <th>Partida</th>
                    <th>Categoría</th>
                    <th>Presupuestado</th>
                    <th>Real</th>
                    <th>Desviación $</th>
                    <th>% Desv.</th>
                    <th>Causa</th>
                </tr>
            </thead>
            <tbody>
                @forelse($data as $row)
                    @php
                        $color = $row['desviacion'] > 0 ? 'rojo' : ($row['desviacion'] < 0 ? 'verde' : 'neutro');
                    @endphp
                    <tr>
                        <td>{{ $row['proyecto'] }}</td>
                        <td>{{ $row['partida'] }}</td>
                        <td>{{ $row['categoria'] }}</td>
                        <td class="num">${{ number_format($row['presupuestado'], 2) }}</td>
                        <td class="num">${{ number_format($row['real'], 2) }}</td>
                        <td class="num {{ $color }}">${{ number_format($row['desviacion'], 2) }}</td>
                        <td class="center {{ $color }}">{{ $row['porcentaje'] > 0 ? '+' : '' }}{{ $row['porcentaje'] }}%</td>
                        <td>{{ $row['causa'] ?? '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="center">Sin registros</td></tr>
                @endforelse
            </tbody>
        </table>
    @endif

    {{-- ═══════════════════════════════════════════════════════════ --}}
    {{-- VISTA TIEMPO --}}
    {{-- ═══════════════════════════════════════════════════════════ --}}
    @if($vista === 'tiempo')
        <table>
            <thead>
                <tr>
                    <th>Proyecto</th>
                    <th>Actividad / Hito</th>
                    <th>Fecha Plan</th>
                    <th>Fecha Real</th>
                    <th>Desviación (días)</th>
                    <th>Impacto</th>
                    <th>Causa</th>
                </tr>
            </thead>
            <tbody>
                @forelse($data as $row)
                    @php
                        $color = $row['desviacion'] > 0 ? 'rojo' : ($row['desviacion'] < 0 ? 'verde' : 'neutro');
                    @endphp
                    <tr>
                        <td>{{ $row['proyecto'] }}</td>
                        <td>{{ $row['actividad'] }}</td>
                        <td class="center">{{ $row['fecha_plan'] }}</td>
                        <td class="center">{{ $row['fecha_real'] }}</td>
                        <td class="center {{ $color }}">{{ $row['desviacion'] > 0 ? '+' : '' }}{{ $row['desviacion'] }} días</td>
                        <td class="center">{{ $row['impacto'] }}</td>
                        <td>{{ $row['causa'] ?? '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="center">Sin registros</td></tr>
                @endforelse
            </tbody>
        </table>
    @endif

    <div class="footer">
        ERP Constructora &middot; Reporte generado automáticamente &middot; {{ $fecha_generacion }}
    </div>

</body>
</html>
