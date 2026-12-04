@extends('layouts.navigation')
@section('title', 'Tareas')

@section('content')
<style>
    [x-cloak] { display: none !important; }
    .tarea-desc { white-space: pre-line; }
</style>
<div class="min-h-screen bg-gray-50 text-gray-800 pt-2" x-data="bandejaTareas()" x-init="init()">
    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-5">

        {{-- Encabezado --}}
        <div class="flex flex-col md:flex-row md:items-end md:justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Tareas</h1>
                <p class="text-sm text-gray-500 mt-1">Tus pendientes: los que genera el sistema (se cierran solos al resolverse) y los que te asignan otras personas.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                @if($esAdmin)
                    <a href="{{ route('config.tareas') }}" class="px-3 py-2 text-sm rounded-lg bg-white border border-gray-300 hover:bg-gray-100">
                        <i class="fas fa-cog mr-1"></i> Tareas automáticas
                    </a>
                @endif
                <button @click="abrirFormulario()" class="px-4 py-2 text-sm rounded-lg bg-[#083CAE] text-white font-semibold hover:bg-blue-800">
                    <i class="fas fa-plus mr-1"></i> Nueva tarea
                </button>
            </div>
        </div>

        <nav aria-label="Secciones de Tareas" class="flex flex-wrap gap-2">
            <button type="button" @click="seccionTareas = 'bandeja'" :aria-pressed="seccionTareas === 'bandeja'"
                    :class="seccionTareas === 'bandeja' ? 'bg-[#083CAE] text-white' : 'bg-white text-[#083CAE]'"
                    class="px-4 py-2 rounded-lg border border-blue-200 text-sm font-semibold">Bandeja</button>
            <button type="button" @click="seccionTareas = 'productividad'; $dispatch('productividad-abrir')" :aria-pressed="seccionTareas === 'productividad'"
                    :class="seccionTareas === 'productividad' ? 'bg-[#083CAE] text-white' : 'bg-white text-[#083CAE]'"
                    class="px-4 py-2 rounded-lg border border-blue-200 text-sm font-semibold">Productividad</button>
        </nav>

        <div x-show="seccionTareas === 'bandeja'" class="space-y-5">
        {{-- Indicadores --}}
        <div class="grid grid-cols-2 md:grid-cols-5 gap-3">
            <template x-for="c in tarjetas()" :key="c.clave">
                <button @click="c.accion()" class="text-left bg-white rounded-xl border p-4 hover:shadow-sm transition"
                        :class="c.activa ? 'border-blue-500 ring-1 ring-blue-500' : 'border-gray-200'">
                    <div class="text-xs text-gray-500" x-text="c.titulo"></div>
                    <div class="text-2xl font-bold mt-1" :class="c.color" x-text="c.valor ?? '—'"></div>
                </button>
            </template>
        </div>

        {{-- Pestañas y filtros --}}
        <div class="bg-white rounded-xl border border-gray-200">
            <div class="flex flex-wrap border-b border-gray-200 px-2">
                <template x-for="v in vistas" :key="v.id">
                    <button @click="cambiarVista(v.id)" class="px-4 py-3 text-sm font-medium border-b-2 -mb-px"
                            :class="filtros.vista === v.id ? 'border-blue-600 text-blue-700' : 'border-transparent text-gray-500 hover:text-gray-700'">
                        <span x-text="v.nombre"></span>
                        <span x-show="v.cuenta() !== null" class="ml-1 px-1.5 rounded-full text-xs bg-gray-100 text-gray-600" x-text="v.cuenta()"></span>
                    </button>
                </template>
            </div>
            <div class="p-4 flex flex-wrap gap-2 items-center">
                <select x-model="filtros.estado" @change="recargar()" class="text-sm border border-gray-300 rounded-lg px-2 py-1.5">
                    <option value="abiertas">Abiertas</option>
                    <option value="pending">Pendientes</option>
                    <option value="in_progress">En progreso</option>
                    <option value="completed">Completadas</option>
                    <option value="todas">Todas</option>
                </select>
                <select x-model="filtros.prioridad" @change="recargar()" class="text-sm border border-gray-300 rounded-lg px-2 py-1.5">
                    <option value="">Cualquier prioridad</option>
                    <option value="high">Alta</option><option value="medium">Media</option><option value="low">Baja</option>
                </select>
                <select x-model="filtros.modulo" @change="recargar()" class="text-sm border border-gray-300 rounded-lg px-2 py-1.5">
                    <option value="">Todos los módulos</option>
                    @foreach($modulos as $clave => $nombre)<option value="{{ $clave }}">{{ $nombre }}</option>@endforeach
                </select>
                <select x-model="filtros.origen" @change="recargar()" class="text-sm border border-gray-300 rounded-lg px-2 py-1.5">
                    <option value="">Automáticas y manuales</option>
                    <option value="auto">Solo automáticas</option>
                    <option value="manual">Solo manuales</option>
                </select>
                <label class="flex items-center gap-1.5 text-sm text-gray-600 cursor-pointer px-2">
                    <input type="checkbox" x-model="filtros.vencidas" @change="recargar()" class="h-4 w-4 rounded text-red-600"> Solo vencidas
                </label>
                <div class="flex-1"></div>
                <div class="relative w-full sm:w-64">
                    <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm"></i>
                    <input type="search" x-model="filtros.q" @input.debounce.400ms="recargar()" placeholder="Buscar tarea…"
                           class="w-full pl-9 pr-3 py-1.5 text-sm border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-600 focus:outline-none">
                </div>
            </div>

            {{-- Lista --}}
            <div class="divide-y divide-gray-100 border-t border-gray-100">
                <template x-if="cargando && !tareas.length">
                    <div class="p-10 text-center text-gray-400"><i class="fas fa-spinner fa-spin text-2xl"></i></div>
                </template>
                <template x-if="!cargando && !tareas.length">
                    <div class="p-12 text-center text-gray-400">
                        <i class="fas fa-check-circle text-4xl mb-3 text-green-300"></i>
                        <p x-text="filtros.estado === 'abiertas' ? 'No tienes tareas pendientes con estos filtros' : 'No hay tareas con estos filtros'"></p>
                    </div>
                </template>
                <template x-for="t in tareas" :key="t.id">
                    <div class="flex items-stretch hover:bg-gray-50 cursor-pointer" @click="abrirDetalle(t.id)"
                         :class="detalle?.task?.id === t.id ? 'bg-blue-50/60' : ''">
                        <div class="w-1 flex-shrink-0" :class="{ 'bg-red-500': t.priority === 'high', 'bg-amber-400': t.priority === 'medium', 'bg-gray-300': t.priority === 'low' }"></div>
                        <div class="flex items-start gap-3 p-4 flex-1 min-w-0">
                            <button @click.stop="t.puede.trabajar && !['completed','rejected'].includes(t.status) && completar(t)"
                                    :title="['completed','rejected'].includes(t.status) ? t.status_label : 'Marcar como completada'"
                                    class="mt-0.5 w-5 h-5 rounded-full border-2 flex items-center justify-center flex-shrink-0"
                                    :class="t.status === 'completed' ? 'bg-green-500 border-green-500 text-white' : (t.puede.trabajar ? 'border-gray-300 hover:border-green-500 hover:bg-green-50' : 'border-gray-200')">
                                <i x-show="t.status === 'completed'" class="fas fa-check text-[10px]"></i>
                            </button>
                            <div class="flex-1 min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-sm font-medium" :class="t.status === 'completed' ? 'text-gray-400 line-through' : 'text-gray-900'" x-text="t.title"></span>
                                    <span x-show="t.status === 'in_progress'" class="px-1.5 rounded text-xs bg-blue-100 text-blue-700">En progreso</span>
                                    <span x-show="t.status === 'rejected'" class="px-1.5 rounded text-xs bg-red-100 text-red-700">Rechazada</span>
                                    <span x-show="t.origen === 'auto'" class="px-1.5 rounded text-xs bg-purple-100 text-purple-700" title="Generada por el sistema; se cierra sola"><i class="fas fa-robot mr-0.5"></i> Automática</span>
                                    <span x-show="!t.assigned_to && t.assigned_role" class="px-1.5 rounded text-xs bg-amber-100 text-amber-800" x-text="'Rol ' + t.assigned_role"></span>
                                </div>
                                <div class="flex flex-wrap items-center gap-x-3 gap-y-1 mt-1 text-xs text-gray-500">
                                    <span><i class="fas fa-layer-group mr-0.5 text-gray-400"></i> <span x-text="t.module_label"></span></span>
                                    <span x-show="filtros.vista !== 'mias' || t.assigned_name"><i class="fas fa-user mr-0.5 text-gray-400"></i> <span x-text="t.assigned_name || 'Sin tomar'"></span></span>
                                    <span x-show="t.due_date" :class="t.vencida ? 'text-red-600 font-semibold' : (t.dias_restantes !== null && t.dias_restantes <= 1 ? 'text-amber-600 font-medium' : '')">
                                        <i class="far fa-calendar mr-0.5"></i> <span x-text="textoVence(t)"></span>
                                    </span>
                                    <span x-show="t.status === 'completed' && t.completed_name" x-text="'Completada por ' + t.completed_name"></span>
                                </div>
                            </div>
                            <div class="flex items-center gap-1.5 flex-shrink-0" @click.stop>
                                <button x-show="t.puede.tomar" @click="accion(t.id, 'tomar')" class="px-2.5 py-1 text-xs rounded-lg bg-amber-500 text-white hover:bg-amber-600">Tomar</button>
                                <button x-show="t.puede.trabajar && t.status === 'pending' && !t.puede.tomar" @click="accion(t.id, 'start')" class="px-2.5 py-1 text-xs rounded-lg border border-gray-300 hover:bg-gray-100" title="Iniciar"><i class="fas fa-play"></i></button>
                                <a x-show="t.url" :href="t.url" class="px-2.5 py-1 text-xs rounded-lg border border-gray-300 hover:bg-gray-100" title="Ir al registro"><i class="fas fa-external-link-alt"></i></a>
                            </div>
                        </div>
                    </div>
                </template>
            </div>
            <div class="flex items-center justify-between px-4 py-3 border-t border-gray-100 text-sm" x-show="ultima > 1">
                <button @click="pagina--; cargar()" :disabled="pagina <= 1" class="px-3 py-1.5 rounded-lg border border-gray-300 bg-white disabled:opacity-40"><i class="fas fa-chevron-left mr-1"></i> Anterior</button>
                <span class="text-gray-500">Página <span x-text="pagina"></span> de <span x-text="ultima"></span> · <span x-text="total"></span> tareas</span>
                <button @click="pagina++; cargar()" :disabled="pagina >= ultima" class="px-3 py-1.5 rounded-lg border border-gray-300 bg-white disabled:opacity-40">Siguiente <i class="fas fa-chevron-right ml-1"></i></button>
            </div>
        </div>
        </div>
        @include('tareas.productividad')
    </main>

    {{-- Panel de detalle --}}
    <div x-cloak x-show="detalle" class="fixed inset-0 z-[30000] flex justify-end" @keydown.escape.window="cerrarDetalle()">
        <div class="absolute inset-0 bg-black/30" @click="cerrarDetalle()"></div>
        <aside class="relative w-full max-w-xl h-full bg-white shadow-2xl flex flex-col" x-show="detalle"
               x-transition:enter="transition ease-out duration-200" x-transition:enter-start="translate-x-full" x-transition:enter-end="translate-x-0">
            <template x-if="detalle">
                <div class="flex flex-col h-full">
                    <div class="px-6 py-4 border-b border-gray-200 flex items-start gap-3">
                        <div class="flex-1 min-w-0">
                            <div class="flex flex-wrap gap-1.5 mb-1.5">
                                <span class="px-2 py-0.5 rounded-full text-xs" :class="colorEstado(detalle.task.status)" x-text="detalle.task.status_label"></span>
                                <span x-show="detalle.task.vencida" class="px-2 py-0.5 rounded-full text-xs bg-red-100 text-red-700">Vencida</span>
                                <span x-show="detalle.task.origen === 'auto'" class="px-2 py-0.5 rounded-full text-xs bg-purple-100 text-purple-700"><i class="fas fa-robot mr-0.5"></i> <span x-text="detalle.task.tipo_nombre || 'Automática'"></span></span>
                            </div>
                            <h2 class="text-lg font-bold text-gray-900 break-words" x-text="detalle.task.title"></h2>
                        </div>
                        <button @click="cerrarDetalle()" class="w-8 h-8 rounded-lg hover:bg-gray-100 text-gray-500"><i class="fas fa-times"></i></button>
                    </div>

                    <div class="flex-1 overflow-y-auto px-6 py-4 space-y-5">
                        {{-- Acciones --}}
                        <div class="flex flex-wrap gap-2">
                            <a x-show="detalle.task.url" :href="detalle.task.url" class="px-3 py-1.5 text-sm rounded-lg bg-[#083CAE] text-white hover:bg-blue-800"><i class="fas fa-external-link-alt mr-1"></i> Ir al registro</a>
                            <button x-show="detalle.task.puede.tomar" @click="accion(detalle.task.id, 'tomar')" class="px-3 py-1.5 text-sm rounded-lg bg-amber-500 text-white hover:bg-amber-600"><i class="fas fa-hand-paper mr-1"></i> Tomar</button>
                            <button x-show="detalle.task.puede.trabajar && detalle.task.status === 'pending'" @click="accion(detalle.task.id, 'start')" class="px-3 py-1.5 text-sm rounded-lg border border-gray-300 hover:bg-gray-100"><i class="fas fa-play mr-1"></i> Iniciar</button>
                            <button x-show="detalle.task.puede.trabajar && ['pending','in_progress'].includes(detalle.task.status)" @click="completar(detalle.task, true)" class="px-3 py-1.5 text-sm rounded-lg bg-green-600 text-white hover:bg-green-700"><i class="fas fa-check mr-1"></i> Completar</button>
                            <button x-show="(detalle.task.puede.trabajar || detalle.task.puede.administrar) && ['completed','rejected'].includes(detalle.task.status)" @click="accion(detalle.task.id, 'reabrir')" class="px-3 py-1.5 text-sm rounded-lg border border-gray-300 hover:bg-gray-100"><i class="fas fa-undo mr-1"></i> Reabrir</button>
                            <button x-show="detalle.task.puede.administrar && detalle.task.origen !== 'auto'" @click="abrirFormulario(detalle.task)" class="px-3 py-1.5 text-sm rounded-lg border border-gray-300 hover:bg-gray-100"><i class="fas fa-pen mr-1"></i> Editar</button>
                            <button x-show="detalle.task.puede.eliminar" @click="eliminar(detalle.task)" class="px-3 py-1.5 text-sm rounded-lg border border-red-200 text-red-600 hover:bg-red-50"><i class="fas fa-trash-alt mr-1"></i> Eliminar</button>
                        </div>

                        {{-- Datos --}}
                        <dl class="grid grid-cols-2 gap-x-4 gap-y-3 text-sm">
                            <div>
                                <dt class="text-xs text-gray-500">Responsable</dt>
                                <dd class="font-medium" x-text="detalle.task.assigned_name || ('Rol ' + (detalle.task.assigned_role || '—') + ' (sin tomar)')"></dd>
                            </div>
                            <div>
                                <dt class="text-xs text-gray-500">Vence</dt>
                                <dd class="font-medium" :class="detalle.task.vencida ? 'text-red-600' : ''" x-text="detalle.task.due_date ? fechaCorta(detalle.task.due_date) + ' · ' + textoVence(detalle.task) : 'Sin fecha'"></dd>
                            </div>
                            <div>
                                <dt class="text-xs text-gray-500">Prioridad</dt>
                                <dd>
                                    <select x-show="detalle.task.puede.trabajar || detalle.task.puede.administrar" :value="detalle.task.priority" @change="cambiarPrioridad($event.target.value)"
                                            class="text-sm border border-gray-300 rounded-lg px-2 py-1">
                                        <option value="low">Baja</option><option value="medium">Media</option><option value="high">Alta</option>
                                    </select>
                                    <span x-show="!(detalle.task.puede.trabajar || detalle.task.puede.administrar)" x-text="detalle.task.priority_label"></span>
                                </dd>
                            </div>
                            <div>
                                <dt class="text-xs text-gray-500">Módulo</dt>
                                <dd x-text="detalle.task.module_label"></dd>
                            </div>
                            <div>
                                <dt class="text-xs text-gray-500">Creada por</dt>
                                <dd x-text="detalle.task.created_name + ' · ' + fechaHora(detalle.task.created_at)"></dd>
                            </div>
                            <div x-show="detalle.task.completed_at">
                                <dt class="text-xs text-gray-500">Completada</dt>
                                <dd x-text="(detalle.task.completed_name || '') + ' · ' + fechaHora(detalle.task.completed_at)"></dd>
                            </div>
                        </dl>

                        <div x-show="detalle.task.description">
                            <div class="text-xs text-gray-500 mb-1">Descripción</div>
                            <div class="tarea-desc text-sm text-gray-700 bg-gray-50 rounded-lg p-3 border border-gray-100" x-text="detalle.task.description"></div>
                        </div>

                        <div x-show="detalle.task.tags && detalle.task.tags.length" class="flex flex-wrap gap-1">
                            <template x-for="tag in detalle.task.tags" :key="tag"><span class="px-2 py-0.5 rounded-full text-xs bg-gray-100 text-gray-600" x-text="tag"></span></template>
                        </div>

                        {{-- Reasignar --}}
                        <div x-show="(detalle.task.puede.trabajar || detalle.task.puede.administrar) && ['pending','in_progress'].includes(detalle.task.status)"
                             class="rounded-lg border border-gray-200 p-3">
                            <div class="text-xs font-semibold text-gray-600 mb-2">Reasignar</div>
                            <div class="flex flex-wrap gap-2">
                                <select x-model="reasignar" class="flex-1 min-w-[180px] text-sm border border-gray-300 rounded-lg px-2 py-1.5">
                                    <option value="">Elegir persona o rol…</option>
                                    <optgroup label="Personas">
                                        <template x-for="u in usuarios" :key="u.id"><option :value="'u:' + u.id" x-text="u.name + (u.rol ? ' (' + u.rol + ')' : '')"></option></template>
                                    </optgroup>
                                    <optgroup label="Roles (cualquiera del rol la toma)">
                                        <template x-for="r in roles" :key="r"><option :value="'r:' + r" x-text="r"></option></template>
                                    </optgroup>
                                </select>
                                <button @click="enviarReasignacion()" :disabled="!reasignar" class="px-3 py-1.5 text-sm rounded-lg bg-gray-800 text-white disabled:opacity-40">Reasignar</button>
                            </div>
                        </div>

                        {{-- Historial y comentarios --}}
                        <div>
                            <div class="text-xs font-semibold text-gray-600 mb-2">Historial y comentarios</div>
                            <ol class="relative border-l border-gray-200 ml-2 space-y-3">
                                <template x-for="h in detalle.historial" :key="h.id">
                                    <li class="ml-4">
                                        <span class="absolute -left-1.5 w-3 h-3 rounded-full border-2 border-white"
                                              :class="h.es_comentario ? 'bg-blue-500' : (h.accion === 'auto_cerrada' || h.usuario === 'Sistema' ? 'bg-purple-400' : 'bg-gray-400')"></span>
                                        <div class="text-xs text-gray-500"><span class="font-medium text-gray-700" x-text="h.usuario"></span> · <span x-text="h.es_comentario ? 'comentó' : h.accion_label.toLowerCase()"></span> · <span x-text="fechaHora(h.fecha)"></span></div>
                                        <div x-show="h.comentario" class="text-sm mt-0.5 break-words tarea-desc" :class="h.es_comentario ? 'bg-blue-50 rounded-lg px-3 py-2 text-gray-800' : 'text-gray-600'" x-text="h.comentario"></div>
                                    </li>
                                </template>
                                <li x-show="!detalle.historial.length" class="ml-4 text-xs text-gray-400">Sin movimientos</li>
                            </ol>
                        </div>
                    </div>

                    <form @submit.prevent="comentar()" class="border-t border-gray-200 p-4 flex gap-2">
                        <textarea x-model="comentario" rows="2" maxlength="2000" placeholder="Escribe un comentario… (avisa al responsable y a quien la creó)"
                                  @keydown.ctrl.enter="comentar()" class="flex-1 text-sm border border-gray-300 rounded-lg px-3 py-2 resize-none focus:ring-2 focus:ring-blue-600 focus:outline-none"></textarea>
                        <button type="submit" :disabled="!comentario.trim()" class="px-4 rounded-lg bg-[#083CAE] text-white disabled:opacity-40"><i class="fas fa-paper-plane"></i></button>
                    </form>
                </div>
            </template>
        </aside>
    </div>

    {{-- Formulario nueva / editar --}}
    <div x-cloak x-show="formulario" class="fixed inset-0 z-[30001] flex items-center justify-center p-4">
        <div class="absolute inset-0 bg-black/40" @click="formulario = null"></div>
        <form x-show="formulario" @submit.prevent="guardar()" class="relative bg-white rounded-2xl shadow-2xl w-full max-w-xl max-h-[90vh] overflow-y-auto p-6 space-y-4">
            <template x-if="formulario">
                <div class="space-y-4">
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-bold" x-text="formulario.id ? 'Editar tarea' : 'Nueva tarea'"></h3>
                        <button type="button" @click="formulario = null" class="text-gray-400 hover:text-gray-600"><i class="fas fa-times"></i></button>
                    </div>
                    <label class="block text-sm">
                        <span class="text-gray-700 font-medium">Título *</span>
                        <input type="text" x-model="formulario.title" required maxlength="250" placeholder="¿Qué hay que hacer?"
                               class="mt-1 w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-blue-600 focus:outline-none">
                    </label>
                    <label class="block text-sm">
                        <span class="text-gray-700 font-medium">Descripción</span>
                        <textarea x-model="formulario.description" rows="3" maxlength="5000" class="mt-1 w-full border border-gray-300 rounded-lg px-3 py-2"></textarea>
                    </label>
                    <label class="block text-sm" x-show="!formulario.id">
                        <span class="text-gray-700 font-medium">Asignar a</span>
                        <select x-model="formulario.asignar" class="mt-1 w-full border border-gray-300 rounded-lg px-3 py-2">
                            <option value="">A mí</option>
                            <optgroup label="Personas">
                                <template x-for="u in usuarios" :key="u.id"><option :value="'u:' + u.id" x-text="u.name + (u.rol ? ' (' + u.rol + ')' : '')"></option></template>
                            </optgroup>
                            <optgroup label="Un rol (cualquiera la toma)">
                                <template x-for="r in roles" :key="r"><option :value="'r:' + r" x-text="r"></option></template>
                            </optgroup>
                        </select>
                    </label>
                    <div class="grid grid-cols-2 gap-3">
                        <label class="block text-sm">
                            <span class="text-gray-700 font-medium">Prioridad</span>
                            <select x-model="formulario.priority" class="mt-1 w-full border border-gray-300 rounded-lg px-3 py-2">
                                <option value="low">Baja</option><option value="medium">Media</option><option value="high">Alta</option>
                            </select>
                        </label>
                        <label class="block text-sm">
                            <span class="text-gray-700 font-medium">Fecha límite</span>
                            <input type="date" x-model="formulario.due_date" class="mt-1 w-full border border-gray-300 rounded-lg px-3 py-2">
                        </label>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <label class="block text-sm" x-show="!formulario.id">
                            <span class="text-gray-700 font-medium">Módulo</span>
                            <select x-model="formulario.module" class="mt-1 w-full border border-gray-300 rounded-lg px-3 py-2">
                                @foreach($modulos as $clave => $nombre)<option value="{{ $clave }}">{{ $nombre }}</option>@endforeach
                            </select>
                        </label>
                        <label class="block text-sm">
                            <span class="text-gray-700 font-medium">Enlace (opcional)</span>
                            <input type="text" x-model="formulario.url" placeholder="/proyectos/cartera" class="mt-1 w-full border border-gray-300 rounded-lg px-3 py-2">
                        </label>
                    </div>
                    <label class="block text-sm">
                        <span class="text-gray-700 font-medium">Etiquetas</span>
                        <input type="text" x-model="formulario.tags" placeholder="Separadas por coma: obra, urgente" class="mt-1 w-full border border-gray-300 rounded-lg px-3 py-2">
                    </label>
                    <div class="flex justify-end gap-2 pt-2 border-t border-gray-100">
                        <button type="button" @click="formulario = null" class="px-4 py-2 rounded-lg bg-gray-100 hover:bg-gray-200 text-sm">Cancelar</button>
                        <button type="submit" :disabled="guardando" class="px-4 py-2 rounded-lg bg-[#083CAE] text-white text-sm font-semibold hover:bg-blue-800 disabled:opacity-60">
                            <i class="fas mr-1" :class="guardando ? 'fa-spinner fa-spin' : 'fa-save'"></i> <span x-text="formulario.id ? 'Guardar cambios' : 'Crear tarea'"></span>
                        </button>
                    </div>
                </div>
            </template>
        </form>
    </div>
</div>

<script>
function panelProductividadTareas() {
    const dateFormatter = new Intl.DateTimeFormat('es-MX', { dateStyle: 'medium', timeZone: 'America/Mexico_City' });

    return {
        filtros: {
            desde: @json(now('America/Mexico_City')->subDays(6)->toDateString()),
            hasta: @json(now('America/Mexico_City')->toDateString()),
            usuario: '', modulo: '', origen: '',
        },
        etiquetas: {
            completadas: 'Completadas por el usuario', a_tiempo: 'A tiempo', tardias: 'Fuera de plazo',
            sin_plazo: 'Cerradas sin plazo', pendientes: 'Abiertas asignadas', vencidas: 'Vencidas abiertas',
            sistema: 'Cerradas por el sistema', sin_atribucion: 'Sin atribución', reabiertas: 'Reabiertas por el usuario',
        },
        indicador: 'completadas', pagina: 1, reporte: null, cargando: false, error: '', secuencia: 0,

        abrir() {
            if (!this.reporte && !this.cargando) this.cargar();
        },
        seleccionar(indicador) {
            this.indicador = indicador;
            this.pagina = 1;
            this.cargar();
        },
        fechaProductividad(value) {
            if (!value) return '—';
            const parsed = new Date(value.includes('T') ? value : value.replace(' ', 'T') + 'Z');
            return Number.isNaN(parsed.getTime()) ? '—' : dateFormatter.format(parsed);
        },
        async cargar() {
            const id = ++this.secuencia;
            this.cargando = true;
            this.error = '';
            this.reporte = null;
            const params = new URLSearchParams({
                ...this.filtros, indicador: this.indicador, page: this.pagina,
            });
            try {
                const response = await fetch(@json(route('workflow.api.tareas.productividad')) + '?' + params, {
                    headers: { Accept: 'application/json' }, credentials: 'same-origin',
                });
                const data = await response.json();
                if (!response.ok) throw new Error(Object.values(data.errors || {}).flat()[0] || 'No se pudo consultar la productividad.');
                if (id === this.secuencia) this.reporte = data;
            } catch (error) {
                if (id === this.secuencia) this.error = error.message;
            } finally {
                if (id === this.secuencia) this.cargando = false;
            }
        },
    };
}

function bandejaTareas() {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
    const pedir = (url, metodo = 'GET', cuerpo) => fetch(url, {
        method: metodo, credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' },
        body: cuerpo ? JSON.stringify(cuerpo) : undefined,
    }).then(async r => ({ ok: r.ok, data: await r.json().catch(() => ({})) }));
    const VE_TODO = @json($veTodo);

    return {
        seccionTareas: 'bandeja',
        usuarios: @json($usuarios),
        roles: @json($roles),
        tareas: [], stats: {}, total: 0, pagina: 1, ultima: 1, cargando: true,
        filtros: { vista: 'mias', estado: 'abiertas', prioridad: '', modulo: '', origen: '', vencidas: false, q: '' },
        detalle: null, comentario: '', reasignar: '', formulario: null, guardando: false,

        get vistas() {
            const v = [
                { id: 'mias', nombre: 'Mis tareas', cuenta: () => this.stats.pendientes !== undefined ? this.stats.pendientes + this.stats.en_progreso : null },
                { id: 'creadas', nombre: 'Creadas por mí', cuenta: () => this.stats.creadas_abiertas ?? null },
            ];
            if (VE_TODO) v.push({ id: 'todas', nombre: 'Todo el equipo', cuenta: () => this.stats.equipo_abiertas ?? null });
            return v;
        },

        init() {
            const p = new URLSearchParams(location.search);
            if (p.get('vista')) this.filtros.vista = p.get('vista');
            if (p.get('vencidas')) this.filtros.vencidas = true;
            this.cargar();
            const ver = @json($verId);
            if (ver) this.abrirDetalle(ver);
        },
        tarjetas() {
            const s = this.stats, f = this.filtros, mias = f.vista === 'mias';
            const ir = (cambios) => () => { Object.assign(this.filtros, { vista: 'mias', estado: 'abiertas', vencidas: false, origen: '' }, cambios); this.recargar(); };
            return [
                { clave: 'p', titulo: 'Pendientes', valor: s.pendientes, color: 'text-gray-900', activa: mias && f.estado === 'pending', accion: ir({ estado: 'pending' }) },
                { clave: 'e', titulo: 'En progreso', valor: s.en_progreso, color: 'text-blue-700', activa: mias && f.estado === 'in_progress', accion: ir({ estado: 'in_progress' }) },
                { clave: 'v', titulo: 'Vencidas', valor: s.vencidas, color: s.vencidas ? 'text-red-600' : 'text-gray-900', activa: mias && f.vencidas, accion: ir({ vencidas: true }) },
                { clave: 'r', titulo: 'De mi rol, sin tomar', valor: s.de_mi_rol, color: s.de_mi_rol ? 'text-amber-600' : 'text-gray-900', activa: false, accion: ir({}) },
                { clave: 'c', titulo: 'Completé (7 días)', valor: s.completadas_7d, color: 'text-green-700', activa: mias && f.estado === 'completed', accion: ir({ estado: 'completed' }) },
            ];
        },
        cambiarVista(v) { this.filtros.vista = v; this.recargar(); },
        recargar() { this.pagina = 1; this.cargar(); },
        async cargar() {
            this.cargando = true;
            const p = new URLSearchParams({ vista: this.filtros.vista, estado: this.filtros.estado, page: this.pagina, per_page: 20 });
            for (const k of ['prioridad', 'modulo', 'origen', 'q']) if (this.filtros[k]) p.set(k, this.filtros[k]);
            if (this.filtros.vencidas) p.set('vencidas', 1);
            const { ok, data } = await pedir('/workflow/api/tareas?' + p);
            this.cargando = false;
            if (!ok) return this.aviso(data.message || 'No se pudieron cargar las tareas', 'error');
            this.tareas = data.tasks; this.stats = data.stats; this.total = data.total; this.ultima = data.last_page;
        },
        async abrirDetalle(id) {
            const { ok, data } = await pedir(`/workflow/tareas/${id}`);
            if (!ok) return this.aviso(data.message || 'No puedes ver esta tarea', 'error');
            this.detalle = data; this.reasignar = ''; this.comentario = '';
            try { history.replaceState(null, '', '/tareas?ver=' + id); } catch (e) {}
        },
        cerrarDetalle() { this.detalle = null; try { history.replaceState(null, '', '/tareas'); } catch (e) {} },
        async refrescar() {
            await this.cargar();
            if (this.detalle) await this.abrirDetalle(this.detalle.task.id);
            window.dispatchEvent(new CustomEvent('tareas-cambiaron'));
        },
        async accion(id, que) {
            const metodo = 'POST';
            const { ok, data } = await pedir(`/workflow/tareas/${id}/${que}`, metodo);
            this.aviso(data.message || (ok ? 'Listo' : 'No se pudo'), ok ? 'success' : 'error');
            if (ok) this.refrescar();
        },
        async completar(t, conComentario = false) {
            let comentario = '';
            if (conComentario) {
                comentario = prompt('Comentario al completar (opcional):', '');
                if (comentario === null) return;
            }
            const { ok, data } = await pedir(`/workflow/tareas/${t.id}/complete`, 'POST', { comentario });
            this.aviso(data.message || (ok ? 'Completada' : 'No se pudo'), ok ? 'success' : 'error');
            if (ok) this.refrescar();
        },
        async cambiarPrioridad(p) {
            const { ok, data } = await pedir(`/workflow/tareas/${this.detalle.task.id}/priority`, 'PUT', { priority: p });
            this.aviso(data.message || 'Listo', ok ? 'success' : 'error');
            if (ok) this.refrescar();
        },
        async enviarReasignacion() {
            const [tipo, valor] = [this.reasignar.slice(0, 1), this.reasignar.slice(2)];
            const cuerpo = tipo === 'u' ? { assigned_to: +valor } : { assigned_role: valor };
            const { ok, data } = await pedir(`/workflow/tareas/${this.detalle.task.id}/reassign`, 'PUT', cuerpo);
            this.aviso(data.message || 'Listo', ok ? 'success' : 'error');
            if (ok) this.refrescar();
        },
        async comentar() {
            const texto = this.comentario.trim();
            if (!texto) return;
            const { ok, data } = await pedir(`/workflow/tareas/${this.detalle.task.id}/comentarios`, 'POST', { texto });
            if (!ok) return this.aviso(data.message || 'No se pudo comentar', 'error');
            this.comentario = '';
            this.abrirDetalle(this.detalle.task.id);
        },
        async eliminar(t) {
            if (!confirm('¿Eliminar la tarea "' + t.title + '"?')) return;
            const { ok, data } = await pedir(`/workflow/tareas/${t.id}`, 'DELETE');
            this.aviso(data.message || 'Listo', ok ? 'success' : 'error');
            if (ok) { this.cerrarDetalle(); this.refrescar(); }
        },
        abrirFormulario(t = null) {
            this.formulario = t ? {
                id: t.id, title: t.title, description: t.description || '', priority: t.priority, due_date: t.due_date || '',
                url: t.url || '', tags: (t.tags || []).join(', '), module: t.module, asignar: '',
            } : { id: null, title: '', description: '', priority: 'medium', due_date: '', url: '', tags: '', module: 'general', asignar: '' };
        },
        async guardar() {
            const f = this.formulario;
            const cuerpo = {
                title: f.title.trim(), description: f.description, priority: f.priority, due_date: f.due_date || null,
                url: f.url.trim() || null, tags: f.tags.split(',').map(x => x.trim()).filter(Boolean),
            };
            if (!f.id) {
                cuerpo.module = f.module;
                if (f.asignar.startsWith('u:')) cuerpo.assigned_to = +f.asignar.slice(2);
                if (f.asignar.startsWith('r:')) cuerpo.assigned_role = f.asignar.slice(2);
            }
            this.guardando = true;
            const { ok, data } = await pedir(f.id ? `/workflow/tareas/${f.id}` : '/workflow/tareas', f.id ? 'PUT' : 'POST', cuerpo);
            this.guardando = false;
            if (!ok) {
                const err = data.errors ? Object.values(data.errors).flat().join(' ') : data.message;
                return this.aviso(err || 'No se pudo guardar', 'error');
            }
            this.aviso(data.message, 'success');
            this.formulario = null;
            this.refrescar();
        },

        textoVence(t) {
            if (!t.due_date) return '';
            if (['completed', 'rejected'].includes(t.status)) return 'Vencía ' + this.fechaCorta(t.due_date);
            const d = t.dias_restantes;
            if (d < 0) return `Vencida hace ${-d} día${d === -1 ? '' : 's'}`;
            if (d === 0) return 'Vence hoy';
            if (d === 1) return 'Vence mañana';
            return `Vence en ${d} días`;
        },
        fechaCorta(f) { const [a, m, d] = f.split('-'); return `${d}/${m}/${a}`; },
        fechaHora(iso) { return iso ? new Date(iso).toLocaleString('es-MX', { day: '2-digit', month: 'short', hour: '2-digit', minute: '2-digit' }) : ''; },
        colorEstado(s) {
            return { pending: 'bg-yellow-100 text-yellow-800', in_progress: 'bg-blue-100 text-blue-800', completed: 'bg-green-100 text-green-800', rejected: 'bg-red-100 text-red-700' }[s] || 'bg-gray-100 text-gray-700';
        },
        aviso(texto, tipo) {
            const t = document.createElement('div');
            t.className = 'fixed top-20 right-4 z-[99999] px-4 py-3 rounded-lg shadow-lg text-white text-sm max-w-sm '
                + ({ success: 'bg-green-600', warning: 'bg-amber-600', error: 'bg-red-600' }[tipo] || 'bg-blue-600');
            t.textContent = texto;
            document.body.appendChild(t);
            setTimeout(() => t.remove(), 3500);
        },
    };
}
</script>
@endsection
