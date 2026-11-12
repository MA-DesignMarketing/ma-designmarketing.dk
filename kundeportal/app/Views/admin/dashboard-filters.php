<?php declare(strict_types=1);
$filterGroups=[
 'kunder'=>['label'=>'Kunder','all'=>'Alle kunder','selected'=>$filters->customers,'options'=>array_column($companies,'name','id')],
 'format'=>['label'=>'Format','all'=>'Alle','selected'=>$filters->formats,'options'=>App\Models\Post::TYPES],
 'status'=>['label'=>'Status','all'=>'Alle','selected'=>$filters->statuses,'options'=>App\Services\CalendarFilters::STATUS_LABELS],
];
$customerColors=array_column($companies,'color','id');
?>
<aside class="shared-filter" aria-label="Kalenderfiltre"><div class="shared-filter-controls"><a class="filter-reset" data-reset-filters href="<?= e($calendarUrl(['kunder'=>'','format'=>'','status'=>''])) ?>" <?= !$selection&&!$filters->formats&&!$filters->statuses?'hidden':'' ?>>Nulstil filtre</a><button type="button" class="shared-filter-collapse" data-collapse-filter aria-expanded="true" aria-label="Klap filterkolonnen sammen">‹</button></div>
<?php foreach($filterGroups as $group=>$settings): ?><details class="calendar-filter-group" data-filter-group="<?= e($group) ?>" open><summary><?= e($settings['label']) ?></summary><nav id="filter-<?= e($group) ?>" class="shared-filter-options" aria-label="<?= e($settings['label']) ?>">
<?php foreach(['all'=>$settings['all']]+$settings['options'] as $key=>$label): $key=(string)$key;$pressed=$key==='all'?!$settings['selected']:in_array($key,$settings['selected'],true); ?>
<a class="customer-choice <?= $group==='status'&&$key!=='all'?'status-'.e(App\Services\CalendarFilters::STATUS_VALUES[$key]):'' ?>" role="button" aria-pressed="<?= $pressed?'true':'false' ?>" href="<?= e($calendarUrl([$group=>$filters->toggle($group,$key)])) ?>" data-filter-choice="<?= e($key) ?>" data-filter-kind="<?= e($group) ?>" <?php if($group==='kunder'): ?>data-customer-choice="<?= e($key) ?>"<?php endif; ?>>
<?php if($key==='all'): ?><span class="all-customer-dot" aria-hidden="true">●</span><?php elseif($group==='kunder'): $color=App\Services\CompanyColor::normalize($customerColors[(int)$key])??App\Services\CompanyColor::DEFAULT; ?><svg class="customer-dot" width="10" height="10" aria-hidden="true"><circle cx="5" cy="5" r="5" fill="<?= e($color) ?>"/></svg><?php elseif($group==='status'): ?><span class="shared-status-dot" aria-hidden="true"></span><?php else: ?><span class="filter-format-dot" aria-hidden="true">○</span><?php endif; ?>
<span><?= e($label) ?></span><small data-filter-count><?= e($filterCounts[$group][$key]??0) ?></small><span class="customer-check" aria-hidden="true">✓</span></a>
<?php endforeach; ?></nav></details><?php endforeach; ?></aside>
