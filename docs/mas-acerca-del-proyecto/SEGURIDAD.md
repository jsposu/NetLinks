# Seguridad y Gestión de Usuarios

[Índice](README.md) · [README principal](../../README.md)

## Administración de cuentas

En **Gestión de Usuarios**, ADMIN puede crear, editar y desactivar cuentas, aprobar o rechazar profesionales y gestionar bloqueos. La lista **Usuarios** permite filtrar **Todos / Pendientes / Bloqueados**.

Las cuentas están en `usuario_admin`, `usuario_profesional` y `usuario_cliente`. Sesiones y acciones usan tipo + ID, porque el mismo número puede existir en tablas distintas. La lista unificada usa `vista_usuarios`, solo de lectura. El correo no puede repetirse entre tipos: las altas y cambios de correo/tipo se serializan en PHP mediante un bloqueo de MySQL.

- **Registro profesional:** empieza **PENDIENTE**. No permite iniciar sesión, publicar ni realizar acciones hasta que ADMIN pulse **Aprobar** o cambie la aprobación desde **Editar**. También puede rechazarla o volver a dejarla pendiente.
- **Clientes:** pueden registrarse y entrar sin aprobación.
- **Profesionales creados por ADMIN:** pueden quedar aprobados directamente.
- **Cuentas anteriores:** la migración las conserva aprobadas para no bloquear a profesionales que ya usaban el sistema.

## Intentos y bloqueo

Tres fallos consecutivos de login bloquean la cuenta durante **15 minutos desde el tercer fallo**. El contador se guarda por usuario en MySQL: cambiar de navegador, cookies o sesión no lo evita. Los intentos durante el bloqueo no extienden el plazo.

El usuario puede esperar o contactar al administrador. ADMIN dispone de **Desbloquear / reiniciar intentos** y **Bloquear 15 minutos**. Un inicio correcto reinicia los intentos. El vencimiento no requiere un cron.

Desbloquear no aprueba una cuenta pendiente, no reactiva una cuenta inactiva y no restablece contraseñas. Bloquear, desactivar o retirar aprobación también impide usar sesiones abiertas en la siguiente petición.

## Contraseñas y cuentas demo

Las claves iniciales publicadas en el [README principal](../../README.md#cuentas-de-demostración) son temporales y solo para demostración local. Al primer ingreso solo se puede cambiar la contraseña desde Perfil o cerrar sesión. La nueva debe ser diferente; el instalador no restablece una clave personalizada.

Todas las contraseñas nuevas requieren:

- Al menos **14 caracteres**.
- Una **mayúscula**, una **minúscula**, un **número** y un **carácter especial**. Un espacio no cuenta como carácter especial.
- Máximo **72 bytes**, por el límite de bcrypt.

Se valida en PHP y en los formularios de registro, administración y cambio de clave. Se almacena un hash, nunca la contraseña en texto plano.

El dominio `@netlinks.pa` identifica las tres cuentas base de demostración; no se envía correo ni se acredita propiedad del dominio.

## Controles técnicos y producción

Los detalles de consultas preparadas, CSRF, sesiones, permisos, validación de fotos, CSP y restricciones de archivos están en [Controles de seguridad](../../security/SEGURIDAD.md).

La plantilla es académica para XAMPP local, no una auditoría profesional ni un servicio endurecido para Internet. Antes de publicarla, cambia las claves demo, configura HTTPS, un usuario SQL limitado, respaldos y un DocumentRoot exclusivo para `public/`. Añade protección por IP, verificación de correo, recuperación de contraseña, expiración por inactividad y monitorización.
