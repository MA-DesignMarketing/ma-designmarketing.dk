<?php
declare(strict_types=1);
namespace App\Services;

final class InquiryPricing
{
    public const SERVICES=['social-media'=>'Social Media Management','content-creation'=>'Content Creation','grafisk-design'=>'Grafisk design'];
    public static function config(): array { return \App\Core\Config::get('calculator_pricing',require APP_ROOT.'/config/priser.php'); }
    public static function postcodes(): array
    {
        static $data=null;
        return $data??=json_decode(file_get_contents(APP_ROOT.'/database/data/postnumre.json'),true,512,JSON_THROW_ON_ERROR);
    }
    public static function transport(string $postcode,array $config,?array $coordinates=null): array
    {
        $coordinates??=self::postcodes();$origin=(string)$config['origin'];
        if(!isset($coordinates[$origin])){throw new \RuntimeException('Startpostnummeret mangler i datafilen.');}
        if(!isset($coordinates[$postcode])){throw new \DomainException('Vi kender ikke det postnummer. Transport aftales i tilbuddet.');}
        $a=$coordinates[$origin];$b=$coordinates[$postcode];
        $dLat=deg2rad($b['lat']-$a['lat']);$dLon=deg2rad($b['lon']-$a['lon']);
        $h=sin($dLat/2)**2+cos(deg2rad($a['lat']))*cos(deg2rad($b['lat']))*sin($dLon/2)**2;
        $distance=6371*2*asin(sqrt(min(1,max(0,$h))));
        $km=$postcode===$origin?0:(int)round($distance*$config['road_factor']*$config['return_factor']);
        return ['transport_km'=>$km,'transport_price'=>(int)(ceil($km/$config['step_km'])*$config['price_per_step'])];
    }
    public static function rows(array $quote): array
    {
        $details=is_array($quote['details']??null)?$quote['details']:json_decode($quote['details']??'{}',true,512,JSON_THROW_ON_ERROR);
        $service=$quote['service'];$price=static fn($n):string=>number_format((float)$n,0,',','.').' kr.';
        $rows=['Service'=>self::SERVICES[$service]];
        if($service==='social-media'){
            $rows+=['Opslag pr. måned'=>$details['posts_per_month'],'Stories pr. måned'=>$details['stories_per_month'],'Billeder og video'=>self::config()['social-media']['content'][$details['content_option']]['label']];
            if($details['content_option']==='tilkoeb'){$rows['Bemærkning']='Shoots efter behov aftales og prissættes separat.';}
        }elseif($service==='content-creation'){
            $rows+=['Aktivt shoot'=>$details['hours'].' timer','Efterbehandling'=>$details['hours'].' timer','Shoot-pakke'=>$price($quote['estimated_price']-$quote['transport_price']),'Postnummer'=>$quote['postal_code'],'Transport (ca. '.$quote['transport_km'].' km t/r)'=>$quote['transport_km']==0?'Inkluderet':$price($quote['transport_price']),'Transportbemærkning'=>'Husk evt. bro- eller færgeafgift på fakturaen.'];
        }else{$rows+=['Klippekort'=>$details['hours'].' timer','Timepris'=>$price($quote['estimated_price']/$details['hours']).' pr. time'];}
        $rows['Estimeret pris ekskl. moms']=$price($quote['estimated_price']).($service==='social-media'?' pr. måned':'');
        return $rows;
    }
    public static function estimate(string $service,array $details,?array $config=null): array
    {
        $config??=self::config();$result=['service'=>$service,'transport_km'=>null,'transport_price'=>null,'postal_code'=>null];
        if($service==='social-media'){
            $s=$config[$service];$posts=$details['posts_per_month']??null;$stories=$details['stories_per_month']??null;$content=$details['content_option']??null;
            if(!is_int($posts)||!in_array($posts,$s['posts'],true)||!is_int($stories)||!in_array($stories,$s['stories'],true)||!is_string($content)||!isset($s['content'][$content])){throw new \DomainException('Vælg gyldige antal opslag, stories og content fra beregneren.');}
            $result['details']=['posts_per_month'=>$posts,'stories_per_month'=>$stories,'content_option'=>$content];
            $result['estimated_price']=$posts*$s['post_price']+$stories*$s['story_price']+$s['content'][$content]['price'];
        }elseif(in_array($service,['content-creation','grafisk-design'],true)){
            $hours=$details['hours']??null;
            if(!is_int($hours)||!isset($config[$service][$hours])){throw new \DomainException('Vælg et gyldigt antal timer med skyderen.');}
            $result['details']=['hours'=>$hours];$result['estimated_price']=$config[$service][$hours];
            if($service==='content-creation'){
                $postal=$details['postal_code']??null;
                if(!is_string($postal)||!preg_match('/^[0-9]{4}$/D',$postal)){throw new \DomainException('Skriv shootets danske postnummer med fire cifre.');}
                $transport=self::transport($postal,$config['transport']);$result=array_replace($result,$transport);$result['postal_code']=$postal;$result['details']['postal_code']=$postal;
                $result['estimated_price']+=$transport['transport_price'];
            }
        }else{throw new \DomainException('Vælg en service fra listen.');}
        return $result;
    }
}
