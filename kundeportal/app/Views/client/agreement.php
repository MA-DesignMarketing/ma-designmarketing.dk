<?php
declare(strict_types=1);

?><p class="eyebrow"><?= e($company['name']) ?></p><h1>Din aftale</h1><p class="lead">Her finder du det, vi har aftalt, og kan følge dit forbrug.</p>
<?php if (!$agreement): ?><div class="card"><h2>Din aftale er på vej</h2><p>Emma tilføjer din aftale her. Du kan stadig se dit registrerede forbrug nedenfor.</p></div>
<?php else: ?>
<section class="card agreement-card"><h2><?= e($agreement['title']) ?></h2><div class="preserve-lines"><?= e($agreement['description']) ?></div>
<h3>Det hjælper jeg med</h3><div class="preserve-lines"><?= e($agreement['task_overview']) ?></div>
<h3>Det har vi aftalt</h3><div class="preserve-lines"><?= e($agreement['terms_text']) ?></div>
<?php if ($agreement['latest_invoice_url'] && App\Services\AgreementValidation::invoiceUrl($agreement['latest_invoice_url'])): ?><a class="btn invoice-link" href="<?= e($agreement['latest_invoice_url']) ?>"><?= e($agreement['latest_invoice_label'] ?: 'Se seneste faktura') ?></a><?php else: ?><p class="field-help invoice-link">Der er ikke tilføjet en faktura endnu.</p><?php endif; ?>
</section>
<?php endif; ?>
<section class="usage-section"><h2>Dit forbrug</h2>
<?php if (!$summaries): ?><div class="card"><p>Der er ingen aktive målere på din aftale endnu.</p></div><?php endif; ?>
<?php foreach ($summaries as $summary): ?>
<article class="card usage-card"><?php require APP_ROOT . '/app/Views/partials/meter-bar.php'; ?>
<p class="field-help"><?= $summary['meter']['period'] === 'monthly' ? 'Forbruget følger kalendermåneden. En ny måned starter automatisk med en ny opgørelse.' : 'Forbruget tæller samlet og fortsætter, indtil klippekortet er brugt.' ?> Advarsel ved <?= e($summary['meter']['warn_percent']) ?> %.</p>
<?php require APP_ROOT . '/app/Views/partials/time-log.php'; ?>
<?php foreach ($summary['history'] as $previous): ?><details class="usage-history"><summary><?= e($previous['period']['label']) ?> · <?= e(decimal_number($previous['used'])) ?> af <?= e(decimal_number($previous['quantity'])) ?> <?= e($previous['meter']['unit']) ?></summary>
<?php $currentSummary = $summary; $summary = $previous; require APP_ROOT . '/app/Views/partials/meter-bar.php'; require APP_ROOT . '/app/Views/partials/time-log.php'; $summary = $currentSummary; ?>
</details><?php endforeach; ?>
</article>
<?php endforeach; ?>
</section>
