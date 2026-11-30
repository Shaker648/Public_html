<?php
/*
 * inv_view.php — the admin's switch «المخزون ثلاثي الأبعاد فقط»: the dashboard shows the stock only as the 3D yard
 * (for everyone — each car's sheet has its card's buttons), or the cards and lists too.
 *   POST JSON {csrf, on: true|false}   → {ok}
 * The setting is 'inv_3d_only' in the settings table ('1' or '0'; not set = on).
 */
require 'auth.php';
require 'config.php';
require_once __DIR__ . '/push_helpers.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
if (($_SESSION['role'] ?? '') !== 'admin' || $_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(403); echo json_encode(['ok' => false]); exit; }
$in = json_decode(file_get_contents('php://input'), true) ?: [];
if (empty($_SESSION['csrf_token']) || !hash_equals((string)$_SESSION['csrf_token'], (string)($in['csrf'] ?? ''))) { echo json_encode(['ok' => false, 'error' => 'csrf']); exit; }
try {
    push_setting_set($pdo, 'inv_3d_only', !empty($in['on']) ? '1' : '0', (string)($_SESSION['username'] ?? 'admin'));
    echo json_encode(['ok' => true]);
} catch (Throwable $e) { error_log('inv_view: ' . $e->getMessage()); echo json_encode(['ok' => false]); }
