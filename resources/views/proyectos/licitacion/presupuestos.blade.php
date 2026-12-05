@extends('layouts.navigation')

@section('content')
<section class="container-fluid py-3">
    <div class="card">
        <div class="card-header"><h1 class="h4 mb-0">Ofertas de licitación</h1></div>
        <div class="card-body">
            <form method="GET" action="{{ route('proyectos.presupuestos_licitacion') }}" class="d-flex flex-wrap align-items-end gap-2 mb-3">
                <div>
                    <label for="licitacion" class="form-label">Licitación</label>
                    <select id="licitacion" name="licitacion" class="form-select" required>
                        <option value="">Seleccionar licitación</option>
                        @foreach ($licitaciones as $item)
                            <option value="{{ $item->id }}" @selected($licitacion?->id === $item->id)>{{ $item->no_licitacion }} — {{ $item->nombre }}</option>
                        @endforeach
                    </select>
                </div>
                <button class="btn btn-primary">Abrir</button>
                <a href="{{ route('proyectos.activas') }}" class="btn btn-outline-secondary">Volver a licitaciones</a>
            </form>

            @if (session('ofertas_estado'))
                <p role="status" class="alert alert-success">{{ session('ofertas_estado') }}</p>
            @endif
            @if ($errors->any())
                <ul role="alert" class="alert alert-danger mb-3">
                    @foreach ($errors->all() as $mensaje)
                        <li class="ms-3">{{ $mensaje }}</li>
                    @endforeach
                </ul>
            @endif

            @if ($licitacion)
                @php
                    $cerrada = in_array($licitacion->estado, ['Adjudicada', 'No Adjudicada', 'Cancelada', 'Rechazada'], true)
                        || $ofertas->contains(fn ($oferta) => $oferta->adjudicada_at !== null);
                @endphp
                <h2 class="h5">{{ $licitacion->no_licitacion }} — {{ $licitacion->nombre }}</h2>
                <p>Cierre de convocatoria {{ $licitacion->fecha_cierre?->format('d/m/Y') ?? 'Sin fecha' }} · {{ $licitacion->estado }}</p>

                <details class="mb-4" @if($errors->has('documentos') || $errors->has('documentos.*')) open @endif>
                    <summary class="h5">Expediente documental</summary>
                    <form method="POST" enctype="multipart/form-data" action="{{ route('proyectos.licitaciones.expediente.store', $licitacion) }}" class="mb-3">
                        @csrf
                        <label for="tipo_documento" class="form-label">Tipo de documento</label>
                        <select id="tipo_documento" name="tipo_documento" class="form-select mb-2" required>
                            @foreach ($tiposDocumento as $clave => $nombre)
                                <option value="{{ $clave }}" @selected(old('tipo_documento') === $clave)>{{ $nombre }}</option>
                            @endforeach
                        </select>
                        <label for="documentos" class="form-label">Archivos</label>
                        <input id="documentos" name="documentos[]" class="form-control mb-2" type="file" multiple required accept=".pdf,.docx,.xlsx,.csv,.txt,.jpg,.jpeg,.png">
                        <p class="small mb-2">Hasta 5 archivos por carga y 15 MB por archivo.</p>
                        <button class="btn btn-primary">Cargar documentos</button>
                    </form>
                    <ul>
                        @foreach ($licitacion->documentos ?? [] as $documento)
                            @if (isset($documento['id'], $documento['nombre'], $documento['tipo']))
                                <li>{{ $tiposDocumento[$documento['tipo']] ?? 'Documento' }} ·
                                    <a href="{{ route('proyectos.licitaciones.expediente.descargar', [$licitacion, $documento['id']]) }}">{{ $documento['nombre'] }}</a>
                                </li>
                            @endif
                        @endforeach
                    </ul>
                </details>

                @unless ($cerrada)
                    <details class="mb-4" @if($errors->has('catalogo')) open @endif>
                        <summary class="h5">Importar catálogo</summary>
                        <form method="POST" enctype="multipart/form-data" action="{{ route('proyectos.licitaciones.ofertas.importar', $licitacion) }}">
                            @csrf
                            <p class="small mb-2">Usa la plantilla para importar hasta 1,000 conceptos en CSV o XLSX. Cada importación guarda una versión nueva.</p>
                            <a href="{{ route('proyectos.licitaciones.ofertas.plantilla', $licitacion) }}" class="d-inline-block mb-2">Descargar plantilla CSV</a>
                            <label for="catalogo" class="form-label d-block">Archivo de catálogo</label>
                            <input type="file" id="catalogo" name="catalogo" class="form-control mb-2" accept=".csv,.xlsx" required>
                            <label for="moneda_importacion" class="form-label">Moneda</label>
                            <select id="moneda_importacion" name="moneda" class="form-select w-auto mb-2">
                                @foreach (['MXN', 'USD', 'EUR'] as $moneda)
                                    <option @selected(($seleccionada?->moneda ?? $licitacion->moneda) === $moneda)>{{ $moneda }}</option>
                                @endforeach
                            </select>
                            <button class="btn btn-primary">Importar como nueva versión</button>
                        </form>
                    </details>
                @endunless

                @if ($ofertas->isNotEmpty())
                    <div class="table-responsive mb-3">
                        <table class="table table-sm align-middle">
                            <thead><tr><th>Versión</th><th>Estado de la oferta</th><th>Costo interno</th><th>Importe ofertado</th><th>Registro</th></tr></thead>
                            <tbody>
                            @foreach ($ofertas as $oferta)
                                <tr @class(['table-active' => $seleccionada?->id === $oferta->id])>
                                    <td><a href="{{ route('proyectos.presupuestos_licitacion', ['licitacion' => $licitacion->id, 'version' => $oferta->id]) }}">Versión {{ $oferta->version }}</a></td>
                                    <td>{{ $oferta->adjudicada_at ? 'Adjudicada' : ($oferta->presentada_at ? 'Presentada' : 'Preparación') }}</td>
                                    <td>{{ $oferta->moneda }} {{ number_format((float) $oferta->costo, 2) }}</td>
                                    <td>{{ $oferta->moneda }} {{ number_format((float) $oferta->importe, 2) }}</td>
                                    <td>{{ $oferta->created_at->format('d/m/Y H:i') }}</td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif

                @if ($seleccionada)
                    <h3 class="h6">Versión {{ $seleccionada->version }}</h3>
                    @if ($seleccionada->presentada_at)
                        <p>Presentada el {{ $seleccionada->presentada_at->format('d/m/Y H:i') }} · Acuse {{ $seleccionada->acuse }}</p>
                    @endif
                    @if ($seleccionada->adjudicada_at)
                        <p>Fallo {{ $seleccionada->referencia_fallo }} ·
                            <a href="{{ route('proyectos.presupuesto_proyecto', ['proyecto' => $seleccionada->proyecto_id]) }}">Ver presupuesto del proyecto</a>
                        </p>
                    @endif
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead><tr><th>Frente / Partida / Subpartida</th><th>Código y concepto</th><th>Cantidad</th><th>Costo unitario</th><th>Precio unitario</th></tr></thead>
                            <tbody>
                            @foreach ($seleccionada->conceptos as $concepto)
                                <tr>
                                    <td>{{ implode(' / ', array_filter([$concepto['frente'] ?? null, $concepto['partida'], $concepto['subpartida'] ?? null])) }}</td>
                                    <td>{{ $concepto['codigo'] }} — {{ $concepto['nombre'] }}</td>
                                    <td>{{ $concepto['cantidad'] }} {{ $concepto['unidad'] }}</td>
                                    <td>{{ number_format((float) $concepto['costo_unitario'], 2) }}</td>
                                    <td>{{ number_format((float) $concepto['precio_unitario'], 2) }}</td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                    @unless ($cerrada)
                        @if (!$seleccionada->presentada_at)
                            <form method="POST" action="{{ route('proyectos.licitaciones.ofertas.presentar', [$licitacion, $seleccionada->id]) }}" class="mb-4">
                                @csrf
                                <label for="acuse" class="form-label">Folio o referencia del acuse de entrega</label>
                                <input id="acuse" name="acuse" class="form-control mb-2" required maxlength="255" value="{{ old('acuse') }}">
                                <button class="btn btn-primary">Registrar presentación</button>
                            </form>
                        @else
                            <form method="POST" action="{{ route('proyectos.licitaciones.ofertas.adjudicar', [$licitacion, $seleccionada->id]) }}" class="mb-4">
                                @csrf
                                <label for="referencia_fallo" class="form-label">Folio o referencia del fallo</label>
                                <input id="referencia_fallo" name="referencia_fallo" class="form-control mb-2" required maxlength="255" value="{{ old('referencia_fallo') }}">
                                <label for="proyecto_id" class="form-label">Proyecto vinculado</label>
                                <select name="proyecto_id" id="proyecto_id" class="form-select mb-2" required>
                                    <option value="">Seleccionar proyecto existente</option>
                                    @foreach ($proyectos as $proyecto)
                                        <option value="{{ $proyecto->id }}" @selected((int) old('proyecto_id', $licitacion->proyecto_id) === $proyecto->id)>{{ $proyecto->codigo }} — {{ $proyecto->nombre }}</option>
                                    @endforeach
                                </select>
                                <label class="d-block mb-2">
                                    <input type="checkbox" name="copiar_presupuesto" value="1" @checked(old('copiar_presupuesto'))>
                                    Copiar al proyecto vacío el catálogo con sus costos internos en MXN
                                </label>
                                <button class="btn btn-primary">Registrar adjudicación</button>
                            </form>
                        @endif
                    @endunless
                @endif

                @if (!$cerrada && count($seleccionada?->conceptos ?? []) > 90)
                    <p>Para ajustar este catálogo, importa el archivo corregido como nueva versión.</p>
                @endif
                @unless ($cerrada || count($seleccionada?->conceptos ?? []) > 90)
                    @php
                        $conceptos = old('conceptos', $seleccionada?->conceptos ?? [[]]) ?: [[]];
                        $campos = [
                            'frente' => 'Frente', 'partida' => 'Partida', 'subpartida' => 'Subpartida',
                            'codigo' => 'Código', 'nombre' => 'Concepto', 'categoria' => 'Categoría',
                            'unidad' => 'Unidad', 'cantidad' => 'Cantidad',
                            'costo_unitario' => 'Costo unitario', 'precio_unitario' => 'Precio unitario',
                        ];
                        $categorias = [
                            'materiales' => 'Materiales', 'mano_obra' => 'Mano de obra',
                            'maquinaria' => 'Maquinaria', 'subcontratos' => 'Subcontratos', 'indirectos' => 'Indirectos',
                        ];
                    @endphp
                    <details @if(!$seleccionada || old('conceptos')) open @endif>
                        <summary class="h5">{{ $seleccionada ? 'Preparar nueva versión a partir de esta oferta' : 'Preparar primera oferta' }}</summary>
                        <form method="POST" action="{{ route('proyectos.licitaciones.ofertas.store', $licitacion) }}">
                            @csrf
                            <label for="moneda" class="form-label">Moneda</label>
                            <select name="moneda" id="moneda" class="form-select w-auto mb-3">
                                @foreach (['MXN', 'USD', 'EUR'] as $moneda)
                                    <option @selected(old('moneda', $seleccionada?->moneda ?? $licitacion->moneda) === $moneda)>{{ $moneda }}</option>
                                @endforeach
                            </select>
                            <div class="table-responsive">
                                <table class="table table-sm" style="min-width: 1200px">
                                    <thead>
                                        <tr>
                                            @foreach ($campos as $titulo)<th>{{ $titulo }}</th>@endforeach
                                            <th>Acción</th>
                                        </tr>
                                    </thead>
                                    <tbody id="oferta-conceptos">
                                        @foreach ($conceptos as $indice => $concepto)
                                            <tr>
                                                @foreach ($campos as $campo => $titulo)
                                                    <td>
                                                        @if ($campo === 'categoria')
                                                            <select class="form-select" aria-label="{{ $titulo }}" name="conceptos[{{ $indice }}][{{ $campo }}]">
                                                                @foreach ($categorias as $clave => $nombre)
                                                                    <option value="{{ $clave }}" @selected(($concepto[$campo] ?? null) === $clave)>{{ $nombre }}</option>
                                                                @endforeach
                                                            </select>
                                                        @elseif (in_array($campo, ['cantidad', 'costo_unitario', 'precio_unitario'], true))
                                                            <input type="number" step="0.01" min="{{ $campo === 'cantidad' ? '0.01' : '0' }}" max="9999999" required class="form-control" aria-label="{{ $titulo }}" name="conceptos[{{ $indice }}][{{ $campo }}]" value="{{ $concepto[$campo] ?? '' }}">
                                                        @else
                                                            <input type="text" @if(!in_array($campo, ['frente', 'subpartida'])) required @endif class="form-control" aria-label="{{ $titulo }}" name="conceptos[{{ $indice }}][{{ $campo }}]" value="{{ $concepto[$campo] ?? '' }}">
                                                        @endif
                                                    </td>
                                                @endforeach
                                                <td><button type="button" class="btn btn-sm btn-outline-danger" data-quitar-concepto>Quitar</button></td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                            <button type="button" id="agregar-concepto" class="btn btn-outline-secondary">Agregar concepto</button>
                            <button class="btn btn-primary">Guardar versión</button>
                        </form>
                    </details>
                    <script>
                        (() => {
                            const tabla = document.getElementById('oferta-conceptos');
                            const agregar = document.getElementById('agregar-concepto');
                            const plantilla = tabla.querySelector('tr').cloneNode(true);
                            let indice = Math.max(...Array.from(tabla.querySelectorAll('tr input:first-child'), campo =>
                                Number(campo.name.match(/\[(\d+)\]/)[1]))) + 1;
                            agregar.disabled = tabla.rows.length >= 90;
                            agregar.addEventListener('click', () => {
                                if (tabla.rows.length >= 90) return;
                                const fila = plantilla.cloneNode(true);
                                fila.querySelectorAll('input, select').forEach(campo => {
                                    campo.name = campo.name.replace(/\[\d+\]/, '[' + indice + ']');
                                    if (campo.tagName === 'INPUT') campo.value = '';
                                    else campo.selectedIndex = 0;
                                });
                                indice++;
                                tabla.append(fila);
                                agregar.disabled = tabla.rows.length >= 90;
                                fila.querySelector('input').focus();
                            });
                            tabla.addEventListener('click', event => {
                                const boton = event.target.closest('[data-quitar-concepto]');
                                if (boton && tabla.rows.length > 1) {
                                    boton.closest('tr').remove();
                                    agregar.disabled = false;
                                }
                            });
                        })();
                    </script>
                @endunless
            @endif
        </div>
    </div>
</section>
@endsection
