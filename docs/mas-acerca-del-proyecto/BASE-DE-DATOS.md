# Base de datos en detalle

[Índice](README.md) · [Tabla de relaciones](../../README.md#base-de-datos)

## Tres tablas de cuentas independientes

El modelo actual tiene **diez tablas físicas activas** (la décima, `notificaciones`, guarda los avisos dentro de la plataforma):

1. `usuario_admin`, con PK `id_usuario_admin`.
2. `usuario_profesional`, con PK `id_usuario_profesional`.
3. `usuario_cliente`, con PK `id_usuario_cliente`.
4. `categorias`, con PK `id_categoria`.
5. `servicios`, con PK `id_servicio`.
6. `disponibilidad`, con PK `id_disponibilidad`.
7. `solicitudes`, con PK `id_solicitud`.
8. `resenas`, con PK `id_resena`.
9. `bitacora`, con PK `id_bitacora`.

No hay tabla activa `usuarios`, tabla `roles` ni columna `rol_id`. El tipo de cuenta se obtiene de la tabla a la que pertenece.

Cada tabla de cuenta contiene sus propios nombre, apellido, correo, hash de contraseña, contraseña temporal, estado, aprobación, intentos fallidos, bloqueo, tema, visibilidad de demos, foto y fecha de creación. Se conserva una estructura común de campos para poder usar las mismas pantallas, pero no existe una fila compartida de autenticación.

## Convención de llaves: mismo nombre en origen y destino

```text
servicios.id_usuario_profesional → usuario_profesional.id_usuario_profesional
servicios.id_categoria          → categorias.id_categoria
disponibilidad.id_servicio      → servicios.id_servicio
solicitudes.id_usuario_cliente  → usuario_cliente.id_usuario_cliente
solicitudes.id_disponibilidad   → disponibilidad.id_disponibilidad
resenas.id_solicitud            → solicitudes.id_solicitud
bitacora.id_usuario_admin       → usuario_admin.id_usuario_admin
bitacora.id_usuario_profesional → usuario_profesional.id_usuario_profesional
bitacora.id_usuario_cliente     → usuario_cliente.id_usuario_cliente
```

Las PK son autoincrementales. Una FK comprueba que exista el registro en **la tabla concreta**, no solamente un ID en una lista común.

```mermaid
erDiagram
    usuario_profesional ||--o{ servicios : publica
    categorias ||--o{ servicios : clasifica
    servicios ||--o{ disponibilidad : ofrece
    disponibilidad ||--o{ solicitudes : recibe
    usuario_cliente ||--o{ solicitudes : solicita
    solicitudes ||--o| resenas : permite
    usuario_admin o|--o{ bitacora : registra
    usuario_profesional o|--o{ bitacora : registra
    usuario_cliente o|--o{ bitacora : registra
```

Una solicitud obtiene su servicio mediante disponibilidad; una reseña obtiene cliente y servicio mediante solicitud. No se duplican esas relaciones.

## IDs repetidos, login y correo

`usuario_admin.id_usuario_admin=1` y `usuario_cliente.id_usuario_cliente=1` pueden coexistir. Por eso las sesiones, fotos y acciones administrativas usan siempre **tipo + ID**. Mandar el ID de un cliente no permite editar el administrador con ese mismo número.

`vista_usuarios` es una unión de lectura (`UNION ALL`) para mostrar cuentas en Gestión de Usuarios, localizar correos y obtener conteos. **No es una tabla física de cuentas, no almacena datos y no recibe INSERT/UPDATE ni FK.** Sus columnas `id` y `rol` son alias de presentación. También pueden aparecer alias `AS id` en consultas de pantallas; no son nombres de llaves reales.

El login localiza el correo y verifica la contraseña contra la tabla correspondiente. Las actualizaciones y bloqueos se ejecutan directamente en esa tabla mediante `app/accounts.php`.

Cada tabla tiene un `UNIQUE(correo)`. Como SQL no aplica ese índice entre tablas distintas, PHP usa un bloqueo asesor de MySQL (`GET_LOCK`) en altas, cambios de correo y cambios de tipo, comprueba las tres tablas y confirma todo en una transacción. No se permite el mismo correo en dos tipos. Si introduces datos directamente por SQL, debes respetar esa regla; ante un conflicto, el login rechaza la ambigüedad.

## Seguridad y cambios de tipo

En las tres tablas existen `estado`, `password_hash`, `password_temporal`, `intentos_fallidos`, `bloqueado_hasta`, `aprobacion`, `tema_preferencias`, `mostrar_demos` y `foto_perfil`.

- Los profesionales que se registran por sí mismos quedan `PENDIENTE`. Clientes y cuentas demo iniciales están aprobados.
- Tres fallos de login bloquean la cuenta específica durante 15 minutos. Se usa una transacción y `SELECT … FOR UPDATE` sobre su tabla física; otro usuario con el mismo ID no se bloquea.
- Desbloquear no aprueba ni reactiva cuentas. Los permisos se consultan en cada petición; sesiones antiguas sin tipo deben iniciar sesión nuevamente.
- Las claves solo se guardan como hash. Las temporales deben cambiarse antes de operar.
- ADMIN puede cambiar de tipo una cuenta sin servicios ni solicitudes: la mueve a la tabla destino y reasigna su actor de bitácora dentro de la misma transacción. El ID de destino puede ser distinto. Se conservan contraseña, preferencias y fechas, y la sesión del tipo anterior deja de ser válida.
- Una cuenta con servicios/solicitudes no cambia de tipo: se conserva su relación e historial. ADMIN no puede quitarse su propio acceso.

## Servicios y reservas

Un servicio pertenece exclusivamente a `usuario_profesional`. ADMIN lo puede editar, desactivar o crear **en nombre de un profesional activo y aprobado**, seleccionado en el formulario; no es su propietario directo.

Para reservar:

1. PHP inicia una transacción y bloquea el horario por `id_disponibilidad`.
2. Verifica fecha futura, horario activo, cupos, servicio/categoría habilitados y profesional aprobado.
3. Comprueba que el cliente no tenga ya una solicitud no cancelada en ese horario.
4. Descuenta un cupo, inserta la solicitud y la bitácora.
5. Confirma con `COMMIT`; cualquier error revierte los cambios con `ROLLBACK`.

Si dos clientes intentan reservar el último cupo, el bloqueo de fila hace esperar a uno y evita cupos negativos.

```text
PENDIENTE ──→ ACEPTADA ──→ COMPLETADA
    │            │
    └────────────┴───────→ CANCELADA
```

El profesional propietario y ADMIN gestionan los estados; el cliente solo cancela sus propias atenciones pendientes/aceptadas. Cancelar devuelve un cupo **una sola vez**. Una atención completada no se vuelve a abrir.

Solo el cliente de una solicitud completada puede reseñar. La base impone `UNIQUE(id_solicitud)` y calificación entre 1 y 5. `resenas.visible` permite que ADMIN oculte o vuelva a mostrar una reseña (baja lógica: no cuenta en el promedio ni se muestra, pero se conserva). `respuesta` y `respondida_en` guardan la respuesta pública del profesional dueño del servicio.

### Notificaciones

`notificaciones` pertenece a exactamente una cuenta (`id_usuario_admin`, `id_usuario_profesional` o `id_usuario_cliente`, con `CHECK`). Guarda tipo, título, mensaje, la página de destino y su ID, y si fue leída. `clave` (única) evita duplicar recordatorios aunque varias peticiones los generen a la vez (`INSERT IGNORE`). `usuario_profesional.preferencias_notificacion` guarda en JSON las preferencias del profesional (recordatorio y anticipación, incluir pendientes, avisos de nuevas solicitudes y cancelaciones), editables por él mismo o por ADMIN. Al cambiar el tipo de una cuenta, sus avisos se mueven junto con la bitácora.

### Tickets

Cada solicitud tiene `numero_ticket`, asignado al reservar como el siguiente número de su horario mientras la fila de `disponibilidad` está bloqueada (`FOR UPDATE`). `UNIQUE(id_disponibilidad, numero_ticket)` impide duplicados y los números no se reutilizan tras cancelar. Estados: `PENDIENTE → ACEPTADA → COMPLETADA` (se muestra como *Atendida*), `CANCELADA` (libera el cupo una sola vez) y `NO_ASISTIO` (solo desde ACEPTADA, cuando el horario ya empezó; no libera cupo). El profesional puede ajustar `cupos_total` sin bajar de los ocupados, cerrar y reabrir horarios futuros. El instalador agrega estas columnas a bases existentes y numera las solicitudes anteriores por orden de creación.

## Bitácora y datos adicionales

Cada fila de bitácora contiene tres FK opcionales, una por tipo de cuenta. Una restricción permite **como máximo una** no vacía; si todas son `NULL`, es una acción del sistema. No es una relación ambigua hacia una tabla común.

Las preferencias se guardan en la tabla física de cada cuenta; las de visitantes quedan en su navegador. `foto_perfil` solo guarda un nombre aleatorio: el archivo está en `storage/avatars/`, y su URL incluye tipo + ID. `servicios.icono` es un identificador del catálogo SVG, no HTML.

Las demos de Henry, Paul y Omar están fuera de las tablas y no generan cuentas. Una categoría nueva se crea junto al servicio, reutiliza nombres activos y no puede reactivar una categoría deshabilitada por ADMIN.

`servicios.banner` guarda el nombre aleatorio de un JPG de 1500 × 800 en
`storage/service-banners/`. El instalador añade esta columna nullable al modelo v2
existente sin cambiar sus nueve tablas ni las FK. Los ejemplos se muestran solo
al profesional en el formulario de nueva oferta.

Las bajas son lógicas mediante `INACTIVO`; no hay borrados en cascada de atenciones o reseñas. Precio no negativo, hora final posterior, cupos válidos e índices de catálogo/horarios/bitácora se mantienen. No se procesan pagos ni se guarda precio histórico por reserva.

## Conexión, creación y migración

PDO toma `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER` y `DB_PASSWORD` de `.env`; las variables de entorno tienen prioridad. La base usa InnoDB, `utf8mb4` y hora de Panamá (UTC−5). Las consultas usan parámetros preparados.

El esquema nuevo está en [`database/schema.sql`](../../database/schema.sql). La migración está en `app/schema.php` y la ejecuta `bin/install-local.php`. Conserva los IDs antiguos, hashes, preferencias, bloqueos, fotos e historial. Los originales se archivan como `respaldo_v1_*`; no se usan para login ni consultas nuevas. Esas ocho tablas extra son respaldo, no parte del modelo activo.

Consulta [Actualizaciones](ACTUALIZACIONES.md) antes de migrar. GitHub solo contiene el código y esquema, no los registros de MySQL ni las fotos reales.

## Consultas de ejemplo

En phpMyAdmin, selecciona tu base:

```sql
SELECT s.id_servicio, s.titulo, s.precio,
       CONCAT(p.nombre, ' ', p.apellido) AS profesional,
       c.nombre AS categoria
FROM servicios AS s
JOIN usuario_profesional AS p
  ON p.id_usuario_profesional = s.id_usuario_profesional
JOIN categorias AS c ON c.id_categoria = s.id_categoria;

SELECT so.id_solicitud, so.estado, s.titulo, d.fecha,
       d.hora_inicio, d.cupos_disponibles,
       CONCAT(c.nombre, ' ', c.apellido) AS cliente
FROM solicitudes AS so
JOIN usuario_cliente AS c ON c.id_usuario_cliente = so.id_usuario_cliente
JOIN disponibilidad AS d ON d.id_disponibilidad = so.id_disponibilidad
JOIN servicios AS s ON s.id_servicio = d.id_servicio;

-- Vista unificada de lectura: no expone hashes en esta consulta.
SELECT rol, id, nombre, apellido, correo, estado FROM vista_usuarios;
```

Una instalación nueva puede no tener ofertas reales: las demos visuales no insertan servicios.
