<?php
// ============================================================
//  log_report.php — Salva log de relatório gerado
// ============================================================
session_start();
header('Content-Type: application/json; charset=utf-8');

if (empty($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'msg' => 'nao autenticado']);
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false]);
    exit;
}

require_once 'db.php';
try {
    db_init();
} catch (RuntimeException $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => $e->getMessage()]);
    exit;
}

$raw = file_get_contents('php://input');
$body = json_decode($raw, true);
if (!$body) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'msg' => 'json invalido']);
    exit;
}

$analysis_json = '';
if (!empty($body['analysis_data']) && is_array($body['analysis_data'])) {
    $analysis_json = json_encode($body['analysis_data'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}

$ok = log_report_save(
    (int) $_SESSION['user_id'],
    (string) ($_SESSION['username']  ?? ''),
    (string) ($_SESSION['user_name'] ?? ''),
    (string) ($body['specialist']    ?? ''),
    (string) ($body['titulo']        ?? ''),
    (string) ($body['query']         ?? ''),
    (string) ($body['provider']      ?? ''),
    (string) ($body['generated_at']  ?? ''),
    $analysis_json
);

echo json_encode(['ok' => $ok]);
