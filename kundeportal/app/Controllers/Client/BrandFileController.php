<?php
declare(strict_types=1);
namespace App\Controllers\Client;
use App\Core\{Auth,Request,Response};
use App\Models\{BrandFile,CompanyModule};
final class BrandFileController
{
    public function show(Request $request,string $id): void
    {
        if(!ctype_digit($id)||strlen($id)>18){Response::error(404);}
        $model=new BrandFile();$admin=(Auth::user()['role']??'')==='admin'&&!Auth::isPreviewing();$companyId=$admin?null:Auth::companyId();
        $file=$model->find((int)$id,$companyId);
        if(!$file||(!$admin&&(!in_array('brand',(new CompanyModule())->enabled($companyId),true)||!$model->isLinked((int)$id,$companyId)))){Response::error(404);}
        if(!preg_match('/^[a-f0-9]{32,64}\.(jpg|jpeg|png|webp|gif|pdf|svg|zip|mp4|mov)$/D',$file['stored_name'])){Response::error(404);}
        $uploads=realpath(APP_ROOT.'/storage/uploads');$base=realpath(APP_ROOT.'/storage/uploads/'.(int)$file['company_id']);$path=$base?realpath($base.'/'.$file['stored_name']):false;
        if(!$uploads||!$base||$base!==$uploads.'/'.(int)$file['company_id']||!$path||!str_starts_with($path,$base.'/')||!is_file($path)){Response::error(404);}
        $ext=strtolower(pathinfo($path,PATHINFO_EXTENSION));$inline=in_array($ext,['jpg','jpeg','png','webp','gif'],true)&&$request->query('download')!=='1';
        header('X-Content-Type-Options: nosniff');header("Content-Security-Policy: sandbox; default-src 'none'");header('Cache-Control: private, no-store');
        header('Content-Type: '.($inline?$file['mime']:'application/octet-stream'));
        header('Content-Disposition: '.($inline?'inline':'attachment').'; filename="brandfil"; filename*=UTF-8\'\''.rawurlencode($file['original_name']));header('Content-Length: '.filesize($path));
        session_write_close();if($request->method()!=='HEAD'){readfile($path);}
    }
}
