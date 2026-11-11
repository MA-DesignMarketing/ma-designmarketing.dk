<?php
declare(strict_types=1);

require APP_ROOT . '/app/Views/admin/companies/header.php'; ?>
<div class="card form-card"><h2>Kundens moduler</h2><p>Menuen ændrer sig med det samme. Et skjult modul kan heller ikke åbnes via et direkte link. Eksisterende indhold gemmes, selvom du slår et modul fra.</p>
<?php require APP_ROOT . '/app/Views/partials/form-errors.php'; ?>
<form action="<?= e(url('/admin/kunder/' . $company['id'] . '/moduler')) ?>" method="post"><?= csrf_field() ?>
<?php require APP_ROOT . '/app/Views/admin/companies/module-fields.php'; ?>
<button class="btn" type="submit">Gem moduler</button></form></div>
