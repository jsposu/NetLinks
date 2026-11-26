<?php
declare(strict_types=1);

function avatar_directory(): string
{
    return getenv('NETLINKS_AVATAR_DIR') ?: ROOT . '/storage/avatars';
}
function avatar_path(?string $filename): ?string
{
    return stored_image_path($filename, 'avatar');
}
function remove_avatar(?string $filename): void
{
    remove_stored_image($filename, 'avatar');
}
const AVATAR_MAX_BYTES = 8 * 1024 * 1024;
function store_avatar(array $file): string
{
    return store_image($file, 'avatar');
}
function avatar_markup(array $account, string $class = 'tiny-avatar'): string
{
    $name = trim(($account['nombre'] ?? '') . ' ' . ($account['apellido'] ?? ''));
    if (avatar_path($account['foto_perfil'] ?? null)) {
        $src = 'avatar.php?' . http_build_query(['id'=>(int)$account['id'], 'tipo'=>$account['rol'], 'v'=>$account['foto_perfil']]);
        $content = '<img src="' . e($src) . '" alt="Foto de ' . e($name) . '" width="96" height="96" loading="lazy">';
    } else $content = '<span aria-hidden="true">' . e(mb_substr($account['nombre'] ?? '?',0,1) . mb_substr($account['apellido'] ?? '',0,1)) . '</span>';
    return '<span class="profile-avatar ' . e($class) . '">' . $content . '</span>';
}
