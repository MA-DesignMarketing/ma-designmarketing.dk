<?php
declare(strict_types=1);
namespace App\Models;
use App\Core\Database;
final class Message
{
    public function unreadForClient(int $companyId): int
    {
        $q=Database::connection()->prepare("SELECT COUNT(*) FROM messages m JOIN users u ON u.id=m.user_id WHERE m.company_id=:company_id AND u.role='admin' AND m.read_by_client_at IS NULL");
        $q->execute(['company_id'=>$companyId]);return (int)$q->fetchColumn();
    }

    public function unreadForAdmin(): int
    {
        $q=Database::connection()->prepare("SELECT COUNT(*) FROM messages m JOIN users u ON u.id=m.user_id WHERE u.role='client' AND m.read_by_admin_at IS NULL");
        $q->execute();return (int)$q->fetchColumn();
    }

    public function inbox(): array
    {
        $q=Database::connection()->prepare("SELECT c.*,EXISTS(SELECT 1 FROM company_modules cm WHERE cm.company_id=c.id AND cm.module='contact' AND cm.enabled=1) AS contact_enabled,(SELECT COUNT(*) FROM messages m JOIN users u ON u.id=m.user_id WHERE m.company_id=c.id AND u.role='client' AND m.read_by_admin_at IS NULL) AS unread_count,(SELECT MAX(id) FROM messages m WHERE m.company_id=c.id) AS latest_id,(SELECT MAX(created_at) FROM messages m WHERE m.company_id=c.id) AS latest_at FROM companies c WHERE EXISTS(SELECT 1 FROM messages m WHERE m.company_id=c.id) OR EXISTS(SELECT 1 FROM company_modules cm WHERE cm.company_id=c.id AND cm.module='contact' AND cm.enabled=1) ORDER BY (unread_count>0) DESC,latest_id DESC,c.name,c.id");
        $q->execute();return $q->fetchAll();
    }

    public function page(int $companyId,?int $before=null): array
    {
        $sql='SELECT m.*,u.name AS sender_name,u.role AS sender_role,f.original_name,f.size FROM messages m JOIN users u ON u.id=m.user_id LEFT JOIN files f ON f.id=m.file_id AND f.company_id=m.company_id WHERE m.company_id=:company_id';
        $params=['company_id'=>$companyId];
        if($before!==null){$sql.=' AND m.id<:before';$params['before']=$before;}
        $q=Database::connection()->prepare($sql.' ORDER BY m.id DESC LIMIT 51');$q->execute($params);$rows=$q->fetchAll();
        $older=count($rows)>50;if($older){array_pop($rows);}
        return ['messages'=>array_reverse($rows),'older'=>$older];
    }

    public function markRead(int $companyId,string $reader,array $ids): void
    {
        if(!$ids){return;}
        $column=$reader==='admin'?'read_by_admin_at':'read_by_client_at';
        $sender=$reader==='admin'?'client':'admin';
        $q=Database::connection()->prepare('UPDATE messages m JOIN users u ON u.id=m.user_id SET m.'.$column.'=COALESCE(m.'.$column.',UTC_TIMESTAMP()) WHERE m.company_id=? AND u.role=? AND m.id IN ('.implode(',',array_fill(0,count($ids),'?')).')');
        $q->execute(array_merge([$companyId,$sender],array_map('intval',$ids)));
    }

    public function existing(int $companyId,int $userId,string $key): ?int
    {
        $q=Database::connection()->prepare('SELECT id FROM messages WHERE company_id=:company_id AND user_id=:user_id AND request_key=:request_key');
        $q->execute(['company_id'=>$companyId,'user_id'=>$userId,'request_key'=>$key]);$id=$q->fetchColumn();return $id===false?null:(int)$id;
    }

    public function create(int $companyId,int $userId,string $body,?int $fileId,string $key,string $role): int
    {
        $q=Database::connection()->prepare('INSERT INTO messages(company_id,user_id,body,file_id,request_key,read_by_admin_at,read_by_client_at) VALUES (:company_id,:user_id,:body,:file_id,:request_key,:admin_at,:client_at)');
        $q->execute(['company_id'=>$companyId,'user_id'=>$userId,'body'=>$body,'file_id'=>$fileId,'request_key'=>$key,'admin_at'=>$role==='admin'?gmdate('Y-m-d H:i:s'):null,'client_at'=>$role==='client'?gmdate('Y-m-d H:i:s'):null]);return (int)Database::connection()->lastInsertId();
    }

    public function hasAttachment(int $companyId,int $fileId): bool
    {
        $q=Database::connection()->prepare('SELECT EXISTS(SELECT 1 FROM messages WHERE company_id=:company_id AND file_id=:file_id)');
        $q->execute(['company_id'=>$companyId,'file_id'=>$fileId]);return (bool)$q->fetchColumn();
    }
}
