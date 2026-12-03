<?php
require_role(['ADMIN']);
$filter = is_string($_GET['filtro'] ?? null) && in_array($_GET['filtro'], ['visibles','ocultas'], true) ? $_GET['filtro'] : 'todas';
$where = ['todas'=>'', 'visibles'=>' WHERE r.visible=1', 'ocultas'=>' WHERE r.visible=0'][$filter];
$reviews = query("SELECT r.*, r.id_resena AS id, s.id_servicio, s.titulo, c.nombre, c.apellido, p.nombre AS pro_nombre, p.apellido AS pro_apellido FROM resenas r JOIN solicitudes so ON so.id_solicitud=r.id_solicitud JOIN usuario_cliente c ON c.id_usuario_cliente=so.id_usuario_cliente JOIN disponibilidad d ON d.id_disponibilidad=so.id_disponibilidad JOIN servicios s ON s.id_servicio=d.id_servicio JOIN usuario_profesional p ON p.id_usuario_profesional=s.id_usuario_profesional$where ORDER BY r.creada_en DESC, r.id_resena DESC")->fetchAll();
$hidden = (int)query('SELECT COUNT(*) FROM resenas WHERE visible=0')->fetchColumn();
?>
<div class="page-heading"><h1>Reseñas <span class="count"><?= e(count($reviews)) ?></span></h1></div>
<nav class="category-chips" aria-label="Filtrar reseñas">
    <?php foreach (['todas'=>'Todas','visibles'=>'Visibles','ocultas'=>'Ocultas (' . $hidden . ')'] as $key=>$label): ?><a class="chip <?= $filter === $key ? 'selected' : '' ?>" href="<?= e(url('resenas', ['filtro'=>$key])) ?>"><?= e($label) ?></a><?php endforeach ?>
</nav>
<?php if (!$reviews): ?><section class="panel empty"><h2>Sin reseñas</h2></section><?php endif ?>
<div class="request-list">
<?php foreach ($reviews as $r): ?>
    <article class="panel request-card review-admin <?= $r['visible'] ? '' : 'is-hidden' ?>">
        <div class="section-heading">
            <div><span class="eyebrow"><a href="<?= e(url('detalle', ['id'=>$r['id_servicio']])) ?>"><?= e($r['titulo']) ?></a></span><span class="rating"><?= e(str_repeat('★', (int)$r['calificacion']) . str_repeat('☆', 5 - (int)$r['calificacion'])) ?></span></div>
            <?= $r['visible'] ? '<span class="badge activo">Visible</span>' : '<span class="badge inactivo">Oculta</span>' ?>
        </div>
        <div class="request-meta">
            <span><b>Cliente</b><?= e($r['nombre'] . ' ' . $r['apellido']) ?></span>
            <span><b>Profesional</b><?= e($r['pro_nombre'] . ' ' . $r['pro_apellido']) ?></span>
            <span><b>Fecha</b><?= e(date('d/m/Y', strtotime($r['creada_en']))) ?></span>
        </div>
        <?= info($r['comentario'], 'Ver comentario') ?>
        <?php if ($r['respuesta']): ?><?= info($r['respuesta'], 'Respuesta del profesional', 'reply-box') ?><?php endif ?>
        <form method="post" class="actions" <?= $r['visible'] ? 'data-confirm="¿Ocultar esta reseña? Deja de verse en el servicio y en el promedio; puedes volver a mostrarla."' : '' ?>>
            <?= csrf() ?><input type="hidden" name="action" value="visibilidad_resena"><input type="hidden" name="id" value="<?= e($r['id']) ?>"><input type="hidden" name="visible" value="<?= $r['visible'] ? '0' : '1' ?>">
            <button class="small <?= $r['visible'] ? 'secondary' : '' ?>"><?= $r['visible'] ? 'Ocultar' : 'Mostrar' ?></button>
        </form>
    </article>
<?php endforeach ?>
</div>
