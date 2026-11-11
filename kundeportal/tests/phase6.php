<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require dirname(__DIR__).'/app/bootstrap.php';
use App\Core\{Config,Database};
use App\Models\MonthlyReport;
use App\Services\ReportService;
if(!str_contains(strtolower(Config::get('database')['name']),'test')){throw new RuntimeException('Kun isoleret testdatabase.');}
$checks=0;
function check(bool $value,string $message):void{global $checks;if(!$value){throw new RuntimeException($message);}$checks++;}
function rejected(callable $fn,string $message):void{try{$fn();}catch(DomainException){check(true,$message);return;}check(false,$message);}
$service=new ReportService();$model=new MonthlyReport();$db=Database::connection();
$created=[];
$month='2040-01';$values=array_fill_keys(array_keys(ReportService::METRICS),'10')+array_fill_keys(array_keys(ReportService::TEXTS),'<script>test</script>')+['version'=>'0','published'=>'0','top_posts'=>['','','']];
try{
 check(ReportService::engagement(['reach'=>0,'likes'=>1,'comments'=>2,'saves'=>3,'shares'=>4])===null,'Nul rækkevidde');
 check(ReportService::engagement(['reach'=>200,'likes'=>10,'comments'=>2,'saves'=>3,'shares'=>5])===10.0,'Engagement');
 check(ReportService::change(15,10)===['amount'=>5,'percent'=>50.0],'Stigning');
 check(ReportService::change(5,10)===['amount'=>-5,'percent'=>-50.0],'Fald');
 check(ReportService::change(1,0)['percent']===null,'Nulbaseline');
 check(ReportService::change(0,0)['percent']===0.0,'Uændret nul');
 rejected(fn()=>$service->save(2,$month,$values),'Designkunde uden modul');
 foreach(['-1','1.5','4294967296','1e3',''] as $bad){rejected(fn()=>$service->save(1,$month,array_replace($values,['reach'=>$bad])),'Ugyldigt tal');}
 rejected(fn()=>$service->save(1,$month,array_replace($values,['reach'=>[]])),'Array som tal');
 rejected(fn()=>$service->save(1,'2040-13',$values),'Ugyldig måned');
 rejected(fn()=>$service->save(1,$month,array_replace($values,['went_well'=>str_repeat('a',65536)])),'For lang tekst');
 rejected(fn()=>$service->save(1,$month,array_replace($values,['top_posts'=>['1','1','']])),'Dubletter');
 rejected(fn()=>$service->save(1,$month,array_replace($values,['top_posts'=>['1','','']])),'Forkert måned eller status');
 $q=$db->prepare('INSERT INTO posts (company_id,title,type,status,publish_at,caption,hashtags) VALUES (:company_id,:title,:type,:status,:publish_at,:caption,:hashtags)');
 foreach([[1,'published','2039-12-31 23:00:00'],[1,'published','2040-01-31 23:00:00'],[2,'published','2040-01-10 10:00:00'],[1,'idea','2040-01-10 10:00:00']] as [$owner,$status,$date]){$q->execute(['company_id'=>$owner,'title'=>'Fase 6-test','type'=>'post','status'=>$status,'publish_at'=>$date,'caption'=>'','hashtags'=>'']);$created[]=(string)$db->lastInsertId();}
 foreach([1,2,3] as $index){rejected(fn()=>$service->save(1,$month,array_replace($values,['top_posts'=>[$created[$index],'','']])),'Afviser næste måned, fremmed kunde eller kladde');}
 $values['top_posts']=[$created[0],'',''];
 $service->save(1,$month,$values);$draft=$model->month(1,$month,false);
 check(count($model->topPosts(1,(int)$draft['id']))===1,'Topopslag ved dansk månedsstart gemmes');
 check($model->topPosts(2,(int)$draft['id'])===[],'Topopslag filtreres på kunde');
 check($draft!==null && (int)$draft['version']===1,'Kladde oprettet');
 check($model->month(1,$month)===null,'Kladde skjult');
 check($model->month(2,$month,false)===null,'Kundeisolation');
 rejected(fn()=>$service->save(1,$month,$values),'Forældet version');
 $values['version']='1';$values['published']='1';$service->save(1,$month,$values);
 check($model->month(1,$month)!==null,'Publiceret');
 $values['version']='2';$values['published']='0';$service->save(1,$month,$values);
 check($model->month(1,$month)===null,'Afpubliceret');
 check(!$model->exposesImage(2,1),'Anden kundes fil');
 echo $checks." fase 6-kontroller bestået.\n";
}finally{$q=$db->prepare('DELETE FROM monthly_reports WHERE company_id=1 AND month=:month');$q->execute(['month'=>$month.'-01']);$q=$db->prepare('DELETE FROM posts WHERE id=:id');foreach($created as $id){$q->execute(['id'=>$id]);}}
