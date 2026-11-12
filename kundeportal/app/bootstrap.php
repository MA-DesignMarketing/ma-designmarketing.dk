<?php
declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__));
ini_set('display_errors', '0');
ini_set('log_errors', '1');
ini_set('error_log', APP_ROOT . '/storage/logs/php.log');
error_reporting(E_ALL);

require APP_ROOT . '/app/autoload.php';

App\Core\ErrorHandler::register();

$configFile = APP_ROOT . '/config/config.php';
if (!is_file($configFile)) {
    throw new RuntimeException('Kopiér config.example.php til config.php og udfyld opsætningen.');
}
App\Core\Config::load(require $configFile);
date_default_timezone_set((string) App\Core\Config::get('timezone', 'Europe/Copenhagen'));
