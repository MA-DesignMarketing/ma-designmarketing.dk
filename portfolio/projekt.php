<?php
declare(strict_types=1);

require __DIR__ . '/includes/helpers.php';

$data = require __DIR__ . '/data/projects.php';
$id = $_GET['id'] ?? '';
$project = is_string($id) ? ($data['projects'][$id] ?? null) : null;
$activeNav = 'projekt';

if ($project === null) {
    http_response_code(404);
    $noIndex = true;
    $pageTitle = 'Projektet findes ikke | Portfolio';
    $pageDescription = 'Find et andet projekt i portfolioen.';
} else {
    $pageTitle = $project['title'] . ' – ' . $project['client'] . ' | Portfolio';
    $pageDescription = $project['teaser'];
    $canonicalPath = project_url($id, 'alle');
    $ogImage = image_url($project['cover']);

    $filter = $_GET['filter'] ?? 'alle';
    if (!is_string($filter) || !isset($data['categories'][$filter])
        || !in_array($filter, $project['categories'], true)) {
        $filter = 'alle';
    }
    $ids = project_ids_for_filter($data['projects'], $filter);
    $position = array_search($id, $ids, true);
    $previous = $ids[$position - 1] ?? null;
    $next = $ids[$position + 1] ?? null;
    $query = $filter === 'alle' ? '' : '?' . http_build_query(['filter' => $filter]);
    $backUrl = '/portfolio/' . $query . '#portfolio';

    // Tags og ydelser følger de samme kategorier som filtrene på forsiden.
    $services = [];
    foreach ($project['categories'] as $slug) {
        $services[] = $data['categories'][$slug];
    }
    $facts = $project['facts'];
    $facts['Ydelser'] = implode(' · ', $services);
}

include __DIR__ . '/includes/head.php';
include __DIR__ . '/includes/header.php';
?>
<main id="indhold" tabindex="-1">
  <?php if ($project === null): ?>
    <section class="project-intro">
      <div class="wrap">
        <h1>Projektet findes ikke</h1>
        <p>Jeg kunne ikke finde det projekt, du leder efter.</p>
        <a class="text-link" href="/portfolio/">Tilbage til portfolio</a>
      </div>
    </section>
  <?php else: ?>
    <section class="project-intro">
      <div class="wrap">
        <nav class="small" aria-label="Brødkrumme">
          <ol>
            <li><a href="<?= e($backUrl) ?>">Portfolio</a></li>
            <li aria-current="page"><span aria-hidden="true">›</span> <?= e($project['client']) ?></li>
          </ol>
        </nav>
        <p class="eyebrow"><?= e($project['client']) ?></p>
        <h1><?= e($project['title']) ?></h1>
        <ul class="project-tags">
          <?php foreach ($services as $service): ?>
            <li><?= e($service) ?></li>
          <?php endforeach; ?>
        </ul>
        <p><?= e($project['teaser']) ?></p>
      </div>
    </section>

    <figure class="project-cover wrap">
      <img src="<?= e(image_url($project['cover'])) ?>"
           width="<?= e((string) $project['cover_width']) ?>" height="<?= e((string) $project['cover_height']) ?>"
           fetchpriority="high" alt="<?= e('Coverbillede for ' . $project['client']) ?>">
      <?php if ($project['cover_caption'] !== ''): ?>
        <figcaption class="small"><?= e($project['cover_caption']) ?></figcaption>
      <?php endif; ?>
    </figure>

    <section class="project-facts">
      <div class="wrap">
        <h2>Projektinformation</h2>
        <dl>
          <?php foreach ($facts as $label => $value): ?>
            <?php if ($value !== ''): ?>
              <div>
                <dt><?= e($label) ?></dt>
                <dd><?= e($value) ?></dd>
              </div>
            <?php endif; ?>
          <?php endforeach; ?>
          <?php if ($project['website'] !== ''): ?>
            <div>
              <dt>Se kunden</dt>
              <dd><a href="<?= e($project['website']) ?>" target="_blank" rel="noopener"><?= e(parse_url($project['website'], PHP_URL_HOST)) ?></a></dd>
            </div>
          <?php endif; ?>
        </dl>
      </div>
    </section>

    <?php render_editorial('Opgaven', $project['task']); ?>
    <?php render_editorial('Sådan greb jeg opgaven an', $project['approach']); ?>
    <?php if ($project['results'] !== []): ?>
      <section class="project-results" aria-labelledby="results-title">
        <div class="wrap">
          <h2 id="results-title">Resultatet</h2>
          <?php
          // Kun kendte moduler må bruges som filnavne.
          $allowedTypes = ['full-width', 'two-columns', 'three-columns', 'before-after', 'image-text', 'video-vertical'];
          foreach ($project['results'] as $block) {
              $type = $block['type'] ?? null;
              if (in_array($type, $allowedTypes, true)) {
                  include __DIR__ . '/includes/media/' . $type . '.php';
              }
          }
          ?>
        </div>
      </section>
    <?php endif; ?>
    <?php render_editorial('Det tog jeg med mig', ['Min læring' => $project['learning']]); ?>
    <?php if ($project['review'] !== null): ?>
      <section id="kundeanmeldelse" class="project-review" aria-labelledby="review-title">
        <div class="wrap">
          <h2 id="review-title">Kundeanmeldelse</h2>
          <?php render_review($project['review']); ?>
        </div>
      </section>
    <?php endif; ?>

    <nav class="project-nav" aria-label="Projektnavigation">
      <div class="wrap">
        <?php if ($previous !== null): ?>
          <a class="text-link" rel="prev" href="<?= e(project_url($previous, $filter)) ?>">← Forrige projekt</a>
        <?php endif; ?>
        <a class="text-link project-back" href="<?= e($backUrl) ?>">Tilbage til portfolio</a>
        <?php if ($next !== null): ?>
          <a class="text-link" rel="next" href="<?= e(project_url($next, $filter)) ?>">Næste projekt →</a>
        <?php endif; ?>
      </div>
    </nav>
  <?php endif; ?>
  <?php include __DIR__ . '/includes/contact.php'; ?>
</main>
<?php include __DIR__ . '/includes/footer.php'; ?>
