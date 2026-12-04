/**
 * Agrupación de tablas arrastrando columnas.
 *
 * Uso:
 *   ErpTableGrouping.attach({
 *       table: '#tablaPagos',        // tabla a agrupar
 *       chips: '#grupoColumnas',     // contenedor donde se muestran las columnas agrupadas
 *       dropTarget: '#grupoAgrupacion', // zona donde se sueltan las columnas (opcional, por defecto chips)
 *       hint: '#textoAgrupar',       // texto "arrastra una columna..." que se oculta al agrupar (opcional)
 *   });
 *
 * Funciona sobre las filas ya pintadas en el <tbody>: no cambia cómo cada vista carga sus datos.
 * Si la vista vuelve a pintar la tabla (filtros, paginación, recarga), la agrupación se vuelve a aplicar.
 * Al quitar todas las columnas, las filas regresan a su orden original.
 */
(function (window, document) {
    'use strict';

    const STYLE_ID = 'erp-table-grouping-style';
    const DRAG_PREFIX = 'erp-col:';
    const EXCLUDED = /^(acciones|opciones|accion|acción)$/i;

    function injectStyles() {
        if (document.getElementById(STYLE_ID)) return;
        const style = document.createElement('style');
        style.id = STYLE_ID;
        style.textContent = `
            .erp-grp-hidden { display: none !important; }
            .erp-grp-draggable { cursor: grab; }
            .erp-grp-drop-active { outline: 2px dashed #2378e1; outline-offset: 2px; border-radius: 4px; background: #eef5ff; }
            .erp-group-row td { background: #f0f5ff; border: 1px solid #dee2e6; padding: 8px 10px !important; cursor: pointer; user-select: none; text-align: left !important; }
            .erp-group-row td:hover { background: #e3edff; }
            .erp-group-row .erp-grp-caret { display: inline-block; width: 14px; color: #2378e1; transition: transform .15s; }
            .erp-group-row.erp-collapsed .erp-grp-caret { transform: rotate(-90deg); }
            .erp-group-row .erp-grp-label { color: #6c757d; margin-right: 4px; }
            .erp-group-row .erp-grp-value { color: #083CAE; font-weight: 700; }
            .erp-group-row .erp-grp-count { color: #6c757d; margin-left: 6px; }
            .erp-grp-chip { display: inline-flex; align-items: center; gap: 6px; background: #2378e1; color: #fff; border-radius: 14px; padding: 3px 10px; font-size: 12px; }
            .erp-grp-chip button { border: none; background: transparent; color: #fff; cursor: pointer; padding: 0; line-height: 1; font-size: 14px; }
            .erp-grp-chip-sep { color: #6c757d; font-size: 12px; align-self: center; }
        `;
        document.head.appendChild(style);
    }

    function resolve(target) {
        return typeof target === 'string' ? document.querySelector(target) : target || null;
    }

    function cellText(row, index) {
        const cell = row.cells[index];
        const text = cell ? cell.textContent.replace(/\s+/g, ' ').trim() : '';
        return text === '' || text === '-' ? '(Sin valor)' : text;
    }

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    const collator = new Intl.Collator('es', { numeric: true, sensitivity: 'base' });

    function attach(options) {
        injectStyles();
        const table = resolve(options.table);
        const chips = resolve(options.chips);
        if (!table || !chips || table.dataset.erpGrouping === 'on') return null;
        table.dataset.erpGrouping = 'on';

        const dropTarget = resolve(options.dropTarget) || chips;
        const hint = resolve(options.hint);
        const tbody = table.tBodies[0];
        // Fila de títulos: la última del encabezado que tenga <th> (algunas tablas tienen debajo una fila de filtros).
        const headerRow = table.tHead
            ? Array.from(table.tHead.rows).filter(r => r.querySelector('th')).pop() || null
            : null;
        if (!tbody || !headerRow) return null;

        let groups = [];             // [{ index, label }]
        const collapsed = new Set(); // rutas de grupo contraídas
        let orderCounter = 0;
        let applying = false;
        let scheduled = false;

        // ---------- encabezados arrastrables ----------
        Array.from(headerRow.cells).forEach((th, index) => {
            const label = th.textContent.replace(/\s+/g, ' ').trim();
            if (!label || EXCLUDED.test(label) || th.dataset.noAgrupar !== undefined || th.querySelector('input[type="checkbox"]')) {
                th.removeAttribute('draggable');
                return;
            }
            th.setAttribute('draggable', 'true');
            th.classList.add('erp-grp-draggable');
            th.title = th.title || 'Arrastra esta columna a la barra superior para agrupar';
            th.addEventListener('dragstart', (event) => {
                event.dataTransfer.effectAllowed = 'copy';
                event.dataTransfer.setData('text/plain', DRAG_PREFIX + index);
            });
        });

        // ---------- zona para soltar ----------
        dropTarget.addEventListener('dragover', (event) => {
            event.preventDefault();
            event.dataTransfer.dropEffect = 'copy';
            dropTarget.classList.add('erp-grp-drop-active');
        });
        dropTarget.addEventListener('dragleave', (event) => {
            if (!dropTarget.contains(event.relatedTarget)) dropTarget.classList.remove('erp-grp-drop-active');
        });
        dropTarget.addEventListener('drop', (event) => {
            event.preventDefault();
            dropTarget.classList.remove('erp-grp-drop-active');
            const data = event.dataTransfer.getData('text/plain') || '';
            if (!data.startsWith(DRAG_PREFIX)) return;
            const index = parseInt(data.slice(DRAG_PREFIX.length), 10);
            const th = headerRow.cells[index];
            if (!th || groups.some(g => g.index === index)) return;
            groups.push({ index, label: th.textContent.replace(/\s+/g, ' ').trim() });
            collapsed.clear();
            renderChips();
            apply();
        });

        function renderChips() {
            chips.innerHTML = groups.map((g, i) =>
                (i ? '<span class="erp-grp-chip-sep">›</span>' : '') +
                `<span class="erp-grp-chip">${escapeHtml(g.label)}` +
                `<button type="button" data-index="${g.index}" aria-label="Quitar agrupación por ${escapeHtml(g.label)}">×</button></span>`
            ).join('');
            if (hint) hint.style.display = groups.length ? 'none' : '';
        }

        chips.addEventListener('click', (event) => {
            const button = event.target.closest('button[data-index]');
            if (!button) return;
            const index = parseInt(button.dataset.index, 10);
            groups = groups.filter(g => g.index !== index);
            collapsed.clear();
            renderChips();
            apply();
        });

        // ---------- filas ----------
        function isDataRow(row) {
            if (row.classList.contains('erp-group-row')) return false;
            // Filas de mensaje ("Cargando...", "Sin registros"): una sola celda combinada.
            return !(row.cells.length === 1 && row.cells[0].colSpan > 1);
        }

        function apply() {
            applying = true;
            observer.disconnect();

            Array.from(tbody.querySelectorAll(':scope > tr.erp-group-row')).forEach(r => r.remove());
            const rows = Array.from(tbody.rows).filter(isDataRow);
            rows.forEach(r => {
                if (!r.dataset.erpOrder) r.dataset.erpOrder = String(orderCounter++);
                r.classList.remove('erp-grp-hidden');
            });
            rows.sort((a, b) => a.dataset.erpOrder - b.dataset.erpOrder);

            const fragment = document.createDocumentFragment();
            if (!groups.length) {
                rows.forEach(r => fragment.appendChild(r));
                tbody.appendChild(fragment);
                finish();
                return;
            }

            const keyed = rows.map(row => ({ row, keys: groups.map(g => cellText(row, g.index)) }));
            keyed.sort((a, b) => {
                for (let i = 0; i < groups.length; i++) {
                    const c = collator.compare(a.keys[i], b.keys[i]);
                    if (c) return c;
                }
                return a.row.dataset.erpOrder - b.row.dataset.erpOrder;
            });

            const counts = new Map();
            keyed.forEach(({ keys }) => {
                for (let level = 0; level < keys.length; level++) {
                    const path = JSON.stringify(keys.slice(0, level + 1));
                    counts.set(path, (counts.get(path) || 0) + 1);
                }
            });

            const colspan = headerRow.cells.length;
            let previous = [];
            keyed.forEach(({ row, keys }) => {
                let changed = false;
                for (let level = 0; level < keys.length; level++) {
                    if (!changed && keys[level] === previous[level]) continue;
                    changed = true;
                    const path = JSON.stringify(keys.slice(0, level + 1));
                    const header = document.createElement('tr');
                    header.className = 'erp-group-row' + (collapsed.has(path) ? ' erp-collapsed' : '');
                    header.dataset.path = path;
                    header.tabIndex = 0;
                    header.setAttribute('aria-expanded', String(!collapsed.has(path)));
                    if (isHiddenByAncestor(keys, level)) header.classList.add('erp-grp-hidden');
                    const total = counts.get(path);
                    header.innerHTML = `<td colspan="${colspan}" style="padding-left: ${10 + level * 22}px !important;">` +
                        '<span class="erp-grp-caret">▾</span>' +
                        `<span class="erp-grp-label">${escapeHtml(groups[level].label)}:</span>` +
                        `<span class="erp-grp-value">${escapeHtml(keys[level])}</span>` +
                        `<span class="erp-grp-count">(${total} ${total === 1 ? 'registro' : 'registros'})</span></td>`;
                    fragment.appendChild(header);
                }
                if (isHiddenByAncestor(keys, keys.length)) row.classList.add('erp-grp-hidden');
                fragment.appendChild(row);
                previous = keys;
            });
            tbody.appendChild(fragment);
            finish();
        }

        function isHiddenByAncestor(keys, depth) {
            for (let level = 0; level < depth; level++) {
                if (collapsed.has(JSON.stringify(keys.slice(0, level + 1)))) return true;
            }
            return false;
        }

        function finish() {
            observer.observe(tbody, { childList: true });
            applying = false;
        }

        function toggle(header) {
            const path = header.dataset.path;
            if (collapsed.has(path)) collapsed.delete(path); else collapsed.add(path);
            apply();
        }

        tbody.addEventListener('click', (event) => {
            const header = event.target.closest('tr.erp-group-row');
            if (header && tbody.contains(header)) toggle(header);
        });
        tbody.addEventListener('keydown', (event) => {
            const header = event.target.closest('tr.erp-group-row');
            if (header && (event.key === 'Enter' || event.key === ' ')) {
                event.preventDefault();
                toggle(header);
            }
        });

        // Si la vista vuelve a pintar la tabla, se aplica de nuevo la agrupación.
        const observer = new MutationObserver(() => {
            if (applying || scheduled || !groups.length) return;
            scheduled = true;
            Promise.resolve().then(() => { scheduled = false; apply(); });
        });
        observer.observe(tbody, { childList: true });

        renderChips();
        return { apply, clear() { groups = []; renderChips(); apply(); } };
    }

    window.ErpTableGrouping = { attach };
})(window, document);
