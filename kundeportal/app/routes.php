<?php
declare(strict_types=1);

use App\Core\Router;
use App\Controllers\Auth\{LoginController, PasswordController};
use App\Controllers\Client\{AgreementController, ContentPlanController, FileController, OverviewController};
use App\Controllers\Admin\{AgreementsController, CompaniesController, DashboardController, MetersController, ModulesController, PreviewController, PostsController, TimeEntriesController, UsersController};
use App\Middleware\{RequireAuth, RequireAdmin};
use App\Models\CompanyModule;

$router = new Router();
$login = new LoginController();
$password = new PasswordController();
$overview = new OverviewController();
$router->add('GET', '/login', [$login, 'show']);
$router->add('POST', '/login', [$login, 'login']);
$router->add('POST', '/logout', [$login, 'logout'], [RequireAuth::class]);
$router->add('GET', '/glemt-adgangskode', [$password, 'forgot']);
$router->add('POST', '/glemt-adgangskode', [$password, 'sendReset']);
$router->add('GET', '/nulstil/{token}', [$password, 'reset']);
$router->add('POST', '/nulstil/{token}', [$password, 'update']);
$router->add('GET', '/konto', [$password, 'account'], [RequireAuth::class]);
$router->add('POST', '/konto', [$password, 'change'], [RequireAuth::class]);
$router->add('GET', '/', [$overview, 'index'], [RequireAuth::class]);
$router->add('GET', '/admin', [new DashboardController(), 'index'], [RequireAuth::class, RequireAdmin::class]);
$companies = new CompaniesController();
$users = new UsersController();
$modules = new ModulesController();
$preview = new PreviewController();
$admin = [RequireAuth::class, RequireAdmin::class];
$router->add('GET', '/admin/kunder', [$companies, 'index'], $admin);
$router->add('GET', '/admin/kunder/ny', [$companies, 'create'], $admin);
$router->add('POST', '/admin/kunder', [$companies, 'store'], $admin);
$router->add('GET', '/admin/kunder/{id}', [$companies, 'edit'], $admin);
$router->add('POST', '/admin/kunder/{id}', [$companies, 'update'], $admin);
$router->add('GET', '/admin/kunder/{id}/moduler', [$modules, 'edit'], $admin);
$router->add('POST', '/admin/kunder/{id}/moduler', [$modules, 'update'], $admin);
$router->add('GET', '/admin/kunder/{id}/brugere', [$users, 'index'], $admin);
$router->add('POST', '/admin/kunder/{id}/brugere', [$users, 'store'], $admin);
$router->add('POST', '/admin/kunder/{id}/brugere/{userId}', [$users, 'update'], $admin);
$router->add('POST', '/admin/kunder/{id}/brugere/{userId}/velkomst', [$users, 'invite'], $admin);
$router->add('POST', '/admin/se-som/{id}', [$preview, 'start'], $admin);
$router->add('POST', '/admin/stop-visning', [$preview, 'stop'], [RequireAuth::class]);
$agreementAdmin = new AgreementsController();
$meters = new MetersController();
$entries = new TimeEntriesController();
$router->add('GET', '/aftale', [new AgreementController(), 'show'], [RequireAuth::class]);
$router->add('GET', '/admin/kunder/{id}/aftale', [$agreementAdmin, 'edit'], $admin);
$router->add('POST', '/admin/kunder/{id}/aftale', [$agreementAdmin, 'update'], $admin);
$router->add('GET', '/admin/kunder/{id}/maalere', [$meters, 'index'], $admin);
$router->add('GET', '/admin/kunder/{id}/maalere/ny', [$meters, 'create'], $admin);
$router->add('POST', '/admin/kunder/{id}/maalere', [$meters, 'store'], $admin);
$router->add('GET', '/admin/kunder/{id}/maalere/{meterId}', [$meters, 'edit'], $admin);
$router->add('POST', '/admin/kunder/{id}/maalere/{meterId}', [$meters, 'update'], $admin);
$router->add('GET', '/admin/kunder/{id}/timer', [$entries, 'index'], $admin);
$router->add('POST', '/admin/kunder/{id}/timer', [$entries, 'store'], $admin);
$router->add('GET', '/admin/kunder/{id}/timer/{entryId}', [$entries, 'edit'], $admin);
$router->add('POST', '/admin/kunder/{id}/timer/{entryId}', [$entries, 'update'], $admin);
$router->add('POST', '/admin/kunder/{id}/timer/{entryId}/slet', [$entries, 'delete'], $admin);
$contentPlan=new ContentPlanController();$posts=new PostsController();
$router->add('GET','/contentplan',[$contentPlan,'index'],[RequireAuth::class]);
$router->add('GET','/contentplan/opslag/{id}',[$contentPlan,'show'],[RequireAuth::class]);
$router->add('POST','/contentplan/opslag/{id}/godkendelse',[$contentPlan,'decision'],[RequireAuth::class]);
$router->add('POST','/contentplan/opslag/{id}/kommentar',[$contentPlan,'comment'],[RequireAuth::class]);
$router->add('GET','/fil/{id}',[new FileController(),'show'],[RequireAuth::class]);
$router->add('HEAD','/fil/{id}',[new FileController(),'show'],[RequireAuth::class]);
$router->add('GET','/admin/kunder/{id}/contentplan',[$posts,'index'],$admin);
$router->add('GET','/admin/kunder/{id}/contentplan/ny',[$posts,'create'],$admin);
$router->add('POST','/admin/kunder/{id}/contentplan',[$posts,'store'],$admin);
$router->add('POST','/admin/kunder/{id}/contentplan/raekkefoelge',[$posts,'reorder'],$admin);
$router->add('GET','/admin/kunder/{id}/contentplan/{postId}',[$posts,'edit'],$admin);
$router->add('POST','/admin/kunder/{id}/contentplan/{postId}',[$posts,'update'],$admin);
$router->add('POST','/admin/kunder/{id}/contentplan/{postId}/kommentar',[$posts,'comment'],$admin);
foreach (CompanyModule::LABELS as $module => [$label, $path]) {
    if (in_array($module, ['agreement','content_plan'], true)) {
        continue;
    }
    $router->add('GET', $path, static function (App\Core\Request $request) use ($overview, $module): void {
        $overview->module($request, $module);
    }, [RequireAuth::class]);
}
return $router;
