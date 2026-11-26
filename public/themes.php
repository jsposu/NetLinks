<?php
declare(strict_types=1);
// Solo genera CSS con las paletas locales: no abre sesiones ni consulta MySQL.
require dirname(__DIR__) . '/app/appearance.php';
header('Content-Type: text/css; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-cache');
$names = ['fondo'=>'fondo','superficie'=>'superficie','texto'=>'texto-principal','acento'=>'acento','borde'=>'borde','destacado'=>'destacado'];
foreach (theme_presets() as $key=>$preset) {
    echo ":root[data-theme=\"$key\"], .theme-$key {\n";
    foreach ($names as $field=>$variable) echo "  --$variable: " . $preset['colores'][$field] . ";\n";
    echo "}\n";
}
