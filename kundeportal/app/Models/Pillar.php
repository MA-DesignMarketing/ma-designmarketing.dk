<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Pillar extends BrandItem
{
    protected const TABLE = 'pillars';
    protected const FIELDS = ['name','description','color','examples','sort_order'];
    public function forCompany(int $companyId): array
    {
        $q = Database::connection()->prepare('SELECT * FROM pillars WHERE company_id=:company_id ORDER BY sort_order,id');
        $q->execute(['company_id' => $companyId]);
        return $q->fetchAll();
    }

    public function distribution(int $companyId, array $period): array
    {
        $q = Database::connection()->prepare("SELECT p.pillar_id,pi.name,pi.color,SUM(p.type <> 'story') AS posts_count,SUM(p.type = 'story') AS stories_count FROM posts p LEFT JOIN pillars pi ON pi.id=p.pillar_id AND pi.company_id=p.company_id WHERE p.company_id=:company_id AND p.publish_at>=:start AND p.publish_at<:end GROUP BY p.pillar_id,pi.name,pi.color ORDER BY pi.name");
        $q->execute(['company_id' => $companyId, 'start' => $period['utc_start'], 'end' => $period['utc_end']]);
        return $q->fetchAll();
    }
}
