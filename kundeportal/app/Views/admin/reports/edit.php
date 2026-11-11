<?php declare(strict_types=1); require APP_ROOT.'/app/Views/admin/companies/header.php'; ?>
<section class="card form-card"><h2><?= e($period['label']) ?> · samlet analyse</h2>
<?php require APP_ROOT.'/app/Views/partials/form-errors.php'; ?>
<form method="post" action="<?= e(url('/admin/kunder/'.$company['id'].'/analyse/'.$period['key'])) ?>"><?= csrf_field() ?><input type="hidden" name="version" value="<?= e($values['version']) ?>">
<div class="form-grid"><?php foreach(App\Services\ReportService::METRICS as $key=>$label): ?><div><label for="<?= e($key) ?>"><?= e($label) ?></label><input type="number" id="<?= e($key) ?>" name="<?= e($key) ?>" min="0" max="4294967295" step="1" value="<?= e($values[$key]) ?>" required></div><?php endforeach; ?></div>
<p>Engagement-rate beregnes automatisk ud fra likes, kommentarer, gemte, delinger og rækkevidde.</p>
<?php foreach(App\Services\ReportService::TEXTS as $key=>$label): ?><label for="<?= e($key) ?>"><?= e($label) ?></label><textarea id="<?= e($key) ?>" name="<?= e($key) ?>" rows="5"><?= e($values[$key]) ?></textarea><?php endforeach; ?>
<h3>Top 3 opslag</h3><p>Vælg op til tre udgivne opslag fra måneden. Billeder vises kun, når den tilhørende mappe er delt med kunden.</p>
<?php for($rank=0;$rank<3;$rank++): ?><label for="top-<?= e($rank) ?>">Plads <?= e($rank+1) ?></label><select id="top-<?= e($rank) ?>" name="top_posts[]"><option value="">Intet valgt</option><?php foreach($posts as $post): ?><option value="<?= e($post['id']) ?>" <?= (string)($values['top_posts'][$rank]??'')===(string)$post['id']?'selected':'' ?>><?= e($post['title']) ?></option><?php endforeach; ?></select><?php endfor; ?>
<label for="published">Synlighed</label><select id="published" name="published"><option value="0" <?= !$values['published']?'selected':'' ?>>Kladde · kun admin</option><option value="1" <?= $values['published']==='1'||$values['published']===1?'selected':'' ?>>Publiceret · synlig for kunden</option></select><button class="btn">Gem analyse</button>
</form></section>
