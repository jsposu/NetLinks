<?php
$demoUser = user();
if (!$demoUser || $demoUser['rol'] !== 'PROFESIONAL' || !empty($id)) return;
$canManageDemos = $demoUser && in_array($demoUser['rol'], ['PROFESIONAL','ADMIN'], true);
$showDemos = !$canManageDemos || !empty($demoUser['mostrar_demos']);
$templates = require ROOT . '/app/professional-templates.php';
?>
<section class="demo-section">
    <div class="section-heading">
        <div><span class="eyebrow">Inspiración · Servicios de ejemplo</span><h2>Tu talento, en acción.</h2></div>
        <?php if ($canManageDemos): ?>
        <form method="post" <?= $showDemos ? 'data-confirm="¿Retirar todos los ejemplos de tu vista? No se eliminarán servicios reales."' : '' ?>>
            <?= csrf() ?><input type="hidden" name="action" value="demos"><input type="hidden" name="mostrar" value="<?= $showDemos ? '0' : '1' ?>">
            <button class="secondary small"><?= $showDemos ? 'Quitar todos los ejemplos' : 'Mostrar ejemplos de nuevo' ?></button>
        </form>
        <?php endif ?>
    </div>
    <?php if ($showDemos): ?>
    <p class="muted demo-disclaimer">Henry, Paul y Omar son ejemplos, no cuentas reales. No admiten reservas; sirven de inspiración o plantilla.</p>
    <div class="service-grid">
        <?php foreach ($templates as $template): ?>
        <article class="service-card demo-card">
            <div class="service-art"><span class="service-icon"><?= icon($template['icono']) ?></span><span class="badge">Demo</span></div>
            <div class="service-body">
                <div class="provider-line"><?= e($template['nombre'] . ' ' . $template['apellido']) ?> · <?= e($template['categoria']) ?></div>
                <h3><a href="<?= e(url('ejemplo',['plantilla'=>$template['clave']])) ?>"><?= e($template['titulo']) ?></a></h3>
                <p><?= e(mb_strimwidth($template['descripcion'],0,142,'…')) ?></p>
                <div class="service-bottom"><div><strong><?= money($template['precio']) ?></strong><small>precio de ejemplo</small></div><a class="round-link" href="<?= e(url('ejemplo',['plantilla'=>$template['clave']])) ?>" aria-label="Ver ejemplo de <?= e($template['nombre']) ?>"><?= icon('arrow') ?></a></div>
                <?php if ($canManageDemos): ?><a class="button secondary template-use" href="<?= e(url('servicios',['plantilla'=>$template['clave']])) ?>">Usar como plantilla <?= icon('plus') ?></a><?php endif ?>
            </div>
        </article>
        <?php endforeach ?>
    </div>
    <?php else: ?><p class="muted">Los ejemplos están deshabilitados para tu cuenta. Puedes restaurarlos cuando quieras. Tus ofertas reales aparecen por separado.</p><?php endif ?>
</section>
