<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__) . '/app/bootstrap.php';

try {
    transaction(function () {
        if ((int)query('SELECT COUNT(*) FROM usuarios')->fetchColumn() > 0) {
            echo "Datos existentes conservados; no se reponen cuentas iniciales.\n"; return;
        }
        if ((int)query('SELECT COUNT(*) FROM categorias')->fetchColumn() > 0 || (int)query('SELECT COUNT(*) FROM servicios')->fetchColumn() > 0) {
            throw new RuntimeException('La base no está vacía. Crea el primer administrador manualmente según README.md.');
        }
        foreach (require ROOT . '/app/demo-accounts.php' as [$role,$name,$surname,$email,$password]) {
            password_policy($password);
            query('INSERT INTO usuarios (rol_id, nombre, apellido, correo, password_hash, password_temporal) VALUES ((SELECT id FROM roles WHERE nombre=?), ?, ?, ?, ?, 1)', [$role,$name,$surname,$email,password_hash($password, PASSWORD_DEFAULT)]);
        }
        foreach (['Tecnología','Traducción','Marketing y redes sociales'] as $category) {
            query('INSERT INTO categorias (nombre,descripcion) VALUES (?,?)', [$category,'Categoría de servicios profesionales.']);
        }
        audit('INSTALACION', 'Cuentas de demostración local creadas');
        echo "Cuentas iniciales creadas. Contraseñas temporales en README.md.\n";
    });
} catch (Throwable $ex) { fwrite(STDERR, "No se pudo crear la demostración. " . $ex->getMessage() . "\n"); exit(1); }
