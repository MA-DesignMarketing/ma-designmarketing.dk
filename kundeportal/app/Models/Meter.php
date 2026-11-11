<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Meter
{
    public function forCompany(int $companyId, bool $activeOnly = true): array
    {
        $sql = $activeOnly ? 'SELECT * FROM meters WHERE company_id = :company_id AND active = 1 ORDER BY sort_order, id' : 'SELECT * FROM meters WHERE company_id = :company_id ORDER BY sort_order, id';
        $query = Database::connection()->prepare($sql);
        $query->execute(['company_id' => $companyId]);
        return $query->fetchAll();
    }

    public function findForCompany(int $id, int $companyId): ?array
    {
        $query = Database::connection()->prepare('SELECT * FROM meters WHERE id = :id AND company_id = :company_id');
        $query->execute(['id' => $id, 'company_id' => $companyId]);
        return $query->fetch() ?: null;
    }

    public function save(int $companyId, array $values, ?int $id = null): int
    {
        $fields = ['name','unit','quantity','period','rate','source','warn_percent','sort_order','active'];
        $params = ['company_id' => $companyId];
        foreach ($fields as $field) {
            $params[$field] = $values[$field] === '' && $field === 'rate' ? null : $values[$field];
        }
        $sql = $id === null
            ? 'INSERT INTO meters (company_id, name, unit, quantity, period, rate, source, warn_percent, sort_order, active) VALUES (:company_id, :name, :unit, :quantity, :period, :rate, :source, :warn_percent, :sort_order, :active)'
            : 'UPDATE meters SET name = :name, unit = :unit, quantity = :quantity, period = :period, rate = :rate, source = :source, warn_percent = :warn_percent, sort_order = :sort_order, active = :active WHERE id = :id AND company_id = :company_id';
        if ($id !== null) {
            $params['id'] = $id;
        }
        $query = Database::connection()->prepare($sql);
        $query->execute($params);
        return $id ?? (int) Database::connection()->lastInsertId();
    }

    public function markWarned(int $id, int $companyId, string $at): void
    {
        $query = Database::connection()->prepare('UPDATE meters SET warned_at = :at WHERE id = :id AND company_id = :company_id');
        $query->execute(['at' => $at, 'id' => $id, 'company_id' => $companyId]);
    }

    public function warningCompanyIds(): array
    {
        $query = Database::connection()->prepare("SELECT DISTINCT c.id FROM companies c JOIN company_modules cm ON cm.company_id = c.id AND cm.module = 'agreement' AND cm.enabled = 1 JOIN meters m ON m.company_id = c.id AND m.active = 1 WHERE c.active = 1 ORDER BY c.id");
        $query->execute();
        return $query->fetchAll(\PDO::FETCH_COLUMN);
    }
}
