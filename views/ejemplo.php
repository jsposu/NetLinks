<?php
$key = is_string($_GET['plantilla'] ?? null) ? $_GET['plantilla'] : '';
$template = null;
foreach (require ROOT . '/app/professional-templates.php' as $candidate) if ($candidate['clave'] === $key) $template = $candidate;
if (!$template) throw new DomainException('Este ejemplo no existe.');
?>
<a class="back-link" href="<?= e(url()) ?>">← Volver al catálogo</a>
<div class="detail-grid">
    <section>
        <div class="notice">Demostración visual. No es un servicio publicado ni una cuenta real de <?= e($template['nombre']) ?>. No admite solicitudes.</div>
        <div class="detail-art service-art"><span class="service-icon"><?= icon($template['icono']) ?></span><span class="badge">Demo</span></div>
        <div class="detail-title"><span class="eyebrow"><?= e($template['nombre'].' '.$template['apellido']) ?> · <?= e($template['categoria']) ?></span><h1><?= e($template['titulo']) ?></h1></div>
        <section class="panel"><h2>Así podría verse una oferta</h2><p class="pre-wrap"><?= e($template['descripcion']) ?></p></section>
    </section>
    <aside class="panel">
        <span class="eyebrow">Precio orientativo, no comercial</span><div class="detail-price"><?= money($template['precio']) ?></div><hr>
        <h2>Hazlo tuyo</h2><p class="muted">Copia este contenido al formulario, cambia lo que ofreces y publícalo con tu propia cuenta. Nada se publica automáticamente.</p>
        <?php if (user() && in_array(user()['rol'], ['ADMIN','PROFESIONAL'], true)): ?>
            <a class="button" href="<?= e(url('servicios',['plantilla'=>$template['clave']])) ?>">Usar como plantilla <?= icon('plus') ?></a>
        <?php else: ?><a class="button" href="<?= e(url(user() ? 'panel' : 'registro')) ?>"><?= user() ? 'Volver a mi espacio' : 'Crear mi cuenta profesional' ?></a><?php endif ?>
    </aside>
</div>
