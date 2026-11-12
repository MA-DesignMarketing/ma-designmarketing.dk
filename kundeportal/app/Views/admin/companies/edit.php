<?php
declare(strict_types=1);

require APP_ROOT . '/app/Views/admin/companies/header.php'; ?>
<div class="card form-card"><h2>Kundens oplysninger</h2>
<?php require APP_ROOT . '/app/Views/partials/form-errors.php'; ?>
<form action="<?= e(url('/admin/kunder/' . $company['id'])) ?>" method="post" enctype="multipart/form-data"><?= csrf_field() ?>
<?php require APP_ROOT . '/app/Views/admin/companies/fields.php'; ?>
<button class="btn" type="submit">Gem oplysninger</button></form></div>
