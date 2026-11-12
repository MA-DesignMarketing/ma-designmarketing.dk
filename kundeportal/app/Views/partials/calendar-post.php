<?php declare(strict_types=1); ?>
<a class="calendar-post" data-post-overlay <?php if($showCustomer): ?>data-shared-post="<?= e($post['id']) ?>" data-shared-company="<?= e($post['company_id']) ?>"<?php endif; ?> data-post-id="<?= e($post['id']) ?>" id="calendar-post-<?= e($post['id']) ?>" href="<?= e(url($postEditPath)) ?>"><strong><?= e($post['title']) ?></strong>
<?php if($showCustomer): ?><span class="calendar-tag">Kunde: <?= e($post['company_name']) ?></span><?php endif; ?>
<span class="calendar-tag">Status: <?= e(App\Models\Post::STATUSES[$post['status']]) ?></span><span class="calendar-tag">Format: <?= e(App\Models\Post::TYPES[$post['type']]) ?></span></a>
