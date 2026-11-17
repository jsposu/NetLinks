# Pruebas de aceptación

Ejecuta en una instalación local de prueba. No hagas pruebas de seguridad en servicios ajenos.

| Caso | Pasos | Resultado esperado |
| --- | --- | --- |
| Registro | Crea cliente y profesional, prueba correo repetido | Registro válido y rechazo del duplicado; no es posible registrarse como ADMIN |
| Login | Credenciales correctas/incorrectas; usuario inactivo | Inicio válido, mensaje genérico y denegación del inactivo |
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

`tests/run.py` comprueba sintaxis PHP, validaciones y comportamiento del instalador con carpetas temporales. `tests/integration.py` levanta MariaDB y PHP aislados y recorre flujos HTTP reales; no usa la base de XAMPP. La revisión visual y de accesibilidad sigue siendo manual.
