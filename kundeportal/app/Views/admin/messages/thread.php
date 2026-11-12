<?php declare(strict_types=1); ?>
<a class="back-link" href="<?= e(url('/admin/beskeder')) ?>">← Alle beskeder</a><h1><?= e($company['name']) ?></h1><p><a href="<?= e(url('/admin/kunder/'.$company['id'])) ?>">Kundens indstillinger</a></p>
<?php if(!$canSend): ?><section class="card"><p>Du kan læse historikken. Aktivér kunden og Kontakt mig-modulet for at sende nye beskeder.</p><a href="<?= e(url('/admin/kunder/'.$company['id'].'/moduler')) ?>">Kundens moduler</a></section><?php endif; ?>
<?php require APP_ROOT.'/app/Views/partials/message-thread.php'; ?>
