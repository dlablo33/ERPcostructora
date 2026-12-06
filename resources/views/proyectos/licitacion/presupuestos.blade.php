@extends('layouts.navigation')

@section('content')
<section class="ofertas-licitacion">
    <div class="ofertas-superficie">
        <header class="ofertas-encabezado">
            <h1>Ofertas de licitación</h1>
            <span>
                @if ($licitacion)
                    <a href="{{ route('proyectos.licitaciones.proceso.show', $licitacion) }}">Proceso de la licitación <span aria-hidden="true">↗</span></a>
                    &nbsp;·&nbsp;
                @endif
                <a href="{{ route('proyectos.activas') }}">Volver a licitaciones <span aria-hidden="true">↗</span></a>
            </span>
        </header>
        <div class="ofertas-contenido">
            <form method="GET" action="{{ route('proyectos.presupuestos_licitacion') }}" class="ofertas-selector">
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
                <div class="ofertas-ficha">
                    <div>
                        <span class="ofertas-folio">{{ $licitacion->no_licitacion }}</span>
                        <h2>{{ $licitacion->nombre }}</h2>
                    </div>
                    <div class="ofertas-plazo">
                        <span class="ofertas-estado">{{ $licitacion->estado }}</span>
                        <p>Cierre de convocatoria <strong>{{ $licitacion->fecha_cierre?->format('d/m/Y') ?? 'Sin fecha' }}</strong></p>
                    </div>
                </div>

                <div class="ofertas-herramientas">
                <details class="mb-4" @if($errors->has('documentos') || $errors->has('documentos.*')) open @endif>
                    <summary>Expediente documental</summary>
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
                        <summary>Importar catálogo</summary>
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
                </div>

                @if ($ofertas->isNotEmpty())
                    <h3 class="ofertas-subtitulo">Versiones de la oferta</h3>
                    <div class="table-responsive mb-3">
                        <table class="table table-sm align-middle">
                            <thead><tr><th>Versión</th><th>Estado de la oferta</th><th>Costo interno</th><th>Importe ofertado</th><th>Registro</th></tr></thead>
                            <tbody>
                            @foreach ($ofertas as $oferta)
                                <tr @class(['table-active' => $seleccionada?->id === $oferta->id])>
                                    <td><a href="{{ route('proyectos.presupuestos_licitacion', ['licitacion' => $licitacion->id, 'version' => $oferta->id]) }}">Versión {{ $oferta->version }}</a></td>
                                    <td><span @class(['ofertas-estado', 'ofertas-estado-final' => $oferta->adjudicada_at, 'ofertas-estado-presentada' => $oferta->presentada_at && !$oferta->adjudicada_at])>{{ $oferta->adjudicada_at ? 'Adjudicada' : ($oferta->presentada_at ? 'Presentada' : 'Preparación') }}</span></td>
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
                    <h3 class="ofertas-subtitulo">Catálogo de la versión {{ $seleccionada->version }}</h3>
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
                            <form method="POST" action="{{ route('proyectos.licitaciones.ofertas.presentar', [$licitacion, $seleccionada->id]) }}" class="ofertas-accion">
                                @csrf
                                <label for="acuse" class="form-label">Folio o referencia del acuse de entrega</label>
                                <input id="acuse" name="acuse" class="form-control mb-2" required maxlength="255" value="{{ old('acuse') }}">
                                <button class="btn btn-primary">Registrar presentación</button>
                            </form>
                        @else
                            <form method="POST" action="{{ route('proyectos.licitaciones.ofertas.adjudicar', [$licitacion, $seleccionada->id]) }}" class="ofertas-accion">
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
            @else
                <p class="ofertas-vacio">Selecciona una licitación para abrir su expediente y consultar sus ofertas.</p>
            @endif
        </div>
    </div>
</section>
<style>
    .ofertas-licitacion {
        --oferta-azul: #12417f;
        --oferta-azul-profundo: #102b50;
        --oferta-tinta: #172c47;
        --oferta-secundario: #51647b;
        --oferta-borde: #d8e3ee;
        --oferta-fondo: #f1f6fb;
        padding: clamp(12px, 2vw, 28px);
        background: var(--oferta-fondo);
        color: var(--oferta-tinta);
    }

    .ofertas-superficie {
        max-width: 1500px;
        margin-inline: auto;
        overflow: hidden;
        border: 1px solid var(--oferta-borde);
        border-radius: 16px;
        background: #fff;
        box-shadow: 0 12px 32px rgba(16, 43, 80, .08);
    }

    .ofertas-encabezado {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 12px 24px;
        padding: clamp(20px, 3vw, 34px);
        background: linear-gradient(112deg, var(--oferta-azul-profundo), #1d5092);
        color: #fff;
    }

    .ofertas-encabezado h1 {
        margin: 0;
        color: inherit;
        font-size: clamp(23px, 3vw, 34px);
        font-weight: 750;
        line-height: 1.15;
    }

    .ofertas-encabezado a {
        padding: 8px 12px;
        border: 1px solid #a5bad8;
        border-radius: 8px;
        color: #fff;
        font-size: 13px;
        font-weight: 600;
    }

    .ofertas-encabezado a:hover { background: rgba(255, 255, 255, .14); }
    .ofertas-contenido { padding: clamp(15px, 2.5vw, 30px); }
    .ofertas-licitacion a { text-underline-offset: 3px; }

    .ofertas-selector {
        display: grid;
        grid-template-columns: minmax(0, 1fr) auto;
        align-items: end;
        gap: 12px;
        padding: 16px;
        border: 1px solid var(--oferta-borde);
        border-radius: 12px;
        background: #f7faff;
    }

    .ofertas-licitacion label {
        display: block;
        margin-block: 10px 5px;
        font-size: 13px;
        font-weight: 700;
    }

    .ofertas-selector label { margin-top: 0; }

    .ofertas-licitacion :is(.form-select, .form-control) {
        display: block;
        width: 100%;
        min-height: 40px;
        margin: 0 0 8px;
        padding: 7px 11px;
        border: 1px solid #acbfd4;
        border-radius: 8px;
        background: #fff;
        color: var(--oferta-tinta);
        font: inherit;
    }

    .ofertas-selector .form-select { margin: 0; }
    .ofertas-licitacion input[type="file"] { padding: 6px; }
    .ofertas-licitacion input::file-selector-button {
        margin-inline-end: 10px;
        padding: 5px 9px;
        border: 0;
        border-radius: 5px;
        background: #e7eff9;
        color: var(--oferta-azul);
        font-weight: 650;
        cursor: pointer;
    }

    .ofertas-licitacion .btn {
        display: inline-flex;
        min-height: 40px;
        align-items: center;
        justify-content: center;
        margin-top: 6px;
        padding: 8px 14px;
        border: 1px solid var(--oferta-azul);
        border-radius: 8px;
        font-size: 13px;
        font-weight: 700;
        cursor: pointer;
    }

    .ofertas-licitacion .btn-primary { background: var(--oferta-azul); color: #fff; }
    .ofertas-licitacion .btn-primary:hover { background: var(--oferta-azul-profundo); }
    .ofertas-licitacion .btn-outline-secondary { background: #fff; color: var(--oferta-azul); }
    .ofertas-licitacion .btn-outline-danger { border-color: #b86566; background: #fff; color: #9f3032; }
    .ofertas-licitacion .btn:disabled { opacity: .6; cursor: default; }

    .ofertas-licitacion :is(a, button, input, select, summary):focus-visible {
        outline: 3px solid #377dc7;
        outline-offset: 2px;
    }

    .ofertas-ficha {
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: center;
        gap: 14px;
        margin-block: 22px 16px;
        padding: 18px 20px;
        border: 1px solid var(--oferta-borde);
        border-inline-start: 4px solid var(--oferta-azul);
        border-radius: 10px;
        background: #f5f9ff;
    }

    .ofertas-folio { color: var(--oferta-azul); font-size: 12px; font-weight: 750; }
    .ofertas-ficha h2 { margin: 4px 0 0; color: var(--oferta-tinta); font-size: clamp(18px, 2vw, 24px); }
    .ofertas-plazo p { margin: 6px 0 0; color: var(--oferta-secundario); font-size: 13px; }

    .ofertas-estado {
        display: inline-block;
        padding: 4px 9px;
        border-radius: 999px;
        background: #e8eff8;
        color: #274365;
        font-size: 12px;
        font-weight: 700;
    }

    .ofertas-estado-presentada { background: #fff1d0; color: #754a09; }
    .ofertas-estado-final { background: #ddf2e8; color: #216040; }

    .ofertas-herramientas {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(min(100%, 320px), 1fr));
        align-items: start;
        gap: 14px;
    }

    .ofertas-licitacion details {
        margin-bottom: 16px;
        border: 1px solid var(--oferta-borde);
        border-radius: 10px;
        background: #fff;
    }

    .ofertas-licitacion summary {
        padding: 13px 16px;
        border-radius: inherit;
        background: #f2f7fd;
        color: var(--oferta-azul-profundo);
        font-size: 15px;
        font-weight: 750;
        cursor: pointer;
    }

    .ofertas-licitacion details[open] summary { border-radius: 10px 10px 0 0; border-bottom: 1px solid var(--oferta-borde); }
    .ofertas-licitacion details > :not(summary) { margin: 0; padding: 14px 16px; }
    .ofertas-licitacion details > ul:empty { display: none; }
    .ofertas-licitacion details ul { list-style-position: inside; }
    .ofertas-licitacion .small { color: var(--oferta-secundario); font-size: 13px; }
    .ofertas-subtitulo { margin: 18px 0 8px; color: var(--oferta-azul-profundo); font-size: 17px; font-weight: 750; }

    .ofertas-licitacion .table-responsive {
        overflow-x: auto;
        margin-bottom: 16px;
        border: 1px solid var(--oferta-borde);
        border-radius: 10px;
    }

    .ofertas-licitacion table { width: 100%; margin: 0; border-collapse: collapse; }
    .ofertas-licitacion :is(th, td) { padding: 10px 12px; text-align: start; font-size: 13px; }
    .ofertas-licitacion th { background: var(--oferta-azul-profundo); color: #fff; white-space: nowrap; font-weight: 650; }
    .ofertas-licitacion tbody tr + tr { border-top: 1px solid var(--oferta-borde); }
    .ofertas-licitacion tbody tr:nth-child(even) { background: #f7faff; }
    .ofertas-licitacion tbody .table-active { background: #e5effc; }
    .ofertas-licitacion td .form-control { min-width: 100px; margin: 0; }
    .ofertas-licitacion td .form-select { min-width: 120px; margin: 0; }

    .ofertas-accion, .ofertas-vacio, .ofertas-licitacion .alert {
        margin-block: 14px;
        padding: 14px 16px;
        border: 1px solid var(--oferta-borde);
        border-radius: 10px;
        background: #f7faff;
    }

    .ofertas-licitacion .alert-success { border-color: #abcfba; background: #e7f6ed; color: #225e40; }
    .ofertas-licitacion .alert-danger { border-color: #dfb0b2; background: #fff0f0; color: #852e34; list-style-position: inside; }
    .ofertas-vacio { color: var(--oferta-secundario); }

    @media (max-width: 540px) {
        .ofertas-selector { grid-template-columns: 1fr; }
        .ofertas-selector .btn { justify-self: start; margin: 0; }
    }
</style>
@endsection
