<?php
declare(strict_types=1);

?><p class="eyebrow">FEJL <?= e($status) ?></p><h2><?= e($message) ?></h2><p><?= $status === 419 ? 'Genindlæs formularen, før du prøver igen.' : 'Du kan gå tilbage til dit overblik eller logge ind igen.' ?></p><a class="btn" href="<?= e(url('/')) ?>">Til overblik</a><a class="text-link" href="<?= e(url('/login')) ?>">Til login</a>
