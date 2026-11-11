<?php
declare(strict_types=1);
namespace App\Models;
use App\Core\Database;
final class MonthlyReport
{
    public function latest(int $companyId): ?array
    {
        $q=Database::connection()->prepare('SELECT id,month FROM monthly_reports WHERE company_id=:company_id AND published=1 ORDER BY month DESC LIMIT 1');
        $q->execute(['company_id'=>$companyId]);return $q->fetch()?:null;
    }
    public function listing(int $companyId, bool $published = true): array
    {
        $q=Database::connection()->prepare('SELECT * FROM monthly_reports WHERE company_id=:company_id'.($published?' AND published=1':'').' ORDER BY month DESC');
        $q->execute(['company_id'=>$companyId]); return $q->fetchAll();
    }
    public function month(int $companyId, string $month, bool $published = true): ?array
    {
        $q=Database::connection()->prepare('SELECT * FROM monthly_reports WHERE company_id=:company_id AND month=:month'.($published?' AND published=1':''));
        $q->execute(['company_id'=>$companyId,'month'=>$month.'-01']);return $q->fetch()?:null;
    }
    public function topPosts(int $companyId, int $reportId): array
    {
        $q=Database::connection()->prepare('SELECT p.*,t.rank FROM report_top_posts t JOIN posts p ON p.id=t.post_id AND p.company_id=t.company_id WHERE t.company_id=:company_id AND t.report_id=:report_id ORDER BY t.rank');
        $q->execute(['company_id'=>$companyId,'report_id'=>$reportId]);return $q->fetchAll();
    }
    public function image(int $companyId, array $post): ?int
    {
        $q=Database::connection()->prepare("SELECT f.id FROM files f WHERE f.company_id=:company_id AND f.mime IN ('image/jpeg','image/png','image/webp','image/gif') AND (f.id=:grid OR EXISTS(SELECT 1 FROM post_files pf WHERE pf.file_id=f.id AND pf.company_id=f.company_id AND pf.post_id=:post_id)) ORDER BY (f.id=:preferred) DESC,f.id");
        $q->execute(['company_id'=>$companyId,'grid'=>$post['grid_file_id'],'post_id'=>$post['id'],'preferred'=>$post['grid_file_id']]);
        foreach($q->fetchAll() as $file){if((new File())->clientVisible((int)$file['id'],$companyId)){return (int)$file['id'];}}return null;
    }
    public function exposesImage(int $companyId, int $fileId): bool
    {
        $q=Database::connection()->prepare('SELECT p.* FROM report_top_posts t JOIN monthly_reports r ON r.id=t.report_id AND r.company_id=t.company_id JOIN posts p ON p.id=t.post_id AND p.company_id=t.company_id WHERE r.company_id=:company_id AND r.published=1');
        $q->execute(['company_id'=>$companyId]);foreach($q->fetchAll() as $post){if($this->image($companyId,$post)===$fileId){return true;}}return false;
    }
}
