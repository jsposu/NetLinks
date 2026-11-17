<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__) . '/app/bootstrap.php';

try {
    // Solo llena una instalación nueva. Una actualización JAMÁS repone usuarios ni sus claves.
    transaction(function () {
        if ((int)query('SELECT COUNT(*) FROM usuarios')->fetchColumn() > 0) { echo "Datos existentes conservados; no se agregan demostraciones.\n"; return; }
        if ((int)query('SELECT COUNT(*) FROM categorias')->fetchColumn() > 0 || (int)query('SELECT COUNT(*) FROM servicios')->fetchColumn() > 0) {
            throw new RuntimeException('La base no está vacía. Crea el primer administrador manualmente según README.md.');
        }
        $accounts = require ROOT . '/app/demo-accounts.php';
        foreach ($accounts as [$role,$name,$surname,$email,$password]) {
            password_policy($password);
            query('INSERT INTO usuarios (rol_id, nombre, apellido, correo, password_hash, password_temporal) VALUES ((SELECT id FROM roles WHERE nombre=?), ?, ?, ?, ?, 1)', [$role,$name,$surname,$email,password_hash($password, PASSWORD_DEFAULT)]);
        }
        $professional = (int)query('SELECT id FROM usuarios WHERE correo=?', ['profesional@netlinks.pa'])->fetchColumn();
        $categories = [
            ['Asesoría','Orientación profesional para tomar mejores decisiones.'],
            ['Contabilidad','Orden y claridad para las finanzas de tu negocio.'],
            ['Diseño','Ideas que se convierten en identidad visual.'],
            ['Educación','Aprende a tu ritmo con acompañamiento.'],
            ['Tecnología','Soluciones digitales para tus proyectos.'],
        ];
        foreach ($categories as [$name,$description]) query('INSERT INTO categorias (nombre, descripcion) VALUES (?, ?)', [$name,$description]);
        $services = [
            ['Tecnología','Impulsa tu presencia digital','Revisamos tu sitio web y te ayudamos a definir mejoras concretas de usabilidad, contenido y estructura. Incluye una sesión de diagnóstico y un plan de próximos pasos. Ideal para pequeños negocios que quieren dar el siguiente paso.',45],
            ['Educación','Tutoría de matemáticas a tu ritmo','Sesión personalizada para reforzar conceptos, resolver ejercicios y prepararte para tus evaluaciones. Cuéntanos tu nivel y los temas que deseas trabajar al enviar la solicitud.',20],
            ['Diseño','Una identidad que hable por ti','Asesoría de identidad visual para marcas y emprendimientos. Revisaremos tus referencias, público objetivo y necesidades para definir una dirección creativa clara. Esta atención es una consultoría; no incluye un logotipo terminado.',35],
            ['Contabilidad','Tus números, más claros que nunca','Orientación contable para organizar ingresos, gastos y documentación de tu emprendimiento. Una sesión introductoria para identificar lo que necesitas y resolver tus dudas generales.',30],
            ['Asesoría','Dale forma a tu próxima gran idea','Acompañamiento para ordenar una idea de negocio, identificar a tus clientes y establecer prioridades. Trabajaremos juntos en un mapa de acciones alcanzables para tu proyecto.',40],
            ['Tecnología','Tu primer proyecto en PHP','Una sesión práctica de acompañamiento en PHP, HTML y bases de datos. Revisamos dudas sobre estructura, formularios y consultas para que puedas avanzar entendiendo tu propio código.',25],
        ];
        foreach ($services as [$category,$title,$description,$price]) {
            query('INSERT INTO servicios (profesional_id, categoria_id, titulo, descripcion, precio) VALUES (?, (SELECT id FROM categorias WHERE nombre=?), ?, ?, ?)', [$professional,$category,$title,$description,$price]);
            $id = (int)db()->lastInsertId();
            for ($day=1;$day<=3;$day++) query('INSERT INTO disponibilidad (servicio_id, fecha, hora_inicio, hora_fin, cupos_total, cupos_disponibles) VALUES (?, ?, ?, ?, 3, 3)', [$id,date('Y-m-d',strtotime("+$day days")),'09:00','10:00']);
        }
        audit('INSTALACION', 'Datos de demostración local creados');
        echo "Demostración creada. Contraseñas temporales locales en README.md; cambio obligatorio al ingresar.\n";
    });
} catch (Throwable $ex) { fwrite(STDERR, "No se pudo crear la demostración. " . $ex->getMessage() . "\n"); exit(1); }
