<?php if (user()) redirect('panel'); ?>
<section class="auth-layout">
    <div class="auth-intro"><span class="eyebrow">Bienvenido a NetLinks</span><h1>Las buenas conexiones<br><em>empiezan aquí.</em></h1><p>Tu próximo proyecto, tu próximo cliente o ese profesional que estabas buscando.</p></div>
    <div class="panel auth-card">
        <span class="eyebrow">Tu espacio, tu comunidad</span><h2>Qué gusto verte de nuevo.</h2><p class="muted">Ingresa para continuar con tus conexiones.</p>
        <form method="post" class="stack">
            <?= csrf() ?><input type="hidden" name="action" value="login">
            <label>Correo electrónico<input type="email" name="correo" maxlength="190" autocomplete="username" required placeholder="tu@correo.com"></label>
            <label>Contraseña<input type="password" name="password" maxlength="72" autocomplete="current-password" required aria-describedby="login-security"></label>
            <small id="login-security" class="muted">Tres intentos fallidos bloquean tu cuenta durante 15 minutos. Puedes esperar o contactar al administrador para desbloquearla.</small>
            <button>Ingresar →</button>
        </form>
        <p class="form-foot">¿Aún no tienes una cuenta? <a href="<?= e(url('registro')) ?>">Regístrate</a></p>
    </div>
</section>
