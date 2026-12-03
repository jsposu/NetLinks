#!/usr/bin/env python3
"""Flujos HTTP, integridad v2 y migración v1, en MariaDB/PHP desechables."""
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
TABLES = ['usuario_admin','usuario_profesional','usuario_cliente','categorias','servicios','disponibilidad','solicitudes','resenas','bitacora']
PASSWORD = 'Prueba#NetLinks2026!'

def free_port():
    with socket.socket() as sock:
        sock.bind(('127.0.0.1',0))
        return sock.getsockname()[1]

class Browser:
    def __init__(self, base):
        self.base = base
        self.client = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
    def request(self, page='catalogo', data=None, extra='', headers=None):
        payload = data if isinstance(data,bytes) else (urllib.parse.urlencode(data).encode() if data is not None else None)
        try:
            response = self.client.open(urllib.request.Request(self.base+'/index.php?page='+page+extra,data=payload,headers=headers or {}),timeout=20)
        except urllib.error.HTTPError as ex:
            response = ex
        return response.status,response.read().decode()
    def post(self, page, action, extra='', **fields):
        _,html = self.request(page,extra=extra)
        token = re.search(r'name="csrf" value="([^"]+)"',html)
        assert token, html[:1000]
        return self.request(page,{'csrf':token.group(1),'action':action,**fields},extra)
    def login(self, email, password=PASSWORD):
        status,html = self.post('login','login',correo=email,password=password)
        assert status == 200 and ('¡Qué gusto verte de nuevo!' in html or 'Debes cambiar tu contraseña temporal' in html),html[:1800]
        return html
    def upload(self, content, filename='foto.png', token=None, page='perfil', field='foto', values=None):
        _,html = self.request(page)
        csrf = re.search(r'name="csrf" value="([^"]+)"',html).group(1)
        boundary = 'NetLinks'+os.urandom(12).hex()
        fields = {'csrf':token or csrf,'action':'foto_perfil',**(values or {})}
        body = b''.join(f'--{boundary}\r\nContent-Disposition: form-data; name="{k}"\r\n\r\n{v}\r\n'.encode() for k,v in fields.items())
        body += f'--{boundary}\r\nContent-Disposition: form-data; name="{field}"; filename="{filename}"\r\nContent-Type: image/png\r\n\r\n'.encode()+content
        body += f'\r\n--{boundary}--\r\n'.encode()
        return self.request(page,body,headers={'Content-Type':'multipart/form-data; boundary='+boundary})

def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--php',default='/opt/lampp/bin/php')
    parser.add_argument('--browser',action='store_true')
    parser.add_argument('--screenshots')
    args = parser.parse_args()
    server = shutil.which('mariadbd'); initialize = shutil.which('mariadb-install-db'); client = shutil.which('mariadb')
    if not all([server,initialize,client]): raise SystemExit('Requiere MariaDB de sistema, sin usar XAMPP.')
    with tempfile.TemporaryDirectory(prefix='netlinks-v2-',dir='/tmp/opencode' if Path('/tmp/opencode').exists() else None) as directory:
        work = Path(directory); port,http = free_port(),free_port()
        config = dict(DB_HOST='127.0.0.1',DB_PORT=str(port),DB_NAME='netlinks_test',DB_USER='root',DB_PASSWORD='')
        env = {**os.environ,**config,'PHP_CLI_SERVER_WORKERS':'4','NETLINKS_AVATAR_DIR':str(work/'avatars'),'NETLINKS_BANNER_DIR':str(work/'banners')}
        subprocess.run([initialize,'--no-defaults','--datadir='+str(work/'mysql'),'--auth-root-authentication-method=normal','--skip-test-db'],check=True,stdout=subprocess.DEVNULL,stderr=subprocess.DEVNULL)
        mysql = subprocess.Popen([server,'--no-defaults','--datadir='+str(work/'mysql'),'--socket='+str(work/'mysql.sock'),'--port='+str(port),'--bind-address=127.0.0.1','--pid-file='+str(work/'mysql.pid'),'--log-error='+str(work/'mysql.log'),'--innodb-buffer-pool-size=32M'],stdout=subprocess.DEVNULL,stderr=subprocess.DEVNULL)
        php = None; log = (work/'php.log').open('w+'); count = 0
        def ensure(ok,message):
            nonlocal count
            assert ok,message
            count += 1; print('OK · '+message,flush=True)
        def sql(statement, database='netlinks_test'):
            cmd = [client,'--no-defaults','--skip-ssl','-h','127.0.0.1','-P',str(port),'-u','root','-N','-B']
            if database: cmd.append(database)
            return subprocess.check_output(cmd+['-e',statement],text=True,stderr=subprocess.PIPE).strip()
        def run(script,payload=None, database='netlinks_test', success=True):
            result = subprocess.run([args.php,str(ROOT/'bin'/script)],input=payload,capture_output=True,env={**env,'DB_NAME':database},cwd=ROOT)
            if success and result.returncode: raise RuntimeError(result.stdout.decode()+result.stderr.decode())
            return result.stdout.decode()
        def account(table, field, email):
            return sql(f"SELECT {field} FROM {table} WHERE correo='{email}'")
        def update(browser, **values):
            defaults = dict(id='0',titulo='Servicio de prueba',descripcion='Una atención personalizada',precio='25.00',categoria_id='1',estado='ACTIVO',icono='computer')
            return browser.post('servicios','servicio',**(defaults|values))
        try:
            for _ in range(100):
                ready = subprocess.run([client,'--no-defaults','--skip-ssl','-h','127.0.0.1','-P',str(port),'-u','root','-e','SELECT 1'],capture_output=True)
                if ready.returncode == 0: break
                if mysql.poll() is not None: raise RuntimeError((work/'mysql.log').read_text())
                time.sleep(.1)
            payload = json.dumps(config).encode()
            ensure(json.loads(run('install-local.php',payload))['state']=='new','Instalación v2 nueva')
            run('create-demo.php'); run('check-install.php')
            ensure(sql("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_type='BASE TABLE'")=='10','Diez tablas físicas')
            ensure(sql("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name IN ('usuarios','roles')")=='0','No existen las tablas comunes usuarios ni roles')
            ensure(sql("SELECT COUNT(*) FROM information_schema.key_column_usage WHERE table_schema=DATABASE() AND referenced_table_name IS NOT NULL AND column_name<>referenced_column_name")=='0','Todas las FK tienen exactamente el mismo nombre que la PK referenciada')
            ensure(sql('SELECT COUNT(*) FROM vista_usuarios')=='3','Vista de lectura une tres cuentas independientes')
            ensure(all(sql(f'SELECT COUNT(*) FROM {table} WHERE id_{table}=1')=='1' for table in TABLES[:3]),'Mismo ID numérico en tipos distintos permitido')
            php = subprocess.Popen([args.php,'-S',f'127.0.0.1:{http}','-t',str(ROOT/'public')],cwd=ROOT,env=env,stdout=log,stderr=log,start_new_session=True)
            base = f'http://127.0.0.1:{http}'; guest=Browser(base)
            for _ in range(100):
                try: status,html=guest.request(); break
                except urllib.error.URLError: time.sleep(.1)
            ensure(status==200 and 'demo-card' not in html,'Catálogo público sin ejemplos')
            if args.browser:
                subprocess.run(['node',str(ROOT/'tests/browser.cjs'),base,args.screenshots or str(work/'screenshots')],check=True,env={**env,'CHROMIUM_PATH':shutil.which('chromium') or ''})
                ensure(True,'Navegador: temas, colores, fuentes y móvil')
            admin,pro,customer = Browser(base),Browser(base),Browser(base)
            for browser,email,temporary in [(admin,'admin@netlinks.pa','Admin#NetLinks2026!'),(pro,'profesional@netlinks.pa','Pro#NetLinks2026!'),(customer,'cliente@netlinks.pa','Cliente#NetLinks2026!')]:
                ensure('Contraseña temporal actual' in browser.login(email,temporary),'Login temporal '+email)
                browser.post('perfil','password',actual=temporary,password=PASSWORD)
                ensure('Hola,' in browser.request('panel')[1],'Cambio obligatorio habilita '+email)
            ensure(customer.request('usuarios')[0]==403,'Cliente con ID 1 no adquiere permisos del administrador con ID 1')
            customer.post('perfil','perfil',nombre='Giovani editado',apellido='Sanchez')
            ensure(account('usuario_admin','nombre','admin@netlinks.pa')=='Administración' and account('usuario_profesional','nombre','profesional@netlinks.pa')=='Andres','Editar cliente ID 1 no modifica otros tipos con ID 1')
            pro.post('perfil','demos',mostrar='0')
            ensure('demo-card' not in pro.request('servicios')[1] and 'demo-card' not in guest.request()[1],'Ejemplos ocultos por preferencia y nunca públicos')
            pro.post('perfil','demos',mostrar='1')
            ensure('demo-card' in pro.request('servicios')[1] and 'demo-card' not in customer.request()[1] and 'demo-card' not in admin.request('servicios')[1],'Ejemplos solo al crear servicio como profesional')
            customer.post('ajustes','apariencia',preset='graphite-teal')
            ensure(account('usuario_admin','tema_preferencias IS NULL','admin@netlinks.pa')=='1','Preferencias no se cruzan entre IDs repetidos')
            customer.post('ajustes','apariencia',preset='personalizado',**{'colores[texto]':'url(ataque)'})
            ensure('graphite-teal' in account('usuario_cliente','tema_preferencias','cliente@netlinks.pa'),'Colores inválidos no se guardan')
            for key in ['henry-computadoras','paul-traduccion','omar-veterinarias']:
                ensure('Soy Andres Sinclair' in pro.request('servicios',extra='&plantilla='+key)[1],'Borrador de plantilla '+key)
            ensure(sql('SELECT COUNT(*) FROM servicios')=='0','Borradores no crean ofertas')
            update(pro,titulo='Soporte Andrés',categoria_id='nueva',nueva_categoria='Mantenimiento',icono='wrench')
            service=sql('SELECT MAX(id_servicio) FROM servicios'); category=sql("SELECT id_categoria FROM categorias WHERE nombre='Mantenimiento'")
            ensure('demo-card' not in pro.request('servicios',extra='&id='+service)[1],'Editar un servicio no muestra ejemplos')
            original_service=sql('SELECT titulo FROM servicios WHERE id_servicio='+service)
            sql('ALTER TABLE servicios DROP COLUMN banner')
            run('install-local.php',payload)
            ensure(sql('SELECT titulo FROM servicios WHERE id_servicio='+service)==original_service and sql('SELECT banner IS NULL FROM servicios WHERE id_servicio='+service)=='1','Actualización v2 añade banner conservando servicios existentes')
            ensure(bool(service) and sql('SELECT id_usuario_profesional FROM servicios WHERE id_servicio='+service)=='1','Servicio referencia a usuario_profesional')
            update(pro,id=service,titulo='Soporte Andrés',categoria_id='nueva',nueva_categoria='Mantenimiento')
            ensure(sql("SELECT COUNT(*) FROM categorias WHERE nombre='Mantenimiento'")=='1','Categoría existente reutilizada')
            customer.post('perfil','servicio',id='0',titulo='No autorizado',descripcion='No',precio='10',categoria_id=category,estado='ACTIVO')
            ensure(sql('SELECT COUNT(*) FROM servicios')=='1','Cliente no puede publicar aunque tenga el mismo ID que el dueño')
            for day in ['2099-01-01','2099-01-02']:
                pro.post('horarios','horario',extra='&id='+service,servicio_id=service,fecha=day,hora_inicio='09:00',hora_fin='10:00',cupos='1')
            slot=sql('SELECT MIN(id_disponibilidad) FROM disponibilidad')
            customer.post('detalle','reservar',extra='&id='+service,disponibilidad_id=slot,notas='<script>alert(1)</script>')
            request=sql('SELECT MAX(id_solicitud) FROM solicitudes')
            ensure(sql('SELECT cupos_disponibles FROM disponibilidad WHERE id_disponibilidad='+slot)=='0','Reserva descuenta cupo con FK nueva')
            ensure('&lt;script&gt;' in customer.request('solicitudes')[1],'Notas escapadas contra XSS')
            customer.post('solicitudes','estado_solicitud',id=request,estado='ACEPTADA')
            ensure(sql('SELECT estado FROM solicitudes WHERE id_solicitud='+request)=='PENDIENTE','Cliente no puede aceptar')
            pro.post('solicitudes','estado_solicitud',id=request,estado='ACEPTADA')
            pro.post('solicitudes','estado_solicitud',id=request,estado='COMPLETADA')
            customer.post('solicitudes','resena',solicitud_id=request,calificacion='5',comentario='Excelente')
            customer.post('solicitudes','resena',solicitud_id=request,calificacion='5',comentario='Duplicada')
            ensure(sql('SELECT COUNT(*) FROM resenas')=='1','Reseña completada y única')
            ensure('Excelente' in guest.request('detalle',extra='&id='+service)[1],'Detalle une las nuevas relaciones')
            ensure(sql('SELECT numero_ticket FROM solicitudes WHERE id_solicitud='+request)=='1' and 'Ticket #1' in customer.request('solicitudes')[1],'Reserva recibe ticket #1 visible para el cliente')
            review=sql('SELECT id_resena FROM resenas')
            pro.post('resenas','visibilidad_resena',id=review,visible='0')
            ensure(sql('SELECT visible FROM resenas')=='1','Profesional no puede ocultar reseñas')
            admin.post('resenas','visibilidad_resena',id=review,visible='0')
            ensure(sql('SELECT visible FROM resenas')=='0' and 'Excelente' not in guest.request('detalle',extra='&id='+service)[1] and '★' not in guest.request()[1],'ADMIN oculta reseña del detalle y del promedio')
            ensure('Excelente' in admin.request('resenas',extra='&filtro=ocultas')[1],'ADMIN ve reseñas ocultas')
            admin.post('resenas','visibilidad_resena',id=review,visible='1')
            ensure('Excelente' in guest.request('detalle',extra='&id='+service)[1],'ADMIN vuelve a mostrar la reseña')
            customer.post('solicitudes','responder_resena',id=review,respuesta='Respuesta falsa')
            ensure(sql('SELECT respuesta IS NULL FROM resenas')=='1','Cliente no responde reseñas')
            pro.post('solicitudes','responder_resena',id=review,respuesta='¡Gracias <b>Giovani</b>!')
            ensure('¡Gracias &lt;b&gt;Giovani&lt;/b&gt;!' in guest.request('detalle',extra='&id='+service)[1],'Profesional responde y la respuesta se muestra escapada')
            # Actualizar una base v2 anterior agrega tickets y moderación sin perder datos.
            sql("ALTER TABLE solicitudes DROP INDEX ticket_unico, DROP COLUMN numero_ticket, MODIFY estado ENUM('PENDIENTE','ACEPTADA','COMPLETADA','CANCELADA') NOT NULL DEFAULT 'PENDIENTE'")
            sql('ALTER TABLE resenas DROP COLUMN visible, DROP COLUMN respuesta, DROP COLUMN respondida_en')
            run('install-local.php',payload)
            ensure(sql('SELECT numero_ticket FROM solicitudes WHERE id_solicitud='+request)=='1' and sql('SELECT visible FROM resenas')=='1' and sql("SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema=DATABASE() AND index_name='ticket_unico'")=='2','Actualización v2 numera tickets y añade moderación conservando reseñas')
            pending=Browser(base)
            pending.post('registro','registro',nombre='Otra',apellido='Persona',correo='otra@netlinks.pa',password=PASSWORD,rol='PROFESIONAL',aprobacion='APROBADA')
            other=account('usuario_profesional','id_usuario_profesional','otra@netlinks.pa')
            ensure(account('usuario_profesional','aprobacion','otra@netlinks.pa')=='PENDIENTE','Autorregistro profesional queda pendiente')
            ensure('pendiente de aprobación' in pending.post('login','login',correo='otra@netlinks.pa',password=PASSWORD)[1],'Profesional pendiente no entra')
            admin.post('usuarios','aprobacion_profesional',id=other,aprobacion='APROBADA')
            pending.login('otra@netlinks.pa')
            ensure(pending.request('servicios',extra='&id='+service)[0]==403,'Profesional ajeno no edita ofertas')
            # Correo único en las tres tablas, incluidas altas concurrentes.
            guest.post('registro','registro',nombre='Duplicado',apellido='Cliente',correo='profesional@netlinks.pa',password=PASSWORD,rol='CLIENTE')
            ensure(sql("SELECT COUNT(*) FROM vista_usuarios WHERE correo='profesional@netlinks.pa'")=='1','Correo de profesional no puede repetirse en cliente')
            with ThreadPoolExecutor(max_workers=2) as pool:
                jobs=[pool.submit(Browser(base).post,'registro','registro',nombre='Correo',apellido='Concurrente',correo='race@netlinks.pa',password=PASSWORD,rol=role) for role in ['CLIENTE','PROFESIONAL']]
                for job in jobs: job.result()
            ensure(sql("SELECT COUNT(*) FROM vista_usuarios WHERE correo='race@netlinks.pa'")=='1','Altas simultáneas entre tipos no duplican correo')
            second=Browser(base)
            second.post('registro','registro',nombre='Segundo',apellido='Cliente',correo='segundo@netlinks.pa',password=PASSWORD,rol='CLIENTE')
            second.login('segundo@netlinks.pa'); secondid=account('usuario_cliente','id_usuario_cliente','segundo@netlinks.pa')
            slot2=sql('SELECT MAX(id_disponibilidad) FROM disponibilidad')
            with ThreadPoolExecutor(max_workers=2) as pool:
                jobs=[pool.submit(b.post,'detalle','reservar',extra='&id='+service,disponibilidad_id=slot2,notas='Último cupo') for b in [customer,second]]
                for job in jobs: job.result()
            ensure(sql('SELECT COUNT(*) FROM solicitudes WHERE id_disponibilidad='+slot2)=='1','Concurrencia conserva último cupo')
            winner=sql('SELECT id_usuario_cliente FROM solicitudes WHERE id_disponibilidad='+slot2)
            req2=sql('SELECT id_solicitud FROM solicitudes WHERE id_disponibilidad='+slot2)
            winnerbrowser=customer if winner=='1' else second
            for _ in range(2): winnerbrowser.post('solicitudes','estado_solicitud',id=req2,estado='CANCELADA')
            ensure(sql('SELECT cupos_disponibles FROM disponibilidad WHERE id_disponibilidad='+slot2)=='1','Cancelar devuelve cupo una sola vez')
            loser=second if winner=='1' else customer
            loser.post('detalle','reservar',extra='&id='+service,disponibilidad_id=slot2,notas='')
            ticket2=sql("SELECT id_solicitud FROM solicitudes WHERE id_disponibilidad="+slot2+" AND estado='PENDIENTE'")
            ensure(sql('SELECT numero_ticket FROM solicitudes WHERE id_solicitud='+ticket2)=='2','Los números de ticket no se reutilizan tras cancelar')
            ensure('#2' in pro.request('tickets',extra='&id='+slot2)[1] and pending.request('tickets',extra='&id='+slot2)[0]==403,'Tickets visibles solo para el dueño')
            pro.post('tickets','cupos_horario',extra='&id='+slot2,id=slot2,cupos='3')
            ensure(sql('SELECT CONCAT(cupos_total,"/",cupos_disponibles) FROM disponibilidad WHERE id_disponibilidad='+slot2)=='3/2','Ampliar cupos conserva los ocupados')
            pending.post('tickets','cupos_horario',extra='&id='+slot2,id=slot2,cupos='9')
            pro.post('tickets','cupos_horario',extra='&id='+slot2,id=slot2,cupos='1')
            pro.post('tickets','cupos_horario',extra='&id='+slot2,id=slot2,cupos='0')
            ensure(sql('SELECT cupos_total FROM disponibilidad WHERE id_disponibilidad='+slot2)=='1','Cupos: ajenos no cambian y nunca bajan de los ocupados')
            ensure(sql('SELECT cupos_disponibles FROM disponibilidad WHERE id_disponibilidad='+slot2)=='0','Reducir cupos al mínimo deja el horario lleno')
            pro.post('tickets','estado_solicitud',extra='&id='+slot2,id=ticket2,estado='ACEPTADA',volver='tickets')
            pro.post('tickets','estado_solicitud',extra='&id='+slot2,id=ticket2,estado='NO_ASISTIO',volver='tickets')
            ensure(sql('SELECT estado FROM solicitudes WHERE id_solicitud='+ticket2)=='ACEPTADA','No asistió solo cuando el horario ya empezó')
            sql("UPDATE disponibilidad SET fecha='2020-01-02' WHERE id_disponibilidad="+slot2)
            pro.post('tickets','estado_solicitud',extra='&id='+slot2,id=ticket2,estado='NO_ASISTIO',volver='tickets')
            ensure(sql('SELECT estado FROM solicitudes WHERE id_solicitud='+ticket2)=='NO_ASISTIO' and sql('SELECT cupos_disponibles FROM disponibilidad WHERE id_disponibilidad='+slot2)=='0','No asistió se registra sin liberar el cupo')
            pro.post('tickets','desactivar_horario',extra='&id='+slot,id=slot,volver='tickets')
            pro.post('tickets','reabrir_horario',extra='&id='+slot,id=slot)
            pro.post('tickets','desactivar_horario',extra='&id='+slot2,id=slot2,volver='tickets')
            pro.post('tickets','reabrir_horario',extra='&id='+slot2,id=slot2)
            ensure(sql('SELECT estado FROM disponibilidad WHERE id_disponibilidad='+slot)=='ACTIVO' and sql('SELECT estado FROM disponibilidad WHERE id_disponibilidad='+slot2)=='INACTIVO','Reabrir solo horarios futuros')
            # Notificaciones: cambios de cita al cliente, avisos y recordatorios al profesional.
            ensure(sql("SELECT COUNT(*) FROM notificaciones WHERE id_usuario_profesional=1 AND tipo='SOLICITUD' AND titulo LIKE 'Nueva solicitud%'")>='1','Profesional recibe aviso de nueva solicitud')
            ensure(sql("SELECT COUNT(*) FROM notificaciones WHERE id_usuario_cliente IS NOT NULL AND tipo='CITA' AND titulo LIKE 'Tu cita fue aceptada%'")>='1','Cliente recibe aviso cuando aceptan su cita')
            ensure(sql("SELECT COUNT(*) FROM notificaciones WHERE tipo='CITA' AND titulo LIKE 'Cita marcada como no asistida%'")=='1','Cliente recibe aviso de No asistió')
            ensure(sql("SELECT COUNT(*) FROM notificaciones WHERE id_usuario_cliente=1 AND tipo='RESENA'")>='1','Cliente recibe aviso de respuesta a su reseña')
            ensure(sql("SELECT COUNT(*) FROM notificaciones WHERE id_usuario_admin=1 AND tipo='CUENTA'")>='1','ADMIN recibe aviso de profesional pendiente')
            note=sql('SELECT MAX(id_notificacion) FROM notificaciones WHERE id_usuario_profesional=1')
            customer.post('notificaciones','abrir_notificacion',id=note)
            ensure(sql('SELECT leida FROM notificaciones WHERE id_notificacion='+note)=='0','Nadie abre avisos ajenos')
            pro.post('notificaciones','abrir_notificacion',id=note)
            ensure(sql('SELECT leida FROM notificaciones WHERE id_notificacion='+note)=='1','Abrir un aviso lo marca como leído')
            ensure('notif-count' in pro.request('panel')[1] and json.loads(pro.client.open(base+'/notifications.php').read())['ok'],'Campana y consulta periódica disponibles')
            try: guest.client.open(base+'/notifications.php'); raise AssertionError('Campana pública')
            except urllib.error.HTTPError as ex: ensure(ex.code==401,'Visitante no consulta notificaciones')
            pro.post('notificaciones','preferencias_notificacion',recordatorio='1',minutos='45',nueva_solicitud='1',cancelacion='1')
            ensure(sql('SELECT preferencias_notificacion IS NULL FROM usuario_profesional WHERE id_usuario_profesional=1')=='1','Anticipación inválida rechazada')
            pending.post('notificaciones','preferencias_notificacion',id_usuario_profesional='1',recordatorio='1',minutos='30',nueva_solicitud='1',cancelacion='1')
            ensure(sql('SELECT preferencias_notificacion IS NULL FROM usuario_profesional WHERE id_usuario_profesional=1')=='1','Otro profesional no cambia preferencias ajenas')
            admin.post('usuarios','preferencias_notificacion',id_usuario_profesional='1',recordatorio='1',minutos='60',nueva_solicitud='0',cancelacion='1')
            ensure('"nueva_solicitud":false' in sql('SELECT preferencias_notificacion FROM usuario_profesional WHERE id_usuario_profesional=1'),'ADMIN personaliza avisos del profesional')
            soon=sql("SET time_zone='-05:00'; INSERT INTO disponibilidad (id_servicio,fecha,hora_inicio,hora_fin,cupos_total,cupos_disponibles) VALUES ("+service+",DATE(NOW()+INTERVAL 30 MINUTE),TIME(NOW()+INTERVAL 30 MINUTE),ADDTIME(TIME(NOW()+INTERVAL 30 MINUTE),'00:30:00'),2,2); SELECT LAST_INSERT_ID()")
            before=sql("SELECT COUNT(*) FROM notificaciones WHERE id_usuario_profesional=1")
            customer.post('detalle','reservar',extra='&id='+service,disponibilidad_id=soon,notas='')
            ensure(sql("SELECT COUNT(*) FROM notificaciones WHERE id_usuario_profesional=1")==before,'Sin aviso de nueva solicitud si el profesional lo desactiva')
            soonreq=sql('SELECT id_solicitud FROM solicitudes WHERE id_disponibilidad='+soon)
            pro.post('tickets','estado_solicitud',extra='&id='+soon,id=soonreq,estado='ACEPTADA',volver='tickets')
            for _ in range(2): pro.request('panel')
            ensure(sql("SELECT COUNT(*) FROM notificaciones WHERE id_usuario_profesional=1 AND tipo='RECORDATORIO' AND clave LIKE 'recordatorio:"+soonreq+":%'")=='1','Recordatorio de cita próxima, una sola vez')
            cancelled=int(sql("SELECT COUNT(*) FROM notificaciones WHERE id_usuario_profesional=1 AND titulo='Cita cancelada por el cliente'"))
            customer.post('solicitudes','estado_solicitud',id=soonreq,estado='CANCELADA')
            ensure(int(sql("SELECT COUNT(*) FROM notificaciones WHERE id_usuario_profesional=1 AND titulo='Cita cancelada por el cliente'"))==cancelled+1,'Profesional recibe aviso de cancelación del cliente')
            for _ in range(3): Browser(base).post('login','login',correo='segundo@netlinks.pa',password='Incorrecta#2026!')
            ensure(account('usuario_cliente','intentos_fallidos','segundo@netlinks.pa')=='3','Tres intentos bloquean en la tabla del cliente')
            ensure('Usuario bloqueado' in Browser(base).post('login','login',correo='segundo@netlinks.pa',password=PASSWORD)[1],'Bloqueo impide login correcto')
            admin.post('usuarios','acceso_usuario',id=secondid,tipo_usuario='CLIENTE',operacion='desbloquear')
            second.login('segundo@netlinks.pa')
            ensure(account('usuario_cliente','intentos_fallidos','segundo@netlinks.pa')=='0','ADMIN desbloquea el tipo exacto')
            admin.post('usuarios','acceso_usuario',id='1',tipo_usuario='CLIENTE',operacion='bloquear')
            ensure(account('usuario_admin','bloqueado_hasta IS NULL','admin@netlinks.pa')=='1','Bloquear cliente ID 1 no bloquea ADMIN ID 1')
            sql('UPDATE usuario_cliente SET bloqueado_hasta=DATE_SUB(NOW(),INTERVAL 1 SECOND) WHERE id_usuario_cliente=1')
            customer.login('cliente@netlinks.pa')
            ensure(account('usuario_cliente','intentos_fallidos','cliente@netlinks.pa')=='0','Vencimiento reinicia intentos')
            # Cambio de tipo sin servicios/solicitudes conserva preferencias y bitácora.
            admin.post('usuarios','usuario',id=other,tipo_usuario='PROFESIONAL',nombre='Otra',apellido='Persona',correo='otra@netlinks.pa',rol='CLIENTE',estado='ACTIVO',password='',aprobacion='APROBADA')
            ensure(account('usuario_cliente','COUNT(*)','otra@netlinks.pa')=='1' and account('usuario_profesional','COUNT(*)','otra@netlinks.pa')=='0','Cambiar tipo mueve la cuenta sin duplicarla')
            admin.post('usuarios','usuario',id='1',tipo_usuario='PROFESIONAL',nombre='Andres',apellido='Sinclair',correo='profesional@netlinks.pa',rol='CLIENTE',estado='ACTIVO',password='')
            ensure(account('usuario_profesional','COUNT(*)','profesional@netlinks.pa')=='1','No cambia tipo de profesional con servicios')
            # Imágenes identificadas por tipo + ID.
            png=subprocess.check_output([args.php,'-r','$im=imagecreatetruecolor(80,60); imagepng($im); imagedestroy($im);'])
            customer.upload(png+b'<?php no_ejecutar(); ?>')
            photo=account('usuario_cliente','foto_perfil','cliente@netlinks.pa')
            ensure(bool(re.fullmatch(r'[a-f0-9]{48}\.jpg',photo)),'Foto cliente válida')
            image=guest.client.open(base+'/avatar.php?id=1&tipo=CLIENTE').read()
            ensure(image.startswith(b'\xff\xd8') and b'no_ejecutar' not in image,'Foto recodificada y servida desde el tipo correcto')
            dimensions=subprocess.check_output([args.php,'-r','$i=getimagesizefromstring(stream_get_contents(STDIN)); echo $i[0]."x".$i[1];'],input=image).decode()
            ensure(dimensions=='500x500','Servidor impone foto de perfil de 500 × 500')
            try: guest.client.open(base+'/avatar.php?id=1&tipo=ADMIN'); raise AssertionError('Avatar ajeno')
            except urllib.error.HTTPError as ex: ensure(ex.code==404,'ID repetido no entrega foto de otro tipo')
            customer.upload(b'<svg><script>alert(1)</script></svg>','vector.svg')
            ensure(account('usuario_cliente','foto_perfil','cliente@netlinks.pa')==photo,'SVG rechazado sin borrar foto anterior')
            customer.upload(png,token='incorrecto')
            ensure(account('usuario_cliente','foto_perfil','cliente@netlinks.pa')==photo,'CSRF de foto validado')
            customer.post('perfil','foto_perfil',eliminar='1')
            ensure(not (work/'avatars'/photo).exists(),'Eliminar foto retira solo el archivo propio')
            # Normalización de banner también sin depender de JavaScript.
            values=dict(action='servicio',id=service,titulo='Soporte Andrés',descripcion='Una atención personalizada',precio='25.00',categoria_id=category,estado='ACTIVO',icono='computer')
            pro.upload(png+b'<?php no_ejecutar(); ?>',page='servicios',field='banner',values=values)
            banner=sql('SELECT banner FROM servicios WHERE id_servicio='+service)
            ensure(bool(re.fullmatch(r'[a-f0-9]{48}\.jpg',banner)),'Banner con nombre aleatorio')
            bannerbytes=guest.client.open(base+'/service-banner.php?id='+service).read()
            size=subprocess.check_output([args.php,'-r','$i=getimagesizefromstring(stream_get_contents(STDIN)); echo $i[0]."x".$i[1];'],input=bannerbytes).decode()
            ensure(size=='1500x800' and b'no_ejecutar' not in bannerbytes,'Servidor normaliza banner a 1500 × 800 y descarta contenido agregado')
            ensure('service-banner.php?' in guest.request()[1] and 'has-banner' in guest.request('detalle',extra='&id='+service)[1],'Banner aparece en catálogo y detalle')
            pro.upload(b'<svg><script>bad()</script></svg>',page='servicios',field='banner',values=values)
            ensure(sql('SELECT banner FROM servicios WHERE id_servicio='+service)==banner,'Banner SVG rechazado sin perder el anterior')
            files=set((work/'banners').iterdir())
            pro.upload(png,page='servicios',field='banner',values=values|{'categoria_id':'999999'})
            ensure(set((work/'banners').iterdir())==files,'Fallo al guardar retira el banner nuevo')
            customer.upload(png,page='perfil',field='banner',values=values)
            ensure(set((work/'banners').iterdir())==files,'Cliente no puede subir un banner de servicio')
            pro.upload(png,token='invalido',page='servicios',field='banner',values=values)
            ensure(set((work/'banners').iterdir())==files,'Banner protegido contra CSRF')
            pro.post('servicios','servicio',**{k:v for k,v in values.items() if k!='action'})
            ensure(sql('SELECT banner FROM servicios WHERE id_servicio='+service)==banner,'Editar texto conserva el banner existente')
            pro.post('servicios','servicio',**({k:v for k,v in values.items() if k!='action'}|{'estado':'INACTIVO'}))
            try: guest.client.open(base+'/service-banner.php?id='+service); raise AssertionError('Banner privado')
            except urllib.error.HTTPError as ex: ensure(ex.code==404,'Banner de oferta inactiva no es público')
            ensure(pro.client.open(base+'/service-banner.php?id='+service).status==200,'Propietario puede ver su banner inactivo')
            pro.post('servicios','servicio',**({k:v for k,v in values.items() if k!='action'}|{'eliminar_banner':'1'}))
            ensure(not (work/'banners'/banner).exists() and sql('SELECT banner IS NULL FROM servicios WHERE id_servicio='+service)=='1','Quitar banner limpia archivo y vuelve al icono')
            # Baja lógica explícita de categorías y cuentas (D del CRUD), solo ADMIN.
            customer.post('perfil','estado_categoria',id=category,estado='INACTIVO')
            ensure(sql('SELECT estado FROM categorias WHERE id_categoria='+category)=='ACTIVO','Cliente no puede desactivar categorías')
            admin.post('categorias','estado_categoria',id=category,estado='INACTIVO')
            ensure(sql('SELECT estado FROM categorias WHERE id_categoria='+category)=='INACTIVO' and 'Mantenimiento' not in guest.request()[1],'ADMIN desactiva categoría y sale del catálogo')
            admin.post('categorias','estado_categoria',id=category,estado='ACTIVO')
            ensure(sql('SELECT estado FROM categorias WHERE id_categoria='+category)=='ACTIVO','ADMIN reactiva categoría')
            pro.post('servicios','estado_usuario',id=secondid,tipo_usuario='CLIENTE',estado='INACTIVO')
            ensure(account('usuario_cliente','estado','segundo@netlinks.pa')=='ACTIVO','Profesional no puede desactivar cuentas')
            admin.post('usuarios','estado_usuario',id=secondid,tipo_usuario='CLIENTE',estado='INACTIVO')
            ensure(account('usuario_cliente','estado','segundo@netlinks.pa')=='INACTIVO' and 'value="login"' in second.request('panel')[1],'Desactivar cuenta invalida su sesión abierta')
            admin.post('usuarios','estado_usuario',id=secondid,tipo_usuario='CLIENTE',estado='ACTIVO')
            ensure(account('usuario_cliente','estado','segundo@netlinks.pa')=='ACTIVO','ADMIN reactiva la cuenta')
            admin.post('usuarios','estado_usuario',id='1',tipo_usuario='ADMIN',estado='INACTIVO')
            ensure(account('usuario_admin','estado','admin@netlinks.pa')=='ACTIVO','ADMIN no puede desactivarse a sí mismo')
            ensure(guest.request('catalogo',extra='&pagina=2&q=%27%20OR%201%3D1%20--')[0]==200 and admin.request('reportes',extra='&pagina=2')[0]==200,'Paginación con LIMIT/OFFSET ligados y búsqueda con inyección inofensiva')
            ensure(admin.request('reportes')[0]==200 and 'Bitácora' in admin.request('reportes')[1],'Reportes y bitácora con tres actores')
            # Reinstalar no cambia ninguna fila.
            before={t:sql(f'SELECT * FROM {t} ORDER BY 1') for t in TABLES}
            run('install-local.php',payload);run('create-demo.php');run('migrate-demo.php')
            ensure(all(sql(f'SELECT * FROM {t} ORDER BY 1')==rows for t,rows in before.items()),'Reinstalación v2 idempotente')
            if args.browser:
                # Una cuenta pendiente fija para las capturas de Gestión de Usuarios.
                sql("UPDATE usuario_profesional SET aprobacion='APROBADA'")
                pending2=Browser(base)
                pending2.post('registro','registro',nombre='Pendiente',apellido='Demo',correo='pendiente@netlinks.pa',password=PASSWORD,rol='PROFESIONAL')
                subprocess.run(['node',str(ROOT/'tests/browser.cjs'),base,args.screenshots or str(work/'screenshots'),'admin'],check=True,env={**env,'CHROMIUM_PATH':shutil.which('chromium') or '','TEST_ADMIN_EMAIL':'admin@netlinks.pa','TEST_ADMIN_PASSWORD':PASSWORD})
                ensure(True,'Navegador ADMIN y formularios actualizados')
                subprocess.run(['node',str(ROOT/'tests/browser.cjs'),base,args.screenshots or str(work/'screenshots'),'professional'],check=True,env={**env,'CHROMIUM_PATH':shutil.which('chromium') or '','TEST_PRO_PASSWORD':PASSWORD})
                ensure(True,'Navegador profesional: banners, recortes y vista previa')
            # Modelo v1 desechable con historial real y IDs conservados.
            legacy='netlinks_legacy_test'
            sql(f'CREATE DATABASE {legacy} CHARACTER SET utf8mb4',database=None)
            sql((ROOT/'tests/fixtures/schema-v1.sql').read_text(),legacy)
            passwordhash=account('usuario_profesional','password_hash','profesional@netlinks.pa')
            sql("INSERT INTO usuarios (id,rol_id,nombre,apellido,correo,password_hash) VALUES "
                f"(5,1,'Admin','Anterior','admin@netlinks.pa','{passwordhash}'),"
                f"(6,2,'Valeria','Mendoza','profesional@netlinks.pa','{passwordhash}'),"
                f"(7,3,'Diego','Torres','cliente@netlinks.pa','{passwordhash}');"
                "INSERT INTO categorias VALUES (10,'Categoría anterior','Descripción','ACTIVO');"
                "INSERT INTO servicios VALUES (20,5,10,'Oferta anterior','No perder',35,'ACTIVO','2026-01-01 10:00:00','paw');"
                "INSERT INTO disponibilidad VALUES (30,20,'2099-01-01','09:00','10:00',3,2,'ACTIVO');"
                "INSERT INTO solicitudes VALUES (40,7,30,'COMPLETADA','Historial','2026-01-01 10:00:00');"
                "INSERT INTO resenas VALUES (50,40,5,'Reseña anterior','2026-01-01 10:00:00');"
                "INSERT INTO bitacora VALUES (60,6,'PRUEBA','Historial anterior','2026-01-01 10:00:00');",legacy)
            lp=json.dumps(config|{'DB_NAME':legacy}).encode()
            fail=json.loads(run('install-local.php',lp,legacy,False))
            ensure(not fail['ok'] and sql('SELECT COUNT(*) FROM usuarios',legacy)=='3','Preflight rechaza servicio de ADMIN sin alterar originales')
            sql('UPDATE servicios SET profesional_id=6 WHERE id=20',legacy)
            # Una copia de trabajo ajena/incompleta no se sobreescribe en un reintento.
            subprocess.run([args.php,'-r',"require 'app/bootstrap.php'; require 'app/schema.php'; db()->exec(schema_sql('migracion_v2_',false)); db()->exec(\"INSERT INTO migracion_v2_usuario_admin (id_usuario_admin,nombre,apellido,correo,password_hash) VALUES (99,'Temporal','Distinto','staging@example.test','no-login')\");"],cwd=ROOT,env={**env,'DB_NAME':legacy},check=True)
            rejected=json.loads(run('install-local.php',lp,legacy,False))
            ensure(not rejected['ok'] and sql('SELECT id_usuario_admin FROM migracion_v2_usuario_admin',legacy)=='99','Staging distinto no se sobrescribe ni se publica')
            ensure(sql("SELECT COUNT(*) FROM information_schema.triggers WHERE trigger_schema=DATABASE() AND trigger_name LIKE 'nl_v2_freeze_%'",legacy)=='0','Una migración rechazada retira sus propios bloqueos de escritura')
            sql('DELETE FROM migracion_v2_usuario_admin WHERE id_usuario_admin=99',legacy)
            photo='f'*48+'.jpg'
            (work/'avatars'/photo).write_bytes(image)
            sql("UPDATE usuarios SET password_temporal=1, intentos_fallidos=2, tema_preferencias='{\"preset\":\"vino-oscuro\"}', mostrar_demos=0, foto_perfil='"+photo+"' WHERE id=6",legacy)
            result=json.loads(run('install-local.php',lp,legacy))
            ensure(result['state']=='migrated','Migración completa v1 a tres tablas independientes')
            ensure(sql('SELECT password_hash FROM usuario_profesional WHERE id_usuario_profesional=6',legacy)==passwordhash,'Migración conserva hash e ID del profesional')
            ensure(sql('SELECT id_usuario_profesional FROM servicios WHERE id_servicio=20',legacy)=='6','Migración conserva propietario del servicio')
            ensure(sql('SELECT id_usuario_cliente FROM solicitudes WHERE id_solicitud=40',legacy)=='7','Migración conserva cliente y solicitud')
            ensure(sql('SELECT comentario FROM resenas WHERE id_resena=50',legacy)=='Reseña anterior','Migración conserva reseñas')
            ensure(sql('SELECT id_usuario_profesional FROM bitacora WHERE id_bitacora=60',legacy)=='6','Bitácora migrada al actor correcto')
            ensure(sql('SELECT CONCAT(password_temporal,\":\",intentos_fallidos,\":\",mostrar_demos) FROM usuario_profesional WHERE id_usuario_profesional=6',legacy)=='1:2:0','Migración conserva seguridad y visibilidad de demos')
            ensure(sql('SELECT foto_perfil FROM usuario_profesional WHERE id_usuario_profesional=6',legacy)==photo and (work/'avatars'/photo).read_bytes()==image,'Migración conserva nombre y bytes de la foto')
            try:
                sql("UPDATE respaldo_v1_usuarios SET nombre='No debe cambiar' WHERE id=6",legacy)
                raise AssertionError('El respaldo debe quedar protegido contra escrituras')
            except subprocess.CalledProcessError:
                ensure(sql('SELECT nombre FROM respaldo_v1_usuarios WHERE id=6',legacy)=='Valeria','Respaldo original protegido contra modificaciones')
            ensure(sql("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name LIKE 'respaldo_v1_%'",legacy)=='8','Originales conservados en ocho tablas de respaldo')
            ensure(sql("SELECT COUNT(*) FROM information_schema.key_column_usage WHERE table_schema=DATABASE() AND table_name NOT LIKE 'respaldo_v1_%' AND referenced_table_name IS NOT NULL AND column_name<>referenced_column_name",legacy)=='0','FK nuevas coherentes también después de migrar')
            rows={t:sql(f'SELECT * FROM {t} ORDER BY 1',legacy) for t in TABLES}
            ensure(json.loads(run('install-local.php',lp,legacy))['state']=='existing','Repetir migración reconoce modelo nuevo')
            ensure(all(sql(f'SELECT * FROM {t} ORDER BY 1',legacy)==v for t,v in rows.items()),'Segunda instalación conserva historial migrado')
            run('migrate-demo.php',database=legacy)
            ensure(sql('SELECT nombre FROM usuario_cliente WHERE id_usuario_cliente=7',legacy)=='Giovani','Renombrado demo compatible con modelo nuevo')
            print(f'\n{count} comprobaciones integrales correctas. Datos aislados.',flush=True)
        except Exception:
            log.flush(); print('\nPHP:\n'+(work/'php.log').read_text()[-6000:]);raise
        finally:
            if php:
                os.killpg(php.pid,signal.SIGTERM);php.wait(timeout=10)
            mysql.terminate();mysql.wait(timeout=20);log.close()

if __name__=='__main__': main()
