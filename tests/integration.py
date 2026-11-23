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

    def request(self, page='catalogo', data=None, extra='', headers=None):
        target = self.base + '/index.php?page=' + page + extra
        payload = data if isinstance(data, bytes) else (urllib.parse.urlencode(data).encode() if data is not None else None)
        try:
            response = self.client.open(urllib.request.Request(target, data=payload, headers=headers or {}), timeout=20)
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

    def upload(self, filename, content, mime='image/png', csrf_override=None, **fields):
        _, html = self.request('perfil' if 'csrf' not in fields else 'login')
        token = re.search(r'name="csrf" value="([^"]+)"', html).group(1)
        fields = {'csrf':csrf_override if csrf_override is not None else token,'action':'foto_perfil',**fields}
        boundary = 'NetLinksTest' + os.urandom(12).hex()
        parts = []
        for key,value in fields.items():
            parts.append(f'--{boundary}\r\nContent-Disposition: form-data; name="{key}"\r\n\r\n{value}\r\n'.encode())
        parts.append(f'--{boundary}\r\nContent-Disposition: form-data; name="foto"; filename="{filename}"\r\nContent-Type: {mime}\r\n\r\n'.encode() + content + b'\r\n')
        parts.append(f'--{boundary}--\r\n'.encode())
        return self.request('perfil', b''.join(parts), headers={'Content-Type':'multipart/form-data; boundary='+boundary})


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--php', default='/opt/lampp/bin/php' if Path('/opt/lampp/bin/php').exists() else shutil.which('php'))
    parser.add_argument('--browser', action='store_true', help='Ejecutar también tests/browser.cjs con Playwright y Chromium.')
    parser.add_argument('--screenshots', help='Directorio opcional para capturas de las pruebas visuales.')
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
        env = {**os.environ, **config, 'PHP_CLI_SERVER_WORKERS':'4', 'NETLINKS_AVATAR_DIR':str(work / 'avatars')}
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
            ensure(sql("SELECT CONCAT(nombre,' ',apellido) FROM usuarios WHERE correo='cliente@netlinks.pa'") == 'Giovani Sanchez', 'Cuenta cliente demo: Giovani Sanchez')
            ensure(sql("SELECT CONCAT(nombre,' ',apellido) FROM usuarios WHERE correo='profesional@netlinks.pa'") == 'Andres Sinclair', 'Cuenta profesional demo: Andres Sinclair')
            demo_hashes = sql('SELECT id,password_hash FROM usuarios ORDER BY id')
            sql("UPDATE usuarios SET nombre='Diego', apellido='Torres' WHERE correo='cliente@netlinks.pa'")
            sql("UPDATE usuarios SET nombre='Valeria', apellido='Mendoza' WHERE correo='profesional@netlinks.pa'")
            run_php('migrate-demo.php')
            ensure(sql("SELECT CONCAT(nombre,' ',apellido) FROM usuarios WHERE correo='cliente@netlinks.pa'") == 'Giovani Sanchez' and sql("SELECT CONCAT(nombre,' ',apellido) FROM usuarios WHERE correo='profesional@netlinks.pa'") == 'Andres Sinclair', 'Migración renombra las cuentas demo existentes')
            ensure(sql('SELECT id,password_hash FROM usuarios ORDER BY id') == demo_hashes, 'Renombrar demos conserva identificadores y contraseñas')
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
            ensure(status == 200 and all(name in html for name in ['Henry Ramirez','Paul Zerpa','Omar Herrera']), 'Catálogo con tres ejemplos visuales')
            ensure(sql('SELECT COUNT(*) FROM servicios') == '0' and sql("SELECT COUNT(*) FROM usuarios WHERE correo IN ('henry@netlinks.pa','paul@netlinks.pa','omar@netlinks.pa')") == '0', 'Los ejemplos NO crean servicios publicados ni usuarios')
            if args.browser:
                browser_env = {**env, 'CHROMIUM_PATH':shutil.which('chromium') or ''}
                subprocess.run(['node',str(ROOT / 'tests/browser.cjs'),base,args.screenshots or str(work / 'screenshots')],check=True,env=browser_env,cwd=ROOT)
                ensure(True, 'Pruebas de navegador: temas, colores, persistencia, móvil y CSP')
            ensure('No encontramos servicios' in guest.request(extra='&q=xyznoexiste')[1], 'Búsqueda vacía')
            ensure(guest.request('usuarios')[0] == 200 and 'Inicia sesión' in guest.request('usuarios')[1], 'Invitado redirigido a login')
            ensure(guest.request(data={'action':'registro','nombre':'Ataque'})[0] == 200 and sql('SELECT COUNT(*) FROM usuarios') == '3', 'CSRF ausente no cambia datos')
            customer, professional, admin = Browser(base), Browser(base), Browser(base)
            demo_accounts = [(customer, 'cliente@netlinks.pa', 'Cliente#NetLinks2026!'), (professional, 'profesional@netlinks.pa', 'Pro#NetLinks2026!'), (admin, 'admin@netlinks.pa', 'Admin#NetLinks2026!')]
            ensure(sql('SELECT SUM(password_temporal) FROM usuarios') == '3', 'Tres cuentas base con contraseña temporal')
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
            ensure(guest.request('ajustes')[0] == 200 and 'Vino oscuro' in guest.request('ajustes')[1], 'Ajustes públicos con tres temas claros y tres oscuros')
            customer.post('ajustes','apariencia',preset='vino-oscuro')
            ensure(json.loads(sql("SELECT tema_preferencias FROM usuarios WHERE correo='cliente@netlinks.pa'"))['preset'] == 'vino-oscuro', 'Tema guardado en la cuenta')
            ensure(sql("SELECT tema_preferencias IS NULL FROM usuarios WHERE correo='profesional@netlinks.pa'") == '1', 'Tema personal no afecta a otra cuenta')
            saved = sql("SELECT tema_preferencias FROM usuarios WHERE correo='cliente@netlinks.pa'")
            customer.post('ajustes','apariencia',preset='personalizado',**{'colores[acento]':'url(ataque)'})
            ensure(sql("SELECT tema_preferencias FROM usuarios WHERE correo='cliente@netlinks.pa'") == saved, 'Colores inválidos rechazados sin modificar preferencias')
            colors = {'acento':'#2461A0','fondo':'#F0F5FA','superficie':'#FFFFFF','texto':'#18334E','destacado':'#906D26'}
            customer.post('ajustes','apariencia',preset='personalizado',**{'colores['+key+']':value for key,value in colors.items()})
            ensure(json.loads(sql("SELECT tema_preferencias FROM usuarios WHERE correo='cliente@netlinks.pa'"))['colores'] == colors, 'Paleta personalizada validada y guardada')
            again = Browser(base)
            again.login('cliente@netlinks.pa')
            ensure('personalizado' in again.request('ajustes')[1] and '#2461A0' in again.request('ajustes')[1], 'Tema recuperado en otra sesión')
            # Subida real multipart: las fotos se almacenan fuera del proyecto, en el entorno desechable.
            png = subprocess.check_output([args.php, '-r', '$im=imagecreatetruecolor(80,60); imagefill($im,0,0,imagecolorallocate($im,70,100,160)); imagepng($im); imagedestroy($im);'])
            customer_id = sql("SELECT id FROM usuarios WHERE correo='cliente@netlinks.pa'")
            professional_id = sql("SELECT id FROM usuarios WHERE correo='profesional@netlinks.pa'")
            response = customer.upload('mi-foto.png',png + b'<?php echo "NO_EJECUTAR"; ?>',id=professional_id)[1]
            customer_photo = sql('SELECT foto_perfil FROM usuarios WHERE id='+customer_id)
            ensure('Foto de perfil actualizada.' in response and bool(re.fullmatch(r'[a-f0-9]{48}\.jpg',customer_photo)), 'Cliente puede subir foto; se genera un nombre JPEG interno')
            ensure(sql('SELECT foto_perfil IS NULL FROM usuarios WHERE id='+professional_id) == '1', 'Enviar ID ajeno no cambia la foto de otra cuenta')
            served = guest.client.open(base+'/avatar.php?id='+customer_id)
            image_data = served.read()
            ensure(served.headers.get_content_type() == 'image/jpeg' and image_data.startswith(b'\xff\xd8') and b'NO_EJECUTAR' not in image_data, 'Foto recodificada como JPEG, sin carga PHP ni metadatos originales')
            dimensions = subprocess.check_output([args.php,'-r','echo implode("x",array_slice(getimagesize($argv[1]),0,2));',str(work/'avatars'/customer_photo)],text=True)
            ensure(dimensions == '512x512', 'Foto recortada a 512 por 512')
            customer.upload('falsa.jpg',b'<?php echo "inseguro"; ?>',mime='image/jpeg')
            customer.upload('vector.svg',b'<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>',mime='image/svg+xml')
            too_wide = subprocess.check_output([args.php,'-r','$im=imagecreatetruecolor(5000,1); imagepng($im); imagedestroy($im);'])
            customer.upload('demasiado-ancha.png',too_wide)
            customer.upload('grande.png',png + b'x' * (2*1024*1024),mime='image/png')
            customer.upload('sin-token.png',png,csrf_override='invalido')
            guest.upload('sin-sesion.png',png)
            ensure(sql('SELECT foto_perfil FROM usuarios WHERE id='+customer_id) == customer_photo and len(list((work/'avatars').glob('*.jpg'))) == 1, 'Archivos falsos, SVG, exceso de tamaño y CSRF inválido no cambian la foto')
            try:
                guest.client.open(base+'/avatar.php?id=../../etc/passwd')
                raise AssertionError('Una ruta de archivo no es un ID de avatar')
            except urllib.error.HTTPError as error:
                ensure(error.code == 404, 'Endpoint de fotos rechaza rutas externas')
            customer.upload('../../otro.php',png)
            replacement = sql('SELECT foto_perfil FROM usuarios WHERE id='+customer_id)
            ensure(replacement != customer_photo and not (work/'avatars'/customer_photo).exists(), 'Reemplazar foto usa nombre seguro y retira el archivo anterior')
            professional.upload('profesional.webp',png,mime='image/webp')
            professional_photo = sql('SELECT foto_perfil FROM usuarios WHERE id='+professional_id)
            ensure(bool(re.fullmatch(r'[a-f0-9]{48}\.jpg',professional_photo)), 'Profesional también puede subir foto; se valida el contenido, no la extensión enviada')
            customer.post('perfil','foto_perfil',eliminar='1')
            ensure(sql('SELECT foto_perfil IS NULL FROM usuarios WHERE id='+customer_id) == '1' and not (work/'avatars'/replacement).exists(), 'Usuario puede eliminar su foto y volver a iniciales')
            before = sql('SELECT COUNT(*) FROM categorias')
            customer.post('perfil','categoria', nombre='No autorizado', estado='ACTIVO', descripcion='')
            ensure(sql('SELECT COUNT(*) FROM categorias') == before, 'POST con rol incorrecto bloqueado')
            for key in ['henry-computadoras','paul-traduccion','omar-veterinarias']:
                draft = professional.request('servicios',extra='&plantilla='+key)[1]
                ensure('Personalizar un ejemplo' in draft and 'Soy Andres Sinclair' in draft, 'Plantilla carga borrador propio sin publicar: '+key)
            ensure(sql('SELECT COUNT(*) FROM servicios') == '0', 'Previsualizar tres plantillas no escribe servicios')
            category_id = sql("SELECT id FROM categorias WHERE nombre='Tecnología'")
            professional.post('servicios','servicio',id='0',titulo='Soporte de computadoras personalizado',descripcion='Mi oferta de soporte, no un ejemplo.',precio='30.00',categoria_id=category_id,estado='ACTIVO',icono='computer')
            service = sql('SELECT MAX(id) FROM servicios')
            professional.post('horarios','horario',extra='&id='+service,servicio_id=service,fecha='2099-02-01',hora_inicio='09:00',hora_fin='10:00',cupos='3')
            professional.post('horarios','horario',extra='&id='+service,servicio_id=service,fecha='2099-02-02',hora_inicio='09:00',hora_fin='10:00',cupos='3')
            ensure('Soporte de computadoras personalizado' in guest.request(extra='&q=Andres')[1], 'Búsqueda por nombre encuentra servicios reales')
            ensure('avatar.php?id='+professional_id in guest.request()[1], 'Foto profesional visible junto a sus servicios')
            # Categorías creadas en el mismo guardado del servicio, sin dar edición global al profesional.
            category_count = int(sql('SELECT COUNT(*) FROM categorias'))
            professional.post('servicios','servicio',id=service,titulo='Soporte de computadoras personalizado',descripcion='Mi oferta de soporte, no un ejemplo.',precio='30.00',categoria_id='nueva',nueva_categoria='Soporte especializado',estado='ACTIVO',icono='wrench')
            created_category = sql("SELECT id FROM categorias WHERE nombre='Soporte especializado'")
            ensure(bool(created_category) and sql('SELECT categoria_id FROM servicios WHERE id='+service) == created_category, 'Profesional crea y asigna una categoría desde su servicio')
            professional.post('servicios','servicio',id=service,titulo='Soporte de computadoras personalizado',descripcion='Mi oferta de soporte, no un ejemplo.',precio='30.00',categoria_id='nueva',nueva_categoria='Soporte especializado',estado='ACTIVO',icono='wrench')
            ensure(int(sql('SELECT COUNT(*) FROM categorias')) == category_count+1, 'Crear una categoría existente activa la reutiliza sin duplicarla')
            admin.post('categorias','categoria',id=created_category,nombre='Soporte especializado',descripcion='',estado='INACTIVO')
            professional.post('servicios','servicio',id=service,titulo='No debe guardarse',descripcion='Sin reactivar categoría',precio='30.00',categoria_id='nueva',nueva_categoria='Soporte especializado',estado='ACTIVO',icono='wrench')
            ensure(sql('SELECT estado FROM categorias WHERE id='+created_category) == 'INACTIVO' and sql('SELECT titulo FROM servicios WHERE id='+service) == 'Soporte de computadoras personalizado', 'Profesional no puede reactivar una categoría deshabilitada')
            admin.post('categorias','categoria',id=created_category,nombre='Soporte especializado',descripcion='',estado='ACTIVO')
            category_id = created_category
            professional.post('servicios','servicio',id='999999',titulo='Oferta ajena',descripcion='No se debe guardar',precio='10.00',categoria_id='nueva',nueva_categoria='No crear sin propiedad',estado='ACTIVO',icono='wrench')
            ensure(sql("SELECT COUNT(*) FROM categorias WHERE nombre='No crear sin propiedad'") == '0', 'Editar un servicio ajeno no crea categorías huérfanas')
            professional.post('servicios','categoria',id=created_category,nombre='Cambio sin permiso',descripcion='',estado='INACTIVO')
            ensure(sql('SELECT nombre FROM categorias WHERE id='+created_category) == 'Soporte especializado', 'Crear categorías no habilita su edición global al profesional')
            customer.post('perfil','servicio',id='0',titulo='No autorizado',descripcion='No se debe guardar',precio='10.00',categoria_id='nueva',nueva_categoria='Categoría de cliente prohibida',estado='ACTIVO',icono='wrench')
            ensure(sql("SELECT COUNT(*) FROM categorias WHERE nombre='Categoría de cliente prohibida'") == '0', 'Cliente no puede crear categorías por acción de servicio')
            professional_id = sql("SELECT id FROM usuarios WHERE correo='profesional@netlinks.pa'")
            admin.post('usuarios','aprobacion_profesional',id=professional_id,aprobacion='PENDIENTE')
            ensure('No encontramos servicios' in guest.request(extra='&q=Andres')[1] and guest.request('detalle',extra='&id='+service)[0] == 403, 'Servicio de profesional no aprobado no aparece ni permite ver su detalle público')
            pending_slot = sql('SELECT id FROM disponibilidad ORDER BY id LIMIT 1')
            customer.post('detalle','reservar',extra='&id='+service,disponibilidad_id=pending_slot,notas='No debería crearse')
            ensure(sql('SELECT COUNT(*) FROM solicitudes') == '0', 'No se puede reservar por POST un servicio de profesional no aprobado')
            ensure('Inicia sesión' in professional.request('servicios')[1], 'Retirar aprobación impide usar una sesión profesional abierta')
            admin.post('usuarios','aprobacion_profesional',id=professional_id,aprobacion='APROBADA')
            professional.login('profesional@netlinks.pa')
            real_services = sql('SELECT * FROM servicios ORDER BY id')
            professional.post('servicios','demos',mostrar='0')
            ensure('demo-card' not in professional.request('servicios')[1] and 'demo-card' not in professional.request()[1], 'Profesional quita todos los ejemplos de su vista')
            ensure(sql('SELECT * FROM servicios ORDER BY id') == real_services, 'Quitar demos no elimina ni desactiva servicios reales')
            ensure('demo-card' in admin.request('servicios')[1] and 'demo-card' in guest.request()[1], 'Quitar ejemplos no afecta otras cuentas ni invitados')
            professional.post('servicios','demos',mostrar='1')
            ensure('demo-card' in professional.request('servicios')[1], 'Profesional puede restaurar todos los ejemplos')
            customer.post('ajustes','demos',mostrar='0')
            ensure(sql("SELECT mostrar_demos FROM usuarios WHERE correo='cliente@netlinks.pa'") == '1', 'Solo profesional o ADMIN administra la visibilidad demo')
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
            response = stranger.post('registro','registro',nombre='Otra',apellido='Persona',correo='otra@netlinks.pa',password='Prueba#NetLinks2026!',rol='PROFESIONAL',aprobacion='APROBADA')[1]
            stranger_id = sql("SELECT id FROM usuarios WHERE correo='otra@netlinks.pa'")
            ensure('Un administrador debe aprobarla' in response and sql('SELECT aprobacion FROM usuarios WHERE id='+stranger_id) == 'PENDIENTE', 'Registro profesional pendiente aunque intente autoaprobarse')
            ensure('pendiente de aprobación' in stranger.post('login','login',correo='otra@netlinks.pa',password='Prueba#NetLinks2026!')[1], 'Profesional pendiente no puede iniciar sesión')
            before_services = sql('SELECT COUNT(*) FROM servicios')
            stranger.post('login','servicio',id='0',titulo='No autorizado',descripcion='Sin aprobación',precio='10',categoria_id=category_id,estado='ACTIVO',icono='computer')
            ensure(sql('SELECT COUNT(*) FROM servicios') == before_services, 'Profesional pendiente no puede publicar por POST directo')
            customer.post('perfil','aprobacion_profesional',id=stranger_id,aprobacion='APROBADA')
            ensure(sql('SELECT aprobacion FROM usuarios WHERE id='+stranger_id) == 'PENDIENTE', 'Cliente no puede aprobar profesionales')
            admin.post('usuarios','aprobacion_profesional',id=stranger_id,aprobacion='RECHAZADA')
            ensure('no fue aprobada' in stranger.post('login','login',correo='otra@netlinks.pa',password='Prueba#NetLinks2026!')[1], 'Administrador rechaza solicitud profesional')
            admin.post('usuarios','aprobacion_profesional',id=stranger_id,aprobacion='APROBADA')
            stranger.login('otra@netlinks.pa')
            ensure('Hola, Otra' in stranger.request('panel')[1], 'Aprobación ADMIN permite iniciar sesión')
            admin.post('usuarios','aprobacion_profesional',id=stranger_id,aprobacion='PENDIENTE')
            ensure('Inicia sesión para continuar' in stranger.request('servicios')[1], 'Retirar aprobación invalida la sesión profesional')
            admin.post('usuarios','acceso_usuario',id=stranger_id,operacion='desbloquear')
            ensure(sql('SELECT aprobacion FROM usuarios WHERE id='+stranger_id) == 'PENDIENTE', 'Desbloquear no aprueba una cuenta pendiente')
            admin.post('usuarios','aprobacion_profesional',id=stranger_id,aprobacion='APROBADA')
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
            ensure(sql("SELECT aprobacion FROM usuarios WHERE correo='segundo@netlinks.pa'") == 'APROBADA', 'Clientes pueden registrarse sin aprobación')
            with ThreadPoolExecutor(max_workers=2) as pool:
                results = [pool.submit(browser.post,'detalle','reservar',extra='&id='+new_service,disponibilidad_id=race_slot,notas='Último cupo') for browser in (customer,second_customer)]
                for result in results:
                    result.result()
            ensure(sql('SELECT COUNT(*) FROM solicitudes WHERE disponibilidad_id='+race_slot) == '1' and sql('SELECT cupos_disponibles FROM disponibilidad WHERE id='+race_slot) == '0', 'Concurrencia: dos clientes, un solo cupo')
            professional.post('servicios','servicio',extra='&id='+service,id=service,titulo='Mi oferta ampliada',descripcion='Incluye nuevas opciones y condiciones.',precio='55.00',categoria_id=category_id,estado='ACTIVO',icono='computer')
            ensure(sql('SELECT titulo FROM servicios WHERE id='+service) == 'Mi oferta ampliada', 'Profesional edita la oferta publicada desde un ejemplo')
            professional.post('servicios','servicio',id='0',titulo='Mantenimiento adicional',descripcion='Otra oferta independiente.',precio='65.00',categoria_id=cat,estado='ACTIVO',icono='computer')
            ensure(sql("SELECT COUNT(*) FROM servicios s JOIN usuarios u ON u.id=s.profesional_id WHERE u.correo='profesional@netlinks.pa'") == '3', 'Profesional puede agregar otras ofertas')
            professional.post('servicios','demos',mostrar='0')
            # Perfil + reinstalación: guardar instantánea de todas las tablas.
            customer.post('perfil','password',actual='incorrecta',password='NuevaClave2027!')
            customer.post('perfil','password',actual='Prueba#NetLinks2026!',password='NuevaClave2027!')
            another = Browser(base)
            another.login('cliente@netlinks.pa','NuevaClave2027!')
            customer.post('perfil','perfil',nombre='Cliente actualizado',apellido='Sanchez')
            ensure('Cliente actualizado' in customer.request('perfil')[1], 'Perfil y contraseña actualizados')
            snapshot = {table:sql('SELECT * FROM '+table+' ORDER BY id') for table in ['roles','usuarios','categorias','servicios','disponibilidad','solicitudes','resenas','bitacora']}
            ensure(json.loads(run_php('install-local.php',payload))['state'] == 'existing', 'Reinstalación reconoce base existente')
            run_php('create-demo.php')
            run_php('migrate-demo.php')
            ensure(all(sql('SELECT * FROM '+table+' ORDER BY id') == data for table,data in snapshot.items()), 'Reinstalación conserva todos los registros y claves')
            ensure(admin.request('reportes')[0] == 200 and int(sql("SELECT COUNT(*) FROM bitacora WHERE accion='ESTADO_SOLICITUD'")) > 0, 'Reportes y bitácora ADMIN')
            # Bloqueos persistentes por cuenta: cookies y navegadores distintos no los eluden.
            second_id = sql("SELECT id FROM usuarios WHERE correo='segundo@netlinks.pa'")
            admin_id = sql("SELECT id FROM usuarios WHERE correo='admin@netlinks.pa'")
            for attempt in range(1,4):
                response = Browser(base).post('login','login',correo='segundo@netlinks.pa',password='Incorrecta#2026!')[1]
                ensure(sql('SELECT intentos_fallidos FROM usuarios WHERE id='+second_id) == str(attempt), f'Intento fallido {attempt}/3 persiste aunque cambie la sesión')
            ensure('Usuario bloqueado' in response and sql('SELECT bloqueado_hasta>NOW() FROM usuarios WHERE id='+second_id) == '1', 'Tercer intento bloquea la cuenta')
            remaining = int(sql('SELECT TIMESTAMPDIFF(SECOND,NOW(),bloqueado_hasta) FROM usuarios WHERE id='+second_id))
            ensure(895 <= remaining <= 900, 'Bloqueo configurado por 15 minutos')
            locked_until = sql('SELECT bloqueado_hasta FROM usuarios WHERE id='+second_id)
            locked_state = sql('SELECT intentos_fallidos,bloqueado_hasta FROM usuarios WHERE id='+second_id)
            run_php('install-local.php',payload)
            run_php('create-demo.php')
            run_php('migrate-demo.php')
            ensure(sql('SELECT intentos_fallidos,bloqueado_hasta FROM usuarios WHERE id='+second_id) == locked_state, 'Reinstalar no desbloquea ni reinicia intentos de una cuenta bloqueada')
            ensure('Usuario bloqueado' in Browser(base).post('login','login',correo='segundo@netlinks.pa',password='Prueba#NetLinks2026!')[1], 'Contraseña correcta tampoco entra durante el bloqueo')
            Browser(base).post('login','login',correo='segundo@netlinks.pa',password='Incorrecta#2026!')
            ensure(sql('SELECT bloqueado_hasta FROM usuarios WHERE id='+second_id) == locked_until, 'Reintentos bloqueados no extienden los 15 minutos')
            ensure('Inicia sesión para continuar' in second_customer.request('perfil')[1], 'Bloqueo invalida también una sesión ya abierta')
            ensure('segundo@netlinks.pa' in admin.request('usuarios',extra='&filtro=bloqueados')[1], 'Gestión de Usuarios permite filtrar bloqueados')
            customer.post('perfil','acceso_usuario',id=second_id,operacion='desbloquear')
            ensure(sql('SELECT bloqueado_hasta IS NOT NULL FROM usuarios WHERE id='+second_id) == '1', 'Usuario sin rol ADMIN no puede desbloquear')
            admin.post('usuarios','acceso_usuario',id=second_id,operacion='desbloquear')
            ensure(sql('SELECT intentos_fallidos FROM usuarios WHERE id='+second_id) == '0' and sql('SELECT bloqueado_hasta IS NULL FROM usuarios WHERE id='+second_id) == '1', 'Administrador desbloquea y reinicia intentos')
            second_customer.login('segundo@netlinks.pa')
            admin.post('usuarios','acceso_usuario',id=admin_id,operacion='bloquear')
            ensure(sql('SELECT bloqueado_hasta IS NULL FROM usuarios WHERE id='+admin_id) == '1', 'Administrador no puede autobloquearse manualmente')
            admin.post('usuarios','acceso_usuario',id=second_id,operacion='bloquear')
            ensure(sql('SELECT bloqueado_hasta>NOW() FROM usuarios WHERE id='+second_id) == '1', 'Administrador puede bloquear por 15 minutos')
            # Simular el paso del tiempo en esta base de prueba, sin esperar 15 minutos reales.
            sql('UPDATE usuarios SET bloqueado_hasta=DATE_SUB(NOW(),INTERVAL 1 SECOND) WHERE id='+second_id)
            response = Browser(base).post('login','login',correo='segundo@netlinks.pa',password='Incorrecta#2026!')[1]
            ensure('Correo o contraseña incorrectos' in response and sql('SELECT intentos_fallidos FROM usuarios WHERE id='+second_id) == '1', 'Al vencer el bloqueo empieza una nueva serie de intentos')
            second_customer.login('segundo@netlinks.pa')
            ensure(sql('SELECT intentos_fallidos FROM usuarios WHERE id='+second_id) == '0' and sql('SELECT bloqueado_hasta IS NULL FROM usuarios WHERE id='+second_id) == '1', 'Desbloqueo automático y login correcto reinician el contador')
            with ThreadPoolExecutor(max_workers=3) as pool:
                results = [pool.submit(Browser(base).post,'login','login',correo='segundo@netlinks.pa',password='Incorrecta#2026!') for _ in range(3)]
                for result in results: result.result()
            ensure(sql('SELECT intentos_fallidos FROM usuarios WHERE id='+second_id) == '3' and sql('SELECT bloqueado_hasta>NOW() FROM usuarios WHERE id='+second_id) == '1', 'Tres fallos concurrentes no pierden incrementos')
            admin.post('usuarios','acceso_usuario',id=second_id,operacion='desbloquear')
            second_customer.login('segundo@netlinks.pa')
            # El formulario ADMIN también puede editar la aprobación.
            admin.post('usuarios','usuario',id=stranger_id,nombre='Otra',apellido='Persona',correo='otra@netlinks.pa',rol='PROFESIONAL',estado='ACTIVO',password='',aprobacion='PENDIENTE')
            ensure(sql('SELECT aprobacion FROM usuarios WHERE id='+stranger_id) == 'PENDIENTE', 'Formulario de edición permite gestionar aprobación')
            ensure('otra@netlinks.pa' in admin.request('usuarios',extra='&filtro=pendientes')[1], 'Gestión de Usuarios permite filtrar pendientes')
            if args.browser:
                browser_env = {**env, 'CHROMIUM_PATH':shutil.which('chromium') or '', 'TEST_ADMIN_EMAIL':'admin@netlinks.pa','TEST_ADMIN_PASSWORD':'Prueba#NetLinks2026!'}
                subprocess.run(['node',str(ROOT / 'tests/browser.cjs'),base,args.screenshots or str(work / 'screenshots'),'admin'],check=True,env=browser_env,cwd=ROOT)
                ensure(True, 'Navegador ADMIN: etiquetas, filtros, aprobación, desbloqueo y móvil')
            admin.post('usuarios','aprobacion_profesional',id=stranger_id,aprobacion='APROBADA')
            # Desactivar cuenta aplica también a sesiones iniciadas.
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
            sql('ALTER TABLE usuarios DROP COLUMN aprobacion, DROP COLUMN intentos_fallidos, DROP COLUMN bloqueado_hasta')
            run_php('install-local.php',payload)
            ensure(sql('SELECT SUM(password_temporal) FROM usuarios') == '0', 'Migración aditiva agrega indicador a base antigua sin invalidar claves')
            ensure(sql("SELECT COUNT(*) FROM usuarios WHERE aprobacion<>'APROBADA' OR intentos_fallidos<>0 OR bloqueado_hasta IS NOT NULL") == '0', 'Migración conserva cuentas existentes aprobadas y sin bloqueos')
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
