<?php
declare(strict_types=1);

function theme_presets(): array
{
    return [
        'vino' => ['nombre'=>'Vino claro', 'modo'=>'claro', 'descripcion'=>'La paleta original del proyecto.',
            'colores'=>['acento'=>'#8E2243','fondo'=>'#FAF4F2','superficie'=>'#FFFFFF','texto'=>'#4A0E22','destacado'=>'#D9B26F']],
        'bosque' => ['nombre'=>'Bosque claro', 'modo'=>'claro', 'descripcion'=>'Verdes tranquilos y tonos naturales.',
            'colores'=>['acento'=>'#28644E','fondo'=>'#F1F5F0','superficie'=>'#FFFFFF','texto'=>'#203A30','destacado'=>'#937240']],
        'oceano' => ['nombre'=>'Océano claro', 'modo'=>'claro', 'descripcion'=>'Azules suaves para empezar de nuevo.',
            'colores'=>['acento'=>'#2461A0','fondo'=>'#F0F5FA','superficie'=>'#FFFFFF','texto'=>'#18334E','destacado'=>'#906D26']],
        'vino-oscuro' => ['nombre'=>'Vino oscuro', 'modo'=>'oscuro', 'descripcion'=>'Vino profundo, rosa suave y champán.',
            'colores'=>['acento'=>'#F294B4','fondo'=>'#1B1118','superficie'=>'#291C25','texto'=>'#FAEDF2','destacado'=>'#D9B26F']],
        'bosque-oscuro' => ['nombre'=>'Bosque oscuro', 'modo'=>'oscuro', 'descripcion'=>'Verdes profundos y detalles de menta.',
            'colores'=>['acento'=>'#84D3AA','fondo'=>'#101C17','superficie'=>'#182A22','texto'=>'#E7F3EB','destacado'=>'#D9BD87']],
        'oceano-oscuro' => ['nombre'=>'Océano oscuro', 'modo'=>'oscuro', 'descripcion'=>'Azul nocturno con acentos celestes.',
            'colores'=>['acento'=>'#8CBFFF','fondo'=>'#101A28','superficie'=>'#19283B','texto'=>'#E8F0FA','destacado'=>'#E5C18A']],
    ];
}

function validate_appearance(array $input): array
{
    $presets = theme_presets();
    $preset = $input['preset'] ?? '';
    // Compatibilidad con preferencias guardadas en la versión anterior.
    if (is_string($preset)) $preset = ['claro'=>'vino', 'noche'=>'vino-oscuro', 'lavanda'=>'bosque'][$preset] ?? $preset;
    if (!is_string($preset) || (!isset($presets[$preset]) && $preset !== 'personalizado')) throw new DomainException('Selecciona un tema válido.');
    if ($preset !== 'personalizado') return ['preset'=>$preset, 'colores'=>$presets[$preset]['colores']];
    $colors = [];
    foreach (['acento','fondo','superficie','texto','destacado'] as $key) {
        $value = $input['colores'][$key] ?? null;
        if (!is_string($value) || !preg_match('/^#[0-9a-fA-F]{6}$/D', $value)) throw new DomainException('Usa colores hexadecimales válidos (#RRGGBB).');
        $colors[$key] = strtoupper($value);
    }
    return ['preset'=>'personalizado', 'colores'=>$colors];
}

function appearance_for(?array $account): array
{
    try {
        $data = json_decode($account['tema_preferencias'] ?? '', true);
        if (is_array($data)) return validate_appearance($data);
    } catch (DomainException) { /* Un valor antiguo inválido vuelve al tema original. */ }
    return validate_appearance(['preset'=>'vino-oscuro']);
}
