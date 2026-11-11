<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\{Csrf, Request, Response};

final class VerifyCsrf
{
    public function handle(Request $request): void
    {
        if ($request->method() === 'POST' && !Csrf::valid($request->input('_token'))) {
            Response::error(419);
        }
    }
}
