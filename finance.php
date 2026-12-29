<?php
/*
 * finance.php — «التمويلات»: bank financing deals and the dealership commission.
 *
 *  New deal, step by step (each step appears once the one before is filled):
 *    1 customer name → 2 chassis (live lookup, ANY car — sold ones too — with all its features,
 *    who added it, and its sale) → 3 bank (from the database) → 4 loan amount (typed; shown as
 *    EGP and as جنيه, with the amount in words) → 5 commission rate 0.00–10.00 % (0.05 steps: 0.25, 0.50, 0.75 …)
 *    → 6 dealership commission = loan × rate (editable) → 7 the gold «تاريخ الرخصة» seal + save.
 *  Open deals: two "received" ticks (the loan, the commission) with who/when, the last commission
 *  edit (who/when), who added the car, a history log, and the admin's «✓ تم» that closes the deal —
 *  closed deals live on the Sold Vehicles page (sold_inventory.php) so this page stays clear.
 *
 *  Access: page.finance (admin by default — grantable per role / user on the permission page).
 */
require 'auth.php';
require 'config.php';
require_once __DIR__ . '/finance_helpers.php';
require_once __DIR__ . '/finance_view.php';

perm_require('page.finance');

$lang = ($_GET['lang'] ?? 'ar') === 'en' ? 'en' : 'ar';
$dir  = $lang === 'ar' ? 'rtl' : 'ltr';
$T    = fin_txt($lang);
$P    = fin_perm_flags();
$canCreate = can('finance.create');
$canBanks  = can('finance.banks');

if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
$csrf = $_SESSION['csrf_token'];

$tblOk    = fin_ensure_tables($pdo);
$banksAll = $tblOk ? fin_banks($pdo, false) : [];
$deals    = $tblOk ? fin_deals($pdo, "f.status = 'open'", [], 'f.created_at DESC', 1000) : [];

$st = ['n' => count($deals), 'loans' => 0.0, 'comm' => 0.0, 'got' => 0.0, 'wait' => 0.0];
foreach ($deals as $d) {
    $st['loans'] += (float)$d['loan_amount'];
    $st['comm']  += (float)$d['commission_amount'];
    if ((int)$d['comm_received'] === 1) $st['got'] += (float)$d['commission_amount']; else $st['wait'] += (float)$d['commission_amount'];
}
$doneCount = 0;
if ($tblOk) { try { $doneCount = (int)$pdo->query("SELECT COUNT(*) FROM car_finances WHERE status = 'done'")->fetchColumn(); } catch (Throwable $e) {} }

$bankJs = array_values(array_map(fn($b) => ['id' => (int)$b['id'], 'ar' => $b['name_ar'], 'en' => $b['name_en'], 'active' => (int)$b['active']], $banksAll));
$h = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="<?= $lang ?>" dir="<?= $dir ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
<meta name="theme-color" content="#020617">
<title><?= $h($T['title']) ?> · First 1 Car</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800;900&family=Inter:wght@400;600;700;800;900&display=swap" rel="stylesheet">
<style>
*,*::before,*::after{margin:0;padding:0;box-sizing:border-box}
:root{
  --bg:#020617;--card:rgba(15,23,42,.82);--card2:rgba(2,6,23,.6);--line:rgba(255,255,255,.08);
  --green:#22c55e;--green2:#4ade80;--violet:#9333ea;--violet2:#c084fc;--blue:#2563eb;--red:#ef4444;
  --gold:#f5c542;--gold2:#fde68a;--gold3:#b7791f;--text:#f1f5f9;--muted:#94a3b8;--muted2:#64748b;
}
html[lang=ar] body{font-family:'Cairo',sans-serif} html[lang=en] body{font-family:'Inter','Cairo',sans-serif}
body{background:var(--bg);color:var(--text);min-height:100vh;padding-bottom:110px;overflow-x:hidden}
/* ambient */
.amb{position:fixed;inset:0;z-index:-1;pointer-events:none;overflow:hidden}
.amb i{position:absolute;border-radius:50%;filter:blur(90px);opacity:.35;animation:drift 22s ease-in-out infinite alternate}
.amb i:nth-child(1){width:520px;height:520px;background:#14532d;top:-160px;inset-inline-start:-120px}
.amb i:nth-child(2){width:460px;height:460px;background:#4c1d95;top:30%;inset-inline-end:-160px;animation-delay:-7s}
.amb i:nth-child(3){width:380px;height:380px;background:#78350f;bottom:-140px;inset-inline-start:30%;opacity:.22;animation-delay:-13s}
.amb::after{content:'';position:absolute;inset:0;background-image:linear-gradient(rgba(255,255,255,.025) 1px,transparent 1px),linear-gradient(90deg,rgba(255,255,255,.025) 1px,transparent 1px);background-size:44px 44px;mask-image:radial-gradient(ellipse at 50% 0%,#000 30%,transparent 75%)}
@keyframes drift{to{transform:translate(60px,40px) scale(1.12)}}
.wrap{max-width:1180px;margin:auto;padding:16px}

/* header */
.hdr{display:flex;justify-content:space-between;align-items:center;gap:14px;flex-wrap:wrap;background:var(--card);border:1px solid var(--line);border-radius:24px;padding:20px 22px;backdrop-filter:blur(16px);box-shadow:0 10px 40px rgba(0,0,0,.45);margin-bottom:16px;position:relative;overflow:hidden}
.hdr::before{content:'';position:absolute;inset:0;background:linear-gradient(110deg,transparent 30%,rgba(245,197,66,.07) 50%,transparent 70%);background-size:250% 100%;animation:sheen 7s linear infinite}
@keyframes sheen{from{background-position:120% 0}to{background-position:-120% 0}}
.h-title{display:flex;align-items:center;gap:14px;position:relative}
.h-logo{width:58px;height:58px;border-radius:18px;display:grid;place-items:center;font-size:30px;background:linear-gradient(135deg,rgba(245,197,66,.25),rgba(147,51,234,.25));border:1px solid rgba(245,197,66,.4);box-shadow:0 0 30px rgba(245,197,66,.2) inset}
.h-t{font-size:28px;font-weight:900;background:linear-gradient(90deg,var(--gold2),var(--gold),var(--violet2));-webkit-background-clip:text;background-clip:text;-webkit-text-fill-color:transparent}
.h-s{font-size:13px;color:var(--muted);margin-top:2px}
.h-nav{display:flex;gap:8px;flex-wrap:wrap;position:relative}
.hb{text-decoration:none;color:#fff;font-weight:800;font-size:13px;padding:9px 14px;border-radius:12px;border:1px solid var(--line);background:rgba(255,255,255,.04);display:inline-flex;gap:6px;align-items:center;cursor:pointer;font-family:inherit;transition:transform .15s,border-color .2s}
.hb:hover{transform:translateY(-2px);border-color:rgba(147,51,234,.5)}
.hb.lang{color:var(--muted)} .hb.gold{background:linear-gradient(90deg,rgba(245,197,66,.2),rgba(183,121,31,.2));border-color:rgba(245,197,66,.45);color:var(--gold2)}

/* stats */
.stats{display:grid;grid-template-columns:repeat(5,1fr);gap:12px;margin-bottom:16px}
.stat{background:var(--card);border:1px solid var(--line);border-radius:18px;padding:14px 16px;backdrop-filter:blur(12px);position:relative;overflow:hidden}
.stat::after{content:'';position:absolute;inset-inline-start:0;top:0;bottom:0;width:3px;background:var(--c,var(--green))}
.stat .sl{font-size:12px;color:var(--muted);font-weight:700}
.stat .sv{font-size:20px;font-weight:900;margin-top:4px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.stat.g{--c:var(--gold)} .stat.v{--c:var(--violet)} .stat.r{--c:#f97316}

/* panels */
.panel{background:var(--card);border:1px solid var(--line);border-radius:24px;padding:20px;backdrop-filter:blur(16px);box-shadow:0 10px 40px rgba(0,0,0,.4);margin-bottom:18px}
.p-head{display:flex;align-items:center;gap:12px;margin-bottom:16px;flex-wrap:wrap}
.p-head h2{font-size:20px;font-weight:900}
.p-head p{font-size:12.5px;color:var(--muted);width:100%}
.p-ic{width:40px;height:40px;border-radius:12px;display:grid;place-items:center;background:linear-gradient(135deg,var(--green),#15803d);font-size:20px;box-shadow:0 6px 20px rgba(34,197,94,.35)}

/* wizard */
.wiz{position:relative}
.step{display:none;grid-template-columns:44px 1fr;gap:14px;align-items:start;margin-bottom:12px}
.step.show{display:grid;animation:stepIn .45s ease both}
.step.show:last-child{margin-bottom:0}
@keyframes stepIn{from{opacity:0;transform:translateY(14px)}to{opacity:1;transform:none}}
.s-num{width:44px;height:44px;border-radius:50%;display:grid;place-items:center;font-weight:900;font-size:17px;background:#0b1222;border:2px solid rgba(255,255,255,.12);color:var(--muted);position:relative;transition:all .3s}
.step.ok .s-num{background:linear-gradient(135deg,var(--green),#15803d);border-color:var(--green2);color:#04210f;box-shadow:0 0 0 5px rgba(34,197,94,.15),0 0 22px rgba(34,197,94,.45)}
.step.ok .s-num::after{content:'✓'}
.step.ok .s-num span{display:none}
.step:not(:last-child) .s-num::before{content:'';position:absolute;top:46px;inset-inline-start:50%;width:2px;height:calc(100% + 0px);min-height:40px;background:linear-gradient(var(--line),transparent)}
.step.ok:not(:last-child) .s-num::before{background:linear-gradient(var(--green),transparent)}
.s-body{background:var(--card2);border:1px solid var(--line);border-radius:18px;padding:14px 16px;transition:border-color .3s,box-shadow .3s}
.step.ok .s-body{border-color:rgba(34,197,94,.3)}
.step.cur .s-body{border-color:rgba(147,51,234,.55);box-shadow:0 0 0 4px rgba(147,51,234,.12)}
.s-lbl{font-weight:900;font-size:14.5px;margin-bottom:8px;display:flex;gap:8px;align-items:center;flex-wrap:wrap}
.s-lbl small{font-weight:600;color:var(--muted);font-size:12px}
.inp{width:100%;height:52px;border-radius:14px;background:#060c1c;border:1px solid rgba(255,255,255,.12);color:var(--text);padding:0 16px;font-size:16px;font-family:inherit;font-weight:700;outline:none;transition:border-color .2s,box-shadow .2s}
.inp:focus{border-color:var(--violet);box-shadow:0 0 0 4px rgba(147,51,234,.18)}
.inp.mono{font-family:ui-monospace,Consolas,monospace;letter-spacing:1.5px;text-transform:uppercase;direction:ltr;text-align:left}
.inp.money{font-size:24px;font-weight:900;height:62px;direction:ltr;text-align:center;letter-spacing:.5px}
textarea.inp{height:auto;min-height:70px;padding:12px 16px;font-size:14px;resize:vertical}
.hintline{font-size:12px;color:var(--muted);margin-top:6px;min-height:16px}

/* car card (lookup) */
.car-res{margin-top:12px;display:grid;gap:10px}
.car-pick{display:flex;flex-direction:column;gap:6px;align-items:flex-start;min-width:0;padding:10px 12px;border-radius:14px;border:1px solid var(--line);background:rgba(255,255,255,.03);cursor:pointer;text-align:start;color:var(--text);font-family:inherit;font-weight:700;width:100%}
.car-pick:hover{border-color:var(--violet)}
.car-pick .cp-meta{display:flex;flex-wrap:wrap;align-items:center;gap:8px;font-size:12.5px;color:var(--muted)}
.car-pick .cp-ch{font-family:ui-monospace,Consolas,monospace;letter-spacing:.5px;color:var(--text);word-break:break-all}
.carc{display:grid;grid-template-columns:170px 1fr;gap:16px;border-radius:20px;padding:14px;background:linear-gradient(135deg,rgba(34,197,94,.08),rgba(147,51,234,.08));border:1px solid rgba(34,197,94,.3);animation:pop .5s cubic-bezier(.2,1.4,.4,1);position:relative;overflow:hidden}
.carc.sold{border-color:rgba(239,68,68,.35);background:linear-gradient(135deg,rgba(239,68,68,.07),rgba(147,51,234,.08))}
@keyframes pop{from{transform:scale(.92);opacity:0}to{transform:none;opacity:1}}
.carc-img{border-radius:14px;background:#0b1222 center/cover no-repeat;min-height:120px;display:grid;place-items:center;font-size:54px;border:1px solid var(--line)}
.carc-t{font-size:19px;font-weight:900}
.carc-g{display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:6px 14px;margin-top:8px}
.carc-g div{font-size:12.5px;color:var(--muted)} .carc-g b{color:var(--text);font-weight:800}
.ribbon{position:absolute;top:14px;inset-inline-end:-38px;transform:rotate(45deg);background:linear-gradient(90deg,#dc2626,#ef4444);color:#fff;font-weight:900;font-size:12px;padding:4px 44px;box-shadow:0 4px 14px rgba(239,68,68,.5)}
[dir=rtl] .ribbon{transform:rotate(-45deg)}
.carc-meta{display:flex;gap:8px;flex-wrap:wrap;margin-top:10px}
.mchip{font-size:12px;font-weight:700;padding:5px 10px;border-radius:20px;background:rgba(255,255,255,.05);border:1px solid var(--line)}
.mchip b{color:var(--gold2)}
.salebox{margin-top:10px;padding:10px 12px;border-radius:12px;background:rgba(239,68,68,.08);border:1px dashed rgba(239,68,68,.35);font-size:12.5px;display:flex;gap:10px;flex-wrap:wrap;align-items:center}
.salebox button{font-family:inherit;font-weight:800;font-size:12px;border-radius:10px;padding:6px 12px;border:1px solid rgba(34,197,94,.4);background:rgba(34,197,94,.12);color:var(--green2);cursor:pointer}
.warnbox{margin-top:10px;padding:10px 12px;border-radius:12px;background:rgba(245,158,11,.1);border:1px solid rgba(245,158,11,.4);color:#fbbf24;font-size:12.5px;font-weight:700}
.car-st{font-size:11px;font-weight:900;padding:2px 9px;border-radius:20px;border:1px solid;font-family:'Cairo',sans-serif;letter-spacing:0;text-transform:none}
.st-av{color:var(--green2);border-color:rgba(34,197,94,.4);background:rgba(34,197,94,.1)}
.st-sold{color:#fca5a5;border-color:rgba(239,68,68,.45);background:rgba(239,68,68,.12)}
.st-rs{color:var(--gold2);border-color:rgba(245,197,66,.45);background:rgba(245,197,66,.1)}
.st-am{color:#c4b5fd;border-color:rgba(147,51,234,.45);background:rgba(147,51,234,.12)}
.st-tr,.st-other{color:#93c5fd;border-color:rgba(37,99,235,.45);background:rgba(37,99,235,.12)}

/* banks */
.bank-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(170px,1fr));gap:8px;margin-top:10px;max-height:260px;overflow:auto;padding:2px}
.bk{font-family:inherit;font-weight:800;font-size:13px;color:var(--text);background:rgba(255,255,255,.03);border:1px solid var(--line);border-radius:12px;padding:11px 12px;cursor:pointer;text-align:start;display:flex;gap:8px;align-items:center;transition:all .15s}
.bk:hover{border-color:rgba(147,51,234,.5);transform:translateY(-1px)}
.bk.on{background:linear-gradient(135deg,rgba(34,197,94,.2),rgba(34,197,94,.06));border-color:var(--green);box-shadow:0 0 18px rgba(34,197,94,.25)}

/* money */
.money-out{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-top:10px}
.mo{border-radius:14px;padding:10px 14px;background:rgba(255,255,255,.03);border:1px solid var(--line);text-align:center}
.mo .ml{font-size:11px;color:var(--muted);font-weight:800;letter-spacing:.5px}
.mo .mv{font-size:20px;font-weight:900;margin-top:2px;direction:ltr}
.mo.egp .mv{color:var(--green2)} .mo.jn .mv{color:var(--gold2);direction:rtl}
.words{margin-top:8px;font-size:12.5px;color:var(--muted);text-align:center;line-height:1.7}

/* rate */
.rate-row{display:flex;gap:10px;align-items:center;flex-wrap:wrap}
.rate-sel{height:52px;min-width:150px;border-radius:14px;background:#060c1c;border:1px solid rgba(255,255,255,.12);color:var(--text);padding:0 14px;font-size:18px;font-weight:900;font-family:inherit;direction:ltr;outline:none}
.rate-sel:focus{border-color:var(--violet)}
.rate-range{flex:1;min-width:180px;accent-color:var(--violet);height:6px}
.qr{display:flex;gap:6px;flex-wrap:wrap;margin-top:10px}
.qr button{font-family:inherit;font-weight:800;font-size:12.5px;border-radius:10px;padding:6px 11px;border:1px solid var(--line);background:rgba(255,255,255,.04);color:var(--muted);cursor:pointer;direction:ltr}
.qr button.on,.qr button:hover{color:#fff;border-color:var(--violet);background:rgba(147,51,234,.2)}

/* commission */
.comm-box{display:flex;gap:14px;align-items:center;flex-wrap:wrap}
.comm-big{flex:1;min-width:220px;border-radius:18px;padding:12px 16px;background:linear-gradient(135deg,rgba(34,197,94,.14),rgba(147,51,234,.12));border:1px solid rgba(34,197,94,.35)}
.comm-big .inp{background:transparent;border:none;box-shadow:none;height:auto;font-size:30px;font-weight:900;color:var(--green2);padding:0;text-align:start;direction:ltr}
.comm-big .cl{font-size:12px;color:var(--muted);font-weight:800;display:flex;gap:8px;align-items:center}
.mflag{font-size:11px;font-weight:900;padding:2px 9px;border-radius:20px;background:rgba(245,158,11,.15);color:#fbbf24;border:1px solid rgba(245,158,11,.4)}
.mflag.auto{background:rgba(34,197,94,.1);color:var(--green2);border-color:rgba(34,197,94,.35)}
.btn-ghost{font-family:inherit;font-weight:800;font-size:12.5px;border-radius:12px;padding:9px 14px;border:1px solid var(--line);background:rgba(255,255,255,.04);color:var(--muted);cursor:pointer}
.btn-ghost:hover{color:#fff;border-color:var(--violet)}

/* the gold seal */
.gold-seal{display:flex;align-items:center;gap:16px;padding:16px 18px;border-radius:20px;position:relative;overflow:hidden;
  background:radial-gradient(circle at 20% 0%,rgba(253,230,138,.35),transparent 55%),linear-gradient(135deg,#3b2a06,#1c1403 60%,#3b2a06);
  border:1px solid rgba(245,197,66,.6);box-shadow:0 0 0 1px rgba(245,197,66,.15) inset,0 12px 40px rgba(245,197,66,.22)}
.gold-seal::after{content:'';position:absolute;inset:0;background:linear-gradient(115deg,transparent 35%,rgba(255,240,180,.35) 50%,transparent 65%);background-size:250% 100%;animation:sheen 3.5s linear infinite}
.gs-medal{width:64px;height:64px;border-radius:50%;display:grid;place-items:center;font-size:30px;flex-shrink:0;
  background:conic-gradient(from 0deg,#fde68a,#b7791f,#fde68a,#f5c542,#b7791f,#fde68a);box-shadow:0 0 24px rgba(245,197,66,.6);animation:spin 12s linear infinite;position:relative}
.gs-medal span{animation:spin 12s linear infinite reverse;display:block}
@keyframes spin{to{transform:rotate(360deg)}}
.gs-l{font-size:12px;font-weight:900;letter-spacing:1px;color:var(--gold2);text-transform:uppercase}
.gs-d{font-size:30px;font-weight:900;direction:ltr;background:linear-gradient(90deg,#fff7d1,#f5c542,#fde68a);-webkit-background-clip:text;background-clip:text;-webkit-text-fill-color:transparent;text-shadow:0 0 30px rgba(245,197,66,.3)}
.gs-s{font-size:12px;color:#d6b45c}
.save-row{display:flex;gap:10px;align-items:center;margin-top:12px;flex-wrap:wrap}
.btn-save{font-family:inherit;font-weight:900;font-size:16px;border:none;border-radius:16px;padding:15px 30px;cursor:pointer;color:#04210f;
  background:linear-gradient(90deg,#4ade80,#22c55e,#16a34a);box-shadow:0 10px 30px rgba(34,197,94,.4);transition:transform .15s,filter .15s}
.btn-save:hover{transform:translateY(-2px);filter:brightness(1.08)} .btn-save:disabled{opacity:.6;cursor:wait;transform:none}

/* deals */
.tools{display:flex;gap:10px;flex-wrap:wrap;align-items:center;margin-bottom:14px}
.tools .inp{height:46px;font-size:14px;flex:1;min-width:220px}
.tools select{height:46px;border-radius:14px;background:#060c1c;border:1px solid rgba(255,255,255,.12);color:var(--text);padding:0 12px;font-family:inherit;font-weight:700}
.fchips{display:flex;gap:6px;flex-wrap:wrap}
.fchip{font-family:inherit;font-weight:800;font-size:12.5px;border-radius:20px;padding:8px 13px;border:1px solid var(--line);background:rgba(255,255,255,.04);color:var(--muted);cursor:pointer}
.fchip.on{color:#fff;border-color:var(--violet);background:rgba(147,51,234,.22)}
.deals{display:grid;grid-template-columns:repeat(auto-fill,minmax(360px,1fr));gap:14px}
.deal{position:relative;border-radius:22px;padding:16px;background:linear-gradient(160deg,rgba(15,23,42,.95),rgba(2,6,23,.9));border:1px solid var(--line);box-shadow:0 10px 30px rgba(0,0,0,.35);overflow:hidden;transition:transform .2s,border-color .3s,box-shadow .3s;animation:pop .45s ease}
.deal:hover{transform:translateY(-3px);border-color:rgba(147,51,234,.4)}
.deal.all-in{border-color:rgba(34,197,94,.45);box-shadow:0 0 0 1px rgba(34,197,94,.15),0 14px 40px rgba(34,197,94,.15)}
.deal-glow{position:absolute;width:220px;height:220px;border-radius:50%;background:radial-gradient(circle,rgba(147,51,234,.22),transparent 70%);top:-110px;inset-inline-end:-80px;pointer-events:none}
.deal.all-in .deal-glow{background:radial-gradient(circle,rgba(34,197,94,.25),transparent 70%)}
.deal.leaving{animation:leave .6s ease forwards}
@keyframes leave{to{transform:translateY(-20px) scale(.9);opacity:0;filter:blur(4px)}}
.deal-head{display:flex;justify-content:space-between;gap:10px;position:relative}
.dc-name{font-size:17px;font-weight:900}
.dc-sub{font-size:12px;color:var(--muted);margin-top:2px}
.dc-ch{font-size:12px;color:var(--muted);margin-top:4px;font-family:ui-monospace,Consolas,monospace;display:flex;gap:8px;align-items:center;flex-wrap:wrap}
.deal-no{font-weight:900;color:var(--muted2);font-size:13px}
.deal-who{display:flex;gap:8px;flex-wrap:wrap;margin-top:10px}
.deal-who span{font-size:13px;font-weight:800;padding:6px 11px;border-radius:12px;background:rgba(255,255,255,.04);border:1px solid var(--line)}
.who-b{color:#93c5fd}
.deal-nums{display:grid;grid-template-columns:1fr .7fr 1.2fr;gap:8px;margin-top:12px}
.num{border-radius:14px;padding:9px 10px;background:rgba(255,255,255,.03);border:1px solid var(--line)}
.num .n-l{display:block;font-size:11px;color:var(--muted);font-weight:800}
.num .n-l em{font-style:normal;color:#fbbf24}
.num .n-v{display:block;font-size:15px;font-weight:900;margin-top:2px;white-space:nowrap}
.num.big{background:linear-gradient(135deg,rgba(34,197,94,.12),rgba(34,197,94,.03));border-color:rgba(34,197,94,.3)}
.num.big .n-v{color:var(--green2);font-size:16px}
.seal-row{margin-top:10px}
.seal{display:inline-flex;align-items:center;gap:10px;padding:8px 14px;border-radius:14px;position:relative;overflow:hidden;
  background:linear-gradient(135deg,#3b2a06,#1c1403);border:1px solid rgba(245,197,66,.55);box-shadow:0 6px 18px rgba(245,197,66,.15)}
.seal::after{content:'';position:absolute;inset:0;background:linear-gradient(115deg,transparent 35%,rgba(255,240,180,.25) 50%,transparent 65%);background-size:250% 100%;animation:sheen 4.5s linear infinite;pointer-events:none}
.seal-ic{font-size:20px}
.seal-l{display:block;font-size:10.5px;font-weight:900;color:var(--gold2);letter-spacing:.5px}
.seal-d{display:block;font-size:16px;font-weight:900;color:var(--gold)}
.seal-edit{background:none;border:none;cursor:pointer;font-size:14px;position:relative;z-index:1}
.deal-chips{display:flex;flex-direction:column;gap:5px;margin-top:10px}
.chip{font-size:11.5px;color:var(--muted)} .chip b{color:var(--text)}
.deal-note{margin-top:8px;font-size:12px;color:#cbd5e1;background:rgba(255,255,255,.03);border-radius:10px;padding:7px 10px}
.ticks{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-top:12px}
.tick{display:flex;gap:10px;align-items:center;text-align:start;font-family:inherit;color:var(--text);cursor:pointer;border-radius:16px;padding:11px 12px;
  background:rgba(255,255,255,.03);border:1.5px dashed rgba(255,255,255,.16);transition:all .25s}
.tick:hover:not([disabled]){border-color:var(--green)}
.tick[disabled]{cursor:default;opacity:.85}
.tk-box{width:34px;height:34px;border-radius:10px;flex-shrink:0;display:grid;place-items:center;border:2px solid rgba(255,255,255,.25);background:#060c1c;transition:all .3s}
.tk-box svg{width:22px;height:22px;fill:none;stroke:#04210f;stroke-width:3;stroke-linecap:round;stroke-linejoin:round;stroke-dasharray:24;stroke-dashoffset:24;transition:stroke-dashoffset .4s ease .1s}
.tick.on{border-style:solid;border-color:rgba(34,197,94,.6);background:linear-gradient(135deg,rgba(34,197,94,.18),rgba(34,197,94,.04))}
.tick.on .tk-box{background:var(--green);border-color:var(--green2);box-shadow:0 0 16px rgba(34,197,94,.6)}
.tick.on .tk-box svg{stroke-dashoffset:0}
.tk-txt{display:flex;flex-direction:column;min-width:0}
.tk-l{font-size:11.5px;font-weight:800;color:var(--muted)}
.tk-a{font-size:15px;font-weight:900}
.tick.on .tk-a{color:var(--green2)}
.tk-s{font-size:10.5px;color:var(--muted);margin-top:1px}
.tick.busy{opacity:.6;pointer-events:none}
.deal-acts{display:flex;gap:8px;flex-wrap:wrap;margin-top:12px;padding-top:12px;border-top:1px solid var(--line)}
.da{font-family:inherit;font-weight:800;font-size:12.5px;border-radius:12px;padding:8px 13px;border:1px solid var(--line);background:rgba(255,255,255,.04);color:var(--text);cursor:pointer;transition:all .15s}
.da:hover{border-color:var(--violet)}
.da.del{color:#fca5a5} .da.del:hover{border-color:var(--red)}
.da.done{margin-inline-start:auto;color:#04210f;border:none;background:linear-gradient(90deg,var(--gold2),var(--gold));box-shadow:0 6px 18px rgba(245,197,66,.3)}
.empty{text-align:center;color:var(--muted);padding:36px 10px;font-weight:700}

/* modal */
.mdl{position:fixed;inset:0;z-index:200;background:rgba(2,6,23,.75);backdrop-filter:blur(6px);display:none;align-items:center;justify-content:center;padding:16px}
.mdl.open{display:flex}
.mdl-box{width:100%;max-width:560px;max-height:90vh;overflow:auto;background:#0b1222;border:1px solid rgba(147,51,234,.4);border-radius:22px;padding:20px;box-shadow:0 30px 80px rgba(0,0,0,.6);animation:pop .35s ease}
.mdl-box h3{font-size:18px;font-weight:900;margin-bottom:12px;display:flex;justify-content:space-between;align-items:center;gap:10px}
.mdl-x{background:none;border:none;color:var(--muted);font-size:22px;cursor:pointer}
.fld{margin-bottom:12px} .fld label{display:block;font-size:12.5px;font-weight:800;color:var(--muted);margin-bottom:5px}
.fld select.inp{font-size:15px}
.hist-row{padding:10px 0;border-bottom:1px solid var(--line);font-size:13px}
.hist-row .hw{font-weight:900} .hist-row .hm{font-size:11.5px;color:var(--muted);margin-top:2px}
.hist-row .hv{font-size:12.5px;margin-top:3px;color:#cbd5e1}
.bank-row{display:flex;gap:8px;align-items:center;padding:8px 0;border-bottom:1px solid var(--line);flex-wrap:wrap}
.bank-row input{flex:1;min-width:120px;height:38px;border-radius:10px;background:#060c1c;border:1px solid rgba(255,255,255,.12);color:var(--text);padding:0 10px;font-family:inherit;font-weight:700}
.bank-row.off input{opacity:.5}
.bank-row button{height:38px;font-family:inherit;font-weight:800;font-size:12px;border-radius:10px;padding:0 11px;border:1px solid var(--line);background:rgba(255,255,255,.05);color:var(--text);cursor:pointer}

/* toast */
.toast{position:fixed;bottom:96px;left:50%;transform:translateX(-50%) translateY(30px);opacity:0;z-index:300;background:#0b1222;border:1px solid rgba(34,197,94,.5);color:var(--green2);font-weight:900;padding:13px 22px;border-radius:16px;box-shadow:0 14px 40px rgba(0,0,0,.6);transition:all .35s;pointer-events:none;max-width:92vw;text-align:center}
.toast.show{opacity:1;transform:translateX(-50%) translateY(0)}
.toast.err{border-color:rgba(239,68,68,.6);color:#fca5a5}
.confetti{position:fixed;width:9px;height:14px;top:-20px;z-index:400;pointer-events:none;border-radius:2px;animation:fall 1.8s linear forwards}
@keyframes fall{to{transform:translateY(105vh) rotate(720deg);opacity:.2}}

@media(max-width:980px){.stats{grid-template-columns:repeat(2,1fr)}.stats .stat:first-child{grid-column:span 2}}
@media(max-width:620px){
  .wrap{padding:12px}.hdr{padding:16px}.h-t{font-size:23px}.panel{padding:14px;border-radius:20px}
  .carc{grid-template-columns:1fr}.carc-img{min-height:150px}
  .deals{grid-template-columns:1fr}.deal-nums{grid-template-columns:1fr 1fr}.deal-nums .num.big{grid-column:span 2}
  .ticks{grid-template-columns:1fr}.money-out{grid-template-columns:1fr}
  .step{grid-template-columns:34px 1fr;gap:10px}.s-num{width:34px;height:34px;font-size:14px}
  .gs-d{font-size:24px}.gs-medal{width:52px;height:52px;font-size:24px}
}
@media (prefers-reduced-motion:reduce){*{animation:none!important;transition:none!important}}
</style>
</head>
<body>
<div class="amb"><i></i><i></i><i></i></div>
<div class="wrap">

<header class="hdr">
    <div class="h-title">
        <div class="h-logo">💳</div>
        <div><div class="h-t"><?= $h($T['title']) ?></div><div class="h-s"><?= $h($T['subtitle']) ?></div></div>
    </div>
    <nav class="h-nav">
        <a class="hb" href="dashboard.php?lang=<?= $lang ?>">🏠 <?= $h($T['dashboard']) ?></a>
        <?php if (can('page.sold_inventory')): ?><a class="hb" href="sold_inventory.php?lang=<?= $lang ?>&fin=1#finDone">🧾 <?= $h($T['sold']) ?><?= $doneCount ? ' · ' . $doneCount : '' ?></a><?php endif; ?>
        <?php if (can('page.installments')): ?><a class="hb" href="installments.php?lang=<?= $lang ?>">🏦 <?= $h($T['installments']) ?></a><?php endif; ?>
        <?php if ($canBanks): ?><button type="button" class="hb gold" id="openBanks"><?= $h($T['banks']) ?></button><?php endif; ?>
        <?php if (($_SESSION['role'] ?? '') === 'admin'): ?><a class="hb" href="permissions_admin.php?lang=<?= $lang ?>">🔐 <?= $h($T['perms']) ?></a><?php endif; ?>
        <a class="hb lang" href="?lang=<?= $lang === 'ar' ? 'en' : 'ar' ?>"><?= $lang === 'ar' ? '🇺🇸 EN' : '🇪🇬 ع' ?></a>
    </nav>
</header>

<?php if (!$tblOk): ?>
<div class="panel" style="border-color:rgba(239,68,68,.5);color:#fca5a5;font-weight:800">⚠️ <?= $lang === 'ar' ? 'تعذر إنشاء جداول التمويلات في قاعدة البيانات — راجع سجل الأخطاء على الاستضافة' : 'Could not create the financing tables in the database — check the hosting error log' ?></div>
<?php endif; ?>

<section class="stats">
    <div class="stat v"><div class="sl">📂 <?= $h($T['st_open']) ?></div><div class="sv" id="stN"><?= (int)$st['n'] ?></div></div>
    <div class="stat"><div class="sl">💰 <?= $h($T['st_loans']) ?></div><div class="sv"><?= $h(fin_money($st['loans'], $lang)) ?></div></div>
    <div class="stat g"><div class="sl">💵 <?= $h($T['st_comm']) ?></div><div class="sv"><?= $h(fin_money($st['comm'], $lang)) ?></div></div>
    <div class="stat"><div class="sl">✅ <?= $h($T['st_got']) ?></div><div class="sv"><?= $h(fin_money($st['got'], $lang)) ?></div></div>
    <div class="stat r"><div class="sl">⏳ <?= $h($T['st_wait']) ?></div><div class="sv"><?= $h(fin_money($st['wait'], $lang)) ?></div></div>
</section>

<?php if ($canCreate && $tblOk): ?>
<!-- ══════════ NEW FINANCING — step by step ══════════ -->
<section class="panel" id="newPanel">
    <div class="p-head"><div class="p-ic">＋</div><h2><?= $h($T['new']) ?></h2><p><?= $h($T['new_sub']) ?></p></div>
    <div class="wiz" id="wiz">
        <div class="step show cur" data-step="1"><div class="s-num"><span>1</span></div><div class="s-body">
            <div class="s-lbl">🧑 <?= $h($T['s_customer']) ?></div>
            <input class="inp" id="wCustomer" maxlength="255" autocomplete="off" placeholder="<?= $h($T['s_customer_ph']) ?>">
        </div></div>

        <div class="step" data-step="2"><div class="s-num"><span>2</span></div><div class="s-body">
            <div class="s-lbl">🔢 <?= $h($T['s_chassis']) ?> <small><?= $h($T['s_chassis_ph']) ?></small></div>
            <input class="inp mono" id="wChassis" maxlength="40" autocomplete="off" spellcheck="false" placeholder="e.g. LJ8B2C1A5PB012345">
            <div class="hintline" id="wChHint"></div>
            <div class="car-res" id="wCarRes"></div>
        </div></div>

        <div class="step" data-step="3"><div class="s-num"><span>3</span></div><div class="s-body">
            <div class="s-lbl">🏦 <?= $h($T['s_bank']) ?></div>
            <input class="inp" id="wBankQ" autocomplete="off" placeholder="<?= $h($T['s_bank_ph']) ?>">
            <div class="bank-grid" id="wBanks"></div>
        </div></div>

        <div class="step" data-step="4"><div class="s-num"><span>4</span></div><div class="s-body">
            <div class="s-lbl">💰 <?= $h($T['s_loan']) ?></div>
            <input class="inp money" id="wLoan" inputmode="decimal" autocomplete="off" placeholder="0">
            <div class="money-out">
                <div class="mo egp"><div class="ml">EGP</div><div class="mv" id="wLoanEgp">EGP 0</div></div>
                <div class="mo jn"><div class="ml">جنيه مصري</div><div class="mv" id="wLoanJn">0 جنيه</div></div>
            </div>
            <div class="words" id="wLoanWords"></div>
        </div></div>

        <div class="step" data-step="5"><div class="s-num"><span>5</span></div><div class="s-body">
            <div class="s-lbl">📊 <?= $h($T['s_rate']) ?> <small>0.00% → 10.00%</small></div>
            <div class="rate-row">
                <select class="rate-sel" id="wRate"><option value=""><?= $h($T['s_rate_ph']) ?></option></select>
                <input type="range" class="rate-range" id="wRateR" min="0" max="200" step="1" value="0">
            </div>
            <div class="qr" id="wRateQ"></div>
        </div></div>

        <div class="step" data-step="6"><div class="s-num"><span>6</span></div><div class="s-body">
            <div class="s-lbl">💵 <?= $h($T['s_comm']) ?> <small><?= $h($T['comm_hint']) ?></small></div>
            <div class="comm-box">
                <div class="comm-big">
                    <div class="cl"><span id="wCommFormula">—</span> <span class="mflag auto" id="wCommFlag"><?= $h($T['auto']) ?></span></div>
                    <input class="inp" id="wComm" inputmode="decimal" autocomplete="off" value="0">
                    <div class="cl" id="wCommJn"></div>
                </div>
                <button type="button" class="btn-ghost" id="wRecalc" hidden><?= $h($T['recalc']) ?></button>
            </div>
        </div></div>

        <div class="step" data-step="7"><div class="s-num"><span>7</span></div><div class="s-body">
            <div class="gold-seal">
                <div class="gs-medal"><span>📜</span></div>
                <div><div class="gs-l">✦ <?= $h($T['license']) ?> ✦</div><div class="gs-d" id="wLic"><?= date('Y-m-d') ?></div><div class="gs-s"><?= $h($T['license_auto']) ?></div></div>
            </div>
            <div class="fld" style="margin-top:12px"><label>📝 <?= $h($T['notes']) ?></label><textarea class="inp" id="wNotes" maxlength="1000"></textarea></div>
            <div class="save-row"><button type="button" class="btn-save" id="wSave"><?= $h($T['save']) ?></button></div>
        </div></div>
    </div>
</section>
<?php endif; ?>

<!-- ══════════ OPEN DEALS ══════════ -->
<section class="panel">
    <div class="p-head"><div class="p-ic" style="background:linear-gradient(135deg,var(--violet),#6d28d9);box-shadow:0 6px 20px rgba(147,51,234,.35)">📂</div><h2><?= $h($T['st_open']) ?> <span id="dealCount" style="color:var(--muted);font-size:15px">(<?= count($deals) ?>)</span></h2></div>
    <div class="tools">
        <input class="inp" id="fQ" type="search" placeholder="<?= $h($T['search']) ?>" autocomplete="off">
        <select id="fBank"><option value=""><?= $h($T['all_banks']) ?></option></select>
        <div class="fchips" id="fState">
            <button type="button" class="fchip on" data-f="all"><?= $h($T['f_all']) ?></button>
            <button type="button" class="fchip" data-f="loan">⏳ <?= $h($T['f_loan']) ?></button>
            <button type="button" class="fchip" data-f="comm">⏳ <?= $h($T['f_comm']) ?></button>
            <button type="button" class="fchip" data-f="both">✅ <?= $h($T['f_both']) ?></button>
        </div>
    </div>
    <div class="deals" id="deals">
        <?php foreach ($deals as $d) echo fin_card_html($d, $lang, $P); ?>
    </div>
    <div class="empty" id="dealsEmpty" <?= $deals ? 'hidden' : '' ?>><?= $h($T['empty']) ?></div>
    <div class="empty" id="dealsNoMatch" hidden><?= $h($T['empty_f']) ?></div>
</section>

</div>

<!-- edit modal -->
<div class="mdl" id="mEdit"><div class="mdl-box">
    <h3><span>✏️ <?= $h($T['edit_title']) ?> <small id="eCar" style="color:var(--muted);font-size:12px"></small></span><button class="mdl-x" data-close>×</button></h3>
    <div class="fld"><label>🧑 <?= $h($T['s_customer']) ?></label><input class="inp" id="eCustomer" maxlength="255"></div>
    <div class="fld"><label>🏦 <?= $h($T['s_bank']) ?></label><select class="inp" id="eBank"></select></div>
    <div class="fld"><label>💰 <?= $h($T['s_loan']) ?></label><input class="inp money" id="eLoan" inputmode="decimal" style="height:52px;font-size:20px"><div class="words" id="eLoanFmt"></div></div>
    <div class="fld"><label>📊 <?= $h($T['s_rate']) ?></label><select class="rate-sel" id="eRate" style="width:100%"></select></div>
    <div class="fld"><label>💵 <?= $h($T['s_comm']) ?> <span class="mflag auto" id="eFlag"><?= $h($T['auto']) ?></span> <button type="button" class="btn-ghost" id="eRecalc" hidden style="padding:4px 10px"><?= $h($T['recalc']) ?></button></label>
        <input class="inp money" id="eComm" inputmode="decimal" style="height:52px;font-size:20px;color:var(--green2)"></div>
    <div class="fld"><label>📝 <?= $h($T['notes']) ?></label><textarea class="inp" id="eNotes" maxlength="1000"></textarea></div>
    <div class="save-row"><button type="button" class="btn-save" id="eSave">💾 <?= $h($T['bank_save']) ?></button><button type="button" class="btn-ghost" data-close><?= $h($T['cancel']) ?></button></div>
</div></div>

<!-- history modal -->
<div class="mdl" id="mHist"><div class="mdl-box">
    <h3><span>🕓 <?= $h($T['hist_title']) ?></span><button class="mdl-x" data-close>×</button></h3>
    <div id="hList"></div>
</div></div>

<!-- license date modal -->
<div class="mdl" id="mLic"><div class="mdl-box" style="max-width:400px">
    <h3><span>📜 <?= $h($T['license']) ?></span><button class="mdl-x" data-close>×</button></h3>
    <input type="date" class="inp" id="lDate" style="direction:ltr">
    <div class="save-row"><button type="button" class="btn-save" id="lSave">💾 <?= $h($T['bank_save']) ?></button><button type="button" class="btn-ghost" data-close><?= $h($T['cancel']) ?></button></div>
</div></div>

<?php if ($canBanks): ?>
<!-- banks modal -->
<div class="mdl" id="mBanks"><div class="mdl-box">
    <h3><span><?= $h($T['banks']) ?></span><button class="mdl-x" data-close>×</button></h3>
    <div class="hintline" style="margin-bottom:10px"><?= $h($T['bank_note']) ?></div>
    <div class="bank-row" style="border-bottom:2px solid rgba(34,197,94,.3)">
        <input id="nbAr" placeholder="<?= $h($T['bank_ar']) ?>" maxlength="150">
        <input id="nbEn" placeholder="<?= $h($T['bank_en']) ?>" maxlength="150" dir="ltr">
        <button type="button" id="nbAdd" style="background:rgba(34,197,94,.2);border-color:rgba(34,197,94,.5)">＋ <?= $h($T['bank_add']) ?></button>
    </div>
    <div id="bList"></div>
</div></div>
<?php endif; ?>

<div class="toast" id="toast"></div>

<script>
(function () {
'use strict';
var LANG = <?= json_encode($lang) ?>, AR = LANG === 'ar';
var CSRF = <?= json_encode($csrf) ?>;
var T = <?= json_encode($T, JSON_UNESCAPED_UNICODE) ?>;
var BANKS = <?= json_encode($bankJs, JSON_UNESCAPED_UNICODE) ?>;
var RATES = []; for (var i = 0; i <= 1000; i += 5) RATES.push(Math.floor(i / 100) + '.' + (i % 100 < 10 ? '0' : '') + (i % 100));   // 0.00, 0.05 … 10.00

/* ── helpers ── */
var $ = function (s, r) { return (r || document).querySelector(s); };
var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
function digits(s) { return String(s || '').replace(/[٠-٩]/g, function (d) { return '٠١٢٣٤٥٦٧٨٩'.indexOf(d); }).replace(/٫/g, '.').replace(/[٬,\s]/g, ''); }
function parseAmt(s) { s = digits(s); if (!/^\d{1,12}(\.\d{0,2})?$/.test(s)) return null; var n = parseFloat(s); return isFinite(n) ? n : null; }
function fmt(n) { n = Number(n) || 0; var d = Math.abs(n - Math.floor(n)) >= 0.005 ? 2 : 0; return n.toLocaleString('en-US', { minimumFractionDigits: d, maximumFractionDigits: d }); }
function egp(n) { return 'EGP ' + fmt(n); }
function jn(n) { return fmt(n) + ' جنيه'; }
function money(n) { return AR ? fmt(n) + ' ج.م' : 'EGP ' + fmt(n); }
function calc(loan, rate) {   // piasters, like the server
    var lp = Math.round(loan * 100), rc = Math.round(parseFloat(rate) * 100);
    return Math.floor((lp * rc + 5000) / 10000) / 100;
}
function bankName(b) { return (!AR && b.en) ? b.en : b.ar; }
function toast(msg, err) {
    var t = $('#toast'); t.textContent = msg; t.className = 'toast show' + (err ? ' err' : '');
    clearTimeout(toast.t); toast.t = setTimeout(function () { t.className = 'toast' + (err ? ' err' : ''); }, 3200);
}
function confetti() {
    var c = ['#22c55e', '#f5c542', '#9333ea', '#fde68a', '#4ade80', '#c084fc'];
    for (var i = 0; i < 70; i++) {
        var e = document.createElement('i'); e.className = 'confetti';
        e.style.left = Math.random() * 100 + 'vw'; e.style.background = c[i % c.length];
        e.style.animationDelay = Math.random() * .5 + 's'; e.style.animationDuration = 1.4 + Math.random() * 1.2 + 's';
        document.body.appendChild(e); setTimeout(function (x) { x.remove(); }.bind(null, e), 3000);
    }
}
function post(data) {
    var fd = new FormData(); fd.append('csrf_token', CSRF); fd.append('lang', LANG);
    Object.keys(data).forEach(function (k) { fd.append(k, data[k]); });
    return fetch('finance_action.php', { method: 'POST', body: fd, credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
        .then(function (r) { return r.json().catch(function () { return { ok: false, msg: T.err }; }).then(function (j) { j._status = r.status; return j; }); })
        .catch(function () { return { ok: false, msg: T.err }; });
}

/* Arabic amount in words («فقط … جنيه مصري لا غير») / English words */
function arWords(n) {
    n = Math.floor(n); if (!n) return 'صفر';
    var ones = ['', 'واحد', 'اثنان', 'ثلاثة', 'أربعة', 'خمسة', 'ستة', 'سبعة', 'ثمانية', 'تسعة', 'عشرة', 'أحد عشر', 'اثنا عشر', 'ثلاثة عشر', 'أربعة عشر', 'خمسة عشر', 'ستة عشر', 'سبعة عشر', 'ثمانية عشر', 'تسعة عشر'];
    var tens = ['', '', 'عشرون', 'ثلاثون', 'أربعون', 'خمسون', 'ستون', 'سبعون', 'ثمانون', 'تسعون'];
    var hund = ['', 'مائة', 'مائتان', 'ثلاثمائة', 'أربعمائة', 'خمسمائة', 'ستمائة', 'سبعمائة', 'ثمانمائة', 'تسعمائة'];
    function u1000(x) {
        var p = [], h = Math.floor(x / 100), r = x % 100;
        if (h) p.push(hund[h]);
        if (r) p.push(r < 20 ? ones[r] : (r % 10 ? ones[r % 10] + ' و' : '') + tens[Math.floor(r / 10)]);
        return p.join(' و');
    }
    var sc = [['', '', '', ''], ['ألف', 'ألفان', 'آلاف', 'ألفاً'], ['مليون', 'مليونان', 'ملايين', 'مليوناً'], ['مليار', 'ملياران', 'مليارات', 'ملياراً']];
    var parts = [], g = 0;
    while (n > 0 && g < 4) {
        var c = n % 1000;
        if (c) {
            var w;
            if (g === 0) w = u1000(c);
            else if (c === 1) w = sc[g][0];
            else if (c === 2) w = sc[g][1];
            else if (c % 100 >= 3 && c % 100 <= 10) w = u1000(c) + ' ' + sc[g][2];
            else if (c % 100 >= 11) w = u1000(c) + ' ' + sc[g][3];
            else w = u1000(c) + ' ' + sc[g][0];
            parts.unshift(w);
        }
        n = Math.floor(n / 1000); g++;
    }
    return parts.join(' و');
}
function enWords(n) {
    n = Math.floor(n); if (!n) return 'zero';
    var a = ['', 'one', 'two', 'three', 'four', 'five', 'six', 'seven', 'eight', 'nine', 'ten', 'eleven', 'twelve', 'thirteen', 'fourteen', 'fifteen', 'sixteen', 'seventeen', 'eighteen', 'nineteen'];
    var b = ['', '', 'twenty', 'thirty', 'forty', 'fifty', 'sixty', 'seventy', 'eighty', 'ninety'];
    function u(x) { var h = Math.floor(x / 100), r = x % 100, s = h ? a[h] + ' hundred' : ''; if (r) s += (s ? ' ' : '') + (r < 20 ? a[r] : b[Math.floor(r / 10)] + (r % 10 ? '-' + a[r % 10] : '')); return s; }
    var sc = ['', ' thousand', ' million', ' billion'], p = [], g = 0;
    while (n > 0 && g < 4) { var c = n % 1000; if (c) p.unshift(u(c) + sc[g]); n = Math.floor(n / 1000); g++; }
    return p.join(' ');
}
function words(n) {
    if (!n) return '';
    var w = 'فقط ' + arWords(n) + ' جنيه مصري لا غير';
    return AR ? w : enWords(n).replace(/^./, function (c) { return c.toUpperCase(); }) + ' Egyptian pounds<br>' + w;
}
function fillRates(sel, withEmpty) {
    sel.innerHTML = (withEmpty ? '<option value="">' + esc(T.s_rate_ph) + '</option>' : '') + RATES.map(function (r) { return '<option value="' + r + '">' + r + ' %</option>'; }).join('');
}
function fillBankFilter() {
    var f = $('#fBank'), v = f.value;
    f.innerHTML = '<option value="">' + esc(T.all_banks) + '</option>' + BANKS.map(function (b) { return '<option value="' + b.id + '">' + esc(bankName(b)) + (b.active ? '' : ' (' + esc(T.bank_hidden) + ')') + '</option>'; }).join('');
    f.value = v;
}

/* ══════════ wizard ══════════ */
var W = { customer: '', car: null, bank: 0, loan: 0, rate: '', comm: 0, manual: false, dupOk: false };
function stepEl(n) { return $('#wiz .step[data-step="' + n + '"]'); }
function wizRefresh() {
    if (!$('#wiz')) return;
    var ok = [true, W.customer.length >= 2, !!W.car, !!W.bank, W.loan > 0, W.rate !== '', true, true];
    var reach = 1;
    for (var s = 1; s <= 7; s++) {
        var el = stepEl(s); if (!el) continue;
        var visible = s === 1 || (ok[s - 1] && reach >= s - 1);
        if (visible) reach = s;
        el.classList.toggle('show', visible);
        var done = s < 6 ? ok[s] : (s === 6 ? W.rate !== '' && W.loan > 0 : false);
        el.classList.toggle('ok', visible && done);
    }
    $$('#wiz .step').forEach(function (e) { e.classList.remove('cur'); });
    var cur = $$('#wiz .step.show:not(.ok)')[0]; if (cur) cur.classList.add('cur');
}
function wizComm(animate) {
    var auto = W.loan > 0 && W.rate !== '' ? calc(W.loan, W.rate) : 0;
    $('#wCommFormula').textContent = W.loan > 0 && W.rate !== '' ? fmt(W.loan) + ' × ' + W.rate + '% =' : '—';
    if (!W.manual) {
        if (animate && auto !== W.comm) countUp($('#wComm'), W.comm, auto); else $('#wComm').value = fmt(auto);
        W.comm = auto;
    }
    $('#wCommFlag').textContent = W.manual ? '✍️ ' + T.manual : T.auto;
    $('#wCommFlag').className = 'mflag' + (W.manual ? '' : ' auto');
    $('#wRecalc').hidden = !W.manual;
    $('#wCommJn').textContent = W.comm > 0 ? jn(W.comm) + ' · ' + egp(W.comm) : '';
}
function countUp(inp, from, to) {
    var t0 = performance.now(), dur = 700;
    (function f(t) { var k = Math.min(1, (t - t0) / dur), e = 1 - Math.pow(1 - k, 3); inp.value = fmt(Math.round((from + (to - from) * e) * 100) / 100); if (k < 1) requestAnimationFrame(f); else inp.value = fmt(to); })(t0);
}
function carCard(c) {
    var sold = c.status === 'sold';
    var feat = [
        [AR ? 'الماركة' : 'Brand', c.brand], [AR ? 'الموديل' : 'Model', c.model], [AR ? 'الفئة' : 'Trim', c.trim], [AR ? 'سنة الصنع' : 'Year', c.year],
        [AR ? 'اللون' : 'Colour', c.color], [AR ? 'الفرع' : 'Branch', c.branch], [AR ? 'الشاسيه' : 'Chassis', '<span dir="ltr">' + esc(c.chassis) + '</span>', 1],
        [AR ? 'الحالة' : 'Status', '<span class="car-st ' + esc(c.statusC) + '">' + esc(c.statusL) + '</span>', 1]
    ].filter(function (f) { return f[1]; }).map(function (f) { return '<div>' + esc(f[0]) + ': <b>' + (f[2] ? f[1] : esc(f[1])) + '</b></div>'; }).join('');
    var h = '<div class="carc' + (sold ? ' sold' : '') + '">' + (sold ? '<div class="ribbon">' + esc(c.statusL) + '</div>' : '')
        + '<div class="carc-img"' + (c.img ? ' style="background-image:url(\'' + esc(c.img) + '\')"' : '') + '>' + (c.img ? '' : '🚗') + '</div>'
        + '<div><div class="carc-t">🚗 ' + esc(c.brand + ' ' + c.model) + '</div><div class="carc-g">' + feat + '</div>'
        + (c.notes ? '<div class="hintline">📝 ' + esc(c.notes) + '</div>' : '')
        + '<div class="carc-meta"><span class="mchip">➕ ' + esc(T.added_by) + ': <b>' + esc(c.addedBy || '—') + '</b>' + (c.addedAt ? ' · ' + esc(c.addedAt) : '') + '</span></div>';
    if (c.sale) {
        var who = c.sale.type === 'dealer' ? (T.dealer + ': ' + (c.sale.dealer || '—')) : (c.sale.customer || '—') + (c.sale.phone ? ' · ' + c.sale.phone : '');
        h += '<div class="salebox">🧾 ' + esc(T.sold_to) + ': <b>' + esc(who) + '</b> · ' + esc(T.sold_by) + ': <b>' + esc(c.sale.seller || '—') + '</b>' + (c.sale.at ? ' · ' + esc(c.sale.at) : '')
            + (c.sale.customer && c.sale.customer !== W.customer ? ' <button type="button" data-usename="' + esc(c.sale.customer) + '">↺ ' + esc(T.use_name) + '</button>' : '') + '</div>';
    }
    if (c.finances && c.finances.length) {
        h += '<div class="warnbox">⚠️ ' + esc(T.has_fin) + ': ' + c.finances.map(function (f) { return '#' + f.id + ' ' + esc(f.customer) + ' · ' + esc(f.bank) + ' · ' + esc(f.loan) + (f.status === 'done' ? ' ✓' : ''); }).join(' — ') + '</div>';
    }
    return h + '</div></div>';
}
function lookup() {
    var q = $('#wChassis').value.replace(/\s+/g, '').toUpperCase(), hint = $('#wChHint'), res = $('#wCarRes');
    W.car = null; W.dupOk = false; wizRefresh();
    if (q.length < 3) { hint.textContent = q ? T.min_chars : ''; res.innerHTML = ''; return; }
    hint.textContent = '⏳ ' + T.searching;
    var my = ++lookup.n;
    fetch('finance_lookup.php?lang=' + LANG + '&chassis=' + encodeURIComponent(q), { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
        .then(function (r) { return r.json(); }).then(function (j) {
            if (my !== lookup.n) return;
            var items = (j && j.items) || [];
            if (!items.length) { hint.textContent = '❌ ' + T.not_found; res.innerHTML = ''; return; }
            if (items.length === 1 && !j.more) { hint.textContent = ''; pickCar(items[0]); return; }
            hint.textContent = '👇 ' + T.pick_car + ' (' + items.length + (j.more ? '+ — ' + T.type_more : '') + ')';
            res.innerHTML = items.map(function (c, i) { return '<button type="button" class="car-pick" data-i="' + i + '"><b>🚗 ' + esc(c.brand + ' ' + c.model + ' ' + c.trim + ' ' + c.year) + '</b><span class="cp-meta">🔢 <span class="cp-ch" dir="ltr">' + esc(c.chassis) + '</span> <span class="car-st ' + esc(c.statusC) + '">' + esc(c.statusL) + '</span>' + (c.branch ? '<span>📍 ' + esc(c.branch) + '</span>' : '') + '</span></button>'; }).join('');
            $$('.car-pick', res).forEach(function (b) { b.onclick = function () { pickCar(items[+b.dataset.i]); }; });
        }).catch(function () { if (my === lookup.n) hint.textContent = '⚠️ ' + T.err; });
}
lookup.n = 0;
function pickCar(c) {
    W.car = c; $('#wCarRes').innerHTML = carCard(c);
    var b = $('[data-usename]', $('#wCarRes'));
    if (b) b.onclick = function () { $('#wCustomer').value = b.dataset.usename; W.customer = b.dataset.usename.trim(); b.remove(); wizRefresh(); };
    wizRefresh();
    setTimeout(function () { var q = $('#wBankQ'); if (q && !W.bank) q.focus({ preventScroll: true }); }, 350);
}
function drawBanks() {
    var g = $('#wBanks'); if (!g) return;
    var q = ($('#wBankQ').value || '').trim().toLowerCase();
    g.innerHTML = BANKS.filter(function (b) { return b.active && (!q || (b.ar + ' ' + b.en).toLowerCase().indexOf(q) !== -1); })
        .map(function (b) { return '<button type="button" class="bk' + (W.bank === b.id ? ' on' : '') + '" data-b="' + b.id + '">🏦 ' + esc(bankName(b)) + '</button>'; }).join('');
    $$('.bk', g).forEach(function (e) { e.onclick = function () { W.bank = +e.dataset.b; drawBanks(); wizRefresh(); setTimeout(function () { $('#wLoan').focus({ preventScroll: true }); }, 300); }; });
}
function wizReset() {
    W = { customer: '', car: null, bank: 0, loan: 0, rate: '', comm: 0, manual: false, dupOk: false };
    ['#wCustomer', '#wChassis', '#wBankQ', '#wLoan', '#wNotes'].forEach(function (s) { $(s).value = ''; });
    $('#wCarRes').innerHTML = ''; $('#wChHint').textContent = ''; $('#wRate').value = ''; $('#wRateR').value = 0;
    $('#wLoanEgp').textContent = 'EGP 0'; $('#wLoanJn').textContent = '0 جنيه'; $('#wLoanWords').innerHTML = '';
    $$('#wRateQ button').forEach(function (b) { b.classList.remove('on'); });
    drawBanks(); wizComm(false); wizRefresh();
}
if ($('#wiz')) {
    $('#wCustomer').addEventListener('input', function () { W.customer = this.value.trim(); wizRefresh(); });
    var chT; $('#wChassis').addEventListener('input', function () { clearTimeout(chT); chT = setTimeout(lookup, 380); });
    $('#wBankQ').addEventListener('input', drawBanks);
    $('#wLoan').addEventListener('input', function () {
        var v = parseAmt(this.value); W.loan = v && v > 0 ? v : 0;
        $('#wLoanEgp').textContent = egp(W.loan); $('#wLoanJn').textContent = jn(W.loan); $('#wLoanWords').innerHTML = words(W.loan);
        wizComm(false); wizRefresh();
    });
    $('#wLoan').addEventListener('blur', function () { if (W.loan > 0) this.value = fmt(W.loan); });
    $('#wLoan').addEventListener('focus', function () { if (W.loan > 0) this.value = String(W.loan); });
    fillRates($('#wRate'), true);
    var quick = ['0.25', '0.50', '0.75', '1.00', '1.25', '1.50', '1.75', '2.00', '2.25', '2.50', '3.00', '5.00'];
    $('#wRateQ').innerHTML = quick.map(function (r) { return '<button type="button" data-r="' + r + '">' + r + '%</button>'; }).join('');
    function setRate(r, anim) {
        W.rate = r; $('#wRate').value = r; $('#wRateR').value = r === '' ? 0 : Math.round(parseFloat(r) * 20);
        $$('#wRateQ button').forEach(function (b) { b.classList.toggle('on', b.dataset.r === r); });
        wizComm(anim); wizRefresh();
    }
    $('#wRate').addEventListener('change', function () { setRate(this.value, true); });
    $('#wRateR').addEventListener('input', function () { setRate(RATES[+this.value], false); });
    $('#wRateR').addEventListener('change', function () { wizComm(true); });
    $$('#wRateQ button').forEach(function (b) { b.onclick = function () { setRate(b.dataset.r, true); }; });
    $('#wComm').addEventListener('input', function () {
        var v = this.value.trim() === '0' ? 0 : parseAmt(this.value);
        if (v === null) return;
        W.comm = v; W.manual = Math.abs(v - calc(W.loan, W.rate || '0')) >= 0.005; wizComm(false);
    });
    $('#wComm').addEventListener('blur', function () { this.value = fmt(W.comm); });
    $('#wRecalc').onclick = function () { W.manual = false; wizComm(true); };
    $('#wSave').onclick = function () {
        if (W.customer.length < 2 || !W.car || !W.bank || !(W.loan > 0) || W.rate === '') { toast(T.err_fields, true); return; }
        var btn = this; btn.disabled = true;
        post({ action: 'create', customer_name: W.customer, car_id: W.car.id, bank_id: W.bank, loan_amount: W.loan, commission_rate: W.rate,
               commission_amount: W.comm, manual: W.manual ? 1 : 0, notes: $('#wNotes').value, confirm_dup: W.dupOk ? 1 : 0 })
            .then(function (j) {
                btn.disabled = false;
                if (j._status === 409 && j.dup) { W.dupOk = true; toast('⚠️ ' + j.msg, true); return; }
                if (!j.ok) { toast(j.msg || T.err, true); return; }
                var box = $('#deals'); box.insertAdjacentHTML('afterbegin', j.html);
                $('#dealsEmpty').hidden = true; updCount(1); confetti(); toast(j.msg || T.saved);
                wizReset(); $('#wCustomer').focus({ preventScroll: true });
                setTimeout(function () { var c = $('#deal-' + j.id); if (c) c.scrollIntoView({ behavior: 'smooth', block: 'center' }); }, 250);
            });
    };
    drawBanks(); wizComm(false); wizRefresh();
}

/* ══════════ deals ══════════ */
function updCount(d) {
    var n = $$('#deals .deal').length; $('#dealCount').textContent = '(' + n + ')'; $('#stN').textContent = n;
    $('#dealsEmpty').hidden = n > 0; applyFilter();
}
var FS = 'all';
function applyFilter() {
    var q = ($('#fQ').value || '').trim().toLowerCase(), b = $('#fBank').value, any = false, all = $$('#deals .deal');
    all.forEach(function (d) {
        var ok = (!q || d.dataset.s.indexOf(q) !== -1) && (!b || d.dataset.bank === b)
            && (FS === 'all' || (FS === 'loan' && d.dataset.loan === '0') || (FS === 'comm' && d.dataset.comm === '0') || (FS === 'both' && d.dataset.loan === '1' && d.dataset.comm === '1'));
        d.style.display = ok ? '' : 'none'; if (ok) any = true;
    });
    $('#dealsNoMatch').hidden = any || !all.length;
}
$('#fQ').addEventListener('input', applyFilter);
$('#fBank').addEventListener('change', applyFilter);
$$('#fState .fchip').forEach(function (c) { c.onclick = function () { FS = c.dataset.f; $$('#fState .fchip').forEach(function (x) { x.classList.toggle('on', x === c); }); applyFilter(); }; });
fillBankFilter();

function replaceCard(id, html) {
    var old = $('#deal-' + id); if (!old) return;
    var tmp = document.createElement('div'); tmp.innerHTML = html; var n = tmp.firstElementChild;
    n.style.animation = 'none'; old.replaceWith(n); applyFilter();
}
function removeCard(id) {
    var c = $('#deal-' + id); if (!c) return;
    c.classList.add('leaving'); setTimeout(function () { c.remove(); updCount(); }, 600);
}
var editId = 0, licId = 0;
$('#deals').addEventListener('click', function (ev) {
    var t = ev.target.closest('[data-tick]');
    if (t && !t.disabled) {
        var on = !t.classList.contains('on');
        if (!on && !confirm(T.untick_confirm)) return;
        t.classList.add('busy'); if (on) t.classList.add('on');
        post({ action: 'tick', id: t.dataset.id, which: t.dataset.tick, on: on ? 1 : 0 }).then(function (j) {
            if (!j.ok) { t.classList.remove('busy'); t.classList.toggle('on', !on); toast(j.msg || T.err, true); return; }
            replaceCard(j.id, j.html);
            var c = $('#deal-' + j.id); if (on && c && c.dataset.loan === '1' && c.dataset.comm === '1') confetti();
        });
        return;
    }
    var a = ev.target.closest('[data-act]'); if (!a) return;
    var id = a.dataset.id, card = $('#deal-' + id), D = card ? JSON.parse(card.dataset.deal) : null;
    if (a.dataset.act === 'edit' && D) openEdit(D);
    if (a.dataset.act === 'history') openHist(id);
    if (a.dataset.act === 'license' && D) { licId = id; $('#lDate').value = D.license !== '—' ? D.license : ''; open('#mLic'); }
    if (a.dataset.act === 'done' && confirm(T.done_confirm)) {
        a.disabled = true;
        post({ action: 'done', id: id }).then(function (j) { if (!j.ok) { a.disabled = false; toast(j.msg || T.err, true); return; } confetti(); toast(j.msg); removeCard(id); });
    }
    if (a.dataset.act === 'delete' && confirm(T.delete_confirm)) {
        post({ action: 'delete', id: id }).then(function (j) { if (!j.ok) { toast(j.msg || T.err, true); return; } toast(j.msg); removeCard(id); });
    }
});

/* modals */
function open(s) { $(s).classList.add('open'); }
function closeAll() { $$('.mdl').forEach(function (m) { m.classList.remove('open'); }); }
$$('.mdl').forEach(function (m) { m.addEventListener('click', function (e) { if (e.target === m || e.target.closest('[data-close]')) closeAll(); }); });
document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeAll(); });

/* edit */
var E = {};
fillRates($('#eRate'), false);
function eFill() {
    var auto = calc(E.loan, E.rate);
    if (!E.manual) { E.comm = auto; $('#eComm').value = fmt(auto); }
    $('#eFlag').textContent = E.manual ? '✍️ ' + T.manual : T.auto; $('#eFlag').className = 'mflag' + (E.manual ? '' : ' auto');
    $('#eRecalc').hidden = !E.manual;
    $('#eLoanFmt').innerHTML = E.loan > 0 ? esc(egp(E.loan)) + ' · ' + esc(jn(E.loan)) : '';
}
function openEdit(D) {
    editId = D.id; E = { loan: D.loan, rate: D.rate, comm: D.comm, manual: !!D.manual };
    $('#eCar').textContent = D.car; $('#eCustomer').value = D.customer; $('#eNotes').value = D.notes;
    $('#eBank').innerHTML = BANKS.filter(function (b) { return b.active || b.id === D.bank; }).map(function (b) { return '<option value="' + b.id + '">' + esc(bankName(b)) + (b.active ? '' : ' (' + esc(T.bank_hidden) + ')') + '</option>'; }).join('');
    $('#eBank').value = D.bank; $('#eLoan').value = fmt(D.loan); $('#eRate').value = D.rate; $('#eComm').value = fmt(D.comm);
    eFill(); open('#mEdit');
}
$('#eLoan').addEventListener('input', function () { var v = parseAmt(this.value); if (v && v > 0) { E.loan = v; eFill(); } });
$('#eRate').addEventListener('change', function () { E.rate = this.value; eFill(); });
$('#eComm').addEventListener('input', function () { var v = this.value.trim() === '0' ? 0 : parseAmt(this.value); if (v === null) return; E.comm = v; E.manual = Math.abs(v - calc(E.loan, E.rate)) >= 0.005; $('#eFlag').textContent = E.manual ? '✍️ ' + T.manual : T.auto; $('#eFlag').className = 'mflag' + (E.manual ? '' : ' auto'); $('#eRecalc').hidden = !E.manual; });
$('#eRecalc').onclick = function () { E.manual = false; eFill(); };
$('#eSave').onclick = function () {
    var btn = this; btn.disabled = true;
    post({ action: 'update', id: editId, customer_name: $('#eCustomer').value, bank_id: $('#eBank').value, loan_amount: E.loan, commission_rate: E.rate,
           commission_amount: E.comm, manual: E.manual ? 1 : 0, notes: $('#eNotes').value })
        .then(function (j) { btn.disabled = false; if (!j.ok) { toast(j.msg || T.err, true); return; } replaceCard(j.id, j.html); closeAll(); toast(j.msg || T.updated); });
};

/* history */
function openHist(id) {
    $('#hList').innerHTML = '<div class="empty">⏳</div>'; open('#mHist');
    post({ action: 'history', id: id }).then(function (j) {
        if (!j.ok) { $('#hList').innerHTML = '<div class="empty">' + esc(j.msg || T.err) + '</div>'; return; }
        $('#hList').innerHTML = j.rows.length ? j.rows.map(function (r) {
            return '<div class="hist-row"><div class="hw">' + esc(r.what) + '</div>'
                + (r.old || r.new ? '<div class="hv">' + (r.old ? esc(r.old) + ' ← ' : '').replace(' ← ', AR ? ' ← ' : ' → ') + esc(r.new) + '</div>' : '')
                + '<div class="hm">👤 ' + esc(r.by) + ' · ' + esc(r.at) + '</div></div>';
        }).join('') : '<div class="empty">' + esc(T.hist_empty) + '</div>';
    });
}

/* license date */
$('#lSave').onclick = function () {
    post({ action: 'license', id: licId, license_date: $('#lDate').value }).then(function (j) { if (!j.ok) { toast(j.msg || T.err, true); return; } replaceCard(j.id, j.html); closeAll(); toast(j.msg || T.updated); });
};

/* banks */
function drawBankList() {
    var l = $('#bList'); if (!l) return;
    l.innerHTML = BANKS.map(function (b) {
        return '<div class="bank-row' + (b.active ? '' : ' off') + '" data-id="' + b.id + '"><input class="bA" value="' + esc(b.ar) + '" maxlength="150"><input class="bE" value="' + esc(b.en) + '" maxlength="150" dir="ltr">'
            + '<button type="button" data-bs>💾</button><button type="button" data-bt>' + (b.active ? '🙈 ' + esc(T.bank_hide) : '👁 ' + esc(T.bank_show)) + '</button></div>';
    }).join('');
}
function banksDone(j) {
    if (!j.ok) { toast(j.msg || T.err, true); return; }
    BANKS = j.banks; drawBankList(); drawBanks(); fillBankFilter(); toast(j.msg || T.updated);
}
if ($('#openBanks')) {
    $('#openBanks').onclick = function () { drawBankList(); open('#mBanks'); };
    $('#nbAdd').onclick = function () {
        var ar = $('#nbAr').value.trim(); if (!ar) { $('#nbAr').focus(); return; }
        post({ action: 'bank_add', name_ar: ar, name_en: $('#nbEn').value.trim() }).then(function (j) { if (j.ok) { $('#nbAr').value = ''; $('#nbEn').value = ''; } banksDone(j); });
    };
    $('#bList').addEventListener('click', function (e) {
        var r = e.target.closest('.bank-row'); if (!r) return;
        if (e.target.closest('[data-bs]')) post({ action: 'bank_edit', bank_id: r.dataset.id, name_ar: $('.bA', r).value, name_en: $('.bE', r).value }).then(banksDone);
        if (e.target.closest('[data-bt]')) post({ action: 'bank_toggle', bank_id: r.dataset.id }).then(banksDone);
    });
}
applyFilter();
})();
</script>
</body>
</html>
