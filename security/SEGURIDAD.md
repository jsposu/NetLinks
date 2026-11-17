# Seguridad de la plantilla

Implementado:

- `password_hash` / `password_verify`; no se almacena texto plano.
- Política de contraseña: mínimo 14 caracteres, una mayúscula, una minúscula, un número y un carácter especial que no sea espacio; máximo 72 bytes para bcrypt. Validación en servidor y formularios.
- Tres claves temporales demo diferentes, documentadas públicamente solo para uso local. El indicador persistente `password_temporal` impide acceder a módulos o ejecutar acciones excepto cambiar la clave y cerrar sesión; el cambio no permite reutilizar la temporal y desactiva el indicador. La reinstalación no reactiva ese indicador ni restablece claves personalizadas.
- Sentencias preparadas PDO sin emulación; IDs y estados validados.
- Escape de contenido dinámico con `htmlspecialchars` (incluye reseñas y notas).
- Token CSRF en todos los POST, incluido login y cierre de sesión.
- Roles y propiedad en cada acción del servidor; no basta con ocultar botones.
- Consultar usuario activo y rol vigente en cada petición; desactivar invalida su acceso en la siguiente petición.
- Regeneración de ID al iniciar/cerrar sesión y cambiar contraseña; cookies HttpOnly, SameSite=Lax y Secure si se usa HTTPS.
- Cupos bajo transacción InnoDB; bloqueo del horario; cancelación idempotente respecto al cupo; reseña única.
- Cabeceras CSP, antienmarcado, no-sniff y no-store.
- El directorio público no contiene configuración, SQL ni código del instalador. `.htaccess` protege los directorios privados en Apache.
- Errores internos solo en el registro de PHP/Apache, nunca en el mensaje visible.
- Limitación básica de intentos de login por sesión: 8 en 5 minutos.

## Antes de usar en producción

Esta es una base académica para XAMPP local, no un servicio endurecido para Internet. Cambia las tres claves de demostración; no uses root de MySQL en un servidor público. Configura HTTPS, un usuario SQL limitado, copias de seguridad y un DocumentRoot apuntando exclusivamente a `public/`. El bloqueo de intentos por sesión se puede eludir borrando cookies; reemplázalo por uno persistente por cuenta/IP. Añade verificación de correo, recuperación de contraseña, expiración por inactividad y monitorización. No publiques `.env`, el PPT ni los scripts.

Pruebas y resultados esperados: `tests/PRUEBAS.md`. El bloqueo de archivos depende de que Apache permita `.htaccess` (`AllowOverride`) y tenga `mod_rewrite`; con otro servidor, configura reglas equivalentes.
