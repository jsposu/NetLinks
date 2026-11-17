<?php
require_role(['ADMIN']); $id = max(0,(int)($_GET['id'] ?? 0));
$edit = $id ? query('SELECT u.*, r.nombre AS rol FROM usuarios u JOIN roles r ON r.id=u.rol_id WHERE u.id=?',[$id])->fetch() : null;
if ($id && !$edit) throw new DomainException('Usuario no encontrado.');
$users = query('SELECT u.id, u.nombre, u.apellido, u.correo, u.estado, r.nombre AS rol FROM usuarios u JOIN roles r ON r.id=u.rol_id ORDER BY u.id DESC')->fetchAll();
?>
<div class="page-heading"><div><span class="eyebrow">ADMINISTRACIÓN</span><h1>Personas que conectan.</h1><p class="muted">Crea, edita o desactiva cuentas. No se eliminan registros con historial.</p></div></div>
<div class="management-grid">
    <section class="panel">
        <h2><?= $edit ? 'Editar usuario #' . $id : 'Crear usuario' ?></h2>
        <form method="post" class="stack">
            <?= csrf() ?><input type="hidden" name="action" value="usuario"><input type="hidden" name="id" value="<?= $id ?>">
            <div class="form-grid"><label>Nombre<input name="nombre" maxlength="80" value="<?= e($edit['nombre'] ?? '') ?>" required></label><label>Apellido<input name="apellido" maxlength="80" value="<?= e($edit['apellido'] ?? '') ?>" required></label></div>
            <label>Correo<input type="email" name="correo" maxlength="190" value="<?= e($edit['correo'] ?? '') ?>" required></label>
            <div class="form-grid">
                <label>Rol<select name="rol"><?php foreach (['CLIENTE','PROFESIONAL','ADMIN'] as $role): ?><option <?= ($edit['rol'] ?? '') === $role ? 'selected' : '' ?>><?= $role ?></option><?php endforeach ?></select></label>
                <label>Estado<select name="estado"><?php foreach (['ACTIVO','INACTIVO'] as $state): ?><option <?= ($edit['estado'] ?? '') === $state ? 'selected' : '' ?>><?= $state ?></option><?php endforeach ?></select></label>
            </div>
            <label><?= $edit ? 'Nueva contraseña (opcional)' : 'Contraseña inicial' ?><input type="password" name="password" minlength="14" maxlength="72" pattern="(?=.*\p{Lu})(?=.*\p{Ll})(?=.*[0-9])(?=.*[^\p{L}\p{N}\s]).{14,}" autocomplete="new-password" aria-describedby="password-help" <?= $edit ? '' : 'required' ?>></label>
            <small id="password-help" class="muted"><?= e(password_requirements()) ?> Una cuenta con servicios o solicitudes no puede cambiar de rol.</small>
            <button>Guardar usuario</button>
            <?php if ($edit): ?><a href="<?= e(url('usuarios')) ?>">Cancelar edición</a><?php endif ?>
        </form>
    </section>
    <section class="panel">
        <h2>Comunidad <span class="count"><?= count($users) ?></span></h2>
        <div class="table-wrap"><table><thead><tr><th>Persona</th><th>Rol / estado</th><th>Acción</th></tr></thead><tbody>
        <?php foreach ($users as $u): ?><tr><td><strong><?= e($u['nombre'] . ' ' . $u['apellido']) ?></strong><small><?= e($u['correo']) ?></small></td><td><?= e($u['rol']) ?><small class="badge <?= strtolower($u['estado']) ?>"><?= e($u['estado']) ?></small></td><td><a href="<?= e(url('usuarios',['id'=>$u['id']])) ?>">Editar →</a></td></tr><?php endforeach ?>
        </tbody></table></div>
    </section>
</div>
