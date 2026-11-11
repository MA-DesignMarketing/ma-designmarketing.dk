<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require dirname(__DIR__).'/app/bootstrap.php';
use App\Core\{Auth,Config,Database,Request,Session};
use App\Models\{Comment,Company,CompanyModule,File,Folder,Post,PostFile,ShootPlan,User};
use App\Services\{ApprovalService,ContentService,ContentValidation,ContentView,UploadService};
if(!str_contains(strtolower(Config::get('database')['name']),'test')){throw new RuntimeException('Kun isoleret testdatabase.');}
Session::start();$checks=0;
function check(bool $ok,string $label):void{global $checks;if(!$ok){throw new RuntimeException('FEJL: '.$label);}$checks++;}
function rejected(callable $fn,string $label):void{try{$fn();}catch(DomainException $error){check(true,$label);return;}check(false,$label);}
$db=Database::connection();$companyId=(new Company())->create(['name'=>'Fase 5-test','cvr'=>'','contact_email'=>'phase5@example.test','active'=>1,'approval_enabled'=>1,'auto_approve_hours'=>'48']);
(new CompanyModule())->replace($companyId,['content','content_plan']);
$clientId=(new User())->createClient($companyId,['name'=>'Contentkunde','email'=>'phase5-'.bin2hex(random_bytes(5)).'@example.test','active'=>1]);
$admin=(new User())->find(1);$client=(new User())->find($clientId);$service=new ContentService();Auth::login($admin);
try{
 check((new File())->clientVisible(1,1),'Migration bevarer tidligere delt materiale');
 check(UploadService::iniBytes('25M')===26214400&&UploadService::iniBytes('64K')===65536&&UploadService::iniBytes('0')===0,'PHP-grænser konverteres korrekt');
 check(UploadService::limits()['file']===(int)Config::get('max_upload_bytes'),'Konfigurationsgrænsen anvendes');
 $_POST=['name'=>'','shoot_plan_id'=>'forkert','sort_order'=>'1.5','version'=>'0'];[$data,$errors]=ContentValidation::folder(new Request());
 check(count($errors)===3,'Mappevalidering');
 $_POST=['title'=>'Shoot','shoot_date'=>'2026-03-29T02:30','location'=>'','description'=>'','checklist'=>'','status'=>'shared','version'=>'0'];[, $errors]=ContentValidation::shootPlan(new Request());
 check(isset($errors['shoot_date']),'Ugyldigt lokalt sommertidspunkt afvises');
 $planData=['title'=>'Privat shoot','shoot_date'=>'2027-05-12 10:00:00','location'=>'Hos kunden','description'=>'Et shoot','checklist'=>"Find produkter\nGør lokalet klar",'status'=>'draft','version'=>'0'];
 $planId=$service->shootPlan($companyId,$planData);
 $folderData=['name'=>'Privat materiale','shoot_plan_id'=>(string)$planId,'sort_order'=>'0','shared'=>1,'version'=>'0'];
 $folderId=$service->folder($companyId,$folderData);
 $folder=(new Folder())->findForCompany($folderId,$companyId);
 check(!(new Folder())->isVisible($folder),'Kladdeshootplan skjuler tilknyttet mappe, selvom mappe er markeret delt');
 check((new Folder())->forCompany($companyId,true)===[]&&(new ShootPlan())->forCompany($companyId,true)===[],'Kundelister udelader kladder');
 $fileId=(new File())->create($companyId,$folderId,1,['original_name'=>'Test.png','stored_name'=>str_repeat('a',32).'.png','mime'=>'image/png','size'=>100]);
 check(!(new File())->clientVisible($fileId,$companyId),'Direkte filsynlighed følger kladdeshootplan');
 $postId=(new Post())->save($companyId,['title'=>'Med privat fil','pillar_id'=>null,'type'=>'post','publish_at'=>'2027-05-12 10:00:00','caption'=>'Test','hashtags'=>'','status'=>'awaiting_approval','grid_file_id'=>$fileId,'approved_by'=>null,'approved_at'=>null,'auto_approved'=>0]);
 (new PostFile())->replace($postId,$companyId,[$fileId]);
 Auth::login($client);
 $detail=ContentView::detail((new Post())->findForCompany($postId,$companyId));
 check($detail['postFiles']===[]&&!isset($detail['files'][$fileId]),'Privat fil lækkes ikke via opslagsdetaljer eller grid');
 $approvals=new ApprovalService(static fn():bool=>true);
 rejected(fn()=>$approvals->decide($companyId,$postId,1,'approve'),'Kunden kan ikke godkende privat materiale');
 $approvals->check($companyId,new DateTimeImmutable('2027-05-11 UTC'));
 check((new Post())->findForCompany($postId,$companyId)['status']==='awaiting_approval','Automatik godkender ikke privat materiale');
 rejected(fn()=>$service->folder($companyId,$folderData),'Kunden kan ikke oprette mappe');
 rejected(fn()=>$service->shootPlan($companyId,$planData),'Kunden kan ikke oprette shootplan');
 rejected(fn()=>(new UploadService())->upload($companyId,$folderId,[]),'Kunden kan ikke uploade');
 rejected(fn()=>$service->comment($companyId,$planId,'Test'),'Kunden kan ikke kommentere kladde');
 Auth::login($admin);$planData['status']='shared';$planData['version']='1';$service->shootPlan($companyId,$planData,$planId);
 check((new File())->clientVisible($fileId,$companyId),'Delt plan giver adgang til allerede delt mappe');
 Auth::login($client);$service->comment($companyId,$planId,'En kommentar <b>tekst</b>');
 $comments=(new Comment())->forShootPlan($planId,$companyId);
 check(count($comments)===1&&(int)$comments[0]['user_id']===$clientId,'Kundekommentar får korrekt forfatter og ejer');
 rejected(fn()=>$service->comment($companyId,$planId,' '),'Tom kommentar afvises');
 rejected(fn()=>$service->comment(1,1,'Anden kunde'),'Kommentar kan ikke ramme anden kunde');
 $approvals->decide($companyId,$postId,1,'approve');
 check((new Post())->findForCompany($postId,$companyId)['status']==='approved','Delt materiale kan godkendes');
 Auth::login($admin);$folderData['version']='1';$folderData['shared']=0;$service->folder($companyId,$folderData,$folderId);
 check(!(new File())->clientVisible($fileId,$companyId),'Tilbagetrukket deling skjuler også tidligere godkendt materiale');
 rejected(fn()=>$service->folder($companyId,$folderData,$folderId),'Gammel mappeformular afvises');
 $folderData['version']='2';$folderData['shoot_plan_id']='1';
 rejected(fn()=>$service->folder($companyId,$folderData,$folderId),'Fremmed shootplan kan ikke knyttes til mappen');
 check((new Folder())->findForCompany($folderId,1)===null&&(new ShootPlan())->findForCompany($planId,1)===null,'Mapper og planer filtreres på virksomhed');
 $planData['version']='2';$planData['status']='done';$service->shootPlan($companyId,$planData,$planId);
 Auth::login($client);rejected(fn()=>$service->comment($companyId,$planId,'Færdig'),'Afsluttet plan er læsearkiv');
 check(count((new ShootPlan())->forCompany($companyId,true))===1,'Afsluttet plan bliver i kunde-arkivet');
 Auth::login($admin);$_SESSION['preview_company_id']=$companyId;
 rejected(fn()=>$service->comment($companyId,$planId,'Preview'),'Preview kan ikke kommentere');
 rejected(fn()=>(new UploadService())->upload($companyId,$folderId,[]),'Preview kan ikke uploade');
 unset($_SESSION['preview_company_id']);
 $validate=new ReflectionMethod(UploadService::class,'validate');
 rejected(fn()=>$validate->invoke(new UploadService(),[],''),'Manglende upload afvises');
 $fake=['name'=>['a.png'],'tmp_name'=>[APP_ROOT.'/database/fixtures/1/11111111111111111111111111111111.png'],'error'=>[UPLOAD_ERR_OK],'size'=>[100]];
 rejected(fn()=>$validate->invoke(new UploadService(),$fake,'1'),'Lokal filsti accepteres ikke som HTTP-upload');
 $fake['error']=[UPLOAD_ERR_PARTIAL];rejected(fn()=>$validate->invoke(new UploadService(),$fake,'1'),'Delvis upload afvises');
 $fake['error']=[UPLOAD_ERR_INI_SIZE];rejected(fn()=>$validate->invoke(new UploadService(),$fake,'1'),'Serverstørrelsesfejl giver valideringsfejl');
 rejected(fn()=>$validate->invoke(new UploadService(),$fake,'2'),'Afkortet filantal afvises');
}finally{
 $q=$db->prepare('UPDATE companies SET active=0 WHERE id=:id');$q->execute(['id'=>$companyId]);Session::clear();session_destroy();
}
echo $checks." fase 5-domænetjek bestået. Kun fiktive fixtures gemt.\n";
