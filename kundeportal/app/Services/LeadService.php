<?php
declare(strict_types=1);
namespace App\Services;
use App\Core\{Auth,Config,Database,Mailer};
use App\Models\{Lead,LeadRateLimit,LeadStatusLog};

final class LeadService
{
    public function receive(array $data): array
    {
        $db=Database::connection();$db->beginTransaction();
        try{
            $limiter=new LeadRateLimit();$now=time();
            $requests=array_values(array_filter($limiter->lock(),static fn(array $r):bool=>$r['time']>$now-86400));
            $leads=new Lead();$existing=$leads->byRequest($data['source_request_id']);
            if($existing){
                foreach(['source','company_name','contact_name','email','phone','profile','message','posts_per_month','stories_per_month','content_option'] as $key){
                    if((string)$existing[$key] !== (string)$data[$key]){throw new \DomainException('Indsendelses-id er allerede brugt.');}
                }
                $db->commit();return ['id'=>(int)$existing['id'],'duplicate'=>true];
            }
            $emailHash=hash_hmac('sha256',$data['email'],(string)Config::get('lead_api_secret'));
            $hour=count(array_filter($requests,static fn(array $r):bool=>$r['time']>$now-3600));
            $daily=count(array_filter($requests,static fn(array $r):bool=>$r['email']===$emailHash));
            if($hour>=10||$daily>=3){
                $db->rollBack();error_log('[leads] Rate limit: '.($hour>=10?'global_hour':'email_day'));
                return ['limited'=>true];
            }
            $requests[]=['time'=>$now,'email'=>$emailHash];$limiter->save($requests);
            $id=$leads->create($data);(new LeadStatusLog())->add($id,'new');$db->commit();
        }catch(\Throwable $error){if($db->inTransaction()){$db->rollBack();}throw $error;}
        // Mailfejl må aldrig rulle en gemt forespørgsel tilbage.
        try{$this->notify($id,$data);}catch(\Throwable $error){error_log('[leads] Notifikation fejlede for id '.$id.' ('.get_class($error).').');}
        return ['id'=>$id,'duplicate'=>false];
    }

    private function notify(int $id,array $data): void
    {
        $body="Ny forespørgsel fra prisberegneren\n\n";
        $rows=['Navn'=>$data['contact_name'],'Virksomhed'=>$data['company_name'],'Mail'=>$data['email'],'Telefon'=>$data['phone']?:'Ikke oplyst','Hjemmeside/profil'=>$data['profile']?:'Ikke oplyst','Opslag pr. måned'=>$data['posts_per_month'],'Stories pr. måned'=>$data['stories_per_month'],'Content'=>Lead::CONTENT[$data['content_option']],'Estimeret pris ekskl. moms'=>kr((int)$data['estimated_price']).' pr. måned','Besked'=>$data['message']?:'Ingen besked','Samtykke modtaget'=>local_datetime($data['consent_at'])];
        foreach($rows as $label=>$value){$body.=$label.': '.$value."\n\n";}
        $body.='Se forespørgslen: '.url('/admin/forespoergsler/'.$id)."\n";
        $subject='Ny forespørgsel: '.$data['company_name'].' – ca. '.money_number($data['estimated_price']).' kr./md.';
        if(!(new Mailer())->send((string)Config::get('admin_email','info@ma-designmarketing.dk'),$subject,$body,$data['email'])){error_log('[leads] Notifikation kunne ikke sendes for id '.$id.'.');}
    }

    public function update(int $id,int $version,string $status,string $note): void
    {
        $this->requireAdmin();
        if(!isset(Lead::STATUSES[$status])||preg_match('//u',$note)!==1||strlen($note)>40000||preg_match_all('/./us',$note)>10000){throw new \DomainException('Vælg en status og et notat på højst 10.000 tegn.');}
        $db=Database::connection();$db->beginTransaction();
        try{
            $model=new Lead();$lead=$model->find($id,true);
            if(!$lead){throw new \DomainException('Forespørgslen findes ikke længere.');}
            if((int)$lead['version']!==$version){throw new \DomainException('Forespørgslen er ændret. Genindlæs siden, før du gemmer.');}
            $changed=$lead['status']!==$status;
            if($changed||$lead['internal_note']!==$note){$model->update($id,$status,$note,$changed);if($changed){(new LeadStatusLog())->add($id,$status);}}
            $db->commit();
        }catch(\Throwable $error){if($db->inTransaction()){$db->rollBack();}throw $error;}
    }

    public function delete(int $id,int $version): void
    {
        $this->requireAdmin();$db=Database::connection();$db->beginTransaction();
        try{$model=new Lead();$lead=$model->find($id,true);if(!$lead||(int)$lead['version']!==$version){throw new \DomainException('Forespørgslen er ændret eller slettet. Genindlæs siden.');}$model->delete($id);$db->commit();}
        catch(\Throwable $error){if($db->inTransaction()){$db->rollBack();}throw $error;}
    }

    public function linkCompany(array $lead,int $companyId): void
    {
        $this->requireAdmin();
        if(!Database::connection()->inTransaction()||$lead['company_id']!==null){throw new \DomainException('Forespørgslen er allerede tilknyttet en kunde.');}
        (new Lead())->update((int)$lead['id'],'won',$lead['internal_note'],$lead['status']!=='won',$companyId);
        if($lead['status']!=='won'){(new LeadStatusLog())->add((int)$lead['id'],'won');}
    }

    public function cleanup(?\DateTimeImmutable $now=null): int
    {
        $months=Config::get('lead_retention_months',12);
        if(!is_int($months)||$months<1||$months>120){throw new \RuntimeException('Ugyldig opbevaringsperiode.');}
        $now=($now??new \DateTimeImmutable('now',new \DateTimeZone('UTC')))->setTimezone(new \DateTimeZone('UTC'));
        // Klem dagen til sidste gyldige dag i målmåneden, også ved skudår.
        $target=$now->modify('first day of this month')->modify('-'.$months.' months');
        $day=min((int)$now->format('j'),(int)$target->format('t'));
        $cutoff=$target->setDate((int)$target->format('Y'),(int)$target->format('n'),$day)->format('Y-m-d H:i:s');
        $count=(new Lead())->deleteExpired($cutoff);
        if($count){error_log('[leads] Automatisk slettet: '.$count);}
        return $count;
    }

    private function requireAdmin(): void
    {
        if((Auth::user()['role']??'')!=='admin'||Auth::isPreviewing()){throw new \DomainException('Kun admin kan ændre forespørgsler.');}
    }
}
