@extends('layouts.navigation')

@section('content')
<div class="min-h-screen bg-gray-50 text-gray-800">
    <section class="content container-fluid py-3">
        <!-- Alta de Proyecto -->
        <div class="card mt-2" style="border-radius: 10px; box-shadow: 0 0 20px rgba(0,0,0,0.1);">
            <div class="card-header" style="background-color: #f4f6f9; border-bottom: 2px solid #083CAE; padding: 15px 20px; border-radius: 10px 10px 0 0;">
                <h2 style="color: #083CAE; font-weight: bold; margin: 0; font-size: 24px; text-align: center;">
                    <i class="fas fa-project-diagram"></i> {{ isset($datosEdicion) ? 'Editar Proyecto' : 'Alta de Nuevo Proyecto' }}
                </h2>
            </div>

            <div class="card-body p-4">
                <div id="panelErrores" style="display: none; margin-bottom: 20px; padding: 14px 18px; background: #fdecea; border: 1px solid #f5c2c0; border-radius: 8px; color: #842029; font-size: 14px;"></div>
                <!-- Barra de progreso del alta -->
                <div style="margin-bottom: 30px;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                        <div style="display: flex; gap: 5px; flex: 1;">
                            <div class="progress-step" style="flex: 1; text-align: center;">
                                <div class="step-circle" style="width: 35px; height: 35px; background-color: #083CAE; color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 8px; font-weight: bold;">1</div>
                                <div class="step-label" style="font-size: 12px; font-weight: 600; color: #083CAE;">Datos Generales</div>
                            </div>
                            <div class="progress-step" style="flex: 1; text-align: center;">
                                <div class="step-circle" style="width: 35px; height: 35px; background-color: #e9ecef; color: #6c757d; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 8px; font-weight: bold;">2</div>
                                <div class="step-label" style="font-size: 12px; color: #6c757d;">Cliente y Contrato</div>
                            </div>
                            <div class="progress-step" style="flex: 1; text-align: center;">
                                <div class="step-circle" style="width: 35px; height: 35px; background-color: #e9ecef; color: #6c757d; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 8px; font-weight: bold;">3</div>
                                <div class="step-label" style="font-size: 12px; color: #6c757d;">Responsable y Equipo</div>
                            </div>
                            <div class="progress-step" style="flex: 1; text-align: center;">
                                <div class="step-circle" style="width: 35px; height: 35px; background-color: #e9ecef; color: #6c757d; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 8px; font-weight: bold;">4</div>
                                <div class="step-label" style="font-size: 12px; color: #6c757d;">Financiero</div>
                            </div>
                            <div class="progress-step" style="flex: 1; text-align: center;">
                                <div class="step-circle" style="width: 35px; height: 35px; background-color: #e9ecef; color: #6c757d; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 8px; font-weight: bold;">5</div>
                                <div class="step-label" style="font-size: 12px; color: #6c757d;">Documentos</div>
                            </div>
                        </div>
                    </div>
                    <div class="progress-bar-container" style="height: 6px; background-color: #e9ecef; border-radius: 3px; overflow: hidden;">
                        <div class="progress-bar-fill" style="width: 20%; height: 100%; background-color: #083CAE; transition: width 0.3s ease;"></div>
                    </div>
                </div>

                <!-- Pestañas de secciones -->
                <div style="display: flex; gap: 5px; margin-bottom: 25px; border-bottom: 2px solid #083CAE; flex-wrap: wrap;">
                    <button type="button" class="tab-btn active" data-tab="generales" style="padding: 12px 25px; background-color: #083CAE; color: white; border: none; border-radius: 8px 8px 0 0; font-weight: 600; font-size: 14px; cursor: pointer; transition: all 0.3s;">
                        <i class="fas fa-info-circle"></i> Datos Generales
                    </button>
                    <button type="button" class="tab-btn" data-tab="cliente" style="padding: 12px 25px; background-color: #e9ecef; color: #495057; border: none; border-radius: 8px 8px 0 0; font-weight: 600; font-size: 14px; cursor: pointer; transition: all 0.3s;">
                        <i class="fas fa-building"></i> Cliente y Contrato
                    </button>
                    <button type="button" class="tab-btn" data-tab="responsable" style="padding: 12px 25px; background-color: #e9ecef; color: #495057; border: none; border-radius: 8px 8px 0 0; font-weight: 600; font-size: 14px; cursor: pointer; transition: all 0.3s;">
                        <i class="fas fa-users"></i> Responsable y Equipo
                    </button>
                    <button type="button" class="tab-btn" data-tab="financiero" style="padding: 12px 25px; background-color: #e9ecef; color: #495057; border: none; border-radius: 8px 8px 0 0; font-weight: 600; font-size: 14px; cursor: pointer; transition: all 0.3s;">
                        <i class="fas fa-dollar-sign"></i> Financiero
                    </button>
                    <button type="button" class="tab-btn" data-tab="documentos" style="padding: 12px 25px; background-color: #e9ecef; color: #495057; border: none; border-radius: 8px 8px 0 0; font-weight: 600; font-size: 14px; cursor: pointer; transition: all 0.3s;">
                        <i class="fas fa-file-alt"></i> Documentos
                    </button>
                </div>

                <form id="formProyecto" enctype="multipart/form-data">
                    @csrf
                    
                    <!-- SECCIÓN 1: DATOS GENERALES -->
                    <div id="tab-generales" class="tab-content active">
                        <h3 style="color: #083CAE; font-size: 18px; margin-bottom: 20px; font-weight: 600;">
                            <i class="fas fa-info-circle"></i> Información General del Proyecto
                        </h3>

                        @if(count($modalidades) > 1)
                        <div style="margin-bottom: 22px;">
                            <label style="display: block; margin-bottom: 5px; font-weight: 600; color: #495057; font-size: 13px;">Modalidad del proyecto <span style="color: #dc3545;">*</span></label>
                            <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                                @foreach($modalidades as $claveMod => $mod)
                                <label class="opcion-modalidad" data-modalidad="{{ $claveMod }}" style="flex: 1; min-width: 200px; border: 2px solid #dee2e6; border-radius: 8px; padding: 10px 14px; cursor: pointer; font-size: 14px;">
                                    <input type="radio" name="modalidad_opcion" value="{{ $claveMod }}" {{ $loop->first ? 'checked' : '' }} style="margin-right: 6px;">
                                    <b style="color: {{ $mod['color'] }};">{{ $mod['nombre'] }}</b>
                                    <div style="font-size: 12px; color: #6c757d; margin-top: 2px;">{{ $mod['propio'] ? 'Proyecto propio: sin cliente ni contrato de obra; se vende por inmueble.' : 'Obra contratada por un cliente.' }}</div>
                                </label>
                                @endforeach
                            </div>
                        </div>
                        @endif
                        <input type="hidden" id="modalidad" name="modalidad" value="{{ array_key_first($modalidades) }}">
                        
                        <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; margin-bottom: 20px;">
                            <div>
                                <label style="display: block; margin-bottom: 5px; font-weight: 600; color: #495057; font-size: 13px;">
                                    Código del Proyecto
                                </label>
                                <div style="display: flex;">
                                    <input type="text" class="form-control" id="codigo" name="codigo" value="{{ $codigo ?? '' }}" placeholder="PRO-{{ date('Y') }}-001" style="flex: 1; padding: 8px 12px; border: 1px solid #ced4da; border-radius: 4px; font-size: 14px;">
                                </div>
                                <small style="color: #6c757d;">Consecutivo automático PRO-AÑO-NÚMERO; si otra persona lo ocupa antes de guardar se asigna el siguiente.</small>
                            </div>
                            <div style="grid-column: span 2;">
                                <label style="display: block; margin-bottom: 5px; font-weight: 600; color: #495057; font-size: 13px;">
                                    Nombre del Proyecto <span style="color: #dc3545;">*</span>
                                </label>
                                <input type="text" class="form-control" id="nombre_proyecto" name="nombre_proyecto" placeholder="Ej: Torre Norte Corporativa" style="width: 100%; padding: 8px 12px; border: 1px solid #ced4da; border-radius: 4px; font-size: 14px;">
                            </div>
                        </div>

                        <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; margin-bottom: 20px;">
                            <div>
                                <label style="display: block; margin-bottom: 5px; font-weight: 600; color: #495057; font-size: 13px;">
                                    Tipo de Proyecto <span style="color: #dc3545;">*</span>
                                </label>
                                <select class="form-control" id="tipo_proyecto" name="tipo_proyecto" style="width: 100%; padding: 8px 12px; border: 1px solid #ced4da; border-radius: 4px; font-size: 14px;">
                                    <option value="">Seleccionar tipo...</option>
                                    <option value="construccion">Construcción</option>
                                    <option value="infraestructura">Infraestructura</option>
                                    <option value="industrial">Industrial</option>
                                    <option value="comercial">Comercial</option>
                                    <option value="residencial">Residencial</option>
                                    <option value="vialidad">Vialidad</option>
                                    <option value="desarrollo_habitacional">Desarrollo habitacional (lotes)</option>
                                    <option value="remodelacion">Remodelación</option>
                                    <option value="hidraulico">Hidráulico</option>
                                    <option value="energia">Energía</option>
                                </select>
                            </div>
                            <div>
                                <label style="display: block; margin-bottom: 5px; font-weight: 600; color: #495057; font-size: 13px;">Categoría</label>
                                <select class="form-control" id="categoria" name="categoria" style="width: 100%; padding: 8px 12px; border: 1px solid #ced4da; border-radius: 4px; font-size: 14px;">
                                    <option value="">Seleccionar categoría...</option>
                                    <option value="obra_nueva">Obra Nueva</option>
                                    <option value="remodelacion">Remodelación</option>
                                    <option value="ampliacion">Ampliación</option>
                                    <option value="mantenimiento">Mantenimiento</option>
                                </select>
                            </div>
                            <div>
                                <label style="display: block; margin-bottom: 5px; font-weight: 600; color: #495057; font-size: 13px;">
                                    Prioridad <span style="color: #dc3545;">*</span>
                                </label>
                                <select class="form-control" id="prioridad" name="prioridad" style="width: 100%; padding: 8px 12px; border: 1px solid #ced4da; border-radius: 4px; font-size: 14px;">
                                    <option value="">Seleccionar prioridad...</option>
                                    <option value="alta">Alta</option>
                                    <option value="media">Media</option>
                                    <option value="baja">Baja</option>
                                </select>
                            </div>
                        </div>

                        <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; margin-bottom: 20px;">
                            <div>
                                <label style="display: block; margin-bottom: 5px; font-weight: 600; color: #495057; font-size: 13px;">
                                    Unidad de Negocio <span style="color: #dc3545;">*</span>
                                </label>
                                <select class="form-control" id="unidad_negocio_id" name="unidad_negocio_id" style="width: 100%; padding: 8px 12px; border: 1px solid #ced4da; border-radius: 4px; font-size: 14px;">
                                    <option value="">Seleccionar unidad...</option>
                                    @foreach($unidades as $un)
                                        <option value="{{ $un->id }}" data-clave="{{ $un->clave }}">{{ $un->descripcion }}</option>
                                    @endforeach
                                </select>
                                <small style="color: #6c757d;">Agrupa el proyecto en el estado de resultados por unidad.</small>
                            </div>
                            <div>
                                <label style="display: block; margin-bottom: 5px; font-weight: 600; color: #495057; font-size: 13px;">
                                    Ubicación <span style="color: #dc3545;">*</span>
                                </label>
                                <input type="text" class="form-control" id="ubicacion" name="ubicacion" placeholder="Ej: Monterrey, NL" style="width: 100%; padding: 8px 12px; border: 1px solid #ced4da; border-radius: 4px; font-size: 14px;">
                            </div>
                            <div>
                                <label style="display: block; margin-bottom: 5px; font-weight: 600; color: #495057; font-size: 13px;">Dirección completa</label>
                                <input type="text" class="form-control" id="direccion" name="direccion" placeholder="Calle, número, colonia, código postal" style="width: 100%; padding: 8px 12px; border: 1px solid #ced4da; border-radius: 4px; font-size: 14px;">
                            </div>
                        </div>

                        <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px; margin-bottom: 20px;">
                            <div>
                                <label style="display: block; margin-bottom: 5px; font-weight: 600; color: #495057; font-size: 13px;">
                                    Fecha de Inicio Estimada <span style="color: #dc3545;">*</span>
                                </label>
                                <input type="date" class="form-control" id="fecha_inicio" name="fecha_inicio" style="width: 100%; padding: 8px 12px; border: 1px solid #ced4da; border-radius: 4px; font-size: 14px;">
                            </div>
                            <div>
                                <label style="display: block; margin-bottom: 5px; font-weight: 600; color: #495057; font-size: 13px;">
                                    Fecha de Fin Estimada <span style="color: #dc3545;">*</span>
                                </label>
                                <input type="date" class="form-control" id="fecha_fin" name="fecha_fin" style="width: 100%; padding: 8px 12px; border: 1px solid #ced4da; border-radius: 4px; font-size: 14px;">
                            </div>
                        </div>

                        <div style="margin-bottom: 20px;">
                            <label style="display: block; margin-bottom: 5px; font-weight: 600; color: #495057; font-size: 13px;">Descripción del Proyecto</label>
                            <textarea class="form-control" id="descripcion" name="descripcion" rows="4" placeholder="Describa el alcance del proyecto, objetivos principales, etc." style="width: 100%; padding: 8px 12px; border: 1px solid #ced4da; border-radius: 4px; font-size: 14px; resize: vertical;"></textarea>
                        </div>

                        <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px;">
                            <div>
                                <label style="display: block; margin-bottom: 5px; font-weight: 600; color: #495057; font-size: 13px;">Estado Inicial</label>
                                <select class="form-control" id="estado_inicial" name="estado_inicial" style="width: 100%; padding: 8px 12px; border: 1px solid #ced4da; border-radius: 4px; font-size: 14px;">
                                    <option value="pendiente" selected>Pendiente</option>
                                    <option value="activo">Activo</option>
                                    <option value="en_curso">En Curso</option>
                                    <option value="en_espera">En Espera</option>
                                </select>
                            </div>
                            <div>
                                <label style="display: block; margin-bottom: 5px; font-weight: 600; color: #495057; font-size: 13px;">Moneda</label>
                                <select class="form-control" id="moneda" name="moneda" style="width: 100%; padding: 8px 12px; border: 1px solid #ced4da; border-radius: 4px; font-size: 14px;">
                                    <option value="MXN">MXN - Peso Mexicano</option>
                                    <option value="USD">USD - Dólar Americano</option>
                                    <option value="EUR">EUR - Euro</option>
                                </select>
                            </div>
                            <div>
                                <label style="display: block; margin-bottom: 5px; font-weight: 600; color: #495057; font-size: 13px;">Tipo de Cambio</label>
                                <input type="number" class="form-control" id="tipo_cambio" name="tipo_cambio" placeholder="1.00" step="0.01" value="1.00" style="width: 100%; padding: 8px 12px; border: 1px solid #ced4da; border-radius: 4px; font-size: 14px;">
                            </div>
                        </div>
                    </div>

                    <!-- SECCIÓN 2: CLIENTE Y CONTRATO -->
                    <div id="tab-cliente" class="tab-content" style="display: none;">
                        <h3 style="color: #083CAE; font-size: 18px; margin-bottom: 20px; font-weight: 600;">
                            <i class="fas fa-building"></i> Información del Cliente y Contrato
                        </h3>
                        <div id="avisoPropio" style="display: none; margin-bottom: 20px; padding: 12px 16px; background: #e8f5e9; border: 1px solid #a5d6a7; border-radius: 8px; color: #1b5e20; font-size: 14px;">
                            <i class="fas fa-home"></i> <b>Proyecto propio:</b> el cliente es la propia empresa (<span id="avisoPropioEmpresa"></span>) y no hay contrato de obra.
                            Esta sección es opcional: los compradores se registrarán por cada inmueble al venderlo. Puedes pasar al siguiente paso.
                        </div>

                        <div style="background-color: #f8f9fa; padding: 20px; border-radius: 8px; margin-bottom: 25px;">
                            <div style="display: flex; gap: 15px; align-items: center; flex-wrap: wrap;">
                                <div style="flex: 1; min-width: 200px;">
                                    <label style="display: block; margin-bottom: 5px; font-weight: 600; color: #495057; font-size: 13px;">Buscar cliente existente</label>
                                    <div style="display: flex;">
                                        <input type="text" class="form-control" id="buscar_cliente" placeholder="Razón social, nombre comercial o RFC" style="flex: 1; padding: 8px 12px; border: 1px solid #ced4da; border-radius: 4px 0 0 4px; font-size: 14px;">
                                        <button type="button" id="btnBuscarCliente" style="padding: 8px 15px; background-color: #6c757d; color: white; border: none; border-radius: 0 4px 4px 0; cursor: pointer;">
                                            <i class="fas fa-search"></i>
                                        </button>
                                    </div>
                                </div>
                                <div style="color: #6c757d;">o</div>
                                <div>
                                    <button type="button" id="btnNuevoCliente" style="padding: 8px 15px; background-color: white; border: 2px solid #083CAE; color: #083CAE; border-radius: 4px; cursor: pointer; font-weight: 600;">
                                        <i class="fas fa-user-plus"></i> Nuevo Cliente
                                    </button>
                                </div>
                            </div>
                            <div id="resultadosClientes" style="display: none; margin-top: 12px; background: white; border: 1px solid #dee2e6; border-radius: 6px; max-height: 260px; overflow-y: auto;"></div>
                            <input type="hidden" id="contacto_id" name="contacto_id">
                            <div id="clienteLigado" style="display: none; margin-top: 12px; padding: 10px 14px; background: #e8f5e9; border: 1px solid #a5d6a7; border-radius: 6px; font-size: 13px; color: #1b5e20;">
                                <i class="fas fa-link"></i> Ligado al cliente del catálogo: <b id="clienteLigadoNombre"></b>
                                <button type="button" id="btnQuitarCliente" style="margin-left: 10px; background: none; border: none; color: #c62828; cursor: pointer; font-size: 12px; text-decoration: underline;">Quitar</button>
                            </div>
                            <div id="clienteNuevoAviso" style="display: none; margin-top: 12px; padding: 10px 14px; background: #fff8e1; border: 1px solid #ffe082; border-radius: 6px; font-size: 13px; color: #795548;">
                                <i class="fas fa-info-circle"></i> Cliente nuevo: al guardar el proyecto activo se dará de alta en el catálogo de contactos (si su RFC ya existe, se liga al existente).
                            </div>
                        </div>

                        <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; margin-bottom: 20px;">
                            <div>
                                <label style="display: block; margin-bottom: 5px; font-weight: 600; color: #495057; font-size: 13px;">
                                    Nombre/Razón Social <span style="color: #dc3545;">*</span>
                                </label>
                                <input type="text" class="form-control" id="cliente_nombre" name="cliente_nombre" placeholder="Nombre del cliente" style="width: 100%; padding: 8px 12px; border: 1px solid #ced4da; border-radius: 4px; font-size: 14px;">
                            </div>
                            <div>
                                <label style="display: block; margin-bottom: 5px; font-weight: 600; color: #495057; font-size: 13px;">
                                    RFC <span style="color: #dc3545;">*</span>
                                </label>
                                <input type="text" class="form-control" id="cliente_rfc" name="cliente_rfc" placeholder="XXX000000XXX" style="width: 100%; padding: 8px 12px; border: 1px solid #ced4da; border-radius: 4px; font-size: 14px;">
                            </div>
                            <div>
                                <label style="display: block; margin-bottom: 5px; font-weight: 600; color: #495057; font-size: 13px;">Email</label>
                                <input type="email" class="form-control" id="cliente_email" name="cliente_email" placeholder="cliente@ejemplo.com" style="width: 100%; padding: 8px 12px; border: 1px solid #ced4da; border-radius: 4px; font-size: 14px;">
                            </div>
                        </div>

                        <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; margin-bottom: 20px;">
                            <div>
                                <label style="display: block; margin-bottom: 5px; font-weight: 600; color: #495057; font-size: 13px;">Teléfono</label>
                                <input type="text" class="form-control" id="cliente_telefono" name="cliente_telefono" placeholder="(81) 1234-5678" style="width: 100%; padding: 8px 12px; border: 1px solid #ced4da; border-radius: 4px; font-size: 14px;">
                            </div>
                            <div>
                                <label style="display: block; margin-bottom: 5px; font-weight: 600; color: #495057; font-size: 13px;">Contacto</label>
                                <input type="text" class="form-control" id="cliente_contacto" name="cliente_contacto" placeholder="Nombre del contacto" style="width: 100%; padding: 8px 12px; border: 1px solid #ced4da; border-radius: 4px; font-size: 14px;">
                            </div>
                            <div>
                                <label style="display: block; margin-bottom: 5px; font-weight: 600; color: #495057; font-size: 13px;">Cargo del contacto</label>
                                <input type="text" class="form-control" id="cliente_cargo" name="cliente_cargo" placeholder="Ej: Gerente de Proyectos" style="width: 100%; padding: 8px 12px; border: 1px solid #ced4da; border-radius: 4px; font-size: 14px;">
                            </div>
                        </div>

                        <h3 style="color: #083CAE; font-size: 16px; margin: 10px 0 15px; font-weight: 600;">
                            <i class="fas fa-file-invoice"></i> Datos Fiscales del Cliente
                        </h3>
                        <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; margin-bottom: 20px;">
                            <div>
                                <label style="display: block; margin-bottom: 5px; font-weight: 600; color: #495057; font-size: 13px;">Régimen Fiscal <span style="color: #dc3545;">*</span></label>
                                <select class="form-control" id="cliente_regimen_fiscal" name="cliente_regimen_fiscal" style="width: 100%; padding: 8px 12px; border: 1px solid #ced4da; border-radius: 4px; font-size: 14px;">
                                    <option value="">Seleccionar...</option>
                                    @foreach($regimenes as $clave => $nombre)<option value="{{ $clave }}">{{ $clave }} - {{ $nombre }}</option>@endforeach
                                </select>
                            </div>
                            <div>
                                <label style="display: block; margin-bottom: 5px; font-weight: 600; color: #495057; font-size: 13px;">Uso de CFDI <span style="color: #dc3545;">*</span></label>
                                <select class="form-control" id="cliente_uso_cfdi" name="cliente_uso_cfdi" style="width: 100%; padding: 8px 12px; border: 1px solid #ced4da; border-radius: 4px; font-size: 14px;">
                                    <option value="">Seleccionar...</option>
                                    @foreach($usosCfdi as $clave => $nombre)<option value="{{ $clave }}">{{ $clave }} - {{ $nombre }}</option>@endforeach
                                </select>
                            </div>
                            <div>
                                <label style="display: block; margin-bottom: 5px; font-weight: 600; color: #495057; font-size: 13px;">Forma de Pago (SAT)</label>
                                <select class="form-control" id="cliente_forma_pago" name="cliente_forma_pago" style="width: 100%; padding: 8px 12px; border: 1px solid #ced4da; border-radius: 4px; font-size: 14px;">
                                    <option value="">Seleccionar...</option>
                                    @foreach($formasPagoSat as $clave => $nombre)<option value="{{ $clave }}">{{ $clave }} - {{ $nombre }}</option>@endforeach
                                </select>
                            </div>
                            <div>
                                <label style="display: block; margin-bottom: 5px; font-weight: 600; color: #495057; font-size: 13px;">Método de Pago</label>
                                <select class="form-control" id="cliente_metodo_pago" name="cliente_metodo_pago" style="width: 100%; padding: 8px 12px; border: 1px solid #ced4da; border-radius: 4px; font-size: 14px;">
                                    <option value="">Seleccionar...</option>
                                    <option value="PPD">PPD - Pago en parcialidades o diferido</option>
                                    <option value="PUE">PUE - Pago en una sola exhibición</option>
                                </select>
                            </div>
                        </div>
                        <div style="margin-bottom: 25px;">
                            <label style="display: block; margin-bottom: 5px; font-weight: 600; color: #495057; font-size: 13px;">Domicilio Fiscal</label>
                            <input type="text" class="form-control" id="cliente_direccion" name="cliente_direccion" placeholder="Calle, número, colonia, CP, municipio, estado" style="width: 100%; padding: 8px 12px; border: 1px solid #ced4da; border-radius: 4px; font-size: 14px;">
                        </div>

                        <h3 style="color: #083CAE; font-size: 16px; margin: 30px 0 20px; font-weight: 600;">
                            <i class="fas fa-file-signature"></i> Datos del Contrato
                        </h3>

                        <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; margin-bottom: 20px;">
                            <div>
                                <label style="display: block; margin-bottom: 5px; font-weight: 600; color: #495057; font-size: 13px;">
                                    Número de Contrato <span style="color: #dc3545;">*</span>
                                </label>
                                <input type="text" class="form-control" id="numero_contrato" name="numero_contrato" placeholder="CON-2025-001" style="width: 100%; padding: 8px 12px; border: 1px solid #ced4da; border-radius: 4px; font-size: 14px;">
                            </div>
                            <div>
                                <label style="display: block; margin-bottom: 5px; font-weight: 600; color: #495057; font-size: 13px;">Fecha de Firma</label>
                                <input type="date" class="form-control" id="fecha_firma" name="fecha_firma" style="width: 100%; padding: 8px 12px; border: 1px solid #ced4da; border-radius: 4px; font-size: 14px;">
                            </div>
                            <div>
                                <label style="display: block; margin-bottom: 5px; font-weight: 600; color: #495057; font-size: 13px;">Tipo de Contrato</label>
                                <select class="form-control" id="tipo_contrato" name="tipo_contrato" style="width: 100%; padding: 8px 12px; border: 1px solid #ced4da; border-radius: 4px; font-size: 14px;">
                                    <option value="">Seleccionar...</option>
                                    <option value="obra_determinada">Obra Determinada</option>
                                    <option value="precios_unitarios">Precios Unitarios</option>
                                    <option value="administracion">Administración</option>
                                    <option value="mixto">Mixto</option>
                                </select>
                            </div>
                        </div>

                        <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px;">
                            <div>
                                <label style="display: block; margin-bottom: 5px; font-weight: 600; color: #495057; font-size: 13px;">Forma de Pago</label>
                                <select class="form-control" id="forma_pago" name="forma_pago" style="width: 100%; padding: 8px 12px; border: 1px solid #ced4da; border-radius: 4px; font-size: 14px;">
                                    <option value="">Seleccionar...</option>
                                    <option value="anticipo">Anticipo + Estimaciones</option>
                                    <option value="estimaciones">Solo Estimaciones</option>
                                    <option value="porcentaje_avance">Porcentaje de Avance</option>
                                    <option value="hito">Por Hitos</option>
                                </select>
                            </div>
                            <div>
                                <label style="display: block; margin-bottom: 5px; font-weight: 600; color: #495057; font-size: 13px;">Plazo de Pago (días)</label>
                                <input type="number" class="form-control" id="plazo_pago" name="plazo_pago" placeholder="30" style="width: 100%; padding: 8px 12px; border: 1px solid #ced4da; border-radius: 4px; font-size: 14px;">
                            </div>
                        </div>
                    </div>

                    <!-- SECCIÓN 3: RESPONSABLE Y EQUIPO - CORREGIDO -->
                    <div id="tab-responsable" class="tab-content" style="display: none;">
                        <h3 style="color: #083CAE; font-size: 18px; margin-bottom: 20px; font-weight: 600;">
                            <i class="fas fa-user-tie"></i> Responsable del Proyecto
                        </h3>

                        <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; margin-bottom: 30px;">
                            <div>
                                <label style="display: block; margin-bottom: 5px; font-weight: 600; color: #495057; font-size: 13px;">
                                    Responsable <span style="color: #dc3545;">*</span>
                                </label>
                                <select class="form-control" id="responsable" name="responsable" style="width: 100%; padding: 8px 12px; border: 1px solid #ced4da; border-radius: 4px; font-size: 14px;">
                                    <option value="">Seleccionar responsable...</option>
                                    @if(isset($usuarios) && $usuarios->count() > 0)
                                        @foreach($usuarios as $usuario)
                                            <option value="{{ $usuario->id }}">{{ $usuario->name }}{{ $usuario->rol ? ' · ' . $usuario->rol : '' }}{{ $usuario->estatus !== 'Activo' ? ' (inactivo)' : '' }}</option>
                                        @endforeach
                                    @else
                                        <option value="" disabled>No hay usuarios disponibles</option>
                                    @endif
                                </select>
                            </div>
                            <div>
                                <label style="display: block; margin-bottom: 5px; font-weight: 600; color: #495057; font-size: 13px;">Cargo (rol en el sistema)</label>
                                <input type="text" class="form-control" id="cargo_responsable" name="cargo_responsable" readonly style="width: 100%; padding: 8px 12px; border: 1px solid #ced4da; border-radius: 4px; font-size: 14px; background-color: #e9ecef;">
                            </div>
                            <div>
                                <label style="display: block; margin-bottom: 5px; font-weight: 600; color: #495057; font-size: 13px;">Email</label>
                                <input type="email" class="form-control" id="email_responsable" name="email_responsable" readonly style="width: 100%; padding: 8px 12px; border: 1px solid #ced4da; border-radius: 4px; font-size: 14px; background-color: #e9ecef;">
                            </div>
                        </div>

                        <h3 style="color: #083CAE; font-size: 18px; margin: 30px 0 20px; font-weight: 600;">
                            <i class="fas fa-users"></i> Equipo del Proyecto
                        </h3>

                        <div style="margin-bottom: 20px;">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; flex-wrap: wrap; gap: 10px;">
                                <h4 style="font-size: 15px; font-weight: 600; color: #495057; margin: 0;">Miembros del Equipo</h4>
                                <small style="color: #6c757d;">Elige un usuario del sistema (recibirá avisos y tareas del proyecto) o captura una persona externa.</small>
                            </div>
                            <div style="display: grid; grid-template-columns: 2fr 2fr 1.5fr 1.5fr 0.8fr auto; gap: 10px; align-items: end; margin-bottom: 15px; background: #f8f9fa; padding: 12px; border-radius: 8px;">
                                <div>
                                    <label style="display: block; margin-bottom: 5px; font-weight: 600; color: #495057; font-size: 13px;">Persona</label>
                                    <select id="miembro_usuario" class="form-control" style="width: 100%; padding: 8px 12px; border: 1px solid #ced4da; border-radius: 4px; font-size: 14px;">
                                        <option value="">Persona externa…</option>
                                        @foreach($usuarios as $usuario)<option value="{{ $usuario->id }}">{{ $usuario->name }}{{ $usuario->rol ? ' · ' . $usuario->rol : '' }}</option>@endforeach
                                    </select>
                                    <input type="text" id="miembro_nombre" class="form-control" placeholder="Nombre de la persona externa" style="width: 100%; padding: 8px 12px; border: 1px solid #ced4da; border-radius: 4px; font-size: 14px; margin-top: 6px;">
                                </div>
                                <div>
                                    <label style="display: block; margin-bottom: 5px; font-weight: 600; color: #495057; font-size: 13px;">Rol en el proyecto</label>
                                    <input type="text" id="miembro_rol" list="rolesEquipo" class="form-control" placeholder="Ej: Residente de obra" style="width: 100%; padding: 8px 12px; border: 1px solid #ced4da; border-radius: 4px; font-size: 14px;">
                                    <datalist id="rolesEquipo">
                                        <option value="Superintendente"><option value="Residente de obra"><option value="Supervisor"><option value="Administrador de obra">
                                        <option value="Comprador"><option value="Almacenista"><option value="Topógrafo"><option value="Seguridad e higiene"><option value="Control de costos">
                                    </datalist>
                                </div>
                                <div>
                                    <label style="display: block; margin-bottom: 5px; font-weight: 600; color: #495057; font-size: 13px;">Departamento</label>
                                    <input type="text" id="miembro_departamento" class="form-control" placeholder="General" style="width: 100%; padding: 8px 12px; border: 1px solid #ced4da; border-radius: 4px; font-size: 14px;">
                                </div>
                                <div>
                                    <label style="display: block; margin-bottom: 5px; font-weight: 600; color: #495057; font-size: 13px;">Dedicación (%)</label>
                                    <input type="number" id="miembro_dedicacion" class="form-control" value="100" min="1" max="100" style="width: 100%; padding: 8px 12px; border: 1px solid #ced4da; border-radius: 4px; font-size: 14px;">
                                </div>
                                <div></div>
                                <div>
                                    <button type="button" id="btnAgregarMiembro" style="padding: 8px 15px; background-color: #083CAE; color: white; border: none; border-radius: 4px; cursor: pointer; font-weight: 600; white-space: nowrap;">
                                        <i class="fas fa-user-plus"></i> Agregar
                                    </button>
                                </div>
                            </div>

                            <div class="table-responsive" style="border: 1px solid #dee2e6; border-radius: 8px; overflow-x: auto;">
                                <table class="table" style="width: 100%; font-size: 13px; min-width: 500px;">
                                    <thead style="background-color: #f8f9fa;">
                                        <tr>
                                            <th style="padding: 10px;">Nombre</th>
                                            <th style="padding: 10px;">Rol</th>
                                            <th style="padding: 10px;">Departamento</th>
                                            <th style="padding: 10px;">Dedicación</th>
                                            <th style="padding: 10px;">Acciones</th>
                                        </tr>
                                    </thead>
                                    <tbody id="equipoBody">
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- SECCIÓN 4: FINANCIERO -->
                    <div id="tab-financiero" class="tab-content" style="display: none;">
                        <h3 style="color: #083CAE; font-size: 18px; margin-bottom: 20px; font-weight: 600;">
                            <i class="fas fa-calculator"></i> Datos Financieros del Proyecto
                        </h3>

                        <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; margin-bottom: 20px;">
                            <div>
                                <label style="display: block; margin-bottom: 5px; font-weight: 600; color: #495057; font-size: 13px;">
                                    Presupuesto Total <span style="color: #dc3545;">*</span>
                                </label>
                                <div style="display: flex;">
                                    <span style="background-color: #e9ecef; padding: 8px 12px; border: 1px solid #ced4da; border-right: none; border-radius: 4px 0 0 4px;">$</span>
                                    <input type="number" class="form-control" id="presupuesto_total" name="presupuesto_total" placeholder="0.00" step="0.01" style="flex: 1; padding: 8px 12px; border: 1px solid #ced4da; border-radius: 0 4px 4px 0; font-size: 14px;">
                                </div>
                            </div>
                            <div>
                                <label style="display: block; margin-bottom: 5px; font-weight: 600; color: #495057; font-size: 13px;">Anticipo (%)</label>
                                <div style="display: flex;">
                                    <input type="number" class="form-control" id="anticipo" name="anticipo" placeholder="0" step="1" min="0" max="100" style="flex: 1; padding: 8px 12px; border: 1px solid #ced4da; border-radius: 4px 0 0 4px; font-size: 14px;">
                                    <span style="background-color: #e9ecef; padding: 8px 12px; border: 1px solid #ced4da; border-left: none; border-radius: 0 4px 4px 0;">%</span>
                                </div>
                            </div>
                            <div>
                                <label style="display: block; margin-bottom: 5px; font-weight: 600; color: #495057; font-size: 13px;">Monto Anticipo</label>
                                <div style="display: flex;">
                                    <span style="background-color: #e9ecef; padding: 8px 12px; border: 1px solid #ced4da; border-right: none; border-radius: 4px 0 0 4px;">$</span>
                                    <input type="text" class="form-control" id="monto_anticipo" readonly value="$0.00" style="flex: 1; padding: 8px 12px; border: 1px solid #ced4da; border-radius: 0 4px 4px 0; font-size: 14px; background-color: #e9ecef;">
                                </div>
                            </div>
                        </div>

                        <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; margin-bottom: 20px;">
                            <div>
                                <label style="display: block; margin-bottom: 5px; font-weight: 600; color: #495057; font-size: 13px;">Margen Estimado (%)</label>
                                <div style="display: flex;">
                                    <input type="number" class="form-control" id="margen" name="margen" placeholder="25" step="0.1" min="0" max="100" style="flex: 1; padding: 8px 12px; border: 1px solid #ced4da; border-radius: 4px 0 0 4px; font-size: 14px;">
                                    <span style="background-color: #e9ecef; padding: 8px 12px; border: 1px solid #ced4da; border-left: none; border-radius: 0 4px 4px 0;">%</span>
                                </div>
                            </div>
                            <div>
                                <label style="display: block; margin-bottom: 5px; font-weight: 600; color: #495057; font-size: 13px;">Utilidad Estimada</label>
                                <div style="display: flex;">
                                    <span style="background-color: #e9ecef; padding: 8px 12px; border: 1px solid #ced4da; border-right: none; border-radius: 4px 0 0 4px;">$</span>
                                    <input type="text" class="form-control" id="utilidad" readonly value="$0.00" style="flex: 1; padding: 8px 12px; border: 1px solid #ced4da; border-radius: 0 4px 4px 0; font-size: 14px; background-color: #e9ecef;">
                                </div>
                            </div>
                            <div>
                                <label style="display: block; margin-bottom: 5px; font-weight: 600; color: #495057; font-size: 13px;">Fondo de Reserva</label>
                                <div style="display: flex;">
                                    <span style="background-color: #e9ecef; padding: 8px 12px; border: 1px solid #ced4da; border-right: none; border-radius: 4px 0 0 4px;">$</span>
                                    <input type="number" class="form-control" id="fondo_reserva" name="fondo_reserva" placeholder="0.00" step="0.01" style="flex: 1; padding: 8px 12px; border: 1px solid #ced4da; border-radius: 0 4px 4px 0; font-size: 14px;">
                                </div>
                            </div>
                        </div>

                        <h3 style="color: #083CAE; font-size: 16px; margin: 30px 0 20px; font-weight: 600;">
                            <i class="fas fa-chart-line"></i> Estimación de Costos
                        </h3>

                        <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; margin-bottom: 30px;">
                            <div>
                                <label style="display: block; margin-bottom: 5px; font-weight: 600; color: #495057; font-size: 13px;">Costo de Materiales</label>
                                <div style="display: flex;">
                                    <span style="background-color: #e9ecef; padding: 8px 12px; border: 1px solid #ced4da; border-right: none; border-radius: 4px 0 0 4px;">$</span>
                                    <input type="number" class="form-control costo-input" data-costo="materiales" placeholder="0.00" style="flex: 1; padding: 8px 12px; border: 1px solid #ced4da; border-radius: 0 4px 4px 0; font-size: 14px;">
                                </div>
                            </div>
                            <div>
                                <label style="display: block; margin-bottom: 5px; font-weight: 600; color: #495057; font-size: 13px;">Costo de Mano de Obra</label>
                                <div style="display: flex;">
                                    <span style="background-color: #e9ecef; padding: 8px 12px; border: 1px solid #ced4da; border-right: none; border-radius: 4px 0 0 4px;">$</span>
                                    <input type="number" class="form-control costo-input" data-costo="mano_obra" placeholder="0.00" style="flex: 1; padding: 8px 12px; border: 1px solid #ced4da; border-radius: 0 4px 4px 0; font-size: 14px;">
                                </div>
                            </div>
                            <div>
                                <label style="display: block; margin-bottom: 5px; font-weight: 600; color: #495057; font-size: 13px;">Costo de Maquinaria</label>
                                <div style="display: flex;">
                                    <span style="background-color: #e9ecef; padding: 8px 12px; border: 1px solid #ced4da; border-right: none; border-radius: 4px 0 0 4px;">$</span>
                                    <input type="number" class="form-control costo-input" data-costo="maquinaria" placeholder="0.00" style="flex: 1; padding: 8px 12px; border: 1px solid #ced4da; border-radius: 0 4px 4px 0; font-size: 14px;">
                                </div>
                            </div>
                            <div>
                                <label style="display: block; margin-bottom: 5px; font-weight: 600; color: #495057; font-size: 13px;">Gastos Indirectos</label>
                                <div style="display: flex;">
                                    <span style="background-color: #e9ecef; padding: 8px 12px; border: 1px solid #ced4da; border-right: none; border-radius: 4px 0 0 4px;">$</span>
                                    <input type="number" class="form-control costo-input" data-costo="gastos_indirectos" placeholder="0.00" style="flex: 1; padding: 8px 12px; border: 1px solid #ced4da; border-radius: 0 4px 4px 0; font-size: 14px;">
                                </div>
                            </div>
                        </div>
                        <div id="resumenCostos" style="padding: 14px 18px; border-radius: 8px; background: #f8f9fa; border: 1px solid #dee2e6; font-size: 14px;"></div>
                    </div>

                    <!-- SECCIÓN 5: DOCUMENTOS -->
                    <div id="tab-documentos" class="tab-content" style="display: none;">
                        <h3 style="color: #083CAE; font-size: 18px; margin-bottom: 20px; font-weight: 600;">
                            <i class="fas fa-upload"></i> Carga de Documentos
                        </h3>

                        <p style="font-size: 13px; color: #6c757d; margin: -10px 0 15px;">Máximo {{ $maxDocMb }} MB por archivo. Formatos: PDF, Word, Excel, DWG/DXF, imágenes, ZIP. Los archivos se suben al guardar el proyecto.</p>
                        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(190px, 1fr)); gap: 15px; margin-bottom: 30px;">
                            @php $iconosDoc = ['contrato' => 'fa-file-contract', 'anexos' => 'fa-file-pdf', 'planos' => 'fa-drafting-compass', 'presupuesto' => 'fa-file-invoice-dollar', 'programa' => 'fa-calendar-alt']; @endphp
                            @foreach($tiposDocumento as $tipoDoc => $nombreDoc)
                            <div class="upload-area" data-tipo="{{ $tipoDoc }}" style="border: 2px dashed #ced4da; border-radius: 8px; padding: 20px 12px; text-align: center; background-color: #f8f9fa; cursor: pointer; transition: all 0.3s;">
                                <i class="fas {{ $iconosDoc[$tipoDoc] ?? 'fa-file' }}" style="font-size: 36px; color: #083CAE; margin-bottom: 10px;"></i>
                                <h4 style="font-size: 14px; margin-bottom: 6px;">{{ $nombreDoc }}</h4>
                                <p style="font-size: 12px; color: #6c757d; margin: 0;">Arrastra o haz clic</p>
                                <span class="doc-contador" data-tipo="{{ $tipoDoc }}" style="display: inline-block; margin-top: 8px; font-size: 11px; color: #2e7d32;"></span>
                                <input type="file" class="file-input" data-tipo="{{ $tipoDoc }}" multiple accept=".pdf,.doc,.docx,.xls,.xlsx,.csv,.dwg,.dxf,.jpg,.jpeg,.png,.zip,.rar,.mpp" style="display: none;">
                            </div>
                            @endforeach
                        </div>

                        <div id="listaDocumentos" style="margin-top: 30px;">
                            <h3 style="color: #083CAE; font-size: 16px; margin-bottom: 20px; font-weight: 600;">
                                <i class="fas fa-list"></i> Documentos Cargados
                            </h3>
                            <div class="table-responsive" style="border: 1px solid #dee2e6; border-radius: 8px; overflow-x: auto;">
                                <table class="table" style="width: 100%; font-size: 13px; min-width: 500px;">
                                    <thead style="background-color: #f8f9fa;">
                                        <tr>
                                            <th style="padding: 10px;">Tipo</th>
                                            <th style="padding: 10px;">Nombre</th>
                                            <th style="padding: 10px;">Tamaño</th>
                                            <th style="padding: 10px;">Acciones</th>
                                        </tr>
                                    </thead>
                                    <tbody id="documentosBody">
                                        <tr>
                                            <td colspan="4" style="text-align: center; padding: 20px;">No hay documentos cargados</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- Botones de acción -->
                    <div style="display: flex; justify-content: space-between; margin-top: 30px; padding-top: 20px; border-top: 1px solid #dee2e6; flex-wrap: wrap; gap: 10px;">
                        <div>
                            <button type="button" id="btnGuardarBorrador" style="padding: 12px 25px; background-color: white; border: 2px solid #6c757d; color: #6c757d; border-radius: 4px; cursor: pointer; font-weight: 600;">
                                <i class="fas fa-save"></i> Guardar Borrador
                            </button>
                            <button type="button" id="btnCancelar" style="padding: 12px 25px; background-color: white; border: 2px solid #dc3545; color: #dc3545; border-radius: 4px; cursor: pointer; font-weight: 600;">
                                <i class="fas fa-times"></i> Cancelar
                            </button>
                        </div>
                        <div>
                            <button type="button" id="btnAnterior" style="padding: 12px 25px; background-color: white; border: 2px solid #083CAE; color: #083CAE; border-radius: 4px; cursor: pointer; font-weight: 600; display: none;">
                                <i class="fas fa-arrow-left"></i> Anterior
                            </button>
                            <button type="button" id="btnSiguiente" style="padding: 12px 30px; background-color: #083CAE; color: white; border: none; border-radius: 4px; cursor: pointer; font-weight: 600;">
                                Siguiente <i class="fas fa-arrow-right"></i>
                            </button>
                            <button type="button" id="btnGuardar" style="padding: 12px 30px; background-color: #28a745; color: white; border: none; border-radius: 4px; cursor: pointer; font-weight: 600; display: none;">
                                <i class="fas fa-check"></i> Guardar Proyecto
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </section>
</div>

<div id="modalResultado" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,.45); z-index: 100000; align-items: center; justify-content: center; padding: 20px;">
    <div style="background: white; border-radius: 12px; max-width: 560px; width: 100%; box-shadow: 0 20px 50px rgba(0,0,0,.3); overflow: hidden;">
        <div style="padding: 20px 24px; background: #e8f5e9; border-bottom: 1px solid #c8e6c9;">
            <h3 id="resultadoTitulo" style="margin: 0; color: #1b5e20; font-size: 20px; font-weight: 700;"></h3>
            <div id="resultadoProyecto" style="margin-top: 4px; color: #2e7d32; font-size: 14px;"></div>
        </div>
        <div style="padding: 18px 24px; font-size: 14px; color: #37474f;">
            <ul id="resultadoAvisos" style="margin: 0 0 12px 18px; padding: 0;"></ul>
            <div id="resultadoPendientesBox">
                <div style="font-weight: 600; margin-bottom: 6px;">Siguientes pasos (quedaron como tareas en tu bandeja):</div>
                <ul id="resultadoPendientes" style="margin: 0 0 0 18px; padding: 0;"></ul>
            </div>
        </div>
        <div id="resultadoBotones" style="padding: 14px 24px 20px; display: flex; flex-wrap: wrap; gap: 8px; justify-content: flex-end;"></div>
    </div>
</div>

<style>
    .campo-error { border-color: #dc3545 !important; box-shadow: 0 0 0 3px rgba(220,53,69,.12) !important; }
    .tab-content {
        animation: fadeIn 0.3s ease;
    }
    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(10px); }
        to { opacity: 1; transform: translateY(0); }
    }
    .tab-btn {
        transition: all 0.3s ease;
    }
    .tab-btn:hover {
        opacity: 0.9;
        transform: translateY(-2px);
    }
    .tab-btn.active {
        background-color: #083CAE !important;
        color: white !important;
    }
    .form-control:focus {
        outline: none;
        border-color: #083CAE;
        box-shadow: 0 0 0 3px rgba(8, 60, 174, 0.1);
    }
    .upload-area:hover {
        border-color: #083CAE !important;
        background-color: #e8f0fe !important;
    }
    @media (max-width: 768px) {
        div[style*="grid-template-columns"] {
            grid-template-columns: 1fr !important;
        }
        .tab-btn {
            padding: 10px 15px !important;
            font-size: 12px !important;
        }
        .progress-step .step-label {
            font-size: 10px !important;
        }
        .progress-step .step-circle {
            width: 28px !important;
            height: 28px !important;
            font-size: 12px !important;
        }
    }
</style>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

@php
    $usuariosJs = $usuarios->mapWithKeys(fn ($u) => [(string) $u->id => ['name' => $u->name, 'rol' => $u->rol, 'email' => $u->email]])->all();
@endphp
<script>
document.addEventListener('DOMContentLoaded', function() {
    let currentTab = 1;
    const totalTabs = 5;
    let equipoMiembros = [];
    let documentosCargados = [];
    // Modo edición (/proyectos/{id}/edit): datos del proyecto a precargar; null en el alta.
    const EDICION = @json($datosEdicion ?? null);
    const USUARIOS = @json((object) $usuariosJs);
    const TIPOS_DOC = @json($tiposDocumento);
    const MAX_DOC = {{ (int) $maxDocMb }} * 1024 * 1024;
    const MAX_ENVIO = 75 * 1024 * 1024;
    const EXTENSIONES = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'csv', 'dwg', 'dxf', 'jpg', 'jpeg', 'png', 'zip', 'rar', 'mpp'];
    const URL_BUSCAR_CLIENTE = @json(route('proyectos.buscar-cliente'));
    const URL_GUARDAR = EDICION ? `/proyectos/${EDICION.id}` : @json(route('proyectos.store'));
    const CSRF = document.querySelector('meta[name="csrf-token"]')?.content;
    let documentosExistentes = EDICION ? (EDICION.documentos || []) : [];
    let clienteLigado = null;
    let llegoAlFinal = false;

    const $ = id => document.getElementById(id);
    const tabs = document.querySelectorAll('.tab-content');
    const tabButtons = document.querySelectorAll('.tab-btn');
    const btnAnterior = $('btnAnterior');
    const btnSiguiente = $('btnSiguiente');
    const btnGuardar = $('btnGuardar');
    const btnGuardarBorrador = $('btnGuardarBorrador');
    const btnCancelar = $('btnCancelar');
    const progressBar = document.querySelector('.progress-bar-fill');
    const progressSteps = document.querySelectorAll('.progress-step');
    const TAB_IDS = ['tab-generales', 'tab-cliente', 'tab-responsable', 'tab-financiero', 'tab-documentos'];

    // ------------------------------------------------------------ navegación
    function cambiarTab(tabIndex) {
        tabs.forEach(tab => tab.style.display = 'none');
        $(TAB_IDS[tabIndex - 1]).style.display = 'block';

        tabButtons.forEach((btn, index) => {
            const activo = index + 1 === tabIndex;
            btn.classList.toggle('active', activo);
            btn.style.backgroundColor = activo ? '#083CAE' : '#e9ecef';
            btn.style.color = activo ? 'white' : '#495057';
        });
        if (progressBar) progressBar.style.width = `${(tabIndex / totalTabs) * 100}%`;
        progressSteps.forEach((step, index) => {
            const circle = step.querySelector('.step-circle');
            const label = step.querySelector('.step-label');
            const hecho = index + 1 <= tabIndex;
            circle.style.backgroundColor = hecho ? '#083CAE' : '#e9ecef';
            circle.style.color = hecho ? 'white' : '#6c757d';
            if (label) label.style.color = hecho ? '#083CAE' : '#6c757d';
        });

        btnAnterior.style.display = tabIndex === 1 ? 'none' : 'inline-block';
        btnSiguiente.style.display = tabIndex === totalTabs ? 'none' : 'inline-block';
        // Una vez que se llegó al último paso, Guardar queda visible (p. ej. para corregir un error y volver a guardar)
        if (tabIndex === totalTabs) llegoAlFinal = true;
        btnGuardar.style.display = llegoAlFinal || EDICION ? 'inline-block' : 'none';
        currentTab = tabIndex;
    }

    // Las pestañas de arriba también validan los pasos que se saltan
    tabButtons.forEach((btn, index) => btn.addEventListener('click', () => irA(index + 1)));
    function irA(destino) {
        // En edición se puede revisar cualquier pestaña; la validación completa se hace al guardar
        if (!EDICION) for (let t = currentTab; t < destino; t++) {
            if (!validarPestana(t)) return;
        }
        cambiarTab(destino);
    }
    btnSiguiente.addEventListener('click', () => irA(currentTab + 1));
    btnAnterior.addEventListener('click', () => { if (currentTab > 1) cambiarTab(currentTab - 1); });

    // ------------------------------------------------------------ validación
    const REQUERIDOS = {
        1: ['nombre_proyecto', 'tipo_proyecto', 'prioridad', 'unidad_negocio_id', 'ubicacion', 'fecha_inicio', 'fecha_fin'],
        2: ['cliente_nombre', 'cliente_rfc', 'cliente_regimen_fiscal', 'cliente_uso_cfdi', 'numero_contrato'],
        3: ['responsable'],
        4: ['presupuesto_total'],
        5: [],
    };
    const RFC = /^[A-ZÑ&]{3,4}[0-9]{6}[A-Z0-9]{3}$/i;

    // ------------------------------------------------------------ modalidad (obra para cliente / desarrollo propio / remate)
    const MODALIDADES = @json($modalidades);
    const EMPRESA = @json($empresa);
    const REQ_CLIENTE = [...REQUERIDOS[2]];
    const esPropio = () => !!MODALIDADES[$('modalidad').value]?.propio;
    let unidadAuto = null;
    function aplicarModalidad() {
        const m = $('modalidad').value;
        const propio = esPropio();
        REQUERIDOS[2] = propio ? [] : [...REQ_CLIENTE];
        // Asterisco de obligatorio en los campos de cliente y contrato
        REQ_CLIENTE.forEach(id => {
            const span = $(id)?.closest('div')?.querySelector('label span');
            if (span) span.style.display = propio ? 'none' : '';
        });
        $('avisoPropio').style.display = propio ? 'block' : 'none';
        $('avisoPropioEmpresa').textContent = EMPRESA.razon_social || 'la empresa';
        document.querySelectorAll('.opcion-modalidad').forEach(op => {
            const activa = op.dataset.modalidad === m;
            op.style.borderColor = activa ? (MODALIDADES[m]?.color || '#083CAE') : '#dee2e6';
            op.style.background = activa ? '#f8fbff' : 'white';
            op.querySelector('input').checked = activa;
        });
        // Unidad de negocio sugerida por la modalidad (sin pisar una elegida a mano)
        const sel = $('unidad_negocio_id');
        const clave = MODALIDADES[m]?.unidad;
        if (sel && (!sel.value || sel.value === unidadAuto)) {
            const op = clave ? [...sel.options].find(o => o.dataset.clave === clave) : null;
            if (op) { sel.value = op.value; unidadAuto = op.value; }
            else if (sel.value === unidadAuto) { sel.value = ''; unidadAuto = null; }
        }
    }
    document.querySelectorAll('input[name="modalidad_opcion"]').forEach(r => r.addEventListener('change', () => {
        $('modalidad').value = r.value;
        aplicarModalidad();
    }));

    function etiqueta(el) {
        const label = el.closest('div')?.querySelector('label') || el.parentElement?.parentElement?.querySelector('label');
        return (label?.textContent || el.id).replace('*', '').trim();
    }
    function marcar(el, mensaje) {
        el.classList.add('campo-error');
        mostrarNotificacion(mensaje, 'error');
        el.focus();
        return false;
    }
    function validarPestana(t, irAlError = true) {
        for (const id of REQUERIDOS[t]) {
            const el = $(id);
            if (el && !String(el.value || '').trim()) {
                if (irAlError && currentTab !== t) cambiarTab(t);
                return marcar(el, `Falta capturar: ${etiqueta(el)}`);
            }
        }
        if (t === 1 && $('fecha_inicio').value > $('fecha_fin').value) {
            if (irAlError && currentTab !== t) cambiarTab(t);
            return marcar($('fecha_fin'), 'La fecha de fin debe ser igual o posterior a la fecha de inicio');
        }
        if (t === 2) {
            if ((!esPropio() || $('cliente_rfc').value.trim()) && !RFC.test($('cliente_rfc').value.trim())) {
                if (irAlError && currentTab !== t) cambiarTab(t);
                return marcar($('cliente_rfc'), 'El RFC del cliente no tiene un formato válido (12 o 13 caracteres)');
            }
            const email = $('cliente_email').value.trim();
            if (email && !/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(email)) {
                if (irAlError && currentTab !== t) cambiarTab(t);
                return marcar($('cliente_email'), 'El correo del cliente no es válido');
            }
        }
        if (t === 4) {
            if (!(parseFloat($('presupuesto_total').value) > 0)) {
                if (irAlError && currentTab !== t) cambiarTab(t);
                return marcar($('presupuesto_total'), 'El presupuesto total debe ser mayor a 0');
            }
            for (const id of ['anticipo', 'margen']) {
                const v = parseFloat($(id).value);
                if (!isNaN(v) && (v < 0 || v > 100)) {
                    if (irAlError && currentTab !== t) cambiarTab(t);
                    return marcar($(id), `${etiqueta($(id))} debe estar entre 0 y 100`);
                }
            }
        }
        return true;
    }
    function validarFormularioCompleto() {
        for (let t = 1; t <= totalTabs; t++) if (!validarPestana(t)) return false;
        return true;
    }
    document.querySelectorAll('#formProyecto input, #formProyecto select, #formProyecto textarea').forEach(el => {
        el.addEventListener('input', () => el.classList.remove('campo-error'));
        el.addEventListener('change', () => el.classList.remove('campo-error'));
    });

    // ------------------------------------------------------------ financiero
    const dinero = v => (Number(v) || 0).toLocaleString('es-MX', { style: 'currency', currency: $('moneda')?.value || 'MXN' });
    function recalcularFinanciero() {
        const presupuesto = parseFloat($('presupuesto_total').value) || 0;
        const anticipo = parseFloat($('anticipo').value) || 0;
        const margen = parseFloat($('margen').value);
        $('monto_anticipo').value = dinero(presupuesto * anticipo / 100);
        $('utilidad').value = dinero(presupuesto * (isNaN(margen) ? 0 : margen) / 100);

        const costos = [...document.querySelectorAll('.costo-input')].reduce((s, el) => s + (parseFloat(el.value) || 0), 0);
        const caja = $('resumenCostos');
        if (!costos) {
            caja.style.background = '#f8f9fa'; caja.style.borderColor = '#dee2e6'; caja.style.color = '#6c757d';
            caja.innerHTML = '<i class="fas fa-info-circle"></i> Captura la estimación de costos para comparar contra el presupuesto y el margen.';
            return;
        }
        const utilidad = presupuesto - costos;
        const margenReal = presupuesto > 0 ? utilidad / presupuesto * 100 : 0;
        let nivel = 'ok', nota = '';
        if (presupuesto > 0 && costos > presupuesto) {
            nivel = 'error'; nota = 'Los costos estimados superan el presupuesto: el proyecto perdería dinero.';
        } else if (!isNaN(margen) && presupuesto > 0 && Math.abs(margenReal - margen) > 2) {
            nivel = 'aviso'; nota = `El margen capturado (${margen.toFixed(1)}%) no coincide con el que resulta de los costos (${margenReal.toFixed(1)}%).`;
        }
        const colores = { ok: ['#e8f5e9', '#a5d6a7', '#1b5e20'], aviso: ['#fff8e1', '#ffe082', '#795548'], error: ['#fdecea', '#f5c2c0', '#842029'] }[nivel];
        caja.style.background = colores[0]; caja.style.borderColor = colores[1]; caja.style.color = colores[2];
        caja.innerHTML = `<b>Costo estimado:</b> ${dinero(costos)} &nbsp;·&nbsp; <b>Utilidad resultante:</b> ${dinero(utilidad)} (${margenReal.toFixed(1)}%)`
            + (nota ? `<div style="margin-top:4px;"><i class="fas fa-exclamation-triangle"></i> ${nota}</div>` : '');
    }
    ['presupuesto_total', 'anticipo', 'margen', 'moneda'].forEach(id => $(id)?.addEventListener('input', recalcularFinanciero));
    $('moneda')?.addEventListener('change', recalcularFinanciero);
    document.querySelectorAll('.costo-input').forEach(el => el.addEventListener('input', recalcularFinanciero));

    // ------------------------------------------------------------ cliente
    const CAMPOS_CLIENTE = ['cliente_nombre', 'cliente_rfc', 'cliente_email', 'cliente_telefono', 'cliente_contacto', 'cliente_cargo',
        'cliente_regimen_fiscal', 'cliente_uso_cfdi', 'cliente_forma_pago', 'cliente_metodo_pago', 'cliente_direccion'];

    function asignar(id, valor) {
        const el = $(id);
        if (!el) return;
        valor = valor === null || valor === undefined ? '' : String(valor);
        if (el.tagName === 'SELECT' && valor && ![...el.options].some(o => o.value === valor)) el.add(new Option(valor, valor));
        el.value = valor;
        el.classList.remove('campo-error');
    }
    function mostrarClienteLigado(c) {
        clienteLigado = c;
        $('contacto_id').value = c ? c.contacto_id : '';
        $('clienteLigado').style.display = c ? 'block' : 'none';
        $('clienteLigadoNombre').textContent = c ? `${c.razon_social} (${c.rfc})` : '';
        if (c) $('clienteNuevoAviso').style.display = 'none';
    }
    async function buscarClientes() {
        const termino = $('buscar_cliente').value.trim();
        const caja = $('resultadosClientes');
        if (termino.length < 2) {
            mostrarNotificacion('Escribe al menos 2 caracteres para buscar', 'warning');
            return;
        }
        caja.style.display = 'block';
        caja.innerHTML = '<div style="padding:12px; color:#6c757d;"><i class="fas fa-spinner fa-spin"></i> Buscando…</div>';
        try {
            const r = await fetch(`${URL_BUSCAR_CLIENTE}?q=${encodeURIComponent(termino)}`, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' });
            if (!r.ok) throw new Error();
            const data = await r.json();
            if (!data.length) {
                caja.innerHTML = '<div style="padding:12px; color:#6c757d;">No hay clientes con ese nombre o RFC en el catálogo. Usa <b>Nuevo Cliente</b> para capturarlo.</div>';
                return;
            }
            caja.innerHTML = '';
            data.forEach(c => {
                const fila = document.createElement('button');
                fila.type = 'button';
                fila.style.cssText = 'display:block; width:100%; text-align:left; padding:10px 14px; background:white; border:none; border-bottom:1px solid #f1f3f5; cursor:pointer; font-size:13px;';
                fila.onmouseenter = () => fila.style.background = '#e8f0fe';
                fila.onmouseleave = () => fila.style.background = 'white';
                fila.innerHTML = `<b>${escapeHtml(c.razon_social)}</b> <span style="color:#6c757d;">${escapeHtml(c.rfc)}</span>`
                    + (c.nombre_comercial && c.nombre_comercial !== c.razon_social ? `<div style="color:#6c757d;">${escapeHtml(c.nombre_comercial)}</div>` : '')
                    + `<div style="color:#6c757d; font-size:12px;">Régimen ${escapeHtml(c.regimen_fiscal || '—')} · ${c.proyectos} proyecto(s)</div>`;
                fila.addEventListener('click', () => seleccionarCliente(c));
                caja.appendChild(fila);
            });
        } catch (e) {
            caja.innerHTML = '<div style="padding:12px; color:#842029;">No se pudo consultar el catálogo de clientes.</div>';
        }
    }
    function seleccionarCliente(c) {
        asignar('cliente_nombre', c.razon_social);
        asignar('cliente_rfc', c.rfc);
        asignar('cliente_email', c.email);
        asignar('cliente_telefono', c.telefono);
        if (!$('cliente_contacto').value) asignar('cliente_contacto', c.contacto);
        if (!$('cliente_cargo').value) asignar('cliente_cargo', c.cargo);
        asignar('cliente_regimen_fiscal', c.regimen_fiscal);
        asignar('cliente_uso_cfdi', c.uso_cfdi);
        asignar('cliente_forma_pago', c.forma_pago);
        asignar('cliente_metodo_pago', c.metodo_pago);
        asignar('cliente_direccion', c.direccion);
        if (!$('plazo_pago').value && c.dias_credito) asignar('plazo_pago', c.dias_credito);
        mostrarClienteLigado(c);
        $('resultadosClientes').style.display = 'none';
        mostrarNotificacion('Cliente cargado del catálogo', 'success');
    }
    $('btnBuscarCliente')?.addEventListener('click', buscarClientes);
    $('buscar_cliente')?.addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); buscarClientes(); } });
    $('btnQuitarCliente')?.addEventListener('click', () => { mostrarClienteLigado(null); $('clienteNuevoAviso').style.display = 'block'; });
    $('btnNuevoCliente')?.addEventListener('click', function() {
        CAMPOS_CLIENTE.forEach(id => asignar(id, ''));
        $('buscar_cliente').value = '';
        $('resultadosClientes').style.display = 'none';
        mostrarClienteLigado(null);
        $('clienteNuevoAviso').style.display = 'block';
        $('cliente_nombre').focus();
    });
    // Si cambian el RFC de un cliente del catálogo, ya no es ese cliente
    $('cliente_rfc')?.addEventListener('input', function() {
        this.value = this.value.toUpperCase();
        if (clienteLigado && this.value.trim() !== String(clienteLigado.rfc).toUpperCase()) {
            mostrarClienteLigado(null);
            $('clienteNuevoAviso').style.display = 'block';
        }
    });

    // ------------------------------------------------------------ responsable y equipo
    function llenarResponsable() {
        const u = USUARIOS[$('responsable').value];
        $('cargo_responsable').value = u ? (u.rol || '') : '';
        $('email_responsable').value = u ? (u.email || '') : '';
    }
    $('responsable')?.addEventListener('change', llenarResponsable);

    $('miembro_usuario')?.addEventListener('change', function() {
        $('miembro_nombre').style.display = this.value ? 'none' : 'block';
    });
    $('btnAgregarMiembro')?.addEventListener('click', function() {
        const userId = $('miembro_usuario').value;
        const nombre = userId ? USUARIOS[userId]?.name : $('miembro_nombre').value.trim();
        const rol = $('miembro_rol').value.trim();
        const dedicacion = parseInt($('miembro_dedicacion').value, 10);
        if (!nombre) return marcar($('miembro_nombre'), 'Elige un usuario o escribe el nombre de la persona');
        if (!rol) return marcar($('miembro_rol'), 'Indica el rol de la persona en el proyecto');
        if (!(dedicacion >= 1 && dedicacion <= 100)) return marcar($('miembro_dedicacion'), 'La dedicación debe ser un número entre 1 y 100');
        if (userId && equipoMiembros.some(m => String(m.user_id) === userId)) {
            mostrarNotificacion(`${nombre} ya está en el equipo`, 'warning');
            return;
        }
        equipoMiembros.push({ user_id: userId ? parseInt(userId, 10) : null, nombre, rol,
            departamento: $('miembro_departamento').value.trim() || 'General', dedicacion });
        ['miembro_usuario', 'miembro_nombre', 'miembro_rol', 'miembro_departamento'].forEach(id => $(id).value = '');
        $('miembro_dedicacion').value = 100;
        $('miembro_nombre').style.display = 'block';
        actualizarTablaEquipo();
    });

    function actualizarTablaEquipo() {
        const tbody = $('equipoBody');
        if (!tbody) return;
        if (!equipoMiembros.length) {
            tbody.innerHTML = '<tr><td colspan="5" style="text-align:center; padding:16px; color:#6c757d;">Sin miembros. El responsable recibe los avisos del proyecto; agrega aquí al resto del equipo.</td></tr>';
            return;
        }
        tbody.innerHTML = '';
        equipoMiembros.forEach((miembro, index) => {
            const row = tbody.insertRow();
            const tipo = miembro.user_id
                ? '<span style="font-size:11px; background:#e3f2fd; color:#0d47a1; padding:1px 6px; border-radius:8px;">Usuario</span>'
                : '<span style="font-size:11px; background:#f1f3f5; color:#495057; padding:1px 6px; border-radius:8px;">Externo</span>';
            row.innerHTML = `
                <td style="padding: 10px;">${escapeHtml(miembro.nombre)} ${tipo}</td>
                <td style="padding: 10px;">${escapeHtml(miembro.rol)}</td>
                <td style="padding: 10px;">${escapeHtml(miembro.departamento || 'General')}</td>
                <td style="padding: 10px;">${miembro.dedicacion}%</td>
                <td style="padding: 10px;">
                    <button type="button" class="btn-eliminar-miembro" data-index="${index}" title="Quitar" style="background: none; border: none; color: #dc3545; cursor: pointer;">
                        <i class="fas fa-trash-alt"></i>
                    </button>
                </td>`;
        });
        tbody.querySelectorAll('.btn-eliminar-miembro').forEach(btn => btn.addEventListener('click', function() {
            equipoMiembros.splice(parseInt(this.dataset.index, 10), 1);
            actualizarTablaEquipo();
        }));
    }

    // ------------------------------------------------------------ documentos
    document.querySelectorAll('.upload-area').forEach(area => {
        area.addEventListener('click', function(e) {
            if (e.target.classList.contains('file-input')) return;
            this.querySelector('.file-input')?.click();
        });
        area.addEventListener('dragover', function(e) {
            e.preventDefault();
            this.style.borderColor = '#083CAE';
            this.style.backgroundColor = '#e8f0fe';
        });
        area.addEventListener('dragleave', function() {
            this.style.borderColor = '#ced4da';
            this.style.backgroundColor = '#f8f9fa';
        });
        area.addEventListener('drop', function(e) {
            e.preventDefault();
            this.style.borderColor = '#ced4da';
            this.style.backgroundColor = '#f8f9fa';
            procesarArchivos(e.dataTransfer.files, this.dataset.tipo);
        });
    });
    document.querySelectorAll('.file-input').forEach(input => {
        input.addEventListener('change', function() {
            procesarArchivos(this.files, this.dataset.tipo);
            this.value = '';
        });
    });

    function procesarArchivos(files, tipo) {
        let total = documentosCargados.reduce((s, d) => s + d.tamaño, 0);
        for (const file of files) {
            const ext = (file.name.split('.').pop() || '').toLowerCase();
            if (!EXTENSIONES.includes(ext)) {
                mostrarNotificacion(`${file.name}: tipo de archivo no permitido`, 'error');
                continue;
            }
            if (file.size > MAX_DOC) {
                mostrarNotificacion(`${file.name} pesa ${formatBytes(file.size)}; el máximo es ${formatBytes(MAX_DOC)}`, 'error');
                continue;
            }
            if (total + file.size > MAX_ENVIO) {
                mostrarNotificacion(`No se agregó ${file.name}: en total no pueden subirse más de ${formatBytes(MAX_ENVIO)} a la vez`, 'error');
                continue;
            }
            total += file.size;
            documentosCargados.push({ tipo, nombre: file.name, tamaño: file.size, archivo: file });
        }
        actualizarListaDocumentos();
    }

    function actualizarListaDocumentos() {
        const tbody = $('documentosBody');
        if (!tbody) return;
        document.querySelectorAll('.doc-contador').forEach(el => {
            const n = documentosExistentes.filter(d => d.tipo === el.dataset.tipo).length + documentosCargados.filter(d => d.tipo === el.dataset.tipo).length;
            el.textContent = n ? `✔ ${n} archivo(s)` : '';
        });
        if (!documentosExistentes.length && !documentosCargados.length) {
            tbody.innerHTML = '<tr><td colspan="4" style="text-align: center; padding: 20px;">No hay documentos cargados</td></tr>';
            return;
        }
        tbody.innerHTML = '';
        documentosExistentes.forEach(doc => {
            const row = tbody.insertRow();
            row.innerHTML = `
                <td style="padding: 10px;"><i class="fas fa-file"></i> ${escapeHtml(TIPOS_DOC[doc.tipo] || doc.tipo)}</td>
                <td style="padding: 10px;"><a href="${doc.url}" style="color:#083CAE;">${escapeHtml(doc.nombre)}</a></td>
                <td style="padding: 10px;">${formatBytes(doc.tamano)}</td>
                <td style="padding: 10px;">
                    <button type="button" class="btn-borrar-existente" data-id="${doc.id}" title="Eliminar" style="background: none; border: none; color: #dc3545; cursor: pointer;"><i class="fas fa-trash-alt"></i></button>
                </td>`;
        });
        documentosCargados.forEach((doc, index) => {
            const row = tbody.insertRow();
            row.innerHTML = `
                <td style="padding: 10px;"><i class="fas fa-file"></i> ${escapeHtml(TIPOS_DOC[doc.tipo] || doc.tipo)}</td>
                <td style="padding: 10px;">${escapeHtml(doc.nombre)} <span style="font-size:11px; background:#fff8e1; color:#795548; padding:1px 6px; border-radius:8px;">se sube al guardar</span></td>
                <td style="padding: 10px;">${formatBytes(doc.tamaño)}</td>
                <td style="padding: 10px;">
                    <button type="button" class="btn-eliminar-documento" data-index="${index}" title="Quitar" style="background: none; border: none; color: #dc3545; cursor: pointer;"><i class="fas fa-trash-alt"></i></button>
                </td>`;
        });
        tbody.querySelectorAll('.btn-eliminar-documento').forEach(btn => btn.addEventListener('click', function() {
            documentosCargados.splice(parseInt(this.dataset.index, 10), 1);
            actualizarListaDocumentos();
        }));
        tbody.querySelectorAll('.btn-borrar-existente').forEach(btn => btn.addEventListener('click', async function() {
            const doc = documentosExistentes.find(d => String(d.id) === this.dataset.id);
            if (!doc || !confirm(`¿Eliminar el documento "${doc.nombre}"? Esta acción no se puede deshacer.`)) return;
            try {
                const r = await fetch(`/proyectos/documentos/${doc.id}`, { method: 'DELETE', credentials: 'same-origin',
                    headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' } });
                const data = await r.json().catch(() => ({}));
                if (!r.ok || !data.success) throw new Error(data.message);
                documentosExistentes = documentosExistentes.filter(d => d.id !== doc.id);
                actualizarListaDocumentos();
                mostrarNotificacion('Documento eliminado', 'success');
            } catch (e) {
                mostrarNotificacion(e.message || 'No se pudo eliminar el documento', 'error');
            }
        }));
    }

    // ------------------------------------------------------------ guardar
    const CAMPOS = ['modalidad', 'codigo', 'nombre_proyecto', 'tipo_proyecto', 'categoria', 'prioridad', 'unidad_negocio_id',
        'ubicacion', 'direccion', 'fecha_inicio', 'fecha_fin', 'descripcion', 'estado_inicial', 'moneda', 'tipo_cambio',
        'contacto_id', ...CAMPOS_CLIENTE, 'numero_contrato', 'fecha_firma', 'tipo_contrato', 'forma_pago', 'plazo_pago',
        'responsable', 'presupuesto_total', 'anticipo', 'margen', 'fondo_reserva'];

    function mostrarErrores(errores) {
        const panel = $('panelErrores');
        const lista = Object.entries(errores || {});
        if (!lista.length) { panel.style.display = 'none'; return; }
        panel.innerHTML = '<b><i class="fas fa-exclamation-circle"></i> Revisa estos datos:</b><ul style="margin:6px 0 0 18px; padding:0;">'
            + lista.map(([, msgs]) => `<li>${escapeHtml([].concat(msgs).join(' '))}</li>`).join('') + '</ul>';
        panel.style.display = 'block';
        let primerTab = null;
        lista.forEach(([campo]) => {
            const id = campo === 'responsable' ? 'responsable' : campo.split('.')[0];
            const el = $(id);
            const tab = el ? TAB_IDS.indexOf(el.closest('.tab-content')?.id) + 1 : (campo.startsWith('documentos') ? 5 : 0);
            if (el) el.classList.add('campo-error');
            if (tab > 0 && (primerTab === null || tab < primerTab)) primerTab = tab;
        });
        if (primerTab) cambiarTab(primerTab);
        panel.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    async function guardarProyecto(status) {
        $('panelErrores').style.display = 'none';
        if (status === 'activo' && !validarFormularioCompleto()) return;
        if (status === 'borrador' && !$('nombre_proyecto').value.trim()) {
            cambiarTab(1);
            marcar($('nombre_proyecto'), 'Para guardar un borrador captura al menos el nombre del proyecto');
            return;
        }

        const formData = new FormData();
        CAMPOS.forEach(campo => {
            const input = $(campo);
            if (input) formData.append(campo, input.value ?? '');
        });
        formData.append('equipo', JSON.stringify(equipoMiembros));
        const costos = {};
        document.querySelectorAll('.costo-input').forEach(el => costos[el.dataset.costo] = el.value || 0);
        formData.append('costos', JSON.stringify(costos));
        documentosCargados.forEach(doc => formData.append(`documentos[${doc.tipo}][]`, doc.archivo));
        formData.append('status', status);
        if (EDICION) formData.append('_method', 'PUT');

        const btn = status === 'borrador' ? btnGuardarBorrador : btnGuardar;
        const originalText = btn.innerHTML;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Guardando...';
        btn.disabled = true;
        const restaurar = () => { btn.innerHTML = originalText; btn.disabled = false; };

        try {
            const response = await fetch(URL_GUARDAR, {
                method: 'POST', credentials: 'same-origin',
                headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' },
                body: formData
            });
            if (response.status === 413) {
                restaurar();
                mostrarNotificacion('Los archivos superan el límite que acepta el servidor. Sube menos documentos a la vez.', 'error');
                return;
            }
            if (response.status === 419) {
                restaurar();
                mostrarNotificacion('La sesión expiró. Recarga la página e inicia sesión de nuevo.', 'error');
                return;
            }
            const data = await response.json().catch(() => ({}));
            if (response.status === 422) {
                restaurar();
                mostrarErrores(data.errors || { general: [data.message || 'Datos inválidos'] });
                return;
            }
            if (!response.ok || !data.success) {
                restaurar();
                mostrarNotificacion(data.message || 'Error al guardar', 'error');
                return;
            }
            documentosCargados = [];
            mostrarResultado(data);
        } catch (error) {
            restaurar();
            mostrarNotificacion('Error de conexión', 'error');
        }
    }

    function mostrarResultado(data) {
        const borrador = data.status === 'borrador';
        $('resultadoTitulo').innerHTML = `<i class="fas ${borrador ? 'fa-save' : 'fa-check-circle'}"></i> ${escapeHtml(data.message)}`;
        $('resultadoProyecto').textContent = `${data.proyecto_codigo} · ${data.proyecto_nombre || ''}`;
        $('resultadoAvisos').innerHTML = (data.avisos || []).map(a => `<li>${escapeHtml(a)}</li>`).join('');
        $('resultadoAvisos').style.display = (data.avisos || []).length ? 'block' : 'none';
        $('resultadoPendientes').innerHTML = (data.pendientes || []).map(a => `<li>${escapeHtml(a)}</li>`).join('');
        $('resultadoPendientesBox').style.display = (data.pendientes || []).length ? 'block' : 'none';

        const boton = (texto, url, primario) => `<a href="${url}" style="padding:9px 16px; border-radius:6px; font-weight:600; font-size:14px; text-decoration:none; `
            + (primario ? 'background:#083CAE; color:white;' : 'background:white; color:#083CAE; border:2px solid #083CAE;') + `">${texto}</a>`;
        const u = data.urls;
        $('resultadoBotones').innerHTML = [
            !borrador ? boton('<i class="fas fa-list-ol"></i> Capturar presupuesto', u.presupuesto, true) : '',
            boton(borrador ? '<i class="fas fa-edit"></i> Seguir editando' : '<i class="fas fa-edit"></i> Ver / editar proyecto', u.editar, borrador),
            boton('<i class="fas fa-briefcase"></i> Ir a cartera', u.cartera, false),
            !EDICION ? boton('<i class="fas fa-plus"></i> Dar de alta otro', u.alta, false) : '',
        ].join('');
        $('modalResultado').style.display = 'flex';
    }

    btnGuardar?.addEventListener('click', () => guardarProyecto('activo'));
    btnGuardarBorrador?.addEventListener('click', () => guardarProyecto('borrador'));
    btnCancelar?.addEventListener('click', () => {
        if (confirm(EDICION ? '¿Descartar los cambios del proyecto?' : '¿Cancelar el alta del proyecto?')) {
            if (EDICION && document.referrer && new URL(document.referrer).origin === location.origin) history.back();
            else window.location.href = '/proyectos/cartera';
        }
    });

    // ------------------------------------------------------------ utilidades
    function mostrarNotificacion(mensaje, tipo) {
        const el = document.createElement('div');
        el.style.cssText = `position:fixed;top:80px;right:20px;padding:12px 20px;border-radius:6px;z-index:100001;font-size:14px;max-width:360px;box-shadow:0 4px 12px rgba(0,0,0,.15);background-color:${tipo==='success'?'#28a745':tipo==='error'?'#dc3545':tipo==='warning'?'#ffc107':'#17a2b8'};color:${tipo==='warning'?'#000':'white'}`;
        el.textContent = mensaje;
        document.body.appendChild(el);
        setTimeout(() => el.remove(), 4000);
    }
    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text ?? '';
        return div.innerHTML;
    }
    function formatBytes(bytes) {
        bytes = Number(bytes) || 0;
        if (!bytes) return '0 B';
        const sizes = ['B', 'KB', 'MB', 'GB'];
        const i = Math.min(sizes.length - 1, Math.floor(Math.log(bytes) / Math.log(1024)));
        return parseFloat((bytes / Math.pow(1024, i)).toFixed(i ? 1 : 0)) + ' ' + sizes[i];
    }

    // ------------------------------------------------------------ edición
    function precargarEdicion() {
        Object.entries(EDICION.campos).forEach(([id, valor]) => {
            const el = $(id);
            if (!el || valor === null || valor === undefined || valor === '') return;
            valor = String(valor);
            if (el.tagName === 'SELECT') {
                const op = [...el.options].find(o => o.value.toLowerCase() === valor.toLowerCase() || o.text.trim().toLowerCase() === valor.toLowerCase());
                if (op) el.value = op.value;
                else el.add(new Option(valor, valor, true, true)); // valor guardado que no está en el catálogo: se conserva
            } else {
                el.value = valor;
            }
        });
        Object.entries(EDICION.costos || {}).forEach(([k, v]) => {
            const el = document.querySelector(`.costo-input[data-costo="${k}"]`);
            if (el && v !== null) el.value = v;
        });
        equipoMiembros = (EDICION.equipo || []).map(m => ({ ...m }));
        if (EDICION.contacto) mostrarClienteLigado(EDICION.contacto);
        llenarResponsable();
        if (EDICION.status === 'borrador') {
            btnGuardar.innerHTML = '<i class="fas fa-check"></i> Activar proyecto';
        } else {
            btnGuardar.innerHTML = '<i class="fas fa-check"></i> Guardar Cambios';
            if (btnGuardarBorrador) btnGuardarBorrador.style.display = 'none';
        }
    }

    // ------------------------------------------------------------ inicio
    if (EDICION) precargarEdicion();
    else $('clienteNuevoAviso').style.display = 'none';
    aplicarModalidad();
    actualizarTablaEquipo();
    actualizarListaDocumentos();
    recalcularFinanciero();
    $('miembro_nombre').style.display = $('miembro_usuario').value ? 'none' : 'block';
    cambiarTab(location.hash === '#documentos' ? 5 : 1);
});
</script>
@endsection