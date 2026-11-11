<?php
declare(strict_types=1);

require APP_ROOT . '/app/Views/admin/companies/header.php'; ?>
<p class="lead">Alle brugere her har kun adgang til <?= e($company['name']) ?>. Kunden vælger sin egen adgangskode via et link, der gælder i én time.</p>
<?php if (!$company['active']): ?><p class="notice">Kunden er inaktiv. Du kan klargøre brugerne, men de får først adgang, og du kan først sende mails, når kunden er aktiveret.</p><?php endif; ?>
<section class="card form-card" aria-labelledby="new-user-heading"><h2 id="new-user-heading">Opret kundebruger</h2>
<?php $state = App\Core\FormState::pull('user:new:' . $company['id'], ['name' => '', 'email' => '', 'active' => 1]); $values = $state['values']; $errors = $state['errors']; $fieldPrefix = 'new-'; require APP_ROOT . '/app/Views/partials/form-errors.php'; ?>
<form action="<?= e(url('/admin/kunder/' . $company['id'] . '/brugere')) ?>" method="post"><?= csrf_field() ?>
<?php require APP_ROOT . '/app/Views/admin/companies/user-fields.php'; ?>
<p class="field-help">Der sendes automatisk en velkomstmail, når både kunden og brugeren er aktive.</p><button class="btn" type="submit">Opret bruger</button></form></section>
<section class="user-list" aria-labelledby="users-heading"><h2 id="users-heading">Kundens brugere</h2>
<?php if (!$clients): ?><div class="card"><p>Kunden har ingen brugere endnu. Opret den første ovenfor.</p></div><?php endif; ?>
<?php foreach ($clients as $client): ?>
<article class="card form-card"><h3><?= e($client['name']) ?></h3><p class="field-help"><?= $client['active'] ? 'Aktiv bruger' : 'Inaktiv bruger' ?> · <?= $client['must_change_password'] ? 'Afventer valg af adgangskode' : 'Adgangskode er valgt' ?></p>
<?php $state = App\Core\FormState::pull('user:' . $client['id'], $client); $values = $state['values']; $errors = $state['errors']; $fieldPrefix = 'user-' . $client['id'] . '-'; require APP_ROOT . '/app/Views/partials/form-errors.php'; ?>
<form action="<?= e(url('/admin/kunder/' . $company['id'] . '/brugere/' . $client['id'])) ?>" method="post"><?= csrf_field() ?>
<?php require APP_ROOT . '/app/Views/admin/companies/user-fields.php'; ?>
<p class="field-help">Når du gemmer ændringer, afsluttes brugerens tidligere login og adgangskodelinks.</p><button class="btn" type="submit">Gem bruger<span class="visually-hidden"> <?= e($client['name']) ?></span></button></form>
<?php if ($company['active'] && $client['active']): ?>
<form class="invitation-form" action="<?= e(url('/admin/kunder/' . $company['id'] . '/brugere/' . $client['id'] . '/velkomst')) ?>" method="post"><?= csrf_field() ?><button class="btn btn-outline" type="submit"><?= $client['must_change_password'] ? 'Send velkomstmail igen' : 'Send link til ny adgangskode' ?><span class="visually-hidden"> til <?= e($client['name']) ?></span></button></form>
<?php endif; ?>
</article>
<?php endforeach; ?>
</section>
