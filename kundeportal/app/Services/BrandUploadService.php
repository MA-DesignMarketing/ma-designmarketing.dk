<?php
declare(strict_types=1);
namespace App\Services;
use App\Core\Auth;
use App\Models\BrandFile;
final class BrandUploadService
{
    public function store(int $companyId,array $input,bool $image,array &$paths): ?int
    {
        if((Auth::user()['role']??'')!=='admin'||Auth::isPreviewing()){throw new \DomainException('Kun admin kan uploade brandmateriale.');}
        if(!$input||($input['error']??null)===UPLOAD_ERR_NO_FILE){return null;}
        if(($input['error']??null)!==UPLOAD_ERR_OK||!is_string($input['tmp_name']??null)||!is_uploaded_file($input['tmp_name'])){throw new \DomainException('Filen kunne ikke modtages. Vælg en fil på højst 5 MB.');}
        $path=$input['tmp_name'];$size=filesize($path);
        if(!$size||$size>5*1048576){throw new \DomainException('Filen må højst fylde 5 MB og må ikke være tom.');}
        $name=basename(str_replace('\\','/',is_string($input['name']??null)?$input['name']:''));
        if($name===''||strlen($name)>255||preg_match('//u',$name)!==1||preg_match('/[\x00-\x1F\x7F]/',$name)){throw new \DomainException('Filnavnet er ugyldigt.');}
        $ext=strtolower(pathinfo($name,PATHINFO_EXTENSION));$mime=(new \finfo(FILEINFO_MIME_TYPE))->file($path);
        $types=['jpg'=>['image/jpeg'],'jpeg'=>['image/jpeg'],'png'=>['image/png'],'webp'=>['image/webp']];
        if(!$image){$types+=['pdf'=>['application/pdf'],'svg'=>['image/svg+xml','text/xml','application/xml','text/plain'],'zip'=>['application/zip','application/x-zip-compressed']];}
        if(!isset($types[$ext])||!in_array($mime,$types[$ext],true)){throw new \DomainException($image?'Brug JPG, PNG eller WEBP.':'Brug PDF, JPG, PNG, WEBP, SVG eller ZIP.');}
        if(in_array($ext,['jpg','jpeg','png','webp'],true)&&!@getimagesize($path)){throw new \DomainException('Billedet er ugyldigt.');}
        // SVG vises aldrig inline. XML må ikke bruge eksterne entiteter eller dokumenttyper.
        if($ext==='svg'&&(!preg_match('/<svg(?:\s|>)/i',file_get_contents($path))||preg_match('/<!DOCTYPE|<!ENTITY/i',file_get_contents($path)))){throw new \DomainException('SVG-filen er ugyldig.');}
        if($ext==='svg'){$mime='image/svg+xml';}
        $base=realpath(APP_ROOT.'/storage/uploads');$dir=$base.'/'.$companyId;
        if(!$base||is_link($dir)||(!is_dir($dir)&&!mkdir($dir,0750))||realpath($dir)!==$dir){throw new \RuntimeException('Uploadmappen er utilgængelig.');}
        $stored=bin2hex(random_bytes(24)).'.'.$ext;$target=$dir.'/'.$stored;$paths[]=$target;
        if(!move_uploaded_file($path,$target)||!chmod($target,0640)){throw new \RuntimeException('Brandfilen kunne ikke gemmes.');}
        return (new BrandFile())->create($companyId,['original_name'=>$name,'stored_name'=>$stored,'mime'=>$mime,'size'=>$size]);
    }
}
