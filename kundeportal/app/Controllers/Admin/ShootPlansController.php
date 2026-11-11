<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\{FormState, Request, Response, Session};
use App\Models\{Comment, Folder, ShootPlan};
use App\Services\{ContentPeriod, ContentService, ContentValidation};

final class ShootPlansController extends AdminController
{
    public function create(Request $request, string $id): void
    {
        $this->form($this->company($id), null);
    }

    public function edit(Request $request, string $id, string $planId): void
    {
        $company = $this->company($id);
        $this->form($company, $this->plan($planId, (int)$company['id']));
    }

    public function store(Request $request, string $id): void
    {
        $this->save($request, $this->company($id), null);
    }

    public function update(Request $request, string $id, string $planId): void
    {
        $company = $this->company($id);
        $this->save($request, $company, $this->plan($planId, (int)$company['id']));
    }

    public function comment(Request $request, string $id, string $planId): void
    {
        $company = $this->company($id);
        $plan = $this->plan($planId, (int)$company['id']);
        try {
            (new ContentService())->comment((int)$company['id'], (int)$plan['id'], $request->input('body'));
            Session::flash('Din kommentar er gemt.');
        } catch (\DomainException $error) {
            Session::flash($error->getMessage(), 'error');
        }
        Response::redirect('/admin/kunder/' . $company['id'] . '/content/shootplan/' . $plan['id']);
    }

    private function form(array $company, ?array $plan): void
    {
        $defaults = $plan??['title' => '', 'shoot_date' => null, 'location' => '', 'description' => '', 'checklist' => '', 'status' => 'draft', 'version' => '0'];
        $defaults['shoot_date'] = ContentPeriod::localInput($defaults['shoot_date']);
        $state = FormState::pull('shoot:' . $company['id'] . ':' . ($plan['id']??'new'), $defaults);
        $folders = $plan?array_values(array_filter((new Folder())->forCompany((int)$company['id']), static fn(array $folder):bool => (int)$folder['shoot_plan_id'] === (int)$plan['id'])):[];
        $this->render('companies/shoot-plan', $state + ['title' => $plan?'Redigér shootplan':'Opret shootplan', 'company' => $company, 'tab' => 'content', 'plan' => $plan, 'folders' => $folders, 'comments' => $plan?(new Comment())->forShootPlan((int)$plan['id'], (int)$company['id']):[], 'canComment' => true]);
    }

    private function save(Request $request, array $company, ?array $plan): void
    {
        [$values, $errors] = ContentValidation::shootPlan($request);
        $base = '/admin/kunder/' . $company['id'] . '/content/shootplan';
        if (!$errors) {
            try {
                $data = $values;
                $data['shoot_date'] = $values['shoot_utc'];
                $id = (new ContentService())->shootPlan((int)$company['id'], $data, $plan?(int)$plan['id']:null);
                Session::flash('Shootplanen er gemt.');
                Response::redirect($base . '/' . $id);
            } catch (\DomainException $error) {
                $errors['plan'] = $error->getMessage();
            }
        }
        FormState::save('shoot:' . $company['id'] . ':' . ($plan['id']??'new'), $values, $errors);
        Response::redirect($base . '/' . ($plan['id']??'ny'));
    }

    private function plan(string $id, int $companyId): array
    {
        $plan = ctype_digit($id) && strlen($id) <= 18?(new ShootPlan())->findForCompany((int)$id, $companyId):null;
        if (!$plan) {
            Response::error(404);
        }
        return $plan;
    }
}
