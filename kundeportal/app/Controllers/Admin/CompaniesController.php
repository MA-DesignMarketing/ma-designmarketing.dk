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
            'name' => '', 'cvr' => '', 'contact_email' => '', 'active' => 1,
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
        $db = Database::connection();
        $db->beginTransaction();
        try {
            $id = (new Company())->create($values);
            (new CompanyModule())->replace($id, $values['modules']);
            $db->commit();
        } catch (\Throwable $error) {
            $db->rollBack();
            throw $error;
        }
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
            (new Company())->update((int) $company['id'], $values);
            Session::flash('Kundens oplysninger er gemt.');
        }
        Response::redirect('/admin/kunder/' . $company['id']);
    }
}
