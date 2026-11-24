<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__) . '/app/bootstrap.php';

try {
    account_lock(fn() => transaction(function () {
        $accounts = require ROOT . '/app/demo-accounts.php';
        foreach ($accounts as [$role, $name, $surname, $email, $temporary]) {
            $legacy = str_replace('@netlinks.pa', '@netlinks.test', $email);
            $account = account_by_email($legacy,true);
            if (!$account || $account['rol'] !== $role) continue;
            if (account_by_email($email)) throw new RuntimeException("Ya existe $email. Resuelve el conflicto de correos antes de migrar; no se sobrescribió ninguna cuenta.");
            account_update($account,['correo'=>$email]);
            // Solo se sustituye la clave original pública; jamás una contraseña personalizada.
            if (password_verify('NetLinks2026!', $account['password_hash'])) {
                password_policy($temporary);
                account_update($account,['password_hash'=>password_hash($temporary,PASSWORD_DEFAULT),'password_temporal'=>1]);
            }
            audit('MIGRACION_DEMO', "Correo demo actualizado a $email; contraseña personalizada conservada si existía", $account);
        }
        foreach ([
            ['cliente@netlinks.pa','CLIENTE','Diego','Torres','Giovani','Sanchez'],
            ['profesional@netlinks.pa','PROFESIONAL','Valeria','Mendoza','Andres','Sinclair'],
        ] as [$email,$role,$oldName,$oldSurname,$name,$surname]) {
            $account = account_by_email($email,true);
            if (!$account || $account['rol'] !== $role || $account['nombre'] !== $oldName || $account['apellido'] !== $oldSurname) continue;
            account_update($account,['nombre'=>$name,'apellido'=>$surname]);
            audit('NOMBRE_DEMO', "Nombre de cuenta demo actualizado: $name $surname", $account);
        }
    }));
    echo "Migración demo verificada; no se restablecen contraseñas personalizadas.\n";
} catch (Throwable $ex) { fwrite(STDERR, $ex->getMessage() . "\n"); exit(1); }
