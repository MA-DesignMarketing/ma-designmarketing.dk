<?php declare(strict_types=1);
$detailPath=$adminView?$basePath.'/'.$post['id']:$basePath.'/opslag/'.$post['id'];$gridFile=$files[(int)($post['grid_file_id']??0)]??null; ?>
<a class="profile-tile <?= $post['status']==='published'?'is-published':'' ?>" id="grid-post-<?= e($post['id']) ?>" data-post-id="<?= e($post['id']) ?>" data-post-overlay href="<?= e(url($detailPath)) ?>" aria-label="<?= e($post['title'].' · '.App\Models\Post::TYPES[$post['type']].' · '.($post['publish_at']?local_datetime($post['publish_at']):'Uden udgivelsesdato')) ?>">
<?php if($gridFile&&str_starts_with($gridFile['mime'],'image/')): ?><img src="<?= e(url('/fil/'.$gridFile['id'])) ?>" alt="<?= e($post['title']) ?>" loading="lazy"><?php else: ?><span class="profile-placeholder"><?php require APP_ROOT.'/app/Views/partials/format-icon.php'; ?></span><?php endif; ?>
<?php if($post['publish_at']): ?><span class="profile-date"><?= e(grid_date($post['publish_at'])) ?></span><?php endif; ?></a>
