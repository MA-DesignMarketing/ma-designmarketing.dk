<?php
declare(strict_types=1);

?><a class="back-link" href="<?= e(url('/admin/kunder')) ?>">← Alle kunder</a>
<div class="title-row"><div><p class="eyebrow"><?= $company['active'] ? 'AKTIV KUNDE' : 'INAKTIV KUNDE' ?></p><h1><?= e($company['name']) ?></h1></div>
<form action="<?= e(url('/admin/se-som/' . $company['id'])) ?>" method="post"><?= csrf_field() ?><button class="btn btn-outline" type="submit" <?= $company['active'] ? '' : 'disabled' ?>>Se som kunde</button></form></div>
<nav class="company-tabs" aria-label="Kundens indstillinger">
<?php foreach (['company' => ['Oplysninger', ''], 'users' => ['Brugere', '/brugere'], 'modules' => ['Moduler', '/moduler'], 'agreement' => ['Aftale', '/aftale'], 'meters' => ['Målere', '/maalere'], 'time' => ['Timer', '/timer'], 'posts' => ['Contentplan', '/contentplan'], 'content' => ['Content', '/content'], 'analytics' => ['Analyse', '/analyse'], 'brand' => ['Brand', '/brand']] as $key => [$label, $suffix]): ?>
<a href="<?= e(url('/admin/kunder/' . $company['id'] . $suffix)) ?>" <?= $tab === $key ? 'aria-current="page"' : '' ?>><?= e($label) ?></a>
<?php endforeach; ?>
</nav>
<p><a href="<?= e(url('/admin/beskeder/'.$company['id'])) ?>">Kundens beskeder</a></p>
