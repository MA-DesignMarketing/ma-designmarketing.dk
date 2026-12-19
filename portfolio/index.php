<?php
declare(strict_types=1);

require __DIR__ . '/includes/helpers.php';

$pageTitle = 'Portfolio – Emma Dyhr Tønnesen';
include __DIR__ . '/includes/head.php';
?>
<main class="wrap">
  <!-- Stilprøven erstattes af heroen i trin 4. -->
  <div class="style-sample">
    <p class="eyebrow">Salon Auralilja</p>
    <h1>Portfolio</h1>
    <p class="lead">Udvalgte projekter fra mit første semester på multimediedesign.</p>
    <h2>Visuel identitet</h2>
    <h3>Farver og typografi</h3>
    <p>Her kan du sammenligne overskrifter, brødtekst og <a href="#knapper">knapperne nedenfor</a>.</p>
    <p><a class="text-link" href="/portfolio/">Tilbage til portfolio</a></p>
    <div class="sample-buttons" id="knapper">
      <button type="button" class="btn btn-pf">Se projekt</button>
      <button type="button" class="btn btn-pf-ghost">Kontakt mig</button>
      <button type="button" class="btn btn-pf" disabled>Deaktiveret</button>
    </div>
  </div>
</main>
</body>
</html>
