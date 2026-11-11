<?php
declare(strict_types=1);

?><div class="content-file-grid"><?php foreach($files as $file): ?><article class="content-file-card" data-file-id="<?= e($file['id']) ?>">
<?php if(str_starts_with($file['mime'],'image/')): ?><a href="<?= e(url('/fil/'.$file['id'].'?download=1')) ?>"><img src="<?= e(url('/fil/'.$file['id'])) ?>" alt="<?= e($file['original_name']) ?>" loading="lazy"></a>
<?php elseif(str_starts_with($file['mime'],'video/')): ?><video controls preload="metadata"><source src="<?= e(url('/fil/'.$file['id'])) ?>" type="<?= e($file['mime']) ?>">Din browser kan ikke vise videoen. Du kan downloade den nedenfor.</video>
<?php else: ?><div class="file-document" aria-hidden="true">PDF</div><?php endif; ?>
<h3><?= e($file['original_name']) ?></h3><p class="post-status"><?= $file['used_in_post']?'Brugt':'Ubrugt' ?></p>
<?php if(!$file['used_in_post']&&$file['used_as_grid']): ?><p class="field-help">Bruges som grid-billede, men ikke i opslagets indhold.</p><?php endif; ?>
<p class="field-help"><?= e(byte_size((int)$file['size'])) ?> · <?= e(danish_date($file['created_at'])) ?></p><a href="<?= e(url('/fil/'.$file['id'].'?download=1')) ?>">Download<span class="visually-hidden"> <?= e($file['original_name']) ?></span></a>
</article><?php endforeach; ?></div>
<?php if(!$files): ?><div class="card"><p>Der er ingen filer i mappen endnu.</p></div><?php endif; ?>
