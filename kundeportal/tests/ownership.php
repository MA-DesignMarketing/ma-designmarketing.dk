<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Config;
use App\Models\{CompanyResource, User};

if (!str_contains(strtolower((string) Config::get('database')['name']), 'test')) {
    throw new RuntimeException('Kør kun mod en seedet testdatabase.');
}
$user = (new User())->byEmail('kunde1@example.test');
if (!$user) {
    throw new RuntimeException('Seed-kunden mangler.');
}
$_SESSION = ['user_id' => (int) $user['id'], 'session_version' => (int) $user['session_version']];
$repository = new CompanyResource();
$owned = $repository->findOwned('files', 1);
if ((int) $owned['company_id'] !== 1) {
    throw new RuntimeException('Forkert ejer.');
}
ob_start();
register_shutdown_function(static function (): void {
    ob_end_clean();
    if (http_response_code() !== 404) {
        fwrite(STDERR, "FEJL: Fremmed ressource blev ikke afvist med 404.\n");
        exit(1);
    }
    echo "Ejerskabstjek bestået: egen fil tilladt, fremmed fil afvist.\n";
});
$repository->findOwned('files', 4);
throw new RuntimeException('En anden kundes fil blev udleveret.');
