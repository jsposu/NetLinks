<?php if (user()) redirect('panel'); ?>
<section class="auth-layout">
    <div class="auth-intro"><h1>Vuelve a<br><em>conectar.</em></h1></div>
    <div class="panel auth-card">
        <h2>Ingresar</h2>
        <form method="post" class="stack">
            <?= csrf() ?><input type="hidden" name="action" value="login">
            <label>Correo electrónico<input type="email" name="correo" maxlength="190" autocomplete="username" required placeholder="tu@correo.com"></label>
            <label>Contraseña<input type="password" name="password" maxlength="72" autocomplete="current-password" required></label>
            <?= info('Tres intentos fallidos bloquean la cuenta 15 minutos. Espera o pide ayuda al administrador.', 'Seguridad') ?>
            <button>Ingresar →</button>
        </form>
        <p class="form-foot">¿Aún no tienes una cuenta? <a href="<?= e(url('registro')) ?>">Regístrate</a></p>
    </div>
</section>
