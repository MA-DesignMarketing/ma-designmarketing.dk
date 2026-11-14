<?php
declare(strict_types=1);

// Lokal pakkeliste. Kopiér aldrig hele arbejdsprojektet til webhotellet.
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
$root=dirname(__DIR__,2);$destination=$root.'/launch';
if(file_exists($destination)){fwrite(STDERR,"launch/ findes allerede. Flyt den gamle mappe først, især hvis du har udfyldt live-configs i den.\n");exit(1);}
$files=[];
function stageFile(string $source,string $target): void
{
    global $files,$destination;
    if(!is_file($source)||is_link($source)){throw new RuntimeException('En forventet runtime-fil mangler: '.basename($source));}
    $directory=dirname($target);if(!is_dir($directory)&&!mkdir($directory,0750,true)){throw new RuntimeException('Launch-mappen kunne ikke oprettes.');}
    if(!copy($source,$target)){throw new RuntimeException('En runtime-fil kunne ikke kopieres.');}
    $files[]=substr($target,strlen($destination)+1);
}
function stageTree(string $source,string $target): void
{
    if(is_link($source)){throw new RuntimeException('Symlinks må ikke komme med i launch-pakken.');}
    foreach(new DirectoryIterator($source) as $entry){
        if($entry->isDot()||in_array($entry->getFilename(),['.DS_Store','Thumbs.db'],true)){continue;}
        if($entry->isLink()){throw new RuntimeException('Symlinks må ikke komme med i launch-pakken.');}
        if($entry->isDir()){stageTree($entry->getPathname(),$target.'/'.$entry->getFilename());}
        elseif($entry->isFile()){stageFile($entry->getPathname(),$target.'/'.$entry->getFilename());}
    }
}
function emptyStorage(string $path): void
{
    if(!is_dir($path)&&!mkdir($path,0750,true)){throw new RuntimeException('En tom lagermappe kunne ikke oprettes.');}
    file_put_contents($path.'/.htaccess',"Require all denied\n");file_put_contents($path.'/.gitkeep','');
}
try{
    mkdir($destination,0750,true);file_put_contents($destination.'/.htaccess',"Require all denied\n");
    foreach(['index.html','prisberegner.php','social-media-management.php','privatlivspolitik.html','.htaccess','.user.ini','api/send-forespoergsel.php','config/.htaccess','config/priser.php','config/forespoergsel-config.example.php','private/.htaccess','private/Inquiry.php','private/NativeMail.php','private/PortalClient.php','private/Pricing.php','private/RequestSecurity.php','private/bootstrap.php','private/calculator.php','private/data/postnumre.json','storage/.htaccess'] as $file){stageFile($root.'/'.$file,$destination.'/website/'.$file);}
    stageFile($root.'/MA_Favincon.png',$destination.'/website/MA_Favincon.png');
    stageFile($root.'/apple-touch-icon.png',$destination.'/website/apple-touch-icon.png');
    stageFile($root.'/favicon-16x16.png',$destination.'/website/favicon-16x16.png');
    stageFile($root.'/favicon-32x32.png',$destination.'/website/favicon-32x32.png');
    stageFile($root.'/favicon.ico',$destination.'/website/favicon.ico');
    stageFile($root.'/icon-192.png',$destination.'/website/icon-192.png');
    stageFile($root.'/icon-512.png',$destination.'/website/icon-512.png');
    stageFile($root.'/site.webmanifest',$destination.'/website/site.webmanifest');
    foreach(['css','js','images'] as $directory){stageTree($root.'/'.$directory,$destination.'/website/'.$directory);}
    emptyStorage($destination.'/website/private/storage');emptyStorage($destination.'/website/storage/logs');
    $portal=$root.'/kundeportal';
    foreach(['app','public'] as $directory){stageTree($portal.'/'.$directory,$destination.'/kundeportal/'.$directory);}
    foreach(['.htaccess','config/.htaccess','config/config.example.php','config/priser.php','database/.htaccess','database/data/postnumre.json','storage/.htaccess','bin/.htaccess','bin/cron.php'] as $file){stageFile($portal.'/'.$file,$destination.'/kundeportal/'.$file);}
    foreach(['uploads','logs','company-assets'] as $directory){emptyStorage($destination.'/kundeportal/storage/'.$directory);}
    // Kun til import via phpMyAdmin. SQL-filen skal ikke uploades via SFTP.
    stageFile($portal.'/database/schema.sql',$destination.'/database/schema.sql');
    $listing=[];$iterator=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($destination,FilesystemIterator::SKIP_DOTS));
    foreach($iterator as $file){if($file->isFile()&&$file->getPathname()!==$destination.'/.htaccess'){$listing[]=substr($file->getPathname(),strlen($destination)+1);}}
    sort($listing);file_put_contents($destination.'/UPLOAD-LISTE.txt',"Kun indholdet af website/ og kundeportal/ uploades. database/schema.sql importeres separat.\nIngen localhost-configs eller testdata er medtaget. Udfyld live-configs fra eksemplerne.\n\n".implode("\n",$listing)."\n");
    echo "Ren launch-pakke oprettet i launch/. Lokale data og configs er ikke ændret.\n";
}catch(Throwable $error){fwrite(STDERR,$error->getMessage()."\nPakken er ikke færdig. Brug den ikke, før fejlen er rettet.\n");exit(1);}
