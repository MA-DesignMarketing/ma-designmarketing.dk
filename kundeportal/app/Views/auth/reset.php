<?php
declare(strict_types=1);

?><h2>Vælg din adgangskode</h2><p>Brug mindst 10 tegn. Linket kan kun bruges én gang.</p>
<form action="<?= e(url('/nulstil/' . $token)) ?>" method="post">
<?= csrf_field() ?>
<label for="password">Ny adgangskode</label><input id="password" type="password" name="password" minlength="10" autocomplete="new-password" required>
<label for="password-confirmation">Gentag ny adgangskode</label><input id="password-confirmation" type="password" name="password_confirmation" minlength="10" autocomplete="new-password" required>
<button class="btn" type="submit">Gem adgangskode</button>
</form>
