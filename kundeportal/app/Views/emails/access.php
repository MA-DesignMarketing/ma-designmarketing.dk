<?php
declare(strict_types=1);

?>Hej <?= $user['name'] ?>,

<?php if ($welcome): ?>Velkommen i din kundeportal hos MA Design & Marketing.
Her samler vi vores samarbejde. Vælg din egen adgangskode for at komme i gang.
<?php else: ?>Her er dit link til at vælge en ny adgangskode til din kundeportal.
<?php endif; ?>

<?= $link ?>

Linket gælder i én time og kan kun bruges én gang.
Har du brug for et nyt link, kan du bruge "Glemt adgangskode" på login-siden.
Du skal aldrig dele din adgangskode i en mail eller besked.

Venlig hilsen
Emma
MA Design & Marketing
