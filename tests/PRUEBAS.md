# Pruebas de aceptación

Ejecuta en una instalación local de prueba. No hagas pruebas de seguridad en servicios ajenos.

| Caso | Pasos | Resultado esperado |
| --- | --- | --- |
| Registro | Crea cliente y profesional, prueba correo repetido | Registro válido y rechazo del duplicado; no es posible registrarse como ADMIN |
| Login | Credenciales correctas/incorrectas; usuario inactivo | Inicio válido, mensaje genérico y denegación del inactivo |
| Aprobación profesional | Registra profesional intentando enviar aprobación por POST; intenta login/publicación antes de aprobación | Registro PENDIENTE, sin sesión ni publicaciones; no puede autoaprobarse |
| Gestión de aprobación | ADMIN rechaza, aprueba o vuelve a dejar pendiente; prueba desde rol cliente | Solo ADMIN modifica; aprobación permite acceso, retirada invalida sesiones; filtros Pendientes y Bloqueados operativos |
| Bloqueo 3/15 | Tres fallos con navegadores distintos, luego contraseña correcta | Contador persistente y bloqueo de 15 minutos; cambiar cookies no lo evita; intentos bloqueados no alargan el plazo |
| Desbloqueo | ADMIN desbloquea o espera el vencimiento simulado en base desechable | Contador reiniciado; login correcto permitido; no aprueba ni reactiva cuentas |
| Bloqueo concurrente | Tres fallos simultáneos de la misma cuenta | Contador 3, sin pérdida de incrementos; bloqueo vigente |
| Nombres demo | Migra Diego Torres y Valeria Mendoza | Giovani Sanchez y Andres Sinclair, mismos IDs, hashes e historial; nombres ya personalizados conservados |
| Fuente de sistema | Revisa títulos, textos, botones y formularios | Misma pila estilo Apple; San Francisco cuando el dispositivo la ofrece y alternativa local en otros |
| Roles | Como cliente visita `?page=usuarios` y envía acción `categoria` | Acceso denegado por el servidor |
| Propiedad | Profesional B intenta editar servicio/horario del profesional A cambiando IDs | Rechazo; datos intactos |
| Búsqueda | Título parcial + categoría; texto sin coincidencias | Lista filtrada, paginación y estado vacío |
| Servicios | Crea, edita y desactiva servicio | Cambios visibles; no se elimina historial |
| Horarios | Fecha pasada, cupos 0, fin menor que inicio, solapamiento | Rechazo con mensaje claro |
| Reserva | Cliente solicita un horario disponible | Solicitud PENDIENTE y un cupo menos |
| Duplicado | Mismo cliente solicita el mismo horario otra vez | Rechazo sin descontar otro cupo |
| Concurrencia | Dos clientes piden el último cupo al mismo tiempo | Solo uno obtiene el cupo; nunca es negativo |
| Estados | Profesional acepta y completa | PENDIENTE → ACEPTADA → COMPLETADA |
| Cancelación | Cliente cancela; reenvía la misma acción | Cupo se restaura una sola vez |
| Estado cerrado | Intenta cancelar/completar una solicitud completada | Rechazo |
| Reseñas | Cliente reseña atención propia completada y repite | Nota de 1–5 guardada; duplicada rechazada |
| Reseña indebida | Reseña solicitud pendiente, ajena o nota 6 | Rechazo |
| Perfil | Cambia nombre y clave; prueba contraseña actual errónea | Cambios válidos; clave errónea rechazada; nuevo login con clave nueva |
| Política de contraseña | Prueba claves de 13 caracteres, sin mayúscula, sin minúscula, sin número o sin símbolo (espacio no cuenta) en registro, usuario ADMIN y perfil | Rechazo en PHP y formularios; una clave válida de 14 caracteres es aceptada |
| Clave temporal | Ingresa con cada cuenta `@netlinks.pa`; visita otra ruta y envía un POST directo | Redirección a Perfil; no se permiten otras operaciones hasta elegir una clave válida distinta de la temporal; Salir sigue disponible |
| Migración demo | Actualiza una instalación antigua con una clave demo original y otra personalizada | Correos actualizados, solo la clave original se sustituye por una temporal; se conservan claves personalizadas e historial; repetir no cambia datos |
| Desactivación | ADMIN desactiva usuario/categoría/servicio | Cuenta bloqueada o contenido fuera de catálogo; historial conservado |
| CSRF | Envía POST sin token o con token diferente | Ningún cambio y mensaje de formulario vencido |
| SQLi | Busca `' OR 1=1 --` | No altera consulta ni expone errores técnicos |
| XSS | Guarda `<script>alert(1)</script>` como nota o reseña | Se muestra como texto; no se ejecuta |
| Archivos privados | Abre `/NetLinks/.env`, `/database/schema.sql`, `/app/bootstrap.php` | HTTP 403/404; no contenido privado |
| Reportes | Entra como ADMIN después de crear/cancelar/reservar | Conteos coherentes; acciones en bitácora sin contraseñas |
| Reinstalación | Cambia contraseña y un título; ejecuta instalador otra vez | Datos, hash y configuración conservados; código actualizado |
| Móvil / teclado | Ancho 375px, 768px y escritorio; tabulador y menú | Sin pérdida de acciones, etiquetas visibles y foco identificable |
| Temas | Selecciona Midnight Blue, Graphite Teal, Deep Violet, Cloud Blue, Warm Stone y Soft Lavender | Tres oscuros primero, valores exactos y contraste de textos/estados/foco; Midnight Blue predeterminado |
| Colores | Cambia un selector de color, guarda y recarga; prueba Restablecer | Tema personalizado persistente y regreso al tema original al guardar; aviso de contraste bajo cuando corresponda |
| Tema por cuenta | Guarda tema en una cuenta, ingresa con otra y vuelve a la primera en otra sesión | Cada cuenta conserva únicamente sus propias preferencias |
| Tema invitado | Sin sesión guarda un tema, recarga y navega al catálogo | Guardado en navegador sin modificar preferencias de cuentas |
| Colores maliciosos | POST directo con CSS arbitrario o un identificador de tema desconocido | Rechazo sin cambios ni ejecución de CSS |
| Tres demos sin cuentas | Consulta los ejemplos de Henry, Paul y Omar y revisa usuarios/servicios | No crea cuentas ni ofertas; los detalles no admiten reservas |
| Usar plantilla | Profesional carga cada ejemplo desde Mis servicios y luego publica uno personalizado | Cargar no escribe en base; publicar crea solo una oferta bajo la cuenta propia |
| Quitar demos | Profesional pulsa Quitar todos los ejemplos; entra con otro usuario y luego restaura | Preferencia personal persistente, otras cuentas y servicios reales intactos; restauración posible |
| Actualización | Cambia título, icono, precio y estado de tu oferta; oculta demos y reinstala | Ofertas, preferencias e historial conservados |
| Crear categoría | Profesional elige nueva categoría en su servicio, completa nombre y guarda; repite un nombre activo | Categoría y servicio guardados juntos, sin duplicados; no habilita edición global de categorías |
| Categoría desactivada | Intenta crear desde servicio un nombre de categoría desactivada | Rechazo sin reactivarla ni guardar el servicio |
| Iconos ampliados | Selecciona distintos iconos del catálogo y guarda | 45 opciones sin descripción visible, con etiquetas accesibles; identificadores arbitrarios rechazados |
| Foto de perfil | Cliente/profesional recorta PNG/JPG/WebP, reemplaza y elimina | JPEG interno 500 × 500, visible en perfil/cabecera/servicios; cambio propio únicamente y retorno a iniciales al eliminar |
| Foto inválida | PHP disfrazado de JPG, SVG, archivo que excede límites, dimensiones excesivas o POST sin CSRF | Rechazo sin cambiar la foto anterior ni dejar archivos de esas cargas |
| Banner | Profesional sube y recorta imagen horizontal/vertical, reemplaza o elimina | JPG 1500 × 800, visible en catálogo/detalle; archivo anterior eliminado solo al confirmar |
| Editor | Amplía, arrastra, usa rangos con teclado y cancela | Recorte ajustable, foco retenido en diálogo y selección previa conservada al cancelar |
| Vista previa | Cambia título, descripción, categoría, precio, icono, estado y banner | Tarjeta actualizada sin publicar; textos escapados, sin inyectar HTML |
| Ejemplos privados | Visita catálogo, crea oferta como profesional, edita, entra como ADMIN/cliente | Ejemplos únicamente abajo del formulario nuevo del profesional |
| Tema inicial | Abre navegador nuevo y otro con preferencia clara guardada | Oscuro para visitante nuevo; elección previa clara conservada |
| Fotos al actualizar | Vuelve a ejecutar instalación con foto existente | Registro y archivo conservados; no se copian fotos de la carpeta de trabajo |
| Cuentas separadas | Revisa tablas y repite ID 1 en ADMIN, PROFESIONAL y CLIENTE | Solo existen tres tablas activas de cuentas; las sesiones y operaciones no mezclan tipos |
| Nombres de FK | Consulta information_schema.key_column_usage | Cada FK activa tiene el mismo nombre que la PK referenciada |
| Correo entre tablas | Registra correo de profesional como cliente, también simultáneamente | Rechazo del duplicado entre tipos; vista unificada con una sola cuenta por correo |
| Cambio de tipo | ADMIN mueve una cuenta sin servicios/solicitudes | Cambia de tabla, conserva hash/preferencias/bitácora, invalida sesión del tipo anterior; no mueve cuentas con negocio asociado |
| Migración completa | Carga fixture v1 con historial y ejecuta instalador | IDs, claves, estados, fotos, atenciones y reseñas conservados; originales archivados, FK nuevas consistentes |
| Migración inválida | Cuenta ADMIN dueña de servicio o staging distinto del original | Detención sin borrar originales ni publicar datos incompletos |

`tests/run.py` comprueba sintaxis PHP/Python, validaciones y comportamiento del instalador con carpetas temporales. `tests/integration.py` levanta MariaDB y PHP aislados y recorre flujos HTTP reales; no usa la base de XAMPP. Con `--browser` añade pruebas Playwright/Chromium de temas, colores, persistencia y móvil, con capturas opcionales. La revisión completa de accesibilidad sigue siendo manual.

`tests/evidencias.py` usa el mismo entorno aislado para generar `security/evidencias/README.md`: el flujo funcional paso a paso y 27 pruebas de seguridad con lo observado en HTTP y en la base. Con `--capturas` añade imágenes tomadas con Chromium; requiere `playwright-core` accesible por `NODE_PATH`, por ejemplo: `NODE_PATH=/ruta/node_modules python3 tests/evidencias.py --capturas`.
