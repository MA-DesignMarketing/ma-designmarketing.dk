<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\{Auth, Request, View};

final class DashboardController
{
    public function index(Request $request): void
    {
        View::render('admin/dashboard', ['warningMeters' => (new \App\Services\MeterService())->warningDashboard(), 'unreadMessages' => (new \App\Models\Message())->unreadForAdmin(), 'title' => 'Dit arbejdsrum', 'user' => Auth::user(), 'upcomingShoots' => (new \App\Models\ShootPlan())->upcoming(), 'reviewPosts' => (new \App\Models\Post())->reviewDashboard()], 'admin');
    }
}
