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
            $_SESSION['rol'] = $account['rol'];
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
            account_lock(fn() => transaction(function () use ($nombre, $apellido, $email, $password, $role) {
                $created = account_insert($role, ['nombre'=>$nombre,'apellido'=>$apellido,'correo'=>$email,'password_hash'=>password_hash($password,PASSWORD_DEFAULT),'aprobacion'=>$role === 'PROFESIONAL' ? 'PENDIENTE' : 'APROBADA']);
                audit('REGISTRO', $role === 'PROFESIONAL' ? 'Cuenta profesional creada pendiente de aprobación' : 'Cuenta cliente creada', $created);
                if ($role === 'PROFESIONAL') foreach (query("SELECT id_usuario_admin FROM usuario_admin WHERE estado='ACTIVO'")->fetchAll() as $admin) {
                    notify('ADMIN', (int)$admin['id_usuario_admin'], 'CUENTA', 'Profesional pendiente de aprobación', $nombre . ' ' . $apellido . ' · ' . $email, 'usuarios');
                }
            }));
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
                account_update($u, ['nombre'=>$nombre,'apellido'=>$apellido]);
                audit('PERFIL', 'Datos del perfil actualizados');
            });
            flash('Perfil actualizado.'); redirect('perfil');
        case 'foto_perfil':
            $u = require_role();
            $remove = text('eliminar', 1, false) === '1';
            $newPhoto = $remove ? null : store_avatar(is_array($_FILES['foto'] ?? null) ? $_FILES['foto'] : []);
            try {
                $oldPhoto = transaction(function () use ($u, $newPhoto, $remove) {
                    $old = account_find($u['rol'], (int)$u['id'], true)['foto_perfil'];
                    account_update($u, ['foto_perfil'=>$newPhoto]);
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
                account_update($u, ['tema_preferencias'=>json_encode($appearance, JSON_THROW_ON_ERROR)]);
                audit('APARIENCIA', 'Preferencias de tema actualizadas');
            });
            $frame = text('marco', 10, false);
            if (in_array($frame, ['contrast','plain'], true)) setcookie('netlinks-frame', $frame, ['expires'=>time()+31536000, 'path'=>'/', 'samesite'=>'Lax']);
            // El interruptor del menú guarda en segundo plano (silencioso) o vuelve a la página actual.
            if (text('silencioso', 1, false) === '1') { http_response_code(204); exit; }
            global $pages;
            $back = text('volver', 30, false);
            flash('Apariencia guardada en tu cuenta.'); $backId = (int)text('volver_id', 10, false);
            redirect(isset($pages[$back]) ? $back : 'ajustes', isset($pages[$back]) && $backId > 0 ? ['id'=>$backId] : []);
        case 'demos':
            $u = require_role(['ADMIN','PROFESIONAL']);
            $visible = text('mostrar', 1);
            if (!in_array($visible, ['0','1'], true)) throw new DomainException('Opción de demostración inválida.');
            transaction(function () use ($u, $visible) {
                account_update($u, ['mostrar_demos'=>(int)$visible]);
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
                account_update($u, ['password_hash'=>password_hash($new,PASSWORD_DEFAULT),'password_temporal'=>0]);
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
            $professional = $u['rol'] === 'ADMIN' ? post_id('id_usuario_profesional') : (int)$u['id'];
            $icon = text('icono', 20, false) ?: 'briefcase';
            if (!isset(service_icons()[$icon])) throw new DomainException('Selecciona un icono válido.');
            $estado = text('estado', 10);
            if (!in_array($estado, ['ACTIVO','INACTIVO'], true)) throw new DomainException('Estado inválido.');
            if ($id) service_owned($id, $u);
            $removeBanner = ($_POST['eliminar_banner'] ?? '') === '1';
            $upload = is_array($_FILES['banner'] ?? null) ? $_FILES['banner'] : [];
            $newBanner = ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE ? store_image($upload, 'banner') : null;
            try {
            [$oldBanner, $savedId] = transaction(function () use ($id, $u, $titulo, $descripcion, $precio, $categoria, $estado, $icon, $newCategory, $professional, $removeBanner, $newBanner) {
                $old = $id ? service_owned($id, $u, true) : null;
                $banner = $newBanner ?? ($removeBanner ? null : ($old['banner'] ?? null));
                $owner = account_find('PROFESIONAL', $professional);
                if (!$owner || $owner['estado'] !== 'ACTIVO' || $owner['aprobacion'] !== 'APROBADA') throw new DomainException('Selecciona un profesional activo y aprobado.');
                if ($newCategory !== null) {
                    $existing = query('SELECT id_categoria AS id, estado FROM categorias WHERE nombre=?', [$newCategory])->fetch();
                    if ($existing && $existing['estado'] !== 'ACTIVO') throw new DomainException('Esa categoría está desactivada. Contacta al administrador para reactivarla.');
                    if ($existing) $categoria = (int)$existing['id'];
                    else {
                        query('INSERT INTO categorias (nombre, descripcion) VALUES (?, ?)', [$newCategory, '']);
                        $categoria = (int)db()->lastInsertId();
                        audit('CATEGORIA', "Categoría #$categoria creada al publicar un servicio");
                    }
                }
                if (!query("SELECT id_categoria FROM categorias WHERE id_categoria=? AND estado='ACTIVO'", [$categoria])->fetch()) throw new DomainException('Selecciona una categoría activa.');
                if ($id) query('UPDATE servicios SET titulo=?, descripcion=?, precio=?, id_categoria=?, estado=?, icono=?, id_usuario_profesional=?, banner=? WHERE id_servicio=?', [$titulo, $descripcion, $precio, $categoria, $estado, $icon, $professional, $banner, $id]);
                else query('INSERT INTO servicios (id_usuario_profesional, id_categoria, titulo, descripcion, precio, estado, icono, banner) VALUES (?, ?, ?, ?, ?, ?, ?, ?)', [$professional, $categoria, $titulo, $descripcion, $precio, $estado, $icon, $banner]);
                $saved = $id ?: (int)db()->lastInsertId();
                audit('SERVICIO', $id ? "Servicio #$id actualizado" : "Servicio #$saved creado");
                return [($newBanner || $removeBanner) ? ($old['banner'] ?? null) : null, $saved];
            });
            } catch (Throwable $ex) { remove_stored_image($newBanner, 'banner'); throw $ex; }
            remove_stored_image($oldBanner, 'banner');
            // Un servicio nuevo sin horarios no se puede solicitar: se lleva directo a crearlos.
            if (!$id) { flash('Servicio publicado. Agrega su primer horario.'); redirect('horarios', ['id'=>$savedId]); }
            flash('Servicio guardado.'); redirect('servicios');
        case 'desactivar_servicio':
        case 'activar_servicio':
            $u = require_role(['ADMIN','PROFESIONAL']); $id = post_id('id');
            $estado = $action === 'activar_servicio' ? 'ACTIVO' : 'INACTIVO';
            transaction(function () use ($u, $id, $estado) { service_owned($id, $u, true); query('UPDATE servicios SET estado=? WHERE id_servicio=?', [$estado, $id]); audit('SERVICIO', "Servicio #$id " . ($estado === 'ACTIVO' ? 'reactivado' : 'desactivado')); });
            flash($estado === 'ACTIVO' ? 'Servicio reactivado.' : 'Servicio desactivado; se conserva su historial.'); redirect('servicios');
        case 'horario':
            $u = require_role(['ADMIN','PROFESIONAL']); $id = post_id('servicio_id');
            $fecha = text('fecha', 10); $inicio = text('hora_inicio', 5); $fin = text('hora_fin', 5); $cupos = post_id('cupos');
            $weeks = (int)(text('repetir', 2, false) ?: 1);
            $date = DateTimeImmutable::createFromFormat('!Y-m-d H:i', "$fecha $inicio");
            if (!$date || $date->format('Y-m-d H:i') !== "$fecha $inicio" || $date <= new DateTimeImmutable() || !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/D', $fin) || $fin <= $inicio || $cupos > 500) throw new DomainException('Usa una fecha futura, hora final posterior y entre 1 y 500 cupos.');
            if ($weeks < 1 || $weeks > 12) throw new DomainException('Puedes repetir un horario hasta 12 semanas.');
            // Repetición semanal: misma hora cada semana; las fechas que chocan con otro horario se omiten.
            [$created, $skipped] = transaction(function () use ($u, $id, $date, $inicio, $fin, $cupos, $weeks) {
                service_owned($id, $u, true);
                $created = 0; $skipped = 0;
                for ($week = 0; $week < $weeks; $week++) {
                    $day = $date->modify("+$week week")->format('Y-m-d');
                    if (query("SELECT id_disponibilidad FROM disponibilidad WHERE id_servicio=? AND fecha=? AND estado='ACTIVO' AND hora_inicio < ? AND hora_fin > ?", [$id, $day, $fin, $inicio])->fetch()) { $skipped++; continue; }
                    query('INSERT INTO disponibilidad (id_servicio, fecha, hora_inicio, hora_fin, cupos_total, cupos_disponibles) VALUES (?, ?, ?, ?, ?, ?)', [$id, $day, $inicio, $fin, $cupos, $cupos]);
                    $created++;
                }
                if (!$created) throw new DomainException($weeks > 1 ? 'Todas las fechas se superponen con horarios existentes.' : 'El horario se superpone con otro de este servicio.');
                audit('HORARIO', "$created horario(s) creado(s) para servicio #$id");
                return [$created, $skipped];
            });
            flash(($created === 1 ? 'Horario agregado.' : "$created horarios agregados.") . ($skipped ? " $skipped se omitieron por superposición." : '')); redirect('horarios', ['id'=>$id]);
        case 'desactivar_horario':
            $u = require_role(['ADMIN','PROFESIONAL']); $id = post_id('id');
            $service = transaction(function () use ($u, $id) {
                $h = query('SELECT * FROM disponibilidad WHERE id_disponibilidad=? FOR UPDATE', [$id])->fetch();
                if (!$h) throw new DomainException('Horario no encontrado.');
                service_owned((int)$h['id_servicio'], $u);
                query("UPDATE disponibilidad SET estado='INACTIVO' WHERE id_disponibilidad=?", [$id]);
                audit('HORARIO', "Horario #$id cerrado a nuevas solicitudes");
                return $h['id_servicio'];
            });
            flash('Horario cerrado. Los tickets existentes se conservan.');
            if (($_POST['volver'] ?? '') === 'tickets') redirect('tickets', ['id'=>$id]);
            redirect('horarios', ['id'=>$service]);
        case 'reabrir_horario':
            $u = require_role(['ADMIN','PROFESIONAL']); $id = post_id('id');
            transaction(function () use ($u, $id) {
                $h = query('SELECT * FROM disponibilidad WHERE id_disponibilidad=? FOR UPDATE', [$id])->fetch();
                if (!$h) throw new DomainException('Horario no encontrado.');
                service_owned((int)$h['id_servicio'], $u, true);
                if ($h['fecha'] . ' ' . $h['hora_inicio'] <= date('Y-m-d H:i:s')) throw new DomainException('Solo puedes reabrir horarios futuros.');
                if (query("SELECT id_disponibilidad FROM disponibilidad WHERE id_servicio=? AND fecha=? AND estado='ACTIVO' AND id_disponibilidad<>? AND hora_inicio < ? AND hora_fin > ?", [$h['id_servicio'], $h['fecha'], $id, $h['hora_fin'], $h['hora_inicio']])->fetch()) throw new DomainException('Se superpone con otro horario activo de este servicio.');
                query("UPDATE disponibilidad SET estado='ACTIVO' WHERE id_disponibilidad=?", [$id]);
                audit('HORARIO', "Horario #$id reabierto");
            });
            flash('Horario reabierto.'); redirect('tickets', ['id'=>$id]);
        case 'cupos_horario':
            // Ajusta la capacidad sin tocar los tickets ocupados.
            $u = require_role(['ADMIN','PROFESIONAL']); $id = post_id('id'); $total = post_id('cupos');
            if ($total > 500) throw new DomainException('Máximo 500 cupos por horario.');
            transaction(function () use ($u, $id, $total) {
                $h = query('SELECT * FROM disponibilidad WHERE id_disponibilidad=? FOR UPDATE', [$id])->fetch();
                if (!$h) throw new DomainException('Horario no encontrado.');
                service_owned((int)$h['id_servicio'], $u, true);
                $taken = (int)$h['cupos_total'] - (int)$h['cupos_disponibles'];
                if ($total < $taken) throw new DomainException("No puedes bajar de $taken cupos: ya están ocupados.");
                query('UPDATE disponibilidad SET cupos_total=?, cupos_disponibles=? WHERE id_disponibilidad=?', [$total, $total - $taken, $id]);
                audit('HORARIO', "Horario #$id: cupos {$h['cupos_total']} → $total");
            });
            flash('Cupos actualizados.'); redirect('tickets', ['id'=>$id]);
        case 'reservar':
            $u = require_role(['CLIENTE']); $id = post_id('disponibilidad_id'); $notas = text('notas', 1000, false);
            $ticket = transaction(function () use ($u, $id, $notas) {
                $h = query('SELECT * FROM disponibilidad WHERE id_disponibilidad=? FOR UPDATE', [$id])->fetch();
                if (!$h || $h['estado'] !== 'ACTIVO' || (int)$h['cupos_disponibles'] < 1 || $h['fecha'] . ' ' . $h['hora_inicio'] <= date('Y-m-d H:i:s')) throw new DomainException('Este horario ya no tiene cupos o no está disponible.');
                $s = query("SELECT s.id_servicio FROM servicios s JOIN usuario_profesional u ON u.id_usuario_profesional=s.id_usuario_profesional JOIN categorias c ON c.id_categoria=s.id_categoria WHERE s.id_servicio=? AND s.estado='ACTIVO' AND u.estado='ACTIVO' AND u.aprobacion='APROBADA' AND c.estado='ACTIVO'", [$h['id_servicio']])->fetch();
                if (!$s) throw new DomainException('El servicio no está disponible.');
                if (query("SELECT id_solicitud FROM solicitudes WHERE id_disponibilidad=? AND id_usuario_cliente=? AND estado <> 'CANCELADA'", [$id, $u['id']])->fetch()) throw new DomainException('Ya tienes una solicitud en este horario.');
                query('UPDATE disponibilidad SET cupos_disponibles=cupos_disponibles-1 WHERE id_disponibilidad=?', [$id]);
                // El horario está bloqueado: el siguiente número es único. Los números nunca se reutilizan.
                $ticket = (int)query('SELECT COALESCE(MAX(numero_ticket),0)+1 FROM solicitudes WHERE id_disponibilidad=?', [$id])->fetchColumn();
                query('INSERT INTO solicitudes (id_usuario_cliente, id_disponibilidad, numero_ticket, notas) VALUES (?, ?, ?, ?)', [$u['id'], $id, $ticket, $notas]);
                audit('SOLICITUD', 'Solicitud #' . db()->lastInsertId() . " creada (ticket #$ticket)");
                $info = query('SELECT s.titulo, s.id_usuario_profesional, d.fecha, d.hora_inicio FROM disponibilidad d JOIN servicios s ON s.id_servicio=d.id_servicio WHERE d.id_disponibilidad=?', [$id])->fetch();
                if (professional_prefs((int)$info['id_usuario_profesional'])['nueva_solicitud']) {
                    notify('PROFESIONAL', (int)$info['id_usuario_profesional'], 'SOLICITUD', 'Nueva solicitud: ' . $info['titulo'], 'Ticket #' . $ticket . ' · ' . $u['nombre'] . ' ' . $u['apellido'] . ' · ' . date('d/m/Y', strtotime($info['fecha'])) . ' ' . substr($info['hora_inicio'], 0, 5), 'tickets', $id);
                }
                return $ticket;
            });
            flash('¡Solicitud enviada! Tu ticket es el #' . $ticket . '. El profesional confirmará tu atención.'); redirect('solicitudes');
        case 'estado_solicitud':
            $u = require_role(); $id = post_id('id'); $estado = text('estado', 15);
            $slot = transaction(function () use ($u, $id, $estado) {
                // Bloqueo siempre en el orden horario → solicitud para evitar cancelaciones dobles.
                $ref = query('SELECT id_disponibilidad FROM solicitudes WHERE id_solicitud=?', [$id])->fetch();
                if (!$ref) throw new DomainException('Solicitud no encontrada.');
                query('SELECT id_disponibilidad FROM disponibilidad WHERE id_disponibilidad=? FOR UPDATE', [$ref['id_disponibilidad']]);
                $s = query('SELECT so.*, se.id_usuario_profesional FROM solicitudes so JOIN disponibilidad d ON d.id_disponibilidad=so.id_disponibilidad JOIN servicios se ON se.id_servicio=d.id_servicio WHERE so.id_solicitud=? FOR UPDATE', [$id])->fetch();
                $owner = $u['rol'] === 'ADMIN' || ($u['rol'] === 'PROFESIONAL' && (int)$s['id_usuario_profesional'] === (int)$u['id']);
                $client = $u['rol'] === 'CLIENTE' && (int)$s['id_usuario_cliente'] === (int)$u['id'];
                $allowed = ['PENDIENTE'=>['ACEPTADA','CANCELADA'], 'ACEPTADA'=>['COMPLETADA','CANCELADA','NO_ASISTIO']];
                if ((!$owner && !$client) || ($client && $estado !== 'CANCELADA') || !in_array($estado, $allowed[$s['estado']] ?? [], true)) throw new DomainException('No puedes realizar ese cambio de estado.');
                if ($estado === 'NO_ASISTIO') {
                    $start = query('SELECT TIMESTAMP(fecha,hora_inicio) FROM disponibilidad WHERE id_disponibilidad=?', [$s['id_disponibilidad']])->fetchColumn();
                    if ($start > date('Y-m-d H:i:s')) throw new DomainException('Marca "No asistió" cuando el horario haya empezado.');
                }
                query('UPDATE solicitudes SET estado=? WHERE id_solicitud=?', [$estado, $id]);
                if ($estado === 'CANCELADA') query('UPDATE disponibilidad SET cupos_disponibles=cupos_disponibles+1 WHERE id_disponibilidad=? AND cupos_disponibles<cupos_total', [$s['id_disponibilidad']]);
                audit('ESTADO_SOLICITUD', "Solicitud #$id: $estado");
                notify_request_change($id, $estado, $u);
                return (int)$s['id_disponibilidad'];
            });
            flash('Ticket actualizado: ' . mb_strtolower(state_label($estado)) . '.');
            if (($_POST['volver'] ?? '') === 'tickets' && $u['rol'] !== 'CLIENTE') redirect('tickets', ['id'=>$slot]);
            redirect('solicitudes');
        case 'resena':
            $u = require_role(['CLIENTE']); $id = post_id('solicitud_id'); $rating = post_id('calificacion'); $comment = text('comentario', 1000);
            if ($rating > 5) throw new DomainException('La calificación debe estar entre 1 y 5.');
            transaction(function () use ($u, $id, $rating, $comment) {
                $s = query('SELECT * FROM solicitudes WHERE id_solicitud=? FOR UPDATE', [$id])->fetch();
                if (!$s || (int)$s['id_usuario_cliente'] !== (int)$u['id'] || $s['estado'] !== 'COMPLETADA') throw new DomainException('Solo puedes reseñar tus atenciones completadas.');
                query('INSERT INTO resenas (id_solicitud, calificacion, comentario) VALUES (?, ?, ?)', [$id, $rating, $comment]);
                audit('RESENA', "Reseña de solicitud #$id");
            });
            flash('Gracias por compartir tu experiencia.'); redirect('solicitudes');
        case 'visibilidad_resena':
            // Moderación: ocultar es una baja lógica reversible; la reseña y su historial se conservan.
            require_role(['ADMIN']); $id = post_id('id'); $visible = text('visible', 1);
            if (!in_array($visible, ['0','1'], true)) throw new DomainException('Opción inválida.');
            transaction(function () use ($id, $visible) {
                if (!query('SELECT id_resena FROM resenas WHERE id_resena=? FOR UPDATE', [$id])->fetch()) throw new DomainException('Reseña no encontrada.');
                query('UPDATE resenas SET visible=? WHERE id_resena=?', [(int)$visible, $id]);
                audit('RESENA', "Reseña #$id " . ($visible === '1' ? 'visible' : 'oculta'));
            });
            flash($visible === '1' ? 'Reseña visible de nuevo.' : 'Reseña oculta del público.'); redirect('resenas');
        case 'responder_resena':
            $u = require_role(['PROFESIONAL']); $id = post_id('id'); $reply = text('respuesta', 1000, false);
            $service = transaction(function () use ($u, $id, $reply) {
                $r = query('SELECT r.id_resena, se.id_servicio, se.id_usuario_profesional FROM resenas r JOIN solicitudes so ON so.id_solicitud=r.id_solicitud JOIN disponibilidad d ON d.id_disponibilidad=so.id_disponibilidad JOIN servicios se ON se.id_servicio=d.id_servicio WHERE r.id_resena=? FOR UPDATE', [$id])->fetch();
                if (!$r || (int)$r['id_usuario_profesional'] !== (int)$u['id']) throw new DomainException('Solo puedes responder reseñas de tus servicios.');
                query('UPDATE resenas SET respuesta=?, respondida_en=? WHERE id_resena=?', [$reply === '' ? null : $reply, $reply === '' ? null : date('Y-m-d H:i:s'), $id]);
                audit('RESENA', "Respuesta a reseña #$id " . ($reply === '' ? 'eliminada' : 'guardada'));
                if ($reply !== '') {
                    $client = query('SELECT so.id_usuario_cliente, se.titulo FROM resenas r JOIN solicitudes so ON so.id_solicitud=r.id_solicitud JOIN disponibilidad d ON d.id_disponibilidad=so.id_disponibilidad JOIN servicios se ON se.id_servicio=d.id_servicio WHERE r.id_resena=?', [$id])->fetch();
                    notify('CLIENTE', (int)$client['id_usuario_cliente'], 'RESENA', 'Respondieron tu reseña: ' . $client['titulo'], mb_strimwidth($reply, 0, 120, '…'), 'detalle', (int)$r['id_servicio'], 'respuesta:' . $id . ':' . time());
                }
                return (int)$r['id_servicio'];
            });
            flash($reply === '' ? 'Respuesta eliminada.' : 'Respuesta publicada.');
            redirect(($_POST['volver'] ?? '') === 'detalle' ? 'detalle' : 'solicitudes', ($_POST['volver'] ?? '') === 'detalle' ? ['id'=>$service] : []);
        case 'abrir_notificacion':
            $u = require_role(); $id = post_id('id');
            $n = query('SELECT * FROM notificaciones WHERE id_notificacion=? AND ' . account_pk($u['rol']) . '=?', [$id, (int)$u['id']])->fetch();
            if (!$n) throw new DomainException('Notificación no encontrada.');
            query('UPDATE notificaciones SET leida=1 WHERE id_notificacion=?', [$id]);
            global $pages;
            redirect(isset($pages[$n['pagina']]) ? $n['pagina'] : 'panel', $n['id_referencia'] ? ['id'=>(int)$n['id_referencia']] : []);
        case 'leer_notificaciones':
            $u = require_role();
            query('UPDATE notificaciones SET leida=1 WHERE ' . account_pk($u['rol']) . '=? AND leida=0', [(int)$u['id']]);
            global $pages;
            $back = text('volver', 30, false); $backId = (int)text('volver_id', 10, false);
            redirect(isset($pages[$back]) ? $back : 'notificaciones', isset($pages[$back]) && $backId > 0 ? ['id'=>$backId] : []);
        case 'preferencias_notificacion':
            // El profesional edita las suyas; ADMIN puede editar las de cualquier profesional.
            $u = require_role(['PROFESIONAL','ADMIN']);
            $target = $u['rol'] === 'ADMIN' ? post_id('id_usuario_profesional') : (int)$u['id'];
            $prefs = validate_notification_prefs($_POST);
            transaction(function () use ($target, $prefs) {
                if (!account_find('PROFESIONAL', $target, true)) throw new DomainException('Profesional no encontrado.');
                query('UPDATE usuario_profesional SET preferencias_notificacion=? WHERE id_usuario_profesional=?', [json_encode($prefs, JSON_THROW_ON_ERROR), $target]);
                audit('NOTIFICACIONES', "Preferencias de avisos del profesional #$target actualizadas");
            });
            flash('Preferencias de notificación guardadas.');
            if ($u['rol'] === 'ADMIN') redirect('usuarios', ['id'=>$target, 'tipo'=>'PROFESIONAL']);
            redirect('notificaciones');
        case 'categoria':
            require_role(['ADMIN']); $id = (int)($_POST['id'] ?? 0);
            $nombre = text('nombre', 80); $descripcion = text('descripcion', 255, false); $estado = text('estado', 10);
            if (!in_array($estado, ['ACTIVO','INACTIVO'], true)) throw new DomainException('Estado inválido.');
            transaction(function () use ($id, $nombre, $descripcion, $estado) {
                if ($id) query('UPDATE categorias SET nombre=?, descripcion=?, estado=? WHERE id_categoria=?', [$nombre, $descripcion, $estado, $id]);
                else query('INSERT INTO categorias (nombre, descripcion, estado) VALUES (?, ?, ?)', [$nombre, $descripcion, $estado]);
                audit('CATEGORIA', $id ? "Categoría #$id actualizada" : 'Categoría creada');
            });
            flash('Categoría guardada.'); redirect('categorias');
        case 'estado_categoria':
            // Baja lógica (D del CRUD): conserva servicios e historial; reactivar la devuelve al catálogo.
            require_role(['ADMIN']); $id = post_id('id'); $estado = text('estado', 10);
            if (!in_array($estado, ['ACTIVO','INACTIVO'], true)) throw new DomainException('Estado inválido.');
            transaction(function () use ($id, $estado) {
                if (!query('SELECT id_categoria FROM categorias WHERE id_categoria=? FOR UPDATE', [$id])->fetch()) throw new DomainException('Categoría no encontrada.');
                query('UPDATE categorias SET estado=? WHERE id_categoria=?', [$estado, $id]);
                audit('CATEGORIA', "Categoría #$id " . ($estado === 'ACTIVO' ? 'reactivada' : 'desactivada'));
            });
            flash($estado === 'ACTIVO' ? 'Categoría reactivada.' : 'Categoría desactivada; sus servicios salen del catálogo y se conserva el historial.'); redirect('categorias');
        case 'usuario':
            $u = require_role(['ADMIN']); $id = (int)($_POST['id'] ?? 0);
            $nombre = text('nombre', 80); $apellido = text('apellido', 80); $email = mb_strtolower(text('correo', 190));
            $role = text('rol', 20); $estado = text('estado', 10); $password = text('password', 72, false);
            $approval = text('aprobacion', 10, false);
            if ($approval !== '' && !in_array($approval, ['PENDIENTE','APROBADA','RECHAZADA'], true)) throw new DomainException('Aprobación inválida.');
            if (!filter_var($email, FILTER_VALIDATE_EMAIL) || !in_array($role, ['ADMIN','PROFESIONAL','CLIENTE'], true) || !in_array($estado, ['ACTIVO','INACTIVO'], true)) throw new DomainException('Revisa correo, rol y estado.');
            if (!$id || $password !== '') password_policy($password);
            account_lock(fn() => transaction(function () use ($u, $id, $nombre, $apellido, $email, $role, $estado, $password, $approval) {
                $values = ['nombre'=>$nombre,'apellido'=>$apellido,'correo'=>$email,'estado'=>$estado];
                if ($id) {
                    $old = target_account(true);
                    if ($old['rol'] === 'ADMIN' && (int)$old['id'] === (int)$u['id'] && ($role !== 'ADMIN' || $estado !== 'ACTIVO')) throw new DomainException('No puedes desactivar tu propia cuenta ni quitarte el rol administrador.');
                    $taken = account_by_email($email);
                    if ($taken && ($taken['rol'] !== $old['rol'] || (int)$taken['id'] !== (int)$old['id'])) throw new DomainException('Ese correo ya pertenece a otra cuenta.');
                    $values['aprobacion'] = $role === 'PROFESIONAL' ? ($approval ?: $old['aprobacion']) : 'APROBADA';
                    if ($password !== '') $values['password_hash'] = password_hash($password,PASSWORD_DEFAULT);
                    if ($old['rol'] !== $role) {
                        $hasServices = $old['rol'] === 'PROFESIONAL' && query('SELECT id_servicio FROM servicios WHERE id_usuario_profesional=? LIMIT 1', [$id])->fetch();
                        $hasRequests = $old['rol'] === 'CLIENTE' && query('SELECT id_solicitud FROM solicitudes WHERE id_usuario_cliente=? LIMIT 1', [$id])->fetch();
                        if ($hasServices || $hasRequests) throw new DomainException('Este usuario tiene servicios o solicitudes. Puedes desactivarlo, pero no cambiar su tipo.');
                        $new = account_insert($role, array_replace(array_intersect_key($old,array_flip(ACCOUNT_FIELDS)), $values), null, $old);
                        $from = account_pk($old['rol']); $to = account_pk($role); $table = account_table($old['rol']);
                        query("UPDATE bitacora SET $from=NULL, $to=? WHERE $from=?", [$new['id'],$id]);
                        query("UPDATE notificaciones SET $from=NULL, $to=? WHERE $from=?", [$new['id'],$id]);
                        query("DELETE FROM $table WHERE $from=?", [$id]);
                    } else account_update($old,$values);
                } else account_insert($role, $values + ['password_hash'=>password_hash($password,PASSWORD_DEFAULT),'aprobacion'=>$role === 'PROFESIONAL' ? ($approval ?: 'APROBADA') : 'APROBADA']);
                audit('USUARIO', $id ? "Cuenta $role #$id actualizada" : "Cuenta $role creada");
            }));
            flash('Usuario guardado.'); redirect('usuarios');
        case 'aprobacion_profesional':
            require_role(['ADMIN']); $id = post_id('id'); $approval = text('aprobacion', 10);
            if (!in_array($approval, ['APROBADA','RECHAZADA','PENDIENTE'], true)) throw new DomainException('Aprobación inválida.');
            transaction(function () use ($id, $approval) {
                $target = account_find('PROFESIONAL',$id,true);
                if (!$target || $target['rol'] !== 'PROFESIONAL') throw new DomainException('Selecciona una cuenta profesional.');
                account_update($target,['aprobacion'=>$approval]);
                audit('APROBACION_PROFESIONAL', "Usuario #$id: $approval");
            });
            flash('Aprobación del profesional actualizada. El estado activo y el bloqueo de acceso se gestionan por separado.'); redirect('usuarios');
        case 'acceso_usuario':
            $u = require_role(['ADMIN']); $id = post_id('id'); $operation = text('operacion', 15);
            if (!in_array($operation, ['bloquear','desbloquear'], true)) throw new DomainException('Operación de acceso inválida.');
            transaction(function () use ($u, $id, $operation) {
                $target = target_account(true);
                if ($operation === 'bloquear' && $target['rol'] === 'ADMIN' && $id === (int)$u['id']) throw new DomainException('No puedes bloquear tu propia cuenta desde administración.');
                $until = $operation === 'bloquear' ? date('Y-m-d H:i:s',time()+LOGIN_LOCK_MINUTES*60) : null;
                account_update($target,['intentos_fallidos'=>0,'bloqueado_hasta'=>$until]);
                audit('ACCESO_USUARIO', "Cuenta {$target['rol']} #$id: $operation");
            });
            flash($operation === 'bloquear' ? 'Usuario bloqueado durante 15 minutos.' : 'Usuario desbloqueado; contador de intentos reiniciado.'); redirect('usuarios');
        case 'estado_usuario':
            // Baja lógica de cuentas: la sesión del usuario se invalida en su siguiente petición (user()).
            $u = require_role(['ADMIN']); $id = post_id('id'); $estado = text('estado', 10);
            if (!in_array($estado, ['ACTIVO','INACTIVO'], true)) throw new DomainException('Estado inválido.');
            transaction(function () use ($u, $id, $estado) {
                $target = target_account(true);
                if ($estado === 'INACTIVO' && $target['rol'] === 'ADMIN' && $id === (int)$u['id']) throw new DomainException('No puedes desactivar tu propia cuenta.');
                account_update($target, ['estado'=>$estado]);
                audit('USUARIO', "Cuenta {$target['rol']} #$id " . ($estado === 'ACTIVO' ? 'reactivada' : 'desactivada'));
            });
            flash($estado === 'ACTIVO' ? 'Usuario reactivado.' : 'Usuario desactivado; se conserva su historial.'); redirect('usuarios');
        default: throw new DomainException('Acción desconocida.');
    }
}
