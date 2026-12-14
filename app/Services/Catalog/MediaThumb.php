<?php

namespace App\Services\Catalog;

/**
 * Builds small cached copies of catalog photos.
 * Category icons are shown at about 64px, but the stored files are often about 2 MB.
 */
class MediaThumb
{
    public static function url(?string $path, int $width): string
    {
        $original = media_url($path);
        $relative = self::relativePath($path);
        if ($relative === '' || $original === '') {
            return $original;
        }

        $width = max(64, min(1600, $width));
        $source = self::findFile($relative);
        if ($source === null) {
            return $original;
        }

        $thumb = self::ensure($source, $relative, $width);
        if ($thumb === null) {
            return $original;
        }

        return base_url('uploads/thumbs/' . $thumb);
    }

    private static function relativePath(?string $path): string
    {
        $path = trim((string) $path);
        if ($path === '') {
            return '';
        }
        if (str_starts_with($path, '//')) {
            $path = 'https:' . $path;
        }
        if (preg_match('#^https?://#i', $path)) {
            $path = ltrim((string) (parse_url($path, PHP_URL_PATH) ?? ''), '/');
        }
        $path = ltrim(str_replace('\\', '/', $path), '/');
        if (str_starts_with($path, 'public/')) {
            $path = substr($path, 7);
        }
        if (preg_match('#(?:^|/)(uploads/(?:products|categories|banners|reviews)/[A-Za-z0-9][A-Za-z0-9._-]*)$#', $path, $match)) {
            return $match[1];
        }

        return '';
    }

    private static function findFile(string $relative): ?string
    {
        $rel = str_replace('/', DIRECTORY_SEPARATOR, substr($relative, strlen('uploads/')));
        $candidates = [
            FCPATH . 'uploads' . DIRECTORY_SEPARATOR . $rel,
            ROOTPATH . 'uploads' . DIRECTORY_SEPARATOR . $rel,
            WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . $rel,
            ROOTPATH . 'public' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . $rel,
        ];
        foreach ($candidates as $candidate) {
            if (is_file($candidate)) {
                return $candidate;
            }
        }

        return null;
    }

    private static function ensure(string $source, string $relative, int $width): ?string
    {
        if (! function_exists('imagecreatetruecolor')) {
            return null;
        }

        $mtime = (int) @filemtime($source);
        $name = sha1($relative . '|' . $mtime . '|' . $width . '|v1') . '.webp';
        $dir = FCPATH . 'uploads' . DIRECTORY_SEPARATOR . 'thumbs';
        $target = $dir . DIRECTORY_SEPARATOR . $name;
        if (is_file($target) && filesize($target) > 0) {
            return $name;
        }

        if (! is_dir($dir) && ! @mkdir($dir, 0755, true) && ! is_dir($dir)) {
            return null;
        }
        if (! is_writable($dir)) {
            return null;
        }

        $info = @getimagesize($source);
        if (! is_array($info) || empty($info[0]) || empty($info[1])) {
            return null;
        }
        $srcW = (int) $info[0];
        $srcH = (int) $info[1];
        if ($srcW < 1 || $srcH < 1 || ($srcW * $srcH) > 25000000) {
            return null;
        }

        $bytes = (int) @filesize($source);
        if ($srcW <= $width && $bytes > 0 && $bytes <= 60000) {
            return null;
        }

        $image = self::load($source, (string) ($info['mime'] ?? ''));
        if ($image === null) {
            return null;
        }

        $image = self::orient($image, $source, (string) ($info['mime'] ?? ''));
        $srcW = imagesx($image);
        $srcH = imagesy($image);
        $newW = min($width, $srcW);
        $newH = max(1, (int) round($srcH * ($newW / max(1, $srcW))));

        $canvas = imagecreatetruecolor($newW, $newH);
        if ($canvas === false) {
            imagedestroy($image);
            return null;
        }
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
        imagefilledrectangle($canvas, 0, 0, $newW, $newH, $transparent);
        imagecopyresampled($canvas, $image, 0, 0, 0, 0, $newW, $newH, $srcW, $srcH);
        imagedestroy($image);

        $tmp = $target . '.' . bin2hex(random_bytes(4)) . '.tmp';
        $saved = false;
        if (function_exists('imagewebp')) {
            $saved = @imagewebp($canvas, $tmp, 78);
        }
        if (! $saved) {
            $name = substr($name, 0, -5) . '.jpg';
            $target = $dir . DIRECTORY_SEPARATOR . $name;
            if (is_file($target) && filesize($target) > 0) {
                imagedestroy($canvas);
                @unlink($tmp);
                return $name;
            }
            $saved = function_exists('imagejpeg') ? @imagejpeg($canvas, $tmp, 80) : false;
        }
        imagedestroy($canvas);

        if (! $saved || ! is_file($tmp) || filesize($tmp) < 1) {
            @unlink($tmp);
            return null;
        }
        if (! @rename($tmp, $target)) {
            @unlink($tmp);
            if (is_file($target) && filesize($target) > 0) {
                return $name;
            }
            return null;
        }

        return $name;
    }

    /**
     * @return \GdImage|null
     */
    private static function load(string $source, string $mime)
    {
        $image = match ($mime) {
            'image/jpeg' => function_exists('imagecreatefromjpeg') ? @imagecreatefromjpeg($source) : false,
            'image/png' => function_exists('imagecreatefrompng') ? @imagecreatefrompng($source) : false,
            'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($source) : false,
            'image/gif' => function_exists('imagecreatefromgif') ? @imagecreatefromgif($source) : false,
            default => false,
        };

        return $image instanceof \GdImage ? $image : null;
    }

    /**
     * @param \GdImage $image
     * @return \GdImage
     */
    private static function orient($image, string $source, string $mime)
    {
        if ($mime !== 'image/jpeg' || ! function_exists('exif_read_data')) {
            return $image;
        }
        $exif = @exif_read_data($source);
        $orientation = (int) ($exif['Orientation'] ?? 1);
        $rotated = match ($orientation) {
            3 => imagerotate($image, 180, 0),
            6 => imagerotate($image, -90, 0),
            8 => imagerotate($image, 90, 0),
            default => null,
        };
        if ($rotated instanceof \GdImage) {
            imagedestroy($image);
            return $rotated;
        }

        return $image;
    }
}
