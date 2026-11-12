<?php
/* =========================================================
   INDSTILLINGER – ret her
   ========================================================= */
$modtager = 'info@ma-designmarketing.dk';       // Her lander henvendelserne
$afsender = 'info@ma-designmarketing.dk';       // Skal være en mail på dit eget domæne

$prisOpslag = 250;    // kr. pr. opslag
$prisStory  = 150;     // kr. pr. story
$opslagValg = [8, 10, 12, 16, 20];
$storyValg  = [10, 16, 20, 24, 30];
$shootValg  = [
    'selv'      => ['label' => 'Jeg sender selv content',    'pris' => 0],
    'maanedlig' => ['label' => 'Fast månedligt shoot',       'pris' => 3000],
    'tilkoeb'   => ['label' => 'Shoot efter behov (tilkøb)', 'pris' => 0],
];

/* Standardvalg (position i listerne ovenfor, 0 = første) */
$v = [
    'opslag' => 2, 'stories' => 2, 'shoot' => 'selv',
    'navn' => '', 'virksomhed' => '', 'email' => '', 'telefon' => '',
    'profil' => '', 'besked' => '', 'samtykke' => false,
];

function beregnPris($oi, $si, $shoot, $opslagValg, $storyValg, $shootValg, $prisOpslag, $prisStory) {
    return $opslagValg[$oi] * $prisOpslag + $storyValg[$si] * $prisStory + $shootValg[$shoot]['pris'];
}
function kr($tal) { return number_format($tal, 0, ',', '.') . ' kr.'; }
function e($tekst) { return htmlspecialchars($tekst, ENT_QUOTES, 'UTF-8'); }

/* =========================================================
   FORMULAR
   ========================================================= */
$sendt = false;
$fejl  = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Spam-fælde: feltet er skjult for mennesker
    if (!empty($_POST['website'])) {
        $sendt = true;
    } else {
        $v['opslag']     = min(max((int)($_POST['opslag'] ?? 2), 0), count($opslagValg) - 1);
        $v['stories']    = min(max((int)($_POST['stories'] ?? 2), 0), count($storyValg) - 1);
        $v['shoot']      = array_key_exists($_POST['shoot'] ?? '', $shootValg) ? $_POST['shoot'] : 'selv';
        $v['navn']       = trim($_POST['navn'] ?? '');
        $v['virksomhed'] = trim($_POST['virksomhed'] ?? '');
        $v['email']      = trim($_POST['email'] ?? '');
        $v['telefon']    = trim($_POST['telefon'] ?? '');
        $v['profil']     = trim($_POST['profil'] ?? '');
        $v['besked']     = trim($_POST['besked'] ?? '');
        $v['samtykke']   = isset($_POST['samtykke']);

        if ($v['navn'] === '')       $fejl['navn'] = 'Skriv dit navn.';
        if ($v['virksomhed'] === '') $fejl['virksomhed'] = 'Skriv navnet på din virksomhed.';
        if (!filter_var($v['email'], FILTER_VALIDATE_EMAIL)) $fejl['email'] = 'Skriv en gyldig mailadresse, fx navn@firma.dk.';
        if (!$v['samtykke'])         $fejl['samtykke'] = 'Sæt flueben, så jeg må bruge dine oplysninger til at svare dig.';

        if (!$fejl) {
            // Prisen regnes igen på serveren, så den ikke kan ændres i browseren
            $pris = beregnPris($v['opslag'], $v['stories'], $v['shoot'], $opslagValg, $storyValg, $shootValg, $prisOpslag, $prisStory);

            $tekst  = "Ny forespørgsel på Social Media Management\n\n";
            $tekst .= "VALG\n";
            $tekst .= "Opslag pr. måned: " . $opslagValg[$v['opslag']] . "\n";
            $tekst .= "Stories pr. måned: " . $storyValg[$v['stories']] . "\n";
            $tekst .= "Content: " . $shootValg[$v['shoot']]['label'] . "\n";
            $tekst .= "Estimeret pris: " . kr($pris) . " pr. måned ekskl. moms\n\n";
            $tekst .= "KONTAKT\n";
            $tekst .= "Navn: {$v['navn']}\nVirksomhed: {$v['virksomhed']}\nMail: {$v['email']}\n";
            $tekst .= "Telefon: " . ($v['telefon'] ?: '-') . "\n";
            $tekst .= "Hjemmeside/profil: " . ($v['profil'] ?: '-') . "\n\n";
            $tekst .= "BESKED\n" . ($v['besked'] ?: '-') . "\n";

            $emne    = '=?UTF-8?B?' . base64_encode('Forespørgsel: Social Media Management – ' . $v['virksomhed']) . '?=';
            $headers = "From: MA Design & Marketing <{$afsender}>\r\n"
                     . "Reply-To: {$v['email']}\r\n"
                     . "MIME-Version: 1.0\r\n"
                     . "Content-Type: text/plain; charset=UTF-8\r\n";

            if (mail($modtager, $emne, $tekst, $headers)) {
                $sendt = true;
            } else {
                $fejl['server'] = 'Beskeden blev ikke sendt. Prøv igen, eller skriv direkte til ' . $modtager . '.';
            }
        }
    }
}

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
        <h2>Tak, din forespørgsel er sendt</h2>
        <p>Jeg vender tilbage inden for [1–2 hverdage] med et forslag, der passer til jeres behov.</p>
        <a href="./" class="btn btn-primary">Tilbage til forsiden</a>
      </div>
<?php else: ?>

      <h2>Beregn din pris</h2>
      <p class="lead calc-lead">Vælg det, der passer til jer, og se en estimeret månedspris. Den endelige pris skræddersyr vi sammen.</p>

      <form method="post" action="#beregner" novalidate>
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
            <a href="#kontaktinfo" class="btn btn-primary summary-btn">Send forespørgsel</a>
          </aside>

        </div>

        <!-- KONTAKTOPLYSNINGER -->
        <div id="kontaktinfo" class="contact-form">
          <h2>Dine oplysninger</h2>
          <p class="lead">Dine valg ovenfor sendes med, så jeg kan vende tilbage med et forslag, der passer til jer.</p>

<?php if (isset($fejl['server'])): ?>
          <p class="form-error" role="alert"><?= e($fejl['server']) ?></p>
<?php endif; ?>

          <div class="fields">
            <div class="field">
              <label for="navn">Navn</label>
              <input type="text" id="navn" name="navn" autocomplete="name" value="<?= e($v['navn']) ?>" required <?= isset($fejl['navn']) ? 'aria-invalid="true" aria-describedby="navn-fejl"' : '' ?>>
              <?php if (isset($fejl['navn'])): ?><p class="field-error" id="navn-fejl"><?= $fejl['navn'] ?></p><?php endif; ?>
            </div>
            <div class="field">
              <label for="virksomhed">Virksomhed</label>
              <input type="text" id="virksomhed" name="virksomhed" autocomplete="organization" value="<?= e($v['virksomhed']) ?>" required <?= isset($fejl['virksomhed']) ? 'aria-invalid="true" aria-describedby="virksomhed-fejl"' : '' ?>>
              <?php if (isset($fejl['virksomhed'])): ?><p class="field-error" id="virksomhed-fejl"><?= $fejl['virksomhed'] ?></p><?php endif; ?>
            </div>
            <div class="field">
              <label for="email">Mail</label>
              <input type="email" id="email" name="email" autocomplete="email" value="<?= e($v['email']) ?>" required <?= isset($fejl['email']) ? 'aria-invalid="true" aria-describedby="email-fejl"' : '' ?>>
              <?php if (isset($fejl['email'])): ?><p class="field-error" id="email-fejl"><?= $fejl['email'] ?></p><?php endif; ?>
            </div>
            <div class="field">
              <label for="telefon">Telefon <span class="optional">(valgfri)</span></label>
              <input type="tel" id="telefon" name="telefon" autocomplete="tel" value="<?= e($v['telefon']) ?>">
            </div>
            <div class="field field-wide">
              <label for="profil">Hjemmeside eller Instagram-profil <span class="optional">(valgfri)</span></label>
              <input type="text" id="profil" name="profil" placeholder="fx www.firma.dk eller @firma" value="<?= e($v['profil']) ?>">
            </div>
            <div class="field field-wide">
              <label for="besked">Fortæl lidt om jeres virksomhed og mål <span class="optional">(valgfri)</span></label>
              <textarea id="besked" name="besked" rows="5"><?= e($v['besked']) ?></textarea>
            </div>

            <!-- Spam-fælde: skjult for besøgende -->
            <div class="hp" aria-hidden="true">
              <label for="website">Lad dette felt være tomt</label>
              <input type="text" id="website" name="website" tabindex="-1" autocomplete="off">
            </div>

            <div class="field field-wide">
              <label class="consent">
                <input type="checkbox" name="samtykke" <?= $v['samtykke'] ? 'checked' : '' ?> <?= isset($fejl['samtykke']) ? 'aria-invalid="true" aria-describedby="samtykke-fejl"' : '' ?>>
                <span>Jeg accepterer, at MA Design &amp; Marketing bruger mine oplysninger til at besvare min forespørgsel. Læs <a href="[link til privatlivspolitik]">privatlivspolitikken</a>.</span>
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
