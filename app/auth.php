<?php
declare(strict_types=1);

const LOGIN_MAX_ATTEMPTS = 3;
const LOGIN_LOCK_MINUTES = 15;

function login_locked(array $account): bool
{
    return !empty($account['bloqueado_hasta']) && $account['bloqueado_hasta'] > date('Y-m-d H:i:s');
}

function authenticate_account(string $email, string $password): array
{
    // Los errores se devuelven, no se lanzan dentro de la transacción:
    // así el contador y el bloqueo se confirman incluso cuando el login falla.
    return transaction(function () use ($email, $password) {
        $account = account_by_email($email, true);
        if ($account && login_locked($account)) {
            return ['error'=>'Usuario bloqueado. Espera 15 minutos desde el bloqueo o contacta al administrador para desbloquear tu cuenta.'];
        }
        if ($account && !empty($account['bloqueado_hasta'])) {
            account_update($account, ['intentos_fallidos'=>0,'bloqueado_hasta'=>null]);
            $account['intentos_fallidos'] = 0;
            $account['bloqueado_hasta'] = null;
        }
        $valid = password_verify($password, $account['password_hash'] ?? '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.');
        if (!$account || !$valid) {
            if ($account) {
                $attempts = min(LOGIN_MAX_ATTEMPTS, (int)$account['intentos_fallidos'] + 1);
                $until = $attempts >= LOGIN_MAX_ATTEMPTS ? date('Y-m-d H:i:s', time() + LOGIN_LOCK_MINUTES * 60) : null;
                account_update($account, ['intentos_fallidos'=>$attempts,'bloqueado_hasta'=>$until]);
                audit('LOGIN_FALLIDO', "Intento fallido $attempts de " . LOGIN_MAX_ATTEMPTS, $account);
                if ($until) {
                    audit('BLOQUEO_LOGIN', 'Cuenta bloqueada 15 minutos por tres intentos fallidos', $account);
                    return ['error'=>'Usuario bloqueado por tres intentos fallidos. Espera 15 minutos o contacta al administrador.'];
                }
            }
            return ['error'=>'Correo o contraseña incorrectos. Tres intentos fallidos bloquean la cuenta durante 15 minutos.'];
        }
        account_update($account, ['intentos_fallidos'=>0,'bloqueado_hasta'=>null]);
        if ($account['estado'] !== 'ACTIVO') return ['error'=>'Tu cuenta está desactivada. Contacta al administrador.'];
        if ($account['aprobacion'] === 'PENDIENTE') return ['error'=>'Tu cuenta profesional está pendiente de aprobación por el administrador. Aún no puedes iniciar sesión.'];
        if ($account['aprobacion'] === 'RECHAZADA') return ['error'=>'Tu cuenta profesional no fue aprobada. Contacta al administrador.'];
        return ['account'=>$account];
    });
}
