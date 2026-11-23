<?php
$id = max(0, (int)($_GET['id'] ?? 0));
$s = query('SELECT s.*, c.nombre AS categoria, c.estado AS categoria_estado, u.nombre, u.apellido, u.estado AS usuario_estado, u.aprobacion, u.foto_perfil FROM servicios s JOIN categorias c ON c.id=s.categoria_id JOIN usuarios u ON u.id=s.profesional_id WHERE s.id=?', [$id])->fetch();
$manager = $s && user() && (user()['rol'] === 'ADMIN' || (user()['rol'] === 'PROFESIONAL' && (int)user()['id'] === (int)$s['profesional_id']));
if (!$s || (!$manager && ($s['estado'] !== 'ACTIVO' || $s['categoria_estado'] !== 'ACTIVO' || $s['usuario_estado'] !== 'ACTIVO' || $s['aprobacion'] !== 'APROBADA'))) throw new DomainException('Este servicio no está disponible.');
$horarios = query("SELECT * FROM disponibilidad WHERE servicio_id=? AND estado='ACTIVO' AND cupos_disponibles>0 AND TIMESTAMP(fecha,hora_inicio)>NOW() ORDER BY fecha,hora_inicio", [$id])->fetchAll();
$reviews = query('SELECT r.*, u.nombre, u.apellido FROM resenas r JOIN solicitudes so ON so.id=r.solicitud_id JOIN usuarios u ON u.id=so.cliente_id JOIN disponibilidad d ON d.id=so.disponibilidad_id WHERE d.servicio_id=? ORDER BY r.creada_en DESC LIMIT 30', [$id])->fetchAll();
$stats = query('SELECT COUNT(*) AS total, AVG(r.calificacion) AS media FROM resenas r JOIN solicitudes so ON so.id=r.solicitud_id JOIN disponibilidad d ON d.id=so.disponibilidad_id WHERE d.servicio_id=?', [$id])->fetch();
?>
<a class="back-link" href="<?= e(url()) ?>">← Volver al catálogo</a>
<div class="detail-grid">
    <section>
        <div class="detail-art service-art"><span class="service-icon"><?= icon($s['icono']) ?></span><span class="art-category"><?= e($s['categoria']) ?></span></div>
        <div class="detail-title">
            <span class="eyebrow"><?= e($s['categoria']) ?></span><h1><?= e($s['titulo']) ?></h1>
            <p class="provider-line"><?= avatar_markup(['id'=>$s['profesional_id'],'nombre'=>$s['nombre'],'apellido'=>$s['apellido'],'foto_perfil'=>$s['foto_perfil']]) ?><?= e($s['nombre'] . ' ' . $s['apellido']) ?><span class="rating"><?= $stats['total'] ? '★ ' . number_format((float)$stats['media'],1) . ' · ' . $stats['total'] . ' reseñas' : 'Sin reseñas todavía' ?></span></p>
        </div>
        <section class="panel"><h2>Acerca de este servicio</h2><p class="pre-wrap"><?= e($s['descripcion']) ?></p><?php if ($manager): ?><a class="button secondary" href="<?= e(url('servicios',['id'=>$id])) ?>">Editar lo que ofrezco <?= icon('arrow') ?></a><?php endif ?></section>
        <section class="panel reviews">
            <h2>Experiencias que cuentan</h2><p class="muted">Reseñas de clientes con atenciones completadas. Se muestran las 30 más recientes.</p>
            <?php foreach ($reviews as $r): ?><article class="review"><span class="rating"><?= str_repeat('★', (int)$r['calificacion']) . str_repeat('☆', 5-(int)$r['calificacion']) ?></span><p class="pre-wrap"><?= e($r['comentario']) ?></p><small><?= e($r['nombre'] . ' ' . $r['apellido']) ?> · <?= e(date('d/m/Y', strtotime($r['creada_en']))) ?></small></article><?php endforeach ?>
            <?php if (!$reviews): ?><p class="muted">Este servicio aún no tiene reseñas. Tu experiencia puede ser la primera.</p><?php endif ?>
        </section>
    </section>
    <aside>
        <section class="panel booking-panel">
            <span class="eyebrow">Tu próxima conexión</span><div class="detail-price"><?= money($s['precio']) ?><small>por atención</small></div><hr>
            <h2>Elige tu horario</h2><p class="muted">La solicitud queda pendiente de aceptación por el profesional.</p>
            <?php if ($horarios): ?>
            <form method="post" class="stack">
                <?= csrf() ?><input type="hidden" name="action" value="reservar">
                <label>Horario disponible<select name="disponibilidad_id" required><?php foreach ($horarios as $h): ?><option value="<?= $h['id'] ?>"><?= e(date('d/m/Y', strtotime($h['fecha'])) . ' · ' . substr($h['hora_inicio'],0,5) . '–' . substr($h['hora_fin'],0,5) . ' · ' . $h['cupos_disponibles'] . ' cupo(s)') ?></option><?php endforeach ?></select></label>
                <label>Cuéntanos qué necesitas <small>(opcional)</small><textarea name="notas" rows="3" maxlength="1000"></textarea></label>
                <?php if (user() && user()['rol'] === 'CLIENTE'): ?><button>Solicitar atención <?= icon('arrow') ?></button><?php elseif (!user()): ?><a class="button" href="<?= e(url('login')) ?>">Ingresa para solicitar</a><?php else: ?><p class="notice">Solo las cuentas de cliente pueden solicitar atenciones.</p><?php endif ?>
            </form>
            <?php else: ?><p class="notice">No hay horarios disponibles por ahora.</p><?php endif ?>
            <small class="muted">Puedes cancelar mientras esté pendiente o aceptada. No se realizan pagos en esta plataforma.</small>
            <?php if ($manager): ?><p><a href="<?= e(url('horarios', ['id'=>$id])) ?>">Gestionar horarios →</a></p><?php endif ?>
        </section>
    </aside>
</div>
