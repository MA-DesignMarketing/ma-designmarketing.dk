<?php
declare(strict_types=1);

?>Hej,

Forbruget hos <?= $company['name'] ?> har nået den aftalte advarselsgrænse på <?= $meter['warn_percent'] ?> %.

<?= $meter['name'] ?>: <?= decimal_number($summary['used']) ?> af <?= decimal_number($summary['quantity']) ?> <?= $meter['unit'] ?> brugt (<?= decimal_number($summary['percent']) ?> %).
Periode: <?= $summary['period']['label'] ?>.

Du kan se forbruget her:
<?= $link ?>

Venlig hilsen
Emma
MA Design & Marketing
