# Pruebas y validación

[Índice](README.md) · [README principal](../../README.md)

Ejecuta los comandos desde la raíz del proyecto.

## Sintaxis, validaciones e instalador

```bash
python3 tests/run.py
```

Comprueba sintaxis PHP/Python, utilidades y comportamiento del instalador con carpetas temporales, incluida la conservación de fotos. No necesita una base de datos.

## Pruebas integrales

```bash
python3 tests/integration.py --php /opt/lampp/bin/php
```

Requiere MariaDB de sistema. Levanta servidores MariaDB y PHP desechables; **no inicia ni altera XAMPP**. En este entorno utiliza `/tmp/opencode` para sus archivos temporales.

Recorre flujos HTTP de registro, aprobación, login, bloqueos, servicios, categorías, reservas concurrentes, cancelaciones, reseñas, temas y fotos. Comprueba las nueve tablas nuevas, FK con nombres idénticos, sesiones con IDs repetidos, unicidad de correo entre tipos y cambios de tipo sin pérdida de bitácora. También migra una base v1 desechable con servicios/solicitudes/reseñas y verifica hashes, IDs y respaldos.

`tests/fixtures/schema-v1.sql` representa exclusivamente el esquema histórico para estas pruebas; no es el esquema de instalación actual. El actual es `database/schema.sql`.

Las pruebas de fotos utilizan un directorio temporal mediante `NETLINKS_AVATAR_DIR`; no escriben en las fotos reales del proyecto.

## Navegador real y capturas

Playwright es opcional y solo de desarrollo; la web no lo necesita. Requiere Chromium instalado:

```bash
npm install --prefix /tmp/opencode/netlinks-browser playwright --no-save --package-lock=false
NODE_PATH=/tmp/opencode/netlinks-browser/node_modules python3 tests/integration.py --php /opt/lampp/bin/php --browser --screenshots /tmp/opencode/netlinks-preview
```

Comprueba los tres temas claros y tres oscuros, colores, persistencia del visitante, restablecimiento, menú móvil, selector de iconos, creación de categorías, selector de foto y Gestión de Usuarios. Genera capturas sin usar la base real.

Los casos de aceptación completos están en [Pruebas manuales](../../tests/PRUEBAS.md). La revisión completa de accesibilidad y la auditoría profesional de seguridad siguen fuera del alcance de estas pruebas; consulta [Seguridad](SEGURIDAD.md).
