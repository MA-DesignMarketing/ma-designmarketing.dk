<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\{Auth, Request, View};

final class DashboardController
{
    public function index(Request $request): void
    {
        $companies=(new \App\Models\Company())->all();
        try{
            $period=\App\Services\ContentPeriod::month($request->query('maaned',date('Y-m')));
            $calendarIds=\App\Services\DashboardFilter::selection($request,'calendar_companies',$companies);
            $reviewIds=\App\Services\DashboardFilter::selection($request,'review_companies',$companies);
        }catch(\DomainException){\App\Core\Response::error(404);}
        $days=[];
        foreach((new \App\Models\Post())->acrossCompanies($period,$calendarIds) as $post){$days[substr(\App\Services\ContentPeriod::localInput($post['publish_at']),0,10)][]=$post;}
        $reviewPosts=array_values(array_filter((new \App\Models\Post())->reviewDashboard(),fn(array $post):bool=>in_array((int)$post['company_id'],$reviewIds,true)));
        View::render('admin/dashboard', ['calendarAll'=>\App\Services\DashboardFilter::isAll($request,'calendar_companies'),'reviewAll'=>\App\Services\DashboardFilter::isAll($request,'review_companies'),'companies'=>$companies,'period'=>$period,'calendarIds'=>$calendarIds,'reviewIds'=>$reviewIds,'calendarDays'=>$days,'reviewPosts'=>$reviewPosts,'warningMeters'=>(new \App\Services\MeterService())->warningDashboard(),'title'=>'Dit arbejdsrum','user'=>Auth::user(),'upcomingShoots'=>(new \App\Models\ShootPlan())->upcoming()], 'admin');
    }
}
