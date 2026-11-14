<?php
declare(strict_types=1);

require APP_ROOT . '/app/Views/partials/head.php';
$menuUnread=$menuUnread??0;
$currentPath = (new App\Core\Request())->path(); ?>
<div class="portal-shell">
  <aside class="sidebar">
    <a class="brand" href="<?= e(url('/')) ?>" aria-label="MA Design & Marketing, forsiden"><?php require APP_ROOT . '/app/Views/partials/logo.php'; ?></a>
    <button class="menu-toggle" type="button" aria-expanded="false" aria-controls="portal-menu">Menu</button>
    <nav id="portal-menu" class="portal-menu" aria-label="Hovedmenu">
      <a href="<?= e(url('/')) ?>" <?= $currentPath === '/' ? 'aria-current="page"' : '' ?>>Overblik</a>
      <?php foreach (App\Models\CompanyModule::LABELS as $key => [$label, $path]): ?>
        <?php if (in_array($key, $modules, true)): ?>
        <a href="<?= e(url($path)) ?>" <?= ($currentPath === $path || str_starts_with($currentPath, $path . '/')) ? 'aria-current="page"' : '' ?>><?= e($label) ?><?php if($key==='contact'): ?> <?php if($menuUnread>0): ?><span class="menu-badge" aria-hidden="true"><?= e($menuUnread) ?></span><span class="visually-hidden"> <?= e($menuUnread) ?> <?= $menuUnread===1?'ulæst besked':'ulæste beskeder' ?></span><?php endif; ?><?php endif; ?></a>
        <?php endif; ?>
      <?php endforeach; ?>
      <a href="<?= e(url('/konto')) ?>" <?= $currentPath === '/konto' ? 'aria-current="page"' : '' ?>>Din konto</a>
      <?php if (!App\Core\Auth::isPreviewing()): ?><form action="<?= e(url('/logout')) ?>" method="post"><?= csrf_field() ?><button class="nav-logout" type="submit">Log ud</button></form><?php endif; ?>
    </nav>
    <p class="sidebar-note">Din digitale partner</p>
  </aside>
  <main id="main" class="portal-main <?= ($brandPage??false)?'brand-main':'' ?>" tabindex="-1">
    <header class="page-header"><p class="eyebrow">DIN KUNDEPORTAL</p><p>Hej <?= e($user['name']) ?></p></header>
    <?php require APP_ROOT . '/app/Views/partials/flash.php'; ?>
    <?= $content ?>
  </main>
</div>
<?php if($postOverlay??false){require APP_ROOT.'/app/Views/partials/post-dialog.php';} ?>
</body></html>
