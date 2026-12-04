/**
 * Ventana estándar de "Ver detalle" del ERP (mismo diseño que Gastos Indirectos por Obra):
 * encabezado azul con ícono y título, datos en dos columnas con etiquetas en mayúsculas
 * y botón Cerrar. Se centra en pantalla y queda por encima del menú.
 *
 *   ErpDetalle.abrir({
 *       titulo: 'Detalle del Pago',
 *       icono: 'fa-eye',                       // opcional
 *       campos: [
 *           { label: 'Folio', valor: 'PAG-001' },
 *           { label: 'Monto', valor: '$1,000.00', destacado: true },
 *           { label: 'Estatus', html: '<span class="badge">Completado</span>' },   // HTML confiable
 *           { label: 'Concepto', valor: '...', completo: true },                    // ocupa las dos columnas
 *       ],
 *       secciones: [{ titulo: 'Facturas', html: '<table>...</table>' }],          // opcional
 *       acciones: [{ texto: 'Descargar PDF', icono: 'fa-file-pdf', color: '#dc3545', onClick: () => {} }],
 *   });
 *   ErpDetalle.cargando('Detalle del Pago');   // muestra la ventana con "Cargando..." mientras llega la info
 *   ErpDetalle.cerrar();
 *
 * "valor" se muestra como texto (se escapa); vacío, null o undefined se muestra como "—".
 */
(function (window, document) {
    'use strict';

    const STYLE_ID = 'erp-detail-modal-style';
    let overlay = null;
    let alCerrar = null;

    function injectStyles() {
        if (document.getElementById(STYLE_ID)) return;
        const style = document.createElement('style');
        style.id = STYLE_ID;
        style.textContent = `
            .erp-det-overlay { position: fixed; inset: 0; background: rgba(0,0,0,.5); z-index: 30000; display: flex; align-items: center; justify-content: center; padding: 16px; animation: erpDetFade .2s ease; }
            @keyframes erpDetFade { from { opacity: 0; } to { opacity: 1; } }
            @keyframes erpDetIn { from { transform: translateY(-30px); opacity: 0; } to { transform: none; opacity: 1; } }
            .erp-det-box { background: #fff; border-radius: 10px; width: 100%; max-width: 900px; max-height: 90vh; display: flex; flex-direction: column;
                overflow: hidden; box-shadow: 0 20px 60px rgba(0,0,0,.35); animation: erpDetIn .25s ease; text-align: left; }
            .erp-det-head { background: linear-gradient(135deg, #083CAE, #1A4F8C); color: #fff; padding: 15px 20px; display: flex; align-items: center; justify-content: space-between; }
            .erp-det-head h5 { margin: 0; font-size: 16px; font-weight: 700; color: #fff; display: flex; align-items: center; gap: 8px; }
            .erp-det-head button { background: transparent; border: none; color: #fff; opacity: .85; font-size: 24px; line-height: 1; cursor: pointer; padding: 0 4px; }
            .erp-det-head button:hover { opacity: 1; }
            .erp-det-body { padding: 20px; overflow-y: auto; font-size: 13.5px; color: #495057; }
            .erp-det-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 15px 25px; }
            .erp-det-item label { display: block; font-size: 11px; text-transform: uppercase; letter-spacing: .5px; color: #6b7280; font-weight: 700; margin: 0 0 4px; }
            .erp-det-item .erp-det-val { font-size: 14px; color: #000; font-weight: 500; word-break: break-word; }
            .erp-det-item .erp-det-val.destacado { font-size: 16px; font-weight: 700; color: #083CAE; }
            .erp-det-item.completo { grid-column: span 2; }
            .erp-det-sec { margin-top: 20px; }
            .erp-det-sec h6 { margin: 0 0 10px; font-size: 13px; font-weight: 700; color: #083CAE; text-transform: uppercase; letter-spacing: .5px; border-bottom: 1px solid #e5e7eb; padding-bottom: 6px; }
            .erp-det-sec table { width: 100%; border-collapse: collapse; font-size: 13px; }
            .erp-det-sec th { background: #2378e1; color: #fff; padding: 6px 8px; text-align: left; }
            .erp-det-sec td { padding: 6px 8px; border-bottom: 1px solid #e5e7eb; }
            .erp-det-foot { padding: 12px 20px; background: #f8f9fa; display: flex; justify-content: flex-end; gap: 8px; border-top: 1px solid #e5e7eb; }
            .erp-det-foot button { border: none; border-radius: 6px; padding: 9px 18px; font-size: 14px; font-weight: 600; cursor: pointer; color: #fff; display: inline-flex; align-items: center; gap: 6px; }
            .erp-det-cargando { text-align: center; padding: 30px; color: #6c757d; }
            @media (max-width: 640px) { .erp-det-grid { grid-template-columns: 1fr; } .erp-det-item.completo { grid-column: span 1; } }
        `;
        document.head.appendChild(style);
    }

    const esc = (t) => { const d = document.createElement('div'); d.textContent = t; return d.innerHTML; };
    const vacio = (v) => v === null || v === undefined || String(v).trim() === '';

    function montar(titulo, icono, cuerpo, acciones) {
        injectStyles();
        cerrar(true);
        overlay = document.createElement('div');
        overlay.className = 'erp-det-overlay';
        overlay.innerHTML = `<div class="erp-det-box" role="dialog" aria-modal="true">
            <div class="erp-det-head"><h5><i class="fas ${esc(icono || 'fa-eye')}"></i> ${esc(titulo || 'Detalle')}</h5><button type="button" data-cerrar title="Cerrar">&times;</button></div>
            <div class="erp-det-body">${cuerpo}</div>
            <div class="erp-det-foot"></div></div>`;
        const pie = overlay.querySelector('.erp-det-foot');
        (acciones || []).forEach(a => {
            const b = document.createElement('button');
            b.type = 'button';
            b.style.background = a.color || '#083CAE';
            b.innerHTML = (a.icono ? `<i class="fas ${esc(a.icono)}"></i> ` : '') + esc(a.texto || '');
            b.addEventListener('click', () => a.onClick && a.onClick());
            pie.appendChild(b);
        });
        const btnCerrar = document.createElement('button');
        btnCerrar.type = 'button';
        btnCerrar.style.background = '#6c757d';
        btnCerrar.innerHTML = '<i class="fas fa-times"></i> Cerrar';
        btnCerrar.addEventListener('click', () => cerrar());
        pie.appendChild(btnCerrar);

        overlay.addEventListener('click', (e) => { if (e.target === overlay || e.target.closest('[data-cerrar]')) cerrar(); });
        document.addEventListener('keydown', onKey);
        document.body.appendChild(overlay);
        document.body.style.overflow = 'hidden';
    }

    function onKey(e) { if (e.key === 'Escape') cerrar(); }

    function abrir(opciones) {
        const o = opciones || {};
        const campos = (o.campos || []).filter(c => c && !c.oculto);
        const grid = campos.map(c => {
            const val = c.html !== undefined && !vacio(c.html) ? c.html : (vacio(c.valor) ? '—' : esc(String(c.valor)));
            return `<div class="erp-det-item${c.completo ? ' completo' : ''}"><label>${esc(c.label || '')}</label><div class="erp-det-val${c.destacado ? ' destacado' : ''}">${val}</div></div>`;
        }).join('');
        const secciones = (o.secciones || []).map(s => `<div class="erp-det-sec"><h6>${esc(s.titulo || '')}</h6>${s.html || ''}</div>`).join('');
        alCerrar = o.alCerrar || null;
        montar(o.titulo, o.icono, `<div class="erp-det-grid">${grid}</div>${secciones}`, o.acciones);
    }

    function cargando(titulo, icono) {
        montar(titulo, icono, '<div class="erp-det-cargando"><i class="fas fa-spinner fa-spin"></i> Cargando...</div>', []);
    }

    function error(titulo, mensaje) {
        montar(titulo, 'fa-exclamation-triangle', `<div class="erp-det-cargando" style="color:#dc3545;">${esc(mensaje || 'No se pudo cargar la información.')}</div>`, []);
    }

    function cerrar(silencioso) {
        if (!overlay) return;
        overlay.remove();
        overlay = null;
        document.removeEventListener('keydown', onKey);
        document.body.style.overflow = '';
        if (!silencioso && typeof alCerrar === 'function') { const f = alCerrar; alCerrar = null; f(); }
    }

    window.ErpDetalle = { abrir, cargando, error, cerrar };
})(window, document);
