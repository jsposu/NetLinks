# Instalación avanzada

[Índice](README.md) · [Instalación básica](../../README.md#instalación-manual)

Ejecuta los comandos desde la raíz del proyecto, con MySQL de XAMPP iniciado. Los ejemplos usan PHP de XAMPP en Linux; en Windows utiliza `C:\xampp\php\php.exe`. Ajusta las credenciales a tu instalación.

## Crear la base por consola

Como alternativa a crearla e importar el esquema en phpMyAdmin:

```bash
echo '{"DB_HOST":"127.0.0.1","DB_PORT":"3306","DB_NAME":"netlinks","DB_USER":"root","DB_PASSWORD":""}' | /opt/lampp/bin/php bin/install-local.php
```

Para trabajar directamente desde la carpeta de código, copia `.env.example` a `.env` y ajusta la conexión. Las variables de entorno `DB_*` tienen prioridad.

## Actualizar una instalación anterior

1. Respalda la base y `storage/avatars/`.
2. Cierra el uso del sitio y ejecuta el comando anterior con las credenciales existentes. Detecta el modelo v1 y lo migra a `usuario_admin`, `usuario_profesional` y `usuario_cliente`, con todas las FK renombradas. Los originales quedan como `respaldo_v1_*`.
3. Ejecuta:

```bash
/opt/lampp/bin/php bin/migrate-demo.php
/opt/lampp/bin/php bin/check-install.php
```

No reimportes `schema.sql` sobre el modelo anterior: `CREATE TABLE IF NOT EXISTS` no transforma sus relaciones. Usa el instalador, que valida y migra los datos. Las contraseñas personalizadas no se invalidan; las sesiones antiguas deben volver a ingresar para incluir el tipo de cuenta.

Si el preflight informa servicios de ADMIN, reasigna su `profesional_id` a un usuario de rol PROFESIONAL en la base v1 antes de reintentar, conservando el ID del servicio y sus atenciones. Si aparecen tablas `migracion_v2_*` con datos distintos, no las borres ni sobrescribas automáticamente: revisa el estado y tus respaldos según [Actualizaciones](ACTUALIZACIONES.md).

Consulta [Actualizaciones](ACTUALIZACIONES.md) para ver exactamente qué conserva o modifica cada script.

## Crear un administrador sin cuentas demo

Importa el esquema y ejecuta `bin/create-admin.php`. Recibe un JSON por entrada estándar con `correo` y `password`. Este ejemplo solicita la clave oculta, sin guardarla en el historial:

```bash
python3 -c 'import getpass,json,subprocess; p={"correo":input("Correo: "),"password":getpass.getpass("Clave: ")}; subprocess.run(["/opt/lampp/bin/php","bin/create-admin.php"],input=json.dumps(p).encode(),check=True)'
```

**No ejecutes `create-demo.php` antes de crear tu administrador** si no quieres cuentas de demostración. El script de creación de ADMIN no modifica cuentas existentes.

La contraseña debe cumplir la [política de seguridad](SEGURIDAD.md#contraseñas-y-cuentas-demo).
