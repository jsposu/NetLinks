<?php
declare(strict_types=1);

function service_icons(): array
{
    return [
        'briefcase'=>'Servicios', 'computer'=>'Computadoras', 'languages'=>'Traducción', 'paw'=>'Mascotas',
        'code'=>'Tecnología', 'palette'=>'Diseño', 'book'=>'Educación', 'calculator'=>'Contabilidad', 'chat'=>'Consultoría',
        'camera'=>'Fotografía', 'music'=>'Música', 'video'=>'Video', 'microphone'=>'Locución', 'headphones'=>'Audio',
        'globe'=>'Internet', 'wifi'=>'Redes', 'phone'=>'Telefonía', 'mail'=>'Correo', 'megaphone'=>'Publicidad',
        'pen'=>'Escritura', 'scissors'=>'Estilismo', 'tools'=>'Reparación', 'hammer'=>'Construcción', 'wrench'=>'Mantenimiento',
        'truck'=>'Transporte', 'car'=>'Automóviles', 'home'=>'Hogar', 'building'=>'Empresas', 'leaf'=>'Naturaleza',
        'flower'=>'Jardinería', 'heart'=>'Bienestar', 'stethoscope'=>'Salud', 'shield'=>'Seguridad', 'scale'=>'Asesoría legal',
        'chart'=>'Análisis', 'shoppingbag'=>'Comercio', 'coffee'=>'Cafetería', 'chef'=>'Cocina', 'plane'=>'Viajes',
        'sparkles'=>'Creatividad', 'lightbulb'=>'Ideas', 'rocket'=>'Emprendimiento', 'calendar'=>'Eventos',
        'fitness'=>'Entrenamiento', 'gamepad'=>'Videojuegos',
    ];
}

function icon(string $name, string $class = ''): string
{
    $paths = [
        'briefcase'=>'<rect x="3" y="7" width="26" height="21" rx="3"/><path d="M11 7V4h10v3M3 15c8 5 18 5 26 0M14 17h4"/>',
        'computer'=>'<rect x="3" y="4" width="26" height="19" rx="3"/><path d="M16 23v5m-7 0h14M8 10h7"/>',
        'languages'=>'<path d="M3 7h16M11 3v4m5 0c-2 9-6 13-13 16M6 12c2 5 5 8 10 11m3 6 6-16 6 16m-10-5h8"/>',
        'paw'=>'<ellipse cx="7" cy="11" rx="3" ry="4"/><ellipse cx="14" cy="6" rx="3" ry="4"/><ellipse cx="22" cy="7" rx="3" ry="4"/><ellipse cx="28" cy="14" rx="3" ry="4"/><path d="M8 24c0-4 5-11 9-11s10 7 10 11c0 6-6 3-10 3s-9 3-9-3Z"/>',
        'code'=>'<path d="m10 8-8 8 8 8m12-16 8 8-8 8M19 4l-6 24"/>',
        'palette'=>'<path d="M16 3a13 13 0 1 0 0 26h2a4 4 0 0 0 2-7c-1-1 0-3 2-3h3c6 0 6-16-9-16Z"/><circle cx="10" cy="11" r="1"/><circle cx="17" cy="8" r="1"/><circle cx="24" cy="12" r="1"/><circle cx="7" cy="18" r="1"/>',
        'book'=>'<path d="M16 7C11 3 6 4 2 5v22c5-2 10-1 14 2m0-22c5-4 10-3 14-2v22c-5-2-10-1-14 2V7Z"/>',
        'calculator'=>'<rect x="6" y="2" width="20" height="28" rx="3"/><path d="M10 7h12v5H10Zm1 11h1m8 0h1m-10 6h1m8 0h1"/>',
        'chat'=>'<path d="M28 15a12 12 0 0 1-12 12H5l-3 3V15A13 13 0 0 1 28 15Z"/><path d="M9 12h12M9 18h8"/>',
        'camera'=>'<path d="m10 7 2-4h8l2 4h5a3 3 0 0 1 3 3v15a3 3 0 0 1-3 3H5a3 3 0 0 1-3-3V10a3 3 0 0 1 3-3Z"/><circle cx="16" cy="17" r="6"/>',
        'music'=>'<path d="M12 24V7l16-4v17M12 12l16-4"/><ellipse cx="7" cy="25" rx="5" ry="4"/><ellipse cx="23" cy="21" rx="5" ry="4"/>',
        'video'=>'<rect x="2" y="7" width="19" height="19" rx="3"/><path d="m21 13 9-5v18l-9-5Z"/>',
        'microphone'=>'<rect x="11" y="2" width="10" height="18" rx="5"/><path d="M6 14v2a10 10 0 0 0 20 0v-2M16 26v4m-5 0h10"/>',
        'headphones'=>'<path d="M4 20v-5a12 12 0 0 1 24 0v5"/><rect x="2" y="17" width="7" height="12" rx="3"/><rect x="23" y="17" width="7" height="12" rx="3"/>',
        'globe'=>'<circle cx="16" cy="16" r="14"/><ellipse cx="16" cy="16" rx="6" ry="14"/><path d="M2 16h28M5 8h22M5 24h22"/>',
        'wifi'=>'<path d="M2 10a23 23 0 0 1 28 0M7 16a15 15 0 0 1 18 0m-13 6a7 7 0 0 1 8 0"/><circle cx="16" cy="28" r="1"/>',
        'phone'=>'<rect x="8" y="2" width="16" height="28" rx="3"/><path d="M13 6h6m-4 20h2"/>',
        'mail'=>'<rect x="2" y="5" width="28" height="22" rx="3"/><path d="m3 8 13 10L29 8"/>',
        'megaphone'=>'<path d="M3 12h7l18-7v22l-18-7H3Zm7 8 3 10h5l-3-8M10 12v8"/>',
        'pen'=>'<path d="m21 3 8 8-17 17-10 2 2-10Zm-2 2 8 8M4 20l8 8"/>',
        'scissors'=>'<circle cx="7" cy="8" r="5"/><circle cx="7" cy="24" r="5"/><path d="m11 11 18 17M11 21 29 4M16 16l-5 5"/>',
        'tools'=>'<path d="m19 3 4 4-6 6-4-4ZM9 13 3 7l4-4 6 6m5 10 9 9m-5-13 7 7-7 7-7-7M3 27l12-12"/>',
        'hammer'=>'<path d="m2 8 6-6 14 9-6 6-4-4L6 27l-4-3 8-13Z"/><path d="m22 11 7 4-6 6-7-4"/>',
        'wrench'=>'<path d="M29 3a10 10 0 0 1-13 13L5 29l-3-3 12-12A10 10 0 0 1 26 2l-6 6 4 4Z"/>',
        'truck'=>'<path d="M2 5h17v19H2Zm17 7h6l5 7v5H19"/><circle cx="8" cy="25" r="4"/><circle cx="24" cy="25" r="4"/>',
        'car'=>'<path d="m5 12 3-8h16l3 8m-24 2h26v12H3ZM7 26v4m18-4v4M8 19h3m10 0h3"/>',
        'home'=>'<path d="m2 14 14-12 14 12M5 12v18h22V12M12 30V19h8v11"/>',
        'building'=>'<rect x="5" y="2" width="22" height="28" rx="2"/><path d="M11 8h1m8 0h1m-10 6h1m8 0h1m-10 6h1m8 0h1M13 30v-5h6v5"/>',
        'leaf'=>'<path d="M28 3C5 0 0 13 8 23s25 3 20-20ZM5 29 23 9M12 21l-1-9m7 3h9"/>',
        'flower'=>'<circle cx="16" cy="14" r="4"/><path d="M12 10C4 0 1 15 9 15 0 23 14 27 14 18c5 12 15 2 8-2 12-3 4-15-2-8 3-12-10-11-8 2ZM16 23v8m0-3-7-3"/>',
        'heart'=>'<path d="M16 28 3 15A8 8 0 0 1 16 5a8 8 0 0 1 13 10Z"/>',
        'stethoscope'=>'<path d="M4 3v8a8 8 0 0 0 16 0V3M2 3h5m10 0h5M12 19v4a7 7 0 0 0 14 0v-4"/><circle cx="26" cy="15" r="4"/>',
        'shield'=>'<path d="m16 2 12 5v9c0 7-12 14-12 14S4 23 4 16V7Zm-6 14 4 4 8-9"/>',
        'scale'=>'<path d="M16 2v27M6 29h20M4 7h24M8 7l-6 13h12Zm16 0-6 13h12ZM2 20c1 6 11 6 12 0m4 0c1 6 11 6 12 0"/>',
        'chart'=>'<path d="M3 2v27h27M9 23v-8m7 8V8m7 15V3"/>',
        'shoppingbag'=>'<path d="M5 10h22l2 20H3ZM10 12V8a6 6 0 0 1 12 0v4"/>',
        'coffee'=>'<path d="M4 10h19v9a9 9 0 0 1-19 0Zm19 1h3a4 4 0 0 1 0 8h-3M2 30h25M8 2v3m6-3v3m6-3v3"/>',
        'chef'=>'<path d="M7 20C-3 14 3 3 11 7c1-7 12-7 13 0 9-2 11 10 1 13v10H7Zm0 5h18"/>',
        'plane'=>'<path d="m2 14 12 2L26 2l4 3-9 14 8 8-3 3-11-7-7 6-3-2 5-8-8-2Z"/>',
        'sparkles'=>'<path d="m17 2 4 10 9 4-9 4-4 10-4-10-9-4 9-4ZM5 2v6M2 5h6m20 20v5m-3-2h6"/>',
        'lightbulb'=>'<path d="M10 24c0-6-5-6-5-12a11 11 0 0 1 22 0c0 6-5 6-5 12Zm0 4h12m-10 3h8M16 24v-9l-4-4m4 4 4-4"/>',
        'rocket'=>'<path d="M12 22C9 12 19 2 30 2c0 11-10 21-20 18ZM12 10l-8 1-2 9 7-2m13 2-1 8-9 2 2-7M4 24l-2 6 6-2"/><circle cx="23" cy="9" r="3"/>',
        'calendar'=>'<rect x="3" y="6" width="26" height="24" rx="3"/><path d="M9 2v8m14-8v8M3 14h26M9 20h3m8 0h3m-14 5h3"/>',
        'fitness'=>'<path d="m4 5 5-3 5 8-5 3ZM18 22l5-3 5 8-5 3ZM9 13l14 6M2 10l5 8m18-4 5 8"/>',
        'gamepad'=>'<path d="M9 8h14c4 0 5 3 6 8s2 12-2 12c-3 0-5-5-7-5h-8c-2 0-4 5-7 5-4 0-3-7-2-12s2-8 6-8ZM8 13v8m-4-4h8m11-3h1m2 5h1"/>',
        'settings'=>'<path d="M4 8h24M4 24h24"/><circle cx="11" cy="8" r="4"/><circle cx="22" cy="24" r="4"/>',
        'arrow'=>'<path d="M7 25 25 7M7 7h18v18"/>',
        'plus'=>'<path d="M16 5v22M5 16h22"/>',
        'menu'=>'<path d="M4 8h24M4 16h24M4 24h24"/>',
        'clock'=>'<circle cx="16" cy="16" r="13"/><path d="M16 9v7l5 3"/>',
        'edit'=>'<path d="m21 4 7 7-16 16H5v-7Zm-4 4 7 7"/>',
        'eye'=>'<path d="M2 16s5-9 14-9 14 9 14 9-5 9-14 9S2 16 2 16Z"/><circle cx="16" cy="16" r="4"/>',
    ];
    return '<svg class="icon ' . e($class) . '" width="32" height="32" viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . ($paths[$name] ?? $paths['briefcase']) . '</svg>';
}

// Iconos de interfaz (menú lateral): 24 × 24, trazo 1.8, mismo estilo para todos.
function ui_icon(string $name, string $class = 'ui-icon'): string
{
    $paths = [
        'compass'=>'<circle cx="12" cy="12" r="9"/><path d="m15.5 8.5-2 5-5 2 2-5Z"/>',
        'home'=>'<path d="M3 11 12 4l9 7"/><path d="M5 10v10h14V10M10 20v-6h4v6"/>',
        'inbox'=>'<path d="M3 13h5l2 3h4l2-3h5"/><path d="M5.5 5h13L21 13v6H3v-6Z"/>',
        'briefcase'=>'<rect x="3" y="7" width="18" height="13" rx="2"/><path d="M9 7V5h6v2M3 13h18"/>',
        'clock'=>'<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'plus'=>'<rect x="3" y="3" width="18" height="18" rx="4"/><path d="M12 8v8M8 12h8"/>',
        'grid'=>'<rect x="4" y="4" width="7" height="7" rx="1.5"/><rect x="13" y="4" width="7" height="7" rx="1.5"/><rect x="4" y="13" width="7" height="7" rx="1.5"/><rect x="13" y="13" width="7" height="7" rx="1.5"/>',
        'users'=>'<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c.8-3.5 3.3-5.5 6.5-5.5s5.7 2 6.5 5.5M16 4.5a3.5 3.5 0 0 1 0 7M18 14.5c2 .6 3.2 2.4 3.5 5.5"/>',
        'tag'=>'<path d="M3 12V4h8l10 10-8 8Z"/><circle cx="7.5" cy="8" r="1.3"/>',
        'star'=>'<path d="m12 3 2.8 5.7 6.2.9-4.5 4.4 1 6.2L12 17.3l-5.5 2.9 1-6.2L3 9.6l6.2-.9Z"/>',
        'chart'=>'<path d="M4 4v16h16M8 16v-4M12 16V8M16 16v-6"/>',
        'palette'=>'<path d="M12 3a9 9 0 1 0 0 18c1.4 0 2-1 1.5-2-.6-1.2.2-2.5 1.5-2.5H17a4 4 0 0 0 4-4C21 6.9 17 3 12 3Z"/><circle cx="7.5" cy="11" r="1"/><circle cx="10.5" cy="7.5" r="1"/><circle cx="15" cy="8" r="1"/>',
        'login'=>'<path d="M14 4h4a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-4M9 8l4 4-4 4M3 12h10"/>',
        'user-plus'=>'<circle cx="9" cy="8" r="4"/><path d="M2 20c.8-3.6 3.6-6 7-6s6.2 2.4 7 6M19 8v6M16 11h6"/>',
        'logout'=>'<path d="M10 4H6a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h4M15 8l4 4-4 4M19 12H9"/>',
        'panel'=>'<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M9 4v16M15.5 10 13.5 12l2 2"/>',
        'sun'=>'<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/>',
        'moon'=>'<path d="M20 14.5A8 8 0 0 1 9.5 4a8 8 0 1 0 10.5 10.5Z"/>',
        'arrow'=>'<path d="M6 18 18 6M8 6h10v10"/>',
        'bell'=>'<path d="M6 16V11a6 6 0 0 1 12 0v5l2 2H4Z"/><path d="M10 20a2 2 0 0 0 4 0"/>',
        'search'=>'<circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/>',
        'x'=>'<path d="M6 6l12 12M18 6 6 18"/>',
    ];
    return '<svg class="' . e($class) . '" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . ($paths[$name] ?? $paths['grid']) . '</svg>';
}
