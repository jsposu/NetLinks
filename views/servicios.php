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
$categories = query("SELECT *, id_categoria AS id FROM categorias WHERE estado='ACTIVO' ORDER BY nombre")->fetchAll();
$professionals = $u['rol'] === 'ADMIN' ? query("SELECT id_usuario_profesional, nombre, apellido FROM usuario_profesional WHERE estado='ACTIVO' AND aprobacion='APROBADA' ORDER BY nombre")->fetchAll() : [];
$services = query('SELECT s.*, s.id_servicio AS id, c.nombre AS categoria, u.nombre, u.apellido FROM servicios s JOIN categorias c ON c.id_categoria=s.id_categoria JOIN usuario_profesional u ON u.id_usuario_profesional=s.id_usuario_profesional' . ($u['rol'] === 'ADMIN' ? '' : ' WHERE s.id_usuario_profesional=?') . ' ORDER BY s.id_servicio DESC', $u['rol'] === 'ADMIN' ? [] : [$u['id']])->fetchAll();
?>
<div class="page-heading"><div><span class="eyebrow">Mi trabajo</span><h1><?= $u['rol'] === 'ADMIN' ? 'Servicios de la comunidad.' : 'Lo que sabes hacer.' ?></h1><p class="muted">Cambia lo que ofreces, amplía tu descripción o publica otro servicio. Cada oferta tiene sus propios horarios.</p></div><?= icon('briefcase', 'heading-icon') ?></div>
<div class="management-grid">
    <section class="panel">
        <h2><?= $fromTemplate ? 'Personalizar un ejemplo' : ($edit ? 'Editar mi oferta' : 'Agregar un servicio') ?></h2>
        <?php if ($fromTemplate): ?><p class="notice">Este es solo un borrador. Adapta el contenido y selecciona una categoría activa antes de publicarlo.</p><?php endif ?>
        <form method="post" enctype="multipart/form-data" class="stack" id="service-form">
            <?= csrf() ?><input type="hidden" name="action" value="servicio"><input type="hidden" name="id" value="<?= e($id) ?>">
            <?php if ($u['rol'] === 'ADMIN'): ?><label>Profesional propietario<select name="id_usuario_profesional" required><option value="">Selecciona un profesional aprobado</option><?php foreach ($professionals as $p): ?><option value="<?= e($p['id_usuario_profesional']) ?>" <?= (int)($edit['id_usuario_profesional'] ?? 0) === (int)$p['id_usuario_profesional'] ? 'selected' : '' ?>><?= e($p['nombre'].' '.$p['apellido']) ?></option><?php endforeach ?></select></label><?php endif ?>
            <label>¿Qué ofreces?<input name="titulo" maxlength="120" value="<?= e($edit['titulo'] ?? '') ?>" placeholder="Un título claro para tu servicio" required></label>
            <label>Categoría<select id="service-category" name="categoria_id" required><option value="">Selecciona una categoría activa</option><?php foreach ($categories as $c): ?><option value="<?= e($c['id']) ?>" <?= (int)($edit['id_categoria'] ?? 0) === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['nombre']) ?></option><?php endforeach ?><option value="nueva">+ Crear una categoría nueva…</option></select></label>
            <details id="new-category-fields" class="inline-category">
                <summary>+ Agregar categoría</summary>
                <label>Nombre de la nueva categoría<input name="nueva_categoria" maxlength="80" placeholder="Ej. Fotografía o mantenimiento"></label>
                <small class="muted">Se crea al guardar el servicio y queda disponible en el catálogo. Si ya existe activa, se reutiliza. Solo ADMIN puede editar o desactivar categorías.</small>
                <noscript><p>Selecciona “Crear una categoría nueva” en la lista y completa el nombre.</p></noscript>
            </details>
            <label>Qué incluye y cómo trabajas<textarea name="descripcion" rows="9" maxlength="5000" placeholder="Presenta tu experiencia, lo que incluye la atención, entregables y condiciones." required><?= e($edit['descripcion'] ?? '') ?></textarea></label>
            <small class="muted">Puedes agregar detalles, paquetes o condiciones aquí. Para una oferta con otro precio u horario, crea un servicio separado.</small>
            <div class="form-grid">
                <label>Precio por atención ($)<input type="number" name="precio" min="0" max="99999999.99" step="0.01" value="<?= e($edit['precio'] ?? '') ?>" required></label>
                <label>Estado<select name="estado"><?php foreach (['ACTIVO','INACTIVO'] as $state): ?><option <?= ($edit['estado'] ?? '') === $state ? 'selected' : '' ?>><?= e($state) ?></option><?php endforeach ?></select></label>
            </div>
            <fieldset class="icon-picker"><legend>Icono del servicio</legend><div class="icon-picker-grid"><?php foreach (service_icons() as $key=>$label): ?><label title="<?= e($label) ?>"><input type="radio" name="icono" value="<?= e($key) ?>" aria-label="<?= e($label) ?>" <?= ($edit['icono'] ?? 'briefcase') === $key ? 'checked' : '' ?>><?= icon($key) ?></label><?php endforeach ?></div></fieldset>
            <label>Banner del servicio (opcional)<input type="file" name="banner" data-image-crop="banner" accept="image/jpeg,image/png,image/webp" aria-describedby="banner-help"></label>
            <small id="banner-help" class="muted">Horizontal o vertical: ajusta el encuadre. Guardamos solo un JPG de 1500 × 800. Editor: hasta 20 MB y 24 megapíxeles; sin editor: hasta 8 MB y recorte central.</small>
            <?php if (!empty($edit['banner'])): ?><label><input type="checkbox" name="eliminar_banner" value="1"> Quitar el banner actual</label><?php endif ?>
            <button><?= $id ? 'Guardar cambios' : 'Publicar servicio' ?> <?= icon($id ? 'arrow' : 'plus') ?></button>
            <?php if ($edit): ?><a href="<?= e(url('servicios')) ?>">Cancelar edición / agregar otro servicio</a><?php endif ?>
        </form>
    </section>
    <section class="panel">
        <section class="service-preview" aria-labelledby="preview-heading">
            <span class="eyebrow">Así se verá tu oferta</span><h2 id="preview-heading">Vista previa</h2>
            <article class="service-card" id="service-preview">
                <div class="service-art <?= !empty($edit['banner']) ? 'has-banner' : '' ?>"><?= banner_markup(($edit ?? []) + ['id'=>$id]) ?><span class="service-icon"><?= icon($edit['icono'] ?? 'briefcase') ?></span><span class="art-category" data-preview="category">Tu categoría</span></div>
                <div class="service-body"><div class="provider-line" data-preview="provider"><?= e($u['nombre'].' '.$u['apellido']) ?></div><h3 data-preview="title"><?= e($edit['titulo'] ?? 'El título de tu servicio') ?></h3><p data-preview="description"><?= e(mb_strimwidth($edit['descripcion'] ?? 'Cuenta qué ofreces y cómo puedes ayudar.',0,142,'…')) ?></p><div class="service-bottom"><div><strong data-preview="price"><?= money($edit['precio'] ?? 0) ?></strong><small>por atención</small></div><?= icon('arrow') ?></div><span class="availability" data-preview="state">Borrador · No publicado</span></div>
            </article>
            <p class="muted"><small>Vista orientativa. Los horarios se agregan después de guardar.</small></p>
            <noscript><p>Activa JavaScript para actualizar la vista previa mientras escribes.</p></noscript>
        </section>
        <div class="section-heading"><h2>Mis ofertas <span class="count"><?= e(count($services)) ?></span></h2><a href="<?= e(url('servicios')) ?>">+ Nueva</a></div>
        <?php if (!$services): ?><div class="empty"><?= icon('plus', 'heading-icon') ?><p class="muted">Empieza con tu primer servicio.</p></div><?php endif ?>
        <?php foreach ($services as $s): ?>
        <article class="managed-item">
            <div class="managed-service-icon"><?= icon($s['icono']) ?></div>
            <div class="section-heading"><h3><?= e($s['titulo']) ?></h3><span class="badge <?= e(strtolower($s['estado'])) ?>"><?= e($s['estado']) ?></span></div>
            <p class="muted"><?= e($s['categoria']) ?> · <?= money($s['precio']) ?><?php if ($u['rol'] === 'ADMIN'): ?> · <?= e($s['nombre'] . ' ' . $s['apellido']) ?><?php endif ?></p>
            <div class="actions">
                <a href="<?= e(url('servicios',['id'=>$s['id']])) ?>">Editar oferta</a><a href="<?= e(url('horarios',['id'=>$s['id']])) ?>">Horarios</a><a href="<?= e(url('detalle',['id'=>$s['id']])) ?>">Ver</a>
                <?php if ($s['estado'] === 'ACTIVO'): ?><form method="post" data-confirm="¿Desactivar el servicio? No se borrarán las solicitudes."><?= csrf() ?><input type="hidden" name="action" value="desactivar_servicio"><input type="hidden" name="id" value="<?= e($s['id']) ?>"><button class="text-button danger">Desactivar</button></form><?php endif ?>
            </div>
        </article>
        <?php endforeach ?>
    </section>
</div>
<?php if ($u['rol'] === 'PROFESIONAL' && !$id) require ROOT . '/views/demo-services.php'; ?>
