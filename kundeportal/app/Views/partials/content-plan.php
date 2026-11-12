<?php
declare(strict_types=1);

?><div class="plan-toolbar">
<a href="<?= e(url($basePath.'?maaned='.$period['previous'].'&visning='.$mode)) ?>" aria-label="Forrige måned">← Forrige</a><h2><?= e($period['label']) ?></h2><a href="<?= e(url($basePath.'?maaned='.$period['next'].'&visning='.$mode)) ?>" aria-label="Næste måned">Næste →</a></div>
<form action="<?= e(url($basePath)) ?>" method="get" class="month-picker"><label for="month">Vælg måned</label><input id="month" type="month" name="maaned" value="<?= e($period['key']) ?>" min="1000-01" max="9998-12" required><input type="hidden" name="visning" value="<?= e($mode) ?>"><button class="btn btn-outline" type="submit">Vis måned</button></form>
<nav class="company-tabs" aria-label="Contentplanens visning"><a href="<?= e(url($basePath.'?maaned='.$period['key'].'&visning=grid')) ?>" <?= !$approvalFilter&&$mode==='grid'?'aria-current="page"':'' ?>>Grid</a><a href="<?= e(url($basePath.'?maaned='.$period['key'].'&visning=kalender')) ?>" <?= !$approvalFilter&&$mode==='kalender'?'aria-current="page"':'' ?>>Kalender</a>
<?php if(!$adminView&&$company['approval_enabled']): ?><a href="<?= e(url($basePath.'?filter=godkendelse')) ?>" <?= $approvalFilter?'aria-current="page"':'' ?>>Til godkendelse (<?= e(count($awaiting)) ?>)</a><?php endif; ?></nav>
<?php if($company['approval_enabled']): ?><p class="notice"><?php if($company['auto_approve_hours']!==null): ?>Opslag til godkendelse bliver automatisk godkendt, når der er færre end <?= e($company['auto_approve_hours']) ?> timer til udgivelsen. Det gælder også, hvis tidspunktet er passeret.<?php else: ?>Automatisk godkendelse er slået fra. Du godkender selv opslagene.<?php endif; ?></p><?php endif; ?>
<?php if($approvalFilter): ?>
<section class="card"><h2>Venter på din godkendelse</h2><?php if(!$awaiting): ?><p>Der er ingen opslag til godkendelse lige nu.</p><?php else: ?><ul><?php foreach($awaiting as $post): ?><li><a href="<?= e(url('/contentplan/opslag/'.$post['id'])) ?>"><?= e($post['title']) ?></a> · <?= e(local_datetime($post['publish_at'])) ?></li><?php endforeach; ?></ul><?php endif; ?></section>
<?php elseif($mode==='grid'): ?>
<?php if(!$gridPosts): ?><div class="card"><p>Der er ingen opslag i griddet i denne måned endnu. Stories finder du i kalenderen.</p></div><?php else: ?>
<?php if($adminView): ?><form method="post" action="<?= e(url($basePath.'/raekkefoelge')) ?>" data-grid-form><?= csrf_field() ?><input type="hidden" name="month" value="<?= e($period['key']) ?>"><p>Træk opslagene til den ønskede plads, eller ret placeringerne. Du kan også bruge pilene. Gem bagefter; udgivelsesdatoerne ændres ikke.</p><?php endif; ?>
<div class="content-grid" <?= $adminView?'data-sort-grid':'' ?>><?php foreach($gridPosts as $position=>$post): require APP_ROOT.'/app/Views/partials/post-card.php'; endforeach; ?></div>
<?php if($adminView): ?><p data-sort-message role="status"></p><button class="btn" type="submit">Gem rækkefølge</button></form><?php endif; ?>
<?php endif; ?>
<?php else: ?>
<div class="table-scroll" role="region" aria-label="Contentkalender, rul vandret for at se hele ugen" tabindex="0"><table class="content-calendar"><caption class="visually-hidden">Contentkalender · <?= e($period['label']) ?></caption><thead><tr><?php foreach(['Mandag','Tirsdag','Onsdag','Torsdag','Fredag','Lørdag','Søndag'] as $weekday): ?><th scope="col"><?= e($weekday) ?></th><?php endforeach; ?></tr></thead><tbody>
<?php $day=$period['start']->modify('-'.((int)$period['start']->format('N')-1).' days');$last=$period['end']->modify('-1 day');$end=$last->modify('+'.(7-(int)$last->format('N')).' days'); ?>
<?php while($day<=$end): ?><tr><?php for($i=0;$i<7;$i++): $key=$day->format('Y-m-d'); ?><td class="<?= $day->format('Y-m')!==$period['key']?'other-month':'' ?>"><time datetime="<?= e($key) ?>"><?= e($day->format('j')) ?></time>
<?php foreach(($days[$key]??[]) as $post): $pillar=$pillars[(int)($post['pillar_id']??0)]??[]; ?><a class="calendar-post" href="<?= e(url($adminView?$basePath.'/'.$post['id']:$basePath.'/opslag/'.$post['id'])) ?>"><?php require APP_ROOT.'/app/Views/partials/pillar-dot.php'; ?><strong><?= e($post['title']) ?></strong><span><?= e(App\Models\Post::TYPES[$post['type']]) ?> · <?= e(App\Services\ContentPeriod::localInput($post['publish_at'])!==''?substr(App\Services\ContentPeriod::localInput($post['publish_at']),11):'') ?></span><span><?= e(App\Models\Post::STATUSES[$post['status']]) ?></span></a><?php endforeach; ?>
</td><?php $day=$day->modify('+1 day'); endfor; ?></tr><?php endwhile; ?></tbody></table></div>
<?php if(!$posts): ?><p class="notice">Der er ingen opslag i denne måned endnu.</p><?php endif; ?>
<?php endif; ?>
<?php if(!$approvalFilter): ?>
<section class="usage-section"><h2>Pillar-fordeling</h2><?php if(!$distribution): ?><p>Der er ingen daterede opslag at fordele i denne måned.</p><?php else: ?><ul class="pillar-distribution"><?php foreach($distribution as $pillar): ?><li><?php require APP_ROOT.'/app/Views/partials/pillar-dot.php'; ?><?= e($pillar['name']??'Uden pillar') ?>: <?= e($pillar['posts_count']) ?> opslag · <?= e($pillar['stories_count']) ?> stories</li><?php endforeach; ?></ul><?php endif; ?></section>
<?php if($undated): ?><section class="usage-section"><h2>Uden udgivelsesdato</h2><ul><?php foreach($undated as $post): ?><li><a href="<?= e(url($adminView?$basePath.'/'.$post['id']:$basePath.'/opslag/'.$post['id'])) ?>"><?= e($post['title']) ?></a> · <?= e(App\Models\Post::STATUSES[$post['status']]) ?></li><?php endforeach; ?></ul></section><?php endif; ?>
<?php endif; ?>
