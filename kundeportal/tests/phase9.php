<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require dirname(__DIR__).'/app/bootstrap.php';
use App\Core\{Config,Database};
use App\Models\{Company,CompanyModule,Meter,TimeEntry};
use App\Services\MeterService;
if(!str_contains(strtolower(Config::get('database')['name']),'test')){throw new RuntimeException('Kun isoleret testdatabase.');}
$checks=0;
function check(bool $value,string $label):void{global $checks;if(!$value){throw new RuntimeException($label);}$checks++;}
$db=Database::connection();$db->beginTransaction();
try{
 $company=['name'=>'Fase 9-advarsel','cvr'=>'','contact_email'=>'phase9@example.test','active'=>1,'approval_enabled'=>0,'auto_approve_hours'=>''];
 $id=(new Company())->create($company);(new CompanyModule())->replace($id,['agreement']);
 $meter=(new Meter())->save($id,['name'=>'Timer','unit'=>'timer','quantity'=>'10','period'=>'until_used','rate'=>'','source'=>'manual','warn_percent'=>'80','sort_order'=>'0','active'=>1]);
 $entry=['meter_id'=>$meter,'entry_date'=>date('Y-m-d'),'description'=>'Fiktiv test','amount'=>'7.99'];
 (new TimeEntry())->save($id,$entry,1);$service=new MeterService(static fn():bool=>throw new RuntimeException('Ingen mail i dashboard.'));
 $own=fn():array=>array_values(array_filter($service->warningDashboard(),fn(array $row):bool=>$row['company_id']===$id));
 check($own()===[],'Under advarselsgrænsen vises ikke');
 (new TimeEntry())->save($id,array_replace($entry,['amount'=>'0.01']),1);
 check(count($own())===1&&$own()[0]['percent']===80.0,'Præcis advarselsgrænse vises med korrekt procent');
 (new CompanyModule())->replace($id,[]);check($own()===[],'Deaktiveret aftalemodul skjuler advarsel');
 (new CompanyModule())->replace($id,['agreement']);(new Company())->update($id,array_replace($company,['active'=>0]));check($own()===[],'Inaktiv kunde skjules');
 echo "$checks fase 9-domænetjek bestået.\n";
}finally{$db->rollBack();}
