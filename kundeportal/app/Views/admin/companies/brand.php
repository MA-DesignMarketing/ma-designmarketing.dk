<?php
declare(strict_types=1);
use App\Services\BrandBook;
require APP_ROOT.'/app/Views/admin/companies/header.php';
require APP_ROOT.'/app/Views/partials/form-errors.php';
$base='/admin/kunder/'.$company['id'].'/brand';
$field=static function(string $prefix,string $name,string $label,array $data,bool $area=true,string $type='text'):void{ $id=$prefix.'-'.$name; ?><label for="<?= e($id) ?>"><?= e($label) ?></label><?php if($area): ?><textarea id="<?= e($id) ?>" name="<?= e($name) ?>" rows="3"><?= e($data[$name]??'') ?></textarea><?php else: ?><input id="<?= e($id) ?>" name="<?= e($name) ?>" type="<?= e($type) ?>" value="<?= e($data[$name]??'') ?>" <?= $name==='name'?'required maxlength="180"':'' ?>><?php endif; };
$audienceFields=static function(string $prefix,array $details)use($field):void{foreach(BrandBook::AUDIENCE as $label=>$fields): ?><fieldset class="brand-fieldset"><legend><?= e($label) ?></legend><div class="brand-admin-fields"><?php foreach($fields as $key=>$name){$field($prefix,'audience_'.$key,$name,['audience_'.$key=>$details[$key]??''],false);} ?></div></fieldset><?php endforeach;};
$profileForm=static function(string $section)use($base,$profile,$values,$field,$audienceFields):void{
    $failed=($values['section']??'')===$section;$data=$failed?$values:$profile; ?>
<form method="post" action="<?= e(url($base.'/'.$section)) ?>" data-brand-dirty><?= csrf_field() ?><input type="hidden" name="version" value="<?= e($data['version']??0) ?>">
<?php foreach(BrandBook::PROFILE_SECTIONS[$section] as $key=>$label){$field($section,$key,$label,$data);} ?>
<?php if($section==='audience'){$details=$failed?array_combine(BrandBook::audienceKeys(),array_map(static fn($key)=>$values['audience_'.$key]??'',BrandBook::audienceKeys())):BrandBook::details($profile['audience_details']??'');$audienceFields($section,$details);} ?>
<button class="btn" type="submit">Gem sektion</button></form><?php };
$editList=static function(string $kind)use($groups,$base,$profile,$values,$field,$audienceFields):void{ ?>
<div id="brand-<?= e($kind) ?>" class="brand-admin-list"><h3><?= e(BrandBook::GROUPS[$kind]) ?></h3><p class="help">Rækkefølge: det laveste tal vises først. Hver række gemmes separat.</p>
<?php foreach([...$groups[$kind],['id'=>0,'name'=>'','sort_order'=>count($groups[$kind])+1,'color'=>'#FEA77A']] as $itemPosition=>$item): require APP_ROOT.'/app/Views/admin/companies/brand-item.php'; endforeach; ?></div><?php };
?>
<div class="brand-admin-top"><p>Kunden kan kun læse og downloade. Gem hver sektion eller række, når den er klar.</p><form method="post" action="<?= e(url('/admin/se-som/'.$company['id'])) ?>"><?= csrf_field() ?><input type="hidden" name="destination" value="/brand"><button class="btn btn-outline" type="submit">Se som kunde</button></form></div>
<?php if(!$enabled): ?><p class="notice">Brand-modulet er slået fra. <a href="<?= e(url('/admin/kunder/'.$company['id'].'/moduler')) ?>">Slå det til under moduler</a>, når brandbogen er klar.</p><?php endif; ?>
<div class="brand-book brand-admin">
<section class="brand-section" id="brand-visual"><h2>1. Visuel retning</h2><?php $profileForm('visual');$editList('colors');$editList('fonts');$editList('moodboard'); ?></section>
<section class="brand-section" id="brand-competition"><h2>2. Konkurrentanalyse</h2><?php $profileForm('competition');$editList('competitors'); ?></section>
<section class="brand-section" id="brand-audience"><h2>3. Målgruppe</h2><?php $profileForm('audience');$editList('personas'); ?></section>
<section class="brand-section"><h2>4. Content Pillars og Hashtags</h2><?php $editList('pillars');$editList('hashtag_sets'); ?></section>
<section class="brand-section"><h2>5. Brandmaterialer</h2><p>Tilføj et link til Google Drev eller upload en fil. Maks. 5 MB.</p><?php $editList('materials'); ?></section>
</div>
