<?php
declare(strict_types=1);

?><a class="back-link" href="<?= e(url('/admin/kunder')) ?>">← Alle kunder</a><h1>Opret kunde</h1><p class="lead">Start med virksomheden. Bagefter kan du oprette brugere og sende dem adgang til portalen.</p>
<div class="card form-card"><?php require APP_ROOT . '/app/Views/partials/form-errors.php'; ?>
<form action="<?= e(url('/admin/kunder')) ?>" method="post" enctype="multipart/form-data"><?= csrf_field() ?><?php if(!empty($values['lead_id'])): ?><input type="hidden" name="lead_id" value="<?= e($values['lead_id']) ?>"><?php endif; ?>
<?php require APP_ROOT . '/app/Views/admin/companies/fields.php'; ?>
<?php require APP_ROOT . '/app/Views/admin/companies/module-fields.php'; ?>
<?php if($suggestedMeter??null): ?><fieldset><legend>Foreslået klippekort</legend><p>Timer · <?= e($suggestedMeter['hours']) ?> timer · <?= e(kr($suggestedMeter['rate'])) ?> pr. time · indtil opbrugt.</p><label for="create-lead-meter"><input id="create-lead-meter" type="checkbox" name="create_lead_meter" value="1" <?= ($values['create_lead_meter']??'')==='1'?'checked':'' ?>> Opret måleren “Timer” med klippekortet fra forespørgslen</label></fieldset><?php endif; ?>
<button class="btn" type="submit">Opret kunde</button></form></div>
