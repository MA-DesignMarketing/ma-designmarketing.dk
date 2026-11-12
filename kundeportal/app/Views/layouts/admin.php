<?php
declare(strict_types=1);

require APP_ROOT . '/app/Views/partials/head.php';
$currentPath = (new App\Core\Request())->path(); ?>
<div class="portal-shell">
  <aside class="sidebar">
    <a class="brand" href="<?= e(url('/admin')) ?>" aria-label="MA Design & Marketing, forsiden"><?php require APP_ROOT . '/app/Views/partials/logo.php'; ?></a>
    <button class="menu-toggle" type="button" aria-expanded="false" aria-controls="portal-menu">Menu</button>
    <nav id="portal-menu" class="portal-menu" aria-label="Hovedmenu">
      <a href="<?= e(url('/admin')) ?>" <?= $currentPath === '/admin' ? 'aria-current="page"' : '' ?>>Overblik</a>
      <a href="<?= e(url('/admin/kunder')) ?>" <?= str_starts_with($currentPath, '/admin/kunder') ? 'aria-current="page"' : '' ?>>Kunder</a>
      <a href="<?= e(url('/admin/beskeder')) ?>" <?= str_starts_with($currentPath, '/admin/beskeder') ? 'aria-current="page"' : '' ?>>Beskeder</a>
      <a href="<?= e(url('/konto')) ?>" <?= $currentPath === '/konto' ? 'aria-current="page"' : '' ?>>Din konto</a>
      <form action="<?= e(url('/logout')) ?>" method="post"><?= csrf_field() ?><button class="nav-logout" type="submit">Log ud</button></form>
    </nav>
    <p class="sidebar-note">Din digitale partner</p>
  </aside>
  <main id="main" class="portal-main" tabindex="-1">
    <header class="page-header"><p class="eyebrow">EMMAS ARBEJDSRUM</p><p>Hej <?= e($user['name']) ?></p></header>
    <?php require APP_ROOT . '/app/Views/partials/flash.php'; ?>
    <?= $content ?>
  </main>
</div>
</body></html>
