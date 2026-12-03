<?php
declare(strict_types=1);

date_default_timezone_set('America/Panama');
define('ROOT', dirname(__DIR__));
require_once ROOT . '/app/appearance.php';
require_once ROOT . '/app/icons.php';
require_once ROOT . '/app/auth.php';
require_once ROOT . '/app/avatars.php';
require_once ROOT . '/app/images.php';
require_once ROOT . '/app/accounts.php';
require_once ROOT . '/app/notifications.php';

function config(): array
{
    static $values;
    if ($values !== null) return $values;
    $values = ['DB_HOST'=>'127.0.0.1', 'DB_PORT'=>'3306', 'DB_NAME'=>'netlinks', 'DB_USER'=>'root', 'DB_PASSWORD'=>''];
    if (is_file(ROOT . '/.env')) {
        foreach (file(ROOT . '/.env', FILE_IGNORE_NEW_LINES) as $line) {
            if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) continue;
            [$key, $value] = explode('=', $line, 2);
            if (array_key_exists($key, $values)) $values[$key] = $value;
        }
    }
    foreach ($values as $key => $value) {
        if (getenv($key) !== false) $values[$key] = getenv($key);
    }
    return $values;
}

function connection(array $c, bool $database = true): PDO
{
    if (!preg_match('/^[a-zA-Z0-9_]+$/D', $c['DB_NAME'])) throw new RuntimeException('Nombre de base inválido.');
    return new PDO('mysql:host=' . $c['DB_HOST'] . ';port=' . (int)$c['DB_PORT'] . ($database ? ';dbname=' . $c['DB_NAME'] : '') . ';charset=utf8mb4', $c['DB_USER'], $c['DB_PASSWORD'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET time_zone = '-05:00'",
    ]);
}

function db(): PDO
{
    static $pdo;
    return $pdo ??= connection(config());
}

function query(string $sql, array $params = []): PDOStatement
{
    // Toda consulta pasa por aquí: sentencia preparada y cada valor ligado con su tipo.
    // Los identificadores (tablas/columnas) solo provienen de listas fijas del código.
    $statement = db()->prepare($sql);
    foreach (array_values($params) as $index => $value) {
        $statement->bindValue($index + 1, $value, match (true) {
            is_int($value) => PDO::PARAM_INT,
            is_bool($value) => PDO::PARAM_BOOL,
            $value === null => PDO::PARAM_NULL,
            default => PDO::PARAM_STR,
        });
    }
    $statement->execute();
    return $statement;
}

function e(mixed $value): string { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function url(string $page = 'catalogo', array $params = []): string { return 'index.php?' . http_build_query(['page'=>$page] + $params); }
function redirect(string $page, array $params = []): never { header('Location: ' . url($page, $params)); exit; }
function flash(string $message, string $type = 'success'): void { $_SESSION['flash'] = [$message, $type]; }
function money(mixed $value): string { return '$' . number_format((float)$value, 2); }
// Texto secundario plegado: el usuario lo abre solo si lo necesita.
function info(string $text, string $label = 'Más información', string $class = ''): string
{
    if (trim($text) === '') return '';
    return '<details class="info ' . e($class) . '"><summary>' . e($label) . '</summary><p class="pre-wrap">' . e($text) . '</p></details>';
}
function state_label(string $state): string
{
    return ['ACTIVO'=>'Activo','INACTIVO'=>'Inactivo','PENDIENTE'=>'Pendiente','ACEPTADA'=>'Aceptada','COMPLETADA'=>'Atendida','CANCELADA'=>'Cancelada','NO_ASISTIO'=>'No asistió','APROBADA'=>'Aprobada','RECHAZADA'=>'Rechazada'][$state] ?? $state;
}
function badge(string $state): string { return '<span class="badge ' . e(strtolower($state)) . '">' . e(state_label($state)) . '</span>'; }

function user(): ?array
{
    static $loaded = false, $current = null;
    if (!$loaded) {
        $loaded = true;
        if (isset($_SESSION['uid'], $_SESSION['rol']) && isset(ACCOUNT_TABLES[$_SESSION['rol']])) {
            $current = account_find($_SESSION['rol'], (int)$_SESSION['uid']);
            if ($current && ($current['estado'] !== 'ACTIVO' || $current['aprobacion'] !== 'APROBADA' || login_locked($current))) $current = null;
        }
        if (!$current) unset($_SESSION['uid'], $_SESSION['rol']);
    }
    return $current;
}

function require_role(array $roles = []): array
{
    $u = user();
    if (!$u) { flash('Inicia sesión para continuar.', 'error'); redirect('login'); }
    if ($roles && !in_array($u['rol'], $roles, true)) throw new DomainException('No tienes permiso para esta acción.');
    return $u;
}

function csrf(): string
{
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    return '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">';
}

function check_csrf(): void
{
    $expected = $_SESSION['csrf'] ?? null;
    if (!is_string($expected) || strlen($expected) !== 64 || !is_string($_POST['csrf'] ?? null) || !hash_equals($expected, $_POST['csrf'])) {
        throw new DomainException('El formulario venció. Recarga la página e inténtalo de nuevo.');
    }
}

function text(string $key, int $max, bool $required = true): string
{
    $value = $_POST[$key] ?? '';
    if (!is_string($value)) throw new DomainException('El formulario contiene un valor inválido.');
    $value = trim($value);
    if (($required && $value === '') || mb_strlen($value) > $max) throw new DomainException('Revisa el campo ' . str_replace('_', ' ', $key) . ' (máximo ' . $max . ' caracteres).');
    return $value;
}

function post_id(string $key): int
{
    $value = filter_var($_POST[$key] ?? null, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
    if ($value === false || $value === null) throw new DomainException('Identificador inválido.');
    return $value;
}

function password_policy(string $password): void
{
    if (mb_strlen($password) < 14 || strlen($password) > 72 || !preg_match('/\p{Lu}/u', $password) || !preg_match('/\p{Ll}/u', $password) || !preg_match('/[0-9]/', $password) || !preg_match('/[^\p{L}\p{N}\s]/u', $password)) {
        throw new DomainException(password_requirements());
    }
}

function password_requirements(): string
{
    return 'La contraseña debe tener al menos 14 caracteres, una mayúscula, una minúscula, un número y un carácter especial (no un espacio). Máximo 72 bytes.';
}

function audit(string $action, string $detail, ?array $actor = null): void
{
    $actor ??= isset($_SESSION['uid'],$_SESSION['rol']) ? ['id'=>(int)$_SESSION['uid'],'rol'=>$_SESSION['rol']] : null;
    $ids = ['ADMIN'=>null,'PROFESIONAL'=>null,'CLIENTE'=>null];
    if ($actor) { account_table($actor['rol']); $ids[$actor['rol']] = $actor['id']; }
    query('INSERT INTO bitacora (id_usuario_admin,id_usuario_profesional,id_usuario_cliente,accion,detalle) VALUES (?,?,?,?,?)', [...array_values($ids),$action,$detail]);
}

function transaction(callable $callback): mixed
{
    db()->beginTransaction();
    try { $result = $callback(); db()->commit(); return $result; }
    catch (Throwable $ex) { if (db()->inTransaction()) db()->rollBack(); throw $ex; }
}

function service_owned(int $id, array $u, bool $lock = false): array
{
    $s = query('SELECT *, id_servicio AS id FROM servicios WHERE id_servicio=?' . ($lock ? ' FOR UPDATE' : ''), [$id])->fetch();
    if (!$s || ($u['rol'] !== 'ADMIN' && (int)$s['id_usuario_profesional'] !== (int)$u['id'])) throw new DomainException('El servicio no existe o no te pertenece.');
    return $s;
}

if (PHP_SAPI !== 'cli') {
    ini_set('display_errors', '0');
    ini_set('session.use_strict_mode', '1');
    session_name('netlinks_session');
    session_set_cookie_params(['httponly'=>true, 'samesite'=>'Lax', 'secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off', 'path'=>'/']);
    session_start();
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: same-origin');
    header("Content-Security-Policy: default-src 'self'; style-src 'self'; script-src 'self'; img-src 'self' data: blob:; frame-ancestors 'none'; base-uri 'self'; form-action 'self'");
    header('Cache-Control: no-store');
}
