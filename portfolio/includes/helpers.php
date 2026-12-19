<?php
declare(strict_types=1);

function e(string $text): string
{
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

function image_url(string $filename): string
{
    return '/images/' . rawurlencode($filename);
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
