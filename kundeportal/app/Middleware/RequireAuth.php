<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\{Auth, Request, Response, Session};

final class RequireAuth
{
    public function handle(Request $request): void
    {
        $user = Auth::user();
        if (!$user) {
            Session::flash('Log ind for at se din portal.');
            Response::redirect('/login');
        }
        if ($user['must_change_password'] && !in_array($request->path(), ['/konto', '/logout'], true)) {
            Session::flash('Vælg din egen adgangskode, før du fortsætter.');
            Response::redirect('/konto');
        }
    }
}
