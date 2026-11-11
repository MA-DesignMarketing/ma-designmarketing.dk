<?php
declare(strict_types=1);

?><div class="form-grid">
<div><label for="name">Virksomhedsnavn</label><input id="name" name="name" value="<?= e($values['name']) ?>" maxlength="180" autocomplete="organization" required <?= isset($errors['name']) ? 'aria-invalid="true"' : '' ?>></div>
<div><label for="cvr">CVR-nummer (valgfrit)</label><input id="cvr" name="cvr" value="<?= e($values['cvr']) ?>" inputmode="numeric" maxlength="8" aria-describedby="cvr-help" <?= isset($errors['cvr']) ? 'aria-invalid="true"' : '' ?>><p class="field-help" id="cvr-help">8 cifre. Lad feltet stå tomt, hvis du ikke har nummeret endnu.</p></div>
<div class="full-width"><label for="contact-email">Kontakt-e-mail</label><input id="contact-email" name="contact_email" type="email" maxlength="254" autocomplete="email" value="<?= e($values['contact_email']) ?>" required <?= isset($errors['contact_email']) ? 'aria-invalid="true"' : '' ?>></div>
</div>
<label class="checkbox-label"><input type="checkbox" name="active" value="1" <?= $values['active'] ? 'checked' : '' ?>> Kunden har adgang til portalen</label>
<p class="field-help">Når kunden er inaktiv, kan ingen af virksomhedens brugere logge ind.</p>
<fieldset class="settings-group"><legend>Godkendelse af opslag</legend>
<label class="checkbox-label"><input type="checkbox" name="approval_enabled" value="1" <?= $values['approval_enabled'] ? 'checked' : '' ?>> Kunden skal godkende opslag</label>
<label for="auto-approve-hours">Automatisk godkendelse · timer før udgivelse</label><input id="auto-approve-hours" name="auto_approve_hours" type="number" min="1" max="65535" step="1" value="<?= e($values['auto_approve_hours']) ?>" aria-describedby="approval-help" <?= isset($errors['auto_approve_hours']) ? 'aria-invalid="true"' : '' ?>>
<p class="field-help" id="approval-help">Lad feltet stå tomt for at slå automatisk godkendelse fra. Reglen gælder kun, når kundegodkendelse er slået til. Ændringen gælder ved næste almindelige sidevisning og kan automatisk godkende ventende opslag, også hvis udgivelsestidspunktet er passeret.</p>
</fieldset>
