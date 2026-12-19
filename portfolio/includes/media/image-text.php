<?php
declare(strict_types=1);

$item = $block['items'][0];
?>
<div class="media-grid media-image-text">
  <?php if ($item['src'] !== ''): ?>
    <?php render_figure($item); ?>
  <?php endif; ?>
  <div>
    <h3><?= e($item['title']) ?></h3>
    <p><?= e($item['text']) ?></p>
  </div>
</div>
