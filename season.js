/*
 * season.js — the moving parts of «زينة رأس السنة» (added by season.php only while the season is on).
 *
 *   every page it is on   the string of lights, and snow lying on the bottom bar
 *   the dashboard         snow falling, the countdown card, the hat on the logo, the robot's wishes,
 *                         and at midnight (Cairo time) ten seconds counted down, then fireworks
 *   the sign-in page      lights, snow, a hat on its robot, a greeting
 *
 * It watches the clock itself: a page left open changes from the countdown to the greeting, to Christmas, and back
 * to the system's own look when the last day ends. The snow draws about 30 times a second, only while the page is
 * looked at; a weak phone gets the lights without it, and «❄️ الثلج» in «المزيد» stops it on one device.
 * Nothing here takes a tap away from the page, and an error in it never reaches the page.
 */
(function () {
    'use strict';
    var S = window.F1Season; if (!S || !S.kind || S.ran) return; S.ran = true;
    var D = document, AR = !!S.ar, NS = 'http://www.w3.org/2000/svg', full = S.kind === 'full', login = S.kind === 'login';
    var calm = false; try { calm = matchMedia('(prefers-reduced-motion: reduce)').matches; } catch (e) {}
    var skew = S.now - Date.now();                                   // the server's clock: a phone set wrong still counts right
    var now = function () { return Date.now() + skew; };
    if (S.preview) {                                                  // the admin's look at one moment of it
        if (S.preview === 'count' && S.t.ny - now() < 60000) { var sh = 2 * 864e5 + 5 * 36e5 + 12 * 6e4 - (S.t.ny - now()); Object.keys(S.t).forEach(function (k) { S.t[k] += sh; }); }
    }
    var get = function (k) { try { return localStorage.getItem(k); } catch (e) { return null; } };
    var put = function (k, v) { try { localStorage.setItem(k, v); } catch (e) {} };
    var $ = function (id) { return D.getElementById(id); };
    var safe = function (fn) { try { return fn(); } catch (e) { if (window.console) console.warn('season', e); } };
    function weak() {   // the lights only: too little memory or too few cores to add snow on top of the work
        var nv = navigator, ios = /iP(hone|ad|od)/.test(nv.userAgent) || (nv.platform === 'MacIntel' && nv.maxTouchPoints > 1);
        return (!ios && (nv.hardwareConcurrency || 4) < 4) || (nv.deviceMemory && nv.deviceMemory < 2);
    }
    function phase() {
        if (S.preview && !S.past) return S.preview;
        var n = now(), t = S.t;
        if ((n >= t.wx && n < t.wxe) || (n >= t.xm && n < t.xme)) return 'xmas';
        return n < t.ny ? 'count' : 'ny';
    }
    function rnd(seed) { return function () { seed = (seed + 0x6D2B79F5) | 0; var t = Math.imul(seed ^ (seed >>> 15), 1 | seed); t = (t + Math.imul(t ^ (t >>> 7), 61 | t)) ^ t; return ((t ^ (t >>> 14)) >>> 0) / 4294967296; }; }
    function svg(html, w, h, cls) {
        var s = D.createElementNS(NS, 'svg'); s.setAttribute('viewBox', '0 0 ' + w + ' ' + h); s.setAttribute('aria-hidden', 'true');
        if (cls) s.setAttribute('class', cls);
        s.innerHTML = html; return s;
    }
    var made = [], undo = [];                                         // everything added, so all of it can be taken away again
    function add(parent, el, first) { if (first) parent.insertBefore(el, parent.firstChild); else parent.appendChild(el); made.push(el); return el; }

    /* ── the string of lights ── */
    var BULB = [['#fcd34d', '#fffbeb'], ['#f87171', '#fee2e2'], ['#fcd34d', '#fffbeb'], ['#4ade80', '#dcfce7'], ['#fcd34d', '#fffbeb'], ['#60a5fa', '#dbeafe']];
    function garland() {
        var g = D.createElement('div'); g.className = 'sz-gar'; g.setAttribute('aria-hidden', 'true');
        var W = 0;
        function draw() {
            var w = Math.round(g.clientWidth); if (!w || w === W) return; W = w;
            var spans = Math.max(2, Math.round(w / (w < 700 ? 150 : 210))), sw = w / spans, sag = w < 700 ? 13 : 15, wire = '', off = '', lit = ['', '', ''], k = 0, r = rnd(7);
            for (var i = 0; i < spans; i++) {
                var x0 = i * sw, n = Math.max(4, Math.round(sw / 27));
                wire += 'M' + x0.toFixed(1) + ' -1Q' + (x0 + sw / 2).toFixed(1) + ' ' + (2 * sag) + ' ' + (x0 + sw).toFixed(1) + ' -1';
                for (var j = 0; j < n; j++, k++) {
                    var u = (j + .5) / n, x = x0 + sw * u, y = -1 + 2 * u * (1 - u) * (2 * sag + 1), a = (u - .5) * -26 + (r() - .5) * 14, c = BULB[k % BULB.length], tr = 'translate(' + x.toFixed(1) + ' ' + y.toFixed(1) + ') rotate(' + a.toFixed(0) + ')';
                    off += '<g transform="' + tr + '"><path d="M-2 0h4v3.4h-4z" fill="#334155"/><path d="M0 12.6C-3.5 10-3.9 6.6-2.6 3.4h5.2C3.9 6.6 3.5 10 0 12.6z" fill="' + c[0] + '" fill-opacity=".62"/></g>';
                    lit[k % 3] += '<g transform="' + tr + '"><circle cy="8" r="13" fill="url(#szl' + (k % BULB.length) + ')"/><path d="M0 12.6C-3.5 10-3.9 6.6-2.6 3.4h5.2C3.9 6.6 3.5 10 0 12.6z" fill="' + c[1] + '"/></g>';
                }
            }
            var defs = '<defs>' + BULB.map(function (c, q) { return '<radialGradient id="szl' + q + '"><stop offset="0" stop-color="' + c[0] + '" stop-opacity=".85"/><stop offset=".4" stop-color="' + c[0] + '" stop-opacity=".28"/><stop offset="1" stop-color="' + c[0] + '" stop-opacity="0"/></radialGradient>'; }).join('') + '</defs>';
            g.textContent = '';
            g.appendChild(svg('<path d="' + wire + '" fill="none" stroke="#1e293b" stroke-width="2.4"/><path d="' + wire + '" fill="none" stroke="#64748b" stroke-opacity=".6" stroke-width=".8"/>' + off, w, 38));
            lit.forEach(function (h, q) { g.appendChild(svg((q ? '' : defs) + h, w, 38, 'gl g' + q)); });
        }
        add(D.body, g); draw(); onWidth(g, draw);
    }
    var ros = [];
    function onWidth(el, fn) {
        if (window.ResizeObserver) { var o = new ResizeObserver(function () { safe(fn); }); o.observe(el); ros.push(o); }
        else window.addEventListener('resize', fn);
    }

    /* ── snow lying along the top edge of something (its rounded corners followed) ── */
    function snowOn(host, seed, deep) {
        if (!host) return;
        var s = svg('', 10, 28, 'sz-cap'), W = 0; add(host, s, true);
        function draw() {
            var w = Math.round(host.clientWidth); if (w < 40 || w === W) return; W = w;
            var cs = getComputedStyle(host), rad = Math.min(parseFloat(cs.borderTopLeftRadius) || 0, 40), r = rnd(seed + w), T = 9, d = deep || 1;
            var edge = function (x) { var q = x < rad ? rad - x : x > w - rad ? x - (w - rad) : 0; return T + rad - Math.sqrt(Math.max(0, rad * rad - q * q)); };
            var a = rad * .42, b = w - a, taper = function (x) { return Math.min(1, Math.min(x - a, b - x) / 26); };
            var p = 'M' + a.toFixed(1) + ' ' + edge(a).toFixed(1), x = a, px = a, py = edge(a);
            while (x < b) {                                            // the soft top
                x = Math.min(b, x + 16 + r() * 22);
                var y = edge(x) - (2.4 + r() * 4.6) * d * Math.max(0, taper(x));
                p += 'Q' + ((px + x) / 2).toFixed(1) + ' ' + (Math.min(py, y) - 1.6 * Math.max(.1, taper((px + x) / 2))).toFixed(1) + ' ' + x.toFixed(1) + ' ' + y.toFixed(1); px = x; py = y;
            }
            while (x > a) {                                            // and what hangs over the edge
                var st = 9 + r() * 20, nx = Math.max(a, x - st), m = (x + nx) / 2, dr = (2 + r() * r() * 15) * d * Math.max(.12, taper(m));
                p += 'C' + (x - st * .1).toFixed(1) + ' ' + (edge(x) + dr * 1.1).toFixed(1) + ' ' + (nx + st * .1).toFixed(1) + ' ' + (edge(nx) + dr * 1.1).toFixed(1) + ' ' + nx.toFixed(1) + ' ' + (edge(nx) + 1).toFixed(1); x = nx;
            }
            s.setAttribute('viewBox', '0 0 ' + w + ' 28'); s.setAttribute('preserveAspectRatio', 'none');
            var id = 'szc' + seed;
            s.innerHTML = '<defs><linearGradient id="' + id + '" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#fff"/><stop offset="1" stop-color="#cfe0f8"/></linearGradient></defs><path d="' + p + 'Z" fill="url(#' + id + ')"/>';
        }
        draw(); onWidth(host, draw);
    }

    /* ── a hat ── */
    var HAT = '<path d="M8 34C10 16 24 3 42 5c8 1 14 6 17 13 2 5 1 9-1 13-2-6-6-10-11-11 3 5 4 10 4 15z" fill="#dc2626"/><path d="M8 34C10 16 24 3 42 5 30 8 20 18 18 34z" fill="#ef4444"/><path d="M47 20c5 1 9 5 11 11 2-4 3-8 1-13-3-3-7-2-12 2z" fill="#991b1b"/>'
        + '<rect x="3" y="31" width="53" height="12" rx="6" fill="#f8fafc"/><path d="M8 38q5-3 9 0t9 0 9 0 9 0 7-1" stroke="#cbd5e1" stroke-width="1.6" fill="none" stroke-linecap="round"/><circle cx="58" cy="33" r="6.4" fill="#fff"/><circle cx="56.4" cy="31.4" r="2.4" fill="#e2e8f0"/>';
    function hat(host, cls, css) {
        if (!host) return;
        var h = D.createElement('span'); h.className = 'sz-hat' + (cls ? ' ' + cls : ''); h.setAttribute('aria-hidden', 'true'); if (css) h.style.cssText = css;
        h.appendChild(svg(HAT, 66, 46)); add(host, h); return h;
    }

    /* ── snow falling ── */
    var snow = null;
    function snowWanted() { return !calm && !weak() && get('f1cSnow') !== 'off'; }
    function snowStart() {
        if (snow || !snowWanted()) return;
        var c = D.createElement('canvas'); c.id = 'szSnow'; c.setAttribute('aria-hidden', 'true'); D.body.appendChild(c);
        var x = c.getContext('2d'), W = 0, H = 0, fl = [], sprite = D.createElement('canvas'), last = 0, raf = 0, sy = window.scrollY || 0, stop = false, slow = 0, stage = $('ydStage');
        sprite.width = sprite.height = 32; var q = sprite.getContext('2d'), gr = q.createRadialGradient(16, 16, 0, 16, 16, 16);
        gr.addColorStop(0, 'rgba(255,255,255,1)'); gr.addColorStop(.45, 'rgba(255,255,255,.85)'); gr.addColorStop(1, 'rgba(255,255,255,0)'); q.fillStyle = gr; q.fillRect(0, 0, 32, 32);
        function size() {
            var w = window.innerWidth, h = window.innerHeight; if (w === W && Math.abs(h - H) < 90) return;   // (a phone's address bar coming and going is not a new size)
            W = w; H = h; c.width = W; c.height = H;
            var n = Math.min(login ? 80 : 110, Math.round(W * H / (login ? 8200 : 10500)));
            while (fl.length < n) { var z = Math.random(); fl.push({ x: Math.random() * W, y: Math.random() * H, z: z * z, a: Math.random() * 6.28, s: .35 + Math.random() * .8 }); }
            fl.length = n;
        }
        function frame(t) {
            if (stop) return; raf = requestAnimationFrame(frame);
            if (t - last < 31) return;                                 // about 30 a second is plenty for snow
            var dt = Math.min(.08, (t - last) / 1000 || .033); last = t;
            var y1 = window.scrollY || 0, ds = Math.max(-60, Math.min(60, y1 - sy)); sy = y1;
            var t1 = performance.now();
            x.clearRect(0, 0, W, H);
            var yr = null; if (stage && window.F1Yard && F1Yard.last && F1Yard.last.snowing && F1Yard.last.snowing()) { yr = stage.getBoundingClientRect(); if (yr.bottom < 0 || yr.top > H || !yr.width) yr = null; }
            for (var i = 0; i < fl.length; i++) {
                var f = fl[i]; f.a += dt * f.s; f.y += (16 + 44 * f.z) * dt - ds * (.12 + .3 * f.z); f.x += Math.sin(f.a) * (5 + 9 * f.z) * dt + 3 * dt;
                if (f.y > H + 8) { f.y = -8; f.x = Math.random() * W; } else if (f.y < -10) f.y = H + 6;
                if (f.x > W + 8) f.x = -8; else if (f.x < -8) f.x = W + 8;
                if (yr && f.x > yr.left && f.x < yr.right && f.y > yr.top && f.y < yr.bottom) continue;
                var d = 2.6 + 6.4 * f.z; x.globalAlpha = .3 + .5 * f.z; x.drawImage(sprite, f.x - d / 2, f.y - d / 2, d, d);
            }
            x.globalAlpha = 1;
            if (performance.now() - t1 > 9 && ++slow > 40) { fl.length = Math.max(18, fl.length >> 1); slow = 0; }   // a phone that finds it heavy: half of it
        }
        function vis() { cancelAnimationFrame(raf); if (!D.hidden && !stop) { last = 0; raf = requestAnimationFrame(frame); } }
        size(); window.addEventListener('resize', size, { passive: true }); D.addEventListener('visibilitychange', vis); vis();
        snow = { stop: function () { stop = true; cancelAnimationFrame(raf); window.removeEventListener('resize', size); D.removeEventListener('visibilitychange', vis); c.remove(); snow = null; } };
    }
    function snowToggle(on) { put('f1cSnow', on ? 'on' : 'off'); if (on) snowStart(); else if (snow) snow.stop(); safe(function () { if (window.F1Yard && F1Yard.last && F1Yard.last.snow) F1Yard.last.snow(on); }); }

    /* ── fireworks: for a few seconds the page goes dark like the night, and the first one opens into the year.
       (a small one, without the dark, answers a tap on the card) Nothing under it stops working. ── */
    var fwOn = false, SPR = {};
    function spark(col) {   // one glowing point of a colour, drawn once
        if (SPR[col]) return SPR[col];
        var c = D.createElement('canvas'); c.width = c.height = 48; var g = c.getContext('2d'), r = g.createRadialGradient(24, 24, 0, 24, 24, 24);
        r.addColorStop(0, '#ffffff'); r.addColorStop(.13, '#ffffff'); r.addColorStop(.24, col); r.addColorStop(.42, col + '59'); r.addColorStop(1, col + '00'); g.fillStyle = r; g.fillRect(0, 0, 48, 48);
        return SPR[col] = c;
    }
    function fireworks(big, at) {
        if (fwOn || calm) return; fwOn = true;
        var c = D.createElement('canvas'); c.id = 'szFw'; if (big) c.className = 'night'; D.body.appendChild(c);
        var few = weak() ? .5 : 1, W = window.innerWidth, H = window.innerHeight, R = few < 1 ? 1 : Math.min(2, window.devicePixelRatio || 1), x = c.getContext('2d'), ps = [], rk = [], plan = [], t0 = 0, last = 0, end = big ? 7600 : 900;
        c.width = W * R; c.height = H * R; x.scale(R, R); x.lineCap = 'round';
        var COL = ['#ff5d5d', '#58e08a', '#67c7ff', '#ffd54a', '#e79bff', '#ff9a4d'], K = Math.min(1.25, Math.max(.8, W / 520));
        function burst(px, py, col, n, v, col2) {
            n = Math.round(n * few);
            for (var i = 0; i < n; i++) { var a = i / n * 6.283 + Math.random() * .12, ring = i % 3 ? 1 : .55, s = v * K * ring * (.7 + Math.random() * .38); ps.push({ x: px, y: py, vx: Math.cos(a) * s, vy: Math.sin(a) * s, l: 1, d: .5 + Math.random() * .3, c: i % 3 || !col2 ? col : col2, r: 1.5 + Math.random() * 1.1 }); }
        }
        function rocket(px, py, col, n, v, then) { rk.push({ x: px + (Math.random() - .5) * 60, y: H + 12, tx: px, ty: py, t: 0, c: col, n: n, v: v, then: then }); }
        function year() {   // where each spark goes: the points of the big number
            var o = D.createElement('canvas'), fs = Math.min(W * .36, H * .3, 260), ow = Math.ceil(fs * 2.7), oh = Math.ceil(fs * 1.15); o.width = ow; o.height = oh;
            var q = o.getContext('2d'); q.font = '900 ' + fs + 'px Cairo, "Segoe UI", Tahoma, sans-serif'; q.textAlign = 'center'; q.textBaseline = 'middle'; q.fillStyle = '#fff'; q.fillText(String(S.year), ow / 2, oh / 2);
            var im = q.getImageData(0, 0, ow, oh).data, st = Math.max(3.6, fs / (few < 1 ? 17 : 30)), odd = 0;
            for (var yy = 0; yy < oh; yy += st * .87, odd ^= 1) for (var xx = odd ? st / 2 : 0; xx < ow; xx += st) if (im[(Math.round(yy) * ow + Math.round(xx)) * 4 + 3] > 140)
                ps.push({ x: W / 2, y: H * .33, tx: W / 2 - ow / 2 + xx, ty: H * .33 - oh / 2 + yy, w: -Math.random() * .16, c: yy < oh * .4 ? '#fff0a8' : yy < oh * .62 ? '#ffd54a' : '#ffb02e', r: Math.max(1.5, st * .33), l: 1, d: .55 + Math.random() * .5, vx: 0, vy: 0, hold: 3.1 + Math.random() * .6, ph: Math.random() * 6.3 });
        }
        if (big) {
            rocket(W / 2, H * .33, '#ffd54a', 40, 190, year);
            [[.17, .2, 1250], [.84, .17, 1750], [.12, .56, 2550], [.89, .5, 3050], [.3, .12, 3750], [.72, .1, 4200], [.18, .3, 4950], [.83, .28, 5250], [.5, .18, 5700], [.33, .45, 6050], [.68, .42, 6200]].forEach(function (p, i) { plan.push({ t: p[2], f: function () { rocket(W * p[0], H * p[1], COL[i % 6], 66, 235, null); } }); });
        } else { var b = at || { x: W / 2, y: H * .3 }; burst(b.x, b.y, '#ffd54a', 42, 200, '#ffffff'); plan.push({ t: 190, f: function () { burst(b.x + 38, b.y - 24, '#ff5d5d', 32, 160); } }, { t: 360, f: function () { burst(b.x - 36, b.y - 16, '#58e08a', 32, 160); } }); }
        function dot(p, a, s) { x.globalAlpha = a; x.drawImage(spark(p.c), p.x - s / 2, p.y - s / 2, s, s); }
        function frame(t) {
            var dt = Math.min(.05, (t - last) / 1000), el = t - t0, i, p; last = t;
            while (plan.length && plan[0].t <= el) plan.shift().f();
            x.globalCompositeOperation = 'source-over'; x.clearRect(0, 0, W, H); x.globalCompositeOperation = 'lighter';
            for (i = rk.length - 1; i >= 0; i--) {
                p = rk[i]; p.t += dt / .95; var e = 1 - Math.pow(1 - Math.min(1, p.t), 2.6), rx = p.x + (p.tx - p.x) * e, ry = p.y + (p.ty - p.y) * e, e0 = 1 - Math.pow(1 - Math.min(1, Math.max(0, p.t - .1)), 2.6);
                x.globalAlpha = .75; x.strokeStyle = '#ffe9b0'; x.lineWidth = 1.8; x.beginPath(); x.moveTo(p.x + (p.tx - p.x) * e0, p.y + (p.ty - p.y) * e0); x.lineTo(rx, ry); x.stroke(); dot({ x: rx, y: ry, c: '#ffd54a' }, 1, 13);
                if (p.t >= 1) { rk.splice(i, 1); burst(p.tx, p.ty, p.c, p.n, p.v, '#ffffff'); if (p.then) p.then(); }
            }
            for (i = ps.length - 1; i >= 0; i--) {
                p = ps[i];
                if (p.hold) {
                    p.w += dt; var g = p.w <= 0 ? 0 : p.w >= .85 ? 1 : 1 - Math.pow(1 - p.w / .85, 4);
                    p.x = W / 2 + (p.tx - W / 2) * g; p.y = H * .33 + (p.ty - H * .33) * g;
                    dot(p, p.w < .85 ? .95 : .84 + .16 * Math.sin(p.w * 9 + p.ph), p.r * 6.2);
                    if (p.w > p.hold) { p.hold = 0; p.vx = (p.tx - W / 2) * .5 + (Math.random() - .5) * 60; p.vy = -30 - Math.random() * 70; }
                    continue;
                }
                p.vx *= 1 - 1.55 * dt; p.vy = p.vy * (1 - 1.35 * dt) + 82 * dt; p.x += p.vx * dt; p.y += p.vy * dt; p.l -= p.d * dt;
                if (p.l <= 0) { ps[i] = ps[ps.length - 1]; ps.pop(); continue; }
                var a = Math.min(1, p.l * 1.7) * (p.l < .4 ? .55 + .45 * Math.random() : 1);
                x.globalAlpha = a * .5; x.strokeStyle = p.c; x.lineWidth = p.r * .9; x.beginPath(); x.moveTo(p.x - p.vx * .085, p.y - p.vy * .085); x.lineTo(p.x, p.y); x.stroke(); dot(p, a, p.r * 5.6);
            }
            x.globalAlpha = 1;
            if (big && el > end - 900) c.classList.add('out');
            if (el < end || (ps.length && el < end + 1800) || rk.length) requestAnimationFrame(frame); else { c.remove(); fwOn = false; }
        }
        requestAnimationFrame(function (t) { last = t0 = t; frame(t); });
        if (big) { var say = D.createElement('div'); say.className = 'sz-say'; say.textContent = AR ? 'كل عام وأنتم بخير' : 'Happy New Year'; D.body.appendChild(say); setTimeout(function () { say.remove(); }, 7800); }
    }
    function covered() {   // something the person must read or finish is over the page
        return ['.brief-ov.on', '.ww-ov.on', '.nt-ov.on', '.f1w.on', '.pk-ov.on', '.la-ov.on', '.more-overlay.open', '.f1s-ov.on'].some(function (q) { var e = D.querySelector(q); return e && e.getClientRects().length && getComputedStyle(e).visibility !== 'hidden'; });
    }
    function celebrate() {   // once on each device: the first time the page is opened in the new year
        var k = 'f1cSzNy'; if (!S.preview && get(k) === String(S.year)) return;
        // the phone is in a pocket, or something must be read first: they wait for the person
        (function wait() { if (ph !== 'ny') return; if (D.hidden || covered()) { setTimeout(wait, 1200); return; } if (!S.preview) put(k, String(S.year)); fireworks(true); })();
    }

    /* ── the card, and the clock behind all of it ── */
    var card = $('szCard'), cells = card ? [].slice.call(card.querySelectorAll('[data-u]')) : [], shown = [], ph = phase(), ten = null, clock = 0;
    function paint(left) {
        var s = Math.max(0, Math.ceil(left / 1000)), v = [Math.floor(s / 86400), Math.floor(s / 3600) % 24, Math.floor(s / 60) % 60, s % 60];
        cells.forEach(function (el, i) { if (shown[i] === v[i]) return; var first = shown[i] == null; shown[i] = v[i]; el.textContent = (v[i] < 10 ? '0' : '') + v[i]; if (!first && !calm) { el.classList.remove('t'); void el.offsetWidth; el.classList.add('t'); } });
    }
    function turn(p) {
        ph = p;
        if (card) { card.className = 'sz-card ph-' + p; card.dataset.ph = p; card.hidden = get('f1cSzCard') === S.year + p && !S.preview; }
    }
    function tick() {
        clearTimeout(clock);
        var n = now(), left = S.t.ny - n;
        if (!S.preview && n >= S.t.end) { off(); return; }              // the last day is over: the system's own look
        if (S.preview === 'count' && left <= 0 && !S.past) S.past = true;
        var p = phase();
        if (p !== ph) { var midnight = ph === 'count' && p === 'ny'; turn(p); if (ten) { ten.remove(); ten = null; } if (full && midnight) celebrate(); }
        if (full && p === 'count') {
            paint(left);
            var s = Math.ceil(left / 1000);
            if (s <= 10 && s > 0 && !D.hidden && !calm) { if (!ten) { ten = D.createElement('div'); ten.className = 'sz-ten'; ten.setAttribute('aria-hidden', 'true'); ten.appendChild(D.createElement('b')); D.body.appendChild(ten); } var nb = ten.firstChild; if (nb.textContent !== String(s)) { nb.textContent = s; nb.classList.remove('t'); void nb.offsetWidth; nb.classList.add('t'); } }
        }
        clock = setTimeout(tick, full && p === 'count' ? 1000 - (((n - S.t.ny) % 1000) + 1000) % 1000 + 8 : 20000);   // on the second while it counts; now and then after
    }
    function off() {
        clearTimeout(clock); if (snow) snow.stop(); ros.forEach(function (o) { o.disconnect(); });
        made.forEach(function (e) { e.remove(); }); undo.forEach(function (f) { safe(f); }); if (card) card.remove(); if (ten) ten.remove();
        D.documentElement.classList.remove('sz', 'sz-full', 'sz-light', 'sz-login');
        safe(function () { S.yard = S.hat = false; if (window.F1Yard && F1Yard.last && F1Yard.last.season) F1Yard.last.season(false); });
    }

    function dashboard() {
        var logo = D.querySelector('.header .logo'), img = logo && logo.querySelector('img');
        if (img) { var box = D.createElement('span'); box.style.cssText = 'position:relative;display:inline-flex;flex-shrink:0'; img.parentNode.insertBefore(box, img); box.appendChild(img); undo.push(function () { box.parentNode.insertBefore(img, box); box.remove(); }); hat(box, '', 'left:-20%;transform:rotate(-24deg)'); }
        hat(D.querySelector('#f1c-chat-bubble .f1c-bot-head'), 'sz-rhat');
        if (card) {
            snowOn(card, 11, .9);
            var car = $('szCar'); if (car && !calm) { car.classList.add('in'); car.addEventListener('animationend', function (e) { if (e.target === car) car.classList.remove('in', 'go'); }); }
            card.addEventListener('click', function (e) {
                if (e.target.closest('#szX')) { card.hidden = true; if (!S.preview) put('f1cSzCard', S.year + ph); return; }
                if (ph === 'ny') { fireworks(true); return; }
                if (car && !calm && !car.classList.contains('go')) { car.classList.remove('in'); void car.offsetWidth; car.classList.add('go'); }
                fireworks(false, { x: e.clientX || window.innerWidth / 2, y: e.clientY || 200 });
            });
        }
        safe(function () {   // the robot's own wishes, among what he says now and then
            if (typeof F1CChat === 'undefined' || !Array.isArray(F1CChat.MSGS)) return;
            var w = AR ? ['🎄 كل عام وأنت بخير!', '⭐ عام ' + S.year + ' سعيد — بالتوفيق في كل بيعة', '🎁 كل سيارة محجوزة عليها شريط هدية في ساحة الفروع — هل لاحظتها؟'] : ['🎄 Season\'s greetings!', '⭐ Have a great ' + S.year, '🎁 Reserved cars wear a gift bow in the yard — seen them?'];
            var old = F1CChat.MSGS; F1CChat.MSGS = old.concat(w, w.slice(0, 2)); undo.push(function () { F1CChat.MSGS = old; });
        });
        safe(function () {   // «❄️ الثلج» in «المزيد»: this device only
            var after = $('moreSound'); if (!after || calm || weak()) return;
            var a = D.createElement('a'); a.href = '#'; a.className = 'more-item'; a.id = 'moreSnow'; a.innerHTML = '<span class="mi-icon">❄️</span>' + (AR ? 'الثلج' : 'Snow') + ': <b></b>';
            var on = function () { return get('f1cSnow') !== 'off'; }, say = function () { a.querySelector('b').textContent = AR ? (on() ? 'تشغيل' : 'إيقاف') : (on() ? 'On' : 'Off'); }; say();
            a.addEventListener('click', function (e) { e.preventDefault(); snowToggle(!on()); say(); });
            after.parentNode.insertBefore(a, after.nextSibling); made.push(a);
        });
        if (ph === 'ny') setTimeout(celebrate, 1400);
    }
    function signin() {
        snowOn(D.querySelector('main.card'), 23);
        hat($('stack'), '', 'transform:rotate(-6deg)');
        var g = D.querySelector('.greet'); if (g) { var s = D.createElement('div'); s.className = 'sz-greet'; s.textContent = ph === 'xmas' ? (AR ? '🎄 عيد ميلاد مجيد' : '🎄 Merry Christmas') : (AR ? '🎄 كل عام وأنتم بخير · ' : '🎄 Happy New Year · ') + S.year; add(g, s); }
    }

    function start() {
        safe(garland);
        safe(function () { snowOn(D.querySelector('.bottom-nav.nv2, .bn2'), 5, .8); });
        if (full) safe(dashboard);
        if (login) safe(signin);
        if (full || login) { var later = function () { safe(snowStart); }; if (window.requestIdleCallback) requestIdleCallback(later, { timeout: 1500 }); else setTimeout(later, 400); }
        safe(tick);
        D.addEventListener('visibilitychange', function () { if (!D.hidden) safe(tick); });   // back after a while: the clock is right at once
    }
    S.fireworks = fireworks; S.off = off;
    if (D.readyState === 'loading') D.addEventListener('DOMContentLoaded', start); else start();
})();
