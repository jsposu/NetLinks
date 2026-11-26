# Troubleshooting · Solución de problemas

[Índice](README.md) · [README principal](../../README.md)

| Problema | Qué revisar |
| --- | --- |
| No conecta con la base | Inicia MySQL en XAMPP y revisa `DB_HOST`, `DB_PORT`, usuario y contraseña. En local suele usarse `root` con clave vacía; no es una configuración para producción. |
| Puerto ocupado | Revisa el puerto de MySQL y la configuración del destino. El instalador lee `.env` de `htdocs/NetLinks`; el modo manual usa el de la carpeta de trabajo. |
| No abre la página / HTTP 404 | Verifica Apache y `http://localhost/NetLinks/public/`. Si Apache usa otro puerto, añádelo al enlace. |
| Falta una extensión PHP | Habilita `pdo_mysql`, `mbstring`, `gd` y `fileinfo` en el PHP de XAMPP. Comprueba que la terminal no esté usando otra instalación de PHP. |
| No guarda fotos/banners | Revisa permisos en `storage/avatars/` y `storage/service-banners/`, GD y límites de PHP. Editor: JPG/PNG/WebP hasta 20 MB, 24 MP y 12000 px/lado; envío directo: hasta 8 MB o el límite menor de PHP. |
| No copia archivos al instalar | Revisa permisos de `htdocs`; usa terminal de administrador o `sudo` cuando corresponda. El instalador no reemplaza un destino que no reconoce como NetLinks. |
| Error después de cambiar tablas | `CREATE TABLE IF NOT EXISTS` no cambia columnas existentes. Aplica las migraciones correspondientes y revisa el registro de Apache/PHP; no borres la base para resolverlo. |
| Profesional no puede entrar | Comprueba en Gestión de Usuarios que esté aprobado, activo y sin bloqueo. Son condiciones independientes. |
| Cuenta bloqueada | Espera 15 minutos desde el tercer fallo o solicita desbloqueo al administrador. Cambiar de navegador o reinstalar no reinicia el bloqueo. |
| No aparecen las demos | Solo aparecen al agregar servicio como profesional, no en catálogo ni edición. Si las ocultaste, usa **Mostrar ejemplos de nuevo** en el formulario nuevo. |
| Catálogo sin ofertas reales | Es normal en una instalación nueva: las tres demos no son servicios publicados. Publica una oferta con tu cuenta profesional aprobada y agrega horarios. |
| No conserva el tema | Pulsa **Guardar apariencia**. Sin sesión requiere almacenamiento local habilitado; con sesión se guarda en la cuenta. |
| Hay dos cuentas con ID 1 | Es válido: cada tabla es independiente. La identidad incluye tipo + ID; no compares ni edites cuentas solo por el número. |
| Se ven tablas `respaldo_v1_*` | Son originales archivados por la migración. El sitio usa las nueve tablas activas y `vista_usuarios`, no ese respaldo. |
| Migración rechaza un servicio de ADMIN | En v2 el propietario debe ser profesional. Reasigna el dueño en la base antigua y reintenta; no elimines el servicio ni sus solicitudes. |
| Tabla temporal de migración no coincide | No se publicará una copia vieja. Conserva originales y temporales, revisa los registros y tu exportación. No hagas un borrado masivo para reintentar. |
| Login antiguo deja de funcionar tras migrar | Vuelve a iniciar sesión: la sesión nueva debe contener tipo e ID. No se cambiaron tus contraseñas. |

No utilices permisos globales `777` para todo el proyecto ni publiques `.env` para pedir ayuda. Los errores internos se consultan en el registro PHP/Apache, no exponiendo credenciales.

## Guías relacionadas

- [Instalación avanzada y actualización manual](INSTALACION-AVANZADA.md).
- [Actualizaciones, migraciones y respaldo](ACTUALIZACIONES.md).
- [Seguridad y acceso](SEGURIDAD.md).
- [Fotos, categorías y servicios](SERVICIOS-Y-PERFIL.md).
