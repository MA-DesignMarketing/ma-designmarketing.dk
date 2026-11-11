<?php
declare(strict_types=1);
use App\Models\BrandProfile;
use App\Services\BrandService;
require APP_ROOT.'/app/Views/admin/companies/header.php';
require APP_ROOT.'/app/Views/partials/form-errors.php';
$base='/admin/kunder/'.$company['id'].'/brand';
?>
<section class="card"><h2>Kundens brand</h2><p>Ændringer vises hos kunden, når Brand-modulet er slået til. Kunden kan læse og hente delt materiale.</p>
<?php if(!$enabled): ?><p>Brand er ikke slået til hos denne kunde.</p><a href="<?= e(url('/admin/kunder/'.$company['id'].'/moduler')) ?>">Slå Brand til under moduler</a><?php endif; ?></section>
<section class="card form-card"><h2>Brandprofil</h2>
<?php $formValues=($values['section']??'')==='profile'?$values:$profile; ?>
<form method="post" action="<?= e(url($base.'/profile')) ?>"><?= csrf_field() ?><input type="hidden" name="version" value="<?= e($formValues['version']) ?>">
<?php foreach(BrandProfile::FIELDS as $field=>$label): ?><label for="profile-<?= e($field) ?>"><?= e($label) ?></label><textarea id="profile-<?= e($field) ?>" name="<?= e($field) ?>" rows="5"><?= e($formValues[$field]) ?></textarea><?php endforeach; ?>
<button class="btn" type="submit">Gem brandprofil</button></form></section>
<?php foreach(BrandService::GROUPS as $kind=>$label): ?><section class="card"><h2><?= e($label) ?></h2>
<?php if(!$groups[$kind]): ?><p>Der er endnu ikke oprettet <?= e($label) ?>.</p><?php endif; ?>
<?php foreach($groups[$kind] as $item): require APP_ROOT.'/app/Views/admin/companies/brand-item.php'; endforeach; ?>
<?php $item=['id'=>0,'name'=>'','description'=>'','sort_order'=>0,'color'=>'#FEA77A','hashtags'=>'','pillar_id'=>''];require APP_ROOT.'/app/Views/admin/companies/brand-item.php'; ?>
</section><?php endforeach; ?>
<section class="card"><h2>Brandmaterialer</h2><p>Vælg, hvilke af kundens filer der er brandmaterialer. Filerne kan hentes af kunden, når mappen er delt. En tilknyttet shootplan skal også være delt eller afsluttet.</p><p><a href="<?= e(url('/admin/kunder/'.$company['id'].'/content')) ?>">Upload og administrér filer i contentbanken</a></p>
<?php if(!$files): ?><p>Der er ingen filer hos denne kunde endnu.</p><?php endif; ?>
<?php foreach($files as $file): ?><form class="brand-asset-form" method="post" action="<?= e(url($base.'/assets')) ?>"><?= csrf_field() ?><input type="hidden" name="version" value="<?= e($profile['version']) ?>"><input type="hidden" name="item_id" value="<?= e($file['id']) ?>">
<p><a href="<?= e(url('/fil/'.$file['id'])) ?>"><?= e($file['original_name']) ?></a> · <?= $file['visible']?'Delt mappe':'Privat mappe eller shootplan' ?></p>
<label for="asset-<?= e($file['id']) ?>">Brug som brandmateriale</label><select id="asset-<?= e($file['id']) ?>" name="is_brand_asset"><option value="0" <?= !$file['is_brand_asset']?'selected':'' ?>>Nej</option><option value="1" <?= $file['is_brand_asset']?'selected':'' ?>>Ja</option></select><button class="btn btn-outline" type="submit">Gem filvalg</button></form><?php endforeach; ?>
</section>
