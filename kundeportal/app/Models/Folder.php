<?php
declare(strict_types=1);
namespace App\Models;
use App\Core\Database;
final class Folder
{
    public const VISIBLE='f.shared=1';
    public function find(int $id): ?array
    {
        $q=Database::connection()->prepare('SELECT * FROM folders WHERE id=:id');$q->execute(['id'=>$id]);return $q->fetch()?:null;
    }
    public function forCompany(int $companyId,bool $client=false): array
    {
        $q=Database::connection()->prepare('SELECT * FROM folders WHERE company_id=:company_id'.($client?' AND shared=1 AND drive_url IS NOT NULL':'').' ORDER BY name,id');
        $q->execute(['company_id'=>$companyId]);$rows=$q->fetchAll();
        return $client?array_values(array_filter($rows,fn(array $row):bool=>\App\Services\ContentValidation::driveUrl($row['drive_url']??''))):$rows;
    }
    public function findForCompany(int $id,int $companyId,bool $lock=false): ?array
    {
        $q=Database::connection()->prepare('SELECT * FROM folders WHERE id=:id AND company_id=:company_id'.($lock?' FOR UPDATE':''));$q->execute(['id'=>$id,'company_id'=>$companyId]);return $q->fetch()?:null;
    }
    public function isVisible(array $folder): bool {return (bool)$folder['shared']&&\App\Services\ContentValidation::driveUrl($folder['drive_url']??'');}
    public function save(int $companyId,array $values,?int $id=null): int
    {
        $data=['company_id'=>$companyId,'name'=>$values['name'],'drive_url'=>$values['drive_url'],'shared'=>$values['shared']];
        $sql=$id===null?'INSERT INTO folders(company_id,name,drive_url,shared) VALUES (:company_id,:name,:drive_url,:shared)':'UPDATE folders SET name=:name,drive_url=:drive_url,shared=:shared,version=version+1 WHERE company_id=:company_id AND id=:id';
        if($id!==null){$data['id']=$id;}$q=Database::connection()->prepare($sql);$q->execute($data);return $id??(int)Database::connection()->lastInsertId();
    }
}
