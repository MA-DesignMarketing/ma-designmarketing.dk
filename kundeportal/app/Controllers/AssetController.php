<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Core\{Auth,Request,Response};
use App\Models\{Company,CompanyModule,Folder};
use App\Services\PrivateAssetService;
final class AssetController
{
    public function contract(Request $request,string $id): void
    {
        if((Auth::user()['role']??'')!=='admin'||Auth::isPreviewing()){Response::error(403);}
        if(!ctype_digit($id)||strlen($id)>18){Response::error(404);}
        $company=(new Company())->find((int)$id);
        if(!$company||!$company['contract_stored_name']){Response::error(404);}
        $this->stream((int)$id,$company['contract_stored_name'],'application/pdf',$company['contract_original_name']);
    }

    public function folderImage(Request $request,string $id): void
    {
        if(!ctype_digit($id)||strlen($id)>18){Response::error(404);}
        $admin=(Auth::user()['role']??'')==='admin'&&!Auth::isPreviewing();
        if($admin){$folder=(new Folder())->find((int)$id);}else{
            $folder=(new Folder())->findForCompany((int)$id,Auth::companyId());
            if(!$folder||!(new Folder())->isVisible($folder)||!in_array('content',(new CompanyModule())->enabled(Auth::companyId()),true)){Response::error(404);}
        }
        if(!$folder||!$folder['image_stored_name']||!in_array($folder['image_mime'],['image/jpeg','image/png','image/webp'],true)){Response::error(404);}
        $this->stream((int)$folder['company_id'],$folder['image_stored_name'],$folder['image_mime'],'Mappebillede');
    }

    private function stream(int $companyId,string $stored,string $mime,string $name): never
    {
        $path=PrivateAssetService::path($companyId,$stored);
        if(!$path||!in_array($mime,['application/pdf','image/jpeg','image/png','image/webp'],true)||(new \finfo(FILEINFO_MIME_TYPE))->file($path)!==$mime){Response::error(404);}
        header('Content-Type: '.$mime);header('Content-Length: '.filesize($path));
        header("Content-Disposition: ".($mime==='application/pdf'?'attachment':'inline')."; filename*=UTF-8''".rawurlencode($name));
        session_write_close();readfile($path);exit;
    }
}
