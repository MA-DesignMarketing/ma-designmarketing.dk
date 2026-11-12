<?php declare(strict_types=1); ?>
<h1>Beskeder</h1><p>Én samtale pr. kunde. Tråde med ulæste beskeder står øverst.</p>
<?php if(!$threads): ?><section class="card"><p>Der er ingen beskedtråde endnu. Tilføj Kontakt mig under kundens moduler for at starte en samtale.</p></section><?php else: ?><div class="table-scroll"><table><thead><tr><th scope="col">Kunde</th><th scope="col">Ulæste</th><th scope="col">Seneste besked</th><th scope="col">Adgang</th></tr></thead><tbody>
<?php foreach($threads as $thread): ?><tr><th scope="row"><a href="<?= e(url('/admin/beskeder/'.$thread['id'])) ?>"><?= e($thread['name']) ?></a></th><td><?= e($thread['unread_count']) ?></td><td><?= $thread['latest_at']?e(local_datetime($thread['latest_at'])):'Ingen beskeder endnu' ?></td><td><?= !$thread['active']?'Inaktiv kunde':($thread['contact_enabled']?'Kontakt aktiv':'Kontakt slået fra') ?></td></tr><?php endforeach; ?>
</tbody></table></div><?php endif; ?>
