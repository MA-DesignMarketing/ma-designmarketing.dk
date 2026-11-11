<?php
declare(strict_types=1);

require APP_ROOT . '/app/Views/admin/companies/header.php'; ?>
<div class="card form-card"><h2>Kundens aftale</h2><?php require APP_ROOT . '/app/Views/partials/form-errors.php'; ?>
<form action="<?= e(url('/admin/kunder/' . $company['id'] . '/aftale')) ?>" method="post"><?= csrf_field() ?>
<label for="title">Aftalens titel</label><input id="title" name="title" maxlength="180" value="<?= e($values['title']) ?>" required>
<?php foreach (['description' => 'Pakkebeskrivelse', 'task_overview' => 'Opgaveoversigt', 'terms_text' => 'Vilkår'] as $key => $label): ?><label for="<?= e($key) ?>"><?= e($label) ?></label><textarea id="<?= e($key) ?>" name="<?= e($key) ?>" rows="6"><?= e($values[$key]) ?></textarea><?php endforeach; ?>
<label for="latest-invoice-url">Link til seneste faktura (valgfrit)</label><input id="latest-invoice-url" name="latest_invoice_url" type="url" maxlength="2048" value="<?= e($values['latest_invoice_url']) ?>" placeholder="https://...">
<label for="latest-invoice-label">Tekst på fakturalinket (valgfrit)</label><input id="latest-invoice-label" name="latest_invoice_label" maxlength="180" value="<?= e($values['latest_invoice_label']) ?>">
<button class="btn" type="submit">Gem aftale</button></form></div>
