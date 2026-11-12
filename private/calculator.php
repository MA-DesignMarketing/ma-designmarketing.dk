<?php
declare(strict_types=1);

// Samme priser, valglister og beregning som den eksisterende prisberegner.
$prisOpslag = 325;    // kr. pr. opslag
$prisStory  = 200;     // kr. pr. story
$opslagValg = [8, 10, 12, 16, 20];
$storyValg  = [10, 16, 20, 24, 30];
$shootValg  = [
    'selv'      => ['label' => 'Jeg sender selv content',    'pris' => 0],
    'maanedlig' => ['label' => 'Fast månedligt shoot',       'pris' => 3000],
    'tilkoeb'   => ['label' => 'Shoot efter behov (tilkøb)', 'pris' => 0],
];

function beregnPris($oi, $si, $shoot, $opslagValg, $storyValg, $shootValg, $prisOpslag, $prisStory) {
    return $opslagValg[$oi] * $prisOpslag + $storyValg[$si] * $prisStory + $shootValg[$shoot]['pris'];
}
function kr($tal) { return number_format($tal, 0, ',', '.') . ' kr.'; }
function e($tekst) { return htmlspecialchars($tekst, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

