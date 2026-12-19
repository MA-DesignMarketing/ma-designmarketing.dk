<?php
declare(strict_types=1);

$hidden = $filter !== 'alle' && !in_array($filter, $project['categories'], true);
$url = project_url($id, $filter);
$review = $project['review'];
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
    <h3><a href="<?= e($url) ?>"><?= e($project['title']) ?></a></h3>
    <p><?= e($project['teaser']) ?></p>
    <?php if ($review !== null): ?>
      <p class="card-quote">“<?= e($review['quote']) ?>”</p>
      <p class="small"><?= e($review['name']) ?> · <?= e($review['role']) ?></p>
      <a class="text-link review-open" href="<?= e($url) ?>#kundeanmeldelse"
         data-dialog="review-<?= e($id) ?>" aria-haspopup="dialog">Læs hele anmeldelsen</a>
    <?php endif; ?>
  </div>
</article>
