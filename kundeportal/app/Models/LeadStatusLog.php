<?php
declare(strict_types=1);
namespace App\Models;
use App\Core\Database;
final class LeadStatusLog
{
    public function add(int $id,string $status): void
    {
        $q=Database::connection()->prepare('INSERT INTO lead_status_log(lead_id,status,changed_at) VALUES(:id,:status,UTC_TIMESTAMP())');$q->execute(['id'=>$id,'status'=>$status]);
    }
    public function forLead(int $id): array
    {
        $q=Database::connection()->prepare('SELECT status,changed_at FROM lead_status_log WHERE lead_id=:id ORDER BY changed_at,id');$q->execute(['id'=>$id]);return $q->fetchAll();
    }
}
