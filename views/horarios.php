<?php
$u = require_role(['ADMIN','PROFESIONAL']);
$id = max(0, (int)($_GET['id'] ?? 0));
// Desde el menú se llega sin ID: se elige entre los servicios propios.
$mine = query('SELECT id_servicio AS id, titulo, estado FROM servicios' . ($u['rol'] === 'ADMIN' ? ($id ? ' WHERE id_servicio=?' : '') : ' WHERE id_usuario_profesional=?') . " ORDER BY estado='ACTIVO' DESC, id_servicio DESC", $u['rol'] === 'ADMIN' ? ($id ? [$id] : []) : [$u['id']])->fetchAll();
if (!$id && !$mine): ?>
<div class="page-heading"><h1>Horarios</h1></div>
<section class="panel empty onboarding">
    <?= icon('clock', 'heading-icon') ?>
    <h2>Primero crea un servicio</h2>
    <a class="button" href="<?= e(url('servicios', ['nuevo'=>1])) ?>"><?= icon('plus') ?> Nuevo servicio</a>
</section>
<?php return; endif;
$id = $id ?: (int)$mine[0]['id'];
$s = service_owned($id, $u);
$horarios = query("SELECT d.*, d.id_disponibilidad AS id, (d.estado='ACTIVO' AND TIMESTAMP(d.fecha,d.hora_inicio)>NOW()) AS vigente,
 (SELECT COUNT(*) FROM solicitudes so WHERE so.id_disponibilidad=d.id_disponibilidad AND so.estado='PENDIENTE') AS pendientes,
 (SELECT COUNT(*) FROM solicitudes so WHERE so.id_disponibilidad=d.id_disponibilidad AND so.estado='ACEPTADA') AS aceptadas
 FROM disponibilidad d WHERE d.id_servicio=? ORDER BY d.fecha, d.hora_inicio", [$id])->fetchAll();
$upcoming = array_values(array_filter($horarios, fn($h) => (int)$h['vigente'] === 1));
$others = array_reverse(array_values(array_filter($horarios, fn($h) => (int)$h['vigente'] !== 1)));
$weekdays = ['domingo','lunes','martes','miércoles','jueves','viernes','sábado'];
$slot = function (array $h) use ($weekdays): string {
    $time = strtotime($h['fecha']);
    return '<span class="slot-date"><b>' . e(ucfirst($weekdays[(int)date('w', $time)])) . '</b> ' . e(date('d/m/Y', $time)) . '</span><span class="slot-time">' . e(substr($h['hora_inicio'],0,5) . ' – ' . substr($h['hora_fin'],0,5)) . '</span>';
};
?>
<div class="page-heading">
    <div><span class="eyebrow">Horarios</span><h1><?= e($s['titulo']) ?></h1></div>
    <?php if (count($mine) > 1): ?>
    <form method="get" class="service-switch">
        <input type="hidden" name="page" value="horarios">
        <label>Servicio<select name="id" data-autosubmit><?php foreach ($mine as $m): ?><option value="<?= e($m['id']) ?>" <?= (int)$m['id'] === $id ? 'selected' : '' ?>><?= e($m['titulo']) ?><?= $m['estado'] !== 'ACTIVO' ? ' (inactivo)' : '' ?></option><?php endforeach ?></select></label>
        <noscript><button class="small secondary">Ver</button></noscript>
    </form>
    <?php endif ?>
</div>
<?php if ($s['estado'] !== 'ACTIVO'): ?><p class="notice">Este servicio está oculto: sus horarios no se muestran en el catálogo.</p><?php endif ?>
<div class="management-grid">
    <section class="panel">
        <h2>Agregar horario</h2>
        <form method="post" class="stack">
            <?= csrf() ?><input type="hidden" name="action" value="horario"><input type="hidden" name="servicio_id" value="<?= e($id) ?>">
            <label>Fecha<input type="date" name="fecha" min="<?= e(date('Y-m-d')) ?>" value="<?= e(date('Y-m-d', strtotime('+1 day'))) ?>" required></label>
            <div class="form-grid"><label>Desde<input type="time" name="hora_inicio" value="09:00" required></label><label>Hasta<input type="time" name="hora_fin" value="10:00" required></label></div>
            <div class="form-grid">
                <label>Cupos<input type="number" name="cupos" min="1" max="500" value="1" required></label>
                <label>Repetir<select name="repetir"><option value="1">No repetir</option><?php foreach ([2,4,8,12] as $w): ?><option value="<?= e($w) ?>"><?= e($w) ?> semanas</option><?php endforeach ?></select></label>
            </div>
            <button><?= icon('plus') ?> Agregar horario</button>
            <?= info("Hora de Panamá. Cupos: cuántos clientes pueden solicitar ese horario.\nRepetir crea el mismo horario cada semana; las fechas que chocan con otro horario se omiten.\nEn Tickets puedes aceptar, atender, cancelar, ajustar cupos, cerrar o reabrir cada horario.", 'Cómo funcionan los horarios') ?>
        </form>
    </section>
    <section class="panel">
        <div class="section-heading"><h2>Próximos <span class="count"><?= e(count($upcoming)) ?></span></h2><a href="<?= e(url('detalle',['id'=>$id])) ?>">Ver servicio →</a></div>
        <?php if (!$upcoming): ?><p class="empty muted">Sin horarios próximos. Los clientes no pueden solicitar este servicio.</p><?php endif ?>
        <?php foreach ($upcoming as $h): $taken = (int)$h['cupos_total'] - (int)$h['cupos_disponibles']; ?>
        <article class="slot-row">
            <div class="slot-when"><?= $slot($h) ?></div>
            <div class="slot-occupancy"><progress max="<?= e($h['cupos_total']) ?>" value="<?= e($taken) ?>" aria-label="<?= e($taken) ?> de <?= e($h['cupos_total']) ?> cupos ocupados"></progress><small><?= e($taken) ?>/<?= e($h['cupos_total']) ?></small></div>
            <?php if ((int)$h['pendientes']): ?><span class="status pending"><?= e($h['pendientes']) ?> por aceptar</span><?php endif ?>
            <a class="button small secondary" href="<?= e(url('tickets', ['id'=>$h['id']])) ?>">Tickets</a>
        </article>
        <?php endforeach ?>
        <?php if ($others): ?>
        <details class="info past-slots"><summary>Pasados y cerrados (<?= e(count($others)) ?>)</summary>
            <?php foreach ($others as $h): ?><div class="slot-row muted"><div class="slot-when"><?= $slot($h) ?></div><?php if ((int)$h['pendientes'] + (int)$h['aceptadas']): ?><span class="status pending"><?= e((int)$h['pendientes'] + (int)$h['aceptadas']) ?> por cerrar</span><?php endif ?><span class="badge <?= $h['estado'] === 'ACTIVO' ? '' : 'inactivo' ?>"><?= $h['estado'] === 'ACTIVO' ? 'Pasado' : 'Cerrado' ?></span><a href="<?= e(url('tickets', ['id'=>$h['id']])) ?>">Tickets →</a></div><?php endforeach ?>
        </details>
        <?php endif ?>
    </section>
</div>
