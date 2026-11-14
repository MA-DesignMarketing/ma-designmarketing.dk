<?php
declare(strict_types=1);

?><!doctype html>
<html lang="da">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= e($title ?? 'Din kundeportal') ?> · MA Design &amp; Marketing</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;700&family=Playfair+Display:wght@400&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(url('/assets/css/app.css')) ?>">
<script src="<?= e(url('/assets/js/app.js')) ?>" defer></script>
<script src="<?= e(url('/assets/js/content-plan.js')) ?>" defer></script>
<script src="<?= e(url('/assets/js/dashboard.js')) ?>" defer></script>
<script src="<?= e(url('/assets/js/leads.js')) ?>" defer></script>
<?php if($brandPage??false): ?>
<link rel="stylesheet" href="<?= e(url('/assets/css/brand.css')) ?>">
<script src="<?= e(url('/assets/js/brand.js')) ?>" defer></script>
<?php endif; ?>
<link rel="icon" href="/favicon.ico" sizes="any">
<link rel="icon" type="image/png" sizes="32x32" href="/favicon-32x32.png">
<link rel="icon" type="image/png" sizes="16x16" href="/favicon-16x16.png">
<link rel="apple-touch-icon" href="/apple-touch-icon.png">
<link rel="manifest" href="/site.webmanifest">
<meta name="theme-color" content="#FEA77A">
</head>
<body>
<a href="#main" class="skip-link">Gå til indhold</a>

<?php if (!($hidePreviewBanner ?? false)) { require APP_ROOT . '/app/Views/partials/preview-banner.php'; } ?>
