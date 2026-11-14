<?php
declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\{Request, Session};
use App\Middleware\{CheckRequestSize, ReadOnlyPreview, VerifyCsrf};

$request = new Request();
// Kun opslagsoverlayet må indlejres, og kun fra portalens egen oprindelse.
$overlayRoute = preg_match(
    '~^/(?:admin/(?:kunder/[0-9]+/contentplan(?:/(?:[0-9]+|ny)(?:/kommentar)?)?|contentplan/ny)|contentplan/opslag/[0-9]+(?:/(?:kommentar|godkendelse))?)$~D',
    $request->path()
);
App\Core\SecurityHeaders::send((bool)$overlayRoute && App\Services\PostOverlay::active($request));
// Dette ene server-til-server-endpoint bruger shared secret, aldrig browserens login/CSRF.
if($request->path()==='/api/forespoergsel'){(new App\Controllers\Api\LeadController())->handle($request);}
Session::start();
(new CheckRequestSize())->handle($request);
(new VerifyCsrf())->handle($request);
(new ReadOnlyPreview())->handle($request);
$router = require APP_ROOT . '/app/routes.php';
$router->dispatch($request);
