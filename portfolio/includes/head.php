<?php
declare(strict_types=1);

$pageTitle ??= 'Portfolio – Emma Dyhr Tønnesen';
$pageDescription ??= 'Se Emma Dyhr Tønnesens projekter inden for grafisk design, sociale medier og multimediedesign.';
?>
<!DOCTYPE html>
<html lang="da">
<head>
<script id="Cookiebot" src="https://consent.cookiebot.com/uc.js" data-cbid="9b88bd8a-b84a-4e87-a63b-27660bf7e1eb" type="text/javascript"></script>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?></title>
<meta name="description" content="<?= e($pageDescription) ?>">
<?php if ($noIndex ?? false): ?>
<meta name="robots" content="noindex">
<?php else: ?>
<?php $canonicalUrl = absolute_url($canonicalPath); ?>
<link rel="canonical" href="<?= e($canonicalUrl) ?>">
<meta property="og:type" content="website">
<meta property="og:locale" content="da_DK">
<meta property="og:site_name" content="MA – Design &amp; Marketing">
<meta property="og:title" content="<?= e($pageTitle) ?>">
<meta property="og:description" content="<?= e($pageDescription) ?>">
<meta property="og:url" content="<?= e($canonicalUrl) ?>">
<meta property="og:image" content="<?= e(absolute_url($ogImage)) ?>">
<meta name="twitter:card" content="summary_large_image">
<?php endif; ?>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500&family=Montserrat:wght@400;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/css/style.css">
<link rel="stylesheet" href="/portfolio/assets/css/portfolio.css">
<script src="/js/portal-link.js" defer></script>
<script src="/js/cookie-settings.js" defer></script>
<script src="/portfolio/assets/js/portfolio.js" defer></script>
<link rel="icon" href="/favicon.ico" sizes="any">
<link rel="icon" type="image/png" sizes="32x32" href="/favicon-32x32.png">
<link rel="icon" type="image/png" sizes="16x16" href="/favicon-16x16.png">
<link rel="apple-touch-icon" href="/apple-touch-icon.png">
<link rel="manifest" href="/site.webmanifest">
<meta name="theme-color" content="#FEA77A">
</head>
<body class="portfolio-page">
