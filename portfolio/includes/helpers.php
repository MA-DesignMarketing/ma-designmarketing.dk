<?php
declare(strict_types=1);

// På webhotellet logges fejl uden at vise tekniske oplysninger til besøgende.
if (PHP_SAPI !== 'cli-server') {
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
}

const SITE_URL = 'https://ma-designmarketing.dk';

function absolute_url(string $path): string
{
    return SITE_URL . '/' . ltrim($path, '/');
}

function e(string $text): string
{
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

function image_url(string $filename): string
{
    // Kod hvert led for sig, så skråstreger mellem mapper bevares.
    return '/images/' . implode('/', array_map('rawurlencode', explode('/', $filename)));
}

function render_editorial(string $heading, array $items): void
{
    ?>
    <section class="editorial">
      <div class="wrap">
        <h2><?= e($heading) ?></h2>
        <dl>
          <?php foreach ($items as $label => $text): ?>
            <div>
              <dt><?= e($label) ?></dt>
              <dd><?= e($text) ?></dd>
            </div>
          <?php endforeach; ?>
        </dl>
      </div>
    </section>
    <?php
}

function render_figure(array $item, string $class = ''): void
{
    ?>
    <figure<?php if ($class !== ''): ?> class="<?= e($class) ?>"<?php endif; ?>>
      <?php if (isset($item['label'])): ?>
        <span class="media-label"><?= e($item['label']) ?></span>
      <?php endif; ?>
      <?php if (!empty($item['video'])): ?>
        <video controls playsinline preload="metadata" poster="<?= e(image_url($item['poster'])) ?>"
               aria-label="<?= e($item['alt']) ?>">
          <source src="<?= e(image_url($item['video'])) ?>" type="video/mp4">
        </video>
      <?php else: ?>
        <img src="<?= e(image_url($item['src'])) ?>" alt="<?= e($item['alt']) ?>"
             <?php if (isset($item['width'], $item['height'])): ?>
               width="<?= e((string) $item['width']) ?>" height="<?= e((string) $item['height']) ?>"
             <?php endif; ?>
             loading="lazy" decoding="async">
      <?php endif; ?>
      <?php if ($item['caption'] !== ''): ?>
        <figcaption class="small"><?= e($item['caption']) ?></figcaption>
      <?php endif; ?>
    </figure>
    <?php
}

function render_media_grid(array $block): void
{
    ?>
    <div class="media-grid media-<?= e($block['type']) ?>">
      <?php foreach ($block['items'] as $item): ?>
        <?php render_figure($item); ?>
      <?php endforeach; ?>
    </div>
    <?php
}

function project_ids_for_filter(array $projects, string $filter): array
{
    $ids = [];
    foreach ($projects as $id => $project) {
        if ($filter === 'alle' || in_array($filter, $project['categories'], true)) {
            $ids[] = $id;
        }
    }
    return $ids;
}

function project_url(string $id, string $filter): string
{
    $params = ['id' => $id];
    if ($filter !== 'alle') {
        $params['filter'] = $filter;
    }
    return '/portfolio/projekt.php?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
}

// Dialogen og projektsiden deler den fulde anmeldelse.
function render_review(array $review): void
{
    ?>
    <figure>
      <blockquote>“<?= e($review['quote']) ?>”</blockquote>
      <figcaption class="small"><?= e($review['name']) ?> · <?= e($review['role']) ?></figcaption>
    </figure>
    <?php
}
