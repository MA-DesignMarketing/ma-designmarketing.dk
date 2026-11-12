<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require dirname(__DIR__).'/app/bootstrap.php';
use App\Core\{Auth,Config,Request,Session};
use App\Models\{Company,CompanyResource,User};
use App\Services\{ContentValidation,DashboardFilter,UploadService};
if(!str_contains(strtolower(Config::get('database')['name']),'test')){throw new RuntimeException('Kun isoleret testdatabase.');}
Session::start();$checks=0;
function check(bool $ok,string $label):void{global $checks;if(!$ok){throw new RuntimeException($label);}$checks++;}
foreach(['https://drive.google.com/drive/folders/example','HTTPS://DRIVE.GOOGLE.COM/file/d/example','https://drive.google.com:443/drive/folders/a'] as $url){check(ContentValidation::driveUrl($url),'Gyldigt Drive-link');}
foreach(['http://drive.google.com/a','https://drive.google.com.evil/a','https://drive.google.com@evil.test/a','javascript:alert(1)','https://drive.google.com:444/a','https://user@drive.google.com/a'] as $url){check(!ContentValidation::driveUrl($url),'Ugyldigt Drive-link');}
$html=linked_text('Hej <script>x</script> https://example.com/?a=1&b=2. javascript:alert(1)');
check(!str_contains($html,'<script>')&&str_contains($html,'&lt;script&gt;'),'Tekst escapes før linkning');
check(substr_count($html,'<a ')===1&&str_contains($html,'target="_blank" rel="noopener noreferrer nofollow"'),'Kun https bliver link med korrekt rel');
check(str_contains($html,'href="https://example.com/?a=1&amp;b=2"'),'Query escaping');
check(!str_contains(linked_text('https://example.com/" onclick="alert(1)'),'<a href="https://example.com/&quot; onclick='),'Citationstegn bryder ikke link');
check(substr_count(linked_text('http://example.test https://example.test'),'target="_blank"')===2,'Begge tilladte protokoller');
check(!str_contains(linked_text('ftp://example.test javascript:alert(1)'),'<a '),'Andre protokoller linkes ikke');
check(UploadService::attachmentLimit()===5*1024*1024,'Konfigureret beskedgrænse 5 MB');
Auth::login((new User())->find(2));$company=(new CompanyResource())->findOwned('companies',1);
foreach(['contact_name','contact_phone','internal_note','contract_stored_name','contract_original_name','contract_size'] as $key){check(!array_key_exists($key,$company),'Private kundefelter mangler i kundedata');}
Auth::login((new User())->find(1));$_SESSION['preview_company_id']=1;$preview=Auth::previewCompany();
check(!array_key_exists('internal_note',$preview)&&!array_key_exists('contract_stored_name',$preview),'Preview-projektion er også privat');unset($_SESSION['preview_company_id']);
$all=(new Company())->all();$_GET=[];check(count(DashboardFilter::selection(new Request(),'calendar_companies',$all))===count($all),'Standard alle kunder');
$_GET=['calendar_companies'=>['1']];check(DashboardFilter::selection(new Request(),'calendar_companies',$all)===[1],'Enkeltvalg');
$_GET=['calendar_companies'=>['1','2']];check(DashboardFilter::selection(new Request(),'calendar_companies',$all)===[1,2],'Flervalg');
check(!DashboardFilter::isAll(new Request(),'calendar_companies'),'Eksplicit flervalg forbliver et flervalg');
$_GET=['calendar_companies'=>['all']];check(DashboardFilter::isAll(new Request(),'calendar_companies'),'Alle bevares som særskilt URL-valg');
$_GET=['calendar_companies'=>['999999']];try{DashboardFilter::selection(new Request(),'calendar_companies',$all);check(false,'Ukendt kunde');}catch(DomainException){check(true,'Ukendt kunde afvises');}
echo "$checks rettelseskontroller bestået.\n";
