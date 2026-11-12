<?php
declare(strict_types=1);

?><section class="usage-section" aria-labelledby="comments-heading"><h2 id="comments-heading">Kommentarer</h2>
<?php if(!$comments): ?><p>Der er ingen kommentarer endnu.</p><?php endif; ?>
<ol class="comment-thread"><?php foreach($comments as $comment): ?><li><p><strong><?= e($comment['user_name']) ?></strong> · <?= e(local_datetime($comment['created_at'])) ?></p><div class="preserve-lines"><?= linked_text($comment['body']) ?></div></li><?php endforeach; ?></ol>
<?php if(($canComment ?? true) && !App\Core\Auth::isPreviewing()): ?><form action="<?= e(url($commentPath)) ?>" method="post"><?= csrf_field() ?><?php if($overlayFrame??false): ?><input type="hidden" name="overlay" value="1"><?php endif; ?><label for="comment-body">Din kommentar</label><textarea id="comment-body" name="body" rows="4" required><?= e($values['body']??'') ?></textarea><button class="btn" type="submit">Gem kommentar</button></form><?php endif; ?>
</section>
