<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__) . '/app/bootstrap.php';

try {
    $input = json_decode(stream_get_contents(STDIN), true, 512, JSON_THROW_ON_ERROR);
    $c = array_intersect_key($input, config()) + config();
    if (!in_array($c['DB_HOST'], ['localhost','127.0.0.1','::1'], true)) throw new RuntimeException('Solo se admite MySQL local.');
    $pdo = connection($c, false);
    $exists = (bool)$pdo->query('SELECT SCHEMA_NAME FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME=' . $pdo->quote($c['DB_NAME']))->fetchColumn();
    $pdo->exec('CREATE DATABASE IF NOT EXISTS `' . $c['DB_NAME'] . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    $pdo->exec('USE `' . $c['DB_NAME'] . '`');
    // CREATE IF NOT EXISTS es aditivo: nunca reemplaza tablas ni filas existentes.
    $pdo->exec(file_get_contents(ROOT . '/database/schema.sql'));
    // Migración aditiva explícita para instalaciones de la versión anterior.
    $column = $pdo->prepare("SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=? AND TABLE_NAME='usuarios' AND COLUMN_NAME='password_temporal'");
    $column->execute([$c['DB_NAME']]);
    if (!$column->fetchColumn()) $pdo->exec('ALTER TABLE usuarios ADD COLUMN password_temporal TINYINT(1) NOT NULL DEFAULT 0 AFTER password_hash');
    foreach ([
        ['usuarios', 'tema_preferencias', 'TEXT NULL'],
        ['usuarios', 'mostrar_demos', 'TINYINT(1) NOT NULL DEFAULT 1'],
        ['usuarios', 'foto_perfil', 'VARCHAR(52) NULL'],
        ['usuarios', 'aprobacion', "ENUM('PENDIENTE','APROBADA','RECHAZADA') NOT NULL DEFAULT 'APROBADA'"],
        ['usuarios', 'intentos_fallidos', 'TINYINT UNSIGNED NOT NULL DEFAULT 0'],
        ['usuarios', 'bloqueado_hasta', 'DATETIME NULL'],
        ['servicios', 'icono', "VARCHAR(20) NOT NULL DEFAULT 'briefcase'"],
    ] as [$table, $name, $definition]) {
        $check = $pdo->prepare('SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=? AND TABLE_NAME=? AND COLUMN_NAME=?');
        $check->execute([$c['DB_NAME'], $table, $name]);
        if (!$check->fetchColumn()) $pdo->exec("ALTER TABLE `$table` ADD COLUMN `$name` $definition");
    }
    echo json_encode(['ok'=>true, 'state'=>$exists ? 'existing' : 'new']);
} catch (Throwable $ex) {
    $auth = $ex instanceof PDOException && in_array((int)($ex->errorInfo[1] ?? 0), [1045,1698], true);
    error_log((string)$ex);
    echo json_encode(['ok'=>false, 'auth'=>$auth, 'message'=>$auth ? 'Credenciales MySQL incorrectas.' : 'No se pudo preparar MySQL. Inicia MySQL en XAMPP, revisa el puerto y los permisos de la cuenta.']);
    exit(1);
}
