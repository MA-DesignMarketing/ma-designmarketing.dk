<?php
declare(strict_types=1);

namespace App\Controllers\Client;

use App\Core\{Auth, FormState, Request, Response, Session, View};
use App\Middleware\RequireModule;
use App\Models\{Comment, CompanyModule, CompanyResource, File, Folder, ShootPlan};
use App\Services\ContentService;

final class ContentController
{
    private function data(Request $request): array
    {
        (new RequireModule('content'))->handle($request);
        return ['title' => 'Dit content', 'user' => Auth::clientUser(), 'company' => (new CompanyResource())->findOwned('companies', Auth::companyId()), 'modules' => (new CompanyModule())->enabled(Auth::companyId()), 'adminView' => false];
    }

    public function index(Request $request): void
    {
        $data = $this->data($request);
        View::render('client/content', $data + ['folders' => (new Folder())->forCompany(Auth::companyId(), true), 'plans' => (new ShootPlan())->forCompany(Auth::companyId(), true)], 'client');
    }

    public function folder(Request $request, string $id): void
    {
        $data = $this->data($request);
        $folder = $this->ownedFolder($id);
        View::render('client/folder', $data + ['folder' => $folder, 'files' => (new File())->forFolder((int)$folder['id'], Auth::companyId())], 'client');
    }

    public function shoot(Request $request, string $id): void
    {
        $data = $this->data($request);
        $plan = $this->ownedPlan($id);
        $folders = array_values(array_filter((new Folder())->forCompany(Auth::companyId(), true), static fn(array $folder):bool => (int)$folder['shoot_plan_id'] === (int)$plan['id']));
        $state = FormState::pull('shoot-comment:' . $plan['id'], ['body' => '']);
        View::render('client/shoot-plan', $data + $state + ['plan' => $plan, 'folders' => $folders, 'comments' => (new Comment())->forShootPlan((int)$plan['id'], Auth::companyId()), 'canComment' => $plan['status'] === 'shared'], 'client');
    }

    public function comment(Request $request, string $id): void
    {
        $this->data($request);
        $plan = $this->ownedPlan($id);
        try {
            (new ContentService())->comment(Auth::companyId(), (int)$plan['id'], $request->input('body'));
            Session::flash('Din kommentar er gemt.');
        } catch (\DomainException $error) {
            FormState::save('shoot-comment:' . $plan['id'], ['body' => $request->input('body')], ['body' => $error->getMessage()]);
        }
        Response::redirect('/content/shootplan/' . $plan['id']);
    }

    private function ownedFolder(string $id): array
    {
        if (!ctype_digit($id) || strlen($id)>18) {
            Response::error(404);
        }
        $folder = (new Folder())->findForCompany((int)$id, Auth::companyId());
        if (!$folder || !(new Folder())->isVisible($folder)) {
            Response::error(404);
        }
        return $folder;
    }

    private function ownedPlan(string $id): array
    {
        if (!ctype_digit($id) || strlen($id)>18) {
            Response::error(404);
        }
        $plan = (new ShootPlan())->findForCompany((int)$id, Auth::companyId());
        if (!$plan || $plan['status'] === 'draft') {
            Response::error(404);
        }
        return $plan;
    }
}
