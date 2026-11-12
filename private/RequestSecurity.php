<?php
declare(strict_types=1);
namespace Website;

final class RequestSecurity
{
    public const RATE_WINDOW = 3600;
    public const MIN_FORM_SECONDS = 3;
    public static function start(): void
    {
        if(session_status()===PHP_SESSION_ACTIVE){return;}
        session_name('MA_INQUIRY');
        session_start([
            'use_strict_mode'=>1,'use_only_cookies'=>1,'cookie_httponly'=>1,
            'cookie_secure'=>(!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off'),
            'cookie_samesite'=>'Lax','cookie_path'=>'/',
        ]);
        if(!isset($_SESSION['inquiry_token'])){$_SESSION['inquiry_token']=bin2hex(random_bytes(32));}
    }

    public static function token(): string
    {
        return $_SESSION['inquiry_token'];
    }

    public static function valid(array $input): bool
    {
        return ($_SERVER['HTTP_SEC_FETCH_SITE']??'')!=='cross-site'
            && isset($input['_token']) && is_string($input['_token'])
            && hash_equals(self::token(),$input['_token']);
    }

    public static function newForm(): string
    {
        // Ét serverregistreret tidspunkt pr. side, så flere faner virker uafhængigt.
        $now=microtime(true);
        $forms=array_filter($_SESSION['inquiry_forms']??[],static fn($t):bool=>is_numeric($t)&&$t>$now-86400);
        $forms=array_slice($forms,-19,null,true);
        $id=bin2hex(random_bytes(16));$forms[$id]=$now;
        $_SESSION['inquiry_forms']=$forms;
        return $id;
    }

    public static function remainingWait(array $input): ?int
    {
        $id=$input['_form_id']??null;
        if(!is_string($id)||!preg_match('/^[a-f0-9]{32}$/D',$id)){return null;}
        $issued=$_SESSION['inquiry_forms'][$id]??null;$now=microtime(true);
        if(!is_numeric($issued)||$issued>$now||$issued<$now-86400){return null;}
        return max(0,(int)ceil(self::MIN_FORM_SECONDS-($now-$issued)));
    }

    public static function allowAttempt(): bool
    {
        // Fil-lås gør begrænsningen fælles for samtidige requests og nye sessioner.
        $path=__DIR__.'/storage/rate-'.hash('sha256',(string)($_SERVER['REMOTE_ADDR']??'unknown')).'.json';
        $file=fopen($path,'c+');
        if(!$file||!flock($file,LOCK_EX)){throw new \RuntimeException('rate_storage_unavailable');}
        try{
            $times=json_decode(stream_get_contents($file)?:'[]',true);
            $times=is_array($times)?array_values(array_filter($times,static fn($t):bool=>is_int($t)&&$t>time()-self::RATE_WINDOW)):[];
            if(count($times)>=5){return false;}
            $times[]=time();rewind($file);ftruncate($file,0);
            if(fwrite($file,json_encode($times,JSON_THROW_ON_ERROR))===false){throw new \RuntimeException('rate_storage_unavailable');}
            return true;
        }finally{flock($file,LOCK_UN);fclose($file);}
    }
}
