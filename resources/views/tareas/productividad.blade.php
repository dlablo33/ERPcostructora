<section x-cloak x-show="seccionTareas === 'productividad'" aria-labelledby="productividadTitulo"
         class="space-y-4" x-data="panelProductividadTareas()" @productividad-abrir.window="abrir()"
         @tareas-cambiaron.window="if (seccionTareas === 'productividad') cargar()">
    <div class="bg-white rounded-xl border border-gray-200 p-4 sm:p-5">
        <h2 id="productividadTitulo" class="text-xl font-bold text-gray-900">Productividad</h2>
        <p class="mt-1 text-sm text-gray-600">Cierres del periodo y carga actual por usuario.</p>
        <form @submit.prevent="seleccionar('completadas')" class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-6 lg:items-end">
            @if($veTodo)
                <label class="text-sm font-medium text-gray-700">Usuario
                    <select x-model="filtros.usuario" class="block w-full mt-1 rounded-lg border-gray-300 text-sm text-gray-900 bg-white">
                        <option value="">Mi cuenta</option>
                        @foreach($usuarios as $persona)
                            <option value="{{ $persona['id'] }}">{{ $persona['name'] }}</option>
                        @endforeach
                    </select>
                </label>
            @endif
            <label class="text-sm font-medium text-gray-700">Desde
                <input type="date" x-model="filtros.desde" required class="block w-full mt-1 rounded-lg border-gray-300 text-sm text-gray-900 bg-white">
            </label>
            <label class="text-sm font-medium text-gray-700">Hasta
                <input type="date" x-model="filtros.hasta" :min="filtros.desde" required class="block w-full mt-1 rounded-lg border-gray-300 text-sm text-gray-900 bg-white">
            </label>
            <label class="text-sm font-medium text-gray-700">Módulo
                <select x-model="filtros.modulo" class="block w-full mt-1 rounded-lg border-gray-300 text-sm text-gray-900 bg-white">
                    <option value="">Todos</option>
                    @foreach($modulos as $clave => $nombre)
                        <option value="{{ $clave }}">{{ $nombre }}</option>
                    @endforeach
                </select>
            </label>
            <label class="text-sm font-medium text-gray-700">Origen
                <select x-model="filtros.origen" class="block w-full mt-1 rounded-lg border-gray-300 text-sm text-gray-900 bg-white">
                    <option value="">Todos</option>
                    <option value="manual">Manual</option>
                    <option value="auto">Automático</option>
                </select>
            </label>
            <button type="submit" :disabled="cargando" class="rounded-lg bg-[#083CAE] text-white font-semibold px-4 py-2 text-sm disabled:opacity-50">Consultar</button>
        </form>
        <p class="mt-3 text-sm text-gray-600">Fechas de Ciudad de México. La puntualidad se calcula con la fecha límite registrada y solo incluye cierres con plazo.</p>
    </div>

    <p x-show="cargando" role="status" class="p-4 bg-blue-50 rounded-lg text-sm text-blue-900">Cargando productividad…</p>
    <p x-show="error" x-text="error" role="alert" class="p-4 bg-red-50 rounded-lg text-sm text-red-800"></p>

    <template x-if="reporte">
        <div class="space-y-4">
            <div class="grid lg:grid-cols-3 gap-4">
                <div class="lg:col-span-2 bg-white rounded-xl border border-gray-200 p-4">
                    <h3 class="font-semibold text-gray-900" x-text="reporte.usuario"></h3>
                    <div class="mt-3 grid grid-cols-2 sm:grid-cols-3 gap-2">
                        <template x-for="[id, nombre] in Object.entries(etiquetas)" :key="id">
                            <button type="button" @click="seleccionar(id)" :aria-pressed="indicador === id"
                                    class="text-left rounded-lg border px-3 py-2"
                                    :class="indicador === id ? 'bg-blue-50 border-blue-500' : 'border-gray-200 hover:bg-gray-50'">
                                <span class="block text-xs text-gray-600" x-text="nombre"></span>
                                <strong class="block text-xl text-[#083CAE]" x-text="reporte.indicadores[id]"></strong>
                            </button>
                        </template>
                    </div>
                </div>
                <div class="bg-white rounded-xl border border-gray-200 p-4">
                    <h3 class="font-semibold text-gray-900">Cumplimiento en plazo</h3>
                    <p class="text-2xl font-bold mt-2 text-[#083CAE]" x-text="reporte.cumplimiento === null ? '—' : reporte.cumplimiento + '%'"></p>
                    <template x-if="reporte.cumplimiento !== null">
                        <progress class="w-full mt-2" max="100" :value="reporte.cumplimiento" aria-label="Cumplimiento en plazo"></progress>
                    </template>
                    <p x-show="reporte.cumplimiento === null" class="text-sm text-gray-600 mt-2">Sin cierres con fecha límite en el periodo.</p>
                    <h4 class="font-medium text-sm mt-4 text-gray-800">Completadas por módulo</h4>
                    <ul class="mt-2 divide-y divide-gray-100">
                        <template x-for="modulo in reporte.modulos" :key="modulo.nombre">
                            <li class="flex justify-between gap-3 py-1.5 text-sm"><span x-text="modulo.nombre"></span><strong x-text="modulo.total"></strong></li>
                        </template>
                    </ul>
                    <p x-show="!reporte.modulos.length" class="text-sm text-gray-600">Sin tareas completadas en el periodo.</p>
                </div>
            </div>
            <div class="bg-white rounded-xl border border-gray-200 overflow-hidden">
                <header class="px-4 py-3 border-b border-gray-100">
                    <h3 class="font-semibold text-gray-900" x-text="etiquetas[indicador]"></h3>
                    <p class="text-sm text-gray-600" x-text="reporte.total + ' tareas'"></p>
                </header>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-gray-50 text-gray-700">
                            <tr><th scope="col" class="p-3">Tarea</th><th scope="col" class="p-3">Módulo</th><th scope="col" class="p-3">Estado</th><th scope="col" class="p-3">Fecha</th></tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <template x-for="fila in reporte.detalle" :key="fila.id">
                                <tr>
                                    <td class="p-3">
                                        <button type="button" x-show="fila.puede_ver" class="text-left text-[#083CAE] underline" @click="abrirDetalle(fila.id)" x-text="fila.titulo"></button>
                                        <span x-show="!fila.puede_ver" x-text="fila.titulo"></span>
                                    </td>
                                    <td class="p-3" x-text="fila.modulo"></td><td class="p-3" x-text="fila.estado"></td><td class="p-3 whitespace-nowrap" x-text="fechaProductividad(fila.fecha)"></td>
                                </tr>
                            </template>
                            <tr x-show="!reporte.detalle.length"><td colspan="4" class="p-4 text-gray-600">Sin tareas para este indicador y filtros.</td></tr>
                        </tbody>
                    </table>
                </div>
                <nav x-show="reporte.ultima > 1" aria-label="Páginas de productividad" class="flex items-center justify-between gap-3 p-3 border-t border-gray-100 text-sm">
                    <button type="button" class="px-3 py-1 border rounded disabled:opacity-40" :disabled="cargando || pagina <= 1" @click="pagina--; cargar()">Anterior</button>
                    <span x-text="'Página ' + pagina + ' de ' + reporte.ultima"></span>
                    <button type="button" class="px-3 py-1 border rounded disabled:opacity-40" :disabled="cargando || pagina >= reporte.ultima" @click="pagina++; cargar()">Siguiente</button>
                </nav>
            </div>
        </div>
    </template>
</section>
