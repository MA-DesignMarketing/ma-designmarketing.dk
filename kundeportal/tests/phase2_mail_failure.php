<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\{Config, Database};
use App\Models\User;
use App\Services\ClientUserService;

if (!str_contains(strtolower((string) Config::get('database')['name']), 'test') || ini_get('sendmail_path') !== '/usr/bin/false') {
    throw new RuntimeException('Kun isoleret testdatabase og -d sendmail_path=/usr/bin/false.');
}
$email = 'mail-failure-' . bin2hex(random_bytes(6)) . '@example.test';
$result = (new ClientUserService())->create(1, ['name' => 'Test af mailfejl', 'email' => $email, 'active' => 1]);
$user = (new User())->find($result['id']);
if ($result['mail_status'] !== 'failed' || !$user || $user['email'] !== $email) {
    throw new RuntimeException('Brugeren blev ikke gemt korrekt ved mailfejl.');
}
$query = Database::connection()->prepare('SELECT COUNT(*) FROM password_resets WHERE user_id = :id AND used_at IS NULL');
$query->execute(['id' => $result['id']]);
if ((int) $query->fetchColumn() !== 1) {
    throw new RuntimeException('Den fejlede mail efterlod et inkonsistent tokenflow.');
}
echo "Mailfejl bestået: bruger og token er gemt, og afsendelsen meldes fejlet. Kun fiktiv testdata er oprettet.\n";
