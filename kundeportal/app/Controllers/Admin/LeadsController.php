<?php
declare(strict_types=1);
namespace App\Controllers\Admin;
use App\Core\{FormState,Request,Response,Session};
use App\Models\{Lead,LeadStatusLog};
use App\Services\LeadService;

final class LeadsController extends AdminController
{
    public function index(Request $request): void
    {
        $status=$request->query('status');
        if($status!==''&&!isset(Lead::STATUSES[$status])){Response::error(404);}
        $service=$request->query('service');if($service!==''&&!isset(\App\Services\InquiryPricing::SERVICES[$service])){Response::error(404);}
        $model=new Lead();
        $this->render('leads/index',['title'=>'Forespørgsler','leads'=>$model->all(),'counts'=>$model->counts(),'selectedStatus'=>$status,'selectedService'=>$service]);
    }
    public function show(Request $request,string $id): void
    {
        $lead=$this->lead($id);
        $state=FormState::pull('lead:'.$lead['id'],['status'=>$lead['status'],'internal_note'=>$lead['internal_note'],'version'=>(string)$lead['version']]);
        $this->render('leads/show',$state+['title'=>$lead['company_name'],'lead'=>$lead,'history'=>(new LeadStatusLog())->forLead((int)$lead['id'])]);
    }
    public function update(Request $request,string $id): void
    {
        $lead=$this->lead($id);$values=['status'=>$request->input('status'),'internal_note'=>trim($request->input('internal_note')),'version'=>$request->input('version')];
        try{(new LeadService())->update((int)$lead['id'],$this->version($values['version']),$values['status'],$values['internal_note']);Session::flash('Forespørgslen er gemt.');}
        catch(\DomainException $error){FormState::save('lead:'.$lead['id'],$values,[$error->getMessage()]);Response::redirect('/admin/forespoergsler/'.$lead['id']);}
        Response::redirect('/admin/forespoergsler'.($values['status']==='lost'?'':'/'.$lead['id']));
    }
    public function delete(Request $request,string $id): void
    {
        $lead=$this->lead($id);
        if($request->input('confirm')!=='delete'){Response::error(400);}
        try{(new LeadService())->delete((int)$lead['id'],$this->version($request->input('version')));Session::flash('Forespørgslen er slettet.');}
        catch(\DomainException $error){Session::flash($error->getMessage(),'error');Response::redirect('/admin/forespoergsler/'.$lead['id']);}
        Response::redirect('/admin/forespoergsler');
    }
    private function version(string $version): int
    {
        if(!ctype_digit($version)||strlen($version)>10){throw new \DomainException('Genindlæs forespørgslen, og prøv igen.');}return (int)$version;
    }
    private function lead(string $id): array
    {
        $lead=ctype_digit($id)&&strlen($id)<=18?(new Lead())->find((int)$id):null;
        if(!$lead){Response::error(404);}return $lead;
    }
}
