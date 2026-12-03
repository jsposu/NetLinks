<?php
try { $me = user(); } catch (Throwable) { $me = null; }
// Menú lateral agrupado por secciones. Cada elemento: [página, etiqueta, icono, parámetros].
$temporary = !empty($me['password_temporal']);
$groups = [];
if ($temporary) {
    $groups['Cuenta'] = [['perfil','Cambiar contraseña','login',[]]];
} else {
    $groups['Explorar'] = [['catalogo','Explorar servicios','compass',[]]];
    if ($me) $groups['Mi actividad'] = [['panel','Mi espacio','home',[]], ['solicitudes', $me['rol'] === 'CLIENTE' ? 'Mis solicitudes' : 'Solicitudes','inbox',[]]];
    if ($me && $me['rol'] === 'PROFESIONAL') $groups['Mi trabajo'] = [['servicios','Mis servicios','briefcase',[]], ['horarios','Horarios','clock',[]], ['servicios','Nuevo servicio','plus',['nuevo'=>1]]];
    if ($me && $me['rol'] === 'ADMIN') $groups['Administración'] = [['servicios','Servicios','grid',[]], ['usuarios','Gestión de Usuarios','users',[]], ['categorias','Categorías','tag',[]], ['resenas','Reseñas','star',[]], ['reportes','Reportes','chart',[]]];
    $groups['Cuenta'] = $me ? [['notificaciones','Notificaciones','bell',[]], ['ajustes','Apariencia','palette',[]]] : [['login','Ingresar','login',[]], ['registro','Crear cuenta','user-plus',[]], ['ajustes','Apariencia','palette',[]]];
}
// Elemento activo: tickets pertenece a Horarios; "Nuevo servicio" solo con ?nuevo.
$isNew = $page === 'servicios' && isset($_GET['nuevo']);
$active = fn(array $item): bool => $item[3] ? ($isNew && $item[0] === 'servicios') : (($page === $item[0] && !($isNew && $me && $me['rol'] === 'PROFESIONAL')) || ($page === 'tickets' && $item[0] === 'horarios'));
$initialAppearance = appearance_for($me);
$sidebar = ($_COOKIE['netlinks-sidebar'] ?? '') === 'collapsed' ? 'collapsed' : 'expanded';
$frame = ($_COOKIE['netlinks-frame'] ?? '') === 'plain' ? 'plain' : 'contrast';
$counterpart = theme_counterpart($initialAppearance);
$roleNames = ['ADMIN'=>'Administrador','PROFESIONAL'=>'Profesional','CLIENTE'=>'Cliente'];
// Admin y profesional (más funciones) usan el menú lateral; cliente y visitante, la barra superior simple.
$useSidebar = $me && in_array($me['rol'], ['ADMIN','PROFESIONAL'], true);
$topLinks = [];
foreach ($groups as $section=>$items) foreach ($items as $item) if ($section !== 'Cuenta' || $temporary) $topLinks[] = $item;
// Campana: genera recordatorios pendientes y muestra los últimos avisos.
if ($me && !$temporary) generate_reminders($me);
$unread = $me && !$temporary ? unread_count($me) : 0;
$bell = function () use ($me, $temporary, $unread, $page): string {
    if (!$me || $temporary) return '';
    ob_start(); ?>
    <details class="notif" data-notif>
        <summary class="side-icon-button notif-button" aria-label="Notificaciones<?= $unread ? ' (' . $unread . ' sin leer)' : '' ?>" title="Notificaciones"><?= ui_icon('bell') ?><span class="notif-count" data-notif-count <?= $unread ? '' : 'hidden' ?>><?= $unread > 99 ? '99+' : e($unread) ?></span></summary>
        <div class="notif-panel">
            <div class="notif-head"><strong>Notificaciones</strong>
                <form method="post"><?= csrf() ?><input type="hidden" name="action" value="leer_notificaciones"><input type="hidden" name="volver" value="<?= e($page) ?>"><input type="hidden" name="volver_id" value="<?= e(max(0, (int)($_GET['id'] ?? 0))) ?>"><button class="text-button">Marcar leídas</button></form>
            </div>
            <div data-notif-list><?= notification_items(latest_notifications($me)) ?></div>
            <a class="notif-all" href="<?= e(url('notificaciones')) ?>">Ver todas<?= $me['rol'] === 'PROFESIONAL' ? ' y preferencias' : '' ?> →</a>
        </div>
    </details>
<?php return ob_get_clean();
};
$search = is_string($_GET['q'] ?? null) ? mb_substr($_GET['q'], 0, 120) : '';
$searchBox = '<form class="top-search" method="get" action="index.php" role="search"><input type="hidden" name="page" value="catalogo"><label class="sr-only" for="busqueda-global">Buscar servicios</label>' . ui_icon('search') . '<input id="busqueda-global" name="q" maxlength="120" placeholder="Buscar servicios o profesionales" value="' . e($search) . '"></form>';
$themeSwitch = function (bool $withLabel) use ($counterpart, $page, $initialAppearance): string {
    ob_start(); ?>
            <form method="post" class="theme-switch-form" data-theme-switch data-pairs="<?= e(json_encode(THEME_PAIRS)) ?>">
                <?= csrf() ?><input type="hidden" name="action" value="apariencia"><input type="hidden" name="preset" value="<?= e($counterpart) ?>"><input type="hidden" name="volver" value="<?= e($page) ?>"><input type="hidden" name="volver_id" value="<?= e(max(0, (int)($_GET['id'] ?? 0))) ?>">
                <button type="submit" class="theme-switch" role="switch" aria-checked="<?= theme_mode($initialAppearance) === 'dark' ? 'true' : 'false' ?>" aria-label="Modo oscuro" title="Cambiar entre claro y oscuro">
                    <span class="switch-track" aria-hidden="true"><span class="switch-thumb"><?= ui_icon('sun', 'ui-icon sun') ?><?= ui_icon('moon', 'ui-icon moon') ?></span></span><?php if ($withLabel): ?><span class="side-label switch-text">Modo oscuro</span><?php endif ?>
                </button>
            </form>
<?php return ob_get_clean();
};
?>
<!doctype html>
<html lang="es" data-theme="<?= e($initialAppearance['preset']) ?>" data-mode="<?= e(theme_mode($initialAppearance)) ?>" data-default-theme="<?= e(DEFAULT_THEME) ?>" data-legacy-themes="<?= e(json_encode(LEGACY_THEMES)) ?>" data-user="<?= (int)($me['id'] ?? 0) ?>" data-appearance="<?= e(json_encode($initialAppearance)) ?>" data-presets="<?= e(json_encode(theme_presets())) ?>" data-layout="<?= $useSidebar ? 'sidebar' : 'top' ?>" data-sidebar="<?= e($sidebar) ?>" data-frame="<?= e($frame) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="NetLinks: conecta con profesionales, encuentra tu servicio y solicita una atención en un horario disponible.">
    <title><?= e($title) ?> · NetLinks</title>
    <link rel="stylesheet" href="assets/css/styles.css">
    <link rel="stylesheet" href="themes.php">
    <link rel="stylesheet" href="assets/css/themes.css">
    <link rel="stylesheet" href="assets/css/design.css">
    <link rel="stylesheet" href="assets/css/images.css">
    <link rel="stylesheet" href="assets/css/ux.css">
    <link rel="stylesheet" href="assets/css/sidebar.css">
    <script src="assets/js/themes.js"></script>
    <script src="assets/js/motion.js"></script>
    <script src="assets/js/app.js" defer></script>
    <script src="assets/js/image-editor.js" defer></script>
    <script src="assets/js/service-preview.js" defer></script>
</head>
<body>
<a class="skip" href="#contenido">Saltar al contenido</a>
<?php if (!$useSidebar): ?>
<header class="top-nav">
    <div class="shell top-nav-inner">
        <a class="side-brand top-brand" href="<?= e(url()) ?>" aria-label="NetLinks, inicio"><span class="side-logo"><?= ui_icon('arrow') ?></span><span>NetLinks</span></a>
        <nav class="top-links" aria-label="Principal">
            <?php foreach ($topLinks as $item): ?><a class="top-link" href="<?= e(url($item[0], $item[3])) ?>" <?= $active($item) ? 'aria-current="page"' : '' ?>><?= ui_icon($item[2]) ?><span><?= e($item[1]) ?></span></a><?php endforeach ?>
        </nav>
        <div class="top-account">
            <?= $bell() ?>
            <?= $themeSwitch(false) ?>
            <?php if (!$temporary): ?><a class="side-icon-button" href="<?= e(url('ajustes')) ?>" aria-label="Apariencia" title="Apariencia" <?= $page === 'ajustes' ? 'aria-current="page"' : '' ?>><?= ui_icon('palette') ?></a><?php endif ?>
            <?php if ($me): ?>
            <a class="top-avatar" href="<?= e(url('perfil')) ?>" aria-label="Mi perfil" title="Mi perfil · <?= e($me['nombre'] . ' ' . $me['apellido']) ?>"><?= avatar_markup($me, 'side-avatar') ?></a>
            <form method="post"><?= csrf() ?><input type="hidden" name="action" value="logout"><button class="side-icon-button" aria-label="Cerrar sesión" title="Cerrar sesión"><?= ui_icon('logout') ?></button></form>
            <?php else: ?>
            <a class="top-login" href="<?= e(url('login')) ?>" <?= $page === 'login' ? 'aria-current="page"' : '' ?>>Ingresar</a>
            <a class="button small" href="<?= e(url('registro')) ?>">Crear cuenta</a>
            <?php endif ?>
        </div>
    </div>
</header>
<div class="app-main">
<?php else: ?>
<aside class="sidebar" id="sidebar">
    <a class="side-brand" href="<?= e(url()) ?>" title="NetLinks" aria-label="NetLinks, inicio"><span class="side-logo"><?= ui_icon('arrow') ?></span><span class="side-label">NetLinks</span></a>
    <nav class="side-nav" aria-label="Principal">
        <?php foreach ($groups as $section=>$items): ?>
        <p class="side-section"><span><?= e($section) ?></span></p>
        <ul>
            <?php foreach ($items as $item): ?>
            <li><a class="side-link" href="<?= e(url($item[0], $item[3])) ?>" title="<?= e($item[1]) ?>" <?= $active($item) ? 'aria-current="page"' : '' ?>><?= ui_icon($item[2]) ?><span class="side-label"><?= e($item[1]) ?></span></a></li>
            <?php endforeach ?>
        </ul>
        <?php endforeach ?>
    </nav>
    <div class="side-foot">
        <?php if ($me): ?>
        <a class="side-user" href="<?= e(url('perfil')) ?>" title="Mi perfil · <?= e($me['nombre'] . ' ' . $me['apellido']) ?>" <?= $page === 'perfil' ? 'aria-current="page"' : '' ?>>
            <?= avatar_markup($me, 'side-avatar') ?>
            <span class="side-user-text side-label"><strong><?= e($me['nombre'] . ' ' . $me['apellido']) ?></strong><small><?= e($roleNames[$me['rol']] ?? $me['rol']) ?></small></span>
        </a>
        <?php endif ?>
        <div class="side-tools">
            <?= $themeSwitch(true) ?>
            <?php if ($me): ?>
            <form method="post"><?= csrf() ?><input type="hidden" name="action" value="logout"><button class="side-icon-button" aria-label="Cerrar sesión" title="Cerrar sesión"><?= ui_icon('logout') ?></button></form>
            <?php endif ?>
        </div>
    </div>
</aside>
<div class="app-main">
<header class="topbar">
    <button type="button" class="side-toggle" data-sidebar-toggle aria-controls="sidebar" aria-expanded="<?= $sidebar === 'expanded' ? 'true' : 'false' ?>" aria-label="<?= $sidebar === 'expanded' ? 'Contraer menú' : 'Expandir menú' ?>" title="<?= $sidebar === 'expanded' ? 'Contraer menú' : 'Expandir menú' ?>"><?= ui_icon('panel') ?></button>
    <span class="topbar-title"><?= e($title) ?></span>
    <?php if (!$temporary): ?><?= $searchBox ?><?php endif ?>
    <div class="topbar-actions">
    <?php if ($me && !$temporary && $me['rol'] === 'PROFESIONAL'): ?>
    <a class="button small new-service-link" href="<?= e(url('servicios', ['nuevo'=>1])) ?>" aria-label="Nuevo servicio"><?= icon('plus') ?><span>Nuevo servicio</span></a>
    <?php endif ?>
    <?= $bell() ?>
    </div>
</header>
<?php endif ?>
<div class="content-area">
<main id="contenido" class="shell main">
<?php if (isset($_SESSION['flash'])): [$message, $type] = $_SESSION['flash']; unset($_SESSION['flash']); ?>
    <div class="toast <?= e($type) ?>" role="<?= $type === 'error' ? 'alert' : 'status' ?>" data-toast><span><?= e($message) ?></span><button type="button" class="toast-close" aria-label="Cerrar aviso" data-toast-close><?= ui_icon('x') ?></button></div>
<?php endif ?>
<?= $content ?>
</main>
<footer class="site-footer"><div class="shell footer-inner"><p>NetLinks · Proyecto académico · UTP · FISC · <?= e(date('Y')) ?></p><div class="footer-preferences"><label class="motion-control" for="motion-preference">Movimiento<select id="motion-preference"><option value="system">Según tu sistema</option><option value="reduced">Reducido</option><option value="off">Sin animaciones</option></select></label><span class="sr-only" id="motion-status" role="status"></span></div></div></footer>
</div>
</div>
<?php if ($me && in_array($page, ['perfil','servicios'], true)) require ROOT . '/views/image-editor.php'; ?>
</body>
</html>
