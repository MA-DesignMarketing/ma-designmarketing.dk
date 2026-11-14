<?php
declare(strict_types=1);
namespace Website;

final class PortalClient
{
    public static function settings(): array
    {
        $file=dirname(__DIR__).'/config/forespoergsel-config.php';
        if(!is_file($file)){throw new \RuntimeException('portal_config_missing');}
        $config=require $file;
        if(!is_array($config)){throw new \RuntimeException('portal_config_invalid');}return $config;
    }

    public static function send(array $data,string $formId): void
    {
        global $opslagValg,$storyValg;
        $config=self::settings();$url=parse_url((string)($config['portal_url']??''));
        $secret=$config['shared_secret']??'';
        if(!is_array($url)||!isset($url['host'])||isset($url['user'])||isset($url['pass'])||isset($url['query'])||isset($url['fragment'])
            ||!in_array($url['scheme']??'', ['http','https'],true)
            ||($url['scheme']==='http'&&!in_array($url['host'],['localhost','127.0.0.1','[::1]'],true))
            ||!is_string($secret)||strlen($secret)<32||strpbrk($secret,"\r\n")!==false){throw new \RuntimeException('portal_config_invalid');}
        $payload=['source'=>'social-media-management','company_name'=>$data['virksomhed'],'contact_name'=>$data['navn'],'email'=>$data['email'],'phone'=>$data['telefon'],'profile'=>$data['profil'],'message'=>$data['besked'],'posts_per_month'=>$opslagValg[$data['opslag']],'stories_per_month'=>$storyValg[$data['stories']],'content_option'=>$data['shoot'],'consent'=>$data['samtykke']];
        // Samme indsendelse kan gentages sikkert efter et afbrudt HTTP-svar.
        $payload['request_id']=hash_hmac('sha256',$formId.json_encode($payload,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),$secret);
        $curl=curl_init(rtrim($config['portal_url'],'/').'/api/forespoergsel');
        if($curl===false){throw new \RuntimeException('portal_connection_failed');}
        $timeout=$config['timeout']??5;
        if(!is_int($timeout)||$timeout<1||$timeout>5){throw new \RuntimeException('portal_timeout_invalid');}
        curl_setopt_array($curl,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>json_encode($payload,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),CURLOPT_HTTPHEADER=>['Content-Type: application/json','Accept: application/json','X-Portal-Secret: '.$secret],CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>min(2,$timeout),CURLOPT_TIMEOUT=>$timeout,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2]);
        if(defined('CURLOPT_PROTOCOLS_STR')){curl_setopt($curl,constant('CURLOPT_PROTOCOLS_STR'),'http,https');}
        else{curl_setopt($curl,CURLOPT_PROTOCOLS,CURLPROTO_HTTP|CURLPROTO_HTTPS);}
        $response=curl_exec($curl);$code=(int)curl_getinfo($curl,CURLINFO_RESPONSE_CODE);$error=curl_errno($curl);unset($curl);
        if($response===false||$error||$code<200||$code>=300){throw new \RuntimeException('portal_http_'.$code.'_curl_'.$error);}
        $result=json_decode($response,true);
        if(!is_array($result)||($result['success']??false)!==true||!is_int($result['id']??null)||$result['id']<1){throw new \RuntimeException('portal_response_invalid');}
    }
}
