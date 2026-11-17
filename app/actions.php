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
            $attempts = $_SESSION['login_attempts'] ?? [];
            $attempts = array_values(array_filter($attempts, fn($at) => $at > time() - 300));
            $_SESSION['login_attempts'] = $attempts;
            if (count($attempts) >= 8) throw new DomainException('Demasiados intentos. Espera cinco minutos.');
            $account = query('SELECT * FROM usuarios WHERE correo=? AND estado=\'ACTIVO\'', [$email])->fetch();
            // Hash ficticio para no omitir el coste de verificación si no existe el correo.
            $valid = password_verify($password, $account['password_hash'] ?? '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.');
            if (!$account || !$valid) { $_SESSION['login_attempts'][] = time(); throw new DomainException('Correo o contraseña incorrectos.'); }
            session_regenerate_id(true);
            $_SESSION['uid'] = (int)$account['id'];
            unset($_SESSION['login_attempts']);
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
                query('INSERT INTO usuarios (rol_id, nombre, apellido, correo, password_hash) VALUES ((SELECT id FROM roles WHERE nombre=?), ?, ?, ?, ?)', [$role, $nombre, $apellido, $email, password_hash($password, PASSWORD_DEFAULT)]);
                audit('REGISTRO', 'Cuenta creada', (int)db()->lastInsertId());
            });
            flash('Cuenta creada. Ya puedes iniciar sesión.'); redirect('login');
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
            $categoria = post_id('categoria_id');
            $estado = text('estado', 10);
            if (!in_array($estado, ['ACTIVO','INACTIVO'], true)) throw new DomainException('Estado inválido.');
            transaction(function () use ($id, $u, $titulo, $descripcion, $precio, $categoria, $estado) {
                if ($id) service_owned($id, $u, true);
                if (!query("SELECT id FROM categorias WHERE id=? AND estado='ACTIVO'", [$categoria])->fetch()) throw new DomainException('Selecciona una categoría activa.');
                if ($id) query('UPDATE servicios SET titulo=?, descripcion=?, precio=?, categoria_id=?, estado=? WHERE id=?', [$titulo, $descripcion, $precio, $categoria, $estado, $id]);
                else query('INSERT INTO servicios (profesional_id, categoria_id, titulo, descripcion, precio, estado) VALUES (?, ?, ?, ?, ?, ?)', [$u['id'], $categoria, $titulo, $descripcion, $precio, $estado]);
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
                $s = query("SELECT s.id FROM servicios s JOIN usuarios u ON u.id=s.profesional_id JOIN categorias c ON c.id=s.categoria_id WHERE s.id=? AND s.estado='ACTIVO' AND u.estado='ACTIVO' AND c.estado='ACTIVO'", [$h['servicio_id']])->fetch();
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
            if (!filter_var($email, FILTER_VALIDATE_EMAIL) || !in_array($role, ['ADMIN','PROFESIONAL','CLIENTE'], true) || !in_array($estado, ['ACTIVO','INACTIVO'], true)) throw new DomainException('Revisa correo, rol y estado.');
            if ($id === (int)$u['id'] && ($role !== 'ADMIN' || $estado !== 'ACTIVO')) throw new DomainException('No puedes desactivar tu propia cuenta ni quitarte el rol administrador.');
            if (!$id || $password !== '') password_policy($password);
            transaction(function () use ($id, $nombre, $apellido, $email, $role, $estado, $password) {
                $rolId = query('SELECT id FROM roles WHERE nombre=?', [$role])->fetchColumn();
                if ($id) {
                    $old = query('SELECT u.*, r.nombre AS rol FROM usuarios u JOIN roles r ON r.id=u.rol_id WHERE u.id=? FOR UPDATE', [$id])->fetch();
                    if (!$old) throw new DomainException('Usuario no encontrado.');
                    if ($old['rol'] !== $role && (query('SELECT id FROM servicios WHERE profesional_id=? LIMIT 1', [$id])->fetch() || query('SELECT id FROM solicitudes WHERE cliente_id=? LIMIT 1', [$id])->fetch())) throw new DomainException('Este usuario tiene historial. Puedes desactivarlo, pero no cambiar su rol.');
                    query('UPDATE usuarios SET nombre=?, apellido=?, correo=?, rol_id=?, estado=? WHERE id=?', [$nombre, $apellido, $email, $rolId, $estado, $id]);
                    if ($password !== '') query('UPDATE usuarios SET password_hash=? WHERE id=?', [password_hash($password, PASSWORD_DEFAULT), $id]);
                } else query('INSERT INTO usuarios (nombre, apellido, correo, rol_id, estado, password_hash) VALUES (?, ?, ?, ?, ?, ?)', [$nombre, $apellido, $email, $rolId, $estado, password_hash($password, PASSWORD_DEFAULT)]);
                audit('USUARIO', $id ? "Usuario #$id actualizado" : 'Usuario creado');
            });
            flash('Usuario guardado.'); redirect('usuarios');
        default: throw new DomainException('Acción desconocida.');
    }
}
