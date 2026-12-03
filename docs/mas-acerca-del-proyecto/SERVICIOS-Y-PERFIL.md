# Servicios, categorías y perfil

[Índice](README.md) · [README principal](../../README.md)

## Flujo del profesional

1. **Nuevo servicio**: botón fijo en la cabecera, en Mi espacio y en Mis servicios (`?page=servicios&nuevo=1`).
2. Al publicar, NetLinks abre directamente **Horarios** de ese servicio para agregar el primero.
3. **Horarios** también está en el menú principal; si hay varios servicios, un selector permite cambiar entre ellos. Cada horario puede **repetirse semanalmente** (2, 4, 8 o 12 semanas); las fechas que chocan con otro horario se omiten y se informa cuántas.
4. **Mis servicios** lista cada oferta con sus horarios próximos, solicitudes por confirmar y los botones Horarios, Editar, Ver y Desactivar/Reactivar.
5. Mi espacio avisa de cada servicio activo sin horarios próximos, porque nadie puede solicitarlo.
6. **Tickets**: en Horarios, cada horario muestra su ocupación y un botón **Tickets**. Ahí cada solicitud aparece como un ticket numerado (#1, #2…) con acciones Aceptar, Atendido, No asistió y Cancelar; también se ajustan los cupos, se cierra o se reabre el horario. Los cupos libres y los tickets cancelados se listan aparte.

## Notificaciones

La campana de la barra superior muestra los avisos sin leer y se actualiza cada minuto (`public/notifications.php`); los avisos nuevos aparecen también como mensaje flotante.

- **Cliente**: cuando el profesional acepta, marca atendida, cancela o marca "No asistió" su cita, y cuando responde su reseña.
- **Profesional**: recordatorio de citas próximas (15 min a 1 día antes, opcionalmente también las pendientes), nuevas solicitudes y cancelaciones del cliente. Se configura en **Notificaciones → Preferencias**; ADMIN puede ajustarlo desde **Gestión de Usuarios** al editar al profesional.
- **ADMIN**: nuevas cuentas profesionales pendientes de aprobación.

Sin tareas programadas en XAMPP, los recordatorios se generan al navegar y en la consulta periódica de la campana; no se envían correos.

## Reseñas

- El cliente reseña una atención **Atendida**.
- El profesional responde desde *Solicitudes* o desde el detalle del servicio; la respuesta es pública y puede editarse o quitarse.
- ADMIN modera en **Reseñas**: ocultar retira la reseña del detalle y del promedio sin borrarla; **Mostrar** la restaura.

Los textos de ayuda y las descripciones largas se muestran en cajas plegables (`info()` en `app/bootstrap.php`) que el usuario abre si las necesita.

## Crear categorías al publicar

En **Nuevo servicio**, selecciona **+ Nueva categoría…** o abre **+ Nueva categoría** debajo del selector. Escribe su nombre y guarda el servicio: la categoría y la oferta se guardan en la misma transacción.

Si el nombre ya existe activo, se reutiliza sin duplicarlo. Si está desactivado, debe reactivarlo ADMIN; el profesional no puede editar ni desactivar categorías ajenas desde este formulario.

## Iconos del servicio

El selector ofrece **45 iconos SVG locales** de distintas profesiones. No muestra descripciones debajo; conserva etiquetas accesibles para lectores de pantalla y un nombre al pasar el cursor. No se admite subir SVG o HTML arbitrario como icono.

Cada oferta pertenece a `usuario_profesional` mediante `id_usuario_profesional`. ADMIN puede crear o reasignar una oferta seleccionando un profesional aprobado; no se guardan servicios a nombre de una cuenta administrativa.

## Fotos de perfil

Clientes, profesionales y ADMIN pueden abrir **Mi perfil → Tu foto de perfil** para subir, reemplazar o eliminar su imagen. Se muestra en el encabezado, junto al profesional en el catálogo/detalle y en Gestión de Usuarios. Sin foto se muestran las iniciales.

- Formatos: **JPG, PNG y WebP**.
- Editor: hasta **20 MB**, **24 megapíxeles** y **12000 píxeles por lado**, horizontal o vertical. Permite arrastrar, ampliar y ajustar el encuadre con teclado.
- Se guarda un **JPEG de 500 × 500**, descartando el original, metadatos y contenido añadido. No se aceptan SVG ni GIF. Las fotos anteriores se conservan hasta reemplazarlas.
- Sin JavaScript: hasta **8 MB** (o el límite menor de PHP), con recorte central. El servidor siempre valida y normaliza el archivo.
- La foto se comparte públicamente junto al usuario y sus servicios; utiliza una imagen apropiada para ese fin.
- El archivo se guarda fuera de `public/`, en **`storage/avatars/`**, con nombre aleatorio. Solo `public/avatar.php` entrega las imágenes verificadas de cuentas activas/aprobadas por **tipo + ID**; no acepta rutas del usuario ni mezcla fotos de cuentas con el mismo número en tablas distintas.
- Las fotos no se copian desde la carpeta de trabajo, no se suben a Git y no se sobrescriben al reinstalar. Al reemplazar o eliminar una foto se retira únicamente el archivo anterior de esa cuenta.

Se requieren las extensiones PHP **GD** y **fileinfo**, normalmente incluidas en XAMPP. Apache necesita escritura en `storage/avatars/`. En instalaciones Unix elevadas, el instalador intenta asignar el grupo de `etc/httpd.conf`, sin habilitar escritura para todos. En instalación manual, configura los permisos para el usuario/grupo de Apache.

## Ejemplos visuales sin usuarios

Estas tarjetas aparecen **solo en Mis servicios como PROFESIONAL**, dentro de la sección plegable **Ejemplos para empezar** (abierta si aún no tiene servicios). No aparecen en el catálogo público, para clientes/ADMIN ni al editar:

| Nombre de ejemplo | Oferta | Precio orientativo |
| --- | --- | --- |
| Henry Ramirez | Diagnóstico y soporte de computadoras | $30 |
| Paul Zerpa | Traducción de español a inglés | $25 |
| Omar Herrera | Consultoría de redes sociales para veterinarias y mascotas | $45 |

No son servicios publicados, no tienen horarios ni admiten reservas, y no crean usuarios en la base.

El profesional entra con su propia cuenta y puede:

1. **Ocultar ejemplos** de su vista, sin afectar a otros usuarios ni eliminar servicios reales. Puede restaurarlos con **Mostrar ejemplos**.
2. **Usar como plantilla** para copiar un ejemplo a un borrador con su propio nombre. No se guarda ni publica automáticamente.
3. Adaptar título, descripción, alcance, precio, categoría e icono, y pulsar **Publicar servicio** para crear una oferta propia.
4. Editar sus ofertas, agregar otras y definir horarios. ADMIN supervisa globalmente; otros profesionales no pueden modificar ofertas ajenas.

Los ejemplos se definen en `app/professional-templates.php`. Define los horarios de tus ofertas desde tu cuenta profesional: las demos no generan disponibilidad.

## Vista previa y banner

El formulario actualiza una tarjeta en tiempo real con título,
categoría, precio, icono, estado y banner (las tarjetas no muestran la descripción). No guarda automáticamente.

El banner opcional usa el mismo editor del perfil, con proporción **1500 × 800**.
Se admite imagen horizontal o vertical; se guarda únicamente el JPG normalizado
con calidad 85, no el original. Sin banner sigue apareciendo el icono.

El nombre aleatorio queda en `servicios.banner`; el archivo, en
`storage/service-banners/`. Lo entrega `public/service-banner.php` solo para
ofertas visibles o su propietario/ADMIN. Los textos no se superponen a la foto.
Reemplazar o quitar retira el archivo anterior tras confirmar la transacción;
si guardar falla, se retira el nuevo. Desactivar conserva la imagen.

Ejecuta el instalador para añadir `banner` a una base existente sin alterar
servicios o relaciones. Respalda también `storage/service-banners/`: el instalador
conserva sus archivos. `NETLINKS_BANNER_DIR` permite aislarlos en pruebas.
