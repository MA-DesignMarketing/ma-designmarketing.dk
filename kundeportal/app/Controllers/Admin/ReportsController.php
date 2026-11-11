<?php
declare(strict_types=1);
namespace App\Controllers\Admin;
use App\Core\{FormState,Request,Response,Session};
use App\Models\{CompanyModule,MonthlyReport,Post};
use App\Services\{ContentPeriod,ReportService};
final class ReportsController extends AdminController
{
    public function index(Request $request,string $id): void
    {
        $company=$this->company($id);
        $chosen=$request->query('maaned',date('Y-m'));
        try{ContentPeriod::month($chosen);}catch(\DomainException){$chosen=date('Y-m');}
        $this->render('reports/index',['chosen'=>$chosen,'title'=>'Analyse','company'=>$company,'tab'=>'analytics','enabled'=>in_array('analytics',(new CompanyModule())->enabled((int)$id),true),'reports'=>(new MonthlyReport())->listing((int)$id,false)]);
    }
    public function edit(Request $request,string $id,string $month): void
    {
        $company=$this->company($id);try{$period=ContentPeriod::month($month);}catch(\DomainException){Response::error(404);}
        if(!in_array('analytics',(new CompanyModule())->enabled((int)$id),true)){Response::redirect('/admin/kunder/'.$id.'/analyse');}
        $model=new MonthlyReport();$report=$model->month((int)$id,$month,false);
        $defaults=$report??array_fill_keys(array_keys(ReportService::METRICS),'0')+array_fill_keys(array_keys(ReportService::TEXTS),'')+['version'=>'0','published'=>'0'];
        $defaults['top_posts']=['','',''];foreach($report?$model->topPosts((int)$id,(int)$report['id']):[] as $post){$defaults['top_posts'][(int)$post['rank']-1]=(string)$post['id'];}
        $state=FormState::pull('report:'.$id.':'.$month,$defaults);
        $this->render('reports/edit',$state+['title'=>'Månedsanalyse','company'=>$company,'tab'=>'analytics','period'=>$period,'posts'=>array_filter((new Post())->inMonth((int)$id,$period),fn(array $post):bool=>$post['status']==='published')]);
    }
    public function update(Request $request,string $id,string $month): void
    {
        $this->company($id);try{ContentPeriod::month($month);}catch(\DomainException){Response::error(404);}
        $values=[];foreach(ReportService::METRICS+ReportService::TEXTS+['version'=>'','published'=>''] as $key=>$label){$values[$key]=$request->input($key);}$values['top_posts']=$request->inputArray('top_posts');
        try{(new ReportService())->save((int)$id,$month,$values);Session::flash($values['published']==='1'?'Analysen er publiceret til kunden.':'Analysen er gemt som kladde.');}
        catch(\DomainException $e){FormState::save('report:'.$id.':'.$month,$values,[$e->getMessage()]);}
        Response::redirect('/admin/kunder/'.$id.'/analyse/'.$month);
    }
}
