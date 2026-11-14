<?php
declare(strict_types=1);
return [
    'portal_url'=>'https://kundeportal.ma-designmarketing.dk', // Live-URL; brug ikke localhost på one.com.
    'shared_secret'=>'', // Samme tilfældige nøgle som portalens lead_api_secret, mindst 32 tegn.
    'timeout'=>5,
    'mail_mode'=>'mail', // Brug 'log' lokalt. Fallback gemmes i storage/logs/website-mail.eml.
];
