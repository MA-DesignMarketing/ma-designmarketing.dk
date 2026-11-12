<?php
declare(strict_types=1);

require APP_ROOT.'/app/Views/admin/companies/header.php'; ?><div class="title-row"><h2>Kundens contentplan</h2><a class="btn" data-post-overlay href="<?= e(url($basePath.'/ny')) ?>">Opret opslag</a></div><?php require APP_ROOT.'/app/Views/partials/content-plan.php'; ?>
