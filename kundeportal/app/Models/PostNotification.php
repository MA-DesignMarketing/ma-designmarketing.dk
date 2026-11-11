<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\{Config, Database};

final class PostNotification
{
    public function queue(array $post, string $event, string $email): void
    {
        $q = Database::connection()->prepare('INSERT INTO post_notifications (post_id,company_id,version,event,post_title,recipient_email) VALUES (:post_id,:company_id,:version,:event,:title,:email)');
        $q->execute(['post_id' => $post['id'], 'company_id' => $post['company_id'], 'version' => $post['version'], 'event' => $event, 'title' => $post['title'], 'email' => $email]);
    }

    public function pending(?int $companyId = null): array
    {
        $sql = 'SELECT n.* FROM post_notifications n JOIN companies c ON c.id=n.company_id WHERE n.sent_at IS NULL AND c.active=1 AND (n.last_attempt_at IS NULL OR n.last_attempt_at<=UTC_TIMESTAMP()-INTERVAL 15 MINUTE)';
        $params = [];
        if ($companyId !== null) {
            $sql .= ' AND n.company_id=:company_id';
            $params['company_id'] = $companyId;
        }
        $sql .= " AND (n.event <> 'awaiting_approval' OR EXISTS(SELECT 1 FROM posts p JOIN companies owner ON owner.id=p.company_id JOIN company_modules cm ON cm.company_id=p.company_id AND cm.module='content_plan' AND cm.enabled=1 WHERE owner.approval_enabled=1 AND p.id=n.post_id AND p.company_id=n.company_id AND p.version=n.version AND p.status='awaiting_approval'))";
        $q = Database::connection()->prepare($sql . ' ORDER BY n.id');
        $q->execute($params);
        return $q->fetchAll();
    }

    public function claim(int $id): ?array
    {
        $q = Database::connection()->prepare('SELECT GET_LOCK(:name,0)');
        $q->execute(['name' => 'ma_post_mail_' . $id]);
        if ((int)$q->fetchColumn() !== 1) {
            return null;
        }
        $q = Database::connection()->prepare("SELECT n.*,owner.contact_email AS current_client_email FROM post_notifications n JOIN companies owner ON owner.id=n.company_id WHERE owner.active=1 AND n.id=:id AND n.sent_at IS NULL AND (n.last_attempt_at IS NULL OR n.last_attempt_at<=UTC_TIMESTAMP()-INTERVAL 15 MINUTE) AND (n.event <> 'awaiting_approval' OR (owner.approval_enabled=1 AND EXISTS(SELECT 1 FROM company_modules cm WHERE cm.company_id=n.company_id AND cm.module='content_plan' AND cm.enabled=1) AND EXISTS(SELECT 1 FROM posts p WHERE p.id=n.post_id AND p.company_id=n.company_id AND p.version=n.version AND p.status='awaiting_approval')))");
        $q->execute(['id' => $id]);
        $row = $q->fetch();
        if (!$row) {
            $this->unlock($id);
            return null;
        }
        $row['recipient_email'] = $row['event'] === 'awaiting_approval'?$row['current_client_email']:(string)Config::get('admin_email');
        $q = Database::connection()->prepare('UPDATE post_notifications SET last_attempt_at=UTC_TIMESTAMP(),recipient_email=:email WHERE id=:id');
        $q->execute(['id' => $id, 'email' => $row['recipient_email']]);
        return $row;
    }

    public function sent(int $id): void
    {
        $q = Database::connection()->prepare('UPDATE post_notifications SET sent_at=UTC_TIMESTAMP() WHERE id=:id');
        $q->execute(['id' => $id]);
    }

    public function unlock(int $id): void
    {
        $q = Database::connection()->prepare('SELECT RELEASE_LOCK(:name)');
        $q->execute(['name' => 'ma_post_mail_' . $id]);
    }
}
