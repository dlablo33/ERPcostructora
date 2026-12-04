/**
 * Herramientas de columnas para tablas del ERP.
 *
 * 1) Selector de columnas (mostrar / ocultar):
 *      ErpColumnSelector.attach({ table: '#tablaCreditos', button: '#btnColumnas', storageKey: 'creditos.columnas' });
 *    Oculta columnas con una regla CSS por posición, así siguen ocultas cuando la vista vuelve a pintar
 *    la tabla o cambia de página. Ajusta las celdas combinadas (colspan) del pie. Guarda la selección
 *    en el navegador.
 *
 * 2) Filtro por columna (ícono de embudo en el encabezado):
 *      ErpColumnFilter.attach({ table: '#tablaCreditos', onChange: (filtros) => { ... } });
 *    Abre un cuadro "contiene..." por columna y avisa a la vista con { columna: texto }. La vista filtra
 *    sus datos completos (no solo la página visible) usando ErpColumnFilter.matches(valor, texto).
 */
(function (window, document) {
    'use strict';

    const STYLE_ID = 'erp-table-columns-style';
    const EXCLUDED = /^(acciones|opciones|accion|acción)$/i;

    function injectStyles() {
        if (document.getElementById(STYLE_ID)) return;
        const style = document.createElement('style');
        style.id = STYLE_ID;
        style.textContent = `
            .erp-cols-panel { position: absolute; right: 0; top: calc(100% + 4px); z-index: 9999; min-width: 230px; max-height: 360px; overflow-y: auto;
                background: #fff; border: 1px solid #dee2e6; border-radius: 6px; box-shadow: 0 4px 15px rgba(0,0,0,.15); font-size: 13px; text-align: left; }
            .erp-cols-panel header { display: flex; justify-content: space-between; align-items: center; padding: 8px 10px; background: #f8f9fa; border-bottom: 1px solid #dee2e6; }
            .erp-cols-panel header strong { color: #083CAE; }
            .erp-cols-panel header button { border: none; background: none; color: #2378e1; cursor: pointer; font-size: 12px; padding: 0; }
            .erp-cols-panel label { display: flex; align-items: center; gap: 8px; padding: 5px 12px; margin: 0; cursor: pointer; color: #212529; font-weight: normal; }
            .erp-cols-panel label:hover { background: #f0f5ff; }
            .erp-cols-active { background-color: #eef5ff !important; }
            .erp-filter-pop { position: fixed; z-index: 100002; width: 240px; background: #fff; border: 1px solid #dee2e6; border-radius: 6px;
                box-shadow: 0 4px 15px rgba(0,0,0,.18); padding: 10px; font-size: 13px; color: #212529; text-align: left; }
            .erp-filter-pop strong { display: block; color: #083CAE; margin-bottom: 6px; font-weight: 600; }
            .erp-filter-pop input { width: 100%; padding: 6px 8px; border: 1px solid #2378e1; border-radius: 4px; font-size: 13px; }
            .erp-filter-pop .erp-filter-actions { display: flex; justify-content: space-between; margin-top: 8px; }
            .erp-filter-pop .erp-filter-actions button { border: none; background: none; color: #2378e1; cursor: pointer; font-size: 12px; padding: 2px 0; }
            th i.erp-filter-on { color: #ffc107 !important; opacity: 1 !important; }
        `;
        document.head.appendChild(style);
    }

    const resolve = (target) => (typeof target === 'string' ? document.querySelector(target) : target || null);
    const labelOf = (th) => th.textContent.replace(/\s+/g, ' ').trim();
    const escapeHtml = (text) => { const d = document.createElement('div'); d.textContent = text; return d.innerHTML; };
    const headerRowOf = (table) => (table.tHead ? Array.from(table.tHead.rows).filter(r => r.querySelector('th')).pop() || null : null);

    function normalize(value) {
        return String(value == null ? '' : value).normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase().trim();
    }

    // ------------------------------------------------------------------ selector de columnas
    function attachSelector(options) {
        injectStyles();
        const table = resolve(options.table);
        const button = resolve(options.button);
        if (!table || !button || button.dataset.erpCols === 'on') return null;
        button.dataset.erpCols = 'on';
        if (!table.id) table.id = 'erpTabla' + Math.random().toString(36).slice(2, 8);
        const headerRow = headerRowOf(table);
        if (!headerRow) return null;

        const storageKey = options.storageKey || ('erp.columnas.' + location.pathname + '#' + table.id);
        const columns = Array.from(headerRow.cells).map((th, i) => ({ index: i + 1, label: labelOf(th), th }))
            .filter(c => c.label && !EXCLUDED.test(c.label));

        let hidden = new Set();
        try { (JSON.parse(localStorage.getItem(storageKey)) || []).forEach(l => hidden.add(l)); } catch (e) { /* sin preferencias guardadas */ }

        // Rango de columnas que cubre cada celda del pie (para ajustar colspan).
        const footCells = [];
        if (table.tFoot) {
            Array.from(table.tFoot.rows).forEach(row => {
                let start = 1;
                Array.from(row.cells).forEach(cell => {
                    const span = parseInt(cell.getAttribute('colspan') || '1', 10);
                    footCells.push({ cell, start, end: start + span - 1 });
                    start += span;
                });
            });
        }

        const style = document.createElement('style');
        document.head.appendChild(style);

        function apply() {
            const hiddenIdx = columns.filter(c => hidden.has(c.label)).map(c => c.index);
            const sel = '#' + CSS.escape(table.id);
            style.textContent = hiddenIdx.map(i =>
                `${sel} > thead > tr > :nth-child(${i}), ${sel} > tbody > tr > td:not([colspan]):nth-child(${i}) { display: none; }`
            ).join('\n');
            footCells.forEach(({ cell, start, end }) => {
                let visible = 0;
                for (let i = start; i <= end; i++) if (!hiddenIdx.includes(i)) visible++;
                cell.style.display = visible ? '' : 'none';
                if (visible) cell.colSpan = visible;
            });
            button.classList.toggle('erp-cols-active', hiddenIdx.length > 0);
            button.title = hiddenIdx.length ? `Columnas (${hiddenIdx.length} oculta${hiddenIdx.length > 1 ? 's' : ''})` : 'Seleccionar columnas';
            button.setAttribute('aria-expanded', String(!!panel));
        }

        let panel = null;
        function save() { localStorage.setItem(storageKey, JSON.stringify([...hidden])); }

        function open() {
            if (getComputedStyle(button.parentElement).position === 'static') button.parentElement.style.position = 'relative';
            panel = document.createElement('div');
            panel.className = 'erp-cols-panel';
            panel.setAttribute('role', 'dialog');
            panel.setAttribute('aria-label', 'Seleccionar columnas');
            panel.innerHTML = '<header><strong>Columnas</strong><button type="button" data-all>Mostrar todas</button></header>' +
                columns.map((c, i) => `<label><input type="checkbox" data-i="${i}" ${hidden.has(c.label) ? '' : 'checked'}> ${escapeHtml(c.label)}</label>`).join('');
            button.parentElement.appendChild(panel);
            panel.addEventListener('change', (e) => {
                const cb = e.target.closest('input[data-i]');
                if (!cb) return;
                const col = columns[cb.dataset.i];
                if (cb.checked) hidden.delete(col.label);
                else if (columns.length - hidden.size <= 1) { cb.checked = true; return; } // al menos una visible
                else hidden.add(col.label);
                save(); apply();
            });
            panel.querySelector('[data-all]').addEventListener('click', () => {
                hidden.clear(); save(); apply();
                panel.querySelectorAll('input[data-i]').forEach(cb => { cb.checked = true; });
            });
            apply();
        }
        function close() { if (panel) { panel.remove(); panel = null; apply(); } }

        button.addEventListener('click', (e) => { e.preventDefault(); e.stopImmediatePropagation(); panel ? close() : open(); }, true);
        document.addEventListener('click', (e) => { if (panel && !panel.contains(e.target) && !button.contains(e.target)) close(); });
        document.addEventListener('keydown', (e) => { if (e.key === 'Escape') close(); });

        apply();
        return { apply, showAll() { hidden.clear(); save(); apply(); } };
    }

    // ------------------------------------------------------------------ filtro por columna
    function attachFilter(options) {
        injectStyles();
        const table = resolve(options.table);
        if (!table || table.dataset.erpFilter === 'on') return null;
        table.dataset.erpFilter = 'on';
        const headerRow = headerRowOf(table);
        if (!headerRow) return null;
        const filters = {};
        let pop = null;

        Array.from(headerRow.cells).forEach((th, index) => {
            const icon = th.querySelector(options.icon || 'i.fa-filter');
            if (!icon) return;
            const label = labelOf(th);
            if (!label || EXCLUDED.test(label)) { icon.remove(); return; }
            const key = th.dataset.columna || String(index);
            // Reemplaza el ícono para quitar los avisos de "próximamente" que tenía asignados.
            const fresh = icon.cloneNode(true);
            icon.replaceWith(fresh);
            fresh.setAttribute('role', 'button');
            fresh.setAttribute('tabindex', '0');
            fresh.setAttribute('aria-label', `Filtrar ${label}`);
            fresh.title = `Filtrar ${label}`;
            fresh.addEventListener('mousedown', (e) => e.stopPropagation());
            fresh.addEventListener('click', (e) => { e.preventDefault(); e.stopPropagation(); toggle(fresh, key, label); });
            fresh.addEventListener('keydown', (e) => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); toggle(fresh, key, label); } });
        });

        function emit() { if (typeof options.onChange === 'function') options.onChange({ ...filters }); }

        function toggle(icon, key, label) {
            const same = pop && pop.dataset.key === key;
            close();
            if (same) return;
            pop = document.createElement('div');
            pop.className = 'erp-filter-pop';
            pop.dataset.key = key;
            pop.setAttribute('role', 'dialog');
            pop.innerHTML = `<strong>Filtrar: ${escapeHtml(label)}</strong>` +
                `<input type="search" placeholder="Contiene..." aria-label="Filtrar ${escapeHtml(label)}" value="${escapeHtml(filters[key] || '')}">` +
                '<div class="erp-filter-actions"><button type="button" data-clear>Limpiar</button><button type="button" data-close>Cerrar</button></div>';
            document.body.appendChild(pop);
            const r = icon.getBoundingClientRect();
            pop.style.top = Math.min(r.bottom + 6, window.innerHeight - pop.offsetHeight - 8) + 'px';
            pop.style.left = Math.max(8, Math.min(r.left - 110, window.innerWidth - pop.offsetWidth - 8)) + 'px';
            const input = pop.querySelector('input');
            input.focus();
            let timer;
            input.addEventListener('input', () => {
                clearTimeout(timer);
                timer = setTimeout(() => set(key, input.value, icon), 200);
            });
            input.addEventListener('keydown', (e) => { if (e.key === 'Enter') { clearTimeout(timer); set(key, input.value, icon); close(); } });
            pop.querySelector('[data-clear]').addEventListener('click', () => { input.value = ''; set(key, '', icon); close(); });
            pop.querySelector('[data-close]').addEventListener('click', close);
        }

        function set(key, value, icon) {
            const text = value.trim();
            if (text) filters[key] = text; else delete filters[key];
            icon.classList.toggle('erp-filter-on', !!text);
            emit();
        }

        function close() { if (pop) { pop.remove(); pop = null; } }
        document.addEventListener('mousedown', (e) => { if (pop && !pop.contains(e.target) && !e.target.closest('th')) close(); });
        document.addEventListener('keydown', (e) => { if (e.key === 'Escape') close(); });
        window.addEventListener('resize', close);
        table.closest('.table-responsive, [style*="overflow"]')?.addEventListener('scroll', close);

        return {
            get filters() { return { ...filters }; },
            clear() {
                Object.keys(filters).forEach(k => delete filters[k]);
                headerRow.querySelectorAll('i.erp-filter-on').forEach(i => i.classList.remove('erp-filter-on'));
                close(); emit();
            },
        };
    }

    /** true si el valor contiene el texto buscado (sin distinguir mayúsculas ni acentos). */
    function matches(value, query) {
        return normalize(value).includes(normalize(query));
    }

    window.ErpColumnSelector = { attach: attachSelector };
    window.ErpColumnFilter = { attach: attachFilter, matches, normalize };
})(window, document);
