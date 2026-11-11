<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class LoginAttempt
{
    public function lock(string $email, string $ip): array
    {
        // DB-låse beskytter også mod samtidige loginforsøg. Navne er højst 64 tegn.
        $keys = ['ma_login_' . substr(hash('sha256', 'email:' . $email), 0, 50), 'ma_login_' . substr(hash('sha256', 'ip:' . $ip), 0, 50)];
        sort($keys);
        $held = [];
        try {
            foreach ($keys as $key) {
                $statement = Database::connection()->prepare('SELECT GET_LOCK(:lock_name, 5)');
                $statement->execute(['lock_name' => $key]);
                if ((int) $statement->fetchColumn() !== 1) {
                    throw new \RuntimeException('Kunne ikke låse loginforsøg.');
                }
                $held[] = $key;
            }
        } catch (\Throwable $error) {
            $this->unlock($held);
            throw $error;
        }
        return $held;
    }

    public function unlock(array $keys): void
    {
        foreach ($keys as $key) {
            $statement = Database::connection()->prepare('SELECT RELEASE_LOCK(:lock_name)');
            $statement->execute(['lock_name' => $key]);
        }
    }

    public function limited(string $email, string $ip): bool
    {
        $statement = Database::connection()->prepare('SELECT (SELECT COUNT(*) FROM login_attempts WHERE email = :email AND attempted_at > UTC_TIMESTAMP() - INTERVAL 15 MINUTE) AS email_count, (SELECT COUNT(*) FROM login_attempts WHERE ip = :ip AND attempted_at > UTC_TIMESTAMP() - INTERVAL 15 MINUTE) AS ip_count');
        $statement->execute(['email' => $email, 'ip' => $ip]);
        $counts = $statement->fetch();
        return (int) $counts['email_count'] >= 5 || (int) $counts['ip_count'] >= 5;
    }

    public function record(string $email, string $ip): void
    {
        $statement = Database::connection()->prepare('INSERT INTO login_attempts (email, ip, attempted_at) VALUES (:email, :ip, UTC_TIMESTAMP())');
        $statement->execute(['email' => $email, 'ip' => $ip]);
    }
}
