<?php
declare(strict_types=1);

?><div class="content-folder-grid"><?php foreach($plans as $plan): ?><article class="card"><h3><a href="<?= e(url($adminView?'/admin/kunder/'.$company['id'].'/content/shootplan/'.$plan['id']:'/content/shootplan/'.$plan['id'])) ?>"><?= e($plan['title']) ?></a></h3><p><?= e(local_datetime($plan['shoot_date'])) ?></p><p class="field-help"><?= e(App\Models\ShootPlan::STATUSES[$plan['status']]) ?></p></article><?php endforeach; ?></div>
<?php if(!$plans): ?><div class="card"><p><?= $adminView?'Kunden har ingen shootplaner endnu.':'Der er ingen delte shootplaner endnu.' ?></p></div><?php endif; ?>
