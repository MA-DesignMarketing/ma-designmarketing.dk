<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require dirname(__DIR__).'/app/bootstrap.php';
if(!str_contains(strtolower(App\Core\Config::get('database')['name']),'test')||!str_starts_with(APP_ROOT,'/private/tmp/ma-portal-phase9-check/')){throw new RuntimeException('Kun fase 9-testdatabase.');}
if((new App\Models\User())->byEmail('empty@example.test')){throw new RuntimeException('Brug en frisk seed-database til browsertest.');}
$id=(new App\Models\Company())->create(['name'=>'Tom testkunde '.str_repeat('A',150),'cvr'=>'','contact_email'=>'empty@example.test','active'=>1,'approval_enabled'=>0,'auto_approve_hours'=>'']);
(new App\Models\CompanyModule())->replace($id,array_keys(App\Models\CompanyModule::LABELS));
$user=(new App\Models\User())->createClient($id,['name'=>'Mobiltest '.str_repeat('B',150),'email'=>'empty@example.test','active'=>1]);
(new App\Models\User())->setPassword($user,'EmptyPortal!2026');
file_put_contents('/private/tmp/ma-portal-phase9-check/fixtures.json',json_encode(['company_id'=>$id,'user_id'=>$user]));
echo "Tom testkunde oprettet.\n";
