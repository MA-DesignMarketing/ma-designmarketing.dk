<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\{Auth, Config, Database};
use App\Models\{CompanyModule, CompanyResource, LoginAttempt, PasswordReset, User};

if (!str_contains(strtolower((string) Config::get('database')['name']), 'test')) {
    throw new RuntimeException('Kør kun mod en database med test i navnet.');
}
$db = Database::connection();
$checks = 0;
function check(bool $condition, string $label): void
{
    global $checks;
    if (!$condition) {
        throw new RuntimeException('FEJL: ' . $label);
    }
    $checks++;
}
$db->beginTransaction();
try {
    $users = new User();
    $admin = $users->byEmail('info@ma-designmarketing.dk');
    $client = $users->byEmail('kunde1@example.test');
    $other = $users->byEmail('kunde2@example.test');
    check($admin !== null && $client !== null && $other !== null, 'Seed-konti findes');
    check(password_verify('SkiftMig!2026', $admin['password_hash']), 'Seed-password');
    check(Auth::canLogin($admin) && Auth::canLogin($client) && Auth::canLogin($other), 'Roller kan logge ind');
    $inactive = $client;
    $inactive['company_active'] = 0;
    check(!Auth::canLogin($inactive), 'Inaktiv kunde afvises');
    $_SESSION = ['user_id' => (int) $client['id'], 'session_version' => (int) $client['session_version']];
    $owned = (new CompanyResource())->findOwned('companies', (int) $client['company_id']);
    check((int) $owned['id'] === 1, 'Kundekontekst fra session');
    $modules = new CompanyModule();
    check(count($modules->enabled(1)) === 6 && $modules->enabled(2) === ['agreement', 'contact'], 'Aktive moduler');
    $attempts = new LoginAttempt();
    $email = 'security-test@example.test';
    $ip = '192.0.2.99';
    $locks = $attempts->lock($email, $ip);
    try {
        check(!$attempts->limited($email, $ip), 'Første loginforsøg tilladt');
        for ($i = 0; $i < 5; $i++) {
            $attempts->record($email, $ip);
        }
        check($attempts->limited($email, '192.0.2.100'), 'E-mail begrænset på anden IP');
        check($attempts->limited('another@example.test', $ip), 'IP begrænset med anden e-mail');
        $db->prepare('UPDATE login_attempts SET attempted_at = UTC_TIMESTAMP() - INTERVAL 16 MINUTE WHERE email = :email')->execute(['email' => $email]);
        check(!$attempts->limited($email, $ip), 'Grænse udløber efter 15 minutter');
    } finally {
        $attempts->unlock($locks);
    }
    // Cross-tenant FK skal afvise filen, selv hvis et senere kodested overser et tjek.
    try {
        $db->prepare('INSERT INTO post_files (post_id, file_id, company_id, position) VALUES (1, 4, 1, 9)')->execute();
        check(false, 'Fil fra anden virksomhed skal afvises');
    } catch (PDOException $error) {
        check($error->getCode() === '23000', 'Cross-tenant fil afvist af FK');
    }
    check((new PasswordReset())->valid(str_repeat('a', 64)) === false, 'Ukendt token afvist');
    check((new PasswordReset())->valid('../invalid') === false, 'Ugyldigt tokenformat afvist');
    $token = bin2hex(random_bytes(32));
    $statement = $db->prepare('INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (:id, :hash, UTC_TIMESTAMP() + INTERVAL 1 HOUR)');
    $statement->execute(['id' => $client['id'], 'hash' => hash('sha256', $token)]);
    check((new PasswordReset())->valid($token), 'Gyldigt resetlink accepteres');
    $db->prepare('UPDATE password_resets SET expires_at = UTC_TIMESTAMP() - INTERVAL 1 SECOND WHERE token_hash = :hash')->execute(['hash' => hash('sha256', $token)]);
    check(!(new PasswordReset())->valid($token), 'Udløbet resetlink afvist');
    $users->setPassword((int) $client['id'], 'EnAndenKode!2026');
    $changed = $users->find((int) $client['id']);
    check(password_verify('EnAndenKode!2026', $changed['password_hash']) && (int) $changed['must_change_password'] === 0, 'Ny kode hashes og fjerner førstegangskrav');
    check((int) $changed['session_version'] === (int) $client['session_version'] + 1, 'Gamle sessioner ugyldiggøres');
    $db->rollBack();
    echo $checks . " databasetjek bestået (rullet tilbage).\n";
} catch (Throwable $error) {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    throw $error;
}
