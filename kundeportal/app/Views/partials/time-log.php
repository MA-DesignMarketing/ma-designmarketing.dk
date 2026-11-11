<?php
declare(strict_types=1);

?><?php if ($summary['meter']['source'] === 'manual'): ?>
<?php if (!$summary['entries']): ?><p class="field-help">Der er ikke registreret forbrug i denne periode endnu.</p><?php else: ?>
<div class="table-scroll"><table><caption class="visually-hidden">Forbrugslog for <?= e($summary['meter']['name']) ?> · <?= e($summary['period']['label']) ?></caption><thead><tr><th scope="col">Dato</th><th scope="col">Opgave</th><th scope="col"><?= e($summary['meter']['unit']) ?></th></tr></thead><tbody>
<?php foreach ($summary['entries'] as $entry): ?><tr><td><?= e(danish_date($entry['entry_date'])) ?></td><td class="preserve-lines"><?= e($entry['description']) ?></td><td><?= e(decimal_number($entry['amount'])) ?></td></tr><?php endforeach; ?>
</tbody></table></div>
<?php endif; ?>
<?php endif; ?>
