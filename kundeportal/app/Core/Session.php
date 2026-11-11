<?php
declare(strict_types=1);

namespace App\Core;

final class Session
{
    private const TIMEOUT = 8 * 60 * 60;

    public static function start(): void
    {
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.gc_maxlifetime', (string) self::TIMEOUT);
        session_cache_limiter('');
        session_name((string) Config::get('session_name', 'ma_portal'));
        session_set_cookie_params([
            'lifetime' => 0, 'path' => '/', 'secure' => (bool) Config::get('session_secure', true),
            'httponly' => true, 'samesite' => 'Lax',
        ]);
        if (!session_start()) {
            throw new \RuntimeException('Sessionen kunne ikke startes.');
        }
        if (isset($_SESSION['last_activity']) && time() - (int) $_SESSION['last_activity'] >= self::TIMEOUT) {
            self::clear();
            self::flash('Din session er udløbet. Log ind igen.');
        }
        $_SESSION['last_activity'] = time();
    }

    public static function clear(): void
    {
        $_SESSION = [];
        session_regenerate_id(true);
    }

    public static function flash(string $message, string $type = 'info'): void
    {
        $_SESSION['flashes'][] = ['message' => $message, 'type' => $type === 'error' ? 'error' : 'info'];
    }

    public static function flashes(): array
    {
        $messages = $_SESSION['flashes'] ?? [];
        unset($_SESSION['flashes']);
        return $messages;
    }
}
