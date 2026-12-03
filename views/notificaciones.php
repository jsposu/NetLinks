<?php
$u = require_role();
$onlyUnread = ($_GET['filtro'] ?? '') === 'sin-leer';
$number = max(1, (int)($_GET['pagina'] ?? 1)); $size = 30;
$total = (int)query('SELECT COUNT(*) FROM notificaciones WHERE ' . account_pk($u['rol']) . '=?' . ($onlyUnread ? ' AND leida=0' : ''), [(int)$u['id']])->fetchColumn();
$last = max(1, (int)ceil($total / $size)); $number = min($number, $last);
$items = latest_notifications($u, $size, $onlyUnread, ($number - 1) * $size);
?>
<div class="page-heading"><h1>Notificaciones</h1>
    <form method="post"><?= csrf() ?><input type="hidden" name="action" value="leer_notificaciones"><input type="hidden" name="volver" value="notificaciones"><button class="secondary small">Marcar todas como leídas</button></form>
</div>
<div class="<?= $u['rol'] === 'PROFESIONAL' ? 'management-grid notif-page' : '' ?>">
    <section class="panel">
        <nav class="category-chips" aria-label="Filtrar notificaciones">
            <a class="chip <?= !$onlyUnread ? 'selected' : '' ?>" href="<?= e(url('notificaciones')) ?>">Todas</a>
            <a class="chip <?= $onlyUnread ? 'selected' : '' ?>" href="<?= e(url('notificaciones', ['filtro'=>'sin-leer'])) ?>">Sin leer (<?= e(unread_count($u)) ?>)</a>
        </nav>
        <?= notification_items($items) ?>
        <?php if ($last > 1): ?><nav class="pagination" aria-label="Páginas"><?php if ($number > 1): ?><a href="<?= e(url('notificaciones', ['pagina'=>$number-1] + ($onlyUnread ? ['filtro'=>'sin-leer'] : []))) ?>">← Anterior</a><?php endif ?><span>Página <?= e($number) ?> de <?= e($last) ?></span><?php if ($number < $last): ?><a href="<?= e(url('notificaciones', ['pagina'=>$number+1] + ($onlyUnread ? ['filtro'=>'sin-leer'] : []))) ?>">Siguiente →</a><?php endif ?></nav><?php endif ?>
    </section>
    <?php if ($u['rol'] === 'PROFESIONAL'): $prefs = notification_prefs($u); $prefsFor = (int)$u['id']; ?>
    <section class="panel">
        <h2>Preferencias</h2>
        <?php require ROOT . '/views/partials/notification-prefs.php'; ?>
    </section>
    <?php elseif ($u['rol'] === 'ADMIN'): ?>
    <?= info('Para ajustar los recordatorios de un profesional, abre su cuenta en Gestión de Usuarios.', 'Preferencias de los profesionales') ?>
    <?php endif ?>
</div>
