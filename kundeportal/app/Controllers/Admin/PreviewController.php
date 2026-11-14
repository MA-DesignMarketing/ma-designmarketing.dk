<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\{Auth, Request, Response, Session};
use App\Models\Company;

final class PreviewController
{
    public function start(Request $request, string $id): void
    {
        $company = ctype_digit($id) && strlen($id) <= 18 ? (new Company())->find((int) $id) : null;
        if (!$company) {
            Response::error(404);
        }
        if (!$company['active']) {
            Session::flash('Aktivér kunden, før du åbner kundevisningen.', 'error');
            Response::redirect('/admin/kunder/' . $company['id']);
        }
        session_regenerate_id(true);
        $_SESSION['preview_company_id'] = (int) $company['id'];
        Response::redirect($request->input('destination')==='/brand'?'/brand':'/');
    }

    public function stop(Request $request): void
    {
        // Denne ene adminhandling skal også være tilgængelig inde i kundevisningen.
        if ((Auth::user()['role'] ?? '') !== 'admin') {
            Response::error(403);
        }
        $companyId = (int) ($_SESSION['preview_company_id'] ?? 0);
        unset($_SESSION['preview_company_id']);
        session_regenerate_id(true);
        Session::flash('Du er tilbage i dit arbejdsrum.');
        Response::redirect($companyId > 0 ? '/admin/kunder/' . $companyId : '/admin');
    }
}
