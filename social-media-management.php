<?php
declare(strict_types=1);
require __DIR__.'/private/bootstrap.php';

$v = [
    'opslag'=>2,'stories'=>2,'shoot'=>'selv',
    'navn'=>'','virksomhed'=>'','email'=>'','telefon'=>'','profil'=>'','besked'=>'','samtykke'=>false,
];
// URL-flaget kræver en bekræftet afsendelse i sessionen; det bevares ved genindlæsning.
$sendt=($_SERVER['REQUEST_METHOD']??'GET')==='GET'&&($_GET['sendt']??'')==='1'&&($_SESSION['inquiry_sent']??false)===true;
if(!$sendt){unset($_SESSION['inquiry_sent']);}
$fejl=[];
// Samme afsendelse ved almindelig POST, hvis JavaScript ikke er tilgængeligt.
if(($_SERVER['REQUEST_METHOD']??'GET')==='POST'){
    if((int)($_SERVER['CONTENT_LENGTH']??0)>65536||$_FILES){$result=['message'=>'Formularen er for stor. Forkort din besked, eller skriv til info@ma-designmarketing.dk.'];}
    else{[$status,$result]=Website\Inquiry::submit($_POST);}
    if($result['success']??false){$_SESSION['inquiry_sent']=true;header('Location: social-media-management.php?sendt=1#beregner',true,303);exit;}
    [$submitted]=Website\Inquiry::validate($_POST);
    $v=array_replace($v,array_intersect_key($submitted,$v));
    $fejl=$result['errors']??[];
    $fejl['server']=$result['message'].(isset($fejl['vist_pris'])?' '.$fejl['vist_pris']:'');
}

$formId=Website\RequestSecurity::newForm();
$startPris = beregnPris($v['opslag'], $v['stories'], $v['shoot'], $opslagValg, $storyValg, $shootValg, $prisOpslag, $prisStory);
?>
<!DOCTYPE html>
<html lang="da">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Social Media Management – MA Design & Marketing</title>
<meta name="description" content="Få styr på jeres sociale medier med en fast månedlig aftale. Beregn en estimeret pris og send en uforpligtende forespørgsel.">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500&family=Montserrat:wght@400;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="css/style.css">
<script src="js/portal-link.js" defer></script>
<script src="js/inquiry.js" defer></script>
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
      <li><a href="./#cases">Cases</a></li>
      <li><a href="./#faq">FAQ</a></li>
    </ul>
    <div class="nav-actions">
      <a href="https://kundeportal.ma-designmarketing.dk" class="btn btn-ghost" data-customer-portal>Kundeportal</a>
      <a href="#beregner" class="btn btn-primary">Beregn pris</a>
    </div>
  </div>
</header>

<main>

  <!-- INTRO -->
  <section class="page-intro">
    <div class="wrap">
      <p class="crumb"><a href="./#services">Services</a> / Social Media Management</p>
      <h1>Social Media Management</h1>
      <p class="lead">Jeg tager ansvaret for jeres sociale medier fra plan til opslag, så I har en fast og professionel tilstedeværelse hver måned, uden at det tager tid fra jeres hverdag.</p>
    </div>
  </section>

  <!-- INKLUDERET -->
  <section class="included">
    <div class="wrap">
      <h2>Det får I hver måned</h2>
      <ul class="included-list">
        <li><h3>En indholdsplan</h3><p>I ved altid, hvad der kommer ud, og kan give input, før noget bliver udgivet.</p></li>
        <li><h3>Opslag og stories</h3><p>Tekst, billeder og grafik, der passer til jeres brand og målgruppe.</p></li>
        <li><h3>Planlægning og udgivelse</h3><p>Jeg sørger for, at indholdet bliver lagt op på de rigtige tidspunkter.</p></li>
        <li><h3>Opfølgning</h3><p>Vi kigger på, hvad der virker, og justerer løbende.</p></li>
      </ul>
    </div>
  </section>

  <!-- BEREGNER + FORMULAR (én samlet formular) -->
  <section id="beregner" class="calc-section">
    <div class="wrap">

<?php if ($sendt): ?>
      <div class="success" role="status">
        <h2>Tak for din forespørgsel</h2>
        <p>Jeg har modtaget den, og du hører fra mig hurtigst muligt.</p>
        <a href="./" class="btn btn-primary">Tilbage til forsiden</a>
      </div>
<?php else: ?>

      <h2>Beregn din pris</h2>
      <p class="lead calc-lead">Vælg det, der passer til jer, og se en estimeret månedspris. Den endelige pris skræddersyr vi sammen.</p>

      <form id="pris-forespoergsel" method="post" action="social-media-management.php#beregner" data-inquiry-endpoint="api/send-forespoergsel.php" novalidate>
        <input type="hidden" name="_token" value="<?= e(Website\RequestSecurity::token()) ?>">
        <input type="hidden" name="_form_id" value="<?= e($formId) ?>">
        <input type="hidden" id="vist-pris" name="vist_pris" value="<?= e((string)$startPris) ?>">
        <div class="calc">

          <div class="calc-controls">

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

          </div>

          <aside class="calc-summary" aria-live="polite">
            <p class="summary-label">Estimeret pris</p>
            <p class="summary-price"><span id="pris"><?= number_format($startPris, 0, ',', '.') ?></span> kr.</p>
            <p class="summary-unit">pr. måned ekskl. moms</p>
            <ul class="summary-lines">
              <li><span id="l-opslag"><?= $opslagValg[$v['opslag']] ?> opslag</span><span id="l-opslag-pris"><?= kr($opslagValg[$v['opslag']] * $prisOpslag) ?></span></li>
              <li><span id="l-stories"><?= $storyValg[$v['stories']] ?> stories</span><span id="l-stories-pris"><?= kr($storyValg[$v['stories']] * $prisStory) ?></span></li>
              <li><span>Content</span><span id="l-shoot-pris"><?= kr($shootValg[$v['shoot']]['pris']) ?></span></li>
            </ul>
            <p class="summary-note" id="tilkoeb-note" <?= $v['shoot'] === 'tilkoeb' ? '' : 'hidden' ?>>Shoots efter behov aftales og prissættes separat.</p>
            <p class="summary-note">Ingen binding. En måneds varsel.</p>
            <a href="#kontaktinfo" class="btn btn-primary summary-btn">Udfyld kontaktoplysninger</a>
          </aside>

        </div>

        <!-- KONTAKTOPLYSNINGER -->
        <div id="kontaktinfo" class="contact-form">
          <h2>Dine oplysninger</h2>
          <p class="lead">Dine valg ovenfor sendes med, så jeg kan vende tilbage med et forslag, der passer til jer.</p>

          <div id="inquiry-feedback" class="inquiry-feedback <?= isset($fejl['server'])?'is-error':'' ?>" role="status" aria-live="polite" tabindex="-1" <?= isset($fejl['server'])?'':'hidden' ?>><?= isset($fejl['server'])?e($fejl['server']):'' ?></div>

          <div class="fields">
            <div class="field">
              <label for="navn">Navn</label>
              <input type="text" id="navn" name="navn" maxlength="180" autocomplete="name" value="<?= e($v['navn']) ?>" required <?= isset($fejl['navn']) ? 'aria-invalid="true" aria-describedby="navn-fejl"' : '' ?>>
              <?php if (isset($fejl['navn'])): ?><p class="field-error" id="navn-fejl"><?= $fejl['navn'] ?></p><?php endif; ?>
            </div>
            <div class="field">
              <label for="virksomhed">Virksomhed</label>
              <input type="text" id="virksomhed" name="virksomhed" maxlength="180" autocomplete="organization" value="<?= e($v['virksomhed']) ?>" required <?= isset($fejl['virksomhed']) ? 'aria-invalid="true" aria-describedby="virksomhed-fejl"' : '' ?>>
              <?php if (isset($fejl['virksomhed'])): ?><p class="field-error" id="virksomhed-fejl"><?= $fejl['virksomhed'] ?></p><?php endif; ?>
            </div>
            <div class="field">
              <label for="email">Mail</label>
              <input type="email" id="email" name="email" maxlength="254" autocomplete="email" value="<?= e($v['email']) ?>" required <?= isset($fejl['email']) ? 'aria-invalid="true" aria-describedby="email-fejl"' : '' ?>>
              <?php if (isset($fejl['email'])): ?><p class="field-error" id="email-fejl"><?= $fejl['email'] ?></p><?php endif; ?>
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
              <?php if (isset($fejl['samtykke'])): ?><p class="field-error" id="samtykke-fejl"><?= $fejl['samtykke'] ?></p><?php endif; ?>
            </div>
          </div>

          <button type="submit" class="btn btn-primary">Send forespørgsel</button>
        </div>
      </form>
<?php endif; ?>

    </div>
  </section>

</main>

<footer>
  <div class="wrap">
    <span>© MA - Design &amp; Marketing 2026 <br> CVR: 4500 4368 </span>
    <span class="tagline">DIN DIGITALE PARTNER</span>
  </div>
</footer>

<script>
(function () {
  const cfg = <?= json_encode([
      'opslag' => $opslagValg, 'stories' => $storyValg,
      'prisOpslag' => $prisOpslag, 'prisStory' => $prisStory,
      'shoot' => array_map(fn($s) => $s['pris'], $shootValg),
  ]) ?>;

  const $ = (id) => document.getElementById(id);
  const opslag = $('opslag'), stories = $('stories');
  if (!opslag) return; // formularen er sendt

  const kr = (n) => n.toLocaleString('da-DK') + ' kr.';

  function opdater() {
    const o = cfg.opslag[opslag.value];
    const s = cfg.stories[stories.value];
    const valgt = document.querySelector('input[name="shoot"]:checked').value;
    const shoot = cfg.shoot[valgt];
    const total = o * cfg.prisOpslag + s * cfg.prisStory + shoot;

    $('opslag-out').textContent = o;
    $('stories-out').textContent = s;
    opslag.setAttribute('aria-valuetext', o + ' opslag');
    stories.setAttribute('aria-valuetext', s + ' stories');

    $('l-opslag').textContent = o + ' opslag';
    $('l-opslag-pris').textContent = kr(o * cfg.prisOpslag);
    $('l-stories').textContent = s + ' stories';
    $('l-stories-pris').textContent = kr(s * cfg.prisStory);
    $('l-shoot-pris').textContent = kr(shoot);
    $('pris').textContent = total.toLocaleString('da-DK');
    $('vist-pris').value = total;
    $('tilkoeb-note').hidden = valgt !== 'tilkoeb';

    // Farvet spor op til den valgte position
    [opslag, stories].forEach((r) => r.style.setProperty('--fill', (r.value / r.max) * 100 + '%'));
  }

  document.querySelector('form').addEventListener('input', opdater);
  opdater();
})();
</script>

</body>
</html>
