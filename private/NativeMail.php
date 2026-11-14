<?php
declare(strict_types=1);
namespace Website;

final class NativeMail
{
    public static function send(array $data): void
    {
        $sender='info@ma-designmarketing.dk';$message=Inquiry::message($data);$boundary='ma_'.bin2hex(random_bytes(16));
        $subject='=?UTF-8?B?'.base64_encode($message['subject']).'?=';
        $headers='From: MA Design & Marketing <'.$sender.">\r\nReply-To: ".$data['email']."\r\nMIME-Version: 1.0\r\nContent-Type: multipart/alternative; boundary=\"".$boundary.'"';
        $body='';
        foreach(['plain'=>$message['text'],'html'=>$message['html']] as $type=>$content){$body.='--'.$boundary."\r\nContent-Type: text/".$type."; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n".chunk_split(base64_encode($content),76,"\r\n");}
        $body.='--'.$boundary."--\r\n";
        try{$mode=PortalClient::settings()['mail_mode']??'mail';}catch(\Throwable){$mode=PHP_SAPI==='cli-server'?'log':'mail';}
        if($mode==='log'){
            $dir=dirname(__DIR__).'/storage/logs';if(!is_dir($dir)){mkdir($dir,0700,true);}
            $path=$dir.'/website-mail.eml';$sent=file_put_contents($path,'Date: '.gmdate(DATE_RFC2822)."\r\nTo: ".$sender."\r\nSubject: ".$subject."\r\n".$headers."\r\n\r\n".$body."\r\n",FILE_APPEND|LOCK_EX)!==false;
            if($sent){chmod($path,0600);}
        }else{$sent=mail($sender,$subject,$body,$headers,'-f'.$sender);}
        if(!$sent){throw new \RuntimeException('fallback_mail_failed');}
    }
}
