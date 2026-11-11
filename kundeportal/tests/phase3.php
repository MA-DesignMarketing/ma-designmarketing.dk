<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\{Auth, Config, Database, Request};
use App\Models\{Company, CompanyModule, Meter, MeterWarning, TimeEntry, User};
use App\Services\{AgreementValidation, MeterService};

if (!str_contains(strtolower((string) Config::get('database')['name']), 'test')) {
    throw new RuntimeException('Kun en isoleret testdatabase med seed-data.');
}
$checks = 0;
function check(bool $condition, string $label): void {
    global $checks;
    if (!$condition) { throw new RuntimeException('FEJL: ' . $label); }
    $checks++;
}
function company(): int {
    $id = (new Company())->create(['name' => 'Fase 3-test', 'cvr' => '', 'contact_email' => 'meter@example.test', 'active' => 1, 'approval_enabled' => 1, 'auto_approve_hours' => '']);
    (new CompanyModule())->replace($id, ['agreement']);
    return $id;
}
function meter(int $companyId, array $changes = []): array {
    $values = array_replace(['name' => 'Testmåler', 'unit' => 'timer', 'quantity' => '20.00', 'period' => 'monthly', 'rate' => '', 'source' => 'manual', 'warn_percent' => '80', 'sort_order' => '0', 'active' => 1], $changes);
    $id = (new Meter())->save($companyId, $values);
    return (new Meter())->findForCompany($id, $companyId);
}
function entry(array $meter, string $date, string $amount): void {
    (new TimeEntry())->save((int) $meter['company_id'], ['meter_id' => $meter['id'], 'entry_date' => $date, 'description' => 'Testregistrering', 'amount' => $amount], 1);
}
function post(int $companyId, string $type, string $status, ?string $date): void {
    $q = Database::connection()->prepare('INSERT INTO posts (company_id, title, type, status, publish_at, caption, hashtags) VALUES (:company_id, :title, :type, :status, :publish_at, :caption, :hashtags)');
    $q->execute(['company_id' => $companyId, 'title' => 'Testopslag', 'type' => $type, 'status' => $status, 'publish_at' => $date, 'caption' => '', 'hashtags' => '']);
}
function countWarnings(): int {
    $q = Database::connection()->prepare('SELECT COUNT(*) FROM meter_warnings'); $q->execute(); return (int) $q->fetchColumn();
}

$db = Database::connection();
$db->beginTransaction();
try {
    $service = new MeterService(static fn(): bool => throw new RuntimeException('Uventet mail'));
    $at = new DateTimeImmutable('2026-11-15 12:00:00 UTC');
    $c = company();
    $manual = meter($c);
    foreach ([['2026-11-01','1.25'],['2026-11-30','2.75'],['2026-10-31','8.00'],['2026-12-01','7.00']] as [$date, $amount]) { entry($manual,$date,$amount); }
    $summary = $service->summarize($manual, $at, true);
    check($summary['used'] === 4 && count($summary['entries']) === 2, 'Manuel sum følger lokale kalenderdatoer');
    check($summary['percent'] === 20.0 && !$summary['warning'], 'Procent og advarselsgrænse');
    check($summary['period']['utc_start'] === '2026-10-31 23:00:00' && $summary['period']['utc_end'] === '2026-11-30 23:00:00', 'Vintermåneds UTC-grænser');
    $history = $service->forCompany($c, true, $at)[0]['history'];
    check(count($history) === 3 && $history[0]['used'] === 8 && $history[1]['used'] === 0, 'Tre tidligere måneder med eget forbrug');
    check($service->summarize($manual, new DateTimeImmutable('2027-01-01 UTC'))['used'] === 0, 'Ny måned starter uden gammelt forbrug');
    check($service->period($manual, new DateTimeImmutable('2026-03-15 UTC'))['utc_start'] === '2026-02-28 23:00:00', 'Marts starter i vintertid');
    check($service->period($manual, new DateTimeImmutable('2026-03-15 UTC'))['utc_end'] === '2026-03-31 22:00:00', 'Marts slutter i sommertid');
    $oct = $service->period($manual, new DateTimeImmutable('2026-10-15 UTC'));
    check($oct['utc_start'] === '2026-09-30 22:00:00' && $oct['utc_end'] === '2026-10-31 23:00:00', 'Oktober spænder over sommertidsskift');
    $midnight = $service->period($manual, new DateTimeImmutable('2026-10-31 23:00:00 UTC'));
    check($midnight['key'] === '2026-11', 'Måned skifter ved dansk midnat');
    $leap = $service->period($manual, new DateTimeImmutable('2028-02-29 UTC'));
    check($leap['local_end'] === '2028-03-01', 'Skudår håndteres');
    $lifetime = meter($c, ['period' => 'until_used']);
    foreach ([['2026-10-31','0.10'],['2026-11-01','0.20']] as [$date,$amount]) { entry($lifetime,$date,$amount); }
    check($service->summarize($lifetime,$at)['used'] === 0.3, 'Hundrededele summeres uden afrundingsfejl');
    check($service->summarize($lifetime,new DateTimeImmutable('2027-01-01 UTC'))['used'] === 0.3, 'Klippekort nulstilles ikke ved månedsskift');
    $start = $summary['period']['utc_start']; $end = $summary['period']['utc_end'];
    post($c,'post','published',$start); post($c,'carousel','published','2026-11-30 22:59:59');
    post($c,'reel','published','2026-11-12 10:00:00'); post($c,'long_reel','published','2026-11-13 10:00:00');
    post($c,'post','published','2026-10-31 22:59:59'); post($c,'post','published',$end); post($c,'post','published',null);
    post($c,'story','published','2026-11-10 10:00:00');
    foreach (['idea','in_progress','awaiting_approval','approved','changes_requested','scheduled'] as $status) { post($c,'post',$status,'2026-11-14 10:00:00'); }
    post(2,'post','published','2026-11-14 10:00:00');
    $posts = meter($c,['source'=>'posts','quantity'=>'10','unit'=>'opslag']);
    $stories = meter($c,['source'=>'stories','quantity'=>'16','unit'=>'stories']);
    check($service->summarize($posts,$at)['used'] === 4, 'Opslag omfatter alle ikke-story typer, kun publiceret og præcise grænser');
    check($service->summarize($stories,$at)['used'] === 1, 'Stories tælles separat');
    check($service->summarize($posts,new DateTimeImmutable('2026-12-15 UTC'))['used'] === 1, 'Opslag på næste måneds start tælles dér');
    check($service->summarize(meter($c,['source'=>'posts','period'=>'until_used']),$at)['used'] === 7, 'Samlet opslagstæller uden månedsfilter');
    check((new Meter())->findForCompany((int) $manual['id'],2) === null, 'Måler-ejerskab');
    $rows = (new TimeEntry())->forMeter((int)$manual['id'], $c, null, null);
    check((new TimeEntry())->findForCompany((int)$rows[0]['id'],2) === null, 'Registrering-ejerskab');
    (new TimeEntry())->delete((int)$rows[0]['id'],2);
    check((new TimeEntry())->findForCompany((int)$rows[0]['id'],$c) !== null, 'Fremmed kunde kan ikke slette registrering');
    $over = meter($c,['quantity'=>'1']); entry($over,'2026-11-01','1.50');
    $overSummary = $service->summarize($over,$at);
    check($overSummary['percent'] === 150.0 && $overSummary['bar_percent'] === 100 && $overSummary['overage'] === 0.5, 'Overforbrug er synligt med afgrænset bjælke');
    $_POST = ['meter_id'=>(string)$manual['id'],'entry_date'=>"2026\0-11-01",'description'=>'Test','amount'=>'1,25'];
    [$values,$errors] = AgreementValidation::timeEntry(new Request());
    check(isset($errors['entry_date']) && $values['amount'] === '1.25', 'Ugyldig dato og dansk decimalinput');
    foreach (['javascript:alert(1)','data:text/html,test','https://user:pass@example.test/invoice'] as $url) { check(!AgreementValidation::invoiceUrl($url),'Usikkert fakturalink afvises'); }
    check(AgreementValidation::invoiceUrl('https://example.test/faktura.pdf'),'HTTPS-faktura tillades');
    // Helt separat firma, så advarsler fra andre målere ikke påvirker testen.
    $wc = company(); $wm = meter($wc,['quantity'=>'10']); entry($wm,'2026-11-01','8');
    $calls = [];
    $notifier = static function(array $company,array $meter,array $summary,string $role) use (&$calls): bool { $calls[]=$role; return $role === 'admin' || count($calls)>2; };
    $warnings = new MeterService($notifier);
    check($warnings->checkCompany($wc,$at) === 0 && $calls === ['client','admin'],'Delvis fejl: begge modtagere forsøges');
    check((new Meter())->findForCompany((int)$wm['id'],$wc)['warned_at'] === null,'Ikke markeret færdig før begge mails lykkes');
    $warnings->checkCompany($wc,$at->modify('+5 minutes'));
    check(count($calls)===2,'Fejlede mails har cooldown');
    check($warnings->checkCompany($wc,$at->modify('+16 minutes'))===1 && $calls===['client','admin','client'],'Kun fejlet modtager forsøges igen');
    $warnings->checkCompany($wc,$at->modify('+17 minutes'));
    check(count($calls)===3 && (new Meter())->findForCompany((int)$wm['id'],$wc)['warned_at']!==null,'Kun én succesmail pr. modtager og periode');
    entry($wm,'2026-12-01','8');
    $warnings->checkCompany($wc,new DateTimeImmutable('2026-12-15 UTC'));
    check(count($calls)===5,'Ny måned kan sende en ny advarsel');
    $lc=company(); $lm=meter($lc,['quantity'=>'10','period'=>'until_used']); entry($lm,'2026-11-01','8');
    $lifeCalls=0; $life=new MeterService(static function()use(&$lifeCalls):bool{$lifeCalls++;return true;});
    $life->checkCompany($lc,$at); $life->checkCompany($lc,new DateTimeImmutable('2027-01-15 UTC'));
    check($lifeCalls===2,'Klippekort sender ikke igen ved ny måned');
    $dc=company();$dm=meter($dc,['quantity'=>'1']);entry($dm,'2026-11-01','1');
    (new CompanyModule())->replace($dc,[]);
    check($service->checkCompany($dc,$at)===0,'Ingen advarsel med aftalemodul slået fra');
    (new CompanyModule())->replace($dc,['agreement']);
    $q=$db->prepare('UPDATE companies SET active = 0 WHERE id = :id');$q->execute(['id'=>$dc]);
    check($service->checkCompany($dc,$at)===0,'Ingen advarsel til inaktiv kunde');
    $q=$db->prepare('UPDATE companies SET active = 1 WHERE id = :id');$q->execute(['id'=>$dc]);
    $q=$db->prepare('UPDATE meters SET active = 0 WHERE id = :id');$q->execute(['id'=>$dm['id']]);
    check($service->checkCompany($dc,$at)===0,'Ingen advarsel fra inaktiv måler');
    $q=$db->prepare('UPDATE meters SET active = 1 WHERE id = :id');$q->execute(['id'=>$dm['id']]);
    $lock = new MeterWarning(); check($lock->lock((int)$dm['id']),'Advarselslås kan tages');
    // En anden PDO-forbindelse skal ikke kunne tage samme lås.
    $cfg=Config::get('database');$other=new PDO(sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',$cfg['host'],$cfg['port'],$cfg['name']),$cfg['username'],$cfg['password'],[PDO::ATTR_EMULATE_PREPARES=>false]);
    $q=$other->prepare('SELECT GET_LOCK(:name,0)');$q->execute(['name'=>'ma_meter_'.hash('sha1',(string)$dm['id'])]);
    check((int)$q->fetchColumn()===0,'Samtidige forbindelser kan ikke sende samme advarsel');$lock->unlock((int)$dm['id']);
    $before=countWarnings();$admin=(new User())->find(1);
    $_SESSION=['user_id'=>1,'session_version'=>(int)$admin['session_version'],'preview_company_id'=>2];
    check(Auth::isPreviewing() && $service->checkCompany($dc,$at)===0 && countWarnings()===$before,'Preview sender ikke og ændrer ikke advarselslog');
    $db->rollBack();echo $checks . " fase 3-tjek bestået (rullet tilbage; ingen mails sendt).\n";
} catch(Throwable $error) { if($db->inTransaction()){$db->rollBack();} throw $error; }
