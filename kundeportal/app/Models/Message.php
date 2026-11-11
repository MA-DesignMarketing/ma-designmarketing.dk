<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Message
{
    public function unreadForClient(int $companyId): int
    {
        $query = Database::connection()->prepare("SELECT COUNT(*) FROM messages m JOIN users u ON u.id = m.user_id WHERE m.company_id = :company_id AND u.role = 'admin' AND m.read_by_client_at IS NULL");
        $query->execute(['company_id' => $companyId]);
        return (int) $query->fetchColumn();
    }
}
