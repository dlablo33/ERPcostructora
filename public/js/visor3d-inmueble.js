/**
 * Vista 3D aproximada de un inmueble a partir de sus datos (m² de terreno y construcción, niveles,
 * recámaras, baños y estacionamientos). No lee un plano real: arma un plano tipo y lo levanta en 3D.
 *
 *   const { Visor3D, planoDesdeDatos } = await import('/js/visor3d-inmueble.js');
 *   const v = new Visor3D(elemento, datos, { color: '#16a34a', modelo: { url, giro }, alListo: (info) => {} });
 *   (con modelo, la casa es el GLB del prototipo en lugar del plano tipo)
 *   v.modo('interior', 0);  // 'exterior' | 'interior', nivel (índice) o null = todos
 *   v.destruir();
 *
 * Ejes: x a lo ancho del frente (0 → frente), z de la calle (0) hacia el fondo del lote; y hacia arriba. Metros.
 */
import * as THREE from 'https://cdn.jsdelivr.net/npm/three@0.170.0/+esm';
import { OrbitControls } from 'https://cdn.jsdelivr.net/npm/three@0.170.0/examples/jsm/controls/OrbitControls.js/+esm';
import { CSS2DRenderer, CSS2DObject } from 'https://cdn.jsdelivr.net/npm/three@0.170.0/examples/jsm/renderers/CSS2DRenderer.js/+esm';
import { GLTFLoader } from 'https://cdn.jsdelivr.net/npm/three@0.170.0/examples/jsm/loaders/GLTFLoader.js/+esm';
import { DRACOLoader } from 'https://cdn.jsdelivr.net/npm/three@0.170.0/examples/jsm/loaders/DRACOLoader.js/+esm';

export { THREE, OrbitControls, CSS2DRenderer, CSS2DObject };

const ALTO_NIVEL = 2.8;
const MURO_EXT = 0.2;
const MURO_INT = 0.1;

export const ALTO_NIVEL_M = ALTO_NIVEL;

/** Lote tipo de fraccionamiento: fondo ≈ 2.4 veces el frente (frente entre 6 y 30 m). */
export function dimLote(m2) {
    const frente = Math.min(30, Math.max(6, Math.sqrt(m2 / 2.4)));
    return { frente, fondo: m2 / frente };
}

const modelos = new Map();
let cargador = null;
/**
 * Carga un GLB una vez por url (con soporte de compresión Draco) y lo deja listo para colocar: escala en metros
 * (si sus medidas no parecen metros, se ajusta a `anchoObjetivo`), girado, con la base en y = 0 y centrado en x/z.
 * Regresa un clon nuevo en cada llamada (comparte geometrías y materiales).
 */
export async function cargarModelo(url, giro = 0, anchoObjetivo = 8) {
    if (!cargador) {
        cargador = new GLTFLoader();
        const draco = new DRACOLoader();
        draco.setDecoderPath('https://www.gstatic.com/draco/versioned/decoders/1.5.7/');
        cargador.setDRACOLoader(draco);
    }
    if (!modelos.has(url)) modelos.set(url, cargador.loadAsync(url).then(g => g.scene));
    const base = await modelos.get(url);
    const raiz = new THREE.Group();
    const m = base.clone(true);
    // El frente de un glTF suele ver hacia +Z; aquí la calle está hacia −Z, por eso el giro base es 180°.
    m.rotation.y = THREE.MathUtils.degToRad(180 + (Number(giro) || 0));
    raiz.add(m);
    let caja = new THREE.Box3().setFromObject(raiz);
    const tam = caja.getSize(new THREE.Vector3());
    const mayor = Math.max(tam.x, tam.z);
    let escala = 1;
    if (!(mayor >= 3 && mayor <= 80)) escala = anchoObjetivo / (mayor || 1);   // probablemente en cm, mm o pulgadas
    m.scale.multiplyScalar(escala);
    caja = new THREE.Box3().setFromObject(raiz);
    const c = caja.getCenter(new THREE.Vector3());
    m.position.x -= c.x; m.position.z -= c.z; m.position.y -= caja.min.y;
    m.traverse(o => { if (o.isMesh) { o.castShadow = true; o.receiveShadow = true; } });
    return { objeto: raiz, tam: new THREE.Box3().setFromObject(raiz).getSize(new THREE.Vector3()), escala };
}

const num = (v) => { const n = Number(v); return Number.isFinite(n) && n > 0 ? n : 0; };
const r1 = (v) => Math.round(v * 10) / 10;

/** Plano tipo calculado con los datos del inmueble. */
export function planoDesdeDatos(d) {
    const supuestos = [];
    const tipo = d.tipo || 'casa';
    let m2c = num(d.m2_construccion);
    let m2t = num(d.m2_terreno);
    const conCasa = m2c > 0 && !['lote', 'terreno'].includes(tipo);

    if (!m2t) {
        m2t = conCasa ? Math.max(90, Math.round(m2c * 1.4)) : 120;
        supuestos.push(`Sin m² de terreno: se supuso un lote de ${m2t} m².`);
    }
    const { frente, fondo } = dimLote(m2t);
    const plano = { lote: { frente, fondo, m2: m2t }, casa: null, niveles: [], supuestos };
    if (!conCasa) {
        if (!['lote', 'terreno'].includes(tipo)) supuestos.push('Sin m² de construcción: se muestra solo el terreno.');
        return plano;
    }

    let niveles = Math.round(num(d.niveles));
    if (!niveles) {
        niveles = m2c > m2t * 0.75 ? 2 : 1;
        supuestos.push(`Sin número de niveles: se supusieron ${niveles}.`);
    }
    niveles = Math.min(3, Math.max(1, niveles));

    const estac = Math.round(num(d.estacionamientos));
    const retiroFrente = estac > 0 ? 5.5 : 2;
    const lateral = frente >= 10 ? 1 : 0;
    const ancho = frente - 2 * lateral;
    const fondoMax = Math.max(4, fondo - retiroFrente - 1.5);   // deja patio al fondo
    let huella = m2c / niveles;
    let fondoCasa = huella / ancho;
    if (fondoCasa > fondoMax) {
        fondoCasa = fondoMax;
        supuestos.push(`La construcción no cabía en ${niveles} nivel(es) con cochera y patio: se recortó la huella a ${r1(ancho * fondoCasa)} m² por nivel.`);
        huella = ancho * fondoCasa;
    }
    if (fondoCasa < 4) fondoCasa = Math.min(4, fondoMax);
    const casa = { x0: lateral, z0: retiroFrente, ancho, fondo: fondoCasa, niveles, estac };
    plano.casa = casa;

    let rec = Math.round(num(d.recamaras));
    if (!rec) { rec = Math.max(1, Math.round(m2c / 45)); supuestos.push(`Sin recámaras: se supusieron ${rec}.`); }
    let banos = num(d.banos);
    if (!banos) { banos = Math.max(1, Math.ceil(rec / 2)); supuestos.push(`Sin baños: se supusieron ${banos}.`); }
    const completos = Math.max(1, Math.floor(banos));
    const medio = banos - Math.floor(banos) >= 0.5;

    // Programa de cada nivel: [nombre, peso]. El peso es proporcional al área que recibe.
    const programas = [];
    const recamaras = Array.from({ length: rec }, (_, i) => [rec === 1 ? 'Recámara' : `Recámara ${i + 1}`, 1.3]);
    if (niveles === 1) {
        const banosPB = Array.from({ length: completos }, (_, i) => [completos === 1 ? 'Baño' : `Baño ${i + 1}`, 0.5]);
        programas.push([['Sala-comedor', 2.4], ['Cocina', 1.1], ...(medio ? [['Medio baño', 0.3]] : []), ...recamaras, ...banosPB]);
    } else {
        const escalera = ['Escalera', 0.5];
        const altos = niveles - 1;
        const reparto = Array.from({ length: altos }, () => []);
        recamaras.forEach((r, i) => reparto[i % altos].push(r));
        // Los baños completos van arriba; si hay más de los que caben, uno baja
        const banosArriba = Array.from({ length: altos }, () => 0);
        for (let i = 0; i < completos; i++) banosArriba[i % altos]++;
        programas.push([['Sala', 1.8], ['Comedor', 1.2], ['Cocina', 1.2], ['Patio de servicio', 0.6], escalera,
            ...(medio || completos > altos * 2 ? [['Medio baño', 0.35]] : [])]);
        reparto.forEach((recs, i) => {
            const prog = [...recs];
            for (let b = 0; b < banosArriba[i]; b++) prog.push([banosArriba[i] === 1 ? 'Baño' : `Baño ${b + 1}`, 0.5]);
            if (!recs.length) prog.push(['Estudio', 1.2], ['Terraza', 1.0]);
            prog.push(escalera);
            programas.push(prog);
        });
    }

    plano.niveles = programas.map((prog, i) => ({
        nombre: niveles === 1 ? 'Planta única' : i === 0 ? 'Planta baja' : i === 1 ? 'Planta alta' : `Nivel ${i + 1}`,
        cuartos: repartir(prog, casa),
    }));
    return plano;
}

/**
 * Corte en franjas: hasta 3 cuartos por franja; el fondo de cada franja es proporcional a la suma de sus pesos
 * y el ancho de cada cuarto a su peso dentro de la franja, así el área de cada cuarto es proporcional a su peso.
 */
function repartir(prog, casa) {
    const porFranja = prog.length <= 4 ? 2 : 3;
    const franjas = [];
    for (let i = 0; i < prog.length; i += porFranja) franjas.push(prog.slice(i, i + porFranja));
    const total = prog.reduce((s, c) => s + c[1], 0);
    const cuartos = [];
    let z = casa.z0;
    for (const f of franjas) {
        const sf = f.reduce((s, c) => s + c[1], 0);
        const prof = casa.fondo * sf / total;
        let x = casa.x0;
        for (const [nombre, peso] of f) {
            const w = casa.ancho * peso / sf;
            cuartos.push({ nombre, x, z, w, h: prof, m2: w * prof });
            x += w;
        }
        z += prof;
    }
    return cuartos;
}

export class Visor3D {
    constructor(el, datos, opciones = {}) {
        this.el = el;
        this.color = opciones.color || '#16a34a';
        this.modelo = opciones.modelo || null;
        // Siempre asíncrono: quien crea el visor ya tiene la instancia cuando llega el aviso
        this.alListo = (info) => setTimeout(() => opciones.alListo?.(info), 0);
        this.datos = datos;
        this.plano = planoDesdeDatos(datos);
        this._modo = 'exterior';
        this._nivel = null;

        const w = el.clientWidth || 800, h = el.clientHeight || 480;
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
        this.camara = new THREE.PerspectiveCamera(45, w / h, 0.1, 500);

        const { frente, fondo } = this.plano.lote;
        const centro = new THREE.Vector3(frente / 2, 0, fondo / 2);
        this.controles = new OrbitControls(this.camara, this.renderer.domElement);
        this.controles.maxPolarAngle = Math.PI / 2.05;
        this.controles.enableDamping = true;
        this.encuadre('exterior');

        this.escena.add(new THREE.HemisphereLight('#ffffff', '#8a9a7a', 1.6));
        const sol = new THREE.DirectionalLight('#ffffff', 2.2);
        sol.position.set(frente + 15, 30, -12);
        sol.target.position.copy(centro);
        sol.castShadow = true;
        sol.shadow.mapSize.set(2048, 2048);
        sol.shadow.bias = -0.0005;
        sol.shadow.normalBias = 0.03;
        const s = Math.max(frente, fondo);
        Object.assign(sol.shadow.camera, { left: -s, right: s, top: s, bottom: -s, near: 1, far: 120 });
        this.escena.add(sol, sol.target);

        this.construir();

        this._loop = () => {
            this._raf = requestAnimationFrame(this._loop);
            this.controles.update();
            this.renderer.render(this.escena, this.camara);
            this.etiquetas.render(this.escena, this.camara);
        };
        this._loop();
        this._ro = new ResizeObserver(() => this.ajustar());
        this._ro.observe(el);
    }

    /** Cámara: exterior en tres cuartos desde la calle; interior casi desde arriba, sobre la casa. */
    encuadre(modo) {
        const { frente, fondo } = this.plano.lote;
        const c = this.plano.casa;
        const cx = c ? c.x0 + c.ancho / 2 : frente / 2, cz = c ? c.z0 + c.fondo / 2 : fondo / 2;
        const alto = c ? c.niveles * ALTO_NIVEL : 0;
        const tam = c ? Math.max(c.ancho, c.fondo, alto) : Math.max(frente, fondo);
        if (modo === 'interior' && c) {
            const nivel = this._nivel === null ? c.niveles - 1 : this._nivel;
            const y = nivel * ALTO_NIVEL;
            this.controles.target.set(cx, y, cz);
            this.camara.position.set(cx + tam * 0.15, y + tam * 1.55 + 4, cz - tam * 0.55);
        } else {
            this.controles.target.set(cx, alto * 0.4, cz);
            const d = tam * 1.5 + 6;
            this.camara.position.set(cx + d * 0.7, alto * 0.4 + d * 0.55, -d * 0.65);
        }
        this.controles.update();
    }

    ajustar() {
        const w = this.el.clientWidth, h = this.el.clientHeight;
        if (!w || !h) return;
        this.camara.aspect = w / h;
        this.camara.updateProjectionMatrix();
        this.renderer.setSize(w, h);
        this.etiquetas.setSize(w, h);
    }

    mat(color, extra = {}) { return new THREE.MeshStandardMaterial({ color, roughness: 0.9, ...extra }); }

    caja(w, h, d, x, y, z, mat, grupo) {
        const m = new THREE.Mesh(new THREE.BoxGeometry(w, h, d), mat);
        m.position.set(x, y, z);
        m.castShadow = true; m.receiveShadow = true;
        (grupo || this.escena).add(m);
        return m;
    }

    construir() {
        const { lote, casa, niveles } = this.plano;
        const { frente, fondo } = lote;

        // Calle, banqueta, terreno y su contorno con el color del estatus
        this.caja(frente + 40, 0.02, 60, frente / 2, -0.02, fondo / 2, this.mat('#cfd6cc'));
        this.caja(frente + 40, 0.03, 8, frente / 2, 0, -5.5, this.mat('#4b5563'));
        this.caja(frente + 40, 0.12, 1.5, frente / 2, 0.06, -0.75, this.mat('#d6d3cd'));
        this.caja(frente, 0.06, fondo, frente / 2, 0.03, fondo / 2, this.mat('#8fbf72'));
        const borde = this.mat(this.color, { emissive: this.color, emissiveIntensity: 0.25 });
        this.caja(frente, 0.3, 0.12, frente / 2, 0.15, fondo, borde);
        this.caja(0.12, 0.3, fondo, 0, 0.15, fondo / 2, borde);
        this.caja(0.12, 0.3, fondo, frente, 0.15, fondo / 2, borde);
        this.caja(frente, 0.08, 0.12, frente / 2, 0.1, 0, borde);
        if (this.modelo) { this.colocarModelo(); return; }
        if (!casa) { this.alListo({ niveles: [] }); return; }

        // Cochera
        if (casa.estac > 0) {
            const wc = Math.min(casa.ancho, 3 * casa.estac);
            this.caja(wc, 0.08, casa.z0, casa.x0 + wc / 2, 0.07, casa.z0 / 2, this.mat('#b8b4ab'));
        }

        this.grupos = [];
        const matExt = this.mat('#f2ede4'), matInt = this.mat('#ffffff'), matPiso = this.mat('#d9c7a8');
        const matLosa = this.mat('#e4e0d8'), matVidrio = this.mat('#5b7fa6', { roughness: 0.2, metalness: 0.3 });
        const matPuerta = this.mat('#7a4b2a');
        this.matMuros = [matExt, matInt];

        niveles.forEach((nv, i) => {
            const g = new THREE.Group();
            g.position.y = i * ALTO_NIVEL + 0.06;
            this.escena.add(g);
            const cx = casa.x0 + casa.ancho / 2, cz = casa.z0 + casa.fondo / 2;
            // Losa de piso
            this.caja(casa.ancho, 0.12, casa.fondo, cx, 0.06, cz, i === 0 ? matPiso : matLosa, g);

            const muros = [];
            const muro = (x1, z1, x2, z2, grosor, mat) => {
                const largo = Math.hypot(x2 - x1, z2 - z1);
                const m = this.caja(x1 === x2 ? grosor : largo + grosor, ALTO_NIVEL, x1 === x2 ? largo + grosor : grosor,
                    (x1 + x2) / 2, ALTO_NIVEL / 2, (z1 + z2) / 2, mat, g);
                muros.push(m);
            };
            // Muros exteriores
            const { x0, z0, ancho, fondo: fc } = casa;
            muro(x0, z0, x0 + ancho, z0, MURO_EXT, matExt);
            muro(x0, z0 + fc, x0 + ancho, z0 + fc, MURO_EXT, matExt);
            muro(x0, z0, x0, z0 + fc, MURO_EXT, matExt);
            muro(x0 + ancho, z0, x0 + ancho, z0 + fc, MURO_EXT, matExt);
            // Muros interiores: el lado derecho y el de atrás de cada cuarto que no toca el exterior
            const eps = 0.01;
            for (const c of nv.cuartos) {
                if (c.x + c.w < x0 + ancho - eps) muro(c.x + c.w, c.z, c.x + c.w, c.z + c.h, MURO_INT, matInt);
                if (c.z + c.h < z0 + fc - eps) muro(c.x, c.z + c.h, c.x + c.w, c.z + c.h, MURO_INT, matInt);
            }
            // Ventanas al frente (una por cuarto de la primera franja) y puerta en planta baja
            const vanos = [];
            const vano = (...a) => vanos.push(this.caja(...a));
            const frenteCuartos = nv.cuartos.filter(c => Math.abs(c.z - z0) < eps);
            frenteCuartos.forEach((c, k) => {
                if (i === 0 && k === 0) {
                    vano(0.95, 2.1, 0.06, c.x + Math.min(1.2, c.w / 2), 1.05, z0 - MURO_EXT / 2 - 0.03, matPuerta, g);
                    if (c.w > 2.6) vano(Math.min(1.6, c.w - 2.2), 1.3, 0.06, c.x + c.w - Math.min(1.6, c.w - 2.2) / 2 - 0.4, 1.6, z0 - MURO_EXT / 2 - 0.03, matVidrio, g);
                } else {
                    const wv = Math.min(1.8, c.w * 0.6);
                    vano(wv, 1.3, 0.06, c.x + c.w / 2, 1.6, z0 - MURO_EXT / 2 - 0.03, matVidrio, g);
                }
            });
            // Ventanas al fondo
            nv.cuartos.filter(c => Math.abs(c.z + c.h - (z0 + fc)) < eps).forEach(c => {
                const wv = Math.min(1.4, c.w * 0.5);
                vano(wv, 1.1, 0.06, c.x + c.w / 2, 1.7, z0 + fc + MURO_EXT / 2 + 0.03, matVidrio, g);
            });
            // Etiquetas
            const etqs = nv.cuartos.map(c => {
                const div = document.createElement('div');
                div.style.cssText = 'font:600 11px system-ui,sans-serif;color:#1f2937;background:rgba(255,255,255,.85);padding:2px 6px;border-radius:6px;white-space:nowrap;text-align:center';
                div.innerHTML = `${c.nombre}<br><span style="font-weight:400;color:#6b7280">${r1(c.m2)} m²</span>`;
                const o = new CSS2DObject(div);
                o.position.set(c.x + c.w / 2, 0.4, c.z + c.h / 2);
                g.add(o);
                return o;
            });
            this.grupos.push({ g, muros, vanos, etqs, i });
        });

        // Azotea con pretil
        const yTecho = niveles.length * ALTO_NIVEL + 0.06;
        this.techo = new THREE.Group();
        this.techo.position.y = yTecho;
        this.escena.add(this.techo);
        const cx = casa.x0 + casa.ancho / 2, cz = casa.z0 + casa.fondo / 2;
        this.caja(casa.ancho + 0.3, 0.15, casa.fondo + 0.3, cx, 0.075, cz, matLosa, this.techo);
        const pretil = this.mat('#ebe6dc');
        this.caja(casa.ancho + 0.3, 0.5, 0.15, cx, 0.4, casa.z0 - 0.075, pretil, this.techo);
        this.caja(casa.ancho + 0.3, 0.5, 0.15, cx, 0.4, casa.z0 + casa.fondo + 0.075, pretil, this.techo);
        this.caja(0.15, 0.5, casa.fondo + 0.3, casa.x0 - 0.075, 0.4, cz, pretil, this.techo);
        this.caja(0.15, 0.5, casa.fondo + 0.3, casa.x0 + casa.ancho + 0.075, 0.4, cz, pretil, this.techo);

        this.modo('exterior');
        this.alListo({ niveles: niveles.map(n => n.nombre) });
    }

    /** Pone el GLB del prototipo en el lote: frente hacia la calle con 2 m de retiro (o el que deje el lote). */
    async colocarModelo() {
        const { frente, fondo } = this.plano.lote;
        try {
            const { objeto, tam, escala } = await cargarModelo(this.modelo.url, this.modelo.giro, this.plano.casa?.ancho || frente - 1);
            // Materiales propios para poder cortar este modelo sin afectar otros clones
            objeto.traverse(o => { if (o.isMesh) o.material = Array.isArray(o.material) ? o.material.map(m => m.clone()) : o.material.clone(); });
            const retiro = Math.max(0.5, Math.min(this.plano.casa?.z0 ?? 2, fondo - tam.z - 0.5));
            objeto.position.set(frente / 2, 0.06, retiro + tam.z / 2);
            this.escena.add(objeto);
            this.modeloObj = objeto;
            // Niveles: los de la ficha; si no hay, los pisos completos que caben en la altura (el techo no cuenta)
            const niveles = Math.min(4, Math.max(1, Math.round(num(this.datos.niveles)) || Math.floor(tam.y / ALTO_NIVEL)));
            this.plano.casa = { x0: frente / 2 - tam.x / 2, z0: retiro, ancho: tam.x, fondo: tam.z, niveles, estac: 0, modelo: true };
            this.corte = new THREE.Plane(new THREE.Vector3(0, -1, 0), 1e6);
            this.renderer.localClippingEnabled = true;
            objeto.traverse(o => { if (o.isMesh) [].concat(o.material).forEach(m => { m.clippingPlanes = [this.corte]; m.clipShadows = true; m.side = THREE.DoubleSide; }); });
            const aviso = [];
            if (tam.x > frente + 0.5 || tam.z > fondo) aviso.push(`El modelo (${r1(tam.x)} × ${r1(tam.z)} m) es más grande que el lote (${r1(frente)} × ${r1(fondo)} m).`);
            if (escala !== 1) aviso.push('El modelo no parecía estar en metros: se escaló al ancho de la casa.');
            const nombres = Array.from({ length: niveles }, (_, i) => niveles === 1 ? 'Planta única' : i === 0 ? 'Planta baja' : i === 1 ? 'Planta alta' : `Nivel ${i + 1}`);
            this.encuadre(this._modo);
            this.modo(this._modo, this._nivel, true);
            this.alListo({ niveles: nombres, modelo: { ancho: tam.x, fondo: tam.z, alto: tam.y }, avisos: aviso });
        } catch (e) {
            console.error(e);
            this.alListo({ niveles: [], error: 'No se pudo cargar el modelo 3D del prototipo: ' + (e.message || e) });
        }
    }

    /** exterior: casa completa. interior: sin azotea, muros bajos y nombres de los cuartos; nivel = índice o null (todos). */
    modo(modo, nivel = null, forzar = false) {
        const cambia = forzar || modo !== this._modo || nivel !== this._nivel;
        this._modo = modo; this._nivel = nivel;
        if (this.modeloObj) {
            // Corte horizontal a 1.3 m sobre el piso del nivel elegido (deja ver los cuartos desde arriba)
            const n = nivel === null ? this.plano.casa.niveles - 1 : nivel;
            this.corte.constant = modo === 'interior' ? n * ALTO_NIVEL + 1.3 : 1e6;
            if (cambia) this.encuadre(modo);
            return;
        }
        if (!this.grupos) return;
        if (cambia) this.encuadre(modo);
        const dentro = modo === 'interior';
        const ultimo = nivel === null ? this.grupos.length - 1 : nivel;
        this.techo.visible = !dentro;
        for (const { g, muros, vanos, etqs, i } of this.grupos) {
            g.visible = !dentro || i <= ultimo;
            const bajo = dentro && i === ultimo;
            for (const m of muros) {
                m.scale.y = bajo ? 0.4 : 1;
                m.position.y = (bajo ? 0.4 : 1) * ALTO_NIVEL / 2;
            }
            for (const v of vanos) v.visible = !bajo;
            for (const e of etqs) e.visible = dentro && i === ultimo;
        }
    }

    destruir() {
        cancelAnimationFrame(this._raf);
        this._ro?.disconnect();
        this.controles.dispose();
        this.escena.traverse(o => { o.geometry?.dispose(); if (o.material) o.material.dispose(); });
        this.renderer.dispose();
        this.renderer.domElement.remove();
        this.etiquetas.domElement.remove();
    }
}
