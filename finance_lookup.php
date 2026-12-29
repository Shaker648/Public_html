<?php
/*
 * finance_lookup.php — «التمويلات»: find a car by its chassis (JSON).
 *
 * Any status — a financed car is usually already sold. From 3 characters (some chassis numbers are only
 * 3–4 long): the car whose whole chassis matches first, then the cars whose chassis ends with it. Returns every feature of the car, who added it and when, its sale (if sold),
 * the car image from the library, and any financing already recorded for it (so it is not entered twice).
 */
require 'auth.php';
require 'config.php';
require_once __DIR__ . '/finance_helpers.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$lang = ($_GET['lang'] ?? 'ar') === 'en' ? 'en' : 'ar';
if (!can('page.finance')) { http_response_code(403); echo json_encode(['ok' => false, 'error' => 'denied']); exit; }
fin_ensure_tables($pdo);

$q = (string)($_GET['chassis'] ?? '');
try {
    $rows = fin_find_cars($pdo, $q, 13);   // 12 shown; a 13th means "type more digits"
    $more = count($rows) > 12;
    $rows = array_slice($rows, 0, 12);
    $imgMap = [];
    if (is_file(__DIR__ . '/car_images_helpers.php')) {
        require_once __DIR__ . '/car_images_helpers.php';
        $imgMap = car_images_map($pdo);
    }
    // a chassis that still has to be typed off the car (chassis_gate.php) is only found by its FULL number
    $hide = [];
    if (($_SESSION['role'] ?? '') !== 'admin' && is_file(__DIR__ . '/chassis_gate.php')) {
        require_once __DIR__ . '/chassis_gate.php';
        if (is_file(__DIR__ . '/notify_smart.php')) require_once __DIR__ . '/notify_smart.php';
        if (function_exists('chassis_hidden_ids')) $hide = chassis_hidden_ids($pdo, (int)$_SESSION['user_id'], (string)$_SESSION['role']);
    }
    $qNorm = strtoupper(preg_replace('/\s+/', '', $q));
    $items = [];
    foreach ($rows as $c) {
        if (isset($hide[(int)$c['id']]) && strtoupper((string)$c['chassis']) !== $qNorm) continue;
        [$stL, $stC] = fin_car_status((string)$c['status'], $lang);
        $sale = $c['sale'];
        $existing = fin_deals($pdo, 'f.car_id = ?', [(int)$c['id']], 'f.id DESC', 5);
        $items[] = [
            'id'        => (int)$c['id'],
            'brand'     => (string)$c['brand'],
            'model'     => (string)$c['model'],
            'trim'      => (string)$c['trim_name'],
            'year'      => (string)$c['car_year'],
            'color'     => $lang === 'ar' ? ((string)($c['color_ar'] ?: $c['color'])) : (string)$c['color'],
            'branch'    => (($lang === 'ar' ? $c['branch_ar'] : $c['branch_en']) ?: (string)$c['branch']),
            'chassis'   => (string)$c['chassis'],
            'status'    => (string)$c['status'],
            'statusL'   => $stL,
            'statusC'   => $stC,
            'notes'     => (string)($c['notes'] ?? ''),
            'addedBy'   => (string)($c['created_by'] ?? ''),
            'addedAt'   => !empty($c['created_at']) ? fin_when($c['created_at'], $lang) : '',
            'img'       => $imgMap && function_exists('car_image_url_for') ? car_image_url_for($imgMap, $c, true) : '',
            'sale'      => $sale ? [
                'type'     => (string)$sale['sale_type'],
                'customer' => (string)($sale['customer_name'] ?? ''),
                'phone'    => (string)($sale['customer_phone'] ?? ''),
                'dealer'   => (string)($sale['dealer_name'] ?? ''),
                'seller'   => (string)(($sale['salesman'] ?? '') !== '' ? $sale['salesman'] : ($sale['sold_by'] ?? '')),
                'branch'   => (string)($sale['sold_branch'] ?? ''),
                'at'       => !empty($sale['sold_at']) ? fin_when($sale['sold_at'], $lang) : '',
            ] : null,
            'finances'  => array_map(fn($f) => [
                'id'       => (int)$f['id'],
                'customer' => (string)$f['customer_name'],
                'bank'     => fin_bank_label(['name_ar' => $f['bank_ar'] ?? '', 'name_en' => $f['bank_en'] ?? ''], $lang),
                'loan'     => fin_money($f['loan_amount'], $lang),
                'status'   => (string)$f['status'],
            ], $existing),
        ];
    }
    echo json_encode(['ok' => true, 'items' => $items, 'more' => $more], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    error_log('finance_lookup: ' . $e->getMessage());
    echo json_encode(['ok' => false, 'items' => []]);
}
