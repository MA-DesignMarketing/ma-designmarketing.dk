<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class PasswordReset
{
    public function issue(int $userId): ?string
    {
        $db = Database::connection();
        $ownsTransaction = !$db->inTransaction();
        if ($ownsTransaction) {
            $db->beginTransaction();
        }
        try {
            $lock = $db->prepare('SELECT id FROM users WHERE id = :id FOR UPDATE');
            $lock->execute(['id' => $userId]);
            // Begræns mailbombning til én ny mail pr. kvarter pr. konto.
            $recent = $db->prepare('SELECT id FROM password_resets WHERE user_id = :id AND created_at > UTC_TIMESTAMP() - INTERVAL 15 MINUTE LIMIT 1');
            $recent->execute(['id' => $userId]);
            if ($recent->fetch()) {
                if ($ownsTransaction) {
                    $db->commit();
                }
                return null;
            }
            $invalidate = $db->prepare('UPDATE password_resets SET used_at = UTC_TIMESTAMP() WHERE user_id = :id AND used_at IS NULL');
            $invalidate->execute(['id' => $userId]);
            $token = bin2hex(random_bytes(32));
            $statement = $db->prepare('INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (:id, :hash, UTC_TIMESTAMP() + INTERVAL 1 HOUR)');
            $statement->execute(['id' => $userId, 'hash' => hash('sha256', $token)]);
            if ($ownsTransaction) {
                $db->commit();
            }
            return $token;
        } catch (\Throwable $error) {
            if ($ownsTransaction && $db->inTransaction()) {
                $db->rollBack();
            }
            throw $error;
        }
    }

    public function valid(string $token): bool
    {
        if (!preg_match('/^[a-f0-9]{64}$/D', $token)) {
            return false;
        }
        $statement = Database::connection()->prepare('SELECT id FROM password_resets WHERE token_hash = :hash AND used_at IS NULL AND expires_at > UTC_TIMESTAMP()');
        $statement->execute(['hash' => hash('sha256', $token)]);
        return (bool) $statement->fetch();
    }

    public function consume(string $token, string $password): bool
    {
        if (!preg_match('/^[a-f0-9]{64}$/D', $token)) {
            return false;
        }
        $db = Database::connection();
        $db->beginTransaction();
        try {
            // Samme låserækkefølge som issue(): bruger før tokens.
            $lookup = $db->prepare('SELECT user_id FROM password_resets WHERE token_hash = :hash');
            $lookup->execute(['hash' => hash('sha256', $token)]);
            $userId = $lookup->fetchColumn();
            if (!$userId) {
                $db->rollBack();
                return false;
            }
            $lock = $db->prepare('SELECT u.*, c.active AS company_active FROM users u LEFT JOIN companies c ON c.id = u.company_id WHERE u.id = :id FOR UPDATE');
            $lock->execute(['id' => $userId]);
            $user = $lock->fetch();
            $statement = $db->prepare('SELECT id FROM password_resets WHERE token_hash = :hash AND used_at IS NULL AND expires_at > UTC_TIMESTAMP() FOR UPDATE');
            $statement->execute(['hash' => hash('sha256', $token)]);
            if (!$statement->fetch() || !$user || !\App\Core\Auth::canLogin($user)) {
                $db->rollBack();
                return false;
            }
            (new User())->setPassword((int) $userId, $password);
            $update = $db->prepare('UPDATE password_resets SET used_at = UTC_TIMESTAMP() WHERE user_id = :id AND used_at IS NULL');
            $update->execute(['id' => $userId]);
            $db->commit();
            return true;
        } catch (\Throwable $error) {
            $db->rollBack();
            throw $error;
        }
    }

    public function invalidate(int $userId): void
    {
        $statement = Database::connection()->prepare('UPDATE password_resets SET used_at = UTC_TIMESTAMP() WHERE user_id = :id AND used_at IS NULL');
        $statement->execute(['id' => $userId]);
    }
}
