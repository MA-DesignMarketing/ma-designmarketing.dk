<?php
declare(strict_types=1);

?><div class="title-row"><div><p class="eyebrow">DIT ARBEJDSRUM</p><h1>Dine kunder</h1></div><a class="btn" href="<?= e(url('/admin/kunder/ny')) ?>">Opret kunde</a></div>
<p class="lead">Her finder du kundernes oplysninger, brugere og adgang til portalen.</p>
<?php if (!$companies): ?>
<div class="card"><h2>Din første kunde er lige om hjørnet</h2><p>Opret en kunde, og vælg de moduler, I skal bruge i samarbejdet.</p></div>
<?php else: ?>
<div class="table-scroll"><table><caption class="visually-hidden">Kunder med kontaktoplysninger og status</caption><thead><tr><th scope="col">Virksomhed</th><th scope="col">Navn</th><th scope="col">Kontakt</th><th scope="col">Tlf.nr.</th><th scope="col">Brugere</th><th scope="col">Status</th><th scope="col">Handling</th></tr></thead><tbody>
<?php foreach ($companies as $company): ?>
<tr><th scope="row"><a href="<?= e(url('/admin/kunder/' . $company['id'])) ?>"><?= e($company['name']) ?></a></th><td><?= e($company['contact_name']) ?></td><td><?= e($company['contact_email']) ?></td><td><?= e($company['contact_phone']) ?></td><td><?= e($company['user_count']) ?></td><td><span class="status-dot <?= $company['active'] ? 'is-active' : '' ?>" title="<?= $company['active']?'Aktiv':'Inaktiv' ?>" aria-hidden="true"></span><?= $company['active'] ? 'Aktiv' : 'Inaktiv' ?></td><td><a href="<?= e(url('/admin/kunder/' . $company['id'] . '/brugere')) ?>">Brugere<span class="visually-hidden"> hos <?= e($company['name']) ?></span></a></td></tr>
<?php endforeach; ?>
</tbody></table></div>
<?php endif; ?>
