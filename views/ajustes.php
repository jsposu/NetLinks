<?php $appearance = appearance_for(user()); $presets = theme_presets(); ?>
<div class="page-heading">
    <div><span class="eyebrow">Ajustes / Apariencia</span><h1>Tu espacio. A tu manera.</h1><p class="muted">Elige un tema o construye tu propia paleta. Los cambios se previsualizan al instante y solo afectan tu experiencia.</p></div>
    <?= icon('settings', 'heading-icon') ?>
</div>
<form method="post" id="appearance-form" class="appearance-layout" data-authenticated="<?= user() ? 'true' : 'false' ?>">
    <?= csrf() ?><input type="hidden" name="action" value="apariencia">
    <div>
        <section class="panel">
            <div class="section-heading"><h2>Elige un ambiente</h2><span class="muted">3 claros · 3 oscuros</span></div>
            <?php foreach (['claro'=>'Temas claros','oscuro'=>'Temas oscuros'] as $mode=>$modeLabel): ?>
            <h3 class="theme-group-title"><?= $modeLabel ?></h3>
            <div class="theme-grid">
            <?php foreach ($presets as $key=>$preset): if ($preset['modo'] !== $mode) continue; ?>
                <label class="theme-option">
                    <input type="radio" name="preset" value="<?= e($key) ?>" <?= $appearance['preset'] === $key ? 'checked' : '' ?>>
                    <span class="theme-sample theme-<?= e($key) ?>" aria-hidden="true"><span></span><span></span><span></span></span>
                    <strong><?= e($preset['nombre']) ?></strong><small><?= e($preset['descripcion']) ?></small>
                </label>
            <?php endforeach ?>
            </div>
            <?php endforeach ?>
            <label class="theme-option custom-option"><input type="radio" name="preset" value="personalizado" <?= $appearance['preset'] === 'personalizado' ? 'checked' : '' ?>><?= icon('palette') ?><strong>Personalizado</strong><small>Una combinación completamente tuya.</small></label>
        </section>
        <section class="panel">
            <h2>Ajusta los colores</h2><p class="muted">Cambiar un color activa el tema personalizado. Procura mantener un buen contraste entre texto y fondos.</p>
            <div class="color-grid">
            <?php foreach (['acento'=>'Botones y enlaces','fondo'=>'Fondo de la página','superficie'=>'Tarjetas y formularios','texto'=>'Texto principal','destacado'=>'Detalles y destacados'] as $key=>$label): ?>
                <label class="color-control"><span><?= e($label) ?></span><input type="color" name="colores[<?= $key ?>]" data-color="<?= $key ?>" value="<?= e($appearance['colores'][$key]) ?>"><output data-color-value="<?= $key ?>"><?= e($appearance['colores'][$key]) ?></output></label>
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
        <h2>Menos ruido.<br>Más posibilidades.</h2><p class="muted">Así se ven tus tarjetas, textos y botones con esta paleta.</p>
        <span class="badge activo">Disponible</span><hr><a class="button" href="<?= e(url()) ?>">Explorar servicios <?= icon('arrow') ?></a><p class="preview-note muted">No cambia la apariencia de otros usuarios ni el contenido de los servicios.</p>
    </aside>
</form>
