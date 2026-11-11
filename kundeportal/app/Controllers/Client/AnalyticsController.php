<?php
declare(strict_types=1);
namespace App\Controllers\Client;
use App\Core\{Auth,Request,Response,View};
use App\Middleware\RequireModule;
use App\Models\{CompanyModule,CompanyResource,MonthlyReport};
use App\Services\ContentPeriod;
final class AnalyticsController
{
    public function index(Request $request): void {$this->show($request);}
    public function show(Request $request,?string $month=null): void
    {
        (new RequireModule('analytics'))->handle($request);$id=Auth::companyId();$model=new MonthlyReport();$reports=$model->listing($id);
        $report=null;$previous=null;$topPosts=[];$history=[];
        if($month!==null){try{$period=ContentPeriod::month($month);}catch(\DomainException){Response::error(404);}$report=$model->month($id,$month);if(!$report){Response::error(404);}$previous=$model->month($id,$period['previous']);$topPosts=$model->topPosts($id,(int)$report['id']);foreach($topPosts as &$post){$post['image_id']=$model->image($id,$post);}unset($post);
            $byMonth=[];foreach($reports as $item){$byMonth[substr($item['month'],0,7)]=$item;}
            for($i=11;$i>=0;$i--){$key=$period['start']->modify('-'.$i.' months')->format('Y-m');$history[$key]=$byMonth[$key]??null;}
        }
        View::render('client/analytics',['title'=>'Din analyse','user'=>Auth::clientUser(),'company'=>(new CompanyResource())->findOwned('companies',$id),'modules'=>(new CompanyModule())->enabled($id),'reports'=>$reports,'report'=>$report,'previous'=>$previous,'topPosts'=>$topPosts,'history'=>$history],'client');
    }
}
