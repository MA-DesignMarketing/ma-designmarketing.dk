<?php
declare(strict_types=1);
namespace App\Controllers\Admin;
use App\Core\{FormState,Request,Response,Session};
use App\Models\CompanyModule;
use App\Services\{BrandBook,BrandBookService};
final class BrandController extends AdminController
{
    public function edit(Request $request,string $id): void
    {
        $company=$this->company($id);
        $this->render('companies/brand',FormState::pull('brand:'.$id,[])+BrandBook::data((int)$id)+['title'=>'Dit brand','company'=>$company,'tab'=>'brand','brandPage'=>true,'enabled'=>in_array('brand',(new CompanyModule())->enabled((int)$id),true)]);
    }
    public function update(Request $request,string $id,string $section): void
    {
        $this->company($id);
        if(!isset(BrandBook::GROUPS[$section])&&!isset(BrandBook::PROFILE_SECTIONS[$section])){Response::error(404);}
        $itemId=$request->input('item_id','0');if(!ctype_digit($itemId)||strlen($itemId)>18){Response::error(404);}
        if(!in_array($request->input('action','save'),['save','delete'],true)){Response::error(404);}
        $fields=['version','action','name','description','sort_order','color','google_family','strengths','weaknesses','url','featured','hashtags','pillar_id','examples','remove_image','visual_intro','brand_analysis','competitor_analysis','target_audience','tone_of_voice','dos','donts'];
        $values=[];foreach([...$fields,...array_map(static fn($key)=>'audience_'.$key,BrandBook::audienceKeys())] as $field){$values[$field]=$request->input($field);}
        $values['section']=$section;$values['item_id']=$itemId;
        try{(new BrandBookService())->save((int)$id,$section,(int)$itemId,$values,$request->uploads('brand_file'));Session::flash('Gemt');}
        catch(\DomainException $error){FormState::save('brand:'.$id,$values,[$error->getMessage().' Vælg eventuelle uploadfiler igen.']);}
        Response::redirect('/admin/kunder/'.$id.'/brand#brand-'.$section);
    }
}
