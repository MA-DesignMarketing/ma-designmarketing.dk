<?php
declare(strict_types=1);
namespace App\Models;
use App\Core\Database;
abstract class BrandItem
{
    protected const TABLE = '';
    protected const FIELDS = [];

    public function forCompany(int $companyId): array
    {
        // Tabel og kolonner kommer kun fra de tre faste modelklasser.
        $order = in_array('sort_order',static::FIELDS,true) ? 'sort_order,id' : 'id';
        $q=Database::connection()->prepare('SELECT * FROM '.static::TABLE.' WHERE company_id=:company_id ORDER BY '.$order);
        $q->execute(['company_id'=>$companyId]);
        return $q->fetchAll();
    }

    public function findForCompany(int $id,int $companyId): ?array
    {
        $q=Database::connection()->prepare('SELECT * FROM '.static::TABLE.' WHERE id=:id AND company_id=:company_id');
        $q->execute(['id'=>$id,'company_id'=>$companyId]);
        return $q->fetch() ?: null;
    }

    public function save(int $companyId,int $id,array $values): void
    {
        $data=array_intersect_key($values,array_flip(static::FIELDS));
        if($id===0){
            $q=Database::connection()->prepare('INSERT INTO '.static::TABLE.' (company_id,'.implode(',',static::FIELDS).') VALUES (:company_id,:'.implode(',:',static::FIELDS).')');
        }else{
            $sets=array_map(static fn(string $key):string=>$key.'=:'.$key,static::FIELDS);
            $q=Database::connection()->prepare('UPDATE '.static::TABLE.' SET '.implode(',',$sets).' WHERE company_id=:company_id AND id=:id');
            $data['id']=$id;
        }
        $q->execute($data+['company_id'=>$companyId]);
    }

    public function delete(int $companyId,int $id): void
    {
        $q=Database::connection()->prepare('DELETE FROM '.static::TABLE.' WHERE company_id=:company_id AND id=:id');
        $q->execute(['company_id'=>$companyId,'id'=>$id]);
    }
}
