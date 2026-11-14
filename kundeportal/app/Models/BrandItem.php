<?php
declare(strict_types=1);
namespace App\Models;
use App\Core\Database;
abstract class BrandItem
{
    protected const TABLE = '';
    protected const FIELDS = [];

    protected function table(): string { return static::TABLE; }
    protected function fields(): array { return static::FIELDS; }

    public function forCompany(int $companyId): array
    {
        // Tabel og kolonner kommer kun fra modellernes faste tilladelseslister.
        $order = in_array('sort_order',$this->fields(),true) ? 'sort_order,id' : 'id';
        $q=Database::connection()->prepare('SELECT * FROM '.$this->table().' WHERE company_id=:company_id ORDER BY '.$order);
        $q->execute(['company_id'=>$companyId]);
        return $q->fetchAll();
    }

    public function findForCompany(int $id,int $companyId): ?array
    {
        $q=Database::connection()->prepare('SELECT * FROM '.$this->table().' WHERE id=:id AND company_id=:company_id');
        $q->execute(['id'=>$id,'company_id'=>$companyId]);
        return $q->fetch() ?: null;
    }

    public function save(int $companyId,int $id,array $values): void
    {
        // Bevar nye brandfelter, når et ældre kald kun opdaterer de oprindelige felter.
        $defaults=array_fill_keys($this->fields(),'');
        $defaults=array_replace($defaults,array_intersect_key(['sort_order'=>0,'file_id'=>null,'pillar_id'=>null],$defaults));
        $existing=$id?$this->findForCompany($id,$companyId):[];
        $data=array_intersect_key($values+($existing??[])+$defaults,array_flip($this->fields()));
        if($id===0){
            $q=Database::connection()->prepare('INSERT INTO '.$this->table().' (company_id,'.implode(',',$this->fields()).') VALUES (:company_id,:'.implode(',:',$this->fields()).')');
        }else{
            $sets=array_map(static fn(string $key):string=>$key.'=:'.$key,$this->fields());
            $q=Database::connection()->prepare('UPDATE '.$this->table().' SET '.implode(',',$sets).' WHERE company_id=:company_id AND id=:id');
            $data['id']=$id;
        }
        $q->execute($data+['company_id'=>$companyId]);
    }

    public function delete(int $companyId,int $id): void
    {
        $q=Database::connection()->prepare('DELETE FROM '.$this->table().' WHERE company_id=:company_id AND id=:id');
        $q->execute(['company_id'=>$companyId,'id'=>$id]);
    }
}
