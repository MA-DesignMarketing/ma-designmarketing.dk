<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require dirname(__DIR__).'/app/bootstrap.php';
use App\Core\{Auth,Config,Database,Request,Session};
use App\Models\{Company,CompanyModule,Comment,Post,PostFile,User};
use App\Services\{ApprovalService,ContentPeriod,PostValidation};
if(!str_contains(strtolower(Config::get('database')['name']),'test')){throw new RuntimeException('Kun isoleret testdatabase.');}
Session::start();$checks=0;
function check(bool $ok,string $label):void{global $checks;if(!$ok){throw new RuntimeException('FEJL: '.$label);}$checks++;}
function rejected(callable $fn,string $label):void{try{$fn();}catch(DomainException $e){check(true,$label);return;}check(false,$label);}
function input(array $replace=[]):array{
 $_POST=array_replace(['title'=>'Testopslag','pillar_id'=>'','type'=>'post','publish_at'=>'2027-05-21T12:00','caption'=>'En caption','hashtags'=>'#test','status'=>'idea','grid_file_id'=>'','version'=>'0'],$replace);
 [$data,$errors]=PostValidation::input(new Request());if($errors){throw new RuntimeException(json_encode($errors));}return $data;
}
$db=Database::connection();$companyId=(new Company())->create(['name'=>'Fase 4-test','cvr'=>'','contact_email'=>'phase4@example.test','active'=>1,'approval_enabled'=>1,'auto_approve_hours'=>'48']);
(new CompanyModule())->replace($companyId,['content_plan']);
$userId=(new User())->createClient($companyId,['name'=>'Testkunde','email'=>'phase4-'.bin2hex(random_bytes(5)).'@example.test','active'=>1]);
$admin=(new User())->find(1);$client=(new User())->find($userId);Auth::login($admin);
$sent=[];$service=new ApprovalService(static function(array $event)use(&$sent):bool{$sent[]=$event;return true;});
try{
 check(ContentPeriod::month('2027-01')['previous']==='2026-12','Årsskift i måned');
 check(ContentPeriod::month('2026-03')['utc_end']==='2026-03-31 22:00:00','Månedsgrænse i sommertid');
 check(ContentPeriod::utcInput('2026-11-11T12:00')==='2026-11-11 11:00:00','Dansk klokkeslæt til UTC');
 rejected(static fn()=>ContentPeriod::utcInput('2026-03-29T02:30'),'Ikke-eksisterende sommertid afvises');
 rejected(static fn()=>ContentPeriod::utcInput('2026-10-25T02:30'),'Tvetydig vintertid afvises');
 rejected(static fn()=>ContentPeriod::month('2026-13'),'Ugyldig måned afvises');
 $id=$service->save($companyId,input());$post=(new Post())->findForCompany($id,$companyId);
 check((int)$post['version']===1&&$post['status']==='idea'&&count($sent)===0,'Idé oprettes uden mail');
 $data=input(['status'=>'awaiting_approval','version'=>'1']);$service->save($companyId,$data,$id);
 check(count($sent)===1&&$sent[0]['event']==='awaiting_approval','Send til godkendelse sender kundemail');
 $post=(new Post())->findForCompany($id,$companyId);$v=(int)$post['version'];
 $service->save($companyId,input(['status'=>'awaiting_approval','version'=>(string)$v]),$id);
 check(count($sent)===1&&(int)(new Post())->findForCompany($id,$companyId)['version']===$v,'Uændret gem giver ikke ny version/mail');
 Auth::login($client);
 rejected(fn()=>$service->decide($companyId,$id,$v,'changes',''),'Ændring kræver kommentar');
 $service->decide($companyId,$id,$v,'changes','Kan teksten blive mere personlig?');
 check((new Post())->findForCompany($id,$companyId)['status']==='changes_requested'&&count((new Comment())->forPost($id,$companyId))===1,'Ændring og kommentar gemmes sammen');
 check(end($sent)['event']==='changes_requested','Admin får ændringsmail');
 rejected(fn()=>$service->decide($companyId,$id,$v,'approve'),'Gammel formular kan ikke godkende efter ændring');
 rejected(fn()=>$service->comment(2,1,'Fremmed'),'Kundens servicehandling kan ikke ramme anden kunde');
 Auth::login($admin);$v=(int)(new Post())->findForCompany($id,$companyId)['version'];
 $data=input(['status'=>'awaiting_approval','version'=>(string)$v,'caption'=>'Ny caption']);$service->save($companyId,$data,$id);
 Auth::login($client);$v=(int)(new Post())->findForCompany($id,$companyId)['version'];$service->decide($companyId,$id,$v,'approve');
 $post=(new Post())->findForCompany($id,$companyId);
 check($post['status']==='approved'&&(int)$post['approved_by']===$userId&&!(bool)$post['auto_approved'],'Kunden godkender med eget bruger-id');
 check(end($sent)['event']==='approved','Admin får godkendelsesmail');
 rejected(fn()=>$service->decide($companyId,$id,$v,'approve'),'Gentagen godkendelse afvises');
 Auth::login($admin);$v=(int)$post['version'];
 $service->save($companyId,input(['status'=>'approved','version'=>(string)$v,'caption'=>'Ændret efter godkendelse']),$id);
 $post=(new Post())->findForCompany($id,$companyId);
 check($post['status']==='awaiting_approval'&&$post['approved_at']===null&&$post['approved_by']===null,'Ændret godkendt indhold kræver ny godkendelse');
 rejected(fn()=>$service->save($companyId,input(['version'=>(string)$v]),$id),'Gammelt adminvindue kan ikke overskrive nyere version');
 $v=(int)$post['version'];
 rejected(fn()=>$service->save($companyId,input(['version'=>(string)$v,'grid_file_id'=>'4']),$id),'Anden kundes grid-fil afvises');
 rejected(fn()=>$service->save($companyId,input(['version'=>(string)$v,'pillar_id'=>'1']),$id),'Anden kundes pillar afvises');
 $service->comment($companyId,$id,'<script>gemmes som tekst</script>');
 check(count((new Comment())->forPost($id,$companyId))===2,'Admin kan kommentere');
 $id2=$service->save($companyId,input(['title'=>'Andet opslag']));$period=ContentPeriod::month('2027-05');
 check((int)(new Post())->profileGrid($companyId)[0]['id']===$id2,'Ved samme dato kommer nyeste id først');
 $future=$service->save($companyId,input(['title'=>'Næste måned','publish_at'=>'2027-06-01T12:00']));
 $story=$service->save($companyId,input(['title'=>'Story','type'=>'story','publish_at'=>'2027-07-01T12:00']));
 $grid=(new Post())->profileGrid($companyId);$ids=array_map(static fn(array $p):int=>(int)$p['id'],$grid);
 check($ids[0]===$future&&in_array($id,$ids,true)&&!in_array($story,$ids,true),'Grid går på tværs af måneder efter dato, uden stories');
 check(count(array_filter($grid,static fn(array $p):bool=>(int)$p['company_id']!==$companyId))===0,'Grid indeholder kun egen virksomhed');
 $auto=$service->save($companyId,input(['title'=>'Automatik','publish_at'=>'2027-05-13T14:00','status'=>'awaiting_approval']));
 $at=new DateTimeImmutable('2027-05-11 12:00:00 UTC');$service->check($companyId,$at);
 check((new Post())->findForCompany($auto,$companyId)['status']==='awaiting_approval','Præcis 48 timer er endnu ikke færre end 48');
 $service->check($companyId,$at->modify('+1 second'));$post=(new Post())->findForCompany($auto,$companyId);
 check($post['status']==='approved'&&(bool)$post['auto_approved']&&$post['approved_by']===null,'Automatisk godkendelse under grænsen');
 $count=count($sent);$service->check($companyId,$at->modify('+2 seconds'));check(count($sent)===$count,'Gentaget automatiktjek giver ingen dublet');
 $overdue=$service->save($companyId,input(['title'=>'Overdue','publish_at'=>'2027-05-10T12:00','status'=>'awaiting_approval']));$service->check($companyId,$at);
 check((new Post())->findForCompany($overdue,$companyId)['status']==='approved','Overdue opslag godkendes ved næste tjek');
 $paused=$service->save($companyId,input(['title'=>'Ingen automatik','publish_at'=>'2027-05-12T12:00','status'=>'awaiting_approval']));
 $q=$db->prepare('UPDATE companies SET auto_approve_hours=NULL WHERE id=:id');$q->execute(['id'=>$companyId]);$service->check($companyId,$at);
 check((new Post())->findForCompany($paused,$companyId)['status']==='awaiting_approval','NULL slår automatik fra');
 $q=$db->prepare('UPDATE companies SET auto_approve_hours=48 WHERE id=:id');$q->execute(['id'=>$companyId]);
 $_SESSION['preview_company_id']=$companyId;$count=count($sent);$service->check($companyId,$at);
 check((new Post())->findForCompany($paused,$companyId)['status']==='awaiting_approval'&&count($sent)===$count,'Preview giver ingen automatik eller mails');
 rejected(fn()=>$service->comment($companyId,$id,'Preview må ikke skrive'),'Service beskytter også preview-kommentar');unset($_SESSION['preview_company_id']);
 (new CompanyModule())->replace($companyId,[]);$service->check($companyId,$at);
 check((new Post())->findForCompany($paused,$companyId)['status']==='awaiting_approval','Deaktiveret modul giver ingen automatik');
 (new CompanyModule())->replace($companyId,['content_plan']);
 $attempts=0;$failure=new ApprovalService(static function()use(&$attempts):bool{$attempts++;return false;});
 $failed=$failure->save($companyId,input(['title'=>'Mailfejl','status'=>'awaiting_approval']));$failure->flush($companyId);
 check($attempts===1&&(new Post())->findForCompany($failed,$companyId)['status']==='awaiting_approval','Mailfejl mister ikke opslag; cooldown for retry');
 $q=$db->prepare('UPDATE companies SET contact_email=:email WHERE id=:id');$q->execute(['email'=>'phase4-new@example.test','id'=>$companyId]);
 $q=$db->prepare('UPDATE post_notifications SET last_attempt_at=UTC_TIMESTAMP()-INTERVAL 16 MINUTE WHERE post_id=:id');$q->execute(['id'=>$failed]);$service->flush($companyId);
 check(end($sent)['post_id']===$failed|| (int)end($sent)['post_id']===$failed,'Fejlet mail kan sendes igen efter cooldown');
 $count=count($sent);$service->flush($companyId);check(count($sent)===$count,'Accepteret mail gensendes ikke');
 check(end($sent)['recipient_email']==='phase4-new@example.test','Retry bruger kundens aktuelle kontaktadresse');
 $obsolete=$failure->save($companyId,input(['title'=>'Forældet invitation','status'=>'awaiting_approval']));
 $v=(string)(new Post())->findForCompany($obsolete,$companyId)['version'];
 $count=count($sent);$service->save($companyId,input(['title'=>'Forældet invitation','status'=>'idea','version'=>$v]),$obsolete);
 $q=$db->prepare('UPDATE post_notifications SET last_attempt_at=UTC_TIMESTAMP()-INTERVAL 16 MINUTE WHERE post_id=:id');$q->execute(['id'=>$obsolete]);$service->flush($companyId);
 check(count($sent)===$count,'Forældet godkendelsesinvitation gensendes ikke');

}finally{
 $q=$db->prepare('UPDATE companies SET active=0 WHERE id=:id');$q->execute(['id'=>$companyId]);Session::clear();session_destroy();
}

echo $checks." fase 4-domænetjek bestået. Kun fiktive fixtures gemt; ingen rigtige mails.\n";
