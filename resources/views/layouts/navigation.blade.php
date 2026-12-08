<!DOCTYPE html>
<html lang="es">
<head>

<script>
@auth
    window.userId = {{ Auth::id() }};
    window.userName = '{{ Auth::user()->name }}';
    window.isAuthenticated = true;
@else
    window.userId = null;
    window.userName = '';
    window.isAuthenticated = false;
    window.location.href = '{{ route("login") }}';
@endauth
window.baseUrl = '{{ url('/') }}';
</script>
    
     <!-- ===== PWA META TAGS ===== -->
    <link rel="manifest" href="/manifest.json">
    <meta name="theme-color" content="#083CAE">
    
    <!-- iOS / Apple específico -->
     <meta http-equiv="refresh" content="6000">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="ERP Dash">
    
    <!-- Íconos para iOS (Apple Touch Icons) -->
    <link rel="apple-touch-icon" href="/images/icons/icon-192x192.png">
    <link rel="apple-touch-icon" sizes="72x72" href="/images/icons/icon-72x72.png">
    <link rel="apple-touch-icon" sizes="96x96" href="/images/icons/icon-96x96.png">
    <link rel="apple-touch-icon" sizes="128x128" href="/images/icons/icon-128x128.png">
    <link rel="apple-touch-icon" sizes="144x144" href="/images/icons/icon-144x144.png">
    <link rel="apple-touch-icon" sizes="152x152" href="/images/icons/icon-152x152.png">
    <link rel="apple-touch-icon" sizes="192x192" href="/images/icons/icon-192x192.png">
    <link rel="apple-touch-icon" sizes="256x256" href="/images/icons/icon-256x256.png">
    <link rel="apple-touch-icon" sizes="384x384" href="/images/icons/icon-384x384.png">
    <link rel="apple-touch-icon" sizes="512x512" href="/images/icons/icon-512x512.png">

    
    <meta charset="UTF-8">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'MejoraSoft')</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>[x-cloak] { display: none !important; }</style>
    <script src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js" defer></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        'construction-blue': '#083CAE',
                        'construction-dark': '#083CAE',
                        'construction-light': '#3b82f6',
                        'construction-orange': '#f97316',
                        'construction-green': '#10b981',
                        'construction-purple': '#8b5cf6',
                        'construction-yellow': '#f59e0b',
                        'construction-red': '#ef4444'
                    }
                }
            }
        }
    </script>

<style>
    /* ========== VARIABLES DE COLOR ========== */
    :root {
        --color-primary: #083CAE;
        --color-secondary: #2CBF1F;
        --color-accent: #eaf512;
        --color-red: #FF0000;
        --navbar-height: 64px;
        --tabbar-height: 40px;
        --total-header-height: calc(var(--navbar-height) + var(--tabbar-height));
        --sidebar-width: 260px;
        --logo-max-height: 48px; /* NUEVO: controla el alto máximo del logo */
    }

    /* ========== RESET ========== */
    body {
        margin: 0;
        padding: 0;
        overflow-x: hidden;
        font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, sans-serif;
        min-height: 100vh;
        display: flex;
        flex-direction: column;
    }

    /* Contenedor principal para footer pegajoso */
    .app-wrapper {
        flex: 1;
        display: flex;
        flex-direction: column;
        min-height: 100vh;
    }

    /* ========== NAVBAR SUPERIOR ========== */
    nav.bg-construction-dark {
        z-index: 2500 !important;
        position: fixed !important;
        top: 0;
        left: 0;
        right: 0;
        height: var(--navbar-height);
        background-color: #083CAE !important;
    }

    nav.bg-construction-dark .desktop-menu button i {
        color: #eaf512 !important;
        transition: all 0.3s ease;
    }

    nav.bg-construction-dark .desktop-menu button:hover i {
        color: white !important;
    }

    nav.bg-construction-dark .desktop-menu button:hover span {
        color: #000000 !important;
        font-weight: bold !important;
    }

    nav.bg-construction-dark .desktop-menu button {
        transition: all 0.3s ease;
    }

    nav.bg-construction-dark .desktop-menu button:hover {
        background-color: transparent !important;
    }

    nav.bg-construction-dark .desktop-menu button:hover i {
        color: #000000 !important;
    }

    .desktop-menu button i.fa-star {
        color: #eaf512 !important;
        font-size: 1.2rem;
    }

/* ========== LOGO (CORREGIDO SIN CAMBIAR TAMAÑO) ========== */
nav.bg-construction-dark .flex.items-center.space-x-3 {
    pointer-events: none;
    position: relative;
    z-index: 1 !important;
    height: var(--navbar-height);   /* el contenedor mide igual que el navbar */
    overflow: hidden;               /* recorta visualmente lo que sobresale, sin encoger */
    display: flex;
    align-items: center;
}

nav.bg-construction-dark .flex.items-center.space-x-3 a {
    pointer-events: auto;
    position: relative;
    z-index: 2 !important;
    display: flex;
    align-items: center;
    height: 100%;                   /* el link solo ocupa el alto del navbar */
    max-height: var(--navbar-height);
    overflow: hidden;
}

nav.bg-construction-dark .flex.items-center.space-x-3 img {
    pointer-events: none !important;
    max-height: 180px !important;   /* MANTIENE tu tamaño original */
    width: auto !important;         /* MANTIENE proporción */
    display: block;
    object-fit: contain;
}

    /* ========== BARRA DE PESTAÑAS (CORREGIDO z-index) ========== */
    .tab-navigation-bar {
        background-color: var(--color-secondary) !important;
        height: var(--tabbar-height);
        display: flex;
        align-items: center;
        padding: 0 15px;
        box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        position: fixed;
        top: var(--navbar-height);
        left: 0;
        right: 0;
        z-index: 2400;                /* CORREGIDO: antes 1000. Ahora por debajo del navbar (2500) pero por encima del contenido */
        transition: left 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        border-bottom: 2px solid #FF0000 !important;
        pointer-events: auto !important;
        isolation: isolate;
    }

    .tab-navigation-bar.sidebar-open {
        left: var(--sidebar-width);
        width: calc(100% - var(--sidebar-width));
    }

    .close-all-tabs-container {
        background-color: #FF0000 !important;
        height: 100%;
        display: flex;
        align-items: center;
        padding: 0 20px;
        margin-left: -15px;
        border-right: 2px solid #cc0000;
        position: relative !important;
        z-index: 10001 !important;
        pointer-events: auto !important;
        flex-shrink: 0;               /* NUEVO: evita que se comprima */
    }

    .close-all-tabs-btn {
        background-color: transparent !important;
        border: none !important;
        color: white !important;
        font-weight: bold !important;
        padding: 6px 0 !important;
        transition: all 0.3s ease !important;
        text-transform: uppercase !important;
        font-size: 12px !important;
        letter-spacing: 0.5px !important;
        display: flex;
        align-items: center;
        gap: 8px;
        position: relative !important;
        z-index: 10002 !important;
        cursor: pointer !important;
        pointer-events: auto !important;
    }

    .close-all-tabs-btn:hover {
        transform: translateY(-2px);
        text-shadow: 0 2px 4px rgba(0,0,0,0.3);
    }

    .close-all-tabs-btn i {
        color: white !important;
        font-size: 14px;
    }

    #tabsNavContainer {
        display: flex;
        align-items: center;
        overflow-x: auto;
        overflow-y: hidden;
        flex: 1 1 0;
        min-width: 0;
        height: 100%;
        scrollbar-width: thin;
        padding-left: 10px;
        position: relative;
        overscroll-behavior-inline: contain;
    }

    .tab-scroll-button {
        flex: 0 0 32px;
        height: 32px;
        color: white;
        border-radius: 5px;
    }

    .tab-scroll-button:hover:not(:disabled) { background: rgba(255,255,255,.2); }
    .tab-scroll-button:disabled { opacity: .35; }

    #tabsNavContainer::-webkit-scrollbar {
        height: 3px;
    }

    #tabsNavContainer::-webkit-scrollbar-track {
        background: rgba(255,255,255,0.1);
    }

    #tabsNavContainer::-webkit-scrollbar-thumb {
        background: rgba(255,255,255,0.3);
        border-radius: 3px;
    }

    .tab-item {
        cursor: pointer;
        flex: 0 0 auto;
        max-width: 200px;
        position: relative !important;
        user-select: none;
        transition: color 0.15s ease;
        z-index: 10001 !important;
        pointer-events: auto !important;
    }

    .tab-open { display: inline-flex; align-items: center; min-width: 0; text-align: left; }
    .tab-open:focus-visible, .tab-scroll-button:focus-visible, .tab-item .close-tab:focus-visible {
        outline: 2px solid #2CBF1F;
        outline-offset: -2px;
    }
    .tab-item:focus-within .close-tab { opacity: 1; }

    .tab-item .close-tab {
        transition: opacity 0.15s ease;
        z-index: 10002 !important;
        pointer-events: auto !important;
    }

    .tab-item:hover .close-tab {
        opacity: 1 !important;
    }

    .close-tab:hover {
        background-color: rgba(255, 255, 255, 0.2);
    }

    .tab-context-menu {
        animation: fadeIn 0.15s ease;
        box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        z-index: 10003 !important;
    }

    .context-menu-item {
        transition: background-color 0.15s ease;
    }

    .context-menu-item:hover {
        background-color: #f3f4f6;
    }

    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(-5px); }
        to { opacity: 1; transform: translateY(0); }
    }

    /* ========== BARRA LATERAL DE SECCIÓN ========== */
    .section-sidebar {
        position: fixed;
        top: var(--navbar-height);
        left: -380px;
        width: var(--sidebar-width);
        height: calc(100vh - var(--navbar-height));
        background: #083CAE;
        box-shadow: 2px 0 15px rgba(0,0,0,0.15);
        z-index: 9000;
        transition: left 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        display: flex;
        flex-direction: column;
        overflow-y: auto;
        border-radius: 0 12px 12px 0;
    }

    .section-sidebar.open {
        left: 0;
    }

    .section-sidebar-header {
        background: #083CAE;
        padding: 1.25rem 1.5rem;
        color: white;
        display: flex;
        justify-content: space-between;
        align-items: center;
        border-bottom: 1px solid rgba(255,255,255,0.1);
    }

    .section-sidebar-title {
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .section-sidebar-title i {
        font-size: 1.5rem;
        color: #ffff00;
    }

    .section-sidebar-title h2 {
        font-size: 1.25rem;
        font-weight: 700;
        margin: 0;
        color: white;
    }

    .section-sidebar-close {
        background: rgba(255,255,255,0.15);
        border: none;
        color: white;
        width: 36px;
        height: 36px;
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: all 0.2s ease;
    }

    .section-sidebar-close:hover {
        background: rgba(255,255,255,0.25);
        transform: rotate(90deg);
    }

    .section-sidebar-content {
        flex: 1;
        overflow-y: auto;
        padding: 1.25rem;
        background: #083CAE;
    }

    .sidebar-menu-group {
        margin-bottom: 0rem;
    }

    .sidebar-menu-title {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 0.5rem 1rem;
        background: transparent;
        border-radius: 10px;
        color: white;
        font-weight: 600;
        font-size: 0.95rem;
        margin-bottom: 0.5rem;
        cursor: pointer;
        transition: all 0.2s ease;
    }

    .sidebar-menu-title span i {
        color: #ffff00;
        margin-right: 8px;
    }

    .sidebar-menu-title i:last-child {
        color: #ffff00;
        transition: transform 0.3s ease;
        font-size: 0.85rem;
    }

    .sidebar-menu-title.expanded i:last-child {
        transform: rotate(90deg);
    }

    .sidebar-menu-title:hover {
        background: rgba(255,255,255,0.18);
    }

    .sidebar-submenu {
        max-height: 0;
        overflow: hidden;
        transition: max-height 0.3s ease;
        margin-left: 0.5rem;
        padding-left: 0.5rem;
        border-left: 2px solid rgba(255,255,255,0.2);
    }

    .sidebar-submenu.expanded {
        max-height: 800px;
    }

    .sidebar-submenu-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 0.7rem 1.25rem;
        color: white;
        border-radius: 8px;
        cursor: pointer;
        transition: all 0.2s ease;
        margin: 2px 0;
        font-size: 0.9rem;
        background: transparent;
    }

    .sidebar-submenu-item i:first-child {
        width: 20px;
        margin-right: 12px;
        color: #ffff00;
        font-size: 0.9rem;
    }

    .favorite-star {
        color: rgba(255,255,255,0.5);
        transition: all 0.2s ease;
        cursor: pointer;
    }

    .favorite-star.active {
        color: #ffff00;
        text-shadow: 0 0 5px rgba(255,255,0,0.5);
    }

    .favorite-star:hover {
        color: #ffff00;
        transform: scale(1.2);
    }

    .sidebar-submenu-item:hover {
        background: rgba(255,255,255,0.15);
        color: white;
    }

    .sidebar-submenu-item:hover .favorite-star {
        color: #ffff00;
    }

    /* ========== BARRA LATERAL DE FAVORITOS ========== */
    .quick-sidebar {
        position: fixed;
        top: var(--navbar-height);
        right: -380px;
        width: 280px;
        height: calc(100vh - var(--navbar-height));
        background: #083CAE;
        box-shadow: -5px 0 15px rgba(0,0,0,0.15);
        z-index: 20000 !important;
        transition: right 0.3s ease-in-out;
        overflow-y: auto;
        display: flex;
        flex-direction: column;
        border-radius: 8px 0 0 8px;
    }

    .quick-sidebar.open {
        right: 0;
    }

    .quick-sidebar .bg-construction-dark {
        background: #083CAE !important;
        padding: 1.25rem 1.5rem;
        border-bottom: 1px solid rgba(255,255,255,0.1);
    }

    .quick-sidebar h3 {
        color: white;
        font-weight: 700;
        font-size: 1.2rem;
    }

    .quick-sidebar h3 i {
        color: #ffff00;
    }

    .favorite-item {
        background: rgba(255,255,255,0.1);
        border-radius: 10px;
        padding: 0.75rem 1rem;
        margin-bottom: 0.75rem;
        display: flex;
        align-items: center;
        transition: all 0.2s ease;
        border-left: 4px solid #ffff00;
        cursor: pointer;
    }

    .favorite-item:hover {
        background: rgba(255,255,255,0.2);
        transform: translateX(-5px);
    }

    .favorite-item i {
        color: #eaf512;
        margin-right: 12px;
        font-size: 1rem;
    }

    .favorite-item-content {
        flex: 1;
    }

    .favorite-item-title {
        color: white;
        font-weight: 600;
        font-size: 0.9rem;
        margin-bottom: 2px;
    }

    .favorite-item-path {
        color: rgba(255,255,255,0.6);
        font-size: 0.7rem;
    }

    .favorite-item-remove {
        color: rgba(255,255,255,0.5);
        cursor: pointer;
        padding: 5px;
        border-radius: 5px;
        transition: all 0.2s ease;
    }

    .favorite-item-remove:hover {
        color: #ef4444;
        background: rgba(239,68,68,0.2);
    }

    /* BOTÓN FLOTANTE */
    .sidebar-toggle-btn {
        position: fixed;
        bottom: 25px;
        right: 25px;
        width: 56px;
        height: 56px;
        border-radius: 50%;
        background: #083CAE;
        color: white;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        box-shadow: 0 4px 12px rgba(8, 60, 174, 0.4);
        transition: all 0.3s ease;
        z-index: 1002;
        border: 2px solid rgba(255,255,255,0.2);
    }

    .sidebar-toggle-btn i {
        color: #ffff00;
        font-size: 1.4rem;
    }

    .sidebar-toggle-btn:hover {
        background: #0a4ad0;
        transform: scale(1.05);
    }

    #favorite-count {
        background: #f59e0b !important;
        border: 2px solid white;
    }

    /* ========== CONTENIDO PRINCIPAL ========== */
    .main-content-container {
        margin-top: var(--total-header-height);
        flex: 1;
        transition: margin-left 0.3s ease, width 0.3s ease;
        padding: 1.5rem;
        width: 100%;
        box-sizing: border-box;
    }

    .main-content-container.sidebar-open {
        margin-left: var(--sidebar-width);
        width: calc(100% - var(--sidebar-width));
    }

    /* ========== MENÚ HAMBURGUESA MÓVIL ========== */
    .mobile-menu-sidebar {
        position: fixed;
        top: 0;
        left: -100%;
        width: 85%;
        max-width: 320px;
        height: 100vh;
        background: #083CAE;
        z-index: 1100;
        transition: left 0.3s ease;
        overflow-y: auto;
        padding-top: var(--navbar-height);
    }

    .mobile-menu-sidebar.open {
        left: 0;
    }

    .mobile-menu-header {
        padding: 1.25rem;
        border-bottom: 1px solid rgba(255,255,255,0.1);
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .mobile-menu-header h3 {
        color: white;
        font-weight: 700;
        font-size: 1.2rem;
    }

    .mobile-menu-header i {
        color: #ffff00;
    }

    .mobile-menu-items {
        padding: 1rem;
    }

    .mobile-menu-item {
        display: flex;
        align-items: center;
        padding: 1rem 1.25rem;
        color: white;
        border-radius: 10px;
        margin-bottom: 0.5rem;
        transition: all 0.2s ease;
        background: rgba(255,255,255,0.08);
    }

    .mobile-menu-item i {
        width: 24px;
        margin-right: 15px;
        color: #ffff00;
        font-size: 1.1rem;
    }

    .mobile-menu-item span {
        font-weight: 500;
    }

    .mobile-menu-item:hover {
        background: rgba(255,255,255,0.15);
    }

    .mobile-overlay {
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: rgba(0,0,0,0.6);
        z-index: 1040;
        opacity: 0;
        visibility: hidden;
        transition: all 0.3s ease;
    }

    .mobile-overlay.active {
        opacity: 1;
        visibility: visible;
    }

    /* ========== NOTIFICACIONES ========== */
    .notifications-menu {
        position: absolute;
        right: 0;
        top: 100%;
        width: 400px;
        background: white;
        border-radius: 12px;
        box-shadow: 0 10px 25px rgba(0,0,0,0.15);
        z-index: 200000 !important;
        margin-top: 10px;
        overflow: hidden;
        border: 1px solid rgba(8,60,174,0.1);
    }

    .notifications-header {
        background: #083CAE;
        padding: 1rem 1.25rem;
        color: white;
    }

    .notifications-header h3 i {
        color: #ffff00;
    }

    /* ========== ESTILOS DEL CHAT ========== */
    .chat-widget-container {
        position: relative;
        z-index: 200000 !important;
    }

    .chat-panel {
        position: fixed !important;
        top: 80px !important;
        right: 20px !important;
        width: min(var(--chat-width, 520px), calc(100vw - 40px));
        height: min(var(--chat-height, 650px), calc(100dvh - 96px));
        display: flex;
        flex-direction: column;
        background: white;
        border-radius: 16px;
        box-shadow: 0 20px 35px -10px rgba(0, 0, 0, 0.2);
        z-index: 200000 !important;
        overflow: hidden;
        animation: slideIn 0.2s ease-out;
    }

    @keyframes slideIn {
        from {
            opacity: 0;
            transform: translateY(-10px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .chat-header {
        background: linear-gradient(135deg, #083CAE 0%, #0a4ad0 100%);
        padding: 1rem 1.25rem;
        color: white;
    }

    .chat-header h3 {
        font-size: 1.1rem;
        font-weight: 600;
        margin: 0;
    }

    .chat-header p {
        font-size: 0.7rem;
        opacity: 0.8;
        margin-top: 2px;
    }

    .chat-users-list {
        flex: 1;
        min-height: 0;
        overflow-y: auto;
    }

    .chat-user-item {
        display: flex;
        align-items: center;
        padding: 0.75rem 1rem;
        cursor: pointer;
        transition: all 0.2s ease;
        border-bottom: 1px solid #f0f0f0;
    }

    .chat-user-item:hover {
        background-color: #f8fafc;
    }

    .chat-user-item.active {
        background-color: #eef2ff;
        border-left: 3px solid #083CAE;
    }

    .chat-user-avatar {
        width: 42px;
        height: 42px;
        background: linear-gradient(135deg, #e0e7ff 0%, #c7d2fe 100%);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-right: 12px;
        flex-shrink: 0;
    }

    .chat-user-avatar i {
        font-size: 1.2rem;
        color: #083CAE;
    }

    .chat-user-info {
        flex: 1;
        min-width: 0;
    }

    .chat-user-name {
        font-weight: 600;
        color: #1f2937;
        font-size: 0.9rem;
        margin-bottom: 2px;
    }

    .chat-user-email {
        font-size: 0.7rem;
        color: #6b7280;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .chat-user-badge {
        background-color: #ef4444;
        color: white;
        font-size: 0.7rem;
        font-weight: 600;
        border-radius: 20px;
        padding: 2px 8px;
        min-width: 22px;
        text-align: center;
    }

    .chat-conversation {
        display: flex;
        flex-direction: column;
        flex: 1;
        min-height: 0;
    }

    .chat-conversation-header {
        background-color: #f9fafb;
        padding: 0.75rem 1rem;
        border-bottom: 1px solid #e5e7eb;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .chat-conversation-header h4 {
        font-size: 0.9rem;
        font-weight: 600;
        color: #1f2937;
        margin: 0;
    }

    .chat-conversation-header button {
        background: none;
        border: none;
        color: #9ca3af;
        cursor: pointer;
        padding: 6px;
        border-radius: 8px;
        transition: all 0.2s;
    }

    .chat-conversation-header button:hover {
        background-color: #e5e7eb;
        color: #4b5563;
    }

    .chat-messages-area {
        flex: 1;
        min-height: 0;
        overflow-y: auto;
        padding: 1rem;
        background-color: #f9fafb;
        display: flex;
        flex-direction: column;
        gap: 0.75rem;
    }

    .chat-user-item { width: 100%; text-align: left; }
    .chat-mode-tabs { display: flex; gap: 8px; padding: 10px 12px; background: #edf3ff; }
    .chat-mode-tabs button { flex: 1; padding: 9px; border-radius: 8px; color: #062D8A; font-weight: 600; }
    .chat-mode-tabs button[aria-pressed="true"] { background: #083CAE; color: white; }
    .chat-attachment { display: block; text-decoration: underline; overflow-wrap: anywhere; }
    .chat-attachment img { max-width: min(225px, 100%); max-height: 170px; object-fit: contain; border-radius: 8px; margin-bottom: 5px; }
    .chat-file-picker { display: block; padding: 8px 14px; background: #edf3ff; font-size: 13px; overflow-wrap: anywhere; }
    .chat-assistant-state { color: #52627a; font-size: 12px; text-align: center; }
    .chat-contact-search { padding: 12px 16px; border-bottom: 1px solid #e5e7eb; }
    .chat-contact-search input { width: 100%; border: 1px solid #cbd5e1; border-radius: 8px; padding: 8px 10px; }
    #chat-contact-search,
    #chat-contact-search:focus,
    #chat-contact-search:-webkit-autofill {
        background: #fff !important;
        color: #111827 !important;
        -webkit-text-fill-color: #111827 !important;
        caret-color: #111827 !important;
    }
    #chat-contact-search::placeholder {
        color: #64748b !important;
        -webkit-text-fill-color: #64748b !important;
    }
    .chat-history-control { align-self: center; padding: 6px 12px; border-radius: 8px; background: #e8efff; color: #083CAE; font-size: 13px; }
    .chat-history-control:disabled { opacity: .6; }
    .chat-messages-area { overflow-anchor: none; }
    .message-bubble > span:first-child { white-space: pre-wrap; overflow-wrap: anywhere; }
    .chat-send-btn:disabled { opacity: .5; cursor: not-allowed; }

    .message-bubble {
        max-width: 80%;
        padding: 8px 12px;
        border-radius: 18px;
        font-size: 0.85rem;
        line-height: 1.4;
        word-wrap: break-word;
        position: relative;
    }

    .message-own {
        background: linear-gradient(135deg, #083CAE 0%, #1e4bd2 100%);
        color: white;
        align-self: flex-end;
        border-bottom-right-radius: 4px;
    }

    .message-other {
        background-color: white;
        color: #1f2937;
        align-self: flex-start;
        border-bottom-left-radius: 4px;
        box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
    }

    .message-time {
        font-size: 0.6rem;
        opacity: 0.7;
        margin-top: 4px;
        display: block;
        text-align: right;
    }

    .chat-input-area {
        padding: 0.75rem 1rem;
        border-top: 1px solid #e5e7eb;
        background-color: white;
        display: flex;
        gap: 8px;
    }

    .chat-input {
        flex: 1;
        padding: 0.6rem 1rem;
        border: 1px solid #e5e7eb;
        border-radius: 24px;
        font-size: 0.85rem;
        outline: none;
        transition: all 0.2s;
        background-color: white !important;
        color: #1f2937 !important;
    }

    .chat-input::placeholder {
        color: #9ca3af !important;
    }

    .chat-input:focus {
        border-color: #083CAE;
        box-shadow: 0 0 0 3px rgba(8, 60, 174, 0.1);
        background-color: white !important;
        color: #1f2937 !important;
    }

    .chat-send-btn {
        background: linear-gradient(135deg, #083CAE 0%, #1e4bd2 100%);
        color: white;
        border: none;
        width: 36px;
        height: 36px;
        border-radius: 50%;
        cursor: pointer;
        transition: all 0.2s;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .chat-send-btn:hover {
        transform: scale(1.05);
    }

    .chat-back-btn {
        background: none;
        border: none;
        color: #6b7280;
        cursor: pointer;
        padding: 4px 8px;
        border-radius: 6px;
        transition: all 0.2s;
        display: flex;
        align-items: center;
        gap: 4px;
        font-size: 0.8rem;
    }

    .chat-back-btn:hover {
        background-color: #e5e7eb;
        color: #374151;
    }

    .chat-empty {
        text-align: center;
        padding: 2rem;
        color: #9ca3af;
    }

    .chat-empty i {
        font-size: 3rem;
        margin-bottom: 1rem;
        opacity: 0.5;
    }

    .chat-messages-area::-webkit-scrollbar,
    .chat-users-list::-webkit-scrollbar {
        width: 5px;
    }

    .chat-messages-area::-webkit-scrollbar-track,
    .chat-users-list::-webkit-scrollbar-track {
        background: #f1f1f1;
        border-radius: 10px;
    }

    .chat-messages-area::-webkit-scrollbar-thumb,
    .chat-users-list::-webkit-scrollbar-thumb {
        background: #cbd5e1;
        border-radius: 10px;
    }

    .chat-panel .chat-input-area .chat-input,
    .chat-panel .chat-input-area input.chat-input {
        background-color: #ffffff !important;
        color: #1f2937 !important;
        border: 1px solid #d1d5db !important;
    }

    .chat-panel .chat-input-area .chat-input:focus {
        background-color: #ffffff !important;
        color: #1f2937 !important;
        border-color: #083CAE !important;
        outline: none !important;
        box-shadow: 0 0 0 3px rgba(8, 60, 174, 0.1) !important;
    }

    .chat-panel .chat-input-area .chat-input::placeholder {
        color: #9ca3af !important;
    }

    #chat-input-message,
    #chat-input-message:focus,
    #chat-input-message:-webkit-autofill {
        min-width: 0;
        background: #fff !important;
        color: #111827 !important;
        -webkit-text-fill-color: #111827 !important;
        caret-color: #111827 !important;
    }

    #chat-input-message::placeholder {
        color: #64748b !important;
        -webkit-text-fill-color: #64748b !important;
    }

    .chat-resize-handle {
        position: absolute;
        bottom: 0;
        left: 0;
        width: 24px;
        height: 24px;
        border-radius: 0 6px 0 0;
        background: #edf3ff;
        color: #083CAE;
        cursor: nesw-resize;
        touch-action: none;
        z-index: 2;
    }

    .chat-size-status { color: #52627a; font-size: 12px; padding: 0 12px 4px 28px; }

    /* ========== SCROLLBARS ========== */
    .section-sidebar::-webkit-scrollbar,
    .quick-sidebar::-webkit-scrollbar,
    .mobile-menu-sidebar::-webkit-scrollbar {
        width: 5px;
    }

    .section-sidebar::-webkit-scrollbar-track,
    .quick-sidebar::-webkit-scrollbar-track,
    .mobile-menu-sidebar::-webkit-scrollbar-track {
        background: rgba(255,255,255,0.05);
    }

    .section-sidebar::-webkit-scrollbar-thumb,
    .quick-sidebar::-webkit-scrollbar-thumb,
    .mobile-menu-sidebar::-webkit-scrollbar-thumb {
        background: rgba(255,255,255,0.2);
        border-radius: 3px;
    }

    .section-sidebar::-webkit-scrollbar-thumb:hover,
    .quick-sidebar::-webkit-scrollbar-thumb:hover,
    .mobile-menu-sidebar::-webkit-scrollbar-thumb:hover {
        background: #ffff00;
    }

    #notification-dot {
        background-color: #eaf512 !important;
        box-shadow: 0 0 5px #eaf512;
    }

    /* ========== PIE DE PÁGINA ========== */
    .app-footer {
        background-color: #083CAE !important;
        margin-top: auto;
        position: relative;
        z-index: 100;
    }

    /* ========== RESPONSIVE ========== */
    @media (max-width: 992px) {
        :root {
            --sidebar-width: 100%;
        }

        .section-sidebar {
            width: 100%;
            left: -100%;
            border-radius: 0;
        }

        .quick-sidebar {
            width: 100%;
            right: -100%;
            border-radius: 0;
        }

        .main-content-container.sidebar-open,
        .tab-navigation-bar.sidebar-open {
            margin-left: 0;
            width: 100%;
            left: 0;
        }

        .desktop-menu {
            display: none !important;
        }

        .tab-navigation-bar {
            z-index: 900 !important;
        }

        .mobile-menu-sidebar {
            z-index: 1000 !important;
        }

        .mobile-overlay {
            z-index: 950 !important;
        }

        .main-content-container {
            margin-top: calc(var(--navbar-height) + var(--tabbar-height));
            padding: 1rem;
        }

        .tab-navigation-bar.sidebar-open {
            left: 0 !important;
            width: 100% !important;
        }

        .close-all-tabs-container {
            padding: 0 10px;
        }

        .close-all-tabs-btn span {
            display: none;
        }

        .close-all-tabs-btn i {
            margin-right: 0;
        }

        .tab-item {
            padding: 0 8px !important;
            font-size: 12px !important;
        }

        .tab-item i {
            margin-right: 4px !important;
        }

        .tab-item span {
            max-width: 100px !important;
        }

        .chat-panel {
            width: min(var(--chat-width, 520px), calc(100vw - 16px));
            height: min(var(--chat-height, 650px), calc(100dvh - 78px));
            right: 8px !important;
            top: 70px !important;
        }
    }

    @media (min-width: 993px) {
        .mobile-menu-sidebar,
        .mobile-overlay {
            display: none !important;
        }
    }

    @media (max-width: 480px) {
        .tab-item span {
            max-width: 70px !important;
        }

        .close-all-tabs-container {
            padding: 0 5px;
        }
    }

    /* ========== ESTILOS PARA MÓDULOS DESACTIVADOS ========== */
    .module-disabled {
        opacity: 0.4 !important;
        pointer-events: none !important;
        cursor: not-allowed !important;
    }
    .module-disabled:hover {
        background: transparent !important;
    }

    /* ===== TOAST ANIMATIONS ===== */
    @keyframes slideIn {
        from {
            opacity: 0;
            transform: translateX(100px);
        }
        to {
            opacity: 1;
            transform: translateX(0);
        }
    }

    .animate-slide-in {
        animation: slideIn 0.3s ease forwards;
    }

    .custom-toast {
        box-shadow: 0 10px 40px rgba(0,0,0,0.2);
        border-left: 4px solid rgba(255,255,255,0.3);
        backdrop-filter: blur(10px);
    }

    .custom-toast .fa-comment-dots {
        animation: pulse 2s infinite;
    }

    @keyframes pulse {
        0% { transform: scale(1); }
        50% { transform: scale(1.2); }
        100% { transform: scale(1); }
    }

    /* ===== BANNER PERMISO NOTIFICACIONES ===== */
    .notification-permission-banner {
        background: linear-gradient(135deg, #083CAE, #1a4fc3);
        color: white;
        padding: 12px 20px;
        border-radius: 12px;
        box-shadow: 0 4px 15px rgba(8, 60, 174, 0.3);
        cursor: pointer;
        transition: all 0.3s ease;
        border: 1px solid rgba(255,255,255,0.1);
        position: fixed;
        bottom: 80px;
        right: 20px;
        z-index: 99999;
        max-width: 320px;
        backdrop-filter: blur(10px);
    }

    .notification-permission-banner:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 25px rgba(8, 60, 174, 0.4);
    }

    .notification-permission-banner .close-btn {
        position: absolute;
        top: 5px;
        right: 10px;
        background: none;
        border: none;
        color: rgba(255,255,255,0.6);
        cursor: pointer;
        font-size: 16px;
    }

    .notification-permission-banner .close-btn:hover {
        color: white;
    }

    /* ===== TOAST ===== */
    .custom-toast {
        box-shadow: 0 10px 40px rgba(0,0,0,0.2);
        border-left: 4px solid rgba(255,255,255,0.3);
        backdrop-filter: blur(10px);
        animation: slideInRight 0.3s ease;
    }

    @keyframes slideInRight {
        from {
            opacity: 0;
            transform: translateX(100px);
        }
        to {
            opacity: 1;
            transform: translateX(0);
        }
    }
</style>
    
</head>

<body class="bg-gray-50">

    <!-- Notificaciones del navegador: el permiso se pide solo cuando el usuario las activa (campana o Preferencias) -->

    <div class="app-wrapper">
        @vite(['resources/js/app.js'])
        
        <!-- TOP NAVIGATION BAR -->
        <nav x-data="{ mobileMenuOpen: false }" class="bg-construction-dark text-white shadow-lg fixed top-0 left-0 right-0 z-[25000]">
            <div class="max-w-8xl mx-auto px-4">
                <div class="flex justify-between items-center h-16">
                    <div class="flex items-center space-x-4">
                        <button @click="mobileMenuOpen = !mobileMenuOpen" onclick="toggleMobileMenu()" class="md:hidden p-2 rounded-md hover:bg-blue-800">
                            <i class="fas fa-bars text-xl"></i>
                        </button>
                        
                        <div class="flex items-center space-x-3">
                                <img src="../img/login/logoblanco.png" alt="Logo" class="h-[180px] w-[180px]" onerror="this.src='https://via.placeholder.com/150x40/083CAE/FFFFFF?text=LOGO'">
                            </a>
                        </div>
                    </div>

                    <div class="desktop-menu hidden md:flex items-center justify-center flex-1 space-x-1">
                        @php
                            use App\Models\ModuleConfig;
                            
                            $hasBI = ModuleConfig::where('section', 'bi')->where('is_enabled', true)->exists();
                            $hasAdmin = ModuleConfig::where('section', 'administracion')->where('is_enabled', true)->exists();
                            $hasContabilidad = ModuleConfig::where('section', 'contabilidad')->where('is_enabled', true)->exists();
                            $hasProyectos = ModuleConfig::where('section', 'proyectos')->where('is_enabled', true)->exists();
                            $hasRRHH = ModuleConfig::where('section', 'rrhh')->where('is_enabled', true)->exists();
                            $hasInventarios = ModuleConfig::where('section', 'inventarios')->where('is_enabled', true)->exists();
                            $hasCompras = ModuleConfig::where('section', 'compras')->where('is_enabled', true)->exists();
                        @endphp

                        @if($hasBI)
                            <button onclick="toggleSectionSidebar('bi')" class="px-4 py-2 rounded-lg hover:bg-blue-800 transition flex items-center space-x-2">
                                <i class="fas fa-chart-line"></i>
                                <span>BI</span>
                            </button>
                        @endif

                        @if($hasAdmin)
                            <button onclick="toggleSectionSidebar('administracion')" class="px-4 py-2 rounded-lg hover:bg-blue-800 transition flex items-center space-x-2">
                                <i class="fas fa-money-bill-wave"></i>
                                <span>Administración</span>
                            </button>
                        @endif

                        @if($hasContabilidad)
                            <button onclick="toggleSectionSidebar('contabilidad')" class="px-4 py-2 rounded-lg hover:bg-blue-800 transition flex items-center space-x-2">
                                <i class="fas fa-calculator"></i>
                                <span>Contabilidad</span>
                            </button>
                        @endif

                        @if($hasProyectos)
                            <button onclick="toggleSectionSidebar('proyectos')" class="px-4 py-2 rounded-lg hover:bg-blue-800 transition flex items-center space-x-2">
                                <i class="fas fa-project-diagram"></i>
                                <span>Proyectos</span>
                            </button>
                        @endif

                        @if($hasRRHH)
                            <button onclick="toggleSectionSidebar('rrhh')" class="px-4 py-2 rounded-lg hover:bg-blue-800 transition flex items-center space-x-2">
                                <i class="fas fa-users"></i>
                                <span>RRHH</span>
                            </button>
                        @endif

                        @if($hasInventarios)
                            <button onclick="toggleSectionSidebar('inventarios')" class="px-4 py-2 rounded-lg hover:bg-blue-800 transition flex items-center space-x-2">
                                <i class="fas fa-boxes"></i>
                                <span>Almacen</span>
                            </button>
                        @endif

                        @if($hasCompras)
                            <button onclick="toggleSectionSidebar('compras')" class="px-4 py-2 rounded-lg hover:bg-blue-800 transition flex items-center space-x-2">
                                <i class="fas fa-shopping-cart"></i>
                                <span>Compras</span>
                            </button>
                        @endif
                    </div>

                    <div class="flex items-center space-x-2 ml-auto">
                        <!-- CHAT WIDGET -->
                        <div x-data="chatWidget()" x-init="initChat()" class="chat-widget-container">
                            <button type="button" aria-label="Chat" :aria-expanded="isOpen" @click="toggleChat()" class="px-3 py-2 rounded-lg hover:bg-blue-800 transition relative">
                                <i class="fas fa-comments text-xl" style="color: #eaf512;"></i>
                                <span x-cloak x-show="unreadMessagesCount > 0" 
                                      x-text="unreadMessagesCount" 
                                      class="absolute -top-2 -right-2 min-w-[20px] h-5 bg-red-500 text-white text-xs rounded-full flex items-center justify-center px-1 font-bold"></span>
                            </button>

                            <div x-cloak x-show="isOpen" @click.away="closeChat()" @keydown.escape.stop="closeChat()" class="chat-panel" x-ref="chatPanel"
                                 :style="{ '--chat-width': chatWidth + 'px', '--chat-height': chatHeight + 'px' }">
                                <div class="chat-header">
                                    <div class="flex justify-between items-center">
                                        <div>
                                            <h3><i class="fas fa-comments mr-2"></i>Chat</h3>
                                            <p>Conversaciones</p>
                                        </div>
                                        <button @click="closeChat()" class="text-white/80 hover:text-white transition">
                                            <i class="fas fa-times"></i>
                                        </button>
                                    </div>
                                </div>

                                <div class="chat-mode-tabs" aria-label="Tipo de conversación">
                                    <button type="button" :aria-pressed="mode === 'people'" @click="openPeople()">
                                        <i class="fas fa-users mr-1" aria-hidden="true"></i> Usuarios
                                    </button>
                                    <button type="button" :aria-pressed="mode === 'assistant'" @click="openAssistant()">
                                        <i class="fas fa-robot mr-1" aria-hidden="true"></i> Asistente IA
                                    </button>
                                </div>
                                <div x-show="mode === 'assistant' && !selectedUser" class="chat-empty">
                                    <i class="fas fa-robot" aria-hidden="true"></i>
                                    <p x-text="assistantAvailable ? 'Cargando el asistente…' : 'El asistente no está disponible en esta instalación.'"></p>
                                </div>
                                <div x-show="mode === 'people' && !selectedUser" class="chat-contact-search">
                                    <input type="search" id="chat-contact-search" x-model="contactSearch" aria-label="Buscar contacto" placeholder="Buscar por nombre o correo">
                                </div>
                                <div x-show="mode === 'people' && !selectedUser" class="chat-users-list">
                                    <template x-for="user in filteredUsers" :key="user.id">
                                        <button type="button" @click="selectUser(user)"
                                             :class="{'active': selectedUser && selectedUser.id === user.id}"
                                             class="chat-user-item">
                                            <div class="chat-user-avatar">
                                                <i class="fas fa-user"></i>
                                            </div>
                                            <div class="chat-user-info">
                                                <div class="chat-user-name" x-text="user.name"></div>
                                                <div class="chat-user-email" x-text="user.email"></div>
                                            </div>
                                            <div x-show="user.unread > 0" 
                                                 x-text="user.unread" 
                                                 class="chat-user-badge"></div>
                                        </button>
                                    </template>
                                    <div x-show="filteredUsers.length === 0" class="chat-empty">
                                        <i class="fas fa-users-slash"></i>
                                        <p x-text="contactSearch ? 'No hay coincidencias' : 'No hay contactos disponibles'"></p>
                                    </div>
                                </div>

                                <div x-show="selectedUser" class="chat-conversation">
                                    <div class="chat-conversation-header">
                                        <div class="flex items-center gap-2">
                                            <button type="button" x-show="mode === 'people'" @click="backToList()" class="chat-back-btn">
                                                <i class="fas fa-arrow-left"></i>
                                                <span>Volver</span>
                                            </button>
                                            <div>
                                                <h4 x-text="selectedUser?.name || 'Cargando...'"></h4>
                                            </div>
                                        </div>
                                        <button @click="closeConversation()" title="Cerrar conversación">
                                            <i class="fas fa-times"></i>
                                        </button>
                                    </div>
                                    

                                    <div class="chat-messages-area" x-ref="messagesContainer" aria-label="Historial de mensajes">
                                        <button type="button" class="chat-history-control" x-show="hasOlder" :disabled="loadingMessages"
                                                @click="loadConversation(selectedUser.id, 'older')" x-text="loadingMessages ? 'Cargando…' : 'Cargar mensajes anteriores'"></button>
                                        <p x-show="loadingMessages && !loadedMessages" role="status" class="text-center text-sm text-gray-600">Cargando conversación…</p>
                                        <button type="button" class="chat-history-control" x-show="messageError" @click="loadConversation(selectedUser.id, failedMode)">No se pudo cargar. Reintentar</button>
                                        <template x-for="msg in messages" :key="msg.id">
                                            <div :class="msg.isOwn ? 'message-own' : 'message-other'" class="message-bubble">
                                                <span x-text="msg.text"></span>
                                                <template x-if="msg.attachment_name">
                                                    <a class="chat-attachment" :href="`/chat/attachments/${Number(msg.id)}`" target="_blank" rel="noopener">
                                                        <template x-if="['image/jpeg', 'image/png', 'image/webp'].includes(msg.attachment_mime)">
                                                            <img loading="lazy" :src="`/chat/attachments/${Number(msg.id)}`" :alt="msg.attachment_name">
                                                        </template>
                                                        <span x-text="msg.attachment_name"></span>
                                                    </a>
                                                </template>
                                                <span class="message-time" x-text="formatTime(msg.created_at)"></span>
                                            </div>
                                        </template>
                                        <div x-show="loadedMessages && !messageError && messages.length === 0" class="chat-empty">
                                            <i class="fas fa-comment-dots"></i>
                                            <p>No hay mensajes aún</p>
                                            <p class="text-xs mt-1">Escribe el primer mensaje</p>
                                        </div>
                                    </div>

                                    <p x-show="mode === 'assistant' && assistantStatus === 'pending' && !messageError" role="status" class="chat-assistant-state">El asistente está preparando la respuesta.</p>
                                    <p x-show="mode === 'assistant' && assistantStatus === 'pending' && messageError" role="status" class="chat-assistant-state">No se pudo actualizar el estado. El chat volverá a intentarlo.</p>
                                    <p x-show="mode === 'assistant' && assistantStatus === 'failed'" role="status" class="chat-assistant-state">El asistente no pudo responder. Puedes enviar «soporte» o «mis tickets» para recibir ayuda local.</p>
                                    <div x-show="attachment" class="chat-file-picker">
                                        <span x-text="attachment?.name"></span>
                                        <button type="button" class="ml-2 underline" @click="clearAttachment()">Quitar</button>
                                    </div>
                                    <div class="chat-input-area">
    <input type="text" 
           x-model="newMessage" 
           @keydown.enter.prevent="sendMessage()"
           maxlength="5000"
           aria-label="Mensaje"
           placeholder="Escribe un mensaje..." 
           class="chat-input"
           id="chat-input-message">
    
    <input type="file" x-ref="attachment" class="hidden" accept=".jpg,.jpeg,.png,.webp,.pdf,.docx,.xlsx,.pptx,.txt" @change="chooseAttachment($event)">
    <button type="button" x-show="mode === 'people' && assistantAvailable" class="chat-send-btn" aria-label="Adjuntar foto o documento" title="Adjuntar archivo (hasta 2 MB)" @click="$refs.attachment.click()">
        <i class="fas fa-paperclip" aria-hidden="true"></i>
    </button>
    <!-- 🎤 BOTÓN DE MICRÓFONO -->
    <button type="button" 
            id="btn-grabar-voz" 
            class="chat-send-btn" 
            style="background: linear-gradient(135deg, #10b981 0%, #059669 100%);"
            title="Grabar nota de voz">
        <i class="fas fa-microphone"></i>
    </button>
    
    <!-- Botón de enviar (el que ya tenías) -->
    <button type="button" aria-label="Enviar mensaje" @click="sendMessage()" :disabled="isSending || (!newMessage.trim() && !attachment)" class="chat-send-btn">
        <i class="fas fa-paper-plane"></i>
    </button>
</div>
                                </div>
                                <div x-show="sizeSaveError" class="chat-size-status" role="status">
                                    No se guardó el tamaño. <button type="button" class="underline" @click="saveChatSize()">Reintentar</button>
                                </div>
                                <button type="button" x-show="windowPreferenceEnabled" class="chat-resize-handle"
                                        title="Arrastra para cambiar el tamaño. También puedes usar las flechas."
                                        aria-label="Cambiar tamaño de la ventana del chat con las flechas"
                                        @pointerdown.prevent="startChatResize($event)"
                                        @pointermove="moveChatResize($event)"
                                        @pointerup="finishChatResize()"
                                        @lostpointercapture="finishChatResize()"
                                        @keydown.left.prevent="adjustChatSize(24, 0)"
                                        @keydown.right.prevent="adjustChatSize(-24, 0)"
                                        @keydown.down.prevent="adjustChatSize(0, 24)"
                                        @keydown.up.prevent="adjustChatSize(0, -24)">
                                    <i class="fas fa-expand-alt" aria-hidden="true"></i>
                                </button>
                            </div>
                        </div>

                        @php $tareasPendientes = \App\Services\Tareas\Tareas::pendientesDe(Auth::user()); @endphp

                        <!-- NOTIFICACIONES -->
                        <!-- ============================================= -->
<!-- NOTIFICACIONES CON PUSH INTEGRADO -->
<!-- ============================================= -->
<div x-data="notificationWidget()" x-init="initNotificationWidget()" class="relative">
    <!-- Botón campanita -->
    <button @click="toggleNotifications()" class="px-3 py-2 rounded-lg hover:bg-blue-800 transition relative">
        <i class="fas fa-bell text-xl" style="color: #eaf512;"></i>
        <span x-cloak x-show="unreadCount > 0" 
              x-text="unreadCount" 
              class="absolute -top-2 -right-2 min-w-[20px] h-5 bg-red-500 text-white text-xs rounded-full flex items-center justify-center px-1 font-bold"></span>
    </button>
    
    <!-- Dropdown de notificaciones -->
    <div x-cloak x-show="isOpen" 
         @click.away="isOpen = false" 
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 transform scale-95"
         x-transition:enter-end="opacity-100 transform scale-100"
         class="notifications-menu">
        
        <!-- Header -->
        <div class="notifications-header">
            <div class="flex justify-between items-center">
                <div>
                    <h3 class="font-bold text-lg"><i class="fas fa-bell"></i> Notificaciones</h3>
                    <p class="text-blue-100 text-xs mt-1" x-text="unreadCount ? unreadCount + ' sin leer' : 'Estás al día'"></p>
                </div>
                <div class="flex space-x-2">
                     <button @click="testNotification()" 
            class="p-1.5 rounded-lg hover:bg-green-600 transition" 
            title="Enviar notificación de prueba">
        <i class="fas fa-bell text-white"></i>
    </button>
                    <button @click="markAllAsRead()" class="p-1.5 rounded-lg hover:bg-blue-700 transition" title="Marcar todas como leídas">
                        <i class="fas fa-check-double text-white"></i>
                    </button>
                    <a href="/notificaciones/preferencias" class="p-1.5 rounded-lg hover:bg-blue-700 transition" title="Preferencias de notificaciones">
                        <i class="fas fa-sliders-h text-white"></i>
                    </a>
                </div>
            </div>
        </div>
        
        <!-- Lista de notificaciones -->
        <div class="max-h-96 overflow-y-auto">
            <!-- Empty state -->
            <div x-show="notifications.length === 0" class="text-center py-10 text-gray-500">
                <i class="fas fa-bell-slash text-4xl mb-3 opacity-30"></i>
                <p class="font-medium">No hay notificaciones</p>
                <p class="text-xs mt-1">Las notificaciones aparecerán aquí</p>
            </div>
            
            <!-- Lista -->
            <template x-for="notification in notifications" :key="notification.id">
                <div :class="notification.read ? 'bg-white' : 'bg-blue-50'" 
                     class="border-b border-gray-100 p-4 hover:bg-gray-50 cursor-pointer transition"
                     @click="handleNotificationClick(notification)">
                    <div class="flex items-start space-x-3">
                        <div class="w-9 h-9 rounded-lg flex items-center justify-center flex-shrink-0">
                            <i :class="getTypeIcon(notification.type)" class="text-lg"></i>
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="flex justify-between items-start">
                                <h4 class="font-semibold text-gray-800 text-sm" x-text="notification.title"></h4>
                                <span class="text-xs text-gray-500 ml-2 whitespace-nowrap" x-text="formatTime(notification.timestamp)"></span>
                            </div>
                            <p class="text-xs text-gray-600 mt-1 line-clamp-2" x-text="notification.message"></p>
                            <div class="mt-1 flex items-center gap-2" x-show="notification.modulo_nombre || notification.url || notification.data?.url">
                                <span x-show="notification.modulo_nombre" class="text-[10px] px-1.5 py-0.5 rounded bg-gray-100 text-gray-600" x-text="notification.modulo_nombre"></span>
                                <span x-show="notification.url || notification.data?.url" class="text-xs text-blue-600">Abrir →</span>
                            </div>
                        </div>
                        <div x-show="!notification.read" class="w-2 h-2 bg-blue-600 rounded-full mt-2 flex-shrink-0"></div>
                    </div>
                </div>
            </template>
        </div>
        
        <!-- Footer -->
        <div class="border-t border-gray-100">
            <div x-show="pushPermiso === 'default'" class="px-4 py-2 bg-amber-50 text-xs text-amber-800 flex items-center gap-2">
                <i class="fas fa-desktop"></i>
                <span class="flex-1">Recibe avisos aunque no tengas el sistema abierto</span>
                <button @click="activarPush()" class="px-2 py-1 rounded bg-amber-600 text-white font-semibold hover:bg-amber-700">Activar</button>
            </div>
            <div class="flex items-center justify-between px-4 py-2 text-xs">
                <a href="/notificaciones" class="text-blue-700 font-semibold hover:underline">Ver todas <span x-show="unreadCount > notifications.length" x-text="'(' + unreadCount + ')'"></span></a>
                <a href="/notificaciones/preferencias" class="text-gray-500 hover:text-gray-700 hover:underline">Preferencias</a>
            </div>
        </div>
    </div>
</div>
<!-- ===== FIN NOTIFICACIONES ===== -->

                    <!-- User menu -->
                    <div class="flex items-center space-x-4">
                        <div class="hidden md:block text-right">
                            <div class="font-semibold text-sm">{{ Auth::user()->name ?? 'Usuario' }}</div>
                            <div class="text-xs text-blue-100">{{ Auth::user()->email ?? 'usuario@sistema.com' }}</div>
                        </div>
                        
                        <div class="relative" x-data="{ open: false }">
                            <button @click="open = !open" class="flex items-center space-x-2 p-2 rounded-lg hover:bg-blue-800">
                                <div class="w-9 h-9 rounded-full flex items-center justify-center overflow-hidden bg-white">
                                    @php
                                        $avatarPath = Auth::check() ? Auth::user()->avatar_path : null;
                                    @endphp
                                    
                                    @if($avatarPath)
                                        @php
                                            if (strpos($avatarPath, 'data:') === 0) {
                                                $avatarSrc = $avatarPath;
                                            } else {
                                                $avatarSrc = asset('storage/' . ltrim($avatarPath, '/'));
                                            }
                                        @endphp
                                        <img src="{{ $avatarSrc }}" alt="{{ Auth::user()->name }}" 
                                             class="w-full h-full object-cover"
                                             onerror="this.style.display='none'; this.parentElement.innerHTML='<i class=\'fas fa-user text-blue-600 text-sm\'></i>';">
                                    @else
                                        <i class="fas fa-user text-blue-600 text-sm"></i>
                                    @endif
                                </div>
                                <i class="fas fa-chevron-down text-xs text-white"></i>
                            </button>
                            
                            <div x-cloak x-show="open" @click.away="open = false" class="absolute right-0 mt-2 w-56 bg-white text-gray-800 rounded-lg shadow-xl z-[199999999] !important py-2 ">
                                <div class="px-4 py-2 border-b border-gray-100">
                                    <div class="font-semibold text-sm">{{ Auth::user()->name ?? 'Usuario' }}</div>
                                    <div class="text-xs text-gray-500 truncate">{{ Auth::user()->email ?? 'usuario@sistema.com' }}</div>
                                </div>

                                <button onclick="navigateTo('Perfil', 'profile', '{{ route('profile.index') }}', 'fa-user')" 
                                    class="w-full text-left px-4 py-2 text-sm hover:bg-blue-50 flex items-center">
                                    <i class="fas fa-user mr-3 text-blue-600 w-4 text-center"></i> Mi Perfil
                                </button>

                                @php
                                    $user = Auth::user();
                                    $isAdmin = $user && in_array($user->rol, ['Administrador', 'admin', 'super_admin']);
                                @endphp
                                @if($isAdmin)
                                    <button onclick="navigateTo('Configuración', 'config', '{{ route('config.index') }}', 'fa-cog')"
                                        class="w-full text-left px-4 py-2 text-sm hover:bg-blue-50 flex items-center">
                                        <i class="fas fa-cog mr-3 text-blue-600 w-4 text-center"></i> Configuración
                                    </button>
                                @endif
                                
                                <button onclick="navigateTo('Tareas', 'tareas', '{{ route('tareas.index') }}', 'fa-book')" 
                                    class="w-full text-left px-4 py-2 text-sm hover:bg-blue-50 flex items-center">
                                    <i class="fas fa-book mr-3 text-blue-600 w-4 text-center"></i> Tareas
                                    @if(($tareasPendientes ?? 0) > 0)<span class="ml-auto px-1.5 rounded-full text-xs bg-amber-500 text-white">{{ $tareasPendientes }}</span>@endif
                                </button>

                                <button onclick="navigateTo('Soporte Técnico', 'soporte', '{{ route('soporte.index') }}', 'fa-headset')" 
                                        class="w-full text-left px-4 py-2 text-sm hover:bg-yellow-50 flex items-center border-l-2 border-yellow-400">
                                    <i class="fas fa-headset mr-3 text-yellow-600 w-4 text-center"></i> 
                                    <span class="text-yellow-700 font-medium">Soporte Técnico</span>
                                    <span class="ml-auto text-xs bg-yellow-200 text-yellow-800 px-2 py-0.5 rounded-full animate-pulse">Nuevo</span>
                                </button>

                                <hr class="my-1 border-gray-200">
                                <button onclick="confirmLogout()" class="w-full text-left px-4 py-2 text-sm hover:bg-red-50 text-red-600">
                                    <i class="fas fa-sign-out-alt mr-3 w-4 text-center"></i> Cerrar Sesión
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </nav>
        
        <!-- BARRA DE PESTAÑAS -->
        <div class="tab-navigation-bar" id="tabNavigationBar">
            <div class="close-all-tabs-container">
                <button class="close-all-tabs-btn" onclick="if(window.tabManager) tabManager.closeAllTabs()">
                    <i class="fas fa-times-circle"></i> Cerrar
                </button>
            </div>
            <button type="button" id="tabScrollPrevious" class="tab-scroll-button" aria-label="Ver pestañas anteriores" aria-controls="tabsNavContainer" hidden disabled>
                <i class="fas fa-chevron-left" aria-hidden="true"></i>
            </button>
            <nav class="tabs-container-nav" id="tabsNavContainer" aria-label="Pestañas del ERP"></nav>
            <button type="button" id="tabScrollNext" class="tab-scroll-button" aria-label="Ver pestañas siguientes" aria-controls="tabsNavContainer" hidden disabled>
                <i class="fas fa-chevron-right" aria-hidden="true"></i>
            </button>
        </div>

        <!-- MENÚ HAMBURGUESA MÓVIL -->
        <div class="mobile-menu-sidebar" id="mobileMenuSidebar">
            <div class="mobile-menu-header">
                <h3><i class="fas fa-star mr-2"></i> MejoraSoft</h3>
                <button onclick="toggleMobileMenu()" class="text-white p-1">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="mobile-menu-items">
                @php
                    $hasBI = ModuleConfig::where('section', 'bi')->where('is_enabled', true)->exists();
                    $hasAdmin = ModuleConfig::where('section', 'administracion')->where('is_enabled', true)->exists();
                    $hasContabilidad = ModuleConfig::where('section', 'contabilidad')->where('is_enabled', true)->exists();
                    $hasProyectos = ModuleConfig::where('section', 'proyectos')->where('is_enabled', true)->exists();
                    $hasRRHH = ModuleConfig::where('section', 'rrhh')->where('is_enabled', true)->exists();
                    $hasInventarios = ModuleConfig::where('section', 'inventarios')->where('is_enabled', true)->exists();
                    $hasCompras = ModuleConfig::where('section', 'compras')->where('is_enabled', true)->exists();
                @endphp

                @if($hasBI)
                    <div class="mobile-menu-item" onclick="toggleMobileSectionSidebar('bi')">
                        <i class="fas fa-chart-line"></i>
                        <span>Business Intelligence</span>
                    </div>
                @endif
                @if($hasAdmin)
                    <div class="mobile-menu-item" onclick="toggleMobileSectionSidebar('administracion')">
                        <i class="fas fa-money-bill-wave"></i>
                        <span>Administración</span>
                    </div>
                @endif
                @if($hasContabilidad)
                    <div class="mobile-menu-item" onclick="toggleMobileSectionSidebar('contabilidad')">
                        <i class="fas fa-calculator"></i>
                        <span>Contabilidad</span>
                    </div>
                @endif
                @if($hasProyectos)
                    <div class="mobile-menu-item" onclick="toggleMobileSectionSidebar('proyectos')">
                        <i class="fas fa-project-diagram"></i>
                        <span>Proyectos</span>
                    </div>
                @endif
                @if($hasRRHH)
                    <div class="mobile-menu-item" onclick="toggleMobileSectionSidebar('rrhh')">
                        <i class="fas fa-users"></i>
                        <span>Recursos Humanos</span>
                    </div>
                @endif
                @if($hasInventarios)
                    <div class="mobile-menu-item" onclick="toggleMobileSectionSidebar('inventarios')">
                        <i class="fas fa-boxes"></i>
                        <span>Almacen</span>
                    </div>
                @endif
                @if($hasCompras)
                    <div class="mobile-menu-item" onclick="toggleMobileSectionSidebar('compras')">
                        <i class="fas fa-shopping-cart"></i>
                        <span>Compras</span>
                    </div>
                @endif
                <div class="mobile-menu-item" onclick="toggleQuickSidebar()">
                    <i class="fas fa-star"></i>
                    <span>Accesos Rápidos</span>
                </div>
            </div>
        </div>

        <div class="mobile-overlay" id="mobileOverlay" onclick="toggleMobileMenu()"></div>

        <!-- ==================== SIDEBAR DE BI ==================== -->
        @php
            $hasBIModules = ModuleConfig::where('section', 'bi')->where('is_enabled', true)->exists();
        @endphp
        @if($hasBIModules)
        <div id="sidebar-bi" class="section-sidebar">
            <div class="section-sidebar-header">
                <div class="section-sidebar-title">
                    <i class="fas fa-chart-line"></i>
                    <h2>Business Intelligence</h2>
                </div>
                <button onclick="closeSectionSidebar()" class="section-sidebar-close">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <div class="section-sidebar-content">
                @php
                    $hasDashboard = ModuleConfig::where('name', 'bi_dashboard')->where('is_enabled', true)->exists();
                    $hasVentas = ModuleConfig::where('name', 'bi_ventas')->where('is_enabled', true)->exists() || 
                                  ModuleConfig::where('name', 'bi_propuestas')->where('is_enabled', true)->exists() ||
                                  ModuleConfig::where('name', 'bi_analisis_ventas')->where('is_enabled', true)->exists();
                    $hasFacturacion = ModuleConfig::where('name', 'bi_facturacion')->where('is_enabled', true)->exists() ||
                                      ModuleConfig::where('name', 'bi_pendiente')->where('is_enabled', true)->exists() ||
                                      ModuleConfig::where('name', 'bi_facturado')->where('is_enabled', true)->exists();
                    $hasCobranza = ModuleConfig::where('name', 'bi_cobranza')->where('is_enabled', true)->exists() ||
                                   ModuleConfig::where('name', 'bi_proyecciones')->where('is_enabled', true)->exists() ||
                                   ModuleConfig::where('name', 'bi_historial')->where('is_enabled', true)->exists();
                @endphp

                @if($hasDashboard)
                <div class="sidebar-menu-group">
                    <div class="sidebar-menu-title" onclick="toggleSubmenu('bi-dashboard')">
                        <span><i class="fas fa-tachometer-alt"></i> Dashboard</span>
                        <i class="fas fa-chevron-right"></i>
                    </div>
                    <div id="bi-dashboard" class="sidebar-submenu">
                        @php
                            $biDashboard = ModuleConfig::where('name', 'bi_dashboard')->where('is_enabled', true)->exists();
                            $biFinanzas = ModuleConfig::where('name', 'bi_finanzas')->where('is_enabled', true)->exists();
                            $biLicitaciones = ModuleConfig::where('name', 'bi_licitaciones')->where('is_enabled', true)->exists();
                        @endphp

                        @if($biDashboard)
                            <div class="sidebar-submenu-item" onclick="navigateTo('Directivo', 'bi', '{{ route('bi.dashboard') }}', 'fa-user-tie')">
                                <div class="flex items-center flex-1"><i class="fas fa-user-tie"></i><span>Directivo</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Directivo', 'bi', 'fa-user-tie', this)"></i>
                            </div>
                        @endif
                        @if($biFinanzas)
                            <div class="sidebar-submenu-item" onclick="navigateTo('Finanzas', 'bi', '{{ route('bi.finanzas') }}', 'fa-chart-pie')">
                                <div class="flex items-center flex-1"><i class="fas fa-chart-pie"></i><span>Finanzas</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Finanzas', 'bi', 'fa-chart-pie', this)"></i>
                            </div>
                        @endif
                        @if($biLicitaciones)
                            <div class="sidebar-submenu-item" onclick="navigateTo('Licitaciones', 'bi', '{{ route('bi.licitaciones') }}', 'fa-gavel')">
                                <div class="flex items-center flex-1"><i class="fas fa-gavel"></i><span>Licitaciones</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Licitaciones', 'bi', 'fa-gavel', this)"></i>
                            </div>
                            <div class="sidebar-submenu-item" onclick="navigateTo('Análisis de Licitaciones', 'bi', '{{ route('bi.licitaciones.analisis') }}', 'fa-chart-line')">
                                <div class="flex items-center flex-1"><i class="fas fa-chart-line"></i><span>Análisis de Licitaciones</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Análisis de Licitaciones', 'bi', 'fa-chart-line', this)"></i>
                            </div>
                        @endif
                    </div>
                </div>
                @endif

                @if($hasVentas)
                <div class="sidebar-menu-group">
                    <div class="sidebar-menu-title" onclick="toggleSubmenu('bi-ventas')">
                        <span><i class="fas fa-chart-bar"></i> Ventas</span>
                        <i class="fas fa-chevron-right"></i>
                    </div>
                    <div id="bi-ventas" class="sidebar-submenu">
                        @php
                            $biPropuestas = ModuleConfig::where('name', 'bi_propuestas')->where('is_enabled', true)->exists();
                            $biAnalisisVentas = ModuleConfig::where('name', 'bi_analisis_ventas')->where('is_enabled', true)->exists();
                        @endphp

                        @if($biPropuestas)
                            <div class="sidebar-submenu-item" onclick="navigateTo('Propuestas y Cotizaciones', 'bi', '{{ route('ventas.propuestas') }}', 'fa-file-contract')">
                                <div class="flex items-center flex-1"><i class="fas fa-file-contract"></i><span>Propuestas y Cotizaciones</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Propuestas y Cotizaciones', 'bi', 'fa-file-contract', this)"></i>
                            </div>
                        @endif
                        @if($biAnalisisVentas)
                            <div class="sidebar-submenu-item" onclick="navigateTo('Análisis de Ventas', 'bi', '{{ route('ventas.analisis') }}', 'fa-chart-line')">
                                <div class="flex items-center flex-1"><i class="fas fa-chart-line"></i><span>Análisis de Ventas</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Análisis de Ventas', 'bi', 'fa-chart-line', this)"></i>
                            </div>
                        @endif
                    </div>
                </div>
                @endif

                @if($hasFacturacion)
                <div class="sidebar-menu-group">
                    <div class="sidebar-menu-title" onclick="toggleSubmenu('bi-facturacion')">
                        <span><i class="fas fa-file-invoice-dollar"></i> Facturación</span>
                        <i class="fas fa-chevron-right"></i>
                    </div>
                    <div id="bi-facturacion" class="sidebar-submenu">
                        @php
                            $biPendiente = ModuleConfig::where('name', 'bi_pendiente')->where('is_enabled', true)->exists();
                            $biFacturado = ModuleConfig::where('name', 'bi_facturado')->where('is_enabled', true)->exists();
                        @endphp

                        @if($biPendiente)
                            <div class="sidebar-submenu-item" onclick="navigateTo('Pendiente de Facturación', 'bi', '{{ route('facturacion.pendiente') }}', 'fa-clock')">
                                <div class="flex items-center flex-1"><i class="fas fa-clock"></i><span>Pendiente de Facturación</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Pendiente de Facturación', 'bi', 'fa-clock', this)"></i>
                            </div>
                        @endif
                        @if($biFacturado)
                            <div class="sidebar-submenu-item" onclick="navigateTo('Facturado', 'bi', '{{ route('facturacion.facturacion') }}', 'fa-check-circle')">
                                <div class="flex items-center flex-1"><i class="fas fa-check-circle"></i><span>Facturado</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Facturado', 'bi', 'fa-check-circle', this)"></i>
                            </div>
                        @endif
                    </div>
                </div>
                @endif

                @if($hasCobranza)
                <div class="sidebar-menu-group">
                    <div class="sidebar-menu-title" onclick="toggleSubmenu('bi-cobranza')">
                        <span><i class="fas fa-hand-holding-usd"></i> Cobranza</span>
                        <i class="fas fa-chevron-right"></i>
                    </div>
                    <div id="bi-cobranza" class="sidebar-submenu">
                        @php
                            $biProyecciones = ModuleConfig::where('name', 'bi_proyecciones')->where('is_enabled', true)->exists();
                            $biHistorial = ModuleConfig::where('name', 'bi_historial')->where('is_enabled', true)->exists();
                        @endphp

                        @if($biProyecciones)
                            <div class="sidebar-submenu-item" onclick="navigateTo('Proyecciones de Flujo', 'bi', '{{ route('cobranza.proyecciones') }}', 'fa-chart-line')">
                                <div class="flex items-center flex-1"><i class="fas fa-chart-line"></i><span>Proyecciones de Flujo</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Proyecciones de Flujo', 'bi', 'fa-chart-line', this)"></i>
                            </div>
                        @endif
                        @if($biHistorial)
                            <div class="sidebar-submenu-item" onclick="navigateTo('Historial de Pagos', 'bi', '{{ route('cobranza.historial') }}', 'fa-history')">
                                <div class="flex items-center flex-1"><i class="fas fa-history"></i><span>Historial de Pagos</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Historial de Pagos', 'bi', 'fa-history', this)"></i>
                            </div>
                        @endif
                    </div>
                </div>
                @endif
            </div>
        </div>
        @endif

        <!-- ==================== SIDEBAR DE ADMINISTRACIÓN ==================== -->
        @php
            $hasAdminModules = ModuleConfig::where('section', 'administracion')->where('is_enabled', true)->exists();
        @endphp
        @if($hasAdminModules)
        <div id="sidebar-administracion" class="section-sidebar">
            <div class="section-sidebar-header">
                <div class="section-sidebar-title">
                    <i class="fas fa-money-bill-wave"></i>
                    <h2>Administración</h2>
                </div>
                <button onclick="closeSectionSidebar()" class="section-sidebar-close">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <div class="section-sidebar-content">
                @php
                    $hasAdminFacturacion = ModuleConfig::where('section', 'administracion')
                        ->whereIn('name', ['admin_facturacion', 'admin_cfdi', 'admin_notas_credito', 'admin_ventas', 'admin_contrarecibo', 'admin_factoraje'])
                        ->where('is_enabled', true)
                        ->exists();
                    $hasAdminCXC = ModuleConfig::where('name', 'admin_cxc')->where('is_enabled', true)->exists();
                    $hasAdminCXP = ModuleConfig::where('name', 'admin_cxp')->where('is_enabled', true)->exists();
                    $hasAdminTesoreria = ModuleConfig::where('section', 'administracion')
                        ->whereIn('name', ['admin_tesoreria', 'admin_depositos', 'admin_trasferencia', 'admin_pagos', 'admin_traspasos', 
                                        'admin_estados_cuenta', 'admin_conciliacion', 'admin_flujo', 'admin_flujo_mensual', 'admin_programacion'])
                        ->where('is_enabled', true)
                        ->exists();
                    $hasAdminPresupuestos = ModuleConfig::where('section', 'administracion')
                        ->whereIn('name', ['admin_presupuestos', 'admin_facturacion_proveedores', 'admin_presupuesto_mensual', 
                                        'admin_reasignacion', 'admin_gastos_fijos'])
                        ->where('is_enabled', true)
                        ->exists();
                    $hasAdminOperaciones = ModuleConfig::where('section', 'administracion')
                        ->whereIn('name', ['admin_operaciones', 'admin_prepago', 'admin_anticipos', 'admin_credito'])
                        ->where('is_enabled', true)
                        ->exists();
                    $hasAdminCuentasAvanzadas = ModuleConfig::where('section', 'administracion')
                        ->whereIn('name', ['admin_cuentas_avanzadas', 'admin_registro_cuentas', 'admin_cuentas_bancarias'])
                        ->where('is_enabled', true)
                        ->exists();
                @endphp

                @if($hasAdminFacturacion)
                <div class="sidebar-menu-group">
                    <div class="sidebar-menu-title" onclick="toggleSubmenu('admin-facturacion')">
                        <span><i class="fas fa-file-invoice-dollar"></i> Facturación</span>
                        <i class="fas fa-chevron-right"></i>
                    </div>
                    <div id="admin-facturacion" class="sidebar-submenu">
                        @php
                            $adminFacturacion = ModuleConfig::where('name', 'admin_facturacion')->where('is_enabled', true)->exists();
                            $adminCfdi = ModuleConfig::where('name', 'admin_cfdi')->where('is_enabled', true)->exists();
                            $adminNotasCredito = ModuleConfig::where('name', 'admin_notas_credito')->where('is_enabled', true)->exists();
                            $adminVentas = ModuleConfig::where('name', 'admin_ventas')->where('is_enabled', true)->exists();
                            $adminContrarecibo = ModuleConfig::where('name', 'admin_contrarecibo')->where('is_enabled', true)->exists();
                            $adminFactoraje = ModuleConfig::where('name', 'admin_factoraje')->where('is_enabled', true)->exists();
                        @endphp

                        @if($adminFacturacion)
                            <div class="sidebar-submenu-item" onclick="navigateTo('Facturación', 'administracion', '{{ route('admin.facturacion') }}', 'fa-file-invoice')">
                                <div class="flex items-center flex-1"><i class="fas fa-file-invoice"></i><span>Facturación</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Facturación', 'administracion', 'fa-file-invoice', this)"></i>
                            </div>
                        @endif
                        @if($adminCfdi)
                            <div class="sidebar-submenu-item" onclick="navigateTo('C F D I', 'administracion', '{{ route('admin.cfdi') }}', 'fa-solid fa-file-contract')">
                                <div class="flex items-center flex-1"><i class="fa-solid fa-file-contract"></i><span>CFDI</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('C F D I', 'administracion', 'fa-solid fa-file-contract', this)"></i>
                            </div>
                        @endif
                        @if($adminNotasCredito)
                            <div class="sidebar-submenu-item" onclick="navigateTo('Notas de Crédito', 'administracion', '{{ route('admin.nota') }}', 'fa-undo-alt')">
                                <div class="flex items-center flex-1"><i class="fas fa-undo-alt"></i><span>Notas de Crédito</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Notas de Crédito', 'administracion', 'fa-undo-alt', this)"></i>
                            </div>
                        @endif
                        @if($adminVentas)
                            <div class="sidebar-submenu-item" onclick="navigateTo('Notas de Ventas', 'administracion', '{{ route('admin.ventas') }}', 'fa-sticky-note')">
                                <div class="flex items-center flex-1"><i class="fas fa-sticky-note"></i><span>Notas de Ventas</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Notas de Ventas', 'administracion', 'fa-sticky-note', this)"></i>
                            </div>
                        @endif
                        @if($adminContrarecibo)
                            <div class="sidebar-submenu-item" onclick="navigateTo('Contrarecibos', 'administracion', '{{ route('admin.contrarecibo') }}', 'fa-receipt')">
                                <div class="flex items-center flex-1"><i class="fas fa-receipt"></i><span>Contrarecibos</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Contrarecibos', 'administracion', 'fa-receipt', this)"></i>
                            </div>
                        @endif
                        @if($adminFactoraje)
                            <div class="sidebar-submenu-item" onclick="navigateTo('Factoraje', 'administracion', '{{ route('admin.factoraje') }}', 'fa-handshake')">
                                <div class="flex items-center flex-1"><i class="fas fa-handshake"></i><span>Factoraje</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Factoraje', 'administracion', 'fa-handshake', this)"></i>
                            </div>
                        @endif
                    </div>
                </div>
                @endif

                @if($hasAdminCXC)
                <div class="sidebar-menu-group">
                    <div class="sidebar-menu-title" onclick="toggleSubmenu('admin-cxc')">
                        <span><i class="fas fa-hand-holding-usd"></i> Cuentas por Cobrar</span>
                        <i class="fas fa-chevron-right"></i>
                    </div>
                    <div id="admin-cxc" class="sidebar-submenu">
                        <div class="sidebar-submenu-item" onclick="navigateTo('Cuentas por Cobrar', 'administracion', '{{ route('admin.saldos') }}', 'fa-solid fa-money-bill-trend-up')">
                            <div class="flex items-center flex-1"><i class="fa-solid fa-money-bill-trend-up"></i><span>Cuentas por Cobrar</span></div>
                            <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Cuentas por Cobrar', 'administracion', 'fa-solid fa-money-bill-trend-up', this)"></i>
                        </div>
                    </div>
                </div>
                @endif

                @if($hasAdminCXP)
                <div class="sidebar-menu-group">
                    <div class="sidebar-menu-title" onclick="toggleSubmenu('admin-cxp')">
                        <span><i class="fa-solid fa-money-check-dollar"></i> Cuentas por Pagar</span>
                        <i class="fas fa-chevron-right"></i>
                    </div>
                    <div id="admin-cxp" class="sidebar-submenu">
                        <div class="sidebar-submenu-item" onclick="navigateTo('Cuentas por Pagar', 'administracion', '{{ route('admin.pagos') }}', 'fa-solid fa-file-invoice-dollar')">
                            <div class="flex items-center flex-1"><i class="fa-solid fa-file-invoice-dollar"></i><span>Cuentas por Pagar</span></div>
                            <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Cuentas por Pagar', 'administracion', 'fa-solid fa-file-invoice-dollar', this)"></i>
                        </div>
                    </div>
                </div>
                @endif

                @if($hasAdminTesoreria)
                <div class="sidebar-menu-group">
                    <div class="sidebar-menu-title" onclick="toggleSubmenu('admin-tesoreria')">
                        <span><i class="fas fa-university"></i> Tesorería</span>
                        <i class="fas fa-chevron-right"></i>
                    </div>
                    <div id="admin-tesoreria" class="sidebar-submenu">
                        @php
                            $adminDepositos = ModuleConfig::where('name', 'admin_depositos')->where('is_enabled', true)->exists();
                            $adminTrasferencia = ModuleConfig::where('name', 'admin_trasferencia')->where('is_enabled', true)->exists();
                            $adminPagos = ModuleConfig::where('name', 'admin_pagos')->where('is_enabled', true)->exists();
                            $adminTraspasos = ModuleConfig::where('name', 'admin_traspasos')->where('is_enabled', true)->exists();
                            $adminEstadosCuenta = ModuleConfig::where('name', 'admin_estados_cuenta')->where('is_enabled', true)->exists();
                            $adminConciliacion = ModuleConfig::where('name', 'admin_conciliacion')->where('is_enabled', true)->exists();
                            $adminFlujo = ModuleConfig::where('name', 'admin_flujo')->where('is_enabled', true)->exists();
                            $adminFlujoMensual = ModuleConfig::where('name', 'admin_flujo_mensual')->where('is_enabled', true)->exists();
                            $adminProgramacion = ModuleConfig::where('name', 'admin_programacion')->where('is_enabled', true)->exists();
                        @endphp

                        @if($adminDepositos)
                            <div class="sidebar-submenu-item" onclick="navigateTo('Depósitos', 'administracion', '{{ route('depositos.index') }}', 'fa-money-check-alt')">
                                <div class="flex items-center flex-1"><i class="fas fa-money-check-alt"></i><span>Depósitos</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Depósitos', 'administracion', 'fa-money-check-alt', this)"></i>
                            </div>
                        @endif
                        @if($adminTrasferencia)
                            <div class="sidebar-submenu-item" onclick="navigateTo('Trasferencia', 'administracion', '{{ route('tesoreria.trasferencia') }}', 'fa-money-bill-trend-up')">
                                <div class="flex items-center flex-1"><i class="fa-solid fa-money-bill-trend-up"></i><span>Trasferencia</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Trasferencia', 'administracion', 'fa-money-bill-trend-up', this)"></i>
                            </div>
                        @endif
                        @if($adminPagos)
                            <div class="sidebar-submenu-item" onclick="navigateTo('Pagos', 'administracion', '{{ route('pagos.index') }}', 'fa-file-invoice-dollar')">
                                <div class="flex items-center flex-1"><i class="fa-solid fa-file-invoice-dollar"></i><span>Pagos</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Pagos', 'administracion', 'fa-file-invoice-dollar', this)"></i>
                            </div>
                        @endif
                        @if($adminTraspasos)
                            <div class="sidebar-submenu-item" onclick="navigateTo('Traspasos', 'administracion', '{{ route('traspasos.index') }}', 'fa-exchange-alt')">
                                <div class="flex items-center flex-1"><i class="fas fa-exchange-alt"></i><span>Traspasos</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Traspasos', 'administracion', 'fa-exchange-alt', this)"></i>
                            </div>
                        @endif
                        @if($adminEstadosCuenta)
                            <div class="sidebar-submenu-item" onclick="navigateTo('Estados de Cuenta Bancarios', 'administracion', '{{ route('tesoreria.estadosdecuenta') }}', 'fa-file-alt')">
                                <div class="flex items-center flex-1"><i class="fas fa-file-alt"></i><span>Estados de Cuenta Bancarios</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Estados de Cuenta Bancarios', 'administracion', 'fa-file-alt', this)"></i>
                            </div>
                        @endif
                        @if($adminConciliacion)
                            <div class="sidebar-submenu-item" onclick="navigateTo('Conciliación Bancaria', 'administracion', '{{ route('tesoreria.conciliacion') }}', 'fa-balance-scale')">
                                <div class="flex items-center flex-1"><i class="fas fa-balance-scale"></i><span>Conciliación Bancaria</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Conciliación Bancaria', 'administracion', 'fa-balance-scale', this)"></i>
                            </div>
                        @endif
                        @if($adminFlujo)
                            <div class="sidebar-submenu-item" onclick="navigateTo('Flujo de Dinero', 'administracion', '{{ route('tesoreria.flujos') }}', 'fa-wave-square')">
                                <div class="flex items-center flex-1"><i class="fas fa-wave-square"></i><span>Flujo de Dinero</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Flujo de Dinero', 'administracion', 'fa-wave-square', this)"></i>
                            </div>
                        @endif
                        @if($adminFlujoMensual)
                            <div class="sidebar-submenu-item" onclick="navigateTo('Flujo Mensual', 'administracion', '{{ route('tesoreria.flujomensual') }}', 'fa-calendar-alt')">
                                <div class="flex items-center flex-1"><i class="fas fa-calendar-alt"></i><span>Flujo Mensual</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Flujo Mensual', 'administracion', 'fa-calendar-alt', this)"></i>
                            </div>
                        @endif
                        @if($adminProgramacion)
                            <div class="sidebar-submenu-item" onclick="navigateTo('Programación de Pagos', 'administracion', '{{ route('tesoreria.programacion') }}', 'fa-calendar-check')">
                                <div class="flex items-center flex-1"><i class="fas fa-calendar-check"></i><span>Programación de Pagos</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Programación de Pagos', 'administracion', 'fa-calendar-check', this)"></i>
                            </div>
                        @endif
                    </div>
                </div>
                @endif

                @if($hasAdminPresupuestos)
                <div class="sidebar-menu-group">
                    <div class="sidebar-menu-title" onclick="toggleSubmenu('admin-presupuestos')">
                        <span><i class="fas fa-chart-pie"></i> Presupuestos</span>
                        <i class="fas fa-chevron-right"></i>
                    </div>
                    <div id="admin-presupuestos" class="sidebar-submenu">
                        @php
                            $adminFacturacionProveedores = ModuleConfig::where('name', 'admin_facturacion_proveedores')->where('is_enabled', true)->exists();
                            $adminPresupuestoMensual = ModuleConfig::where('name', 'admin_presupuesto_mensual')->where('is_enabled', true)->exists();
                            $adminReasignacion = ModuleConfig::where('name', 'admin_reasignacion')->where('is_enabled', true)->exists();
                            $adminGastosFijos = ModuleConfig::where('name', 'admin_gastos_fijos')->where('is_enabled', true)->exists();
                        @endphp

                        @if($adminFacturacionProveedores)
                            <div class="sidebar-submenu-item" onclick="navigateTo('Facturacion Proveedores', 'administracion', '{{ route('presupuestos.facturacion') }}', 'fa-chart-pie')">
                                <div class="flex items-center flex-1"><i class="fas fa-chart-pie"></i><span>Facturacion Proveedores</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Facturacion Proveedores', 'administracion', 'fa-chart-pie', this)"></i>
                            </div>
                        @endif
                        @if($adminPresupuestoMensual)
                            <div class="sidebar-submenu-item" onclick="navigateTo('Presupuesto Mensual', 'administracion', '{{ route('presupuestos.mensual') }}', 'fa-calendar')">
                                <div class="flex items-center flex-1"><i class="fas fa-calendar"></i><span>Presupuesto Mensual</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Presupuesto Mensual', 'administracion', 'fa-calendar', this)"></i>
                            </div>
                        @endif
                        @if($adminReasignacion)
                            <div class="sidebar-submenu-item" onclick="navigateTo('Reasignación de Gastos', 'administracion', '{{ route('presupuestos.reasignacion') }}', 'fa-random')">
                                <div class="flex items-center flex-1"><i class="fas fa-random"></i><span>Reasignación de Gastos</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Reasignación de Gastos', 'administracion', 'fa-random', this)"></i>
                            </div>
                        @endif
                        @if($adminGastosFijos)
                            <div class="sidebar-submenu-item" onclick="navigateTo('Gastos Fijos', 'administracion', '{{ route('presupuestos.gastos') }}', 'fa-home')">
                                <div class="flex items-center flex-1"><i class="fas fa-home"></i><span>Gastos Fijos</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Gastos Fijos', 'administracion', 'fa-home', this)"></i>
                            </div>
                        @endif
                    </div>
                </div>
                @endif

                @if($hasAdminOperaciones)
                <div class="sidebar-menu-group">
                    <div class="sidebar-menu-title" onclick="toggleSubmenu('admin-operaciones')">
                        <span><i class="fas fa-exchange-alt"></i> Operaciones</span>
                        <i class="fas fa-chevron-right"></i>
                    </div>
                    <div id="admin-operaciones" class="sidebar-submenu">
                        @php
                            $adminPrepago = ModuleConfig::where('name', 'admin_prepago')->where('is_enabled', true)->exists();
                            $adminAnticipos = ModuleConfig::where('name', 'admin_anticipos')->where('is_enabled', true)->exists();
                            $adminCredito = ModuleConfig::where('name', 'admin_credito')->where('is_enabled', true)->exists();
                        @endphp

                        @if($adminPrepago)
                            <div class="sidebar-submenu-item" onclick="navigateTo('Prepago', 'administracion', '{{ route('operaciones.prepago') }}', 'fa-forward')">
                                <div class="flex items-center flex-1"><i class="fas fa-forward"></i><span>Prepago</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Prepago', 'administracion', 'fa-forward', this)"></i>
                            </div>
                        @endif
                        @if($adminAnticipos)
                            <div class="sidebar-submenu-item" onclick="navigateTo('Anticipos', 'administracion', '{{ route('operaciones.anticipo') }}', 'fa-hand-holding-usd')">
                                <div class="flex items-center flex-1"><i class="fas fa-hand-holding-usd"></i><span>Anticipos</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Anticipos', 'administracion', 'fa-hand-holding-usd', this)"></i>
                            </div>
                        @endif
                        @if($adminCredito)
                            <div class="sidebar-submenu-item" onclick="navigateTo('Crédito', 'administracion', '{{ route('operaciones.credito') }}', 'fa-credit-card')">
                                <div class="flex items-center flex-1"><i class="fas fa-credit-card"></i><span>Crédito</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Crédito', 'administracion', 'fa-credit-card', this)"></i>
                            </div>
                        @endif
                    </div>
                </div>
                @endif

                @if($hasAdminCuentasAvanzadas)
                <div class="sidebar-menu-group">
                    <div class="sidebar-menu-title" onclick="toggleSubmenu('admin-cuentas-avanzadas')">
                        <span><i class="fas fa-cogs"></i> Cuentas Avanzadas</span>
                        <i class="fas fa-chevron-right"></i>
                    </div>
                    <div id="admin-cuentas-avanzadas" class="sidebar-submenu">
                        @php
                            $adminCuentasAvanzadas = ModuleConfig::where('name', 'admin_cuentas_avanzadas')->where('is_enabled', true)->exists();
                            $adminRegistroCuentas = ModuleConfig::where('name', 'admin_registro_cuentas')->where('is_enabled', true)->exists();
                            $adminCuentasBancarias = ModuleConfig::where('name', 'admin_cuentas_bancarias')->where('is_enabled', true)->exists();
                        @endphp

                        @if($adminCuentasAvanzadas)
                            <div class="sidebar-submenu-item" onclick="navigateTo('Catálogos de Administración', 'administracion', '{{ route('cuentasavanzadas.cuentasavanzadas') }}', 'fa-cogs')">
                                <div class="flex items-center flex-1"><i class="fas fa-cogs"></i><span>Catálogos de Administración</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Catálogos de Administración', 'administracion', 'fa-cogs', this)"></i>
                            </div>
                        @endif
                        @if($adminRegistroCuentas)
                            <div class="sidebar-submenu-item" onclick="navigateTo('Registro de Cuentas Contables', 'administracion', '{{ route('registro.cuentas') }}', 'fa-cogs')">
                                <div class="flex items-center flex-1"><i class="fas fa-cogs"></i><span>Registro de Cuentas Contables</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Registro de Cuentas Contables', 'administracion', 'fa-cogs', this)"></i>
                            </div>
                        @endif
                        @if($adminCuentasBancarias)
                            <div class="sidebar-submenu-item" onclick="navigateTo('Registro de Cuentas Bancarias', 'administracion', '{{ route('cuentas.bancarias') }}', 'fa-university')">
                                <div class="flex items-center flex-1">
                                <i class="fas fa-university"></i><span>Registro de Cuentas Bancarias</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Registro de Cuentas Bancarias', 'administracion', 'fa-university', this)"></i>
                            </div>
                        @endif
                    </div>
                </div>
                @endif
            </div>
        </div>
        @endif

        <!-- ==================== SIDEBAR DE CONTABILIDAD ==================== -->
        @php
            $hasContaModules = ModuleConfig::where('section', 'contabilidad')->where('is_enabled', true)->exists();
        @endphp
        @if($hasContaModules)
        <div id="sidebar-contabilidad" class="section-sidebar">
            <div class="section-sidebar-header">
                <div class="section-sidebar-title">
                    <i class="fas fa-calculator"></i>
                    <h2>Contabilidad</h2>
                </div>
                <button onclick="closeSectionSidebar()" class="section-sidebar-close">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <div class="section-sidebar-content">
                @php
                    $hasContaEstados = ModuleConfig::where('section', 'contabilidad')
                        ->whereIn('name', ['conta_estados', 'conta_balance', 'conta_comprobacion', 'conta_flujo', 'conta_presupuesto', 'conta_unidad'])
                        ->where('is_enabled', true)
                        ->exists();
                    $hasContaRegistro = ModuleConfig::where('section', 'contabilidad')
                        ->whereIn('name', ['conta_polizas', 'conta_diario', 'conta_cobranza'])
                        ->where('is_enabled', true)
                        ->exists();
                    $hasContaCatalogo = ModuleConfig::where('section', 'contabilidad')
                        ->whereIn('name', ['conta_auxiliar', 'conta_centros'])
                        ->where('is_enabled', true)
                        ->exists();
                    $hasContaProyecto = ModuleConfig::where('section', 'contabilidad')
                        ->whereIn('name', ['conta_costo', 'conta_gastos', 'conta_asignacion'])
                        ->where('is_enabled', true)
                        ->exists();
                    $hasContaFiscal = ModuleConfig::where('section', 'contabilidad')
                        ->whereIn('name', ['conta_diot', 'conta_retenciones', 'conta_complemento'])
                        ->where('is_enabled', true)
                        ->exists();
                @endphp

                @if($hasContaEstados)
                <div class="sidebar-menu-group">
                    <div class="sidebar-menu-title" onclick="toggleSubmenu('contabilidad-estados')">
                        <span><i class="fas fa-chart-line"></i> Estados Financieros</span>
                        <i class="fas fa-chevron-right"></i>
                    </div>
                    <div id="contabilidad-estados" class="sidebar-submenu">
                        @php
                            $contaEstados = ModuleConfig::where('name', 'conta_estados')->where('is_enabled', true)->exists();
                            $contaBalance = ModuleConfig::where('name', 'conta_balance')->where('is_enabled', true)->exists();
                            $contaComprobacion = ModuleConfig::where('name', 'conta_comprobacion')->where('is_enabled', true)->exists();
                            $contaFlujo = ModuleConfig::where('name', 'conta_flujo')->where('is_enabled', true)->exists();
                            $contaPresupuesto = ModuleConfig::where('name', 'conta_presupuesto')->where('is_enabled', true)->exists();
                            $contaUnidad = ModuleConfig::where('name', 'conta_unidad')->where('is_enabled', true)->exists();
                        @endphp

                        @if($contaEstados)
                            <div class="sidebar-submenu-item" onclick="navigateTo('Estado de Resultados', 'contabilidad', '{{ route('conta.estados') }}', 'fa-chart-pie')">
                                <div class="flex items-center flex-1"><i class="fas fa-chart-pie"></i><span>Estado de Resultados</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Estado de Resultados', 'contabilidad', 'fa-chart-pie', this)"></i>
                            </div>
                        @endif
                        @if($contaBalance)
                            <div class="sidebar-submenu-item" onclick="navigateTo('Balance General', 'contabilidad', '{{ route('conta.balance') }}', 'fa-balance-scale')">
                                <div class="flex items-center flex-1"><i class="fas fa-balance-scale"></i><span>Balance General</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Balance General', 'contabilidad', 'fa-balance-scale', this)"></i>
                            </div>
                        @endif
                        @if($contaComprobacion)
                            <div class="sidebar-submenu-item" onclick="navigateTo('Balance de Comprobación', 'contabilidad', '{{ route('conta.comprobacion') }}', 'fa-check-double')">
                                <div class="flex items-center flex-1"><i class="fas fa-check-double"></i><span>Balance de Comprobación</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Balance de Comprobación', 'contabilidad', 'fa-check-double', this)"></i>
                            </div>
                        @endif
                        @if($contaFlujo)
                            <div class="sidebar-submenu-item" onclick="navigateTo('Estado de Flujo de Efectivo', 'contabilidad', '{{ route('conta.flujo') }}', 'fa-money-bill-wave')">
                                <div class="flex items-center flex-1"><i class="fas fa-money-bill-wave"></i><span>Estado de Flujo de Efectivo</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Estado de Flujo de Efectivo', 'contabilidad', 'fa-money-bill-wave', this)"></i>
                            </div>
                        @endif
                        @if($contaPresupuesto)
                            <div class="sidebar-submenu-item" onclick="navigateTo('Presupuesto', 'contabilidad', '{{ route('conta.capital') }}', 'fa-exchange-alt')">
                                <div class="flex items-center flex-1"><i class="fas fa-exchange-alt"></i><span>Presupuesto</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Presupuesto', 'contabilidad', 'fa-exchange-alt', this)"></i>
                            </div>
                        @endif
                        @if($contaUnidad)
                            <div class="sidebar-submenu-item" onclick="navigateTo('Unidad de Negocio', 'contabilidad', '{{ route('conta.unidad') }}', 'fa-chart-column')">
                                <div class="flex items-center flex-1"><i class="fa-solid fa-chart-column"></i><span>Estado de Resultado Unidad de Negocio</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Unidad de Negocio', 'contabilidad', 'fa-chart-column', this)"></i>
                            </div>
                        @endif
                    </div>
                </div>
                @endif

                @if($hasContaRegistro)
                <div class="sidebar-menu-group">
                    <div class="sidebar-menu-title" onclick="toggleSubmenu('contabilidad-registro')">
                        <span><i class="fas fa-book"></i> Registro Contable</span>
                        <i class="fas fa-chevron-right"></i>
                    </div>
                    <div id="contabilidad-registro" class="sidebar-submenu">
                        @php
                            $contaPolizas = ModuleConfig::where('name', 'conta_polizas')->where('is_enabled', true)->exists();
                            $contaDiario = ModuleConfig::where('name', 'conta_diario')->where('is_enabled', true)->exists();
                            $contaCobranza = ModuleConfig::where('name', 'conta_cobranza')->where('is_enabled', true)->exists();
                        @endphp

                        @if($contaPolizas)
                            <div class="sidebar-submenu-item" onclick="navigateTo('Pólizas Contables', 'contabilidad', '{{ route('conta.polizas') }}', 'fa-file-alt')">
                                <div class="flex items-center flex-1"><i class="fas fa-file-alt"></i><span>Pólizas Contables</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Pólizas Contables', 'contabilidad', 'fa-file-alt', this)"></i>
                            </div>
                        @endif
                        @if($contaDiario)
                            <div class="sidebar-submenu-item" onclick="navigateTo('Diario General', 'contabilidad', '{{ route('conta.diario') }}', 'fa-book')">
                                <div class="flex items-center flex-1"><i class="fas fa-book"></i><span>Diario General</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Diario General', 'contabilidad', 'fa-book', this)"></i>
                            </div>
                        @endif
                        @if($contaCobranza)
                            <div class="sidebar-submenu-item" onclick="navigateTo('Cobranza', 'contabilidad', '{{ route('conta.cobranza') }}', 'fa-columns')">
                                <div class="flex items-center flex-1"><i class="fas fa-columns"></i><span>Cobranza</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Cobranza', 'contabilidad', 'fa-columns', this)"></i>
                            </div>
                        @endif
                    </div>
                </div>
                @endif

                @if($hasContaCatalogo)
                <div class="sidebar-menu-group">
                    <div class="sidebar-menu-title" onclick="toggleSubmenu('contabilidad-catalogo')">
                        <span><i class="fas fa-list-alt"></i> Catálogo Contable</span>
                        <i class="fas fa-chevron-right"></i>
                    </div>
                    <div id="contabilidad-catalogo" class="sidebar-submenu">
                        @php
                            $contaAuxiliar = ModuleConfig::where('name', 'conta_auxiliar')->where('is_enabled', true)->exists();
                            $contaCentros = ModuleConfig::where('name', 'conta_centros')->where('is_enabled', true)->exists();
                        @endphp

                        @if($contaAuxiliar)
                            <div class="sidebar-submenu-item" onclick="navigateTo('Auxiliar de Cuentas', 'contabilidad', '{{ route('conta.auxiliar') }}', 'fa-indent')">
                                <div class="flex items-center flex-1"><i class="fas fa-indent"></i><span>Auxiliar de Cuentas</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Auxiliar de Cuentas', 'contabilidad', 'fa-indent', this)"></i>
                            </div>
                        @endif
                        @if($contaCentros)
                            <div class="sidebar-submenu-item" onclick="navigateTo('Centros de Costos', 'contabilidad', '{{ route('conta.centros') }}', 'fa-sitemap')">
                                <div class="flex items-center flex-1"><i class="fas fa-sitemap"></i><span>Centros de Costos</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Centros de Costos', 'contabilidad', 'fa-sitemap', this)"></i>
                            </div>
                        @endif
                    </div>
                </div>
                @endif

                @if($hasContaProyecto)
                <div class="sidebar-menu-group">
                    <div class="sidebar-menu-title" onclick="toggleSubmenu('contabilidad-proyecto')">
                        <span><i class="fas fa-project-diagram"></i> Contabilidad por Proyecto</span>
                        <i class="fas fa-chevron-right"></i>
                    </div>
                    <div id="contabilidad-proyecto" class="sidebar-submenu">
                        @php
                            $contaCosto = ModuleConfig::where('name', 'conta_costo')->where('is_enabled', true)->exists();
                            $contaGastos = ModuleConfig::where('name', 'conta_gastos')->where('is_enabled', true)->exists();
                            $contaAsignacion = ModuleConfig::where('name', 'conta_asignacion')->where('is_enabled', true)->exists();
                        @endphp

                        @if($contaCosto)
                            <div class="sidebar-submenu-item" onclick="navigateTo('Costos por Obra', 'contabilidad', '{{ route('conta.costo') }}', 'fa-hard-hat')">
                                <div class="flex items-center flex-1"><i class="fas fa-hard-hat"></i><span>Costos por Obra</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Costos por Obra', 'contabilidad', 'fa-hard-hat', this)"></i>
                            </div>
                        @endif
                        @if($contaGastos)
                            <div class="sidebar-submenu-item" onclick="navigateTo('Gastos Indirectos de Obra', 'contabilidad', '{{ route('conta.gastos') }}', 'fa-tools')">
                                <div class="flex items-center flex-1"><i class="fas fa-tools"></i><span>Gastos Indirectos de Obra</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Gastos Indirectos de Obra', 'contabilidad', 'fa-tools', this)"></i>
                            </div>
                        @endif
                        @if($contaAsignacion)
                            <div class="sidebar-submenu-item" onclick="navigateTo('Asignación de Gastos por Proyecto', 'contabilidad', '{{ route('conta.asignacion') }}', 'fa-project-diagram')">
                                <div class="flex items-center flex-1"><i class="fas fa-project-diagram"></i><span>Asignación de Gastos por Proyecto</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Asignación de Gastos por Proyecto', 'contabilidad', 'fa-project-diagram', this)"></i>
                            </div>
                        @endif
                    </div>
                </div>
                @endif

                @if($hasContaFiscal)
                <div class="sidebar-menu-group">
                    <div class="sidebar-menu-title" onclick="toggleSubmenu('contabilidad-fiscal')">
                        <span><i class="fas fa-file-contract"></i> Fiscal</span>
                        <i class="fas fa-chevron-right"></i>
                    </div>
                    <div id="contabilidad-fiscal" class="sidebar-submenu">
                        @php
                            $contaDiot = ModuleConfig::where('name', 'conta_diot')->where('is_enabled', true)->exists();
                            $contaRetenciones = ModuleConfig::where('name', 'conta_retenciones')->where('is_enabled', true)->exists();
                            $contaComplemento = ModuleConfig::where('name', 'conta_complemento')->where('is_enabled', true)->exists();
                        @endphp

                        @if($contaDiot)
                            <div class="sidebar-submenu-item" onclick="navigateTo('DIOT', 'contabilidad', '{{ route('conta.diot') }}', 'fa-file-export')">
                                <div class="flex items-center flex-1"><i class="fas fa-file-export"></i><span>DIOT</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('DIOT', 'contabilidad', 'fa-file-export', this)"></i>
                            </div>
                        @endif
                        @if($contaRetenciones)
                            <div class="sidebar-submenu-item" onclick="navigateTo('Retenciones (ISR, IVA)', 'contabilidad', '{{ route('conta.retenciones') }}', 'fa-percentage')">
                                <div class="flex items-center flex-1"><i class="fas fa-percentage"></i><span>Retenciones (ISR, IVA)</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Retenciones (ISR, IVA)', 'contabilidad', 'fa-percentage', this)"></i>
                            </div>
                        @endif
                        @if($contaComplemento)
                            <div class="sidebar-submenu-item" onclick="navigateTo('Complemento de Pagos', 'contabilidad', '{{ route('conta.complemento') }}', 'fa-money-check-alt')">
                                <div class="flex items-center flex-1"><i class="fas fa-money-check-alt"></i><span>Complemento de Pagos</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Complemento de Pagos', 'contabilidad', 'fa-money-check-alt', this)"></i>
                            </div>
                        @endif
                    </div>
                </div>
                @endif
            </div>
        </div>
        @endif

        <!-- ==================== SIDEBAR DE PROYECTOS ==================== -->
        @php
            $hasProyectosModules = ModuleConfig::where('section', 'proyectos')->where('is_enabled', true)->exists();
        @endphp
        @if($hasProyectosModules)
        <div id="sidebar-proyectos" class="section-sidebar">
            <div class="section-sidebar-header">
                <div class="section-sidebar-title">
                    <i class="fas fa-project-diagram"></i>
                    <h2>Proyectos</h2>
                </div>
                <button onclick="closeSectionSidebar()" class="section-sidebar-close">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <div class="section-sidebar-content">
                @php
                    $hasProyectosGestion = ModuleConfig::where('section', 'proyectos')
                        ->whereIn('name', ['proyectos_cartera', 'proyectos_alta', 'proyectos_hitos', 'proyectos_bitacora'])
                        ->where('is_enabled', true)
                        ->exists();
                    $hasProyectosLicitaciones = ModuleConfig::where('section', 'proyectos')
                        ->whereIn('name', ['proyectos_licitaciones', 'proyectos_activas', 'proyectos_analisis'])
                        ->where('is_enabled', true)
                        ->exists();
                    $hasProyectosPresupuestos = ModuleConfig::where('name', 'proyectos_presupuesto_proyecto')->where('is_enabled', true)->exists();
                    $hasProyectosCostos = ModuleConfig::where('section', 'proyectos')
                        ->whereIn('name', ['proyectos_directos', 'proyectos_indirectos'])
                        ->where('is_enabled', true)
                        ->exists();
                    $hasProyectosAvances = ModuleConfig::where('section', 'proyectos')
                        ->whereIn('name', ['proyectos_estimaciones', 'proyectos_reportes'])
                        ->where('is_enabled', true)
                        ->exists();
                    $hasProyectosPersonal = ModuleConfig::where('section', 'proyectos')
                        ->whereIn('name', ['proyectos_asignada', 'proyectos_flotillas', 'proyectos_contratistas'])
                        ->where('is_enabled', true)
                        ->exists();
                    $hasProyectosMaquinaria = ModuleConfig::where('section', 'proyectos')
                        ->whereIn('name', ['proyectos_asignacion_equipo', 'proyectos_mantenimiento'])
                        ->where('is_enabled', true)
                        ->exists();
                    $hasProyectosRiesgos = ModuleConfig::where('section', 'proyectos')
                        ->whereIn('name', ['proyectos_desviaciones', 'proyectos_control'])
                        ->where('is_enabled', true)
                        ->exists();
                    $hasProyectosDocumentacion = ModuleConfig::where('section', 'proyectos')
                        ->whereIn('name', ['proyectos_planos', 'proyectos_evidencia'])
                        ->where('is_enabled', true)
                        ->exists();
                @endphp

                @if($hasProyectosGestion)
                <div class="sidebar-menu-group">
                    <div class="sidebar-menu-title" onclick="toggleSubmenu('proyectos-gestion')">
                        <span><i class="fas fa-tasks"></i> Gestión de Proyectos</span>
                        <i class="fas fa-chevron-right"></i>
                    </div>
                    <div id="proyectos-gestion" class="sidebar-submenu">
                        @php
                            $proyectosCartera = ModuleConfig::where('name', 'proyectos_cartera')->where('is_enabled', true)->exists();
                            $proyectosAlta = ModuleConfig::where('name', 'proyectos_alta')->where('is_enabled', true)->exists();
                            $proyectosHitos = ModuleConfig::where('name', 'proyectos_hitos')->where('is_enabled', true)->exists();
                            $proyectosBitacora = ModuleConfig::where('name', 'proyectos_bitacora')->where('is_enabled', true)->exists();
                        @endphp

                        @if($proyectosCartera)
                            <div class="sidebar-submenu-item" onclick="navigateTo('Cartera de Proyectos', 'proyectos', '{{ route('proyectos.cartera') }}', 'fa-briefcase')">
                                <div class="flex items-center flex-1"><i class="fas fa-briefcase"></i><span>Cartera de Proyectos</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Cartera de Proyectos', 'proyectos', 'fa-briefcase', this)"></i>
                            </div>
                        @endif
                        @if($proyectosAlta)
                            <div class="sidebar-submenu-item" onclick="navigateTo('Alta de Proyecto', 'proyectos', '{{ route('proyectos.alta') }}', 'fa-plus-circle')">
                                <div class="flex items-center flex-1"><i class="fas fa-plus-circle"></i><span>Alta de Proyecto</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Alta de Proyecto', 'proyectos', 'fa-plus-circle', this)"></i>
                            </div>
                        @endif
                        @if(\App\Support\Giro::inmobiliario())
                            <div class="sidebar-submenu-item" onclick="navigateTo('Inmuebles', 'proyectos', '{{ route('inmuebles.index') }}', 'fa-home')">
                                <div class="flex items-center flex-1"><i class="fas fa-home"></i><span>Inmuebles</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Inmuebles', 'proyectos', 'fa-home', this)"></i>
                            </div>
                        @endif
                        @if(\App\Support\Giro::tiene('remates'))
                            <div class="sidebar-submenu-item" onclick="navigateTo('kanban Remates', 'proyectos', '{{ route('remates.index') }}', 'fa-gavel')">
                                <div class="flex items-center flex-1"><i class="fas fa-gavel"></i><span>kanban Remates</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('kanban Remates', 'proyectos', 'fa-gavel', this)"></i>
                            </div>
                        @endif
                        @if(\App\Support\Giro::tiene('desarrolladora'))
                            <div class="sidebar-submenu-item" onclick="navigateTo('Desarrollos', 'proyectos', '{{ route('desarrollos.index') }}', 'fa-city')">
                                <div class="flex items-center flex-1"><i class="fas fa-city"></i><span>Desarrollos</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Desarrollos', 'proyectos', 'fa-city', this)"></i>
                            </div>
                        @endif
                        @if(\App\Support\Giro::rentas())
                            <div class="sidebar-submenu-item" onclick="navigateTo('Rentas', 'proyectos', '{{ route('inmobiliaria.rentas.index') }}', 'fa-key')">
                                <div class="flex items-center flex-1"><i class="fas fa-key"></i><span>Rentas</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Rentas', 'proyectos', 'fa-key', this)"></i>
                            </div>
                        @endif
                        @if(\App\Support\Giro::inmobiliario())
                            <div class="sidebar-submenu-item" onclick="navigateTo('Ventas inmobiliarias', 'proyectos', '{{ route('inmobiliaria.ventas.index') }}', 'fa-file-signature')">
                                <div class="flex items-center flex-1"><i class="fas fa-file-signature"></i><span>Ventas inmobiliarias</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Ventas inmobiliarias', 'proyectos', 'fa-file-signature', this)"></i>
                            </div>
                            <div class="sidebar-submenu-item" onclick="navigateTo('Tablero inmobiliario', 'proyectos', '{{ route('inmobiliaria.bi') }}', 'fa-chart-line')">
                                <div class="flex items-center flex-1"><i class="fas fa-chart-line"></i><span>Tablero inmobiliario</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Tablero inmobiliario', 'proyectos', 'fa-chart-line', this)"></i>
                            </div>
                            <div class="sidebar-submenu-item" onclick="navigateTo('Contabilidad inmobiliaria', 'proyectos', '{{ route('inmobiliaria.contabilidad') }}', 'fa-book')">
                                <div class="flex items-center flex-1"><i class="fas fa-book"></i><span>Contabilidad inmobiliaria</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Contabilidad inmobiliaria', 'proyectos', 'fa-book', this)"></i>
                            </div>
                        @endif
                        @if($proyectosHitos)
                            <div class="sidebar-submenu-item" onclick="navigateTo('Cronograma y Hitos', 'proyectos', '{{route ('proyectos.hitos') }}', 'fa-calendar-alt')">
                                <div class="flex items-center flex-1"><i class="fas fa-calendar-alt"></i><span>Cronograma y Hitos</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Cronograma y Hitos', 'proyectos', 'fa-calendar-alt', this)"></i>
                            </div>
                        @endif
                        @if($proyectosBitacora)
                            <div class="sidebar-submenu-item" onclick="navigateTo('Bitácora de Obra', 'proyectos', '{{ route('proyectos.bitacora') }}', 'fa-book')">
                                <div class="flex items-center flex-1"><i class="fas fa-book"></i><span>Bitácora de Obra</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Bitácora de Obra', 'proyectos', 'fa-book', this)"></i>
                            </div>
                        @endif
                    </div>
                </div>
                @endif

                @if($hasProyectosLicitaciones)
                <div class="sidebar-menu-group">
                    <div class="sidebar-menu-title" onclick="toggleSubmenu('proyectos-licitaciones')">
                        <span><i class="fas fa-gavel"></i> Licitaciones</span>
                        <i class="fas fa-chevron-right"></i>
                    </div>
                    <div id="proyectos-licitaciones" class="sidebar-submenu">
                        @php
                            $proyectosActivas = ModuleConfig::where('name', 'proyectos_activas')->where('is_enabled', true)->exists();
                            $proyectosAnalisis = ModuleConfig::where('name', 'proyectos_analisis')->where('is_enabled', true)->exists();
                        @endphp

                        @if($proyectosActivas)
                            <div class="sidebar-submenu-item" onclick="navigateTo('Licitaciones Activas', 'proyectos', '{{ route('proyectos.activas') }}', 'fa-gavel')">
                                <div class="flex items-center flex-1"><i class="fas fa-gavel"></i><span>Licitaciones Activas</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Licitaciones Activas', 'proyectos', 'fa-gavel', this)"></i>
                            </div>
                            <div class="sidebar-submenu-item" onclick="navigateTo('Precios Unitarios', 'proyectos', '{{ route('proyectos.precios_unitarios.index') }}', 'fa-calculator')">
                                <div class="flex items-center flex-1"><i class="fas fa-calculator"></i><span>Precios Unitarios</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Precios Unitarios', 'proyectos', 'fa-calculator', this)"></i>
                            </div>
                            <div class="sidebar-submenu-item" onclick="navigateTo('Contratos con Dependencia', 'proyectos', '{{ route('proyectos.contratos_obra.index') }}', 'fa-landmark')">
                                <div class="flex items-center flex-1"><i class="fas fa-landmark"></i><span>Contratos con Dependencia</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Contratos con Dependencia', 'proyectos', 'fa-landmark', this)"></i>
                            </div>
                        @endif
                        @if($proyectosAnalisis)
                            <div class="sidebar-submenu-item" onclick="navigateTo('Análisis de Precios Unitarios', 'proyectos', '{{ route('proyectos.analisis') }}', 'fa-calculator')">
                                <div class="flex items-center flex-1"><i class="fas fa-calculator"></i><span>Análisis de Precios Unitarios</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Análisis de Precios Unitarios', 'proyectos', 'fa-calculator', this)"></i>
                            </div>
                        @endif
                    </div>
                </div>
                @endif

                @if($hasProyectosPresupuestos)
                <div class="sidebar-menu-group">
                    <div class="sidebar-menu-title" onclick="toggleSubmenu('proyectos-presupuestos')">
                        <span><i class="fas fa-file-invoice-dollar"></i> Presupuestos</span>
                        <i class="fas fa-chevron-right"></i>
                    </div>
                    <div id="proyectos-presupuestos" class="sidebar-submenu">
                        <div class="sidebar-submenu-item" onclick="navigateTo('Presupuesto por Proyecto', 'proyectos', '{{ route('proyectos.presupuesto_proyecto') }}', 'fa-file-invoice-dollar')">
                            <div class="flex items-center flex-1"><i class="fas fa-file-invoice-dollar"></i><span>Presupuesto por Proyecto</span></div>
                            <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Presupuesto por Proyecto', 'proyectos', 'fa-file-invoice-dollar', this)"></i>
                        </div>
                    </div>
                </div>
                @endif

                @if($hasProyectosCostos)
                <div class="sidebar-menu-group">
                    <div class="sidebar-menu-title" onclick="toggleSubmenu('proyectos-costos')">
                        <span><i class="fas fa-money-bill-wave"></i> Costos</span>
                        <i class="fas fa-chevron-right"></i>
                    </div>
                    <div id="proyectos-costos" class="sidebar-submenu">
                        @php
                            $proyectosDirectos = ModuleConfig::where('name', 'proyectos_directos')->where('is_enabled', true)->exists();
                            $proyectosIndirectos = ModuleConfig::where('name', 'proyectos_indirectos')->where('is_enabled', true)->exists();
                        @endphp

                        @if($proyectosDirectos)
                            <div class="sidebar-submenu-item" onclick="navigateTo('Costos Directos', 'proyectos', '{{ route('proyectos.directos') }}', 'fa-money-bill-wave')">
                                <div class="flex items-center flex-1"><i class="fas fa-money-bill-wave"></i><span>Costos Directos</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Costos Directos', 'proyectos', 'fa-money-bill-wave', this)"></i>
                            </div>
                        @endif
                        @if($proyectosIndirectos)
                            <div class="sidebar-submenu-item" onclick="navigateTo('Costos Indirectos', 'proyectos', '{{ route('proyectos.indirectos') }}', 'fa-tools')">
                                <div class="flex items-center flex-1"><i class="fas fa-tools"></i><span>Costos Indirectos</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Costos Indirectos', 'proyectos', 'fa-tools', this)"></i>
                            </div>
                        @endif
                    </div>
                </div>
                @endif

                @if($hasProyectosAvances)
                <div class="sidebar-menu-group">
                    <div class="sidebar-menu-title" onclick="toggleSubmenu('proyectos-avances')">
                        <span><i class="fas fa-hard-hat"></i> Avances de Obra</span>
                        <i class="fas fa-chevron-right"></i>
                    </div>
                    <div id="proyectos-avances" class="sidebar-submenu">
                        @php
                            $proyectosEstimaciones = ModuleConfig::where('name', 'proyectos_estimaciones')->where('is_enabled', true)->exists();
                            $proyectosReportes = ModuleConfig::where('name', 'proyectos_reportes')->where('is_enabled', true)->exists();
                        @endphp

                        @if($proyectosEstimaciones)
                            <div class="sidebar-submenu-item" onclick="navigateTo('Estimaciones', 'proyectos', '{{ route('proyectos.estimaciones') }}', 'fa-calculator')">
                                <div class="flex items-center flex-1"><i class="fas fa-calculator"></i><span>Estimaciones</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Estimaciones', 'proyectos', 'fa-calculator', this)"></i>
                            </div>
                        @endif
                        @if($proyectosReportes)
                            <div class="sidebar-submenu-item" onclick="navigateTo('Reporte Fotográfico', 'proyectos', '{{ route('proyectos.reportes') }}', 'fa-camera')">
                                <div class="flex items-center flex-1"><i class="fas fa-camera"></i><span>Reporte Fotográfico</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Reporte Fotográfico', 'proyectos', 'fa-camera', this)"></i>
                            </div>
                        @endif
                    </div>
                </div>
                @endif

                @if($hasProyectosPersonal)
                <div class="sidebar-menu-group">
                    <div class="sidebar-menu-title" onclick="toggleSubmenu('proyectos-personal')">
                        <span><i class="fas fa-users"></i> Personal</span>
                        <i class="fas fa-chevron-right"></i>
                    </div>
                    <div id="proyectos-personal" class="sidebar-submenu">
                        @php
                            $proyectosAsignada = ModuleConfig::where('name', 'proyectos_asignada')->where('is_enabled', true)->exists();
                            $proyectosFlotillas = ModuleConfig::where('name', 'proyectos_flotillas')->where('is_enabled', true)->exists();
                            $proyectosContratistas = ModuleConfig::where('name', 'proyectos_contratistas')->where('is_enabled', true)->exists();
                        @endphp

                        @if($proyectosAsignada)
                            <div class="sidebar-submenu-item" onclick="navigateTo('Asignación a Proyectos', 'proyectos', '{{ route('proyectos.asignada') }}', 'fa-user-check')">
                                <div class="flex items-center flex-1"><i class="fas fa-user-check"></i><span>Asignación a Proyectos</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Asignación a Proyectos', 'proyectos', 'fa-user-check', this)"></i>
                            </div>
                        @endif
                        @if($proyectosFlotillas)
                            <div class="sidebar-submenu-item" onclick="navigateTo('Asistencia y Cuadrillas', 'proyectos', '{{ route('proyectos.flotillas') }}', 'fa-users')">
                                <div class="flex items-center flex-1"><i class="fas fa-users"></i><span>Asistencia y Cuadrillas</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Asistencia y Cuadrillas', 'proyectos', 'fa-users', this)"></i>
                            </div>
                        @endif
                        @if($proyectosContratistas)
                            <div class="sidebar-submenu-item" onclick="navigateTo('Contratistas', 'proyectos', '{{ route('proyectos.contratistas.index') }}', 'fa-users')">
                                <div class="flex items-center flex-1"><i class="fas fa-users"></i><span>Contratistas</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Contratistas', 'proyectos', 'fa-users', this)"></i>
                            </div>
                        @endif
                    </div>
                </div>
                @endif

                @if($hasProyectosMaquinaria)
                <div class="sidebar-menu-group">
                    <div class="sidebar-menu-title" onclick="toggleSubmenu('proyectos-maquinaria')">
                        <span><i class="fas fa-tractor"></i> Maquinaria y Equipo</span>
                        <i class="fas fa-chevron-right"></i>
                    </div>
                    <div id="proyectos-maquinaria" class="sidebar-submenu">
                        @php
                            $proyectosAsignacionEquipo = ModuleConfig::where('name', 'proyectos_asignacion_equipo')->where('is_enabled', true)->exists();
                            $proyectosMantenimiento = ModuleConfig::where('name', 'proyectos_mantenimiento')->where('is_enabled', true)->exists();
                        @endphp

                        @if($proyectosAsignacionEquipo)
                            <div class="sidebar-submenu-item" onclick="navigateTo('Asignación de Equipo', 'proyectos', '{{ route('proyectos.asignacion') }}', 'fa-tractor')">
                                <div class="flex items-center flex-1"><i class="fas fa-tractor"></i><span>Asignación de Equipo</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Asignación de Equipo', 'proyectos', 'fa-tractor', this)"></i>
                            </div>
                        @endif
                        @if($proyectosMantenimiento)
                            <div class="sidebar-submenu-item" onclick="navigateTo('Mantenimiento de Equipo', 'proyectos', '{{ route('proyectos.mantenimiento') }}', 'fa-tools')">
                                <div class="flex items-center flex-1"><i class="fas fa-tools"></i><span>Mantenimiento de Equipo</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Mantenimiento de Equipo', 'proyectos', 'fa-tools', this)"></i>
                            </div>
                        @endif
                    </div>
                </div>
                @endif

                @if($hasProyectosRiesgos)
                <div class="sidebar-menu-group">
                    <div class="sidebar-menu-title" onclick="toggleSubmenu('proyectos-riesgos')">
                        <span><i class="fas fa-exclamation-triangle"></i> Control de Riesgos</span>
                        <i class="fas fa-chevron-right"></i>
                    </div>
                    <div id="proyectos-riesgos" class="sidebar-submenu">
                        @php
                            $proyectosDesviaciones = ModuleConfig::where('name', 'proyectos_desviaciones')->where('is_enabled', true)->exists();
                            $proyectosControl = ModuleConfig::where('name', 'proyectos_control')->where('is_enabled', true)->exists();
                        @endphp

                        @if($proyectosDesviaciones)
                            <div class="sidebar-submenu-item" onclick="navigateTo('Desviaciones (Costo y Tiempo)', 'proyectos', '{{ route('proyectos.desviaciones') }}', 'fa-exclamation-triangle')">
                                <div class="flex items-center flex-1"><i class="fas fa-exclamation-triangle"></i><span>Desviaciones (Costo y Tiempo)</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Desviaciones (Costo y Tiempo)', 'proyectos', 'fa-exclamation-triangle', this)"></i>
                            </div>
                        @endif
                        @if($proyectosControl)
                            <div class="sidebar-submenu-item" onclick="navigateTo('Control de Calidad', 'proyectos', '{{ route('proyectos.control') }}', 'fa-clipboard-check')">
                                <div class="flex items-center flex-1"><i class="fas fa-clipboard-check"></i><span>Control de Calidad</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Control de Calidad', 'proyectos', 'fa-clipboard-check', this)"></i>
                            </div>
                        @endif
                    </div>
                </div>
                @endif

                @if($hasProyectosDocumentacion)
                <div class="sidebar-menu-group">
                    <div class="sidebar-menu-title" onclick="toggleSubmenu('proyectos-documentacion')">
                        <span><i class="fas fa-folder"></i> Documentación</span>
                        <i class="fas fa-chevron-right"></i>
                    </div>
                    <div id="proyectos-documentacion" class="sidebar-submenu">
                        @php
                            $proyectosPlanos = ModuleConfig::where('name', 'proyectos_planos')->where('is_enabled', true)->exists();
                            $proyectosEvidencia = ModuleConfig::where('name', 'proyectos_evidencia')->where('is_enabled', true)->exists();
                        @endphp

                        @if($proyectosPlanos)
                            <div class="sidebar-submenu-item" onclick="navigateTo('Contratos y Planos', 'proyectos', '{{ route('proyectos.planos') }}', 'fa-file-contract')">
                                <div class="flex items-center flex-1"><i class="fas fa-file-contract"></i><span>Contratos y Planos</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Contratos y Planos', 'proyectos', 'fa-file-contract', this)"></i>
                            </div>
                        @endif
                        @if($proyectosEvidencia)
                            <div class="sidebar-submenu-item" onclick="navigateTo('Evidencias (Fotos, Actas)', 'proyectos', '{{ route('proyectos.evidencia') }}', 'fa-camera')">
                                <div class="flex items-center flex-1"><i class="fas fa-camera"></i><span>Evidencias (Fotos, Actas)</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Evidencias (Fotos, Actas)', 'proyectos', 'fa-camera', this)"></i>
                            </div>
                        @endif
                    </div>
                </div>
                @endif
            </div>
        </div>
        @endif

        <!-- ==================== SIDEBAR DE RECURSOS HUMANOS ==================== -->
        @php
            $hasRRHHModules = ModuleConfig::where('section', 'rrhh')->where('is_enabled', true)->exists();
        @endphp
        @if($hasRRHHModules)
        <div id="sidebar-rrhh" class="section-sidebar">
            <div class="section-sidebar-header">
                <div class="section-sidebar-title">
                    <i class="fas fa-users"></i>
                    <h2>Recursos Humanos</h2>
                </div>
                <button onclick="closeSectionSidebar()" class="section-sidebar-close">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <div class="section-sidebar-content">
                @php
                    $hasRRHHPersonal = ModuleConfig::where('section', 'rrhh')
                        ->whereIn('name', ['rrhh_plantilla', 'rrhh_incidencias'])
                        ->where('is_enabled', true)
                        ->exists();
                    $hasRRHHAsistencia = ModuleConfig::where('section', 'rrhh')
                        ->whereIn('name', ['rrhh_asistencia', 'rrhh_lista', 'rrhh_justificantes', 'rrhh_control_horarios'])
                        ->where('is_enabled', true)
                        ->exists();
                    $hasRRHHNomina = ModuleConfig::where('section', 'rrhh')
                        ->whereIn('name', ['rrhh_calculo', 'rrhh_pagos', 'rrhh_recibos'])
                        ->where('is_enabled', true)
                        ->exists();
                    $hasRRHHPrestaciones = ModuleConfig::where('section', 'rrhh')
                        ->whereIn('name', ['rrhh_prestamos', 'rrhh_vacaciones', 'rrhh_finiquitos'])
                        ->where('is_enabled', true)
                        ->exists();
                    $hasRRHHCatalogos = ModuleConfig::where('section', 'rrhh')
                        ->whereIn('name', ['rrhh_roles', 'rrhh_areas', 'rrhh_usuarios'])
                        ->where('is_enabled', true)
                        ->exists();
                @endphp

                @if($hasRRHHPersonal)
                <div class="sidebar-menu-group">
                    <div class="sidebar-menu-title" onclick="toggleSubmenu('rrhh-personal')">
                        <span><i class="fas fa-user-tie"></i> Gestión de Personal</span>
                        <i class="fas fa-chevron-right"></i>
                    </div>
                    <div id="rrhh-personal" class="sidebar-submenu">
                        @php
                            $rrhhPlantilla = ModuleConfig::where('name', 'rrhh_plantilla')->where('is_enabled', true)->exists();
                            $rrhhIncidencias = ModuleConfig::where('name', 'rrhh_incidencias')->where('is_enabled', true)->exists();
                        @endphp

                        @if($rrhhPlantilla)
                            <div class="sidebar-submenu-item" onclick="navigateTo('Plantilla de Empleados', 'rrhh', '{{ route('rh.plantilla') }}', 'fa-users')">
                                <div class="flex items-center flex-1"><i class="fas fa-users"></i><span>Plantilla de Empleados</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Plantilla de Empleados', 'rrhh', 'fa-users', this)"></i>
                            </div>
                        @endif
                        @if($rrhhIncidencias)
                            <div class="sidebar-submenu-item" onclick="navigateTo('Expediente Digital', 'rrhh', '{{ route('rh.expediente') }}', 'fa-folder')">
                                <div class="flex items-center flex-1"><i class="fas fa-folder"></i><span>Incidencias</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Expediente Digital', 'rrhh', 'fa-folder', this)"></i>
                            </div>
                        @endif
                    </div>
                </div>
                @endif

                @if($hasRRHHAsistencia)
                <div class="sidebar-menu-group">
                    <div class="sidebar-menu-title" onclick="toggleSubmenu('rrhh-asistencia')">
                        <span><i class="fas fa-user-clock"></i> Asistencia y Control</span>
                        <i class="fas fa-chevron-right"></i>
                    </div>
                    <div id="rrhh-asistencia" class="sidebar-submenu">
                        @php
                            $rrhhAsistencia = ModuleConfig::where('name', 'rrhh_asistencia')->where('is_enabled', true)->exists();
                            $rrhhLista = ModuleConfig::where('name', 'rrhh_lista')->where('is_enabled', true)->exists();
                            $rrhhJustificantes = ModuleConfig::where('name', 'rrhh_justificantes')->where('is_enabled', true)->exists();
                            $rrhhControlHorarios = ModuleConfig::where('name', 'rrhh_control_horarios')->where('is_enabled', true)->exists();
                        @endphp

                        @if($rrhhAsistencia)
                            <div class="sidebar-submenu-item" onclick="navigateTo('Asistencia', 'rrhh', '{{ route('rh.asistencia') }}', 'fa-user-clock')">
                                <div class="flex items-center flex-1"><i class="fas fa-user-clock"></i><span>Asistencia</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Asistencia', 'rrhh', 'fa-user-clock', this)"></i>
                            </div>
                        @endif
                        @if($rrhhLista)
                            <div class="sidebar-submenu-item" onclick="navigateTo('Lista de Asistencia', 'rrhh', '{{ route('rh.lista') }}', 'fa-list')">
                                <div class="flex items-center flex-1"><i class="fas fa-list"></i><span>Lista de Asistencia</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Lista de Asistencia', 'rrhh', 'fa-list', this)"></i>
                            </div>
                        @endif
                        @if($rrhhJustificantes)
                            <div class="sidebar-submenu-item" onclick="navigateTo('Justificantes y Permisos', 'rrhh', '{{ route ('rh.justificantes') }}', 'fa-file-alt')">
                                <div class="flex items-center flex-1"><i class="fas fa-file-alt"></i><span>Justificantes y Permisos</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Justificantes y Permisos', 'rrhh', 'fa-file-alt', this)"></i>
                            </div>
                        @endif
                        @if($rrhhControlHorarios)
                            <div class="sidebar-submenu-item" onclick="navigateTo('Control de Horarios', 'rrhh', '{{ route('rh.control') }}', 'fa-clock')">
                                <div class="flex items-center flex-1"><i class="fas fa-clock"></i><span>Control de Horarios</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Control de Horarios', 'rrhh', 'fa-clock', this)"></i>
                            </div>
                        @endif
                    </div>
                </div>
                @endif

                @if($hasRRHHNomina)
                <div class="sidebar-menu-group">
                    <div class="sidebar-menu-title" onclick="toggleSubmenu('rrhh-nomina')">
                        <span><i class="fas fa-money-check-alt"></i> Nómina</span>
                        <i class="fas fa-chevron-right"></i>
                    </div>
                    <div id="rrhh-nomina" class="sidebar-submenu">
                        @php
                            $rrhhCalculo = ModuleConfig::where('name', 'rrhh_calculo')->where('is_enabled', true)->exists();
                            $rrhhPagos = ModuleConfig::where('name', 'rrhh_pagos')->where('is_enabled', true)->exists();
                            $rrhhRecibos = ModuleConfig::where('name', 'rrhh_recibos')->where('is_enabled', true)->exists();
                        @endphp

                        @if($rrhhCalculo)
                            <div class="sidebar-submenu-item" onclick="navigateTo('Cálculo de Nómina', 'rrhh', '{{ route('rh.calculo') }}', 'fa-calculator')">
                                <div class="flex items-center flex-1"><i class="fas fa-calculator"></i><span>Cálculo de Nómina</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Cálculo de Nómina', 'rrhh', 'fa-calculator', this)"></i>
                            </div>
                        @endif
                        @if($rrhhPagos)
                            <div class="sidebar-submenu-item" onclick="navigateTo('Pagos de Nómina', 'rrhh', '{{ route('rh.pagos') }}', 'fa-money-check-alt')">
                                <div class="flex items-center flex-1"><i class="fas fa-money-check-alt"></i><span>Pagos de Nómina</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Pagos de Nómina', 'rrhh', 'fa-money-check-alt', this)"></i>
                            </div>
                        @endif
                        @if($rrhhRecibos)
                            <div class="sidebar-submenu-item" onclick="navigateTo('Recibos de Nómina (Timbrado)', 'rrhh', '{{ route('rh.recibos') }}', 'fa-file-invoice-dollar')">
                                <div class="flex items-center flex-1"><i class="fas fa-file-invoice-dollar"></i><span>Recibos de Nómina (Timbrado)</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Recibos de Nómina (Timbrado)', 'rrhh', 'fa-file-invoice-dollar', this)"></i>
                            </div>
                        @endif
                        @if(\App\Http\Controllers\EmployeePayrollCostController::canView(auth()->user()))
                            <div class="sidebar-submenu-item" data-payroll-cost-entry onclick="navigateTo('Costo de personal', 'rrhh', '{{ route('rh.nomina.costo-personal') }}', 'fa-coins')">
                                <div class="flex items-center flex-1"><i class="fas fa-coins"></i><span>Costo de personal</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Costo de personal', 'rrhh', 'fa-coins', this)"></i>
                            </div>
                        @endif
                    </div>
                </div>
                @endif

                @if($hasRRHHPrestaciones)
                <div class="sidebar-menu-group">
                    <div class="sidebar-menu-title" onclick="toggleSubmenu('rrhh-prestaciones')">
                        <span><i class="fas fa-hand-holding-usd"></i> Prestaciones y Descuentos</span>
                        <i class="fas fa-chevron-right"></i>
                    </div>
                    <div id="rrhh-prestaciones" class="sidebar-submenu">
                        @php
                            $rrhhPrestamos = ModuleConfig::where('name', 'rrhh_prestamos')->where('is_enabled', true)->exists();
                            $rrhhVacaciones = ModuleConfig::where('name', 'rrhh_vacaciones')->where('is_enabled', true)->exists();
                            $rrhhFiniquitos = ModuleConfig::where('name', 'rrhh_finiquitos')->where('is_enabled', true)->exists();
                        @endphp

                        @if($rrhhPrestamos)
                            <div class="sidebar-submenu-item" onclick="navigateTo('Préstamos', 'rrhh', '{{ route('rh.prestamos.index') }}', 'fa-hand-holding-usd')">
                                <div class="flex items-center flex-1"><i class="fas fa-hand-holding-usd"></i><span>Préstamos y Descuentos</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Préstamos', 'rrhh', 'fa-hand-holding-usd', this)"></i>
                            </div>
                        @endif
                        @if($rrhhVacaciones)
                            <div class="sidebar-submenu-item" onclick="navigateTo('Vacaciones', 'rrhh', '{{ route('rh.vacaciones.index') }}', 'fa-umbrella-beach')">
                                <div class="flex items-center flex-1"><i class="fas fa-umbrella-beach"></i><span>Vacaciones</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Vacaciones', 'rrhh', 'fa-umbrella-beach', this)"></i>
                            </div>
                        @endif
                        @if($rrhhFiniquitos)
                            <div class="sidebar-submenu-item" onclick="navigateTo('Finiquitos y Liquidaciones', 'rrhh', '{{ route('rh.finiquito.index') }}', 'fa-file-contract')">
                                <div class="flex items-center flex-1"><i class="fas fa-file-contract"></i><span>Finiquitos y Liquidaciones</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Finiquitos y Liquidaciones', 'rrhh', 'fa-file-contract', this)"></i>
                            </div>
                        @endif
                    </div>
                </div>
                @endif

                @if($hasRRHHCatalogos)
                <div class="sidebar-menu-group">
                    <div class="sidebar-menu-title" onclick="toggleSubmenu('rrhh-catalogos')">
                        <span><i class="fas fa-list"></i> Catálogos</span>
                        <i class="fas fa-chevron-right"></i>
                    </div>
                    <div id="rrhh-catalogos" class="sidebar-submenu">
                        @php
                            $rrhhRoles = ModuleConfig::where('name', 'rrhh_roles')->where('is_enabled', true)->exists();
                            $rrhhAreas = ModuleConfig::where('name', 'rrhh_areas')->where('is_enabled', true)->exists();
                            $rrhhUsuarios = ModuleConfig::where('name', 'rrhh_usuarios')->where('is_enabled', true)->exists();
                        @endphp

                        @if($rrhhRoles)
                            <div class="sidebar-submenu-item" onclick="navigateTo('Roles y Puestos', 'rrhh', '{{ route('rh.roles') }}', 'fa-user-tag')">
                                <div class="flex items-center flex-1"><i class="fas fa-user-tag"></i><span>Roles y Puestos</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Roles y Puestos', 'rrhh', 'fa-user-tag', this)"></i>
                            </div>
                        @endif
                        @if($rrhhAreas)
                            <div class="sidebar-submenu-item" onclick="navigateTo('Áreas y Departamentos', 'rrhh', '{{ route('rh.areas') }}', 'fa-sitemap')">
                                <div class="flex items-center flex-1"><i class="fas fa-sitemap"></i><span>Áreas y Departamentos</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Áreas y Departamentos', 'rrhh', 'fa-sitemap', this)"></i>
                            </div>
                        @endif
                        @if($rrhhUsuarios)
                            <div class="sidebar-submenu-item" onclick="navigateTo('Usuarios', 'rrhh', '{{ route('rh.turnos') }}', 'fa-clock')">
                                <div class="flex items-center flex-1"><i class="fas fa-clock"></i><span>Usuarios</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Usuarios', 'rrhh', 'fa-clock', this)"></i>
                            </div>
                        @endif
                    </div>
                </div>
                @endif
            </div>
        </div>
        @endif

        <!-- ==================== SIDEBAR DE INVENTARIOS ==================== -->
        @php
            $hasInventariosModules = ModuleConfig::where('section', 'inventarios')->where('is_enabled', true)->exists();
        @endphp
        @if($hasInventariosModules)
        <div id="sidebar-inventarios" class="section-sidebar">
            <div class="section-sidebar-header">
                <div class="section-sidebar-title">
                    <i class="fas fa-boxes"></i>
                    <h2>Almacen</h2>
                </div>
                <button onclick="closeSectionSidebar()" class="section-sidebar-close">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <div class="section-sidebar-content">
                @php
                    $hasInvCatalogos = ModuleConfig::where('section', 'inventarios')
                        ->whereIn('name', ['inv_almacenes', 'inv_materiales', 'inv_activos', 'inv_familias'])
                        ->where('is_enabled', true)
                        ->exists();
                    $hasInvExistencias = ModuleConfig::where('section', 'inventarios')
                        ->whereIn('name', ['inv_existencias', 'inv_requisicion'])
                        ->where('is_enabled', true)
                        ->exists();
                    $hasInvMovimientos = ModuleConfig::where('section', 'inventarios')
                        ->whereIn('name', ['inv_entradas', 'inv_traspasos', 'inv_devoluciones'])
                        ->where('is_enabled', true)
                        ->exists();
                @endphp

                @if($hasInvCatalogos)
                <div class="sidebar-menu-group">
                    <div class="sidebar-menu-title" onclick="toggleSubmenu('inventarios-catalogos')">
                        <span><i class="fas fa-warehouse"></i> Catálogos</span>
                        <i class="fas fa-chevron-right"></i>
                    </div>
                    <div id="inventarios-catalogos" class="sidebar-submenu">
                        @php
                            $invAlmacenes = ModuleConfig::where('name', 'inv_almacenes')->where('is_enabled', true)->exists();
                            $invMateriales = ModuleConfig::where('name', 'inv_materiales')->where('is_enabled', true)->exists();
                            $invActivos = ModuleConfig::where('name', 'inv_activos')->where('is_enabled', true)->exists();
                            $invFamilias = ModuleConfig::where('name', 'inv_familias')->where('is_enabled', true)->exists();
                        @endphp

                        @if($invAlmacenes)
                            <div class="sidebar-submenu-item" onclick="navigateTo('Catálogo de Almacenes', 'inventarios', '{{ route('almacen.almacen') }}', 'fa-warehouse')">
                                <div class="flex items-center flex-1"><i class="fas fa-warehouse"></i><span>Catálogo de Almacenes</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Catálogo de Almacenes', 'inventarios', 'fa-warehouse', this)"></i>
                            </div>
                        @endif
                        @if($invMateriales)
                            <div class="sidebar-submenu-item" onclick="navigateTo('Catálogo de Articulos', 'inventarios', '{{ route('almacen.articulo') }}', 'fa-box')">
                                <div class="flex items-center flex-1"><i class="fas fa-box"></i><span>Catálogo de Articulos</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Catálogo de Materiales', 'inventarios', 'fa-box', this)"></i>
                            </div>
                        @endif
                        @if($invActivos)
                            <div class="sidebar-submenu-item" onclick="navigateTo('Catálogo de Activos', 'almacen', '{{ route('almacen.activos') }}', 'fa-tools')">
                                <div class="flex items-center flex-1"><i class="fas fa-tools"></i><span>Catálogo de Activos</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Catálogo de Activos', 'almacen', 'fa-tools', this)"></i>
                            </div>
                        @endif
                        @if($invFamilias)
                            <div class="sidebar-submenu-item" onclick="navigateTo('Catálogo de Familias', 'inventarios', '{{ route('almacen.familias') }}', 'fa-book-open-reader')">
                                <div class="flex items-center flex-1"><i class="fa-solid fa-book-open-reader"></i><span>Catálogo de Familias</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Catálogo de Familias', 'inventarios', 'fa-book-open-reader', this)"></i>
                            </div>
                        @endif
                    </div>
                </div>
                @endif

                @if($hasInvExistencias)
                <div class="sidebar-menu-group">
                    <div class="sidebar-menu-title" onclick="toggleSubmenu('inventarios-existencias')">
                        <span><i class="fas fa-clipboard-list"></i> Existencias</span>
                        <i class="fas fa-chevron-right"></i>
                    </div>
                    <div id="inventarios-existencias" class="sidebar-submenu">
                        @php
                            $invExistencias = ModuleConfig::where('name', 'inv_existencias')->where('is_enabled', true)->exists();
                            $invRequisicion = ModuleConfig::where('name', 'inv_requisicion')->where('is_enabled', true)->exists();
                        @endphp

                        @if($invExistencias)
                            <div class="sidebar-submenu-item" onclick="navigateTo('Existencias por Almacén', 'inventarios', '{{ route('almacen.inventario') }}', 'fa-clipboard-list')">
                                <div class="flex items-center flex-1"><i class="fas fa-clipboard-list"></i><span>Existencias por Almacén</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Existencias por Almacén', 'inventarios', 'fa-clipboard-list', this)"></i>
                            </div>
                        @endif
                        @if($invRequisicion)
                            <div class="sidebar-submenu-item" onclick="navigateTo('Requisición', 'inventarios', '{{ route('almacen.requisicion') }}', 'fa-truck-fast')">
                                <div class="flex items-center flex-1"><i class="fa-solid fa-truck-fast"></i><span>Requisición</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Requisición', 'inventarios', 'fa-truck-fast', this)"></i>
                            </div>
                        @endif
                    </div>
                </div>
                @endif

                @if($hasInvMovimientos)
                <div class="sidebar-menu-group">
                    <div class="sidebar-menu-title" onclick="toggleSubmenu('inventarios-movimientos')">
                        <span><i class="fas fa-exchange-alt"></i> Movimientos</span>
                        <i class="fas fa-chevron-right"></i>
                    </div>
                    <div id="inventarios-movimientos" class="sidebar-submenu">
                        @php
                            $invEntradas = ModuleConfig::where('name', 'inv_entradas')->where('is_enabled', true)->exists();
                            $invTraspasos = ModuleConfig::where('name', 'inv_traspasos')->where('is_enabled', true)->exists();
                            $invDevoluciones = ModuleConfig::where('name', 'inv_devoluciones')->where('is_enabled', true)->exists();
                        @endphp

                        @if($invEntradas)
                            <div class="sidebar-submenu-item" onclick="navigateTo('Entradas y Salidas', 'inventarios', '{{ route('almacen.entrada') }}', 'fa-exchange-alt')">
                                <div class="flex items-center flex-1"><i class="fas fa-exchange-alt"></i><span>Entradas y Salidas</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Entradas y Salidas', 'inventarios', 'fa-exchange-alt', this)"></i>
                            </div>
                        @endif
                        @if($invTraspasos)
                            <div class="sidebar-submenu-item" onclick="navigateTo('Traspasos entre Almacenes', 'inventarios', '{{ route('almacen.traspasos') }}', 'fa-truck-moving')">
                                <div class="flex items-center flex-1"><i class="fas fa-truck-moving"></i><span>Traspasos entre Almacenes</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Traspasos entre Almacenes', 'inventarios', 'fa-truck-moving', this)"></i>
                            </div>
                        @endif
                        @if($invDevoluciones)
                            <div class="sidebar-submenu-item" onclick="navigateTo('Requisiciones y Devoluciones', 'inventarios', '{{ route('almacen.requisiciones_devoluciones_equipo') }}', 'fa-adjust')">
                                <div class="flex items-center flex-1"><i class="fas fa-adjust"></i><span>Requisiciones de equipo y Devoluciones</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Requisiciones y Devoluciones', 'inventarios', 'fa-adjust', this)"></i>
                            </div>
                        @endif
                    </div>
                </div>
                @endif
            </div>
        </div>
        @endif

        <!-- ==================== SIDEBAR DE COMPRAS ==================== -->
        @php
            $hasComprasModules = ModuleConfig::where('section', 'compras')->where('is_enabled', true)->exists();
        @endphp
        @if($hasComprasModules)
        <div id="sidebar-compras" class="section-sidebar">
            <div class="section-sidebar-header">
                <div class="section-sidebar-title">
                    <i class="fas fa-shopping-cart"></i>
                    <h2>Compras</h2>
                </div>
                <button onclick="closeSectionSidebar()" class="section-sidebar-close">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <div class="section-sidebar-content">
                @php
                    $hasComprasRequisiciones = ModuleConfig::where('section', 'compras')
                        ->whereIn('name', ['compras_requisiciones', 'compras_autorizacion'])
                        ->where('is_enabled', true)
                        ->exists();
                    $hasComprasOrdenes = ModuleConfig::where('section', 'compras')
                        ->whereIn('name', ['compras_ordenes', 'compras_autorizacion_ordenes'])
                        ->where('is_enabled', true)
                        ->exists();
                    $hasComprasProveedores = ModuleConfig::where('name', 'compras_proveedores')->where('is_enabled', true)->exists();
                    $hasComprasAlmacen = ModuleConfig::where('name', 'compras_almacen')->where('is_enabled', true)->exists();
                @endphp

                @if($hasComprasRequisiciones)
                <div class="sidebar-menu-group">
                    <div class="sidebar-menu-title" onclick="toggleSubmenu('compras-requisiciones')">
                        <span><i class="fas fa-clipboard-check"></i> Requisiciones</span>
                        <i class="fas fa-chevron-right"></i>
                    </div>
                    <div id="compras-requisiciones" class="sidebar-submenu">
                        @php
                            $comprasRequisiciones = ModuleConfig::where('name', 'compras_requisiciones')->where('is_enabled', true)->exists();
                            $comprasAutorizacion = ModuleConfig::where('name', 'compras_autorizacion')->where('is_enabled', true)->exists();
                        @endphp

                        @if($comprasRequisiciones)
                            <div class="sidebar-submenu-item" onclick="navigateTo('Requisiciones', 'compras', '{{ route('compras.requisicion') }}', 'fa-clipboard-check')">
                                <div class="flex items-center flex-1"><i class="fas fa-clipboard-check"></i><span>Requisiciones</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Requisiciones', 'compras', 'fa-clipboard-check', this)"></i>
                            </div>
                        @endif
                        @if($comprasAutorizacion)
                            <div class="sidebar-submenu-item" onclick="navigateTo('Autorizacion de Requisiciones', 'compras', '{{ route('compras.autorizacion') }}', 'fa-square-check')">
                                <div class="flex items-center flex-1"><i class="fa-solid fa-square-check"></i><span>Autorizacion de Requisiciones</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Autorizacion de Requisiciones', 'compras', 'fa-square-check', this)"></i>
                            </div>
                        @endif
                    </div>
                </div>
                @endif

                @if($hasComprasOrdenes)
                <div class="sidebar-menu-group">
                    <div class="sidebar-menu-title" onclick="toggleSubmenu('compras-ordenes')">
                        <span><i class="fas fa-shopping-cart"></i> Órdenes de Compra</span>
                        <i class="fas fa-chevron-right"></i>
                    </div>
                    <div id="compras-ordenes" class="sidebar-submenu">
                        @php
                            $comprasOrdenes = ModuleConfig::where('name', 'compras_ordenes')->where('is_enabled', true)->exists();
                            $comprasAutorizacionOrdenes = ModuleConfig::where('name', 'compras_autorizacion_ordenes')->where('is_enabled', true)->exists();
                        @endphp

                        @if($comprasOrdenes)
                            <div class="sidebar-submenu-item" onclick="navigateTo('Órdenes de Compra', 'compras', '{{ route('compras.ordenes') }}', 'fa-shopping-cart')">
                                <div class="flex items-center flex-1"><i class="fas fa-shopping-cart"></i><span>Órdenes de Compra</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Órdenes de Compra', 'compras', 'fa-shopping-cart', this)"></i>
                            </div>
                        @endif
                        @if($comprasAutorizacionOrdenes)
                            <div class="sidebar-submenu-item" onclick="navigateTo('Autorizacion de Órdenes de Compra', 'compras', '{{ route('compras.autorizacion-cotizaciones') }}', 'fa-circle-check')">
                                <div class="flex items-center flex-1"><i class="fa-solid fa-circle-check"></i><span>Autorizacion de Órdenes de Compra</span></div>
                                <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Autorizacion de Órdenes de Compra', 'compras', 'fa-circle-check', this)"></i>
                            </div>
                        @endif
                    </div>
                </div>
                @endif

                @if($hasComprasProveedores)
                <div class="sidebar-menu-group">
                    <div class="sidebar-menu-title" onclick="toggleSubmenu('compras-subcontratistas')">
                        <span><i class="fas fa-handshake"></i> Proveedores</span>
                        <i class="fas fa-chevron-right"></i>
                    </div>
                    <div id="compras-subcontratistas" class="sidebar-submenu">
                        <div class="sidebar-submenu-item" onclick="navigateTo('Proveedores', 'compras', '{{ route('compras.gestion') }}', 'fa-handshake')">
                            <div class="flex items-center flex-1"><i class="fas fa-handshake"></i><span>Proveedores</span></div>
                            <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Proveedores', 'compras', 'fa-handshake', this)"></i>
                        </div>
                    </div>
                </div>
                @endif

                @if($hasComprasAlmacen)
                <div class="sidebar-menu-group">
                    <div class="sidebar-menu-title" onclick="toggleSubmenu('compras-almacen')">
                        <span><i class="fas fa-warehouse"></i> Almacén por Obra</span>
                        <i class="fas fa-chevron-right"></i>
                    </div>
                    <div id="compras-almacen" class="sidebar-submenu">
                        <div class="sidebar-submenu-item" onclick="navigateTo('Almacén por Obra', 'compras', '{{ route('compras.almacen') }}', 'fa-warehouse')">
                            <div class="flex items-center flex-1"><i class="fas fa-warehouse"></i><span>Almacén por Obra</span></div>
                            <i class="fas fa-star favorite-star" onclick="event.stopPropagation(); toggleFavorite('Almacén por Obra', 'compras', 'fa-warehouse', this)"></i>
                        </div>
                    </div>
                </div>
                @endif
            </div>
        </div>
        @endif

        <!-- BARRA LATERAL DE FAVORITOS -->
        <div class="quick-sidebar" id="quick-sidebar">
            <div class="bg-construction-dark text-white p-5">
                <div class="flex justify-between items-center">
                    <div>
                        <h3 class="font-bold text-lg">
                            <i class="fas fa-star mr-2" style="color: #ffff00;"></i> Accesos Rápidos
                        </h3>
                        <p class="text-xs text-blue-100 mt-1">Tus módulos favoritos</p>
                    </div>
                    <button onclick="toggleQuickSidebar()" class="p-1.5 rounded-lg hover:bg-blue-800 transition">
                        <i class="fas fa-times text-white"></i>
                    </button>
                </div>
            </div>
            
            <div class="p-4 flex-1 overflow-y-auto" id="favorites-container">
                <div id="empty-favorites" class="text-center py-10 text-white opacity-80">
                    <i class="fas fa-star text-4xl mb-3 opacity-30" style="color: #ffff00;"></i>
                    <p class="font-medium">No tienes accesos rápidos</p>
                    <p class="text-xs mt-2 opacity-70">Haz clic en la estrella ⭐ de cualquier menú para agregarlo</p>
                </div>
                <div id="favorites-list" style="display: none;"></div>
            </div>
        </div>

        <!-- BOTÓN FLOTANTE -->
        <button onclick="toggleQuickSidebar()" class="sidebar-toggle-btn" id="sidebar-toggle-btn">
            <i class="fas fa-star"></i>
            <span id="favorite-count" class="absolute -top-1 -right-1 w-5 h-5 bg-yellow-400 text-xs rounded-full flex items-center justify-center font-bold" style="display: none;">0</span>
        </button>

        <!-- CONTENIDO PRINCIPAL -->
        <div id="mainContent" class="main-content-container">
            @yield('content')
        </div>

        <!-- PIE DE PÁGINA -->
        <footer class="app-footer bg-construction-dark text-white py-6 px-4 mt-8">
            <div class="container mx-auto text-center">
                <p class="text-white text-sm">
                    &copy; {{ date('Y') }} MejoraSoft - Todos los derechos reservados.
                </p>
            </div>
        </footer>
    </div>

    <script>
        // ========== VARIABLES GLOBALES ==========
        let currentSection = null;
        let mobileMenuOpen = false;
        let quickAccess = JSON.parse(localStorage.getItem('quickAccess')) || [];

        // ========== TAB MANAGER ==========
        class TabManager {
            constructor() {
                this.container = document.getElementById('tabsNavContainer');
                this.home = this.safeUrl(@json(route('home'))) || window.location.origin;
                this.storageKey = 'erpTabs:' + @json(data_get(request()->attributes->get('erp_installation'), 'id', 'demo')) + ':' + window.userId;
                this.maxTabs = 15;
                this.isNavigating = false;
                this.tabs = [];
                this.activeTabId = null;
                this.restore();
                this.setupEventListeners();
                this.syncCurrentPage();
                this.render();
            }

            safeUrl(value) {
                if (typeof value !== 'string' || !value || value === '#') return null;
                try {
                    const url = new URL(value, window.location.origin);
                    return url.origin === window.location.origin && /^https?:$/.test(url.protocol) && !url.username && !url.password
                        ? url.href : null;
                } catch {
                    return null;
                }
            }

            restore() {
                try {
                    const saved = JSON.parse(localStorage.getItem(this.storageKey));
                    if (!Array.isArray(saved?.tabs)) return;
                    this.tabs = saved.tabs.filter(tab =>
                        typeof tab?.id === 'string' && typeof tab.title === 'string' && this.safeUrl(tab.url)
                    ).slice(0, this.maxTabs).map(tab => ({ ...tab, url: this.safeUrl(tab.url) }));
                    this.activeTabId = this.tabs.some(tab => tab.id === saved.activeTabId) ? saved.activeTabId : null;
                } catch {
                    // The tab bar still works when browser storage is unavailable.
                }
            }

            saveTabs() {
                try {
                    localStorage.setItem(this.storageKey, JSON.stringify({ tabs: this.tabs, activeTabId: this.activeTabId }));
                } catch {
                    // Keep the current tab state in memory.
                }
            }

            syncCurrentPage() {
                const current = this.safeUrl(window.location.href);
                if (!current) return;
                const active = this.tabs.find(tab => tab.id === this.activeTabId);
                if (active?.url === current) return;
                const existing = this.tabs.find(tab => tab.url === current);
                if (existing) {
                    this.activeTabId = existing.id;
                    this.saveTabs();
                    return;
                }

                if (current === this.home || new URL(current).pathname === '/') {
                    this.activeTabId = null;
                    this.saveTabs();
                    return;
                }

                const heading = document.querySelector('#mainContent h1, #mainContent h2, #mainContent h3');
                const title = (heading?.textContent || document.title || 'Página').replace(/\s+/g, ' ').trim().slice(0, 60);
                if (this.tabs.length >= this.maxTabs) {
                    this.activeTabId = null;
                    this.saveTabs();
                    return;
                }
                this.createNewTab(title, active?.section || 'home', 'fa-file', current);
            }

            setupEventListeners() {
                if (!this.container) return;
                this.previous = document.getElementById('tabScrollPrevious');
                this.next = document.getElementById('tabScrollNext');
                this.previous?.addEventListener('click', () => this.scrollTabs(-1));
                this.next?.addEventListener('click', () => this.scrollTabs(1));
                this.container.addEventListener('scroll', () => this.updateScrollControls(), { passive: true });
                if (typeof ResizeObserver !== 'undefined') {
                    this.resizeObserver = new ResizeObserver(() => this.updateScrollControls());
                    this.resizeObserver.observe(this.container);
                }
                this.container.addEventListener('keydown', event => {
                    const buttons = [...this.container.querySelectorAll('.tab-open')];
                    const index = buttons.indexOf(event.target);
                    if (index < 0) return;
                    const targets = { ArrowLeft: index - 1, ArrowRight: index + 1, Home: 0, End: buttons.length - 1 };
                    if (!(event.key in targets)) return;
                    event.preventDefault();
                    const target = buttons[Math.min(buttons.length - 1, Math.max(0, targets[event.key]))];
                    target?.focus();
                });
            }

            updateScrollControls() {
                const list = this.container;
                if (!list || !this.previous || !this.next) return;
                const widthWithoutControls = list.clientWidth + this.previous.offsetWidth + this.next.offsetWidth;
                const overflow = list.scrollWidth > widthWithoutControls + 2;
                this.previous.hidden = this.next.hidden = !overflow;
                this.previous.disabled = !overflow || list.scrollLeft <= 1;
                this.next.disabled = !overflow || list.scrollLeft >= list.scrollWidth - list.clientWidth - 2;
            }

            scrollTabs(direction) {
                this.container.scrollBy({ left: direction * Math.max(100, this.container.clientWidth * 0.7), behavior: 'smooth' });
            }

            navigateToUrl(value) {
                const url = this.safeUrl(value);
                if (!url || url === window.location.href || this.isNavigating) return;
                this.isNavigating = true;
                window.location.assign(url);
            }

            createNewTab(title, section, icon, value = null) {
                const url = this.safeUrl(value);
                if (!url) return;
                const existing = this.tabs.find(tab => tab.url === url);
                if (existing) {
                    this.handleTabClick(existing.id);
                    return;
                }
                if (this.tabs.length >= this.maxTabs) {
                    this.showNotification(`Puedes abrir hasta ${this.maxTabs} pestañas. Cierra una para abrir otra.`);
                    return;
                }
                const tab = { id: this.tabId(), title, section, icon, url };
                this.tabs.push(tab);
                this.handleTabClick(tab.id);
            }

            tabId() {
                return 'tab_' + Date.now() + '_' + Math.random().toString(36).slice(2);
            }

            activateTab(tabId) {
                if (!this.tabs.some(tab => tab.id === tabId)) return;
                this.activeTabId = tabId;
                this.saveTabs();
                this.render();
            }

            handleTabClick(tabId) {
                const tab = this.tabs.find(item => item.id === tabId);
                if (!tab) return;
                this.activateTab(tab.id);
                this.navigateToUrl(tab.url);
            }

            closeTab(tabId) {
                const index = this.tabs.findIndex(tab => tab.id === tabId);
                if (index < 0) return;
                this.tabs.splice(index, 1);
                if (this.activeTabId === tabId) {
                    const next = this.tabs[Math.min(index, this.tabs.length - 1)];
                    if (next) {
                        this.handleTabClick(next.id);
                        return;
                    }
                    this.activeTabId = null;
                    this.navigateToUrl(this.home);
                }
                this.saveTabs();
                this.render();
            }

            closeAllTabs() {
                if (!this.tabs.length || !confirm('¿Quieres cerrar todas las pestañas del ERP?')) return;
                this.tabs = [];
                this.activeTabId = null;
                this.saveTabs();
                this.render();
                this.navigateToUrl(this.home);
            }

            render() {
                if (!this.container) return;
                const position = this.container.scrollLeft;
                this.container.replaceChildren();
                let activeItem;
                for (const tab of this.tabs) {
                    const active = tab.id === this.activeTabId;
                    const item = document.createElement('div');
                    item.className = 'tab-item group relative inline-flex items-center px-3 py-1 mr-2 text-sm cursor-pointer transition-colors duration-150 '
                        + (active ? 'text-gray-900 font-medium' : 'text-white hover:text-gray-200');
                    item.addEventListener('contextmenu', event => this.showTabContextMenu(event, tab.id));

                    const open = document.createElement('button');
                    open.type = 'button';
                    open.className = 'tab-open';
                    if (active) open.setAttribute('aria-current', 'page');
                    open.title = tab.title;
                    open.addEventListener('click', () => this.handleTabClick(tab.id));

                    const icon = document.createElement('i');
                    icon.className = 'fas ' + (/^fa-[a-z0-9-]+$/.test(tab.icon) ? tab.icon : 'fa-file')
                        + (active ? ' mr-2 text-gray-900' : ' mr-2 text-white');
                    icon.setAttribute('aria-hidden', 'true');
                    const label = document.createElement('span');
                    label.className = 'max-w-xs truncate';
                    label.textContent = tab.title;
                    open.append(icon, label);

                    const close = document.createElement('button');
                    close.type = 'button';
                    close.className = 'close-tab ml-2 p-1 rounded-full hover:bg-white hover:bg-opacity-20 transition-colors opacity-0 group-hover:opacity-100';
                    close.setAttribute('aria-label', `Cerrar ${tab.title}`);
                    close.title = 'Cerrar pestaña';
                    const closeIcon = document.createElement('i');
                    closeIcon.className = 'fas fa-times text-xs ' + (active ? 'text-gray-600' : 'text-white');
                    closeIcon.setAttribute('aria-hidden', 'true');
                    close.append(closeIcon);
                    close.addEventListener('click', () => this.closeTab(tab.id));
                    item.append(open, close);
                    this.container.append(item);
                    if (active) activeItem = item;
                }

                if (!this.tabs.length) {
                    const empty = document.createElement('span');
                    empty.className = 'text-white text-sm px-3';
                    empty.textContent = 'No hay pestañas abiertas';
                    this.container.append(empty);
                }
                this.updateScrollControls();
                this.container.scrollLeft = position;
                if (activeItem) {
                    const left = activeItem.offsetLeft;
                    const right = left + activeItem.offsetWidth;
                    if (left < position) this.container.scrollLeft = left;
                    else if (right > position + this.container.clientWidth) this.container.scrollLeft = right - this.container.clientWidth;
                }
                this.updateScrollControls();
            }

            showTabContextMenu(event, tabId) {
                event.preventDefault();
                this.closeContextMenu?.();
                const tab = this.tabs.find(item => item.id === tabId);
                if (!tab) return;
                const menu = document.createElement('div');
                menu.className = 'tab-context-menu fixed bg-white rounded-lg shadow-xl py-2 text-sm border border-gray-200';
                menu.style.zIndex = '2501';
                const title = document.createElement('div');
                title.className = 'px-4 py-2 font-semibold text-gray-700';
                title.textContent = tab.title;
                menu.append(title);

                const actions = [
                    ['Duplicar pestaña', () => this.duplicateTab(tabId)],
                    ['Cerrar otras pestañas', () => this.closeOtherTabs(tabId)],
                    ['Cerrar pestañas a la derecha', () => this.closeTabsToTheRight(tabId)],
                    ['Cerrar pestaña', () => this.closeTab(tabId)],
                    ['Cerrar todas las pestañas', () => this.closeAllTabs()],
                ];
                for (const [label, action] of actions) {
                    const button = document.createElement('button');
                    button.type = 'button';
                    button.className = 'block w-full text-left px-4 py-2 hover:bg-blue-50';
                    button.textContent = label;
                    button.addEventListener('click', () => { this.closeContextMenu(); action(); });
                    menu.append(button);
                }
                document.body.append(menu);
                menu.style.left = Math.max(0, Math.min(event.clientX, window.innerWidth - menu.offsetWidth)) + 'px';
                menu.style.top = Math.max(0, Math.min(event.clientY, window.innerHeight - menu.offsetHeight)) + 'px';
                const dismiss = outside => {
                    if (!menu.contains(outside.target)) this.closeContextMenu();
                };
                const escape = key => {
                    if (key.key === 'Escape') this.closeContextMenu();
                };
                this.closeContextMenu = () => {
                    menu.remove();
                    document.removeEventListener('pointerdown', dismiss);
                    document.removeEventListener('keydown', escape);
                };
                document.addEventListener('pointerdown', dismiss);
                document.addEventListener('keydown', escape);
            }

            duplicateTab(tabId) {
                const tab = this.tabs.find(item => item.id === tabId);
                if (!tab) return;
                if (this.tabs.length >= this.maxTabs) {
                    this.showNotification(`Límite de ${this.maxTabs} pestañas alcanzado.`);
                    return;
                }
                const copy = { ...tab, id: this.tabId(), title: tab.title + ' (copia)' };
                this.tabs.push(copy);
                this.handleTabClick(copy.id);
            }

            closeOtherTabs(tabId) {
                const tab = this.tabs.find(item => item.id === tabId);
                if (!tab) return;
                this.tabs = [tab];
                this.handleTabClick(tab.id);
            }

            closeTabsToTheRight(tabId) {
                const index = this.tabs.findIndex(tab => tab.id === tabId);
                if (index < 0) return;
                this.tabs = this.tabs.slice(0, index + 1);
                if (!this.tabs.some(tab => tab.id === this.activeTabId)) this.handleTabClick(tabId);
                else {
                    this.saveTabs();
                    this.render();
                }
            }

            showNotification(message) {
                const notice = document.createElement('div');
                notice.className = 'fixed top-20 right-4 bg-blue-600 text-white px-4 py-2 rounded-lg shadow-lg text-sm';
                notice.style.zIndex = '2501';
                notice.setAttribute('role', 'status');
                notice.textContent = message;
                document.body.append(notice);
                setTimeout(() => notice.remove(), 3000);
            }
        }

        function navigateTo(pageName, module, route, icon) { if(window.tabManager) window.tabManager.createNewTab(pageName, module, icon, route); closeSectionSidebar(); }
        function toggleSectionSidebar(section) { const sidebar=document.getElementById(`sidebar-${section}`); const mainContent=document.getElementById('mainContent'); const tabBar=document.querySelector('.tab-navigation-bar'); if(!sidebar) return; if(currentSection===section && sidebar.classList.contains('open')){ closeSectionSidebar(); return; } closeAllSectionSidebars(); sidebar.classList.add('open'); mainContent.classList.add('sidebar-open'); tabBar.classList.add('sidebar-open'); currentSection=section; if(window.innerWidth<=992) closeMobileMenu(); }
        function closeSectionSidebar() { document.querySelectorAll('.section-sidebar').forEach(s=>s.classList.remove('open')); document.getElementById('mainContent').classList.remove('sidebar-open'); document.querySelector('.tab-navigation-bar').classList.remove('sidebar-open'); currentSection=null; }
        function closeAllSectionSidebars() { document.querySelectorAll('.section-sidebar').forEach(s=>s.classList.remove('open')); }
        function toggleMobileMenu() { const sidebar=document.getElementById('mobileMenuSidebar'); const overlay=document.getElementById('mobileOverlay'); mobileMenuOpen=!mobileMenuOpen; if(mobileMenuOpen){ sidebar.classList.add('open'); overlay.classList.add('active'); document.body.style.overflow='hidden'; }else{ sidebar.classList.remove('open'); overlay.classList.remove('active'); document.body.style.overflow='auto'; } }
        function closeMobileMenu() { document.getElementById('mobileMenuSidebar').classList.remove('open'); document.getElementById('mobileOverlay').classList.remove('active'); document.body.style.overflow='auto'; mobileMenuOpen=false; }
        function toggleMobileSectionSidebar(section) { closeMobileMenu(); toggleSectionSidebar(section); }
        function toggleSubmenu(submenuId) { const submenu=document.getElementById(submenuId); const title=submenu?.previousElementSibling; if(submenu){ submenu.classList.toggle('expanded'); title?.classList.toggle('expanded'); } }
        function toggleQuickSidebar() { document.getElementById('quick-sidebar').classList.toggle('open'); if(window.innerWidth<=992) closeMobileMenu(); }
        function closeQuickSidebar() { document.getElementById('quick-sidebar').classList.remove('open'); }
        function toggleFavorite(title, module, icon, element) { const favorite={id:`${module}-${title}`.replace(/\s+/g,'-').toLowerCase(), title:title, module:module, icon:icon, path:`${module} > ${title}`, timestamp:new Date().toISOString()}; const existingIndex=quickAccess.findIndex(f=>f.id===favorite.id); if(existingIndex===-1){ quickAccess.push(favorite); element.classList.add('active'); showNotification(`⭐ "${title}" agregado a accesos rápidos`,'success'); }else{ quickAccess.splice(existingIndex,1); element.classList.remove('active'); showNotification(`❌ "${title}" eliminado de accesos rápidos`,'info'); } localStorage.setItem('quickAccess',JSON.stringify(quickAccess)); updateFavoritesUI(); updateFavoriteStars(); }
        function openFavorite(id) {
            const favorite = quickAccess.find(item => item.id === id);
            if (!favorite) return;
            if (favorite.title === 'Costo de personal') {
                document.querySelector('[data-payroll-cost-entry]')?.click();
                return;
            }
            navigateTo(favorite.title, favorite.module, '#', favorite.icon);
        }
        function updateFavoritesUI() { const favoritesList=document.getElementById('favorites-list'); const emptyFavorites=document.getElementById('empty-favorites'); const favoriteCount=document.getElementById('favorite-count'); const notificationDot=document.getElementById('notification-dot'); if(quickAccess.length===0){ if(favoritesList) favoritesList.style.display='none'; if(emptyFavorites) emptyFavorites.style.display='block'; if(favoriteCount) favoriteCount.style.display='none'; if(notificationDot) notificationDot.style.display='none'; return; } const sortedFavorites=[...quickAccess].sort((a,b)=>new Date(b.timestamp)-new Date(a.timestamp)); let html=''; sortedFavorites.forEach(fav=>{ html+=`<div class="favorite-item" onclick="openFavorite('${fav.id}')"><i class="fas ${fav.icon}"></i><div class="favorite-item-content"><div class="favorite-item-title">${fav.title}</div><div class="favorite-item-path">${fav.module}</div></div><div class="favorite-item-remove" onclick="event.stopPropagation(); removeFavorite('${fav.id}')"><i class="fas fa-times"></i></div></div>`; }); if(favoritesList){ favoritesList.innerHTML=html; favoritesList.style.display='block'; } if(emptyFavorites) emptyFavorites.style.display='none'; if(favoriteCount){ favoriteCount.textContent=quickAccess.length; favoriteCount.style.display='flex'; } if(notificationDot) notificationDot.style.display=quickAccess.length>0?'block':'none'; }
        function removeFavorite(favoriteId) { const index=quickAccess.findIndex(f=>f.id===favoriteId); if(index!==-1){ const removedTitle=quickAccess[index].title; quickAccess.splice(index,1); localStorage.setItem('quickAccess',JSON.stringify(quickAccess)); updateFavoritesUI(); updateFavoriteStars(); showNotification(`❌ "${removedTitle}" eliminado de accesos rápidos`,'info'); } }
        function updateFavoriteStars() { const stars=document.querySelectorAll('.favorite-star'); stars.forEach(star=>{ star.classList.remove('active'); const menuItem=star.closest('.sidebar-submenu-item'); if(menuItem){ const title=menuItem.querySelector('span:not(.favorite-star)')?.textContent?.trim()||''; const module=menuItem.closest('.section-sidebar')?.id?.replace('sidebar-','')||''; const favoriteId=`${module}-${title}`.replace(/\s+/g,'-').toLowerCase(); if(quickAccess.some(f=>f.id===favoriteId)) star.classList.add('active'); } }); }
        function showNotification(message, type='info') { const notification=document.createElement('div'); const bgColor=type==='success'?'bg-green-600':type==='error'?'bg-red-600':'bg-blue-600'; notification.className=`fixed top-20 right-4 ${bgColor} text-white px-4 py-2 rounded-lg shadow-lg z-[1100] text-sm flex items-center`; notification.innerHTML=`<i class="fas ${type==='success'?'fa-check-circle':'fa-info-circle'} mr-2"></i>${message}`; notification.style.animation='fadeIn 0.3s ease'; document.body.appendChild(notification); setTimeout(()=>{ notification.style.opacity='0'; setTimeout(()=>notification.remove(),300); },3000); }
        function confirmLogout() { const modal=document.getElementById('logout-confirm-modal'); if(modal){ modal.classList.remove('hidden'); modal.classList.add('flex'); }else{ if(confirm('¿Estás seguro de que deseas cerrar sesión?')) document.querySelector('form[action*="logout"]')?.submit(); } }

        function notifications() {
            return {
                isOpen: false, unreadCount: 0, filter: 'all', notifications: [],
                initNotifications() { this.notifications=[{id:1,title:'Bienvenido al sistema',message:'Has iniciado sesión correctamente',type:'info',priority:'low',read:false,timestamp:new Date().toISOString(),category:'Sistema'},{id:2,title:'Nuevo proyecto asignado',message:'Se te ha asignado el proyecto "Edificio Corporativo"',type:'success',priority:'high',read:false,timestamp:new Date(Date.now()-3600000).toISOString(),category:'Proyectos'}]; this.updateUnreadCount(); },
                toggleNotifications() { this.isOpen=!this.isOpen; },
                get filteredNotifications() { if(this.filter==='unread') return this.notifications.filter(n=>!n.read); if(this.filter==='important') return this.notifications.filter(n=>n.priority==='high'); return this.notifications; },
                markAsRead(id) { const notification=this.notifications.find(n=>n.id===id); if(notification){ notification.read=true; this.updateUnreadCount(); } },
                markAllAsRead() { this.notifications.forEach(n=>n.read=true); this.updateUnreadCount(); },
                clearAll() { this.notifications=[]; this.updateUnreadCount(); },
                updateUnreadCount() { this.unreadCount=this.notifications.filter(n=>!n.read).length; },
                getTypeIcon(type) { const icons={success:'fas fa-check-circle',error:'fas fa-exclamation-circle',warning:'fas fa-exclamation-triangle',info:'fas fa-info-circle'}; return icons[type]||'fas fa-bell'; },
                formatTime(timestamp) { const date=new Date(timestamp); const now=new Date(); const diff=Math.floor((now-date)/60000); if(diff<1) return 'Ahora'; if(diff<60) return `Hace ${diff} min`; if(diff<1440) return `Hace ${Math.floor(diff/60)} h`; return date.toLocaleDateString(); }
            };
        }

        function chatWidget() {
            return {
                isOpen: false, 
                users: [], 
                selectedUser: null, 
                messages: [], 
                newMessage: '', 
                unreadMessagesCount: 0, 
                pollingInterval: null,
                
                windowPreferenceEnabled: @json(!config('control_center.tenant_login')),
                chatWidth: 520,
                chatHeight: 650,
                chatResize: null,
                sizeLoaded: false,
                sizeChanged: false,
                sizeSaveError: false,
                sizeSaveTimer: null,
                savingSize: false,
                saveAgain: false,

                async loadChatSize() {
                    if (!this.windowPreferenceEnabled || this.sizeLoaded) return;
                    this.sizeLoaded = true;
                    try {
                        const response = await fetch('/chat/window', { headers: { Accept: 'application/json' } });
                        if (!response.ok) throw new Error('No se pudo cargar el tamaño');
                        const size = await response.json();
                        if (size && !this.sizeChanged) {
                            this.setChatSize(Number(size.width), Number(size.height));
                        }
                    } catch {
                        this.sizeLoaded = false;
                    }
                },

                setChatSize(width, height) {
                    this.chatWidth = Math.min(1200, Math.max(320, Math.round(width)));
                    this.chatHeight = Math.min(1000, Math.max(340, Math.round(height)));
                },

                startChatResize(event) {
                    if (!event.isPrimary || event.button !== 0) return;
                    const rect = this.$refs.chatPanel.getBoundingClientRect();
                    this.chatResize = { x: event.clientX, y: event.clientY, width: rect.width, height: rect.height, moved: false };
                    event.currentTarget.setPointerCapture(event.pointerId);
                },

                moveChatResize(event) {
                    if (!this.chatResize) return;
                    const { x, y, width, height } = this.chatResize;
                    if (x === event.clientX && y === event.clientY && !this.chatResize.moved) return;
                    this.chatResize.moved = true;
                    this.sizeChanged = true;
                    this.setChatSize(width + x - event.clientX, height + event.clientY - y);
                },

                finishChatResize() {
                    const moved = this.chatResize?.moved;
                    this.chatResize = null;
                    if (moved) this.scheduleChatSizeSave();
                },

                adjustChatSize(width, height) {
                    this.sizeChanged = true;
                    this.setChatSize(this.chatWidth + width, this.chatHeight + height);
                    this.scheduleChatSizeSave();
                },

                scheduleChatSizeSave() {
                    clearTimeout(this.sizeSaveTimer);
                    this.sizeSaveTimer = setTimeout(() => this.saveChatSize(), 250);
                },

                async saveChatSize() {
                    if (this.savingSize) {
                        this.saveAgain = true;
                        return;
                    }
                    this.savingSize = true;
                    this.sizeSaveError = false;
                    try {
                        const response = await fetch('/chat/window', {
                            method: 'PUT',
                            headers: {
                                Accept: 'application/json',
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                            },
                            body: JSON.stringify({ width: this.chatWidth, height: this.chatHeight }),
                        });
                        if (!response.ok) throw new Error('No se pudo guardar el tamaño');
                    } catch {
                        this.sizeSaveError = true;
                    } finally {
                        this.savingSize = false;
                        if (this.saveAgain) {
                            this.saveAgain = false;
                            this.saveChatSize();
                        }
                    }
                },

                mode: 'people',
                assistantAvailable: @json(!config('control_center.tenant_login')),
                assistantStatus: null,
                lastChatPoll: 0,
                attachment: null,
                contactSearch: '',
                oldestId: null,
                newestId: null,
                hasOlder: false,
                loadedMessages: false,
                loadingMessages: false,
                messageError: false,
                failedMode: 'initial',
                messageRequest: null,
                isSending: false,

                get filteredUsers() {
                    const search = this.contactSearch.trim().toLocaleLowerCase();
                    return this.users.filter(user => !user.assistant && (
                        !search || [user.name, user.email].some(value => (value || '').toLocaleLowerCase().includes(search))
                    ));
                },

                initChat() {
                    this.updateGlobalUnreadCount();
                    let attempts = 0;
                    const waitForEcho = setInterval(() => {
                        if (window.Echo) {
                            clearInterval(waitForEcho);
                            window.Echo.private(`user.${window.userId}`).listen('.MessageSent', event => {
                                if (Number(event.recipient_id) !== Number(window.userId)) return;
                                if (this.isOpen && Number(this.selectedUser?.id) === Number(event.user_id)) {
                                    this.refreshMessages();
                                } else {
                                    this.updateGlobalUnreadCount();
                                }
                            });
                        } else if (++attempts >= 20) {
                            clearInterval(waitForEcho);
                        }
                    }, 500);

                    this.pollingInterval = setInterval(() => {
                        if (document.hidden || this.isSending) return;
                        const pending = this.isOpen && this.mode === 'assistant' && this.assistantStatus === 'pending';
                        if (!pending && Date.now() - this.lastChatPoll < 10000) return;
                        this.lastChatPoll = Date.now();
                        if (this.isOpen && this.selectedUser) this.refreshMessages();
                        else if (this.isOpen) this.fetchUsers();
                        else this.updateGlobalUnreadCount();
                    }, 3000);
                },

                /**
                 * Enviar notificación push nativa
                 */
                sendPushNotification(title, body) {
                    // 1. Notificación nativa del navegador
                    if ('Notification' in window && Notification.permission === 'granted') {
                        const notification = new Notification(title, {
                            body: body,
                            icon: '/images/icons/icon-192x192.png',
                            badge: '/images/icons/icon-72x72.png',
                            vibrate: [200, 100, 200],
                            requireInteraction: true,
                            tag: 'chat_' + Date.now(),
                            data: {
                                url: '/dashboard',
                                type: 'chat'
                            }
                        });
                        
                        notification.onclick = function() {
                            window.focus();
                            if (this.data.url) {
                                window.location.href = this.data.url;
                            }
                            this.close();
                        };
                        
                        // Cerrar automáticamente después de 15 segundos
                        setTimeout(() => {
                            if (notification) notification.close();
                        }, 15000);
                    }
                    
                    // 2. Mostrar toast en la interfaz
                    this.showToast(title, body, 'chat');
                    
                    // 3. Incrementar contador
                    this.unreadMessagesCount++;
                    
                    // 4. Reproducir sonido (opcional)
                    try {
                        const audio = new Audio('/sounds/notification.mp3');
                        audio.play().catch(() => {});
                    } catch(e) {}
                },
                
                /**
                 * Manejar notificación push del servidor
                 */
                handlePushNotification(data) {
                    const title = data.notification?.title || data.title || '🔔 Nueva notificación';
                    const message = data.notification?.message || data.message || 'Tienes una nueva notificación';
                    const type = data.notification?.type || data.type || 'info';
                    const url = data.notification?.url || data.url || '/dashboard';
                    const fromUser = data.notification?.from_user || data.from_user || 'Sistema';
                    
                    // Mostrar notificación nativa
                    if ('Notification' in window && Notification.permission === 'granted') {
                        const notification = new Notification(title, {
                            body: message + (fromUser ? `\nDe: ${fromUser}` : ''),
                            icon: '/images/icons/icon-192x192.png',
                            badge: '/images/icons/icon-72x72.png',
                            vibrate: [200, 100, 200],
                            requireInteraction: true,
                            tag: 'push_' + Date.now(),
                            data: {
                                url: url,
                                type: type
                            }
                        });
                        
                        notification.onclick = function() {
                            window.focus();
                            if (this.data.url) {
                                window.location.href = this.data.url;
                            }
                            this.close();
                        };
                        
                        setTimeout(() => {
                            if (notification) notification.close();
                        }, 15000);
                    }
                    
                    // Mostrar toast
                    this.showToast(title, message, type);
                    
                    // Incrementar contador
                    this.unreadMessagesCount++;
                },
                
                /**
                 * Mostrar toast en la interfaz
                 */
                showToast(title, message, type = 'info') {
                    const colors = {
                        info: 'bg-blue-600',
                        success: 'bg-green-600',
                        warning: 'bg-yellow-600',
                        danger: 'bg-red-600',
                        chat: 'bg-purple-600',
                        demo: 'bg-indigo-600'
                    };
                    
                    const icons = {
                        info: 'fa-info-circle',
                        success: 'fa-check-circle',
                        warning: 'fa-exclamation-triangle',
                        danger: 'fa-times-circle',
                        chat: 'fa-comment-dots',
                        demo: 'fa-bell'
                    };
                    
                    const bgColor = colors[type] || colors.info;
                    const icon = icons[type] || icons.info;
                    
                    // Remover toasts anteriores
                    document.querySelectorAll('.custom-toast').forEach(el => el.remove());
                    
                    const toast = document.createElement('div');
                    toast.className = `custom-toast fixed top-20 right-4 ${bgColor} text-white px-4 py-3 rounded-lg shadow-lg z-[99999] max-w-sm animate-slide-in`;
                    toast.innerHTML = `
                        <div class="flex items-start gap-3">
                            <i class="fas ${icon} mt-1 text-xl"></i>
                            <div class="flex-1">
                                <div class="font-bold text-sm"></div>
                                <div class="text-xs opacity-90 mt-1"></div>
                            </div>
                            <button onclick="this.parentElement.parentElement.remove()" class="opacity-50 hover:opacity-100">
                                <i class="fas fa-times text-xs"></i>
                            </button>
                        </div>
                    `;
                    
                    toast.querySelector('.font-bold').textContent = title;
                    toast.querySelector('.opacity-90').textContent = message;
                    document.body.appendChild(toast);
                    
                    // Auto-cerrar después de 8 segundos
                    setTimeout(() => {
                        if (toast.parentNode) {
                            toast.style.opacity = '0';
                            toast.style.transform = 'translateX(100px)';
                            toast.style.transition = 'all 0.3s ease';
                            setTimeout(() => {
                                if (toast.parentNode) toast.remove();
                            }, 300);
                        }
                    }, 8000);
                },
                
                updateGlobalUnreadCount() {
                    fetch('/chat/unread-count', {
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    })
                    .then(response => response.json())
                    .then(data => {
                        this.unreadMessagesCount = data.total_unread || 0;
                    })
                    .catch(error => console.error('Error fetching unread count:', error));
                },
                
                fetchUsers() { 
                    return fetch('/chat/users', {
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    })
                    .then(response => {
                        if(!response.ok) throw new Error(`HTTP error! status: ${response.status}`); 
                        return response.json();
                    })
                    .then(data => { 
                        let usersArray = Array.isArray(data) ? data : (data.users || data.data || []); 
                        this.users = usersArray.map(user => ({
                            id: user.id,
                            name: user.name,
                            email: user.email,
                            assistant: user.is_assistant,
                            unread: user.unread_count || 0
                        }));
                        
                        const totalUnread = this.users.reduce((sum, user) => sum + (user.unread || 0), 0);
                        this.unreadMessagesCount = totalUnread;
                    })
                    .catch(error => { 
                        console.error('Error fetching users:', error); 
                        return false;
                    }); 
                },
                
                toggleChat() { 
                    this.isOpen = !this.isOpen;
                    if (this.isOpen) this.loadChatSize();
                    if (this.isOpen && this.selectedUser) this.refreshMessages();
                    else if (this.isOpen) this.fetchUsers();
                },
                
                closeChat() { 
                    this.isOpen = false; 
                },
                
                openPeople() {
                    this.mode = 'people';
                    this.backToList();
                    this.fetchUsers();
                },

                async openAssistant() {
                    if (this.mode === 'assistant' && this.selectedUser) return;
                    this.mode = 'assistant';
                    this.backToList();
                    if (!this.assistantAvailable) return;
                    if (!this.users.some(user => user.assistant)) await this.fetchUsers();
                    if (this.mode !== 'assistant') return;
                    const assistant = this.users.find(user => user.assistant);
                    if (assistant) this.selectUser(assistant);
                    else this.assistantAvailable = false;
                },

                chooseAttachment(event) {
                    const file = event.target.files[0];
                    if (!file) return;
                    if (file.size > 2 * 1024 * 1024) {
                        this.clearAttachment();
                        this.showTemporaryError('El archivo supera los 2 MB.');
                        return;
                    }
                    this.attachment = file;
                },

                clearAttachment() {
                    this.attachment = null;
                    if (this.$refs.attachment) this.$refs.attachment.value = '';
                },

                selectUser(user) {
                    this.backToList();
                    this.selectedUser = user;
                    this.loadConversation(user.id);
                },

                backToList() {
                    this.messageRequest?.abort();
                    this.messageRequest = null;
                    this.selectedUser = null;
                    this.messages = [];
                    this.newMessage = '';
                    this.assistantStatus = null;
                    this.clearAttachment();
                    this.oldestId = null;
                    this.newestId = null;
                    this.hasOlder = false;
                    this.loadedMessages = false;
                    this.loadingMessages = false;
                    this.messageError = false;
                },

                closeConversation() {
                    this.backToList();
                },

                refreshMessages() {
                    if (this.selectedUser && (!this.messageError || (this.mode === 'assistant' && this.assistantStatus === 'pending'))) {
                        this.loadConversation(this.selectedUser.id, this.newestId ? 'newer' : 'initial');
                    }
                },

                async loadConversation(userId, mode = 'initial') {
                    if (this.loadingMessages || Number(this.selectedUser?.id) !== Number(userId)) return;
                    const search = new URLSearchParams();
                    if (mode === 'older' && this.oldestId) search.set('before', this.oldestId);
                    if (mode === 'newer' && this.newestId) search.set('after', this.newestId);
                    const request = new AbortController();
                    this.messageRequest = request;
                    this.loadingMessages = true;
                    this.messageError = false;
                    try {
                        const response = await fetch(`/chat/messages/${userId}?${search}`, {
                            headers: { Accept: 'application/json' },
                            signal: request.signal,
                        });
                        if (!response.ok) throw new Error('No se pudo cargar la conversación');
                        const data = await response.json();
                        if (this.messageRequest !== request) return;
                        const container = this.$refs.messagesContainer;
                        const previousHeight = container?.scrollHeight ?? 0;
                        const previousTop = container?.scrollTop ?? 0;
                        const atBottom = !container || previousHeight - previousTop - container.clientHeight < 80;
                        if (mode !== 'older') this.assistantStatus = data.assistant_status;
                        const combined = new Map(this.messages.map(message => [Number(message.id) || message.id, message]));
                        for (const message of data.messages) {
                            combined.set(Number(message.id), {
                                ...message,
                                text: message.message,
                                isOwn: Number(message.user_id) === Number(window.userId),
                            });
                        }
                        this.messages = [...combined.values()].sort((a, b) =>
                            (Number(a.id) || Infinity) - (Number(b.id) || Infinity));
                        if (mode !== 'newer') {
                            this.oldestId = data.oldest_id || this.oldestId;
                            this.hasOlder = data.has_more;
                        }
                        if (mode !== 'older') {
                            this.newestId = data.newest_id || this.newestId;
                            if (data.messages.some(message => !message.is_read && Number(message.recipient_id) === Number(window.userId))) {
                                this.markMessagesAsRead(userId, this.newestId);
                            }
                        }
                        this.loadedMessages = true;
                        this.$nextTick(() => {
                            if (!container || Number(this.selectedUser?.id) !== Number(userId)) return;
                            if (mode === 'older') container.scrollTop = previousTop + container.scrollHeight - previousHeight;
                            else if (atBottom || mode === 'initial') container.scrollTop = container.scrollHeight;
                        });
                    } catch (error) {
                        if (error.name !== 'AbortError' && this.messageRequest === request) {
                            this.messageError = true;
                            this.failedMode = mode;
                        }
                    } finally {
                        if (this.messageRequest === request) {
                            this.messageRequest = null;
                            this.loadingMessages = false;
                        }
                    }
                },

                async sendMessage() {
                    const text = this.newMessage.trim();
                    const file = this.attachment;
                    if (this.isSending || (!text && !file) || !this.selectedUser) return;
                    const recipient = Number(this.selectedUser.id);
                    const data = new FormData();
                    data.set('recipient_id', recipient);
                    data.set('message', text);
                    if (file) data.set('attachment', file);
                    this.isSending = true;
                    try {
                        const response = await fetch('/chat/send', {
                            method: 'POST',
                            headers: {
                                Accept: 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                            },
                            body: data,
                        });
                        const result = await response.json();
                        if (!response.ok || !result.success) {
                            throw new Error(Object.values(result.errors || {}).flat()[0] || result.message || 'No se pudo enviar el mensaje.');
                        }
                        if (Number(this.selectedUser?.id) !== recipient) return;
                        if (this.newMessage.trim() === text) this.newMessage = '';
                        if (this.attachment === file) this.clearAttachment();
                        if (result.assistant_status) this.assistantStatus = result.assistant_status;
                        if (!this.messages.some(message => Number(message.id) === Number(result.id))) {
                            this.messages.push({ ...result, text: result.message, isOwn: true });
                        }
                        this.$nextTick(() => {
                            const container = this.$refs.messagesContainer;
                            if (container) container.scrollTop = container.scrollHeight;
                        });
                    } catch (error) {
                        this.showTemporaryError(error.message);
                    } finally {
                        this.isSending = false;
                    }
                },

                showTemporaryError(message) {
                    const errorDiv = document.createElement('div');
                    errorDiv.className = 'fixed bottom-20 right-4 bg-red-500 text-white px-4 py-2 rounded-lg shadow-lg z-[9999] text-sm';
                    errorDiv.textContent = message;
                    document.body.appendChild(errorDiv);
                    setTimeout(() => errorDiv.remove(), 4000);
                },
                
                markMessagesAsRead(userId, through = this.newestId) {
    if (!through) return;
    fetch(`/chat/mark-read/${userId}?through=${through}`, {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
            'Accept': 'application/json'
        }
    })
    .then(response => {
        if (!response.ok) {
            // Si el servidor responde con error, lanzamos excepción para el catch
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        return response.json();
    })
    .then(data => {
        const userInList = this.users.find(u => u.id === userId);
        if (userInList) userInList.unread = 0;
        if (Number.isInteger(data.total_unread)) this.unreadMessagesCount = data.total_unread;
    })
    .catch(error => {
        console.error('Error marking messages as read:', error);
        // Opcional: si es 419, recargar la página para renovar el token
        if (error.message.includes('419')) {
            console.warn('Token CSRF expirado. Recargando página...');
            // window.location.reload(); // Descomenta si quieres forzar recarga
        }
    }); 
},
                
                formatTime(timestamp) { 
                    if(!timestamp) return ''; 
                    const date = new Date(timestamp); 
                    const now = new Date(); 
                    const diff = Math.floor((now - date) / 60000); 
                    if(diff < 1) return 'Ahora'; 
                    if(diff < 60) return `Hace ${diff} min`; 
                    if(diff < 1440) return `Hace ${Math.floor(diff / 60)} h`; 
                    return date.toLocaleDateString(); 
                }
            };
        }

        document.addEventListener('DOMContentLoaded', function() { 
            window.tabManager = new TabManager(); 
            updateFavoritesUI(); 
            updateFavoriteStars(); 
            window.addEventListener('resize', function() { 
                if(window.innerWidth > 992) closeMobileMenu(); 
            }); 
            window.addEventListener('keydown', function(e) { 
                if(e.key === 'Escape') { 
                    const modal = document.getElementById('logout-confirm-modal'); 
                    if(modal && modal.classList.contains('flex')) { 
                        modal.classList.add('hidden'); 
                        modal.classList.remove('flex'); 
                    } 
                    closeSectionSidebar(); 
                    closeQuickSidebar(); 
                    closeMobileMenu(); 
                } 
            }); 
        });

        // ============================================
        // FUNCIONES PARA MÓDULOS
        // ============================================

        function toggleModule(moduleId) {
            const button = event.target.closest('button');
            const originalHtml = button.innerHTML;
            
            button.disabled = true;
            button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Procesando...';
            
            fetch(`/modules/toggle/${moduleId}`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                    'Accept': 'application/json',
                    'Content-Type': 'application/json'
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showAlert('modulesAlert', 'success', data.message);
                    setTimeout(() => location.reload(), 1000);
                } else {
                    showAlert('modulesAlert', 'error', data.message);
                    button.disabled = false;
                    button.innerHTML = originalHtml;
                }
            })
            .catch(error => {
                showAlert('modulesAlert', 'error', 'Error al procesar la solicitud');
                button.disabled = false;
                button.innerHTML = originalHtml;
            });
        }

        function updateModuleOrder(moduleId, newOrder) {
            if (parseInt(newOrder) < 0) {
                showAlert('modulesAlert', 'error', 'El orden no puede ser negativo');
                return;
            }
            
            const input = event.target;
            const originalValue = input.value;
            input.disabled = true;
            
            fetch(`/modules/update-order/${moduleId}`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                    'Accept': 'application/json',
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({ order: parseInt(newOrder) })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showAlert('modulesAlert', 'success', data.message);
                    setTimeout(() => location.reload(), 1000);
                } else {
                    showAlert('modulesAlert', 'error', data.message);
                    input.value = originalValue;
                    input.disabled = false;
                }
            })
            .catch(error => {
                showAlert('modulesAlert', 'error', 'Error al actualizar el orden');
                input.value = originalValue;
                input.disabled = false;
            });
        }

        function moveModule(moduleId, direction) {
            const row = document.querySelector(`tr[data-id="${moduleId}"]`);
            if (!row) return;
            
            const buttons = row.querySelectorAll('button');
            buttons.forEach(btn => btn.disabled = true);
            
            fetch(`/modules/move/${moduleId}/${direction}`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                    'Accept': 'application/json'
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showAlert('modulesAlert', 'success', data.message);
                    setTimeout(() => location.reload(), 1000);
                } else {
                    showAlert('modulesAlert', 'error', data.message);
                    buttons.forEach(btn => btn.disabled = false);
                }
            })
            .catch(error => {
                showAlert('modulesAlert', 'error', 'Error al mover el módulo');
                buttons.forEach(btn => btn.disabled = false);
            });
        }

        function showAlert(containerId, type, message) {
            const container = document.getElementById(containerId);
            if (!container) return;

            const types = {
                success: { icon: 'fa-check-circle', color: '#155724', bg: '#d4edda', border: '#c3e6cb' },
                error: { icon: 'fa-exclamation-circle', color: '#721c24', bg: '#f8d7da', border: '#f5c6cb' },
                warning: { icon: 'fa-exclamation-triangle', color: '#856404', bg: '#fff3cd', border: '#ffeaa7' },
                info: { icon: 'fa-info-circle', color: '#0c5460', bg: '#d1ecf1', border: '#bee5eb' }
            };

            const t = types[type] || types.info;

            container.style.display = 'block';
            container.className = 'alert-custom ' + type;
            container.innerHTML = `<i class="fas ${t.icon}"></i> ${message}`;
            container.style.color = t.color;
            container.style.background = t.bg;
            container.style.borderColor = t.border;

            if (window.alertTimeout) {
                clearTimeout(window.alertTimeout);
            }
            window.alertTimeout = setTimeout(() => {
                container.style.display = 'none';
            }, 5000);
        }

        function updateAllModuleOrders() {
            const rows = document.querySelectorAll('#modulesTable tbody tr');
            const modules = [];
            
            rows.forEach((row, index) => {
                const id = row.dataset.id;
                const orderInput = row.querySelector('input[type="number"]');
                if (orderInput) {
                    orderInput.value = index;
                    modules.push({ id: id, order: index });
                }
            });
            
            fetch('{{ route("config.modules.order") }}', {
                method: 'PUT',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                    'Accept': 'application/json',
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({ modules: modules })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showAlert('modulesAlert', 'success', data.message);
                    setTimeout(() => location.reload(), 1000);
                } else {
                    showAlert('modulesAlert', 'error', data.message);
                }
            })
            .catch(error => {
                showAlert('modulesAlert', 'error', 'Error al actualizar el orden');
            });
        }
    </script>
    
    <!-- Modal de confirmación de cierre de sesión -->
    <div id="logout-confirm-modal" class="fixed inset-0 bg-black bg-opacity-50 z-[1100] hidden items-center justify-center p-4">
        <div class="bg-white rounded-lg shadow-xl w-full max-w-md overflow-hidden">
            <div class="p-5">
                <div class="flex items-center mb-4">
                    <div class="w-10 h-10 bg-red-100 rounded-full flex items-center justify-center mr-3">
                        <i class="fas fa-sign-out-alt text-red-600"></i>
                    </div>
                    <div>
                        <h3 class="font-bold text-gray-800">Cerrar Sesión</h3>
                        <p class="text-sm text-gray-600">¿Estás seguro de que deseas salir?</p>
                    </div>
                </div>
                <div class="mt-4 flex justify-end space-x-2">
                    <button onclick="document.getElementById('logout-confirm-modal').classList.add('hidden'); document.getElementById('logout-confirm-modal').classList.remove('flex');" class="px-4 py-2 text-sm border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50">Cancelar</button>
                    <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit" class="px-4 py-2 text-sm bg-red-600 text-white rounded-lg hover:bg-red-700">Sí, Cerrar Sesión</button></form>
                </div>
            </div>
        </div>
    </div>
    
    <!-- ===== SERVICE WORKER REGISTRATION ===== -->
    <script>
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', function() {
                navigator.serviceWorker.register('/service-worker.js')
                    .then(function(registration) {
                        console.log('✅ Service Worker registrado exitosamente:', registration.scope);
                    })
                    .catch(function(error) {
                        console.log('❌ Error al registrar Service Worker:', error);
                    });
            });
        }
        
        // Detectar si la app está instalada como PWA
        if (window.matchMedia('(display-mode: standalone)').matches) {
            console.log('📱 App ejecutándose en modo standalone (PWA)');
            document.body.classList.add('pwa-mode');
        }
        
        // Para iOS
        if (window.navigator.standalone === true) {
            console.log('📱 App ejecutándose en modo standalone en iOS');
            document.body.classList.add('pwa-mode');
        }

        // ============================================
// NOTIFICATION WIDGET CON PUSH INTEGRADO
// ============================================
function notificationWidget() {
    return {
        isOpen: false,
        unreadCount: 0,
        notifications: [],
        page: 1,
        hasMore: false,
        loading: false,
        pollingInterval: null,
        pushPermiso: ('Notification' in window && 'PushManager' in window) ? Notification.permission : 'no-soportado',

        initNotificationWidget() {
            window.addEventListener('notificaciones-cambiaron', () => this.loadNotifications());
            window.addEventListener('notificaciones-push', (e) => {
                this.pushPermiso = e.detail;
                if (e.detail === 'granted') this.showToast('Notificaciones activadas', 'Recibirás avisos en este navegador', 'success');
                if (e.detail === 'denied') this.showToast('Permiso bloqueado', 'Habilítalo desde la configuración del navegador (icono del candado)', 'warning');
            });
            console.log('🔔 Inicializando widget de notificaciones...');
            this.loadNotifications();
            this.setupRealtimeListeners();
            this.setupServiceWorkerMessages();
            
            // Polling cada 30 segundos (fallback)
            this.pollingInterval = setInterval(() => {
                this.loadNotifications();
            }, 30000);
        },

        // ===== CARGAR NOTIFICACIONES =====
        loadNotifications() {
            this.loading = true;
            fetch('/api/notifications/unread', {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    this.notifications = data.notifications || [];
                    this.unreadCount = data.unread || 0;
                    this.hasMore = this.notifications.length > 0;
                    console.log('✅ Notificaciones cargadas:', this.notifications.length);
                }
                this.loading = false;
            })
            .catch(error => {
                console.error('❌ Error cargando notificaciones:', error);
                this.loading = false;
            });
        },

        // ===== ALTERNAR PANEL =====
        toggleNotifications() {
            this.isOpen = !this.isOpen;
            if (this.isOpen) {
                this.loadNotifications();
            }
        },

        // ===== ESCUCHAR EVENTOS EN TIEMPO REAL =====
        setupRealtimeListeners() {
            if (window.Echo && window.userId) {
                try {
                    window.Echo.private(`user.${window.userId}`)
                        .listen('.PushNotificationEvent', (e) => {
                            console.log('🔔 Notificación en tiempo real:', e);
                            this.handleNewNotification(e.notification);
                        });
                    console.log('✅ Escuchando eventos en tiempo real');
                } catch (error) {
                    console.warn('⚠️ Error configurando Echo:', error);
                }
            } else {
                console.warn('⚠️ Echo no disponible o usuario no autenticado');
            }
        },

        // ===== ESCUCHAR MENSAJES DEL SERVICE WORKER =====
        setupServiceWorkerMessages() {
            if ('serviceWorker' in navigator) {
                navigator.serviceWorker.addEventListener('message', (event) => {
                    // El aviso ya llegó por tiempo real o llegará por el sondeo: solo refrescar la lista
                    if (event.data && ['PUSH_NOTIFICATION_RECEIVED', 'NOTIFICATION_RECEIVED'].includes(event.data.type)) {
                        this.loadNotifications();
                    }
                });
            }
        },

        // ===== MANEJAR NUEVA NOTIFICACIÓN =====
        handleNewNotification(notification) {
            // Verificar si ya existe
            const exists = this.notifications.some(n => n.id === notification.id);
            if (exists) return;
            
            // Agregar al inicio
            this.notifications.unshift({
                id: notification.id || Date.now(),
                title: notification.title || '🔔 Nueva notificación',
                message: notification.message || notification.body || '',
                type: notification.type || 'info',
                read: false,
                timestamp: notification.timestamp || new Date().toISOString(),
                url: notification.url || notification.data?.url || null,
                modulo_nombre: notification.modulo_nombre || null,
                data: notification.data || notification
            });
            
            this.unreadCount++;
            
            // Mostrar toast en la interfaz
            this.showToast(
                notification.title || '🔔 Nueva notificación',
                notification.message || notification.body || '',
                notification.type || 'info'
            );
            
            // Reproducir sonido si existe
            this.playNotificationSound();
        },

        // ===== MOSTRAR TOAST =====
        showToast(title, message, type = 'info') {
            const colors = {
                info: 'bg-blue-600',
                success: 'bg-green-600',
                warning: 'bg-yellow-600',
                danger: 'bg-red-600',
                chat: 'bg-purple-600'
            };
            
            const icons = {
                info: 'fa-info-circle',
                success: 'fa-check-circle',
                warning: 'fa-exclamation-triangle',
                danger: 'fa-times-circle',
                chat: 'fa-comment-dots'
            };
            
            // Remover toasts anteriores
            document.querySelectorAll('.custom-toast').forEach(el => el.remove());
            
            const esc = (t) => String(t ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);
            title = esc(title); message = esc(message);
            const toast = document.createElement('div');
            const bgColor = colors[type] || colors.info;
            const icon = icons[type] || icons.info;
            
            toast.className = `custom-toast fixed top-20 right-4 ${bgColor} text-white px-4 py-3 rounded-lg shadow-lg z-[99999] max-w-sm animate-slide-in`;
            toast.innerHTML = `
                <div class="flex items-start gap-3">
                    <i class="fas ${icon} mt-1 text-xl"></i>
                    <div class="flex-1">
                        <div class="font-bold text-sm">${title}</div>
                        <div class="text-xs opacity-90 mt-1">${message}</div>
                    </div>
                    <button onclick="this.parentElement.parentElement.remove()" class="opacity-50 hover:opacity-100">
                        <i class="fas fa-times text-xs"></i>
                    </button>
                </div>
            `;
            
            document.body.appendChild(toast);
            
            // Auto-cerrar después de 6 segundos
            setTimeout(() => {
                if (toast.parentNode) {
                    toast.style.opacity = '0';
                    toast.style.transform = 'translateX(100px)';
                    toast.style.transition = 'all 0.3s ease';
                    setTimeout(() => {
                        if (toast.parentNode) toast.remove();
                    }, 300);
                }
            }, 6000);
        },

        // ===== REPRODUCIR SONIDO =====
        playNotificationSound() {
            try {
                const audio = new Audio('/sounds/notification.mp3');
                audio.volume = 0.5;
                audio.play().catch(() => {});
            } catch (e) {
                // Silencioso si no hay sonido
            }
        },

        // ===== 🔥 ENVIAR NOTIFICACIÓN DE PRUEBA 🔥 =====
        testNotification() {
            console.log('🔔 Enviando notificación de prueba...');
            
            // Mostrar loading en el botón
            const btn = document.querySelector('[title="Enviar notificación de prueba"]');
            if (btn) {
                btn.innerHTML = '<i class="fas fa-spinner fa-spin text-white"></i>';
                btn.disabled = true;
            }
            
            fetch('/notification/demo', {
                method: 'GET',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(response => response.json())
            .then(data => {
                console.log('✅ Notificación de prueba enviada:', data);
                
                if (data.success) {
                    // Mostrar toast de éxito
                    this.showToast('✅ Notificación enviada', 'La notificación de prueba se envió correctamente', 'success');
                    
                    // Recargar notificaciones después de 1 segundo
                    setTimeout(() => {
                        this.loadNotifications();
                    }, 1000);
                } else {
                    this.showToast('❌ Error', data.message || 'Error al enviar notificación', 'danger');
                }
                
                // Restaurar botón
                if (btn) {
                    btn.innerHTML = '<i class="fas fa-bell text-white"></i>';
                    btn.disabled = false;
                }
            })
            .catch(error => {
                console.error('❌ Error:', error);
                this.showToast('❌ Error', 'Error al enviar la notificación de prueba', 'danger');
                
                if (btn) {
                    btn.innerHTML = '<i class="fas fa-bell text-white"></i>';
                    btn.disabled = false;
                }
            });
        },

        // ===== MARCAR COMO LEÍDA =====
        markAsRead(id) {
            fetch(`/api/notifications/${id}/read`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': window.csrfToken || document.querySelector('meta[name="csrf-token"]').content,
                    'Accept': 'application/json'
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const notification = this.notifications.find(n => n.id === id);
                    if (notification) {
                        notification.read = true;
                        this.unreadCount = Math.max(0, this.unreadCount - 1);
                    }
                }
            })
            .catch(error => console.error('Error marcando como leída:', error));
        },

        // ===== MARCAR TODAS COMO LEÍDAS =====
        markAllAsRead() {
            if (this.unreadCount === 0) return;
            
            fetch('/api/notifications/mark-all-read', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': window.csrfToken || document.querySelector('meta[name="csrf-token"]').content,
                    'Accept': 'application/json'
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    this.notifications.forEach(n => n.read = true);
                    this.unreadCount = 0;
                    this.showToast('✅ Todas leídas', 'Has marcado todas las notificaciones como leídas', 'success');
                }
            })
            .catch(error => console.error('Error marcando todas como leídas:', error));
        },

        // ===== ELIMINAR TODAS =====
        clearAll() {
            if (this.notifications.length === 0) return;
            
            if (!confirm('¿Eliminar todas las notificaciones?')) return;
            
            fetch('/api/notifications/clear-all', {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': window.csrfToken || document.querySelector('meta[name="csrf-token"]').content,
                    'Accept': 'application/json'
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    this.notifications = [];
                    this.unreadCount = 0;
                    this.showToast('🗑️ Limpiado', 'Todas las notificaciones han sido eliminadas', 'warning');
                }
            })
            .catch(error => console.error('Error limpiando notificaciones:', error));
        },

        // ===== MANEJAR CLICK EN NOTIFICACIÓN =====
        handleNotificationClick(notification) {
            if (!notification.read) {
                this.markAsRead(notification.id);
            }
            
            const url = notification.url || notification.data?.url;
            if (url) {
                this.isOpen = false;
                window.location.href = url;
            }
        },

        activarPush() {
            requestNotificationPermission();
        },

        // ===== CARGAR MÁS =====
        loadMore() {
            this.page++;
            this.loadNotifications();
        },

        // ===== OBTENER ÍCONO POR TIPO =====
        getTypeIcon(type) {
            const icons = {
                success: 'fas fa-check-circle text-green-500',
                error: 'fas fa-exclamation-circle text-red-500',
                warning: 'fas fa-exclamation-triangle text-yellow-500',
                danger: 'fas fa-times-circle text-red-500',
                info: 'fas fa-info-circle text-blue-500',
                chat: 'fas fa-comment-dots text-purple-500',
                demo: 'fas fa-bell text-indigo-500'
            };
            return icons[type] || icons.info;
        },

        // ===== FORMATEAR TIEMPO =====
        formatTime(timestamp) {
            if (!timestamp) return '';
            const date = new Date(timestamp);
            const now = new Date();
            const diff = Math.floor((now - date) / 60000);
            
            if (diff < 1) return 'Ahora';
            if (diff < 60) return `Hace ${diff} min`;
            if (diff < 1440) return `Hace ${Math.floor(diff / 60)} h`;
            if (diff < 43200) return `Hace ${Math.floor(diff / 1440)} d`;
            return date.toLocaleDateString();
        }
    };
}

// ============================================
// SERVICE WORKER REGISTRATION
// ============================================
function registerServiceWorker() {
    if (!('serviceWorker' in navigator)) {
        console.log('❌ Service Workers no soportados');
        return;
    }

    navigator.serviceWorker.register('/service-worker.js', { scope: '/' })
        .then(registration => {
            console.log('✅ Service Worker registrado:', registration.scope);
            
            // Si ya tenemos permiso, suscribirnos a push
            if ('Notification' in window && Notification.permission === 'granted') {
                subscribeToPush(registration);
            }
        })
        .catch(error => {
            console.log('❌ Error registrando Service Worker:', error);
        });
}

// ============================================
// SUSCRIBIRSE A PUSH NOTIFICATIONS
// ============================================
function subscribeToPush(registration) {
    if (!('PushManager' in window)) {
        console.log('❌ Push Manager no soportado');
        return;
    }

    // Verificar que tenemos la clave VAPID
    const vapidKey = window.vapidPublicKey || '{{ env('VAPID_PUBLIC_KEY') }}';
    if (!vapidKey) {
        console.warn('⚠️ Clave VAPID no configurada');
        return;
    }

    const applicationServerKey = urlBase64ToUint8Array(vapidKey);
    if (!applicationServerKey || applicationServerKey.length === 0) {
        console.warn('⚠️ Clave VAPID inválida');
        return;
    }

    registration.pushManager.getSubscription()
        .then(subscription => {
            if (subscription) {
                console.log('✅ Ya suscrito a push');
                return subscription;
            }

            // Crear nueva suscripción
            return registration.pushManager.subscribe({
                userVisibleOnly: true,
                applicationServerKey: applicationServerKey
            });
        })
        .then(subscription => {
            // Enviar suscripción al servidor
            return fetch('/api/push/subscribe', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': window.csrfToken || document.querySelector('meta[name="csrf-token"]').content,
                    'Accept': 'application/json'
                },
                body: JSON.stringify(subscription.toJSON())
            });
        })
        .then(response => {
            if (response.ok) {
                console.log('✅ Suscripción push guardada en el servidor');
            } else {
                console.error('❌ Error guardando suscripción:', response.status);
            }
        })
        .catch(error => {
            console.error('❌ Error en suscripción push:', error);
        });
}

// ============================================
// UTILIDAD: Convertir VAPID Key
// ============================================
function urlBase64ToUint8Array(base64String) {
    if (!base64String) return new Uint8Array(0);
    
    try {
        const padding = '='.repeat((4 - base64String.length % 4) % 4);
        const base64 = (base64String + padding)
            .replace(/\-/g, '+')
            .replace(/_/g, '/');
        const rawData = window.atob(base64);
        const outputArray = new Uint8Array(rawData.length);
        for (let i = 0; i < rawData.length; ++i) {
            outputArray[i] = rawData.charCodeAt(i);
        }
        return outputArray;
    } catch (e) {
        console.error('❌ Error decodificando VAPID key:', e);
        return new Uint8Array(0);
    }
}

// ============================================
// SOLICITAR PERMISO DE NOTIFICACIONES
// ============================================
function requestNotificationPermission() {
    if (!('Notification' in window)) {
        alert('Este navegador no soporta notificaciones');
        return;
    }

    Notification.requestPermission()
        .then(permission => {
            console.log('📱 Permiso de notificaciones:', permission);
            
            if (permission === 'granted') {
                // Remover banner si existe
                document.querySelectorAll('.notification-permission-banner').forEach(el => el.remove());
                
                // Suscribirse a push
                navigator.serviceWorker.ready.then(registration => {
                    subscribeToPush(registration);
                });
                
            }
            window.dispatchEvent(new CustomEvent('notificaciones-push', { detail: permission }));
        })
        .catch(error => {
            console.error('❌ Error solicitando permiso:', error);
        });
}

// ============================================
// BANNER PARA SOLICITAR PERMISO
// ============================================
function showPermissionBanner() {
    // No mostrar si ya está concedido o denegado
    if (!('Notification' in window)) return;
    if (Notification.permission !== 'default') return;
    
    // Remover banners existentes
    document.querySelectorAll('.notification-permission-banner').forEach(el => el.remove());

    const banner = document.createElement('div');
    banner.className = 'notification-permission-banner';
    banner.innerHTML = `
        <button class="close-btn" onclick="this.parentElement.remove()">✕</button>
        <div class="flex items-center gap-3">
            <i class="fas fa-bell text-2xl"></i>
            <div class="flex-1">
                <strong>🔔 Activa las notificaciones</strong>
                <p class="text-xs opacity-80 mt-1">Recibe alertas en tiempo real</p>
            </div>
            <button onclick="requestNotificationPermission()" 
                    class="px-4 py-2 bg-white text-blue-700 rounded-lg text-sm font-semibold hover:bg-blue-50 transition">
                Activar
            </button>
        </div>
    `;
    document.body.appendChild(banner);
}

// ============================================
// INICIALIZAR AL CARGAR LA PÁGINA
// ============================================
document.addEventListener('DOMContentLoaded', function() {
    console.log('🚀 Inicializando sistema de notificaciones...');
    
    // 1. Registrar Service Worker
    registerServiceWorker();
    
    // 2. Mostrar banner de permisos si es necesario
    // (El banner ya no aparece solo: el permiso se pide desde la campana o Preferencias)
    
    // 3. Inicializar resto del sistema (Tab Manager, Favoritos, etc.)
    if (window.tabManager) {
        window.tabManager = new TabManager();
    }
    
    if (typeof updateFavoritesUI === 'function') {
        updateFavoritesUI();
        updateFavoriteStars();
    }
    
    // 4. Cerrar menús con Escape
    window.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            const modal = document.getElementById('logout-confirm-modal');
            if (modal && modal.classList.contains('flex')) {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            }
            if (typeof closeSectionSidebar === 'function') closeSectionSidebar();
            if (typeof closeQuickSidebar === 'function') closeQuickSidebar();
            if (typeof closeMobileMenu === 'function') closeMobileMenu();
        }
    });
    
    console.log('✅ Sistema de notificaciones inicializado');
});

// ============================================
// FUNCIONES DE FALLBACK PARA MÓDULOS
// ============================================
// (Mantén aquí todas tus funciones existentes)
// toggleSectionSidebar, closeSectionSidebar, toggleMobileMenu, etc.
// ============================================
    document.addEventListener('DOMContentLoaded', function() {
        const btnGrabar = document.getElementById('btn-grabar-voz');
        const inputChat = document.getElementById('chat-input-message');
        
        if (!btnGrabar || !inputChat) {
            console.warn('⚠️ No se encontró el botón de voz o el input del chat');
            return;
        }

        let mediaRecorder = null;
        let audioChunks = [];
        let isRecording = false;

        btnGrabar.addEventListener('click', async () => {
            // Si ya está grabando, detener
            if (isRecording && mediaRecorder && mediaRecorder.state === 'recording') {
                mediaRecorder.stop();
                return;
            }

            // Iniciar grabación
            try {
                const stream = await navigator.mediaDevices.getUserMedia({ audio: true });
                
                // Detectar el mejor formato soportado
                let mimeType = 'audio/webm';
                if (MediaRecorder.isTypeSupported('audio/webm;codecs=opus')) {
                    mimeType = 'audio/webm;codecs=opus';
                } else if (MediaRecorder.isTypeSupported('audio/mp4')) {
                    mimeType = 'audio/mp4';
                }
                
                mediaRecorder = new MediaRecorder(stream, { mimeType: mimeType });
                audioChunks = [];

                mediaRecorder.ondataavailable = event => {
                    if (event.data.size > 0) {
                        audioChunks.push(event.data);
                    }
                };

                mediaRecorder.onstop = async () => {
                    // Detener todas las pistas del micrófono
                    stream.getTracks().forEach(track => track.stop());
                    
                    // Cambiar UI: dejar de grabar
                    isRecording = false;
                    btnGrabar.classList.remove('bg-red-500');
                    btnGrabar.innerHTML = '<i class="fas fa-microphone"></i>';
                    btnGrabar.style.background = 'linear-gradient(135deg, #10b981 0%, #059669 100%)';

                    // Crear el archivo de audio
                    const extension = mimeType.includes('mp4') ? 'mp4' : 'webm';
                    const audioBlob = new Blob(audioChunks, { type: mimeType });
                    
                    // Si el audio es muy pequeño (menos de 1KB), probablemente no grabó nada
                    if (audioBlob.size < 1000) {
                        alert('La grabación fue demasiado corta. Intenta de nuevo.');
                        return;
                    }

                    // Enviar al servidor para transcribir
                    const formData = new FormData();
                    formData.append('audio', audioBlob, `grabacion.${extension}`);
                    formData.append('_token', document.querySelector('meta[name="csrf-token"]').content);

                    // Mostrar estado "Transcribiendo..."
                    const textoOriginal = inputChat.value;
                    inputChat.value = 'Transcribiendo...';
                    inputChat.disabled = true;
                    btnGrabar.disabled = true;

                    try {
                        const response = await fetch('/chat/transcribir', {
                            method: 'POST',
                            body: formData,
                            headers: { 
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest'
                            }
                        });
                        
                        const data = await response.json();
                        
                        if (data.success && data.texto) {
                            // Insertar el texto transcrito en el input
                            const textoFinal = textoOriginal ? textoOriginal + ' ' + data.texto : data.texto;
                            inputChat.value = textoFinal;
                            
                            // Disparar evento para que Alpine.js actualice x-model
                            inputChat.dispatchEvent(new Event('input', { bubbles: true }));
                            
                            // Enfocar el input para que el usuario pueda enviar
                            inputChat.focus();
                            
                            // Mostrar notificación de éxito
                            if (window.tabManager) {
                                window.tabManager.showNotification('✅ Audio transcrito correctamente', 'success');
                            }
                        } else {
                            alert('Error al transcribir: ' + (data.error || 'Desconocido'));
                            inputChat.value = textoOriginal;
                        }
                    } catch (err) {
    console.error('Error al acceder al micrófono:', err);
    
    // Diferenciar si el usuario denegó el permiso
    if (err.name === 'NotAllowedError' || err.name === 'PermissionDeniedError') {
        alert('Has bloqueado el acceso al micrófono. Haz clic en el candado de la barra de direcciones, cambia "Micrófono" a "Permitir" y recarga la página.');
    } else if (err.name === 'NotFoundError') {
        alert('No se encontró ningún micrófono conectado a tu equipo.');
    } else {
        alert('No se pudo acceder al micrófono: ' + err.message);
    }
    
    isRecording = false;
    btnGrabar.classList.remove('bg-red-500');
    btnGrabar.innerHTML = '<i class="fas fa-microphone"></i>';
}finally {
                        inputChat.disabled = false;
                        btnGrabar.disabled = false;
                        inputChat.focus();
                    }
                };

                // Iniciar la grabación
                mediaRecorder.start();
                isRecording = true;
                
                // Cambiar UI: mostrar grabando
                btnGrabar.classList.add('bg-red-500');
                btnGrabar.innerHTML = '<i class="fas fa-stop"></i>';
                btnGrabar.style.background = 'linear-gradient(135deg, #ef4444 0%, #dc2626 100%)';
                btnGrabar.title = 'Detener grabación';
                
                // Auto-detener después de 60 segundos (límite)
                setTimeout(() => {
                    if (isRecording && mediaRecorder && mediaRecorder.state === 'recording') {
                        mediaRecorder.stop();
                    }
                }, 60000);

            } catch (err) {
                console.error('Error al acceder al micrófono:', err);
                alert('No se pudo acceder al micrófono. Verifica los permisos del navegador.');
                isRecording = false;
                btnGrabar.classList.remove('bg-red-500');
                btnGrabar.innerHTML = '<i class="fas fa-microphone"></i>';
            }
        });
    });
    </script>

    <!-- ===== FIN SERVICE WORKER ===== -->


</body>
</html>