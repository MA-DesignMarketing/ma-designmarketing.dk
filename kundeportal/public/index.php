<?php
declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\{Request, Session};
use App\Middleware\{CheckRequestSize, ReadOnlyPreview, VerifyCsrf};

header('Content-Type: text/html; charset=UTF-8');
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'self'; style-src 'self' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com; img-src 'self' data:; script-src 'self'; base-uri 'none'; frame-ancestors 'none'; form-action 'self'");
Session::start();
$request = new Request();
(new CheckRequestSize())->handle($request);
(new VerifyCsrf())->handle($request);
(new ReadOnlyPreview())->handle($request);
$router = require APP_ROOT . '/app/routes.php';
$router->dispatch($request);
