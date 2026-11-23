<?php
$u = require_role(['ADMIN','PROFESIONAL']);
$id = max(0, (int)($_GET['id'] ?? 0)); $edit = $id ? service_owned($id, $u) : null;
$fromTemplate = false;
if (!$id && isset($_GET['plantilla'])) {
    foreach (require ROOT . '/app/professional-templates.php' as $template) {
        if ($template['clave'] !== $_GET['plantilla']) continue;
        $categoryId = query("SELECT id FROM categorias WHERE nombre=? AND estado='ACTIVO'", [$template['categoria']])->fetchColumn();
        $edit = [
            'titulo'=>$template['titulo'], 'descripcion'=>str_replace('Soy '.$template['nombre'].' '.$template['apellido'], 'Soy '.$u['nombre'].' '.$u['apellido'], $template['descripcion']),
            'precio'=>$template['precio'], 'categoria_id'=>$categoryId ?: 0, 'estado'=>'ACTIVO', 'icono'=>$template['icono'],
        ];
        $fromTemplate = true;
    }
    if (!$fromTemplate) throw new DomainException('Plantilla no encontrada.');
}
$categories = query("SELECT * FROM categorias WHERE estado='ACTIVO' ORDER BY nombre")->fetchAll();
$services = query('SELECT s.*, c.nombre AS categoria, u.nombre, u.apellido FROM servicios s JOIN categorias c ON c.id=s.categoria_id JOIN usuarios u ON u.id=s.profesional_id' . ($u['rol'] === 'ADMIN' ? '' : ' WHERE s.profesional_id=?') . ' ORDER BY s.id DESC', $u['rol'] === 'ADMIN' ? [] : [$u['id']])->fetchAll();
?>
<div class="page-heading"><div><span class="eyebrow">Mi trabajo</span><h1><?= $u['rol'] === 'ADMIN' ? 'Servicios de la comunidad.' : 'Lo que sabes hacer.' ?></h1><p class="muted">Cambia lo que ofreces, amplía tu descripción o publica otro servicio. Cada oferta tiene sus propios horarios.</p></div><?= icon('briefcase', 'heading-icon') ?></div>
<div class="management-grid">
    <section class="panel">
        <h2><?= $fromTemplate ? 'Personalizar un ejemplo' : ($edit ? 'Editar mi oferta' : 'Agregar un servicio') ?></h2>
        <?php if ($fromTemplate): ?><p class="notice">Este es solo un borrador. Adapta el contenido y selecciona una categoría activa antes de publicarlo.</p><?php endif ?>
        <form method="post" class="stack">
            <?= csrf() ?><input type="hidden" name="action" value="servicio"><input type="hidden" name="id" value="<?= $id ?>">
            <label>¿Qué ofreces?<input name="titulo" maxlength="120" value="<?= e($edit['titulo'] ?? '') ?>" placeholder="Un título claro para tu servicio" required></label>
            <label>Categoría<select id="service-category" name="categoria_id" required><option value="">Selecciona una categoría activa</option><?php foreach ($categories as $c): ?><option value="<?= $c['id'] ?>" <?= (int)($edit['categoria_id'] ?? 0) === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['nombre']) ?></option><?php endforeach ?><option value="nueva">+ Crear una categoría nueva…</option></select></label>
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
                <label>Estado<select name="estado"><?php foreach (['ACTIVO','INACTIVO'] as $state): ?><option <?= ($edit['estado'] ?? '') === $state ? 'selected' : '' ?>><?= $state ?></option><?php endforeach ?></select></label>
            </div>
            <fieldset class="icon-picker"><legend>Icono del servicio</legend><div class="icon-picker-grid"><?php foreach (service_icons() as $key=>$label): ?><label title="<?= e($label) ?>"><input type="radio" name="icono" value="<?= e($key) ?>" aria-label="<?= e($label) ?>" <?= ($edit['icono'] ?? 'briefcase') === $key ? 'checked' : '' ?>><?= icon($key) ?></label><?php endforeach ?></div></fieldset>
            <button><?= $id ? 'Guardar cambios' : 'Publicar servicio' ?> <?= icon($id ? 'arrow' : 'plus') ?></button>
            <?php if ($edit): ?><a href="<?= e(url('servicios')) ?>">Cancelar edición / agregar otro servicio</a><?php endif ?>
        </form>
    </section>
    <section class="panel">
        <div class="section-heading"><h2>Mis ofertas <span class="count"><?= count($services) ?></span></h2><a href="<?= e(url('servicios')) ?>">+ Nueva</a></div>
        <?php if (!$services): ?><div class="empty"><?= icon('plus', 'heading-icon') ?><p class="muted">Empieza con tu primer servicio.</p></div><?php endif ?>
        <?php foreach ($services as $s): ?>
        <article class="managed-item">
            <div class="managed-service-icon"><?= icon($s['icono']) ?></div>
            <div class="section-heading"><h3><?= e($s['titulo']) ?></h3><span class="badge <?= strtolower($s['estado']) ?>"><?= e($s['estado']) ?></span></div>
            <p class="muted"><?= e($s['categoria']) ?> · <?= money($s['precio']) ?><?php if ($u['rol'] === 'ADMIN'): ?> · <?= e($s['nombre'] . ' ' . $s['apellido']) ?><?php endif ?></p>
            <div class="actions">
                <a href="<?= e(url('servicios',['id'=>$s['id']])) ?>">Editar oferta</a><a href="<?= e(url('horarios',['id'=>$s['id']])) ?>">Horarios</a><a href="<?= e(url('detalle',['id'=>$s['id']])) ?>">Ver</a>
                <?php if ($s['estado'] === 'ACTIVO'): ?><form method="post" data-confirm="¿Desactivar el servicio? No se borrarán las solicitudes."><?= csrf() ?><input type="hidden" name="action" value="desactivar_servicio"><input type="hidden" name="id" value="<?= $s['id'] ?>"><button class="text-button danger">Desactivar</button></form><?php endif ?>
            </div>
        </article>
        <?php endforeach ?>
    </section>
</div>
<?php require ROOT . '/views/demo-services.php'; ?>
