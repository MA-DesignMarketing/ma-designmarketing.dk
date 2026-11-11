<?php
declare(strict_types=1);

?><?php foreach (App\Core\Session::flashes() as $flash): ?>
<div class="flash <?= $flash['type'] === 'error' ? 'flash-error' : '' ?>" role="<?= $flash['type'] === 'error' ? 'alert' : 'status' ?>"><?= e($flash['message']) ?></div>
<?php endforeach; ?>
