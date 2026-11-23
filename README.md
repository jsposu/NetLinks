# NetLinks · Portal de servicios profesionales

Plantilla funcional basada en `NetLinks-Entregable1.pptx`. PHP 8.2+, HTML, CSS, JavaScript básico y MySQL/MariaDB de XAMPP. Sin Composer, frameworks ni dependencias web externas.

## Apariencia personalizable

Abre **Ajustes** (icono de controles en el encabezado) o `?page=ajustes`. Incluye **tres temas claros y tres oscuros**, además de una paleta personalizada:

| Familia | Claro | Oscuro |
| --- | --- | --- |
| Vino | Vino claro (paleta original del PPT) | Vino oscuro |
| Bosque | Bosque claro | Bosque oscuro |
| Océano | Océano claro | Océano oscuro |

Puedes elegir los colores de botones/enlaces, fondo, tarjetas, texto y destacados, con vista previa inmediata, aviso de contraste y botón para restablecer Vino claro. Las preferencias antiguas Papel, Medianoche y Lavanda se interpretan como Vino claro, Vino oscuro y Bosque claro, respectivamente; las paletas personalizadas se conservan.

- **Con sesión:** pulsa **Guardar apariencia**; las preferencias se guardan en tu cuenta y se recuperan al iniciar sesión en otros dispositivos.
- **Como visitante:** pulsa **Guardar apariencia**; se conserva en este navegador mediante `localStorage`, independiente de las cuentas.
- La vista previa no cambia a otros usuarios. Navegar sin guardar descarta los cambios de la vista previa.
- El tema Vino conserva la paleta del PPT. El diseño ahora es más minimalista: menos adornos, tarjetas limpias e iconos SVG grandes. Los iconos son locales y no requieren librerías externas.

## Gestión de Usuarios y seguridad de acceso

En **Gestión de Usuarios**, ADMIN puede crear/editar/desactivar cuentas, aprobar o rechazar profesionales y gestionar bloqueos. La lista se llama **Usuarios** y permite filtrar **Todos / Pendientes / Bloqueados**.

- **Registro profesional:** crea una solicitud en estado **PENDIENTE**. No permite iniciar sesión, publicar ni realizar acciones hasta que el administrador pulse **Aprobar** o cambie la aprobación desde **Editar**. El administrador también puede rechazarla o volver a dejarla pendiente.
- **Clientes:** pueden registrarse y entrar sin aprobación. Los profesionales creados directamente por el administrador pueden quedar aprobados de inmediato.
- **Cuentas existentes:** la migración las conserva aprobadas para no bloquear a profesionales que ya usaban el sistema. La aprobación se aplica a los registros profesionales nuevos.
- **Tres fallos consecutivos de login:** bloquean esa cuenta por **15 minutos desde el tercer fallo**. El contador es persistente por usuario en MySQL: cambiar de navegador, cookies o sesión no lo evita. Los intentos durante el bloqueo no extienden el plazo.
- **Desbloqueo:** puede esperar los 15 minutos y volver a entrar, o contactar al administrador. Desde Gestión de Usuarios, ADMIN puede **Desbloquear / reiniciar intentos** o **Bloquear 15 minutos**. Un inicio correcto reinicia los intentos. No requiere un cron para desbloquear al vencer el plazo.
- **Controles independientes:** desbloquear no aprueba una cuenta pendiente, no reactiva una cuenta inactiva ni restablece contraseñas. El bloqueo o la retirada de aprobación también impiden usar sesiones abiertas en la siguiente petición.

### Tipografía estilo Apple

Toda la interfaz, incluidos títulos, tablas y formularios, usa la misma pila de fuentes de sistema: `-apple-system`, `BlinkMacSystemFont`, `SF Pro Text`, `SF Pro Display`, `Helvetica Neue`, `Segoe UI`, Arial y sans-serif. En dispositivos Apple se usa San Francisco cuando está disponible; en Linux/Windows se usa una alternativa local. No se descarga ni redistribuye la fuente propietaria de Apple.

## Categorías, iconos y foto de perfil

### Crear categorías al publicar

En **Mis servicios**, selecciona **Crear una categoría nueva** o abre **Agregar categoría** debajo del selector. Escribe su nombre y guarda el servicio: la categoría y la oferta se guardan en la misma transacción. Si el nombre ya existe activo, se reutiliza sin duplicarlo. Si está desactivado, debe reactivarlo ADMIN; el profesional no puede editar ni desactivar categorías ajenas desde este formulario.

El selector ofrece **45 iconos SVG locales** de distintas profesiones. No muestra descripciones debajo; conserva etiquetas accesibles para lectores de pantalla y un nombre al pasar el cursor. No se admite subir SVG o HTML arbitrario como icono.

### Fotos para clientes, profesionales y ADMIN

Abre **Mi perfil → Tu foto de perfil** para subir, reemplazar o eliminar la imagen. Se muestra en el encabezado, junto al profesional en el catálogo/detalle y en Gestión de Usuarios. Sin foto se muestran las iniciales.

- Formatos admitidos: **JPG, PNG y WebP**.
- Límite: **2 MB**, dimensiones máximas **4096 × 4096** y **12 megapíxeles**.
- Se recorta al centro y se recodifica como **JPEG de 512 × 512**, descartando metadatos y contenido añadido al archivo original. No se aceptan SVG ni GIF.
- La foto se comparte públicamente junto a tu usuario y tus servicios; utiliza una imagen apropiada para ese fin.
- Se almacena fuera de `public/`, en **`storage/avatars/`**, con nombre aleatorio. Solo `public/avatar.php` entrega las imágenes verificadas de cuentas activas/aprobadas; no acepta rutas de archivo del usuario.
- Las fotos **no se copian desde la carpeta de trabajo, no se suben a Git y no se sobrescriben al reinstalar**. Al reemplazar o eliminar una foto se retira únicamente el archivo anterior de esa cuenta.

Se requieren las extensiones PHP **GD** y **fileinfo** (incluidas normalmente en XAMPP). Apache necesita permisos de escritura en `storage/avatars/`. En instalaciones Unix elevadas, el instalador intenta asignar el grupo definido en `etc/httpd.conf`, sin habilitar permisos de escritura para todos. En instalación manual, configura esos permisos para el usuario/grupo de Apache.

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

Las tres cuentas base se crean **solo cuando la base está vacía**. **No son cuentas para producción.** Henry, Paul y Omar son únicamente ejemplos visuales: no tienen cuentas, correos de acceso ni contraseñas.

| Rol | Nombre | Correo | Contraseña temporal |
| --- | --- | --- | --- |
| ADMIN | Administración NetLinks | `admin@netlinks.pa` | `Admin#NetLinks2026!` |
| PROFESIONAL | Andres Sinclair | `profesional@netlinks.pa` | `Pro#NetLinks2026!` |
| CLIENTE | Giovani Sanchez | `cliente@netlinks.pa` | `Cliente#NetLinks2026!` |

**Cambio obligatorio al primer ingreso:** estas claves son públicas y solo sirven para la demostración local. Mientras la contraseña sea temporal, únicamente puedes cambiarla desde Perfil o cerrar sesión; no puedes operar el catálogo ni los módulos, aunque envíes un POST directo. La nueva contraseña debe ser diferente. El instalador no restablece una clave personalizada.

**Política para todas las contraseñas nuevas:** al menos **14 caracteres**, **1 mayúscula**, **1 minúscula**, **1 número** y **1 carácter especial** (un espacio no cuenta). Máximo **72 bytes**, por el límite de bcrypt. Se valida en PHP y en los formularios de registro, administración y cambio de clave. Las contraseñas se almacenan con hash, nunca en texto plano.

Define los horarios de tus ofertas desde tu cuenta profesional; los ejemplos visuales no generan horarios. El dominio `@netlinks.pa` identifica las tres cuentas base de demostración; no se envía correo ni se acredita propiedad de ese dominio.

### Tres ejemplos visuales, sin usuarios

El catálogo y **Mis servicios** muestran estas tres tarjetas separadas de las ofertas reales:

| Profesional | Oferta inicial | Precio de ejemplo |
| --- | --- | --- |
| Henry Ramirez | Diagnóstico y soporte de computadoras | $30 |
| Paul Zerpa | Traducción de español a inglés | $25 |
| Omar Herrera | Consultoría de redes sociales para veterinarias y mascotas | $45 |

Son demostraciones de presentación: **no son servicios publicados, no tienen horarios ni admiten reservas, y no crean usuarios en la base**. El profesional entra con **su propia cuenta** y puede:

- Pulsar **Quitar todos los ejemplos** para retirarlos de su vista (catálogo y Mis servicios); la preferencia se guarda en su cuenta. Puede volver a mostrarlos con **Mostrar ejemplos de nuevo**. No afecta a otros usuarios ni elimina servicios reales.
- Pulsar **Usar como plantilla** para copiar un ejemplo a un **borrador** con su propio nombre, sin publicar ni guardar nada automáticamente.
- Adaptar título, descripción, alcance, precio, categoría e icono, y después pulsar **Publicar servicio**. Solo entonces se crea una oferta propia y real.
- Editar sus ofertas publicadas, agregar otras independientes y definir horarios. ADMIN supervisa globalmente; otros profesionales no pueden modificar ofertas ajenas.

Los ejemplos se definen en `app/professional-templates.php`.

## Actualizar sin perder registros

Modifica los archivos de **esta carpeta de trabajo** y vuelve a ejecutar `instalar.py`. No edites únicamente la copia de `htdocs`, porque el instalador reemplaza el código allí.

- **Código:** se reemplaza por la versión de la carpeta de trabajo.
- **`.env` del destino:** se conserva, incluidos usuario, contraseña y nombre de base existentes.
- **Base:** usa `CREATE DATABASE IF NOT EXISTS` / `CREATE TABLE IF NOT EXISTS`. Añade `usuarios.password_temporal`, `usuarios.tema_preferencias`, `usuarios.mostrar_demos` y `servicios.icono` si faltan mediante migraciones aditivas explícitas; no borra filas ni tablas.
- **Acceso y aprobación:** añade `usuarios.aprobacion`, `usuarios.intentos_fallidos` y `usuarios.bloqueado_hasta` si faltan, conservando las cuentas anteriores aprobadas. Reinstalar no reinicia bloqueos o contadores existentes.
- **Fotos:** añade `usuarios.foto_perfil` si falta y conserva los archivos existentes de `storage/avatars/`.
- **Demo:** no repone usuarios existentes. Como excepción de esta actualización, `bin/migrate-demo.php` cambia los tres correos demo antiguos de `@netlinks.test` a `@netlinks.pa`, conservando IDs, roles, estados e historial. Solo sustituye la contraseña pública original `NetLinks2026!` por la temporal correspondiente; si la contraseña ya fue personalizada, la conserva. Un conflicto con un correo de destino existente cancela la migración, sin sobrescribir cuentas. Repetirla no modifica de nuevo los datos.
- **Nombres demo:** el mismo script cambia Diego Torres por Giovani Sanchez y Valeria Mendoza por Andres Sinclair, únicamente si la cuenta demo aún conserva el nombre original. Si ya personalizaste un nombre, no lo sobrescribe; puedes editarlo en Gestión de Usuarios. No cambia correos, contraseñas, estados ni historial al renombrar.
- **Ejemplos visuales:** no insertan registros ni restablecen ofertas. Se conserva la preferencia personal de ocultarlos. Si instalaste la primera versión, sus servicios anteriores siguen presentes: no se eliminan automáticamente.
- **Respaldo:** no genera uno automáticamente. Haz una exportación en phpMyAdmin y respalda `storage/avatars/` antes de cambios importantes.

Esto actualiza archivos, prepara tablas faltantes y aplica únicamente las migraciones explícitas anteriores; no convierte arbitrariamente estructuras antiguas. Para cambiar el modelo más adelante, escribe otra migración SQL aditiva y explícita. Una base previa de otro proyecto no es compatible: usa una base nueva con nombre distinto, nunca borres la anterior para instalar.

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

Si actualizas manualmente una instalación anterior, ejecuta primero ese comando con tus credenciales para añadir las columnas de contraseña temporal, apariencia, iconos, aprobación, bloqueo y foto de perfil, y después:

```bash
/opt/lampp/bin/php bin/migrate-demo.php
/opt/lampp/bin/php bin/check-install.php
```

No basta con reimportar `schema.sql`, porque `CREATE TABLE IF NOT EXISTS` no añade columnas a tablas existentes. Las contraseñas personalizadas de usuarios existentes no se invalidan; la nueva política se exige al crear o cambiar una clave.

Para una base sin demostraciones, importa el esquema y ejecuta `bin/create-admin.php`. Recibe un JSON por entrada estándar con `correo` y `password`. Puedes introducirlo sin guardar la clave en el historial:

```bash
python3 -c 'import getpass,json,subprocess; p={"correo":input("Correo: "),"password":getpass.getpass("Clave: ")}; subprocess.run(["/opt/lampp/bin/php","bin/create-admin.php"],input=json.dumps(p).encode(),check=True)'
```

Si usas esta modalidad manual, no ejecutes `create-demo.php` antes de crear tu administrador. Las variables de entorno `DB_*` tienen prioridad sobre `.env`.

## Dónde cambiar cada cosa

```text
app/
  bootstrap.php       Configuración, conexión, sesión, permisos y utilidades
  auth.php            Login transaccional, tres intentos y bloqueo por 15 minutos
  avatars.php         Validación, recorte, almacenamiento y presentación de fotos
  actions.php         Acciones POST y reglas de negocio
  appearance.php      Seis paletas y validación de colores personalizados
  icons.php           Iconos SVG y opciones del selector de servicios
  professional-templates.php  Ejemplos visuales de Henry, Paul y Omar (sin usuarios)
bin/                  Instalación y creación de cuentas por consola
database/schema.sql   Las ocho tablas y los tres roles
public/
  index.php           Rutas y control de acceso a páginas
  avatar.php          Entrega de fotos recodificadas por ID de usuario
  assets/css/styles.css  Diseño; paleta en :root; reglas para móvil al final
  assets/js/app.js     Menú móvil y confirmaciones
  assets/js/themes.js  Vista previa, colores y preferencias del visitante
views/
  layout.php          Encabezado, navegación y pie comunes
  catalogo.php        Portada, búsqueda, filtros y tarjetas
  detalle.php         Servicio, disponibilidad y reseñas
  login.php / registro.php
  panel.php / perfil.php / solicitudes.php
  ajustes.php         Selector de temas, colores y vista previa
  demo-services.php / ejemplo.php  Tarjetas de muestra y detalle sin reservas
  servicios.php / horarios.php / usuarios.php / categorias.php / reportes.php
docs/REQUISITOS.md    Correspondencia con el PPT y decisiones de alcance
security/SEGURIDAD.md Controles y límites de seguridad
storage/avatars/      Fotos de usuarios (privadas en disco, excluidas de Git)
tests/                Pruebas automáticas y guía manual
instalar.py           Copia/actualiza el proyecto en XAMPP sin borrar datos
```

Empieza por los textos en `views/`, luego las variables y medidas en `styles.css`. Las paletas se definen en `app/appearance.php`; la aplicación visual se encuentra en `themes.js`. Los iconos son SVG locales; no dependen de bancos de imágenes ni de conexión a Internet.

## Cómo funciona la base de datos

### 1. Conexión y almacenamiento

La aplicación usa **MySQL/MariaDB de XAMPP**, normalmente una base llamada **`netlinks`**. El diseño completo está en [`database/schema.sql`](database/schema.sql). Todas las tablas usan **InnoDB**, que permite transacciones y claves foráneas, y **`utf8mb4`** para guardar correctamente acentos, ñ y otros caracteres.

PHP se conecta mediante **PDO**, desde `app/bootstrap.php`. La configuración se toma de `.env` (`DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASSWORD`); las variables de entorno tienen prioridad. Las consultas con datos del usuario usan parámetros preparados, no concatenación de esos valores al SQL. La conexión y PHP trabajan con hora de Panamá (UTC−5).

**GitHub contiene el esquema y el código, no tu base en ejecución.** Hacer push no sube registros de MySQL ni actualiza automáticamente XAMPP. Cada instalación conserva sus propios usuarios, solicitudes y archivos.

### 2. Las ocho tablas

Cada tabla tiene una llave primaria **`id`** autoincremental. Una llave foránea (**FK**) guarda el ID de un registro relacionado; así no se necesita repetir toda su información.

| Tabla | Qué guarda | Campos y relaciones principales |
| --- | --- | --- |
| `roles` | Los tres permisos generales de la plataforma | `nombre` único: `ADMIN`, `PROFESIONAL` o `CLIENTE`. |
| `usuarios` | Cuentas, seguridad y preferencias personales | `rol_id` → `roles.id`; nombre, apellido, correo único, hash de contraseña, estado, aprobación, intentos, bloqueo, tema, visibilidad de demos y nombre interno de la foto. |
| `categorias` | Clasificación compartida de los servicios | Nombre único, descripción y estado activo/inactivo. |
| `servicios` | Ofertas publicadas por los profesionales | `profesional_id` → `usuarios.id`; `categoria_id` → `categorias.id`; título, descripción, precio, icono y estado. |
| `disponibilidad` | Horarios de atención de cada servicio | `servicio_id` → `servicios.id`; fecha, hora inicial/final, cupos totales/disponibles y estado. |
| `solicitudes` | Las reservas hechas por clientes | `cliente_id` → `usuarios.id`; `disponibilidad_id` → `disponibilidad.id`; estado, notas y fecha de creación. |
| `resenas` | Opiniones de atenciones completadas | `solicitud_id` → `solicitudes.id`, único; calificación de 1 a 5, comentario y fecha. |
| `bitacora` | Registro de acciones para supervisión | `usuario_id` → `usuarios.id`, opcional para acciones del sistema; acción, detalle y fecha. No guarda contraseñas. |

### 3. Cómo se relacionan

```mermaid
erDiagram
    roles ||--o{ usuarios : asigna
    usuarios ||--o{ servicios : publica
    categorias ||--o{ servicios : clasifica
    servicios ||--o{ disponibilidad : ofrece
    disponibilidad ||--o{ solicitudes : recibe
    usuarios ||--o{ solicitudes : solicita
    solicitudes ||--o| resenas : permite
    usuarios o|--o{ bitacora : registra
```

Por ejemplo: **un profesional publica varios servicios**, cada servicio puede tener **varios horarios**, y cada horario puede recibir **varias solicitudes** mientras tenga cupos. Una solicitud pertenece a **un cliente** y puede tener **como máximo una reseña**.

No se guarda otro `servicio_id` en solicitudes: se obtiene a través de su disponibilidad. De forma similar, una reseña obtiene el cliente y el servicio mediante la solicitud. Esto evita duplicar relaciones que podrían quedar inconsistentes.

La base comprueba que los IDs relacionados existan. **PHP comprueba además el rol y la propiedad**: que quien publica sea profesional/ADMIN, que quien reserve sea cliente y que cada persona solo modifique lo que le corresponde. Una FK por sí sola no valida esas reglas de permisos.

### 4. Ejemplo de una reserva y protección de cupos

Supongamos que Andres publica un servicio de soporte y agrega un horario con **3 cupos**:

1. Se crea una fila en `servicios` con el ID de Andres como propietario.
2. Se crea una fila en `disponibilidad` con `cupos_total=3` y `cupos_disponibles=3`.
3. Giovani elige ese horario. PHP inicia una **transacción** y lee el horario con **`SELECT … FOR UPDATE`**.
4. Dentro de la transacción valida que el horario sea futuro y activo, el servicio/profesional/categoría estén habilitados y el profesional aprobado, haya cupos y el cliente no tenga ya una solicitud no cancelada en ese horario.
5. Descuenta un cupo e inserta la solicitud como `PENDIENTE`, junto con la acción en bitácora.
6. Si todo funciona, confirma con **`COMMIT`**. Si algo falla, ejecuta **`ROLLBACK`**: no queda una solicitud sin descuento ni un cupo descontado sin solicitud.

El bloqueo de fila hace que otras reservas del **mismo horario** esperen su turno. Si dos clientes solicitan simultáneamente el último cupo, uno lo obtiene y el otro encuentra el horario sin disponibilidad; los cupos no quedan negativos.

Los estados permitidos de una solicitud son:

```text
PENDIENTE ──→ ACEPTADA ──→ COMPLETADA
    │            │
    └────────────┴───────→ CANCELADA
```

El profesional propietario o ADMIN acepta, completa o cancela; el cliente propietario solo puede cancelar mientras esté pendiente o aceptada. Al cancelar se devuelve **un cupo una sola vez**, bajo transacción. Repetir la cancelación no aumenta nuevamente los cupos. Una atención completada no se vuelve a abrir.

Para reseñar, PHP exige que la solicitud esté completada y pertenezca al cliente de la sesión. La base también impone `UNIQUE(solicitud_id)` y `CHECK(calificacion BETWEEN 1 AND 5)`.

### 5. Seguridad y aprobación dentro de `usuarios`

Estos campos tienen funciones diferentes:

| Campo | Para qué sirve |
| --- | --- |
| `rol_id` | Define si la cuenta actúa como ADMIN, profesional o cliente. |
| `estado` | `ACTIVO` o `INACTIVO`. Desactivar impide el acceso sin borrar la cuenta ni su historial. |
| `aprobacion` | `PENDIENTE`, `APROBADA` o `RECHAZADA`. Los profesionales que se registran por sí mismos empiezan pendientes; ADMIN decide su acceso. Clientes y cuentas demo iniciales están aprobados. |
| `password_hash` | Resultado de `password_hash`; el login lo verifica con `password_verify`. No contiene la contraseña en texto plano. |
| `password_temporal` | Obliga a cambiar una clave inicial de demostración antes de usar los módulos. Al cambiarla se pone en `0`. |
| `intentos_fallidos` | Cuenta fallos consecutivos de login. Un inicio correcto o un desbloqueo reinicia el contador. |
| `bloqueado_hasta` | Guarda la fecha/hora hasta la que se bloquea la cuenta después del tercer fallo: 15 minutos. Puede ser `NULL` si no hay bloqueo. |

El contador de login se actualiza bajo transacción y bloqueo de fila, por lo que los fallos concurrentes no pierden incrementos. El bloqueo se guarda **por cuenta en MySQL**, no en una cookie. Al vencer el plazo, el siguiente intento reinicia la serie. ADMIN también puede desbloquear desde Gestión de Usuarios.

Desbloquear **no cambia** la aprobación ni reactiva una cuenta inactiva. Los permisos se revisan en cada petición, de modo que bloquear, desactivar o retirar aprobación también impide seguir usando una sesión abierta. La sesión PHP identifica al usuario; no existe una tabla adicional de sesiones en este modelo.

### 6. Temas, fotos, iconos y ejemplos

- **`usuarios.tema_preferencias`:** texto con un JSON validado que contiene el tema y sus colores. La apariencia de un visitante sin cuenta solo se guarda en su navegador, no en MySQL.
- **`usuarios.mostrar_demos`:** indica si ese profesional quiere ver las tres demostraciones. Ocultarlas no elimina servicios reales ni afecta a otros usuarios.
- **`usuarios.foto_perfil`:** guarda únicamente el nombre aleatorio del archivo JPEG. **La imagen no está dentro de la base**: sus bytes están en `storage/avatars/`. Por eso un respaldo completo necesita tanto el SQL como esa carpeta.
- **`servicios.icono`:** guarda un identificador del catálogo de iconos, por ejemplo `computer` o `camera`, no código SVG enviado por el usuario.
- **Henry, Paul y Omar:** sus ejemplos están en `app/professional-templates.php`, no en tablas de usuarios o servicios. Usar una plantilla solo rellena un formulario; al publicarla se crea una oferta real con el ID del profesional que inició sesión.

Cuando un profesional crea una categoría desde un servicio, PHP reutiliza un nombre activo existente o crea una fila nueva en `categorias`. La categoría y el servicio se guardan en la misma transacción; no se permite reactivar una categoría deshabilitada por ADMIN.

### 7. Integridad e historial

Además de las FK, el esquema contiene restricciones e índices:

- Correo de usuario y nombre de categoría únicos; nombre de rol único.
- Horario único por combinación de servicio, fecha y hora inicial.
- Precio no negativo; hora final posterior a la inicial; cupos totales positivos y disponibles no mayores al total.
- Una reseña por solicitud y calificación entre 1 y 5.
- Índices para el catálogo por estado/categoría, solicitudes por horario/cliente/estado y bitácora por fecha.

La aplicación usa **bajas lógicas**: cambia `estado` a `INACTIVO` en lugar de borrar usuarios, servicios, categorías u horarios. No se configuraron borrados en cascada que eliminen automáticamente solicitudes o reseñas. Las acciones relevantes se registran en `bitacora`, que ADMIN puede consultar en Reportes.

El precio de `servicios` es el precio actual de la oferta. El sistema **no procesa pagos**, no guarda un precio histórico por reserva ni calcula ingresos cobrados.

### 8. Creación, actualizaciones y consultas de ejemplo

`instalar.py` ejecuta `bin/install-local.php`, que crea la base/tablas solo si faltan y agrega las columnas de las migraciones explícitas. Luego prepara las cuentas iniciales si corresponde y verifica la instalación. **No borra registros ni reconstruye la base en cada actualización.** El detalle de las excepciones de migración de cuentas demo está en [Actualizar sin perder registros](#actualizar-sin-perder-registros).

Para inspeccionar datos desde phpMyAdmin, selecciona tu base y ejecuta consultas de lectura como estas:

```sql
-- Servicios y sus propietarios, sin exponer hashes de contraseña.
SELECT s.id, s.titulo, s.precio, s.estado,
       CONCAT(u.nombre, ' ', u.apellido) AS profesional,
       c.nombre AS categoria
FROM servicios AS s
JOIN usuarios AS u ON u.id = s.profesional_id
JOIN categorias AS c ON c.id = s.categoria_id;

-- Solicitudes con el servicio, la fecha y los cupos restantes del horario.
SELECT so.id, so.estado, s.titulo, d.fecha, d.hora_inicio,
       d.cupos_disponibles,
       CONCAT(u.nombre, ' ', u.apellido) AS cliente
FROM solicitudes AS so
JOIN usuarios AS u ON u.id = so.cliente_id
JOIN disponibilidad AS d ON d.id = so.disponibilidad_id
JOIN servicios AS s ON s.id = d.servicio_id
ORDER BY so.creada_en DESC;
```

En una instalación nueva estas consultas pueden no devolver filas: las tarjetas demo son visuales y todavía nadie ha publicado servicios o enviado solicitudes. Eso no significa que las tablas estén mal creadas.

## Comprobar y probar

```bash
python3 tests/run.py

# Prueba integral opcional: requiere MariaDB de sistema (no inicia ni altera XAMPP).
# Crea un servidor y datos desechables dentro de /tmp/opencode.
python3 tests/integration.py --php /opt/lampp/bin/php
```

Pruebas opcionales con navegador real (Playwright solo para desarrollo; la web no lo necesita):

```bash
npm install --prefix /tmp/opencode/netlinks-browser playwright --no-save --package-lock=false
NODE_PATH=/tmp/opencode/netlinks-browser/node_modules python3 tests/integration.py --php /opt/lampp/bin/php --browser --screenshots /tmp/opencode/netlinks-preview
```

Requiere Chromium instalado. Comprueba los tres temas claros y tres oscuros, cambio de colores, persistencia del visitante, restablecimiento, menú móvil, selector ampliado de iconos, creación de categorías en el formulario y selector de foto. Genera capturas sin usar la base real. Las pruebas integrales de fotos usan un directorio temporal mediante `NETLINKS_AVATAR_DIR`; nunca escriben en las fotos reales del proyecto.

Casos manuales: `tests/PRUEBAS.md`. El proyecto no incluye una auditoría profesional de seguridad; consulta `security/SEGURIDAD.md` antes de publicarlo.

## Problemas frecuentes

- **No conecta:** inicia MySQL; revisa `DB_PORT`, usuario y contraseña. En XAMPP suele usarse `root` con clave vacía solo en local.
- **Puerto ocupado:** ajusta el puerto de MySQL y la configuración de destino. El instalador lee el `.env` de `htdocs/NetLinks`; la modalidad manual lee el de esta carpeta.
- **404:** revisa la ruta `NetLinks/public/` y que Apache esté iniciado.
- **Falta extensión:** habilita `pdo_mysql`, `mbstring`, `gd` y `fileinfo` en PHP de XAMPP.
- **No guarda fotos:** revisa que Apache pueda escribir en `storage/avatars/`, el límite de subida de PHP y los formatos/tamaños indicados. No uses permisos globales `777` para todo el proyecto.
- **No copia archivos:** revisa permisos de `htdocs`. El instalador no sustituye una carpeta que no reconoce como NetLinks.
- **Error tras cambiar tablas:** el instalador conserva estructuras existentes; aplica la migración correspondiente y revisa el registro de Apache/PHP.
