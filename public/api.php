<?php
require_once __DIR__ . '/../lib/core.php';
header('Content-Type: application/json; charset=utf-8');
$u = user();
if (!$u) { http_response_code(401); echo '{"error":"login"}'; exit; }
$a = $_GET['a'] ?? '';
if ($a === 'alerts') { echo json_encode(alerts(), JSON_UNESCAPED_UNICODE); exit; }
if ($a === 'sync' && $u['role'] === 'admin' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/../lib/sync.php';
    set_time_limit(300);
    session_write_close();
    echo json_encode(run_sync(), JSON_UNESCAPED_UNICODE); exit;
}
http_response_code(404); echo '{"error":"not found"}';
