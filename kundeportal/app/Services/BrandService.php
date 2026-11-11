<?php
declare(strict_types=1);
namespace App\Services;
use App\Core\Database;
use App\Models\{BrandProfile,Company,File,HashtagSet,Persona,Pillar};
final class BrandService
{
    public const GROUPS = ['personas'=>'Personaer','pillars'=>'Content pillars','hashtag_sets'=>'Hashtag-sæt'];

    public function model(string $kind): Persona|Pillar|HashtagSet
    {
        return match($kind){
            'personas'=>new Persona(), 'pillars'=>new Pillar(), 'hashtag_sets'=>new HashtagSet(),
            default=>throw new \DomainException('Vælg en gyldig del af brandet.'),
        };
    }

    public function save(int $companyId,string $section,int $id,array $values,bool $delete=false): void
    {
        $version=$values['version']??'';
        if(!is_string($version)||!preg_match('/^[0-9]{1,10}$/D',$version)){
            throw new \DomainException('Genindlæs siden og prøv igen.');
        }
        $db=Database::connection();
        $db->beginTransaction();
        try{
            // Samme kundelås anvendes af de øvrige adminfunktioner.
            if(!(new Company())->find($companyId,true)){throw new \DomainException('Kunden findes ikke.');}
            $profiles=new BrandProfile();
            $profile=$profiles->forCompany($companyId);
            if((int)$version!==($profile?(int)$profile['version']:0)){
                throw new \DomainException('Brandet er ændret siden du åbnede siden. Genindlæs siden før du fortsætter.');
            }
            if(!$profile){$profiles->create($companyId);}
            if($section==='profile'){
                foreach(BrandProfile::FIELDS as $field=>$label){$this->text($values[$field]??null,$label);}
                $profiles->update($companyId,$values);
            }elseif($section==='assets'){
                $marked=$values['is_brand_asset']??'';
                if(!in_array($marked,['0','1'],true)){throw new \DomainException('Vælg om filen er brandmateriale.');}
                $file=(new File())->find($id);
                if(!$file||(int)$file['company_id']!==$companyId){throw new \DomainException('Brandmateriale skal tilhøre denne kunde.');}
                $q=$db->prepare('UPDATE files SET is_brand_asset=:marked WHERE company_id=:company_id AND id=:id');
                $q->execute(['marked'=>$marked,'company_id'=>$companyId,'id'=>$id]);
            }else{
                $model=$this->model($section);
                if($id!==0&&!$model->findForCompany($id,$companyId)){throw new \DomainException('Indholdet findes ikke hos denne kunde.');}
                if($delete){
                    if($id===0){throw new \DomainException('Vælg indhold at slette.');}
                    if($section==='pillars'&&$this->pillarUsed($companyId,$id)){
                        throw new \DomainException('Denne pillar bruges på opslag eller hashtag-sæt. Flyt tilknytningerne, før du sletter den.');
                    }
                    $model->delete($companyId,$id);
                }else{
                    $this->text($values['name']??null,'Navn',180,true);
                    if($section==='hashtag_sets'){
                        $this->text($values['hashtags']??null,'Hashtags');
                        $pillar=$values['pillar_id']??'';
                        if(!is_string($pillar)||($pillar!==''&&(!ctype_digit($pillar)||strlen($pillar)>18||!(new Pillar())->findForCompany((int)$pillar,$companyId)))){
                            throw new \DomainException('Vælg en pillar fra denne kunde.');
                        }
                        $values['pillar_id']=$pillar===''?null:(int)$pillar;
                    }else{
                        $this->text($values['description']??null,'Beskrivelse');
                        if(!is_string($values['sort_order']??null)||!preg_match('/^-?[0-9]{1,9}$/D',$values['sort_order'])){throw new \DomainException('Rækkefølge skal være et helt tal med højst ni cifre.');}
                        if($section==='pillars'&&(!is_string($values['color']??null)||!preg_match('/^#[0-9a-fA-F]{6}$/D',$values['color']))){throw new \DomainException('Vælg en farve i formatet #FEA77A.');}
                    }
                    $model->save($companyId,$id,$values);
                }
            }
            $profiles->advance($companyId);
            $db->commit();
        }catch(\Throwable $error){$db->rollBack();throw $error;}
    }

    private function text(mixed $value,string $label,int $max=65535,bool $required=false): void
    {
        if(!is_string($value)||preg_match('//u',$value)!==1||strlen($value)>65535||($max<65535&&preg_match_all('/./us',$value)>$max)||($required&&trim($value)==='')){
            throw new \DomainException($label.': udfyld en gyldig tekst'.($max<65535?' på højst '.$max.' tegn.':'. Teksten må højst fylde 65.535 bytes.'));
        }
    }

    private function pillarUsed(int $companyId,int $id): bool
    {
        $q=Database::connection()->prepare('SELECT EXISTS(SELECT 1 FROM posts WHERE company_id=:owner AND pillar_id=:pillar) OR EXISTS(SELECT 1 FROM hashtag_sets WHERE company_id=:company_id AND pillar_id=:id)');
        $q->execute(['owner'=>$companyId,'pillar'=>$id,'company_id'=>$companyId,'id'=>$id]);
        return (bool)$q->fetchColumn();
    }
}
