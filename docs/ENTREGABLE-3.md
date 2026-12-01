# Entregable 3 · Versión avanzada de seguridad

NetLinks · Portal de servicios profesionales · UTP · FISC · Desarrollo Web.
Las evidencias reproducibles están en [`security/evidencias/`](../security/evidencias/README.md).

| Requisito | Estado | Dónde verlo |
| --- | --- | --- |
| 1. Mínimo 2 módulos CRUD completos | ✅ 3 módulos: Servicios, Categorías y Usuarios | Secciones 1 y 5 |
| 2. Módulo principal transaccional iniciado | ✅ Reservas con cupos bajo transacción | Sección 2 |
| 3. Medidas de seguridad | ✅ PDO, `password_hash()`, `htmlspecialchars()`, CSRF y roles | Sección 3 |
| 4. Evidencias iniciales de seguridad | ✅ 27 pruebas automáticas y 12 capturas | Sección 4 |
| 5. Flujo funcional parcial | ✅ Registro → reserva → reseña, de punta a punta | Sección 5 |

---

## 1. Módulos CRUD

La eliminación es **lógica** (estado `INACTIVO`): conserva el historial y las llaves foráneas de solicitudes y reseñas. Toda acción valida rol, CSRF y propiedad en el servidor y queda en la bitácora.

| Operación | Servicios (PROFESIONAL / ADMIN) | Categorías (ADMIN) | Usuarios (ADMIN) |
| --- | --- | --- | --- |
| **Crear** | `servicio` con `id=0` · [actions.php:97](../app/actions.php#L97) | `categoria` con `id=0` · [actions.php:207](../app/actions.php#L207) | `usuario` con `id=0` · [actions.php:227](../app/actions.php#L227) |
| **Leer** | Catálogo con búsqueda y paginación, detalle, «Mis ofertas» · `views/catalogo.php`, `views/detalle.php`, `views/servicios.php` | Listado con número de servicios · `views/categorias.php` | Tabla con filtros Todos / Pendientes / Bloqueados · `views/usuarios.php` |
| **Actualizar** | Título, descripción, precio, categoría, icono, banner y estado | Nombre, descripción y estado | Datos, rol, estado, aprobación y contraseña |
| **Eliminar (baja lógica)** | `desactivar_servicio` · [actions.php:140](../app/actions.php#L140) | `estado_categoria` (Desactivar / Reactivar) · [actions.php:217](../app/actions.php#L217) | `estado_usuario` (Desactivar / Reactivar) · [actions.php:278](../app/actions.php#L278) |
| Regla de negocio | Un profesional solo gestiona sus servicios (`service_owned`) | Inactiva → sus servicios salen del catálogo | ADMIN no puede desactivarse; la sesión del usuario desactivado se invalida en su siguiente petición |

Hay además un CRUD parcial de **Horarios** (crear, listar y cerrar) en `views/horarios.php`.

## 2. Módulo transaccional: reservas

Ciclo: **PENDIENTE → ACEPTADA → COMPLETADA**, o **CANCELADA** desde PENDIENTE o ACEPTADA.

- **Reservar** · [actions.php:167](../app/actions.php#L167): `transaction()` + `SELECT … FOR UPDATE` sobre el horario. Comprueba estado, cupo, fecha futura, servicio/profesional/categoría activos y que no exista una solicitud duplicada; después descuenta el cupo e inserta la solicitud. Si algo falla, `rollBack()` y no cambia nada.
- **Cambiar estado** · [actions.php:180](../app/actions.php#L180): bloquea horario → solicitud siempre en el mismo orden para evitar interbloqueos. Cancelar devuelve el cupo **una sola vez** (`cupos_disponibles < cupos_total`).
- **Reseña** · [actions.php:197](../app/actions.php#L197): solo el cliente dueño, solo atenciones COMPLETADAS, y única por solicitud (UNIQUE en la base).
- Probado en `tests/integration.py`: dos clientes compiten por el último cupo a la vez y solo uno lo obtiene; una cancelación repetida no duplica el cupo.

## 3. Medidas de seguridad

| Medida | Implementación |
| --- | --- |
| **PDO preparado en toda consulta** | Toda la web consulta mediante `query()` · [bootstrap.php:48](../app/bootstrap.php#L48): `prepare()` + `bindValue()` con el tipo de cada valor (`PARAM_INT`, `PARAM_STR`, `PARAM_NULL`), incluidos `LIMIT` y `OFFSET`. `ATTR_EMULATE_PREPARES=false` obliga a usar sentencias preparadas reales del servidor. Los nombres de tabla/columna solo salen de listas fijas (`ACCOUNT_TABLES`, `ACCOUNT_FIELDS`). |
| **`password_hash()` y validación** | Registro, alta por ADMIN y cambio de clave usan `password_hash(…, PASSWORD_DEFAULT)` (bcrypt). Login y cambio de clave usan `password_verify()` · [auth.php:26](../app/auth.php#L26). La política se valida en el servidor · [bootstrap.php:123](../app/bootstrap.php#L123): 14+ caracteres, mayúscula, minúscula, número y símbolo. Tres fallos bloquean la cuenta 15 minutos. |
| **`htmlspecialchars()` en vistas** | `e()` · [bootstrap.php:65](../app/bootstrap.php#L65) = `htmlspecialchars(…, ENT_QUOTES \| ENT_SUBSTITUTE, 'UTF-8')`. Toda expresión `<?= … ?>` dinámica en `views/` pasa por `e()`, y el script de evidencias lo verifica. Además, una CSP sin `unsafe-inline` bloquea scripts inyectados. |
| **Token CSRF** | `csrf()` / `check_csrf()` · [bootstrap.php:93](../app/bootstrap.php#L93): 32 bytes de `random_bytes`, ligado a la sesión, comparado con `hash_equals()` antes de **cualquier** acción POST (incluidos login y logout). Se regenera al iniciar sesión y al cambiar la contraseña. |
| **Control de rol avanzado** | Ver la tabla siguiente. |

**Control de rol en capas.** No basta con ocultar botones: cada capa se valida en el servidor.

1. **Ruta:** `public/index.php` asocia cada página con sus roles; `require_role()` responde 403.
2. **Acción:** cada `case` de `handle_action()` llama a `require_role([...])`.
3. **Propiedad del recurso:** `service_owned()` para servicios y horarios. En solicitudes se distingue entre profesional dueño y cliente dueño; el cliente solo puede cancelar.
4. **Estado de la cuenta, revalidado en cada petición** (`user()`): activo, aprobado (profesionales) y sin bloqueo. Si el ADMIN desactiva o bloquea una cuenta, el cambio aplica en la siguiente petición.
5. **Contraseña temporal:** obliga a cambiar la clave antes de cualquier otra operación.
6. **Identidad tipo + ID:** las cuentas están en tres tablas, así que el cliente #1 nunca hereda permisos del ADMIN #1.
7. **Protección del administrador:** el ADMIN no puede desactivarse, bloquearse ni quitarse el rol a sí mismo.

| Página / acción | ADMIN | PROFESIONAL | CLIENTE | Visitante |
| --- | :-: | :-: | :-: | :-: |
| Catálogo y detalle | ✅ | ✅ | ✅ | ✅ |
| Servicios y horarios | todos | solo propios | ❌ | ❌ |
| Reservar y reseñar | ❌ | ❌ | solo propias | ❌ |
| Aceptar / completar solicitud | ✅ | solo de sus servicios | ❌ | ❌ |
| Cancelar solicitud | ✅ | solo de sus servicios | solo propias | ❌ |
| Usuarios, categorías y reportes | ✅ | ❌ | ❌ | ❌ |

Otras medidas: sesión HttpOnly + SameSite=Lax con `session.use_strict_mode` y regeneración de ID, cabeceras CSP / X-Frame-Options / nosniff / no-store, errores técnicos solo en el log, subida de imágenes validada y recodificada, y archivos privados fuera de `public/`. El detalle completo está en [`security/SEGURIDAD.md`](../security/SEGURIDAD.md).

## 4. Evidencias de seguridad

```bash
python3 tests/run.py                       # sintaxis, validaciones e instalador
python3 tests/integration.py               # 92 comprobaciones HTTP + base de datos
python3 tests/evidencias.py --capturas     # informe de evidencias + capturas
```

El informe [`security/evidencias/README.md`](../security/evidencias/README.md) documenta 27 ataques y verificaciones. Cada uno se ejecuta contra una instalación desechable y se comprueba en la base de datos:

- Inyección SQL en el buscador, en el login y en IDs.
- Hash bcrypt almacenado, política de contraseña y fuerza bruta.
- XSS en notas y en servicios.
- POST sin token, con token falso y con el token de otra sesión.
- Acceso a páginas y acciones de otro rol, IDOR entre profesionales, autoaprobación y revalidación de sesión.
- Cookies, cabeceras y bitácora.

Incluye 12 capturas, en [`security/evidencias/img/`](../security/evidencias/img).

## 5. Flujo funcional parcial

```text
Visitante ──registro──▶ Profesional PENDIENTE ──ADMIN aprueba──▶ Profesional activo
Profesional ──publica servicio + horario (cupos)──▶ Catálogo público
Cliente ──reserva (transacción, cupo −1)──▶ Solicitud PENDIENTE
Profesional ──acepta──▶ ACEPTADA ──completa──▶ COMPLETADA
Cliente ──reseña 1–5──▶ Detalle del servicio      ADMIN ──▶ Reportes y bitácora
```

El recorrido completo, con el resultado de cada paso leído de la base, aparece en la primera tabla de las evidencias. Para probarlo a mano, usa las cuentas de demostración del [README](../README.md#cuentas-de-demostración).

**Pendiente para la entrega final:** recuperación de contraseña, verificación de correo, límite de peticiones por IP, edición de horarios y paginación en la gestión de usuarios y solicitudes.
