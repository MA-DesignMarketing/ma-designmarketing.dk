<?php
declare(strict_types=1);
namespace App\Core;

final class Mailer
{
    public function send(string $recipient,string $subject,string $body,?string $replyTo=null): bool
    {
        $sender=(string)Config::get('mail_from');
        foreach(array_filter([$recipient,$sender,$replyTo],static fn($value):bool=>$value!==null) as $address){
            if(!filter_var($address,FILTER_VALIDATE_EMAIL)||strpbrk($address,"\r\n")!==false){throw new \InvalidArgumentException('Ugyldig mailadresse.');}
        }
        $headers='From: MA Design & Marketing <'.$sender.">\r\n"
            .($replyTo!==null?'Reply-To: '.$replyTo."\r\n":'')
            ."MIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: 8bit";
        $encoded='=?UTF-8?B?'.base64_encode($subject).'?=';
        $host=parse_url((string)Config::get('base_url'),PHP_URL_HOST);
        if(Config::get('mail_transport','mail')==='log'||in_array($host,['localhost','127.0.0.1','[::1]'],true)){
            $path=APP_ROOT.'/storage/logs/local-mail.eml';
            $content='Date: '.gmdate(DATE_RFC2822)."\r\nTo: ".$recipient."\r\nSubject: ".$encoded."\r\n".$headers."\r\n\r\n".$body."\r\n\r\n";
            $sent=file_put_contents($path,$content,FILE_APPEND|LOCK_EX)!==false;
            if($sent){chmod($path,0600);}
        }else{$sent=mail($recipient,$encoded,$body,$headers,'-f'.$sender);}
        if(!$sent){error_log('Mailafsendelse fejlede.');}return $sent;
    }
}
