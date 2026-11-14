<?php
declare(strict_types=1);

return [
    'database' => [
        // Brug databaseoplysningerne fra one.coms kontrolpanel, aldrig MAMP-værdier.
        'host' => 'DIN_DATABASESERVER_HOS_ONE_COM', 'port' => 3306, 'name' => 'DIT_DATABASE_NAVN',
        'username' => 'DIN_DATABASE_BRUGER', 'password' => 'DIN_DATABASE_ADGANGSKODE',
    ],
    'base_url' => 'https://kundeportal.ma-designmarketing.dk', // Live: HTTPS og det præcise subdomæne.
    'lead_api_secret' => '', // Samme lange, tilfældige nøgle som hjemmesidens config.
    'calculator_pricing' => require __DIR__.'/priser.php',
    'lead_retention_months' => 12,
    'mail_transport' => 'mail', // 'log' lokalt: ingen mails sendes.
    'mail_from' => 'info@ma-designmarketing.dk',
    'admin_email' => 'info@ma-designmarketing.dk',
    'message_attachment_max_bytes' => 5 * 1024 * 1024,
    'max_upload_bytes' => 25 * 1024 * 1024,
    'timezone' => 'Europe/Copenhagen',
    'debug' => false, // Live: behold false. Tekniske fejl skal kun i den private log.
    'session_name' => 'ma_portal_prod', // Eget navn, adskilt fra lokal/test.
    // Live: altid true (Secure-cookie kræver HTTPS). Kun lokal HTTP må bruge false.
    'session_secure' => true,
];
