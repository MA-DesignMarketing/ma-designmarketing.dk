<?php
declare(strict_types=1);

ini_set('display_errors','0');
ini_set('log_errors','1');
ini_set('error_log',dirname(__DIR__).'/private/storage/php.log');
header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

if(($_SERVER['REQUEST_METHOD']??'GET')!=='POST'){
    header('Allow: POST');http_response_code(405);
    echo json_encode(['success'=>false,'message'=>'Brug formularen på prisberegneren til at sende din forespørgsel.'],JSON_UNESCAPED_UNICODE);exit;
}
if((int)($_SERVER['CONTENT_LENGTH']??0)>65536||$_FILES){
    http_response_code(413);echo json_encode(['success'=>false,'message'=>'Formularen er for stor. Forkort din besked, eller skriv til info@ma-designmarketing.dk.'],JSON_UNESCAPED_UNICODE);exit;
}
try{
    require dirname(__DIR__).'/private/bootstrap.php';
    [$status,$result]=Website\Inquiry::submit($_POST);
}catch(Throwable $error){
    $status=503;$result=['success'=>false,'message'=>'Din forespørgsel kunne ikke sendes lige nu. Prøv igen, eller skriv til info@ma-designmarketing.dk.'];
    error_log('[prisberegner] endpoint_error '.get_class($error));
}
if(($result['success']??false)===true){$_SESSION['inquiry_sent']=true;}
http_response_code($status);
if($status===429){header('Retry-After: '.(int)($result['retry_after']??Website\RequestSecurity::RATE_WINDOW));}
echo json_encode($result,JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE);
