<?php $u = require_role(); $temporary = !empty($u['password_temporal']); ?>
<div class="page-heading"><div><span class="eyebrow">MI CUENTA</span><h1><?= $temporary ? 'Cambia tu contraseña temporal.' : 'Un perfil muy tuyo.' ?></h1><p class="muted">Mantén tus datos al día y tu cuenta segura.</p></div><span class="badge"><?= e($u['rol']) ?></span></div>
<?php if ($temporary): ?>
<div class="notice" role="status">Tu contraseña es temporal y está publicada para la demostración. Debes elegir una contraseña personal diferente antes de usar la plataforma.</div>
<?php endif ?>
<?php if (!$temporary): ?>
<section class="panel profile-photo-panel">
    <?= avatar_markup($u, 'large-avatar') ?>
    <div>
        <h2>Tu foto de perfil</h2><p class="muted">Se muestra junto a tu usuario y en tus servicios. Usa una foto que quieras compartir públicamente.</p>
        <form method="post" enctype="multipart/form-data" class="stack photo-upload-form">
            <?= csrf() ?><input type="hidden" name="action" value="foto_perfil">
            <label>Seleccionar foto<input type="file" name="foto" data-image-crop="avatar" accept="image/jpeg,image/png,image/webp" required aria-describedby="photo-help"></label>
            <small id="photo-help" class="muted">JPG, PNG o WebP. Ajusta el recorte: 500 × 500 píxeles. Editor: hasta 20 MB y 24 megapíxeles; sin editor: hasta 8 MB y recorte central.</small>
            <img class="crop-result avatar-result" data-crop-preview="foto" alt="Vista previa de tu foto recortada" width="500" height="500" hidden>
            <button>Guardar foto</button>
        </form>
        <?php if ($u['foto_perfil']): ?><form method="post" class="remove-photo-form" data-confirm="¿Eliminar tu foto de perfil y volver a mostrar tus iniciales?"><?= csrf() ?><input type="hidden" name="action" value="foto_perfil"><input type="hidden" name="eliminar" value="1"><button class="text-button danger">Eliminar foto</button></form><?php endif ?>
    </div>
</section>
<?php endif ?>
<div class="two-columns">
    <?php if (!$temporary): ?>
    <section class="panel">
        <h2>Datos personales</h2>
        <form method="post" class="stack">
            <?= csrf() ?><input type="hidden" name="action" value="perfil">
            <label>Nombre<input name="nombre" value="<?= e($u['nombre']) ?>" maxlength="80" required autocomplete="given-name"></label>
            <label>Apellido<input name="apellido" value="<?= e($u['apellido']) ?>" maxlength="80" required autocomplete="family-name"></label>
            <label>Correo electrónico<input type="email" value="<?= e($u['correo']) ?>" readonly></label>
            <small class="muted">Contacta al administrador para cambiar tu correo o rol.</small>
            <button>Guardar cambios</button>
        </form>
    </section>
    <?php endif ?>
    <section class="panel">
        <h2>Seguridad</h2>
        <form method="post" class="stack">
            <?= csrf() ?><input type="hidden" name="action" value="password">
            <label><?= $temporary ? 'Contraseña temporal actual' : 'Contraseña actual' ?><input type="password" name="actual" maxlength="72" autocomplete="current-password" required></label>
            <label>Nueva contraseña<input type="password" name="password" minlength="14" maxlength="72" pattern="(?=.*\p{Lu})(?=.*\p{Ll})(?=.*[0-9])(?=.*[^\p{L}\p{N}\s]).{14,}" autocomplete="new-password" aria-describedby="password-help" required></label>
            <small id="password-help" class="muted"><?= e(password_requirements()) ?></small>
            <button>Cambiar contraseña</button>
        </form>
    </section>
</div>
