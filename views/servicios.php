<?php
$u = require_role(['ADMIN','PROFESIONAL']);
$id = max(0, (int)($_GET['id'] ?? 0)); $edit = $id ? service_owned($id, $u) : null;
$fromTemplate = false;
if (!$id && isset($_GET['plantilla'])) {
    foreach (require ROOT . '/app/professional-templates.php' as $template) {
        if ($template['clave'] !== $_GET['plantilla']) continue;
        $categoryId = query("SELECT id_categoria FROM categorias WHERE nombre=? AND estado='ACTIVO'", [$template['categoria']])->fetchColumn();
        $edit = [
            'titulo'=>$template['titulo'], 'descripcion'=>str_replace('Soy '.$template['nombre'].' '.$template['apellido'], 'Soy '.$u['nombre'].' '.$u['apellido'], $template['descripcion']),
            'precio'=>$template['precio'], 'id_categoria'=>$categoryId ?: 0, 'estado'=>'ACTIVO', 'icono'=>$template['icono'],
        ];
        $fromTemplate = true;
    }
    if (!$fromTemplate) throw new DomainException('Plantilla no encontrada.');
}
// Dos vistas: la lista (por defecto) y el formulario (nuevo, edición o plantilla).
$showForm = $id || $fromTemplate || isset($_GET['nuevo']);

if (!$showForm):
$services = query("SELECT s.*, s.id_servicio AS id, c.nombre AS categoria, u.nombre, u.apellido,
 (SELECT COUNT(*) FROM disponibilidad d WHERE d.id_servicio=s.id_servicio AND d.estado='ACTIVO' AND TIMESTAMP(d.fecha,d.hora_inicio)>NOW()) AS proximos,
 (SELECT COUNT(*) FROM solicitudes so JOIN disponibilidad d ON d.id_disponibilidad=so.id_disponibilidad WHERE d.id_servicio=s.id_servicio AND so.estado='PENDIENTE') AS pendientes
 FROM servicios s JOIN categorias c ON c.id_categoria=s.id_categoria JOIN usuario_profesional u ON u.id_usuario_profesional=s.id_usuario_profesional" . ($u['rol'] === 'ADMIN' ? '' : ' WHERE s.id_usuario_profesional=?') . " ORDER BY s.estado='ACTIVO' DESC, s.id_servicio DESC", $u['rol'] === 'ADMIN' ? [] : [$u['id']])->fetchAll();
?>
<div class="page-heading">
    <h1><?= $u['rol'] === 'ADMIN' ? 'Servicios' : 'Mis servicios' ?> <span class="count"><?= e(count($services)) ?></span></h1>
    <a class="button" href="<?= e(url('servicios', ['nuevo'=>1])) ?>"><?= icon('plus') ?> Nuevo servicio</a>
</div>
<?php if (!$services): ?>
<section class="panel empty onboarding">
    <?= icon('briefcase', 'heading-icon') ?>
    <h2>Publica tu primer servicio</h2>
    <ol class="steps"><li><b>1</b> Crea el servicio</li><li><b>2</b> Agrega horarios</li><li><b>3</b> Recibe solicitudes</li></ol>
    <a class="button" href="<?= e(url('servicios', ['nuevo'=>1])) ?>"><?= icon('plus') ?> Crear servicio</a>
</section>
<?php endif ?>
<div class="manage-list">
<?php foreach ($services as $s): ?>
    <article class="panel managed-item manage-card">
        <div class="managed-service-icon"><?= icon($s['icono']) ?></div>
        <div class="manage-main">
            <div class="manage-title"><h2><?= e($s['titulo']) ?></h2><?= badge($s['estado']) ?></div>
            <p class="muted"><?= e($s['categoria']) ?> · <?= money($s['precio']) ?><?php if ($u['rol'] === 'ADMIN'): ?> · <?= e($s['nombre'] . ' ' . $s['apellido']) ?><?php endif ?></p>
            <div class="manage-status">
                <?php if ((int)$s['proximos']): ?><span class="status ok"><?= icon('clock') ?><?= e($s['proximos']) ?> horario<?= (int)$s['proximos'] === 1 ? '' : 's' ?> próximo<?= (int)$s['proximos'] === 1 ? '' : 's' ?></span>
                <?php elseif ($s['estado'] === 'ACTIVO'): ?><span class="status warn"><?= icon('clock') ?>Sin horarios: nadie puede solicitarlo</span><?php endif ?>
                <?php if ((int)$s['pendientes']): ?><a class="status pending" href="<?= e(url('solicitudes')) ?>"><?= e($s['pendientes']) ?> solicitud<?= (int)$s['pendientes'] === 1 ? '' : 'es' ?> por confirmar</a><?php endif ?>
            </div>
        </div>
        <div class="actions manage-actions">
            <a class="button small" href="<?= e(url('horarios',['id'=>$s['id']])) ?>"><?= icon('clock') ?> Horarios</a>
            <a class="button small secondary" href="<?= e(url('servicios',['id'=>$s['id']])) ?>"><?= icon('edit') ?> Editar</a>
            <a class="button small secondary" href="<?= e(url('detalle',['id'=>$s['id']])) ?>" aria-label="Ver <?= e($s['titulo']) ?>"><?= icon('eye') ?> Ver</a>
            <form method="post" <?= $s['estado'] === 'ACTIVO' ? 'data-confirm="¿Desactivar el servicio? Se oculta del catálogo; no se borran solicitudes."' : '' ?>><?= csrf() ?><input type="hidden" name="action" value="<?= $s['estado'] === 'ACTIVO' ? 'desactivar_servicio' : 'activar_servicio' ?>"><input type="hidden" name="id" value="<?= e($s['id']) ?>"><button class="text-button <?= $s['estado'] === 'ACTIVO' ? 'danger' : '' ?>"><?= $s['estado'] === 'ACTIVO' ? 'Desactivar' : 'Reactivar' ?></button></form>
        </div>
    </article>
<?php endforeach ?>
</div>
<?php if ($u['rol'] === 'PROFESIONAL') require ROOT . '/views/demo-services.php'; ?>
<?php return; endif;

$categories = query("SELECT *, id_categoria AS id FROM categorias WHERE estado='ACTIVO' ORDER BY nombre")->fetchAll();
$professionals = $u['rol'] === 'ADMIN' ? query("SELECT id_usuario_profesional, nombre, apellido FROM usuario_profesional WHERE estado='ACTIVO' AND aprobacion='APROBADA' ORDER BY nombre")->fetchAll() : [];
?>
<a class="back-link" href="<?= e(url('servicios')) ?>">← <?= $u['rol'] === 'ADMIN' ? 'Servicios' : 'Mis servicios' ?></a>
<div class="page-heading"><h1><?= $id ? 'Editar servicio' : ($fromTemplate ? 'Nuevo servicio desde ejemplo' : 'Nuevo servicio') ?></h1>
    <?php if ($id): ?><a class="button secondary" href="<?= e(url('horarios',['id'=>$id])) ?>"><?= icon('clock') ?> Horarios</a><?php endif ?>
</div>
<?php if (!$id): ?><ol class="steps steps-inline" aria-label="Pasos"><li class="current"><b>1</b> Servicio</li><li><b>2</b> Horarios</li></ol><?php endif ?>
<div class="management-grid service-editor">
    <section class="panel">
        <form method="post" enctype="multipart/form-data" class="stack" id="service-form">
            <?= csrf() ?><input type="hidden" name="action" value="servicio"><input type="hidden" name="id" value="<?= e($id) ?>">
            <?php if ($u['rol'] === 'ADMIN'): ?><label>Profesional<select name="id_usuario_profesional" required><option value="">Selecciona</option><?php foreach ($professionals as $p): ?><option value="<?= e($p['id_usuario_profesional']) ?>" <?= (int)($edit['id_usuario_profesional'] ?? 0) === (int)$p['id_usuario_profesional'] ? 'selected' : '' ?>><?= e($p['nombre'].' '.$p['apellido']) ?></option><?php endforeach ?></select></label><?php endif ?>
            <label>Título<input name="titulo" maxlength="120" value="<?= e($edit['titulo'] ?? '') ?>" placeholder="Ej. Clases de guitarra" required></label>
            <div class="form-grid">
                <label>Categoría<select id="service-category" name="categoria_id" required><option value="">Selecciona</option><?php foreach ($categories as $c): ?><option value="<?= e($c['id']) ?>" <?= (int)($edit['id_categoria'] ?? 0) === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['nombre']) ?></option><?php endforeach ?><option value="nueva">+ Nueva categoría…</option></select></label>
                <label>Precio ($)<input type="number" name="precio" min="0" max="99999999.99" step="0.01" value="<?= e($edit['precio'] ?? '') ?>" placeholder="0.00" required></label>
            </div>
            <details id="new-category-fields" class="inline-category">
                <summary>+ Nueva categoría</summary>
                <label>Nombre<input name="nueva_categoria" maxlength="80" placeholder="Ej. Fotografía"></label>
                <?= info('Se crea al guardar el servicio. Si ya existe activa, se reutiliza. Solo el administrador puede editarla o desactivarla.') ?>
            </details>
            <label>Descripción<textarea name="descripcion" rows="7" maxlength="5000" placeholder="Qué incluye, cómo trabajas y condiciones." required><?= e($edit['descripcion'] ?? '') ?></textarea></label>
            <?php if ($id): ?>
            <label>Visibilidad<select name="estado"><?php foreach (['ACTIVO'=>'Publicado en el catálogo','INACTIVO'=>'Oculto'] as $state=>$label): ?><option value="<?= e($state) ?>" <?= ($edit['estado'] ?? '') === $state ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach ?></select></label>
            <?php else: ?><input type="hidden" name="estado" value="ACTIVO"><?php endif ?>
            <fieldset class="icon-picker"><legend>Icono</legend><div class="icon-picker-grid"><?php foreach (service_icons() as $key=>$label): ?><label title="<?= e($label) ?>"><input type="radio" name="icono" value="<?= e($key) ?>" aria-label="<?= e($label) ?>" <?= ($edit['icono'] ?? 'briefcase') === $key ? 'checked' : '' ?>><?= icon($key) ?></label><?php endforeach ?></div></fieldset>
            <label>Banner <small class="muted">(opcional)</small><input type="file" name="banner" data-image-crop="banner" accept="image/jpeg,image/png,image/webp"></label>
            <?= info('JPG, PNG o WebP. Se guarda recortado a 1500 × 800. Con el editor: hasta 20 MB; sin JavaScript: hasta 8 MB con recorte central.', 'Sobre el banner') ?>
            <?php if (!empty($edit['banner'])): ?><label class="check"><input type="checkbox" name="eliminar_banner" value="1"> Quitar banner actual</label><?php endif ?>
            <button><?= $id ? 'Guardar cambios' : 'Publicar servicio' ?> <?= icon($id ? 'arrow' : 'plus') ?></button>
        </form>
    </section>
    <aside class="panel service-preview" aria-labelledby="preview-heading">
        <h2 id="preview-heading" class="eyebrow">Vista previa</h2>
        <article class="service-card" id="service-preview">
            <div class="service-art <?= !empty($edit['banner']) ? 'has-banner' : '' ?>"><?= banner_markup(($edit ?? []) + ['id'=>$id]) ?><span class="service-icon"><?= icon($edit['icono'] ?? 'briefcase') ?></span><span class="art-category" data-preview="category">Tu categoría</span></div>
            <div class="service-body"><div class="provider-line" data-preview="provider"><?= e($u['nombre'].' '.$u['apellido']) ?></div><h3 data-preview="title"><?= e($edit['titulo'] ?? 'Título del servicio') ?></h3><div class="service-bottom"><div><strong data-preview="price"><?= money($edit['precio'] ?? 0) ?></strong><small>por atención</small></div><?= icon('arrow') ?></div><span class="availability" data-preview="state">Borrador</span></div>
        </article>
    </aside>
</div>
