<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class ShootPlan
{
    public const STATUSES = ['draft' => 'Kladde', 'shared' => 'Delt med kunden', 'done' => 'Afsluttet'];

    public function forCompany(int $companyId, bool $client = false): array
    {
        $sql = 'SELECT * FROM shoot_plans WHERE company_id=:company_id';
        if ($client) {
            $sql .= " AND status IN ('shared','done')";
        }
        $query = Database::connection()->prepare($sql . ' ORDER BY (shoot_date IS NULL),shoot_date DESC,id DESC');
        $query->execute(['company_id' => $companyId]);
        return $query->fetchAll();
    }

    public function findForCompany(int $id, int $companyId, bool $lock = false): ?array
    {
        $query = Database::connection()->prepare('SELECT * FROM shoot_plans WHERE id=:id AND company_id=:company_id' . ($lock ? ' FOR UPDATE' : ''));
        $query->execute(['id' => $id, 'company_id' => $companyId]);
        return $query->fetch() ?: null;
    }

    public function save(int $companyId, array $values, ?int $id = null): int
    {
        $params = ['company_id' => $companyId];
        foreach (['title','shoot_date','location','description','checklist','status'] as $field) {
            $params[$field] = $values[$field];
        }
        $sql = $id === null
            ? 'INSERT INTO shoot_plans (company_id,title,shoot_date,location,description,checklist,status) VALUES (:company_id,:title,:shoot_date,:location,:description,:checklist,:status)'
            : 'UPDATE shoot_plans SET title=:title,shoot_date=:shoot_date,location=:location,description=:description,checklist=:checklist,status=:status,version=version+1 WHERE id=:id AND company_id=:company_id';
        if ($id !== null) {
            $params['id'] = $id;
        }
        $query = Database::connection()->prepare($sql);
        $query->execute($params);
        return $id ?? (int) Database::connection()->lastInsertId();
    }

    public function upcoming(): array
    {
        $query = Database::connection()->prepare("SELECT s.*,c.name AS company_name FROM shoot_plans s JOIN companies c ON c.id=s.company_id WHERE c.active=1 AND s.status<>'done' AND s.shoot_date>=UTC_TIMESTAMP() ORDER BY s.shoot_date,s.id LIMIT 10");
        $query->execute();
        return $query->fetchAll();
    }
}
