<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
function ensure(bool $condition, string $message): void { if (!$condition) throw new RuntimeException($message); }
ensure(e('<script>"&') === '&lt;script&gt;&quot;&amp;', 'Escape HTML');
foreach (['Abcdefghijkl1!', 'Ábcdefghijkl1!', 'Prueba#NetLinks2026!', 'A1!' . str_repeat('a',69)] as $value) password_policy($value);
foreach (require ROOT . '/app/demo-accounts.php' as $account) password_policy($account[4]);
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
