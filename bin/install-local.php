<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__) . '/app/bootstrap.php';
require ROOT . '/app/schema.php';

try {
    $input = json_decode(stream_get_contents(STDIN), true, 512, JSON_THROW_ON_ERROR);
    $c = array_intersect_key($input, config()) + config();
    if (!in_array($c['DB_HOST'], ['localhost','127.0.0.1','::1'], true)) throw new RuntimeException('Solo se admite MySQL local.');
    $pdo = connection($c, false);
    $exists = (bool)$pdo->query('SELECT SCHEMA_NAME FROM information_schema.schemata WHERE schema_name=' . $pdo->quote($c['DB_NAME']))->fetchColumn();
    $pdo->exec('CREATE DATABASE IF NOT EXISTS `' . $c['DB_NAME'] . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    $pdo->exec('USE `' . $c['DB_NAME'] . '`');
    $name = 'netlinks.schema.' . substr(hash('sha256',$c['DB_NAME']),0,32);
    $lock = $pdo->prepare('SELECT GET_LOCK(?,10)'); $lock->execute([$name]);
    if ((int)$lock->fetchColumn() !== 1) throw new RuntimeException('Hay otra instalación en curso.');
    try {
        $legacy = schema_exists($pdo,'usuarios');
        if ($legacy) migrate_legacy_schema($pdo);
        else $pdo->exec(schema_sql());
        $column = $pdo->query("SELECT 1 FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='servicios' AND column_name='banner'")->fetchColumn();
        if (!$column) $pdo->exec('ALTER TABLE servicios ADD COLUMN banner VARCHAR(52) NULL');
    } finally {
        $release = $pdo->prepare('SELECT RELEASE_LOCK(?)'); $release->execute([$name]);
    }
    echo json_encode(['ok'=>true,'state'=>!$exists ? 'new' : ($legacy ? 'migrated' : 'existing')]);
} catch (Throwable $ex) {
    $auth = $ex instanceof PDOException && in_array((int)($ex->errorInfo[1] ?? 0),[1045,1698],true);
    error_log((string)$ex);
    echo json_encode(['ok'=>false,'auth'=>$auth,'message'=>$ex instanceof PDOException ? 'No se pudo preparar MySQL. Revisa conexión, permisos y el registro PHP; no borres la base.' : $ex->getMessage()]);
    exit(1);
}
