<?php
declare(strict_types=1);
namespace App\Models;
use App\Core\Database;

final class Lead
{
    public const STATUSES=['new'=>'Ny','contacted'=>'Kontaktet','offer_sent'=>'Tilbud sendt','won'=>'Vundet','lost'=>'Tabt'];
    public const CONTENT=['selv'=>'Jeg sender selv content','maanedlig'=>'Fast månedligt shoot','tilkoeb'=>'Shoot efter behov (tilkøb)'];

    public function all(string $status=''): array
    {
        $q=Database::connection()->prepare('SELECT * FROM leads'.($status!==''?' WHERE status=:status':'').' ORDER BY created_at DESC,id DESC');
        $q->execute($status!==''?['status'=>$status]:[]);return $q->fetchAll();
    }
    public function counts(): array
    {
        $q=Database::connection()->prepare('SELECT status,COUNT(*) AS amount FROM leads GROUP BY status');$q->execute();
        $counts=array_fill_keys(array_keys(self::STATUSES),0);
        foreach($q->fetchAll() as $row){$counts[$row['status']]=(int)$row['amount'];}return $counts;
    }
    public function newCount(): int
    {
        $q=Database::connection()->prepare("SELECT COUNT(*) FROM leads WHERE status='new'");$q->execute();return (int)$q->fetchColumn();
    }
    public function find(int $id,bool $lock=false): ?array
    {
        $q=Database::connection()->prepare('SELECT * FROM leads WHERE id=:id'.($lock?' FOR UPDATE':''));$q->execute(['id'=>$id]);return $q->fetch()?:null;
    }
    public function byRequest(string $requestId): ?array
    {
        $q=Database::connection()->prepare('SELECT * FROM leads WHERE source_request_id=:request_id');$q->execute(['request_id'=>$requestId]);return $q->fetch()?:null;
    }
    public function create(array $data): int
    {
        $q=Database::connection()->prepare("INSERT INTO leads(source,source_request_id,company_name,contact_name,email,phone,profile,message,posts_per_month,stories_per_month,content_option,estimated_price,internal_note,consent_at) VALUES(:source,:source_request_id,:company_name,:contact_name,:email,:phone,:profile,:message,:posts_per_month,:stories_per_month,:content_option,:estimated_price,'',:consent_at)");
        $q->execute(array_intersect_key($data,array_flip(['source','source_request_id','company_name','contact_name','email','phone','profile','message','posts_per_month','stories_per_month','content_option','estimated_price','consent_at'])));
        return (int)Database::connection()->lastInsertId();
    }
    public function update(int $id,string $status,string $note,bool $statusChanged,?int $companyId=null): void
    {
        $q=Database::connection()->prepare('UPDATE leads SET status=:status,internal_note=:note,version=version+1,updated_at=UTC_TIMESTAMP()'.($statusChanged?',status_changed_at=UTC_TIMESTAMP()':'').($companyId!==null?',company_id=:company_id':'').' WHERE id=:id');
        $values=['status'=>$status,'note'=>$note,'id'=>$id];if($companyId!==null){$values['company_id']=$companyId;}$q->execute($values);
    }
    public function delete(int $id): void
    {
        $q=Database::connection()->prepare('DELETE FROM leads WHERE id=:id');$q->execute(['id'=>$id]);
    }
    public function deleteExpired(string $cutoff): int
    {
        $q=Database::connection()->prepare("DELETE FROM leads WHERE status='lost' OR (status IN ('new','contacted') AND updated_at<=:cutoff)");
        $q->execute(['cutoff'=>$cutoff]);return $q->rowCount();
    }
}
