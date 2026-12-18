<?php
// Local testing only: PHP's development server does not read .htaccess.
$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '');
$base = str_replace('\\', '/', substr(__DIR__, strlen(rtrim($_SERVER['DOCUMENT_ROOT'], '/\\'))));
if ($path === $base . '/' || $path === $base . '/index.php' || $path === $base) {
    require __DIR__ . '/index.php';
    return true;
}
if ($path === $base . '/setup-admin.php') {
    require __DIR__ . '/setup-admin.php';
    return true;
}
if (str_starts_with($path, $base . '/assets/')) {
    $file = realpath($_SERVER['DOCUMENT_ROOT'] . $path);
    if ($file && is_file($file) && str_starts_with($file, __DIR__ . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR)) {
        return false;
    }
}
http_response_code(404);
echo 'Not found.';
