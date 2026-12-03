<?php $u = require_role(); $temporary = !empty($u['password_temporal']); ?>
<div class="page-heading"><h1><?= $temporary ? 'Cambia tu contraseña temporal' : 'Mi perfil' ?></h1><span class="badge"><?= e(ucfirst(strtolower($u['rol']))) ?></span></div>
<?php if ($temporary): ?>
<div class="notice" role="status">Elige una contraseña nueva para continuar.</div>
<?php endif ?>
<?php if (!$temporary): ?>
<section class="panel profile-photo-panel">
    <?= avatar_markup($u, 'large-avatar') ?>
    <div>
        <h2>Foto de perfil</h2>
        <form method="post" enctype="multipart/form-data" class="stack photo-upload-form">
            <?= csrf() ?><input type="hidden" name="action" value="foto_perfil">
            <label>Seleccionar foto<input type="file" name="foto" data-image-crop="avatar" accept="image/jpeg,image/png,image/webp" required></label>
            <?= info('Es pública: aparece junto a tus servicios. JPG, PNG o WebP; se recorta a 500 × 500. Con el editor: hasta 20 MB; sin JavaScript: hasta 8 MB con recorte central.', 'Sobre la foto') ?>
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
            <?= info('Para cambiar tu correo o tipo de cuenta, contacta al administrador.', '¿Cambiar correo?') ?>
            <button>Guardar cambios</button>
        </form>
    </section>
    <?php endif ?>
    <section class="panel">
        <h2>Seguridad</h2>
        <form method="post" class="stack">
            <?= csrf() ?><input type="hidden" name="action" value="password">
            <label><?= $temporary ? 'Contraseña temporal actual' : 'Contraseña actual' ?><input type="password" name="actual" maxlength="72" autocomplete="current-password" required></label>
            <label>Nueva contraseña<input type="password" name="password" minlength="14" maxlength="72" pattern="(?=.*\p{Lu})(?=.*\p{Ll})(?=.*[0-9])(?=.*[^\p{L}\p{N}\s]).{14,}" autocomplete="new-password" required></label>
            <?= info(password_requirements(), 'Requisitos') ?>
            <button>Cambiar contraseña</button>
        </form>
    </section>
</div>
