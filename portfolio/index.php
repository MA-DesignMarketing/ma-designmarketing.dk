<?php
declare(strict_types=1);

require __DIR__ . '/includes/helpers.php';

$data = require __DIR__ . '/data/projects.php';
$categories = $data['categories'];
$filters = ['alle' => 'Alle'] + $categories;
$filter = $_GET['filter'] ?? 'alle';
if (!is_string($filter) || !isset($categories[$filter])) {
    $filter = 'alle';
}

$pageTitle = 'Portfolio – Emma Dyhr Tønnesen';
$activeNav = 'portfolio';
$linkedinUrl = 'https://www.linkedin.com/in/emma-dyhr-t%C3%B8nnesen-433b35223/';
$canonicalPath = '/portfolio/';
$ogImage = image_url('emma.jpg');

$person = [
    '@context' => 'https://schema.org',
    '@type' => 'Person',
    'name' => 'Emma Dyhr Tønnesen',
    'jobTitle' => 'Selvstændig inden for design og digital markedsføring',
    'url' => absolute_url($canonicalPath),
    'email' => 'info@ma-designmarketing.dk',
    'worksFor' => [
        '@type' => 'Organization',
        'name' => 'MA – Design & Marketing',
        'url' => SITE_URL,
    ],
];
if ($linkedinUrl !== '') {
    $person['sameAs'] = [$linkedinUrl];
}

$skills = [
    'Illustrator' => 'illustrator.svg',
    'Photoshop' => 'photoshop.svg',
    'InDesign' => 'indesign.svg',
    'Premiere Pro' => 'premiere-pro.svg',
    'Lightroom' => 'lightroom.svg',
    'Canva' => 'canva.svg',
    'Figma' => 'figma.svg',
    'WordPress' => 'wordpress.svg',
    'Elementor' => 'elementor.svg',
    'Meta Business Suite' => 'meta-business-suite.svg',
    'HTML' => 'html.svg',
    'CSS' => 'css.svg',
    'GitHub' => 'github.svg',
    'PhpStorm' => 'phpstorm.svg',
    'Notion' => 'notion.svg',
    'Google Drive' => 'google-drive.svg',
    'ChatGPT' => 'chatgpt.svg',
    'Claude' => 'claude.svg',
];
$cv = [
    [
        'title' => 'Uddannelse',
        'icon' => 'calendar',
        'lines' => [
            '2026 – nu · Multimediedesign, Zealand',
            '2022 – 2023 · Digital Handelsassistent B2B',
        ],
    ],
    [
        'title' => 'Erhvervserfaring',
        'icon' => 'tools',
        'lines' => [
            '2024 – nu · Selvstændig, MA – Design & Marketing',
            '2024 – 2026 · Digital Marketingkoordinator, inco Cash & Carry',
        ],
    ],
];

include __DIR__ . '/includes/head.php';
?>
<script type="application/ld+json">
<?= json_encode($person, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?>
</script>
<?php include __DIR__ . '/includes/header.php';
?>
<main id="indhold" tabindex="-1">
  <section class="pf-hero" aria-labelledby="hero-title">
    <div class="wrap">
      <div class="pf-hero-intro">
        <h1 id="hero-title">Emma Dyhr Tønnesen</h1>
        <p class="lead">Selvstændig inden for design og digital markedsføring · Multimediedesignstuderende</p>
        <p>Jeg står bag MA – Design &amp; Marketing, hvor jeg hjælper små og mellemstore virksomheder med grafisk design, sociale medier og content creation. Sideløbende uddanner jeg mig til multimediedesigner.</p>
      </div>

      <div class="pf-hero-actions">
        <a class="btn btn-pf" href="#portfolio">Se mine projekter</a>
        <a class="btn btn-pf-ghost" href="#kontakt">Lad os tage en snak</a>
      </div>

      <div class="pf-hero-photo">
        <img src="<?= e(image_url('emma.jpg')) ?>" alt="Portræt af Emma Dyhr Tønnesen"
             width="700" height="700" fetchpriority="high">
      </div>

      <ul class="pf-hero-cv">
        <?php foreach ($cv as $row): ?>
          <li class="cv-row">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                 stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <?php if ($row['icon'] === 'calendar'): ?>
                <rect x="3" y="5" width="18" height="16" rx="2"/>
                <path d="M7 3v4m10-4v4M3 10h18M7 14h2m3 0h2m-7 3h2"/>
              <?php else: ?>
                <path d="M21 6.5a6 6 0 0 1-7.7 7.7l-6.5 6.5a2.5 2.5 0 0 1-3.5-3.5l6.5-6.5A6 6 0 0 1 17.5 3l-4 4 3.5 3.5z"/>
              <?php endif; ?>
            </svg>
            <div>
              <strong><?= e($row['title']) ?></strong>
              <?php foreach ($row['lines'] as $line): ?>
                <p class="small"><?= e($line) ?></p>
              <?php endforeach; ?>
            </div>
          </li>
        <?php endforeach; ?>
      </ul>

      <div class="pf-hero-links">
        <a href="mailto:info@ma-designmarketing.dk">info@ma-designmarketing.dk</a>
        <?php if ($linkedinUrl !== ''): ?>
          <a href="<?= e($linkedinUrl) ?>" target="_blank" rel="noopener">LinkedIn</a>
        <?php endif; ?>
      </div>
    </div>
  </section>

  <section class="skills" aria-labelledby="skills-title">
    <h2 id="skills-title" class="visually-hidden">Værktøjer jeg arbejder med</h2>
    <div class="skills-track wrap" role="group" tabindex="0" aria-label="Værktøjer, rul vandret">
      <?php for ($copy = 0; $copy < 2; $copy++): ?>
        <ul class="skills-list"<?= $copy === 1 ? ' aria-hidden="true" inert' : '' ?>>
          <?php foreach ($skills as $name => $filename): ?>
            <li>
              <?php if (is_file(__DIR__ . '/assets/img/logos/' . $filename)): ?>
                <img src="/portfolio/assets/img/logos/<?= e($filename) ?>" alt="" width="32" height="32" draggable="false">
              <?php endif; ?>
              <?= e($name) ?>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endfor; ?>
    </div>
    <button type="button" class="skills-toggle" aria-pressed="false" hidden>Afspil værktøjsbanner</button>
  </section>

  <section id="portfolio" class="pf-projects" aria-labelledby="portfolio-title">
    <div class="wrap">
      <h2 id="portfolio-title">Portfolio</h2>
      <div class="project-filters" role="group" aria-label="Filtrér projekter">
        <?php foreach ($filters as $slug => $label): ?>
          <button type="button" class="filter-chip" data-filter="<?= e($slug) ?>"
                  aria-pressed="<?= e($filter === $slug ? 'true' : 'false') ?>">
            <svg width="16" height="16" viewBox="0 0 16 16" aria-hidden="true">
              <path d="M2 8l4 4 8-8" fill="none" stroke="currentColor" stroke-width="2"/>
            </svg>
            <?= e($label) ?>
          </button>
          <!-- Almindelige links virker også, hvis scriptet ikke indlæses. -->
          <a class="filter-chip" href="/portfolio/<?= e($slug === 'alle' ? '' : '?' . http_build_query(['filter' => $slug])) ?>#portfolio"
             <?= $filter === $slug ? 'aria-current="true"' : '' ?>><?= e($label) ?></a>
        <?php endforeach; ?>
      </div>
      <p class="visually-hidden" aria-live="polite" id="filter-status"></p>
      <div class="project-grid">
        <?php foreach ($data['projects'] as $id => $project): ?>
          <?php include __DIR__ . '/includes/project-card.php'; ?>
        <?php endforeach; ?>
      </div>

      <?php foreach ($data['projects'] as $id => $project): ?>
        <?php if ($project['review'] !== null): ?>
          <dialog id="review-<?= e($id) ?>" class="review-dialog" aria-labelledby="review-<?= e($id) ?>-title">
            <div class="review-content">
              <h2 id="review-<?= e($id) ?>-title" class="visually-hidden">Anmeldelse fra <?= e($project['review']['name']) ?></h2>
              <?php render_review($project['review']); ?>
              <button type="button" class="dialog-close" aria-label="Luk anmeldelsen"><span aria-hidden="true">×</span></button>
            </div>
          </dialog>
        <?php endif; ?>
      <?php endforeach; ?>
    </div>
  </section>
  <?php include __DIR__ . '/includes/contact.php'; ?>
</main>
<?php include __DIR__ . '/includes/footer.php'; ?>
