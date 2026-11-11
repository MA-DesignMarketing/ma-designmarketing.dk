<?php
declare(strict_types=1);

namespace App\Controllers\Client;

use App\Core\{Auth, Request, View};
use App\Middleware\RequireModule;
use App\Models\{Agreement, CompanyModule, CompanyResource};
use App\Services\MeterService;

final class AgreementController
{
    public function show(Request $request): void
    {
        (new RequireModule('agreement'))->handle($request);
        $companyId = Auth::companyId();
        $service = new MeterService();
        $service->checkCompany($companyId);
        View::render('client/agreement', [
            'title' => 'Din aftale', 'user' => Auth::clientUser(),
            'company' => (new CompanyResource())->findOwned('companies', $companyId),
            'modules' => (new CompanyModule())->enabled($companyId),
            'agreement' => (new Agreement())->forCompany($companyId),
            'summaries' => $service->forCompany($companyId, true),
        ], 'client');
    }
}
