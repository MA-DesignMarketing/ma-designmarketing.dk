<?php
declare(strict_types=1);

namespace App\Controllers\Client;

use App\Core\{Auth, Request, Response, View};
use App\Models\{CompanyModule, CompanyResource};
use App\Middleware\RequireModule;

final class OverviewController
{
    private function data(): array
    {
        return [
            'user' => Auth::clientUser(),
            'company' => (new CompanyResource())->findOwned('companies', Auth::companyId()),
            'modules' => (new CompanyModule())->enabled(Auth::companyId()),
        ];
    }

    public function index(Request $request): void
    {
        if (Auth::user()['role'] === 'admin' && !Auth::isPreviewing()) {
            Response::redirect('/admin');
        }
        View::render('client/overview', $this->data() + ['title' => 'Dit overblik'], 'client');
    }

    public function module(Request $request, string $module): void
    {
        (new RequireModule($module))->handle($request);
        View::render('client/module', $this->data() + ['title' => CompanyModule::LABELS[$module][0]], 'client');
    }
}
