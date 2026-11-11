<?php
declare(strict_types=1);

namespace App\Core;

final class Mailer
{
    public function send(string $recipient, string $subject, string $body): bool
    {
        $sender = (string) Config::get('mail_from');
        foreach ([$recipient, $sender] as $address) {
            if (!filter_var($address, FILTER_VALIDATE_EMAIL) || strpbrk($address, "\r\n") !== false) {
                throw new \InvalidArgumentException('Ugyldig mailadresse.');
            }
        }
        $headers = 'From: MA Design & Marketing <' . $sender . ">\r\n"
            . "MIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: 8bit";
        $sent = mail($recipient, '=?UTF-8?B?' . base64_encode($subject) . '?=', $body, $headers);
        if (!$sent) {
            error_log('Mailafsendelse fejlede.');
        }
        return $sent;
    }
}
