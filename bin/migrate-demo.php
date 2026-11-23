<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__) . '/app/bootstrap.php';

try {
    transaction(function () {
        $accounts = require ROOT . '/app/demo-accounts.php';
        foreach ($accounts as [$role, $name, $surname, $email, $temporary]) {
            $legacy = str_replace('@netlinks.pa', '@netlinks.test', $email);
            $account = query('SELECT u.*, r.nombre AS rol FROM usuarios u JOIN roles r ON r.id=u.rol_id WHERE u.correo=? FOR UPDATE', [$legacy])->fetch();
            if (!$account || $account['rol'] !== $role) continue;
            if (query('SELECT id FROM usuarios WHERE correo=?', [$email])->fetch()) throw new RuntimeException("Ya existe $email. Resuelve el conflicto de correos antes de migrar; no se sobrescribió ninguna cuenta.");
            query('UPDATE usuarios SET correo=? WHERE id=?', [$email, $account['id']]);
            // Solo se sustituye la clave original pública; jamás una contraseña personalizada.
            if (password_verify('NetLinks2026!', $account['password_hash'])) {
                password_policy($temporary);
                query('UPDATE usuarios SET password_hash=?, password_temporal=1 WHERE id=?', [password_hash($temporary, PASSWORD_DEFAULT), $account['id']]);
            }
            audit('MIGRACION_DEMO', "Correo demo actualizado a $email; contraseña personalizada conservada si existía", (int)$account['id']);
        }
        foreach ([
            ['cliente@netlinks.pa','CLIENTE','Diego','Torres','Giovani','Sanchez'],
            ['profesional@netlinks.pa','PROFESIONAL','Valeria','Mendoza','Andres','Sinclair'],
        ] as [$email,$role,$oldName,$oldSurname,$name,$surname]) {
            $account = query('SELECT u.*, r.nombre AS rol FROM usuarios u JOIN roles r ON r.id=u.rol_id WHERE u.correo=? FOR UPDATE', [$email])->fetch();
            if (!$account || $account['rol'] !== $role || $account['nombre'] !== $oldName || $account['apellido'] !== $oldSurname) continue;
            query('UPDATE usuarios SET nombre=?, apellido=? WHERE id=?', [$name,$surname,$account['id']]);
            audit('NOMBRE_DEMO', "Nombre de cuenta demo actualizado: $name $surname", (int)$account['id']);
        }
    });
    echo "Migración demo verificada; no se restablecen contraseñas personalizadas.\n";
} catch (Throwable $ex) { fwrite(STDERR, $ex->getMessage() . "\n"); exit(1); }
