<?php
declare(strict_types=1);
namespace App\Controllers\Api;
use App\Core\{Config,Request,Response};
use App\Services\{LeadService,LeadValidation};
final class LeadController
{
    public function handle(Request $request): never
    {
        if($request->method()!=='POST'){header('Allow: POST');Response::json(405,['success'=>false,'message'=>'Brug POST.']);}
        $expected=(string)Config::get('lead_api_secret','');$provided=$_SERVER['HTTP_X_PORTAL_SECRET']??'';
        if(strlen($expected)<32||!is_string($provided)||!hash_equals($expected,$provided)){
            error_log('[leads] API-adgang afvist.');Response::json(401,['success'=>false,'message'=>'Adgang afvist.']);
        }
        if((int)($_SERVER['CONTENT_LENGTH']??0)>65536){Response::json(413,['success'=>false,'message'=>'Forespørgslen er for stor.']);}
        if(strtolower(trim(explode(';',$_SERVER['CONTENT_TYPE']??'')[0]))!=='application/json'){Response::json(415,['success'=>false,'message'=>'Send JSON.']);}
        try{
            $raw=file_get_contents('php://input',false,null,0,65537);
            if($raw===false||strlen($raw)>65536){Response::json(413,['success'=>false,'message'=>'Forespørgslen er for stor.']);}
            $input=json_decode($raw,true,64,JSON_THROW_ON_ERROR);
            if(!is_array($input)||array_is_list($input)){Response::json(422,['success'=>false,'message'=>'Send en gyldig forespørgsel.']);}
            [$data,$errors]=LeadValidation::input($input);
            if($errors){Response::json(422,['success'=>false,'message'=>'Kontrollér felterne.','errors'=>$errors]);}
            $result=(new LeadService())->receive($data);
            if($result['limited']??false){header('Retry-After: 3600');Response::json(429,['success'=>false,'message'=>'Der er sendt for mange forespørgsler.']);}
            Response::json($result['duplicate']?200:201,['success'=>true,'id'=>$result['id']]);
        }catch(\JsonException){Response::json(400,['success'=>false,'message'=>'Ugyldig JSON.']);}
        catch(\DomainException){Response::json(409,['success'=>false,'message'=>'Indsendelses-id er allerede brugt.']);}
        catch(\Throwable $error){error_log('[leads] API-fejl: '.get_class($error));Response::json(503,['success'=>false,'message'=>'Forespørgslen kunne ikke modtages lige nu.']);}
    }
}
