#!/usr/bin/env python3
"""Genera security/evidencias/: flujo funcional y pruebas de seguridad reales.

Levanta MariaDB y PHP desechables (no toca la base de XAMPP), ejecuta cada caso
por HTTP, verifica el resultado en la base y escribe un informe Markdown con lo
observado. Con --capturas añade imágenes tomadas con Chromium (tests/cdp.cjs, sin dependencias).
"""
import argparse
from datetime import datetime
import json
import os
from pathlib import Path
import re
import shutil
import signal
import subprocess
import tempfile
import time
import urllib.error
import urllib.request

from integration import Browser, free_port, PASSWORD

ROOT = Path(__file__).resolve().parents[1]
OUT = ROOT / 'security' / 'evidencias'
DEMO = [('admin@netlinks.pa', 'Admin#NetLinks2026!'), ('profesional@netlinks.pa', 'Pro#NetLinks2026!'), ('cliente@netlinks.pa', 'Cliente#NetLinks2026!')]


def static_scan():
    """Revisión estática: SQL solo mediante query() preparada y salida escapada."""
    php = [p for d in ('app', 'views', 'public') for p in (ROOT / d).rglob('*.php')]
    calls = sum(len(re.findall(r'(?<![\w>])query\(', p.read_text())) for p in php) - 1  # menos la definición
    raw = [f'{p.relative_to(ROOT)}' for p in php if re.search(r'db\(\)->(query|exec)\(', p.read_text())]
    tainted = []
    for p in php:
        for n, line in enumerate(p.read_text().splitlines(), 1):
            if re.search(r'query\([^;]*\$_(GET|POST|REQUEST|COOKIE)', line):
                tainted.append(f'{p.relative_to(ROOT)}:{n}')
    unescaped = []
    for p in (ROOT / 'views').glob('*.php'):
        for n, line in enumerate(p.read_text().splitlines(), 1):
            for expr in re.findall(r'<\?= ([^?]+?) \?>', line):
                # Helpers revisados que escapan internamente con e(): info, badge, ui_icon, notification_items y las
                # funciones del layout ($bell, $themeSwitch, $searchBox) y de horarios ($slot).
                if not re.match(r'(e|csrf|icon|ui_icon|avatar_markup|banner_markup|money|info|badge|notification_items)\(|\$(content|bell|themeSwitch|searchBox|slot)\b', expr):
                    unescaped.append(f'{p.name}:{n} `{expr}`')
    forms = sum(p.read_text().count('method="post"') for p in (ROOT / 'views').glob('*.php'))
    tokens = sum(p.read_text().count('csrf()') for p in (ROOT / 'views').glob('*.php'))
    return dict(calls=calls, raw=raw, tainted=tainted, unescaped=unescaped, forms=forms, tokens=tokens,
                schema=[f'{p.relative_to(ROOT)}' for p in [ROOT / 'app/schema.php', ROOT / 'bin/install-local.php'] if '->query(' in p.read_text()])


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--php', default='/opt/lampp/bin/php' if Path('/opt/lampp/bin/php').exists() else shutil.which('php'))
    parser.add_argument('--capturas', action='store_true', help='requiere Chromium del sistema')
    args = parser.parse_args()
    server, initialize, client = shutil.which('mariadbd'), shutil.which('mariadb-install-db'), shutil.which('mariadb')
    if not all([server, initialize, client]): raise SystemExit('Requiere MariaDB de sistema, sin usar XAMPP.')
    rows, flow = [], []

    with tempfile.TemporaryDirectory(prefix='netlinks-evidencias-') as directory:
        work = Path(directory); port, http = free_port(), free_port()
        config = dict(DB_HOST='127.0.0.1', DB_PORT=str(port), DB_NAME='netlinks_evidencias', DB_USER='root', DB_PASSWORD='')
        env = {**os.environ, **config, 'PHP_CLI_SERVER_WORKERS': '4', 'NETLINKS_AVATAR_DIR': str(work / 'avatars'), 'NETLINKS_BANNER_DIR': str(work / 'banners')}
        subprocess.run([initialize, '--no-defaults', '--datadir=' + str(work / 'mysql'), '--auth-root-authentication-method=normal', '--skip-test-db'], check=True, stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)
        mysql = subprocess.Popen([server, '--no-defaults', '--datadir=' + str(work / 'mysql'), '--socket=' + str(work / 'mysql.sock'), '--port=' + str(port), '--bind-address=127.0.0.1', '--pid-file=' + str(work / 'mysql.pid'), '--log-error=' + str(work / 'mysql.log'), '--innodb-buffer-pool-size=32M'], stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)
        php = None; log = (work / 'php.log').open('w+')

        def sql(statement):
            return subprocess.check_output([client, '--no-defaults', '--skip-ssl', '-h', '127.0.0.1', '-P', str(port), '-u', 'root', '-N', '-B', config['DB_NAME'], '-e', statement], text=True).strip()

        def run(script, payload=None):
            subprocess.run([args.php, str(ROOT / 'bin' / script)], input=payload, check=True, capture_output=True, env=env, cwd=ROOT)

        def check(section, case, action, expected, observed, ok):
            assert ok, f'{case}: {observed}'
            rows.append((section, case, action, expected, observed))
            print(f'OK · [{section}] {case}', flush=True)

        def step(actor, action, observed):
            flow.append((actor, action, observed))
            print(f'Flujo · {actor}: {action}', flush=True)

        def flash(html):
            found = re.search(r'role="alert" class="notice [^"]*">([^<]+)<', html)
            return found.group(1) if found else '(sin mensaje)'

        try:
            for _ in range(100):
                if subprocess.run([client, '--no-defaults', '--skip-ssl', '-h', '127.0.0.1', '-P', str(port), '-u', 'root', '-e', 'SELECT 1'], capture_output=True).returncode == 0: break
                time.sleep(.1)
            run('install-local.php', json.dumps(config).encode()); run('create-demo.php')
            php = subprocess.Popen([args.php, '-S', f'127.0.0.1:{http}', '-t', str(ROOT / 'public')], cwd=ROOT, env=env, stdout=log, stderr=log, start_new_session=True)
            base = f'http://127.0.0.1:{http}'; guest = Browser(base)
            for _ in range(100):
                try: guest.request(); break
                except urllib.error.URLError: time.sleep(.1)

            # ───────────── Flujo funcional parcial ─────────────
            admin, pro, customer = Browser(base), Browser(base), Browser(base)
            for b, (email, temporary) in zip([admin, pro, customer], DEMO):
                b.login(email, temporary)
                b.post('perfil', 'password', actual=temporary, password=PASSWORD)
            step('ADMIN / PROFESIONAL / CLIENTE', 'Ingreso con clave temporal y cambio obligatorio', 'Las tres cuentas acceden a su panel solo tras elegir una clave propia.')
            admin.post('categorias', 'categoria', id='0', nombre='Diseño gráfico', descripcion='Logos e identidad visual', estado='ACTIVO')
            cat = sql("SELECT id_categoria FROM categorias WHERE nombre='Diseño gráfico'")
            admin.post('categorias', 'categoria', id=cat, nombre='Diseño gráfico y web', descripcion='Logos, identidad y sitios', estado='ACTIVO')
            step('ADMIN', 'CRUD Categorías: crea y edita «Diseño gráfico y web»', f'categorias #{cat} = {sql("SELECT nombre FROM categorias WHERE id_categoria="+cat)!r}')
            nuevo = Browser(base)
            nuevo.post('registro', 'registro', nombre='Laura', apellido='Pérez', correo='laura@netlinks.pa', password=PASSWORD, rol='PROFESIONAL')
            laura = sql("SELECT id_usuario_profesional FROM usuario_profesional WHERE correo='laura@netlinks.pa'")
            step('Visitante', 'Se registra como profesional', f'aprobacion = {sql("SELECT aprobacion FROM usuario_profesional WHERE id_usuario_profesional="+laura)}')
            admin.post('usuarios', 'aprobacion_profesional', id=laura, aprobacion='APROBADA')
            step('ADMIN', 'CRUD Usuarios: aprueba a Laura', f'aprobacion = {sql("SELECT aprobacion FROM usuario_profesional WHERE id_usuario_profesional="+laura)}')
            pro.post('servicios', 'servicio', id='0', titulo='Soporte técnico a domicilio', descripcion='Diagnóstico y mantenimiento de computadoras.', precio='30.00', categoria_id='1', estado='ACTIVO', icono='computer')
            svc = sql('SELECT MAX(id_servicio) FROM servicios')
            pro.post('servicios', 'servicio', id=svc, titulo='Soporte técnico a domicilio', descripcion='Diagnóstico, limpieza y mantenimiento de computadoras.', precio='35.00', categoria_id='1', estado='ACTIVO', icono='computer')
            step('PROFESIONAL', 'CRUD Servicios: publica y edita su servicio', f'servicios #{svc}: precio {sql("SELECT precio FROM servicios WHERE id_servicio="+svc)}, visible en catálogo: {"Soporte técnico a domicilio" in guest.request()[1]}')
            pro.post('horarios', 'horario', extra='&id=' + svc, servicio_id=svc, fecha='2099-03-10', hora_inicio='09:00', hora_fin='10:00', cupos='2')
            slot = sql('SELECT MAX(id_disponibilidad) FROM disponibilidad')
            step('PROFESIONAL', 'Crea un horario con 2 cupos', f'disponibilidad #{slot}: {sql("SELECT cupos_disponibles FROM disponibilidad WHERE id_disponibilidad="+slot)} cupos libres')
            customer.post('detalle', 'reservar', extra='&id=' + svc, disponibilidad_id=slot, notas='<script>alert("XSS")</script> Necesito revisar mi laptop')
            req = sql('SELECT MAX(id_solicitud) FROM solicitudes')
            step('CLIENTE', 'Módulo transaccional: reserva el horario', f'solicitud #{req} {sql("SELECT estado FROM solicitudes WHERE id_solicitud="+req)}; cupos libres 2 → {sql("SELECT cupos_disponibles FROM disponibilidad WHERE id_disponibilidad="+slot)}')
            pro.post('solicitudes', 'estado_solicitud', id=req, estado='ACEPTADA')
            pro.post('solicitudes', 'estado_solicitud', id=req, estado='COMPLETADA')
            step('PROFESIONAL', 'Acepta y completa la atención', f'solicitud #{req}: {sql("SELECT estado FROM solicitudes WHERE id_solicitud="+req)}')
            customer.post('solicitudes', 'resena', solicitud_id=req, calificacion='5', comentario='Muy puntual y profesional.')
            step('CLIENTE', 'Deja una reseña de 5 estrellas', f'resenas: {sql("SELECT COUNT(*) FROM resenas")}; detalle muestra la reseña: {"Muy puntual" in guest.request("detalle", extra="&id="+svc)[1]}')
            step('ADMIN', 'Consulta reportes y bitácora', f'{sql("SELECT COUNT(*) FROM bitacora")} acciones registradas; últimas: ' + ', '.join(sql('SELECT accion FROM bitacora ORDER BY id_bitacora DESC LIMIT 4').split()))

            # ───────────── PDO preparado ─────────────
            scan = static_scan()
            check('PDO', 'Revisión estática del código', 'Buscar SQL sin preparar y variables de petición dentro de SQL',
                  'Todas las consultas de la web usan query() → prepare() + bindValue()',
                  f"{scan['calls']} llamadas a query(); db()->query/exec en la web: {len(scan['raw'])}; $_GET/$_POST dentro de SQL: {len(scan['tainted'])}", not scan['raw'] and not scan['tainted'])
            total = sql("SELECT COUNT(*) FROM servicios WHERE estado='ACTIVO'")
            status, html = guest.request('catalogo', extra="&q=%27%20OR%201%3D1%20--%20")
            check('PDO', 'Inyección SQL en el buscador', "GET ?q=' OR 1=1 -- ", 'Se busca como texto literal: 0 resultados, sin error SQL',
                  f'HTTP {status}; «{re.search(r"\d+ resultados?", html).group(0)}» (hay {total} servicios activos); sin mensajes SQL', status == 200 and '0 resultados' in html and 'SQLSTATE' not in html)
            attacker = Browser(base)
            _, html = attacker.post('login', 'login', correo="' OR '1'='1", password="' OR '1'='1")
            check('PDO', 'Inyección SQL en el login', "correo = ' OR '1'='1", 'Login rechazado, sin sesión', f'«{flash(html)}»', 'Hola,' not in attacker.request('panel')[1])
            _, html = customer.post('solicitudes', 'estado_solicitud', id=f'{req} OR 1=1', estado='CANCELADA')
            check('PDO', 'ID manipulado en un POST', f'id = "{req} OR 1=1"', 'Validación FILTER_VALIDATE_INT lo rechaza', f'«{flash(html)}»; estado sigue {sql("SELECT estado FROM solicitudes WHERE id_solicitud="+req)}', sql(f'SELECT estado FROM solicitudes WHERE id_solicitud={req}') == 'COMPLETADA')

            # ───────────── password_hash ─────────────
            stored = sql("SELECT password_hash FROM usuario_cliente WHERE correo='cliente@netlinks.pa'")
            check('Contraseñas', 'Almacenamiento con password_hash()', 'SELECT password_hash FROM usuario_cliente', 'Hash bcrypt; nunca el texto plano',
                  f'`{stored[:29]}…` ({len(stored)} caracteres); texto plano en la base: {PASSWORD in sql("SELECT GROUP_CONCAT(password_hash) FROM vista_usuarios")}', stored.startswith('$2y$') and PASSWORD not in stored)
            weak = Browser(base)
            _, html = weak.post('registro', 'registro', nombre='Débil', apellido='Clave', correo='debil@netlinks.pa', password='12345678', rol='CLIENTE')
            check('Contraseñas', 'Política de contraseña en servidor', 'Registro con «12345678»', 'Rechazo: mín. 14, mayúscula, minúscula, número y símbolo',
                  f'«{flash(html)[:90]}…»; cuenta creada: {sql("SELECT COUNT(*) FROM vista_usuarios WHERE correo=" + chr(39) + "debil@netlinks.pa" + chr(39))}', sql("SELECT COUNT(*) FROM vista_usuarios WHERE correo='debil@netlinks.pa'") == '0')
            _, html = customer.post('perfil', 'password', actual='NoEsMiClave#2026!!', password='OtraClave#Segura2026')
            check('Contraseñas', 'password_verify() al cambiar la clave', 'Contraseña actual incorrecta', 'Rechazo sin modificar el hash',
                  f'«{flash(html)}»; hash sin cambios: {stored == sql("SELECT password_hash FROM usuario_cliente WHERE correo=" + chr(39) + "cliente@netlinks.pa" + chr(39))}', stored == sql("SELECT password_hash FROM usuario_cliente WHERE correo='cliente@netlinks.pa'"))
            victim = Browser(base)
            victim.post('registro', 'registro', nombre='Víctima', apellido='Fuerza Bruta', correo='victima@netlinks.pa', password=PASSWORD, rol='CLIENTE')
            for _ in range(3): Browser(base).post('login', 'login', correo='victima@netlinks.pa', password='Adivinanza#2026!!')
            _, html = Browser(base).post('login', 'login', correo='victima@netlinks.pa', password=PASSWORD)
            check('Contraseñas', 'Bloqueo por fuerza bruta', '3 contraseñas erróneas desde sesiones distintas y luego la correcta', 'Cuenta bloqueada 15 minutos; ni la clave correcta entra',
                  f'intentos_fallidos = {sql("SELECT intentos_fallidos FROM usuario_cliente WHERE correo=" + chr(39) + "victima@netlinks.pa" + chr(39))}; «{flash(html)[:70]}…»', 'Usuario bloqueado' in html)

            # ───────────── htmlspecialchars ─────────────
            _, html = pro.request('solicitudes')
            check('XSS', 'Script en las notas de una reserva', 'notas = <script>alert("XSS")</script>', 'Se muestra como texto con e() = htmlspecialchars()',
                  'HTML recibido: `' + re.search(r'&lt;script&gt;[^<]{0,40}', html).group(0) + '`', '&lt;script&gt;alert(&quot;XSS&quot;)' in html and '<script>alert' not in html)
            pro.post('servicios', 'servicio', id='0', titulo='<img src=x onerror=alert(1)>', descripcion='"><svg onload=alert(2)>', precio='10.00', categoria_id='1', estado='ACTIVO', icono='computer')
            _, html = guest.request()
            check('XSS', 'HTML en título y descripción de un servicio', 'titulo = <img src=x onerror=alert(1)>', 'Escapado en el catálogo público',
                  '`' + re.search(r'&lt;img src=x onerror=alert\(1\)&gt;', html).group(0) + '`', '<img src=x' not in html and '<svg onload' not in html)
            check('XSS', 'Salidas dinámicas en vistas', 'Revisión estática de cada <?= … ?> en views/', 'Todo valor dinámico pasa por e(); solo helpers que ya escapan',
                  f"Expresiones sin e(): {len(scan['unescaped'])}", not scan['unescaped'])

            # ───────────── CSRF ─────────────
            before = sql("SELECT nombre FROM usuario_cliente WHERE correo='cliente@netlinks.pa'")
            _, html = customer.request('perfil', {'action': 'perfil', 'nombre': 'Hackeado', 'apellido': 'X'})
            check('CSRF', 'POST sin token', 'action=perfil sin campo csrf', 'Rechazo y ningún cambio', f'«{flash(html)}»; nombre sigue «{before}»',
                  sql("SELECT nombre FROM usuario_cliente WHERE correo='cliente@netlinks.pa'") == before)
            _, html = customer.request('perfil', {'csrf': '0' * 64, 'action': 'perfil', 'nombre': 'Hackeado', 'apellido': 'X'})
            check('CSRF', 'POST con token falso', 'csrf = 000…000 (64 caracteres)', 'hash_equals() lo rechaza', f'«{flash(html)}»',
                  sql("SELECT nombre FROM usuario_cliente WHERE correo='cliente@netlinks.pa'") == before)
            _, page_admin = admin.request('panel'); _, page_customer = customer.request('panel')
            token_a = re.search(r'name="csrf" value="([^"]+)"', page_admin).group(1)
            _, html = customer.request('perfil', {'csrf': token_a, 'action': 'perfil', 'nombre': 'Hackeado', 'apellido': 'X'})
            check('CSRF', 'Token de otra sesión', 'Cliente envía el token del ADMIN', 'Rechazo: el token está ligado a la sesión', f'«{flash(html)}»',
                  sql("SELECT nombre FROM usuario_cliente WHERE correo='cliente@netlinks.pa'") == before)
            check('CSRF', 'Cobertura en formularios', 'Contar <form method="post"> y csrf() en views/', 'Cada formulario POST incluye el token',
                  f"{scan['forms']} formularios POST · {scan['tokens']} tokens csrf()", scan['tokens'] >= scan['forms'])

            # ───────────── Control de rol avanzado ─────────────
            status, _ = customer.request('usuarios')
            check('Roles', 'Cliente abre Gestión de Usuarios', 'GET ?page=usuarios como CLIENTE', 'HTTP 403', f'HTTP {status}', status == 403)
            status, _ = pro.request('reportes')
            check('Roles', 'Profesional abre Reportes', 'GET ?page=reportes como PROFESIONAL', 'HTTP 403', f'HTTP {status}', status == 403)
            _, html = customer.post('panel', 'categoria', id='0', nombre='Categoría pirata', descripcion='', estado='ACTIVO')
            check('Roles', 'Cliente fuerza una acción de ADMIN', 'POST action=categoria como CLIENTE', 'Denegado en el servidor', f'«{flash(html)}»',
                  sql("SELECT COUNT(*) FROM categorias WHERE nombre='Categoría pirata'") == '0')
            nuevo.login('laura@netlinks.pa')
            status, _ = nuevo.request('servicios', extra='&id=' + svc)
            _, html = nuevo.post('servicios', 'desactivar_servicio', id=svc)
            check('Roles', 'Propiedad de recursos (IDOR)', f'Laura edita/desactiva el servicio #{svc} de Andrés', 'HTTP 403 y servicio intacto',
                  f'GET HTTP {status}; POST «{flash(html)}»; estado {sql("SELECT estado FROM servicios WHERE id_servicio="+svc)}', status == 403 and sql(f'SELECT estado FROM servicios WHERE id_servicio={svc}') == 'ACTIVO')
            _, html = customer.post('solicitudes', 'estado_solicitud', id=req, estado='ACEPTADA')
            check('Roles', 'Transición no permitida al cliente', 'Cliente intenta ACEPTAR una solicitud', 'Solo el profesional dueño acepta/completa', f'«{flash(html)}»', 'No puedes' in html)
            pend = Browser(base)
            pend.post('registro', 'registro', nombre='Pedro', apellido='Pendiente', correo='pedro@netlinks.pa', password=PASSWORD, rol='PROFESIONAL', aprobacion='APROBADA')
            _, html = pend.post('login', 'login', correo='pedro@netlinks.pa', password=PASSWORD)
            check('Roles', 'Autoaprobación de profesional', 'Registro con campo extra aprobacion=APROBADA', 'Queda PENDIENTE y no puede entrar',
                  f'aprobacion = {sql("SELECT aprobacion FROM usuario_profesional WHERE correo=" + chr(39) + "pedro@netlinks.pa" + chr(39))}; «{flash(html)[:60]}…»', 'pendiente de aprobación' in html)
            temp = Browser(base)
            sql("UPDATE usuario_cliente SET password_temporal=1 WHERE correo='victima@netlinks.pa'"); sql("UPDATE usuario_cliente SET intentos_fallidos=0, bloqueado_hasta=NULL WHERE correo='victima@netlinks.pa'")
            temp.login('victima@netlinks.pa')
            status, html = temp.request('solicitudes')
            check('Roles', 'Contraseña temporal restringe el acceso', 'Cuenta con password_temporal=1 abre ?page=solicitudes', 'Redirige a Perfil hasta cambiar la clave',
                  'Muestra «' + ('Cambia tu contraseña temporal' if 'Cambia tu contraseña temporal' in html else 'otra página') + '»', 'Cambia tu contraseña temporal' in html)
            vid = sql("SELECT id_usuario_cliente FROM usuario_cliente WHERE correo='victima@netlinks.pa'")
            sql("UPDATE usuario_cliente SET password_temporal=0 WHERE correo='victima@netlinks.pa'")
            temp.request('panel')
            admin.post('usuarios', 'estado_usuario', id=vid, tipo_usuario='CLIENTE', estado='INACTIVO')
            _, html = temp.request('panel')
            check('Roles', 'Revalidación en cada petición', 'ADMIN desactiva una cuenta con sesión abierta', 'La siguiente petición ya no está autenticada',
                  'La sesión abierta recibe «' + ('Inicia sesión para continuar.' if 'Inicia sesión para continuar' in html else flash(html)) + '»', 'Inicia sesión para continuar' in html)
            _, html = admin.post('usuarios', 'estado_usuario', id='1', tipo_usuario='ADMIN', estado='INACTIVO')
            check('Roles', 'ADMIN no puede desactivarse', 'ADMIN se desactiva a sí mismo', 'Rechazo para no perder la administración', f'«{flash(html)}»', 'propia cuenta' in html)

            # ───────────── Sesión y cabeceras ─────────────
            response = urllib.request.urlopen(base + '/index.php?page=login')
            headers = response.headers
            cookie = headers.get('Set-Cookie', '')
            check('Sesión', 'Cookie de sesión', 'Set-Cookie de netlinks_session', 'HttpOnly y SameSite=Lax', f'`{re.sub(r"=[0-9a-z]{20,}", "=…", cookie)}`', 'HttpOnly' in cookie and 'SameSite=Lax' in cookie)
            check('Sesión', 'Cabeceras de seguridad', 'Respuesta de cualquier página', 'CSP, X-Frame-Options DENY, nosniff, no-store',
                  f"CSP `{headers['Content-Security-Policy'][:48]}…`; X-Frame-Options {headers['X-Frame-Options']}; {headers['X-Content-Type-Options']}; {headers['Cache-Control']}",
                  headers['X-Frame-Options'] == 'DENY' and "script-src 'self'" in headers['Content-Security-Policy'])
            audits = sql("SELECT GROUP_CONCAT(DISTINCT accion ORDER BY accion) FROM bitacora")
            check('Sesión', 'Bitácora de auditoría', 'SELECT DISTINCT accion FROM bitacora', 'Inicios, fallos, bloqueos y cambios quedan registrados', f'`{audits}`', 'LOGIN_FALLIDO' in audits and 'BLOQUEO_LOGIN' in audits)

            # ───────────── Capturas ─────────────
            captures = []
            if args.capturas:
                admin.post('usuarios', 'estado_usuario', id=vid, tipo_usuario='CLIENTE', estado='ACTIVO')
                Browser(base).post('registro', 'registro', nombre='Cuenta', apellido='Bloqueo', correo='bloqueo@netlinks.pa', password=PASSWORD, rol='CLIENTE')
                images = OUT / 'img'; shutil.rmtree(images, ignore_errors=True); images.mkdir(parents=True)
                # Node 20 necesita la bandera para el WebSocket integrado; Node 22+ lo trae activo.
                node = ['node'] + (['--experimental-websocket'] if int(subprocess.check_output(['node', '-p', 'process.versions.node.split(".")[0]'], text=True)) < 22 else [])
                result = subprocess.run(node + [str(ROOT / 'tests/evidencias.cjs'), base, str(images), PASSWORD, svc], env={**env, 'CHROMIUM_PATH': shutil.which('chromium') or '/usr/bin/chromium'}, capture_output=True, text=True)
                if result.returncode: raise RuntimeError(result.stdout + result.stderr)
                captures = json.loads(result.stdout.strip().splitlines()[-1])
        except Exception:
            log.flush(); print('\nPHP:\n' + (work / 'php.log').read_text()[-4000:]); raise
        finally:
            if php: os.killpg(php.pid, signal.SIGTERM); php.wait(timeout=10)
            mysql.terminate(); mysql.wait(timeout=20); log.close()

    write_report(rows, flow, scan, captures, args.capturas)


def cell(text):
    return str(text).replace('|', '\\|').replace('\n', ' ')


def write_report(rows, flow, scan, captures, with_images):
    OUT.mkdir(parents=True, exist_ok=True)
    names = {'PDO': '1. Consultas PDO preparadas', 'Contraseñas': '2. password_hash() y validación', 'XSS': '3. htmlspecialchars() en vistas',
             'CSRF': '4. Token CSRF', 'Roles': '5. Control de rol avanzado', 'Sesión': '6. Sesión, cabeceras y auditoría'}
    out = ['# Evidencias iniciales de seguridad y flujo funcional', '',
           f'Generado el {datetime.now():%d/%m/%Y %H:%M} con `python3 tests/evidencias.py{" --capturas" if with_images else ""}`. '
           'Cada fila se ejecutó por HTTP contra una instalación desechable (MariaDB + PHP aislados, sin tocar XAMPP) y se verificó en la base de datos. '
           'Si un resultado no coincide con lo esperado, el script se detiene y no escribe este informe.', '',
           f'**Resultado: {len(rows)} pruebas de seguridad correctas · {len(flow)} pasos del flujo funcional completados.**', '',
           '## Flujo funcional parcial', '', '| # | Actor | Acción | Resultado observado |', '| --- | --- | --- | --- |']
    out += [f'| {i} | {cell(a)} | {cell(b)} | {cell(c)} |' for i, (a, b, c) in enumerate(flow, 1)]
    for key, title in names.items():
        out += ['', f'## {title}', '', '| Caso | Ataque / acción | Esperado | Obtenido |', '| --- | --- | --- | --- |']
        out += [f'| {cell(r[1])} | {cell(r[2])} | {cell(r[3])} | {cell(r[4])} ✅ |' for r in rows if r[0] == key]
    out += ['', '### Notas de la revisión estática', '',
            f"- Los únicos `->query()` directos están en el instalador ({', '.join(scan['schema'])}), sin datos del usuario.",
            '- En la web, los nombres de tabla/columna interpolados provienen de listas fijas (`ACCOUNT_TABLES`, `ACCOUNT_FIELDS`); todos los valores, incluidos `LIMIT`/`OFFSET`, van ligados con su tipo PDO.',
            '- `$content` en `layout.php` es HTML ya generado (y escapado) por la vista; no contiene datos sin procesar.']
    if captures:
        out += ['', '## Capturas', '']
        for name, caption in captures:
            out += [f'**{caption}**', '', f'![{caption}](img/{name})', '']
    (OUT / 'README.md').write_text('\n'.join(out) + '\n', encoding='utf-8')
    print(f'\nInforme: {(OUT / "README.md").relative_to(ROOT)}')


if __name__ == '__main__':
    main()
