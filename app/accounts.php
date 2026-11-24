<?php
declare(strict_types=1);

const ACCOUNT_TABLES = ['ADMIN'=>'usuario_admin', 'PROFESIONAL'=>'usuario_profesional', 'CLIENTE'=>'usuario_cliente'];
const ACCOUNT_FIELDS = ['nombre','apellido','correo','password_hash','password_temporal','tema_preferencias','mostrar_demos','foto_perfil','aprobacion','intentos_fallidos','bloqueado_hasta','estado','creada_en'];

function account_table(string $role): string
{
    if (!isset(ACCOUNT_TABLES[$role])) throw new DomainException('Tipo de usuario inválido.');
    return ACCOUNT_TABLES[$role];
}
function account_pk(string $role): string { return 'id_' . account_table($role); }
function account_find(string $role, int $id, bool $lock = false): ?array
{
    $table = account_table($role); $pk = account_pk($role);
    $row = query("SELECT *, $pk AS id FROM $table WHERE $pk=?" . ($lock ? ' FOR UPDATE' : ''), [$id])->fetch();
    return $row ? $row + ['rol'=>$role] : null;
}
function account_by_email(string $email, bool $lock = false): ?array
{
    $rows = query('SELECT id, rol FROM vista_usuarios WHERE correo=?', [$email])->fetchAll();
    if (count($rows) > 1) throw new DomainException('Hay un conflicto de correos entre cuentas. Contacta al administrador.');
    if (!$rows) return null;
    $account = account_find($rows[0]['rol'], (int)$rows[0]['id'], $lock);
    return $account && mb_strtolower($account['correo']) === mb_strtolower($email) ? $account : null;
}
function account_update(array $account, array $values): void
{
    $table = account_table($account['rol']); $pk = account_pk($account['rol']);
    if (!$values || array_diff(array_keys($values), ACCOUNT_FIELDS)) throw new LogicException('Campos de cuenta inválidos.');
    $set = implode(', ', array_map(fn($name) => "`$name`=?", array_keys($values)));
    query("UPDATE $table SET $set WHERE $pk=?", [...array_values($values), $account['id']]);
}
function account_lock(callable $callback): mixed
{
    // Serializa altas/correos/cambios de tipo: UNIQUE de cada tabla no cubre otras tablas.
    $name = 'netlinks.accounts.' . substr(hash('sha256', config()['DB_NAME']),0,32);
    if ((int)query('SELECT GET_LOCK(?, 10)', [$name])->fetchColumn() !== 1) throw new DomainException('Hay otra actualización de cuentas. Inténtalo de nuevo.');
    try { return $callback(); }
    finally { query('SELECT RELEASE_LOCK(?)', [$name]); }
}
function account_insert(string $role, array $values, ?int $id = null, ?array $except = null): array
{
    $table = account_table($role); $pk = account_pk($role);
    if (!$values || array_diff(array_keys($values),ACCOUNT_FIELDS)) throw new LogicException('Campos de alta inválidos.');
    $taken = account_by_email($values['correo']);
    if ($taken && (!$except || $taken['rol'] !== $except['rol'] || (int)$taken['id'] !== (int)$except['id'])) throw new DomainException('Ese correo ya está registrado en otra cuenta.');
    if (db()->inTransaction() === false) throw new LogicException('Las altas de cuentas requieren una transacción y account_lock.');
    if ($id !== null) $values = [$pk=>$id] + $values;
    $columns = implode(',', array_keys($values)); $marks = implode(',', array_fill(0,count($values),'?'));
    query("INSERT INTO $table ($columns) VALUES ($marks)", array_values($values));
    return account_find($role, $id ?? (int)db()->lastInsertId());
}
function target_account(bool $lock = false): array
{
    $role = text('tipo_usuario', 20);
    $account = account_find($role, post_id('id'), $lock);
    if (!$account) throw new DomainException('Usuario no encontrado.');
    return $account;
}
