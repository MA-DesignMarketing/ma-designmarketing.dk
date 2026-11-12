<?php
declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\{Request, Session};
use App\Middleware\{CheckRequestSize, ReadOnlyPreview, VerifyCsrf};

App\Core\SecurityHeaders::send();
Session::start();
$request = new Request();
(new CheckRequestSize())->handle($request);
(new VerifyCsrf())->handle($request);
(new ReadOnlyPreview())->handle($request);
$router = require APP_ROOT . '/app/routes.php';
$router->dispatch($request);
