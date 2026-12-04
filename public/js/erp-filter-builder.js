/**
 * "Crear filtro": constructor de filtros avanzados para las tablas del ERP.
 *
 *   ErpFilterBuilder.attach({
 *       button: '#btnCrearFiltro',
 *       title: 'Crear filtro',                      // opcional
 *       storageKey: 'pagos.filtroAvanzado.v1',      // opcional: recuerda las condiciones en el navegador
 *       fields: [
 *           { key: 'folio', label: 'Folio' },                                   // texto (por defecto)
 *           { key: 'monto', label: 'Monto', type: 'number' },
 *           { key: 'fecha_pago', label: 'Fecha', type: 'date' },
 *           { key: 'estatus', label: 'Estatus', type: 'select', options: ['Pendiente', 'Completado'] },
 *           { key: 'cliente', label: 'Cliente', get: (row) => row.cliente?.nombre },  // valor calculado
 *       ],
 *       onChange: (coincide, condiciones) => { filtroAvanzado = coincide; aplicarFiltros(); },
 *   });
 *
 * Abre un modal donde se agregan condiciones (campo + operador + valor) unidas con "Y" o con "O".
 * La vista recibe la función coincide(fila) -> boolean (o null si no hay filtro) y filtra con ella
 * sus datos completos, no solo la página visible.
 *
 * Sin "fields" pero con "table", toma las columnas del encabezado y oculta las filas que no
 * coinciden directamente en la tabla (útil para tablas pintadas desde el servidor).
 */
(function (window, document) {
    'use strict';

    const STYLE_ID = 'erp-filter-builder-style';
    const EXCLUDED = /^(acciones|opciones|accion|acción)?$/i;

    const OPERADORES = {
        text: [
            ['contiene', 'contiene'], ['no_contiene', 'no contiene'], ['igual', 'es igual a'],
            ['empieza', 'empieza con'], ['termina', 'termina con'], ['vacio', 'está vacío'], ['no_vacio', 'no está vacío'],
        ],
        number: [
            ['eq', '='], ['ne', '≠'], ['gt', '>'], ['ge', '≥'], ['lt', '<'], ['le', '≤'], ['entre', 'entre'],
            ['vacio', 'está vacío'], ['no_vacio', 'no está vacío'],
        ],
        date: [
            ['eq', 'es el'], ['gt', 'después del'], ['ge', 'desde el'], ['lt', 'antes del'], ['le', 'hasta el'],
            ['entre', 'entre'], ['vacio', 'está vacía'], ['no_vacio', 'no está vacía'],
        ],
        select: [['igual', 'es'], ['distinto', 'no es'], ['vacio', 'está vacío'], ['no_vacio', 'no está vacío']],
    };
    const SIN_VALOR = new Set(['vacio', 'no_vacio']);

    function injectStyles() {
        if (document.getElementById(STYLE_ID)) return;
        const style = document.createElement('style');
        style.id = STYLE_ID;
        style.textContent = `
            .erp-fb-overlay { position: fixed; inset: 0; background: rgba(0,0,0,.45); z-index: 30000; display: flex; align-items: center; justify-content: center; padding: 16px; }
            .erp-fb-modal { background: #fff; border-radius: 10px; width: 100%; max-width: 760px; max-height: 90vh; display: flex; flex-direction: column;
                box-shadow: 0 10px 35px rgba(0,0,0,.3); font-size: 14px; color: #212529; text-align: left; }
            .erp-fb-head { display: flex; justify-content: space-between; align-items: center; padding: 14px 20px; border-bottom: 2px solid #2378e1; }
            .erp-fb-head h3 { margin: 0; font-size: 18px; font-weight: bold; color: #083CAE; }
            .erp-fb-head button { border: none; background: none; font-size: 22px; line-height: 1; color: #6c757d; cursor: pointer; }
            .erp-fb-body { padding: 16px 20px; overflow-y: auto; }
            .erp-fb-modo { display: flex; align-items: center; gap: 8px; margin-bottom: 12px; color: #495057; }
            .erp-fb-modo select { padding: 4px 8px; border: 1px solid #ced4da; border-radius: 4px; }
            .erp-fb-row { display: grid; grid-template-columns: 1.2fr 1fr 1.6fr 32px; gap: 8px; align-items: center; margin-bottom: 8px; }
            .erp-fb-row select, .erp-fb-row input { width: 100%; padding: 6px 8px; border: 1px solid #ced4da; border-radius: 4px; font-size: 13px; min-width: 0; }
            .erp-fb-row .erp-fb-valor { display: flex; gap: 6px; align-items: center; }
            .erp-fb-row .erp-fb-del { border: none; background: none; color: #dc3545; cursor: pointer; font-size: 16px; }
            .erp-fb-vacio { color: #6c757d; padding: 14px; text-align: center; border: 1px dashed #ced4da; border-radius: 6px; margin-bottom: 8px; }
            .erp-fb-add { border: none; background: none; color: #2378e1; cursor: pointer; padding: 4px 0; font-size: 13px; }
            .erp-fb-foot { display: flex; justify-content: flex-end; gap: 10px; padding: 12px 20px; border-top: 1px solid #dee2e6; }
            .erp-fb-foot button { border: none; border-radius: 4px; padding: 8px 18px; cursor: pointer; color: #fff; font-size: 14px; }
            .erp-fb-limpiar { background: #6c757d; } .erp-fb-aplicar { background: #2378e1; }
            .erp-fb-badge { display: inline-block; margin-left: 6px; background: #ffc107; color: #212529; border-radius: 10px; padding: 0 7px; font-size: 11px; font-weight: bold; }
            @media (max-width: 640px) { .erp-fb-row { grid-template-columns: 1fr 1fr; } }
        `;
        document.head.appendChild(style);
    }

    const resolve = (t) => (typeof t === 'string' ? document.querySelector(t) : t || null);
    const escapeHtml = (text) => { const d = document.createElement('div'); d.textContent = text == null ? '' : String(text); return d.innerHTML; };

    function normalize(value) {
        return String(value == null ? '' : value).normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase().trim();
    }

    function toNumber(value) {
        if (typeof value === 'number') return value;
        const limpio = String(value == null ? '' : value).replace(/[^0-9.\-]/g, '');
        return limpio === '' || limpio === '-' ? NaN : Number(limpio);
    }

    // Acepta 2026-11-20, 2026-11-20T10:00, 20/11/2026 o un Date; devuelve 'YYYY-MM-DD' o ''.
    function toIsoDate(value) {
        if (!value) return '';
        if (value instanceof Date) return isNaN(value) ? '' : value.toISOString().slice(0, 10);
        const s = String(value).trim();
        let m = s.match(/^(\d{4})-(\d{2})-(\d{2})/);
        if (m) return `${m[1]}-${m[2]}-${m[3]}`;
        m = s.match(/^(\d{1,2})\/(\d{1,2})\/(\d{4})/);
        if (m) return `${m[3]}-${m[2].padStart(2, '0')}-${m[1].padStart(2, '0')}`;
        return '';
    }

    function evaluar(valor, cond, tipo) {
        const op = cond.op;
        const vacio = valor == null || String(valor).trim() === '' || String(valor).trim() === '-' || String(valor).trim() === '—';
        if (op === 'vacio') return vacio;
        if (op === 'no_vacio') return !vacio;

        if (tipo === 'number' || tipo === 'date') {
            const conv = tipo === 'number' ? toNumber : toIsoDate;
            const v = conv(valor), a = conv(cond.valor), b = conv(cond.valor2);
            if (tipo === 'number' ? isNaN(v) : !v) return false;
            if (op === 'entre') return (tipo === 'number' ? (isNaN(a) || v >= a) && (isNaN(b) || v <= b) : (!a || v >= a) && (!b || v <= b));
            if (tipo === 'number' ? isNaN(a) : !a) return true; // condición incompleta: no filtra
            switch (op) {
                case 'eq': return v === a; case 'ne': return v !== a;
                case 'gt': return v > a; case 'ge': return v >= a;
                case 'lt': return v < a; case 'le': return v <= a;
            }
            return true;
        }

        const v = normalize(valor), q = normalize(cond.valor);
        if (q === '' && op !== 'igual' && op !== 'distinto') return true;
        switch (op) {
            case 'contiene': return v.includes(q);
            case 'no_contiene': return !v.includes(q);
            case 'igual': return v === q;
            case 'distinto': return v !== q;
            case 'empieza': return v.startsWith(q);
            case 'termina': return v.endsWith(q);
        }
        return true;
    }

    function crearPredicado(condiciones, modo, fields) {
        const activas = condiciones.filter(c => fields.some(f => f.key === c.campo));
        if (!activas.length) return null;
        const valorDe = (fila, f) => (typeof f.get === 'function' ? f.get(fila) : fila == null ? '' : fila[f.key]);
        return function (fila) {
            const resultados = activas.map(c => {
                const f = fields.find(x => x.key === c.campo);
                return evaluar(valorDe(fila, f), c, f.type || 'text');
            });
            return modo === 'o' ? resultados.some(Boolean) : resultados.every(Boolean);
        };
    }

    // ---------------------------------------------------------------- modo tabla (sin "fields")
    function camposDeTabla(table) {
        const fila = table.tHead ? Array.from(table.tHead.rows).filter(r => r.querySelector('th')).pop() : null;
        if (!fila) return [];
        return Array.from(fila.cells).map((th, i) => ({ key: 'c' + i, index: i, label: th.textContent.replace(/\s+/g, ' ').trim() }))
            .filter(c => !EXCLUDED.test(c.label) && !fila.cells[c.index].querySelector('input[type=checkbox]'))
            .map(c => ({ key: c.key, label: c.label, get: (tr) => tr.cells[c.index] ? tr.cells[c.index].textContent.trim() : '' }));
    }

    function attach(options) {
        injectStyles();
        const button = resolve(options.button);
        if (!button || button.dataset.erpFb === 'on') return null;
        button.dataset.erpFb = 'on';

        const table = resolve(options.table);
        const fields = (options.fields && options.fields.length) ? options.fields : (table ? camposDeTabla(table) : []);
        if (!fields.length) return null;

        let estado = { modo: 'y', condiciones: [] };
        if (options.storageKey) {
            try { estado = Object.assign(estado, JSON.parse(localStorage.getItem(options.storageKey) || '{}')); } catch (e) { /* ignorar */ }
        }

        const etiquetaOriginal = button.innerHTML;
        let overlay = null;

        function aplicarEnTabla(pred) {
            if (!table) return;
            Array.from(table.tBodies).forEach(tb => Array.from(tb.rows).forEach(tr => {
                if (tr.cells.length < 2) return; // filas de mensaje ("sin registros")
                tr.style.display = !pred || pred(tr) ? '' : 'none';
            }));
        }

        function notificar() {
            const pred = crearPredicado(estado.condiciones, estado.modo, fields);
            const n = pred ? estado.condiciones.length : 0;
            button.innerHTML = etiquetaOriginal + (n ? `<span class="erp-fb-badge" title="Condiciones activas">${n}</span>` : '');
            if (options.storageKey) localStorage.setItem(options.storageKey, JSON.stringify(estado));
            if (typeof options.onChange === 'function') options.onChange(pred, estado.condiciones.slice(), estado.modo);
            else aplicarEnTabla(pred);
        }

        if (!options.fields && table && table.tBodies[0]) {
            // Vuelve a aplicar el filtro cuando la vista repinta la tabla.
            new MutationObserver(() => aplicarEnTabla(crearPredicado(estado.condiciones, estado.modo, fields)))
                .observe(table.tBodies[0], { childList: true });
        }

        function filaHtml(c, i) {
            const f = fields.find(x => x.key === c.campo) || fields[0];
            const tipo = f.type || 'text';
            const ops = OPERADORES[tipo] || OPERADORES.text;
            const inputTipo = tipo === 'number' ? 'number' : tipo === 'date' ? 'date' : 'text';
            const input = (name, valor) => tipo === 'select'
                ? `<select data-k="${name}"><option value="">—</option>${(f.options || []).map(o => {
                    const val = typeof o === 'object' ? o.value : o, lab = typeof o === 'object' ? o.label : o;
                    return `<option value="${escapeHtml(val)}" ${String(val) === String(valor) ? 'selected' : ''}>${escapeHtml(lab)}</option>`;
                }).join('')}</select>`
                : `<input type="${inputTipo}" data-k="${name}" value="${escapeHtml(valor || '')}" ${tipo === 'number' ? 'step="any"' : ''} placeholder="Valor">`;
            const sinValor = SIN_VALOR.has(c.op);
            return `<div class="erp-fb-row" data-i="${i}">
                <select data-k="campo">${fields.map(x => `<option value="${escapeHtml(x.key)}" ${x.key === f.key ? 'selected' : ''}>${escapeHtml(x.label)}</option>`).join('')}</select>
                <select data-k="op">${ops.map(([v, l]) => `<option value="${v}" ${v === c.op ? 'selected' : ''}>${l}</option>`).join('')}</select>
                <div class="erp-fb-valor" style="${sinValor ? 'visibility:hidden' : ''}">${input('valor', c.valor)}${c.op === 'entre' ? '<span>y</span>' + input('valor2', c.valor2) : ''}</div>
                <button type="button" class="erp-fb-del" title="Quitar condición"><i class="fas fa-times"></i></button>
            </div>`;
        }

        function nuevaCondicion(campo) {
            const f = fields.find(x => x.key === campo) || fields[0];
            return { campo: f.key, op: (OPERADORES[f.type || 'text'] || OPERADORES.text)[0][0], valor: '', valor2: '' };
        }

        function abrir() {
            let borrador = JSON.parse(JSON.stringify(estado));
            if (!borrador.condiciones.length) borrador.condiciones.push(nuevaCondicion());

            overlay = document.createElement('div');
            overlay.className = 'erp-fb-overlay';
            overlay.innerHTML = `<div class="erp-fb-modal" role="dialog" aria-modal="true">
                <div class="erp-fb-head"><h3><i class="fas fa-filter"></i> ${escapeHtml(options.title || 'Crear filtro')}</h3><button type="button" data-x title="Cerrar">&times;</button></div>
                <div class="erp-fb-body">
                    <div class="erp-fb-modo">Mostrar registros que cumplan
                        <select data-modo><option value="y">todas las condiciones (Y)</option><option value="o">alguna condición (O)</option></select></div>
                    <div data-lista></div>
                    <button type="button" class="erp-fb-add"><i class="fas fa-plus"></i> Agregar condición</button>
                </div>
                <div class="erp-fb-foot"><button type="button" class="erp-fb-limpiar">Limpiar</button><button type="button" class="erp-fb-aplicar">Aplicar</button></div>
            </div>`;
            document.body.appendChild(overlay);
            const lista = overlay.querySelector('[data-lista]');
            const modo = overlay.querySelector('[data-modo]');
            modo.value = borrador.modo;

            const pintar = () => {
                lista.innerHTML = borrador.condiciones.length
                    ? borrador.condiciones.map(filaHtml).join('')
                    : '<div class="erp-fb-vacio">Sin condiciones. Agrega una para filtrar.</div>';
            };
            pintar();

            const cerrar = () => { overlay.remove(); overlay = null; document.removeEventListener('keydown', onKey); };
            const onKey = (e) => { if (e.key === 'Escape') cerrar(); if (e.key === 'Enter' && e.target.tagName === 'INPUT') aplicar(); };
            const aplicar = () => {
                borrador.modo = modo.value;
                borrador.condiciones = borrador.condiciones.filter(c => SIN_VALOR.has(c.op) || String(c.valor || '').trim() !== '' || String(c.valor2 || '').trim() !== '');
                estado = borrador;
                cerrar();
                notificar();
            };
            document.addEventListener('keydown', onKey);

            overlay.addEventListener('click', (e) => {
                if (e.target === overlay || e.target.closest('[data-x]')) return cerrar();
                if (e.target.closest('.erp-fb-add')) { borrador.condiciones.push(nuevaCondicion()); pintar(); return; }
                if (e.target.closest('.erp-fb-limpiar')) { borrador.condiciones = []; estado = { modo: modo.value, condiciones: [] }; cerrar(); notificar(); return; }
                if (e.target.closest('.erp-fb-aplicar')) return aplicar();
                const del = e.target.closest('.erp-fb-del');
                if (del) { borrador.condiciones.splice(Number(del.closest('.erp-fb-row').dataset.i), 1); pintar(); }
            });
            const onEdit = (e) => {
                const row = e.target.closest('.erp-fb-row'); const k = e.target.dataset.k;
                if (!row || !k) return;
                const c = borrador.condiciones[Number(row.dataset.i)];
                if (k === 'campo') { Object.assign(c, nuevaCondicion(e.target.value)); pintar(); return; }
                c[k] = e.target.value;
                if (k === 'op') pintar();
            };
            overlay.addEventListener('input', onEdit);
            overlay.addEventListener('change', onEdit);
            const primero = lista.querySelector('input, select[data-k="valor"]');
            if (primero) primero.focus();
        }

        button.addEventListener('click', (e) => { e.preventDefault(); abrir(); });
        if (estado.condiciones.length) setTimeout(notificar, 0);

        return {
            open: abrir,
            clear() { estado = { modo: 'y', condiciones: [] }; notificar(); },
            get conditions() { return estado.condiciones.slice(); },
        };
    }

    window.ErpFilterBuilder = { attach, evaluate: evaluar, toIsoDate, toNumber };
})(window, document);
