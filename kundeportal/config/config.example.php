<?php
declare(strict_types=1);

return [
    'database' => [
        'host' => '127.0.0.1', 'port' => 8889, 'name' => 'ma_portal_test',
        'username' => 'root', 'password' => '',
    ],
    'base_url' => 'https://kundeportal.ma-designmarketing.dk',
    'lead_api_secret' => '', // Samme lange, tilfældige nøgle som hjemmesidens config.
    'lead_pricing' => ['post'=>325,'story'=>200,'monthly_shoot'=>3000],
    'lead_retention_months' => 12,
    'mail_transport' => 'mail', // 'log' lokalt: ingen mails sendes.
    'mail_from' => 'info@ma-designmarketing.dk',
    'admin_email' => 'info@ma-designmarketing.dk',
    'message_attachment_max_bytes' => 5 * 1024 * 1024,
    'max_upload_bytes' => 25 * 1024 * 1024,
    'timezone' => 'Europe/Copenhagen',
    'debug' => false,
    'session_name' => 'ma_portal',
    // Kun til MAMP via HTTP. Brug altid true på test og produktion.
    'session_secure' => true,
];
