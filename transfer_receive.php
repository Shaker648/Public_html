<?php
/*
 * transfer_receive.php — "cars on their way to your branch".
 *
 * After a transfer, the receiving branch presses «استلمت» when the car arrives
 * (here, on the notification itself, or on the pop-up in the system). Whoever
 * moved it is told; if nobody confirms within 24 hours the admin is told.
 * Your branch is shown first (the branch you clocked in at today, or the one
 * the admin assigned to you); the other branches are listed below it.
 */
require 'auth.php';
require 'config.php';
require_once __DIR__ . '/notify_smart.php';

$lang = ($_GET['lang'] ?? 'ar') === 'en' ? 'en' : 'ar';
$dir  = $lang === 'ar' ? 'rtl' : 'ltr';
$ar   = $lang === 'ar';
if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
$csrf = $_SESSION['csrf_token'];
$me   = (string)$_SESSION['username'];
$uid  = (int)$_SESSION['user_id'];
push_tables($pdo);
$canResolve = in_array($_SESSION['role'] ?? '', ['admin', 'manager'], true);
$isAdmin = ($_SESSION['role'] ?? '') === 'admin';   // admins see the chassis and confirm with one tap; everyone else types it

/* ─── confirm / report / decide ─── */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($csrf, (string)($_POST['csrf_token'] ?? ''))) {
        $_SESSION['tr_flash'] = ['bad', $ar ? 'انتهت صلاحية الصفحة — حاول مرة أخرى' : 'The page expired — try again'];
    } elseif (($_POST['act'] ?? '') === 'missing') {
        $ok = smart_report_missing($pdo, (int)($_POST['mid'] ?? 0), $me, (string)($_POST['note'] ?? ''));
        $_SESSION['tr_flash'] = $ok ? ['ok', $ar ? '❗ تم إبلاغ الإدارة ومن قام بالنقل أن السيارة لم تصل — ولن تُحسب عليك' : '❗ The admin and the sender were told the car did not arrive — it no longer counts against you']
                                    : ['bad', $ar ? 'تم الإبلاغ عن هذه السيارة من قبل' : 'Already reported'];
    } elseif (($_POST['act'] ?? '') === 'resolve' && $canResolve) {
        $ok = smart_resolve_issue($pdo, (int)($_POST['mid'] ?? 0), (string)($_POST['how'] ?? ''), $me, (string)($_POST['branch'] ?? ''));
        $_SESSION['tr_flash'] = $ok ? ['ok', $ar ? '✅ تم حفظ القرار وإبلاغ المعنيين' : '✅ Decision saved and people told'] : ['bad', $ar ? 'تعذّر حفظ القرار' : 'Could not save the decision'];
    } elseif (!$isAdmin) {
        // the receiving branch types the chassis off the car — it is not shown to them
        $mid = (int)($_POST['mid'] ?? 0);
        $cands = []; $place = '';
        foreach (smart_pending_transfers($pdo, '', 7) as $p) if ((int)$p['mid'] === $mid) $place = (string)$p['to_branch'];
        foreach (smart_pending_transfers($pdo, '', 7) as $p) if ($place !== '' && $p['to_branch'] === $place)
            $cands[(int)$p['mid']] = ['car_id' => (int)$p['car_id'], 'chassis' => (string)$p['chassis'], 'label' => trim($p['brand'] . ' ' . $p['model'] . ' ' . $p['trim_name'])];
        if (!isset($cands[$mid])) $_SESSION['tr_flash'] = ['bad', $ar ? 'تم تأكيد استلام هذه السيارة من قبل' : 'Already confirmed'];
        else {
            $t = chassis_try($pdo, $uid, $me, 'receive', $cands, $mid, (string)($_POST['chassis'] ?? ''), $place);
            if ($t['ok']) {
                smart_receive($pdo, [$t['ref']], $me);
                $_SESSION['tr_flash'] = ['ok', $ar ? '✅ رقم الشاسيه صحيح — تم تأكيد استلام ' . $cands[$t['ref']]['label'] . ' وأُبلغ من قام بنقلها' : '✅ Chassis correct — ' . $cands[$t['ref']]['label'] . ' received, the sender was told'];
            } elseif ($t['locked']) { header('Location: transfer_lock.php?lang=' . $lang); exit; }
            elseif ($t['empty']) $_SESSION['tr_flash'] = ['bad', $ar ? 'اكتب رقم الشاسيه الموجود على السيارة أولاً' : 'Type the chassis number on the car first'];
            else $_SESSION['tr_flash'] = ['bad', $ar ? '❌ رقم الشاسيه غير صحيح. راجع الرقم على السيارة نفسها وأعد المحاولة — إذا أُدخل رقم غير صحيح مرة أخرى يتوقف النظام.' : '❌ Wrong chassis number. Check the number on the car and try again — one more wrong number stops your system.'];
        }
    } else {
        $n = smart_receive($pdo, (array)($_POST['mids'] ?? []), $me);
        $_SESSION['tr_flash'] = $n ? ['ok', $ar ? '✅ تم تأكيد استلام ' . push_ar_cars($n) . ' — وأُبلغ من قام بنقلها' : '✅ ' . $n . ' received — the sender was told']
                                   : ['bad', $ar ? 'تم تأكيد استلام هذه السيارة من قبل' : 'Already confirmed'];
    }
    header('Location: transfer_receive.php?lang=' . $lang);
    exit;
}
$flash = $_SESSION['tr_flash'] ?? null;
unset($_SESSION['tr_flash']);

/* ─── my branch(es) ─── */
$mine = transfer_my_branches($pdo, $uid);
// my countdown per car: movement id => seconds left
$myDl = [];
foreach (smart_my_duties($pdo, $uid) as $d) $myDl[(int)$d['mid']] = (int)$d['secs'];

$pending = smart_pending_transfers($pdo, '', 7);
$groups = [];
foreach ($pending as $p) $groups[$p['to_branch']][] = $p;
uksort($groups, fn($a, $b) => (in_array($b, $mine, true) <=> in_array($a, $mine, true)) ?: strcmp($a, $b));

$recent = $pdo->query("SELECT r.received_by, TIMESTAMPDIFF(SECOND, r.received_at, NOW()) AS age, m.to_branch, c.brand, c.model, c.color, c.chassis
                       FROM transfer_receipts r JOIN movements m ON m.id = r.movement_id JOIN cars c ON c.id = m.car_id
                       ORDER BY r.received_at DESC LIMIT 8")->fetchAll(PDO::FETCH_ASSOC);

$ago = function ($s) use ($ar): string {
    $s = max(0, (int)$s);
    if ($s < 60) return $ar ? 'الآن' : 'just now';
    if ($s < 3600) { $m = intdiv($s, 60); return $ar ? 'منذ ' . $m . ' دقيقة' : $m . ' min ago'; }
    if ($s < 86400) { $h = intdiv($s, 3600); return $ar ? 'منذ ' . $h . ' ساعة' : $h . ' h ago'; }
    $d = intdiv($s, 86400); return $ar ? ($d === 1 ? 'أمس' : 'منذ ' . $d . ' يوم') : ($d === 1 ? 'yesterday' : $d . ' days ago');
};
$br  = fn($n) => push_branch_label($pdo, (string)$n, $lang);
$col = fn($c) => push_color_label($pdo, (string)$c, $lang);
?>
<!DOCTYPE html>
<html lang="<?= $lang ?>" dir="<?= $dir ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
<title><?= $ar ? 'سيارات في الطريق' : 'Cars on the way' ?> — First 1 Car</title>
<?php include __DIR__ . '/pwa_head.php'; ?>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800;900&family=Tajawal:wght@400;500;700;800;900&display=swap" rel="stylesheet">
<?php include __DIR__ . '/notify_style.php'; ?>
<style>
.tr-br{margin-bottom:18px}
.tr-bh{display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:10px}
.tr-bh h2{margin:0}
.tr-you{font-size:11px;font-weight:900;color:#052e16;background:#4ade80;padding:3px 10px;border-radius:999px}
.tr-bh form{margin-inline-start:auto}
.tr-list{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(290px,100%),1fr));gap:10px}
.tr-car{position:relative;display:flex;flex-direction:column;gap:8px;padding:14px 16px;border-radius:18px;background:linear-gradient(160deg,rgba(56,189,248,.08),rgba(255,255,255,.02));border:1px solid rgba(56,189,248,.25);overflow:hidden}
.tr-car.late{border-color:rgba(245,158,11,.45);background:linear-gradient(160deg,rgba(245,158,11,.10),rgba(255,255,255,.02))}
.tr-car .nm{font-size:16px;font-weight:900}
.tr-car .mt{font-size:12.5px;color:var(--mut);font-weight:700;display:flex;gap:8px;flex-wrap:wrap}
.tr-car .ch{font-family:Inter,monospace;color:#a3e635;font-weight:800;letter-spacing:.5px}
.tr-road{display:flex;align-items:center;gap:8px;font-size:13px;font-weight:800}
.tr-road .ln{flex:1;height:3px;border-radius:3px;background:linear-gradient(90deg,#38bdf8,#22c55e);position:relative;overflow:hidden}
.tr-road .ln::after{content:'🚚';position:absolute;top:-11px;font-size:16px;animation:trDrive 3.2s linear infinite}
[dir=rtl] .tr-road .ln::after{animation-name:trDriveR;transform:scaleX(-1)}
@keyframes trDrive{from{left:-20px}to{left:100%}}
@keyframes trDriveR{from{right:-20px}to{right:100%}}
.tr-car .ft{display:flex;align-items:center;justify-content:space-between;gap:8px}
.tr-car .ft small{font-size:11.5px;color:var(--mut);font-weight:700}
.tr-car .ft small.late{color:#fbbf24}
.tr-ok{height:40px;padding:0 16px;border:0;border-radius:12px;background:linear-gradient(90deg,#16a34a,#22c55e);color:#fff;font:inherit;font-size:14px;font-weight:900;cursor:pointer;box-shadow:0 8px 20px rgba(34,197,94,.3)}
.tr-ok:active{transform:scale(.96)}
.tr-all{height:38px;padding:0 14px;border-radius:12px;border:1px solid rgba(34,197,94,.5);background:rgba(34,197,94,.12);color:#86efac;font:inherit;font-size:13px;font-weight:900;cursor:pointer}
.tr-cd{font-size:13px;font-weight:900;color:#fecaca;background:rgba(239,68,68,.12);border:1px solid rgba(239,68,68,.35);border-radius:10px;padding:6px 10px}
.tr-cd b{font-family:Inter,sans-serif;font-variant-numeric:tabular-nums;color:#fff}
.tr-cd.over{background:rgba(239,68,68,.25)}
.tr-missf{margin:0}
.tr-miss{width:100%;height:34px;border-radius:10px;border:1px solid rgba(239,68,68,.45);background:rgba(239,68,68,.08);color:#fca5a5;font:inherit;font-size:13px;font-weight:900;cursor:pointer}
.tr-iss{border-color:rgba(239,68,68,.5);background:linear-gradient(160deg,rgba(239,68,68,.12),rgba(255,255,255,.02))}
.tr-i{display:flex;flex-wrap:wrap;gap:10px;align-items:center;padding:12px;border-radius:14px;border:1px solid rgba(239,68,68,.35);background:rgba(2,6,23,.4);margin-bottom:8px}
.tr-i .i{flex:1;min-width:220px}.tr-i b{display:block;font-size:14.5px}.tr-i small{display:block;font-size:12.5px;color:var(--mut);font-weight:700;margin-top:3px}.tr-i small.w{color:#fca5a5}
.tr-i .ch{font-family:Inter,monospace;color:#a3e635}
.tr-dec{display:flex;flex-wrap:wrap;gap:6px;align-items:center}
.tr-dec button,.tr-dec select{height:36px;border-radius:10px;border:1px solid var(--line);background:rgba(255,255,255,.05);color:var(--txt);font:inherit;font-size:12.5px;font-weight:900;padding:0 10px;cursor:pointer}
.tr-dec .d1{background:linear-gradient(90deg,#16a34a,#22c55e);border:0;color:#fff}.tr-dec .d2{border-color:rgba(245,158,11,.5);color:#fde68a}
.tr-dec .d3{display:inline-flex;gap:4px}.tr-dec select{background:#0b1426}
.tr-wait{font-size:12.5px;font-weight:900;color:#fde68a}
.tr-empty{text-align:center;padding:40px 16px}
.tr-empty .big{font-size:54px;margin-bottom:8px;animation:trBob 3s ease-in-out infinite}
@keyframes trBob{50%{transform:translateY(-6px)}}
.tr-empty b{display:block;font-size:18px;margin-bottom:4px}
.tr-rec .nf-item{cursor:default}
.ch-form{display:flex;gap:8px}
.ch-in{flex:1;min-width:0;height:44px;border-radius:12px;border:1.5px solid rgba(163,230,53,.45);background:#070d1c;color:#f1f5f9;font-family:Inter,monospace;font-size:16px;font-weight:800;letter-spacing:1px;padding:0 12px;outline:none;text-transform:uppercase;direction:ltr;text-align:center}
.ch-in::placeholder{font-family:Tajawal,sans-serif;font-size:13px;font-weight:700;letter-spacing:0;text-transform:none;color:#64748b}
.ch-in:focus{border-color:#a3e635;box-shadow:0 0 0 3px rgba(163,230,53,.15)}
.ch-how{margin-bottom:14px;padding:12px 16px;border-radius:14px;background:rgba(163,230,53,.07);border:1px solid rgba(163,230,53,.35);color:#d9f99d;font-size:13.5px;font-weight:700;line-height:1.8}
.ch-how b{display:block;color:#fff;font-size:14.5px}
.tr-flash{padding:12px 16px;border-radius:14px;font-weight:800;margin-bottom:14px}
.tr-flash.ok{background:rgba(34,197,94,.12);border:1px solid rgba(34,197,94,.4);color:#86efac}
.tr-flash.bad{background:rgba(239,68,68,.12);border:1px solid rgba(239,68,68,.4);color:#fca5a5}
</style>
</head>
<body>
<div class="nf-wrap">
    <header class="nf-head">
        <div><h1>🚚 <?= $ar ? 'سيارات في الطريق إلى الفروع' : 'Cars on their way' ?></h1>
            <p><?= $isAdmin ? ($ar ? 'اضغط «تم الاستلام» فور وصول السيارة إلى الفرع — ويصل إشعار لمن قام بنقلها' : 'Tap "Received" when the car reaches the branch — whoever sent it is told')
                         : ($ar ? 'عند وصول السيارة اكتب رقم الشاسيه الموجود عليها لتأكيد الاستلام — ويصل إشعار لمن قام بنقلها' : 'When the car arrives, type the chassis number on it to confirm — whoever sent it is told') ?></p></div>
        <div class="nf-nav">
            <a class="nf-btn" href="dashboard.php?lang=<?= $lang ?>">🏠 <?= $ar ? 'الرئيسية' : 'Dashboard' ?></a>
            <a class="nf-btn ghost" href="?lang=<?= $ar ? 'en' : 'ar' ?>"><?= $ar ? 'English' : 'العربية' ?></a>
        </div>
    </header>

    <?php if ($flash): ?><div class="tr-flash <?= $flash[0] ?>"><?= htmlspecialchars($flash[1]) ?></div><?php endif; ?>

    <?php $issues = smart_open_issues($pdo); if ($issues): ?>
    <section class="nf-card tr-iss" id="issues">
        <h2>❗ <?= $ar ? 'بلاغات «لم تصل» — بانتظار قرار الإدارة' : '"Did not arrive" reports — waiting for a decision' ?> <span class="nf-count"><?= count($issues) ?></span></h2>
        <?php foreach ($issues as $is): ?>
        <div class="tr-i">
            <div class="i"><b>🚗 <?= htmlspecialchars(trim($is['brand'] . ' ' . $is['model'] . ' ' . $is['trim_name'])) ?> · <?= htmlspecialchars($col($is['color'])) ?> <?php if ($isAdmin): ?> · <span class="ch"><?= htmlspecialchars((string)$is['chassis']) ?></span><?php endif; ?></b>
                <small>📍 <?= htmlspecialchars($br($is['from_branch'])) ?> ← <?= htmlspecialchars($br($is['to_branch'])) ?> · <?= $ar ? 'نقلها' : 'moved by' ?> <?= htmlspecialchars((string)$is['moved_by']) ?></small>
                <small class="w">❗ <?= $ar ? 'أبلغ' : 'reported by' ?> <?= htmlspecialchars((string)$is['reported_by']) ?> · <?= htmlspecialchars($ago($is['age'])) ?><?= $is['note'] ? ' · 📝 ' . htmlspecialchars($is['note']) : '' ?></small></div>
            <?php if ($canResolve): ?>
            <form method="post" class="tr-dec"><input type="hidden" name="csrf_token" value="<?= $csrf ?>"><input type="hidden" name="act" value="resolve"><input type="hidden" name="mid" value="<?= (int)$is['movement_id'] ?>">
                <button name="how" value="arrived" class="d1">✅ <?= $ar ? 'وصلت' : 'Arrived' ?></button>
                <button name="how" value="cancel" class="d2">↩️ <?= $ar ? 'إلغاء النقل (إعادتها إلى ' . htmlspecialchars($br($is['from_branch'])) . ')' : 'Cancel (back to ' . htmlspecialchars($br($is['from_branch'])) . ')' ?></button>
                <span class="d3"><select name="branch"><?php foreach ($pdo->query("SELECT name, name_ar, name_en FROM branches ORDER BY id") as $bb): ?><option value="<?= htmlspecialchars($bb['name']) ?>"><?= htmlspecialchars(($ar ? $bb['name_ar'] : $bb['name_en']) ?: $bb['name']) ?></option><?php endforeach; ?></select>
                    <button name="how" value="move">📍 <?= $ar ? 'هي في هذا الفرع' : 'It is at this branch' ?></button></span>
            </form>
            <?php else: ?><span class="tr-wait">⏳ <?= $ar ? 'بانتظار قرار الإدارة' : 'Waiting for the admin' ?></span><?php endif; ?>
        </div>
        <?php endforeach; ?>
    </section>
    <?php endif; ?>

    <?php if (!$groups): ?>
    <section class="nf-card tr-empty">
        <div class="big">✅</div>
        <b><?= $ar ? 'لا توجد سيارات بانتظار تأكيد الاستلام' : 'Nothing waiting to be received' ?></b>
        <span class="nf-note"><?= $ar ? 'تم تأكيد وصول جميع السيارات المنقولة' : 'Every transferred car has been confirmed' ?></span>
    </section>
    <?php endif; ?>

    <?php if ($groups && !$isAdmin): ?>
    <div class="ch-how">🔑 <b><?= $ar ? 'طريقة تأكيد الاستلام' : 'How to confirm' ?></b>
        <?= $ar ? 'اقرأ رقم الشاسيه من السيارة نفسها واكتبه في الخانة. إذا كان الرقم يبدأ بأصفار فتجاوزها واكتب الأرقام التي بعدها فقط (مثال: 000482 تُكتب 482). الرقم غير الصحيح مرتين يوقف النظام.'
                : 'Read the chassis number off the car itself and type it. If it starts with zeros, skip them and type the rest (000482 → 482). Two wrong numbers stop your system.' ?></div>
    <?php endif; ?>
    <?php foreach ($groups as $to => $cars): $isMine = in_array($to, $mine, true); ?>
    <section class="nf-card tr-br">
        <div class="tr-bh">
            <h2>📍 <?= htmlspecialchars($br($to)) ?> <span class="nf-count"><?= count($cars) ?></span></h2>
            <?php if ($isMine): ?><span class="tr-you"><?= $ar ? 'فرعك' : 'Your branch' ?></span><?php endif; ?>
            <?php if ($isAdmin && count($cars) > 1): ?>
            <form method="post"><input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                <?php foreach ($cars as $c): ?><input type="hidden" name="mids[]" value="<?= (int)$c['mid'] ?>"><?php endforeach; ?>
                <button type="submit" class="tr-all">✅ <?= $ar ? 'تأكيد استلام الكل (' . count($cars) . ')' : 'Received all (' . count($cars) . ')' ?></button></form>
            <?php endif; ?>
        </div>
        <div class="tr-list">
            <?php foreach ($cars as $c): $late = (int)$c['hours'] >= 24; ?>
            <div class="tr-car<?= $late ? ' late' : '' ?>">
                <div class="nm">🚗 <?= htmlspecialchars(trim($c['brand'] . ' ' . $c['model'] . ' ' . $c['trim_name'])) ?></div>
                <div class="mt"><span><?= htmlspecialchars($col($c['color'])) ?></span><span><?= htmlspecialchars((string)$c['car_year']) ?></span><span class="ch"><?= $isAdmin ? htmlspecialchars((string)$c['chassis']) : '🔑 ' . chassis_mask() ?></span></div>
                <div class="tr-road"><span><?= htmlspecialchars($br($c['from_branch'])) ?></span><span class="ln"></span><span><?= htmlspecialchars($br($to)) ?></span></div>
                <?php if (isset($myDl[(int)$c['mid']])): ?><div class="tr-cd" data-secs="<?= $myDl[(int)$c['mid']] ?>">⏱️ <?= $ar ? 'متبقٍّ' : 'Left' ?> <b>—</b> <?= $ar ? 'لتأكيد الاستلام' : 'to confirm' ?></div><?php endif; ?>
                <div class="ft">
                    <small class="<?= $late ? 'late' : '' ?>"><?= $late ? '⏳ ' : '🕐 ' ?><?= htmlspecialchars($ago((int)$c['hours'] * 3600 + 60)) ?> · <?= $ar ? 'نقلها' : 'by' ?> <?= htmlspecialchars((string)$c['moved_by']) ?></small>
                    <?php if ($isAdmin): ?><form method="post"><input type="hidden" name="csrf_token" value="<?= $csrf ?>"><input type="hidden" name="mids[]" value="<?= (int)$c['mid'] ?>">
                        <button type="submit" class="tr-ok">✅ <?= $ar ? 'تم الاستلام' : 'Received' ?></button></form><?php endif; ?>
                </div>
                <?php if (!$isAdmin): ?>
                <form method="post" class="ch-form" autocomplete="off"><input type="hidden" name="csrf_token" value="<?= $csrf ?>"><input type="hidden" name="mid" value="<?= (int)$c['mid'] ?>">
                    <input class="ch-in" name="chassis" inputmode="text" autocapitalize="characters" autocomplete="off" autocorrect="off" spellcheck="false" maxlength="40" required placeholder="<?= $ar ? 'اكتب رقم الشاسيه من السيارة' : 'Type the chassis from the car' ?>">
                    <button type="submit" class="tr-ok">✅ <?= $ar ? 'تأكيد الاستلام' : 'Confirm' ?></button></form>
                <?php endif; ?>
                <form method="post" class="tr-missf"><input type="hidden" name="csrf_token" value="<?= $csrf ?>"><input type="hidden" name="act" value="missing"><input type="hidden" name="mid" value="<?= (int)$c['mid'] ?>"><input type="hidden" name="note" value="">
                    <button type="submit" class="tr-miss">❌ <?= $ar ? 'لم تصل' : 'Did not arrive' ?></button></form>
            </div>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endforeach; ?>

    <?php if ($recent): ?>
    <section class="nf-card tr-rec">
        <h2>📥 <?= $ar ? 'آخر السيارات المؤكَّد استلامها' : 'Recently received' ?></h2>
        <div class="nf-feed">
            <?php foreach ($recent as $r): ?>
            <div class="nf-item">
                <div class="t"><?= htmlspecialchars(trim($r['brand'] . ' ' . $r['model'] . ' · ' . $col($r['color']))) ?></div>
                <div class="b">📍 <?= htmlspecialchars($br($r['to_branch'])) ?> · ✅ <?= htmlspecialchars((string)$r['received_by']) ?> · 🔑 <?= htmlspecialchars((string)$r['chassis']) ?></div>
                <div class="w"><?= htmlspecialchars($ago($r['age'])) ?></div>
            </div>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>
</div>
<script>
/* «لم تصل»: ask for a short note, then send */
document.querySelectorAll('.tr-missf').forEach(f => f.addEventListener('submit', e => {
    const n = prompt(<?= json_encode($ar ? 'ملاحظة (اختياري): ماذا حدث؟ مثال: لم تصل السيارة / وصلت سيارة أخرى' : 'Note (optional): what happened?', JSON_UNESCAPED_UNICODE) ?>, '');
    if (n === null) { e.preventDefault(); return; }
    f.querySelector('[name=note]').value = n;
}));
(function () {
    const els = [...document.querySelectorAll('.tr-cd')], t0 = Date.now();
    if (!els.length) return;
    const tick = () => els.forEach(e => {
        const s = Math.max(0, +e.dataset.secs - Math.floor((Date.now() - t0) / 1000));
        e.querySelector('b').textContent = Math.floor(s / 3600) + ':' + String(Math.floor(s % 3600 / 60)).padStart(2, '0') + ':' + String(s % 60).padStart(2, '0');
        e.classList.toggle('over', s === 0);
    });
    tick(); setInterval(tick, 1000);
})();
</script>
</body>
</html>
