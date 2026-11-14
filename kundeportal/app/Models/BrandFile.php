<?php
declare(strict_types=1);
namespace App\Models;
use App\Core\Database;
final class BrandFile
{
    public function find(int $id,?int $companyId=null): ?array
    {
        $q=Database::connection()->prepare('SELECT * FROM brand_files WHERE id=:id'.($companyId===null?'':' AND company_id=:company_id'));
        $q->execute($companyId===null?['id'=>$id]:['id'=>$id,'company_id'=>$companyId]);return $q->fetch()?:null;
    }
    public function create(int $companyId,array $file): int
    {
        $q=Database::connection()->prepare('INSERT INTO brand_files (company_id,original_name,stored_name,mime,size) VALUES (:company_id,:original_name,:stored_name,:mime,:size)');
        $q->execute($file+['company_id'=>$companyId]);return (int)Database::connection()->lastInsertId();
    }
    public function isLinked(int $id,int $companyId): bool
    {
        $q=Database::connection()->prepare('SELECT EXISTS(SELECT 1 FROM moodboard_images WHERE company_id=:c1 AND file_id=:f1) OR EXISTS(SELECT 1 FROM personas WHERE company_id=:c2 AND file_id=:f2) OR EXISTS(SELECT 1 FROM brand_materials WHERE company_id=:c3 AND file_id=:f3)');
        $q->execute(['c1'=>$companyId,'f1'=>$id,'c2'=>$companyId,'f2'=>$id,'c3'=>$companyId,'f3'=>$id]);return (bool)$q->fetchColumn();
    }
}
