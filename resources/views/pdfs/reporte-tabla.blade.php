{{--
    Reporte PDF genérico de una tabla (dompdf).
    Variables:
      $titulo     string
      $subtitulo  ?string  (p. ej. filtros aplicados)
      $columnas   array    [['label' => 'Monto', 'align' => 'right', 'width' => '12%'], ...]
      $filas      array    filas de celdas ya formateadas (texto)
      $totales    ?array   fila de totales (mismo número de celdas; null o '' para vacías)
      $nota       ?string
--}}
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>{{ $titulo }}</title>
    <style>
        @page { margin: 22px 24px 30px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 8.5px; color: #212529; }
        header { border-bottom: 2px solid #083CAE; padding-bottom: 6px; margin-bottom: 10px; }
        h1 { font-size: 15px; color: #083CAE; margin: 0; }
        .sub { color: #555; font-size: 9px; margin-top: 3px; }
        .meta { float: right; text-align: right; color: #555; font-size: 8px; }
        table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        th { background: #2378e1; color: #fff; font-weight: bold; padding: 5px 4px; border: 1px solid #1d63bb; text-align: left; }
        td { padding: 4px; border: 1px solid #d9dee5; vertical-align: top; word-wrap: break-word; }
        tbody tr:nth-child(even) td { background: #f5f8fc; }
        tfoot td { background: #e9ecef; font-weight: bold; border-top: 2px solid #083CAE; }
        .r { text-align: right; } .c { text-align: center; }
        .vacio { text-align: center; color: #777; padding: 18px; }
        .nota { margin-top: 8px; color: #666; font-size: 8px; }
        footer { position: fixed; bottom: -18px; left: 0; right: 0; font-size: 7.5px; color: #888; text-align: right; }
    </style>
</head>
<body>
<header>
    <div class="meta">{{ config('app.name') }}<br>Generado: {{ now()->format('d/m/Y H:i') }}</div>
    <h1>{{ $titulo }}</h1>
    @if(!empty($subtitulo))<div class="sub">{{ $subtitulo }}</div>@endif
</header>
<footer>{{ $titulo }}</footer>

<table>
    <thead>
    <tr>
        @foreach($columnas as $col)
            <th class="{{ ($col['align'] ?? '') === 'right' ? 'r' : (($col['align'] ?? '') === 'center' ? 'c' : '') }}"
                @if(!empty($col['width'])) style="width: {{ $col['width'] }}" @endif>{{ $col['label'] }}</th>
        @endforeach
    </tr>
    </thead>
    <tbody>
    @forelse($filas as $fila)
        <tr>
            @foreach(array_values($fila) as $i => $celda)
                @php $a = $columnas[$i]['align'] ?? ''; @endphp
                <td class="{{ $a === 'right' ? 'r' : ($a === 'center' ? 'c' : '') }}">{{ $celda }}</td>
            @endforeach
        </tr>
    @empty
        <tr><td colspan="{{ count($columnas) }}" class="vacio">Sin registros para los filtros seleccionados.</td></tr>
    @endforelse
    </tbody>
    @if(!empty($totales) && count($filas))
        <tfoot>
        <tr>
            @foreach(array_values($totales) as $i => $celda)
                @php $a = $columnas[$i]['align'] ?? ''; @endphp
                <td class="{{ $a === 'right' ? 'r' : ($a === 'center' ? 'c' : '') }}">{{ $celda }}</td>
            @endforeach
        </tr>
        </tfoot>
    @endif
</table>
@if(!empty($nota))<p class="nota">{{ $nota }}</p>@endif
</body>
</html>
