<?php
declare(strict_types=1);
namespace App\Services;
use App\Core\{Auth,Database};
use App\Models\{Company,CompanyModule};
final class CompanyService
{
    public function save(array $data,?int $id,array $contract=[]): int
    {
        if((Auth::user()['role']??'')!=='admin'||Auth::isPreviewing()){throw new \DomainException('Kun admin kan gemme kunder.');}
        $db=Database::connection();$paths=[];$db->beginTransaction();$old=null;$uploaded=null;
        try{
            $lead=null;
            if($id===null&&!empty($data['lead_id'])){
                $raw=(string)$data['lead_id'];
                $lead=ctype_digit($raw)&&strlen($raw)<=18?(new \App\Models\Lead())->find((int)$raw,true):null;
                if(!$lead||$lead['company_id']!==null){throw new \DomainException('Forespørgslen er slettet eller allerede oprettet som kunde.');}
            }
            if($id===null){$id=(new Company())->create($data);(new CompanyModule())->replace($id,$data['modules']);}
            else{$old=(new Company())->find($id,true);if(!$old){throw new \DomainException('Kunden findes ikke.');}(new Company())->update($id,$data);}
            $uploaded=(new PrivateAssetService())->receive($id,$contract,'contract',$paths);
            if($uploaded){$q=$db->prepare('UPDATE companies SET contract_stored_name=:stored,contract_original_name=:original,contract_size=:size WHERE id=:id');$q->execute(['stored'=>$uploaded['stored_name'],'original'=>$uploaded['original_name'],'size'=>$uploaded['size'],'id'=>$id]);}
            if($lead){(new LeadService())->linkCompany($lead,$id);}
            $db->commit();
        }catch(\Throwable $error){$safe=false;try{if($db->inTransaction()){$db->rollBack();$safe=true;}}catch(\Throwable){}if($safe){foreach($paths as $path){if(is_file($path)){unlink($path);}}}throw $error;}
        if($uploaded&&$old){PrivateAssetService::remove($id,$old['contract_stored_name']);}return $id;
    }
}
