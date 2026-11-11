<?php
declare(strict_types=1);

namespace App\Core;

final class Config
{
    private static array $values = [];

    public static function load(array $values): void
    {
        self::$values = $values;
        $url = parse_url((string) ($values['base_url'] ?? ''));
        if (!is_array($url) || !isset($url['host']) || !in_array($url['scheme'] ?? '', ['https', 'http'], true)
            || isset($url['query']) || isset($url['fragment']) || isset($url['user'])) {
            throw new \RuntimeException('base_url skal være en fuld HTTP(S)-adresse uden query.');
        }
        if (($url['scheme'] ?? '') !== 'https' && !in_array($url['host'], ['localhost', '127.0.0.1', '[::1]'], true)) {
            throw new \RuntimeException('Offentlige miljøer skal bruge HTTPS.');
        }
        if (empty($values['session_secure']) && !in_array($url['host'], ['localhost', '127.0.0.1', '[::1]'], true)) {
            throw new \RuntimeException('Secure-sessioncookies må kun fravælges lokalt.');
        }
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return self::$values[$key] ?? $default;
    }
}
