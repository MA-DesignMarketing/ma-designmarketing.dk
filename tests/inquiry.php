<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require dirname(__DIR__).'/private/calculator.php';
require dirname(__DIR__).'/private/Inquiry.php';
require dirname(__DIR__).'/private/RequestSecurity.php';
use Website\Inquiry;
$count=0;
function verifyInquiry(bool $ok,string $message):void{global $count;if(!$ok){throw new RuntimeException($message);} $count++;}
$input=['navn'=>'Ægir & Emma','virksomhed'=>'<b>A&B</b>','email'=>'kunde@example.test','telefon'=>'+45 1234 5678','profil'=>'@firma','besked'=>"Hej <script>alert(1)</script>\nNy linje",'opslag'=>'2','stories'=>'2','shoot'=>'selv','samtykke'=>'on','vist_pris'=>'7900'];
[$data,$errors]=Inquiry::validate($input);verifyInquiry(!$errors&&$data['pris']===7900,'Eksisterende standardpris og felter');
foreach($opslagValg as $oi=>$o){foreach($storyValg as $si=>$s){foreach($shootValg as $shoot=>$option){$expected=$o*325+$s*200+($shoot==='maanedlig'?3000:0);[$d,$e]=Inquiry::validate(array_replace($input,['opslag'=>(string)$oi,'stories'=>(string)$si,'shoot'=>$shoot,'vist_pris'=>(string)$expected]));verifyInquiry(!$e&&$d['pris']===$expected,'Samme pris for alle kombinationer');}}}
foreach(['navn'=>"Emma\r\nBcc: spam@example.test",'email'=>"kunde@example.test\n",'telefon'=>"123\r456",'virksomhed'=>"Firma\nNavn",'profil'=>"@firma\r",'opslag'=>'1.5','stories'=>'-1','shoot'=>'invalid','vist_pris'=>'1','samtykke'=>''] as $key=>$value){[$d,$e]=Inquiry::validate(array_replace($input,[$key=>$value]));verifyInquiry(isset($e[$key]),'Afviser ugyldigt '.$key);}
foreach(['navn','email','opslag','stories','shoot','besked'] as $key){[$d,$e]=Inquiry::validate(array_replace($input,[$key=>['array']]));verifyInquiry(isset($e[$key]),'Afviser arrays i '.$key);}
[$d,$e]=Inquiry::validate(array_replace($input,['besked'=>str_repeat('æ',5001)]));verifyInquiry(isset($e['besked']),'Længdegrænse er tegn, ikke bytes');
$mail=Inquiry::message($data,new DateTimeImmutable('2026-11-12 12:00:00 UTC'));
verifyInquiry(!str_contains($mail['html'],'<script>')&&str_contains($mail['html'],'&lt;script&gt;')&&str_contains($mail['html'],'&lt;b&gt;A&amp;B&lt;/b&gt;'),'HTML escapes alt brugerinput');
verifyInquiry(str_contains($mail['text'],'<script>')&&str_contains($mail['text'],'7.900 kr.')&&str_contains($mail['html'],'Vejledende pris vist til kunden'),'Tekstalternativ og vist pris');
verifyInquiry($mail['subject']==='Ny forespørgsel: Social Media Management – <b>A&B</b> – ca. 7.900 kr.'&&str_contains($mail['text'],'13:00:00 CET'),'Dansk emne og lokal tid');
$_SESSION=['inquiry_token'=>str_repeat('a',64)];
$form=Website\RequestSecurity::newForm();
verifyInquiry(Website\RequestSecurity::remainingWait(['_form_id'=>$form])>0,'Ny formular kræver tre sekunder');
$_SESSION['inquiry_forms'][$form]=microtime(true)-3.1;
verifyInquiry(Website\RequestSecurity::remainingWait(['_form_id'=>$form])===0,'Moden formular accepteres');
$second=Website\RequestSecurity::newForm();
verifyInquiry(Website\RequestSecurity::remainingWait(['_form_id'=>$second])>0&&Website\RequestSecurity::remainingWait(['_form_id'=>$form])===0,'Faner har separate starttidspunkter');
verifyInquiry(Website\RequestSecurity::remainingWait(['_form_id'=>'tampered'])===null,'Ugyldigt formular-id afvises');
verifyInquiry(Website\RequestSecurity::valid(['_token'=>str_repeat('a',64)])&&!Website\RequestSecurity::valid(['_token'=>'bad']),'CSRF-token kontrolleres');
for($i=0;$i<25;$i++){Website\RequestSecurity::newForm();}
verifyInquiry(count($_SESSION['inquiry_forms'])===20&&Website\RequestSecurity::RATE_WINDOW===3600,'Begrænset formularmetadata og rate-vindue på én time');
echo $count." prisberegner- og mailtjek bestået.\n";
