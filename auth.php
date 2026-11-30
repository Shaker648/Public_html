<?php
/*
 * auth.php — included at the top of EVERY protected page.
 *
 *  1. Starts session if not already started (safe cookie flags).
 *  2. Checks session exists (user_id set) — or restores it from a valid
 *     "remember me" token on this device.
 *  3. Re-queries the DB on EVERY request to verify the user is still active.
 *     → If an admin disables the account, the next page load logs them out.
 *  4. Destroys session and redirects to login on any failure, remembering the
 *     page that was opened so login can bring the user straight back to it.
 */

require_once __DIR__ . '/auth_remember.php';
f1c_session_start();

require_once __DIR__ . '/config.php';   // safe to include multiple times — once is fine

// Step 1: Must be logged in (a remembered device signs itself back in)
if (!isset($_SESSION['user_id']) && !f1c_remember_login($pdo)) {
    $next = '';
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
        $next = f1c_safe_next(ltrim(basename(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: ''), '/')
              . (($q = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_QUERY)) ? '?' . $q : ''));
    }
    $lang = ($_GET['lang'] ?? 'ar') === 'en' ? 'en' : 'ar';
    header('Location: index.php?lang=' . $lang . ($next !== '' ? '&next=' . urlencode($next) : ''));
    exit;
}

// Step 2: Verify user is still active in DB on every request
// This is what makes disabled-user lockout work immediately.
$stmt = $pdo->prepare("SELECT id, username, role, active FROM users WHERE id = ? LIMIT 1");
$stmt->execute([$_SESSION['user_id']]);
$currentUser = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$currentUser || (int)$currentUser['active'] !== 1) {
    // User not found OR has been disabled — kill session (and this device's
    // remember-me token) and redirect
    f1c_remember_forget($pdo);
    session_unset();
    session_destroy();
    header('Location: index.php?disabled=1');
    exit;
}

// Step 2b: this device — an admin may have signed it out (devices.php)
if (is_file(__DIR__ . '/devices_helpers.php')) {
    require_once __DIR__ . '/devices_helpers.php';
    if (dev_touch($pdo, (int)$currentUser['id']) === 'revoked') {
        f1c_remember_forget($pdo);
        session_unset();
        session_destroy();
        header('Location: index.php?signedout=1');
        exit;
    }
}

// Step 3: Refresh session data in case role changed
$_SESSION['username'] = $currentUser['username'];
$_SESSION['role']     = $currentUser['role'];

// "Online now": remember when this person was last active (at most once a minute)
if (time() - (int)($_SESSION['seen_t'] ?? 0) >= 60) {
    $_SESSION['seen_t'] = time();
    try {
        $pdo->prepare("UPDATE users SET last_seen = NOW() WHERE id = ?")->execute([$currentUser['id']]);
    } catch (Throwable $e) {
        try { $pdo->exec("ALTER TABLE users ADD last_seen DATETIME NULL"); } catch (Throwable $e2) {}
    }
}

// Step 4: Load the permission engine — every protected page gets can() / perm_require().
require_once __DIR__ . '/permissions.php';

// Step 4b: an admin asked where this person is («تأكيد التواجد»): nothing opens until the phone sends its
// location — whatever page is opened, the request screen comes first. Never an admin.
if ($currentUser['role'] !== 'admin' && is_file(__DIR__ . '/check_auto.php')) {
    $__page = basename($_SERVER['SCRIPT_NAME'] ?? '');
    if (!in_array($__page, ['loc_ping.php', 'logout.php', 'push_subscribe.php'], true)) {
        try {
            $__lp = $pdo->prepare("SELECT 1 FROM loc_pings WHERE user_id = ? AND status = 'pending' LIMIT 1");
            $__lp->execute([$currentUser['id']]);
            if ($__lp->fetchColumn()) {
                $lang = ($_GET['lang'] ?? 'ar') === 'en' ? 'en' : 'ar';
                if (stripos($_SERVER['HTTP_ACCEPT'] ?? '', 'text/html') === false) {
                    http_response_code(423);
                    header('Content-Type: application/json; charset=utf-8');
                    exit(json_encode(['ok' => false, 'error' => 'loc_ping', 'go' => 'loc_ping.php?lang=' . $lang]));
                }
                header('Location: loc_ping.php?lang=' . $lang);
                exit;
            }
        } catch (Throwable $e) {}   // table not created yet → nobody has been asked
    }
}

// Step 4c: a mandatory message («رسالة إلزامية») is waiting: nothing opens — البصمة included — until it is
// read and confirmed on must_read.php. A location request (4b) comes first. Whoever the sender chose —
// managers and admins too (the sender never gets a row, see must_send).
if (is_file(__DIR__ . '/must_read_helpers.php')) {
    $__page = basename($_SERVER['SCRIPT_NAME'] ?? '');
    if (!in_array($__page, ['must_read.php', 'loc_ping.php', 'logout.php', 'push_subscribe.php'], true)) {
        require_once __DIR__ . '/must_read_helpers.php';
        if (must_has_pending($pdo, (int)$currentUser['id'])) {
            $lang = ($_GET['lang'] ?? 'ar') === 'en' ? 'en' : 'ar';
            if (stripos($_SERVER['HTTP_ACCEPT'] ?? '', 'text/html') === false) {
                http_response_code(423);
                header('Content-Type: application/json; charset=utf-8');
                exit(json_encode(['ok' => false, 'error' => 'must_read', 'go' => 'must_read.php?lang=' . $lang]));
            }
            header('Location: must_read.php?lang=' . $lang);
            exit;
        }
    }
}

// Step 5: locked (transferred cars not confirmed in time, or a surprise stock check not
// finished) → only the lock screen, the stock check and signing out until the admin
// unlocks. No clocking in or out while locked. Never an admin.
if ($currentUser['role'] !== 'admin') {
    $__page = basename($_SERVER['SCRIPT_NAME'] ?? '');
    if (!in_array($__page, ['transfer_lock.php', 'stock_check.php', 'logout.php', 'push_subscribe.php', 'notify_feed.php', 'loc_ping.php', 'must_read.php'], true)) {   // a location request / a mandatory message comes first (steps 4b, 4c)
        try {
            $__lk = $pdo->prepare("SELECT 1 FROM user_locks WHERE user_id = ? AND unlocked_at IS NULL LIMIT 1");
            $__lk->execute([$currentUser['id']]);
            if ($__lk->fetchColumn()) {
                $lang = ($_GET['lang'] ?? 'ar') === 'en' ? 'en' : 'ar';
                if (stripos($_SERVER['HTTP_ACCEPT'] ?? '', 'text/html') === false) {   // background requests get a short answer
                    http_response_code(423);
                    header('Content-Type: application/json; charset=utf-8');
                    exit(json_encode(['ok' => false, 'error' => 'locked']));
                }
                header('Location: transfer_lock.php?lang=' . $lang);
                exit;
            }
        } catch (Throwable $e) {}   // table not created yet → nobody is locked
    }
    // a surprise stock check in progress: the system is closed for whoever is doing it. Only the check
    // itself (and signing out) opens until it is finished — not even the notifications list, because
    // old notifications can carry chassis numbers. The numbers can only come from the cars.
    if (!in_array($__page, ['stock_check.php', 'logout.php', 'push_subscribe.php', 'transfer_lock.php', 'loc_ping.php', 'must_read.php'], true)) {
        try {
            $__ck = $pdo->prepare("SELECT c.id FROM stock_checks c JOIN stock_check_users u ON u.check_id = c.id WHERE u.user_id = ? AND c.status IN ('active', 'expired') ORDER BY c.deadline LIMIT 1");
            $__ck->execute([$currentUser['id']]);
            if ($__cid = (int)$__ck->fetchColumn()) {
                $lang = ($_GET['lang'] ?? 'ar') === 'en' ? 'en' : 'ar';
                if (stripos($_SERVER['HTTP_ACCEPT'] ?? '', 'text/html') === false) {
                    http_response_code(423);
                    header('Content-Type: application/json; charset=utf-8');
                    exit(json_encode(['ok' => false, 'error' => 'stock_check']));
                }
                header('Location: stock_check.php?lang=' . $lang . '&id=' . $__cid);
                exit;
            }
        } catch (Throwable $e) {}   // table not created yet → no check is running
    }
}

// Step 5c: «تحديث النظام» — while this person's update installs, only the install screen (sys_update.php); once it
// is installed, «تم التحديث» and what is new, once. A location request, a mandatory message, a stopped system and a
// stock check in progress (above) come first: the update waits for them. Never an admin (they send it).
if ($currentUser['role'] !== 'admin' && is_file(__DIR__ . '/sys_update_helpers.php')) {
    $__page = basename($_SERVER['SCRIPT_NAME'] ?? '');
    if (!in_array($__page, ['sys_update.php', 'logout.php', 'push_subscribe.php', 'loc_ping.php', 'must_read.php', 'transfer_lock.php', 'stock_check.php'], true)) {
        require_once __DIR__ . '/sys_update_helpers.php';
        $__up = sys_update_gate($pdo, (int)$currentUser['id']);
        if ($__up !== '') {
            $lang = ($_GET['lang'] ?? 'ar') === 'en' ? 'en' : 'ar';
            $__html = stripos($_SERVER['HTTP_ACCEPT'] ?? '', 'text/html') !== false;
            if ($__up === 'install' && !$__html) {   // background requests get a short answer while it installs
                http_response_code(423);
                header('Content-Type: application/json; charset=utf-8');
                exit(json_encode(['ok' => false, 'error' => 'sys_update', 'go' => 'sys_update.php?lang=' . $lang]));
            }
            if ($__html) { header('Location: sys_update.php?lang=' . $lang); exit; }   // «تم التحديث» only stops a page being opened
        }
    }
}

// Step 6: the shared shell — one font, one style file, the bottom bar and search on every page
if (is_file(__DIR__ . '/app_shell.php')) { require_once __DIR__ . '/app_shell.php'; app_shell_start(); }
