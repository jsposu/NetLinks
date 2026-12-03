<?php
$u = require_role();
$where = $u['rol'] === 'CLIENTE' ? 'WHERE so.id_usuario_cliente=?' : ($u['rol'] === 'PROFESIONAL' ? 'WHERE s.id_usuario_profesional=?' : '');
$params = $where ? [$u['id']] : [];
$filter = is_string($_GET['estado'] ?? null) && in_array($_GET['estado'], ['PENDIENTE','ACEPTADA','COMPLETADA','NO_ASISTIO','CANCELADA'], true) ? $_GET['estado'] : '';
if ($filter) { $where .= ($where ? ' AND' : 'WHERE') . ' so.estado=?'; $params[] = $filter; }
// Lo que requiere acción aparece primero.
$requests = query("SELECT so.*, so.id_solicitud AS id, s.titulo, s.id_servicio, d.fecha, d.hora_inicio, d.hora_fin, c.nombre AS cliente, c.apellido AS cliente_apellido, p.nombre AS profesional, p.apellido AS profesional_apellido, TIMESTAMP(d.fecha,d.hora_inicio) <= NOW() AS empezado, r.id_resena, r.calificacion, r.comentario, r.visible, r.respuesta FROM solicitudes so JOIN disponibilidad d ON d.id_disponibilidad=so.id_disponibilidad JOIN servicios s ON s.id_servicio=d.id_servicio JOIN usuario_cliente c ON c.id_usuario_cliente=so.id_usuario_cliente JOIN usuario_profesional p ON p.id_usuario_profesional=s.id_usuario_profesional LEFT JOIN resenas r ON r.id_solicitud=so.id_solicitud $where ORDER BY FIELD(so.estado,'PENDIENTE','ACEPTADA','COMPLETADA','NO_ASISTIO','CANCELADA'), d.fecha, d.hora_inicio, so.id_solicitud DESC", $params)->fetchAll();
?>
<div class="page-heading"><h1><?= $u['rol'] === 'CLIENTE' ? 'Mis solicitudes' : 'Solicitudes' ?></h1></div>
<nav class="category-chips" aria-label="Filtrar por estado">
    <a class="chip <?= !$filter ? 'selected' : '' ?>" href="<?= e(url('solicitudes')) ?>">Todas</a>
    <?php foreach (['PENDIENTE','ACEPTADA','COMPLETADA','NO_ASISTIO','CANCELADA'] as $state): ?><a class="chip <?= $filter === $state ? 'selected' : '' ?>" href="<?= e(url('solicitudes', ['estado'=>$state])) ?>"><?= e(state_label($state)) ?></a><?php endforeach ?>
</nav>
<?php if (!$requests): ?><section class="panel empty"><h2><?= $filter ? 'Nada por aquí' : 'Aún no hay solicitudes' ?></h2><?php if ($u['rol'] === 'CLIENTE'): ?><a class="button" href="<?= e(url()) ?>">Explorar servicios <?= icon('arrow') ?></a><?php endif ?></section><?php endif ?>
<div class="request-list"><?php foreach ($requests as $s): ?><article class="panel request-card">
    <div class="section-heading"><div><span class="eyebrow ticket-tag">Ticket #<?= e($s['numero_ticket']) ?></span><h2><?= e($s['titulo']) ?></h2></div><?= badge($s['estado']) ?></div>
    <div class="request-meta">
        <span><b>Cuándo</b><?= e(date('d/m/Y',strtotime($s['fecha'])) . ' · ' . substr($s['hora_inicio'],0,5) . '–' . substr($s['hora_fin'],0,5)) ?></span>
        <?php if ($u['rol'] !== 'CLIENTE'): ?><span><b>Cliente</b><?= e($s['cliente'] . ' ' . $s['cliente_apellido']) ?></span><?php endif ?>
        <?php if ($u['rol'] !== 'PROFESIONAL'): ?><span><b>Profesional</b><?= e($s['profesional'] . ' ' . $s['profesional_apellido']) ?></span><?php endif ?>
    </div>
    <?php if ($s['notas']): ?><?= info($s['notas'], 'Nota del cliente') ?><?php endif ?>
    <div class="actions"><?php
    $transitions = $s['estado'] === 'PENDIENTE' ? ['ACEPTADA'=>'Aceptar','CANCELADA'=>'Cancelar'] : ($s['estado'] === 'ACEPTADA' ? ['COMPLETADA'=>'Atendido'] + ($s['empezado'] ? ['NO_ASISTIO'=>'No asistió'] : []) + ['CANCELADA'=>'Cancelar'] : []);
    foreach ($transitions as $state=>$label): if ($u['rol'] === 'CLIENTE' && $state !== 'CANCELADA') continue; ?>
        <form method="post" <?= $state === 'CANCELADA' ? 'data-confirm="¿Cancelar esta solicitud?"' : '' ?>><?= csrf() ?><input type="hidden" name="action" value="estado_solicitud"><input type="hidden" name="id" value="<?= e($s['id']) ?>"><input type="hidden" name="estado" value="<?= e($state) ?>"><button class="small <?= in_array($state, ['CANCELADA','NO_ASISTIO'], true) ? 'secondary' : '' ?>"><?= e($label) ?></button></form>
    <?php endforeach ?><?php if ($u['rol'] !== 'CLIENTE'): ?><a href="<?= e(url('tickets', ['id'=>$s['id_disponibilidad']])) ?>">Tickets del horario →</a><?php endif ?></div>
    <?php if ($s['calificacion']): ?><div class="review"><strong class="rating"><?= e(str_repeat('★',(int)$s['calificacion'])) ?></strong><?php if (!$s['visible']): ?> <span class="badge inactivo">Oculta por administración</span><?php endif ?>
        <?= info($s['comentario'], 'Ver reseña') ?>
        <?php if ($s['respuesta'] && $u['rol'] !== 'PROFESIONAL'): ?><?= info($s['respuesta'], 'Respuesta del profesional', 'reply-box') ?><?php endif ?>
        <?php if ($u['rol'] === 'PROFESIONAL'): ?><details class="review-form"><summary><?= $s['respuesta'] ? 'Editar respuesta →' : 'Responder →' ?></summary><form method="post" class="stack"><?= csrf() ?><input type="hidden" name="action" value="responder_resena"><input type="hidden" name="id" value="<?= e($s['id_resena']) ?>"><label>Respuesta<textarea name="respuesta" rows="3" maxlength="1000" placeholder="Déjala vacía para quitarla"><?= e($s['respuesta'] ?? '') ?></textarea></label><button>Publicar respuesta</button></form></details><?php endif ?>
    </div>
    <?php elseif ($u['rol'] === 'CLIENTE' && $s['estado'] === 'COMPLETADA'): ?><details class="review-form"><summary>Dejar reseña →</summary><form method="post" class="stack"><?= csrf() ?><input type="hidden" name="action" value="resena"><input type="hidden" name="solicitud_id" value="<?= e($s['id']) ?>"><label>Calificación<select name="calificacion"><?php for ($i=5;$i>=1;$i--): ?><option value="<?= e($i) ?>"><?= e(str_repeat('★',$i)) ?></option><?php endfor ?></select></label><label>Comentario<textarea name="comentario" rows="3" maxlength="1000" required></textarea></label><button>Publicar reseña</button></form></details><?php endif ?>
</article><?php endforeach ?></div>
