<?php
declare(strict_types=1);

/** Límite de subida real del servidor, para avisar en el formulario. */
function upload_limit_mb(): int {
    $toBytes = function (string $v): int {
        $v = trim($v); $n = (int)$v;
        switch (strtolower(substr($v, -1))) { case 'g': $n *= 1024; case 'm': $n *= 1024; case 'k': $n *= 1024; }
        return $n;
    };
    $b = min($toBytes((string)ini_get('upload_max_filesize')), $toBytes((string)ini_get('post_max_size')) ?: PHP_INT_MAX);
    return max(1, intdiv($b, 1048576));
}

/**
 * Guarda una imagen subida en media/<slug>/.
 * Devuelve el nombre del archivo o lanza una excepción con un mensaje para el usuario.
 */
function guardar_imagen(array $f, string $slug, string $prefijo): string {
    if (($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return '';
    if ($f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE) {
        throw new RuntimeException('«' . $f['name'] . '» pesa demasiado (máximo ' . upload_limit_mb() . ' MB).');
    }
    if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) throw new RuntimeException('No se ha podido subir «' . $f['name'] . '».');

    $info = @getimagesize($f['tmp_name']);
    $tipos = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
    if (!$info || !isset($tipos[$info[2]])) throw new RuntimeException('«' . $f['name'] . '» no es una imagen JPG, PNG o WEBP.');
    $ext = $tipos[$info[2]];

    $dir = media_path($slug);
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    $nombre = $prefijo . '-' . bin2hex(random_bytes(4)) . '.' . $ext;
    $dest = $dir . '/' . $nombre;

    if (!optimizar_imagen($f['tmp_name'], $dest, $info[2])) {
        if (!move_uploaded_file($f['tmp_name'], $dest)) throw new RuntimeException('No se ha podido guardar «' . $f['name'] . '».');
    }
    @chmod($dest, 0644);
    return $nombre;
}

/** Endereza (EXIF) y reduce a 2000 px como máximo. Devuelve false si no hay GD para que se guarde tal cual. */
function optimizar_imagen(string $src, string $dest, int $tipo, int $max = 2000): bool {
    if (!function_exists('imagecreatetruecolor')) return false;
    $img = match ($tipo) {
        IMAGETYPE_JPEG => @imagecreatefromjpeg($src),
        IMAGETYPE_PNG  => @imagecreatefrompng($src),
        IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($src) : false,
        default => false,
    };
    if (!$img) return false;

    if ($tipo === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
        $o = (int)(@exif_read_data($src)['Orientation'] ?? 1);
        if ($o === 3) $img = imagerotate($img, 180, 0);
        elseif ($o === 6) $img = imagerotate($img, -90, 0);
        elseif ($o === 8) $img = imagerotate($img, 90, 0);
    }

    $w = imagesx($img); $hgt = imagesy($img);
    $k = min(1, $max / max($w, $hgt));
    if ($k < 1) {
        $nw = (int)round($w * $k); $nh = (int)round($hgt * $k);
        $dst = imagecreatetruecolor($nw, $nh);
        if ($tipo !== IMAGETYPE_JPEG) { imagealphablending($dst, false); imagesavealpha($dst, true); }
        imagecopyresampled($dst, $img, 0, 0, 0, 0, $nw, $nh, $w, $hgt);
        imagedestroy($img); $img = $dst;
    } elseif ($tipo !== IMAGETYPE_JPEG) {
        imagealphablending($img, false); imagesavealpha($img, true);
    }

    $ok = match ($tipo) {
        IMAGETYPE_JPEG => imagejpeg($img, $dest, 85),
        IMAGETYPE_PNG  => imagepng($img, $dest, 6),
        IMAGETYPE_WEBP => function_exists('imagewebp') && imagewebp($img, $dest, 85),
        default => false,
    };
    imagedestroy($img);
    return (bool)$ok;
}

/** Reordena $_FILES['x'] multiple en una lista de archivos individuales. */
function files_list(string $key): array {
    if (empty($_FILES[$key]) || !is_array($_FILES[$key]['name'])) return [];
    $out = [];
    foreach ($_FILES[$key]['name'] as $i => $n) {
        $out[$i] = ['name' => $n, 'tmp_name' => $_FILES[$key]['tmp_name'][$i], 'error' => $_FILES[$key]['error'][$i], 'size' => $_FILES[$key]['size'][$i]];
    }
    return $out;
}
