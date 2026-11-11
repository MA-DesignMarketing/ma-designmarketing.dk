<?php
declare(strict_types=1);

?><div class="form-grid">
<div><label for="<?= e($fieldPrefix) ?>name">Navn</label><input id="<?= e($fieldPrefix) ?>name" name="name" value="<?= e($values['name']) ?>" maxlength="180" autocomplete="off" required <?= isset($errors['name']) ? 'aria-invalid="true"' : '' ?>></div>
<div><label for="<?= e($fieldPrefix) ?>email">E-mail</label><input id="<?= e($fieldPrefix) ?>email" type="email" name="email" value="<?= e($values['email']) ?>" maxlength="254" autocomplete="off" required <?= isset($errors['email']) ? 'aria-invalid="true"' : '' ?>></div>
</div><label class="checkbox-label"><input type="checkbox" name="active" value="1" <?= $values['active'] ? 'checked' : '' ?>> Brugeren har adgang til portalen</label>
