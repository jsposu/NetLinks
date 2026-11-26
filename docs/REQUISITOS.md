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
| Entidades y relaciones del PPT, ajustadas por solicitud posterior | Modelo actual: nueve tablas; las cuentas se separan en `usuario_admin`, `usuario_profesional` y `usuario_cliente`. No hay tabla activa `usuarios` ni `roles`. |
| Paleta, tipografías y adaptabilidad | Paleta original del PPT conservada como tema; por solicitud posterior, tipografía de sistema estilo Apple en toda la interfaz en lugar de Georgia/Calibri |
| Seguridad y mensajes | `security/SEGURIDAD.md`; consultas preparadas, escape HTML, CSRF, sesiones y mensajes sin datos técnicos |

## Decisiones de la plantilla

- El catálogo es público. El registro solo permite cliente o profesional; ADMIN se crea por consola o por otro administrador.
- Los nuevos registros profesionales requieren aprobación de ADMIN para acceder. Los clientes no la requieren; cuentas anteriores y profesionales creados por ADMIN pueden conservar aprobación directa. Aprobación, estado activo y bloqueo de acceso son controles independientes.
- Tres fallos de login bloquean la cuenta durante 15 minutos, con contador persistente y bloqueo transaccional. ADMIN puede desbloquear o bloquear manualmente desde Gestión de Usuarios.
- ADMIN supervisa todos los registros. Un profesional publica sus propios servicios; ADMIN selecciona un profesional activo y aprobado como propietario al crear o reasignar una oferta.
- No se borran físicamente usuarios, categorías, servicios ni horarios: el estado conserva las relaciones y el historial.
- Los cupos son por horario de un servicio. No se bloquean horarios entre servicios distintos del mismo profesional; esto queda como posible ampliación.
- Una cancelación puede hacerse antes o después de la fecha mientras la atención no esté completada. La aplicación no impone pagos ni penalizaciones.
- El precio mostrado es el precio actual del catálogo. No hay cobros, facturas ni registros de ingresos; no forman parte del PPT.
- Las reseñas no se inventan: la demo empieza sin reseñas ni solicitudes.
- El modelo actual separa las cuentas en tres tablas físicas. Cada PK se llama `id_<entidad>` y las FK repiten exactamente ese nombre. `vista_usuarios` es una unión de consulta, no una tabla común. Login, fotos y acciones administrativas usan tipo + ID.
- El instalador migra el modelo anterior a tablas nuevas y conserva los originales como `respaldo_v1_*`, sin borrar hashes, preferencias, bloqueos o historial. Las cuentas antiguas sin campo de aprobación se conservan aprobadas. El renombrado demo a Giovani Sanchez y Andres Sinclair sigue siendo idempotente.

## Personalización y plantillas (ampliación)

- Se mantiene la paleta del PPT como tema original, con un rediseño minimalista e iconos SVG más grandes.
- Ajustes ofrece seis temas, colores personalizados, vista previa, comprobación informativa de contraste y restablecimiento. La apariencia se guarda en la tabla del tipo de cuenta; la del invitado, en su navegador.
- Las seis paletas son Midnight Blue (predeterminada), Graphite Teal y Deep Violet —oscuras y primero—, seguidas de Cloud Blue, Warm Stone y Soft Lavender. Usan tokens semánticos, conservan colores personalizados y traducen identificadores anteriores.
- Tres demos visuales: Henry Ramirez (computadoras), Paul Zerpa (traducción español–inglés), Omar Herrera (consultoría de redes sociales para veterinarias). No crean cuentas ni servicios, no tienen horarios ni reservas. Un profesional puede cargar una demo como borrador propio y decidir si la publica.
- Cada cuenta administra únicamente sus ofertas, puede ampliar descripciones, cambiar iconos, precios y horarios o agregar nuevos servicios. ADMIN mantiene supervisión global.
- Quitar todos los ejemplos solo cambia la preferencia personal del profesional, sin afectar a otras cuentas. Se pueden restaurar. La actualización no borra ofertas antiguas ni repone valores que los profesionales hayan editado.
- Profesionales pueden crear una categoría al guardar su servicio; reutiliza nombres activos existentes y no permite reactivar una categoría deshabilitada por ADMIN. El selector tiene 45 iconos SVG sin descripción visible.
- Clientes, profesionales y ADMIN pueden subir y quitar fotos desde Perfil. El campo `foto_perfil` de su tabla conserva el nombre interno; los archivos se guardan en `storage/avatars/`, se recodifican y no se sobrescriben al actualizar. La URL identifica tipo e ID para evitar cruces.

## Próximos cambios sugeridos

1. Ajustar textos y tarjetas, sin tocar la lógica de permisos.
2. Agregar campos al perfil y migraciones versionadas.
3. Añadir paginación a la gestión de servicios, usuarios y solicitudes cuando aumenten los datos.
4. Añadir recuperación de contraseña, verificación de correo y límites de solicitudes por IP antes de publicar en Internet.
5. Guardar evidencias de pruebas para las entregas del 23 y 30 de noviembre y la entrega final de diciembre.
