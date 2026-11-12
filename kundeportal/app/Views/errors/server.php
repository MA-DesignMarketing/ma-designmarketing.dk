<?php declare(strict_types=1); ?>
<p class="eyebrow">DER OPSTOD EN FEJL</p><h1>Vi kunne ikke vise siden</h1><p>Prøv igen om lidt. Kontakt Emma, hvis problemet fortsætter.</p><p>Fejlreference: <strong><?= e($reference) ?></strong></p>
<a class="btn" href="<?= e(url('/')) ?>">Til overblik</a><a class="text-link" href="mailto:info@ma-designmarketing.dk">Kontakt Emma</a>
<?php if($details!==null): ?><details><summary>Tekniske oplysninger til lokal fejlsøgning</summary><pre class="error-details"><?= e($details) ?></pre></details><?php endif; ?>
