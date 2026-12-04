<style>
    #navigationTour {
        width: min(560px, calc(100vw - 32px));
        max-height: calc(100dvh - 32px);
        margin: auto;
        padding: 0;
        border: 1px solid #cbdaf0;
        border-radius: 14px;
        color: #172943;
        background: #fff;
        box-shadow: 0 20px 65px rgb(6 45 138 / 25%);
    }
    #navigationTour::backdrop { background: rgb(14 27 54 / 56%); }
    #navigationTour header { padding: 20px 22px 16px; background: #edf4ff; border-bottom: 2px solid #083CAE; }
    #navigationTour h2 { margin: 0; color: #062D8A; font-size: 1.4rem; font-weight: 700; }
    #navigationTour ul { list-style: disc; padding: 16px 22px 16px 42px; margin: 0; }
    #navigationTour li { margin: 0 0 10px; line-height: 1.45; }
    #navigationTour li:last-child { margin-bottom: 0; }
    #navigationTour li::marker { color: #083CAE; }
    #navigationTour form { display: flex; justify-content: flex-end; padding: 0 22px 18px; }
    #navigationTour button { padding: 9px 16px; border-radius: 6px; color: #fff; background: #083CAE; font-weight: 650; }
    #navigationTour button:focus-visible { outline: 2px solid #2CBF1F; outline-offset: 3px; }
</style>

<dialog id="navigationTour" aria-labelledby="navigationTourTitle">
    <header>
        <h2 id="navigationTourTitle">Cómo moverte por MejoraSoft</h2>
    </header>
    <ul>
        <li><strong>Módulos.</strong> Selecciona un módulo en la barra superior para abrir su menú lateral. En móvil, usa el botón del menú.</li>
        <li><strong>Pestañas.</strong> Cada pantalla se abre en una pestaña del ERP. Usa las flechas si la barra está llena y la × para cerrar una pestaña.</li>
        <li><strong>Favoritos.</strong> Pulsa la estrella junto a una opción para guardarla. Ábrela después desde <strong>Accesos Rápidos</strong>.</li>
        <li><strong>Chat y avisos.</strong> Usa el icono de conversación para enviar mensajes o consultar al asistente. La campana muestra tus notificaciones.</li>
        <li><strong>Tu cuenta.</strong> Abre el menú de tu avatar para ir a <strong>Mi Perfil</strong>, <strong>Tareas</strong> o <strong>Soporte Técnico</strong>. Los accesos disponibles dependen de tus permisos.</li>
    </ul>
    <form method="dialog">
        <button autofocus>Entendido</button>
    </form>
</dialog>

<script>
    (() => {
        const dialog = document.getElementById('navigationTour');
        const token = document.querySelector('meta[name="csrf-token"]')?.content;
        if (!dialog || typeof dialog.showModal !== 'function' || !token) return;

        const showOnce = async () => {
            if (document.hidden) {
                document.addEventListener('visibilitychange', showOnce, { once: true });
                return;
            }

            try {
                const response = await fetch(@json(route('navigation.tour')), {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': token },
                });
                if (response.ok && (await response.json()).show) dialog.showModal();
            } catch {
                // Keep navigation usable if help is unavailable.
            }
        };

        showOnce();
    })();
</script>
