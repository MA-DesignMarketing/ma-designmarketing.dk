<?php
declare(strict_types=1);

?><div class="meter-block">
<div class="meter-heading"><h3><?= e($summary['meter']['name']) ?></h3><span><?= e($summary['period']['label']) ?></span></div>
<p class="meter-amount"><strong><?= e(decimal_number($summary['used'])) ?></strong> af <?= e(decimal_number($summary['quantity'])) ?> <?= e($summary['meter']['unit']) ?> brugt</p>
<progress max="100" value="<?= e($summary['bar_percent']) ?>" aria-label="<?= e($summary['meter']['name'] . ': ' . decimal_number($summary['used']) . ' af ' . decimal_number($summary['quantity']) . ' ' . $summary['meter']['unit']) ?>" class="meter-progress <?= $summary['warning'] ? 'at-warning' : '' ?>"><?= e(decimal_number($summary['percent'])) ?> %</progress>
<p class="field-help"><?= e(decimal_number($summary['percent'])) ?> % brugt<?php if ($summary['overage'] > 0): ?> · <?= e(decimal_number($summary['overage'])) ?> <?= e($summary['meter']['unit']) ?> over det aftalte<?php else: ?> · <?= e(decimal_number($summary['remaining'])) ?> <?= e($summary['meter']['unit']) ?> tilbage<?php endif; ?><?php if ($summary['meter']['rate'] !== null): ?> · <?= e(money_number($summary['meter']['rate'])) ?> kr. pr. <?= e(['timer' => 'time', 'stories' => 'story'][$summary['meter']['unit']] ?? $summary['meter']['unit']) ?> ekskl. moms<?php endif; ?></p>
</div>
