<?php declare(strict_types=1); require APP_ROOT.'/app/Views/admin/companies/header.php'; ?>
<section class="card"><h2>Månedsanalyser</h2>
<?php if(!$enabled): ?><p>Analyse er et tilvalg til kunder med Social Media Management. Tilføj modulet, før du opretter analyser.</p><a class="btn" href="<?= e(url('/admin/kunder/'.$company['id'].'/moduler')) ?>">Tilføj Analyse</a>
<?php else: ?><p>Opret én samlet analyse pr. måned. Kunden ser kun de publicerede analyser.</p>
<form method="get" action="<?= e(url('/admin/kunder/'.$company['id'].'/analyse')) ?>"><label for="month">Vælg måned</label><input id="month" type="month" name="maaned" value="<?= e($chosen) ?>" required><button class="btn">Vælg måned</button></form>
<p><a class="btn" href="<?= e(url('/admin/kunder/'.$company['id'].'/analyse/'.$chosen)) ?>">Opret eller redigér <?= e(danish_month($chosen.'-01')) ?></a></p>
<?php foreach($reports as $item): ?><p><a href="<?= e(url('/admin/kunder/'.$company['id'].'/analyse/'.substr($item['month'],0,7))) ?>"><?= e(danish_month($item['month'])) ?></a> · <?= $item['published']?'Publiceret':'Kladde' ?></p><?php endforeach; ?>
<?php endif; ?></section>
