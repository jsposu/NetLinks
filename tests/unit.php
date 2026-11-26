<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
function ensure(bool $condition, string $message): void { if (!$condition) throw new RuntimeException($message); }
ensure(e('<script>"&') === '&lt;script&gt;&quot;&amp;', 'Escape HTML');
foreach (['Abcdefghijkl1!', 'Ábcdefghijkl1!', 'Prueba#NetLinks2026!', 'A1!' . str_repeat('a',69)] as $value) password_policy($value);
foreach (require ROOT . '/app/demo-accounts.php' as $account) password_policy($account[4]);
foreach (require ROOT . '/app/professional-templates.php' as $template) {
    ensure(!isset($template['password']) && !isset($template['correo']), 'Las demos no contienen cuentas ni claves');
    ensure(isset(service_icons()[$template['icono']]), 'Icono de plantilla válido');
}
ensure(count(theme_presets()) === 6, 'Seis temas disponibles');
ensure(count(array_filter(theme_presets(),fn($theme) => $theme['modo'] === 'claro')) === 3, 'Tres temas claros');
ensure(count(array_filter(theme_presets(),fn($theme) => $theme['modo'] === 'oscuro')) === 3, 'Tres temas oscuros');
ensure(array_keys(theme_presets()) === ['midnight-blue','graphite-teal','deep-violet','cloud-blue','warm-stone','soft-lavender'], 'Orden exacto de las seis paletas');
ensure(validate_appearance(['preset'=>'midnight-blue'])['colores']['fondo'] === '#0B1220', 'Midnight Blue validado');
ensure(validate_appearance(['preset'=>'noche'])['preset'] === 'midnight-blue', 'Compatibilidad con el tema oscuro anterior');
ensure(validate_appearance(['preset'=>'vino-oscuro'])['preset'] === 'deep-violet', 'Migración de tema anterior');
ensure(count(service_icons()) >= 40, 'Selector de más de cuarenta iconos');
ensure(avatar_path('../config.php') === null && avatar_path('file.svg') === null, 'Ruta de avatar limitada a nombres internos seguros');
$rejected = false;
try { store_avatar(['error'=>UPLOAD_ERR_NO_FILE]); } catch (DomainException) { $rejected = true; }
ensure($rejected, 'No se permite subir un avatar vacío');
$custom = ['preset'=>'personalizado','colores'=>['acento'=>'#8e2243','fondo'=>'#FAF4F2','superficie'=>'#FFFFFF','texto'=>'#4A0E22','destacado'=>'#D9B26F']];
ensure(validate_appearance($custom)['colores']['acento'] === '#8E2243', 'Normalizar colores');
foreach ([
    ['preset'=>'inexistente'],
    ['preset'=>['noche']],
    ['preset'=>'personalizado','colores'=>[]],
    ['preset'=>'personalizado','colores'=>array_replace($custom['colores'], ['texto'=>'url(javascript:alert(1))'])],
    ['preset'=>'personalizado','colores'=>array_replace($custom['colores'], ['borde'=>'url(javascript:alert(1))'])],
] as $invalid) {
    $rejected = false;
    try { validate_appearance($invalid); } catch (DomainException) { $rejected = true; }
    ensure($rejected, 'Tema o color inseguro rechazado');
}
ensure(appearance_for(['tema_preferencias'=>'invalid'])['preset'] === 'midnight-blue', 'Preferencias dañadas usan el predeterminado');
ensure(appearance_for(null)['preset'] === 'midnight-blue', 'Tema inicial Midnight Blue');
ensure(appearance_for(['tema_preferencias'=>'{"preset":"vino"}'])['preset'] === 'warm-stone', 'Una elección clara anterior sigue siendo clara');
ensure(isset(validate_appearance($custom)['colores']['borde']), 'Compatibilidad con colores personalizados sin borde');
ensure(theme_mode(validate_appearance(['preset'=>'cloud-blue'])) === 'light', 'Modo claro');
ensure(theme_mode(validate_appearance(['preset'=>'deep-violet'])) === 'dark', 'Modo oscuro');
ensure(str_contains(icon('computer'), '<svg') && !str_contains(icon('<script>'), '<script>'), 'Iconos SVG seguros');
ensure(LOGIN_MAX_ATTEMPTS === 3 && LOGIN_LOCK_MINUTES === 15, 'Política de bloqueo 3 intentos / 15 minutos');
ensure(account_table('ADMIN') === 'usuario_admin' && account_pk('ADMIN') === 'id_usuario_admin', 'Tabla/llave de administrador');
ensure(account_pk('PROFESIONAL') === 'id_usuario_profesional' && account_pk('CLIENTE') === 'id_usuario_cliente', 'Llaves independientes de profesional y cliente');
$rejected = false;
try { account_table('usuario_admin; DROP TABLE'); } catch (DomainException) { $rejected = true; }
ensure($rejected, 'Tipo de cuenta no puede inyectar un nombre SQL');
ensure(!login_locked(['bloqueado_hasta'=>null]), 'Cuenta sin bloqueo');
ensure(!login_locked(['bloqueado_hasta'=>date('Y-m-d H:i:s',time()-60)]), 'Bloqueo vencido');
ensure(login_locked(['bloqueado_hasta'=>date('Y-m-d H:i:s',time()+60)]), 'Bloqueo vigente');
foreach (['Abcdefghijk1!', 'abcdefghijkl1!', 'ABCDEFGHIJKL1!', 'Abcdefghijklm!', 'Abcdefghijklm1', 'Abcdefghijkl1 ', 'A1!' . str_repeat('a',70), 'Á' . str_repeat('é',34) . 'a1!'] as $value) {
    $rejected = false;
    try { password_policy($value); } catch (DomainException) { $rejected = true; }
    ensure($rejected, 'Contraseña inválida debe rechazarse');
}
$_SESSION = [];
$_POST = ['csrf'=>''];
$rejected = false;
try { check_csrf(); } catch (DomainException) { $rejected = true; }
ensure($rejected, 'Un token vacío nunca puede autorizar una sesión nueva');
ensure(str_contains(csrf(), 'name="csrf"'), 'Campo CSRF');
$_POST = ['csrf'=>$_SESSION['csrf']]; check_csrf();
$_POST = ['csrf'=>'invalid'];
$rejected = false;
try { check_csrf(); } catch (DomainException) { $rejected = true; }
ensure($rejected, 'Token inválido');
$_POST = ['id'=>'-1'];
$rejected = false;
try { post_id('id'); } catch (DomainException) { $rejected = true; }
ensure($rejected, 'ID negativo');
$_POST = ['nombre'=>['array']];
$rejected = false;
try { text('nombre',80); } catch (DomainException) { $rejected = true; }
ensure($rejected, 'Array inválido');
echo "Validaciones PHP: OK\n";
