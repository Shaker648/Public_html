<?php
/*
 * sys_update.php — «تحديث النظام»: the person's side of an update the admin sent (sys_update_helpers.php).
 *
 *   ?ask=1         a scheduled update before its time: «ثبّت الآن» or «لاحقاً في موعده»
 *   (the gate)     the install: progress, the step it is at, the time left — the system opens by itself at the end
 *   then           «تم تثبيت التحديث» and what is new → «ابدأ»
 *   GET ?json=1    → {"install": true|false}   (app.js asks quietly while the system is open; it runs the scan too)
 *   POST {action: 'start' | 'seen', id}
 *   ?preview=1     admins: the screens played quickly with what is typed in the form (&t= &n= &m=) — nobody is affected
 */
require 'auth.php';
require 'config.php';
require_once __DIR__ . '/notify_smart.php';
require_once __DIR__ . '/sys_update_helpers.php';

$lang = ($_GET['lang'] ?? 'ar') === 'en' ? 'en' : 'ar';
$ar   = $lang === 'ar';
$uid  = (int)$_SESSION['user_id'];
$isAdmin = ($_SESSION['role'] ?? '') === 'admin';
if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
$csrf = $_SESSION['csrf_token'];
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('X-LiteSpeed-Cache-Control: no-cache');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json; charset=utf-8');
    $in = json_decode(file_get_contents('php://input'), true) ?: [];
    if (!hash_equals($csrf, (string)($in['csrf'] ?? ''))) { echo json_encode(['ok' => false, 'error' => 'csrf']); exit; }
    try {
        $id = (int)($in['id'] ?? 0);
        if (($in['action'] ?? '') === 'start') sys_update_start($pdo, $uid, $id);        // «ثبّت الآن»
        elseif (($in['action'] ?? '') === 'seen') sys_update_seen($pdo, $uid, $id);     // «ابدأ»
        echo json_encode(['ok' => true]);
    } catch (Throwable $e) { error_log('sys_update: ' . $e->getMessage()); echo json_encode(['ok' => false]); }
    exit;
}
if (isset($_GET['json'])) {   // asked quietly by every open page (app.js)
    header('Content-Type: application/json; charset=utf-8');
    sys_update_scan($pdo);
    $m = $isAdmin ? null : sys_update_mine($pdo, $uid);
    echo json_encode(['install' => $m && $m['state'] === 'install']);
    exit;
}

$preview = $isAdmin && isset($_GET['preview']);
if ($preview) {
    $row = ['id' => 0, 'title' => mb_substr(trim((string)($_GET['t'] ?? '')), 0, 120), 'notes' => mb_substr(trim((string)($_GET['n'] ?? '')), 0, 2000),
            'minutes' => max(1, (int)($_GET['m'] ?? 3)), 'state' => 'install', 'now_ts' => time(), 'started_ts' => time(), 'start_ts' => time()];
} else {
    $row = $isAdmin ? null : sys_update_mine($pdo, $uid, isset($_GET['ask']));
    if (!$row) { header('Location: dashboard.php?lang=' . $lang); exit; }   // nothing for this person (or already seen)
    if ($row['state'] === 'install' && $row['started_at'] === null) {          // their install starts now
        sys_update_start($pdo, $uid, (int)$row['id']);
        $row = sys_update_mine($pdo, $uid) ?: $row;
    }
}
$state = $row['state'];
$title = trim((string)($row['title'] ?? ''));
$notes = array_values(array_filter(array_map('trim', preg_split('/\R/u', (string)($row['notes'] ?? '')))));
$mins  = (int)$row['minutes'];
// when a scheduled one installs by itself: «اليوم / غداً / يوم … الساعة …»
$when = '';
if ($state === 'ask') {
    $at = (int)$row['start_ts']; $dd = (int)round((strtotime(date('Y-m-d', $at)) - strtotime(date('Y-m-d'))) / 86400);
    $when = ($ar ? ($dd <= 0 ? 'اليوم' : ($dd === 1 ? 'غداً' : 'يوم ' . ['الأحد', 'الاثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة', 'السبت'][(int)date('w', $at)])) . ' الساعة '
                 : ($dd <= 0 ? 'today' : ($dd === 1 ? 'tomorrow' : 'on ' . date('l', $at))) . ' at ') . smart_time_label($at, $lang);
}
$T = $ar ? ['steps' => ['جاري تنزيل التحديث…', 'التحقق من الملفات…', 'تثبيت التحديث…', 'تحسين أداء النظام…', 'إعادة تشغيل النظام…'], 'left' => 'متبقٍّ', 'full' => 'اكتمل التثبيت']
         : ['steps' => ['Downloading the update…', 'Checking the files…', 'Installing the update…', 'Optimising the system…', 'Restarting the system…'], 'left' => 'left', 'full' => 'Installed'];
?>
<!DOCTYPE html>
<html lang="<?= $lang ?>" dir="<?= $ar ? 'rtl' : 'ltr' ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
<title><?= $ar ? 'تحديث النظام' : 'System update' ?> — First 1 Car</title>
<?php include __DIR__ . '/pwa_head.php'; ?>
<?php include __DIR__ . '/notify_style.php'; ?>
<style>
body{min-height:100vh;margin:0;background:radial-gradient(120% 70% at 50% 0%,#0d2c55 0%,#0b1024 52%,#02040d 100%);color:#e2e8f0;overflow-x:hidden}
.su{max-width:520px;margin:0 auto;padding:calc(48px + env(safe-area-inset-top)) 20px calc(40px + env(safe-area-inset-bottom));text-align:center}
.su-ic{position:relative;width:118px;height:118px;margin:0 auto 22px;border-radius:30px;display:grid;place-items:center;background:linear-gradient(160deg,rgba(56,189,248,.2),rgba(139,92,246,.18));border:1px solid rgba(125,211,252,.35);box-shadow:0 18px 50px rgba(56,189,248,.18)}
.su-ic img{width:74px;height:74px;border-radius:18px}
.su-ic.spin::before{content:'';position:absolute;inset:-9px;border-radius:38px;padding:3px;background:conic-gradient(from 0deg,#38bdf8,#a78bfa,transparent 62%,transparent);
  -webkit-mask:linear-gradient(#000 0 0) content-box,linear-gradient(#000 0 0);-webkit-mask-composite:xor;mask-composite:exclude;animation:suSpin 1.3s linear infinite}
@keyframes suSpin{to{transform:rotate(360deg)}}
.su h1{margin:0 0 8px;font-size:23px;font-weight:900;color:#f8fafc}
.su .ttl{display:inline-block;margin:0 0 18px;padding:5px 14px;border-radius:999px;background:rgba(56,189,248,.12);border:1px solid rgba(56,189,248,.35);color:#bae6fd;font-size:13.5px;font-weight:800}
.su .ttl:empty{display:none}
.su-bar{position:relative;height:12px;border-radius:999px;background:rgba(255,255,255,.08);overflow:hidden;margin:6px 0 12px;border:1px solid rgba(255,255,255,.06)}
.su-bar i{position:absolute;inset:0 auto 0 0;width:0;border-radius:999px;background:linear-gradient(90deg,#38bdf8,#818cf8,#a78bfa);transition:width .35s linear}
[dir=rtl] .su-bar i{inset:0 0 0 auto;background:linear-gradient(270deg,#38bdf8,#818cf8,#a78bfa)}
.su-bar i::after{content:'';position:absolute;inset:0;background:linear-gradient(90deg,transparent,rgba(255,255,255,.45),transparent);animation:suShine 1.6s ease-in-out infinite}
@keyframes suShine{from{transform:translateX(-100%)}to{transform:translateX(100%)}}
.su-row{display:flex;justify-content:space-between;align-items:center;gap:10px;font-size:13.5px;font-weight:800;color:#cbd5e1}
.su-row b{font-size:22px;color:#f8fafc;font-variant-numeric:tabular-nums}
.su-step{margin-top:16px;font-size:15px;font-weight:800;color:#e0f2fe;min-height:24px}
.su-note{margin-top:22px;padding:12px 14px;border-radius:14px;background:rgba(255,255,255,.04);border:1px solid rgba(255,255,255,.08);font-size:13px;font-weight:700;color:#94a3b8;line-height:1.8}
.su-ok{width:118px;height:118px;margin:0 auto 22px;border-radius:50%;display:grid;place-items:center;font-size:58px;background:radial-gradient(circle,rgba(34,197,94,.3),rgba(34,197,94,.06));border:1px solid rgba(74,222,128,.55);animation:suPop .5s cubic-bezier(.2,1.6,.4,1)}
@keyframes suPop{from{transform:scale(.4);opacity:0}to{transform:scale(1);opacity:1}}
.su-new{margin:18px 0 0;padding:14px 16px;border-radius:16px;background:rgba(15,23,42,.7);border:1px solid rgba(125,211,252,.25);text-align:start}
.su-new h3{margin:0 0 8px;font-size:14px;font-weight:900;color:#7dd3fc}
.su-new ul{margin:0;padding-inline-start:20px;font-size:14px;font-weight:700;line-height:1.9;color:#e2e8f0}
.su-btns{display:grid;gap:10px;margin-top:22px}
.su-go{height:54px;border:0;border-radius:16px;background:linear-gradient(90deg,#0ea5e9,#8b5cf6);color:#fff;font:inherit;font-size:17px;font-weight:900;cursor:pointer;box-shadow:0 12px 30px rgba(14,165,233,.25)}
.su-go.alt{background:rgba(255,255,255,.06);border:1px solid rgba(255,255,255,.12);box-shadow:none;color:#e2e8f0;font-size:15px}
.su-go:disabled{opacity:.6}
.su-pv{position:fixed;top:calc(10px + env(safe-area-inset-top));left:50%;transform:translateX(-50%);padding:6px 14px;border-radius:999px;background:rgba(250,204,21,.15);border:1px solid rgba(250,204,21,.45);color:#fde68a;font-size:12.5px;font-weight:800;z-index:5}
@media (prefers-reduced-motion:reduce){.su-ic.spin::before,.su-bar i::after,.su-ok{animation:none}}
</style>
</head>
<body>
<?php if ($preview): ?><div class="su-pv">👁 <?= $ar ? 'معاينة — لا يتأثر أحد' : 'Preview — nobody is affected' ?></div><?php endif; ?>
<div class="su" id="su">
<?php if ($state === 'ask'): ?>
    <div class="su-ic"><img src="icons/icon-192.png?v=4" alt=""></div>
    <h1><?= $ar ? 'تحديث جديد متاح للنظام' : 'A new system update is available' ?></h1>
    <div class="ttl"><?= htmlspecialchars($title) ?></div>
    <div class="su-note" style="margin-top:4px">⏰ <?= $ar ? 'يُثبَّت تلقائياً ' . htmlspecialchars($when) . ' — حوالي ' . push_ar_mins($mins) : 'It installs by itself ' . htmlspecialchars($when) . ' — about ' . $mins . ' min' ?><br>
        🔄 <?= $ar ? 'أثناء التثبيت يُغلق النظام على أجهزتك، ثم يفتح وحده عند الانتهاء.' : 'While it installs the system closes on your devices, then opens by itself.' ?></div>
    <?php if ($notes): ?><div class="su-new"><h3>✨ <?= $ar ? 'الجديد في هذا التحديث' : 'What is new' ?></h3><ul><?php foreach ($notes as $n): ?><li><?= htmlspecialchars($n) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <div class="su-btns">
        <button type="button" class="su-go" id="suNow">📲 <?= $ar ? 'ثبّت الآن' : 'Install now' ?></button>
        <button type="button" class="su-go alt" id="suLater">⏰ <?= $ar ? 'لاحقاً في موعده' : 'Later, at its time' ?></button>
    </div>
<?php elseif ($state === 'install'): ?>
    <div class="su-ic spin" id="suIc"><img src="icons/icon-192.png?v=4" alt=""></div>
    <h1 id="suH"><?= $ar ? 'جاري تثبيت تحديث جديد' : 'Installing a new update' ?></h1>
    <div class="ttl"><?= htmlspecialchars($title) ?></div>
    <div class="su-row"><span id="suLeft"></span><b id="suPct">0%</b></div>
    <div class="su-bar"><i id="suBar"></i></div>
    <div class="su-step" id="suStep"><?= htmlspecialchars($T['steps'][0]) ?></div>
    <div class="su-note">🔒 <?= $ar ? 'لا تغلق التطبيق — سيفتح النظام وحده عند انتهاء التثبيت.' : 'Do not close the app — the system opens by itself when the install is done.' ?></div>
<?php else: ?>
    <div class="su-ok">✅</div>
    <h1><?= $ar ? 'تم تثبيت التحديث بنجاح' : 'The update is installed' ?></h1>
    <div class="ttl"><?= htmlspecialchars($title) ?></div>
    <?php if ($notes): ?><div class="su-new"><h3>✨ <?= $ar ? 'الجديد في هذا التحديث' : 'What is new' ?></h3><ul><?php foreach ($notes as $n): ?><li><?= htmlspecialchars($n) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <div class="su-btns"><button type="button" class="su-go" id="suStart">🚀 <?= $ar ? 'ابدأ' : 'Start' ?></button></div>
<?php endif; ?>
</div>
<script>
(function () {
    const AR = <?= json_encode($ar) ?>, LANG = <?= json_encode($lang) ?>, CSRF = <?= json_encode($csrf) ?>, ID = <?= (int)$row['id'] ?>, PREVIEW = <?= json_encode($preview) ?>;
    const $ = id => document.getElementById(id);
    const post = d => fetch(location.pathname, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(Object.assign({ csrf: CSRF, id: ID }, d)) }).then(r => r.json()).catch(() => ({ ok: false }));
    const home = () => { location.href = PREVIEW ? 'lockdown.php?lang=' + LANG + '#update' : 'dashboard.php?lang=' + LANG; };
    const esc = t => String(t).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

    if ($('suNow')) {   // «ثبّت الآن» — the install screen takes over
        $('suNow').addEventListener('click', async function () { this.disabled = true; await post({ action: 'start' }); location.replace('sys_update.php?lang=' + LANG); });
        $('suLater').addEventListener('click', home);
    }
    if ($('suStart')) $('suStart').addEventListener('click', async function () { this.disabled = true; if (!PREVIEW) await post({ action: 'seen' }); home(); });

    if (!$('suBar')) return;
    /* the install: the progress follows the server's clock, so every device shows the same and it ends on time */
    const SKEW = <?= (int)$row['now_ts'] ?> * 1000 - Date.now();
    const START = <?= (int)$row['started_ts'] ?> * 1000, TOTAL = (PREVIEW ? Math.min(25, <?= $mins ?> * 60) : <?= $mins ?> * 60) * 1000;
    const STEPS = <?= json_encode($T['steps'], JSON_UNESCAPED_UNICODE) ?>;
    // a real install does not move evenly: fast download, a short check, the long install, optimising, the restart
    const PTS = [[0, 0], [0.2, 0.18], [0.3, 0.22], [0.75, 0.78], [0.9, 0.92], [1, 1]];
    const curve = t => { for (let i = 1; i < PTS.length; i++) { const [a, pa] = PTS[i - 1], [b, pb] = PTS[i]; if (t <= b) { const k = (t - a) / (b - a); return pa + (pb - pa) * (i === 1 ? 1 - (1 - k) * (1 - k) : k); } } return 1; };
    const stepAt = t => t < 0.2 ? 0 : t < 0.3 ? 1 : t < 0.75 ? 2 : t < 0.9 ? 3 : 4;
    const pad = n => String(n).padStart(2, '0');
    let ended = false, timer = 0;
    function tick() {
        if (!$('suBar')) { clearInterval(timer); return; }   // the screen already shows «تم»
        const now = Date.now() + SKEW, t = Math.max(0, Math.min(1, (now - START) / TOTAL)), p = Math.floor(curve(t) * 100), left = Math.max(0, Math.ceil((START + TOTAL - now) / 1000));
        $('suBar').style.width = p + '%'; $('suPct').textContent = p + '%';
        $('suLeft').textContent = (AR ? 'متبقٍّ ' : '') + Math.floor(left / 60) + ':' + pad(left % 60) + (AR ? '' : ' left');
        const s = STEPS[stepAt(t)]; if ($('suStep').textContent !== s) $('suStep').textContent = s;
        if (t >= 1 && !ended) { ended = true; finish(); }
    }
    function finish() {
        clearInterval(timer);
        $('suBar').style.width = '100%'; $('suPct').textContent = '100%'; $('suStep').textContent = '✅ ' + <?= json_encode($T['full'], JSON_UNESCAPED_UNICODE) ?>;
        $('suIc').classList.remove('spin');
        if (window.F1App) F1App.sound('ok');
        if (navigator.vibrate) navigator.vibrate([80, 50, 80]);
        setTimeout(() => {
            if (!PREVIEW) { location.replace('sys_update.php?lang=' + LANG); return; }   // the server shows «تم» (and opens the system)
            const notes = <?= json_encode($notes, JSON_UNESCAPED_UNICODE) ?>;
            $('su').innerHTML = '<div class="su-ok">✅</div><h1>' + (AR ? 'تم تثبيت التحديث بنجاح' : 'The update is installed') + '</h1><div class="ttl">' + esc(<?= json_encode($title, JSON_UNESCAPED_UNICODE) ?>) + '</div>'
                + (notes.length ? '<div class="su-new"><h3>✨ ' + (AR ? 'الجديد في هذا التحديث' : 'What is new') + '</h3><ul>' + notes.map(n => '<li>' + esc(n) + '</li>').join('') + '</ul></div>' : '')
                + '<div class="su-btns"><button type="button" class="su-go" id="suStart">🚀 ' + (AR ? 'ابدأ' : 'Start') + '</button></div>';
            $('suStart').addEventListener('click', home);
        }, 1300);
    }
    tick(); timer = setInterval(tick, 400);
    // the admin may end it early: then it opens straight away
    if (!PREVIEW) setInterval(() => { if (document.hidden || ended) return; fetch('sys_update.php?json=1', { credentials: 'same-origin', cache: 'no-store', headers: { Accept: 'application/json' } }).then(r => r.json()).then(r => { if (r && !r.install && !ended) { ended = true; location.replace('sys_update.php?lang=' + LANG); } }).catch(() => {}); }, 15000);
})();
</script>
</body>
</html>
