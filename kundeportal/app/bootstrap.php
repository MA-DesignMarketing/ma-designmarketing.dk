<?php
declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__));
ini_set('display_errors', '0');
ini_set('log_errors', '1');
ini_set('error_log', APP_ROOT . '/storage/logs/php.log');
error_reporting(E_ALL);

require APP_ROOT . '/app/autoload.php';

set_exception_handler(static function (Throwable $error): void {
    $reference = bin2hex(random_bytes(6));
    error_log('[' . $reference . '] ' . (string) $error);
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, 'Der opstod en fejl. Se den private log. Reference: ' . $reference . PHP_EOL);
        exit(1);
    }
    http_response_code(500);
    header('Content-Type: text/html; charset=UTF-8');
    header('Cache-Control: no-store');
    echo '<!doctype html><html lang="da"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Der opstod en fejl</title><h1>Vi kunne ikke vise siden</h1><p>Prøv igen om lidt. Kontakt Emma, hvis problemet fortsætter.</p><p>Fejlreference: ' . e($reference) . '</p>';
    if (App\Core\Config::get('debug', false)) {
        echo '<pre>' . e((string) $error) . '</pre>';
    }
    echo '</html>';
});

$configFile = APP_ROOT . '/config/config.php';
if (!is_file($configFile)) {
    throw new RuntimeException('Kopiér config.example.php til config.php og udfyld opsætningen.');
}
App\Core\Config::load(require $configFile);
date_default_timezone_set((string) App\Core\Config::get('timezone', 'Europe/Copenhagen'));
