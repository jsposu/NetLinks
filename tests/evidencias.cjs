/* Capturas para security/evidencias. Opcional: nunca es una dependencia de la web.
   Uso (lo llama tests/evidencias.py --capturas): node tests/evidencias.cjs BASE DIR CLAVE ID_SERVICIO
   Usa Chromium del sistema mediante tests/cdp.cjs, sin paquetes externos. */
const assert = require('node:assert/strict');
const path = require('node:path');
const { launch } = require('./cdp.cjs');

(async () => {
  const [base, dir, password, service] = process.argv.slice(2);
  const browser = await launch();
  const shots = [];
  const shot = async (page, name, caption, fullPage = false) => {
    await page.screenshot(path.join(dir, name), { quality: 78, fullPage });
    shots.push([name, caption]);
  };
  try {
    const guest = await browser.newPage();
    await guest.goto(base + '/index.php?page=catalogo');
    await guest.evaluate("document.querySelector('#explorar').scrollIntoView()");
    await shot(guest, '01-catalogo.jpg', 'Catálogo público (lectura del CRUD de servicios)');
    await guest.goto(base + "/index.php?page=catalogo&q=" + encodeURIComponent("' OR 1=1 --"));
    await guest.evaluate("document.querySelector('#explorar').scrollIntoView()");
    assert.match(await guest.text('.section-heading .muted'), /^0 resultados/);
    await shot(guest, '02-sqli-busqueda.jpg', "Inyección SQL en el buscador: «' OR 1=1 --» se trata como texto (0 resultados)");

    for (let i = 0; i < 4; i++) {
      await guest.goto(base + '/index.php?page=login');
      await guest.fill('[name="correo"]', 'bloqueo@netlinks.pa');
      await guest.fill('[name="password"]', i < 3 ? 'Adivinanza#2026!!' : password);
      await guest.click('form:has([name="correo"]) button');
    }
    assert.match(await guest.text('[role="alert"]'), /Usuario bloqueado/);
    await shot(guest, '03-bloqueo-fuerza-bruta.jpg', 'Tres intentos fallidos: la cuenta se bloquea 15 minutos, incluso con la clave correcta');

    const customer = await browser.login(base, 'cliente@netlinks.pa', password);
    await customer.goto(base + '/index.php?page=detalle&id=' + service);
    await shot(customer, '04-detalle-reserva.jpg', 'Cliente: detalle del servicio y selección de horario (módulo transaccional)');
    await customer.goto(base + '/index.php?page=solicitudes');
    await customer.evaluate("document.querySelectorAll('.request-card details.info').forEach(d => d.open = true)");
    assert.ok((await customer.content()).includes('&lt;script&gt;'));
    await shot(customer, '05-xss-escapado.jpg', 'XSS: la nota <script>alert("XSS")</script> se muestra como texto');
    const denied = await customer.goto(base + '/index.php?page=usuarios');
    assert.equal(denied.status(), 403);
    await shot(customer, '06-rol-denegado.jpg', 'Cliente intenta abrir Gestión de Usuarios: HTTP 403');
    await customer.goto(base + '/index.php?page=perfil');
    await customer.evaluate(`(() => { const form = document.querySelector('input[name="action"][value="perfil"]').form; form.querySelector('[name="csrf"]').remove(); form.querySelector('[name="nombre"]').value = 'Sin token'; form.id = 'sin-token'; })()`);
    await customer.click('#sin-token button');
    assert.match(await customer.text('[role="alert"]'), /venció/);
    await shot(customer, '07-csrf-rechazado.jpg', 'Formulario enviado sin token CSRF: rechazado y sin cambios');

    const pro = await browser.login(base, 'profesional@netlinks.pa', password);
    await pro.goto(base + '/index.php?page=servicios');
    await shot(pro, '08-crud-servicios.jpg', 'CRUD de Servicios: crear, editar, listar, desactivar y reactivar');
    await pro.goto(base + '/index.php?page=solicitudes');
    await shot(pro, '09-flujo-solicitudes.jpg', 'Flujo: ticket atendido con reseña del cliente');

    const admin = await browser.login(base, 'admin@netlinks.pa', password);
    await admin.goto(base + '/index.php?page=categorias');
    await shot(admin, '10-crud-categorias.jpg', 'CRUD de Categorías: crear, editar, desactivar y reactivar');
    await admin.goto(base + '/index.php?page=usuarios');
    await shot(admin, '11-crud-usuarios.jpg', 'CRUD de Usuarios: aprobación, estado, bloqueo y baja lógica');
    await admin.goto(base + '/index.php?page=reportes');
    await admin.evaluate("document.querySelector('table').scrollIntoView()");
    await shot(admin, '12-bitacora.jpg', 'Bitácora: inicios de sesión, intentos fallidos, bloqueos y cambios');
  } finally {
    await browser.close();
  }
  console.log(JSON.stringify(shots));
})().catch(error => { console.error(error); process.exit(1); });
