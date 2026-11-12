<?php
declare(strict_types=1);
namespace App\Services;
use App\Core\Auth;
final class PrivateAssetService
{
    public function receive(int $companyId,array $upload,string $kind,array &$paths): ?array
    {
        if((Auth::user()['role']??'')!=='admin'||Auth::isPreviewing()){throw new \DomainException('Kun admin kan uploade dette materiale.');}
        if(!$upload||($upload['error']??null)===UPLOAD_ERR_NO_FILE){return null;}
        if(($upload['error']??null)!==UPLOAD_ERR_OK){throw new \DomainException('Filen kunne ikke modtages. Vælg en fil på højst 5 MB.');}
        $temp=$upload['tmp_name']??null;$name=$upload['name']??null;
        if(!is_string($temp)||!is_string($name)||!is_uploaded_file($temp)){throw new \DomainException('Vælg en gyldig fil.');}
        $size=filesize($temp);
        if(!$size||$size>5*1024*1024){throw new \DomainException('Filen er tom eller større end 5 MB. Vælg en mindre fil.');}
        $mime=(new \finfo(FILEINFO_MIME_TYPE))->file($temp);
        $types=$kind==='contract'?['application/pdf'=>['pdf']]:['image/jpeg'=>['jpg','jpeg'],'image/png'=>['png'],'image/webp'=>['webp']];
        $name=basename(str_replace('\\','/',$name));$name=preg_replace('/[\x00-\x1f\x7f]/u','',$name);
        if(!$name||preg_match_all('/./us',$name)>255||!isset($types[$mime])||!in_array(strtolower(pathinfo($name,PATHINFO_EXTENSION)),$types[$mime],true)){throw new \DomainException($kind==='contract'?'Kontrakten skal være en PDF.':'Mappebilledet skal være JPG, PNG eller WEBP.');}
        if($kind!=='contract'&&(@getimagesize($temp)['mime']??null)!==$mime){throw new \DomainException('Billedet er ugyldigt.');}
        $base=realpath(APP_ROOT.'/storage');$directory=$base.'/company-assets/'.$companyId;
        if(!$base||is_link($base.'/company-assets')||is_link($directory)){throw new \RuntimeException('Ugyldig lagersti.');}
        if(!is_dir($directory)&&!mkdir($directory,0750,true)){throw new \RuntimeException('Lager kunne ikke oprettes.');}
        if(realpath($directory)!==$directory){throw new \RuntimeException('Ugyldig lagersti.');}
        $stored=bin2hex(random_bytes(24)).'.'.$types[$mime][0];$path=$directory.'/'.$stored;
        $handle=fopen($path,'x');if(!$handle){throw new \RuntimeException('Fil kunne ikke oprettes.');}fclose($handle);$paths[]=$path;
        if(!move_uploaded_file($temp,$path)||!chmod($path,0640)){throw new \RuntimeException('Filen kunne ikke gemmes.');}
        return ['stored_name'=>$stored,'original_name'=>$name,'mime'=>$mime,'size'=>$size];
    }

    public static function path(int $companyId,string $stored): ?string
    {
        if(!preg_match('/^[a-f0-9]{48}\.(pdf|jpg|png|webp)$/D',$stored)){return null;}
        $storage=realpath(APP_ROOT.'/storage');$base=realpath(APP_ROOT.'/storage/company-assets/'.$companyId);
        if(!$base||$base!==$storage.'/company-assets/'.$companyId){return null;}
        $path=realpath($base.'/'.$stored);return $path&&str_starts_with($path,$base.'/')&&is_file($path)?$path:null;
    }

    public static function remove(int $companyId,?string $stored): void
    {
        if($stored&&($path=self::path($companyId,$stored))&&!unlink($path)){error_log('Erstattet privat fil kunne ikke fjernes.');}
    }
}
