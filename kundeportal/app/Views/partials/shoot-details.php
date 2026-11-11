<?php
declare(strict_types=1);

?><p class="post-status"><?= e(App\Models\ShootPlan::STATUSES[$plan['status']]) ?></p><dl class="post-metadata"><dt>Dato</dt><dd><?= e(local_datetime($plan['shoot_date'])) ?></dd><dt>Sted</dt><dd><?= e($plan['location']?:'Aftales nærmere') ?></dd></dl>
<div class="card"><h2>Planen for shootet</h2><div class="preserve-lines"><?= e($plan['description']?:'Beskrivelsen kommer her, når den er klar.') ?></div>
<h3>Tjekliste</h3><?php $items=array_values(array_filter(array_map('trim',preg_split('/\R/u',$plan['checklist'])?:[]),static fn(string $item):bool=>$item!=='')); ?>
<?php if($items): ?><ul class="shoot-checklist"><?php foreach($items as $item): ?><li><?= e($item) ?></li><?php endforeach; ?></ul><?php else: ?><p>Der er ingen punkter på tjeklisten endnu.</p><?php endif; ?></div>
<?php if($folders): ?><section class="usage-section"><h2>Materiale fra shootet</h2><?php require APP_ROOT.'/app/Views/partials/content-folders.php'; ?></section><?php endif; ?>
