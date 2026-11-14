<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require dirname(__DIR__).'/app/bootstrap.php';
use App\Core\{Auth,Config,Database,Session};
use App\Models\{Company,Lead,LeadRateLimit,LeadStatusLog,User};
use App\Services\{CompanyService,LeadService,LeadValidation};
if(!str_contains(strtolower(Config::get('database')['name']),'test')){throw new RuntimeException('Kun isoleret testdatabase.');}
Session::start();$checks=0;
function verifyLead(bool $ok,string $label):void{global $checks;if(!$ok){throw new RuntimeException($label);} $checks++;}
function rejectLead(callable $run,string $label):void{try{$run();}catch(DomainException){verifyLead(true,$label);return;}throw new RuntimeException($label);}
function payloadLead(array $replace=[]):array{return array_replace(['source'=>'social-media-management','request_id'=>bin2hex(random_bytes(32)),'company_name'=>'Leadtest <b>firma</b>','contact_name'=>'Emma Test','email'=>'leadtest@example.test','phone'=>'+45 11223344','profile'=>'@leadtest','message'=>'Fiktiv forespørgsel','posts_per_month'=>12,'stories_per_month'=>20,'content_option'=>'selv','consent'=>true],$replace);}
function validLead(array $replace=[]):array{[$data,$errors]=LeadValidation::input(payloadLead($replace));if($errors){throw new RuntimeException(json_encode($errors));}return $data;}
$db=Database::connection();$service=new LeadService();$model=new Lead();$ids=[];$companies=[];$oldRates=(new LeadRateLimit())->lock();(new LeadRateLimit())->save([]);
try{
 $data=validLead(['estimated_price'=>1]);verifyLead($data['estimated_price']===7900,'Portalen beregner selv 325/200');verifyLead(validLead(['content_option'=>'maanedlig'])['estimated_price']===10900,'Månedligt shoot tillægges');
 foreach(['contact_name'=>"Emma\r\nBcc: x@example.test",'email'=>"lead@example.test\n",'company_name'=>'','consent'=>false,'posts_per_month'=>1.5,'stories_per_month'=>400,'content_option'=>'invalid'] as $key=>$value){[$d,$e]=LeadValidation::input(payloadLead([$key=>$value]));verifyLead(isset($e[$key])||(in_array($key,['posts_per_month','stories_per_month','content_option'],true)&&isset($e['details'])),'Validering '.$key);}
 $result=$service->receive($data);$id=$ids[]=$result['id'];verifyLead($model->find($id)['status']==='new','Oprettelse gemmer Ny');verifyLead(count((new LeadStatusLog())->forLead($id))===1,'Startstatus i historik');
 $copy=$service->receive($data);verifyLead($copy['duplicate']&&$copy['id']===$id,'Gentaget indsendelse opretter ikke dublet');$other=$data;$other['company_name']='Ændret';rejectLead(fn()=>$service->receive($other),'Id kan ikke genbruges til andet indhold');
 Auth::login((new User())->find(1));$lead=$model->find($id);$service->update($id,(int)$lead['version'],'contacted','Kun admin <script>tekst</script>');verifyLead(count((new LeadStatusLog())->forLead($id))===2,'Statushistorik opdateres');rejectLead(fn()=>$service->update($id,(int)$lead['version'],'won','Stale'),'Gammel formular afvises');
 $lead=$model->find($id);$service->update($id,(int)$lead['version'],'contacted','Nyt notat');verifyLead(count((new LeadStatusLog())->forLead($id))===2,'Notat alene laver ikke statusændring');
 $values=['name'=>'Lead konverteret','contact_name'=>'Emma Test','contact_email'=>'leadtest@example.test','contact_phone'=>'+45 11223344','internal_note'=>'','cvr'=>'','active'=>1,'approval_enabled'=>0,'auto_approve_hours'=>'','modules'=>['agreement','contact'],'color'=>'#A65D3B','lead_id'=>(string)$id];
 $companyId=$companies[]=(new CompanyService())->save($values,null);$lead=$model->find($id);verifyLead((int)$lead['company_id']===$companyId&&$lead['status']==='won','Konvertering kobler kunde og Vundet');verifyLead((new Company())->find($companyId)['internal_note']===''&&$lead['internal_note']==='Nyt notat','Leadnotat flyttes ikke til kunde');rejectLead(fn()=>(new CompanyService())->save($values,null),'Ingen dobbelt konvertering');

 $rollbackId=$ids[]=$model->create(validLead());$rollbackValues=array_replace($values,['lead_id'=>(string)$rollbackId]);
 $q=$db->prepare('SELECT COUNT(*) FROM companies');$q->execute();$beforeCompanies=(int)$q->fetchColumn();
 rejectLead(fn()=>(new CompanyService())->save($rollbackValues,null,['error'=>UPLOAD_ERR_INI_SIZE]),'Fejl i kundens kontrakt ruller oprettelsen tilbage');
 $q->execute();verifyLead((int)$q->fetchColumn()===$beforeCompanies&&$model->find($rollbackId)['company_id']===null&&$model->find($rollbackId)['status']==='new','Ingen delvis konvertering ved fejl');
 Auth::login((new User())->find(2));rejectLead(fn()=>$service->update($id,(int)$lead['version'],'new','forged'),'Kunde må ikke ændre');rejectLead(fn()=>$service->delete($id,(int)$lead['version']),'Kunde må ikke slette');Auth::login((new User())->find(1));
 (new LeadRateLimit())->save([]);for($i=0;$i<3;$i++){$r=$service->receive(validLead(['email'=>'daily@example.test']));$ids[]=$r['id'];}verifyLead(($service->receive(validLead(['email'=>'DAILY@example.test']))['limited']??false),'Tre pr. mail pr. døgn');
 (new LeadRateLimit())->save([]);for($i=0;$i<10;$i++){$r=$service->receive(validLead(['email'=>'hour'.$i.'@example.test']));$ids[]=$r['id'];}verifyLead(($service->receive(validLead(['email'=>'limit@example.test']))['limited']??false),'Ti pr. time samlet');$rates=(new LeadRateLimit())->lock();verifyLead(count($rates)===10&&!str_contains(json_encode($rates),'@example.test'),'Rate-data indeholder kun hashes og tidspunkter');
 $fixtures=[['new','2025-11-12 12:00:00',true],['contacted','2025-11-11 12:00:00',true],['new','2026-11-01 12:00:00',false],['contacted','2026-11-01 12:00:00',false],['offer_sent','2020-01-01 12:00:00',false],['won','2020-01-01 12:00:00',false],['lost','2026-11-12 12:00:00',true]];$fixtureIds=[];
 foreach($fixtures as [$status,$updated,$remove]){$fid=$ids[]=$model->create(validLead());$fixtureIds[]=[$fid,$remove];(new LeadStatusLog())->add($fid,$status);$q=$db->prepare('UPDATE leads SET status=?,created_at=?,updated_at=? WHERE id=?');$q->execute([$status,'2020-01-01 12:00:00',$updated,$fid]);}
 $service->cleanup(new DateTimeImmutable('2026-11-12 12:00:00 UTC'));foreach($fixtureIds as [$fid,$remove]){verifyLead(($model->find($fid)===null)===$remove,'Opbevaringsregel');if($remove){verifyLead(!(new LeadStatusLog())->forLead($fid),'Historik slettes med lead');}}
 $lead=$model->find($id);$service->delete($id,(int)$lead['version']);verifyLead($model->find($id)===null&&!(new LeadStatusLog())->forLead($id),'Manuel sletning inkluderer historik');echo $checks." forespørgsels-domænetjek bestået.\n";
}finally{foreach($ids as $id){$q=$db->prepare('DELETE FROM leads WHERE id=?');$q->execute([$id]);}foreach($companies as $id){$q=$db->prepare('DELETE FROM company_modules WHERE company_id=?');$q->execute([$id]);$q=$db->prepare('DELETE FROM companies WHERE id=?');$q->execute([$id]);}(new LeadRateLimit())->save($oldRates);}
