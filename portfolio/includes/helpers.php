<?php
declare(strict_types=1);

function e(string $text): string
{
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

function image_url(string $filename): string
{
    return '/images/' . rawurlencode($filename);
}
