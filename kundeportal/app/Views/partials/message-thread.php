<?php declare(strict_types=1); ?>
<section class="card" aria-label="Beskedtråd">
<div class="message-scroll" data-message-scroll tabindex="0" role="region" aria-label="Beskeder – rul op for at se tidligere beskeder">
<?php if($older&&$messages): ?><p><a href="<?= e(url($threadUrl.'?before='.$messages[0]['id'])) ?>">Se ældre beskeder</a></p><?php endif; ?>
<?php if($historical): ?><p><a href="<?= e(url($threadUrl)) ?>">Til de nyeste beskeder</a></p><?php endif; ?>
<?php if(!$messages): ?><p>Der er ingen beskeder her endnu.</p><?php endif; ?>
<ol class="message-list"><?php foreach($messages as $message): ?><li id="besked-<?= e($message['id']) ?>" class="message-item <?= $message['sender_role']==='admin'?'message-emma':'message-client' ?>"><article><h2><?= e($message['sender_name']) ?><?= $message['sender_role']==='admin'?' · MA Design & Marketing':'' ?></h2><p class="message-date"><?= e(local_datetime($message['created_at'])) ?></p><p class="message-body"><?= linked_text($message['body']) ?></p>
<?php if($message['file_id']&&$message['original_name']): ?><p><a href="<?= e(url('/fil/'.$message['file_id'].'?download=1')) ?>">Hent <?= e($message['original_name']) ?></a> · <?= e(byte_size((int)$message['size'])) ?></p><?php endif; ?>
</article></li><?php endforeach; ?></ol></div></section>
<section class="card form-card"><h2>Skriv en besked</h2><p>Jeg svarer på hverdage inden for én arbejdsdag. Skriver du i weekenden, vender jeg tilbage mandag.</p><p>Del aldrig adgangskoder her. Adgang til sociale medier gives via Metas partneradgang.</p>
<?php require APP_ROOT.'/app/Views/partials/form-errors.php'; ?>
<?php if($canSend): ?><form action="<?= e(url($postUrl)) ?>" method="post" enctype="multipart/form-data"><?= csrf_field() ?><input type="hidden" name="request_key" value="<?= e($values['request_key']) ?>">
<label for="message-body">Din besked</label><textarea id="message-body" name="body" rows="6" required><?= e($values['body']) ?></textarea>
<label for="message-file">Vedhæft en fil (valgfrit)</label><input id="message-file" type="file" name="attachment[]" accept=".jpg,.jpeg,.png,.webp,.gif,.mp4,.mov,.pdf" aria-describedby="message-file-help"><p id="message-file-help">JPG, PNG, WEBP, GIF, MP4, MOV eller PDF. Højst <?= e(byte_size(App\Services\UploadService::attachmentLimit())) ?>. Ved en fejl skal du vælge filen igen.</p><button class="btn" type="submit">Send besked</button></form>
<?php elseif(App\Core\Auth::isPreviewing()): ?><p>Du kan kun læse beskeder i “Se som kunde”.</p><?php endif; ?></section>
