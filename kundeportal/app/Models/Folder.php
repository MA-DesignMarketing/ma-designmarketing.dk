<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Folder
{
    public const VISIBLE = "f.shared = 1 AND (f.shoot_plan_id IS NULL OR sp.status IN ('shared','done'))";

    public function forCompany(int $companyId, bool $client = false): array
    {
        $sql = 'SELECT f.*, sp.title AS shoot_title, sp.status AS shoot_status, (SELECT COUNT(*) FROM files fi WHERE fi.folder_id=f.id AND fi.company_id=f.company_id) AS file_count FROM folders f LEFT JOIN shoot_plans sp ON sp.id=f.shoot_plan_id AND sp.company_id=f.company_id WHERE f.company_id=:company_id';
        if ($client) {
            $sql .= ' AND ' . self::VISIBLE;
        }
        $query = Database::connection()->prepare($sql . ' ORDER BY f.sort_order,f.id');
        $query->execute(['company_id' => $companyId]);
        return $query->fetchAll();
    }

    public function findForCompany(int $id, int $companyId, bool $lock = false): ?array
    {
        $sql = 'SELECT f.*, sp.title AS shoot_title, sp.status AS shoot_status FROM folders f LEFT JOIN shoot_plans sp ON sp.id=f.shoot_plan_id AND sp.company_id=f.company_id WHERE f.id=:id AND f.company_id=:company_id';
        if ($lock) {
            $sql .= ' FOR UPDATE';
        }
        $query = Database::connection()->prepare($sql);
        $query->execute(['id' => $id, 'company_id' => $companyId]);
        return $query->fetch() ?: null;
    }

    public function isVisible(array $folder): bool
    {
        return (bool) $folder['shared'] && ($folder['shoot_plan_id'] === null || in_array($folder['shoot_status'], ['shared','done'], true));
    }

    public function save(int $companyId, array $values, ?int $id = null): int
    {
        $params = ['company_id' => $companyId, 'name' => $values['name'], 'shoot_plan_id' => $values['shoot_plan_id'] === '' ? null : (int) $values['shoot_plan_id'], 'sort_order' => $values['sort_order'], 'shared' => $values['shared']];
        $sql = $id === null
            ? 'INSERT INTO folders (company_id,name,shoot_plan_id,sort_order,shared) VALUES (:company_id,:name,:shoot_plan_id,:sort_order,:shared)'
            : 'UPDATE folders SET name=:name,shoot_plan_id=:shoot_plan_id,sort_order=:sort_order,shared=:shared,version=version+1 WHERE id=:id AND company_id=:company_id';
        if ($id !== null) {
            $params['id'] = $id;
        }
        $query = Database::connection()->prepare($sql);
        $query->execute($params);
        return $id ?? (int) Database::connection()->lastInsertId();
    }
}
