<?php
/*
 * sys_update.php — «تحديث النظام»: the person's side of an update the admin sent (sys_update_helpers.php).
 *
 *   ?ask=1         a scheduled update before its time: «ثبّت الآن» or «لاحقاً في موعده»
 *   (the gate)     the install: progress, the step it is at, the time left — the system opens by itself at the end
 *   then           🧪 «فحص النظام الذاتي»: about 30 seconds of the system checking itself, raw, as it runs (real checks) — once
 *   then           «تم تثبيت التحديث» and what is new → «ابدأ»
 *   GET ?selftest=1&id=   → the self-test's real results (sys_update_selftest); problems → the admins, once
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
    $m = sys_update_mine($pdo, $uid);
    echo json_encode(['install' => $m && $m['state'] === 'install']);
    exit;
}

if (isset($_GET['selftest'])) {   // 🧪 the self-test after the install: real checks, shown raw on the screen
    header('Content-Type: application/json; charset=utf-8');
    if (!$isAdmin && !sys_update_mine($pdo, $uid)) { echo json_encode(['ok' => false]); exit; }   // only with an update (or an admin: theirs, or the preview)
    if (isset($_GET['ping'])) { echo json_encode(['ok' => true, 'now' => (int)round(microtime(true) * 1000)]); exit; }   // a round trip, for the network check
    $r = sys_update_selftest($pdo);
    $told = $r['bad'] ? sys_update_selftest_tell($pdo, $uid, (int)($_GET['id'] ?? 0), $r['bad']) : false;
    echo json_encode(['ok' => true, 'now' => (int)round(microtime(true) * 1000), 'warn' => count($r['bad']), 'told' => $told] + $r['pub']);   // no names: short codes only
    exit;
}

$preview = $isAdmin && isset($_GET['preview']);
if ($preview) {
    $row = ['id' => 0, 'title' => mb_substr(trim((string)($_GET['t'] ?? '')), 0, 120), 'notes' => mb_substr(trim((string)($_GET['n'] ?? '')), 0, 2000),
            'minutes' => max(1, (int)($_GET['m'] ?? 3)), 'state' => 'install', 'now_ts' => time(), 'started_ts' => time(), 'start_ts' => time()];
} else {
    $row = sys_update_mine($pdo, $uid, isset($_GET['ask']));   // admins too, when the admin chose them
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
/* 🧪 the self-test console */
.su-pv{z-index:1250}
.stx{position:fixed;inset:0;z-index:1200;background:radial-gradient(120% 80% at 50% 0%,#071a2e 0%,#02060d 60%,#010308 100%);color:#cbd5e1;direction:ltr;text-align:left;overflow:hidden;animation:stxIn .35s ease-out;transition:opacity .35s}
.stx.out{opacity:0}
@keyframes stxIn{from{opacity:0;transform:scale(1.02)}to{opacity:1;transform:none}}
.stx::after{content:'';position:absolute;inset:0;pointer-events:none;background:repeating-linear-gradient(0deg,rgba(148,163,184,.035) 0 1px,transparent 1px 3px)}
.stx-in{position:relative;height:100%;max-width:920px;margin:0 auto;display:flex;flex-direction:column;box-sizing:border-box;padding:calc(10px + env(safe-area-inset-top)) 12px calc(8px + env(safe-area-inset-bottom));font:11px/1.5 ui-monospace,SFMono-Regular,Menlo,Consolas,'Liberation Mono',monospace}
.stx-hd{display:flex;align-items:center;gap:10px;padding:4px 2px 8px}
.stx-dot{flex:none;width:10px;height:10px;border-radius:50%;background:#22c55e;animation:stxPulse 1.2s infinite}
@keyframes stxPulse{0%{box-shadow:0 0 0 0 rgba(34,197,94,.65)}70%{box-shadow:0 0 0 9px rgba(34,197,94,0)}100%{box-shadow:0 0 0 0 rgba(34,197,94,0)}}
.stx-ttl{flex:1;min-width:0;text-align:start;font-family:'Cairo','Tajawal',system-ui,sans-serif}
.stx-ttl b{display:block;font-size:16px;font-weight:900;color:#f8fafc;line-height:1.4}
.stx-ttl small{display:block;font-size:12px;font-weight:700;color:#7dd3fc}
.stx-clk{font-size:15px;font-weight:700;color:#38bdf8;font-variant-numeric:tabular-nums;letter-spacing:.5px}
.stx-sub{padding:5px 8px;border:1px solid rgba(56,189,248,.18);border-radius:8px;background:rgba(14,165,233,.06);color:#7dd3fc;font-size:10.5px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.stx-kpi{display:grid;grid-template-columns:repeat(4,1fr);gap:6px;margin:8px 0 6px}
.stx-kpi div{padding:5px 8px;border-radius:9px;background:rgba(255,255,255,.03);border:1px solid rgba(255,255,255,.07)}
.stx-kpi i{display:block;font-style:normal;font-size:9.5px;letter-spacing:1px;color:#64748b}
.stx-kpi b{display:block;font-size:17px;color:#e2e8f0;font-variant-numeric:tabular-nums}
.stx-kpi .p b{color:#4ade80}.stx-kpi .w b{color:#fbbf24}.stx-kpi .i b{color:#38bdf8}
.stx-prog{display:flex;align-items:center;gap:8px;color:#38bdf8;white-space:nowrap;overflow:hidden}
.stx-prog b{color:#f8fafc}
.stx-stg{margin:1px 0 6px;color:#a78bfa;font-size:10.5px;text-transform:uppercase;letter-spacing:1px}
.stx-log{flex:1;min-height:0;overflow:hidden;padding:8px 10px;border-radius:10px;background:rgba(0,0,0,.45);border:1px solid rgba(56,189,248,.14);box-shadow:inset 0 0 40px rgba(14,165,233,.05)}
.stx-log{font-size:10.5px}.stx-log .ln{white-space:pre-wrap;word-break:normal;overflow-wrap:anywhere;animation:stxLn .18s ease-out}
@keyframes stxLn{from{opacity:0;transform:translateX(-4px)}to{opacity:1;transform:none}}
.stx .ts{color:#475569}.stx .k{color:#c084fc}.stx .fn{color:#60a5fa}.stx .s{color:#86efac}.stx .n{color:#fbbf24}.stx .a{color:#22d3ee}.stx .c{color:#64748b}.stx .t{color:#f472b6}
.stx .ok{color:#4ade80;font-weight:700}.stx .w{color:#fbbf24;font-weight:700}.stx .hx{color:#0ea5e9}
.stx-code{position:relative;flex:none;height:128px;margin-top:8px;overflow:hidden;padding:6px 0;border-radius:10px;background:rgba(2,6,23,.78);border:1px solid rgba(167,139,250,.2);font-size:10.5px}
.stx-code div{white-space:pre;padding:0 10px 0 4px;color:#94a3b8;transition:background .2s}
.stx-code u{display:inline-block;width:20px;margin-right:8px;color:#334155;text-decoration:none;text-align:right}
.stx-code .on{background:linear-gradient(90deg,rgba(167,139,250,.24),rgba(167,139,250,.03));color:#e2e8f0}.stx-code .on u{color:#a78bfa}
.stx-ft{display:flex;align-items:center;gap:10px;margin-top:6px;color:#64748b;font-size:10px}
.stx-ft canvas{width:110px;height:18px}
.stx-cur{margin-inline-start:auto;color:#4ade80;animation:stxBlink 1s steps(1) infinite}
@keyframes stxBlink{50%{opacity:0}}
.stx-v{position:absolute;left:50%;top:50%;width:min(92%,520px);box-sizing:border-box;padding:22px 18px;border-radius:18px;text-align:center;background:rgba(2,6,23,.93);border:1px solid rgba(74,222,128,.55);box-shadow:0 30px 80px rgba(0,0,0,.6),0 0 60px rgba(34,197,94,.18);opacity:0;transform:translate(-50%,-50%) scale(.9);transition:opacity .35s,transform .35s cubic-bezier(.2,1.4,.4,1);font:11px/1.5 ui-monospace,SFMono-Regular,Menlo,Consolas,monospace}
.stx-v.on{opacity:1;transform:translate(-50%,-50%) scale(1)}
.stx-v .big{font-size:18px;font-weight:800;letter-spacing:1.5px;color:#4ade80;text-shadow:0 0 18px rgba(74,222,128,.55)}
.stx-v .msg{margin-top:10px;font:900 16px/1.7 'Cairo','Tajawal',system-ui,sans-serif;color:#f8fafc}
.stx-v .sm{margin-top:8px;font-size:10.5px;color:#64748b}
.stx-v.warn{border-color:rgba(251,191,36,.6);box-shadow:0 30px 80px rgba(0,0,0,.6),0 0 60px rgba(251,191,36,.15)}
.stx-v.warn .big{color:#fbbf24;text-shadow:0 0 18px rgba(251,191,36,.5)}
body.stx-on{overflow:hidden}body.stx-on .su-pv{display:none}
body.stx-on .f1s-fab,body.stx-on .bn2,body.stx-on #f1c-chat-bubble{display:none!important}
@media (min-width:700px){.stx-in,.stx-log{font-size:12.5px}.stx-code{height:196px;font-size:12px}.stx-sub{font-size:12px}}
@media (prefers-reduced-motion:reduce){.stx,.stx-log .ln,.stx-dot,.stx-cur{animation:none}}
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
        🔄 <?= $ar ? 'أثناء التثبيت يُغلق النظام على هذا الجهاز، ثم يفتح وحده عند الانتهاء.' : 'While it installs the system closes on this device, then opens by itself.' ?></div>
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
/* 🧪 «فحص النظام الذاتي» — after the install the system checks itself for about 30 seconds and shows it raw, as it
   runs: the server's real checks (the files against their fingerprints, the database, PHP, storage, push —
   sys_update.php?selftest=1), real round trips to the server, and this device's own (cores, graphics, storage, its
   cache, the clock, its speed). Each stage has its share of the 30 seconds and the lines in it share that time, so
   it ends on time on any phone. Problems are counted as they are, and the admins are told (the server does that,
   once per update). → a promise of close(), once the verdict has been read. */
window.F1SelfTest = function (o) {
    const AR = !!o.ar, TOTAL = 30000;
    const ENDS = [3200, 14500, 19500, 22500, 25000, 27000, 29200, 30000];   // where each stage ends on the clock (ms)
    const STG = ['boot', 'integrity', 'database', 'runtime', 'storage', 'network', 'benchmark', 'seal'];
    const wait = ms => new Promise(r => setTimeout(r, ms));
    const esc = t => String(t).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const sp = (cl, t) => '<span class="' + cl + '">' + esc(t) + '</span>';
    const K = t => sp('k', t), F = t => sp('fn', t), S = t => sp('s', t), N = t => sp('n', t), A = t => sp('a', t), C = t => sp('c', t), T = t => sp('t', t), WT = t => sp('w', t), OT = t => sp('ok', t);
    const OK = OT('✓'), BAD = WT('⚠');
    const kb = b => b >= 1048576 ? (b / 1048576).toFixed(1) + 'M' : (b / 1024).toFixed(1) + 'K';
    const mb = b => b >= 1073741824 ? (b / 1073741824).toFixed(1) + 'GB' : (b / 1048576).toFixed(1) + 'MB';
    const t0 = performance.now(), el = () => performance.now() - t0;

    const root = document.createElement('div');
    root.className = 'stx'; root.setAttribute('role', 'dialog'); root.setAttribute('aria-label', AR ? 'فحص النظام الذاتي' : 'System self-test');
    root.innerHTML = '<div class="stx-in">'
        + '<div class="stx-hd"><i class="stx-dot"></i><div class="stx-ttl" dir="' + (AR ? 'rtl' : 'ltr') + '"><b>🧪 ' + (AR ? 'فحص النظام الذاتي' : 'System self-test') + '</b><small>'
        + (AR ? 'يتأكد النظام أن كل شيء يعمل بعد التحديث' : 'Making sure everything works after the update') + '</small></div><div class="stx-clk" id="stxClk">00:00.000</div></div>'
        + '<div class="stx-sub">f1c-selftest 4.2.0 · ' + (o.id ? 'update #' + o.id : 'preview') + ' · mode=deep · verify=all · report=admin</div>'
        + '<div class="stx-kpi"><div class="p"><i>PASS</i><b id="stxP">0</b></div><div class="w"><i>WARN</i><b id="stxW">0</b></div><div class="i"><i>INFO</i><b id="stxI">0</b></div><div><i>CHECKS</i><b id="stxN">0</b></div></div>'
        + '<div class="stx-prog"><span id="stxBar"></span><b id="stxPct">0%</b></div><div class="stx-stg" id="stxStg"></div>'
        + '<div class="stx-log" id="stxLog" aria-hidden="true"></div>'
        + '<div class="stx-code" id="stxCode" aria-hidden="true"></div>'
        + '<div class="stx-ft"><canvas id="stxSpk" width="220" height="36"></canvas><span id="stxRate">0 trace/s</span><span id="stxMem"></span><span class="stx-cur">▍</span></div>'
        + '</div><div class="stx-v" id="stxV" role="status"></div>';
    document.body.appendChild(root); document.body.classList.add('stx-on');
    const $ = id => root.querySelector('#' + id);

    /* the code it runs (what the checks below do, step by step) */
    const CODE = [
        K('async fn ') + F('selftest') + '(sys: &amp;' + T('System') + ') -&gt; ' + T('Report') + ' {',
        '    ' + K('let ') + 'manifest = sys.' + F('load_manifest') + '(' + S('"EXPECTED"') + ')?;',
        '    ' + K('for ') + 'm ' + K('in ') + 'manifest.' + F('modules') + '() {',
        '        ' + K('let ') + 'h = ' + F('md5') + '(sys.' + F('read') + '(&amp;m.path)?);',
        '        ' + F('assert_eq!') + '(h, m.sig, ' + S('"integrity {}"') + ', m.id);',
        '    }',
        '    ' + K('let ') + 'db = sys.' + F('db') + '().' + F('connect') + '(' + T('Timeout') + '::' + F('ms') + '(' + N('800') + '))?;',
        '    db.' + F('ping') + '()?.' + F('expect') + '(lt = ' + N('50') + '.' + F('ms') + '());',
        '    ' + K('for ') + 't ' + K('in ') + T('REQUIRED_TABLES') + ' { db.' + F('probe') + '(t)?; }',
        '    sys.' + F('php') + '().' + F('require') + '([' + S('"pdo_mysql"') + ', ' + S('"openssl"') + ', ' + S('"mbstring"') + ', ' + S('"curl"') + '])?;',
        '    sys.' + F('fs') + '().' + F('writable') + '([' + S('"car_images"') + ', ' + S('"check_photos"') + '])?;',
        '    ' + K('for ') + 'seq ' + K('in ') + N('1') + '..=' + N('4') + ' { net.' + F('ping') + '(server, seq)?; } sys.' + F('clock') + '().' + F('drift') + '()?;',
        '    bench::' + F('db') + '(&amp;db, n = ' + N('20') + ').' + F('p95') + '(lt = ' + N('25') + '.' + F('ms') + '());',
        '    bench::' + F('cpu') + '(&amp;[md5, sha1, sha256], ' + N('6') + '.' + F('MB') + '); bench::' + F('js') + '(' + N('5_000_000') + ');',
        '    ' + T('Report') + '::' + F('seal') + '(' + F('sha1') + '(results))',
        '}'
    ];
    const codeEl = $('stxCode');
    codeEl.innerHTML = CODE.map((h, i) => '<div><u>' + String(i + 1).padStart(2, '0') + '</u>' + h + '</div>').join('');
    let curLine = 0;
    function code(nr) {
        if (nr === curLine) return; curLine = nr;
        [...codeEl.children].forEach((d, i) => d.classList.toggle('on', i === nr - 1));
        const d = codeEl.children[nr - 1]; if (d) codeEl.scrollTop = Math.max(0, d.offsetTop - codeEl.clientHeight / 2 + d.offsetHeight / 2);
    }

    /* the log */
    const logEl = $('stxLog'); let traces = 0;
    function out(h) {
        const d = document.createElement('div'); d.className = 'ln';
        d.innerHTML = '<span class="ts">[' + (el() / 1000).toFixed(3).padStart(6, ' ') + ']</span> ' + h;
        logEl.appendChild(d); traces++;
        while (logEl.children.length > 160) logEl.removeChild(logEl.firstChild);
        logEl.scrollTop = logEl.scrollHeight;
        return d;
    }
    const add = (d, h) => { d.insertAdjacentHTML('beforeend', ' ' + h); logEl.scrollTop = logEl.scrollHeight; };
    function hex(h, off) {   // the raw bytes of a fingerprint
        const by = h.match(/../g) || [];
        const asc = by.map(x => { const v = parseInt(x, 16); return v >= 32 && v < 127 ? String.fromCharCode(v) : '.'; }).join('');
        out('  ' + sp('hx', '0x' + off.toString(16).padStart(4, '0')) + ' ' + C(by.join(' ')) + ' ' + C('|' + asc + '|'));
    }

    /* the counters */
    let P = 0, W = 0, I = 0;
    const kpi = () => { $('stxP').textContent = P; $('stxW').textContent = W; $('stxI').textContent = I; $('stxN').textContent = P + W + I; };
    const pass = () => { P++; kpi(); }, warn = () => { W++; kpi(); }, info = () => { I++; kpi(); };

    /* the pacing: each stage ends at its time on the clock; the steps left in it share the time left */
    let stg = 0, stEnd = 0, stLeft = 1, sealed = false;
    function stage(i, steps) { stg = i; stEnd = ENDS[i]; stLeft = Math.max(1, steps); $('stxStg').textContent = 'stage ' + (i + 1) + '/' + STG.length + ' · ' + STG[i]; }
    function share() { const d = Math.max(30, (stEnd - el()) / stLeft); stLeft = Math.max(1, stLeft - 1); return d; }
    const step = () => wait(share() * (0.6 + Math.random() * 0.8));
    async function spin(d, ms, until) {   // a step that takes a moment: ⠋⠙⠹… (until: stop as soon as it is there)
        const fr = '⠋⠙⠹⠸⠼⠴⠦⠧⠇⠏', e = document.createElement('span'); e.className = 'a'; d.appendChild(e);
        let stop = false; if (until) until.then(() => { stop = true; });
        const end = performance.now() + ms; let i = 0;
        while (!stop && performance.now() < end) { e.textContent = ' ' + fr[i++ % fr.length]; await wait(70); }
        e.remove();
    }
    const work = d => spin(d, share() * (0.75 + Math.random() * 0.5));

    /* the clock, the progress bar, the trace rate */
    let alive = true, lastPct = -1;
    function bar(pct) {
        const on = Math.round(pct / 100 * 24);
        $('stxBar').textContent = '[' + '█'.repeat(on) + '░'.repeat(24 - on) + ']'; $('stxPct').textContent = pct + '%';
    }
    (function frame() {
        if (!alive) return;
        const e = el(), p2 = x => String(x).padStart(2, '0');
        $('stxClk').textContent = p2(Math.floor(e / 60000)) + ':' + p2(Math.floor(e / 1000) % 60) + '.' + String(Math.floor(e % 1000)).padStart(3, '0');
        if (!sealed) {   // the bar follows the clock, but never runs ahead of the stage it is in
            const pct = Math.floor(Math.min(ENDS[stg], Math.max(stg ? ENDS[stg - 1] : 0, e)) / TOTAL * 100);
            if (pct !== lastPct) { lastPct = pct; bar(pct); }
        }
        requestAnimationFrame(frame);
    })();
    const spk = [], cv = $('stxSpk'), cx = cv.getContext ? cv.getContext('2d') : null;
    const rateT = setInterval(() => {
        spk.push(traces * 4); traces = 0; if (spk.length > 44) spk.shift();
        $('stxRate').textContent = spk[spk.length - 1] + ' trace/s';
        if (performance.memory) $('stxMem').textContent = 'heap ' + (performance.memory.usedJSHeapSize / 1048576).toFixed(1) + 'MB';
        if (!cx) return;
        const cw = cv.width, ch = cv.height, mx = Math.max(8, ...spk);
        cx.clearRect(0, 0, cw, ch); cx.beginPath();
        spk.forEach((v, i) => { const x = i / 43 * cw, y = ch - 3 - v / mx * (ch - 6); if (i) cx.lineTo(x, y); else cx.moveTo(x, y); });
        cx.strokeStyle = '#22d3ee'; cx.lineWidth = 3; cx.stroke();
    }, 250);

    /* the server's checks, asked for at once */
    const Q = 'sys_update.php?selftest=1&id=' + (o.id || 0) + '&lang=' + (AR ? 'ar' : 'en'), H = { credentials: 'same-origin', cache: 'no-store', headers: { Accept: 'application/json' } };
    let rtt = 0, recvAt = 0, got = false;
    const tq = performance.now();
    const ask = fetch(Q, H).then(r => r.json()).then(j => { rtt = performance.now() - tq; recvAt = Date.now(); return j && j.ok ? j : null; }).catch(() => null);
    const srv = Promise.race([ask, wait(10000).then(() => null)]).then(j => { got = true; return j; });
    async function server(line) {   // waits for the server's answer, if it is not here yet
        if (!got) await spin(out(line), 10500, srv);
        return srv;
    }

    async function run() {
        /* 1 · boot: this device */
        stage(0, 9); code(1);
        out(C('$') + ' f1c-selftest ' + A('--deep --verify=all --report=admin')); await step();
        out('selftest: runtime ' + N('4.2.0') + ' up · ' + (o.id ? 'update ' + N('#' + o.id) : 'preview') + (o.title ? ' · ' + S('"') + '<bdi class="s">' + esc(o.title) + '</bdi>' + S('"') : '')); await step();
        code(2);
        const nv = navigator, cn = nv.connection || {};
        out('dev: cpu.cores=' + N(nv.hardwareConcurrency || '?') + ' mem=' + N(nv.deviceMemory ? nv.deviceMemory + 'GB' : 'n/a') + ' dpr=' + N((window.devicePixelRatio || 1).toFixed(2)) + ' screen=' + N(screen.width + 'x' + screen.height)); info(); await step();
        out('dev: net=' + S(cn.effectiveType || (nv.onLine ? 'online' : 'offline')) + (cn.downlink ? ' downlink=' + N(cn.downlink + 'Mb/s') : '') + (cn.rtt ? ' rtt~' + N(cn.rtt + 'ms') : '') + ' lang=' + S(nv.language || '?')); info(); await step();
        let d = out('dev: gpu probe');
        let gpu = 'n/a', gl2 = false;
        try {
            const cvs = document.createElement('canvas'), g = cvs.getContext('webgl2') || cvs.getContext('webgl');
            if (g) {
                gl2 = typeof WebGL2RenderingContext !== 'undefined' && g instanceof WebGL2RenderingContext;
                const x = g.getExtension('WEBGL_debug_renderer_info'); gpu = String(x ? g.getParameter(x.UNMASKED_RENDERER_WEBGL) : g.getParameter(g.RENDERER));
                const l = g.getExtension('WEBGL_lose_context'); if (l) l.loseContext();
            }
        } catch (e) {}
        await work(d); add(d, '→ ' + S(gpu.slice(0, 60)) + ' webgl2=' + (gl2 ? OK : C('no'))); info();
        const pwa = (window.matchMedia && matchMedia('(display-mode: standalone)').matches) || nv.standalone;
        out('dev: sw=' + S(nv.serviceWorker && nv.serviceWorker.controller ? 'active' : 'none') + ' app=' + S(pwa ? 'standalone' : 'browser') + ' notify=' + S(window.Notification ? Notification.permission : 'n/a')); info(); await step();
        let tz = '?'; try { tz = Intl.DateTimeFormat().resolvedOptions().timeZone || '?'; } catch (e) {}
        out('dev: touch=' + N(nv.maxTouchPoints || 0) + ' color=' + N((screen.colorDepth || 24) + 'bit') + ' tz=' + S(tz)); info(); await step();
        const pn = performance.getEntriesByType ? performance.getEntriesByType('navigation')[0] : null;
        if (pn) { const f = x => N(Math.max(0, x || 0).toFixed(1)); out('nav: dns=' + f(pn.domainLookupEnd - pn.domainLookupStart) + ' tcp=' + f(pn.connectEnd - pn.connectStart) + ' ttfb=' + f(pn.responseStart - pn.requestStart) + ' dom=' + f(pn.domInteractive) + C(' ms')); info(); }
        await step();
        let ls = false; try { localStorage.setItem('f1cST', '1'); localStorage.removeItem('f1cST'); ls = true; } catch (e) {}
        d = out('dev: storage probe');
        let est = null; try { if (nv.storage && nv.storage.estimate) est = await Promise.race([nv.storage.estimate(), wait(600).then(() => null)]); } catch (e) {}
        await work(d); add(d, '→ local=' + (ls ? OK : C('blocked')) + (est && est.quota ? ' quota=' + N(mb(est.quota)) + ' used=' + N(mb(est.usage || 0)) : '')); if (ls) pass(); else info();

        /* 2 · integrity: every file against its fingerprint */
        stage(1, 4); code(3);
        const j = await server('integrity: ' + C('fetching manifest from server'));
        const files = (j && j.files) || [];
        if (files.length) {
            stLeft = files.length + 3;
            out('integrity: manifest ' + S('EXPECTED') + ' · ' + N(files.length) + ' modules · sig=' + A(j.sig || '—')); await step();
            for (let i = 0; i < files.length; i++) {
                const f = files[i];
                code(3 + (i % 3));
                out('  verify ' + A('mod:0x' + f[0]) + ' md5=' + N(f[1] ? f[1].slice(0, 12) : '—'.repeat(4)) + ' ' + C(kb(f[3])) + ' ' + (f[2] ? OK : BAD + ' ' + WT(f[1] ? 'mismatch' : 'missing')));
                if (f[2]) pass(); else warn();
                if (i % 3 === 1 && f[1]) { await wait(60); hex(f[1], i * 16); }
                await step();
            }
            const bad = files.filter(f => !f[2]).length;
            out('integrity: ' + N((files.length - bad) + '/' + files.length) + ' modules verified · ' + (bad ? WT(bad + ' mismatch') : OT('0 mismatches'))); await step();
            out(C('{"manifest":{"modules":') + N(files.length) + C(',"mismatch":') + N(bad) + C(',"sig":"') + A(j.sig || '') + C('"}}')); await step();
        } else { out('integrity: ' + WT('manifest unavailable') + ' ' + C('(server did not answer)')); warn(); await step(); }

        /* 3 · database */
        stage(2, 4 + (j && j.tables ? j.tables.length : 0)); code(7);
        d = out('db: connect ' + S('pdo_mysql') + ' ' + C('t/o=800ms')); await work(d);
        if (j && j.db != null) { add(d, OK); pass(); } else { add(d, BAD + ' ' + WT('no answer')); warn(); }
        code(8);
        if (j && j.db != null) { out('db: ' + K('SELECT ') + N('1') + C(' /* ping */') + ' → 1 row ' + N((+j.db).toFixed(3) + 'ms') + ' ' + (j.db < 50 ? OK : WT('slow'))); await step(); }
        code(9);
        if (j && j.tables) {
            out('db: schema ' + N(j.ntables) + ' tables · probe ' + N(j.tables.length) + ' required'); await step();
            for (const t of j.tables) {
                d = out('  probe ' + A('tbl:0x' + t[0]) + ' ' + K('SELECT ') + N('1') + K(' LIMIT ') + N('1')); await work(d);
                add(d, N((+t[2]).toFixed(3) + 'ms') + ' ' + (t[1] ? OK : BAD + ' ' + WT('unavailable'))); if (t[1]) pass(); else warn();
            }
            out(C('{"db":{"ping_ms":') + N(j.db) + C(',"tables":') + N(j.ntables) + C(',"required":') + N(j.tables.length) + C(',"ok":') + N(j.tables.filter(t => t[1]).length) + C('}}')); await step();
        }

        /* 4 · runtime */
        stage(3, (j && j.ext ? j.ext.length : 0) + 2); code(10);
        if (j && j.ext) {
            for (const x of j.ext) { d = out('php: ext ' + S((x[0] + ' ').padEnd(12, '.'))); await work(d); add(d, x[1] ? OK + ' ' + C('loaded') : BAD + ' ' + WT('missing')); if (x[1]) pass(); else warn(); }
            out('php: session=' + (j.sess ? OT('active') : C('none')) + ' tz=' + S(j.tz || '?')); if (j.sess) pass(); else info(); await step();
            out(C('{"php":{"ext":"') + N(j.ext.filter(x => x[1]).length + '/' + j.ext.length) + C('","session":') + N(j.sess ? 'true' : 'false') + C(',"tz":"') + S(j.tz || '') + C('"}}')); await step();
        } else { out('php: ' + WT('runtime report unavailable')); warn(); await step(); }

        /* 5 · storage: the server's photo folders, this device's storage */
        stage(4, (j && j.fs ? j.fs.length : 0) + 3); code(11);
        if (j && j.fs) for (const v of j.fs) { d = out('fs: probe ' + A('vol:0x' + v[0]) + ' mode=' + S(v[1] ? 'rw' : 'ro')); await work(d); add(d, v[1] ? OK : BAD + ' ' + WT('read-only')); if (v[1]) pass(); else warn(); }
        let lsn = 0; try { lsn = localStorage.length; } catch (e) {}
        out('dev: localStorage keys=' + N(lsn) + ' ' + (ls ? OK : C('blocked'))); info(); await step();
        let cs = null;
        try { if (window.caches) cs = await Promise.race([caches.keys().then(async ks => { let n = 0; for (const k of ks) n += (await (await caches.open(k)).keys()).length; return [ks.length, n]; }), wait(1500).then(() => null)]); } catch (e) {}
        out('dev: cache stores=' + N(cs ? cs[0] : 0) + ' entries=' + N(cs ? cs[1] : 0) + ' ' + (cs ? OK : C('n/a'))); info(); await step();
        out('dev: indexedDB=' + (window.indexedDB ? OK : C('n/a'))); info(); await step();

        /* 6 · network: real round trips to the server, the clock, push */
        stage(5, 7); code(12);
        const rts = [];
        for (let i = 1; i <= 4; i++) {
            const a0 = performance.now(); let r = null;
            try { r = await Promise.race([fetch(Q + '&ping=' + i, H).then(x => x.json()), wait(4000).then(() => null)]); } catch (e) {}
            const rt = performance.now() - a0;
            if (r && r.ok) { rts.push(rt); out('net: reply from server seq=' + N(i) + ' time=' + N(rt.toFixed(1) + 'ms') + ' ' + OK); pass(); }
            else { out('net: seq=' + N(i) + ' ' + WT('timeout')); info(); }
            await step();
        }
        if (rts.length) {
            const avg = rts.reduce((x, y) => x + y, 0) / rts.length, jit = rts.length > 1 ? rts.slice(1).reduce((x, y, k) => x + Math.abs(y - rts[k]), 0) / (rts.length - 1) : 0;
            out('net: ' + N(4) + ' sent · ' + N(rts.length) + ' received · avg=' + N(avg.toFixed(1) + 'ms') + ' jitter=' + N(jit.toFixed(1) + 'ms')); info();
        } else { out('net: ' + WT('server unreachable')); warn(); }
        await step();
        if (j) {
            const drift = (recvAt - rtt / 2 - j.now) / 1000;
            out('clock: drift=' + N((drift >= 0 ? '+' : '') + drift.toFixed(2) + 's') + ' ' + (Math.abs(drift) < 120 ? OK : WT('device clock is off'))); info(); await step();
            out('push: vapid=' + (j.push ? OK : C('pending')) + ' device=' + S(window.Notification ? Notification.permission : 'n/a')); info(); await step();
        }

        /* 7 · benchmarks: the database, the server's CPU, this device */
        stage(6, 5); code(13);
        if (j && j.bench) {
            const sm = j.bench.samples || [], mx = Math.max(0.001, ...sm), bl = '▁▂▃▄▅▆▇█';
            d = out('bench.db n=' + N(j.bench.n) + ' ' + A(sm.map(v => bl[Math.min(7, Math.floor(v / mx * 7.999))]).join(''))); await work(d); add(d, OK); info();
            out('bench.db p50=' + N((+j.bench.p50).toFixed(2) + 'ms') + ' p95=' + N((+j.bench.p95).toFixed(2) + 'ms') + ' max=' + N((+j.bench.max).toFixed(2) + 'ms') + ' ' + (j.bench.p95 < 25 ? OK : WT('slow'))); await step();
        }
        code(14);
        if (j && j.cpu) {
            const rate = j.cpu.ms > 0 ? Math.round(j.cpu.mb / (j.cpu.ms / 1000)) : 0;
            d = out('bench.cpu md5+sha1 ' + N(j.cpu.mb + 'MB')); await work(d); add(d, N((+j.cpu.ms).toFixed(1) + 'ms') + ' ' + N(rate + 'MB/s') + ' ' + OK); info();
        }
        try {
            if (window.crypto && crypto.subtle) {
                d = out('bench.dev sha256 ' + N('4MB'));
                const b0 = performance.now(); await crypto.subtle.digest('SHA-256', new Uint8Array(4 << 20)); const bt = performance.now() - b0;
                await work(d); add(d, N(bt.toFixed(1) + 'ms') + ' ' + N(Math.round(4 / (bt / 1000 || 1)) + 'MB/s') + ' ' + OK); info();
            }
        } catch (e) {}
        d = out('bench.js ' + N('5M') + ' ops');
        const b1 = performance.now(); let acc = 0x811c9dc5;
        for (let i = 0; i < 5e6; i++) acc = Math.imul(acc ^ i, 16777619) >>> 0;
        const bt1 = performance.now() - b1;
        await work(d); add(d, N(bt1.toFixed(1) + 'ms') + ' ' + N(Math.round(5 / (bt1 / 1000 || 1)) + 'M/s') + ' ' + C('chk=' + acc.toString(16)) + ' ' + OK); info();

        /* 8 · seal */
        stage(7, 2); code(15);
        let sig = '';
        const raw = JSON.stringify([P, W, I, j && j.sig, files.length, rts, Date.now()]);
        try { const hb = await crypto.subtle.digest('SHA-1', new TextEncoder().encode(raw)); sig = [...new Uint8Array(hb)].map(b => b.toString(16).padStart(2, '0')).join(''); }
        catch (e) { let h = 2166136261; for (let i = 0; i < raw.length; i++) { h ^= raw.charCodeAt(i); h = Math.imul(h, 16777619); } sig = (h >>> 0).toString(16).padStart(8, '0'); }
        d = out('report: sealing ' + N(P + W + I) + ' results'); await work(d); add(d, OK);
        out('report: sha1=' + A(sig.slice(0, 32))); await step();
        code(16);
        const secs = (el() / 1000).toFixed(1);
        out('selftest: ' + N(P + W + I) + ' checks · ' + OT(P + ' pass') + ' · ' + (W ? WT(W + ' warn') : C('0 warn')) + ' · ' + N(I + ' info') + ' · ' + N(secs + 's'));
        sealed = true; bar(100);
        await wait(400);

        /* the verdict */
        const good = !W, v = $('stxV');
        const msg = good ? (AR ? '✅ تم فحص النظام بالكامل — كل شيء يعمل بكفاءة' : '✅ The whole system was checked — everything works')
            : !j ? (AR ? '⚠️ اكتمل الفحص على جهازك — تعذّر الوصول إلى الخادم لبعض الفحوص' : '⚠️ Checked on this device — the server could not be reached for some checks')
            : j.told ? (AR ? '⚠️ اكتمل الفحص — وُجدت ملاحظات وأُبلغت الإدارة، يمكنك متابعة عملك' : '⚠️ Done — some problems were found and the admins were told; you can carry on')
            : o.preview ? (AR ? '⚠️ اكتمل الفحص — وُجدت ملاحظات، التفاصيل في «فحص النظام»' : '⚠️ Done — some problems were found; see the system check')
            : (AR ? '⚠️ اكتمل الفحص — وُجدت ملاحظات' : '⚠️ Done — some problems were found');
        v.className = 'stx-v' + (good ? '' : ' warn');
        v.innerHTML = '<div class="big">' + (good ? '✓ ALL SYSTEMS OPERATIONAL' : '⚠ COMPLETED WITH WARNINGS') + '</div><div class="msg" dir="' + (AR ? 'rtl' : 'ltr') + '">' + esc(msg) + '</div>'
            + '<div class="sm">' + esc((P + W + I) + ' checks · ' + P + ' pass · ' + W + ' warn · ' + secs + 's · sig ' + sig.slice(0, 12)) + '</div>';
        requestAnimationFrame(() => v.classList.add('on'));
        try { if (window.F1App && F1App.sound) F1App.sound(good ? 'ok' : 'msg'); } catch (e) {}
        try { if (navigator.vibrate) navigator.vibrate(good ? [70, 50, 70] : [220]); } catch (e) {}
        await wait(3000);   // the verdict stays long enough to read
    }
    const finish = () => { alive = false; clearInterval(rateT); return function close() { root.classList.add('out'); document.body.classList.remove('stx-on'); setTimeout(() => root.remove(), 380); }; };
    return new Promise(res => {   // whatever happens, it never keeps anyone on this screen
        run().then(() => res(finish()), e => { try { console.error(e); } catch (e2) {} res(finish()); });
        setTimeout(() => res(finish()), 75000);
    });
};
</script>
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
    const TITLE = <?= json_encode($title, JSON_UNESCAPED_UNICODE) ?>, STKEY = 'f1cST:' + ID;
    const tested = () => { try { return sessionStorage.getItem(STKEY) === '1'; } catch (e) { return false; } };
    const markTested = () => { try { sessionStorage.setItem(STKEY, '1'); } catch (e) {} };
    // «تم التثبيت» reached without watching the install (away, or the admin ended it early): the self-test first
    if ($('suStart') && !PREVIEW && window.F1SelfTest && !/[?&]st=1/.test(location.search) && !tested()) {
        const su = $('su'); su.style.visibility = 'hidden';
        F1SelfTest({ ar: AR, id: ID, title: TITLE }).then(close => {
            markTested(); su.style.visibility = '';
            const ok = su.querySelector('.su-ok'); if (ok) { ok.style.animation = 'none'; void ok.offsetWidth; ok.style.animation = ''; }   // the ✅ pops now
            close();
        });
    }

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
        setTimeout(async () => {
            const close = window.F1SelfTest ? await F1SelfTest({ ar: AR, id: ID, title: TITLE, preview: PREVIEW }) : () => {};   // 🧪 the system checks itself
            if (!PREVIEW) { markTested(); location.replace('sys_update.php?lang=' + LANG + '&st=1'); return; }   // the server shows «تم» (and opens the system)
            const notes = <?= json_encode($notes, JSON_UNESCAPED_UNICODE) ?>;
            $('su').innerHTML = '<div class="su-ok">✅</div><h1>' + (AR ? 'تم تثبيت التحديث بنجاح' : 'The update is installed') + '</h1><div class="ttl">' + esc(<?= json_encode($title, JSON_UNESCAPED_UNICODE) ?>) + '</div>'
                + (notes.length ? '<div class="su-new"><h3>✨ ' + (AR ? 'الجديد في هذا التحديث' : 'What is new') + '</h3><ul>' + notes.map(n => '<li>' + esc(n) + '</li>').join('') + '</ul></div>' : '')
                + '<div class="su-btns"><button type="button" class="su-go" id="suStart">🚀 ' + (AR ? 'ابدأ' : 'Start') + '</button></div>';
            $('suStart').addEventListener('click', home);
            close();
        }, 900);
    }
    tick(); timer = setInterval(tick, 400);
    // the admin may end it early: then it opens straight away
    if (!PREVIEW) setInterval(() => { if (document.hidden || ended) return; fetch('sys_update.php?json=1', { credentials: 'same-origin', cache: 'no-store', headers: { Accept: 'application/json' } }).then(r => r.json()).then(r => { if (r && !r.install && !ended) { ended = true; location.replace('sys_update.php?lang=' + LANG); } }).catch(() => {}); }, 15000);
})();
</script>
</body>
</html>
