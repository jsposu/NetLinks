<?php if (user()) redirect('panel'); ?>
<section class="auth-layout">
    <div class="auth-intro"><span class="eyebrow">Tu primera conexión</span><h1>Encuentra ayuda.<br><em>Comparte talento.</em></h1><p>Elige cómo quieres ser parte de NetLinks.</p><div class="auth-decoration" aria-hidden="true">✳</div></div>
    <div class="panel auth-card">
        <h2>Únete a NetLinks.</h2><p class="muted">Crea tu cuenta y empieza a conectar.</p>
        <form method="post" class="stack">
            <?= csrf() ?><input type="hidden" name="action" value="registro">
            <div class="form-grid"><label>Nombre<input name="nombre" maxlength="80" autocomplete="given-name" required></label><label>Apellido<input name="apellido" maxlength="80" autocomplete="family-name" required></label></div>
            <label>Correo electrónico<input type="email" name="correo" maxlength="190" autocomplete="email" required></label>
            <label>Quiero…<select name="rol"><option value="CLIENTE">Contratar servicios · Cliente</option><option value="PROFESIONAL">Ofrecer mi talento · Profesional</option></select></label>
            <small class="muted">Profesionales: requieren aprobación de ADMIN para ingresar. Clientes: acceso sin aprobación.</small>
            <label>Contraseña<input type="password" name="password" minlength="14" maxlength="72" pattern="(?=.*\p{Lu})(?=.*\p{Ll})(?=.*[0-9])(?=.*[^\p{L}\p{N}\s]).{14,}" autocomplete="new-password" required aria-describedby="password-help"></label>
            <small id="password-help" class="muted"><?= e(password_requirements()) ?></small>
            <button>Crear mi cuenta ↗</button>
        </form>
        <p class="form-foot">¿Ya eres parte? <a href="<?= e(url('login')) ?>">Inicia sesión</a></p>
    </div>
</section>
