<?php
declare(strict_types=1);

$detailPath=$adminView?$basePath.'/'.$post['id']:$basePath.'/opslag/'.$post['id'];$gridFile=$files[(int)($post['grid_file_id']??0)]??null; ?>
<article class="post-card <?= $post['status']==='published'?'is-published':'' ?>" <?= $adminView?'draggable="true"':'' ?> data-post-id="<?= e($post['id']) ?>">
<a href="<?= e(url($detailPath)) ?>" class="grid-link" draggable="false"><div class="grid-media"><?php if($gridFile&&str_starts_with($gridFile['mime'],'image/')): ?><img src="<?= e(url('/fil/'.$gridFile['id'])) ?>" alt="<?= e($post['title']) ?>" loading="lazy" draggable="false"><?php else: ?><span>Intet grid-billede</span><?php endif; ?></div><span class="post-status"><?= e(App\Models\Post::STATUSES[$post['status']]) ?></span><h3><?= e($post['title']) ?></h3></a>
<p class="field-help"><?= e(App\Models\Post::TYPES[$post['type']]) ?> · <?= e(local_datetime($post['publish_at'])) ?></p>
<?php if($adminView): ?><input type="hidden" name="post_ids[]" value="<?= e($post['id']) ?>"><label class="order-label" for="order-<?= e($post['id']) ?>">Placering<span class="visually-hidden"> af <?= e($post['title']) ?></span></label><input id="order-<?= e($post['id']) ?>" class="grid-position" name="order_<?= e($post['id']) ?>" type="number" min="1" max="9999" value="<?= e($position+1) ?>"><div class="move-buttons"><button type="button" data-move="up" aria-label="<?= e('Flyt '.$post['title'].' frem') ?>">↑</button><button type="button" data-move="down" aria-label="<?= e('Flyt '.$post['title'].' tilbage') ?>">↓</button></div><?php endif; ?>
</article>
