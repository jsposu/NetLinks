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
      await page.goto(base + '/index.php?page=servicios');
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
    await page.goto(base);
    assert.equal(await page.locator('h1').evaluate(element => getComputedStyle(element).fontFamily), await page.locator('body').evaluate(element => getComputedStyle(element).fontFamily), 'Títulos y textos usan la misma tipografía de sistema');
    assert.match(await page.locator('body').evaluate(element => getComputedStyle(element).fontFamily), /apple-system/);
    assert.equal(await page.locator('.service-card').count(), 3);
    assert.ok((await page.locator('.service-icon .icon').first().boundingBox()).width >= 80);
    await page.screenshot({ path: path.join(screenshots, 'catalogo-escritorio.png'), fullPage: true });
    await page.getByRole('link', { name: 'Ajustes de apariencia', exact: true }).click();
    for (const preset of ['vino','bosque','oceano','vino-oscuro','bosque-oscuro','oceano-oscuro']) {
      await page.locator(`[name="preset"][value="${preset}"]`).check();
      assert.equal(await page.locator('html').getAttribute('data-theme'), preset);
    }
    await page.locator('[name="preset"][value="vino-oscuro"]').check();
    assert.equal(await page.evaluate(() => getComputedStyle(document.body).backgroundColor), 'rgb(27, 17, 24)');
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
    assert.equal(await page.locator('html').getAttribute('data-theme'), 'vino');
    assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth), 'Catálogo sin desbordamiento móvil');
    await page.getByRole('button', { name: 'Abrir menú' }).click();
    assert.equal(await page.getByRole('button', { name: 'Abrir menú' }).getAttribute('aria-expanded'), 'true');
    await page.screenshot({ path: path.join(screenshots, 'catalogo-movil.png'), fullPage: true });
    await page.getByRole('link', { name: 'Ver ejemplo de Henry', exact: true }).click();
    assert.match(await page.locator('h1').textContent(), /Diagnóstico/);
    assert.equal(await page.locator('[name="action"][value="reservar"]').count(), 0, 'Ejemplos no admiten reservas');
    assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth), 'Detalle sin desbordamiento móvil');
    assert.deepEqual(errors, [], 'Sin errores JavaScript');
    assert.deepEqual(await page.evaluate(() => window.policyViolations), [], 'Sin violaciones de CSP');
    console.log('Navegador: seis temas, colores en vivo, guardado, restablecimiento y móvil correctos.');
    console.log('Capturas: ' + screenshots);
  } finally {
    await browser.close();
  }
})().catch(error => { console.error(error); process.exitCode = 1; });
