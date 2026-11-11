<?php
declare(strict_types=1);

require APP_ROOT . '/app/Views/partials/head.php'; ?>
<div class="auth-shell">
  <div class="auth-intro">
    <a class="brand" href="<?= e(url('/')) ?>" aria-label="MA Design & Marketing, forsiden"><?php require APP_ROOT . '/app/Views/partials/logo.php'; ?></a>
    <div><p class="eyebrow">DIN KUNDEPORTAL</p><h1>Plads til et<br>godt samarbejde.</h1><p>Her samler vi aftaler, idéer og indhold til din virksomhed.</p></div>
    <p class="intro-footer">Din digitale partner</p>
  </div>
  <main id="main" class="auth-main" tabindex="-1"><div class="auth-card">
    <?php require APP_ROOT . '/app/Views/partials/flash.php'; ?>
    <?= $content ?>
  </div></main>
</div>
</body></html>
