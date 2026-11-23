# Base de datos en detalle

[Índice](README.md) · [Resumen y tabla de relaciones](../../README.md#base-de-datos)

## Conexión y almacenamiento

La aplicación usa **MySQL/MariaDB de XAMPP**, normalmente una base llamada **`netlinks`**. El diseño está en [`database/schema.sql`](../../database/schema.sql). Todas las tablas usan **InnoDB**, para transacciones y claves foráneas, y **`utf8mb4`**, para acentos, ñ y otros caracteres.

PHP se conecta mediante **PDO**, desde `app/bootstrap.php`. La configuración se toma de `.env`: `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER` y `DB_PASSWORD`. Las variables de entorno tienen prioridad. Las consultas con datos del usuario usan parámetros preparados, no concatenación de esos valores al SQL. PHP y la conexión trabajan con hora de Panamá (UTC−5).

**GitHub contiene el esquema y el código, no la base en ejecución.** Hacer push no sube registros de MySQL ni actualiza automáticamente XAMPP. Cada instalación conserva sus propios usuarios, solicitudes y archivos.

## Diagrama y relaciones

Cada tabla tiene un `id` autoincremental como llave primaria. Las llaves foráneas guardan el ID del registro relacionado:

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

Un profesional publica varios servicios; cada servicio tiene varios horarios, y cada horario puede recibir varias solicitudes mientras tenga cupos. Una solicitud pertenece a un cliente y admite como máximo una reseña.

No se repite `servicio_id` en solicitudes: se obtiene a través de su disponibilidad. Una reseña obtiene el cliente y el servicio mediante la solicitud. Así se evita duplicar relaciones que podrían quedar inconsistentes.

La base comprueba que los IDs relacionados existan. **PHP comprueba además el rol y la propiedad**: quien publica debe ser profesional/ADMIN, quien reserva debe ser cliente y cada persona solo modifica lo que le corresponde. Una FK no valida por sí sola esos permisos.

## Reserva y protección de cupos

Supongamos que Andres publica soporte técnico y agrega un horario de tres cupos:

1. Se crea una fila en `servicios` con su ID como propietario.
2. Se crea una fila en `disponibilidad` con `cupos_total=3` y `cupos_disponibles=3`.
3. Giovani elige ese horario. PHP inicia una transacción y lo lee con **`SELECT … FOR UPDATE`**.
4. Dentro de la transacción valida que el horario sea futuro y activo, el servicio/profesional/categoría estén habilitados, el profesional aprobado, haya cupos y el cliente no tenga ya una solicitud no cancelada en ese horario.
5. Descuenta un cupo e inserta la solicitud como `PENDIENTE`, junto con la acción en bitácora.
6. Si todo funciona, confirma con **`COMMIT`**. Si falla algo, ejecuta **`ROLLBACK`**: no queda una solicitud sin descuento ni un cupo descontado sin solicitud.

El bloqueo de fila hace esperar a otras reservas del mismo horario. Si dos clientes solicitan simultáneamente el último cupo, uno lo obtiene y el otro encuentra el horario sin disponibilidad; no quedan cupos negativos.

### Estados y cancelación

```text
PENDIENTE ──→ ACEPTADA ──→ COMPLETADA
    │            │
    └────────────┴───────→ CANCELADA
```

El profesional propietario o ADMIN acepta, completa o cancela. El cliente propietario solo puede cancelar mientras esté pendiente o aceptada.

Cancelar devuelve **un cupo una sola vez**, bajo transacción. Repetir la cancelación no aumenta nuevamente los cupos. Una atención completada no se vuelve a abrir.

### Reseñas

PHP exige una solicitud completada que pertenezca al cliente de la sesión. La base también impone `UNIQUE(solicitud_id)` y `CHECK(calificacion BETWEEN 1 AND 5)`.

## Seguridad y aprobación en `usuarios`

| Campo | Función |
| --- | --- |
| `rol_id` | Define ADMIN, PROFESIONAL o CLIENTE. |
| `estado` | `ACTIVO` o `INACTIVO`. Desactivar impide acceso sin borrar cuenta ni historial. |
| `aprobacion` | `PENDIENTE`, `APROBADA` o `RECHAZADA`. Los profesionales autorregistrados empiezan pendientes; clientes y cuentas demo iniciales están aprobados. |
| `password_hash` | Hash generado por `password_hash` y verificado por `password_verify`; no es una contraseña en texto plano. |
| `password_temporal` | Obliga a cambiar la clave inicial de demostración; pasa a `0` al cambiarla. |
| `intentos_fallidos` | Fallos consecutivos de login; un inicio correcto o desbloqueo reinicia el contador. |
| `bloqueado_hasta` | Fecha/hora del fin del bloqueo de 15 minutos tras el tercer fallo; puede ser `NULL`. |

El contador se actualiza con transacción y bloqueo de fila, de modo que los fallos concurrentes no pierden incrementos. El bloqueo es por cuenta en MySQL, no por cookie. Al vencer, el siguiente intento reinicia la serie; ADMIN también puede desbloquear.

Desbloquear no cambia la aprobación ni reactiva una cuenta inactiva. Los permisos se revisan en cada petición: bloquear, desactivar o retirar aprobación impide seguir usando una sesión abierta. La sesión PHP identifica al usuario; no existe una tabla adicional de sesiones en este modelo.

## Preferencias, fotos y ejemplos

- **`usuarios.tema_preferencias`:** texto con un JSON validado del tema y sus colores. La apariencia del visitante sin cuenta solo está en su navegador.
- **`usuarios.mostrar_demos`:** controla si ese profesional ve las demostraciones; no elimina ofertas reales ni afecta a otros usuarios.
- **`usuarios.foto_perfil`:** solo el nombre aleatorio del JPEG. Los bytes están en `storage/avatars/`, no dentro de la base; respalda ambas cosas.
- **`servicios.icono`:** identificador permitido, como `computer` o `camera`, no SVG enviado por el usuario.
- **Henry, Paul y Omar:** ejemplos en `app/professional-templates.php`, fuera de las tablas. Usarlos rellena un formulario; publicarlos crea una oferta bajo el ID del profesional de la sesión.

Crear una categoría desde un servicio reutiliza un nombre activo existente o inserta una fila en `categorias`. Ambos registros se guardan en la misma transacción; no se permite reactivar una categoría deshabilitada por ADMIN.

## Integridad e historial

Además de las FK, el esquema incluye:

- Correo de usuario, nombre de categoría y nombre de rol únicos.
- Horario único por servicio, fecha y hora inicial.
- Precio no negativo; hora final posterior a la inicial; cupos totales positivos y disponibles no mayores al total.
- Una reseña por solicitud y calificación entre 1 y 5.
- Índices para catálogo por estado/categoría, solicitudes por horario/cliente/estado y bitácora por fecha.

Las bajas son lógicas: se cambia `estado` a `INACTIVO` en usuarios, servicios, categorías u horarios, en lugar de borrarlos. No hay borrados en cascada que eliminen automáticamente solicitudes o reseñas. Las acciones relevantes quedan en `bitacora`, consultable por ADMIN en Reportes. Su usuario puede ser `NULL` en acciones del sistema y sus detalles no guardan contraseñas.

El precio del servicio es el precio actual de la oferta. El sistema **no procesa pagos**, no conserva un precio histórico por reserva ni calcula ingresos cobrados.

## Instalación y consultas de lectura

`instalar.py` ejecuta `bin/install-local.php`: crea base/tablas solo si faltan y agrega las columnas de las migraciones explícitas. Luego prepara cuentas iniciales cuando corresponde y verifica la instalación. No reconstruye la base en cada actualización. Las excepciones de las cuentas demo están en [Actualizaciones](ACTUALIZACIONES.md).

En phpMyAdmin, selecciona tu base y ejecuta estas consultas para inspeccionar datos:

```sql
-- Servicios y propietarios, sin exponer hashes de contraseña.
SELECT s.id, s.titulo, s.precio, s.estado,
       CONCAT(u.nombre, ' ', u.apellido) AS profesional,
       c.nombre AS categoria
FROM servicios AS s
JOIN usuarios AS u ON u.id = s.profesional_id
JOIN categorias AS c ON c.id = s.categoria_id;

-- Solicitudes, horarios y cupos restantes.
SELECT so.id, so.estado, s.titulo, d.fecha, d.hora_inicio,
       d.cupos_disponibles,
       CONCAT(u.nombre, ' ', u.apellido) AS cliente
FROM solicitudes AS so
JOIN usuarios AS u ON u.id = so.cliente_id
JOIN disponibilidad AS d ON d.id = so.disponibilidad_id
JOIN servicios AS s ON s.id = d.servicio_id
ORDER BY so.creada_en DESC;
```

En una instalación nueva pueden devolver cero filas: las demos son visuales y aún no hay servicios publicados o solicitudes. No significa que las tablas estén mal creadas.
