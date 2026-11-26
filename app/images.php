<?php
declare(strict_types=1);

function image_directory(string $kind): string
{
    return $kind === 'banner'
        ? (getenv('NETLINKS_BANNER_DIR') ?: ROOT . '/storage/service-banners')
        : avatar_directory();
}
function stored_image_path(?string $filename, string $kind): ?string
{
    return $filename !== null && preg_match('/^[a-f0-9]{48}\.jpg$/D', $filename)
        ? image_directory($kind) . '/' . $filename : null;
}
function remove_stored_image(?string $filename, string $kind): void
{
    $path = stored_image_path($filename, $kind);
    if ($path && is_file($path) && !is_link($path) && !@unlink($path)) error_log('NetLinks: no se pudo retirar una imagen antigua.');
}
function store_image(array $file, string $kind): string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) throw new DomainException('Selecciona una imagen JPG, PNG o WebP válida.');
    $tmp = $file['tmp_name'] ?? null;
    if (!is_string($tmp) || !is_uploaded_file($tmp) || filesize($tmp) > 8 * 1024 * 1024) throw new DomainException('La imagen enviada debe pesar hasta 8 MB. Usa el editor para reducirla.');
    $info = @getimagesize($tmp);
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($tmp);
    $types = ['image/jpeg'=>IMAGETYPE_JPEG, 'image/png'=>IMAGETYPE_PNG, 'image/webp'=>IMAGETYPE_WEBP];
    if (!$info || !isset($types[$mime]) || $info[2] !== $types[$mime] || $info[0] > 12000 || $info[1] > 12000 || $info[0] * $info[1] > 24000000) {
        throw new DomainException('Usa JPG, PNG o WebP de hasta 24 megapíxeles y 12000 píxeles por lado. No se admiten SVG ni GIF.');
    }
    if (!extension_loaded('gd')) throw new DomainException('La subida de imágenes requiere GD. Contacta al administrador.');
    $source = @imagecreatefromstring(file_get_contents($tmp));
    if (!$source) throw new DomainException('No se pudo leer la imagen.');
    $width = $kind === 'banner' ? 1500 : 500;
    $height = $kind === 'banner' ? 800 : 500;
    // Fallback sin JS: encuadre central. Nunca se guarda el original.
    $ratio = $width / $height;
    $cropWidth = min($info[0], $info[1] * $ratio);
    $cropHeight = $cropWidth / $ratio;
    $target = imagecreatetruecolor($width, $height);
    imagefill($target, 0, 0, imagecolorallocate($target, 255, 255, 255));
    imagecopyresampled($target, $source, 0, 0, (int)(($info[0]-$cropWidth)/2), (int)(($info[1]-$cropHeight)/2), $width, $height, (int)$cropWidth, (int)$cropHeight);
    $filename = bin2hex(random_bytes(24)) . '.jpg';
    try {
        $directory = image_directory($kind);
        if (!is_dir($directory) && !@mkdir($directory, 0775, true) && !is_dir($directory)) throw new DomainException('No se pudo crear el almacenamiento de imágenes.');
        if (!@imagejpeg($target, stored_image_path($filename, $kind), 85)) throw new DomainException('No se pudo guardar la imagen. Revisa los permisos del almacenamiento.');
    } catch (Throwable $ex) {
        remove_stored_image($filename, $kind); throw $ex;
    } finally {
        imagedestroy($source); imagedestroy($target);
    }
    return $filename;
}
function banner_markup(array $service): string
{
    if (!stored_image_path($service['banner'] ?? null, 'banner')) return '';
    $src = 'service-banner.php?' . http_build_query(['id'=>(int)$service['id'], 'v'=>$service['banner']]);
    return '<img class="service-banner" src="' . e($src) . '" alt="" width="1500" height="800" loading="lazy">';
}
