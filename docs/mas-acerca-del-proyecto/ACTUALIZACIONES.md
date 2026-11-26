# Actualizaciones, migraciones y respaldos

[Índice](README.md) · [README principal](../../README.md)

## Actualizar sin perder registros

Modifica los archivos de la **carpeta de trabajo** y vuelve a ejecutar `instalar.py`. No edites únicamente la copia de `htdocs`: el instalador reemplaza su código por el de la carpeta de trabajo.

| Elemento | Comportamiento |
| --- | --- |
| Código | Se reemplaza por la versión de la carpeta de trabajo. |
| `.env` del destino | Se conserva, incluidos usuario, contraseña y nombre de la base. |
| Tablas | Una instalación nueva crea el modelo v2. Si existe el modelo v1, copia sus datos y archiva los originales, sin borrarlos. |
| Bloqueos y contadores | No se reinician al reinstalar. |
| Fotos | Se conserva `storage/avatars/`; no se copian imágenes desde la carpeta de trabajo. |
| Ejemplos visuales | No insertan registros ni restablecen ofertas. Se conserva la preferencia personal de ocultarlos. |

Si instalaste la primera versión, sus ofertas anteriores siguen presentes: no se eliminan automáticamente.

## Migración v1 → v2: tres tablas de cuentas

La actualización de imágenes añade de forma idempotente `servicios.banner`
(`VARCHAR(52) NULL`) a bases v2 existentes. Conserva los registros y archivos de
`storage/avatars/` y `storage/service-banners/`; no redimensiona fotos anteriores.
El tema oscuro se usa solo sin preferencia guardada.

El modelo v2 sustituye las tablas activas `usuarios` y `roles` por `usuario_admin`, `usuario_profesional` y `usuario_cliente`. Las PK y sus FK se llaman igual; consulta la [tabla de relaciones](../../README.md#base-de-datos).

Antes de ejecutar `instalar.py`:

1. Exporta SQL y respalda las fotos.
2. Cierra el uso del sitio y evita que otras personas lo utilicen hasta finalizar.
3. Si hay servicios cuyo dueño antiguo es ADMIN u otro tipo no profesional, reasígnalos a una cuenta profesional válida **en el modelo antiguo**. El instalador detecta el caso y se detiene sin borrar datos. Revisa también que las solicitudes pertenezcan a clientes.

`app/schema.php`, llamado por `bin/install-local.php`, realiza:

1. Valida roles, correos, propietarios, tablas y posibles conflictos de nombres.
2. Crea tablas de trabajo `migracion_v2_*`.
3. Congela las escrituras del modelo antiguo mediante triggers identificados de migración; así una copia validada no queda desactualizada antes del corte.
4. Copia dentro de una transacción y verifica las filas. Conserva IDs, hashes, estados, aprobación, intentos, bloqueo, temas, nombre de foto, fechas, servicios, horarios, solicitudes, reseñas y actores de bitácora.
5. Publica todas las tablas mediante un único `RENAME TABLE`. Los ocho originales pasan a `respaldo_v1_*`; las nueve tablas nuevas reciben sus nombres definitivos.
6. Crea `vista_usuarios`, una unión de lectura que no almacena cuentas.

Las FK antiguas permanecen dentro de las tablas de respaldo. Los triggers permanecen sobre esos respaldos para evitar escrituras accidentales; no se usan para login ni operaciones actuales. Conserva el respaldo hasta verificar la instalación y tu exportación externa. Su presencia no significa que haya una cuarta tabla activa de cuentas.

La migración requiere permisos de creación de tablas, vista, triggers y renombrado. Si falla antes del corte, conserva los originales y retira sus triggers temporales propios cuando es posible; las tablas de trabajo pueden quedar para revisión. Si encuentra tablas temporales con datos distintos de los originales, **no las sobrescribe ni publica una copia vieja**.

No borres tablas temporales ni respaldos a ciegas. Guarda su exportación, revisa el error en PHP y determina el estado antes de intervenir. Tras una migración completada, volver a instalar no copia otra vez ni restablece contraseñas/bloqueos. Las sesiones de la versión anterior deben volver a iniciar sesión.

El instalador solo conoce el modelo del proyecto. No convierte bases arbitrarias. Para cambios futuros, prepara una migración explícita y respalda antes.

## Excepciones de migración de las cuentas demo

`bin/migrate-demo.php` realiza cambios concretos sin reponer usuarios existentes:

- Cambia los tres correos demo antiguos de `@netlinks.test` a `@netlinks.pa`, conservando IDs, roles, estados e historial.
- Solo sustituye la contraseña pública original `NetLinks2026!` por la temporal correspondiente. Una contraseña ya personalizada se conserva.
- Un conflicto con un correo de destino existente cancela la migración, sin sobrescribir cuentas.
- Renombra Diego Torres a Giovani Sanchez y Valeria Mendoza a Andres Sinclair **solo si conservan sus nombres originales**. Si personalizaste un nombre, puedes editarlo desde Gestión de Usuarios; no se reemplaza automáticamente.
- Repetir la migración no vuelve a modificar los datos ya actualizados.

El script original apuntaba a `Parcial2DesarrolloWeb` y `bookgo_lite`; ahora usa `NetLinks` y `netlinks`. No mueve ni modifica la carpeta del proyecto anterior.

## Respaldo y actualización manual

La migración conserva tablas originales dentro de la misma base, pero **no genera una copia externa de seguridad**. Antes de cambios importantes:

1. Exporta la base desde phpMyAdmin.
2. Respalda `storage/avatars/`, porque las imágenes no están dentro del SQL.
3. Conserva tu configuración `.env` de forma privada.

Una base de otro proyecto no es compatible: usa una nueva con nombre distinto; nunca borres la anterior para instalar.

Para actualizar sin copiar mediante Python, sigue [Instalación avanzada](INSTALACION-AVANZADA.md#actualizar-una-instalación-anterior).
