<?php

final class Media
{
    public const TYPES = [
        'jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp',
        'mp4' => 'video/mp4', 'webm' => 'video/webm',
    ];

    public static function save(?array $file, bool $imagesOnly = false): ?string
    {
        if (!$file || ($file['error'] ?? null) === UPLOAD_ERR_NO_FILE) return null;
        if (($file['error'] ?? null) !== UPLOAD_ERR_OK
            || !is_string($file['tmp_name'] ?? null) || !is_uploaded_file($file['tmp_name'])
            || !is_int($file['size'] ?? null) || $file['size'] < 1) {
            throw new DomainException('The upload could not be read. Check PHP’s upload limits.');
        }
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        $extension = array_search($mime, self::TYPES, true);
        $video = str_starts_with((string)$mime, 'video/');
        if ($imagesOnly && $video) {
            throw new DomainException('Choose a JPG, PNG or WebP image.');
        }
        if (!$extension || $file['size'] > ($video ? 25 : 5) * 1024 * 1024) {
            throw new DomainException('Upload JPG, PNG or WebP up to 5 MB, or MP4 or WebM up to 25 MB.');
        }
        if (!$video && (@getimagesize($file['tmp_name'])['mime'] ?? '') !== $mime) {
            throw new DomainException('This image could not be read. Choose a valid photo.');
        }
        $name = bin2hex(random_bytes(16)) . '.' . $extension;
        $path = self::path($name);
        $dir = dirname($path);
        if (!is_dir($dir) && !@mkdir($dir, 0700, true) && !is_dir($dir)) {
            throw new DomainException('The private upload folder must be writable by PHP.');
        }
        $folder = realpath($dir);
        $webRoot = realpath($_SERVER['DOCUMENT_ROOT']);
        if (!$folder || !$webRoot || self::insideWebRoot($folder, $webRoot)) {
            throw new DomainException('Choose an upload folder outside the website document root.');
        }
        if (!@move_uploaded_file($file['tmp_name'], $path)) {
            throw new DomainException('The private upload folder must be writable by PHP.');
        }
        return $name;
    }

    private static function path(string $name): string
    {
        $root = rtrim($_SERVER['DOCUMENT_ROOT'], '/\\');
        $dir = getenv('VEXA_UPLOAD_DIR') ?: dirname($root) . '/vexa-minimal-' . substr(hash('sha256', __DIR__), 0, 12);
        return $dir . '/' . $name;
    }

    private static function insideWebRoot(string $folder, string $root): bool
    {
        $folder = rtrim(str_replace('\\', '/', $folder), '/');
        $root = rtrim(str_replace('\\', '/', $root), '/');
        if (DIRECTORY_SEPARATOR === '\\') {
            $folder = strtolower($folder);
            $root = strtolower($root);
        }
        return $folder === $root || str_starts_with($folder, $root . '/');
    }

    public static function remove(?string $name): void
    {
        if ($name && is_file($path = self::path($name)) && !@unlink($path) && is_file($path)) {
            error_log('Could not remove an unused Vexa upload.');
        }
    }

    public static function send(?string $name): void
    {
        $stream = $name ? @fopen(self::path($name), 'rb') : false;
        if ($stream === false) {
            throw new HttpError('Media unavailable.', 404);
        }
        session_write_close();
        $size = fstat($stream)['size'];
        $start = 0;
        $end = $size - 1;
        header('Accept-Ranges: bytes');
        if (preg_match('/^bytes=(\d*)-(\d*)$/D', $_SERVER['HTTP_RANGE'] ?? '', $range)
            && ($range[1] !== '' || $range[2] !== '')) {
            $start = $range[1] === '' ? max(0, $size - (int)$range[2]) : (int)$range[1];
            if ($range[1] !== '' && $range[2] !== '') $end = min($end, (int)$range[2]);
            if ($start > $end) {
                header("Content-Range: bytes */$size", true, 416);
                exit;
            }
            header("Content-Range: bytes $start-$end/$size", true, 206);
        }
        $remaining = $end - $start + 1;
        header('Content-Type: ' . self::TYPES[pathinfo($name, PATHINFO_EXTENSION)]);
        header('X-Content-Type-Options: nosniff');
        header('Content-Length: ' . $remaining);
        if ($_SERVER['REQUEST_METHOD'] === 'HEAD') exit;
        fseek($stream, $start);
        while ($remaining > 0 && ($chunk = fread($stream, min(65536, $remaining))) !== false && $chunk !== '') {
            echo $chunk;
            $remaining -= strlen($chunk);
        }
        fclose($stream);
        exit;
    }
}
