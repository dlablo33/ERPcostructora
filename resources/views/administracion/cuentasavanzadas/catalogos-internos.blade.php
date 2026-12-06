@extends('layouts.navigation')

@section('content')
<section class="container-fluid py-3">
    <div class="card">
        <div class="card-header bg-white d-flex align-items-center justify-content-between flex-wrap" style="gap: .75rem; border-bottom: 2px solid #083CAE;">
            <h1 class="h4 mb-0" style="color: #083CAE;">Catálogos de Administración</h1>
            <a href="{{ route('admin.catalogos.index') }}" class="btn btn-outline-primary btn-sm">Bancos, monedas y otros catálogos</a>
        </div>
        <div class="card-body">
            <nav class="nav nav-tabs mb-3" aria-label="Catálogos internos">
                @foreach($grupos as $clave => $titulo)
                    <a href="{{ route('admin.catalogos.internos', ['grupo' => $clave]) }}"
                       class="nav-link {{ $grupo === $clave ? 'active' : '' }}"
                       @if($grupo === $clave) aria-current="page" @endif>{{ $titulo }}</a>
                @endforeach
            </nav>

            @if(session('catalogo_status'))
                <div class="alert alert-success" role="status">{{ session('catalogo_status') }}</div>
            @endif
            @if($errors->any())
                <div class="alert alert-danger" role="alert">
                    <ul class="mb-0">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('admin.catalogos.store', $grupo) }}" class="border rounded p-3 mb-4">
                @csrf
                <h2 class="h6 mb-3">Nueva opción</h2>
                @include('administracion.cuentasavanzadas.campos-catalogo', ['opcion' => null])
                <button type="submit" class="btn btn-primary btn-sm mt-3">Dar de alta</button>
            </form>

            <h2 class="h6">Opciones registradas</h2>
            @forelse($opciones as $opcion)
                <details class="border rounded mb-2 p-3">
                    <summary>
                        {{ $opcion->nombre }} <small class="text-muted">({{ $opcion->clave }})</small>
                        <span class="badge {{ $opcion->activo ? 'bg-success' : 'bg-secondary' }}">
                            {{ $opcion->activo ? 'Activa' : 'Inactiva' }}
                        </span>
                    </summary>
                    <form method="POST" action="{{ route('admin.catalogos.update', $opcion) }}" class="mt-3">
                        @csrf
                        @method('PUT')
                        @include('administracion.cuentasavanzadas.campos-catalogo')
                        <div class="form-check mt-3">
                            <input type="hidden" name="activo" value="0">
                            <input id="activo-{{ $opcion->id }}" name="activo" value="1" type="checkbox"
                                   class="form-check-input" @checked($opcion->activo)>
                            <label for="activo-{{ $opcion->id }}" class="form-check-label">Disponible para nuevas capturas</label>
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm mt-3">Guardar cambios</button>
                    </form>
                </details>
            @empty
                <p class="text-muted">Todavía no hay opciones registradas.</p>
            @endforelse
        </div>
    </div>
</section>
@endsection
