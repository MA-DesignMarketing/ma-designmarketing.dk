<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require dirname(__DIR__).'/app/bootstrap.php';
use App\Core\Request;
use App\Services\CalendarFilters;
$checks=0;
function verifyFilter(bool $ok,string $label):void{global $checks;if(!$ok){throw new RuntimeException($label);} $checks++;}
$posts=[['company_id'=>1,'type'=>'reel','status'=>'awaiting_approval'],['company_id'=>1,'type'=>'story','status'=>'awaiting_approval'],['company_id'=>1,'type'=>'reel','status'=>'approved'],['company_id'=>2,'type'=>'reel','status'=>'awaiting_approval']];
$_GET=['format'=>'reel,story','status'=>'til_godkendelse'];$f=CalendarFilters::fromRequest(new Request(),[1]);
verifyFilter(count(array_filter($posts,[$f,'matches']))===2,'ELLER inden for format, OG på tværs af grupper');
$_GET=['format'=>'reel','status'=>'til_godkendelse'];$f=CalendarFilters::fromRequest(new Request(),[1]);$counts=$f->counts($posts,[1,2]);
verifyFilter(count(array_filter($posts,[$f,'matches']))===1,'Tre filtre kombineres');
verifyFilter($counts['kunder'][1]===1&&$counts['kunder'][2]===1&&$counts['kunder']['all']===2,'Kundeantal følger format og status');
verifyFilter($counts['format']['reel']===1&&$counts['format']['story']===1&&$counts['format']['all']===2,'Formatantal følger kunde og status');
verifyFilter($counts['status']['til_godkendelse']===1&&$counts['status']['godkendt']===1&&$counts['status']['all']===2,'Statusantal følger kunde og format');
verifyFilter($f->toggle('format','reel')===''&&$f->toggle('format','story')==='reel,story','Sidste fravalg og flervalg');
verifyFilter($f->query()===['kunder'=>'1','format'=>'reel','status'=>'til_godkendelse'],'URL-værdier');
foreach([['format'=>'bad'],['status'=>'bad'],['format'=>'reel,,story'],['status'=>'<script>']] as $query){$_GET=$query;try{CalendarFilters::fromRequest(new Request(),[]);throw new RuntimeException('Ugyldigt filter accepteret');}catch(DomainException){verifyFilter(true,'Ugyldigt filter afvises');}}
$_GET=[];$f=CalendarFilters::fromRequest(new Request(),[]);verifyFilter(count(array_filter($posts,[$f,'matches']))===4,'Ingen valg betyder Alle');
echo $checks." kombinerede filtertjek bestået.\n";
