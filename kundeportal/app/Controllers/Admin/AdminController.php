<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\{Auth, Response, View};
use App\Models\Company;

abstract class AdminController
{
    protected function company(string $id): array
    {
        $company = ctype_digit($id) && strlen($id) <= 18 ? (new Company())->find((int) $id) : null;
        if (!$company) {
            Response::error(404);
        }
        return $company;
    }

    protected function render(string $template, array $data, string $layout = 'admin'): void
    {
        View::render('admin/' . $template, $data + ['user' => Auth::user()], $layout);
    }
}
