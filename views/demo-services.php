<?php
$demoUser = user();
if (!$demoUser || $demoUser['rol'] !== 'PROFESIONAL' || !empty($id)) return;
$showDemos = !empty($demoUser['mostrar_demos']);
$templates = require ROOT . '/app/professional-templates.php';
?>
<section class="demo-section" id="ejemplos">
    <?php if ($showDemos): ?>
    <details class="demo-details" <?= empty($services) ? 'open' : '' ?>>
        <summary><span>Ejemplos para empezar</span><small class="muted">Plantillas, no cuentas reales</small></summary>
        <div class="service-grid">
            <?php foreach ($templates as $template): ?>
            <article class="service-card demo-card">
                <div class="service-art"><span class="service-icon"><?= icon($template['icono']) ?></span><span class="badge">Ejemplo</span></div>
                <div class="service-body">
                    <div class="provider-line"><?= e($template['categoria']) ?></div>
                    <h3><a href="<?= e(url('ejemplo',['plantilla'=>$template['clave']])) ?>"><?= e($template['titulo']) ?></a></h3>
                    <div class="service-bottom"><div><strong><?= money($template['precio']) ?></strong><small>precio de ejemplo</small></div><a class="round-link" href="<?= e(url('ejemplo',['plantilla'=>$template['clave']])) ?>" aria-label="Ver ejemplo de <?= e($template['nombre']) ?>"><?= icon('arrow') ?></a></div>
                    <a class="button secondary template-use" href="<?= e(url('servicios',['plantilla'=>$template['clave']])) ?>">Usar como plantilla <?= icon('plus') ?></a>
                </div>
            </article>
            <?php endforeach ?>
        </div>
        <form method="post" class="demo-toggle" data-confirm="¿Ocultar los ejemplos? Tus servicios no cambian.">
            <?= csrf() ?><input type="hidden" name="action" value="demos"><input type="hidden" name="mostrar" value="0">
            <button class="text-button">Ocultar ejemplos</button>
        </form>
    </details>
    <?php else: ?>
    <form method="post" class="demo-toggle">
        <?= csrf() ?><input type="hidden" name="action" value="demos"><input type="hidden" name="mostrar" value="1">
        <button class="text-button">Mostrar ejemplos</button>
    </form>
    <?php endif ?>
</section>
