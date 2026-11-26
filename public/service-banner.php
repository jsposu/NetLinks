<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
try {
    $s = $id ? query('SELECT s.*, p.estado AS profesional_estado, p.aprobacion, c.estado AS categoria_estado FROM servicios s JOIN usuario_profesional p ON p.id_usuario_profesional=s.id_usuario_profesional JOIN categorias c ON c.id_categoria=s.id_categoria WHERE s.id_servicio=?', [$id])->fetch() : null;
    $u = user();
    $manager = $s && $u && ($u['rol'] === 'ADMIN' || ($u['rol'] === 'PROFESIONAL' && (int)$u['id'] === (int)$s['id_usuario_profesional']));
    $visible = $s && $s['estado'] === 'ACTIVO' && $s['profesional_estado'] === 'ACTIVO' && $s['aprobacion'] === 'APROBADA' && $s['categoria_estado'] === 'ACTIVO';
    $path = ($visible || $manager) ? stored_image_path($s['banner'], 'banner') : null;
    if (!$path || !is_file($path) || is_link($path)) { http_response_code(404); exit; }
    session_write_close();
    header('Content-Type: image/jpeg');
    header('Content-Disposition: inline; filename="servicio.jpg"');
    header('Content-Length: ' . filesize($path));
    readfile($path);
} catch (Throwable $ex) {
    error_log((string)$ex); http_response_code(404);
}
