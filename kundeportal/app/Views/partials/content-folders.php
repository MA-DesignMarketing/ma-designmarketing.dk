<?php
declare(strict_types=1);

?><div class="content-folder-grid">
<?php foreach($folders as $folder): ?><article class="card folder-card"><h3><a href="<?= e(url($adminView?'/admin/kunder/'.$company['id'].'/content/mappe/'.$folder['id']:'/content/mappe/'.$folder['id'])) ?>"><?= e($folder['name']) ?></a></h3><p><?= e($folder['file_count']) ?> filer</p>
<?php if($adminView): ?><p class="field-help"><?= (new App\Models\Folder())->isVisible($folder)?'Delt med kunden':($folder['shared']?'Afventer deling af shootplan':'Kladde · kun admin') ?></p><?php endif; ?>
<?php if($folder['shoot_plan_id']!==null): ?><p class="field-help">Shoot: <?= e($folder['shoot_title']) ?></p><?php endif; ?></article><?php endforeach; ?>
</div><?php if(!$folders): ?><div class="card"><p><?= $adminView?'Kunden har ingen mapper endnu.':'Der er ikke delt nogen mapper med dig endnu.' ?></p></div><?php endif; ?>
