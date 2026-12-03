-- NetLinks v2: nueve tablas físicas y una vista de consulta.
-- Las PK y sus FK tienen exactamente el mismo nombre. No hay tabla usuarios ni roles.
CREATE TABLE IF NOT EXISTS `usuario_admin` (
 id_usuario_admin INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 nombre VARCHAR(80) NOT NULL,
 apellido VARCHAR(80) NOT NULL,
 correo VARCHAR(190) NOT NULL UNIQUE,
 password_hash VARCHAR(255) NOT NULL,
 password_temporal TINYINT(1) NOT NULL DEFAULT 0,
 tema_preferencias TEXT NULL,
 mostrar_demos TINYINT(1) NOT NULL DEFAULT 1,
 foto_perfil VARCHAR(52) NULL,
 aprobacion ENUM('PENDIENTE','APROBADA','RECHAZADA') NOT NULL DEFAULT 'APROBADA',
 intentos_fallidos TINYINT UNSIGNED NOT NULL DEFAULT 0,
 bloqueado_hasta DATETIME NULL,
 estado ENUM('ACTIVO','INACTIVO') NOT NULL DEFAULT 'ACTIVO',
 creada_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `usuario_profesional` (
 id_usuario_profesional INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 nombre VARCHAR(80) NOT NULL,
 apellido VARCHAR(80) NOT NULL,
 correo VARCHAR(190) NOT NULL UNIQUE,
 password_hash VARCHAR(255) NOT NULL,
 password_temporal TINYINT(1) NOT NULL DEFAULT 0,
 tema_preferencias TEXT NULL,
 mostrar_demos TINYINT(1) NOT NULL DEFAULT 1,
 foto_perfil VARCHAR(52) NULL,
 aprobacion ENUM('PENDIENTE','APROBADA','RECHAZADA') NOT NULL DEFAULT 'PENDIENTE',
 intentos_fallidos TINYINT UNSIGNED NOT NULL DEFAULT 0,
 bloqueado_hasta DATETIME NULL,
 estado ENUM('ACTIVO','INACTIVO') NOT NULL DEFAULT 'ACTIVO',
 preferencias_notificacion VARCHAR(500) NULL,
 creada_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `usuario_cliente` (
 id_usuario_cliente INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 nombre VARCHAR(80) NOT NULL,
 apellido VARCHAR(80) NOT NULL,
 correo VARCHAR(190) NOT NULL UNIQUE,
 password_hash VARCHAR(255) NOT NULL,
 password_temporal TINYINT(1) NOT NULL DEFAULT 0,
 tema_preferencias TEXT NULL,
 mostrar_demos TINYINT(1) NOT NULL DEFAULT 1,
 foto_perfil VARCHAR(52) NULL,
 aprobacion ENUM('PENDIENTE','APROBADA','RECHAZADA') NOT NULL DEFAULT 'APROBADA',
 intentos_fallidos TINYINT UNSIGNED NOT NULL DEFAULT 0,
 bloqueado_hasta DATETIME NULL,
 estado ENUM('ACTIVO','INACTIVO') NOT NULL DEFAULT 'ACTIVO',
 creada_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `categorias` (
 id_categoria INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 nombre VARCHAR(80) NOT NULL UNIQUE,
 descripcion VARCHAR(255) NOT NULL DEFAULT '',
 estado ENUM('ACTIVO','INACTIVO') NOT NULL DEFAULT 'ACTIVO'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `servicios` (
 id_servicio INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 id_usuario_profesional INT UNSIGNED NOT NULL,
 id_categoria INT UNSIGNED NOT NULL,
 titulo VARCHAR(120) NOT NULL,
 descripcion TEXT NOT NULL,
 precio DECIMAL(10,2) NOT NULL,
 estado ENUM('ACTIVO','INACTIVO') NOT NULL DEFAULT 'ACTIVO',
 creada_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 icono VARCHAR(20) NOT NULL DEFAULT 'briefcase',
 banner VARCHAR(52) NULL,
 FOREIGN KEY (id_usuario_profesional) REFERENCES `usuario_profesional`(id_usuario_profesional),
 FOREIGN KEY (id_categoria) REFERENCES `categorias`(id_categoria),
 CHECK (precio >= 0),
 INDEX idx_catalogo (estado, id_categoria)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `disponibilidad` (
 id_disponibilidad INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 id_servicio INT UNSIGNED NOT NULL,
 fecha DATE NOT NULL,
 hora_inicio TIME NOT NULL,
 hora_fin TIME NOT NULL,
 cupos_total SMALLINT UNSIGNED NOT NULL,
 cupos_disponibles SMALLINT UNSIGNED NOT NULL,
 estado ENUM('ACTIVO','INACTIVO') NOT NULL DEFAULT 'ACTIVO',
 FOREIGN KEY (id_servicio) REFERENCES `servicios`(id_servicio),
 UNIQUE KEY horario_unico (id_servicio, fecha, hora_inicio),
 CHECK (hora_fin > hora_inicio),
 CHECK (cupos_total > 0 AND cupos_disponibles <= cupos_total)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `solicitudes` (
 id_solicitud INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 id_usuario_cliente INT UNSIGNED NOT NULL,
 id_disponibilidad INT UNSIGNED NOT NULL,
 numero_ticket SMALLINT UNSIGNED NOT NULL,
 estado ENUM('PENDIENTE','ACEPTADA','COMPLETADA','CANCELADA','NO_ASISTIO') NOT NULL DEFAULT 'PENDIENTE',
 notas VARCHAR(1000) NOT NULL DEFAULT '',
 creada_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (id_usuario_cliente) REFERENCES `usuario_cliente`(id_usuario_cliente),
 FOREIGN KEY (id_disponibilidad) REFERENCES `disponibilidad`(id_disponibilidad),
 UNIQUE KEY ticket_unico (id_disponibilidad, numero_ticket),
 INDEX idx_solicitud_horario (id_disponibilidad, id_usuario_cliente, estado)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `resenas` (
 id_resena INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 id_solicitud INT UNSIGNED NOT NULL UNIQUE,
 calificacion TINYINT UNSIGNED NOT NULL,
 comentario VARCHAR(1000) NOT NULL,
 visible TINYINT(1) NOT NULL DEFAULT 1,
 respuesta VARCHAR(1000) NULL,
 respondida_en DATETIME NULL,
 creada_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (id_solicitud) REFERENCES `solicitudes`(id_solicitud),
 CHECK (calificacion BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `bitacora` (
 id_bitacora BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 id_usuario_admin INT UNSIGNED NULL,
 id_usuario_profesional INT UNSIGNED NULL,
 id_usuario_cliente INT UNSIGNED NULL,
 accion VARCHAR(60) NOT NULL,
 detalle VARCHAR(255) NOT NULL,
 fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (id_usuario_admin) REFERENCES `usuario_admin`(id_usuario_admin),
 FOREIGN KEY (id_usuario_profesional) REFERENCES `usuario_profesional`(id_usuario_profesional),
 FOREIGN KEY (id_usuario_cliente) REFERENCES `usuario_cliente`(id_usuario_cliente),
 CHECK ((id_usuario_admin IS NOT NULL) + (id_usuario_profesional IS NOT NULL) + (id_usuario_cliente IS NOT NULL) <= 1),
 INDEX idx_bitacora_fecha (fecha)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Avisos por cuenta: exactamente uno de los tres actores. `clave` evita duplicar recordatorios.
CREATE TABLE IF NOT EXISTS `notificaciones` (
 id_notificacion BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 id_usuario_admin INT UNSIGNED NULL,
 id_usuario_profesional INT UNSIGNED NULL,
 id_usuario_cliente INT UNSIGNED NULL,
 tipo VARCHAR(30) NOT NULL,
 titulo VARCHAR(120) NOT NULL,
 mensaje VARCHAR(255) NOT NULL DEFAULT '',
 pagina VARCHAR(30) NOT NULL DEFAULT 'panel',
 id_referencia INT UNSIGNED NULL,
 clave VARCHAR(80) NULL UNIQUE,
 leida TINYINT(1) NOT NULL DEFAULT 0,
 creada_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (id_usuario_admin) REFERENCES `usuario_admin`(id_usuario_admin),
 FOREIGN KEY (id_usuario_profesional) REFERENCES `usuario_profesional`(id_usuario_profesional),
 FOREIGN KEY (id_usuario_cliente) REFERENCES `usuario_cliente`(id_usuario_cliente),
 CHECK ((id_usuario_admin IS NOT NULL) + (id_usuario_profesional IS NOT NULL) + (id_usuario_cliente IS NOT NULL) = 1),
 INDEX idx_notif_admin (id_usuario_admin, leida),
 INDEX idx_notif_profesional (id_usuario_profesional, leida),
 INDEX idx_notif_cliente (id_usuario_cliente, leida)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Solo lectura: no almacena cuentas ni recibe escrituras/FK.
-- "id" y "rol" son alias de presentación; la identidad completa es (rol, id).
CREATE OR REPLACE VIEW `vista_usuarios` AS
 SELECT id_usuario_admin AS id, 'ADMIN' AS rol, nombre, apellido, correo, password_hash,
 password_temporal, tema_preferencias, mostrar_demos, foto_perfil, aprobacion,
 intentos_fallidos, bloqueado_hasta, estado, creada_en FROM `usuario_admin`
 UNION ALL
 SELECT id_usuario_profesional AS id, 'PROFESIONAL' AS rol, nombre, apellido, correo, password_hash,
 password_temporal, tema_preferencias, mostrar_demos, foto_perfil, aprobacion,
 intentos_fallidos, bloqueado_hasta, estado, creada_en FROM `usuario_profesional`
 UNION ALL
 SELECT id_usuario_cliente AS id, 'CLIENTE' AS rol, nombre, apellido, correo, password_hash,
 password_temporal, tema_preferencias, mostrar_demos, foto_perfil, aprobacion,
 intentos_fallidos, bloqueado_hasta, estado, creada_en FROM `usuario_cliente`;
