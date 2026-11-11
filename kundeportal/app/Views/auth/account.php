<?php
declare(strict_types=1);

?><h2>Din konto</h2><p><?= e($user['name']) ?> · <?= e($user['email']) ?></p>
<?php if ($user['must_change_password']): ?><p class="notice">Du skal skifte din midlertidige adgangskode for at fortsætte.</p><?php endif; ?>
<form action="<?= e(url('/konto')) ?>" method="post">
<?= csrf_field() ?>
<label for="current-password">Nuværende adgangskode</label><input id="current-password" type="password" name="current_password" autocomplete="current-password" required>
<label for="password">Ny adgangskode (mindst 10 tegn)</label><input id="password" type="password" name="password" minlength="10" autocomplete="new-password" required>
<label for="password-confirmation">Gentag ny adgangskode</label><input id="password-confirmation" type="password" name="password_confirmation" minlength="10" autocomplete="new-password" required>
<button class="btn" type="submit">Gem adgangskode</button></form>
<a class="text-link" href="<?= e(url($user['role'] === 'admin' ? '/admin' : '/')) ?>">Tilbage til overblik</a>
<form action="<?= e(url('/logout')) ?>" method="post"><?= csrf_field() ?><button class="text-button" type="submit">Log ud</button></form>
