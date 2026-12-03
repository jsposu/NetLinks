<?php
declare(strict_types=1);
// Consulta periódica de la campana: solo lectura de la sesión actual, sin cambios de estado salvo crear recordatorios.
require dirname(__DIR__) . '/app/bootstrap.php';
header('Content-Type: application/json; charset=UTF-8');
try {
    $u = user();
    if (!$u || !empty($u['password_temporal'])) { http_response_code(401); echo json_encode(['ok'=>false]); exit; }
    generate_reminders($u);
    $items = latest_notifications($u);
    echo json_encode(['ok'=>true, 'unread'=>unread_count($u), 'latest'=>(int)($items[0]['id'] ?? 0), 'title'=>$items[0]['titulo'] ?? '', 'html'=>notification_items($items)], JSON_THROW_ON_ERROR);
} catch (Throwable $ex) {
    error_log((string)$ex); http_response_code(503); echo json_encode(['ok'=>false]);
}
