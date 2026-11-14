<?php declare(strict_types=1); ?>
<p class="field-help">Forespørgsler uden aftale slettes automatisk efter <?= e(App\Core\Config::get('lead_retention_months',12)) ?> måneder. Det gælder Ny og Kontaktet uden ændringer i perioden. Tabte forespørgsler slettes ved næste oprydning.</p>
