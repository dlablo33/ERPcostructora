/**
 * Vista 3D de un desarrollo: manzanas con sus lotes (dos hileras espalda con espalda, calles entre manzanas),
 * cada lote con el color que le da el plano (estatus, prototipo o avance) y su casa según el avance de obra:
 *   - sin avance: solo el contorno de lo que se va a construir (preventa o lote solo);
 *   - en obra: volumen gris a la altura del avance;
 *   - terminada: la casa (el modelo GLB del prototipo si tiene, si no un volumen con azotea y ventanas).
 *
 *   const { VisorDesarrollo } = await import('/js/visor3d-desarrollo.js');
 *   const v = new VisorDesarrollo(el, lotes, { colores: { [id]: '#hex' }, prototipos, alSeleccionar: (lote|null) => {} });
 *   v.colorear({ [id]: '#hex' });  v.seleccionar(id);  v.destruir();
 */
import { THREE, OrbitControls, CSS2DRenderer, CSS2DObject, dimLote, planoDesdeDatos, cargarModelo, ALTO_NIVEL_M } from './visor3d-inmueble.js';

const CALLE = 12;      // ancho de calle entre manzanas
const BANQUETA = 1.5;

export class VisorDesarrollo {
    constructor(el, lotes, opciones = {}) {
        this.el = el;
        this.lotes = lotes;
        this.colores = opciones.colores || {};
        this.prototipos = Object.fromEntries((opciones.prototipos || []).map(p => [p.id, p]));
        this.alSeleccionar = opciones.alSeleccionar || (() => {});
        this.piezas = {};   // id de lote → { suelo, casa }

        const w = el.clientWidth || 900, h = el.clientHeight || 560;
        this.renderer = new THREE.WebGLRenderer({ antialias: true });
        this.renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
        this.renderer.setSize(w, h);
        this.renderer.shadowMap.enabled = true;
        this.renderer.shadowMap.type = THREE.PCFSoftShadowMap;
        el.appendChild(this.renderer.domElement);
        this.etiquetas = new CSS2DRenderer();
        this.etiquetas.setSize(w, h);
        Object.assign(this.etiquetas.domElement.style, { position: 'absolute', top: '0', left: '0', pointerEvents: 'none' });
        el.appendChild(this.etiquetas.domElement);

        this.escena = new THREE.Scene();
        this.escena.background = new THREE.Color('#e8eef5');
        this.camara = new THREE.PerspectiveCamera(42, w / h, 0.5, 3000);
        this.controles = new OrbitControls(this.camara, this.renderer.domElement);
        this.controles.maxPolarAngle = Math.PI / 2.1;
        this.controles.enableDamping = true;

        this.escena.add(new THREE.HemisphereLight('#ffffff', '#8a9a7a', 1.6));
        this.sol = new THREE.DirectionalLight('#ffffff', 2.0);
        this.sol.castShadow = true;
        this.sol.shadow.mapSize.set(4096, 4096);
        this.sol.shadow.bias = -0.0005;
        this.sol.shadow.normalBias = 0.05;
        this.escena.add(this.sol, this.sol.target);

        this.construir();

        // Clic sobre un lote (sin contar los arrastres para girar)
        this.rayo = new THREE.Raycaster();
        this._abajo = null;
        this._down = (e) => { this._abajo = [e.clientX, e.clientY]; };
        this._up = (e) => {
            if (!this._abajo || Math.hypot(e.clientX - this._abajo[0], e.clientY - this._abajo[1]) > 5) return;
            const r = this.renderer.domElement.getBoundingClientRect();
            this.rayo.setFromCamera(new THREE.Vector2((e.clientX - r.left) / r.width * 2 - 1, -(e.clientY - r.top) / r.height * 2 + 1), this.camara);
            const hit = this.rayo.intersectObjects(this.clicables, true)[0];
            let o = hit?.object;
            while (o && o.userData.loteId === undefined) o = o.parent;
            const id = o?.userData.loteId ?? null;
            this.seleccionar(id);
            this.alSeleccionar(id === null ? null : this.lotes.find(l => l.id === id));
        };
        this.renderer.domElement.addEventListener('pointerdown', this._down);
        this.renderer.domElement.addEventListener('pointerup', this._up);

        this._loop = () => {
            this._raf = requestAnimationFrame(this._loop);
            this.controles.update();
            this.renderer.render(this.escena, this.camara);
            this.etiquetas.render(this.escena, this.camara);
        };
        this._loop();
        this._ro = new ResizeObserver(() => {
            const w = this.el.clientWidth, h = this.el.clientHeight;
            if (!w || !h) return;
            this.camara.aspect = w / h; this.camara.updateProjectionMatrix();
            this.renderer.setSize(w, h); this.etiquetas.setSize(w, h);
        });
        this._ro.observe(el);
    }

    mat(color, extra = {}) { return new THREE.MeshStandardMaterial({ color, roughness: 0.9, ...extra }); }

    caja(w, h, d, x, y, z, mat, padre) {
        const m = new THREE.Mesh(new THREE.BoxGeometry(w, h, d), mat);
        m.position.set(x, y, z);
        m.castShadow = true; m.receiveShadow = true;
        padre.add(m);
        return m;
    }

    /** Acomodo: manzanas en filas (con salto cuando la fila se hace muy ancha), lotes en dos hileras por manzana. */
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
            m.x = x; m.z = z;
            x += m.ancho + CALLE + 2 * BANQUETA;
            altoFila = Math.max(altoFila, m.fondo);
        }
        return manzanas;
    }

    construir() {
        const manzanas = this.acomodo();
        const minX = -CALLE, minZ = -CALLE;
        const maxX = Math.max(...manzanas.map(m => m.x + m.ancho)) + CALLE;
        const maxZ = Math.max(...manzanas.map(m => m.z + m.fondo)) + CALLE;
        const cx = (minX + maxX) / 2, cz = (minZ + maxZ) / 2, tam = Math.max(maxX - minX, maxZ - minZ);
        this.centro = new THREE.Vector3(cx, 0, cz);
        this.tam = tam;

        // Pasto alrededor y asfalto del desarrollo
        this.caja(tam * 3, 0.02, tam * 3, cx, -0.03, cz, this.mat('#cfd6cc'), this.escena);
        this.caja(maxX - minX, 0.03, maxZ - minZ, cx, -0.01, cz, this.mat('#555b66'), this.escena);

        this.mats = {
            banqueta: this.mat('#d6d3cd'), muro: this.mat('#f2ede4'), losa: this.mat('#e4e0d8'), obra: this.mat('#a8a29e'),
            vidrio: this.mat('#5b7fa6', { roughness: 0.2, metalness: 0.3 }),
            fantasma: new THREE.MeshBasicMaterial({ color: '#334155', transparent: true, opacity: 0.12, depthWrite: false }),
            linea: new THREE.LineBasicMaterial({ color: '#334155', transparent: true, opacity: 0.45 }),
        };
        this.clicables = [];
        const conNumero = this.lotes.length <= 200;

        for (const m of manzanas) {
            const bloque = new THREE.Group();
            bloque.position.set(m.x, 0, m.z);
            this.escena.add(bloque);
            this.caja(m.ancho + 2 * BANQUETA, 0.14, m.fondo + 2 * BANQUETA, m.ancho / 2, 0.07, m.fondo / 2, this.mats.banqueta, bloque);
            // Nombre de la manzana sobre la calle de enfrente
            const div = document.createElement('div');
            div.style.cssText = 'font:700 12px system-ui,sans-serif;color:#f8fafc;background:rgba(15,23,42,.75);padding:2px 8px;border-radius:999px;white-space:nowrap';
            div.textContent = 'Manzana ' + m.nombre;
            const et = new CSS2DObject(div);
            et.position.set(m.ancho / 2, 0.5, -BANQUETA - CALLE / 2);
            bloque.add(et);

            m.hileras.forEach((hilera, k) => {
                let x = 0;
                for (const { l, frente, fondo } of hilera) {
                    const g = new THREE.Group();
                    // Hilera de enfrente: frente hacia −z; la de atrás, girada, con frente hacia +z
                    if (k === 0) g.position.set(x, 0, 0);
                    else { g.position.set(x + frente, 0, m.fondo); g.rotation.y = Math.PI; }
                    g.userData.loteId = l.id;
                    bloque.add(g);
                    this.lote(g, l, frente, fondo, conNumero);
                    this.clicables.push(g);
                    x += frente;
                }
            });
        }

        const s = tam * 0.75;
        this.sol.position.set(cx + tam * 0.4, tam * 0.9, cz - tam * 0.5);
        this.sol.target.position.copy(this.centro);
        Object.assign(this.sol.shadow.camera, { left: -s, right: s, top: s, bottom: -s, near: 1, far: tam * 3 });
        this.sol.shadow.camera.updateProjectionMatrix();
        this.vistaGeneral();
    }

    lote(g, l, frente, fondo, conNumero) {
        const color = this.colores[l.id] || '#cbd5e1';
        const suelo = this.caja(frente - 0.2, 0.1, fondo - 0.2, frente / 2, 0.17, fondo / 2, this.mat(color), g);
        const pieza = { suelo, g };
        this.piezas[l.id] = pieza;

        if (conNumero) {
            const div = document.createElement('div');
            div.style.cssText = 'font:600 10px system-ui,sans-serif;color:#0f172a;background:rgba(255,255,255,.8);padding:0 4px;border-radius:4px';
            div.textContent = l.lote || '•';
            const et = new CSS2DObject(div);
            et.position.set(frente / 2, 0.4, 1.2);
            g.add(et);
            pieza.etiqueta = et;
        }

        const m2c = Number(l.m2_construccion) || 0;
        if (!m2c) return;
        const plano = planoDesdeDatos({ tipo: 'casa', m2_terreno: l.m2_terreno || 120, m2_construccion: m2c, niveles: l.niveles, estacionamientos: l.estacionamientos ?? 1 });
        const c = plano.casa;
        if (!c) return;
        const alto = c.niveles * ALTO_NIVEL_M;
        const avance = Math.max(0, Math.min(100, Number(l.avance) || 0));
        const terminada = avance >= 100 || (avance === 0 && ['vendido', 'escriturado', 'entregado'].includes(l.estatus) && l.obra_terminada);
        const x = c.x0 + c.ancho / 2, z = c.z0 + c.fondo / 2, y0 = 0.22;

        if (!terminada && avance === 0) {
            // Por construir: volumen transparente con aristas
            const geo = new THREE.BoxGeometry(c.ancho, alto, c.fondo);
            const fantasma = new THREE.Mesh(geo, this.mats.fantasma);
            fantasma.position.set(x, y0 + alto / 2, z);
            const aristas = new THREE.LineSegments(new THREE.EdgesGeometry(geo), this.mats.linea);
            aristas.position.copy(fantasma.position);
            g.add(fantasma, aristas);
            return;
        }
        if (!terminada) {
            const h = Math.max(0.3, alto * avance / 100);
            this.caja(c.ancho, h, c.fondo, x, y0 + h / 2, z, this.mats.obra, g);
            return;
        }
        const proto = this.prototipos[l.prototipo_id];
        if (proto?.modelo) {
            cargarModelo(proto.modelo.url, proto.modelo.giro, c.ancho).then(({ objeto, tam }) => {
                const retiro = Math.max(0.5, Math.min(c.z0, fondo - tam.z - 0.5));
                objeto.position.set(frente / 2, y0, retiro + tam.z / 2);
                g.add(objeto);
            }).catch(e => { console.error(e); this.casaSimple(g, c, alto, x, z, y0); });
            return;
        }
        this.casaSimple(g, c, alto, x, z, y0);
    }

    casaSimple(g, c, alto, x, z, y0) {
        this.caja(c.ancho, alto, c.fondo, x, y0 + alto / 2, z, this.mats.muro, g);
        this.caja(c.ancho + 0.3, 0.2, c.fondo + 0.3, x, y0 + alto + 0.1, z, this.mats.losa, g);
        // Ventanas de fachada por nivel
        const n = Math.max(1, Math.floor(c.ancho / 2.6));
        for (let i = 0; i < c.niveles; i++) {
            for (let k = 0; k < n; k++) {
                this.caja(Math.min(1.4, c.ancho / n * 0.55), 1.2, 0.06, c.x0 + (k + 0.5) * c.ancho / n, y0 + i * ALTO_NIVEL_M + 1.6, c.z0 - 0.03, this.mats.vidrio, g);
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
            p.suelo.material.emissiveIntensity = sel ? 0.35 : 0;
            p.suelo.scale.y = sel ? 4 : 1;
        }
    }

    /** Lleva la cámara a un lote. */
    enfocar(id) {
        const p = this.piezas[id];
        if (!p) return;
        const pos = new THREE.Vector3();
        p.suelo.getWorldPosition(pos);
        this.controles.target.copy(pos);
        this.camara.position.set(pos.x + 18, 22, pos.z - 26);
        this.controles.update();
    }

    vistaGeneral() {
        const t = this.tam;
        this.controles.target.copy(this.centro);
        this.camara.position.set(this.centro.x + t * 0.4, t * 0.8, this.centro.z - t * 0.95);
        this.controles.update();
    }

    destruir() {
        cancelAnimationFrame(this._raf);
        this._ro?.disconnect();
        this.renderer.domElement.removeEventListener('pointerdown', this._down);
        this.renderer.domElement.removeEventListener('pointerup', this._up);
        this.controles.dispose();
        this.escena.traverse(o => { o.geometry?.dispose(); });
        this.renderer.dispose();
        this.renderer.domElement.remove();
        this.etiquetas.domElement.remove();
    }
}
