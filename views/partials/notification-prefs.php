<?php
// Formulario de preferencias de avisos de un profesional. Requiere $prefsFor (id) y $prefs.
?>
<form method="post" class="stack notif-prefs">
    <?= csrf() ?><input type="hidden" name="action" value="preferencias_notificacion">
    <?php if (user()['rol'] === 'ADMIN'): ?><input type="hidden" name="id_usuario_profesional" value="<?= e($prefsFor) ?>"><?php endif ?>
    <label class="check"><input type="checkbox" name="recordatorio" value="1" <?= $prefs['recordatorio'] ? 'checked' : '' ?>> Recordarme las citas próximas</label>
    <label>Avisar con<select name="minutos"><?php foreach (NOTIFICATION_MINUTES as $minutes=>$label): ?><option value="<?= e($minutes) ?>" <?= $prefs['minutos'] === $minutes ? 'selected' : '' ?>><?= e($label) ?> de anticipación</option><?php endforeach ?></select></label>
    <label class="check"><input type="checkbox" name="incluir_pendientes" value="1" <?= $prefs['incluir_pendientes'] ? 'checked' : '' ?>> Incluir citas aún pendientes de aceptar</label>
    <label class="check"><input type="checkbox" name="nueva_solicitud" value="1" <?= $prefs['nueva_solicitud'] ? 'checked' : '' ?>> Avisar de nuevas solicitudes</label>
    <label class="check"><input type="checkbox" name="cancelacion" value="1" <?= $prefs['cancelacion'] ? 'checked' : '' ?>> Avisar cuando un cliente cancela</label>
    <button>Guardar preferencias</button>
    <?= info('Los recordatorios aparecen en la campana mientras la plataforma está abierta: se revisan al navegar y cada minuto. No se envían correos.', 'Cómo llegan los avisos') ?>
</form>
