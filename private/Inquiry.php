<?php
declare(strict_types=1);
namespace Website;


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
        $data['service']=is_string($input['service']??null)?$input['service']:'social-media';
        if(!isset(Pricing::SERVICES[$data['service']])){$errors['service']='Vælg en service fra listen.';$data['service']='social-media';}
        $data['opslag']=2;$data['stories']=2;$data['shoot']='selv';
        $data['shoot_hours']='2';$data['design_hours']='5';$data['postal_code']=is_string($input['postal_code']??null)?trim($input['postal_code']):'';
        $choices=[];
        if($data['service']==='social-media'){
            foreach(['opslag'=>$opslagValg,'stories'=>$storyValg] as $key=>$options){
                $raw=$input[$key]??null;
                if(!is_string($raw)||!preg_match('/^(0|[1-9][0-9]?)$/D',$raw)||!array_key_exists((int)$raw,$options)){$errors[$key]='Vælg et gyldigt heltal med beregnerens skyder.';}
                else{$data[$key]=(int)$raw;}
            }
            $data['shoot']=is_string($input['shoot']??null)?$input['shoot']:'';
            if(!array_key_exists($data['shoot'],$shootValg)){$errors['shoot']='Vælg, hvordan billeder og video leveres.';$data['shoot']='selv';}
            $choices=['posts_per_month'=>$opslagValg[$data['opslag']],'stories_per_month'=>$storyValg[$data['stories']],'content_option'=>$data['shoot']];
        }else{
            $key=$data['service']==='content-creation'?'shoot_hours':'design_hours';$raw=$input[$key]??null;
            $data[$key]=is_string($raw)?$raw:'';
            $hours=is_string($raw)&&preg_match('/^[0-9]{1,2}$/D',$raw)?(int)$raw:null;
            $choices=['hours'=>$hours];if($data['service']==='content-creation'){$choices['postal_code']=$data['postal_code'];}
        }
        try{$quote=Pricing::estimate($data['service'],$choices);$data=array_replace($data,$quote);$data['postal_code']=$quote['postal_code']??'';$data['pris']=$quote['estimated_price'];}
        catch(\DomainException $error){$field=$data['service']==='content-creation'&&isset(Pricing::config()['content-creation'][$choices['hours']??0])?'postal_code':($data['service']==='content-creation'?'shoot_hours':'design_hours');$errors[$field]=$error->getMessage();$data['pris']=0;}
        $data['samtykke']=in_array($input['samtykke']??null,['on','1'],true);
        if(!$data['samtykke']){$errors['samtykke']='Sæt flueben, så jeg må kontakte dig om din forespørgsel.';}
        $shown=$input['vist_pris']??null;
        if(!isset($errors['postal_code'])&&(!is_string($shown)||!preg_match('/^[0-9]{1,6}$/D',$shown)||(int)$shown!==$data['pris'])){$errors['vist_pris']='Prisen er ændret. Kontrollér beregnerens valg og pris, og prøv igen.';}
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
            'Tidspunkt for afsendelse'=>$now->format('d.m.Y \k\l. H:i:s T'),
        ];
        $rows+=Pricing::rows($data);
        $rows['Vejledende pris vist til kunden']=$rows['Estimeret pris ekskl. moms'];unset($rows['Estimeret pris ekskl. moms']);
        $html='<!doctype html><html lang="da"><meta charset="UTF-8"><body style="font-family:Montserrat,Arial,sans-serif;color:#332620;background:#FFF8F3;padding:24px"><h1 style="font-family:Georgia,serif;font-weight:400">Ny forespørgsel fra prisberegneren</h1><table style="border-collapse:collapse;background:white;width:100%;max-width:760px">';
        $plain="Ny forespørgsel fra prisberegneren\n\n";
        foreach($rows as $label=>$value){$value=(string)$value;
            $html.='<tr><th scope="row" style="text-align:left;vertical-align:top;padding:12px;border-bottom:1px solid #FEA77A">'.\e($label).'</th><td style="padding:12px;border-bottom:1px solid #FEA77A">'.nl2br(\e($value),false).'</td></tr>';
            $plain.=$label.': '.$value."\n\n";
        }
        return ['subject'=>'Ny forespørgsel: '.Pricing::SERVICES[$data['service']].' – '.$data['virksomhed'].' – ca. '.number_format($data['pris'],0,',','.').' kr.','html'=>$html.'</table></body></html>','text'=>$plain];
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
            try{PortalClient::send($data,(string)$input['_form_id']);}
            catch(\Throwable $error){
                // Log kun fejltype/status, aldrig nøgle, persondata eller svarindhold.
                $reason=$error instanceof \RuntimeException?$error->getMessage():get_class($error);
                error_log('[prisberegner] Portal fejlede; fallback bruges: '.$reason);
                NativeMail::send($data);
            }
            return [200,['success'=>true,'message'=>self::SUCCESS]];
        }catch(\Throwable $error){
            // Ingen adgangskoder, kontaktoplysninger eller formularindhold i loggen.
            $reason=$error instanceof \RuntimeException&&in_array($error->getMessage(),['rate_storage_unavailable','fallback_mail_failed'],true)?$error->getMessage():get_class($error);
            error_log('[prisberegner] '.gmdate('c').' '.$reason);
            return [503,['success'=>false,'message'=>self::FAILURE]];
        }
    }

}
