<?php
$admin = require_role(['ADMIN']); $id = max(0,(int)($_GET['id'] ?? 0));
$type = is_string($_GET['tipo'] ?? null) ? $_GET['tipo'] : '';
$edit = $id && isset(ACCOUNT_TABLES[$type]) ? account_find($type,$id) : null;
if ($id && !$edit) throw new DomainException('Usuario no encontrado.');
$filter = is_string($_GET['filtro'] ?? null) ? $_GET['filtro'] : 'todos';
$where = match ($filter) {
    'pendientes' => " WHERE u.rol='PROFESIONAL' AND u.aprobacion='PENDIENTE'",
    'bloqueados' => ' WHERE u.bloqueado_hasta>NOW()',
    default => '',
};
$users = query('SELECT u.* FROM vista_usuarios u' . $where . " ORDER BY (u.aprobacion='PENDIENTE') DESC, u.rol, u.id DESC")->fetchAll();
$counts = query("SELECT COUNT(*) AS total, COALESCE(SUM(u.rol='PROFESIONAL' AND u.aprobacion='PENDIENTE'),0) AS pendientes, COALESCE(SUM(u.bloqueado_hasta>NOW()),0) AS bloqueados FROM vista_usuarios u")->fetch();
?>
<div class="page-heading"><div><span class="eyebrow">Administración</span><h1>Gestión de Usuarios</h1><p class="muted">Crea y edita cuentas, aprueba profesionales y gestiona sus accesos. Desactivar conserva el historial.</p></div><?= icon('settings', 'heading-icon') ?></div>
<div class="stats-grid">
    <article class="panel stat"><span>Usuarios</span><strong><?= e($counts['total']) ?></strong><small>Cuentas registradas</small></article>
    <article class="panel stat"><span>Profesionales pendientes</span><strong><?= e($counts['pendientes']) ?></strong><small>Esperando tu aprobación</small></article>
    <article class="panel stat"><span>Usuarios bloqueados</span><strong><?= e($counts['bloqueados']) ?></strong><small>Bloqueo temporal de acceso</small></article>
</div>
<div class="management-grid users-management">
    <section class="panel">
        <h2><?= $edit ? 'Editar usuario #' . $id : 'Crear usuario' ?></h2>
        <form method="post" class="stack">
            <?= csrf() ?><input type="hidden" name="action" value="usuario"><input type="hidden" name="id" value="<?= e($id) ?>"><input type="hidden" name="tipo_usuario" value="<?= e($edit['rol'] ?? '') ?>">
            <div class="form-grid"><label>Nombre<input name="nombre" maxlength="80" value="<?= e($edit['nombre'] ?? '') ?>" required></label><label>Apellido<input name="apellido" maxlength="80" value="<?= e($edit['apellido'] ?? '') ?>" required></label></div>
            <label>Correo<input type="email" name="correo" maxlength="190" value="<?= e($edit['correo'] ?? '') ?>" required></label>
            <div class="form-grid">
                <label>Rol<select name="rol"><?php foreach (['CLIENTE','PROFESIONAL','ADMIN'] as $role): ?><option <?= ($edit['rol'] ?? '') === $role ? 'selected' : '' ?>><?= e($role) ?></option><?php endforeach ?></select></label>
                <label>Estado<select name="estado"><?php foreach (['ACTIVO','INACTIVO'] as $state): ?><option <?= ($edit['estado'] ?? '') === $state ? 'selected' : '' ?>><?= e($state) ?></option><?php endforeach ?></select></label>
            </div>
            <label>Aprobación profesional<select name="aprobacion"><?php foreach (['APROBADA'=>'Aprobada','PENDIENTE'=>'Pendiente','RECHAZADA'=>'Rechazada'] as $value=>$label): ?><option value="<?= e($value) ?>" <?= ($edit['aprobacion'] ?? 'APROBADA') === $value ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach ?></select></label>
            <small class="muted">Solo aplica a profesionales. Las cuentas creadas por el administrador pueden aprobarse directamente. Rechazar o dejar pendiente impide el acceso, aunque la cuenta esté activa.</small>
            <label><?= $edit ? 'Nueva contraseña (opcional)' : 'Contraseña inicial' ?><input type="password" name="password" minlength="14" maxlength="72" pattern="(?=.*\p{Lu})(?=.*\p{Ll})(?=.*[0-9])(?=.*[^\p{L}\p{N}\s]).{14,}" autocomplete="new-password" aria-describedby="password-help" <?= $edit ? '' : 'required' ?>></label>
            <small id="password-help" class="muted"><?= e(password_requirements()) ?> Una cuenta con servicios o solicitudes no puede cambiar de rol. Cambiar la clave no elimina un bloqueo: usa Desbloquear.</small>
            <button>Guardar usuario</button>
            <?php if ($edit): ?><a href="<?= e(url('usuarios')) ?>">Cancelar edición</a><?php endif ?>
        </form>
        <?php if ($edit): ?>
        <hr><h3>Acceso de esta cuenta</h3>
        <p class="muted">Intentos fallidos: <?= login_locked($edit) || empty($edit['bloqueado_hasta']) ? (int)$edit['intentos_fallidos'] : 0 ?> de 3.
            <?php if (login_locked($edit)): ?>Bloqueada hasta <?= e($edit['bloqueado_hasta']) ?> (Panamá).<?php endif ?>
        </p>
        <div class="actions">
            <form method="post"><?= csrf() ?><input type="hidden" name="action" value="acceso_usuario"><input type="hidden" name="id" value="<?= e($id) ?>"><input type="hidden" name="tipo_usuario" value="<?= e($type) ?>"><input type="hidden" name="operacion" value="desbloquear"><button class="secondary small">Desbloquear / reiniciar intentos</button></form>
            <?php if ($type !== 'ADMIN' || $id !== (int)$admin['id']): ?><form method="post" data-confirm="¿Bloquear el acceso de esta cuenta durante 15 minutos?"><?= csrf() ?><input type="hidden" name="action" value="acceso_usuario"><input type="hidden" name="id" value="<?= e($id) ?>"><input type="hidden" name="tipo_usuario" value="<?= e($type) ?>"><input type="hidden" name="operacion" value="bloquear"><button class="secondary small">Bloquear 15 minutos</button></form><?php endif ?>
        </div>
        <?php endif ?>
    </section>
    <section class="panel">
        <h2>Usuarios <span class="count"><?= e(count($users)) ?></span></h2>
        <nav class="category-chips" aria-label="Filtrar usuarios">
            <?php foreach (['todos'=>'Todos','pendientes'=>'Pendientes','bloqueados'=>'Bloqueados'] as $key=>$label): ?><a class="chip <?= $filter === $key ? 'selected' : '' ?>" href="<?= e(url('usuarios',['filtro'=>$key])) ?>"><?= e($label) ?></a><?php endforeach ?>
        </nav>
        <div class="table-wrap"><table><thead><tr><th>Persona</th><th>Rol / estado</th><th>Acceso</th><th>Acciones</th></tr></thead><tbody>
        <?php foreach ($users as $account): $locked = login_locked($account); ?>
            <tr>
                <td><div class="person-name"><?= avatar_markup($account) ?><strong><?= e($account['nombre'].' '.$account['apellido']) ?></strong></div><small><?= e($account['correo']) ?></small></td>
                <td><?= e($account['rol']) ?><small class="badge <?= e(strtolower($account['estado'])) ?>"><?= e($account['estado']) ?></small>
                    <?php if ($account['rol'] === 'PROFESIONAL'): ?><small class="badge <?= $account['aprobacion'] === 'APROBADA' ? 'activo' : ($account['aprobacion'] === 'PENDIENTE' ? 'pendiente' : 'inactivo') ?>"><?= e($account['aprobacion']) ?></small><?php endif ?>
                </td>
                <td><span class="badge <?= $locked ? 'inactivo' : 'activo' ?>"><?= $locked ? 'Bloqueado' : 'Sin bloqueo' ?></span>
                    <?php if ($locked): ?><small>Hasta <?= e(date('d/m H:i',strtotime($account['bloqueado_hasta']))) ?> · Panamá</small><?php endif ?>
                    <small><?= $locked || empty($account['bloqueado_hasta']) ? (int)$account['intentos_fallidos'] : 0 ?>/3 intentos fallidos</small>
                </td>
                <td><div class="user-actions">
                    <a href="<?= e(url('usuarios',['id'=>$account['id'],'tipo'=>$account['rol']])) ?>">Editar →</a>
                    <?php $self = $account['rol'] === 'ADMIN' && (int)$account['id'] === (int)$admin['id']; $next = $account['estado'] === 'ACTIVO' ? 'INACTIVO' : 'ACTIVO'; ?>
                    <?php if (!$self): ?>
                        <form method="post" <?= $next === 'INACTIVO' ? 'data-confirm="¿Desactivar esta cuenta? Conservará su historial."' : '' ?>><?= csrf() ?><input type="hidden" name="action" value="estado_usuario"><input type="hidden" name="id" value="<?= e($account['id']) ?>"><input type="hidden" name="tipo_usuario" value="<?= e($account['rol']) ?>"><input type="hidden" name="estado" value="<?= e($next) ?>"><button class="small secondary"><?= $next === 'INACTIVO' ? 'Desactivar' : 'Reactivar' ?></button></form>
                    <?php endif ?>
                    <?php if ($account['rol'] === 'PROFESIONAL' && $account['aprobacion'] !== 'APROBADA'): ?>
                        <form method="post"><?= csrf() ?><input type="hidden" name="action" value="aprobacion_profesional"><input type="hidden" name="id" value="<?= e($account['id']) ?>"><input type="hidden" name="aprobacion" value="APROBADA"><button class="small secondary">Aprobar</button></form>
                    <?php endif ?>
                    <?php if ($account['rol'] === 'PROFESIONAL' && $account['aprobacion'] === 'PENDIENTE'): ?>
                        <form method="post" data-confirm="¿Rechazar esta solicitud de cuenta profesional?"><?= csrf() ?><input type="hidden" name="action" value="aprobacion_profesional"><input type="hidden" name="id" value="<?= e($account['id']) ?>"><input type="hidden" name="aprobacion" value="RECHAZADA"><button class="small secondary">Rechazar</button></form>
                    <?php endif ?>
                    <?php if ($locked || (int)$account['intentos_fallidos'] > 0): ?>
                        <form method="post"><?= csrf() ?><input type="hidden" name="action" value="acceso_usuario"><input type="hidden" name="id" value="<?= e($account['id']) ?>"><input type="hidden" name="tipo_usuario" value="<?= e($account['rol']) ?>"><input type="hidden" name="operacion" value="desbloquear"><button class="small secondary"><?= $locked ? 'Desbloquear' : 'Reiniciar intentos' ?></button></form>
                    <?php endif ?>
                </div></td>
            </tr>
        <?php endforeach ?>
        </tbody></table></div>
        <?php if (!$users): ?><p class="empty muted">No hay usuarios que coincidan con este filtro.</p><?php endif ?>
        <p class="muted access-note">El bloqueo se guarda por cuenta, no por navegador. Termina automáticamente a los 15 minutos, sin reactivar usuarios inactivos ni aprobar profesionales pendientes.</p>
    </section>
</div>
