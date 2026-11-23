# Actualizaciones, migraciones y respaldos

[Índice](README.md) · [README principal](../../README.md)

## Actualizar sin perder registros

Modifica los archivos de la **carpeta de trabajo** y vuelve a ejecutar `instalar.py`. No edites únicamente la copia de `htdocs`: el instalador reemplaza su código por el de la carpeta de trabajo.

| Elemento | Comportamiento |
| --- | --- |
| Código | Se reemplaza por la versión de la carpeta de trabajo. |
| `.env` del destino | Se conserva, incluidos usuario, contraseña y nombre de la base. |
| Tablas | Se crean solo si faltan; no se borran filas ni tablas. |
| Bloqueos y contadores | No se reinician al reinstalar. |
| Fotos | Se conserva `storage/avatars/`; no se copian imágenes desde la carpeta de trabajo. |
| Ejemplos visuales | No insertan registros ni restablecen ofertas. Se conserva la preferencia personal de ocultarlos. |

Si instalaste la primera versión, sus ofertas anteriores siguen presentes: no se eliminan automáticamente.

## Migraciones explícitas

`bin/install-local.php` usa `CREATE DATABASE IF NOT EXISTS` y `CREATE TABLE IF NOT EXISTS`. Para tablas existentes, añade las columnas conocidas que falten:

- `usuarios.password_temporal`.
- `usuarios.tema_preferencias` y `usuarios.mostrar_demos`.
- `usuarios.aprobacion`, `usuarios.intentos_fallidos` y `usuarios.bloqueado_hasta`.
- `usuarios.foto_perfil`.
- `servicios.icono`.

Las cuentas anteriores se conservan aprobadas. El instalador no convierte arbitrariamente estructuras de otros proyectos. Para cambiar el modelo más adelante, escribe otra migración aditiva explícita y realiza un respaldo previo.

## Excepciones de migración de las cuentas demo

`bin/migrate-demo.php` realiza cambios concretos sin reponer usuarios existentes:

- Cambia los tres correos demo antiguos de `@netlinks.test` a `@netlinks.pa`, conservando IDs, roles, estados e historial.
- Solo sustituye la contraseña pública original `NetLinks2026!` por la temporal correspondiente. Una contraseña ya personalizada se conserva.
- Un conflicto con un correo de destino existente cancela la migración, sin sobrescribir cuentas.
- Renombra Diego Torres a Giovani Sanchez y Valeria Mendoza a Andres Sinclair **solo si conservan sus nombres originales**. Si personalizaste un nombre, puedes editarlo desde Gestión de Usuarios; no se reemplaza automáticamente.
- Repetir la migración no vuelve a modificar los datos ya actualizados.

El script original apuntaba a `Parcial2DesarrolloWeb` y `bookgo_lite`; ahora usa `NetLinks` y `netlinks`. No mueve ni modifica la carpeta del proyecto anterior.

## Respaldo y actualización manual

El instalador **no genera respaldos automáticamente**. Antes de cambios importantes:

1. Exporta la base desde phpMyAdmin.
2. Respalda `storage/avatars/`, porque las imágenes no están dentro del SQL.
3. Conserva tu configuración `.env` de forma privada.

Una base de otro proyecto no es compatible: usa una nueva con nombre distinto; nunca borres la anterior para instalar.

Para actualizar sin copiar mediante Python, sigue [Instalación avanzada](INSTALACION-AVANZADA.md#actualizar-una-instalación-anterior).
