<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Comment
{
    public function forPost(int $postId, int $companyId): array
    {
        $q = Database::connection()->prepare("SELECT c.*,u.name AS user_name,u.role FROM comments c JOIN users u ON u.id=c.user_id WHERE c.company_id=:company_id AND c.subject_type='post' AND c.subject_id=:post_id ORDER BY c.created_at,c.id");
        $q->execute(['company_id' => $companyId, 'post_id' => $postId]);
        return $q->fetchAll();
    }

    public function createPost(int $postId, int $companyId, int $userId, string $body): void
    {
        $q = Database::connection()->prepare("INSERT INTO comments (company_id,subject_type,subject_id,user_id,body) VALUES (:company_id,'post',:post_id,:user_id,:body)");
        $q->execute(['company_id' => $companyId, 'post_id' => $postId, 'user_id' => $userId, 'body' => $body]);
    }

    public function forShootPlan(int $planId, int $companyId): array
    {
        $query = Database::connection()->prepare("SELECT c.*,u.name AS user_name,u.role FROM comments c JOIN users u ON u.id=c.user_id WHERE c.company_id=:company_id AND c.subject_type='shoot_plan' AND c.subject_id=:plan_id ORDER BY c.created_at,c.id");
        $query->execute(['company_id' => $companyId, 'plan_id' => $planId]);
        return $query->fetchAll();
    }

    public function createShootPlan(int $planId, int $companyId, int $userId, string $body): void
    {
        $query = Database::connection()->prepare("INSERT INTO comments (company_id,subject_type,subject_id,user_id,body) VALUES (:company_id,'shoot_plan',:plan_id,:user_id,:body)");
        $query->execute(['company_id' => $companyId, 'plan_id' => $planId, 'user_id' => $userId, 'body' => $body]);
    }
}
