<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\{Auth,Database};
use App\Models\{Comment,Company,CompanyModule,Folder,ShootPlan};

final class ContentService
{
    private function admin(): void
    {
        if ((Auth::user()['role'] ?? '') !== 'admin' || Auth::isPreviewing()) {
            throw new \DomainException('Kun admin kan oprette og ændre content.');
        }
    }

    public function folder(int $companyId, array $data, ?int $id = null, array $image = []): int
    {
        $this->admin();
        $db = Database::connection();
        $paths=[];$uploaded=null;$folder=null;
        $db->beginTransaction();
        try {
            if (!(new Company())->find($companyId, true)) {
                throw new \DomainException('Kunden findes ikke.');
            }
            $folder = $id === null ? null : (new Folder())->findForCompany($id, $companyId, true);
            if ($id !== null && (!$folder || (int) $folder['version'] !== (int) $data['version'])) {
                throw new \DomainException('Mappen er ændret. Genindlæs siden før du gemmer.');
            }
            $saved = (new Folder())->save($companyId, $data, $id);
            $uploaded=(new PrivateAssetService())->receive($companyId,$image,'image',$paths);
            if($uploaded){$q=$db->prepare('UPDATE folders SET image_stored_name=:stored,image_mime=:mime,image_size=:size WHERE id=:id AND company_id=:company_id');$q->execute(['stored'=>$uploaded['stored_name'],'mime'=>$uploaded['mime'],'size'=>$uploaded['size'],'id'=>$saved,'company_id'=>$companyId]);}
            $db->commit();
            if($uploaded&&$folder){PrivateAssetService::remove($companyId,$folder['image_stored_name']);}
            return $saved;
        } catch (\Throwable $error) {
            $safe=false;try{if($db->inTransaction()){$db->rollBack();$safe=true;}}catch(\Throwable){}
            if($safe){foreach($paths as $path){if(is_file($path)){unlink($path);}}}throw $error;
        }
    }

    public function shootPlan(int $companyId, array $data, ?int $id = null): int
    {
        $this->admin();
        $db = Database::connection();
        $db->beginTransaction();
        try {
            if (!(new Company())->find($companyId, true)) {
                throw new \DomainException('Kunden findes ikke.');
            }
            $plan = $id === null ? null : (new ShootPlan())->findForCompany($id, $companyId, true);
            if ($id !== null && (!$plan || (int) $plan['version'] !== (int) $data['version'])) {
                throw new \DomainException('Shootplanen er ændret. Genindlæs siden før du gemmer.');
            }
            $saved = (new ShootPlan())->save($companyId, $data, $id);
            $db->commit();
            return $saved;
        } catch (\Throwable $error) {
            if ($db->inTransaction()) { $db->rollBack(); }
            throw $error;
        }
    }

    public function comment(int $companyId, int $planId, string $body): void
    {
        $user = Auth::user();
        if (!$user || Auth::isPreviewing() || ($user['role'] !== 'admin' && (int) $user['company_id'] !== $companyId)) {
            throw new \DomainException('Du kan ikke kommentere i denne visning.');
        }
        $body = trim($body);
        if ($body === '' || strlen($body) > 65535 || !preg_match('//u', $body)) {
            throw new \DomainException('Skriv en kommentar på højst 65.535 bytes.');
        }
        $db = Database::connection();
        $db->beginTransaction();
        try {
            $company = (new Company())->find($companyId, true);
            $plan = (new ShootPlan())->findForCompany($planId, $companyId, true);
            if (!$company || !$plan) { throw new \DomainException('Shootplanen findes ikke hos kunden.'); }
            if ($user['role'] === 'client' && (!$company['active'] || $plan['status'] !== 'shared' || !in_array('content', (new CompanyModule())->enabled($companyId), true))) {
                throw new \DomainException('Du kan kun kommentere en delt, aktiv shootplan.');
            }
            (new Comment())->createShootPlan($planId, $companyId, (int) $user['id'], $body);
            $db->commit();
        } catch (\Throwable $error) {
            if ($db->inTransaction()) { $db->rollBack(); }
            throw $error;
        }
    }
}
