<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\{Auth,Config,Database};
use App\Models\{Company,File,Folder};

final class UploadService
{
    private const TYPES = [
        'image/jpeg' => ['jpg','jpeg'], 'image/png' => ['png'], 'image/webp' => ['webp'],
        'image/gif' => ['gif'], 'video/mp4' => ['mp4'], 'video/quicktime' => ['mov'], 'application/pdf' => ['pdf'],
    ];

    public static function attachmentLimit(): int
    {
        return min(5*1024*1024,max(1,(int)Config::get('message_attachment_max_bytes',5*1024*1024)));
    }

    public function postFiles(int $companyId,array $input,array &$paths,bool $grid=false,string $expectedCount=''): array
    {
        if((Auth::user()['role']??'')!=='admin'||Auth::isPreviewing()||!Database::connection()->inTransaction()){throw new \DomainException('Kun admin kan uploade færdigt materiale til opslag.');}
        if(!$input||($input['error']??null)===[UPLOAD_ERR_NO_FILE]){if($expectedCount!==''&&$expectedCount!=='0'){throw new \DomainException('Alle valgte filer kom ikke med. Vælg færre filer og prøv igen.');}return [];}
        $files=$this->validate($input,$grid?'1':$expectedCount);$ids=[];
        foreach($files as $file){if($grid&&!str_starts_with($file['mime'],'image/')){throw new \DomainException('Grid-billedet skal være et billede.');}$ids[]=$this->store($companyId,null,(int)Auth::user()['id'],$file,$paths,'post');}return $ids;
    }

    public static function iniBytes(string $value): int
    {
        $value = trim($value);
        if (!preg_match('/^([0-9]+)\s*([KMG]?)$/iD',$value,$match)) { return 0; }
        return (int) $match[1] * match (strtoupper($match[2])) { 'K' => 1024, 'M' => 1048576, 'G' => 1073741824, default => 1 };
    }

    public static function limits(): array
    {
        $limit = max(1,(int) Config::get('max_upload_bytes',25 * 1048576));
        $phpLimit = self::iniBytes((string) ini_get('upload_max_filesize'));
        if ($phpLimit > 0) { $limit = min($limit,$phpLimit); }
        return ['file' => $limit, 'post' => self::iniBytes((string) ini_get('post_max_size')), 'count' => max(1,min(20,(int) ini_get('max_file_uploads')))];
    }

    public function upload(int $companyId, int $folderId, array $input, string $expectedCount = ''): array
    {
        $user = Auth::user();
        if (!$user || $user['role'] !== 'admin' || Auth::isPreviewing()) { throw new \DomainException('Kun admin kan uploade filer.'); }
        $files = $this->validate($input,$expectedCount);
        $db = Database::connection();
        $paths = [];
        $db->beginTransaction();
        try {
            if (!(new Company())->find($companyId,true) || !(new Folder())->findForCompany($folderId,$companyId,true)) { throw new \DomainException('Vælg en mappe hos denne kunde.'); }
            $ids = [];
            foreach ($files as $file) {
                $ids[] = $this->store($companyId,$folderId,(int)$user['id'],$file,$paths);
            }
            $db->commit();
            return $ids;
        } catch (\Throwable $error) {
            // Rul normale fejl tilbage i både DB og storage; bevar filer ved ukendt commit-udfald.
            $safeToRemove = false;
            try { if ($db->inTransaction()) { $db->rollBack(); $safeToRemove = true; } } catch (\Throwable $rollbackError) { error_log('Upload kunne ikke rulles sikkert tilbage.'); }
            if ($safeToRemove) { foreach ($paths as $path) { if (is_file($path) && !unlink($path)) { error_log('En ny uploadfil kunne ikke ryddes op efter fejl.'); } } }
            throw $error;
        }
    }

    public function attachment(int $companyId,array $input,array &$paths): ?int
    {
        $user=Auth::user();
        if(!$user||Auth::isPreviewing()||($user['role']!=='admin'&&(int)$user['company_id']!==$companyId)||!Database::connection()->inTransaction()){
            throw new \DomainException('Du kan ikke vedhæfte filer her.');
        }
        $company=(new Company())->find($companyId);
        if(!$company||!$company['active']||!in_array('contact',(new \App\Models\CompanyModule())->enabled($companyId),true)){
            throw new \DomainException('Kontakt er ikke aktiv hos kunden.');
        }
        if($input===[]){return null;}
        if(($input['error']??null)===[UPLOAD_ERR_NO_FILE]){return null;}
        $files=$this->validate($input,'1',self::attachmentLimit());
        return $this->store($companyId,null,(int)$user['id'],$files[0],$paths,'message');
    }

    private function store(int $companyId,?int $folderId,int $userId,array $file,array &$paths,string $purpose='content'): int
    {
        $uploads = realpath(APP_ROOT . '/storage/uploads');
        if ($uploads === false) { throw new \RuntimeException('Uploadmappen mangler.'); }
        $directory = $uploads . DIRECTORY_SEPARATOR . $companyId;
        if (is_link($directory)) { throw new \RuntimeException('Uploadmappen må ikke være et symlink.'); }
        if (!is_dir($directory) && !mkdir($directory,0750)) { throw new \RuntimeException('Uploadmappen kunne ikke oprettes.'); }
        if (realpath($directory) !== $directory || !is_writable($directory)) { throw new \RuntimeException('Uploadmappen er ikke skrivbar.'); }
        $target = null;
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $stored = bin2hex(random_bytes(16)) . '.' . $file['extension'];
            $candidate = $directory . '/' . $stored;
            $handle = @fopen($candidate,'x');
            if ($handle !== false) { fclose($handle); $target = $candidate; break; }
        }
        if ($target === null) { throw new \RuntimeException('Et sikkert filnavn kunne ikke oprettes.'); }
        $paths[] = $target;
        if (!move_uploaded_file($file['tmp_name'],$target)) { throw new \RuntimeException('Filen kunne ikke flyttes til storage.'); }
        if (!chmod($target,0640)) { throw new \RuntimeException('Filens rettigheder kunne ikke sættes.'); }
        return (new File())->create($companyId,$folderId,$userId,['original_name' => $file['original_name'], 'stored_name' => $stored, 'mime' => $file['mime'], 'size' => $file['size'], 'purpose'=>$purpose]);
    }

    private function validate(array $input, string $expectedCount, ?int $maxBytes = null): array
    {
        $limits = self::limits();
        if($maxBytes!==null){$phpLimit=self::iniBytes((string)ini_get('upload_max_filesize'));$limits['file']=$phpLimit>0?min($maxBytes,$phpLimit):$maxBytes;}
        if (!isset($input['name'],$input['tmp_name'],$input['error'],$input['size']) || !is_array($input['name']) || !is_array($input['tmp_name']) || !is_array($input['error']) || !is_array($input['size'])) { throw new \DomainException('Vælg mindst én fil til upload.'); }
        $count = count($input['name']);
        if ($count < 1 || $count > $limits['count']) { throw new \DomainException('Vælg mellem 1 og ' . $limits['count'] . ' filer ad gangen.'); }
        if ($expectedCount !== '' && (!ctype_digit($expectedCount) || strlen($expectedCount) > 4 || (int) $expectedCount !== $count)) { throw new \DomainException('Alle valgte filer kom ikke med. Vælg færre filer og prøv igen.'); }
        if (count($input['tmp_name']) !== $count || count($input['error']) !== $count || count($input['size']) !== $count) { throw new \DomainException('Uploaden er ufuldstændig. Vælg filerne igen.'); }
        $result = [];
        foreach ($input['name'] as $index => $name) {
            $temp = $input['tmp_name'][$index] ?? null;
            $error = $input['error'][$index] ?? null;
            if (!is_string($name) || !is_string($temp) || !is_int($error)) { throw new \DomainException('Uploaden er ugyldig. Vælg filerne igen.'); }
            if ($error !== UPLOAD_ERR_OK) {
                throw new \DomainException(match ($error) {
                    UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'En fil overskrider serverens uploadgrænse. Vælg en mindre fil.',
                    UPLOAD_ERR_NO_FILE => 'Vælg mindst én fil til upload.',
                    UPLOAD_ERR_PARTIAL => 'En fil kom kun delvist frem. Prøv igen.',
                    default => 'Uploaden kunne ikke modtages. Prøv igen eller kontakt Emma.',
                });
            }
            if (!is_uploaded_file($temp)) { throw new \DomainException('Filen blev ikke modtaget som en sikker upload.'); }
            $size = filesize($temp);
            if ($size === false || $size < 1 || $size > $limits['file']) { throw new \DomainException('En fil er tom eller større end ' . byte_size($limits['file']) . '. Ingen filer er gemt.'); }
            $name = basename(str_replace('\\','/',$name));
            $name = preg_replace('/[\x00-\x1F\x7F]/u','',$name);
            if ($name === null || $name === '' || preg_match_all('/./us',$name) > 255) { throw new \DomainException('Et filnavn er ugyldigt eller længere end 255 tegn.'); }
            $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($temp);
            $extension = strtolower(pathinfo($name,PATHINFO_EXTENSION));
            if (!is_string($mime) || !isset(self::TYPES[$mime]) || !in_array($extension,self::TYPES[$mime],true)) { throw new \DomainException('Filtypen passer ikke til indholdet. Brug JPG, PNG, WEBP, GIF, MP4, MOV eller PDF.'); }
            if (str_starts_with($mime,'image/')) {
                $image = @getimagesize($temp);
                if ($image === false || ($image['mime'] ?? '') !== $mime) { throw new \DomainException('Et billede er beskadiget eller ugyldigt.'); }
            }
            $result[] = ['tmp_name' => $temp, 'original_name' => $name, 'mime' => $mime, 'size' => $size, 'extension' => self::TYPES[$mime][0]];
        }
        return $result;
    }
}
