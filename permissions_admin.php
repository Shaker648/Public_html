<?php
/*
 * permissions_admin.php — the permission control center.
 *
 * ADMIN ONLY (hard-coded — this page can never be opened by anyone else).
 * Reached from the Users page (👥) via the 🔐 Permissions button.
 *
 * Tabs:
 *  - 👑 / 🛡 / 💼  one per role: a switch for every page & feature. Rows that differ from the built-in
 *    default are highlighted; each role can be reset to its defaults. Only the differences are stored,
 *    so a default that changes later still reaches the role.
 *  - 👤 per user: inherit / always allow / always deny for one person, the final result and WHY
 *    (role, this person, needed by another permission, locked), copy another person's settings.
 *  - 📋 compare roles: every permission × the three roles on one screen.
 *  - 🕓 change log: who changed which permission, for whom, from what to what, and when.
 *
 * Every save that really changes something sends a notification (perm_notify_change() in permissions.php):
 * each person concerned gets their own list, the admins get a summary; the confirmation shows who was told.
 *
 * Links between permissions (perm_requires() in permissions.php): allowing a feature also allows what it
 * needs (a card button → the page it opens, a page's tools → the page). The switches follow live.
 *
 * Locked permissions (dashboard for everyone, Users page for admins) are shown but cannot be switched off,
 * so an admin can never lock themselves out of this page.
 */

require 'auth.php';
require 'config.php';

// Hard admin gate — NOT permission-driven on purpose.
if (($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: dashboard.php?denied=1');
    exit;
}

perm_ensure_tables($pdo);
perm_audit_ensure($pdo);

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['csrf_token'];

$lang = $_GET['lang'] ?? 'ar';
if (!in_array($lang, ['ar', 'en'], true)) $lang = 'ar';
$dir = $lang === 'ar' ? 'rtl' : 'ltr';
$me  = (string)($_SESSION['username'] ?? '');

$catalog  = perm_catalog();
$defaults = perm_defaults();
$roles    = ['admin', 'manager', 'sales'];
$allKeys  = perm_all_keys();
$requires = perm_requires();
$pageBtns = perm_page_buttons();
$permName = [];
foreach ($catalog as $g) foreach ($g['perms'] as $k => $pp) $permName[$k] = $pp;
$nameOf = fn(string $k): string => isset($permName[$k]) ? ($lang === 'ar' ? $permName[$k]['ar'] : $permName[$k]['en']) : $k;

/** Everything a set of allowed keys pulls in (needs + card buttons of pages), repeated until nothing changes. */
function pa_close(array $on, array $requires, array $pageBtns, array $skip = []): array
{
    do {
        $added = false;
        foreach (array_keys($on) as $k) {
            $needs = $requires[$k] ?? [];
            if (isset($pageBtns[$k])) $needs[] = $pageBtns[$k];
            foreach ($needs as $n) if (!isset($on[$n]) && !isset($skip[$n])) { $on[$n] = true; $added = true; }
        }
    } while ($added);
    return $on;
}

/* ── Handle saves ─────────────────────────────────────────────── */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($csrfToken, (string)($_POST['csrf_token'] ?? ''))) {
        http_response_code(403);
        die('Invalid CSRF token');
    }
    $action  = $_POST['action'] ?? '';
    $backTab = 'manager';
    $flash   = '';
    $extra   = '';

    if (in_array($action, ['save_role', 'reset_role'], true) && in_array($_POST['role'] ?? '', $roles, true)) {
        $role    = $_POST['role'];
        $backTab = $role;
        $before  = perm_effective_role($pdo, $role);
        $snapBefore = perm_snapshot($pdo, $role);   // every person of this role, to tell them what changed for them
        try {
            $pdo->beginTransaction();
            if ($action === 'reset_role') {
                $pdo->prepare("DELETE FROM role_permissions WHERE role = ?")->execute([$role]);
                $flash = 'reset';
            } else {
                $on = [];
                foreach ((array)($_POST['perm'] ?? []) as $k => $v) if (in_array($k, $allKeys, true)) $on[$k] = true;
                $on  = pa_close($on, $requires, $pageBtns);
                $rep = $pdo->prepare("REPLACE INTO role_permissions (role, perm_key, allowed) VALUES (?, ?, ?)");
                $del = $pdo->prepare("DELETE FROM role_permissions WHERE role = ? AND perm_key = ?");
                foreach ($allKeys as $key) {
                    $want = isset($on[$key]);
                    if (perm_key_locked($key, $role) || $want === $defaults[$role][$key]) $del->execute([$role, $key]);   // same as default → nothing stored
                    else $rep->execute([$role, $key, $want ? 1 : 0]);
                }
                // rows for permissions that no longer exist
                foreach (array_keys(perm_role_overrides($pdo, $role)) as $k) if (!in_array($k, $allKeys, true)) $del->execute([$role, $k]);
                $flash = 'saved';
            }
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('permissions_admin role save: ' . $e->getMessage());
            $flash = 'error';
        }
        if ($flash !== 'error') {
            $after = perm_effective_role($pdo, $role);
            $chg = [];
            foreach ($allKeys as $k) if (($before[$k] ?? false) !== ($after[$k] ?? false)) $chg[$k] = [$before[$k] ? 'allow' : 'deny', $after[$k] ? 'allow' : 'deny'];
            if ($chg || $action === 'reset_role') perm_audit_write($pdo, $me, $action === 'reset_role' ? 'reset' : 'save', 'role', $role, $role, $chg);
            $extra = '&n=' . count($chg);
            $_SESSION['perm_told'] = perm_notify_change($pdo, $me, 'role', ['role' => $role], $snapBefore, perm_snapshot($pdo, $role), $chg,
                                                        $action === 'reset_role' ? 'reset' : 'save');
        }
    }

    if (in_array($action, ['save_user', 'reset_user', 'copy_user'], true) && (int)($_POST['user_id'] ?? 0) > 0) {
        $uid     = (int)$_POST['user_id'];
        $backTab = 'user';
        $uq = $pdo->prepare("SELECT id, username, role FROM users WHERE id = ? LIMIT 1");
        $uq->execute([$uid]);
        $tu = $uq->fetch(PDO::FETCH_ASSOC);
        if ($tu) {
            $oldOv   = perm_user_overrides($pdo, $uid);
            $roleEff = perm_effective_role($pdo, $tu['role']);
            $snapBefore = perm_snapshot($pdo, '', $uid);
            $fromName = '';
            try {
                $pdo->beginTransaction();
                if ($action === 'reset_user') {
                    $pdo->prepare("DELETE FROM user_permissions WHERE user_id = ?")->execute([$uid]);
                    $flash = 'reset';
                } elseif ($action === 'copy_user') {
                    $from = (int)($_POST['from_user'] ?? 0);
                    if ($from > 0 && $from !== $uid) {
                        $src = perm_user_overrides($pdo, $from);
                        $fq = $pdo->prepare("SELECT username FROM users WHERE id = ?");
                        $fq->execute([$from]);
                        $fromName = (string)$fq->fetchColumn();
                        $pdo->prepare("DELETE FROM user_permissions WHERE user_id = ?")->execute([$uid]);
                        $ins = $pdo->prepare("INSERT INTO user_permissions (user_id, perm_key, allowed) VALUES (?, ?, ?)");
                        foreach ($src as $k => $v) if (in_array($k, $allKeys, true) && !perm_key_locked($k, $tu['role'])) $ins->execute([$uid, $k, $v ? 1 : 0]);
                        $flash = 'copied';
                    }
                } else {
                    $vals = [];
                    foreach ((array)($_POST['perm'] ?? []) as $k => $v) {
                        if (in_array($k, $allKeys, true) && in_array($v, ['inherit', 'allow', 'deny'], true)) $vals[$k] = $v;
                    }
                    // allowing something allows what it needs — only where the role does not already give it
                    // and the admin did not deny it for this person on purpose
                    $allowed = array_filter($vals, fn($v) => $v === 'allow');
                    $skip = array_filter($vals, fn($v) => $v === 'deny');
                    foreach (array_keys(pa_close(array_map(fn() => true, $allowed), $requires, $pageBtns, $skip)) as $k) {
                        if (($vals[$k] ?? 'inherit') === 'inherit' && empty($roleEff[$k])) $vals[$k] = 'allow';
                    }
                    $ins = $pdo->prepare("REPLACE INTO user_permissions (user_id, perm_key, allowed) VALUES (?, ?, ?)");
                    $del = $pdo->prepare("DELETE FROM user_permissions WHERE user_id = ? AND perm_key = ?");
                    foreach ($allKeys as $key) {
                        $v = perm_key_locked($key, $tu['role']) ? 'inherit' : ($vals[$key] ?? 'inherit');
                        if ($v === 'allow')     $ins->execute([$uid, $key, 1]);
                        elseif ($v === 'deny')  $ins->execute([$uid, $key, 0]);
                        else                    $del->execute([$uid, $key]);
                    }
                    foreach (array_keys($oldOv) as $k) if (!in_array($k, $allKeys, true)) $del->execute([$uid, $k]);   // stale keys
                    $flash = 'saved';
                }
                $pdo->commit();
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                error_log('permissions_admin user save: ' . $e->getMessage());
                $flash = 'error';
            }
            if ($flash !== 'error' && $flash !== '') {
                $newOv = perm_user_overrides($pdo, $uid);
                $st = fn(array $ov, string $k) => array_key_exists($k, $ov) ? ($ov[$k] ? 'allow' : 'deny') : 'inherit';
                $chg = [];
                foreach (array_unique(array_merge(array_keys($oldOv), array_keys($newOv))) as $k) {
                    if ($st($oldOv, $k) !== $st($newOv, $k)) $chg[$k] = [$st($oldOv, $k), $st($newOv, $k)];
                }
                if ($chg || $action !== 'save_user') {
                    perm_audit_write($pdo, $me, $action === 'save_user' ? 'save' : ($action === 'reset_user' ? 'reset' : 'copy'), 'user', (string)$uid, (string)$tu['username'], $chg);
                }
                $extra = '&n=' . count($chg);
                $how = $action === 'save_user' ? 'save' : ($action === 'reset_user' ? 'reset' : 'copy');
                $_SESSION['perm_told'] = perm_notify_change($pdo, $me, 'user', ['role' => $tu['role'], 'user' => $tu['username'], 'user_id' => $uid],
                                                            $snapBefore, perm_snapshot($pdo, '', $uid), [], $how, $fromName);
            }
            header("Location: permissions_admin.php?lang=$lang&tab=user&user_id=$uid&flash=$flash$extra");
            exit;
        }
    }

    header("Location: permissions_admin.php?lang=$lang&tab=$backTab&flash=$flash$extra");
    exit;
}

$flash = $_GET['flash'] ?? '';
$nChg  = (int)($_GET['n'] ?? -1);
$told  = (array)($_SESSION['perm_told'] ?? []);   // who got a notification about the last save
unset($_SESSION['perm_told']);
$tab   = $_GET['tab'] ?? 'manager';
if (!in_array($tab, ['admin', 'manager', 'sales', 'user', 'matrix', 'log'], true)) $tab = 'manager';

/* ── Data for rendering ───────────────────────────────────────── */
$roleEffective = [];
foreach ($roles as $r) $roleEffective[$r] = perm_effective_role($pdo, $r);

$allUsers = $pdo->query("SELECT id, username, role, active FROM users ORDER BY active DESC, FIELD(role,'admin','manager','sales'), username")->fetchAll(PDO::FETCH_ASSOC);
$ovPerUser = [];
try {
    foreach ($pdo->query("SELECT user_id, COUNT(*) AS n FROM user_permissions GROUP BY user_id")->fetchAll(PDO::FETCH_ASSOC) as $r) $ovPerUser[(int)$r['user_id']] = (int)$r['n'];
} catch (Throwable $e) {}
$selUserId = (int)($_GET['user_id'] ?? 0);
$selUser   = null;
foreach ($allUsers as $u) if ((int)$u['id'] === $selUserId) { $selUser = $u; break; }
$selUserOverrides = $selUser ? perm_user_overrides($pdo, $selUserId) : [];
$selUserRoleEff   = $selUser ? $roleEffective[$selUser['role']] ?? perm_effective_role($pdo, $selUser['role']) : [];
$selExplain       = $selUser ? perm_explain($pdo, $selUserId, $selUser['role']) : ['eff' => [], 'src' => [], 'via' => []];

/* Count of permissions that differ from the default, per role (badge on the tab) */
$ovCount = [];
foreach ($roles as $r) {
    $n = 0;
    foreach ($allKeys as $k) if (!perm_key_locked($k, $r) && ($roleEffective[$r][$k] ?? false) !== $defaults[$r][$k]) $n++;
    $ovCount[$r] = $n;
}

$auditRows = [];
if ($tab === 'log') {
    try { $auditRows = $pdo->query("SELECT * FROM perm_audit ORDER BY id DESC LIMIT 300")->fetchAll(PDO::FETCH_ASSOC); } catch (Throwable $e) {}
}

$t = [
    'ar' => [
        'title'         => 'مركز التحكم في الصلاحيات',
        'subtitle'      => 'تحكم كامل: من يرى كل صفحة وكل تفصيلة — حسب الدور أو لكل مستخدم، مع سجل لكل تغيير',
        'users'         => 'المستخدمون',
        'car_images'    => 'صور السيارات',
        'dashboard'     => 'الرئيسية',
        'admin'         => '👑 الأدمن',
        'manager'       => '🛡 المدير',
        'sales'         => '💼 المبيعات',
        'per_user'      => '👤 لكل مستخدم',
        'matrix'        => '📋 مقارنة الأدوار',
        'log'           => '🕓 سجل التغييرات',
        'save'          => '💾 حفظ التغييرات',
        'reset'         => '↩️ إرجاع للوضع الافتراضي',
        'reset_confirm' => 'إرجاع كل صلاحيات هذا الدور للوضع الافتراضي؟',
        'reset_user_confirm' => 'حذف كل التخصيصات الخاصة بهذا المستخدم؟ (سيرث صلاحيات دوره)',
        'modified'      => 'مُعدّل عن الافتراضي',
        'locked'        => '🔒 مقفول',
        'allow'         => 'مسموح',
        'deny'          => 'ممنوع',
        'inherit'       => 'يرث من الدور',
        'pick_user'     => 'اختر مستخدماً',
        'user_hint'     => 'التخصيص الفردي يتغلب على صلاحيات الدور. «يرث من الدور» = يتبع إعداد الدور. تحت كل صلاحية تجد النتيجة النهائية وسببها.',
        'role_hint'     => 'شغّل أو أوقف أي صلاحية ثم احفظ. الصفوف المظللة بالبرتقالي مختلفة عن الوضع الافتراضي. عند السماح بميزة تُفتح الصفحة التي تحتاجها تلقائياً.',
        'saved'         => '✓ تم الحفظ بنجاح',
        'was_reset'     => '↩️ تم الإرجاع للوضع الافتراضي',
        'copied'        => '📋 تم نسخ الصلاحيات',
        'error'         => '⚠️ لم يتم الحفظ — حدث خطأ في قاعدة البيانات، حاول مرة أخرى',
        'n_changed'     => 'صلاحية تغيّرت',
        'told'          => 'وصل إشعار بالتغيير إلى:',
        'role_col'      => 'الدور',
        'effective'     => 'النتيجة',
        'no_user'       => '— اختر مستخدم —',
        'user_role'     => 'الدور',
        'clear_user'    => '🗑 حذف كل تخصيصات المستخدم',
        'default_on'    => 'الافتراضي: مسموح',
        'default_off'   => 'الافتراضي: ممنوع',
        'inactive'      => 'معطّل',
        'search'        => '🔎 ابحث عن صلاحية… (مثال: تمويل، أسعار، واتساب)',
        'only_changed'  => 'المعدّلة فقط',
        'expand'        => 'فتح الكل',
        'collapse'      => 'طي الكل',
        'allow_all'     => '✓ سماح للكل',
        'deny_all'      => '✕ منع للكل',
        'inherit_all'   => '↺ يرث للكل',
        'allowed_of'    => 'مسموح',
        'needs'         => 'تحتاج',
        'needs_tail'    => '— تُفتح معها تلقائياً',
        'card_btn'      => 'زرّها على الكارت',
        'unsaved'       => 'لديك تغييرات غير محفوظة',
        'leave_warn'    => 'لديك تغييرات غير محفوظة — هل تريد المغادرة؟',
        'copy_from'     => '📋 نسخ صلاحيات من مستخدم آخر',
        'copy_btn'      => 'نسخ',
        'copy_confirm'  => 'استبدال كل تخصيصات هذا المستخدم بتخصيصات المستخدم المختار؟',
        'custom_users'  => 'مستخدمون لديهم تخصيص',
        'none_custom'   => 'لا يوجد مستخدم لديه تخصيص فردي — الكل يتبع دوره',
        'overrides'     => 'تخصيص',
        'why'           => 'السبب',
        'src_default'   => 'الافتراضي للدور',
        'src_role'      => 'إعداد الدور',
        'src_role_link' => 'مطلوبة لـ «%s» في الدور',
        'src_user'      => 'تخصيص لهذا المستخدم',
        'src_user_link' => 'مطلوبة لـ «%s» المسموحة له',
        'src_lock'      => 'مقفولة للحماية',
        'no_match'      => 'لا توجد صلاحية مطابقة للبحث',
        'matrix_hint'   => 'كل الصلاحيات أمام الأدوار الثلاثة. ● = مختلفة عن الافتراضي. اضغط اسم الدور لتعديله.',
        'perm'          => 'الصلاحية',
        'log_hint'      => 'آخر 300 تغيير على الصلاحيات — من غيّر، لمن، ومن ماذا إلى ماذا.',
        'log_when'      => 'الوقت',
        'log_by'        => 'بواسطة',
        'log_target'    => 'لمن',
        'log_change'    => 'التغيير',
        'log_empty'     => 'لا توجد تغييرات مسجلة بعد — أي حفظ من الآن سيظهر هنا',
        'act_save'      => 'حفظ',
        'act_reset'     => 'إرجاع للافتراضي',
        'act_copy'      => 'نسخ من مستخدم',
        'role_word'     => 'دور',
        'user_word'     => 'مستخدم',
        'all_reset'     => 'كل الصلاحيات رجعت للافتراضي',
        'nothing'       => 'لا تغيير',
        'admin_only'    => 'صفحات للأدمن فقط دائماً (للحماية ولا تظهر هنا): مركز الصلاحيات نفسه، وفحص النظام (diagnose).',
        'filter_log'    => '🔎 تصفية السجل…',
    ],
    'en' => [
        'title'         => 'Permission Control Center',
        'subtitle'      => 'Full control: who sees every page and every detail — per role or per user, with a log of every change',
        'users'         => 'Users',
        'car_images'    => 'Car Images',
        'dashboard'     => 'Dashboard',
        'admin'         => '👑 Admin',
        'manager'       => '🛡 Manager',
        'sales'         => '💼 Sales',
        'per_user'      => '👤 Per User',
        'matrix'        => '📋 Compare roles',
        'log'           => '🕓 Change log',
        'save'          => '💾 Save Changes',
        'reset'         => '↩️ Reset to Defaults',
        'reset_confirm' => 'Reset ALL permissions of this role to the default state?',
        'reset_user_confirm' => 'Delete all custom overrides for this user? (they will inherit their role)',
        'modified'      => 'Changed from default',
        'locked'        => '🔒 Locked',
        'allow'         => 'Allowed',
        'deny'          => 'Denied',
        'inherit'       => 'Inherit from role',
        'pick_user'     => 'Pick a user',
        'user_hint'     => 'Per-user overrides beat role settings. "Inherit from role" follows the role. Under each permission you see the final result and why.',
        'role_hint'     => 'Switch anything on or off, then save. Orange rows differ from the default. Allowing a feature switches on the page it needs.',
        'saved'         => '✓ Saved successfully',
        'was_reset'     => '↩️ Reset to defaults',
        'copied'        => '📋 Permissions copied',
        'error'         => '⚠️ Not saved — a database error happened, please try again',
        'n_changed'     => 'permission(s) changed',
        'told'          => 'Notified about the change:',
        'role_col'      => 'Role',
        'effective'     => 'Result',
        'no_user'       => '— pick a user —',
        'user_role'     => 'Role',
        'clear_user'    => '🗑 Clear all user overrides',
        'default_on'    => 'Default: allowed',
        'default_off'   => 'Default: denied',
        'inactive'      => 'inactive',
        'search'        => '🔎 Search a permission… (e.g. finance, prices, WhatsApp)',
        'only_changed'  => 'Changed only',
        'expand'        => 'Expand all',
        'collapse'      => 'Collapse all',
        'allow_all'     => '✓ Allow all',
        'deny_all'      => '✕ Deny all',
        'inherit_all'   => '↺ Inherit all',
        'allowed_of'    => 'allowed',
        'needs'         => 'Needs',
        'needs_tail'    => '— switched on with it',
        'card_btn'      => 'Its card button',
        'unsaved'       => 'You have unsaved changes',
        'leave_warn'    => 'You have unsaved changes — leave anyway?',
        'copy_from'     => '📋 Copy permissions from another user',
        'copy_btn'      => 'Copy',
        'copy_confirm'  => 'Replace all of this user\'s overrides with the chosen user\'s overrides?',
        'custom_users'  => 'Users with overrides',
        'none_custom'   => 'No user has personal overrides — everyone follows their role',
        'overrides'     => 'override(s)',
        'why'           => 'Why',
        'src_default'   => 'Role default',
        'src_role'      => 'Role setting',
        'src_role_link' => 'Needed by "%s" in the role',
        'src_user'      => 'Set for this user',
        'src_user_link' => 'Needed by "%s" allowed for them',
        'src_lock'      => 'Locked for safety',
        'no_match'      => 'No permission matches the search',
        'matrix_hint'   => 'Every permission against the three roles. ● = differs from the default. Click a role name to edit it.',
        'perm'          => 'Permission',
        'log_hint'      => 'The last 300 permission changes — who changed what, for whom, from what to what.',
        'log_when'      => 'When',
        'log_by'        => 'By',
        'log_target'    => 'For',
        'log_change'    => 'Change',
        'log_empty'     => 'No changes recorded yet — every save from now on shows here',
        'act_save'      => 'Save',
        'act_reset'     => 'Reset to default',
        'act_copy'      => 'Copied from a user',
        'role_word'     => 'role',
        'user_word'     => 'user',
        'all_reset'     => 'everything back to default',
        'nothing'       => 'no change',
        'admin_only'    => 'Always admin-only (for safety, not listed here): this permission center and the system check (diagnose).',
        'filter_log'    => '🔎 Filter the log…',
    ],
];
$L = $t[$lang];

$roleLabels = ['admin' => $L['admin'], 'manager' => $L['manager'], 'sales' => $L['sales']];
$defIdx     = ['admin' => 0, 'manager' => 1, 'sales' => 2];
$stateTxt   = ['allow' => '✓ ' . $L['allow'], 'deny' => '✕ ' . $L['deny'], 'inherit' => '↺ ' . $L['inherit']];
$roleRaw    = ['admin' => $lang === 'ar' ? 'أدمن' : 'admin', 'manager' => $lang === 'ar' ? 'مدير' : 'manager', 'sales' => $lang === 'ar' ? 'مبيعات' : 'sales'];

/** The «needs» / «card button» lines under a permission. */
$linksTxt = function (string $key) use ($requires, $pageBtns, $nameOf, $L): string {
    $h = '';
    if (!empty($requires[$key])) {
        $h .= '<div class="perm-opens">🔗 ' . $L['needs'] . ': ' . htmlspecialchars(implode(' + ', array_map($nameOf, $requires[$key]))) . ' ' . $L['needs_tail'] . '</div>';
    }
    if (isset($pageBtns[$key])) {
        $h .= '<div class="perm-opens">🔘 ' . $L['card_btn'] . ': ' . htmlspecialchars($nameOf($pageBtns[$key])) . ' ' . $L['needs_tail'] . '</div>';
    }
    return $h;
};
/** Words used by the search box: both languages + the key. */
$searchTxt = fn(string $key, array $p): string => mb_strtolower($p['ar'] . ' ' . $p['en'] . ' ' . $p['dar'] . ' ' . $p['den'] . ' ' . $key);
?>
<!DOCTYPE html>
<html lang="<?= $lang ?>" dir="<?= $dir ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= $L['title'] ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;900&family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
*, *::before, *::after { margin:0; padding:0; box-sizing:border-box; }
:root {
    --bg-card:  rgba(15,23,42,.93);
    --border:   rgba(255,255,255,.07);
    --green:    #22c55e;
    --purple:   #9333ea;
    --blue:     #2563eb;
    --red:      #ef4444;
    --amber:    #f59e0b;
    --text:     #f1f5f9;
    --muted:    #64748b;
    --muted-l:  #94a3b8;
}
html[lang="ar"] body { font-family:'Cairo',sans-serif; }
html[lang="en"] body { font-family:'Inter',sans-serif; }
body {
    background: linear-gradient(150deg,#020617 0%,#0a0f1e 55%,#05101f 100%);
    color: var(--text); min-height:100vh; padding-bottom:60px;
}
.wrap { max-width:1100px; margin:auto; padding:16px 16px; }

.header {
    background:var(--bg-card); border:1px solid var(--border); border-radius:22px;
    padding:22px 24px; margin-bottom:18px; box-shadow:0 4px 28px rgba(0,0,0,.45);
}
.header-top { display:flex; justify-content:space-between; align-items:center; gap:16px; flex-wrap:wrap; }
.page-title {
    font-size:26px; font-weight:900;
    background:linear-gradient(90deg,#c084fc,var(--purple));
    -webkit-background-clip:text; -webkit-text-fill-color:transparent; background-clip:text;
}
.page-subtitle { font-size:13px; color:var(--muted-l); margin-top:4px; max-width:560px; }
.nav-group { display:flex; gap:8px; flex-wrap:wrap; }
.nav-btn {
    text-decoration:none; padding:9px 14px; border-radius:12px;
    font-weight:700; font-size:13px; color:#fff;
    display:flex; align-items:center; gap:6px; transition:transform .2s;
}
.nav-btn:hover { transform:translateY(-2px); }
.nav-btn.dash  { background:var(--blue); }
.nav-btn.users { background:var(--green); color:#002b14; }
.nav-btn.imgs  { background:linear-gradient(90deg,#9333ea,#c084fc); }
.nav-btn.notif { background:linear-gradient(90deg,#16a34a,#0891b2); }
.nav-btn.check { background:linear-gradient(90deg,#dc2626,#9333ea); }
.nav-btn.lock  { background:linear-gradient(90deg,#7f1d1d,#b91c1c); }
.nav-btn.fin   { background:linear-gradient(90deg,#b45309,#f59e0b); color:#1c1400; }
.lang-row { display:flex; gap:8px; margin-top:14px; }
.lang-btn {
    text-decoration:none; padding:7px 14px; border-radius:10px;
    background:#111827; color:var(--muted-l); font-size:12px; font-weight:700;
    border:1px solid var(--border);
}
.lang-btn.active { background:var(--purple); color:#fff; border-color:transparent; }

.flash {
    border-radius:14px; padding:13px 18px; font-weight:800; font-size:14px; margin-bottom:16px;
    background:rgba(34,197,94,.1); border:1px solid rgba(34,197,94,.3); color:#4ade80;
    display:flex; gap:10px; align-items:center; flex-wrap:wrap;
}
.flash.err { background:rgba(239,68,68,.1); border-color:rgba(239,68,68,.35); color:#fca5a5; }
.flash small { font-weight:700; color:var(--muted-l); }
.flash small.told { color:#7dd3fc; }

/* Tabs */
.tabs { display:flex; gap:8px; margin-bottom:16px; flex-wrap:wrap; }
.tab {
    text-decoration:none; padding:11px 16px; border-radius:14px; font-weight:800; font-size:14px;
    background:var(--bg-card); border:1px solid var(--border); color:var(--muted-l);
    display:flex; align-items:center; gap:8px; transition:border-color .2s, color .2s;
}
.tab:hover { color:var(--text); border-color:rgba(147,51,234,.4); }
.tab.active { background:linear-gradient(90deg,rgba(147,51,234,.25),rgba(37,99,235,.18)); color:#fff; border-color:rgba(147,51,234,.55); }
.tab .ov-badge {
    background:var(--amber); color:#1c1400; font-size:11px; font-weight:900;
    min-width:20px; height:20px; border-radius:10px; padding:0 6px;
    display:inline-flex; align-items:center; justify-content:center;
}

.hint {
    background:rgba(37,99,235,.08); border:1px solid rgba(37,99,235,.25);
    border-radius:14px; padding:12px 16px; font-size:13px; color:var(--muted-l); margin-bottom:14px; line-height:1.7;
}
.hint.small { font-size:12px; background:rgba(100,116,139,.08); border-color:rgba(100,116,139,.25); }

/* Toolbar */
.toolbar { display:flex; gap:10px; align-items:center; flex-wrap:wrap; margin-bottom:14px;
    background:var(--bg-card); border:1px solid var(--border); border-radius:16px; padding:10px 12px; position:sticky; top:8px; z-index:40; backdrop-filter:blur(12px); }
.toolbar input[type=search] { flex:1; min-width:200px; height:42px; border-radius:12px; padding:0 14px; background:#0d1526; color:var(--text);
    border:1px solid rgba(255,255,255,.1); font-family:inherit; font-size:14px; outline:none; }
.toolbar input[type=search]:focus { border-color:rgba(147,51,234,.6); }
.tb-btn { height:42px; padding:0 14px; border-radius:12px; border:1px solid rgba(255,255,255,.1); background:#111827; color:var(--muted-l);
    font-family:inherit; font-weight:800; font-size:13px; cursor:pointer; display:inline-flex; align-items:center; gap:6px; }
.tb-btn.on { background:rgba(245,158,11,.15); color:#fbbf24; border-color:rgba(245,158,11,.45); }
.no-match { display:none; text-align:center; padding:30px; color:var(--muted-l); font-weight:700; }

/* Groups */
.group {
    background:var(--bg-card); border:1px solid var(--border); border-radius:20px;
    margin-bottom:14px; overflow:hidden; box-shadow:0 4px 28px rgba(0,0,0,.35);
}
.group-head {
    display:flex; align-items:center; gap:10px; padding:13px 16px; flex-wrap:wrap;
    background:rgba(255,255,255,.03); border-bottom:1px solid var(--border);
    font-weight:900; font-size:15px; cursor:pointer; user-select:none;
}
.group-head .g-icon { font-size:19px; }
.group-head .g-count { font-size:11px; font-weight:800; padding:3px 10px; border-radius:20px; background:rgba(34,197,94,.1); color:#4ade80; border:1px solid rgba(34,197,94,.25); }
.group-head .g-chev { margin-inline-start:auto; transition:transform .2s; color:var(--muted-l); }
.group.closed .g-chev { transform:rotate(-90deg); }
[dir=rtl] .group.closed .g-chev { transform:rotate(90deg); }
.group.closed .g-body { display:none; }
.g-acts { display:flex; gap:6px; }
.g-act { font-family:inherit; font-size:11.5px; font-weight:800; padding:5px 10px; border-radius:9px; cursor:pointer; border:1px solid rgba(255,255,255,.1); background:#0d1526; color:var(--muted-l); }
.g-act.a:hover { color:#4ade80; border-color:rgba(34,197,94,.5); }
.g-act.d:hover { color:#fca5a5; border-color:rgba(239,68,68,.5); }
.g-act.i:hover { color:#c4b5fd; border-color:rgba(147,51,234,.5); }
.perm-row {
    display:flex; align-items:center; justify-content:space-between; gap:14px;
    padding:13px 18px; border-bottom:1px solid rgba(255,255,255,.04);
}
.perm-row:last-child { border-bottom:none; }
.perm-row.is-modified { background:rgba(245,158,11,.05); border-inline-start:3px solid var(--amber); }
.perm-info { flex:1; min-width:0; }
.perm-name { font-weight:800; font-size:14px; display:flex; align-items:center; gap:8px; flex-wrap:wrap; }
.perm-desc { font-size:12px; color:var(--muted); margin-top:2px; line-height:1.6; }
.perm-key { font-family:ui-monospace,Consolas,monospace; font-size:10.5px; color:#475569; direction:ltr; unicode-bidi:isolate; }
.badge {
    font-size:10px; font-weight:800; padding:2px 9px; border-radius:20px; white-space:nowrap;
}
.badge-default-on  { background:rgba(34,197,94,.1);  color:#4ade80; border:1px solid rgba(34,197,94,.25); }
.badge-default-off { background:rgba(100,116,139,.15); color:var(--muted-l); border:1px solid rgba(100,116,139,.3); }
.badge-modified    { background:rgba(245,158,11,.14); color:#fbbf24; border:1px solid rgba(245,158,11,.35); }
.badge-locked      { background:rgba(239,68,68,.1);  color:#fca5a5; border:1px solid rgba(239,68,68,.25); }

/* Toggle switch */
.switch { position:relative; width:52px; height:28px; flex-shrink:0; }
.switch input { opacity:0; width:0; height:0; }
.slider {
    position:absolute; inset:0; border-radius:28px; cursor:pointer;
    background:#1e293b; border:1px solid rgba(255,255,255,.1); transition:background .2s;
}
.slider::before {
    content:''; position:absolute; width:20px; height:20px; border-radius:50%;
    background:#64748b; top:3px; inset-inline-start:4px; transition:transform .2s, background .2s;
}
.switch input:checked + .slider { background:rgba(34,197,94,.35); border-color:rgba(34,197,94,.5); }
.switch input:checked + .slider::before { transform:translateX(24px); background:var(--green); }
[dir="rtl"] .switch input:checked + .slider::before { transform:translateX(-24px); }
.switch input:disabled + .slider { opacity:.55; cursor:not-allowed; }

/* Tri-state select (per-user tab) */
.tri-select {
    height:40px; border-radius:12px; padding:0 12px; font-family:inherit; font-weight:700; font-size:13px;
    background:#0d1526; color:var(--text); border:1px solid rgba(255,255,255,.1); outline:none;
    -webkit-appearance:none; appearance:none; cursor:pointer; min-width:150px;
}
.tri-select.v-allow  { border-color:rgba(34,197,94,.55); color:#4ade80; }
.tri-select.v-deny   { border-color:rgba(239,68,68,.55); color:#fca5a5; }
.eff-pill { font-size:11px; font-weight:800; padding:3px 10px; border-radius:20px; white-space:nowrap; }
.eff-on  { background:rgba(34,197,94,.12); color:#4ade80; border:1px solid rgba(34,197,94,.3); }
.eff-off { background:rgba(239,68,68,.1);  color:#fca5a5; border:1px solid rgba(239,68,68,.28); }
.eff-why { font-size:11px; color:var(--muted-l); margin-top:4px; }
.eff-why b { color:#c4b5fd; }
.perm-controls { display:flex; align-items:center; gap:12px; flex-shrink:0; }
.perm-opens { margin-top: 4px; font-size: 11.5px; font-weight: 700; color: #a5b4fc; }
.perm-row.flash-on { animation: permFlash 1.2s ease; }
@keyframes permFlash { 0%,100% { background: transparent; } 30% { background: rgba(34,197,94,.18); } }

/* Action bar */
.action-bar {
    position:sticky; bottom:14px; display:flex; gap:10px; justify-content:flex-end; align-items:center;
    background:rgba(15,23,42,.97); border:1px solid rgba(147,51,234,.35); border-radius:18px;
    padding:12px 16px; box-shadow:0 12px 40px rgba(0,0,0,.55); backdrop-filter:blur(14px);
    z-index:50; flex-wrap:wrap; transition:border-color .2s, box-shadow .2s;
}
.action-bar.dirty { border-color:rgba(245,158,11,.7); box-shadow:0 12px 40px rgba(245,158,11,.18); }
.dirty-msg { display:none; margin-inline-end:auto; color:#fbbf24; font-weight:800; font-size:13px; }
.action-bar.dirty .dirty-msg { display:inline; }
.btn-save, .btn-reset {
    border:none; cursor:pointer; font-family:inherit; font-weight:800; font-size:14px;
    padding:13px 24px; border-radius:13px; transition:transform .15s;
}
.btn-save  { background:linear-gradient(90deg,var(--purple),var(--blue)); color:#fff; }
.btn-reset { background:rgba(239,68,68,.12); color:#f87171; border:1px solid rgba(239,68,68,.3); }
.btn-save:hover, .btn-reset:hover { transform:translateY(-2px); }

/* user picker */
.user-picker {
    background:var(--bg-card); border:1px solid var(--border); border-radius:18px;
    padding:14px 16px; margin-bottom:14px; display:flex; gap:12px; align-items:center; flex-wrap:wrap;
}
.user-picker label { font-weight:800; font-size:14px; }
.user-picker select {
    height:46px; min-width:240px; flex:1; max-width:420px; border-radius:12px; padding:0 14px;
    background:#0d1526; color:var(--text); border:1px solid rgba(255,255,255,.1);
    font-family:inherit; font-size:14px; font-weight:700; outline:none;
}
.user-chip {
    display:inline-flex; align-items:center; gap:8px; font-weight:800; font-size:13px;
    background:rgba(147,51,234,.12); border:1px solid rgba(147,51,234,.35); color:#c084fc;
    padding:8px 14px; border-radius:12px;
}
.custom-list { display:flex; gap:8px; flex-wrap:wrap; margin-bottom:14px; align-items:center; }
.custom-list .cl-t { font-size:12px; font-weight:800; color:var(--muted-l); }
.custom-list a { text-decoration:none; font-size:12px; font-weight:800; color:#fbbf24; background:rgba(245,158,11,.1); border:1px solid rgba(245,158,11,.3); padding:5px 11px; border-radius:20px; }
.custom-list a.on { background:rgba(147,51,234,.25); color:#fff; border-color:rgba(147,51,234,.6); }
.copy-box { display:flex; gap:8px; flex-wrap:wrap; align-items:center; margin-bottom:14px; background:var(--bg-card); border:1px dashed rgba(147,51,234,.4); border-radius:14px; padding:10px 14px; font-size:13px; font-weight:800; }
.copy-box select { height:38px; border-radius:10px; padding:0 10px; background:#0d1526; color:var(--text); border:1px solid rgba(255,255,255,.1); font-family:inherit; font-weight:700; }
.copy-box button { height:38px; padding:0 16px; border-radius:10px; border:none; background:rgba(147,51,234,.3); color:#fff; font-family:inherit; font-weight:800; cursor:pointer; }

/* matrix */
.mx-wrap { overflow-x:auto; background:var(--bg-card); border:1px solid var(--border); border-radius:18px; }
.mx { width:100%; border-collapse:collapse; font-size:13px; }
.mx th, .mx td { padding:9px 12px; border-bottom:1px solid rgba(255,255,255,.05); text-align:start; }
.mx thead th { position:sticky; top:0; background:#0b1222; font-weight:900; z-index:2; }
.mx thead th a { color:#c4b5fd; text-decoration:none; }
.mx .mx-g td { background:rgba(147,51,234,.1); font-weight:900; color:#e9d5ff; }
.mx td.c { text-align:center; width:110px; font-weight:900; }
.mx .y { color:#4ade80; } .mx .n { color:#f87171; } .mx .lk { color:#fca5a5; }
.mx .dot { color:var(--amber); font-size:15px; }
.mx tr:hover td { background:rgba(255,255,255,.02); }

/* log */
.log-row { display:grid; grid-template-columns:150px 120px 170px 1fr; gap:10px; padding:10px 16px; border-bottom:1px solid rgba(255,255,255,.05); font-size:13px; align-items:center; }
.log-row.h { font-weight:900; color:var(--muted-l); background:rgba(255,255,255,.03); }
.log-row .lw { color:var(--muted-l); font-size:12px; }
.log-row .chg b { color:#e2e8f0; }
.st-allow { color:#4ade80; font-weight:800; } .st-deny { color:#f87171; font-weight:800; } .st-inherit { color:#c4b5fd; font-weight:800; }
.act-chip { font-size:10.5px; font-weight:800; padding:2px 8px; border-radius:10px; background:rgba(37,99,235,.15); color:#93c5fd; margin-inline-end:6px; }

@media(max-width:700px) {
    .perm-row { flex-direction:column; align-items:flex-start; gap:10px; }
    .perm-controls { width:100%; justify-content:space-between; }
    .header-top { flex-direction:column; align-items:flex-start; }
    .log-row { grid-template-columns:1fr; gap:2px; }
    .log-row.h { display:none; }
    .tab { padding:9px 12px; font-size:13px; }
}
</style>
</head>
<body>
<div class="wrap">

<div class="header">
    <div class="header-top">
        <div>
            <div class="page-title">🔐 <?= $L['title'] ?></div>
            <div class="page-subtitle"><?= $L['subtitle'] ?></div>
        </div>
        <div class="nav-group">
            <a href="dashboard.php?lang=<?= $lang ?>" class="nav-btn dash">🏠 <?= $L['dashboard'] ?></a>
            <a href="users.php?lang=<?= $lang ?>" class="nav-btn users">👥 <?= $L['users'] ?></a>
            <?php if (can('page.finance')): ?>
            <a href="finance.php?lang=<?= $lang ?>" class="nav-btn fin">💳 <?= $lang === 'ar' ? 'التمويلات' : 'Financing' ?></a>
            <?php endif; ?>
            <?php if (can('page.car_images')): ?>
            <a href="car_images.php?lang=<?= $lang ?>" class="nav-btn imgs">🖼️ <?= $L['car_images'] ?></a>
            <?php endif; ?>
            <?php if (can('page.notifications_admin')): ?>
            <a href="notifications_admin.php?lang=<?= $lang ?>" class="nav-btn notif">🔔 <?= $lang === 'ar' ? 'الإشعارات' : 'Notifications' ?></a>
            <?php endif; ?>
            <?php if (can('page.lockdown')): ?>
            <a href="lockdown.php?lang=<?= $lang ?>" class="nav-btn lock">🔒 <?= $lang === 'ar' ? 'إيقاف النظام' : 'Stop the system' ?></a>
            <?php endif; ?>
            <?php if (can('page.stock_check')): ?>
            <a href="stock_check.php?lang=<?= $lang ?>" class="nav-btn check">📋 <?= $lang === 'ar' ? 'الجرد المفاجئ' : 'Stock check' ?></a>
            <?php endif; ?>
        </div>
    </div>
    <div class="lang-row">
        <a href="?lang=ar&tab=<?= $tab ?><?= $selUserId ? '&user_id='.$selUserId : '' ?>" class="lang-btn <?= $lang==='ar'?'active':'' ?>">🇪🇬 العربية</a>
        <a href="?lang=en&tab=<?= $tab ?><?= $selUserId ? '&user_id='.$selUserId : '' ?>" class="lang-btn <?= $lang==='en'?'active':'' ?>">🇺🇸 English</a>
    </div>
</div>

<?php if (in_array($flash, ['saved', 'reset', 'copied'], true)): ?>
    <div class="flash"><?= $flash === 'saved' ? $L['saved'] : ($flash === 'reset' ? $L['was_reset'] : $L['copied']) ?>
        <?php if ($nChg >= 0): ?><small>· <?= $nChg ?> <?= $L['n_changed'] ?></small><?php endif; ?>
        <?php if ($told): ?><small class="told">📣 <?= $L['told'] ?> <?= htmlspecialchars(implode($lang === 'ar' ? '، ' : ', ', $told)) ?></small><?php endif; ?></div>
<?php elseif ($flash === 'error'): ?>
    <div class="flash err"><?= $L['error'] ?></div>
<?php endif; ?>

<!-- Tabs -->
<div class="tabs">
    <?php foreach ($roles as $r): ?>
        <a href="?lang=<?= $lang ?>&tab=<?= $r ?>" class="tab <?= $tab === $r ? 'active' : '' ?>">
            <?= $roleLabels[$r] ?>
            <?php if ($ovCount[$r] > 0): ?><span class="ov-badge" title="<?= $L['modified'] ?>"><?= $ovCount[$r] ?></span><?php endif; ?>
        </a>
    <?php endforeach; ?>
    <a href="?lang=<?= $lang ?>&tab=user<?= $selUserId ? '&user_id='.$selUserId : '' ?>" class="tab <?= $tab === 'user' ? 'active' : '' ?>">
        <?= $L['per_user'] ?><?php if ($ovPerUser): ?><span class="ov-badge"><?= count($ovPerUser) ?></span><?php endif; ?>
    </a>
    <a href="?lang=<?= $lang ?>&tab=matrix" class="tab <?= $tab === 'matrix' ? 'active' : '' ?>"><?= $L['matrix'] ?></a>
    <a href="?lang=<?= $lang ?>&tab=log" class="tab <?= $tab === 'log' ? 'active' : '' ?>"><?= $L['log'] ?></a>
</div>

<?php if (in_array($tab, $roles, true)): $role = $tab; ?>
<!-- ═══════════ ROLE TAB ═══════════ -->
<div class="hint">💡 <?= $L['role_hint'] ?></div>

<div class="toolbar">
    <input type="search" id="permSearch" placeholder="<?= htmlspecialchars($L['search']) ?>" autocomplete="off">
    <button type="button" class="tb-btn" id="onlyChanged">⚡ <?= $L['only_changed'] ?></button>
    <button type="button" class="tb-btn" data-fold="open">⊞ <?= $L['expand'] ?></button>
    <button type="button" class="tb-btn" data-fold="close">⊟ <?= $L['collapse'] ?></button>
</div>

<form method="POST" id="permForm" data-mode="role">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
    <input type="hidden" name="action" value="save_role">
    <input type="hidden" name="role" value="<?= $role ?>">

    <?php foreach ($catalog as $gKey => $group):
        $gOn = 0; foreach ($group['perms'] as $k => $p) if (!empty($roleEffective[$role][$k])) $gOn++;
    ?>
    <div class="group" data-group="<?= htmlspecialchars($gKey) ?>">
        <div class="group-head" onclick="if (!event.target.closest('.g-acts')) this.parentNode.classList.toggle('closed')">
            <span class="g-icon"><?= $group['icon'] ?></span> <?= $group[$lang] ?>
            <span class="g-count"><span class="gc-n"><?= $gOn ?></span>/<?= count($group['perms']) ?> <?= $L['allowed_of'] ?></span>
            <span class="g-acts">
                <button type="button" class="g-act a" data-all="1"><?= $L['allow_all'] ?></button>
                <button type="button" class="g-act d" data-all="0"><?= $L['deny_all'] ?></button>
            </span>
            <span class="g-chev">▾</span>
        </div>
        <div class="g-body">
        <?php foreach ($group['perms'] as $key => $p):
            $def      = (bool)$p['d'][$defIdx[$role]];
            $eff      = !empty($roleEffective[$role][$key]);
            $locked   = perm_key_locked($key, $role);
            $modified = !$locked && $eff !== $def;
        ?>
        <div class="perm-row <?= $modified ? 'is-modified' : '' ?>" data-key="<?= htmlspecialchars($key) ?>" data-def="<?= $def ? 1 : 0 ?>" data-s="<?= htmlspecialchars($searchTxt($key, $p)) ?>">
            <div class="perm-info">
                <div class="perm-name">
                    <?= htmlspecialchars($lang === 'ar' ? $p['ar'] : $p['en']) ?>
                    <span class="badge <?= $def ? 'badge-default-on' : 'badge-default-off' ?>">
                        <?= $def ? $L['default_on'] : $L['default_off'] ?>
                    </span>
                    <span class="badge badge-modified mod-badge" <?= $modified ? '' : 'hidden' ?>>⚡ <?= $L['modified'] ?></span>
                    <?php if ($locked): ?><span class="badge badge-locked"><?= $L['locked'] ?></span><?php endif; ?>
                </div>
                <div class="perm-desc"><?= htmlspecialchars($lang === 'ar' ? $p['dar'] : $p['den']) ?> <span class="perm-key"><?= htmlspecialchars($key) ?></span></div>
                <?= $linksTxt($key) ?>
            </div>
            <div class="perm-controls">
                <label class="switch">
                    <?php if ($locked): ?>
                        <input type="checkbox" checked disabled>
                        <input type="hidden" name="perm[<?= $key ?>]" value="1">
                    <?php else: ?>
                        <input type="checkbox" name="perm[<?= $key ?>]" value="1" <?= $eff ? 'checked' : '' ?>>
                    <?php endif; ?>
                    <span class="slider"></span>
                </label>
            </div>
        </div>
        <?php endforeach; ?>
        </div>
    </div>
    <?php endforeach; ?>
    <div class="no-match" id="noMatch">🔍 <?= $L['no_match'] ?></div>

    <div class="hint small">🛡️ <?= $L['admin_only'] ?></div>

    <div class="action-bar" id="actionBar">
        <span class="dirty-msg">● <?= $L['unsaved'] ?></span>
        <button type="submit" class="btn-save"><?= $L['save'] ?></button>
        <button type="submit" class="btn-reset"
                onclick="return confirm(<?= htmlspecialchars(json_encode($L['reset_confirm'], JSON_UNESCAPED_UNICODE), ENT_QUOTES) ?>) && setAction(this.form,'reset_role');">
            <?= $L['reset'] ?>
        </button>
    </div>
</form>

<?php elseif ($tab === 'user'): ?>
<!-- ═══════════ PER-USER TAB ═══════════ -->
<div class="hint">💡 <?= $L['user_hint'] ?></div>

<form method="GET" class="user-picker">
    <input type="hidden" name="lang" value="<?= $lang ?>">
    <input type="hidden" name="tab" value="user">
    <label>👤 <?= $L['pick_user'] ?></label>
    <select name="user_id" onchange="this.form.submit()">
        <option value="0"><?= $L['no_user'] ?></option>
        <?php foreach ($allUsers as $u): $n = $ovPerUser[(int)$u['id']] ?? 0; ?>
            <option value="<?= (int)$u['id'] ?>" <?= (int)$u['id'] === $selUserId ? 'selected' : '' ?>>
                <?= htmlspecialchars($u['username']) ?> — <?= htmlspecialchars($roleRaw[$u['role']] ?? $u['role']) ?><?= $u['active'] ? '' : ' ('.$L['inactive'].')' ?><?= $n ? ' · ⚡' . $n : '' ?>
            </option>
        <?php endforeach; ?>
    </select>
    <?php if ($selUser): ?>
        <span class="user-chip">
            <?= htmlspecialchars($selUser['username']) ?> · <?= $L['user_role'] ?>: <?= htmlspecialchars($roleRaw[$selUser['role']] ?? $selUser['role']) ?>
        </span>
    <?php endif; ?>
</form>

<div class="custom-list">
    <span class="cl-t">⚡ <?= $L['custom_users'] ?>:</span>
    <?php if (!$ovPerUser): ?><span class="cl-t" style="font-weight:600"><?= $L['none_custom'] ?></span><?php endif; ?>
    <?php foreach ($allUsers as $u): if (empty($ovPerUser[(int)$u['id']])) continue; ?>
        <a href="?lang=<?= $lang ?>&tab=user&user_id=<?= (int)$u['id'] ?>" class="<?= (int)$u['id'] === $selUserId ? 'on' : '' ?>"><?= htmlspecialchars($u['username']) ?> · <?= $ovPerUser[(int)$u['id']] ?></a>
    <?php endforeach; ?>
</div>

<?php if ($selUser): ?>
<form method="POST" class="copy-box" onsubmit="return confirm(<?= htmlspecialchars(json_encode($L['copy_confirm'], JSON_UNESCAPED_UNICODE), ENT_QUOTES) ?>)">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
    <input type="hidden" name="action" value="copy_user">
    <input type="hidden" name="user_id" value="<?= $selUserId ?>">
    <span><?= $L['copy_from'] ?></span>
    <select name="from_user" required>
        <option value=""><?= $L['no_user'] ?></option>
        <?php foreach ($allUsers as $u): if ((int)$u['id'] === $selUserId) continue; ?>
        <option value="<?= (int)$u['id'] ?>"><?= htmlspecialchars($u['username']) ?> (<?= htmlspecialchars($roleRaw[$u['role']] ?? $u['role']) ?>)<?= !empty($ovPerUser[(int)$u['id']]) ? ' · ⚡' . $ovPerUser[(int)$u['id']] : '' ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit"><?= $L['copy_btn'] ?></button>
</form>

<div class="toolbar">
    <input type="search" id="permSearch" placeholder="<?= htmlspecialchars($L['search']) ?>" autocomplete="off">
    <button type="button" class="tb-btn" id="onlyChanged">⚡ <?= $L['only_changed'] ?></button>
    <button type="button" class="tb-btn" data-fold="open">⊞ <?= $L['expand'] ?></button>
    <button type="button" class="tb-btn" data-fold="close">⊟ <?= $L['collapse'] ?></button>
</div>

<form method="POST" id="permForm" data-mode="user">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
    <input type="hidden" name="action" value="save_user">
    <input type="hidden" name="user_id" value="<?= $selUserId ?>">

    <?php foreach ($catalog as $gKey => $group):
        $gOn = 0; foreach ($group['perms'] as $k => $p) if (!empty($selExplain['eff'][$k])) $gOn++;
    ?>
    <div class="group" data-group="<?= htmlspecialchars($gKey) ?>">
        <div class="group-head" onclick="if (!event.target.closest('.g-acts')) this.parentNode.classList.toggle('closed')">
            <span class="g-icon"><?= $group['icon'] ?></span> <?= $group[$lang] ?>
            <span class="g-count"><?= $gOn ?>/<?= count($group['perms']) ?> <?= $L['allowed_of'] ?></span>
            <span class="g-acts">
                <button type="button" class="g-act a" data-all="allow"><?= $L['allow_all'] ?></button>
                <button type="button" class="g-act d" data-all="deny"><?= $L['deny_all'] ?></button>
                <button type="button" class="g-act i" data-all="inherit"><?= $L['inherit_all'] ?></button>
            </span>
            <span class="g-chev">▾</span>
        </div>
        <div class="g-body">
        <?php foreach ($group['perms'] as $key => $p):
            $locked  = perm_key_locked($key, $selUser['role']);
            $roleVal = !empty($selUserRoleEff[$key]);
            $ov      = array_key_exists($key, $selUserOverrides) ? ($selUserOverrides[$key] ? 'allow' : 'deny') : 'inherit';
            $final   = !empty($selExplain['eff'][$key]);
            $src     = $selExplain['src'][$key] ?? 'default';
            $via     = $selExplain['via'][$key] ?? '';
            $why     = $L['src_' . $src] ?? $src;
            if ($via !== '') $why = sprintf($why, htmlspecialchars($nameOf($via)));
        ?>
        <div class="perm-row <?= $ov !== 'inherit' ? 'is-modified' : '' ?>" data-key="<?= htmlspecialchars($key) ?>" data-role="<?= $roleVal ? 1 : 0 ?>" data-s="<?= htmlspecialchars($searchTxt($key, $p)) ?>">
            <div class="perm-info">
                <div class="perm-name">
                    <?= htmlspecialchars($lang === 'ar' ? $p['ar'] : $p['en']) ?>
                    <span class="badge <?= $roleVal ? 'badge-default-on' : 'badge-default-off' ?>">
                        <?= $L['role_col'] ?>: <?= $roleVal ? $L['allow'] : $L['deny'] ?>
                    </span>
                    <span class="badge badge-modified mod-badge" <?= $ov !== 'inherit' ? '' : 'hidden' ?>>⚡ <?= $lang === 'ar' ? 'مخصص' : 'Custom' ?></span>
                    <?php if ($locked): ?><span class="badge badge-locked"><?= $L['locked'] ?></span><?php endif; ?>
                </div>
                <div class="perm-desc"><?= htmlspecialchars($lang === 'ar' ? $p['dar'] : $p['den']) ?> <span class="perm-key"><?= htmlspecialchars($key) ?></span></div>
                <?= $linksTxt($key) ?>
                <div class="eff-why">🧭 <?= $L['why'] ?>: <b><?= $why ?></b></div>
            </div>
            <div class="perm-controls">
                <span class="eff-pill <?= $final ? 'eff-on' : 'eff-off' ?>">
                    <?= $L['effective'] ?>: <?= $final ? '✓ '.$L['allow'] : '✕ '.$L['deny'] ?>
                </span>
                <?php if ($locked): ?>
                    <select class="tri-select" disabled><option><?= $L['allow'] ?> 🔒</option></select>
                <?php else: ?>
                    <select class="tri-select <?= $ov === 'allow' ? 'v-allow' : ($ov === 'deny' ? 'v-deny' : '') ?>"
                            name="perm[<?= $key ?>]" onchange="triColor(this)">
                        <option value="inherit" <?= $ov === 'inherit' ? 'selected' : '' ?>>↺ <?= $L['inherit'] ?> (<?= $roleVal ? $L['allow'] : $L['deny'] ?>)</option>
                        <option value="allow"   <?= $ov === 'allow'   ? 'selected' : '' ?>>✓ <?= $L['allow'] ?></option>
                        <option value="deny"    <?= $ov === 'deny'    ? 'selected' : '' ?>>✕ <?= $L['deny'] ?></option>
                    </select>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
        </div>
    </div>
    <?php endforeach; ?>
    <div class="no-match" id="noMatch">🔍 <?= $L['no_match'] ?></div>

    <div class="action-bar" id="actionBar">
        <span class="dirty-msg">● <?= $L['unsaved'] ?></span>
        <button type="submit" class="btn-save"><?= $L['save'] ?></button>
        <button type="submit" class="btn-reset"
                onclick="return confirm(<?= htmlspecialchars(json_encode($L['reset_user_confirm'], JSON_UNESCAPED_UNICODE), ENT_QUOTES) ?>) && setAction(this.form,'reset_user');">
            <?= $L['clear_user'] ?>
        </button>
    </div>
</form>
<?php endif; ?>

<?php elseif ($tab === 'matrix'): ?>
<!-- ═══════════ MATRIX TAB ═══════════ -->
<div class="hint">💡 <?= $L['matrix_hint'] ?></div>
<div class="toolbar">
    <input type="search" id="mxSearch" placeholder="<?= htmlspecialchars($L['search']) ?>" autocomplete="off">
</div>
<div class="mx-wrap">
<table class="mx" id="mxTable">
    <thead><tr>
        <th><?= $L['perm'] ?></th>
        <?php foreach ($roles as $r): ?><th class="c"><a href="?lang=<?= $lang ?>&tab=<?= $r ?>"><?= $roleLabels[$r] ?></a></th><?php endforeach; ?>
    </tr></thead>
    <tbody>
    <?php foreach ($catalog as $group): ?>
        <tr class="mx-g"><td colspan="4"><?= $group['icon'] ?> <?= $group[$lang] ?></td></tr>
        <?php foreach ($group['perms'] as $key => $p): ?>
        <tr data-s="<?= htmlspecialchars($searchTxt($key, $p)) ?>">
            <td><?= htmlspecialchars($lang === 'ar' ? $p['ar'] : $p['en']) ?></td>
            <?php foreach ($roles as $r):
                $v = !empty($roleEffective[$r][$key]); $lk = perm_key_locked($key, $r); $chgd = !$lk && $v !== $defaults[$r][$key]; ?>
            <td class="c"><?php if ($lk): ?><span class="lk">🔒</span><?php else: ?><span class="<?= $v ? 'y' : 'n' ?>"><?= $v ? '✓' : '✕' ?></span><?php endif; ?><?= $chgd ? ' <span class="dot" title="' . htmlspecialchars($L['modified']) . '">●</span>' : '' ?></td>
            <?php endforeach; ?>
        </tr>
        <?php endforeach; ?>
    <?php endforeach; ?>
    </tbody>
</table>
</div>

<?php else: ?>
<!-- ═══════════ CHANGE LOG TAB ═══════════ -->
<div class="hint">💡 <?= $L['log_hint'] ?></div>
<div class="toolbar">
    <input type="search" id="logSearch" placeholder="<?= htmlspecialchars($L['filter_log']) ?>" autocomplete="off">
</div>
<div class="group">
    <div class="log-row h"><span><?= $L['log_when'] ?></span><span><?= $L['log_by'] ?></span><span><?= $L['log_target'] ?></span><span><?= $L['log_change'] ?></span></div>
    <?php if (!$auditRows): ?>
        <div class="no-match" style="display:block"><?= $L['log_empty'] ?></div>
    <?php endif; ?>
    <?php foreach ($auditRows as $a):
        $tgt = $a['target_type'] === 'role' ? '🛡 ' . $L['role_word'] . ': ' . ($roleRaw[$a['target']] ?? $a['target']) : '👤 ' . $a['target_name'];
        $act = ['save' => $L['act_save'], 'reset' => $L['act_reset'], 'copy' => $L['act_copy']][$a['action']] ?? $a['action'];
        $sp  = fn($v) => $v === null ? '' : '<span class="st-' . htmlspecialchars($v) . '">' . ($stateTxt[$v] ?? htmlspecialchars($v)) . '</span>';
    ?>
    <div class="log-row" data-s="<?= htmlspecialchars(mb_strtolower($a['by_user'] . ' ' . $a['target_name'] . ' ' . $a['target'] . ' ' . $a['perm_key'] . ' ' . $nameOf((string)$a['perm_key']))) ?>">
        <span class="lw"><?= htmlspecialchars((string)$a['at']) ?></span>
        <span>👤 <?= htmlspecialchars($a['by_user']) ?></span>
        <span><?= htmlspecialchars($tgt) ?></span>
        <span class="chg"><span class="act-chip"><?= htmlspecialchars($act) ?></span>
            <?php if ($a['perm_key'] === ''): ?><?= $a['action'] === 'reset' ? $L['all_reset'] : $L['nothing'] ?>
            <?php else: ?><b><?= htmlspecialchars($nameOf((string)$a['perm_key'])) ?></b>: <?= $sp($a['old_value']) ?> → <?= $sp($a['new_value']) ?><?php endif; ?>
        </span>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

</div><!-- /.wrap -->
<script>
function setAction(form, val) {
    form.querySelector('input[name="action"]').value = val;
    form.dataset.noWarn = '1';
    return true;
}
function triColor(sel) {
    sel.classList.remove('v-allow', 'v-deny');
    if (sel.value === 'allow') sel.classList.add('v-allow');
    if (sel.value === 'deny')  sel.classList.add('v-deny');
}
(function () {
    /* ── search / changed-only / fold (role + user tabs) ── */
    function bindSearch(inputId, rowSel, groupSel, emptyId) {
        var inp = document.getElementById(inputId); if (!inp) return;
        var only = document.getElementById('onlyChanged');
        function run() {
            var q = inp.value.trim().toLowerCase(), oc = only && only.classList.contains('on'), any = false;
            document.querySelectorAll(rowSel).forEach(function (r) {
                var ok = (!q || (r.dataset.s || '').indexOf(q) !== -1) && (!oc || r.classList.contains('is-modified'));
                r.style.display = ok ? '' : 'none'; if (ok) any = true;
            });
            if (groupSel) document.querySelectorAll(groupSel).forEach(function (g) {
                var vis = Array.prototype.some.call(g.querySelectorAll('.perm-row'), function (r) { return r.style.display !== 'none'; });
                g.style.display = vis ? '' : 'none';
                if ((q || oc) && vis) g.classList.remove('closed');
            });
            var e = emptyId && document.getElementById(emptyId); if (e) e.style.display = any ? 'none' : 'block';
        }
        inp.addEventListener('input', run);
        if (only) only.addEventListener('click', function () { only.classList.toggle('on'); run(); });
    }
    bindSearch('permSearch', '.perm-row', '.group[data-group]', 'noMatch');
    bindSearch('logSearch', '.log-row:not(.h)', null, null);
    var mx = document.getElementById('mxSearch');
    if (mx) mx.addEventListener('input', function () {
        var q = mx.value.trim().toLowerCase();
        document.querySelectorAll('#mxTable tbody tr[data-s]').forEach(function (r) { r.style.display = !q || r.dataset.s.indexOf(q) !== -1 ? '' : 'none'; });
        document.querySelectorAll('#mxTable tbody tr.mx-g').forEach(function (g) {
            var n = g.nextElementSibling, vis = false;
            while (n && !n.classList.contains('mx-g')) { if (n.style.display !== 'none') vis = true; n = n.nextElementSibling; }
            g.style.display = vis ? '' : 'none';
        });
    });
    document.querySelectorAll('[data-fold]').forEach(function (b) {
        b.addEventListener('click', function () {
            var close = b.dataset.fold === 'close';
            document.querySelectorAll('.group[data-group]').forEach(function (g) { g.classList.toggle('closed', close); });
        });
    });

    var form = document.getElementById('permForm'); if (!form) return;
    var mode = form.dataset.mode;

    /* ── links: allowing a permission switches on what it needs (and a page its card button) ── */
    var REQ = <?= json_encode($requires) ?>;
    var PB  = <?= json_encode($pageBtns) ?>;
    Object.keys(PB).forEach(function (pg) { (REQ[pg] = (REQ[pg] || []).slice()).push(PB[pg]); });
    // the other way: what depends on a key — switching a page off switches its tools off (role tab).
    // A card button and its page go together both ways, exactly like the save on the server.
    var DEP = {};
    Object.keys(REQ).forEach(function (k) { REQ[k].forEach(function (n) { (DEP[n] = DEP[n] || []).push(k); }); });
    function el(k) { return form.querySelector('[name="perm[' + k + ']"]'); }
    function flash(e) { var r = e.closest('.perm-row'); if (r) { r.classList.remove('flash-on'); void r.offsetWidth; r.classList.add('flash-on'); } }
    function rowState(e) {
        var r = e.closest('.perm-row'); if (!r) return;
        var mod = mode === 'role' ? (e.checked ? '1' : '0') !== r.dataset.def : e.value !== 'inherit';
        r.classList.toggle('is-modified', mod);
        var b = r.querySelector('.mod-badge'); if (b) b.hidden = !mod;
    }
    function counts() {
        if (mode !== 'role') return;
        form.querySelectorAll('.group[data-group]').forEach(function (g) {
            var n = 0; g.querySelectorAll('.switch input[type=checkbox]').forEach(function (c) { if (c.checked) n++; });
            var s = g.querySelector('.gc-n'); if (s) s.textContent = n;
        });
    }
    function turnOn(k, seen) {
        (REQ[k] || []).forEach(function (n) {
            if (seen[n]) return; seen[n] = 1;
            var t = el(n); if (!t || t.disabled || t.type === 'hidden') return;
            if (mode === 'role' && !t.checked) { t.checked = true; rowState(t); flash(t); }
            if (mode === 'user' && t.value === 'inherit' && t.closest('.perm-row').dataset.role !== '1') { t.value = 'allow'; triColor(t); rowState(t); flash(t); }
            turnOn(n, seen);
        });
    }
    function turnOff(k, seen) {
        (DEP[k] || []).forEach(function (d) {
            if (seen[d]) return; seen[d] = 1;
            var t = el(d); if (!t || t.disabled || t.type === 'hidden' || !t.checked) return;
            t.checked = false; rowState(t); flash(t); turnOff(d, seen);
        });
    }
    form.addEventListener('change', function (ev) {
        var e = ev.target, m = /^perm\[(.+)\]$/.exec(e.name || ''); if (!m) return;
        var k = m[1];
        if (mode === 'role') { if (e.checked) turnOn(k, {}); else turnOff(k, {}); }
        else if (e.value === 'allow') turnOn(k, {});
        rowState(e); counts(); dirty();
    });
    form.querySelectorAll('.g-act').forEach(function (b) {
        b.addEventListener('click', function (ev) {
            ev.stopPropagation();
            var g = b.closest('.group'), v = b.dataset.all;
            g.querySelectorAll('.perm-row').forEach(function (r) {
                if (r.style.display === 'none') return;   // respects the search
                var e = r.querySelector('[name^="perm["]'); if (!e || e.disabled || e.type === 'hidden') return;
                if (mode === 'role') { var on = v === '1'; if (e.checked !== on) { e.checked = on; e.dispatchEvent(new Event('change', { bubbles: true })); } }
                else if (e.value !== v) { e.value = v; triColor(e); e.dispatchEvent(new Event('change', { bubbles: true })); }
            });
        });
    });

    /* ── unsaved changes ── */
    var start = new FormData(form), bar = document.getElementById('actionBar');
    function snapshot(fd) { var o = []; fd.forEach(function (v, k) { o.push(k + '=' + v); }); return o.sort().join('&'); }
    var startS = snapshot(start);
    function isDirty() { return snapshot(new FormData(form)) !== startS; }
    function dirty() { if (bar) bar.classList.toggle('dirty', isDirty()); }
    form.addEventListener('submit', function () { form.dataset.noWarn = '1'; });
    window.addEventListener('beforeunload', function (e) {
        if (form.dataset.noWarn === '1' || !isDirty()) return;
        e.preventDefault(); e.returnValue = <?= json_encode($L['leave_warn'], JSON_UNESCAPED_UNICODE) ?>; return e.returnValue;
    });
})();
</script>
</body>
</html>
