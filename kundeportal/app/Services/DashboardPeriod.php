<?php
declare(strict_types=1);
namespace App\Services;
use App\Core\{Config,Request};
use DateTimeImmutable;
use DateTimeZone;

final class DashboardPeriod
{
    public static function fromRequest(Request $request): array
    {
        $zone = new DateTimeZone((string)Config::get('timezone', 'Europe/Copenhagen'));
        $today = new DateTimeImmutable('today', $zone);
        $view = $request->query('visning', 'maaned');
        if (!in_array($view, ['maaned', 'uge'], true)) { throw new \DomainException('Vælg måned eller uge.'); }
        if ($view === 'maaned') {
            $period = ContentPeriod::month($request->query('maaned', $today->format('Y-m')));
            $period['previousQuery'] = ['visning'=>'maaned','maaned'=>$period['previous']];
            $period['nextQuery'] = ['visning'=>'maaned','maaned'=>$period['next']];
        } else {
            $key = $request->query('uge', $today->format('o-\WW'));
            if (!preg_match('/^([0-9]{4})-W([0-9]{2})$/D', $key, $m) || (int)$m[1]<1000 || (int)$m[1]>9998) {
                throw new \DomainException('Vælg en gyldig uge.');
            }
            $start = $today->setISODate((int)$m[1], (int)$m[2], 1);
            if ($start->format('o-\WW') !== $key) { throw new \DomainException('Vælg en gyldig uge.'); }
            $end = $start->modify('+1 week');
            $utc = new DateTimeZone('UTC');
            $period = ['key'=>$key,'start'=>$start,'end'=>$end,'utc_start'=>$start->setTimezone($utc)->format('Y-m-d H:i:s'),'utc_end'=>$end->setTimezone($utc)->format('Y-m-d H:i:s')];
            $period['label'] = self::weekLabel($start);
            $period['previousQuery'] = ['visning'=>'uge','uge'=>$start->modify('-1 week')->format('o-\WW')];
            $period['nextQuery'] = ['visning'=>'uge','uge'=>$end->format('o-\WW')];
        }
        return $period + ['view'=>$view,'month'=>$period['start']->format('Y-m'),'week'=>($view==='maaned'&&$today->format('Y-m')===$period['start']->format('Y-m')?$today:$period['start'])->format('o-\WW'),'today'=>$today->format('Y-m-d'),'todayQuery'=>$view==='uge'?['visning'=>'uge','uge'=>$today->format('o-\WW')]:['visning'=>'maaned','maaned'=>$today->format('Y-m')]];
    }
    public static function weekLabel(DateTimeImmutable $start): string
    {
        $last = $start->modify('+6 days');
        $months = [1=>'jan',2=>'feb',3=>'mar',4=>'apr',5=>'maj',6=>'jun',7=>'jul',8=>'aug',9=>'sep',10=>'okt',11=>'nov',12=>'dec'];
        $end = $last->format('j').'. '.$months[(int)$last->format('n')].' '.$last->format('Y');
        $first = $start->format('j').'.';
        if ($start->format('Y-m') !== $last->format('Y-m')) { $first .= ' '.$months[(int)$start->format('n')]; }
        if ($start->format('Y') !== $last->format('Y')) { $first .= ' '.$start->format('Y'); }
        return 'Uge '.(int)$start->format('W').' · '.$first.'–'.$end;
    }
}
