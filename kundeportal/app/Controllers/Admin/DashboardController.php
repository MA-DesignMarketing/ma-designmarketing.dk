<?php
declare(strict_types=1);
namespace App\Controllers\Admin;

use App\Core\{Auth, Request, Response, View};
use App\Models\{Company, Post, ShootPlan};
use App\Services\{CalendarFilters, ContentPeriod, DashboardPeriod, MeterService};

final class DashboardController
{
    public function index(Request $request): void
    {
        $companies = array_values(array_filter((new Company())->all(), static fn(array $c):bool => (bool)$c['active']));
        $allIds = array_map('intval', array_column($companies, 'id'));
        try {
            $period = DashboardPeriod::fromRequest($request);
            $raw = $request->query('kunder');
            // Gamle kalenderlinks bruger stadig det fælles filter ved første indlæsning.
            if ($raw === '' && $request->queryArray('calendar_companies')) {
                $legacy = $request->queryArray('calendar_companies');
                foreach($legacy as $value){if(!is_string($value)){throw new \DomainException('Ugyldigt kundefilter.');}}
                $raw = in_array('all', $legacy, true) ? '' : implode(',', $legacy);
            }
            $calendarAll = $raw === '' || $raw === 'all';
            $calendarIds = $allIds;
            if (!$calendarAll) {
                if (strlen($raw)>4000 || !preg_match('/^[0-9]+(?:,[0-9]+)*$/D', $raw)) { throw new \DomainException('Ugyldigt kundefilter.'); }
                $calendarIds = array_values(array_unique(array_map('intval', explode(',', $raw))));
                if (array_diff($calendarIds, $allIds)) { throw new \DomainException('Vælg aktive kunder.'); }
            }
            $filters=CalendarFilters::fromRequest($request,$calendarAll?[]:$calendarIds);
        } catch (\DomainException) { Response::error(404); }
        $days = [];
        $periodPosts=(new Post())->acrossCompanies($period,$allIds);
        foreach ($periodPosts as $post) {
            $days[substr(ContentPeriod::localInput($post['publish_at']), 0, 10)][] = $post;
        }
        View::render('admin/dashboard', [
            'postOverlay'=>true,'sharedCalendar'=>true,'calendarAll'=>$calendarAll,'calendarIds'=>$calendarIds,
            'calendarVisibleCount'=>count(array_filter($periodPosts,[$filters,'matches'])),'filters'=>$filters,'filterCounts'=>$filters->counts($periodPosts,$allIds),
            'companies'=>$companies,'period'=>$period,'calendarDays'=>$days,
            'reviewPosts'=>(new Post())->reviewDashboard(), 'warningMeters'=>(new MeterService())->warningDashboard(),
            'title'=>'Dit arbejdsrum','user'=>Auth::user(),'upcomingShoots'=>(new ShootPlan())->upcoming(),
        ], 'admin');
    }
}
