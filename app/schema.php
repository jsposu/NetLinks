<?php
declare(strict_types=1);

const SCHEMA_TABLES = ['usuario_admin','usuario_profesional','usuario_cliente','categorias','servicios','disponibilidad','solicitudes','resenas','bitacora','notificaciones'];
const LEGACY_TABLES = ['roles','usuarios','categorias','servicios','disponibilidad','solicitudes','resenas','bitacora'];

function schema_exists(PDO $pdo, string $table): bool
{
    $s = $pdo->prepare("SELECT 1 FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name=? AND table_type='BASE TABLE'");
    $s->execute([$table]); return (bool)$s->fetchColumn();
}
function schema_sql(string $prefix = '', bool $view = true): string
{
    $sql = file_get_contents(ROOT . '/database/schema.sql');
    if (!$view) $sql = explode('-- Solo lectura:', $sql, 2)[0];
    if ($prefix !== '') foreach ([...SCHEMA_TABLES,'vista_usuarios'] as $table) $sql = str_replace("`$table`","`$prefix$table`",$sql);
    return $sql;
}
function legacy_data(PDO $pdo): array
{
    $all = array_fill_keys(SCHEMA_TABLES, []);
    $roles = [];
    foreach ($pdo->query('SELECT * FROM roles')->fetchAll() as $role) $roles[$role['id']] = $role['nombre'];
    $owners = [];
    foreach ($pdo->query('SELECT * FROM usuarios')->fetchAll() as $old) {
        $role = $roles[$old['rol_id']] ?? '';
        if (!isset(ACCOUNT_TABLES[$role])) throw new RuntimeException('Hay una cuenta con rol desconocido. Corrige la base antigua antes de migrar.');
        $owners[$old['id']] = $role;
        $defaults = ['password_temporal'=>0,'tema_preferencias'=>null,'mostrar_demos'=>1,'foto_perfil'=>null,'aprobacion'=>'APROBADA','intentos_fallidos'=>0,'bloqueado_hasta'=>null];
        $data = array_intersect_key($old + $defaults,array_flip(ACCOUNT_FIELDS));
        $all[account_table($role)][] = [account_pk($role)=>(int)$old['id']] + $data;
    }
    $emails = [];
    foreach (ACCOUNT_TABLES as $table) foreach ($all[$table] as $row) {
        $email = mb_strtolower($row['correo']);
        if (isset($emails[$email])) throw new RuntimeException('Hay correos duplicados. No se modificaron las cuentas originales.');
        $emails[$email] = true;
    }
    $maps = [
        'categorias'=>['id'=>'id_categoria'],
        'servicios'=>['id'=>'id_servicio','profesional_id'=>'id_usuario_profesional','categoria_id'=>'id_categoria'],
        'disponibilidad'=>['id'=>'id_disponibilidad','servicio_id'=>'id_servicio'],
        'solicitudes'=>['id'=>'id_solicitud','cliente_id'=>'id_usuario_cliente','disponibilidad_id'=>'id_disponibilidad'],
        'resenas'=>['id'=>'id_resena','solicitud_id'=>'id_solicitud'],
    ];
    foreach ($maps as $table=>$map) foreach ($pdo->query("SELECT * FROM `$table`")->fetchAll() as $old) {
        if ($table === 'servicios' && ($owners[$old['profesional_id']] ?? '') !== 'PROFESIONAL') {
            throw new RuntimeException('El servicio #' . $old['id'] . ' no pertenece a un profesional. Reasígnalo a un profesional en la base antigua antes de migrar; no se borró ningún dato.');
        }
        if ($table === 'solicitudes' && ($owners[$old['cliente_id']] ?? '') !== 'CLIENTE') throw new RuntimeException('Hay una solicitud cuyo dueño no es cliente. Revisa la base antigua antes de migrar.');
        $data = [];
        foreach ($old as $key=>$value) $data[$map[$key] ?? $key] = $value;
        if ($table === 'servicios') $data += ['icono'=>'briefcase'];
        $all[$table][] = $data;
    }
    // Tickets: numeración por horario en orden de creación.
    usort($all['solicitudes'], fn($a, $b) => [$a['id_disponibilidad'], $a['creada_en'], $a['id_solicitud']] <=> [$b['id_disponibilidad'], $b['creada_en'], $b['id_solicitud']]);
    $next = [];
    foreach ($all['solicitudes'] as &$request) $request['numero_ticket'] = $next[$request['id_disponibilidad']] = ($next[$request['id_disponibilidad']] ?? 0) + 1;
    unset($request);
    foreach ($pdo->query('SELECT * FROM bitacora')->fetchAll() as $old) {
        $data = ['id_bitacora'=>$old['id'],'id_usuario_admin'=>null,'id_usuario_profesional'=>null,'id_usuario_cliente'=>null,'accion'=>$old['accion'],'detalle'=>$old['detalle'],'fecha'=>$old['fecha']];
        if ($old['usuario_id'] !== null) {
            if (!isset($owners[$old['usuario_id']])) throw new RuntimeException('Hay una acción sin usuario válido. Revisa la base antigua.');
            $data[account_pk($owners[$old['usuario_id']])] = $old['usuario_id'];
        }
        $all['bitacora'][] = $data;
    }
    return $all;
}
function check_staging(PDO $pdo, array $expected): bool
{
    $hasData = false;
    foreach ($expected as $table=>$rows) if ((int)$pdo->query("SELECT COUNT(*) FROM `migracion_v2_$table`")->fetchColumn() > 0) $hasData = true;
    if (!$hasData) return false;
    foreach ($expected as $table=>$rows) {
        $pk = str_starts_with($table,'usuario_') ? 'id_'.$table : ['categorias'=>'id_categoria','servicios'=>'id_servicio','disponibilidad'=>'id_disponibilidad','solicitudes'=>'id_solicitud','resenas'=>'id_resena','bitacora'=>'id_bitacora','notificaciones'=>'id_notificacion'][$table];
        $actual = [];
        foreach ($pdo->query("SELECT * FROM `migracion_v2_$table`")->fetchAll() as $row) $actual[$row[$pk]] = $row;
        if (count($actual) !== count($rows)) throw new RuntimeException('Hay una migración temporal incompleta o distinta. Conserva el respaldo y revisa migracion_v2_*; los originales siguen intactos.');
        foreach ($rows as $row) foreach ($row as $key=>$value) {
            $found = $actual[$row[$pk]][$key] ?? null;
            if (($value === null) !== ($found === null) || (string)$value !== (string)$found) throw new RuntimeException('Los datos temporales no coinciden con el original. No se publicará una copia desactualizada.');
        }
    }
    return true;
}
function legacy_freeze(PDO $pdo, bool $enable): void
{
    foreach (LEGACY_TABLES as $table) foreach (['INSERT','UPDATE','DELETE'] as $event) {
        $name = 'nl_v2_freeze_'.$table.'_'.strtolower($event);
        $check = $pdo->prepare('SELECT event_object_table, action_statement FROM information_schema.triggers WHERE trigger_schema=DATABASE() AND trigger_name=?');
        $check->execute([$name]); $existing = $check->fetch();
        if ($existing && ($existing['event_object_table'] !== $table || !str_contains($existing['action_statement'],'NetLinks v1: migracion en curso'))) {
            // Tras el corte los triggers quedan sobre respaldo_v1_* para proteger el archivo.
            if (!$enable && $existing['event_object_table'] === 'respaldo_v1_'.$table) continue;
            throw new RuntimeException('Hay un trigger de migración con un destino inesperado. No se reemplazará.');
        }
        if ($enable && !$existing) $pdo->exec("CREATE TRIGGER `$name` BEFORE $event ON `$table` FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='NetLinks v1: migracion en curso; use el instalador actualizado'");
        if (!$enable && $existing) $pdo->exec("DROP TRIGGER `$name`");
    }
}
function migrate_legacy_schema(PDO $pdo): void
{
    foreach (LEGACY_TABLES as $table) {
        if (!schema_exists($pdo,$table)) throw new RuntimeException("Falta la tabla antigua $table. No se puede migrar de forma segura.");
        if (schema_exists($pdo,'respaldo_v1_'.$table)) throw new RuntimeException('Ya existe un respaldo_v1 con ese nombre. No se sobrescribirá.');
    }
    foreach (['usuario_admin','usuario_profesional','usuario_cliente'] as $table) if (schema_exists($pdo,$table)) throw new RuntimeException('Hay tablas de cuentas nuevas junto al modelo antiguo. Revisa el estado de la migración; no se sobrescriben.');
    // Validar antes de crear tablas de trabajo.
    legacy_data($pdo);
    $pdo->exec(schema_sql('migracion_v2_',false));
    $locked = false;
    try {
        // Bloquea también escritores de la aplicación antigua en el corte entre UNLOCK y RENAME.
        legacy_freeze($pdo,true);
        $locks = [...LEGACY_TABLES,...array_map(fn($t) => 'migracion_v2_'.$t,SCHEMA_TABLES)];
        $pdo->exec('SET autocommit=0');
        $pdo->exec('LOCK TABLES ' . implode(', ',array_map(fn($t) => "`$t` WRITE",$locks)));
        $locked = true;
        $data = legacy_data($pdo);
        if (!check_staging($pdo,$data)) {
            foreach ($data as $table=>$rows) foreach ($rows as $row) {
                $names = implode(',',array_map(fn($key) => "`$key`",array_keys($row)));
                $params = implode(',',array_fill(0,count($row),'?'));
                $s = $pdo->prepare("INSERT INTO `migracion_v2_$table` ($names) VALUES ($params)");
                $s->execute(array_values($row));
            }
        }
        $pdo->exec('COMMIT');
        check_staging($pdo,$data);
        $renames = [];
        foreach (LEGACY_TABLES as $table) $renames[] = "`$table` TO `respaldo_v1_$table`";
        foreach (SCHEMA_TABLES as $table) $renames[] = "`migracion_v2_$table` TO `$table`";
        $pdo->exec('UNLOCK TABLES'); $locked = false;
        $pdo->exec('SET autocommit=1');
        // Corte único: nunca se publica la mitad de las relaciones.
        $pdo->exec('RENAME TABLE ' . implode(', ',$renames));
    } catch (Throwable $ex) {
        $pdo->exec('ROLLBACK');
        if ($locked) { $pdo->exec('UNLOCK TABLES'); $locked = false; }
        legacy_freeze($pdo,false);
        throw $ex;
    } finally {
        if ($locked) $pdo->exec('UNLOCK TABLES');
        $pdo->exec('SET autocommit=1');
    }
    $pdo->exec(schema_sql());
}

function schema_column(PDO $pdo, string $table, string $column): ?string
{
    $s = $pdo->prepare('SELECT column_type FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name=? AND column_name=?');
    $s->execute([$table, $column]); $type = $s->fetchColumn();
    return $type === false ? null : (string)$type;
}
function schema_index(PDO $pdo, string $table, string $index): bool
{
    $s = $pdo->prepare('SELECT 1 FROM information_schema.statistics WHERE table_schema=DATABASE() AND table_name=? AND index_name=?');
    $s->execute([$table, $index]); return (bool)$s->fetchColumn();
}
// Actualizaciones aditivas e idempotentes de una base v2 existente: no borran datos.
function upgrade_schema(PDO $pdo): void
{
    if (!schema_column($pdo, 'servicios', 'banner')) $pdo->exec('ALTER TABLE servicios ADD COLUMN banner VARCHAR(52) NULL');
    if (!str_contains((string)schema_column($pdo, 'solicitudes', 'estado'), 'NO_ASISTIO')) {
        $pdo->exec("ALTER TABLE solicitudes MODIFY estado ENUM('PENDIENTE','ACEPTADA','COMPLETADA','CANCELADA','NO_ASISTIO') NOT NULL DEFAULT 'PENDIENTE'");
    }
    if (!schema_column($pdo, 'solicitudes', 'numero_ticket')) $pdo->exec('ALTER TABLE solicitudes ADD COLUMN numero_ticket SMALLINT UNSIGNED NOT NULL DEFAULT 0 AFTER id_disponibilidad');
    if (!schema_index($pdo, 'solicitudes', 'ticket_unico')) {
        $pdo->beginTransaction();
        try {
            $next = [];
            $update = $pdo->prepare('UPDATE solicitudes SET numero_ticket=? WHERE id_solicitud=?');
            foreach ($pdo->query('SELECT id_solicitud, id_disponibilidad FROM solicitudes ORDER BY id_disponibilidad, creada_en, id_solicitud FOR UPDATE')->fetchAll() as $row) {
                $next[$row['id_disponibilidad']] = ($next[$row['id_disponibilidad']] ?? 0) + 1;
                $update->execute([$next[$row['id_disponibilidad']], $row['id_solicitud']]);
            }
            $pdo->commit();
        } catch (Throwable $ex) { $pdo->rollBack(); throw $ex; }
        $pdo->exec('ALTER TABLE solicitudes ADD UNIQUE KEY ticket_unico (id_disponibilidad, numero_ticket)');
    }
    if (!schema_column($pdo, 'usuario_profesional', 'preferencias_notificacion')) $pdo->exec('ALTER TABLE usuario_profesional ADD COLUMN preferencias_notificacion VARCHAR(500) NULL AFTER estado');
    if (!schema_column($pdo, 'resenas', 'visible')) $pdo->exec('ALTER TABLE resenas ADD COLUMN visible TINYINT(1) NOT NULL DEFAULT 1 AFTER comentario');
    if (!schema_column($pdo, 'resenas', 'respuesta')) $pdo->exec('ALTER TABLE resenas ADD COLUMN respuesta VARCHAR(1000) NULL AFTER visible');
    if (!schema_column($pdo, 'resenas', 'respondida_en')) $pdo->exec('ALTER TABLE resenas ADD COLUMN respondida_en DATETIME NULL AFTER respuesta');
}
