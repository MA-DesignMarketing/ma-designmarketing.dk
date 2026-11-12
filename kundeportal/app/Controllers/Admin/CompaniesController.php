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
        $state = FormState::pull('company:new', [
            'color'=>\App\Services\CompanyColor::suggested(count((new Company())->all())),
            'contact_name'=>'','contact_phone'=>'','internal_note'=>'','name' => '', 'cvr' => '', 'contact_email' => '', 'active' => 1,
            'approval_enabled' => 1, 'auto_approve_hours' => '48', 'modules' => ['agreement', 'contact'],
        ]);
        $this->render('companies/create', $state + ['title' => 'Opret kunde']);
    }

    public function store(Request $request): void
    {
        $values = AdminValidation::companyInput($request);
        $modules = $request->inputArray('modules');
        $errors = AdminValidation::company($values) + AdminValidation::modules($modules);
        $values['modules'] = array_values(array_filter($modules, 'is_string'));
        if ($errors) {
            FormState::save('company:new', $values, $errors);
            Response::redirect('/admin/kunder/ny');
        }
        try{$id=(new \App\Services\CompanyService())->save($values,null,$request->uploads('contract'));}
        catch(\DomainException $error){FormState::save('company:new',$values,[$error->getMessage()]);Response::redirect('/admin/kunder/ny');}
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
}
