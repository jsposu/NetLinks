# Seguridad de la plantilla

Implementado:

- `password_hash` / `password_verify`; no se almacena texto plano.
- Política de contraseña: mínimo 14 caracteres, una mayúscula, una minúscula, un número y un carácter especial que no sea espacio; máximo 72 bytes para bcrypt. Validación en servidor y formularios.
- Tres claves temporales demo diferentes (cuentas base), documentadas públicamente solo para uso local. El indicador persistente `password_temporal` impide acceder a módulos o ejecutar acciones excepto cambiar la clave y cerrar sesión; el cambio no permite reutilizar la temporal y desactiva el indicador. La reinstalación no reactiva ese indicador ni restablece claves personalizadas.
- Henry, Paul y Omar son solo contenido de ejemplo: no tienen cuentas, contraseñas ni servicios reservables. Copiar una plantilla solo carga un formulario; publicar exige sesión profesional, CSRF, validaciones y propiedad. Quitar ejemplos modifica únicamente la preferencia de quien realiza la acción, nunca servicios reales.
- Sentencias preparadas PDO sin emulación en toda consulta; cada valor, incluidos `LIMIT`/`OFFSET`, se liga con su tipo (`bindValue`). IDs y estados validados.
- Escape de contenido dinámico con `htmlspecialchars` (incluye reseñas y notas).
- Token CSRF en todos los POST, incluido login y cierre de sesión.
- Roles y propiedad en cada acción del servidor; no basta con ocultar botones.
- Cuentas en tres tablas independientes: `usuario_admin`, `usuario_profesional` y `usuario_cliente`. La sesión y las acciones administrativas identifican tipo + ID; los avatares también. `vista_usuarios` solo une lecturas. Las FK de servicios/solicitudes apuntan a la tabla del tipo correcto, con el mismo nombre de columna que su PK.
- Correo único entre tipos validado dentro de transacciones y bloqueo asesor `GET_LOCK` para altas, cambios de correo y cambios de tipo. La base solo impone UNIQUE en cada tabla; las inserciones manuales por SQL deben respetar la unicidad global.
- Consultar usuario activo, aprobación, bloqueo y rol vigente en cada petición; desactivar, bloquear o retirar aprobación invalida su acceso en la siguiente petición.
- Regeneración de ID al iniciar/cerrar sesión y cambiar contraseña; cookies HttpOnly, SameSite=Lax y Secure si se usa HTTPS.
- Cupos bajo transacción InnoDB; bloqueo del horario; cancelación idempotente respecto al cupo; reseña única.
- Cabeceras CSP, antienmarcado, no-sniff y no-store.
- Apariencia guardada solo para el usuario de la sesión (sin aceptar un ID de propietario del formulario). Temas permitidos y colores limitados estrictamente a `#RRGGBB`; no se acepta CSS arbitrario. El navegador también valida colores recuperados del almacenamiento local. Los iconos provienen de un catálogo SVG interno, nunca de HTML del usuario.
- Las categorías nuevas creadas por profesionales se validan y se guardan junto al servicio dentro de la misma transacción. No se permite editar, reactivar ni desactivar una categoría existente sin rol ADMIN. Los 45 iconos se seleccionan por identificador permitido; no se procesa SVG proporcionado por usuarios.
- Fotos y banners protegidos por sesión, propiedad y CSRF. El editor limita la entrada a 20 MB; el servidor acepta hasta 8 MB (o el límite menor de PHP), valida subida HTTP real, MIME con fileinfo y dimensiones (24 MP, 12000 px/lado) antes de GD. Solo JPG/PNG/WebP; se recodifican a JPEG de 500 × 500 (perfil) o 1500 × 800 (banner), calidad 85 y nombre aleatorio. No conserva originales, metadatos ni contenido añadido; SVG y GIF se rechazan.
- El editor usa canvas y archivos Blob locales. CSP permite `blob:` solo en `img-src`, no en scripts. `service-banner.php` entrega imágenes solo de ofertas visibles o al propietario/ADMIN; no recibe rutas. Los archivos nuevos se retiran si la transacción falla; los antiguos solo se eliminan después de confirmar.
- Archivos de fotos fuera del directorio público, sin ejecución directa y excluidos de Git. El endpoint solo entrega JPEG internos de usuarios activos/aprobados mediante ID numérico; no acepta nombres/rutas externos. Se conserva el avatar anterior si la validación o la actualización de base falla. El instalador no reemplaza las fotos existentes.
- El directorio público no contiene configuración, SQL ni código del instalador. `.htaccess` protege los directorios privados en Apache.
- Errores internos solo en el registro de PHP/Apache, nunca en el mensaje visible.
- Registro profesional pendiente de aprobación administrativa. El cliente no puede elegir ni forzar su aprobación mediante POST. Los errores sobre aprobación o desactivación se muestran solo después de verificar correctamente su contraseña.
- Límite persistente por cuenta: tres intentos fallidos de login provocan bloqueo de 15 minutos. Contador y fecha en MySQL bajo `SELECT … FOR UPDATE`, con transacción que confirma el incremento incluso ante credenciales incorrectas; no depende de cookies. Los intentos durante el bloqueo no renuevan el plazo. Al vencer, empieza una serie nueva; un login correcto reinicia el contador.
- ADMIN puede aprobar/rechazar y bloquear/desbloquear desde Gestión de Usuarios, con CSRF y bitácora. No puede autobloquearse manualmente; el bloqueo por intentos también se aplica a administradores. Desbloquear no aprueba ni reactiva una cuenta.
- La bitácora tiene tres FK opcionales, una por tipo, y una restricción que permite como máximo un actor por acción. Una cuenta sin servicios/solicitudes puede moverse de tipo dentro de una transacción que conserva su historial de bitácora.

## Antes de usar en producción

Esta es una base académica para XAMPP local, no un servicio endurecido para Internet. Cambia todas las claves de demostración; no uses root de MySQL en un servidor público. Configura HTTPS, un usuario SQL limitado, copias de seguridad y un DocumentRoot apuntando exclusivamente a `public/`. El bloqueo por cuenta no sustituye límites de solicitudes por IP: un atacante puede provocar bloqueos de cuentas conocidas y los correos inexistentes no tienen contador persistente. Añade protección por IP, verificación de correo, recuperación de contraseña, expiración por inactividad y monitorización. No sirvas `.env`, el PPT ni los scripts por HTTP.

Pruebas y resultados esperados: `tests/PRUEBAS.md`. Evidencias generadas: `security/evidencias/README.md`. El bloqueo de archivos depende de que Apache permita `.htaccess` (`AllowOverride`) y tenga `mod_rewrite`; con otro servidor, configura reglas equivalentes.
