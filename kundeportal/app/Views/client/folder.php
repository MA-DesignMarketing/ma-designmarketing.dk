<?php
declare(strict_types=1);

?><a class="back-link" href="<?= e(url('/content')) ?>">← Til dit content</a><h1><?= e($folder['name']) ?></h1>
<?php if($folder['shoot_plan_id']!==null): ?><p><a href="<?= e(url('/content/shootplan/'.$folder['shoot_plan_id'])) ?>">Se shootplanen</a></p><?php endif; ?>
<p>Brugt betyder, at filen indgår i mindst ét opslag. Filer kan bruges igen, hvis det passer til indholdet.</p>
<?php require APP_ROOT.'/app/Views/partials/content-files.php'; ?>
