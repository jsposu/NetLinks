# NetLinks · Portal de servicios profesionales

Plantilla funcional basada en `NetLinks-Entregable1.pptx`. PHP 8.2+, HTML, CSS, JavaScript básico y MySQL/MariaDB de XAMPP. Sin Composer, frameworks ni dependencias web externas.

## Instalar en XAMPP

1. Inicia **Apache y MySQL** en XAMPP.
2. Abre una terminal **en esta carpeta**, fuera de `htdocs/NetLinks`.
3. Ejecuta:

```bash
# Windows
python instalar.py

# Linux / macOS
python3 instalar.py

# Ruta alternativa, si es necesario
python3 instalar.py --xampp /opt/lampp --no-browser
```

El instalador pide confirmación, crea la base `netlinks` si no existe, prepara las ocho tablas y copia la página a `htdocs/NetLinks`. Si no tienes permisos de escritura, usa una terminal de administrador o `sudo python3 instalar.py` en Linux. No es necesario instalar paquetes de Python (3.9+).

Abre **http://localhost/NetLinks/public/**. Si Apache usa otro puerto, añádelo al enlace.

### Cuentas de demostración local

Se crean **solo cuando la base está vacía**, junto con cinco categorías, seis servicios y horarios para los siguientes tres días. **No son cuentas para producción.**

| Rol | Correo | Contraseña temporal |
| --- | --- | --- |
| ADMIN | `admin@netlinks.pa` | `Admin#NetLinks2026!` |
| PROFESIONAL | `profesional@netlinks.pa` | `Pro#NetLinks2026!` |
| CLIENTE | `cliente@netlinks.pa` | `Cliente#NetLinks2026!` |

**Cambio obligatorio al primer ingreso:** estas claves son públicas y solo sirven para la demostración local. Mientras la contraseña sea temporal, únicamente puedes cambiarla desde Perfil o cerrar sesión; no puedes operar el catálogo ni los módulos, aunque envíes un POST directo. La nueva contraseña debe ser diferente. El instalador no restablece una clave personalizada.

**Política para todas las contraseñas nuevas:** al menos **14 caracteres**, **1 mayúscula**, **1 minúscula**, **1 número** y **1 carácter especial** (un espacio no cuenta). Máximo **72 bytes**, por el límite de bcrypt. Se valida en PHP y en los formularios de registro, administración y cambio de clave. Las contraseñas se almacenan con hash, nunca en texto plano.

Los horarios demo no se renuevan en cada actualización; agrega otros desde la cuenta profesional cuando venzan. El dominio `@netlinks.pa` identifica las cuentas de ejemplo; no se envía correo ni se acredita propiedad de ese dominio.

## Actualizar sin perder registros

Modifica los archivos de **esta carpeta de trabajo** y vuelve a ejecutar `instalar.py`. No edites únicamente la copia de `htdocs`, porque el instalador reemplaza el código allí.

- **Código:** se reemplaza por la versión de la carpeta de trabajo.
- **`.env` del destino:** se conserva, incluidos usuario, contraseña y nombre de base existentes.
- **Base:** usa `CREATE DATABASE IF NOT EXISTS` / `CREATE TABLE IF NOT EXISTS`. Añade `usuarios.password_temporal` si falta mediante una migración aditiva explícita; no borra filas ni tablas.
- **Demo:** no repone usuarios existentes. Como excepción de esta actualización, `bin/migrate-demo.php` cambia los tres correos demo antiguos de `@netlinks.test` a `@netlinks.pa`, conservando IDs, roles, estados e historial. Solo sustituye la contraseña pública original `NetLinks2026!` por la temporal correspondiente; si la contraseña ya fue personalizada, la conserva. Un conflicto con un correo de destino existente cancela la migración, sin sobrescribir cuentas. Repetirla no modifica de nuevo los datos.
- **Respaldo:** no genera uno automáticamente. Haz una exportación en phpMyAdmin antes de cambios importantes.

Esto actualiza archivos, prepara tablas faltantes y aplica únicamente la migración explícita anterior; no convierte arbitrariamente estructuras antiguas. Para cambiar el modelo más adelante, escribe otra migración SQL aditiva y explícita. Una base previa de otro proyecto no es compatible: usa una base nueva con nombre distinto, nunca borres la anterior para instalar.

El script original apuntaba a `Parcial2DesarrolloWeb` y `bookgo_lite`; ahora usa `NetLinks` y `netlinks`. No se mueve ni modifica la carpeta del proyecto anterior.

## Instalación manual / trabajar directamente aquí

1. Crea una base vacía `netlinks` en phpMyAdmin, selecciona esa base e importa `database/schema.sql`.
2. Copia `.env.example` como `.env` y ajusta tus credenciales. No lo publiques.
3. Crea los datos locales y comprueba la instalación:

```bash
# Linux con XAMPP (Windows: C:\xampp\php\php.exe)
/opt/lampp/bin/php bin/create-demo.php
/opt/lampp/bin/php bin/check-install.php

# Servidor de desarrollo opcional, con MySQL de XAMPP iniciado
/opt/lampp/bin/php -S 127.0.0.1:8080 -t public
```

Visita `http://127.0.0.1:8080/`. Este servidor solo sirve `public/`, no la carpeta completa. No lo uses para producción.

También puedes crear la base por consola sin copiar la web:

```bash
echo '{"DB_HOST":"127.0.0.1","DB_PORT":"3306","DB_NAME":"netlinks","DB_USER":"root","DB_PASSWORD":""}' | /opt/lampp/bin/php bin/install-local.php
```

Si actualizas manualmente una instalación anterior, ejecuta primero ese comando con tus credenciales para añadir el campo de contraseña temporal y después `/opt/lampp/bin/php bin/migrate-demo.php`. No basta con reimportar `schema.sql`, porque `CREATE TABLE IF NOT EXISTS` no añade columnas a tablas existentes. Las contraseñas personalizadas de usuarios existentes no se invalidan; la nueva política se exige al crear o cambiar una clave.

Para una base sin demostraciones, importa el esquema y ejecuta `bin/create-admin.php`. Recibe un JSON por entrada estándar con `correo` y `password`. Puedes introducirlo sin guardar la clave en el historial:

```bash
python3 -c 'import getpass,json,subprocess; p={"correo":input("Correo: "),"password":getpass.getpass("Clave: ")}; subprocess.run(["/opt/lampp/bin/php","bin/create-admin.php"],input=json.dumps(p).encode(),check=True)'
```

Si usas esta modalidad manual, no ejecutes `create-demo.php` antes de crear tu administrador. Las variables de entorno `DB_*` tienen prioridad sobre `.env`.

## Dónde cambiar cada cosa

```text
app/
  bootstrap.php       Configuración, conexión, sesión, permisos y utilidades
  actions.php         Acciones POST y reglas de negocio
bin/                  Instalación y creación de cuentas por consola
database/schema.sql   Las ocho tablas y los tres roles
public/
  index.php           Rutas y control de acceso a páginas
  assets/css/styles.css  Diseño; paleta en :root; reglas para móvil al final
  assets/js/app.js     Menú móvil y confirmaciones
views/
  layout.php          Encabezado, navegación y pie comunes
  catalogo.php        Portada, búsqueda, filtros y tarjetas
  detalle.php         Servicio, disponibilidad y reseñas
  login.php / registro.php
  panel.php / perfil.php / solicitudes.php
  servicios.php / horarios.php / usuarios.php / categorias.php / reportes.php
docs/REQUISITOS.md    Correspondencia con el PPT y decisiones de alcance
security/SEGURIDAD.md Controles y límites de seguridad
tests/                Pruebas automáticas y guía manual
instalar.py           Copia/actualiza el proyecto en XAMPP sin borrar datos
```

Empieza por los textos en `views/`, luego las variables de color y medidas en `styles.css`. Los gráficos son CSS y caracteres tipográficos locales; no dependen de bancos de imágenes ni de conexión a Internet. Los nombres e iniciales de la portada son elementos de la plantilla, no testimonios reales.

### Base de datos

`roles → usuarios → servicios → disponibilidad → solicitudes → resenas`, además de `categorias → servicios`, `usuarios → solicitudes` (cliente) y `usuarios → bitacora`. Hay claves foráneas, correo/categoría únicos y una reseña por solicitud. Motor InnoDB y codificación `utf8mb4`.

El cliente reserva bajo transacción y bloqueo del horario. Solo el cliente dueño puede cancelar su solicitud; el profesional dueño o ADMIN la acepta, completa o cancela. Cancelar devuelve un cupo una sola vez. Las reseñas solo las crea el cliente de una atención completada.

## Comprobar y probar

```bash
python3 tests/run.py

# Prueba integral opcional: requiere MariaDB de sistema (no inicia ni altera XAMPP).
# Crea un servidor y datos desechables dentro de /tmp/opencode.
python3 tests/integration.py --php /opt/lampp/bin/php
```

Casos manuales: `tests/PRUEBAS.md`. El proyecto no incluye una auditoría profesional de seguridad; consulta `security/SEGURIDAD.md` antes de publicarlo.

## Problemas frecuentes

- **No conecta:** inicia MySQL; revisa `DB_PORT`, usuario y contraseña. En XAMPP suele usarse `root` con clave vacía solo en local.
- **Puerto ocupado:** ajusta el puerto de MySQL y la configuración de destino. El instalador lee el `.env` de `htdocs/NetLinks`; la modalidad manual lee el de esta carpeta.
- **404:** revisa la ruta `NetLinks/public/` y que Apache esté iniciado.
- **Falta extensión:** habilita `pdo_mysql` y `mbstring` en PHP de XAMPP.
- **No copia archivos:** revisa permisos de `htdocs`. El instalador no sustituye una carpeta que no reconoce como NetLinks.
- **Error tras cambiar tablas:** el instalador conserva estructuras existentes; aplica la migración correspondiente y revisa el registro de Apache/PHP.
