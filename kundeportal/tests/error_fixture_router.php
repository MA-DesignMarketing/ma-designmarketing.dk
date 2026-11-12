<?php
declare(strict_types=1);
// Kun til isoleret, lokal test af fejlsider. Må ikke bruges som produktions-entrypoint.
if (PHP_SAPI !== 'cli-server') { http_response_code(404); exit; }
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
if (in_array($path, ['/_test/error', '/_test/fatal'], true)) {
    require dirname(__DIR__) . '/app/bootstrap.php';
    if (!str_contains(strtolower(App\Core\Config::get('database')['name']), 'test')) { http_response_code(404); exit; }
    ob_start();
    echo 'PRIVATE_PARTIAL_OUTPUT';
    if ($path === '/_test/fatal') {
        // E_USER_ERROR er ikke en exception og skal håndteres ved shutdown.
        trigger_error('PRIVATE_FATAL_DETAIL', E_USER_ERROR);
    }
    throw new RuntimeException('PRIVATE_EXCEPTION_DETAIL');
}
require __DIR__ . '/server.php';
