<?php
declare(strict_types=1);
namespace App\Core;
final class SecurityHeaders
{
    public static function send(bool $sameOriginFrame = false): void
    {
        header('Content-Type: text/html; charset=UTF-8');
        header('Cache-Control: no-store, private');
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: '.($sameOriginFrame?'SAMEORIGIN':'DENY'));
        header('Referrer-Policy: no-referrer');
        header("Content-Security-Policy: default-src 'self'; style-src 'self' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com; img-src 'self' data:; script-src 'self'; base-uri 'none'; frame-ancestors ".($sameOriginFrame?"'self'":"'none'")."; form-action 'self'");
    }
}
