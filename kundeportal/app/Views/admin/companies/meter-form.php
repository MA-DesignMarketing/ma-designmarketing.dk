<?php
declare(strict_types=1);

require APP_ROOT . '/app/Views/admin/companies/header.php'; ?>
<div class="card form-card"><h2><?= $meter ? 'Redigér måler' : 'Opret måler' ?></h2><?php require APP_ROOT . '/app/Views/partials/form-errors.php'; ?>
<form action="<?= e(url('/admin/kunder/' . $company['id'] . '/maalere' . ($meter ? '/' . $meter['id'] : ''))) ?>" method="post"><?= csrf_field() ?>
<div class="form-grid"><div><label for="name">Navn</label><input id="name" name="name" maxlength="180" value="<?= e($values['name']) ?>" required></div><div><label for="unit">Enhed, fx timer eller opslag</label><input id="unit" name="unit" maxlength="50" value="<?= e($values['unit']) ?>" required></div>
<div><label for="quantity">Aftalt mængde</label><input id="quantity" name="quantity" inputmode="decimal" value="<?= e($values['quantity']) ?>" required></div>
<div><label for="rate">Kr. pr. enhed ekskl. moms (valgfrit)</label><input id="rate" name="rate" inputmode="decimal" value="<?= e($values['rate']) ?>"></div>
<div><label for="period">Periode</label><select id="period" name="period"><?php foreach (['monthly' => 'Kalendermåned', 'until_used' => 'Samlet klippekort'] as $key => $label): ?><option value="<?= e($key) ?>" <?= $values['period'] === $key ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></div>
<div><label for="source">Forbrugskilde</label><select id="source" name="source"><?php foreach (['manual' => 'Manuel registrering', 'posts' => 'Publicerede opslag (ikke stories)', 'stories' => 'Publicerede stories'] as $key => $label): ?><option value="<?= e($key) ?>" <?= $values['source'] === $key ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></div>
<div><label for="warn-percent">Advarselsgrænse i procent</label><input id="warn-percent" name="warn_percent" type="number" min="1" max="100" value="<?= e($values['warn_percent']) ?>" required></div>
<div><label for="sort-order">Rækkefølge</label><input id="sort-order" name="sort_order" type="number" value="<?= e($values['sort_order']) ?>" required></div></div>
<label class="checkbox-label"><input type="checkbox" name="active" value="1" <?= $values['active'] ? 'checked' : '' ?>> Aktiv måler</label>
<p class="field-help">Ændrer du aftalt mængde, kilde eller periode, beregnes hele historikken efter den nye opsætning. Eksisterende registreringer bevares. En allerede sendt advarsel sendes ikke igen i samme periode.</p>
<button class="btn" type="submit">Gem måler</button></form></div>
