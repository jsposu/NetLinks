# NetLinks · Portal de servicios profesionales

Proyecto basado en `NetLinks-Entregable1.pptx`, desarrollado con PHP 8.2+, HTML, CSS y MySQL/MariaDB de XAMPP.

## Instalador

1. Inicia **Apache y MySQL** en XAMPP.
2. Abre una terminal en esta carpeta, fuera de `htdocs/NetLinks`.
3. Ejecuta:

```bash
# Windows
python instalar.py

# Linux / macOS
python3 instalar.py

# Ruta alternativa de XAMPP
python3 instalar.py --xampp /opt/lampp --no-browser
```

El instalador crea la base `netlinks` y copia el sitio a `htdocs/NetLinks`. Para actualizar, ejecútalo nuevamente: conserva registros, contraseñas y fotos. Si detecta el modelo antiguo, migra las cuentas a tres tablas independientes y conserva los originales como `respaldo_v1_*`. Antes de migrar, respalda SQL/fotos y cierra el uso del sitio. Requiere Python 3.9+ sin paquetes externos; usa terminal de administrador o `sudo` si faltan permisos.

Abre **http://localhost/NetLinks/public/**.

## Cuentas de demostración

Se crean únicamente cuando la base está vacía. Las contraseñas son públicas, **temporales y solo para uso local**; debes cambiarlas al primer ingreso.

| Rol | Nombre | Correo | Contraseña temporal |
| --- | --- | --- | --- |
| ADMIN | Administración NetLinks | `admin@netlinks.pa` | `Admin#NetLinks2026!` |
| PROFESIONAL | Andres Sinclair | `profesional@netlinks.pa` | `Pro#NetLinks2026!` |
| CLIENTE | Giovani Sanchez | `cliente@netlinks.pa` | `Cliente#NetLinks2026!` |

Henry, Paul y Omar son ejemplos visuales, no cuentas de acceso.

El profesional crea servicios con **Nuevo servicio** (cabecera) y, al publicar,
pasa directo a **Horarios**, que también está en el menú y permite repetir un
horario cada semana. Los ejemplos solo aparecen al profesional en Mis servicios.
El formulario incluye vista previa y banner con recorte; Perfil permite recortar la foto.
El tema inicial es oscuro y se puede cambiar desde Ajustes.

## Instalación manual

1. Inicia MySQL en XAMPP y crea la base vacía **`netlinks`** en phpMyAdmin.
2. Selecciona esa base e importa [`database/schema.sql`](database/schema.sql).
3. Copia `.env.example` como `.env` y ajusta las credenciales de MySQL. No publiques ese archivo.
4. Desde la carpeta del proyecto, ejecuta:

```bash
# Windows: sustituye el ejecutable por C:\xampp\php\php.exe
/opt/lampp/bin/php bin/create-demo.php
/opt/lampp/bin/php bin/check-install.php

# Servidor de desarrollo que sirve exclusivamente la carpeta pública
/opt/lampp/bin/php -S 127.0.0.1:8080 -t public
```

Visita **http://127.0.0.1:8080/**. PHP necesita `pdo_mysql`, `mbstring`, `gd` y `fileinfo`. El servidor de desarrollo no es para producción.

Para actualizar una instalación anterior o crear un administrador sin cuentas demo, consulta la [instalación avanzada](docs/mas-acerca-del-proyecto/INSTALACION-AVANZADA.md).

## Estructura del código

```text
app/
  bootstrap.php              Configuración, conexión, sesiones y permisos
  actions.php                Formularios y reglas de negocio
  auth.php                   Login, intentos fallidos y bloqueos
  accounts.php / schema.php   Cuentas separadas y migración del modelo anterior
  appearance.php / icons.php  Temas e iconos disponibles
  avatars.php                Validación y almacenamiento de fotos
  professional-templates.php  Ejemplos visuales, sin usuarios reales
bin/                         Scripts de instalación y administración
database/schema.sql          Diez tablas y una vista de consulta
public/
  index.php / avatar.php     Entrada de la web y entrega de fotos
  assets/css/styles.css      Estilos, colores y diseño adaptable
  assets/js/                 Menú, formularios y personalización de temas
views/                       Pantallas; layout.php contiene cabecera y pie
storage/avatars/             Fotos de usuarios, excluidas de Git
docs/mas-acerca-del-proyecto/ Documentación complementaria por tema
security/                    Controles técnicos de seguridad y evidencias generadas
tests/                       Pruebas automáticas y guía de aceptación
instalar.py                  Instalador y actualizador para XAMPP
```

## Base de Datos

La base **`netlinks`** utiliza InnoDB y `utf8mb4`. Las cuentas se guardan en **tres tablas independientes**, sin una tabla común `usuarios` ni una tabla `roles`. Cada llave foránea tiene **exactamente el mismo nombre** que la primaria a la que apunta.

| Tabla | Llave primaria | Relaciones principales |
| --- | --- | --- |
| `usuario_admin` | `id_usuario_admin` | Cuenta administrativa, credenciales y preferencias propias. |
| `usuario_profesional` | `id_usuario_profesional` | Cuenta profesional; es la propietaria de sus servicios. |
| `usuario_cliente` | `id_usuario_cliente` | Cuenta cliente; es la propietaria de sus solicitudes. |
| `categorias` | `id_categoria` | Una categoría agrupa muchos servicios. |
| `servicios` | `id_servicio` | `id_usuario_profesional` → `usuario_profesional.id_usuario_profesional`; `id_categoria` → `categorias.id_categoria`. |
| `disponibilidad` | `id_disponibilidad` | `id_servicio` → `servicios.id_servicio`. |
| `solicitudes` | `id_solicitud` | `id_usuario_cliente` → `usuario_cliente.id_usuario_cliente`; `id_disponibilidad` → `disponibilidad.id_disponibilidad`. |
| `resenas` | `id_resena` | `id_solicitud` → `solicitudes.id_solicitud`, único. |
| `notificaciones` | `id_notificacion` | Igual que `bitacora`: exactamente una de las tres llaves de cuenta indica el destinatario del aviso. |
| `bitacora` | `id_bitacora` | Una de `id_usuario_admin`, `id_usuario_profesional` o `id_usuario_cliente` apunta a la tabla del mismo nombre; las tres quedan vacías en acciones del sistema. |

En resumen: **un profesional publica servicios → cada servicio ofrece horarios → un cliente solicita un horario → una atención completada puede recibir una reseña**. Cada solicitud es un **ticket numerado** por horario; el profesional gestiona sus tickets y cupos, responde reseñas, y ADMIN puede ocultarlas o mostrarlas. La reserva descuenta el cupo dentro de una transacción para evitar sobrecupos; cancelar devuelve ese cupo una sola vez.

La foto se guarda como archivo en `storage/avatars/`; la base conserva solo su nombre. GitHub contiene el esquema y el código, no los registros de tu instalación.

`vista_usuarios` permite listar las tres clases en Gestión de Usuarios; es una **vista de solo lectura**, no una cuarta tabla de cuentas. La identidad es **tipo + ID**: un administrador y un cliente pueden tener ambos el número 1 sin ser la misma cuenta. Los correos se mantienen únicos entre las tres tablas desde PHP.

---

**Entregable 3 · Versión avanzada de seguridad** (CRUD, módulo transaccional, seguridad y evidencias): [docs/ENTREGABLE-3.md](docs/ENTREGABLE-3.md) · evidencias en [security/evidencias](security/evidencias/README.md).

Más información en **[Más acerca del proyecto](docs/mas-acerca-del-proyecto/README.md)**: apariencia, uso de servicios, seguridad, actualizaciones, funcionamiento detallado de la base, pruebas y solución de problemas.
