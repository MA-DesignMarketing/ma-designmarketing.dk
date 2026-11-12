<?php
declare(strict_types=1);
namespace App\Models;
use App\Core\{Config,Database};
final class MessageNotification
{
    public function queue(int $companyId,int $messageId,string $recipientRole): void
    {
        $q=Database::connection()->prepare('INSERT INTO message_notifications(message_id,company_id,recipient_role) VALUES (:message_id,:company_id,:role)');
        $q->execute(['message_id'=>$messageId,'company_id'=>$companyId,'role'=>$recipientRole]);
    }

    public function pending(?int $companyId): array
    {
        $sql="SELECT n.message_id FROM message_notifications n JOIN companies c ON c.id=n.company_id JOIN company_modules cm ON cm.company_id=c.id AND cm.module='contact' AND cm.enabled=1 WHERE c.active=1 AND n.sent_at IS NULL AND (n.last_attempt_at IS NULL OR n.last_attempt_at<=UTC_TIMESTAMP()-INTERVAL 15 MINUTE)";
        $params=[];if($companyId!==null){$sql.=' AND n.company_id=:company_id';$params['company_id']=$companyId;}
        $q=Database::connection()->prepare($sql.' ORDER BY n.message_id LIMIT 100');$q->execute($params);return $q->fetchAll();
    }

    public function claim(int $id): ?array
    {
        $q=Database::connection()->prepare('SELECT GET_LOCK(:name,0)');$q->execute(['name'=>'ma_message_mail_'.$id]);if((int)$q->fetchColumn()!==1){return null;}
        $q=Database::connection()->prepare("SELECT n.*,c.name AS company_name,c.contact_email FROM message_notifications n JOIN companies c ON c.id=n.company_id JOIN company_modules cm ON cm.company_id=c.id AND cm.module='contact' AND cm.enabled=1 WHERE c.active=1 AND n.message_id=:id AND n.sent_at IS NULL AND (n.last_attempt_at IS NULL OR n.last_attempt_at<=UTC_TIMESTAMP()-INTERVAL 15 MINUTE)");
        $q->execute(['id'=>$id]);$row=$q->fetch();if(!$row){$this->unlock($id);return null;}
        $row['recipient_email']=$row['recipient_role']==='admin'?(string)Config::get('admin_email'):$row['contact_email'];
        $q=Database::connection()->prepare('UPDATE message_notifications SET last_attempt_at=UTC_TIMESTAMP() WHERE message_id=:id');$q->execute(['id'=>$id]);return $row;
    }

    public function sent(int $id): void
    {
        $q=Database::connection()->prepare('UPDATE message_notifications SET sent_at=UTC_TIMESTAMP() WHERE message_id=:id');$q->execute(['id'=>$id]);
    }

    public function unlock(int $id): void
    {
        $q=Database::connection()->prepare('SELECT RELEASE_LOCK(:name)');$q->execute(['name'=>'ma_message_mail_'.$id]);
    }
}
