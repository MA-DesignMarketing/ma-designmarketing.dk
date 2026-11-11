<?php
declare(strict_types=1);
namespace App\Controllers\Client;
use App\Core\{Auth,Request,View};
use App\Middleware\RequireModule;
use App\Models\{BrandProfile,CompanyModule,CompanyResource,File};
use App\Services\BrandService;
final class BrandController
{
    public function show(Request $request): void
    {
        (new RequireModule('brand'))->handle($request);
        $id=Auth::companyId();$groups=[];$service=new BrandService();
        foreach(BrandService::GROUPS as $kind=>$label){$groups[$kind]=$service->model($kind)->forCompany($id);}
        $files=array_filter((new File())->forCompany($id),fn(array $file):bool=>(bool)$file['is_brand_asset']&&(new File())->clientVisible((int)$file['id'],$id));
        View::render('client/brand',['title'=>'Dit brand','user'=>Auth::clientUser(),'company'=>(new CompanyResource())->findOwned('companies',$id),'modules'=>(new CompanyModule())->enabled($id),'profile'=>(new BrandProfile())->forCompany($id),'groups'=>$groups,'files'=>$files],'client');
    }
}
