# Servicios, categorías y perfil

[Índice](README.md) · [README principal](../../README.md)

## Crear categorías al publicar

En **Mis servicios**, selecciona **Crear una categoría nueva** o abre **Agregar categoría** debajo del selector. Escribe su nombre y guarda el servicio: la categoría y la oferta se guardan en la misma transacción.

Si el nombre ya existe activo, se reutiliza sin duplicarlo. Si está desactivado, debe reactivarlo ADMIN; el profesional no puede editar ni desactivar categorías ajenas desde este formulario.

## Iconos del servicio

El selector ofrece **45 iconos SVG locales** de distintas profesiones. No muestra descripciones debajo; conserva etiquetas accesibles para lectores de pantalla y un nombre al pasar el cursor. No se admite subir SVG o HTML arbitrario como icono.

Cada oferta pertenece a `usuario_profesional` mediante `id_usuario_profesional`. ADMIN puede crear o reasignar una oferta seleccionando un profesional aprobado; no se guardan servicios a nombre de una cuenta administrativa.

## Fotos de perfil

Clientes, profesionales y ADMIN pueden abrir **Mi perfil → Tu foto de perfil** para subir, reemplazar o eliminar su imagen. Se muestra en el encabezado, junto al profesional en el catálogo/detalle y en Gestión de Usuarios. Sin foto se muestran las iniciales.

- Formatos: **JPG, PNG y WebP**.
- Límite: **2 MB**, dimensiones máximas **4096 × 4096** y **12 megapíxeles**.
- Se recorta al centro y se recodifica como **JPEG de 512 × 512**, descartando metadatos y contenido añadido al archivo original. No se aceptan SVG ni GIF.
- La foto se comparte públicamente junto al usuario y sus servicios; utiliza una imagen apropiada para ese fin.
- El archivo se guarda fuera de `public/`, en **`storage/avatars/`**, con nombre aleatorio. Solo `public/avatar.php` entrega las imágenes verificadas de cuentas activas/aprobadas por **tipo + ID**; no acepta rutas del usuario ni mezcla fotos de cuentas con el mismo número en tablas distintas.
- Las fotos no se copian desde la carpeta de trabajo, no se suben a Git y no se sobrescriben al reinstalar. Al reemplazar o eliminar una foto se retira únicamente el archivo anterior de esa cuenta.

Se requieren las extensiones PHP **GD** y **fileinfo**, normalmente incluidas en XAMPP. Apache necesita escritura en `storage/avatars/`. En instalaciones Unix elevadas, el instalador intenta asignar el grupo de `etc/httpd.conf`, sin habilitar escritura para todos. En instalación manual, configura los permisos para el usuario/grupo de Apache.

## Ejemplos visuales sin usuarios

El catálogo y **Mis servicios** muestran estas tarjetas separadas de las ofertas reales:

| Nombre de ejemplo | Oferta | Precio orientativo |
| --- | --- | --- |
| Henry Ramirez | Diagnóstico y soporte de computadoras | $30 |
| Paul Zerpa | Traducción de español a inglés | $25 |
| Omar Herrera | Consultoría de redes sociales para veterinarias y mascotas | $45 |

No son servicios publicados, no tienen horarios ni admiten reservas, y no crean usuarios en la base.

El profesional entra con su propia cuenta y puede:

1. **Quitar todos los ejemplos** de su vista, sin afectar a otros usuarios ni eliminar servicios reales. Puede restaurarlos con **Mostrar ejemplos de nuevo**.
2. **Usar como plantilla** para copiar un ejemplo a un borrador con su propio nombre. No se guarda ni publica automáticamente.
3. Adaptar título, descripción, alcance, precio, categoría e icono, y pulsar **Publicar servicio** para crear una oferta propia.
4. Editar sus ofertas, agregar otras y definir horarios. ADMIN supervisa globalmente; otros profesionales no pueden modificar ofertas ajenas.

Los ejemplos se definen en `app/professional-templates.php`. Define los horarios de tus ofertas desde tu cuenta profesional: las demos no generan disponibilidad.
