<?php
declare(strict_types=1);
// Priser ekskl. moms. Spejles i kundeportal/config/priser.php.
return [
    'vat'=>0.25,
    'social-media'=>[
        'posts'=>[8,10,12,16,20], 'stories'=>[10,16,20,24,30],
        'post_price'=>325, 'story_price'=>200,
        'content'=>[
            'selv'=>['label'=>'Jeg sender selv content','price'=>0],
            'maanedlig'=>['label'=>'Fast månedligt shoot','price'=>3000],
            'tilkoeb'=>['label'=>'Shoot efter behov (tilkøb)','price'=>0],
        ],
    ],
    'content-creation'=>[2=>3500,3=>5500,4=>7500,5=>9000,6=>11000],
    'grafisk-design'=>[5=>3000,10=>5800,15=>8400,20=>10800,25=>13000,30=>15000],
    'transport'=>['origin'=>'4652','price_per_step'=>250,'step_km'=>20,'road_factor'=>1.3,'return_factor'=>2],
];
