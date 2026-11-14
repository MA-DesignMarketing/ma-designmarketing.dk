<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
define('APP_ROOT',dirname(__DIR__));
require APP_ROOT.'/app/autoload.php';
use App\Services\BrandBook;
$checks=0;
$check=static function(bool $value,string $label)use(&$checks):void{if(!$value){throw new RuntimeException($label);}$checks++;};
$check(BrandBook::hex('#fa7')==='#FFAA77','Kort HEX normaliseres');
$check(BrandBook::hex(' #fea77a ')==='#FEA77A','HEX bliver store bogstaver');
foreach(['red','#12345','#GGGGGG','url(javascript:1)'] as $bad){try{BrandBook::hex($bad);throw new RuntimeException('Ugyldig farve accepteret');}catch(DomainException){$checks++;}}
foreach(['javascript:alert(1)','data:text/html,x','//example.com','ftp://example.com',"https://example.com\r\nx"] as $bad){try{BrandBook::link($bad);throw new RuntimeException('Ugyldigt link accepteret');}catch(DomainException){$checks++;}}
$check(BrandBook::link('https://drive.google.com/drive/folders/demo')==='https://drive.google.com/drive/folders/demo','Gyldigt Drive-link');
$check(count(BrandBook::audienceKeys())===13,'Samme 13 felter til målgruppe og personas');
$check(BrandBook::details('ugyldig')===[],'Ældre tomme detaljefelter tåles');
$check(BrandBook::text(' <script>test</script> ')==='<script>test</script>','Tekst bevares og escapes ved visning');
foreach(["bad\x00",str_repeat('x',20)] as $bad){try{BrandBook::text($bad,10);throw new RuntimeException('Ugyldig tekst accepteret');}catch(DomainException){$checks++;}}
echo $checks." brandbog-valideringstjek bestået.\n";
