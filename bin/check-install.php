<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__) . '/app/bootstrap.php';
try {
    foreach (['pdo_mysql','mbstring','session','gd','fileinfo'] as $extension) if (!extension_loaded($extension)) throw new RuntimeException("Falta la extensión $extension.");
    foreach (['usuario_admin','usuario_profesional','usuario_cliente','categorias','servicios','disponibilidad','solicitudes','resenas','bitacora','notificaciones','vista_usuarios'] as $table) query("SELECT 1 FROM `$table` LIMIT 1");
    query('SELECT icono FROM servicios LIMIT 1');
    if ((int)query("SELECT COUNT(*) FROM usuario_admin WHERE estado='ACTIVO'")->fetchColumn() === 0) throw new RuntimeException('No hay administrador activo. Consulta README.md.');
    query('SELECT banner FROM servicios LIMIT 1');
    query('SELECT numero_ticket FROM solicitudes LIMIT 1');
    query('SELECT visible, respuesta FROM resenas LIMIT 1');
    query('SELECT preferencias_notificacion FROM usuario_profesional LIMIT 1');
    echo "Instalación verificada: diez tablas activas y vista de consulta disponibles.\n";
} catch (Throwable $ex) { fwrite(STDERR, $ex->getMessage() . "\n"); exit(1); }
