<?php
declare(strict_types=1);
namespace App\Services;
use App\Core\{Auth,Database};
use App\Models\{BrandProfile,Company,BrandFile};
final class BrandBookService
{
    public function save(int $companyId,string $section,int $id,array $values,array $upload): void
    {
        if((Auth::user()['role']??'')!=='admin'||Auth::isPreviewing()){throw new \DomainException('Kun admin kan redigere brandet.');}
        $db=Database::connection();$paths=[];$db->beginTransaction();
        try{
            if(!(new Company())->find($companyId,true)){throw new \DomainException('Kunden findes ikke.');}
            $profiles=new BrandProfile();$profile=$profiles->forCompany($companyId);
            if(!preg_match('/^[0-9]{1,10}$/D',$values['version']??'')||(int)$values['version']!==(int)($profile['version']??0)){throw new \DomainException('Brandet er ændret. Genindlæs siden, før du gemmer.');}
            if(!$profile){$profiles->create($companyId);}
            if(isset(BrandBook::PROFILE_SECTIONS[$section])){
                $data=[];foreach(BrandBook::PROFILE_SECTIONS[$section] as $key=>$label){$data[$key]=BrandBook::text($values[$key]??'');}
                if($section==='audience'){$data['audience_details']=$this->details($values);}
                $sets=implode(',',array_map(static fn($key)=>$key.'=:'.$key,array_keys($data)));
                $q=$db->prepare('UPDATE brand_profiles SET '.$sets.' WHERE company_id=:company_id');$q->execute($data+['company_id'=>$companyId]);
            }else{
                if(!isset(BrandBook::GROUPS[$section])){throw new \DomainException('Vælg en gyldig sektion.');}
                $model=BrandBook::model($section);$old=$id?$model->findForCompany($id,$companyId):null;
                if($id&&!$old){throw new \DomainException('Indholdet findes ikke hos denne kunde.');}
                if(($values['action']??'save')==='delete'){
                    if(!$id){throw new \DomainException('Vælg indhold at slette.');}
                    if($section==='pillars'){
                        $q=$db->prepare('SELECT EXISTS(SELECT 1 FROM posts WHERE company_id=:c1 AND pillar_id=:p1) OR EXISTS(SELECT 1 FROM hashtag_sets WHERE company_id=:c2 AND pillar_id=:p2)');$q->execute(['c1'=>$companyId,'p1'=>$id,'c2'=>$companyId,'p2'=>$id]);
                        if($q->fetchColumn()){throw new \DomainException('Pillaren bruges på opslag eller hashtags. Flyt tilknytningerne først.');}
                    }
                    $model->delete($companyId,$id);
                }else{
                    $rows=$model->forCompany($companyId);$limit=['colors'=>6,'fonts'=>4,'moodboard'=>5,'personas'=>2][$section]??null;
                    if(!$id&&$limit!==null&&count($rows)>=$limit){throw new \DomainException('Der kan højst være '.$limit.' i denne liste.');}
                    $data=['name'=>BrandBook::text($values['name']??'',180),'description'=>BrandBook::text($values['description']??'')];
                    if($data['name']===''){throw new \DomainException('Skriv et navn.');}
                    $sort=$values['sort_order']??'0';if(!preg_match('/^-?[0-9]{1,9}$/D',$sort)){throw new \DomainException('Rækkefølge skal være et helt tal.');}$data['sort_order']=(int)$sort;
                    if(in_array($section,['colors','pillars'],true)){$data['color']=BrandBook::hex($values['color']??'');}
                    if($section==='pillars'){$data['examples']=BrandBook::text($values['examples']??'');}
                    if($section==='fonts'){$data['google_family']=BrandBook::text($values['google_family']??'',100);if($data['google_family']!==''&&!preg_match('/^[A-Za-z][A-Za-z0-9 ]{0,99}$/D',$data['google_family'])){throw new \DomainException('Google Fonts-navnet må kun indeholde bogstaver, tal og mellemrum.');}}
                    if($section==='competitors'){
                        foreach(['strengths','weaknesses'] as $key){$data[$key]=BrandBook::text($values[$key]??'');}
                        $data['url']=BrandBook::link(BrandBook::text($values['url']??'',2000));$data['featured']=($values['featured']??'')==='1'?1:0;
                        if($data['featured']&&count(array_filter($rows,static fn($row)=>(int)$row['id']!==$id&&(bool)$row['featured']))>=2){throw new \DomainException('Højst to konkurrenter kan være fremhævet.');}
                    }
                    if($section==='hashtag_sets'){
                        $data['hashtags']=BrandBook::text($values['hashtags']??'');$pillar=$values['pillar_id']??'';
                        if($pillar!==''&&(!ctype_digit($pillar)||!BrandBook::model('pillars')->findForCompany((int)$pillar,$companyId))){throw new \DomainException('Vælg en pillar fra denne kunde.');}$data['pillar_id']=$pillar===''?null:(int)$pillar;
                    }
                    if(in_array($section,['moodboard','personas','materials'],true)){
                        $data['file_id']=$old['file_id']??null;
                        if(($values['remove_image']??'')==='1'){$data['file_id']=null;}
                        $new=(new BrandUploadService())->store($companyId,$upload,$section!=='materials',$paths);if($new!==null){$data['file_id']=$new;}
                        if($section==='personas'){$data['details']=$this->details($values);}
                        if($section==='moodboard'&&!$data['file_id']){throw new \DomainException('Vælg et moodboard-billede.');}
                        if($section==='materials'){$data['url']=BrandBook::link(BrandBook::text($values['url']??'',2000));if($data['url']===''&&!$data['file_id']){throw new \DomainException('Tilføj et link eller en fil til materialet.');}if($data['url']!==''&&$data['file_id']){throw new \DomainException('Vælg enten et link eller en fil. Fjern den eksisterende fil for at bruge et link.');}}
                    }
                    $model->save($companyId,$id,$data);
                }
            }
            $profiles->advance($companyId);$db->commit();
        }catch(\Throwable $error){if($db->inTransaction()){$db->rollBack();foreach($paths as $path){if(is_file($path)){unlink($path);}}}throw $error;}
    }
    private function details(array $values): string
    {
        $details=[];foreach(BrandBook::audienceKeys() as $key){$details[$key]=BrandBook::text($values['audience_'.$key]??'',4000);}return json_encode($details,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);
    }
}
