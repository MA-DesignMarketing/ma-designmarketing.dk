<?php
declare(strict_types=1);

namespace App\Controllers\Client;

use App\Core\{Auth, Request, Response, View};
use App\Models\{CompanyModule, CompanyResource, Message, MonthlyReport, Post};
use App\Services\MeterService;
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
        $data = $this->data();
        $companyId = (int) $data['company']['id'];
        $modules = $data['modules'];
        $service = new MeterService();
        $service->checkCompany($companyId);
        $data['summaries'] = in_array('agreement', $modules, true) ? $service->forCompany($companyId) : [];
        $data['awaiting'] = in_array('content_plan', $modules, true) && $data['company']['approval_enabled'] ? (new Post())->awaitingCount($companyId) : null;
        $data['nextPost'] = in_array('content_plan', $modules, true) ? (new Post())->next($companyId, gmdate('Y-m-d H:i:s')) : null;
        $data['unread'] = in_array('contact', $modules, true) ? (new Message())->unreadForClient($companyId) : null;
        $data['latestReport'] = in_array('analytics', $modules, true) ? (new MonthlyReport())->latest($companyId) : null;
        View::render('client/overview', $data + ['title' => 'Dit overblik'], 'client');
    }

    public function module(Request $request, string $module): void
    {
        (new RequireModule($module))->handle($request);
        View::render('client/module', $this->data() + ['title' => CompanyModule::LABELS[$module][0]], 'client');
    }
}
