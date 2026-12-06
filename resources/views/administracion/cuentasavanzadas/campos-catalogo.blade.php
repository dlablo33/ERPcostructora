<div class="modal fade" id="modalCatalogoInterno" tabindex="-1" aria-labelledby="tituloCatalogoInterno">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <form class="modal-content" method="POST">
            @csrf
            @method('PUT')

            <div class="modal-header" style="background-color: #083CAE; color: white;">
                <h5 class="modal-title" id="tituloCatalogoInterno" data-titulo-catalogo></h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-danger" role="alert" hidden></div>
                <div class="mb-3">
                    <label for="catalogoInternoClave" class="form-label">Clave <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" name="clave" id="catalogoInternoClave"
                           maxlength="50" pattern="[A-Za-z0-9][A-Za-z0-9_\-]*" required>
                </div>
                <div class="mb-3">
                    <label for="catalogoInternoNombre" class="form-label">Nombre <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" name="nombre" id="catalogoInternoNombre" maxlength="100" required>
                </div>
                <div data-intervalo-catalogo hidden>
                    <div class="row">
                        <div class="col-6 mb-3">
                            <label for="catalogoInternoIntervalo" class="form-label">Cada <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" name="intervalo" id="catalogoInternoIntervalo" min="1" max="365" required>
                        </div>
                        <div class="col-6 mb-3">
                            <label for="catalogoInternoUnidad" class="form-label">Unidad <span class="text-danger">*</span></label>
                            <select class="form-select" name="unidad" id="catalogoInternoUnidad" required>
                                <option value="dias">Días</option>
                                <option value="meses">Meses</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="form-check" data-estado-catalogo hidden>
                    <input type="checkbox" class="form-check-input" name="activo" id="catalogoInternoActivo" value="1">
                    <label for="catalogoInternoActivo" class="form-check-label">Activa para nuevas capturas</label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary">Guardar</button>
            </div>
        </form>
    </div>
</div>
