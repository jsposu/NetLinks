# Evidencias iniciales de seguridad y flujo funcional

Generado el 30/11/2026 19:14 con `python3 tests/evidencias.py --capturas`. Cada fila se ejecutó por HTTP contra una instalación desechable (MariaDB + PHP aislados, sin tocar XAMPP) y se verificó en la base de datos. Si un resultado no coincide con lo esperado, el script se detiene y no escribe este informe.

**Resultado: 27 pruebas de seguridad correctas · 10 pasos del flujo funcional completados.**

## Flujo funcional parcial

| # | Actor | Acción | Resultado observado |
| --- | --- | --- | --- |
| 1 | ADMIN / PROFESIONAL / CLIENTE | Ingreso con clave temporal y cambio obligatorio | Las tres cuentas acceden a su panel solo tras elegir una clave propia. |
| 2 | ADMIN | CRUD Categorías: crea y edita «Diseño gráfico y web» | categorias #4 = 'Diseño gráfico y web' |
| 3 | Visitante | Se registra como profesional | aprobacion = PENDIENTE |
| 4 | ADMIN | CRUD Usuarios: aprueba a Laura | aprobacion = APROBADA |
| 5 | PROFESIONAL | CRUD Servicios: publica y edita su servicio | servicios #1: precio 35.00, visible en catálogo: True |
| 6 | PROFESIONAL | Crea un horario con 2 cupos | disponibilidad #1: 2 cupos libres |
| 7 | CLIENTE | Módulo transaccional: reserva el horario | solicitud #1 PENDIENTE; cupos libres 2 → 1 |
| 8 | PROFESIONAL | Acepta y completa la atención | solicitud #1: COMPLETADA |
| 9 | CLIENTE | Deja una reseña de 5 estrellas | resenas: 1; detalle muestra la reseña: True |
| 10 | ADMIN | Consulta reportes y bitácora | 18 acciones registradas; últimas: RESENA, ESTADO_SOLICITUD, ESTADO_SOLICITUD, SOLICITUD |

## 1. Consultas PDO preparadas

| Caso | Ataque / acción | Esperado | Obtenido |
| --- | --- | --- | --- |
| Revisión estática del código | Buscar SQL sin preparar y variables de petición dentro de SQL | Todas las consultas de la web usan query() → prepare() + bindValue() | 63 llamadas a query(); db()->query/exec en la web: 0; $_GET/$_POST dentro de SQL: 0 ✅ |
| Inyección SQL en el buscador | GET ?q=' OR 1=1 --  | Se busca como texto literal: 0 resultados, sin error SQL | HTTP 200; «0 resultados» (hay 1 servicios activos); sin mensajes SQL ✅ |
| Inyección SQL en el login | correo = ' OR '1'='1 | Login rechazado, sin sesión | «Correo o contraseña incorrectos. Tres intentos fallidos bloquean la cuenta durante 15 minutos.» ✅ |
| ID manipulado en un POST | id = "1 OR 1=1" | Validación FILTER_VALIDATE_INT lo rechaza | «Identificador inválido.»; estado sigue COMPLETADA ✅ |

## 2. password_hash() y validación

| Caso | Ataque / acción | Esperado | Obtenido |
| --- | --- | --- | --- |
| Almacenamiento con password_hash() | SELECT password_hash FROM usuario_cliente | Hash bcrypt; nunca el texto plano | `$2y$10$qgdVLM4jvSmaCA5p53j1H.…` (60 caracteres); texto plano en la base: False ✅ |
| Política de contraseña en servidor | Registro con «12345678» | Rechazo: mín. 14, mayúscula, minúscula, número y símbolo | «La contraseña debe tener al menos 14 caracteres, una mayúscula, una minúscula, un número y…»; cuenta creada: 0 ✅ |
| password_verify() al cambiar la clave | Contraseña actual incorrecta | Rechazo sin modificar el hash | «La contraseña actual no coincide.»; hash sin cambios: True ✅ |
| Bloqueo por fuerza bruta | 3 contraseñas erróneas desde sesiones distintas y luego la correcta | Cuenta bloqueada 15 minutos; ni la clave correcta entra | intentos_fallidos = 3; «Usuario bloqueado. Espera 15 minutos desde el bloqueo o contacta al ad…» ✅ |

## 3. htmlspecialchars() en vistas

| Caso | Ataque / acción | Esperado | Obtenido |
| --- | --- | --- | --- |
| Script en las notas de una reserva | notas = <script>alert("XSS")</script> | Se muestra como texto con e() = htmlspecialchars() | HTML recibido: `&lt;script&gt;alert(&quot;XSS&quot;)&lt;/script&gt; Ne` ✅ |
| HTML en título y descripción de un servicio | titulo = <img src=x onerror=alert(1)> | Escapado en el catálogo público | `&lt;img src=x onerror=alert(1)&gt;` ✅ |
| Salidas dinámicas en vistas | Revisión estática de cada <?= … ?> en views/ | Todo valor dinámico pasa por e(); solo helpers que ya escapan | Expresiones sin e(): 0 ✅ |

## 4. Token CSRF

| Caso | Ataque / acción | Esperado | Obtenido |
| --- | --- | --- | --- |
| POST sin token | action=perfil sin campo csrf | Rechazo y ningún cambio | «El formulario venció. Recarga la página e inténtalo de nuevo.»; nombre sigue «Giovani» ✅ |
| POST con token falso | csrf = 000…000 (64 caracteres) | hash_equals() lo rechaza | «El formulario venció. Recarga la página e inténtalo de nuevo.» ✅ |
| Token de otra sesión | Cliente envía el token del ADMIN | Rechazo: el token está ligado a la sesión | «El formulario venció. Recarga la página e inténtalo de nuevo.» ✅ |
| Cobertura en formularios | Contar <form method="post"> y csrf() en views/ | Cada formulario POST incluye el token | 25 formularios POST · 25 tokens csrf() ✅ |

## 5. Control de rol avanzado

| Caso | Ataque / acción | Esperado | Obtenido |
| --- | --- | --- | --- |
| Cliente abre Gestión de Usuarios | GET ?page=usuarios como CLIENTE | HTTP 403 | HTTP 403 ✅ |
| Profesional abre Reportes | GET ?page=reportes como PROFESIONAL | HTTP 403 | HTTP 403 ✅ |
| Cliente fuerza una acción de ADMIN | POST action=categoria como CLIENTE | Denegado en el servidor | «No tienes permiso para esta acción.» ✅ |
| Propiedad de recursos (IDOR) | Laura edita/desactiva el servicio #1 de Andrés | HTTP 403 y servicio intacto | GET HTTP 403; POST «El servicio no existe o no te pertenece.»; estado ACTIVO ✅ |
| Transición no permitida al cliente | Cliente intenta ACEPTAR una solicitud | Solo el profesional dueño acepta/completa | «No puedes realizar ese cambio de estado.» ✅ |
| Autoaprobación de profesional | Registro con campo extra aprobacion=APROBADA | Queda PENDIENTE y no puede entrar | aprobacion = PENDIENTE; «Tu cuenta profesional está pendiente de aprobación por el ad…» ✅ |
| Contraseña temporal restringe el acceso | Cuenta con password_temporal=1 abre ?page=solicitudes | Redirige a Perfil hasta cambiar la clave | Muestra «Cambia tu contraseña temporal» ✅ |
| Revalidación en cada petición | ADMIN desactiva una cuenta con sesión abierta | La siguiente petición ya no está autenticada | La sesión abierta recibe «Inicia sesión para continuar.» ✅ |
| ADMIN no puede desactivarse | ADMIN se desactiva a sí mismo | Rechazo para no perder la administración | «No puedes desactivar tu propia cuenta.» ✅ |

## 6. Sesión, cabeceras y auditoría

| Caso | Ataque / acción | Esperado | Obtenido |
| --- | --- | --- | --- |
| Cookie de sesión | Set-Cookie de netlinks_session | HttpOnly y SameSite=Lax | `netlinks_session=…; path=/; HttpOnly; SameSite=Lax` ✅ |
| Cabeceras de seguridad | Respuesta de cualquier página | CSP, X-Frame-Options DENY, nosniff, no-store | CSP `default-src 'self'; style-src 'self'; script-src…`; X-Frame-Options DENY; nosniff; no-store ✅ |
| Bitácora de auditoría | SELECT DISTINCT accion FROM bitacora | Inicios, fallos, bloqueos y cambios quedan registrados | `APROBACION_PROFESIONAL,BLOQUEO_LOGIN,CATEGORIA,ESTADO_SOLICITUD,HORARIO,INSTALACION,LOGIN,LOGIN_FALLIDO,PASSWORD,REGISTRO,RESENA,SERVICIO,SOLICITUD,USUARIO` ✅ |

### Notas de la revisión estática

- Los únicos `->query()` directos están en el instalador (app/schema.php, bin/install-local.php), sin datos del usuario.
- En la web, los nombres de tabla/columna interpolados provienen de listas fijas (`ACCOUNT_TABLES`, `ACCOUNT_FIELDS`); todos los valores, incluidos `LIMIT`/`OFFSET`, van ligados con su tipo PDO.
- `$content` en `layout.php` es HTML ya generado (y escapado) por la vista; no contiene datos sin procesar.

## Capturas

**Catálogo público (lectura del CRUD de servicios)**

![Catálogo público (lectura del CRUD de servicios)](img/01-catalogo.jpg)

**Inyección SQL en el buscador: «' OR 1=1 --» se trata como texto (0 resultados)**

![Inyección SQL en el buscador: «' OR 1=1 --» se trata como texto (0 resultados)](img/02-sqli-busqueda.jpg)

**Tres intentos fallidos: la cuenta se bloquea 15 minutos, incluso con la clave correcta**

![Tres intentos fallidos: la cuenta se bloquea 15 minutos, incluso con la clave correcta](img/03-bloqueo-fuerza-bruta.jpg)

**Cliente: detalle del servicio y formulario de reserva (módulo transaccional)**

![Cliente: detalle del servicio y formulario de reserva (módulo transaccional)](img/04-detalle-reserva.jpg)

**XSS: la nota <script>alert("XSS")</script> se muestra como texto**

![XSS: la nota <script>alert("XSS")</script> se muestra como texto](img/05-xss-escapado.jpg)

**Cliente intenta abrir Gestión de Usuarios: HTTP 403**

![Cliente intenta abrir Gestión de Usuarios: HTTP 403](img/06-rol-denegado.jpg)

**Formulario enviado sin token CSRF: rechazado y sin cambios**

![Formulario enviado sin token CSRF: rechazado y sin cambios](img/07-csrf-rechazado.jpg)

**CRUD de Servicios: crear, editar, listar y desactivar**

![CRUD de Servicios: crear, editar, listar y desactivar](img/08-crud-servicios.jpg)

**Flujo: solicitud COMPLETADA con reseña del cliente**

![Flujo: solicitud COMPLETADA con reseña del cliente](img/09-flujo-solicitudes.jpg)

**CRUD de Categorías: crear, editar, desactivar y reactivar**

![CRUD de Categorías: crear, editar, desactivar y reactivar](img/10-crud-categorias.jpg)

**CRUD de Usuarios: aprobación, estado, bloqueo y baja lógica**

![CRUD de Usuarios: aprobación, estado, bloqueo y baja lógica](img/11-crud-usuarios.jpg)

**Bitácora: inicios de sesión, intentos fallidos, bloqueos y cambios**

![Bitácora: inicios de sesión, intentos fallidos, bloqueos y cambios](img/12-bitacora.jpg)

