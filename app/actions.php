<?php
declare(strict_types=1);

function handle_action(): never
{
    check_csrf();
    $action = text('action', 40);
    if (!empty(user()['password_temporal']) && !in_array($action, ['password', 'logout'], true)) {
        flash('Debes cambiar tu contraseña temporal antes de continuar.', 'error');
        redirect('perfil');
    }
    switch ($action) {
        case 'login':
            $email = mb_strtolower(text('correo', 190));
            $password = text('password', 72);
            $result = authenticate_account($email, $password);
            if (isset($result['error'])) throw new DomainException($result['error']);
            $account = $result['account'];
            session_regenerate_id(true);
            $_SESSION['uid'] = (int)$account['id'];
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
            audit('LOGIN', 'Inicio de sesión');
            flash(!empty($account['password_temporal']) ? 'Debes cambiar tu contraseña temporal antes de continuar.' : '¡Qué gusto verte de nuevo!');
            redirect(!empty($account['password_temporal']) ? 'perfil' : 'panel');
        case 'registro':
            $nombre = text('nombre', 80); $apellido = text('apellido', 80);
            $email = mb_strtolower(text('correo', 190));
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) throw new DomainException('Escribe un correo válido.');
            $password = text('password', 72); password_policy($password);
            $role = text('rol', 20);
            if (!in_array($role, ['CLIENTE', 'PROFESIONAL'], true)) throw new DomainException('Rol de registro inválido.');
            transaction(function () use ($nombre, $apellido, $email, $password, $role) {
                query('INSERT INTO usuarios (rol_id, nombre, apellido, correo, password_hash, aprobacion) VALUES ((SELECT id FROM roles WHERE nombre=?), ?, ?, ?, ?, ?)', [$role, $nombre, $apellido, $email, password_hash($password, PASSWORD_DEFAULT), $role === 'PROFESIONAL' ? 'PENDIENTE' : 'APROBADA']);
                audit('REGISTRO', $role === 'PROFESIONAL' ? 'Cuenta profesional creada pendiente de aprobación' : 'Cuenta cliente creada', (int)db()->lastInsertId());
            });
            flash($role === 'PROFESIONAL' ? 'Solicitud de cuenta profesional enviada. Un administrador debe aprobarla antes de que puedas iniciar sesión.' : 'Cuenta creada. Ya puedes iniciar sesión.');
            redirect('login');
        case 'logout':
            require_role(); audit('LOGOUT', 'Cierre de sesión');
            $_SESSION = []; session_regenerate_id(true);
            flash('Has cerrado sesión.'); redirect('catalogo');
        case 'perfil':
            $u = require_role();
            $nombre = text('nombre', 80); $apellido = text('apellido', 80);
            transaction(function () use ($u, $nombre, $apellido) {
                query('UPDATE usuarios SET nombre=?, apellido=? WHERE id=?', [$nombre, $apellido, $u['id']]);
                audit('PERFIL', 'Datos del perfil actualizados');
            });
            flash('Perfil actualizado.'); redirect('perfil');
        case 'foto_perfil':
            $u = require_role();
            $remove = text('eliminar', 1, false) === '1';
            $newPhoto = $remove ? null : store_avatar(is_array($_FILES['foto'] ?? null) ? $_FILES['foto'] : []);
            try {
                $oldPhoto = transaction(function () use ($u, $newPhoto, $remove) {
                    $old = query('SELECT foto_perfil FROM usuarios WHERE id=? FOR UPDATE', [$u['id']])->fetchColumn();
                    query('UPDATE usuarios SET foto_perfil=? WHERE id=?', [$newPhoto, $u['id']]);
                    audit('FOTO_PERFIL', $remove ? 'Foto de perfil eliminada' : 'Foto de perfil actualizada');
                    return is_string($old) ? $old : null;
                });
            } catch (Throwable $ex) { remove_avatar($newPhoto); throw $ex; }
            remove_avatar($oldPhoto);
            flash($remove ? 'Foto eliminada. Se muestran tus iniciales.' : 'Foto de perfil actualizada.'); redirect('perfil');
        case 'apariencia':
            $u = require_role();
            $appearance = validate_appearance([
                'preset'=>$_POST['preset'] ?? '',
                'colores'=>is_array($_POST['colores'] ?? null) ? $_POST['colores'] : [],
            ]);
            transaction(function () use ($u, $appearance) {
                query('UPDATE usuarios SET tema_preferencias=? WHERE id=?', [json_encode($appearance, JSON_THROW_ON_ERROR), $u['id']]);
                audit('APARIENCIA', 'Preferencias de tema actualizadas');
            });
            flash('Apariencia guardada en tu cuenta.'); redirect('ajustes');
        case 'demos':
            $u = require_role(['ADMIN','PROFESIONAL']);
            $visible = text('mostrar', 1);
            if (!in_array($visible, ['0','1'], true)) throw new DomainException('Opción de demostración inválida.');
            transaction(function () use ($u, $visible) {
                query('UPDATE usuarios SET mostrar_demos=? WHERE id=?', [(int)$visible, $u['id']]);
                audit('DEMOS', $visible === '0' ? 'Ejemplos retirados de mi vista' : 'Ejemplos restaurados en mi vista');
            });
            flash($visible === '0' ? 'Ejemplos retirados de tu vista. Tus servicios reales no cambiaron.' : 'Ejemplos visibles de nuevo.');
            redirect('servicios');
        case 'password':
            $u = require_role();
            if (!password_verify(text('actual', 72), $u['password_hash'])) throw new DomainException('La contraseña actual no coincide.');
            $new = text('password', 72); password_policy($new);
            if (!empty($u['password_temporal']) && password_verify($new, $u['password_hash'])) throw new DomainException('Elige una contraseña diferente de la temporal.');
            transaction(function () use ($new, $u) {
                query('UPDATE usuarios SET password_hash=?, password_temporal=0 WHERE id=?', [password_hash($new, PASSWORD_DEFAULT), $u['id']]);
                audit('PASSWORD', 'Contraseña actualizada');
            });
            session_regenerate_id(true); $_SESSION['csrf'] = bin2hex(random_bytes(32));
            flash('Contraseña cambiada.'); redirect('perfil');
        case 'servicio':
            $u = require_role(['ADMIN','PROFESIONAL']);
            $id = (int)($_POST['id'] ?? 0);
            $titulo = text('titulo', 120); $descripcion = text('descripcion', 5000);
            $precio = text('precio', 12);
            if (!preg_match('/^\d{1,8}(\.\d{1,2})?$/D', $precio)) throw new DomainException('El precio debe ser positivo y tener hasta dos decimales.');
            $selectedCategory = text('categoria_id', 20);
            $newCategory = $selectedCategory === 'nueva' ? text('nueva_categoria', 80) : null;
            $categoria = $newCategory !== null ? null : post_id('categoria_id');
            $icon = text('icono', 20, false) ?: 'briefcase';
            if (!isset(service_icons()[$icon])) throw new DomainException('Selecciona un icono válido.');
            $estado = text('estado', 10);
            if (!in_array($estado, ['ACTIVO','INACTIVO'], true)) throw new DomainException('Estado inválido.');
            transaction(function () use ($id, $u, $titulo, $descripcion, $precio, $categoria, $estado, $icon, $newCategory) {
                if ($id) service_owned($id, $u, true);
                if ($newCategory !== null) {
                    $existing = query('SELECT id, estado FROM categorias WHERE nombre=?', [$newCategory])->fetch();
                    if ($existing && $existing['estado'] !== 'ACTIVO') throw new DomainException('Esa categoría está desactivada. Contacta al administrador para reactivarla.');
                    if ($existing) $categoria = (int)$existing['id'];
                    else {
                        query('INSERT INTO categorias (nombre, descripcion) VALUES (?, ?)', [$newCategory, '']);
                        $categoria = (int)db()->lastInsertId();
                        audit('CATEGORIA', "Categoría #$categoria creada al publicar un servicio");
                    }
                }
                if (!query("SELECT id FROM categorias WHERE id=? AND estado='ACTIVO'", [$categoria])->fetch()) throw new DomainException('Selecciona una categoría activa.');
                if ($id) query('UPDATE servicios SET titulo=?, descripcion=?, precio=?, categoria_id=?, estado=?, icono=? WHERE id=?', [$titulo, $descripcion, $precio, $categoria, $estado, $icon, $id]);
                else query('INSERT INTO servicios (profesional_id, categoria_id, titulo, descripcion, precio, estado, icono) VALUES (?, ?, ?, ?, ?, ?, ?)', [$u['id'], $categoria, $titulo, $descripcion, $precio, $estado, $icon]);
                audit('SERVICIO', $id ? "Servicio #$id actualizado" : 'Servicio creado');
            });
            flash('Servicio guardado.'); redirect('servicios');
        case 'desactivar_servicio':
            $u = require_role(['ADMIN','PROFESIONAL']); $id = post_id('id');
            transaction(function () use ($u, $id) { service_owned($id, $u, true); query("UPDATE servicios SET estado='INACTIVO' WHERE id=?", [$id]); audit('SERVICIO', "Servicio #$id desactivado"); });
            flash('Servicio desactivado; se conserva su historial.'); redirect('servicios');
        case 'horario':
            $u = require_role(['ADMIN','PROFESIONAL']); $id = post_id('servicio_id');
            $fecha = text('fecha', 10); $inicio = text('hora_inicio', 5); $fin = text('hora_fin', 5); $cupos = post_id('cupos');
            $date = DateTimeImmutable::createFromFormat('!Y-m-d H:i', "$fecha $inicio");
            if (!$date || $date->format('Y-m-d H:i') !== "$fecha $inicio" || $date <= new DateTimeImmutable() || !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/D', $fin) || $fin <= $inicio || $cupos > 500) throw new DomainException('Usa una fecha futura, hora final posterior y entre 1 y 500 cupos.');
            transaction(function () use ($u, $id, $fecha, $inicio, $fin, $cupos) {
                service_owned($id, $u, true);
                if (query("SELECT id FROM disponibilidad WHERE servicio_id=? AND fecha=? AND estado='ACTIVO' AND hora_inicio < ? AND hora_fin > ?", [$id, $fecha, $fin, $inicio])->fetch()) throw new DomainException('El horario se superpone con otro de este servicio.');
                query('INSERT INTO disponibilidad (servicio_id, fecha, hora_inicio, hora_fin, cupos_total, cupos_disponibles) VALUES (?, ?, ?, ?, ?, ?)', [$id, $fecha, $inicio, $fin, $cupos, $cupos]);
                audit('HORARIO', "Horario creado para servicio #$id");
            });
            flash('Horario agregado.'); redirect('horarios', ['id'=>$id]);
        case 'desactivar_horario':
            $u = require_role(['ADMIN','PROFESIONAL']); $id = post_id('id');
            $service = transaction(function () use ($u, $id) {
                $h = query('SELECT * FROM disponibilidad WHERE id=? FOR UPDATE', [$id])->fetch();
                if (!$h) throw new DomainException('Horario no encontrado.');
                service_owned((int)$h['servicio_id'], $u);
                query("UPDATE disponibilidad SET estado='INACTIVO' WHERE id=?", [$id]);
                audit('HORARIO', "Horario #$id cerrado a nuevas solicitudes");
                return $h['servicio_id'];
            });
            flash('Horario cerrado. Las solicitudes existentes se conservan.'); redirect('horarios', ['id'=>$service]);
        case 'reservar':
            $u = require_role(['CLIENTE']); $id = post_id('disponibilidad_id'); $notas = text('notas', 1000, false);
            transaction(function () use ($u, $id, $notas) {
                $h = query('SELECT * FROM disponibilidad WHERE id=? FOR UPDATE', [$id])->fetch();
                if (!$h || $h['estado'] !== 'ACTIVO' || (int)$h['cupos_disponibles'] < 1 || $h['fecha'] . ' ' . $h['hora_inicio'] <= date('Y-m-d H:i:s')) throw new DomainException('Este horario ya no tiene cupos o no está disponible.');
                $s = query("SELECT s.id FROM servicios s JOIN usuarios u ON u.id=s.profesional_id JOIN categorias c ON c.id=s.categoria_id WHERE s.id=? AND s.estado='ACTIVO' AND u.estado='ACTIVO' AND u.aprobacion='APROBADA' AND c.estado='ACTIVO'", [$h['servicio_id']])->fetch();
                if (!$s) throw new DomainException('El servicio no está disponible.');
                if (query("SELECT id FROM solicitudes WHERE disponibilidad_id=? AND cliente_id=? AND estado <> 'CANCELADA'", [$id, $u['id']])->fetch()) throw new DomainException('Ya tienes una solicitud en este horario.');
                query('UPDATE disponibilidad SET cupos_disponibles=cupos_disponibles-1 WHERE id=?', [$id]);
                query('INSERT INTO solicitudes (cliente_id, disponibilidad_id, notas) VALUES (?, ?, ?)', [$u['id'], $id, $notas]);
                audit('SOLICITUD', 'Solicitud #' . db()->lastInsertId() . ' creada');
            });
            flash('¡Solicitud enviada! El profesional confirmará tu atención.'); redirect('solicitudes');
        case 'estado_solicitud':
            $u = require_role(); $id = post_id('id'); $estado = text('estado', 15);
            transaction(function () use ($u, $id, $estado) {
                // Bloqueo siempre en el orden horario → solicitud para evitar cancelaciones dobles.
                $ref = query('SELECT disponibilidad_id FROM solicitudes WHERE id=?', [$id])->fetch();
                if (!$ref) throw new DomainException('Solicitud no encontrada.');
                query('SELECT id FROM disponibilidad WHERE id=? FOR UPDATE', [$ref['disponibilidad_id']]);
                $s = query('SELECT so.*, se.profesional_id FROM solicitudes so JOIN disponibilidad d ON d.id=so.disponibilidad_id JOIN servicios se ON se.id=d.servicio_id WHERE so.id=? FOR UPDATE', [$id])->fetch();
                $owner = $u['rol'] === 'ADMIN' || ($u['rol'] === 'PROFESIONAL' && (int)$s['profesional_id'] === (int)$u['id']);
                $client = $u['rol'] === 'CLIENTE' && (int)$s['cliente_id'] === (int)$u['id'];
                $allowed = ['PENDIENTE'=>['ACEPTADA','CANCELADA'], 'ACEPTADA'=>['COMPLETADA','CANCELADA']];
                if ((!$owner && !$client) || ($client && $estado !== 'CANCELADA') || !in_array($estado, $allowed[$s['estado']] ?? [], true)) throw new DomainException('No puedes realizar ese cambio de estado.');
                query('UPDATE solicitudes SET estado=? WHERE id=?', [$estado, $id]);
                if ($estado === 'CANCELADA') query('UPDATE disponibilidad SET cupos_disponibles=cupos_disponibles+1 WHERE id=? AND cupos_disponibles<cupos_total', [$s['disponibilidad_id']]);
                audit('ESTADO_SOLICITUD', "Solicitud #$id: $estado");
            });
            flash('Estado de la solicitud actualizado.'); redirect('solicitudes');
        case 'resena':
            $u = require_role(['CLIENTE']); $id = post_id('solicitud_id'); $rating = post_id('calificacion'); $comment = text('comentario', 1000);
            if ($rating > 5) throw new DomainException('La calificación debe estar entre 1 y 5.');
            transaction(function () use ($u, $id, $rating, $comment) {
                $s = query('SELECT * FROM solicitudes WHERE id=? FOR UPDATE', [$id])->fetch();
                if (!$s || (int)$s['cliente_id'] !== (int)$u['id'] || $s['estado'] !== 'COMPLETADA') throw new DomainException('Solo puedes reseñar tus atenciones completadas.');
                query('INSERT INTO resenas (solicitud_id, calificacion, comentario) VALUES (?, ?, ?)', [$id, $rating, $comment]);
                audit('RESENA', "Reseña de solicitud #$id");
            });
            flash('Gracias por compartir tu experiencia.'); redirect('solicitudes');
        case 'categoria':
            require_role(['ADMIN']); $id = (int)($_POST['id'] ?? 0);
            $nombre = text('nombre', 80); $descripcion = text('descripcion', 255, false); $estado = text('estado', 10);
            if (!in_array($estado, ['ACTIVO','INACTIVO'], true)) throw new DomainException('Estado inválido.');
            transaction(function () use ($id, $nombre, $descripcion, $estado) {
                if ($id) query('UPDATE categorias SET nombre=?, descripcion=?, estado=? WHERE id=?', [$nombre, $descripcion, $estado, $id]);
                else query('INSERT INTO categorias (nombre, descripcion, estado) VALUES (?, ?, ?)', [$nombre, $descripcion, $estado]);
                audit('CATEGORIA', $id ? "Categoría #$id actualizada" : 'Categoría creada');
            });
            flash('Categoría guardada.'); redirect('categorias');
        case 'usuario':
            $u = require_role(['ADMIN']); $id = (int)($_POST['id'] ?? 0);
            $nombre = text('nombre', 80); $apellido = text('apellido', 80); $email = mb_strtolower(text('correo', 190));
            $role = text('rol', 20); $estado = text('estado', 10); $password = text('password', 72, false);
            $approval = text('aprobacion', 10, false);
            if ($approval !== '' && !in_array($approval, ['PENDIENTE','APROBADA','RECHAZADA'], true)) throw new DomainException('Aprobación inválida.');
            if (!filter_var($email, FILTER_VALIDATE_EMAIL) || !in_array($role, ['ADMIN','PROFESIONAL','CLIENTE'], true) || !in_array($estado, ['ACTIVO','INACTIVO'], true)) throw new DomainException('Revisa correo, rol y estado.');
            if ($id === (int)$u['id'] && ($role !== 'ADMIN' || $estado !== 'ACTIVO')) throw new DomainException('No puedes desactivar tu propia cuenta ni quitarte el rol administrador.');
            if (!$id || $password !== '') password_policy($password);
            transaction(function () use ($id, $nombre, $apellido, $email, $role, $estado, $password, $approval) {
                $rolId = query('SELECT id FROM roles WHERE nombre=?', [$role])->fetchColumn();
                if ($id) {
                    $old = query('SELECT u.*, r.nombre AS rol FROM usuarios u JOIN roles r ON r.id=u.rol_id WHERE u.id=? FOR UPDATE', [$id])->fetch();
                    if (!$old) throw new DomainException('Usuario no encontrado.');
                    if ($old['rol'] !== $role && (query('SELECT id FROM servicios WHERE profesional_id=? LIMIT 1', [$id])->fetch() || query('SELECT id FROM solicitudes WHERE cliente_id=? LIMIT 1', [$id])->fetch())) throw new DomainException('Este usuario tiene historial. Puedes desactivarlo, pero no cambiar su rol.');
                    $newApproval = $role === 'PROFESIONAL' ? ($approval ?: $old['aprobacion']) : 'APROBADA';
                    query('UPDATE usuarios SET nombre=?, apellido=?, correo=?, rol_id=?, estado=?, aprobacion=? WHERE id=?', [$nombre, $apellido, $email, $rolId, $estado, $newApproval, $id]);
                    if ($old['aprobacion'] !== $newApproval) audit('APROBACION_PROFESIONAL', "Usuario #$id: $newApproval");
                    if ($password !== '') query('UPDATE usuarios SET password_hash=? WHERE id=?', [password_hash($password, PASSWORD_DEFAULT), $id]);
                } else query('INSERT INTO usuarios (nombre, apellido, correo, rol_id, estado, password_hash, aprobacion) VALUES (?, ?, ?, ?, ?, ?, ?)', [$nombre, $apellido, $email, $rolId, $estado, password_hash($password, PASSWORD_DEFAULT), $role === 'PROFESIONAL' ? ($approval ?: 'APROBADA') : 'APROBADA']);
                audit('USUARIO', $id ? "Usuario #$id actualizado" : 'Usuario creado');
            });
            flash('Usuario guardado.'); redirect('usuarios');
        case 'aprobacion_profesional':
            require_role(['ADMIN']); $id = post_id('id'); $approval = text('aprobacion', 10);
            if (!in_array($approval, ['APROBADA','RECHAZADA','PENDIENTE'], true)) throw new DomainException('Aprobación inválida.');
            transaction(function () use ($id, $approval) {
                $target = query('SELECT u.id, r.nombre AS rol FROM usuarios u JOIN roles r ON r.id=u.rol_id WHERE u.id=? FOR UPDATE', [$id])->fetch();
                if (!$target || $target['rol'] !== 'PROFESIONAL') throw new DomainException('Selecciona una cuenta profesional.');
                query('UPDATE usuarios SET aprobacion=? WHERE id=?', [$approval,$id]);
                audit('APROBACION_PROFESIONAL', "Usuario #$id: $approval");
            });
            flash('Aprobación del profesional actualizada. El estado activo y el bloqueo de acceso se gestionan por separado.'); redirect('usuarios');
        case 'acceso_usuario':
            $u = require_role(['ADMIN']); $id = post_id('id'); $operation = text('operacion', 15);
            if (!in_array($operation, ['bloquear','desbloquear'], true)) throw new DomainException('Operación de acceso inválida.');
            if ($operation === 'bloquear' && $id === (int)$u['id']) throw new DomainException('No puedes bloquear tu propia cuenta desde administración.');
            transaction(function () use ($id, $operation) {
                if (!query('SELECT id FROM usuarios WHERE id=? FOR UPDATE', [$id])->fetch()) throw new DomainException('Usuario no encontrado.');
                $until = $operation === 'bloquear' ? date('Y-m-d H:i:s',time()+LOGIN_LOCK_MINUTES*60) : null;
                query('UPDATE usuarios SET intentos_fallidos=0, bloqueado_hasta=? WHERE id=?', [$until,$id]);
                audit('ACCESO_USUARIO', "Usuario #$id: $operation");
            });
            flash($operation === 'bloquear' ? 'Usuario bloqueado durante 15 minutos.' : 'Usuario desbloqueado; contador de intentos reiniciado.'); redirect('usuarios');
        default: throw new DomainException('Acción desconocida.');
    }
}
