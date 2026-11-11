<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require dirname(__DIR__).'/app/bootstrap.php';
use App\Core\{Config,Database};
use App\Models\{BrandProfile,Company,File,HashtagSet,Persona,Pillar};
use App\Services\BrandService;
if(!str_contains(strtolower(Config::get('database')['name']),'test')){throw new RuntimeException('Kun isoleret testdatabase.');}
$checks=0;
function check(bool $ok,string $label):void{global $checks;if(!$ok){throw new RuntimeException($label);}$checks++;}
function rejected(callable $fn,string $label):void{try{$fn();}catch(DomainException){check(true,$label);return;}check(false,$label);}
$db=Database::connection();$service=new BrandService();
$company=(new Company())->create(['name'=>'Fase 7-test','cvr'=>'','contact_email'=>'brand@example.test','active'=>1,'approval_enabled'=>0,'auto_approve_hours'=>'']);
function version():string{global $company;return (string)((new BrandProfile())->forCompany($company)['version']??0);}
function save(string $kind,int $id,array $data,bool $delete=false):void{global $service,$company;$service->save($company,$kind,$id,$data+['version'=>version()],$delete);}
try{
 $profile=array_fill_keys(array_keys(BrandProfile::FIELDS),"Tekst <script>test</script>\nNy linje");
 save('profile',0,$profile);check((new BrandProfile())->forCompany($company)['brand_analysis']===$profile['brand_analysis'],'Brandprofil gemt uden HTML-eksekvering');
 rejected(fn()=>$service->save($company,'profile',0,$profile+['version'=>'0']),'Forældet version');
 rejected(fn()=>save('profile',0,array_replace($profile,['dos'=>str_repeat('a',65536)])),'TEXT-grænse');
 rejected(fn()=>save('profile',0,array_replace($profile,['dos'=>[]])),'Array som tekst');
 rejected(fn()=>save('profile',0,array_replace($profile,['dos'=>"\xff"])),'Ugyldig UTF-8');
 rejected(fn()=>save('ukendt',0,[]),'Model-allowlist');
 $person=['name'=>'Persona <b>Anna</b>','description'=>'Beskrivelse','sort_order'=>'2'];
 save('personas',0,$person);$persona=(new Persona())->forCompany($company)[0];
 check($persona['name']===$person['name'],'Persona oprettet');
 check((new Persona())->findForCompany((int)$persona['id'],1)===null,'Persona-ejerskab');
 save('personas',(int)$persona['id'],array_replace($person,['name'=>'Opdateret']));
 check((new Persona())->findForCompany((int)$persona['id'],$company)['name']==='Opdateret','Persona redigeret');
 foreach(['','1.5','2147483648'] as $bad){rejected(fn()=>save('personas',0,array_replace($person,['sort_order'=>$bad])),'Ugyldig rækkefølge');}
 rejected(fn()=>save('personas',0,array_replace($person,['name'=>str_repeat('ø',181)])),'Navnegrænse');
 save('personas',0,array_replace($person,['name'=>str_repeat('ø',180)]));check(count((new Persona())->forCompany($company))===2,'180 Unicode-tegn tilladt');
 $pillar=['name'=>'Viden','description'=>'Råd','color'=>'#FEA77A','sort_order'=>'0'];
 rejected(fn()=>save('pillars',0,array_replace($pillar,['color'=>'red;bad'])),'Ugyldig farve');
 save('pillars',0,$pillar);$p=(new Pillar())->forCompany($company)[0];
 check($p['color']==='#FEA77A','Pillar gemt');
 rejected(fn()=>save('pillars',1,$pillar),'Fremmed pillar kan ikke redigeres');
 rejected(fn()=>save('pillars',1,[],true),'Fremmed pillar kan ikke slettes');
 $tags=['name'=>'Faglighed','hashtags'=>'#design #viden','pillar_id'=>(string)$p['id']];
 rejected(fn()=>save('hashtag_sets',0,array_replace($tags,['pillar_id'=>'1'])),'Fremmed pillar på hashtags');
 save('hashtag_sets',0,$tags);$h=(new HashtagSet())->forCompany($company)[0];
 check((int)$h['pillar_id']===(int)$p['id'],'Hashtags koblet til egen pillar');
 rejected(fn()=>save('pillars',(int)$p['id'],[],true),'Pillar med hashtag-kobling bevares');
 save('hashtag_sets',(int)$h['id'],array_replace($tags,['pillar_id'=>'']));
 check((new HashtagSet())->forCompany($company)[0]['pillar_id']===null,'Hashtags uden pillar');
 save('pillars',(int)$p['id'],[],true);check((new Pillar())->forCompany($company)===[],'Ubrugt pillar slettet');
 $q=$db->prepare('INSERT INTO folders(company_id,name,shared) VALUES (:company_id,:name,0)');$q->execute(['company_id'=>$company,'name'=>'Privat brand']);$folder=(int)$db->lastInsertId();
 $file=(new File())->create($company,$folder,1,['original_name'=>'Logo.png','stored_name'=>str_repeat('a',32).'.png','mime'=>'image/png','size'=>100]);
 save('assets',$file,['is_brand_asset'=>'1']);check((bool)(new File())->find($file)['is_brand_asset'],'Fil markeret som brandmateriale');
 check(!(new File())->clientVisible($file,$company),'Brandmarkering deler ikke privat mappe');
 rejected(fn()=>save('assets',1,['is_brand_asset'=>'1']),'Anden kundes brandfil afvises');
 check((bool)(new File())->find($file)['is_brand_asset'],'Fejl ruller ikke andre filer om');
 save('assets',$file,['is_brand_asset'=>'0']);check(!(bool)(new File())->find($file)['is_brand_asset'],'Markering fjernet');
 save('hashtag_sets',(int)$h['id'],[],true);check((new HashtagSet())->forCompany($company)===[],'Hashtag-sæt slettet');
 save('personas',(int)$persona['id'],[],true);check((new Persona())->findForCompany((int)$persona['id'],$company)===null,'Persona slettet');
 echo "$checks fase 7-domænetjek bestået.\n";
}finally{
 foreach(['files','folders','hashtag_sets','pillars','personas','brand_profiles'] as $table){$q=$db->prepare('DELETE FROM '.$table.' WHERE company_id=:id');$q->execute(['id'=>$company]);}
 $q=$db->prepare('DELETE FROM companies WHERE id=:id');$q->execute(['id'=>$company]);
}
