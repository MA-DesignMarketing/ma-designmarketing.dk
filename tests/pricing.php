<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require dirname(__DIR__).'/private/calculator.php';
require dirname(__DIR__).'/private/Inquiry.php';
define('APP_ROOT',dirname(__DIR__).'/kundeportal');
require APP_ROOT.'/app/Core/Config.php';require APP_ROOT.'/app/Services/InquiryPricing.php';require APP_ROOT.'/app/Services/LeadValidation.php';
use Website\Pricing;
use App\Services\InquiryPricing;
App\Core\Config::load(['base_url'=>'http://localhost:8000','session_secure'=>false]);
$checks=0;$check=static function(bool $condition,string $label)use(&$checks):void{if(!$condition){throw new RuntimeException($label);}$checks++;};
$cfg=Pricing::config();$check($cfg===InquiryPricing::config(),'Prislisterne er ens');$check(Pricing::postcodes()===InquiryPricing::postcodes(),'Postnumre er ens');$check(count(Pricing::postcodes())===1089,'Komplet lokalt postnummerudtræk');
foreach($cfg['social-media']['posts'] as $posts){foreach($cfg['social-media']['stories'] as $stories){foreach($cfg['social-media']['content'] as $content=>$choice){$d=['posts_per_month'=>$posts,'stories_per_month'=>$stories,'content_option'=>$content];$a=Pricing::estimate('social-media',$d);$check($a===InquiryPricing::estimate('social-media',$d),'Samme social-pris i begge projekter');$check($a['estimated_price']===$posts*325+$stories*200+($content==='maanedlig'?3000:0),'Oprindelige social-priser');}}}
foreach($cfg['content-creation'] as $hours=>$price){foreach(['4652','4600','2100','8000','9990'] as $zip){$d=['hours'=>$hours,'postal_code'=>$zip];$a=Pricing::estimate('content-creation',$d);$check($a===InquiryPricing::estimate('content-creation',$d),'Samme shoot og transport');$check($a['estimated_price']===$price+$a['transport_price'],'Shoot og transport lægges sammen');}}
foreach($cfg['grafisk-design'] as $hours=>$price){$a=Pricing::estimate('grafisk-design',['hours'=>$hours]);$check($a===InquiryPricing::estimate('grafisk-design',['hours'=>$hours]),'Samme grafiske pakke');$check($a['estimated_price']===$price,'Klippekortpris');}
$check(Pricing::transport('4652',$cfg['transport'])===['transport_km'=>0,'transport_price'=>0],'Samme postnummer er gratis');
foreach([19=>250,20=>250,21=>500,40=>500,41=>750] as $km=>$price){$coordinates=['4652'=>['lat'=>0,'lon'=>0],'9999'=>['lat'=>rad2deg($km/(6371*2.6)),'lon'=>0]];$trip=Pricing::transport('9999',$cfg['transport'],$coordinates);$check($trip['transport_km']===$km&&$trip['transport_price']===$price,'Påbegyndt 20 km ved '.$km);}
foreach([['invalid',[]],['content-creation',['hours'=>2,'postal_code'=>'0000']],['content-creation',['hours'=>2,'postal_code'=>4652]],['content-creation',['hours'=>7,'postal_code'=>'4652']],['grafisk-design',['hours'=>6]],['grafisk-design',['hours'=>5.0]],['social-media',['posts_per_month'=>100,'stories_per_month'=>20,'content_option'=>'selv']]] as [$service,$d]){try{Pricing::estimate($service,$d);throw new RuntimeException('Ugyldigt input accepteret');}catch(DomainException){$checks++;}}
$contact=['navn'=>'Test','virksomhed'=>'Testfirma','email'=>'test@example.test','samtykke'=>'on'];
foreach([['social-media',['opslag'=>'2','stories'=>'2','shoot'=>'selv'],7900],['content-creation',['shoot_hours'=>'2','postal_code'=>'4652'],3500],['grafisk-design',['design_hours'=>'20'],10800]] as [$service,$fields,$price]){
 [$data,$errors]=Website\Inquiry::validate($contact+$fields+['service'=>$service,'vist_pris'=>(string)$price]);$check(!$errors&&$data['pris']===$price,'Website validerer '.$service);
 $message=Website\Inquiry::message($data);$check(str_contains($message['text'],Pricing::SERVICES[$service]),'Fallback-mail med service');
 $payload=['service'=>$service,'source'=>'prisberegner','request_id'=>str_repeat('a',64),'company_name'=>'Test','contact_name'=>'Test','email'=>'test@example.test','consent'=>true,'details'=>$data['details'],'estimated_price'=>1,'transport_price'=>1,'transport_km'=>1];
 [$server,$errors]=App\Services\LeadValidation::input($payload);$check(!$errors&&$server['estimated_price']===$price,'Portal genberegner '.$service);
 [$bad,$errors]=Website\Inquiry::validate($contact+$fields+['service'=>$service,'vist_pris'=>'1']);$check(isset($errors['vist_pris']),'Manipuleret vist pris afvises');
}
[$data,$errors]=Website\Inquiry::validate($contact+['service'=>'content-creation','shoot_hours'=>'2','postal_code'=>'0000','vist_pris'=>'3500']);$check(isset($errors['postal_code']),'Ukendt postnummer må ikke indsendes');
$check(str_contains(Pricing::rows(Pricing::estimate('content-creation',['hours'=>2,'postal_code'=>'4652']))['Transportbemærkning'],'bro- eller færgeafgift'),'Transportnotat');
echo $checks." pris-, validerings- og transporttjek bestået.\n";
