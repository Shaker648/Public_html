/* Source of yard3d.js. Rebuild (Node): npm i esbuild@0.25.0 three@0.186.1 && npx esbuild dev/yard3d.src.js --bundle --minify --format=iife --target=es2019 --legal-comments=eof --outfile=yard3d.js */
/*
 * yard3d.js — «ساحة الفروع ثلاثية الأبعاد»: the dashboard's branch map as a 3D car yard at night (Three.js, bundled).
 *
 * Every branch is a parking lot, placed in its real direction from the others (the distances evened out),
 * joined to a square in the middle by a road. Every car in stock is a small car in its own colour, parked
 * in rows; the same signals as the flat map: a gold glow = reserved · a red glow = 60+ days in stock ·
 * a cyan glow = new (3 days or less) · on the road at the branch gate = on its way, not confirmed yet.
 * Each branch has a lit sign with its counts. No prices; who did what is in the live notes only when the page sends it.
 *
 * Loaded by dashboard.php only when the map view is opened on a device that can run it; anything else
 * (or anyone who prefers it) keeps the flat map.
 *
 *   F1Yard.supported()                → can this device run it?
 *   F1Yard.create(el, opts)           → a yard drawn into el (a canvas is added)
 *        opts: { ar, onPick(id), onLot(key), onFail() }
 *     .set({ lots })                  lots: [{ key, label, ll: [lat, lng] | null, cars: [{ id, hex, title, name, res, old, isNew, road }] }]
 *     .live(events)                   the day's events played over and over, in place (the camera is left alone),
 *                                     each with a small note over the car: what, from → to, its chassis, by whom, when
 *     .lot(key) · .pick(id)           fly to a branch · to one car (its ring and name on)
 *     .idle(on)                       off the screen: the live events wait
 *     .inset(px)                      a panel covers the left px of the yard: the view is centred in what is left
 *     .numbers({ id: n } | null)      a branch's list is open: its number over each of its cars (the list shows the same)
 *     .match(ids | null, stay)        the cars the search and filters leave: the others dim, and the camera fits them (unless stay)
 *     .focus(kind)                    'all' | 'res' | 'old' | 'road' | 'isNew' — only those cars lit, the camera fits them
 *     .view('angle' | 'top')          the overview, or straight down (no car hides another)
 *     .home()                         back to the whole yard
 *     .full(on)                       gestures: shared with the page (a finger scrolls it, a tap picks a car) or all for the yard
 *     .replay(events, onStep)         «ما تحرّك اليوم» driven in the yard → Promise · .stop()
 *     .counts()                       { all, res, old, road, isNew }
 *     .pause(on)  .destroy()
 *     .snow(on) .season(false)        only while «زينة رأس السنة» is on (season.php): the falling snow · back to the everyday yard
 *
 * 🎄 The season: when the page carries window.F1Season (season.php adds it, for its days only), dress() puts a lit tree in the
 * square, lights round every branch, snow, and a gift bow on the reserved cars, and the live events drive round the tree.
 * Without it not one line of that runs, and the yard is drawn exactly as every other day.
 *
 * Every car has a small name tag over it (with 🔒 ⏳ ✨ 🚚), shown as soon as the cars are big enough to tell
 * apart and never on top of each other; a tag can be tapped like the car. With a branch's list open, every car of
 * it wears its number from the list instead (small enough for all of them), and the chosen car its name too.
 * It only draws when something moves (a finger, the camera flying, a replay, a live event), so an open yard
 * costs little while you read it.
 */
import * as THREE from 'three';
import { OrbitControls } from 'three/examples/jsm/controls/OrbitControls.js';
import { RoundedBoxGeometry } from 'three/examples/jsm/geometries/RoundedBoxGeometry.js';
import { mergeGeometries } from 'three/examples/jsm/utils/BufferGeometryUtils.js';
import { RoomEnvironment } from 'three/examples/jsm/environments/RoomEnvironment.js';

const SLOT_W = 2.9, SLOT_D = 6.2, PAD = 2.4;           // a parking space, and the lot's margin (metres)
const PLAZA_R = 9, ROAD_W = 5.4, ROAD_MIN = 10;       // the square in the middle, and the road to each branch
const POLAR_ANGLE = 0.82, POLAR_TOP = 0.001;           // the overview's tilt · straight down
const KIND = { res: '#fbbf24', old: '#ef4444', road: '#38bdf8', isNew: '#22d3ee' };
const FLAGS = ['res', 'old', 'road', 'isNew'];
const DIM = new THREE.Color('#1b2336'), BLACK = new THREE.Color(0, 0, 0);
const BG = 0x060a16;
const Y_AXIS = new THREE.Vector3(0, 1, 0);
const ease = t => (t < 0.5 ? 4 * t * t * t : 1 - Math.pow(-2 * t + 2, 3) / 2);
const reduced = () => { try { return matchMedia('(prefers-reduced-motion: reduce)').matches; } catch (e) { return false; } };

function supported() {   // WebGL 2 is what three.js needs; how strong the device is, dashboard.php decides (iPhones always say 2 cores)
    try {
        const pref = localStorage.getItem('f1cYard3d') || '';     // 'force' = always 3D on this device (testing)
        if (pref === 'force') return true;
        const g = document.createElement('canvas').getContext('webgl2');
        if (!g) return false;
        const lc = g.getExtension('WEBGL_lose_context'); if (lc) lc.loseContext();   // the test context is let go at once
        return true;
    } catch (e) { return false; }
}

/* ── small textures, drawn once ── */
function radial(stops) {
    const c = document.createElement('canvas'); c.width = c.height = 128;
    const g = c.getContext('2d'), grd = g.createRadialGradient(64, 64, 0, 64, 64, 64);
    stops.forEach(([o, col]) => grd.addColorStop(o, col));
    g.fillStyle = grd; g.fillRect(0, 0, 128, 128);
    const t = new THREE.CanvasTexture(c); t.colorSpace = THREE.SRGBColorSpace; return t;
}

/* ── one car, in three parts drawn for every car at once: the paint (each car its own colour), the glass and tyres, the lights ── */
function prep(geo) {
    const n = geo.index ? geo.toNonIndexed() : geo, o = new THREE.BufferGeometry();
    o.setAttribute('position', n.getAttribute('position')); o.setAttribute('normal', n.getAttribute('normal'));
    return o;
}
function tint(geo, hex) {
    const c = new THREE.Color(hex), n = geo.getAttribute('position').count, a = new Float32Array(n * 3);
    for (let i = 0; i < n; i++) { a[i * 3] = c.r; a[i * 3 + 1] = c.g; a[i * 3 + 2] = c.b; }
    geo.setAttribute('color', new THREE.BufferAttribute(a, 3)); return geo;
}
function carGeometry() {
    const body = new RoundedBoxGeometry(1.86, 0.7, 4.4, 2, 0.24); body.translate(0, 0.68, 0);
    const cabin = new RoundedBoxGeometry(1.6, 0.6, 2.35, 2, 0.22); cabin.translate(0, 1.25, -0.25);
    const glass = new RoundedBoxGeometry(1.65, 0.34, 2.43, 1, 0.1); glass.translate(0, 1.2, -0.25);
    const dark = [tint(prep(glass), '#0b1526')];
    for (const x of [-0.84, 0.84]) for (const z of [-1.42, 1.42]) {
        const w = new THREE.CylinderGeometry(0.36, 0.36, 0.3, 16); w.rotateZ(Math.PI / 2); w.translate(x, 0.36, z);
        dark.push(tint(prep(w), '#0a0b0d'));
    }
    const lights = [];
    for (const x of [-0.56, 0.56]) {
        const h = new THREE.BoxGeometry(0.46, 0.14, 0.06); h.translate(x, 0.82, 2.2); lights.push(tint(prep(h), '#fff4cc'));
        const t = new THREE.BoxGeometry(0.44, 0.14, 0.06); t.translate(x * 1.08, 0.86, -2.2); lights.push(tint(prep(t), '#ff2e3b'));
    }
    return { paint: mergeGeometries([prep(body), prep(cabin)]), dark: mergeGeometries(dark), lights: mergeGeometries(lights) };
}

/* ── a branch's sign: its name and its counts (drawn, so it stays sharp; no emoji: not every phone draws them on a canvas) ── */
const arCars = n => (n === 0 ? 'لا توجد سيارات' : n === 1 ? 'سيارة واحدة' : n === 2 ? 'سيارتان' : n + ' ' + (n % 100 >= 3 && n % 100 <= 10 ? 'سيارات' : 'سيارة'));
function signTexture(lot, ar, font, snow) {
    const W = 640, H = 288, c = document.createElement('canvas'); c.width = W; c.height = H;
    const g = c.getContext('2d');
    const rr = (x, y, w, h, r) => { g.beginPath(); g.moveTo(x + r, y); g.arcTo(x + w, y, x + w, y + h, r); g.arcTo(x + w, y + h, x, y + h, r); g.arcTo(x, y + h, x, y, r); g.arcTo(x, y, x + w, y, r); g.closePath(); };
    rr(8, 8, W - 16, H - 16, 40); g.fillStyle = 'rgba(7,12,26,.9)'; g.fill(); g.lineWidth = 6; g.strokeStyle = 'rgba(56,189,248,.85)'; g.stroke();
    g.textAlign = 'center'; g.textBaseline = 'middle'; try { g.direction = ar ? 'rtl' : 'ltr'; } catch (e) {}
    g.fillStyle = '#f8fafc'; g.font = '800 74px ' + font; g.fillText(lot.label, W / 2, 100, W - 70);
    const k = lot.count, items = [[ar ? arCars(k.all) : k.all + (k.all === 1 ? ' car' : ' cars'), '#cbd5e1', false]];
    if (k.res) items.push([String(k.res), KIND.res, true]);
    if (k.old) items.push([String(k.old), KIND.old, true]);
    if (k.road) items.push([String(k.road), KIND.road, true]);
    g.font = '700 50px ' + font;
    const gap = 34, dot = 15, widths = items.map(([t, , d]) => g.measureText(t).width + (d ? dot * 2 + 12 : 0));
    const total = widths.reduce((a, b) => a + b, 0) + gap * (items.length - 1);
    let x = ar ? (W + total) / 2 : (W - total) / 2;   // the first item where reading starts
    items.forEach(([t, col, d], i) => {
        const w = widths[i], cx = ar ? x - w / 2 : x + w / 2;
        if (d) {
            g.beginPath(); g.arc(ar ? cx + w / 2 - dot : cx - w / 2 + dot, 206, dot, 0, Math.PI * 2); g.fillStyle = col; g.fill();
            g.fillStyle = '#f8fafc'; g.fillText(t, ar ? cx - dot - 6 : cx + dot + 6, 208);
        } else { g.fillStyle = col; g.fillText(t, cx, 208); }
        x += ar ? -(w + gap) : w + gap;
    });
    if (snow) {   // 🎄 snow along the top of the sign
        const r = rand(lot.label.length * 7 + k.all), a = 26, b = W - 26; let x1 = b;
        g.beginPath(); g.moveTo(a, 24); g.quadraticCurveTo(a + 6, 6, a + 40, 5);
        for (let x0 = a + 40; x0 < b - 40;) { const nx = Math.min(b - 40, x0 + 46 + r() * 60); g.quadraticCurveTo((x0 + nx) / 2, -3 + r() * 3, nx, 3 + r() * 4); x0 = nx; }
        g.quadraticCurveTo(b - 6, 6, b, 24);
        while (x1 > a) { const nx = Math.max(a, x1 - 24 - r() * 40), d = 14 + r() * r() * 34; g.bezierCurveTo(x1 - 2, 20 + d, nx + 2, 20 + d, nx, 20); x1 = nx; }
        g.closePath(); const sg = g.createLinearGradient(0, 0, 0, 52); sg.addColorStop(0, '#ffffff'); sg.addColorStop(1, '#c9dcf7'); g.fillStyle = sg; g.fill();
    }
    const t = new THREE.CanvasTexture(c); t.colorSpace = THREE.SRGBColorSpace; t.anisotropy = 4; return t;
}

/* ══ 🎄 the season's parts: built only when dress() asks for them ══ */
const rand = seed => () => { seed = (seed + 0x6D2B79F5) | 0; let t = Math.imul(seed ^ (seed >>> 15), 1 | seed); t = (t + Math.imul(t ^ (t >>> 7), 61 | t)) ^ t; return ((t ^ (t >>> 14)) >>> 0) / 4294967296; };
const LIGHTS = [[1, .82, .34], [1, .34, .3], [1, .82, .34], [.35, .95, .5], [1, .82, .34], [.42, .7, 1]];   // mostly warm gold, with red, green and blue
/* a fir: skirts of branches one over the other, snow on their tips */
function firGeometry(tiers, seg, seed) {
    const r = rand(seed), parts = [], DEEP = new THREE.Color('#06301d'), MID = new THREE.Color('#0f6b3c'), TIP = new THREE.Color('#dfeaff'), c = new THREE.Color();
    const trunk = new THREE.CylinderGeometry(tiers[0][0] * .1, tiers[0][0] * .14, tiers[0][2] + .8, 7); trunk.translate(0, (tiers[0][2] + .8) / 2, 0); parts.push(tint(prep(trunk), '#3a2110'));
    tiers.forEach(([rad, h, y]) => {
        const pos = [], col = [], P = [], R = 3;   // rings from the top to the rim; every second branch reaches out and droops, with snow on it
        const jag = Array.from({ length: seg }, (_, i) => (i % 2 ? .74 : 1.08) + (r() - .5) * .12), a0 = r() * 6.3;
        for (let k = 0; k <= R; k++) for (let i = 0; i < seg; i++) {
            const u = [0, .48, .83, 1][k], q = jag[i], t = a0 + i / seg * Math.PI * 2, rr = rad * u * (1 + (q - 1) * u);
            P.push([Math.cos(t) * rr, y + h * (1 - u) - (k === R && q > 1 ? h * .1 : 0), Math.sin(t) * rr]);
            c.copy(k === 0 ? MID : k === R ? (q > 1 ? TIP : DEEP) : MID).lerp(k === R ? TIP : DEEP, k === R ? 0 : .18 + r() * .5); if (k === R - 1 && q > 1) c.lerp(TIP, .1 + r() * .22); P[P.length - 1].push(c.r, c.g, c.b);
        }
        const put = v => { pos.push(v[0], v[1], v[2]); col.push(v[3], v[4], v[5]); };
        for (let k = 0; k < R; k++) for (let i = 0; i < seg; i++) { const n = (i + 1) % seg, a = P[k * seg + i], b = P[k * seg + n], d = P[(k + 1) * seg + i], e = P[(k + 1) * seg + n]; if (k) { put(a); put(b); put(d); } put(b); put(e); put(d); }
        const o = new THREE.BufferGeometry(); o.setAttribute('position', new THREE.Float32BufferAttribute(pos, 3)); o.setAttribute('color', new THREE.Float32BufferAttribute(col, 3)); o.computeVertexNormals(); parts.push(o);
    });
    return mergeGeometries(parts);
}
function giftsGeometry(seed) {   // presents round the tree
    const r = rand(seed), parts = [], C = [['#dc2626', '#fde047'], ['#15803d', '#fef3c7'], ['#7c3aed', '#fde047'], ['#f8fafc', '#dc2626'], ['#0ea5e9', '#fef3c7'], ['#dc2626', '#f8fafc'], ['#16a34a', '#fde047']];
    C.forEach(([a, b], i) => {
        const w = .9 + r() * .8, h = .7 + r() * .75, t = i / C.length * Math.PI * 2 + r() * .4, R = 4.35 + r() * .35, q = new THREE.Matrix4().makeRotationY(r() * 3), at = g => { g.applyMatrix4(q); g.translate(Math.cos(t) * R, 0, Math.sin(t) * R); return g; };
        const bx = new THREE.BoxGeometry(w, h, w); bx.translate(0, h / 2, 0); parts.push(tint(prep(at(bx)), a));
        [[.2, w + .05], [w + .05, .2]].forEach(([x, z]) => { const rb = new THREE.BoxGeometry(x, h + .04, z); rb.translate(0, h / 2, 0); parts.push(tint(prep(at(rb)), b)); });
        [-1, 1].forEach(s => { const l = new THREE.ConeGeometry(.17, .42, 8); l.rotateZ(s * Math.PI / 2); l.translate(s * .2, h + .14, 0); parts.push(tint(prep(at(l)), b)); });
    });
    return mergeGeometries(parts);
}
function bowGeometry() {   // a ribbon round the cabin and a bow on the roof (a reserved car is someone's present)
    const a = new THREE.BoxGeometry(1.74, .66, .24), b = new THREE.BoxGeometry(.24, .66, 2.5), k = new THREE.IcosahedronGeometry(.17, 1), parts = [a, b];
    a.translate(0, 1.255, -.25); b.translate(0, 1.255, -.25); k.translate(0, 1.72, -.25); parts.push(k);
    [-1, 1].forEach(s => { const l = new THREE.ConeGeometry(.3, .62, 10); l.rotateZ(s * Math.PI / 2); l.scale(1, 1, .6); l.translate(s * .36, 1.76, -.25); parts.push(l); });
    return mergeGeometries(parts.map(prep));
}
/* points of light: every bulb of the yard in one go, each with its own breath (the graphics chip does the twinkling) */
const BULB_V = `attribute vec3 aC; attribute vec2 aF; uniform float uT, uP, uD; varying vec3 vC; varying float vK;
void main() { vec4 mv = modelViewMatrix * vec4(position, 1.); gl_Position = projectionMatrix * mv; float k = .5 + .5 * sin(uT * (1.5 + fract(aF.x * 3.7)) + aF.x * 6.283); vK = .38 + .62 * smoothstep(.15, .85, k); vC = aC; gl_PointSize = clamp(uP * aF.y / max(1., -mv.z), 5.2 * uD, 46. * uD); }`;
const BULB_F = `varying vec3 vC; varying float vK; void main() { float d = length(gl_PointCoord - .5) * 2.; if (d > 1.) discard; float core = smoothstep(.34, .1, d), halo = pow(1. - d, 2.2); gl_FragColor = vec4(mix(vC, vec3(1.), core * .7), clamp(core + halo * .55, 0., 1.) * vK); }`;
/* the snow: each flake keeps its own place in the world, wrapped round whatever the camera looks at */
const SNOW_V = `attribute vec3 aR; uniform float uT, uP, uD, uS; uniform vec3 uC; varying float vA;
void main() { vec3 p; float H = uS * .5; p.x = aR.x * uS + sin(uT * (.35 + aR.z * .5) + aR.y * 40.) * uS * .014 + uT * uS * .006; p.z = aR.z * uS + cos(uT * (.3 + aR.x * .4) + aR.x * 40.) * uS * .014;
p.xz = mod(p.xz - uC.xz + uS * .5, uS) + uC.xz - uS * .5; p.y = mod(aR.y * H - uT * uS * (.03 + .03 * fract(aR.x * 7.3)), H);
vec4 mv = viewMatrix * vec4(p, 1.); gl_Position = projectionMatrix * mv; float s = uS * (.0034 + .0062 * fract(aR.z * 5.1)); gl_PointSize = clamp(uP * s / max(1., -mv.z), 1.6 * uD, 8. * uD);
float edge = min(1., 6. * min(.5 - abs((p.x - uC.x) / uS), .5 - abs((p.z - uC.z) / uS))); vA = (.45 + .5 * fract(aR.y * 9.7)) * edge * smoothstep(0., .06, p.y / H) * smoothstep(1., .86, p.y / H); }`;
const SNOW_F = `varying float vA; uniform float uA; void main() { float d = length(gl_PointCoord - .5); if (d > .5) discard; gl_FragColor = vec4(1., 1., 1., smoothstep(.5, .16, d) * vA * uA); }`;
function starTexture() {
    const c = document.createElement('canvas'); c.width = c.height = 256; const g = c.getContext('2d'), m = 128;
    const gl = g.createRadialGradient(m, m, 0, m, m, 128); gl.addColorStop(0, 'rgba(255,240,170,.95)'); gl.addColorStop(.35, 'rgba(253,214,80,.42)'); gl.addColorStop(1, 'rgba(253,214,80,0)'); g.fillStyle = gl; g.fillRect(0, 0, 256, 256);
    g.beginPath(); for (let i = 0; i < 10; i++) { const a = -Math.PI / 2 + i * Math.PI / 5, r = i % 2 ? 30 : 70; g[i ? 'lineTo' : 'moveTo'](m + Math.cos(a) * r, m + Math.sin(a) * r); } g.closePath();
    const f = g.createLinearGradient(0, 58, 0, 190); f.addColorStop(0, '#fffbe6'); f.addColorStop(.5, '#fde047'); f.addColorStop(1, '#f59e0b'); g.fillStyle = f; g.lineJoin = 'round'; g.lineWidth = 7; g.strokeStyle = '#fff7cc'; g.stroke(); g.fill();
    const t = new THREE.CanvasTexture(c); t.colorSpace = THREE.SRGBColorSpace; return t;
}

/* ── directions: the branches' real directions from their middle, pushed apart where two are too close ── */
function spread(a, gap) {
    const idx = a.map((v, i) => i).sort((i, j) => a[i] - a[j]);
    for (let it = 0; it < 80; it++) {
        let moved = false;
        for (let s = 0; s < idx.length; s++) {
            const i = idx[s], j = idx[(s + 1) % idx.length];
            let d = a[j] - a[i]; if (s === idx.length - 1) d += 2 * Math.PI;
            if (d < gap) { const p = (gap - d) / 2 + 1e-4; a[i] -= p; a[j] += p; moved = true; }
        }
        if (!moved) break;
    }
    return idx;
}

function create(el, opts = {}) {
    const AR = !!opts.ar;
    let SZ = opts.season || (window.F1Season && window.F1Season.yard ? window.F1Season : null), deco = null, lastData = null;   // 🎄 the season (null: an everyday yard)
    const renderer = new THREE.WebGLRenderer({ antialias: true, powerPreference: 'high-performance' });
    renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
    renderer.outputColorSpace = THREE.SRGBColorSpace;
    renderer.toneMapping = THREE.ACESFilmicToneMapping;
    renderer.toneMappingExposure = 1.12;
    renderer.setClearColor(BG, 1);
    const cv = renderer.domElement; cv.className = 'yd-cv'; el.appendChild(cv);
    // the names over the cars and the live notes ride over the canvas as page elements (crisp, any language)
    const tagLayer = document.createElement('div'); tagLayer.className = 'yd-tags'; el.appendChild(tagLayer);
    const evEl = document.createElement('div'); evEl.className = 'yd-ev'; el.appendChild(evEl);
    const font = (getComputedStyle(el).fontFamily || 'Tahoma, sans-serif');

    const scene = new THREE.Scene();
    scene.background = new THREE.Color(BG);
    const pmrem = new THREE.PMREMGenerator(renderer);
    scene.environment = pmrem.fromScene(new RoomEnvironment(), 0.04).texture;
    if ('environmentIntensity' in scene) scene.environmentIntensity = 0.75;
    scene.add(new THREE.HemisphereLight(0x9cc3ff, 0x0a1020, 0.85));
    const moon = new THREE.DirectionalLight(0xffffff, 1.5); moon.position.set(40, 80, 30); scene.add(moon);

    const camera = new THREE.PerspectiveCamera(42, 1, 0.5, 3000);
    camera.position.set(0, 60, 80);
    const controls = new OrbitControls(camera, cv);
    controls.enableDamping = true; controls.dampingFactor = 0.12;
    controls.maxPolarAngle = 1.32; controls.minPolarAngle = 0;
    controls.minDistance = 8; controls.maxDistance = 600;
    controls.screenSpacePanning = false;
    controls.touches = { ONE: THREE.TOUCH.ROTATE, TWO: THREE.TOUCH.DOLLY_PAN };

    /* shared: the car's parts and materials (every car drawn in one go) */
    const geos = carGeometry();
    const paintMat = new THREE.MeshStandardMaterial({ metalness: 0.55, roughness: 0.32 });
    const darkMat = new THREE.MeshStandardMaterial({ vertexColors: true, metalness: 0.4, roughness: 0.25 });
    const lightMat = new THREE.MeshBasicMaterial({ vertexColors: true, toneMapped: false });
    const shadowTex = radial([[0, 'rgba(0,0,0,.62)'], [0.6, 'rgba(0,0,0,.26)'], [1, 'rgba(0,0,0,0)']]);
    const glowTex = radial([[0, 'rgba(255,255,255,.95)'], [0.35, 'rgba(255,255,255,.45)'], [1, 'rgba(255,255,255,0)']]);
    const shadowMat = new THREE.MeshBasicMaterial({ map: shadowTex, transparent: true, depthWrite: false, color: 0x000000 });
    const shadowGeo = new THREE.PlaneGeometry(2.7, 5.3); shadowGeo.rotateX(-Math.PI / 2); shadowGeo.translate(0, 0.012, 0);
    const markGeo = new THREE.PlaneGeometry(1, 1); markGeo.rotateX(-Math.PI / 2);
    const asphalt = new THREE.MeshStandardMaterial({ color: 0x141c30, roughness: 0.92, metalness: 0.05 });
    const roadMat = new THREE.MeshStandardMaterial({ color: 0x0e1426, roughness: 0.95, metalness: 0 });
    const paintLine = new THREE.MeshBasicMaterial({ color: 0xffffff, transparent: true, opacity: 0.22, depthWrite: false });

    let world = null, lots = [], cars = [], paint = null, markers = {}, signs = [], worldBox = new THREE.Box3(), lotsByLabel = new Map();
    let matchSet = null, focusKind = 'all', top = false, isFull = false, playing = false, gone = false, numOf = null;
    let selRing = null, ghost = null, ghostPaint = null, pulseRing = null, selIdx = -1, hoverIdx = -1, offscreen = false;
    const owned = [];   // geometries, materials and textures of the current yard, freed when it is drawn again
    const own = x => { owned.push(x); return x; };

    /* ── drawing: only when something moves ── */
    let raf = 0, paused = false, pulseUntil = 0, pulseKind = '', lastT = 0, slowSamples = [], slowChecked = false;
    const tweens = new Set();
    let lost = false;   // the phone took the GPU memory back (the app was in the background): nothing is drawn until it is rebuilt
    function invalidate() { if (!raf && !paused && !gone && !lost) raf = requestAnimationFrame(frame); }
    function tween(ms, fn) { return new Promise(res => { tweens.add({ t0: performance.now(), ms: Math.max(1, ms), fn, res }); invalidate(); }); }
    function frame(now) {
        raf = 0;
        // (a frame's time can be a hair before a tween started in it: never below 0)
        for (const tw of [...tweens]) { const k = Math.min(1, Math.max(0, (now - tw.t0) / tw.ms)); tw.fn(k); if (k >= 1) { tweens.delete(tw); tw.res(); } }
        const moved = controls.enabled && !playing ? controls.update() : false;
        if (pulseKind && markers[pulseKind]) {
            const m = markers[pulseKind].mesh.material;
            m.opacity = now < pulseUntil ? 0.55 + 0.45 * Math.cos((pulseUntil - now) / 1000 * Math.PI * 2.4) : 1;
            if (now >= pulseUntil) pulseKind = '';
        }
        placeSigns();
        if (deco) decoClock(now);
        renderer.render(scene, camera);
        placeTags(); placeEv();
        const busy = tweens.size || moved || pulseKind;
        if (busy) {
            // a phone that cannot keep up draws fewer pixels (once)
            if (lastT && !slowChecked) { slowSamples.push(now - lastT); if (slowSamples.length >= 40) { slowChecked = true; slowSamples.sort((a, b) => a - b); if (slowSamples[20] > 45 && renderer.getPixelRatio() > 1) { renderer.setPixelRatio(1); resize(); } } }
            lastT = now; invalidate();
        } else lastT = 0;
    }
    /* 🎄 the lights breathe a few times a second, and the snow falls about 30 times a second — only while the yard is on the
       screen; the names and signs are left where they are (nothing else moved). After a while with no finger on it the snow
       rests (the lights go on). A phone that cannot keep up: the lights only. */
    let sraf = 0, sLast = 0, sTimer = 0, sUntil = 0, sSlow = [], snowOff = reduced();
    try { if (localStorage.getItem('f1cSnow') === 'off') snowOff = true; } catch (e) {}
    { const nv = navigator, ios = /iP(hone|ad|od)/.test(nv.userAgent) || (nv.platform === 'MacIntel' && nv.maxTouchPoints > 1); if ((!ios && (nv.hardwareConcurrency || 4) < 4) || (nv.deviceMemory && nv.deviceMemory < 2)) snowOff = true; }
    const decoSees = () => deco && !gone && !paused && !lost && !offscreen && !document.hidden;
    function decoClock(now) {
        const t = now / 1000 % 3600, P = renderer.getPixelRatio(), f = cv.height / (2 * Math.tan(THREE.MathUtils.degToRad(camera.fov) / 2));
        deco.mats.forEach(m => { const u = m.uniforms; u.uT.value = t; u.uP.value = f; u.uD.value = P; });
        if (deco.snow) {
            const u = deco.snow.material.uniforms, d = camera.position.distanceTo(controls.target), size = Math.pow(2, Math.ceil(Math.log2(Math.max(24, d * .95))));
            u.uS.value = size; u.uC.value.copy(controls.target); u.uA.value = snowOff ? 0 : Math.max(0, Math.min(1, (sUntil - now) / 2500)); deco.snow.visible = u.uA.value > 0;
        }
    }
    function decoLoop(now) {
        sraf = 0;
        if (!decoSees() || snowOff || !deco.snow || now > sUntil) { if (decoSees() && !raf) invalidate(); return; }
        if (now - sLast >= 30) {
            const dt = now - sLast; sLast = now;
            if (dt < 400) { sSlow.push(dt); if (sSlow.length > 45) { const m = sSlow.slice().sort((a, b) => a - b)[22]; sSlow = []; if (m > 58) snowOff = true; } }
            if (!raf) { decoClock(now); renderer.render(scene, camera); }
        }
        sraf = requestAnimationFrame(decoLoop);
    }
    function decoWake(ms = 90000) {
        if (!deco) return;
        sUntil = Math.max(sUntil, performance.now() + ms);
        if (!sraf && !snowOff && deco.snow) sraf = requestAnimationFrame(decoLoop);
        if (!sTimer && !reduced()) sTimer = setInterval(() => { if (decoSees() && !raf && !sraf) { decoClock(performance.now()); renderer.render(scene, camera); } }, 260);
    }
    function decoStop() { if (sraf) { cancelAnimationFrame(sraf); sraf = 0; } clearInterval(sTimer); sTimer = 0; }
    const decoVis = () => { if (!document.hidden) decoWake(); };
    document.addEventListener('visibilitychange', decoVis);
    controls.addEventListener('change', invalidate);
    controls.addEventListener('start', () => { flyTok++; flyEnd = null; });   // a finger on the yard: the camera is the person's (a flight under way stops)

    /* every sign stands just beyond its branch, seen from where the camera is (straight down: above it on the screen) */
    const _up = new THREE.Vector3();
    function placeSigns() {
        if (!signs.length) return;
        _up.set(0, 1, 0).applyQuaternion(camera.quaternion); _up.y = 0;
        if (_up.lengthSq() < 1e-6) _up.set(0, 0, -1);
        _up.normalize();
        signs.forEach(sp => {
            const L = sp.userData.lot, c = Math.cos(L.phi), s = Math.sin(L.phi);
            const ext = Math.abs(_up.x * c - _up.z * s) * L.W / 2 + Math.abs(_up.x * s + _up.z * c) * L.D / 2;
            sp.position.copy(L.g.position).addScaledVector(_up, ext + 1.2); sp.position.y = sp.scale.y / 2 + 0.4;
        });
    }

    /* ── a branch's list open: the number of each of its cars in the list, over the car (its name tag shows it too) ── */
    function applyNums() {
        cars.forEach((c, i) => {
            const n = numOf ? numOf.get(c.id) || 0 : 0;
            if (n && !c.badge) { const b = document.createElement('div'); b.className = 'yd-num' + (i === selIdx ? ' sel' : ''); b.dataset.i = i; b.style.borderColor = c.hex || '#64748b'; tagLayer.appendChild(b); c.badge = b; c.bOn = false; }
            if (c.badge) { c.badge.textContent = n ? String(n) : ''; if (!n && c.bOn) { c.bOn = false; c.badge.style.display = 'none'; } }
            const u = c.tag && c.tag.firstChild; if (u && u.textContent !== (n ? String(n) : '')) { u.textContent = n ? String(n) : ''; c.tw = 0; }
        });
        invalidate();
    }
    /* ── the name tags: nearest first, only when the cars are big enough to tell apart, never on top of each other ── */
    const _tv = new THREE.Vector3(), _ea = new THREE.Vector3();
    function placeTags() {
        if (!cars.length) return;
        const W = cv.clientWidth, H = cv.clientHeight, f = H / (2 * Math.tan(THREE.MathUtils.degToRad(camera.fov) / 2)), placed = [], show = new Set();
        const x0 = Math.min(insetPx, W * 0.7);   // a branch's list covers the left: no name under it
        const order = [];
        cars.forEach((c, i) => { if (isLit(i) || i === selIdx || i === hoverIdx) order.push(i); });
        // with a branch's list open every car of it wears its number (the chosen one lit); only a car the mouse points at shows its name, over them
        const badged = i => !!(numOf && numOf.get(cars[i].id)) && !(i === hoverIdx && i !== selIdx);
        order.sort((a, b) => (numOf ? badged(b) - badged(a) : 0) || (b === selIdx || b === hoverIdx) - (a === selIdx || a === hoverIdx) || camera.position.distanceToSquared(cars[a].pos) - camera.position.distanceToSquared(cars[b].pos));
        const hits = q => placed.some(p => q[0] < p[2] + 4 && q[2] > p[0] - 4 && q[1] < p[3] + 3 && q[3] > p[1] - 3), showN = new Set();
        let hb = 9;   // half a number badge; the cars narrow on the screen: smaller badges (all of them fit)
        if (numOf) { const c0 = order.find(i => numOf.get(cars[i].id)); if (c0 != null) { const cw = 2.2 * f / camera.position.distanceTo(cars[c0].pos), sm = cw < 21; if (tagLayer.classList.contains('sm') !== sm) tagLayer.classList.toggle('sm', sm); hb = sm ? 7 : 9; } }
        for (const i of order) {
            const c = cars[i], must = i === selIdx || i === hoverIdx, n = numOf ? numOf.get(c.id) : 0;
            if (numOf ? !must && !n : !must && 4.6 * f / camera.position.distanceTo(c.pos) < 24) continue;   // too small on the screen to name (a numbered car always wears its number)
            const badge = badged(i);   // its number: a small round badge on its roof (as many as there are cars), never on top of another
            _tv.copy(c.pos); _tv.y += badge ? 1.15 : 1.75; _tv.project(camera);
            if (_tv.z > 1) continue;
            const x = (_tv.x + 1) / 2 * W, y = (1 - _tv.y) / 2 * H;
            if (x < x0 || x > W || y < 8 || y > H) continue;
            if (badge) {
                const r = [x - hb, y - hb, x + hb, y + hb];
                if (!must && placed.some(p => r[0] < p[2] - 1 && r[2] > p[0] + 1 && r[1] < p[3] - 1 && r[3] > p[1] + 1)) continue;
                placed.push(r); showN.add(i);
                c.badge.style.transform = 'translate(' + Math.round(r[0]) + 'px,' + Math.round(r[1]) + 'px)';
                continue;
            }
            if (!c.tw) { c.tag.style.display = 'block'; c.tw = c.tag.offsetWidth; c.th = c.tag.offsetHeight; c.tagOn = true; }
            const l = Math.max(x0 + 3, Math.min(W - c.tw - 3, x - c.tw / 2));   // a car by the edge: its name kept whole on the screen
            let r = [l, y - c.th - 6, l + c.tw, y - 6];
            if (!must && hits(r)) { const up = c.th + 4; r = [r[0], r[1] - up, r[2], r[3] - up]; if (hits(r) || r[1] < 2) continue; }   // a second place, a little higher
            placed.push(r); show.add(i);
            c.tag.style.transform = 'translate(' + Math.round(r[0]) + 'px,' + Math.round(r[1]) + 'px)';
        }
        cars.forEach((c, i) => {
            const on = show.has(i); if (c.tagOn !== on) { c.tagOn = on; c.tag.style.display = on ? 'block' : 'none'; }
            if (c.badge) { const b = showN.has(i); if (c.bOn !== b) { c.bOn = b; c.badge.style.display = b ? 'block' : 'none'; } }
        });
        // a branch's sign under names fades, so the names read (it comes back when they go)
        let again = false;
        signs.forEach(sp => {
            let o = 1;
            if (placed.length) {
                _tv.copy(sp.position).project(camera);
                if (_tv.z <= 1) {
                    const d = camera.position.distanceTo(sp.position), sx = (_tv.x + 1) / 2 * W, sy = (1 - _tv.y) / 2 * H, hw = sp.scale.x * f / d / 2.4, hh = sp.scale.y * f / d / 2.4;
                    if (placed.some(r => r[0] < sx + hw && r[2] > sx - hw && r[1] < sy + hh && r[3] > sy - hh)) o = 0.28;
                }
            }
            if (sp.material.opacity !== o) { sp.material.opacity = o; again = true; }
        });
        if (again) invalidate();
    }
    /* ── the live note over the car an event is about ── */
    let evAnchor = null, evW = 0, evH = 0, evMini = false;
    function showEv(html, kind, anchor) { evEl.innerHTML = html; evEl.className = 'yd-ev on k-' + kind + (evMini ? ' mini' : ''); evAnchor = anchor; evW = 0; invalidate(); }
    function hideEv() { evEl.classList.remove('on'); evAnchor = null; }
    function placeEv() {
        if (!evAnchor) return;
        const W = cv.clientWidth, H = cv.clientHeight;
        if (!evW) { evW = evEl.offsetWidth; evH = evEl.offsetHeight; }
        _ea.copy(evAnchor()).project(camera);
        let x = (_ea.x + 1) / 2 * W, y = (1 - _ea.y) / 2 * H - evH - 14;
        if (_ea.z > 1) { x = W / 2; y = 10; }
        x = Math.max(Math.min(insetPx, W * 0.7) + 6, Math.min(W - evW - 6, x - evW / 2)); y = Math.max(6, Math.min(H - evH - 6, y));
        evEl.style.transform = 'translate(' + Math.round(x) + 'px,' + Math.round(y) + 'px)';
    }

    let insetPx = 0, fitAspect = 1, sizeKey = '';
    function resize() {
        const w = el.clientWidth, h = el.clientHeight; if (!w || !h) return;
        const key = w + 'x' + h + '@' + renderer.getPixelRatio(), grew = key !== sizeKey;
        if (grew) { sizeKey = key; renderer.setSize(w, h, false); }   // (a new size empties the picture)
        const ins = Math.min(insetPx, w * 0.7);
        camera.aspect = (w + ins) / h;   // with a panel over the left, the view's middle moves to the middle of what is left
        if (ins) camera.setViewOffset(w + ins, h, 0, 0, w, h); else camera.clearViewOffset();
        fitAspect = Math.max(0.25, (w - ins) / h);
        camera.updateProjectionMatrix();
        evEl.style.maxWidth = ins ? Math.max(150, w - ins - 12) + 'px' : ''; evW = 0;
        evMini = w - ins < 240; evEl.classList.toggle('mini', evMini);   // little room (a branch's list on a small phone): the note in one line
        if (grew && world && !paused && !gone && !lost) { renderer.render(scene, camera); placeTags(); placeEv(); }   // drawn again at once: no black blink
        invalidate();
    }
    const ro = new ResizeObserver(resize); ro.observe(el);

    /* ── the camera: fly, fit a box, the two views ── */
    let flyTok = 0, flyEnd = null;   // the flight under way: a new one takes over from where the camera is; the same one asked again goes on
    function fly(pos, target, ms = 850) {
        if (reduced()) ms = 0;
        if (ms && flyEnd && flyEnd.pos.distanceToSquared(pos) < 0.01 && flyEnd.target.distanceToSquared(target) < 0.01) return flyEnd.p;
        const tok = ++flyTok; flyEnd = null;
        if (!ms) { camera.position.copy(pos); controls.target.copy(target); controls.update(); invalidate(); return Promise.resolve(); }
        const p0 = camera.position.clone(), t0 = controls.target.clone();
        const p = tween(ms, k => { if (tok !== flyTok) return; const e = ease(k); camera.position.lerpVectors(p0, pos, e); controls.target.lerpVectors(t0, target, e); camera.lookAt(controls.target); })
            .then(() => { if (tok === flyTok) flyEnd = null; });
        flyEnd = { pos: pos.clone(), target: target.clone(), p };
        return p;
    }
    /* how far the camera must be to see the whole box from this direction: its width across the screen, its depth up it */
    function fitDist(box, polar, az) {
        const c = box.getCenter(new THREE.Vector3()); c.y = 0;
        const rx = Math.cos(az), rz = -Math.sin(az), fx = -Math.sin(az), fz = -Math.cos(az);
        let hw = 0, hd = 0;
        for (const x of [box.min.x, box.max.x]) for (const z of [box.min.z, box.max.z]) {
            const dx = x - c.x, dz = z - c.z;
            hw = Math.max(hw, Math.abs(dx * rx + dz * rz)); hd = Math.max(hd, Math.abs(dx * fx + dz * fz));
        }
        const t = Math.tan(THREE.MathUtils.degToRad(camera.fov) / 2), p = Math.max(polar, 0.001);
        return { c, dist: Math.max(16, Math.max((hw + 4) / (t * fitAspect), (hd * Math.cos(p) + 7) / t) * 1.15) };
    }
    function fit(box, polar, ms, az, near = 1) {
        if (az == null) az = controls.getAzimuthalAngle();
        const f = fitDist(box, polar, az), d = Math.max(16, f.dist * near);
        controls.maxDistance = Math.max(controls.maxDistance, d * 1.8);
        return fly(new THREE.Vector3().setFromSphericalCoords(d, Math.max(polar, 0.001), az).add(f.c), f.c, ms);
    }
    /* the whole yard: north up — or turned a quarter when that shows it bigger (a yard wider than deep, on a phone held upright) */
    function bestAz(box, polar) { return fitDist(box, polar, Math.PI / 2).dist < fitDist(box, polar, 0).dist * 0.85 ? Math.PI / 2 : 0; }
    function isLit(i) { const c = cars[i]; return (!matchSet || matchSet.has(c.id)) && (focusKind === 'all' || !!c[focusKind]); }
    function litBox() { const b = new THREE.Box3(); let n = 0; cars.forEach((c, i) => { if (isLit(i)) { b.expandByPoint(c.pos); n++; } }); return n ? b.expandByScalar(4) : null; }
    function refit(ms) { const b = (!matchSet && focusKind === 'all') ? worldBox : litBox(); if (b && !b.isEmpty()) return fit(b, top ? POLAR_TOP : POLAR_ANGLE, ms); return Promise.resolve(); }
    function recolor() {
        if (!paint) { invalidate(); return; }
        cars.forEach((c, i) => paint.setColorAt(i, isLit(i) ? c.color : DIM)); paint.instanceColor.needsUpdate = true;
        for (const k in markers) { const M = markers[k]; M.idx.forEach((ci, j) => M.mesh.setColorAt(j, isLit(ci) ? M.color : BLACK)); M.mesh.instanceColor.needsUpdate = true; }
        if (deco && deco.bows) { const M = deco.bows; M.idx.forEach((ci, j) => M.mesh.setColorAt(j, isLit(ci) ? M.color : DIM)); M.mesh.instanceColor.needsUpdate = true; }
        invalidate();
    }

    /* ── the yard ── */
    function clear() {
        if (world) scene.remove(world);
        owned.splice(0).forEach(x => x.dispose && x.dispose());
        decoStop(); deco = null;
        world = null; lots = []; cars = []; paint = null; markers = {}; signs = []; lotsByLabel = new Map(); selRing = null; ghost = null; pulseRing = null;
        tagLayer.textContent = ''; hideEv(); selIdx = -1; hoverIdx = -1;
    }
    function set(data) {
        clear(); lastData = data;
        world = new THREE.Group(); scene.add(world);
        lots = (data && data.lots || []).map(l => {
            const parked = l.cars.filter(c => !c.road), onRoad = l.cars.filter(c => c.road);
            const m = parked.length, cols = Math.max(2, Math.min(12, Math.ceil(Math.sqrt(m * 2.1)))), rows = Math.max(1, Math.ceil(m / cols));
            return Object.assign({}, l, { parked, onRoad, cols, rows, W: cols * SLOT_W + PAD * 2, D: rows * SLOT_D + PAD * 2,
                count: { all: l.cars.length, res: l.cars.filter(c => c.res).length, old: l.cars.filter(c => c.old).length, road: onRoad.length, isNew: l.cars.filter(c => c.isNew).length } });
        });
        const n = lots.length;
        // where each branch goes: its real direction (north up) from the middle of the branches that have a location
        // («مواقع الفروع»); a branch without one takes the middle of the widest gap left; none (or one) with a location: evenly around
        const hasLL = l => Array.isArray(l.ll) && isFinite(+l.ll[0]) && isFinite(+l.ll[1]) && !!(+l.ll[0] || +l.ll[1]);
        const known = lots.filter(hasLL);
        let ang = null;
        if (n > 1 && known.length >= 2) {
            const la = known.reduce((s2, l) => s2 + +l.ll[0], 0) / known.length, lo = known.reduce((s2, l) => s2 + +l.ll[1], 0) / known.length, k = Math.cos(la * Math.PI / 180);
            const v = lots.map(l => hasLL(l) ? [(+l.ll[1] - lo) * k, -(+l.ll[0] - la)] : null);
            if (v.some(p => p && Math.hypot(p[0], p[1]) > 1e-7)) {
                ang = v.map(p => (p && Math.hypot(p[0], p[1]) > 1e-7 ? Math.atan2(p[1], p[0]) : null));
                lots.forEach((l, i) => {
                    if (ang[i] != null) return;
                    const taken = ang.filter(a => a != null).sort((a, b2) => a - b2);
                    let best = -1, at = 0;
                    taken.forEach((a, j) => { const nx = j + 1 < taken.length ? taken[j + 1] : taken[0] + 2 * Math.PI; if (nx - a > best) { best = nx - a; at = a + (nx - a) / 2; } });
                    ang[i] = taken.length ? at : -Math.PI / 2;
                });
            }
        }
        if (!ang) ang = lots.map((l, i) => -Math.PI / 2 + i * 2 * Math.PI / Math.max(1, n));
        const order = n > 1 ? spread(ang, Math.min(2 * Math.PI / n * 0.8, Math.PI * 0.75)) : [0];
        // how far: far enough that neighbouring lots never touch, and every road at least ROAD_MIN long
        const hd = lots.map(l => Math.hypot(l.W, l.D) / 2);
        let R = Math.max(0, ...lots.map(l => PLAZA_R + ROAD_MIN + l.D / 2));
        if (n > 1) for (let s = 0; s < order.length; s++) {
            const i = order[s], j = order[(s + 1) % order.length];
            let d = ang[j] - ang[i]; if (s === order.length - 1) d += 2 * Math.PI;
            R = Math.max(R, (hd[i] + hd[j] + 4) / (2 * Math.sin(Math.min(Math.PI, Math.max(d, 0.2)) / 2)));
        }
        const S = (R + Math.max(0, ...hd)) * 2 * 1.7;

        // the ground: a soft glow under the yard, fading into the night
        const groundTex = own(radial(SZ ? [[0, 'rgba(92,106,146,1)'], [0.3, 'rgba(66,80,120,1)'], [0.62, 'rgba(34,44,78,.95)'], [0.86, 'rgba(14,20,42,.6)'], [1, 'rgba(6,10,22,0)']] : [[0, 'rgba(22,34,64,1)'], [0.55, 'rgba(14,22,44,.9)'], [1, 'rgba(6,10,22,0)']]));
        const ground = new THREE.Mesh(own(new THREE.PlaneGeometry(S, S)), own(new THREE.MeshBasicMaterial({ map: groundTex, transparent: true, depthWrite: false })));
        ground.rotation.x = -Math.PI / 2; ground.renderOrder = -1; world.add(ground);
        const plaza = new THREE.Mesh(own(new THREE.CircleGeometry(PLAZA_R, 48)), own(new THREE.MeshStandardMaterial({ color: SZ ? 0x2a3452 : 0x101831, roughness: 0.9 })));
        plaza.rotation.x = -Math.PI / 2; plaza.position.y = 0.016; world.add(plaza);
        const ring = new THREE.Mesh(own(new THREE.RingGeometry(PLAZA_R - 0.3, PLAZA_R, 64)), own(new THREE.MeshBasicMaterial({ color: SZ ? 0xfbbf24 : 0x38bdf8, transparent: true, opacity: 0.55, blending: THREE.AdditiveBlending, depthWrite: false })));
        ring.rotation.x = -Math.PI / 2; ring.position.y = 0.02; world.add(ring);
        const hub = new THREE.Mesh(own(new THREE.PlaneGeometry(10, 10)), own(new THREE.MeshBasicMaterial({ map: glowTex, color: SZ ? 0xffb347 : 0x38bdf8, transparent: true, opacity: SZ ? 0.5 : 0.35, blending: THREE.AdditiveBlending, depthWrite: false })));
        if (SZ) hub.scale.setScalar(2.9);
        hub.rotation.x = -Math.PI / 2; hub.position.y = 0.022; world.add(hub);

        worldBox = new THREE.Box3().setFromCenterAndSize(new THREE.Vector3(), new THREE.Vector3(PLAZA_R * 2, 0, PLAZA_R * 2));
        const edgeGeo = own(new THREE.BoxGeometry(1, 0.05, 1));
        const dashGeo = own(new THREE.PlaneGeometry(0.16, 1.6)); dashGeo.rotateX(-Math.PI / 2);
        const lineGeo = own(new THREE.PlaneGeometry(0.1, SLOT_D - 1.3)); lineGeo.rotateX(-Math.PI / 2);
        const flashGeo = own(new THREE.PlaneGeometry(1, 1)); flashGeo.rotateX(-Math.PI / 2);
        const m4 = new THREE.Matrix4(), q = new THREE.Quaternion(), one = new THREE.Vector3(1, 1, 1);

        lots.forEach((L, i) => {
            const th = ang[i], dir = new THREE.Vector3(Math.cos(th), 0, Math.sin(th)), phi = Math.atan2(-dir.x, -dir.z);
            const g = new THREE.Group(); g.position.copy(dir).multiplyScalar(R); g.rotation.y = phi; world.add(g); g.updateMatrixWorld(true);
            Object.assign(L, { dir, phi, g, R });
            const slab = new THREE.Mesh(own(new RoundedBoxGeometry(L.W, 0.12, L.D, 2, 0.06)), asphalt); slab.position.y = 0.06; g.add(slab);
            // the painted parking lines
            const nl = L.rows * (L.cols + 1), lines = own(new THREE.InstancedMesh(lineGeo, paintLine, nl)); let li = 0;
            for (let r = 0; r < L.rows; r++) for (let b = 0; b <= L.cols; b++) {
                m4.makeTranslation(-L.W / 2 + PAD + b * SLOT_W, 0.125, -L.D / 2 + PAD + SLOT_D * (r + 0.5)); lines.setMatrixAt(li++, m4);
            }
            g.add(lines);
            // a neon edge all round, open at the gate (the side facing the square)
            const edgeMat = own(new THREE.MeshBasicMaterial({ color: 0x38bdf8, transparent: true, opacity: 0.6, blending: THREE.AdditiveBlending, depthWrite: false }));
            const half = (L.W - ROAD_W) / 2, edges = [[0, -L.D / 2, L.W, 0.18], [-L.W / 2, 0, 0.18, L.D], [L.W / 2, 0, 0.18, L.D], [-(ROAD_W / 2 + half / 2), L.D / 2, half, 0.18], [ROAD_W / 2 + half / 2, L.D / 2, half, 0.18]];
            edges.forEach(([x, z, w, d]) => { const e = new THREE.Mesh(edgeGeo, edgeMat); e.scale.set(w, 1, d); e.position.set(x, 0.15, z); g.add(e); });
            L.edgeMat = edgeMat;
            // a glow over the whole lot, for «reserved» in the replay
            const fl = new THREE.Mesh(flashGeo, own(new THREE.MeshBasicMaterial({ map: glowTex, color: 0xfbbf24, transparent: true, opacity: 0, blending: THREE.AdditiveBlending, depthWrite: false })));
            fl.scale.set(L.W * 1.25, 1, L.D * 1.25); fl.position.y = 0.2; g.add(fl); L.flash = fl;
            // the road to the square, with a dashed middle line
            const inner = R - L.D / 2, len = inner - PLAZA_R;
            const road = new THREE.Mesh(own(new THREE.PlaneGeometry(ROAD_W, len + 0.6)), roadMat); road.rotation.x = -Math.PI / 2;
            const rg = new THREE.Group(); rg.position.copy(dir).multiplyScalar(PLAZA_R + len / 2); rg.position.y = 0.01; rg.rotation.y = phi; rg.add(road); world.add(rg);
            const nd = Math.max(1, Math.floor(len / 3.6)), dashes = own(new THREE.InstancedMesh(dashGeo, paintLine, nd));
            for (let d = 0; d < nd; d++) { m4.makeTranslation(0, 0.004, -len / 2 + 1.8 + d * 3.6); dashes.setMatrixAt(d, m4); }
            rg.add(dashes);
            // where cars come and go in the replay
            L.gate = dir.clone().multiplyScalar(inner).setY(0.02);
            L.inside = dir.clone().multiplyScalar(inner + Math.min(5, L.D / 2)).setY(0.02);
            L.edge = dir.clone().multiplyScalar(PLAZA_R + 1.5).setY(0.02);
            // the sign over the gate: name + counts
            const sp = new THREE.Sprite(own(new THREE.SpriteMaterial({ map: own(signTexture(L, AR, font, !!SZ)), transparent: true, depthTest: false, depthWrite: false })));
            const sw = Math.min(26, Math.max(14, L.W * 0.95)); sp.scale.set(sw, sw * 288 / 640, 1); sp.renderOrder = 10; sp.userData.lot = L;
            world.add(sp); signs.push(sp);
            // the lot's box, to fly to it
            L.box = new THREE.Box3();
            [[-1, -1], [1, -1], [-1, 1], [1, 1]].forEach(([a, b]) => L.box.expandByPoint(g.localToWorld(new THREE.Vector3(a * L.W / 2, 0, b * L.D / 2))));
            L.box.expandByPoint(L.gate);
            worldBox.union(L.box);
            lotsByLabel.set(String(L.label), L);
            // its cars: parked in rows facing the gate; the ones on their way wait on the road outside it
            L.parked.forEach((c, j) => {
                const col = j % L.cols, row = Math.floor(j / L.cols);
                cars.push(Object.assign({}, c, { lot: L, rot: phi, pos: g.localToWorld(new THREE.Vector3(-L.W / 2 + PAD + SLOT_W * (col + 0.5), 0.12, -L.D / 2 + PAD + SLOT_D * (row + 0.5))) }));
            });
            L.onRoad.forEach((c, j) => {
                const d = inner - 3.4 - j * 5.8;
                const side = new THREE.Vector3(dir.z, 0, -dir.x).multiplyScalar(1.35);
                cars.push(Object.assign({}, c, { lot: L, rot: phi + Math.PI, pos: dir.clone().multiplyScalar(Math.max(PLAZA_R + 2.5, d)).add(side).setY(0.01) }));
            });
        });

        // every car in one go
        const N = cars.length;
        if (N) {
            paint = own(new THREE.InstancedMesh(geos.paint, paintMat, N));
            const dark = own(new THREE.InstancedMesh(geos.dark, darkMat, N)), lit = own(new THREE.InstancedMesh(geos.lights, lightMat, N)), sh = own(new THREE.InstancedMesh(shadowGeo, shadowMat, N));
            const byKind = {}; FLAGS.forEach(f => { byKind[f] = []; });
            cars.forEach((c, i) => {
                c.color = new THREE.Color(c.hex || '#64748b');
                q.setFromAxisAngle(Y_AXIS, c.rot); m4.compose(c.pos, q, one);
                paint.setMatrixAt(i, m4); dark.setMatrixAt(i, m4); lit.setMatrixAt(i, m4); sh.setMatrixAt(i, m4);
                paint.setColorAt(i, c.color);
                FLAGS.forEach(f => { if (c[f]) byKind[f].push(i); });
            });
            [paint, dark, lit, sh].forEach(m => { m.computeBoundingSphere(); m.frustumCulled = false; world.add(m); });
            // the glows under the cars that need a look: each kind its own colour
            FLAGS.forEach(f => {
                const idx = byKind[f]; if (!idx.length) return;
                const mat = own(new THREE.MeshBasicMaterial({ map: glowTex, transparent: true, depthWrite: false, blending: THREE.AdditiveBlending, toneMapped: false }));
                const mesh = own(new THREE.InstancedMesh(markGeo, mat, idx.length)), color = new THREE.Color(KIND[f]);
                const big = f === 'old' ? 1.12 : f === 'isNew' ? 0.86 : 1;
                idx.forEach((ci, j) => {
                    const c = cars[ci]; q.setFromAxisAngle(Y_AXIS, c.rot);
                    m4.compose(new THREE.Vector3(c.pos.x, c.pos.y + 0.03 + (f === 'old' ? 0.004 : 0), c.pos.z), q, new THREE.Vector3(4.6 * big, 1, 7.6 * big));
                    mesh.setMatrixAt(j, m4); mesh.setColorAt(j, color);
                });
                mesh.frustumCulled = false; mesh.renderOrder = 2; world.add(mesh);
                markers[f] = { mesh, idx, color };
            });
        }
        // a name tag over every car (shown by placeTags)
        const icon = c => c.res ? '🔒 ' : c.road ? '🚚 ' : c.old ? '⏳ ' : c.isNew ? '✨ ' : '';
        cars.forEach((c, i) => {
            const t = document.createElement('div');
            t.className = 'yd-tag' + (c.res ? ' res' : c.road ? ' road' : c.old ? ' old' : c.isNew ? ' new' : '');
            t.dataset.i = i;
            const dot = document.createElement('i'); dot.style.background = c.hex || '#64748b';
            t.append(document.createElement('u'), dot, document.createTextNode(icon(c) + (c.name || c.title || '')));
            tagLayer.appendChild(t); c.tag = t; c.tw = 0; c.tagOn = false;
        });
        applyNums();
        // the live «reserved»: a ring that swells over the car
        pulseRing = new THREE.Mesh(own(new THREE.RingGeometry(2.4, 3.2, 48)), own(new THREE.MeshBasicMaterial({ color: 0xfbbf24, transparent: true, opacity: 0, blending: THREE.AdditiveBlending, depthWrite: false, side: THREE.DoubleSide })));
        pulseRing.rotation.x = -Math.PI / 2; pulseRing.visible = false; world.add(pulseRing);
        // the car tapped: a white ring
        selRing = new THREE.Mesh(own(new THREE.RingGeometry(2.55, 2.9, 48)), own(new THREE.MeshBasicMaterial({ color: 0xffffff, transparent: true, opacity: 0.95, blending: THREE.AdditiveBlending, depthWrite: false, side: THREE.DoubleSide })));
        selRing.rotation.x = -Math.PI / 2; selRing.scale.set(1, 1.5, 1); selRing.visible = false; world.add(selRing);
        // the car the replay drives
        ghostPaint = own(paintMat.clone());
        ghost = new THREE.Group();
        ghost.add(new THREE.Mesh(geos.paint, ghostPaint), new THREE.Mesh(geos.dark, darkMat), new THREE.Mesh(geos.lights, lightMat), new THREE.Mesh(shadowGeo, shadowMat));
        const gg = new THREE.Mesh(markGeo, own(new THREE.MeshBasicMaterial({ map: glowTex, color: 0xffffff, transparent: true, opacity: 0.7, blending: THREE.AdditiveBlending, depthWrite: false })));
        gg.scale.set(5.2, 1, 8.4); gg.position.y = 0.05; ghost.add(gg); ghost.userData.glow = gg;
        if (SZ) dress(S, ang);
        ghost.visible = false; world.add(ghost);

        controls.maxDistance = Math.max(160, S * 1.2);
        recolor();
        return fit(worldBox, top ? POLAR_TOP : POLAR_ANGLE, 0, bestAz(worldBox, top ? POLAR_TOP : POLAR_ANGLE));
    }

    /* ══ 🎄 the season's yard: a lit tree in the square, lights and snow round every branch, firs in the night, gift bows ══ */
    function dress(S, ang) {
        const g = new THREE.Group(); world.add(g); deco = { mats: [], snow: null, bows: null };
        const r = rand(41), m4 = new THREE.Matrix4(), q = new THREE.Quaternion(), P = [], C = [], F = [];
        const bulb = (x, y, z, i, size) => { P.push(x, y, z); C.push(...LIGHTS[i % LIGHTS.length]); F.push(r(), size); };
        const matte = own(new THREE.MeshStandardMaterial({ vertexColors: true, roughness: .92, metalness: 0, flatShading: true }));
        const snowMat = own(new THREE.MeshStandardMaterial({ color: 0x8fa3cc, roughness: 1, metalness: 0 }));

        /* the tree */
        const tiers = [[4.1, 4.1, 1.1], [3.45, 3.7, 3.5], [2.75, 3.3, 5.7], [2.05, 2.9, 7.7], [1.3, 2.6, 9.6]];
        g.add(new THREE.Mesh(own(firGeometry(tiers, 18, 5)), matte), new THREE.Mesh(own(giftsGeometry(9)), own(new THREE.MeshStandardMaterial({ vertexColors: true, roughness: .55 }))));
        const star = new THREE.Sprite(own(new THREE.SpriteMaterial({ map: own(starTexture()), transparent: true, depthWrite: false, toneMapped: false }))); star.position.y = 13; star.scale.setScalar(6.4); star.renderOrder = 5; g.add(star);
        for (let i = 0; i < 130; i++) {   // its lights, wound round it from the bottom to the top
            const k = i / 130, y = 1.7 + k * 9.6, t = k * Math.PI * 2 * 8.5;
            let R = .3; tiers.forEach(([rad, h, y0]) => { if (y >= y0 && y <= y0 + h) R = Math.max(R, rad * (1 - (y - y0) / h)); });
            bulb(Math.cos(t) * (R + .12), y, Math.sin(t) * (R + .12), Math.floor(r() * 6), 1 + r() * .35);
        }

        /* round every branch: posts with strings of lights, and snow pushed to the sides; along its road too */
        const posts = [], cable = [], mounds = [];
        const mound = (v, w, h, a) => mounds.push([v.x, v.z, w, h, a + (r() - .5) * .5]);
        const warm = own(new THREE.MeshBasicMaterial({ map: glowTex, color: 0xff8a24, transparent: true, opacity: .42, blending: THREE.AdditiveBlending, depthWrite: false, toneMapped: false }));
        lots.forEach(L => {
            const pool = new THREE.Mesh(markGeo, warm); pool.scale.set(L.W * 1.75 + 8, 1, L.D * 1.75 + 8); pool.position.y = .008; L.g.add(pool);
            const W = L.W / 2 + .55, D = L.D / 2 + .55, gate = ROAD_W / 2 + .9, at = (x, y, z) => L.g.localToWorld(new THREE.Vector3(x, y, z));
            const path = [[gate, D], [W, D], [W, -D], [-W, -D], [-W, D], [-gate, D]];
            for (let i = 0; i < path.length - 1; i++) {
                const [ax, az] = path[i], [bx, bz] = path[i + 1], len = Math.hypot(bx - ax, bz - az); if (len < .8) continue;
                const parts = Math.max(1, Math.round(len / 9));
                for (let j = 0; j < parts; j++) {
                    const x0 = ax + (bx - ax) * j / parts, z0 = az + (bz - az) * j / parts, x1 = ax + (bx - ax) * (j + 1) / parts, z1 = az + (bz - az) * (j + 1) / parts, l = len / parts, nb = Math.max(2, Math.round(l / 1.15));
                    posts.push(at(x0, 0, z0)); if (i === path.length - 2 && j === parts - 1) posts.push(at(x1, 0, z1));
                    let last = null;
                    for (let b = 0; b <= nb; b++) { const u = b / nb, v = at(x0 + (x1 - x0) * u, 3.1 - Math.min(.95, l * .09) * 4 * u * (1 - u), z0 + (z1 - z0) * u); if (last) cable.push(last.x, last.y, last.z, v.x, v.y, v.z); last = v; if (b && b < nb) bulb(v.x, v.y - .14, v.z, P.length / 3 | 0, .95); }
                }
                for (let d = .4; d < len; d += 1.3 + r() * 1.1) { const u = d / len, nx = (bz - az) / len, nz = -(bx - ax) / len, o = 1.15 + r() * .75; mound(at(ax + (bx - ax) * u + nx * -o, 0, az + (bz - az) * u + nz * -o), 1.7 + r() * 1.5, .3 + r() * .42, L.phi - Math.atan2(bz - az, bx - ax)); }
            }
            const side = new THREE.Vector3(L.dir.z, 0, -L.dir.x);
            for (let d = PLAZA_R + 1.8; d < L.R - L.D / 2 - 1.6; d += 1.5 + r() * 1.2) [-1, 1].forEach(k => mound(L.dir.clone().multiplyScalar(d).addScaledVector(side, k * (ROAD_W / 2 + .95 + r() * .5)), 1.4 + r() * 1.1, .2 + r() * .3, -Math.atan2(L.dir.z, L.dir.x)));
        });
        for (let t = 0; t < 6.28; t += .13 + r() * .1) if (!ang.some(a => Math.abs(Math.atan2(Math.sin(t - a), Math.cos(t - a))) < .42)) mound(new THREE.Vector3(Math.cos(t) * (PLAZA_R + .9), 0, Math.sin(t) * (PLAZA_R + .9)), 1.4 + r() * 1.1, .26 + r() * .34, -t - Math.PI / 2);
        const postM = own(new THREE.InstancedMesh(own(new THREE.CylinderGeometry(.07, .09, 3.2, 6)), own(new THREE.MeshStandardMaterial({ color: 0x3b475e, roughness: .6 })), posts.length));
        posts.forEach((v, i) => postM.setMatrixAt(i, m4.makeTranslation(v.x, 1.6, v.z)));
        const cg = own(new THREE.BufferGeometry()); cg.setAttribute('position', new THREE.Float32BufferAttribute(cable, 3));
        const mg = own(new THREE.SphereGeometry(1, 11, 5, 0, Math.PI * 2, 0, Math.PI / 2)), moundM = own(new THREE.InstancedMesh(mg, snowMat, mounds.length));
        mounds.forEach(([x, z, w, h, a], i) => { q.setFromAxisAngle(Y_AXIS, a); moundM.setMatrixAt(i, m4.compose(new THREE.Vector3(x, 0, z), q, new THREE.Vector3(w, h, .72 + w * .2))); });
        g.add(postM, new THREE.LineSegments(cg, own(new THREE.LineBasicMaterial({ color: 0x55657f, transparent: true, opacity: .7 }))), moundM);

        /* firs in the night round the yard, clear of the branches and the roads (they never hide a car) */
        const firs = [], far = (x, z) => lots.every(L => { const v = L.g.worldToLocal(new THREE.Vector3(x, 0, z)), dx = Math.max(0, Math.abs(v.x) - L.W / 2), dz = Math.max(0, Math.abs(v.z) - L.D / 2), k = x * L.dir.x + z * L.dir.z; return Math.hypot(dx, dz) > 9 && !(k > 0 && k < L.R && Math.abs(x * L.dir.z - z * L.dir.x) < 8); }) && Math.hypot(x, z) > PLAZA_R + 8;
        const rx = (worldBox.max.x - worldBox.min.x) / 2 + 26, rz = (worldBox.max.z - worldBox.min.z) / 2 + 26, ox = (worldBox.max.x + worldBox.min.x) / 2, oz = (worldBox.max.z + worldBox.min.z) / 2;
        for (let i = 0; i < 400 && firs.length < 34; i++) { const x = ox + (r() * 2 - 1) * rx, z = oz + (r() * 2 - 1) * rz; if (far(x, z) && firs.every(f => Math.hypot(f[0] - x, f[1] - z) > 5)) firs.push([x, z, .62 + r() * .75]); }
        if (firs.length) {
            const fm = own(new THREE.InstancedMesh(own(firGeometry([[1.9, 2.5, .8], [1.45, 2.2, 2.3], [.95, 1.9, 3.7]], 12, 3)), matte, firs.length));
            firs.forEach(([x, z, k], i) => { q.setFromAxisAngle(Y_AXIS, r() * 6); fm.setMatrixAt(i, m4.compose(new THREE.Vector3(x, 0, z), q, new THREE.Vector3(k, k * (1 + r() * .25), k))); });
            g.add(fm);
        }
        [postM, moundM].forEach(m => { m.frustumCulled = false; });

        /* the bulbs, and the falling snow */
        const uni = () => ({ uT: { value: 0 }, uP: { value: 800 }, uD: { value: 1 } });
        const bg = own(new THREE.BufferGeometry()); bg.setAttribute('position', new THREE.Float32BufferAttribute(P, 3)); bg.setAttribute('aC', new THREE.Float32BufferAttribute(C, 3)); bg.setAttribute('aF', new THREE.Float32BufferAttribute(F, 2));
        const bm = own(new THREE.ShaderMaterial({ uniforms: uni(), vertexShader: BULB_V, fragmentShader: BULB_F, transparent: true, depthWrite: false, blending: THREE.AdditiveBlending }));
        const bulbs = new THREE.Points(bg, bm); bulbs.renderOrder = 4; bulbs.frustumCulled = false; g.add(bulbs); deco.mats.push(bm);
        if (!snowOff) {
            const n = cv.clientWidth < 700 ? 620 : 1150, R3 = new Float32Array(n * 3); for (let i = 0; i < R3.length; i++) R3[i] = r();
            const sg = own(new THREE.BufferGeometry()); sg.setAttribute('position', new THREE.BufferAttribute(new Float32Array(n * 3), 3)); sg.setAttribute('aR', new THREE.BufferAttribute(R3, 3));
            const sm = own(new THREE.ShaderMaterial({ uniforms: Object.assign(uni(), { uS: { value: 128 }, uC: { value: new THREE.Vector3() }, uA: { value: 1 } }), vertexShader: SNOW_V, fragmentShader: SNOW_F, transparent: true, depthWrite: false }));
            deco.snow = new THREE.Points(sg, sm); deco.snow.frustumCulled = false; deco.snow.renderOrder = 8; g.add(deco.snow); deco.mats.push(sm);
        }

        /* a gift bow on every reserved car (and on a car as it is sold, in the live events) */
        const idx = []; cars.forEach((c, i) => { if (c.res) idx.push(i); });
        const bowG = own(bowGeometry()), bowM = own(new THREE.MeshStandardMaterial({ metalness: .25, roughness: .38, emissive: 0x5a3a00, emissiveIntensity: .8 }));
        if (idx.length) {
            const mesh = own(new THREE.InstancedMesh(bowG, bowM, idx.length)), color = new THREE.Color('#fbbf24'); mesh.frustumCulled = false;
            idx.forEach((ci, j) => { const c = cars[ci]; q.setFromAxisAngle(Y_AXIS, c.rot); mesh.setMatrixAt(j, m4.compose(c.pos, q, new THREE.Vector3(1, 1, 1))); mesh.setColorAt(j, color); });
            g.add(mesh); deco.bows = { mesh, idx, color };
        }
        const gb = new THREE.Mesh(bowG, own(new THREE.MeshStandardMaterial({ color: 0xef4444, metalness: .2, roughness: .4, emissive: 0x5a0c0c, emissiveIntensity: .8 }))); gb.visible = false; ghost.add(gb); ghost.userData.bow = gb;
        sUntil = 0; decoWake();
    }

    /* ── a tap: a car → its quick look · a sign → fly to that branch ── */
    const ray = new THREE.Raycaster(), ndc = new THREE.Vector2();
    let down = null, lastUp = null;
    function hitAt(x, y) {
        const r = cv.getBoundingClientRect(); ndc.set((x - r.left) / r.width * 2 - 1, -((y - r.top) / r.height) * 2 + 1);
        ray.setFromCamera(ndc, camera);
        const s = ray.intersectObjects(signs, false); if (s.length) return s[0];
        const c = paint ? ray.intersectObject(paint, false) : [];
        return c.length ? c[0] : null;
    }
    function select(i) {
        if (!selRing) return;
        const mark = (k, on) => { const c = cars[k]; if (!c) return; if (c.tag) c.tag.classList.toggle('sel', on); if (c.badge) c.badge.classList.toggle('sel', on); };
        if (selIdx >= 0) mark(selIdx, false);
        selIdx = i;
        if (i >= 0) mark(i, true);
        if (i < 0) { selRing.visible = false; invalidate(); return; }
        const c = cars[i]; selRing.position.set(c.pos.x, c.pos.y + 0.05, c.pos.z); selRing.rotation.z = c.rot; selRing.visible = true; invalidate();
    }
    // (on the container, while the event is on its way down: decided before the 3D controls see it)
    el.addEventListener('pointerdown', e => {
        if (deco) decoWake();
        if (e.target !== cv) return;
        // on the page a finger moved sideways turns the yard, up or down scrolls the page (the canvas is touch-action
        // pan-y: the browser takes the vertical ones), two fingers zoom; the full screen yard takes every gesture
        controls.enabled = !playing;
        down = { x: e.clientX, y: e.clientY, t: performance.now(), far: 0, touch: e.pointerType === 'touch' }; lastUp = null;
    }, true);
    el.addEventListener('pointermove', e => { if (down && e.target === cv) down.far = Math.max(down.far, Math.hypot(e.clientX - down.x, e.clientY - down.y)); }, true);
    el.addEventListener('pointerup', e => {
        if (!down) return;
        lastUp = { far: Math.max(down.far, Math.hypot(e.clientX - down.x, e.clientY - down.y)), dt: performance.now() - down.t, touch: down.touch }; down = null;
    }, true);
    // the tap itself on «click»: a phone sends one after the finger lifts — had the car opened on «pointerup»,
    // that click would land on the car's sheet (just opened over the yard) and close it at once
    cv.addEventListener('click', e => {
        const u = lastUp; lastUp = null;
        if (!u || u.far > 8 || u.dt > 650 || playing) return;   // a drag that turned the yard is not a tap
        const h = hitAt(e.clientX, e.clientY);
        if (h && h.object.isSprite) { const L = h.object.userData.lot; select(-1); if (opts.onLot) opts.onLot(L.key); else fit(L.box, top ? POLAR_TOP : POLAR_ANGLE, 850, null, 0.84); return; }   // (the page opens that branch: its list, its filter, the flight)
        if (u.touch && carsNear(e.clientX, e.clientY, 18).length >= 2) {   // several cars under one finger: closer first — the next tap picks the right one
            const b = new THREE.Box3(); carsNear(e.clientX, e.clientY, 70).forEach(i => b.expandByPoint(cars[i].pos));
            select(-1); fit(b.expandByScalar(3), top ? POLAR_TOP : POLAR_ANGLE); return;
        }
        if (h && h.object === paint && h.instanceId != null) { select(h.instanceId); if (opts.onPick) opts.onPick(cars[h.instanceId].id); return; }
        const n = nearCar(e.clientX, e.clientY, 30);   // a finger is wider than a small car: the nearest lit car within reach
        if (n >= 0) { select(n); if (opts.onPick) opts.onPick(cars[n].id); return; }
        select(-1);
    });
    function screenDist(i, x, y, r, v) { v.copy(cars[i].pos).setY(0.6).project(camera); return v.z > 1 ? Infinity : Math.hypot(r.left + (v.x + 1) / 2 * r.width - x, r.top + (1 - v.y) / 2 * r.height - y); }
    function nearCar(x, y, reach) {   // the nearest lit car on screen within reach (px), or -1
        const r = cv.getBoundingClientRect(), v = new THREE.Vector3(); let best = -1, bd = reach;
        cars.forEach((c, i) => { if (!isLit(i)) return; const d = screenDist(i, x, y, r, v); if (d < bd) { bd = d; best = i; } });
        return best;
    }
    function carsNear(x, y, reach) {   // every lit car on screen within reach (px)
        const r = cv.getBoundingClientRect(), v = new THREE.Vector3(), out = [];
        cars.forEach((c, i) => { if (isLit(i) && screenDist(i, x, y, r, v) <= reach) out.push(i); });
        return out;
    }
    el.addEventListener('pointercancel', () => { down = null; }, true);
    // on the page a wheel scrolls it; Ctrl + wheel (or the full screen yard) zooms
    el.addEventListener('wheel', e => { if (e.target === cv && !isFull && !e.ctrlKey) e.stopPropagation(); }, { capture: true });
    // the pointer over a car or a sign (mouse), looked at a few times a second: the car's name shows
    let hoverAt = 0;
    cv.addEventListener('pointermove', e => {
        if (e.pointerType !== 'mouse' || down) return;
        const now = performance.now(); if (now - hoverAt < 110) return; hoverAt = now;
        const h = hitAt(e.clientX, e.clientY); cv.style.cursor = h ? 'pointer' : 'grab';
        const hi = h && h.object === paint && h.instanceId != null ? h.instanceId : -1;
        if (hi !== hoverIdx) { hoverIdx = hi; invalidate(); }
    });
    cv.addEventListener('pointerleave', () => { if (hoverIdx >= 0) { hoverIdx = -1; invalidate(); } });
    tagLayer.addEventListener('click', e => {
        const t = e.target.closest('.yd-tag,.yd-num'); if (!t || playing) return;
        const i = +t.dataset.i; if (!cars[i]) return;
        select(i); if (opts.onPick) opts.onPick(cars[i].id);
    });
    cv.addEventListener('webglcontextlost', e => { e.preventDefault(); lost = true; if (raf) { cancelAnimationFrame(raf); raf = 0; } if (opts.onFail) opts.onFail('lost'); });

    function full(on) { isFull = !!on; cv.style.touchAction = isFull ? 'none' : 'pan-y'; setTimeout(resize, 30); }
    full(false);

    /* ── «ما تحرّك اليوم»: each event driven in the yard, the camera following ── */
    function drive(points, hex, ms, appear, vanish, follow = true) {
        if (!ghost) return Promise.resolve();
        const curve = new THREE.CatmullRomCurve3(points, false, 'centripetal');
        ghostPaint.color.set(hex || '#94a3b8'); ghost.visible = true;
        const az = controls.getAzimuthalAngle(), off = new THREE.Vector3().setFromSphericalCoords(reduced() ? 90 : 52, POLAR_ANGLE, az);
        const p = curve.getPointAt(0);
        ghost.position.copy(p); ghost.scale.setScalar(appear ? 0.35 : 1);
        return (follow ? fly(p.clone().add(off), p, 450) : Promise.resolve()).then(() => tween(ms, k => {
            const e = ease(k), pt = curve.getPointAt(e), tg = curve.getTangentAt(Math.min(0.999, Math.max(0.001, e)));
            ghost.position.copy(pt); ghost.rotation.y = Math.atan2(tg.x, tg.z);
            const s = appear && k < 0.12 ? 0.35 + k / 0.12 * 0.65 : vanish && k > 0.86 ? Math.max(0.05, 1 - (k - 0.86) / 0.14) : 1;
            ghost.scale.setScalar(s);
            if (follow) { controls.target.lerp(pt, 0.12); camera.position.copy(controls.target).add(off); camera.lookAt(controls.target); }
        })).then(() => { ghost.visible = false; ghost.scale.setScalar(1); });
    }
    /* the live events: each one played where it happened, a note over it; the camera is the person's */
    const T = AR ? { move: 'نُقلت', add: 'أُضيفت', sold: 'بيعت', res: 'حُجزت', unres: 'أُلغي حجزها', by: '👤 ', ch: 'الشاسيه ' } : { move: 'Moved', add: 'Added', sold: 'Sold', res: 'Reserved', unres: 'Unreserved', by: '👤 ', ch: 'Chassis ' };
    const ICON = { move: '🚚', add: '➕', sold: '💰', res: '🔒', unres: '🔓' };
    const escH = t => String(t == null ? '' : t).replace(/[&<>"']/g, ch => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ch]));
    function evHtml(e) {
        const where = e.k === 'move' ? escH(e.from) + ' ← ' + escH(e.to) : '📍 ' + escH(e.to);
        return '<b>' + ICON[e.k] + ' ' + T[e.k] + ' · <bdi>' + escH(e.car) + '</bdi></b><span>' + where + '</span>' + (e.ch ? '<small class="ch">' + T.ch + '<bdi>' + escH(e.ch) + '</bdi></small>' : '') + '<small>' + (e.by ? T.by + '<bdi>' + escH(e.by) + '</bdi> · ' : '') + '🕐 ' + escH(e.at) + '</small>';
    }
    function flashLot(L, hex, ms) {
        L.flash.material.color.set(hex);
        return tween(ms, k => { L.flash.material.opacity = Math.sin(k * Math.PI) * 0.9; L.edgeMat.color.set(k < 0.85 ? hex : '#38bdf8'); })
            .then(() => { L.flash.material.opacity = 0; L.edgeMat.color.set('#38bdf8'); invalidate(); });
    }
    function pulseCar(c, hex, ms) {
        if (!pulseRing || !c) return tween(ms, () => {});
        pulseRing.material.color.set(hex); pulseRing.position.set(c.pos.x, c.pos.y + 0.06, c.pos.z); pulseRing.visible = true;
        return tween(ms, k => { const w = Math.sin(k * Math.PI * 3) * 0.5 + 0.5; pulseRing.scale.setScalar(0.85 + w * 0.5); pulseRing.material.opacity = (1 - k * 0.6) * (0.5 + w * 0.5); })
            .then(() => { pulseRing.visible = false; invalidate(); });
    }
    let liveBusy = false;
    const _ga = new THREE.Vector3();
    /* 🎄 round the tree, the way a roundabout is driven here (anticlockwise): from one direction to another */
    function round(a, b) {
        const R = 7, pts = []; let sweep = (a - b) % (2 * Math.PI); if (sweep < 0) sweep += 2 * Math.PI; if (sweep < 0.7) sweep += 2 * Math.PI;
        const n = Math.max(2, Math.round(sweep / 0.5)); for (let i = 0; i <= n; i++) { const t = a - .3 - (sweep - .6) * i / n; pts.push(new THREE.Vector3(Math.cos(t) * R, 0.02, Math.sin(t) * R)); }
        return pts;
    }
    const dirAng = L => Math.atan2(L.dir.z, L.dir.x);
    async function playEvent(e, follow, pace = 1) {   // pace: shorter in the replay (it shows many in a row)
        if (ghost && ghost.userData.bow) ghost.userData.bow.visible = e.k === 'sold';   // a car sold leaves with a bow on
        const to = lotsByLabel.get(String(e.to)), from = e.from ? lotsByLabel.get(String(e.from)) : null, mid = new THREE.Vector3(0, 0.02, 0);
        const slow = (reduced() ? 0.3 : 1) * pace, onGhost = () => _ga.copy(ghost.position).setY(3.2);
        if (e.k === 'move' && from && to) { showEv(evHtml(e), 'move', onGhost); await drive([from.inside, from.gate, from.edge, ...(deco ? round(dirAng(from), dirAng(to)) : [mid]), to.edge, to.gate, to.inside], e.hex, (deco ? 4600 : 3800) * slow, false, false, follow); }
        else if (e.k === 'add' && to) { showEv(evHtml(e), 'add', onGhost); await drive([...(deco ? round(dirAng(to) + 2.6, dirAng(to)) : [mid]), to.edge, to.gate, to.inside], e.hex, (deco ? 3300 : 2700) * slow, true, false, follow); }
        else if (e.k === 'sold' && to) { showEv(evHtml(e), 'sold', onGhost); await drive([to.inside, to.gate, to.edge, ...(deco ? round(dirAng(to), dirAng(to) - 2.8) : [mid])], e.hex, (deco ? 3300 : 2700) * slow, false, true, follow); }
        else if ((e.k === 'res' || e.k === 'unres') && to) {
            const c = e.id ? cars.find(x => x.id === +e.id) : null, hex = e.k === 'res' ? '#fbbf24' : '#94a3b8';
            showEv(evHtml(e), e.k, () => c ? _ga.copy(c.pos).setY(2.6) : _ga.copy(to.g.position).setY(3));
            if (follow) { const cc = (c ? c.pos : to.g.position).clone(); cc.y = 0; const az = controls.getAzimuthalAngle(); await fly(new THREE.Vector3().setFromSphericalCoords(Math.max(40, to.W + to.D), POLAR_ANGLE, az).add(cc), cc, reduced() ? 0 : 600); }
            await (c ? pulseCar(c, hex, 2800 * slow) : flashLot(to, hex, 2400 * slow));
        } else return false;
        await tween(follow ? 250 : 650, () => {});   // the note stays a moment
        hideEv();
        return true;
    }
    let liveEvents = [], liveOn = false, liveIdx = 0, liveTimer = 0;
    function liveNext(ms) { clearTimeout(liveTimer); liveTimer = setTimeout(liveStep, ms); }
    async function liveStep() {
        if (gone || !liveOn) return;
        if (!liveEvents.length || !world || paused || offscreen || playing || lost || document.hidden) { liveNext(1600); return; }
        if (liveIdx >= liveEvents.length) { liveIdx = 0; liveNext(3000); return; }   // a breath, then the day plays again
        const e = liveEvents[liveIdx++];
        liveBusy = true;
        let ran = false; try { ran = await playEvent(e, false); } catch (x) { hideEv(); }
        liveBusy = false;
        liveNext(ran ? 1100 : 30);
    }
    function live(events) {
        liveEvents = Array.isArray(events) ? events.filter(e => e && ICON[e.k]) : [];
        if (liveIdx > liveEvents.length) liveIdx = 0;
        if (!liveOn) { liveOn = true; liveNext(1200); }
    }
    async function replay(events, onStep) {
        if (playing || !world) return;
        while (liveBusy) await tween(120, () => {});   // the live event on screen finishes first
        playing = true; controls.enabled = false; select(-1);
        // the more there are, the quicker each one goes (a dozen in about half a minute)
        const slow = reduced() ? 0.3 : 1, pace = 0.68 * Math.max(0.62, Math.min(1, 8 / Math.max(1, events.length))), home = { p: camera.position.clone(), t: controls.target.clone() };
        try {
            for (let i = 0; i < events.length && playing; i++) {
                const e = events[i];
                if (onStep) onStep(i, e);
                if (!(await playEvent(e, true, pace))) await tween(800 * slow, () => {});
                if (playing) await tween(180 * slow, () => {});
            }
        } finally {
            playing = false; if (ghost) ghost.visible = false; hideEv(); controls.enabled = true;
            await fly(home.p, home.t, 900);
        }
    }

    const api = {
        set,
        match(ids, stay) { matchSet = ids ? new Set(ids.map(Number)) : null; if (matchSet && matchSet.size >= cars.length) matchSet = null; select(-1); recolor(); return stay ? Promise.resolve() : refit(); },   // stay: the camera keeps its place
        focus(kind) {
            focusKind = FLAGS.includes(kind) ? kind : 'all'; select(-1); recolor();
            if (focusKind !== 'all' && markers[focusKind] && !reduced()) { pulseKind = focusKind; pulseUntil = performance.now() + 2600; }
            return refit();
        },
        view(v) { top = v === 'top'; return refit(); },
        home() { matchSet = null; focusKind = 'all'; select(-1); recolor(); return fit(worldBox, top ? POLAR_TOP : POLAR_ANGLE, 850, bestAz(worldBox, top ? POLAR_TOP : POLAR_ANGLE)); },
        full,
        replay,
        stop() { if (!playing) return; playing = false; tweens.forEach(tw => { tw.t0 = -1e9; }); invalidate(); },   // the replay ends now: what is moving gets where it was going
        live,
        idle(on) { offscreen = !!on; if (!on) decoWake(); },
        snowing() { return !!(deco && deco.snow && deco.snow.visible && !snowOff); },
        snow(on) { snowOff = !on || reduced(); if (on) { sUntil = 0; decoWake(); } invalidate(); },   // «❄️ الثلج» in «المزيد», this device
        season(on) { SZ = on || null; if (lastData) set(lastData); },   // the season is over while the page is open: the everyday yard
        inset(px) { insetPx = Math.max(0, px | 0); resize(); },
        numbers(map) { numOf = map ? new Map(Object.keys(map).map(k => [+k, +map[k] || 0])) : null; applyNums(); },
        lot(key) { const L = lots.find(l => String(l.key) === String(key)); if (!L || !L.box) return Promise.resolve(); select(-1); return fit(L.box, top ? POLAR_TOP : POLAR_ANGLE, 850, null, 0.84); },   // a branch: a little closer, its cars big enough to name
        pick(id) {
            const i = cars.findIndex(c => c.id === +id); if (i < 0) return Promise.resolve();
            select(i); const b = new THREE.Box3().setFromCenterAndSize(cars[i].pos.clone(), new THREE.Vector3(9, 0, 13));
            return fit(b, top ? POLAR_TOP : POLAR_ANGLE);
        },
        _at(id) { const c = cars.find(x => x.id === +id); if (!c) return null; const v = c.pos.clone().setY(0.8).project(camera), r = cv.getBoundingClientRect(); return { x: r.left + (v.x + 1) / 2 * r.width, y: r.top + (1 - v.y) / 2 * r.height }; },
        counts() { const k = { all: cars.length }; FLAGS.forEach(f => { k[f] = cars.filter(c => c[f]).length; }); return k; },
        pause(on) { paused = !!on; if (paused && raf) { cancelAnimationFrame(raf); raf = 0; } if (!paused) { invalidate(); decoWake(); } },
        destroy() {
            gone = true; decoStop(); document.removeEventListener('visibilitychange', decoVis); playing = false; liveOn = false; clearTimeout(liveTimer); if (raf) cancelAnimationFrame(raf); ro.disconnect(); clear(); tagLayer.remove(); evEl.remove();
            [geos.paint, geos.dark, geos.lights, shadowGeo, markGeo, paintMat, darkMat, lightMat, shadowMat, shadowTex, glowTex, asphalt, roadMat, paintLine].forEach(x => x.dispose());
            if (scene.environment) scene.environment.dispose(); pmrem.dispose(); controls.dispose(); renderer.dispose(); cv.remove();
        },
    };
    resize();
    if (window.F1Yard) window.F1Yard.last = api;   // the yard on the page (handy from the browser's console)
    return api;
}

window.F1Yard = { supported, create };
window.dispatchEvent(new Event('f1yard-ready'));
