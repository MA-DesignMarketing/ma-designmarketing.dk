<?php
declare(strict_types=1);
namespace Website;

use PHPMailer\PHPMailer\PHPMailer;

final class Inquiry
{
    public const SUCCESS='Tak! Din forespørgsel er sendt. Jeg vender tilbage hurtigst muligt.';
    public const FAILURE='Din forespørgsel kunne ikke sendes lige nu. Prøv igen, eller skriv til info@ma-designmarketing.dk.';
    public const LIMITS=['navn'=>180,'virksomhed'=>180,'email'=>254,'telefon'=>50,'profil'=>500,'besked'=>5000];

    public static function validate(array $input): array
    {
        global $opslagValg,$storyValg,$shootValg,$prisOpslag,$prisStory;
        $data=[];$errors=[];
        foreach(self::LIMITS as $key=>$max){
            $raw=$input[$key]??'';
            if(!is_string($raw)||preg_match('//u',$raw)!==1){$errors[$key]='Feltet indeholder ugyldig tekst.';$raw='';}
            // Afvis før trim, så linjeskift i mailheaders aldrig bliver skjult.
            if($key!=='besked'&&preg_match('/[\x00-\x1F\x7F\x{0085}\x{2028}\x{2029}]/u',$raw)){$errors[$key]='Skriv feltet på én linje uden kontroltegn.';}
            if($key==='besked'&&preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/',$raw)){$errors[$key]='Beskeden indeholder ugyldige kontroltegn.';}
            $value=trim(str_replace(["\r\n","\r"],"\n",$raw));
            if(preg_match_all('/./us',$value)>$max){$errors[$key]='Feltet må højst indeholde '.$max.' tegn.';}
            $data[$key]=$value;
        }
        if($data['navn']===''){$errors['navn']='Skriv dit navn.';}
        if($data['virksomhed']===''){$errors['virksomhed']='Skriv navnet på din virksomhed.';}
        if(!filter_var($data['email'],FILTER_VALIDATE_EMAIL)){$errors['email']='Skriv en gyldig mailadresse, fx navn@firma.dk.';}
        foreach(['opslag'=>$opslagValg,'stories'=>$storyValg] as $key=>$options){
            $raw=$input[$key]??null;
            if(!is_string($raw)||!preg_match('/^(0|[1-9][0-9]?)$/D',$raw)||!array_key_exists((int)$raw,$options)){$errors[$key]='Vælg et gyldigt heltal med beregnerens skyder.';$data[$key]=2;}
            else{$data[$key]=(int)$raw;}
        }
        $data['shoot']=is_string($input['shoot']??null)?$input['shoot']:'';
        if(!array_key_exists($data['shoot'],$shootValg)){$errors['shoot']='Vælg, hvordan billeder og video leveres.';$data['shoot']='selv';}
        $data['samtykke']=in_array($input['samtykke']??null,['on','1'],true);
        if(!$data['samtykke']){$errors['samtykke']='Sæt flueben, så jeg må kontakte dig om din forespørgsel.';}
        $data['pris']=\beregnPris($data['opslag'],$data['stories'],$data['shoot'],$opslagValg,$storyValg,$shootValg,$prisOpslag,$prisStory);
        $shown=$input['vist_pris']??null;
        if(!is_string($shown)||!preg_match('/^[0-9]{1,6}$/D',$shown)||(int)$shown!==$data['pris']){$errors['vist_pris']='Prisen er ændret. Kontrollér beregnerens valg og pris, og prøv igen.';}
        return [$data,$errors];
    }

    public static function message(array $data, ?\DateTimeImmutable $now=null): array
    {
        global $opslagValg,$storyValg,$shootValg;
        $now=($now??new \DateTimeImmutable())->setTimezone(new \DateTimeZone('Europe/Copenhagen'));
        $rows=[
            'Navn'=>$data['navn'],'Virksomhed'=>$data['virksomhed'],'E-mail'=>$data['email'],
            'Telefon'=>$data['telefon']?:'Ikke oplyst','Hjemmeside eller Instagram-profil'=>$data['profil']?:'Ikke oplyst',
            'Besked'=>$data['besked']?:'Ingen besked',
            'Opslag pr. måned'=>(string)$opslagValg[$data['opslag']],
            'Stories pr. måned'=>(string)$storyValg[$data['stories']],
            'Billeder og video'=>$shootValg[$data['shoot']]['label'],
            'Vejledende pris vist til kunden'=>\kr($data['pris']).' pr. måned ekskl. moms',
            'Tidspunkt for afsendelse'=>$now->format('d.m.Y \k\l. H:i:s T'),
        ];
        if($data['shoot']==='tilkoeb'){$rows['Bemærkning']='Shoots efter behov aftales og prissættes separat.';}
        $html='<!doctype html><html lang="da"><meta charset="UTF-8"><body style="font-family:Montserrat,Arial,sans-serif;color:#332620;background:#FFF8F3;padding:24px"><h1 style="font-family:Georgia,serif;font-weight:400">Ny forespørgsel fra prisberegneren</h1><table style="border-collapse:collapse;background:white;width:100%;max-width:760px">';
        $plain="Ny forespørgsel fra prisberegneren\n\n";
        foreach($rows as $label=>$value){
            $html.='<tr><th scope="row" style="text-align:left;vertical-align:top;padding:12px;border-bottom:1px solid #FEA77A">'.\e($label).'</th><td style="padding:12px;border-bottom:1px solid #FEA77A">'.nl2br(\e($value),false).'</td></tr>';
            $plain.=$label.': '.$value."\n\n";
        }
        return ['subject'=>'Ny forespørgsel fra prisberegneren – '.$data['navn'],'html'=>$html.'</table></body></html>','text'=>$plain];
    }

    public static function submit(array $input): array
    {
        if(!RequestSecurity::valid($input)){return [403,['success'=>false,'message'=>'Siden skal genindlæses, før du sender. Prøv igen, eller skriv til info@ma-designmarketing.dk.']];}
        if(!empty($input['website'])){return [200,['success'=>true,'message'=>self::SUCCESS]];}
        $wait=RequestSecurity::remainingWait($input);
        if($wait===null){return [403,['success'=>false,'message'=>'Genindlæs siden, og prøv igen. Du kan også skrive til info@ma-designmarketing.dk.']];}
        if($wait>0){return [429,['success'=>false,'message'=>'Vent venligst et øjeblik, og prøv igen. Formularen kan sendes efter cirka tre sekunder.','retry_after'=>$wait]];}
        [$data,$errors]=self::validate($input);
        if($errors){return [422,['success'=>false,'message'=>'Kontrollér de markerede felter og prøv igen. Du kan også skrive til info@ma-designmarketing.dk.','errors'=>$errors],$data];}
        try{
            if(!RequestSecurity::allowAttempt()){return [429,['success'=>false,'message'=>'Der kan højst sendes fem forespørgsler pr. time. Prøv igen senere, eller skriv til info@ma-designmarketing.dk.']];}
            self::send($data);
            return [200,['success'=>true,'message'=>self::SUCCESS]];
        }catch(\Throwable $error){
            // Ingen adgangskoder, kontaktoplysninger eller formularindhold i loggen.
            $reason=$error instanceof \RuntimeException&&in_array($error->getMessage(),['configuration_missing','configuration_incomplete','rate_storage_unavailable'],true)?$error->getMessage():get_class($error);
            error_log('[prisberegner] '.gmdate('c').' '.$reason);
            return [503,['success'=>false,'message'=>self::FAILURE]];
        }
    }

    private static function send(array $data): void
    {
        $path=__DIR__.'/config.php';
        if(!is_file($path)){throw new \RuntimeException('configuration_missing');}
        $config=require $path;$smtp=$config['smtp']??[];
        if(!is_string($smtp['host']??null)||!is_int($smtp['port']??null)||!is_string($smtp['username']??null)||!is_string($smtp['password']??null)||$smtp['password']===''||$smtp['username']===''){
            throw new \RuntimeException('configuration_incomplete');
        }
        require_once __DIR__.'/vendor/phpmailer/src/Exception.php';
        require_once __DIR__.'/vendor/phpmailer/src/SMTP.php';
        require_once __DIR__.'/vendor/phpmailer/src/PHPMailer.php';
        $mail=new PHPMailer(true);
        $mail->isSMTP();$mail->Host=$smtp['host'];$mail->Port=$smtp['port'];
        $mail->SMTPAuth=true;$mail->Username=$smtp['username'];$mail->Password=$smtp['password'];
        $mail->SMTPSecure=PHPMailer::ENCRYPTION_SMTPS;$mail->SMTPDebug=0;$mail->Timeout=15;$mail->getSMTPInstance()->Timelimit=15;
        $mail->CharSet='UTF-8';$mail->Encoding='base64';$mail->XMailer='';
        $mail->setFrom('info@ma-designmarketing.dk','MA Design & Marketing');
        $mail->addAddress('info@ma-designmarketing.dk');$mail->addReplyTo($data['email'],$data['navn']);
        $message=self::message($data);$mail->Subject=$message['subject'];$mail->isHTML(true);$mail->Body=$message['html'];$mail->AltBody=$message['text'];
        try{$mail->send();}
        catch(\Throwable $error){
            $details=$mail->getSMTPInstance()->getError();
            error_log('[prisberegner] SMTP-kode '.(int)($details['smtp_code']??0));
            throw $error;
        }
    }
}
