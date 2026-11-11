<?php
declare(strict_types=1);

?><h2>Glemt adgangskode?</h2><p>Skriv din e-mail, så sender jeg et link, hvor du kan vælge en ny adgangskode.</p>
<form action="<?= e(url('/glemt-adgangskode')) ?>" method="post">
<?= csrf_field() ?>
<label for="email">Din e-mail</label><input id="email" type="email" name="email" maxlength="254" autocomplete="email" required>
<button class="btn" type="submit">Send link</button>
</form><a class="text-link" href="<?= e(url('/login')) ?>">Tilbage til login</a>
