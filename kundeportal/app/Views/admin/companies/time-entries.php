<?php
declare(strict_types=1);

require APP_ROOT . '/app/Views/admin/companies/header.php'; ?>
<div class="card form-card"><h2><?= $entry ? 'Ret registrering' : 'Registrér forbrug' ?></h2>
<?php require APP_ROOT . '/app/Views/partials/form-errors.php'; ?>
<?php if (!$manualMeters): ?><p>Opret først en måler med manuel registrering på fanen Målere.</p><?php else: ?>
<form action="<?= e(url('/admin/kunder/' . $company['id'] . '/timer' . ($entry ? '/' . $entry['id'] : ''))) ?>" method="post"><?= csrf_field() ?>
<label for="meter-id">Måler</label><select id="meter-id" name="meter_id" required><?php foreach ($manualMeters as $manualMeter): ?><option value="<?= e($manualMeter['id']) ?>" <?= (string) $values['meter_id'] === (string) $manualMeter['id'] ? 'selected' : '' ?>><?= e($manualMeter['name'] . ' · ' . $manualMeter['unit'] . ($manualMeter['active'] ? '' : ' (inaktiv)')) ?></option><?php endforeach; ?></select>
<div class="form-grid"><div><label for="entry-date">Dato</label><input id="entry-date" name="entry_date" type="date" value="<?= e($values['entry_date']) ?>" required></div><div><label for="amount">Forbrug i målerens enhed, fx 1,5 timer</label><input id="amount" name="amount" inputmode="decimal" value="<?= e($values['amount']) ?>" required></div></div>
<label for="description">Opgave</label><textarea id="description" name="description" rows="4" required><?= e($values['description']) ?></textarea>
<button class="btn" type="submit">Gem registrering</button></form><?php endif; ?>
<?php if ($entry): ?><a class="text-link" href="<?= e(url('/admin/kunder/' . $company['id'] . '/timer')) ?>">Tilbage til registreringer</a><?php endif; ?></div>
<section class="usage-section"><h2>Registreret forbrug</h2>
<?php foreach ($logs as $log): ?><?php if (!$log['entries']): continue; endif; ?>
<article class="card usage-card"><h3><?= e($log['meter']['name']) ?></h3><div class="table-scroll"><table><caption class="visually-hidden">Registreringer for <?= e($log['meter']['name']) ?></caption><thead><tr><th scope="col">Dato</th><th scope="col">Opgave</th><th scope="col"><?= e($log['meter']['unit']) ?></th><th scope="col">Handling</th></tr></thead><tbody>
<?php foreach ($log['entries'] as $row): ?><tr><td><?= e(danish_date($row['entry_date'])) ?></td><td class="preserve-lines"><?= e($row['description']) ?></td><td><?= e(decimal_number($row['amount'])) ?></td><td><a href="<?= e(url('/admin/kunder/' . $company['id'] . '/timer/' . $row['id'])) ?>">Ret<span class="visually-hidden"> <?= e($row['description']) ?></span></a><form class="compact-form" action="<?= e(url('/admin/kunder/' . $company['id'] . '/timer/' . $row['id'] . '/slet')) ?>" method="post"><?= csrf_field() ?><button class="text-button danger-text" type="submit">Slet<span class="visually-hidden"> <?= e($row['description']) ?></span></button></form></td></tr><?php endforeach; ?>
</tbody></table></div></article><?php endforeach; ?>
<?php if (!array_filter($logs, static fn(array $log): bool => (bool) $log['entries'])): ?><div class="card"><p>Der er ingen registreringer endnu.</p></div><?php endif; ?>
</section>
