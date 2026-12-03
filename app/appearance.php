<?php
declare(strict_types=1);

const DEFAULT_THEME = 'midnight-blue';
const LEGACY_THEMES = [
    'claro'=>'cloud-blue', 'noche'=>'midnight-blue', 'lavanda'=>'soft-lavender',
    'vino'=>'warm-stone', 'bosque'=>'warm-stone', 'oceano'=>'cloud-blue',
    'vino-oscuro'=>'deep-violet', 'bosque-oscuro'=>'graphite-teal', 'oceano-oscuro'=>'midnight-blue',
];

function theme_presets(): array
{
    $definitions = [
        'midnight-blue'=>['Midnight Blue','oscuro','Azul nocturno y acentos luminosos.','#0B1220','#162033','#F1F5F9','#60A5FA','#334155'],
        'graphite-teal'=>['Graphite Teal','oscuro','Grafito con un toque turquesa.','#111827','#1F2937','#F9FAFB','#2DD4BF','#374151'],
        'deep-violet'=>['Deep Violet','oscuro','Violeta profundo y detalles suaves.','#14111F','#211B30','#F5F3FF','#A78BFA','#3B334D'],
        'cloud-blue'=>['Cloud Blue','claro','Superficies limpias y azul nítido.','#F6F9FC','#FFFFFF','#172033','#2563EB','#DCE4EE'],
        'warm-stone'=>['Warm Stone','claro','Neutros cálidos y acento verde.','#FAF9F6','#FFFFFF','#292524','#0F766E','#E7E5E4'],
        'soft-lavender'=>['Soft Lavender','claro','Lavanda ligera y violeta sereno.','#F8F7FC','#FFFFFF','#27213A','#6D4CC2','#E5E0EF'],
    ];
    $presets = [];
    foreach ($definitions as $key=>[$name,$mode,$description,$background,$surface,$text,$accent,$border]) {
        $presets[$key] = ['nombre'=>$name, 'modo'=>$mode, 'descripcion'=>$description, 'colores'=>[
            'fondo'=>$background, 'superficie'=>$surface, 'texto'=>$text, 'acento'=>$accent, 'borde'=>$border,
            'destacado'=>$mode === 'oscuro' ? '#FCD34D' : '#854D0E',
        ]];
    }
    return $presets;
}

function theme_mode(array $appearance): string
{
    $hex = $appearance['colores']['fondo'];
    $linear = [];
    foreach ([1,3,5] as $offset) {
        $v = hexdec(substr($hex,$offset,2)) / 255;
        $linear[] = $v <= 0.04045 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4;
    }
    return $linear[0]*0.2126 + $linear[1]*0.7152 + $linear[2]*0.0722 < 0.2 ? 'dark' : 'light';
}

function validate_appearance(array $input): array
{
    $presets = theme_presets();
    $preset = $input['preset'] ?? '';
    if (is_string($preset)) $preset = LEGACY_THEMES[$preset] ?? $preset;
    if (!is_string($preset) || (!isset($presets[$preset]) && $preset !== 'personalizado')) throw new DomainException('Selecciona un tema válido.');
    if ($preset !== 'personalizado') return ['preset'=>$preset, 'colores'=>$presets[$preset]['colores']];
    $colors = [];
    foreach (['acento','fondo','superficie','texto','destacado'] as $key) {
        $value = $input['colores'][$key] ?? null;
        if (!is_string($value) || !preg_match('/^#[0-9a-fA-F]{6}$/D', $value)) throw new DomainException('Usa colores hexadecimales válidos (#RRGGBB).');
        $colors[$key] = strtoupper($value);
    }
    // Las paletas personalizadas anteriores no tenían un campo de borde.
    $border = $input['colores']['borde'] ?? null;
    if ($border === null) {
        $border = '#';
        foreach ([1,3,5] as $offset) $border .= sprintf('%02X', (int)round(hexdec(substr($colors['texto'],$offset,2))*0.17 + hexdec(substr($colors['superficie'],$offset,2))*0.83));
    }
    if (!is_string($border) || !preg_match('/^#[0-9a-fA-F]{6}$/D', $border)) throw new DomainException('Usa un color de borde hexadecimal válido.');
    $colors['borde'] = strtoupper($border);
    return ['preset'=>'personalizado', 'colores'=>$colors];
}

function appearance_for(?array $account): array
{
    try {
        $data = json_decode($account['tema_preferencias'] ?? '', true);
        if (is_array($data)) return validate_appearance($data);
    } catch (DomainException) { /* Preferencias inválidas vuelven al predeterminado. */ }
    return validate_appearance(['preset'=>DEFAULT_THEME]);
}

// Pareja claro/oscuro de cada tema, para el interruptor del menú lateral.
const THEME_PAIRS = [
    'midnight-blue'=>'cloud-blue', 'cloud-blue'=>'midnight-blue',
    'graphite-teal'=>'warm-stone', 'warm-stone'=>'graphite-teal',
    'deep-violet'=>'soft-lavender', 'soft-lavender'=>'deep-violet',
];
function theme_counterpart(array $appearance): string
{
    return THEME_PAIRS[$appearance['preset']] ?? (theme_mode($appearance) === 'dark' ? 'cloud-blue' : DEFAULT_THEME);
}
