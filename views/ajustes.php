<?php $appearance = appearance_for(user()); $presets = theme_presets(); ?>
<div class="page-heading">
    <h1>Apariencia</h1>
</div>
<form method="post" id="appearance-form" class="appearance-layout" data-authenticated="<?= user() ? 'true' : 'false' ?>">
    <?= csrf() ?><input type="hidden" name="action" value="apariencia">
    <div>
        <section class="panel">
            <h2>Tema</h2>
            <?php foreach (['oscuro'=>'Temas oscuros','claro'=>'Temas claros'] as $mode=>$modeLabel): ?>
            <h3 class="theme-group-title"><?= e($modeLabel) ?></h3>
            <div class="theme-grid">
            <?php foreach ($presets as $key=>$preset): if ($preset['modo'] !== $mode) continue; ?>
                <label class="theme-option">
                    <input type="radio" name="preset" value="<?= e($key) ?>" <?= $appearance['preset'] === $key ? 'checked' : '' ?>>
                    <span class="theme-sample theme-<?= e($key) ?>" aria-hidden="true"><span></span><span></span><span></span></span>
                    <strong><?= e($preset['nombre']) ?></strong><?= info($preset['descripcion'], 'Descripción') ?>
                </label>
            <?php endforeach ?>
            </div>
            <?php endforeach ?>
            <label class="theme-option custom-option"><input type="radio" name="preset" value="personalizado" <?= $appearance['preset'] === 'personalizado' ? 'checked' : '' ?>><?= icon('palette') ?><strong>Personalizado</strong><?= info('Una combinación completamente tuya.', 'Descripción') ?></label>
        </section>
        <section class="panel">
            <h2>Menú</h2>
            <?php $frame = ($_COOKIE['netlinks-frame'] ?? '') === 'plain' ? 'plain' : 'contrast'; ?>
            <fieldset class="frame-picker"><legend class="sr-only">Estilo del menú</legend>
                <label class="theme-option"><input type="radio" name="marco" value="contrast" <?= $frame === 'contrast' ? 'checked' : '' ?>><span class="frame-sample contrast" aria-hidden="true"><span></span><span></span></span><strong>Marco con contraste</strong></label>
                <label class="theme-option"><input type="radio" name="marco" value="plain" <?= $frame === 'plain' ? 'checked' : '' ?>><span class="frame-sample plain" aria-hidden="true"><span></span><span></span></span><strong>Plano</strong></label>
            </fieldset>
            <?= info('El marco con contraste rodea el contenido con el color oscuro del menú. El estilo plano usa los colores del tema sin marco. Se aplica al instante en este navegador.') ?>
        </section>
        <section class="panel">
            <h2>Colores</h2><?= info('Cambiar un color activa el tema personalizado. Mantén buen contraste entre texto y fondos.') ?>
            <div class="color-grid">
            <?php foreach (['acento'=>'Botones y enlaces','fondo'=>'Fondo de la página','superficie'=>'Tarjetas y formularios','texto'=>'Texto principal','borde'=>'Bordes','destacado'=>'Detalles y destacados'] as $key=>$label): ?>
                <label class="color-control"><span><?= e($label) ?></span><input type="color" name="colores[<?= e($key) ?>]" data-color="<?= e($key) ?>" value="<?= e($appearance['colores'][$key]) ?>"><output data-color-value="<?= e($key) ?>"><?= e($appearance['colores'][$key]) ?></output></label>
            <?php endforeach ?>
            </div>
            <p id="contrast-message" class="muted contrast-message" role="status" aria-live="polite"></p>
        </section>
        <div class="settings-actions"><button type="submit">Guardar apariencia</button><button type="button" id="reset-appearance" class="secondary">Restablecer tema original</button></div>
        <p id="appearance-status" class="muted" role="status" aria-live="polite"><?= user() ? 'Se guarda en tu cuenta y se aplica cuando vuelvas a iniciar sesión, también en otro dispositivo.' : 'Sin cuenta se guarda solo en este navegador. Inicia sesión para guardar una paleta en tu cuenta.' ?></p>
        <noscript><p class="notice">Puedes guardar un tema predefinido con tu cuenta sin JavaScript. La vista previa, los colores personalizados y las preferencias de invitados requieren JavaScript.</p></noscript>
    </div>
    <aside class="panel theme-preview">
        <span class="eyebrow">Vista previa</span><div class="preview-icon"><?= icon('computer') ?></div>
        <h2>Menos ruido.<br>Más posibilidades.</h2>
        <span class="badge activo">Disponible</span><hr><a class="button" href="<?= e(url()) ?>">Explorar servicios <?= icon('arrow') ?></a>
    </aside>
</form>
