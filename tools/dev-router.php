<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli-server' || !in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) {
    http_response_code(404);
    exit('Not found.');
}

$root = dirname(__DIR__);
$path = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));
if (preg_match('#(?:^|/)\.{1,2}(?:/|$)|[\\\\\x00-\x1f]|^/uploads/+chat(?:/|$)#i', $path)) {
    http_response_code(404);
    exit('Not found.');
}

if (preg_match('#^/api(?:/|$)#', $path)) {
    $_SERVER['SCRIPT_NAME'] = '/api/index.php';
    require $root . '/api/index.php';
    return true;
}

if (preg_match('#^/admin(?:/([a-z][a-z0-9-]*))?/?$#D', $path, $match)) {
    $name = $match[1] ?? 'index';
    $file = $root . '/admin/' . $name . '.php';
    if (is_file($file)) {
        $_SERVER['SCRIPT_NAME'] = '/admin/' . $name . '.php';
        require $file;
        return true;
    }
}

if (preg_match('#^/(?:assets|admin/assets)/[a-z0-9/_-]+\.(?:css|js|png|svg)$#Di', $path)
    || preg_match('#^/uploads/[a-z0-9/_-]+\.(?:jpe?g|png|webp|m4a|mp4|aac|wav|ogg|opus|webm|mp3)$#Di', $path)
    || in_array($path, ['/sw.js', '/manifest.webmanifest', '/robots.txt'], true)) {
    $file = realpath($root . $path);
    if ($file && is_file($file) && $file === realpath($root) . str_replace('/', DIRECTORY_SEPARATOR, $path)) {
        return false;
    }
}

if (preg_match('#^/(?:[a-z][a-z0-9-]*(?:/[a-z][a-z0-9-]*)*)?/?$#D', $path)
    && !preg_match('#^/(?:admin|assets|android-native|config|cron|database|docs|includes|src|storage|tools|uploads|views)(?:/|$)#D', $path)) {
    $_SERVER['SCRIPT_NAME'] = '/index.php';
    require $root . '/index.php';
    return true;
}

http_response_code(404);
echo 'Not found.';
return true;
