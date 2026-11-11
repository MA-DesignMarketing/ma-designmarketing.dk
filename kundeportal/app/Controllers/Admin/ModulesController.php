<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\{Database, FormState, Request, Response, Session};
use App\Models\{Company, CompanyModule};
use App\Services\AdminValidation;

final class ModulesController extends AdminController
{
    public function edit(Request $request, string $id): void
    {
        $company = $this->company($id);
        $state = FormState::pull('modules:' . $company['id'], ['modules' => (new CompanyModule())->enabled((int) $company['id'])]);
        $this->render('companies/modules', $state + ['title' => 'Moduler · ' . $company['name'], 'company' => $company, 'tab' => 'modules']);
    }

    public function update(Request $request, string $id): void
    {
        $company = $this->company($id);
        $modules = $request->inputArray('modules');
        $errors = AdminValidation::modules($modules);
        if ($errors) {
            FormState::save('modules:' . $company['id'], ['modules' => array_values(array_filter($modules, 'is_string'))], $errors);
        } else {
            $db = Database::connection();
            $db->beginTransaction();
            try {
                (new Company())->find((int) $company['id'], true);
                (new CompanyModule())->replace((int) $company['id'], $modules);
                $db->commit();
            } catch (\Throwable $error) {
                $db->rollBack();
                throw $error;
            }
            Session::flash('Kundens moduler er gemt. Menuen er opdateret med det samme.');
        }
        Response::redirect('/admin/kunder/' . $company['id'] . '/moduler');
    }
}
