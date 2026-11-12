<?php
declare(strict_types=1);

require APP_ROOT.'/app/Views/admin/companies/header.php'; ?>
<div class="title-row"><h2>Contentbank</h2><a class="btn" href="<?= e(url('/admin/kunder/'.$company['id'].'/content/mappe/ny')) ?>">Opret mappe</a></div><p>Tilføj links til kundens mapper i Google Drev. Vælg Del med kunden, når mappen skal vises.</p>
<?php require APP_ROOT.'/app/Views/partials/content-folders.php'; ?>
<section class="usage-section"><div class="title-row"><h2>Shootplaner</h2><a class="btn" href="<?= e(url('/admin/kunder/'.$company['id'].'/content/shootplan/ny')) ?>">Opret shootplan</a></div><?php require APP_ROOT.'/app/Views/partials/shoot-plans.php'; ?></section>
