<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\{Auth, Request, Response};
use App\Models\CompanyModule;

final class RequireModule
{
    public function __construct(private string $module) {}

    public function handle(Request $request): void
    {
        if (!in_array($this->module, (new CompanyModule())->enabled(Auth::companyId()), true)) {
            Response::error(404);
        }
    }
}
