<?php
/*
 * push_helpers.php — phone notifications for First 1 Car (Web Push).
 *
 * Works on Android (Chrome / Edge / Samsung Internet, in the browser or as an
 * installed app) and on iPhone / iPad (iOS 16.4+, once the site is added to
 * the Home Screen). No outside service or monthly fee: the server signs and
 * encrypts every message itself (VAPID + RFC 8291 "aes128gcm") and hands it to
 * Apple's / Google's push service, which delivers it to the phone.
 *
 *   notify_event($pdo, 'car_sold', [...])   call after a successful save.
 *
 * Messages are sent AFTER the page has answered (the user never waits), and a
 * failure is only logged — a notification can never break a sale or transfer.
 * Who receives what is set by the admin on notifications_admin.php.
 *
 * Tables create themselves on first use (same pattern the app already uses):
 *   push_subscriptions  one row per phone / browser that enabled notifications
 *   notify_log          every event that was announced
 *   notify_inbox        who it was for (each user's history on notifications.php)
 *   settings            VAPID keys, the rules and options (shared table)
 */

/* ════════════════════════ events ════════════════════════ */
function notify_events(): array
{
    // key => [ar, en, icon, default roles, on by default, "the person concerned" (null = not used), group]
    //   the person concerned = whoever the event is about: the one who reserved the car,
    //   the staff of the branch a car is moving to, the salesperson of a bank request…
    return [
        'car_added'        => ['إضافة سيارة جديدة',          'New car added',              '🚗', ['admin'], true, null, 'live'],
        'shipment_received'=> ['استلام شحنة',                 'Shipment received',          '📦', ['admin'], true, null, 'live'],
        'car_transferred'  => ['نقل سيارة بين الفروع',        'Car transferred',            '🔄', ['admin'], true, null, 'live'],
        'car_reserved'     => ['حجز سيارة',                   'Car reserved',               '🔒', ['admin'], true, null, 'live'],
        'reserve_cancelled'=> ['إلغاء حجز',                   'Reservation cancelled',      '↩️', ['admin'], true, null, 'live'],
        'price_reserved'   => ['تغيّر سعر سيارة محجوزة',       'Price changed on a reserved car', '🏷️', [], true, true, 'live'],
        'car_sold'         => ['بيع سيارة',                   'Car sold',                   '💰', ['admin'], true, null, 'live'],
        'sale_celebrate'   => ['احتفال بالبيع (دون اسم البائع)', 'Sale celebration (no seller name)', '🎉', ['admin', 'manager', 'sales'], true, null, 'live'],
        'last_car'         => ['آخر سيارة من موديل / لون',     'Last car of a model / colour', '⚠️', ['admin', 'manager'], true, null, 'live'],
        'amana_out'        => ['خروج سيارة أمانة',            'Car out on consignment',     '🔶', ['admin'], true, null, 'live'],
        'amana_closed'     => ['إغلاق أمانة كبيع',            'Consignment closed as sale', '✅', ['admin'], true, null, 'live'],
        'amana_returned'   => ['رجوع سيارة من الأمانة',        'Consignment returned',       '🏠', ['admin'], true, null, 'live'],
        'sale_returned'    => ['إرجاع سيارة مباعة للمخزون',    'Sold car returned to stock', '⏪', ['admin'], true, null, 'live'],
        'car_edited'       => ['تعديل بيانات سيارة',           'Car details edited',         '✏️', ['admin'], true, null, 'live'],
        'price_changed'    => ['تغيير سعر',                    'Price changed',              '📈', ['admin'], true, null, 'live'],
        'bank_decision'    => ['رد البنك على طلب تقسيط',       'Bank decision on installment', '🏦', [], true, true, 'live'],
        // attendance (bashma) — who receives them is chosen on notifications_admin.php
        'att_in'           => ['تسجيل حضور',                   'Clock in',                   '🟢', ['admin'], true, null, 'live'],
        'att_out'          => ['تسجيل انصراف',                 'Clock out',                  '🔵', ['admin'], true, null, 'live'],
        // automatic reminders (notify_cron.php)
        'reserve_old'      => ['حجز قديم',                     'Old reservation',            '⏰', ['admin'], true, true, 'remind'],
        'stock_aged'       => ['سيارات مضى عليها وقت طويل في المخزون (أسبوعياً)', 'Cars in stock too long (weekly)', '🐢', ['admin', 'manager'], true, null, 'remind'],
        'amana_long'       => ['سيارة أمانة خارج المعرض لمدة طويلة',        'Consignment out too long',   '🔶', ['admin'], true, true, 'remind'],
        'bank_waiting'     => ['تأخر رد البنك على طلب تقسيط',     'Bank has not replied',       '⌛', ['admin', 'manager'], true, null, 'remind'],
        'clockout_forgot'  => ['تذكير بتسجيل الانصراف (للموظف نفسه)', 'Forgot to clock out (to the employee)', '🌙', [], true, true, 'remind'],
        // receiving transferred cars
        'transfer_incoming'=> ['سيارة في الطريق إلى فرعك (زر «تم الاستلام»)', 'Car on its way to your branch', '🚚', [], true, true, 'transfer'],
        'duty_start'       => ['بدء مهلة تأكيد الاستلام',          'Time to confirm has started', '⏱️', ['admin'], true, true, 'transfer'],
        'duty_warn'        => ['اقتراب إيقاف النظام',          'About to be locked',         '⚠️', ['admin'], true, true, 'transfer'],
        'duty_done'        => ['أنجز المطلوب وينتظر فتح النظام',   'Confirmed everything, waiting to be unlocked', '✅', ['admin'], true, null, 'transfer'],
        'duty_unlocked'    => ['فتح النظام من الإدارة',                'Unlocked by the admin',      '🔓', [], true, true, 'transfer'],
        'transfer_missing' => ['بلاغ: سيارة منقولة لم تصل',        'Report: transferred car did not arrive', '❗', ['admin'], true, true, 'transfer'],
        'transfer_resolved'=> ['قرار الإدارة في بلاغ «لم تصل»',    'Decision on a "did not arrive" report', '🛠️', [], true, true, 'transfer'],
        'transfer_received'=> ['تأكيد استلام سيارة منقولة',       'Transferred car received',   '📥', ['admin'], true, true, 'transfer'],
        'transfer_unconfirmed' => ['لم يكن أحد في الفرع للاستلام (24 ساعة)', 'Nobody at the branch to receive (24 h)', '🏖️', ['admin'], true, null, 'transfer'],
        // surprise stock check (جرد مفاجئ)
        'must_remind'      => ['تذكير برسالة إلزامية لم تُقرأ',      'Reminder: a mandatory message not read', '🔒', [], true, true, 'live'],
        'must_edited'      => ['تعديل رسالة إلزامية',               'A mandatory message was edited', '✏️', [], true, true, 'live'],
        // to the admins (and the sender): what happened with a mandatory message
        'must_locked'      => ['إغلاق النظام برسالة إلزامية (على من أُغلق)', 'System closed by a mandatory message (on whom)', '🔒', ['admin'], true, true, 'live'],
        'must_answer'      => ['تأكيد رسالة إلزامية وإجابة السؤال',  'A mandatory message confirmed, with the answer', '✅', ['admin'], true, true, 'live'],
        'must_wrong'       => ['إجابة خاطئة على سؤال رسالة إلزامية', 'Wrong answer on a mandatory message', '❌', ['admin'], true, true, 'live'],
        'loc_ping'         => ['طلب تأكيد التواجد في الفرع',       'Asked to confirm you are at the branch', '📍', [], true, true, 'live'],
        'sys_update'       => ['تحديث النظام',                      'System update',              '📲', [], true, true, 'live'],
        'loc_result'       => ['نتيجة تأكيد التواجد',              'Location confirmation result', '📍', ['admin'], true, null, 'live'],
        'weekly_card'      => ['التقرير الأسبوعي لكل فرع (السبت)', 'Weekly branch report (Saturday)', '🗓️', ['admin'], true, null, 'live'],
        'login_new'        => ['تسجيل دخول من جهاز جديد',         'Sign-in from a new device',  '🔐', ['admin'], true, null, 'live'],
        'check_plan'       => ['اقتراح جرد مفاجئ ينتظر موافقتك',  'A surprise check waiting for your approval', '🎲', ['admin'], true, null, 'check'],
        'check_start'      => ['بدء جرد مفاجئ',                 'Surprise stock check started', '📋', ['admin'], true, true, 'check'],
        'check_item'       => ['تأكيد كل سيارة أثناء الجرد',    'Each car confirmed during a check', '🔎', ['admin'], true, null, 'check'],
        'check_tick'       => ['الوقت المتبقي للجرد (منتصف المدة)', 'Stock check time left (half-way)', '⏳', ['admin'], true, true, 'check'],
        'check_warn'       => ['اقتراب انتهاء وقت الجرد',        'Stock check time almost up', '⚠️', ['admin'], true, true, 'check'],
        'check_done'       => ['نتيجة الجرد',                    'Stock check result',         '✅', ['admin'], true, null, 'check'],
        'check_suspect'    => ['جرد: سرعة أو موقع مشبوه (للإدارة)', 'Stock check: suspicious speed or place (admins)', '🕵️', ['admin'], true, null, 'check'],
        'check_time_req'   => ['طلب وقت إضافي للجرد',            'More time asked for a stock check', '⏳', ['admin'], true, null, 'check'],
        'check_time_ans'   => ['الرد على طلب الوقت الإضافي (للمكلَّف)', 'The answer about more time (to the person)', '⏳', [], true, true, 'check'],
        'check_place'      => ['تعديل مكان الجرد (للمكلَّف والإدارة)', 'Stock check place changed (the person and admins)', '📍', ['admin'], true, true, 'check'],
        'check_case'       => ['سيارة غير موجودة: نتيجة إعادة الفحص', 'Missing car: the re-check result', '🔎', ['admin'], true, null, 'check'],
        'check_pair'       => ['نتيجة الجرد المزدوج',            'Double check result',        '👥', ['admin'], true, null, 'check'],
        // stopping the system (manual, stock check, transfers) — every admin always gets it
        'user_locked'      => ['إيقاف النظام عن موظف (يدوي أو تلقائي)', 'System stopped for someone (manual or automatic)', '🔒', ['admin'], true, true, 'lock'],
        'lock_reason'      => ['تعديل سبب إيقاف النظام',             'Stop reason changed', '✏️', ['admin'], true, true, 'lock'],
        'lock_countdown'   => ['عدّاد إيقاف البصمة',                  'Clock-in countdown', '⏳', ['admin'], true, true, 'lock'],
        'lock_basma'       => ['قرار البصمة أثناء الإيقاف',           'Clock-in decision during a stop', '⏱️', ['admin'], true, true, 'lock'],
        // security
        'login_failed'     => ['محاولات دخول خاطئة',           'Failed sign-in attempts',    '🔐', ['admin'], true, null, 'security'],
        'sensitive_change' => ['تغيير حساس (شاسيه / سيارة مباعة / تخفيض سعر)', 'Sensitive change (chassis / sold car / price cut)', '🚨', ['admin'], true, null, 'security'],
        // permissions page: the admins get a summary, each person whose permissions changed gets their own list
        'perm_changed'     => ['تغيير الصلاحيات (للإدارة)',     'Permissions changed (to the admins)', '🔐', ['admin'], true, null, 'security'],
        'perm_mine'        => ['تم تغيير صلاحياتك (للموظف نفسه)', 'Your permissions changed (to the person)', '🔑', [], true, true, 'security'],
    ];
}

/** Events that appear in the dashboard's live activity (never attendance or security). */
function notify_activity_events(): array
{
    return ['car_added', 'shipment_received', 'car_transferred', 'transfer_received', 'car_reserved', 'reserve_cancelled',
            'car_sold', 'amana_out', 'amana_closed', 'amana_returned', 'sale_returned', 'car_edited', 'price_changed'];
}

/** Settings for the automatic reminders (notifications_admin.php). */
function notify_smart(PDO $pdo): array
{
    $o = json_decode(push_setting($pdo, 'notify_smart', ''), true) ?: [];
    $int = fn($k, $d, $lo, $hi) => max($lo, min($hi, (int)($o[$k] ?? $d)));
    return [
        'reserve_days' => $int('reserve_days', 5, 1, 60),     // remind after N days, then every N days
        'aged_days'    => $int('aged_days', 90, 15, 365),     // "in stock for more than N days"
        'aged_dow'     => $int('aged_dow', 6, 0, 6),          // weekly on this day (0 = Sunday … 6 = Saturday)
        'amana_days'   => $int('amana_days', 14, 1, 120),
        'bank_days'    => $int('bank_days', 3, 1, 30),
        'clockout_at'  => preg_match('/^\d{2}:\d{2}$/', $o['clockout_at'] ?? '') ? $o['clockout_at'] : '23:00',
        'fail_count'   => $int('fail_count', 5, 3, 20),
    ];
}

/**
 * Receiving transferred cars (notifications_admin.php → «استلام العربيات»):
 *   lock   lock the system for whoever did not confirm in time
 *   hours  time to confirm, counted from when the person is at the branch
 *   warn   minutes before the lock when they (and the admin) are warned
 *   auto_unlock  unlock by itself once everything is confirmed (off = only the admin unlocks)
 *   branches[name] = [confirm => does this place confirm at all (storage: no), users => who confirms]
 */
function transfer_rules(PDO $pdo): array
{
    $o = json_decode(push_setting($pdo, 'transfer_rules', ''), true) ?: [];
    $out = [
        'lock'        => array_key_exists('lock', $o) ? !empty($o['lock']) : true,
        'hours'       => max(0.5, min(24, round((float)($o['hours'] ?? 2) * 2) / 2)),
        'warn'        => max(5, min(240, (int)($o['warn'] ?? 30))),
        'auto_unlock' => !empty($o['auto_unlock']),
        'branches'    => [],
    ];
    try { $rows = $pdo->query("SELECT name, branch_type FROM branches ORDER BY id")->fetchAll(PDO::FETCH_ASSOC); } catch (Throwable $e) { $rows = []; }
    foreach ($rows as $b) {
        $r = is_array($o['branches'][$b['name']] ?? null) ? $o['branches'][$b['name']] : null;
        $out['branches'][$b['name']] = [
            'confirm' => $r && array_key_exists('confirm', $r) ? !empty($r['confirm']) : (($b['branch_type'] ?? '') !== 'storage'),
            'users'   => $r ? array_values(array_unique(array_map('intval', (array)($r['users'] ?? [])))) : [],
        ];
    }
    return $out;
}

/** Does a car moving to this place need «استلمت»? (storage / unknown place: no) */
function transfer_needs_confirm(PDO $pdo, string $branch): bool
{
    static $r = null;
    if ($r === null) $r = transfer_rules($pdo);
    return !empty($r['branches'][$branch]['confirm']);
}

/** People clocked in at a branch right now: [userId => username]. */
function transfer_clocked_in(PDO $pdo, string $branch): array
{
    try {
        $st = $pdo->prepare("SELECT DISTINCT u.id, u.username FROM attendance_logs a JOIN users u ON u.id = a.user_id
                             WHERE u.active = 1 AND a.branch_name = ? AND a.clock_in >= CURDATE() AND a.clock_out IS NULL");
        $st->execute([$branch]);
        $out = [];
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) $out[(int)$r['id']] = (string)$r['username'];
        return $out;
    } catch (Throwable $e) { return []; }   // no attendance table yet
}

/**
 * Who has to confirm at a branch right now (the clock runs only for them):
 * the people the admin chose for that branch who are clocked in there — or,
 * if nobody was chosen, anyone clocked in there. [userId => username]
 */
function transfer_responsible(PDO $pdo, string $branch): array
{
    $users = transfer_rules($pdo)['branches'][$branch]['users'] ?? [];
    $in = transfer_clocked_in($pdo, $branch);
    return $users ? array_intersect_key($in, array_flip($users)) : $in;
}

/**
 * Who hears "a car is on its way to your branch": the chosen people of that
 * branch (even before they clock in), otherwise whoever is clocked in there.
 * Returns usernames.
 */
function notify_branch_staff(PDO $pdo, string $branch): array
{
    $users = transfer_rules($pdo)['branches'][$branch]['users'] ?? [];
    if ($users) {
        $in = implode(',', array_map('intval', $users));
        return array_map('strval', $pdo->query("SELECT username FROM users WHERE active = 1 AND id IN ($in)")->fetchAll(PDO::FETCH_COLUMN));
    }
    return array_values(transfer_clocked_in($pdo, $branch));
}

/** The branches that are "mine": where I confirm, or where I clocked in today. */
function transfer_my_branches(PDO $pdo, int $uid): array
{
    $mine = [];
    foreach (transfer_rules($pdo)['branches'] as $name => $b) if (in_array($uid, $b['users'], true)) $mine[] = $name;
    try {
        $st = $pdo->prepare("SELECT DISTINCT branch_name FROM attendance_logs WHERE user_id = ? AND clock_in >= CURDATE() AND clock_out IS NULL");
        $st->execute([$uid]);
        $mine = array_merge($mine, $st->fetchAll(PDO::FETCH_COLUMN));
    } catch (Throwable $e) {}
    return array_values(array_unique(array_filter($mine)));
}

/** True the first time a key is seen — so a reminder is sent only once. */
function notify_once(PDO $pdo, string $key): bool
{
    push_tables($pdo);
    $st = $pdo->prepare("INSERT IGNORE INTO notify_once (k, at) VALUES (?, NOW())");
    $st->execute([mb_substr($key, 0, 120)]);
    return $st->rowCount() > 0;
}

/* ════════════════════════ storage ════════════════════════ */
function push_tables(PDO $pdo): void
{
    static $done = false;
    if ($done) return;
    $pdo->exec("CREATE TABLE IF NOT EXISTS settings (
        setting_key   VARCHAR(64) PRIMARY KEY,
        setting_value TEXT,
        updated_by    VARCHAR(64),
        updated_at    DATETIME
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("CREATE TABLE IF NOT EXISTS push_subscriptions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        endpoint TEXT NOT NULL,
        endpoint_hash CHAR(64) NOT NULL UNIQUE,
        p256dh VARCHAR(255) NOT NULL,
        auth VARCHAR(64) NOT NULL,
        device VARCHAR(120) NULL,
        user_agent VARCHAR(255) NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        last_ok_at DATETIME NULL,
        last_error VARCHAR(255) NULL,
        fail_count INT NOT NULL DEFAULT 0,
        INDEX idx_user (user_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("CREATE TABLE IF NOT EXISTS notify_log (
        id INT AUTO_INCREMENT PRIMARY KEY,
        event VARCHAR(40) NOT NULL,
        title VARCHAR(200) NOT NULL,
        body TEXT NULL,
        url VARCHAR(255) NULL,
        actor VARCHAR(100) NULL,
        recipients INT NOT NULL DEFAULT 0,
        devices INT NOT NULL DEFAULT 0,
        delivered INT NOT NULL DEFAULT 0,
        failed INT NOT NULL DEFAULT 0,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_time (created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("CREATE TABLE IF NOT EXISTS notify_inbox (
        id INT AUTO_INCREMENT PRIMARY KEY,
        log_id INT NOT NULL,
        user_id INT NOT NULL,
        seen_at DATETIME NULL,
        read_at DATETIME NULL,
        INDEX idx_user (user_id, log_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    // older installs: add 'shown in the system' / 'message read' — what was sent before counts as already seen
    try {
        $cols = $pdo->query("SHOW COLUMNS FROM notify_inbox")->fetchAll(PDO::FETCH_COLUMN);
        if (!in_array('seen_at', $cols, true)) {
            $pdo->exec("ALTER TABLE notify_inbox ADD seen_at DATETIME NULL, ADD read_at DATETIME NULL");
            $pdo->exec("UPDATE notify_inbox SET seen_at = NOW(), read_at = NOW()");
        }
    } catch (Throwable $e) { error_log('notify_inbox upgrade: ' . $e->getMessage()); }
    // "تمام" confirmations + a private link for the buttons inside a phone notification
    try {
        $cols = $pdo->query("SHOW COLUMNS FROM notify_inbox")->fetchAll(PDO::FETCH_COLUMN);
        if (!in_array('ack_at', $cols, true)) $pdo->exec("ALTER TABLE notify_inbox ADD ack_at DATETIME NULL, ADD tok CHAR(24) NULL, ADD INDEX idx_tok (tok)");
        $cols = $pdo->query("SHOW COLUMNS FROM notify_log")->fetchAll(PDO::FETCH_COLUMN);
        if (!in_array('need_ack', $cols, true)) $pdo->exec("ALTER TABLE notify_log ADD need_ack TINYINT NOT NULL DEFAULT 0, ADD ref VARCHAR(255) NULL");
    } catch (Throwable $e) { error_log('notify upgrade (ack): ' . $e->getMessage()); }
    $pdo->exec("CREATE TABLE IF NOT EXISTS notify_once (
        k VARCHAR(120) PRIMARY KEY,
        at DATETIME NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("CREATE TABLE IF NOT EXISTS notify_scheduled (
        id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(200) NOT NULL,
        body TEXT NOT NULL,
        user_ids TEXT NOT NULL,
        need_ack TINYINT NOT NULL DEFAULT 0,
        send_at DATETIME NOT NULL,
        created_by VARCHAR(100) NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        sent_log_id INT NULL,
        cancelled TINYINT NOT NULL DEFAULT 0,
        INDEX idx_due (sent_log_id, cancelled, send_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("CREATE TABLE IF NOT EXISTS activity_log (
        id INT AUTO_INCREMENT PRIMARY KEY,
        event VARCHAR(40) NOT NULL,
        title VARCHAR(200) NOT NULL,
        actor VARCHAR(100) NULL,
        url VARCHAR(255) NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_time (created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("CREATE TABLE IF NOT EXISTS transfer_duty (
        movement_id INT NOT NULL,
        user_id INT NOT NULL,
        started_at DATETIME NOT NULL,
        deadline DATETIME NOT NULL,
        warned TINYINT NOT NULL DEFAULT 0,
        locked TINYINT NOT NULL DEFAULT 0,
        PRIMARY KEY (movement_id, user_id),
        INDEX idx_user (user_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("CREATE TABLE IF NOT EXISTS user_locks (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        reason VARCHAR(255) NULL,
        locked_at DATETIME NOT NULL,
        done_at DATETIME NULL,
        unlocked_at DATETIME NULL,
        unlocked_by VARCHAR(100) NULL,
        INDEX idx_user (user_id, unlocked_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("CREATE TABLE IF NOT EXISTS stock_checks (
        id INT AUTO_INCREMENT PRIMARY KEY,
        branch VARCHAR(100) NOT NULL,
        note VARCHAR(255) NULL,
        minutes INT NOT NULL,
        lock_on TINYINT NOT NULL DEFAULT 1,
        created_by VARCHAR(100) NULL,
        created_at DATETIME NOT NULL,
        deadline DATETIME NOT NULL,
        warned TINYINT NOT NULL DEFAULT 0,
        status VARCHAR(20) NOT NULL DEFAULT 'active',
        finished_at DATETIME NULL,
        finished_by VARCHAR(100) NULL,
        INDEX idx_status (status)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    try {
        $cols = $pdo->query("SHOW COLUMNS FROM stock_checks")->fetchAll(PDO::FETCH_COLUMN);
        if (!in_array('watchers', $cols, true)) $pdo->exec("ALTER TABLE stock_checks ADD watchers TEXT NULL, ADD half_sent TINYINT NOT NULL DEFAULT 0");
    } catch (Throwable $e) { error_log('stock_checks upgrade: ' . $e->getMessage()); }
    $pdo->exec("CREATE TABLE IF NOT EXISTS stock_check_users (
        check_id INT NOT NULL,
        user_id INT NOT NULL,
        PRIMARY KEY (check_id, user_id),
        INDEX idx_user (user_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("CREATE TABLE IF NOT EXISTS stock_check_items (
        id INT AUTO_INCREMENT PRIMARY KEY,
        check_id INT NOT NULL,
        car_id INT NOT NULL DEFAULT 0,
        label VARCHAR(200) NOT NULL,
        chassis VARCHAR(100) NULL,
        state VARCHAR(10) NULL,
        note VARCHAR(255) NULL,
        marked_by VARCHAR(100) NULL,
        marked_at DATETIME NULL,
        INDEX idx_check (check_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    try {   // what kind of stop, who did it, and what happened to the clock-in
        $cols = $pdo->query("SHOW COLUMNS FROM user_locks")->fetchAll(PDO::FETCH_COLUMN);
        if (!in_array('kind', $cols, true)) $pdo->exec("ALTER TABLE user_locks ADD kind VARCHAR(20) NOT NULL DEFAULT 'transfer', ADD locked_by VARCHAR(100) NULL, ADD basma VARCHAR(20) NULL, ADD att_log_id INT NULL");
    } catch (Throwable $e) { error_log('user_locks upgrade: ' . $e->getMessage()); }
    try {   // why a clock-in was stopped (shown in attendance)
        $cols = $pdo->query("SHOW COLUMNS FROM attendance_logs")->fetchAll(PDO::FETCH_COLUMN);
        if ($cols && !in_array('stop_reason', $cols, true)) $pdo->exec("ALTER TABLE attendance_logs ADD stop_reason TEXT NULL");
    } catch (Throwable $e) {}   // no attendance table yet
    try {   // ⏳ countdown before the clock-in stops (real, or only to put on pressure)
        $cols = $pdo->query("SHOW COLUMNS FROM user_locks")->fetchAll(PDO::FETCH_COLUMN);
        if (!in_array('cd_until', $cols, true)) $pdo->exec("ALTER TABLE user_locks ADD cd_until DATETIME NULL, ADD cd_fake TINYINT NOT NULL DEFAULT 0, ADD cd_mins INT NULL, ADD cd_done TINYINT NOT NULL DEFAULT 0");
        if (!in_array('cd_msg', $cols, true)) $pdo->exec("ALTER TABLE user_locks ADD cd_msg TEXT NULL");   // the message shown with the countdown
    } catch (Throwable $e) { error_log('user_locks countdown: ' . $e->getMessage()); }
    try {   // once: take «real / fake» out of countdown notices sent before only admins were told (they reached everyone)
        if (push_setting($pdo, 'cd_type_scrub', '') === '') {
            $rows = $pdo->query("SELECT id, body FROM notify_log WHERE event = 'lock_countdown' AND ref IS NULL")->fetchAll(PDO::FETCH_ASSOC);
            $up = $pdo->prepare("UPDATE notify_log SET body = ? WHERE id = ?");
            foreach ($rows as $r) {
                $keep = array_filter(explode("\n", (string)$r['body']), fn($ln) => !preg_match('/🎭|وهمي|حقيقي|⏹ تم إيقاف البصمة الآن|\bfake\b|\breal\b|clock-in has been stopped/iu', $ln));
                $up->execute([implode("\n", $keep), (int)$r['id']]);
            }
            // written directly: push_setting_set() would call push_tables() again from inside itself
            $pdo->prepare("INSERT INTO settings (setting_key, setting_value, updated_by, updated_at) VALUES ('cd_type_scrub', ?, 'system', NOW())
                           ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)")->execute([date('Y-m-d H:i:s')]);
        }
    } catch (Throwable $e) { error_log('cd_type_scrub: ' . $e->getMessage()); }
    try {   // long reasons (up to 1500 characters): widen the old 255 columns once
        foreach ([['user_locks', 'reason'], ['attendance_logs', 'stop_reason']] as [$t, $c]) {
            $ty = $pdo->query("SHOW COLUMNS FROM `$t` LIKE '$c'")->fetch(PDO::FETCH_ASSOC);
            if ($ty && stripos((string)$ty['Type'], 'varchar') === 0) $pdo->exec("ALTER TABLE `$t` MODIFY `$c` TEXT NULL");
        }
    } catch (Throwable $e) { error_log('reason columns: ' . $e->getMessage()); }
    $pdo->exec("CREATE TABLE IF NOT EXISTS transfer_issues (
        movement_id INT PRIMARY KEY,
        reported_by VARCHAR(100) NOT NULL,
        reported_at DATETIME NOT NULL,
        note VARCHAR(255) NULL,
        status VARCHAR(20) NOT NULL DEFAULT 'open',
        resolved_by VARCHAR(100) NULL,
        resolved_at DATETIME NULL,
        resolution VARCHAR(255) NULL,
        INDEX idx_status (status)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("CREATE TABLE IF NOT EXISTS transfer_receipts (
        movement_id INT PRIMARY KEY,
        received_by VARCHAR(100) NOT NULL,
        received_at DATETIME NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $done = true;
}

function push_setting(PDO $pdo, string $key, string $default = ''): string
{
    try {
        $st = $pdo->prepare("SELECT setting_value FROM settings WHERE setting_key = ? LIMIT 1");
        $st->execute([$key]);
        $v = $st->fetchColumn();
        return $v === false || $v === null ? $default : (string)$v;
    } catch (Throwable $e) { return $default; }
}

function push_setting_set(PDO $pdo, string $key, string $value, string $by = ''): void
{
    push_tables($pdo);
    $pdo->prepare("INSERT INTO settings (setting_key, setting_value, updated_by, updated_at) VALUES (?, ?, ?, NOW())
                   ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_by = VALUES(updated_by), updated_at = NOW()")
        ->execute([$key, $value, $by]);
}

/* who gets what + options (admin page) */
function notify_rules(PDO $pdo): array
{
    $saved = json_decode(push_setting($pdo, 'notify_rules', ''), true);
    $out = [];
    foreach (notify_events() as $ev => $meta) {
        $r = is_array($saved[$ev] ?? null) ? $saved[$ev] : null;
        $out[$ev] = [
            'on'    => $r ? !empty($r['on']) : ($meta[4] ?? true),
            'roles' => $r ? array_values(array_intersect((array)($r['roles'] ?? []), ['admin', 'manager', 'sales'])) : $meta[3],
            'plus'  => $r ? array_values(array_map('intval', (array)($r['plus'] ?? []))) : [],   // extra users
            'minus' => $r ? array_values(array_map('intval', (array)($r['minus'] ?? []))) : [],  // excluded users
            // the person concerned (the one who reserved, the branch staff…) — null when the event has none
            'owner' => ($meta[5] ?? null) === null ? null : ($r && array_key_exists('owner', $r) ? !empty($r['owner']) : (bool)$meta[5]),
        ];
    }
    return $out;
}

function notify_options(PDO $pdo): array
{
    $o = json_decode(push_setting($pdo, 'notify_options', ''), true) ?: [];
    return [
        'self'       => !empty($o['self']),                       // also notify the person who did it
        'quiet'      => !empty($o['quiet']),
        'quiet_from' => preg_match('/^\d{2}:\d{2}$/', $o['quiet_from'] ?? '') ? $o['quiet_from'] : '23:00',
        'quiet_to'   => preg_match('/^\d{2}:\d{2}$/', $o['quiet_to'] ?? '')   ? $o['quiet_to']   : '08:00',
        'lang'       => ($o['lang'] ?? 'ar') === 'en' ? 'en' : 'ar',
    ];
}

/* ════════════════════════ base64url / keys ════════════════════════ */
function b64u_enc(string $b): string { return rtrim(strtr(base64_encode($b), '+/', '-_'), '='); }
function b64u_dec(string $s): string
{
    $s = strtr(trim($s), '-_', '+/');
    return (string)base64_decode($s . str_repeat('=', (4 - strlen($s) % 4) % 4), true);
}

/** The server's VAPID key pair — created once, kept in settings. */
function push_vapid(PDO $pdo): array
{
    static $cache = null;
    if ($cache) return $cache;
    push_tables($pdo);
    $pem = push_setting($pdo, 'vapid_private_pem');
    $pub = push_setting($pdo, 'vapid_public');
    if ($pem === '' || $pub === '') {
        $key = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_EC, 'curve_name' => 'prime256v1']);
        if (!$key) throw new RuntimeException('Cannot create VAPID key (OpenSSL EC not available)');
        openssl_pkey_export($key, $pem);
        $d   = openssl_pkey_get_details($key)['ec'];
        $pub = b64u_enc("\x04" . str_pad($d['x'], 32, "\0", STR_PAD_LEFT) . str_pad($d['y'], 32, "\0", STR_PAD_LEFT));
        push_setting_set($pdo, 'vapid_private_pem', $pem, 'system');
        push_setting_set($pdo, 'vapid_public', $pub, 'system');
    }
    return $cache = ['pem' => $pem, 'pub' => $pub];
}

/** An uncompressed P-256 point (65 bytes) as a PEM public key. */
function push_point_to_pem(string $point): string
{
    $der = hex2bin('3059301306072a8648ce3d020106082a8648ce3d030107034200') . $point;
    return "-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode($der), 64, "\n") . "-----END PUBLIC KEY-----\n";
}

/** DER ECDSA signature → the raw 64-byte r||s that JWT ES256 needs. */
function push_der_to_raw(string $der): string
{
    $pos = 2;
    if (ord($der[1]) & 0x80) $pos += ord($der[1]) & 0x7f;
    $out = '';
    for ($i = 0; $i < 2; $i++) {
        $len = ord($der[$pos + 1]);
        $int = substr($der, $pos + 2, $len);
        $out .= str_pad(ltrim($int, "\0"), 32, "\0", STR_PAD_LEFT);
        $pos += 2 + $len;
    }
    return $out;
}

function push_site_subject(): string
{
    $host = preg_replace('/[^A-Za-z0-9.\-]/', '', (string)($_SERVER['HTTP_HOST'] ?? 'localhost'));
    return 'mailto:admin@' . ($host !== '' ? $host : 'localhost');
}

/** VAPID "Authorization" header for one push service. */
function push_vapid_header(PDO $pdo, string $endpoint): string
{
    $v   = push_vapid($pdo);
    $p   = parse_url($endpoint);
    $aud = $p['scheme'] . '://' . $p['host'] . (isset($p['port']) ? ':' . $p['port'] : '');
    $jwtH = b64u_enc(json_encode(['typ' => 'JWT', 'alg' => 'ES256']));
    $jwtC = b64u_enc(json_encode(['aud' => $aud, 'exp' => time() + 3600 * 12, 'sub' => push_site_subject()], JSON_UNESCAPED_SLASHES));
    $sig = '';
    if (!openssl_sign($jwtH . '.' . $jwtC, $sig, openssl_pkey_get_private($v['pem']), OPENSSL_ALGO_SHA256)) {
        throw new RuntimeException('VAPID signing failed');
    }
    return 'vapid t=' . $jwtH . '.' . $jwtC . '.' . b64u_enc(push_der_to_raw($sig)) . ', k=' . $v['pub'];
}

/* ════════════════════════ encryption (RFC 8291, aes128gcm) ════════════════════════ */
function push_encrypt(string $payload, string $uaPublicB64, string $authB64): string
{
    $uaPublic = b64u_dec($uaPublicB64);
    $authSecret = b64u_dec($authB64);
    if (strlen($uaPublic) !== 65 || $uaPublic[0] !== "\x04" || strlen($authSecret) < 16) {
        throw new InvalidArgumentException('Bad subscription keys');
    }
    // a fresh key pair for this one message
    $local = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_EC, 'curve_name' => 'prime256v1']);
    $d = openssl_pkey_get_details($local)['ec'];
    $asPublic = "\x04" . str_pad($d['x'], 32, "\0", STR_PAD_LEFT) . str_pad($d['y'], 32, "\0", STR_PAD_LEFT);
    $shared = openssl_pkey_derive(openssl_pkey_get_public(push_point_to_pem($uaPublic)), $local, 32);
    if ($shared === false || strlen($shared) !== 32) throw new RuntimeException('ECDH failed');

    $prkKey = hash_hmac('sha256', $shared, $authSecret, true);
    $ikm    = hash_hmac('sha256', "WebPush: info\0" . $uaPublic . $asPublic . "\x01", $prkKey, true);
    $salt   = random_bytes(16);
    $prk    = hash_hmac('sha256', $ikm, $salt, true);
    $cek    = substr(hash_hmac('sha256', "Content-Encoding: aes128gcm\0\x01", $prk, true), 0, 16);
    $nonce  = substr(hash_hmac('sha256', "Content-Encoding: nonce\0\x01", $prk, true), 0, 12);

    $tag = '';
    $cipher = openssl_encrypt($payload . "\x02", 'aes-128-gcm', $cek, OPENSSL_RAW_DATA, $nonce, $tag, '', 16);
    if ($cipher === false) throw new RuntimeException('Encryption failed');
    return $salt . pack('N', 4096) . chr(65) . $asPublic . $cipher . $tag;
}

/* ════════════════════════ sending ════════════════════════ */
/**
 * Sends one payload to many subscriptions in parallel.
 * Returns [subscriptionId => [httpCode, error]]. Dead subscriptions are removed.
 */
function push_send_many(PDO $pdo, array $subs, array $payload, array $perUser = []): array
{
    $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $mh = curl_multi_init();
    $hs = [];
    $res = [];
    foreach ($subs as $s) {
        try {
            // each person can get their own version (their unread count, their own buttons, a grouped title)
            $uj = isset($perUser[(int)($s['user_id'] ?? 0)])
                ? json_encode(array_merge($payload, $perUser[(int)$s['user_id']]), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : $json;
            $body = push_encrypt($uj, $s['p256dh'], $s['auth']);
            $ch = curl_init($s['endpoint']);
            curl_setopt_array($ch, [
                CURLOPT_POST => true, CURLOPT_POSTFIELDS => $body, CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => 6, CURLOPT_TIMEOUT => 12,
                CURLOPT_HTTPHEADER => [
                    'Content-Type: application/octet-stream',
                    'Content-Encoding: aes128gcm',
                    'TTL: 86400',
                    'Urgency: high',
                    'Authorization: ' . push_vapid_header($pdo, $s['endpoint']),
                ],
            ]);
            curl_multi_add_handle($mh, $ch);
            $hs[(int)$s['id']] = $ch;
        } catch (Throwable $e) {
            $res[(int)$s['id']] = [0, $e->getMessage()];
        }
    }
    do {
        $st = curl_multi_exec($mh, $running);
        if ($running) curl_multi_select($mh, 1.0);
    } while ($running && $st === CURLM_OK);
    foreach ($hs as $id => $ch) {
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err  = ($code >= 200 && $code < 300) ? '' : ((trim(substr((string)curl_multi_getcontent($ch), 0, 180))) ?: curl_error($ch));
        $res[$id] = [$code, $err];
        curl_multi_remove_handle($mh, $ch);
        curl_close($ch);
    }
    curl_multi_close($mh);

    // book-keeping: success time, errors, and drop phones that unsubscribed
    try {
        $ok   = $pdo->prepare("UPDATE push_subscriptions SET last_ok_at = NOW(), fail_count = 0, last_error = NULL WHERE id = ?");
        $bad  = $pdo->prepare("UPDATE push_subscriptions SET fail_count = fail_count + 1, last_error = ? WHERE id = ?");
        $gone = $pdo->prepare("DELETE FROM push_subscriptions WHERE id = ?");
        foreach ($res as $id => [$code, $err]) {
            if ($code >= 200 && $code < 300) $ok->execute([$id]);
            elseif ($code === 404 || $code === 410) $gone->execute([$id]);
            else $bad->execute([substr($code . ' ' . $err, 0, 250), $id]);
        }
        $pdo->exec("DELETE FROM push_subscriptions WHERE fail_count >= 20");
    } catch (Throwable $e) { error_log('push bookkeeping failed: ' . $e->getMessage()); }
    return $res;
}

/* ════════════════════════ building a message ════════════════════════ */
function push_branch_label(PDO $pdo, string $name, string $lang): string
{
    static $map = null;
    if ($map === null) {
        $map = [];
        try { foreach ($pdo->query("SELECT name, name_ar, name_en FROM branches") as $b) $map[$b['name']] = $b; } catch (Throwable $e) {}
    }
    $b = $map[$name] ?? null;
    return $b ? (($lang === 'ar' ? $b['name_ar'] : $b['name_en']) ?: $name) : $name;
}

function push_color_label(PDO $pdo, string $en, string $lang): string
{
    static $map = null;
    if ($map === null) {
        $map = [];
        try { foreach ($pdo->query("SELECT color_en, color_ar FROM colors") as $c) $map[mb_strtolower($c['color_en'])] = $c['color_ar']; } catch (Throwable $e) {}
    }
    return $lang === 'ar' ? ($map[mb_strtolower($en)] ?? $en) : $en;
}

/** A number with the right Arabic word: [one, two, 3–10, 11+]  e.g. 5 سيارات / 12 سيارة. */
function push_ar_n(int $n, array $w): string
{
    if ($n === 1) return $w[0] . ' واحدة';
    if ($n === 2) return $w[1];
    return $n . ' ' . ($n >= 3 && $n <= 10 ? $w[2] : $w[3]);
}
function push_ar_cars(int $n): string { return $n === 1 ? 'سيارة واحدة' : push_ar_n($n, ['سيارة', 'سيارتان', 'سيارات', 'سيارة']); }
function push_ar_mins(int $n): string { return $n === 1 ? 'دقيقة واحدة' : push_ar_n($n, ['دقيقة', 'دقيقتان', 'دقائق', 'دقيقة']); }

/** A long text shortened for a phone notification (phones only take a few KB); the full text stays in the system. */
function push_short(string $s, int $max = 300): string
{
    $s = trim(preg_replace('/\s+/u', ' ', $s));
    return mb_strlen($s) > $max ? rtrim(mb_substr($s, 0, $max)) . '…' : $s;
}

/** "5 أيام" / "20 يوماً" — the right Arabic word after a number of days. */
function push_ar_days(int $n): string
{
    if ($n === 1) return 'يوم واحد';
    if ($n === 2) return 'يومين';
    return $n . ($n >= 3 && $n <= 10 ? ' أيام' : ' يوماً');
}

/** Title / body / link for an event, in the chosen language. */
function notify_message(PDO $pdo, string $event, array $d, string $lang): array
{
    $ar  = $lang === 'ar';
    $ev  = notify_events()[$event] ?? ['', '', '🔔'];
    $car = $d['car'] ?? [];
    $name = trim(($car['brand'] ?? '') . ' ' . ($car['model'] ?? '') . ' ' . ($car['car_year'] ?? ''));
    $trim = trim((string)($car['trim_name'] ?? ''));
    $col  = isset($car['color'])  ? push_color_label($pdo, (string)$car['color'], $lang) : '';
    $br   = isset($car['branch']) ? push_branch_label($pdo, (string)$car['branch'], $lang) : '';
    $by   = (string)($d['actor'] ?? ($_SESSION['username'] ?? ''));
    $arrow = $ar ? ' ← ' : ' → ';
    $line  = trim($name . ($trim !== '' ? ' ' . $trim : ''));
    $meta  = implode(' · ', array_filter([$col, $br !== '' ? '📍 ' . $br : '', !empty($car['chassis']) ? '🔑 ' . $car['chassis'] : '']));
    $url   = !empty($car['id']) ? 'vehicle_timeline.php?id=' . (int)$car['id'] . '&lang=' . $lang : 'dashboard.php?lang=' . $lang;
    $body  = [];

    switch ($event) {
        case 'car_added':
            $title = $ev[2] . ' ' . ($ar ? 'سيارة جديدة: ' : 'New car: ') . $line;
            $body[] = $meta;
            break;
        case 'shipment_received':
            $n = (int)($d['count'] ?? 1);
            $title = $ev[2] . ' ' . ($ar ? 'استلام ' . $n . ' ' . ($n === 1 ? 'سيارة' : ($n === 2 ? 'سيارتين' : ($n <= 10 ? 'سيارات' : 'سيارة'))) . ': ' : 'Received ' . $n . ' × ') . $line;
            $body[] = ($br !== '' ? '📍 ' . $br : '') . (!empty($d['colors']) ? ' · ' . implode('، ', array_map(fn($c) => push_color_label($pdo, $c, $lang), $d['colors'])) : '');
            $url = 'dashboard.php?lang=' . $lang;
            break;
        case 'car_transferred':
            $n = (int)($d['count'] ?? 1);
            $to = push_branch_label($pdo, (string)($d['to'] ?? ''), $lang);
            $from = push_branch_label($pdo, (string)($d['from'] ?? ''), $lang);
            if ($n > 1) {
                $title = $ev[2] . ' ' . ($ar ? 'نقل ' . $n . ' سيارات إلى ' : 'Moved ' . $n . ' cars to ') . $to;
                $body[] = implode(' · ', array_slice((array)($d['names'] ?? []), 0, 4));
                $url = 'dashboard.php?lang=' . $lang;
            } else {
                $title = $ev[2] . ' ' . ($ar ? 'نقل: ' : 'Moved: ') . $line;
                $body[] = '📍 ' . $from . $arrow . $to . ($col !== '' ? ' · ' . $col : '') . (!empty($car['chassis']) ? ' · 🔑 ' . $car['chassis'] : '');
            }
            break;
        case 'car_reserved':
            $title = $ev[2] . ' ' . ($ar ? 'حجز: ' : 'Reserved: ') . $line;
            $body[] = $meta;
            break;
        case 'reserve_cancelled':
            $title = $ev[2] . ' ' . ($ar ? 'إلغاء حجز: ' : 'Reservation cancelled: ') . $line;
            $body[] = $meta;
            break;
        case 'car_sold':
        case 'amana_closed':
            $title = $ev[2] . ' ' . ($event === 'amana_closed' ? ($ar ? 'بيع سيارة أمانة: ' : 'Consignment sold: ') : ($ar ? 'تم البيع: ' : 'Sold: ')) . $line;
            $body[] = $meta;
            $who = !empty($d['dealer']) ? '🤝 ' . $d['dealer'] : (!empty($d['customer']) ? '👤 ' . $d['customer'] : '');
            $sm  = !empty($d['salesman']) ? '🧑‍💼 ' . $d['salesman'] : '';
            if ($who !== '' || $sm !== '') $body[] = trim($who . ($who !== '' && $sm !== '' ? ' · ' : '') . $sm);
            if (!empty($d['price'])) $body[] = '💰 ' . $d['price'] . ($ar ? ' جنيه' : ' EGP');
            break;
        case 'amana_out':
            $title = $ev[2] . ' ' . ($ar ? 'خروج أمانة: ' : 'Out on consignment: ') . $line;
            $body[] = $meta;
            if (!empty($d['dealer'])) $body[] = '🤝 ' . $d['dealer'] . (!empty($d['salesman']) ? ' · 🧑‍💼 ' . $d['salesman'] : '');
            break;
        case 'amana_returned':
            $title = $ev[2] . ' ' . ($ar ? 'رجوع من الأمانة: ' : 'Back from consignment: ') . $line;
            $body[] = ($ar ? 'رجعت إلى ' : 'Returned to ') . push_branch_label($pdo, (string)($d['to'] ?? ($car['branch'] ?? '')), $lang) . ($col !== '' ? ' · ' . $col : '');
            break;
        case 'sale_returned':
            $title = $ev[2] . ' ' . ($ar ? 'إرجاع سيارة مباعة: ' : 'Sale returned: ') . $line;
            $body[] = $meta;
            break;
        case 'car_edited':
            $title = $ev[2] . ' ' . ($ar ? 'تعديل: ' : 'Edited: ') . $line;
            $lbl = $ar ? ['brand' => 'الماركة', 'model' => 'الموديل', 'car_year' => 'السنة', 'trim_name' => 'الفئة', 'color' => 'اللون', 'branch' => 'الفرع', 'notes' => 'ملاحظات', 'chassis' => 'الشاسيه']
                       : ['brand' => 'Brand', 'model' => 'Model', 'car_year' => 'Year', 'trim_name' => 'Trim', 'color' => 'Colour', 'branch' => 'Branch', 'notes' => 'Notes', 'chassis' => 'Chassis'];
            foreach (array_slice((array)($d['changes'] ?? []), 0, 3, true) as $f => [$o, $n]) {
                if ($f === 'color')  { $o = push_color_label($pdo, (string)$o, $lang);  $n = push_color_label($pdo, (string)$n, $lang); }
                if ($f === 'branch') { $o = push_branch_label($pdo, (string)$o, $lang); $n = push_branch_label($pdo, (string)$n, $lang); }
                $body[] = ($lbl[$f] ?? $f) . ': ' . mb_substr((string)($o !== '' ? $o : '—'), 0, 30) . $arrow . mb_substr((string)($n !== '' ? $n : '—'), 0, 30);
            }
            break;
        case 'price_changed':
            $title = $ev[2] . ' ' . ($ar ? 'تغيير سعر: ' : 'Price change: ') . trim(($d['brand'] ?? '') . ' ' . ($d['model'] ?? '') . ' ' . ($d['trim'] ?? '') . ' ' . ($d['year'] ?? ''));
            if (($d['type'] ?? '') === 'create' && ($d['new'] ?? '') !== '') $body[] = ($ar ? 'سعر جديد: ' : 'New price: ') . number_format((float)$d['new']);
            elseif (($d['old'] ?? '') !== '' && ($d['new'] ?? '') !== '') $body[] = ($ar ? 'الرسمي: ' : 'Official: ') . number_format((float)$d['old']) . $arrow . number_format((float)$d['new']);
            if (!empty($d['customer'])) $body[] = '🏷️ ' . $d['customer'];
            $url = 'prices.php?lang=' . $lang . '&search=' . urlencode((string)($d['model'] ?? ''));
            break;
        case 'att_in':
        case 'att_out':
            $who  = (string)($d['actor'] ?? '');
            $tt   = !empty($d['time']) ? strtotime((string)$d['time']) : false;
            $at   = $tt ? date('h:i', $tt) . ($ar ? (date('A', $tt) === 'AM' ? ' ص' : ' م') : ' ' . date('A', $tt)) : '';
            $abr  = push_branch_label($pdo, (string)($d['branch'] ?? ''), $lang);
            $url  = 'attendance_admin.php?lang=' . $lang;
            $title = $ev[2] . ' ' . $who . ($event === 'att_in' ? ($ar ? ' سجّل حضور' : ' clocked in') : ($ar ? ' سجّل انصراف' : ' clocked out'));
            $body[] = '🕐 ' . $at . ($abr !== '' ? ' · 📍 ' . $abr : '')
                    . ($event === 'att_out' && isset($d['secs']) ? ' · ⏱️ ' . sprintf($ar ? '%dس %02dد' : '%dh %02dm', intdiv((int)$d['secs'], 3600), intdiv((int)$d['secs'] % 3600, 60)) : '');
            if (!empty($d['far'])) $body[] = '🛑 ' . ($ar ? 'على بعد ' . (int)$d['dist'] . ' متر من الفرع' : (int)$d['dist'] . ' m away from the branch');
            break;
        case 'transfer_incoming':
            $n  = (int)($d['count'] ?? 1);
            $to = push_branch_label($pdo, (string)($d['to'] ?? ''), $lang);
            $from = push_branch_label($pdo, (string)($d['from'] ?? ''), $lang);
            if ($n > 1) {
                $title = $ev[2] . ' ' . ($ar ? push_ar_cars($n) . ' في الطريق إلى فرع ' . $to : $n . ' cars on their way to ' . $to);
                $body[] = implode(' · ', array_slice((array)($d['names'] ?? []), 0, 4));
            } else {
                $title = $ev[2] . ' ' . ($ar ? 'سيارة في الطريق إلى فرعك: ' : 'Car on its way to you: ') . $line;
                $body[] = ($from !== '' ? ($ar ? 'من ' : 'from ') . $from . ' · ' : '') . ($col !== '' ? $col : '') . (!empty($car['chassis']) ? ' · 🔑 ' . $car['chassis'] : '');
            }
            $body[] = $ar ? '🔑 عند وصولها اكتب رقم الشاسيه من السيارة لتأكيد الاستلام' : '🔑 When it arrives, type the chassis number off the car to confirm';
            $url = 'transfer_receive.php?lang=' . $lang;
            break;
        case 'transfer_received':
            $n  = (int)($d['count'] ?? 1);
            $to = push_branch_label($pdo, (string)($d['to'] ?? ''), $lang);
            $title = $ev[2] . ' ' . $by . ($ar ? ' استلم ' : ' received ') . ($n > 1 ? $n . ($ar ? ' سيارات' : ' cars') : $line) . ($to !== '' ? ($ar ? ' في ' : ' at ') . $to : '');
            if ($n > 1) $body[] = implode(' · ', array_slice((array)($d['names'] ?? []), 0, 4));
            elseif ($col !== '' || !empty($car['chassis'])) $body[] = trim($col . (!empty($car['chassis']) ? ' · 🔑 ' . $car['chassis'] : ''), ' ·');
            break;
        case 'price_reserved':
            $title = $ev[2] . ' ' . ($ar ? 'تغيّر سعر السيارة التي حجزتها: ' : 'The car you reserved changed price: ') . trim(($d['brand'] ?? '') . ' ' . ($d['model'] ?? '') . ' ' . ($d['trim'] ?? '') . ' ' . ($d['year'] ?? ''));
            if (($d['old'] ?? '') !== '' && ($d['new'] ?? '') !== '') $body[] = ($ar ? 'الرسمي: ' : 'Official: ') . number_format((float)$d['old']) . $arrow . number_format((float)$d['new']);
            $body[] = $ar ? '📞 أبلغ العميل قبل أن يعلم من غيرك' : '📞 Tell the customer before they hear it elsewhere';
            $url = 'prices.php?lang=' . $lang . '&search=' . urlencode((string)($d['model'] ?? ''));
            break;
        case 'sale_celebrate':
            $title = $ev[2] . ' ' . ($ar ? 'مبروك للفريق! تم بيع ' : 'Well done, team! Sold: ') . $line;
            $body[] = trim($col . ($br !== '' ? ' · 📍 ' . $br : ''), ' ·');
            break;
        case 'last_car':
            $title = ($d['kind'] ?? '') === 'model'
                ? $ev[2] . ' ' . trim(($car['brand'] ?? '') . ' ' . ($car['model'] ?? '')) . ($ar ? ' نفدت من المخزون' : ' is out of stock')
                : $ev[2] . ' ' . ($ar ? 'آخر ' . trim(($car['brand'] ?? '') . ' ' . ($car['model'] ?? '')) . ' ' . $col . ' بيعت' : 'The last ' . $col . ' ' . trim(($car['brand'] ?? '') . ' ' . ($car['model'] ?? '')) . ' is gone');
            $body[] = ($d['kind'] ?? '') === 'model'
                ? ($ar ? 'لا توجد أي سيارة من هذا الموديل في المخزون الآن' : 'No car of this model left in stock')
                : ($ar ? 'لا توجد غيرها بهذا اللون — متبقٍّ ' . (int)($d['left'] ?? 0) . ' بألوان أخرى' : 'None left in this colour — ' . (int)($d['left'] ?? 0) . ' in other colours');
            $url = 'prices.php?lang=' . $lang . '&search=' . urlencode((string)($car['model'] ?? ''));
            break;
        case 'bank_decision':
            $okB = ($d['decision'] ?? '') === 'approved';
            $title = ($okB ? '✅ ' : '❌ ') . ($d['bank'] ?? '') . ($okB ? ($ar ? ' وافق على طلب ' : ' approved ') : ($ar ? ' رفض طلب ' : ' rejected ')) . ($d['customer'] ?? '');
            $body[] = trim((string)($d['car'] ?? ''));
            if (!empty($d['note'])) $body[] = '📝 ' . mb_substr((string)$d['note'], 0, 80);
            $url = 'installments.php?lang=' . $lang;
            break;
        case 'reserve_old':
            $title = $ev[2] . ' ' . ($ar ? 'حجز ' . $line . ' منذ ' . push_ar_days((int)$d['days']) : $line . ' reserved for ' . (int)$d['days'] . ' days');
            $body[] = ($ar ? 'حجزها ' : 'Reserved by ') . ($d['owner'] ?? '') . ($col !== '' ? ' · ' . $col : '') . ($br !== '' ? ' · 📍 ' . $br : '');
            $body[] = $ar ? 'أكمل البيع أو ألغِ الحجز' : 'Finish the sale or release it';
            break;
        case 'stock_aged':
            $title = $ev[2] . ' ' . ($ar ? push_ar_cars((int)$d['count']) . ' في المخزون منذ أكثر من ' . push_ar_days((int)$d['days']) : (int)$d['count'] . ' cars in stock for over ' . (int)$d['days'] . ' days');
            $body[] = implode("\n", array_slice((array)($d['names'] ?? []), 0, 4));
            $url = 'dashboard.php?lang=' . $lang . '&sort=old';
            break;
        case 'duty_start':
        case 'duty_warn':
        case 'duty_locked':
        case 'duty_done':
        case 'duty_unlocked':
            $n  = (int)($d['count'] ?? 0);
            $bn = push_branch_label($pdo, (string)($d['branch'] ?? ''), $lang);
            $who = (string)($d['user'] ?? '');
            $cars = $ar ? push_ar_cars($n) : $n . ' car' . ($n === 1 ? '' : 's');
            if ($event === 'duty_start') {
                $title = $ev[2] . ' ' . ($ar ? 'تأكيد استلام ' . $cars . ' في ' . $bn . ' — قبل الساعة ' . $d['until'] : 'Confirm ' . $cars . ' at ' . $bn . ' by ' . $d['until']);
                $body[] = ($ar ? '👤 المسؤول: ' : '👤 Responsible: ') . $who;
                if (!empty($d['names'])) $body[] = implode(' · ', array_slice((array)$d['names'], 0, 3));
                if (!empty($d['lock'])) $body[] = $ar ? '⚠️ إذا لم يتم التأكيد في الوقت المحدد يتوقف النظام' : '⚠️ If not confirmed in time the system locks';
                $url = 'transfer_receive.php?lang=' . $lang;
            } elseif ($event === 'duty_warn') {
                $title = $ev[2] . ' ' . ($ar ? 'متبقٍّ ' . push_ar_mins((int)$d['mins']) . ' على إيقاف النظام عن ' . $who : (int)$d['mins'] . ' min until ' . $who . ' is locked');
                $body[] = ($ar ? 'المطلوب تأكيد استلام ' : 'Needs to confirm ') . $cars . ($ar ? ' في ' : ' at ') . $bn . ($ar ? ' قبل ' : ' before ') . $d['until'];
                $url = 'transfer_receive.php?lang=' . $lang;
            } elseif ($event === 'duty_locked') {
                $title = $ev[2] . ' ' . ($ar ? 'تم إيقاف النظام عن ' : 'System locked for ') . $who;
                $body[] = ($ar ? 'لم يؤكد استلام ' : 'Did not confirm ') . $cars . ($ar ? ' في ' : ' at ') . $bn . ($ar ? ' في الوقت المحدد' : ' in time');
                $body[] = $ar ? '🔓 لا يفتحه إلا الإدارة' : '🔓 Only the admin can unlock it';
                $url = 'transfer_lock.php?lang=' . $lang;
            } elseif ($event === 'duty_done') {
                $title = $ev[2] . ' ' . $who . ($ar ? ' أنجز كل المطلوب منه' : ' finished everything asked');
                $body[] = $ar ? 'النظام ما زال متوقفاً عنه — يمكنك فتحه من صفحة التحكم' : 'Still locked — unlock from the control page';
                $url = 'notifications_admin.php?lang=' . $lang . '#tr';
            } else {
                $title = $ev[2] . ' ' . ($ar ? 'تم فتح النظام' : 'Your system is unlocked');
                $body[] = ($ar ? 'فتحه ' : 'Unlocked by ') . ($d['by'] ?? '') . (!empty($d['left']) ? ($ar ? ' — أكّد استلام السيارات قبل الساعة ' : ' — confirm the cars before ') . $d['until'] : '');
                $url = 'transfer_receive.php?lang=' . $lang;
            }
            break;
        case 'must_remind':
        case 'must_edited':
            $ed = $event === 'must_edited';
            $title = ($ed ? '✏️ ' : '🔒 ') . ($ar ? ($ed ? 'تم تعديل رسالة إلزامية: ' : 'تذكير: رسالة إلزامية بانتظارك: ') : ($ed ? 'A mandatory message was edited: ' : 'Reminder: a mandatory message is waiting: ')) . ($d['title'] ?? '');
            $body[] = $ar ? ($ed ? 'يجب قراءتها وتأكيدها من جديد — النظام مغلق حتى ذلك' : 'النظام مغلق حتى تقرأها وتؤكدها') : ($ed ? 'Read and confirm it again — the system is closed until then' : 'The system is closed until you read and confirm it');
            $url = 'must_read.php?lang=' . $lang;
            break;
        case 'must_locked':
        case 'must_answer':
        case 'must_wrong':
            $u = (string)($d['user'] ?? '');
            $mt = '«' . ($d['title'] ?? '') . '»';
            $qz = is_array($d['quiz'] ?? null) ? $d['quiz'] : null;
            $poll = $qz && (!empty($qz['poll']) || (int)($qz['right'] ?? -1) < 0);
            $pk = isset($d['picked']) && $d['picked'] !== null && $qz && isset($qz['choices'][(int)$d['picked']]) ? (string)$qz['choices'][(int)$d['picked']] : '';
            $rt = $qz && !$poll && isset($qz['choices'][(int)$qz['right']]) ? (string)$qz['choices'][(int)$qz['right']] : '';
            $ppl = function (int $n) use ($ar) { return $ar ? ($n === 1 ? 'شخص واحد' : ($n === 2 ? 'شخصين' : ($n <= 10 ? $n . ' أشخاص' : $n . ' شخصاً'))) : $n . ($n === 1 ? ' person' : ' people'); };
            $tally = (int)($d['n'] ?? 0) ? '📊 ' . ($ar ? 'أكّد ' . (int)$d['done'] . ' من ' . (int)$d['n'] : (int)$d['done'] . ' of ' . (int)$d['n'] . ' confirmed') : '';
            $url = 'notifications_admin.php?lang=' . $lang . '#mustRep';
            if ($event === 'must_locked') {
                $names = array_values(array_map('strval', (array)($d['names'] ?? [])));
                $n = count($names);
                $title = '🔒 ' . (!empty($d['edited']) ? ($ar ? 'أُغلق النظام من جديد على ' . $ppl($n) . ' بعد تعديل الرسالة' : 'System closed again on ' . $ppl($n) . ' after the edit')
                                                         : ($ar ? 'أُغلق النظام على ' . $ppl($n) : 'System closed on ' . $ppl($n)));
                $body[] = '📩 ' . $mt;
                $body[] = '👥 ' . implode($ar ? '، ' : ', ', array_slice($names, 0, 8)) . ($n > 8 ? ($ar ? ' و' . ($n - 8) . ' آخرين' : ' and ' . ($n - 8) . ' more') : '');
                $body[] = $ar ? '🔓 يُفتح لكل شخص بعد أن يقرأها ويؤكدها — يصلك إشعار بكل رد' : '🔓 It opens for each person once they read and confirm — you are told of every reply';
            } elseif ($event === 'must_wrong') {
                $title = '❌ ' . $u . ($ar ? ' أجاب خطأ — النظام ما زال مغلقاً عليه' : ' answered wrong — still closed');
                if ($qz) $body[] = '❓ ' . $qz['q'];
                if ($pk !== '') $body[] = ($ar ? '✗ اختار: ' : '✗ Picked: ') . $pk;
                if ($rt !== '') $body[] = ($ar ? '✓ الصحيحة: ' : '✓ Right: ') . $rt;
                $body[] = ($ar ? '🔁 الخطأ رقم ' . (int)($d['tries'] ?? 1) . ' — يعيد قراءة ' : '🔁 Wrong answer no. ' . (int)($d['tries'] ?? 1) . ' — reading again ') . $mt;
            } else {
                $again = !empty($d['again']) ? ($ar ? ' (بعد التعديل)' : ' (after the edit)') : '';
                if ($poll && $pk !== '') {
                    $title = '💬 ' . $u . ($ar ? ' اختار: ' : ' picked: ') . $pk;
                    $body[] = '❓ ' . $qz['q'];
                    $body[] = ($ar ? '✅ قرأ ' : '✅ Read ') . $mt . ($ar ? ' وأكّدها' : ' and confirmed') . $again . ($ar ? ' — 🔓 فُتح النظام عليه' : ' — 🔓 unlocked');
                } elseif ($qz) {
                    $tr = (int)($d['tries'] ?? 0);
                    $title = '✅ ' . $u . ($ar ? ' أجاب صحيحاً وأكّد' . ($tr ? ' — بعد ' . ($tr === 1 ? 'محاولة خاطئة واحدة' : ($tr === 2 ? 'محاولتين خاطئتين' : $tr . ' محاولات خاطئة')) : ' من أول مرة')
                                                : ' answered right and confirmed' . ($tr ? ' — after ' . $tr . ' wrong' : ' — first try'));
                    $body[] = '❓ ' . $qz['q'] . ($pk !== '' ? ' → ' . $pk : '');
                    $body[] = '📩 ' . $mt . $again . ($ar ? ' — 🔓 فُتح النظام عليه' : ' — 🔓 unlocked');
                } else {
                    $title = '✅ ' . $u . ($ar ? ' قرأ الرسالة الإلزامية وأكّدها' : ' read and confirmed the mandatory message') . $again;
                    $body[] = '📩 ' . $mt . ($ar ? ' — 🔓 فُتح النظام عليه' : ' — 🔓 unlocked');
                }
                if ((int)($d['secs'] ?? 0)) $body[] = ($ar ? '⏱️ قرأها في ' : '⏱️ Read in ') . intdiv((int)$d['secs'], 60) . ':' . str_pad((string)((int)$d['secs'] % 60), 2, '0', STR_PAD_LEFT);
                if ((int)($d['n'] ?? 0) && (int)$d['done'] >= (int)$d['n']) $body[] = $ar ? '🎉 الجميع أكّد — فُتح النظام على كل المستلمين' : '🎉 Everyone confirmed — the system is open for all';
                else $body[] = $tally;
            }
            break;
        case 'sys_update':   // 📲 «تحديث النظام»: installing now · available, installs by itself at a time · the time came
            $um = max(1, (int)($d['minutes'] ?? 3)); $ut = trim((string)($d['title'] ?? '')); $uk = (string)($d['kind'] ?? 'now');
            if ($uk === 'warn') {   // 🧪 the self-test after it found problems (admins only)
                $title = '🧪 ' . ($ar ? 'الفحص الذاتي بعد التحديث وجد ملاحظات' : 'The self-test after the update found problems');
                foreach ((array)($d[$ar ? 'items_ar' : 'items_en'] ?? []) as $it) $body[] = (string)$it;
                if (!empty($d['more'])) $body[] = $ar ? '… و' . (int)$d['more'] . ' غيرها' : '… and ' . (int)$d['more'] . ' more';
                $body[] = $ar ? '🔧 افتح «فحص النظام» لتفاصيل كل ملف' : '🔧 Open the system check for each file';
                $url = 'diagnose.php?lang=' . $lang;
            } elseif ($uk === 'later') {
                $at = (int)($d['at'] ?? time()); $dd = (int)round((strtotime(date('Y-m-d', $at)) - strtotime(date('Y-m-d'))) / 86400);
                $day = $ar ? ($dd <= 0 ? 'اليوم' : ($dd === 1 ? 'غداً' : 'يوم ' . ['الأحد', 'الاثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة', 'السبت'][(int)date('w', $at)]))
                           : ($dd <= 0 ? 'today' : ($dd === 1 ? 'tomorrow' : 'on ' . date('l', $at)));
                $hm = function_exists('smart_time_label') ? smart_time_label($at, $lang) : date('H:i', $at);
                $title = '📲 ' . ($ar ? 'تحديث جديد متاح للنظام' : 'A new system update is available');
                $body[] = $ar ? '⏰ يُثبَّت تلقائياً ' . $day . ' الساعة ' . $hm . ' — حوالي ' . push_ar_mins($um) : '⏰ It installs by itself ' . $day . ' at ' . $hm . ' — about ' . $um . ' min';
                $body[] = $ar ? '📲 اضغط هنا لتثبيته الآن، أو اتركه لموعده' : '📲 Tap here to install it now, or leave it for then';
                $url = 'sys_update.php?lang=' . $lang . '&ask=1';
            } else {
                $title = '📲 ' . ($ar ? ($uk === 'start' ? 'بدأ تثبيت تحديث النظام' : 'جاري تثبيت تحديث جديد للنظام') : ($uk === 'start' ? 'The system update is installing' : 'A new system update is installing'));
                $body[] = $ar ? '🔄 يُغلق النظام على الجهاز المحدد حوالي ' . push_ar_mins($um) . ' أثناء التثبيت، ثم يفتح وحده' : '🔄 The system closes on the chosen device for about ' . $um . ' min while it installs, then opens by itself';
                $url = 'sys_update.php?lang=' . $lang;
            }
            if ($ut !== '') $body[] = '✨ ' . $ut;
            break;
        case 'loc_ping':
            $title = '📍 ' . ($ar ? 'مطلوب تأكيد تواجدك في الفرع — النظام مغلق' : 'Confirm you are at the branch — your system is closed');
            $body[] = $ar ? 'افتح النظام الآن واضغط «إرسال موقعي» — يُفتح النظام فور إرسال الموقع' : 'Open the system and press "Send my location" — it opens as soon as the location is sent';
            $body[] = $ar ? '⏱️ خلال ' . push_ar_mins((int)($d['mins'] ?? 10)) : '⏱️ within ' . (int)($d['mins'] ?? 10) . ' min';
            $url = 'loc_ping.php?lang=' . $lang;
            break;
        case 'loc_result':
            $bn = push_branch_label($pdo, (string)($d['branch'] ?? ''), $lang);
            $stt = (string)($d['status'] ?? '');
            $dm = $d['dist'] === null ? '' : ((int)$d['dist'] < 1000 ? (int)$d['dist'] . ($ar ? ' م' : ' m') : round((int)$d['dist'] / 1000, 1) . ($ar ? ' كم' : ' km'));
            $title = ['ok' => '✅ ', 'far' => '⚠️ ', 'missed' => '⏰ ', 'denied' => '⛔ '][$stt] ?? '📍 ';
            $title .= ($d['user'] ?? '') . ' — ' . ($ar ? ['ok' => 'موجود في فرع ' . $bn, 'far' => 'بعيد عن فرع ' . $bn, 'missed' => 'لم يرسل موقعه خلال المهلة', 'denied' => 'هاتفه رفض إرسال الموقع'][$stt] ?? ''
                                                       : ['ok' => 'is at ' . $bn, 'far' => 'is far from ' . $bn, 'missed' => 'did not send the location in time', 'denied' => 'phone refused to share the location'][$stt] ?? '')
                    . (!empty($d['late']) && in_array($stt, ['ok', 'far'], true) ? ($ar ? ' (متأخراً)' : ' (late)') : '');
            if ($dm !== '') $body[] = ($ar ? '📏 على بعد ' : '📏 ') . $dm . (!empty($d['acc']) ? ($ar ? ' (دقة ±' . (int)$d['acc'] . ' م)' : ' (±' . (int)$d['acc'] . ' m)') : '');
            if ($stt === 'missed' || $stt === 'denied') $body[] = $ar ? '🔒 النظام مغلق عليه حتى يرسل موقعه — يصلك إشعار فور إرساله' : '🔒 His system stays closed until he sends it — you are told the moment he does';
            $url = 'lockdown.php?lang=' . $lang . '#ldBox';
            break;
        case 'weekly_card':
            $bn = push_branch_label($pdo, (string)($d['branch'] ?? ''), $lang);
            $dl = $d['delta'] ?? null;
            $title = '🗓️ ' . ($ar ? 'تقرير الأسبوع — فرع ' . $bn . ': ثقة ' . (int)$d['score'] . '/100' : 'Weekly report — ' . $bn . ': trust ' . (int)$d['score'] . '/100')
                   . ($dl === null || (int)$dl === 0 ? '' : ((int)$dl > 0 ? ' ▲' . (int)$dl : ' ▼' . abs((int)$dl)));
            $body[] = ($ar ? '⏱️ ساعات العمل: ' : '⏱️ Hours worked: ') . (int)$d['hours'] . ' · ' . ($ar ? '🚚 استلام متأخر: ' : '🚚 late receipts: ') . (int)$d['late'] . ' · ' . ($ar ? '🔑 إدخال غير صحيح: ' : '🔑 wrong entries: ') . (int)$d['wrong'];
            if (!empty($d['best'])) $body[] = ($ar ? '🥇 الأكثر حضوراً (أيام): ' : '🥇 Most days: ') . $d['best'] . (!empty($d['least']) ? ' · ' . ($ar ? 'الأقل: ' : 'fewest: ') . $d['least'] : '');
            $url = 'lockdown.php?lang=' . $lang . '#ldBox';
            break;
        case 'login_new':
            $title = '🔐 ' . ($ar ? 'تسجيل دخول من جهاز جديد: ' : 'Sign-in from a new device: ') . ($d['user'] ?? '');
            $body[] = '📱 ' . ($d['device'] ?? '') . (!empty($d['ip']) ? ' · IP ' . $d['ip'] : '');
            $body[] = $ar ? 'إذا لم يكن هذا متوقعاً، سجّل خروج الجهاز من صفحة الأجهزة' : 'If this is unexpected, sign the device out on the devices page';
            $url = 'devices.php?lang=' . $lang;
            break;
        case 'check_plan':
            $bn = push_branch_label($pdo, (string)($d['branch'] ?? ''), $lang);
            $sp = ($d['kind'] ?? '') === 'spot'; $pg = ($d['kind'] ?? '') === 'ping'; $rc = ($d['kind'] ?? '') === 'recheck';
            $title = ($rc ? '🔁 ' : '🎲 ') . ($ar ? ($rc ? 'اقتراح إعادة فحص سيارة غير موجودة: فرع ' : ($pg ? 'اقتراح تأكيد تواجد: فرع ' : ($sp ? 'اقتراح فحص سريع لسيارة: فرع ' : 'اقتراح جرد مفاجئ: فرع '))) . $bn
                                                 : ($rc ? 'Proposed re-check of a missing car: ' : ($pg ? 'Proposed location check: ' : ($sp ? 'Proposed spot check: ' : 'Proposed surprise check: '))) . $bn);
            if ($rc && !empty($d['car'])) $body[] = '🚗 ' . $d['car'];
            $body[] = ($ar ? '👤 المكلَّف المقترح: ' : '👤 Proposed for: ') . ($d['user'] ?? '') . ($rc ? ($ar ? ' (غير من لم يجدها)' : ' (not the one who missed it)') : '');
            $body[] = $ar ? '⏳ لن يُرسل شيء للفرع قبل موافقتك — ينتهي الاقتراح بعد ساعتين' : '⏳ Nothing is sent to the branch until you approve — the proposal expires in two hours';
            $url = 'stock_check.php?lang=' . $lang . '#plans';
            break;
        case 'check_item':
            $bn = push_branch_label($pdo, (string)($d['branch'] ?? ''), $lang);
            if (!empty($d['question'])) {   // 🔢 a count question the admin chose (by colour or brand): the answer, against the system
                $same = (int)($d['answer'] ?? 0) === (int)($d['expected'] ?? 0);
                $diff = (int)($d['answer'] ?? 0) - (int)($d['expected'] ?? 0);
                $title = ($same ? (($d['qkind'] ?? '') === 'brand' ? '🚗 ' : '🎨 ') : '⚠️ ')
                       . ($ar ? 'جرد فرع ' . $bn . ': ' . ($d['actor_name'] ?? '') . ' أجاب ' . (int)($d['answer'] ?? 0) . ' — المسجَّل في النظام ' . (int)($d['expected'] ?? 0)
                              : $bn . ' check: ' . ($d['actor_name'] ?? '') . ' answered ' . (int)($d['answer'] ?? 0) . ' — the system has ' . (int)($d['expected'] ?? 0));
                $body[] = '❓ ' . ((int)($d['qof'] ?? 0) > 1 ? ($ar ? 'سؤال ' . (int)$d['qn'] . ' من ' . (int)$d['qof'] . ': ' : 'Question ' . (int)$d['qn'] . ' of ' . (int)$d['qof'] . ': ') : '')
                        . ($ar ? ($d['q_ar'] ?? '') : ($d['q_en'] ?? ''));
                $body[] = $same ? ($ar ? '✅ الإجابة مطابقة للنظام' : '✅ Matches the system')
                                : ($ar ? '❗ غير مطابقة: الفرق ' . abs($diff) . ($diff > 0 ? ' (أكثر من النظام)' : ' (أقل من النظام)') : '❗ Does not match: off by ' . abs($diff));
                if (isset($d['before'])) $body[] = $ar ? '⚠️ أخطأ قبلها مرة: كتب ' . (int)$d['before'] : '⚠️ Wrong once before: typed ' . (int)$d['before'];
                if (!empty($d['locked'])) $body[] = $ar ? '🔒 خطآن متتاليان — أُوقف النظام عنه' : '🔒 Two wrong answers — the system was stopped for them';
                $url = 'stock_check.php?lang=' . $lang . '&id=' . (int)($d['id'] ?? 0);
                break;
            }
            if (isset($d['counted'])) {   // the first step: how many cars the person counted, against the system
                $same = (int)$d['counted'] === (int)$d['total'];
                $title = ($same ? '🔢 ' : '⚠️ ') . ($ar ? 'جرد فرع ' . $bn . ': ' . ($d['actor_name'] ?? '') . ' عدّ ' . (int)$d['counted'] . ' — المسجَّل في النظام ' . (int)$d['total']
                                                         : $bn . ' check: ' . ($d['actor_name'] ?? '') . ' counted ' . (int)$d['counted'] . ' — the system has ' . (int)$d['total']);
                $body[] = $same ? ($ar ? '✅ العدد مطابق للنظام' : '✅ Matches the system')
                                : ($ar ? '❗ العدد غير مطابق: الفرق ' . abs((int)$d['counted'] - (int)$d['total']) . ((int)$d['counted'] > (int)$d['total'] ? ' (أكثر من النظام)' : ' (أقل من النظام)')
                                       : '❗ Does not match: off by ' . abs((int)$d['counted'] - (int)$d['total']));
                if (isset($d['before'])) $body[] = $ar ? '⚠️ أخطأ قبلها مرة: كتب ' . (int)$d['before'] : '⚠️ Wrong once before: typed ' . (int)$d['before'];
                if (!empty($d['locked'])) $body[] = $ar ? '🔒 خطآن متتاليان — أُوقف النظام عنه' : '🔒 Two wrong answers — the system was stopped for them';
                $url = 'stock_check.php?lang=' . $lang . '&id=' . (int)($d['id'] ?? 0);
                break;
            }
            $miss = ($d['state'] ?? '') === 'missing';
            $title = ($miss ? '❌ ' : '✅ ') . ($ar ? 'جرد فرع ' . $bn . ': ' . (int)$d['done'] . ' من أصل ' . (int)$d['total'] : $bn . ' check: ' . (int)$d['done'] . ' of ' . (int)$d['total']);
            $body[] = ($miss ? ($ar ? '❌ غير موجودة: ' : '❌ Missing: ') : ($ar ? '✅ موجودة: ' : '✅ Present: ')) . ($d['label'] ?? '') . (!empty($d['chassis']) ? ' · 🔑 ' . $d['chassis'] : '')
                    . (!empty($d['color']) ? ($ar ? ' · 🎨 اللون صحيح: ' : ' · 🎨 right colour: ') . $d['color'] : '');
            if ($miss && !empty($d['note'])) $body[] = '📝 ' . $d['note'];
            if (!empty($d['missing'])) $body[] = ($ar ? '❗ غير موجودة حتى الآن: ' : '❗ Missing so far: ') . (int)$d['missing'];
            $url = 'stock_check.php?lang=' . $lang . '&id=' . (int)($d['id'] ?? 0);
            break;
        case 'check_start':
        case 'check_tick':
        case 'check_warn':
        case 'check_locked':
        case 'check_done':
            $bn = push_branch_label($pdo, (string)($d['branch'] ?? ''), $lang);
            $n  = (int)($d['count'] ?? 0);
            $url = 'stock_check.php?lang=' . $lang . (!empty($d['id']) ? '&id=' . (int)$d['id'] : '');
            if ($event === 'check_start') {
                $title = !empty($d['spot']) ? '⚡ ' . ($ar ? 'فحص سريع لسيارة: فرع ' . $bn . ' — المكلَّف: ' . ($d['users'] ?? '') : 'Spot check: ' . $bn . ' — ' . ($d['users'] ?? ''))
                                            : $ev[2] . ' ' . ($ar ? 'بدأ جرد مفاجئ: فرع ' . $bn . ' — المكلَّف: ' . ($d['users'] ?? '') : 'Surprise stock check started: ' . $bn . ' — ' . ($d['users'] ?? ''));
                $body[] = $ar ? '⏱️ المدة ' . ($d['dur'] ?? '') . ' — تنتهي الساعة ' . ($d['until'] ?? '') : '⏱️ ' . ($d['dur'] ?? '') . ' — ends at ' . ($d['until'] ?? '');
                // the number of cars is not sent: the first step of the check is to count them
                $body[] = !empty($d['spot']) ? ($ar ? '🔑 اذهب إلى السيارة المطلوبة واكتب رقم الشاسيه الموجود عليها' : '🔑 Go to the car asked for and type the chassis number on it')
                        : (!empty($d['pick']) ? ($ar ? '🔢 أولاً: عُدّ السيارات الموجودة في الفرع، ثم أكّد السيارات المحددة لك ' . (!empty($d['colors']) ? 'برقم الشاسيه أو باللون' : 'برقم الشاسيه')
                                                     : '🔢 First count the cars at the branch, then confirm the cars chosen for you ' . (!empty($d['colors']) ? 'by chassis or by colour' : 'by chassis'))
                        : ($ar ? '🔢 أولاً: عُدّ السيارات الموجودة في الفرع، ثم أكّد كل سيارة برقم الشاسيه' : '🔢 First count the cars at the branch, then confirm each one by its chassis'));
                if (!empty($d['place']) && function_exists('check_place_text')) $body[] = '📍 ' . ($ar ? 'مكان الجرد: ' : 'Where: ') . check_place_text((array)$d['place'], $lang);
                if (!empty($d['detail'])) {   // only for the people following it — the people doing it never get this part
                    $dt = (array)$d['detail'];
                    if (!empty($dt['pick'])) { $pn = (int)$dt['pick']['n']; $pc = (int)$dt['pick']['color'];
                        $body[] = $ar ? '🎯 سيارات مختارة: ' . push_ar_cars($pn) . ' — 🔑 ' . ($pn - $pc) . ' بالشاسيه · 🎨 ' . $pc . ' باللون' : '🎯 Chosen cars: ' . $pn . ' — 🔑 ' . ($pn - $pc) . ' by chassis · 🎨 ' . $pc . ' by colour'; }
                    if (!empty($dt['questions'])) $body[] = ($ar ? '🔢 أسئلة عدّ بعد العدد الكلي: ' : '🔢 Count questions after the total: ')
                        . implode($ar ? '، ' : ', ', array_map(fn($q) => (($q['kind'] ?? '') === 'brand' ? '🚗 ' : '🎨 ') . ($ar ? ($q['ar'] ?? '') : ($q['en'] ?? '')), (array)$dt['questions']));
                    if (!empty($dt['photos'])) { $pb = (int)$dt['photos']['bits']; $pk = $ar ? ($pb === 3 ? 'الشاسيه + السيارة' : ($pb === 2 ? 'السيارة' : 'رقم الشاسيه')) : ($pb === 3 ? 'chassis + car' : ($pb === 2 ? 'the car' : 'chassis plate'));
                        $body[] = $ar ? '📷 ' . (!empty($dt['photos']['random']) ? 'صور عشوائية: ' : 'صور مطلوبة: ') . push_ar_cars((int)$dt['photos']['n']) . ' (' . $pk . ') — لا يعرف بها المكلَّف إلا بعد تأكيد السيارة'
                                      : '📷 ' . (!empty($dt['photos']['random']) ? 'Random photos: ' : 'Photos asked: ') . (int)$dt['photos']['n'] . ' car(s) (' . $pk . ') — they only learn it after confirming the car'; }
                    if (!empty($dt['double'])) $body[] = ($ar ? '👥 جرد مزدوج — كل واحد وحده: ' : '👥 Double check — each one alone: ') . implode($ar ? '، ' : ', ', (array)$dt['double']);
                }
                if (!empty($d['note'])) $body[] = '📝 ' . $d['note'];
                if (!empty($d['lock'])) $body[] = $ar ? '🔒 بعد الساعة ' . ($d['until'] ?? '') . ' يبدأ إيقاف النظام عن المكلَّف إذا لم يكتمل الجرد' : '🔒 After ' . ($d['until'] ?? '') . ' the system locks for them if not finished';
            } elseif ($event === 'check_tick') {
                $title = '⏳ ' . ($ar ? 'متبقٍّ ' . push_ar_mins((int)$d['mins']) . ' — جرد فرع ' . $bn : (int)$d['mins'] . ' min left — ' . $bn . ' stock check');
                $body[] = ($ar ? '👤 المكلَّف: ' : '👤 Assigned: ') . ($d['users'] ?? '') . ' · ' . ($ar ? 'تمت مراجعة ' . (int)$d['done'] . (empty($d['hide_total']) ? ' من أصل ' . $n : '') : (int)$d['done'] . (empty($d['hide_total']) ? ' of ' . $n : '') . ' checked');
                $body[] = $ar ? '🔒 ينتهي الوقت الساعة ' . ($d['until'] ?? '') . (!empty($d['lock']) ? ' ثم يبدأ إيقاف النظام' : '') : '🔒 Time ends at ' . ($d['until'] ?? '') . (!empty($d['lock']) ? ', then the lock starts' : '');
            } elseif ($event === 'check_warn') {
                $title = $ev[2] . ' ' . ($ar ? 'متبقٍّ ' . push_ar_mins((int)$d['mins']) . ' على بدء الإيقاف — جرد فرع ' . $bn : (int)$d['mins'] . ' min until the lock — ' . $bn . ' stock check');
                $body[] = ($ar ? 'تم تأكيد ' : 'Checked ') . (int)$d['done'] . (empty($d['hide_total']) ? ($ar ? ' من أصل ' : ' of ') . $n : '') . ($ar ? '' : ' cars') . ' · ' . ($d['users'] ?? '');
            } elseif ($event === 'check_locked') {
                $title = $ev[2] . ' ' . ($ar ? 'تم إيقاف النظام عن ' : 'System locked for ') . ($d['users'] ?? '');
                $body[] = $ar ? 'لم يكتمل جرد فرع ' . $bn . ' في الوقت المحدد (تمت مراجعة ' . (int)$d['done'] . ' من أصل ' . $n . ')' : 'The ' . $bn . ' stock check was not finished in time (' . (int)$d['done'] . ' of ' . $n . ')';
            } else {
                $miss = (int)($d['missing'] ?? 0);
                $title = ($miss ? '❗ ' : $ev[2] . ' ') . ($ar ? 'نتيجة جرد فرع ' . $bn . ': ' . ($miss ? push_ar_cars($miss) . ' غير موجودة' : 'كل السيارات موجودة') : $bn . ' stock check: ' . ($miss ? $miss . ' missing' : 'everything present'));
                $body[] = ($ar ? 'موجودة ' : 'Present ') . (int)$d['present'] . ($ar ? ' · غير موجودة ' : ' · missing ') . $miss . ($ar ? ' · زائدة ' : ' · extra ') . (int)($d['extra'] ?? 0) . (!empty($d['late']) ? ($ar ? ' · بعد انتهاء الوقت' : ' · after the deadline') : '');
                if (!empty($d['missing_list'])) $body[] = '❌ ' . implode('، ', array_slice((array)$d['missing_list'], 0, 4));
                foreach ((array)($d['answers'] ?? []) as $pa) {   // 🔢 each person's count and answers, against the system
                    $parts = [];
                    $vs = fn(int $a, int $e) => $a . ($a === $e ? ' ✓' : ' ✗ (' . ($ar ? 'النظام ' : 'system ') . $e . ')');
                    if (isset($pa['count'])) $parts[] = ($ar ? 'العدد ' : 'count ') . $vs((int)$pa['count'], (int)$pa['total']);
                    foreach ((array)($pa['qs'] ?? []) as $qq) $parts[] = (($qq['kind'] ?? '') === 'brand' ? '🚗 ' : '🎨 ') . ($ar ? ($qq['ar'] ?? '') : ($qq['en'] ?? '')) . ' ' . $vs((int)$qq['a'], (int)$qq['e']);
                    if ($parts) $body[] = '🔢 ' . ($pa['user'] ?? '') . ': ' . implode(' · ', $parts);
                }
                if (!empty($d['pick'])) { $pn = (int)$d['pick']['n']; $pc = (int)$d['pick']['color'];
                    $body[] = $ar ? '🎯 سيارات مختارة: ' . push_ar_cars($pn) . ' — 🔑 ' . ($pn - $pc) . ' بالشاسيه · 🎨 ' . $pc . ' باللون' : '🎯 Chosen cars: ' . $pn . ' — 🔑 ' . ($pn - $pc) . ' by chassis · 🎨 ' . $pc . ' by colour'; }
                if (!empty($d['photos'])) $body[] = $ar ? '📷 الصور: ' . (int)$d['photos']['sent'] . ' من ' . (int)$d['photos']['asked'] . ' — اعرضها من صفحة الجرد' : '📷 Photos: ' . (int)$d['photos']['sent'] . ' of ' . (int)$d['photos']['asked'] . ' — see them on the check page';
                if (!empty($d['cases'])) $body[] = $ar ? '🔎 فُتحت متابعة لكل سيارة غير موجودة — قرار الإدارة في صفحة الجرد، وإعادة فحص مقترحة غداً' : '🔎 A follow-up was opened for each missing car — decided on the stock check page, with a re-check proposed tomorrow';
                $body[] = ($ar ? '👤 بواسطة ' : '👤 by ') . ($d['by'] ?? '');
            }
            break;
        case 'check_suspect':
            $bn = push_branch_label($pdo, (string)($d['branch'] ?? ''), $lang);
            $u = (string)($d['user'] ?? '');
            $k = (string)($d['kind'] ?? '');
            $dm = function_exists('check_m') ? check_m((int)($d['dist'] ?? 0), $lang) : (int)($d['dist'] ?? 0) . ' m';
            if ($k === 'fast') {
                $title = '⚡ ' . ($ar ? 'سرعة مشبوهة في الجرد: ' . $u . ' أكّد ' . push_ar_cars((int)$d['n']) . ' خلال دقيقة' : 'Suspicious speed: ' . $u . ' confirmed ' . (int)$d['n'] . ' cars within a minute');
                $body[] = $ar ? '📍 فرع ' . $bn . ' — لا يمكن الوصول إلى هذا العدد من السيارات فعلياً في دقيقة؛ قد يكون يكتب الأرقام من قائمة' : '📍 ' . $bn . ' — nobody reaches that many cars in a minute; the numbers may come from a list';
            } elseif ($k === 'far') {
                $title = '📍 ' . ($ar ? $u . ' حاول تأكيد سيارة وهو على بعد ' . $dm . ' من الفرع' : $u . ' tried to confirm a car ' . $dm . ' away from the branch');
                $body[] = '🚗 ' . ($d['label'] ?? '') . ' · ' . ($ar ? 'فرع ' : '') . $bn;
                $body[] = $ar ? '⛔ لم تُقبل السيارة — مرة أخرى ويتوقف النظام عنه' : '⛔ The car was not accepted — once more and his system stops';
                $body[] = $ar ? '💡 إن كانت السيارات في مكان آخر (مخزن…) افتح الجرد واضغط «📍 تعديل مكان الجرد»' : '💡 If the cars are somewhere else (a storage…), open the check and tap «📍 Change the place»';
            } else {
                $title = '📵 ' . ($ar ? $u . ' يؤكد السيارات بدون موقع الهاتف (' . push_ar_cars((int)$d['n']) . ')' : $u . ' is confirming cars without the phone\'s location (' . (int)$d['n'] . ')');
                $body[] = $ar ? '📍 فرع ' . $bn . ' — الموقع مغلق أو غير متاح على هاتفه، فلا يُعرف أين كان' : '📍 ' . $bn . ' — location is off or unavailable on the phone';
            }
            $url = 'stock_check.php?lang=' . $lang . '&id=' . (int)($d['id'] ?? 0);
            break;
        case 'check_time_req':
            $bn = push_branch_label($pdo, (string)($d['branch'] ?? ''), $lang);
            $m = (int)($d['minutes'] ?? 15);
            $title = '⏳ ' . ($ar ? ($d['user'] ?? '') . ' يطلب ' . push_ar_mins($m) . ' إضافية لإكمال الجرد' : ($d['user'] ?? '') . ' asks for ' . $m . ' more minutes for the stock check');
            $body[] = ($ar ? '📍 فرع ' . $bn . ' · تم تأكيد ' . (int)$d['done'] . ' من أصل ' . (int)$d['total'] : '📍 ' . $bn . ' · ' . (int)$d['done'] . ' of ' . (int)$d['total'] . ' confirmed')
                    . ' · ' . ((int)($d['secs'] ?? 0) > 0 ? ($ar ? 'متبقٍّ ' . push_ar_mins(max(1, (int)ceil((int)$d['secs'] / 60))) : max(1, (int)ceil((int)$d['secs'] / 60)) . ' min left') : ($ar ? 'انتهى الوقت' : 'time is up'));
            if (!empty($d['reason'])) $body[] = '📝 ' . $d['reason'];
            $url = 'stock_check.php?lang=' . $lang . '&id=' . (int)($d['id'] ?? 0);
            break;
        case 'check_time_ans':
            $m = (int)($d['minutes'] ?? 0);
            $how = (string)($d['how'] ?? '');
            if ($how === 'refused') {
                $title = '✖ ' . ($ar ? 'رُفض طلب الوقت الإضافي للجرد' : 'The request for more time was refused');
                $body[] = $ar ? 'أكمل الجرد في الوقت المحدد' : 'Finish the check in the time set';
            } else {
                $title = ($how === 'approved' ? '✅ ' : '⏳ ') . ($ar ? ($how === 'approved' ? 'تمت الموافقة على ' . push_ar_mins($m) . ' إضافية للجرد' : 'أضافت الإدارة ' . push_ar_mins($m) . ' لوقت الجرد')
                                                                   : ($how === 'approved' ? $m . ' more minutes approved for the stock check' : 'Management added ' . $m . ' minutes to the stock check'));
                $body[] = $ar ? '⏱️ ينتهي الوقت الآن الساعة ' . ($d['until'] ?? '') : '⏱️ It now ends at ' . ($d['until'] ?? '');
            }
            $url = 'stock_check.php?lang=' . $lang . '&id=' . (int)($d['id'] ?? 0);
            break;
        case 'check_place':
            $bn = push_branch_label($pdo, (string)($d['branch'] ?? ''), $lang);
            $pl = ['mode' => (string)($d['mode'] ?? ''), 'm' => (int)($d['m'] ?? 0), 'place' => (string)($d['place'] ?? '')];
            $pt = function_exists('check_place_text') ? check_place_text($pl, $lang) : '';
            if (($d['to'] ?? '') === 'doer') {
                $title = '📍 ' . ($pl['mode'] === '' ? ($ar ? 'الجرد الآن في الفرع نفسه' : 'The check is now at the branch itself')
                                                     : ($ar ? 'تم تعديل مكان الجرد' . ($pl['place'] !== '' ? ': ' . $pl['place'] : '') : 'The check place was changed' . ($pl['place'] !== '' ? ': ' . $pl['place'] : '')));
                $body[] = '📏 ' . $pt;
                if ($pl['mode'] === 'off') $body[] = $ar ? '✅ يمكنك تأكيد السيارات من هناك — لن يتوقف النظام بسبب بعدك عن الفرع' : '✅ You can confirm the cars from there — being away from the branch will not stop your system';
                elseif ($pl['mode'] === 'wide') $body[] = $ar ? '✅ يمكنك تأكيد السيارات من أي مكان في هذه المسافة' : '✅ You can confirm cars from anywhere within this distance';
                if (!empty($d['unlocked'])) $body[] = $ar ? '🔓 فُتح النظام لك — أكمل الجرد' : '🔓 Your system is open again — carry on with the check';
            } else {
                $title = '📍 ' . ($ar ? ($d['by'] ?? '') . ' عدّل مكان الجرد — ' . $bn : ($d['by'] ?? '') . ' changed the check place — ' . $bn);
                $body[] = '📏 ' . $pt;
                if ((int)($d['cleared'] ?? 0) > 0) $body[] = $ar ? '🧹 أُلغيت محاولات «بعيد عن الفرع» السابقة في هذا الجرد (' . (int)$d['cleared'] . ')' : '🧹 Earlier «too far» answers in this check no longer count (' . (int)$d['cleared'] . ')';
                if (!empty($d['unlocked'])) $body[] = ($ar ? '🔓 فُتح النظام عن: ' : '🔓 Unlocked: ') . implode($ar ? '، ' : ', ', (array)$d['unlocked']);
            }
            $url = 'stock_check.php?lang=' . $lang . '&id=' . (int)($d['id'] ?? 0);
            break;
        case 'check_case':
            $bn = push_branch_label($pdo, (string)($d['branch'] ?? ''), $lang);
            $found = ($d['kind'] ?? '') === 'found';
            $title = ($found ? '✅ ' : '❗ ') . ($ar ? ($found ? 'وُجدت في إعادة الفحص: ' : 'ما زالت غير موجودة بعد إعادة الفحص: ') : ($found ? 'Found in the re-check: ' : 'Still missing after the re-check: ')) . ($d['label'] ?? '');
            $body[] = (!empty($d['chassis']) ? '🔑 ' . $d['chassis'] . ' · ' : '') . '📍 ' . $bn . (!empty($d['by']) ? ' · 👤 ' . $d['by'] : '');
            $body[] = $found ? ($ar ? 'أُغلقت المتابعة تلقائياً' : 'The follow-up was closed by itself') : ($ar ? 'القرار لك في صفحة الجرد: وُجدت / نُقلت / بيعت / مفقودة' : 'Decide on the stock check page: found / moved / sold / lost');
            $url = 'stock_check.php?lang=' . $lang . '#cases';
            break;
        case 'check_pair':
            $bn = push_branch_label($pdo, (string)($d['branch'] ?? ''), $lang);
            $df = (int)($d['diff'] ?? 0);
            $title = ($df ? '⚠️ ' : '👥 ') . ($ar ? 'الجرد المزدوج — فرع ' . $bn . ': ' . ($df ? 'اختلاف في ' . ($df === 2 ? 'سيارتين' : push_ar_cars($df)) : 'النتيجتان متطابقتان ✓') : 'Double check — ' . $bn . ': ' . ($df ? $df . ' cars differ' : 'both results match ✓'));
            $body[] = '👤 ' . ($d['who'] ?? '');
            foreach (array_slice((array)($d['lines'] ?? []), 0, 4) as $ln) $body[] = '• ' . $ln;
            $url = 'stock_check.php?lang=' . $lang . '&id=' . (int)($d['id'] ?? 0);
            break;
        case 'user_locked':
        case 'lock_basma':
            $who = (string)($d['user'] ?? '');
            $bl = ['stopped' => ($ar ? '⏹ أُوقفت البصمة من وقت الإيقاف' : '⏹ Clock-in stopped at the time of the stop') . (!empty($d['at']) ? ' (' . $d['at'] . ')' : ''),
                   'running' => $ar ? '▶ البصمة مستمرة أثناء الإيقاف' : '▶ Clock-in keeps running during the stop',
                   'pending' => $ar ? '❓ البصمة مستمرة حتى تقرر الإدارة: إيقافها من وقت الإيقاف أم استمرارها' : '❓ The clock-in keeps running until management decides: stop it from the moment of the stop, or keep it',
                   'none'    => $ar ? '— لم يكن مسجّلاً حضوره' : '— was not clocked in'][$d['basma'] ?? 'none'] ?? '';
            if ($event === 'user_locked') {
                $title = $ev[2] . ' ' . ($ar ? 'تم إيقاف النظام عن ' : 'System stopped for ') . $who;
                $body[] = '📝 ' . push_short((string)($d['reason'] ?? ''));
                if (($d['kind'] ?? '') === 'manual' && !empty($d['by'])) $body[] = ($ar ? '👤 بقرار من ' : '👤 By ') . $d['by'];
            } else {
                $title = $ev[2] . ' ' . ($ar ? 'البصمة — ' : 'Clock-in — ') . $who;
            }
            $body[] = $bl;
            $url = 'lockdown.php?lang=' . $lang;
            break;
        case 'lock_countdown':
            $mins = (int)($d['mins'] ?? 0);
            $minsTxt = $ar ? push_ar_mins($mins) : $mins . ' min';
            if (($d['step'] ?? '') === 'start') {
                if (!empty($d['for_admin'])) {
                    $title = $ev[2] . ' ' . ($ar ? 'عدّاد إيقاف البصمة — ' : 'Clock-in countdown — ') . ($d['user'] ?? '');
                    $body[] = ($ar ? '⏳ تتوقف بصمته بعد ' : '⏳ Clock-in stops in ') . $minsTxt . ' (' . ($d['until'] ?? '') . ')';
                    if (empty($d['hide_type'])) $body[] = !empty($d['fake']) ? ($ar ? '🎭 وهمي — للضغط فقط، البصمة لن تتوقف' : '🎭 Fake — pressure only, the clock-in will not stop')
                                                 : ($ar ? '⏹ حقيقي — ستتوقف البصمة فعلاً عند انتهاء العدّاد' : '⏹ Real — the clock-in really stops when it ends');
                } else {
                    $title = $ev[2] . ' ' . ($ar ? 'ستتوقف بصمتك خلال ' : 'Your clock-in stops in ') . $minsTxt;
                    $body[] = $ar ? '⚠️ عند انتهاء الوقت تتوقف بصمتك — تواصل مع مديرك الآن' : '⚠️ When the time is up your clock-in stops — contact your manager now';
                }
                if (($d['msg'] ?? '') !== '') $body[] = '📣 ' . push_short((string)$d['msg'], 250);
            } elseif (($d['step'] ?? '') === 'update') {
                if (!empty($d['for_admin'])) {
                    $title = $ev[2] . ' ' . ($ar ? 'تعديل عدّاد ' : 'Countdown changed — ') . ($d['user'] ?? '');
                    foreach ((array)($d['lines'] ?? []) as $ln) $body[] = $ln;
                } else {
                    $title = $ev[2] . ' ' . ($ar ? 'تحديث: ستتوقف بصمتك خلال ' : 'Update: your clock-in stops in ') . $minsTxt;
                    if (($d['msg'] ?? '') !== '') $body[] = '📣 ' . push_short((string)$d['msg'], 250);
                }
            } elseif (($d['step'] ?? '') === 'cancel') {
                $title = $ev[2] . ' ' . ($ar ? 'أُلغي عدّاد إيقاف البصمة — ' : 'Clock-in countdown cancelled — ') . ($d['user'] ?? '');
            } else {   // ended
                $title = $ev[2] . ' ' . ($ar ? 'انتهى عدّاد ' : 'Countdown ended — ') . ($d['user'] ?? '');
                if (empty($d['hide_type'])) $body[] = !empty($d['fake']) ? ($ar ? '🎭 كان وهمياً — البصمة ما زالت مستمرة' : '🎭 It was fake — the clock-in is still running')
                                             : ($ar ? '⏹ تم إيقاف البصمة الآن' : '⏹ The clock-in has been stopped');
            }
            $url = !empty($d['for_admin']) || ($d['step'] ?? '') !== 'start' ? 'lockdown.php?lang=' . $lang : 'transfer_lock.php?lang=' . $lang;
            break;
        case 'lock_reason':
            $title = $ev[2] . ' ' . ($ar ? 'تم تعديل سبب إيقاف النظام عن ' : 'Stop reason changed for ') . ($d['user'] ?? '');
            $body[] = ($ar ? '📝 السبب الجديد: ' : '📝 New reason: ') . (($d['reason'] ?? '') !== '' ? push_short((string)$d['reason']) : ($ar ? 'بدون سبب مكتوب' : 'no reason given'));
            if (($d['old'] ?? '') !== '') $body[] = ($ar ? '↩️ كان: ' : '↩️ Was: ') . push_short((string)$d['old'], 120);
            $url = 'lockdown.php?lang=' . $lang;
            break;
        case 'transfer_missing':
            $to = push_branch_label($pdo, (string)($d['to'] ?? ''), $lang);
            $title = $ev[2] . ' ' . ($ar ? $by . ' أبلغ أن ' . $line . ' لم تصل إلى ' . $to : $by . ' reports ' . $line . ' did not arrive at ' . $to);
            $body[] = trim(($col !== '' ? $col : '') . (!empty($car['chassis']) ? ' · 🔑 ' . $car['chassis'] : '') . (!empty($d['from']) ? ' · ' . ($ar ? 'من ' : 'from ') . push_branch_label($pdo, (string)$d['from'], $lang) : '') . (!empty($d['mover']) ? ' · ' . ($ar ? 'نقلها ' : 'moved by ') . $d['mover'] : ''), ' ·');
            if (!empty($d['note'])) $body[] = '📝 ' . $d['note'];
            $body[] = $ar ? '🛠️ مطلوب قرار الإدارة: وصلت / إلغاء النقل / نقلها لفرع آخر' : '🛠️ Needs a decision: arrived / cancel the transfer / move it elsewhere';
            $url = 'transfer_receive.php?lang=' . $lang . '#issues';
            break;
        case 'transfer_resolved':
            $how = ['arrived' => $ar ? 'تم تأكيد وصولها' : 'confirmed as arrived', 'cancelled' => $ar ? 'أُلغي النقل وأُعيدت إلى ' : 'transfer cancelled, back to ',
                    'moved' => $ar ? 'سُجّلت في ' : 'recorded at '][$d['how'] ?? 'arrived'] ?? '';
            $title = $ev[2] . ' ' . ($ar ? 'قرار الإدارة في ' : 'Decision on ') . $line . ': ' . $how . (in_array($d['how'] ?? '', ['cancelled', 'moved'], true) ? push_branch_label($pdo, (string)($d['branch'] ?? ''), $lang) : '');
            $body[] = ($ar ? '✍️ بواسطة ' : '✍️ by ') . $by . (!empty($car['chassis']) ? ' · 🔑 ' . $car['chassis'] : '');
            break;
        case 'transfer_unconfirmed':
            $title = $ev[2] . ' ' . ($ar ? 'لم يكن أحد في الفرع للاستلام: ' : 'Nobody at the branch to receive: ') . $line;
            $body[] = ($ar ? 'منقولة إلى ' : 'Moved to ') . push_branch_label($pdo, (string)($d['to'] ?? ''), $lang) . ' · ' . ($ar ? 'منذ ' . (int)$d['hours'] . ' ساعة' : (int)$d['hours'] . ' h ago') . (!empty($d['mover']) ? ' · ' . ($ar ? 'نقلها ' : 'moved by ') . $d['mover'] : '');
            $url = 'transfer_receive.php?lang=' . $lang . '&all=1';
            break;
        case 'amana_long':
            $title = $ev[2] . ' ' . ($ar ? 'أمانة خارج المعرض منذ ' . push_ar_days((int)$d['days']) . ': ' : 'Out on consignment for ' . (int)$d['days'] . ' days: ') . $line;
            $body[] = trim((!empty($d['dealer']) ? '🤝 ' . $d['dealer'] : '') . (!empty($d['salesman']) ? ' · 🧑‍💼 ' . $d['salesman'] : ''), ' ·');
            $body[] = $ar ? 'أغلقها كبيع أو أعِدها' : 'Close it as a sale or bring it back';
            break;
        case 'bank_waiting':
            $title = $ev[2] . ' ' . ($ar ? (int)$d['count'] . ' طلب تقسيط بانتظار رد البنك منذ أكثر من ' . push_ar_days((int)$d['days']) : (int)$d['count'] . ' installment requests waiting over ' . (int)$d['days'] . ' days');
            $body[] = implode("\n", array_slice((array)($d['names'] ?? []), 0, 4));
            $url = 'installments.php?lang=' . $lang;
            break;
        case 'clockout_forgot':
            $title = $ev[2] . ' ' . ($ar ? 'ما زلت مسجّلاً حضورك' : "You're still clocked in");
            $body[] = $ar ? 'إذا انتهى عملك فسجّل انصرافك الآن 👋' : 'If you have finished, clock out now 👋';
            $url = 'attendance.php?lang=' . $lang;
            break;
        case 'login_failed':
            $title = $ev[2] . ' ' . ($ar ? (int)$d['count'] . ' محاولات دخول خاطئة على حساب ' : (int)$d['count'] . ' wrong passwords for ') . ($d['username'] ?? '');
            $body[] = ($ar ? 'تم إيقاف الحساب مؤقتاً' : 'The account is locked for now') . (!empty($d['ip']) ? ' · 🌐 ' . $d['ip'] : '');
            $url = 'users.php?lang=' . $lang;
            break;
        case 'sensitive_change':
            $title = $ev[2] . ' ' . ($ar ? 'تغيير حساس: ' : 'Sensitive change: ') . ($line !== '' ? $line : trim(($d['brand'] ?? '') . ' ' . ($d['model'] ?? '')));
            foreach ((array)($d['lines'] ?? []) as $l) $body[] = $l;
            if (!empty($d['url'])) $url = $d['url'];
            break;
        case 'perm_changed':
        case 'perm_mine':
            $mine  = $event === 'perm_mine';
            $roleL = ['admin' => $ar ? 'الأدمن' : 'Admin', 'manager' => $ar ? 'المدير' : 'Manager', 'sales' => $ar ? 'المبيعات' : 'Sales'];
            $rl    = $roleL[$d['role'] ?? ''] ?? (string)($d['role'] ?? '');
            $isRole = ($d['target'] ?? '') === 'role';
            $title = $mine ? '🔑 ' . ($ar ? 'تم تغيير صلاحياتك' : 'Your permissions were changed')
                           : '🔐 ' . ($ar ? 'تغيير صلاحيات: ' : 'Permissions changed: ')
                             . ($isRole ? ($ar ? 'دور ' . $rl : $rl . ' role') : ($d['user'] ?? '') . ' (' . $rl . ')');
            $names = [];
            if (function_exists('perm_catalog')) foreach (perm_catalog() as $g) foreach ($g['perms'] as $k => $p) $names[$k] = $ar ? $p['ar'] : $p['en'];
            $list = function (array $keys) use ($names, $ar): string {
                $n = array_map(fn($k) => $names[$k] ?? $k, $keys);
                return implode($ar ? '، ' : ', ', array_slice($n, 0, 5)) . (count($n) > 5 ? ($ar ? ' و' . (count($n) - 5) . ' أخرى' : ' +' . (count($n) - 5) . ' more') : '');
            };
            if (!empty($d['on']))  $body[] = '✅ ' . ($mine ? ($ar ? 'صار مسموحاً لك: ' : 'You can now: ') : ($ar ? 'سُمح: ' : 'Allowed: ')) . $list((array)$d['on']);
            if (!empty($d['off'])) $body[] = '⛔ ' . ($mine ? ($ar ? 'لم يعد مسموحاً لك: ' : 'You can no longer: ') : ($ar ? 'مُنع: ' : 'Denied: ')) . $list((array)$d['off']);
            $how = (string)($d['how'] ?? 'save');
            if ($how === 'reset') $body[] = '↺ ' . ($ar ? 'رجوع للإعدادات الافتراضية' : 'Back to the default settings');
            if ($how === 'copy' && !empty($d['from'])) $body[] = '📋 ' . ($ar ? 'نُسخت من صلاحيات ' : 'Copied from ') . $d['from'];
            if ($mine && $isRole)  $body[] = '👥 ' . ($ar ? 'ضمن تعديل صلاحيات دور ' . $rl : 'Part of a change to the ' . $rl . ' role');
            if (!$mine && $isRole && !empty($d['affects'])) {
                $a = (array)$d['affects'];
                $body[] = '👥 ' . ($ar ? 'يخص: ' : 'Affects: ') . implode($ar ? '، ' : ', ', array_slice($a, 0, 6)) . (count($a) > 6 ? ' +' . (count($a) - 6) : '');
            }
            $url = $mine ? 'dashboard.php?lang=' . $lang
                         : 'permissions_admin.php?lang=' . $lang . ($isRole ? '&tab=' . ($d['role'] ?? 'manager') : '&tab=user&user_id=' . (int)($d['user_id'] ?? 0));
            break;
        case 'test':
            $title = '🔔 ' . ($ar ? 'تجربة إشعارات First 1 Car' : 'First 1 Car test notification');
            $body[] = $ar ? 'الإشعارات تعمل على هذا الجهاز ✅' : 'Notifications work on this device ✅';
            $url = 'notifications.php?lang=' . $lang;
            break;
        default:
            $title = $ev[2] . ' ' . ($ar ? $ev[0] : $ev[1]);
    }
    $noBy = ['test', 'sys_update', 'must_remind', 'must_edited', 'must_locked', 'must_answer', 'must_wrong', 'check_suspect', 'check_time_req', 'check_time_ans', 'check_place', 'check_case', 'check_pair', 'loc_ping', 'loc_result', 'weekly_card', 'login_new', 'check_plan', 'user_locked', 'check_tick', 'transfer_missing', 'transfer_resolved', 'check_start', 'check_warn', 'check_locked', 'check_done', 'transfer_received', 'duty_start', 'duty_warn', 'duty_locked', 'duty_done', 'duty_unlocked', 'sale_celebrate', 'last_car', 'reserve_old', 'stock_aged', 'transfer_unconfirmed',
             'amana_long', 'bank_waiting', 'clockout_forgot', 'login_failed', 'price_reserved'];
    if ($by !== '' && !in_array($event, $noBy, true) && strpos($event, 'att_') !== 0) $body[] = ($ar ? '✍️ بواسطة ' : '✍️ by ') . $by;
    return [
        'title' => mb_substr($title, 0, 120),
        'body'  => mb_substr(implode("\n", array_filter($body, fn($x) => trim((string)$x) !== '')), 0, 400),
        'url'   => $url,
    ];
}

/* ════════════════════════ the public API ════════════════════════ */
/** Queue of pushes to send once the page has finished answering. */
function push_queue(?array $job = null): array
{
    static $q = [];
    static $hooked = false;
    if ($job !== null) {
        $q[] = $job;
        if (!$hooked) {
            $hooked = true;
            register_shutdown_function('push_flush');
        }
    }
    return $q;
}

function push_flush(): void
{
    $jobs = push_queue();
    if (!$jobs) return;
    // let the user go: the page is done, the phones get their message after
    if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
    while (ob_get_level() > 0) @ob_end_flush();   // the whole page first (app_shell.php buffers it)
    if (function_exists('fastcgi_finish_request')) fastcgi_finish_request();
    elseif (function_exists('litespeed_finish_request')) litespeed_finish_request();
    ignore_user_abort(true);
    @set_time_limit(60);
    foreach ($jobs as $job) {
        try {
            $res = push_send_many($job['pdo'], $job['subs'], $job['payload'], $job['per'] ?? []);
            $ok  = count(array_filter($res, fn($r) => $r[0] >= 200 && $r[0] < 300));
            if (!empty($job['log_id'])) {
                $job['pdo']->prepare("UPDATE notify_log SET delivered = delivered + ?, failed = failed + ? WHERE id = ?")
                    ->execute([$ok, count($res) - $ok, $job['log_id']]);
            }
        } catch (Throwable $e) {
            error_log('push flush failed: ' . $e->getMessage());
        }
    }
}

function push_in_quiet_hours(array $opt): bool
{
    if (!$opt['quiet']) return false;
    $now = date('H:i');
    $from = $opt['quiet_from']; $to = $opt['quiet_to'];
    return $from <= $to ? ($now >= $from && $now < $to) : ($now >= $from || $now < $to);
}

/** Unread count per person — shown as the red number on the app icon. */
function notify_unread_counts(PDO $pdo, array $ids): array
{
    $ids = array_values(array_filter(array_map('intval', $ids)));
    if (!$ids) return [];
    $in = implode(',', $ids);
    $out = array_fill_keys($ids, 0);
    foreach ($pdo->query("SELECT i.user_id, COUNT(*) n FROM notify_inbox i JOIN notify_log l ON l.id = i.log_id
                          WHERE i.user_id IN ($in) AND l.event <> 'test'
                            AND (i.seen_at IS NULL OR (l.event = 'message' AND i.read_at IS NULL))
                          GROUP BY i.user_id") as $r) $out[(int)$r['user_id']] = (int)$r['n'];
    return $out;
}

/** Saves the notification in the log and in each person's inbox (each row gets a private link for its buttons). */
function notify_store(PDO $pdo, string $event, array $msg, string $actor, array $ids, bool $needAck = false, string $ref = ''): int
{
    $pdo->prepare("INSERT INTO notify_log (event, title, body, url, actor, recipients, need_ack, ref) VALUES (?, ?, ?, ?, ?, ?, ?, ?)")
        ->execute([$event, $msg['title'], $msg['body'], $msg['url'], $actor, count($ids), $needAck ? 1 : 0, $ref !== '' ? mb_substr($ref, 0, 255) : null]);
    $logId = (int)$pdo->lastInsertId();
    $ins = $pdo->prepare("INSERT INTO notify_inbox (log_id, user_id, tok) VALUES (?, ?, ?)");
    foreach ($ids as $id) $ins->execute([$logId, $id, bin2hex(random_bytes(12))]);
    return $logId;
}

/**
 * Sends a stored notification to the phones of $ids.
 * Each person gets: their unread count (app icon badge), buttons that work
 * right from the notification, and — when several of the same kind arrive
 * close together — one grouped notification ("3 × car sold") instead of many.
 * $now = true sends immediately and returns [devices, delivered, failed].
 */
function notify_deliver(PDO $pdo, int $logId, string $event, array $msg, array $ids, string $lang, string $tag, bool $needAck = false, bool $now = false, array $opts = []): array
{
    $ar = $lang === 'ar';
    $in = implode(',', array_map('intval', $ids));
    $subs = $pdo->query("SELECT id, user_id, endpoint, p256dh, auth FROM push_subscriptions WHERE user_id IN ($in)")->fetchAll(PDO::FETCH_ASSOC);
    $pdo->prepare("UPDATE notify_log SET devices = ? WHERE id = ?")->execute([count($subs), $logId]);
    if (!$subs) return [0, 0, 0];
    $withDev = array_values(array_unique(array_map('intval', array_column($subs, 'user_id'))));

    $badge = notify_unread_counts($pdo, $withDev);
    $roleOf = [];
    foreach ($pdo->query("SELECT id, role FROM users WHERE id IN (" . implode(',', $withDev) . ")") as $r) $roleOf[(int)$r['id']] = $r['role'];
    $toks = [];
    $st = $pdo->prepare("SELECT user_id, tok FROM notify_inbox WHERE log_id = ?");
    $st->execute([$logId]);
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) $toks[(int)$r['user_id']] = (string)$r['tok'];

    // same kind, not seen yet, in the last 15 minutes → one grouped notification
    $group = [];
    if (!in_array($event, ['message', 'test', 'sys_update', 'transfer_incoming', 'must_remind', 'must_edited', 'must_locked', 'check_suspect', 'check_time_req', 'check_time_ans', 'check_place', 'check_case', 'check_pair', 'loc_ping', 'loc_result', 'weekly_card', 'login_new', 'check_plan', 'check_item', 'check_start', 'check_tick', 'check_warn', 'check_locked', 'check_done', 'transfer_missing', 'user_locked', 'lock_basma', 'lock_reason', 'lock_countdown', 'duty_unlocked', 'perm_changed', 'perm_mine'], true)) {
        $in2 = implode(',', $withDev);
        $gs = $pdo->prepare("SELECT i.user_id, l.title FROM notify_inbox i JOIN notify_log l ON l.id = i.log_id
                             WHERE i.user_id IN ($in2) AND l.event = ? AND i.seen_at IS NULL AND l.created_at >= NOW() - INTERVAL 15 MINUTE
                             ORDER BY l.id DESC");
        $gs->execute([$event]);
        foreach ($gs->fetchAll(PDO::FETCH_ASSOC) as $r) $group[(int)$r['user_id']][] = (string)$r['title'];
    }
    $ev = notify_events()[$event] ?? null;

    $per = [];
    foreach ($withDev as $uid) {
        $p = ['badge' => $badge[$uid] ?? 0];
        $t = $toks[$uid] ?? '';
        $acts = [];
        if ($t !== '') {
            if ($event === 'message' && $needAck)       $acts['ack']  = [$ar ? '👍 تم الاطلاع' : '👍 OK', 'notify_act.php?a=ack&t=' . $t];
            $mustLocked = isset($opts['locked']) ? in_array($uid, array_map('intval', (array)$opts['locked']), true) : ($roleOf[$uid] ?? '') !== 'admin';
            if ($event === 'message' && !empty($opts['must']) && $mustLocked) $acts['open'] = [$ar ? '📖 اقرأ الآن' : '📖 Read now', $msg['url']];   // a mandatory message is confirmed only on its own screen
            elseif ($event === 'message' && !empty($opts['must']))  $acts['ack']  = [$ar ? '👍 تم الاطلاع' : '👍 OK', 'notify_act.php?a=ack&t=' . $t];
            if ($event === 'transfer_incoming')       { if (($roleOf[$uid] ?? '') === 'admin') $acts['recv'] = [$ar ? '✅ تم الاستلام' : '✅ Received', 'notify_act.php?a=recv&t=' . $t];
                                                        else $acts['open'] = [$ar ? '🔑 تأكيد الاستلام' : '🔑 Confirm', $msg['url']];   // everyone else types the chassis on the page
                                                        $acts['miss'] = [$ar ? '❌ لم تصل' : '❌ Did not arrive', 'notify_act.php?a=miss&t=' . $t]; }
            if ($event === 'clockout_forgot')           $acts['open'] = [$ar ? '🔵 تسجيل الانصراف' : '🔵 Clock out', $msg['url']];
            if ($event === 'check_time_req' && ($roleOf[$uid] ?? '') === 'admin') {   // more time for a stock check: answered from the phone
                $acts['xtok'] = [$ar ? '✅ موافقة' : '✅ Approve', 'notify_act.php?a=xtok&t=' . $t];
                $acts['xtno'] = [$ar ? '✖ رفض' : '✖ Refuse', 'notify_act.php?a=xtno&t=' . $t];
            }
            if ($event === 'user_locked' && !empty($opts['ask_basma']) && ($roleOf[$uid] ?? '') === 'admin') {
                $acts['bstop'] = [$ar ? '⏹ إيقاف البصمة' : '⏹ Stop clock-in', 'notify_act.php?a=bstop&t=' . $t];
                $acts['bkeep'] = [$ar ? '▶ استمرار البصمة' : '▶ Keep it running', 'notify_act.php?a=bkeep&t=' . $t];
            }
        }
        if ($acts) {
            $p['actions'] = array_map(fn($k, $a) => ['action' => $k, 'title' => $a[0]], array_keys($acts), $acts);
            $p['acts'] = array_map(fn($a) => $a[1], $acts);
        }
        $n = count($group[$uid] ?? []);
        if ($n >= 2 && $ev) {
            $p['title'] = $ev[2] . ' ' . ($ar ? $ev[0] : $ev[1]) . ' (' . $n . ')';
            $p['body']  = implode("\n", array_map(fn($x) => '• ' . trim(preg_replace('/^\S+\s+/u', '', $x, 1)), array_slice($group[$uid], 0, 3)))
                        . ($n > 3 ? "\n" . ($ar ? '… و' . ($n - 3) . ' أخرى' : '… and ' . ($n - 3) . ' more') : '');
            $p['tag']   = 'grp-' . $event;
            $p['url']   = 'notifications.php?lang=' . $lang;
        }
        $per[$uid] = $p;
    }

    $payload = [
        'title' => $msg['title'], 'body' => $msg['body'], 'url' => $msg['url'], 'tag' => $tag,
        'lang' => $lang, 'dir' => $ar ? 'rtl' : 'ltr', 'ts' => time() * 1000,
    ];
    if (!$now) {
        push_queue(['pdo' => $pdo, 'subs' => $subs, 'log_id' => $logId, 'payload' => $payload, 'per' => $per]);
        return [count($subs), 0, 0];
    }
    $res = push_send_many($pdo, $subs, $payload, $per);
    $ok = count(array_filter($res, fn($r) => $r[0] >= 200 && $r[0] < 300));
    $pdo->prepare("UPDATE notify_log SET delivered = delivered + ?, failed = failed + ? WHERE id = ?")->execute([$ok, count($res) - $ok, $logId]);
    return [count($subs), $ok, count($res) - $ok];
}

/**
 * Announce an event. Safe to call anywhere after a successful save:
 * it never throws and never slows the page down.
 *
 *   $data['owners'] = [usernames]  the people the event is about (they get it
 *                                  when "the person concerned" is on for it)
 *   $data['ref']                   what the buttons act on (e.g. 'mv:12,13')
 *   $data['force']                 send even during quiet hours
 *   $data['now']                   send right away (reminders sent by the cron)
 *   $data['skip'] = [usernames]    never these people (they were told another way)
 *   $data['self_too']              also the person who did it, even when that option is off
 */
function notify_event(PDO $pdo, string $event, array $data = []): void
{
    try {
        push_tables($pdo);
        $events = notify_events();
        if (!isset($events[$event])) return;
        $opt  = notify_options($pdo);
        $actor = (string)($data['actor'] ?? ($_SESSION['username'] ?? ''));
        $data['actor'] = $actor;

        // the dashboard's live activity keeps everything, whoever gets a notification
        if (in_array($event, notify_activity_events(), true)) {
            try {
                $am = notify_message($pdo, $event, $data, $opt['lang']);
                $pdo->prepare("INSERT INTO activity_log (event, title, actor, url) VALUES (?, ?, ?, ?)")->execute([$event, $am['title'], $actor, $am['url']]);
            } catch (Throwable $e) { error_log('activity_log: ' . $e->getMessage()); }
        }

        // exactly these people (chosen by the admin for this one action, e.g. a stock check)
        if (isset($data['only']) && is_array($data['only'])) {
            $only = array_values(array_unique(array_filter(array_map('strval', $data['only']))));
            if (!$only) return;
            $ph = implode(',', array_fill(0, count($only), '?'));
            $st = $pdo->prepare("SELECT id FROM users WHERE active = 1 AND username IN ($ph)");
            $st->execute($only);
            $ids = array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
            if (!$ids) return;
            $msg = notify_message($pdo, $event, $data, $opt['lang']);
            $logId = notify_store($pdo, $event, $msg, $actor, $ids, false, (string)($data['ref'] ?? ''));
            if (empty($data['force']) && push_in_quiet_hours($opt)) return;
            notify_deliver($pdo, $logId, $event, $msg, $ids, $opt['lang'], (string)($data['tag'] ?? ($event . '-' . $logId)), false, !empty($data['now']),
                           ['ask_basma' => !empty($data['ask_basma'])]);
            return;
        }

        $rule = notify_rules($pdo)[$event];
        $always = !empty($data['always_admin']);      // the admin must always know (e.g. a car that did not arrive)
        if (!$rule['on'] && !$always) return;
        if (!$rule['on']) $rule = ['on' => true, 'roles' => [], 'plus' => [], 'minus' => [], 'owner' => $rule['owner']];

        // who should get it
        $users = $pdo->query("SELECT id, username, role FROM users WHERE active = 1")->fetchAll(PDO::FETCH_ASSOC);
        $owners = array_map('strval', (array)($data['owners'] ?? []));
        $skip   = array_map('strval', (array)($data['skip'] ?? []));   // people who get this news another way
        $selfToo = !empty($data['self_too']);                          // also the person who did it (e.g. a permissions save)
        $ids = [];
        foreach ($users as $u) {
            $id = (int)$u['id'];
            $in = in_array($u['role'], $rule['roles'], true) || in_array($id, $rule['plus'], true)
               || ($rule['owner'] && in_array($u['username'], $owners, true));
            if (in_array($id, $rule['minus'], true)) $in = false;
            if (!$opt['self'] && !$selfToo && $actor !== '' && $u['username'] === $actor) $in = false;
            if ($always && $u['role'] === 'admin' && $u['username'] !== $actor) $in = true;
            if (in_array($u['username'], $skip, true)) $in = false;
            if ($in) $ids[] = $id;
        }
        if (!$ids) return;

        $msg = notify_message($pdo, $event, $data, $opt['lang']);
        $logId = notify_store($pdo, $event, $msg, $actor, $ids, false, (string)($data['ref'] ?? ''));

        if (empty($data['force']) && push_in_quiet_hours($opt)) return;   // kept in history, no sound at night

        notify_deliver($pdo, $logId, $event, $msg, $ids, $opt['lang'], (string)($data['tag'] ?? ($event . '-' . ($data['car']['id'] ?? $logId))), false, !empty($data['now']),
                       ['ask_basma' => !empty($data['ask_basma'])]);
    } catch (Throwable $e) {
        error_log('notify_event(' . $event . ') failed: ' . $e->getMessage());
    }
}

/** Test message to one user's devices (or one device) — sent right away, returns results. */
function notify_test(PDO $pdo, int $userId, ?int $subId = null, string $lang = 'ar'): array
{
    push_tables($pdo);
    $msg = notify_message($pdo, 'test', [], $lang);
    $sql = "SELECT id, user_id, endpoint, p256dh, auth FROM push_subscriptions WHERE user_id = ?" . ($subId ? " AND id = " . (int)$subId : '');
    $st = $pdo->prepare($sql);
    $st->execute([$userId]);
    $subs = $st->fetchAll(PDO::FETCH_ASSOC);
    if (!$subs) return [];
    return push_send_many($pdo, $subs, ['title' => $msg['title'], 'body' => $msg['body'], 'url' => $msg['url'], 'tag' => 'test-' . time(),
                                        'lang' => $lang, 'dir' => $lang === 'ar' ? 'rtl' : 'ltr', 'ts' => time() * 1000]);
}

/**
 * A message the admin writes, sent right away to the chosen people (ignores
 * quiet hours — the admin is sending it on purpose). Kept in the log and in
 * each person's inbox. $needAck adds a "تمام" button everyone confirms with.
 * Returns [people, devices, delivered, failed, logId].
 */
function notify_custom(PDO $pdo, array $userIds, string $title, string $body, string $actor = '', bool $needAck = false): array
{
    push_tables($pdo);
    $ids = array_values(array_unique(array_filter(array_map('intval', $userIds))));
    if (!$ids) return [0, 0, 0, 0, 0];
    $in  = implode(',', $ids);
    $ids = array_map('intval', $pdo->query("SELECT id FROM users WHERE active = 1 AND id IN ($in)")->fetchAll(PDO::FETCH_COLUMN));
    if (!$ids) return [0, 0, 0, 0, 0];

    $logId = notify_store($pdo, 'message', ['title' => $title, 'body' => $body, 'url' => 'dashboard.php'], $actor, $ids, $needAck);
    $url   = 'dashboard.php?msg=' . $logId;   // tapping it on the phone opens the message inside the system
    $pdo->prepare("UPDATE notify_log SET url = ? WHERE id = ?")->execute([$url, $logId]);

    $rtl = (bool)preg_match('/\p{Arabic}/u', $title . $body);
    [$devs, $ok, $bad] = notify_deliver($pdo, $logId, 'message', ['title' => $title, 'body' => $body, 'url' => $url], $ids,
                                        $rtl ? 'ar' : 'en', 'msg-' . $logId, $needAck, true);
    return [count($ids), $devs, $ok, $bad, $logId];
}

/** A short, human name for a device from its browser string. */
function push_device_name(string $ua): string
{
    $os = 'Device';
    if (preg_match('/iPhone/i', $ua)) $os = 'iPhone';
    elseif (preg_match('/iPad/i', $ua)) $os = 'iPad';
    elseif (preg_match('/Android/i', $ua)) $os = preg_match('/SM-|Samsung/i', $ua) ? 'Samsung Android' : 'Android';
    elseif (preg_match('/Macintosh/i', $ua)) $os = 'Mac';
    elseif (preg_match('/Windows/i', $ua)) $os = 'Windows';
    $br = '';
    if (preg_match('/SamsungBrowser/i', $ua)) $br = 'Samsung Internet';
    elseif (preg_match('/EdgA?\//i', $ua)) $br = 'Edge';
    elseif (preg_match('/Firefox|FxiOS/i', $ua)) $br = 'Firefox';
    elseif (preg_match('/CriOS|Chrome/i', $ua)) $br = 'Chrome';
    elseif (preg_match('/Safari/i', $ua)) $br = 'Safari';
    return trim($os . ($br !== '' ? ' · ' . $br : ''));
}
