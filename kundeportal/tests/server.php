<?php
declare(strict_types=1);

// Kun router til PHPs lokale udviklingsserver, aldrig en produktions-entrypoint.
if (PHP_SAPI !== 'cli-server') {
    http_response_code(404);
    exit;
}
$root = dirname(__DIR__) . '/public';
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$file = realpath($root . (is_string($path) ? $path : '/'));
if ($file !== false && str_starts_with($file, $root . '/') && is_file($file)) {
    return false;
}
require $root . '/index.php';
