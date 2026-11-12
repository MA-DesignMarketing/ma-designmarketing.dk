<?php
declare(strict_types=1);
namespace App\Services;
use App\Core\{Auth,Database};
use App\Models\{Company,CompanyModule,Message,MessageNotification};
final class MessageService
{
    private \Closure $notify;
    public function __construct(?callable $notify=null)
    {
        $this->notify=\Closure::fromCallable($notify??[new NotificationService(),'messageEvent']);
    }

    public function send(int $companyId,string $body,string $key,array $upload=[]): int
    {
        $actor=Auth::user();
        if(!$actor||Auth::isPreviewing()||($actor['role']!=='admin'&&(int)$actor['company_id']!==$companyId)){
            throw new \DomainException('Du kan ikke sende beskeder i denne visning.');
        }
        $body=trim($body);
        if($body===''||strlen($body)>65535||preg_match('//u',$body)!==1){throw new \DomainException('Skriv en besked på højst 65.535 bytes.');}
        if(!preg_match('/^[a-f0-9]{64}$/D',$key)){throw new \DomainException('Genindlæs formularen og prøv igen.');}
        $db=Database::connection();$paths=[];$db->beginTransaction();
        try{
            $company=(new Company())->find($companyId,true);
            if(!$company||!$company['active']||!in_array('contact',(new CompanyModule())->enabled($companyId),true)){
                throw new \DomainException('Kontakt er ikke aktiv hos kunden.');
            }
            $model=new Message();
            $existing=$model->existing($companyId,(int)$actor['id'],$key);
            if($existing!==null){$db->commit();return $existing;}
            $file=(new UploadService())->attachment($companyId,$upload,$paths);
            $id=$model->create($companyId,(int)$actor['id'],$body,$file,$key,$actor['role']);
            (new MessageNotification())->queue($companyId,$id,$actor['role']==='admin'?'client':'admin');
            $db->commit();
        }catch(\Throwable $error){
            // Fjern kun nye filer, når rollback med sikkerhed er lykkedes.
            $safe=false;
            try{if($db->inTransaction()){$db->rollBack();$safe=true;}}catch(\Throwable){error_log('Beskedupload kunne ikke rulles sikkert tilbage.');}
            if($safe){foreach($paths as $path){if(is_file($path)&&!unlink($path)){error_log('Beskedvedhæftning kunne ikke ryddes op.');}}}
            throw $error;
        }
        $this->flush($companyId);
        return $id;
    }

    public function flush(?int $companyId=null): void
    {
        if(Auth::isPreviewing()){return;}
        if((Auth::user()['role']??'')==='client'){
            $owner=(int)Auth::user()['company_id'];
            if($companyId!==null&&$companyId!==$owner){throw new \DomainException('Du har ikke adgang til denne kunde.');}
            $companyId=$owner;
        }
        $model=new MessageNotification();
        foreach($model->pending($companyId) as $pending){
            $row=$model->claim((int)$pending['message_id']);if(!$row){continue;}
            try{if(($this->notify)($row)){$model->sent((int)$row['message_id']);}}
            catch(\Throwable $error){error_log('Beskedmail fejlede ('.get_class($error).').');}
            finally{$model->unlock((int)$row['message_id']);}
        }
    }
}
