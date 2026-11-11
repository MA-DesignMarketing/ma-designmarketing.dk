<?php
declare(strict_types=1);

?><a class="back-link" href="<?= e(url('/content')) ?>">← Til dit content</a><h1><?= e($plan['title']) ?></h1>
<?php require APP_ROOT.'/app/Views/partials/shoot-details.php'; ?>
<?php if($plan['status']==='done'): ?><p class="notice">Shootet er afsluttet. Du kan stadig se planen og kommentarerne.</p><?php endif; ?>
<?php require APP_ROOT.'/app/Views/partials/form-errors.php'; ?>
<?php $commentPath='/content/shootplan/'.$plan['id'].'/kommentar';require APP_ROOT.'/app/Views/partials/comment-thread.php'; ?>
