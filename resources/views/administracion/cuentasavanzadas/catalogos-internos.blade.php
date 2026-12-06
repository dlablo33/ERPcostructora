<div class="tab-pane fade {{ $grupoActivo === $grupo ? 'show active' : '' }}" id="catalogo-{{ $grupo }}"
     role="tabpanel" aria-labelledby="catalogo-{{ $grupo }}-tab">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3" style="gap: .75rem;">
        <h3 class="mb-0" style="color: #083CAE;">
            <i class="fas {{ ['periodicidad' => 'fa-calendar-alt', 'flujo' => 'fa-chart-line', 'incidencia' => 'fa-exclamation-circle'][$grupo] }}" aria-hidden="true"></i>
            {{ $nombre }}
        </h3>
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalCatalogoInterno"
                data-grupo="{{ $grupo }}" data-url="{{ route('admin.catalogos.store', $grupo, false) }}"
                data-titulo="{{ ['periodicidad' => 'Nueva periodicidad', 'flujo' => 'Nueva clasificación', 'incidencia' => 'Nuevo tipo de incidencia'][$grupo] }}">
            <i class="fas fa-plus" aria-hidden="true"></i>
            {{ ['periodicidad' => 'Nueva periodicidad', 'flujo' => 'Nueva clasificación', 'incidencia' => 'Nuevo tipo de incidencia'][$grupo] }}
        </button>
    </div>

    <div class="table-responsive">
        <table class="table table-bordered">
            <thead>
                <tr>
                    <th scope="col">Clave</th>
                    <th scope="col">Nombre</th>
                    @if($grupo === 'periodicidad')
                        <th scope="col">Frecuencia</th>
                    @endif
                    <th scope="col">Estado</th>
                    <th scope="col">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse($opciones as $opcion)
                    <tr>
                        <td>{{ $opcion->clave }}</td>
                        <td>{{ $opcion->nombre }}</td>
                        @if($grupo === 'periodicidad')
                            <td>Cada {{ $opcion->intervalo }} {{ $opcion->unidad === 'dias' ? ($opcion->intervalo === 1 ? 'día' : 'días') : ($opcion->intervalo === 1 ? 'mes' : 'meses') }}</td>
                        @endif
                        <td>
                            <span class="badge {{ $opcion->activo ? 'badge-active' : 'badge-inactive' }}">
                                {{ $opcion->activo ? 'Activa' : 'Inactiva' }}
                            </span>
                        </td>
                        <td class="action-icons">
                            <button type="button" class="btn btn-sm border-0 p-0" data-bs-toggle="modal" data-bs-target="#modalCatalogoInterno"
                                    aria-label="Editar {{ $opcion->nombre }}" title="Editar"
                                    data-grupo="{{ $grupo }}" data-url="{{ route('admin.catalogos.update', $opcion, false) }}"
                                    data-titulo="Editar {{ $opcion->nombre }}" data-clave="{{ $opcion->clave }}" data-nombre="{{ $opcion->nombre }}"
                                    data-intervalo="{{ $opcion->intervalo }}" data-unidad="{{ $opcion->unidad }}" data-activo="{{ (int) $opcion->activo }}">
                                <i class="fas fa-edit" aria-hidden="true"></i>
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $grupo === 'periodicidad' ? 5 : 4 }}" class="text-center text-muted">No hay opciones registradas.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
