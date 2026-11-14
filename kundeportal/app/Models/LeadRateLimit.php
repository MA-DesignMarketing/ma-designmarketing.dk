<?php
declare(strict_types=1);
namespace App\Models;
use App\Core\Database;
final class LeadRateLimit
{
    public function lock(): array
    {
        $q=Database::connection()->prepare('SELECT requests_json FROM lead_rate_limits WHERE id=1 FOR UPDATE');$q->execute();$value=$q->fetchColumn();
        if($value===false){throw new \RuntimeException('Rate-opsætningen mangler.');}
        return json_decode($value,true,512,JSON_THROW_ON_ERROR);
    }
    public function save(array $requests): void
    {
        $q=Database::connection()->prepare('UPDATE lead_rate_limits SET requests_json=:requests WHERE id=1');$q->execute(['requests'=>json_encode(array_values($requests),JSON_THROW_ON_ERROR)]);
    }
}
