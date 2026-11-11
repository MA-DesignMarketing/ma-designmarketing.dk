<?php
declare(strict_types=1);

require APP_ROOT . '/app/Views/admin/companies/header.php'; ?>
<div class="title-row"><h2>Kundens målere</h2><a class="btn" href="<?= e(url('/admin/kunder/' . $company['id'] . '/maalere/ny')) ?>">Opret måler</a></div>
<p>Forbruget beregnes automatisk. Inaktive målere bevares her, men vises ikke hos kunden og sender ikke advarsler.</p>
<?php if (!$summaries): ?><div class="card"><p>Kunden har ingen målere endnu.</p></div><?php endif; ?>
<?php foreach ($summaries as $summary): ?><article class="card usage-card"><?php require APP_ROOT . '/app/Views/partials/meter-bar.php'; ?>
<p class="field-help"><?= $summary['meter']['active'] ? 'Aktiv' : 'Inaktiv' ?> · <?= e(['manual' => 'Manuel registrering', 'posts' => 'Publicerede opslag', 'stories' => 'Publicerede stories'][$summary['meter']['source']]) ?> · Advarsel ved <?= e($summary['meter']['warn_percent']) ?> %</p>
<a href="<?= e(url('/admin/kunder/' . $company['id'] . '/maalere/' . $summary['meter']['id'])) ?>">Redigér måler</a>
</article><?php endforeach; ?>
