<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
require ROOT . '/app/actions.php';

$pages = [
    'catalogo'=>['Catálogo de servicios', []], 'detalle'=>['Detalle del servicio', []],
    'login'=>['Iniciar sesión', []], 'registro'=>['Crear una cuenta', []],
    'ajustes'=>['Ajustes de apariencia', []],
    'ejemplo'=>['Ejemplo de servicio', []],
    'panel'=>['Mi espacio', ['ADMIN','PROFESIONAL','CLIENTE']],
    'perfil'=>['Mi perfil', ['ADMIN','PROFESIONAL','CLIENTE']],
    'solicitudes'=>['Solicitudes', ['ADMIN','PROFESIONAL','CLIENTE']],
    'servicios'=>['Gestionar servicios', ['ADMIN','PROFESIONAL']],
    'horarios'=>['Horarios y cupos', ['ADMIN','PROFESIONAL']],
    'tickets'=>['Tickets del horario', ['ADMIN','PROFESIONAL']],
    'resenas'=>['Reseñas', ['ADMIN']],
    'notificaciones'=>['Notificaciones', ['ADMIN','PROFESIONAL','CLIENTE']],
    'usuarios'=>['Gestión de Usuarios', ['ADMIN']], 'categorias'=>['Categorías', ['ADMIN']],
    'reportes'=>['Reportes y bitácora', ['ADMIN']],
];
$page = is_string($_GET['page'] ?? null) ? $_GET['page'] : 'catalogo';
if (!isset($pages[$page])) { http_response_code(404); $page = 'error'; $error = 'La página que buscas no existe.'; }
$title = $pages[$page][0] ?? 'Página no encontrada';

try {
    db();
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        try { handle_action(); }
        catch (DomainException $ex) { flash($ex->getMessage(), 'error'); }
        catch (PDOException $ex) {
            error_log((string)$ex);
            flash($ex->getCode() === '23000' ? 'Ese registro ya existe o está relacionado con otros datos. Revisa correo, categoría, horario o reseña.' : 'No se pudo guardar el cambio. Inténtalo otra vez.', 'error');
        }
        $params = isset($_GET['id']) ? ['id'=>(int)$_GET['id']] : [];
        if (is_string($_GET['tipo'] ?? null) && isset(ACCOUNT_TABLES[$_GET['tipo']])) $params['tipo'] = $_GET['tipo'];
        redirect(isset($pages[$page]) ? $page : 'catalogo', $params);
    }
    if (!empty(user()['password_temporal']) && $page !== 'perfil') redirect('perfil');
    if (!empty($pages[$page][1])) require_role($pages[$page][1]);
    // Renderizar antes del encabezado permite convertir fallos en una página completa.
    ob_start();
    require ROOT . '/views/' . $page . '.php';
    $content = ob_get_clean();
} catch (Throwable $ex) {
    if (ob_get_level()) ob_end_clean();
    $error = $ex instanceof DomainException ? $ex->getMessage() : 'No se pudo conectar con NetLinks. Comprueba que MySQL esté iniciado y que hayas ejecutado instalar.py.';
    if (!$ex instanceof DomainException) error_log((string)$ex);
    http_response_code($ex instanceof DomainException ? 403 : 503);
    $title = 'No pudimos completar la solicitud';
    $content = '<section class="empty panel"><span class="eyebrow">NETLINKS</span><h1>Un momento…</h1><p>' . e($error) . '</p><a class="button" href="' . e(url()) . '">Volver al inicio</a></section>';
}
require ROOT . '/views/layout.php';
