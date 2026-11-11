<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class TimeEntry
{
    public function forMeter(int $meterId, int $companyId, ?string $start, ?string $end): array
    {
        $sql = 'SELECT t.* FROM time_entries t JOIN meters m ON m.id = t.meter_id WHERE t.meter_id = :meter_id AND m.company_id = :company_id';
        $params = ['meter_id' => $meterId, 'company_id' => $companyId];
        if ($start !== null) {
            $sql .= ' AND t.entry_date >= :start AND t.entry_date < :end';
            $params += ['start' => $start, 'end' => $end];
        }
        $query = Database::connection()->prepare($sql . ' ORDER BY t.entry_date DESC, t.id DESC');
        $query->execute($params);
        return $query->fetchAll();
    }

    public function total(int $meterId, int $companyId, ?string $start, ?string $end): string
    {
        $sql = 'SELECT COALESCE(SUM(t.amount), 0) FROM time_entries t JOIN meters m ON m.id = t.meter_id WHERE t.meter_id = :meter_id AND m.company_id = :company_id';
        $params = ['meter_id' => $meterId, 'company_id' => $companyId];
        if ($start !== null) {
            $sql .= ' AND t.entry_date >= :start AND t.entry_date < :end';
            $params += ['start' => $start, 'end' => $end];
        }
        $query = Database::connection()->prepare($sql);
        $query->execute($params);
        return (string) $query->fetchColumn();
    }

    public function findForCompany(int $id, int $companyId): ?array
    {
        $query = Database::connection()->prepare('SELECT t.* FROM time_entries t JOIN meters m ON m.id = t.meter_id WHERE t.id = :id AND m.company_id = :company_id');
        $query->execute(['id' => $id, 'company_id' => $companyId]);
        return $query->fetch() ?: null;
    }

    public function save(int $companyId, array $values, int $adminId, ?int $id = null): void
    {
        $params = ['meter_id' => $values['meter_id'], 'entry_date' => $values['entry_date'], 'description' => $values['description'], 'amount' => $values['amount'], 'company_id' => $companyId];
        if ($id === null) {
            $params['created_by'] = $adminId;
            $sql = "INSERT INTO time_entries (meter_id, entry_date, description, amount, created_by) SELECT m.id, :entry_date, :description, :amount, :created_by FROM meters m WHERE m.id = :meter_id AND m.company_id = :company_id AND m.source = 'manual'";
        } else {
            $params['id'] = $id;
            $sql = "UPDATE time_entries t JOIN meters old_meter ON old_meter.id = t.meter_id JOIN meters target ON target.id = :meter_id AND target.company_id = old_meter.company_id AND target.source = 'manual' SET t.meter_id = target.id, t.entry_date = :entry_date, t.description = :description, t.amount = :amount WHERE t.id = :id AND old_meter.company_id = :company_id";
        }
        $query = Database::connection()->prepare($sql);
        $query->execute($params);
    }

    public function delete(int $id, int $companyId): void
    {
        $query = Database::connection()->prepare('DELETE t FROM time_entries t JOIN meters m ON m.id = t.meter_id WHERE t.id = :id AND m.company_id = :company_id');
        $query->execute(['id' => $id, 'company_id' => $companyId]);
    }
}
