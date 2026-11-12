<?php declare(strict_types=1); ?>
<a class="calendar-post" href="<?= e(url($postEditPath)) ?>"><strong><?= e($post['title']) ?></strong>
<?php if($showCustomer): ?><span class="calendar-tag">Kunde: <?= e($post['company_name']) ?></span><?php endif; ?>
<span class="calendar-tag">Status: <?= e(App\Models\Post::STATUSES[$post['status']]) ?></span><span class="calendar-tag">Format: <?= e(App\Models\Post::TYPES[$post['type']]) ?></span></a>
