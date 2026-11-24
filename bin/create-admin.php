<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__) . '/app/bootstrap.php';
try {
    $input = json_decode(stream_get_contents(STDIN), true, 512, JSON_THROW_ON_ERROR);
    $email = mb_strtolower(trim($input['correo'] ?? ''));
    $password = $input['password'] ?? ''; password_policy($password);
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) throw new RuntimeException('Correo inválido.');
    account_lock(fn() => transaction(function () use ($email, $password) {
        $created = account_insert('ADMIN',['nombre'=>'Administración','apellido'=>'NetLinks','correo'=>$email,'password_hash'=>password_hash($password,PASSWORD_DEFAULT),'aprobacion'=>'APROBADA']);
        audit('ADMIN_CLI', 'Administrador creado por consola', $created);
    }));
    echo "Administrador creado, sin modificar cuentas existentes.\n";
} catch (Throwable $ex) { fwrite(STDERR,"No se creó la cuenta: " . $ex->getMessage() . "\n"); exit(1); }
