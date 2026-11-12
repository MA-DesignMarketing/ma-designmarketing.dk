<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class File
{
    public function find(int $id): ?array
    {
        $q = Database::connection()->prepare('SELECT * FROM files WHERE id=:id');
        $q->execute(['id' => $id]);
        return $q->fetch()?:null;
    }

    public function forCompany(int $companyId): array
    {
        $q = Database::connection()->prepare('SELECT * FROM files WHERE company_id=:company_id AND folder_id IS NOT NULL ORDER BY folder_id,original_name,id');
        $q->execute(['company_id' => $companyId]);
        return $q->fetchAll();
    }

    public function onPost(int $id, int $companyId): bool
    {
        $q = Database::connection()->prepare('SELECT EXISTS(SELECT 1 FROM posts WHERE company_id=:company_id AND grid_file_id=:grid_id) OR EXISTS(SELECT 1 FROM post_files WHERE company_id=:owner AND file_id=:file_id)');
        $q->execute(['company_id' => $companyId, 'grid_id' => $id, 'owner' => $companyId, 'file_id' => $id]);
        return (bool)$q->fetchColumn();
    }

    public function forFolder(int $folderId, int $companyId): array
    {
        $query = Database::connection()->prepare('SELECT f.*, EXISTS(SELECT 1 FROM post_files pf WHERE pf.file_id=f.id AND pf.company_id=f.company_id) AS used_in_post, EXISTS(SELECT 1 FROM posts p WHERE p.grid_file_id=f.id AND p.company_id=f.company_id) AS used_as_grid FROM files f WHERE f.folder_id=:folder_id AND f.company_id=:company_id ORDER BY f.created_at DESC,f.id DESC');
        $query->execute(['folder_id' => $folderId, 'company_id' => $companyId]);
        return $query->fetchAll();
    }

    public function clientVisible(int $id, int $companyId): bool
    {
        $query = Database::connection()->prepare('SELECT fi.id FROM files fi JOIN folders f ON f.id=fi.folder_id AND f.company_id=fi.company_id LEFT JOIN shoot_plans sp ON sp.id=f.shoot_plan_id AND sp.company_id=f.company_id WHERE fi.id=:id AND fi.company_id=:company_id AND ' . Folder::VISIBLE);
        $query->execute(['id' => $id, 'company_id' => $companyId]);
        return (bool) $query->fetchColumn();
    }

    public function create(int $companyId, ?int $folderId, int $userId, array $data): int
    {
        $query = Database::connection()->prepare('INSERT INTO files (company_id,folder_id,original_name,stored_name,mime,size,uploaded_by,is_brand_asset) VALUES (:company_id,:folder_id,:original_name,:stored_name,:mime,:size,:uploaded_by,0)');
        $query->execute(['company_id' => $companyId, 'folder_id' => $folderId, 'uploaded_by' => $userId, 'original_name' => $data['original_name'], 'stored_name' => $data['stored_name'], 'mime' => $data['mime'], 'size' => $data['size']]);
        return (int) Database::connection()->lastInsertId();
    }
}
