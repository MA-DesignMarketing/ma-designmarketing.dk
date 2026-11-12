<?php
declare(strict_types=1);
// Fejlsiden må også virke, når databasen eller sessionen ikke kan læses.
$hidePreviewBanner = true;
require APP_ROOT . '/app/Views/partials/head.php'; ?>
<div class="error-shell"><header><a class="brand" href="<?= e(url('/')) ?>" aria-label="MA Design & Marketing, forsiden"><?php require APP_ROOT . '/app/Views/partials/logo.php'; ?></a></header>
<main id="main" class="card error-card" tabindex="-1"><?php if(isset($_SESSION['preview_company_id'])): ?><p class="notice">Du er i læsevisningen “Se som kunde”.</p><?php endif; ?><?= $content ?></main></div>
</body></html>
