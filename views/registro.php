<?php if (user()) redirect('panel'); ?>
<section class="auth-layout">
    <div class="auth-intro"><h1>Encuentra ayuda.<br><em>Comparte talento.</em></h1></div>
    <div class="panel auth-card">
        <h2>Crear cuenta</h2>
        <form method="post" class="stack">
            <?= csrf() ?><input type="hidden" name="action" value="registro">
            <div class="form-grid"><label>Nombre<input name="nombre" maxlength="80" autocomplete="given-name" required></label><label>Apellido<input name="apellido" maxlength="80" autocomplete="family-name" required></label></div>
            <label>Correo electrónico<input type="email" name="correo" maxlength="190" autocomplete="email" required></label>
            <fieldset class="role-picker"><legend>Quiero</legend>
                <label><input type="radio" name="rol" value="CLIENTE" <?= ($_GET['rol'] ?? '') !== 'PROFESIONAL' ? 'checked' : '' ?>><?= icon('shoppingbag') ?><span>Contratar</span></label>
                <label><input type="radio" name="rol" value="PROFESIONAL" <?= ($_GET['rol'] ?? '') === 'PROFESIONAL' ? 'checked' : '' ?>><?= icon('briefcase') ?><span>Ofrecer servicios</span></label>
            </fieldset>
            <?= info('Las cuentas profesionales necesitan aprobación del administrador antes de ingresar. Las de cliente se activan al instante.', 'Sobre la aprobación') ?>
            <label>Contraseña<input type="password" name="password" minlength="14" maxlength="72" pattern="(?=.*\p{Lu})(?=.*\p{Ll})(?=.*[0-9])(?=.*[^\p{L}\p{N}\s]).{14,}" autocomplete="new-password" required></label>
            <?= info(password_requirements(), 'Requisitos') ?>
            <button>Crear mi cuenta ↗</button>
        </form>
        <p class="form-foot">¿Ya eres parte? <a href="<?= e(url('login')) ?>">Inicia sesión</a></p>
    </div>
</section>
