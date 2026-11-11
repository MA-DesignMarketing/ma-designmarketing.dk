<?php
declare(strict_types=1);

?><p class="eyebrow">GODT AT SE DIG</p><h2>Velkommen tilbage</h2>
<p>Log ind, og få overblik over vores samarbejde.</p>
<form action="<?= e(url('/login')) ?>" method="post">
<?= csrf_field() ?>
<label for="email">Din e-mail</label><input id="email" type="email" name="email" maxlength="254" autocomplete="username" required>
<label for="password">Din adgangskode</label><input id="password" type="password" name="password" autocomplete="current-password" required>
<button class="btn" type="submit">Log ind</button>
</form>
<a class="text-link" href="<?= e(url('/glemt-adgangskode')) ?>">Glemt adgangskode?</a>
<p class="help">Har du brug for hjælp? <a href="mailto:info@ma-designmarketing.dk">Skriv til Emma</a></p>
