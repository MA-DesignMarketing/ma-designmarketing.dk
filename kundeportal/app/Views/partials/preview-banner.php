<?php
declare(strict_types=1);

?><?php if (App\Core\Auth::isPreviewing()): $previewCompany = App\Core\Auth::previewCompany(); ?>
<aside class="preview-banner" aria-label="Kundevisning">
  <p><strong>Du ser som kunde: <?= e($previewCompany['name'] ?? 'Kunden findes ikke længere') ?></strong><br>Kun læsning. Du er stadig logget ind som admin.</p>
  <form action="<?= e(url('/admin/stop-visning')) ?>" method="post"><?= csrf_field() ?><button class="btn btn-light" type="submit">Tilbage til admin</button></form>
</aside>
<?php endif; ?>
