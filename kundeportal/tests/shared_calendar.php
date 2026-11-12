<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require dirname(__DIR__).'/app/bootstrap.php';
use App\Core\Request;
use App\Services\{CompanyColor,DashboardPeriod,AdminValidation};
$count=0;
function verify(bool $ok,string $label):void{global $count;if(!$ok){throw new RuntimeException($label);} $count++;}
foreach(['#abc'=>'#AABBCC','#a65d3b'=>'#A65D3B',' #FeA '=>'#FFEEAA'] as $input=>$expected){verify(CompanyColor::normalize($input)===$expected,'HEX-normalisering');}
foreach(['red','#AB','#ABCDE','#1234567','#GGGGGG','"><script>'] as $input){verify(CompanyColor::normalize($input)===null,'Ugyldig HEX afvises');}
verify(CompanyColor::isLight('#FFFFFF'),'Hvid giver advarsel');verify(!CompanyColor::isLight('#332620'),'Mørk farve giver ikke advarsel');
$_GET=['visning'=>'uge','uge'=>'2026-W47'];$p=DashboardPeriod::fromRequest(new Request());
verify($p['start']->format('Y-m-d')==='2026-11-16'&&$p['end']->format('Y-m-d')==='2026-11-23','Mandag til mandag');
verify($p['label']==='Uge 47 · 16.–22. nov 2026','Dansk ugetitel');
$_GET=['visning'=>'uge','uge'=>'2026-W53'];$p=DashboardPeriod::fromRequest(new Request());verify($p['nextQuery']['uge']==='2027-W01','ISO-årsskift');
$_GET=['visning'=>'uge','uge'=>'2026-W13'];$p=DashboardPeriod::fromRequest(new Request());verify((new DateTimeImmutable($p['utc_end'],new DateTimeZone('UTC')))->getTimestamp()-(new DateTimeImmutable($p['utc_start'],new DateTimeZone('UTC')))->getTimestamp()===167*3600,'Uge omkring sommertid bruger dansk tid');
foreach([['visning'=>'uge','uge'=>'2025-W53'],['visning'=>'uge','uge'=>'2026-W00'],['visning'=>'uge','uge'=>'2026-W99'],['visning'=>'bad']] as $query){$_GET=$query;try{DashboardPeriod::fromRequest(new Request());throw new RuntimeException('Ugyldig uge accepteret');}catch(DomainException){verify(true,'Ugyldig uge afvist');}}
$_POST=['name'=>'Test','contact_name'=>'Emma','contact_email'=>'test@example.test','auto_approve_hours'=>'','color'=>'#abc'];$data=AdminValidation::companyInput(new Request());verify($data['color']==='#AABBCC'&&!AdminValidation::company($data),'Servervalidering af kort HEX');
$_POST['color']='bad';verify(isset(AdminValidation::company(AdminValidation::companyInput(new Request()))['color']),'Server afviser ugyldig farve');
echo $count." fælleskalender-domænetjek bestået.\n";
