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
        $resourceRequest=str_starts_with($request->path(),'/brand/fil/')||str_starts_with($request->path(),'/fil/')||str_starts_with($request->path(),'/mappebillede/')||preg_match('~^/admin/kunder/[0-9]+/kontrakt$~D',$request->path());
        if ($request->method() === 'GET' && !$resourceRequest && !Auth::isPreviewing()) {
            if($user['role']==='admin'){(new \App\Services\LeadService())->cleanup();}
            (new \App\Services\MessageService())->flush($user['role'] === 'client' ? (int) $user['company_id'] : null);
            (new \App\Services\ApprovalService())->check($user['role'] === 'client' ? (int) $user['company_id'] : null);
        }
    }
}
