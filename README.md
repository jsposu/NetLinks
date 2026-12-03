# NetLinks · Portal de servicios profesionales

PHP 8.2+, HTML, CSS y MySQL/MariaDB (XAMPP), basado en la propuesta `NetLinks-Entregable1.pptx`. UTP · FISC · Desarrollo Web.
Equipo: Joseph Gantes · Henry Ramirez · Omar Herrera · Paul Zerpa.

📄 **[Documento final (PDF)](docs/Documento-Final-NetLinks.pdf)** · 🔒 [Evidencias de seguridad](security/evidencias/README.md) · 📚 [Más documentación](docs/mas-acerca-del-proyecto/README.md)

## Instalar

Con **Apache y MySQL** iniciados en XAMPP, desde esta carpeta (fuera de `htdocs/NetLinks`):

```bash
python instalar.py                                   # Windows
python3 instalar.py                                  # Linux / macOS
python3 instalar.py --xampp /opt/lampp --no-browser  # otra ruta de XAMPP
```

Abre **http://localhost/NetLinks/public/**.

- Crea la base `netlinks` y copia el sitio a `htdocs/NetLinks`.
- **Actualizar** = ejecutarlo otra vez: conserva registros, contraseñas y fotos.
- Si detecta el modelo antiguo, migra las cuentas a tres tablas y guarda los originales como `respaldo_v1_*`. Antes, respalda SQL y fotos y cierra el sitio.
- Requiere Python 3.9+ sin paquetes externos; usa terminal de administrador o `sudo` si faltan permisos.

<details><summary>Instalación manual</summary>

1. Crea la base vacía **`netlinks`** en phpMyAdmin e importa [`database/schema.sql`](database/schema.sql).
2. Copia `.env.example` como `.env` con tus credenciales de MySQL (no lo publiques).
3. Ejecuta (en Windows usa `C:\xampp\php\php.exe`):

```bash
/opt/lampp/bin/php bin/create-demo.php
/opt/lampp/bin/php bin/check-install.php
/opt/lampp/bin/php -S 127.0.0.1:8080 -t public   # solo desarrollo, sirve únicamente public/
```

Visita **http://127.0.0.1:8080/**. PHP necesita `pdo_mysql`, `mbstring`, `gd` y `fileinfo`.
Actualizaciones de instalaciones anteriores o un administrador sin cuentas demo: [instalación avanzada](docs/mas-acerca-del-proyecto/INSTALACION-AVANZADA.md).
</details>

## Cuentas de demostración

Solo se crean con la base vacía. Contraseñas **públicas, temporales y solo locales**: se cambian al primer ingreso.

| Rol | Nombre | Correo | Contraseña temporal |
| --- | --- | --- | --- |
| ADMIN | Administración NetLinks | `admin@netlinks.pa` | `Admin#NetLinks2026!` |
| PROFESIONAL | Andres Sinclair | `profesional@netlinks.pa` | `Pro#NetLinks2026!` |
| CLIENTE | Giovani Sanchez | `cliente@netlinks.pa` | `Cliente#NetLinks2026!` |

Henry, Paul y Omar son ejemplos visuales (plantillas en Mis servicios), no cuentas.

## Qué hace

| Rol | Puede |
| --- | --- |
| **CLIENTE** | Buscar servicios, solicitar un horario (recibe un **ticket numerado**), cancelar, reseñar y recibir avisos de su cita. Barra superior simple. |
| **PROFESIONAL** | Publicar servicios con **Nuevo servicio** (vista previa, banner con recorte; al publicar pasa directo a Horarios), crear horarios con repetición semanal, gestionar tickets y cupos, responder reseñas y configurar recordatorios. Menú lateral. |
| **ADMIN** | Usuarios (aprobación, bloqueo, baja lógica), categorías, servicios, moderación de reseñas, reportes y bitácora; ajusta los avisos de cada profesional. Menú lateral. |

Todos: foto de perfil con recorte, tema oscuro inicial con seis paletas, modo claro/oscuro y marco con contraste o plano (Ajustes), y campana de notificaciones.

## Base de datos

`netlinks` · InnoDB · `utf8mb4` · **10 tablas + 1 vista**. Las cuentas viven en **tres tablas independientes** (sin `usuarios` ni `roles`); cada FK se llama **igual** que la PK a la que apunta.

| Tabla | PK | Relaciones |
| --- | --- | --- |
| `usuario_admin` · `usuario_profesional` · `usuario_cliente` | `id_<tabla>` | Cuentas, credenciales y preferencias. El profesional es dueño de sus servicios; el cliente, de sus solicitudes. |
| `categorias` | `id_categoria` | 1 → N servicios. |
| `servicios` | `id_servicio` | → `usuario_profesional`, → `categorias`. |
| `disponibilidad` | `id_disponibilidad` | → `servicios` (horarios con cupos). |
| `solicitudes` | `id_solicitud` | → `usuario_cliente`, → `disponibilidad`; `numero_ticket` único por horario. |
| `resenas` | `id_resena` | → `solicitudes` (única); visible/oculta y respuesta del profesional. |
| `notificaciones` · `bitacora` | `id_notificacion` · `id_bitacora` | Exactamente una cuenta destino (avisos); en la bitácora, ninguna para acciones del sistema. |

**Profesional → servicios → horarios → solicitud (ticket) → reseña.** La reserva descuenta el cupo en una transacción (sin sobrecupos) y cancelar lo devuelve una sola vez.

- `vista_usuarios` (solo lectura) une las tres cuentas para Gestión de Usuarios. Identidad = **tipo + ID** (ADMIN #1 ≠ CLIENTE #1); correos únicos entre tablas desde PHP.
- Fotos y banners se guardan en `storage/` (fuera de Git); la base solo guarda el nombre. GitHub contiene esquema y código, no tus registros.

## Estructura

```text
app/        bootstrap (conexión, sesiones, permisos) · actions (reglas de negocio) · auth (login y bloqueos)
            accounts / schema (cuentas y migración) · notifications · appearance / icons · avatars / images
            professional-templates (ejemplos sin usuarios)
bin/        instalación y administración          database/schema.sql   esquema completo
public/     index.php (entrada) · avatar / service-banner / notifications.php · assets/ (CSS y JS)
views/      pantallas; layout.php = menú lateral o barra superior según el rol
storage/    fotos y banners (excluidos de Git)    security/   controles y evidencias
docs/       documento final y documentación       tests/      pruebas automáticas
instalar.py instalador y actualizador para XAMPP
```

## Pruebas

```bash
python3 tests/run.py            # sintaxis, validaciones e instalador
python3 tests/integration.py    # flujos HTTP completos en MariaDB/PHP desechables
python3 tests/evidencias.py --capturas   # regenera security/evidencias
```

Entregable 3 (CRUD, transacciones y seguridad): [docs/ENTREGABLE-3.md](docs/ENTREGABLE-3.md).

## Licencia

Repositorio público bajo **[GNU GPL v3](LICENSE)**: cualquier persona o empresa puede usarlo, modificarlo y desplegarlo como su portal de servicios profesionales; si distribuye versiones modificadas, debe publicarlas con la misma licencia.
