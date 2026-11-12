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

    public function meterWarning(array $company, array $meter, array $summary, string $role): bool
    {
        $recipient = $role === 'client' ? $company['contact_email'] : (string) \App\Core\Config::get('admin_email');
        $link = url($role === 'client' ? '/aftale' : '/admin/kunder/' . $company['id'] . '/maalere');
        ob_start();
        require APP_ROOT . '/app/Views/emails/meter-warning.php';
        $body = (string) ob_get_clean();
        return (new Mailer())->send($recipient, 'Forbrug på ' . $meter['name'] . ' · ' . $company['name'], $body);
    }

    public function postEvent(array $event): bool
    {
        $labels=['awaiting_approval'=>'Et opslag er klar til din godkendelse','approved'=>'Kunden har godkendt et opslag','changes_requested'=>'Kunden ønsker en ændring','auto_approved'=>'Et opslag er automatisk godkendt'];
        $link=url($event['event']==='awaiting_approval'?'/contentplan/opslag/'.$event['post_id']:'/admin/kunder/'.$event['company_id'].'/contentplan/'.$event['post_id']);
        $body="Hej,\n\n".$labels[$event['event']].":\n".$event['post_title']."\n\nSe opslaget og den aktuelle status her:\n".$link."\n\nVenlig hilsen\nEmma\nMA Design & Marketing\n";
        return (new Mailer())->send($event['recipient_email'],$labels[$event['event']],$body);
    }
    public function messageEvent(array $event): bool
    {
        $link=url($event['recipient_role']==='admin'?'/admin/beskeder/'.$event['company_id']:'/kontakt');
        $body="Hej,\n\nDu har fået en ny besked i kundeportalen for ".$event['company_name'].".\n\nLæs og besvar beskeden her:\n".$link."\n\nVenlig hilsen\nEmma\nMA Design & Marketing\n";
        return (new Mailer())->send($event['recipient_email'],'Ny besked i kundeportalen',$body);
    }
}
