<?php
$id = max(0, (int)($_GET['id'] ?? 0));
$s = query('SELECT s.*, s.id_servicio AS id, c.nombre AS categoria, c.estado AS categoria_estado, u.nombre, u.apellido, u.estado AS usuario_estado, u.aprobacion, u.foto_perfil FROM servicios s JOIN categorias c ON c.id_categoria=s.id_categoria JOIN usuario_profesional u ON u.id_usuario_profesional=s.id_usuario_profesional WHERE s.id_servicio=?', [$id])->fetch();
$manager = $s && user() && (user()['rol'] === 'ADMIN' || (user()['rol'] === 'PROFESIONAL' && (int)user()['id'] === (int)$s['id_usuario_profesional']));
if (!$s || (!$manager && ($s['estado'] !== 'ACTIVO' || $s['categoria_estado'] !== 'ACTIVO' || $s['usuario_estado'] !== 'ACTIVO' || $s['aprobacion'] !== 'APROBADA'))) throw new DomainException('Este servicio no está disponible.');
$horarios = query("SELECT *, id_disponibilidad AS id FROM disponibilidad WHERE id_servicio=? AND estado='ACTIVO' AND cupos_disponibles>0 AND TIMESTAMP(fecha,hora_inicio)>NOW() ORDER BY fecha,hora_inicio", [$id])->fetchAll();
// Las reseñas ocultas por administración no se muestran ni cuentan en el promedio.
$reviews = query('SELECT r.*, u.nombre, u.apellido FROM resenas r JOIN solicitudes so ON so.id_solicitud=r.id_solicitud JOIN usuario_cliente u ON u.id_usuario_cliente=so.id_usuario_cliente JOIN disponibilidad d ON d.id_disponibilidad=so.id_disponibilidad WHERE d.id_servicio=? AND r.visible=1 ORDER BY r.creada_en DESC LIMIT 30', [$id])->fetchAll();
$stats = query('SELECT COUNT(*) AS total, AVG(r.calificacion) AS media FROM resenas r JOIN solicitudes so ON so.id_solicitud=r.id_solicitud JOIN disponibilidad d ON d.id_disponibilidad=so.id_disponibilidad WHERE d.id_servicio=? AND r.visible=1', [$id])->fetch();
$canReply = user() && user()['rol'] === 'PROFESIONAL' && (int)user()['id'] === (int)$s['id_usuario_profesional'];
?>
<?php $viewer = user(); $weekdays = ['Dom','Lun','Mar','Mié','Jue','Vie','Sáb']; ?>
<a class="back-link" href="<?= e(url($manager ? 'servicios' : 'catalogo')) ?>">← <?= $manager ? 'Mis servicios' : 'Catálogo' ?></a>
<div class="detail-grid">
    <section>
        <div class="detail-art service-art <?= !empty($s['banner']) ? 'has-banner' : '' ?>"><?= banner_markup($s) ?><span class="service-icon"><?= icon($s['icono']) ?></span><span class="art-category"><?= e($s['categoria']) ?></span></div>
        <?php if ($manager && $s['estado'] !== 'ACTIVO'): ?><p class="notice">Servicio oculto: no aparece en el catálogo.</p><?php endif ?>
        <div class="detail-title">
            <span class="eyebrow"><?= e($s['categoria']) ?></span><h1><?= e($s['titulo']) ?></h1>
            <p class="provider-line"><?= avatar_markup(['id'=>$s['id_usuario_profesional'],'rol'=>'PROFESIONAL','nombre'=>$s['nombre'],'apellido'=>$s['apellido'],'foto_perfil'=>$s['foto_perfil']]) ?><?= e($s['nombre'] . ' ' . $s['apellido']) ?><?php if ($stats['total']): ?><span class="rating">★ <?= e(number_format((float)$stats['media'],1)) ?> · <?= e($stats['total']) ?> reseña<?= (int)$stats['total'] === 1 ? '' : 's' ?></span><?php endif ?></p>
        </div>
        <?php if ($horarios): ?><a class="button jump-to-booking" href="#reservar">Elegir horario · <?= money($s['precio']) ?></a><?php endif ?>
        <?= info($s['descripcion'], 'Descripción del servicio', 'description-box') ?>
        <?php if ($manager): ?><div class="actions manager-actions"><a class="button secondary small" href="<?= e(url('servicios',['id'=>$id])) ?>"><?= icon('edit') ?> Editar</a><a class="button secondary small" href="<?= e(url('horarios',['id'=>$id])) ?>"><?= icon('clock') ?> Horarios</a></div><?php endif ?>
        <section class="panel reviews">
            <h2>Reseñas <span class="count"><?= e($stats['total']) ?></span></h2>
            <?php foreach ($reviews as $r): ?><article class="review"><span class="rating"><?= e(str_repeat('★', (int)$r['calificacion']) . str_repeat('☆', 5-(int)$r['calificacion'])) ?></span><p class="pre-wrap"><?= e($r['comentario']) ?></p><small><?= e($r['nombre'] . ' ' . $r['apellido']) ?> · <?= e(date('d/m/Y', strtotime($r['creada_en']))) ?></small>
                <?php if ($r['respuesta']): ?><div class="review-reply"><b>Respuesta de <?= e($s['nombre']) ?></b><p class="pre-wrap"><?= e($r['respuesta']) ?></p></div><?php endif ?>
                <?php if ($canReply): ?><details class="review-form"><summary><?= $r['respuesta'] ? 'Editar respuesta →' : 'Responder →' ?></summary><form method="post" class="stack"><?= csrf() ?><input type="hidden" name="action" value="responder_resena"><input type="hidden" name="id" value="<?= e($r['id_resena']) ?>"><input type="hidden" name="volver" value="detalle"><label>Respuesta<textarea name="respuesta" rows="3" maxlength="1000" placeholder="Déjala vacía para quitarla"><?= e($r['respuesta'] ?? '') ?></textarea></label><button>Publicar respuesta</button></form></details><?php endif ?>
            </article><?php endforeach ?>
            <?php if (!$reviews): ?><p class="muted">Sin reseñas todavía.</p><?php endif ?>
        </section>
    </section>
    <aside>
        <section class="panel booking-panel" id="reservar">
            <div class="detail-price"><?= money($s['precio']) ?><small>por atención</small></div><hr>
            <h2>Elige tu horario</h2>
            <?php if (!$horarios): ?><p class="notice">No hay horarios disponibles.</p>
            <?php elseif ($viewer && $viewer['rol'] === 'CLIENTE'): ?>
            <form method="post" class="stack">
                <?= csrf() ?><input type="hidden" name="action" value="reservar">
                <fieldset class="slot-picker"><legend class="sr-only">Horario</legend>
                <?php foreach ($horarios as $i => $h): $t = strtotime($h['fecha']); ?>
                    <label class="slot-option"><input type="radio" name="disponibilidad_id" value="<?= e($h['id']) ?>" <?= $i === 0 ? 'checked' : '' ?> required><span><b><?= e($weekdays[(int)date('w',$t)] . ' ' . date('d/m', $t)) ?></b><?= e(substr($h['hora_inicio'],0,5) . '–' . substr($h['hora_fin'],0,5)) ?></span><small><?= e($h['cupos_disponibles']) ?> cupo<?= (int)$h['cupos_disponibles'] === 1 ? '' : 's' ?></small></label>
                <?php endforeach ?>
                </fieldset>
                <details class="info"><summary>Agregar una nota (opcional)</summary><label class="sr-only" for="notas">Nota</label><textarea id="notas" name="notas" rows="3" maxlength="1000" placeholder="Cuéntale qué necesitas"></textarea></details>
                <button>Solicitar atención <?= icon('arrow') ?></button>
                <?= info('La solicitud queda pendiente hasta que el profesional la acepte. Puedes cancelarla mientras esté pendiente o aceptada. No se realizan pagos en la plataforma.', 'Cómo funciona') ?>
            </form>
            <?php elseif (!$viewer): ?>
            <ul class="slot-list"><?php foreach (array_slice($horarios, 0, 5) as $h): $t = strtotime($h['fecha']); ?><li><b><?= e($weekdays[(int)date('w',$t)] . ' ' . date('d/m', $t)) ?></b> <?= e(substr($h['hora_inicio'],0,5) . '–' . substr($h['hora_fin'],0,5)) ?></li><?php endforeach ?></ul>
            <a class="button" href="<?= e(url('login')) ?>">Ingresa para solicitar</a>
            <?php else: ?>
            <p class="muted"><?= e(count($horarios)) ?> horario<?= count($horarios) === 1 ? '' : 's' ?> disponible<?= count($horarios) === 1 ? '' : 's' ?>.</p>
            <?php if (!$manager): ?><p class="notice">Solo las cuentas de cliente pueden solicitar.</p><?php endif ?>
            <?php endif ?>
        </section>
    </aside>
</div>
