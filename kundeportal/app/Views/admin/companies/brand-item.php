<?php
declare(strict_types=1);
use App\Services\BrandBook;
$failed=($values['section']??'')===$kind&&(int)($values['item_id']??-1)===(int)$item['id'];
$data=$failed?array_replace($item,$values):$item;$prefix=$kind.'-'.$item['id'];
?>
<details class="brand-editor" <?= $failed?'open':'' ?>><summary><?= $item['id']?e($item['name']):'Tilføj ny' ?></summary>
<form method="post" action="<?= e(url($base.'/'.$kind)) ?>" enctype="multipart/form-data" data-brand-dirty><?= csrf_field() ?><input type="hidden" name="version" value="<?= e($failed?$values['version']:($profile['version']??0)) ?>"><input type="hidden" name="item_id" value="<?= e($item['id']) ?>"><input type="hidden" name="MAX_FILE_SIZE" value="5242880">
<?php $field($prefix,'name','Navn',$data,false);
if(!in_array($kind,['colors','moodboard'],true)){$field($prefix,'description',$kind==='fonts'?'Brug (fx Overskrifter)':'Kort beskrivelse',$data);}
$field($prefix,'sort_order','Rækkefølge',$data,false,'number'); ?>
<?php if(in_array($kind,['colors','pillars'],true)): ?><div data-brand-color><label for="<?= e($prefix) ?>-picker">Farvevælger</label><input id="<?= e($prefix) ?>-picker" type="color" value="<?= e(preg_match('/^#[0-9A-Fa-f]{6}$/D',$data['color']??'')?$data['color']:'#FEA77A') ?>" data-brand-color-picker><label for="<?= e($prefix) ?>-hex">HEX-kode</label><input id="<?= e($prefix) ?>-hex" name="color" value="<?= e($data['color']??'#FEA77A') ?>" pattern="#[0-9A-Fa-f]{3}([0-9A-Fa-f]{3})?" required maxlength="7" data-brand-color-hex></div><?php endif; ?>
<?php if($kind==='fonts'){$field($prefix,'google_family','Google Fonts-navn (valgfrit, fx Playfair Display)',$data,false);} ?>
<?php if($kind==='pillars'){$field($prefix,'examples','Eksempler på indhold',$data);} ?>
<?php if($kind==='competitors'):
$field($prefix,'strengths','Styrker',$data);$field($prefix,'weaknesses','Svagheder',$data);$field($prefix,'url','Link til profil eller hjemmeside (valgfrit)',$data,false,'url'); ?>
<label for="<?= e($prefix) ?>-featured"><input id="<?= e($prefix) ?>-featured" name="featured" type="checkbox" value="1" <?= ($data['featured']??false)?'checked':'' ?>> Fremhævet (højst 2)</label><?php endif; ?>
<?php if($kind==='hashtag_sets'):
$field($prefix,'hashtags','Hashtags',$data); ?>
<label for="<?= e($prefix) ?>-pillar">Tilknyttet pillar</label><select id="<?= e($prefix) ?>-pillar" name="pillar_id"><option value="">Ingen pillar</option><?php foreach($groups['pillars'] as $option): ?><option value="<?= e($option['id']) ?>" <?= (string)($data['pillar_id']??'')===(string)$option['id']?'selected':'' ?>><?= e($option['name']) ?></option><?php endforeach; ?></select><?php endif; ?>
<?php if($kind==='materials'){$field($prefix,'url','Link til Google Drev eller anden http/https-adresse',$data,false,'url');} ?>
<?php if(in_array($kind,['moodboard','personas','materials'],true)): ?>
<?php if($item['file_id']??null): ?><p><a href="<?= e(url('/brand/fil/'.$item['file_id'].'?download=1')) ?>" target="_blank" rel="noopener noreferrer">Hent nuværende fil</a></p><?php endif; ?>
<label for="<?= e($prefix) ?>-file"><?= $kind==='materials'?'Fil (PDF, JPG, PNG, WEBP, SVG eller ZIP)':'Billede (JPG, PNG eller WEBP)' ?> · maks. 5 MB</label><input id="<?= e($prefix) ?>-file" type="file" name="brand_file" accept="<?= $kind==='materials'?'.pdf,.jpg,.jpeg,.png,.webp,.svg,.zip':'.jpg,.jpeg,.png,.webp' ?>" <?= $kind!=='materials'?'data-brand-image-input':'' ?>>
<?php if($kind!=='materials'): ?><div class="brand-crop-preview <?= $kind==='moodboard'&&$itemPosition>=3?'brand-crop-wide':'' ?>" data-brand-preview><img <?= ($item['file_id']??null)?'src="'.e(url('/brand/fil/'.$item['file_id'])).'"':'hidden' ?> alt="Forhåndsvisning af beskæring"></div><p class="help">Forhåndsvisningen viser den centrerede beskæring. De tre første moodboard-billeder er i højformat, de næste to i bredformat.</p><?php endif; ?>
<?php if($item['file_id']??null): ?><label for="<?= e($prefix) ?>-remove"><input id="<?= e($prefix) ?>-remove" type="checkbox" name="remove_image" value="1"> Fjern fil</label><?php endif; endif; ?>
<?php if($kind==='personas'){
$details=$failed?array_combine(BrandBook::audienceKeys(),array_map(static fn($key)=>$values['audience_'.$key]??'',BrandBook::audienceKeys())):BrandBook::details($data['details']??'');$audienceFields($prefix,$details);
} ?>
<button class="btn" type="submit" name="action" value="save"><?= $item['id']?'Gem ændringer':'Tilføj' ?></button><?php if($item['id']): ?><button class="btn btn-outline" type="submit" name="action" value="delete" formnovalidate data-brand-delete>Slet</button><?php endif; ?>
</form></details>
