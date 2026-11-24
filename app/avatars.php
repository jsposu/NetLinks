<?php
declare(strict_types=1);

function avatar_directory(): string
{
    return getenv('NETLINKS_AVATAR_DIR') ?: ROOT . '/storage/avatars';
}

function avatar_path(?string $filename): ?string
{
    return $filename !== null && preg_match('/^[a-f0-9]{48}\.jpg$/D', $filename) ? avatar_directory() . '/' . $filename : null;
}

function remove_avatar(?string $filename): void
{
    $path = avatar_path($filename);
    if ($path && is_file($path) && !is_link($path) && !@unlink($path)) error_log('NetLinks: no se pudo retirar una foto antigua.');
}

const AVATAR_MAX_BYTES = 2 * 1024 * 1024;

function store_avatar(array $file): string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) throw new DomainException('Selecciona una foto JPG, PNG o WebP de hasta 2 MB. Si es más grande, reduce su tamaño.');
    $tmp = $file['tmp_name'] ?? null;
    if (!is_string($tmp) || !is_uploaded_file($tmp) || filesize($tmp) > AVATAR_MAX_BYTES) throw new DomainException('La foto debe ser un archivo válido de hasta 2 MB.');
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($tmp);
    $info = @getimagesize($tmp);
    $types = ['image/jpeg'=>IMAGETYPE_JPEG, 'image/png'=>IMAGETYPE_PNG, 'image/webp'=>IMAGETYPE_WEBP];
    if (!$info || !isset($types[$mime]) || $info[2] !== $types[$mime] || $info[0] > 4096 || $info[1] > 4096 || $info[0] * $info[1] > 12000000) {
        throw new DomainException('Usa una imagen JPG, PNG o WebP válida de hasta 4096 × 4096 y 12 megapíxeles. No se admiten SVG ni GIF.');
    }
    if (!extension_loaded('gd')) throw new DomainException('La subida de fotos no está disponible. Contacta al administrador.');
    $source = @imagecreatefromstring(file_get_contents($tmp));
    if (!$source) throw new DomainException('No se pudo leer la imagen. Intenta con otra foto.');
    $side = min($info[0], $info[1]);
    $target = imagecreatetruecolor(512, 512);
    imagefill($target, 0, 0, imagecolorallocate($target, 255, 255, 255));
    imagecopyresampled($target, $source, 0, 0, (int)(($info[0]-$side)/2), (int)(($info[1]-$side)/2), 512, 512, $side, $side);
    $directory = avatar_directory();
    if (!is_dir($directory) && !@mkdir($directory, 0775, true) && !is_dir($directory)) {
        imagedestroy($source); imagedestroy($target);
        throw new DomainException('No se pudo guardar la foto. Pide al administrador revisar los permisos del almacenamiento.');
    }
    $filename = bin2hex(random_bytes(24)) . '.jpg';
    $saved = @imagejpeg($target, avatar_path($filename), 88);
    imagedestroy($source); imagedestroy($target);
    if (!$saved) {
        remove_avatar($filename);
        throw new DomainException('No se pudo guardar la foto. Pide al administrador revisar los permisos del almacenamiento.');
    }
    return $filename;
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
