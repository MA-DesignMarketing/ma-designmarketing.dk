<?php
declare(strict_types=1);
use App\Models\Lead;
use App\Services\InquiryPricing;
$count=static fn(string $status,string $service):int=>count(array_filter($leads,static fn(array $lead):bool=>($status===''||$lead['status']===$status)&&($service===''||$lead['service']===$service)));
$filterUrl=static fn(string $status,string $service):string=>url('/admin/forespoergsler'.(($query=http_build_query(array_filter(['status'=>$status,'service'=>$service],static fn($value)=>$value!=='')))?'?'.$query:''));
?>
<h1>Forespørgsler</h1><p class="lead">Her finder du henvendelserne fra prisberegneren.</p>
<section data-leads-list><nav class="lead-filters" aria-label="Filtrér forespørgsler efter status">
<?php foreach([''=>'Alle']+Lead::STATUSES as $key=>$label): ?><a class="lead-filter" role="button" data-lead-filter="<?= e($key) ?>" aria-pressed="<?= $selectedStatus===$key?'true':'false' ?>" href="<?= e($filterUrl($key,$selectedService)) ?>"><?= e($label) ?> <small><?= e($count($key,$selectedService)) ?></small></a><?php endforeach; ?></nav>
<nav class="lead-filters" aria-label="Filtrér forespørgsler efter service">
<?php foreach([''=>'Alle services']+InquiryPricing::SERVICES as $key=>$label): ?><a class="lead-filter" role="button" data-lead-service-filter="<?= e($key) ?>" aria-pressed="<?= $selectedService===$key?'true':'false' ?>" href="<?= e($filterUrl($selectedStatus,$key)) ?>"><?= e($label) ?> <small><?= e($count($selectedStatus,$key)) ?></small></a><?php endforeach; ?></nav>
<div class="table-scroll"><table class="leads-table"><caption class="visually-hidden">Forespørgsler fra prisberegneren</caption><thead><tr><th scope="col">Dato</th><th scope="col">Service</th><th scope="col">Virksomhed</th><th scope="col">Navn</th><th scope="col">Mail</th><th scope="col">Tlf.nr.</th><th scope="col">Estimeret pris ekskl. moms</th><th scope="col">Status</th></tr></thead><tbody>
<?php foreach($leads as $lead): ?><tr data-lead-row="<?= e($lead['status']) ?>" data-lead-service="<?= e($lead['service']) ?>" <?= ($selectedStatus!==''&&$selectedStatus!==$lead['status'])||($selectedService!==''&&$selectedService!==$lead['service'])?'hidden':'' ?>><td><?= e(local_datetime($lead['created_at'])) ?></td><td><?= e(InquiryPricing::SERVICES[$lead['service']]) ?></td><td><a class="lead-company-link" href="<?= e(url('/admin/forespoergsler/'.$lead['id'])) ?>"><?= e($lead['company_name']) ?></a></td><td><?= e($lead['contact_name']) ?></td><td><a href="<?= e('mailto:'.rawurlencode($lead['email'])) ?>"><?= e($lead['email']) ?></a></td><td><?= e($lead['phone']?:'Ikke oplyst') ?></td><td><?= e(kr((float)$lead['estimated_price'])) ?><?= $lead['service']==='social-media'?' pr. måned':'' ?></td><td><span class="lead-status lead-status-<?= e($lead['status']) ?>"><span aria-hidden="true"></span><?= e(Lead::STATUSES[$lead['status']]) ?></span></td></tr><?php endforeach; ?></tbody></table></div>
<p class="notice" data-leads-empty <?= $count($selectedStatus,$selectedService)?'hidden':'' ?>>Der er ingen forespørgsler med disse filtre.</p></section>
<?php require APP_ROOT.'/app/Views/admin/leads/retention.php'; ?>
