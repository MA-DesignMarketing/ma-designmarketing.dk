<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\{FormState, Request, Response, Session};
use App\Models\{File, Folder, ShootPlan};
use App\Services\{ContentService, ContentValidation, UploadService};

final class ContentController extends AdminController
{
    public function index(Request $request, string $id): void
    {
        $company = $this->company($id);
        $this->render('companies/content', ['title' => 'Content · ' . $company['name'], 'company' => $company, 'tab' => 'content', 'adminView' => true, 'folders' => (new Folder())->forCompany((int)$company['id']), 'plans' => (new ShootPlan())->forCompany((int)$company['id'])]);
    }

    public function create(Request $request, string $id): void
    {
        $this->form($this->company($id), null);
    }

    public function edit(Request $request, string $id, string $folderId): void
    {
        $company = $this->company($id);
        $this->form($company, $this->folder($folderId, (int)$company['id']));
    }

    public function store(Request $request, string $id): void
    {
        $this->save($request, $this->company($id), null);
    }

    public function update(Request $request, string $id, string $folderId): void
    {
        $company = $this->company($id);
        $this->save($request, $company, $this->folder($folderId, (int)$company['id']));
    }

    private function form(array $company, ?array $folder): void
    {
        $state = FormState::pull('folder:' . $company['id'] . ':' . ($folder['id']??'new'), $folder??['name' => '', 'drive_url' => '', 'shared' => 0, 'version' => '0']);
        $this->render('companies/folder', $state + ['title' => $folder?'Redigér mappe':'Opret mappe', 'company' => $company, 'tab' => 'content', 'adminView' => true, 'folder' => $folder, ]);
    }

    private function save(Request $request, array $company, ?array $folder): void
    {
        [$values, $errors] = ContentValidation::folder($request);
        $base = '/admin/kunder/' . $company['id'] . '/content/mappe';
        if (!$errors) {
            try {
                $id = (new ContentService())->folder((int)$company['id'], $values, $folder?(int)$folder['id']:null,$request->uploads('image'));
                Session::flash('Mappen er gemt.');
                Response::redirect($base . '/' . $id);
            } catch (\DomainException $error) {
                $errors['folder'] = $error->getMessage();
            }
        }
        FormState::save('folder:' . $company['id'] . ':' . ($folder['id']??'new'), $values, $errors);
        Response::redirect($base . '/' . ($folder['id']??'ny'));
    }

    private function folder(string $id, int $companyId): array
    {
        $folder = ctype_digit($id) && strlen($id) <= 18?(new Folder())->findForCompany((int)$id, $companyId):null;
        if (!$folder) {
            Response::error(404);
        }
        return $folder;
    }
}
