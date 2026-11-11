<?php
declare(strict_types=1);

require APP_ROOT.'/app/Views/admin/companies/header.php'; ?>
<div class="card form-card"><h2><?= $folder?'Mappens oplysninger':'Opret mappe' ?></h2><?php require APP_ROOT.'/app/Views/partials/form-errors.php'; ?>
<form action="<?= e(url('/admin/kunder/'.$company['id'].'/content/mappe'.($folder?'/'.$folder['id']:''))) ?>" method="post"><?= csrf_field() ?><input type="hidden" name="version" value="<?= e($values['version']) ?>">
<label for="name">Mappenavn</label><input id="name" name="name" maxlength="180" value="<?= e($values['name']) ?>" required>
<label for="shoot-plan">Tilknyttet shootplan (valgfrit)</label><select id="shoot-plan" name="shoot_plan_id"><option value="">Ingen shootplan</option><?php foreach($plans as $choice): ?><option value="<?= e($choice['id']) ?>" <?= (string)$values['shoot_plan_id']===(string)$choice['id']?'selected':'' ?>><?= e($choice['title'].' · '.App\Models\ShootPlan::STATUSES[$choice['status']]) ?></option><?php endforeach; ?></select>
<label for="sort-order">Rækkefølge</label><input id="sort-order" name="sort_order" type="number" value="<?= e($values['sort_order']) ?>" required>
<label class="checkbox-label"><input type="checkbox" name="shared" value="1" <?= $values['shared']?'checked':'' ?>> Del mappe og filer med kunden</label><p class="field-help">En mappe knyttet til en kladdeshootplan forbliver skjult, indtil planen deles. Mapper og filer, der ikke er delt, er også skjult i contentplanen og via direkte fil-links.</p><button class="btn" type="submit">Gem mappe</button></form></div>
<?php if($folder): ?>
<section class="card form-card upload-card"><h2>Upload filer</h2><p class="notice"><?= (new App\Models\Folder())->isVisible($folder)?'Mappen er delt. Nye filer bliver synlige for kunden med det samme.':'Mappen er skjult hos kunden. Uploads vises først, når mappen og eventuel shootplan er delt.' ?></p>
<p>JPG, PNG, WEBP, GIF, MP4, MOV og PDF. Højst <?= e($limits['count']) ?> filer ad gangen og <?= e(byte_size($limits['file'])) ?> pr. fil. Samlet grænse pr. upload: <?= e($limits['post']>0?byte_size($limits['post']):'serverens aktuelle grænse') ?>.</p>
<form action="<?= e(url('/admin/kunder/'.$company['id'].'/content/mappe/'.$folder['id'].'/upload')) ?>" method="post" enctype="multipart/form-data" data-upload-form><?= csrf_field() ?><input type="hidden" name="file_count" value=""><label for="files">Vælg filer</label><input id="files" type="file" name="files[]" accept=".jpg,.jpeg,.png,.webp,.gif,.mp4,.mov,.pdf" multiple required data-max-files="<?= e($limits['count']) ?>" data-max-bytes="<?= e($limits['file']) ?>" data-max-post="<?= e($limits['post']) ?>"><p data-upload-message role="status"></p><button class="btn" type="submit">Upload filer</button></form></section>
<section class="usage-section"><h2>Mappens filer</h2><?php require APP_ROOT.'/app/Views/partials/content-files.php'; ?></section>
<?php endif; ?>
