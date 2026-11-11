<?php
declare(strict_types=1);
$failed=($values['section']??'')===$kind&&(int)($values['item_id']??-1)===(int)$item['id'];
$formValues=$failed?$values:$item;
$prefix=$kind.'-'.$item['id'];
?>
<details class="brand-editor" <?= $failed||!$item['id']?'open':'' ?>><summary><?= $item['id']?e($item['name']):'Tilføj ny' ?></summary>
<form method="post" action="<?= e(url($base.'/'.$kind)) ?>"><?= csrf_field() ?><input type="hidden" name="version" value="<?= e($failed?$values['version']:$profile['version']) ?>"><input type="hidden" name="item_id" value="<?= e($item['id']) ?>">
<label for="<?= e($prefix) ?>-name">Navn</label><input id="<?= e($prefix) ?>-name" name="name" maxlength="180" value="<?= e($formValues['name']) ?>" required>
<?php if($kind==='hashtag_sets'): ?>
<label for="<?= e($prefix) ?>-hashtags">Hashtags</label><textarea id="<?= e($prefix) ?>-hashtags" name="hashtags" rows="4"><?= e($formValues['hashtags']) ?></textarea>
<label for="<?= e($prefix) ?>-pillar">Content pillar (valgfrit)</label><select id="<?= e($prefix) ?>-pillar" name="pillar_id"><option value="">Ingen pillar</option><?php foreach($groups['pillars'] as $option): ?><option value="<?= e($option['id']) ?>" <?= (string)$formValues['pillar_id']===(string)$option['id']?'selected':'' ?>><?= e($option['name']) ?></option><?php endforeach; ?></select>
<?php else: ?><label for="<?= e($prefix) ?>-description">Beskrivelse</label><textarea id="<?= e($prefix) ?>-description" name="description" rows="4"><?= e($formValues['description']) ?></textarea>
<label for="<?= e($prefix) ?>-order">Rækkefølge</label><input id="<?= e($prefix) ?>-order" type="number" name="sort_order" min="-999999999" max="999999999" step="1" value="<?= e($formValues['sort_order']) ?>" required>
<?php if($kind==='pillars'): ?><label for="<?= e($prefix) ?>-color">Farve</label><input id="<?= e($prefix) ?>-color" type="color" name="color" value="<?= e($formValues['color']) ?>" required><?php endif; ?>
<?php endif; ?>
<button class="btn" name="action" value="save" type="submit"><?= $item['id']?'Gem ændringer':'Tilføj' ?></button>
<?php if($item['id']): ?><button class="btn btn-outline" name="action" value="delete" type="submit" formnovalidate>Slet</button><?php endif; ?>
</form></details>
