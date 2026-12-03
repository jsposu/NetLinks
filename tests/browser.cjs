/* Opcional: Playwright de pruebas, nunca es una dependencia de la web. */
const { chromium } = require('playwright');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');

(async () => {
  const [base, screenshots, mode] = process.argv.slice(2);
  fs.mkdirSync(screenshots, { recursive: true });
  const browser = await chromium.launch({ executablePath: process.env.CHROMIUM_PATH || '/usr/bin/chromium', headless: true });
  try {
    const context = await browser.newContext({ viewport: { width: 1440, height: 1100 } });
    await context.addInitScript(() => {
      window.policyViolations = [];
      document.addEventListener('securitypolicyviolation', event => window.policyViolations.push(event.violatedDirective));
    });
    const page = await context.newPage();
    const errors = [];
    page.on('pageerror', error => errors.push(error.message));
    if (mode === 'admin') {
      await page.goto(base + '/index.php?page=login');
      await page.locator('[name="correo"]').fill(process.env.TEST_ADMIN_EMAIL);
      await page.locator('[name="password"]').fill(process.env.TEST_ADMIN_PASSWORD);
      await page.getByRole('button', { name: /^Ingresar/ }).click();
      await page.getByRole('link', { name: 'Gestión de Usuarios', exact: true }).click();
      assert.equal(await page.locator('h1').textContent(), 'Gestión de Usuarios');
      assert.match(await page.locator('h2').last().textContent(), /^Usuarios/);
      await page.getByRole('link', { name: 'Pendientes', exact: true }).click();
      assert.equal(await page.locator('tbody tr').count(), 1);
      await page.screenshot({ path: path.join(screenshots, 'gestion-usuarios-escritorio.png'), fullPage: true });
      await page.locator('tbody').getByRole('link', { name: 'Editar →' }).click();
      assert.equal(await page.locator('select[name="aprobacion"]').inputValue(), 'PENDIENTE');
      assert.equal(await page.getByRole('button', { name: 'Desbloquear / reiniciar intentos', exact: true }).count(), 1);
      await page.setViewportSize({ width: 375, height: 900 });
      await page.screenshot({ path: path.join(screenshots, 'gestion-usuarios-movil.png'), fullPage: true });
      assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth), 'Gestión de Usuarios sin desbordamiento móvil');
      await page.setViewportSize({ width: 1440, height: 1100 });
      await page.goto(base + '/index.php?page=servicios&nuevo=1');
      assert.ok(await page.locator('.icon-picker input[type="radio"]').count() >= 40, 'Más de cuarenta iconos');
      assert.equal(await page.locator('.icon-picker label span').count(), 0, 'Iconos sin descripciones visibles');
      await page.locator('#service-category').selectOption('nueva');
      await page.locator('[name="nueva_categoria"]').fill('Categoría de demostración visual');
      assert.ok(await page.locator('#new-category-fields').evaluate(element => element.open), 'Crear categoría abre el campo en el mismo formulario');
      await page.getByRole('radio', { name: 'Fotografía', exact: true }).check();
      await page.screenshot({ path: path.join(screenshots, 'servicios-iconos-categorias.png'), fullPage: true });
      await page.setViewportSize({ width: 375, height: 900 });
      assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth), 'Selector de iconos sin desbordamiento móvil');
      await page.goto(base + '/index.php?page=perfil');
      assert.equal(await page.locator('input[type="file"][name="foto"]').count(), 1, 'Selector de foto de perfil');
      assert.equal(await page.locator('.photo-upload-form').getAttribute('enctype'), 'multipart/form-data');
      await page.screenshot({ path: path.join(screenshots, 'perfil-foto-movil.png'), fullPage: true });
      assert.deepEqual(errors, [], 'Gestión de Usuarios sin errores JavaScript');
      console.log('Navegador ADMIN: Gestión de Usuarios, pendientes, aprobación, desbloqueo y móvil correctos.');
      return;
    }
    if (mode === 'professional') {
      await page.goto(base + '/index.php?page=login');
      await page.locator('[name="correo"]').fill('profesional@netlinks.pa');
      await page.locator('[name="password"]').fill(process.env.TEST_PRO_PASSWORD);
      await page.getByRole('button', { name: /^Ingresar/ }).click();
      await page.goto(base + '/index.php?page=ajustes');
      await page.locator('[name="preset"][value="cloud-blue"]').check();
      await page.getByRole('button', { name: 'Guardar apariencia', exact: true }).click();
      await page.reload();
      assert.equal(await page.locator('html').getAttribute('data-theme'), 'cloud-blue', 'Tema de cuenta persistente');
      await page.locator('[name="preset"][value="midnight-blue"]').check();
      await page.getByRole('button', { name: 'Guardar apariencia', exact: true }).click();
      await page.goto(base + '/index.php?page=servicios');
      assert.equal(await page.locator('.demo-card').count(), 3);
      await page.getByRole('link', { name: 'Nuevo servicio' }).first().click();
      await page.locator('[name="titulo"]').fill('Banner y vista previa de prueba');
      await page.locator('[name="descripcion"]').fill('Descripción que se actualiza al escribir.');
      await page.locator('[name="precio"]').fill('42.50');
      await page.locator('[name="categoria_id"]').selectOption({ index: 1 });
      await page.getByRole('radio', { name: 'Fotografía', exact: true }).check();
      assert.equal(await page.locator('[data-preview="title"]').textContent(), 'Banner y vista previa de prueba');
      assert.match(await page.locator('[data-preview="price"]').textContent(), /42[.,]50/);
      assert.equal(await page.locator('#service-preview .service-icon svg').count(), 1);
      const buffer = Buffer.from(await page.evaluate(() => {
        const canvas = document.createElement('canvas');
        canvas.width = 2400; canvas.height = 1600;
        const ctx = canvas.getContext('2d');
        ctx.fillStyle = '#184b63'; ctx.fillRect(0, 0, 1200, 1600);
        ctx.fillStyle = '#e5b06c'; ctx.fillRect(1200, 0, 1200, 1600);
        return canvas.toDataURL('image/png').split(',')[1];
      }), 'base64');
      const file = { name: 'panorama.png', mimeType: 'image/png', buffer };
      await page.locator('[name="banner"]').setInputFiles(file);
      await page.locator('#image-editor').waitFor({ state: 'visible' });
      await page.locator('#crop-cancel').click();
      assert.equal(await page.locator('[name="banner"]').evaluate(el => el.files.length), 0, 'Cancelar no adjunta archivo');
      await page.locator('[name="banner"]').setInputFiles(file);
      await page.locator('#image-editor').waitFor({ state: 'visible' });
      await page.locator('#crop-zoom').fill('2');
      await page.locator('#crop-x').fill('100');
      await page.screenshot({ path: path.join(screenshots, 'editor-banner.png') });
      await page.locator('#crop-apply').click();
      await page.locator('#image-editor').waitFor({ state: 'hidden' });
      assert.deepEqual(await page.locator('[name="banner"]').evaluate(async el => {
        const image = await createImageBitmap(el.files[0]);
        const result = [image.width, image.height]; image.close(); return result;
      }), [1500, 800], 'Banner recortado a 1500 × 800');
      await page.locator('#service-preview img').scrollIntoViewIfNeeded();
      await page.waitForFunction(() => document.querySelector('#service-preview img')?.naturalWidth > 0);
      await page.screenshot({ path: path.join(screenshots, 'servicio-preview-escritorio.png'), fullPage: true });
      await page.setViewportSize({ width: 375, height: 900 });
      assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), 'Vista previa sin desbordamiento móvil');
      await page.screenshot({ path: path.join(screenshots, 'servicio-preview-movil.png'), fullPage: true });
      await page.getByRole('button', { name: /^Publicar servicio/ }).click();
      assert.equal(await page.locator('[name="hora_inicio"]').count(), 1, 'Publicar lleva directo a crear horarios');
      await page.goto(base + '/index.php?page=servicios');
      assert.equal(await page.locator('.managed-item').filter({ hasText: 'Banner y vista previa de prueba' }).count(), 1, 'Servicio con banner publicado');
      await page.locator('.managed-item').filter({ hasText: 'Banner y vista previa de prueba' }).getByRole('link', { name: 'Editar', exact: true }).click();
      assert.equal(await page.locator('.demo-card').count(), 0, 'Sin demos al editar');
      await page.locator('#service-preview img').scrollIntoViewIfNeeded();
      await page.waitForFunction(() => document.querySelector('#service-preview img')?.naturalWidth > 0);
      assert.deepEqual(await page.locator('#service-preview img').evaluate(img => [img.naturalWidth, img.naturalHeight]), [1500, 800], 'Servidor conserva tamaño normalizado');
      await page.goto(base + '/index.php?page=perfil');
      await page.locator('[name="foto"]').setInputFiles(file);
      await page.locator('#image-editor').waitFor({ state: 'visible' });
      await page.locator('#crop-zoom').fill('1.5');
      await page.screenshot({ path: path.join(screenshots, 'editor-perfil-movil.png') });
      await page.locator('#crop-apply').click();
      await page.locator('#image-editor').waitFor({ state: 'hidden' });
      await page.getByRole('button', { name: 'Guardar foto', exact: true }).click();
      await page.locator('.large-avatar img').scrollIntoViewIfNeeded();
      await page.waitForFunction(() => document.querySelector('.large-avatar img')?.naturalWidth > 0);
      assert.deepEqual(await page.locator('.large-avatar img').evaluate(img => [img.naturalWidth, img.naturalHeight]), [500, 500], 'Perfil guardado a 500 × 500');
      assert.deepEqual(errors, [], 'Editor y vista previa sin errores JS');
      assert.deepEqual(await page.evaluate(() => window.policyViolations), [], 'Editor respeta CSP');
      console.log('Navegador profesional: ejemplos privados, vista previa, banner, cancelación, crop y perfil correctos.');
      return;
    }
    await page.goto(base);
    assert.equal(await page.locator('h1').evaluate(element => getComputedStyle(element).fontFamily), await page.locator('body').evaluate(element => getComputedStyle(element).fontFamily), 'Títulos y textos usan la misma tipografía de sistema');
    assert.match(await page.locator('body').evaluate(element => getComputedStyle(element).fontFamily), /apple-system/);
    assert.equal(await page.locator('.demo-card').count(), 0, 'Sin ejemplos en catálogo');
    assert.equal(await page.locator('html').getAttribute('data-theme'), 'midnight-blue', 'Tema oscuro inicial');
    await page.locator('#motion-preference').selectOption('off');
    await page.reload();
    assert.equal(await page.locator('html').getAttribute('data-motion'), 'off', 'Movimiento guardado tras recargar');
    await page.locator('#motion-preference').selectOption('system');
    await page.emulateMedia({ reducedMotion: 'reduce' });
    await page.waitForFunction(() => document.documentElement.dataset.motion === 'reduced');
    assert.equal(await page.locator('html').getAttribute('data-motion'), 'reduced', 'Respeta reducción del sistema');
    await page.locator('#motion-preference').selectOption('off');
    await page.emulateMedia({ reducedMotion: 'no-preference' });
    await page.evaluate(() => window.scrollTo(0, 0));
    const backgrounds = await page.evaluate(() => ['.content-area', '.topbar', '.sidebar'].map(selector => getComputedStyle(document.querySelector(selector)).backgroundColor));
    assert.notEqual(backgrounds[0], backgrounds[1], 'Contenido distinto del marco superior');
    assert.equal(backgrounds[1], backgrounds[2], 'Menú lateral y barra superior comparten el marco');
    await page.getByRole('button', { name: 'Contraer menú' }).click();
    assert.equal(await page.locator('html').getAttribute('data-sidebar'), 'collapsed');
    await page.reload();
    assert.equal(await page.locator('html').getAttribute('data-sidebar'), 'collapsed', 'Menú contraído persiste al recargar');
    await page.getByRole('button', { name: 'Expandir menú' }).click();
    await page.setViewportSize({ width: 768, height: 1024 });
    assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), 'Sin desbordamiento en tablet');
    await page.screenshot({ path: path.join(screenshots, 'catalogo-tablet.png'), fullPage: true });
    await page.setViewportSize({ width: 1440, height: 1100 });
    await page.screenshot({ path: path.join(screenshots, 'catalogo-escritorio.png'), fullPage: true });
    await page.screenshot({ path: path.join(screenshots, 'portada-escritorio.png') });
    await page.getByRole('link', { name: 'Apariencia', exact: true }).click();
    await page.evaluate(() => localStorage.setItem('netlinks.apariencia.invitado.v1', JSON.stringify({ preset: 'oceano-oscuro' })));
    await page.reload();
    assert.equal(await page.locator('html').getAttribute('data-theme'), 'midnight-blue', 'Migración de preferencia antigua del visitante');
    const palettes = {
      'midnight-blue': ['#0B1220','#162033','#F1F5F9','#60A5FA','#334155'],
      'graphite-teal': ['#111827','#1F2937','#F9FAFB','#2DD4BF','#374151'],
      'deep-violet': ['#14111F','#211B30','#F5F3FF','#A78BFA','#3B334D'],
      'cloud-blue': ['#F6F9FC','#FFFFFF','#172033','#2563EB','#DCE4EE'],
      'warm-stone': ['#FAF9F6','#FFFFFF','#292524','#0F766E','#E7E5E4'],
      'soft-lavender': ['#F8F7FC','#FFFFFF','#27213A','#6D4CC2','#E5E0EF'],
    };
    assert.deepEqual(await page.locator('.theme-grid [name="preset"]').evaluateAll(inputs => inputs.map(el => el.value)), Object.keys(palettes), 'Oscuros primero, en el orden solicitado');
    for (const preset of Object.keys(palettes)) {
      await page.locator(`[name="preset"][value="${preset}"]`).check();
      assert.equal(await page.locator('html').getAttribute('data-theme'), preset);
      assert.deepEqual(await page.evaluate(() => ['--fondo','--superficie','--texto-principal','--acento','--borde'].map(key => getComputedStyle(document.documentElement).getPropertyValue(key).trim().toUpperCase())), palettes[preset], 'Colores exactos: ' + preset);
      const ratios = await page.evaluate(() => {
        const root = getComputedStyle(document.documentElement);
        const canvas = document.createElement('canvas');
        canvas.width = canvas.height = 1;
        const ctx = canvas.getContext('2d', { willReadFrequently: true });
        const luminance = color => {
          ctx.fillStyle = color; ctx.fillRect(0, 0, 1, 1);
          const rgb = [...ctx.getImageData(0, 0, 1, 1).data].slice(0, 3).map(v => {
            v /= 255; return v <= .04045 ? v / 12.92 : ((v + .055) / 1.055) ** 2.4;
          });
          return rgb[0]*.2126 + rgb[1]*.7152 + rgb[2]*.0722;
        };
        const c = key => root.getPropertyValue('--' + key).trim();
        const ratio = (a, b) => { const l = [luminance(c(a)), luminance(c(b))].sort((a,b) => b-a); return (l[0]+.05)/(l[1]+.05); };
        return {
          texto: ratio('texto-principal', 'fondo'), secundario: ratio('texto-secundario','superficie'),
          boton: ratio('texto-acento','acento'), hover: ratio('texto-acento','acento-hover'),
          disabled: ratio('texto-secundario','fondo-disabled'), foco: ratio('foco','superficie'),
          control: ratio('borde-control','superficie'), exito: ratio('exito','superficie'),
          advertencia: ratio('advertencia','superficie'), error: ratio('error','superficie'),
        };
      });
      for (const [name, ratio] of Object.entries(ratios)) assert.ok(ratio >= (['foco','control'].includes(name) ? 3 : 4.5), `${preset}: contraste ${name} (${ratio.toFixed(2)})`);
      await page.screenshot({ path: path.join(screenshots, 'tema-' + preset + '.png'), fullPage: true });
    }
    await page.getByRole('button', { name: 'Guardar apariencia', exact: true }).click();
    await page.reload();
    assert.equal(await page.locator('html').getAttribute('data-theme'), 'soft-lavender', 'Paleta predefinida del visitante conservada al recargar');
    await page.locator('[name="preset"][value="midnight-blue"]').check();
    assert.equal(await page.evaluate(() => getComputedStyle(document.body).backgroundColor), 'rgb(11, 18, 32)');
    await page.screenshot({ path: path.join(screenshots, 'ajustes-oscuro.png'), fullPage: true });
    await page.locator('[data-color="acento"]').evaluate(input => {
      input.value = '#72c6ac';
      input.dispatchEvent(new Event('input', { bubbles: true }));
    });
    assert.equal(await page.locator('html').getAttribute('data-theme'), 'personalizado');
    assert.equal(await page.evaluate(() => getComputedStyle(document.documentElement).getPropertyValue('--primary').trim()), '#72c6ac');
    await page.getByRole('button', { name: 'Guardar apariencia', exact: true }).click();
    assert.match(await page.locator('#appearance-status').textContent(), /guardada en este navegador/);
    await page.reload();
    assert.equal(await page.locator('[data-color="acento"]').inputValue(), '#72c6ac');
    await page.setViewportSize({ width: 375, height: 900 });
    assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth), 'Ajustes sin desbordamiento móvil');
    await page.screenshot({ path: path.join(screenshots, 'ajustes-movil.png'), fullPage: true });
    await page.getByRole('button', { name: 'Restablecer tema original' }).click();
    await page.getByRole('button', { name: 'Guardar apariencia', exact: true }).click();
    await page.goto(base);
    assert.equal(await page.locator('html').getAttribute('data-theme'), 'midnight-blue');
    assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth), 'Catálogo sin desbordamiento móvil: ' + JSON.stringify(await page.evaluate(() => [...document.querySelectorAll('body *')].filter(el => el.getBoundingClientRect().right > innerWidth + 1).map(el => el.className).slice(0, 15))));
    assert.equal(await page.locator('.side-user').count() === 0 || await page.locator('.side-user').isHidden(), true, 'Móvil: sin tarjeta de usuario');
    assert.ok(await page.evaluate(() => getComputedStyle(document.querySelector('.sidebar')).flexDirection === 'row'), 'Móvil: menú como barra horizontal');
    await page.screenshot({ path: path.join(screenshots, 'catalogo-movil.png'), fullPage: true });
    await page.screenshot({ path: path.join(screenshots, 'portada-movil.png') });
    for (const route of ['login', 'registro', 'ajustes']) {
      await page.goto(base + '/index.php?page=' + route);
      for (const width of [375, 768, 1440]) {
        await page.setViewportSize({ width, height: 900 });
        assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), route + ': sin desbordamiento a ' + width);
        assert.equal(await page.locator('.content-area').evaluate(el => getComputedStyle(el).backgroundColor), backgrounds[0], 'Fondo consistente en ' + route);
      }
    }
    const noJS = await browser.newContext({ javaScriptEnabled: false, viewport: { width: 375, height: 900 } });
    const fallback = await noJS.newPage();
    await fallback.goto(base);
    assert.equal(await fallback.locator('body').evaluate(el => getComputedStyle(el).backgroundColor), 'rgb(11, 18, 32)', 'Midnight Blue también sin JS');
    assert.equal(await fallback.locator('.demo-card').count(), 0, 'Tampoco hay demos públicas sin JS');
    assert.equal(await fallback.locator('.reveal-pending').count(), 0, 'Sin JS no se oculta contenido');
    await noJS.close();
    assert.deepEqual(errors, [], 'Sin errores JavaScript');
    assert.deepEqual(await page.evaluate(() => window.policyViolations), [], 'Sin violaciones de CSP');
    console.log('Navegador: seis temas, movimiento persistente/reducido, fondos, móvil/tablet/escritorio y contenido sin JS correctos.');
    console.log('Capturas: ' + screenshots);
  } finally {
    await browser.close();
  }
})().catch(error => { console.error(error); process.exitCode = 1; });
