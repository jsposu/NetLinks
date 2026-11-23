# Del PPT a la aplicación

Fuente: `NetLinks-Entregable1.pptx`, 8 diapositivas. Tema: portal de servicios profesionales. Equipo: Joseph Gantes, Henry Ramirez, Omar Herrera y Paul Zerpa. UTP · FISC · Desarrollo Web.

| Requisito | Implementación |
| --- | --- |
| ADMIN, PROFESIONAL y CLIENTE; acceso validado en PHP | `app/bootstrap.php`: `require_role`; `app/actions.php`: validación por acción y propietario; rutas restringidas en `public/index.php` |
| Gestión de Usuarios: crear, editar, desactivar, rol y estado | `views/usuarios.php`; bajas lógicas, aprobación profesional y desbloqueo administrativo |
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
| Paleta, tipografías y adaptabilidad | Paleta original del PPT conservada como tema; por solicitud posterior, tipografía de sistema estilo Apple en toda la interfaz en lugar de Georgia/Calibri |
| Seguridad y mensajes | `security/SEGURIDAD.md`; consultas preparadas, escape HTML, CSRF, sesiones y mensajes sin datos técnicos |

## Decisiones de la plantilla

- El catálogo es público. El registro solo permite cliente o profesional; ADMIN se crea por consola o por otro administrador.
- Los nuevos registros profesionales requieren aprobación de ADMIN para acceder. Los clientes no la requieren; cuentas anteriores y profesionales creados por ADMIN pueden conservar aprobación directa. Aprobación, estado activo y bloqueo de acceso son controles independientes.
- Tres fallos de login bloquean la cuenta durante 15 minutos, con contador persistente y bloqueo transaccional. ADMIN puede desbloquear o bloquear manualmente desde Gestión de Usuarios.
- ADMIN supervisa todos los registros. La creación normal de servicios usa al usuario actual como propietario; un ADMIN puede crear servicios administrativos y editar los demás.
- No se borran físicamente usuarios, categorías, servicios ni horarios: el estado conserva las relaciones y el historial.
- Los cupos son por horario de un servicio. No se bloquean horarios entre servicios distintos del mismo profesional; esto queda como posible ampliación.
- Una cancelación puede hacerse antes o después de la fecha mientras la atención no esté completada. La aplicación no impone pagos ni penalizaciones.
- El precio mostrado es el precio actual del catálogo. No hay cobros, facturas ni registros de ingresos; no forman parte del PPT.
- Las reseñas no se inventan: la demo empieza sin reseñas ni solicitudes.
- El instalador añade explícitamente `usuarios.password_temporal`, `usuarios.tema_preferencias`, `usuarios.mostrar_demos` y `servicios.icono` si faltan y migra los correos de las tres cuentas demo base a `@netlinks.pa`, sin restablecer contraseñas personalizadas. Las nuevas cuentas base deben cambiar su clave temporal antes de operar. Para otros cambios de columnas se debe preparar una migración explícita, con respaldo previo.
- También migra `aprobacion`, `intentos_fallidos` y `bloqueado_hasta`, conservando aprobadas las cuentas existentes. Renombra las cuentas demo con sus nombres originales a Giovani Sanchez y Andres Sinclair sin cambiar claves ni historial.

## Personalización y plantillas (ampliación)

- Se mantiene la paleta del PPT como tema original, con un rediseño minimalista e iconos SVG más grandes.
- Ajustes ofrece seis temas, colores personalizados, vista previa, comprobación informativa de contraste y restablecimiento. La apariencia por cuenta se guarda en la tabla usuarios; la del invitado, en su navegador. Se conservan las ocho tablas del modelo.
- Los seis temas se organizan en Vino, Bosque y Océano, cada uno con versión clara y oscura. Se conservan las preferencias personalizadas y se interpretan los identificadores de temas antiguos.
- Tres demos visuales: Henry Ramirez (computadoras), Paul Zerpa (traducción español–inglés), Omar Herrera (consultoría de redes sociales para veterinarias). No crean cuentas ni servicios, no tienen horarios ni reservas. Un profesional puede cargar una demo como borrador propio y decidir si la publica.
- Cada cuenta administra únicamente sus ofertas, puede ampliar descripciones, cambiar iconos, precios y horarios o agregar nuevos servicios. ADMIN mantiene supervisión global.
- Quitar todos los ejemplos solo cambia la preferencia personal del profesional, sin afectar a otras cuentas. Se pueden restaurar. La actualización no borra ofertas antiguas ni repone valores que los profesionales hayan editado.
- Profesionales pueden crear una categoría al guardar su servicio; reutiliza nombres activos existentes y no permite reactivar una categoría deshabilitada por ADMIN. El selector tiene 45 iconos SVG sin descripción visible.
- Clientes, profesionales y ADMIN pueden subir y quitar fotos desde Perfil. `usuarios.foto_perfil` conserva el nombre interno; los archivos se guardan en `storage/avatars/`, se recodifican y no se sobrescriben al actualizar.

## Próximos cambios sugeridos

1. Ajustar textos y tarjetas, sin tocar la lógica de permisos.
2. Agregar campos al perfil y migraciones versionadas.
3. Añadir paginación a la gestión de servicios, usuarios y solicitudes cuando aumenten los datos.
4. Añadir recuperación de contraseña, verificación de correo y límites de solicitudes por IP antes de publicar en Internet.
5. Guardar evidencias de pruebas para las entregas del 23 y 30 de noviembre y la entrega final de diciembre.
