<?php
declare(strict_types=1);

?><?php if ($errors): ?>
<div class="flash flash-error" role="alert" tabindex="-1" data-form-errors><p><strong>Tjek felterne, før du gemmer.</strong></p><ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>
