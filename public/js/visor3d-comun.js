/**
 * Piezas compartidas de las vistas 3D inmobiliarias: Three.js (por CDN), ambiente realista (cielo con sol,
 * luz de entorno PBR, niebla y sombras suaves), texturas generadas en canvas, árboles, autos y carga de GLB.
 */
import * as THREE from 'https://cdn.jsdelivr.net/npm/three@0.170.0/+esm';
import { OrbitControls } from 'https://cdn.jsdelivr.net/npm/three@0.170.0/examples/jsm/controls/OrbitControls.js/+esm';
import { CSS2DRenderer, CSS2DObject } from 'https://cdn.jsdelivr.net/npm/three@0.170.0/examples/jsm/renderers/CSS2DRenderer.js/+esm';
import { GLTFLoader } from 'https://cdn.jsdelivr.net/npm/three@0.170.0/examples/jsm/loaders/GLTFLoader.js/+esm';
import { DRACOLoader } from 'https://cdn.jsdelivr.net/npm/three@0.170.0/examples/jsm/loaders/DRACOLoader.js/+esm';
import { RoomEnvironment } from 'https://cdn.jsdelivr.net/npm/three@0.170.0/examples/jsm/environments/RoomEnvironment.js/+esm';

export { THREE, OrbitControls, CSS2DRenderer, CSS2DObject };

export const ALTO_NIVEL = 2.8;
export const num = (v) => { const n = Number(v); return Number.isFinite(n) && n > 0 ? n : 0; };
export const r1 = (v) => Math.round(v * 10) / 10;

/** Lote tipo de fraccionamiento: fondo ≈ 2.4 veces el frente (frente entre 6 y 30 m). */
export function dimLote(m2) {
    const frente = Math.min(30, Math.max(6, Math.sqrt(m2 / 2.4)));
    return { frente, fondo: m2 / frente };
}

// ------------------------------------------------------------------ renderer y ambiente

/** Renderer con mapeo de tonos de cine, espacio de color sRGB y sombras suaves. */
export function crearRenderer(el) {
    const w = el.clientWidth || 800, h = el.clientHeight || 480;
    const r = new THREE.WebGLRenderer({ antialias: true });
    r.setPixelRatio(Math.min(window.devicePixelRatio, 2));
    r.setSize(w, h);
    r.shadowMap.enabled = true;
    r.shadowMap.type = THREE.PCFSoftShadowMap;
    r.toneMapping = THREE.ACESFilmicToneMapping;
    r.toneMappingExposure = 0.85;
    r.outputColorSpace = THREE.SRGBColorSpace;
    el.appendChild(r.domElement);
    const et = new CSS2DRenderer();
    et.setSize(w, h);
    Object.assign(et.domElement.style, { position: 'absolute', top: '0', left: '0', pointerEvents: 'none' });
    el.appendChild(et.domElement);
    return { renderer: r, etiquetas: et, w, h };
}

/**
 * Cielo físico con el sol de media mañana, luz de entorno para materiales PBR, niebla al horizonte, luz de cielo
 * y el sol con sombras que cubren `tam` metros alrededor de `centro`.
 */
export function ambiente(renderer, escena, centro, tam, lejos) {
    const pmrem = new THREE.PMREMGenerator(renderer);
    escena.environment = pmrem.fromScene(new RoomEnvironment(), 0.04).texture;
    escena.environmentIntensity = 0.35;
    pmrem.dispose();

    const elev = THREE.MathUtils.degToRad(38), azim = THREE.MathUtils.degToRad(145);
    const dirSol = new THREE.Vector3().setFromSphericalCoords(1, Math.PI / 2 - elev, azim);
    // Cielo: degradado de azul (arriba) a bruma clara (horizonte), sin depender de la exposición
    const cielo = new THREE.Mesh(new THREE.SphereGeometry(lejos * 0.9, 32, 16), new THREE.ShaderMaterial({
        side: THREE.BackSide, depthWrite: false, fog: false,
        uniforms: { arriba: { value: new THREE.Color('#3f7fcf') }, horizonte: { value: new THREE.Color('#dce7f2') } },
        vertexShader: 'varying vec3 vP; void main(){ vP = normalize(position); gl_Position = projectionMatrix * modelViewMatrix * vec4(position, 1.0); }',
        fragmentShader: 'uniform vec3 arriba; uniform vec3 horizonte; varying vec3 vP; void main(){ float t = pow(clamp(vP.y, 0.0, 1.0), 0.55); gl_FragColor = vec4(mix(horizonte, arriba, t), 1.0); }',
    }));
    cielo.position.copy(centro);
    escena.add(cielo);
    escena.fog = new THREE.Fog('#c9d6e3', tam * 2.5, lejos * 0.85);

    escena.add(new THREE.HemisphereLight('#dbe8ff', '#6b7a52', 0.9));
    const sol = new THREE.DirectionalLight('#fff1dc', 2.6);
    sol.position.copy(centro).addScaledVector(dirSol, tam * 1.5 + 20);
    sol.target.position.copy(centro);
    sol.castShadow = true;
    sol.shadow.mapSize.set(tam > 120 ? 4096 : 2048, tam > 120 ? 4096 : 2048);
    sol.shadow.bias = -0.0004;
    sol.shadow.normalBias = 0.04;
    const s = tam * 0.75 + 4;
    Object.assign(sol.shadow.camera, { left: -s, right: s, top: s, bottom: -s, near: 1, far: tam * 4 + 80 });
    sol.shadow.camera.updateProjectionMatrix();
    escena.add(sol, sol.target);
    return sol;
}

// ------------------------------------------------------------------ texturas generadas

const lienzos = {};
function lienzo(nombre, pintar, px = 256) {
    if (lienzos[nombre]) return lienzos[nombre];
    const c = document.createElement('canvas');
    c.width = c.height = px;
    pintar(c.getContext('2d'), px);
    return (lienzos[nombre] = c);
}
const azar = (s) => () => ((s = Math.imul(s ^ (s >>> 15), 2246822507) ^ Math.imul(s ^ (s >>> 13), 3266489909)) >>> 0) / 4294967296;
function ruido(g, px, base, variacion, n, tam = 2) {
    g.fillStyle = base; g.fillRect(0, 0, px, px);
    const a = azar(px * 7 + n);
    for (let i = 0; i < n; i++) {
        const v = (a() - 0.5) * variacion;
        g.fillStyle = v > 0 ? `rgba(255,255,255,${v})` : `rgba(0,0,0,${-v})`;
        g.fillRect(a() * px, a() * px, tam, tam);
    }
}
const PINTORES = {
    pasto: (g, px) => {
        ruido(g, px, '#6f9a4e', 0.35, 9000, 2);
        const a = azar(3);
        for (let i = 0; i < 1400; i++) { g.strokeStyle = a() > 0.5 ? 'rgba(40,80,25,.35)' : 'rgba(170,200,110,.3)'; g.beginPath(); const x = a() * px, y = a() * px; g.moveTo(x, y); g.lineTo(x + (a() - .5) * 3, y - 3 - a() * 4); g.stroke(); }
    },
    asfalto: (g, px) => ruido(g, px, '#4a4e55', 0.25, 12000, 1.5),
    banqueta: (g, px) => { ruido(g, px, '#cfcac0', 0.12, 5000, 2); g.strokeStyle = 'rgba(80,70,60,.35)'; g.lineWidth = 2; g.strokeRect(1, 1, px - 2, px - 2); },
    concreto: (g, px) => ruido(g, px, '#bdb8ae', 0.14, 7000, 2),
    aplanado: (g, px) => ruido(g, px, '#efe8dc', 0.07, 9000, 2),
    madera: (g, px) => {
        const a = azar(11);
        for (let i = 0; i < 8; i++) {
            const t = 150 + a() * 30;
            g.fillStyle = `rgb(${t}, ${t * 0.72 | 0}, ${t * 0.45 | 0})`;
            g.fillRect(0, i * px / 8, px, px / 8);
            for (let k = 0; k < 40; k++) { g.fillStyle = 'rgba(70,40,15,.12)'; g.fillRect(a() * px, i * px / 8 + a() * px / 8, 20 + a() * 60, 1); }
            g.fillStyle = 'rgba(50,30,10,.45)'; g.fillRect(0, i * px / 8, px, 1.5);
            g.fillRect((a() * px) | 0, i * px / 8, 1.5, px / 8);
        }
    },
    loseta: (g, px) => { ruido(g, px, '#e6e2da', 0.06, 3000, 2); g.strokeStyle = '#a9a39a'; g.lineWidth = 3; for (let i = 0; i <= 2; i++) { g.beginPath(); g.moveTo(0, i * px / 2); g.lineTo(px, i * px / 2); g.moveTo(i * px / 2, 0); g.lineTo(i * px / 2, px); g.stroke(); } },
    azotea: (g, px) => ruido(g, px, '#b5543e', 0.16, 6000, 2),
};
/** Material con textura repetida cada `metros` (en ancho × fondo del objeto). */
const cacheMat = {};
export function matTextura(nombre, ancho, fondo, metros = 2, extra = {}) {
    // Repeticiones en pasos de 0.5: al arrastrar paredes no se crea una textura nueva por cada centímetro
    const rx = Math.max(1, Math.round(ancho / metros * 2) / 2), ry = Math.max(1, Math.round(fondo / metros * 2) / 2);
    const clave = `${nombre}|${rx}|${ry}|${JSON.stringify(extra)}`;
    if (cacheMat[clave]) return cacheMat[clave];
    const t = new THREE.CanvasTexture(lienzo(nombre, PINTORES[nombre]));
    t.wrapS = t.wrapT = THREE.RepeatWrapping;
    t.repeat.set(rx, ry);
    t.colorSpace = THREE.SRGBColorSpace;
    t.anisotropy = 8;
    return (cacheMat[clave] = new THREE.MeshStandardMaterial({ map: t, roughness: 0.92, ...extra }));
}

/** Plano horizontal (para que la textura quede derecha arriba). */
export function suelo(w, d, x, y, z, mat, padre) {
    const m = new THREE.Mesh(new THREE.PlaneGeometry(w, d), mat);
    m.rotation.x = -Math.PI / 2;
    m.position.set(x, y, z);
    m.receiveShadow = true;
    padre.add(m);
    return m;
}

export function caja(w, h, d, x, y, z, mat, padre, sombra = true) {
    const m = new THREE.Mesh(new THREE.BoxGeometry(w, h, d), mat);
    m.position.set(x, y, z);
    m.castShadow = sombra; m.receiveShadow = true;
    padre.add(m);
    return m;
}

const mats = {};
export function mat(color, extra = {}) {
    const k = color + JSON.stringify(extra);
    return mats[k] ||= new THREE.MeshStandardMaterial({ color, roughness: 0.85, ...extra });
}

// ------------------------------------------------------------------ vegetación, autos y mobiliario

const geoArbol = {};
/** Árbol de follaje redondo (tronco + 3 copas facetadas); `semilla` varía tamaño y tono. */
export function arbol(x, z, padre, semilla = 1, escala = 1) {
    const a = azar(semilla * 977 + 13);
    geoArbol.tronco ||= new THREE.CylinderGeometry(0.12, 0.18, 1, 7);
    geoArbol.copa ||= new THREE.IcosahedronGeometry(1, 1);
    const g = new THREE.Group();
    const s = escala * (0.8 + a() * 0.5);
    const alto = 2.2 * s;
    const t = new THREE.Mesh(geoArbol.tronco, mat('#6b4a2f'));
    t.scale.set(s, alto, s); t.position.y = alto / 2; t.castShadow = true;
    g.add(t);
    const tonos = ['#3f6b35', '#4d7a3a', '#5a8a43', '#36602f'];
    for (let i = 0; i < 3; i++) {
        const c = new THREE.Mesh(geoArbol.copa, mat(tonos[(i + (semilla | 0)) % 4], { flatShading: true, roughness: 1 }));
        const r = (1.1 + a() * 0.5) * s;
        c.scale.setScalar(r);
        c.position.set((a() - .5) * s, alto + r * 0.6 + i * 0.35 * s, (a() - .5) * s);
        c.castShadow = true; c.receiveShadow = true;
        g.add(c);
    }
    g.position.set(x, 0, z);
    padre.add(g);
    return g;
}

/** Auto compacto (4.2 × 1.8 m) con el frente hacia −z. */
export function auto(x, z, padre, color = '#9ca3af', rotY = 0) {
    const g = new THREE.Group();
    const pintura = mat(color, { metalness: 0.6, roughness: 0.35 });
    caja(1.8, 0.6, 4.2, 0, 0.55, 0, pintura, g);
    caja(1.6, 0.55, 2.2, 0, 1.1, 0.25, mat('#1f2937', { metalness: 0.4, roughness: 0.15 }), g);
    const rueda = new THREE.CylinderGeometry(0.33, 0.33, 0.25, 14);
    for (const [rx, rz] of [[-0.85, -1.35], [0.85, -1.35], [-0.85, 1.35], [0.85, 1.35]]) {
        const r = new THREE.Mesh(rueda, mat('#111827'));
        r.rotation.z = Math.PI / 2; r.position.set(rx, 0.33, rz); r.castShadow = true;
        g.add(r);
    }
    caja(1.5, 0.12, 0.05, 0, 0.6, -2.12, mat('#fde68a', { emissive: '#fde68a', emissiveIntensity: 0.3 }), g, false);
    g.position.set(x, 0, z); g.rotation.y = rotY;
    padre.add(g);
    return g;
}

/** Poste de alumbrado de 6 m. */
export function poste(x, z, padre, rotY = 0) {
    const g = new THREE.Group();
    caja(0.12, 6, 0.12, 0, 3, 0, mat('#6b7280', { metalness: 0.5 }), g);
    caja(0.08, 0.08, 1.4, 0, 5.95, 0.65, mat('#6b7280', { metalness: 0.5 }), g);
    caja(0.35, 0.12, 0.5, 0, 5.9, 1.3, mat('#f8fafc', { emissive: '#fff7d6', emissiveIntensity: 0.6 }), g, false);
    g.position.set(x, 0, z); g.rotation.y = rotY;
    padre.add(g);
    return g;
}

/** Ventana con marco y vidrio, centrada en (x, y, z); `eje` 'x' = en un muro que corre en x. */
export function ventana(w, h, x, y, z, padre, eje = 'x') {
    const g = new THREE.Group();
    const marco = mat('#f5f5f4', { roughness: 0.6 });
    const vidrio = mat('#7aa0c4', { roughness: 0.05, metalness: 0.7 });
    caja(w, h, 0.05, 0, 0, 0, vidrio, g, false);
    caja(w + 0.12, 0.08, 0.1, 0, h / 2, 0, marco, g, false);
    caja(w + 0.12, 0.1, 0.16, 0, -h / 2, 0.03, marco, g, false);
    caja(0.08, h, 0.1, -w / 2, 0, 0, marco, g, false);
    caja(0.08, h, 0.1, w / 2, 0, 0, marco, g, false);
    caja(0.05, h, 0.08, 0, 0, 0, marco, g, false);
    g.position.set(x, y, z);
    if (eje === 'z') g.rotation.y = Math.PI / 2;
    padre.add(g);
    return g;
}

// ------------------------------------------------------------------ modelos GLB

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
    let cj = new THREE.Box3().setFromObject(raiz);
    const tam = cj.getSize(new THREE.Vector3());
    const mayor = Math.max(tam.x, tam.z);
    let escala = 1;
    if (!(mayor >= 3 && mayor <= 80)) escala = anchoObjetivo / (mayor || 1);   // probablemente en cm, mm o pulgadas
    m.scale.multiplyScalar(escala);
    cj = new THREE.Box3().setFromObject(raiz);
    const c = cj.getCenter(new THREE.Vector3());
    m.position.x -= c.x; m.position.z -= c.z; m.position.y -= cj.min.y;
    m.traverse(o => { if (o.isMesh) { o.castShadow = true; o.receiveShadow = true; } });
    return { objeto: raiz, tam: new THREE.Box3().setFromObject(raiz).getSize(new THREE.Vector3()), escala };
}

/** Bucle de dibujo + ajuste al tamaño del contenedor. Regresa la función que lo detiene. */
export function animar(v) {
    let raf;
    const loop = () => {
        raf = requestAnimationFrame(loop);
        v.controles.update();
        v.renderer.render(v.escena, v.camara);
        v.etiquetas.render(v.escena, v.camara);
    };
    loop();
    const ro = new ResizeObserver(() => {
        const w = v.el.clientWidth, h = v.el.clientHeight;
        if (!w || !h) return;
        v.camara.aspect = w / h; v.camara.updateProjectionMatrix();
        v.renderer.setSize(w, h); v.etiquetas.setSize(w, h);
    });
    ro.observe(v.el);
    return () => { cancelAnimationFrame(raf); ro.disconnect(); };
}

/** Punto donde el puntero toca el plano horizontal y = `y`. */
export function puntoEnPlano(e, renderer, camara, y = 0) {
    const r = renderer.domElement.getBoundingClientRect();
    const rayo = new THREE.Raycaster();
    rayo.setFromCamera(new THREE.Vector2((e.clientX - r.left) / r.width * 2 - 1, -(e.clientY - r.top) / r.height * 2 + 1), camara);
    const p = new THREE.Vector3();
    return rayo.ray.intersectPlane(new THREE.Plane(new THREE.Vector3(0, 1, 0), -y), p) ? p : null;
}
export function rayoDesde(e, renderer, camara) {
    const r = renderer.domElement.getBoundingClientRect();
    const rayo = new THREE.Raycaster();
    rayo.setFromCamera(new THREE.Vector2((e.clientX - r.left) / r.width * 2 - 1, -(e.clientY - r.top) / r.height * 2 + 1), camara);
    return rayo;
}
