<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class PostFile
{
    public function forPost(int $postId, int $companyId): array
    {
        $q = Database::connection()->prepare('SELECT f.*,pf.position FROM post_files pf JOIN files f ON f.id=pf.file_id AND f.company_id=pf.company_id WHERE pf.post_id=:post_id AND pf.company_id=:company_id ORDER BY pf.position,f.id');
        $q->execute(['post_id' => $postId, 'company_id' => $companyId]);
        return $q->fetchAll();
    }

    public function replace(int $postId, int $companyId, array $ids): void
    {
        $q = Database::connection()->prepare('DELETE FROM post_files WHERE post_id=:post_id AND company_id=:company_id');
        $q->execute(['post_id' => $postId, 'company_id' => $companyId]);
        $q = Database::connection()->prepare('INSERT INTO post_files (post_id,file_id,company_id,position) VALUES (:post_id,:file_id,:company_id,:position)');
        foreach ($ids as $position => $id) {
            $q->execute(['post_id' => $postId, 'file_id' => $id, 'company_id' => $companyId, 'position' => $position]);
        }
    }
}
