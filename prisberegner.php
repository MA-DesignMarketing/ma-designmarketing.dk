<?php
declare(strict_types=1);
require __DIR__.'/private/bootstrap.php';
use Website\Pricing;
$prices=Pricing::config();$service=is_string($_GET['service']??null)?$_GET['service']:'social-media';
if(!isset(Pricing::SERVICES[$service])){http_response_code(404);$service='social-media';}
$v=['service'=>$service,'opslag'=>2,'stories'=>2,'shoot'=>'selv','shoot_hours'=>'2','design_hours'=>'5','postal_code'=>'','navn'=>'','virksomhed'=>'','email'=>'','telefon'=>'','profil'=>'','besked'=>'','samtykke'=>false];
$sendt=($_SERVER['REQUEST_METHOD']??'GET')==='GET'&&($_GET['sendt']??'')==='1'&&($_SESSION['inquiry_sent']??false)===true;
if(!$sendt){unset($_SESSION['inquiry_sent']);}
$fejl=[];
if(($_SERVER['REQUEST_METHOD']??'GET')==='POST'&&($_POST['recalculate']??'')==='1'){
    [$submitted]=Website\Inquiry::validate($_POST);$v=array_replace($v,array_intersect_key($submitted,$v));$service=$v['service'];
}elseif(($_SERVER['REQUEST_METHOD']??'GET')==='POST'){
    if((int)($_SERVER['CONTENT_LENGTH']??0)>65536||$_FILES){$result=['message'=>'Formularen er for stor. Forkort din besked, eller skriv til info@ma-designmarketing.dk.'];}
    else{[$status,$result]=Website\Inquiry::submit($_POST);}
    if($result['success']??false){$_SESSION['inquiry_sent']=true;$active=is_string($_POST['service']??null)&&isset(Pricing::SERVICES[$_POST['service']])?$_POST['service']:'social-media';header('Location: prisberegner.php?service='.$active.'&sendt=1#beregner',true,303);exit;}
    [$submitted]=Website\Inquiry::validate($_POST);$v=array_replace($v,array_intersect_key($submitted,$v));$service=$v['service'];
    $fejl=$result['errors']??[];$fejl['server']=$result['message'].(isset($fejl['vist_pris'])?' '.$fejl['vist_pris']:'');
}
$formId=Website\RequestSecurity::newForm();
$choices=match($service){'social-media'=>['posts_per_month'=>$opslagValg[$v['opslag']],'stories_per_month'=>$storyValg[$v['stories']],'content_option'=>$v['shoot']],'content-creation'=>['hours'=>(int)$v['shoot_hours'],'postal_code'=>$v['postal_code']],default=>['hours'=>(int)$v['design_hours']]};
$quote=null;try{$quote=Pricing::estimate($service,$choices);}catch(DomainException){}
$startPris=$quote['estimated_price']??($prices[$service][(int)($service==='content-creation'?$v['shoot_hours']:$v['design_hours'])]??0);
$transportNote='Transportprisen er et estimat ud fra afstanden i luftlinje og bekræftes i tilbuddet. Eventuel bro- eller færgeafgift lægges oveni på fakturaen.';
$fieldError=static function(string $key)use($fejl):void{if(isset($fejl[$key])){echo '<p class="field-error" id="'.e($key).'-fejl">'.e($fejl[$key]).'</p>';}};
?>
<!DOCTYPE html>
<html lang="da">
<head>
<script id="Cookiebot" src="https://consent.cookiebot.com/uc.js" data-cbid="9b88bd8a-b84a-4e87-a63b-27660bf7e1eb" type="text/javascript"></script>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Prisberegner – MA Design & Marketing</title>
<meta name="description" content="Beregn en vejledende pris på Social Media Management, Content Creation eller grafisk design.">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500&family=Montserrat:wght@400;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="css/style.css">
<script src="js/portal-link.js" defer></script>
<script src="js/cookie-settings.js" defer></script>
<script src="js/calculators.js" defer></script>
<script src="js/inquiry.js" defer></script>
<link rel="icon" href="/favicon.ico" sizes="any">
<link rel="icon" type="image/png" sizes="32x32" href="/favicon-32x32.png">
<link rel="icon" type="image/png" sizes="16x16" href="/favicon-16x16.png">
<link rel="apple-touch-icon" href="/apple-touch-icon.png">
<link rel="manifest" href="/site.webmanifest">
<meta name="theme-color" content="#FEA77A">
</head>
<body>

<header class="nav">
  <div class="wrap">
    <a href="./" class="brand" aria-label="MA Design & Marketing, til forsiden">
      <span class="logo-mark" aria-hidden="true">MA</span>
      <span class="brand-name">DESIGN &amp; MARKETING</span>
    </a>
    <ul class="nav-links">
      <li><a href="./#services">Services</a></li>
      <li><a href="./#proces">Sådan arbejder jeg</a></li>
      <li><a href="./#om-mig">Om mig</a></li>
      <li><a href="/portfolio/">Portfolio</a></li>
      <li><a href="./#faq">FAQ</a></li>
    </ul>
    <div class="nav-actions">
      <a href="https://kundeportal.ma-designmarketing.dk" class="btn btn-ghost" data-customer-portal>Kundeportal</a>
      <a href="#beregner" class="btn btn-primary">Beregn pris</a>
    </div>
  </div>
</header>

<main>
<section class="page-intro"><div class="wrap"><p class="crumb"><a href="./#services">Services</a> / Prisberegner</p><h1>Beregn din pris</h1><p class="lead">Vælg din service, tilpas pakken og send en uforpligtende forespørgsel.</p></div></section>
<section id="beregner" class="calc-section"><div class="wrap">
<?php if($sendt): ?><div class="success" role="status"><h2>Tak for din forespørgsel</h2><p>Jeg har modtaget den, og du hører fra mig hurtigst muligt.</p><a href="./" class="btn btn-primary">Tilbage til forsiden</a></div>
<?php else: ?>
<nav class="calculator-services" aria-label="Vælg service"><?php foreach(Pricing::SERVICES as $key=>$label): ?><a href="prisberegner.php?service=<?= e($key) ?>#beregner" data-calculator-service="<?= e($key) ?>" aria-pressed="<?= $service===$key?'true':'false' ?>" role="button"><?= e($label) ?></a><?php endforeach; ?></nav>
<p class="lead calc-lead">Vælg det, der passer til jer, og se et vejledende estimat. Den endelige pris skræddersyr vi sammen. Alle priser er ekskl. moms.</p>
<form id="pris-forespoergsel" method="post" action="prisberegner.php?service=<?= e($service) ?>#beregner" data-inquiry-endpoint="api/send-forespoergsel.php" novalidate>
<input type="hidden" name="_token" value="<?= e(Website\RequestSecurity::token()) ?>"><input type="hidden" name="_form_id" value="<?= e($formId) ?>"><input type="hidden" name="service" value="<?= e($service) ?>"><input type="hidden" name="vist_pris" id="vist-pris" value="<?= e((string)$startPris) ?>">
<div class="calc"><div class="calc-controls">
<fieldset class="calculator-panel" data-calculator-panel="social-media" <?= $service!=='social-media'?'hidden disabled':'' ?>><legend class="calculator-panel-title">Social Media Management</legend>
            <div class="control">
              <div class="control-head">
                <label for="opslag">Opslag pr. måned</label>
                <output id="opslag-out" for="opslag"><?= $opslagValg[$v['opslag']] ?></output>
              </div>
              <input type="range" id="opslag" name="opslag" min="0" max="<?= count($opslagValg) - 1 ?>" step="1" value="<?= $v['opslag'] ?>">
              <div class="ticks" aria-hidden="true"><?php foreach ($opslagValg as $t): ?><span><?= $t ?></span><?php endforeach; ?></div>
            </div>

            <div class="control">
              <div class="control-head">
                <label for="stories">Stories pr. måned</label>
                <output id="stories-out" for="stories"><?= $storyValg[$v['stories']] ?></output>
              </div>
              <input type="range" id="stories" name="stories" min="0" max="<?= count($storyValg) - 1 ?>" step="1" value="<?= $v['stories'] ?>">
              <div class="ticks" aria-hidden="true"><?php foreach ($storyValg as $t): ?><span><?= $t ?></span><?php endforeach; ?></div>
            </div>

            <fieldset class="control">
              <legend>Billeder og video</legend>
              <div class="choices">
<?php foreach ($shootValg as $key => $s): ?>
                <label class="choice">
                  <input type="radio" name="shoot" value="<?= $key ?>" <?= $v['shoot'] === $key ? 'checked' : '' ?>>
                  <span class="choice-body">
                    <span class="choice-title"><?= e($s['label']) ?></span>
                    <span class="choice-price"><?= $key === 'maanedlig' ? '+ ' . kr($s['pris']) . ' pr. måned' : ($key === 'tilkoeb' ? 'Prissættes pr. shoot' : 'Ingen ekstra pris') ?></span>
                  </span>
                </label>
<?php endforeach; ?>
              </div>
            </fieldset>


<?php foreach(['opslag','stories','shoot'] as $field){$fieldError($field);} ?>
</fieldset>
<fieldset class="calculator-panel" data-calculator-panel="content-creation" <?= $service!=='content-creation'?'hidden disabled':'' ?>><legend class="calculator-panel-title">Content Creation</legend>
<div class="control"><div class="control-head"><label for="shoot-hours">Antal timers aktivt shoot</label><output id="shoot-hours-out" for="shoot-hours"><?= e($v['shoot_hours']) ?> timer</output></div><input type="range" id="shoot-hours" name="shoot_hours" min="<?= min(array_keys($prices['content-creation'])) ?>" max="<?= max(array_keys($prices['content-creation'])) ?>" step="1" value="<?= e($v['shoot_hours']) ?>"><div class="ticks" aria-hidden="true"><?php foreach($prices['content-creation'] as $hours=>$price): ?><span><?= e((string)$hours) ?></span><?php endforeach; ?></div><?php $fieldError('shoot_hours'); ?></div>
<p id="shoot-description">Prisen dækker <?= e($v['shoot_hours']) ?> timers aktivt shoot på lokation. Heri er der indregnet <?= e($v['shoot_hours']) ?> timers efterbehandling, redigering og opsætning af materialet fra shootet. Det færdigredigerede content deles med dig i en mappe i Google Drev inden for 5 arbejdsdage.</p>
<div class="field"><label for="postal-code">Postnummer for shootet</label><input type="text" inputmode="numeric" autocomplete="postal-code" id="postal-code" name="postal_code" pattern="[0-9]{4}" maxlength="4" required value="<?= e($v['postal_code']) ?>" aria-describedby="postal-code-help"><p id="postal-code-help" role="status"><?php if($v['postal_code']!==''&&!isset(Pricing::postcodes()[$v['postal_code']])): ?>Vi kender ikke det postnummer. Transport aftales i tilbuddet.<?php else: ?>Skriv postnummeret for at få beregnet transport.<?php endif; ?></p><?php $fieldError('postal_code'); ?></div>
</fieldset>
<fieldset class="calculator-panel" data-calculator-panel="grafisk-design" <?= $service!=='grafisk-design'?'hidden disabled':'' ?>><legend class="calculator-panel-title">Grafisk design</legend>
<div class="control"><div class="control-head"><label for="design-hours">Antal timer på klippekortet</label><output id="design-hours-out" for="design-hours"><?= e($v['design_hours']) ?> timer</output></div><input type="range" id="design-hours" name="design_hours" min="<?= min(array_keys($prices['grafisk-design'])) ?>" max="<?= max(array_keys($prices['grafisk-design'])) ?>" step="5" value="<?= e($v['design_hours']) ?>"><div class="ticks" aria-hidden="true"><?php foreach($prices['grafisk-design'] as $hours=>$price): ?><span><?= e((string)$hours) ?></span><?php endforeach; ?></div><?php $fieldError('design_hours'); ?></div>
<p>Med et klippekort får du adgang til din egen kundeportal, hvor du kan se, hvad timerne er brugt på, og hvor mange timer du har tilbage.</p>
</fieldset></div>
<aside class="calc-summary" aria-live="polite"><p class="summary-label">Estimeret pris</p><p class="summary-price"><span id="pris"><?= number_format($startPris,0,',','.') ?></span> kr.</p><p class="summary-unit" id="summary-unit"><?= $service==='social-media'?'pr. måned ekskl. moms':'ekskl. moms' ?></p><p class="summary-vat" id="summary-vat"><?= e(number_format($startPris*(1+$prices['vat']),2,',','.').' kr.') ?> inkl. moms</p><p class="summary-note" id="hourly-rate" <?= $service==='grafisk-design'?'':'hidden' ?>><?= $service==='grafisk-design'&&isset($prices['grafisk-design'][(int)$v['design_hours']])?'svarer til '.e(kr($startPris/(int)$v['design_hours'])).' pr. time':'' ?></p>
<ul class="summary-lines" id="summary-lines">
<?php if($service==='social-media'): ?><li><span><?= e((string)$opslagValg[$v['opslag']]) ?> opslag</span><span><?= e(kr($opslagValg[$v['opslag']]*$prisOpslag)) ?></span></li><li><span><?= e((string)$storyValg[$v['stories']]) ?> stories</span><span><?= e(kr($storyValg[$v['stories']]*$prisStory)) ?></span></li><li><span>Content</span><span><?= e(kr($shootValg[$v['shoot']]['pris'])) ?></span></li>
<?php elseif($service==='content-creation'): ?><li><span>Shoot-pakke · <?= e($v['shoot_hours']) ?> timer</span><span><?= e(kr($prices[$service][(int)$v['shoot_hours']]??0)) ?></span></li><li><span><?= $quote?'Transport (ca. '.e((string)$quote['transport_km']).' km t/r)':'Transport' ?></span><span><?= $quote?($quote['transport_km']===0?'Inkluderet':e(kr($quote['transport_price']))):'Afventer postnummer' ?></span></li>
<?php else: ?><li><span>Klippekort · <?= e($v['design_hours']) ?> timer</span><span><?= e(kr($startPris)) ?></span></li><?php endif; ?></ul>
<p class="summary-note" id="transport-note" <?= $service==='content-creation'?'':'hidden' ?>><?= e($transportNote) ?></p><p class="summary-note" id="transport-pending" <?= $service==='content-creation'&&!$quote?'':'hidden' ?>>Transport er ikke medregnet endnu. Et kendt postnummer kræves, før du kan sende.</p>
<p class="summary-note" id="tilkoeb-note" <?= $service==='social-media'&&$v['shoot']==='tilkoeb'?'':'hidden' ?>>Shoots efter behov aftales og prissættes separat.</p><p class="summary-note" id="social-terms" <?= $service==='social-media'?'':'hidden' ?>>Ingen binding. En måneds varsel.</p><a href="#kontaktinfo" class="btn btn-primary summary-btn">Udfyld kontaktoplysninger</a>
<noscript><button type="submit" name="recalculate" value="1" class="btn btn-primary" formnovalidate>Opdatér pris</button><p>Opdatér prisen, når du har ændret dine valg.</p></noscript>
</aside></div>
        <!-- KONTAKTOPLYSNINGER -->
        <div id="kontaktinfo" class="contact-form">
          <h2>Dine oplysninger</h2>
          <p class="lead">Dine valg ovenfor sendes med, så jeg kan vende tilbage med et forslag, der passer til jer.</p>

          <div id="inquiry-feedback" class="inquiry-feedback <?= isset($fejl['server'])?'is-error':'' ?>" role="status" aria-live="polite" tabindex="-1" <?= isset($fejl['server'])?'':'hidden' ?>><?= isset($fejl['server'])?e($fejl['server']):'' ?></div>

          <div class="fields">
            <div class="field">
              <label for="navn">Navn</label>
              <input type="text" id="navn" name="navn" maxlength="180" autocomplete="name" value="<?= e($v['navn']) ?>" required <?= isset($fejl['navn']) ? 'aria-invalid="true" aria-describedby="navn-fejl"' : '' ?>>
              <?php if (isset($fejl['navn'])): ?><p class="field-error" id="navn-fejl"><?= e($fejl['navn']) ?></p><?php endif; ?>
            </div>
            <div class="field">
              <label for="virksomhed">Virksomhed</label>
              <input type="text" id="virksomhed" name="virksomhed" maxlength="180" autocomplete="organization" value="<?= e($v['virksomhed']) ?>" required <?= isset($fejl['virksomhed']) ? 'aria-invalid="true" aria-describedby="virksomhed-fejl"' : '' ?>>
              <?php if (isset($fejl['virksomhed'])): ?><p class="field-error" id="virksomhed-fejl"><?= e($fejl['virksomhed']) ?></p><?php endif; ?>
            </div>
            <div class="field">
              <label for="email">Mail</label>
              <input type="email" id="email" name="email" maxlength="254" autocomplete="email" value="<?= e($v['email']) ?>" required <?= isset($fejl['email']) ? 'aria-invalid="true" aria-describedby="email-fejl"' : '' ?>>
              <?php if (isset($fejl['email'])): ?><p class="field-error" id="email-fejl"><?= e($fejl['email']) ?></p><?php endif; ?>
            </div>
            <div class="field">
              <label for="telefon">Telefon <span class="optional">(valgfri)</span></label>
              <input type="tel" id="telefon" name="telefon" maxlength="50" autocomplete="tel" value="<?= e($v['telefon']) ?>">
            </div>
            <div class="field field-wide">
              <label for="profil">Hjemmeside eller Instagram-profil <span class="optional">(valgfri)</span></label>
              <input type="text" id="profil" name="profil" maxlength="500" placeholder="fx www.firma.dk eller @firma" value="<?= e($v['profil']) ?>">
            </div>
            <div class="field field-wide">
              <label for="besked">Fortæl lidt om jeres virksomhed og mål <span class="optional">(valgfri)</span></label>
              <textarea id="besked" name="besked" rows="5" maxlength="5000"><?= e($v['besked']) ?></textarea>
            </div>

            <!-- Spam-fælde: skjult for besøgende -->
            <div class="hp" aria-hidden="true">
              <label for="website">Lad dette felt være tomt</label>
              <input type="text" id="website" name="website" tabindex="-1" autocomplete="off">
            </div>

            <div class="field field-wide">
              <label class="consent">
                <input type="checkbox" name="samtykke" required <?= $v['samtykke'] ? 'checked' : '' ?> <?= isset($fejl['samtykke']) ? 'aria-invalid="true" aria-describedby="samtykke-fejl"' : '' ?>>
                <span>Jeg accepterer, at MA Design &amp; Marketing kontakter mig om min forespørgsel. Læs <a href="privatlivspolitik.html">privatlivspolitikken</a>.</span>
              </label>
              <?php if (isset($fejl['samtykke'])): ?><p class="field-error" id="samtykke-fejl"><?= e($fejl['samtykke']) ?></p><?php endif; ?>
            </div>
          </div>

          <button type="submit" class="btn btn-primary">Send forespørgsel</button>
        </div>

</form>
<script type="application/json" id="calculator-config"><?= json_encode(['prices'=>$prices,'postcodes'=>Pricing::postcodes()],JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_THROW_ON_ERROR) ?></script>
<?php endif; ?>
</div></section></main>
<footer>
  <div class="wrap">
    <span>© MA - Design &amp; Marketing 2026 <br> CVR: 4500 4368
      <span class="footer-links"><a href="privatlivspolitik.html">Privatlivspolitik</a><a href="privatlivspolitik.html#cookies" data-cookie-settings>Cookieindstillinger</a></span>
    </span>
    <span class="tagline">DIN DIGITALE PARTNER</span>
  </div>
</footer>


</body>
</html>
