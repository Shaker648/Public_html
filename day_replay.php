<?php
/*
 * day_replay.php — «ما تحرّك اليوم»: today's stock events in order, for the dashboard's branch map — the
 * replay, and the 3D yard's live events (played over and over, each with a note: what, where, when, who).
 * On a quiet day (fewer than 3 events) the last ones of the past week, marked «أمس» or with their date.
 * Who did it (by) only for admins and managers: the staff see cars and branches only (asked for).
 */
require 'auth.php';
require 'config.php';
require_once __DIR__ . '/color_helpers.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
$lang = ($_GET['lang'] ?? 'ar') === 'en' ? 'en' : 'ar';
$ar = $lang === 'ar';

try {
    $br = [];
    foreach ($pdo->query("SELECT name, name_ar, name_en FROM branches") as $b) $br[$b['name']] = ($ar ? $b['name_ar'] : $b['name_en']) ?: $b['name'];
    $lbl = fn($n) => $br[(string)$n] ?? (string)$n;
    $today = strtotime(date('Y-m-d'));
    $time = function ($dt) use ($ar, $today) {
        $ts = strtotime((string)$dt);
        $hm = date('h:i', $ts) . ($ar ? (date('A', $ts) === 'AM' ? ' ص' : ' م') : ' ' . date('A', $ts));
        if ($ts >= $today) return $hm;
        if ($ts >= $today - 86400) return ($ar ? 'أمس ' : 'yesterday ') . $hm;
        return date('j/n', $ts) . ' · ' . $hm;
    };
    $who = in_array($_SESSION['role'] ?? '', ['admin', 'manager'], true);   // names for admins and managers only
    $ev = [];
    $q = $pdo->query("SELECT m.car_id, m.event_type, m.from_branch, m.to_branch, m.moved_by, m.created_at, c.brand, c.model, c.color, c.branch, c.chassis
                      FROM movements m JOIN cars c ON c.id = m.car_id WHERE m.created_at >= CURDATE() - INTERVAL 7 DAY ORDER BY m.id");
    foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $t = (string)$r['event_type'];
        $base = ['id' => (int)$r['car_id'], 'car' => trim($r['brand'] . ' ' . $r['model']), 'ch' => (string)$r['chassis'], 'hex' => car_color_hex((string)$r['color']), 'at' => $time($r['created_at']), 'ts' => strtotime($r['created_at'])]
              + ($who && trim((string)$r['moved_by']) !== '' ? ['by' => (string)$r['moved_by']] : []);
        if (in_array($t, ['transfer', ''], true)) {
            if ((string)$r['from_branch'] === (string)$r['to_branch'] || (string)$r['to_branch'] === '') continue;
            $ev[] = $base + ['k' => 'move', 'from' => $lbl($r['from_branch']), 'to' => $lbl($r['to_branch'])];
        } elseif ($t === 'created')        $ev[] = $base + ['k' => 'add', 'to' => $lbl($r['to_branch'] ?: $r['branch'])];
        elseif ($t === 'reserved')         $ev[] = $base + ['k' => 'res', 'to' => $lbl($r['branch'])];
        elseif ($t === 'reserve_cancel')   $ev[] = $base + ['k' => 'unres', 'to' => $lbl($r['branch'])];
    }
    if (can('dash.stat_sold')) {
        $sold = function (string $by) use ($pdo) {
            return $pdo->query("SELECT s.car_id, s.sold_at, s.sold_branch, $by AS by_who, c.brand, c.model, c.color, c.branch, c.chassis FROM sold_cars s JOIN cars c ON c.id = s.car_id
                                WHERE s.sold_at >= CURDATE() - INTERVAL 7 DAY AND s.returned_at IS NULL ORDER BY s.id")->fetchAll(PDO::FETCH_ASSOC);
        };
        try {
            try { $rows = $sold("COALESCE(NULLIF(s.salesman, ''), s.sold_by)"); } catch (Throwable $e) { $rows = $sold('s.sold_by'); }   // the salesman, when the sale names one
            foreach ($rows as $r) $ev[] = ['k' => 'sold', 'id' => (int)$r['car_id'], 'car' => trim($r['brand'] . ' ' . $r['model']), 'ch' => (string)$r['chassis'], 'hex' => car_color_hex((string)$r['color']), 'at' => $time($r['sold_at']),
                'ts' => strtotime($r['sold_at']), 'to' => $lbl($r['sold_branch'] ?: $r['branch'])] + ($who && trim((string)$r['by_who']) !== '' ? ['by' => (string)$r['by_who']] : []);
        } catch (Throwable $e) {}
    }
    usort($ev, fn($a, $b) => $a['ts'] <=> $b['ts']);
    $todays = array_values(array_filter($ev, fn($e) => $e['ts'] >= $today));
    $ev = count($todays) >= 3 ? $todays : array_slice($ev, -20);   // a quiet day: the week's last events, so the yard is never still
    echo json_encode(['ok' => true, 'events' => array_slice($ev, -60), 'today' => count($todays)], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    error_log('day_replay: ' . $e->getMessage());
    echo json_encode(['ok' => false, 'events' => []]);
}
