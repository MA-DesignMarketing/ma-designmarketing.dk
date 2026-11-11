<?php
declare(strict_types=1);
namespace App\Controllers\Admin;
use App\Core\{FormState,Request,Response,Session};
use App\Models\{BrandProfile,CompanyModule,File};
use App\Services\BrandService;
final class BrandController extends AdminController
{
    public function edit(Request $request,string $id): void
    {
        $company=$this->company($id);
        $profile=(new BrandProfile())->forCompany((int)$id)??array_fill_keys(array_keys(BrandProfile::FIELDS),'')+['version'=>0];
        $groups=[];$service=new BrandService();
        foreach(BrandService::GROUPS as $kind=>$label){$groups[$kind]=$service->model($kind)->forCompany((int)$id);}
        $state=FormState::pull('brand:'.$id,[]);
        $files=(new File())->forCompany((int)$id);
        foreach($files as &$file){$file['visible']=(new File())->clientVisible((int)$file['id'],(int)$id);}unset($file);
        $this->render('companies/brand',$state+['title'=>'Brand','company'=>$company,'tab'=>'brand','profile'=>$profile,'groups'=>$groups,'files'=>$files,'enabled'=>in_array('brand',(new CompanyModule())->enabled((int)$id),true)]);
    }

    public function update(Request $request,string $id,string $section): void
    {
        $this->company($id);
        if(!in_array($section,['profile','assets',...array_keys(BrandService::GROUPS)],true)){Response::error(404);}
        $itemId=$request->input('item_id','0');
        if(!ctype_digit($itemId)||strlen($itemId)>18){Response::error(404);}
        if(!in_array($request->input('action','save'),['save','delete'],true)){Response::error(404);}
        $values=[];
        foreach(array_merge(array_keys(BrandProfile::FIELDS),['version','name','description','sort_order','color','hashtags','pillar_id','is_brand_asset']) as $field){$values[$field]=$request->input($field);}
        $values['section']=$section;$values['item_id']=$itemId;
        try{
            (new BrandService())->save((int)$id,$section,(int)$itemId,$values,$request->input('action')==='delete');
            Session::flash('Brandet er opdateret. Kunden ser ændringerne, når Brand-modulet er slået til.');
        }catch(\DomainException $error){FormState::save('brand:'.$id,$values,[$error->getMessage()]);}
        Response::redirect('/admin/kunder/'.$id.'/brand');
    }
}
