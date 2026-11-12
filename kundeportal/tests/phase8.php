<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require dirname(__DIR__).'/app/bootstrap.php';
use App\Core\{Auth,Config,Database,Session};
use App\Models\{CompanyModule,Message,MessageNotification,User};
use App\Services\MessageService;
if(!str_contains(strtolower(Config::get('database')['name']),'test')){throw new RuntimeException('Kun isoleret testdatabase.');}
Session::start();$checks=0;
function check(bool $ok,string $label):void{global $checks;if(!$ok){throw new RuntimeException($label);}$checks++;}
function rejected(callable $fn,string $label):void{try{$fn();}catch(DomainException){check(true,$label);return;}check(false,$label);}
$db=Database::connection();$sent=[];$ids=[];
$service=new MessageService(function(array $event)use(&$sent):bool{$sent[]=$event;return true;});
$client=(new User())->find(2);$admin=(new User())->find(1);
try{
 Auth::login($client);
 rejected(fn()=>$service->send(2,'Fremmed kunde',bin2hex(random_bytes(32))),'Dataisolation i service');
 rejected(fn()=>$service->send(1,' ',bin2hex(random_bytes(32))),'Tom besked');
 rejected(fn()=>$service->send(1,str_repeat('a',65536),bin2hex(random_bytes(32))),'For lang besked');
 rejected(fn()=>$service->send(1,"\xff",bin2hex(random_bytes(32))),'Ugyldig UTF-8');
 rejected(fn()=>$service->send(1,'Test','bad'),'Ugyldig formularnøgle');
 $key=bin2hex(random_bytes(32));$id=$service->send(1,'Kundebesked <b>tekst</b>',$key);$ids[]=$id;
 check(count($sent)===1&&$sent[0]['recipient_role']==='admin','Notifikation til admin');
 check($sent[0]['recipient_email']===Config::get('admin_email'),'Aktuel adminadresse');
 $again=$service->send(1,'Kundebesked <b>tekst</b>',$key);
 check($again===$id&&count($sent)===1,'Genindsendelse giver ikke dobbelt besked/mail');
 $page=(new Message())->page(1);check(in_array($id,array_column($page['messages'],'id')),'Besked i egen tråd');
 check(!in_array($id,array_column((new Message())->page(2)['messages'],'id')),'Ikke i anden kundes tråd');
 $before=(new Message())->unreadForAdmin();(new Message())->markRead(2,'admin',[$id]);
 check((new Message())->unreadForAdmin()===$before,'Læsning hos forkert kunde ændrer intet');
 (new Message())->markRead(1,'admin',[$id]);check((new Message())->unreadForAdmin()===$before-1,'Synlig indgående besked markeres læst');
 Auth::login($admin);$id2=$service->send(1,'Svar fra Emma',bin2hex(random_bytes(32)));$ids[]=$id2;
 check(count($sent)===2&&$sent[1]['recipient_role']==='client','Notifikation til kunde');
 check($sent[1]['recipient_email']==='kunde1@example.test','Kundens kontaktadresse');
 $unread=(new Message())->unreadForClient(1);
 (new Message())->markRead(1,'client',[$id2]);check((new Message())->unreadForClient(1)===$unread-1,'Kundens læsestatus');
 $_SESSION['preview_company_id']=1;
 rejected(fn()=>$service->send(1,'Preview',bin2hex(random_bytes(32))),'Preview kan ikke sende');
 $service->flush();check(count($sent)===2,'Preview sender ikke mails');unset($_SESSION['preview_company_id']);
 (new CompanyModule())->replace(1,['agreement']);
 rejected(fn()=>$service->send(1,'Modul fra',bin2hex(random_bytes(32))),'Deaktiveret kontakt afvises');
 (new CompanyModule())->replace(1,array_keys(App\Models\CompanyModule::LABELS));
 $failed=new MessageService(static fn(array $event):bool=>false);
 $id3=$failed->send(1,'Mail kan forsøges igen',bin2hex(random_bytes(32)));$ids[]=$id3;
 $q=$db->prepare('SELECT sent_at,last_attempt_at FROM message_notifications WHERE message_id=:id');$q->execute(['id'=>$id3]);$row=$q->fetch();
 check($row['sent_at']===null&&$row['last_attempt_at']!==null,'Mailfejl bevarer besked og kø');
 $service->flush(1);check(count($sent)===2,'Retry venter 15 minutter');
 $q=$db->prepare('UPDATE message_notifications SET last_attempt_at=UTC_TIMESTAMP()-INTERVAL 16 MINUTE WHERE message_id=:id');$q->execute(['id'=>$id3]);
 $service->flush(1);check(count($sent)===3,'Mail forsøges igen efter interval');
 $service->flush(1);check(count($sent)===3,'Afsendt notifikation gentages ikke');
 $q=$db->prepare('INSERT INTO messages(company_id,user_id,body) VALUES (1,1,:body)');
 for($i=0;$i<55;$i++){$q->execute(['body'=>'Sideinddeling '.$i]);$ids[]=(int)$db->lastInsertId();}
 $page=(new Message())->page(1);check(count($page['messages'])===50&&$page['older'],'50 beskeder og link til ældre');
 $pageIds=array_column($page['messages'],'id');$sorted=$pageIds;sort($sorted);check($sorted===$pageIds,'Ældste øverst, nyeste nederst');
 $older=(new Message())->page(1,(int)$pageIds[0]);check(max(array_column($older['messages'],'id'))<(int)$pageIds[0],'Pagination uden overlap');
 $beforeCount=(new Message())->unreadForClient(1);(new Message())->markRead(1,'client',$pageIds);
 check((new Message())->unreadForClient(1)===$beforeCount-50,'Kun viste beskeder markeres læst');
 echo "$checks fase 8-domænetjek bestået.\n";
}finally{
 (new CompanyModule())->replace(1,array_keys(App\Models\CompanyModule::LABELS));
 $q=$db->prepare('DELETE FROM messages WHERE id=:id');foreach($ids as $id){$q->execute(['id'=>$id]);}
}
