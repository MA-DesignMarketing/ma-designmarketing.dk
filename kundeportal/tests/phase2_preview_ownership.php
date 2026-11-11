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
    throw new RuntimeException('Kør kun mod en isoleret testdatabase med seed-data.');
}
$admin = (new User())->find(1);
$_SESSION = ['user_id' => 1, 'session_version' => (int) $admin['session_version'], 'preview_company_id' => 2];
$repository = new CompanyResource();
$repository->findOwned('files', 4);
ob_start();
register_shutdown_function(static function (): void {
    ob_end_clean();
    if (http_response_code() !== 404) {
        fwrite(STDERR, "FEJL: Preview gav adgang til en anden kundes fil.\n");
        exit(1);
    }
    echo "Preview-ejerskab bestået: admin ser kun den valgte kundes ressource.\n";
});
$repository->findOwned('files', 1);
throw new RuntimeException('En anden kundes fil blev udleveret.');
