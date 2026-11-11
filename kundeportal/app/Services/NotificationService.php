<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Mailer;

final class NotificationService
{
    public function access(array $user, string $token): bool
    {
        $link = url('/nulstil/' . $token);
        $welcome = (bool) $user['must_change_password'];
        ob_start();
        require APP_ROOT . '/app/Views/emails/access.php';
        $body = (string) ob_get_clean();
        try {
            return (new Mailer())->send($user['email'], $welcome ? 'Velkommen i din kundeportal' : 'Vælg en ny adgangskode', $body);
        } catch (\Throwable $error) {
            error_log('Adgangsmail kunne ikke sendes (' . get_class($error) . ').');
            return false;
        }
    }
}
