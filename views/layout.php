<?php
try { $me = user(); } catch (Throwable) { $me = null; }
$nav = ['catalogo'=>'Explorar servicios'];
if ($me) {
    $nav += ['panel'=>'Mi espacio', 'solicitudes'=>'Solicitudes'];
    if (in_array($me['rol'], ['ADMIN','PROFESIONAL'], true)) $nav['servicios'] = 'Mis servicios';
    if ($me['rol'] === 'ADMIN') $nav += ['usuarios'=>'Usuarios','categorias'=>'Categorías','reportes'=>'Reportes'];
    if (!empty($me['password_temporal'])) $nav = ['perfil'=>'Cambiar contraseña temporal'];
}
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="NetLinks: conecta con profesionales, encuentra tu servicio y solicita una atención en un horario disponible.">
    <title><?= e($title) ?> · NetLinks</title>
    <link rel="stylesheet" href="assets/css/styles.css">
    <script src="assets/js/app.js" defer></script>
</head>
<body>
<a class="skip" href="#contenido">Saltar al contenido</a>
<header class="site-header">
    <div class="shell header-inner">
        <a class="brand" href="<?= e(url()) ?>" aria-label="NetLinks, inicio"><span class="brand-icon">N<span>↗</span></span><span>NetLinks<small>CONEXIONES QUE SUMAN</small></span></a>
        <button class="menu-toggle secondary" type="button" aria-controls="navigation" aria-expanded="false">Menú ☰</button>
        <nav id="navigation" aria-label="Navegación principal">
            <?php foreach ($nav as $key=>$label): ?><a <?= $page === $key ? 'aria-current="page"' : '' ?> href="<?= e(url($key)) ?>"><?= e($label) ?></a><?php endforeach ?>
        </nav>
        <div class="account-nav">
        <?php if ($me): ?>
            <a class="avatar" href="<?= e(url('perfil')) ?>" title="Mi perfil"><?= e(mb_substr($me['nombre'], 0, 1)) ?></a>
            <form method="post"><?= csrf() ?><input type="hidden" name="action" value="logout"><button class="text-button">Salir</button></form>
        <?php else: ?>
            <a class="login-link" href="<?= e(url('login')) ?>">Ingresar</a><a class="button small" href="<?= e(url('registro')) ?>">Crear cuenta <span>↗</span></a>
        <?php endif ?>
        </div>
    </div>
</header>
<main id="contenido" class="shell main">
<?php if (isset($_SESSION['flash'])): [$message, $type] = $_SESSION['flash']; unset($_SESSION['flash']); ?>
    <div role="alert" class="notice <?= e($type) ?>"><?= e($message) ?></div>
<?php endif ?>
<?= $content ?>
</main>
<footer class="site-footer"><div class="shell footer-inner"><div><a class="brand footer-brand" href="<?= e(url()) ?>">NetLinks<span class="gold">↗</span></a><p>Tu talento. La conexión correcta.</p></div><p>Proyecto académico · UTP · FISC<br>Desarrollo Web · <?= date('Y') ?></p><a href="<?= e(url('catalogo')) ?>">Encuentra tu próximo profesional →</a></div></footer>
</body>
</html>
