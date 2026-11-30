/* Source of yard3d.js. Rebuild (Node): npm i esbuild three@0.186.1 && npx esbuild dev/yard3d.src.js --bundle --minify --format=iife --target=es2019 --legal-comments=eof --outfile=yard3d.js */
/*
 * yard3d.js — «ساحة الفروع ثلاثية الأبعاد»: the dashboard's branch map as a 3D car yard at night (Three.js, bundled).
 *
 * Every branch is a parking lot, placed in its real direction from the others (the distances evened out),
 * joined to a square in the middle by a road. Every car in stock is a small car in its own colour, parked
 * in rows; the same signals as the flat map: a gold glow = reserved · a red glow = 60+ days in stock ·
 * a cyan glow = new (3 days or less) · on the road at the branch gate = on its way, not confirmed yet.
 * Each branch has a lit sign with its counts. Nothing about prices or people.
 *
 * Loaded by dashboard.php only when the map view is opened on a device that can run it; anything else
 * (or anyone who prefers it) keeps the flat map.
 *
 *   F1Yard.supported()                → can this device run it?
 *   F1Yard.create(el, opts)           → a yard drawn into el (a canvas is added)
 *        opts: { ar, onPick(id), onFail() }
 *     .set({ lots })                  lots: [{ key, label, ll: [lat, lng] | null, cars: [{ id, hex, title, res, old, isNew, road }] }]
 *     .match(ids | null)              the cars the search and filters leave: the others dim, and the camera fits them
 *     .focus(kind)                    'all' | 'res' | 'old' | 'road' | 'isNew' — only those cars lit, the camera fits them
 *     .view('angle' | 'top')          the overview, or straight down (no car hides another)
 *     .home()                         back to the whole yard
 *     .full(on)                       gestures: shared with the page (a finger scrolls it, a tap picks a car) or all for the yard
 *     .replay(events, onStep)         «ما تحرّك اليوم» driven in the yard → Promise · .stop()
 *     .counts()                       { all, res, old, road, isNew }
 *     .pause(on)  .destroy()
 *
 * It only draws when something moves (a finger, the camera flying, a replay), so an open yard costs
 * nothing while you read it.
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
function signTexture(lot, ar, font) {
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
    const t = new THREE.CanvasTexture(c); t.colorSpace = THREE.SRGBColorSpace; t.anisotropy = 4; return t;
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
    const renderer = new THREE.WebGLRenderer({ antialias: true, powerPreference: 'high-performance' });
    renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
    renderer.outputColorSpace = THREE.SRGBColorSpace;
    renderer.toneMapping = THREE.ACESFilmicToneMapping;
    renderer.toneMappingExposure = 1.12;
    renderer.setClearColor(BG, 1);
    const cv = renderer.domElement; cv.className = 'yd-cv'; el.appendChild(cv);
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
    let matchSet = null, focusKind = 'all', top = false, isFull = false, playing = false, gone = false;
    let selRing = null, ghost = null, ghostPaint = null;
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
        for (const tw of [...tweens]) { const k = Math.min(1, (now - tw.t0) / tw.ms); tw.fn(k); if (k >= 1) { tweens.delete(tw); tw.res(); } }
        const moved = controls.enabled && !playing ? controls.update() : false;
        if (pulseKind && markers[pulseKind]) {
            const m = markers[pulseKind].mesh.material;
            m.opacity = now < pulseUntil ? 0.55 + 0.45 * Math.cos((pulseUntil - now) / 1000 * Math.PI * 2.4) : 1;
            if (now >= pulseUntil) pulseKind = '';
        }
        placeSigns();
        renderer.render(scene, camera);
        const busy = tweens.size || moved || pulseKind;
        if (busy) {
            // a phone that cannot keep up draws fewer pixels (once)
            if (lastT && !slowChecked) { slowSamples.push(now - lastT); if (slowSamples.length >= 40) { slowChecked = true; slowSamples.sort((a, b) => a - b); if (slowSamples[20] > 45 && renderer.getPixelRatio() > 1) { renderer.setPixelRatio(1); resize(); } } }
            lastT = now; invalidate();
        } else lastT = 0;
    }
    controls.addEventListener('change', invalidate);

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

    function resize() {
        const w = el.clientWidth, h = el.clientHeight; if (!w || !h) return;
        renderer.setSize(w, h, false); camera.aspect = w / h; camera.updateProjectionMatrix(); invalidate();
    }
    const ro = new ResizeObserver(resize); ro.observe(el);

    /* ── the camera: fly, fit a box, the two views ── */
    function fly(pos, target, ms = 850) {
        if (reduced()) ms = 0;
        if (!ms) { camera.position.copy(pos); controls.target.copy(target); controls.update(); invalidate(); return Promise.resolve(); }
        const p0 = camera.position.clone(), t0 = controls.target.clone();
        return tween(ms, k => { const e = ease(k); camera.position.lerpVectors(p0, pos, e); controls.target.lerpVectors(t0, target, e); camera.lookAt(controls.target); });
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
        return { c, dist: Math.max(16, Math.max((hw + 4) / (t * camera.aspect), (hd * Math.cos(p) + 7) / t) * 1.15) };
    }
    function fit(box, polar, ms, az) {
        if (az == null) az = controls.getAzimuthalAngle();
        const f = fitDist(box, polar, az);
        controls.maxDistance = Math.max(controls.maxDistance, f.dist * 1.8);
        return fly(new THREE.Vector3().setFromSphericalCoords(f.dist, Math.max(polar, 0.001), az).add(f.c), f.c, ms);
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
        invalidate();
    }

    /* ── the yard ── */
    function clear() {
        if (world) scene.remove(world);
        owned.splice(0).forEach(x => x.dispose && x.dispose());
        world = null; lots = []; cars = []; paint = null; markers = {}; signs = []; lotsByLabel = new Map(); selRing = null; ghost = null;
    }
    function set(data) {
        clear();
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
        const groundTex = own(radial([[0, 'rgba(22,34,64,1)'], [0.55, 'rgba(14,22,44,.9)'], [1, 'rgba(6,10,22,0)']]));
        const ground = new THREE.Mesh(own(new THREE.PlaneGeometry(S, S)), own(new THREE.MeshBasicMaterial({ map: groundTex, transparent: true, depthWrite: false })));
        ground.rotation.x = -Math.PI / 2; ground.renderOrder = -1; world.add(ground);
        const plaza = new THREE.Mesh(own(new THREE.CircleGeometry(PLAZA_R, 48)), own(new THREE.MeshStandardMaterial({ color: 0x101831, roughness: 0.9 })));
        plaza.rotation.x = -Math.PI / 2; plaza.position.y = 0.016; world.add(plaza);
        const ring = new THREE.Mesh(own(new THREE.RingGeometry(PLAZA_R - 0.3, PLAZA_R, 64)), own(new THREE.MeshBasicMaterial({ color: 0x38bdf8, transparent: true, opacity: 0.55, blending: THREE.AdditiveBlending, depthWrite: false })));
        ring.rotation.x = -Math.PI / 2; ring.position.y = 0.02; world.add(ring);
        const hub = new THREE.Mesh(own(new THREE.PlaneGeometry(10, 10)), own(new THREE.MeshBasicMaterial({ map: glowTex, color: 0x38bdf8, transparent: true, opacity: 0.35, blending: THREE.AdditiveBlending, depthWrite: false })));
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
            const sp = new THREE.Sprite(own(new THREE.SpriteMaterial({ map: own(signTexture(L, AR, font)), transparent: true, depthTest: false, depthWrite: false })));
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
        // the car tapped: a white ring
        selRing = new THREE.Mesh(own(new THREE.RingGeometry(2.55, 2.9, 48)), own(new THREE.MeshBasicMaterial({ color: 0xffffff, transparent: true, opacity: 0.95, blending: THREE.AdditiveBlending, depthWrite: false, side: THREE.DoubleSide })));
        selRing.rotation.x = -Math.PI / 2; selRing.scale.set(1, 1.5, 1); selRing.visible = false; world.add(selRing);
        // the car the replay drives
        ghostPaint = own(paintMat.clone());
        ghost = new THREE.Group();
        ghost.add(new THREE.Mesh(geos.paint, ghostPaint), new THREE.Mesh(geos.dark, darkMat), new THREE.Mesh(geos.lights, lightMat), new THREE.Mesh(shadowGeo, shadowMat));
        const gg = new THREE.Mesh(markGeo, own(new THREE.MeshBasicMaterial({ map: glowTex, color: 0xffffff, transparent: true, opacity: 0.7, blending: THREE.AdditiveBlending, depthWrite: false })));
        gg.scale.set(5.2, 1, 8.4); gg.position.y = 0.05; ghost.add(gg); ghost.userData.glow = gg;
        ghost.visible = false; world.add(ghost);

        controls.maxDistance = Math.max(160, S * 1.2);
        recolor();
        return fit(worldBox, top ? POLAR_TOP : POLAR_ANGLE, 0, bestAz(worldBox, top ? POLAR_TOP : POLAR_ANGLE));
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
        if (i < 0) { selRing.visible = false; invalidate(); return; }
        const c = cars[i]; selRing.position.set(c.pos.x, c.pos.y + 0.05, c.pos.z); selRing.rotation.z = c.rot; selRing.visible = true; invalidate();
    }
    // (on the container, while the event is on its way down: decided before the 3D controls see it)
    el.addEventListener('pointerdown', e => {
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
        if (h && h.object.isSprite) { const L = h.object.userData.lot; select(-1); fit(L.box, top ? POLAR_TOP : POLAR_ANGLE); return; }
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
    // the pointer over a car or a sign (mouse), looked at a few times a second
    let hoverAt = 0;
    cv.addEventListener('pointermove', e => {
        if (e.pointerType !== 'mouse' || down) return;
        const now = performance.now(); if (now - hoverAt < 110) return; hoverAt = now;
        const h = hitAt(e.clientX, e.clientY); cv.style.cursor = h ? 'pointer' : 'grab';
    });
    cv.addEventListener('webglcontextlost', e => { e.preventDefault(); lost = true; if (raf) { cancelAnimationFrame(raf); raf = 0; } if (opts.onFail) opts.onFail('lost'); });

    function full(on) { isFull = !!on; cv.style.touchAction = isFull ? 'none' : 'pan-y'; setTimeout(resize, 30); }
    full(false);

    /* ── «ما تحرّك اليوم»: each event driven in the yard, the camera following ── */
    function drive(points, hex, ms, appear, vanish) {
        if (!ghost) return Promise.resolve();
        const curve = new THREE.CatmullRomCurve3(points, false, 'centripetal');
        ghostPaint.color.set(hex || '#94a3b8'); ghost.visible = true;
        const az = controls.getAzimuthalAngle(), off = new THREE.Vector3().setFromSphericalCoords(reduced() ? 90 : 52, POLAR_ANGLE, az);
        const p = curve.getPointAt(0);
        ghost.position.copy(p); ghost.scale.setScalar(appear ? 0.35 : 1);
        return fly(p.clone().add(off), p, 450).then(() => tween(ms, k => {
            const e = ease(k), pt = curve.getPointAt(e), tg = curve.getTangentAt(Math.min(0.999, Math.max(0.001, e)));
            ghost.position.copy(pt); ghost.rotation.y = Math.atan2(tg.x, tg.z);
            const s = appear && k < 0.12 ? 0.35 + k / 0.12 * 0.65 : vanish && k > 0.86 ? Math.max(0.05, 1 - (k - 0.86) / 0.14) : 1;
            ghost.scale.setScalar(s);
            controls.target.lerp(pt, 0.12); camera.position.copy(controls.target).add(off); camera.lookAt(controls.target);
        })).then(() => { ghost.visible = false; ghost.scale.setScalar(1); });
    }
    function flash(L, hex, ms) {
        L.flash.material.color.set(hex);
        const az = controls.getAzimuthalAngle(), c = L.box.getCenter(new THREE.Vector3()); c.y = 0;
        return fly(new THREE.Vector3().setFromSphericalCoords(Math.max(40, L.W + L.D), POLAR_ANGLE, az).add(c), c, reduced() ? 0 : 600)
            .then(() => tween(ms, k => { L.flash.material.opacity = Math.sin(k * Math.PI) * 0.9; L.edgeMat.color.set(k < 0.85 ? hex : '#38bdf8'); }))
            .then(() => { L.flash.material.opacity = 0; L.edgeMat.color.set('#38bdf8'); invalidate(); });
    }
    async function replay(events, onStep) {
        if (playing || !world) return;
        playing = true; controls.enabled = false; select(-1);
        const slow = reduced() ? 0.3 : 1, home = { p: camera.position.clone(), t: controls.target.clone() }, mid = new THREE.Vector3(0, 0.02, 0);
        try {
            for (let i = 0; i < events.length && playing; i++) {
                const e = events[i], to = lotsByLabel.get(String(e.to)), from = e.from ? lotsByLabel.get(String(e.from)) : null;
                if (onStep) onStep(i, e);
                if (e.k === 'move' && from && to) await drive([from.inside, from.gate, from.edge, mid, to.edge, to.gate, to.inside], e.hex, 2600 * slow, false, false);
                else if (e.k === 'add' && to) await drive([mid, to.edge, to.gate, to.inside], e.hex, 1900 * slow, true, false);
                else if (e.k === 'sold' && to) await drive([to.inside, to.gate, to.edge, mid], e.hex, 1900 * slow, false, true);
                else if ((e.k === 'res' || e.k === 'unres') && to) await flash(to, e.k === 'res' ? '#fbbf24' : '#94a3b8', 1300 * slow);
                else await tween(800 * slow, () => {});
                await tween(180 * slow, () => {});
            }
        } finally {
            playing = false; if (ghost) ghost.visible = false; controls.enabled = true;
            await fly(home.p, home.t, 900);
        }
    }

    const api = {
        set,
        match(ids) { matchSet = ids ? new Set(ids.map(Number)) : null; if (matchSet && matchSet.size >= cars.length) matchSet = null; select(-1); recolor(); return refit(); },
        focus(kind) {
            focusKind = FLAGS.includes(kind) ? kind : 'all'; select(-1); recolor();
            if (focusKind !== 'all' && markers[focusKind] && !reduced()) { pulseKind = focusKind; pulseUntil = performance.now() + 2600; }
            return refit();
        },
        view(v) { top = v === 'top'; return refit(); },
        home() { matchSet = null; focusKind = 'all'; select(-1); recolor(); return fit(worldBox, top ? POLAR_TOP : POLAR_ANGLE, 850, bestAz(worldBox, top ? POLAR_TOP : POLAR_ANGLE)); },
        full,
        replay,
        stop() { playing = false; },
        _at(id) { const c = cars.find(x => x.id === +id); if (!c) return null; const v = c.pos.clone().setY(0.8).project(camera), r = cv.getBoundingClientRect(); return { x: r.left + (v.x + 1) / 2 * r.width, y: r.top + (1 - v.y) / 2 * r.height }; },
        counts() { const k = { all: cars.length }; FLAGS.forEach(f => { k[f] = cars.filter(c => c[f]).length; }); return k; },
        pause(on) { paused = !!on; if (paused && raf) { cancelAnimationFrame(raf); raf = 0; } if (!paused) invalidate(); },
        destroy() {
            gone = true; playing = false; if (raf) cancelAnimationFrame(raf); ro.disconnect(); clear();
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
