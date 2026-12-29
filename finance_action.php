<?php
/*
 * finance_action.php — «التمويلات»: every change, as JSON (the page updates without reloading).
 *
 * POST-only, CSRF-protected, and every action checks its own permission:
 *   create          finance.create           a new deal (the server recomputes the commission)
 *   update          finance.edit_commission  rate / commission / loan / bank / customer / notes — stamps who & when
 *   tick            finance.tick             loan or commission received (on/off) — stamps who & when
 *   done / reopen   finance.done             close a deal (→ Sold page section) or open it again
 *   license         finance.license_date     change the license date
 *   delete          finance.delete           remove a deal and its history
 *   history         page.finance             the deal's change log
 *   bank_add / bank_edit / bank_toggle   finance.banks
 * Every change is written to car_finance_log.
 */
require 'auth.php';
require 'config.php';
require_once __DIR__ . '/finance_helpers.php';
require_once __DIR__ . '/finance_view.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$lang = (($_POST['lang'] ?? $_GET['lang'] ?? 'ar') === 'en') ? 'en' : 'ar';
$T    = fin_txt($lang);
$me   = (string)($_SESSION['username'] ?? '');

function fin_out(array $a, int $code = 200): void
{
    http_response_code($code);
    echo json_encode($a, JSON_UNESCAPED_UNICODE);
    exit;
}
function fin_need(string $perm, array $T): void
{
    if (!can($perm)) fin_out(['ok' => false, 'msg' => $T['err_denied']], 403);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') fin_out(['ok' => false, 'msg' => 'POST only'], 405);
if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], (string)($_POST['csrf_token'] ?? ''))) {
    fin_out(['ok' => false, 'msg' => 'Invalid CSRF token — reload the page'], 403);
}
fin_need('page.finance', $T);
if (!fin_ensure_tables($pdo)) fin_out(['ok' => false, 'msg' => $T['err']], 500);

$action = (string)($_POST['action'] ?? '');
$id     = (int)($_POST['id'] ?? 0);

/** One deal with everything the card shows. */
function fin_one(PDO $pdo, int $id): ?array
{
    $r = fin_deals($pdo, 'f.id = ?', [$id], 'f.id', 1);
    return $r[0] ?? null;
}
function fin_card_out(PDO $pdo, int $id, string $lang, array $extra = []): void
{
    $d = fin_one($pdo, $id);
    if (!$d) fin_out(['ok' => false, 'msg' => fin_txt($lang)['err']], 404);
    fin_out(array_merge(['ok' => true, 'id' => $id, 'status' => $d['status'], 'html' => fin_card_html($d, $lang, fin_perm_flags())], $extra));
}

try {
    /* ───────── CREATE ───────── */
    if ($action === 'create') {
        fin_need('finance.create', $T);
        $customer = trim(preg_replace('/\s+/u', ' ', (string)($_POST['customer_name'] ?? '')));
        $carId    = (int)($_POST['car_id'] ?? 0);
        $bankId   = (int)($_POST['bank_id'] ?? 0);
        $loan     = fin_parse_amount($_POST['loan_amount'] ?? '');
        $rate     = fin_rate_ok($_POST['commission_rate'] ?? '');
        $manual   = ($_POST['manual'] ?? '0') === '1';
        $notes    = trim((string)($_POST['notes'] ?? ''));

        $banks = fin_banks($pdo, true);
        $car = null;
        if ($carId > 0) { $st = $pdo->prepare("SELECT id, chassis FROM cars WHERE id = ? LIMIT 1"); $st->execute([$carId]); $car = $st->fetch(PDO::FETCH_ASSOC); }
        if ($customer === '' || mb_strlen($customer) > 255 || !$car || !isset($banks[$bankId]) || $loan === null || $rate === null) {
            fin_out(['ok' => false, 'msg' => $T['err_fields']], 422);
        }
        $comm = fin_commission($loan, $rate);
        if ($manual) {
            $c = fin_parse_amount($_POST['commission_amount'] ?? '');
            if ($c === null && trim((string)($_POST['commission_amount'] ?? '')) !== '0') fin_out(['ok' => false, 'msg' => $T['err_fields']], 422);
            $c = $c ?? 0.0;
            if (abs($c - $comm) < 0.005) $manual = false; else $comm = $c;
        }
        // an open deal on the same car: ask once
        if (($_POST['confirm_dup'] ?? '') !== '1') {
            $dup = $pdo->prepare("SELECT id FROM car_finances WHERE car_id = ? AND status = 'open' LIMIT 1");
            $dup->execute([$carId]);
            if ($dupId = (int)$dup->fetchColumn()) fin_out(['ok' => false, 'dup' => $dupId, 'msg' => $T['err_exists']], 409);
        }
        $pdo->prepare("INSERT INTO car_finances
                (car_id, chassis, customer_name, bank_id, loan_amount, commission_rate, commission_amount, commission_manual, license_date, created_by, notes)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, CURDATE(), ?, ?)")
            ->execute([$carId, (string)$car['chassis'], $customer, $bankId, $loan, $rate, $comm, $manual ? 1 : 0, $me, $notes !== '' ? $notes : null]);
        $newId = (int)$pdo->lastInsertId();
        fin_log($pdo, $newId, 'create', null, fin_money($loan, 'ar') . ' · ' . $rate . '% · ' . fin_money($comm, 'ar'), $me);
        fin_card_out($pdo, $newId, $lang, ['msg' => $T['saved']]);
    }

    /* every other deal action needs an existing deal */
    $deal = null;
    if (in_array($action, ['update', 'tick', 'done', 'reopen', 'license', 'delete', 'history'], true)) {
        $st = $pdo->prepare("SELECT * FROM car_finances WHERE id = ? LIMIT 1");
        $st->execute([$id]);
        $deal = $st->fetch(PDO::FETCH_ASSOC);
        if (!$deal) fin_out(['ok' => false, 'msg' => $T['err']], 404);
    }

    /* ───────── UPDATE (commission / loan / bank / customer / notes) ───────── */
    if ($action === 'update') {
        fin_need('finance.edit_commission', $T);
        if ($deal['status'] !== 'open') fin_out(['ok' => false, 'msg' => $T['err']], 409);
        $customer = trim(preg_replace('/\s+/u', ' ', (string)($_POST['customer_name'] ?? $deal['customer_name'])));
        $bankId   = (int)($_POST['bank_id'] ?? $deal['bank_id']);
        $loan     = fin_parse_amount($_POST['loan_amount'] ?? $deal['loan_amount']);
        $rate     = fin_rate_ok($_POST['commission_rate'] ?? $deal['commission_rate']);
        $manual   = ($_POST['manual'] ?? '0') === '1';
        $notes    = trim((string)($_POST['notes'] ?? (string)$deal['notes']));
        $banks    = fin_banks($pdo, false);
        if ($customer === '' || $loan === null || $rate === null || !isset($banks[$bankId])
            || ((int)$banks[$bankId]['active'] !== 1 && $bankId !== (int)$deal['bank_id'])) {   // a hidden bank only stays where it already was
            fin_out(['ok' => false, 'msg' => $T['err_fields']], 422);
        }
        $comm = fin_commission($loan, $rate);
        if ($manual) {
            $raw = trim((string)($_POST['commission_amount'] ?? ''));
            $c = $raw === '0' ? 0.0 : fin_parse_amount($raw);
            if ($c === null) fin_out(['ok' => false, 'msg' => $T['err_fields']], 422);
            if (abs($c - $comm) < 0.005) $manual = false; else $comm = $c;
        }
        $old = ['customer' => (string)$deal['customer_name'], 'bank' => (int)$deal['bank_id'], 'loan' => (float)$deal['loan_amount'],
                'rate' => sprintf('%.2f', (float)$deal['commission_rate']), 'commission' => (float)$deal['commission_amount'], 'notes' => (string)$deal['notes']];
        $bn = fn($bid) => isset($banks[$bid]) ? $banks[$bid]['name_ar'] : '#' . $bid;
        $changes = [];
        if ($old['customer'] !== $customer)               $changes['customer']   = [$old['customer'], $customer];
        if ($old['bank'] !== $bankId)                     $changes['bank']       = [$bn($old['bank']), $bn($bankId)];
        if (abs($old['loan'] - $loan) >= 0.005)           $changes['loan']       = [fin_money($old['loan'], 'ar'), fin_money($loan, 'ar')];
        if ($old['rate'] !== $rate)                       $changes['rate']       = [$old['rate'] . '%', $rate . '%'];
        if (abs($old['commission'] - $comm) >= 0.005)     $changes['commission'] = [fin_money($old['commission'], 'ar'), fin_money($comm, 'ar') . ($manual ? ' ✍️' : '')];
        if ($old['notes'] !== $notes)                     $changes['notes']      = [$old['notes'], $notes];
        if (!$changes && (int)$deal['commission_manual'] === ($manual ? 1 : 0)) fin_card_out($pdo, $id, $lang, ['msg' => $T['updated']]);

        $commTouched = isset($changes['rate']) || isset($changes['commission']);
        $pdo->prepare("UPDATE car_finances SET customer_name = ?, bank_id = ?, loan_amount = ?, commission_rate = ?, commission_amount = ?, commission_manual = ?, notes = ?"
                    . ($commTouched ? ", comm_edited_by = ?, comm_edited_at = NOW()" : "") . " WHERE id = ?")
            ->execute(array_merge([$customer, $bankId, $loan, $rate, $comm, $manual ? 1 : 0, $notes !== '' ? $notes : null], $commTouched ? [$me] : [], [$id]));
        foreach ($changes as $what => [$a, $b]) fin_log($pdo, $id, $what, $a, $b, $me);
        fin_card_out($pdo, $id, $lang, ['msg' => $T['updated']]);
    }

    /* ───────── TICK (money received) ───────── */
    if ($action === 'tick') {
        fin_need('finance.tick', $T);
        if ($deal['status'] !== 'open') fin_out(['ok' => false, 'msg' => $T['err']], 409);
        $which = ($_POST['which'] ?? '') === 'comm' ? 'comm' : 'loan';
        $on    = ($_POST['on'] ?? '1') === '1';
        $col   = $which === 'comm' ? 'comm_received' : 'loan_received';
        if ((int)$deal[$col] !== ($on ? 1 : 0)) {
            if ($on) $pdo->prepare("UPDATE car_finances SET $col = 1, {$col}_by = ?, {$col}_at = NOW() WHERE id = ?")->execute([$me, $id]);
            else     $pdo->prepare("UPDATE car_finances SET $col = 0, {$col}_by = NULL, {$col}_at = NULL WHERE id = ?")->execute([$id]);
            fin_log($pdo, $id, ($on ? 'tick_' : 'untick_') . $which, null, fin_money($which === 'comm' ? $deal['commission_amount'] : $deal['loan_amount'], 'ar'), $me);
        }
        fin_card_out($pdo, $id, $lang);
    }

    /* ───────── DONE / REOPEN ───────── */
    if ($action === 'done' || $action === 'reopen') {
        fin_need('finance.done', $T);
        if ($action === 'done' && $deal['status'] === 'open') {
            $pdo->prepare("UPDATE car_finances SET status = 'done', done_by = ?, done_at = NOW() WHERE id = ?")->execute([$me, $id]);
            fin_log($pdo, $id, 'done', null, null, $me);
        }
        if ($action === 'reopen' && $deal['status'] === 'done') {
            $pdo->prepare("UPDATE car_finances SET status = 'open', done_by = NULL, done_at = NULL WHERE id = ?")->execute([$id]);
            fin_log($pdo, $id, 'reopen', null, null, $me);
        }
        fin_out(['ok' => true, 'id' => $id, 'msg' => $action === 'done' ? $T['done_ok'] : $T['updated']]);
    }

    /* ───────── LICENSE DATE ───────── */
    if ($action === 'license') {
        fin_need('finance.license_date', $T);
        $d = (string)($_POST['license_date'] ?? '');
        $dt = DateTime::createFromFormat('!Y-m-d', $d);
        if (!$dt || $dt->format('Y-m-d') !== $d || (int)$dt->format('Y') < 2000 || $dt > new DateTime('+1 year')) fin_out(['ok' => false, 'msg' => $T['err_fields']], 422);
        if ((string)$deal['license_date'] !== $d) {
            $pdo->prepare("UPDATE car_finances SET license_date = ? WHERE id = ?")->execute([$d, $id]);
            fin_log($pdo, $id, 'license', (string)$deal['license_date'], $d, $me);
        }
        fin_card_out($pdo, $id, $lang, ['msg' => $T['updated']]);
    }

    /* ───────── DELETE ───────── */
    if ($action === 'delete') {
        fin_need('finance.delete', $T);
        $pdo->beginTransaction();
        $pdo->prepare("DELETE FROM car_finance_log WHERE finance_id = ?")->execute([$id]);
        $pdo->prepare("DELETE FROM car_finances WHERE id = ?")->execute([$id]);
        $pdo->commit();
        error_log("finance: deal #$id ({$deal['customer_name']}, chassis {$deal['chassis']}) deleted by $me");
        fin_out(['ok' => true, 'id' => $id, 'msg' => $T['deleted']]);
    }

    /* ───────── HISTORY ───────── */
    if ($action === 'history') {
        $st = $pdo->prepare("SELECT action, old_value, new_value, by_user, at FROM car_finance_log WHERE finance_id = ? ORDER BY id DESC LIMIT 200");
        $st->execute([$id]);
        $lbl = fin_log_labels($lang);
        $rows = array_map(fn($r) => [
            'what' => $lbl[$r['action']] ?? $r['action'], 'old' => (string)($r['old_value'] ?? ''), 'new' => (string)($r['new_value'] ?? ''),
            'by' => (string)$r['by_user'], 'at' => fin_when($r['at'], $lang),
        ], $st->fetchAll(PDO::FETCH_ASSOC));
        fin_out(['ok' => true, 'rows' => $rows]);
    }

    /* ───────── BANKS ───────── */
    if (in_array($action, ['bank_add', 'bank_edit', 'bank_toggle'], true)) {
        fin_need('finance.banks', $T);
        $ar = trim(preg_replace('/\s+/u', ' ', (string)($_POST['name_ar'] ?? '')));
        $en = trim(preg_replace('/\s+/u', ' ', (string)($_POST['name_en'] ?? '')));
        if ($action === 'bank_add') {
            if ($ar === '' || mb_strlen($ar) > 150 || mb_strlen($en) > 150) fin_out(['ok' => false, 'msg' => $T['err_fields']], 422);
            $key = 'b' . substr(bin2hex(random_bytes(6)), 0, 10);
            $max = (int)$pdo->query("SELECT COALESCE(MAX(sort_order), 0) FROM finance_banks")->fetchColumn();
            $pdo->prepare("INSERT INTO finance_banks (bank_key, name_ar, name_en, active, sort_order) VALUES (?, ?, ?, 1, ?)")->execute([$key, $ar, $en, $max + 10]);
        } else {
            $bid = (int)($_POST['bank_id'] ?? 0);
            $banks = fin_banks($pdo, false);
            if (!isset($banks[$bid])) fin_out(['ok' => false, 'msg' => $T['err']], 404);
            if ($action === 'bank_edit') {
                if ($ar === '' || mb_strlen($ar) > 150 || mb_strlen($en) > 150) fin_out(['ok' => false, 'msg' => $T['err_fields']], 422);
                $pdo->prepare("UPDATE finance_banks SET name_ar = ?, name_en = ? WHERE id = ?")->execute([$ar, $en, $bid]);
            } else {
                $pdo->prepare("UPDATE finance_banks SET active = 1 - active WHERE id = ?")->execute([$bid]);
            }
        }
        $list = array_values(array_map(fn($b) => ['id' => (int)$b['id'], 'ar' => $b['name_ar'], 'en' => $b['name_en'], 'active' => (int)$b['active']], fin_banks($pdo, false)));
        fin_out(['ok' => true, 'banks' => $list, 'msg' => $T['updated']]);
    }

    fin_out(['ok' => false, 'msg' => 'Unknown action'], 400);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('finance_action ' . $action . ': ' . $e->getMessage());
    fin_out(['ok' => false, 'msg' => $T['err']], 500);
}
