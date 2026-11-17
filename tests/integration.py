#!/usr/bin/env python3
"""Prueba HTTP real con MariaDB desechable. No conecta a MySQL de XAMPP."""
import argparse
from concurrent.futures import ThreadPoolExecutor
import http.cookiejar
import json
import os
from pathlib import Path
import re
import shutil
import signal
import socket
import subprocess
import tempfile
import time
import urllib.error
import urllib.parse
import urllib.request

ROOT = Path(__file__).resolve().parents[1]


def free_port():
    with socket.socket() as sock:
        sock.bind(('127.0.0.1', 0))
        return sock.getsockname()[1]


class Browser:
    def __init__(self, base):
        self.base = base
        self.client = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))

    def request(self, page='catalogo', data=None, extra=''):
        target = self.base + '/index.php?page=' + page + extra
        payload = urllib.parse.urlencode(data).encode() if data is not None else None
        try:
            response = self.client.open(target, payload, timeout=20)
        except urllib.error.HTTPError as error:
            response = error
        return response.status, response.read().decode()

    def post(self, page, action, extra='', **fields):
        _, html = self.request(page, extra=extra)
        match = re.search(r'name="csrf" value="([^"]+)"', html)
        if not match:
            raise AssertionError('No se encontró CSRF en ' + page)
        return self.request(page, {'csrf': match.group(1), 'action': action, **fields}, extra)

    def login(self, email, password='Prueba#NetLinks2026!'):
        status, html = self.post('login', 'login', correo=email, password=password)
        assert status == 200 and ('¡Qué gusto verte de nuevo!' in html or 'Debes cambiar tu contraseña temporal antes de continuar.' in html), 'Login: ' + email
        return html


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--php', default='/opt/lampp/bin/php' if Path('/opt/lampp/bin/php').exists() else shutil.which('php'))
    args = parser.parse_args()
    server = shutil.which('mariadbd') or shutil.which('mysqld')
    initialize = shutil.which('mariadb-install-db')
    client = shutil.which('mariadb') or shutil.which('mysql')
    if not all([args.php, server, initialize, client]):
        raise SystemExit('Se requiere PHP, mariadbd, mariadb-install-db y el cliente MariaDB del sistema.')
    temp_parent = '/tmp/opencode' if Path('/tmp/opencode').is_dir() else None
    with tempfile.TemporaryDirectory(prefix='netlinks-test-', dir=temp_parent) as directory:
        work = Path(directory)
        mysql_port, http_port = free_port(), free_port()
        config = dict(DB_HOST='127.0.0.1', DB_PORT=str(mysql_port), DB_NAME='netlinks_test', DB_USER='root', DB_PASSWORD='')
        env = {**os.environ, **config, 'PHP_CLI_SERVER_WORKERS':'4'}
        subprocess.run([initialize, '--no-defaults', '--datadir=' + str(work / 'mysql'), '--auth-root-authentication-method=normal', '--skip-test-db'], check=True, stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)
        mysql = subprocess.Popen([server, '--no-defaults', '--datadir=' + str(work / 'mysql'), '--socket=' + str(work / 'mysql.sock'), '--port=' + str(mysql_port), '--bind-address=127.0.0.1', '--pid-file=' + str(work / 'mysql.pid'), '--log-error=' + str(work / 'mysql.log'), '--innodb-buffer-pool-size=32M'], stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)
        php = None
        php_log = (work / 'php.log').open('w+')
        checks = 0

        def ensure(condition, message):
            nonlocal checks
            assert condition, message
            checks += 1
            print('OK · ' + message, flush=True)

        def sql(statement):
            return subprocess.check_output([client, '--no-defaults', '--skip-ssl', '-h', '127.0.0.1', '-P', str(mysql_port), '-u', 'root', '-N', '-B', config['DB_NAME'], '-e', statement], text=True).strip()

        def run_php(script, payload=None):
            result = subprocess.run([args.php, str(ROOT / 'bin' / script)], input=payload, capture_output=True, env=env, cwd=ROOT)
            if result.returncode:
                raise RuntimeError(result.stdout.decode() + result.stderr.decode())
            return result.stdout.decode()

        try:
            for _ in range(100):
                ready = subprocess.run([client, '--no-defaults', '-h', '127.0.0.1', '-P', str(mysql_port), '-u', 'root', '-e', 'SELECT 1'], capture_output=True)
                if ready.returncode == 0:
                    break
                if mysql.poll() is not None:
                    raise RuntimeError((work / 'mysql.log').read_text())
                time.sleep(.1)
            else:
                raise RuntimeError('MariaDB de pruebas no inició.')
            payload = json.dumps(config).encode()
            ensure(json.loads(run_php('install-local.php', payload))['state'] == 'new', 'Crear esquema')
            run_php('create-demo.php')
            run_php('check-install.php')
            ensure(sql('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE()') == '8', 'Ocho tablas')
            php = subprocess.Popen([args.php, '-S', f'127.0.0.1:{http_port}', '-t', str(ROOT / 'public')], cwd=ROOT, env=env, stdout=php_log, stderr=php_log, start_new_session=True)
            base = f'http://127.0.0.1:{http_port}'
            guest = Browser(base)
            for _ in range(100):
                try:
                    status, html = guest.request()
                    break
                except urllib.error.URLError:
                    time.sleep(.1)
            else:
                raise RuntimeError('PHP de pruebas no inició.')
            ensure(status == 200 and 'Una identidad que hable por ti' in html, 'Catálogo público con demo')
            ensure('No encontramos servicios' in guest.request(extra='&q=xyznoexiste')[1], 'Búsqueda vacía')
            ensure(guest.request('usuarios')[0] == 200 and 'Inicia sesión' in guest.request('usuarios')[1], 'Invitado redirigido a login')
            ensure(guest.request(data={'action':'registro','nombre':'Ataque'})[0] == 200 and sql('SELECT COUNT(*) FROM usuarios') == '3', 'CSRF ausente no cambia datos')
            customer, professional, admin = Browser(base), Browser(base), Browser(base)
            demo_accounts = [(customer, 'cliente@netlinks.pa', 'Cliente#NetLinks2026!'), (professional, 'profesional@netlinks.pa', 'Pro#NetLinks2026!'), (admin, 'admin@netlinks.pa', 'Admin#NetLinks2026!')]
            ensure(sql('SELECT SUM(password_temporal) FROM usuarios') == '3', 'Tres cuentas demo con contraseña temporal')
            for browser, email, temporary in demo_accounts:
                html = browser.login(email, temporary)
                ensure('Contraseña temporal actual' in html and 'Contraseña temporal actual' in browser.request('panel')[1], 'Cambio obligatorio para ' + email)
                browser.post('perfil','perfil',nombre='No permitido',apellido='Temporal')
                ensure(sql("SELECT COUNT(*) FROM usuarios WHERE nombre='No permitido'") == '0', 'POST directo bloqueado antes de cambiar clave: ' + email)
                browser.post('perfil','password',actual=temporary,password=temporary)
                ensure('Elige una contraseña diferente de la temporal.' in browser.post('perfil','password',actual=temporary,password=temporary)[1], 'No se puede reutilizar la temporal: ' + email)
                browser.post('perfil','password',actual=temporary,password='Prueba#NetLinks2026!')
                ensure(sql("SELECT password_temporal FROM usuarios WHERE correo='"+email+"'") == '0' and browser.request('panel')[0] == 200 and 'Hola,' in browser.request('panel')[1], 'Cambio de clave habilita módulos: ' + email)
                old_login = Browser(base)
                ensure('Correo o contraseña incorrectos.' in old_login.post('login','login',correo=email,password=temporary)[1], 'Temporal anterior deja de funcionar: ' + email)
            # Validación del servidor en todos los puntos de entrada de contraseñas nuevas.
            invalid_passwords = ['Abcdefghijk1!', 'abcdefghijkl1!', 'ABCDEFGHIJKL1!', 'Abcdefghijklm!', 'Abcdefghijklm1', 'Abcdefghijkl1 ']
            for invalid in invalid_passwords:
                response = guest.post('registro','registro',nombre='Política',apellido='Inválida',correo='politica@netlinks.pa',password=invalid,rol='CLIENTE')[1]
                ensure('al menos 14 caracteres' in response, 'Registro rechaza clave inválida: ' + repr(invalid))
            admin.post('usuarios','usuario',id='0',nombre='Inválido',apellido='Password',correo='invalido@netlinks.pa',rol='CLIENTE',estado='ACTIVO',password='SoloMinusculas123')
            ensure(sql("SELECT COUNT(*) FROM usuarios WHERE correo='invalido@netlinks.pa'") == '0', 'ADMIN no puede crear usuario con clave débil')
            customer.post('perfil','password',actual='Prueba#NetLinks2026!',password='SoloMinusculas123')
            ensure('al menos 14 caracteres' in customer.post('perfil','password',actual='Prueba#NetLinks2026!',password='SoloMinusculas123')[1], 'Perfil rechaza clave débil')
            ensure(customer.request('usuarios')[0] == 403, 'Cliente sin acceso a usuarios')
            before = sql('SELECT COUNT(*) FROM categorias')
            customer.post('perfil','categoria', nombre='No autorizado', estado='ACTIVO', descripcion='')
            ensure(sql('SELECT COUNT(*) FROM categorias') == before, 'POST con rol incorrecto bloqueado')
            ensure('No encontramos servicios' in guest.request(extra='&q=' + urllib.parse.quote("' OR 1=1 --"))[1], 'SQLi en búsqueda no modifica consulta')
            slot = sql('SELECT id FROM disponibilidad ORDER BY id LIMIT 1')
            service = sql('SELECT servicio_id FROM disponibilidad ORDER BY id LIMIT 1')
            customer.post('detalle','reservar',extra='&id='+service, disponibilidad_id=slot, notas='<script>alert(1)</script>')
            request_id = sql('SELECT MAX(id) FROM solicitudes')
            ensure(sql('SELECT cupos_disponibles FROM disponibilidad WHERE id='+slot) == '2', 'Reserva descuenta un cupo')
            ensure('&lt;script&gt;alert(1)&lt;/script&gt;' in customer.request('solicitudes')[1], 'XSS en notas se muestra escapado')
            customer.post('detalle','reservar',extra='&id='+service, disponibilidad_id=slot, notas='Duplicada')
            ensure(sql('SELECT COUNT(*) FROM solicitudes') == '1' and sql('SELECT cupos_disponibles FROM disponibilidad WHERE id='+slot) == '2', 'Reserva duplicada no descuenta cupo')
            customer.post('solicitudes','estado_solicitud',id=request_id,estado='ACEPTADA')
            ensure(sql('SELECT estado FROM solicitudes WHERE id='+request_id) == 'PENDIENTE', 'Cliente no puede aceptar')
            customer.post('solicitudes','resena',solicitud_id=request_id,calificacion='5',comentario='No completada')
            ensure(sql('SELECT COUNT(*) FROM resenas') == '0', 'Reseña prematura bloqueada')
            professional.post('solicitudes','estado_solicitud',id=request_id,estado='ACEPTADA')
            ensure(sql('SELECT estado FROM solicitudes WHERE id='+request_id) == 'ACEPTADA', 'Profesional acepta')
            professional.post('solicitudes','estado_solicitud',id=request_id,estado='COMPLETADA')
            ensure(sql('SELECT estado FROM solicitudes WHERE id='+request_id) == 'COMPLETADA', 'Profesional completa')
            customer.post('solicitudes','resena',solicitud_id=request_id,calificacion='6',comentario='Nota inválida')
            ensure(sql('SELECT COUNT(*) FROM resenas') == '0', 'Calificación fuera de rango bloqueada')
            customer.post('solicitudes','resena',solicitud_id=request_id,calificacion='5',comentario='Excelente atención')
            customer.post('solicitudes','resena',solicitud_id=request_id,calificacion='1',comentario='Duplicada')
            ensure(sql('SELECT COUNT(*) FROM resenas') == '1', 'Reseña válida y única')
            customer.post('solicitudes','estado_solicitud',id=request_id,estado='CANCELADA')
            ensure(sql('SELECT estado FROM solicitudes WHERE id='+request_id) == 'COMPLETADA', 'Completada no se puede cancelar')
            second_slot = sql('SELECT id FROM disponibilidad ORDER BY id LIMIT 1 OFFSET 1')
            customer.post('detalle','reservar',extra='&id='+service, disponibilidad_id=second_slot, notas='Cancelar')
            cancel_id = sql('SELECT MAX(id) FROM solicitudes')
            customer.post('solicitudes','estado_solicitud',id=cancel_id,estado='CANCELADA')
            customer.post('solicitudes','estado_solicitud',id=cancel_id,estado='CANCELADA')
            ensure(sql('SELECT cupos_disponibles FROM disponibilidad WHERE id='+second_slot) == '3', 'Cancelación devuelve cupo una sola vez')
            # Registros adicionales: rol profesional no puede operar sobre servicios ajenos.
            stranger = Browser(base)
            stranger.post('registro','registro',nombre='Otra',apellido='Persona',correo='otra@netlinks.pa',password='Prueba#NetLinks2026!',rol='PROFESIONAL')
            stranger.login('otra@netlinks.pa')
            ensure(stranger.request('servicios',extra='&id='+service)[0] == 403, 'Propiedad protegida en página')
            stranger.post('servicios','desactivar_servicio',id=service)
            ensure(sql('SELECT estado FROM servicios WHERE id='+service) == 'ACTIVO', 'Propiedad protegida en acción POST')
            stranger.post('solicitudes','estado_solicitud',id=request_id,estado='CANCELADA')
            ensure('Excelente atención' not in stranger.request('solicitudes')[1], 'Profesional no ve solicitudes ajenas')
            # CRUD categoría, usuario y servicio, horario y validación temporal.
            admin.post('categorias','categoria',id='0',nombre='Prueba',descripcion='Categoría temporal',estado='ACTIVO')
            cat = sql("SELECT id FROM categorias WHERE nombre='Prueba'")
            ensure(bool(cat), 'ADMIN crea categoría')
            professional.post('servicios','servicio',id='0',titulo='Servicio de prueba',descripcion='Descripción para pruebas',precio='12.50',categoria_id=cat,estado='ACTIVO')
            new_service = sql("SELECT id FROM servicios WHERE titulo='Servicio de prueba'")
            ensure(bool(new_service), 'Profesional crea servicio')
            professional.post('horarios','horario',extra='&id='+new_service,servicio_id=new_service,fecha='2000-01-01',hora_inicio='09:00',hora_fin='10:00',cupos='1')
            ensure(sql('SELECT COUNT(*) FROM disponibilidad WHERE servicio_id='+new_service) == '0', 'Horario pasado bloqueado')
            professional.post('horarios','horario',extra='&id='+new_service,servicio_id=new_service,fecha='2099-01-01',hora_inicio='09:00',hora_fin='10:00',cupos='1')
            race_slot = sql('SELECT id FROM disponibilidad WHERE servicio_id='+new_service)
            ensure(bool(race_slot), 'Horario futuro creado')
            professional.post('horarios','horario',extra='&id='+new_service,servicio_id=new_service,fecha='2099-01-01',hora_inicio='09:30',hora_fin='10:30',cupos='1')
            ensure(sql('SELECT COUNT(*) FROM disponibilidad WHERE servicio_id='+new_service) == '1', 'Horario superpuesto rechazado')
            second_customer = Browser(base)
            second_customer.post('registro','registro',nombre='Segundo',apellido='Cliente',correo='segundo@netlinks.pa',password='Prueba#NetLinks2026!',rol='CLIENTE')
            second_customer.login('segundo@netlinks.pa')
            with ThreadPoolExecutor(max_workers=2) as pool:
                results = [pool.submit(browser.post,'detalle','reservar',extra='&id='+new_service,disponibilidad_id=race_slot,notas='Último cupo') for browser in (customer,second_customer)]
                for result in results:
                    result.result()
            ensure(sql('SELECT COUNT(*) FROM solicitudes WHERE disponibilidad_id='+race_slot) == '1' and sql('SELECT cupos_disponibles FROM disponibilidad WHERE id='+race_slot) == '0', 'Concurrencia: dos clientes, un solo cupo')
            # Perfil + reinstalación: guardar instantánea de todas las tablas.
            customer.post('perfil','password',actual='incorrecta',password='NuevaClave2027!')
            customer.post('perfil','password',actual='Prueba#NetLinks2026!',password='NuevaClave2027!')
            another = Browser(base)
            another.login('cliente@netlinks.pa','NuevaClave2027!')
            customer.post('perfil','perfil',nombre='Cliente actualizado',apellido='Torres')
            ensure('Cliente actualizado' in customer.request('perfil')[1], 'Perfil y contraseña actualizados')
            snapshot = {table:sql('SELECT * FROM '+table+' ORDER BY id') for table in ['roles','usuarios','categorias','servicios','disponibilidad','solicitudes','resenas','bitacora']}
            ensure(json.loads(run_php('install-local.php',payload))['state'] == 'existing', 'Reinstalación reconoce base existente')
            run_php('create-demo.php')
            run_php('migrate-demo.php')
            ensure(all(sql('SELECT * FROM '+table+' ORDER BY id') == data for table,data in snapshot.items()), 'Reinstalación conserva todos los registros y claves')
            ensure(admin.request('reportes')[0] == 200 and 'ESTADO_SOLICITUD' in admin.request('reportes')[1], 'Reportes y bitácora ADMIN')
            # Desactivar cuenta aplica también a sesiones iniciadas.
            second_id = sql("SELECT id FROM usuarios WHERE correo='segundo@netlinks.pa'")
            admin.post('usuarios','usuario',id=second_id,nombre='Segundo',apellido='Cliente',correo='segundo@netlinks.pa',rol='CLIENTE',estado='INACTIVO',password='')
            ensure('Inicia sesión' in second_customer.request('perfil')[1], 'Desactivar invalida acceso existente')
            ensure(guest.request('pagina-inexistente')[0] == 404, 'Ruta inexistente devuelve 404')
            # Simular la versión anterior únicamente en esta base DESECHABLE.
            original_hash = subprocess.check_output([args.php, '-r', "echo password_hash('NetLinks2026!', PASSWORD_DEFAULT);"], text=True).strip()
            preserved_professional = sql("SELECT password_hash FROM usuarios WHERE correo='profesional@netlinks.pa'")
            preserved_customer = sql("SELECT password_hash FROM usuarios WHERE correo='cliente@netlinks.pa'")
            history = {table:sql('SELECT * FROM '+table+' ORDER BY id') for table in ['servicios','disponibilidad','solicitudes','resenas']}
            sql("UPDATE usuarios SET correo=REPLACE(correo,'@netlinks.pa','@netlinks.test') WHERE correo IN ('admin@netlinks.pa','profesional@netlinks.pa','cliente@netlinks.pa')")
            sql("UPDATE usuarios SET password_hash='"+original_hash+"' WHERE correo='admin@netlinks.test'")
            sql('ALTER TABLE usuarios DROP COLUMN password_temporal')
            run_php('install-local.php',payload)
            ensure(sql('SELECT SUM(password_temporal) FROM usuarios') == '0', 'Migración aditiva agrega indicador a base antigua sin invalidar claves')
            run_php('migrate-demo.php')
            ensure(sql("SELECT COUNT(*) FROM usuarios WHERE correo IN ('admin@netlinks.pa','profesional@netlinks.pa','cliente@netlinks.pa')") == '3', 'Migración actualiza correos demo antiguos')
            ensure(sql("SELECT password_temporal FROM usuarios WHERE correo='admin@netlinks.pa'") == '1', 'Clave pública original se convierte en temporal')
            ensure(sql("SELECT password_hash FROM usuarios WHERE correo='profesional@netlinks.pa'") == preserved_professional and sql("SELECT password_hash FROM usuarios WHERE correo='cliente@netlinks.pa'") == preserved_customer, 'Migración conserva las claves personalizadas')
            ensure(all(sql('SELECT * FROM '+table+' ORDER BY id') == data for table,data in history.items()), 'Migración conserva servicios, solicitudes, horarios y reseñas')
            snapshot = {table:sql('SELECT * FROM '+table+' ORDER BY id') for table in ['usuarios','bitacora']}
            run_php('migrate-demo.php')
            ensure(all(sql('SELECT * FROM '+table+' ORDER BY id') == data for table,data in snapshot.items()), 'Migración demo idempotente')
            migrated = Browser(base)
            ensure('Contraseña temporal actual' in migrated.login('admin@netlinks.pa','Admin#NetLinks2026!'), 'Login de cuenta antigua migrada exige cambio')
            print(f'\n{checks} comprobaciones integrales correctas. Datos de prueba aislados.', flush=True)
        except Exception:
            php_log.flush()
            print('\nRegistro PHP de pruebas:\n' + (work / 'php.log').read_text()[-7000:])
            raise
        finally:
            if php is not None:
                os.killpg(php.pid, signal.SIGTERM)
                php.wait(timeout=10)
            mysql.terminate()
            mysql.wait(timeout=20)
            php_log.close()


if __name__ == '__main__':
    main()
