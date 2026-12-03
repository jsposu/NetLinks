<?php
$u = require_role();
$scope = $u['rol'] === 'CLIENTE' ? ' WHERE so.id_usuario_cliente=?' : ($u['rol'] === 'PROFESIONAL' ? ' WHERE s.id_usuario_profesional=?' : '');
$params = $scope ? [$u['id']] : [];
$counts = query("SELECT COUNT(*) AS total, COALESCE(SUM(so.estado='PENDIENTE'),0) AS pendientes, COALESCE(SUM(so.estado='COMPLETADA'),0) AS completadas FROM solicitudes so JOIN disponibilidad d ON d.id_disponibilidad=so.id_disponibilidad JOIN servicios s ON s.id_servicio=d.id_servicio $scope", $params)->fetch();
$recent = query("SELECT so.*, so.id_solicitud AS id, s.titulo, d.fecha, d.hora_inicio FROM solicitudes so JOIN disponibilidad d ON d.id_disponibilidad=so.id_disponibilidad JOIN servicios s ON s.id_servicio=d.id_servicio $scope ORDER BY so.creada_en DESC, so.id_solicitud DESC LIMIT 5", $params)->fetchAll();
$mine = $u['rol'] === 'PROFESIONAL' ? query("SELECT s.id_servicio AS id, s.titulo, s.icono, (SELECT COUNT(*) FROM disponibilidad d WHERE d.id_servicio=s.id_servicio AND d.estado='ACTIVO' AND TIMESTAMP(d.fecha,d.hora_inicio)>NOW()) AS proximos FROM servicios s WHERE s.id_usuario_profesional=? AND s.estado='ACTIVO' ORDER BY s.id_servicio DESC", [$u['id']])->fetchAll() : [];
$withoutSlots = array_filter($mine, fn($s) => !(int)$s['proximos']);
?>
<div class="page-heading">
    <h1>Hola, <?= e($u['nombre']) ?><span class="gold">.</span></h1>
    <?php if ($u['rol'] === 'CLIENTE'): ?><a class="button" href="<?= e(url('catalogo')) ?>">Explorar servicios <?= icon('arrow') ?></a>
    <?php elseif ($u['rol'] === 'PROFESIONAL'): ?><?php if ($mine): ?><a class="button secondary" href="<?= e(url('servicios')) ?>">Mis servicios <?= icon('arrow') ?></a><?php endif ?>
    <?php else: ?><a class="button" href="<?= e(url('usuarios', ['filtro'=>'pendientes'])) ?>">Aprobaciones pendientes <?= icon('arrow') ?></a><?php endif ?>
</div>
<?php if ($u['rol'] === 'PROFESIONAL' && !$mine): ?>
<section class="panel onboarding-row">
    <ol class="steps"><li><b>1</b> Crea un servicio</li><li><b>2</b> Agrega horarios</li><li><b>3</b> Recibe solicitudes</li></ol>
    <a class="button" href="<?= e(url('servicios', ['nuevo'=>1])) ?>"><?= icon('plus') ?> Crear servicio</a>
</section>
<?php endif ?>
<?php foreach ($withoutSlots as $s): ?>
<div class="notice warn-notice"><span><?= icon('clock') ?> <b><?= e($s['titulo']) ?></b> no tiene horarios próximos.</span><a class="button small" href="<?= e(url('horarios', ['id'=>$s['id']])) ?>">Agregar horario</a></div>
<?php endforeach ?>
<div class="stats-grid">
    <a class="stat panel" href="<?= e(url('solicitudes')) ?>"><span>Solicitudes</span><strong><?= e($counts['total']) ?></strong></a>
    <a class="stat panel" href="<?= e(url('solicitudes')) ?>"><span>Pendientes</span><strong><?= e($counts['pendientes']) ?></strong></a>
    <a class="stat panel" href="<?= e(url('solicitudes')) ?>"><span>Completadas</span><strong><?= e($counts['completadas']) ?></strong></a>
</div>
<section class="panel"><div class="section-heading"><h2>Recientes</h2><a href="<?= e(url('solicitudes')) ?>">Ver todas →</a></div><?php if (!$recent): ?><p class="empty muted">Sin solicitudes todavía.</p><?php endif ?><?php foreach ($recent as $s): ?><div class="list-row"><div><strong><?= e($s['titulo']) ?></strong><small><?= e(date('d/m/Y',strtotime($s['fecha'])) . ' · ' . substr($s['hora_inicio'],0,5)) ?></small></div><?= badge($s['estado']) ?></div><?php endforeach ?></section>
