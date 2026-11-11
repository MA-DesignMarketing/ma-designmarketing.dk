<?php
declare(strict_types=1);

?><fieldset class="settings-group" id="modules"><legend>Adgang til moduler</legend>
<p>Overblik er altid med. Vælg de øvrige dele, som kunden skal kunne se. Analyse tilføjes til kunder med Social Media Management.</p>
<div class="module-options">
<?php foreach (App\Models\CompanyModule::LABELS as $key => [$label, $path]): ?>
<label class="checkbox-label"><input type="checkbox" name="modules[]" value="<?= e($key) ?>" <?= in_array($key, $values['modules'], true) ? 'checked' : '' ?>> <?= e($label) ?></label>
<?php endforeach; ?>
</div></fieldset>
