<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\{Auth, Request, Response};

final class RequireAdmin
{
    public function handle(Request $request): void
    {
        if ((Auth::user()['role'] ?? '') !== 'admin' || Auth::isPreviewing()) {
            Response::error(403);
        }
    }
}
