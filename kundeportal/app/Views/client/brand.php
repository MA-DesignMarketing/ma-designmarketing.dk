<?php
declare(strict_types=1);
use App\Models\BrandProfile;
use App\Services\BrandService;
?>
<h1>Dit brand</h1><p>Her finder du retningen for dit brand og det materiale, vi bruger i samarbejdet.</p>
<?php foreach(BrandProfile::FIELDS as $field=>$label): ?><section class="card"><h2><?= e($label) ?></h2><p class="brand-text"><?= e(($profile[$field]??'')!==''?$profile[$field]:'Der er ikke tilføjet noget her endnu.') ?></p></section><?php endforeach; ?>
<?php foreach(BrandService::GROUPS as $kind=>$label): ?><section class="card"><h2><?= e($label) ?></h2>
<?php if(!$groups[$kind]): ?><p>Der er ikke tilføjet noget her endnu.</p><?php endif; ?>
<div class="overview-grid"><?php foreach($groups[$kind] as $item): ?><article><h3><?php if($kind==='pillars'): $pillar=$item;require APP_ROOT.'/app/Views/partials/pillar-dot.php'; endif; ?> <?= e($item['name']) ?></h3>
<?php if($kind==='hashtag_sets'): ?><?php if($item['pillar_id']): foreach($groups['pillars'] as $pillar): if((int)$pillar['id']===(int)$item['pillar_id']): ?><p>Tilknyttet pillar: <?= e($pillar['name']) ?></p><?php endif; endforeach; endif; ?><p class="brand-text"><?= e($item['hashtags']) ?></p>
<?php else: ?><p class="brand-text"><?= e($item['description']) ?></p><?php endif; ?></article><?php endforeach; ?></div></section><?php endforeach; ?>
<section class="card"><h2>Brandmaterialer</h2><?php if(!$files): ?><p>Der er ikke delt brandmateriale endnu.</p><?php endif; ?><ul><?php foreach($files as $file): ?><li><a href="<?= e(url('/fil/'.$file['id'].'?download=1')) ?>"><?= e($file['original_name']) ?></a> · <?= e(byte_size((int)$file['size'])) ?></li><?php endforeach; ?></ul></section>
