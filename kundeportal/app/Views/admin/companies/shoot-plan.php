<?php
declare(strict_types=1);

require APP_ROOT.'/app/Views/admin/companies/header.php'; ?>
<div class="card form-card"><h2><?= $plan?'Shootplanens oplysninger':'Opret shootplan' ?></h2><?php require APP_ROOT.'/app/Views/partials/form-errors.php'; ?>
<form action="<?= e(url('/admin/kunder/'.$company['id'].'/content/shootplan'.($plan?'/'.$plan['id']:''))) ?>" method="post"><?= csrf_field() ?><input type="hidden" name="version" value="<?= e($values['version']) ?>">
<label for="title">Titel</label><input id="title" name="title" maxlength="180" value="<?= e($values['title']) ?>" required>
<label for="shoot-date">Dato og tid · dansk tid</label><input id="shoot-date" name="shoot_date" type="datetime-local" value="<?= e($values['shoot_date']) ?>">
<label for="location">Sted</label><input id="location" name="location" maxlength="255" value="<?= e($values['location']) ?>">
<label for="description">Beskrivelse</label><textarea id="description" name="description" rows="6"><?= e($values['description']) ?></textarea>
<label for="checklist">Tjekliste · ét punkt pr. linje</label><textarea id="checklist" name="checklist" rows="6"><?= e($values['checklist']) ?></textarea>
<label for="status">Status</label><select id="status" name="status"><?php foreach(App\Models\ShootPlan::STATUSES as $key=>$label): ?><option value="<?= e($key) ?>" <?= $values['status']===$key?'selected':'' ?>><?= e($label) ?></option><?php endforeach; ?></select>
<p class="field-help">Kladder ses kun af admin. Delte og afsluttede planer kan læses af kunden. Kunden kan kommentere, mens planen er delt. Knyt materiale til planen på mappens redigeringsside.</p><button class="btn" type="submit">Gem shootplan</button></form></div>
<?php if($plan): ?><section class="usage-section"><h2>Planens mapper</h2><?php $adminView=true;require APP_ROOT.'/app/Views/partials/content-folders.php'; ?></section>
<?php if($plan['status']==='draft'): ?><p class="notice">Kommentarerne bliver synlige for kunden, når du deler planen.</p><?php endif; ?>
<?php $commentPath='/admin/kunder/'.$company['id'].'/content/shootplan/'.$plan['id'].'/kommentar';require APP_ROOT.'/app/Views/partials/comment-thread.php'; ?><?php endif; ?>
