<?php
declare(strict_types=1);
namespace App\Models;
use App\Core\Database;
final class BrandProfile
{
    public const FIELDS = ['brand_analysis'=>'Brandanalyse', 'competitor_analysis'=>'Konkurrentanalyse', 'target_audience'=>'Målgruppe', 'tone_of_voice'=>'Tone of voice', 'dos'=>'Gør', 'donts'=>'Gør ikke'];

    public function forCompany(int $companyId): ?array
    {
        $q = Database::connection()->prepare('SELECT * FROM brand_profiles WHERE company_id=:company_id');
        $q->execute(['company_id'=>$companyId]);
        return $q->fetch() ?: null;
    }

    public function create(int $companyId): void
    {
        $q = Database::connection()->prepare("INSERT INTO brand_profiles (company_id,brand_analysis,competitor_analysis,target_audience,tone_of_voice,dos,donts) VALUES (:company_id,'','','','','','')");
        $q->execute(['company_id'=>$companyId]);
    }

    public function update(int $companyId, array $values): void
    {
        $q = Database::connection()->prepare('UPDATE brand_profiles SET brand_analysis=:brand_analysis,competitor_analysis=:competitor_analysis,target_audience=:target_audience,tone_of_voice=:tone_of_voice,dos=:dos,donts=:donts WHERE company_id=:company_id');
        $q->execute(array_intersect_key($values,self::FIELDS)+['company_id'=>$companyId]);
    }

    public function advance(int $companyId): void
    {
        $q = Database::connection()->prepare('UPDATE brand_profiles SET version=version+1 WHERE company_id=:company_id');
        $q->execute(['company_id'=>$companyId]);
    }
}
