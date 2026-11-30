<?php
/*
 * sys_update_helpers.php — «تحديث النظام»: the admin sends a system update to the people chosen (managers and
 * admins too, the sender included) — on the devices chosen, each device on its own: a phone installs while the
 * same person's computer stays open (each browser has its own id, the f1c_dev cookie — devices_helpers.php). While it installs, their system shows «جاري تثبيت تحديث جديد» on every device for the minutes
 * the admin chose, then opens by itself and shows what is new.
 *
 *   now     → each person's install starts the moment they are in the system: an open app switches within half
 *             a minute; someone not using it gets it the next time they open it (up to 3 days later)
 *   later   → they are told now («يُثبَّت تلقائياً … الساعة …») and may install it before then («ثبّت الآن»);
 *             at that time it installs by itself for whoever has not
 *
 * The gate (auth.php) keeps them on sys_update.php while it installs — after a location request, a mandatory
 * message, a stopped system and a stock check in progress: those come first, the update waits for them.
 * The install ends by itself on time even if the phone's page stops (the gate and the scan both close it).
 *
 *   sys_update_tables($pdo)
 *   sys_update_create($pdo, $userIds, $minutes, $startAt|null, $title, $notes, $by)   → id (0 nobody · -1 bad time)
 *   sys_update_cancel($pdo, $id)          a scheduled one, before its time
 *   sys_update_finish($pdo, $id)          open the system for everyone installing it, now
 *   sys_update_gate($pdo, $uid)           'install' | 'done' | ''   (one quick look, for auth.php)
 *   sys_update_mine($pdo, $uid)           this person's update now: row + state 'ask' | 'install' | 'done'
 *   sys_update_start($pdo, $uid, $id)     «ثبّت الآن» (or the install screen opening)
 *   sys_update_seen($pdo, $uid, $id)      «ابدأ» after «تم تثبيت التحديث»
 *   sys_update_scan($pdo)                 a scheduled one whose time came → «بدأ التثبيت»; finished ones closed
 *   sys_update_recent($pdo)               the admin page: the last updates, person by person
 *   sys_update_selftest($pdo)             🧪 the self-test after the install: real checks, shown raw on the screen
 *   sys_update_selftest_tell(...)         its problems → the admins, once per update
 */

const SYSUP_DAYS = 3;                         // an update still installs on whoever opens the system up to 3 days after it starts
const SYSUP_MINUTES = [1, 2, 3, 5, 10, 15];   // how long the install takes — the admin's choice
// 🧪 the tables the system cannot work without (the ones the code makes by itself on first use are not asked for)
const SYSUP_TABLES = ['users', 'cars', 'branches', 'sold_cars', 'movements', 'attendance_logs', 'sys_updates', 'sys_update_users'];

function sys_update_tables(PDO $pdo): void
{
    static $done = false;
    if ($done) return;
    $done = true;
    $pdo->exec("CREATE TABLE IF NOT EXISTS sys_updates (
        id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(120) NULL,
        notes TEXT NULL,
        minutes INT NOT NULL,
        start_at DATETIME NOT NULL,
        is_now TINYINT NOT NULL DEFAULT 0,
        status VARCHAR(12) NOT NULL DEFAULT 'scheduled',
        created_by VARCHAR(100) NOT NULL,
        created_at DATETIME NOT NULL,
        ended_at DATETIME NULL,
        test_warn TEXT NULL,
        KEY k_status (status, start_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("CREATE TABLE IF NOT EXISTS sys_update_users (
        update_id INT NOT NULL,
        user_id INT NOT NULL,
        dev CHAR(32) NOT NULL DEFAULT '',
        started_at DATETIME NULL,
        done_at DATETIME NULL,
        seen_at DATETIME NULL,
        PRIMARY KEY (update_id, user_id, dev),
        KEY k_user (user_id, seen_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    // a table from before devices were chosen one by one: its rows ('' = every device of that person) stay as they were
    try {
        if (!$pdo->query("SHOW COLUMNS FROM sys_update_users LIKE 'dev'")->fetch())
            $pdo->exec("ALTER TABLE sys_update_users ADD COLUMN dev CHAR(32) NOT NULL DEFAULT '' AFTER user_id, DROP PRIMARY KEY, ADD PRIMARY KEY (update_id, user_id, dev)");
    } catch (Throwable $e) { error_log('sys_update_tables: ' . $e->getMessage()); }
}

/** This browser's device id (the f1c_dev cookie, devices_helpers.php) — '' when it has none. */
function sys_update_dev(): string
{
    $d = (string)($_COOKIE['f1c_dev'] ?? '');
    return preg_match('/^[a-f0-9]{32}$/', $d) ? $d : '';
}

/** The devices the admin can choose: per person, the ones still signed in, the most recently used first. */
function sys_update_devices(PDO $pdo, int $perPerson = 6): array
{
    $out = [];
    try {
        foreach ($pdo->query("SELECT user_id, dev_id, user_agent, UNIX_TIMESTAMP(last_seen) AS seen_ts FROM user_devices WHERE revoked = 0 ORDER BY last_seen DESC") as $d) {
            $u = (int)$d['user_id'];
            if (count($out[$u] ?? []) >= $perPerson) continue;
            $out[$u][] = ['dev' => (string)$d['dev_id'], 'label' => function_exists('dev_label') ? dev_label((string)$d['user_agent']) : 'Device', 'seen_ts' => (int)$d['seen_ts']];
        }
    } catch (Throwable $e) {}
    return $out;
}

/**
 * Send an update. $startAt null = now; else the time picked on the admin's device (Y-m-d H:i), within a week.
 * $tzOffset: that device's getTimezoneOffset() (minutes) — the time is the moment the admin meant, whatever the
 * server's clock (without it, the server's own time zone).
 */
function sys_update_create(PDO $pdo, array $targets, int $minutes, ?string $startAt, string $title, string $notes, string $by, ?int $tzOffset = null): int
{
    sys_update_tables($pdo);
    if (!in_array($minutes, SYSUP_MINUTES, true)) $minutes = 3;
    // the devices: "user id:device id" — each one a device still signed in, of anyone active (admins too, the sender included)
    $chk = $pdo->prepare("SELECT us.username FROM user_devices d JOIN users us ON us.id = d.user_id WHERE d.user_id = ? AND d.dev_id = ? AND d.revoked = 0 AND us.active = 1");
    $devs = []; $people = [];
    foreach ($targets as $t) {
        if (!preg_match('/^(\d+):([a-f0-9]{32})$/', (string)$t, $m)) continue;
        $chk->execute([(int)$m[1], $m[2]]);
        $name = $chk->fetchColumn();
        if ($name === false) continue;
        $devs[$m[1] . ':' . $m[2]] = [(int)$m[1], $m[2]];
        $people[(int)$m[1]] = (string)$name;
    }
    if (!$devs) return 0;
    $now = $startAt === null || trim($startAt) === '';
    $ts = time();
    if (!$now) {
        $local = str_replace('T', ' ', trim($startAt));
        $ts = ($tzOffset !== null && $tzOffset >= -840 && $tzOffset <= 840) ? (($u = strtotime($local . ' UTC')) ? $u + $tzOffset * 60 : false) : strtotime($local);
        if (!$ts || $ts < time() + 60 || $ts > time() + 7 * 86400) return -1;
    }
    $title = mb_substr(trim($title), 0, 120); $notes = mb_substr(trim($notes), 0, 2000);
    $pdo->prepare("INSERT INTO sys_updates (title, notes, minutes, start_at, is_now, status, created_by, created_at) VALUES (?, ?, ?, " . ($now ? 'NOW()' : '?') . ", ?, ?, ?, NOW())")
        ->execute(array_merge([$title !== '' ? $title : null, $notes !== '' ? $notes : null, $minutes], $now ? [] : [date('Y-m-d H:i:s', $ts)], [$now ? 1 : 0, $now ? 'running' : 'scheduled', $by]));
    $id = (int)$pdo->lastInsertId();
    $ins = $pdo->prepare("INSERT IGNORE INTO sys_update_users (update_id, user_id, dev) VALUES (?, ?, ?)");
    foreach ($devs as [$u, $d]) $ins->execute([$id, $u, $d]);
    if (function_exists('notify_event')) {
        notify_event($pdo, 'sys_update', ['kind' => $now ? 'now' : 'later', 'minutes' => $minutes, 'title' => $title, 'at' => $ts,
            'only' => array_values(array_map('strval', $people)), 'actor' => $by, 'tag' => 'sysup-' . $id, 'force' => true, 'now' => true]);
    }
    return $id;
}

/** A scheduled update, before its time: it will not install (anyone who already chose «ثبّت الآن» finishes theirs). */
function sys_update_cancel(PDO $pdo, int $id): bool
{
    sys_update_tables($pdo);
    $st = $pdo->prepare("UPDATE sys_updates SET status = 'cancelled', ended_at = NOW() WHERE id = ? AND status = 'scheduled'");
    $st->execute([$id]);
    return $st->rowCount() > 0;
}

/** End it now: every install running opens at once (they see «تم»); whoever has not started it will not get it. */
function sys_update_finish(PDO $pdo, int $id): bool
{
    sys_update_tables($pdo);
    $st = $pdo->prepare("UPDATE sys_updates SET status = 'done', ended_at = NOW() WHERE id = ? AND status IN ('scheduled', 'running')");
    $st->execute([$id]);
    if (!$st->rowCount()) return false;
    $pdo->prepare("UPDATE sys_update_users SET done_at = NOW() WHERE update_id = ? AND started_at IS NOT NULL AND done_at IS NULL")->execute([$id]);
    return true;
}

/* the rows that matter for this person now: installing (or due), or finished and not looked at yet (a day at most) */
function sys_update_sql_mine(): string
{
    return "FROM sys_update_users u JOIN sys_updates s ON s.id = u.update_id
            WHERE u.user_id = ? AND (u.dev = ? OR u.dev = '') AND u.seen_at IS NULL AND s.status <> 'cancelled' AND (
                (u.done_at IS NOT NULL AND u.done_at >= NOW() - INTERVAL 1 DAY)
                OR (u.done_at IS NULL AND s.status IN ('scheduled', 'running')
                    AND (u.started_at IS NOT NULL OR (s.start_at <= NOW() AND s.start_at >= NOW() - INTERVAL " . SYSUP_DAYS . " DAY))))
            ORDER BY (u.done_at IS NULL) DESC, s.start_at";
}

/** For auth.php: 'install' (keep them on the install screen) · 'done' (show what is new, once) · '' (nothing). */
function sys_update_gate(PDO $pdo, int $uid, ?string $dev = null): string
{
    $dev = $dev ?? sys_update_dev();
    try {
        $st = $pdo->prepare("SELECT u.update_id, u.dev, u.started_at, u.done_at, (u.started_at IS NOT NULL AND u.started_at + INTERVAL s.minutes MINUTE <= NOW()) AS over_ " . sys_update_sql_mine() . " LIMIT 1");
        $st->execute([$uid, $dev]);
        $r = $st->fetch(PDO::FETCH_ASSOC);
        if (!$r) return '';
        if ($r['done_at'] !== null) return 'done';
        if ((int)$r['over_']) {   // its minutes are over: it is installed (also when the page was closed)
            $pdo->prepare("UPDATE sys_update_users u JOIN sys_updates s ON s.id = u.update_id SET u.done_at = u.started_at + INTERVAL s.minutes MINUTE WHERE u.update_id = ? AND u.user_id = ? AND u.dev = ? AND u.done_at IS NULL")
                ->execute([(int)$r['update_id'], $uid, (string)$r['dev']]);
            return 'done';
        }
        return 'install';
    } catch (Throwable $e) { return ''; }   // tables not made yet → no update
}

/** This person's update now (for sys_update.php): the row, its state and the times (in the server's clock). */
function sys_update_mine(PDO $pdo, int $uid, bool $ask = false, ?string $dev = null): ?array
{
    $dev = $dev ?? sys_update_dev();
    try {
        sys_update_tables($pdo);
        sys_update_gate($pdo, $uid, $dev);   // close an install whose minutes are over
        $cols = "SELECT s.*, u.started_at, u.done_at, UNIX_TIMESTAMP(s.start_at) AS start_ts, UNIX_TIMESTAMP(u.started_at) AS started_ts, UNIX_TIMESTAMP(NOW()) AS now_ts ";
        $st = $pdo->prepare($cols . sys_update_sql_mine() . " LIMIT 1");
        $st->execute([$uid, $dev]);
        $r = $st->fetch(PDO::FETCH_ASSOC);
        if ($r) { $r['state'] = $r['done_at'] !== null ? 'done' : 'install'; return $r; }
        if (!$ask) return null;
        // not due yet: a scheduled one they may install now («ثبّت الآن»)
        $st = $pdo->prepare($cols . "FROM sys_update_users u JOIN sys_updates s ON s.id = u.update_id
                                     WHERE u.user_id = ? AND (u.dev = ? OR u.dev = '') AND s.status = 'scheduled' AND s.start_at > NOW() AND u.started_at IS NULL AND u.done_at IS NULL
                                     ORDER BY s.start_at LIMIT 1");
        $st->execute([$uid, $dev]);
        $r = $st->fetch(PDO::FETCH_ASSOC);
        if ($r) { $r['state'] = 'ask'; return $r; }
    } catch (Throwable $e) { error_log('sys_update_mine: ' . $e->getMessage()); }
    return null;
}

/** Their install starts now (the install screen opened, or «ثبّت الآن» before its time). */
function sys_update_start(PDO $pdo, int $uid, int $id, ?string $dev = null): void
{
    $pdo->prepare("UPDATE sys_update_users u JOIN sys_updates s ON s.id = u.update_id SET u.started_at = NOW()
                   WHERE u.update_id = ? AND u.user_id = ? AND (u.dev = ? OR u.dev = '') AND u.started_at IS NULL AND u.done_at IS NULL AND s.status IN ('scheduled', 'running')")
        ->execute([$id, $uid, $dev ?? sys_update_dev()]);
}

/** «ابدأ» after «تم تثبيت التحديث»: it is not shown again. */
function sys_update_seen(PDO $pdo, int $uid, int $id, ?string $dev = null): void
{
    $pdo->prepare("UPDATE sys_update_users SET seen_at = NOW() WHERE update_id = ? AND user_id = ? AND (dev = ? OR dev = '') AND done_at IS NOT NULL AND seen_at IS NULL")->execute([$id, $uid, $dev ?? sys_update_dev()]);
}

/** A scheduled update whose time came: «بدأ التثبيت» to whoever has not installed it. Finished installs and updates closed. */
function sys_update_scan(PDO $pdo): array
{
    $log = [];
    try {
        sys_update_tables($pdo);
        foreach ($pdo->query("SELECT id, minutes, title FROM sys_updates WHERE status = 'scheduled' AND start_at <= NOW()")->fetchAll(PDO::FETCH_ASSOC) as $s) {
            $go = $pdo->prepare("UPDATE sys_updates SET status = 'running' WHERE id = ? AND status = 'scheduled'");
            $go->execute([(int)$s['id']]);
            if (!$go->rowCount()) continue;   // another request got there first
            $who = $pdo->prepare("SELECT DISTINCT us.username FROM sys_update_users u JOIN users us ON us.id = u.user_id WHERE u.update_id = ? AND u.started_at IS NULL AND u.done_at IS NULL AND us.active = 1");
            $who->execute([(int)$s['id']]);
            $names = array_map('strval', $who->fetchAll(PDO::FETCH_COLUMN));
            if ($names && function_exists('notify_event')) {
                notify_event($pdo, 'sys_update', ['kind' => 'start', 'minutes' => (int)$s['minutes'], 'title' => (string)$s['title'], 'only' => $names,
                    'actor' => '', 'tag' => 'sysup-' . (int)$s['id'], 'force' => true, 'now' => true]);
            }
            $log[] = 'sys_update_start #' . (int)$s['id'];
        }
        // installs whose minutes are over (nobody opened a page since): installed
        $pdo->exec("UPDATE sys_update_users u JOIN sys_updates s ON s.id = u.update_id SET u.done_at = u.started_at + INTERVAL s.minutes MINUTE
                    WHERE u.done_at IS NULL AND u.started_at IS NOT NULL AND u.started_at + INTERVAL s.minutes MINUTE <= NOW()");
        // installed on everyone, or too old to install on whoever never opened the system: finished
        $pdo->exec("UPDATE sys_updates s SET s.status = 'done', s.ended_at = NOW()
                    WHERE s.status = 'running' AND (s.start_at < NOW() - INTERVAL " . SYSUP_DAYS . " DAY
                        OR NOT EXISTS (SELECT 1 FROM sys_update_users u WHERE u.update_id = s.id AND u.done_at IS NULL))");
    } catch (Throwable $e) { error_log('sys_update_scan: ' . $e->getMessage()); }
    return $log;
}

/** The admin page: the last updates, with each person's state. */
function sys_update_recent(PDO $pdo, int $limit = 6): array
{
    sys_update_tables($pdo);
    sys_update_scan($pdo);
    $ups = $pdo->query("SELECT s.*, UNIX_TIMESTAMP(s.start_at) AS start_ts, TIMESTAMPDIFF(SECOND, NOW(), s.start_at) AS to_start FROM sys_updates s ORDER BY s.id DESC LIMIT " . max(1, $limit))->fetchAll(PDO::FETCH_ASSOC);
    $pp = $pdo->prepare("SELECT u.*, us.username, us.role, d.user_agent AS dev_ua, TIMESTAMPDIFF(SECOND, NOW(), u.started_at + INTERVAL ? MINUTE) AS left_s
                         FROM sys_update_users u JOIN users us ON us.id = u.user_id LEFT JOIN user_devices d ON d.user_id = u.user_id AND d.dev_id = u.dev
                         WHERE u.update_id = ? ORDER BY FIELD(us.role, 'admin', 'manager', 'sales'), us.username, u.dev");
    foreach ($ups as &$s) {
        $pp->execute([(int)$s['minutes'], (int)$s['id']]);
        $s['people'] = [];
        foreach ($pp->fetchAll(PDO::FETCH_ASSOC) as $p) {
            if ($p['done_at'] !== null) $p['state'] = 'done';
            elseif ($p['started_at'] !== null) $p['state'] = 'installing';
            elseif ($s['status'] === 'scheduled') $p['state'] = 'waiting';
            elseif ($s['status'] === 'running') $p['state'] = 'not_open';
            else $p['state'] = 'missed';
            $p['dev_label'] = $p['dev'] === '' ? '' : (function_exists('dev_label') ? dev_label((string)$p['dev_ua']) : '');   // which device ('' = all of theirs, from before)
            $s['people'][] = $p;
        }
    }
    unset($s);
    return $ups;
}

/**
 * 🧪 The self-test after an update (sys_update.php?selftest=1) — real checks, quick and read-only:
 *   the files against the fingerprints «فحص النظام» (diagnose.php) has for them · the database: a ping, the tables
 *   it cannot work without, 20 timed queries · PHP: the extensions, the session, the time zone, a hashing run ·
 *   the photo folders can be written · the push keys.
 * 'pub' is what the person's screen shows — no file or table names, only short codes; 'bad' names each problem
 * (Arabic and English), for the admins only.
 */
function sys_update_selftest(PDO $pdo): array
{
    $t0 = hrtime(true);
    $code = fn(string $x): string => substr(md5('f1c:' . $x), 0, 4);
    $msOf = fn(int $a, int $b): float => round(($b - $a) / 1e6, 3);
    $pub = ['files' => [], 'sig' => '', 'tables' => [], 'ntables' => 0, 'db' => null, 'bench' => null, 'ext' => [], 'sess' => false, 'tz' => '', 'cpu' => null, 'fs' => [], 'push' => false];
    $bad = [];
    $add = function (string $ar, string $en) use (&$bad) { $bad[] = ['ar' => $ar, 'en' => $en]; };
    // 📁 the files, as «فحص النظام» checks them
    $src = @file_get_contents(__DIR__ . '/diagnose.php');
    if ($src !== false && preg_match('~/\*EXPECTED\*/\[(.*?)\]/\*/EXPECTED\*/~s', $src, $m)
        && preg_match_all("~'([A-Za-z0-9_./-]+)'\s*=>\s*'([0-9a-f]{32})'~", $m[1], $mm, PREG_SET_ORDER)) {
        $all = '';
        foreach ($mm as [, $f, $want]) {
            $path = __DIR__ . '/' . $f;
            $got = (strpos($f, '..') === false && is_file($path)) ? (string)md5_file($path) : '';
            $pub['files'][] = [$code($f), substr($got, 0, 16), $got === $want ? 1 : 0, $got !== '' ? (int)filesize($path) : 0];
            $all .= $got;
            if ($got === '') $add('📁 ' . $f . ' — غير موجود على السيرفر', '📁 ' . $f . ' — missing on the server');
            elseif ($got !== $want) $add('📁 ' . $f . ' — نسخة مختلفة، ارفعه مرة أخرى', '📁 ' . $f . ' — a different version, upload it again');
        }
        $pub['sig'] = substr(sha1($all), 0, 12);
    } else $add('📁 diagnose.php — بصمات الملفات غير موجودة، ارفعه مرة أخرى', '📁 diagnose.php — no file fingerprints, upload it again');
    // 🗄️ the database
    try {
        $a = hrtime(true); $pdo->query('SELECT 1')->fetchColumn(); $pub['db'] = $msOf($a, hrtime(true));
        $have = array_flip(array_map('strval', $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN)));
        $pub['ntables'] = count($have);
        foreach (SYSUP_TABLES as $t) {
            $ok = isset($have[$t]); $ms = 0.0;
            if ($ok) { try { $a = hrtime(true); $pdo->query('SELECT 1 FROM `' . $t . '` LIMIT 1')->fetchAll(); $ms = $msOf($a, hrtime(true)); } catch (Throwable $e) { $ok = false; } }
            $pub['tables'][] = [$code($t), $ok ? 1 : 0, $ms];
            if (!$ok) $add('🗄️ الجدول ' . $t . ' لا يعمل', '🗄️ The table ' . $t . ' does not work');
        }
        $lat = [];
        for ($i = 0; $i < 20; $i++) { $a = hrtime(true); $pdo->query('SELECT 1')->fetchColumn(); $lat[] = hrtime(true) - $a; }
        $samples = array_map(fn($x) => round($x / 1e6, 3), $lat);   // in the order they ran, for the screen's graph
        sort($lat);
        $pub['bench'] = ['n' => 20, 'p50' => round($lat[9] / 1e6, 3), 'p95' => round($lat[18] / 1e6, 3), 'max' => round($lat[19] / 1e6, 3), 'samples' => $samples];
    } catch (Throwable $e) { $add('🗄️ قاعدة البيانات لا تستجيب كما يجب', '🗄️ The database does not answer as it should'); }
    // ⚙️ PHP (the same extensions «فحص النظام» asks for)
    foreach (['pdo_mysql', 'openssl', 'mbstring', 'curl', 'json'] as $x) {
        $ok = extension_loaded($x); $pub['ext'][] = [$x, $ok ? 1 : 0];
        if (!$ok) $add('⚙️ إضافة PHP ' . $x . ' غير مفعّلة — من hPanel ← PHP Extensions', '⚙️ The PHP extension ' . $x . ' is off — hPanel → PHP Extensions');
    }
    $pub['sess'] = session_status() === PHP_SESSION_ACTIVE;
    $pub['tz'] = date_default_timezone_get();
    $buf = str_repeat("F1C\0selftest", 262144);   // 3 MB
    $a = hrtime(true); md5($buf); sha1($buf); $pub['cpu'] = ['mb' => round(strlen($buf) * 2 / 1048576, 1), 'ms' => $msOf($a, hrtime(true))];
    unset($buf);
    // 💾 the photo folders (or the folder they will be made in) can be written
    foreach (['uploads/car_images', 'uploads/check_photos'] as $d) {
        $p = __DIR__ . '/' . $d;
        while (!is_dir($p) && strlen($p) > strlen(__DIR__)) $p = dirname($p);
        $ok = is_writable($p); $pub['fs'][] = [$code($d), $ok ? 1 : 0];
        if (!$ok) $add('💾 المجلد ' . $d . ' لا يقبل حفظ الصور — اجعل صلاحياته 755', '💾 The folder ' . $d . ' cannot save photos — set it to 755');
    }
    // 🔔 the push keys (made the first time a phone turns notifications on)
    try { $pub['push'] = function_exists('push_setting') && push_setting($pdo, 'vapid_public') !== ''; } catch (Throwable $e) {}
    $pub['ms'] = $msOf($t0, hrtime(true));
    return ['pub' => $pub, 'bad' => $bad];
}

/**
 * The self-test of someone's update found problems: the admins are told once per update (the first person to see
 * them), with the problems by name; the update keeps them for the admin page. → true when the admins know.
 */
function sys_update_selftest_tell(PDO $pdo, int $uid, int $id, array $bad): bool
{
    if (!$bad || $id <= 0) return false;
    try {
        $own = $pdo->prepare("SELECT s.title FROM sys_update_users u JOIN sys_updates s ON s.id = u.update_id WHERE u.update_id = ? AND u.user_id = ?");
        $own->execute([$id, $uid]);
        $title = $own->fetchColumn();
        if ($title === false) return false;   // not this person's update
        $json = json_encode(array_slice($bad, 0, 20), JSON_UNESCAPED_UNICODE);
        $mark = function () use ($pdo, $json, $id): int {
            $st = $pdo->prepare("UPDATE sys_updates SET test_warn = ? WHERE id = ? AND test_warn IS NULL");
            $st->execute([$json, $id]);
            return $st->rowCount();
        };
        try { $first = $mark(); }
        catch (Throwable $e) { $pdo->exec("ALTER TABLE sys_updates ADD COLUMN IF NOT EXISTS test_warn TEXT NULL"); $first = $mark(); }   // a table from before the self-test
        if ($first && function_exists('notify_event')) {
            $admins = array_map('strval', $pdo->query("SELECT username FROM users WHERE role = 'admin' AND active = 1")->fetchAll(PDO::FETCH_COLUMN));
            if ($admins) notify_event($pdo, 'sys_update', ['kind' => 'warn', 'title' => (string)$title, 'items_ar' => array_column(array_slice($bad, 0, 5), 'ar'), 'items_en' => array_column(array_slice($bad, 0, 5), 'en'),
                'more' => max(0, count($bad) - 5), 'only' => $admins, 'actor' => '', 'tag' => 'sysup-warn-' . $id, 'force' => true, 'now' => true]);
        }
        return true;
    } catch (Throwable $e) { error_log('sys_update_selftest_tell: ' . $e->getMessage()); return false; }
}
