{{-- Estilo común de las pantallas de contratos/cumplimiento/desempeño: el mismo lenguaje visual que Gestión de Contratistas.
     Todo va acotado a .erp-ui para no tocar la navegación del ERP. --}}
<style>
    .erp-ui { --azul: #083CAE; --verde: #28a745; --rojo: #dc3545; --info: #17a2b8; --ambar: #ffc107; --gris: #6c757d; --morado: #6f42c1; }

    /* Encabezado de la tarjeta: título centrado como en Gestión de Contratistas */
    .erp-ui .erp-head { background: #f4f6f9; border-bottom: 2px solid var(--azul); padding: 15px 20px; text-align: center; }
    .erp-ui .erp-head h2 { color: var(--azul); font-weight: bold; margin: 0; font-size: 24px; }
    .erp-ui .erp-head .erp-sub { color: var(--gris); font-size: 14px; margin-top: 4px; }
    .erp-ui .erp-head .erp-folio { color: #495057; font-size: 18px; font-weight: 600; margin-left: 6px; }

    /* Botones */
    .erp-ui .erp-toolbar { display: flex; gap: 10px; flex-wrap: wrap; align-items: center; margin-bottom: 15px; }
    .erp-ui .erp-btn { border: none; border-radius: 6px; padding: 8px 20px; cursor: pointer; display: inline-flex; align-items: center; gap: 6px;
        color: #fff; background: var(--azul); font-size: 14px; line-height: 1.4; text-decoration: none; white-space: nowrap; }
    .erp-ui .erp-btn:hover { filter: brightness(.93); color: #fff; }
    .erp-ui .erp-btn:disabled { opacity: .55; cursor: not-allowed; }
    .erp-ui :is(.erp-btn, .erp-ico).b-info { background: var(--info); } .erp-ui :is(.erp-btn, .erp-ico).b-verde { background: var(--verde); } .erp-ui :is(.erp-btn, .erp-ico).b-rojo { background: var(--rojo); }
    .erp-ui :is(.erp-btn, .erp-ico).b-gris { background: var(--gris); } .erp-ui :is(.erp-btn, .erp-ico).b-oscuro { background: #343a40; } .erp-ui :is(.erp-btn, .erp-ico).b-morado { background: var(--morado); }
    .erp-ui :is(.erp-btn, .erp-ico).b-ambar { background: var(--ambar); color: #212529; }
    .erp-ui :is(.erp-btn, .erp-ico).b-linea { background: #fff; color: var(--rojo); border: 1px solid var(--rojo); }
    /* Botón de acción por fila: cuadro de color sólido como Ver / Editar / Eliminar del listado */
    .erp-ui .erp-ico { display: inline-flex; align-items: center; justify-content: center; gap: 4px; min-width: 30px; height: 28px; padding: 0 8px; border: none;
        border-radius: 4px; background: var(--azul); color: #fff; font-size: 12px; font-weight: 600; cursor: pointer; text-decoration: none; }
    .erp-ui .erp-ico:hover { filter: brightness(.92); color: #fff; }
    .erp-ui .erp-btn.chico { padding: 5px 12px; font-size: 13px; }

    /* Navegación por secciones (mismo botón que Listado / Dashboard / Asignaciones) */
    .erp-ui .erp-nav { display: flex; gap: 8px; margin-bottom: 20px; flex-wrap: wrap; justify-content: center; }
    .erp-ui .erp-nav button { background: var(--gris); color: #fff; border: none; border-radius: 6px; padding: 10px 22px; font-size: 14px; cursor: pointer;
        display: flex; align-items: center; gap: 8px; }
    .erp-ui .erp-nav button.activo { background: var(--azul); }
    .erp-ui .erp-nav .cuenta { background: rgba(255, 255, 255, .28); border-radius: 10px; padding: 0 8px; font-size: 12px; font-weight: 700; }

    /* Indicadores (custom-card) */
    .erp-ui .erp-kpis { display: flex; flex-wrap: wrap; gap: 15px; margin-bottom: 20px; justify-content: center; }
    .erp-ui .erp-kpis > * { flex: 1 1 160px; }
    .erp-ui .erp-kpi { --c: var(--azul); border: 2px solid var(--c); border-radius: 10px; padding: 12px 16px; background: #fff; box-shadow: 0 2px 4px rgba(0, 0, 0, .05); text-align: center; }
    .erp-ui .erp-kpi .k-label { color: var(--gris); font-size: 12px; font-weight: 600; text-transform: uppercase; margin-bottom: 4px; }
    .erp-ui .erp-kpi .k-valor { color: var(--c); font-size: 24px; font-weight: bold; line-height: 1.25; }
    .erp-ui .erp-kpi .k-nota { color: var(--gris); font-size: 12px; }
    .erp-ui .erp-kpi.c-verde { --c: var(--verde); } .erp-ui .erp-kpi.c-rojo { --c: var(--rojo); } .erp-ui .erp-kpi.c-info { --c: var(--info); }
    .erp-ui .erp-kpi.c-ambar { --c: #e0a800; border-color: var(--ambar); } .erp-ui .erp-kpi.c-morado { --c: var(--morado); } .erp-ui .erp-kpi.c-gris { --c: #495057; border-color: #ced4da; }

    /* Paneles y títulos de sección */
    .erp-ui .erp-panel { border: 1px solid #dee2e6; border-radius: 8px; padding: 15px; background: #fff; margin-bottom: 20px; }
    .erp-ui .erp-h4 { color: var(--azul); font-size: 17px; font-weight: 600; margin: 0 0 12px; }

    /* Campos con borde, como el buscador y los filtros del listado */
    .erp-ui input:not([type=checkbox]):not([type=radio]):not([type=range]):not([type=file]):not([type=color]), .erp-ui select, .erp-ui textarea {
        border: 1px solid #ced4da; border-radius: 6px; padding: 6px 10px; background-color: #fff; font-size: 14px; }
    .erp-ui input:focus, .erp-ui select:focus, .erp-ui textarea:focus { border-color: var(--azul); box-shadow: 0 0 0 3px rgba(8, 60, 174, .15); outline: none; }
    .erp-ui input:disabled, .erp-ui select:disabled, .erp-ui textarea:disabled { background-color: #e9ecef; color: #495057; }
    .erp-ui table input:not([type=checkbox]), .erp-ui table select { padding: 4px 6px; font-size: 13px; }

    /* Tablas: encabezado azul, contenedor redondeado y filas alternas como el listado de contratistas */
    .erp-ui .overflow-x-auto:has(> table) { border: 1px solid #dee2e6; border-radius: 8px; background: #fff; }
    .erp-ui table { width: 100%; border-collapse: collapse; font-size: 13px; }
    .erp-ui table thead, .erp-ui table thead tr { background-color: var(--azul); color: #fff; }
    .erp-ui table th { padding: 11px 10px; font-weight: 600; white-space: nowrap; }
    .erp-ui table td { padding: 9px 10px; border-bottom: 1px solid #eef0f3; vertical-align: middle; }
    .erp-ui table tbody tr:nth-child(even):not([class*="bg-"]) { background-color: #f8f9fa; }
    .erp-ui table tbody tr:hover:not([class*="bg-"]) { background-color: #eef3fc; }

    /* Estatus tipo píldora (Activo / Bajo / Medio del listado) */
    .erp-ui .erp-badge { display: inline-block; border-radius: 999px; padding: 3px 10px; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: .02em; white-space: nowrap; }

    /* Paleta de Tailwind llevada a los colores del ERP */
    .erp-ui .rounded { border-radius: 6px; }
    .erp-ui .bg-green-600 { background-color: var(--verde); } .erp-ui .hover\:bg-green-700:hover { background-color: #218838; }
    .erp-ui .bg-red-600 { background-color: var(--rojo); } .erp-ui .bg-gray-700 { background-color: var(--gris); } .erp-ui .hover\:bg-gray-800:hover { background-color: #5a6268; }
    .erp-ui .bg-blue-600 { background-color: var(--azul); } .erp-ui .bg-cyan-600 { background-color: var(--info); } .erp-ui .bg-purple-600 { background-color: var(--morado); }
    .erp-ui .bg-amber-500 { background-color: var(--ambar); color: #212529; }
    .erp-ui .bg-green-100 { background-color: #d4edda; } .erp-ui .text-green-800 { color: #155724; }
    .erp-ui .bg-red-100 { background-color: #f8d7da; } .erp-ui .text-red-700, .erp-ui .text-red-800 { color: #a71d2a; }
    .erp-ui .bg-amber-100 { background-color: #fff3cd; } .erp-ui .text-amber-800 { color: #856404; }
    .erp-ui .bg-cyan-100 { background-color: #d1ecf1; } .erp-ui .text-cyan-800 { color: #0c5460; }
    .erp-ui .bg-blue-100 { background-color: #dbe5fb; } .erp-ui .text-blue-800 { color: var(--azul); }
    .erp-ui .text-blue-700 { color: var(--azul); }
</style>
