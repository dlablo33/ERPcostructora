/**
 * Vista 3D de un inmueble a partir de sus datos (m² de terreno y construcción, niveles, recámaras, baños y
 * estacionamientos), con entorno realista (calle, banqueta, vecinos, árboles), distribución editable
 * (arrastrar paredes, renombrar, dividir y unir cuartos) o el modelo GLB de su prototipo.
 *
 *   const { Visor3D } = await import('/js/visor3d-inmueble.js');
 *   const v = new Visor3D(el, datos, { color, modelo: { url, giro }, esquema, alListo, alCuarto, alCambio });
 *   v.modo('interior', 0);           // 'exterior' | 'interior', nivel (índice) o null = el de arriba
 *   v.editar(true, 0);               // edición de la distribución del nivel 0
 *   v.operar('dividir');             // renombrar {nombre} | tipo {tipo} | dividir | unir
 *   v.esquema;                       // distribución actual (proporciones), para guardarla
 *   v.destruir();
 *
 * Ejes: x a lo ancho del frente (0 → frente), z de la calle (0) hacia el fondo del lote; y hacia arriba. Metros.
 */
import {
    THREE, OrbitControls, CSS2DObject, ALTO_NIVEL, num, r1, dimLote, crearRenderer, ambiente, matTextura, suelo, caja, mat,
    arbol, auto, poste, ventana, cargarModelo, animar, puntoEnPlano, rayoDesde,
} from './visor3d-comun.js';

export { THREE, OrbitControls, CSS2DObject, dimLote, cargarModelo };
export const ALTO_NIVEL_M = ALTO_NIVEL;

const MURO_EXT = 0.2;
const MURO_INT = 0.12;
const MIN_FRANJA = 1.4;    // m
const MIN_CUARTO = 1.1;    // m

export const TIPOS_CUARTO = {
    estar: 'Estancia (sala / comedor)', recamara: 'Recámara', cocina: 'Cocina', bano: 'Baño', escalera: 'Escalera',
    servicio: 'Patio de servicio / lavado', estudio: 'Estudio / oficina', terraza: 'Terraza',
};
export function tipoCuarto(nombre) {
    const n = String(nombre || '').toLowerCase();
    if (/baño|bano|wc/.test(n)) return 'bano';
    if (/cocina/.test(n)) return 'cocina';
    if (/rec[aá]mara|dormitorio/.test(n)) return 'recamara';
    if (/escalera/.test(n)) return 'escalera';
    if (/patio|servicio|lavado/.test(n)) return 'servicio';
    if (/terraza|balc/.test(n)) return 'terraza';
    if (/estudio|oficina/.test(n)) return 'estudio';
    return 'estar';
}

const nombreNivel = (i, n) => n === 1 ? 'Planta única' : i === 0 ? 'Planta baja' : i === 1 ? 'Planta alta' : `Nivel ${i + 1}`;

/** Esquema válido: niveles → franjas (p = fracción del fondo) → cuartos (w = fracción del ancho de la franja). */
export function esquemaValido(e) {
    if (!e || !Array.isArray(e.niveles) || !e.niveles.length || e.niveles.length > 4) return false;
    return e.niveles.every(n => Array.isArray(n.franjas) && n.franjas.length && n.franjas.length <= 8
        && n.franjas.every(f => f.p > 0 && Array.isArray(f.cuartos) && f.cuartos.length && f.cuartos.length <= 8 && f.cuartos.every(c => c.w > 0 && c.nombre)));
}

/** Normaliza para que las fracciones sumen 1 (por si vienen de otro tamaño o redondeadas). */
function normalizar(e) {
    for (const n of e.niveles) {
        const sp = n.franjas.reduce((s, f) => s + f.p, 0);
        for (const f of n.franjas) {
            f.p /= sp;
            const sw = f.cuartos.reduce((s, c) => s + c.w, 0);
            for (const c of f.cuartos) { c.w /= sw; c.tipo ||= tipoCuarto(c.nombre); }
        }
    }
    return e;
}

/** Plano tipo calculado con los datos del inmueble (o con la distribución guardada, si la hay). */
export function planoDesdeDatos(d, guardado = null) {
    const supuestos = [];
    const tipo = d.tipo || 'casa';
    const m2c = num(d.m2_construccion);
    let m2t = num(d.m2_terreno);
    const conCasa = m2c > 0 && !['lote', 'terreno'].includes(tipo);

    if (!m2t) {
        m2t = conCasa ? Math.max(90, Math.round(m2c * 1.4)) : 120;
        supuestos.push(`Sin m² de terreno: se supuso un lote de ${m2t} m².`);
    }
    const { frente, fondo } = dimLote(m2t);
    const plano = { lote: { frente, fondo, m2: m2t }, casa: null, niveles: [], esquema: null, supuestos };
    if (!conCasa) {
        if (!['lote', 'terreno'].includes(tipo)) supuestos.push('Sin m² de construcción: se muestra solo el terreno.');
        return plano;
    }
    const usaGuardado = esquemaValido(guardado);

    let niveles = usaGuardado ? guardado.niveles.length : Math.round(num(d.niveles));
    if (!niveles) {
        niveles = m2c > m2t * 0.75 ? 2 : 1;
        supuestos.push(`Sin número de niveles: se supusieron ${niveles}.`);
    }
    niveles = Math.min(4, Math.max(1, niveles));

    const estac = Math.round(num(d.estacionamientos));
    const retiroFrente = estac > 0 ? 5.5 : 2;
    const lateral = frente >= 10 ? 1 : 0;
    const ancho = frente - 2 * lateral;
    const fondoMax = Math.max(4, fondo - retiroFrente - 1.5);   // deja patio al fondo
    let fondoCasa = m2c / niveles / ancho;
    if (fondoCasa > fondoMax) {
        fondoCasa = fondoMax;
        supuestos.push(`La construcción no cabía en ${niveles} nivel(es) con cochera y patio: se recortó la huella a ${r1(ancho * fondoCasa)} m² por nivel.`);
    }
    if (fondoCasa < 4) fondoCasa = Math.min(4, fondoMax);
    const casa = { x0: lateral, z0: retiroFrente, ancho, fondo: fondoCasa, niveles, estac, lateral };
    plano.casa = casa;

    if (usaGuardado) {
        plano.esquema = normalizar(JSON.parse(JSON.stringify(guardado)));
        plano.esquema.niveles.forEach((n, i) => { n.nombre = nombreNivel(i, niveles); });
    } else {
        plano.esquema = esquemaTipo(d, m2c, niveles, supuestos);
    }
    plano.niveles = plano.esquema.niveles.map(n => ({ nombre: n.nombre, cuartos: geometriaNivel(n, casa).cuartos }));
    return plano;
}

/** Distribución tipo: programa de cuartos por nivel con pesos, cortado en franjas de hasta 3 cuartos. */
function esquemaTipo(d, m2c, niveles, supuestos) {
    let rec = Math.round(num(d.recamaras));
    if (!rec) { rec = Math.max(1, Math.round(m2c / 45)); supuestos.push(`Sin recámaras: se supusieron ${rec}.`); }
    let banos = num(d.banos);
    if (!banos) { banos = Math.max(1, Math.ceil(rec / 2)); supuestos.push(`Sin baños: se supusieron ${banos}.`); }
    const completos = Math.max(1, Math.floor(banos));
    const medio = banos - Math.floor(banos) >= 0.5;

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
        const banosArriba = Array.from({ length: altos }, () => 0);
        for (let i = 0; i < completos; i++) banosArriba[i % altos]++;
        // La escalera va al final de la primera franja en todos los niveles, para que coincida arriba y abajo
        programas.push([['Sala', 1.8], ['Comedor', 1.2], escalera, ['Cocina', 1.2], ['Patio de servicio', 0.6],
            ...(medio || completos > altos * 2 ? [['Medio baño', 0.35]] : [])]);
        reparto.forEach((recs, i) => {
            const prog = [...recs];
            for (let b = 0; b < banosArriba[i]; b++) prog.push([banosArriba[i] === 1 ? 'Baño' : `Baño ${b + 1}`, 0.5]);
            if (!recs.length) prog.push(['Estudio', 1.2], ['Terraza', 1.0]);
            const pos = Math.min(2, prog.length);   // misma posición que abajo: tercer lugar de la primera franja
            prog.splice(pos, 0, escalera);
            programas.push(prog);
        });
    }
    return {
        v: 1,
        niveles: programas.map((prog, i) => {
            const porFranja = prog.length <= 4 ? 2 : 3;
            const franjas = [];
            const total = prog.reduce((s, c) => s + c[1], 0);
            for (let k = 0; k < prog.length; k += porFranja) {
                const f = prog.slice(k, k + porFranja);
                const sf = f.reduce((s, c) => s + c[1], 0);
                franjas.push({ p: sf / total, cuartos: f.map(([nombre, peso]) => ({ nombre, tipo: tipoCuarto(nombre), w: peso / sf })) });
            }
            return { nombre: nombreNivel(i, niveles), franjas };
        }),
    };
}

/** Rectángulos de los cuartos y divisores (paredes que se pueden mover) de un nivel. */
export function geometriaNivel(nivel, casa) {
    const cuartos = [], divisores = [];
    let z = casa.z0;
    nivel.franjas.forEach((f, fi) => {
        const prof = casa.fondo * f.p;
        let x = casa.x0;
        f.cuartos.forEach((c, ci) => {
            const w = casa.ancho * c.w;
            cuartos.push({ nombre: c.nombre, tipo: c.tipo || tipoCuarto(c.nombre), x, z, w, h: prof, m2: w * prof, f: fi, c: ci });
            x += w;
            if (ci < f.cuartos.length - 1) divisores.push({ clase: 'cuarto', f: fi, c: ci, x, z0: z, z1: z + prof });
        });
        z += prof;
        if (fi < nivel.franjas.length - 1) divisores.push({ clase: 'franja', f: fi, z, x0: casa.x0, x1: casa.x0 + casa.ancho });
    });
    return { cuartos, divisores };
}

const PISO = { estar: 'madera', recamara: 'madera', estudio: 'madera', cocina: 'loseta', bano: 'loseta', servicio: 'concreto', terraza: 'loseta', escalera: 'concreto' };

export class Visor3D {
    constructor(el, datos, opciones = {}) {
        this.el = el;
        this.color = opciones.color || '#16a34a';
        this.modelo = opciones.modelo || null;
        // Siempre asíncrono: quien crea el visor ya tiene la instancia cuando llega el aviso
        this.alListo = (info) => setTimeout(() => opciones.alListo?.(info), 0);
        this.alCuarto = opciones.alCuarto || (() => {});
        this.alCambio = opciones.alCambio || (() => {});
        this.datos = datos;
        this.plano = planoDesdeDatos(datos, opciones.esquema);
        this.esquema = this.plano.esquema;
        this._modo = 'exterior';
        this._nivel = null;
        this._editando = false;
        this.sel = null;   // { f, c } cuarto elegido en edición

        const { renderer, etiquetas, w, h } = crearRenderer(el);
        this.renderer = renderer; this.etiquetas = etiquetas;
        this.escena = new THREE.Scene();
        this.camara = new THREE.PerspectiveCamera(45, w / h, 0.1, 800);
        this.controles = new OrbitControls(this.camara, this.renderer.domElement);
        this.controles.maxPolarAngle = Math.PI / 2.05;
        this.controles.enableDamping = true;

        const { frente, fondo } = this.plano.lote;
        ambiente(this.renderer, this.escena, new THREE.Vector3(frente / 2, 0, fondo / 2), Math.max(frente, fondo) + 24, 800);
        this.encuadre('exterior');
        this.construir();

        this._parar = animar(this);
        this._eventos();
    }

    // ------------------------------------------------------------------ cámara

    /** exterior: tres cuartos desde la calle; interior: casi desde arriba; plano (edición): cenital. */
    encuadre(modo) {
        const { frente, fondo } = this.plano.lote;
        const c = this.plano.casa;
        const cx = c ? c.x0 + c.ancho / 2 : frente / 2, cz = c ? c.z0 + c.fondo / 2 : fondo / 2;
        const alto = c ? c.niveles * ALTO_NIVEL : 0;
        const tam = c ? Math.max(c.ancho, c.fondo, alto) : Math.max(frente, fondo);
        const nivel = c ? (this._nivel === null ? c.niveles - 1 : this._nivel) : 0;
        const y = nivel * ALTO_NIVEL;
        if (modo === 'plano' && c) {
            this.controles.target.set(cx, y, cz);
            this.camara.position.set(cx, y + tam * 1.9 + 4, cz - 0.01);
        } else if (modo === 'interior' && c) {
            this.controles.target.set(cx, y, cz);
            this.camara.position.set(cx + tam * 0.15, y + tam * 1.55 + 4, cz - tam * 0.55);
        } else {
            this.controles.target.set(cx, alto * 0.4, cz);
            const d = tam * 1.5 + 6;
            this.camara.position.set(cx + d * 0.7, alto * 0.4 + d * 0.5, -d * 0.7);
        }
        this.controles.update();
    }

    // ------------------------------------------------------------------ escena

    construir() {
        const { lote, casa } = this.plano;
        const { frente, fondo } = lote;
        const E = this.escena;

        // Pasto general, calle con rayas, guarnición y banqueta
        suelo(400, 400, frente / 2, -0.02, fondo / 2, matTextura('pasto', 400, 400, 3), E);
        suelo(frente + 120, 8, frente / 2, 0.005, -5.5, matTextura('asfalto', frente + 120, 8, 3), E);
        for (let x = -60; x < frente + 60; x += 6) caja(2.5, 0.01, 0.15, x, 0.012, -5.5, mat('#f1f5f9'), E, false);
        caja(frente + 120, 0.18, 0.18, frente / 2, 0.09, -1.5, mat('#9ca3af'), E);
        const banq = caja(frente + 120, 0.15, 1.4, frente / 2, 0.075, -0.75, matTextura('banqueta', frente + 120, 1.4, 1.4), E, false);
        banq.receiveShadow = true;
        arbol(frente - 1, -0.8, E, 3, 0.9);
        poste(0.3, -1.1, E, Math.PI);

        // Vecinos a los lados (dan escala y contexto)
        this.vecinos = [-1, 1].map(lado => this.vecino(lado < 0 ? -frente : frente, frente, fondo, lado));

        // Terreno con su pasto, contorno del estatus, bardas al fondo y a los lados del patio
        suelo(frente, fondo, frente / 2, 0.01, fondo / 2, matTextura('pasto', frente, fondo, 2.5), E);
        const borde = mat(this.color, { emissive: this.color, emissiveIntensity: 0.35 });
        caja(frente, 0.04, 0.15, frente / 2, 0.03, 0.075, borde, E, false);
        caja(0.15, 0.04, fondo, 0.075, 0.03, fondo / 2, borde, E, false);
        caja(0.15, 0.04, fondo, frente - 0.075, 0.03, fondo / 2, borde, E, false);
        caja(frente, 0.04, 0.15, frente / 2, 0.03, fondo - 0.075, borde, E, false);
        const barda = matTextura('aplanado', fondo, 2, 2);
        const zPatio = casa ? casa.z0 + casa.fondo : 0;
        caja(frente, 2, 0.15, frente / 2, 1, fondo, barda, E);
        caja(0.15, 2, fondo - zPatio, 0, 1, (fondo + zPatio) / 2, barda, E);
        caja(0.15, 2, fondo - zPatio, frente, 1, (fondo + zPatio) / 2, barda, E);
        if (fondo - zPatio > 3.5) arbol(frente * 0.7, fondo - 1.8, E, 7, 0.8);

        if (!casa) { this.alListo({ niveles: [] }); return; }
        if (casa.estac > 0) {
            const wc = Math.min(casa.ancho, 3 * casa.estac);
            suelo(wc, casa.z0, casa.x0 + wc / 2, 0.02, casa.z0 / 2, matTextura('concreto', wc, casa.z0, 2), E);
            auto(casa.x0 + Math.min(1.5, wc / 2), casa.z0 / 2 + 0.2, E, '#9aa5b1', Math.PI);
        }
        if (this.modelo) { this.colocarModelo(); return; }

        this.casaGrupo = new THREE.Group();
        E.add(this.casaGrupo);
        this.construirCasa();
        this.modo('exterior', null, true);
        this.alListo({ niveles: this.esquema.niveles.map(n => n.nombre) });
    }

    /** Casa vecina de volumen sencillo con ventanas y tinaco. */
    vecino(x0, frente, fondo, lado) {
        const g = new THREE.Group();
        g.position.x = x0;
        this.escena.add(g);
        suelo(frente, fondo, frente / 2, 0.008, fondo / 2, matTextura('pasto', frente, fondo, 2.5), g);
        const w = frente, d = Math.min(fondo - 7, 9.5), alto = 5.6;
        caja(w, alto, d, w / 2, alto / 2, 5.5 + d / 2, matTextura('aplanado', w, alto, 2), g);
        caja(w, 0.5, 0.15, w / 2, alto + 0.25, 5.5, mat('#e7e1d6'), g);
        for (let i = 0; i < 2; i++) ventana(1.4, 1.2, w * (lado < 0 ? 0.7 : 0.3), 1.6 + i * ALTO_NIVEL, 5.42, g);
        suelo(Math.min(w, 3), 5.5, 1.6, 0.02, 2.75, matTextura('concreto', 3, 5.5, 2), g);
        const tinaco = new THREE.Mesh(new THREE.CylinderGeometry(0.55, 0.55, 1.2, 16), mat('#1f2937'));
        tinaco.position.set(w * 0.75, alto + 0.6, 5.5 + d * 0.7); tinaco.castShadow = true;
        g.add(tinaco);
        return g;
    }

    /** (Re)construye la casa desde el esquema: pisos por tipo, muros con puertas, ventanas, escalera y azotea. */
    construirCasa() {
        const g0 = this.casaGrupo;
        for (const o of [...g0.children]) { g0.remove(o); o.traverse(x => { if (x.isCSS2DObject) x.element.remove(); }); }
        const casa = this.plano.casa;
        const { x0, z0, ancho, fondo: fc } = casa;
        this.plano.niveles = this.esquema.niveles.map(n => ({ nombre: n.nombre, cuartos: geometriaNivel(n, casa).cuartos }));
        this.grupos = [];
        const ext = matTextura('aplanado', ancho, ALTO_NIVEL, 2);
        const int = mat('#f7f4ee');
        const losa = matTextura('concreto', ancho, fc, 2);
        const eps = 0.01;
        const N = this.esquema.niveles.length;

        this.esquema.niveles.forEach((nv, i) => {
            const g = new THREE.Group();
            g.position.y = i * ALTO_NIVEL + 0.06;
            g0.add(g);
            const { cuartos, divisores } = geometriaNivel(nv, casa);
            const muros = [], vanos = [], pisos = [], etqs = [], asas = [];
            caja(ancho + 0.1, 0.12, fc + 0.1, x0 + ancho / 2, 0.0, z0 + fc / 2, losa, g);

            // Pisos (la escalera de arriba es el hueco del cubo)
            for (const c of cuartos) {
                const hueco = c.tipo === 'escalera' && i > 0;
                if (hueco) vanos.push(caja(c.w * 0.9, 0.9, 0.05, c.x + c.w / 2, 0.5, c.z + c.h * 0.1, mat('#475569', { metalness: 0.6 }), g, false));
                const p = suelo(c.w - 0.02, c.h - 0.02, c.x + c.w / 2, 0.065, c.z + c.h / 2, hueco
                    ? mat('#1e293b', { transparent: true, opacity: 0.35 })
                    : matTextura(PISO[c.tipo] || 'madera', c.w, c.h, PISO[c.tipo] === 'loseta' ? 1.2 : 1.6), g);
                p.userData.cuarto = { f: c.f, c: c.c };
                p.userData.matOriginal = p.material;
                pisos.push(p);
                if (c.tipo === 'escalera' && i < N - 1) this.escalera(c, g);
            }

            const muro = (x1, z1, x2, z2, grosor, m, puerta) => {
                const horiz = z1 === z2, largo = horiz ? x2 - x1 : z2 - z1;
                const tramo = (a, b, y0, y1) => {
                    if (b - a < 0.05) return null;
                    const h = y1 - y0, cx = horiz ? (a + b) / 2 : x1, cz = horiz ? z1 : (a + b) / 2;
                    const mm = caja(horiz ? b - a + grosor : grosor, h, horiz ? grosor : b - a + grosor, cx, y0 + h / 2, cz, m, g);
                    mm.userData.y0 = y0; mm.userData.h = h;
                    return mm;
                };
                const ini = horiz ? x1 : z1;
                if (puerta && largo >= 1.8) {
                    const m0 = ini + largo / 2 - 0.45, m1 = ini + largo / 2 + 0.45;
                    muros.push(tramo(ini, m0, 0, ALTO_NIVEL), tramo(m1, ini + largo, 0, ALTO_NIVEL));
                    vanos.push(tramo(m0, m1, 2.1, ALTO_NIVEL));
                } else muros.push(tramo(ini, ini + largo, 0, ALTO_NIVEL));
            };
            muro(x0, z0, x0 + ancho, z0, MURO_EXT, ext);
            muro(x0, z0 + fc, x0 + ancho, z0 + fc, MURO_EXT, ext);
            muro(x0, z0, x0, z0 + fc, MURO_EXT, ext);
            muro(x0 + ancho, z0, x0 + ancho, z0 + fc, MURO_EXT, ext);
            for (const c of cuartos) {
                if (c.x + c.w < x0 + ancho - eps) muro(c.x + c.w, c.z, c.x + c.w, c.z + c.h, MURO_INT, int, true);
                if (c.z + c.h < z0 + fc - eps) muro(c.x, c.z + c.h, c.x + c.w, c.z + c.h, MURO_INT, int, true);
            }
            const quitar = (o) => { if (o) vanos.push(o); };
            // Fachada: puerta de entrada, ventanas por cuarto y un muro de piedra en el primer cuarto
            const frenteC = cuartos.filter(c => Math.abs(c.z - z0) < eps);
            frenteC.forEach((c, k) => {
                const zf = z0 - MURO_EXT / 2 - 0.03;
                if (i === 0 && k === 0) {
                    quitar(caja(1.0, 2.15, 0.07, c.x + Math.min(1.2, c.w / 2), 1.08, zf, mat('#6b3f22', { roughness: 0.6 }), g));
                    quitar(caja(1.2, 0.12, 0.12, c.x + Math.min(1.2, c.w / 2), 2.22, zf - 0.03, mat('#f5f5f4'), g, false));
                    if (c.w > 2.8) quitar(ventana(Math.min(1.6, c.w - 2.3), 1.3, c.x + c.w - Math.min(1.6, c.w - 2.3) / 2 - 0.5, 1.6, zf, g));
                } else if (c.tipo !== 'escalera') {
                    quitar(ventana(Math.min(1.8, c.w * 0.6), c.tipo === 'bano' ? 0.6 : 1.3, c.x + c.w / 2, c.tipo === 'bano' ? 2.0 : 1.6, zf, g));
                }
            });
            if (frenteC.length) quitar(caja(Math.min(2.4, frenteC[frenteC.length - 1].w), ALTO_NIVEL, 0.06,
                frenteC[frenteC.length - 1].x + frenteC[frenteC.length - 1].w - Math.min(2.4, frenteC[frenteC.length - 1].w) / 2, ALTO_NIVEL / 2, z0 - MURO_EXT / 2 - 0.035,
                matTextura('concreto', 2.4, ALTO_NIVEL, 0.8, { color: '#a08a73' }), g));
            cuartos.filter(c => Math.abs(c.z + c.h - (z0 + fc)) < eps && c.tipo !== 'escalera').forEach(c => {
                quitar(ventana(Math.min(1.4, c.w * 0.5), c.tipo === 'bano' ? 0.6 : 1.1, c.x + c.w / 2, c.tipo === 'bano' ? 2.0 : 1.7, z0 + fc + MURO_EXT / 2 + 0.03, g));
            });
            if (casa.lateral > 0) cuartos.filter(c => Math.abs(c.x - x0) < eps && c.tipo !== 'escalera').forEach(c => {
                quitar(ventana(Math.min(1.2, c.h * 0.4), 1.1, x0 - MURO_EXT / 2 - 0.03, 1.7, c.z + c.h / 2, g, 'z'));
            });

            // Nombres de los cuartos
            for (const c of cuartos) {
                const div = document.createElement('div');
                div.style.cssText = 'font:600 11px system-ui,sans-serif;color:#1f2937;background:rgba(255,255,255,.88);padding:2px 6px;border-radius:6px;white-space:nowrap;text-align:center;box-shadow:0 1px 2px rgba(0,0,0,.15)';
                div.innerHTML = `${c.nombre}<br><span style="font-weight:400;color:#6b7280">${r1(c.m2)} m²${c.w >= 2.4 ? ` · ${r1(c.w)}×${r1(c.h)}` : ''}</span>`;
                if (c.w < 1.8) div.style.fontSize = '10px';
                const o = new CSS2DObject(div);
                o.position.set(c.x + c.w / 2, 0.4, c.z + c.h / 2);
                o.userData.cuarto = { f: c.f, c: c.c };
                g.add(o);
                etqs.push(o);
            }
            // Asas para mover paredes (solo en edición)
            for (const dv of divisores) {
                const largo = dv.clase === 'franja' ? dv.x1 - dv.x0 : dv.z1 - dv.z0;
                const a = caja(dv.clase === 'franja' ? largo - 0.3 : 0.32, 0.14, dv.clase === 'franja' ? 0.32 : largo - 0.3,
                    dv.clase === 'franja' ? (dv.x0 + dv.x1) / 2 : dv.x, ALTO_NIVEL * 0.4 + 0.12, dv.clase === 'franja' ? dv.z : (dv.z0 + dv.z1) / 2,
                    new THREE.MeshBasicMaterial({ color: '#2563eb', transparent: true, opacity: 0.75 }), g, false);
                a.userData.divisor = dv;
                a.visible = false;
                asas.push(a);
            }
            this.grupos.push({ g, muros, vanos, pisos, etqs, asas, i });
        });

        // Azotea: losa, pretil, impermeabilizante y tinaco
        const yT = N * ALTO_NIVEL + 0.06;
        this.techo = new THREE.Group();
        this.techo.position.y = yT;
        g0.add(this.techo);
        const cx = x0 + ancho / 2, cz = z0 + fc / 2;
        caja(ancho + 0.3, 0.15, fc + 0.3, cx, 0.075, cz, losa, this.techo);
        suelo(ancho, fc, cx, 0.16, cz, matTextura('azotea', ancho, fc, 2), this.techo);
        const pretil = matTextura('aplanado', ancho, 0.6, 2);
        caja(ancho + 0.3, 0.6, 0.15, cx, 0.45, z0 - 0.075, pretil, this.techo);
        caja(ancho + 0.3, 0.6, 0.15, cx, 0.45, z0 + fc + 0.075, pretil, this.techo);
        caja(0.15, 0.6, fc + 0.3, x0 - 0.075, 0.45, cz, pretil, this.techo);
        caja(0.15, 0.6, fc + 0.3, x0 + ancho + 0.075, 0.45, cz, pretil, this.techo);
        const tinaco = new THREE.Mesh(new THREE.CylinderGeometry(0.55, 0.55, 1.2, 18), mat('#111827', { roughness: 0.5 }));
        tinaco.position.set(x0 + ancho * 0.75, 0.75, z0 + fc * 0.7); tinaco.castShadow = true;
        this.techo.add(tinaco);
        caja(0.8, 0.6, 0.8, x0 + ancho * 0.25, 0.45, z0 + fc * 0.75, mat('#d1d5db', { metalness: 0.5 }), this.techo);   // calentador / clima
    }

    /** Escalera recta de 14 peldaños a lo largo del lado mayor del cubo. */
    escalera(c, g) {
        const n = 14, sube = ALTO_NIVEL / n;
        const largo = c.h >= c.w;
        const huella = (largo ? c.h : c.w) * 0.85 / n;
        const anchoE = Math.min(1.0, (largo ? c.w : c.h) * 0.8);
        const m = mat('#d6d3d1');
        for (let k = 0; k < n; k++) {
            if (largo) caja(anchoE, sube * (k + 1), huella, c.x + c.w / 2, sube * (k + 1) / 2, c.z + c.h * 0.075 + huella * (k + 0.5), m, g);
            else caja(huella, sube * (k + 1), anchoE, c.x + c.w * 0.075 + huella * (k + 0.5), sube * (k + 1) / 2, c.z + c.h / 2, m, g);
        }
    }

    /** Pone el GLB del prototipo en el lote: frente hacia la calle con 2 m de retiro (o el que deje el lote). */
    async colocarModelo() {
        const { frente, fondo } = this.plano.lote;
        try {
            const { objeto, tam, escala } = await cargarModelo(this.modelo.url, this.modelo.giro, this.plano.casa?.ancho || frente - 1);
            objeto.traverse(o => { if (o.isMesh) o.material = Array.isArray(o.material) ? o.material.map(m => m.clone()) : o.material.clone(); });
            const retiro = Math.max(0.5, Math.min(this.plano.casa?.z0 ?? 2, fondo - tam.z - 0.5));
            objeto.position.set(frente / 2, 0.06, retiro + tam.z / 2);
            this.escena.add(objeto);
            this.modeloObj = objeto;
            const niveles = Math.min(4, Math.max(1, Math.round(num(this.datos.niveles)) || Math.floor(tam.y / ALTO_NIVEL)));
            this.plano.casa = { ...(this.plano.casa || {}), x0: frente / 2 - tam.x / 2, z0: retiro, ancho: tam.x, fondo: tam.z, niveles, modelo: true };
            this.corte = new THREE.Plane(new THREE.Vector3(0, -1, 0), 1e6);
            this.renderer.localClippingEnabled = true;
            objeto.traverse(o => { if (o.isMesh) [].concat(o.material).forEach(m => { m.clippingPlanes = [this.corte]; m.clipShadows = true; m.side = THREE.DoubleSide; }); });
            const aviso = [];
            if (tam.x > frente + 0.5 || tam.z > fondo) aviso.push(`El modelo (${r1(tam.x)} × ${r1(tam.z)} m) es más grande que el lote (${r1(frente)} × ${r1(fondo)} m).`);
            if (escala !== 1) aviso.push('El modelo no parecía estar en metros: se escaló al ancho de la casa.');
            this.encuadre(this._modo);
            this.modo(this._modo, this._nivel, true);
            this.alListo({ niveles: Array.from({ length: niveles }, (_, i) => nombreNivel(i, niveles)), modelo: { ancho: tam.x, fondo: tam.z, alto: tam.y }, avisos: aviso });
        } catch (e) {
            console.error(e);
            this.alListo({ niveles: [], error: 'No se pudo cargar el modelo 3D del prototipo: ' + (e.message || e) });
        }
    }

    // ------------------------------------------------------------------ modos

    /** exterior: casa completa. interior: sin azotea, muros bajos y nombres de los cuartos; nivel = índice o null (el de arriba). */
    modo(modo, nivel = null, forzar = false) {
        const cambia = forzar || modo !== this._modo || nivel !== this._nivel;
        this._modo = modo; this._nivel = nivel;
        if (this.modeloObj) {
            const n = nivel === null ? this.plano.casa.niveles - 1 : nivel;
            this.corte.constant = modo === 'interior' ? n * ALTO_NIVEL + 1.3 : 1e6;
            for (const v of this.vecinos || []) v.visible = modo !== 'interior';
            if (cambia) this.encuadre(modo);
            return;
        }
        if (!this.grupos) return;
        if (cambia) this.encuadre(this._editando ? 'plano' : modo);
        this.aplicarModo();
    }

    aplicarModo() {
        const dentro = this._modo === 'interior' || this._editando;
        const ultimo = this._nivel === null ? this.grupos.length - 1 : this._nivel;
        this.techo.visible = !dentro;
        for (const v of this.vecinos || []) v.visible = !dentro;
        for (const { g, muros, vanos, pisos, etqs, asas, i } of this.grupos) {
            g.visible = !dentro || i <= ultimo;
            const bajo = dentro && i === ultimo;
            for (const m of muros) {
                if (!m) continue;
                const h = bajo ? Math.min(m.userData.h, ALTO_NIVEL * 0.4) : m.userData.h;
                m.scale.y = h / m.userData.h;
                m.position.y = m.userData.y0 + h / 2;
            }
            for (const v of vanos) if (v) v.visible = !bajo;
            for (const e of etqs) e.visible = bajo;
            for (const a of asas) a.visible = bajo && this._editando;
            for (const p of pisos) {
                const s = this._editando && bajo && this.sel && p.userData.cuarto.f === this.sel.f && p.userData.cuarto.c === this.sel.c;
                p.material = s ? (this._matSel ||= new THREE.MeshStandardMaterial({ color: '#93c5fd', roughness: 0.8 })) : p.userData.matOriginal;
            }
        }
    }

    // ------------------------------------------------------------------ edición de la distribución

    editar(activo, nivel = 0) {
        if (!this.grupos) return;
        this._editando = activo;
        this.sel = null;
        this._nivel = activo ? nivel : this._nivel;
        this.controles.enableRotate = !activo;
        this.encuadre(activo ? 'plano' : this._modo);
        this.aplicarModo();
        this.alCuarto(null);
    }

    nivelEdicion(nivel) { this._nivel = nivel; this.sel = null; this.encuadre('plano'); this.aplicarModo(); this.alCuarto(null); }

    infoCuarto() {
        if (!this.sel) return null;
        const n = this._nivel ?? 0;
        const c = this.plano.niveles[n]?.cuartos.find(x => x.f === this.sel.f && x.c === this.sel.c);
        return c ? { nombre: c.nombre, tipo: c.tipo, m2: r1(c.m2), ancho: r1(c.w), fondo: r1(c.h), enFranja: this.esquema.niveles[n].franjas[c.f].cuartos.length } : null;
    }

    /** Cambios a la distribución del nivel en edición. */
    operar(op, args = {}) {
        if (!this.sel) return;
        const nv = this.esquema.niveles[this._nivel ?? 0];
        const f = nv.franjas[this.sel.f];
        const c = f.cuartos[this.sel.c];
        if (op === 'renombrar' && args.nombre) { c.nombre = String(args.nombre).slice(0, 40); }
        if (op === 'tipo' && TIPOS_CUARTO[args.tipo]) { c.tipo = args.tipo; }
        if (op === 'dividir') {
            if (f.cuartos.length >= 8 || c.w * this.plano.casa.ancho < MIN_CUARTO * 2) return this.alCambio({ error: 'El cuarto es muy angosto para dividirlo.' });
            c.w /= 2;
            f.cuartos.splice(this.sel.c + 1, 0, { nombre: c.nombre + ' B', tipo: c.tipo, w: c.w });
        }
        if (op === 'dividirFondo') {
            if (nv.franjas.length >= 8 || f.p * this.plano.casa.fondo < MIN_FRANJA * 2) return this.alCambio({ error: 'La franja es muy corta para partirla a lo largo.' });
            f.p /= 2;
            nv.franjas.splice(this.sel.f + 1, 0, { p: f.p, cuartos: f.cuartos.map(x => ({ nombre: x.nombre + ' (fondo)', tipo: x.tipo, w: x.w })) });
        }
        if (op === 'unir') {
            if (f.cuartos.length > 1) {
                const j = this.sel.c < f.cuartos.length - 1 ? this.sel.c + 1 : this.sel.c - 1;
                const [a, b] = [Math.min(j, this.sel.c), Math.max(j, this.sel.c)];
                f.cuartos[a].w += f.cuartos[b].w;
                if (b === this.sel.c) f.cuartos[a].nombre = c.nombre;
                f.cuartos.splice(b, 1);
                this.sel.c = a;
            } else if (nv.franjas.length > 1) {
                // Cuarto solo en su franja: la franja se suma a la vecina
                const j = this.sel.f < nv.franjas.length - 1 ? this.sel.f + 1 : this.sel.f - 1;
                nv.franjas[j].p += f.p;
                nv.franjas.splice(this.sel.f, 1);
                this.sel = null;
            } else return this.alCambio({ error: 'Es el único cuarto del nivel.' });
        }
        this.construirCasa();
        this.aplicarModo();
        this.alCambio({});
        this.alCuarto(this.infoCuarto());
    }

    /** Mueve una pared: cambia las proporciones de los dos cuartos (o franjas) que separa. */
    moverDivisor(dv, p) {
        const casa = this.plano.casa;
        const nv = this.esquema.niveles[this._nivel ?? 0];
        if (dv.clase === 'franja') {
            const antes = nv.franjas.slice(0, dv.f).reduce((s, f) => s + f.p, 0);
            const par = nv.franjas[dv.f].p + nv.franjas[dv.f + 1].p;
            const min = MIN_FRANJA / casa.fondo;
            const nuevo = Math.min(par - min, Math.max(min, (p.z - casa.z0) / casa.fondo - antes));
            nv.franjas[dv.f].p = nuevo; nv.franjas[dv.f + 1].p = par - nuevo;
        } else {
            const f = nv.franjas[dv.f];
            const antes = f.cuartos.slice(0, dv.c).reduce((s, c) => s + c.w, 0);
            const par = f.cuartos[dv.c].w + f.cuartos[dv.c + 1].w;
            const min = MIN_CUARTO / casa.ancho;
            const nuevo = Math.min(par - min, Math.max(min, (p.x - casa.x0) / casa.ancho - antes));
            f.cuartos[dv.c].w = nuevo; f.cuartos[dv.c + 1].w = par - nuevo;
        }
        this.construirCasa();
        this.aplicarModo();
    }

    _eventos() {
        const el = this.renderer.domElement;
        let arrastre = null, abajo = null;
        this._down = (e) => {
            abajo = [e.clientX, e.clientY];
            if (!this._editando || !this.grupos) return;
            const gr = this.grupos[this._nivel ?? 0];
            const hit = rayoDesde(e, this.renderer, this.camara).intersectObjects(gr.asas.filter(a => a.visible))[0];
            if (hit) {
                arrastre = hit.object.userData.divisor;
                this.controles.enabled = false;
                el.setPointerCapture(e.pointerId);
                el.style.cursor = arrastre.clase === 'franja' ? 'ns-resize' : 'ew-resize';
            }
        };
        this._move = (e) => {
            if (arrastre) {
                const p = puntoEnPlano(e, this.renderer, this.camara, (this._nivel ?? 0) * ALTO_NIVEL);
                if (p) {
                    this.moverDivisor(arrastre, p);
                    // El divisor sigue siendo el mismo (mismo índice) tras reconstruir
                }
                return;
            }
            if (!this._editando || !this.grupos) return;
            const gr = this.grupos[this._nivel ?? 0];
            const hit = rayoDesde(e, this.renderer, this.camara).intersectObjects(gr.asas.filter(a => a.visible))[0];
            el.style.cursor = hit ? (hit.object.userData.divisor.clase === 'franja' ? 'ns-resize' : 'ew-resize') : '';
        };
        this._up = (e) => {
            if (arrastre) {
                arrastre = null;
                this.controles.enabled = true;
                el.style.cursor = '';
                this.alCambio({});
                this.alCuarto(this.infoCuarto());
                return;
            }
            if (!this._editando || !abajo || Math.hypot(e.clientX - abajo[0], e.clientY - abajo[1]) > 5) return;
            const gr = this.grupos[this._nivel ?? 0];
            const hit = rayoDesde(e, this.renderer, this.camara).intersectObjects(gr.pisos)[0];
            this.sel = hit ? { ...hit.object.userData.cuarto } : null;
            this.aplicarModo();
            this.alCuarto(this.infoCuarto());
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
