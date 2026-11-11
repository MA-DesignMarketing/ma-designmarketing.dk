<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\{FormState, Request, Response, Session};
use App\Models\Agreement;
use App\Services\AgreementValidation;

final class AgreementsController extends AdminController
{
    public function edit(Request $request, string $id): void
    {
        $company = $this->company($id);
        $agreement = (new Agreement())->forCompany((int) $company['id']);
        $defaults = $agreement ?? array_fill_keys(['title','description','task_overview','terms_text','latest_invoice_url','latest_invoice_label'], '');
        $state = FormState::pull('agreement:' . $company['id'], $defaults);
        $this->render('companies/agreement', $state + ['title' => 'Aftale · ' . $company['name'], 'company' => $company, 'tab' => 'agreement']);
    }

    public function update(Request $request, string $id): void
    {
        $company = $this->company($id);
        [$values, $errors] = AgreementValidation::agreement($request);
        if ($errors) {
            FormState::save('agreement:' . $company['id'], $values, $errors);
        } else {
            (new Agreement())->save((int) $company['id'], $values);
            Session::flash('Kundens aftale er gemt.');
        }
        Response::redirect('/admin/kunder/' . $company['id'] . '/aftale');
    }
}
