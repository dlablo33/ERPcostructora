/**
 * Vista 3D de un desarrollo: manzanas con sus lotes (dos hileras espalda con espalda, calles entre manzanas),
 * cada lote con el color que le da el plano (estatus, prototipo o avance) y su casa según el avance de obra:
 *   - sin avance: solo el contorno de lo que se va a construir (preventa o lote solo);
 *   - en obra: obra negra a la altura del avance, con castillos;
 *   - terminada: la casa (el modelo GLB del prototipo si tiene, si no una casa con aplanado, ventanas y tinaco).
 * En modo edición las manzanas se arrastran y se giran; el acomodo se guarda por desarrollo.
 *
 *   const { VisorDesarrollo } = await import('/js/visor3d-desarrollo.js');
 *   const v = new VisorDesarrollo(el, lotes, { colores, prototipos, acomodo, alSeleccionar, alManzana });
 *   v.colorear(colores); v.seleccionar(id); v.editar(true); v.girar(); v.acomodoActual(); v.destruir();
 */
import {
    THREE, OrbitControls, CSS2DObject, ALTO_NIVEL, dimLote, crearRenderer, ambiente, matTextura, suelo, caja, mat,
    arbol, poste, ventana, cargarModelo, animar, puntoEnPlano, rayoDesde,
} from './visor3d-comun.js';
import { planoDesdeDatos } from './visor3d-inmueble.js';

const CALLE = 12;      // ancho de calle entre manzanas
const BANQUETA = 1.8;

export class VisorDesarrollo {
    constructor(el, lotes, opciones = {}) {
        this.el = el;
        this.lotes = lotes;
        this.colores = opciones.colores || {};
        this.prototipos = Object.fromEntries((opciones.prototipos || []).map(p => [p.id, p]));
        this.guardado = opciones.acomodo?.manzanas || {};
        this.alSeleccionar = opciones.alSeleccionar || (() => {});
        this.alManzana = opciones.alManzana || (() => {});
        this.piezas = {};   // id de lote → { suelo }
        this.bloques = {};  // nombre de manzana → { g, ancho, fondo, rot }
        this._editando = false;

        const { renderer, etiquetas, w, h } = crearRenderer(el);
        this.renderer = renderer; this.etiquetas = etiquetas;
        this.escena = new THREE.Scene();
        this.camara = new THREE.PerspectiveCamera(42, w / h, 0.5, 4000);
        this.controles = new OrbitControls(this.camara, this.renderer.domElement);
        this.controles.maxPolarAngle = Math.PI / 2.1;
        this.controles.enableDamping = true;

        this.construir();
        this._parar = animar(this);
        this._eventos();
    }

    /** Acomodo automático (o guardado): manzanas en filas, lotes en dos hileras por manzana. */
    acomodo() {
        const grupos = {};
        for (const l of this.lotes) (grupos[l.manzana || 'S/M'] ||= []).push(l);
        const manzanas = Object.entries(grupos).map(([nombre, items]) => {
            const mitad = Math.ceil(items.length / 2);
            const hileras = [items.slice(0, mitad), items.slice(mitad)].map(h => h.map(l => ({ l, ...dimLote(Number(l.m2_terreno) || 120) })));
            const ancho = Math.max(...hileras.map(h => h.reduce((s, x) => s + x.frente, 0)), 1);
            const fondos = hileras.map(h => h.length ? Math.max(...h.map(x => x.fondo)) : 0);
            return { nombre, hileras, ancho, fondos, fondo: fondos[0] + fondos[1] };
        });
        const area = manzanas.reduce((s, m) => s + (m.ancho + CALLE) * (m.fondo + CALLE), 0);
        const maxFila = Math.max(140, Math.sqrt(area) * 1.5);
        let x = 0, z = 0, altoFila = 0;
        for (const m of manzanas) {
            if (x > 0 && x + m.ancho > maxFila) { x = 0; z += altoFila + CALLE + 2 * BANQUETA; altoFila = 0; }
            // centro de la manzana (pivote para moverla y girarla)
            m.cx = x + m.ancho / 2; m.cz = z + m.fondo / 2; m.rot = 0;
            x += m.ancho + CALLE + 2 * BANQUETA;
            altoFila = Math.max(altoFila, m.fondo);
            const g = this.guardado[m.nombre];
            if (g && Number.isFinite(+g.x) && Number.isFinite(+g.z)) { m.cx = +g.x; m.cz = +g.z; m.rot = ((+g.rot || 0) % 360 + 360) % 360; }
        }
        return manzanas;
    }

    construir() {
        const manzanas = this.acomodo();
        this.mats = {
            banqueta: (w, d) => matTextura('banqueta', w, d, 1.5), muro: matTextura('aplanado', 8, 6, 2), pretil: mat('#ebe5da'),
            obra: matTextura('concreto', 6, 6, 1.5, { color: '#b9b2a6' }), castillo: mat('#8d877d'), azotea: matTextura('azotea', 8, 10, 2),
            fantasma: new THREE.MeshBasicMaterial({ color: '#334155', transparent: true, opacity: 0.1, depthWrite: false }),
            linea: new THREE.LineBasicMaterial({ color: '#334155', transparent: true, opacity: 0.45 }),
            guarnicion: mat('#9ca3af'), tinaco: mat('#111827', { roughness: 0.5 }),
        };
        this.clicables = [];
        this.conNumero = this.lotes.length <= 200;
        for (const m of manzanas) this.manzana(m);
        this.ajustarSuelo(true);
    }

    manzana(m) {
        const bloque = new THREE.Group();
        bloque.position.set(m.cx, 0, m.cz);
        bloque.rotation.y = THREE.MathUtils.degToRad(m.rot);
        bloque.userData.manzana = m.nombre;
        this.escena.add(bloque);
        const dentro = new THREE.Group();
        dentro.position.set(-m.ancho / 2, 0, -m.fondo / 2);
        bloque.add(dentro);
        this.bloques[m.nombre] = { g: bloque, ancho: m.ancho, fondo: m.fondo, rot: m.rot };

        // Banqueta con guarnición alrededor de la manzana; árboles y postes en la banqueta
        const W = m.ancho + 2 * BANQUETA, D = m.fondo + 2 * BANQUETA;
        const plato = caja(W, 0.16, D, m.ancho / 2, 0.08, m.fondo / 2, this.mats.banqueta(W, D), dentro, false);
        plato.userData.esPlato = true;
        this.clicables.push(plato);
        for (const [w, d, x, z] of [[W + 0.2, 0.2, m.ancho / 2, -BANQUETA], [W + 0.2, 0.2, m.ancho / 2, m.fondo + BANQUETA], [0.2, D, -BANQUETA, m.fondo / 2], [0.2, D, m.ancho + BANQUETA, m.fondo / 2]])
            caja(w, 0.2, d, x, 0.1, z, this.mats.guarnicion, dentro, false);
        let k = 0;
        for (let x = 4; x < m.ancho - 2; x += 11) {
            arbol(x, -BANQUETA * 0.55, dentro, k++, 0.75);
            arbol(m.ancho - x, m.fondo + BANQUETA * 0.55, dentro, k++, 0.75);
        }
        poste(-BANQUETA * 0.6, -BANQUETA * 0.6, dentro, Math.PI * 0.75);
        poste(m.ancho + BANQUETA * 0.6, m.fondo + BANQUETA * 0.6, dentro, -Math.PI * 0.25);

        const div = document.createElement('div');
        div.style.cssText = 'font:700 12px system-ui,sans-serif;color:#f8fafc;background:rgba(15,23,42,.78);padding:2px 9px;border-radius:999px;white-space:nowrap';
        div.textContent = 'Manzana ' + m.nombre;
        const et = new CSS2DObject(div);
        et.position.set(m.ancho / 2, 0.6, -BANQUETA - CALLE / 2);
        dentro.add(et);
        this.bloques[m.nombre].etiqueta = div;

        m.hileras.forEach((hilera, k) => {
            let x = 0;
            for (const { l, frente, fondo } of hilera) {
                const g = new THREE.Group();
                // Hilera de enfrente: frente hacia −z; la de atrás, girada, con frente hacia +z
                if (k === 0) g.position.set(x, 0, 0);
                else { g.position.set(x + frente, 0, m.fondo); g.rotation.y = Math.PI; }
                g.userData.loteId = l.id;
                dentro.add(g);
                this.lote(g, l, frente, fondo);
                this.clicables.push(g);
                x += frente;
            }
        });
    }

    /** Asfalto que cubre todas las manzanas con su calle alrededor, y pasto más allá. */
    ajustarSuelo(primera = false) {
        const caja3 = new THREE.Box3();
        for (const b of Object.values(this.bloques)) caja3.expandByObject(b.g);
        const min = caja3.min, max = caja3.max;
        const x0 = min.x - CALLE, x1 = max.x + CALLE, z0 = min.z - CALLE, z1 = max.z + CALLE;
        const cx = (x0 + x1) / 2, cz = (z0 + z1) / 2, tam = Math.max(x1 - x0, z1 - z0);
        if (this.asfalto) { this.escena.remove(this.asfalto, this.pasto); this.asfalto.geometry.dispose(); this.pasto.geometry.dispose(); }
        this.pasto = suelo(tam * 4, tam * 4, cx, -0.03, cz, matTextura('pasto', tam * 4, tam * 4, 4), this.escena);
        this.asfalto = suelo(x1 - x0, z1 - z0, cx, -0.005, cz, matTextura('asfalto', x1 - x0, z1 - z0, 4), this.escena);
        if (primera) {
            this.centro = new THREE.Vector3(cx, 0, cz);
            this.tam = tam;
            this.sol = ambiente(this.renderer, this.escena, this.centro, tam, 4000);
            this.vistaGeneral();
        }
    }

    lote(g, l, frente, fondo) {
        const color = this.colores[l.id] || '#cbd5e1';
        const piso = suelo(frente - 0.25, fondo - 0.25, frente / 2, 0.175, fondo / 2, new THREE.MeshStandardMaterial({ color, roughness: 0.95 }), g);
        // Pasto del lote sobre el color, dejando una franja de color visible como contorno
        suelo(frente - 0.9, fondo - 0.9, frente / 2, 0.18, fondo / 2, matTextura('pasto', frente, fondo, 2.5), g);
        const pieza = { suelo: piso, g };
        this.piezas[l.id] = pieza;

        if (this.conNumero) {
            const div = document.createElement('div');
            div.style.cssText = 'font:600 10px system-ui,sans-serif;color:#0f172a;background:rgba(255,255,255,.85);padding:0 4px;border-radius:4px';
            div.textContent = l.lote || '•';
            const et = new CSS2DObject(div);
            et.position.set(frente / 2, 0.5, 1.2);
            g.add(et);
        }

        const m2c = Number(l.m2_construccion) || 0;
        if (!m2c) return;
        const plano = planoDesdeDatos({ tipo: 'casa', m2_terreno: l.m2_terreno || 120, m2_construccion: m2c, niveles: l.niveles, estacionamientos: l.estacionamientos ?? 1 });
        const c = plano.casa;
        if (!c) return;
        const alto = c.niveles * ALTO_NIVEL;
        const avance = Math.max(0, Math.min(100, Number(l.avance) || 0));
        const terminada = avance >= 100 || (avance === 0 && ['vendido', 'escriturado', 'entregado'].includes(l.estatus) && l.obra_terminada);
        const x = c.x0 + c.ancho / 2, z = c.z0 + c.fondo / 2, y0 = 0.19;
        if (c.estac > 0) suelo(Math.min(c.ancho, 3), c.z0 - 0.3, c.x0 + 1.5, 0.19, c.z0 / 2 + 0.15, matTextura('concreto', 3, c.z0, 2), g);

        if (!terminada && avance === 0) {
            const geo = new THREE.BoxGeometry(c.ancho, alto, c.fondo);
            const fantasma = new THREE.Mesh(geo, this.mats.fantasma);
            fantasma.position.set(x, y0 + alto / 2, z);
            const aristas = new THREE.LineSegments(new THREE.EdgesGeometry(geo), this.mats.linea);
            aristas.position.copy(fantasma.position);
            g.add(fantasma, aristas);
            return;
        }
        if (!terminada) {
            // Obra negra: losa de cimentación, muros a la altura del avance y castillos que sobresalen
            const h = Math.max(0.3, alto * avance / 100);
            caja(c.ancho + 0.2, 0.2, c.fondo + 0.2, x, y0 + 0.1, z, this.mats.obra, g);
            caja(c.ancho, h, c.fondo, x, y0 + h / 2, z, this.mats.obra, g);
            for (const [cx, cz] of [[c.x0, c.z0], [c.x0 + c.ancho, c.z0], [c.x0, c.z0 + c.fondo], [c.x0 + c.ancho, c.z0 + c.fondo], [x, c.z0], [x, c.z0 + c.fondo]])
                caja(0.2, Math.min(alto, h + 1.2), 0.2, cx, y0 + Math.min(alto, h + 1.2) / 2, cz, this.mats.castillo, g);
            return;
        }
        const proto = this.prototipos[l.prototipo_id];
        if (proto?.modelo) {
            cargarModelo(proto.modelo.url, proto.modelo.giro, c.ancho).then(({ objeto, tam }) => {
                const retiro = Math.max(0.5, Math.min(c.z0, fondo - tam.z - 0.5));
                objeto.position.set(frente / 2, y0, retiro + tam.z / 2);
                g.add(objeto);
            }).catch(e => { console.error(e); this.casaSimple(g, c, alto, x, z, y0, proto); });
            return;
        }
        this.casaSimple(g, c, alto, x, z, y0, proto);
    }

    casaSimple(g, c, alto, x, z, y0, proto) {
        caja(c.ancho, alto, c.fondo, x, y0 + alto / 2, z, this.mats.muro, g);
        caja(c.ancho + 0.2, 0.15, c.fondo + 0.2, x, y0 + alto + 0.075, z, this.mats.pretil, g);
        caja(c.ancho + 0.2, 0.5, 0.12, x, y0 + alto + 0.4, c.z0 - 0.04, this.mats.pretil, g);
        suelo(c.ancho - 0.2, c.fondo - 0.2, x, y0 + alto + 0.16, z, this.mats.azotea, g);
        const t = new THREE.Mesh(this._geoTinaco ||= new THREE.CylinderGeometry(0.5, 0.5, 1.1, 14), this.mats.tinaco);
        t.position.set(c.x0 + c.ancho * 0.75, y0 + alto + 0.7, c.z0 + c.fondo * 0.7); t.castShadow = true;
        g.add(t);
        // Acento de fachada con el color del prototipo, puerta y ventanas por nivel
        if (proto?.color) caja(Math.min(2.2, c.ancho * 0.3), alto, 0.06, c.x0 + c.ancho - Math.min(2.2, c.ancho * 0.3) / 2, y0 + alto / 2, c.z0 - 0.03, mat(proto.color, { roughness: 0.7 }), g);
        caja(0.95, 2.1, 0.06, c.x0 + 1.2, y0 + 1.05, c.z0 - 0.04, mat('#6b3f22', { roughness: 0.6 }), g);
        const n = Math.max(1, Math.floor((c.ancho - 1) / 2.6));
        for (let i = 0; i < c.niveles; i++) {
            for (let k = 0; k < n; k++) {
                const vx = c.x0 + 1 + (k + 0.5) * (c.ancho - 1) / n;
                if (i === 0 && Math.abs(vx - (c.x0 + 1.2)) < 1.2) continue;
                ventana(Math.min(1.4, (c.ancho - 1) / n * 0.55), 1.2, vx, y0 + i * ALTO_NIVEL + 1.6, c.z0 - 0.06, g);
            }
        }
    }

    /** Cambia los colores de los lotes sin volver a armar la escena. */
    colorear(colores) {
        this.colores = colores;
        for (const [id, p] of Object.entries(this.piezas)) p.suelo.material.color.set(colores[id] || '#cbd5e1');
    }

    seleccionar(id) {
        for (const [k, p] of Object.entries(this.piezas)) {
            const sel = String(k) === String(id);
            p.suelo.material.emissive.set(sel ? '#ffffff' : '#000000');
            p.suelo.material.emissiveIntensity = sel ? 0.5 : 0;
            p.suelo.position.y = sel ? 0.3 : 0.175;
        }
    }

    vistaGeneral() {
        const t = this.tam;
        this.controles.target.copy(this.centro);
        this.camara.position.set(this.centro.x + t * 0.4, t * 0.75, this.centro.z - t * 0.9);
        this.controles.update();
    }

    // ------------------------------------------------------------------ edición del acomodo

    editar(activo) {
        this._editando = activo;
        this.manzanaSel = null;
        this.marcarManzana();
        if (activo) {
            // Vista casi cenital para acomodar
            this.controles.target.copy(this.centro);
            this.camara.position.set(this.centro.x, this.tam * 1.25, this.centro.z - this.tam * 0.25);
            this.controles.update();
        }
        this.alManzana(null);
    }

    marcarManzana() {
        for (const [nombre, b] of Object.entries(this.bloques)) {
            const s = this._editando && nombre === this.manzanaSel;
            b.etiqueta.style.background = s ? '#2563eb' : (this._editando ? 'rgba(37,99,235,.55)' : 'rgba(15,23,42,.78)');
            b.etiqueta.style.outline = s ? '2px solid #fff' : '';
        }
    }

    /** Gira la manzana elegida 90° sobre su centro. */
    girar() {
        const b = this.bloques[this.manzanaSel];
        if (!b) return;
        b.rot = (b.rot + 90) % 360;
        b.g.rotation.y = THREE.MathUtils.degToRad(b.rot);
        this.ajustarSuelo();
        this.alManzana({ nombre: this.manzanaSel, rot: b.rot, cambio: true });
    }

    /** { manzanas: { A: { x, z, rot } } } con el centro de cada manzana en metros. */
    acomodoActual() {
        return { manzanas: Object.fromEntries(Object.entries(this.bloques).map(([n, b]) => [n, { x: Math.round(b.g.position.x * 10) / 10, z: Math.round(b.g.position.z * 10) / 10, rot: b.rot }])) };
    }

    _manzanaDe(o) { while (o && o.userData.manzana === undefined) o = o.parent; return o?.userData.manzana; }

    _eventos() {
        const el = this.renderer.domElement;
        let abajo = null, arrastre = null;
        this._down = (e) => {
            abajo = [e.clientX, e.clientY];
            if (!this._editando) return;
            const hit = rayoDesde(e, this.renderer, this.camara).intersectObjects(this.clicables, true)[0];
            const nombre = hit && this._manzanaDe(hit.object);
            if (!nombre) return;
            const p = puntoEnPlano(e, this.renderer, this.camara, 0);
            const b = this.bloques[nombre];
            arrastre = { nombre, dx: b.g.position.x - p.x, dz: b.g.position.z - p.z };
            this.manzanaSel = nombre;
            this.marcarManzana();
            this.controles.enabled = false;
            el.setPointerCapture(e.pointerId);
            el.style.cursor = 'grabbing';
        };
        this._move = (e) => {
            if (!arrastre) return;
            const p = puntoEnPlano(e, this.renderer, this.camara, 0);
            if (!p) return;
            const b = this.bloques[arrastre.nombre];
            // Pasos de medio metro
            b.g.position.x = Math.round((p.x + arrastre.dx) * 2) / 2;
            b.g.position.z = Math.round((p.z + arrastre.dz) * 2) / 2;
        };
        this._up = (e) => {
            if (arrastre) {
                const movido = abajo && Math.hypot(e.clientX - abajo[0], e.clientY - abajo[1]) > 5;
                const nombre = arrastre.nombre;
                arrastre = null;
                this.controles.enabled = true;
                el.style.cursor = '';
                if (movido) this.ajustarSuelo();
                this.alManzana({ nombre, rot: this.bloques[nombre].rot, cambio: movido });
                return;
            }
            if (this._editando || !abajo || Math.hypot(e.clientX - abajo[0], e.clientY - abajo[1]) > 5) return;
            const hit = rayoDesde(e, this.renderer, this.camara).intersectObjects(this.clicables.filter(o => !o.userData.esPlato), true)[0];
            let o = hit?.object;
            while (o && o.userData.loteId === undefined) o = o.parent;
            const id = o?.userData.loteId ?? null;
            this.seleccionar(id);
            this.alSeleccionar(id === null ? null : this.lotes.find(l => l.id === id));
        };
        el.addEventListener('pointerdown', this._down);
        el.addEventListener('pointermove', this._move);
        el.addEventListener('pointerup', this._up);
    }

    destruir() {
        this._parar?.();
        const el = this.renderer.domElement;
        el.removeEventListener('pointerdown', this._down);
        el.removeEventListener('pointermove', this._move);
        el.removeEventListener('pointerup', this._up);
        this.controles.dispose();
        this.escena.traverse(o => { o.geometry?.dispose(); });
        this.renderer.dispose();
        el.remove();
        this.etiquetas.domElement.remove();
    }
}
