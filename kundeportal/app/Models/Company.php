<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Company
{
    public function all(): array
    {
        $statement = Database::connection()->prepare("SELECT c.*, (SELECT COUNT(*) FROM users u WHERE u.company_id = c.id AND u.role = 'client') AS user_count FROM companies c ORDER BY c.active DESC, c.name, c.id");
        $statement->execute();
        return $statement->fetchAll();
    }

    public function find(int $id, bool $lock = false): ?array
    {
        $sql = $lock ? 'SELECT * FROM companies WHERE id = :id FOR UPDATE' : 'SELECT * FROM companies WHERE id = :id';
        $statement = Database::connection()->prepare($sql);
        $statement->execute(['id' => $id]);
        return $statement->fetch() ?: null;
    }

    public function create(array $data): int
    {
        $statement = Database::connection()->prepare('INSERT INTO companies (name, cvr, contact_email, approval_enabled, auto_approve_hours, active) VALUES (:name, :cvr, :contact_email, :approval_enabled, :auto_approve_hours, :active)');
        $statement->execute($this->values($data));
        return (int) Database::connection()->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        $statement = Database::connection()->prepare('UPDATE companies SET name = :name, cvr = :cvr, contact_email = :contact_email, approval_enabled = :approval_enabled, auto_approve_hours = :auto_approve_hours, active = :active WHERE id = :id');
        $statement->execute($this->values($data) + ['id' => $id]);
    }

    private function values(array $data): array
    {
        return [
            'name' => $data['name'], 'cvr' => $data['cvr'] === '' ? null : $data['cvr'],
            'contact_email' => $data['contact_email'], 'approval_enabled' => $data['approval_enabled'],
            'auto_approve_hours' => $data['auto_approve_hours'] === '' ? null : (int) $data['auto_approve_hours'],
            'active' => $data['active'],
        ];
    }
}
