<?php
$key = is_string($_GET['plantilla'] ?? null) ? $_GET['plantilla'] : '';
$template = null;
foreach (require ROOT . '/app/professional-templates.php' as $candidate) if ($candidate['clave'] === $key) $template = $candidate;
if (!$template) throw new DomainException('Este ejemplo no existe.');
?>
<?php $canUse = user() && in_array(user()['rol'], ['ADMIN','PROFESIONAL'], true); ?>
<a class="back-link" href="<?= e(url($canUse ? 'servicios' : 'catalogo')) ?>">← <?= $canUse ? 'Mis servicios' : 'Catálogo' ?></a>
<div class="detail-grid">
    <section>
        <div class="notice">Ejemplo: no es un servicio publicado ni una cuenta real.</div>
        <div class="detail-art service-art"><span class="service-icon"><?= icon($template['icono']) ?></span><span class="badge">Demo</span></div>
        <div class="detail-title"><span class="eyebrow"><?= e($template['nombre'].' '.$template['apellido']) ?> · <?= e($template['categoria']) ?></span><h1><?= e($template['titulo']) ?></h1></div>
        <?= info($template['descripcion'], 'Descripción del servicio', 'description-box') ?>
    </section>
    <aside class="panel">
        <div class="detail-price"><?= money($template['precio']) ?><small>precio de ejemplo</small></div><hr>
        <h2>Hazlo tuyo</h2>
        <?php if ($canUse): ?>
            <a class="button" href="<?= e(url('servicios',['plantilla'=>$template['clave']])) ?>">Usar como plantilla <?= icon('plus') ?></a>
            <?= info('Se copia al formulario para que lo edites. Nada se publica hasta que guardes.') ?>
        <?php else: ?><a class="button" href="<?= e(url(user() ? 'panel' : 'registro')) ?>"><?= user() ? 'Volver a mi espacio' : 'Crear mi cuenta profesional' ?></a><?php endif ?>
    </aside>
</div>
