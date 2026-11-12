<?php declare(strict_types=1);
$overlayFrame=true;$hidePreviewBanner=true;require APP_ROOT.'/app/Views/partials/head.php'; ?>
<main id="main" class="overlay-document" tabindex="-1" data-overlay-frame <?php if($adminEditor??false): ?>data-overlay-title="<?= e($title) ?>" data-overlay-company-name="<?= e($company['name']) ?>" data-overlay-company-color="<?= e(App\Services\CompanyColor::normalize($company['color'])??App\Services\CompanyColor::DEFAULT) ?>"<?php endif; ?> data-overlay-event="<?= e($overlayEvent??'') ?>" data-overlay-editor="<?= $adminEditor??false?'1':'0' ?>">
<?php require APP_ROOT.'/app/Views/partials/flash.php'; ?><?= $content ?>
</main></body></html>
