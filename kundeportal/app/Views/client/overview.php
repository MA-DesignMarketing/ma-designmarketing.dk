<?php
declare(strict_types=1);

?><p class="eyebrow"><?= e($company['name']) ?></p><h1>Dit overblik</h1><p class="lead">Velkommen til dit samarbejde med MA Design &amp; Marketing.</p>
<div class="overview-grid">
<?php if (in_array('content_plan', $modules, true)): ?>
<?php if (isset($awaiting)): ?><section class="card"><h2>Til godkendelse</h2><p class="circle-number"><?= e($awaiting) ?></p><p><?= $awaiting === 0 ? 'Der er ingen opslag til godkendelse lige nu.' : ($awaiting === 1 ? 'Ét opslag venter på din godkendelse.' : 'Opslag venter på din godkendelse.') ?></p><a href="<?= e(url('/contentplan')) ?>">Se din contentplan</a></section><?php endif; ?>
<section class="card"><h2>Næste udgivelse</h2><?php if (!empty($nextPost)): ?><h3><?= e($nextPost['title']) ?></h3><p><?= e(local_datetime($nextPost['publish_at'])) ?></p><?php else: ?><p>Der er ingen kommende udgivelser planlagt endnu.</p><?php endif; ?><a href="<?= e(url('/contentplan')) ?>">Se din contentplan</a></section>
<?php endif; ?>
<?php if (in_array('contact', $modules, true)): ?><section class="card"><h2>Beskeder fra Emma</h2><p class="circle-number"><?= e($unread ?? 0) ?></p><p>Ulæste beskeder</p><a href="<?= e(url('/kontakt')) ?>">Kontakt mig</a></section><?php endif; ?>
<?php if (in_array('analytics', $modules, true)): ?><section class="card"><h2>Seneste analyse</h2><?php if (!empty($latestReport)): ?><h3><?= e(danish_month($latestReport['month'])) ?></h3><p>Din seneste publicerede månedsanalyse.</p><?php else: ?><p>Din første månedsanalyse er på vej.</p><?php endif; ?><a href="<?= e(url(!empty($latestReport)?'/analyse/'.substr($latestReport['month'],0,7):'/analyse')) ?>">Se dine analyser</a></section><?php endif; ?>
<?php if (in_array('brand', $modules, true)): ?><section class="card"><h2>Dit brand</h2><p>Find dit brands retning, tone og materialer samlet ét sted.</p><a href="<?= e(url('/brand')) ?>">Se dit brand</a></section><?php endif; ?>
<?php if (in_array('content', $modules, true)): ?><section class="card"><h2>Dit content</h2><p>Her samler vi indhold og planer for jeres shoots.</p><a href="<?= e(url('/content')) ?>">Se dit content</a></section><?php endif; ?>
</div>
<?php if (in_array('agreement', $modules, true)): ?>
<section class="usage-section"><div class="title-row"><h2>Dit forbrug</h2><a href="<?= e(url('/aftale')) ?>">Se din aftale og historik</a></div>
<div class="overview-grid"><?php foreach (($summaries ?? []) as $summary): ?><article class="card"><?php require APP_ROOT . '/app/Views/partials/meter-bar.php'; ?></article><?php endforeach; ?></div>
<?php if (empty($summaries)): ?><div class="card"><p>Din aftale er klar, når Emma har tilføjet den. Der er ingen aktive målere endnu.</p><a href="<?= e(url('/aftale')) ?>">Se din aftale</a></div><?php endif; ?>
</section>
<?php endif; ?>
<?php if (!$modules): ?><div class="card"><h2>Velkommen i portalen</h2><p>Emma klargør de dele, du skal bruge i samarbejdet. Du kan altid skrive til info@ma-designmarketing.dk, hvis du har brug for hjælp.</p></div><?php endif; ?>
