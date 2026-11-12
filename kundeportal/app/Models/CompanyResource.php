<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Response;

final class CompanyResource
{
    // Tabel- og nøglevalg kommer kun fra denne interne liste, aldrig fra requesten.
    private const TABLES = [
        'companies' => 'id', 'agreements' => 'company_id', 'meters' => 'company_id',
        'brand_profiles' => 'company_id', 'personas' => 'company_id', 'pillars' => 'company_id',
        'hashtag_sets' => 'company_id', 'posts' => 'company_id', 'folders' => 'company_id',
        'files' => 'company_id', 'shoot_plans' => 'company_id', 'comments' => 'company_id',
        'messages' => 'company_id', 'monthly_reports' => 'company_id',
    ];

    public function findOwned(string $table, int $id): array
    {
        if (!isset(self::TABLES[$table])) {
            throw new \InvalidArgumentException('Ukendt kundetabel.');
        }
        $ownerKey = self::TABLES[$table];
        $primaryKey = $table === 'brand_profiles' ? 'company_id' : 'id';
        $columns = $table === 'companies' ? Company::CLIENT_COLUMNS : '*';
        $statement = Database::connection()->prepare("SELECT {$columns} FROM {$table} WHERE {$primaryKey} = :id AND {$ownerKey} = :company_id");
        $statement->execute(['id' => $id, 'company_id' => Auth::companyId()]);
        $resource = $statement->fetch();
        if (!$resource) {
            Response::error(404);
        }
        return $resource;
    }
}
