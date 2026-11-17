<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__) . '/app/bootstrap.php';
try {
    $input = json_decode(stream_get_contents(STDIN), true, 512, JSON_THROW_ON_ERROR);
    $email = mb_strtolower(trim($input['correo'] ?? ''));
    $password = $input['password'] ?? ''; password_policy($password);
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) throw new RuntimeException('Correo inválido.');
    transaction(function () use ($email, $password) {
        query("INSERT INTO usuarios (rol_id,nombre,apellido,correo,password_hash) VALUES ((SELECT id FROM roles WHERE nombre='ADMIN'), 'Administración', 'NetLinks', ?, ?)", [$email,password_hash($password,PASSWORD_DEFAULT)]);
        audit('ADMIN_CLI', 'Administrador creado por consola', (int)db()->lastInsertId());
    });
    echo "Administrador creado, sin modificar cuentas existentes.\n";
} catch (Throwable $ex) { fwrite(STDERR,"No se creó la cuenta: " . $ex->getMessage() . "\n"); exit(1); }
