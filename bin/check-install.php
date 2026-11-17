<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__) . '/app/bootstrap.php';
try {
    foreach (['pdo_mysql','mbstring','session'] as $extension) if (!extension_loaded($extension)) throw new RuntimeException("Falta la extensión $extension.");
    foreach (['roles','usuarios','categorias','servicios','disponibilidad','solicitudes','resenas','bitacora'] as $table) query("SELECT 1 FROM `$table` LIMIT 1");
    query('SELECT password_temporal FROM usuarios LIMIT 1');
    if ((int)query("SELECT COUNT(*) FROM usuarios u JOIN roles r ON r.id=u.rol_id WHERE r.nombre='ADMIN' AND u.estado='ACTIVO'")->fetchColumn() === 0) throw new RuntimeException('No hay administrador activo. Consulta README.md.');
    echo "Instalación verificada: conexión y ocho tablas disponibles.\n";
} catch (Throwable $ex) { fwrite(STDERR, $ex->getMessage() . "\n"); exit(1); }
