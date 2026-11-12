<?php declare(strict_types=1); ?>
<?php if(!$adminView): ?><p>Dit content ligger i Google Drev. Klik på en mappe for at åbne den.</p><?php endif; ?>
<div class="content-folder-grid"><?php foreach($folders as $folder): ?><article class="card folder-card">
<?php $validDrive=App\Services\ContentValidation::driveUrl($folder['drive_url']??''); ?>
<?php if($adminView): ?><a href="<?= e(url('/admin/kunder/'.$company['id'].'/content/mappe/'.$folder['id'])) ?>"><?php elseif($validDrive): ?><a href="<?= e($folder['drive_url']) ?>" target="_blank" rel="noopener noreferrer"><?php endif; ?>
<?php if($folder['image_stored_name']): ?><img class="drive-folder-image" src="<?= e(url('/mappebillede/'.$folder['id'])) ?>" alt="<?= e($folder['name']) ?>"><?php else: ?><span class="drive-folder-placeholder" aria-hidden="true">Google Drev</span><?php endif; ?><h3><?= e($folder['name']) ?></h3></a>
<?php if($adminView): ?><p class="field-help"><?= $folder['shared']?'Delt med kunden':'Kladde · kun admin' ?><?= !$validDrive?' · Tilføj Google Drev-link':'' ?></p><?php if($validDrive): ?><a href="<?= e($folder['drive_url']) ?>" target="_blank" rel="noopener noreferrer">Åbn i Google Drev</a><?php endif; endif; ?></article><?php endforeach; ?></div>
<?php if(!$folders): ?><div class="card"><p><?= $adminView?'Kunden har ingen mapper endnu.':'Der er ikke delt nogen mapper med dig endnu.' ?></p></div><?php endif; ?>
