<?php
$u = require_role(['ADMIN','PROFESIONAL']);
$id = max(0, (int)($_GET['id'] ?? 0));
$h = query('SELECT d.*, d.id_disponibilidad AS id, TIMESTAMP(d.fecha,d.hora_inicio) <= NOW() AS empezado FROM disponibilidad d WHERE d.id_disponibilidad=?', [$id])->fetch();
if (!$h) throw new DomainException('Horario no encontrado.');
$s = service_owned((int)$h['id_servicio'], $u);
$tickets = query("SELECT so.*, so.id_solicitud AS id, c.nombre, c.apellido, c.correo, r.calificacion FROM solicitudes so JOIN usuario_cliente c ON c.id_usuario_cliente=so.id_usuario_cliente LEFT JOIN resenas r ON r.id_solicitud=so.id_solicitud WHERE so.id_disponibilidad=? ORDER BY so.numero_ticket", [$id])->fetchAll();
$active = array_values(array_filter($tickets, fn($t) => $t['estado'] !== 'CANCELADA'));
$cancelled = array_values(array_filter($tickets, fn($t) => $t['estado'] === 'CANCELADA'));
$taken = (int)$h['cupos_total'] - (int)$h['cupos_disponibles'];
$weekdays = ['Domingo','Lunes','Martes','Miércoles','Jueves','Viernes','Sábado'];
$time = strtotime($h['fecha']);
$open = $h['estado'] === 'ACTIVO';
$started = (bool)$h['empezado'];
?>
<a class="back-link" href="<?= e(url('horarios', ['id'=>$s['id']])) ?>">← Horarios de <?= e($s['titulo']) ?></a>
<div class="page-heading">
    <div><span class="eyebrow">Tickets</span><h1><?= e($weekdays[(int)date('w', $time)] . ' ' . date('d/m/Y', $time)) ?> <span class="muted ticket-hours"><?= e(substr($h['hora_inicio'],0,5) . '–' . substr($h['hora_fin'],0,5)) ?></span></h1></div>
    <?= $open ? ($started ? '<span class="badge">En curso o pasado</span>' : badge('ACTIVO')) : '<span class="badge inactivo">Cerrado</span>' ?>
</div>
<section class="panel ticket-summary">
    <div class="occupancy">
        <div class="occupancy-label"><strong><?= e($taken) ?>/<?= e($h['cupos_total']) ?></strong> cupos ocupados</div>
        <progress class="occupancy-bar" max="<?= e($h['cupos_total']) ?>" value="<?= e($taken) ?>" aria-label="<?= e($taken) ?> de <?= e($h['cupos_total']) ?> cupos ocupados"></progress>
    </div>
    <form method="post" class="cupos-form">
        <?= csrf() ?><input type="hidden" name="action" value="cupos_horario"><input type="hidden" name="id" value="<?= e($id) ?>">
        <label>Cupos<input type="number" name="cupos" min="<?= e(max(1, $taken)) ?>" max="500" value="<?= e($h['cupos_total']) ?>" required></label>
        <button class="small secondary">Guardar</button>
    </form>
    <?php if ($open): ?>
    <form method="post" data-confirm="¿Cerrar este horario? Nadie más podrá pedir un ticket; los existentes se conservan."><?= csrf() ?><input type="hidden" name="action" value="desactivar_horario"><input type="hidden" name="id" value="<?= e($id) ?>"><input type="hidden" name="volver" value="tickets"><button class="small secondary">Cerrar horario</button></form>
    <?php elseif (!$started): ?>
    <form method="post"><?= csrf() ?><input type="hidden" name="action" value="reabrir_horario"><input type="hidden" name="id" value="<?= e($id) ?>"><button class="small">Reabrir horario</button></form>
    <?php endif ?>
</section>
<?= info("Cada solicitud recibe un ticket numerado en orden de llegada; los números no se reutilizan.\nPendiente → Aceptada → Atendida. Cancelar libera el cupo. \"No asistió\" se marca cuando el horario ya empezó y no libera el cupo.\nPuedes subir o bajar los cupos, pero nunca por debajo de los ocupados.", 'Cómo funcionan los tickets') ?>
<section class="panel ticket-list">
    <?php if (!$active && !(int)$h['cupos_disponibles']): ?><p class="empty muted">Sin tickets.</p><?php endif ?>
    <?php foreach ($active as $t):
        $actions = $t['estado'] === 'PENDIENTE' ? ['ACEPTADA'=>'Aceptar','CANCELADA'=>'Cancelar'] : ($t['estado'] === 'ACEPTADA' ? ['COMPLETADA'=>'Atendido'] + ($started ? ['NO_ASISTIO'=>'No asistió'] : []) + ['CANCELADA'=>'Cancelar'] : []); ?>
    <article class="ticket <?= e(strtolower($t['estado'])) ?>">
        <span class="ticket-number">#<?= e($t['numero_ticket']) ?></span>
        <div class="ticket-who"><strong><?= e($t['nombre'] . ' ' . $t['apellido']) ?></strong><small class="muted"><?= e($t['correo']) ?></small></div>
        <?= badge($t['estado']) ?>
        <div class="actions ticket-actions">
            <?php foreach ($actions as $state=>$label): ?>
            <form method="post" <?= $state === 'CANCELADA' ? 'data-confirm="¿Cancelar el ticket #' . e($t['numero_ticket']) . '? Se libera el cupo."' : '' ?>><?= csrf() ?><input type="hidden" name="action" value="estado_solicitud"><input type="hidden" name="id" value="<?= e($t['id']) ?>"><input type="hidden" name="estado" value="<?= e($state) ?>"><input type="hidden" name="volver" value="tickets"><button class="small <?= in_array($state, ['CANCELADA','NO_ASISTIO'], true) ? 'secondary' : '' ?>"><?= e($label) ?></button></form>
            <?php endforeach ?>
            <?php if ($t['calificacion']): ?><span class="rating"><?= e(str_repeat('★', (int)$t['calificacion'])) ?></span><?php endif ?>
        </div>
        <?php if ($t['notas']): ?><?= info($t['notas'], 'Nota del cliente', 'ticket-note') ?><?php endif ?>
    </article>
    <?php endforeach ?>
    <?php for ($i = 0; $i < (int)$h['cupos_disponibles']; $i++): ?>
    <div class="ticket free"><span class="ticket-number">—</span><span class="muted">Cupo libre</span></div>
    <?php endfor ?>
    <?php if ($cancelled): ?>
    <details class="info cancelled-tickets"><summary>Cancelados (<?= e(count($cancelled)) ?>)</summary>
        <?php foreach ($cancelled as $t): ?><div class="ticket cancelada"><span class="ticket-number">#<?= e($t['numero_ticket']) ?></span><div class="ticket-who"><?= e($t['nombre'] . ' ' . $t['apellido']) ?></div><?= badge('CANCELADA') ?></div><?php endforeach ?>
    </details>
    <?php endif ?>
</section>
