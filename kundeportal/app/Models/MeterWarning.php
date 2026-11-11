<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class MeterWarning
{
    public function lock(int $meterId): bool
    {
        $query = Database::connection()->prepare('SELECT GET_LOCK(:name, 0)');
        $query->execute(['name' => 'ma_meter_' . hash('sha1', (string) $meterId)]);
        return (int) $query->fetchColumn() === 1;
    }

    public function unlock(int $meterId): void
    {
        $query = Database::connection()->prepare('SELECT RELEASE_LOCK(:name)');
        $query->execute(['name' => 'ma_meter_' . hash('sha1', (string) $meterId)]);
    }

    public function getOrCreate(int $meterId, int $companyId, string $period): array
    {
        $query = Database::connection()->prepare('INSERT INTO meter_warnings (meter_id, company_id, period_key) VALUES (:meter_id, :company_id, :period) ON DUPLICATE KEY UPDATE meter_id = VALUES(meter_id)');
        $params = ['meter_id' => $meterId, 'company_id' => $companyId, 'period' => $period];
        $query->execute($params);
        $query = Database::connection()->prepare('SELECT * FROM meter_warnings WHERE meter_id = :meter_id AND company_id = :company_id AND period_key = :period');
        $query->execute($params);
        return $query->fetch();
    }

    public function attempted(int $id, string $now): void
    {
        $query = Database::connection()->prepare('UPDATE meter_warnings SET last_attempt_at = :now WHERE id = :id');
        $query->execute(['now' => $now, 'id' => $id]);
    }

    public function delivered(int $id, string $role, string $now): void
    {
        $sql = match ($role) {
            'client' => 'UPDATE meter_warnings SET client_sent_at = :now WHERE id = :id',
            'admin' => 'UPDATE meter_warnings SET admin_sent_at = :now WHERE id = :id',
            default => throw new \InvalidArgumentException('Ukendt modtagerrolle.'),
        };
        $query = Database::connection()->prepare($sql);
        $query->execute(['now' => $now, 'id' => $id]);
    }
}
