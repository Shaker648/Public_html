<?php

require 'auth.php';
require 'config.php';
require 'reserve_helpers.php';
require_once __DIR__ . '/color_helpers.php';
require_once __DIR__ . '/pricing_helpers.php';
pricing_fix_duplicates($pdo);

$lang = $_GET['lang'] ?? 'ar';

if (!in_array($lang, ['ar', 'en'])) {
    $lang = 'ar';
}

$t = [

    'ar' => [
        'title'            => 'مخزون السيارات',
        'Prices'           => ' السعر',
        'year'             => 'السنة',
        'total_vehicles'   => 'إجمالي السيارات',
        'available'        => 'المتاح',
        'sold'             => 'المباع',
        'chassis'          => 'الشاسيه',
        'qr_btn'           => 'QR',
        'qr_hint'          => 'امسح الرمز بأي كاميرا لفتح بطاقة السيارة',
        'qr_print'         => '🖨️ طباعة ملصق',
        'qr_close'         => 'إغلاق',
        'search'           => 'ابحث بالماركة أو الموديل أو الشاسيه أو اللون أو الفرع',
        'journey'          => 'الرحلة',
        'edit'             => 'تعديل',
        'transfer'         => 'نقل',
        'sell'             => 'بيع',
        'trim'             => 'الفئة',
        'color'            => 'اللون',
        'branch'           => 'الفرع',
        'notes'            => 'ملاحظات',
        'created_by'       => 'أضيف بواسطة',
        'dashboard'        => 'الرئيسية',
        'inventory'        => 'المخزون',
        'add'              => 'إضافة',
        'logout'           => 'خروج',
        'no_vehicles'      => 'لا توجد سيارات',
        'start_adding'     => 'ابدأ بإضافة سيارات جديدة',
        'no_results'       => 'لا توجد نتائج للبحث',
        'locked'           => 'مغلقة',
        'add_vehicle'      => 'إضافة سيارة',
        'sold_inventory'   => 'السيارات المباعة',
        'managers_only'    => 'للإدارة فقط',
        'status_available' => 'متاحة',
        'status_sold'      => 'مباعة',
        'status_amana'     => 'امانة',
        'amana_section'    => 'سيارات الأمانة',
        'amana_dealer'     => 'التاجر',
        'amana_since'      => 'خرجت بتاريخ',
        'amana_elapsed'    => 'منذ',
        'amana_by'         => 'سجّلها',
        'amana_sold_btn'   => 'تم البيع',
        'amana_return_btn' => 'إرجاع السيارة',
        'amana_salesman'   => 'البائع',
        'amana_days'       => 'يوم',
        'amana_hours'      => 'ساعة',
        'amana_return_title' => 'إرجاع سيارة الأمانة',
        'amana_return_to'  => 'الفرع المستقبِل',
        'amana_return_confirm' => 'تأكيد الإرجاع',
        'amana_cancel'     => 'إلغاء',
        'available_section'=> 'السيارات المتاحة',
        'sold_section'     => 'السيارات المباعة',
        'stock_report'     => 'تقرير المخزون',
        'management_only'  => 'للإدارة فقط',
        'som_title'        => 'بائع الشهر',
        'som_sub'          => 'الأكثر مبيعاً للعملاء هذا الشهر',
        'som_sales'        => 'مبيعات',
        'som_runner'       => 'التالون',
        'wa_customer'      => 'واتساب عميل',
        'wa_dealer'        => 'واتساب تاجر',
        'wa_share'         => 'واتساب',
        'wa_no_price'      => 'السعر غير محدد',
        'wa_price_label'   => 'السعر',
        'wa_trade_label'   => 'سعر التاجر',
        'status_reserved'  => 'محجوزة',
        'reserve_btn'      => 'حجز السيارة',
        'unreserve_btn'    => 'إلغاء الحجز',
        'sold_btn'         => 'تم البيع',
        'reserved_by'      => 'حجزها',
        'reserved_at'      => 'تاريخ الحجز',
        'reserved_count'   => 'المحجوزة',
        'flash_reserved'   => '✓ تم حجز السيارة — ظهرت باللون الذهبي في كل الصفحات',
        'flash_unreserved' => '✓ تم إلغاء الحجز — رجعت السيارة لحالتها العادية',
        'flash_res_err'    => '⚠️ تعذّر تنفيذ العملية، حاول مرة أخرى',
        'unreserve_confirm'=> 'إلغاء حجز هذه السيارة؟',
    ],

    'en' => [
        'title'            => 'Vehicle Inventory',
        'Prices'           => 'Prices',
        'total_vehicles'   => 'Total Vehicles',
        'available'        => 'Available',
        'sold'             => 'Sold',
        'search'           => 'Search by Brand, Model, Chassis, Color or Branch',
        'journey'          => 'Journey',
        'edit'             => 'Edit',
        'transfer'         => 'Transfer',
        'sell'             => 'Sell',
        'chassis'          => 'Chassis',
        'qr_btn'           => 'QR',
        'qr_hint'          => 'Scan with any camera to open the car card',
        'qr_print'         => '🖨️ Print Sticker',
        'qr_close'         => 'Close',
        'trim'             => 'Trim',
        'color'            => 'Color',
        'branch'           => 'Branch',
        'notes'            => 'Notes',
        'created_by'       => 'Created By',
        'year'             => 'Year',
        'dashboard'        => 'Dashboard',
        'inventory'        => 'Inventory',
        'add'              => 'Add',
        'logout'           => 'Logout',
        'no_vehicles'      => 'No Vehicles Found',
        'start_adding'     => 'Start adding vehicles to your inventory',
        'no_results'       => 'No results found for your search',
        'locked'           => 'Locked',
        'add_vehicle'      => 'Add Vehicle',
        'sold_inventory'   => 'Sold Inventory',
        'managers_only'    => 'Managers Only',
        'status_available' => 'Available',
        'status_sold'      => 'Sold',
        'status_amana'     => 'Consignment',
        'amana_section'    => 'Consignment Vehicles',
        'amana_dealer'     => 'Dealer',
        'amana_since'      => 'Out since',
        'amana_elapsed'    => 'Elapsed',
        'amana_by'         => 'Registered by',
        'amana_sold_btn'   => 'Mark Sold',
        'amana_return_btn' => 'Return Car',
        'amana_salesman'   => 'Salesman',
        'amana_days'       => 'd',
        'amana_hours'      => 'h',
        'amana_return_title' => 'Return Consignment Car',
        'amana_return_to'  => 'Destination Branch',
        'amana_return_confirm' => 'Confirm Return',
        'amana_cancel'     => 'Cancel',
        'available_section'=> 'Available Vehicles',
        'sold_section'     => 'Sold Vehicles',
        'stock_report'     => 'Stock Report',
        'management_only'  => 'Management Only',
        'som_title'        => 'Salesman of the Month',
        'som_sub'          => 'Top customer sales this month',
        'som_sales'        => 'sales',
        'som_runner'       => 'Runners-up',
        'wa_customer'      => 'Customer WhatsApp',
        'wa_dealer'        => 'Dealer WhatsApp',
        'wa_share'         => 'WhatsApp',
        'wa_no_price'      => 'Price not set',
        'wa_price_label'   => 'Price',
        'wa_trade_label'   => 'Trade Price',
        'status_reserved'  => 'Reserved',
        'reserve_btn'      => 'Reserve',
        'unreserve_btn'    => 'Cancel reservation',
        'sold_btn'         => 'Mark Sold',
        'reserved_by'      => 'Reserved by',
        'reserved_at'      => 'Reserved on',
        'reserved_count'   => 'Reserved',
        'flash_reserved'   => '✓ Car reserved — it now shows in gold on every page',
        'flash_unreserved' => '✓ Reservation cancelled — the car is back to normal',
        'flash_res_err'    => '⚠️ Could not complete the action, please try again',
        'unreserve_confirm'=> 'Cancel this car\'s reservation?',
    ],

];

// ─── Motivational quotes ─────────────────────────────────────────────────────
// Default quotes (always the fallback). If an admin saves custom quotes via the
// banner editor, those replace these; clearing the editor reverts to these
// automatically. Custom quotes live in the `settings` table (key: dashboard_quotes),
// which is auto-created on first save by quote_save.php.
$defaultQuotes = [
    'النجاح ليس نهاية المطاف، بل رحلة تبدأ بخطوة',
    'كل عميل راضٍ هو بداية لصفقة جديدة',
    'الثقة تُبنى بالصدق، والمبيعات تُبنى بالثقة',
    'لا تبع سيارة، بل بِع حلماً على أربع عجلات',
    'الفرص لا تنتظر، اصنعها بنفسك',
    'العمل الجاد اليوم هو نجاح الغد',
    'أفضل استثمار هو الاستثمار في رضا العميل',
    'الابتسامة أول خطوة في إتمام أي صفقة',
    'كن متميزاً في الخدمة، يتذكرك العملاء دائماً',
    'الطريق إلى القمة يبدأ من أول عميل',
];

// Load admin's custom quotes (if any). Wrapped in try/catch so a missing
// settings table simply falls back to the defaults with no error.
$customQuotesRaw = '';
try {
    $cq = $pdo->query("SELECT setting_value FROM settings WHERE setting_key='dashboard_quotes' LIMIT 1")->fetchColumn();
    $customQuotesRaw = trim((string)($cq !== false ? $cq : ''));
} catch (Exception $e) {
    $customQuotesRaw = '';
}

$isCustomQuotes = false;
$activeQuotes   = $defaultQuotes;
if ($customQuotesRaw !== '') {
    $lines = array_values(array_filter(
        array_map('trim', preg_split('/\r\n|\r|\n/', $customQuotesRaw)),
        fn($l) => $l !== ''
    ));
    if (!empty($lines)) { $activeQuotes = $lines; $isCustomQuotes = true; }
}
$quoteStartIdx = (int) date('z') % count($activeQuotes);
$quoteOfDay    = $activeQuotes[$quoteStartIdx];

$search    = trim($_GET['search'] ?? '');
$isAdmin   = ($_SESSION['role'] === 'admin');
$isManager = ($_SESSION['role'] === 'manager');
$isSales   = ($_SESSION['role'] === 'sales');

/* ─── Permission flags (defaults reproduce the old admin/manager/sales rules,
       but every one of them is editable from permissions_admin.php) ─── */
$canStatTotal    = can('dash.stat_total');       // real total-vehicles number
$canStatSold     = can('dash.stat_sold');        // sold count + link
$canStatAmana    = can('dash.stat_amana');       // amana stat card
$canSeeAmana     = can('dash.amana_section');    // amana strip + details
$canAmanaActions = can('dash.amana_actions');    // mark-sold / return buttons
$canSoldSection  = can('dash.sold_section');     // sold cards at the bottom
$canQuotesEdit   = can('dash.quotes_edit');      // ✏️ quote banner editor
/* a card button shows only if it works: the button AND the page it opens */
$canBtnEdit      = can('dash.btn_edit') && can('page.edit_vehicle');
$canBtnTransfer  = can('dash.btn_transfer') && can('page.transfer_vehicle');
$canBtnSell      = can('dash.btn_sell') && can('page.sold_vehicle');
$canJourney      = can('page.vehicle_timeline');
$canWaCustomer   = can('dash.wa_customer');
$canWaCustPrice  = can('dash.wa_customer_price');
$canWaDealer     = can('dash.wa_dealer');
$canReserve      = can('reserve.create');       // حجز السيارة
$canUnreserve    = can('reserve.cancel');       // إلغاء الحجز

// CSRF token for the one-click reserve / cancel buttons
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['csrf_token'];
// 🧊 the stock shown only as the 3D yard — an admin's switch for everyone («المزيد»), on until turned off.
// A device that cannot run 3D (or where it fails to start) keeps the cards, so nobody is left unable to work.
if (!function_exists('push_setting') && is_file(__DIR__ . '/push_helpers.php')) require_once __DIR__ . '/push_helpers.php';
$inv3dOnly = function_exists('push_setting') && push_setting($pdo, 'inv_3d_only', '1') === '1';

// ─── Build query with pricing join ───────────────────────────────────────────
$conditions = [];
$params     = [];

// Which car statuses is this user allowed to see on the dashboard?
// Reserved cars stay in stock for EVERYONE — they are just painted gold.
// Sold cars are NOT loaded here any more: sold_inventory.php is the page for
// them, and rebuilding that whole grid at the bottom of the dashboard made the
// scroll unbounded for no gain. The sold stat pill still links straight to it.
$statuses = ["'available'", "'reserved'"];
if ($canSeeAmana) $statuses[] = "'consignment'";
$conditions[] = "cars.status IN (" . implode(',', $statuses) . ")";

/* Searching, branch and status filtering all happen live in the browser over the
   cards already on the page, so there is one behaviour instead of two. The
   ?search= value is still honoured: it pre-fills the box and the filter runs on
   load. */

$whereClause = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';

$query = "
    SELECT
        cars.*,
        colors.color_ar,
        colors.color_en,
        branches.name_ar,
        branches.name_en,
        pricing.official_price,
        pricing.customer_price,
        pricing.trade_price,
        TIMESTAMPDIFF(DAY, cars.created_at, NOW()) AS days_in
    FROM cars
    LEFT JOIN colors   ON cars.color  = colors.color_en
    LEFT JOIN branches ON cars.branch = branches.name
    LEFT JOIN pricing  ON pricing.brand      = cars.brand
                      AND pricing.model_name = cars.model
                      AND pricing.trim_name  = cars.trim_name
                      AND pricing.car_year   = cars.car_year
                      AND pricing.id = (SELECT p2.id FROM pricing p2          -- the latest saved price, same as the prices page
                                        WHERE p2.brand = cars.brand AND p2.model_name = cars.model
                                          AND p2.trim_name = cars.trim_name AND p2.car_year = cars.car_year
                                        ORDER BY p2.updated_at DESC, p2.id DESC LIMIT 1)
    $whereClause
    GROUP BY cars.id
    ORDER BY cars.id DESC
";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$cars = $stmt->fetchAll(PDO::FETCH_ASSOC);
// a car on its way to a branch, or being counted in a stock check, is confirmed by typing its chassis off the car — so it is hidden until then (admins see it)
if (is_file(__DIR__ . '/chassis_gate.php')) { require_once __DIR__ . '/chassis_gate.php'; chassis_mask_rows($pdo, $cars); }
// «آخر تأكيد فعلي»: days since somebody last physically confirmed each car (receiving, stock check, spot check). Admins and managers only.
$seenDays = [];
if (in_array($_SESSION['role'] ?? '', ['admin', 'manager'], true) && function_exists('car_seen_cols')) {
    try { car_seen_cols($pdo); foreach ($pdo->query("SELECT id, TIMESTAMPDIFF(DAY, last_seen_at, NOW()) AS d FROM cars WHERE status IN ('available', 'reserved')") as $__s) $seenDays[(int)$__s['id']] = $__s['d'] === null ? -1 : (int)$__s['d']; } catch (Throwable $e) {}
}

$availableCarsList = [];
$soldCarsList      = [];
$amanaCarsList     = [];
foreach ($cars as $car) {
    if ($car['status'] === 'sold') {
        $soldCarsList[] = $car;
    } elseif ($car['status'] === 'consignment') {
        $amanaCarsList[] = $car;
    } else {
        $availableCarsList[] = $car;
    }
}

/* ─── Who reserved which car (for the gold cards) ─── */
$reservedIds  = [];
foreach ($availableCarsList as $c) {
    if (($c['status'] ?? '') === 'reserved') $reservedIds[] = $c['id'];
}
$reserveInfo = reservation_info($pdo, $reservedIds);

/* Branches that actually have stock on screen, for the filter chips. No point
   offering a branch with nothing in it. */
$branchChips = [];
foreach ($availableCarsList as $c) {
    $key = (string)($c['branch'] ?? '');
    if ($key === '') continue;
    $label = $lang === 'ar' ? ($c['name_ar'] ?: $key) : ($c['name_en'] ?: $key);
    if (!isset($branchChips[$key])) $branchChips[$key] = ['label' => $label, 'n' => 0];
    $branchChips[$key]['n']++;
}
ksort($branchChips);


/* ─── Pull active امانة details (dealer, since-when, who) for the cards ─── */
$amanaInfo = [];
if (!empty($amanaCarsList)) {
    $ids  = array_column($amanaCarsList, 'id');
    $in   = implode(',', array_fill(0, count($ids), '?'));
    $aStmt = $pdo->prepare("
        SELECT car_id, dealer_name, salesman, started_by, started_at
        FROM consignments
        WHERE status = 'active' AND car_id IN ($in)
    ");
    $aStmt->execute($ids);
    foreach ($aStmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $amanaInfo[$r['car_id']] = $r;
    }
}

/* Branches list for the "return car" dropdown (permission-gated) */
$amanaBranches = [];
if ($canAmanaActions && !empty($amanaCarsList)) {
    $amanaBranches = $pdo->query("SELECT name, name_ar, name_en FROM branches ORDER BY name_en")->fetchAll(PDO::FETCH_ASSOC);
}

$byStatus = $pdo->query("SELECT status, COUNT(*) n FROM cars GROUP BY status")->fetchAll(PDO::FETCH_KEY_PAIR);
$totalCars     = (int) array_sum($byStatus);
$availableCars = (int) ($byStatus['available']   ?? 0);
$soldCars      = (int) ($byStatus['sold']        ?? 0);
$amanaCars     = (int) ($byStatus['consignment'] ?? 0);
$reservedCars  = (int) ($byStatus['reserved']    ?? 0);

/* live-update fingerprint of every car on screen (see dashboard_pulse.php) */
function car_sig(array $c): int {
    return crc32(implode('|', [$c['status'], $c['branch'], $c['color'], $c['trim_name'], $c['model'], $c['car_year'], $c['chassis']]));
}
$sigMap = [];
foreach ($cars as $c) $sigMap[(int)$c['id']] = car_sig($c);
$canSeePrice = can('page.prices');

function fmtPrice($p) {
    if ($p === null || $p === '') return '';
    return number_format((float)$p, 0, '.', ',') . ' ج.م';
}
/* customer / trade prices can be a number or a deal label (رسمي · خصم 50,000 · أوفر 10,000) */
function fmtMoney($v) {
    $v = trim((string)$v);
    if ($v === '') return '';
    return preg_match('/^[\d.,\s]+$/u', $v) ? fmtPrice(str_replace([',', ' '], '', $v)) : $v;
}
/* the customer's price line: the official number + the deal label */
function customerPriceText($official, $label) {
    $label = trim((string)$label);
    $off = ($official !== null && $official !== '' && (float)$official > 0) ? fmtPrice($official) : '';
    if ($off !== '' && $label !== '' && !preg_match('/^[\d.,\s]+$/u', $label)) return $off . ' (' . $label . ')';
    if ($off !== '') return $off;
    return fmtMoney($label);
}
function roleLabel($r, $lang) {
    if ($lang !== 'ar') return ucfirst((string)$r);
    return ['admin' => 'أدمن', 'manager' => 'مدير', 'sales' => 'مبيعات'][$r] ?? (string)$r;
}
function arDate($dt, $lang) {
    $ts = strtotime((string)$dt);
    if (!$ts) return '';
    if ($lang !== 'ar') return date('d M Y', $ts);
    $m = ['يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو', 'يوليو', 'أغسطس', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر'];
    return date('j', $ts) . ' ' . $m[(int)date('n', $ts) - 1] . ' ' . date('Y', $ts);
}

?>
<!DOCTYPE html>
<html lang="<?= $lang ?>" dir="<?= $lang === 'ar' ? 'rtl' : 'ltr' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
    <!-- PWA / Add to Home Screen: logo icons + manifest -->
<?php include __DIR__ . '/pwa_head.php'; ?>

    <title><?= $t[$lang]['title'] ?></title>

    <style>
        *, *::before, *::after { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Segoe UI', Tahoma, Arial, sans-serif;
            background: linear-gradient(135deg, #020617, #0f172a);
            color: #fff;
            min-height: 100vh;
            padding-bottom: 100px;
        }

        .container { max-width: 1500px; margin: 0 auto; padding: 16px; }

        /* Header */
        .header {
            display: flex; justify-content: space-between; align-items: center;
            gap: 16px; background: rgba(15,23,42,.88);
            border: 1px solid rgba(255,255,255,.08); padding: 20px 24px;
            border-radius: 24px; margin-bottom: 20px; backdrop-filter: blur(20px); flex-wrap: wrap;
        }
        .logo { display: flex; align-items: center; gap: 12px; }
        .logo img { width: 52px; height: 52px; object-fit: contain; border-radius: 12px; }
        .logo-title { font-size: 24px; font-weight: 800; white-space: nowrap; }
        .logo-green  { color: #22c55e; }
        .logo-purple { color: #9333ea; }
        .header-right { display: flex; flex-direction: column; align-items: flex-end; gap: 10px; }
        .lang-switch { display: flex; gap: 8px; }
        .lang-switch a {
            text-decoration: none; padding: 8px 14px; border-radius: 10px;
            background: #111827; color: #fff; font-weight: 700; font-size: 13px; transition: background .2s;
        }
        .lang-switch a:hover { background: #1e293b; }
        .lang-active { background: #9333ea !important; }
        .welcome-badge { font-size: 13px; color: #94a3b8; font-weight: 600; }
        .welcome-badge span { color: #22c55e; font-weight: 800; }
        .role-badge {
            display: inline-block; padding: 3px 10px; border-radius: 20px;
            font-size: 11px; font-weight: 700; margin-inline-start: 8px;
            background: rgba(147,51,234,.2); color: #a855f7;
        }

        /* Quote banner — animated & editable */
        .quote-banner {
            position: relative; overflow: hidden;
            display: flex; align-items: center; gap: 14px;
            background: linear-gradient(135deg, rgba(147,51,234,.12), rgba(34,197,94,.08));
            border: 1px solid rgba(147,51,234,.22); padding: 16px 22px;
            border-radius: 20px; margin-bottom: 20px; backdrop-filter: blur(20px);
        }
        /* moving light sweep across the banner */
        .quote-banner::before {
            content: ''; position: absolute; inset: 0; pointer-events: none;
            background: linear-gradient(120deg, transparent 32%, rgba(147,51,234,.16) 50%, transparent 68%);
            transform: translateX(-120%);
            animation: quoteSweep 6.5s ease-in-out infinite;
        }
        @keyframes quoteSweep { 0%,100% { transform: translateX(-120%); } 50% { transform: translateX(120%); } }

        .quote-banner .quote-icon {
            font-size: 26px; flex-shrink: 0; opacity: .95; z-index: 1;
            animation: quoteFloat 3.2s ease-in-out infinite;
        }
        @keyframes quoteFloat { 0%,100% { transform: translateY(0) rotate(0deg); } 50% { transform: translateY(-4px) rotate(10deg); } }

        .quote-viewport { flex: 1; position: relative; min-height: 26px; z-index: 1; }
        .quote-banner .quote-text {
            display: block; font-size: 17px; font-weight: 800; line-height: 1.5;
            color: #f1f5f9; /* fallback if gradient-text unsupported */
            background: linear-gradient(90deg, #ffffff, #c4b5fd, #86efac, #ffffff);
            background-size: 300% auto;
            -webkit-background-clip: text; background-clip: text;
            -webkit-text-fill-color: transparent;
            animation: quoteShimmer 7s linear infinite;
            transition: opacity .45s ease, transform .45s ease;
        }
        .quote-banner .quote-text.q-hidden { opacity: 0; transform: translateY(9px); }
        @keyframes quoteShimmer { to { background-position: 300% center; } }

        .quote-edit-btn {
            z-index: 1; flex-shrink: 0; background: rgba(255,255,255,.08);
            border: 1px solid rgba(255,255,255,.14); color: #c084fc;
            width: 34px; height: 34px; border-radius: 10px; cursor: pointer; font-size: 15px;
            transition: background .2s, transform .15s;
        }
        .quote-edit-btn:hover { background: rgba(147,51,234,.22); transform: scale(1.06); }
        .quote-custom-tag {
            z-index: 1; flex-shrink: 0; font-size: 10px; font-weight: 800;
            color: #4ade80; background: rgba(34,197,94,.12);
            border: 1px solid rgba(34,197,94,.3); padding: 3px 8px; border-radius: 20px;
        }

        /* Quote editor modal */
        .qe-overlay { position: fixed; inset: 0; background: rgba(2,6,23,.8); backdrop-filter: blur(6px); z-index: 1500; display: none; align-items: center; justify-content: center; padding: 20px; }
        .qe-overlay.open { display: flex; }
        .qe-box { background: #0f172a; border: 1px solid rgba(147,51,234,.3); border-radius: 24px; padding: 24px; width: 100%; max-width: 460px; box-shadow: 0 32px 72px rgba(0,0,0,.6); }
        .qe-head { display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px; }
        .qe-head h3 { color: #c084fc; font-size: 18px; }
        .qe-x { background: none; border: none; color: #64748b; font-size: 20px; cursor: pointer; }
        .qe-x:hover { color: #ef4444; }
        .qe-hint { color: #94a3b8; font-size: 12.5px; line-height: 1.6; margin-bottom: 14px; }
        .qe-textarea { width: 100%; height: 180px; resize: vertical; background: #1e293b; border: 1px solid rgba(255,255,255,.1); border-radius: 14px; color: #f1f5f9; font-size: 14px; line-height: 1.8; padding: 12px 14px; font-family: inherit; outline: none; }
        .qe-textarea:focus { border-color: rgba(147,51,234,.5); }
        .qe-actions { display: flex; gap: 10px; margin-top: 16px; }
        .qe-btn { flex: 1; padding: 13px; border-radius: 13px; font-weight: 800; font-size: 14px; cursor: pointer; border: none; font-family: inherit; transition: transform .15s, opacity .2s; }
        .qe-btn:hover { transform: translateY(-2px); }
        .qe-save { background: linear-gradient(90deg, #9333ea, #2563eb); color: #fff; }
        .qe-clear { background: rgba(239,68,68,.12); color: #f87171; border: 1px solid rgba(239,68,68,.3); }
        .qe-status { text-align: center; font-size: 13px; font-weight: 700; margin-top: 12px; min-height: 18px; color: #4ade80; }


        /* Confetti */
        .confetti-piece { position:fixed; top:-12px; width:9px; height:14px; opacity:0; z-index:9999; pointer-events:none; will-change:transform,opacity; }
        @keyframes confettiFall { 0%{opacity:1;transform:translate(0,0) rotate(0deg);} 100%{opacity:0;transform:translate(var(--drift),105vh) rotate(var(--rot));} }

        /* Search */
        .search-box { margin-bottom:20px; position:relative; }
        .search-box .search-icon { position:absolute; top:50%; transform:translateY(-50%); font-size:18px; pointer-events:none; color:#64748b; }
        [dir="ltr"] .search-box .search-icon { left:20px; }
        [dir="rtl"] .search-box .search-icon { right:20px; }
        .search-box input { width:100%; height:58px; border:1px solid rgba(255,255,255,.08); outline:none; background:rgba(15,23,42,.88); color:#fff; border-radius:18px; font-size:15px; transition:border-color .2s; }
        [dir="ltr"] .search-box input { padding:0 20px 0 52px; }
        [dir="rtl"] .search-box input { padding:0 52px 0 20px; }
        .search-box input::placeholder { color:#64748b; }
        .search-box input:focus { border-color:rgba(147,51,234,.5); background:rgba(15,23,42,1); }

        /* Stats */
        .stats { display:grid; grid-template-columns:repeat(3,1fr); gap:14px; margin-bottom:20px; }
        .stat-card { background:rgba(15,23,42,.88); border:1px solid rgba(255,255,255,.08); border-radius:22px; padding:22px; transition:border-color .2s; }
        .stat-card a { text-decoration:none; color:#fff; display:block; }
        .stat-card:hover { border-color:rgba(147,51,234,.35); }

        /* ══════════════ Quote: one thin line, not a block ══════════════ */
        .quote-line {
            display:flex; align-items:center; gap:9px;
            padding:7px 13px; margin-bottom:10px;
            background:rgba(147,51,234,.07); border:1px solid rgba(147,51,234,.16);
            border-radius:12px; font-size:12.5px; color:#c4b5fd; font-weight:600;
        }
        .quote-line .quote-icon { font-size:15px; flex-shrink:0; }
        .quote-line .quote-text {
            flex:1; min-width:0; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;
            transition:opacity .35s;
        }
        .quote-line .quote-custom-tag {
            font-size:9.5px; font-weight:800; color:#a78bfa; background:rgba(147,51,234,.16);
            border-radius:50px; padding:2px 8px; flex-shrink:0;
        }
        .quote-line .quote-edit-btn {
            background:none; border:none; cursor:pointer; color:#a78bfa;
            font-size:13px; padding:2px 4px; flex-shrink:0;
        }

        /* ══════════════ Sticky control band ══════════════
           Search, counts and filters travel together and stay pinned, so the
           controls are always in reach however far down the stock you are. */
        .control-band {
            position:sticky; top:0; z-index:900;
            margin:0 -16px 16px; padding:11px 16px 9px;
            background:rgba(2,6,23,.94); backdrop-filter:blur(16px);
            border-bottom:1px solid rgba(255,255,255,.07);
        }
        .control-band.stuck { box-shadow:0 10px 30px rgba(0,0,0,.45); }
        .cb-top { display:flex; gap:10px; align-items:center; flex-wrap:wrap; }

        .cb-search {
            flex:1 1 260px; min-width:0; position:relative;
            display:flex; align-items:center; gap:9px;
            background:rgba(15,23,42,.9); border:1px solid rgba(255,255,255,.09);
            border-radius:14px; padding:0 13px; height:46px;
            transition:border-color .2s, box-shadow .2s;
        }
        .cb-search:focus-within { border-color:rgba(147,51,234,.55); box-shadow:0 0 0 3px rgba(147,51,234,.12); }
        .cb-search-icon { font-size:15px; opacity:.7; flex-shrink:0; }
        .cb-search input {
            flex:1; min-width:0; background:none; border:none; outline:none;
            color:#f1f5f9; font-family:inherit; font-size:14.5px;
        }
        .cb-clear {
            display:none; background:rgba(255,255,255,.08); border:none; cursor:pointer;
            color:#94a3b8; width:22px; height:22px; border-radius:50%;
            font-size:11px; line-height:1; flex-shrink:0;
        }
        .cb-search.has-text .cb-clear { display:block; }

        /* Counts as compact pills instead of five big cards, so the layout no
           longer changes shape depending on how many of them exist. */
        .cb-pills { display:flex; gap:7px; flex-wrap:wrap; align-items:center; }
        .pill {
            display:inline-flex; align-items:center; gap:7px;
            height:46px; padding:0 13px; border-radius:14px;
            background:rgba(15,23,42,.9); border:1px solid rgba(255,255,255,.08);
            color:#f1f5f9; text-decoration:none; font-family:inherit; cursor:pointer;
            transition:transform .15s, border-color .2s, background .2s;
        }
        .pill:hover { transform:translateY(-2px); }
        .pill-n { font-size:18px; font-weight:900; line-height:1; }
        .pill-l { font-size:11px; font-weight:700; color:#94a3b8; white-space:nowrap; }
        .pill-green .pill-n  { color:#22c55e; }
        .pill-gold  .pill-n  { color:#eab308; }
        .pill-amber .pill-n  { color:#f59e0b; }
        .pill-red   .pill-n  { color:#ef4444; }
        .pill-locked { cursor:default; opacity:.55; }
        .pill-locked:hover { transform:none; }
        .pill.on { border-color:rgba(147,51,234,.6); background:rgba(147,51,234,.14); }

        /* Filter chips — one scrollable row so it never wraps into a wall */
        .cb-chips {
            display:flex; gap:7px; align-items:center; margin-top:9px;
            overflow-x:auto; scrollbar-width:none; -webkit-overflow-scrolling:touch;
            padding-bottom:2px;
        }
        .cb-chips::-webkit-scrollbar { display:none; }
        .chip {
            flex-shrink:0; height:33px; padding:0 13px; border-radius:50px; cursor:pointer;
            background:rgba(255,255,255,.05); border:1px solid rgba(255,255,255,.09);
            color:#94a3b8; font-family:inherit; font-size:12.5px; font-weight:700;
            display:inline-flex; align-items:center; gap:6px;
            transition:background .2s, color .2s, border-color .2s;
        }
        .chip:hover { background:rgba(255,255,255,.09); color:#e2e8f0; }
        .chip.on { background:#9333ea; border-color:transparent; color:#fff; }
        .chip-n { font-size:10.5px; font-weight:800; opacity:.75; }
        .chip[hidden] { display:none !important; }
        /* who is where (admins) */
        .ww-btn { display:inline-flex; align-items:center; gap:7px; margin:0 0 12px; height:38px; padding:0 14px; border-radius:999px; border:1px solid rgba(45,212,191,.4);
                  background:rgba(45,212,191,.1); color:#ccfbf1; font:inherit; font-size:13px; font-weight:900; cursor:pointer; position:relative; }
        .ww-btn:active { transform:scale(.96); }
        .ww-alert { position:absolute; top:-3px; inset-inline-end:-3px; width:12px; height:12px; border-radius:50%; background:#ef4444; border:2px solid #020617; animation:wwFar 1.4s ease-in-out infinite; }
        .ww-alert[hidden] { display:none; }
        .ww-ov { position:fixed; inset:0; z-index:9150; background:rgba(2,6,23,.8); backdrop-filter:blur(8px); -webkit-backdrop-filter:blur(8px); display:none; align-items:flex-end; justify-content:center; padding:12px; padding-bottom:calc(12px + env(safe-area-inset-bottom)); }
        .ww-ov.on { display:flex; }
        .ww { width:100%; max-width:760px; max-height:calc(100vh - 40px); overflow:auto; border-radius:24px; background:linear-gradient(170deg,#141c35,#0a1122); border:1px solid rgba(45,212,191,.3); box-shadow:0 30px 70px rgba(0,0,0,.55); animation:pkUp .3s cubic-bezier(.22,1,.36,1); }
        .ww-top { position:sticky; top:0; z-index:1; display:flex; align-items:center; gap:8px; padding:14px; background:#111a33; border-bottom:1px solid rgba(255,255,255,.07); }
        .ww-top b { font-size:15px; font-weight:900; } .ww-top small { font-size:11px; color:#94a3b8; font-weight:700; }
        .ww-x { margin-inline-start:auto; width:36px; height:36px; border-radius:11px; border:0; background:rgba(255,255,255,.07); color:#e2e8f0; font-size:15px; cursor:pointer; }
        .ww-n { font-size:12px; font-weight:900; padding:1px 9px; border-radius:999px; background:rgba(45,212,191,.22); color:#99f6e4; font-variant-numeric:tabular-nums; }
        .ww .ww-leg { padding-top:10px; }
        .ww-leg { display:flex; flex-wrap:wrap; gap:6px 14px; padding:0 14px 8px; font-size:11px; font-weight:800; color:#94a3b8; }
        .ww-leg span { display:inline-flex; align-items:center; gap:5px; }
        .ww-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(250px,1fr)); gap:10px; padding:0 12px 12px; }
        .ww-b { border-radius:14px; padding:10px 12px; background:rgba(0,0,0,.25); border:1px solid rgba(255,255,255,.07); }
        .ww-b.empty { opacity:.55; }
        .ww-bh { display:flex; align-items:center; justify-content:space-between; font-size:13.5px; font-weight:900; margin-bottom:4px; }
        .ww-bh span { font-size:11.5px; color:#94a3b8; font-weight:800; }
        .ww-p { display:flex; align-items:center; gap:9px; padding:7px 0; border-top:1px solid rgba(255,255,255,.06); }
        .ww-d { width:11px; height:11px; border-radius:50%; flex-shrink:0; display:inline-block; }
        .ww-d.in { background:#22c55e; box-shadow:0 0 8px #22c55e; } .ww-d.far { background:#ef4444; box-shadow:0 0 8px #ef4444; animation:wwFar 1.4s ease-in-out infinite; }
        .ww-d.unknown { background:#f59e0b; } .ww-d.wait { background:#38bdf8; animation:wwFar 1s ease-in-out infinite; }
        @keyframes wwFar { 50% { opacity:.35; } }
        .ww-p .t { flex:1; min-width:0; }
        .ww-p b { display:block; font-size:13.5px; font-weight:800; }
        .ww-p b em { font-style:normal; font-size:10.5px; font-weight:800; margin-inline-start:5px; padding:1px 7px; border-radius:999px; }
        .ww-p b em.on { background:rgba(34,197,94,.15); color:#86efac; } .ww-p b em.st { background:rgba(239,68,68,.15); color:#fca5a5; }
        .ww-p small { display:block; font-size:11.5px; color:#94a3b8; font-weight:700; margin-top:1px; }
        .ww-ask { height:32px; padding:0 10px; border-radius:9px; border:0; background:linear-gradient(90deg,#0d9488,#0ea5e9); color:#fff; font:inherit; font-size:12px; font-weight:900; cursor:pointer; white-space:nowrap; }
        .ww-ask:disabled { opacity:.5; cursor:default; }
        .ww-none { font-size:12px; color:#64748b; font-weight:700; padding:6px 0 2px; }
        .ww-msg { grid-column:1/-1; text-align:center; color:#94a3b8; font-weight:700; padding:14px; }
        /* branch trust (admins) */
        .duty-bar.plan { border-color:rgba(250,204,21,.55); background:linear-gradient(120deg,rgba(250,204,21,.16),rgba(147,51,234,.12)); }
        .trust { margin:0 0 12px; padding:12px 14px; border-radius:18px; background:rgba(15,23,42,.6); border:1px solid rgba(148,163,184,.18); }
        .tr-h { font-size:13.5px; font-weight:900; color:#e2e8f0; margin-bottom:10px; }
        .tr-h small { font-size:11px; color:#94a3b8; font-weight:700; margin-inline-start:6px; }
        .tr-row { display:flex; gap:10px; overflow-x:auto; padding-bottom:2px; }
        .tr-b { flex:0 0 auto; min-width:86px; display:flex; flex-direction:column; align-items:center; gap:6px; padding:8px 6px; border-radius:14px; border:1px solid transparent; background:none; color:inherit; font:inherit; cursor:pointer; }
        .tr-b.on { background:rgba(255,255,255,.05); border-color:rgba(255,255,255,.12); }
        .tr-ring { --p:0; --c:#22c55e; position:relative; width:58px; height:58px; border-radius:50%; display:grid; place-items:center; background:conic-gradient(var(--c) calc(var(--p) * 1%), rgba(255,255,255,.08) 0); }
        .tr-ring::before { content:''; position:absolute; inset:5px; border-radius:50%; background:#0b1222; }
        .tr-ring b { position:relative; font-size:18px; font-weight:900; font-variant-numeric:tabular-nums; color:var(--c); }
        .tr-b.mid .tr-ring { --c:#f59e0b; } .tr-b.bad .tr-ring { --c:#ef4444; }
        .tr-b.bad .tr-ring { animation:trBad 1.8s ease-in-out infinite; }
        @keyframes trBad { 50% { box-shadow:0 0 0 4px rgba(239,68,68,.25), 0 0 18px rgba(239,68,68,.45); } }
        .tr-n { font-size:12px; font-weight:800; color:#cbd5e1; white-space:nowrap; }
        .tr-why { margin-top:10px; padding:10px 12px; border-radius:12px; background:rgba(0,0,0,.28); border:1px solid rgba(255,255,255,.07); font-size:12.5px; font-weight:700; color:#cbd5e1; }
        .tr-why b { display:block; font-size:13.5px; color:#fff; margin-bottom:4px; }
        .tr-why div { display:flex; gap:10px; padding:3px 0; } .tr-why div i { font-style:normal; color:#fca5a5; font-weight:900; min-width:34px; }
        .tr-why a { display:inline-block; margin-top:8px; color:#c4b5fd; font-weight:800; text-decoration:none; }
        /* my day: streak ring + today's hours + badges */
        .myday { display:flex; align-items:center; gap:14px; margin:0 0 12px; padding:12px 14px; border-radius:18px; text-decoration:none; color:#f1f5f9;
                 background:linear-gradient(120deg,rgba(34,197,94,.10),rgba(147,51,234,.10)); border:1px solid rgba(34,197,94,.28); }
        .myday.gold { background:linear-gradient(120deg,rgba(245,158,11,.14),rgba(147,51,234,.10)); border-color:rgba(245,158,11,.45); }
        .md-ring { --p:0; position:relative; width:62px; height:62px; flex-shrink:0; border-radius:50%; display:grid; place-items:center;
                   background:conic-gradient(#22c55e calc(var(--p) * 1%), rgba(255,255,255,.08) 0); }
        .myday.gold .md-ring { background:conic-gradient(#f59e0b calc(var(--p) * 1%), rgba(255,255,255,.08) 0); }
        .md-ring::before { content:''; position:absolute; inset:5px; border-radius:50%; background:#0b1222; }
        .md-ring span { position:relative; font-size:21px; font-weight:900; line-height:1; font-variant-numeric:tabular-nums; }
        .md-ring small { position:absolute; bottom:-4px; inset-inline-end:-4px; font-size:17px; }
        .md-tx { flex:1; min-width:0; }
        .md-tx b { display:block; font-size:15.5px; font-weight:900; }
        .md-tx > span { display:block; font-size:12.5px; color:#94a3b8; font-weight:700; margin-top:2px; }
        .md-bd { display:flex; flex-wrap:wrap; gap:5px; margin-top:7px; }
        .md-bd i { font-style:normal; font-size:11.5px; font-weight:800; padding:4px 9px; border-radius:999px; background:rgba(250,204,21,.12); border:1px solid rgba(250,204,21,.35); color:#fde68a; }
        .md-bd em { font-style:normal; font-size:11.5px; font-weight:800; padding:4px 9px; border-radius:999px; background:rgba(255,255,255,.05); border:1px dashed rgba(255,255,255,.18); color:#cbd5e1; }
        .myday.party { animation:mdParty 1.6s ease 2; }
        @keyframes mdParty { 30% { box-shadow:0 0 0 3px rgba(250,204,21,.7), 0 0 40px rgba(250,204,21,.45); transform:scale(1.015); } }
        /* attendance board */
        .board { margin:-4px 0 12px; border-radius:16px; background:rgba(15,23,42,.6); border:1px solid rgba(148,163,184,.16); }
        .board summary { list-style:none; cursor:pointer; padding:11px 14px; font-size:13.5px; font-weight:900; display:flex; align-items:center; gap:8px; flex-wrap:wrap; }
        .board summary::-webkit-details-marker { display:none; }
        .board summary i { font-style:normal; margin-inline-start:auto; color:#94a3b8; transition:transform .2s; }
        .board[open] summary i { transform:rotate(180deg); }
        .bd-my { font-size:11.5px; font-weight:800; padding:3px 9px; border-radius:999px; background:rgba(56,189,248,.14); border:1px solid rgba(56,189,248,.35); color:#bae6fd; }
        .bd-list { padding:0 12px 12px; }
        .bd-r { display:flex; align-items:center; gap:10px; padding:8px 6px; border-top:1px solid rgba(255,255,255,.06); font-size:13.5px; }
        .bd-r.me { background:rgba(34,197,94,.08); border-radius:10px; }
        .bd-k { width:26px; text-align:center; font-weight:900; color:#94a3b8; }
        .bd-r b { flex:1; min-width:0; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; font-weight:800; }
        .bd-r b small { color:#86efac; font-weight:800; }
        .bd-v { min-width:44px; text-align:end; font-weight:900; font-variant-numeric:tabular-nums; white-space:nowrap; }
        .bd-v.sh { min-width:62px; color:#7dd3fc; }
        .bd-leg { font-size:11px; color:#94a3b8; font-weight:700; padding-top:8px; border-top:1px solid rgba(255,255,255,.06); }
        /* ▶ replay on the branch map */
        .rp-bar { grid-column:1/-1; display:flex; align-items:center; gap:10px; flex-wrap:wrap; }
        .rp-go { height:40px; padding:0 16px; border-radius:12px; border:0; background:linear-gradient(90deg,#7c3aed,#2563eb); color:#fff; font:inherit; font-size:13.5px; font-weight:900; cursor:pointer; white-space:nowrap; }
        .rp-go:disabled { opacity:.6; }
        .rp-cap { flex:1; min-width:180px; font-size:13.5px; font-weight:800; color:#e2e8f0; min-height:20px; }
        .rp-cap small { color:#94a3b8; font-weight:700; margin-inline-start:6px; }
        .lot.rp-on { border-color:#a78bfa; box-shadow:0 0 0 2px rgba(167,139,250,.5), 0 0 30px rgba(167,139,250,.35); transition:box-shadow .2s, border-color .2s; }
        .lot.rp-gold { border-color:#fbbf24; box-shadow:0 0 0 2px rgba(251,191,36,.55), 0 0 30px rgba(251,191,36,.4); }
        .rp-dot { position:fixed; z-index:1190; width:34px; height:34px; margin:-17px 0 0 -17px; border-radius:11px 11px 8px 8px; border:2px solid #fff; display:grid; place-items:center; font-size:16px; pointer-events:none;
                  box-shadow:0 0 0 4px rgba(255,255,255,.18), 0 10px 26px rgba(0,0,0,.6); }
        /* morning brief */
        .brief-ov { position:fixed; inset:0; z-index:9150; background:rgba(2,6,23,.84); backdrop-filter:blur(10px); -webkit-backdrop-filter:blur(10px); display:none; align-items:center; justify-content:center; padding:18px; }
        .brief-ov.on { display:flex; }
        .brief { width:100%; max-width:420px; text-align:center; border-radius:28px; padding:26px 20px 20px; background:linear-gradient(165deg,#1a2244,#0a1122); border:1px solid rgba(250,204,21,.3); box-shadow:0 30px 80px rgba(0,0,0,.6); animation:pkUp .45s cubic-bezier(.22,1,.36,1); }
        .br-sun { font-size:52px; line-height:1; animation:brSun 4s ease-in-out infinite; }
        @keyframes brSun { 50% { transform:translateY(-5px) rotate(8deg); } }
        .brief h3 { font-size:21px; font-weight:900; margin-top:10px; }
        .brief p { font-size:13.5px; color:#94a3b8; font-weight:700; margin-top:4px; }
        .br-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(105px,1fr)); gap:8px; margin-top:16px; }
        .br-i { background:rgba(0,0,0,.28); border:1px solid rgba(255,255,255,.07); border-radius:16px; padding:11px 6px; }
        .br-i span { font-size:20px; } .br-i b { display:block; font-size:24px; font-weight:900; font-variant-numeric:tabular-nums; line-height:1.2; }
        .br-i small { display:block; font-size:11px; color:#94a3b8; font-weight:800; margin-top:2px; }
        .br-st { margin-top:12px; font-size:13.5px; font-weight:900; color:#fde68a; }
        .brief button { margin-top:16px; width:100%; height:52px; border:0; border-radius:16px; background:linear-gradient(135deg,#16a34a,#22c55e); color:#022c14; font:inherit; font-size:16.5px; font-weight:900; cursor:pointer; }
        /* stock heat */
        .heat-btn { height:38px; padding:0 13px; border-radius:12px; border:1px solid rgba(255,255,255,.1); background:rgba(255,255,255,.05); color:#94a3b8; font:inherit; font-size:12.5px; font-weight:800; cursor:pointer; white-space:nowrap; flex-shrink:0; }
        .heat-btn.on { background:linear-gradient(90deg,#2563eb,#f59e0b,#dc2626); border-color:transparent; color:#fff; }
        .heat-leg { display:flex; align-items:center; gap:10px; margin:0 0 12px; font-size:11.5px; font-weight:800; color:#94a3b8; }
        .heat-leg[hidden] { display:none; }
        .heat-leg i { flex:1; height:8px; border-radius:8px; background:linear-gradient(90deg,hsl(210 80% 50%),hsl(140 70% 45%),hsl(60 85% 50%),hsl(25 90% 50%),hsl(0 85% 50%)); }
        [dir="rtl"] .heat-leg i { transform:scaleX(-1); }
        .inventory-grid.heat .vehicle-card { background:linear-gradient(160deg,hsl(var(--heat,210) 65% 20% / .95),hsl(var(--heat,210) 55% 9% / .97)) !important; border-color:hsl(var(--heat,210) 80% 50% / .65) !important; box-shadow:0 0 0 1px hsl(var(--heat,210) 80% 50% / .15), 0 10px 26px hsl(var(--heat,210) 80% 30% / .25) !important; }
        /* branch map */
        .grp-wrap.map { grid-template-columns:repeat(auto-fill,minmax(280px,1fr)); }
        .lot { border-radius:20px; padding:14px; background:repeating-linear-gradient(90deg,rgba(255,255,255,.025) 0 1px,transparent 1px 40px),linear-gradient(170deg,#111a33,#0a1122); border:1px solid rgba(148,163,184,.18); }
        .lot header { display:flex; align-items:center; justify-content:space-between; gap:8px; }
        .lot header b { font-size:15.5px; font-weight:900; }
        .lot-n { font-size:13px; font-weight:900; padding:3px 11px; border-radius:999px; background:rgba(147,51,234,.25); color:#f3e8ff; font-variant-numeric:tabular-nums; }
        .lot-meta { display:flex; flex-wrap:wrap; gap:6px; margin:8px 0 10px; min-height:22px; }
        .lot-meta i { font-style:normal; font-size:11.5px; font-weight:800; padding:3px 9px; border-radius:999px; background:rgba(255,255,255,.06); color:#cbd5e1; }
        .lot-meta .res { color:#fcd34d; } .lot-meta .old { color:#fca5a5; } .lot-meta .road { color:#7dd3fc; }
        .lot-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(30px,1fr)); gap:9px; }
        .lot-d { position:relative; width:100%; aspect-ratio:1; max-width:38px; border-radius:11px 11px 8px 8px; border:2px solid rgba(255,255,255,.28); background:var(--c,#64748b); cursor:pointer; padding:0;
                 box-shadow:inset 0 -6px 8px rgba(0,0,0,.28), 0 3px 8px rgba(0,0,0,.4); animation:lotIn .45s cubic-bezier(.2,1.5,.4,1) both; animation-delay:calc(var(--i,0) * 18ms); -webkit-tap-highlight-color:transparent; }
        @keyframes lotIn { from { opacity:0; transform:scale(.3); } }
        .lot-d:active { transform:scale(.88); }
        .lot-d.res { border-color:#fbbf24; box-shadow:0 0 0 2px rgba(251,191,36,.35), 0 0 12px rgba(251,191,36,.55), inset 0 -6px 8px rgba(0,0,0,.28); }
        .lot-d.old::after { content:''; position:absolute; inset:-5px; border-radius:14px; border:2px solid #ef4444; animation:lotOld 1.6s ease-out infinite; }
        @keyframes lotOld { from { opacity:.9; transform:scale(.85); } to { opacity:0; transform:scale(1.25); } }
        .lot-d.new::before { content:'✨'; position:absolute; top:-9px; inset-inline-end:-7px; font-size:12px; }
        .lot-d.road { animation:lotRoad 1.4s ease-in-out infinite; border-style:dashed; border-color:#38bdf8; }
        .lot-d.road::before { content:'🚚'; position:absolute; top:-10px; inset-inline-end:-8px; font-size:13px; }
        @keyframes lotRoad { 50% { transform:translateX(5px); } }
        .grp-wrap.heat .lot-d { background:hsl(var(--h,210) 80% 48%); }
        .lot-leg { grid-column:1/-1; display:flex; flex-wrap:wrap; gap:8px 16px; justify-content:center; font-size:11.5px; font-weight:800; color:#94a3b8; padding:4px 0 2px; }
        .lot-leg span { display:inline-flex; align-items:center; gap:7px; }
        .lot-leg .lot-d { width:18px; max-width:18px; border-radius:6px; animation:none; cursor:default; }
        .lot-leg .lot-d.road { animation:none; } .lot-leg .lot-d::before { font-size:9px; top:-7px; }
        @media (prefers-reduced-motion:reduce) { .lot-d, .lot-d.road, .lot-d.old::after, .br-sun, .myday.party { animation:none !important; } }
        /* «يحتاج انتباهك» */
        .att-strip { display:flex; flex-wrap:wrap; align-items:center; gap:8px; margin:0 0 12px; padding:10px 12px; border-radius:16px; background:linear-gradient(120deg,rgba(245,158,11,.10),rgba(15,23,42,.6)); border:1px solid rgba(245,158,11,.3); }
        .att-h { font-size:12.5px; font-weight:900; color:#fcd34d; white-space:nowrap; }
        .att-i { display:inline-flex; align-items:center; gap:6px; border:1px solid rgba(245,158,11,.4); background:rgba(245,158,11,.08); color:#fde68a; font:inherit; font-size:12.5px; font-weight:800; padding:7px 11px; border-radius:999px; cursor:pointer; text-align:start; }
        .att-i b { font-size:14px; color:#fff; font-variant-numeric:tabular-nums; }
        .att-i i { font-style:normal; opacity:.7; }
        .att-i.res { border-color:rgba(168,85,247,.45); background:rgba(168,85,247,.1); color:#e9d5ff; }
        .att-i.on { background:#f59e0b; border-color:#f59e0b; color:#1c1002; } .att-i.on b { color:#1c1002; }
        .att-i.res.on { background:#a855f7; border-color:#a855f7; color:#fff; } .att-i.res.on b { color:#fff; }
        [dir="ltr"] .att-i i { transform:scaleX(-1); }
        /* nothing matches */
        .dash-empty { grid-column:1/-1; display:flex; flex-direction:column; align-items:center; gap:6px; text-align:center; padding:38px 16px; border-radius:20px; border:1px dashed rgba(148,163,184,.25); background:rgba(15,23,42,.5); }
        .dash-empty .de-ic { font-size:40px; opacity:.8; }
        .dash-empty b { font-size:16px; color:#e2e8f0; }
        .dash-empty span { font-size:13px; color:#94a3b8; font-weight:700; }
        .dash-empty button { margin-top:10px; height:44px; padding:0 18px; border-radius:13px; border:1px solid rgba(147,51,234,.5); background:rgba(147,51,234,.18); color:#f3e8ff; font:inherit; font-size:14px; font-weight:800; cursor:pointer; }
        /* a card that just changed (after the page refreshed itself) */
        .vehicle-card.just-changed { animation:justChanged 2.4s ease 2; }
        @keyframes justChanged { 0%,100% { box-shadow:0 0 0 0 rgba(56,189,248,0); } 30% { box-shadow:0 0 0 3px rgba(56,189,248,.8), 0 0 34px rgba(56,189,248,.45); } }
        /* quick look */
        .vc-titles { cursor:pointer; }
        .pk-ov { position:fixed; inset:0; z-index:1200; background:rgba(2,6,23,.8); backdrop-filter:blur(8px); -webkit-backdrop-filter:blur(8px); display:none; align-items:flex-end; justify-content:center; padding:12px; padding-bottom:calc(12px + env(safe-area-inset-bottom)); }
        .pk-ov.on { display:flex; }
        .pk { width:100%; max-width:520px; max-height:calc(100vh - 40px - var(--nt-h, 0px)); transition:max-height .25s ease; overflow:auto; border-radius:26px; padding:10px 18px 18px; background:linear-gradient(170deg,#141c35,#0a1122); border:1px solid rgba(255,255,255,.1); box-shadow:0 30px 70px rgba(0,0,0,.55); animation:pkUp .3s cubic-bezier(.22,1,.36,1); }
        @keyframes pkUp { from { opacity:0; transform:translateY(30px); } }
        .pk-handle { width:44px; height:5px; border-radius:5px; background:rgba(255,255,255,.18); margin:0 auto 12px; }
        .pk-head { display:flex; align-items:flex-start; justify-content:space-between; gap:10px; }
        .pk-head h3 { font-size:19px; font-weight:900; line-height:1.4; }
        .pk-head small { display:block; font-size:12.5px; color:#94a3b8; font-weight:700; margin-top:2px; }
        .pk-x { width:38px; height:38px; flex-shrink:0; border-radius:12px; border:0; background:rgba(255,255,255,.07); color:#e2e8f0; font-size:16px; cursor:pointer; }
        .pk-grid { display:grid; grid-template-columns:1fr 1fr; gap:8px; margin-top:14px; }
        .pk-f { background:rgba(0,0,0,.25); border:1px solid rgba(255,255,255,.06); border-radius:14px; padding:9px 12px; min-width:0; }
        .pk-f.wide { grid-column:1/-1; }
        .pk-f label { display:block; font-size:10.5px; color:#94a3b8; font-weight:800; margin-bottom:3px; }
        .pk-f div { font-size:14.5px; font-weight:800; color:#f1f5f9; overflow-wrap:anywhere; }
        .pk-f .ch { font-family:'Courier New',monospace; color:#a3e635; letter-spacing:.5px; direction:ltr; unicode-bidi:isolate; }
        .pk-h4 { font-size:13px; font-weight:900; color:#cbd5e1; margin:16px 0 8px; }
        .pk-ev { display:flex; justify-content:space-between; gap:10px; padding:8px 0; border-top:1px solid rgba(255,255,255,.06); font-size:13px; }
        .pk-ev b { font-weight:800; color:#e2e8f0; } .pk-ev small { color:#94a3b8; font-weight:700; white-space:nowrap; text-align:end; }
        .pk-ev span { display:block; color:#94a3b8; font-size:11.5px; font-weight:700; margin-top:2px; }
        .pk-acts { margin-top:14px; }
        .pk-acts a { display:flex; align-items:center; justify-content:center; height:48px; border-radius:14px; background:rgba(147,51,234,.2); border:1px solid rgba(147,51,234,.5); color:#f3e8ff; font-weight:800; font-size:14.5px; text-decoration:none; }
        .pk-msg { text-align:center; color:#94a3b8; font-weight:700; padding:26px 0; }
        /* the car's own buttons in its sheet (the same ones its card has, for this person) */
        .pk-do { display:grid; grid-template-columns:1fr 1fr; gap:8px; margin-top:14px; }
        .pk-do form { display:contents; }
        .pk-do a, .pk-do button { display:flex; align-items:center; justify-content:center; gap:6px; width:100%; min-width:0; height:50px; box-sizing:border-box; border-radius:14px; border:1px solid rgba(255,255,255,.12); background:rgba(255,255,255,.06); color:#f1f5f9; font:inherit; font-size:14.5px; font-weight:900; text-decoration:none; cursor:pointer; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
        .pk-do .btn-sell, .pk-do .btn-soldnow { background:linear-gradient(90deg,#16a34a,#22c55e); border-color:transparent; color:#fff; box-shadow:0 8px 20px rgba(34,197,94,.25); }
        .pk-do .btn-reserve { background:rgba(251,191,36,.15); border-color:rgba(251,191,36,.55); color:#fde68a; }
        .pk-do .btn-unreserve { background:rgba(148,163,184,.12); border-color:rgba(148,163,184,.45); color:#e2e8f0; }
        .pk-do .btn-transfer { background:rgba(56,189,248,.13); border-color:rgba(56,189,248,.5); color:#e0f2fe; }
        .pk-do .btn-edit { background:rgba(168,85,247,.14); border-color:rgba(168,85,247,.5); color:#f3e8ff; }
        .pk-do .btn-journey, .pk-do .pk-qr { background:rgba(255,255,255,.05); }
        .pk-do > :only-child, .pk-do > form:only-child button { grid-column:1/-1; }
        .pk-price { display:flex; flex-wrap:wrap; align-items:center; gap:6px 10px; margin-top:12px; padding:10px 12px; border-radius:14px; background:rgba(34,197,94,.08); border:1px solid rgba(34,197,94,.3); font-size:13px; font-weight:800; color:#bbf7d0; }
        .pk-price b { font-size:18px; color:#f0fdf4; }
        .pk-price a { margin-inline-start:auto; color:#86efac; text-decoration:none; font-weight:900; }
        .pk-res { margin-top:10px; padding:9px 12px; border-radius:14px; background:rgba(251,191,36,.08); border:1px solid rgba(251,191,36,.3); font-size:12.5px; font-weight:800; color:#fde68a; }
        /* 🧊 3D only: the yard is the stock view (the cards stay on the page, hidden: the filters, the sheet's buttons and the yard read them) */
        body.inv3d #vwSwitch, body.inv3d #heatBtn, body.inv3d #heatLeg, body.inv3d #sortSel, body.inv3d #invGrid, body.inv3d #grpWrap, body.inv3d #yd2d { display:none !important; }
        .yd-hits { display:flex; gap:6px; overflow-x:auto; padding:8px 12px; background:rgba(15,23,42,.92); border-bottom:1px solid rgba(255,255,255,.06); scrollbar-width:none; }
        .yd-hits::-webkit-scrollbar { display:none; }
        .yd-hits[hidden] { display:none; }
        .yd-hits button { flex:none; max-width:260px; height:40px; padding:0 12px; border-radius:12px; border:1px solid rgba(56,189,248,.4); background:rgba(56,189,248,.1); color:#e0f2fe; font:inherit; font-size:12.5px; font-weight:800; cursor:pointer; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
        .yd-hits button i { display:inline-block; width:10px; height:10px; border-radius:50%; margin-inline-end:6px; vertical-align:-1px; border:1px solid rgba(255,255,255,.35); }
        .yd-hits .msg { color:#94a3b8; font-size:12.5px; font-weight:700; padding:10px 2px; white-space:nowrap; }
        /* 3D only: the yard right under the search (that bar no longer sticks over it), as tall as the screen above
           the bottom bar, its buttons on one row; nothing floats over it while it is on screen */
        body.inv3d #controlBand { position:relative !important; top:auto !important; }
        body.inv3d #controlBand.stuck { box-shadow:none; }
        body.inv3d .section-divider { display:none !important; }
        body.inv3d .yd { margin:2px 0 14px; scroll-margin-top:8px; }
        body.inv3d .yd-stage { height:calc(100vh - var(--yd-above,150px) - var(--yd-nav,76px) - 18px); height:calc(100svh - var(--yd-above,150px) - var(--yd-nav,76px) - 18px); min-height:300px; max-height:760px; }   /* (measured: the filters and buttons over it, the bottom bar) */
        @media (max-width:640px) {
            body.inv3d .yd { margin-left:-6px; margin-right:-6px; border-radius:18px; }
            /* on a phone the yard's buttons are one row (it scrolls sideways) — the map view and 3D only alike */
            .yd .yd-bar { flex-wrap:nowrap; overflow-x:auto; scrollbar-width:none; padding:8px 10px; gap:6px; }
            .yd .yd-bar::-webkit-scrollbar { display:none; }
            .yd .yd-chips, .yd .yd-acts { flex-wrap:nowrap; }
            .yd .yd-bar button { height:36px; flex:none; }
            .yd .yd-acts { order:-1; }   /* ⤢ ▶ ⬇ first, as icons — always in sight */
            .yd .yd-acts .yd-l { display:none; }
            .yd .yd-acts button { min-width:40px; padding:0 10px; font-size:15px; }
            .yd .yd-leg { flex-wrap:nowrap; overflow-x:auto; scrollbar-width:none; white-space:nowrap; }
            .yd .yd-leg::-webkit-scrollbar { display:none; }
            .yd .yd-leg span { flex:none; }
        }
        body.yd-inview #f1c-chat-bubble, body.yd-inview #f1c-bot-say, body.yd-inview #f1c-brief, body.yd-inview .scroll-top { opacity:0 !important; pointer-events:none !important; }
        .chip-sep { flex-shrink:0; width:1px; height:20px; background:rgba(255,255,255,.12); margin:0 3px; }

        @media (max-width:768px) {
            .control-band { padding:10px 14px 8px; margin:0 -16px 12px; }
            .cb-top { gap:8px; }
            .cb-search { flex:1 1 100%; height:44px; }
            /* One scrolling row of counts beats three wrapped rows of them */
            .cb-pills {
                flex-wrap:nowrap; overflow-x:auto; width:100%; gap:6px;
                scrollbar-width:none; -webkit-overflow-scrolling:touch;
            }
            .cb-pills::-webkit-scrollbar { display:none; }
            .pill { height:40px; padding:0 11px; gap:6px; flex-shrink:0; }
            .pill-n { font-size:16px; }
            .pill-l { font-size:10px; }
            .cb-chips { margin-top:8px; }
        }
        .stat-title { font-size:13px; color:#94a3b8; font-weight:600; display:flex; align-items:center; gap:6px; }
        .stat-number { font-size:38px; font-weight:800; margin-top:8px; line-height:1; }
        .stat-green { color:#22c55e; }
        .stat-red { color:#ef4444; }
        .stat-amana { color:#f59e0b; }
        .stat-sub { margin-top:8px; font-size:11px; color:#64748b; }

        /* Section divider */
        .section-divider { display:flex; align-items:center; gap:12px; margin:24px 0 18px; }
        .section-divider h2 { font-size:22px; font-weight:800; white-space:nowrap; }
        .section-divider .divider-line { flex:1; height:1px; background:rgba(255,255,255,.08); }
        .section-count { background:rgba(255,255,255,.06); border:1px solid rgba(255,255,255,.1); padding:4px 12px; border-radius:20px; font-size:13px; font-weight:700; color:#94a3b8; }

        /* Grid */
        .inventory-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(320px,1fr)); gap:18px; }

        /* Vehicle card */
        .vehicle-card { background:rgba(15,23,42,.88); border:1px solid rgba(255,255,255,.08); border-radius:26px; padding:20px; transition:transform .25s,border-color .25s,box-shadow .25s; backdrop-filter:blur(15px); display:flex; flex-direction:column; gap:16px; }
        .vehicle-card:hover { transform:translateY(-4px); border-color:rgba(147,51,234,.4); box-shadow:0 12px 40px rgba(147,51,234,.1); }
        @media (hover:none) { .vehicle-card:hover { transform:none; } }
        /* price + days in stock */
        .card-strip { display:flex; align-items:center; justify-content:space-between; gap:10px; flex-wrap:wrap; margin-top:-4px; }
        .cs-price { display:flex; align-items:baseline; gap:6px; flex-wrap:wrap; }
        .cs-price b { font-size:21px; font-weight:900; color:#4ade80; letter-spacing:.3px; font-variant-numeric:tabular-nums; text-shadow:0 0 18px rgba(74,222,128,.25); }
        .cs-price small { font-size:11px; color:#86efac; font-weight:800; opacity:.8; }
        .cs-price .lbl { font-size:11.5px; font-weight:800; color:#94a3b8; }
        .cs-price .sale-link { flex-basis:100%; font-size:11.5px; font-weight:800; color:#7dd3fc; text-decoration:none; opacity:.9; }
        .cs-price .sale-link:hover { text-decoration:underline; opacity:1; }
        .cs-age { font-size:11.5px; font-weight:800; padding:4px 10px; border-radius:999px; white-space:nowrap; }
        .cs-age.new { background:rgba(34,197,94,.1); color:#86efac; border:1px solid rgba(34,197,94,.25); }
        .cs-age.mid { background:rgba(245,158,11,.12); color:#fcd34d; border:1px solid rgba(245,158,11,.35); }
        .cs-age.old { background:rgba(239,68,68,.13); color:#fca5a5; border:1px solid rgba(239,68,68,.4); box-shadow:0 0 14px rgba(239,68,68,.15); }
        /* sort control */
        .chip-sort { margin-inline-start:auto; height:34px; border-radius:999px; border:1px solid rgba(255,255,255,.12); background:rgba(15,23,42,.9); color:#e2e8f0; font:inherit; font-size:12.5px; font-weight:800; padding:0 12px; cursor:pointer; outline:none; }
        .chip-sort:focus { border-color:rgba(147,51,234,.6); }
        .match-note { font-size:12px; color:#94a3b8; font-weight:700; }
        /* "the stock changed" bar */
        .live-bar { position:fixed; top:calc(12px + env(safe-area-inset-top)); left:50%; z-index:1500; transform:translate(-50%,-140%); transition:transform .45s cubic-bezier(.2,1.3,.3,1);
            display:flex; align-items:center; gap:10px; padding:10px 12px 10px 16px; border-radius:999px; cursor:pointer; border:0; font:inherit; color:#fff; font-size:13.5px; font-weight:800;
            background:linear-gradient(135deg,#7c3aed,#2563eb 60%,#0891b2); box-shadow:0 14px 36px rgba(37,99,235,.45); white-space:nowrap; }
        .live-bar.on { transform:translate(-50%,0); }
        /* ⏱️ confirm transferred cars before the lock */
        .duty-bar { display:flex; align-items:center; gap:12px; margin:0 0 12px; padding:12px 14px; border-radius:16px; text-decoration:none; color:#fff;
            background:linear-gradient(120deg,rgba(220,38,38,.35),rgba(147,51,234,.25)); border:1px solid rgba(248,113,113,.55); box-shadow:0 0 0 0 rgba(239,68,68,.5); animation:dtPulse 2s infinite; }
        @keyframes dtPulse { 70% { box-shadow:0 0 0 12px rgba(239,68,68,0); } 100% { box-shadow:0 0 0 0 rgba(239,68,68,0); } }
        .duty-bar .dt-ic { font-size:24px; }
        .duty-bar.watch { background:linear-gradient(120deg,rgba(234,179,8,.3),rgba(147,51,234,.25)); border-color:rgba(250,204,21,.6); animation:none; }
        .duty-bar.iss { background:linear-gradient(120deg,rgba(220,38,38,.55),rgba(127,29,29,.45)); border-color:rgba(248,113,113,.8); }
        .duty-bar.chk { background:linear-gradient(120deg,rgba(220,38,38,.45),rgba(234,88,12,.3)); }
        .duty-bar .dt-tx { flex:1; min-width:0; font-size:14.5px; font-weight:900; line-height:1.5; }
        .duty-bar small { display:block; font-size:12.5px; font-weight:700; color:#fecaca; }
        .duty-bar small b { font-family:Inter,sans-serif; font-variant-numeric:tabular-nums; color:#fff; font-size:14px; }
        .duty-bar .dt-go { flex-shrink:0; padding:9px 14px; border-radius:12px; background:linear-gradient(90deg,#16a34a,#22c55e); font-size:13.5px; font-weight:900; }
        @media (max-width:560px) { .duty-bar .dt-go { padding:8px 10px; font-size:12.5px; } }
        /* ⚡ happening now + 🟢 online */
        .live-act { display:flex; gap:10px; align-items:stretch; margin:0 0 12px; }
        .live-act[hidden] { display:none; }
        .la-on, .la-feed { display:flex; align-items:center; gap:8px; min-height:44px; padding:6px 12px; border-radius:14px; border:1px solid rgba(255,255,255,.08);
            background:linear-gradient(160deg,rgba(15,23,42,.9),rgba(30,27,75,.6)); color:#e2e8f0; font:inherit; font-size:13px; font-weight:800; }
        .la-on { flex-shrink:0; cursor:pointer; }
        .la-on .dot { width:9px; height:9px; border-radius:50%; background:#22c55e; box-shadow:0 0 10px #22c55e; animation:laPulse 1.6s infinite; }
        @keyframes laPulse { 50% { box-shadow:0 0 2px #22c55e; } }
        .la-av { display:flex; }
        .la-av i { width:26px; height:26px; border-radius:50%; display:grid; place-items:center; font-style:normal; font-size:12px; font-weight:900; color:#fff;
            border:2px solid #0f172a; margin-inline-start:-7px; position:relative; }
        .la-av i:first-child { margin-inline-start:0; }
        .la-av i::after { content:''; position:absolute; bottom:-1px; inset-inline-end:-1px; width:8px; height:8px; border-radius:50%; background:#22c55e; border:2px solid #0f172a; }
        .la-feed { flex:1; min-width:0; cursor:pointer; text-align:start; }
        .la-feed .bolt { font-size:16px; filter:drop-shadow(0 0 6px #facc15); }
        .la-tick { flex:1; min-width:0; overflow:hidden; white-space:nowrap; text-overflow:ellipsis; transition:opacity .35s, transform .35s; }
        .la-tick.out { opacity:0; transform:translateY(-6px); }
        .la-tick small { color:#94a3b8; font-weight:700; margin-inline-start:6px; }
        .la-more { flex-shrink:0; font-size:12px; color:#a5b4fc; }
        .la-new { flex-shrink:0; font-size:11px; font-weight:900; color:#052e16; background:#4ade80; border-radius:999px; padding:2px 8px; }
        .la-ov { position:fixed; inset:0; z-index:1600; background:rgba(2,6,23,.7); backdrop-filter:blur(6px); -webkit-backdrop-filter:blur(6px); display:none; }
        .la-ov.on { display:block; animation:laFade .2s ease; }
        @keyframes laFade { from { opacity:0; } }
        .la-dr { position:absolute; top:0; bottom:0; right:0; width:min(420px,100vw); background:linear-gradient(170deg,#0f172a,#0b1022); border-left:1px solid rgba(255,255,255,.08);
            display:flex; flex-direction:column; animation:laIn .3s cubic-bezier(.22,1,.36,1); }
        @keyframes laIn { from { transform:translateX(100%); } }   /* opens on the right — notifications live on the left */
        .la-dr header { display:flex; align-items:center; justify-content:space-between; padding:16px 18px calc(14px); border-bottom:1px solid rgba(255,255,255,.07); padding-top:calc(16px + env(safe-area-inset-top)); }
        .la-dr header b { font-size:17px; }
        .la-dr header button { width:34px; height:34px; border-radius:50%; border:0; background:rgba(255,255,255,.08); color:#cbd5e1; font-size:15px; cursor:pointer; }
        .la-sec { padding:12px 18px 4px; font-size:12px; font-weight:900; color:#94a3b8; }
        .la-ppl { display:flex; flex-wrap:wrap; gap:6px; padding:0 18px 10px; }
        .la-ppl span { font-size:12.5px; font-weight:800; padding:5px 11px 5px 9px; border-radius:999px; background:rgba(34,197,94,.1); border:1px solid rgba(34,197,94,.3); color:#bbf7d0; }
        .la-ppl span::before { content:'● '; color:#22c55e; }
        .la-list { flex:1; overflow-y:auto; padding:0 12px 18px; }
        .la-it { display:flex; gap:10px; padding:10px 8px; border-radius:12px; text-decoration:none; color:#e2e8f0; }
        .la-it:hover { background:rgba(255,255,255,.04); }
        .la-it.nw { background:rgba(74,222,128,.07); }
        .la-it .t { font-size:13.5px; font-weight:800; line-height:1.5; }
        .la-it .m { font-size:11.5px; color:#94a3b8; font-weight:700; margin-top:2px; }
        .la-empty { padding:24px 18px; color:#94a3b8; font-weight:700; text-align:center; }
        @media (max-width:640px) { .la-on span.lbl { display:none; } .la-av i:nth-child(n+4) { display:none; } .la-more { display:none; } }
        .live-bar .dot { width:9px; height:9px; border-radius:50%; background:#fde047; box-shadow:0 0 10px #fde047; animation:lbBlink 1.2s infinite; }
        .live-bar .go { background:rgba(255,255,255,.18); padding:4px 11px; border-radius:999px; font-size:12px; }
        @keyframes lbBlink { 50% { opacity:.35; } }
        .vehicle-card.sold-card { opacity:.85; border-color:rgba(239,68,68,.15); }
        .vehicle-card.sold-card:hover { border-color:rgba(239,68,68,.4); box-shadow:0 12px 40px rgba(239,68,68,.1); }
        .vehicle-header { display:flex; justify-content:space-between; align-items:flex-start; gap:10px; }
        .vehicle-title { font-size:19px; font-weight:800; line-height:1.3; flex:1; }
        .vehicle-year-badge { font-size:11px; font-weight:700; color:#64748b; background:rgba(255,255,255,.05); padding:3px 8px; border-radius:8px; border:1px solid rgba(255,255,255,.06); white-space:nowrap; margin-top:4px; }
        .status { padding:6px 14px; border-radius:50px; font-size:11px; font-weight:800; white-space:nowrap; flex-shrink:0; }
        .status-available { background:rgba(34,197,94,.15); color:#22c55e; border:1px solid rgba(34,197,94,.25); }
        .status-sold { background:rgba(239,68,68,.15); color:#ef4444; border:1px solid rgba(239,68,68,.25); }
        .status-amana { background:rgba(245,158,11,.15); color:#f59e0b; border:1px solid rgba(245,158,11,.3); }

        /* ── 🔒 محجوزة / Reserved — the golden card ── */
        .status-reserved {
            background:linear-gradient(135deg,rgba(250,204,21,.22),rgba(234,179,8,.16));
            color:#facc15; border:1px solid rgba(250,204,21,.5);
            box-shadow:0 0 12px rgba(250,204,21,.22);
        }
        .vehicle-card.reserved-card {
            border-color:rgba(250,204,21,.55);
            background:
                linear-gradient(135deg,rgba(250,204,21,.07),rgba(234,179,8,.03)),
                rgba(15,23,42,.88);
            box-shadow:0 0 0 1px rgba(250,204,21,.14), 0 10px 34px rgba(234,179,8,.14);
            position:relative; overflow:hidden;
        }
        /* soft golden sheen sweeping across a reserved card */
        .vehicle-card.reserved-card::after {
            content:''; position:absolute; inset:0; pointer-events:none;
            background:linear-gradient(120deg,transparent 35%,rgba(250,204,21,.10) 50%,transparent 65%);
            transform:translateX(-120%);
            animation:goldSweep 5.5s ease-in-out infinite;
        }
        @keyframes goldSweep { 0%,100% { transform:translateX(-120%); } 50% { transform:translateX(120%); } }
        .vehicle-card.reserved-card:hover {
            border-color:rgba(250,204,21,.85);
            box-shadow:0 0 0 1px rgba(250,204,21,.28), 0 16px 46px rgba(234,179,8,.24);
        }
        .vehicle-card.reserved-card .vehicle-title { color:#fde68a; }
        .reserved-meta {
            display:flex; align-items:center; gap:8px; flex-wrap:wrap;
            background:rgba(250,204,21,.08); border:1px solid rgba(250,204,21,.26);
            border-radius:12px; padding:8px 12px; font-size:12px; font-weight:700; color:#fde68a;
        }
        .btn-reserve   { background:linear-gradient(135deg,#eab308,#ca8a04); color:#1c1400; }
        .btn-unreserve { background:rgba(250,204,21,.14); color:#facc15; border:1px solid rgba(250,204,21,.4) !important; }
        .btn-soldnow   { background:linear-gradient(135deg,#dc2626,#b91c1c); }
        .reserve-form  { display:contents; }
        .stat-reserved { color:#facc15; }

        /* flash banner for reserve / cancel */
        .res-flash {
            border-radius:16px; padding:13px 18px; margin-bottom:16px;
            font-weight:700; font-size:14px;
            background:rgba(250,204,21,.1); border:1px solid rgba(250,204,21,.35); color:#fde68a;
        }
        .res-flash.err { background:rgba(239,68,68,.1); border-color:rgba(239,68,68,.35); color:#fca5a5; }

        /* Compact strip styles below */

        /* ── Compact امانة strip (top of page) ── */
        .amana-strip { margin:18px 0 8px; background:rgba(245,158,11,.05); border:1px solid rgba(245,158,11,.25); border-radius:16px; padding:12px 14px; }
        .amana-strip-head { display:flex; align-items:center; gap:10px; margin-bottom:10px; }
        .amana-strip-title { font-size:15px; font-weight:800; color:#f59e0b; }
        .amana-strip-badge { background:rgba(245,158,11,.2); color:#f59e0b; font-weight:800; font-size:12px; min-width:22px; height:22px; display:inline-flex; align-items:center; justify-content:center; border-radius:11px; padding:0 7px; }
        .amana-strip-list { display:flex; flex-direction:column; gap:8px; }

        /* Collapsed by default, so a long consignment list stops pushing the
           stock down the page. The count stays visible on the closed header. */
        .amana-strip { margin:0 0 12px; }
        .amana-strip-head {
            width:100%; cursor:pointer; background:none; border:none;
            font-family:inherit; color:inherit; text-align:start; padding:0; margin:0;
        }
        .amana-caret { margin-inline-start:auto; font-size:12px; color:#94a3b8; transition:transform .25s; }
        .amana-strip.open .amana-caret { transform:rotate(180deg); }
        .amana-strip .amana-strip-list { display:none; }
        .amana-strip.open .amana-strip-list { display:flex; margin-top:10px; animation:amanaIn .25s ease both; }
        @keyframes amanaIn { from { opacity:0; transform:translateY(-6px); } to { opacity:1; transform:none; } }
        .amana-row { display:flex; align-items:center; justify-content:space-between; gap:12px; flex-wrap:wrap; background:rgba(0,0,0,.18); border:1px solid rgba(245,158,11,.18); border-radius:12px; padding:9px 12px; }
        .amana-row-main { display:flex; align-items:center; gap:14px; flex-wrap:wrap; flex:1; min-width:0; }
        .amana-row-car { font-weight:800; font-size:14px; color:#fbbf24; white-space:nowrap; }
        .amana-row-year { font-weight:600; font-size:11px; color:#94a3b8; }
        .amana-row-dealer { font-size:13px; color:#e2e8f0; white-space:nowrap; }
        .amana-row-meta { font-size:12px; color:#94a3b8; white-space:nowrap; }
        .amana-timer-pill { font-size:11px; font-weight:800; padding:3px 9px; border-radius:20px; white-space:nowrap; font-variant-numeric:tabular-nums; letter-spacing:.02em; }
        .amana-timer-pill.t-fresh { background:rgba(34,197,94,.15); color:#4ade80; border:1px solid rgba(34,197,94,.3); }
        .amana-timer-pill.t-warn  { background:rgba(245,158,11,.15); color:#fbbf24; border:1px solid rgba(245,158,11,.35); }
        .amana-timer-pill.t-late  { background:rgba(239,68,68,.15); color:#f87171; border:1px solid rgba(239,68,68,.35); animation:amanaPulse 2s ease-in-out infinite; }
        @keyframes amanaPulse { 0%,100%{opacity:1;} 50%{opacity:.6;} }
        .amana-row-actions { display:flex; gap:6px; flex-shrink:0; }
        .amana-mini-btn { font-size:12px; font-weight:700; padding:6px 12px; border-radius:9px; cursor:pointer; border:1px solid transparent; text-decoration:none; white-space:nowrap; }
        .mini-eye { background:rgba(147,51,234,.15); color:#c084fc; border-color:rgba(147,51,234,.3); }
        .mini-eye:hover { background:rgba(147,51,234,.28); }
        .mini-sold { background:rgba(239,68,68,.15); color:#f87171; border-color:rgba(239,68,68,.3); }
        .mini-sold:hover { background:rgba(239,68,68,.28); }
        .mini-return { background:rgba(34,197,94,.15); color:#22c55e; border-color:rgba(34,197,94,.3); }
        .mini-return:hover { background:rgba(34,197,94,.28); }
        @media (max-width:600px) {
            .amana-row { flex-direction:column; align-items:stretch; }
            .amana-row-main { gap:6px; }
            .amana-row-actions { justify-content:flex-end; }
        }

        /* Return modal */
        .amana-modal-overlay { position:fixed; inset:0; background:rgba(2,6,23,.78); backdrop-filter:blur(6px); z-index:1000; display:none; align-items:center; justify-content:center; padding:20px; }
        .amana-modal-overlay.open { display:flex; }
        .amana-modal { background:#0f172a; border:1px solid rgba(245,158,11,.3); border-radius:24px; padding:28px; width:100%; max-width:420px; box-shadow:0 32px 72px rgba(0,0,0,.6); }
        .amana-modal h3 { color:#f59e0b; font-size:18px; margin-bottom:6px; }
        .amana-modal .modal-car { color:#94a3b8; font-size:14px; margin-bottom:20px; }
        .amana-modal label { display:block; color:#cbd5e1; font-size:13px; font-weight:600; margin-bottom:8px; }
        .amana-modal select { width:100%; padding:14px; border-radius:14px; background:#1e293b; border:1px solid rgba(255,255,255,.1); color:#f1f5f9; font-size:15px; margin-bottom:22px; }
        .amana-modal-actions { display:flex; gap:10px; }
        .amana-modal-actions button { flex:1; padding:14px; border-radius:14px; font-weight:700; font-size:14px; cursor:pointer; border:none; }
        .modal-confirm { background:#22c55e; color:#022c14; }
        .modal-cancel { background:rgba(255,255,255,.08); color:#cbd5e1; }

        /* Info rows */
        .vehicle-info { display:flex; flex-direction:column; gap:0; background:rgba(0,0,0,.15); border-radius:16px; overflow:hidden; border:1px solid rgba(255,255,255,.05); }
        .info-row { display:flex; justify-content:space-between; align-items:center; padding:10px 14px; border-bottom:1px solid rgba(255,255,255,.04); gap:10px; }
        .info-row:last-child { border-bottom:none; }
        .info-label { color:#64748b; font-size:13px; font-weight:600; white-space:nowrap; }
        .info-value { font-weight:700; font-size:14px; text-align:end; word-break:break-word; max-width:60%; }
        .chassis-value { font-family:'Courier New',monospace; font-size:12px; color:#a3e635; letter-spacing:.5px; }

        /* ── on-card QR sticker: tilted like a real windshield sticker.
              Hover peeks it larger; tap opens the full scannable modal.
              Rendered lazily (IntersectionObserver) so big lists stay fast. ── */
        .qr-sticker {
            width:52px; height:52px; flex-shrink:0;
            background:#fff; border-radius:9px; padding:4px;
            transform:rotate(-5deg);
            box-shadow:0 3px 12px rgba(0,0,0,.4);
            cursor:pointer; position:relative; z-index:1;
            transition:transform .25s cubic-bezier(.2,1.4,.4,1), box-shadow .25s;
            line-height:0;
        }
        .qr-sticker:hover {
            transform:rotate(0deg) scale(1.9);
            z-index:40; box-shadow:0 10px 28px rgba(0,0,0,.55);
        }
        .qr-sticker:active { transform:rotate(0deg) scale(1.7); }
        .qr-sticker .qs { width:44px; height:44px; overflow:hidden; border-radius:4px; }
        .qr-sticker .qs img, .qr-sticker .qs canvas { width:100% !important; height:100% !important; display:block; }
        .qr-sticker .qs-wait {
            width:44px; height:44px; border-radius:4px;
            background:repeating-linear-gradient(45deg,#e2e8f0,#e2e8f0 4px,#f8fafc 4px,#f8fafc 8px);
        }

        /* ── per-car QR ── */
        .btn-qr {
            background: rgba(34,197,94,.10); color:#4ade80;
            border:1px solid rgba(34,197,94,.35) !important; cursor:pointer; font-family:inherit;
        }
        .btn-qr:hover { background: rgba(34,197,94,.22); color:#fff; }
        .qr-modal {
            display:none; position:fixed; inset:0; z-index:1200;
            background:rgba(2,6,23,.94); backdrop-filter:blur(6px);
            align-items:center; justify-content:center; padding:18px;
        }
        .qr-modal.show { display:flex; }
        .qr-box {
            width:100%; max-width:360px; background:rgba(15,23,42,.96);
            border:1px solid rgba(255,255,255,.1); border-radius:22px;
            padding:22px; text-align:center;
            animation:qrPop .3s cubic-bezier(.2,1.4,.4,1) both;
        }
        @keyframes qrPop { from{opacity:0; transform:scale(.92);} to{opacity:1; transform:none;} }
        .qr-box .qr-name { font-size:16px; font-weight:900; margin-bottom:2px; }
        .qr-box .qr-ch { font-family:'Courier New',monospace; color:#a3e635; font-size:13px; letter-spacing:1px; margin-bottom:14px; }
        .qr-panel {
            background:#fff; border-radius:16px; padding:14px;
            display:inline-block; line-height:0;
        }
        .qr-box .qr-hint { color:#94a3b8; font-size:12px; margin-top:12px; line-height:1.6; }
        .qr-box .qr-actions { display:flex; gap:10px; margin-top:16px; }
        .qr-box .qr-actions a, .qr-box .qr-actions button {
            flex:1; text-decoration:none; font-weight:800; font-size:13px; cursor:pointer;
            border-radius:12px; padding:12px; font-family:inherit;
        }
        .qr-print { background:linear-gradient(135deg,#22c55e,#16a34a); color:#fff; border:none; }
        .qr-close { background:rgba(255,255,255,.06); color:#f1f5f9; border:1px solid rgba(255,255,255,.1); }
        .info-row-note { background:rgba(217,119,6,.08); align-items:flex-start; }
        .info-row-note .info-label { color:#f59e0b; }
        .note-value { font-weight:600; font-size:13px; line-height:1.5; color:#fcd34d; text-align:end; word-break:break-word; max-width:70%; white-space:pre-wrap; }

        /* Actions */
        .actions { display:grid; grid-template-columns:repeat(2,1fr); gap:8px; }
        .btn { display:flex; align-items:center; justify-content:center; gap:6px; height:44px; border-radius:12px; text-decoration:none; font-weight:700; font-size:13px; color:#fff; transition:transform .2s,opacity .2s,box-shadow .2s; border:none; cursor:pointer; font-family:inherit; }
        .btn:hover { transform:translateY(-2px); opacity:.92; }
        .btn:active { transform:translateY(0); }
        .btn-journey  { background:#2563eb; }
        .btn-edit     { background:#9333ea; }
        .btn-transfer { background:#d97706; }
        .btn-sell     { background:#dc2626; }
        .btn-wa-cust  { background:#16a34a; }
        .btn-wa-deal  { background:#0e7490; }

        /* ── compact WhatsApp row at the card's bottom ── */
        .mini-actions { display:flex; gap:8px; margin-top:-6px; }
        .mini-btn {
            flex:1; display:flex; align-items:center; justify-content:center; gap:5px;
            height:30px; border-radius:999px; font-size:11.5px; font-weight:800;
            font-family:inherit; cursor:pointer; border:none;
            transition:transform .15s, opacity .15s;
        }
        .mini-btn:hover { transform:translateY(-1px); opacity:.92; }
        .mb-cust {
            background:rgba(22,163,74,.14); color:#4ade80;
            border:1px solid rgba(22,163,74,.35);
        }
        .mb-deal {
            background:rgba(14,116,144,.16); color:#67e8f9;
            border:1px solid rgba(14,116,144,.45);
        }
        .mb-locked {
            background:rgba(255,255,255,.04); color:#475569;
            border:1px solid rgba(255,255,255,.06); cursor:default;
        }
        .mb-locked:hover { transform:none; opacity:1; }
        .btn-disabled { background:rgba(55,65,81,.6); cursor:not-allowed; opacity:.5; pointer-events:none; }

        /* Empty state */
        .empty-state { grid-column:1/-1; background:rgba(15,23,42,.88); border:1px solid rgba(255,255,255,.08); border-radius:24px; padding:60px 40px; text-align:center; }
        .empty-state h2 { font-size:22px; font-weight:800; margin-bottom:10px; }
        .empty-state p { color:#64748b; font-size:15px; }

        /* Bottom nav */
        .bottom-nav { position:fixed; bottom:0; left:0; right:0; height:76px; background:rgba(15,23,42,.97); border-top:1px solid rgba(255,255,255,.08); display:flex; justify-content:space-around; align-items:center; z-index:999; backdrop-filter:blur(20px); padding:0 8px; padding-bottom:env(safe-area-inset-bottom); }
        .nav-link { text-decoration:none; color:#64748b; font-size:11px; font-weight:700; text-align:center; transition:color .2s,transform .2s; display:flex; flex-direction:column; align-items:center; gap:4px; padding:8px 6px; border-radius:12px; min-width:58px; }
        .nav-link:hover { color:#fff; transform:translateY(-2px); }
        .nav-active { color:#22c55e !important; }
        .nav-icon { font-size:20px; display:block; }
        .nav-link-disabled { opacity:.3; pointer-events:none; cursor:not-allowed; }
        .nav-link-logout { color:#ef4444 !important; }
        .nav-link-logout:hover { color:#fca5a5 !important; }

        /* "More" button + popup sheet */
        .nav-more-btn { background:none; border:none; cursor:pointer; font-family:inherit; }
        .more-overlay { position:fixed; inset:0; background:rgba(2,6,23,.6); backdrop-filter:blur(3px); z-index:1000; display:none; }
        .more-overlay.open { display:block; }
        .more-sheet {
            position:fixed; bottom:0; left:0; right:0; z-index:1001;
            background:rgba(15,23,42,.99); border-top:1px solid rgba(255,255,255,.1);
            border-radius:22px 22px 0 0; padding:14px 14px calc(20px + env(safe-area-inset-bottom));
            transform:translateY(100%); transition:transform .28s cubic-bezier(.4,0,.2,1);
            box-shadow:0 -12px 40px rgba(0,0,0,.5);
        }
        .more-overlay.open .more-sheet { transform:translateY(0); }
        .more-handle { width:40px; height:4px; background:rgba(255,255,255,.2); border-radius:4px; margin:2px auto 14px; }
        .more-grid { display:grid; grid-template-columns:repeat(3,1fr); gap:10px; }
        .more-item {
            text-decoration:none; color:#cbd5e1; background:rgba(255,255,255,.04);
            border:1px solid rgba(255,255,255,.06); border-radius:16px; padding:16px 8px;
            display:flex; flex-direction:column; align-items:center; gap:8px;
            font-size:12px; font-weight:700; transition:background .2s,transform .15s;
        }
        .more-item:hover, .more-item:active { background:rgba(147,51,234,.15); transform:translateY(-2px); }
        .more-item .mi-icon { font-size:24px; }
        .more-item-logout { color:#f87171; border-color:rgba(239,68,68,.2); background:rgba(239,68,68,.06); }
        .more-item-disabled { opacity:.35; pointer-events:none; }

        /* Scroll top */
        .scroll-top { position:fixed; bottom:96px; inset-inline-end:20px; width:42px; height:42px; background:#9333ea; border:none; border-radius:50%; color:#fff; font-size:18px; cursor:pointer; display:none; align-items:center; justify-content:center; box-shadow:0 4px 20px rgba(147,51,234,.4); z-index:998; transition:opacity .2s; }
        .scroll-top.visible { display:flex; }

        /* Responsive */
        @media (max-width:768px) {
            /* One compact row rather than a stacked block: the header was the
               tallest thing standing between the user and the stock. */
            .header { padding:11px 14px; border-radius:18px; margin-bottom:12px; gap:8px 10px; }
            .header-right { flex-direction:row; align-items:center; gap:8px; }
            .logo { gap:8px; flex-shrink:0; }
            .logo img { width:34px; height:34px; border-radius:9px; }
            .logo-title { font-size:16px; }
            .lang-switch a { padding:5px 8px; font-size:10.5px; }
            .welcome-badge { font-size:11px; line-height:1.35; }
            .stats { grid-template-columns:1fr 1fr; }
            .stats .stat-card:first-child { grid-column:1/-1; }
            .inventory-grid { grid-template-columns:1fr; }
            .vehicle-title { font-size:17px; }
            .info-row { flex-direction:column; align-items:flex-start; gap:3px; }
            .info-value, .note-value { max-width:100%; text-align:start; }
            .actions { grid-template-columns:1fr 1fr; }
            .btn { font-size:12px; height:42px; }
            .quote-banner { padding:14px 18px; gap:10px; }
            .quote-banner .quote-text { font-size:15px; }
            .quote-banner .quote-icon { font-size:22px; }
        }
        @media (max-width:380px) {
            .actions { grid-template-columns:1fr; }
            .btn { height:46px; }
        }
        @media (prefers-reduced-motion: reduce) {
            .som-card, .som-glow, .som-trophy { animation:none !important; opacity:1 !important; transform:none !important; }
        }
    </style>
<style>
/* ═══════════ cards v2: shorter, clearer, one-glance ═══════════ */
.vehicle-card.vc2 { position:relative; gap:12px; padding:16px 16px 14px; border-inline-start:4px solid rgba(255,255,255,.08); }
.vehicle-card.vc2.age-new { border-inline-start-color:#22c55e; }
.vehicle-card.vc2.age-mid { border-inline-start-color:#f59e0b; }
.vehicle-card.vc2.age-old { border-inline-start-color:#ef4444; box-shadow:inset -6px 0 18px -10px rgba(239,68,68,.55); }
html[dir="ltr"] .vehicle-card.vc2.age-old { box-shadow:inset 6px 0 18px -10px rgba(239,68,68,.55); }
.vehicle-card.vc2.reserved-card { border-inline-start-color:#eab308; overflow:visible; }
/* the gold sheen moves inside the card (so the «⋯» menu can stick out of a reserved card) */
.vehicle-card.vc2.reserved-card::after { transform:none; border-radius:inherit; background-size:300% 100%; background-position:120% 0; animation:goldSweep2 5.5s ease-in-out infinite; }
@keyframes goldSweep2 { 0%,100% { background-position:120% 0; } 50% { background-position:-20% 0; } }
/* while a «⋯» menu is open nothing floats over it */
body:has(.vc-more[open]) #f1c-chat-bubble, body:has(.vc-more[open]) #f1c-bot-say, body:has(.vc-more[open]) #f1c-brief, body:has(.vc-more[open]) .scroll-top { opacity:0 !important; pointer-events:none !important; }
.vehicle-card.vc2.is-new { animation:vcNew 2.6s ease-in-out 3; }
@keyframes vcNew { 50% { box-shadow:0 0 0 2px rgba(34,197,94,.55), 0 0 34px rgba(34,197,94,.28); } }
.vc2 .vehicle-header { gap:12px; }
.vc2 .vc-titles { flex:1; min-width:0; }
.vc2 .vehicle-title { font-size:18px; }
.vc2 .vc-sub { display:flex; gap:6px; align-items:center; margin-top:5px; flex-wrap:wrap; }
.vc-new { font-size:11px; font-weight:900; padding:3px 9px; border-radius:999px; background:linear-gradient(90deg,#16a34a,#22c55e); color:#fff; box-shadow:0 0 14px rgba(34,197,94,.45); }
.vc-chips { display:flex; flex-wrap:wrap; gap:6px; }
.vc-chip { display:inline-flex; align-items:center; gap:6px; height:30px; padding:0 11px; border-radius:10px; background:rgba(255,255,255,.045); border:1px solid rgba(255,255,255,.07); font-size:12.5px; font-weight:800; color:#e2e8f0; max-width:100%; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
.vc-chip.vc-ch { font-family:'Courier New',monospace; color:#a3e635; letter-spacing:.4px; font-size:12px; }
.vc-dot { width:13px; height:13px; border-radius:50%; flex-shrink:0; border:1.5px solid rgba(255,255,255,.45); box-shadow:0 0 0 1px rgba(0,0,0,.35); }
.vc-deal { font-size:11px; font-weight:900; padding:3px 9px; border-radius:999px; background:rgba(56,189,248,.12); color:#7dd3fc; border:1px solid rgba(56,189,248,.3); }
.vc-plink { text-decoration:none; font-size:14px; width:28px; height:28px; display:inline-grid; place-items:center; border-radius:8px; background:rgba(255,255,255,.05); border:1px solid rgba(255,255,255,.08); }
.vc-plink:hover { background:rgba(56,189,248,.15); }
.vc-note { font-size:12.5px; font-weight:700; color:#fcd34d; background:rgba(217,119,6,.08); border:1px solid rgba(217,119,6,.22); border-radius:10px; padding:7px 10px; line-height:1.6; white-space:pre-wrap; word-break:break-word; }
/* actions: two big buttons + «⋯» — pinned to the bottom so rows of cards line up */
.vc-acts { display:flex; gap:8px; align-items:stretch; margin-top:auto; }
.vc-acts > .btn, .vc-acts > .reserve-form { flex:1; min-width:0; }
.vc2 .reserve-form { display:block; }
.vc-acts > .reserve-form .btn { width:100%; }
.vc2 .cs-price { align-items:center; }
.vc-acts .btn { height:44px; font-size:13px; }
.vc-more { position:relative; flex:0 0 48px; }
.vehicle-card.vc2:has(.vc-more[open]) { z-index:80; }   /* the open menu stays above the next cards */
.vc-more > summary { list-style:none; height:44px; border-radius:12px; display:grid; place-items:center; cursor:pointer; font-size:22px; font-weight:900; color:#e2e8f0; background:rgba(255,255,255,.06); border:1px solid rgba(255,255,255,.1); user-select:none; }
.vc-more > summary::-webkit-details-marker { display:none; }
.vc-more[open] > summary { background:rgba(147,51,234,.25); border-color:rgba(147,51,234,.6); }
.vc-menu { position:absolute; bottom:calc(100% + 8px); inset-inline-end:0; z-index:60; min-width:220px; padding:8px; border-radius:16px; background:#0b1426; border:1px solid rgba(147,51,234,.45); box-shadow:0 18px 44px rgba(0,0,0,.6); display:flex; flex-direction:column; gap:4px; animation:vcMenu .16s ease-out; }
@keyframes vcMenu { from { opacity:0; transform:translateY(6px); } }
.vc-mhead { font-size:12.5px; font-weight:900; color:#cbd5e1; padding:4px 8px 8px; border-bottom:1px solid rgba(255,255,255,.07); margin-bottom:2px; }
.vc-mhead small { display:block; font-size:11px; color:#64748b; font-weight:700; margin-top:2px; }
.vc-mi { display:flex; align-items:center; gap:10px; width:100%; height:42px; padding:0 12px; border-radius:11px; border:0; background:transparent; color:#e2e8f0; font:inherit; font-size:13.5px; font-weight:800; text-decoration:none; cursor:pointer; text-align:start; }
.vc-mi:hover { background:rgba(255,255,255,.07); }
.vc-menu .reserve-form { margin:0; }
.vc-mi.btn-sell, .vc-mi.btn-soldnow { color:#fca5a5; } .vc-mi.btn-transfer { color:#fcd34d; } .vc-mi.btn-edit { color:#d8b4fe; }
.vc-mi.btn-journey { color:#93c5fd; } .vc-mi.btn-wa-cust { color:#86efac; } .vc-mi.btn-wa-deal { color:#67e8f9; } .vc-mi.btn-reserve, .vc-mi.btn-unreserve { color:#fde68a; }
.vc2 .actions, .vc2 .mini-actions, .vc2 .vehicle-info { display:none; }


/* ═══════════ compact info line: trim · colour · branch · chassis ═══════════ */
.vc2 .vc-line { gap:0; row-gap:4px; align-items:center; margin-top:-4px; }
.vc2 .vc-line .vc-chip { height:auto; padding:0; border:0; background:none; border-radius:0; font-size:12.5px; font-weight:800; color:#cbd5e1; gap:5px; }
.vc2 .vc-line .vc-chip + .vc-chip::before { content:'·'; color:#475569; font-weight:900; margin:0 7px; }
.vc2 .vc-line .vc-c-trim { color:#f1f5f9; }
.vc2 .vc-line .vc-dot { width:10px; height:10px; border-width:1px; }
.vc2 .vc-line .vc-ch { font-family:'Courier New',monospace; font-size:12px; color:#a3e635; letter-spacing:.5px; padding:2px 7px; border-radius:6px; background:rgba(163,230,53,.08); }
.vc2 .vc-line .vc-chip.vc-ch::before { content:none; }
.vc2 .vc-line .vc-ch { margin-inline-start:9px; }
.vc2 .vc-sub .cs-age { font-size:11px; padding:2px 8px; }
.vc2 .card-strip { flex-wrap:nowrap; }
.vc2 .cs-price { flex-wrap:wrap; min-width:0; row-gap:4px; }
.vc-mi.vc-mi-price { color:#7dd3fc; border-top:1px solid rgba(255,255,255,.06); border-radius:0 0 11px 11px; margin-top:2px; }
.vc2 .cs-price .vc-plink { margin-inline-start:auto; flex-shrink:0; }
@media (max-width:420px) { .vc2 .cs-price .lbl { display:none; } }
.vehicle-card.vc2 { gap:10px; padding:13px 14px 12px; }
.vc2 .qr-sticker { width:42px; height:42px; padding:3px; border-radius:8px; }
.vc2 .qr-sticker .qs, .vc2 .qr-sticker .qs-wait { width:36px; height:36px; }
.vc2 .vehicle-title { font-size:16.5px; }
.vc2 .vc-sub { margin-top:3px; }
.vc2 .vehicle-year-badge { font-size:11px; padding:2px 8px; }
.vc2 .status { font-size:11px; padding:4px 10px; }
.vc2 .card-strip { margin-top:0; gap:8px; }
.vc2 .cs-price b { font-size:19px; }
.vc2 .vc-acts .btn { height:42px; }
.vc2 .vc-more > summary { height:42px; }
@media (max-width:768px) { .vc2 .vehicle-title { font-size:15.5px; } .vc2 .vc-line .vc-chip { font-size:12px; } }
/* list view keeps colour + branch only */
.view-list .vc2 .vc-line .vc-chip + .vc-chip::before { margin:0 5px; }


/* ═══════════ bottom bar v2: line icons, raised «إضافة سيارة», active glow ═══════════ */
.bottom-nav.nv2 { height:auto; min-height:70px; padding:6px 6px calc(6px + env(safe-area-inset-bottom)); align-items:flex-end; justify-content:space-around; gap:2px;
  background:linear-gradient(180deg,rgba(15,23,42,.92),rgba(2,6,23,.98)); border-top:1px solid rgba(148,163,184,.12); box-shadow:0 -10px 30px rgba(0,0,0,.35); }
.nv2 .nav-link { flex:1 1 0; min-width:0; gap:4px; padding:6px 2px 4px; border-radius:14px; color:#7c8aa5; font-size:10.5px; font-weight:800; position:relative; -webkit-tap-highlight-color:transparent; transition:color .2s; }
.nv2 .nav-link:hover { transform:none; color:#e2e8f0; }
.nv2 .nav-icon { width:44px; height:30px; display:grid; place-items:center; border-radius:999px; transition:background .25s, transform .25s cubic-bezier(.2,1.6,.4,1); font-size:0; }
.nv2 .nv-svg { width:23px; height:23px; }
.nv2 .nv-lbl { white-space:nowrap; overflow:hidden; text-overflow:ellipsis; max-width:100%; line-height:1.2; }
.nv2 .nav-link.nav-active { color:#4ade80 !important; }
.nv2 .nav-active .nav-icon { background:rgba(34,197,94,.16); box-shadow:0 0 18px rgba(34,197,94,.25); }
.nv2 .nav-active::before { content:''; position:absolute; top:-7px; width:26px; height:3px; border-radius:0 0 4px 4px; background:#22c55e; box-shadow:0 0 12px #22c55e; }
.nv2 .nav-link:active .nav-icon, .nv2 .nav-link.nv-tap .nav-icon { transform:scale(.86); }
/* the main action: a raised round button in the middle */
.nv2 .nv-add { color:#cbd5e1; }
.nv2 .nv-fab { width:54px; height:54px; margin-top:-26px; border-radius:50%; display:grid; place-items:center; color:#fff;
  background:linear-gradient(135deg,#22c55e,#16a34a 55%,#9333ea); border:4px solid #020617;
  box-shadow:0 10px 24px rgba(34,197,94,.35), 0 0 0 1px rgba(255,255,255,.06); transition:transform .25s cubic-bezier(.2,1.6,.4,1), box-shadow .25s; }
.nv2 .nv-fab .nv-svg { width:26px; height:26px; stroke-width:2.6; }
.nv2 .nv-add:hover .nv-fab { box-shadow:0 14px 30px rgba(34,197,94,.5), 0 0 0 1px rgba(255,255,255,.1); }
.nv2 .nv-add:active .nv-fab, .nv2 .nv-add.nv-tap .nv-fab { transform:scale(.9) rotate(90deg); }
@media (min-width:900px) {
  .bottom-nav.nv2 { left:50%; right:auto; transform:translateX(-50%); width:min(640px, calc(100% - 32px)); bottom:14px; border-radius:24px; border:1px solid rgba(148,163,184,.14); padding-bottom:6px; }
  .nv2 .nav-active::before { top:-6px; }
}
@media (prefers-reduced-motion: reduce) { .nv2 .nav-icon, .nv2 .nv-fab { transition:none; } }


/* ═══════════ tiny titles: each detail with a very small label above it ═══════════ */
.vc2 .vc-line { gap:0; row-gap:8px; margin-top:-2px; }
.vc2 .vc-line .vc-chip { display:inline-flex; flex-direction:column; align-items:flex-start; justify-content:flex-start; gap:2px; height:auto; padding:0 11px; margin:0;
  border-inline-start:1px solid rgba(255,255,255,.09); border-radius:0; background:none; overflow:visible; }
.vc2 .vc-line .vc-chip:first-child { padding-inline-start:0; border-inline-start:0; }
.vc2 .vc-line .vc-chip + .vc-chip::before, .vc2 .vc-line .vc-chip.vc-ch::before { content:none; }
.vc2 .vc-line .vc-chip::after { content:attr(data-l); order:-1; font-family:inherit; font-size:9.5px; font-weight:800; color:#64748b; letter-spacing:.2px; line-height:1; }
.vc2 .vc-line .vc-chip .v { display:inline-flex; align-items:center; gap:5px; font-size:12.5px; font-weight:800; color:#e2e8f0; line-height:1.2; white-space:nowrap; }
.vc2 .vc-line .vc-ch { margin:0; padding:0 11px; background:none; }
.vc2 .vc-line .vc-ch .v { font-family:'Courier New',monospace; font-size:12px; color:#a3e635; letter-spacing:.5px; padding:1px 6px; border-radius:5px; background:rgba(163,230,53,.08); }
/* the price: its title small above the number */
.vc2 .cs-price .lbl { flex-basis:100%; font-size:9.5px; font-weight:800; color:#64748b; line-height:1; margin-bottom:-2px; }
@media (max-width:420px) { .vc2 .cs-price .lbl { display:block !important; } .vc2 .vc-line .vc-chip { padding:0 8px; } }
.vc2 .vc-note { padding:6px 10px; font-size:12px; }
/* list view: values only, no titles */
.view-list .vc2 .vc-line .vc-chip::after { content:none; }
.view-list .vc2 .vc-line .vc-chip { border:0; padding:0 4px; }
.view-list .vc2 .cs-price .lbl { display:none !important; }

.vc-pbtn { display:inline-flex; align-items:center; gap:5px; height:28px; padding:0 11px; border-radius:999px; text-decoration:none; font-size:11.5px; font-weight:900; white-space:nowrap;
  color:#7dd3fc; background:rgba(56,189,248,.1); border:1px solid rgba(56,189,248,.35); margin-inline-start:auto; transition:background .2s, transform .15s; }
.vc-pbtn:hover { background:rgba(56,189,248,.2); transform:translateY(-1px); }
.view-list .vc2 .vc-pbtn { display:none; }
/* ═══════════ view switch: cards / list / by model ═══════════ */
.vw-switch { position:relative; display:inline-flex; gap:3px; padding:3px; border-radius:12px; background:rgba(255,255,255,.05); border:1px solid rgba(255,255,255,.08); flex-shrink:0; }
.vw-switch button { position:relative; z-index:1; height:34px; padding:0 14px; border-radius:9px; border:0; background:transparent; color:#94a3b8; font:inherit; font-size:12.5px; font-weight:800; cursor:pointer; white-space:nowrap; transition:color .25s; -webkit-tap-highlight-color:transparent; }
.vw-switch button.on { background:#9333ea; color:#fff; }
/* the purple highlight slides from one choice to the other */
.vw-pill { position:absolute; top:3px; bottom:3px; left:0; width:0; border-radius:9px; background:linear-gradient(135deg,#9333ea,#7c3aed); box-shadow:0 4px 16px rgba(147,51,234,.4); pointer-events:none; z-index:0; opacity:0; transition:transform .34s cubic-bezier(.2,.85,.25,1), width .34s cubic-bezier(.2,.85,.25,1), opacity .2s; }
.vw-switch.has-pill .vw-pill { opacity:1; }
.vw-switch.has-pill button.on { background:transparent; }
.vw-pill.still { transition:none; }
.vw-new { display:inline-block; margin-inline-start:5px; padding:1px 7px; border-radius:999px; background:linear-gradient(90deg,#22c55e,#16a34a); color:#fff; font-size:10px; font-weight:900; line-height:16px; vertical-align:1px; box-shadow:0 0 12px rgba(34,197,94,.55); animation:vwNew 2.2s ease-in-out infinite; }
.vw-new[hidden] { display:none; }
@keyframes vwNew { 50% { box-shadow:0 0 4px rgba(34,197,94,.25); } }
/* the view that opens comes in softly */
.vw-in { animation:vwIn .34s cubic-bezier(.2,.85,.25,1) both; }
@keyframes vwIn { from { opacity:0; } to { opacity:1; } }
#invGrid.vw-in { animation-name:vwInUp; }
@keyframes vwInUp { from { opacity:0; transform:translateY(10px); } to { opacity:1; transform:none; } }
@media (prefers-reduced-motion:reduce) { .vw-in, #invGrid.vw-in, .vw-new { animation:none; } .vw-pill { transition:none; } }
/* list: one line per car */
.inventory-grid.view-list { grid-template-columns:1fr; gap:8px; }
.view-list .vehicle-card.vc2 { flex-direction:row; flex-wrap:wrap; align-items:center; gap:8px 12px; padding:10px 12px; border-radius:16px; }
.view-list .vc2 .qr-sticker, .view-list .vc2 .status, .view-list .vc2 .vc-note, .view-list .vc2 .reserved-meta, .view-list .vc2 .vc-chip:not(.vc-c-color):not(.vc-c-branch), .view-list .vc2 .cs-price .lbl, .view-list .vc2 .vc-plink, .view-list .vc2 .vc-deal { display:none; }
.view-list .vc2 .vehicle-header { flex:1 1 200px; min-width:0; gap:8px; }
.view-list .vc2 .vehicle-title { font-size:15px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.view-list .vc2 .vc-sub { margin-top:2px; }
.view-list .vc2 .vc-chips { flex:0 1 auto; }
.view-list .vc2 .vc-chip { height:26px; font-size:11.5px; padding:0 8px; }
.view-list .vc2 .card-strip { margin:0; flex:0 0 auto; gap:8px; }
.view-list .vc2 .cs-price b { font-size:16px; }
.view-list .vc2 .vc-acts { margin:0; flex:0 0 auto; }
.view-list .vc2 .vc-acts > .btn, .view-list .vc2 .vc-acts > .reserve-form { display:none; }
.view-list .vc2 .vc-more { flex-basis:44px; }
.view-list .vc2 .vc-acts:not(:has(.vc-more)) > :first-child { display:flex; flex:0 0 auto; }
.view-list .vc2 .vc-acts:not(:has(.vc-more)) > :first-child .btn, .view-list .vc2 .vc-acts:not(:has(.vc-more)) > .btn:first-child { padding:0 12px; height:38px; }
/* by model */
.grp-wrap { display:none; grid-template-columns:repeat(auto-fill,minmax(300px,1fr)); gap:12px; }
.grp-wrap.on { display:grid; }
/* 🧊 the 3D yard */
.yd { margin:0 0 14px; border-radius:22px; overflow:hidden; border:1px solid rgba(56,189,248,.25); background:#060a16; box-shadow:0 18px 40px rgba(0,0,0,.35); }
.yd[hidden] { display:none !important; }
.yd-bar { display:flex; flex-wrap:wrap; gap:8px; align-items:center; justify-content:space-between; padding:10px 12px; background:rgba(15,23,42,.92); border-bottom:1px solid rgba(255,255,255,.06); }
.yd-chips, .yd-acts { display:flex; flex-wrap:wrap; gap:6px; }
.yd-bar button { height:34px; padding:0 12px; border-radius:11px; border:1px solid rgba(255,255,255,.1); background:rgba(255,255,255,.05); color:#cbd5e1; font:inherit; font-size:12.5px; font-weight:800; cursor:pointer; white-space:nowrap; }
.yd-bar button[hidden] { display:none; }
.yd-bar button.on { background:rgba(56,189,248,.18); border-color:rgba(56,189,248,.6); color:#e0f2fe; }
.yd-bar button b { margin-inline-start:3px; color:#fff; }
.yd-bar button b:empty { display:none; }
.yd-bar button:disabled { opacity:.5; cursor:default; }
.yd-stage { position:relative; height:min(64vh,560px); min-height:340px; }
.yd-cv { display:block; width:100%; height:100%; outline:none; }
.yd-load { position:absolute; inset:0; display:flex; align-items:center; justify-content:center; gap:10px; color:#94a3b8; font-weight:800; font-size:14px; }
.yd-load[hidden] { display:none; }
.yd-load i { width:22px; height:22px; border-radius:50%; border:3px solid rgba(56,189,248,.25); border-top-color:#38bdf8; animation:ydSpin .8s linear infinite; }
@keyframes ydSpin { to { transform:rotate(360deg); } }
.yd-hint { position:absolute; bottom:10px; inset-inline-start:10px; max-width:calc(100% - 20px); padding:6px 11px; border-radius:999px; background:rgba(2,6,23,.72); color:#cbd5e1; font-size:11.5px; font-weight:700; pointer-events:none; }
.yd-cap { position:absolute; top:12px; left:50%; transform:translateX(-50%); width:max-content; max-width:calc(100% - 24px); display:none; padding:9px 16px; border-radius:16px; background:rgba(2,6,23,.86); border:1px solid rgba(56,189,248,.4); color:#f1f5f9; font-size:13.5px; font-weight:800; text-align:center; pointer-events:none; }
.yd-cap.on { display:block; }
.yd-cap small { display:block; margin-top:2px; color:#94a3b8; font-size:11.5px; font-weight:700; }
.yd-x { position:absolute; top:10px; inset-inline-end:10px; width:42px; height:42px; border-radius:50%; border:1px solid rgba(255,255,255,.18); background:rgba(2,6,23,.75); color:#fff; font-size:17px; cursor:pointer; display:none; }
.yd-leg { display:flex; flex-wrap:wrap; gap:6px 14px; padding:9px 12px; font-size:11.5px; color:#94a3b8; font-weight:700; border-top:1px solid rgba(255,255,255,.05); }
.yd-leg i { display:inline-block; width:10px; height:10px; border-radius:50%; margin-inline-end:6px; vertical-align:-1px; }
.yd.full { position:fixed; inset:0; z-index:1100; margin:0; border-radius:0; border:0; display:flex; flex-direction:column; }
.yd.full .yd-stage { flex:1; height:auto; min-height:0; }
.yd.full .yd-body { flex:1; min-height:0; }
/* 🧊 the names over the cars, and the live notes */
.yd-tags { position:absolute; inset:0; overflow:hidden; pointer-events:none; z-index:2; }
.yd-tag { position:absolute; left:0; top:0; display:none; padding:2px 7px; border-radius:8px; background:rgba(2,6,23,.84); border:1px solid rgba(255,255,255,.2); color:#f1f5f9; font-size:10.5px; font-weight:800; line-height:1.55; white-space:nowrap; unicode-bidi:plaintext; pointer-events:auto; cursor:pointer; box-shadow:0 4px 12px rgba(0,0,0,.4); will-change:transform; -webkit-tap-highlight-color:transparent; }
.yd-tag i { display:inline-block; width:7px; height:7px; border-radius:50%; margin:0 4px; vertical-align:0; box-shadow:0 0 0 1px rgba(255,255,255,.4); }
.yd-tag.res { border-color:rgba(251,191,36,.8); } .yd-tag.old { border-color:rgba(239,68,68,.7); } .yd-tag.new { border-color:rgba(34,211,238,.75); } .yd-tag.road { border-color:rgba(56,189,248,.75); }
.yd-tag.sel { background:#0284c7; border-color:#fff; color:#fff; z-index:3; }
.yd-ev { position:absolute; left:0; top:0; z-index:4; max-width:min(80%,310px); padding:8px 12px; border-radius:14px; background:rgba(2,6,23,.93); border:1px solid rgba(56,189,248,.6); color:#f1f5f9; pointer-events:none; opacity:0; transition:opacity .35s; box-shadow:0 10px 28px rgba(0,0,0,.55); }
.yd-ev.on { opacity:1; }
.yd-ev b { display:block; font-size:12.5px; font-weight:900; line-height:1.5; }
.yd-ev span { display:block; margin-top:2px; font-size:11.5px; font-weight:800; color:#cbd5e1; }
.yd-ev small { display:block; margin-top:2px; font-size:10.5px; font-weight:700; color:#94a3b8; }
.yd-ev.k-sold { border-color:rgba(34,197,94,.75); } .yd-ev.k-add { border-color:rgba(167,139,250,.75); } .yd-ev.k-res { border-color:rgba(251,191,36,.8); } .yd-ev.k-unres { border-color:rgba(148,163,184,.6); }
/* 🧊 3D only: the branch and make filters over the yard */
.ydf { display:none; padding:10px 12px 4px; background:rgba(15,23,42,.94); border-bottom:1px solid rgba(255,255,255,.06); }
body.inv3d .ydf:not(:empty) { display:block; }
.ydf-row { display:flex; gap:6px; align-items:center; overflow-x:auto; scrollbar-width:none; padding-bottom:6px; }
.ydf-row::-webkit-scrollbar { display:none; }
.ydf-l { flex:none; font-size:15px; padding-inline-end:2px; }
.ydf-row button { flex:none; height:34px; padding:0 12px; border-radius:999px; border:1px solid rgba(255,255,255,.12); background:rgba(255,255,255,.05); color:#e2e8f0; font:inherit; font-size:12.5px; font-weight:800; cursor:pointer; white-space:nowrap; }
.ydf-row button.on { background:linear-gradient(90deg,#0369a1,#4338ca); border-color:transparent; color:#fff; }
.ydf-row button b { margin-inline-start:6px; font-size:11px; opacity:.85; }
body.inv3d #cbChips { display:none !important; }
/* 🧊 a branch's cars, on the left of the yard */
.yd-body { position:relative; }
.yd-side { position:absolute; left:0; top:0; bottom:0; z-index:6; width:min(46%,300px); display:flex; flex-direction:column; min-height:0; background:rgba(8,13,28,.95); border-right:1px solid rgba(56,189,248,.3); box-shadow:12px 0 30px rgba(0,0,0,.35); animation:ydSide .25s ease-out; }
.yd-side[hidden] { display:none; }
@keyframes ydSide { from { opacity:0; transform:translateX(-14px); } }
.yd-side header { display:flex; align-items:center; gap:8px; padding:10px 10px 8px; border-bottom:1px solid rgba(255,255,255,.07); }
.yd-side header span { flex:1; min-width:0; }
.yd-side header b { display:-webkit-box; -webkit-line-clamp:2; -webkit-box-orient:vertical; font-size:14px; font-weight:900; line-height:1.35; color:#f8fafc; overflow:hidden; overflow-wrap:anywhere; }
.yd-side header small { display:block; font-size:11px; font-weight:700; color:#94a3b8; }
.yd-side header button { flex:none; width:34px; height:34px; border-radius:10px; border:0; background:rgba(255,255,255,.08); color:#e2e8f0; font-size:14px; cursor:pointer; }
.yd-list { flex:1; min-height:0; overflow:auto; padding:6px; overscroll-behavior:contain; -webkit-overflow-scrolling:touch; }
.yd-row { display:flex; align-items:center; gap:8px; width:100%; padding:9px 8px; margin-bottom:5px; border-radius:12px; border:1px solid rgba(255,255,255,.07); background:rgba(255,255,255,.03); color:#e2e8f0; font:inherit; text-align:start; cursor:pointer; }
.yd-row.on { border-color:rgba(56,189,248,.75); background:rgba(56,189,248,.12); }
.yd-row.on i { background:#0284c7; border-color:#fff !important; }
.yd-row i { flex:none; width:24px; height:24px; box-sizing:border-box; border-radius:50%; border:2.5px solid #64748b; background:#0b1222; box-shadow:0 0 0 1px rgba(255,255,255,.22); color:#fff; font-style:normal; font-size:11px; font-weight:900; line-height:19px; text-align:center; }
.yd-num { position:absolute; left:0; top:0; display:none; width:18px; height:18px; box-sizing:border-box; border-radius:50%; border:2.5px solid #64748b; background:#0b1222; color:#fff; font-size:10px; font-weight:900; line-height:13px; text-align:center; pointer-events:auto; cursor:pointer; box-shadow:0 0 0 1px rgba(255,255,255,.3), 0 3px 10px rgba(0,0,0,.5); will-change:transform; -webkit-tap-highlight-color:transparent; }
.yd-tags.sm .yd-num { width:14px; height:14px; border-width:2px; font-size:8.5px; line-height:10px; }   /* the cars small on the screen: smaller numbers, all of them in sight */
.yd-ev.mini { padding:6px 10px; } .yd-ev.mini span, .yd-ev.mini small { display:none; } .yd-ev.mini b { font-size:11.5px; }   /* little room beside a branch's list: one line */
.yd-num.sel { z-index:3; background:#0284c7; border-color:#fff !important; box-shadow:0 0 0 3px rgba(56,189,248,.45), 0 3px 12px rgba(0,0,0,.55); }
.yd-tag u { display:inline-block; min-width:15px; height:15px; margin-inline-end:4px; padding:0 3px; box-sizing:border-box; border-radius:8px; background:#fff; color:#0b1222; font-size:10px; font-weight:900; line-height:15px; text-align:center; text-decoration:none; vertical-align:1px; }
.yd-tag u:empty { display:none; }
.yd.yd-side-on .yd-hint { display:none; }
.yd-row span { flex:1; min-width:0; }
.yd-row b { display:-webkit-box; -webkit-line-clamp:2; -webkit-box-orient:vertical; font-size:12.5px; font-weight:900; line-height:1.35; overflow:hidden; overflow-wrap:anywhere; }
.yd-row small { display:block; margin-top:1px; font-size:10.5px; font-weight:700; line-height:1.45; color:#94a3b8; }   /* (whole: cut short, «منذ 35 يوماً» could read «منذ 5») */
.yd-row em { flex:none; font-style:normal; font-size:13px; }
.yd-row small.ch { color:#94a3b8; }
.yd-row small.ch bdi { font-family:Inter,ui-monospace,monospace; color:#a3e635; font-weight:800; letter-spacing:.2px; overflow-wrap:anywhere; }   /* whole on its line; a very narrow phone wraps it rather than cut it off */
.yd-row small.nt { margin-top:3px; padding:3px 6px; border-radius:7px; background:rgba(251,191,36,.09); color:#fde68a; display:-webkit-box; -webkit-line-clamp:3; -webkit-box-orient:vertical; overflow:hidden; overflow-wrap:anywhere; }
.yd-ev small.ch bdi { font-family:Inter,ui-monospace,monospace; color:#a3e635; font-weight:800; letter-spacing:.3px; white-space:nowrap; }
.yd-list .none { padding:18px 8px; text-align:center; color:#94a3b8; font-size:12.5px; font-weight:700; }
@media (max-width:640px) { .yd-side { width:47%; } .yd-row { padding:8px 6px; gap:6px; } .yd-row small.ch span { display:none; } .yd-row small.ch bdi { font-size:10px; letter-spacing:0; } }   /* a phone: the green number alone (the cards show it so) */
.yd.full .yd-x { display:block; }
.yd.full .yd-cap { top:62px; }
body.yd-on-full { overflow:hidden; }
body.yd-on-full #f1c-chat-bubble, body.yd-on-full .np-tab { display:none !important; }
.inventory-grid.view-groups { display:none; }
.grp { text-align:start; padding:14px; border-radius:18px; background:rgba(15,23,42,.88); border:1px solid rgba(255,255,255,.08); cursor:pointer; font:inherit; color:#f1f5f9; display:flex; flex-direction:column; gap:10px; transition:border-color .2s, transform .2s; }
.grp:hover { border-color:rgba(147,51,234,.5); transform:translateY(-2px); }
.grp-top { display:flex; justify-content:space-between; align-items:center; gap:10px; }
.grp-t { font-size:15.5px; font-weight:900; } .grp-t small { color:#94a3b8; font-weight:800; font-size:12px; margin-inline-start:6px; }
.grp-n { font-size:22px; font-weight:900; color:#a78bfa; min-width:44px; text-align:center; padding:2px 10px; border-radius:12px; background:rgba(147,51,234,.12); }
.grp-row { display:flex; flex-wrap:wrap; gap:6px; }
.grp-c, .grp-b { display:inline-flex; align-items:center; gap:5px; height:26px; padding:0 9px; border-radius:8px; font-size:11.5px; font-weight:800; background:rgba(255,255,255,.045); border:1px solid rgba(255,255,255,.07); }
.grp-meta { display:flex; gap:8px; flex-wrap:wrap; font-size:11.5px; font-weight:800; color:#94a3b8; }
.grp-meta .old { color:#fca5a5; } .grp-meta .res { color:#fde68a; }

/* ═══════════ phone: counts as one tidy row of equal boxes ═══════════ */
@media (max-width:768px) {
    .section-divider { flex-wrap:wrap; }
    .vw-switch { order:5; width:100%; }
    .vw-switch button { flex:1; }
    .cb-pills { display:grid !important; grid-auto-flow:column; grid-auto-columns:minmax(0,1fr); overflow:visible !important; gap:5px !important; }
    .pill { flex-direction:column; justify-content:center; gap:2px !important; height:50px !important; padding:0 4px !important; min-width:0; }
    .pill-n { font-size:16px !important; }
    .pill-l { font-size:9.5px !important; white-space:normal !important; text-align:center; line-height:1.15; overflow:hidden; display:-webkit-box; -webkit-line-clamp:2; -webkit-box-orient:vertical; }
    .vehicle-card.vc2 { padding:14px 13px 12px; }
    .vc2 .vehicle-title { font-size:16.5px; }
    .view-list .vc2 .vc-chips { flex-basis:100%; order:3; }
}

/* ═══════════ one pop-up at a time; the robot steps aside while scrolling ═══════════ */
#f1c-chat-bubble { transition:scale .3s ease, translate .3s ease, opacity .3s ease; }
body.dash-scrolling #f1c-chat-bubble { scale:.62; translate:0 26px; opacity:.55; }
body.dash-scrolling #f1c-bot-say, body.dash-scrolling #f1c-brief,
body.pop-busy #f1c-bot-say, body.pop-busy #f1c-brief { opacity:0 !important; pointer-events:none !important; transition:opacity .2s; }
body:has(#npCard.on) #f1c-chat-bubble { opacity:0; pointer-events:none; }
</style>
</head>

<body>

<!-- ═══ ambient 4D background — decorative, sits BEHIND all content ═══ -->
<style>
.f1c-amb{position:fixed;inset:0;pointer-events:none;z-index:-1}
.f1c-amb-grid{background-image:
   linear-gradient(rgba(148,163,184,.045) 1px,transparent 1px),
   linear-gradient(90deg,rgba(148,163,184,.045) 1px,transparent 1px);
   background-size:56px 56px;
   -webkit-mask-image:radial-gradient(circle at 50% 26%,#000,transparent 80%);
           mask-image:radial-gradient(circle at 50% 26%,#000,transparent 80%);
   will-change:transform}
.f1c-amb-orb{position:fixed;border-radius:50%;filter:blur(95px);z-index:-1;pointer-events:none;will-change:transform}
.f1c-amb-g{width:520px;height:520px;top:-170px;left:-150px;background:radial-gradient(circle,rgba(34,197,94,.16),transparent 68%)}
.f1c-amb-p{width:560px;height:560px;bottom:-200px;right:-160px;background:radial-gradient(circle,rgba(147,51,234,.16),transparent 68%)}
</style>
<canvas id="f1c-amb-stars" class="f1c-amb" aria-hidden="true"></canvas>
<div class="f1c-amb f1c-amb-grid" id="f1c-amb-grid" aria-hidden="true"></div>
<div class="f1c-amb-orb f1c-amb-g" id="f1c-amb-o1" aria-hidden="true"></div>
<div class="f1c-amb-orb f1c-amb-p" id="f1c-amb-o2" aria-hidden="true"></div>
<script>
/* the phone's back button (or the iPhone's swipe back) closes what is open over the page — a car's sheet, the
   branch's list, the full screen yard, the QR, «المزيد» — instead of leaving the page; the page itself is left only
   when nothing is open. Each one opened adds a step to the history; closed by its own ✕, its step is taken back. */
window.F1Back = (function () {
    var stack = [], seq = 0, leaving = null;
    var depth = function () { var s = history.state; return s && s.f1ov ? +s.d || 0 : 0; };   // how many of these steps the history is on
    try { if (depth()) history.replaceState(null, ''); } catch (e) {}   // (a reload with something open: nothing is open now)
    window.addEventListener('popstate', function (e) {
        var n = e.state && e.state.f1ov ? +e.state.f1n || 0 : 0;
        while (stack.length && stack[stack.length - 1].n > n) { var it = stack.pop(); try { it.close(); } catch (x) {} }
        if (leaving && !depth()) { var go = leaving; leaving = null; go(); }
    });
    return {
        open: function (name, close) {
            for (var i = 0; i < stack.length; i++) if (stack[i].name === name) return;
            var it = { name: name, close: close, n: ++seq };
            try { history.pushState({ f1ov: name, f1n: it.n, d: depth() + 1 }, ''); stack.push(it); } catch (e) {}
        },
        shut: function (name) {
            for (var i = stack.length - 1; i >= 0; i--) if (stack[i].name === name) {
                var it = stack.splice(i, 1)[0];
                try { if (!leaving && history.state && history.state.f1n === it.n) history.back(); } catch (e) {}   // its step in the history goes with it
                return;
            }
        },
        top: function () { return stack.length ? stack[stack.length - 1].name : ''; },
        /* leaving the page from over something open (a sheet's «sell», a link in «المزيد»…): its steps are taken back
           first, so «back» on the next page comes straight to the dashboard — not to an empty step of it */
        leave: function (go) {
            var d = depth();
            if (leaving) return;
            if (!d) { go(); return; }
            leaving = go;
            try { history.go(-d); } catch (e) { leaving = null; go(); return; }
            setTimeout(function () { if (leaving === go) { leaving = null; go(); } }, 700);   // (no word from the history: on anyway)
        }
    };
})();
/* a link or a form inside something open: through F1Back.leave (on window: after every other handler, so a «cancel?» that says no still stops it) */
function f1BackLink(e) {
    if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
    var a = e.target.closest ? e.target.closest('a[href]') : null; if (!a || (a.target && a.target !== '_self') || a.hasAttribute('download')) return;
    var raw = a.getAttribute('href') || '';
    if (!raw || raw.charAt(0) === '#' || !/^https?:/.test(a.href) || a.origin !== location.origin) return;
    if (!history.state || !history.state.f1ov) return;
    e.preventDefault(); var url = a.href; F1Back.leave(function () { location.href = url; });
}
window.addEventListener('click', f1BackLink);
window.addEventListener('submit', function (e) {
    var f = e.target, sub = e.submitter;
    if (e.defaultPrevented || !f || f.tagName !== 'FORM' || (f.target && f.target !== '_self') || !history.state || !history.state.f1ov) return;
    if (sub === undefined && f.querySelector('button[name], input[type=submit][name]')) return;   // (an old browser that does not say which button: sent as it is)
    e.preventDefault();
    F1Back.leave(function () {
        if (sub && sub.name) { var h = document.createElement('input'); h.type = 'hidden'; h.name = sub.name; h.value = sub.value; f.appendChild(h); }
        if (sub && sub.hasAttribute('formaction')) f.action = sub.formAction;
        if (sub && sub.hasAttribute('formmethod')) f.method = sub.formMethod;
        HTMLFormElement.prototype.submit.call(f);
    });
});
</script>
<script>
(function(){
  var grid=document.getElementById('f1c-amb-grid'),o1=document.getElementById('f1c-amb-o1'),o2=document.getElementById('f1c-amb-o2');
  var tx=0,ty=0;
  addEventListener('pointermove',function(e){
    var gx=e.clientX/innerWidth-.5, gy=e.clientY/innerHeight-.5; tx=gx; ty=gy;
    if(grid) grid.style.transform='translate('+(gx*-22)+'px,'+(gy*-22)+'px)';
    if(o1) o1.style.transform='translate('+(gx*30)+'px,'+(gy*30)+'px)';
    if(o2) o2.style.transform='translate('+(gx*-34)+'px,'+(gy*-34)+'px)';
  },{passive:true});
  var cv=document.getElementById('f1c-amb-stars'); if(!cv) return;
  var cx=cv.getContext('2d'), stars=[];
  function resize(){cv.width=innerWidth;cv.height=innerHeight;
    stars=Array.from({length:Math.min(innerWidth<600?45:90,Math.round(innerWidth/14))},function(){
      return {x:Math.random()*cv.width,y:Math.random()*cv.height,z:Math.random(),r:Math.random()*1.3+.3};});}
  resize(); addEventListener('resize',resize,{passive:true});
  var reduce=matchMedia('(prefers-reduced-motion:reduce)').matches;
  var last=0;
  (function draw(now){
    requestAnimationFrame(draw);
    if(document.hidden||now-last<33) return;   /* ~30 fps is plenty for drifting stars */
    last=now;
    cx.clearRect(0,0,cv.width,cv.height);
    for(var i=0;i<stars.length;i++){var s=stars[i];
      if(!reduce){s.y+=s.z*.18; if(s.y>cv.height){s.y=0; s.x=Math.random()*cv.width;}}
      var px=s.x+tx*s.z*26, py=s.y+ty*s.z*26;
      cx.globalAlpha=.25+s.z*.45;
      cx.fillStyle=s.z>.7?'#4ade80':(s.z>.4?'#a855f7':'#cbd5e1');
      cx.beginPath(); cx.arc(px,py,s.r,0,6.28); cx.fill();
    }
    cx.globalAlpha=1;
  })(0);
})();
</script>

<div class="container">

    <!-- Header -->
    <div class="header">
        <div class="logo">
            <img src="logo.png" alt="First1Car Logo">
            <div class="logo-title">
                <span class="logo-green">First</span><span class="logo-purple">1</span>Car
            </div>
        </div>
        <div class="header-right">
            <div class="lang-switch">
                <a href="?lang=ar<?= !empty($search) ? '&search=' . urlencode($search) : '' ?>"
                   class="<?= $lang === 'ar' ? 'lang-active' : '' ?>">🇪🇬 العربية</a>
                <a href="?lang=en<?= !empty($search) ? '&search=' . urlencode($search) : '' ?>"
                   class="<?= $lang === 'en' ? 'lang-active' : '' ?>">🇺🇸 English</a>
            </div>
            <div class="welcome-badge">
                <span><?= htmlspecialchars($_SESSION['username']) ?></span>
                <span class="role-badge"><?= htmlspecialchars(roleLabel($_SESSION['role'], $lang)) ?></span>
            </div>
        </div>
    </div>

    <?php if (isset($_GET['reserved'])): ?>
        <div class="res-flash">🔒 <?= $t[$lang]['flash_reserved'] ?></div>
    <?php elseif (isset($_GET['unreserved'])): ?>
        <div class="res-flash"><?= $t[$lang]['flash_unreserved'] ?></div>
    <?php elseif (isset($_GET['res_err'])): ?>
        <div class="res-flash err"><?= $t[$lang]['flash_res_err'] ?></div>
    <?php endif; ?>

    <?php if (isset($_GET['denied'])): ?>
    <!-- Shown when a page redirects here because a permission is missing -->
    <div style="background:rgba(239,68,68,.1);border:1px solid rgba(239,68,68,.35);color:#fca5a5;
                border-radius:16px;padding:13px 18px;margin-bottom:16px;font-weight:700;font-size:14px;">
        🔒 <?= $lang === 'ar' ? 'ليست لديك صلاحية للوصول لهذه الصفحة' : 'You don\'t have permission to access that page' ?>
    </div>
    <?php endif; ?>

    <?php
    // ⏱️ my countdown to confirm transferred cars («استلمت») — before the system locks
    $myDuty = [];
    if (is_file(__DIR__ . '/notify_smart.php')) { try { require_once __DIR__ . '/notify_smart.php'; $myDuty = smart_my_duties($pdo, (int)$_SESSION['user_id']); } catch (Throwable $e) {} }
    if ($myDuty): $dSecs = max(0, (int)$myDuty[0]['secs']); $dLock = transfer_rules($pdo)['lock'] && ($_SESSION['role'] ?? '') !== 'admin'; ?>
    <a class="duty-bar" href="transfer_receive.php?lang=<?= $lang ?>" id="dutyBar" data-secs="<?= $dSecs ?>">
        <span class="dt-ic">⏱️</span>
        <span class="dt-tx"><?= $lang === 'ar' ? 'مطلوب منك تأكيد استلام ' . count($myDuty) . (count($myDuty) === 1 ? ' سيارة' : ' سيارات') . ' وصلت إلى فرعك' : 'Confirm ' . count($myDuty) . ' car(s) that reached your branch' ?>
            <small><?= $dLock ? ($lang === 'ar' ? 'الوقت المتبقي ' : 'Time left ') : ($lang === 'ar' ? 'الوقت المتبقي ' : 'Time left ') ?><b id="dutyT">—</b><?= $dLock ? ($lang === 'ar' ? ' — بعدها يتوقف النظام' : ' before your system locks') : '' ?></small></span>
        <span class="dt-go">✅ <?= $lang === 'ar' ? 'تأكيد الآن' : 'Confirm now' ?></span>
    </a>
    <?php endif; ?>
    <?php $openIss = (function_exists('smart_open_issues') && in_array($_SESSION['role'] ?? '', ['admin', 'manager'], true)) ? smart_open_issues($pdo) : [];
    if ($openIss): ?>
    <a class="duty-bar iss" href="transfer_receive.php?lang=<?= $lang ?>#issues" data-secs="0">
        <span class="dt-ic">❗</span>
        <span class="dt-tx"><?= $lang === 'ar' ? (count($openIss) === 1 ? 'سيارة منقولة أُبلغ أنها لم تصل' : count($openIss) . ' سيارات منقولة أُبلغ أنها لم تصل') : count($openIss) . ' transferred car(s) reported as not arrived' ?>
            <small><?= htmlspecialchars(implode(' · ', array_map(fn($i) => trim($i['brand'] . ' ' . $i['model']) . ' (' . $i['chassis'] . ')', array_slice($openIss, 0, 3)))) ?></small></span>
        <span class="dt-go">🛠️ <?= $lang === 'ar' ? 'اتخاذ قرار' : 'Decide' ?></span>
    </a>
    <?php endif; ?>
    <?php $watchChk = function_exists('smart_checks_watching') ? smart_checks_watching($pdo, (int)$_SESSION['user_id']) : [];
    foreach ($watchChk as $wc): [$wT, $wM, , $wX] = smart_check_counts($pdo, (int)$wc['id']); ?>
    <a class="duty-bar watch" href="stock_check.php?lang=<?= $lang ?>&id=<?= (int)$wc['id'] ?>" data-secs="<?= max(0, (int)$wc['secs']) ?>">
        <span class="dt-ic">📋</span>
        <span class="dt-tx"><?= $lang === 'ar' ? 'جرد جارٍ الآن: فرع ' . htmlspecialchars(push_branch_label($pdo, (string)$wc['branch'], 'ar')) . ' — المكلَّف: ' . htmlspecialchars(implode('، ', smart_check_users($pdo, (int)$wc['id']))) : 'Stock check running: ' . htmlspecialchars((string)$wc['branch']) . ' — ' . htmlspecialchars(implode(', ', smart_check_users($pdo, (int)$wc['id']))) ?>
            <small><?= $lang === 'ar' ? 'تمت مراجعة ' . $wM . ' من أصل ' . $wT . ($wX ? ' · ❌ غير موجودة ' . $wX : '') . ' · ' . ($wc['status'] === 'expired' ? 'انتهى الوقت' : 'متبقٍّ ') : $wM . ' of ' . $wT . ' checked · ' . ($wc['status'] === 'expired' ? 'time is up' : 'left ') ?><?php if ($wc['status'] !== 'expired'): ?><b class="dt-t">—</b><?= (int)$wc['lock_on'] ? ($lang === 'ar' ? ' قبل بدء الإيقاف' : ' before the lock') : '' ?><?php endif; ?></small></span>
        <span class="dt-go">👁️ <?= $lang === 'ar' ? 'متابعة' : 'Follow' ?></span>
    </a>
    <?php endforeach; ?>
    <?php $myChk = function_exists('smart_checks_for_user') ? smart_checks_for_user($pdo, (int)$_SESSION['user_id']) : [];
    foreach ($myChk as $ck): ?>
    <a class="duty-bar chk" href="stock_check.php?lang=<?= $lang ?>&id=<?= (int)$ck['id'] ?>" data-secs="<?= max(0, (int)$ck['secs']) ?>">
        <span class="dt-ic">📋</span>
        <span class="dt-tx"><?= $lang === 'ar' ? 'جرد مفاجئ مطلوب منك: فرع ' . htmlspecialchars(push_branch_label($pdo, (string)$ck['branch'], 'ar')) : 'Surprise stock check for you: ' . htmlspecialchars(push_branch_label($pdo, (string)$ck['branch'], 'en')) ?>
            <small><?= $lang === 'ar' ? 'الوقت المتبقي ' : 'Time left ' ?><b class="dt-t">—</b><?= (int)$ck['lock_on'] && ($_SESSION['role'] ?? '') !== 'admin' ? ($lang === 'ar' ? ' — بعدها يتوقف النظام' : ' — then the system locks') : '' ?></small></span>
        <span class="dt-go">📋 <?= $lang === 'ar' ? 'ابدأ الجرد' : 'Start' ?></span>
    </a>
    <?php endforeach; ?>

    <!-- Quote — one thin line, so it stops eating the top of the page -->
    <div class="quote-line" id="quoteBanner">
        <span class="quote-icon">✨</span>
        <span class="quote-text" id="quoteText"><?= htmlspecialchars($quoteOfDay) ?></span>
        <?php if ($isCustomQuotes): ?>
            <span class="quote-custom-tag"><?= $lang === 'ar' ? 'مخصص' : 'Custom' ?></span>
        <?php endif; ?>
        <?php if ($canQuotesEdit): ?>
            <button type="button" class="quote-edit-btn" onclick="openQuoteEditor()"
                    title="<?= $lang === 'ar' ? 'تعديل العبارات' : 'Edit quotes' ?>">✏️</button>
        <?php endif; ?>
    </div>

    <?php if (can('dash.activity')): ?>
    <!-- ⚡ happening now + 🟢 who is online (filled by the live refresh) -->
    <div class="live-act" id="liveAct" hidden>
        <button type="button" class="la-on" id="laOn"><span class="dot"></span><b id="laOnN">0</b> <span class="lbl"><?= $lang === 'ar' ? 'متصل' : 'online' ?></span><span class="la-av" id="laAv"></span></button>
        <button type="button" class="la-feed" id="laFeed"><span class="bolt">⚡</span><span class="la-tick" id="laTick"></span><span class="la-new" id="laNew" hidden></span><span class="la-more"><?= $lang === 'ar' ? 'الكل ‹' : 'All ›' ?></span></button>
    </div>
    <div class="la-ov" id="laOv"><div class="la-dr" role="dialog" aria-modal="true">
        <header><b>⚡ <?= $lang === 'ar' ? 'ما يحدث الآن' : 'Happening now' ?></b><button type="button" id="laX" aria-label="close">✕</button></header>
        <div class="la-sec">🟢 <?= $lang === 'ar' ? 'متصلون بالنظام الآن' : 'Using the system now' ?></div>
        <div class="la-ppl" id="laPpl"></div>
        <div class="la-sec">🕘 <?= $lang === 'ar' ? 'آخر النشاط' : 'Latest activity' ?></div>
        <div class="la-list" id="laList"></div>
    </div></div>
    <?php endif; ?>

    <!-- ════════ Control band — search, counts and filters in one sticky strip.
         It stays pinned while you scroll, so the controls never leave. ════════ -->
    <?php
    /* ── admins only: checks the system proposes (waiting for approval) and each branch's trust score ── */
    if ($isAdmin && is_file(__DIR__ . '/check_auto.php')):
        try { require_once __DIR__ . '/notify_smart.php'; } catch (Throwable $e) {}
        $adPlans = function_exists('check_auto_pending') ? check_auto_pending($pdo) : [];
        $trust   = function_exists('branch_trust') ? branch_trust($pdo) : [];
        if ($adPlans): ?>
    <a class="duty-bar plan" href="stock_check.php?lang=<?= $lang ?>#plans" data-secs="0">
        <span class="dt-ic">🎲</span>
        <span class="dt-tx"><?= $lang === 'ar' ? (count($adPlans) === 1 ? 'اقتراح جرد مفاجئ ينتظر موافقتك' : count($adPlans) . ' اقتراحات جرد تنتظر موافقتك') : count($adPlans) . ' proposed check(s) waiting for you' ?>
            <small><?= htmlspecialchars(implode(' · ', array_map(fn($x) => (['spot' => '⚡ ', 'ping' => '📍 ', 'recheck' => '🔁 '][$x['kind']] ?? '📋 ') . push_branch_label($pdo, (string)$x['branch'], $lang) . ' — ' . $x['username'], array_slice($adPlans, 0, 3)))) ?></small></span>
        <span class="dt-go">✅ <?= $lang === 'ar' ? 'مراجعة' : 'Review' ?></span>
    </a>
        <?php endif;
        $adCases = function_exists('check_cases_open') ? check_cases_open($pdo) : [];   // cars not found in a check, waiting for a decision
        if ($adCases): ?>
    <a class="duty-bar plan" href="stock_check.php?lang=<?= $lang ?>#cases" data-secs="0">
        <span class="dt-ic">🔎</span>
        <span class="dt-tx"><?= $lang === 'ar' ? (count($adCases) === 1 ? 'سيارة غير موجودة في الجرد تنتظر قرارك' : push_ar_cars(count($adCases)) . ' غير موجودة في الجرد تنتظر قرارك') : count($adCases) . ' missing car(s) from stock checks waiting for you' ?>
            <small><?= htmlspecialchars(implode(' · ', array_map(fn($x) => $x['label'] . ' — ' . push_branch_label($pdo, (string)$x['branch'], $lang), array_slice($adCases, 0, 3)))) ?></small></span>
        <span class="dt-go">🔎 <?= $lang === 'ar' ? 'قرار' : 'Decide' ?></span>
    </a>
        <?php endif; if ($trust): ?>
    <div class="trust" id="trustStrip">
        <div class="tr-h">🛡️ <?= $lang === 'ar' ? 'ثقة الفروع' : 'Branch trust' ?> <small><?= $lang === 'ar' ? 'آخر 30 يوماً · للإدارة فقط' : 'last 30 days · admins only' ?></small></div>
        <div class="tr-row">
            <?php foreach ($trust as $tb => $tv): $sc = (int)$tv['score']; $tc = $sc >= 85 ? 'good' : ($sc >= 60 ? 'mid' : 'bad'); ?>
            <button type="button" class="tr-b <?= $tc ?>" data-why="<?= htmlspecialchars(json_encode(array_map(fn($w) => ['−' . $w[0], branch_trust_label($w[2], $w[1], $lang)], $tv['why']), JSON_UNESCAPED_UNICODE), ENT_QUOTES) ?>" data-name="<?= htmlspecialchars(push_branch_label($pdo, (string)$tb, $lang), ENT_QUOTES) ?>">
                <span class="tr-ring" style="--p:<?= $sc ?>"><b><?= $sc ?></b></span>
                <span class="tr-n"><?= htmlspecialchars(push_branch_label($pdo, (string)$tb, $lang)) ?></span>
            </button>
            <?php endforeach; ?>
        </div>
        <div class="tr-why" id="trustWhy" hidden></div>
    </div>
        <?php endif; ?>
    <!-- 👥 who is where right now (admins) — filled and refreshed by the script below -->
    <button type="button" class="ww-btn" id="wwBtn" aria-haspopup="dialog">👥 <?= $lang === 'ar' ? 'من أين الآن' : 'Who is where' ?> <span class="ww-n" id="wwN">…</span><i class="ww-alert" id="wwAlert" hidden></i></button>
    <div class="ww-ov" id="whoWhere" role="dialog" aria-label="<?= $lang === 'ar' ? 'من أين الآن' : 'Who is where' ?>"><div class="ww">
        <div class="ww-top"><b>👥 <?= $lang === 'ar' ? 'من أين الآن' : 'Who is where' ?></b><small id="wwAt"></small><button type="button" class="ww-x" id="wwX" aria-label="close">✕</button></div>
        <div class="ww-leg"><span><i class="ww-d in"></i><?= $lang === 'ar' ? 'في الفرع' : 'At the branch' ?></span><span><i class="ww-d far"></i><?= $lang === 'ar' ? 'بعيد' : 'Far' ?></span><span><i class="ww-d unknown"></i><?= $lang === 'ar' ? 'غير معروف' : 'Unknown' ?></span><span><i class="ww-d wait"></i><?= $lang === 'ar' ? 'بانتظار موقعه' : 'Waiting' ?></span></div>
        <div class="ww-grid" id="wwGrid"><div class="ww-msg"><?= $lang === 'ar' ? 'جاري التحميل…' : 'Loading…' ?></div></div>
    </div></div>
    <?php endif; ?>
    <?php
    /* ── my day: hours today, attendance streak and badges (from attendance only) + the morning brief ── */
    $myDay = null; $brief = null; $roadIds = [];
    if (is_file(__DIR__ . '/my_day.php')) {
        require_once __DIR__ . '/my_day.php';
        if (can('page.attendance')) $myDay = my_day($pdo, (int)$_SESSION['user_id'], $lang);
        $brief = my_day_brief($pdo);
    }
    $hmTxt = fn($secs) => sprintf($lang === 'ar' ? '%dس %02dد' : '%dh %02dm', intdiv(max(0, (int)$secs), 3600), intdiv(max(0, (int)$secs) % 3600, 60));
    if ($myDay): $mdPct = min(100, (int)round($myDay['today'] * 100 / max(1, $myDay['target']))); $mdGold = $myDay['today'] >= $myDay['target']; ?>
    <?php if (!$isAdmin): /* the personal card (streak, hours, badges) is for the staff — an admin does not clock in */ ?>
    <a class="myday<?= $mdGold ? ' gold' : '' ?>" href="attendance.php?lang=<?= $lang ?>" id="myDay" data-streak="<?= (int)$myDay['streak'] ?>">
        <div class="md-ring" style="--p:<?= $mdPct ?>"><span><?= $myDay['streak'] ?></span><small>🔥</small></div>
        <div class="md-tx">
            <b><?= $lang === 'ar' ? ($myDay['streak'] > 0 ? ($myDay['streak'] === 1 ? 'يوم حضور واحد' : ($myDay['streak'] === 2 ? 'يومان متتاليان' : $myDay['streak'] . ($myDay['streak'] <= 10 ? ' أيام متتالية' : ' يوماً متتالياً'))) : 'ابدأ سلسلة حضورك اليوم')
                                   : ($myDay['streak'] > 0 ? $myDay['streak'] . ' day' . ($myDay['streak'] === 1 ? '' : 's') . ' in a row' : 'Start your streak today') ?></b>
            <span><?= $myDay['in'] ? '🟢 ' : '' ?><?= $lang === 'ar' ? 'اليوم ' . $hmTxt($myDay['today']) . ' من ' . rtrim(rtrim(number_format($myDay['target'] / 3600, 1), '0'), '.') . ' ساعات' : 'Today ' . $hmTxt($myDay['today']) . ' of ' . rtrim(rtrim(number_format($myDay['target'] / 3600, 1), '0'), '.') . 'h' ?><?= $myDay['in'] ? '' : ($myDay['today'] ? '' : ' · ' . ($lang === 'ar' ? 'لم تسجّل الحضور بعد' : 'not clocked in yet')) ?></span>
            <?php if ($myDay['badges'] || $myDay['next']): ?><div class="md-bd">
                <?php foreach ($myDay['badges'] as $bd): ?><i><?= $bd[0] ?> <?= htmlspecialchars($bd[1]) ?></i><?php endforeach; ?>
                <?php if ($myDay['next']): ?><em>🎯 <?= htmlspecialchars($myDay['next']) ?></em><?php endif; ?>
            </div><?php endif; ?>
        </div>
    </a>
    <?php endif; ?>
    <?php
        /* 🏆 the attendance board (admins see it too, without a personal line). «دقة الجرد» appears only for checks a person has already finished — nothing here says whether a check is coming. */
        $myScore = (!$isAdmin && function_exists('my_check_score')) ? my_check_score($pdo, (int)$_SESSION['user_id']) : null;
        $board = function_exists('my_day_board') ? my_day_board($pdo, $lang) : [];
        if ($board): ?>
    <details class="board" id="board">
        <summary>🏆 <?= $lang === 'ar' ? 'لوحة الحضور' : 'Attendance board' ?><?php if ($myScore !== null): ?> <span class="bd-my">🛡️ <?= $lang === 'ar' ? 'دقة الجرد لديك' : 'Your check accuracy' ?> <?= $myScore ?>%</span><?php endif; ?><i>▾</i></summary>
        <div class="bd-list">
            <?php foreach ($board as $bi => $bw): $meRow = $bw['id'] === (int)$_SESSION['user_id']; ?>
            <div class="bd-r<?= $meRow ? ' me' : '' ?>">
                <span class="bd-k"><?= ['🥇', '🥈', '🥉'][$bi] ?? ($bi + 1) ?></span>
                <b><?= htmlspecialchars($bw['name']) ?><?= $meRow ? ' <small>(' . ($lang === 'ar' ? 'أنت' : 'you') . ')</small>' : '' ?></b>
                <span class="bd-v" title="<?= $lang === 'ar' ? 'أيام حضور متتالية' : 'days in a row' ?>">🔥 <?= $bw['streak'] ?></span>
                <span class="bd-v" title="<?= $lang === 'ar' ? 'أيام أكمل فيها ساعات العمل هذا الشهر' : 'full days this month' ?>">⏱️ <?= $bw['full'] ?></span>
                <span class="bd-v sh" title="<?= $lang === 'ar' ? 'دقة الجرد (للجرد المكتمل فقط)' : 'check accuracy (finished checks only)' ?>"><?= $bw['check'] === null ? '' : '🛡️ ' . $bw['check'] . '%' ?></span>
            </div>
            <?php endforeach; ?>
            <div class="bd-leg">🔥 <?= $lang === 'ar' ? 'أيام متتالية' : 'days in a row' ?> · ⏱️ <?= $lang === 'ar' ? 'أيام كاملة هذا الشهر' : 'full days this month' ?> · 🛡️ <?= $lang === 'ar' ? 'دقة الجرد المكتمل' : 'accuracy in finished checks' ?></div>
        </div>
    </details>
        <?php endif; ?>
    <?php endif; ?>
    <?php if ($brief): $bItems = [];
        if ($canStatSold) $bItems[] = ['💰', $brief['sold'], $lang === 'ar' ? 'بيعت أمس' : 'sold yesterday'];
        $bItems[] = ['🚗', $brief['added'], $lang === 'ar' ? 'أُضيفت أمس' : 'added yesterday'];
        $bItems[] = ['🚚', $brief['road'], $lang === 'ar' ? 'في الطريق بين الفروع' : 'on the road now'];
        if ($isAdmin || $isManager) $bItems[] = ['🟢', $brief['present'], $lang === 'ar' ? 'حاضرون الآن' : 'present now'];
        $bItems[] = ['⏳', $brief['aged'], $lang === 'ar' ? 'في المخزون منذ +60 يوماً' : 'in stock 60+ days'];
    ?>
    <div class="brief-ov" id="briefOv" data-day="<?= date('Y-m-d') ?>">
        <div class="brief" role="dialog">
            <div class="br-sun">☀️</div>
            <h3 id="briefHi"><?= $lang === 'ar' ? 'صباح الخير' : 'Good morning' ?>، <?= htmlspecialchars((string)$_SESSION['username']) ?></h3>
            <p><?= $lang === 'ar' ? 'هذا ما تغيّر منذ أمس' : 'Here is what changed since yesterday' ?></p>
            <div class="br-grid">
                <?php foreach ($bItems as $bi): ?><div class="br-i"><span><?= $bi[0] ?></span><b><?= (int)$bi[1] ?></b><small><?= $bi[2] ?></small></div><?php endforeach; ?>
            </div>
            <?php if (!$isAdmin && $myDay && $myDay['streak'] > 0): ?><div class="br-st">🔥 <?= $lang === 'ar' ? 'سلسلة حضورك: ' . $myDay['streak'] . ($myDay['streak'] <= 10 && $myDay['streak'] > 2 ? ' أيام' : ' يوم') : 'Your streak: ' . $myDay['streak'] . ' days' ?></div><?php endif; ?>
            <button type="button" id="briefGo"><?= $lang === 'ar' ? 'ابدأ يومك 🚀' : 'Start the day 🚀' ?></button>
        </div>
    </div>
    <?php endif; ?>
    <?php
    /* cars on their way to a branch and not confirmed yet (the branch map shows them arriving) */
    try { if (function_exists('smart_pending_transfers') || is_file(__DIR__ . '/notify_smart.php')) { require_once __DIR__ . '/notify_smart.php'; foreach (smart_pending_transfers($pdo, '', 7) as $__p) $roadIds[(int)$__p['car_id']] = true; } } catch (Throwable $e) {}
    ?>
    <?php
    /* «يحتاج انتباهك»: shown only when something is waiting. Tapping a line filters the cards to exactly those cars. */
    $attAged = 0; $attRes = 0;
    foreach ($cars as $__c) if (in_array($__c['status'] ?? '', ['available', 'reserved'], true)) {
        if (($__c['days_in'] ?? null) !== null && (int)$__c['days_in'] >= 60) $attAged++;
        if (($__c['status'] ?? '') === 'reserved' && !empty($reserveInfo[$__c['id']]['at']) && time() - strtotime($reserveInfo[$__c['id']]['at']) >= 7 * 86400) $attRes++;
    }
    if ($attAged || $attRes): ?>
    <div class="att-strip" id="attStrip">
        <span class="att-h">👀 <?= $lang === 'ar' ? 'يحتاج انتباهك' : 'Needs attention' ?></span>
        <?php if ($attAged): ?><button type="button" class="att-i" data-age="old">⏳ <b><?= $attAged ?></b> <?= $lang === 'ar' ? ($attAged === 1 ? 'سيارة في المخزون منذ أكثر من 60 يوماً' : 'سيارات في المخزون منذ أكثر من 60 يوماً') : 'in stock for over 60 days' ?> <i>‹</i></button><?php endif; ?>
        <?php if ($attRes): ?><button type="button" class="att-i res" data-age="resold">🔒 <b><?= $attRes ?></b> <?= $lang === 'ar' ? ($attRes === 1 ? 'سيارة محجوزة منذ أكثر من 7 أيام' : 'سيارات محجوزة منذ أكثر من 7 أيام') : 'reserved for over 7 days' ?> <i>‹</i></button><?php endif; ?>
    </div>
    <?php endif; ?>
    <div class="control-band" id="controlBand">

        <div class="cb-top">
            <div class="cb-search">
                <span class="cb-search-icon">🔍</span>
                <input type="text" id="searchInput" placeholder="<?= $t[$lang]['search'] ?>"
                       value="<?= htmlspecialchars($search) ?>" autocomplete="off" inputmode="search">
                <button type="button" class="cb-clear" id="searchClear" aria-label="clear">✕</button>
            </div>

            <div class="cb-pills">
                <?php if ($canStatTotal): ?>
                    <button type="button" class="pill pill-total" data-status="">
                        <span class="pill-n"><?= $totalCars ?></span>
                        <span class="pill-l">🚗 <?= $t[$lang]['total_vehicles'] ?></span>
                    </button>
                <?php else: ?>
                    <span class="pill pill-locked" title="<?= $t[$lang]['management_only'] ?>">
                        <span class="pill-n">••••</span>
                        <span class="pill-l">🔒 <?= $t[$lang]['total_vehicles'] ?></span>
                    </span>
                <?php endif; ?>

                <button type="button" class="pill pill-green" data-status="available">
                    <span class="pill-n"><?= $availableCars ?></span>
                    <span class="pill-l">✅ <?= $t[$lang]['available'] ?></span>
                </button>

                <?php if ($reservedCars > 0): ?>
                <button type="button" class="pill pill-gold" data-status="reserved">
                    <span class="pill-n"><?= $reservedCars ?></span>
                    <span class="pill-l">🔒 <?= $t[$lang]['reserved_count'] ?></span>
                </button>
                <?php endif; ?>

                <?php if ($canStatAmana && $amanaCars > 0): ?>
                <button type="button" class="pill pill-amber" id="pillAmana">
                    <span class="pill-n"><?= $amanaCars ?></span>
                    <span class="pill-l">🔶 <?= $t[$lang]['status_amana'] ?></span>
                </button>
                <?php endif; ?>

                <?php if ($canStatSold): ?>
                    <a class="pill pill-red" href="sold_inventory.php?lang=<?= $lang ?>">
                        <span class="pill-n"><?= $soldCars ?></span>
                        <span class="pill-l">💰 <?= $t[$lang]['sold_inventory'] ?></span>
                    </a>
                <?php else: ?>
                    <span class="pill pill-locked" title="<?= $t[$lang]['managers_only'] ?>">
                        <span class="pill-n">••••</span>
                        <span class="pill-l">🔒 <?= $t[$lang]['sold_inventory'] ?></span>
                    </span>
                <?php endif; ?>
            </div>
        </div>

        <div class="cb-chips" id="cbChips">
            <button type="button" class="chip chip-status on" data-status="">
                <?= $lang === 'ar' ? 'الكل' : 'All' ?>
            </button>
            <button type="button" class="chip chip-status" data-status="available">
                ✅ <?= $t[$lang]['available'] ?>
            </button>
            <?php if ($reservedCars > 0): ?>
            <button type="button" class="chip chip-status" data-status="reserved">
                🔒 <?= $t[$lang]['status_reserved'] ?>
            </button>
            <?php endif; ?>

            <button type="button" class="chip chip-age" data-age="new">✨ <?= $lang === 'ar' ? 'جديدة' : 'New' ?> <span class="chip-n"></span></button>
            <?php if ($seenDays): ?><button type="button" class="chip chip-age" data-age="unseen" title="<?= $lang === 'ar' ? 'لم يؤكد أحد وجودها فعلياً منذ 30 يوماً أو أكثر (للإدارة والمدراء فقط)' : 'Nobody has physically confirmed it for 30+ days (admins and managers only)' ?>">👁 <?= $lang === 'ar' ? 'لم تُؤكَّد +30 يوماً' : 'Unconfirmed 30+ days' ?> <span class="chip-n"></span></button><?php endif; ?>
            <button type="button" class="chip chip-age" data-age="old">⏳ <?= $lang === 'ar' ? '+60 يوماً' : '60+ days' ?> <span class="chip-n"></span></button>
            <?php if (count($branchChips) > 1): ?>
                <span class="chip-sep"></span>
                <button type="button" class="chip chip-branch on" data-branch="">
                    📍 <?= $lang === 'ar' ? 'كل الفروع' : 'All branches' ?>
                </button>
                <?php foreach ($branchChips as $bKey => $b): ?>
                <button type="button" class="chip chip-branch" data-branch="<?= htmlspecialchars($bKey, ENT_QUOTES) ?>">
                    <?= htmlspecialchars($b['label']) ?> <span class="chip-n"><?= (int)$b['n'] ?></span>
                </button>
                <?php endforeach; ?>
            <?php endif; ?>
            <span class="chip-sep" id="brandSep" hidden></span><span id="brandChips" style="display:contents"></span>
            <select class="chip-sort" id="sortSel" aria-label="<?= $lang === 'ar' ? 'ترتيب' : 'Sort' ?>">
                <option value="new">↕️ <?= $lang === 'ar' ? 'الأحدث' : 'Newest' ?></option>
                <option value="old"><?= $lang === 'ar' ? 'الأقدم في المخزون' : 'Longest in stock' ?></option>
                <?php if ($canSeePrice): ?>
                <option value="phigh"><?= $lang === 'ar' ? 'السعر: الأعلى' : 'Price: high' ?></option>
                <option value="plow"><?= $lang === 'ar' ? 'السعر: الأقل' : 'Price: low' ?></option>
                <?php endif; ?>
                <option value="model"><?= $lang === 'ar' ? 'الموديل أ-ي' : 'Model A-Z' ?></option>
            </select>
        </div>
    </div>

    <!-- ════════ امانة / Consignment (compact strip, top of page) ════════ -->
    <?php if ($canSeeAmana && !empty($amanaCarsList)): ?>
    <div class="amana-strip" id="amanaStrip">
        <button type="button" class="amana-strip-head" onclick="toggleAmana()" aria-expanded="false">
            <span class="amana-strip-title">🔶 <?= $t[$lang]['amana_section'] ?></span>
            <span class="amana-strip-badge"><?= count($amanaCarsList) ?></span>
            <span class="amana-caret" aria-hidden="true">▾</span>
        </button>
        <div class="amana-strip-list" id="amanaList">
            <?php foreach ($amanaCarsList as $car):
                $displayBranch = $lang === 'ar' ? ($car['name_ar'] ?: $car['branch']) : ($car['name_en'] ?: $car['branch']);
                $info          = $amanaInfo[$car['id']] ?? null;
                $dealerName    = $info['dealer_name'] ?? '—';
                $startedAt     = $info['started_at']  ?? null;
                $startedTs     = $startedAt ? strtotime($startedAt) : 0;
                $startedFmt    = $startedAt ? date('Y-m-d', $startedTs) : '—';
            ?>
            <div class="amana-row">
                <div class="amana-row-main">
                    <span class="amana-row-car">🔶 <?= htmlspecialchars($car['brand']) ?> <?= htmlspecialchars($car['model']) ?> <span class="amana-row-year"><?= htmlspecialchars($car['car_year']) ?></span></span>
                    <span class="amana-row-dealer">👤 <?= htmlspecialchars($dealerName) ?></span>
                    <span class="amana-row-meta">📍 <?= htmlspecialchars($displayBranch) ?> · 🔩 <?= htmlspecialchars($car['chassis']) ?></span>
                    <?php if ($canSeeAmana): ?>
                    <span class="amana-row-meta">📅 <?= htmlspecialchars($startedFmt) ?></span>
                    <span class="amana-timer-pill" data-start="<?= $startedTs ?>">⏱ …</span>
                    <?php endif; ?>
                </div>
                <?php if ($canAmanaActions): ?>
                <div class="amana-row-actions">
                    <?php if ($canJourney): ?><a href="vehicle_timeline.php?id=<?= $car['id'] ?>&lang=<?= $lang ?>" class="amana-mini-btn mini-eye" title="<?= $t[$lang]['journey'] ?>">👁 <?= $lang === 'ar' ? 'الرحلة' : 'Trip' ?></a><?php endif; ?>
                    <?php if (can('page.sold_vehicle')): ?><a href="sold_vehicle.php?id=<?= $car['id'] ?>&lang=<?= $lang ?>" class="amana-mini-btn mini-sold"><?= $t[$lang]['amana_sold_btn'] ?></a><?php endif; ?>
                    <?php if (can('page.consignment_return')): ?>
                    <button type="button" class="amana-mini-btn mini-return"
                        data-name="<?= htmlspecialchars($car['brand'].' '.$car['model'], ENT_QUOTES) ?>" onclick="openReturn(<?= (int)$car['id'] ?>, this.dataset.name)"><?= $t[$lang]['amana_return_btn'] ?></button><?php endif; ?>
                </div>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- Available Vehicles -->
    <div class="section-divider">
        <h2>🚗 <?= $t[$lang]['available_section'] ?></h2>
        <div class="divider-line"></div>
        <span class="section-count"><?= count($availableCarsList) ?></span>
        <?php if (!empty($availableCarsList)): ?>
        <div class="vw-switch" id="vwSwitch" role="tablist">
            <i class="vw-pill" aria-hidden="true"></i>
            <button type="button" data-v="cards" class="on">▦ <?= $lang === 'ar' ? 'كروت' : 'Cards' ?></button>
            <button type="button" data-v="map">🗺 <?= $lang === 'ar' ? 'خريطة الفروع' : 'Branch map' ?> <b class="vw-new" hidden><?= $lang === 'ar' ? 'جديد' : 'New' ?></b></button>
        </div>
        <button type="button" class="heat-btn" id="heatBtn" aria-pressed="false">🌡 <?= $lang === 'ar' ? 'حرارة المخزون' : 'Stock heat' ?></button>
        <?php endif; ?>
    </div>

    <div class="heat-leg" id="heatLeg" hidden><span><?= $lang === 'ar' ? 'جديدة' : 'New' ?></span><i></i><span><?= $lang === 'ar' ? '+90 يوماً' : '90+ days' ?></span></div>
    <?php if (!empty($availableCarsList)):
        $yardLL = [];   // 🧊 the 3D yard: where each branch is («مواقع الفروع»), for its real direction from the others
        try { foreach ($pdo->query("SELECT name, lat, lng FROM branches") as $yb) if (is_numeric($yb['lat'] ?? null) && is_numeric($yb['lng'] ?? null) && ((float)$yb['lat'] || (float)$yb['lng'])) $yardLL[(string)$yb['name']] = [(float)$yb['lat'], (float)$yb['lng']]; } catch (Throwable $e) {} ?>
    <div class="yd" id="yd" hidden data-only="<?= $inv3dOnly ? '1' : '0' ?>" data-ll="<?= htmlspecialchars(json_encode($yardLL), ENT_QUOTES) ?>">
        <div class="ydf" id="ydFilt"></div>
        <div class="yd-bar">
            <div class="yd-chips" id="ydChips" role="group">
                <button type="button" data-f="all" class="on"><?= $lang === 'ar' ? 'الكل' : 'All' ?> <b></b></button>
                <button type="button" data-f="res">🔒 <?= $lang === 'ar' ? 'المحجوزة' : 'Reserved' ?> <b></b></button>
                <button type="button" data-f="old">⏳ <?= $lang === 'ar' ? 'أكثر من 60 يوماً' : '60+ days' ?> <b></b></button>
                <button type="button" data-f="road">🚚 <?= $lang === 'ar' ? 'في الطريق' : 'On the road' ?> <b></b></button>
                <button type="button" data-f="isNew">✨ <?= $lang === 'ar' ? 'الجديدة' : 'New' ?> <b></b></button>
            </div>
            <div class="yd-acts">
                <button type="button" id="ydTop" aria-pressed="false" title="<?= $lang === 'ar' ? 'من أعلى' : 'From above' ?>">⬇ <span class="yd-l"><?= $lang === 'ar' ? 'من أعلى' : 'From above' ?></span></button>
                <button type="button" id="ydPlay" title="<?= $lang === 'ar' ? 'ما تحرّك اليوم' : 'What moved today' ?>">▶ <span class="yd-l"><?= $lang === 'ar' ? 'ما تحرّك اليوم' : 'What moved today' ?></span></button>
                <button type="button" id="ydFull" title="<?= $lang === 'ar' ? 'ملء الشاشة' : 'Full screen' ?>">⤢ <span class="yd-l"><?= $lang === 'ar' ? 'ملء الشاشة' : 'Full screen' ?></span></button>
                <button type="button" id="yd2d">⬜ <?= $lang === 'ar' ? 'مسطح' : 'Flat' ?></button>
            </div>
        </div>
        <div class="yd-hits" id="ydHits" hidden aria-live="polite"></div>
        <div class="yd-body" id="ydBody">
        <aside class="yd-side" id="ydSide" hidden dir="<?= $lang === 'ar' ? 'rtl' : 'ltr' ?>"></aside>
        <div class="yd-stage" id="ydStage">
            <div class="yd-load" id="ydLoad"><i></i><?= $lang === 'ar' ? 'جاري تحميل الساحة…' : 'Loading the yard…' ?></div>
            <div class="yd-cap" id="ydCap" aria-live="polite"></div>
            <div class="yd-hint" id="ydHint"></div>
            <button type="button" class="yd-x" id="ydX" aria-label="<?= $lang === 'ar' ? 'إغلاق' : 'Close' ?>">✕</button>
        </div>
        </div>
        <div class="yd-leg"><span><i style="background:#fbbf24"></i><?= $lang === 'ar' ? 'محجوزة' : 'Reserved' ?></span><span><i style="background:#ef4444"></i><?= $lang === 'ar' ? 'أكثر من 60 يوماً في المخزون' : '60+ days in stock' ?></span><span><i style="background:#22d3ee"></i><?= $lang === 'ar' ? 'جديدة (3 أيام أو أقل)' : 'New (3 days or less)' ?></span><span><i style="background:#38bdf8"></i><?= $lang === 'ar' ? 'في الطريق — لم يؤكدها الفرع بعد' : 'On its way — not confirmed yet' ?></span></div>
    </div>
    <?php endif; ?>
    <div class="grp-wrap" id="grpWrap"></div>
    <div class="inventory-grid" id="invGrid">

        <?php if (empty($availableCarsList)): ?>
            <div class="empty-state">
                <?php if (!empty($search)): ?>
                    <h2>🔍 <?= $t[$lang]['no_results'] ?></h2>
                    <p><?= htmlspecialchars($search) ?></p>
                <?php else: ?>
                    <h2>🚗 <?= $t[$lang]['no_vehicles'] ?></h2>
                    <p><?= $t[$lang]['start_adding'] ?></p>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?php foreach ($availableCarsList as $car):
            $isReserved = (($car['status'] ?? '') === 'reserved');
            $resInfo    = $isReserved ? ($reserveInfo[$car['id']] ?? null) : null;
            $displayColor  = $lang === 'ar' ? ($car['color_ar']  ?: $car['color'])  : ($car['color_en']  ?: $car['color']);
            $displayBranch = $lang === 'ar' ? ($car['name_ar']   ?: $car['branch']) : ($car['name_en']   ?: $car['branch']);
            $noteText      = trim((string)($car['notes'] ?? ''));
            $officialNum   = $car['official_price'] ?? null;
            $dealLabel     = trim((string)($car['customer_price'] ?? ''));
            $tradePrice    = $car['trade_price'] ?? null;
            $daysIn        = $car['days_in'] !== null ? max(0, (int)$car['days_in']) : null;
            $ageCls        = $daysIn === null ? '' : ($daysIn >= 60 ? 'old' : ($daysIn >= 30 ? 'mid' : 'new'));

            // WhatsApp buttons get their data as JSON in an attribute — safe for any name / trim / colour
            $waBase = [$car['brand'] . ' ' . $car['model'], (string)$car['car_year'], (string)$car['trim_name'], (string)$displayColor];
            $waCust = json_encode(array_merge($waBase, [$canWaCustPrice ? customerPriceText($officialNum, $dealLabel) : '']), JSON_UNESCAPED_UNICODE);
            $waDeal = json_encode(array_merge($waBase, [fmtMoney($tradePrice)]), JSON_UNESCAPED_UNICODE);
            // Searchable text blob (brand, model, trim, color, branch, chassis, year) — both languages
            $searchBlob = mb_strtolower(trim(
                $car['brand'].' '.$car['model'].' '.$car['trim_name'].' '.
                $car['car_year'].' '.$displayColor.' '.($car['color_en'] ?? '').' '.($car['color_ar'] ?? '').' '.
                $displayBranch.' '.($car['name_en'] ?? '').' '.($car['name_ar'] ?? '').' '.$car['chassis']
            ));
        ?>
            <?php $colorHex = car_color_hex((string)(($car['color_en'] ?? '') ?: $car['color'])); ?>
            <div class="vehicle-card vc2 <?= $isReserved ? 'reserved-card' : '' ?> <?= $ageCls ? 'age-' . $ageCls : '' ?> <?= $daysIn === 0 ? 'is-new' : '' ?>"
                 data-hex="<?= $colorHex ?>" data-color-label="<?= htmlspecialchars((string)$displayColor, ENT_QUOTES) ?>" data-branch-label="<?= htmlspecialchars((string)$displayBranch, ENT_QUOTES) ?>"
                 data-title="<?= htmlspecialchars($car['brand'] . ' ' . $car['model'] . ' ' . $car['trim_name'], ENT_QUOTES) ?>" data-year="<?= htmlspecialchars((string)$car['car_year'], ENT_QUOTES) ?>"
                 data-chassis="<?= htmlspecialchars((string)$car['chassis'], ENT_QUOTES) ?>" data-notes="<?= htmlspecialchars($noteText, ENT_QUOTES) ?>"
                 data-search="<?= htmlspecialchars($searchBlob) ?>"
                 data-status="<?= $isReserved ? 'reserved' : 'available' ?>"
                 data-branch="<?= htmlspecialchars((string)$car['branch'], ENT_QUOTES) ?>"
                 data-id="<?= (int)$car['id'] ?>"
                 data-days="<?= $daysIn === null ? -1 : $daysIn ?>"
                 data-brand="<?= htmlspecialchars((string)$car['brand'], ENT_QUOTES) ?>"
                 data-road="<?= isset($roadIds[(int)$car['id']]) ? 1 : 0 ?>"
                 <?php if ($seenDays): ?>data-seen="<?= $seenDays[(int)$car['id']] ?? -1 ?>"<?php endif; ?>
                 data-resdays="<?= ($isReserved && $resInfo && !empty($resInfo['at'])) ? max(0, (int)floor((time() - strtotime($resInfo['at'])) / 86400)) : -1 ?>"
                 data-price="<?= (float)($officialNum ?? 0) ?>"
                 data-model="<?= htmlspecialchars(mb_strtolower($car['brand'] . ' ' . $car['model'] . ' ' . $car['trim_name']), ENT_QUOTES) ?>">

                <?php
                /* actions, most used first — only the ones this person can really use.
                   The first two are big buttons, the rest open from «⋯». */
                $acts = [];
                if ($canBtnSell) $acts[] = 'sell';
                if ((!$isReserved && $canReserve) || ($isReserved && $canUnreserve)) $acts[] = 'res';
                if ($canBtnTransfer) $acts[] = 'tr';
                if ($canBtnEdit) $acts[] = 'ed';
                if ($canJourney) $acts[] = 'jr';
                // WhatsApp buttons removed from the cards (asked for)
                $ageTxt = $daysIn === null ? '' : ($daysIn === 0 ? ($lang === 'ar' ? 'اليوم' : 'today') : ($lang === 'ar' ? 'منذ ' . ($daysIn === 1 ? 'يوم واحد' : ($daysIn === 2 ? 'يومين' : $daysIn . ($daysIn <= 10 ? ' أيام' : ' يوماً'))) : $daysIn . ' days'));
                ?>
                <div class="vehicle-header">
                    <div class="qr-sticker" title="QR"
                         data-ch="<?= htmlspecialchars($car['chassis'], ENT_QUOTES) ?>"
                         data-name="<?= htmlspecialchars($car['brand'].' '.$car['model'], ENT_QUOTES) ?>"
                         data-id="<?= (int)$car['id'] ?>"><div class="qs qs-wait"></div></div>
                    <div class="vc-titles">
                        <div class="vehicle-title"><?= $isReserved ? '🔒' : '🚗' ?> <?= htmlspecialchars($car['brand']) ?> <?= htmlspecialchars($car['model']) ?></div>
                        <div class="vc-sub"><span class="vehicle-year-badge">📅 <?= htmlspecialchars($car['car_year']) ?></span><?php if ($daysIn === 0): ?><span class="vc-new">✨ <?= $lang === 'ar' ? 'جديدة' : 'New' ?></span><?php elseif ($daysIn !== null): ?><span class="cs-age <?= $ageCls ?>" title="<?= $lang === 'ar' ? 'في المخزون منذ' : 'In stock for' ?>">🕒 <?= $ageTxt ?></span><?php endif; ?></div>
                    </div>
                    <?php if ($isReserved): ?>
                        <div class="status status-reserved">🔒 <?= $t[$lang]['status_reserved'] ?></div>
                    <?php else: ?>
                        <div class="status status-available"><?= $t[$lang]['status_available'] ?></div>
                    <?php endif; ?>
                </div>

                <div class="vc-chips vc-line">
                    <span class="vc-chip vc-c-trim" data-l="<?= $t[$lang]['trim'] ?>"><span class="v"><?= htmlspecialchars($car['trim_name']) ?></span></span>
                    <span class="vc-chip vc-c-color" data-l="<?= $t[$lang]['color'] ?>"><span class="v"><i class="vc-dot" style="background:<?= $colorHex ?>"></i><?= htmlspecialchars($displayColor) ?></span></span>
                    <span class="vc-chip vc-c-branch" data-l="<?= $t[$lang]['branch'] ?>"><span class="v"><?= htmlspecialchars($displayBranch) ?></span></span>
                    <span class="vc-chip vc-ch" data-l="<?= $t[$lang]['chassis'] ?>"><span class="v"><?= htmlspecialchars($car['chassis']) ?></span></span>
                </div>

                <?php if ($canSeePrice && $officialNum): ?>
                <div class="card-strip">
                    <?php if ($canSeePrice && $officialNum): ?>
                    <div class="cs-price">
                        <span class="lbl"><?= $lang === 'ar' ? 'السعر الرسمي' : 'Official price' ?></span>
                        <b><?= number_format((float)$officialNum) ?></b><small><?= $lang === 'ar' ? 'ج.م' : 'EGP' ?></small>
                        <a class="vc-pbtn" href="prices.php?lang=<?= $lang ?>&search=<?= urlencode($car['model']) ?>">💲 <?= $lang === 'ar' ? 'سعر البيع' : 'Selling price' ?> ‹</a>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

                <?php if ($isReserved && $resInfo): ?>
                <div class="reserved-meta">
                    <span>👤 <?= $t[$lang]['reserved_by'] ?>: <?= htmlspecialchars($resInfo['by']) ?></span>
                    <span>📅 <?= htmlspecialchars(arDate($resInfo['at'], $lang)) ?></span>
                </div>
                <?php endif; ?>

                <?php if ($noteText !== ''): ?>
                <div class="vc-note">📝 <?= htmlspecialchars($noteText) ?></div>
                <?php endif; ?>

                <?php
                /* the first two actions are big buttons; the rest — and the prices page link — open from «⋯» */
                $menuStart = min(2, count($acts));
                $items = $acts;
                ?>
                <?php if ($items): ?>
                <div class="vc-acts">
                <?php foreach ($items as $ai => $ak):
                    $inMenu = $ai >= $menuStart;
                    if ($ai === $menuStart): ?>
                    <details class="vc-more">
                        <summary aria-label="<?= $lang === 'ar' ? 'المزيد' : 'More' ?>">⋯</summary>
                        <div class="vc-menu">
                            <div class="vc-mhead"><?= htmlspecialchars($car['brand'] . ' ' . $car['model']) ?><small><?= $t[$lang]['created_by'] ?>: <?= htmlspecialchars($car['created_by']) ?></small></div>
                    <?php endif;
                    $cls = $inMenu ? 'vc-mi' : 'btn';
                    switch ($ak):
                    case 'sell': ?>
                        <a href="sold_vehicle.php?id=<?= $car['id'] ?>&lang=<?= $lang ?>" class="<?= $cls ?> <?= $isReserved ? 'btn-soldnow' : 'btn-sell' ?>">💰 <?= $isReserved ? $t[$lang]['sold_btn'] : $t[$lang]['sell'] ?></a>
                    <?php break; case 'res': ?>
                        <form method="POST" action="reserve_action.php" class="reserve-form"<?= $isReserved ? ' onsubmit="return confirm(' . htmlspecialchars(json_encode($t[$lang]['unreserve_confirm'], JSON_UNESCAPED_UNICODE), ENT_QUOTES) . ');"' : '' ?>>
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                            <input type="hidden" name="action" value="<?= $isReserved ? 'cancel' : 'reserve' ?>">
                            <input type="hidden" name="car_id" value="<?= (int)$car['id'] ?>">
                            <input type="hidden" name="lang" value="<?= $lang ?>">
                            <input type="hidden" name="back" value="dashboard.php">
                            <button type="submit" class="<?= $cls ?> <?= $isReserved ? 'btn-unreserve' : 'btn-reserve' ?>"><?= $isReserved ? '↩️ ' . $t[$lang]['unreserve_btn'] : '🔒 ' . $t[$lang]['reserve_btn'] ?></button>
                        </form>
                    <?php break; case 'wac': ?>
                        <button type="button" class="<?= $cls ?> btn-wa-cust" data-wa="<?= htmlspecialchars($waCust, ENT_QUOTES) ?>" onclick="waCustomer.apply(null, JSON.parse(this.dataset.wa))">💬 <?= $canWaCustPrice ? $t[$lang]['wa_customer'] : $t[$lang]['wa_share'] ?></button>
                    <?php break; case 'tr': ?>
                        <a href="transfer_vehicle.php?id=<?= $car['id'] ?>&lang=<?= $lang ?>" class="<?= $cls ?> btn-transfer">🔄 <?= $t[$lang]['transfer'] ?></a>
                    <?php break; case 'ed': ?>
                        <a href="edit_vehicle.php?id=<?= $car['id'] ?>&lang=<?= $lang ?>" class="<?= $cls ?> btn-edit">✏ <?= $t[$lang]['edit'] ?></a>
                    <?php break; case 'jr': ?>
                        <a href="vehicle_timeline.php?id=<?= $car['id'] ?>&lang=<?= $lang ?>" class="<?= $cls ?> btn-journey">👁 <?= $t[$lang]['journey'] ?></a>
                    <?php break; case 'wad': ?>
                        <button type="button" class="<?= $cls ?> btn-wa-deal" data-wa="<?= htmlspecialchars($waDeal, ENT_QUOTES) ?>" onclick="waDealer.apply(null, JSON.parse(this.dataset.wa))">🤝 <?= $t[$lang]['wa_dealer'] ?></button>
                    <?php break; case 'pr': ?>
                        <a href="prices.php?lang=<?= $lang ?>&search=<?= urlencode($car['model']) ?>" class="vc-mi vc-mi-price">💲 <?= $lang === 'ar' ? 'صفحة الأسعار (سعر البيع)' : 'Prices page (selling price)' ?></a>
                    <?php break; endswitch;
                endforeach;
                if (count($items) > $menuStart): ?>
                        </div>
                    </details>
                <?php endif; ?>
                </div>
                <?php endif; ?>

            </div>
        <?php endforeach; ?>

    </div>

    <!-- The sold-vehicles grid used to be repeated here. It now lives only on
         sold_inventory.php, which the 💰 pill links to, so the dashboard stays
         about current stock and the scroll stays bounded. -->

</div>

<!-- quick look at one car -->
<div class="pk-ov" id="pkOv"><div class="pk" id="pkBox" role="dialog"></div></div>

<button type="button" class="live-bar" id="liveBar" onclick="location.reload()">
    <span class="dot"></span><span id="liveTxt"></span><span class="go"><?= $lang === 'ar' ? 'تحديث' : 'Refresh' ?></span>
</button>

<!-- Bottom Nav -->
<nav class="bottom-nav nv2" role="navigation">
    <a href="dashboard.php?lang=<?= $lang ?>" class="nav-link nav-active" aria-current="page">
        <span class="nav-icon"><svg class="nv-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V20a1 1 0 0 0 1 1h4v-6h4v6h4a1 1 0 0 0 1-1V9.5"/></svg></span><span class="nv-lbl"><?= $t[$lang]['dashboard'] ?></span>
    </a>
    <?php if (can('page.stock_report')): ?>
    <a href="stock_report.php?lang=<?= $lang ?>" class="nav-link">
        <span class="nav-icon"><svg class="nv-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5"/><path d="M9 17v-3M12 17v-6M15 17v-2"/></svg></span><span class="nv-lbl"><?= $t[$lang]['stock_report'] ?></span>
    </a>
    <?php endif; ?>
    <?php if (can('page.add_vehicle')): ?>
    <a href="add_vehicle.php?lang=<?= $lang ?>" class="nav-link nv-add" aria-label="<?= htmlspecialchars($t[$lang]['add_vehicle']) ?>">
        <span class="nv-fab"><svg class="nv-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg></span><span class="nv-lbl"><?= $t[$lang]['add_vehicle'] ?></span>
    </a>
    <?php endif; ?>
    <?php if (can('page.prices')): ?>
    <a href="prices.php?lang=<?= $lang ?>" class="nav-link">
        <span class="nav-icon"><svg class="nv-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20.6 13.4 13.4 20.6a2 2 0 0 1-2.8 0L3 13V3h10l7.6 7.6a2 2 0 0 1 0 2.8z"/><circle cx="7.5" cy="7.5" r="1.5"/></svg></span><span class="nv-lbl"><?= $t[$lang]['Prices'] ?></span>
    </a>
    <?php endif; ?>
    <?php if (can('dash.nav_attendance') && can('page.attendance')): ?>
    <a href="attendance.php?lang=<?= $lang ?>" class="nav-link">
        <span class="nav-icon"><svg class="nv-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 11v4a7 7 0 0 1-1.3 4"/><path d="M8.5 7.5A5 5 0 0 1 17 11v2.5a12 12 0 0 1-.6 3.8"/><path d="M6.3 10A6.6 6.6 0 0 1 7 8"/><path d="M5 15.5a9 9 0 0 0 1-4.5"/><path d="M9 13.5v1.5a9 9 0 0 1-1.6 5"/><path d="M5.6 5.5A9 9 0 0 1 21 11v1"/></svg></span><span class="nv-lbl"><?= $lang === 'ar' ? 'بصمة' : 'Basma' ?></span>
    </a>
    <?php endif; ?>
    <button type="button" class="nav-link nav-more-btn" onclick="openMore()">
        <span class="nav-icon"><svg class="nv-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="4" width="6.5" height="6.5" rx="1.8"/><rect x="13.5" y="4" width="6.5" height="6.5" rx="1.8"/><rect x="4" y="13.5" width="6.5" height="6.5" rx="1.8"/><circle cx="16.75" cy="16.75" r="3.25"/></svg></span><span class="nv-lbl"><?= $lang === 'ar' ? 'المزيد' : 'More' ?></span>
    </button>
</nav>

<!-- More menu (extra pages) -->
<div class="more-overlay" id="moreOverlay" onclick="closeMore(event)">
    <div class="more-sheet" onclick="event.stopPropagation(); f1BackLink(event)">
        <div class="more-handle"></div>
        <div class="more-grid">
            <?php if (can('page.forecast')): ?>
            <a href="forecast.php?lang=<?= $lang ?>" class="more-item">
                <span class="mi-icon">📊</span><?= $lang === 'ar' ? 'التوقعات' : 'Forecast' ?>
            </a>
            <?php endif; ?>
            <?php if (can('page.incoming_cars')): ?>
            <a href="incoming_cars.php?lang=<?= $lang ?>" class="more-item">
                <span class="mi-icon">🚚</span><?= $lang === 'ar' ? 'الالوان' : 'Incoming' ?>
            </a>
            <?php endif; ?>
            <?php if (can('page.installments')): ?>
            <a href="installments.php?lang=<?= $lang ?>" class="more-item">
                <span class="mi-icon">🏦</span><?= $lang === 'ar' ? 'التقسيط' : 'Installments' ?>
            </a>
            <?php endif; ?>
            <?php if (can('page.finance')): ?>
            <a href="finance.php?lang=<?= $lang ?>" class="more-item">
                <span class="mi-icon">💳</span><?= $lang === 'ar' ? 'التمويلات' : 'Financing' ?>
            </a>
            <?php endif; ?>
            <?php if (can('page.ads')): ?>
            <a href="ads.php?lang=<?= $lang ?>" class="more-item">
                <span class="mi-icon">📣</span><?= $lang === 'ar' ? 'الإعلانات' : 'Ads' ?>
            </a>
            <?php endif; ?>
            <?php if (can('page.attendance_admin')): ?>
            <a href="attendance_admin.php?lang=<?= $lang ?>" class="more-item">
                <span class="mi-icon">📋</span><?= $lang === 'ar' ? 'سجل البصمة' : 'Attendance Log' ?>
            </a>
            <?php endif; ?>
            <?php if (can('page.users')): ?>
            <a href="users.php?lang=<?= $lang ?>" class="more-item">
                <span class="mi-icon">👥</span><?= $lang === 'ar' ? 'المستخدمون' : 'Users' ?>
            </a>
            <?php endif; ?>
            <a href="#" class="more-item" id="moreTextSize" onclick="event.preventDefault(); if (window.F1App) { F1App.textSize(F1App.isBig() ? 'normal' : 'big'); this.querySelector('b').textContent = F1App.isBig() ? '<?= $lang === 'ar' ? 'كبير' : 'Large' ?>' : '<?= $lang === 'ar' ? 'عادي' : 'Normal' ?>'; }">
                <span class="mi-icon">🔠</span><?= $lang === 'ar' ? 'حجم الخط' : 'Text size' ?>: <b><?= $lang === 'ar' ? 'عادي' : 'Normal' ?></b>
            </a>
            <?php if (can('page.devices')): ?>
            <a href="devices.php?lang=<?= $lang ?>" class="more-item">
                <span class="mi-icon">🔐</span><?= $lang === 'ar' ? 'الأجهزة' : 'Devices' ?>
            </a>
            <?php endif; ?>
            <a href="#" class="more-item" id="moreSound" onclick="event.preventDefault(); if (window.F1App) { F1App.sounds(!F1App.soundsOn()); this.querySelector('b').textContent = F1App.soundsOn() ? '<?= $lang === 'ar' ? 'تشغيل' : 'On' ?>' : '<?= $lang === 'ar' ? 'إيقاف' : 'Off' ?>'; }">
                <span class="mi-icon">🔔</span><?= $lang === 'ar' ? 'الأصوات' : 'Sounds' ?>: <b><?= $lang === 'ar' ? 'تشغيل' : 'On' ?></b>
            </a>
            <a href="logout.php" class="more-item more-item-logout">
                <span class="mi-icon">🚪</span><?= $t[$lang]['logout'] ?>
            </a>
        </div>
    </div>
</div>

<?php /* 🧊 «المخزون ثلاثي الأبعاد فقط» — the admin's switch lives at the bottom of the stop-system page (lockdown.php), folded like the update */ ?>
<button class="scroll-top" id="scrollTop" aria-label="Scroll to top"
        onclick="window.scrollTo({top:0,behavior:'smooth'})">↑</button>

<script>
    const LANG_NO_RESULTS = <?= json_encode($t[$lang]['no_results']) ?>;

    // ══════════════════════════════════════════════════════
    //  Animated quote banner (rotation + admin editing)
    // ══════════════════════════════════════════════════════
    const QUOTES = <?= json_encode(array_values($activeQuotes), JSON_UNESCAPED_UNICODE) ?>;
    const DEFAULT_QUOTES = <?= json_encode(array_values($defaultQuotes), JSON_UNESCAPED_UNICODE) ?>;
    let quoteIdx = <?= (int) $quoteStartIdx ?>;
    const quoteTextEl = document.getElementById('quoteText');

    function rotateQuote() {
        if (!quoteTextEl || QUOTES.length <= 1) return;
        quoteTextEl.classList.add('q-hidden');
        setTimeout(() => {
            quoteIdx = (quoteIdx + 1) % QUOTES.length;
            quoteTextEl.textContent = QUOTES[quoteIdx];
            quoteTextEl.classList.remove('q-hidden');
        }, 450);
    }
    let quoteTimer = setInterval(rotateQuote, 5500);

    // ── Admin editor (only wired if the button exists) ──
    const QE_SAVED = <?= json_encode($lang === 'ar' ? '✓ اتحفظ!' : '✓ Saved!') ?>;
    const QE_ERR   = <?= json_encode($lang === 'ar' ? '⚠️ حدث خطأ، حاول مرة أخرى' : '⚠️ Something went wrong') ?>;

    function openQuoteEditor() {
        const o = document.getElementById('qeOverlay');
        if (o) o.classList.add('open');
    }
    function closeQuoteEditor() {
        const o = document.getElementById('qeOverlay');
        if (o) o.classList.remove('open');
        const s = document.getElementById('qeStatus');
        if (s) s.textContent = '';
    }
    function clearQuotes() {
        const ta = document.getElementById('qeText');
        if (ta) ta.value = '';
        postQuotes('');
    }
    function saveQuotes() {
        const ta = document.getElementById('qeText');
        postQuotes(ta ? ta.value : '');
    }
    async function postQuotes(val) {
        const status = document.getElementById('qeStatus');
        if (status) { status.style.color = '#94a3b8'; status.textContent = '...'; }
        try {
            const res = await fetch('quote_save.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ value: val })
            });
            const data = await res.json();
            if (data && data.ok) {
                // Rebuild the live rotation immediately
                let lines = String(data.value || '').split(/\r\n|\r|\n/).map(s => s.trim()).filter(Boolean);
                if (!lines.length) lines = DEFAULT_QUOTES.slice();
                QUOTES.length = 0; QUOTES.push(...lines);
                quoteIdx = 0;
                if (quoteTextEl) {
                    quoteTextEl.classList.add('q-hidden');
                    setTimeout(() => { quoteTextEl.textContent = QUOTES[0]; quoteTextEl.classList.remove('q-hidden'); }, 300);
                }
                // Update / toggle the "Custom" tag
                const banner = document.getElementById('quoteBanner');
                let tag = banner ? banner.querySelector('.quote-custom-tag') : null;
                const isCustom = lines.length && val.trim() !== '';
                if (isCustom && !tag && banner) {
                    tag = document.createElement('span');
                    tag.className = 'quote-custom-tag';
                    tag.textContent = <?= json_encode($lang === 'ar' ? 'مخصص' : 'Custom') ?>;
                    banner.insertBefore(tag, banner.querySelector('.quote-edit-btn'));
                } else if (!isCustom && tag) {
                    tag.remove();
                }
                if (status) { status.style.color = '#4ade80'; status.textContent = QE_SAVED; }
                setTimeout(closeQuoteEditor, 750);
            } else {
                if (status) { status.style.color = '#f87171'; status.textContent = QE_ERR; }
            }
        } catch (e) {
            if (status) { status.style.color = '#f87171'; status.textContent = QE_ERR; }
        }
    }

    /* ═══════ One filter, three inputs: typed text, status chip, branch chip ═══════
       Every card is already in the page, so filtering happens here instead of
       reloading. That also means the search box has ONE behaviour rather than a
       different one depending on whether you pressed enter. */
    (function () {
        const input   = document.getElementById('searchInput');
        const clearBt = document.getElementById('searchClear');
        const band    = document.getElementById('controlBand');
        const cards   = Array.from(document.querySelectorAll('.vehicle-card[data-search]'));
        const grid    = cards.length ? cards[0].parentElement : null;
        const counter = document.querySelector('.section-count');

        let fStatus = '';
        let fBranch = '';
        let fAge = '';      // '' | new (added in the last 3 days) | old (60+ days) | resold (reserved 7+ days)
        let fBrand = '';
        let emptyMsg = null;
        const unseen = c => c.dataset.seen !== undefined && (+c.dataset.seen < 0 ? +c.dataset.days >= 30 : +c.dataset.seen >= 30);   // never confirmed counts once the car is 30 days old
        const ageOk = c => fAge === '' || (fAge === 'new' ? (+c.dataset.days >= 0 && +c.dataset.days <= 3) : fAge === 'old' ? +c.dataset.days >= 60 : fAge === 'unseen' ? unseen(c) : +c.dataset.resdays >= 7);
        /* the filters are remembered while the app is open, so an automatic refresh keeps your place */
        const keep = () => { try { sessionStorage.setItem('f1cDashF', JSON.stringify({ s: fStatus, b: fBranch, a: fAge, r: fBrand, q: input ? input.value : '' })); } catch (e) {} };

        /* أ/إ/آ → ا, ة → ه, ى → ي, no tashkeel — so "ايدو" finds "إيدو" */
        const norm = s => String(s || '').toLowerCase().replace(/[\u064B-\u065F\u0640]/g, '').replace(/[أإآ]/g, 'ا').replace(/ة/g, 'ه').replace(/ى/g, 'ي').replace(/\s+/g, ' ');
        cards.forEach(c => { c._s = norm(c.getAttribute('data-search')); });

        function apply() {
            const q = input ? norm(input.value.trim()) : '';
            let shown = 0;

            cards.forEach(card => {
                const okText   = q === '' || q.split(' ').every(w => card._s.indexOf(w) !== -1);
                const okStatus = fStatus === '' || card.getAttribute('data-status') === fStatus;
                const okBranch = fBranch === '' || card.getAttribute('data-branch') === fBranch;
                const show = okText && okStatus && okBranch && ageOk(card) && (fBrand === '' || card.dataset.brand === fBrand);
                card.style.display = show ? '' : 'none';
                if (show) shown++;
            });

            if (input && input.parentElement) {
                input.parentElement.classList.toggle('has-text', q !== '');
            }
            // the section count follows what is actually on screen
            if (counter) counter.textContent = shown;

            if (grid) {
                if (!emptyMsg) {
                    emptyMsg = document.createElement('div');
                    emptyMsg.className = 'dash-empty';
                    emptyMsg.innerHTML = '<div class="de-ic">🔍</div><b>' + (LANG_NO_RESULTS || 'No results') + '</b><span>' + <?= json_encode($lang === 'ar' ? 'لا توجد سيارات تطابق البحث والفلاتر المختارة' : 'No cars match the search and the chosen filters', JSON_UNESCAPED_UNICODE) ?> + '</span>' +
                        '<button type="button">✕ ' + <?= json_encode($lang === 'ar' ? 'مسح البحث والفلاتر' : 'Clear search and filters', JSON_UNESCAPED_UNICODE) ?> + '</button>';
                    emptyMsg.querySelector('button').addEventListener('click', clearAll);
                    grid.appendChild(emptyMsg);
                }
                emptyMsg.style.display = (shown === 0 && cards.length > 0) ? '' : 'none';
            }
            document.querySelectorAll('.chip-age').forEach(c => c.classList.toggle('on', c.dataset.age === fAge));
            document.querySelectorAll('.att-i').forEach(c => c.classList.toggle('on', c.dataset.age === fAge));
            document.querySelectorAll('.chip-brand').forEach(c => c.classList.toggle('on', c.dataset.brand === fBrand));
            keep();
        }
        function clearAll() { if (input) input.value = ''; fAge = ''; fBrand = ''; fBranch = ''; setBranch(''); setStatus(''); }
        function setAge(v) { fAge = fAge === v ? '' : v; apply(); }
        function setBrand(v) { fBrand = fBrand === v ? '' : v; apply(); }
        /* «جديدة» / «+60 يوماً» chips with their counts (hidden when there are none) */
        document.querySelectorAll('.chip-age').forEach(function (c) {
            const n = cards.filter(x => c.dataset.age === 'new' ? (+x.dataset.days >= 0 && +x.dataset.days <= 3) : c.dataset.age === 'unseen' ? unseen(x) : +x.dataset.days >= 60).length;
            c.querySelector('.chip-n').textContent = n; c.hidden = n === 0;
            c.addEventListener('click', () => setAge(c.dataset.age));
        });
        document.querySelectorAll('.att-i').forEach(c => c.addEventListener('click', () => { setAge(c.dataset.age); if (fAge && grid) grid.scrollIntoView({ behavior: 'smooth', block: 'start' }); }));
        /* one chip per brand, with its count */
        (function () {
            const box = document.getElementById('brandChips'), sep = document.getElementById('brandSep'); if (!box) return;
            const count = {}; cards.forEach(c => { const b = c.dataset.brand || ''; if (b) count[b] = (count[b] || 0) + 1; });
            const names = Object.keys(count).sort((a, b) => count[b] - count[a]);
            if (names.length < 2) return;
            sep.hidden = false;
            names.forEach(function (b) {
                const el = document.createElement('button'); el.type = 'button'; el.className = 'chip chip-brand'; el.dataset.brand = b;
                el.appendChild(document.createTextNode(b + ' ')); const n = document.createElement('span'); n.className = 'chip-n'; n.textContent = count[b]; el.appendChild(n);
                el.addEventListener('click', () => setBrand(b)); box.appendChild(el);
            });
        })();

        if (input) input.addEventListener('input', apply);
        if (clearBt) clearBt.addEventListener('click', function () {
            input.value = '';
            input.focus();
            apply();
        });

        function setStatus(v) {
            fStatus = v;
            document.querySelectorAll('.chip-status').forEach(function (c) {
                c.classList.toggle('on', (c.getAttribute('data-status') || '') === v);
            });
            document.querySelectorAll('.pill[data-status]').forEach(function (pl) {
                pl.classList.toggle('on', v !== '' && (pl.getAttribute('data-status') || '') === v);
            });
            apply();
        }

        function setBranch(v) {
            fBranch = v;
            document.querySelectorAll('.chip-branch').forEach(function (c) {
                c.classList.toggle('on', (c.getAttribute('data-branch') || '') === v);
            });
            apply();
        }

        document.querySelectorAll('.chip-status').forEach(function (c) {
            const v = c.getAttribute('data-status') || '';
            const n = document.createElement('span'); n.className = 'chip-n'; n.textContent = cards.filter(x => v === '' || x.getAttribute('data-status') === v).length;
            c.appendChild(document.createTextNode(' ')); c.appendChild(n);
            c.addEventListener('click', function () { setStatus(v); });
        });
        document.querySelectorAll('.chip-branch').forEach(function (c) {
            c.addEventListener('click', function () { setBranch(c.getAttribute('data-branch') || ''); });
        });

        /* Tapping a count applies the matching filter, so the numbers navigate
           instead of just sitting there. Tapping the active one clears it. */
        document.querySelectorAll('.pill[data-status]').forEach(function (pl) {
            pl.addEventListener('click', function () {
                const v = pl.getAttribute('data-status') || '';
                setStatus((fStatus === v && v !== '') ? '' : v);
                window.scrollTo({ top: 0, behavior: 'smooth' });
            });
        });

        /* The consignment count opens its own strip rather than filtering cards,
           because those cars are listed there, not in the grid. */
        const pillAmana = document.getElementById('pillAmana');
        if (pillAmana) pillAmana.addEventListener('click', function () {
            const strip = document.getElementById('amanaStrip');
            if (!strip) return;
            if (!strip.classList.contains('open')) toggleAmana();
            strip.scrollIntoView({ behavior: 'smooth', block: 'start' });
        });

        /* Lift the band with a shadow only once it is actually stuck */
        if (band && band.parentElement && 'IntersectionObserver' in window) {
            const probe = document.createElement('div');
            probe.style.cssText = 'height:1px;';
            band.parentElement.insertBefore(probe, band);
            new IntersectionObserver(function (entries) {
                band.classList.toggle('stuck', !entries[0].isIntersecting);
            }).observe(probe);
        }

        try {   // back from an automatic refresh (or a page of the app): same filters as before
            const k = JSON.parse(sessionStorage.getItem('f1cDashF') || 'null');
            if (k && !new URLSearchParams(location.search).get('search')) {
                if (input && k.q) input.value = k.q;
                fAge = k.a || ''; fBrand = (k.r && cards.some(c => c.dataset.brand === k.r)) ? k.r : '';
                if (k.b && document.querySelector('.chip-branch[data-branch="' + String(k.b).replace(/"/g, '\\"') + '"]')) { fBranch = k.b; document.querySelectorAll('.chip-branch').forEach(c => c.classList.toggle('on', (c.getAttribute('data-branch') || '') === fBranch)); }
                if (k.s) { fStatus = k.s; document.querySelectorAll('.chip-status').forEach(c => c.classList.toggle('on', (c.getAttribute('data-status') || '') === fStatus)); document.querySelectorAll('.pill[data-status]').forEach(pl => pl.classList.toggle('on', (pl.getAttribute('data-status') || '') === fStatus)); }
            }
        } catch (e) {}
        apply();   // honour a ?search= value that arrived in the URL
        if (/[?&]find=1\b/.test(location.search) && input) setTimeout(function () { input.focus(); input.scrollIntoView({ block: 'center' }); }, 400);   // the «بحث» shortcut on the app icon

        /* ── sort: newest / longest in stock / price / model (remembered per browser) ── */
        const sortSel = document.getElementById('sortSel');
        function sortCards(mode) {
            if (!grid) return;
            const num = (c, k) => parseFloat(c.dataset[k]) || 0;
            const by = {
                new:   (a, b) => num(b, 'id') - num(a, 'id'),
                old:   (a, b) => num(b, 'days') - num(a, 'days'),
                phigh: (a, b) => num(b, 'price') - num(a, 'price'),
                plow:  (a, b) => (num(a, 'price') || 1e15) - (num(b, 'price') || 1e15),
                model: (a, b) => (a.dataset.model || '').localeCompare(b.dataset.model || ''),
            }[mode] || null;
            if (!by) return;
            cards.slice().sort(by).forEach(c => grid.appendChild(c));
            if (emptyMsg) grid.appendChild(emptyMsg);
        }
        if (sortSel) {
            try {
                const m = new URLSearchParams(location.search).get('sort') || localStorage.getItem('f1cDashSort');   // ?sort=old from the weekly reminder
                if (m && sortSel.querySelector('option[value="' + m + '"]')) { sortSel.value = m; sortCards(m); }
            } catch (e) {}
            sortSel.addEventListener('change', () => { sortCards(sortSel.value); try { localStorage.setItem('f1cDashSort', sortSel.value); } catch (e) {} });
        }
    })();

    /* ── live: tell the user when someone else changed the stock (sold, reserved, moved, added) ── */
    (function () {
        const SIG = <?= json_encode((object)$sigMap) ?>;
        const bar = document.getElementById('liveBar'), txt = document.getElementById('liveTxt');
        const AR = <?= json_encode($lang === 'ar') ?>;
        let busy = false;
        async function pulse() {
            if (busy || document.hidden) return;
            busy = true;
            try {
                const r = await (await fetch('dashboard_pulse.php', { credentials: 'same-origin', cache: 'no-store' })).json();
                if (r && r.ok) {
                    let n = 0;
                    for (const id in r.sig) if (SIG[id] !== r.sig[id]) n++;       // new or changed
                    for (const id in SIG) if (!(id in r.sig)) n++;               // gone (sold …)
                    if (n > 0) {
                        const ids = []; for (const id in r.sig) if (SIG[id] !== r.sig[id]) ids.push(id);
                        try { sessionStorage.setItem('f1cDashBack', JSON.stringify({ y: window.scrollY, ids: ids, t: Date.now() })); } catch (e) {}
                        // nothing open and nothing being typed → the page refreshes itself and comes back to the same place; otherwise the bar asks first
                        const typing = document.activeElement && /^(INPUT|TEXTAREA|SELECT)$/.test(document.activeElement.tagName);
                        const open = document.querySelector('.vc-more[open], .more-overlay.open, .pk-ov.on, .ww-ov.on, .brief-ov.on, .modal.open, .modal-overlay.open, .modal-overlay.show, .f1s-ov.on, [class*="overlay"].active, [class*="modal"].active, dialog[open]');
                        if (!typing && !open) { location.reload(); return; }
                        txt.textContent = AR ? (n === 1 ? 'في تغيير جديد في المخزون' : n + ' تغييرات جديدة في المخزون') : (n === 1 ? '1 change in the stock' : n + ' changes in the stock');
                        bar.classList.add('on');
                    }
                    if (r.act && window.F1CAct) F1CAct.draw(r.online || [], r.act);
                }
            } catch (e) {}
            busy = false;
        }
        setInterval(pulse, 45000);
        document.addEventListener('visibilitychange', () => { if (!document.hidden) pulse(); });
        /* back from a refresh the page did by itself: same scroll position, and the cards that changed flash */
        try {
            const bk = JSON.parse(sessionStorage.getItem('f1cDashBack') || 'null'); sessionStorage.removeItem('f1cDashBack');
            if (bk && Date.now() - bk.t < 20000) {
                requestAnimationFrame(() => { window.scrollTo(0, bk.y || 0);
                    (bk.ids || []).forEach(id => { const c = document.querySelector('.vehicle-card[data-id="' + String(id).replace(/\D/g, '') + '"]'); if (c) c.classList.add('just-changed'); }); });
            }
        } catch (e) {}
        if (document.getElementById('liveAct')) setTimeout(pulse, 400);   // fill "happening now" straight away
    })();

<?php if ($isAdmin): /* the «من أين الآن» script is sent to admins only */ ?>
    /* ── 👥 who is where (admins): refreshed every 30 seconds; 📡 asks for a location (closes their system until it is sent) ── */
    (function () {
        const grid = document.getElementById('wwGrid'); if (!grid) return;
        const AR = <?= json_encode($lang === 'ar') ?>, LANG = <?= json_encode($lang) ?>, CSRF = <?= json_encode((string)($_SESSION['csrf_token'] ?? '')) ?>;
        const esc = s => String(s == null ? '' : s).replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
        const ov = document.getElementById('whoWhere');
        const close = () => ov.classList.remove('on');
        document.getElementById('wwBtn').addEventListener('click', () => { ov.classList.add('on'); load(); });
        document.getElementById('wwX').addEventListener('click', close);
        ov.addEventListener('click', e => { if (e.target === ov) close(); });
        document.addEventListener('keydown', e => { if (e.key === 'Escape') close(); });
        async function load() {
            let r = null;
            try { r = await (await fetch('who_where.php?lang=' + LANG, { credentials: 'same-origin', cache: 'no-store', headers: { Accept: 'application/json' } })).json(); } catch (e) {}
            if (!r || !r.ok) return;
            document.getElementById('wwN').textContent = r.total;
            // a red dot on the button when someone is far from their branch or a location is awaited
            document.getElementById('wwAlert').hidden = !r.branches.some(b => b.people.some(p => p.st === 'far' || p.st === 'wait'));
            document.getElementById('wwAt').textContent = (AR ? 'آخر تحديث ' : 'updated ') + r.at;
            grid.innerHTML = r.branches.map(b => '<div class="ww-b' + (b.people.length ? '' : ' empty') + '"><div class="ww-bh">📍 ' + esc(b.name) + '<span>' + b.people.length + '</span></div>' +
                (b.people.length ? b.people.map(p => '<div class="ww-p"><i class="ww-d ' + p.st + '"></i><div class="t"><b>' + esc(p.name) +
                    (p.online ? '<em class="on">' + (AR ? 'متصل' : 'online') + '</em>' : '') + (p.stopped ? '<em class="st">' + (AR ? 'موقوف' : 'stopped') + '</em>' : '') + '</b>' +
                    '<small>🕘 ' + esc(p.since) + ' · ' + esc(p.for) + '</small><small>' + esc(p.why) + '</small></div>' +
                    '<button type="button" class="ww-ask" data-u="' + p.id + '"' + (p.asking ? ' disabled' : '') + '>📡 ' + (p.asking ? (AR ? 'مطلوب' : 'asked') : (AR ? 'موقعه' : 'locate')) + '</button></div>').join('')
                  : '<div class="ww-none">' + (AR ? 'لا يوجد أحد الآن' : 'Nobody right now') + '</div>') + '</div>').join('');
        }
        grid.addEventListener('click', async e => {
            const b = e.target.closest('.ww-ask'); if (!b || b.disabled) return;
            if (!confirm(AR ? 'طلب موقعه الآن؟ سيُغلق النظام عليه حتى يرسل موقعه.' : 'Ask for his location now? His system closes until he sends it.')) return;
            b.disabled = true;
            try { await fetch('lockdown.php', { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ csrf: CSRF, action: 'ping', uid: +b.dataset.u }) }); } catch (x) {}
            load();
        });
        load(); setInterval(() => { if (!document.hidden) load(); }, 30000);
        document.addEventListener('visibilitychange', () => { if (!document.hidden) load(); });
    })();
<?php endif; ?>
    /* ── 🛡️ branch trust: tap a branch → why it lost points ── */
    (function () {
        const why = document.getElementById('trustWhy'); if (!why) return;
        const AR = <?= json_encode($lang === 'ar') ?>;
        const esc = s => String(s).replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
        document.querySelectorAll('.tr-b').forEach(b => b.addEventListener('click', () => {
            const was = b.classList.contains('on');
            document.querySelectorAll('.tr-b').forEach(x => x.classList.remove('on'));
            if (was) { why.hidden = true; return; }
            b.classList.add('on');
            let rows = []; try { rows = JSON.parse(b.dataset.why || '[]'); } catch (e) {}
            why.innerHTML = '<b>📍 ' + esc(b.dataset.name) + '</b>' + (rows.length ? rows.map(r => '<div><i>' + esc(r[0]) + '</i><span>' + esc(r[1]) + '</span></div>').join('')
                : '<div><span>' + (AR ? '✅ لا توجد أي مخالفة مسجَّلة خلال آخر 30 يوماً' : '✅ Nothing recorded against it in the last 30 days') + '</span></div>') +
                '<a href="lockdown.php?lang=<?= $lang ?>#ldBox">🗃️ ' + (AR ? 'فتح السجل الخاص بالإدارة' : 'Open the admin record') + ' ‹</a>';
            why.hidden = false;
        }));
    })();
    /* ── ☀️ morning brief: once a day on this device, the first time the dashboard is opened ── */
    (function () {
        const ov = document.getElementById('briefOv'); if (!ov) return;
        let seen = ''; try { seen = localStorage.getItem('f1cBrief') || ''; } catch (e) {}
        if (seen === ov.dataset.day || /[?&](more|find)=1\b/.test(location.search)) return;
        const h = new Date().getHours(), hi = document.getElementById('briefHi'), AR = <?= json_encode($lang === 'ar') ?>;
        if (h >= 12) { hi.textContent = hi.textContent.replace(AR ? 'صباح الخير' : 'Good morning', AR ? 'مساء الخير' : (h < 18 ? 'Good afternoon' : 'Good evening')); ov.querySelector('.br-sun').textContent = h < 18 ? '🌤️' : '🌙'; }
        const close = () => { ov.classList.remove('on'); try { localStorage.setItem('f1cBrief', ov.dataset.day); } catch (e) {} };
        const show = () => { if (document.getElementById('f1cWelcome')) { setTimeout(show, 1500); return; } ov.classList.add('on'); };
        setTimeout(show, 600);
        document.getElementById('briefGo').addEventListener('click', close);
        ov.addEventListener('click', e => { if (e.target === ov) close(); });
    })();
    /* ── 🔥 a streak milestone is celebrated once ── */
    (function () {
        const md = document.getElementById('myDay'); if (!md) return;
        const s = +md.dataset.streak, hit = [30, 14, 7, 3].find(n => s >= n); if (!hit) return;
        let last = 0; try { last = +localStorage.getItem('f1cStreakHit') || 0; } catch (e) {}
        if (s < last) { try { localStorage.setItem('f1cStreakHit', '0'); } catch (e) {} last = 0; }   // the streak restarted
        if (hit <= last) return;
        try { localStorage.setItem('f1cStreakHit', String(hit)); } catch (e) {}
        md.classList.add('party');
        document.addEventListener('pointerdown', function once() { document.removeEventListener('pointerdown', once); if (window.F1App) F1App.sound('sale'); }, { once: true });
    })();

    /* ── quick look: tap a car's name → its details and latest history, without leaving the page ── */
    (function () {
        const ov = document.getElementById('pkOv'), box = document.getElementById('pkBox'); if (!ov) return;
        const AR = <?= json_encode($lang === 'ar') ?>, LANG = <?= json_encode($lang) ?>;
        const esc = s => String(s == null ? '' : s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
        const L = AR ? { trim: 'الفئة', color: 'اللون', branch: 'الفرع', chassis: 'الشاسيه', year: 'السنة', notes: 'ملاحظات', hist: '🕘 آخر ما حدث لهذه السيارة', full: '🧭 رحلة السيارة كاملة', wait: 'جاري التحميل…', fail: 'تعذّر تحميل بيانات السيارة', by: 'بواسطة' }
                     : { trim: 'Trim', color: 'Colour', branch: 'Branch', chassis: 'Chassis', year: 'Year', notes: 'Notes', hist: '🕘 Latest on this car', full: '🧭 Full journey', wait: 'Loading…', fail: 'Could not load the car', by: 'by' };
        const close = () => { if (!ov.classList.contains('on')) return; ov.classList.remove('on'); if (window.F1Back) F1Back.shut('pk'); document.dispatchEvent(new Event('f1peekclose')); };
        ov.addEventListener('click', e => { if (e.target === ov || e.target.closest('.pk-x')) close(); });
        /* what the car's card offers this person — the very same buttons (sell, reserve, transfer, edit, journey…): the 3D yard has no cards to tap */
        function cardBits(id) {
            const card = document.querySelector('#invGrid .vehicle-card[data-id="' + String(id).replace(/\D/g, '') + '"]');
            if (!card) return { acts: '', top: '', jr: false };
            const box = document.createElement('div'); box.className = 'pk-do';
            card.querySelectorAll('.vc-acts a.btn, .vc-acts a.vc-mi, .vc-acts form').forEach(el => {
                const k = el.cloneNode(true);
                [k].concat([...k.querySelectorAll('a, button')]).forEach(x => x.classList.remove('btn', 'vc-mi'));
                box.appendChild(k);
            });
            const qr = card.querySelector('.qr-sticker');
            if (qr && typeof window.showQr === 'function') {
                const b = document.createElement('button'); b.type = 'button'; b.className = 'pk-qr'; b.textContent = '🔳 QR';
                b.dataset.ch = qr.dataset.ch || ''; b.dataset.name = qr.dataset.name || ''; b.dataset.qid = qr.dataset.id || '';
                box.appendChild(b);
            }
            let top = '';
            const pr = card.querySelector('.cs-price b'), pl = card.querySelector('.cs-price a.vc-pbtn');
            if (pr) top += '<div class="pk-price">' + (AR ? 'السعر الرسمي' : 'Official price') + ' <b>' + esc(pr.textContent) + '</b>' + (AR ? 'ج.م' : 'EGP') + (pl ? '<a href="' + esc(pl.getAttribute('href')) + '">' + esc(pl.textContent) + '</a>' : '') + '</div>';
            const rm = card.querySelector('.reserved-meta');
            if (rm) top += '<div class="pk-res">' + [...rm.querySelectorAll('span')].map(x => esc(x.textContent.trim())).join(' · ') + '</div>';
            return { acts: box.children.length ? box.outerHTML : '', top: top, jr: !!card.querySelector('.btn-journey') };
        }
        box.addEventListener('click', e => {
            const q = e.target.closest('.pk-qr'); if (!q || typeof window.showQr !== 'function') return;
            window.showQr(q.dataset.ch, q.dataset.name, q.dataset.qid);
        });
        document.addEventListener('keydown', e => { if (e.key === 'Escape') close(); });
        /* a notice popping up at the top (it stays a few seconds) never sits over the sheet's ✕ and buttons — a tap
           there would open the notice instead: the sheet starts just under it, and grows back when it goes */
        let ntObs = null;
        function belowToasts() {
            const st = document.getElementById('ntStack'); if (!st) return;
            let bottom = 0;
            st.querySelectorAll('.nt-card:not(.out)').forEach(c => { bottom = Math.max(bottom, c.getBoundingClientRect().bottom); });
            box.style.setProperty('--nt-h', bottom > 0 ? Math.ceil(bottom + 10) + 'px' : '0px');
            if (!ntObs && window.MutationObserver) { ntObs = new MutationObserver(() => { if (ov.classList.contains('on')) belowToasts(); }); ntObs.observe(st, { childList: true, subtree: true, attributes: true, attributeFilter: ['class'] }); }
        }
        async function open(id) {
            if (!ov.classList.contains('on') && window.F1Back) F1Back.open('pk', close);   // the phone's back closes the sheet
            belowToasts();
            box.innerHTML = '<div class="pk-handle"></div><div class="pk-msg">' + L.wait + '</div>'; ov.classList.add('on');
            let r = null;
            try { r = await (await fetch('car_peek.php?lang=' + LANG + '&id=' + encodeURIComponent(id), { credentials: 'same-origin', cache: 'no-store', headers: { Accept: 'application/json' } })).json(); } catch (e) {}
            if (!r || !r.ok) { box.innerHTML = '<div class="pk-handle"></div><div class="pk-head"><h3></h3><button type="button" class="pk-x">✕</button></div><div class="pk-msg">' + L.fail + '</div>'; return; }
            const c = r.car, f = (l, v, cls, wide) => v ? '<div class="pk-f' + (wide ? ' wide' : '') + '"><label>' + l + '</label><div' + (cls ? ' class="' + cls + '"' : '') + '>' + esc(v) + '</div></div>' : '';
            const cb = cardBits(id);
            box.innerHTML = '<div class="pk-handle"></div><div class="pk-head"><div><h3>' + (c.status === 'reserved' ? '🔒 ' : '🚗 ') + esc(c.title) + '</h3><small>' + esc(c.age) + '</small></div><button type="button" class="pk-x" aria-label="close">✕</button></div>' +
                cb.acts + cb.top +
                '<div class="pk-grid">' + f(L.trim, c.trim) + f(L.year, c.year) + f(L.color, c.color) + f(L.branch, c.branch) + f(L.chassis, c.chassis, 'ch', true) + f(AR ? '👁 آخر تأكيد فعلي' : '👁 Last physically confirmed', c.seen, '', true) + f(L.notes, c.notes, '', true) + '</div>' +
                (r.history.length ? '<div class="pk-h4">' + L.hist + '</div>' + r.history.map(h => '<div class="pk-ev"><div><b>' + esc(h.what) + '</b>' + (h.by ? '<span>' + L.by + ' ' + esc(h.by) + '</span>' : '') + '</div><small>' + esc(h.when) + '</small></div>').join('') : '') +
                (r.timeline && !cb.jr ? '<div class="pk-acts"><a href="' + esc(r.timeline) + '">' + L.full + '</a></div>' : '');
        }
        window.F1Peek = open;   // the branch map opens the same sheet
        document.addEventListener('click', e => {
            const t = e.target.closest('.vc-titles'); if (!t) return;
            const card = t.closest('.vehicle-card[data-id]'); if (!card) return;
            e.preventDefault(); open(card.dataset.id);
        });
    })();

    /* ── ⏱️ countdown to confirm transferred cars ── */
    (function () {
        const bars = [...document.querySelectorAll('.duty-bar')]; if (!bars.length) return;
        const t0 = Date.now();
        const tick = () => bars.forEach(bar => { const s = Math.max(0, +bar.dataset.secs - Math.floor((Date.now() - t0) / 1000)), out = bar.querySelector('#dutyT, .dt-t');
            if (out) out.textContent = Math.floor(s / 3600) + ':' + String(Math.floor(s % 3600 / 60)).padStart(2, '0') + ':' + String(s % 60).padStart(2, '0'); });
        tick(); setInterval(tick, 1000);
    })();

    /* ── ⚡ happening now + 🟢 online ── */
    (function () {
        const box = document.getElementById('liveAct');
        if (!box) return;
        const AR = <?= json_encode($lang === 'ar') ?>, ME = <?= json_encode((string)$_SESSION['username']) ?>;
        const ov = document.getElementById('laOv'), tick = document.getElementById('laTick');
        const esc = s => String(s == null ? '' : s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
        const ago = s => s < 60 ? (AR ? 'الآن' : 'now') : s < 3600 ? (AR ? 'منذ ' + Math.floor(s / 60) + ' د' : Math.floor(s / 60) + 'm') : s < 86400 ? (AR ? 'منذ ' + Math.floor(s / 3600) + ' س' : Math.floor(s / 3600) + 'h') : (AR ? 'منذ ' + Math.floor(s / 86400) + ' يوم' : Math.floor(s / 86400) + 'd');
        const hue = n => { let h = 0; for (const c of n) h = (h * 31 + c.charCodeAt(0)) % 360; return h; };
        let seen = 0; try { seen = +localStorage.getItem('f1cActSeen:' + ME) || 0; } catch (e) {}
        let items = [], ti = 0, timer = 0;
        function rotate() {
            if (!items.length) { tick.textContent = AR ? 'لا يوجد نشاط اليوم بعد' : 'No activity yet'; return; }
            const it = items[ti % items.length]; ti++;
            tick.classList.add('out');
            setTimeout(() => { tick.innerHTML = esc(it.t) + '<small>' + esc(ago(it.a)) + '</small>'; tick.classList.remove('out'); }, 300);
        }
        window.F1CAct = {
            draw(online, act) {
                box.hidden = false;
                items = act.slice(0, 6);
                document.getElementById('laOnN').textContent = online.length;
                document.getElementById('laAv').innerHTML = online.slice(0, 5).map(p => '<i style="background:hsl(' + hue(p.n) + ',65%,45%)" title="' + esc(p.n) + '">' + esc(p.n.charAt(0).toUpperCase()) + '</i>').join('');
                document.getElementById('laPpl').innerHTML = online.length ? online.map(p => '<span>' + esc(p.n) + '</span>').join('') : '<div class="la-empty">—</div>';
                document.getElementById('laList').innerHTML = act.length ? act.map(it =>
                    '<a class="la-it' + (it.id > seen ? ' nw' : '') + '" href="' + esc(it.u || '#') + '"><div><div class="t">' + esc(it.t) + '</div><div class="m">' +
                    esc(ago(it.a)) + (it.by ? ' · ' + (AR ? 'بواسطة ' : 'by ') + esc(it.by) : '') + '</div></div></a>').join('')
                    : '<div class="la-empty">' + (AR ? 'لا يوجد نشاط بعد' : 'Nothing yet') + '</div>';
                const fresh = act.filter(it => it.id > seen).length, nb = document.getElementById('laNew');
                nb.hidden = !fresh; nb.textContent = '+' + fresh;
                if (!timer) { rotate(); timer = setInterval(() => { if (!document.hidden) rotate(); }, 4500); }
            },
        };
        const open = () => {
            ov.classList.add('on');
            try { const ids = items.map(i => i.id); if (ids.length) { seen = Math.max(seen, ...ids); localStorage.setItem('f1cActSeen:' + ME, seen); } } catch (e) {}
            document.getElementById('laNew').hidden = true;
        };
        document.getElementById('laFeed').addEventListener('click', open);
        document.getElementById('laOn').addEventListener('click', open);
        document.getElementById('laX').addEventListener('click', () => ov.classList.remove('on'));
        ov.addEventListener('click', e => { if (e.target === ov) ov.classList.remove('on'); });
        document.addEventListener('keydown', e => { if (e.key === 'Escape') ov.classList.remove('on'); });
    })();

    /* Consignment strip open or closed, remembered per browser */
    function toggleAmana() {
        const strip = document.getElementById('amanaStrip');
        if (!strip) return;
        const open = !strip.classList.contains('open');
        strip.classList.toggle('open', open);
        const head = strip.querySelector('.amana-strip-head');
        if (head) head.setAttribute('aria-expanded', open ? 'true' : 'false');
        try { localStorage.setItem('f1c_amana_open', open ? '1' : '0'); } catch (e) {}
    }
    (function () {
        let open = false;
        try { open = localStorage.getItem('f1c_amana_open') === '1'; } catch (e) {}
        if (open) toggleAmana();
    })();

    // ── "More" menu sheet ──
    function openMore() {
        var sn = document.querySelector('#moreSound b');
        if (sn && window.F1App && !F1App.soundsOn()) sn.textContent = '<?= $lang === 'ar' ? 'إيقاف' : 'Off' ?>';
        var ts = document.querySelector('#moreTextSize b');
        if (ts && window.F1App && F1App.isBig()) ts.textContent = '<?= $lang === 'ar' ? 'كبير' : 'Large' ?>';
        var mo = document.getElementById('moreOverlay');
        if (!mo.classList.contains('open') && window.F1Back) F1Back.open('more', function () { mo.classList.remove('open'); });
        mo.classList.add('open');
    }
    // arriving from another page's «المزيد» (…dashboard.php?more=1): open the sheet straight away
    if (/[?&]more=1\b/.test(location.search)) document.addEventListener('DOMContentLoaded', function () { history.replaceState(null, '', location.pathname + location.search.replace(/[?&]more=1\b/, '').replace(/^&/, '?')); openMore(); });   // (the address tidied first: the sheet's own step goes on top of it)
    function closeMore(e) {
        // close only when tapping the dark overlay (not the sheet itself)
        document.getElementById('moreOverlay').classList.remove('open');
        if (window.F1Back) F1Back.shut('more');
    }

    // ── Scroll to top ──
    const scrollBtn = document.getElementById('scrollTop');
    window.addEventListener('scroll', () => {
        scrollBtn.classList.toggle('visible', window.scrollY > 400);
    }, { passive: true });

    // ══════════════════════════════════════════════════════
    //  WhatsApp Interactive Flow
    // ══════════════════════════════════════════════════════

    let _waMode  = '';
    let _waData  = {};
    let _waPrice = '';
    let _waStep  = 0;

    function waCustomer(name, year, trim, color, custPrice) {
        _waMode  = 'customer';
        _waData  = { name, year, trim, color };
        _waPrice = custPrice;
        startWaFlow();
    }

    function waDealer(name, year, trim, color, tradePrice) {
        _waMode  = 'dealer';
        _waData  = { name, year, trim, color };
        _waPrice = tradePrice;
        startWaFlow();
    }

    function startWaFlow() {
        _waStep = 1;
        buildModal();
        showStep(1);
        document.getElementById('waModal').classList.add('open');
    }

    function buildModal() {
        if (document.getElementById('waModal')) {
            updateStep1();
            return;
        }
        const isAr = document.documentElement.lang === 'ar';

        const div = document.createElement('div');
        div.id = 'waModal';
        div.innerHTML = `
        <div id="waBackdrop"></div>
        <div id="waSheet">
            <div id="waStep1" class="wa-step">
                <div class="wa-step-icon" id="s1icon">💬</div>
                <div class="wa-step-title" id="s1title"></div>
                <div class="wa-step-sub" id="s1sub"></div>
                <div class="wa-car-chip" id="s1chip"></div>
                <div class="wa-btn-row">
                    <button class="wa-btn wa-btn-yes" onclick="stepPriceConfirm()">
                        ${isAr ? '✅ نعم، أضف السعر' : '✅ Yes, include price'}
                    </button>
                    <button class="wa-btn wa-btn-no" onclick="stepNoPrice()">
                        ${isAr ? '❌ لا، بدون سعر' : '❌ No price'}
                    </button>
                </div>
                <button class="wa-close" onclick="closeWa()">✕</button>
            </div>

            <div id="waStep2" class="wa-step" style="display:none;">
                <div class="wa-step-icon">💰</div>
                <div class="wa-step-title">${isAr ? 'تأكيد السعر' : 'Confirm Price'}</div>
                <div class="wa-price-display" id="s2price"></div>
                <div class="wa-step-sub" id="s2sub"></div>
                <div class="wa-edit-wrap" id="s2editWrap" style="display:none;">
                    <input class="wa-price-input" id="s2editInput" type="text"
                           placeholder="${isAr ? 'أدخل السعر (مثال: 850,000 ج.م)' : 'Enter price (e.g. 850,000 EGP)'}">
                </div>
                <div class="wa-btn-row">
                    <button class="wa-btn wa-btn-yes" onclick="stepConfirmPrice()">
                        ${isAr ? '✅ السعر صحيح' : '✅ Price is correct'}
                    </button>
                    <button class="wa-btn wa-btn-edit" onclick="togglePriceEdit()">
                        ${isAr ? '✏️ تعديل السعر' : '✏️ Edit price'}
                    </button>
                </div>
                <button class="wa-back" onclick="showStep(1)">
                    ${isAr ? '← رجوع' : '← Back'}
                </button>
                <button class="wa-close" onclick="closeWa()">✕</button>
            </div>

            <div id="waStep3" class="wa-step" style="display:none;">
                <div class="wa-loading-ring"></div>
                <div class="wa-step-title" id="s3title">
                    ${isAr ? 'جاري تجهيز الرسالة...' : 'Preparing your message...'}
                </div>
                <div class="wa-progress-wrap"><div class="wa-progress-bar" id="waProgress"></div></div>
                <div class="wa-loading-sub" id="s3sub"></div>
            </div>

            <div id="waStep4" class="wa-step" style="display:none;">
                <div class="wa-step-icon">📋</div>
                <div class="wa-step-title">
                    ${isAr ? 'معاينة الرسالة' : 'Message Preview'}
                </div>
                <div class="wa-step-sub">
                    ${isAr ? 'يمكنك تعديل الرسالة قبل الإرسال' : 'You can edit before sending'}
                </div>
                <textarea class="wa-msg-area" id="s4textarea"></textarea>
                <div class="wa-btn-row" style="margin-top:12px;">
                    <button class="wa-btn wa-btn-send" onclick="sendToWhatsApp()">
                        <span>📲</span> ${isAr ? 'إرسال واتساب' : 'Send WhatsApp'}
                    </button>
                </div>
                <button class="wa-back" onclick="showStep(1)">
                    ${isAr ? '← إعادة' : '← Restart'}
                </button>
                <button class="wa-close" onclick="closeWa()">✕</button>
            </div>
        </div>`;
        document.body.appendChild(div);
        document.getElementById('waBackdrop').onclick = closeWa;
    }

    function updateStep1() {
        const isAr = document.documentElement.lang === 'ar';
        const d = _waData;
        const icon  = _waMode === 'dealer' ? '🤝' : '💬';
        const title = _waMode === 'dealer'
            ? (isAr ? 'رسالة تاجر' : 'Dealer Message')
            : (isAr ? 'رسالة عميل' : 'Customer Message');
        const sub = _waMode === 'dealer'
            ? (isAr ? 'هل تريد إضافة سعر التاجر للرسالة؟' : 'Include trade price in message?')
            : (isAr ? 'هل تريد إضافة سعر البيع للرسالة؟' : 'Include selling price in message?');
        document.getElementById('s1icon').textContent  = icon;
        document.getElementById('s1title').textContent = title;
        document.getElementById('s1sub').textContent   = sub;
        document.getElementById('s1chip').textContent  =
            '🚗 ' + d.name + ' ' + d.year + '  |  ' + d.trim + '  |  ' + d.color;
    }

    function showStep(n) {
        [1,2,3,4].forEach(i => {
            const el = document.getElementById('waStep'+i);
            if (el) el.style.display = i === n ? 'flex' : 'none';
        });
        _waStep = n;
        if (n === 1) updateStep1();
    }

    function stepNoPrice() {
        _waPrice = '';
        runLoading();
    }

    function stepPriceConfirm() {
        const isAr = document.documentElement.lang === 'ar';
        showStep(2);
        const el = document.getElementById('s2price');
        if (_waPrice) {
            el.textContent = _waPrice;
            el.style.color = '#22c55e';
            document.getElementById('s2sub').textContent =
                isAr ? 'هل هذا هو السعر الصحيح للإرسال؟' : 'Is this the correct price to send?';
        } else {
            el.textContent = isAr ? '⚠️ لا يوجد سعر مسجل' : '⚠️ No price on record';
            el.style.color = '#f59e0b';
            document.getElementById('s2sub').textContent =
                isAr ? 'يمكنك إدخال السعر يدوياً' : 'You can enter the price manually';
            togglePriceEdit(true);
        }
        document.getElementById('s2editWrap').style.display = 'none';
        document.getElementById('s2editInput').value = '';
    }

    let _editOpen = false;
    function togglePriceEdit(forceOpen) {
        const wrap = document.getElementById('s2editWrap');
        _editOpen = forceOpen === true ? true : !_editOpen;
        wrap.style.display = _editOpen ? 'block' : 'none';
        if (_editOpen && _waPrice) document.getElementById('s2editInput').value = _waPrice;
    }

    function stepConfirmPrice() {
        const edited = document.getElementById('s2editInput').value.trim();
        if (_editOpen && edited) _waPrice = edited;
        runLoading();
    }

    const loadingPhrases = {
        ar: [
            '🔍 جاري جمع بيانات السيارة...',
            '📋 تجهيز تفاصيل العرض...',
            '💼 إضافة معلومات الشركة...',
            '🎨 تنسيق الرسالة...',
            '✅ الرسالة جاهزة!',
        ],
        en: [
            '🔍 Gathering vehicle data...',
            '📋 Preparing offer details...',
            '💼 Adding company information...',
            '🎨 Formatting the message...',
            '✅ Message ready!',
        ]
    };

    function runLoading() {
        showStep(3);
        const lang = document.documentElement.lang === 'ar' ? 'ar' : 'en';
        const phrases = loadingPhrases[lang];
        const bar = document.getElementById('waProgress');
        const sub = document.getElementById('s3sub');
        bar.style.width = '0%';
        bar.style.transition = 'none';
        let i = 0;
        sub.textContent = phrases[0];
        const interval = setInterval(() => {
            i++;
            if (i < phrases.length) {
                sub.textContent = phrases[i];
                bar.style.transition = 'width 1s ease';
                bar.style.width = ((i / (phrases.length - 1)) * 100) + '%';
            }
            if (i >= phrases.length - 1) {
                clearInterval(interval);
                setTimeout(showPreview, 800);
            }
        }, 1000);
        bar.style.transition = 'width .5s ease';
        bar.style.width = '5%';
    }

    function showPreview() {
        const msg = _waMode === 'dealer'
            ? buildDealerMsg(_waData, _waPrice)
            : buildCustomerMsg(_waData, _waPrice);
        document.getElementById('s4textarea').value = msg;
        showStep(4);
    }

    function sendToWhatsApp() {
        const msg = document.getElementById('s4textarea').value;
        window.open('https://wa.me/?text=' + encodeURIComponent(msg), '_blank');
        closeWa();
    }

    function closeWa() {
        const m = document.getElementById('waModal');
        if (m) m.classList.remove('open');
    }

    // ── Message builders (no chassis, no branch) ──
    function buildCustomerMsg(d, price) {
        const priceLine = price ? '\n💰 سعر البيع: *' + price + '*' : '';
        return (
'🚗 فرست 1 كار – First 1 Car\n' +
'موزعون معتمدون لأكبر العلامات التجارية  ✔️\n' +
'✔️ أكتر من براند متاح للتسليم الفوري\n' +
'✔️ أكتر من صالة عرض جاهزة لاستقبالكم\n' +
'✔️ أسرع تسليم وترخيص للسيارة خلال 48 ساعة فقط\n\n' +
'━━━━━━━━━━━━━━━━━━━━\n' +
'🚘 *' + d.name + ' ' + d.year + '*\n' +
'📋 الفئة: ' + d.trim + '\n' +
'🎨 اللون: ' + d.color +
priceLine + '\n' +
'━━━━━━━━━━━━━━━━━━━━\n\n' +
'🎯 عروض خاصة لـ:\n' +
'• ربة المنزل\n• الأجانب\n• العاملين بالخارج\n\n' +
'💥 مفاجآت وعروض حصرية:\n' +
'👈 كاش باك يصل إلى 5%\n' +
'👈 ترخيص هدية\n' +
'👈 تأمين مجاني\n' +
'👈 صيانة مجانية\n\n' +
'📍 اختار عربيتك وانت مطمّن…\n' +
'اعتماد رسمي – سرعة في التسليم – أفضل عروض\n\n' +
'📞 تواصل معنا الآن واحجز عربيتك فورًا عن طريق رسايل الصفحه\n' +
'01117550080 - 01120080191\n' +
'01110440482 - 01120058020\n' +
'01110203098 - 01110203099\n' +
'01120080607 - 01110066487\n' +
'01110070437 - 01110070432\n' +
'01110067528\n\n' +
'🏢 لزيارة فروعنا:\n' +
'الفرع الرئيسي: 62 ش الحجاز - هليوبلوس\nhttps://maps.app.goo.gl/hhjx5xhd8diZjaic9\n☎️ 0226397788 & 0226397555\n\n' +
'فرع مصر الجديدة: 44 ش عبد العزيز فهمي\nhttps://maps.app.goo.gl/G8UGyDD3iftuqBqz5\n☎️ 0226399874\n\n' +
'فرع الجيزة: 164 شارع البحر الأعظم بالجيزة\nhttps://maps.app.goo.gl/6PS5VYpB71HwdR5u6\n☎️ 0235712733\n\n' +
'فرع مدينة نصر: ش عباس العقاد - بعد وندر لاند\n☎️ 0223896441\nhttps://maps.app.goo.gl/fgtksvgnhD1swuuy5\n\n' +
'فرع العاشر من رمضان: الأردنية عمارة 1 - مول دلتا سنتر\nhttps://maps.app.goo.gl/ZH5KtXci7PqTBBBt6\n☎️ 0554359936'
        );
    }

    function buildDealerMsg(d, price) {
        const priceLine = price
            ? '\n💼 سعر التاجر: *' + price + '*'
            : '\n💼 سعر التاجر: يُحدَّد عند التواصل';
        return (
'🏢 *First 1 Car – فرست 1 كار*\n' +
'موزعون معتمدون | B2B\n\n' +
'━━━━━━━━━━━━━━━━━━━━\n' +
'🚘 *' + d.name + ' ' + d.year + '*\n' +
'📋 الفئة: ' + d.trim + '\n' +
'🎨 اللون: ' + d.color +
priceLine + '\n' +
'━━━━━━━━━━━━━━━━━━━━\n\n' +
'✅ السيارة متاحة للاستلام الفوري\n' +
'📄 جميع الأوراق جاهزة\n' +
'🤝 نرحب بالتعامل مع التجار والموزعين\n\n' +
'📞 للتفاصيل والتفاوض:\n' +
'01110440482 - 011102030\n\n' +
'رقم التسجيل الضريبي: 895-607-506'
        );
    }

    // ── امانة: live elapsed timer (admin/manager only) ──
    const AMANA_D = <?= json_encode($t[$lang]['amana_days']) ?>;
    const AMANA_H = <?= json_encode($t[$lang]['amana_hours']) ?>;
    function tickAmana() {
        const now = Math.floor(Date.now() / 1000);
        document.querySelectorAll('.amana-timer-pill').forEach(el => {
            const start = parseInt(el.dataset.start || '0', 10);
            if (!start) { el.textContent = '⏱ —'; return; }
            let s = now - start; if (s < 0) s = 0;
            const days  = Math.floor(s / 86400);
            const hours = Math.floor((s % 86400) / 3600);
            const mins  = Math.floor((s % 3600) / 60);

            // Clean format: show the two most relevant units
            let txt;
            if (days > 0)       txt = days + AMANA_D + ' ' + hours + AMANA_H;
            else if (hours > 0) txt = hours + AMANA_H + ' ' + mins + 'm';
            else                txt = mins + 'm';
            el.textContent = '⏱ ' + txt;

            // Urgency color: green < 3d, amber 3–7d, red > 7d
            el.classList.remove('t-fresh', 't-warn', 't-late');
            if (days >= 7)      el.classList.add('t-late');
            else if (days >= 3) el.classList.add('t-warn');
            else                el.classList.add('t-fresh');
        });
    }
    tickAmana();
    setInterval(tickAmana, 60000);

    // ── امانة: return-car modal ──
    function openReturn(carId, carName) {
        document.getElementById('returnCarId').value = carId;
        document.getElementById('returnCarName').textContent = carName;
        document.getElementById('amanaReturnModal').classList.add('open');
    }
    function closeReturn() {
        document.getElementById('amanaReturnModal').classList.remove('open');
    }
    function submitReturn() {
        const branch = document.getElementById('returnBranch').value;
        if (!branch) { document.getElementById('returnBranch').style.borderColor = '#ef4444'; return; }
        document.getElementById('amanaReturnForm').submit();
    }
</script>

<style>
/* ── WhatsApp Modal ── */
#waModal { display:none; }
#waModal.open { display:block; }

#waBackdrop {
    position:fixed; inset:0; z-index:2000;
    background:rgba(2,6,23,.85); backdrop-filter:blur(6px);
}
#waSheet {
    position:fixed; z-index:2001;
    bottom:0; left:0; right:0;
    background: linear-gradient(180deg,#0f1a2e,#0a1220);
    border-top:1px solid rgba(34,197,94,.25);
    border-radius:28px 28px 0 0;
    padding:28px 22px 40px;
    max-height:90vh; overflow-y:auto;
    box-shadow:0 -20px 60px rgba(0,0,0,.6);
    animation:sheetUp .35s cubic-bezier(.2,.8,.2,1);
}
@keyframes sheetUp { from{transform:translateY(100%);} to{transform:translateY(0);} }

.wa-step {
    display:flex; flex-direction:column; align-items:center;
    gap:14px; text-align:center; position:relative;
}
.wa-step-icon { font-size:52px; line-height:1; }
.wa-step-title { font-size:22px; font-weight:900; color:#f1f5f9; }
.wa-step-sub { font-size:14px; color:#94a3b8; max-width:340px; line-height:1.5; }

.wa-car-chip {
    background:rgba(34,197,94,.08); border:1px solid rgba(34,197,94,.2);
    border-radius:50px; padding:8px 18px;
    font-size:13px; font-weight:700; color:#86efac;
    max-width:100%; text-align:center;
}

.wa-btn-row { display:flex; gap:10px; flex-wrap:wrap; justify-content:center; margin-top:4px; }
.wa-btn {
    height:50px; padding:0 24px; border:none; border-radius:14px;
    font-weight:800; font-size:15px; cursor:pointer; font-family:inherit;
    transition:transform .2s, box-shadow .2s;
}
.wa-btn:hover { transform:translateY(-2px); }
.wa-btn-yes  { background:linear-gradient(90deg,#16a34a,#22c55e); color:#001a08; box-shadow:0 6px 20px rgba(34,197,94,.3); }
.wa-btn-no   { background:#1e2d40; color:#94a3b8; border:1px solid rgba(255,255,255,.1); }
.wa-btn-edit { background:rgba(147,51,234,.2); color:#c084fc; border:1px solid rgba(147,51,234,.3); }
.wa-btn-send { background:linear-gradient(90deg,#16a34a,#22c55e); color:#001a08; font-size:16px; padding:0 32px; height:54px; box-shadow:0 8px 24px rgba(34,197,94,.35); display:flex; align-items:center; gap:8px; }

.wa-price-display { font-size:36px; font-weight:900; padding:16px 28px; background:rgba(0,0,0,.25); border-radius:18px; border:1px solid rgba(34,197,94,.2); min-width:200px; }

.wa-edit-wrap { width:100%; }
.wa-price-input {
    width:100%; height:52px; border:2px solid rgba(147,51,234,.4); outline:none;
    background:#0d1526; color:white; padding:0 16px;
    border-radius:14px; font-size:16px; font-family:inherit; text-align:center;
    transition:border-color .2s;
}
.wa-price-input:focus { border-color:#9333ea; box-shadow:0 0 0 3px rgba(147,51,234,.2); }

.wa-loading-ring {
    width:80px; height:80px; border-radius:50%;
    border:4px solid rgba(34,197,94,.15);
    border-top-color:#22c55e; border-right-color:#9333ea;
    animation:spin 1s linear infinite;
    box-shadow:0 0 30px rgba(34,197,94,.2);
    margin-bottom:4px;
}
@keyframes spin { to{transform:rotate(360deg);} }
.wa-progress-wrap { width:100%; max-width:320px; height:6px; background:rgba(255,255,255,.07); border-radius:50px; overflow:hidden; }
.wa-progress-bar { height:100%; width:0%; background:linear-gradient(90deg,#22c55e,#9333ea); border-radius:50px; transition:width 1s ease; }
.wa-loading-sub { font-size:14px; color:#94a3b8; min-height:24px; }

.wa-msg-area {
    width:100%; height:280px; resize:vertical; min-height:180px;
    background:#0a1220; border:1px solid rgba(34,197,94,.2);
    border-radius:16px; color:#e2e8f0; font-size:13px; line-height:1.7;
    padding:14px; font-family:'Segoe UI',Tahoma,sans-serif; outline:none;
    direction:rtl;
}
.wa-msg-area:focus { border-color:rgba(34,197,94,.5); box-shadow:0 0 0 3px rgba(34,197,94,.1); }

.wa-back { background:none; border:none; color:#64748b; font-size:13px; font-weight:700; cursor:pointer; font-family:inherit; margin-top:4px; }
.wa-back:hover { color:#94a3b8; }
.wa-close { position:absolute; top:-8px; inset-inline-end:0; background:none; border:none; color:#64748b; font-size:22px; cursor:pointer; line-height:1; }
.wa-close:hover { color:#ef4444; }
</style>

<?php if ($canAmanaActions && !empty($amanaCarsList)): ?>
<!-- امانة: Return-to-branch modal (permission-gated) -->
<div class="amana-modal-overlay" id="amanaReturnModal">
    <div class="amana-modal">
        <h3>🔄 <?= $t[$lang]['amana_return_title'] ?></h3>
        <div class="modal-car" id="returnCarName">—</div>
        <form method="POST" action="consignment_return.php?lang=<?= $lang ?>" id="amanaReturnForm">
            <input type="hidden" name="car_id" id="returnCarId" value="">
            <label for="returnBranch"><?= $t[$lang]['amana_return_to'] ?></label>
            <select name="return_branch" id="returnBranch" required>
                <option value=""><?= $lang === 'ar' ? 'اختر الفرع' : 'Select branch' ?></option>
                <?php foreach ($amanaBranches as $b): ?>
                    <option value="<?= htmlspecialchars($b['name']) ?>">
                        <?= htmlspecialchars($lang === 'ar' ? ($b['name_ar'] ?: $b['name']) : ($b['name_en'] ?: $b['name'])) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <div class="amana-modal-actions">
                <button type="button" class="modal-cancel" onclick="closeReturn()"><?= $t[$lang]['amana_cancel'] ?></button>
                <button type="button" class="modal-confirm" onclick="submitReturn()"><?= $t[$lang]['amana_return_confirm'] ?></button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<?php if ($canQuotesEdit): ?>
<!-- Quote editor (permission-gated) -->
<div class="qe-overlay" id="qeOverlay" onclick="if(event.target===this)closeQuoteEditor()">
    <div class="qe-box">
        <div class="qe-head">
            <h3>✏️ <?= $lang === 'ar' ? 'تعديل عبارات اللوحة' : 'Edit Banner Quotes' ?></h3>
            <button type="button" class="qe-x" onclick="closeQuoteEditor()">✕</button>
        </div>
        <p class="qe-hint">
            <?= $lang === 'ar'
                ? 'اكتب كل عبارة في سطر منفصل، وستتبدّل تلقائياً على اللوحة. وإذا حذفت كل النص وحفظت، تعود العبارات الأصلية تلقائياً.'
                : 'Write one quote per line — they rotate automatically on the banner. Clear everything and save to restore the original quotes.' ?>
        </p>
        <textarea class="qe-textarea" id="qeText" placeholder="<?= $lang === 'ar' ? 'عبارة في كل سطر...' : 'One quote per line...' ?>"><?= htmlspecialchars($customQuotesRaw) ?></textarea>
        <div class="qe-actions">
            <button type="button" class="qe-btn qe-clear" onclick="clearQuotes()"><?= $lang === 'ar' ? '🗑 مسح ورجوع للأصلي' : '🗑 Clear & restore' ?></button>
            <button type="button" class="qe-btn qe-save" onclick="saveQuotes()"><?= $lang === 'ar' ? '💾 حفظ' : '💾 Save' ?></button>
        </div>
        <div class="qe-status" id="qeStatus"></div>
    </div>
</div>
<?php endif; ?>

<?php include 'chatbot_widget.php'; ?>

<!-- ══ per-car QR modal ══ -->
<div class="qr-modal" id="qrModal">
    <div class="qr-box">
        <div class="qr-name" id="qrName"></div>
        <div class="qr-ch" id="qrCh"></div>
        <div class="qr-panel"><div id="qrHolder" style="width:230px;height:230px"></div></div>
        <div id="qrErr" style="display:none;color:#fca5a5;font-size:12px;margin-top:10px">⚠️ QR library blocked — check internet</div>
        <div class="qr-hint"><?= $t[$lang]['qr_hint'] ?></div>
        <div class="qr-actions">
            <?php if (can('qr.manage')): ?>
            <a class="qr-print" id="qrPrint" href="#"><?= $t[$lang]['qr_print'] ?></a>
            <?php endif; ?>
            <button type="button" class="qr-close" id="qrClose"><?= $t[$lang]['qr_close'] ?></button>
        </div>
    </div>
</div>
<script>
(function(){
    var modal = document.getElementById('qrModal');
    var lib = null;
    /* qrcodejs (davidshimjs) — global QRCode constructor, renders into a div */
    function ensureQrLib(){
        if (lib) return lib;
        lib = new Promise(function(resolve, reject){
            if (window.QRCode && window.QRCode.CorrectLevel) { resolve(); return; }
            var urls = ['https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js',
                        'https://cdn.jsdelivr.net/npm/davidshimjs-qrcodejs@0.0.2/qrcode.min.js'];
            (function tryUrl(i){
                if (i >= urls.length) { lib = null; reject(); return; }
                var s = document.createElement('script');
                s.src = urls[i];
                s.onload  = function(){ (window.QRCode && window.QRCode.CorrectLevel) ? resolve() : tryUrl(i+1); };
                s.onerror = function(){ tryUrl(i+1); };
                document.head.appendChild(s);
            })(0);
        });
        return lib;
    }
    window.__ensureQrLib = ensureQrLib;
    window.showQr = function(chassis, name, id){
        document.getElementById('qrName').textContent = '🚗 ' + name;
        document.getElementById('qrCh').textContent = chassis;
        document.getElementById('qrErr').style.display = 'none';
        var pr = document.getElementById('qrPrint');
        if (pr) pr.href = 'qr_stickers.php?lang=<?= $lang ?>&ids=' + id;
        if (!modal.classList.contains('show') && window.F1Back) F1Back.open('qr', function () { modal.classList.remove('show'); });
        modal.classList.add('show');
        var url = location.origin + '/qr.php?c=' + encodeURIComponent(chassis);
        var holder = document.getElementById('qrHolder');
        holder.innerHTML = '';
        ensureQrLib().then(function(){
            new QRCode(holder, {
                text: url, width: 230, height: 230,
                colorDark: '#0f172a', colorLight: '#ffffff',
                correctLevel: QRCode.CorrectLevel.M
            });
        }).catch(function(){
            document.getElementById('qrErr').style.display = 'block';
        });
    };
    function qrShut(){ modal.classList.remove('show'); if (window.F1Back) F1Back.shut('qr'); }
    document.getElementById('qrClose').addEventListener('click', qrShut);
    modal.addEventListener('click', function(e){ if (e.target === modal) qrShut(); });
})();

/* ══ on-card QR stickers: lazy render as cards scroll into view ══ */
(function(){
    var stickers = document.querySelectorAll('.qr-sticker');
    if (!stickers.length) return;

    function renderSticker(el){
        if (el.dataset.done) return;
        el.dataset.done = '1';
        window.__ensureQrLib().then(function(){
            var holder = el.querySelector('.qs');
            holder.classList.remove('qs-wait');
            holder.innerHTML = '';
            /* draw at 96px, CSS scales down to 44px → extra crisp */
            new QRCode(holder, {
                text: location.origin + '/qr.php?c=' + encodeURIComponent(el.getAttribute('data-ch')),
                width: 96, height: 96,
                colorDark: '#0f172a', colorLight: '#ffffff',
                correctLevel: QRCode.CorrectLevel.M
            });
        }).catch(function(){ /* keep placeholder pattern */ });
    }

    if ('IntersectionObserver' in window) {
        var io = new IntersectionObserver(function(entries){
            entries.forEach(function(en){
                if (en.isIntersecting){ renderSticker(en.target); io.unobserve(en.target); }
            });
        }, { rootMargin: '260px' });
        stickers.forEach(function(el){ io.observe(el); });
    } else {
        stickers.forEach(renderSticker);
    }

    /* tap → the full scannable modal (same one as before) */
    stickers.forEach(function(el){
        el.addEventListener('click', function(){
            showQr(el.getAttribute('data-ch'), el.getAttribute('data-name'), el.getAttribute('data-id'));
        });
    });
})();
</script>
<?php include __DIR__ . '/notify_popup.php'; ?>
<?php include __DIR__ . '/notify_prompt.php'; ?>

<script>
/* ═══ cards v2: «⋯» menus, view switch (cards / list / by model), calm pop-ups ═══ */
(function () {
    var AR = <?= json_encode($lang === 'ar') ?>;
    /* «⋯» — one menu open at a time; a tap outside closes it */
    document.addEventListener('toggle', function (e) {
        var d = e.target; if (!d.classList || !d.classList.contains('vc-more') || !d.open) return;
        document.querySelectorAll('.vc-more[open]').forEach(function (o) { if (o !== d) o.open = false; });
        var m = d.querySelector('.vc-menu'); if (!m) return;
        m.style.bottom = ''; m.style.top = '';
        // up or down: whichever side has room between the sticky bar on top and the bottom menu
        var r = d.getBoundingClientRect(), band = document.getElementById('controlBand'), nav = document.querySelector('.bottom-nav');
        var topLimit = band ? band.getBoundingClientRect().bottom : 0, botLimit = nav ? nav.getBoundingClientRect().top : window.innerHeight;
        var above = r.top - topLimit, below = botLimit - r.bottom, need = m.offsetHeight + 12;
        if (above < need && below > above) { m.style.bottom = 'auto'; m.style.top = 'calc(100% + 8px)'; }
        // still not enough room: bring the menu into view
        var mr = m.getBoundingClientRect();
        if (mr.top < topLimit) window.scrollBy({ top: mr.top - topLimit - 10, behavior: 'smooth' });
        else if (mr.bottom > botLimit) window.scrollBy({ top: mr.bottom - botLimit + 10, behavior: 'smooth' });
    }, true);
    document.addEventListener('click', function (e) {
        if (!e.target.closest('.vc-more')) document.querySelectorAll('.vc-more[open]').forEach(function (o) { o.open = false; });
    });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') document.querySelectorAll('.vc-more[open]').forEach(function (o) { o.open = false; }); });

    /* views */
    var grid = document.getElementById('invGrid'), wrap = document.getElementById('grpWrap'), sw = document.getElementById('vwSwitch');
    if (grid && sw) {
        var KEY = 'f1cDashView', view = 'cards';
        try { view = localStorage.getItem(KEY) || 'cards'; } catch (e) {}
        if (view !== 'map') view = 'cards';   // two views now: the cards, and the map («قائمة» and «حسب الموديل» were taken out)
        var pill = sw.querySelector('.vw-pill'), mapNew = sw.querySelector('.vw-new'), SEEN = 'f1cMapSeen';
        try { if (mapNew && !localStorage.getItem(SEEN)) mapNew.hidden = false; } catch (e) {}   // «جديد» until the map is opened once on this device
        function vwPill(still) {   // the highlight under the chosen view (it slides; the first time it is just there)
            var b = sw.querySelector('button.on'); if (!pill || !b || !b.offsetWidth) return;
            pill.classList.toggle('still', !!still);
            pill.style.width = b.offsetWidth + 'px'; pill.style.transform = 'translateX(' + b.offsetLeft + 'px)';
            sw.classList.add('has-pill');
            if (still) { void pill.offsetWidth; pill.classList.remove('still'); }
        }
        function vwIn(el) { if (!el) return; el.classList.remove('vw-in'); void el.offsetWidth; el.classList.add('vw-in'); }
        [grid, document.getElementById('yd'), wrap].forEach(function (el) { if (el) el.addEventListener('animationend', function (e) { if (e.target === el) el.classList.remove('vw-in'); }); });
        window.addEventListener('resize', function () { vwPill(true); });
        if (document.fonts && document.fonts.ready) document.fonts.ready.then(function () { vwPill(true); });
        var esc = function (t) { return String(t).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); };
        function buildGroups() {
            var g = {}, order = [];
            grid.querySelectorAll('.vehicle-card[data-search]').forEach(function (c) {
                if (c.style.display === 'none') return;   // follows the search, status and branch filters
                var k = (c.dataset.title || '') + '|' + (c.dataset.year || '');
                if (!g[k]) { g[k] = { t: c.dataset.title, y: c.dataset.year, n: 0, col: {}, br: {}, old: 0, res: 0, q: c.dataset.title }; order.push(k); }
                var x = g[k]; x.n++;
                var cl = c.dataset.colorLabel || '?'; (x.col[cl] = x.col[cl] || { n: 0, hex: c.dataset.hex }).n++;
                var bl = c.dataset.branchLabel || '?'; x.br[bl] = (x.br[bl] || 0) + 1;
                if (+c.dataset.days >= 60) x.old++;
                if (c.dataset.status === 'reserved') x.res++;
            });
            order.sort(function (a, b) { return g[b].n - g[a].n || g[a].t.localeCompare(g[b].t); });
            wrap.innerHTML = order.length ? order.map(function (k) {
                var x = g[k];
                return '<button type="button" class="grp" data-q="' + esc(x.q) + '">' +
                    '<div class="grp-top"><div class="grp-t">🚗 ' + esc(x.t) + ' <small>· ' + esc(x.y) + '</small></div><div class="grp-n">' + x.n + '</div></div>' +
                    '<div class="grp-row">' + Object.keys(x.col).map(function (c) { return '<span class="grp-c"><i class="vc-dot" style="background:' + x.col[c].hex + '"></i>' + esc(c) + ' ×' + x.col[c].n + '</span>'; }).join('') + '</div>' +
                    '<div class="grp-row">' + Object.keys(x.br).map(function (b) { return '<span class="grp-b">📍 ' + esc(b) + ' · ' + x.br[b] + '</span>'; }).join('') + '</div>' +
                    ((x.res || x.old) ? '<div class="grp-meta">' + (x.res ? '<span class="res">🔒 ' + x.res + (AR ? ' محجوزة' : ' reserved') + '</span>' : '') + (x.old ? '<span class="old">⏳ ' + x.old + (AR ? ' أكثر من 60 يوماً' : ' over 60 days') + '</span>' : '') + '</div>' : '') +
                    '</button>';
            }).join('') : '<div style="grid-column:1/-1;text-align:center;color:#64748b;padding:30px">🔍 ' + (AR ? 'لا توجد نتائج' : 'No results') + '</div>';
        }
        function setView(v, keep) {   // keep: not remembered on this device (3D only, or its fallback)
            if (v !== 'map') v = 'cards';
            var was = view; view = v;
            if (!keep) { try { localStorage.setItem(KEY, v); } catch (e) {} }
            sw.querySelectorAll('button').forEach(function (b) { b.classList.toggle('on', b.dataset.v === v); });
            vwPill(!sw.classList.contains('has-pill'));
            if (v === 'map' && mapNew && !mapNew.hidden && !keep) { mapNew.hidden = true; try { localStorage.setItem(SEEN, '1'); } catch (e) {} vwPill(true); }
            if (was !== v) vwIn(v === 'map' ? (document.getElementById('yd') && !document.getElementById('yd').hidden ? document.getElementById('yd') : wrap) : grid);
            grid.classList.toggle('view-list', v === 'list');
            grid.classList.toggle('view-groups', v === 'groups' || v === 'map');
            wrap.classList.toggle('on', v === 'groups' || v === 'map');
            wrap.classList.toggle('map', v === 'map');
            if (v === 'groups') buildGroups();
            if (v === 'map') { if (!ydShow()) buildMap(); } else ydHide();
        }
        /* 🗺 branch map: every branch is a lot, every car a dot in its own colour.
           gold ring = reserved · red pulse = 60+ days · ✨ = new · 🚚 = on its way and not confirmed yet */
        function buildMap() {
            var lots = {}, order = [];
            grid.querySelectorAll('.vehicle-card[data-search]').forEach(function (c) {
                if (c.style.display === 'none') return;
                var b = c.dataset.branchLabel || '?';
                if (!lots[b]) { lots[b] = []; order.push(b); }
                lots[b].push(c);
            });
            order.sort(function (a, b) { return lots[b].length - lots[a].length; });
            var rpBar = '<div class="rp-bar"><button type="button" class="rp-go" id="rpGo">▶ ' + (AR ? 'ما تحرّك اليوم' : 'What moved today') + '</button>'
                + (ydCan() ? '<button type="button" class="rp-go" id="ydTo3d">🧊 ' + (AR ? 'ثلاثي الأبعاد' : '3D yard') + '</button>' : '') + '<span class="rp-cap" id="rpCap"></span></div>';
            wrap.innerHTML = order.length ? rpBar + order.map(function (b) {
                var cars = lots[b], res = 0, old = 0, road = 0;
                var dots = cars.map(function (c, i) {
                    var d = +c.dataset.days, cls = 'lot-d' + (c.dataset.status === 'reserved' ? ' res' : '') + (d >= 60 ? ' old' : '') + (d >= 0 && d <= 3 ? ' new' : '') + (c.dataset.road === '1' ? ' road' : '');
                    if (c.dataset.status === 'reserved') res++; if (d >= 60) old++; if (c.dataset.road === '1') road++;
                    return '<button type="button" class="' + cls + '" data-id="' + c.dataset.id + '" style="--c:' + (c.dataset.hex || '#64748b') + ';--h:' + (c.style.getPropertyValue('--heat') || 210) + ';--i:' + i + '" title="' + esc((c.dataset.title || '') + ' · ' + (c.dataset.colorLabel || '')) + '" aria-label="' + esc(c.dataset.title || '') + '"></button>';
                }).join('');
                return '<section class="lot" data-lot="' + esc(b) + '"><header><b>📍 ' + esc(b) + '</b><span class="lot-n">' + cars.length + '</span></header>' +
                    '<div class="lot-meta">' + (res ? '<i class="res">🔒 ' + res + '</i>' : '') + (old ? '<i class="old">⏳ ' + old + '</i>' : '') + (road ? '<i class="road">🚚 ' + road + '</i>' : '') + '</div>' +
                    '<div class="lot-grid">' + dots + '</div></section>';
            }).join('') + '<div class="lot-leg"><span><i class="lot-d res" style="--c:#94a3b8"></i>' + (AR ? 'محجوزة' : 'Reserved') + '</span><span><i class="lot-d old" style="--c:#94a3b8"></i>' + (AR ? '+60 يوماً' : '60+ days') + '</span><span><i class="lot-d new" style="--c:#94a3b8"></i>' + (AR ? 'جديدة' : 'New') + '</span><span><i class="lot-d road" style="--c:#94a3b8"></i>' + (AR ? 'في الطريق' : 'On the way') + '</span></div>'
              : '<div style="grid-column:1/-1;text-align:center;color:#64748b;padding:30px">🔍 ' + (AR ? 'لا توجد نتائج' : 'No results') + '</div>';
        }
        wrap.addEventListener('click', function (e) { var d = e.target.closest('.lot-d[data-id]'); if (d && window.F1Peek) F1Peek(d.dataset.id); });
        /* ▶ «ما تحرّك اليوم»: today's events play on the map — a car drives between branches, drops in when added, leaves when sold, glows gold when reserved */
        var rpBusy = false;
        function rpSleep(ms) { return new Promise(function (ok) { setTimeout(ok, ms); }); }
        function rpLot(name) { var l = null; wrap.querySelectorAll('.lot').forEach(function (x) { if (x.dataset.lot === name) l = x; }); return l; }
        function rpPoint(lot) { var r = (lot || wrap).getBoundingClientRect(); return { x: r.left + r.width / 2, y: r.top + Math.min(r.height / 2, 90) }; }
        function rpFly(from, to, hex, icon, ms) {
            var d = document.createElement('div'); d.className = 'rp-dot'; d.style.background = hex || '#64748b'; d.textContent = icon || ''; d.style.left = from.x + 'px'; d.style.top = from.y + 'px';
            document.body.appendChild(d);
            var a = d.animate([{ transform: 'translate(0,0) scale(.6)', opacity: 0 }, { transform: 'translate(0,0) scale(1.15)', opacity: 1, offset: .15 },
                               { transform: 'translate(' + (to.x - from.x) + 'px,' + (to.y - from.y) + 'px) scale(1)', opacity: 1, offset: .85 }, { transform: 'translate(' + (to.x - from.x) + 'px,' + (to.y - from.y) + 'px) scale(.6)', opacity: 0 }],
                              { duration: ms, easing: 'cubic-bezier(.4,0,.2,1)' });
            return new Promise(function (ok) { a.onfinish = function () { d.remove(); ok(); }; });
        }
        async function replay(btn) {
            if (rpBusy) return; rpBusy = true; btn.disabled = true;
            var cap = document.getElementById('rpCap'), r = null;
            try { r = await (await fetch('day_replay.php?lang=' + (AR ? 'ar' : 'en'), { credentials: 'same-origin', cache: 'no-store', headers: { Accept: 'application/json' } })).json(); } catch (e) {}
            var evs = (r && r.ok) ? r.events : [];
            if (!evs.length) { cap.textContent = AR ? 'لا توجد حركة في المخزون اليوم حتى الآن' : 'Nothing has moved in the stock today yet'; rpBusy = false; btn.disabled = false; return; }
            var slow = matchMedia('(prefers-reduced-motion: reduce)').matches ? 300 : 1100;
            var T = AR ? { move: '🚚 نقل', add: '➕ أُضيفت', sold: '💰 بيعت', res: '🔒 حُجزت', unres: '🔓 أُلغي حجزها' } : { move: '🚚 Moved', add: '➕ Added', sold: '💰 Sold', res: '🔒 Reserved', unres: '🔓 Unreserved' };
            for (var i = 0; i < evs.length; i++) {
                var e = evs[i], to = rpLot(e.to), from = e.from ? rpLot(e.from) : null;
                cap.innerHTML = esc(T[e.k] + ' ' + e.car + (e.k === 'move' ? ': ' + e.from + ' ← ' + e.to : ' · ' + e.to)) + '<small>' + esc(e.at) + ' · ' + (i + 1) + '/' + evs.length + '</small>';
                [from, to].forEach(function (l) { if (l) l.classList.add(e.k === 'res' ? 'rp-gold' : 'rp-on'); });
                (to || from || wrap).scrollIntoView({ block: 'center', behavior: 'smooth' });
                await rpSleep(260);
                var pt = rpPoint(to), pf = rpPoint(from);
                if (e.k === 'move') await rpFly(pf, pt, e.hex, '🚚', slow);
                else if (e.k === 'add') await rpFly({ x: pt.x, y: pt.y - 120 }, pt, e.hex, '➕', slow * .8);
                else if (e.k === 'sold') await rpFly(pt, { x: pt.x, y: pt.y - 130 }, e.hex, '💰', slow * .8);
                else await rpFly(pt, pt, e.k === 'res' ? '#fbbf24' : e.hex, e.k === 'res' ? '🔒' : '🔓', slow * .7);
                if (window.F1App && i < 12) F1App.sound(e.k === 'sold' ? 'ok' : 'msg');
                [from, to].forEach(function (l) { if (l) l.classList.remove('rp-on', 'rp-gold'); });
                await rpSleep(140);
            }
            cap.textContent = AR ? '✓ انتهى العرض — ' + (evs.length === 1 ? 'حركة واحدة' : evs.length === 2 ? 'حركتان' : evs.length + (evs.length <= 10 ? ' حركات' : ' حركة')) + ' اليوم' : '✓ Done — ' + evs.length + ' events today';
            rpBusy = false; btn.disabled = false;
        }
        wrap.addEventListener('click', function (e) { var b = e.target.closest('#rpGo'); if (b) replay(b); });
        /* 🌡 stock heat: every card (and every dot on the map) is tinted by how long the car has been in stock */
        (function () {
            var hb = document.getElementById('heatBtn'), leg = document.getElementById('heatLeg'); if (!hb) return;
            grid.querySelectorAll('.vehicle-card[data-days]').forEach(function (c) { var d = Math.max(0, Math.min(90, +c.dataset.days || 0)); c.style.setProperty('--heat', Math.round(210 - d / 90 * 210)); });
            function setHeat(on) {
                hb.classList.toggle('on', on); hb.setAttribute('aria-pressed', on ? 'true' : 'false'); grid.classList.toggle('heat', on); wrap.classList.toggle('heat', on); if (leg) leg.hidden = !on;
                try { localStorage.setItem('f1cDashHeat', on ? '1' : '0'); } catch (e) {}
            }
            hb.addEventListener('click', function () { setHeat(!hb.classList.contains('on')); });
            try { if (localStorage.getItem('f1cDashHeat') === '1') setHeat(true); } catch (e) {}
        })();
        /* 🧊 «ساحة الفروع ثلاثية الأبعاد»: the branch map as a 3D car yard (yard3d.js — loaded only here, only on a device that can run it) */
        var yd = document.getElementById('yd'), yard = null, ydBusy = false, ydFailed = false, ydTopOn = false;
        var INV3D = !!(yd && yd.dataset.only === '1'), ydHitOpen = false;   // the admin's «المخزون ثلاثي الأبعاد فقط»
        var coarse = false; try { coarse = matchMedia('(pointer: coarse)').matches; } catch (e) {}
        function ydPref() { try { return localStorage.getItem('f1cYard3d') || ''; } catch (e) { return ''; } }
        var ydGLok = null;
        function ydGL() {   // WebGL 2, what the 3D engine needs — asked once: each test canvas holds a GPU context until it is let go
            if (ydGLok === null) {
                ydGLok = false;
                try { var g = document.createElement('canvas').getContext('webgl2'); if (g) { ydGLok = true; var lc = g.getExtension('WEBGL_lose_context'); if (lc) lc.loseContext(); } } catch (e) {}
            }
            return ydGLok;
        }
        function ydStrong() {   // strong enough to open the map in 3D by itself
            var nv = navigator, ios = /iP(hone|ad|od)/.test(nv.userAgent) || (nv.platform === 'MacIntel' && nv.maxTouchPoints > 1);
            if (!ios && (nv.hardwareConcurrency || 4) < 4) return false;   // iPhone/iPad: Safari always says 2 cores (a privacy rule), so it tells nothing there
            if (nv.deviceMemory && nv.deviceMemory < 2) return false;       // 1 GB or less (Chrome rounds down: a 3 GB phone says 2)
            return true;
        }
        function ydCan() {   // the 3D yard can run here (the flat map then offers «🧊 ثلاثي الأبعاد»)
            if (!yd || ydFailed) return false;
            return ydPref() === 'force' || ydGL();
        }
        function ydWant() {   // the map opens in 3D: chosen on this device, or a device strong enough
            if (!ydCan()) return false;
            if (INV3D) return true;   // 3D only: whatever was chosen before on this device
            var p = ydPref();
            return p === '3d' || p === 'force' || (p !== '2d' && ydStrong());
        }
        function ydData() {   // every car on the page, by branch (the filters only dim them, so the yard never jumps around)
            var ll = {}; try { ll = JSON.parse(yd.dataset.ll || '{}'); } catch (e) {}
            var lots = {}, order = [];
            grid.querySelectorAll('.vehicle-card[data-id]').forEach(function (c) {
                var k = c.dataset.branch || '?', d = +c.dataset.days;
                if (!lots[k]) { lots[k] = { key: k, label: c.dataset.branchLabel || k, ll: ll[k] || null, cars: [] }; order.push(k); }
                var tt = c.dataset.title || '', bb = c.dataset.brand || '', nm = (bb && tt.indexOf(bb) === 0 ? tt.slice(bb.length) : tt).trim() || tt;
                lots[k].cars.push({ id: +c.dataset.id, hex: c.dataset.hex || '#64748b', title: tt + ' ' + (c.dataset.year || ''), name: nm,
                    res: c.dataset.status === 'reserved', old: d >= 60, isNew: d >= 0 && d <= 3, road: c.dataset.road === '1' });
            });
            order.sort(function (a, b) { return lots[b].cars.length - lots[a].cars.length; });
            return { lots: order.map(function (k) { return lots[k]; }) };
        }
        var ydLiveT = 0;
        function ydLive() {   // the day's events, played in the yard over and over — fetched again every two minutes
            clearTimeout(ydLiveT);
            if (!yard) return;
            fetch('day_replay.php?lang=' + (AR ? 'ar' : 'en'), { credentials: 'same-origin', cache: 'no-store', headers: { Accept: 'application/json' } })
                .then(function (r) { return r.json(); }).then(function (r) { if (yard && r && r.ok) yard.live(r.events || []); }).catch(function () {});
            ydLiveT = setTimeout(ydLive, 120000);
        }
        function chipText(c) { var k = c.cloneNode(true), n = k.querySelector('.chip-n'); if (n) n.remove(); return k.textContent.replace(/\s+/g, ' ').trim(); }
        function chipNum(c) { var n = c.querySelector('.chip-n'); return n ? n.textContent.trim() : ''; }
        function ydFilters() {   // 3D only: the branches and the makes, right over the yard (the same filters the cards had)
            var box = document.getElementById('ydFilt'); if (!box) return;
            if (!document.body.classList.contains('inv3d')) { box.innerHTML = ''; return; }
            var brs = [].slice.call(document.querySelectorAll('#cbChips .chip-branch')), mk = [].slice.call(document.querySelectorAll('#brandChips .chip-brand')), un = document.querySelector('#cbChips .chip-age[data-age="unseen"]'), h = '';
            if (brs.length) h += '<div class="ydf-row" role="group"><span class="ydf-l" aria-hidden="true">📍</span>' + brs.map(function (c) {
                var n = chipNum(c); return '<button type="button" data-fb="' + esc(c.getAttribute('data-branch') || '') + '" class="' + (c.classList.contains('on') ? 'on' : '') + '">' + esc(chipText(c).replace(/^📍\s*/, '')) + (n ? '<b>' + esc(n) + '</b>' : '') + '</button>';
            }).join('') + '</div>';
            if (mk.length || un) h += '<div class="ydf-row" role="group"><span class="ydf-l" aria-hidden="true">🚗</span>'
                + (mk.length ? '<button type="button" data-ft="" class="' + (mk.some(function (c) { return c.classList.contains('on'); }) ? '' : 'on') + '">' + (AR ? 'كل الأنواع' : 'All makes') + '</button>' : '')
                + mk.map(function (c) { var n = chipNum(c); return '<button type="button" data-ft="' + esc(c.dataset.brand || '') + '" class="' + (c.classList.contains('on') ? 'on' : '') + '">' + esc(c.dataset.brand || '') + (n ? '<b>' + esc(n) + '</b>' : '') + '</button>'; }).join('')
                + (un ? '<button type="button" data-fu class="' + (un.classList.contains('on') ? 'on' : '') + '">' + esc(chipText(un)) + (chipNum(un) ? '<b>' + esc(chipNum(un)) + '</b>' : '') + '</button>' : '') + '</div>';
            box.innerHTML = h;
        }
        function ydFitH() {   // 3D only: the yard as tall as the screen leaves under its filters and buttons and over the bottom bar
            if (!yd || !document.body.classList.contains('inv3d')) return;
            var st = document.getElementById('ydStage'), nav = document.querySelector('.bottom-nav'); if (!st) return;
            var above = Math.round(st.getBoundingClientRect().top - yd.getBoundingClientRect().top), nh = nav ? Math.max(0, Math.round(window.innerHeight - nav.getBoundingClientRect().top)) : 0;
            if (above > 0 && above < 600) yd.style.setProperty('--yd-above', above + 'px');
            if (nh < 200) yd.style.setProperty('--yd-nav', nh + 'px');
        }
        var ydPanelKey = '', ydSeen = '', ydPlaying = false;   // ydSeen: the cars the yard was last told to show (so a style that changes nothing is let be)
        function ydSig(m) { return m ? m.join(',') : '*'; }
        function ydDays(d) { return d < 0 ? '' : d === 0 ? (AR ? '✨ اليوم' : '✨ today') : (AR ? '🕒 منذ ' + (d === 1 ? 'يوم' : d === 2 ? 'يومين' : d + (d <= 10 ? ' أيام' : ' يوماً')) : '🕒 ' + d + ' d'); }
        function ydPanel(key, fly) {   // a branch's cars on the left — one tap flies to the car and opens it
            var side = document.getElementById('ydSide'); if (!side) return;
            if (!key) { var had = !!ydPanelKey; side.hidden = true; side.innerHTML = ''; ydPanelKey = ''; yd.classList.remove('yd-side-on'); if (yard) { yard.numbers(null); yard.inset(0); } ydHits(); if (had && window.F1Back) F1Back.shut('ydside'); return; }
            if (!ydPanelKey && window.F1Back) F1Back.open('ydside', function () { ydBranch(''); });   // the phone's back closes the list (every branch again)
            ydPanelKey = key;
            var all = [].slice.call(grid.querySelectorAll('.vehicle-card[data-id]')).filter(function (c) { return c.dataset.branch === key; });
            var shown = all.filter(function (c) { return c.style.display !== 'none'; });
            shown.sort(function (a, b) { return (a.dataset.title || '').localeCompare(b.dataset.title || '') || (+a.dataset.days) - (+b.dataset.days); });
            var label = all[0] ? (all[0].dataset.branchLabel || key) : key, n = shown.length;
            side.innerHTML = '<header><span><b>📍 ' + esc(label) + '</b><small>' + (AR ? (n === 1 ? 'سيارة واحدة' : n === 2 ? 'سيارتان' : n + (n <= 10 ? ' سيارات' : ' سيارة')) : n + ' cars') + (shown.length < all.length ? (AR ? ' — حسب البحث' : ' — matching') : '') + '</small></span>'
                + '<button type="button" data-side-x aria-label="' + (AR ? 'إغلاق' : 'Close') + '">✕</button></header><div class="yd-list">'
                + (n ? shown.map(function (c, j) {
                    var d = +c.dataset.days, ic = c.dataset.status === 'reserved' ? '🔒' : c.dataset.road === '1' ? '🚚' : d >= 60 ? '⏳' : (d >= 0 && d <= 3) ? '✨' : '';
                    return '<button type="button" class="yd-row" data-pid="' + c.dataset.id + '"><i style="border-color:' + esc(c.dataset.hex || '#64748b') + '">' + (j + 1) + '</i><span><b>' + esc(c.dataset.title || '') + '</b><small>' + esc([c.dataset.year, c.dataset.colorLabel].filter(Boolean).join(' · ')) + '</small>' + (ydDays(d) ? '<small>' + esc(ydDays(d)) + '</small>' : '')
                        + (c.dataset.chassis ? '<small class="ch"><span>' + (AR ? 'الشاسيه ' : 'Chassis ') + '</span><bdi>' + esc(c.dataset.chassis) + '</bdi></small>' : '')
                        + (c.dataset.notes ? '<small class="nt">📝 ' + esc(c.dataset.notes) + '</small>' : '') + '</span>' + (ic ? '<em>' + ic + '</em>' : '') + '</button>';
                }).join('') : '<div class="none">' + (AR ? 'لا توجد سيارة مطابقة في هذا الفرع' : 'No matching car in this branch') + '</div>') + '</div>';
            side.hidden = false; yd.classList.add('yd-side-on');
            var nums = {}; shown.forEach(function (c, j) { nums[c.dataset.id] = j + 1; });
            if (yard) { yard.numbers(nums); yard.inset(side.offsetWidth); }   // the same numbers over the cars · the yard's view moves to the part the list leaves
            ydHits();
            if (fly) requestAnimationFrame(function () { requestAnimationFrame(function () { if (yard) yard.lot(key); }); });   // the yard is narrower now: the branch fitted in it
        }
        function ydBranch(k) {   // a branch chosen (its chip over the yard, or its sign in the yard) — '' = every branch
            var chip = null;
            document.querySelectorAll('#cbChips .chip-branch').forEach(function (c) { if ((c.dataset.branch || '') === String(k || '')) chip = c; });
            if (chip && !chip.classList.contains('on')) chip.click();
            if (k) ydPanel(k, true); else { ydPanel(''); if (yard) yard.home(); }
            setTimeout(ydFilters, 0);
        }
        function ydPanelMark(id) { document.querySelectorAll('#ydSide .yd-row').forEach(function (r) { r.classList.toggle('on', r.dataset.pid === String(id)); }); }
        function ydHits() {   // 3D only: the cars a search or a filter leaves, as buttons — one tap flies to the car and opens it
            var box = document.getElementById('ydHits'); if (!box) return;
            if (!document.body.classList.contains('inv3d') || ydPanelKey) { box.hidden = true; return; }   // a branch's list is open: it says it all
            var m = ydMatch();
            if (!m) { box.hidden = true; box.innerHTML = ''; return; }
            box.hidden = false;
            if (!m.length) { box.innerHTML = '<span class="msg">🔍 ' + (AR ? 'لا توجد سيارة مطابقة' : 'No matching car') + '</span>'; return; }
            if (m.length > 12) { box.innerHTML = '<span class="msg">🔍 ' + m.length + (AR ? ' سيارة مطابقة مضاءة في الساحة — اكتب أكثر لتظهر هنا بالاسم' : ' matching cars are lit in the yard — type more to list them here') + '</span>'; return; }
            box.innerHTML = m.map(function (id) {
                var c = grid.querySelector('.vehicle-card[data-id="' + id + '"]'); if (!c) return '';
                return '<button type="button" data-hit="' + id + '"><i style="background:' + esc(c.dataset.hex || '#64748b') + '"></i>' + (c.dataset.status === 'reserved' ? '🔒 ' : '') + esc((c.dataset.title || '') + ' ' + (c.dataset.year || '')) + ' · ' + esc(c.dataset.colorLabel || '') + ' · ' + esc(c.dataset.branchLabel || '') + '</button>';
            }).join('');
        }
        function ydMatch() {   // the cars the search and filters leave (null = all of them)
            var all = grid.querySelectorAll('.vehicle-card[data-id]'), ids = [];
            all.forEach(function (c) { if (c.style.display !== 'none') ids.push(+c.dataset.id); });
            return ids.length === all.length ? null : ids;
        }
        function ydHint() {
            var h = document.getElementById('ydHint'); if (!h) return;
            var full = yd.classList.contains('full');
            h.textContent = AR ? (full ? (coarse ? '👆 إصبع للتدوير · إصبعان للتكبير والتحريك · اضغط سيارة لعرضها' : '🖱 اسحب للتدوير · العجلة للتكبير · اضغط سيارة لعرضها')
                                       : (coarse ? '👆 اضغط فرعاً لترى سياراته · اسحب للتدوير · إصبعان للتكبير' : '🖱 اضغط فرعاً لترى سياراته · اسحب للتدوير · Ctrl + العجلة للتكبير'))
                               : (full ? (coarse ? '👆 One finger turns · two zoom and move · tap a car to open it' : '🖱 Drag to turn · wheel to zoom · click a car to open it')
                                       : (coarse ? '👆 Tap a branch to see its cars · swipe to turn · two fingers zoom' : '🖱 Click a branch to see its cars · drag to turn · Ctrl + wheel to zoom'));
        }
        function ydChips() {
            if (!yard) return;
            var k = yard.counts();
            document.querySelectorAll('#ydChips button').forEach(function (b) {
                var f = b.dataset.f, n = f === 'all' ? k.all : (k[f] || 0);
                b.querySelector('b').textContent = n; b.hidden = f !== 'all' && !n;
            });
        }
        function ydStart() {
            try {
                yard = F1Yard.create(document.getElementById('ydStage'), { ar: AR, onPick: function (id) { ydPanelMark(id); if (window.F1Peek) F1Peek(id); }, onLot: function (key) { ydBranch(key); }, onFail: ydLost });
                yard.set(ydData());
                var m = ydMatch(); ydSeen = ydSig(m); if (m) yard.match(m);
                if (ydTopOn) yard.view('top');
                ydChips(); ydHint(); ydHits(); ydFilters(); ydLive();
                if (ydPanelKey) ydPanel(ydPanelKey, true);
                document.getElementById('ydLoad').hidden = true;
                if (INV3D) {   // from another page with ?search= and exactly one car: open it
                    var q = new URLSearchParams(location.search).get('search'), mm = ydMatch();
                    if (q && mm && mm.length === 1 && window.F1Peek) setTimeout(function () { yard.match(mm); ydHitOpen = true; F1Peek(mm[0]); }, 500);
                }
            } catch (e) { ydFail(); }
        }
        var ydRebuilt = 0;
        function ydLost() {   // the phone took the 3D's graphics memory back (the app was in the background a while): the yard is built again when it is on screen
            if (ydRebuilt >= 4) { ydFail(); return; }   // it keeps happening: the cards, so the work goes on
            ydRebuilt++;
            var again = function () {
                if (document.hidden) { document.addEventListener('visibilitychange', function v() { if (!document.hidden) { document.removeEventListener('visibilitychange', v); setTimeout(again, 250); } }); return; }
                try { if (yard) yard.destroy(); } catch (e) {}
                yard = null;
                document.querySelectorAll('#ydStage canvas').forEach(function (c) { c.remove(); });
                document.getElementById('ydLoad').hidden = false;
                if (yd && !yd.hidden) ydStart();
            };
            setTimeout(again, 150);
        }
        /* leaving the page (a car's «نقل», «بيع», the bottom bar…): the 3D lets go of the phone's graphics memory first.
           An iPhone keeps the page in memory for «back», and the next page opens with the room it needs. Shown again
           from that memory, the page loads afresh: the stock as it is now (a car just moved shows where it went) */
        var ydLeft = false;
        window.addEventListener('pagehide', function () {
            clearTimeout(ydLiveT);
            if (!yard) return;
            try { yard.destroy(); } catch (e) {}
            yard = null; ydLeft = true;
            document.querySelectorAll('#ydStage canvas').forEach(function (c) { c.remove(); });
            var l = document.getElementById('ydLoad'); if (l) l.hidden = false;
        });
        // (some phones say «pagehide» when another app is opened, and the page was never left: back on it, the yard is built again)
        function ydBack() { if (ydLeft && !yard && yd && !yd.hidden && !ydFailed && window.F1Yard && !document.hidden) { ydLeft = false; ydStart(); } }
        window.addEventListener('pageshow', function (e) { if (e.persisted) { location.reload(); return; } ydBack(); });
        document.addEventListener('visibilitychange', ydBack);
        window.addEventListener('focus', ydBack);
        function ydFail() {   // no 3D on this device after all: the flat map, as before
            ydFailed = true;
            if (yard) { try { yard.destroy(); } catch (e) {} yard = null; }
            ydFull(false); if (yd) yd.hidden = true;
            if (document.body.classList.contains('inv3d')) { document.body.classList.remove('inv3d'); ydHits(); setView('cards', true); return; }   // no 3D here after all: the cards, so the work goes on
            if (view === 'map') { wrap.classList.add('on'); buildMap(); }
        }
        function ydShow() {   // → true when the 3D yard stands in for the flat map
            if (!ydWant()) return false;
            yd.hidden = false; wrap.classList.remove('on'); ydHint();
            if (yard) { var m = ydMatch(); ydSeen = ydSig(m); yard.pause(false); yard.match(m); return true; }
            if (window.F1Yard) { ydStart(); return true; }
            if (!document.getElementById('ydScript')) {
                var sc = document.createElement('script'); sc.id = 'ydScript'; sc.src = 'yard3d.js?v=<?= (int)@filemtime(__DIR__ . '/yard3d.js') ?>'; /* a new upload is never served from a phone's cache */ sc.async = true;
                sc.onload = function () { if (!window.F1Yard) ydFail(); else if (view === 'map' && !yard) ydStart(); };
                sc.onerror = ydFail;
                document.head.appendChild(sc);
            }
            return true;
        }
        function ydHide() { if (yard) { yard.stop(); yard.pause(true); } ydFull(false); if (yd) yd.hidden = true; }
        function ydFull(on) {
            if (!yd) return;
            var was = yd.classList.contains('full');
            if (window.F1Back && !!on !== was) { if (on) F1Back.open('ydfull', function () { ydFull(false); }); else F1Back.shut('ydfull'); }   // the phone's back leaves the full screen
            yd.classList.toggle('full', !!on); document.body.classList.toggle('yd-on-full', !!on);
            if (yard) yard.full(!!on);
            ydHint();
        }
        if (yd) {
            if (window.ResizeObserver) { var ydRo = new ResizeObserver(function () { ydFitH(); }); [document.getElementById('ydFilt'), document.getElementById('ydHits'), yd.querySelector('.yd-bar')].forEach(function (x) { if (x) ydRo.observe(x); }); }
            window.addEventListener('resize', ydFitH);
            document.getElementById('ydFilt').addEventListener('click', function (e) {
                var b = e.target.closest('button'); if (!b) return;
                var q = function (sel, v) { return document.querySelector(sel.replace('%', window.CSS && CSS.escape ? CSS.escape(v) : v.replace(/"/g, '\\"'))); };
                if (b.hasAttribute('data-fb')) ydBranch(b.getAttribute('data-fb'));   // a branch: only its cars lit, its list on the left, the camera there
                else if (b.hasAttribute('data-ft')) {
                    var m = b.getAttribute('data-ft'), cur = document.querySelector('#brandChips .chip-brand.on');
                    if (!m) { if (cur) cur.click(); } else { var mc = q('#brandChips .chip-brand[data-brand="%"]', m); if (mc) mc.click(); }
                    if (ydPanelKey) ydPanel(ydPanelKey, false);
                } else if (b.hasAttribute('data-fu')) { var u = document.querySelector('#cbChips .chip-age[data-age="unseen"]'); if (u) u.click(); if (ydPanelKey) ydPanel(ydPanelKey, false); }
                setTimeout(ydFilters, 0);
            });
            document.getElementById('ydSide').addEventListener('click', function (e) {
                if (e.target.closest('[data-side-x]')) {   // closed: back to every branch
                    var all = document.querySelector('#cbChips .chip-branch[data-branch=""]'), cur = document.querySelector('#cbChips .chip-branch.on');
                    if (all && cur && cur !== all) all.click();
                    ydPanel(''); setTimeout(ydFilters, 0);
                    return;
                }
                var r = e.target.closest('[data-pid]'); if (!r) return;
                ydPanelMark(r.dataset.pid);
                if (yard) yard.pick(r.dataset.pid);   // the camera goes to it, its name lit
                if (window.F1Peek) F1Peek(r.dataset.pid);
            });
            document.getElementById('ydHits').addEventListener('click', function (e) {
                var b = e.target.closest('[data-hit]'); if (!b) return;
                if (yard) { yard.match([+b.dataset.hit]); ydHitOpen = true; }   // the camera goes to it
                if (window.F1Peek) F1Peek(b.dataset.hit);
            });
            if ('IntersectionObserver' in window) new IntersectionObserver(function (en) {   // the robot and ↑ step aside while the yard is on screen
                document.body.classList.toggle('yd-inview', !yd.hidden && en[0].isIntersecting && en[0].intersectionRatio >= 0.3);
                if (yard) yard.idle(yd.hidden || !en[0].isIntersecting);   // off the screen: the live events wait
            }, { threshold: [0, 0.3, 0.6] }).observe(yd);
            document.addEventListener('f1peekclose', function () {   // closed after a search button: back to what the search shows (a car tapped in the yard leaves the camera where it is)
                if (ydHitOpen && yard && !yd.hidden) { var m = ydMatch(); ydSeen = ydSig(m); yard.match(m); }
                ydHitOpen = false;
            });
            document.getElementById('ydChips').addEventListener('click', function (e) {
                var b = e.target.closest('button[data-f]'); if (!b || !yard) return;
                document.querySelectorAll('#ydChips button').forEach(function (x) { x.classList.toggle('on', x === b); });
                yard.focus(b.dataset.f);
            });
            document.getElementById('ydTop').addEventListener('click', function () {
                ydTopOn = !ydTopOn; this.classList.toggle('on', ydTopOn); this.setAttribute('aria-pressed', ydTopOn ? 'true' : 'false');
                var tl = ydTopOn ? (AR ? 'مائل' : 'Tilted') : (AR ? 'من أعلى' : 'From above');
                this.innerHTML = (ydTopOn ? '↗ ' : '⬇ ') + '<span class="yd-l">' + tl + '</span>'; this.title = tl;
                if (yard) yard.view(ydTopOn ? 'top' : 'angle');
            });
            document.getElementById('ydFull').addEventListener('click', function () { ydFull(!yd.classList.contains('full')); });
            document.getElementById('ydX').addEventListener('click', function () { ydFull(false); });
            // Esc leaves the full screen yard — unless a car's quick look is open over it (Esc closes that first)
            document.addEventListener('keydown', function (e) {
                var pk = document.getElementById('pkOv');
                if (e.key === 'Escape' && yd.classList.contains('full') && !(pk && pk.classList.contains('on'))) ydFull(false);
            }, true);
            document.getElementById('yd2d').addEventListener('click', function () {
                try { localStorage.setItem('f1cYard3d', '2d'); } catch (e) {}
                ydHide(); if (view === 'map') { wrap.classList.add('on'); buildMap(); }
            });
            wrap.addEventListener('click', function (e) {
                if (!e.target.closest('#ydTo3d')) return;
                try { localStorage.setItem('f1cYard3d', '3d'); } catch (e2) {}
                if (!ydShow()) buildMap();
            });
            /* ▶ «ما تحرّك اليوم» in the yard: each car drives where it went, the camera following */
            document.getElementById('ydPlay').addEventListener('click', async function () {
                if (!yard) return;
                if (ydBusy) { if (ydPlaying) yard.stop(); return; }   // ⏹ while it plays: it stops
                if (ydPanelKey) ydPanel('');   // the replay goes over every branch: the list steps aside
                var btn = this, cap = document.getElementById('ydCap'), r = null, was = btn.innerHTML, wasT = btn.title;
                ydBusy = true; btn.disabled = true;
                try { r = await (await fetch('day_replay.php?lang=' + (AR ? 'ar' : 'en'), { credentials: 'same-origin', cache: 'no-store', headers: { Accept: 'application/json' } })).json(); } catch (e) {}
                var all = (r && r.ok) ? r.events : [], evs = all.slice(-12), cut = all.length > evs.length;   // the last dozen (a long day would play for minutes)
                cap.classList.add('on');
                if (evs.length) {
                    ydPlaying = true; btn.disabled = false; btn.innerHTML = '⏹ <span class="yd-l">' + (AR ? 'إيقاف' : 'Stop') + '</span>'; btn.title = AR ? 'إيقاف' : 'Stop';
                    cap.textContent = AR ? '⏳ لحظة… يبدأ العرض' : '⏳ One moment…';   // (the live note on screen ends first)
                    var T = AR ? { move: '🚚 نقل', add: '➕ أُضيفت', sold: '💰 بيعت', res: '🔒 حُجزت', unres: '🔓 أُلغي حجزها' } : { move: '🚚 Moved', add: '➕ Added', sold: '💰 Sold', res: '🔒 Reserved', unres: '🔓 Unreserved' };
                    await yard.replay(evs, function (i, e) {
                        cap.innerHTML = esc(T[e.k] + ' ' + e.car + (e.k === 'move' ? ': ' + e.from + ' ← ' + e.to : ' · ' + e.to)) + '<small>' + esc(e.at) + ' · ' + (i + 1) + '/' + evs.length + '</small>';
                        if (window.F1App && i < 12) F1App.sound(e.k === 'sold' ? 'ok' : 'msg');
                    });
                    ydPlaying = false; btn.innerHTML = was; btn.title = wasT;
                    var tdy = r && r.today >= evs.length;   // a quiet day shows the week's last events
                    cap.textContent = AR ? '✓ انتهى العرض — ' + (cut ? 'آخر ' : '') + (evs.length === 1 ? 'حركة واحدة' : evs.length === 2 ? 'حركتان' : evs.length + (evs.length <= 10 ? ' حركات' : ' حركة')) + (tdy ? ' اليوم' : ' (آخر الحركات)') : '✓ Done — ' + (cut ? 'the last ' : '') + evs.length + (tdy ? ' events today' : ' recent events');
                } else cap.textContent = AR ? 'لا توجد حركة في المخزون اليوم حتى الآن' : 'Nothing has moved in the stock today yet';
                setTimeout(function () { cap.classList.remove('on'); }, 3500);
                ydBusy = false; btn.disabled = false;
            });
        }
        sw.addEventListener('click', function (e) { var b = e.target.closest('button[data-v]'); if (b) setView(b.dataset.v); });
        /* a model tapped in «by model» → its cars */
        wrap.addEventListener('click', function (e) {
            var b = e.target.closest('.grp'); if (!b) return;
            var inp = document.getElementById('searchInput');
            if (inp) { inp.value = b.dataset.q; inp.dispatchEvent(new Event('input', { bubbles: true })); }
            setView('cards');
            grid.scrollIntoView({ behavior: 'smooth', block: 'start' });
        });
        /* the filters show / hide cards: keep «by model» in step */
        var tmr = null;
        new MutationObserver(function () {
            if (view !== 'groups' && view !== 'map') return;
            clearTimeout(tmr);
            tmr = setTimeout(view === 'groups' ? buildGroups : (yard && !yd.hidden) ? function () {   // the 3D yard dims what the filters leave out
                var m = ydMatch(), sig = ydSig(m);
                if (sig === ydSeen) return;   // (a style that did not show or hide a car: the yard stays as it is)
                ydSeen = sig;
                yard.match(m, !!ydPanelKey); ydHits(); ydFilters();
                if (ydPanelKey) { ydPanel(ydPanelKey, false); yard.lot(ydPanelKey); }   // a branch's list is open: the camera stays on that branch
            } : buildMap, 80);
        })
            .observe(grid, { subtree: true, attributes: true, attributeFilter: ['style'] });
        if (INV3D && ydCan()) {   // 🧊 3D only: the yard is the stock view, right under the search
            document.body.classList.add('inv3d');
            var band = document.getElementById('controlBand'); if (band && band.parentNode) band.parentNode.insertBefore(yd, band.nextSibling);
            setView('map', true); ydFitH();
        }
        else setView(view);
    }

    document.querySelectorAll('.nv2 .nav-link').forEach(function (l) {
        l.addEventListener('pointerdown', function () { l.classList.add('nv-tap'); setTimeout(function () { l.classList.remove('nv-tap'); }, 220); });
    });
    /* the robot steps aside while scrolling, and keeps quiet while another notice is on screen */
    var st = null;
    window.addEventListener('scroll', function () {
        document.body.classList.add('dash-scrolling');
        clearTimeout(st); st = setTimeout(function () { document.body.classList.remove('dash-scrolling'); }, 900);
    }, { passive: true });
    function busy() {
        var ns = document.getElementById('ntStack'), np = document.getElementById('npCard');
        document.body.classList.toggle('pop-busy', !!((ns && ns.children.length) || (np && np.classList.contains('on'))));
    }
    var ns = document.getElementById('ntStack'), np = document.getElementById('npCard');
    if (ns) new MutationObserver(busy).observe(ns, { childList: true });
    if (np) new MutationObserver(busy).observe(np, { attributes: true, attributeFilter: ['class'] });
    busy();
})();
</script>

</body>
</html>
