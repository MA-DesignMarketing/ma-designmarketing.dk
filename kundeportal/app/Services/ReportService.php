<?php
declare(strict_types=1);
namespace App\Services;
use App\Core\Database;
use App\Models\{Company,CompanyModule,MonthlyReport,Post};
final class ReportService
{
    public const METRICS=['followers'=>'Følgere','reach'=>'Rækkevidde','impressions'=>'Eksponeringer','likes'=>'Likes','comments'=>'Kommentarer','saves'=>'Gemte','shares'=>'Delinger','profile_visits'=>'Profilbesøg','link_clicks'=>'Linkklik'];
    public const TEXTS=['went_well'=>'Det gik godt','learned'=>'Det lærte vi','next_month'=>'Det gør vi næste måned'];
    public static function engagement(array $report): ?float
    {
        return (int)$report['reach']===0?null:((int)$report['likes']+(int)$report['comments']+(int)$report['saves']+(int)$report['shares'])/(int)$report['reach']*100;
    }
    public static function change(int $current,int $previous): array
    {
        return ['amount'=>$current-$previous,'percent'=>$previous===0?($current===0?0.0:null):($current-$previous)/$previous*100];
    }
    public function save(int $companyId,string $month,array $values): void
    {
        $period=ContentPeriod::month($month);
        foreach(self::METRICS as $key=>$label){if(!isset($values[$key]) || !is_string($values[$key]) || !preg_match('/^(0|[1-9][0-9]{0,9})$/D',$values[$key]) || (float)$values[$key]>4294967295){throw new \DomainException($label.': indtast et helt tal mellem 0 og 4.294.967.295.');}}
        foreach(self::TEXTS as $key=>$label){if(!isset($values[$key]) || !is_string($values[$key]) || strlen($values[$key])>65535 || preg_match('//u',$values[$key])!==1){throw new \DomainException($label.': teksten er for lang eller ugyldig.');}}
        if(!isset($values['version']) || !preg_match('/^[0-9]{1,10}$/D',$values['version'])){throw new \DomainException('Genindlæs formularen og prøv igen.');}
        if(!in_array($values['published']??null,['0','1'],true)){throw new \DomainException('Vælg kladde eller publicering.');}
        $ids=$values['top_posts']??[];
        if(!is_array($ids)||count($ids)>3){throw new \DomainException('Vælg højst tre topopslag.');}
        $selected=[];foreach($ids as $rank=>$id){if($id===''){continue;}if(!is_int($rank)||$rank<0||$rank>2||!is_string($id)||!ctype_digit($id)||strlen($id)>18||in_array((int)$id,$selected,true)){throw new \DomainException('Vælg forskellige, gyldige topopslag.');}$selected[$rank]=(int)$id;}
        $db=Database::connection();$db->beginTransaction();
        try{
            (new Company())->find($companyId,true);
            if(!in_array('analytics',(new CompanyModule())->enabled($companyId),true)){throw new \DomainException('Tilføj først Analyse under kundens moduler.');}
            $existing=(new MonthlyReport())->month($companyId,$month,false);
            if((int)$values['version']!==($existing?(int)$existing['version']:0)){throw new \DomainException('Analysen er ændret siden du åbnede den. Genindlæs siden før du redigerer videre.');}
            foreach($selected as $id){$post=(new Post())->findForCompany($id,$companyId,true);if(!$post||$post['status']!=='published'||$post['publish_at']<$period['utc_start']||$post['publish_at']>=$period['utc_end']){throw new \DomainException('Topopslag skal være udgivet hos denne kunde i den valgte måned.');}}
            $data=array_intersect_key($values,self::METRICS+self::TEXTS+['published'=>'']);
            if($existing){$sets=[];foreach(array_keys($data) as $key){$sets[]=$key.'=:'.$key;}$q=$db->prepare('UPDATE monthly_reports SET '.implode(',',$sets).',version=version+1 WHERE id=:id AND company_id=:company_id');$q->execute($data+['id'=>$existing['id'],'company_id'=>$companyId]);$reportId=(int)$existing['id'];}
            else{$columns=array_keys($data);$q=$db->prepare('INSERT INTO monthly_reports (company_id,month,'.implode(',',$columns).') VALUES (:company_id,:month,:'.implode(',:',$columns).')');$q->execute($data+['company_id'=>$companyId,'month'=>$month.'-01']);$reportId=(int)$db->lastInsertId();}
            $q=$db->prepare('DELETE FROM report_top_posts WHERE report_id=:id AND company_id=:company_id');$q->execute(['id'=>$reportId,'company_id'=>$companyId]);
            $q=$db->prepare('INSERT INTO report_top_posts (report_id,post_id,company_id,rank) VALUES (:report_id,:post_id,:company_id,:rank)');foreach($selected as $rank=>$id){$q->execute(['report_id'=>$reportId,'post_id'=>$id,'company_id'=>$companyId,'rank'=>$rank+1]);}
            $db->commit();
        }catch(\Throwable $e){$db->rollBack();throw $e;}
    }
}
