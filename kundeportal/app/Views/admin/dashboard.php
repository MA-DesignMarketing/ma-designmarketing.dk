<?php
declare(strict_types=1);

?><h1>Dit arbejdsrum</h1><p class="lead">Velkommen, Emma. Her samler vi dit overblik over kunder og samarbejder.</p>
<?php require APP_ROOT.'/app/Views/admin/dashboard-calendar.php'; ?>
<section class="usage-section"><h2>Godkendelser og ændringer</h2><form method="get" action="<?= e(url('/admin')) ?>" class="card filter-form"><input type="hidden" name="maaned" value="<?= e($period['key']) ?>"><?php foreach($calendarSelection as $value): ?><input type="hidden" name="calendar_companies[]" value="<?= e($value) ?>"><?php endforeach; ?><?php $allSelected=$reviewAll;$filterName='review_companies';$filterLabel='godkendelser og ændringer';$selectedIds=$reviewIds;require APP_ROOT.'/app/Views/partials/dashboard-filter.php'; ?><button class="btn" type="submit">Filtrér listen</button></form>
<?php if(empty($reviewPosts)): ?><p>Der er ingen opslag til godkendelse eller med ønskede ændringer lige nu.</p><?php else: ?><div class="table-scroll"><table><thead><tr><th scope="col">Kunde</th><th scope="col">Opslag</th><th scope="col">Status</th></tr></thead><tbody><?php foreach($reviewPosts as $review): ?><tr><td><?= e($review['company_name']) ?></td><td><a href="<?= e(url('/admin/kunder/'.$review['company_id'].'/contentplan/'.$review['id'])) ?>"><?= e($review['title']) ?></a></td><td><?= e(App\Models\Post::STATUSES[$review['status']]) ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></section>

<section class="usage-section"><h2>Kommende shoots</h2><?php if(empty($upcomingShoots)): ?><p>Der er ingen kommende shoots endnu.</p><?php else: ?><ul><?php foreach($upcomingShoots as $shoot): ?><li><a href="<?= e(url('/admin/kunder/'.$shoot['company_id'].'/content/shootplan/'.$shoot['id'])) ?>"><?= e($shoot['company_name'].' · '.$shoot['title']) ?></a> · <?= e(local_datetime($shoot['shoot_date'])) ?></li><?php endforeach; ?></ul><?php endif; ?></section>



<section class="usage-section"><h2>Forbrug over advarselsgrænsen</h2><?php if(!$warningMeters): ?><p>Ingen aktive målere har nået advarselsgrænsen.</p><?php else: ?><div class="overview-grid"><?php foreach($warningMeters as $summary): ?><article class="card"><h3><?= e($summary['company_name']) ?></h3><?php require APP_ROOT.'/app/Views/partials/meter-bar.php'; ?><a href="<?= e(url('/admin/kunder/'.$summary['company_id'].'/maalere')) ?>">Se kundens målere</a></article><?php endforeach; ?></div><?php endif; ?></section>
