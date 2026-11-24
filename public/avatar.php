<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';

$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
try {
    $role = is_string($_GET['tipo'] ?? null) ? $_GET['tipo'] : '';
    $account = $id && isset(ACCOUNT_TABLES[$role]) ? account_find($role,(int)$id) : null;
    $filename = $account && $account['estado'] === 'ACTIVO' && $account['aprobacion'] === 'APROBADA' ? $account['foto_perfil'] : null;
    $path = avatar_path(is_string($filename) ? $filename : null);
    if (!$path || !is_file($path) || is_link($path)) { http_response_code(404); exit; }
    session_write_close();
    header('Content-Type: image/jpeg');
    header('Content-Disposition: inline; filename="avatar.jpg"');
    header('Content-Length: ' . filesize($path));
    readfile($path);
} catch (Throwable $ex) {
    error_log((string)$ex); http_response_code(404);
}
