<?php declare(strict_types=1);require APP_ROOT.'/app/Views/admin/companies/header.php'; ?>
<section class="card form-card"><h2><?= $folder?'Mappens oplysninger':'Opret mappe' ?></h2><?php require APP_ROOT.'/app/Views/partials/form-errors.php'; ?>
<form method="post" enctype="multipart/form-data" action="<?= e(url('/admin/kunder/'.$company['id'].'/content/mappe'.($folder?'/'.$folder['id']:''))) ?>"><?= csrf_field() ?><input type="hidden" name="version" value="<?= e($values['version']) ?>">
<label for="name">Navn</label><input id="name" name="name" maxlength="180" value="<?= e($values['name']) ?>" required>
<label for="drive-url">Link til Google Drev</label><input id="drive-url" name="drive_url" type="url" maxlength="2048" value="<?= e($values['drive_url']??'') ?>" placeholder="https://drive.google.com/drive/folders/..." required>
<label for="folder-image">Mappebillede (valgfrit) · JPG, PNG eller WEBP, maks. 5 MB</label><input id="folder-image" name="image" type="file" accept=".jpg,.jpeg,.png,.webp"><p class="field-help">Uden billede vises en Google Drev-pladsholder. Et nyt billede erstatter det eksisterende. Ved fejl skal du vælge filen igen.</p>
<?php if(!empty($folder['image_stored_name'])): ?><img class="drive-folder-image" src="<?= e(url('/mappebillede/'.$folder['id'])) ?>" alt="<?= e($folder['name']) ?>"><?php endif; ?>
<label class="checkbox-label"><input name="shared" type="checkbox" value="1" <?= $values['shared']?'checked':'' ?>> Del med kunden</label><button class="btn" type="submit">Gem mappe</button></form></section>
