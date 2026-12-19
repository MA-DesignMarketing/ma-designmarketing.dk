<?php
declare(strict_types=1);

$hidden = $filter !== 'alle' && !in_array($filter, $project['categories'], true);
$params = ['id' => $id];
if ($filter !== 'alle') {
    $params['filter'] = $filter;
}
?>
<article class="project-card" data-categories="<?= e(implode(' ', $project['categories'])) ?>"<?= $hidden ? ' hidden' : '' ?>>
  <div class="project-card-media">
    <img src="<?= e(image_url($project['cover'])) ?>"
         width="<?= e((string) $project['cover_width']) ?>" height="<?= e((string) $project['cover_height']) ?>"
         loading="lazy" alt="<?= e('Coverbillede for ' . $project['client']) ?>">
  </div>
  <div class="project-card-body">
    <ul class="project-tags">
      <?php foreach ($project['categories'] as $slug): ?>
        <li><?= e($categories[$slug]) ?></li>
      <?php endforeach; ?>
    </ul>
    <p class="eyebrow"><?= e($project['client']) ?></p>
    <h3><a href="/portfolio/projekt.php?<?= e(http_build_query($params, "", "&", PHP_QUERY_RFC3986)) ?>"><?= e($project['title']) ?></a></h3>
    <p><?= e($project['teaser']) ?></p>
  </div>
</article>
