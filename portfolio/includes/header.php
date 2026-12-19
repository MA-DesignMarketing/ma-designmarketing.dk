<?php
declare(strict_types=1);

$current = match ($activeNav ?? null) {
    'portfolio' => 'page',
    'projekt' => 'true',
    default => null,
};
?>
<a class="skip-link" href="#indhold">Spring til indhold</a>
<header class="nav">
  <div class="wrap">
    <a href="/" class="brand" aria-label="MA Design & Marketing, til forsiden">
      <span class="logo-mark" aria-hidden="true">MA</span>
      <span class="brand-name">DESIGN &amp; MARKETING</span>
    </a>
    <nav aria-label="Hovedmenu">
      <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="main-menu">
        <span class="visually-hidden">Menu</span>
        <svg width="26" height="26" viewBox="0 0 24 24" aria-hidden="true">
          <path d="M2 5h20 M2 12h20 M2 19h20" stroke="currentColor" stroke-width="2"/>
        </svg>
      </button>
      <ul class="nav-links" id="main-menu">
        <li><a href="/#services">Services</a></li>
        <li><a href="/#proces">Sådan arbejder jeg</a></li>
        <li><a href="/#om-mig">Om mig</a></li>
        <li><a href="/portfolio/"<?php if ($current !== null): ?> aria-current="<?= e($current) ?>"<?php endif; ?>>Portfolio</a></li>
        <li><a href="/#faq">FAQ</a></li>
      </ul>
    </nav>
    <div class="nav-actions">
      <a href="https://kundeportal.ma-designmarketing.dk" class="btn btn-ghost" data-customer-portal>Kundeportal</a>
      <a href="/prisberegner.php" class="btn btn-primary">Beregn pris</a>
    </div>
  </div>
</header>
