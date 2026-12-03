<?php
try { $me = user(); } catch (Throwable) { $me = null; }
$nav = ['catalogo'=>'Explorar servicios'];
if ($me) {
    $nav += ['panel'=>'Mi espacio', 'solicitudes'=>'Solicitudes'];
    if ($me['rol'] === 'PROFESIONAL') $nav += ['servicios'=>'Mis servicios', 'horarios'=>'Horarios'];
    if ($me['rol'] === 'ADMIN') $nav['servicios'] = 'Servicios';
    if ($me['rol'] === 'ADMIN') $nav += ['usuarios'=>'Gestión de Usuarios','categorias'=>'Categorías','resenas'=>'Reseñas','reportes'=>'Reportes'];
    if (!empty($me['password_temporal'])) $nav = ['perfil'=>'Cambiar contraseña temporal'];
}
$initialAppearance = appearance_for($me);
?>
<!doctype html>
<html lang="es" data-theme="<?= e($initialAppearance['preset']) ?>" data-mode="<?= e(theme_mode($initialAppearance)) ?>" data-default-theme="<?= e(DEFAULT_THEME) ?>" data-legacy-themes="<?= e(json_encode(LEGACY_THEMES)) ?>" data-user="<?= (int)($me['id'] ?? 0) ?>" data-appearance="<?= e(json_encode($initialAppearance)) ?>" data-presets="<?= e(json_encode(theme_presets())) ?>">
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
    <script src="assets/js/themes.js"></script>
    <script src="assets/js/motion.js"></script>
    <script src="assets/js/app.js" defer></script>
    <script src="assets/js/image-editor.js" defer></script>
    <script src="assets/js/service-preview.js" defer></script>
</head>
<body>
<a class="skip" href="#contenido">Saltar al contenido</a>
<header class="site-header">
    <div class="shell header-inner">
        <a class="brand" href="<?= e(url()) ?>" aria-label="NetLinks, inicio"><span class="brand-icon"><?= icon('arrow') ?></span><span>NetLinks</span></a>
        <button class="menu-toggle icon-button secondary" type="button" aria-label="Abrir menú" aria-controls="navigation" aria-expanded="false"><?= icon('menu') ?></button>
        <nav id="navigation" aria-label="Navegación principal">
            <?php foreach ($nav as $key=>$label): ?><a <?= $page === $key || ($page === 'tickets' && $key === 'horarios') ? 'aria-current="page"' : '' ?> href="<?= e(url($key)) ?>"><?= e($label) ?></a><?php endforeach ?>
        </nav>
        <div class="account-nav">
        <?php if (empty($me['password_temporal'])): ?>
            <a class="icon-button settings-link <?= $page === 'ajustes' ? 'current' : '' ?>" href="<?= e(url('ajustes')) ?>" aria-label="Ajustes de apariencia" title="Ajustes de apariencia"><?= icon('settings') ?><span class="settings-label">Ajustes</span></a>
        <?php endif ?>
        <?php if ($me && empty($me['password_temporal']) && $me['rol'] === 'PROFESIONAL'): ?>
            <a class="button small new-service-link" href="<?= e(url('servicios', ['nuevo'=>1])) ?>" aria-label="Nuevo servicio"><?= icon('plus') ?><span>Nuevo servicio</span></a>
        <?php endif ?>
        <?php if ($me): ?>
            <a class="avatar" href="<?= e(url('perfil')) ?>" title="Mi perfil" aria-label="Mi perfil"><?= avatar_markup($me, 'avatar-content') ?></a>
            <form method="post"><?= csrf() ?><input type="hidden" name="action" value="logout"><button class="text-button">Salir</button></form>
        <?php else: ?>
            <a class="login-link" href="<?= e(url('login')) ?>">Ingresar</a><a class="button small" href="<?= e(url('registro')) ?>">Crear cuenta <span>↗</span></a>
        <?php endif ?>
        </div>
    </div>
</header>
<div class="content-area">
<main id="contenido" class="shell main">
<?php if (isset($_SESSION['flash'])): [$message, $type] = $_SESSION['flash']; unset($_SESSION['flash']); ?>
    <div role="alert" class="notice <?= e($type) ?>"><?= e($message) ?></div>
<?php endif ?>
<?= $content ?>
</main>
</div>
<footer class="site-footer"><div class="shell footer-inner"><div><a class="brand footer-brand" href="<?= e(url()) ?>">NetLinks</a></div><p>Proyecto académico · UTP · FISC · <?= e(date('Y')) ?></p><div class="footer-preferences"><a href="<?= e(url('ajustes')) ?>">Apariencia →</a><label class="motion-control" for="motion-preference">Movimiento<select id="motion-preference"><option value="system">Según tu sistema</option><option value="reduced">Reducido</option><option value="off">Sin animaciones</option></select></label><span class="sr-only" id="motion-status" role="status"></span></div></div></footer>
<?php if ($me && in_array($page, ['perfil','servicios'], true)) require ROOT . '/views/image-editor.php'; ?>
</body>
</html>
