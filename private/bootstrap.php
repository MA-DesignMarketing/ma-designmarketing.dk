<?php
declare(strict_types=1);

ini_set('display_errors', '0');
ini_set('log_errors', '1');
ini_set('error_log', __DIR__.'/storage/php.log');
require_once __DIR__.'/calculator.php';
require_once __DIR__.'/RequestSecurity.php';
require_once __DIR__.'/Inquiry.php';

Website\RequestSecurity::start();
