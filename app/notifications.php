<?php
declare(strict_types=1);

// Avisos dentro de la plataforma. Cada aviso pertenece a una sola cuenta (tipo + ID).
const NOTIFICATION_MINUTES = [15=>'15 minutos', 30=>'30 minutos', 60=>'1 hora', 120=>'2 horas', 240=>'4 horas', 1440=>'1 día'];
const NOTIFICATION_DEFAULTS = ['recordatorio'=>true, 'minutos'=>60, 'incluir_pendientes'=>false, 'nueva_solicitud'=>true, 'cancelacion'=>true];

function notify(string $role, int $id, string $type, string $title, string $message = '', string $page = 'panel', ?int $ref = null, ?string $key = null): void
{
    $ids = ['ADMIN'=>null,'PROFESIONAL'=>null,'CLIENTE'=>null];
    account_table($role); $ids[$role] = $id;
    // INSERT IGNORE + clave única: un recordatorio nunca se repite aunque varias peticiones lo generen a la vez.
    query('INSERT IGNORE INTO notificaciones (id_usuario_admin,id_usuario_profesional,id_usuario_cliente,tipo,titulo,mensaje,pagina,id_referencia,clave) VALUES (?,?,?,?,?,?,?,?,?)',
        [...array_values($ids), $type, mb_substr($title, 0, 120), mb_substr($message, 0, 255), $page, $ref, $key]);
}

function notification_prefs(array $professional): array
{
    $saved = json_decode((string)($professional['preferencias_notificacion'] ?? ''), true);
    $prefs = NOTIFICATION_DEFAULTS;
    if (is_array($saved)) foreach ($prefs as $key=>$default) {
        if (!array_key_exists($key, $saved)) continue;
        $prefs[$key] = $key === 'minutos' ? (isset(NOTIFICATION_MINUTES[(int)$saved[$key]]) ? (int)$saved[$key] : $default) : (bool)$saved[$key];
    }
    return $prefs;
}

function validate_notification_prefs(array $input): array
{
    $minutes = (int)($input['minutos'] ?? 0);
    if (!isset(NOTIFICATION_MINUTES[$minutes])) throw new DomainException('Elige una anticipación válida para el recordatorio.');
    return [
        'recordatorio'=>($input['recordatorio'] ?? '') === '1', 'minutos'=>$minutes,
        'incluir_pendientes'=>($input['incluir_pendientes'] ?? '') === '1',
        'nueva_solicitud'=>($input['nueva_solicitud'] ?? '') === '1', 'cancelacion'=>($input['cancelacion'] ?? '') === '1',
    ];
}

function professional_prefs(int $id): array
{
    return notification_prefs(query('SELECT preferencias_notificacion FROM usuario_profesional WHERE id_usuario_profesional=?', [$id])->fetch() ?: []);
}

// Sin tareas programadas en XAMPP: los recordatorios se generan al navegar y en la consulta periódica de la campana.
function generate_reminders(array $u): void
{
    if ($u['rol'] !== 'PROFESIONAL') return;
    $prefs = notification_prefs($u);
    if (!$prefs['recordatorio']) return;
    $states = $prefs['incluir_pendientes'] ? "'ACEPTADA','PENDIENTE'" : "'ACEPTADA'";
    $rows = query("SELECT so.id_solicitud, so.numero_ticket, so.estado, d.id_disponibilidad, d.hora_inicio, TIMESTAMPDIFF(MINUTE, NOW(), TIMESTAMP(d.fecha,d.hora_inicio)) AS faltan, s.titulo, c.nombre, c.apellido
        FROM solicitudes so JOIN disponibilidad d ON d.id_disponibilidad=so.id_disponibilidad JOIN servicios s ON s.id_servicio=d.id_servicio JOIN usuario_cliente c ON c.id_usuario_cliente=so.id_usuario_cliente
        WHERE s.id_usuario_profesional=? AND so.estado IN ($states) AND TIMESTAMP(d.fecha,d.hora_inicio) > NOW() AND TIMESTAMP(d.fecha,d.hora_inicio) <= NOW() + INTERVAL ? MINUTE", [(int)$u['id'], $prefs['minutos']])->fetchAll();
    foreach ($rows as $r) {
        $left = max(1, (int)$r['faltan']);
        $when = $left >= 60 ? 'en ' . intdiv($left, 60) . ' h' . ($left % 60 ? ' ' . ($left % 60) . ' min' : '') : "en $left min";
        notify('PROFESIONAL', (int)$u['id'], 'RECORDATORIO', 'Cita próxima: ' . $r['titulo'],
            'Ticket #' . $r['numero_ticket'] . ' · ' . $r['nombre'] . ' ' . $r['apellido'] . ' · ' . substr($r['hora_inicio'], 0, 5) . " ($when)" . ($r['estado'] === 'PENDIENTE' ? ' · aún pendiente' : ''),
            'tickets', (int)$r['id_disponibilidad'], 'recordatorio:' . $r['id_solicitud'] . ':' . $prefs['minutos']);
    }
}

function notification_owner_column(array $u): string { return account_pk($u['rol']); }

function unread_count(array $u): int
{
    return (int)query('SELECT COUNT(*) FROM notificaciones WHERE ' . notification_owner_column($u) . '=? AND leida=0', [(int)$u['id']])->fetchColumn();
}

function latest_notifications(array $u, int $limit = 8, bool $onlyUnread = false, int $offset = 0): array
{
    return query('SELECT *, id_notificacion AS id FROM notificaciones WHERE ' . notification_owner_column($u) . '=?' . ($onlyUnread ? ' AND leida=0' : '') . ' ORDER BY id_notificacion DESC LIMIT ? OFFSET ?', [(int)$u['id'], $limit, $offset])->fetchAll();
}

function time_ago(string $datetime): string
{
    $seconds = max(0, time() - strtotime($datetime));
    if ($seconds < 60) return 'Ahora';
    if ($seconds < 3600) return 'Hace ' . intdiv($seconds, 60) . ' min';
    if ($seconds < 86400) return 'Hace ' . intdiv($seconds, 3600) . ' h';
    if ($seconds < 172800) return 'Ayer';
    return date('d/m/Y', strtotime($datetime));
}

function notification_icon(string $type): string
{
    return ['RECORDATORIO'=>'clock','SOLICITUD'=>'inbox','CITA'=>'inbox','RESENA'=>'star','CUENTA'=>'users'][$type] ?? 'bell';
}

// Lista usada en la campana y en la página; cada aviso abre su destino y se marca como leído (POST con CSRF).
function notification_items(array $items): string
{
    if (!$items) return '<p class="notif-empty muted">Sin notificaciones.</p>';
    $html = '<ul class="notif-list">';
    foreach ($items as $n) {
        $html .= '<li class="notif-item' . ($n['leida'] ? '' : ' unread') . '"><form method="post" action="index.php?page=notificaciones">' . csrf()
            . '<input type="hidden" name="action" value="abrir_notificacion"><input type="hidden" name="id" value="' . (int)$n['id'] . '">'
            . '<button class="notif-link"><span class="notif-icon">' . ui_icon(notification_icon($n['tipo'])) . '</span><span class="notif-text"><strong>' . e($n['titulo']) . '</strong>'
            . ($n['mensaje'] !== '' ? '<span>' . e($n['mensaje']) . '</span>' : '') . '<small>' . e(time_ago($n['creada_en'])) . '</small></span></button></form></li>';
    }
    return $html . '</ul>';
}

// Avisos para el cliente cuando el profesional (o ADMIN) cambia su cita.
function notify_request_change(int $requestId, string $state, array $actor): void
{
    $r = query('SELECT so.id_usuario_cliente, so.numero_ticket, d.fecha, d.hora_inicio, s.titulo, s.id_usuario_profesional, c.nombre, c.apellido FROM solicitudes so JOIN disponibilidad d ON d.id_disponibilidad=so.id_disponibilidad JOIN servicios s ON s.id_servicio=d.id_servicio JOIN usuario_cliente c ON c.id_usuario_cliente=so.id_usuario_cliente WHERE so.id_solicitud=?', [$requestId])->fetch();
    if (!$r) return;
    $when = date('d/m/Y', strtotime($r['fecha'])) . ' ' . substr($r['hora_inicio'], 0, 5);
    if ($actor['rol'] === 'CLIENTE') {
        if ($state === 'CANCELADA' && professional_prefs((int)$r['id_usuario_profesional'])['cancelacion']) {
            notify('PROFESIONAL', (int)$r['id_usuario_profesional'], 'SOLICITUD', 'Cita cancelada por el cliente', $r['titulo'] . ' · Ticket #' . $r['numero_ticket'] . ' · ' . $r['nombre'] . ' ' . $r['apellido'] . ' · ' . $when, 'solicitudes');
        }
        return;
    }
    $texts = [
        'ACEPTADA'=>['Tu cita fue aceptada', 'Te esperamos el ' . $when . '.'],
        'COMPLETADA'=>['Atención completada', 'Cuéntanos cómo te fue: ya puedes dejar tu reseña.'],
        'CANCELADA'=>['Tu cita fue cancelada', 'El profesional canceló la cita del ' . $when . '.'],
        'NO_ASISTIO'=>['Cita marcada como no asistida', 'Cita del ' . $when . '. Si es un error, contacta al profesional.'],
    ];
    if (!isset($texts[$state])) return;
    notify('CLIENTE', (int)$r['id_usuario_cliente'], 'CITA', $texts[$state][0] . ': ' . $r['titulo'], 'Ticket #' . $r['numero_ticket'] . ' · ' . $texts[$state][1], 'solicitudes');
}
