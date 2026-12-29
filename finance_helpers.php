<?php
/*
 * finance_helpers.php — shared pieces for «التمويلات» (car financing + dealership commission).
 *
 * One financing deal =
 *   customer name + a car (found by chassis, sold or not) + a bank + the loan amount (EGP)
 *   + a commission rate (0.00 % … 10.00 %, 0.05 steps: 0.05, 0.10, … 0.25, 0.50, 0.75 …) → the dealership commission
 *     (rate × loan, editable by hand) + the license date (the day the deal was saved)
 *   + two "money received" ticks: the loan from the bank, and the commission.
 * An admin closes a deal with «تم» — closed deals are listed on the Sold Vehicles page.
 *
 * Tables (auto-created on first use, same safe pattern as the rest of the app):
 *   finance_banks     — the bank list, shared with التقسيط (seeded once with the built-in 18 banks)
 *   car_finances      — one row per deal
 *   car_finance_log   — every change on a deal (who, what, old → new, when)
 */

require_once __DIR__ . '/installment_helpers.php';   // inst_banks_builtin() seeds the bank table

/** Create the tables if they don't exist yet; seed the banks once. */
function fin_ensure_tables(PDO $pdo): bool
{
    static $ok = null;
    if ($ok !== null) return $ok;
    try {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS finance_banks (
                id         INT AUTO_INCREMENT PRIMARY KEY,
                bank_key   VARCHAR(50)  NOT NULL,
                name_ar    VARCHAR(150) NOT NULL,
                name_en    VARCHAR(150) NOT NULL DEFAULT '',
                active     TINYINT(1)   NOT NULL DEFAULT 1,
                sort_order INT          NOT NULL DEFAULT 0,
                created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY uq_bank_key (bank_key)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS car_finances (
                id                INT AUTO_INCREMENT PRIMARY KEY,
                car_id            INT           NOT NULL,
                chassis           VARCHAR(100)  NOT NULL DEFAULT '',
                customer_name     VARCHAR(255)  NOT NULL,
                bank_id           INT           NOT NULL,
                loan_amount       DECIMAL(14,2) NOT NULL DEFAULT 0,
                commission_rate   DECIMAL(5,2)  NOT NULL DEFAULT 0,
                commission_amount DECIMAL(14,2) NOT NULL DEFAULT 0,
                commission_manual TINYINT(1)    NOT NULL DEFAULT 0,
                license_date      DATE          NULL,
                loan_received     TINYINT(1)    NOT NULL DEFAULT 0,
                loan_received_by  VARCHAR(255)  NULL,
                loan_received_at  DATETIME      NULL,
                comm_received     TINYINT(1)    NOT NULL DEFAULT 0,
                comm_received_by  VARCHAR(255)  NULL,
                comm_received_at  DATETIME      NULL,
                status            VARCHAR(10)   NOT NULL DEFAULT 'open',
                done_by           VARCHAR(255)  NULL,
                done_at           DATETIME      NULL,
                created_by        VARCHAR(255)  NOT NULL,
                created_at        TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
                comm_edited_by    VARCHAR(255)  NULL,
                comm_edited_at    DATETIME      NULL,
                notes             TEXT          NULL,
                INDEX idx_car (car_id),
                INDEX idx_status (status),
                INDEX idx_bank (bank_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS car_finance_log (
                id         INT AUTO_INCREMENT PRIMARY KEY,
                finance_id INT          NOT NULL,
                action     VARCHAR(40)  NOT NULL,
                old_value  VARCHAR(255) NULL,
                new_value  VARCHAR(255) NULL,
                by_user    VARCHAR(255) NOT NULL,
                at         TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_fin (finance_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
        // seed the banks once (an empty table only — never re-adds a bank the admin removed or renamed)
        if ((int)$pdo->query("SELECT COUNT(*) FROM finance_banks")->fetchColumn() === 0) {
            $ins = $pdo->prepare("INSERT INTO finance_banks (bank_key, name_ar, name_en, active, sort_order) VALUES (?, ?, ?, 1, ?)");
            $i = 0;
            foreach (inst_banks_builtin() as $key => $b) $ins->execute([$key, $b['ar'], $b['en'], ($i += 10)]);
        }
        return $ok = true;
    } catch (Throwable $e) {
        error_log('finance tables failed: ' . $e->getMessage());
        return $ok = false;
    }
}

/** Banks from the database: id => row. $activeOnly hides banks the admin switched off. */
function fin_banks(PDO $pdo, bool $activeOnly = true): array
{
    $out = [];
    try {
        $sql = "SELECT id, bank_key, name_ar, name_en, active, sort_order FROM finance_banks"
             . ($activeOnly ? " WHERE active = 1" : "") . " ORDER BY sort_order, name_ar";
        foreach ($pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC) as $r) $out[(int)$r['id']] = $r;
    } catch (Throwable $e) {
        error_log('finance banks read failed: ' . $e->getMessage());
    }
    return $out;
}

/** A bank's name in the current language. */
function fin_bank_label(array $bank, string $lang): string
{
    $n = $lang === 'en' ? trim((string)($bank['name_en'] ?? '')) : '';
    return $n !== '' ? $n : (string)($bank['name_ar'] ?? '');
}

/** The allowed commission rates as strings: "0.00", "0.05", "0.10", … "0.25" … "10.00" (built from integers — no float drift). */
function fin_rates(): array
{
    $out = [];
    for ($i = 0; $i <= 1000; $i += 5) $out[] = sprintf('%d.%02d', intdiv($i, 100), $i % 100);
    return $out;
}

/** Normalise a posted rate to the list format, or null if it is not an allowed value. */
function fin_rate_ok($v): ?string
{
    $v = strtr(trim((string)$v), ['٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9', '٫' => '.', ',' => '.']);
    if (!preg_match('/^\d{1,2}(\.\d{1,2})?$/', $v)) return null;
    $s = sprintf('%.2f', round((float)$v, 2));
    return in_array($s, fin_rates(), true) ? $s : null;
}

/** Parse a typed amount ("1,250,000", "١٢٥٠٠٠٠", "1250000.50") → float, or null if not a positive number. */
function fin_parse_amount($v): ?float
{
    $v = strtr(trim((string)$v), ['٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9', '٫' => '.', '٬' => '', ',' => '', ' ' => '']);
    if ($v === '' || !preg_match('/^\d{1,12}(\.\d{1,2})?$/', $v)) return null;
    $n = round((float)$v, 2);
    return $n > 0 ? $n : null;
}

/** Commission = loan × rate ÷ 100, rounded to piasters. */
function fin_commission(float $loan, string $rate): float
{
    // work in piasters (integers) so 1,250,000 × 2.30 % is exactly 28,750.00
    $loanP = (int)round($loan * 100);
    $rateC = (int)round(((float)$rate) * 100);           // 2.30 → 230
    return round(intdiv($loanP * $rateC + 5000, 10000) / 100, 2);
}

/** Money for display: "1,250,000 ج.م" / "EGP 1,250,000" (piasters only when there are any). */
function fin_money($n, string $lang): string
{
    $n = (float)$n;
    $dec = abs($n - floor($n)) >= 0.005 ? 2 : 0;
    $s = number_format($n, $dec);
    return $lang === 'en' ? 'EGP ' . $s : $s . ' ج.م';
}

/** Date + time for display, Arabic ص/م. */
function fin_when($dt, string $lang): string
{
    $ts = strtotime((string)$dt);
    if (!$ts) return '';
    $ampm = date('A', $ts);
    return date('Y-m-d', $ts) . ' · ' . date('h:i', $ts) . ($lang === 'ar' ? ($ampm === 'AM' ? ' ص' : ' م') : ' ' . $ampm);
}

/** Write one line to a deal's history. Never breaks the caller. */
function fin_log(PDO $pdo, int $finId, string $action, $old, $new, string $by): void
{
    try {
        $pdo->prepare("INSERT INTO car_finance_log (finance_id, action, old_value, new_value, by_user) VALUES (?, ?, ?, ?, ?)")
            ->execute([$finId, $action, $old === null ? null : mb_substr((string)$old, 0, 255), $new === null ? null : mb_substr((string)$new, 0, 255), $by]);
    } catch (Throwable $e) {
        error_log('finance log failed: ' . $e->getMessage());
    }
}

/** History labels. */
function fin_log_labels(string $lang): array
{
    return $lang === 'en' ? [
        'create' => '➕ Deal created', 'rate' => '📊 Commission rate', 'commission' => '💵 Commission amount',
        'loan' => '💰 Loan amount', 'bank' => '🏦 Bank', 'customer' => '🧑 Customer',
        'tick_loan' => '✅ Loan received', 'untick_loan' => '↩️ Loan tick removed',
        'tick_comm' => '✅ Commission received', 'untick_comm' => '↩️ Commission tick removed',
        'done' => '🏁 Marked done', 'reopen' => '🔓 Reopened', 'license' => '📜 License date', 'notes' => '📝 Notes',
    ] : [
        'create' => '➕ إنشاء التمويل', 'rate' => '📊 نسبة العمولة', 'commission' => '💵 قيمة العمولة',
        'loan' => '💰 قيمة القرض', 'bank' => '🏦 البنك', 'customer' => '🧑 العميل',
        'tick_loan' => '✅ تم استلام القرض', 'untick_loan' => '↩️ إلغاء علامة القرض',
        'tick_comm' => '✅ تم استلام العمولة', 'untick_comm' => '↩️ إلغاء علامة العمولة',
        'done' => '🏁 تم إنهاء التمويل', 'reopen' => '🔓 إعادة فتح', 'license' => '📜 تاريخ الرخصة', 'notes' => '📝 ملاحظات',
    ];
}

/**
 * Find a car by chassis — ANY status (sold, consignment, reserved …), because a financed car is
 * usually already sold. Full chassis first; otherwise the end of it (last 5+ characters).
 * Returns up to $limit rows with branch / colour names and the latest active sale, if any.
 */
function fin_find_cars(PDO $pdo, string $q, int $limit = 8): array
{
    $q = strtoupper(preg_replace('/\s+/', '', $q));
    if (strlen($q) < 3) return [];   // some chassis numbers are only 3–4 characters long
    $sel = "SELECT c.id, c.brand, c.model, c.trim_name, c.car_year, c.color, c.chassis, c.branch, c.status, c.notes,
                   c.created_by, c.created_at, b.name_ar AS branch_ar, b.name_en AS branch_en, co.color_ar
            FROM cars c
            LEFT JOIN branches b ON b.name = c.branch
            LEFT JOIN colors co  ON co.color_en = c.color";
    $limit = max(1, min(21, $limit));
    // a car whose whole chassis is exactly what was typed comes first (a short chassis like "482"),
    // then the cars whose chassis ends with it (the last digits of a long chassis)
    $st = $pdo->prepare("$sel WHERE UPPER(c.chassis) = ? ORDER BY c.id DESC LIMIT $limit");
    $st->execute([$q]);
    $rows = $st->fetchAll(PDO::FETCH_ASSOC);
    if (count($rows) < $limit) {
        $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q);
        $st = $pdo->prepare("$sel WHERE UPPER(c.chassis) LIKE ? AND UPPER(c.chassis) <> ? ORDER BY c.id DESC LIMIT " . ($limit - count($rows)));
        $st->execute([$like, $q]);
        $rows = array_merge($rows, $st->fetchAll(PDO::FETCH_ASSOC));
    }
    if (!$rows) return [];

    // latest active sale for each car
    $ids = array_map(fn($r) => (int)$r['id'], $rows);
    $sales = [];
    try {
        $in = implode(',', array_fill(0, count($ids), '?'));
        $hasStatus = (bool)$pdo->query("SHOW COLUMNS FROM sold_cars LIKE 'status'")->fetch();
        $s = $pdo->prepare("SELECT car_id, sale_type, customer_name, customer_phone, dealer_name, salesman, sold_by, sold_branch, sold_at
                            FROM sold_cars WHERE car_id IN ($in)" . ($hasStatus ? " AND COALESCE(status,'sold') = 'sold'" : "") . " ORDER BY sold_at DESC");
        $s->execute($ids);
        foreach ($s->fetchAll(PDO::FETCH_ASSOC) as $r) if (!isset($sales[(int)$r['car_id']])) $sales[(int)$r['car_id']] = $r;
    } catch (Throwable $e) {
        error_log('finance car sale lookup failed: ' . $e->getMessage());
    }
    foreach ($rows as &$r) $r['sale'] = $sales[(int)$r['id']] ?? null;
    unset($r);
    return $rows;
}

/** Status label + css class for a car status. */
function fin_car_status(string $status, string $lang): array
{
    $ar = [
        'available' => ['متاحة', 'st-av'], 'reserved' => ['محجوزة', 'st-rs'], 'sold' => ['مباعة', 'st-sold'],
        'consignment' => ['أمانة', 'st-am'], 'transit' => ['في الطريق', 'st-tr'], 'in_transit' => ['في الطريق', 'st-tr'],
    ];
    $en = [
        'available' => ['Available', 'st-av'], 'reserved' => ['Reserved', 'st-rs'], 'sold' => ['Sold', 'st-sold'],
        'consignment' => ['Consignment', 'st-am'], 'transit' => ['In transit', 'st-tr'], 'in_transit' => ['In transit', 'st-tr'],
    ];
    $m = $lang === 'en' ? $en : $ar;
    return $m[$status] ?? [$status !== '' ? $status : '—', 'st-other'];
}

/**
 * Deals with their car + bank joined in.
 * $where: SQL on alias f (car_finances), c (cars), fb (finance_banks).
 */
function fin_deals(PDO $pdo, string $where = '1=1', array $args = [], string $order = 'f.created_at DESC', int $limit = 500): array
{
    try {
        $st = $pdo->prepare("
            SELECT f.*, fb.name_ar AS bank_ar, fb.name_en AS bank_en, fb.active AS bank_active,
                   c.brand, c.model, c.trim_name, c.car_year, c.color, c.status AS car_status, c.branch,
                   c.created_by AS car_added_by, c.created_at AS car_added_at,
                   co.color_ar, b.name_ar AS branch_ar, b.name_en AS branch_en
            FROM car_finances f
            LEFT JOIN finance_banks fb ON fb.id = f.bank_id
            LEFT JOIN cars c           ON c.id = f.car_id
            LEFT JOIN colors co        ON co.color_en = c.color
            LEFT JOIN branches b       ON b.name = c.branch
            WHERE $where
            ORDER BY $order
            LIMIT " . max(1, min(2000, $limit)));
        $st->execute($args);
        return $st->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
        error_log('finance deals read failed: ' . $e->getMessage());
        return [];
    }
}
