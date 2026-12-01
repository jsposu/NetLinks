/* Capturas para security/evidencias. Opcional: nunca es una dependencia de la web.
   Uso (lo llama tests/evidencias.py --capturas): node tests/evidencias.cjs BASE DIR CLAVE ID_SERVICIO
   Requiere Chromium del sistema y playwright-core (o playwright) accesible por NODE_PATH. */
let chromium;
try { ({ chromium } = require('playwright-core')); } catch { ({ chromium } = require('playwright')); }
const assert = require('node:assert/strict');
const path = require('node:path');

(async () => {
  const [base, dir, password, service] = process.argv.slice(2);
  const browser = await chromium.launch({ executablePath: process.env.CHROMIUM_PATH || '/usr/bin/chromium', headless: true });
  const shots = [];
  const shot = async (page, name, caption, full = false) => {
    await page.screenshot({ path: path.join(dir, name), type: 'jpeg', quality: 78, fullPage: full });
    shots.push([name, caption]);
  };
  const session = async (email) => {
    const context = await browser.newContext({ viewport: { width: 1366, height: 900 }, reducedMotion: 'reduce' });
    const page = await context.newPage();
    if (email) {
      await page.goto(base + '/index.php?page=login');
      await page.locator('[name="correo"]').fill(email);
      await page.locator('[name="password"]').fill(password);
      await page.getByRole('button', { name: /^Ingresar/ }).click();
      await page.waitForURL(/page=panel/);
    }
    return page;
  };
  try {
    const guest = await session();
    await guest.goto(base + '/index.php?page=catalogo#explorar');
    await shot(guest, '01-catalogo.jpg', 'Catálogo público (lectura del CRUD de servicios)');
    await guest.goto(base + "/index.php?page=catalogo&q=' OR 1=1 -- #explorar");
    assert.match(await guest.locator('.section-heading .muted').first().textContent(), /^0 resultados/);
    await shot(guest, '02-sqli-busqueda.jpg', "Inyección SQL en el buscador: «' OR 1=1 --» se trata como texto (0 resultados)");

    for (let i = 0; i < 4; i++) {
      await guest.goto(base + '/index.php?page=login');
      await guest.locator('[name="correo"]').fill('bloqueo@netlinks.pa');
      await guest.locator('[name="password"]').fill(i < 3 ? 'Adivinanza#2026!!' : password);
      await guest.getByRole('button', { name: /^Ingresar/ }).click();
    }
    assert.match(await guest.locator('[role="alert"]').textContent(), /Usuario bloqueado/);
    await shot(guest, '03-bloqueo-fuerza-bruta.jpg', 'Tres intentos fallidos: la cuenta se bloquea 15 minutos, incluso con la clave correcta');

    const customer = await session('cliente@netlinks.pa');
    await customer.goto(base + '/index.php?page=detalle&id=' + service);
    await shot(customer, '04-detalle-reserva.jpg', 'Cliente: detalle del servicio y formulario de reserva (módulo transaccional)');
    await customer.goto(base + '/index.php?page=solicitudes');
    assert.ok((await customer.content()).includes('&lt;script&gt;'));
    await shot(customer, '05-xss-escapado.jpg', 'XSS: la nota <script>alert("XSS")</script> se muestra como texto');
    const denied = await customer.goto(base + '/index.php?page=usuarios');
    assert.equal(denied.status(), 403);
    await shot(customer, '06-rol-denegado.jpg', 'Cliente intenta abrir Gestión de Usuarios: HTTP 403');
    await customer.goto(base + '/index.php?page=perfil');
    const form = customer.locator('form:has(input[name="action"][value="perfil"])');
    await form.locator('input[name="csrf"]').evaluate(input => input.remove());
    await form.locator('[name="nombre"]').fill('Sin token');
    await form.getByRole('button', { name: 'Guardar cambios' }).click();
    assert.match(await customer.locator('[role="alert"]').textContent(), /venció/);
    await shot(customer, '07-csrf-rechazado.jpg', 'Formulario enviado sin token CSRF: rechazado y sin cambios');

    const pro = await session('profesional@netlinks.pa');
    await pro.goto(base + '/index.php?page=servicios');
    await shot(pro, '08-crud-servicios.jpg', 'CRUD de Servicios: crear, editar, listar y desactivar');
    await pro.goto(base + '/index.php?page=solicitudes');
    await shot(pro, '09-flujo-solicitudes.jpg', 'Flujo: solicitud COMPLETADA con reseña del cliente');

    const admin = await session('admin@netlinks.pa');
    await admin.goto(base + '/index.php?page=categorias');
    await shot(admin, '10-crud-categorias.jpg', 'CRUD de Categorías: crear, editar, desactivar y reactivar');
    await admin.goto(base + '/index.php?page=usuarios');
    await shot(admin, '11-crud-usuarios.jpg', 'CRUD de Usuarios: aprobación, estado, bloqueo y baja lógica');
    await admin.goto(base + '/index.php?page=reportes');
    await admin.locator('table').scrollIntoViewIfNeeded();
    await shot(admin, '12-bitacora.jpg', 'Bitácora: inicios de sesión, intentos fallidos, bloqueos y cambios');
  } finally {
    await browser.close();
  }
  console.log(JSON.stringify(shots));
})().catch(error => { console.error(error); process.exit(1); });
