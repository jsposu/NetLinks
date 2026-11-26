<?php if (user()) redirect('panel'); ?>
<section class="auth-layout">
    <div class="auth-intro"><span class="eyebrow">Bienvenido a NetLinks</span><h1>Vuelve a<br><em>conectar.</em></h1><p>Tus servicios y solicitudes, en un solo lugar.</p></div>
    <div class="panel auth-card">
        <h2>Ingresa a tu espacio.</h2><p class="muted">Usa el correo de tu cuenta.</p>
        <form method="post" class="stack">
            <?= csrf() ?><input type="hidden" name="action" value="login">
            <label>Correo electrónico<input type="email" name="correo" maxlength="190" autocomplete="username" required placeholder="tu@correo.com"></label>
            <label>Contraseña<input type="password" name="password" maxlength="72" autocomplete="current-password" required aria-describedby="login-security"></label>
            <small id="login-security" class="muted">Tres intentos fallidos bloquean tu cuenta 15 minutos. Espera o pide ayuda al administrador.</small>
            <button>Ingresar →</button>
        </form>
        <p class="form-foot">¿Aún no tienes una cuenta? <a href="<?= e(url('registro')) ?>">Regístrate</a></p>
    </div>
</section>
