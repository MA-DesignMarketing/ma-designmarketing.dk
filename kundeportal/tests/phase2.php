<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\{Auth, Config, Database, Request};
use App\Models\{Company, CompanyModule, CompanyResource, PasswordReset, User};
use App\Services\AdminValidation;

if (!str_contains(strtolower((string) Config::get('database')['name']), 'test')) {
    throw new RuntimeException('Kør kun mod en isoleret testdatabase med seed-data.');
}
$checks = 0;
function check(bool $value, string $label): void
{
    global $checks;
    if (!$value) {
        throw new RuntimeException('FEJL: ' . $label);
    }
    $checks++;
}
$valid = ['name' => 'Ny kunde', 'cvr' => '', 'contact_email' => 'ny@example.test', 'active' => 1, 'approval_enabled' => 1, 'auto_approve_hours' => '48'];
check(AdminValidation::company($valid) === [], 'Gyldig virksomhed');
foreach (['0', '-1', '1.5', '65536', 'tekst'] as $invalid) {
    check(isset(AdminValidation::company(array_replace($valid, ['auto_approve_hours' => $invalid]))['auto_approve_hours']), 'Ugyldigt timeantal');
}
check(AdminValidation::company(array_replace($valid, ['auto_approve_hours' => ''])) === [], 'NULL som fravalgt auto-godkendelse');
check(isset(AdminValidation::company(array_replace($valid, ['cvr' => '123']))['cvr']), 'CVR-validering');
check(isset(AdminValidation::company(array_replace($valid, ['name' => str_repeat('ø', 181)]))['name']), 'Unicode-navnelængde');
check(AdminValidation::modules(['agreement', 'content']) === [], 'Tilladte moduler');
check(AdminValidation::modules(['admin']) !== [], 'Ukendt modul afvises');
check(AdminValidation::modules([['brand']]) !== [], 'Indlejret modulinput afvises');
$_POST = ['role' => 'admin', 'company_id' => '2', 'name' => 'Kunde', 'email' => 'KUNDE@EXAMPLE.TEST', 'active' => '1'];
$input = AdminValidation::userInput(new Request());
check(!isset($input['role'], $input['company_id']) && $input['email'] === 'kunde@example.test', 'Rolle/ejer kommer ikke fra formularen');
$db = Database::connection();
$db->beginTransaction();
try {
    $companyId = (new Company())->create(array_replace($valid, ['auto_approve_hours' => '']));
    (new CompanyModule())->replace($companyId, ['agreement', 'contact']);
    check(count((new CompanyModule())->enabled($companyId)) === 2, 'Valgte moduler gemmes');
    check((new Company())->find($companyId)['auto_approve_hours'] === null, 'Auto-godkendelse gemmes som NULL');
    (new CompanyModule())->replace($companyId, []);
    check((new CompanyModule())->enabled($companyId) === [], 'Alle valgfrie moduler kan slås fra');
    $userId = (new User())->createClient($companyId, $input);
    $user = (new User())->find($userId);
    check($user['role'] === 'client' && (int) $user['company_id'] === $companyId, 'Bruger er klient hos valgt virksomhed');
    check((new User())->clientForCompany($userId, 1) === null, 'Anden kundes bruger kan ikke hentes');
    check((new User())->clientForCompany(1, $companyId) === null, 'Admin kan ikke redigeres som kundebruger');
    check(!password_verify('SkiftMig!2026', $user['password_hash']), 'Ingen fælles midlertidig kundekode');
    $token = (new PasswordReset())->issue($userId);
    check($db->inTransaction() && $token !== null, 'Token deler ydre transaktion');
    check((new PasswordReset())->valid($token), 'Gyldigt velkomsttoken');
    check((new PasswordReset())->issue($userId) === null, 'Genudsendelse begrænses');
    $query = $db->prepare('SELECT token_hash, expires_at > UTC_TIMESTAMP() AS valid, expires_at <= UTC_TIMESTAMP() + INTERVAL 1 HOUR AS hour_limit FROM password_resets WHERE user_id = :id');
    $query->execute(['id' => $userId]);
    $reset = $query->fetch();
    check($reset['token_hash'] === hash('sha256', $token) && $reset['token_hash'] !== $token && $reset['valid'] && $reset['hour_limit'], 'Kun hash gemt; én times gyldighed');
    (new User())->updateClient($userId, $companyId, ['name' => 'Nyt navn', 'email' => 'nyt@example.test', 'active' => 0]);
    (new PasswordReset())->invalidate($userId);
    $updated = (new User())->find($userId);
    check((int) $updated['session_version'] > (int) $user['session_version'] && !$updated['active'], 'Redigering lukker sessioner og deaktiverer');
    check(!(new PasswordReset())->valid($token), 'Redigering ugyldiggør velkomsttoken');
    $admin = (new User())->find(1);
    $_SESSION = ['user_id' => 1, 'session_version' => (int) $admin['session_version'], 'preview_company_id' => 2];
    check(Auth::user()['role'] === 'admin' && Auth::isPreviewing(), 'Reel adminrolle bevares i preview');
    check(Auth::companyId() === 2, 'Preview har kundekontekst');
    check((int) (new CompanyResource())->findOwned('files', 4)['company_id'] === 2, 'Preview filtrerer ressource efter kunden');
    check(Auth::clientUser()['name'] === 'Mikkel', 'Preview bruger kundens navn');
    unset($_SESSION['preview_company_id']);
    check(!Auth::isPreviewing() && Auth::user()['role'] === 'admin', 'Preview kan afsluttes uden rolleskift');
    $db->rollBack();
    echo $checks . " fase 2-tjek bestået (rullet tilbage).\n";
} catch (Throwable $error) {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    throw $error;
}
