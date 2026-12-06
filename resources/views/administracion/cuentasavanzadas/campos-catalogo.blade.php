@php $identificador = $opcion?->id ?? 'nueva'; @endphp
<div class="row">
    @if(!$opcion)
        <div class="col-md-3">
            <label for="clave-{{ $identificador }}">Clave</label>
            <input id="clave-{{ $identificador }}" name="clave" class="form-control" required
                   maxlength="{{ $grupo === 'periodicidad' ? 20 : 50 }}" pattern="[A-Za-z0-9][A-Za-z0-9_\-]*">
        </div>
    @endif
    <div class="col-md-4">
        <label for="nombre-{{ $identificador }}">Nombre</label>
        <input id="nombre-{{ $identificador }}" name="nombre" class="form-control"
               maxlength="100" value="{{ $opcion?->nombre }}" required>
    </div>
    @if($grupo === 'periodicidad')
        <div class="col-md-2">
            <label for="intervalo-{{ $identificador }}">Cada</label>
            <input id="intervalo-{{ $identificador }}" name="intervalo" class="form-control" type="number"
                   min="1" max="365" value="{{ $opcion?->intervalo ?? 1 }}" required>
        </div>
        <div class="col-md-3">
            <label for="unidad-{{ $identificador }}">Unidad</label>
            <select id="unidad-{{ $identificador }}" name="unidad" class="form-control" required>
                <option value="dias" @selected($opcion?->unidad === 'dias')>Días</option>
                <option value="meses" @selected($opcion?->unidad === 'meses' || !$opcion)>Meses</option>
            </select>
        </div>
    @endif
</div>
