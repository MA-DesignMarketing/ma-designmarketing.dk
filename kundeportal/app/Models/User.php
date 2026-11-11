<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class User
{
    public function byEmail(string $email): ?array
    {
        $statement = Database::connection()->prepare('SELECT u.*, c.active AS company_active FROM users u LEFT JOIN companies c ON c.id = u.company_id WHERE u.email = :email LIMIT 1');
        $statement->execute(['email' => $email]);
        return $statement->fetch() ?: null;
    }

    public function find(int $id): ?array
    {
        $statement = Database::connection()->prepare('SELECT u.*, c.active AS company_active FROM users u LEFT JOIN companies c ON c.id = u.company_id WHERE u.id = :id');
        $statement->execute(['id' => $id]);
        return $statement->fetch() ?: null;
    }

    public function loggedIn(int $id): void
    {
        $statement = Database::connection()->prepare('UPDATE users SET last_login_at = UTC_TIMESTAMP() WHERE id = :id');
        $statement->execute(['id' => $id]);
    }

    public function setPassword(int $id, string $password): void
    {
        $statement = Database::connection()->prepare('UPDATE users SET password_hash = :hash, must_change_password = 0, session_version = session_version + 1 WHERE id = :id');
        $statement->execute(['hash' => password_hash($password, PASSWORD_DEFAULT), 'id' => $id]);
    }

    public function forCompany(int $companyId): array
    {
        $statement = Database::connection()->prepare("SELECT id, company_id, name, email, active, must_change_password, last_login_at FROM users WHERE company_id = :company_id AND role = 'client' ORDER BY id");
        $statement->execute(['company_id' => $companyId]);
        return $statement->fetchAll();
    }

    public function clientForCompany(int $id, int $companyId, bool $lock = false): ?array
    {
        $sql = "SELECT id, company_id, name, email, active, must_change_password FROM users WHERE id = :id AND company_id = :company_id AND role = 'client'";
        if ($lock) {
            $sql .= ' FOR UPDATE';
        }
        $statement = Database::connection()->prepare($sql);
        $statement->execute(['id' => $id, 'company_id' => $companyId]);
        return $statement->fetch() ?: null;
    }

    public function createClient(int $companyId, array $data): int
    {
        // Tilfældig, ukendt kode: kunden får kun et engangslink, aldrig en fælles kode.
        $hash = password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT);
        $statement = Database::connection()->prepare("INSERT INTO users (company_id, role, name, email, password_hash, active, must_change_password) VALUES (:company_id, 'client', :name, :email, :hash, :active, 1)");
        $statement->execute(['company_id' => $companyId, 'name' => $data['name'], 'email' => $data['email'], 'hash' => $hash, 'active' => $data['active']]);
        return (int) Database::connection()->lastInsertId();
    }

    public function updateClient(int $id, int $companyId, array $data): void
    {
        $statement = Database::connection()->prepare("UPDATE users SET name = :name, email = :email, active = :active, session_version = session_version + 1 WHERE id = :id AND company_id = :company_id AND role = 'client'");
        $statement->execute(['id' => $id, 'company_id' => $companyId, 'name' => $data['name'], 'email' => $data['email'], 'active' => $data['active']]);
    }
}
