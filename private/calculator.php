<?php
declare(strict_types=1);
require_once __DIR__.'/Pricing.php';
$calculatorPrices=Website\Pricing::config();
$socialPrices=$calculatorPrices['social-media'];
$prisOpslag=$socialPrices['post_price'];$prisStory=$socialPrices['story_price'];
$opslagValg=$socialPrices['posts'];$storyValg=$socialPrices['stories'];
$shootValg=array_map(static fn(array $choice):array=>['label'=>$choice['label'],'pris'=>$choice['price']],$socialPrices['content']);

function beregnPris($oi, $si, $shoot, $opslagValg, $storyValg, $shootValg, $prisOpslag, $prisStory) {
    return $opslagValg[$oi] * $prisOpslag + $storyValg[$si] * $prisStory + $shootValg[$shoot]['pris'];
}
function kr($tal) { return number_format($tal, 0, ',', '.') . ' kr.'; }
function e($tekst) { return htmlspecialchars($tekst, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

