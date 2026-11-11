<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class CompanyModule
{
    public const LABELS = [
        'agreement' => ['Din aftale', '/aftale'], 'contact' => ['Kontakt mig', '/kontakt'],
        'brand' => ['Brand', '/brand'], 'content_plan' => ['Contentplan', '/contentplan'],
        'content' => ['Content', '/content'], 'analytics' => ['Analyse', '/analyse'],
    ];

    public function enabled(int $companyId): array
    {
        $statement = Database::connection()->prepare('SELECT module FROM company_modules WHERE company_id = :company_id AND enabled = 1');
        $statement->execute(['company_id' => $companyId]);
        return $statement->fetchAll(\PDO::FETCH_COLUMN);
    }

    public function replace(int $companyId, array $modules): void
    {
        if (\App\Services\AdminValidation::modules($modules) !== []) {
            throw new \InvalidArgumentException('Ukendt modul.');
        }
        $statement = Database::connection()->prepare('INSERT INTO company_modules (company_id, module, enabled) VALUES (:company_id, :module, :enabled) ON DUPLICATE KEY UPDATE enabled = VALUES(enabled)');
        foreach (array_keys(self::LABELS) as $module) {
            $statement->execute(['company_id' => $companyId, 'module' => $module, 'enabled' => (int) in_array($module, $modules, true)]);
        }
    }
}
