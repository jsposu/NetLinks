# Del PPT a la aplicación

Fuente: `NetLinks-Entregable1.pptx`, 8 diapositivas. Tema: portal de servicios profesionales. Equipo: Joseph Gantes, Henry Ramirez, Omar Herrera y Paul Zerpa. UTP · FISC · Desarrollo Web.

| Requisito | Implementación |
| --- | --- |
| ADMIN, PROFESIONAL y CLIENTE; acceso validado en PHP | `app/bootstrap.php`: `require_role`; `app/actions.php`: validación por acción y propietario; rutas restringidas en `public/index.php` |
| Usuarios: crear, editar, desactivar, rol y estado | `views/usuarios.php`; bajas lógicas para conservar historial |
| Catálogo con búsqueda y categoría | `views/catalogo.php`, paginación de nueve tarjetas |
| CRUD de servicios del profesional | `views/servicios.php`; eliminación lógica por desactivación |
| Categorías administrables | `views/categorias.php` |
| Horarios con fecha, horas y cupos | `views/horarios.php`; cierre a nuevas reservas, validación de solapamientos por servicio |
| Solicitud transaccional | Acción `reservar`: transacción InnoDB y `SELECT … FOR UPDATE` del horario |
| PENDIENTE → ACEPTADA → COMPLETADA / CANCELADA | Acción `estado_solicitud`; cancelación por dueño/cliente; cupo se devuelve una sola vez |
| Reseña de 1–5, solo atención completada | Acción `resena`; propietario, estado y llave única por solicitud |
| Perfil y cambio de contraseña | `views/perfil.php`; verifica contraseña actual |
| Reportes básicos y bitácora ADMIN | `views/reportes.php`; usuarios por rol, servicios por categoría, solicitudes por estado y reseñas; bitácora paginada |
| Ocho entidades y relaciones del PPT | `database/schema.sql`: roles, usuarios, categorías, servicios, disponibilidad, solicitudes, reseñas y bitácora |
| Paleta, tipografías y adaptabilidad | `public/assets/css/styles.css`: variables exactas del PPT, Georgia/Calibri con alternativas locales |
| Seguridad y mensajes | `security/SEGURIDAD.md`; consultas preparadas, escape HTML, CSRF, sesiones y mensajes sin datos técnicos |

## Decisiones de la plantilla

- El catálogo es público. El registro solo permite cliente o profesional; ADMIN se crea por consola o por otro administrador.
- ADMIN supervisa todos los registros. La creación normal de servicios usa al usuario actual como propietario; un ADMIN puede crear servicios administrativos y editar los demás.
- No se borran físicamente usuarios, categorías, servicios ni horarios: el estado conserva las relaciones y el historial.
- Los cupos son por horario de un servicio. No se bloquean horarios entre servicios distintos del mismo profesional; esto queda como posible ampliación.
- Una cancelación puede hacerse antes o después de la fecha mientras la atención no esté completada. La aplicación no impone pagos ni penalizaciones.
- El precio mostrado es el precio actual del catálogo. No hay cobros, facturas ni registros de ingresos; no forman parte del PPT.
- Las reseñas no se inventan: la demo empieza sin reseñas ni solicitudes.
- El instalador añade explícitamente `usuarios.password_temporal` si falta y migra los correos de las tres cuentas demo a `@netlinks.pa`, sin restablecer contraseñas personalizadas. Las nuevas cuentas demo deben cambiar su clave temporal antes de operar. Para otros cambios de columnas se debe preparar una migración explícita, con respaldo previo.

## Próximos cambios sugeridos

1. Ajustar textos y tarjetas, sin tocar la lógica de permisos.
2. Agregar campos al perfil y migraciones versionadas.
3. Añadir paginación a la gestión de servicios, usuarios y solicitudes cuando aumenten los datos.
4. Añadir recuperación de contraseña, verificación de correo y límites de acceso persistentes antes de publicar en Internet.
5. Guardar evidencias de pruebas para las entregas del 23 y 30 de noviembre y la entrega final de diciembre.
