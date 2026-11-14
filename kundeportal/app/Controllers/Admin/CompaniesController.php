<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\{Database, FormState, Request, Response, Session};
use App\Models\{Company, CompanyModule};
use App\Services\AdminValidation;

final class CompaniesController extends AdminController
{
    public function index(Request $request): void
    {
        $this->render('companies/index', ['title' => 'Dine kunder', 'companies' => (new Company())->all()]);
    }

    public function create(Request $request): void
    {
        $lead=$request->query('lead_id')!==''?$this->leadForCreation($request->query('lead_id')):null;
        $defaults=[
            'color'=>\App\Services\CompanyColor::suggested(count((new Company())->all())),
            'contact_name'=>'','contact_phone'=>'','internal_note'=>'','name' => '', 'cvr' => '', 'contact_email' => '', 'active' => 1,
            'approval_enabled' => 1, 'auto_approve_hours' => '48', 'modules' => ['agreement', 'contact'],
        ];
        if($lead){$defaults=array_replace($defaults,['lead_id'=>(string)$lead['id'],'name'=>$lead['company_name'],'contact_name'=>$lead['contact_name'],'contact_email'=>$lead['email'],'contact_phone'=>$lead['phone']]);}
        $suggestedMeter=$lead&&$lead['service']==='grafisk-design'?['hours'=>json_decode($lead['details'],true,512,JSON_THROW_ON_ERROR)['hours'],'rate'=>(float)$lead['estimated_price']/json_decode($lead['details'],true,512,JSON_THROW_ON_ERROR)['hours']]:null;
        if($suggestedMeter){$defaults['create_lead_meter']='1';}
        $state=FormState::pull('company:new'.($lead?':'.$lead['id']:''),$defaults);
        $this->render('companies/create', $state + ['title' => 'Opret kunde','suggestedMeter'=>$suggestedMeter]);
    }

    public function store(Request $request): void
    {
        $lead=$request->input('lead_id')!==''?$this->leadForCreation($request->input('lead_id')):null;
        $formKey='company:new'.($lead?':'.$lead['id']:'');
        $createPath='/admin/kunder/ny'.($lead?'?lead_id='.$lead['id']:'');
        $values = AdminValidation::companyInput($request);
        if($lead){$values['lead_id']=(string)$lead['id'];$values['create_lead_meter']=$request->input('create_lead_meter')==='1'?'1':'0';}
        $modules = $request->inputArray('modules');
        $errors = AdminValidation::company($values) + AdminValidation::modules($modules);
        $values['modules'] = array_values(array_filter($modules, 'is_string'));
        if ($errors) {
            FormState::save($formKey, $values, $errors);
            Response::redirect($createPath);
        }
        try{$id=(new \App\Services\CompanyService())->save($values,null,$request->uploads('contract'));}
        catch(\DomainException $error){FormState::save($formKey,$values,[$error->getMessage()]);Response::redirect($createPath);}
        Session::flash('Kunden er oprettet. Du kan nu oprette kundens brugere.');
        Response::redirect('/admin/kunder/' . $id . '/brugere');
    }

    public function edit(Request $request, string $id): void
    {
        $company = $this->company($id);
        $state = FormState::pull('company:' . $company['id'], $company);
        $this->render('companies/edit', $state + ['title' => $company['name'], 'company' => $company, 'tab' => 'company']);
    }

    public function update(Request $request, string $id): void
    {
        $company = $this->company($id);
        $values = AdminValidation::companyInput($request);
        $errors = AdminValidation::company($values);
        if ($errors) {
            FormState::save('company:' . $company['id'], $values, $errors);
        } else {
            try{(new \App\Services\CompanyService())->save($values,(int)$company['id'],$request->uploads('contract'));Session::flash('Kundens oplysninger er gemt.');}
            catch(\DomainException $error){FormState::save('company:'.$company['id'],$values,[$error->getMessage()]);}
        }
        Response::redirect('/admin/kunder/' . $company['id']);
    }
    private function leadForCreation(string $id): array
    {
        $lead=ctype_digit($id)&&strlen($id)<=18?(new \App\Models\Lead())->find((int)$id):null;
        if(!$lead){Response::error(404);}
        if($lead['company_id']!==null){Response::redirect('/admin/kunder/'.$lead['company_id']);}
        return $lead;
    }

}
