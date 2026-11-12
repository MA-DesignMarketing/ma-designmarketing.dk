<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Post
{
    public function acrossCompanies(array $period,array $companyIds): array
    {
        if(!$companyIds){return [];}
        $placeholders = implode(',', array_fill(0, count($companyIds), '?'));
        $q = Database::connection()->prepare("SELECT p.*,c.name AS company_name,c.color AS company_color,
            CASE WHEN f.mime LIKE 'image/%' THEN f.id ELSE NULL END AS grid_file_id
            FROM posts p JOIN companies c ON c.id=p.company_id
            LEFT JOIN files f ON f.id=p.grid_file_id AND f.company_id=p.company_id
            WHERE p.publish_at>=? AND p.publish_at<? AND p.company_id IN ($placeholders)
            ORDER BY p.publish_at,p.id");
        $q->execute(array_merge([$period['utc_start'],$period['utc_end']],$companyIds));return $q->fetchAll();
    }

    public function publishedCount(int $companyId, bool $stories, ?string $start, ?string $end): int
    {
        $sql = "SELECT COUNT(*) FROM posts WHERE company_id = :company_id AND status = 'published' AND " . ($stories ? "type = 'story'" : "type <> 'story'");
        $params = ['company_id' => $companyId];
        if ($start !== null) {
            $sql .= ' AND publish_at >= :start AND publish_at < :end';
            $params += ['start' => $start, 'end' => $end];
        }
        $query = Database::connection()->prepare($sql);
        $query->execute($params);
        return (int) $query->fetchColumn();
    }

    public function awaitingCount(int $companyId): int
    {
        $query = Database::connection()->prepare("SELECT COUNT(*) FROM posts WHERE company_id = :company_id AND status = 'awaiting_approval'");
        $query->execute(['company_id' => $companyId]);
        return (int) $query->fetchColumn();
    }

    public function next(int $companyId, string $now): ?array
    {
        $query = Database::connection()->prepare("SELECT id, title, publish_at, type FROM posts WHERE company_id = :company_id AND status IN ('approved', 'scheduled') AND publish_at >= :now ORDER BY publish_at, id LIMIT 1");
        $query->execute(['company_id' => $companyId, 'now' => $now]);
        return $query->fetch() ?: null;
    }
    public const TYPES = ['post' => 'Opslag', 'carousel' => 'Carousel', 'reel' => 'Reel', 'long_reel' => 'Long Reel', 'story' => 'Story'];
    public const STATUSES = ['idea' => 'Idé', 'in_progress' => 'Under udarbejdelse', 'awaiting_approval' => 'Til godkendelse', 'approved' => 'Godkendt', 'changes_requested' => 'Ændring ønsket', 'scheduled' => 'Planlagt', 'published' => 'Udgivet'];
    public function findForCompany(int $id, int $companyId, bool $lock = false): ?array
    {
        $sql = 'SELECT * FROM posts WHERE id = :id AND company_id = :company_id';
        if ($lock) {
            $sql .= ' FOR UPDATE';
        }
        $q = Database::connection()->prepare($sql);
        $q->execute(['id' => $id, 'company_id' => $companyId]);
        return $q->fetch()?:null;
    }

    public function inMonth(int $companyId, array $period, bool $grid = false, bool $lock = false): array
    {
        $sql = 'SELECT * FROM posts WHERE company_id = :company_id AND publish_at >= :start AND publish_at < :end';
        if ($grid) {
            $sql .= " AND type <> 'story'";
        }
        $sql .= $grid?' ORDER BY publish_at DESC, id DESC':' ORDER BY publish_at, id';
        if ($lock) {
            $sql .= ' FOR UPDATE';
        }
        $q = Database::connection()->prepare($sql);
        $q->execute(['company_id' => $companyId, 'start' => $period['utc_start'], 'end' => $period['utc_end']]);
        return $q->fetchAll();
    }

    public function profileGrid(int $companyId): array
    {
        $q=Database::connection()->prepare("SELECT * FROM posts WHERE company_id=:company_id AND type<>'story' ORDER BY (publish_at IS NULL),publish_at DESC,id DESC");
        $q->execute(['company_id'=>$companyId]);return $q->fetchAll();
    }

    public function undated(int $companyId): array
    {
        $q = Database::connection()->prepare('SELECT * FROM posts WHERE company_id = :company_id AND publish_at IS NULL ORDER BY id DESC');
        $q->execute(['company_id' => $companyId]);
        return $q->fetchAll();
    }

    public function awaiting(int $companyId): array
    {
        $q = Database::connection()->prepare("SELECT * FROM posts WHERE company_id = :company_id AND status = 'awaiting_approval' ORDER BY publish_at, id");
        $q->execute(['company_id' => $companyId]);
        return $q->fetchAll();
    }

    public function save(int $companyId, array $data, ?int $id = null): int
    {
        $params = ['company_id' => $companyId];
        foreach (['title', 'pillar_id', 'type', 'publish_at', 'caption', 'hashtags', 'status', 'grid_file_id', 'approved_by', 'approved_at', 'auto_approved'] as $field) {
            $params[$field] = $data[$field];
        }
        $sql = $id === null ? 'INSERT INTO posts (company_id,title,pillar_id,type,publish_at,caption,hashtags,status,grid_file_id,approved_by,approved_at,auto_approved) VALUES (:company_id,:title,:pillar_id,:type,:publish_at,:caption,:hashtags,:status,:grid_file_id,:approved_by,:approved_at,:auto_approved)' : 'UPDATE posts SET title=:title,pillar_id=:pillar_id,type=:type,publish_at=:publish_at,caption=:caption,hashtags=:hashtags,status=:status,grid_file_id=:grid_file_id,approved_by=:approved_by,approved_at=:approved_at,auto_approved=:auto_approved,version=version+1 WHERE id=:id AND company_id=:company_id';
        if ($id !== null) {
            $params['id'] = $id;
        }
        $q = Database::connection()->prepare($sql);
        $q->execute($params);
        return $id??(int)Database::connection()->lastInsertId();
    }

    public function status(int $id, int $companyId, string $status, ?int $userId, bool $automatic, string $now): void
    {
        $approved = $status === 'approved';
        $q = Database::connection()->prepare('UPDATE posts SET status=:status,approved_by=:user_id,approved_at=:approved_at,auto_approved=:automatic,version=version+1 WHERE id=:id AND company_id=:company_id');
        $q->execute(['status' => $status, 'user_id' => $approved?$userId:null, 'approved_at' => $approved?$now:null, 'automatic' => (int)($approved && $automatic), 'id' => $id, 'company_id' => $companyId]);
    }

    public function autoCandidates(int $companyId, string $deadline): array
    {
        $q = Database::connection()->prepare("SELECT id FROM posts WHERE company_id=:company_id AND status='awaiting_approval' AND publish_at < :deadline ORDER BY id");
        $q->execute(['company_id' => $companyId, 'deadline' => $deadline]);
        return $q->fetchAll(\PDO::FETCH_COLUMN);
    }

    public function reviewDashboard(): array
    {
        $q = Database::connection()->prepare("SELECT p.id,p.company_id,p.title,p.status,p.publish_at,c.name AS company_name FROM posts p JOIN companies c ON c.id=p.company_id WHERE c.active=1 AND p.status IN ('awaiting_approval','changes_requested') ORDER BY p.publish_at,p.id");
        $q->execute();
        return $q->fetchAll();
    }

}
