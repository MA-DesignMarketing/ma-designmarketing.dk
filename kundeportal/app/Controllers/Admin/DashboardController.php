<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\{Auth, Request, View};

final class DashboardController
{
    public function index(Request $request): void
    {
        View::render('admin/dashboard', ['title' => 'Dit arbejdsrum', 'user' => Auth::user(), 'reviewPosts' => (new \App\Models\Post())->reviewDashboard()], 'admin');
    }
}
