<?php
/*
 * season.php — «🎄 زينة رأس السنة»: the New Year and Christmas look (lights, snow, a countdown, a tree in the 3D yard).
 *
 * A layer over the pages: the pages themselves are not changed. It is there as soon as this file is on the server,
 * and from the day after its last day (7 January, Cairo time) it is simply not added any more — the system looks
 * the way it always did, with nothing to upload. The admin can choose another last day, keep it to the dashboard,
 * or switch it off at any moment: the faint «🎄 زينة رأس السنة» at the bottom of the stop-system page (lockdown.php).
 * Without this file every page works exactly as before.
 *
 *   the dashboard      everything: lights, snow, the countdown card, the decorated 3D yard, the robot's hat
 *   the other pages    a light touch: a string of lights at the top, snow on the bottom bar
 *   the sign-in page   lights, snow and a greeting
 *   nothing at all on  a stopped system, a stock check, a message that must be read, a location request, an update…
 *
 *   season_state($pdo)              what is on now (read once per page)
 *   season_inject($html, $page, …)  adds it to a finished page — called by app_shell.php
 *   season_login($lang)             the tags for the sign-in page — called by index.php
 *   POST season.php {csrf, mode: all|dash|off, until: Y-m-d, snow: true|false}  the admin's switch → {ok, on, mode, until, snow}
 *                                   (snow: the falling snow, for everyone — the lights and the rest stay)
 *   dashboard.php?season=count|ny|xmas   a look at any moment of it, for the admin only
 *
 * The choice is kept in the settings table (key «season»). The drawing is in season.css and season.js; the yard's
 * part is in yard3d.js and the robot's in robot3d.js — both draw it only when this file asks for it.
 */

const SEASON_UNTIL = '2027-01-07';   // the last day, unless the admin chose another
const SEASON_QUIET = ['transfer_lock.php', 'stock_check.php', 'must_read.php', 'loc_ping.php', 'sys_update.php', 'lockdown.php',
                      'diagnose.php', 'health_check.php', 'qr_stickers.php', 'logout.php'];

/** A real date (Y-m-d), or ''. */
function season_date($d): string
{
    $d = is_string($d) ? $d : '';
    $x = DateTimeImmutable::createFromFormat('!Y-m-d', $d);
    return $x && $x->format('Y-m-d') === $d ? $d : '';
}

/**
 * What is on now: ['on', 'mode', 'until', 'snow', 'year' (the new one), 't' => the moments, in seconds].
 * $pdo null: what was read before on this page (or, with nothing read, the season's own dates).
 */
function season_state(?PDO $pdo = null, bool $fresh = false): array
{
    static $s = null;
    if ($s !== null && !$fresh) return $s;
    $set = [];
    if ($pdo) {
        try {
            $q = $pdo->query("SELECT setting_value FROM settings WHERE setting_key = 'season' LIMIT 1");
            $set = json_decode((string)$q->fetchColumn(), true) ?: [];
        } catch (Throwable $e) {}   // no settings table yet: the season's own dates
    }
    $mode  = in_array($set['mode'] ?? '', ['all', 'dash', 'off'], true) ? (string)$set['mode'] : 'all';
    $until = season_date($set['until'] ?? '') ?: SEASON_UNTIL;
    $tz    = new DateTimeZone('Africa/Cairo');
    $at    = fn(string $d): int => (new DateTimeImmutable($d . ' 00:00:00', $tz))->getTimestamp();
    $year  = (int)substr($until, 0, 4) + ((int)substr($until, 5, 2) > 6 ? 1 : 0);   // a last day in December belongs to the coming year
    $t = ['wx' => $at(($year - 1) . '-12-24'), 'wxe' => $at(($year - 1) . '-12-26'),   // Christmas, 25 December
          'ny' => $at($year . '-01-01'),                                              // the new year
          'xm' => $at($year . '-01-06'), 'xme' => $at($year . '-01-08'),              // Christmas in Egypt, 7 January (and its eve)
          'end' => $at((new DateTimeImmutable($until, $tz))->modify('+1 day')->format('Y-m-d'))];
    $files = is_file(__DIR__ . '/season.css') && is_file(__DIR__ . '/season.js');   // an upload half done: nothing at all, rather than half of it
    return $s = ['on' => $files && $mode !== 'off' && time() < $t['end'], 'mode' => $mode, 'until' => $until, 'snow' => !empty($set['snow'] ?? true), 'year' => $year, 't' => $t];
}

/** count = before the new year · ny = the new year is here · xmas = Christmas. */
function season_phase(array $s, ?int $now = null): string
{
    $n = $now ?? time(); $t = $s['t'];
    if (($n >= $t['wx'] && $n < $t['wxe']) || ($n >= $t['xm'] && $n < $t['xme'])) return 'xmas';
    return $n < $t['ny'] ? 'count' : 'ny';
}

/** The admin's look at one moment of it (?season=…): count | ny | xmas | ''. */
function season_preview(): string
{
    $p = (string)($_GET['season'] ?? '');
    return in_array($p, ['count', 'ny', 'xmas'], true) && ($_SESSION['role'] ?? '') === 'admin' && is_file(__DIR__ . '/season.css') && is_file(__DIR__ . '/season.js') ? $p : '';
}

/** How much of it this page wears: full | light | login | '' (nothing). */
function season_kind(string $page, array $s, string $preview = ''): string
{
    if ($page === 'dashboard.php') return $s['on'] || $preview !== '' ? 'full' : '';
    if (!$s['on'] || $s['mode'] !== 'all' || in_array($page, SEASON_QUIET, true)) return '';
    return $page === 'index.php' ? 'login' : 'light';
}

function season_tags(string $kind, array $s, string $lang, string $preview = ''): string
{
    $v = fn(string $f): string => $f . '?v=' . (int)@filemtime(__DIR__ . '/' . $f);   // a new upload is never served from a phone's cache
    $cfg = ['kind' => $kind, 'ar' => $lang !== 'en', 'snow' => $s['snow'], 'year' => $s['year'], 'now' => (int)round(microtime(true) * 1000),
            't' => array_map(fn(int $x): int => $x * 1000, $s['t']), 'preview' => $preview];
    if ($kind === 'full') $cfg += ['me' => (string)($_SESSION['username'] ?? ''), 'yard' => true, 'hat' => true];
    return '<link rel="stylesheet" id="szCss" href="' . $v('season.css') . '">'
         . '<script>window.F1Season=' . json_encode($cfg, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)
         . ';document.documentElement.className+=" sz sz-' . $kind . '"</script>'
         . '<script src="' . $v('season.js') . '" defer></script>';
}

/** The dashboard's card: the countdown to the new year, then the greeting. (In the page from the start, so nothing jumps.) */
function season_card(array $s, string $lang, string $preview = ''): string
{
    $ar = $lang !== 'en'; $y = (int)$s['year'];
    $ph = $preview !== '' ? $preview : season_phase($s);
    $left = max(0, $s['t']['ny'] - time());
    if ($preview === 'count' && $left < 60) $left = 2 * 86400 + 5 * 3600 + 12 * 60;
    $d = [intdiv($left, 86400), intdiv($left, 3600) % 24, intdiv($left, 60) % 60, $left % 60];
    $u = $ar ? ['يوم', 'ساعة', 'دقيقة', 'ثانية'] : ['days', 'hours', 'min', 'sec'];
    $cd = '';
    foreach ($d as $i => $n) $cd .= '<span><b data-u="' . $i . '">' . sprintf('%02d', $n) . '</b><i>' . $u[$i] . '</i></span>';
    $tree = '<path d="M0-30 9-15H5L12-5H7l8 10H-15l8-10h-5L-5-15h-4z"/>';
    $h  = '<section class="sz-card ph-' . $ph . '" id="szCard" data-ph="' . $ph . '" aria-label="' . ($ar ? 'رأس السنة' : 'New Year') . '">';
    $h .= '<div class="sz-in" aria-hidden="true"><div class="sz-sky"><i class="sz-moon"></i>'
        . '<svg class="sz-hill b" viewBox="0 0 400 60" preserveAspectRatio="none"><path d="M0 34C46 12 88 16 132 28s88 16 132 0 92-18 136 4V60H0z"/></svg>'
        . '<span class="sz-pines">' . implode('', array_map(fn($p) => '<svg viewBox="-16 -32 32 42" style="inset-inline-end:' . $p[0] . ';--s:' . $p[1] . '">' . $tree . '<path class="tr" d="M-2 5h4v5h-4z"/></svg>',
            [['2%', '.72'], ['11%', '1'], ['18.5%', '.6'], ['33%', '.86'], ['36.5%', '.56'], ['49%', '.98'], ['52%', '.62'], ['64%', '.78'], ['67.5%', '1.04']])) . '</span>'
        . '<svg class="sz-hill f" viewBox="0 0 400 40" preserveAspectRatio="none"><path d="M0 16C60 4 120 6 190 14s140 8 210-2V40H0z"/></svg></div>'
        . '<div class="sz-car" id="szCar">' . season_car() . '</div></div>';
    $h .= '<div class="sz-tx"><div class="sz-cdw"><span class="sz-lb">' . ($ar ? 'باقي على' : 'Until') . ' <b>' . $y . '</b></span><div class="sz-cd" role="timer">' . $cd . '</div></div>'
        . '<div class="sz-hi"><b class="ny">' . ($ar ? 'كل عام وأنتم بخير' : 'Happy New Year') . '</b><b class="xm">' . ($ar ? 'عيد ميلاد مجيد' : 'Merry Christmas') . '</b>'
        . '<small class="ny">' . ($ar ? 'عام جديد سعيد من First 1 Car' : 'From everyone at First 1 Car') . '</small><small class="xm">' . ($ar ? 'كل عام وأنتم بخير' : 'Warm wishes to you all') . '</small></div>'
        . '<span class="sz-yr" dir="ltr" aria-hidden="true">' . $y . '</span></div>';
    $h .= '<button type="button" class="sz-x" id="szX" aria-label="' . ($ar ? 'إخفاء' : 'Hide') . '">✕</button></section>';
    // hidden on this device before: it stays hidden until the next moment (the countdown, the new year, Christmas)
    return $h . '<script>try{if(localStorage.getItem("f1cSzCard")==="' . $y . $ph . '"&&!F1Season.preview)document.getElementById("szCard").hidden=true}catch(e){}</script>';
}

/** The sign-in page's own car, with the tree on its roof. */
function season_car(): string
{
    $bulbs = ['', ''];
    foreach ([[14, 38, 0], [28, 30, 1], [42, 40, 2], [54, 28, 3], [68, 37, 0], [82, 31, 1], [97, 37, 2], [36, 34, 3], [74, 42, 1], [110, 34, 0]] as $b)
        $bulbs[$b[2] % 2] .= '<circle cx="' . $b[0] . '" cy="' . $b[1] . '" r="2.4" fill="' . ['#fde68a', '#f87171', '#7dd3fc', '#fca5f1'][$b[2]] . '"/>';
    $wheel = '<circle r="31" fill="#05080f" stroke="#26334d" stroke-width="5"/><g class="wh"><circle r="19" fill="#94a3b8"/><path d="M0-19V19M-19 0H19M-13-13 13 13M13-13-13 13" stroke="#0f172a" stroke-width="4"/></g>';
    return '<svg viewBox="0 -18 540 204"><defs>'
        . '<linearGradient id="szB" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#ef4444"/><stop offset=".5" stop-color="#b91c1c"/><stop offset="1" stop-color="#5f1010"/></linearGradient>'
        . '<linearGradient id="szG" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#33567f"/><stop offset="1" stop-color="#0c1a30"/></linearGradient>'
        . '<linearGradient id="szBm" x1="0" y1="0" x2="1" y2="0"><stop offset="0" stop-color="#fef3c7" stop-opacity=".75"/><stop offset="1" stop-color="#fef3c7" stop-opacity="0"/></linearGradient>'
        . '<linearGradient id="szT" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#2f9e57"/><stop offset="1" stop-color="#0c4a2b"/></linearGradient></defs>'
        . '<path class="bm" d="M488 104 540 84V150L490 124z" fill="url(#szBm)"/>'
        // the tree, lying on the roof with its tip forward, tied with two ropes
        . '<g transform="translate(176 -16)"><path d="M0 34h16v8H0z" fill="#7c4a21"/><path d="M12 10 34 20 32 8 58 22 57 11 84 26 84 17 112 31 128 38 112 45 84 59V50L57 65V54L32 68 34 56 12 66z" fill="url(#szT)"/>'
        . '<path d="M14 22 40 30M36 18l28 14M62 22l28 12M16 54l26-8M40 58l26-10M66 54l24-8" stroke="#7ee2a4" stroke-opacity=".45" stroke-width="2.4" stroke-linecap="round"/>'
        . '<g class="sz-tb">' . $bulbs[0] . '</g><g class="sz-tb b">' . $bulbs[1] . '</g><path class="st" d="m134 26 3.6 8.2 8.8.8-6.7 5.9 2 8.8-7.7-4.6-7.7 4.6 2-8.8-6.7-5.9 8.8-.8z" fill="#fde047"/></g>'
        . '<path d="M212 50c-4-26-4-40 0-52M286 50c5-24 5-38 0-50" stroke="#e7d3a1" stroke-width="3" fill="none"/>'
        . '<path d="M40 140 42 118Q46 104 72 100L150 92 208 58Q222 50 244 49L318 49Q342 50 360 64L402 94 462 101Q490 106 494 124L496 140Q496 150 486 150H438A36 36 0 0 0 366 150H178A36 36 0 0 0 106 150H50Q40 150 40 140Z" fill="url(#szB)" stroke="#fca5a5" stroke-opacity=".5" stroke-width="1.6"/>'
        . '<path d="M168 94 214 64Q226 57 244 57H284V94ZM294 57H318Q338 58 352 68L388 94H294Z" fill="url(#szG)"/>'
        . '<path d="M56 121 484 114" stroke="#fff" stroke-opacity=".85" stroke-width="3.4" stroke-linecap="round"/>'
        . '<path d="M288 100V146" stroke="#450a0a" stroke-width="1.6"/><rect x="300" y="103" width="22" height="4" rx="2" fill="#fecaca"/>'
        . '<path class="hl" d="M470 106Q488 108 492 120L474 118Z" fill="#fffbeb"/><path d="M42 116 58 112V124L44 126Z" fill="#fb7185"/>'
        // a wreath on the door, and snow on the bonnet
        . '<g transform="translate(236 122)"><circle r="13" fill="none" stroke="#15803d" stroke-width="7"/><circle r="13" fill="none" stroke="#4ade80" stroke-width="2.4" stroke-dasharray="2 6"/><path d="M-6 14q6-6 12 0l-2 6h-8z" fill="#fde047"/></g>'
        . '<path d="M398 92Q430 84 466 99 440 104 402 96ZM74 99Q108 86 150 91 128 100 78 102Z" fill="#f8fafc"/>'
        . '<g transform="translate(142 150)">' . $wheel . '</g><g transform="translate(402 150)">' . $wheel . '</g></svg>';
}

/** Adds the season to a finished page (app_shell.php calls it with every page of the system). */
function season_inject(string $html, string $page, string $lang): string
{
    $s = season_state(); $pv = season_preview();
    $kind = season_kind($page, $s, $pv);
    if ($kind === '' || strpos($html, 'id="szCss"') !== false) return $html;
    $head = stripos($html, '</head>');
    if ($head === false) return $html;
    $html = substr($html, 0, $head) . season_tags($kind, $s, $lang, $pv) . substr($html, $head);
    if ($kind === 'full') {
        $spot = '<div class="quote-line" id="quoteBanner">';   // the card goes just above the day's line — below anything that waits for the person
        $i = strpos($html, $spot);
        if ($i !== false) $html = substr($html, 0, $i) . season_card($s, $lang, $pv) . substr($html, $i);
        if ($pv !== '' && ($b = strripos($html, '</body>')) !== false)   // the admin's look: said on the screen, with the way out
            $html = substr($html, 0, $b) . '<a class="sz-pv" href="dashboard.php?lang=' . ($lang === 'en' ? 'en' : 'ar') . '">👁 ' . ($lang === 'en' ? 'Preview, on your screen only · End ✕' : 'معاينة على شاشتك أنت فقط · إنهاء ✕') . '</a>' . substr($html, $b);
    }
    return $html;
}

/** The sign-in page's tags. That page has no database connection of its own: one just to read the admin's choice — never an error there. */
function season_login(string $lang): string
{
    $pdo = $GLOBALS['pdo'] ?? null;
    if (!$pdo instanceof PDO) {
        try {
            $pdo = (static function (): ?PDO {
                if (!is_file(__DIR__ . '/config.local.php')) return null;
                $host = $dbname = $username = $password = '';
                require __DIR__ . '/config.local.php';
                return new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 2]);
            })();
        } catch (Throwable $e) { $pdo = null; }
    }
    $s = season_state($pdo);
    $kind = season_kind('index.php', $s);
    return $kind === '' ? '' : season_tags($kind, $s, $lang);
}

/* ═════════ the admin's switch (this file opened by itself) ═════════ */
if (realpath((string)($_SERVER['SCRIPT_FILENAME'] ?? '')) === __FILE__) {
    require __DIR__ . '/auth.php';
    require_once __DIR__ . '/config.php';
    require_once __DIR__ . '/push_helpers.php';
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    if (($_SESSION['role'] ?? '') !== 'admin' || ($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { http_response_code(403); echo json_encode(['ok' => false]); exit; }
    $in = json_decode((string)file_get_contents('php://input'), true) ?: [];
    if (empty($_SESSION['csrf_token']) || !hash_equals((string)$_SESSION['csrf_token'], (string)($in['csrf'] ?? ''))) { echo json_encode(['ok' => false, 'error' => 'csrf']); exit; }
    $mode  = (string)($in['mode'] ?? '');
    $until = season_date($in['until'] ?? '');
    $today = (new DateTimeImmutable('now', new DateTimeZone('Africa/Cairo')))->format('Y-m-d');
    $far   = (new DateTimeImmutable($today))->modify('+60 days')->format('Y-m-d');
    if (!in_array($mode, ['all', 'dash', 'off'], true)) { echo json_encode(['ok' => false, 'error' => 'mode']); exit; }
    if ($until === '' || ($mode !== 'off' && ($until < $today || $until > $far))) { echo json_encode(['ok' => false, 'error' => 'date']); exit; }
    try {
        $snow = array_key_exists('snow', $in) ? !empty($in['snow']) : season_state($pdo, true)['snow'];   // not sent: as it was
        push_setting_set($pdo, 'season', json_encode(['mode' => $mode, 'until' => $until, 'snow' => $snow]), (string)($_SESSION['username'] ?? 'admin'));
        $s = season_state($pdo, true);
        echo json_encode(['ok' => true, 'on' => $s['on'], 'mode' => $s['mode'], 'until' => $s['until'], 'snow' => $s['snow']]);
    } catch (Throwable $e) { error_log('season: ' . $e->getMessage()); echo json_encode(['ok' => false]); }
}
